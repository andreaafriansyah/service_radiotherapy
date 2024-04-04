<?php
/**
 * @author Luki R (luki@terakorp.com)
 * @last Thu Mar 25 10:45:32 WIT 2004
 * Pemesan diubah dari ruangan menjadi menjadi gudang kecil (gk) ke GB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class medical_depot extends Modules
{
	var $tpl = "";
	var $modname = "Gudang Obat";
	var $page_msg = "";

	//parameter 'base' is a caller class that extends base class
	function medical_depot(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("nurse: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("nurse: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/medical_depot_flow.png');
    $this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu medical_depot module **/
  function sub_medical_depot_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');

    $menus = array(
        $base->getLang('Transaction') => array('transaction.png', array(
          $base->getLang('Pemesanan Barang Dari Ruang') => '?mod=pharmacy_depot&cmd=list',
          //$base->getLang('Pemesanan Barang Dari Ruang') => '?mod=pharmacy_depot&cmd=pesan',
          $base->getLang('Penerimaan Obat/Alkes') => '?mod=farmasi_list_penerimaan_obat_alkest',
          $base->getLang('Penerimaan Logistik') => '?mod=transaksi_farmasi&cmd=penerimaan_lain',
          $base->getLang('Transfer Obat/Alkes') => '?mod=transaksi_farmasi',
          $base->getLang('Pengiriman Obat/Alkes') => '?mod=transaksi_farmasi',
          $base->getLang('Pengiriman Logistik') => '?mod=transaksi_farmasi',
          $base->getLang('Retur Ke Supplier') => '?mod=transaksi_farmasi',
		  $base->getLang('Resep Pasien') => '?mod=transaksi_farmasi',
          )),
        $base->getLang('Stock Revaluation') => array('evaluation.png', array(
          $base->getLang('Stock Freeze') => '?mod=farmasi_revaluation',
          $base->getLang('Stock Take') => '?mod=farmasi_revaluation',
          $base->getLang('Stock Adjustment') => '?mod=farmasi_revaluation',
          )),
        $base->getLang('Report') => array('report.png', array(
          $base->getLang('Info Stock') => '?mod=farmasi_report',
		  $base->getLang('Kartu Stock') => '?mod=farmasi_report',
   	      $base->getLang('List Movement Obat') => '?mod=farmasi_report',
		  $base->getLang('Adjustment') => '?mod=farmasi_report',
		  $base->getLang('Obat/Alkes Kadaluarsa') => '?mod=farmasi_report',
		  $base->getLang('Harga Rata-Rata Obat') => '?mod=farmasi_report',
		  $base->getLang('Pemakaian Obat/Alkes') => '?mod=farmasi_report',
		  $base->getLang('Pemakaian Obat/Alkes Tiap Dokter') => '?mod=farmasi_report',
		  $base->getLang('Resep Dokter') => '?mod=farmasi_report',
		  $base->getLang('Resep(elektronik) Dokter') => '?mod=farmasi_report',
		  $base->getLang('Penerimaan Obat/Alkes') => '?mod=farmasi_report',
		  $base->getLang('Penerimaan Logistik') => '?mod=farmasi_report',
		  $base->getLang('Faktur Farmasi Jauh Tempo') => '?mod=farmasi_report',
		  $base->getLang('Transfer Obat/Alkes') => '?mod=farmasi_report',
		  $base->getLang('Transfer Logistik') => '?mod=farmasi_report',
		  $base->getLang('List Movement PR') => '?mod=farmasi_report',
		  $base->getLang('List Movement Approval') => '?mod=farmasi_report',
		 
          )),
        $base->getLang('Setup') => array('setup.png', array(
          $base->getLang('List Karyawan') => '?mod=farmasi_list_karyawan',
          $base->getLang('Minimal Stok') => '?mod=farmasi_setup_minimal_stok',
          $base->getLang('Embalase dan Pembulatan Harga') => '?mod=farmasi_setup_embalase_pembulatan_harga',
          $base->getLang('Harga Perusahaan') => '?mod=farmasi_setup',
          //$base->getLang('Golongan Obat') => '?mod=farmasi_golongan_obat',
          $base->getLang('Chart Of Account') => '?mod=farmasi_setup&cmd=setup_coa')),
        $base->getLang('Master Data') => array('masterdata.png', array(
          $base->getLang('Data PBF') => '?mod=farmasi_data_pbf',
          $base->getLang('Data Principal') => '?mod=farmasi_data_principal',
          $base->getLang('Golongan Obat') => '?mod=farmasi_golongan_obat',
          $base->getLang('Obat dan Barang') => '?mod=farmasi_list_obat_barang',
		  $base->getLang('Obat -&gt; PBF') => '?mod=farmasi_obat_pbf',
          $base->getLang('Obat -&gt; Gol. Obat') => '?mod=farmasi_set_golongan_obat',
          $base->getLang('Barang Logistik') => '?mod=farmasi_list_obat_barang&is_log=t')),
    );

    /*
    $mod = $this->get_var('mod');

    foreach ($menus as $k=>$v)
    {
      $curmod = false;
      $sub = '';
      if (is_array($v[1]))
      {
        $top = '#';
        foreach ($v[1] as $kk=>$vv)
        {
          if (stristr($vv,"mod={$mod}&"))
          {
            $curmod = true;
          }
          $sub .= "\n<li><a href=\"$vv\">$kk</a></li>";
        }
      }
      else //cuma 1 menu
      {
        $top = $v[1];
        if (stristr($v[1],"mod={$mod}&"))
        {
          $curmod = true;
        }
      }

      if ($sub != '') $sub = "<ul>$sub</ul>";
      $tpl->assignDynamic('lst',array(
        "IMG"   => $v[0],
        "CLS"   => $curmod == true ? "class=\"current\"":"",
        "ISI"   => $sub,
        "TITLE" => $k,
        "TOP" => $top,
      ));
      $tpl->parseConcatDynamic('lst');
    }
    */

    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);

    /*
		$menus = array(
							$base->getLang('Pesan Barang') 		=> '?mod=pharmacy_depot&cmd=pesan&' . MYSID,
							//$base->getLang('Terima Barang') 	=> '?mod=pharmacy_depot&cmd=terima&' . MYSID,
							//$base->getLang('List Terima Barang Pengadaan') => '?mod=pharmacy_depot&cmd=list_terima_pengadaan&' . MYSID,
							$base->getLang('Pengadaan')			=> '?mod=pharmacy_depot_pengadaan&cmd=list_pengadaan&' . MYSID,
							$base->getLang('List Pesanan')		=> '?mod=pharmacy_depot&cmd=list&' . MYSID	,
							$base->getLang('Stok Barang')		=> '?mod=pharmacy_depot&cmd=list_stok&' . MYSID	,
							$base->getLang('Stok Return')		=> '?mod=pharmacy_depot&cmd=return&' . MYSID	,
							$base->getLang('Adjustment')		=> '?mod=pharmacy_depot&cmd=report_adjustment&' . MYSID,
							$base->getLang('Stock Report')		=> '?mod=pharmacy_report&cmd=stock_report&' . MYSID,
							$base->getLang('Setup Orders')		=> '?mod=medical_order_setting&cmd=list_medical_depot_order&' . MYSID,
							$base->getLang('Pengeluaran Obat')	=> '?mod=pharmacy_depot&cmd=medicine_stock_out_report&' . MYSID,
							$base->getLang('Special Report')	=> '?mod=pharmacy_depot&cmd=special_report&' . MYSID,
							$base->getLang('Montly Closing')	=> '?mod=pharmacy_depot&cmd=monthly_closing&' . MYSID
							
	 				 );

		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'AHREF' => $v,
					'TITLE' => $k,
					));
			$tpl->parseConcatDynamic('lst');
		}
    */
    $this->tpl =& $tpl;
  }/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu banyak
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
 
  
  
  function sub_list_pengadaan($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('pharmacy_depot_pengadaan.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
		$d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',date('d')));
    	$m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',date('m')));
    	$y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',date('Y')),date('Y')-1,date('Y')+1);
		$d2 = $dp->get_combo_option_date($d22=$this->get_var('d2',date('d')));
    	$m2 = $dp->get_combo_option_month($m22=$this->get_var('m2',date('m')));
    	$y2 = $dp->get_combo_option_year($y22=$this->get_var('y2',date('Y')),date('Y')-1,date('Y')+1);
		$tgl1=$y11.'-'.$m11.'-'.$d11;
		$tgl2=$y22.'-'.$m22.'-'.$d22;
		
		$tpl->assign(array(
				'SID' 	=>MYSID,
				'D1'	=>$d1,
				'M1'	=>$m1,
				'Y1'	=>$y1,
				'D2'	=>$d2,
				'M2'	=>$m2,
				'Y2'	=>$y2,
			));
	
	/*$sql = "select a.*,b.otoritas_d 
			from spb_gudang_besar a 
				left join mst_otoritas_d b on a.kode_gk=b.kode_otoritas_d 
			where a.is_order='t' and ( date(tgl_spbgb)>='{$tgl1}' and date(tgl_spbgb)<='{$tgl2}') 
			order by a.kode_spbgb desc";
	*/
	$sql = "select a.*
			from spb_gudang_besar a 
				--left join mst_otoritas_d b on a.kode_gk=b.kode_otoritas_d 
			where ( date(tgl_spbgb)>='{$tgl1}' and date(tgl_spbgb)<='{$tgl2}') 
			order by a.kode_spbgb desc";		
			
	$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
	if($rs->EOF) {
		$tpl->assign('row', '');
	} else {
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VTGL'				=>	$dp->dbtstamp2string($rs->fields['tgl_spbgb']),
				'kode_spbgb'		=>	$rs->fields['kode_spbgb'],
				'po_id'				=>	$rs->fields['po_id'],
				'VRUANG'			=>	$rs->fields['otoritas_d'],
				'VPETUGAS'			=>	$rs->fields['petugas_peminta'],
				'VSTATUS'			=>	($rs->fields['is_order']=='t')?'ORDERS':'CLOSED',
				'VACTEDIT'			=>'?mod=pharmacy_depot_pengadaan&cmd=edit_pengadaan&po_id='.$rs->fields['po_id'].'&'.MYSID,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	}
	
	
		
		
	
	$tpl->assign(array(
		'List_Pengadaan_Barang'=>$base->getlang('List Pengadaan Barang'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'Nama_Ruangan'=>$base->getlang('Nama Ruangan'),
		'Nama_Pemesan'=>$base->getlang('Nama Pemesan'),
		'Status'=>$base->getlang('Status')
		//'VPOID'=>
		));
		
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_edit_pengadaan($base)/*{{{*/
  {  	
  	unset($_SESSION['barangpo']);
	$tpl = $base->_get_tpl('pharmacy_depot_pengadaan_edit.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
		
	$po_id = $this->get_var('po_id', 0);
	$sql = "select a.* from spb_gudang_besar a where a.po_id=".$po_id;
	$ri = $base->dbQuery($sql);	
	
	$kode_gk = $this->get_var('kode_gk', $ri->fields['kode_gk']);
	$kode_supp = $this->get_var('kode_supp', trim($ri->fields['kode_supp']));
	
	$none = 'none';
	$totalnya=0;
	//if(($kode_supp == '') || ($kode_gk == '')){$none = 'none';}
	//else 
	//	{
			$none = '';
				if($po_id!=0)
					{$sql = "select b.kode_brg,b.banyak as bnyk,b.kode_satuan,b.po_id,a.kode_spbgb
						   , a.kode_supp,b.harga_satuan as harga_dasar,c.nama_brg
						   , b.banyak, b.kode_spbgb_d,c.kode_brg_asli,b.subtot,a.total,b.apidd,a.kode_spbgb,b.discount_rp
						from  spb_gudang_besar a,spb_gudang_besar_d b,
						   mst_barang c where (b.kode_brg=c.kode_brg) and a.po_id=b.po_id and a.kode_gk=1 
						  and a.po_id=".$po_id;
							//$vdis='disabled';
  						   $vcreate='<input type="submit" name="btnpesan" value=" Create PO " class="buttons" {VDIS}  />';						   

					}	
				else
					/*$sql = "select 	b.*,c.nama_brg
							from 	spb_gudang_kecil a, spb_gudang_kecil_d b left join mst_barang c on(b.kode_brg=c.kode_brg)
							where 	a.kode_spbgk=b.kode_spbgk and a.kode_gk=".$kode_gk." 
							and rtrim(b.kode_supp)='".$kode_supp."' 
							and b.kode_po_d not in(select d.kode_po_d from spb_gudang_besar_d d where d.kode_po_d is not null)
							--and b.is_approve='f'";*/
						{//$sql="select a.*,b.nama_brg,b.kode_brg_asli,a.satuan as kode_satuan,a.jumlah_app as banyak from approval_proses_d a, mst_barang b,approval_proses c where a.kode_brg=b.kode_brg and a.apid=c.apid and apidd_app_type='4a' and							 trim(a.kode_supp_app)='{$kode_supp}' and is_orderspo='f'";
							 $vrem='<input name="btremove" type="button" value="Remove" class="buttons" />';
							// $vdis='';
							 $vcreate='';
							 
						}
						//echo($sql);
									
			$rs = $base->dbQuery($sql);
			
			
			
			
			
			if($rs->EOF){$tpl->assign('row','');}
			else
				{
					$i = 1;
					while(!$rs->EOF)
						{
							$tpl->assignDynamic('row', array(
								'VNORM'		=>	$i++,
								'VKODE'		=>	$rs->fields['kode_brg'],
								'VKODEASLI'	=>	$rs->fields['kode_brg_asli'],
								'VITEM'		=>	$rs->fields['nama_brg'],
								'VJUMLAH'	=>	$rs->fields['banyak'],
								'VBYK'		=>	$this->get_var('banyak', $rs->fields['banyak']),
								'VKSAT'		=>	$rs->fields['kode_satuan'],
								'VHARGA'	=>	$rs->fields['harga_dasar'],
								'VSUBTOT'	=>	$this->format_money3($base,$rs->fields['subtot']),
								'VKSAT'		=>	$rs->fields['kode_satuan'],	
								'VKPD'		=>	$rs->fields['kode_po_d'],
								'VKPOD'		=>	$rs->fields['kode_po_d'],
								'VKSPBGBD'	=>	$rs->fields['kode_spbgb_d'],
								'VREM'		=>  $vrem,	
                'VDISC'   => $rs->fields['discount_rp'],
								'VAPIDD'	=>	$rs->fields['apidd'],
								'VREMOVE'=>'<input type="button" name="removeitem" value="remove" class="buttons" onclick="remove_item('."'".$rs->fields['kode_brg']."'".');">',
								
							));
              //print_r($rs->fields);exit;
							$tpl->parseConcatDynamic('row');
							$totalnya+=$rs->fields['subtot'];
              //echo "INI: $totalnya <br>\r\n";
								// set to seasson apabila ada edit barang
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['kode_brg']=$rs->fields['kode_brg'];
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['kode_brg_asli']=$rs->fields['kode_brg_asli'];
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['nama_brg']=$rs->fields['nama_brg'];
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['jml']=$rs->fields['banyak'];
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['jml_order']=$rs->fields['banyak'];
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['kodesat']=$rs->fields['kode_satuan'];
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['harga']=$rs->fields['harga_dasar'];
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['apidd']=$rs->fields['apidd'];
		
							$rs->moveNext();
						}
						
				}
		//}//end if
	
	if($po_id != 0){$header = 'Edit';}
	else{$header = 'Add';}
	
	//$sqv = "SELECT nama_ruang,kode_ruang FROM v_ruang WHERE kode_ruang IN(3,16,19)";
	$sqv = "select a.otoritas_d as nama_ruang,a.kode_otoritas_d as kode_ruang
			from mst_otoritas_d a where a.kode_otoritas_d in (3,16,19,36)";
	$rv = $base->dbQuery($sqv);
	
	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	//$this->fill_date_options($base,$tpl);

			$tgl = explode(' ',$ri->fields['request_ddate']);
			$tgl = explode('-',$tgl[0]);
			$dd = ($tgl[2]=='')?date('d'):$tgl[2];
			$mm = ($tgl[1]=='')?date('m'):$tgl[1];
			$yy = ($tgl[0]=='')?date('Y'):$tgl[0];
			$d = $this->get_var('d',$dd);
			$m = $this->get_var('m',$mm);
			$y = $this->get_var('y',$yy);
			$optd  = $dp->get_combo_option_date($d);
			$optm  = $dp->get_combo_option_month($m);
			$opty  = $dp->get_combo_option_year($y,date('Y')-1,date('Y')+1);	
	
	$tpl->assign(array(
		'LIST'		=>	$header."&nbsp;".''.$base->getLang('Pengadaan').'',
		'POID'		=>	$po_id,
		'TGL_PO'	=>	$base->getLang('Tanggal PO'),
		'RUANG'		=>	$base->getLang('Ruangan'),
		'SUPP'		=>	'Supplier',
		'VSUPP'		=>	$rp->getMenu2('kode_supp', $this->get_var('kode_supp',trim($ri->fields['kode_supp'])),true,false,0,'class="textbox"'),
		'KET'		=>	$base->getLang('Keterangan'),
		'VKET'		=>	$this->get_var('keterangan',$ri->fields['keterangan']),
		'Kode_Item'	=>$base->getLang('Kode Item'),
		'Nama_Item'=>$base->getLang('Nama Item'),
		'Jml.Pesan_Ruangan'=>$base->getLang('Jml.Pesan'),
		'Kode_Satuan'=>$base->getLang('Kode Satuan'),
		'Jml.Pesan'=>$base->getLang('Jml.Pesan'),
		'Pesan Item'=>$base->getLang('Pesan Item'),
		'Harga'=>$base->getLang('Harga'),
		'Sub_Total'=>$base->getLang('Sub Total'),
		'NONE'		=>	$none,
		'D'         =>  $optd,
      	'M'         =>  $optm,
      	'Y'         =>  $opty,
		'SID'		=>	MYSID,
		'VTOTAL'	=>$totalnya,
		'VREMOVE'	=>'',	
		'VDIS'		=>$vdis,
		'VROW'		=>$i=$i-1,
		'Create_PO' =>$vcreate,
		'KODEPO'	=>trim($ri->fields['kode_spbgb']),
		'VTGL'		=>$dp->dbtstamp2string($ri->fields['tgl_spbgb']),
		'VVIN'	=>$ri->fields['vendor_invoice'],
		'VVQN'	=>$ri->fields['vendor_quotation'],
		'VTERM'	=>$ri->fields['term'],
		'VPROJ'	=>$ri->fields['project_code'],
		
	));	
	//print_r($_SESSION['barangpo']);
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_pengadaan($base)/*{{{*/
  {
  	//$base->db->debug = true;
  	$rec = $this->P;	
	if ($rec['kodepo']!='')
	{
		$sqlc="select kode_stbgk from stb_gudang_kecil where trim(kode_po)='".$rec['kodepo']."'";
		//die($sqlc);
		$rsk=$base->dbquery($sqlc);
		//die($rsk->RecordCount);
		if ($rsk->fields['kode_stbgk']!='' )
		{
			die('<script language="javascript">
				alert(\''.$base->getLang(' PO Tidak Bisa Di Edit !, Pihak Pengadaan Sudah Menerima No.PO ini ').'\');
				window.location.replace(\'?mod=pharmacy_depot&cmd=list_pengadaan&'.MYSID.'\');
			 </script>');
		}
	}	
	
	
	if(empty($this->P['kode_brg'])) {
		die('<script language="javascript">
				alert(\''.$base->getLang('Tdk Ada Barang Yg Diinput').'\');
				window.location.replace(\'?mod=pharmacy_depot&cmd=list_pengadaan&'.MYSID.'\');
			 </script>');
	}
	
	//$rec['tgl_spbgb']  		= $this->P['y'].'-'.$this->P['m'].'-'.$this->P['d'];
	$rec['petugas_peminta']	= $_SESSION['userdata']->login_name;
	$rec['keterangan']		= $this->get_var('keterangan');
	$rec['kode_gk']			= ($this->get_var('kode_gk')=='')?1:$this->get_var('kode_gk');
	$rec['kode_supp']		= $this->get_var('kode_supp');
	$rec['total']			= $this->get_var(total);
//	$total = 0;
	//foreach($this->P['kode_brg'] as $i => $j)
	//	{
	//	$total += @intval($this->P['banyak'][$i] * $this->P['harga_satuan'][$i]);
	//	}
	//$rec['total']			= $total;	
	//echo('poid = '.);
	//die();
	if($rec['po_id'] == 0) 
	{
		$rec['po_id'] 			= $base->dbGetOne("select nextval('spb_gudang_besar_po_id_seq')");
		//$rec['kode_spbgb']  	= $base->dbGetOne("SELECT get_next_po()");
		$sql = "select * from spb_gudang_besar where 1=2";
		$rs = $base->dbQuery($sql);
		$sql = "select * from spb_gudang_besar_d where 1=2";
		$rss = $base->dbQuery($sql);
		
		$sqli = $base->db->getInsertSql($rs, $rec);
		$ok = $base->dbQuery($sqli);	
		
		foreach($this->P['kode_brg'] as $k => $v)
		{
			if (!$ok) break;
					$rec2['po_id'] 			= $rec['po_id'];		
					$rec2['kode_brg']  		= $v;
					$rec2['banyak']  		= @intval($this->P['banyak'][$k]);
					$rec2['kode_satuan']  	= $this->P['kode_satuan'][$k];
					$rec2['harga_satuan']  	= $this->P['harga'][$k];
					$rec2['kode_po_d']  	= $this->P['kode_po_d'][$k];
					$rec2['subtot']  		= $this->P['subtot'][$k];
					$rec2['apidd']			= $this->P['apidd'][$k];
					//$rec2['nomopr_d']			= $this->P['nomopr_d'][$k];
					//print_r($this->P['CHK'][$k].'<br>');
					$sqli = $base->db->getInsertSql($rss, $rec2);
					$ok = $base->dbQuery($sqli);
					$sqlu="update approval_proses_d set jumlah_order_po=jumlah_order_po+'".$rec2['banyak'] ."' where apidd=".$this->P['apidd'][$k];
					$ok=$base->dbquery($sqlu);
			/*
			if($ok) {
				$squ = "update spb_gudang_kecil_d set is_approve='t' where kode_po_d=".$this->P['kode_po_d'][$k];
				$ok = $base->dbQuery($squ);		
			}
			*/
		}
		//die();
	} else {
		//die('MASUK SINI');
		$sql = "select * from spb_gudang_besar where po_id=".$rec['po_id'];
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->getUpdateSql($rs, $rec);
		$ok = $base->dbQuery($sqlu);
		
		$sql="select * from spb_gudang_besar_d where po_id=".$rec['po_id'];
		$rsd = $base->dbQuery($sql);
		while(!$rsd->EOF)
		{
			if (!$ok) break;
				// update barang untuk po
				$sqlua = "update approval_proses_d set jumlah_order_po=jumlah_order_po-".$rsd->fields['banyak']."
					    where apidd=".$rsd->fields['apidd'];
				$ok = $base->dbQuery($sqlua);
		
			$rsd->movenext();	
		}
		// delete yang di po
		$sqld = "delete from spb_gudang_besar_d where po_id=".$rec['po_id'];
		$ok = $base->dbQuery($sqld);
		foreach($this->P['kode_brg'] as $k => $v)
		{			
			if (!$ok) break;
				$sqli = "insert into spb_gudang_besar_d (kode_brg,banyak,kode_satuan,harga_satuan,subtot,po_id,apidd,nomopr_d)values(
					'".$this->P['kode_brg'][$k]."',".@intval($this->P['banyak'][$k])."
					,'".$this->P['kode_satuan'][$k]."',".@intval($this->P['harga'][$k])."
					,".@intval($this->P['subtot'][$k]).",".$rec['po_id'].",'".$this->P['apidd'][$k]."','".$this->P['nomopr_d'][$k]."')";
				$ok = $base->dbQuery($sqli);
				$sqluad="update approval_proses_d set jumlah_order_po=jumlah_order_po+'".@intval($this->P['banyak'][$k])."' where apidd=".$this->P['apidd'][$k];
				$ok=$base->dbquery($sqluad);
		}
		
		/*
		foreach($this->P['kode_brg'] as $k => $v)
		{			
			if (!$ok) break;
			$sqlu = "update spb_gudang_besar_d set banyak=".@intval($this->P['banyak'][$k])."
						, harga_satuan=".@intval($this->P['harga_satuan'][$k])."
						, subtot=".@intval($rec2['banyak'] * $rec2['harga_satuan'])."
					where kode_spbgb_d=".@intval($this->P['kode_spbgb_d'][$k]);
			$ok = $base->dbQuery($sqlu);
		
			/*
			$sql = "select * from spb_gudang_besar_d where kode_spbgb_d=".@intval($this->P['kode_spbgb_d'][$k]);
			$rss = $base->dbQuery($sql);						
			$rec2['banyak']  		= $this->P['banyak'][$k];		
			$rec2['harga_satuan']  	= $this->P['harga_satuan'][$k];
			$rec2['subtot']  		= @intval($rec2['banyak'] * $rec2['harga_satuan']);
			
			$sqlu = $base->db->getUpdateSql($rss, $rec2);			
			$ok = $base->dbQuery($sqlu);					
			
		}*/
		
	} // end if po_id == 0
			
	$this->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $tpl = $base->getMessagePage($base->getLang('Proses Pengadaan Selesai.'));
      $base->db->commitTrans();
    }
	
    $this->kcfg['soft_error'] = false;
	unset($_SESSION['barangpo']);
	
	echo('<script language="javascript">
	function NewWindow(mypage, myname, w, h, scroll) 
		{
			var winl = (screen.width - w) / 2;
			var wint = (screen.height - h) / 2;
			winprops = \'height=\'+h+\',width=\'+w+\',top=\'+wint+\',left=\'+winl+\',scrollbars=\'+scroll+\',resize=no\'
			win = window.open(mypage, myname, winprops)
			if (parseInt(navigator.appVersion) >= 4) { win.window.focus(); }
		}
	NewWindow(\'?mod=pharmacy_depot_print&cmd=print_po&kode_po='.$rec['po_id'].'\',\'select_item\',1200,800,\'yes\');</script>');
	
   die('<script language="javascript">window.location.replace(\'?mod=pharmacy_depot&cmd=list_pengadaan&'.MYSID.'\');</script>');
  }/*}}}*/
  
  function sub_list_terima_pengadaan($base)
  {
  	$tpl = $base->_get_tpl('pharmacy_depot_pengadaan_list.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	
	$sql = "select a.*, b.otoritas_d
			from stb_gudang_kecil a
				 left join mst_otoritas_d b on a.kode_gk=b.kode_otoritas_d
			where a.kode_gk NOT IN (1,3) -- bukan farmasi dan apotik
			--(16,19,36)
			order by a.tgl_stb, a.kode_stbgk";
	$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
	
	if($rs->EOF) $tpl->assign('row','');
	else {
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VTGL'			=> $dp->dbtstamp2string($rs->fields['tgl_stb']),
				'kode_stbgk'	=> $rs->fields['kode_stbgk'],
				'VRUANG'		=> $rs->fields['otoritas_d'],
				'VPETUGAS'		=> $rs->fields['penerima'],
				'VSTATUS'		=> $base->getLang('Diterima'),
			 	'VLIST'			=>'?mod=pharmacy_depot&cmd=list_terima_detail&kode_gk='.$rs->fields['kode_gk'].'&kode_stbgk='.$rs->fields['kode_stbgk'].'&'.MYSID,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	}
	
	$tpl->assign('SID',MYSID);
	unset($_SESSION['input_brg']);
	
	
	
	$tpl->assign(array(
		'List_Penerimaan_Barang'=>$base->getlang('List Penerimaan Barang'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'Nama_Ruangan'=>$base->getlang('Nama Ruangan'),
		'Nama_Pemesan'=>$base->getlang('Nama Pemesan'),
		'Status'=>$base->getlang('Status'),
		));
	
	$this->tpl = $tpl;
  }
  
  function sub_edit_terima_pengadaan($base)
  {
  	$tpl = $base->_get_tpl('pharmacy_depot_pengadaan_terima_edit.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	$errmsg = $this->page_msg;
	$kode_stbgk = $this->get_var('kode_stbgk');
	$numitem = 0;
	
	$sql = "select a.*
			from stb_gudang_kecil a
			where a.kode_stbgk='".$kode_stbgk."'";
	$rs = $base->dbQuery($sql);
	
	$data = array();
	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
    {
		$numitem = @intval($base->dbGetOne("select count(b.kode_stbgk) from stb_gudang_kecil_d b where b.kode_stbgk='".$kode_stbgk."'"));
		$_SESSION['input_brg'] = array();		
		
		$sq2 = "select a.*,b.nama_brg 
				from stb_gudang_kecil_d a, mst_barang b 
				where a.kode_brg=b.kode_brg and a.kode_stbgk='{$kode_stbgk}'";
		$r2 = $base->dbQuery($sq2);
		
		if(!$r2->EOF) {						
			$i = 1; $j = $tot_disc = $tot_awal = $set_disc = 0;
			while(!$r2->EOF)
			{	
				$exp_date = explode(' ', $r2->fields['exp_date']);
				$expdate = explode('-',$exp_date[0]);		
				$xd  = $dp->get_combo_option_date($expdate[2]);
				$xm  = $dp->get_combo_option_month($expdate[1]);
				$xy  = $dp->get_combo_option_year($expdate[0],date('Y')-1,date('Y')+5);
				
				$tpl->assignDynamic('row',array(
					'VNORM'		=>	$i++,
					'VKODE'		=>	$r2->fields['kode_brg'],					
					'VITEM'		=>	$r2->fields['nama_brg'],
					'EXD'		=>	$xd,
					'EXM'		=>	$xm,
					'EXY'		=>	$xy,
					'VJUMLAH'	=>	$r2->fields['banyak'],
					'VSAT'		=>	$r2->fields['kode_satuan'],
					'VHRG'		=>	$r2->fields['harga_dasar'],
					'VDISCP'	=>	$r2->fields['discount'],
					'VDISCR'	=>	$r2->fields['discount_rp'],
					'VBATCH'	=>	$r2->fields['no_batch'],
					'VSUB'		=>	$r2->fields['jumlah'],
					'VNUM'		=>	$j++,
					
				));
				
				$tot_disc += $r2->fields['discount_rp'];
				$tot_awal += $r2->fields['harga_dasar'] * $r2->fields['banyak'];
				$set_disc += $r2->fields['jumlah'];	
				$data[] = $r2->fields;
				
				$tpl->parseConcatDynamic('row');			
				$r2->moveNext();
			}
		} // end if(!$r2->EOF)
		
		$_SESSION['input_brg'] = $data;
		$this->fill_date_options_pengadaan($base,$tpl,$rs);
	}
	else
	{
		$this->fill_date_options_pengadaan($base,$tpl);
		if ($this->get_var('inp') == 'remove')
		{
			$num = @intval($this->get_var('num'));
			if (is_array($_SESSION['input_brg']))
			{
			  $_SESSION['input_brg'][$num] = '';
			  unset($_SESSION['input_brg'][$num]);
			}
			
			foreach($_SESSION['input_brg'] as $k => $v)
			{
				$data					= $v;
				$data['banyak'] 		= $this->Q['banyak'][$k];
				$data['harga_dasar'] 	= $this->Q['harga_dasar'][$k];
				$data['discount']		= $this->Q['discount'][$k];
				$data['discount_rp']	= $this->Q['discount_rp'][$k];
				$data['no_batch']		= $this->Q['no_batch'][$k];
				$data['jumlah']			= $this->Q['jumlah'][$k];
				$_SESSION['input_brg'][$k] = $data;								
			}			
		} // end if ($this->get_var('inp') == 'remove')
		elseif ($this->get_var('pesan') == '')
		{
			/*
			print('<pre>');
			print_r($this->P);
			print('</pre>');
			*/			
			foreach($_SESSION['input_brg'] as $x => $y)
			{
				$data					= $y;
				$data['banyak'] 		= $this->Q['pbanyak'][$x];
				$data['harga_dasar'] 	= $this->Q['pharga_dasar'][$x];
				$data['discount']		= $this->Q['pdiscount'][$x];
				$data['discount_rp']	= $this->Q['pdiscount_rp'][$x];
				$data['no_batch']		= $this->Q['pno_batch'][$x];
				$data['jumlah']			= $this->Q['pjumlah'][$x];
				$_SESSION['input_brg'][$x] = $data;		
				//echo 'banyak : '.$this->P['banyak'][$x].'<br>';
			}
			/*
			print('<pre>');
			print_r($this->Q);
			print('</pre>');
			
			print('<pre>');
			print_r($_SESSION['input_brg']);
			print('</pre>');
			*/		
			//die();
			$data['kode_stbgk'] 	= $kode_stbgk;
			$data['kode_brg'] 		= $this->get_var('kode_brg');
			$data['banyak'] 		= $this->get_var('banyak');
			$data['kode_satuan'] 	= $this->get_var('kode_satuan');
			$data['kode_supp'] 		= $this->get_var('kode_supp'); 
			$data['banyak_new'] 	= 0;
			$data['harga_dasar'] 	= $this->get_var('harga_dasar');
			$data['harga_jual'] 	= $this->get_var('harga_jual');
			$data['harga_askes'] 	= $this->get_var('harga_askes');
			$data['exp_date'] 		= $this->get_var('expy').'-'.$this->get_var('expm').'-'.$this->get_var('expd').' 00:00:00';
			$data['kode_terima'] 	= 0;
			$data['discount_rp'] 	= $this->get_var('discount_rp');
			$data['jumlah'] 		= ($data['harga_dasar'] * $data['banyak']) - $data['discount_rp'];; //
			$data['discount'] 		= $this->get_var('discount');
			$data['no_batch'] 		= $this->get_var('batch');
			$data['kode_terima_d'] 	= 0;			
			$data['ppnpersen'] 		= 0;
			$data['ppnrp'] 			= 0;
			$persenhna = @intval($base->dbGetOne("SELECT persenhna FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'"));
			$hna = $data['harga_dasar'] + (($persenhna/100) * $data['harga_dasar']);
			$data['hna'] 			= $hna;
			$data['nama_brg'] 		= $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
			
			if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive.';
		
			if ($errmsg == '') //valid
			{				
				//check if same regpid and kode_brg is exists
				$found = false;
				foreach ($_SESSION['input_brg'] as $k=>$v)
				{
					$i = 0;
					if ($v['kode_brg'] == $data['kode_brg'])
					{
						$i++;
						$found = true;
						$_SESSION['input_brg'][$k]['banyak'] = $v['banyak']+$data['banyak'];
						break;
					}
				}
				if (!$found)
				{					
					//add to session
					$_SESSION['input_brg'][] = $data;
				}
			} // if ($errmsg == '') //valid	
		} //end elseif ($this->get_var('pesan') == '')
				
		// tampilkan data session
		$i = 1; $j = $numitem = $tot_disc = $tot_awal = $set_disc = 0;
		foreach ($_SESSION['input_brg'] as $k=>$v)
		{
			$exp_date = explode(' ', $v['exp_date']);
			$expdate = explode('-',$exp_date[0]);		
			$xd  = $dp->get_combo_option_date($expdate[2]);
			$xm  = $dp->get_combo_option_month($expdate[1]);
			$xy  = $dp->get_combo_option_year($expdate[0],date('Y')-1,date('Y')+5);
			
			$tpl->assignDynamic('row',array(
				'VNORM'		=>	$i++,
				'VKODE'		=>	$v['kode_brg'],
				'VITEM'		=>	$v['nama_brg'],
				'EXD'		=>	$xd,
				'EXM'		=>	$xm,
				'EXY'		=>	$xy,
				'VJUMLAH'	=>	$v['banyak'],
				'VSAT'		=>	$v['kode_satuan'],
				'VHRG'		=>	$v['harga_dasar'],
				'VDISCP'	=>	$v['discount'],
				'VDISCR'	=>	$v['discount_rp'],
				'VBATCH'	=>	$v['no_batch'],
				'VSUB'		=>	$v['jumlah'],
				'VNUM'		=>	$k,
			));
			
			$numitem++;
			$tot_disc += $v['discount_rp'];
			$tot_awal += $v['harga_dasar'] * $v['banyak'];
			$set_disc += $v['jumlah'];			
			
			$tpl->parseConcatDynamic('row');
		} // end foreach ($_SESSION['input_brg'] as $k=>$v)
		
		if (count($_SESSION['input_brg']) == 0)
		{
			$tpl->assign('row','');
			$tpl->assign('NONE','none');
		}
		
	} // endif(($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
	/*
	print('<pre>');
	print_r($_SESSION['input_brg']);
	print('</pre>');
	*/
	// ------------------------------------------------------------------------------------------ //
	if($this->get_var('cara_bayar', $rs->fields('cara_bayar')) == 'CASH') {
		$cash 	= "selected";
		$kredit	= "";
	} else {
		$cash 	= "";
		$kredit	= "selected";
	}
	
	$sqb = "select 'PBF', 0 UNION
			select 'Konsinyasi', 1 UNION
			select 'Donasi Dalam', 2 UNION
			select 'Donasi Luar', 3 UNION
			select 'Barter', 4";
	$rb = $base->dbQuery($sqb);
	
	$spo = "select myconcats(a.kode_spbgb,
				   (select b.otoritas_d from mst_otoritas_d b
					where b.kode_otoritas_d=a.kode_gk)) as kode_spbgb
				   , a.kode_spbgb
			from spb_gudang_besar a where a.kode_spbgb='".trim($this->get_var('kode_skbgb',$rs->fields['kode_skbgb']))."'";
	if($this->get_var('kode_gk', $rs->fields['kode_gk'])!='') $spo .= " and a.kode_gk=".$this->get_var('kode_gk', $rs->fields['kode_gk']);
	$spo .= " order by a.tgl_spbgb,a.kode_spbgb";
	$rpo = $base->dbQuery($spo);
	
	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	
	$tot_ppn = $this->get_var('tot_ppn', 10);
	$materai = $this->get_var('materai', 3000);
	$set_disc = $tot_awal - $tot_disc;
	$vppnrp = ($tot_ppn/100) * $set_disc;
	$tot_netto = $set_disc + $vppnrp + $materai;
	
	$tgl_stb 			= explode(' ',$rs->fields['tgl_stb']);
	$tgl_stb 			= explode('-',$tgl_stb[0]);
	$tgl_faktur 		= explode(' ',$rs->fields['tgl_faktur']);
	$tgl_faktur 		= explode('-',$tgl_faktur[0]);
	$tgl_jatuh_tempo 	= explode(' ',$rs->fields['tgl_jatuh_tempo']);
	$tgl_jatuh_tempo 	= explode('-',$tgl_jatuh_tempo[0]);
	
	if($this->get_var('cara_bayar', $rs->fields['cara_bayar']) == 'CASH') $disabled = 'disabled';
	else $disabled = '';
	
	$tpl->assign(array(
		'SID'				=>	MYSID,
		'ERR'				=>	$errmsg,
		'NUMVAL'			=>	$numitem,
		'LIST'				=>	$base->getLang('Edit Terima Barang Untuk Ruangan'),
		'TGL_STB'			=>	$base->getLang('Tgl. Penerimaan'),
		'NO_FAKTUR'			=>	$base->getLang('No. Faktur'),
		'TGL_FAKTUR'		=>	$base->getLang('Tgl. Faktur'),
		'CBAYAR'			=>$base->getLang('Cara Bayar'),
		'KET'				=>	$base->getLang('Keterangan'),
		'TGL_JTEMPO'		=>	$base->getLang('Tgl. Jatuh Tempo'),
		'ASAL_BRG'			=>	$base->getLang('Asal Barang'),
		'KODE_PENG'			=>	$base->getLang('Kode Pengajuan'),
		'NAMA_PBF'			=>	$base->getLang('Nama PBF'),
		
		'VNOFAKTUR'			=>	$this->get_var('no_faktur', $rs->fields['no_faktur']),
		'CASH'				=>	$cash,
		'KREDIT'			=>	$kredit,
		'VKET'				=>	$this->get_var('keterangan', $rs->fields['keterangan']),
		'VASAL_BRG'			=>	$rb->getMenu2('asal_barang', $this->get_var('asal_barang', $rs->fields['asal_barang']), true, false, 0, 'class="textbox" onChange="document.frm_input.asal_barang.value=this.value;"'),
		'VKODE_PENG'		=>	$rpo->getMenu2('kode_skbgb', trim($this->get_var('kode_skbgb', $rs->fields['kode_skbgb'])), true, false, 0, 'class="textbox" onchange="document.frm_input.kode_skbgb.value=this.value;"'),
		'VNAMA_PBF'			=>	$rp->getMenu2('kode_supp', trim($this->get_var('kode_supp', $rs->fields['kode_supp'])), true, false, 0, 'class="textbox" onchange="document.frm_input.kode_supp.value=this.value;"'),
		'INSERT'  			=> 	$base->getLang('Insert To List'),
		'kode_stbgk'		=>	$this->get_var('kode_stbgk', $kode_stbgk),
		'kode_gk'			=>	$this->get_var('kode_gk', $rs->fields['kode_gk']),		
		
		// ----------------------------- //
		
		'vd1'				=> $this->get_var('d1', $tgl_stb[2]),
		'vm1'				=> $this->get_var('m1', $tgl_stb[1]),
		'vy1'				=> $this->get_var('y1', $tgl_stb[0]),
		'vd2'				=> $this->get_var('d2', $tgl_faktur[2]),
		'vm2'				=> $this->get_var('m2', $tgl_faktur[1]),
		'vy2'				=> $this->get_var('y2', $tgl_faktur[0]),
		'vd3'				=> $this->get_var('d3', $tgl_jatuh_tempo[2]),
		'vm3'				=> $this->get_var('m3', $tgl_jatuh_tempo[1]),
		'vy3'				=> $this->get_var('y3', $tgl_jatuh_tempo[0]),
		'VCASH'				=> $this->get_var('cara_bayar', $rs->fields['cara_bayar']),
		'VAB'				=> $this->get_var('asal_barang', $rs->fields['asal_barang']),
		'VKS'				=> $this->get_var('kode_supp', $rs->fields['kode_supp']),
		'VSKBGB'			=> trim($this->get_var('kode_skbgb', $rs->fields['kode_skbgb'])),
		'disabled'			=> $disabled,
		
		// ----------------------------- //
		
		'VTOT_DISC'			=>	$tot_disc,
		'VTOT_PPN'			=>	$tot_ppn,
		'VMATERAI'			=>	$materai,
		'VTOT'				=>	$tot_awal,
		'VSET_DISC'			=>	$set_disc,
		'VPPNRP'			=>	$vppnrp,
		'VTOT_NETTO'		=>	$tot_netto,
	));
	
	//$this->fill_date_options_pengadaan($base,$tpl,$rs);
	$sqm = "SELECT satuan,kode_satuan FROM mst_satuan";
    $rm  = $base->dbquery($sqm);
    $tpl->assign('CBSAT',$rm->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
	
	
	
	
	$this->tpl = $tpl;
  }
  
  function sub_act_edit_terima_pengadaan($base)
  {
  	$base->db->debug = false;
  	foreach($_SESSION['input_brg'] as $x => $y)
	{
		$data					= $y;
		$data['banyak'] 		= $this->P['banyak'][$x];
		$data['harga_dasar'] 	= $this->P['harga_dasar'][$x];
		$data['discount']		= $this->P['discount'][$x];
		$data['discount_rp']	= $this->P['discount_rp'][$x];
		$data['no_batch']		= $this->P['no_batch'][$x];
		$data['jumlah']			= $this->P['jumlah'][$x];
		$_SESSION['input_brg'][$x] = $data;		
		//echo 'banyak : '.$this->P['banyak'][$x].'<br>';
	}
	
  	$rec = $this->P;		
	$kode_stbgk = $this->get_var('kode_stbgk');
	
	$sqlu[] = "delete from stb_gudang_kecil_d where kode_stbgk='".$kode_stbgk."'";
	$sqlu[] = "delete from stb_gudang_kecil where kode_stbgk='".$kode_stbgk."'";
	
	$rec['kode_terima']		= $base->dbGetOne("select nextval('stb_gudang_kecil_kode_terima_seq')");
	$rec['tgl_stb'] 		= $this->P['y1'].'-'.$this->P['m1'].'-'.$this->P['d1'];
	$rec['tgl_faktur'] 		= $this->P['y2'].'-'.$this->P['m2'].'-'.$this->P['d2'];
	if(($this->P['y3'] != '') || ($this->P['m3'] != '') || ($this->P['d3'] != ''))
	$rec['tgl_jatuh_tempo'] = $this->P['y3'].'-'.$this->P['m3'].'-'.$this->P['d3'];	
	$rec['modify_id'] 		= $_SESSION['userdata']->pid;
	$rec['modify_time'] 	= date('Y').'-'.date('m').'-'.date('d');
	$rec['tot_dics']		= $this->P['total_discount'];
	$rec['ppn']				= $this->P['tot_ppn'];
	
	$sql = "select * from stb_gudang_kecil where 1=2";
	$rs = $base->dbQuery($sql);
	$sqlu[] = $base->db->getInsertSql($rs, $rec);	
	
	$sql = "select * from stb_gudang_kecil_d where 1=2";
	$rss = $base->dbQuery($sql);
	
	// check kalo tidak ada di stb_gudang_kecil_d maka delete di stok_gudang_kecil
	$sqc = "select kode_brg from stok_gudang_kecil where kode_stbgk='".$kode_stbgk."'";
	$rc = $base->dbQuery($sqc);
	if(!$rc->EOF) {
		while(!$rc->EOF)
		{
			$sqd = "select kode_brg from stb_gudang_kecil_d where kode_stbgk='".$kode_stbgk."' and kode_brg='".$rc->fields['kode_brg']."'";
			$rd = $base->dbQuery($sqd);
			if($rd->EOF) 
				$sqlu[] = "delete from stok_gudang_kecil where kode_stbgk='".$kode_stbgk."' and kode_brg='".$rc->fields['kode_brg']."'";
			$rc->moveNext();
		}
	}
	
	foreach($_SESSION['input_brg'] as $k => $v)
	{
		/*
		$rec2['kode_stbgk'] 	= $this->P['kode_stbgk'];
		$rec2['kode_brg'] 		= $v['kode_brg'];
		$rec2['banyak'] 		= $this->P['banyak'];
		$rec2['kode_satuan'] 	= $this->P['kode_satuan'];
		$rec2['kode_supp'] 		= $this->P['kode_supp'];
		$rec2['harga_dasar'] 	= $this->P['harga_dasar'];
		$rec2['harga_jual'] 	= $this->P['harga_jual'];
		$rec2['harga_askes'] 	= $this->P['harga_askes'];
		$rec2['exp_date'] 		= $this->P['exp_date'];		
		$rec2['kode_terima'] 	= $rec['kode_terima'];
		$rec2['jumlah'] 		= $this->P['jumlah'];
		$rec2['discount'] 		= $this->P['discount'];
		$rec2['no_batch'] 		= $this->P['no_batch'];
		*/
		$v['kode_terima_d'] 	= $base->dbGetOne("select nextval('stb_gudang_kecil_d_kode_terima_d_seq')");
		/*
		$rec2['discount_rp'] 	= $this->P['discount_rp'];		
		$rec2['ppnpersen'] 		= $rec['ppnpersen'];
		$rec2['ppnrp'] 			= $this->P['ppnrp'];
		$rec2['hna'] 			= $this->P['hna'];
		
		print('<pre>');
		print_r($v);
		print('</pre>');
		*/
		$sqlu[] = $base->db->getInsertSql($rss, $v);
		
		$v['tgl_stok'] 	= $rec['tgl_stb'];
		$v['jumlah_terima'] = $v['banyak'];
		$v['kode_gk']	= $this->P['kode_gk']; // ?
		$v['harga_beli'] = $v['harga_dasar'];
		$v['nobatch'] 	= $v['no_batch'];
		$v['asal_barang'] = $this->P['asal_barang'];		
		
		$sqt = "select * from stok_gudang_kecil 
				where kode_stbgk='".$this->P['kode_stbgk']."' 
					  and kode_brg='".$v['kode_brg']."'";
		$rt = $base->dbQuery($sqt);
		
		if(!$rt->EOF) {
			//$terima_anyar = @intval($rec2['jumlah_terima'] - $rt->fields['jumlah_terima']);	
			//$rec2['jumlah'] = $rt->fields['jumlah'] + $terima_anyar;			
			$sqlu[] = $base->db->getUpdateSql($rt, $v);
		} else {
			$sqlu[] = $base->db->getInsertSql($rt, $v);
		}
	}	
	/*
	print('<pre>');
	print_r($_SESSION['input_brg']);
	print('</pre>');
	
	print('<pre>');
	print_r($sqlu);
	print('</pre>');
	die();
	*/
	$this->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    $ok = true;
    foreach ($sqlu as $i=>$j)
    {
      if (!$ok) {
	  	break;     		
	  }
      $ok = $base->dbquery($j);
    }

    if (!$ok)
    {
      $base->db->rollbackTrans();
    }
    else
    {
      $tpl = $base->getMessagePage($base->getLang('Proses Update Penerimaan Selesai.'));
      $base->db->commitTrans();
    }
    $this->kcfg['soft_error'] = false;
	//die();
    die('<script language="javascript">window.location.replace(\'?mod=pharmacy_depot&cmd=list_terima_pengadaan&'.MYSID.'\');</script>');
  }
  
  function sub_edit_terima_pengadaan_old($base)
  {
  	$tpl = $base->_get_tpl('pharmacy_depot_pengadaan_terima_edit.html');
	$tpl->defineDynamicBlock('row');	
	$dp = new dateparse;
	$errmsg = $this->page_msg;
	$stbgk = $this->get_var('kode_stbgk');
	$numitem = 0;
	
	$sqa = "select a.*
			from stb_gudang_kecil a
			where a.kode_stbgk='".$stbgk."'";
	$ra = $base->dbQuery($sqa);	
	
	$data = array();
	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
    {
		$numitem = @intval($base->dbGetOne("select count(b.kode_stbgk) from stb_gudang_kecil_d b where b.kode_stbgk='".$stbgk."'"));
		$_SESSION['input_brg'] = array();		
		
		$sqs = "select a.*,b.nama_brg 
				from stb_gudang_kecil_d a, mst_barang b 
				where a.kode_brg=b.kode_brg and a.kode_stbgk='{$stbgk}'";
		$rs = $base->dbQuery($sqs);
		if($rs->EOF) {
			$tpl->assign('row','');
			$tpl->assign('NONE','none');
		} else {
			$i = 1; $j = $tot_disc = $tot_awal = $set_disc = 0;
			while(!$rs->EOF)
			{
				$rs->fields['exp_date'] = explode(' ', $rs->fields['exp_date']);
				$rs->fields['exp_date'] = $rs->fields['exp_date'][0];				
				$expdate = explode('-',$rs->fields['exp_date']);				
				$xd  = $dp->get_combo_option_date($expdate[2]);
				$xm  = $dp->get_combo_option_month($expdate[1]);
				$xy  = $dp->get_combo_option_year($expdate[0],date('Y')-1,date('Y')+1);
				
				$tpl->assignDynamic('row',array(
					'VNORM'		=>	$i++,
					'VKODE'		=>	$rs->fields['kode_brg'],
					'VITEM'		=>	$rs->fields['nama_brg'],
					'EXD'		=>	$xd,
					'EXM'		=>	$xm,
					'EXY'		=>	$xy,
					'VJUMLAH'	=>	$rs->fields['banyak'],
					'VHRG'		=>	$rs->fields['harga_dasar'],
					'VDISCP'	=>	$rs->fields['discount'],
					'VDISCR'	=>	$rs->fields['discount_rp'],
					'VBATCH'	=>	$rs->fields['no_batch'],
					'VSUB'		=>	$rs->fields['jumlah'],
					'VNUM'		=>	$j,
				));
				
				$tot_disc += $rs->fields['discount_rp'];
				$tot_awal += $rs->fields['harga_dasar'] * $rs->fields['banyak'];
				$set_disc += $rs->fields['jumlah'];
								
				$j++;
				
				$data[] = $rs->fields;				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		$_SESSION['input_brg'] = $data;
		//unset($_SESSION['input_brg']);		
	}
	else
	{
		if ($this->get_var('inp') == 'remove')
		{
			$num = @intval($this->get_var('num'));
			if (is_array($_SESSION['input_brg']))
			{
			  $_SESSION['input_brg'][$num] = '';
			  unset($_SESSION['input_brg'][$num]);
			}
		}
		elseif ($this->get_var('pesan') == '')
		{
			//init new value to session
			$data['kode_brg']    	= $this->get_var('kode_brg');
			$data['banyak']      	= @floatval($this->get_var('banyak',0));
			$data['nama_brg']    	= $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
			
			if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive.';
			
			$data['kode_satuan'] 	= $this->get_var('kode_satuan');	
			$data['exp_date'] 		= $this->get_var('expy').'-'.$this->get_var('expm').'-'.$this->get_var('expd');						
			$data['harga_dasar'] 	= $this->get_var('harga_dasar');
			$data['harga_jual'] 	= $this->get_var('harga_jual');
			$data['harga_askes'] 	= $this->get_var('harga_askes');	   
			$data['discount'] 		= $this->get_var('discount');
			$data['discount_rp'] 	= $this->get_var('discount_rp');
			$data['jumlah'] 		= ($data['harga_dasar'] * $data['banyak']) - $data['discount_rp'];
			$data['batch'] 			= $this->get_var('batch');
			
			if ($errmsg == '') //valid
			{
				//check if same regpid and kode_brg is exists
				$found = false;
				foreach ($_SESSION['input_brg'] as $k=>$v)
				{
					$i = 0;
					if ($v['kode_brg'] == $data['kode_brg'])
					{
						$i++;
						$found = true;
						$_SESSION['input_brg'][$k]['banyak'] = $v['banyak']+$data['banyak'];
						break;
					}
				}
				if (!$found)
				{
					//add to session
					$_SESSION['input_brg'][] = $data;
				}
			} // if ($errmsg == '') //valid						
		} // if ($this->get_var('inp') == 'remove') dan elseif ($this->get_var('pesan') == '')
			
		//loop through session data, 
		$i = 1; $j = $tot_disc = $tot_awal = $set_disc = 0;
		foreach ($_SESSION['input_brg'] as $k=>$v)
		{
			$tpl->assignDynamic('row', array(
				'VNORM'   	=> $i,
				'VKODE'   	=> $v['kode_brg'],
				'VITEM'   	=> $v['nama_brg'],
				'VJUMLAH' 	=> $v['banyak'],
				'VNUM'    	=> $k,
				'VSAT'    	=> $v['kode_satuan'],		  
				'EXPDATE'	=> $v['expy'].'-'.$v['expm'].'-'.$v['expd'],
				'VHRG'		=> $this->format_money($base,$v['harga_dasar']),
				'VDISCP'	=> $v['discount'],
				'VDISCR'	=> $this->format_money($base,$v['discount_rp']),
				'VBATCH'	=> $v['batch'],
				'VSUB'		=> $this->format_money($base,$sub_total),
				'HD'		=> $v['harga_dasar'],
			));
			/*
			$tpl->assignDynamic('row',array(
					'VNORM'		=>	$i++,
					'VKODE'		=>	$rs->fields['kode_brg'],
					'VITEM'		=>	$rs->fields['nama_brg'],
					'EXD'		=>	$xd,
					'EXM'		=>	$xm,
					'EXY'		=>	$xy,
					'VJUMLAH'	=>	$rs->fields['banyak'],
					'VHRG'		=>	$rs->fields['harga_dasar'],
					'VDISCP'	=>	$rs->fields['discount'],
					'VDISCR'	=>	$rs->fields['discount_rp'],
					'VBATCH'	=>	$rs->fields['no_batch'],
					'VSUB'		=>	$rs->fields['jumlah'],
					'VNUM'		=>	$j,
				));
		*/
			$tot_awal 	= $sub_total;			
			$tot_disc 	+= $v['discount_rp'];
			$tot 		+= $v['harga_dasar'] * $v['banyak'];		
			
			$tpl->parseConcatDynamic('row');
		}
		if (count($_SESSION['input_brg']) == 0)
		{
			$tpl->assign('row','');
			$tpl->assign('NONE','none');
		}
		
	} // if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
	
	print('<pre>');
	print_r($_SESSION['input_brg']);
	print('</pre>');
		
	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	
	if($this->get_var('cara_bayar', $ra->fields['cara_bayar']) == 'CASH') {
		$cash = 'selected';
		$kredit = '';
	} else {
		$cash = '';
		$kredit = 'selected';
	}
	$sqb = "select 'PBF', 0 UNION
			select 'Konsinyasi', 1 UNION
			select 'Donasi Dalam', 2 UNION
			select 'Donasi Luar', 3 UNION
			select 'Barter', 4";
	$rb = $base->dbQuery($sqb);
	
	$tot_ppn = $this->get_var('tot_ppn', 10);
	$materai = $this->get_var('materai', 3000);
	$set_disc = $tot_awal - $tot_disc;
	$vppnrp = ($tot_ppn/100) * $set_disc;
	$tot_netto = $set_disc + $vppnrp + $materai;
	
	$spo = "select myconcats(a.kode_spbgb,
				   (select b.otoritas_d from mst_otoritas_d b
					where b.kode_otoritas_d=a.kode_gk)) as kode_spbgb
				   , a.kode_spbgb
			from spb_gudang_besar a where a.kode_spbgb='".trim($this->get_var('kode_skbgb',$ra->fields['kode_skbgb']))."'";
	if($this->get_var('kode_gk', $ra->fields['kode_gk'])!='') $spo .= "and a.kode_gk=".$this->get_var('kode_gk', $ra->fields['kode_gk']);
	$spo .= " order by a.tgl_spbgb,a.kode_spbgb";
	$rpo = $base->dbQuery($spo);
	
	$tpl->assign(array(
		'LIST'			=>	'Terima Barang Untuk Ruangan',
		'SID'			=>	MYSID,
		'ERR'			=>	$errmsg,
		'NUMVAL'		=>	$numitem,
		'TGL_STB'		=>	'Tanggal Penerimaan',
		'NO_FAKTUR'		=>	'No Faktur',
		'VNOFAKTUR'		=>	$this->get_var('no_faktur', $ra->fields['no_faktur']),
		'TGL_FAKTUR'	=>	'Tgl. Faktur',
		'CBAYAR'		=>	'Cara Bayar',
		'CASH'			=>	$cash,
		'KREDIT'		=>	$kredit,
		'KET'			=>	'Keterangan',
		'VKET'			=>	$this->get_var('keterangan', $ra->fields['keterangan']),
		'TGL_JTEMPO'	=>	'Tgl. Jatuh Tempo',
		'ASAL_BRG'		=>	'Asal Barang',
		'VASAL_BRG'		=>	$rb->getMenu2('asal_barang', $this->get_var('asal_barang', $ra->fields['asal_barang']), true, false, 0, 'class="textbox" onChange="document.frm_input.asal_barang.value=this.value;"'),
		'KODE_PENG'		=>	'Kode Pengajuan',
		'VKODE_PENG'	=>	$rpo->getMenu2('kode_skbgb', $this->get_var('kode_skbgb', trim($ra->fields['kode_skbgb'])), true, false, 0, 'class="textbox" onchange="document.frm_input.kode_skbgb.value=this.value;"'),
		'NAMA_PBF'		=>	'Nama PBF',
		'VNAMA_PBF'		=>	$rp->getMenu2('kode_supp', $this->get_var('kode_supp', trim($ra->fields['kode_supp'])), true, false, 0, 'class="textbox" onchange="document.frm_input.kode_supp.value=this.value;"'),
		'VTOT_DISC'		=>	$tot_disc,
		'VTOT_PPN'		=>	$tot_ppn,
		'VMATERAI'		=>	$materai,
		'VTOT'			=>	$tot_awal,
		'VSET_DISC'		=>	$set_disc,
		'VPPNRP'		=>	$vppnrp,
		'VTOT_NETTO'	=>	$tot_netto,
	));
	
	$this->fill_date_options_pengadaan($base,$tpl);	

    $sqm = "SELECT satuan,kode_satuan FROM mst_satuan";
    $rm  = $base->dbquery($sqm);
    $tpl->assign('CBSAT',$rm->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
	
	$this->tpl = $tpl;
  }
  
  function fill_detail_terima_pengadaan($base, &$tpl)
  {  	
  	$ttpl = $base->_get_tpl('pharmacy_depot_pengadaan_terima_detail.html');
    $ttpl->defineDynamicBlock('row');	
	$errmsg = $this->page_msg;
	$numitem = 0;
	
	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
    {
      $_SESSION['input_brg'] = array();
      $ttpl->assign('row','');
	  $ttpl->assign('NONE','none');
    }
    else
    {
      if ($this->get_var('inp') == 'remove')
      {
        $num = @intval($this->get_var('num'));
        if (is_array($_SESSION['input_brg']))
        {
          $_SESSION['input_brg'][$num] = '';
          unset($_SESSION['input_brg'][$num]);
        }
      }
      elseif ($this->get_var('pesan') == '')
      {
       //init new value to session
       $data = array();
       $data['kode_brg']    = $this->get_var('kode_brg');
       $data['banyak']      = @floatval($this->get_var('banyak',0));
       $data['nama_brg']    = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
       if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
       if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive.';
       $data['kode_satuan'] = $this->get_var('kode_satuan');
	   
	   $data['expd'] = $this->get_var('expd');
	   $data['expm'] = $this->get_var('expm');
	   $data['expy'] = $this->get_var('expy');
	   	   
	   $data['harga_dasar'] = $this->get_var('harga_dasar');
	   $data['harga_jual'] = $this->get_var('harga_jual');
	   $data['harga_askes'] = $this->get_var('harga_askes');	   
	   $data['discount'] = $this->get_var('discount');
	   $data['discount_rp'] = $this->get_var('discount_rp');
	   $data['sub_total'] = ($data['harga_dasar'] * $data['banyak']) - $data['discount_rp'];
	   $data['batch'] = $this->get_var('batch');	   
       $regpid = @intval($this->get_var('regpid',-1));
       if ($regpid > 0)
       {
         $data['regpid']      = $regpid;
         $sqlx = "SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex FROM person a,regpatient b,department c WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'";
         $rs = $base->dbquery("SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex FROM person a,regpatient b,department c WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'");
         $data['nama_pasien'] = $rs->fields['nama'];
         $data['pid'] = $rs->fields['pid'];
         $data['sex'] = $rs->fields['sex'];
         if ($data['pid'] == '') $errmsg .= '\\nError: '.$sqlx.' Patient not found';
       }
       $doctor_id = @intval($this->get_var('doctor_id',-1));
       if ($doctor_id > 0)
       {
         $data['doctor_id']   = $doctor_id;
         $data['nama_doctor'] = $base->dbGetOne("SELECT a.nama FROM list_dokter a WHERE a.pid='$doctor_id'");
       }

       if ($errmsg == '') //valid
       {
         //check if same regpid and kode_brg is exists
         $found = false;
         foreach ($_SESSION['input_brg'] as $k=>$v)
         {
					 $i = 0;
           if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) && ($v['kode_supp'] == $data['kode_supp']))
           {
						 $i++;
             $found = true;
             $_SESSION['input_brg'][$k]['banyak'] = $v['banyak']+$data['banyak'];
             break;
           }
         }
         if (!$found)
         {
           //add to session
           $_SESSION['input_brg'][] = $data;
         }
       }
      }
       
      //loop through session data, 
      $j = $tot_disc = $total = $set_disc = 0;
      foreach ($_SESSION['input_brg'] as $k=>$v)
      {
        $j++;
        $numitem++;
        $VPAS = $VNORM = '';
        if ($v['pid'])
        {
          $VNORM = $this->get_medical_record_id($v['pid']);
          $VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'"><img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.$this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
        }
		$sub_total = $v['sub_total'];
        $ttpl->assignDynamic('row', array(
          'VNORM'   => $j,
          'VPAS'    => $VPAS,
          'VKODE'   => $v['kode_brg'],
          'VITEM'   => $v['nama_brg'],
          'VJUMLAH' => $v['banyak'],
          'VNUM'    => $k,
          'VSAT'    => $v['kode_satuan'],		  
		  'EXPDATE'	=> $v['expy'].'-'.$v['expm'].'-'.$v['expd'],
		  'VHRG'	=> $this->format_money($base,$v['harga_dasar']),
		  'VDISCP'	=> $v['discount'],
		  'VDISCR'	=> $this->format_money($base,$v['discount_rp']),
		  'VBATCH'	=> $v['batch'],
		  'VSUB'	=> $this->format_money($base,$sub_total),
		  'HD'		=> $v['harga_dasar'],
        ));
		
		$tot_awal = $sub_total;
		
		$tot_disc += $v['discount_rp'];
		$tot += $v['harga_dasar'] * $v['banyak'];		
		
        $ttpl->parseConcatDynamic('row');
      }
      if (count($_SESSION['input_brg']) == 0)
      {
        $ttpl->assign('row','');
		$ttpl->assign('NONE','none');
      }
    }	
	/*
	print('<pre>');
	print_r($_SESSION['input_brg']);
	print('</pre>');
*/
	$sqb = "select 'PBF', 0 UNION
			select 'Konsinyasi', 1 UNION
			select 'Donasi Dalam', 2 UNION
			select 'Donasi Luar', 3 UNION
			select 'Barter', 4
			";
	$rb = $base->dbQuery($sqb);
	
	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	
	if($this->get_var('cara_bayar', 'CASH') == 'CASH') {
		$disabled = 'disabled';
		$cash = 'selected';
		$kredit = '';
	} else {
		$disabled = '';
		$kredit = 'selected';
		$cash = '';
	}
	
	$set_disc = $tot - $tot_disc;
	$tot_ppn = $this->get_var('tot_ppn', 10);
	$materai = $this->get_var('materai', 3000);
	$ppnrp = ($tot_ppn/100) * $set_disc;
	$tot_netto = $set_disc + $ppnrp + $materai;
	
	$spo = "select myconcats(a.kode_spbgb,
				   (select b.otoritas_d from mst_otoritas_d b
					where b.kode_otoritas_d=a.kode_gk)) as kode_spbgb
				   , a.kode_spbgb
			from spb_gudang_besar a where a.is_order='t'";
	if($this->get_var('kode_gk')!='') $spo .= "and a.kode_gk=".$this->get_var('kode_gk');
	$spo .= " order by a.tgl_spbgb,a.kode_spbgb";
	$rpo = $base->dbQuery($spo);
	
    $ttpl->assign(array(
      'LIST' 			=> $base->getLang('Terima Barang untuk Ruangan'),
      'TGL_STB'  		=> $base->getLang('Tanggal Penerimaan'),
      'NO_FAKTUR'  		=> $base->getLang('No. Faktur'),
      'TGL_FAKTUR'  	=> $base->getLang('Tgl. Faktur'),
      'SID'  			=> MYSID,
      'CBAYAR'  		=> $base->getLang('Cara Bayar'),
      'TGL_JTEMPO'  	=> $base->getLang('Tgl. Jatuh Tempo'),
      'ASAL_BRG'  		=> $base->getLang('Asal Barang'),
	  'VASAL_BRG'		=> $rb->getMenu2('asal_barang', $this->get_var('asal_barang'),true,false,0,'class="textbox" onChange="document.frm_input.asal_barang.value=this.value;"'),
      //'KODE_PENG'  		=> $base->getLang('Kode Pengajuan'),
	  'KODE_PENG'  		=> 'Kode Pengajuan',
	  'VKODE_PENG'		=> $rpo->getMenu2('kode_skbgb', $this->get_var('kode_skbgb'),true,false,0,'class="textbox" onChange="document.frm_input.kode_skbgb.value=this.value;"'),
      'NAMA_PBF'  		=> $base->getLang('Nama PBF'),
	  'VNAMA_PBF'		=> $rp->getMenu2('kode_supp', $this->get_var('kode_supp'),true,false,0,'class="textbox" onchange="document.frm_input.kode_supp.value=this.value;"'),
	  'VNOFAKTUR'		=> $this->get_var('no_faktur'),
	  'CASH'			=> $cash,
	  'KREDIT'			=> $kredit,	  	  
      'KET'  			=> $base->getLang('Keterangan'),	  
      'INSERT'  		=> $base->getLang('Insert To List'),
	  'KODE_GK'			=> $this->get_var('kode_gk'),
	  'ISF'				=> $this->get_var('is_farmasi'),	  
      'VKET'  			=> $this->get_var('keterangan'),
	  'VTOT_DISC'		=> $tot_disc,
	  'VTOT_PPN'		=> $tot_ppn,
	  'VMATERAI'		=> $materai,
	  'VTOT'			=> $tot,
	  'VSET_DISC'		=> $set_disc,
	  'VPPNRP'			=> $ppnrp,
	  'VTOT_NETTO'		=> $tot_netto,
	  
      'NORM'  			=> $base->getLang('No RM'),
      'ERR'   			=> $errmsg,
      'NUMVAL' 			=> $numitem,
      'GK'     			=> $base->getLang('Gudang Asal'),
	  'KODE_PESAN'		=> 'Kode Pemesan',
	  'VKODE_PESAN'		=> $this->get_var('kode_pesan'),
	  'IS_FARMASI'		=> 'Tujuan',
	  
	  'vd1'				=> $this->get_var('d1'),
	  'vm1'				=> $this->get_var('m1'),
	  'vy1'				=> $this->get_var('y1'),
	  'vd2'				=> $this->get_var('d2'),
	  'vm2'				=> $this->get_var('m2'),
	  'vy2'				=> $this->get_var('y2'),
	  'vd3'				=> $this->get_var('d3'),
	  'vm3'				=> $this->get_var('m3'),
	  'vy3'				=> $this->get_var('y3'),
	  'VCASH'			=> $this->get_var('cara_bayar'),
	  'VAB'				=> $this->get_var('asal_barang'),
	  'VKS'				=> $this->get_var('kode_supp'),
	  'VSKBGB'			=> $this->get_var('kode_skbgb'),
	  'disabled'		=> $disabled,
    ));

    $this->fill_date_options_pengadaan($base,$ttpl);	

    $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
    $rs  = $base->dbquery($sql);
    $ttpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
	
	$tpl->assign('DETAIL',$ttpl,'template');
  }
  
  function sub_act_terima_pengadaan($base)
  {
  	$base->db->debug = true;
  	$rec = $this->P;		
	$ids    = $this->get_var('id');
	$numitem = $this->get_var('numitem');
    $banyak = $this->get_var('banyak');
    $satuan = $this->get_var('satuan');
    $exp_date = $this->get_var('exp_date');
    $kode_skbgk = $this->get_var('kode_skbgb');
    $kode_gk = $this->get_var('kode_gk');
    if ($numitem < 1)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Error: Tidak Ada List Barang.'));
      return;
    }

    $sqli = array();
    $rec['kode_stbgk'] 		= $base->dbGetOne("SELECT get_next_stbgk()");
	$rec['tgl_stb'] 		= $this->P['y1'].'-'.$this->P['m1'].'-'.$this->P['d1'];
	$rec['penerima'] 		= $_SESSION['userdata']->login_name;
	$rec['kode_terima'] 	= $base->dbGetOne("SELECT nextval('stb_gudang_kecil_kode_terima_seq')");
	$rec['tgl_faktur'] 		= $this->P['y2'].'-'.$this->P['m2'].'-'.$this->P['d2'];
	$rec['tgl_jatuh_tempo'] = $this->get_var('y3', date('Y')).'-'.$this->get_var('m3', date('m')).'-'.$this->get_var('d3', date('d'));
	$rec['total_discount']	= $this->P['tot_dics'];
	$rec['ppn']				= $this->P['tot_ppn'];
	$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
		
	$sql = "select * from stb_gudang_kecil where 1=2";
	$rs = $base->dbQuery($sql);	
	$sqli[] = $base->db->getInsertSql($rs, $rec);

    foreach ($_SESSION['input_brg'] as $k => $v)
    {
      if (@floatval($v['banyak']) > 0)
      {
	  	$rec2['kode_stbgk'] 	= $rec['kode_stbgk'];
		$rec2['kode_brg'] 		= $v['kode_brg'];
		$rec2['banyak'] 		= $v['banyak'];
		$rec2['kode_satuan'] 	= $v['kode_satuan'];
		$rec2['kode_supp'] 		= $this->P['kode_supp'];
		$rec2['harga_dasar'] 	= $v['harga_dasar'];
		$rec2['harga_jual'] 	= $v['harga_jual'];
		$rec2['harga_askes'] 	= $v['harga_askes'];
		$rec2['exp_date'] 		= $v['expy'].'-'.$v['expm'].'-'.$v['expd'];
		$rec2['kode_terima'] 	= $rec['kode_terima'];
		$rec2['jumlah'] 		= $v['sub_total'];
		$rec2['discount'] 		= $v['discount'];
		$rec2['no_batch'] 		= $v['batch'];
		$rec2['kode_terima_d'] 	= $base->dbGetOne("SELECT nextval('stb_gudang_kecil_d_kode_terima_d_seq')");
		$rec2['discount_rp'] 	= $v['discount_rp'];
		//$rec2['ppnpersen'] 		= $v['?'];
		//$rec2['ppnrp'] 			= $v['?'];
		$hna = $v['harga_dasar'] + ((10/100) * $v['harga_dasar']);
		$rec2['hna'] 			= $hna;		
        $sql = "SELECT * FROM stb_gudang_kecil_d WHERE 1=2";
		$rs = $base->dbQuery($sql);		
		$sqli[] = $base->db->getInsertSql($rs, $rec2);
		
		$rec2['tgl_stok'] 		= $rec['tgl_stb'];
		$rec2['jumlah'] 		= $rec2['jumlah_terima'] = $rec2['banyak'];
		$rec2['kode_gk'] 		= $this->P['kode_gk'];
		$rec2['harga_beli'] 	= $v['harga_dasar'];
		$rec2['harga_jual'] 	= $v['harga_jual'];
		$rec2['nobatch'] 		= $v['batch'];
		//$rec2['jumlah_terima'] 	= $v['?'];
		$rec2['id_stok'] 		= $base->dbGetOne("SELECT nextval('stok_gudang_kecil_id_stok_seq')");
		//$rec2['stok_hilang'] 	= $this->P['?'];
		//$rec2['stok_rusak'] 	= $this->P['?'];
		//$rec2['perioda'] 		= $this->P['?'];
		$rec2['asal_barang'] 	= $this->P['?'];
		//$rec2['salah_input'] 	= $this->P['?'];
		
		$sqk = "SELECT * FROM stok_gudang_kecil WHERE 1=2";
		$rk = $base->dbQuery($sqk);
		$sqli[] = $base->db->getInsertSql($rk, $rec2);
      }
    }
		/*
		echo "TEST<br>";
		print('<pre>');
		print_r($sqli);
		print('</pre>');
		
		print('<pre>');
		print_r($_SESSION['input_brg']);
		print('</pre>');
		die();
		*/
	
	if($this->P['kode_skbgb']!='')
		$sqli[] = "update spb_gudang_besar set is_order='f' where kode_spbgb='".$this->P['kode_skbgb']."'";

    $this->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    $ok = true;
    foreach ($sqli as $k=>$v)
    {
      if (!$ok) break;
      $sql = $v;
      $ok = $base->dbquery($sql);
    }

    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $tpl = $base->getMessagePage($base->getLang('Proses Penerimaan Selesai.'));
      $base->db->commitTrans();
    }
    $this->kcfg['soft_error'] = false;
	//die();
    die('<script language="javascript">window.location.replace(\'?mod=pharmacy_depot&cmd=terima&'.MYSID.'\');</script>');
  }
  
  function sub_popup_select_barang($base)/*{{{*/
  {
  	#$base->db->debug = true;
    $tpl = $base->_get_tpl('select_mst_barang_pengadaan.html');
    $tpl->defineDynamicBlock(array('row'));
		
		if ($this->get_var('ruang') !='')
		{
			$kd_ruang=$this->get_var('ruang');
			$keyw = strtoupper($this->get_var('keyw',''));
			$sql = "SELECT 	a.kode_brg,a.jumlah,get_satuan(a.kode_brg) AS allsatuan,b.nama_brg 
					FROM 	stok_ruangan a,mst_barang b 
					WHERE 	a.kode_brg=b.kode_brg and a.kode_ruang='$kd_ruang' and date(now())<= a.exp_date and (a.kode_brg LIKE '%%{$keyw}%%' OR UPPER(b.nama_brg) LIKE '%%{$keyw}%%') 
					group by a.kode_brg,a.jumlah,allsatuan,b.nama_brg  
					";
		}else{
			$keyw = strtoupper($this->get_var('keyw',''));
			$sql = "SELECT * FROM (SELECT 	kode_brg,nama_brg,kode_satuan,get_satuan(kode_brg) AS allsatuan, harga_dasar,harga_jual,harga_askes 
					FROM 	mst_barang 
					WHERE 	kode_brg LIKE '%%{$keyw}%%' OR UPPER(nama_brg) LIKE '%%{$keyw}%%' 
					ORDER BY kode_brg 
					LIMIT 	300) x ";
		}
		#die('test');
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
			//---
			$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
			$rs_sat = $base->dbquery($sql_sat);
			$sats = '';
			while (!$rs_sat->EOF)
			{
				$sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
				$rs_sat->moveNext();
			}
			//---
			$nm_brg = $rs->fields['nama_brg'];
      $allsat = $rs->fields['allsatuan'];
      $psat = ",'".str_replace(" ","','",trim($allsat))."'";
      if ($psat == ",''")
      {
        $psat = ",'{$rs->fields['kode_satuan']}'";
        $allsat = $rs->fields['kode_satuan'];
      }
      
      if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
      {
        $kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."',{$rs->fields['harga_dasar']},{$rs->fields['harga_jual']},{$rs->fields['harga_askes']}";
        $script="<script language=\"JavaScript\">";
        $script.="window.opener.list_cbsatuan(".$kode.");";
        $script.="window.close();";
        $script.="</script>";
        die($script);
      }
		
      $tpl->AssignDynamic('row', array(
        'VKODE' => $rs->fields['kode_brg'],
        'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."',{$rs->fields['harga_dasar']},{$rs->fields['harga_jual']},{$rs->fields['harga_askes']}",
        //'VKODES'=> "'{$rs->fields['kode_brg']}' {$psat},'".htmlentities($nm_brg)."'",
        'VITEM' =>$nm_brg ,		
        'VSAT'  => $allsat
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_pesan($base)/*{{{*/
  {
    	$tpl = $base->_get_tpl('pharmacy_depot_pesan.html');
    	$tpl->defineDynamicBlock('row');
    	$errmsg = $this->page_msg;
    	$numitem = 0;
		
		// add by akim
		if($this->get_var('ordertype_nya')=='pr'){$tpl->assign(array('VCAMP'=>'','VCPR'=>'Checked="Checked"' ));}
		else{$tpl->assign(array('VCAMP'=>'Checked="Checked"','VCPR'=>'' ));}
		$amo='';$pro='';$amno='';$prno='';
		//echo('sub:'.$this->get_var('ord_type').'<br>');
		
		//==============
		
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
			{
			$_SESSION['input_brg'] = array();
      		$tpl->assign('row','');
    		}
    	else{
      		if ($this->get_var('inp') == 'remove'){
        		$num = @intval($this->get_var('num'));
        		if (is_array($_SESSION['input_brg'])){
          			$_SESSION['input_brg'][$num] = '';
          			unset($_SESSION['input_brg'][$num]);
        		}
      		}
      		elseif ($this->get_var('pesan') == ''){
       		//init new value to session
	       		$data = array();
	       		$data['kode_brg']    	= $this->get_var('kode_brg');
				$data['kode_brg_asli']	= $this->get_var('kode_brg_asli');
	       		$data['banyak']      	= @floatval($this->get_var('banyak',0));
	       		$data['nama_brg']    	= $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
       			if ($data['nama_brg'] == '') 
       				$errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
       			if ($data['banyak'] <= 0) 
       				$errmsg .= '\nError: Amount must be positive.';
       			
       			$data['kode_satuan'] = $this->get_var('kode_satuan');
				$data['note'] = $this->get_var('note');
		   		$data['kode_supp'] = $this->get_var('kode_supp');
		   		$data['harga_dasar'] = $this->get_var('harga_dasar');
	   			$data['nama_supp'] = $this->get_var('nama_supp');
				$data['status_item'] = $this->get_var('status_item');
				
       			$regpid = @intval($this->get_var('regpid',-1));
       			if ($regpid > 0){
         			$data['regpid']      = $regpid;
         			$sqlx = "SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex FROM person a,regpatient b,department c WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'";
         			$rs = $base->dbquery("SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex FROM person a,regpatient b,department c WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'");
         			$data['nama_pasien'] = $rs->fields['nama'];
         			$data['pid'] = $rs->fields['pid'];
         			$data['sex'] = $rs->fields['sex'];
         			if ($data['pid'] == '') 
         				$errmsg .= '\\nError: '.$sqlx.' Patient not found';
       			}
       			$doctor_id = @intval($this->get_var('doctor_id',-1));
       			if ($doctor_id > 0){
	         		$data['doctor_id']   = $doctor_id;
	         		$data['nama_doctor'] = $base->dbGetOne("SELECT a.nama FROM list_dokter a WHERE a.pid='$doctor_id'");
       			}

       			if ($errmsg == '') {//valid{
         			//check if same regpid and kode_brg is exists
         			$found = false;
         			foreach ($_SESSION['input_brg'] as $k=>$v){
					$i = 0;
           				if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) 
							&& ($v['kode_supp'] == $data['kode_supp']))
							{
								$i++;
             					$found = true;
             					$_SESSION['input_brg'][$k]['banyak'] = $v['banyak']+$data['banyak'];
             					break;
           					}
         			}
         			if (!$found){
           				//add to session
           				$_SESSION['input_brg'][] = $data;
         			}
       			}
      		}
       
      		//loop through session data, 
      		$j = 0;
      		foreach ($_SESSION['input_brg'] as $k=>$v){
        		$j++;
        		$numitem++;
        		$VPAS = $VNORM = '';
        		if ($v['pid']){
          			$VNORM = $this->get_medical_record_id($v['pid']);
          			$VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'"><img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.$this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
        		}
        		$tpl->assignDynamic('row', array(
          			'VNORM'   => $j,
          			'VPAS'    => $VPAS,
          			'VKODE'   => $v['kode_brg'],
					'VKODEASLI'   => $v['kode_brg_asli'],
          			'VITEM'   => $v['nama_brg'],
          			'VJUMLAH' => $v['banyak'],
		        	'VNUM'    => $k,
		          	'VSAT'    => $v['kode_satuan'],
					'VNOTE'    => $v['note'],
					'VSUP'	=> $v['nama_supp'],
					'KS'	=> $v['kode_supp'],
					'VHD'	=> $this->format_money($base,$v['harga_dasar']),
					'HD'	=> $v['harga_dasar'],
					'VSTAT'  => strtoupper($v['status_item']),
        		));
        		$tpl->parseConcatDynamic('row');
      		}
      		if (count($_SESSION['input_brg']) == 0){
        		$tpl->assign('row','');
      		}
    	}
	
    	$sql = "SELECT nama_ruang,kode_ruang FROM v_ruang where is_show='t' order by lower(nama_ruang),kode_ruang";
	$rs  = $base->dbquery($sql);
    	//only on gb
	/*    
    	$sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas='1'";
    	$rss = $base->dbquery($sql);
	*/    

	$login_id = $_SESSION['userdata']->pid;
	$ns = 'none';
	if(($this->get_var('kode_gk', $_SESSION['userdata']->ruang) == 19) || ($this->get_var('kode_gk', $_SESSION['userdata']->ruang) == 16) || ($this->get_var('kode_gk', $_SESSION['userdata']->ruang) == 36))
	{
		$none = '';		
		if(($this->get_var('kode_supp') != '') || ($this->get_var('is_farmasi') != '')) {
			$if = 'selected';
			$it = '';
			$ns = '';
		} else {
			$it = 'selected';
			$if = '';
			$ns = 'none';
		}
	}else{
		$none = 'none';
	}
	//print('<pre>');	
	//print_r($_SESSION['userdata']);
	//print('</pre>');	
	
    	$tpl->assign(array(
      		'LIST' => $base->getLang('Pesan Barang untuk Ruangan'),
      		'TGL'  => $base->getLang('Tanggal'),
      		'DOK'  => $base->getLang('Dokter'),
      		'RUANG'  => $base->getLang('Ruangan Pemesan'),
      		'SID'  => MYSID,
      		'NAMA_OBAT'  => $base->getLang('Nama Obat'),
      		'KODE_OBAT'  => $base->getLang('Kode Obat'),
      		'JUMLAH'  => $base->getLang('Jumlah'),
      		'NAMA'  => $base->getLang('Nama Pasien'),
      		'SAT'  => $base->getLang('Satuan'),
      		'KET'  => $base->getLang('Keterangan'),
      		'INSERT'  => $base->getLang('Insert To List'),
      		//'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
			'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" '),
		//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
      		'VKET'  => $this->get_var('keterangan'),
      		'NORM'  => $base->getLang('No RM'),
      		'ERR'   			=> $errmsg,
      		'NUMVAL' 			=> $numitem,
      		'GK'     			=> $base->getLang('Gudang Asal'),
	  	'KODE_PESAN'		=> 'Kode Pemesan',
	  	'VKODE_PESAN'		=> $this->get_var('kode_pesan'),
	  	'IS_FARMASI'		=> $base->getLang('Tujuan'),
	  	'NONE'			=> $none,
	  	'NS'				=> $ns,
	  	'IT'				=> $it,
	  	'IF'				=> $if,
	  	'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
	  	'Kode_Item'=>$base->getlang('Kode Item'),
	  	'Nama_Item'=>$base->getlang('Nama Item'),
	  	'Jumlah'=>$base->getlang('Jumlah'),
	  	'Satuan'=>$base->getlang('Satuan'),
	  	'Harga_Dasar'=>$base->getlang('Harga Dasar'),
	  	'Pesan Item'=>$base->getlang('Pesan Item'),
	  	'Pilihan_Item'=>$base->getlang('Pilihan Item'),	  
    	));

    	$this->fill_date_options($base,$tpl);
	/*
    	$sql = "SELECT nama,pid FROM list_dokter WHERE is_dead='f' AND is_discharged='f'";
    	$rs  = $base->dbquery($sql);
    	$tpl->assign('CBDOK',$rs->getMenu2('doctor_id','',true,false,0,'class="textbox"'));
    	$sql = "SELECT LPAD((''||b.pid),6,'0')||' '||myconcats(b.name_real,b.name_marga),a.regpid FROM regpatient a,person b,department c where a.pid=b.pid AND a.is_discharged='f' AND a.current_dept_nr=c.did AND c.dept_code='RI'";
    	$rs  = $base->dbquery($sql);
    	$tpl->assign('CBPAS',$rs->getMenu2('regpid','',true,false,0,'class="textbox"'));
	*/    
    	$sql = "SELECT satuan,kode_satuan FROM mst_satuan";
    	$rs  = $base->dbquery($sql);
    	$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
    	if($this->get_var('ord_type')=='amprah_o'){$amo='checked';}
		if($this->get_var('ord_type')=='pr_o'){$pro='checked';}
		if($this->get_var('ord_type')=='amprah_no'){$amno='checked';}
		if($this->get_var('ord_type')=='pr_no'){$prno='checked';}
				$tpl->assign(array(
				'AMO'=>$amo,
				'PRO'=>$pro,
				'AMNO'=>$amno,
				'PRNO'=>$prno,	
				));
		
		//echo($this->get_var('ord_type'));
		
    	$this->tpl = $tpl;
  }/*}}}*/
 
 /* ----------Begin : Akim -------------
 	Menampilkan Items yang di approved,pending,reject oleh PM,TE,FM,CEO
 */
 function sub_list_approval_item_status($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('pharmacy_depot_approval_item_status.html');
	$tpl->defineDynamicBlock(array('row'));	
	$dp = new dateparse;
		$vmulai = $this->get_var('start_date', date('d-m-Y'));		
		$vtmulai = explode('-', $vmulai);
		$vtmulai = $vtmulai[2].'-'.$vtmulai[1].'-'.$vtmulai[0];	
		$vakhir = $this->get_var('finish_date', date('d-m-Y'));		
		$vtakhir = explode('-', $vakhir);
		$vtakhir = $vtakhir[2].'-'.$vtakhir[1].'-'.$vtakhir[0];	
		
	$sql = 'SELECT kode_otoritas_d, otoritas_d FROM mst_otoritas_d '.
               'WHERE kode_otoritas = 2 ORDER BY otoritas_d';
    $res = $base->dbQuery($sql);
	$kode_otoritas_d = $this->get_var('kode_otoritas_d');
        if($_SESSION['userdata']->ruang!='')
          $kode_otoritas_d = $this->get_var('kode_otoritas_d', $_SESSION['userdata']->ruang);

    // Create an combo box for list of available ruangan.
    $indCmbRuangan = str_repeat(' ', 14);
    $cmbRuangan = '';
    $ls_kode_otoritas_d = array();
	
    while(!$res->EOF) 
		{
         $ls_kode_otoritas_d[$res->fields['kode_otoritas_d']] =
         $res->fields['otoritas_d'];
         $res->moveNext();
        }
		
	$cmbRuangan = '<select name="kode_otoritas_d" class="textbox">'."\n";
    foreach ($ls_kode_otoritas_d as $value => $text)
		{
        $selected = $value == $kode_otoritas_d ? ' selected' : '';
        $cmbRuangan .= $indCmbRuangan . '  ' .sprintf('<option value="%s"%s>%s</option>'."\n",$value, $selected, $text);
        }
    $cmbRuangan .= $indCmbRuangan . '</select>';
	$namabrg = $this->get_var('keyw', null);
	$cha=$this->get_var('cha', 'app');
	$chpm=$this->get_var('chpm', 'pm');
		
	
		
		$sql = "select a.apid,b.apidd,a.approval_date,a.nomorpr,b.nomorpr_d,c.kode_gk,d.otoritas_d,b.kode_brg,
           			e.nama_brg,e.kode_brg_asli,b.jumlah,b.jumlah_app,b.harga,b.harga_app,b.kode_gk_ruangan,b.satuan,
					b.subtotal , b.subtotal_app, b.apidd_app_type, c.tgl_spbgk,b.app_desc
           		From
					approval_proses a,approval_proses_d b,spb_gudang_kecil c,mst_otoritas_d d,mst_barang e
     			Where
					a.apid=b.apid and 
					a.nomorpr=c.kode_spbgk and
           			c.kode_gk=d.kode_otoritas_d And
					b.kode_brg = e.kode_brg AND ";
         
		/* echo (' cha : '.$cha.'<br>'); echo (' by  : '.$chpm.'<br>');*/
		$judul="List ";   
         if ($cha == 'app')
              {
			  	if ($chpm == 'pm')
                	{$sql .= "  b.apidd_app_type='1a' ";
					$judul .=" Approved PR by Purchasing Manager Period ";
					}
                elseif ($chpm == 'te')
                	{$sql .= "  b.apidd_app_type='2a' ";
					$judul .=" Approved PR by Technical Expert Period ";}
                elseif ($chpm == 'fm')
                	{$sql .= "  b.apidd_app_type='3a' ";
					$judul .=" Approved PR by Finance Manager Period ";}
               	elseif ($chpm == 'ceo')
                	{$sql .= "  b.apidd_app_type='4a' ";
					$judul .=" Approved PR by C E O Period ";}
				$chaa='checked="checked"';
              }
         elseif ($cha == 'pnd')
              {
			  	if ($chpm == 'pm')
                	{$sql .= "  b.apidd_app_type='1b' ";
					$judul .=" Pending PR by Purchasing Manager Period ";}
                elseif ($chpm == 'te')
                	{$sql .= "  b.apidd_app_type='2b' ";
					$judul .=" Pending PR by Technical Expert Period ";}
                elseif ($chpm == 'fm')
                	{$sql .= "  b.apidd_app_type='3b' ";
					$judul .=" Pending PR by Finance Manager Period ";}
               	elseif ($chpm == 'ceo')
                	{$sql .= "  b.apidd_app_type='4b' ";
					$judul .=" Pending PR by C E O Period ";}
				$chap='checked="checked"';	
              }
          elseif ($cha == 'cnl')
              {
			  	if ($chpm == 'pm')
                	{$sql .= "  b.apidd_app_type='1c' ";
					$judul .=" Rejected PR by Purchasing Manager Period ";}
                elseif ($chpm == 'te')
                	{$sql .= "  b.apidd_app_type='2c' ";
					$judul .=" Rejected PR by Technical Expert Period ";}
                elseif ($chpm == 'fm')
                	{$sql .= "  b.apidd_app_type='3c' ";
					$judul .=" Rejected PR by Finance Manager Period ";}
               	elseif ($chpm == 'ceo')
                	{$sql .= "  b.apidd_app_type='4c' ";
					$judul .=" Rejected PR by C E O Period ";}
				$chac='checked="checked"';	
              }
           
          $sql .= " AND (date(tgl_spbgk) >= '".$vtmulai."' and date(tgl_spbgk) <= '".$vtakhir."')  ";
		  /*$sql = "Select b.nama_brg,b.kode_brg_asli,c.*
				FROM spb_gudang_kecil a,spb_gudang_kecil_d c,mst_barang b
				WHERE a.is_purchase='t' and a.kode_spbgk=c.kode_spbgk and 
				c.kode_brg=b.kode_brg and DATE(a.tgl_spbgk) BETWEEN DATE('".$vtmulai."') AND DATE('".$vtakhir."')";
		  */
		$judul .= " : ".$vmulai." - ".$vakhir;
		$sql .= ($kode_otoritas_d!='') ? " AND c.kode_gk=".$kode_otoritas_d : "";
		$sql .= ($namabrg!='') ? " AND (lower(e.kode_brg_asli) LIKE '%".strtolower($namabrg)."%' OR lower(e.nama_brg) LIKE '%".strtolower($namabrg)."%')" : "";
		$sql .=  " order by nomorpr_d ";
		//echo '<pre>'.$sql.'</pre>';	
		
		//$rs = $base->dbQuery($sql); 	
		
		$p = new TeraNavbar($base);
    	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    	$l= "";
    	$links = $p->getlinks("all","on");

    	if(!$rs->EOF)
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
    	{ $tpl->assign('row','');}
		
		$i=0;
		while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VPO'		=>	$rs->fields['nomorpr_d'],
					'VCODE'		=>	$rs->fields['kode_brg_asli'],
					'VNAME'		=>	$rs->fields['nama_brg'],					
					'VUOMR'		=>	$rs->fields['satuan'],
					'VQTYR'		=>	intval($rs->fields['jumlah']),
					'VUOMA'		=>	$rs->fields['satuan'],
					'VQTYA'		=>	intval($rs->fields['jumlah_app']),
					'VKET'		=>	$rs->fields['app_desc'],
					//'VJumlah'	=>	intval($rs->fields['banyak']),
					//'VUser'		=>	$rs->fields['pegawai'],
					//'VTgl'		=>	$dp->dbtstamp2stringlong($rs->fields['tanggal']),
					
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
				if ($chpm == 'pm')
                	{$chpmp = 'checked="checked"';}
                elseif ($chpm == 'te')
                	{$chpmt = 'checked="checked"';}
                elseif ($chpm == 'fm')
                	{$chpmf = 'checked="checked"';}
               	elseif ($chpm == 'ceo')
                	{$chpmc = 'checked="checked"';}
		
		
		
		$tpl->assign(array(
		'SID'		=> MYSID,
		'LIST' 		=> $base->getLang('List Approval PR'),
      	'RUANGAN'  	=> $base->getLang('Ruangan'),
      	'NAMA_ITEM' => $base->getLang('Nama Item'),
      	'KODE_ITEM' => $base->getLang('Kode Item'),
      	'MULAI'  	=> $base->getLang('Mulai'),
      	'AKHIR'  	=> $base->getLang('Akhir'),
      	'KET'  		=> $base->getLang('Keterangan'),
		'LIHAT' 	=> $base->getLang('Lihat'),
		'VMULAI'	=> $vmulai,
		'VAKHIR'	=> $vakhir,
		'COMBO_RUANGAN' => $cmbRuangan,
		'VNAMABRG'	=>$namabrg,
		'LIST_D'	=>$judul,
		'CHAA'		=>$chaa,
		'CHAP'		=>$chap,
		'CHAC'		=>$chac,
		
		'CHPMP'		=>$chpmp,
		'CHPMT'		=>$chpmt,
		'CHPMF'		=>$chpmf,
		'CHPMC'		=>$chpmc,
		));
		
		
		
	$this->tpl = $tpl;
  }/*}}}*/
  
 /* ----------END : Akim -------------*/
 
 
 
 
  
  // begin : haekal
  function sub_popup_select_supp($base)
  {
	$tpl = $base->_get_tpl('select_supp.html');
	$tpl->defineDynamicBlock(array('row'));	
	$kode_brg = $this->get_var('kode_brg');
	$keyw = $this->get_var('keyw');
	
	if($keyw!='') $addsql = " AND LOWER(c.nama_supp) LIKE '%%".strtolower($keyw)."%%'";
	$sql = "SELECT b.kode_supp, c.nama_supp, a.kode_brg, a.harga_dasar
					, (select d.nama_brg from mst_barang d where d.kode_brg='".$kode_brg."') as nama_brg
			FROM  stb_gudang_kecil_d a, stb_gudang_kecil b, mst_supplier c
			WHERE a.kode_stbgk=b.kode_stbgk AND b.kode_supp=c.kode_supp
				  AND a.kode_brg='".$kode_brg."' 
				  ".$addsql."
			GROUP BY b.kode_supp, c.nama_supp, a.kode_brg, a.harga_dasar
			ORDER BY a.harga_dasar";
	$rc = $base->dbQuery($sql);
	if($rc->EOF)
		$sql = "select c.kode_supp, c.nama_supp
					   , (select d.kode_brg from mst_barang d where d.kode_brg='".$kode_brg."') as kode_brg
					   , (select d.nama_brg from mst_barang d where d.kode_brg='".$kode_brg."') as nama_brg
					   , 0 as harga_dasar
				from mst_supplier c
				order by lower(c.nama_supp)";
	
	$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
    $l= "";
    $links = $p->getlinks("all","on");
    if($count_row > ($base->kcfg['maxnum']*2))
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
	
	if($rs->EOF) $tpl->assign('row','');
	else {
		while(!$rs->EOF)
		{
			
		
			$tpl->assignDynamic('row',array(
				'ITEM'	=>	$rs->fields['kode_brg'],
				'NITEM'	=>	$rs->fields['nama_brg'],
				'SUP'	=>	$rs->fields['nama_supp'],
				'HAR'	=>	$this->format_money($base,$rs->fields['harga_dasar']),
				'HD'	=>	$rs->fields['harga_dasar'],
				'KSUP'	=>	$rs->fields['kode_supp'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	}
	$this->tpl = $tpl;
  }
  // end : haekal
	
  function sub_act_pesan($base)/*{{{*/
  {
		$u = new User($base,'auth');
		$u->Q['cmd'] = 'pesan';
		$u->Q['mod'] = 'pharmacy_depot';
		$u->sub_auth($base);
		$isf = $this->get_var('is_farmasi','t');
		

    if (is_array($_SESSION['input_brg']))
    {
      $record['keterangan'] = $this->get_var('keterangan');
      $record['status'] = 1;
      $record['kode_gk'] = $this->get_var('kode_gk');
      $record['petugas_peminta'] = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
	  $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;
	  
	  //$record['is_farmasi'] = $this->get_var('is_farmasi');
	  // add by akim
	   if (($this->get_var('ord_type')=='pr_o') or ($this->get_var('ord_type')=='pr_no'))
		{
	  		$record['is_farmasi'] = 't';
			$record['is_purchase'] = 't';
			$isf='f';

		}
		else
		{
	  		$record['is_farmasi'] = 't';
			$record['is_purchase'] = 'f';
			$isf='t';
		}
		
		 if (($this->get_var('ord_type')=='amprah_o') or ($this->get_var('ord_type')=='pr_o'))
			{$is_obatalkes='t';}
		else
			{$is_obatalkes='f';}
	  //==================
      //inserting
	 // print_r($record); die();
      $sql = "SELECT * FROM spb_gudang_kecil WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = "SELECT * FROM spb_gudang_kecil_d WHERE 1=2";
      $rss = $base->dbquery($sql);
      //TODO: check RACE Condition
      //$record['kode_spbgk'] = ($isf=='t')?$base->dbGetOne("select get_next_spbgk()"):$base->dbGetOne("select get_next_sprgk()");
	  
	  $record['kode_spbgk'] = ($record['is_purchase']=='f')?$base->dbGetOne("select get_next_spbgk()"):$base->dbGetOne("select get_next_po_ruang()");
	  //$record['kode_spbgk'] = $base->dbGetOne("select get_next_sprgk()");
	  $record['kode_po']= $base->dbGetOne("select nextval('spb_gudang_kecil_d_kode_po_d_seq') as kode");
	  $record['is_obat']=$is_obatalkes;
	  
	  $sql = $base->db->getInsertSQL($rs,$record);
      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      $ok = $base->dbquery($sql);
      $zz=1;
      foreach($_SESSION['input_brg'] as $k=>$v)
      {
        if (!$ok) break;
        $v['modify_id']  	= $_SESSION['userdata']->pid;
        $v['create_id']  	= $_SESSION['userdata']->pid;
        $v['kode_spbgk'] 	= $record['kode_spbgk'];
		$v['kode_gk_ruangan'] = $this->get_var('kode_gk');
		$v['kode_spbgk_d']	= $this->_get_next_po_ruang_detail($record['kode_spbgk'],$zz);
		$v['kode_supp'] 	= trim($v['kode_supp']);
		$v['status_item'] 	= ($v['status_item']=="urgent")? 1:2;
		$v['kode_po']		= $record['kode_po'];
		$v['keterangan_detail_pr'] = $v['note'];
		$v['note'] = '';
        $sql = $base->db->getInsertSQL($rss,$v);		
        $ok  = $base->dbquery($sql);
		$zz++;		
      }

      if ($ok)
      {
        $base->db->commitTrans();
        $tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses.'));
        $_SESSION['input_brg'] = '';
        unset($_SESSION['input_brg']);
      }
      else
      {
        $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
        $base->db->rollbackTrans();
        return $this->sub_pesan($base);
      }
    }
    else
    {
      $this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
      return $this->sub_pesan($base);
    }
    $this->tpl = $tpl;
  }/*}}}*/
	
	/*
	function _get_kode_spbgk_d($base,$kode_pr,$kode_pr_str)	
	{
	 
	  $sql = "select max(substr(a.kode_spbgk_d,12))  as mycode from spb_gudang_kecil_d a where kode_spbgk ='{$kode_po}'";
       $rs=$base->dbquery($sql);
	    $jml = (is_null(rec1!mycode))? 1: $rs->fields['mycode']+ 1;
    	if (strlen ($jml)==1){$Get_kodespbGk_d = $kode_pr_str.'-000'.$jml;}
    	elseif (strlen ($jml)==1){$Get_kodespbGk_d = $kode_pr_str.'-00'.$jml;}
		elseif (strlen ($jml)==1){$Get_kodespbGk_d = $kode_pr_str.'-0'.$jml;}
		else (strlen ($jml)==1){$Get_kodespbGk_d = $kode_pr_str.'-'.$jml;}
	}
*/

function _get_next_po_ruang_detail($kode_po,$i)
{
	if ($i <=10){$nomor=$kode_po.'-000'.$i;}
	elseif ($i <=100){$nomor=$kode_po.'-00'.$i;}
	elseif ($i <=1000){$nomor=$kode_po.'-0'.$i;}
	else {$nomor=$kode_po.'-'.$i;}
	return $nomor;
}
  function sub_terima($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('pharmacy_depot_terima.html');
    $tpl->defineDynamicBlock('row');

    $sql = "SELECT nama_ruang,kode_ruang FROM v_ruang where is_show='t' order by lower(nama_ruang),kode_ruang";
    $rs  = $base->dbquery($sql);
    $kode_gk = $this->get_var('kode_gk',-1);
    $kode_gk = " a.kode_ruang='$kode_gk'";
    /*
    if ($kode_ruang != '')
    {
      $kode_ruang = " AND kode_ruang='$kode_ruang'";
    }
    */
	
	/*
    $sql = "SELECT 
        myconcats(a.kode_skbgb,('/ '||b.kode_spbgk))||' '||to_char(a.tgl_skb,'DD Mon YYYY'),
      a.kode_skbgb 
        FROM skb_gudang_besar a,spb_gudang_kecil b 
        WHERE a.kode_spbgk=b.kode_spbgk AND a.status=1 $kode_gk
        ORDER BY a.tgl_skb";
	*/
	
	$sql = "
			SELECT
        myconcats(a.kode_skbgk,('/ '||b.kode_spbgk))||'
        '||to_char(a.tgl_skb,'DD Mon YYYY'),
      a.kode_skbgk
        FROM skb_gudang_kecil a LEFT JOIN spb_gudang_kecil b
        ON a.kode_spbgk=b.kode_spbgk 
		Where $kode_gk and a.status=1
        ORDER BY a.tgl_skb
			";
	//	echo($sql);	
    $rss = $base->dbquery($sql);
    $tpl->assign(array(
      'LIST' => $base->getLang('Terima Barang Di Ruangan'),
      'TGL'  => $base->getLang('Tanggal'),
      'RUANG'  => $base->getLang('Ruangan Pemesan'),
	 
      'SID'  => MYSID,
      'KET'  => $base->getLang('Nomor SKB/SPB'),
      'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="frm_main.submit();"'),
      'VPESAN' => $rss->getMenu2('kode_skbgb',$this->get_var('kode_skbgb'),true,false,0,'class="textbox" onChange="frm_main.go.value=1;frm_main.submit();"'),
      'ERR'   => $errmsg,
	  'IS_FARMASI'	=>	'Asal Tujuan',
	  'IT'			=>	($this->get_var('is_farmasi','t')=='t')?'selected':'',
	  'IF'			=>	($this->get_var('is_farmasi','t')=='f')?'selected':'',
      'NUMVAL' => $numitem,
	  
	  
    ));
    $this->fill_date_options($base,$tpl);
	
	
    if (($this->get_var('go') == 1) && ($this->get_var('kode_skbgb') != ''))
    {
      $this->fill_detail_terima($base,$tpl);
		
    }
    else
    {
      $tpl->assign('DETAIL','');
    }
	/*
	if(($this->get_var('kode_gk', $_SESSION['userdata']->ruang) == 16) || ($this->get_var('kode_gk', $_SESSION['userdata']->ruang) == 19) || ($this->get_var('kode_gk', $_SESSION['userdata']->ruang) == 36))
	{
		$tpl->assign('NISF','');
		$tpl->assign('VPSN','');
	}
	else
	{
		$tpl->assign('NISF','none');
	}
	
	$is_farmasi = $this->get_var('is_farmasi','t');		
	if ($this->get_var('go') == 1)
    {		
		if($is_farmasi == 't') 
		{			
	*/	
		$tpl->assign('VPSN','');				
			if($this->get_var('kode_skbgb') != '') 
				$this->fill_detail_terima($base,$tpl);
			else
				$tpl->assign('DETAIL','');
	/*			
		} else {	
			$tpl->assign('VPSN','none');						
			$rk = $base->dbQuery("select '',''");	
			$tpl->assign(array(						
					'VPESAN'	=>	$rk->getMenu2('kode_skbgb',$this->get_var('kode_skbgb'),true,false,0,'class="textbox" onChange="frm_main.go.value=1;frm_main.submit();"'),
				));
			$this->fill_detail_terima_pengadaan($base,$tpl);			
		}				
		
    	}
    else
    {		
      $tpl->assign('DETAIL','');
    }
			*/	
    $this->tpl = $tpl;
  }/*}}}*/

 function sub_list_terima_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('pharmacy_depot_list_terima_detail.html');
    $tpl->defineDynamicBlock('row');
	$dd = new dateparse;
	
	$rs  = $base->dbquery($sql);
    $kode_gk = $this->get_var('kode_gk',-1);
	$kode_stbgk = $this->get_var('kode_stbgk');
//    $kode_gk = " a.kode_ruang='$kode_gk'";
    $sql = "SELECT a.*,b.*,c.nama_brg,c.kode_brg_asli 
        FROM stb_gudang_kecil a ,stb_gudang_kecil_d b,mst_barang c
        where a.kode_stbgk=b.kode_stbgk and b.kode_brg=c.kode_brg and a.kode_stbgk='{$kode_stbgk}'
		--Where $kode_gk and a.status=1
        --ORDER BY a.tgl_skb
			";
	//echo($sql);	
    $rs = $base->dbquery($sql);
    $tpl->Assign(array(
      'NSKM'  => $rs->fields['kode_skbgb'],
      'TGLK'  => $dd->dbtstamp2string($rs->fields['tgl_stb']),
      'NP'    => $rs->fields['petugas_pengirim'],
      'NT'    => $rs->fields['petugas_peminta'],
      'NSPB'  => $rs->fields['kode_stbgk'],
      'SID'   => MYSID,
      'KODE_SKGBK' => $rs->fields['kode_stbgk'],
      'KODE_GK' => $rs->fields['kode_ruang'],
      'NPE'   => $_SESSION['userdata']->real_name,
	  'Data_Pengiriman_Barang'	=> $base->getLang('Data Pengiriman Barang'),
	  'Nama_Pemesan'			=> $base->getLang('Nama Pemesan'),
	  'Tanggal_Kirim'			=> $base->getLang('Tanggal Kirim'),
	  'Nama_Pengirim'			=> $base->getLang('Nama Pengirim'),
	  'Nama_Penerima'			=> $base->getLang('Nama Penerima'),
	  'Keterangan'				=> $base->getLang('Keterangan'),
	  'Simpan'				=> $base->getLang('Simpan'),
	  'Satuan'				=> $base->getLang('Satuan'),
	  'Jumlah_Pesan'	=> $base->getLang('Jumlah Pesan'),
	  'Jumlah_Kirim'	=> $base->getLang('Jumlah Kirim'),
	  'Jumlah_Terima'	=> $base->getLang('Jumlah Terima'),
	  'Kode/Nama_Item'	=> $base->getLang('Kode/Nama Item'),
    ));
    
    $i = 0;
    while (!$rs->EOF)
    {
      $i++;
      $tpl->AssignDynamic('row', array(
        'VNO'     => $i,
        'VK'      => $rs->fields['kode_brg'],
		'VKS'      => $rs->fields['kode_brg_asli'],
        'VN'      => $rs->fields['nama_brg'],
        'VSAT'    => $rs->fields['kode_satuan'],
        'VJPESAN' => $rs->fields['banyak'],
        'VJKIRIM' => $rs->fields['banyak'],
        'VNUM'    => $rs->fields['kode_brg'] .'-'.$rs->fields['regpid'],
        'NUM'     => $i,
        'VSAT'    => $rs->fields['kode_satuan'],
        'VEXP'    => $rs->fields['tgl_exp'],
        'VDOK'    => $rs->fields['doctor_id']
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->Assign('MAXNUM',$i);
   // $this->fill_date_options($base,$tpl);
	
	/*
    if (($this->get_var('go') == 1) && ($this->get_var('kode_skbgb') != ''))
    {
      //$this->fill_detail_terima($base,$tpl);
		
    }
    else
    {
      $tpl->assign('DETAIL','');
    }
	
		$tpl->assign('VPSN','');				
			if($this->get_var('kode_skbgb') != '') 
				$this->fill_detail_terima($base,$tpl);
			else
				$tpl->assign('DETAIL','');
	*/
    $this->tpl = $tpl;
  }/*}}}*/



  function sub_act_terima($base)/*{{{*/
  {
  	//$base->db->debug = true;
    	$ids    = $this->get_var('id');
    	$banyak = $this->get_var('banyak');
		$banyak_kirim = $this->get_var('banyak_kirim');
    	$satuan = $this->get_var('satuan');
    	$exp_date = $this->get_var('exp_date');
    	$kode_skbgk = $this->get_var('kode_skbgb');
    	$kode_gk = $this->get_var('kode_gk');
    	if (!is_array($ids) || !is_array($banyak))
    		{
      			$this->tpl = $base->getMessagePage($base->getLang('Error: Tidak Ada List Barang.'));
      			return;
    		}

    	$sqli = array();
    	$kode_stbgk = $base->dbGetOne("SELECT get_next_stbgk()");
		//echo($kode_stbgk);//die();
    	$sqli[] = "INSERT INTO stb_gudang_kecil (kode_stbgk,kode_skbgb,penerima,keterangan,kode_gk,kode_terima) VALUES ('$kode_stbgk','$kode_skbgk','{$_SESSION['userdata']->real_name}','".$this->get_var('keterangan')."','$kode_gk', nextval('stb_gudang_kecil_kode_terima_seq'))";

		//print_r($ids);//die();

    foreach ($ids as $k=>$v)
    {
      if (@floatval($banyak[$k]) > 0) // start banyak
      {
        $kode = explode('-',$v);
        $recs = array();
        $banyik = @floatval($banyak[$k]);
		$kode_satuan = $satuan[$k];
		$expire_date = $exp_date[$k];

        //cari harga ratarata
        $sql = "SELECT hargaratarata FROM mst_barang WHERE kode_brg='{$kode[0]}'";
        $hargaratarata = floatval($base->dbGetOne($sql));
        $sqli[] = "INSERT INTO stb_gudang_kecil_d (harga_beli,kode_stbgk,kode_b
rg,banyak,kode_satuan,exp_date) VALUES  ($hargaratarata,'$kode_stbgk','{$kode[0]
}','$banyik','$kode_satuan','$expire_date')";
    
        //$sqli[] = "INSERT INTO stb_gudang_kecil_d (kode_stbgk,kode_brg,banyak,kode_satuan,exp_date) VALUES 	('$kode_stbgk','{$kode[0]}','$banyik','$kode_satuan','$expire_date')";
        $jum_brg = $banyik;
        //cari satuan
        $sqlc = "SELECT get_convert_satuan($jum_brg,'{$kode[0]}','{$kode_satuan}',(SELECT kode_satuan FROM mst_barang WHERE kode_brg='{$kode[0]}'))";
        $jum_brg = @floatval($base->dbGetOne($sqlc));
        if ($jum_brg == -1)
			{$tpl = $base->getMessagePage($base->getLang('Error: Satuan konversi barang tidak diketahui'));}
        //cari detail dari barang dan exp date nya
        $sqld = "SELECT * FROM stok_gk_temp WHERE kode_skbgk='$kode_skbgk' AND kode_brg='{$kode[0]}' AND jumlah > 0";
        $rsd  = $base->dbquery($sqld);
        if (!$rsd->EOF)
        	{	
				$cnt = $rsd->RecordCount();
				// start akim
				/* =====================block dulu karena tidak sama dengan pengeluaran di info stock =====================
				if (@floatval($banyak_kirim[$k]) > @floatval($banyak[$k]))
					{$sqli[] = "Update Stok_gudang_kecil set jumlah=jumlah+".(@floatval($banyak_kirim[$k])-@floatval($banyak[$k]))." where id_stok={$rsd->fields['id_stok']}";}
				elseif (@floatval($banyak_kirim[$k]) < @floatval($banyak[$k]))
					{$sqli[] = "Update Stok_gudang_kecil set jumlah=jumlah-".(@floatval($banyak[$k])-@floatval($banyak_kirim[$k]))." where id_stok={$rsd->fields['id_stok']}";}
				*/
			    // end akim

				//===start HACK
				$old_jml = 0;
				$jmls = array();
				$j    = 0;
          		while (!$rsd->EOF)
					{
						if (@floatval($rsd->fields['jumlah']) <= 0)
							{
					  			$rsd->moveNext();
							  	continue;
							}
						$jmls[$j] = $rsd->fields['jumlah'];
            			$rsd->moveNext();
						if (!$rsd->EOF)
							$jmls[$j] = $jmls[$j] - $rsd->fields['jumlah'];
						$j++;
					}
					$rsd->moveFirst();
					//===end HACK
					$j = 0;
				 $sisa_brg=$banyak[$k];	
				 $jml_brg=0;
          		 while (!$rsd->EOF)
          			{
            			if (@floatval($rsd->fields['jumlah']) <= 0)
            				{
              					$rsd->moveNext();
				            	continue;
            				}
						//==start hack
						// start akim
						// ngecek untuk jumlah barang yang terimanya gak sama degn jumlah kirim
						if (@floatval($banyak[$k])==0)
							{$newjml = 0;}
						else
							{
								$sisa_brg=$sisa_brg-$rsd->fields['jumlah']; 
								if ($sisa_brg < 0)
								{$newjml = $rsd->fields['jumlah']+$sisa_brg;}
								else
								{$newjml = $rsd->fields['jumlah'];}
							}
						// end akim
							 
						//$newjml = $jmls[$j];
						$j++;
						//==end hack
						$sqli[] = "INSERT INTO stok_gudang_kecil 									(kode_stokgk,kode_stbgk,kode_brg,kode_gk,exp_date,jumlah,jumlah_terima,tgl_stok,harga_beli,harga_jual,kode_supp) VALUES ((get_next_kode_stokgk()),'$kode_stbgk','{$kode[0]}','{$kode_gk}','{$rsd->fields['exp_date']}',{$newjml},{$newjml},'{$rsd->fields['tgl_stok']}','{$rsd->fields['harga_beli']}','{$rsd->fields['harga_jual']}','{$rsd->fields['kode_supp']}')";
		            	$sqli[] = "UPDATE stok_gk_temp SET is_ambil='t' WHERE kode_gktemp={$rsd->fields['kode_gktemp']}";//kode_skbgk='$kode_skbgb' AND kode_brg='{$kode[0]}'";
				    	$rsd->moveNext();
          			} //while !$rsd->eof
        	} //if !rsd->eof
      } // end if banyak
    } //end foreach
    
		$sqli[] = "UPDATE skb_gudang_kecil SET status='0' WHERE kode_skbgk='{$kode_skbgk}'";
		//echo "TEST<br>";
		//print_r($sqli);exit;

    	$this->kcfg['soft_error'] = true;
    	$base->db->beginTrans();
    	$ok = true;
    	foreach ($sqli as $k=>$v)
    		{
      			if (!$ok) break;
      			$sql = $v;
      			$ok = $base->dbquery($sql);
    		}

    	if (!$ok)
    		{
     		 	$errmsg = $base->db->errorMsg();
      			$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      			$base->db->rollbackTrans();
    		}
    	else
    		{
      			$tpl = $base->getMessagePage($base->getLang('Proses Penerimaan Selesai.'));
      			$base->db->commitTrans();
    		}
   		$this->kcfg['soft_error'] = false;
    	$this->tpl = $tpl;
  }/*}}}*/

  /** list pesanan barang ruangan */
  function sub_list($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('pharmacy_depot_list.html');
    $tpl->defineDynamicBlock(array('row'));


    $tpl->assign('ONCLICK','onClick="location.replace(\'?mod=pharmacy_depot&cmd=pesan&mode=amprah&'.MYSID.'\')"');
	
	
    $old_sql = "SELECT 
        a.*,b.nama_ruang,
      (SELECT c.status FROM skb_gudang_besar c WHERE c.kode_spbgk=a.kode_spbgk) AS status_kirim 
        FROM spb_gudang_kecil a,v_ruang b 
        WHERE a.kode_gk=b.kode_ruang AND ((a.status<>'' AND a.status<>'0') OR (a.status='0' AND  (SELECT c.status as stateus FROM skb_gudang_besar c WHERE c.kode_spbgk=a.kode_spbgk)='1'))
        ORDER BY a.tgl_spbgk";
        
    $sql = "SELECT 
                a.*,
                b.nama_ruang,
                d.status AS status_kirim
		 	FROM spb_gudang_kecil a 
            JOIN v_ruang b ON (a.kode_gk=b.kode_ruang) 
			LEFT JOIN skb_gudang_besar d ON (d.kode_spbgk=a.kode_spbgk)
			WHERE 
                ((a.status<>'' AND a.status<>'0') 
                OR (a.status='0' AND  d.status='1'))";
	
	
	//die();		
	/*if($this->get_var('amprah')=='amprah' && $this->get_var('is_pr')=='pr')
		{ $vcamp='checked="checked"';$vcpr='checked="checked"';}
	else if($this->get_var('amprah')=='amprah' && $this->get_var('is_pr')=='')
		{$sql.=" and a.is_farmasi='t' and is_purchase='f'";
		$vcamp='checked="checked"';$vcpr='';}
	else if($this->get_var('amprah')=='' && $this->get_var('is_pr')=='pr')
		{$sql.=" and a.is_farmasi='t' and is_purchase='t'";
		$vcamp='';$vcpr='checked="checked"';}
	else
		{$sql.=" and a.is_farmasi='t' and is_purchase='f'";
		$vcamp='checked="checked"';$vcpr='';}	
    */
	$sql.=" ORDER BY a.tgl_spbgk";
	
	$tpl->assign(array('VCAMP' =>$vcamp,'VCPR' =>$vcpr));
		
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
    
    
    $status = array(0=>$base->getLang('Dikirim'),1=>$base->getLang('Dipesan'),2=>$base->getLang('Diterima'));
    $d = new dateparse;
    while (!$rs->EOF)
    {
      $mystatus = $rs->fields['status'];
      if (($rs->fields['status_kirim'] == '0') && ($rs->fields['status_kirim'] != '') && ($rs->fields['status'] == '0'))
      {
        $mystatus = 2;
      }
      
      $tpl->assignDynamic('row', array(
        'VTGL'     => $d->dbtstamp2string($rs->fields['tgl_spbgk']),
        'VSPB'     => $rs->fields['kode_spbgk'],
        'VRUANG'   => $rs->fields['nama_ruang'].' '.$rs->fields['nama'],
        'VPETUGAS' => $rs->fields['petugas_peminta'],
        'VSTATUS'  => $status[$mystatus],
        //'SID'  => MYSID,
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	{
	$tpl->assign(array(
		'List_Pemesanan_Barang'=>$base->getLang('List Pemesanan Barang'),
		'Tanggal'=>$base->getLang('Tanggal'),
		'No.SPB'=>$base->getLang('No.SPB'),
		'Nama_Ruangan'=>$base->getLang('Nama Ruangan'),
		'Nama_Pemesan'=>$base->getLang('Nama pemesan'),
		//'SID'  => MYSID,
		));
	}
	//echo('akim');
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_popup_select_item($base)/*{{{*/
  {
  	#$base->db->debug = true;
    $tpl = $base->_get_tpl('select_mst_barang.html');
    $tpl->defineDynamicBlock(array('row'));
	$keyw = strtoupper($this->get_var('keyw',''));
	$keyw_sta = $this->get_var('keyw_sta','');
	$tpl->assign('VKEYSTA',$keyw_sta);
	//echo("akim: ".$keyw_sta);		
		//$base->db->debug = true;
		if ($this->get_var('ruang') !='')
		{
			$kd_ruang=$this->get_var('ruang');
			
			$sql = "SELECT 	a.kode_brg,a.jumlah,get_satuan(a.kode_brg) AS allsatuan,b.nama_brg 
					FROM 	stok_ruangan a,mst_barang b 
					WHERE 	b.is_aktif=true and a.kode_brg=b.kode_brg and a.kode_ruang='$kd_ruang' and date(now())<= a.exp_date and (a.kode_brg LIKE '%%{$keyw}%%' OR UPPER(b.nama_brg) LIKE '%%{$keyw}%%') 
					group by a.kode_brg,a.jumlah,allsatuan,b.nama_brg  
					";
		}
		elseif($this->get_var('kecil')==1){
			//$keyw = strtoupper($this->get_var('keyw',''));
			$sql = "SELECT * FROM (SELECT 	stok_gudang_kecil.kode_brg,
							mst_barang.kode_satuan,
							mst_barang.nama_brg,
							get_satuan(mst_barang.kode_brg) AS allsatuan 
					FROM stok_gudang_kecil INNER JOIN mst_barang ON mst_barang.kode_brg = stok_gudang_kecil.kode_brg
					WHERE mst_barang.is_aktif=true and stok_gudang_kecil.kode_gk=19 and stok_gudang_kecil.isold='f' AND stok_gudang_kecil.kode_brg LIKE '%%{$keyw}%%' 
					ORDER BY stok_gudang_kecil.kode_brg
					LIMIT 	50) x ";
		}
		elseif($this->get_var('kecil')==2){
			//$base->db->debug = true;
			//$keyw = strtoupper($this->get_var('keyw',''));
			$sql = "SELECT distinct * FROM (SELECT 	stok_gudang_kecil.kode_brg,
							mst_barang.kode_satuan,
							mst_barang.kode_brg_asli,
							mst_barang.nama_brg,
							get_satuan(mst_barang.kode_brg) AS allsatuan 
					FROM stok_gudang_kecil INNER JOIN mst_barang ON mst_barang.kode_brg = stok_gudang_kecil.kode_brg
					WHERE mst_barang.is_aktif=true and stok_gudang_kecil.kode_gk=16 and stok_gudang_kecil.isold='f' AND stok_gudang_kecil.kode_brg LIKE '%%{$keyw}%%' 
					ORDER BY stok_gudang_kecil.kode_brg
					LIMIT 	50) x ";
		}
		else{
			//$keyw = strtoupper($this->get_var('keyw',''));
			/*$sql = "SELECT * FROM (SELECT 	kode_brg,nama_brg,kode_satuan,get_satuan(kode_brg) AS allsatuan,kode_brg_asli 
					FROM 	mst_barang 
					WHERE 	kode_brg LIKE '%%{$keyw}%%' OR UPPER(nama_brg) LIKE '%%{$keyw}%%' 
					ORDER BY nama_brg 
					LIMIT 	300) x "*/
			$sql = "SELECT 	a.kode_brg,a.nama_brg,a.kode_satuan,get_satuan(a.kode_brg) AS allsatuan,a.kode_brg_asli
					FROM 	mst_barang a,mst_golongan b
					WHERE 	a.is_aktif=true and a.kode_golbrg=b.kode_golongan and (a.kode_brg_asli LIKE '%%{$keyw}%%' OR UPPER(a.nama_brg) LIKE '%%{$keyw}%%') ";		
			
			if ($keyw_sta=='pr_o' or $keyw_sta=='amprah_o')		
				{//$sql.= " and (kode_brg LIKE 'OBT%%' OR kode_brg LIKE 'AKS%%')";
				$sql.= " and b.is_log is not true ";
				}
			else
				//{$sql.= " and (kode_brg LIKE 'BRG%%' OR kode_brg LIKE 'AKS%%')";}
				{//$sql.= " and (kode_brg LIKE 'BRG%%')";
				$sql.= " and b.is_log ='t' ";}
			$sql.=" ORDER BY nama_brg ";
		}
		#die('test');
		//echo("test:".$keyw_sta.'<br>');
		//echo($sql);
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
			//---
			$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
			$rs_sat = $base->dbquery($sql_sat);
			$sats = '';
			while (!$rs_sat->EOF)
			{
				$sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
				$rs_sat->moveNext();
			}
			//---
			$nm_brg = $rs->fields['nama_brg'];
      $allsat = $rs->fields['allsatuan'];
      $psat = ",'".str_replace(" ","','",trim($allsat))."'";
      if ($psat == ",''")
      {
        $psat = ",'{$rs->fields['kode_satuan']}'";
        $allsat = $rs->fields['kode_satuan'];
      }
      
      if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
      {
        $kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg_asli']}'";
        $script="<script language=\"JavaScript\">";
        $script.="window.opener.list_cbsatuan(".$kode.");";
        $script.="window.close();";
        $script.="</script>";
        die($script);
      }

      $tpl->AssignDynamic('row', array(
        'VKODE' => $rs->fields['kode_brg'],
		'VKODEASLI'=> $rs->fields['kode_brg_asli'],
        'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg_asli']}'",
        //'VKODES'=> "'{$rs->fields['kode_brg']}' {$psat},'".htmlentities($nm_brg)."'",
        'VITEM' =>$nm_brg ,
        'VSAT'  => $allsat
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

  /** list stok barang di ruangan */
  function sub_list_stok($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('pharmacy_depot_stok_item.html');
    $tpl->defineDynamicBlock(array('row'));
    $kode_gk = $this->get_var('kode_gk', $_SESSION['userdata']->ruang);
    $kel_brg = $this->get_var('kel_brg');
    $status = $this->get_var('status');
    $sql = "SELECT '',-1 
			      UNION 
						(SELECT 'All',0) 
						UNION 
						(SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang FROM mst_otoritas_d b WHERE (b.kode_otoritas = 2))";
    $rs  = $base->dbquery($sql);
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg";
    $rst = $base->dbquery($sql);
    

    $tpl->assign(array(
          'LIST'  => $base->getLang('Stok Barang Di Ruangan'),
          'TIPE_ITEM'  => $base->getLang('Tipe Item'),
          'GUDANG'  => $base->getLang('Ruangan'),
          'SEMUA_GDG'  => $base->getLang('Semua'),
          'LIHAT'  => $base->getLang('Lihat'),
          'KODE'  => $base->getLang('Kode'),
          'NM_ITEM'  => $base->getLang('Nama Item'),
          'TERSEDIA'  => $base->getLang('Tersedia'),
          'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
          'UNIT'  => $base->getLang('Satuan'),
          'EXP'  => $base->getLang('Expired'),
          'FUNGSI'  => $base->getLang('Fungsi'),
          'EXP_TIME'=> $base->getLang('Jenis'),
          'SGUDANG' => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox'"),
          'KEL_BRG' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
					'SID'=>MYSID
          ));

    $addsql = '';
    if ($kode_gk != '' && $kode_gk !='0')
    {
      $addsql = " AND kode_gk='$kode_gk' ";
    }
		elseif ($kode_gk == '')
		{
			$addsql = " AND 1=2";
		}
    if ($kel_brg != '')
    {
      $addsql .= " AND a.kel_brg='{$kel_brg}'";
    }

    $sql = "SELECT
              a.kode_brg_asli,a.kode_brg,a.kode_satuan,a.nama_brg,
              SUM(banyak) AS banyak,
              SUM(banyak_exp) AS banyak_exp
            FROM v_stok_gudang_kecil a
            WHERE 1=1 $addsql
            GROUP BY a.kode_brg_asli,a.kode_brg,a.kode_satuan,a.nama_brg
						ORDER BY a.nama_brg
						";
//die($sql);
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$rss->close();

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
    $l= "";
    $links = $p->getlinks("all","on");
    if($count_row > ($base->kcfg['maxnum']*2))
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

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
		
    while (!$rs->EOF)
    {
			$del_ref="<a href=\"\" onclick=\"NewWindow('?mod=pharmacy_depot_detail_stok&cmd=detail_stok&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&".MYSID."','detail_stok','600','600','yes');return false\">[Detail]</a>" ;
			//$del = ($rs->fields['banyak'] =='0')?"":$del_ref;
			$del = $del_ref;
      $tpl->assignDynamic('row', array(
        'CODE'        => $rs->fields['kode_brg'],
		'CODES'        => $rs->fields['kode_brg_asli'],
        'NAME'        => $rs->fields['nama_brg'],
        'ONHAND'      => $rs->fields['banyak'],
        'ONORDER'     => $rs->fields['pesanan'],
        'UNIT'        => $rs->fields['kode_satuan'],
        'EXP_UNIT'    => $rs->fields['banyak_exp'],
		'DEL_BUTT'	  => $del,
        'ADJUST'      => ''
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/
  
  /** tindakan pengurangan stok di laboratorium */
  function sub_ambil_stok_lab($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ambil_stok_lab.html');
    $tpl->defineDynamicBlock(array('row'));
   
    $tpl->assign(array(
          'LIST'  => $base->getLang('Stok Barang Di Ruangan'),
          'KODE'  => $base->getLang('Kode'),
          'NM_ITEM'  => $base->getLang('Nama Item'),
          'TERSEDIA'  => $base->getLang('Tersedia'),
          'UNIT'  => $base->getLang('Satuan'),
          'EXP'  => $base->getLang('Expired'),
          'FUNGSI'  => $base->getLang('Jumlah'),
		  'SID'=>MYSID
          ));

    $sql = "SELECT
              a.kode_brg,a.kode_satuan,a.nama_brg,
              SUM(banyak) AS banyak,
              SUM(banyak_exp) AS banyak_exp
            FROM v_stok_gudang_kecil a
            WHERE kode_gk=19
            GROUP BY a.kode_brg,a.kode_satuan,a.nama_brg
						ORDER BY a.nama_brg
						";
//die($sql);
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$rss->close();

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
    $l= "";
    $links = $p->getlinks("all","on");
    if($count_row > ($base->kcfg['maxnum']*2))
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

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
		
    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'CODE'        => $rs->fields['kode_brg'],
        'NAME'        => $rs->fields['nama_brg'],
        'ONHAND'      => $rs->fields['banyak'],
        'ONORDER'     => $rs->fields['pesanan'],
        'UNIT'        => $rs->fields['kode_satuan'],
        'EXP_UNIT'    => $rs->fields['banyak_exp'],				
        'ADJUST'      => ''
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

	//===============edit detail stock========
	function sub_detail_stok_edit($base)/*{{{*/
	{
	$tpl = $base->_get_tpl('pharmacy_depot_detail_stock_edit.html');
	$jml=@intval($this->get_var('jml'));
	$ket=$this->get_var('ket');
	$strid=$this->get_var('strid');
	$kode_stokgk=$this->get_var('id_stok');
	//echo('kode_id='.$kode_stokgk.'<br>');
	$tpl->assign(array(
								'TITLE'=>$base->getLang('Edit Stok'),
								'KET'=>$base->getLang('Keterangan'),
								'KDBRG'=>$base->getLang('Kode Item'),
								'EXPI'=>$base->getLang('Expired'),
								'RGN'=>$base->getLang('Ruangan'),
								'NMBRG'=>$base->getLang('Nama Barang'),
								'JMLA'=>$base->getLang('Jumlah asal'),
								'STOCK'=>$base->getLang('Jumlah Sekarang'),
								'tutup'=>$base->getLang('tutup')
									));
	
		$sql="select a.*,b.otoritas_d,c.nama_brg from stok_gudang_kecil a,mst_otoritas_d b,mst_barang c where a.kode_gk=b.kode_otoritas_d AND a.kode_brg=c.kode_brg AND a.id_stok='$kode_stokgk' AND b.kode_otoritas='2' AND b.is_apotek='0' and isold='f'";///
		//echo $sql;
		$rs= $base->dbquery($sql);
			
		if(($this->P['dologin'] != '')&&($jml >= 0))//proses
		{
				
			$seli=$rs->fields['jumlah']-$jml;

			if($seli < '0' && 1==2){			
				$this->errormsg = $base->getLang('Form ini hanya untuk Adjustment !!!!!');
			}else{

				$this->errormsg = $base->getLang('');
			//insert
				$kode_adjgk=$base->dbGetOne("select nextval('adjusment_gk_kode_adjgk_seq')");
				$sqli = "SELECT * FROM adjusment_gk WHERE 1=2";
				$rs1 = $base->dbquery($sqli);
				
				$record = array();
				$record['kode_adjgk']  = $kode_adjgk;
				$record['kode_brg']    = $rs->fields['kode_brg'];
				$record['tgl_adj']	   = date("Y-m-d H:i:s");
				$record['tgl_stok']	   = $rs->fields['tgl_stok'];
				$record['exp_date']    = $rs->fields['exp_date'];
				$record['jumlah_stok'] = $rs->fields['jumlah'];
				$record['adjusment']   = $jml;
				$record['selisih']     = $seli;
				$record['keterangan']  = $ket;
				$record['kode_gk']		 = $rs->fields['kode_gk'];
				$record['create_id']   = $_SESSION['userdata']->pid;
				//print_r($record);//die();
				$sql1 = $base->db->getInsertSQL($rs1,$record);

			//update			
				$sqlu ="SELECT * FROM stok_gudang_kecil WHERE id_stok='$kode_stokgk'";
				$rs2 = $base->dbquery($sqlu);
				$record2['jumlah']	= $jml;
				$sql2= $base->db->getUpdateSQL($rs2,$record2);
				
			//del
				$del=$base->dbGetOne("SELECT jumlah FROM stok_gudang_kecil WHERE id_stok='$kode_stokgk'");
				
					if($del=='0') 
					{
						$sqld="DELETE FROM stok_gudang_kecil WHERE id_stok='$kode_stokgk'";
						$rs5= $base->dbquery($sqld);
					}
			
				$base->kcfg['soft_error'] = true;
				$base->db->beginTrans();

				$ok = $base->dbquery($sql1);
					if ($ok)
					{
					  $ok = $base->dbquery($sql2);
					}

					if ($ok)
					{
					  $base->db->commitTrans();
					}
					else
					{
					  $base->db->rollbackTrans();
					}

				$base->kcfg['soft_error'] = false;

					if ($ok)
					{	
						die("<script language=JavaScript>window.opener.location.reload();window.close();</script>");
					}
			}
		}//end proses
		
		$tpl->assign(array(
								'VKDBRG'		=>$rs->fields['kode_brg'],
								'VNMBRG'		=>$rs->fields['nama_brg'],
								'VRGN'			=>$rs->fields['otoritas_d'],
								'VEXPI'			=>$rs->fields['exp_date'],
								'VKODE_STOKGK'	=>$kode_stokgk,
								'ERRMSG'		=> $this->errormsg,
								'VJMLA'			=>$rs->fields['jumlah'],
								'SID'				=>MYSID
									));
	$this->tpl=$tpl;
	}/*}}}*/
//====end edit detail stock ==============

	function sub_detail_stok($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_depot_detail_stok.html');
		$tpl->defineDynamicBlock(array('row'));
		$kode_brg=($this->get_var('kode_brg') !='')? $this->get_var('kode_brg'):'-1';
		
		$kel_brg=($this->get_var('kel_brg')!='')?$this->get_var('kel_brg'):'';
		$kode_ruang=($this->get_var('kode_ruang')!='')?$this->get_var('kode_ruang'):'';
		$kode_gk = $this->get_var('kode_gk');

		$tpl->assign(array(
			'KEL_BRG'=>$kel_brg,
			'KODE_RUANG'=>$kode_ruang,
			'TUTUP'=>$base->GetLang('tutup'),
			'DETAIL_STOK_OBAT'=>$base->GetLang('detail stok obat'),
			'Kode_Item'=>$base->GetLang('kode item'),
			'Nama_Ruangan'=>$base->GetLang('nama ruangan'),
			'Jumlah'=>$base->GetLang('jumlah'),
			'Fungsi'=>$base->GetLang('fungsi'),
		));
	
		$addsql = "";
		if (@intval($kode_gk) > 0)
		{
			$addsql = " AND b.kode_otoritas_d='$kode_gk'";
		}
		//$sql = "select * from stok_ruangan where kode_brg='$kode_brg' order by exp_date";
		$sql = "select * from stok_gudang_kecil a,mst_otoritas_d b where a.kode_gk=b.kode_otoritas_d AND b.kode_otoritas='2' AND a.kode_brg='$kode_brg' and isold='f' AND jumlah >= 0 $addsql order by exp_date";
		//$sql = "select * from stok_gudang_kecil a,mst_otoritas_d b where a.kode_gk=b.kode_otoritas_d AND b.kode_otoritas='2' AND a.kode_brg='$kode_brg' AND b.is_apotek='0' order by exp_date";

		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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

		if ($rs->EOF)
    {
			$tpl->assign('KOSONG',"<tr align='center'><td colspan='5' bgcolor=\"#F5F5F5\">Tidak ada data barang atau barang dalam pesanan ..</td></tr>");
      $tpl->assign('row','');
    }else{
			$tpl->assign('KOSONG','');
		}
		$nm_brg=$base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='$kode_brg'");
		$tpl->assign('VNMBRG',$nm_brg);
		$d = new DateParse;
		while(!$rs->EOF)
		{	 
			$adj = "<A HREF=\"?mod=pharmacy_depot_detail_stok_edit&cmd=detail_stok_edit&id_stok={$rs->fields['id_stok']}&kode_gk={$rs->fields['kode_gk']}&".MYSID."\">[Adjustment]</A>";
			if ($rs->fields['is_apotek'] == '1')
			{
				$adj = '';
			}
			$tgl_exp = $d->dbtstamp2string($rs->fields['exp_date']);

				$bg=($rs->fields['exp_date'] < date("Y-m-d"))?"#FEEDF4":"#F5F5F5";
				$tpl->assignDynamic('row',array(
														'BG'=>$bg,
														'VKODE'=>$rs->fields['kode_brg'],
														'VITEM'=>$rs->fields['nama_brg'],
														'VEXP'=> $tgl_exp,
//														'VEXP'=>$rs->fields['exp_date'],
														'VSTRID'=>$rs->fields['strid'],
														'VJUMLAH'=>$rs->fields['jumlah'],
														'VRUANGAN'=>$rs->fields['otoritas_d'],
														'VKODE_STOKGK'=>$rs->fields['kode_stokgk'],
														'SID'=> MYSID,
														'ADJ'=>"$adj",
																	));
				$tpl->parseConcatDynamic('row');
        $rs->moveNext();
		}

		$this->tpl=$tpl;
	}/*}}}*/
//==========================================================================================================================
	function sub_return($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_depot_return.html');
    $tpl->defineDynamicBlock('row');
    $errmsg = $this->page_msg;
    $numitem = 0;
    
    if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
    {
      $_SESSION['return_brg'] = array();
      $tpl->assign('row','');
    }
    else
    {
      if ($this->get_var('inp') == 'remove')
      {
        $num = @intval($this->get_var('num'));
        if (is_array($_SESSION['return_brg']))
        {
          $_SESSION['return_brg'][$num] = '';
          unset($_SESSION['return_brg'][$num]);
        }
      }
      elseif ($this->get_var('pesan') == '')
      {
       //init new value to session
       $data = array();
       $data['kode_brg']    = $this->get_var('kode_brg');
			 $data['kode_stokgk']	=	$this->get_var('kode_stokgk');
			 $data['kode_supp']	=	$this->get_var('kode_supp');
			 $data['ket']					=	$this->get_var('ket');
       $data['banyak']      = @floatval($this->get_var('banyak',0));

			 //cex jml brg
			 //print("SELECT jumlah FROM stok_gudang_kecil WHERE kode_stokgk='{$data['kode_stokgk']}'");
			//---------------------- cek kode stok_gk
				   if ($data['kode_stokgk']==null){$data['kode_stokgk']=0;}
			//---------------------- 
			 $cex_brg= @floatval($base->dbGetOne("SELECT jumlah FROM stok_gudang_kecil WHERE kode_stokgk='{$data['kode_stokgk']}'"));
       
       if($data['banyak']>$cex_brg)$errmsg .= '\nError: Jumlah Barang Tidak Mencukupi.';
				
       $data['nama_brg']    = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
       if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
       if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive.';
       $data['kode_satuan'] = $this->get_var('kode_satuan');
       
       if ($errmsg == '') //valid
       {
         //check if same regpid and kode_brg is exists
         $found = false;
         foreach ($_SESSION['return_brg'] as $k=>$v)
         {
					 /*
           $sqlc ="select * from stok_gudang_kecil where kode_stokgk='".$data['kode_stokgk']."'";
					 $rsc = $base->dbquery($sqlc);
					 $sqlc1 ="select * from stok_gudang_kecil where kode_stokgk='".$v['kode_stokgk']."'";
					 $rsc1 = $base->dbquery($sqlc1);
					 if(($rsc->fields['exp_date']==$rsc1->fields['exp_date'])&&($rsc->fields['kode_brg']==$rsc1->fields['kode_brg'])&&($rsc->fields['tgl_stok']==$rsc1->fields['tgl_stok'])){

							$errmsg .= '\nError: Jangan Pilih Item ini dulu!!.';
							$found = true;
							break;
					 }
					 */
					 
					 if ($v['kode_stokgk'] == $data['kode_stokgk'])
           {
             $cex_lg=$data['banyak']+$v['banyak'];
						 if($cex_lg>$cex_brg){
							$errmsg .= '\nError: '.$base->getLang('Jumlah Barang Tidak Mencukupi.').'';
						 }else{
							$_SESSION['return_brg'][$k]['banyak'] += $data['banyak'];  
						 }
						 $found = true;
						 break;
           }
         }
         if (!$found)
         {
           //add to session
           $_SESSION['return_brg'][] = $data;
         }
       }
      }
       
      //loop through session data
      $j = 0;
      foreach ($_SESSION['return_brg'] as $k=>$v)
      {
        $j++;
        $numitem++;
        $VPAS = $VNORM = '';
        if ($v['pid'])
        {
          $VNORM = $this->get_medical_record_id($v['pid']);
          $VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'"><img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.$this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
        }
        $tpl->assignDynamic('row', array(
          'VNORM'   => $j,
          'VPAS'    => $VPAS,
          'VKODE'   => $v['kode_brg'],
          'VITEM'   => $v['nama_brg'],
          'VJUMLAH' => $v['banyak'],
          'VNUM'    => $k,
          'VSAT'    => $v['kode_satuan']
        ));
        $tpl->parseConcatDynamic('row');
      }
      if (count($_SESSION['return_brg']) == 0)
      {
        $tpl->assign('row','');
      }
    }

    $sql = "SELECT nama_ruang,kode_ruang FROM v_ruang";
	   $rs  = $base->dbquery($sql);
    //only on gb
/*    
    $sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas='1'";
    $rss = $base->dbquery($sql);
*/    
    $tpl->assign(array(
      'LIST' => $base->getLang('Return Barang'),
      'TGL'  => $base->getLang('Tanggal'),
//      'DOK'  => $base->getLang('Dokter'),
      'RUANG'  => $base->getLang('Ruangan'),
      'SID'  => MYSID,
      'NAMA_OBAT'  => $base->getLang('Nama Obat'),
      'KODE_OBAT'  => $base->getLang('Kode Obat'),
      'JUMLAH'  => $base->getLang('Jumlah'),
      'NAMA'  => $base->getLang('Nama Pasien'),
      'SAT'  => $base->getLang('Satuan'),
      'KET'  => $base->getLang('Keterangan'),
      'INSERT'  => $base->getLang('Insert To List'),
      'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),false,false,0,'class="textbox"'),
//      'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
      'VKET'  => $this->get_var('keterangan'),
      'NORM'  => $base->getLang('No RM'),
      'ERR'   => $errmsg,
      'NUMVAL' => $numitem,
      'GK'     => $base->getLang('Gudang Asal'),
	  'List_Barang_Return'=>$base->getlang('List Barang Return'),
	  'Kode_Item'=> $base->getLang('Kode Item'),
	  'Nama_Item'     => $base->getLang('Nama Item'),
	  'Jumlah'     => $base->getLang('Jumlah'),
	  'Satuan'     => $base->getLang('Satuan'),
	  'Keterangan'=>$base->getlang('Keterangan'),
	  'Pilihan_Item'=>$base->getlang('pilihan item')
    ));

    $this->fill_date_options($base,$tpl);
/*
    $sql = "SELECT nama,pid FROM list_dokter WHERE is_dead='f' AND is_discharged='f'";
    $rs  = $base->dbquery($sql);
    $tpl->assign('CBDOK',$rs->getMenu2('doctor_id','',true,false,0,'class="textbox"'));
    $sql = "SELECT LPAD((''||b.pid),6,'0')||' '||myconcats(b.name_real,b.name_marga),a.regpid FROM regpatient a,person b,department c where a.pid=b.pid AND a.is_discharged='f' AND a.current_dept_nr=c.did AND c.dept_code='RI'";
    $rs  = $base->dbquery($sql);
    $tpl->assign('CBPAS',$rs->getMenu2('regpid','',true,false,0,'class="textbox"'));

*/    
    $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
    $rs  = $base->dbquery($sql);
    $tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
    
//print_r ($_SESSION['return_brg']);die();
    $this->tpl = $tpl;;
	}/*}}}*/
//===============================================================================================================================
	function sub_popup_select_item_return($base)/*{{{*/
	{
		
		$tpl = $base->_get_tpl('select_return.html');
    $tpl->defineDynamicBlock(array('row'));
		$kode_gk=$this->get_var('kode_gk');
  	$d = new dateparse;
		$keyw = strtoupper($this->get_var('keyw',''));
//			$sql = "SELECT a.kode_brg,a.jumlah,b.kode_satuan,b.nama_brg,a.exp_date,a.kode_stokgk FROM stok_gudang_kecil a,mst_barang b WHERE a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk' and (a.kode_brg LIKE '%%{$keyw}%%' OR b.nama_brg LIKE '%%{$keyw}%%')";
			$sql  = "
SELECT 
  a.kode_brg,SUM(a.jumlah) as jumlah,b.kode_satuan,b.nama_brg,a.exp_date,a.tgl_stok,MIN(kode_stokgk) as kode_stokgk
FROM stok_gudang_kecil a,mst_barang b 
WHERE a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk' and isold='f' and (a.kode_brg LIKE '%%{$keyw}%%' OR b.nama_brg LIKE '%%{$keyw}%%') 
GROUP BY a.kode_stokgk,a.kode_brg,b.kode_satuan,b.nama_brg,a.exp_date,a.tgl_stok HAVING SUM(a.jumlah)>0";

		
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
    {
      $tpl->assign('row','<tr><td colspan="7" bgcolor="#E0E4E4" align="center"><B>'.$base->getLang('Item Tidak Tersedia').' !!!</B></td></tr>');
    }
    while (!$rs->EOF)
    {
			//---
			$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
			$rs_sat = $base->dbquery($sql_sat);
			$sats = '';
			while (!$rs_sat->EOF)
			{
				$sats .= ",'{$rs_sat->fields['kode_satuan']}','".htmlentities($rs_sat->fields['satuan'])."'";
				$rs_sat->moveNext();
			}
			//---
			$nm_brg = $rs->fields['nama_brg'];
      $allsat = $rs->fields['kode_satuan'];
      $psat = ",'".str_replace(" ","','",trim($allsat))."'";
      
			if ($psat == ",''")
      {
        $psat = ",'{$rs->fields['kode_satuan']}'";
        $allsat = $rs->fields['kode_satuan'];
      }

			$rsup=$base->dbquery("SELECT a.nama_supp,a.kode_supp FROM mst_supplier a,stok_gudang_kecil b WHERE a.kode_supp=b.kode_supp AND b.kode_brg='".$rs->fields['kode_brg']."'");
			$sup=$rsup->fields['nama_supp'];
      
      if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
      {
        $kode="'{$rs->fields['kode_brg']}','{$rsup->fields['kode_supp']}' {$sats},'".htmlentities($nm_brg)."','".$rs->fields['kode_stokgk']."'";
        $script="<script language=\"JavaScript\">";
        $script.="window.opener.list_cbsatuan(".$kode.");";
        $script.="window.close();";
        $script.="</script>";
        die($script);
      }

      $tpl->AssignDynamic('row', array(
        'VKODE'			=> $rs->fields['kode_brg'],
				'JML'				=> $rs->fields['jumlah'],
				'EX_DATE'   => $d->dbtstamp2string($rs->fields['exp_date']),
        'VKODES'		=> "'{$rs->fields['kode_brg']}','{$rsup->fields['kode_supp']}' {$sats},'".htmlentities($nm_brg)."','".$rs->fields['kode_stokgk']."'",
//        'VKODES'		=> "'{$rs->fields['kode_brg']}','{$rsup->fields['kode_supp']}' {$psat},'".htmlentities($nm_brg)."','".$rs->fields['kode_stokgk']."'",
        'VITEM'			=> $nm_brg,
				'BG'				=>($rs->fields['exp_date']>date("Y-m-d"))?$base->getLang('#F5F5F5'):$base->getLang('#ffccff'),
				'SUP'				=> $sup,
        'VSAT'			=> $allsat
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
		}
		{
	$tpl->assign(array(
		'Kode_Item'=>$base->getLang('kode item'),
		'Nama_Item'=>$base->getLang('nama item'),
		'Jumlah'=>$base->getLang('jumlah'),
		'Satuan'=>$base->getLang('satuan'),
		'Tutup'=>$base->getLang('tutup'),
		));
		}
			
    $this->tpl = $tpl;
	}/*}}}*/

	function sub_act_return($base)/*{{{*/
  {
    if (is_array($_SESSION['return_brg']))
    {
			//insert srb_gudang_kecil 
			$record['kode_srbgk']	= $base->dbGetOne("SELECT get_next_srbgk()");
		    $record['kode_gk']		= $this->get_var('kode_gk');
			$record['petugas_pengirim']	= $_SESSION['userdata']->real_name;
			$sql		= "SELECT * FROM srb_gudang_kecil WHERE 1=2";
			$rsi1		= $base->dbquery($sql);
			$sql		= $base->db->getInsertSQL($rsi1,$record);
			
			$base->kcfg['soft_error'] = true;
	      	$base->db->beginTrans();
		    $ok = $base->dbquery($sql);

      foreach($_SESSION['return_brg'] as $k=>$v)
      {
        if (!$ok) break;
				//insert srb_gudang_kecil_d
				$sql ="SELECT * FROM stok_gudang_kecil WHERE kode_stokgk='".$v['kode_stokgk']."'";
				$rsq  = $base->dbquery($sql);
				
				/*$er_hd=$base->dbGetOne("select count(banyak) from stok_gudang_kecil_d where kode_srbgk='".$record['kode_srbgk']."' AND exp_date='".$rsq->fields['exp_date']."' AND kode_brg='".$v['kode_brg']."' AND tgl_stok='".$rsq->fields['tgl_stok']."'");
				if($er_hd>'0'){
					$ok=false;$er='a';break;
				}*/
				
				$v['kode_srbgk']	= $record['kode_srbgk'];
				$v['tgl_stok']		= $rsq->fields['tgl_stok'];
				$v['exp_date']		= $rsq->fields['exp_date'];
				
				$sql		= "SELECT * FROM srb_gudang_kecil_d WHERE 1=2";
				$rsi2		= $base->dbquery($sql);
				$sql		= $base->db->getInsertSQL($rsi2,$v);
        $ok			 = $base->dbquery($sql);
				
				if (!$ok) break;
				/*//insert stok_return
					$v['kode_stokretur']=	$base->dbGetOne("SELECT (max(kode_stokretur))as newkode FROM stok_retur") + 1;
					//$v['kode_supp']			= $rsq->fields['kode_supp'];
					$v['kode_gd']				= $rsq->fields['kode_gk'];
					$v['jumlah']				= $v['banyak'];
					$v['create_id']			= $_SESSION['userdata']->pid;
					
				$sql			= "SELECT * FROM stok_retur WHERE 1=2";
				$rsi3			= $base->dbquery($sql);
				$sql			= $base->db->getInsertSQL($rsi3,$v);
        $ok				= $base->dbquery($sql);
				
				if (!$ok) break;
				*/
				//update stok_gudang_kecil
				$byk= $rsq->fields['jumlah']-$v['banyak'];
				$sql="UPDATE stok_gudang_kecil SET jumlah='".$byk."' WHERE kode_stokgk='".$v['kode_stokgk']."'";
				$ok=$base->dbquery($sql);
				
				if (!$ok) break;
				
      }
			
      if ($ok)
      {
        $base->db->commitTrans();
				$base->kcfg['soft_error'] = false;
        $tpl = $base->getMessagePage($base->getLang('Proses OK.').'<br><input type="button" class="buttons" value="Kembali" onClick="window.location.replace(\'?mod=pharmacy_depot&cmd=return&'.MYSID.'\');">');
        
				$_SESSION['return_brg'] = '';
        unset($_SESSION['return_brg']);
				//return $this->sub_return($base);
      }
      else
      {
        /*if($er=='a'){
				$this->page_msg = $base->getLang("Item yang di return GAGAL");
				}else{*/
				$this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
				//}
        $base->db->rollbackTrans();
        return $this->sub_return($base);
      }
    }
    else
    {
      $this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
      return $this->sub_return($base);
    }
	
    $this->tpl = $tpl;
  }/*}}}*/
//============================================================================================================================
	function sub_delete_item($base)/*{{{*/
	{
		$strid = @intval($this->get_var('strid'));
		$kode_brg=$this->get_var('kode_brg');

		if($strid !=''){
		$base->bdquery("delete from stok_ruangan where strid='$strid'");
		}
			die("<script language='javascript'>window.location.replace('?mod=pharmacy_depot_detail_stok&kode_brg=".$kode_brg."&kode_ruang=".$kode_ruang."&".MYSID."');</script>");
	}/*}}}*/

	function sub_view_pesanan($base)/*{{{*/
	{
		$printable = $this->get_var('printable');
		if ($printable == '')
		{
			$tpl = $base->_get_tpl('pharmacy_depot_view.html');
		}
		else
		{
			$tpl = $base->_get_tpl('pharmacy_depot_view_printable.html');
		}
		$tpl->defineDynamicBlock('row');
		$spbgk = $this->get_var('spbgk');

		$sql = "SELECT a.petugas_peminta,a.keterangan,a.kode_gk,a.tgl_spbgk,
						b.*,c.otoritas_d,d.nama_brg,d.kode_brg_asli,
						(SELECT e.petugas_pengirim FROM skb_gudang_besar e WHERE e.kode_spbgk=a.kode_spbgk limit 1) AS petugas_pengirim
			FROM spb_gudang_kecil a, spb_gudang_kecil_d b,mst_otoritas_d c, mst_barang d
			WHERE a.kode_spbgk=b.kode_spbgk AND a.kode_gk=c.kode_otoritas_d AND b.kode_brg=d.kode_brg AND a.kode_spbgk='$spbgk'";

		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$this->tpl = $base->getMessagePage($base->getLang('Data Tidak ada.'));
			return;
		}

		$d = new dateparse;

		$tpl->assign(array(
			'LIST'   => $base->getLang('Detail Pemesanan Barang'),
			'TGL'    => $base->getLang('Tanggal Pemesanan'),
			'RUANG'  => $base->getLang('Ruangan Pemesan'),
			'KET'    => $base->getLang('Keterangan'),
			'PET'    => $base->getLang('Petugas Peminta'),
			'PETK'   => $base->getLang('Petugas Pengirim'),
			'List Barang Pesanan'=> $base->getLang('List Barang Pesanan'),
			'Kode Item'=> $base->getLang('Kode Item'),
			'Nama Item'=> $base->getLang('Nama Item'),
			'Jumlah'	=> $base->getLang('Jumlah'),
			'Satuan'	=>  $base->getLang('Satuan'),
			'Nomor. SPB'=>  $base->getLang('Nomor. SPB'),
			'Penerima'	=>$base->getLang('Penerima'),
			'Pengirim'	=> $base->getLang('Pengirim'),
			'VTGL' => $d->dbtstamp2string($rs->fields['tgl_spbgk']),
			'VRUANG' => $rs->fields['otoritas_d'],
			'VKET' => $rs->fields['keterangan'],
			'VPET' => $rs->fields['petugas_peminta'],
			'VPETK' => $rs->fields['petugas_pengirim'],
			'VSPBGK' => $rs->fields['kode_spbgk'],
			'SID' => MYSID,
		));
		$i=1;
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNORM'   => $i++,//rs->fields['kode_brg'], 
				'VKODE'   => $rs->fields['kode_brg_asli'],
				'VITEM'   => $rs->fields['nama_brg'],
				'VJUMLAH' => $rs->fields['banyak'],
				'VSAT'    => $rs->fields['kode_satuan'],
				'STATUS'	=>	$status,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}



		
		$this->tpl = $tpl;
	}/*}}}*/
  
  function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-1,date('Y')+1);

    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty
    ));

    return array('start'=>"$y-$m-$d");
  }/*}}}*/
  
  function fill_date_options_pengadaan($base,&$tpl, $rs = '', $rd = '')/*{{{*/
  {
  	/*
  	print('<pre>');
	print_r($this->P);
	print('</pre>');
	
	print('<pre>');
	print_r($this->Q);
	print('</pre>');
  */
    $dp = new dateparse;	
	$tgl_stb 			= explode(' ',$rs->fields['tgl_stb']);
	$tgl_stb 			= explode('-',$tgl_stb[0]);
	$tgl_faktur 		= explode(' ',$rs->fields['tgl_faktur']);
	$tgl_faktur 		= explode('-',$tgl_faktur[0]);
	$tgl_jatuh_tempo 	= explode(' ',$rs->fields['tgl_jatuh_tempo']);
	$tgl_jatuh_tempo 	= explode('-',$tgl_jatuh_tempo[0]);
	$exp_date 			= explode(' ',$rd->fields['exp_date']);
	$exp_date 			= explode('-',$exp_date[0]);		
	/*	
    $d1 = ($tgl_stb[2]!='')?$tgl_stb[2]:$this->get_var('d1',date('d'));
    $m1 = ($tgl_stb[2]!='')?$tgl_stb[2]:$this->get_var('m1',date('m'));
    $y1 = ($tgl_stb[2]!='')?$tgl_stb[2]:$this->get_var('y1',date('Y'));
	$d2 = ($tgl_faktur[2]!='')?$tgl_jatuh_tempo[2]:$this->get_var('d2',date('d'));
    $m2 = ($tgl_faktur[2]!='')?$tgl_jatuh_tempo[2]:$this->get_var('m2',date('m'));
    $y2 = ($tgl_faktur[2]!='')?$tgl_jatuh_tempo[2]:$this->get_var('y2',date('Y'));
	$d3 = ($tgl_jatuh_tempo[2]!='')?$tgl_jatuh_tempo[2]:$this->get_var('d3',date('d'));
    $m3 = ($tgl_jatuh_tempo[2]!='')?$tgl_jatuh_tempo[2]:$this->get_var('m3',date('m'));
    $y3 = ($tgl_jatuh_tempo[2]!='')?$tgl_jatuh_tempo[2]:$this->get_var('y3',date('Y'));
	*/
	$this->P['d1'] = ($this->get_var('d1')!='')?$this->get_var('d1'):date('d');
	$this->P['m1'] = ($this->get_var('m1')!='')?$this->get_var('m1'):date('m');
	$this->P['y1'] = ($this->get_var('y1')!='')?$this->get_var('y1'):date('Y');
	$this->P['d2'] = ($this->get_var('d2')!='')?$this->get_var('d2'):date('d');
	$this->P['m2'] = ($this->get_var('m2')!='')?$this->get_var('m2'):date('m');
	$this->P['y2'] = ($this->get_var('y2')!='')?$this->get_var('y2'):date('Y');
	$this->P['d3'] = ($this->get_var('d3')!='')?$this->get_var('d3'):date('d');
	$this->P['m3'] = ($this->get_var('m3')!='')?$this->get_var('m3'):date('m');
	$this->P['y3'] = ($this->get_var('y3')!='')?$this->get_var('y3'):date('Y');
	//echo $this->P['y3'].'-'.$this->P['m3'].'-'.$this->P['d3'].'<br>';
	$d1 = ($tgl_stb[2]!='')?$tgl_stb[2]:$this->P['d1'];
    $m1 = ($tgl_stb[1]!='')?$tgl_stb[1]:$this->P['m1'];
    $y1 = ($tgl_stb[0]!='')?$tgl_stb[0]:$this->P['y1'];
	$d2 = ($tgl_faktur[2]!='')?$tgl_faktur[2]:$this->P['d2'];
    $m2 = ($tgl_faktur[1]!='')?$tgl_faktur[1]:$this->P['m2'];
    $y2 = ($tgl_faktur[0]!='')?$tgl_faktur[0]:$this->P['y2'];
	$d3 = ($tgl_jatuh_tempo[2]!='')?$tgl_jatuh_tempo[2]:$this->P['d3'];
    $m3 = ($tgl_jatuh_tempo[1]!='')?$tgl_jatuh_tempo[1]:$this->P['m3'];
    $y3 = ($tgl_jatuh_tempo[0]!='')?$tgl_jatuh_tempo[0]:$this->P['y3'];
	//echo $y3.'-'.$m3.'-'.$d3.'<br>';
	//echo $tgl_jatuh_tempo[2];
	//echo 'echo : '.$this->P['d3'].'-'.$this->P['m3'].'-'.$this->P['y3'];
	//echo '<br>';
	//echo 'echo : '.$this->Q['d3'].'-'.$this->Q['m3'].'-'.$this->Q['y3'];
	$expd = ($exp_date[2]!='')?$exp_date[2]:$this->get_var('expd',date('d'));
    $expm = ($exp_date[2]!='')?$exp_date[2]:$this->get_var('expm',date('m'));
	$expy = ($exp_date[2]!='')?$exp_date[2]:$this->get_var('expy',date('Y')+3);
	
	
    $optd1  = $dp->get_combo_option_date($d1);
    $optm1  = $dp->get_combo_option_month($m1);
    $opty1  = $dp->get_combo_option_year($y1,date('Y')-1,date('Y')+1);
	$optd2  = $dp->get_combo_option_date($d2);
    $optm2  = $dp->get_combo_option_month($m2);
    $opty2  = $dp->get_combo_option_year($y2,date('Y')-1,date('Y')+1);
	$optd3  = $dp->get_combo_option_date($d3);
    $optm3  = $dp->get_combo_option_month($m3);
    $opty3  = $dp->get_combo_option_year($y3,date('Y')-1,date('Y')+1);
	$optde  = $dp->get_combo_option_date($expd);
    $optme  = $dp->get_combo_option_month($expm);
    $optye  = $dp->get_combo_option_year($expy,date('Y')-2,date('Y')+5);

    $tpl->assign(array(
      'D1'           => $optd1,
      'M1'           => $optm1,
      'Y1'           => $opty1,
	  'D2'           => $optd2,
      'M2'           => $optm2,
      'Y2'           => $opty2,
	  'D3'           => $optd3,
      'M3'           => $optm3,
      'Y3'           => $opty3,
	  'DE'           => $optde,
      'ME'           => $optme,
      'YE'           => $optye,
    ));

    return array(
				'tgl_terima'	=>	"$y1-$m1-$d1",
				'tgl_faktur'	=>	"$y2-$m2-$d2",
				'tgl_jtempo'	=>	"$y3-$m3-$d3",
				);
  }/*}}}*/

  function fill_detail_terima($base,$tpl)/*{{{*/
  {
    $ttpl = $base->_get_tpl('pharmacy_depot_terima_detail.html');
    $ttpl->defineDynamicBlock('row');
    
    //$sql = "SELECT a.*,date(a.exp_date) as tgl_exp,b.nama_brg FROM skb_gudang_kecil_d a,mst_barang b,skb_gudang_kecil c WHERE a.kode_skbgk='".$this->get_var('kode_skbgk')."' AND a.kode_brg=b.kode_brg AND a.kode_skbgk=c.kode_skbgk AND c.status='1'";
    $sql = "SELECT * FROM v_skbgk WHERE kode_skbgk='".$this->get_var('kode_skbgb')."'";
    $rs  = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      $tpl->echoParsedPage();
      exit;
      
      $ttpl->Assign('row','');
    }
    
    $sql = "SELECT a.*,b.petugas_peminta FROM skb_gudang_kecil a LEFT JOIN spb_gudang_kecil b ON a.kode_spbgk=b.kode_spbgk WHERE a.kode_skbgk='".										$this->get_var('kode_skbgb')."'";
    $rrs = $base->dbquery($sql);
    $dd = new DateParse;
    $ttpl->Assign(array(
      'NSKM'  => $rrs->fields['kode_skbgk'],
      'TGLK'  => $dd->dbtstamp2string($rrs->fields['tgl_skb']),
      'NP'    => $rrs->fields['petugas_pengirim'],
      'NT'    => $rrs->fields['petugas_peminta'],
      'NSPB'  => $rrs->fields['kode_spbgk'],
      'SID'   => MYSID,
      'KODE_SKGBK' => $rrs->fields['kode_skbgk'],
      'KODE_GK' => $rrs->fields['kode_ruang'],
      'NPE'   => $_SESSION['userdata']->real_name,
	  'Data_Pengiriman_Barang'	=> $base->getLang('Data Pengiriman Barang'),
	  'Nama_Pemesan'			=> $base->getLang('Nama Pemesan'),
	  'Tanggal_Kirim'			=> $base->getLang('Tanggal Kirim'),
	  'Nama_Pengirim'			=> $base->getLang('Nama Pengirim'),
	  'Nama_Penerima'			=> $base->getLang('Nama Penerima'),
	  'Keterangan'				=> $base->getLang('Keterangan'),
	  'Simpan'				=> $base->getLang('Simpan'),
	  'Satuan'				=> $base->getLang('Satuan'),
	  'Jumlah_Pesan'	=> $base->getLang('Jumlah Pesan'),
	  'Jumlah_Kirim'	=> $base->getLang('Jumlah Kirim'),
	  'Jumlah_Terima'	=> $base->getLang('Jumlah Terima'),
	  'Kode/Nama_Item'	=> $base->getLang('Kode/Nama Item'),
    ));
    
    $i = 0;
    while (!$rs->EOF)
    {
      $i++;
      $ttpl->AssignDynamic('row', array(
        'VNO'     => $i,
        'VK'      => $rs->fields['kode_brg'],
		'VKS'      => $rs->fields['kode_brg_asli'],
        'VN'      => $rs->fields['nama_brg'],
        'VSAT'    => $rs->fields['kode_satuan'],
        'VJPESAN' => $base->dbGetone("select banyak from spb_gudang_kecil_d where kode_spbgk='".$rrs->fields['kode_spbgk']."' and kode_brg='".$rs->fields['kode_brg']."'"),
        'VJKIRIM' => $rs->fields['banyak'],
        'VNUM'    => $rs->fields['kode_brg'] .'-'.$rs->fields['regpid'],
        'NUM'     => $i,
        'VSAT'    => $rs->fields['kode_satuan'],
        'VEXP'    => $rs->fields['tgl_exp'],
        'VDOK'    => $rs->fields['doctor_id']
      ));
      $ttpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $ttpl->Assign('MAXNUM',$i);
    $tpl->assign('DETAIL',$ttpl,'template');
  }/*}}}*/
	
	
	function sub_report_adjustment($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('report_adjustment.html');
    	$tpl->defineDynamicBlock(array('row'));
		$dp = new DateParse;

		$d1= $this->get_var('d',date('d'));
		$m1= $this->get_var('m',date('m'));
		//$y1= $this->get_var('y',date('Y'));
		$d2= $this->get_var('d2',date('d'));
		$m2= $this->get_var('m2',date('m'));
		$y1= $this->get_var('y2',date('Y'));

		 $tpl->Assign(array(
		  'DAYS'   => $dp->get_combo_option_date($d1),
		  'MONTHS' => $dp->get_combo_option_month_long($m1),
		  //'YEARS'  => $dp->get_combo_option_year($y1,date('Y')-5,date('Y')+1),
		  'DAYS2'  => $dp->get_combo_option_date($d2),
		  'MONTHS2'=> $dp->get_combo_option_month_long($m2),
		  'YEARS2' => $dp->get_combo_option_year($y1,date('Y')-5,date('Y')+1),
   		 ));

		$tgl1="$y1-$m1-$d1";
		$tgl2="$y1-$m2-$d2";
		
		$tgla=date ("z", mktime (0,0,0,$m1,$d1,$y1));
		$tglb=date ("z", mktime (0,0,0,$m2,$d2,$y1));
		$range=($tglb-$tgla);
		
		if ($range<0)
		{
			die("<script language='javascript'>alert('Tanggal Ke-1 Lebih Besar dari pada tanggal Ke-2 !!!');window.location.replace('?mod=pharmacy_depot&cmd=report_adjustment&".MYSID."');</script>");
		}
		$sql="SELECT a.*,b.nama_brg,b.kode_satuan FROM adjusment_gk a,mst_barang b 
					WHERE a.kode_brg=b.kode_brg AND date(a.tgl_adj) >='{$tgl1}' AND date(a.tgl_adj) <='{$tgl2}' ORDER BY a.tgl_adj";
		
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
				$tpl->assign('row',"<tr><td colspan='9'>".$base->getLang('Data Tidak ditemukan')."</td></tr>");
    }


		while(!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'VKB'	=>$rs->fields['kode_brg'],
				'VNB'	=>$rs->fields['nama_brg'],
				'VSA'	=>$rs->fields['kode_satuan'],
				'VRG' =>($rs->fields['kode_gk']!='')?$base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d='".$rs->fields['kode_gk']."'"):' - ',
				'VST'	=>$dp->dbtstamp2string($rs->fields['tgl_stok']),
				'VAD'	=>$dp->dbtstamp2string($rs->fields['tgl_adj']),
				'VJM'	=>$rs->fields['selisih'],
				'VPE'	=>(!empty($rs->fields['create_id']))?$this->_get_patient_name($base,$rs->fields['create_id']):'',
				'VKE'	=>$rs->fields['keterangan'],
			));
			$tpl->parseConcatDynamic('row');
      $rs->moveNext();
		}
		
		
		$tpl->assign(array(
			'Kode'=>$base->getlang('Kode'),
			'Nama_Barang'=>$base->getlang('Nama Barang'),
			'Satuan'=>$base->getlang('Satuan'),
			'Ruangan'=>$base->getlang('Ruangan'),
			'Tgl_Stok'=>$base->getlang('Tgl Stok'),
			'Tgl_Adjusment'=>$base->getlang('Tgl Adjusment'),
			'Jumlah'=>$base->getlang('Jumlah'),
			'Petugas'=>$base->getlang('Petugas'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Jumlah'=>$base->getlang('Jumlah'),
			'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
			'Sampai'=>$base->getlang('Sampai'),
			'Lihat'=>$base->getlang('Lihat'),
			));
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
/*
  ************************START BY AKIM *************************
  -- ...
  -- Approval Proses
  -- ...	
  ================== SUB MENU pengadaaan =======================
*/
	function sub_medical_depot_menu_sub_menu($base) /*{{{*/
    {
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');
		$tpl->Assign('SUBMODULENAME',$base->getLang(' '));
        $menus = array(
            $base->getLang('Technical Expert Approval')	=> '?mod=pharmacy_depot_pengadaan&cmd=approval_process&aptype=2&' . MYSID,
            $base->getLang('Finance Manager Approval')	=> '?mod=pharmacy_depot_pengadaan&cmd=approval_process&aptype=3&' .MYSID,
            $base->getLang('C E O Approval')			=> '?mod=pharmacy_depot_pengadaan&cmd=approval_process&aptype=4&' . MYSID,
	    );
        foreach ($menus as $k=>$v) {
            $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
            );
            $tpl->parseConcatDynamic('lst');
        }
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_approval_process($base) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_main.html");
		$dp = new DateParse;
		
		$d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',date('d')));
    	$m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',date('m')));
    	$y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',date('Y')),date('Y')-1,date('Y')+1);
		$d2 = $dp->get_combo_option_date($d22=$this->get_var('d2',date('d')));
    	$m2 = $dp->get_combo_option_month($m22=$this->get_var('m2',date('m')));
    	$y2 = $dp->get_combo_option_year($y22=$this->get_var('y2',date('Y')),date('Y')-1,date('Y')+1);
		
		$ordertype = $this->get_var('ordertype');
		if ($ordertype=='approval' or $ordertype==''){$vcapp='Checked="Checked"';$vcpr='';$is_app='t';$ordtype='';}
		else{$vcapp='';$vcpr='Checked="Checked"';$is_app='f';$ordtype='pr';}	
		
		if ($this->get_var(aptype)==2){$judul='Technical Expert Approval Form';$none='NONE';}
		if ($this->get_var(aptype)==3){$judul='FINANCE MANAGER Approval Form';$none='NONE';}
		if ($this->get_var(aptype)==4){$judul='C E O Approval Form';$none='';}
				
		$tpl->assign(array(
			'JUDUL_APPROVAL'=>$base->getlang($judul),
			'PERIODE'		=>$base->getlang('Periode'), 
			'CONFIRM'		=>$base->getlang('Confirmed'), 
			'LIST'			=>$base->getlang('List Detail'), 
			'CLOSED'		=>$base->getlang('Closed'), 
			'APPROVED'		=>$base->getlang('Approved'), 
			'PENDING'		=>$base->getlang('Pending'), 
			'REJECTED'		=>$base->getlang('Rejected'), 
			'D1'			=>$d1,
			'M1'			=>$m1,
			'Y1'			=>$y1,
			'D2'			=>$d2,
			'M2'			=>$m2,
			'Y2'			=>$y2,
			'SID'			=>MYSID,
			'VAPTYPE'		=>$this->get_var(aptype),
			'VCAPP'			=>$vcapp,
			'VCPR'			=>$vcpr,	
			'NONE'			=>$none,		
			));
			$tpl->assign('VLISTDOWNLINER',$this->sub_approval_list_downliner($base,$d11,$m11,$y11,$d22,$m22,$y22,$this->get_var(aptype),$is_app),'template');
			$apid=($this->get_var(apid)=='')?-1:$this->get_var(apid);
			$apid_parent=($this->get_var(apid_parent)=='')?-1:$this->get_var(apid_parent);
			if($apid==-1 and $is_app=='t'){$tpl->assign('VDETAILBARANG','');}
			else{$tpl->assign('VDETAILBARANG',$this->sub_approval_detail_barang($base,$apid,$this->get_var(aptype),$apid_parent,$is_app),'template');				}
			//$tpl->assign('DESC',$this->sub_approval_list_downliner_detail($base,$apid,$this->get_var(aptype)),'template');
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_approval_list_downliner($base,$d1,$m1,$y1,$d2,$m2,$y2,$aptype=0,$is_app) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner.html");
		$tpl->defineDynamicBlock(array('row'));
		$dp = new DateParse;
		if ($aptype==2){$noapp='No.Approval';$noappheader=' Technical';}
		if ($aptype==3){$noapp='No.Approval';$noappheader=' Finance';}
		if ($aptype==4){$noapp='No.Approval';$noappheader=' CEO';}
		
		$tpl->assign(array(
			'No.Approval'   =>$base->getlang($noapp),
			'No.Approval1'  =>$base->getlang('No.APP'.$noappheader),
			'app'			=>$base->getlang($noappheader),
			'Tanggal'		=>$base->getlang('Tanggal'), 
			'STATUS'		=>$base->getlang('Status'), 
			'No.PR'		    =>$base->getlang('No.PR'),
			'Nama_Ruangan'  =>$base->getlang('Nama Ruangan'),
			'User_Name'		=>$base->getlang('User Name'),
			'SID'			=>MYSID,		
			));
		$tgl1="$y1-$m1-$d1";
		$tgl2="$y2-$m2-$d2";	
		//echo('approval id='.$is_app);
		
		if ($is_app=='t') //list approval biasa untuk ceo dan yg lainya
			{	$sql = "(select distinct a.*,b.name_real,d.otoritas_d ,e.is_capex
				from approval_proses a,person b,spb_gudang_kecil c,mst_otoritas_d
				d,approval_proses_d e where a.create_id=b.pid and c.kode_spbgk=a.nomorpr and c.kode_gk=d.kode_otoritas_d and ";
				$ordtype='approval';
			}
		else/// list PR hanya untuk ceo
			{$sql = "select a.*,b.name_real,c.otoritas_d from spb_gudang_kecil a,person b,mst_otoritas_d c where a.kode_gk=c.kode_otoritas_d 
				and a.create_id=b.pid and a.kode_gk='1'
			    and a.is_farmasi='f' and a.is_purchase='f' 
				and date(tgl_spbgk) >='{$tgl1}' and date(tgl_spbgk) <= '{$tgl2}' order by kode_spbgk desc";
				$ordtype='pr';
			}
			
					
		if ($aptype==2) // technical expert
			{ $sql.=" a.approval_type='1' and a.apid=e.apid and e.is_capex='f' 
					  and (date(approval_date) >='{$tgl1}' and date(approval_date) <='{$tgl2}') and
					  a.is_proccesed_all='t' order by apid desc )";}
		elseif ($aptype==3) // finance
		 	{$sql .= "  a.approval_type='2' and a.apid=e.apid 
						and (date(approval_date) >='{$tgl1}' and date(approval_date) <='{$tgl2}') and
					 	a.is_proccesed_all='t' order by is_capex asc, apid )
						UNION ALL 
						(select distinct a.*,b.name_real,d.otoritas_d,e.is_capex
						from approval_proses a,person b,spb_gudang_kecil c,mst_otoritas_d
		 				d,approval_proses_d e where a.create_id=b.pid and c.kode_spbgk=a.nomorpr and 
						c.kode_gk=d.kode_otoritas_d and a.approval_type='1' and a.apid=e.apid and e.is_capex='t' 
						and (date(approval_date) >='{$tgl1}' and date(approval_date) <='{$tgl2}') and
						a.is_proccesed_all='t'  order by is_capex asc,apid)";}
		elseif ($aptype==4) // direktur brow
		 	{	
				if ($is_app=='t')
					{$sql .= " a.approval_type='3' and a.apid=e.apid 
					 and (date(approval_date) >='{$tgl1}' and date(approval_date) <='{$tgl2}') and
					 a.is_proccesed_all='t' order by apid desc )";}
			}		 
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,'10','10');
    	$l= "";
    	$links = $p->getlinks("all","on");
		
		if(!$rs->EOF)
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
			$tpl->assign('row',"<tr><td colspan='15'>".$base->getLang('Data Tidak ditemukan')."</td></tr>");
    	}
		$i=1;
		while(!$rs->EOF)
		{
			$sql='';$vpink='';$noappup='';$noappupdate='';$apiddone='';
			if ($is_app=='t')
				{
					$sql="select a.apid,a.apid_parent,a.str_apid,a.approval_date from approval_proses a,approval_proses_d b
						where a.apid=b.apid and a.apid_parent='{$rs->fields['apid']}' and a.is_proccesed_all='t' ";
					if ($rs->fields['is_capex']=='f')
						{$sql.=" and b.is_capex='f' ";}
					else{$sql.=" and b.is_capex='t' ";}
					$rsx=$base->dbquery($sql);
				
					if ($rsx->RecordCount()>0)
						{$vpink='pink';$noappup=$rsx->fields['str_apid'];
						$noappupdate=$rsx->fields['approval_date'];
						$apiddone=$rsx->fields['apid'];	
						}
					$nomorpr=$rs->fields['nomorpr'];	
				}
			else
			{	$vpink='';$noappup='';
				$noappupdate='';
				$apiddone='';
				$nomorpr=$rs->fields['kode_spbgk'];	
			}	
			
			if ($is_app=='t'){}
			else{$vpink=($this->_get_str_apid($base,$nomorpr,'4')=='')?'':'pink';}
				
			$tpl->AssignDynamic('row', array(
				'VNOAPPUP'=>($is_app=='t')?$noappup:$this->_get_str_apid($base,$nomorpr,'4'),
				'VNOAPPUPDATE'=>($is_app=='t')?$dp->dbtstamp2string($noappupdate):$dp->dbtstamp2string($this->_get_date_apid($base,$nomorpr,'4')),
				'VNOAPP'=>($is_app=='t')?$rs->fields['str_apid']:$this->_get_str_apid($base,$nomorpr,'3'),
				'VDETPR'=>'?mod=pharmacy_depot_pengadaan&cmd=approval_process&apiddone='.$apiddone.'&d1='.$d1.'&m1='.$m1.'&y1='.$y1.'&d2='.$d2.'&m2='.$m2.'&y2='.$y2.'&aptype='.$aptype.'&apid='.$rs->fields['apid'].'&apid_parent='.$rs->fields['apid_parent'].'&nomorpr='.$nomorpr.'&strapiddone='.$noappup.'&ordertype='.$ordtype.'&'.MYSID,
				'VCONF'=>($is_app=='t')?'<a href="?mod=pharmacy_depot_pengadaan&cmd=approval_process_action&aptype='.$aptype.'&apid='.$rs->fields['apid'].'&apid_parent='.$rs->fields['apid_parent'].'&apiddone='.$apiddone.'&strapiddone='.$noappup.'&nomorpr='.$nomorpr.'&'.MYSID.'"><img src="images/icon/confirmed.gif" border="0" width="16" height="16" align="absmiddle"/></a></div></td>' :'',
				'VTGL'	=>($is_app=='t')?$dp->dbtstamp2string($rs->fields['approval_date']):$dp->dbtstamp2string($this->_get_date_apid($base,$nomorpr,'3')),
				'VNOPR'	=>$nomorpr,
				'VSTATUS'=>'',
				'VPINK'	=>$vpink,
				'VNO'=>$i,
				'VRUANG'=>$rs->fields['otoritas_d'],
				'VUSER'=>$rs->fields['name_real'],
			));
			$tpl->parseConcatDynamic('row');
			$i++;
		    $rs->moveNext();
		}
		 
        return $tpl;
    }/*}}}*/
	
	function _get_str_apid($base,$nomorpr,$type)
	{
		$strapid=$base->dbGetOne("select str_apid from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}' order by apid");
		return $strapid;
	}

	function _get_date_apid($base,$nomorpr,$type)
	{
		$strapid=$base->dbGetOne("select approval_date from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}' order by apid");
		return $strapid;
	}
	
	function sub_approval_list_downliner_detail($base,$apid,$aptype) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner_detail.html");
		$dp = new DateParse;
		$sql = "select * from approval_proses where apid='{$apid}'";
		if ($aptype=='2')
			{
				$vjudul1='Approval Purchasing Manager';
				$vjudul2='Approval Technical Expert';
			}
		elseif ($aptype=='3')
			{	$vjudul1='Approval Technical Expert';
				$vjudul2='Approval Finance Manager';
			}
		elseif ($aptype=='4')
			{	$vjudul1='Approval Finance Manager';
				$vjudul2='Approval C E O ';
			}
		$rs=$base->dbquery($sql);
		$tpl->assign(array(
			'Kode_approval_pm'	=>$base->getlang('No.Approval'),
			'Tanggal'			=>$base->getlang('Tanggal'), 
			'Total_approved'	=>$base->getlang('Total Approved'), 
			'Total_pending' 	=>$base->getlang('Total Pending'),
			'Total_reject'		=>$base->getlang('Total Rejected'),
			'Keterangan'		=>$base->getlang('Keterangan'),
			'SID'				=>MYSID,
			'VKODE'				=>$rs->fields['str_apid'],
			'VTGL'				=>$dp->dbtstamp2string($rs->fields['approval_date']),
			'VTOTAPP'			=>$this->format_money($base,$rs->fields['total_app']),
			'VTOTPEN'			=>$this->format_money($base,$rs->fields['total_pending']),
			'VTOTREJ'			=>$this->format_money($base,$rs->fields['total_reject']),
			'VKET'				=>$rs->fields['keterangan'],
			'VJUDUL1'			=>$vjudul1,
			'VJUDUL2'			=>$vjudul2,			
			));
			//---- untuk detailnya
			$sql = "select * from approval_proses where apid_parent='{$apid}'";
			$rs=$base->dbquery($sql);
			$tpl->assign(array(
			'VKODE2'			=>$rs->fields['str_apid'],
			'VTGL2'				=>$dp->dbtstamp2string($rs->fields['approval_date']),
			'VTOTAPP2'			=>$this->format_money($base,$rs->fields['total_app']),
			'VTOTPEN2'			=>$this->format_money($base,$rs->fields['total_pending']),
			'VTOTREJ2'			=>$this->format_money($base,$rs->fields['total_reject']),
			'VKET2'				=>$rs->fields['keterangan'],
			));
        return $tpl;
    }/*}}}*/
	
	function sub_approval_detail_barang($base,$apid,$aptype,$apid_parent,$is_app) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_detail_barang.html");
		$dp=new Dateparse;
		if($apid_parent==''){$apid_parent=-1;}
		if($apid==''){$apid=-1;}		
				$tpl->assign(array(
					'Tanggal'		=>$base->getlang('Tanggal'),
					'Keterangan'	=>$base->getlang('Keterangan'),
					'Ruang'		=>$base->getlang('Ruang'),
					));
					$sql="select a.*,b.otoritas_d,c.name_real from spb_gudang_kecil a,
							mst_otoritas_d b,person c where a.kode_gk=b.kode_otoritas_d 
							and a.create_id=c.pid and kode_spbgk='".$this->get_var(nomorpr)."'";
					$rs = $base->dbquery($sql);
					$tpl->assign(array(
						'VPR'		=>$rs->fields['kode_spbgk'],
						'VTGLR'		=>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
						'VRUANGR'	=>$rs->fields['otoritas_d'],
						'VUSERR'	=>$rs->fields['name_real'],
						'VKETR'		=>$rs->fields['keterangan'],
						'VSTRAPIDDONE'=>$this->get_var(strapiddone),
						));		
						
		
		$tpl->defineDynamicBlock(array('row'));
		$tpl->assign(array(
			'SID'			=>MYSID,
			'Kode_Item'		=>$base->getlang('Kode Item'),
			'Nama_Item'		=>$base->getlang('Nama Item'),
			'Kode_Satuan'	=>$base->getlang('Kode Satuan'),
			'jml'			=>$base->getlang('Jumlah'),
			'Requested_items'=>$base->getlang('Requested Items'),
			'Approved_items'=>$base->getlang('Approved Items'),
			'Harga'			=>$base->getlang('Harga'),
			'Sub_Total'		=>$base->getlang('Sub Total'),
			'Supplier'		=>$base->getlang('Supplier'),
			'Ruang'		=>$base->getlang('Ruang'),
			'APP'			=>($aptype==2)?'PURCHASING MANAGER':(($aptype==3)?'TECHNICAL EXPERT':'FINANCE MANAGER'),
			));
		//echo('akim : '.$aptype.'<br>');
		//cek apakah dah dproses sebelumnya
		//$sql="select * from approval_proses where apid_parent='".$this->get_var(apid)."'";
		//$sql="select * from approval_proses where apid_parent='{$apid}'";
		//echo($sql);
		//$rs = $base->dbquery($sql);
		$apiddone=$this->get_var(apiddone);
		if ($apiddone=='')
			//if($rs->EOF) // jika belum di proses oleh typeapproval
			{
				$sql = "(select a.*,b.nama_brg,b.kode_brg_asli,c.nomorpr from
				approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
				and a.kode_brg=b.kode_brg ";
				if ($aptype==2){$sql.=" and a.apid='{$apid}' and is_capex='f' order by a.apidd )" ;}
				elseif ($aptype==3)
					{
						$apidp=$base->dbgetone("select approval_type from approval_proses where apid='{$apid}'");
					 	if ($apidp=='1'){$sql= "(select a.*,b.nama_brg,b.kode_brg_asli,c.nomorpr from approval_proses_d a,mst_barang b,
					 					approval_proses c where a.apid=c.apid and a.kode_brg=b.kode_brg and a.apid='{$apid}' and is_capex='t' 
										and a.is_proccesed='t' order by is_capex asc,a.apidd)";}
					 	else{$sql.=" and a.apid='{$apid}' order by a.apidd)";}	
					}
				elseif ($aptype==4)
					{
						if ($is_app=='t'){$sql.=" and a.apid='{$apid}' order by is_capex asc,a.apidd)";}
						else{$sql = "select a.*,a.banyak as jumlah,a.kode_satuan as satuan,b.nama_brg,b.kode_brg_asli from spb_gudang_kecil_d a,mst_barang b where 
									a.kode_brg=b.kode_brg and a.kode_spbgk='".$this->get_var(nomorpr)."'";}
					}	
			}	
		else
			{
					$sql="(select a.*,b.nama_brg,c.keterangan,c.approval_date,c.total_app,total_reject,
					total_pending,total_pr,b.kode_brg_asli,c.nomorpr from
					approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid and a.kode_brg=b.kode_brg and
					";
					if ($this->get_var(aptype)==2){$sql.=" c.apid_parent='{$apid}' and is_capex='f' order by a.apidd )" ;}
					elseif ($this->get_var(aptype)==3){$sql.=" c.apid='{$apiddone}' order by is_capex,a.apidd)";$notyet=false;}
					elseif ($this->get_var(aptype)==4){$sql.=" a.apid='{$apid}' order by is_capex asc,a.apidd)";$notyet=false;}
			}
		
		//echo($sql);
		
		$rs=$base->dbquery($sql);
		if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data Tidak ditemukan')."</td></tr>");}
		while(!$rs->EOF)
		{
			if($is_app=='t'){
				$vte = array();
				for($i=1;$i<=4;$i++)	
					{	
			  			$_SESSION['appdesc']='';
						$apid_type=$this->_get_status($base,$rs->fields['apidd'],$i,$rs->fields['kode_brg'],$rs->fields['nomorpr'],$rs->fields['apidd_parent']);
						if($i==1){$vdescpm=$_SESSION['appdesc'];}
						if($i==2){$vdescte=$_SESSION['appdesc'];if ($rs->fields['is_capex']=='t')
								{if ($apid_type==''){$vte[$i]='<img src="images/icon/admit.gif" width="15" height="15" align="absmiddle" />';}}	}
						if($i==3){$vdescfm=$_SESSION['appdesc'];}
						if($i==4){$vdescceo=$_SESSION['appdesc'];}
						if ($apid_type=='a'){$vte[$i]='<img src="images/icon/approved.gif" width="15" height="15" align="absmiddle" />';}
						if ($apid_type=='b'){$vte[$i]='<img src="images/icon/pending.gif"  width="15" height="15" align="absmiddle" />';}
						if ($apid_type=='c'){$vte[$i]='<img src="images/icon/rejected.gif" width="15" height="15" align="absmiddle" />';}
					}
			}//end if
			
			//print_r($vte);die();
			$tpl->AssignDynamic('row', array(
				'VKODE'=>$rs->fields['kode_brg_asli'],
				'VITEM'=>$rs->fields['nama_brg'],
				'VJMLR'=>$rs->fields['jumlah'],
				'VSATR'=>$rs->fields['satuan'],
				'VHRGR'=>($is_app=='t')?$this->format_money($base,$rs->fields['harga']):$this->format_money($base,$rs->fields['harga_dasar']),
				'VTOTR'=>($is_app=='t')?$this->format_money($base,$rs->fields['subtotal']):$this->format_money($base,$rs->fields['sub_total']),
				'VSUPR'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp']}'"),
				'VJMLA'=>$rs->fields['jumlah_app'],
				'VSATA'=>$rs->fields['satuan'],
				'VHRGA'=>$this->format_money($base,$rs->fields['harga_app']),
				'VTOTA'=>$this->format_money($base,$rs->fields['subtotal_app']),
				'VSUPA'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp_app']}'"),
				'VPM'	=>$vte[1],
				'VTE'	=>$vte[2],
				'VFM'	=>$vte[3],
				'VCE'	=>$vte[4],
				'VCAPEX'=>($rs->fields['is_capex']=='t')?'t':'f',
				'VGAM'	=>($rs->fields['is_capex']=='t')?'<img src="images/icon/ceklist.gif" width="12" height="12" align="absmiddle" />':'-',
				'VAPPDESC'=>$vdescpm,//rs->fields['app_desc']
				'VAPPDESCTE'=>$vdescte,
				'VAPPDESCFM'=>$vdescfm,
				'VAPPDESCCEO'=>$vdescceo,
				'VKODEPR'=>$rs->fields['nomorpr_d'],
				'VRUANGAN'=>$base->dbGetOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d='{$rs->fields['kode_gk_ruangan']}'"),
				'VCLASS'=>($rs->fields['status_item']==1)?'bgcolor="#FF8080"':'',
				
			));
			$tpl->parseConcatDynamic('row');
		    $rs->moveNext();
		}
		
        return $tpl;
    }/*}}}*/
	
	function _get_status($base,$apidd,$aptype,$kode_brg,$nomorpr,$apidd_parent)
	{
      	$sql ="select b.apidd_app_type,b.app_desc from approval_proses a,approval_proses_d b where a.apid=b.apid ";
		$sql.="and b.kode_brg='{$kode_brg}' and a.approval_type='{$aptype}' and a.nomorpr='{$nomorpr}'";
		//echo('pertama : '.$sql.'<br>');
		//sql="select b.apidd_app_type from approval_proses a,approval_proses_d b
		//	 where a.approval_type='{$aptype}' and a.apid=b.apid and b.apidd=".$apidd;
		//	 echo($sql.'<br>');
		$rs=$base->dbquery($sql);
		$myvalue=substr($rs->fields['apidd_app_type'],1,1);
		$_SESSION['appdesc']=$rs->fields['app_desc'];
		if ($myvalue=='')
		{
			$sql ="select b.apidd_app_type,b.app_desc from approval_proses a,approval_proses_d b where a.apid=b.apid ";
			$sql.="and apidd='{$apidd_parent}' and approval_type='{$aptype}'";
			//echo('kedua : '.$sql.'<br>');
			$rs=$base->dbquery($sql);
			$myvalue=substr($rs->fields['apidd_app_type'],1,1);
			$_SESSION['appdesc']=$rs->fields['app_desc'];
		}
		return $myvalue;
	}
	
	
	function sub_approval_process_action($base) /*{{{*/
    {
      	$tpl = &$base->_get_tpl("pharmacy_approval_process.html");
		$dp = new DateParse;
		
		
		if ($this->get_var(aptype)==2){
			$judul='Technical Expert Approval';
			$app='TECHNICAL EXPERT';
			$vdis='disabled';}
		if ($this->get_var(aptype)==3){
			$judul='FINANCE MANAGER Approval';
			$app='FINANCE MANAGER';
			$vdis='';}
		if ($this->get_var(aptype)==4){
			$judul='C E O Approval';
			$app='C E O';
			$vdis='';}
				
		$tpl->assign(array(
			'JUDUL_APPROVAL'=>$base->getlang($judul),
			'VAPP'			=>$this->get_var(aptype),
			'SID'			=>MYSID,
			'VAPPDONE'		=>$this->get_var(strapiddone),
			'VAPTYPE'		=>$this->get_var(aptype),
			'Tanggal'		=>$base->getlang('Tanggal'),
			'Keterangan'	=>$base->getlang('Keterangan'),
			'Ruang'		=>$base->getlang('Ruang'),
			'User'		=>$base->getlang('User'),
			'Kode_Item'	=>$base->getlang('Kode Item'),
			'Jumlah'	=>$base->getlang('Jumlah'),
			'Satuan'	=>$base->getlang('Satuan'),
			'Ruangan'	=>$base->getlang('Ruang'),
			'VKET'	=>'',
			'APP'	=>$app,
			'VAPIDDONE'=>$this->get_var(apiddone),
			
			));
		$sql="select a.*,b.otoritas_d,c.name_real from spb_gudang_kecil a,mst_otoritas_d b,person c where a.kode_gk=b.kode_otoritas_d and a.create_id=c.pid and kode_spbgk='".$this->get_var(nomorpr)."'";
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
			'VPR'		=>$rs->fields['kode_spbgk'],
			'VTGLR'		=>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
			'VRUANGR'	=>$rs->fields['otoritas_d'],
			'VUSERR'	=>$rs->fields['name_real'],
			'VKETR'		=>$rs->fields['keterangan'],
			));		
		
		$tpl->defineDynamicBlock(array('row'));
		$tpl->assign(array(
			'SID'			=>MYSID,
			'Kode_Item'		=>$base->getlang('Kode Item'),
			'Nama_Item'		=>$base->getlang('Nama Item'),
			'Kode_Satuan'	=>$base->getlang('Kode Satuan'),
			'jml'			=>$base->getlang('Jumlah'),
			'Requested_items'=>$base->getlang('Requested Items'),
			'Approved_items'=>$base->getlang('Approved Items'),
			'Harga'			=>$base->getlang('Harga'),
			'Sub_Total'		=>$base->getlang('Sub Total'),
			'Supplier'		=>$base->getlang('Supplier'),
			));
		$apid=$this->get_var(apid);
		$apid_parent=$this->get_var(apid_parent);
		$aptype=$this->get_var(aptype);
		$apiddone=$this->get_var(apiddone);
		//  cek apakah dah dproses sebelumnya
		//$sql="select * from approval_proses where apid_parent='{$apid}'";
		//$rs = $base->dbquery($sql);
		if ($this->get_var(apiddone)=='')
		//if($rs->EOF) // jika belom
			{
				$sql = "(select a.*,b.nama_brg,b.kode_brg_asli,c.nomorpr,c.total_pr from
					approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
					and a.kode_brg=b.kode_brg ";
				if ($aptype==2){$sql.=" and a.apid='{$apid}' and is_capex='f' order by a.apidd )" ;}
				elseif ($aptype==3){
					$apidp=$base->dbgetone("select approval_type from approval_proses where apid='{$apid}'");
					 if ($apidp=='1'){
						$sql= "
						(select a.*,b.nama_brg,b.kode_brg_asli,c.nomorpr,c.total_pr from
						approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
						and a.kode_brg=b.kode_brg and a.apid='{$apid}' and is_capex='t' 
						and a.is_proccesed='t' order by is_capex asc,a.apidd)";}
					 else{$sql.=" and a.apid='{$apid}' order by a.apidd)";}	
					}
				elseif ($aptype==4){$sql.=" and a.apid='{$apid}' order by is_capex asc,a.apidd)";}
				$notyet=true;	
			}	
		else
			{ 
					$sql="(select a.*,b.nama_brg,c.keterangan,c.approval_date,c.total_app,total_reject,
					total_pending,total_pr,b.kode_brg_asli,c.nomorpr from
					approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid and a.kode_brg=b.kode_brg and
					";
					if ($this->get_var(aptype)==2){$sql.=" c.apid_parent='{$apid}' and is_capex='f' order by a.apidd )" ;}
					elseif ($this->get_var(aptype)==3)
					{	//if ($rs->fields['is_proseste']=='t') 
						//	{$sql.=" c.apid_parent='{$apid}' order by is_capex,a.apidd)";}
						//else
						$sql.=" c.apid='{$apiddone}' order by is_capex,a.apidd)";
						$notyet=false;
					}
					elseif ($this->get_var(aptype)==4){$sql.=" a.apid='{$apiddone}' order by is_capex asc,a.apidd)";$notyet=false;}	
			}	

				$rs=$base->dbquery($sql);
				if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data Tidak ditemukan')."</td></tr>");}
				$tgl = explode(' ',$rs->fields['approval_date']);
				$tgl = explode('-',$tgl[0]);
				$dd = ($tgl[2]=='')?date('d'):$tgl[2];
				$mm = ($tgl[1]=='')?date('m'):$tgl[1];
				$yy = ($tgl[0]=='')?date('Y'):$tgl[0];
				
				$d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',$dd));
    			$m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',$mm));
    			$y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',$yy),date('Y')-1,date('Y')+1);
			    
				$tpl->assign(array(
					'VAPID_PARENT'		=>$this->get_var(apid),//$rs->fields['apid'],
					'VAPID'				=>$rs->fields['apid'],//$rs->fields['apid'],
					'VKET'				=>$rs->fields['keterangan'],
					'VJMLROW'			=>$rs->RecordCount(),
					'D1'	=>$d1,
					'M1'	=>$m1,
					'Y1'	=>$y1,
					));
				$k=1;
				$tot_pr=0;$tot_app=0;$tot_pan=0;$tot_can=0;
				while(!$rs->EOF)
					{
							if (substr($rs->fields['apidd_app_type'],1,1)== 'a')
							{$tot_app=($tot_app)+$rs->fields['subtotal_app'];}
							elseif(substr($rs->fields['apidd_app_type'],1,1)== 'b')
							{$tot_pan=($tot_pan)+$rs->fields['subtotal_app'];}
							else
							{$tot_can=($tot_can)+$rs->fields['subtotal_app'];}
							
							
							$isa='';$isb='';$isc='';$va='';$vb='';$vc='';
							if ($rs->fields['apidd_app_type'] == '1a'){$isa='Checked'; $va='a';}
							elseif ($rs->fields['apidd_app_type'] == '1b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '1c'){$isc='Checked';$vc='c';}
							elseif ($rs->fields['apidd_app_type'] == '2a'){$isa='Checked';$va='a';}
							elseif ($rs->fields['apidd_app_type'] == '2b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '2c'){$isc='Checked';$vc='c';}						
							elseif ($rs->fields['apidd_app_type'] == '3a'){$isa='Checked';$va='a';}
							elseif ($rs->fields['apidd_app_type'] == '3b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '3c'){$isc='Checked';$vc='c';}	
							elseif ($rs->fields['apidd_app_type'] == '4a'){$isa='Checked';$va='a';}
							elseif ($rs->fields['apidd_app_type'] == '4b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '4c'){$isc='Checked';$vc='c';}	
							$sql = "SELECT kode_satuan,kode_satuan FROM barang_satuan where kode_brg='".$rs->fields['kode_brg']."'";
    						$rss  = $base->dbquery($sql);
						$tpl->AssignDynamic('row', array(
							'CBSAT'	=>$rss->getMenu2('satuan_app['.$k.']',$rs->fields['kode_satuan'],false,false,0,'class="textbox"'),
							'VNO'=>$k,
							'VOK'=>$isa,
							'VPND'=>$isb,
							'VCNL'=>$isc,
							'VA'=>$va,
							'VB'=>$vb,
							'VC'=>$vc,
							'VKODE_BRG'=>$rs->fields['kode_brg'],
							'VKODE_SAT'=>$rs->fields['satuan'],
							'VKODE_SUPP'=>$rs->fields['kode_supp'],
							'VHARGA'=>$rs->fields['harga'],
							'VJUMLAH'=>$rs->fields['jumlah'],
							'VSUBTOTAL'=>$rs->fields['subtotal'],
							'VAPIDD_PARENT'=>($notyet==true)?$rs->fields['apidd']:$rs->fields['apidd_parent'],
							'VKODE'=>$rs->fields['kode_brg_asli'],
							'VKODEBRGASLI'=>$rs->fields['kode_brg_asli'],
							
							'VITEM'=>$rs->fields['nama_brg'],
							'VJMLR'=>$rs->fields['jumlah'],
							'VSATR'=>$rs->fields['satuan'],
							'VHRGR'=>$this->format_money($base,$rs->fields['harga']),
							'VTOTR'=>$this->format_money($base,$rs->fields['subtotal']),
							'VSUPR'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp']}'"),
							'VJMLA'=>$rs->fields['jumlah_app'],
							'VSATA'=>$rs->fields['satuan'],
							'VHRGA'=>$rs->fields['harga_app'],
							'VTOTA'=>$rs->fields['subtotal_app'],
							'VSUPA'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp_app']}'"),
							'VKODESUPA'=>$rs->fields['kode_supp_app'],
							'VDIS'	=>$vdis,
							'VCAPEX'	=>($rs->fields['is_capex']=='t')?'t':'f',
							'VGAM'=>($rs->fields['is_capex']=='t')?'<img src="images/icon/ceklist.gif" width="12" height="12" align="absmiddle" />':'-',
							'VAPPDESC'=>$rs->fields['app_desc'],
							'VKODEGKRUANGAN'=>$rs->fields['kode_gk_ruangan'],
							'VRUANGAN'=>$base->dbGetOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d='{$rs->fields['kode_gk_ruangan']}'"),
							'VNOPR'=>$rs->fields['nomorpr_d'],
							'VSTATUSITEM'=>$rs->fields['status_item'],
							'VCLASS'=>($rs->fields['status_item']==1)?'bgcolor="#FF8080"':'',
							));
							$tpl->parseConcatDynamic('row');
					    $rs->moveNext();
				$k++;
		//	}	
		} //end else if
		$tpl->assign(array(
				'VTOTAPP'=>$tot_app,
				'VTOTPND'=>$tot_pan,
				'VTOTREJ'=>$tot_can,
				'VTOTPR' =>$tot_app+$tot_pan+$tot_can,
		));
		/* /isi tambah barang
			$sql = "SELECT satuan,trim(both ' ' from kode_satuan) as kode_satuan FROM mst_satuan";
    		$rs  = $base->dbquery($sql);
    		$tpl->assign(array(
				'CBSAT'	=>$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'),
				'Pilihan_Item'=>$base->getlang('Pilihan Item'),
				));
		*/		
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_approval_process_act($base) /*{{{*/
	{
			$data=$this->P;
			//print_r($data);
			//die();
			//$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";
			//$rs=$base->dbquery($sql);
			//if ($rs->RecordCount()>0)
			if($data['apiddone']!='')
			{
				$sql="select apid_parent from approval_proses where apid_parent='{$data['apiddone']}' and is_proccesed_all='t'";
			    $rs=$base->dbquery($sql);
			    if ($rs->RecordCount()>0){
				die("<script language='javascript'>alert('Nomor PR Sudah DiSetujui');window.location.replace('?mod=pharmacy_depot_pengadaan&cmd=approval_process&aptype=".$data['aptype']."&".MYSID."');</script>");
				}
			}
			
			//die('lolos mang');
			$tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
			$rs=$base->dbquery("select nextval('approval_proses_apid_seq') as kode");
      		$kode_apid =$rs->fields['kode'];
		  	if ($this->get_var(aptype)==2){$status_app = 2;}
      		if ($this->get_var(aptype)==3){$status_app = 3;}
			if ($this->get_var(aptype)==4){$status_app = 4;}
			
			$sql="select apid_parent from approval_proses where apid_parent='{$data['apid_parent']}'";
			$rs=$base->dbquery($sql);
      		$apid_parentnya =$rs->fields['apid_parent'];
			
			if($data['apiddone']!='')
			//if ($apid_parentnya>0)
			{
				$sqli[0] = "Update approval_proses set approval_date='{$tgl}',keterangan='{$data['keterangan']}',
				modify_id='{$_SESSION['userdata']->pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
				total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'
				where apid='{$data['apid']}'";
				$sqli[1] = "delete from approval_proses_d where apid='{$data['apiddone']}'";
				$kode_apid=$data['apiddone'];//$data['apid'];
			}
			else
			{
				$kode_app = $this->_get_kode_app($base,$this->get_var(aptype));
				$sqli[0] = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
				total_pr,total_app,approval_type,total_reject,total_pending,apid_parent,is_proccesed_all,str_apid)
				values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}','{$_SESSION['userdata']->pid}',
				'{$_SESSION['userdata']->pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',
				'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}')";
			}	
					
			// insert detail
				for($i=1;$i<=$data['jmlrow'];$i++)
				{$apidd_type_app=$status_app.$data['CHK'][$i];
				$sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
				harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed,
				apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,satuan_app)values('{$kode_apid}',
				'{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
				,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
				,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
				,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
				,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
				,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}')";
				}
		//for($i=0;$i<=10;$i++)
		//	{
		//	print_r('<br>'.$sqli[$i]);
		//	}
		//	die();
			
			$this->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = true;
				foreach ($sqli as $k=>$v)
				{
				  if (!$ok) break;
				  $sql = $v;
				  $ok = $base->dbquery($sql);
				}
				if (!$ok)
				{
				  $errmsg = $base->db->errorMsg();
				  $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
				  $base->db->rollbackTrans();
				}
				else
				{
				  $tpl = $base->getMessagePage($base->getLang('Proses Approval Selesai.'));
				  $base->db->commitTrans();
				}
				$this->kcfg['soft_error'] = false;
				$this->tpl = $tpl;
				
	}/*}}}*/
	
	function _get_kode_app($base,$aptype)/*{{{*/
	{
		if ($aptype==2){$strkode ='TE'.date('y').date('m');}
		if ($aptype==3){$strkode ='FM'.date('y').date('m');}
		if ($aptype==4){$strkode ='CE'.date('y').date('m');}
		$sql="select max(substr(str_apid,7)) as kode from approval_proses where str_apid like '".$strkode."%'";
		$rs=$base->dbquery($sql);
		if ($rs->EOF){$strkode.='00001';}
        else
           {
		    $No = (is_null($rs->fields['kode']))? 1:($rs->fields['kode'])+1;
             	if ($No < 10){$strkode.='0000'.$No;}
			 				elseif ($No < 100){$strkode.='000'.$No;}
			 				elseif ($No < 1000){$strkode.='00'.$No;}
			 				elseif ($No < 10000){$strkode.='0'.$No;}
			 				else {$strkode.=$No;}
			} 
	  	return $strkode;
	}/*}}}*/
	
	function sub_popup_select_supp_approval($base)/*{{{*/
  {
			$tpl = $base->_get_tpl('select_supp_approval.html');
			$tpl->defineDynamicBlock(array('row'));	
			$kode_brg = $this->get_var('kode_brg');
			$keyw = $this->get_var('keyw');
			$ind=$this->get_var('i');
	
			if($keyw!='') $addsql = " AND LOWER(c.nama_supp) LIKE '%%".strtolower($keyw)."%%'";
			$sql = "SELECT b.kode_supp, c.nama_supp, a.kode_brg, a.harga_dasar
							, (select d.nama_brg from mst_barang d where d.kode_brg='".$kode_brg."') as nama_brg
							FROM  stb_gudang_kecil_d a, stb_gudang_kecil b, mst_supplier c
							WHERE a.kode_stbgk=b.kode_stbgk AND b.kode_supp=c.kode_supp
				  		AND a.kode_brg='".$kode_brg."'".$addsql."	GROUP BY b.kode_supp, c.nama_supp, a.kode_brg, a.harga_dasar
							ORDER BY a.harga_dasar";
			$rc = $base->dbQuery($sql);
			if($rc->EOF)
						$sql = "select c.kode_supp, c.nama_supp
					   			, (select d.kode_brg from mst_barang d where d.kode_brg='".$kode_brg."') as kode_brg
					   			, (select d.nama_brg from mst_barang d where d.kode_brg='".$kode_brg."') as nama_brg
									, 0 as harga_dasar from mst_supplier c order by lower(c.nama_supp)";
						$p = new TeraNavbar($base);
    				$rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
    				$l= "";
						$links = $p->getlinks("all","on");
						if($count_row > ($base->kcfg['maxnum']*2))
							{
								for ($y = 0; $y < count($links); $y++)
									{$l .= $links[$y] ."&nbsp;&nbsp;";}
								$tpl->assign('PREVNEXT',$l);
							}
						else {$tpl->assign('PREVNEXT','');}
	
			if($rs->EOF) $tpl->assign('row','');
			else {
						while(!$rs->EOF)
							{
								$tpl->assignDynamic('row',array(
										'ITEM'	=>	$rs->fields['kode_brg'],
										'NITEM'	=>	$rs->fields['nama_brg'],
										'SUP'		=>	$rs->fields['nama_supp'],
										'HAR'		=>	$this->format_money($base,$rs->fields['harga_dasar']),
										'HD'		=>	$rs->fields['harga_dasar'],
										'KSUP'	=>	$rs->fields['kode_supp'],
										'VIND'		=>$ind,
									));
								$tpl->parseConcatDynamic('row');
								$rs->moveNext();
							}
						}
			$this->tpl = $tpl;
  }/*}}}*/

function sub_popup_select_item_approval($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_mst_barang_approval.html');
    $tpl->defineDynamicBlock(array('row'));
	$ind=$this->get_var('i');
	$tpl->assign('VII',$ind);
		//$base->db->debug = true;
		$keyw = strtoupper($this->get_var('keyw',''));
		$sql = "SELECT * FROM (SELECT 	kode_brg_asli,kode_brg,nama_brg,kode_satuan,get_satuan(kode_brg) AS allsatuan,harga_beli,harga_dasar   
					FROM 	mst_barang 
					WHERE 	kode_brg LIKE '%%{$keyw}%%' OR UPPER(nama_brg) LIKE '%%{$keyw}%%' 
					ORDER BY kode_brg 
					LIMIT 	300) x ";
	
		$p = new TeraNavbar($base);
    	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    	$l= "";
    	$links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
			//---
			$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
			$rs_sat = $base->dbquery($sql_sat);
			$sats = '';
			while (!$rs_sat->EOF)
			{
				$sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
				$rs_sat->moveNext();
			}
			//---
			$nm_brg = $rs->fields['nama_brg'];
      		$allsat = $rs->fields['allsatuan'];
      		$psat = ",'".str_replace(" ","','",trim($allsat))."'";

			  if ($psat == ",''")
			  {
				$psat = ",'{$rs->fields['kode_satuan']}'";
				$allsat = $rs->fields['kode_satuan'];
			  }
      
		  if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
		  {
			$kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'";
			$script="<script language=\"JavaScript\">";
			$script.="window.opener.list_cbsatuan(".$kode.");";
			$script.="window.close();";
			$script.="</script>";
			die($script);
		  }

		  $tpl->AssignDynamic('row', array(
			'VKODEBRG' 	=> $rs->fields['kode_brg'],
			'VKODEASLI' => $rs->fields['kode_brg_asli'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VNAMABRG' 	=> $nm_brg ,
			'VKODEBRGASLI' 	=> $rs->fields['kode_brg_asli'],
			'VKODE' 	=> $rs->fields['kode_brg_asli'],
			'VKODES'	=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'",
			'VITEM' 	=> $nm_brg ,
			'VSAT'  	=> $allsat,
			'VI'		=> $ind,
		  ));
		  $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/


function sub_popup_select_item_for_po($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_barang_for_po.html');
    $tpl->defineDynamicBlock(array('row'));
	$ind=$this->get_var('i');
	$kode_supp_app=$this->get_var('kode_supp');
	$urgent=$this->get_var('urgent');
	$reguler=$this->get_var('reguler');	
	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	
	
	$tpl->assign(array(
		'SID'	=> MYSID,
		'VSUPP'	=>$rp->getMenu2('kode_supp', $this->get_var('kode_supp',trim($ri->fields['kode_supp'])),true,false,0,'class="textbox"'),
	));
		//$base->db->debug = true;
		$keyw = strtoupper($this->get_var('keyw',''));
		$sql = " SELECT b.nomorpr_d,a.kode_brg_asli,a.kode_brg,a.nama_brg,b.satuan as kode_satuan,
				a.harga_beli,a.harga_dasar,b.jumlah,b.jumlah_app,b.jumlah_order_po,c.nomorpr,b.apidd,
				b.kode_supp_app FROM mst_barang a,approval_proses_d b,approval_proses c
				where a.kode_brg=b.kode_brg and b.apid=c.apid and b.jumlah_app>jumlah_order_po and 
				b.apidd_app_type='4a' and c.is_proccesed_all='t'  ";
		if ($urgent!='' and $reguler!=''){ $sql.=" and (status_item=1 or status_item=2) ";
			$vcu='checked="checked"';
			$vcr='checked="checked"';}
		elseif ($urgent!=''){$sql.=" and status_item=1";$vcu='checked="checked"';}
		elseif ($reguler!=''){$sql.=" and status_item=2";$vcr='checked="checked"';}
		$sql.="	and b.is_proccesed='t' and UPPER(a.nama_brg) LIKE '%%{$keyw}%%' and trim(kode_supp_app) like '%%{$kode_supp_app}%%' 
			ORDER BY b.kode_supp_app,kode_brg_asli,nomorpr";
		$tpl->assign(array(
			'VCU'=>$vcu,
			'VCR'=>$vcr,
		));
			
		$p = new TeraNavbar($base);
    	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    	$l= "";
    	$links = $p->getlinks("all","on");

    if(!$rs->EOF)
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
    {
      $tpl->assign('row','');
    }
	$i=0;
    while (!$rs->EOF)
    {
		  $nm_brg = $rs->fields['nama_brg'];
		  $tpl->AssignDynamic('row', array(
			'VKODEBRG' 	=> $rs->fields['kode_brg'],
			'VKODEASLI' => $rs->fields['kode_brg_asli'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VNAMABRG' 	=> $nm_brg ,
			'VKODEBRGASLI' 	=> $rs->fields['kode_brg_asli'],
			'VKODE' 	=> $rs->fields['kode_brg_asli'],
			'VKODES'	=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'",
			'VITEM' 	=> $nm_brg ,
			'VSAT'  	=> $rs->fields['kode_satuan'],
			'VQTY'  	=> $rs->fields['jumlah_app']-$rs->fields['jumlah_order_po'],
			'VNO'		=> $i++,
			'VNOPR'		=> $rs->fields['nomorpr_d'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VAPIDD'	=> $rs->fields['apidd'],
			'VSUPPNAME'=> $base->dbGetOne("select nama_supp from mst_supplier where (kode_supp)='{$rs->fields['kode_supp_app']}'"),
		  ));
		  $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

function sub_create_po($base)
  {  	
  	
	
	$tpl = $base->_get_tpl('pharmacy_depot_pengadaan_edit.html');
	$tpl->defineDynamicBlock('row');
	$dp=new Dateparse;
	$kode_brg=$this->get_var(kode_brg);
	$jml=$this->get_var(jml);
	$jml_order=$this->get_var(jml_order);
	$kode_sat=$this->get_var(kodesat);
	$kode_brg_asli=$this->get_var(kode_brg_asli);
	$nama_brg=$this->get_var(nama_brg);
	$kodesupp_new=$this->get_var(kode_supp);
	
	
	$_SESSION['frmmain']=$this->P;
	if ($this->get_var(status)=='add')
		{
			$_SESSION['barangpo'][$kode_brg]['kode_brg']=$kode_brg;
			$_SESSION['barangpo'][$kode_brg]['kode_brg_asli']=$kode_brg_asli;
			$_SESSION['barangpo'][$kode_brg]['nama_brg']=$nama_brg;
			$_SESSION['barangpo'][$kode_brg]['jml']=$jml;
			$_SESSION['barangpo'][$kode_brg]['jml_order']=$jml_order;
			$_SESSION['barangpo'][$kode_brg]['kodesat']=$kode_sat;
			$_SESSION['barangpo'][$kode_brg]['harga']=$this->get_var(harga);
			$_SESSION['barangpo'][$kode_brg]['apidd']=$this->get_var(apidd);
			$_SESSION['barangpo'][$kode_brg]['nomorpr_d']=$this->get_var(nomorpr_d);
			$_SESSION['barangpo']['kode_supp']=$this->get_var(kode_supp);
		}	
	else
	{
		if($kode_brg[1]!=''){unset($_SESSION['barangpo'][$kode_brg]);}
	}
	
	
	$i=1; $totalnya=0;
	$xx='f';
	foreach($_SESSION['barangpo'] as $k => $v)
		{
		 if (is_array($_SESSION['barangpo'][$k]))  
				{
				
					foreach($_SESSION['barangpo'][$k] as $kk => $vv)
						{
						$xx='t';
						$tpl->assignDynamic('row', array(
							'VNORM'		=>$i,
							'VKODEASLI'	=>$_SESSION['barangpo'][$k]['kode_brg_asli'],
							'VITEM'	=>$_SESSION['barangpo'][$k]['nama_brg'],
							'VKODE'	=>$_SESSION['barangpo'][$k]['kode_brg'],
							'VKSAT'	=>$_SESSION['barangpo'][$k]['kodesat'],
							'VBYK'	=>$_SESSION['barangpo'][$k]['jml_order'],
							'VHARGA'	=>$_SESSION['barangpo'][$k]['harga'],
							'VSUBTOT'	=>$_SESSION['barangpo'][$k]['harga']*$_SESSION['barangpo'][$k]['jml_order'],
							'VREMOVE'=>'<input type="button" name="removeitem" value="remove" class="buttons" onclick="remove_item('."'".$_SESSION['barangpo'][$k]['kode_brg']."'".');">',
							'VAPIDD'	=>$_SESSION['barangpo'][$k]['apidd'],
							'VNOPRD'	=>$_SESSION['barangpo'][$k]['nomorpr_d'],
							));
						
						}
						$totalnya=$totalnya+$_SESSION['barangpo'][$k]['harga']*$_SESSION['barangpo'][$k]['jml_order']	;
						$i++;
						$tpl->parseConcatDynamic('row');
				}	
		}
	if($xx=='f'){$tpl->assign('row','');}
	$header = 'Add';

	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	
	$tgl = explode(' ',$ri->fields['tgl_spbgb']);
	$tgl = explode('-',$tgl[0]);
	$dd = ($tgl[2]=='')?date('d'):$tgl[2];
	$mm = ($tgl[1]=='')?date('m'):$tgl[1];
	$yy = ($tgl[0]=='')?date('Y'):$tgl[0];
    $d = $this->get_var('d',$dd);
    $m = $this->get_var('m',$mm);
    $y = $this->get_var('y',$yy);
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-1,date('Y')+1);	
	$i=$i-1;
	
	$tpl->assign(array(
		'LIST'		=>	$header."&nbsp;".''.$base->getLang('Pengadaan').'',
		'TGL_PO'	=>	$base->getLang('Tanggal PO'),
		'RUANG'		=>	$base->getLang('Ruangan'),
		'SUPP'		=>	'Supplier',
		'VSUPP'		=>	$rp->getMenu2('kode_supp', $_SESSION['barangpo']['kode_supp'],true,false,0,'class="textbox"'),
		'KET'		=>	$base->getLang('Keterangan'),
		'VKET'		=>	$this->get_var('keterangan',$ri->fields['keterangan']),
		'Kode_Item'	=>$base->getLang('Kode Item'),
		'Nama_Item'=>$base->getLang('Nama Item'),
		'Jml.Pesan_Ruangan'=>$base->getLang('Jml.Pesan'),
		'Kode_Satuan'=>$base->getLang('Kode Satuan'),
		'Jml.Pesan'=>$base->getLang('Jml.Pesan'),
		'Pesan Item'=>$base->getLang('Pesan Item'),
		'Harga'=>$base->getLang('Harga'),
		'Sub_Total'=>$base->getLang('Sub Total'),
		'NONE'		=>	$none,
		'D'         =>  $optd,
      	'M'         =>  $optm,
      	'Y'         =>  $opty,
		'SID'		=>	MYSID,
		'VROW'		=>	$i,
		'VTOTAL'	=>$totalnya,
		'VTGL'		=>'',//$totalnya,
		'Create_PO'=>'<input type="submit" name="btnpesan" value=" Create PO " class="buttons" {VDIS}  />',
		'POID'		=>$this->P['po_id'],
		'KODEPO'	=>$this->P['kodepo'],
		'VVIN'		=>$this->P['vendor_invoice'],
		'VVQN'		=>$this->P['vendor_quotation'],
		'VTERM'		=>$this->P['term'],
		'VPROJ'		=>$this->P['project_code'],
	));	

	$this->tpl = $tpl;
  }	
  
function  sub_print_po($base)
{
	$tpl = $base->_get_tpl('print_po.html');
	$this->info_rs($base, $tpl);
	$tpl->defineDynamicBlock('row');
	$dp=new Dateparse;
	$kode_po=$this->get_var(kode_po);	
	
	$sql="select a.*,b.kode_brg,b.harga_satuan,
			b.kode_satuan,b.banyak,b.subtot,c.nama_brg,d.nama_supp,d.kontak_person,d.fax,d.tlp 
			from spb_gudang_besar a,spb_gudang_besar_d b,mst_barang c,mst_supplier d
			where a.po_id=b.po_id and b.kode_brg=c.kode_brg and a.kode_supp=d.kode_supp and a.po_id='{$kode_po}'";
	$rs=$base->dbquery($sql);
	
		$tpl->assign(array(
			'VKET'	=>$rs->fields['keterangan'],
			'VPO'	=>$rs->fields['kode_spbgb'],
			'VSUPP'	=>$rs->fields['nama_supp'],
			'VRS'	=>$base->dbGetone("select data from configs where confname='company_name'"),
			'VALM'	=>$base->dbGetone("select data from configs where confname='company_address'"),
			'VTLP'	=>$base->dbGetone("select data from configs where confname='company_phone'"),
			'VORDERNAME'=>$rs->fields['petugas_peminta'],
			'VKON'=>$rs->fields['kontak_person'],
			'VFAX'=>$rs->fields['fax'],
			'VTLPS'=>$rs->fields['tlp'],
			'VDATE'=>$dp->dbtstamp2string($rs->fields['tgl_spbgb']),
			'VVIN'	=>$rs->fields['vendor_invoice'],
			'VVQN'	=>$rs->fields['vendor_quotation'],
			'VTERM'	=>$rs->fields['term'],
			'VPROJ'	=>$rs->fields['project_code'],
			'VREQDATE'=>$dp->dbtstamp2string($rs->fields['request_ddate']),
			'VTOTALL'	=>$this->format_money($base,$rs->fields['total']),
			'SID'	=>MYSID,
			//{PRINTABLE}
			//'VORDERNAME'=>$base->dbGetone("select name_real from person where pid='{$rs->fields['create_id']}'"),
		));
	

	
		$i=1;
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNO'		=>$i++,
				'VDESC'		=>$rs->fields['nama_brg'],
				'VQTY'		=>$rs->fields['banyak'],
				'VPRICE'	=>$this->format_money($base,$rs->fields['harga_satuan']),
				'VTOT'		=>$this->format_money($base,$rs->fields['subtot']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->Movenext();
		}
		
	
	$this->tpl = $tpl;
} 
	/*=====================END AKIM======================*/
	
	/* ------------------------ Haekal ---------------------------- */
	/* -- Pengeluaran Obat Berdasarkan Perioda, Obat dan Ruangan -- */
	function sub_medicine_stock_out_report($base)
	{		
		$tpl = $base->_get_tpl('medicine_stock_out_report.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$vmulai = $this->get_var('start_date', date('d-m-Y'));		
		$vtmulai = explode('-', $vmulai);
		$vtmulai = $vtmulai[2].'-'.$vtmulai[1].'-'.$vtmulai[0];	
			
		$vakhir = $this->get_var('finish_date', date('d-m-Y'));		
		$vtakhir = explode('-', $vakhir);
		$vtakhir = $vtakhir[2].'-'.$vtakhir[1].'-'.$vtakhir[0];	
			
		$kode_brg = $this->get_var('kode_brg', null);
		$kode_otoritas_d = $this->get_var('kode_otoritas_d');
        if($_SESSION['userdata']->ruang!='')
          $kode_otoritas_d = $this->get_var('kode_otoritas_d', $_SESSION['userdata']->ruang);
		  
		$sql = 'SELECT kode_otoritas_d, otoritas_d FROM mst_otoritas_d '.
               'WHERE kode_otoritas = 2 ORDER BY otoritas_d';
        $res = $base->dbQuery($sql);

        // Create an combo box for list of available ruangan.
        $indCmbRuangan = str_repeat(' ', 14);
        $cmbRuangan = '';
        $ls_kode_otoritas_d = array();
       // $ls_kode_otoritas_d['all'] = 'SEMUA';
        #$ls_kode_otoritas_d['gk'] = 'GUDANG KECIL SAJA';
        while(!$res->EOF) {
            $ls_kode_otoritas_d[$res->fields['kode_otoritas_d']] =
            $res->fields['otoritas_d'];
            $res->moveNext();
        }
		
		$cmbRuangan = '<select name="kode_otoritas_d" class="textbox">'."\n";
        foreach ($ls_kode_otoritas_d as $value => $text) {
            $selected = $value == $kode_otoritas_d ? ' selected' : '';
            $cmbRuangan .= $indCmbRuangan . '  ' .
                           sprintf('<option value="%s"%s>%s</option>'."\n",
                                   $value, $selected, $text);
        }
        $cmbRuangan .= $indCmbRuangan . '</select>';
		
		if($kode_brg!='')
		{			
			$none = 'none';
			$vnama_item = $base->getLang('Obat dan Alat Kesehatan').' : '.$base->dbGetOne("SELECT myconcats(kode_brg_asli, myconcats(' - ', nama_brg)) FROM mst_barang WHERE kode_brg_asli='".$kode_brg."'");
			$sql_order = " ORDER BY a.noreg DESC";
		}
		else
		{			
			$none = '';
			$vnama_item = '';
			$sql_order = " ORDER BY LOWER(b.nama_barang)";
		}
		
		$sql = "SELECT f.pid, a.noreg, a.tanggal, a.nama_pasien, c.otoritas_d, get_doctor_name(a.kode_dr) as doctor
					   , b.kode_brg, b.nama_barang, b.kode_satuan, b.banyak, d.name_real as pegawai
					   , (SELECT g.kode_brg_asli FROM mst_barang g WHERE g.kode_brg=b.kode_brg) as kode_brg_asli  
				FROM transaksi a
					 JOIN transaksi_d b ON b.kode_trans=a.kode_trans
					 JOIN mst_otoritas_d c ON c.kode_otoritas_d=a.kode_gk
					 JOIN person d ON d.pid=a.create_id
					 LEFT JOIN regpatient f ON f.regpid=a.noreg 
				WHERE DATE(a.tanggal) BETWEEN DATE('".$vtmulai."') AND DATE('".$vtakhir."')
					  $addsql
				";
		$sql .= ($kode_otoritas_d!='') ? " AND a.kode_gk=".$kode_otoritas_d : "";
		$sql .= ($kode_brg!='') ? " AND b.kode_brg=(SELECT kode_brg FROM mst_barang e WHERE e.kode_brg_asli='".$kode_brg."')" : "";
		$sql .= $sql_order;
		$rs = $base->dbQuery($sql);	
		#echo '<pre>'.$sql.'</pre>';	
		if($rs->EOF)
		{
			$tpl->assign('row', '');
		}
		else
		{
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VRM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'VNo'		=>	$this->get_admit_id($rs->fields['noreg']),
					'VNama'		=>	$rs->fields['nama_pasien'],
					'VDept'		=>	$rs->fields['otoritas_d'],
					'VDokter'	=>	$rs->fields['doctor'],
					'VObat'		=>	$rs->fields['nama_barang'],
					'VSatuan'	=>	$rs->fields['kode_satuan'],
					'VJumlah'	=>	intval($rs->fields['banyak']),
					'VUser'		=>	$rs->fields['pegawai'],
					'VTgl'		=>	$dp->dbtstamp2stringlong($rs->fields['tanggal']),
					'VKode'		=>	$rs->fields['kode_brg_asli'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			// static
			'MULAI'				=>	$base->getLang('Mulai'),
			'AKHIR'				=>	$base->getLang('Akhir'),
			'KODE_ITEM'			=>	$base->getLang('Kode Item'),
			'RUANGAN'			=>	$base->getLang('Ruangan'),
			'Pengeluaran Obat'	=>	$base->getLang('Pengeluaran Obat'),	
			'No. Reg'			=>	$base->getLang('No.Reg'),
			'Nama'				=>	$base->getLang('Nama'),
			'Dept'				=>	$base->getLang('Departemen'),
			'Dokter'			=>	$base->getLang('Dokter'),
			'Obat'				=>	$base->getLang('Obat'),
			'Satuan'			=>	$base->getLang('Satuan'),
			'Jumlah'			=>	$base->getLang('Jumlah'),
			'User'				=>	$base->getLang('User'),
			'Cari'				=>	$base->getLang('Cari'),
			'Tanggal'			=>	$base->getLang('Tanggal'),
			'No. RM'			=>	$base->getLang('No. RM'),			
			
			// dynamic
			'VMULAI'			=>	$vmulai,
			'VAKHIR'			=>	$vakhir,
			'VKODE_BRG'			=>	$kode_brg,
			'COMBO_RUANGAN'		=>	$cmbRuangan,	
			'VPERIODE'			=>	$vperiode,
			'VNAMA_ITEM'		=>	$vnama_item,
			'VPERIODE'			=>	'('.$dp->dbtstamp2string($vtmulai).' - '.$dp->dbtstamp2string($vtakhir).')',
			'none'				=>	$none,
			'VNAMA_ITEM'		=>	$vnama_item,					
			));
		$this->tpl = $tpl;
	}
	/* ------------------------ Haekal ---------------------------- */
	
	//report golongan obat (untuk narkotika)
	
		
	function sub_special_report($base)
	{		
		$tpl = $base->_get_tpl('report_pharmacy_special.html');
		$is_excel = $this->get_var('is_excel');
		$is_gol = $this->get_var('kodegol','');
		$this->info_rs($base, $tpl);
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=pharmacy_special_report.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$disp = 'none';
		}
		else
		{
			$disp = '';
		}
		
		 
		$tpl->defineDynamicBlock('row');
		
		$sqlgolongan = "select a.golongan as name,a.kode_golongan as kodegol from mst_golongan a";
		$gol = $base -> dbQuery($sqlgolongan);
		$golongan = $gol -> getMenu2('kodegol',$this ->get_var('kodegol'),true,false,0,'class="textbox"');
			
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);				
		
		$d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',date('d')));
    	$m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',date('m')));
    	$y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',date('Y')),date('Y')-1,date('Y')+1);
		$d2 = $dp->get_combo_option_date($d22=$this->get_var('d2',date('d')));
    	$m2 = $dp->get_combo_option_month($m22=$this->get_var('m2',date('m')));
    	$y2 = $dp->get_combo_option_year($y22=$this->get_var('y2',date('Y')),date('Y')-1,date('Y')+1);
		$tgl1=$y11.'-'.$m11.'-'.$d11;
		$tgl2=$y22.'-'.$m22.'-'.$d22;
		
		if($is_gol != '')
		{
			//$golid = " where a.kode_golbrg = '" . $is_gol ."' and a.kode_brg='OBT00729'";
			$golid = " where a.kode_golbrg = '" . $is_gol ."'";
		}
		else
		{
			//$golid = " where a.kode_golbrg = '0006' and (a.kode_brg='OBT00729' or a.kode_brg='OBT00726') ";
			$golid = " where a.kode_golbrg = '0006'";
		}	
		$sql = "select  a.kode_brg, a.nama_brg,a.kode_satuan
				from mst_barang a 
				$golid 
				";
		$rs = $base->dbQuery($sql);
		
				
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$i = 1;
			while(!$rs->EOF) 
			{
			
				$awal = 0;
				$masuk = 0;
				$opsingel = 0;
				$opresep =0;
				$ipsingel = 0;
				$ipresep = 0;
				$totkel = 0;
				$saldo = 0;
				$tottran = 0;
				
				$stocmasuk = "select sum(a.jumlah_terima) as jumlah_terima from stok_gudang_kecil a where a.kode_brg = '".$rs->fields['kode_brg'] ."'
							  and date(a.tgl_stok) >= '$tgl1' AND date(a.tgl_stok) <= '$tgl2'";
				
				$rsma = $base->dbQuery($stocmasuk);
				$masuk = $masuk + $rsma->fields['jumlah_terima'];
				
				$opsingel = "select sum(b.banyak) as banyak from transaksi a,transaksi_d b where a.kode_trans = b.kode_trans
							 AND a.kode_gk = '3' and b.kode_brg = '".$rs->fields['kode_brg'] ."' and date(a.tgl_resep) between  '$tgl1' 
							and '$tgl2' and (a.asal_pasien ='RAWAT JALAN' or a.asal_pasien ='OTC')";
				$rsopsingel = $base->dbQuery($opsingel);
				$opsingel = $opsingel + $rsopsingel->fields['banyak'];
				
				$opresep = "select sum(b.banyak) as banyakresep from transaksi a,transaksi_puyer_d b where a.kode_trans = b.kode_trans
							 AND a.kode_gk = '3' and b.kode_brg = '".$rs->fields['kode_brg'] ."' and date(a.tgl_resep) between  '$tgl1' 
							and '$tgl2' and (a.asal_pasien ='RAWAT JALAN' or a.asal_pasien ='OTC')";
				$rsopresep = $base->dbQuery($opresep);
				$opresep = $opresep + $rsopresep->fields['banyakresep'];
				
				$ipsingel = "select sum(b.banyak) as banyak from transaksi a,transaksi_d b where a.kode_trans = b.kode_trans
							 AND a.kode_gk = '3'and b.kode_brg = '".$rs->fields['kode_brg'] ."' and date(a.tgl_resep) between  '$tgl1' 
							and '$tgl2' and a.asal_pasien ='RAWAT INAP'";
				$rsipsingel = $base->dbQuery($ipsingel);
				$ipsingel =$ipsingel+$rsipsingel->fields['banyak'];
				
				$ipresep = "select sum(b.banyak) as banyakresep from transaksi a,transaksi_puyer_d b where a.kode_trans = b.kode_trans
							 AND a.kode_gk = '3' and b.kode_brg = '".$rs->fields['kode_brg'] ."' and date(a.tgl_resep) between  '$tgl1' 
							and '$tgl2' and a.asal_pasien ='RAWAT INAP'";
				$rsipresep = $base->dbQuery($ipresep);
				$ipresep = $ipresep+ $rsipresep->fields['banyakresep'];
				
				 $sql1 = "
     SELECT x.kode_brg,x.nama_brg,SUM(x.jml) AS jml 
    FROM
    (
    ( --out
	
	SELECT b.kode_brg,b.nama_brg,SUM(-1*a.banyak) AS jml FROM transaksi aa, transaksi_d  a, mst_barang b 
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg  
	AND aa.kode_gk = '3'
	and a.kode_brg = '".$rs->fields['kode_brg'] ."' 
    AND DATE(aa.tanggal)< DATE('$tgl1')
      GROUP BY b.kode_brg,b.nama_brg 
    UNION ALL
    SELECT b.kode_brg,b.nama_brg,SUM(-1*a.banyak) AS jml 
   FROM transaksi aa, transaksi_puyer_d  a , mst_barang b 
    WHERE
    aa.kode_trans = a.kode_trans AND
    a.kode_brg=b.kode_brg  
	and a.kode_brg = '".$rs->fields['kode_brg'] ."' 
    AND DATE(aa.tanggal)< DATE('$tgl1')
	AND aa.kode_gk = '3'
    GROUP BY b.kode_brg,b.nama_brg ,b.hargaratarata
    )
    UNION ALL --adjusment
    (
    SELECT b.kode_brg,b.nama_brg,SUM(a.adjusment) AS jml FROM adjusment_gk  a, mst_barang b 
    WHERE
    a.kode_brg=b.kode_brg  
    AND DATE(a.tgl_adj)< DATE('$tgl1')
    AND a.isold='f'
	AND a.kode_gk = '3'
	and a.kode_brg = '".$rs->fields['kode_brg'] ."'
    GROUP BY b.kode_brg,b.nama_brg ,b.hargaratarata
    )
    UNION ALL --input
    (
    SELECT b.kode_brg,b.nama_brg,SUM(a.jumlah_terima) AS jml FROM stok_gudang_kecil a, mst_barang b 
    WHERE a.kode_brg=b.kode_brg  
    AND DATE(a.tgl_stok) < DATE('$tgl1')
    AND a.asal_barang IN (0,1,5,6,7,12,10)  
    AND a.jumlah_terima<>0
	AND a.kode_gk = '3'
	and a.kode_brg = '".$rs->fields['kode_brg'] ."'
    GROUP BY b.kode_brg,b.nama_brg 
    )
    UNION ALL --labrad
    (
    SELECT b.kode_brg,b.nama_brg,SUM(a.log_jumlah*-1) AS jml 
    FROM log_lab_rad a
    LEFT JOIN bill_patient_row f ON (a.llrid=f.bill_id AND f.bphid=39), mst_barang b 
    WHERE a.kode_brg=b.kode_brg and a.kode_brg = '".$rs->fields['kode_brg'] ."' 
    AND DATE(a.log_time) < DATE('$tgl1')
     GROUP BY b.kode_brg,b.nama_brg ,b.hargaratarata
    )
	UNION ALL --transfer
    (
  	 select c.kode_brg,c.nama_brg, sum(b.banyak*-1) as jml from transfer_obat a, transfer_obat_d b,mst_barang c
	where   a.toid = b.toid and b.kode_brg = '".$rs->fields['kode_brg'] ."' and 
	a.kode_gk_asal = '3' and  DATE(a.tgl_transfer) < DATE('$tgl1')
	and b.kode_brg = c.kode_brg
     GROUP BY c.kode_brg,c.nama_brg ,c.hargaratarata
    )
    ) x, mst_barang y
    WHERE x.kode_brg=y.kode_brg
	and y.kode_brg = '".$rs->fields['kode_brg'] ."'
    GROUP BY x.kode_brg,x.nama_brg  ";


				$sql0 = "SELECT b.kode_brg,b.nama_brg
				  FROM mst_barang b
				  WHERE b.kode_brg='".$rs->fields['kode_brg'] ."'";


 
    			$sqlawal = "SELECT SUM(COALESCE(b.jml,0)) AS jml  	FROM ($sql0) a 	 LEFT JOIN ($sql1) b ON (a.kode_brg=b.kode_brg) ";
			
				
			 	//$base->db->debug = true; //sebelum query
				$rsawal = $base->dbQuery($sqlawal);
				//$base->db->debug = false; //sesudah query
				$awal = $awal + $rsawal->fields['jml'];
	
				$sqltransfer = " select sum(b.banyak*-1) as banyak from transfer_obat a, transfer_obat_d b 
				where   a.toid = b.toid and b.kode_brg = '".$rs->fields['kode_brg'] ."' and 
				a.kode_gk_asal = '3' and  DATE(a.tgl_transfer) between DATE('$tgl1') and DATE('$tgl2')";
				
				//$base->db->debug = true; //sebelum query
				$rstransfer = $base->dbQuery($sqltransfer);
				//$base->db->debug = false; //sesudah query
				$tottran = $tottran + $rstransfer->fields['banyak'] ;
				
				$totkel =  $opsingel + $opresep + $ipsingel + $ipresep ;
				
			 	$saldo =$awal+ $masuk + $tottran - $totkel;
				
				$tpl->assignDynamic('row', array(
					'VNO'			=>	$i++,
					'VKODEOBAT'		=>	$rs->fields['kode_brg'],
					'VNAME'			=>	$rs->fields['nama_brg'],
					'VSTOCKMASUK'	=>	$masuk,
					'VOPSINGEL'		=>	$opsingel ,
					'VOPRACIKAN'	=>	$opresep,
					'VIPSINGEL'		=>  $ipsingel,
					'VIPRACIKAN'	=>  $ipresep,
					'VTOTALKELUAR'	=>	$totkel,
					'VSTOCKAWAL'	=>	$awal,
					'VSALDO'		=>	$saldo,
					'VTRANSFER'		=>  $tottran,
					'VSATUAN'		=> 	$rs->fields['kode_satuan'],
				));
				
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
	
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=pharmacy_print&cmd=special_report&d1='.$this->get_var('d1').'&m1='.$this->get_var('m1').'&y1='.$this->get_var('y1').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&kodegol='.$this->get_var('kodegol').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'PERIODA'		=>	$base->getLang('Perioda'),
			'KODEOBAT'		=>	$base->getLang('Kode Obat'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'SATUAN'		=>	$base->getLang('Satuan'),
			'NAME'			=>	$base->getLang('Nama'),
			'STOCKAWAL'		=>	$base->getLang('Stock Awal'),
			'STOCKMASUK'	=>	$base->getLang('Stock MAsuk'),
			'Tutup'			=>	$base->getLang('Tutup'),
			'GOLONGAN'		=>  $base->getLang('Golongan'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'DISP'			=>  $disp,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
			'VGOLONGAN'		=>  $golongan,
			'D1'			=> $d1,
			'M1'			=>$m1,
			'Y1'			=>$y1,
			'D2'			=>$d2,
			'M2'			=>$m2,

			'Y2'			=>$y2,

		));
		
		$this->tpl=$tpl;	
	}
	
	//---report closing
	function sub_monthly_closing($base)
	{		
		$tpl = $base->_get_tpl('report_monthly_closing.html');
		$is_excel = $this->get_var('is_excel');
		$is_kel = $this->get_var('kodekel','');
		$deptname = $this->get_var('kodedept');
		$kelid = "";
		$this->info_rs($base, $tpl);
		$newdb = &ADONewConnection($base->kcfg['dbtype']);
 		$newdb->Connect($base->kcfg[dbhost], $base->kcfg['dbuser'], $base->kcfg['dbpass'], 'teramedik_monthly');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=pharmacy_closing.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$disp = 'none';
		}
		else
		{
			$disp = '';
		}
		
		$tpl->defineDynamicBlock('row');
		
		$sqlkelompok = "select a.kel_brg as name,a.kel_brg as kodekel from mst_kel_brg a";
		$kel = $newdb -> Execute($sqlkelompok);
		$kelompok = $kel -> getMenu2('kodekel',$this ->get_var('kodekel'),true,false,0,'class="textbox"');
			
		$sqldept = "select a.otoritas_d as name,a.kode_otoritas_d as kodedept from mst_otoritas_d a";
		$dept = $newdb -> Execute($sqldept);
		$department = $dept -> getMenu2('kodedept',$this ->get_var('kodedept'),true,false,0,'class="textbox"');
		
		if($is_kel != '')
		{
			$kelid = " and a.kel_brg = '" . $is_kel ."'";
		
			$i = 1;
			$tqty = 0;
			$tcost =0;
			$stockgk = "select * from v_stock_status a where a.kode_gk = '$deptname' $kelid ";
			$sgk = $newdb->Execute($stockgk);
			
			$sqldname = "select a.otoritas_d as name from mst_otoritas_d a where a.kode_otoritas_d = '$deptname'";
			$dname = $newdb->Execute($sqldname);
			
			$stqty = 0;
			$stcost = 0;
			while(!$sgk->EOF) 
			{	
				$tpl->assignDynamic('row', array(
					'VNO'			=>	$i++,
					'VKODEOBAT'		=>	$sgk->fields['kode_brg_asli'],
					'VNAME'			=>	$sgk->fields['nama_brg'],
					'VSATUAN'		=>	$sgk->fields['kode_satuan'],
					'VEXPDATE'		=>	$sgk->fields['exp_date'],
					'VWACOST'		=>	$sgk->fields['rata'],
					'VQTY'			=>  $sgk->fields['jumlah'],
					'VTOTALCOST'	=>  $sgk->fields['jumlah'] * $sgk->fields['rata'],
					'VREORDERLEVEL'	=>	$sgk->fields['minfm'],
					'VREORDERQTY'	=>	$sgk->fields['min_stok'],
				));
				
				$stqty = $stqty +  $sgk->fields['jumlah'];
				$stcost = $stcost + ( $sgk->fields['jumlah'] * $sgk->fields['rata']);
				
				$tpl->parseConcatDynamic('row');
				$sgk->moveNext();
	
			}
			$tqty = $tqty + $stqty;
			$tcost = $tcost + $stcost;
		}
		else
		{
			$tpl->assign('row','');
			 
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=pharmacy_print&cmd=monthly_closing&kodekel='.$this->get_var('kodekel').'&kodedept='.$this->get_var('kodedept').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'TOTAL'			=>	$base->getLang('Total'),
			'KODEOBAT'		=>	$base->getLang('Kode Obat'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'SATUAN'		=>	$base->getLang('Satuan'),
			'NAME'			=>	$base->getLang('Nama'),
			'SUB_TOTAL'		=>	$base->getLang('Sub Total'),
			'DEPARTMENT'	=>	$base->getLang('Department'),
			'Tutup'			=>	$base->getLang('Tutup'),
			'KELOMPOK_BARANG'=>  $base->getLang('Kelompok Barang'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'DISP'			=>  $disp,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
			'VKELBARANG'	=>  $kelompok,
			'VSDEPARTMENT'	=> 	$department,
			'VTQTY'			=> 	$tqty ,
			'VTTOTALCOST'	=>	$tcost,
			'VDEPARTMENT'	=>	$dname->fields['name'],
			'VSTQTY'		=>	$stqty ,
			'VSTTOTALCOST'	=>	$stcost,
			'DISP'			=>  $disp,
		));
		
		$newdb->Close( );
		$this->tpl=$tpl;
	}
}

?>
