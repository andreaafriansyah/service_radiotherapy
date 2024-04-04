<?php

/**
 * @author erik
 * @copyright 21 April 2010
 */

loadClass('navbar.teranavbar');
loadClass('dateparse');
class penggunaan_obat_daily_v2 extends penggunaan_obat
{
	var $modname = 'penggunaan_obat_daily_v2';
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
            //return $this->sub_popup_barang_all($base);
			die("controller : no submenu '".$submenu."'");
   	    }
	} /*}}}*/

	function sub_resep_daily_v2($base)/*{{{*/
	{
		#if($this->S['userdata']->pid=='1')$base->db->debug = true;
		$page = $this->get_var('page');
		$tpl = $base->_get_tpl('dadose_list.html');
		$pid 		= $this->get_var('pid');
		$regpid	 	= $this->get_var('regpid');
		$ifirm_id	= $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
		$id_resep 	= $this->get_var('id_resep');
		$kode_gk 	= $this->get_var('kode_gk');
		$nores 		= $this->get_var('nores');
		$vtgl_beri 	= $this->get_var('vtgl_beri');
		$from 		= $this->get_var('from','daily_dose');
		$type_data  = $this->get_var('type_data',1); //ini hardcode ke 1 karena koding daily & resep elektronik dah dipisahin
		$is_doctor  = $base->dbGetone("SELECT is_doctor FROM person WHERE pid = ".$this->S['userdata']->pid);
		$id_doc 	= $is_doctor == 't' ? $this->S['userdata']->pid : $this->get_var('dr_id');
		$dr_id		= trim($this->get_var('dr_id', $id_doc));
    
		// bill sudah confirm
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		if($this->is_orderable($base,$regpid)==false && $tambahan_kasir != 'yes')
		{
			$tpl->assign('VMSG','<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>');  
			$tpl->assign(array(
			'VDISPLAY' => 'style="display:none"',
			'HIDE'     => 'display: none;',
			'DISABLE1' => 'onload="return disable_form(document.all);"',
			'DISABLE'  => 'disabled'
			));
		}
		else
		{
			$tpl->assign(array(
			'VMSG'     => '',
			'VDISPLAY' => '',
			'DISABLE1' => '',
			'DISABLE'  => ''
			));
		}

		if(empty($id_resep)){
			if(empty($nores)){
				$nores = $this->_create_daily_nores($base, date('d-m-Y'));    
			}
			if(empty($vtgl_beri)){
				$vtgl_beri= $this->get_var('tgl_beri',date('d-m-Y'));
			}
		}else{
			$nores    = $base->dbGetOne("SELECT no_resep FROM transaksi_daily WHERE kode_trans='".$id_resep."' AND type_data='1' "); 		
			$vtgl_beri = $base->dbGetOne("SELECT to_char(tgl_resep,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$id_resep."' AND type_data='1' ");
		}
    
		//cbdokter--------------
		$sqldok = "SELECT nama,pid FROM list_dokter";
		$resdok = $base->dbquery($sqldok);
		$dok_id = trim($dr_id) != '' ? $dr_id : $base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid = '$regpid'");
		$cbdok	=  $resdok->getMenu2('dr_id', $dok_id, false, false, 0, ' class="textbox" id="dr_id" ');
		
		//cbapotek--------------
		if(!empty($id_resep))
		{
			$kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi_daily WHERE kode_trans='{$id_resep}'");
			$sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
								 WHERE is_apotek = '1' {$addGudang} and kode_otoritas_d = $kode_gk AND is_show is true ORDER BY otoritas_d asc";
		}
		else
		{
			//B: diganti gudang nya jadi per penjamin :D
			if($ifirm_id)
				$list_gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
			else
				$list_gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
			//E: diganti gudang nya jadi per penjamin :D
			// $list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_ip'");
			if($list_gudang=='') $list_gudang = 0;
			$list_gudang = str_replace(";",",",$list_gudang);
			
			/*if($type_data=='2')
				$addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";
			else
				$addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";*/
      
			$addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";
			
			$sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
								 WHERE is_apotek = '1' {$addGudang} AND is_show is true 
								 ORDER BY kode_otoritas_d asc";
		}
		
		$resapt = $base->dbquery($sqlapt);
		$dis=' refreshItem();';
		$cbruang = $resapt->getMenu2('kode_gk',$kode_gk,false,false,0,'id="kode_gk" onchange="'.$dis.'"');
        
		$rs_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
		$cbsigna  = "<select id='signa[]' name='signa[]' onchange='changesigna(this);'>";
		while(!$rs_signa->EOF)
		{
			$cbsigna .= "<option value='".$rs_signa->fields['scode']."'>".$rs_signa->fields['sdesc']."</option>";
			$rs_signa->movenext();
		}
		$cbsigna .= "</select>";
		$cbsigna .= "<div class='signatek'><input type=text name='signa_text[]'  id='signa_text[]' /></div>";
		
		$sql_utama = "SELECT D.hcid, F.fgid, (p.name_real||' '||coalesce(p.name_marga,'')) as nama, no_reg, A.ifirm_id
									FROM regpatient A
											INNER JOIN person p ON (A.pid = p.pid AND p.pid='$pid')
											INNER JOIN hotel_bed B ON A.current_bed_nr = B.hbid
											INNER JOIN hotel_room C ON B.hrid = C.hrid
											INNER JOIN hotel_class D ON C.hcid = D.hcid
											LEFT JOIN insurance_firm F ON A.ifirm_id = F.ifirm_id
									WHERE A.regpid=$regpid ";	
		$rs_utama = $base->dbquery($sql_utama);
		$hcid = ($rs_utama->fields['hcid'])? $rs_utama->fields['hcid'] : 0;
		$fgid = ($rs_utama->fields['fgid'])? $rs_utama->fields['fgid'] : 1;
		
		$sql_cb = " SELECT * from(
								 select '- tipe racikan -','null'
								 union all
								 (select tipe_racikan, tipe_racikan FROM mst_tipe_racikan WHERE is_active='t' ORDER BY mtrid)
								) xx";
		$rs_cb = $base->dbquery($sql_cb);   
		$cmbtiperacikan = $rs_cb->getmenu2('tipe_racikan','',false,false,0,'class="textbox" id="tipe_racikan" style="float:left; width:50%;"');
		
		$periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= now() ");

		# satuan obat dari configs_rs
		$satuans = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik'");

		$o_satuan = '';

		if ( $satuans )
		{
			foreach (explode(',', $satuans) as $satuan) {
				$o_satuan .= '<option value="'.$satuan.'" class="satuan_config"> '.strtoupper($satuan).' </option>';
			}
		}
		
		$tpl->assign(array(
			'O_SATUAN'			=> $o_satuan,
			'HCID'			    => $hcid,
			'FGID'			    => $fgid,
			'VPASIEN' 		  => $rs_utama->fields['nama'],
			'VREGPIDNEW' 	  => $rs_utama->fields['no_reg'],
			'IFIRM'					=> $rs_utama->fields['ifirm_id'],

			'VNORES'  		  => $nores,
			'VDOK'	  		  => $cbdok,
			'VRUANG'  		  => $cbruang,
			'VTGL_BERI' 	  => $vtgl_beri,
			'ID_RESEP'  	  => $id_resep,
			'REGPID'    	  => $regpid,
			'PID'    		    => $pid,
			'KODE_GK'		    => $kode_gk,
			'VCB_SIGNA'     => $cbsigna,
			'FROM'			    => $from,
			'VTYPE_DATA'    => $type_data,
			
			'CMBTIPERACIKAN' => $cmbtiperacikan,
			'PERIODE_ID' 		 => $periode_id,
		));
    
		$tpl->assign(array(
			'PASIEN'  	        => $base->getlang('Nama Pasien'),
			'NOREG'   	        => $base->getlang('No Registrasi'),
			'DOK'     	        => $base->getLang('Dokter'),
			'NORES'	  	        => $base->getLang('No Kode Resep'),
			'RUANG'	  	        => $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
			'TGL_BERI'	        => $base->getLang('Tgl Pemberian'),

			'List_Resep_Daily' 	=> $base->getLang('List resep daily'),
			'No' 				        => $base->getLang('No'),
			'Kode_Item' 		    => $base->getLang('Kode Obat'),
			'Nama_Item' 		    => $base->getLang('Nama Obat'),
			'Stok_Apotek'		    => $base->getLang('Stok Apotek'),
			'tgl_pemberian_obat'=> $base->getLang('Tanggal Beri'),   	 
			'Pemakaian_Obat' 	  => $base->getLang('Pemberian Per Hari'), 
			'Qty' 				      => $base->getLang('QTY'),
			'Satuan' 			      => $base->getLang('SAT'),
			'Harga' 			      => $base->getLang('Harga'),
			'Jumlah_Hari' 		  => $base->getLang('Jumlah Hari'),  	 
			'Total_Jumlah' 		  => $base->getLang('Total Jml Obat'),
			'Dosis' 			      => $base->getLang('Dosis'),
			'Signa' 			      => $base->getLang('Signa'),
			'Jumlah_Diberi' 	  => $base->getLang('Jml Obat Diberi'),
			'Status' 			      => $base->getLang('Status'),
			'Fungsi' 			      => $base->getLang('&nbsp;&nbsp;Fungsi&nbsp;&nbsp;'),       
			'PAGE'              => $page,
			'SID'								=> MYSID,
		));
		
		//list tabel
		$tpl->defineDynamicBlock('row');
		if(empty($id_resep)){
			$tpl->assign('row','');
		}else{
			$sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.iter
									, f.kode_brg, f.banyak, f.nama_barang, f.kode_satuan, f.duration, f.status, f.signa, f.dosis 
									, f.kode_trans_d, COALESCE(z.diberi,0) as diberi, td.kode_gk, x.selling AS harga,x.periode_id 
									, f.kode_trans_d_awal, mb.komposisi AS zat_aktif, s.sdesc AS zat_aktif2, f.harga_satuan, f.peringatan, f.jumlah
									, f.waktu_minum, f.waktu_minum_tambahan, f.satuan_dosis, f.dosis_udd
                  , f.jumlah_udd
							FROM transaksi_daily td 
									JOIN transaksi_daily_d f ON (td.kode_trans = f.kode_trans)
									LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id, sum(tr.banyak) as diberi 
														 FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
														 GROUP BY t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id
									) z ON (z.kode_trans_daily=td.kode_trans AND z.kode_trans_d_daily=f.kode_trans_d_awal AND z.kode_brg=f.kode_brg)
									LEFT JOIN mst_harga_perusahaan x ON(x.kode_brg=f.kode_brg AND x.hcid=$hcid AND x.fgid=$fgid AND x.periode_id = z.periode_id) 
									LEFT JOIN mst_barang mb ON (f.kode_brg=mb.kode_brg)
									LEFT JOIN signa s ON(s.scode=mb.komposisi AND s.type=5)
							WHERE td.noreg=$regpid
									AND td.kode_trans = '$id_resep'
									AND td.type_data='1'
							ORDER BY td.kode_trans DESC, f.kode_trans_d ASC";

			$rs = $base->dbquery($sqld);
			$kode_gk_edit = $rs->fields['kode_gk'];
			$par_row = 0;
			while (!$rs->EOF)
			{
        $myrand =  mt_rand();
				$ktrans_daily = $rs->fields['kode_trans'];
				$kbrg_daily   = $rs->fields['kode_brg'];
				
				$ceksubstr = substr($rs->fields['jumlah_udd'],-3);
				if($ceksubstr=='.00') $jumlah = @intval($rs->fields['jumlah_udd']); else $jumlah = $rs->fields['jumlah_udd'];
				//$ceksubstr = substr($rs->fields['banyak'],-3);
				//if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak']); else $jumlah = $rs->fields['banyak'];

				/*$ceksubstr = substr($rs->fields['jumlah'],-3);
				if($ceksubstr=='.00') $jumlah = @intval($rs->fields['jumlah']); else $jumlah = $rs->fields['jumlah'];*/
				
				//signanya
				$found = false;
				$rs_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
				$cbsigna  = '<select id="signa[]" name="signa[]" onchange="changesigna(this);">';
				while(!$rs_signa->EOF)
				{
					$selected = '';
					if($rs_signa->fields['scode']==$rs->fields['signa']){ 
						$found = true;
						$selected = ' selected="selected" ';
					}
					$cbsigna .= '<option value="'.$rs_signa->fields['scode'].'" '.$selected.'>'.$rs_signa->fields['sdesc'].'</option>';
					$rs_signa->movenext();
				}
				$cbsigna .= "</select>";
				if(($rs->fields['signa']=='')||($found==false)){
					$cbsigna .= '<div style="padding-top:3px" class="signatek"><input type=text name="signa_text[]" id="signa_text[]" value="'.$rs->fields['signa'].'" /></div>';
				}else{
					$cbsigna .= '<div class="signatek" style="padding-top:3px;display:none;"><input type=text name="signa_text[]" id="signa_text[]" /></div>';
				}
				
				$status = ($rs->fields['status']=='2')? 'STOP' : '' ;
				$kode_brg = $rs->fields['kode_brg'];
				$nama_brg = $rs->fields['nama_barang'];
				$kode_satuan = $rs->fields['kode_satuan'];
				$hari = @intval($rs->fields['duration']);
				$diberi = @intval($rs->fields['diberi']);
				$signa = $cbsigna;
				# $dosis = $rs->fields['dosis'];
				$dosis = $rs->fields['dosis_udd'];
				$harga = $rs->fields['harga_satuan'];
				$zat_aktif = $rs->fields['zat_aktif'];
				$zat_aktif2 = $rs->fields['zat_aktif2'];
				$periode_id = $rs->fields['periode_id'];
				$kode_trans_d_awal = $rs->fields['kode_trans_d_awal'];
				$iter = $rs->fields['iter'];
				$instruksi_tambahan = $rs->fields['peringatan'];
				$waktu_minum = $rs->fields['waktu_minum'];
				$waktu_minum_tambahan = $rs->fields['waktu_minum_tambahan'];
				$satuan_dosis = $rs->fields['satuan_dosis'];
				
				$addItem = '';

				if ( $rs->fields['kode_brg'] == 'OBT00000' )
				{
					$addItem = "addItem_racikan('$kode_brg', '$nama_brg', '$kode_satuan', '$jumlah', '$hari', '$diberi', '$status', '$cbsigna','$dosis','','$harga','$zat_aktif','$zat_aktif2','$periode_id','$kode_trans_d_awal','$iter','$instruksi_tambahan','$waktu_minum', '$waktu_minum_tambahan', '$satuan_dosis', '".$par_row."_".$myrand."');";
				} 
				else
				{
					$addItem = "addItem('$kode_brg', '$nama_brg', '$kode_satuan', '$jumlah', '$hari', '$diberi', '$status', '$cbsigna', '','$harga','$zat_aktif','$zat_aktif2','$dosis','$periode_id','$kode_trans_d_awal','$iter','$instruksi_tambahan','$waktu_minum', '$waktu_minum_tambahan', '$satuan_dosis');";
				}
				
				$tpl->assignDynamic('row',array(
					'kode_brg'		=> $rs->fields['kode_brg'],
					'nama_brg'		=> $rs->fields['nama_barang'],
					'kode_satuan'	=> $rs->fields['kode_satuan'],
					'jumlah'		  => $jumlah,
					'hari'			  => @intval($rs->fields['duration']),
					'diberi'		  => @intval($rs->fields['diberi']), //$vdiberi,
					'status'		  => ($rs->fields['status']=='2')? 'STOP' : '',
					'signa'			  => $cbsigna,
					'dosis'			  => $rs->fields['dosis'],
					'VHARGA'		  => $rs->fields['harga'],
					'SIGNAFREE'		=> '',
					'VaddItem'		=> $addItem,
				));
				
				//B:detail racikan
				if($kode_brg=='OBT00000') {
					$sql_puyer = "SELECT a.*, c.dosis, c.komposisi AS zat_aktif, d.sdesc AS zat_aktif2
												FROM transaksi_daily_puyer_d a
														JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
														LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
														LEFT JOIN signa d ON(d.scode=c.komposisi AND d.type=5)
												WHERE b.kode_trans_d=".$rs->fields['kode_trans_d']."
												ORDER BY a.kode_trans_d_pd
											";
					$rs_puyer = $base->dbQuery($sql_puyer);
					
					$no2 = 1;
					$addItemPuyer = "";
					while(!$rs_puyer->EOF) 
					{						
						$kode_brg = $rs_puyer->fields['kode_brg'];
						$nama_brg = $rs_puyer->fields['nama_barang'];
						$kode_satuan = $rs_puyer->fields['kode_satuan'];
						$jumlah = $rs_puyer->fields['banyak'];
						$hari = @intval($rs->fields['duration']);
						$diberi = @intval($rs->fields['diberi']);
						$status = ($rs->fields['status']=='2')? 'STOP' : '' ;
						$signa = $cbsigna;
						# $dosis = $rs_puyer->fields['dosis'];
						$dosis = floatVal($rs_puyer->fields['jumlah']);
						$harga = $rs_puyer->fields['harga_satuan'];
						$zat_aktif = $rs_puyer->fields['zat_aktif'];
						$zat_aktif2 = $rs_puyer->fields['zat_aktif2'];
						$periode_id = $rs_puyer->fields['periode_id'];
						$list_satuan = $rs_puyer->fields['list_satuan'];
						
						$ceksubstr = substr($rs_puyer->fields['banyak'],-3);
						if($ceksubstr=='.00') $jumlah = @intval($rs_puyer->fields['banyak']); else $jumlah = $rs_puyer->fields['banyak'];
						
						//add_detail_racikan(parentRow,kode_brg,nama_brg,kode_satuan,jumlah=0,hari='',diberi='',status='',xsigna='', dosis,signa_free='',harga, zat_aktif, zat_aktif2,periode_id,list_satuan)
						$addItemPuyer .= "add_detail_racikan('$par_row"."_".$myrand."','$kode_brg','$nama_brg','$kode_satuan','$jumlah','$hari','','','', '1','','$harga', '$zat_aktif', '$zat_aktif2','$periode_id','$list_satuan', $jumlah);";
						$no2++;
						$rs_puyer->moveNext();
					}
					$par_row = $no2 ;
				} else {
					$addItemPuyer='';
				}
				$tpl->assignDynamic('row',array(
					'VaddItemPuyer'		=> $addItemPuyer,
				));
				//E:detail racikan
				
				$tpl->parseConcatDynamic('row');
				$par_row++;
				$rs->moveNext();
			}
		}
		
		# combo jam mulai
		$combo_jam_mulai = '<select name="jam_mulai" id="jam_mulai" style="float: left; width:35%; text-align:center;">';
		$combo_jam_mulai .= '<option></option>';
		foreach (range(0,22,2) as $v) {
			$jam = str_pad($v,2,'0',STR_PAD_LEFT);
			$combo_jam_mulai .= '<option value="'.$v.'"> '.$jam.'.00 </option>';
		}
		$combo_jam_mulai .= '</select>';

		//footer list
		$tpl->assign(array(
			'COMBO_JAM_MULAI' => $combo_jam_mulai,
			'simpan_data' 	=> $base->getLang('Simpan'),
			'Tutup' 		    => $base->getLang('Tutup'),
			'kode_gk_edit' 	=> $kode_gk_edit,
		));
		//  <(^_^<) end header (>^_^)>
    
		$this->tpl   = $tpl;
	} /*}}}*/
      
    function sub_resep_daily_v2_asli($base)/*{{{*/
	{
        #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $page = $this->get_var('page');
        $tpl = $base->_get_tpl('dadose_list.html');
        $pid 		= $this->get_var('pid');
        $regpid	 	= $this->get_var('regpid');
        $id_resep 	= $this->get_var('id_resep');
        $kode_gk 	= $this->get_var('kode_gk');
        $nores 		= $this->get_var('nores');
		$vtgl_beri 	= $this->get_var('vtgl_beri');
		$from 		= $this->get_var('from','daily_dose');
		$type_data  = $this->get_var('type_data',1); //ini hardcode ke 2 karena koding daily & resep elektronik dah dipisahin
        
		// bill sudah confirm
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		if($this->is_orderable($base,$regpid)==false && $tambahan_kasir != 'yes')
		{
			$tpl->assign('VMSG','<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>');  
			$tpl->assign(array(
			'VDISPLAY' => 'style="display:none"',
			'HIDE'     => 'display: none;',
			'DISABLE1' => 'onload="return disable_form(document.all);"',
			'DISABLE'  => 'disabled'
			));
		}
		else
		{
			$tpl->assign(array(
			'VMSG'     => '',
			'VDISPLAY' => '',
			'DISABLE1' => '',
			'DISABLE'  => ''
			));
		}

		if(empty($id_resep)){
			if(empty($nores)){
				$nores = $this->_create_daily_nores($base, date('d-m-Y'));    
			}
			if(empty($vtgl_beri)){
				$vtgl_beri= $this->get_var('tgl_beri',date('d-m-Y'));
			}
		}else{
			$nores    = $base->dbGetOne("SELECT no_resep FROM transaksi_daily WHERE kode_trans='".$id_resep."' AND type_data='1' "); 		
			$vtgl_beri = $base->dbGetOne("SELECT to_char(tgl_resep,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$id_resep."' AND type_data='1' ");
		}
                
        //cbdokter--------------
		$sqldok = "SELECT nama,pid FROM list_dokter";
        $resdok = $base->dbquery($sqldok);
		$dok_id = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
		$cbdok	=  $resdok->getMenu2('dr_id',$dok_id,false,false,0,' class="textbox" id="dr_id" ');
		//cbapotek--------------
		if(!empty($id_resep))
		{
			// echo"1";
			$sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                   WHERE is_apotek = '1' {$addGudang} and kode_otoritas_d = $kode_gk AND is_show is true ORDER BY otoritas_d asc";
		}
		else
		{
			// echo"2";
			$list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_ip'");
			if($list_gudang=='') $list_gudang = 0;
			$list_gudang = str_replace(";",",",$list_gudang);
			
            /*if($type_data=='2')
                $addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";
            else
                $addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";*/
                
            $addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";
			
			$sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                       WHERE is_apotek = '1' {$addGudang} AND is_show is true 
					   ORDER BY kode_otoritas_d asc";
    	}
    	/*echo"<pre>";
    	print_r($sqlapt);
    	echo"</pre>";*/
		$resapt = $base->dbquery($sqlapt);
		$dis=' refreshItem();';
		$cbruang = $resapt->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onchange="'.$dis.'"');
        
		$rs_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
	    $cbsigna  = "<select id='signa[]' name='signa[]' onchange='changesigna(this);'>";
        while(!$rs_signa->EOF)
		{
		    $cbsigna .= "<option value='".$rs_signa->fields['scode']."'>".$rs_signa->fields['sdesc']."</option>";
			$rs_signa->movenext();
        }
		$cbsigna .= "</select>";
		$cbsigna .= "<div style='padding-top:3px' class='signatek'><input type=text name='signa_text[]'  id='signa_text[]' /></div>";
		
        $sql_utama = "SELECT D.hcid, F.fgid, (p.name_real||' '||coalesce(p.name_marga,'')) as nama, no_reg
					  FROM regpatient A
					  INNER JOIN person p ON (A.pid = p.pid AND p.pid='$pid')
					  INNER JOIN hotel_bed B ON A.current_bed_nr = B.hbid
					  INNER JOIN hotel_room C ON B.hrid = C.hrid
					  INNER JOIN hotel_class D ON C.hcid = D.hcid
					  LEFT JOIN insurance_firm F ON A.ifirm_id = F.ifirm_id
					  WHERE A.regpid=$regpid ";	
		$rs_utama = $base->dbquery($sql_utama);
		$hcid = ($rs_utama->fields['hcid'])? $rs_utama->fields['hcid'] : 0;
		$fgid = ($rs_utama->fields['fgid'])? $rs_utama->fields['fgid'] : 1;
		$tpl->assign(array(
		'HCID'			=> $hcid,
		'FGID'			=> $fgid,
        'VPASIEN' 		=> $rs_utama->fields['nama'],
		'VREGPIDNEW' 	=> $rs_utama->fields['no_reg'],
		
        'VNORES'  		=> $nores,
        'VDOK'	  		=> $cbdok,
        'VRUANG'  		=> $cbruang,
        'VTGL_BERI' 	=> $vtgl_beri,
		'ID_RESEP'  	=> $id_resep,
        'REGPID'    	=> $regpid,
		'PID'    		=> $pid,
		'KODE_GK'		=> $kode_gk,
		'VCB_SIGNA'     => $cbsigna,
		'FROM'			=> $from,
		'VTYPE_DATA'    => $type_data,
        ));
        
		$tpl->assign(array(
		'PASIEN'  	=> $base->getlang('Nama Pasien'),
        'NOREG'   	=> $base->getlang('No Registrasi'),
        'DOK'     	=> $base->getLang('Dokter'),
        'NORES'	  	=> $base->getLang('No Kode Resep'),
        'RUANG'	  	=> $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
        'TGL_BERI'	=> $base->getLang('Tgl Pemberian'),
		
		'List_Resep_Daily' 	=> $base->getLang('List resep daily'),
        'No' 				=> $base->getLang('No'),
		'Kode_Item' 		=> $base->getLang('Kode Obat'),
        'Nama_Item' 		=> $base->getLang('Nama Obat'),
		'Stok_Apotek'		=> $base->getLang('Stok Apotek'),
        'tgl_pemberian_obat'=> $base->getLang('Tanggal Beri'),   	 
		'Pemakaian_Obat' 	=> $base->getLang('Pemberian Per Hari'), 
        'Qty' 				=> $base->getLang('QTY'),
		'Satuan' 			=> $base->getLang('SAT'),
		'Harga' 			=> $base->getLang('Harga'),
		'Jumlah_Hari' 		=> $base->getLang('Jumlah Hari'),  	 
		'Total_Jumlah' 		=> $base->getLang('Total Jml Obat'),
		'Dosis' 			=> $base->getLang('Dosis'),
		'Signa' 			=> $base->getLang('Signa'),
		'Jumlah_Diberi' 	=> $base->getLang('Jml Obat Diberi'),
		'Status' 			=> $base->getLang('Status'),
		'Fungsi' 			=> $base->getLang('&nbsp;&nbsp;Fungsi&nbsp;&nbsp;'),       
		'PAGE' => $page,
		));

        
        //list tabel
        $tpl->defineDynamicBlock('row');
        if(empty($id_resep)){
            $tpl->assign('row','');
        }else{
			$sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, 
							f.kode_brg, f.banyak, f.nama_barang, f.kode_satuan, f.duration, f.status, f.signa, f.dosis, 
							COALESCE(z.diberi,0) as diberi, td.kode_gk, x.selling AS harga
					FROM transaksi_daily td 
					JOIN transaksi_daily_d f ON (td.kode_trans = f.kode_trans)
					LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_brg, tr.periode_id, sum(tr.banyak) as diberi 
					 			FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
								GROUP BY t.kode_trans_daily, tr.kode_brg, tr.periode_id
					 			) z ON (z.kode_trans_daily=td.kode_trans AND z.kode_brg=f.kode_brg)
					LEFT JOIN mst_harga_perusahaan x ON(x.kode_brg=f.kode_brg AND x.hcid=$hcid AND x.fgid=$fgid AND x.periode_id = z.periode_id) 
					WHERE td.noreg=$regpid
					  AND td.kode_trans = '$id_resep'
					  AND td.type_data='1'";
			//echo "<pre>$sqld </pre>";	
			$rs = $base->dbquery($sqld);
			$kode_gk_edit = $rs->fields['kode_gk'];
			while (!$rs->EOF)
			{
				$ktrans_daily = $rs->fields['kode_trans'];
				$kbrg_daily   = $rs->fields['kode_brg'];
				$ceksubstr = substr($rs->fields['banyak'],-3);
				if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak']); else $jumlah = $rs->fields['banyak'];
				
				//signanya
				$found = false;
				$rs_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
				$cbsigna  = '<select id="signa[]" name="signa[]" onchange="changesigna(this);">';
				while(!$rs_signa->EOF)
				{
					$selected = '';
					if($rs_signa->fields['scode']==$rs->fields['signa']){ 
						$found = true;
						$selected = ' selected="selected" ';
					}
					$cbsigna .= '<option value="'.$rs_signa->fields['scode'].'" '.$selected.'>'.$rs_signa->fields['sdesc'].'</option>';
					$rs_signa->movenext();
				}
				$cbsigna .= "</select>";
				if(($rs->fields['signa']=='')||($found==false)){
					$cbsigna .= '<div style="padding-top:3px" class="signatek"><input type=text name="signa_text[]" id="signa_text[]" value="'.$rs->fields['signa'].'" /></div>';
				}else{
					$cbsigna .= '<div class="signatek" style="padding-top:3px;display:none;"><input type=text name="signa_text[]" id="signa_text[]" /></div>';
				}
            	$tpl->assignDynamic('row',array(
				'kode_brg'		=> $rs->fields['kode_brg'],
				'nama_brg'		=> $rs->fields['nama_barang'],
				'kode_satuan'	=> $rs->fields['kode_satuan'],
				'jumlah'		=> $jumlah,
				'hari'			=> @intval($rs->fields['duration']),
				'diberi'		=> @intval($rs->fields['diberi']), //$vdiberi,
				'status'		=> ($rs->fields['status']=='2')? 'STOP' : '',
				'signa'			=> $cbsigna,
				'dosis'			=> $rs->fields['dosis'],
				'VHARGA'		=> $rs->fields['harga'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
            }
			
		}
        //footer list


			# combo jam mulai
			$combo_jam_mulai = '<select name="jam_mulai" id="jam_mulai" style="width:25%; text-align:center;">';
			$combo_jam_mulai .= '<option></option>';
			foreach (range(0,22,2) as $v) {
				$jam = str_pad($v,2,'0',STR_PAD_LEFT);
				$combo_jam_mulai .= '<option value="'.$v.'"> '.$jam.'.00 </option>';
			}
			$combo_jam_mulai .= '</select>';

        $tpl->assign(array(
        	'COMBO_JAM_MULAI' => $combo_jam_mulai,
        'simpan_data' 	=> $base->getLang('Simpan'),
        'Tutup' 		=> $base->getLang('Tutup'),
		'kode_gk_edit' 	=> $kode_gk_edit,
        ));
        //  <(^_^<) end header (>^_^)>
        
        $this->tpl   = $tpl;
    } /*}}}*/
    
    function _create_daily_nores($base, $tgl)/*{{{*/
	{
        if(!$tgl) $tgl = date('d-m-Y');
		$xtgl = explode("-",$tgl);
		$xtgl	= $xtgl[2].$xtgl[1].$xtgl[0];
		$pranores = "IP".$xtgl;
        $ceknores = $base->dbGetOne("SELECT count(no_resep) as JML 
									 FROM transaksi_daily 
									 WHERE upper(no_resep) like upper('$pranores%%')
									   AND type_data='1'");
        if($ceknores==''){
            $nores = $pranores."0001"; 
        }else{
            $lastdata   = $base->dbGetOne("SELECT no_resep 
										   FROM transaksi_daily 
										   WHERE upper(no_resep) like upper('$pranores%%') 
										     AND type_data='1'
										   ORDER BY no_resep desc");
            $subnores   = substr($lastdata,-4);
            $ppnores    = $subnores+1;
            $nores      = $pranores.str_pad($ppnores,4,'0',STR_PAD_LEFT);
        }
        return $nores;
    } /*}}}*/
	

  function sub_act_resep_daily_v2($base)/*{{{*/
	{
		# $base->db->debug = true;
		$page = $this->get_var('page');
		// echo "<pre>";print_r($this->P);print_r($this->Q);echo "</pre>"; //die();
		
		if(!empty($this->P['kode_brg'])){
			//variabel input ::
			$id_resep	  = $this->get_var('id_resep');
			$regpid		  = $this->get_var('regpid');
			$pid		    = $this->get_var('pid');
			$noreg_new	= $this->get_var('noreg_new');
			$nores_in	  = $this->get_var('nores_in');
			$dr_id		  = $this->get_var('dr_id');
			$kode_gk	  = $this->get_var('kode_gk');
			
			$xtgl_beri	= $this->get_var('tgl_beri');
			$xtgl_beri2 = explode("-",$xtgl_beri);
			$tgl_beri	  = $xtgl_beri2[2]."-".$xtgl_beri2[1]."-".$xtgl_beri2[0];
		
			$kode_brg	    = $this->get_var('kode_brg');
			//$tipe_harga	= $this->get_var('tipe_harga');
			//$harga_real	= $this->get_var('harga_real');
			//$harga_umum	= $this->get_var('harga_umum');
			$nama_brg	    = $this->get_var('nama_brg');
			$qty_apotek	  = $this->get_var('qty_apotek');
			$jumlah		    = $this->get_var('jumlah');
			$kode_satuan  = $this->get_var('kode_satuan');
			$hari		      = $this->get_var('hari');
			$total		    = $this->get_var('total');
			$dosis		    = $this->get_var('dosis');
			$dosis_asli		= $this->get_var('dosis_asli');
			$signa		    = $this->get_var('signa');
			$signa_text	  = $this->get_var('signa_text');
			$diberi		    = $this->get_var('diberi');
			$status		    = $this->get_var('status');
			$from		      = $this->get_var('from');
			$type_data	  = $this->get_var('type_data','1');
			
			$row_parent   = $this->get_var('row_parent');
			$is_racikan   = $this->get_var('is_racikan');
			$head_racikan = $this->get_var('head_racikan');
			$list_satuan 	= $this->get_var('list_satuan');
			$harga 				= $this->get_var('harga');
			$iter 				= $this->get_var('iter');
			$kode_trans_d_awal 				= $this->get_var('kode_trans_d_awal');
			
			# s: tambahan omni
			$jam_mulai = $this->get_var('jam_mulai');
			$instruksi_tambahan = $this->get_var('instruksi_tambahan');
			$waktu_minum1 = $this->get_var('waktu_minum1','');
	    $waktu_minum2 = $this->get_var('waktu_minum2','');
	    $waktu_minum3 = $this->get_var('waktu_minum3','');
	    $waktu_minum4 = $this->get_var('waktu_minum4','');
	    $waktu_minum5 = $this->get_var('waktu_minum5','');
			$waktu_minum_tambahan = $this->get_var('waktu_minum_tambahan');
			$satuan_dosis = $this->get_var('satuan_obat');
			$randomId = $this->get_var('randomId');
			# e: tambahan omni
			
			$id_detail_brg_puyer = array();
      
			$base->db->beginTrans();
			if ($id_resep == '')
			{
				//ceknores jika ada generate lag
				$ceknores = $base->dbGetOne("SELECT count(no_resep) as jml FROM transaksi_daily where upper(no_resep) = upper('".$nores_in."')");
				if($ceknores > 0)
				{				
					$nores_in = $this->_create_daily_nores($base, $xtgl_beri);
				}
				//init array insert
				$isi_tdaily['nama_pasien']   = $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'");
				$isi_tdaily['tanggal']	     = $tgl_beri;
				$isi_tdaily['kode_dr']		   = $dr_id;
				$isi_tdaily['total']		     = 0;
				$isi_tdaily['noreg']		     = $regpid;
				$isi_tdaily['kode_trans']    = $base->dbGetOne("select nextval('public.transapotik_daily_seq') as tid");
				$isi_tdaily['kode_gk']		   = $kode_gk;
				$isi_tdaily['no_resep']      = $nores_in;
				$isi_tdaily['nama_user']     = $base->dbGetOne("select name_real from person where pid='".$this->S['userdata']->pid."'");
				$isi_tdaily['is_paid']		   = 't';
				$isi_tdaily['is_paketrawat'] = 't';
				$psn_prshn                   = $base->dbGetOne("select ifirm_id from regpatient where regpid='".$regpid."'");
				$isi_tdaily['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
				$isi_tdaily['modify_id'] 	   = $this->S['userdata']->pid;
				$isi_tdaily['create_id'] 	   = $this->S['userdata']->pid;
				$isi_tdaily['modify_time']	 = 'now()';
				$isi_tdaily['create_time']	 = 'now()';
				$isi_tdaily['tgl_resep']	   = $tgl_beri;
				$isi_tdaily['total_nett']	   = 0;
				$tipe_admit                  = $this->get_admit_type($base,$regpid);
				$isi_tdaily['asal_pasien']	 = ($tipe_admit == '0')?'RAWAT INAP':'RAWAT JALAN';
				$isi_tdaily['norm'] 		     = $pid;
				$isi_tdaily['type_data'] 	   = $type_data;
				$isi_tdaily['noreg_new']	   = $noreg_new;
				$isi_tdaily['keterangan']	   = '';
				$isi_tdaily['jam_mulai']	   = $jam_mulai;
				//insert ke transaksi

				if ( $from == 'newsoap' )
	      	$isi_tdaily['is_draft'] = 't';
	     	else
	     		$isi_tdaily['is_draft'] = 'f';
				
				$sql_ft       = "SELECT * FROM transaksi_daily WHERE 1=2";
				$field_tdaily = $base->dbquery($sql_ft);
				$sql_insert   = $base->db->getInsertSQL($field_tdaily,$isi_tdaily);
				$ok           = $base->dbquery($sql_insert);
				$kodetransnya = $isi_tdaily['kode_trans'];
			}else{
				//edit nya resep
				$isi_tdaily['kode_dr']		  = $dr_id;
				$isi_tdaily['kode_gk']		  = $kode_gk;
				$isi_tdaily['modify_id']	  = $this->S['userdata']->pid;
				$isi_tdaily['modify_time']	= 'now()';
				$isi_tdaily['tgl_resep']	  = $tgl_beri;
				$isi_tdaily['jam_mulai']	  = $jam_mulai;

				if ( $from == 'newsoap' )
	      	$isi_tdaily['is_draft'] = 't';
	     	else
	     		$isi_tdaily['is_draft'] = 'f';
				
				$sql_ft       = "SELECT * FROM transaksi_daily WHERE kode_trans='".$id_resep."'";
				$field_tdaily = $base->dbquery($sql_ft);		
				$sql_update   = $base->db->getUpdateSQL($field_tdaily,$isi_tdaily);
				$ok           = $base->dbquery($sql_update);
				$kodetransnya = $id_resep;
				//delete detail sebelumnya dan insert yg baru
				$base->dbQuery("DELETE FROM transaksi_daily_d WHERE kode_trans='".$id_resep."'");
			}
			
			$sql = "SELECT * FROM transaksi_daily_d WHERE 1=2";
			$rss = $base->dbquery($sql);
			
			$sql_puyer = "SELECT * FROM transaksi_daily_puyer_d WHERE 1=2";
			$rs_puyer = $base->dbquery($sql_puyer);

			$resep_elektronik   = "Input Elektronik : \\n";
    	$resep_elektronik  .= "----------------------------- \\n";
		
			foreach($kode_brg as $k=>$v)
			{
				# init array insert
				$isi_tdaily_d = array();
				
				# $isi_tdaily_d['signa']       = ($signa[$k]=='')? $signa_text[$k] : $signa[$k];

				# s: kebutuhan medication chart
				$isi_tdaily_d['banyak_udd']   = $total[$k];
				$isi_tdaily_d['jumlah_udd']   = $jumlah[$k];
				$isi_tdaily_d['dosis_udd']    = $dosis[$k];
				# e: kebutuhan medication chart
				
				$isi_tdaily_d['kode_brg']    	= $v;
				$isi_tdaily_d['banyak']      	= $jumlah[$k] * $dosis[$k];
				$isi_tdaily_d['kode_trans']  	= $kodetransnya;
				$isi_tdaily_d['kode_satuan'] 	= $kode_satuan[$k];
				$isi_tdaily_d['signa']       	= $jumlah[$k] .' x '. $dosis[$k] .' '. $kode_satuan[$k];
				$isi_tdaily_d['dosis']       	= $dosis_asli[$k];
				
				$isi_tdaily_d['nama_barang'] 	= $nama_brg[$k];
				$isi_tdaily_d['is_dijamin']  	= ($tipe_harga[$k] == 'hargaumum' || $psn_prshn == "") ? 'f' : 't';
				$isi_tdaily_d['duration']    	= $hari[$k];
				$isi_tdaily_d['status']      	= (strtoupper($status[$k])=='STOP')? '2' : '1'; //2=stop 1=Aktif;

				if ( strtoupper($status[$k]) == 'STOP' ) {
					$isi_tdaily_d['tanggal_stop'] = 'NOW()';
				}

				$isi_tdaily_d['harga_satuan'] = $harga[$k];
				$isi_tdaily_d['iter'] 				= $iter[$k];
				$isi_tdaily_d['peringatan'] 	= $instruksi_tambahan[$k];

				# s : baru omni 
			 	$waktu_minum = array();

			 	$idx_waktu_minum = $randomId[$k];

			 	if ( $waktu_minum1[$idx_waktu_minum] ) array_push($waktu_minum, $waktu_minum1[$idx_waktu_minum]);
			 	if ( $waktu_minum2[$idx_waktu_minum] ) array_push($waktu_minum, $waktu_minum2[$idx_waktu_minum]);
			 	if ( $waktu_minum3[$idx_waktu_minum] ) array_push($waktu_minum, $waktu_minum3[$idx_waktu_minum]);
			 	if ( $waktu_minum4[$idx_waktu_minum] ) array_push($waktu_minum, $waktu_minum4[$idx_waktu_minum]);
			 	if ( $waktu_minum5[$idx_waktu_minum] ) array_push($waktu_minum, $waktu_minum5[$idx_waktu_minum]);

			 	$isi_tdaily_d['waktu_minum'] = implode(',',$waktu_minum);
			 	$isi_tdaily_d['waktu_minum_tambahan'] 	= $waktu_minum_tambahan[$k];
			 	$isi_tdaily_d['satuan_dosis'] = $satuan_dosis[$k];
				
				$simbol_r = "R/ ";

				if($is_racikan[$k] == 't')
				{
					if($head_racikan[$k] == 't')
					{
						$isi_tdaily_d['kode_trans_d']= $base->dbgetOne("select nextval('public.transapotik_daily_d_seq') as tdid");
						$isi_tdaily_d['kode_trans_d_awal'] = ($kode_trans_d_awal[$k]=='') ? $isi_tdaily_d['kode_trans_d'] : $kode_trans_d_awal[$k];
						$kode_trans_d[$row_parent[$k]] = $isi_tdaily_d['kode_trans_d'];
						$sql_insert = $base->db->getInsertSQL($rss,$isi_tdaily_d);
						$ok  = $base->dbquery($sql_insert);
					}
					else
					{
						$simbol_r = "    ";
						$tdaily_p_d['kode_trans']  = $kodetransnya;
						$tdaily_p_d['kode_trans_d'] = $kode_trans_d[$row_parent[$k]];
						$tdaily_p_d['kode_brg'] = $isi_tdaily_d['kode_brg'];
						$tdaily_p_d['banyak'] = $isi_tdaily_d['banyak'];
						$tdaily_p_d['jumlah'] = $isi_tdaily_d['jumlah'];
						$tdaily_p_d['kode_satuan'] = $isi_tdaily_d['kode_satuan'];
						$tdaily_p_d['nama_barang'] = $isi_tdaily_d['nama_barang'];
						$tdaily_p_d['harga_satuan'] = $isi_tdaily_d['harga_satuan'];
						$tdaily_p_d['kode_gk_obat_puyer'] = $kode_gk;
						$tdaily_p_d['kode_trans_d_pd'] = $base->dbgetOne("select nextval('public.transapotik_daily_d_d_seq') as tdidd");
						$tdaily_p_d['list_satuan'] = $list_satuan[$k];
						# $tdaily_p_d['id_detail_brg_puyer'] = $list_satuan[$k];
						
						$sql_insert = $base->db->getInsertSQL($rs_puyer,$tdaily_p_d);
						$ok  = $base->dbquery($sql_insert); 
					}
				}
				else
				{
					$isi_tdaily_d['kode_trans_d']= $base->dbgetOne("select nextval('public.transapotik_daily_d_seq') as tdid");
					$isi_tdaily_d['kode_trans_d_awal'] = ($kode_trans_d_awal[$k]=='') ? $isi_tdaily_d['kode_trans_d'] : $kode_trans_d_awal[$k];
					$sql_insert = $base->db->getInsertSQL($rss,$isi_tdaily_d);
					$ok  = $base->dbquery($sql_insert);    
				}

				$resep_elektronik .= $simbol_r.htmlspecialchars($nama_brg[$k])." ".$kode_satuan[$k]." (".$this->romanNumerals(number_format($jumlah[$k])).") ".$isi_tdaily_d['signa']."\\n";

			}

			if($base->db->debug)
			{
				$base->db->rollbackTrans();
				die('DEBUG sub_act_resep_daily_v2');
			}
			if($ok)
			{
				$base->db->commitTrans();

				if ( $from == 'newsoap' ) {
					die('<script>
                alert("Proses input resep berhasil & sedang dalam proses !");
                window.opener.PatientNotes.setvaluePrescription(\''.$resep_elektronik.'\', '.$kodetransnya.');
                window.close();
             </script>');
				}

				if($page == 'pengkajian_ranap_obat')
					die('<script language="javascript">alert("Proses input resep berhasil & sedang dalam proses !");window.opener.location.reload();window.close();</script>');
					
				die('<script language="javascript">alert("Proses input resep berhasil & sedang dalam proses !");window.opener.location.reload();window.close();</script>');
			}
			else
			{
				$base->db->rollbackTrans();
				die('<script language="javascript">alert("Proses input resep gagal !");window.location.replace("?mod=patient_obat_daily_v2&cmd=resep_daily_v2&regpid='.$regpid.'&pid='.$pid.'");</script>');
			}
		}
	}/*}}}*/

	function romanNumerals($num)/*{{{*/ 
	{
		$n = intval($num);
		$res = '';
		
		/*** roman_numerals array  ***/
		$roman_numerals = array(
			'M'  => 1000,
			'CM' => 900,
			'D'  => 500,
			'CD' => 400,
			'C'  => 100,
			'XC' => 90,
			'L'  => 50,
			'XL' => 40,
			'X'  => 10,
			'IX' => 9,
			'V'  => 5,
			'IV' => 4,
			'I'  => 1
		);
		
		foreach ($roman_numerals as $roman => $number) 
		{
			/*** divide to get  matches ***/
			$matches = intval($n / $number);

			 /*** assign the roman char * $matches ***/
			$res .= str_repeat($roman, $matches);

			 /*** substract from the number ***/
			$n = $n % $number;
		}

		return $res;
	}/*}}}*/

	function sub_act_resep_daily_v2_asli($base)/*{{{*/
  {
		# $base->db->debug = true;
		$page = $this->get_var('page');

		if(!empty($this->P['kode_brg']))
		{
			# variabel input
			$id_resep		= $this->get_var('id_resep');
			$regpid			= $this->get_var('regpid');
  		$pid				= $this->get_var('pid');
			$noreg_new	= $this->get_var('noreg_new');
  		$nores_in		= $this->get_var('nores_in');
			$dr_id			= $this->get_var('dr_id');
  		$kode_gk		= $this->get_var('kode_gk');
			
			$xtgl_beri	= $this->get_var('tgl_beri');
			$xtgl_beri2 = explode("-",$xtgl_beri);
			$tgl_beri		= $xtgl_beri2[2]."-".$xtgl_beri2[1]."-".$xtgl_beri2[0];
		
  		$kode_brg		= $this->get_var('kode_brg');
			# $tipe_harga	= $this->get_var('tipe_harga');
			# $harga_real	= $this->get_var('harga_real');
			# $harga_umum	= $this->get_var('harga_umum');
			$nama_brg		= $this->get_var('nama_brg');
			$qty_apotek	= $this->get_var('qty_apotek');
			$jumlah			= $this->get_var('jumlah');
			$kode_satuan= $this->get_var('kode_satuan');
			$hari				= $this->get_var('hari');
			$total			= $this->get_var('total');
			$dosis			= $this->get_var('dosis');
			$signa			= $this->get_var('signa');
			$signa_text	= $this->get_var('signa_text');
			$diberi			= $this->get_var('diberi');
			$status			= $this->get_var('status');
			$from				= $this->get_var('from');
			$type_data	= $this->get_var('type_data','1');

			$jam_mulai	= $this->get_var('jam_mulai');
            
			$base->db->beginTrans();
			if ($id_resep == '')
      {
        # ceknores jika ada generate lag
				$ceknores = $base->dbGetOne("SELECT count(no_resep) as jml FROM transaksi_daily where upper(no_resep) = upper('".$nores_in."')");

				if($ceknores > 0)
				{				
					$nores_in = $this->_create_daily_nores($base, $xtgl_beri);
				}

				# init array insert
				$isi_tdaily['nama_pasien']   	= $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'");
        $isi_tdaily['tanggal']	     	= $tgl_beri;
        $isi_tdaily['kode_dr']		 		= $dr_id;
      	$isi_tdaily['total']		 			= 0;
        $isi_tdaily['noreg']		 			= $regpid;
        $isi_tdaily['kode_trans']    	= $base->dbGetOne("select nextval('public.transapotik_daily_seq') as tid");
        $isi_tdaily['kode_gk']		 		= $kode_gk;
        $isi_tdaily['no_resep']      	= $nores_in;
				$isi_tdaily['nama_user']     	= $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
				$isi_tdaily['is_paid']		 		= 't';
				$isi_tdaily['is_paketrawat'] 	= 't';

				$psn_prshn = $base->dbGetOne("select ifirm_id from regpatient where regpid='".$regpid."'");

				$isi_tdaily['is_perusahaan'] 	= ($psn_prshn!="")?'t':'f';
        $isi_tdaily['modify_id'] 	 		= $_SESSION['userdata']->pid;
				$isi_tdaily['create_id'] 	 		= $_SESSION['userdata']->pid;
				$isi_tdaily['modify_time']	 	= 'now()';
				$isi_tdaily['create_time']	 	= 'now()';
				$isi_tdaily['tgl_resep']	 		= $tgl_beri;
        $isi_tdaily['total_nett']	 		= 0;

				$tipe_admit = $this->get_admit_type($base,$regpid);

				$isi_tdaily['asal_pasien']	 	= ($tipe_admit == '0')?'RAWAT INAP':'RAWAT JALAN';
				$isi_tdaily['norm'] 		 			= $pid;
				$isi_tdaily['type_data'] 	 		= $type_data;
        $isi_tdaily['noreg_new']	 		= $noreg_new;
        $isi_tdaily['keterangan']	 		= '';
        $isi_tdaily['jam_mulai']	 		= $jam_mulai;
        
        # insert ke transaksi
				$sql_ft       = "SELECT * FROM transaksi_daily WHERE 1=2";
				$field_tdaily = $base->dbquery($sql_ft);
				$sql_insert   = $base->db->getInsertSQL($field_tdaily,$isi_tdaily);
				$ok           = $base->dbquery($sql_insert);
				$kodetransnya = $isi_tdaily['kode_trans'];
			}
			else
			{
				# edit nya resep
				$isi_tdaily['kode_dr']			= $dr_id;
				$isi_tdaily['kode_gk']			= $kode_gk;
				$isi_tdaily['modify_id']		= $_SESSION['userdata']->pid;
				$isi_tdaily['modify_time']	= 'now()';
				$isi_tdaily['tgl_resep']		= $tgl_beri;
				$isi_tdaily['jam_mulai']		= $jam_mulai;
				
				$sql_ft       = "SELECT * FROM transaksi_daily WHERE kode_trans='".$id_resep."'";
				$field_tdaily = $base->dbquery($sql_ft);		
				$sql_update   = $base->db->getUpdateSQL($field_tdaily,$isi_tdaily);
				$ok           = $base->dbquery($sql_update);
				$kodetransnya = $id_resep;

				# delete detail sebelumnya dan insert yg baru
				$base->dbQuery("DELETE FROM transaksi_daily_d WHERE kode_trans='".$id_resep."'");
			}
			
			$sql = "SELECT * FROM transaksi_daily_d WHERE 1=2";
			$rss = $base->dbquery($sql);
			foreach($kode_brg as $k=>$v)
			{
        # init array insert
				$isi_tdaily_d['kode_brg']    = $v;
				$isi_tdaily_d['banyak']      = $jumlah[$k];
				$isi_tdaily_d['kode_trans']  = $kodetransnya;
				$isi_tdaily_d['kode_satuan'] = $kode_satuan[$k];
				$isi_tdaily_d['signa']       = ($signa[$k]=='')? $signa_text[$k] : $signa[$k];
				$isi_tdaily_d['dosis']       = $dosis[$k];
				$isi_tdaily_d['kode_trans_d']= $base->dbgetOne("select nextval('public.transapotik_daily_d_seq') as tdid");
				$isi_tdaily_d['nama_barang'] = $nama_brg[$k];
				$isi_tdaily_d['is_dijamin']  = ($tipe_harga[$k] == 'hargaumum' || $psn_prshn == "") ? 'f' : 't';
				$isi_tdaily_d['duration']    = $hari[$k];
				$isi_tdaily_d['status']      = (strtoupper($status[$k])=='STOP')? '2' : '1'; # 2=stop 1=Aktif;
				$sql_insert = $base->db->getInsertSQL($rss,$isi_tdaily_d);
				$ok  = $base->dbquery($sql_insert);
			}

			if($base->db->debug)
			{
				$base->db->rollbackTrans();
				die('DEBUG sub_act_resep_daily_v2');
			}

			if($ok)
      {
        $base->db->commitTrans();

        if ( $from == 'newsoap' ) {
        	die('<script>alert("Proses input resep berhasil & sedang dalam proses !"); window.opener.PatientNotes.setvaluePrescription(); </script>');
        }

        if($page == 'pengkajian_ranap_obat')
        	die('<script language="javascript">alert("Proses input resep berhasil & sedang dalam proses !");window.opener.location.reload();window.close();</script>');
        	
        die('<script language="javascript">alert("Proses input resep berhasil & sedang dalam proses !");window.opener.location.reload();window.close();</script>');
      }
      else
      {
        $base->db->rollbackTrans();
        die('<script language="javascript">alert("Proses input resep gagal !");window.location.replace("?mod=patient_obat_daily_v2&cmd=resep_daily_v2&regpid='.$regpid.'&pid='.$pid.'");</script>');
      }
		}
  } /*}}}*/
    
    /**
    * fungsi sub_cek_dailydose
    * digunakan untuk mengecek apakah obat dengan kode xxx sudah di inputkan pada hari ini untuk pasien yyy
    * @author : icep mulyana
    * 29-06-2012
    */
    function sub_cek_dailydose($base)/*{{{*/
		{
		  $datenow 		= date('Y-m-d');
	    $pid 				= $this->get_var('pid');
	    $regpid 		= $this->get_var('regpid');
	    $kode_brg 	= $this->get_var('kode_brg');
	    $xtgl_beri 	= $this->get_var('tgl_beri');
		  $type				= $this->get_var('type', '1');
		  $tgl_beri		= date('Y-m-d', strtotime($xtgl_beri));
	    $ditemukan 	= 0;

		  # $tgl_beri	= $xtgl_beri[2]."-".$xtgl_beri[1]."-".$xtgl_beri[0];
	    # $ada = $base->dbGetOne("SELECT b.kode_brg
	    #                        FROM transaksi_daily a JOIN transaksi_daily_d b ON(a.kode_trans = b.kode_trans)
	    #                        WHERE a.norm = '".$pid."' AND a.noreg='".$regpid."' AND a.type_data='1' 
	    #                        AND b.kode_brg='".$kode_brg."' AND date(a.tanggal)='".$tgl_beri."'");

	    $lama_hari = $base->dbGetOne("SELECT COALESCE(lama_hari,0) FROM mst_barang WHERE kode_brg = '$kode_brg'");

	    $ada = $base->dbGetOne("SELECT a.kode_trans
	                            FROM transaksi_daily a JOIN transaksi_daily_d b ON(a.kode_trans = b.kode_trans)
	                            WHERE a.norm = $pid AND a.type_data='$type' AND b.kode_brg='$kode_brg' 
	                            	AND date(a.tanggal) BETWEEN (date('$tgl_beri') - interval '$lama_hari day') AND date('$tgl_beri')");
      if ( $ada == '' )
        $ditemukan = 1;
      else
        $ditemukan = 0;

      die("$ditemukan");
		}/*}}}*/
	
}

?>
