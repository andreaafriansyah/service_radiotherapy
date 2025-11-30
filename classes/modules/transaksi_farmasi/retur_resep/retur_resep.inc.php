<?php

class retur_resep extends transaksi_farmasi
{
    var $tpl = "";
    var $modname = "Retur Resep";
    var $page_msg = "";
    //parameter 'base' is a caller class that extends base class
    function retur_resep(&$base,$submenu="")/*{{{*/
    {
		if (!defined("BASE_LOADED")) die("Retur Resep : base class not loaded");
			  //run parent's constructor
			$this->modules();
	
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("Retur Resep: no submenu '$submenu' function");
		return $this;
    }/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu qty*/
	function sub_controller($base)/*{{{*/
	{ 
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{	
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Retur Resep: no submenu '$submenu' function");
	}/*}}}*/
	  
	function sub_list_retur($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('transaksi_apotek_list_retur_resep.html');
				
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		
		$kode_gk = $this->get_var('kode_gk');
		$nama_pasien = $this->get_var('nama_pasien');
		$norm = @intval(str_replace("-","",$this->get_var('norm')));		
		$noreg = $this->get_var('noreg');
		$noretur = $this->get_var('noretur');
        $wing = $this->get_var('wing');//add icep 020712
        $no_resep=$this->get_var('no_resep');
		//XLS ATAU HTML ?
        /*
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=list_retur_resep.xls');

		  $filename   = $base->kcfg['basedir']."/images/style.css";
		  $fd     = fopen ($filename, "r");
		  $css    = fread ($fd, filesize ($filename));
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
		}
		else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}
        */
        //B : icep 020712
        $xls = $this->get_var('xls');
        if ($xls == 'yes') 
		{
            $tpl = $base->_get_tpl('transaksi_apotek_list_retur_resep_xls.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=retur_resep.xls');

		}
		else
	    	$tpl = $base->_get_tpl('transaksi_apotek_list_retur_resep.html');
        
        $tpl->defineDynamicBlock(array('row'));
        $sql="(SELECT 'ALL' AS room_location,'-1' as room_location)
                UNION ALL(SELECT room_location, room_location
                FROM hotel_room 
                WHERE is_del='f' AND LOWER(room_location) != 'rwi campuran' 
                GROUP BY room_location
                ORDER BY room_location)";
		$rs=$base->dbquery($sql);
		$cbwing=$rs->getMenu2('wing',$wing,true,0,true,'class="textbox"');
        //E : icep 020712

		$hcid = $this->get_var('hcid');
		$rs_hcid = $base->dbQuery("SELECT class_name, hcid FROM hotel_class ORDER BY class_name");
		$cb_hcid = $rs_hcid->getMenu2('hcid', $hcid, true, false, 0, 'id="hcid"');

		$room = $this->get_var('room');
		$rs_room = $base->dbQuery("SELECT room_prefix, room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
		$cb_room = $rs_room->getMenu2('room', $room, true, false, 0, 'id="room"');
        
		$tpl->assign(array(
			  'TITLE' => $base->getLang('Daftar Retur Resep Pasien'),
			  'tanggal' => $base->getLang('Tanggal'),
			  'nama pasien'  => $base->getLang('Nama Pasien'),
			  'Nama'  => $base->getLang('Nama Pasien'),
			  'TGLREG'=> $base->getLang('Tgl.Registrasi'),		
			  'noreg' => $base->getLang('No. Reg'),
			  'norm' => $base->getLang('No. RM'),
			  'tgl1' => $tgl1,
			  'tgl2' => $tgl2,
			  'No'  => $base->getLang('NO'),
			  'noretur'  => $base->getLang('No.Retur'),
			  'TGLRETUR'   => $base->getLang('Tgl.Retur'),
			  'penjamin' => $base->getLang('Penjamin'),
			  'GK' => $base->getLang('Gd.Penerima'),
			  'FUNGSI'  => $base->getLang('Fungsi'),
			  'SID'		=> MYSID,
              //add icep 020712
              'wing'    => $base->getLang('Ruang'),
              'vwing'   => $cbwing,
              'TOTAL'   => $base->getLang('Total'),
              'RUANG'   => $base->getLang('Ruang'),
			  'NO_RESEP' => $no_resep,
				'CB_HCID' => $cb_hcid,
				'CB_ROOM' => $cb_room,
		));

		$addsql = '';
		
		if ($nama_pasien != '')
		{
		  $addsql .= " AND c.name_real LIKE '%$nama_pasien%'";
		}
		if ($norm != '')
		{
		  $addsql .= " AND c.pid = ".$norm." ";
		}
		if ($noreg != '')
		{
		  $addsql .= " AND b.no_reg LIKE '%$noreg%'";
		}
		if ($noretur != '')
		{
		  $addsql .= " AND a.reff_code LIKE '%$noretur%'";
		}
		if($no_resep)
		{
			$addSql .="AND a";
		}
        //add icep 020712
        if($wing!=''){//kalo kosong berarti tampilkan yg Rawat Jalan juga
            if($wing=='-1'){//all, kalo all berarti tampilkan yg ada ruangannya saja (ranap)
                $addsql .= " AND va.room_location<>''";
            }else{
                $addsql .= " AND va.room_location='".$wing."'";
            }
        }

    if ($hcid != '') {
      $addsql .= " AND va.hcid = {$hcid}";
    }

    if ($room != '') {
      $addsql .= " AND va.room_prefix = '{$room}'";
    }

		$tglcek = explode("-",$tgl1);				
		$tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
					
		$tglcek = explode("-",$tgl2);				
		$tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
		
		if($tglstart=='--')
			$tglstart = date('Y-m-d');
		if($tglend=='--')
			$tglend = date('Y-m-d');		
		
		if($this->get_var('aksi')=='ok')
		{		
            /*
			$sqlold = "SELECT a.trans_date,
						   a.reff_code,
						   a.description,
						   b.regpid,
						   b.no_reg,
						   b.reg_date,
						   d.name_short as dept,
						   c.pid,
						   c.name_real,
						   e.otoritas_d as gk_penerima,
						   f.ifirm_name,
						   a.gltid,
						   g.name_real as user
					FROM gl_trans a,
						 regpatient b LEFT JOIN insurance_firm f ON b.ifirm_id = f.ifirm_id,
						 person c,
						 department d,
						 mst_otoritas_d e,
					 	 person g
					WHERE a.gttid = 55 AND
						  b.pid = c.pid AND
						  a.create_id = g.pid AND
						  b.current_dept_nr = d.did AND
						  a.kode_gk = e.kode_otoritas_d AND
						  a.regpid = b.regpid
						  $addsql
						  AND DATE(trans_date) BETWEEN '".$tglstart."' AND '".$tglend."'
					ORDER BY a.trans_date DESC";*/
                    
            //new query by icep 020712
            /*$sql = "SELECT a.trans_date,
						   a.reff_code,
						   a.description,
						   b.regpid,
						   b.no_reg,
						   b.reg_date,
						   d.name_short as dept,
						   c.pid,
						   c.name_real,
						   e.otoritas_d as gk_penerima,
						   f.ifirm_name,
						   a.gltid,
						   g.name_real as user
                           ,va.room_location as wing, abs(aa.total) as total
					FROM gl_trans a
                        INNER JOIN (SELECT sum(c.amount + c.potongan) as total,a.gltid
                                    FROM gl_Transdetail a LEFT JOIN bill_patient_row c ON a.other_id = c.retur_bprid AND a.regpid = c.regpid AND c.bphid IN (16,40) AND a.gltid = c.bill_id
                                    WHERE a.gttid_type='1'
                                    GROUP BY a.gltid) aa ON (aa.gltid=a.gltid)
                        ,regpatient b LEFT JOIN insurance_firm f ON b.ifirm_id = f.ifirm_id
                         LEFT JOIN vhotel_allbed va ON va.hbid=b.current_bed_nr,
						 person c,
						 department d,
						 mst_otoritas_d e,
					 	 person g
					WHERE a.gttid = 55 AND
						  b.pid = c.pid AND
						  a.create_id = g.pid AND
						  b.current_dept_nr = d.did AND
						  a.kode_gk = e.kode_otoritas_d AND
						  a.regpid = b.regpid
						  $addsql
						  AND DATE(trans_date) BETWEEN '".$tglstart."' AND '".$tglend."'
					ORDER BY a.trans_date DESC";*/

            $sql = "SELECT a.trans_date,
						   a.reff_code,
						   a.description,
						   b.regpid,
						   b.no_reg,
						   b.reg_date,
						   d.name_short as dept,
						   c.pid,
						   c.name_real,
						   e.otoritas_d as gk_penerima,
						   f.ifirm_name,
						   a.gltid,
						   g.name_real as user
                           ,va.room_location as wing, 
                           --SUM(aa.debet-aa.credit) as total2,
                           ABS(SUM(cc.amount+cc.potongan)) as total
							 ,va.class_name
							 ,va.room_prefix
					FROM gl_trans a
                        JOIN gl_Transdetail aa ON aa.gltid=a.gltid AND aa.gttid_type =1
                        JOIN bill_patient_row  cc ON aa.other_id = cc.retur_bprid AND cc.bphid IN (16,40) AND aa.gltid = cc.bill_id AND aa.regpid = cc.regpid
                        ,regpatient b LEFT JOIN insurance_firm f ON b.ifirm_id = f.ifirm_id
                         LEFT JOIN vhotel_allbed va ON va.hbid=b.current_bed_nr,
						 person c,
						 department d,
						 mst_otoritas_d e,
					 	 person g
					WHERE a.gttid = 55 AND
						  b.pid = c.pid AND
						  a.create_id = g.pid AND
						  b.current_dept_nr = d.did AND
						  a.kode_gk = e.kode_otoritas_d AND
						  a.regpid = b.regpid AND
						  DATE(a.trans_date) BETWEEN '".$tglstart."' AND '".$tglend."'
						  $addsql
					GROUP BY a.trans_date,
						   a.reff_code,
						   a.description,
						   b.regpid,
						   b.no_reg,
						   b.reg_date,
						   d.name_short,
						   c.pid,
						   c.name_real,
						   e.otoritas_d,
						   f.ifirm_name,
						   a.gltid,
						   g.name_real
							 ,va.room_location
							 ,va.class_name
							 ,va.room_prefix
					ORDER BY a.trans_date DESC";
			$rs  = $base->dbQuery($sql);   					
						
			//die('<pre>'.$sql.'</pre>');
			//echo "<pre>".$sql."</pre>";						  
			$p = new TeraNavbar($base);
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('xls') == 'yes')
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
			}  
			
			while (!$rs->EOF)
			{
				$rowcount ++;
				break;
			}
			
			if ($rowcount>0)
			{
				$rs = $rs;
			}			
			
			$tpl->assign('PREVNEXT','');
			//$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			}			
				
			loadclass('dateparse');
			$dp = new dateparse;
			$i = 1;
			while (!$rs->EOF)
			{
				if ($this->get_var('xls') != 'yes')
				{   
					$fungsi="<a href=\"?mod=retur_resep&cmd=hapus_retur&regpid=".$rs->fields['regpid']."&gltid=".$rs->fields['gltid']."&".MYSID."'\" onclick=\"if(confirm('Hapus No. Retur : ".$rs->fields['reff_code']." ?')) { return true; } else { return false; }\">[Hapus]</a>";
				}	
				
				$tpl->assignDynamic('row', array(
					'VNO'			=> $i,
					'VREGPID'		=> $rs->fields['regpid'],
					'VGLTID'		=> $rs->fields['gltid'],
					'VTGLRETUR'		=> $dp->dbtstamp2string($rs->fields['trans_date']),
					'VNORETUR'		=> $rs->fields['reff_code'],
					'VNORM'			=> $this->get_medical_record_id($rs->fields['pid']),
					'VNAMA'			=> $rs->fields['name_real'],
					'VNOREG'		=> $rs->fields['no_reg'],
					'VTGL'			=> $dp->dbtstamp2stringlong($rs->fields['reg_date']),//edit icep
					'VPENJAMIN'		=> $rs->fields['ifirm_name'],
					'VGK'			=> $rs->fields['gk_penerima'].' ['.$rs->fields['user'].']',
					'VPENJAMIN'		=> $rs->fields['ifirm_name'],
					'VFUNGSI'		=> $fungsi,
                    //add icep 020712
                    // 'VRUANG'        => $rs->fields['wing'],
                    'VTOTAL'        => ($xls == 'yes')?$rs->fields['total']:$this->format_money($base,$rs->fields['total']),
					'VRUANG' => $rs->fields['room_prefix'],
					'VKELAS' => $rs->fields['class_name'],
				));
			  
			  $tpl->parseConcatDynamic('row');
			  $rs->moveNext();
			  $i++;
			}
		  }
		  else
		  {
			  $tpl->Assign(array('row'=>'','PREVNEXT'=>''));
		  }
		/*
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->assign("PREVNEXT"," ");  
		  $newtpl->assign("PREVNEXT"," ");  
		  $newtpl->assign('ONE',$tpl,'template');
		  $newtpl->parseConcat();
		  $newtpl->assign('ONE','</body></html>');
		  $newtpl->parseConcat();
		  $newtpl->echoParsedPage();
		  exit;
		}*/
		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_retur_resep_detail($base)/*{{{*/
	{
		//$base->db->debug=1;		
		$tpl = $base->_get_tpl('retur_resep_detail.html');
		$tpl->defineDynamicBlock(array('row'));
		
		$this->info_rs($base,$tpl);
		
		$dp = new dateparse;
		$regpid = $this->get_var('regpid');
		$gltid = $this->get_var('gltid');

		$tpl->assign(array(
			  'TITLE' => $base->getLang('Detail Retur Resep Pasien'),
			  'tanggal' => $base->getLang('Tanggal'),
			  'nama pasien'  => $base->getLang('Nama Pasien'),
			  'Nama'  => $base->getLang('Nama Pasien'),
			  'TGLREG'=> $base->getLang('Tgl.Registrasi'),		
			  'noreg' => $base->getLang('No. Reg'),
			  'norm' => $base->getLang('No. RM'),
			  'No'  => $base->getLang('No'),
			  'noretur'  => $base->getLang('No.Retur'),
			  'TGLRETUR'   => $base->getLang('Tgl.Retur'),
			  'penjamin' => $base->getLang('Penjamin'),
			  'GK' => $base->getLang('Gd.Penerima'),
			  'KODEBRG'  => $base->getLang('Kode'),
			  'NAMABRG'  => $base->getLang('Nama Barang'),
			  'JUMLAH'  => $base->getLang('Jml'),
			  'SATUAN'  => $base->getLang('Satuan'),
			  'DIJAMIN'  => $base->getLang('Dijamin'),
			  'TUNAI'  => $base->getLang('Tunai'),
			  'SID'		=> MYSID,
		));
		
		$sql = "SELECT a.trans_date,
					   a.reff_code,
					   a.description,
					   b.regpid,
					   b.no_reg,
					   b.reg_date,
					   d.name_short as dept,
					   c.pid,
					   c.name_real,
					   e.otoritas_d as gk_penerima,
					   f.ifirm_name,
					   a.gltid,
					   g.name_real as user,get_doctor_name(b.doctor_id) as dokter,h.other_reff_code
				FROM gl_trans a
						JOIN gl_transdetail h ON (a.gltid = h.gltid AND h.gttid_type = 1 AND h.other_reff_code IS NOT NULL)
					 ,regpatient b LEFT JOIN insurance_firm f ON b.ifirm_id = f.ifirm_id,
					 person c,
					 department d,
					 mst_otoritas_d e,
					 person g
				WHERE a.gttid = 55 AND
					  b.pid = c.pid AND
					  a.create_id = g.pid AND
					  b.current_dept_nr = d.did AND
					  a.kode_gk = e.kode_otoritas_d AND
					  a.regpid = b.regpid AND
					  a.regpid = ".$regpid." AND
					  a.gltid = ".$gltid."
				ORDER BY a.trans_date DESC";
		$rs = $base->dbquery($sql);
				
		$tpl->assign(array(
			  'VNama'  		=> $rs->fields['name_real'],
			  'VTGLREG'		=> $rs->fields['reg_date'],		
			  'Vnoreg' 		=> $rs->fields['no_reg'],
			  'Vnorm' 		=> $this->get_medical_record_id($rs->fields['pid']),
			  'Vnoretur'  	=> $rs->fields['reff_code'],
			  'VTGLRETUR'   => $dp->dbtstamp2stringlong($rs->fields['trans_date']),
			  'Vdokter' 	=> $rs->fields['dokter'],
				'Vpenjamin'   => $rs->fields['ifirm_name'],
				'Vnoresep'   => $rs->fields['other_reff_code'],
				'dispnya'		=> ($rs->fields['ifirm_name']) ? 'none' : '',
				'dispnya2'   => ($rs->fields['ifirm_name']) ? '' : 'none',
			  'VGK' 		=> $rs->fields['gk_penerima'],
			  'VUSER' 		=> $rs->fields['user'],
		));

		$ifirm_name = $rs->fields['ifirm_name'];
		
		$sql = "SELECT * 
				FROM gl_transdetail a LEFT JOIN bill_patient_row c ON a.other_id = c.retur_bprid AND a.regpid = c.regpid AND c.bphid IN (16,40) AND a.gltid = c.bill_id
					, mst_barang b
				WHERE a.kode_brg = b.kode_brg AND
					  a.debet > 0 AND
					  a.gltid = ".$gltid;
		//if($_SESSION['userdata']->pid==1) echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbquery($sql);
		
		$i = 1;
		$tottunai = 0;
		$totdijamin = 0;
		
		while (!$rs->EOF)
		{
			$tunai 		= ($rs->fields['subid']!='') ? 0 : $rs->fields['amount'] + $rs->fields['potongan'];
			$dijamin 	= ($rs->fields['subid']!='') ? $rs->fields['amount'] + $rs->fields['potongan'] : 0;
			
			$tottunai += $tunai;
			$totdijamin += $dijamin;
		
			$tpl->assignDynamic('row', array(
				'VNO'			=> $i,
				'VKODEBRG'		=> $rs->fields['kode_brg'],
				'VNAMABRG'		=> $rs->fields['nama_brg'],
				'VJUMLAH'		=> $rs->fields['vol'],
				'VSATUAN'		=> $rs->fields['kode_satuan'],
				'VTUNAI'		=> $this->format_money($base,$tunai),
				'VDIJAMIN'		=> $this->format_money($base,$dijamin),
				'dispnya'   => ($ifirm_name) ? 'none' : '',
        'dispnya2'   => ($ifirm_name) ? '' : 'none',
			));
		  
		  $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
		  $i++;
		}
			
		$tpl->assign(array(
			  'VTOTTUNAI'  		=> $this->format_money($base,$tottunai),
			  'VTOTDIJAMIN'		=> $this->format_money($base,$totdijamin),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cari_registrasi($base)/*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			
		$tpl = $base->_get_tpl('transaksi_apotek_list_resep_onretur.html');
		$tgl1 = $this->get_var('tgl1',date('01-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		
		$norm = $this->get_var('norm');
		$noreg = $this->get_var('noreg');
		$nama_pasien = $this->get_var('nama_pasien');
		$noresep = $this->get_var('noresep');
		$nama_brg = $this->get_var('nama_brg');
		$retur_room = $this->get_var('retur_room');
		$sqljoin='';
		$tpl->assign("TITLE", $base->getLang('Cari Registrasi Pasien'));
			
		//XLS ATAU HTML ?
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=list_retur_resep.xls');

		  $filename   = $base->kcfg['basedir']."/images/style.css";
		  $fd     = fopen ($filename, "r");
		  $css    = fread ($fd, filesize ($filename));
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
		}
		else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}

		$hcid = $this->get_var('hcid');
		$rs_hcid = $base->dbQuery("SELECT class_name, hcid FROM hotel_class ORDER BY class_name");
		$cb_hcid = $rs_hcid->getMenu2('hcid', $hcid, true, false, 0, 'id="hcid"');

		$room = $this->get_var('room');
		$rs_room = $base->dbQuery("SELECT room_prefix, room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
		$cb_room = $rs_room->getMenu2('room', $room, true, false, 0, 'id="room"');

		$tpl->assign(array(
			  'TITLE' => $base->getLang('Cari Registrasi Pasien (Tambah Retur Resep)'),
			  'Kembali' => $base->getLang('Kembali'),
			  'tgl1' => $tgl1,
			  'tgl2' => $tgl2,
			  'CARINORM'	=> $norm,
			  'CARINOREG'	=> $noreg,
			  'CARINAMA'	=> $nama_pasien,
			  'tanggal' => $base->getLang('Tanggal'),
			  'noreg' => $base->getLang('No. Reg'),
			  'norm' => $base->getLang('No. RM'),
			  'noresep' => $base->getLang('No. Resep'),
			  'nama pasien'  => $base->getLang('Nama Pasien'),
			  'No'  => $base->getLang('NO'),
			  'TGLREG'   => $base->getLang('Tgl.Registrasi'),
			  'nmdokter' => $base->getLang('Dokter'),
			  'penjamin' => $base->getLang('Penjamin'),
			  'DEPT' => $base->getLang('Department'),
			  'status'	=> $base->getLang('Status Kunjungan'),
			  'FUNGSI'  => $base->getLang('Fungsi'),
			  'VNORESEP' => $noresep,	
			  'VNAMA_BRG' => $nama_brg,	
			  'CHKRETUR' => $retur_room == 't' ? 'checked="checked"' : '',
			  'SID'		=> MYSID,
				'CB_HCID' => $cb_hcid,
				'CB_ROOM' => $cb_room,
		));

		$addsql2 = '';
				
		if ($noreg != '')
		{
		  $addsql2 .= " AND a.no_reg LIKE '%$noreg%'";
		}
		if ($norm != '')
		{
			$norm = str_replace("-","",$norm);
			$norm = str_replace("/","",$norm);
			
		    $addsql2 .= " AND a.pid = $norm ";
			//echo ($addsql2);
		}

		if ($nama_pasien != '')
		{
		  $addsql2 .= " AND lower(b.name_real) LIKE '%".strtolower($nama_pasien)."%'";
		}
		if($noresep !='')
		{
			//$sqljoin="LEFT JOIN transaksi g on a.regpid=g.noreg";
			$addsql2 .=" AND g.no_resep='{$noresep}'";
		}

		if ($nama_brg)
			$addsql2 .= " AND LOWER(h.nama_barang) LIKE LOWER('%$nama_brg%')";

		if ($retur_room)
			$addJOIN .= " INNER JOIN (SELECT a.no_resep
									FROM transaksi_retur_ruangan_d a
									LEFT JOIN bill_patient_row b ON a.bprid = b.retur_bprid
									WHERE b.bprid IS NULL) aa ON aa.no_resep = g.no_resep";
				
		$tglcek = explode("-",$tgl1);				
		$tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
					
		$tglcek = explode("-",$tgl2);				
		$tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];

		$retur_resep_ranap_only = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'retur_resep_ranap_only'");
		if ($retur_resep_ranap_only == 't') {
			$addsql2 .= " AND a.is_inpatient IS TRUE";
		}

		if ($hcid != '') {
			$addsql2 .= " AND i.hcid = {$hcid}";
		}

		if ($room != '') {
			$addsql2 .= " AND i.room_prefix = '{$room}'";
		}

		if($this->get_var('aksi')=='ok')
		{		
		
			$sql = "SELECT a.reg_date,--g.no_resep,
						   a.regpid,
						   a.no_reg,
						   b.pid,
						   b.name_real,
						   c.name_short as dept,
						   d.name_real as dokter,
						   e.ifirm_name,
						   (CASE WHEN f.bpid IS NOT NULL OR (a.is_inpatient = 'f' AND a.is_discharged = 't') THEN
						   		't'
						   ELSE
						   		'f'
						   END) as ada_bill
							 , i.class_name, i.room_prefix
					FROM regpatient a 
						 LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id
						 --LEFT JOIN transaksi g on a.regpid=g.noreg
						 INNER JOIN transaksi g on g.noreg = a.regpid
						 $addJOIN
						 LEFT JOIN transaksi_d h on g.kode_trans = h.kode_trans
						 LEFT JOIN bill_patient f ON a.regpid = f.regpid
						 LEFT JOIN vhotel_allbed i ON a.current_bed_nr = i.hbid,
						 person b,
						 department c,
						 person d
					WHERE a.pid = b.pid AND
						  a.current_dept_nr = c.did AND
						  a.doctor_id = d.pid 
						  --a.is_discharged = TRUE AND
						  --AND date(a.reg_date) BETWEEN '".$tglstart."' AND '".$tglend."' 
							--AND f.is_closed IS NULL 
							/*AND 
							(CASE WHEN f.bpid IS NOT NULL OR (a.is_inpatient = 'f' AND a.is_discharged = 't') THEN
						   		't'
						   ELSE
						   		'f'
						   END) = 'f'*/
						  $addsql2 
					group by a.reg_date, --g.no_resep,
                             a.regpid,
                             a.no_reg,
                             b.pid,
                             b.name_real,
                             c.name_short,
                             d.name_real ,
                             e.ifirm_name,
                             ada_bill
														 , i.class_name, i.room_prefix
					ORDER BY a.reg_date DESC";		
			#echo '<pre>'.$sql.'</pre>';				
								
			if ($this->get_var('xls') == 'yes')
			{
				$rs = $base->dbquery($sql);
			}
			else
			{
				foreach($this->P as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}	
						
				foreach($this->Q as $k => $v)
				{
					if($k!='row' && $k!='mod' && $k!='cmd')
					$add_link .= "&".$k."=".$v;
				}	
						
				$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link; 
				$p = new TeraNavbar($base);
				$p->show_page_num=false;
				$rs = $p->Execute($sql,'25','25');
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					 $l .= $links[$y] . "&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);	
			}		
				
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			}		
			loadclass('dateparse');
			$dp = new dateparse;
			$i = 1;

			$cek_config = $base->dbgetone("SELECT LOWER(data) FROM configs_rs WHERE confname = 'menggunakan_retur_setelah_bayar' ");

			while (!$rs->EOF)
			{
				if ($this->get_var('xls') != 'yes')
				{   
					$fungsi='<input type="button" class="btn btn-small btn-primary" value="Add New" onclick="window.location.replace(\'?mod=retur_resep&cmd=add_new&no_resep='.$rs->fields['no_resep'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\');">';
				}	
				
				// kalo yang udah pulang kasih hak akses
				if($rs->fields['ada_bill']=='t')
				{
					if($cek_config=='f')
						$fungsi = '<input type="button" class="btn btn-small btn-primary" value="Add New" onclick="alert(\'Tidak boleh retur. Pasien sudah keluar atau bill. (Control Panel)\');">';
					else
						$fungsi = '<input type="button" class="btn btn-small btn-primary" value="Add New" onclick="NewWindow(\'?mod=retur_resep_popup&cmd=konfirmasi_retur&no_resep='.$rs->fields['no_resep'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'morbiditas\',\'400\',\'200\',\'yes\');">';
					# $fungsi = "Pasien Sudah Pulang";
				}
				
				$tpl->assignDynamic('row', array(
					'VNO'        => $i,
					'VTGLREG'    => $dp->dbtstamp2string($rs->fields['reg_date']),
					'VNOREG'   	 => $rs->fields['no_reg'],
					'VNAMA'      => $rs->fields['name_real'],
					'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
					'VNO_RESEP' 	=> $rs->fields['no_resep'],
					'VDOKTER'	=> $rs->fields['dokter'],
					'VDEPT'     => $rs->fields['dept'],
					'VPENJAMIN' => $rs->fields['ifirm_name'],
					'VSTATUS'	=> ($rs->fields['ada_bill']=='t') ? 'Tutup' : 'Buka',
					'VCLASS'	=> ($rs->fields['ada_bill']=='t') ? 'class="yellow"' : '',
					'VFUNGSI'	=> $fungsi,
					'VKELAS'	=> $rs->fields['class_name'],
					'VROOM'	  => $rs->fields['room_prefix'],
				));
			  
			  $tpl->parseConcatDynamic('row');
			  $rs->moveNext();
			  $i++;
			}
		  }
		  else
		  {
			  $tpl->Assign(array('row'=>'','PREVNEXT'=>''));
		  }
		
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->assign("PREVNEXT"," ");  
		  $newtpl->assign("PREVNEXT"," ");  
		  $newtpl->assign('ONE',$tpl,'template');
		  $newtpl->parseConcat();
		  $newtpl->assign('ONE','</body></html>');
		  $newtpl->parseConcat();
		  $newtpl->echoParsedPage();
		  exit;
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_add_new($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$noresep = $this->get_var('no_resep');
		$dept = $base->dbgetone("SELECT current_dept_nr FROM regpatient WHERE regpid={$regpid}");
		$is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid={$regpid}");
				
		$cek_config = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'tutup_retur_sesudah_konfirmasi' ");
		
		if($cek_config =='t')
		{
			$rs_cek = $base->dbquery("SELECT bill_status,is_discharged FROM regpatient WHERE regpid = ".$regpid);
			$cek_bill_stat = $rs_cek->fields['bill_status'];
			$cek_is_discharged = $rs_cek->fields['is_discharged'];
		
		      # if($cek_bill_stat > 0 || $cek_is_discharged == 't')
		      if($cek_is_discharged == 't')
		      {
		        # die("<script>alert('Pasien Sudah di konfirmasi. Hubungi bagian Administrasi pasien atau Kasir.'); 
		        #      window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
		        die("<script>alert('Pasien sudah keluar. Hubungi bagian Administrasi pasien atau Kasir.'); 
		               window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
		      }
	
		}
	
		//dedy 25 maret 2015
        $cek_otc = $base->dbgetone("select pid from regpatient where regpid=$regpid");
        
        if($cek_otc=='0')
        {
            die("<script>alert('Pasien OTC Tidak bisa retur'); window.location.replace('?mod=apotek&".MYSID."');</script>");
        }
       
	   // cek kalau ada promo dan billing sudah simpan bill atau sudah bayar, tidak boleh retur	   
        //kata bang jok cek promo di komeng aja.
        /*$cek_promo = $base->dbgetone("SELECT a.plid 
										FROM
											((SELECT plid 
											FROM bill_patient_row 
											WHERE regpid=69675 AND plid IS NOT NULL 
											LIMIT 1)
											UNION ALL
											(SELECT b.plid 
											FROM bill_patient a, bill_patient_payment b 
											WHERE a.bpid = b.bpid AND a.regpid=69675 AND b.plid IS NOT NULL 
											LIMIT 1)) a
										LIMIT 1");
        if($cek_promo > 0)
        {
            die("<script>alert('Ada Promo yang sudah simpan bill atau bayar, Tidak bisa retur.'); window.location.replace('?mod=apotek&".MYSID."');</script>");
		}*/
	   
	/*$cek_pasien = $base->dbgetone("select is_inpatient from regpatient where regpid=$regpid and is_discharged='f'");
        if($cek_pasien=='f')
        {
            die("<script>alert('Pasien Tidak bisa retur'); window.location.replace('?mod=apotek&".MYSID."');</script>");
        }	
	
	$cek_discharge = $base->dbgetone("select discharge_date from regpatient where regpid=$regpid");
        if($cek_discharge!=0)
        {
            die("<script>alert('Pasien Tidak bisa retur karena sudah tutup kunjungan'); window.location.replace('?mod=apotek&".MYSID."');</script>");
        }
 
        $cek_tanggal = $base->dbgetone("select date(tanggal) from transaksi where noreg=$regpid");
        
        if($cek_tanggal!=date('now'))
        {
            die("<script>alert('Tanggal Resep sudah lewat lebih dari sehari'); window.location.replace('?mod=apotek&".MYSID."');</script>");
        } */
        
        $cek_resep = $base->dbgetone("select a.puyer from transaksi_d a, transaksi b where a.kode_trans=b.kode_trans and noreg=$regpid");
        /*if($cek_resep==null)
        {
            die("<script>alert('Resep Racikan Tidak bisa Diretur'); window.location.replace('?mod=apotek&".MYSID."');</script>");
        }*/
        //end dedy
			
		loadclass('dateparse');
		$dp = new dateparse;
		$tpl = $base->_get_tpl('retur_resep_add_new.html');
		
		$act = $this->get_var('act');
		
		$tglretur = $this->get_var('tglretur',date('d-m-Y'));
		$h = date('H');
		$i = date('i');
		
		if($regpid=='') 
			die('NO SELECTED');
		
		$sql_cb = "select otoritas_d,kode_otoritas_d from mst_otoritas_d where is_apotek = '1' order by kode_otoritas_d";
		$rs_cb = $base->dbquery($sql_cb);
		
		/*if ($is_inpatient == 't')
		{
			$gudang = '128';
		}
		elseif ($is_inpatient == 'f')
		{
			$gudang = '78';
		}
		else
		{
			$gudang = '94';
		}*/
				
		//$gudang = ($dept == '8') ? '79' : '78';
		
		$cmb = $rs_cb->getmenu2('kode_gk',$gudang,true,false,0,'class="textbox" id="kode_gk" ');		
				
		$tpl->assign(array(
			'TITLE' 	=> $base->getLang('Tambah Baru Retur Resep'),
			'noretur'	=> $base->getLang('No. Retur'),
			'tglretur'	=> $base->getLang('Tgl. Retur'),
			'noreg'		=> $base->getLang('No. Registrasi'),
			'tglreg'	=> $base->getLang('Tgl. Registrasi'),
			'dept'		=> $base->getLang('Kamar/Poliklinik'),
			'norm'		=> $base->getLang('No. RM'),
			'namapasien'=> $base->getLang('Nama Pasien'),
			'gudang'	=> $base->getLang('Gudang Penerima'),
			'dok'		=> $base->getLang('Dokter'),
			'penjamin'	=> $base->getLang('Penjamin'),
			'cmbgudang'	=> $cmb,
			'NORESEP'	=> $noresep,
			'SID'		=> MYSID,
			'vtglexp'	=> date('d-m').'-'.(date('Y')+4),
			'VHH' 		=>  '<select name="h" class="textbox">'.$dp->get_combo_option_hour($h).'</select>',
			'VII' 		=>  '<select name="i" class="textbox">'.$dp->get_combo_option_minute($i).'</select>',
		));
		
		$sql = "SELECT a.reg_date,
					   a.regpid,
					   a.no_reg,
					   b.pid,
					   b.name_real,
					   c.name_short as dept,
					   d.name_real as dokter,
					   e.ifirm_name,
					   a.ifirm_id,
					   (CASE WHEN f.bpid IS NOT NULL OR (a.is_inpatient = 'f' AND a.is_discharged = 't') THEN
							't'
					   ELSE
							'f'
					   END) as ada_bill
				FROM regpatient a 
					 LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id
					 LEFT JOIN bill_patient f ON a.regpid = f.regpid,
					 person b,
					 department c,
					 person d
				WHERE a.pid = b.pid AND
					  a.current_dept_nr = c.did AND
					  a.doctor_id = d.pid AND
					  --a.is_discharged = TRUE AND
					  a.regpid = ".$regpid;		
		$rsid = $base->dbquery($sql);
		
		if($rsid->fields['ada_bill'] =='t' && $act!='t')
		{
			die("<script>alert('".$base->getLang('Konfirmasi gagal.')."'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
		}
		
		$tpl->assign(array(
			'vnoretur'	    => $base->getLang('Belum disimpan'),
			'vtglretur'	    => $tglretur,
			'REGPID'		=> $rsid->fields['regpid'],
			'vregpid'		=> $rsid->fields['regpid'],
			'vpid'			=> $rsid->fields['pid'],
			'vnoreg'		=> $rsid->fields['no_reg'],
			'vtglreg'		=> $dp->dbtstamp2string($rsid->fields['reg_date']),
			'vdept'			=> $rsid->fields['dept'],
			'vnorm'			=> $this->get_medical_record_id($rsid->fields['pid']),
			'vpenjamin'		=> $rsid->fields['ifirm_name'],
			'vnamapasien'	=> $rsid->fields['name_real'],
			'vifirm_id'		=> $rsid->fields['ifirm_id'],
			'vdok'			=> $rsid->fields['dokter'],
		));
		
		
		$tpl->assign(array(
			'nobill'		=> $base->getLang('No. Bill'),
			'kodebrg'		=> $base->getLang('Kode Barang'),
			'namabrg'		=> $base->getLang('Nama Barang'),
			'jumlahtrans'	=> $base->getLang('Jumlah'),
			'satuantrans'	=> $base->getLang('Satuan'),
			'hargatrans'	=> $base->getLang('Harga'),
			'ratatrans'		=> $base->getLang('Rata-Rata'),
			'yangsudah'		=> $base->getLang('Sudah Retur'),
			'expdate'		=> $base->getLang('Expired Date'),
			'Batch'			=> $base->getLang('Batch'),
			'jumlahretur'	=> $base->getLang('Jumlah'),
			'satuanretur'	=> $base->getLang('Satuan'),
			'transaksi'		=> $base->getLang('Transaksi'),
			'retur'			=> $base->getLang('Retur'),
			'subtotal'		=> $base->getLang('Subtotal'),
			'cash'			=> $base->getLang('Tunai'),
			'dijamin'		=> $base->getLang('Dijamin'),
			'fungsi'		=> $base->getLang('Fungsi'),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pilih_item($base)/*{{{*/
	{
		if($this->S['userdata']->pid==1)$base->db->debug = true;
				
		loadclass('dateparse');
		$dp = new dateparse;
		$tpl = $base->_get_tpl('retur_resep_pilih_item.html');
		$regpid = $this->get_var('regpid');
		$noresep = $this->get_var('no_resep');
		$kode_gk = $this->get_var('kode_gk');
		//patient rawat inap
		$sql_inap = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid =".$regpid);
		$tpl->defineDynamicBlock(array('row'));
		
		$addTitle = ($kode_gk != '' ) ? " dari Gudang " . $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = $kode_gk"): "" ;
						
		$tpl->assign(array(
			'TITLE' 		=> $base->getLang('Pilih Item Yang Akan Diretur'),
			'subtitle' 		=> $addTitle,
			'nobill'		=> $base->getLang('No. Bill'),
			'kodebrg'		=> $base->getLang('Kode Barang'),
			'namabrg'		=> $base->getLang('Nama Barang'),
			'yangsudah'		=> $base->getLang('Sudah Retur'),
			'RESEP'			=> $base->getLang('Resep'),
			'jumlahtrans'	=> $base->getLang('Jml resep'),
			'satuantrans'	=> $base->getLang('Satuan'),
			'hargatrans'	=> $base->getLang('Harga'),
			'ratatrans'		=> $base->getLang('WACC'),
			'expdate'		=> $base->getLang('Expired Date'),
			'potongan'		=> $base->getLang('Potongan'),
			'dijamin'		=> $base->getLang('Dijamin'),
			'fungsi'		=> $base->getLang('Fungsi'),
			'SID'			=> MYSID,
		));
		
		$addSql = '';
		#$addSql = ($kode_gk != '' ) ? " AND bb.kode_gk=$kode_gk" : "" ;
		$addSql = " AND bb.kode_gk IN (SELECT kode_otoritas_d FROM mst_otoritas_d WHERE is_apotek = '1')";
		
		/*
		$sql_old = "SELECT MAX(CASE WHEN c.debet > 0 THEN
							    c.coaid 
						   ELSE
								NULL
						   END) AS coaid_credit,
					   MAX(CASE WHEN c.credit > 0 THEN
								c.coaid 
						   ELSE
								NULL
						   END) AS coaid_debet,
					   a.kode_brg, 
					   a.nama_barang, 
					   SUM(CASE WHEN c.vol > 0 THEN
								c.vol
						   ELSE
								NULL
						   END) as vol, 
					   c.kode_satuan, 
					   MAX(c.debet) as debet, 
					   MAX(c.credit) as credit,
					   MAX((coalesce(c.debet,0) + coalesce(c.credit,0)) / (CASE WHEN c.vol=0 OR c.vol IS NULL THEN 1 ELSE c.vol END)) as ratarata,
					   (CASE WHEN b.bpid IS NULL THEN
					   		0
						ELSE
							b.bpid
					   END) as bpid,
					   b.is_dijamin,
					   max((coalesce(b.amount,0) + coalesce(b.potongan,0))/ coalesce(b.numcount,1)) as amount_sales,
                       max(coalesce(b.discount,0)/coalesce(b.numcount,1)) AS discount,
					   -- max(coalesce(b.amount,0) / coalesce(b.numcount,1)) as amount_sales,
					   d.coaid as coaid_sales_debet,
					   (CASE WHEN b.is_dijamin IS TRUE and f.ifirm_id IS NOT NULL THEN
							f.ifirm_id
					   ELSE
							NULL
					   END) as ifirm_id,
					   b.bprid,
                       x.no_resep,
                       x.tgl_resep
				FROM transaksi_d a, transaksi x,
					 bill_patient_row b LEFT JOIN bill_patient e ON b.bpid = e.bpid
					 					LEFT JOIN regpatient f ON b.regpid = f.regpid,
					 gl_transdetail c, gl_transdetail d
				WHERE a.kode_trans_d = b.bill_id AND
					  a.kode_trans = x.kode_trans AND
					  b.bphid IN (16,29,30,40) AND
					  a.kode_trans_d = c.gttid_type AND
					  c.gttid = 10 AND
					  a.kode_brg = c.kode_brg AND
					  b.bprid = d.bprid AND
					  d.coaid IN (SELECT e.coaid FROM gl_coa e WHERE e.coacode LIKE '4%') AND
					  b.regpid = ".$regpid." 
						--AND e.is_closed = true
				GROUP BY a.kode_brg, a.nama_barang, c.kode_satuan, b.bpid, b.is_dijamin,d.coaid,f.ifirm_id,b.bprid,
                       x.no_resep,
                       x.tgl_resep
				ORDER BY a.nama_barang,a.kode_brg ";
		*/

		$sql = "SELECT a.*,b.*
						,c.nama_brg AS nama_barang
						, ( SELECT f.coaid FROM gl_transdetail f, gl_coa g 
							WHERE f.regpid=a.regpid AND f.bprid=a.bprid AND f.coaid=g.coaid AND g.coacode LIKE '4%' LIMIT 1) AS coaid_sales_debet
				FROM
						(
							select a.kode_brg,a.kode_trans_d
									,((coalesce(d.amount,0) + coalesce(d.potongan,0) )/ coalesce(d.numcount,1)) as amount_sales
									,(coalesce(d.discount,0)/coalesce(d.numcount,1)) AS discount
									,COALESCE(d.bpid,0) AS bpid,d.bprid,x.noreg AS regpid
									,x.no_resep, x.tgl_resep
									,d.is_dijamin
									,(CASE WHEN d.is_dijamin IS TRUE and c.ifirm_id IS NOT NULL THEN
										  c.ifirm_id
										 ELSE
										  NULL
										 END) as ifirm_id
							from transaksi x, transaksi_d a, regpatient c ,bill_patient_row d
							where x.noreg=$regpid AND c.regpid=$regpid AND d.regpid=$regpid
									AND a.kode_trans=x.kode_trans AND x.noreg=c.regpid
									AND d.bill_id=a.kode_trans_d AND d.bphid IN (16,29,30,40)
						) a
						,(SELECT gttid_type, kode_brg, SUM(CASE WHEN vol > 0 THEN vol END) AS vol, MAX(kode_satuan) AS kode_satuan
								   ,MAX(CASE WHEN credit > 0 THEN coaid END) AS coaid_debet
								   ,MAX(CASE WHEN debet > 0 THEN coaid END) AS coaid_credit
								   ,MAX(debet) AS debet
								   ,SUM(debet) AS debet2
								   ,MAX(credit) AS credit
								   ,SUM(credit) AS credit2
								   ,MAX((coalesce(debet,0) + coalesce(credit,0)) / (CASE WHEN vol=0 OR vol IS NULL THEN 1 ELSE vol END)) as ratarata
							FROM gl_transdetail bb WHERE bb.regpid=$regpid AND bb.gttid=10 $addSql
							GROUP BY gttid_type, kode_brg
						) b
						, mst_barang c
				WHERE b.gttid_type=a.kode_trans_d AND b.kode_brg=a.kode_brg AND a.kode_brg=c.kode_brg
					--and a.no_resep='$noresep'
				ORDER BY c.nama_brg,c.kode_brg 
				";

		//echo '<pre>'.$sql.'</pre>';exit;
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			  $tpl->Assign('row','');
					
		while(!$rs->EOF)
		{
			$bill_no = ($rs->fields['bpid']) ? $this->get_patient_bill_no($base,$rs->fields['bpid']) : '';
			$hargatrans = round($rs->fields['amount_sales'],2);
			$ratarata = round($rs->fields['ratarata'],2);
			$isdijamin = ($rs->fields['ifirm_id']!='') ? 'yes' : '';
			$other_text = $rs->fields['other_text'];
			
			//cek potongan retur pasien di config
			$sql_configs = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'potongan_retur_resep'");
			$harga = $rs->fields['amount_sales'];
			if ($sql_configs > 0 && $sql_inap =='t'){
				//$potongan = $rs->fields['amount_sales'] * $sql_configs / 100;
				//$harga = $rs->fields['amount_sales'] - $potongan;
				$sql_configs = $sql_configs;
			}else {
				$sql_configs = 0;
			}
			
			// cek yang sudah diretur
			$sql_cek = "SELECT sum(vol)
						FROM gl_transdetail 
						WHERE kode_brg = '".$rs->fields['kode_brg']."' AND
							  (   --reff_id = ".(($rs->fields['bpid']) ? $rs->fields['bpid'] : 0)." OR 
							  other_id = ".$rs->fields['bprid'].")AND
							  gttid = 55 AND
							  gttid_type = 1 AND
							  regpid = ".$regpid;
			$jml_cek = $base->dbgetone($sql_cek);
			if($jml_cek=='') $jml_cek = 0;
			
			if($jml_cek < $rs->fields['vol'])
			{
				$fungsi = '<input class="btn btn-default" type="button" onclick="pilih_item(\''.$rs->fields['bprid'].'\',\''.$rs->fields['bpid'].'\',\''.$bill_no.'\',\''.$rs->fields['kode_brg'].'\',\''.$rs->fields['nama_barang'].' ['.$rs->fields['no_resep'].'-'.$dp->dbtstamp2string($rs->fields['tgl_resep']).']'.'\',\''.$jml_cek.'\',\''.$rs->fields['vol'].'\',\''.$rs->fields['kode_satuan'].'\',\''.round($rs->fields['amount_sales'],2).'\',\''.round($rs->fields['ratarata'],2).'\',\''.$rs->fields['coaid_credit'].'\',\''.$rs->fields['coaid_debet'].'\',\''.$rs->fields['coaid_sales_debet'].'\',\''.$isdijamin.'\',\''.$rs->fields['no_resep'].'\',\''.round($rs->fields['discount'],2).'\',\''.$rs->fields['kode_trans_d'].'\');" value="'.$base->getLang('Pilih').'">';
			}
			else
				$fungsi = '';
			
			$tpl->assignDynamic('row', array(
				'vnobill'		=> $bill_no,
				'VRESEP'		=> $rs->fields['no_resep'].'<br>'.$dp->dbtstamp2string($rs->fields['tgl_resep']),
				'vkodebrg'		=> $rs->fields['kode_brg'],
				'vnamabrg'		=> $rs->fields['nama_barang'],
				'vyangsudah'	=> $jml_cek,
				'vjumlahtrans'	=> $rs->fields['vol'],
				'vsatuantrans'	=> $rs->fields['kode_satuan'],
				//'vhargatrans'	=> $this->format_money($base,$rs->fields['amount_sales']),
				'vhargatrans'	=> $this->format_money($base,$harga),
                'vdiscount'     => $this->format_money($base,$rs->fields['discount']*1),
				'vratatrans'	=> $this->format_money($base,$rs->fields['ratarata']),
				'vpotongan'		=> $sql_configs,
				'vdijamin'		=> $isdijamin,
				'vfungsi'		=> $fungsi,
				'vkode_trans_d' => $rs->fields['kode_trans_d'],
			));
			  
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_retur_resep ($base) /*{{{*/
	{
//	if($this->S['userdata']->pid==1) $base->db->debug = true;	# DEBUG

		$norm = $this->get_var('norm');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$nama_pasien = $this->get_var('nama_pasien');
		$ifirm_id = $this->get_var('ifirm_id');
		$noreg = $this->get_var('noreg');

		$cek_config = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tutup_retur_sesudah_konfirmasi'");

		if ($cek_config == 't')
		{
			$rs_cek = $base->dbQuery("SELECT bill_status,is_discharged FROM regpatient WHERE regpid = ".$regpid);

			$cek_bill_stat = $rs_cek->fields['bill_status'];
			$cek_is_discharged = $rs_cek->fields['is_discharged'];

			# if ($cek_bill_stat > 0 || $cek_is_discharged == 't')
			if ($cek_is_discharged == 't')
			{
				# die("<script>alert('Tagihan pasien sudah dikonfirmasi atau diproses. Hubungi bagian Administrasi pasien atau Kasir.'); 
				#	window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
				die("<script>alert('Pasien sudah keluar. Hubungi bagian Administrasi pasien atau Kasir.'); 
							 window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
			}
		}

		/*$hh = $this->get_var('h');
		$ii = $this->get_var('i');
		$vtglretur = explode("-",$this->get_var('vtglretur'));
		$tglretur = $vtglretur[2].'-'.$vtglretur[1].'-'.$vtglretur[0].' '.$hh.':'.$ii.':00';*/

		$tglretur = 'NOW()';
		$kode_gk = $this->get_var('kode_gk');
		$totcash = $this->get_var('totcash');
		$totjamin = $this->get_var('totjamin');
		$bpid = $this->get_var('bpid');
		$bprid = $this->get_var('bprid');
		$kode_brg = $this->get_var('kode_brg');
		$nama_barang = $this->get_var('nama_barang');
		$vol = $this->get_var('vol');
		$kode_satuan = $this->get_var('kode_satuan');
		$amount_sales = $this->get_var('amount_sales');
        $discount = $this->get_var('discount');
		$ratarata = $this->get_var('ratarata');
		$vtglexp = $this->get_var('vtglexp');
		$batch = $this->get_var('batch');
		$volretur = $this->get_var('volretur');
		$kode_satuanretur = $this->get_var('kode_satuanretur');
		$dijamin = $this->get_var('isdijamin');
        $no_resep = $this->get_var('no_resep');
		$coaid_credit = $this->get_var('coaid_credit');
		$coaid_debet = $this->get_var('coaid_debet');
		$coaid_sales_debet = $this->get_var('coaid_sales_debet');

		$base->db->BeginTrans();

		/* // udah di generate oleh trigger
		$kode_retur = $base->dbgetone('SELECT MAX(reff_code) FROM gl_trans WHERE gttid = 55');
		$kode_retur = substr($kode_retur,2,8);
				
		if($kode_retur =='')
			$kode_retur = 'RR00000001';
		else
		{
			$kode_retur = int($kode_retur) + 1;
			$kode_retur = 'RR'.str_pad($kode_retur,8,"0", STR_PAD_LEFT);
		} */
	
		//cek status discharge
		/*$cek_status = $base->dbgetone('SELECT count(regpid) FROM regpatient WHERE is_discharged IS TRUE AND regpid = '.$regpid);
		if($cek_status < 1)
		{
			$base->db->rollBackTrans();
			die("<script>alert('Tidak dapat melanjutkan proses retur. Bill ".$bpid[$k]." tidak ditemukan.'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
		}*/

		$rechd = array();
		$rechd['gttid'] 		= 55;
		$rechd['description']	= 'Return Item From Patient RM:'.$norm.' '.$nama_pasien.' REG:'.$noreg;
		$rechd['modify_id'] 	= $_SESSION['userdata']->pid;
		$rechd['create_id'] 	= $_SESSION['userdata']->pid;
		$rechd['trans_date'] 	= $tglretur;
		$rechd['gcid'] 			= 1;
		$rechd['is_posted'] 	= 'f';
		$rechd['kode_gk'] 		= $kode_gk;
		$rechd['regpid'] 		= $regpid;
		$rechd['total'] 		= $totcash + $totjamin;
		$rechd['other_value'] 	= $totjamin;
		$rechd['reff_code'] 	= $kode_retur;
		$rechd['curr_rate'] 	= 1;

		$sql = "SELECT * FROM gl_trans WHERE 1 = 2";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->GetInsertSQL($rs, $rechd);
		$ok = $base->dbQuery($sqli);

		$gltid_curr = $base->dbGetOne("SELECT CURRVAL('gl_trans_gltid_seq')");

    //update inventory_daily
    require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
    $app = new inventory_transaction($base);
    //nambah item harus juga lock krn update inventory daily
    # $this->_lock_sql($base, $kode_gk);
    $base->dbquery($this->_new_lock_sql_gk($base,$kode_gk));

		foreach ($kode_brg as $k => $kode)
		{
			// cek dulu apakah ada bill yang udah di invoice
			$sql = "SELECT SUM(amount_invoiced)
					FROM bill_patient
					WHERE bpid = ".$bpid[$k];
			$cek_invoice = $base->dbGetOne($sql);

			if ($volretur[$k] <= 0)
			{
				$base->db->RollBackTrans();
				die("<script>alert('Tidak dapat melakukan retur. Jumlah tidak boleh lebih kecil atau sama dengan 0.'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
			}

			if ($cek_invoice > 0)
			{
				$base->db->RollBackTrans();
				die("<script>alert('Tidak dapat melakukan retur. Sudah ada invoice ke perusahaan yang bersangkutan.'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
			}

			// cek yang sudah diretur
			$sql_cek = "SELECT SUM(vol)
						FROM gl_transdetail
						WHERE kode_brg = '".$kode."' AND
							( 
							other_id = ".$bprid[$k].") AND
							gttid = 55 AND
							gttid_type = 1 AND
							regpid = ".$regpid;
			$jml_cek = $base->dbGetOne($sql_cek);
			
			if ($volretur[$k] > ($vol[$k] - $jml_cek))
			{
				$base->db->RollBackTrans();
				die("<script>alert('Tidak dapat melanjutkan proses retur. Jumlah item ".$nama_barang[$k]." yang diretur lebih besar dari jumlah yang pernah ditransaksikan .'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
			}
//			echo $volretur[$k].' x '.$ratarata[$k];
			//INVENTORI  --------------------------------------------------------------
			//debet	----------------
			$record = array();
			$record['gltid'] = $gltid_curr;
			$record['gttid'] = 55;
			$record['coaid'] = $coaid_debet[$k];
			$record['kode_brg'] = $kode;
			$record['vol'] = $volretur[$k];
			$record['kode_satuan'] = $kode_satuan[$k];
			$record['debet'] =  $volretur[$k] * $ratarata[$k];
			$record['debet_curr'] = 0;
			$record['kode_gk'] = $kode_gk;
			$record['reff_id'] = $bpid[$k];
			$record['regpid'] = $regpid;
			$record['gcid'] = 1;
			$record['trans_date'] = $tglretur;
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['detailnote']= 'Item Return From Patient REG:'.$regpid.' BRG#'.$kode.' '.$nama_barang[$k].' '.$volretur[$k].' '.trim($kode_satuan[$k]).' @'.$ratarata[$k];
			$record['gttid_type'] = 1;
			$record['other_id'] = $bprid[$k];
			$record['subid'] = ($dijamin[$k]=='yes') ? $ifirm_id : 'null' ;
			$record['reff_code'] = $kode_retur;
			$record['reff_date'] = $vtglexp[$k];
			//$record['other_text'] = $batch[$k];
            $record['other_reff_code'] = $no_resep[$k];
		
			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record);
			$ok  = $base->dbQuery($sqli);

      //update inventory_daily
      $rec = $record;
      $rec['avg'] = $ratarata[$k];
      $rec['coa_inv'] = $record['coaid'];
      $rec['tipe'] = 'in_retur_patient';//terima retur pasien
      if ($ok)
        $ok = $app->update_inventory_daily($base, $rec, 'boolean');
	

		
			//credit ---------------
			$record = array();
			$record['gltid'] = $gltid_curr;
			$record['gttid'] = 55;
			$record['coaid'] = $coaid_credit[$k];
			$record['kode_brg'] = $kode;
			$record['vol'] = $volretur[$k];
			$record['kode_satuan'] = $kode_satuan[$k];
			$record['credit'] =  $volretur[$k] * $ratarata[$k];
			$record['credit_curr'] = 0;
			$record['kode_gk'] = $kode_gk;
			$record['reff_id'] = $bpid[$k];
			$record['regpid'] = $regpid;
			$record['gcid'] = 1;
			$record['trans_date'] = $tglretur;
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['detailnote']= 'Item Return From Patient REG:'.$regpid.' BRG#'.$kode.' '.$nama_barang[$k].' '.$volretur[$k].' '.trim($kode_satuan[$k]).' @'.$ratarata[$k];
			$record['gttid_type'] = 2;
			$record['other_id'] = $bprid[$k];
			$record['subid'] = ($dijamin[$k]=='yes') ? $ifirm_id : 'null' ;
			$record['reff_code'] = $kode_retur;
			
			$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record);
      if ($ok)
  			$ok  = $base->dbQuery($sqli);
      else
      {
        $msg = $base->db->ErrorMsg();
				$base->db->RollBackTrans();
				die("<script>alert('Error di Transaksi retur . {$msg}'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
      }

			//SALES (masuk ke bill_patient_row, semua di hitung disana)--------------------------------------------------------------
			
			/*				
			//cek status bill, kalo sudah bill masukkan sales nya, kalo belum bill salesnya dihitung di kasir
			$cek_bill = $base->dbgetone('SELECT count(bpid) FROM bill_patient WHERE bpid = '.$bpid[$k]);
			if($cek_bill > 0)
			{
						
				//debet	---------------
				$record = array();
				$record['gltid'] = $gltid_curr;
				$record['gttid'] = 55;
				$record['coaid'] = $coaid_sales_debet[$k];
				$record['kode_brg'] = $kode;
				$record['vol'] = $volretur[$k];
				$record['kode_satuan'] = $kode_satuan[$k];
				$record['debet'] =  $volretur[$k] * $amount_sales[$k];
				$record['debet_curr'] = 0;
				$record['kode_gk'] = $kode_gk;
				$record['reff_id'] = $bpid[$k];
				$record['regpid'] = $regpid;
				$record['gcid'] = 1;
				$record['trans_date'] = $tglretur;
				$record['modify_id'] = $_SESSION['userdata']->pid;
				$record['create_id'] = $_SESSION['userdata']->pid;
				$record['detailnote']= 'Item Return From Patient REG:'.$regpid.' BRG#'.$kode.' '.$nama_barang[$k].' '.$volretur[$k].' '.trim($kode_satuan[$k]).' @'.$ratarata[$k];
				$record['gttid_type'] = 3;
				$record['other_id'] = $bprid[$k];
				$record['subid'] = ($dijamin[$k]=='yes') ? $ifirm_id : 'null' ;
				$record['reff_code'] = $kode_retur;
			
				$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $record);
				$ok  = $base->dbquery($sqli);
										
				//credit -----------------				
				if($dijamin=='yes')
					$coaid_sales_credit = $base->dbgetone("SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY' ");
				else
					$coaid_sales_credit = $base->dbgetone("SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT' "); #MY_AR_UNBILL
			
				$record = array();
				$record['gltid'] = $gltid_curr;
				$record['gttid'] = 55;
				$record['coaid'] = $coaid_sales_credit;
				$record['kode_brg'] = $kode;
				$record['vol'] = $volretur[$k];
				$record['kode_satuan'] = $kode_satuan[$k];
				$record['credit'] =  $volretur[$k] * $amount_sales[$k];
				$record['credit_curr'] = 0;
				$record['kode_gk'] = $kode_gk;
				$record['reff_id'] = $bpid[$k];
				$record['regpid'] = $regpid;
				$record['gcid'] = 1;
				$record['trans_date'] = $tglretur;
				$record['modify_id'] = $_SESSION['userdata']->pid;
				$record['create_id'] = $_SESSION['userdata']->pid;
				$record['detailnote']= 'Item Return From Patient REG:'.$regpid.' BRG#'.$kode.' '.$nama_barang[$k].' '.$volretur[$k].' '.trim($kode_satuan[$k]).' @'.$ratarata[$k];
				$record['gttid_type'] = 4;
				$record['other_id'] = $bprid[$k];
				$record['subid'] = ($dijamin[$k]=='yes') ? $ifirm_id : 'null' ;
				$record['reff_code'] = $kode_retur;
			
				$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs, $record);
				$ok  = $base->dbquery($sqli);
			}
			else
			{ 	
				if($dijamin=='yes')
					$coaid_sales_credit = $base->dbgetone("SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY' ");
				else*/
					$coaid_sales_credit = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_AR_UNBILL'"); #C_RECEIVABLE_ACCT

				# ikal
				$sql = "SELECT * FROM bill_patient_row WHERE bprid = ".$bprid[$k];
				$rs = $base->dbQuery($sql);

				// cek harga jualnya
				$cek_jual = $base->dbGetOne("SELECT amount + potongan + discount FROM bill_patient_row WHERE bprid = ".$rs->fields['bprid']);
				if ($amount_sales[$k] == 0 && $cek_jual != 0)  // jika harga returnya nol, tapi harga jualnya tidak nol, maka transaksi gagal
				{
					$base->db->RollBackTrans();
					die("<script>
							alert('Proses Retur BATAL. Harga RETUR NOL tetapi harga JUAL TIDAK NOL.'); 
							window.location.replace('?mod=retur_resep&cmd=list_retur&".MYSID."');
						 </script>");
				}

				$recBillRetur 					= $rs->fields;
				$recBillRetur['bprid'] 			= $base->dbGetOne("SELECT NEXTVAL('bill_patient_row_bprid_seq')");
				$recBillRetur['input_date'] 	= 'now()';
				$recBillRetur['bpid'] 			= 'null';
				$recBillRetur['is_billed'] 		= 'f';
				$recBillRetur['is_paid'] 		= 'f';
				$recBillRetur['bill_id'] 		= $gltid_curr;
				$recBillRetur['title'] 			= 'Retur';
				$recBillRetur['description'] 	= $rs->fields['description'];
				$recBillRetur['numcount'] 		= -1 * $volretur[$k];
				$recBillRetur['amount'] 		= -1 * $volretur[$k] * $amount_sales[$k];
				$recBillRetur['potongan']		= 0;
				$recBillRetur['discount']		= -1 * $volretur[$k] * $discount[$k];
				// $recBillRetur['bill_type']		= 'n';
				$recBillRetur['real_amount'] 	= -1 * $volretur[$k] * $amount_sales[$k];
				$recBillRetur['amount_other'] 	= -1 * $volretur[$k] * $amount_sales[$k];
				$recBillRetur['sales_rs'] 		= -1 * $volretur[$k] * $amount_sales[$k];
				$recBillRetur['sales_rs_orig'] 	= (-1 * $volretur[$k] * $amount_sales[$k]) + ( -1 * $volretur[$k] * $discount[$k]);
				$recBillRetur['coaid'] 			= $coaid_sales_debet[$k];
				$recBillRetur['coaid_cost'] 	= $coaid_sales_credit;
				$recBillRetur['coaid_charges'] 	= 'null';
				$recBillRetur['retur_bprid'] 	= $rs->fields['bprid'];
				$recBillRetur['is_fix'] 		= 'null';
				$recBillRetur['modify_id'] 		= $_SESSION['userdata']->pid;
				$recBillRetur['create_id'] 		= $_SESSION['userdata']->pid;
				$recBillRetur['amount_tax']		= 0; // PPN muncul ketika create bill

				$sqli = $base->db->GetInsertSQL($rs, $recBillRetur);
				$ok = $base->dbQuery($sqli);
				/*
			}	*/
		}

		$ok = $base->dbquery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid_curr);

		/*-----------------DEBUG-----------------*/
		if ($base->db->debug)
		{
			$base->db->RollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/

		if ($ok)
		{
			$base->db->CommitTrans();
			die("<script>alert('Proses Retur BERHASIL.'); window.location.replace('?mod=retur_resep&cmd=list_retur&".MYSID."');</script>");
		}
		else
		{
			$base->db->RollBackTrans();
			die('GAGAL MENYIMPAN RETUR');
		}
	} /*}}}*/

	function sub_report_retur_resep($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_report_retur_resep.html');
	
		$tgl1 = $this->get_var('tgl1',date('01-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$nama_pasien = $this->get_var('nama_pasien');
		$firm_id = $this->get_var('firm_id');
		$nama_item = $this->get_var('nama_item');
		
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		
		//XLS ATAU HTML ?
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=list_retur_resep.xls');

		  $filename   = $base->kcfg['basedir']."/images/style.css";
		  $fd     = fopen ($filename, "r");
		  $css    = fread ($fd, filesize ($filename));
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
		}
		else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}
		
        $pj	= $base->dbQuery("select ifirm_name,ifirm_id from insurance_firm WHERE is_valid='t' AND is_penjamin='t' order by ifirm_name");
		$penjamin = $pj->getMenu2('firm_id', $firm_id, true, false, '', 'id="firm_id" class="textbox"');

		$hcid = $this->get_var('hcid');
		$rs_hcid = $base->dbQuery("SELECT class_name, hcid FROM hotel_class ORDER BY class_name");
		$cb_hcid = $rs_hcid->getMenu2('hcid', $hcid, true, false, 0, 'id="hcid"');

		$room = $this->get_var('room');
		$rs_room = $base->dbQuery("SELECT room_prefix, room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
		$cb_room = $rs_room->getMenu2('room', $room, true, false, 0, 'id="room"');
		
		$tpl->assign(array(
			  'TITLE' => $base->getLang('Laporan Retur Resep Pasien'),
			  'tanggal' => $base->getLang('Tanggal'),
			  'nama pasien'  => $base->getLang('Nama Pasien'),
			  'nama item'  => $base->getLang('Nama Item'),
			  'penjamin'  => $base->getLang('Penjamin'),
			  'CPENJAMIN' => $penjamin,
			  'Nama'  => $base->getLang('Nama Pasien'),
			  'TGLREG'=> $base->getLang('Tgl.Registrasi'),		
			  'noreg' => $base->getLang('No. Reg'),
			  'norm' => $base->getLang('No. RM'),
			  'retur' => $base->getLang('Retur'),
			  'tunai' => $base->getLang('Tunai'),
			  'dijamin' => $base->getLang('Di Jamin'),
			  'satuan' => $base->getLang('Satuan'),
			  'jumlah' => $base->getLang('Jumlah'),
			  'tgl1' => $tgl1,
			  'tgl2' => $tgl2,
			  'No'  => $base->getLang('NO'),
			  'noretur'  => $base->getLang('No.Retur'),
			  'TGLRETUR'   => $base->getLang('Tgl.Retur'),
			  'penjamin' => $base->getLang('Penjamin'),
			  'GK' => $base->getLang('Gd.Penerima'),
			  'FUNGSI'  => $base->getLang('Fungsi'),
			  'SID'		=> MYSID,

				'CB_HCID' => $cb_hcid,
				'CB_ROOM' => $cb_room,
		));
		
		
		$tglcek = explode("-",$tgl1);				
		$tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
					
		$tglcek = explode("-",$tgl2);				
		$tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
		
		if($tglstart=='--')
			$tglstart = date('Y-m-01');
		if($tglend=='--')
			$tglend = date('Y-m-d');
		
		$addSql = "";
		if($nama_pasien!="")
		{
			$addSql .= " AND lower(d.name_real) LIKE lower('%$nama_pasien%')";
		}
		
		if($nama_item!="")
		{
			$addSql .= " AND lower(e.nama_brg) LIKE lower('%$nama_item%')";
		}
		
		if($firm_id!="")
		{
			$addSql .= " AND a.subid = $firm_id";
		}

		if ($hcid != '') {
			$addSql .= " AND h.hcid = {$hcid}";
		}

		if ($room != '') {
			$addSql .= " AND h.room_prefix = '{$room}'";
		}
		
		loadclass('dateparse');
		$dp = new dateparse;
		
		if($this->get_var('aksi')=='ok')
		{				
			$sql = "SELECT a.kode_brg
						,e.nama_brg
						,e.kode_satuan
						,a.gltid
						,a.trans_date as tgl_retur
						,a.debet 
						,a.vol
						,b.total
						,d.name_real as nama_pasien
						,f.ifirm_name
						,a.subid
						, g.name_formal
						, h.class_name
						, h.room_prefix
				FROM gl_transdetail a
						LEFT JOIN gl_trans b ON (a.gltid=b.gltid)
						LEFT JOIN regpatient c ON (b.regpid = c.regpid)
						LEFT JOIN person d ON (c.pid = d.pid)
						LEFT JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
						LEFT JOIN insurance_firm f ON (f.ifirm_id=c.ifirm_id)
						LEFT JOIN department g ON (c.current_dept_nr = g.did)
						LEFT JOIN vhotel_allbed h ON (c.current_bed_nr = h.hbid)
				WHERE a.gttid = 55 
						AND a.gttid IS NOT NULL 
						AND a.kode_brg IS NOT NULL 
						AND a.kode_gk IS NOT NULL 
						AND a.vol IS NOT NULL 
						AND a.reff_date IS NOT NULL 
						AND a.kode_satuan IS NOT NULL
						AND DATE(a.trans_date) BETWEEN '$tglstart' AND '$tglend'
						$addSql
				--GROUP BY a.gltid,a.trans_date,a.vol,b.total
						ORDER BY a.trans_date DESC";

			$p = new TeraNavbar($base);
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('xls') == 'yes')
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
			}  
			
			while (!$rs->EOF)
			{
				$rowcount ++;
				break;
			}
			
			if ($rowcount>0)
			{
				$rs = $rs;
			}			
			
			$tpl->assign('PREVNEXT','');
			
			
			
			if($rs->EOF) $tpl->Assign('row','');
			
			$i=0;
			$total_tunai = 0;
			$total_jamin = 0;
			while(!$rs->EOF)
			{
				$hrg_dijamin = 0;
				$hrg_tunai = $rs->fields['debet'];
				if($rs->fields['subid']!="")
				{
					$hrg_dijamin = $rs->fields['debet'];
					$hrg_tunai = 0;
				}
				
				if($temp_gltid!=$rs->fields['gltid'])
				{
					$tpl->assignDynamic('row', array(
						'VNO'	=> ++$i,
						'VTGLRETUR'	=> $dp->dbtstamp2string($rs->fields['tgl_retur']),
						'VNAMA'	=> $rs->fields['nama_pasien'],
						'VITEM'	=> $rs->fields['nama_brg'],
						'VSATUAN'	=> $rs->fields['kode_satuan'],
						'VJML'	=> $rs->fields['vol'],
						'VTUNAI'	=> $hrg_tunai,
						'VJAMIN'	=> $hrg_dijamin,
						'VPENJAMIN' => $rs->fields['ifirm_name'],
						'VDEPT' => $rs->fields['name_formal'],
						'VCLASS' => $rs->fields['class_name'],
						'VROOM' => $rs->fields['room_prefix'],
					));
				}
				else
				{
					$tpl->assignDynamic('row', array(
						'VNO'	=> '',
						'VTGLRETUR'	=> '',
						'VNAMA'	=> '',
						'VITEM'	=> $rs->fields['nama_brg'],
						'VSATUAN'	=> $rs->fields['kode_satuan'],
						'VJML'	=> $rs->fields['vol'],
						'VTUNAI'	=> $hrg_tunai,
						'VJAMIN'	=> $hrg_dijamin,
						'VPENJAMIN' => '',
						'VDEPT' => '',
						'VCLASS' => '',
						'VROOM' => '',
					));
				}
				
				$total_tunai += $hrg_tunai;
				$total_jamin += $hrg_dijamin;
				$temp_gltid = $rs->fields['gltid'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}		
		}
		else
		{
			$tpl->Assign(array('row'=>'','PREVNEXT'=>''));
		}
		
		$tpl->Assign(array(
			'VTOT1'	=> $total_tunai,
			'VTOT2'	=> $total_jamin,
		));
		
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->assign("PREVNEXT"," ");  
		  $newtpl->assign("PREVNEXT"," ");  
		  $newtpl->assign('ONE',$tpl,'template');
		  $newtpl->parseConcat();
		  $newtpl->assign('ONE','</body></html>');
		  $newtpl->parseConcat();
		  $newtpl->echoParsedPage();
		  exit;
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_report_retur_resep_new($base)/*{{{*/
	{
		//B: use_db_mirror
                $use_db_mirror = $this->_check_use_db_mirror($base);
                if($use_db_mirror == 't') {
                        $db = $base->db; // simpan state $base->db ke variabel sementara
                        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

                        $base->dbQuery("set statement_timeout=0"); // no timeout
                        $base->dbQuery("set work_mem to '1GB'"); // set work memory
                }
		//E: use_db_mirror


		$tpl = $base->_get_tpl('farmasi_report_retur_resep_v2.html');
	
		$tgl1 = $this->get_var('tgl1',date('01-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$nama_pasien = $this->get_var('nama_pasien');
		$firm_id = $this->get_var('firm_id');
		$nama_item = $this->get_var('nama_item');
		
		 //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		
		//XLS ATAU HTML ?
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=list_retur_resep.xls');

		  $filename   = $base->kcfg['basedir']."/images/style.css";
		  $fd     = fopen ($filename, "r");
		  $css    = fread ($fd, filesize ($filename));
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
		}
		else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}
		
        $pj	= $base->dbQuery("select ifirm_name,ifirm_id from insurance_firm WHERE is_valid='t' AND is_penjamin='t' order by ifirm_name");
		$penjamin = $pj->getMenu2('firm_id', $firm_id, true, false, '', 'id="firm_id" class="textbox"');

		$hcid = $this->get_var('hcid');
		$rs_hcid = $base->dbQuery("SELECT class_name, hcid FROM hotel_class ORDER BY class_name");
		$cb_hcid = $rs_hcid->getMenu2('hcid', $hcid, true, false, 0, 'id="hcid"');

		$room = $this->get_var('room');
		$rs_room = $base->dbQuery("SELECT room_prefix, room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
		$cb_room = $rs_room->getMenu2('room', $room, true, false, 0, 'id="room"');
		
		$tpl->assign(array(
			  'TITLE' => $base->getLang('Laporan Retur Resep Pasien New'),
			  'tanggal' => $base->getLang('Tanggal'),
			  'nama pasien'  => $base->getLang('Nama Pasien'),
			  'nama item'  => $base->getLang('Nama Item'),
			  'penjamin'  => $base->getLang('Penjamin'),
			  'CPENJAMIN' => $penjamin,
			  'Nama'  => $base->getLang('Nama Pasien'),
			  'TGLREG'=> $base->getLang('Tgl.Registrasi'),		
			  'noreg' => $base->getLang('No. Reg'),
			  'norm' => $base->getLang('No. RM'),
			  'retur' => $base->getLang('Retur'),
			  'tunai' => $base->getLang('Tunai'),
			  'dijamin' => $base->getLang('Di Jamin'),
			  'satuan' => $base->getLang('Satuan'),
			  'jumlah' => $base->getLang('Jumlah'),
			  'tgl1' => $tgl1,
			  'tgl2' => $tgl2,
			  'No'  => $base->getLang('NO'),
			  'noretur'  => $base->getLang('No.Retur'),
			  'TGLRETUR'   => $base->getLang('Tgl.Retur'),
			  'penjamin' => $base->getLang('Penjamin'),
			  'GK' => $base->getLang('Gd.Penerima'),
			  'FUNGSI'  => $base->getLang('Fungsi'),
			  'SID'		=> MYSID,

				'CB_HCID' => $cb_hcid,
				'CB_ROOM' => $cb_room,
		));
		
		
		$tglcek = explode("-",$tgl1);				
		$tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
					
		$tglcek = explode("-",$tgl2);				
		$tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
		
		if($tglstart=='--')
			$tglstart = date('Y-m-01');
		if($tglend=='--')
			$tglend = date('Y-m-d');
		
		$addSql = "";
		if($nama_pasien!="")
		{
			$addSql .= " AND lower(d.name_real) LIKE lower('%$nama_pasien%')";
		}
		
		if($nama_item!="")
		{
			$addSql .= " AND lower(e.nama_brg) LIKE lower('%$nama_item%')";
		}
		
		if($firm_id!="")
		{
			$addSql .= " AND a.subid = $firm_id";
		}

		if ($hcid != '') {
			$addSql .= " AND h.hcid = {$hcid}";
		}

		if ($room != '') {
			$addSql .= " AND h.room_prefix = '{$room}'";
		}
		
		loadclass('dateparse');
		$dp = new dateparse;
		
		if($this->get_var('aksi')=='ok')
		{				
			$sql = "SELECT a.kode_brg
						,e.nama_brg
						,e.kode_satuan
						,a.gltid
						,a.trans_date as tgl_retur
						,a.debet 
						,a.vol
						,b.total
						,d.name_real as nama_pasien
						,f.ifirm_name
						,a.subid
						, g.name_formal
						, h.class_name
						, h.room_prefix
						,e.kel_brg
						,c.pid
						,c.reg_date as tanggal_masuk,c.discharge_date as tanggal_keluar
						, (CASE WHEN c.is_inpatient = 't' THEN 'IP' ELSE 'OP' END) as jenis_pasien
            			, (CASE WHEN d.sex ='f' THEN 'Perempuan' ELSE 'Laki-Laki' END) jenis_kelamin
						,up.name_real as user_retur
						,gd.otoritas_d as gudang
						,a.other_reff_code as no_resep
						,(CASE WHEN c.is_inpatient IS TRUE THEN h.class_name||' :'||h.room_prefix||'['||h.bed_prefix||']' ELSE g.name_formal END) as departemen
						,extra_penjamin.penjamin_tambahan 
						, e.harga_dasar, e.hna
            			,t.dr_luar as nama_dokter
						, (CASE WHEN bp.is_closed ='t' THEN 'Lunas' ELSE 'Belum Lunas' END) as status_invoice
            			, bp.bill_date as tanggal_bayar,b.reff_code
				FROM gl_transdetail a
						LEFT JOIN gl_trans b ON (a.gltid=b.gltid)
						LEFT JOIN regpatient c ON (b.regpid = c.regpid)
						LEFT JOIN person d ON (c.pid = d.pid)
						LEFT JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
						LEFT JOIN insurance_firm f ON (f.ifirm_id=c.ifirm_id)
						LEFT JOIN department g ON (c.current_dept_nr = g.did)
						LEFT JOIN vhotel_allbed h ON (c.current_bed_nr = h.hbid)
						LEFT JOIN person up ON a.create_id = up.pid
						LEFT JOIN mst_otoritas_d gd ON gd.kode_otoritas_d = b.kode_gk
						LEFT JOIN (
		  						SELECT 
		    					b.regpid,
		    					string_agg(DISTINCT f.ifirm_name, ',') AS penjamin_tambahan
		  						FROM regpatient b
		  						LEFT JOIN regpatient_insurance e ON (b.regpid = e.regpid AND e.ifirm_id <> b.ifirm_id)
		  						LEFT JOIN insurance_firm f ON (e.ifirm_id = f.ifirm_id)
		  						GROUP BY b.regpid
						) extra_penjamin ON c.regpid = extra_penjamin.regpid
						LEFT JOIN transaksi t ON a.other_reff_code = t.no_resep
						LEFT JOIN bill_patient bp ON bp.regpid = c.regpid
				WHERE a.gttid = 55 
						AND a.gttid IS NOT NULL 
						AND a.kode_brg IS NOT NULL 
						AND a.kode_gk IS NOT NULL 
						AND a.vol IS NOT NULL 
						AND a.reff_date IS NOT NULL 
						AND a.kode_satuan IS NOT NULL
						AND DATE(a.trans_date) BETWEEN '$tglstart' AND '$tglend'
						$addSql
						ORDER BY a.trans_date DESC";

			$p = new TeraNavbar($base);
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('xls') == 'yes')
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
			}  
			
			while (!$rs->EOF)
			{
				$rowcount ++;
				break;
			}
			
			if ($rowcount>0)
			{
				$rs = $rs;
			}			
			
			$tpl->assign('PREVNEXT','');
			
			
			
			if($rs->EOF) $tpl->Assign('row','');
			
			$i=0;
			$total_tunai = 0;
			$total_jamin = 0;
			while(!$rs->EOF)
			{
				$hrg_dijamin = 0;
				$hrg_tunai = $rs->fields['debet'];
				if($rs->fields['subid']!="")
				{
					$hrg_dijamin = $rs->fields['debet'];
					$hrg_tunai = 0;
				}
				
					$tpl->assignDynamic('row', array(
						'VNO'	=> ++$i,
						'VTGLRETUR'	=> $dp->dbtstamp2string($rs->fields['tgl_retur']),
						'VNAMA'	=> $rs->fields['nama_pasien'],
						'VITEM'	=> $rs->fields['nama_brg'],
						'VSATUAN'	=> $rs->fields['kode_satuan'],
						'VJML'	=> $rs->fields['vol'] * -1,
						'VTUNAI'	=> $this->format_money($base,$rs->fields['debet']),
						'VJAMIN'	=> $hrg_dijamin,
						'VPENJAMIN' => $rs->fields['ifirm_name'],
						'VDEPT' => $rs->fields['name_formal'],
						'VCLASS' => $rs->fields['class_name'],
						'VNO_RESEP' => $rs->fields['no_resep'],
						'VRUANG' => $rs->fields['gudang'],
						'VUSER' => $rs->fields['user_retur'],
						'VTGL_MASUK' => $dp->dbtstamp2string($rs->fields['tanggal_masuk']),
						'VNORM' => $rs->fields['pid'],
						'VJENIS_KELAMIN' => $rs->fields['jenis_kelamin'],
						'VJENIS_PASIEN' => $rs->fields['jenis_pasien'],
						'VNAMA_DOK' => $rs->fields['nama_dokter'],
						'VDEPARTEMENT' => $rs->fields['departemen'],
						'VJENIS_ITEM' => $rs->fields['kel_brg'],
						'VKODE_ITEM' => $rs->fields['kode_brg'],
						'VKODE_RETUR' => $rs->fields['reff_code'],
						'VHARGA_JUAL' => $this->format_money($base,$rs->fields['harga_dasar'] + $rs->fields['hna']),
						'VTOTALHARGA_JUAL' => $this->format_money($base,($rs->fields['harga_dasar'] + $rs->fields['hna']) * $rs->fields['vol']) * -1,
						'VKODE_ITEM' => $rs->fields['kode_brg'],
						'VPENJAMIN_TAMBAHAN' => $rs->fields['penjamin_tambahan'],
						'VSTATUS_INVOICE' => $rs->fields['status_invoice'],
						'VTANGGAL_PELUNASAN' => $rs->fields['tanggal_bayar'] ? $dp->dbtstamp2string($rs->fields['tanggal_bayar']) : '-',
						'VPASIEN_KELUAR' => $rs->fields['tanggal_keluar'] ? $dp->dbtstamp2string($rs->fields['tanggal_keluar']) : '-',
					));
				
				$total_tunai += $hrg_tunai;
				$total_jamin += $hrg_dijamin;
				$temp_gltid = $rs->fields['gltid'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}		
		}
		else
		{
			$tpl->Assign(array('row'=>'','PREVNEXT'=>''));
		}
		
		$tpl->Assign(array(
			'VTOT1'	=> $total_tunai,
			'VTOT2'	=> $total_jamin,
		));
		
		if ($this->get_var('xls') == 'yes')
		{
		  $tpl->assign("PREVNEXT"," ");  
		  $newtpl->assign("PREVNEXT"," ");  
		  $newtpl->assign('ONE',$tpl,'template');
		  $newtpl->parseConcat();
		  $newtpl->assign('ONE','</body></html>');
		  $newtpl->parseConcat();
		  $newtpl->echoParsedPage();
		  exit;
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_hapus_retur ($base) /*{{{*/
	{
		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$gltid = $this->get_var('gltid');
		$regpid = $this->get_var('regpid');

		$cek_config = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tutup_retur_sesudah_konfirmasi'");

		if ($cek_config == 't')
		{
			$rs_cek = $base->dbQuery("SELECT bill_status, is_discharged FROM regpatient WHERE regpid = ".$regpid);

			$cek_bill_stat = $rs_cek->fields['bill_status'];
			$cek_is_discharged = $rs_cek->fields['is_discharged'];

			# if ($cek_bill_stat > 0 || $cek_is_discharged == 't')
			if ($cek_is_discharged == 't')
			{
				# die("<script>alert('Tagihan pasien sudah dikonfirmasi atau diproses. Hubungi bagian Administrasi pasien atau Kasir.'); 
				#	window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
				die("<script>alert('Pasien sudah keluar. Hubungi bagian Administrasi pasien atau Kasir.'); window.history.back(-1);</script>");
			}
		}

    $sql = "SELECT * FROM gl_transdetail WHERE gltid=$gltid AND kode_gk IS NOT NULL AND reff_date IS NOT NULL LIMIT 1";
    $rsc = $base->dbquery($sql);
    $kode_gk = $rsc->fields['kode_gk'];

		if ($gltid == '' || $regpid == '' || $kode_gk == '')
			die("<script>alert('TRANSAKSI ILEGAL.'); window.location.replace('?mod=retur_resep&cmd=list_retur&".MYSID."');</script>");

    //update inventory_daily
    require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
    $app = new inventory_transaction($base);

		$base->db->BeginTrans();
    $ok = true;
		# $this->_lock_sql($base, $kode_gk);
		$base->dbquery($this->_new_lock_sql_gk($base,$kode_gk));
		//$base->db->Query("SELECT * FROM regpatient WHERE regpid = ".$regpid." FOR UPDATE");
		$base->db->Query("SELECT * FROM bill_patient WHERE regpid = ".$regpid." FOR UPDATE");

		// cek dulu apakah ada bill yang udah di invoice
		$sql = "SELECT SUM(c.amount_invoiced)
				FROM gl_trans a, gl_transdetail b, bill_patient c
				WHERE b.reff_id = c.bpid
					AND a.gltid = b.gltid
					AND b.subid IS NOT NULL
					AND a.gltid = ".$gltid;
		$cek_invoice = $base->dbGetOne($sql);

		if ($cek_invoice > 0)
		{
			$base->db->RollBackTrans();
			die("<script>alert('Tidak dapat menghapus retur. Sudah ada invoice ke perusahaan yang bersangkutan.'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
		}

    /**
		// cek dulu apakah barang tersebut sudah pernah dipakai atau belum
		$sql = "SELECT COUNT(a.kode_brg)
				FROM gl_transdetail a, gl_transdetail b
				WHERE a.gltdid = b.reff_id AND a.gltid = ".$gltid;
		$cek_inventori = $base->dbGetOne($sql);
    **/
		// cek dulu apakah barang tersebut minus saat cancel retur
    $sql = "SELECT SUM(vol) AS vol, coaid, kode_brg, kode_gk, reff_date, kode_satuan, DATE(trans_date) AS trans_date, (debet - credit) AS amount,
      				get_item_qty_new(kode_brg, kode_gk, kode_satuan, DATE(trans_date), false) AS curr_qty 
      		FROM gl_transdetail 
      		WHERE gltid=$gltid AND kode_gk IS NOT NULL AND reff_date IS NOT NULL 
      		GROUP BY coaid, kode_brg, kode_gk, reff_date, kode_satuan, DATE(trans_date), amount";
    $rs = $base->dbquery($sql);

    $list_lock_barang = [];
    $kode_brg = array();
    $kode_gk = $rs->fields['kode_gk'];

    while (!$rs->EOF)
    {
 	$kode_brg[$rs->fields['kode_brg']] = $rs->fields['kode_brg'];	
        $list_lock_barang[] = $rs->fields['kode_brg'];
        $rs->moveNext();
    }

    $this->inventory_lock_system($base,$kode_gk,$list_lock_barang);

    $rs->movefirst();
    
    while (!$rs->EOF)
    {
      if (($rs->fields['curr_qty'] - $rs->fields['vol']) < 0)
      {
			  $base->db->RollBackTrans();
  			die("<script>alert('Tidak dapat menghapus retur. Volume Barang {$rs->fields['kode_brg']} tidak mencukupi'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
      }
      //update inventory_daily
      $rec = $rs->fields;
      $rec['avg'] = $rs->fields['amount']/$rs->fields['vol'];
      $rec['coa_inv'] = $rs->fields['coaid'];
      $rec['vol'] = $rec['vol'] * -1;
      $rec['tipe'] = 'cancel_retur_patient';//cancel_retur_pasien
      if ($ok)
        $ok = $app->update_inventory_daily($base, $rec, 'boolean');
      else
      {
			  $base->db->RollBackTrans();
  			die("<script>alert('Error menghapus retur {$rs->fields['kode_brg']}'); window.location.replace('?mod=retur_resep&cmd=cari_registrasi&".MYSID."');</script>");
      }

      $rs->moveNext();
    }

    if ($ok)
      $ok = $base->dbQuery("SELECT reverse_journal_by_gltid($gltid)");

    if ($ok)
        {
          // PERBAIKAN WACC
          //echo 'START WACC FIX';
          // ngga pakai tanggal karena penerimaan ngga ada jam nya, jadi ngga akurat  , pakai > gltid
          //lsg ke module migrasi_import aja ... bair seragam
          loadClass('modules.migrasi_import');
          $app = new migrasi_import($base, '_dummy');
          foreach($kode_brg as $id => $brg)
          {
            $app->Q = array();
            $app->P = array(
              'real' => 'yes',
              'tipe' => 'real',
              'tgl1' => '',
              'tgl2' => '',
              'brg' => $brg,
              'gltid' => $gltid, // akan make ini
            );

            $ok = $app->sub_fix_wac_transaction($base, true);
          }

          //update inventory_daily
          //lock smeua gudang (terpaksa)
          if ($ok)
          {
            # $base->dbGetOne("SELECT * FROM mst_otoritas_d FOR UPDATE");
            $base->dbGetOne("SELECT * FROM mst_otoritas_d_lock FOR UPDATE");
            $sql = "SELECT refresh_inventory_daily(DATE('{$rec['trans_date']}'), DATE(NOW()))";
            $ok = $base->dbquery($sql);
          }

        }

    if ($ok)
      $ok = $base->dbQuery("DELETE FROM bill_patient_row WHERE bill_id = ".$gltid." AND bphid IN (16,29,30,40) AND title = 'Retur' AND regpid = ".$regpid);

		/*-----------------DEBUG-----------------*/
		if ($base->db->debug)
		{
			$base->db->RollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/

		if ($ok)
		{
			$base->db->CommitTrans();
			die("<script>alert('Proses Hapus Retur BERHASIL.'); window.location.replace('?mod=retur_resep&cmd=list_retur&".MYSID."');</script>");
		}
		else
		{
			$base->db->RollBackTrans();
			die('GAGAL MENGHAPUS RETUR');
		}
	} /*}}}*/

	function sub_konfirmasi_retur ($base) /*{{{*/
	{
        $act = $this->get_var("act");
		$regpid = $this->get_var("regpid");
		$noresep = $this->get_var("no_resep");
		$from = $this->get_var("from");

  		if ($act == 'confirm')
		{
			$pass = $this->get_var("pass");
			$login_id = $_SESSION['userdata']->login_id;

			$alow = false;

			if ($login_id != '')
				$pid = $base->dbGetOne("SELECT pid FROM web_users WHERE login_id = ".$login_id." AND login_pass = '".md5($pass)."'");

			if ($pid == '')
				die("<script>alert('".$base->getLang('Password salah')."'); window.close();</script>");
			else {
				if ($from == 'ruangan')
					die("<script>window.opener.location.replace('?mod=room_depot&cmd=retur_resep_ruangan_add&no_resep=".$noresep."&regpid=".$regpid."&".MYSID."&act=t'); window.close();</script>");
				else
					die("<script>window.opener.location.replace('?mod=retur_resep&cmd=add_new&no_resep=".$noresep."&regpid=".$regpid."&".MYSID."&act=t'); window.close();</script>");
			}
		}

  		$tpl = $base->_get_tpl('retur_resep_konfirmasi.html');
		$tpl->assign(array(
			'Ganti Kelas'	=> $base->getLang('Konfirmasi Retur Resep Pasien'),
			'Batal'			=> $base->getLang('Batal'),
			'REGPID'		=> $regpid,
			'NORESEP'		=> $noresep,
			'USERNAME'		=> $_SESSION['userdata']->real_name,
			'VFROM'			=> $from,
		));

  		$this->tpl = $tpl;
  	} /*}}}*/
	
	function sub_pilih_retur_ruangan ($base) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('pilih_retur_ruangan.html');

        $dp = New DateParse;
        $tpl->defineDynamicBlock('row');
        $no_resep = $this->get_var('no_resep');
        $key_search = $this->get_var('key_search');
        $regpid = @intval($this->get_var('regpid'));
        $kode_gk = @intval($this->get_var('kode_gk'));

        $addSQL = "";
        if ($key_search)
        	$addSQL .= "AND LOWER(a.kode_brg || d.nama_brg) LIKE LOWER('%$key_search%')";

        $sql = "SELECT a.trrid, b.regpid, b.no_resep, a.bprid, a.bpid, a.kode_brg, d.nama_brg, c.tgl_resep, a.kode_satuan, a.amount_sales, a.wacc, a.coaid_credit, a.coaid_debet,
                    a.coaid_sales_debet, a.discount, a.ifirm_id, e.vol, a.jumlah
                FROM transaksi_retur_ruangan_d a
                INNER JOIN transaksi_retur_ruangan b ON b.trrid = a.trrid
                INNER JOIN transaksi c ON c.no_resep = a.no_resep
                INNER JOIN mst_barang d ON d.kode_brg = a.kode_brg
                INNER JOIN (SELECT kode_gk, kode_brg, SUM(CASE WHEN vol > 0 THEN vol END) AS vol, MAX(kode_satuan) AS kode_satuan, MAX(CASE WHEN credit > 0 THEN coaid END) AS coaid_debet,
                		MAX(CASE WHEN debet > 0 THEN coaid END) AS coaid_credit, MAX(debet) AS debet, SUM(debet) AS debet2, MAX(credit) AS credit, SUM(credit) AS credit2,
                		MAX((COALESCE(debet, 0) + COALESCE(credit, 0)) / (CASE WHEN vol = 0 OR vol IS NULL THEN 1 ELSE vol END)) AS ratarata
					FROM gl_transdetail bb WHERE bb.regpid = $regpid AND bb.gttid = 10
					GROUP BY kode_gk, kode_brg) e ON e.kode_brg = a.kode_brg AND e.kode_gk = b.kode_gk
                WHERE b.kode_gk = $kode_gk AND b.regpid = $regpid $addSQL
                GROUP BY a.trrid, b.regpid, b.no_resep, a.bprid, a.bpid, a.kode_brg, d.nama_brg, c.tgl_resep, a.kode_satuan, a.amount_sales, a.wacc, a.coaid_credit, a.coaid_debet,
                    a.coaid_sales_debet, a.discount, a.ifirm_id, e.vol, a.jumlah
                ORDER BY d.nama_brg";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="12" align="center"></td></tr>');

        while (!$rs->EOF) {
            #$bill_no = ($rs->fields['bpid'] == 0) ? '-' : $this->get_patient_bill_no($base, $rs->fields['bpid']);
            $bill_no = $this->get_admit_key($rs->fields['trrid']);
            $isdijamin = ($rs->fields['ifirm_id'] != '') ? 'yes' : '';

            $sql_inap = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
            $sql_configs = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'potongan_retur_resep'");
            $harga = $rs->fields['amount_sales'];
            if ($sql_configs > 0 && $sql_inap == 't') {
                $potongan = $rs->fields['amount_sales'] * $sql_configs / 100;
                $harga = $rs->fields['amount_sales'] - $potongan;
            } else
                $sql_configs = 0;

           	// cek yang sudah diretur
            $sql_cek = "SELECT SUM(vol)
                        FROM gl_transdetail
                        WHERE kode_brg = '".$rs->fields['kode_brg']."' AND
                            (   --reff_id = ".(($rs->fields['bpid']) ? $rs->fields['bpid'] : 0)." OR
                            other_id = ".$rs->fields['bprid'].")
                            AND gttid = 55 AND gttid_type = 1 AND regpid = ".$regpid;
            $jml_cek = $base->dbGetOne($sql_cek);

            if ($jml_cek == '')
                $jml_cek = 0;

            if ($jml_cek < $rs->fields['vol'])
                $fungsi = '<input type="button" onclick="pilih_item(\''.$rs->fields['bprid'].'\',\''.$rs->fields['bpid'].'\',\''.$bill_no.'\',\''.$rs->fields['kode_brg'].'\',\''.$rs->fields['nama_brg'].' ['.$rs->fields['no_resep'].'-'.$dp->dbtstamp2string($rs->fields['tgl_resep']).']'.'\',\''.$jml_cek.'\',\''.round($rs->fields['vol']).'\',\''.$rs->fields['kode_satuan'].'\',\''.round($rs->fields['amount_sales'],2).'\',\''.round($rs->fields['wacc'],2).'\',\''.$rs->fields['coaid_credit'].'\',\''.$rs->fields['coaid_debet'].'\',\''.$rs->fields['coaid_sales_debet'].'\',\''.$isdijamin.'\',\''.$rs->fields['no_resep'].'\',\''.round($rs->fields['discount'],2).'\', \''.round($rs->fields['jumlah']).'\');" value="'.$base->getLang('Pilih').'">';
            else
                $fungsi = '';

            $tpl->assignDynamic('row', array(
                'VNO_BILL'      => $bill_no,
                'VRESEP'        => $rs->fields['no_resep'].'<br>'.$dp->dbtstamp2stringina($rs->fields['tgl_resep']),
                'VKDOE_BRG'     => $rs->fields['kode_brg'],
                'VNAMA_BRG'     => $rs->fields['nama_brg'],
                'VSDH_RET'      => round($jml_cek),
                'VJML'          => round($rs->fields['vol']),
                'VJML_RET'		=> round($rs->fields['jumlah']),
                'VSAT'          => $rs->fields['kode_satuan'],
                'VHRG'          => $this->format_money($base, $harga),
                'VWACC'         => $this->format_money($base, $rs->fields['wacc']),
                'VDI_JAMIN'     => $isdijamin,
                'VDISC'         => $this->format_money($base, $sql_configs),
                'VFUNGSI'       => $fungsi,
            ));

            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
    	}

    	$tpl->assign(array(
            'VNORESEP'	=> $no_resep,
            'VREGPID'	=> $regpid,
            'VKODE_GK'	=> $kode_gk,
            'TITLE' 	=> $base->getLang('Retur Resep Dari Ruangan'),
            'VKEY' 		=> $key_search,
            'KEY' 		=> $base->getLang('Key Search'),
            'LIHAT'		=> $base->getLang('Cari'),
            'NO_BILL'	=> $base->getLang('Kode Permintaan'),
            'RESEP' 	=> $base->getLang('Resep'),
            'KDOE_BRG'	=> $base->getLang('Kode Barang'),
            'NAMA_BRG'	=> $base->getLang('Nama Barang'),
            'SDH_RET'	=> $base->getLang('Sudah Retur'),
            'JML_RES'	=> $base->getLang('Jumlah Transaksi'),
            'JML_RET'	=> $base->getLang('Jumlah Retur Ruangan'),
            'SAT'   	=> $base->getLang('Satuan'),
            'HRG'   	=> $base->getLang('Harga'),
            'DI_JAMIN'	=> $base->getLang('Dijamin'),
            'DISC'  	=> $base->getLang('Potongan'),
            'SID'		=> MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/
}    
?>
