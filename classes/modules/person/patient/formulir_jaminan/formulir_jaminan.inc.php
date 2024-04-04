<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/ 

loadClass('navbar.teranavbar');
loadClass('dateparse');
class formulir_jaminan extends Patient
{
	var $modname = 'Formulir_jaminan';
    
	function formulir_jaminan(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("hemodialisa: base class not loaded");
		//run parent's constructor
		$this->modules();
		if (method_exists($this,"sub_$submenu")){
			$func = "sub_$submenu";
			$this->$func($base);
		}else{ 
			htmldie("formulir_jaminan: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/
	
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
		  $func = "sub_$submenu";
		  $this->$func($base);
		}else{ 
			return $this->sub_fjamin_print($base);
		}
	}/*}}}*/
	
	function _fjamin_print_static($base,&$tpl)/*{{{*/
	{
		$dp = new dateparse;
		$vnb2_array = array(
		'1'	=> 'Tagihan ini harus lunas pada saat diserahkan',
		'2'	=> 'Tagihan ini bukan merupakan tagihan akhir. Apabila ada biaya-biaya yang belum termasuk dalam tagihan ini akan ditagihkan kemudian',
		'3'	=> 'Barang yang sudah dibeli tidak dapat dikembalikan',
		'4'	=> 'Apabila biaya pembayaran Rumah Sakit tidak dibayarkan oleh pihak Asuransi maka pembayaran dibebankan kepada pasien atau perusahaan peserta',
		);
		$vnb2 = '';
		foreach($vnb2_array as $k => $v){
			$vnb2 .= "<span>".$k.'. '.$base->getLang($v)."</span>"; 		
		}
		$date = date('Y-m-d');
		$tpl->assign(array(
		'DATE'			=> $dp->isodate2stringina($date),
		'reload'		=> $base->getLang('Reload'),
		'VSTATJAM'		=> $base->getLang('Tertanggung'),
		'Cetak'			=> $base->getLang('Print'),
		'Tutup'			=> $base->getLang('Close'),
		'JUDUL'			=> $base->getLang('FORMULIR PENERIMAAN PASIEN JAMINAN PERUSAHAAN'),
		'PLAFON'		=> $base->getLang('Plafon'),
		'NOREG'			=> $base->getLang('No.Registrasi'),
		'NNP'			=> $base->getLang('NIP/No.Polis/Peserta'),
		'NAMAPASIEN'	=> $base->getLang('Nama Pasien'),
		'TELEPON'		=> $base->getLang('Telepon'),
		'MOBILE'		=> $base->getLang('Mobile'),
		'PERUSAHAAN'	=> $base->getLang('Perusahaan'),
		'DOKTER'		=> $base->getLang('Dokter'),
		'KETERANGAN'	=> $base->getLang('Keterangan'),
		'STATJAM'		=> $base->getLang('Status Jaminan'),
		'NAMAPENJAMIN'	=> $base->getLang('Nama Penjamin'),
		'KONFIRMASI'	=> $base->getLang('Konfirmasi'),
		'BAGIAN'		=> $base->getLang('Bagian'),
		'TANGGAL'		=> $base->getLang('Tanggal Masuk'),
		'JAM'			=> $base->getLang('Jam'),
		'FASILITAS'		=> $base->getLang('Fasilitas'),
		'TOTAL'			=> $base->getLang('Total'),
		'DIAGNOSA'		=> $base->getLang('Diagnosa'),
		'KETPLUS'		=> $base->getLang('Keterangan Tambahan'),
		'VNB'			=> $base->getLang('Transaksi yang melebihi klaim biaya dan fasilitas yang tidak ditanggung oleh perusahaan, harus diselesaikan terlebih dahulu oleh pasien sebelum meninggalkan'),
		'VNB2'			=> $vnb2,
		));	
		
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");
        $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$tpl->assign(array(
		'VLOGO' 	=> 'images/logox.png',//$vimg,
		'VCOMPANY' 	=> $vcompanyname,
		'VADDRESS' 	=> $vcompanyaddress,
		'VPHONE' 	=> $vcompanyphone,
		'VFAX' 		=> $vcompanyfax,
		'VCITY' 	=> $vcompanycity,
		'VPROV' 	=> $vcompanyprovinsi,
		'VNPWP' 	=> $vcompanynpwp,
		));
		
	}/*}}}*/
	
	function _fjamin_print_dynamic($base,&$tpl)/*{{{*/
	{	
		$print = $this->get_var('print','no');
		if($print=='no')
		{
			$sql_plafon  = $base->dbquery("select 'TT' as text, 'TT' as id UNION ALL select 'T : Rp ....................................' as text, 'T' as id");
			$vplafon 	 = $sql_plafon->getMenu2('plafon',$this->get_var('plafon'),false,false,0,' class="textbox" id="plafon" ');
			$vkonfirmasi = '<textarea name="vkonfirmasi" id="vkonfirmasi" wrap="OFF" style="width:100%;background-color:#FFFFCC;font-size:11px"></textarea>';
			$vketerangan = '<textarea name="vketerangan" id="vketerangan" wrap="OFF" style="width:100%;background-color:#FFFFCC;font-size:11px"></textarea>';
		}else{
			$vplafon 	 = ($this->get_var('pplafon')=='T')? 'T : Rp ....................................' : 'TT' ;
			$vkonfirmasi = $this->get_var('pvkonfirmasi','');
			$vketerangan = $this->get_var('pvketerangan','');
		}		
		//data registrasi
		$regpid = $this->get_var('regpid'); if(!$regpid) die('regpid null');
		$sql_reg = $base->dbquery(
		"SELECT (myconcats(b.name_real,b.name_marga)) as nama_pasien, get_doctor_name(a.doctor_id) as doctor, a.no_reg,
				date(a.reg_date) as tgl_reg, to_char(a.reg_date,'HH:mi') as jam_reg, a.no_reg, 
				(COALESCE(b.ph_code,'-')||'-'||COALESCE(b.ph_nr,'-')) as no_telp, b.mobile_nr as hp,
				(SELECT xx.ifirm_name FROM insurance_firm xx WHERE xx.ifirm_id=a.ifirm_id) as nm_perusahaan,
				COALESCE(a.bagian,'-') as bagian, COALESCE(a.nopeg) as nnp, COALESCE(a.nama_pegawai) as nm_pegawai,
				COALESCE(a.hub_pegawai) as hub_pegawai, a.current_dept_nr, d.name_formal, a.referrer_notes    
		 FROM regpatient a LEFT JOIN department d ON d.did = a.current_dept_nr, person b 
		 WHERE a.pid = b.pid AND a.regpid=$regpid"
		);
		$hub_pegawai = strtolower($sql_reg->fields['hub_pegawai']);
		if($hub_pegawai=='sendiri'){ $cstatjam = ""; }else{ $cstatjam = "CHECKED"; }
		
		//list rawin dan poli
		$sql = "(SELECT x.name_formal, x.did 
				FROM department x
                WHERE did IN (select did from poly_tdk_sub) or did IN (5,15,16)
                ORDER BY x.name_formal)
				UNION ALL
				(SELECT '.............' as name, '-1' as did)
				";
		$rsd = $base->dbQuery($sql);
		$tpl->defineDynamicBlock(array('row','row1','row2','row3','row4'));
		$no=1;
		$toprint = $this->get_var('toprint',array());
		//$reload  = $this->get_var('reload');
		//print_r($toprint);
		while(!$rsd->EOF){
			$tes = $no % 2;
			if($tes==1){
				$tpl->assignDynamic('row1',array(
				'VDID'    => $rsd->fields['did'],
				'VPOLY'   => ($rsd->fields['name_formal']!='UGD')? ucwords(strtolower($rsd->fields['name_formal'])):$rsd->fields['name_formal'],
				'checked' => ($toprint[$rsd->fields['did']] == 't')? 'checked="checked"' : '',
				));
				$tpl->parseConcatDynamic('row1');
			}else{
				$tpl->assignDynamic('row2',array(
				'VDID'  => $rsd->fields['did'],
				'VPOLY' => ($rsd->fields['name_formal']!='UGD')? ucwords(strtolower($rsd->fields['name_formal'])):$rsd->fields['name_formal'],
				'checked' => ($toprint[$rsd->fields['did']] == 't')? 'checked="checked"' : '',
				));
				$tpl->parseConcatDynamic('row2');
			}
			$no++;
			$rsd->moveNext();
		}
		
		//list rawin dan poli
		if(!empty($toprint)){
			$indid = ''; $i=0;
			foreach($toprint as $k => $v){
				$indid .= $k.',';
			}
			$indid = substr($indid,0,-1);
			$sql_list = "SELECT * FROM 
						((SELECT x.name_formal, x.did 
						FROM department x
						WHERE did IN (select did from poly_tdk_sub) or did IN (5,15,16)
						ORDER BY x.name_formal)
						UNION ALL
						(SELECT '.............' as name, '-1' as did)) z
						WHERE z.did IN ($indid)";
			//echo "<pre>$sql_list</pre>";
			$rs_list = $base->dbQuery($sql_list);
			$no=1;
			while(!$rs_list->EOF){
				$tes = $no % 2;
				if($tes==1){
					$tpl->assignDynamic('row3',array(
					'VDID'    => $rs_list->fields['did'],
					'VPOLY'   => ($rs_list->fields['name_formal']!='UGD')? ucwords(strtolower($rs_list->fields['name_formal'])):$rs_list->fields['name_formal'],
					'checked' => ($toprint[$rs_list->fields['did']] == 't')? 'checked="checked"' : '',
					'rp'	  => ($rs_list->fields['did']==-1)? '' : 'Rp.',
					));
					$tpl->parseConcatDynamic('row3');
				}else{
					$tpl->assignDynamic('row4',array(
					'VDID'    => $rs_list->fields['did'],
					'VPOLY'   => ($rs_list->fields['name_formal']!='UGD')? ucwords(strtolower($rs_list->fields['name_formal'])):$rs_list->fields['name_formal'],
					'checked' => ($toprint[$rs_list->fields['did']] == 't')? 'checked="checked"' : '',
					'rp'	  => ($rs_list->fields['did']==-1)? '' : 'Rp.',
					));
					$tpl->parseConcatDynamic('row4');
				}
				$tpl->assignDynamic('row',array( 'VDID'    => $rs_list->fields['did'], ));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs_list->moveNext();
			}
			if($no==2){
				$tpl->assign(array("row4" => ''));
			}
		}else{
			$tpl->assign(array(
			"row"  => '',
			"row3" => '',
			"row4" => '',
			));
		}
        $id_poli = $sql_reg->fields['current_dept_nr'];
        $diagnosa = $sql_reg->fields['referrer_notes'];
        if($id_poli==5)
        {
            $xruang = 'Ruang';
            $ruangx = $base->dbGetOne("SELECT '('||a.class_name||'/ '||b.room_prefix||'/ '||c.bed_prefix||')'  
                                         FROM regpatient r 
                                         INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                         INNER JOIN hotel_room b ON c.hrid = b.hrid
                                         INNER JOIN hotel_class a ON b.hcid = a.hcid
                                         WHERE r.regpid=$regpid");
            $ruang =  ucwords(strtolower($ruangx));
        }else{
            $xruang = 'Poli';
            $ruang = ucwords(strtolower($sql_reg->fields['name_formal']));
        }
        
		$dp = new dateparse;
		$tpl->assign(array(
		'VREGPID'		=> $regpid,
        
        'RUANG'         => $xruang,
        'VRUANG'        => $ruang,
        
		'VNOFORM'		=> $sql_reg->fields['no_reg'],
		'VPLAFON' 		=> $vplafon,
		'VNNP'			=> $sql_reg->fields['nnp'],
		'VNOREG'		=> $sql_reg->fields['no_reg'],
		'VNAMAPASIEN'	=> ucwords(strtolower($sql_reg->fields['nama_pasien'])),
		'VDOKTER'		=> ucwords(strtolower($sql_reg->fields['doctor'])),
		'VKONFIRMASI'	=> $vkonfirmasi,
		'VTELEPON'		=> $sql_reg->fields['no_telp'],
		'VMOBILE'		=> $sql_reg->fields['hp'],
		'VPERUSAHAAN'	=> $sql_reg->fields['nm_perusahaan'],
		'VNAMAPENJAMIN'	=> $sql_reg->fields['nm_pegawai'],
		'VBAGIAN'		=> $sql_reg->fields['bagian'],
		'CSTATJAM'		=> $cstatjam,
		'VKETERANGAN'	=> $vketerangan,
		'VTANGGAL'		=> $dp->isodate2stringina($sql_reg->fields['tgl_reg']),
		'VJAM'			=> $sql_reg->fields['jam_reg'],
		'VTOTAL'		=> "<br /><br />",
		'VDIAGNOSA'		=> $diagnosa,
		'VKETPLUS'		=> "<br /><br />",
		'VPETUGAS'		=> ucwords(strtolower($_SESSION['userdata']->real_name)),
		'SID'			=> MYSID,
		));
		if($print=='no'){
			$tpl->assign(array(
			'onload_print'		=> '',
			));
		}else{
			$tpl->assign(array(
			'onload_print'		=> 'onload="print_page();"',
			));
		}
	}/*}}}*/
	
	function sub_fjamin_print($base)/*{{{*/
	{
		//$base->db->debug = true;
		//print_r($this->P);
		$tpl = $base->_get_tpl('fjamin_print.html');
		$this->_fjamin_print_static($base,$tpl);
		$this->_fjamin_print_dynamic($base,$tpl);
		$this->tpl = $tpl;
	}/*}}}*/

}
?>
