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
		
		if($this->get_var('mod')=='room_depot')
			#$tpl->assign('IMG','images/medical_depot_flow.png');
			$tpl->assign('IMG','depo');
		else
			//$tpl->assign('IMG','images/gudang_farmasi_flow.png');
			#$tpl->assign('IMG','images/mod_gudang.png');
			$tpl->assign('IMG','Gudang');
    
		$this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu medical_depot module **/
  function sub_medical_depot_menu($base)/*{{{*/
  {
    loadclass('modules.pharmacy');
    $app = new pharmacy($base,'_dummy');
    $app->sub_pharmacy_menu($base);
    $this->tpl =& $app->tpl;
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
  $ppn0 = $ri->fields['ppn'];
	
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
						   , b.banyak, b.kode_spbgb_d,c.kode_brg as kode_brg_asli,b.subtot,a.total,b.apidd,a.kode_spbgb,b.discount_rp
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
								'VKODEASLI'	=>	$rs->fields['kode_brg'],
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
								$_SESSION['barangpo'][$rs->fields['kode_brg']]['kode_brg_asli']=$rs->fields['kode_brg'];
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
		'VTOTAL'	=>$totalnya+$ppn0,
    'MYPPN' => $ppn0,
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
	$sqm = "SELECT satuan,kode_satuan FROM mst_satuan order by satuan";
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

    $sqm = "SELECT satuan,kode_satuan FROM mst_satuan ORDER BY satuan";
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

    $sql = "SELECT satuan,kode_satuan FROM mst_satuan order by satuan";
    $rs  = $base->dbquery($sql);
    $ttpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
	
	$tpl->assign('DETAIL',$ttpl,'template');
  }
  
  function sub_act_terima_pengadaan($base)
  {
  	//$base->db->debug = true;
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
  
  function sub_pesan_rev($base)/*{{{*/
  {
      $tpl = $base->_get_tpl('pharmacy_depot_pesan_rev.html');
      $tpl->defineDynamicBlock('row');
      
      //if($_SESSION['userdata']->pid ==1)$base->db->debug = true;
      $from = $this->get_var('from');
	if(in_array($from, array('depo', 'apotek'))) {
      	$find_gudang = $base->dbQuery("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
  
      	$authorized_gudang = implode(",", unserialize($find_gudang->fields['gudang']));
      	if($authorized_gudang == "") {
      		$authorized_gudang = "-999999";
      	}

      	/*$outstanding_unconfirm = $base->dbGetone("SELECT COUNT(a.kode_brg) as total
                    FROM gl_transdetail a
             LEFT JOIN (
              select g.other_code, g.kode_brg, g.trans_date, g.create_id
              from gl_transdetail g 
              where g.other_code IS NOT NULL AND g.gttid=52 AND g.vol<0 AND g.kode_gk=-3
              group by  g.other_code, g.kode_brg, g.trans_date, g.create_id
             ) gg ON (a.gltid::TEXT=gg.other_code AND gg.kode_brg=a.kode_brg)
                         LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN person xy ON xy.pid=gg.create_id
                         LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b, person e, gl_trans f
                    WHERE a.vol<0
                         AND a.gttid=52 AND (a.gttid_sub_type<>'yes' OR a.gttid_sub_type IS NULL)
                         AND a.kode_brg=b.kode_brg
                         AND a.modify_id=e.pid AND a.gltid = f.gltid 
                          AND a.subid IN ({$authorized_gudang}) AND a.other_value=0  AND a.kode_gk<>-3
                        
                    GROUP BY f.description,a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, a.other_reff_code, a.reff_kode_gk,b.kel_brg,a.other_value
                    ORDER BY a.trans_date DESC, b.nama_brg");
      	// echo '<script>alert("");</script>';
      	if($outstanding_unconfirm != "" || $outstanding_unconfirm > 0) {
      		echo '<script>alert("Masih Ada Distribusi Yang Belum Dikonfirmasi, Proses Tambah Baru Tetap Dapat Dilanjutkan..");</script>';
	}*/
      }


      if($from=='apotek')
      {
      	  $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
          $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
          $_gudang_person_in = implode(',', $_gudang_person_arr);
            
          if($_SESSION['userdata']->pid == 1) // admin
             $_addsql = "";
          else
             $_addsql = ($_gudang_person_in != '') ? " AND kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2";
      			  
          $sql_ruang  = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_apotek='1' AND kode_otoritas_d NOT IN ('-3','-2') {$_addsql} ORDER BY otoritas_d";
          $rs_ruang   = $base->dbQuery($sql_ruang);
          $sql_tujuan = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE 1=1 AND kode_otoritas  IN (1)--(is_farmasi='t' or kode_otoritas_d = 2) AND kode_otoritas_d NOT IN ('-3','-2') ORDER BY otoritas_d";
          $rs_tujuan  = $base->dbQuery($sql_tujuan);
          $vmod       = 'apotek_pharmacy_depot';
          $title      = ' [Farmasi]';
      }
      elseif($from=='depo')
      {
          $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
          $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
          $_gudang_person_in = implode(',', $_gudang_person_arr);
            
          if($_SESSION['userdata']->pid == 1) // admin
             $_addsql = "";
          else
             $_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 
          
          $sql_ruang = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a 
                 WHERE 1=1 AND kode_otoritas_d NOT IN ('-3','-2') {$_addsql} order by otoritas_d asc ";
              
          //$sql_ruang  = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d";
          $rs_ruang   = $base->dbQuery($sql_ruang);
      //    $sql_tujuan = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_farmasi='t' OR is_apotek='1' ORDER BY otoritas_d";
     	  $sql_tujuan = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE 1=1
      					 --((kode_otoritas = 2 AND is_apotek = '1') OR (kode_otoritas_d = 2) OR kode_otoritas_d=1 or kode_otoritas_d = 82)
      					 --AND kode_otoritas_d NOT IN ('-3','-2')
      					 AND kode_otoritas  IN (1)
      					 ORDER BY otoritas_d";
        	
          $rs_tujuan  = $base->dbQuery($sql_tujuan);
          $vmod       = 'room_depot';
          $title      = ' [DEPO]';
      }
      else
      {
      	  $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
          $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
          $_gudang_person_in = implode(',', $_gudang_person_arr);
            
          if($_SESSION['userdata']->pid == 1) // admin
             $_addsql = "";
          else
             $_addsql = ($_gudang_person_in != '') ? " AND kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2";


          $sql_ruang = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE 1=1 AND kode_otoritas_d NOT IN ('-3','-2') {$_addsql} order by otoritas_d";
          $rs_ruang  = $base->dbQuery($sql_ruang);
          $sql_tujuan = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE 1=1 AND kode_otoritas  IN (1)--((is_farmasi='t' OR is_apotek='1') OR kode_otoritas_d IN (2,82)) AND kode_otoritas_d NOT IN ('-3','-2') ORDER BY otoritas_d";
          $rs_tujuan  = $base->dbQuery($sql_tujuan);
          $vmod      = 'pharmacy_depot';
          $title     = '';
      }
      
      
      $tpl->assign('row','');
      
      $tpl->assign(array(
            'LIST'        => $base->getLang('Permintaan Barang'),
            'TGL'         => $base->getLang('Tanggal'),
			'VRUANG'      => $rs_ruang->getMenu2('kode_gk', $rs->fields['kode_otoritas_d'],true,false,0,'class="textbox" id="kode_gk"'),  
            'VTUJUAN'     => $rs_tujuan->getMenu2('kode_gk_tujuan', $rs->fields['kode_otoritas_d'],true,false,0,'class="textbox" id="kode_gk_tujuan"'),
			'KET'         => $base->getLang('Keterangan'),
            'VTGL_AMPRAH' => date('d-m-Y'),
            'Pesan Item'  => $base->getLang('Pesan Item'),
            'Pilih Item'  => $base->getLang('Pilih Item'),
            'Pilih dari daftar minimum stok' => $base->getLang('Pilih Dari Minimum Stok'),
            'Kode Item'   => $base->getLang('Kode Item'),
            'Nama Item'   => $base->getLang('Nama Item'),
            'Jumlah'      => $base->getLang('Jumlah'),
            'Satuan'      => $base->getLang('Satuan'),  
            'TUJUAN'      => $base->getLang('Gudang Yang Diminta'),
            'ASAL'        => $base->getLang('Gudang Peminta'),
			'TIPEORDER'   => $base->getLang('Kelompok Barang'),
            'Note'        => $base->getLang('Keterangan'),
            'Back'        => $base->getLang('Kembali'),  
            'VMOD'        => $vmod,
			'VFROM'       => $from,
            'SID'         => MYSID
      ));
      $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_pesan($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('pharmacy_depot_pesan.html');
		$tpl->defineDynamicBlock('row');
		$errmsg = $this->page_msg;
		$numitem = 0;
				
		$from = $this->get_var('from');

		if($from=='depo')
			$vmod = 'room_depot';
		else
			$vmod = 'pharmacy_depot';
   
	 	$tpl->assign(array(
				'VMOD' => $vmod,
				'VFROM' => $from,
		));
		
		$kode_gk = $this->get_var('kode_gk', $_SESSION['userdata']->ruang);
		$keyw_sta = $this->get_var('keyw_sta');
				
		if($_SESSION['input_brg']['kode_gk']!='')
		{
			$kode_gk =$_SESSION['input_brg']['kode_gk'];
			$keyw_sta =$_SESSION['input_brg']['keyw_sta'];			
			unset($_SESSION['input_brg']['kode_gk']);
			unset($_SESSION['input_brg']['keyw_sta']);
			$inp_from_minstok = true;
		}
			
		// add by akim
		if($this->get_var('ordertype_nya')=='pr'){$tpl->assign(array('VCAMP'=>'','VCPR'=>'Checked="Checked"' ));}
		else{$tpl->assign(array('VCAMP'=>'Checked="Checked"','VCPR'=>'' ));}
		$amo='';$pro='';$amno='';$prno='';
		
		//==============
				
			//echo 'test awal';
//			print('<pre>');	
//			print_r($_SESSION['input_brg']);
//			print('</pre>');	
	
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')=='') && $inp_from_minstok != true)
			{
					$_SESSION['input_brg'] = array();
      		$tpl->assign('row','');
    	}
    	else
			{			
				if($inp_from_minstok != true)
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
						if ($regpid > 0)
						{
							$data['regpid']      = $regpid;
							$sqlx = "SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex 
												FROM person a,regpatient b,department c 
												WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'";
							$rs = $base->dbquery("SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex 
																		FROM person a,regpatient b,department c 
																		WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'");
							$data['nama_pasien'] = $rs->fields['nama'];
							$data['pid'] = $rs->fields['pid'];
							$data['sex'] = $rs->fields['sex'];
							if ($data['pid'] == '') 
								$errmsg .= '\\nError: '.$sqlx.' Patient not found';
						}
						$doctor_id = @intval($this->get_var('doctor_id',-1));
						if ($doctor_id > 0)
						{
							$data['doctor_id']   = $doctor_id;
							$data['nama_doctor'] = $base->dbGetOne("SELECT a.nama FROM list_dokter a WHERE a.pid='$doctor_id'");
						}

						if ($errmsg == '') 
						{//valid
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
				}
									
				//loop through session data, 
				$j = 0;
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
				if (count($_SESSION['input_brg']) == 0 || $j == 0){
					$tpl->assign('row','');
				}
		}
    $sql = "SELECT nama_ruang,kode_ruang FROM v_ruang where is_show='t' order by lower(nama_ruang),kode_ruang";
		$rs  = $base->dbquery($sql);
		
	
		$login_id = $_SESSION['userdata']->pid;
		$ns = 'none';
		if(($kode_gk == 19) || ($kode_gk == 16) || ($kode_gk == 36))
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
				'VRUANG' => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,'id="kode_gk" class="textbox" '),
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
				'Pilih dari daftar minimum stok'  => $base->getLang('Pilih dari daftar minimum stok'),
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
    	$sql = "SELECT satuan,kode_satuan FROM mst_satuan order by satuan";
    	$rs  = $base->dbquery($sql);
    	$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
    	if($this->get_var('ord_type')=='amprah_o' || $keyw_sta== 'amprah_o'){$amo='checked';}
			if($this->get_var('ord_type')=='pr_o'){$pro='checked';}
			if($this->get_var('ord_type')=='amprah_no' || $keyw_sta == 'amprah_no'){$amno='checked';}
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
           			e.nama_brg,e.kode_brg,b.jumlah,b.jumlah_app,b.harga,b.harga_app,b.kode_gk_ruangan,b.satuan,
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
		$sql .= ($namabrg!='') ? " AND (lower(e.kode_brg) LIKE '%".strtolower($namabrg)."%' OR lower(e.nama_brg) LIKE '%".strtolower($namabrg)."%')" : "";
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
					'VCODE'		=>	$rs->fields['kode_brg'],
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
  
  
  function sub_act_pesan_rev($base)/*{{{*/
  {
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$u = new User($base,'auth');
		$u->Q['cmd'] = 'pesan';
		$u->Q['mod'] = 'pharmacy_depot';
		$u->sub_auth($base);

		$kode_brg     = $this->get_var('kode_brg');
		$kode_satuan  = $this->get_var('kode_satuan');
		$jumlah       = $this->get_var('jumlah');
		$status_item  = $this->get_var('status_item');
		$ket_pr       = $this->get_var('ket_pr');
		$from         = $this->get_var('from');

		if($from=='depo')
			$vmod = 'room_depot';
  	    elseif($from=='apotek')
            $vmod = 'apotek_pharmacy_depot';
		else
			$vmod = 'pharmacy_depot';
			
        if(is_array($kode_brg))
        {
          $record['keterangan']      = $this->get_var('keterangan');
          $record['status']          = 1;
          $record['kode_gk']         = $this->get_var('kode_gk');
          $record['kode_gk_tujuan']  = $this->get_var('kode_gk_tujuan');
          $record['petugas_peminta'] = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
    	  	$record['create_id']       = $_SESSION['userdata']->pid;
          $record['modify_id']       = $_SESSION['userdata']->pid;  
	    	  $record['is_purchase']     = 'f';
	    	  $record['kode_spbgk']      = $base->dbGetOne("select get_next_kode_pr('PR DEPO')");
	    	  $record['kode_po']         = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");
	    	  $record['is_obat']         = ($this->get_var('ord_type')=='amprah_obt')?"t":"f";
          $record['is_cost']  = $this->get_var('is_cost');
  	  		if($this->get_var('tgl_amprah') != ''){
					$record['tgl_spbgk'] = $this->get_var('tgl_amprah');
				  }
  
          $sql = "SELECT * FROM spb_gudang_kecil WHERE 1=2";
          $rs  = $base->dbquery($sql);
          
          $sql = "SELECT * FROM spb_gudang_kecil_d WHERE 1=2";
          $rss = $base->dbquery($sql);
    	  
    	  $sql = $base->db->getInsertSQL($rs,$record);
          $base->kcfg['soft_error'] = true;
          
          $base->db->beginTrans();
          $ok = $base->dbquery($sql);
          
          $kode_detail = 1;
          foreach($kode_brg as $id=>$value)
          {
              if (!$ok) break;   		
            
              $kode_po    	= $record['kode_po'];
              $kode_spbgk   = $record['kode_spbgk'];
              $kode_spbgk_d = $this->_get_next_po_ruang_detail($record['kode_spbgk'],$kode_detail);
              $kode_gk      = $this->get_var('kode_gk');
              $mystatus_item  = ($status_item[$id]=='reguler')?"2":"1";

              $sql = "INSERT INTO spb_gudang_kecil_d 
                            (kode_spbgk_d, kode_spbgk, kode_po, kode_brg, kode_satuan, 
                             kode_gk_ruangan, status_item, banyak, banyak_ori, keterangan_detail_pr)
                      VALUES('".$kode_spbgk_d."','".$kode_spbgk."',".$kode_po.",'".$kode_brg[$id]."','".$kode_satuan[$id]."',
                             ".$kode_gk.",".$mystatus_item.",".$jumlah[$id].",".$jumlah[$id].",'".$ket_pr[$id]."')";
              $ok  = $base->dbquery($sql);		
              $kode_detail++;
          }
    
		  if($base->db->debug == true)
		  {
            $base->db->rollbackTrans();
			die('DEBUG');
		  }
	
          if ($ok)
          {
            $base->db->commitTrans();
           	//$base->db->rollbackTrans();
            echo "<script language='javascript'>
                    window.alert('Pemesanan Barang Berhasil');
                    if(confirm('Print Amprah ?'))
                         window.open('print.php?mod=medical_depot_popup&cmd=print_amprah&kode_po=$kode_po','Window1','1024','768','yes');
                    location.replace('?mod=$vmod&cmd=list&from=$from');         
                 </script>";  					
          }
          else
          {
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                    window.alert('Pemesanan Barang GAGAL!');
                    location.replace('?mod=$vmod&cmd=pesan_rev&from=$from');         
                </script>";  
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
  	
  function sub_act_pesan($base)/*{{{*/
  {
    //$base->db->debug=1;
		$u = new User($base,'auth');
		$u->Q['cmd'] = 'pesan';
		$u->Q['mod'] = 'pharmacy_depot';
		$u->sub_auth($base);
		$isf = $this->get_var('is_farmasi','t');
		
		$from = $this->get_var('from');

		if($from=='depo')
			$vmod = 'room_depot';
		else
			$vmod = 'pharmacy_depot';
			
    if (is_array($_SESSION['input_brg']))
    {
      $record['keterangan'] = $this->get_var('keterangan');
      $record['status'] = 1;
      $record['kode_gk'] = $this->get_var('kode_gk');
      $record['petugas_peminta'] = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
	  	$record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;
	  
	  //$record['is_farmasi'] = $this->get_var('is_farmasi');
	  // add by akim
	   /*if (($this->get_var('ord_type')=='pr_o') or ($this->get_var('ord_type')=='pr_no'))
		{
	  		$record['is_farmasi'] = 't';
			$record['is_purchase'] = 't';
			$isf='f';

		}
		else
		{*/
			$record['is_farmasi'] = 't';
			$record['is_purchase'] = 'f';
			$isf='t';
		//}
		
		 if (($this->get_var('ord_type')=='amprah_o') /*or ($this->get_var('ord_type')=='pr_o')*/)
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
       	die("<script language=\"JavaScript\">alert('".$base->getLang('Pemesanan Sudah Diproses.')."');
																							window.location.replace('?mod=".$vmod."&cmd=list&from=".$from."&".MYSID."');</script>");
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
    //var_dump($_SESSION[input_brg]);
    $this->tpl = $tpl;
  }/*}}}*/
	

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
    $sql = "SELECT a.*,b.*,c.nama_brg,c.kode_brg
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
		'VKS'      => $rs->fields['kode_brg'],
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
  	 if($_SESSION['userdata']->pid==1)$base->db->debug = true;

    $tpl = $base->_get_tpl('pharmacy_depot_list.html');
		$mod = $this->get_var('mod');
    $cari       = $this->get_var('search');
    $xls        = $this->get_var('xls');
    $print		= $this->get_var('print');
    $tgl1 		= $this->get_var('tgl1',date('d-m-Y'));
    $tgl2		= $this->get_var('tgl2',date('d-m-Y'));
    $pemesan    = str_replace("'","''",$this->get_var('pemesan'));
    $brg  		= str_replace("'","''",$this->get_var('brg'));
    $kode_gk    = $this->get_var('kode_gk'); 
    $status     = $this->get_var('status');
    $from       = $this->get_var('from');
    $kel 		= $this->get_var('kel');
    $halaman 	= $this->get_var('halaman');
    $status_approval_amprah = $this->get_var('status_approval_amprah',3);

	if($from=='depo' || $mod == 'room_depot')
		$vmod = 'room_depot';
	elseif($from=='apotek')
			$vmod = 'apotek_pharmacy_depot';
	else
		$vmod = 'pharmacy_depot';

 	$tpl->assign(array(
			'VMOD'  => $vmod,
			'VFROM' => $from,
	));

	// $this->myprint_r($this->Q);
 
    if ($xls == 'yes')
    {
    	$tpl = $base->_get_tpl('pharmacy_depot_lis_prn.html');
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

      $filename = $base->kcfg['basedir']."/images/style.css";
      $fd       = fopen ($filename, "r");
      $css      = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd       = fopen ($filename, "r");
      $css     .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd       = fopen ($filename, "r");
      $css     .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl   = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    } elseif ($print == 'yes') {
    	$tpl = $base->_get_tpl('pharmacy_depot_lis_prn.html');
    	$tpl->defineDynamicBlock(array('row'));
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }

    $tpl->assign('ONCLICK','onClick="location.replace(\'?mod='.$vmod.'&cmd=pesan_rev&new=yes&mode=amprah&from='.$from.'&'.MYSID.'\')"');

    $sql_gudang = "";
    if($_SESSION['userdata']->is_admin=='f')
      {
        $d_gudang = $base->dbgetone("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
        $a_gudang = unserialize($d_gudang);
        
        $new_gudang = @implode(",",$a_gudang);
        // echo $new_gudang;
        if($new_gudang=='') 
          $sql_gudang = " WHERE kode_otoritas_d IN (-9999999)";
        else
          $sql_gudang = " WHERE kode_otoritas_d IN (".$new_gudang.")";
      }
    
    $ruang_amprah = $base->dbQuery("(SELECT 'ALL' AS ruang, '-1' AS kode_ruang) UNION ALL (SELECT otoritas_d AS ruang, kode_otoritas_d AS kode_ruang FROM mst_otoritas_d {$sql_gudang} ORDER BY ruang)");
        
    if ($cari == "Cari" || $xls == 'yes' || $print == 'yes')
    {
    
	 if($halaman > 1)
    {   

      $new_halaman = $halaman - 1;
     
      die("<script language='javascript'>
             location.replace('?mod=".$this->Q['mod']."&cmd=".$this->Q['cmd']."&tgl1=".$this->get_var('tgl1')."&tgl2=".$this->get_var('tgl2')."&pemesan=".$this->get_var('pemesan')."&status=".$this->get_var('status')."&kode_gk=".$this->get_var('kode_gk')."&brg=".$this->get_var('brg')."&kel=".$this->get_var('kel')."&search=".$this->get_var('search')."&row=".$new_halaman."');
        </script>");
    }

		if ($pemesan != "")
        {
            $addsql .= " AND LOWER(a.petugas_peminta) LIKE LOWER('%$pemesan%')";
        }
        
        if ($brg != "")
        {
            $addsql .= " AND (lower(f.kode_brg) LIKE lower('%$brg%') OR lower(g.nama_brg) LIKE lower('%$brg%'))";
        }
        
        if($status=='pesan')
        {
//            $addsql .= " AND a.status='1' AND (f.is_approve='f' OR f.is_approve IS NULL) AND COALESCE(c.jum_kirim,0) =0";
	      $addsql .= " AND a.status='1' AND (f.is_approve='f' OR f.is_approve IS NULL) AND (SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type ISNULL
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg) =0";            
        }
        else if($status=='terima')
        {
	      //            $addsql .= " AND f.banyak=c.jum_kirim";
	      $addsql .= " AND f.banyak=(SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type ISNULL
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg)";
        }
        elseif($status=='partial')
        {
		//            $addsql .= " AND a.status='1' AND COALESCE(c.jum_kirim,0) >0 AND COALESCE(c.jum_kirim,0)<(f.banyak*ss.isikecil)";
		 $addsql .= " AND a.status='1' AND (SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type ISNULL
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg) >0 AND (SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type ISNULL
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg)<(f.banyak*ss.isikecil)";
        }
        elseif($status=='stop')
        {
            $addsql .= " AND f.is_approve='t'";
        }
        
        if($kode_gk!='-1')
        {
            $addsql .= " AND a.kode_gk={$kode_gk}";
        }
        else
        {
        	if($_SESSION['userdata']->is_admin=='f')
        	{
	        	if($new_gudang) $addsql .= " AND a.kode_gk in (".$new_gudang.")";	
	        	else $addsql .= " AND a.kode_gk IN (-999999)";
        	}
        }
    }

//echo $cari;
//	echo $kel;
    switch($kel)
		{
			case 'all' :
				$call = "checked";
				$cobt = "";
				$clog = "";
				break;
			case 'obt' : 
				$addsql .= " and ff.is_log='f'";
				$call = "";
				$cobt = "checked";
				$clog = "";
				break;
			case 'log' : 
				$addsql .= " and ff.is_log='t'";
				$call = "";
				$cobt = "";
				$clog = "checked";
				break;
			default:
				$call = "checked";
				$cobt = "";
				$clog = "";
				break;
		}

		$is_cost = $this->get_var('is_cost');
		if (!empty($is_cost)) {
			$addsql .= " AND a.is_cost = '$is_cost'";
		}


		if ( $status_approval_amprah != '-1') { 
			$addsql .= " AND f.status_approval_amprah = ".$status_approval_amprah;
		}
       
    $sql = "SELECT a.*, b.otoritas_d AS nama_ruang, f.kode_brg, g.nama_brg, f.banyak, (f.banyak*get_isikecil(f.kode_brg, f.kode_satuan)) AS jum_konversi, -- (f.banyak*ss.isikecil) AS jum_konversi,
		   f.kode_satuan
--		   , COALESCE(c.jum_kirim,0) AS jum_kirim, c.kode_satuan AS satuan_kirim
		, is_approve
--		,get_name(c.modify_id) as petugas_pengirim
		,ff.is_log,f.stop_id,f.stop_time
		,(SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag 
                       WHERE ag.gttid=59 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type ISNULL
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg) AS jum_ciu -- optimalisasi query
		,(SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag 
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type IS NOT NULL
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg) AS jum_belum_konfirmasi -- optimalisasi query
		,(SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag 
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type ISNULL
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg) AS jum_kirim -- optimalisasi query
                     ,(SELECT get_name(ag.modify_id) as petugas_pengirim FROM gl_transdetail ag 
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0  AND ag.gttid_sub_type ISNULL                     
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg LIMIT 1) AS petugas_pengirim  -- optimalisasi query                     
                     ,(SELECT ag.kode_satuan FROM gl_transdetail ag 
                       WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL AND ag.vol >0 AND ag.gttid_sub_type ISNULL              
		       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg LIMIT 1) AS satuan_kirim  -- optimalisasi query	
             ,(SELECT ag.other_code FROM gl_transdetail ag 
                       WHERE ag.gttid=59 AND COALESCE(ag.other_code,'') <> '2'  
                       AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=f.kode_brg LIMIT 1) as other_code
              , (CASE
              	WHEN a.is_cost IS TRUE THEN 'Issued'
              	WHEN a.is_cost IS FALSE THEN 'Stock'
              	ELSE '-'
              END) as jenis_permintaan
              ,f.status_approval_amprah -- task approval amprah 30 july 2023 by rezon #approval_amp
              ,f.user_approval_amprah -- task approval amprah 30 july 2023 by rezon #approval_amp
              ,f.waktu_approval_amprah -- task approval amprah 30 july 2023 by rezon #approval_amp
              ,f.kode_po_d
            FROM spb_gudang_kecil a 
                INNER JOIN spb_gudang_kecil_d f ON (f.kode_spbgk=a.kode_spbgk)
                INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d) -- AND b.is_show='t')
                INNER JOIN mst_barang g ON (f.kode_brg=g.kode_brg)
				INNER JOIN mst_golongan ff ON(ff.kode_golongan=g.kode_golbrg )
        INNER JOIN barang_satuan ss ON(ss.kode_brg=f.kode_brg AND ss.kode_satuan=f.kode_satuan)
		/* Optimalisasi Query - isal
                 LEFT JOIN 
                    (SELECT a.other_reff_code, a.kode_brg, a.kode_satuan, SUM(a.vol) AS jum_kirim, a.modify_id FROM gl_transdetail a 
                     WHERE a.gttid=52 AND a.kode_brg NOTNULL 
                     	AND a.gttid_sub_type ISNULL 
                     	AND a.kode_gk NOTNULL AND a.reff_date NOTNULL AND a.kode_satuan NOTNULL AND a.vol NOTNULL AND a.vol >0
                     GROUP BY  a.other_reff_code, a.kode_brg, a.kode_satuan, a.modify_id) c
		ON(c.other_reff_code=a.kode_spbgk AND f.kode_brg=c.kode_brg)*/
            WHERE is_purchase='f'  AND DATE(a.tgl_spbgk) BETWEEN DATE('$tgl1') AND DATE('$tgl2') {$addsql} {$addsql2}
            ORDER BY a.tgl_spbgk DESC, a.kode_po, g.nama_brg";
            
	$tpl->assign(array(
          'TITLE'          => $base->getLang("Permintaan barang ruangan"),
          'Tanggal Awal'   => $base->getLang('Tanggal Awal'),
          'Tanggal Akhir'  => $base->getLang('Tanggal Akhir'), 
          'Dipesan'        => $base->getLang('Dipesan'),
          'Partial'        => $base->getLang('Partial'),
          'Terkirim'       => $base->getLang('Terkirim'),  
          'Distop'         => $base->getLang('stop'),
          'Ruang Amprah'   => $base->getLang('Unit / Bagian Yang Memesan'), 
          'VCAMP'          => $vcamp,
          'VCPR'           => $vcpr,
          'barang'         => $base->getLang('Barang'),
          'tanggal'        => $base->getLang('Tanggal'),
          'HAL'        	   => $base->getLang('Halaman'),
          'VHAL'		   => '',
          'VTGL1'          => $tgl1,
          'VTGL2'          => $tgl2,
          'brg'            => $this->get_var('brg'),
          'CB_RUANG'       => $ruang_amprah->getMenu2('kode_gk',$kode_gk,false,false,0,'id="kode_gk"'),
          'SEL1'           => ($status=='all')?"selected='selected'":"",
          'SEL2'           => ($status=='pesan')?"selected='selected'":"",
          'SEL3'           => ($status=='partial')?"selected='selected'":"",
          'SEL4'           => ($status=='terima')?"selected='selected'":"",
          'SEL5'           => ($status=='stop')?"selected='selected'":"",
          'pemesan'        => $this->get_var('pemesan'),
          'vis_cost_t'     => $is_cost == 't' ? 'selected' : '',
          'vis_cost_f'     => $is_cost == 'f' ? 'selected' : '',
    ));

    if ($kel == 'all') {
    	$jenis_barang = 'all';
    	$msg_error = "Tidak Ada Akses Untuk Pilihan Semua";
    }
    elseif($kel == 'obt')
    {
    	$jenis_barang = 'f';
    	$msg_error = "Tidak Ada Akses Untuk Barang Logistik";
    }
    elseif($kel == 'log')
    {
    	$jenis_barang = 't';
    	$msg_error = "Tidak Ada Akses Untuk Barang Obat / Alkes";
    }

    $cek_jenis_barang = $this->_get_akses_jenis_barang($base, $jenis_barang, $vmod);
    if (in_array($jenis_barang, $cek_jenis_barang)) {		
    if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
   
    //$p = new TeraNavbar($base,'row',$halaman);
    $p = new TeraNavbar($base,'row');	

    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes' || $print == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }

    $l= "";
    //$links = $p->getlinks("all","on",'en');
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
    
    if($rs->recordCount()<1)
        $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
    
    $kode ='';

    while (!$rs->EOF)
    {	
			$jml_kirim = $rs->fields['jum_kirim'];
			if($rs->fields['jum_kirim']=='0'){
				$rs->fields['jum_kirim'] = $rs->fields['jum_ciu'];
			}

      if($rs->fields['is_approve']=='t'){
      	$status_item = $rs->fields['stop_id'] == '' ? "Distop" : "Distop <br> (".$base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['stop_id'])." - ".date('d-m-Y H:i',strtotime($rs->fields['stop_time'])).")";
				$color_status = "background-color: #fa0f53";
      }elseif($rs->fields['jum_kirim']=='0'){
        if($rs->fields['jum_belum_konfirmasi']>0){
        	$status_item = "Belum Dikonfirmasi";
          $color_status = "background-color: #fcfa79;";
        }
        else{
        	$status_item = "Dipesan";
					$color_status = "background-color: #ffcce7";	        	
        }
      }elseif($rs->fields['jum_kirim']==$rs->fields['banyak']){
      	$status_item = "Terkirim";
        $color_status = "background-color: #ccffcc;";
      }else{
      	if($rs->fields['other_code'] == '1'){
      		$status_item = "Terbatalkan";	
					$color_status = "background-color: #c70039";
      	}else{
      		$status_item = "Partial";
          $color_status = "background-color: #FFFB40;";
      	}      	
      }
              
      $is_logis = $rs->fields['is_log'] == 't' ? 't' : 'f';


      # S : approval_amp
      $vprint = "<a href=\"\" onclick=\"NewWindow('print.php?mod=medical_depot_popup&cmd=print_amprah&kode_po=".$rs->fields['kode_po']."&from=".$from."','Window1','1024','768','yes');return false;\"> <img border='0' title='Print Amprah' style='cursor: pointer;' src='images/tb_print.png'/> Print Amprah </a>";
      $vstop  = "<a href=\"\" onclick=\"stopItem('".$rs->fields['kode_brg']."','".$rs->fields['nama_brg']."','".$rs->fields['kode_po']."');return false;\"> <img border='0' title='Stop Item' style='cursor: pointer;' src='images/stop.gif' />Stop Item</a>";
      $vcr_pr = $status_item == "Terbatalkan" ? '' :	"<a href=\"\" onclick=\"window.location.replace('?mod=create_pr&cmd=pesan_pr&act=act_pesan&is_log=".$is_logis."&from=amprah&id=".$rs->fields['kode_spbgk']."');return false;\" ><img border='0' title='Create PR' style='cursor: pointer;' src='images/processed.gif'/> Create PR</a>";

      $vgo_tb = $vmod != 'pharmacy_depot' ? '' : "<a href=\"\"  onclick=\"window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_new_transfer_obat_alkes_rev&act=act_pesan&mode=firstload&asal=amprah&amprah_id=".$rs->fields['kode_spbgk']."');return false;\" ><img border='0' title='Transfer Barang' style='cursor: pointer;' src='images/icon/transfer.gif'/> Transfer Barang </a>";

      // $vProsesApp = "<a href=\"\" onclick=\"prosesApp('".$rs->fields['kode_po']."','".$rs->fields['kode_po_d']."');return false;\"><img border='0' title='Proses Approval' style='cursor: pointer;' src='images/mark5.gif'/> Approval Amprah</a>";
      $vProsesAppNew = "<a href=\"\" onclick=\"prosesAppNew('".$rs->fields['kode_po']."');return false;\"><img border='0' title='Proses Approval' style='cursor: pointer;' src='images/mark5.gif'/> Approval Amprah</a>";

      $vstop_disp = $vcr_pr_disp = $vgo_tb_disp = "";

      $status_approval = "<span class='w-badge w-badge-success'>Disetujui</span>";

      if ( $rs->fields['status_approval_amprah'] != 0 ) {
      	 // Jika status nya masih on process atau ditolak 
      	 // hide button stop item, create pr, dan transfer gudang
      	 if ( $rs->fields['status_approval_amprah'] == 3 || $rs->fields['status_approval_amprah'] == 2 ) {
						$vstop_disp = $vcr_pr_disp = $vgo_tb_disp = "none";
						$status_approval = ($rs->fields['status_approval_amprah'] == '3') 
							? "<span class='w-badge w-badge-warning'>Dalam Proses</span>" 
							: "<span class='w-badge w-badge-danger'>Ditolak</span>";
      	 }
      }
      # E : approval_amp

      if($kode==$rs->fields['kode_spbgk'])
      {
          $tpl->assignDynamic('row', array(
                'VKODE_SPBGK' => "",
                'VTGL'        => "",
                'VSPB'        => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                'VRUANG'      => "",
                'VPETUGAS'    => "",
                'VSTATUS'     => $status_item,
                'VQTY_PESAN'  => $rs->fields['banyak']."&nbsp;".$rs->fields['kode_satuan'],
                'VQTY_KIRIM'  => $jml_kirim."&nbsp;".$rs->fields['satuan_kirim'],
                'VLOKASI'     => "",
                'VPRINT'      => $vprint, # approval_amp
                'VSTOP'       => $vstop, # approval_amp
                'SID'         => MYSID,
								'VPETUGAS_SEND'=> $rs->fields['petugas_pengirim'],//add cv 210815
								'color_status'=> $color_status,//add cv 210815 
								// 'CR_PR'			=> "<img border='0' title='Create PR' style='cursor: pointer;' src='images/processed.gif' onclick=\"window.location.replace('?mod=farmasi_purchasing&cmd=pesan_pr&act=act_pesan&is_log=".$is_logis."&from=amprah&id=".$rs->fields['kode_spbgk']."');\" />",
								'CR_PR'			=> $vcr_pr, # approval_amp
								'GO_TB'			=> $vgo_tb, # approval_amp
								'VJUM_CIU'   => $rs->fields['jum_ciu']."&nbsp;".$rs->fields['satuan_kirim'],
								// 'VIS_COST'   => $base->getLang($rs->fields['jenis_permintaan']),
								'VIS_COST'   => "",


								'VSTAT_APP'	  => $status_approval,# approval_amp
					    	'VPROSES_APP' => $vProsesApp, # approval_amp
					    	'vapp_disp' => $vProsesApp ? 'block' : 'none', # approval_amp
					    	'VPROSES_APP_NEW' => '',
					    	'vapp_disp_new' => 'none',

					    	'vstop_disp' => $vstop_disp, # approval_amp
					    	'vcr_pr_disp' => $vcr_pr_disp, # approval_amp
					    	'vgo_tb_disp' => $vgo_tb_disp, # approval_amp
              ));
      }
      else
      {
          $tpl->assignDynamic('row', array(
                'VKODE_SPBGK' => $rs->fields['kode_spbgk'],
                'VTGL'        => date('d M Y',strtotime($rs->fields['tgl_spbgk'])),
                'VSPB'        => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                'VRUANG'      => $rs->fields['nama_ruang'].' '.$rs->fields['nama'],
                'VPETUGAS'    => $rs->fields['petugas_peminta'],
                'VSTATUS'     => $status_item,
                'VQTY_PESAN'  => $rs->fields['banyak']."&nbsp;".$rs->fields['kode_satuan'],
                'VQTY_KIRIM'  => $jml_kirim."&nbsp;".$rs->fields['satuan_kirim'],
                'VPRINT'      => $vprint,
                'VSTOP'       => $vstop,
                'VLOKASI'     => $rs->fields['otoritas_d'],
                'SID'         => MYSID,
								'VPETUGAS_SEND'=> $rs->fields['petugas_pengirim'],//add cv 210815
								'color_status'=> $color_status,//add cv 210815
								//				'CR_PR'			=> "<img border='0' title='Create PR' style='cursor: pointer;' src='images/processed.gif' onclick=\"window.location.replace('?mod=farmasi_purchasing&cmd=pesan_pr&act=act_pesan&is_log=".$is_logis."&from=amprah&id=".$rs->fields['kode_spbgk']."');\" />",
								'CR_PR'			=> $vcr_pr,
								'GO_TB'			=> $vgo_tb,
								'VJUM_CIU'   => $rs->fields['jum_ciu']."&nbsp;".$rs->fields['satuan_kirim'],
								'VIS_COST'   => $base->getLang($rs->fields['jenis_permintaan']),

								'VSTAT_APP'	  => $status_approval,# approval_amp
					    	'VPROSES_APP' => $vProsesApp, # approval_amp
					    	'vapp_disp' => $vProsesApp ? 'block' : 'none', # approval_amp
					    	'VPROSES_APP_NEW' => $vProsesAppNew, # approval_amp
					    	'vapp_disp_new' => $vProsesAppNew ? 'block' : 'none', # approval_amp

					    	'vstop_disp' => $vstop_disp, # approval_amp
								'vcr_pr_disp' => $vcr_pr_disp, # approval_amp
								'vgo_tb_disp' => $vgo_tb_disp, # approval_amp
              ));
      }      
      
      $kode = $rs->fields['kode_spbgk'];
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	} else {
		$tpl->assign('PREVNEXT', '');
	    $tpl->assign('row', "<tr><td colspan='10' align='center'>".$msg_error."</td></tr>");
	}


	$sql_stat_app = "SELECT 'Semua',-1 UNION ALL
									 SELECT 'Dalam Proses',3 UNION ALL
									 SELECT 'Ditolak',2 UNION ALL
									 SELECT 'Disetujui',1";
	$rsa = $base->dbQuery($sql_stat_app);
	$cb_stat_app = $rsa->getMenu2('status_approval_amprah',$status_approval_amprah,false,false,0,"class='textbox' id='status_approval_amprah'");
	
	
	$tpl->assign(array(
		'CB_STAT_APP'=> $cb_stat_app,
		'List_Pemesanan_Barang'=>$base->getLang('List Pemesanan Barang'),
		'Tanggal'=>$base->getLang('Tanggal'),
		'ITEM'=>$base->getLang('Item'),
		'Nama_Ruangan'=>$base->getLang('Nama Ruangan'),
		'Nama_Pemesan'=>$base->getLang('Nama pemesan'),
        'QTY'=>$base->getLang('QTY'),
        'LOKASI'=>$base->getLang('Lokasi'),
	'Kelompok Barang' => $base->getLang('Kelompok Barang'),
				'Semua' => $base->getLang('Semua'),
				'Obat/Alkes' => $base->getLang('Obat/Alkes'),
				'Logistik' => $base->getLang('Logistik'),
				'call' => $call,
				'cobt' => $cobt,
				'clog' => $clog,
		//'SID'  => MYSID,
		));
	
    
    
    if ($xls == 'yes')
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
    
	//echo('akim');
    $this->tpl = $tpl;
  }/*}}}*/

    function sub_act_stop_item($base) /*{{{*/
    {
        //$base->db->debug=1;
        $kode_brg = $this->get_var('kode_brg');
        $kode_po  = $this->get_var('kode_po');
        $from     = $this->get_var('from');

        $tgl1 = $this->get_var('tgl1');
		$tgl2 = $this->get_var('tgl2');
		$pemesan = $this->get_var('pemesan');
		$brg = $this->get_var('brg');
		$kode_gk = $this->get_var('kode_gk');
		$status = $this->get_var('status');
		$halaman = $this->get_var('halaman');
		$kel = $this->get_var('kel');

		$cek = $base->dbGetOne("SELECT stop_id FROM spb_gudang_kecil_d WHERE kode_po=$kode_po AND kode_brg='$kode_brg'");
		if($cek){
			$ok = $base->dbQuery("UPDATE spb_gudang_kecil_d SET is_approve='t' WHERE kode_po=$kode_po AND kode_brg='$kode_brg'");
		}else{
			$ok = $base->dbQuery("UPDATE spb_gudang_kecil_d SET is_approve='t',stop_id=".$_SESSION['userdata']->pid.",stop_time='NOW()' WHERE kode_po=$kode_po AND kode_brg='$kode_brg'");
		}
        
//        $ok = $base->dbQuery("UPDATE spb_gudang_kecil_d SET is_approve='t',stop_id=".$_SESSION['userdata']->pid.",stop_time='NOW()' WHERE kode_po=$kode_po AND kode_brg='$kode_brg'");

        $url =  "&tgl1=".$tgl1;
        $url .= "&tgl2=".$tgl2;
        $url .= "&pemesan=".$pemesan;
        $url .= "&brg=".$brg;
        $url .= "&kode_gk=".$kode_gk;
        $url .= "&status=".$status;
        $url .= "&halaman=".$halaman;
        $url .= "&kel=".$kel;
        $url .= "&from=".$from;

        if($ok)
        {
//echo 'cek';
        	if($from=='depo')
        	{
        		echo"
                <script>
                    alert('Amprah Item telah distop !');
                    window.location.replace('?mod=room_depot".$url."&cmd=list');
                </script>
            ";
        	}
        	else
        	{
        		echo"
                <script>
                    alert('Amprah Item telah distop !');
                    window.location.replace('?mod=pharmacy_depot".$url."&cmd=list');
                </script>
            ";
        	}
            
        }    
        else
        {
            echo"
                <script>
                    alert('Stop Amprah Item GAGAL !');
                    window.location.replace('?mod=pharmacy_depot".$url."&cmd=list');
                </script>
            ";
        }
    }/*}}}*/
    
  	function sub_print_amprah($base) /*{{{*/
	{		
		//if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
		$darimana = $this->get_var('darimana');
		if($darimana == 'popup'){
    	$tpl = $base->_get_tpl("print_amprah_popup.html");
		}else{
			$tpl = $base->_get_tpl("print_amprah.html");
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$kode_po = $this->get_var('kode_po');
        $from = $this->get_var('from');//icep
		
		$sql_h = "SELECT a.*, b.otoritas_d as asal, c.otoritas_d as tujuan, c.kode_otoritas_d as kode_gk_tujuan
				  FROM spb_gudang_kecil a
				  		LEFT JOIN mst_otoritas_d b ON a.kode_gk = b.kode_otoritas_d
				  		LEFT JOIN mst_otoritas_d c ON a.kode_gk_tujuan = c.kode_otoritas_d
				  WHERE a.kode_po =".$kode_po;
		$rsh = $base->dbquery($sql_h);
				
		$tpl->assign(array(
			'TITLE' 			=> $base->getLang('PERMINTAAN BARANG RUANGAN'),
			'TGL'             	=> $base->getLang('TANGGAL'),
			'STOK'             	=> $base->getLang('SISA STOCK RUANGAN'),
			'ASAL'             	=> $base->getLang('ASAL'),
			'TUJUAN'           	=> $base->getLang('TUJUAN'),
			'TIPE'             	=> $base->getLang('TIPE'),
			
			'VKODE' 			=> $rsh->fields['kode_spbgk'],
			'VTGL' 				=> $dp->dbtstamp2stringlong($rsh->fields['tgl_spbgk']),
			'VASAL'	 			=> $rsh->fields['asal'],
			'VTUJUAN' 			=> $rsh->fields['tujuan'],
			'VKETERANGAN' 		=> $rsh->fields['keterangan'],
			'VTIPE'		 		=> ($rsh->fields['is_obat']=='t') ? 'Amprah Obat dan Alkes' : 'Amprah Logistik',
            'VUSER'             => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rsh->fields['create_id']),
			
			'Keterangan'        => $base->getLang('Keterangan'),
			'STATUS'         	=> $base->getLang('Status'),
			'NAMA ITEM'         => $base->getLang('NAMA ITEM'),
			'JML'            	=> $base->getLang('JML'),
			'SATUAN'            => $base->getLang('SATUAN'),
			'KET'             	=> $base->getLang('KETERANGAN'),
			
			'TANGGAL_LENGKAP'   => date('d F Y'),			
			'KOTA'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
			'LOGO'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='logo_print'"),
			'PEMESAN'			=> $base->getLang('Pemesan'),
			'VPEMESAN' 			=> $rsh->fields['petugas_peminta'],
            'DISPFROM'          => ($from=='apotek' || $from=='')? 'none' : '',
            'STOK_TUJUAN'       => $base->getlang('STOK TUJUAN'),
		));
	  
	  	$sql_ori = "SELECT c.nama_brg, b.banyak, b.kode_satuan, b.keterangan_detail_pr, b.status_item,d.stok
				FROM spb_gudang_kecil_d b, mst_barang c
				LEFT JOIN (SELECT aa.kode_brg,SUM(aa.vol*bb.isikecil) AS stok 
						   FROM gl_transdetail aa 
						   LEFT JOIN barang_satuan bb ON  (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan) 
						   INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
						   INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
						   INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
						   LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
						   WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
								AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
								AND aa.gttid IS NOT NULL AND aa.kode_gk = ".$rsh->fields['kode_gk']."
						   GROUP BY aa.kode_brg) d ON (c.kode_brg=d.kode_brg)
				WHERE b.kode_po = ".$kode_po."
					  AND b.kode_brg = c.kode_brg
				ORDER BY c.nama_brg";
                
	  	$sql = "SELECT b.kode_brg,c.nama_brg, b.banyak, b.kode_satuan, b.keterangan_detail_pr, b.status_item, c.harga_beli,
	  				get_item_qty(b.kode_brg, {$rsh->fields['kode_gk']}, c.kode_satuan, DATE(NOW())) AS stok,
	  				get_item_qty(b.kode_brg, {$rsh->fields['kode_gk_tujuan']}, c.kode_satuan, DATE(NOW())) AS stok_tujuan
	  				-- d.stok, e.stok AS stok_tujuan
				FROM spb_gudang_kecil_d b, mst_barang c
				/* ini bikin lambat karena select seluruh barang
				LEFT JOIN (SELECT aa.kode_brg,SUM(aa.vol*bb.isikecil) AS stok,sum(aa.debet) as harga
						   FROM gl_transdetail aa 
						   LEFT JOIN barang_satuan bb ON  (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan) 
						   INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
						   INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
						   INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
						   LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
						   WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
								AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
								AND aa.gttid IS NOT NULL AND aa.kode_gk = {$rsh->fields['kode_gk']}
						   GROUP BY aa.kode_brg) d ON (c.kode_brg=d.kode_brg)
				LEFT JOIN (SELECT aa.kode_brg,SUM(aa.vol*bb.isikecil) AS stok
                			
						   FROM gl_transdetail aa 
						   LEFT JOIN barang_satuan bb ON  (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan) 
						   INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
						   INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
						   INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
						   WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
								AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
								AND aa.gttid IS NOT NULL AND aa.kode_gk = {$rsh->fields['kode_gk_tujuan']}
						   GROUP BY aa.kode_brg) e ON (c.kode_brg=e.kode_brg)
				*/
				WHERE c.kode_brg = b.kode_brg AND b.kode_po = $kode_po
				ORDER BY c.nama_brg";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','');
			
		$no = 1;
		$total = 0;
		
        $grand_total    = 0;
		while(!$rs->EOF)
		{
		  $hbeli      = $rs->fields['harga_beli'];
          $jml        = $rs->fields['banyak'];
          
          $total      = $hbeli * $jml;
          $grand_total += $total;
			$tpl->assignDynamic('row',array(
				'VNO' 			=> $no++,
				'VSTATUS' 		=> ($rs->fields['status_item']== 1) ? 'URGENT' : 'REGULER',
				'VNAMA_ITEM' 	=> $rs->fields['nama_brg'],
				'VJML' 			=> $rs->fields['banyak'],
				'KODE' 	        => $rs->fields['kode_brg'],
				'HARGA' 	    => $this->format_money($base,$rs->fields['harga_beli']),
				'TOTAL' 	    => $this->format_money($base,$total),
				'VSTOK'			=> ($rs->fields['stok']=='')?0:round($rs->fields['stok'],4),
				'VSTOK_TUJUAN'	=> ($rs->fields['stok_tujuan']=='')?0:round($rs->fields['stok_tujuan'],4),
				'VSATUAN' 		=> $rs->fields['kode_satuan'],
				'VKET' 			=> $rs->fields['keterangan_detail_pr'],
			));
			$tpl->parseConcatDynamic('row');
						
			$rs->movenext();
		}

    $ppn    = $grand_total * 10/100;
    $totppn = $ppn + $grand_total;
    $tpl->assign(array(
			'GTOTAL'     => $this->format_money($base,$grand_total),
			'GKALIPPN'     => $this->format_money($base,$totppn),
			'PPN'     => $this->format_money($base,$ppn),
			 ));
		
        $this->tpl = $tpl;
    } /*}}}*/
	
  function sub_popup_select_item_kartu($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('select_mst_barang_kartu.html');
    $tpl->defineDynamicBlock(array('row'));
	$obat=$this->get_var("obat");
    
    $tpl->assign("KELBRG", $this->get_var("index_kel_brg"));
    
    if ($this->get_var("index_kel_brg") != '')
    {
        $sql = " AND kel_brg='".$this->get_var("index_kel_brg")."'";
    }

    $keyw = trim($this->get_var("brg"));
    if ($obat=='f')
		{
			$addSQL = " AND b.is_log=true";
				$checked1="checked";
				$checked='';
		}
		else
				{
					$addSQL = " AND b.is_log=false";
			$checked="checked";
			$checked1='';
				} 
				
    $sql = "SELECT 	a.kode_brg,a.nama_brg,a.kode_satuan
					--,get_satuan(a.kode_brg) AS allsatuan
					,a.kode_brg
					FROM 	mst_barang a,mst_golongan b
					WHERE 	a.kode_golbrg=b.kode_golongan and a.is_aktif='t'  
							$addSQL
                            AND (lower(a.kode_brg) LIKE '%%".strtolower($keyw)."%%' OR lower(a.nama_brg) ILIKE '%%".strtolower($keyw)."%%') 
                            {$sql}
                    ORDER BY a.nama_brg";
      #echo $sql;
    $p = new TeraNavbar($base);
	$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
        /*$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'"; 
			$rs_sat = $base->dbquery($sql_sat);
			$sats = '';
			while (!$rs_sat->EOF)
			{
				$sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
				$rs_sat->moveNext();
			}*/
			//---
			$nm_brg = $rs->fields['nama_brg'];
      		$allsat = $rs->fields['allsatuan'];
        
			$tpl->AssignDynamic('row', array(
			'VKODE' => $rs->fields['kode_brg'],
			'VKODEASLI'=> $rs->fields['kode_brg'],
			//'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg']}'",
			//'VKODES'=> "'{$rs->fields['kode_brg']}' {$psat},'".htmlentities($nm_brg)."'",
			'VITEM' =>$nm_brg ,
			'VSAT'  => $rs_sat->fields['kode_satuan']
		  ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->assign(array(
			'checked'=>$checked,
			'checked1'=>$checked1,
			 ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_popup_select_item_rev($base)/*{{{*/
  {
  		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      $tpl = $base->_get_tpl('select_mst_barang_rev.html');
      $tpl->defineDynamicBlock('row');

      $order_type = $this->get_var('order_type');
      $key        = $this->get_var('key');
      $tpl->assign(array(
            'Select Items'  => $base->getLang('Pilih Barang'),
            'Search'        => $base->getLang('Cari'),
            'Tutup'         => $base->getLang('Tutup'),
            'Kode Item'     => $base->getLang('Kode Barang'),
            'Nama Item'     => $base->getLang('Nama Barang'),
            'Satuan'        => $base->getLang('Satuan'),
            'Pilih'         => $base->getLang('Pilih'),
            'VORDER_TYPE'   => $order_type,
            'VKEY'          => $key
      ));
      
      if($order_type=='amprah_log')
          $addSQL = " AND b.is_log='t'";
      else
          $addSQL = " AND (b.is_log='f' OR b.is_log IS NULL)";
                
      $sql =  "SELECT a.kode_brg, a.kode_brg, a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.harga_dasar 
               FROM mst_barang a
              		INNER JOIN mst_golongan b ON (b.kode_golongan=a.kode_golbrg {$addSQL})
               WHERE a.is_aktif ='t' AND (UPPER(a.kode_brg) LIKE UPPER('%".trim($key)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($key)."%'))
               ORDER BY a.nama_brg";
      
      if(!empty($this->P))  $arr=$this->P;
      else if(!empty($this->Q)) $arr=$this->Q;
      foreach($arr as $k => $v)
      {
        if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
      }
      $link .= $add_link;

      global $QUERY_STRING;
      $QUERY_STRING = $link;  
      
      $p = new TeraNavbar($base,'row');
      $p->show_page_num = false;
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
          $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
        
      $no =1*$arr['row']*$base->kcfg['maxnum'];
      $id = 0;
      while(!$rs->EOF)
      {
          $kode_satuan = "<select name='kode_satuan[]' id='kode_satuan[]' class='textbox'>";
          $all_satuan = explode(' ',trim($rs->fields['allsatuan']));
      
          foreach($all_satuan as $key=>$value)
          {
              $kode_satuan .="<option value='".$value."'>".$value."</option>";
          }
          $kode_satuan .= "</select>";
        
          $tpl->assignDynamic('row',array(
                'VNO'       => ++$no,
                'VID'       => $id,
                'VKODE_BRG' => $rs->fields['kode_brg'],
                'VNAMA_BRG' => $rs->fields['nama_brg'],
                'VSAT'      => $kode_satuan
                
          ));
          $id++;
          $tpl->parseConcatDynamic('row');
          $rs->movenext();
      }
      
      $this->tpl = $tpl;
  }/*}}}*/  
    
  function sub_popup_select_item($base)/*{{{*/
  {
  	//$base->db->debug = true;
	//die('akim');
    $tpl = $base->_get_tpl('select_mst_barang.html');
    $tpl->defineDynamicBlock(array('row'));
		
    $keyw     = strtoupper($this->get_var('keyw',''));
	$keyw_sta = $this->get_var('keyw_sta','');
    $lab      = $this->get_var('lab');
	
    $tpl->assign(array(
		'VKEYSTA'	=>$keyw_sta,
		'VKECIL'	=>$this->get_var('kecil'),
        'VLAB'      => $lab
		));
		//echo('akim'.$keyw_sta);
		if ($this->get_var('kecil')==1)
		{$kode_gk=19;}
		elseif ($this->get_var('kecil')==2)
		{$kode_gk=16;}
		//$base->db->debug = true;
	  	//if($keyw!='') $addsql = "  AND (UPPER(trim(aa.kode_brg)) LIKE '%".$keyw."%' OR UPPER(cc.nama_brg) LIKE '%".$keyw."%')";
		if($keyw!='') $addsql = "  AND lower(trim(cc.kode_brg||cc.nama_brg)) LIKE lower('%".strtolower($keyw)."%')";
		

			
		if ($this->get_var('ruang') !='')
		{
			$kode_gk=$this->get_var('ruang');
			
			/*$sql = "SELECT 	a.kode_brg,a.jumlah,get_satuan(a.kode_brg) AS allsatuan,b.nama_brg 
					FROM 	stok_ruangan a,mst_barang b 
					WHERE 	b.is_aktif=true and a.kode_brg=b.kode_brg and
									a.kode_ruang='$kd_ruang' and date(now())<= a.exp_date and 
									(a.kode_brg LIKE '%%{$keyw}%%' OR UPPER(b.nama_brg) LIKE '%%{$keyw}%%') 
					group by a.kode_brg,a.jumlah,allsatuan,b.nama_brg  
					";
			*/		
			 $sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan,
                    SUM(aa.vol*bb.isikecil) AS stok,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN (SELECT * FROM mst_barang cc WHERE cc.is_aktif='t' {$addsql} ) cc ON (aa.kode_brg=cc.kode_brg)
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                INNER JOIN mst_golongan ff ON(cc.kode_golbrg=ff.kode_golongan AND (ff.is_log='f' OR ff.is_log IS NULL))
                
                WHERE 1=1
                    AND aa.kode_gk={$kode_gk}
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan
                ORDER BY cc.nama_brg";			
				
			
					
					
					
		}
		elseif($this->get_var('kecil')==1 || $this->get_var('kecil')==2 ){
			$sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan,
                    SUM(aa.vol*bb.isikecil) AS stok,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN (SELECT * FROM mst_barang cc WHERE cc.is_aktif='t' {$addsql} ) cc ON (aa.kode_brg=cc.kode_brg)
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                INNER JOIN mst_golongan ff ON(cc.kode_golbrg=ff.kode_golongan AND (ff.is_log='f' OR ff.is_log IS NULL))
                
                WHERE 1=1
                    AND aa.kode_gk={$kode_gk}
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan
                ORDER BY cc.nama_brg";	
			//$keyw = strtoupper($this->get_var('keyw',''));
			/*$sql = "SELECT * FROM (SELECT 	stok_gudang_kecil.kode_brg,
							mst_barang.kode_satuan,
							mst_barang.nama_brg,
							get_satuan(mst_barang.kode_brg) AS allsatuan 
					FROM stok_gudang_kecil INNER JOIN mst_barang ON mst_barang.kode_brg = stok_gudang_kecil.kode_brg
					WHERE mst_barang.is_aktif=true and stok_gudang_kecil.kode_gk=19 and stok_gudang_kecil.isold='f' AND stok_gudang_kecil.kode_brg LIKE '%%{$keyw}%%' 
					ORDER BY stok_gudang_kecil.kode_brg
					LIMIT 	50) x ";*/
		}
		/*elseif($this->get_var('kecil')==2){
			//$base->db->debug = true;
			//$keyw = strtoupper($this->get_var('keyw',''));
			$sql = "SELECT distinct * FROM (SELECT 	stok_gudang_kecil.kode_brg,
							mst_barang.kode_satuan,
							mst_barang.kode_brg,
							mst_barang.nama_brg,
							get_satuan(mst_barang.kode_brg) AS allsatuan 
					FROM stok_gudang_kecil INNER JOIN mst_barang ON mst_barang.kode_brg = stok_gudang_kecil.kode_brg
					WHERE mst_barang.is_aktif=true and stok_gudang_kecil.kode_gk=16 and stok_gudang_kecil.isold='f' AND stok_gudang_kecil.kode_brg LIKE '%%{$keyw}%%' 
					ORDER BY stok_gudang_kecil.kode_brg
					LIMIT 	50) x ";
		}*/
		else
		{
			//$keyw = strtoupper($this->get_var('keyw',''));
			/*$sql = "SELECT * FROM (SELECT 	kode_brg,nama_brg,kode_satuan,get_satuan(kode_brg) AS allsatuan,kode_brg_asli 
					FROM 	mst_barang 
					WHERE 	kode_brg LIKE '%%{$keyw}%%' OR UPPER(nama_brg) LIKE '%%{$keyw}%%' 
					ORDER BY nama_brg 
					LIMIT 	300) x "*/
           
			$sql = "SELECT 	a.kode_brg,a.nama_brg,a.kode_satuan,get_satuan(a.kode_brg) AS allsatuan,a.kode_brg
					FROM 	mst_barang a,mst_golongan b
					WHERE 	a.is_aktif=true and a.kode_golbrg=b.kode_golongan and lower(a.kode_brg) LIKE lower(trim('%%{$keyw}%%')) OR lower(a.nama_brg) LIKE lower(trim('%%{$keyw}%%')) ";		
			
			if ($keyw_sta=='pr_o' or $keyw_sta=='amprah_o' OR $lab=='yes')		
			{//$sql.= " and (kode_brg LIKE 'OBT%%' OR kode_brg LIKE 'AKS%%')";
				$sql.= " AND (b.is_log='f' OR b.is_log IS NULL)";
			}
			else
				//{$sql.= " and (kode_brg LIKE 'BRG%%' OR kode_brg LIKE 'AKS%%')";}
			{//$sql.= " and (kode_brg LIKE 'BRG%%')";
				$sql.= " and b.is_log ='t' ";}
				$sql.=" ORDER BY nama_brg ";
		}
		#die('test');
		//echo("test:".$keyw_sta.'<br>');
		//echo "<pre>$sql</pre>"; die('debug');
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
      $tpl->assign('row','<tr><td colspan="5">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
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
        $kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg']}'";
        $script="<script language=\"JavaScript\">";
        $script.="window.opener.list_cbsatuan(".$kode.");";
        $script.="window.close();";
        $script.="</script>";
        die($script);
      }
    
    	$kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg']}'";
    	$script ="window.opener.list_cbsatuan(".$kode.");"; $script.="window.close();";
        
      $tpl->AssignDynamic('row', array(
        'VKODE' => $rs->fields['kode_brg'],
				'VKODEASLI'=> $rs->fields['kode_brg'],
        //'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg']}'",
        //'VKODES'=> "'{$rs->fields['kode_brg']}' {$psat},'".htmlentities($nm_brg)."'",
        'VKODES' => $script,
        'VITEM' =>$nm_brg ,
        'VSAT'  => $allsat
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_popup_select_item_min_stok_rev($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_min_stok_barang_rev.html');
    $tpl->defineDynamicBlock('row');
    #$base->db->debug = true;
    $order_type = $this->get_var('order_type');
    $kode_gk    = $this->get_var('kode_gk');
    $key        = $this->get_var('key');
    
    $tpl->assign(array(
          'Select Items' => $base->getLang('Select Item'),
          'Search'       => $base->getLang('Search'),
          'Tutup'        => $base->getLang('Tutup'),
          'Kode Item'    => $base->getLang('Kode Item'),
          'Nama Item'    => $base->getLang('Nama Item'),
          'Satuan'       => $base->getLang('Satuan'),
          'Stok'         => $base->getLang('Stok'),
          'Expired'      => $base->getLang('Expired'),
          'Sisa Stok'    => $base->getLang('Sisa Stok'),
          'Pilih'        => $base->getLang('Pilih'),
          'VKEY'         => $key,
          'VORDER_TYPE'  => $order_type,
          'VKODE_GK'     => $kode_gk
    ));
    
    if($order_type=='amprah_log')
    {
        $addSQL = " AND b.is_logistik='t'";
    }
    else
    {
        $addSQL = "AND b.is_logistik='f'";
    }
    
    if($key!='')
        $addSQL  .= " AND LOWER(b.nama_brg) LIKE LOWER('%$key%') OR LOWER(a.kode_brg) LIKE LOWER('%$key%')";
    
    $sql = "SELECT 
            c.otoritas_d AS gudang, b.nama_brg, a.kode_brg, b.kode_satuan,
            sum(a.volume_sisa) AS vol_tot, COALESCE(d.stok_min,0) AS stok_min, COALESCE(d.stok_max,0) AS stok_max,
            SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN a.volume_sisa ELSE 0 END) AS vol_expired,
            SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END) AS vol_sisa
            FROM
               (  
               SELECT 
                   a.kode_brg, a.kode_gk, a.reff_date,
                   SUM(a.vol*b.isikecil) AS volume_sisa
               FROM gl_transdetail a
               INNER JOIN barang_satuan b ON (a.kode_brg=b.kode_brg)
               WHERE 
                   a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                   AND a.kode_satuan=b.kode_satuan AND a.kode_gk={$kode_gk}
               GROUP BY a.kode_brg,a.kode_gk, a.reff_date
               ) a
           INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
           INNER JOIN mst_otoritas_d c ON (a.kode_gk=c.kode_otoritas_d)
           INNER JOIN (SELECT MAX(stok_min) AS stok_min, MAX(stok_max) AS stok_max, kode_brg 
           			   FROM mst_setup_minimal 
                       WHERE COALESCE(stok_min,0)<>0 AND COALESCE(stok_max,0)<>0 AND kode_gk=$kode_gk
                       GROUP BY kode_brg) d ON(a.kode_brg=d.kode_brg)
            WHERE 1=1 {$addSQL} 
            GROUP BY c.otoritas_d, a.kode_brg, b.nama_brg, b.kode_satuan, COALESCE(d.stok_min,0), COALESCE(d.stok_max,0)
            HAVING SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END) <= COALESCE(d.stok_min,0)";
    
    if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
 
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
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
       
    if($rs->recordCount() < 1)
        $tpl->assign('row',"<tr><td colspan='9'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
    
    $id = 0;
    $no =1*$arr['row']*$base->kcfg['maxnum'];
    while(!$rs->EOF)
    {   
        $no++;
        $tpl->assignDynamic('row',array(
              'VID'         => $id++,  
              'VNO'         => $no,
              'VKODE_BRG'   => $rs->fields['kode_brg'],
              'VNAMA_BRG'   => $rs->fields['nama_brg'],
              'VSAT'        => $rs->fields['kode_satuan'],
              'VSTOK'       => $rs->fields['vol_tot'],
              'VEXPIRED'    => $rs->fields['vol_expired'],
              'VSISA'       => $rs->fields['vol_sisa'],
              'VMIN'        => $rs->fields['stok_min'],
              'VMAX'        => $rs->fields['stok_max'],
              'VJUM_ORDER'  => floor($rs->fields['stok_max'] - $rs->fields['vol_sisa']),
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }    
    $this->tpl = $tpl;
  }/*}}}*/
    
  function sub_popup_select_item_min_stok($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('select_from_min_stok.html');
		
		$from = $this->get_var('from');

		if($from=='depo')
			$vmod = 'room_depot';
		else
			$vmod = 'pharmacy_depot';

    $tpl->defineDynamicBlock(array('row'));

    $kode_gk = $this->get_var('kode_gk', $_SESSION['userdata']->ruang);
		
		if($kode_gk=='') 
			die($base->getLang('<br/><br/><br/><br/><div align="center">PILIH GUDANG OBAT TERLEBIH DAHULU.</div>'));
		
    $brg = $this->get_var("brg");
    $kel_brg = $this->get_var('kel_brg');
		
		$keyw_sta = $this->get_var('keyw_sta');

		if($keyw_sta=='amprah_o')
		{
			$sql_is_log = ' AND c.is_log IS NOT TRUE ';
		}
		elseif($keyw_sta=='amprah_no')
		{
			$sql_is_log = ' AND c.is_log IS TRUE ';
		}
		
    $status = $this->get_var('status');
    $sql = "SELECT * FROM (SELECT '' AS nama_ruang ,-1 AS kode_ruang 
						UNION 
				    (SELECT 'ALL',0) 
						UNION 
				    (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
             WHERE (b.kode_otoritas = 2) OR (b.kode_otoritas = 1) )) a ORDER BY kode_ruang ";
    $rs  = $base->dbquery($sql);
		
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
    
    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }
		
    $tpl->assign(array(
					'VKODEGK'		=> $kode_gk,
					'VAMPRAH'		=> $keyw_sta,
          'VMOD'  => $vmod,
          'VFROM'  => $from,
          'LIST'  => $listxt,
          'MODE'  => $mode,
          'BRG' => $brg,
          'NMBRG' => $base->getLang('Nama/Kode Barang'),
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
          'MIN'  => $base->getLang('Min Qty'),
          'FUNGSI'  => $base->getLang('Fungsi'),
          'EXP_TIME'=> $base->getLang('Jenis'),
          'SGUDANG' => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,"id='kode_gk' class='textbox'"),
          'KEL_BRG' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"id='kel_brg' class='textbox'"),
					'SID'	=>MYSID,
					'JUMLAHPESAN' =>$base->getLang('Jumlah'),
					'PILIH'	=>$base->getLang('Pilih'),
					'Pilih'	=>$base->getLang('Pilih Item'),
          ));

    $addsql = '';
				
		$barang_kecuali = "'aaaa0000'";
		
		if(isset($_SESSION['input_brg']))
		{
			foreach($_SESSION['input_brg'] as $k => $v)
			{
				$barang_kecuali .= ",'".$_SESSION['input_brg'][$k]['kode_brg']."'";
			}
		}
		
		$sql_kecuali = ' AND b.kode_brg NOT IN('.$barang_kecuali.') ';
		
    if ($kode_gk != '' && $kode_gk !='0')
    {
      $addsql = " AND a.kode_gk='$kode_gk' ";
    }
    elseif ($kode_gk == '')
    {
			$addsql = " AND 1=2";
		}
    if ($kel_brg != '')
    {
      $addsql2 .= " AND b.kel_brg='$kel_brg'";
    }
    
    if ($brg != '')
    {
      $addsql3 .= " AND (b.kode_brg||b.nama_brg) ILIKE '%$brg%'";
    }

    if ($mode == 'barang_kadaluarsa')
    {
      $having = "HAVING SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN a.volume_sisa ELSE 0 END) <> 0";
    }

      $sql = "SELECT  b.kode_satuan,a.kode_brg,b.kode_brg, b.nama_brg,b.kode_satuan,d.stok_min as min_stok,
											SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN a.volume_sisa ELSE 0 END) AS vol_expired,
											SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END) AS vol_ok,
											(SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END)-d.stok_min) AS allowance
              FROM
              (  	SELECT a.kode_brg,
												(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , 
												a.reff_date,
												SUM(a.vol*b.isikecil) AS volume_sisa
									FROM gl_transdetail a , barang_satuan b
									WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
												AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
												$addsql
									GROUP BY a.kode_brg,
													(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
              ) a, mst_barang b LEFT JOIN mst_setup_minimal d ON b.kode_brg = d.kode_brg AND d.kode_gk='$kode_gk', mst_golongan c
							WHERE a.kode_brg=b.kode_brg AND b.kode_golbrg=c.kode_golongan $addsql2 $addsql3 $sql_is_log $sql_kecuali -- AND d.stok_min > 0
							GROUP BY a.kode_brg, b.kode_brg, b.nama_brg, b.kode_satuan,d.stok_min
										$having
							ORDER BY (SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END)-d.stok_min),b.nama_brg ";
    //echo $sql;		  
    $p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
		
		$no = 0;
		
    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VNO'        	=> $no++,
        'CODE'        => $rs->fields['kode_brg'],
        'CODES'        => $rs->fields['kode_brg'],
				'CODE_ASLI'  	=> $rs->fields['kode_brg'] ,
        'NAME'        => $rs->fields['nama_brg'],
        'ONHAND'      => $rs->fields['vol_ok'],
        'ONORDER'     => $rs->fields['pesanan'],
        'UNIT'        => $rs->fields['kode_satuan'],
        'EXP_UNIT'    => $rs->fields['vol_expired'],
        'MIN_UNIT'    => $rs->fields['min_stok'],
				'DEL_BUTT'	  => $del,
        'ADJUST'      => ''
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }


    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();

      $newtpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_act_select_item_min_stok($base)/*{{{*/
	{
		
		$keyw_sta = $this->get_var('keyw_sta');
		
		$opt = $this->get_var('opt');
		
		$kode_brg 			= $this->get_var('kode_brg');
		$kode_brg_asli 	= $this->get_var('kode_brg_asli');
		$banyak 				= $this->get_var('jumlah');
		$nama_brg 			= $this->get_var('nama_brg');
		$kode_satuan		= $this->get_var('kode_satuan');   
		$note 					= $this->get_var('note');
		$kode_supp 			= $this->get_var('kode_supp');
		$harga_dasar  	= $this->get_var('harga_dasar');
		$nama_supp  		= $this->get_var('nama_supp');
		$status_item 		= $this->get_var('status_item');
		
		$_SESSION['input_brg']['kode_gk'] = $this->get_var('kode_gk');
		$_SESSION['input_brg']['keyw_sta'] = $this->get_var('keyw_sta');
		
		foreach($opt as $k => $v)
		{
			$data = array();
			
			$data['kode_brg'] = $kode_brg[$k];
			$data['kode_brg_asli'] = $kode_brg_asli[$k];
			$data['banyak'] = $banyak[$k];
			$data['nama_brg'] = $nama_brg[$k];
			$data['kode_satuan'] = $kode_satuan[$k];
			$data['note'] = $note[$k];
			$data['kode_supp'] = $kode_supp[$k];
			$data['harga_dasar'] = $harga_dasar[$k];
			$data['nama_supp'] = $nama_supp[$k];
			$data['status_item'] = $status_item[$k];
			
			$_SESSION['input_brg'][] = $data;
		}		
				
		die('<script languange="JavaScript">window.opener.location.reload(); window.close();</script>');
  }/*}}}*/
	
  /** list stok barang di ruangan */
   function sub_list_stok($base)/*{{{*/
  {
    $awal = $this->myutime();

    set_time_limit(0);
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    //B: use_db_mirror
    $this->_check_use_db_mirror($base);
    if($this->use_db_mirror == 't') {
        $db = $base->db; // simpan state $base->db ke variabel sementara
        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)
	      
	$base->dbQuery("set statement_timeout=0"); // no timeout
        $base->dbQuery("set work_mem to '1GB'"); // set work memory
     }
    //E: use_db_mirror


    //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    
    $kode_gk      = $this->get_var('kode_gk','0');
    $kode_golbrg  = $this->get_var('kode_golbrg');
    $kode_brg     = $this->get_var("kode_brg");
    $nama_brg     = $this->get_var("nama_brg");
    $tgl1         = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2         = $this->get_var('tgl2',date('d-m-Y')); 
    $mat_group    = $this->get_var('mat_group');
	  $tampil       = $this->get_var('tampil');
    $from         = $this->get_var('from');
    $gol 		  = $this->get_var('gol');
	  $coaid		  = $this->get_var('coaid');
	  $tgl_trans	  = $this->get_var('tgl_trans',date('d-m-Y'));
	  $is_aktif			= $this->get_var('is_aktif','x'); 
    $tot_show = $this->get_var('tot_show');
    $wacc_show = $this->get_var('wacc_show');
    $pna      = $this->get_var('pna');
    $jam      = $this->get_var('jam');
    $mod  = $this->get_var('mod');
    $id_barcode = $this->get_var('id_barcode');
    $is_asset = $this->get_var('is_asset','f');
    $not_nol = $this->get_var('not_nol'); 
    $only_ed = $this->get_var('only_ed');
    $kel_brg = $this->get_var('kel_brg');
    $kat_brg = $this->get_var('kat_brg');
    $generik = $this->get_var('paten_generik');
    $is_breakdown = $this->get_var('is_breakdown', 'f') == 't';
   
	if($from=='depo' || $from == 'apotek' ){
		$tpl = $base->_get_tpl('pharmacy_depot_stok_item_depo_new.html');
	}else{
	    $tpl = $base->_get_tpl('pharmacy_depot_stok_item_accounting.html');
	}

$notes='- Jumlah Total Stock adalah Total Stock Gudang akses <em> <span style="color:green"> '.$this->S['userdata']->real_name.'</span></em><br>
        - Sisa Stock menampilkan stock digudang lainnya ';


  $is_excel = $this->get_var('is_excel');
  if ($is_excel == 1 && $mod!='accounting_report_pharmacy_nh') 
  {
    //if ($this->S['userdata']->pid != 1){	 
    $this->no_format_money = true;    
    header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=stok_status_report.xls');
    //}
    //$tpl = $base->_get_tpl('pharmacy_depot_stok_item_excel.html');
    if($akses_kolom == true){
      $tpl = $base->_get_tpl('pharmacy_depot_stok_item_excel.html');
    }else{
      $tpl = $base->_get_tpl('pharmacy_depot_stok_item_depo_excel.html');
    }
  }else if($is_excel == 1 && $mod=='accounting_report_pharmacy_nh'){
    //if ($this->S['userdata']->pid != 1){	  
    $this->no_format_money = true;
	 
    header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=stok_status_report.xls');
    //}
    $tpl = $base->_get_tpl('pharmacy_depot_stok_item_accounting_excel.html');
  }

  	$jm = $this->get_var('h',date('H'));
      	$mt = $this->get_var('i',date('i'));
	$det = $this->get_var('i2',date('s'));
	$tgl_jam = $tgl_trans." $jm:$mt:$det";
  	$header_print = $this->temp_kop_surat($base);
     	$header_excel = $this->temp_kop_excel($base);
     	$tpl->assign(array(
        	'header_print' => ($is_excel != 1) ? $header_print : '',
        	'header_excel' => ($is_excel == 1) ? $header_excel : '',
		'PERIODE' => 'Periode: sampai dengan '.$tgl_jam,
	));

	//saveexcel
	$add_link = '';
	$arr = $this->P;
	foreach($arr as $k => $v)
	{
		if($k=='mod') $v='pharmacy_depot_nh';
		$add_link .= "&".$k."=".$v;
	}
	$arr = $this->Q;
	foreach($arr as $k => $v)
	{
		if($k=='mod') $v='pharmacy_depot_nh';
		$add_link .= "&".$k."=".$v;
	}
	$link_excel .= $add_link;
	 $save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Simpan ke excel').'" class="buttons"
                                           onClick="frm.is_excel.value=\'1\';frm.mod.value=\'pharmacy_depot_nh\';frm.tampil.value=\'yes\';frm.submit();">&nbsp;';
if($pna==1){
    $cmbpna     = "checked=checked";
}else{
    $cmbpna     = "";
}

   $tpl->assign(array(
	'SAVE_TO_EXCEL'	=> $save_to_excel,
    'VCHECKEDPNA'   =>$cmbpna,
		'D_GUDANG' => ($is_breakdown) ? '<th width="8%" rowspan="1">GUDANG</th>' : '',
		'D_NAMA_RAK' => ($is_breakdown) ? '<th width="8%" rowspan="1">NAMA RAK</th>' : '',
		'COLS_TOTAL_ALL' => ($is_breakdown) ? '7' : '6',
	));

	$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
                        $usergudang = @implode(",",unserialize($usergudang));                       

                        if($usergudang==''){
                        die("<script language='javascript'>
            window.alert('Harap Setting Gudang Terlebih dahulu !');
       //     window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&".MYSID."');
       		window.history.back(-1);
          </script>");
                }


    if($this->S['userdata']->is_admin=='f' && $this->S['userdata']->pid != -1897 && $this->S['userdata']->pid != -1084)
    {
      $q_gudang = $base->dbgetone("SELECT gudang FROM web_users WHERE pid = ".$this->S['userdata']->pid);
      $rs_gudang = unserialize($q_gudang);
    
      $gudang_gk = @implode(",",$rs_gudang);
    
      if($gudang_gk=='') 
        $gudang_user = " AND kode_otoritas_d IN (-9999999)";
      else
        $gudang_user = " AND kode_otoritas_d IN (".$gudang_gk.")";
    }
	
	
	
	if($from=='depo')
	{
		$vmod = 'room_depot';
		
		if($this->S['userdata']->is_admin=='f')
		{
			$d_gudang = $base->dbgetone("SELECT gudang FROM web_users WHERE pid = ".$this->S['userdata']->pid);
			$a_gudang = unserialize($d_gudang);
			
			$new_gudang = @implode(",",$a_gudang);
			
			if($new_gudang=='') 
				$sql_gudang = " AND kode_otoritas_d IN (-9999999)";
			else
				$sql_gudang = " AND kode_otoritas_d IN (".$new_gudang.")";
		}
	}
	elseif($from=='apotek')
	{
		$vmod = 'apotek_pharmacy_depot';
    		//$sql_gudang = $gudang_user;
	}
	else if ($from=='')
	{
		$vmod = 'pharmacy_depot';
    		//$sql_gudang = $gudang_user;
	}else{
      $vmod = 'pharmacy_depot_nh';

  }

  if($mod == 'accounting_report_pharmacy'){
    $vmod = 'accounting_report_pharmacy';
  }

    //XLS OR HTML FORMAT 
    $tpl->defineDynamicBlock(array('row'));

    $cek_granted = $base->dbGetone("SELECT gudang FROM web_users WHERE pid = ".$this->S['userdata']->pid); //Cari Dibuka Untuk Gudang Apa Saja
    if($cek_granted != "") {
    	$gudang['granted_for'] = implode(",", unserialize($cek_granted));
    } else {
    	$gudang['granted_for'] = "-99999999";
    }

    if($this->S['userdata']->is_admin=='f') {
    	$extend_sql = "AND b.kode_otoritas_d IN ({$gudang['granted_for']}) ";
    }

    $sql = "(SELECT 'ALL' AS nama_ruang,'0' AS kode_ruang) 
				UNION ALL
		    (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
             WHERE b.is_show='t' $sql_gudang  $extend_sql
			 ORDER BY b.otoritas_d)";
    $rs  = $base->dbquery($sql);
    
    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);
    
    $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT kode_golongan || ' | ' ||golongan,kode_golongan FROM mst_golongan ORDER BY kode_golongan)";
    $rst = $base->dbquery($sql);
    
	$sql = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '113%%%' and allow_post = 't'";
	$sql = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coaid IN (select coa_inv from mst_kel_brg WHERE is_fixed_asset IS NOT TRUE AND is_consignee IS NOT TRUE) and allow_post = 't' order by coacode";
    $coa = $base->dbquery($sql);
    
	$sql = "SELECT 'Semua' as status, 'x' as is_aktif
			UNION ALL
			SELECT 'Aktif' as status, 't' as is_aktif
			UNION ALL
			SELECT 'Non Aktif' as status, 'f' as is_aktif";
	$status = $base->dbquery($sql);

    $sql_material        = "(SELECT 'ALL' AS bentuk, '-1' AS kode_bentuk) UNION ALL (SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk)";
    $rs_material_group   = $base->dbQuery($sql_material); 
	$comb_material_group = $rs_material_group->getMenu2('mat_group',$mat_group,false,0,false,'class="textbox" id="mat_group"');

  $rstot = $base->dbquery("SELECT 'No (lebih cepat)','f' UNION ALL SELECT 'Yes (lebih lambat)','t'");
  $show_total = $rstot->getMenu2('tot_show',$tot_show,false,0,false,'class="textbox" id="tot_show"');
  $h1 = $this->get_var('h1','t');
  $rsh1 = $base->dbquery("SELECT 'Yes (paling cepat)','t' UNION ALL SELECT 'No (lambat)','f'");
  $show_h1 = $rsh1->getMenu2('h1',$h1,false,0,false,'class="textbox"');

  //tampilkan wacc
  $rswac = $base->dbquery("SELECT 'No (lebih cepat)','f' UNION ALL SELECT 'Yes (lebih lambat)','t'");
  $show_wacc = $rswac->getMenu2('wacc_show',$wacc_show,false,0,false,'class="textbox" id="wacc_show"');
  //tambah filter jam
      $dp= new dateparse;
      $jm = $this->get_var('h',date('H'));
      $mt = $this->get_var('i',date('i'));
      $det = $this->get_var('i2',date('s'));
      if($jam==1){
        $cmbjam     = "checked=checked";
       }else{
        $cmbjam     = "";
            }
        $tpl->Assign(array(
           'HOURS'     => $dp->get_combo_option_hour($jm),
           'MINUTES'   => $dp->get_combo_option_minute($mt),
           'SECOND'  => $dp->get_combo_option_minute($det),
           'VCHECKEDJAM'   =>$cmbjam,
         ));


      $checked_notnol = '';
     if($not_nol =='t'){
      $checked_notnol = 'checked="checked"';
     }

    $checked_onlyed = '';
     if($only_ed =='t'){
      $checked_onlyed = 'checked="checked"';
     }

  $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rs_kat = $base->dbquery($sql);   
 
	//var_dump($tgl_trans);


     $sql = "SELECT 'ALL' AS name, '' AS id UNION ALL
    		SELECT 'Aktif' AS name, 't' AS id UNION ALL
    		SELECT 'Tidak Aktif' AS name, 'f' AS id";
    $rs_statbrg = $base->dbQuery($sql);
   	$cb_statbrg = $rs_statbrg->getMenu2('is_aktif', $is_aktif, false, false, 0, 'class="textbox" id="is_aktif"');
//B:icep
    $sql_katbrg = "select kel_brg,kel_brg from mst_kel_brg WHERE is_fixed_asset IS NOT TRUE AND is_consignee IS NOT TRUE ORDER BY kel_brg";
    $rs_katbrg=$base->dbQuery($sql_katbrg); 
   	$cb_katbrg = $rs_katbrg->getMenu2('kat_brg',$kat_brg,true,0,true,'class="textbox" id="kat_brg" ');
$sqls = "SELECT 'ALL' AS name, -1 AS id UNION
			SELECT 'Stok Kosong' AS name, 0 AS id UNION
			SELECT 'Stok Isi' AS name, 1 AS id
			ORDER BY id";
    $rss = $base->dbquery($sqls);
    $cbstok = $rss->getMenu2('tampil_stok', $tampil_stok, false, false, 0, 'class="textbox" id="tampil_stok"');
	
    $tpl->assign(array(
	'VMOD'            => $vmod,
	'VFROM'           => $from,
	'LIST'            => ($is_breakdown) ? $base->getLang('Stok Barang Di Ruangan (Detail Gudang)') : $base->getLang('Stok Barang Di Ruangan'),
	'MODE'            => $mode,
	'VKODE_BRG'       => $kode_brg,
	'VNAMA_BRG'       => $nama_brg,
	'CB_MATERIAL'     => $comb_material_group,
  'SUBT'             => $show_total,
  'SUBT2'             => $show_h1,
	'AMOUNT'          => $base->getLang('Amount'),
	'Nama Barang'     => $base->getLang('Nama Barang'),
	'Kode Barang'     => $base->getLang('Kode Barang'),
	'Coa Inven'		  => $base->getLang('Coa Inventory'),
	'Tgl Trans'		  => $base->getLang('Tgl Transaksi'),
	'AWAL'            => $base->getLang('Awal'),
	'AKHIR'           => $base->getLang('Akhir'),
	'VTGL1'           => $tgl1,
	'VTGL2'           => $tgl2,
	'TIPE_ITEM'       => $base->getLang('Tipe Item'),
	'GUDANG'          => $base->getLang('Ruangan'),
	'SEMUA_GDG'       => $base->getLang('Semua'),
	'View'            => $base->getLang('View'),
	'KODE'            => $base->getLang('Kode'),
	'NM_ITEM'         => $base->getLang('Nama Item'),
	'TERSEDIA'        => $base->getLang('Tersedia'),
	'DLM_PESANAN'     => $base->getLang('Dlm Pesanan'),
	'UNIT'            => $base->getLang('Satuan'),
	'Golongan'        => $base->getLang('Golongan'),
	'Material Group'  => $base->getLang('Material Group'),
	'Komoditi'        => $base->getLang('Komoditi'),
	'STOK'            => $base->getLang('TOTAL STOK'),
  'STOK RUANGAN'    => $base->getLang('STOK RUANGAN'),
  'STOK_1'          => $base->getLang('GUDANG UTAMA'),
  'STOK_77'         => $base->getLang('FARMASI RANAP BASEMENT'),
  'STOK_73'         => $base->getLang('LINEN'),
  'STOK_78'         => $base->getLang('FARMASI RAJAL 1'),
  'STOK_29'         => $base->getLang('RG OPERASI'),
  'STOK_OTHER'         => $base->getLang('OTHER'),
	'EXP'             => $base->getLang('Expired'),
	'SISA STOK'       => $base->getLang('SISA STOK'),
	'MIN'             => $base->getLang('Min Qty'),
	'ACTION'          => $base->getLang('ACTION'),
	'Golongan'        => $base->getLang('Golongan'),
	'GOL2'			  => $base->getLang('Tampilkan'),
	'SGUDANG'         => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox', id='kode_gk'"),
	'KEL_BRG'         => $rst->getMenu2('kode_golbrg',$kode_golbrg,false,false,0,"class='textbox' id='kode_golbrg'"),
	'CB_GOL2'		  => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox' id='gol'"),
	'CBCOAID'		  => $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'"),
	'CMBSTATUSBARANG' => $status->getMenu2('is_aktif',$is_aktif,false,false,0,"class='textbox' id='status'"),
	'tgl_trans'		  => $tgl_trans,
  'VWACC'         => $show_wacc,
  'VID_BARCODE'     => $id_barcode,
  'VCHECKEDNOTNOL'    => $checked_notnol,
  'VCHECKEDONLYED'    => $checked_onlyed,
  'CKAT'        => $rs_kat->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
	'SID'             => MYSID,
  'VNOTES'    =>$notes,
  'CB_KATBRG'       => $cb_katbrg,//icep
  'CB_STATBRG'	  => $cb_statbrg,
  'CHKGENERIK0'   => $generik == '0' ? 'selected="selected"' : '',
  'CHKGENERIK1'   => $generik == '1' ? 'selected="selected"' : '',
  'CHKGENERIK2'   => $generik == '2' ? 'selected="selected"' : '',
  'CHKGENERIK3'   => $generik == '3' ? 'selected="selected"' : '',
  'CHKGENERIK4'   => $generik == '4' ? 'selected="selected"' : '',
'CB_STOK'   		=> $cbstok
    ));
    $sh_tall = "none";
        
    if($tampil=='yes')
    {
      //check: kalau kode_gk dan kode_brg null maka stop!
      if ( ($kode_brg=='') && ($kode_gk=='0') && ($gol=='') && ($id_barcode=='') && ($kat_brg==''))
      {
        die("<script>alert('Harap mengisi salah satu dari kode barang atau kode gudang atau kategori barang atau Jenis Barang!');history.go(-1);</script>");
      }

      //check: kalau tampil total tapi wacc tidak tampil maka stop!
      if (($wacc_show=='f') && ($tot_show=='t'))
      {
        die("<script>alert('Harap tampilkan WACC bila ingin melihat Sub Total!');history.go(-1);</script>");
      }


      if ($wacc_show == 't')
      {
        if($kode_gk=='0')
        {
            $addSQL    = "";
            $add_field = "";
            $add_join2 = " AND dd.kode_gk=-100";
            $add_fields = "SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc,
                           --(SUM(aa.debet - aa.credit)) as debminkredit,
                           /*SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END * SUM(aa.vol*bb.isikecil) AS debminkredit,  --tid:251696*/
													 SUM(aa.debet - aa.credit) AS debminkredit,
                          round( SUM(aa.vol*bb.isikecil),4) AS stok,
                          round( SUM(CASE WHEN (aa.kode_gk = 29) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) AS stok_29,
                          round( SUM(CASE WHEN (aa.kode_gk = 1) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_1,
                           round(SUM(CASE WHEN (aa.kode_gk = 77) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_77,
                           round(SUM(CASE WHEN (aa.kode_gk = 73) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_73,
                           round(SUM(CASE WHEN (aa.kode_gk = 78) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_78,
                          round( SUM(CASE WHEN (aa.kode_gk NOT IN(1,77,78,29)) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_other,
                           --start
                           round(SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS volume_expired,
                          round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil)::NUMERIC END),4)  AS volume_sisa
                           --end
                            ";
        }    
        else
        {
            //$addSQL    = " AND aa.kode_gk={$kode_gk}";
            $addSQL    = "";
            $add_join2 = " AND dd.kode_gk=$kode_gk";
            $add_fields = "SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc, 
                           --SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.debet - aa.credit ELSE 0 END) as debminkredit, 
                           SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END) * SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.debet - aa.credit ELSE 0 END) / CASE WHEN SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END)=0 THEN 1 ELSE SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END) END AS debminkredit,
                            round(SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END),4)  AS stok,
                          round( SUM(CASE WHEN (aa.kode_gk = 29) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) AS stok_29,

                            round(SUM(CASE WHEN (aa.kode_gk = 1) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_1,
                            round(SUM(CASE WHEN (aa.kode_gk = 77) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_77,
                            round(SUM(CASE WHEN (aa.kode_gk = 73) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_73,
                            round(SUM(CASE WHEN (aa.kode_gk = 78) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_78,
                            round(SUM(CASE WHEN (aa.kode_gk NOT IN(1,77,78,29)) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_other,
                           --start
                            round(SUM(CASE WHEN date(aa.reff_date) <= date(now()) AND aa.kode_gk=$kode_gk THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS volume_expired,
                           round(SUM(CASE WHEN date(aa.reff_date) > date(now()) AND aa.kode_gk=$kode_gk THEN (aa.vol*bb.isikecil)::NUMERIC  ELSE 0 END),4)  AS volume_sisa
                           --end
                          ";
        }
      }
      else
      {
        if($kode_gk=='0')
        {
            $addSQL    = "";
            if($this->S['userdata']->is_admin=='f' && $this->S['userdata']->pid != -1897 && $this->S['userdata']->pid != -1084){
              $addSQL    = " AND aa.kode_gk in (".$gudang_gk.")";
            }
            $add_join2 = " AND 1=2";
        }
        else
        {
            $addSQL    = " AND aa.kode_gk={$kode_gk}";
            $add_join2 = " AND dd.kode_gk=$kode_gk";
        }

            if($this->S['userdata']->is_admin=='f' && $this->S['userdata']->pid != -1897 && $this->S['userdata']->pid != -1084){
              $stokall = "round(SUM(CASE WHEN (aa.kode_gk in (".$gudang_gk.")) THEN aa.vol*bb.isikecil ELSE 0 END),4)  AS stok,";
            }else{
              $stokall = " round( SUM(aa.vol*bb.isikecil::NUMERIC),4) AS stok,";
            }

            $add_field = "";
            $add_fields = "0 AS wacc, 
                           0 as debminkredit,
                           --round(SUM(aa.vol*bb.isikecil)::NUMERIC,4) AS stok,
                          ".$stokall."
                          round( SUM(CASE WHEN (aa.kode_gk = 1) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_1,
                           round(SUM(CASE WHEN (aa.kode_gk = 77) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_77,
                           round(SUM(CASE WHEN (aa.kode_gk = 73) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_73,
                           round(SUM(CASE WHEN (aa.kode_gk = 78) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_78,
                            round(SUM(CASE WHEN (aa.kode_gk = 29) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_29,
                           round(SUM(CASE WHEN (aa.kode_gk NOT IN(1,77,78,29)) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_other,
                           --start
                          round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS volume_expired,
                          round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil::NUMERIC) END),4) AS volume_sisa
                            --end
                            ";

      }
        
        if($kode_brg!='')
            $addSQL .= " AND aa.kode_brg='$kode_brg'"; 
        
        if($kode_golbrg!='-1')
            $addSQL .= " AND cc.kode_golbrg='$kode_golbrg'";
            
        if (($nama_brg!='') && ($kode_brg==''))
            $addSQL .= " AND lower(cc.nama_brg) LIKE lower('%".trim($nama_brg)."%')";
      
        if($mat_group!='-1')
            $addSQL .= " AND cc.kode_benbrg='{$mat_group}'";
     
        if($gol!="")
		{
			if($gol=="1")
			{
				$addSQL .= " AND cc.is_logistik='t'";
			}
			elseif($gol=="2")
			{
				$addSQL .= "  AND cc.is_logistik='f'";
			}
		}	
        
		if($coaid!=""){
			$coaadd1 = " AND aa.coaid = $coaid ";
			$coaadd2 = " AND ee.coa_inv = $coaid ";
		}


		if($is_aktif!='x')
			$addSQL .= " AND cc.is_aktif = '".$is_aktif."' ";

        if($pna==1)
            $addSQL .= " AND cc.pna='t'";

      
          $having_nol = "";
        /*if($kode_gk == '-3'){
          $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
        }else if($not_nol == 't'){
          $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
        }*/

          if($kode_gk == '-3'){
            $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
          }else if ($not_nol == 't' && $only_ed !=''){
            $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 AND round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) > 0 ";
          }else if($not_nol == 't' && $only_ed ==''){
            $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
          }else if($not_nol != 't' && $only_ed !=''){
            $having_vol = " HAVING round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) > 0 ";
          }
      
        $tgljam="";
        if ($jam==1)
              { 
               $tgltemp=explode("-",$this->get_var('tgl_trans'));
               $tgljam=$tgltemp[2]."-".$tgltemp[1]."-".$tgltemp[0]." ".$jm.":".$mt.":".$det;
               $addSQL .= " AND (aa.trans_date) <= '$tgljam' "; 
              }
            else
              {
               $addSQL .= " AND date(aa.trans_date) <= date('$tgl_trans')";
              }

        if($id_barcode !=''){
          $addSQL .= " AND cc.mbid = ".$id_barcode;
        }

        $addkat = "";
        if($kat_brg !=''){
          $addkat = " AND ee.kel_brg = '".$kat_brg."'";
					$coainvs = $base->dbGetOne("SELECT coa_inv FROM mst_kel_brg WHERE kel_brg = '".$kat_brg."' ");
					$addkat .= " AND ee.coa_inv = $coainvs ";
				}

	if($generik !='0' && $generik !=''){
	  $add_generik = "AND cc.generik='".$generik."'";
	}

	if ($is_breakdown) {
		$add_join2 = "";
		$add_fields .= ", hh.otoritas_d, ii.nama_rak";
		$addGROUP .= ", hh.kode_otoritas_d, ii.mrpid";
		$addJOIN .= " LEFT JOIN mst_otoritas_d hh ON (aa.kode_gk = hh.kode_otoritas_d)
			LEFT JOIN mst_rak_penyimpanan ii ON dd.mrpid = ii.mrpid";
	}

        $filter_asset =($is_asset=='t')?" AND COALESCE(ee.is_fixed_asset,'f')='t'":" AND COALESCE(ee.is_fixed_asset,'f')='f'";
		//else $coainv = str_replace("}","",str_replace("{","",$base->dbgetone("SELECT array(SELECT DISTINCT coa_inv FROM mst_kel_brg)")));
        $sql = "SELECT s.*, ff.golongan FROM (
          
          SELECT aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, gg.bentuk AS material, MAX(dd.stok_min) AS stok_min,
                    $add_fields 
                FROM 
				    gl_transdetail aa
					INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
					INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.is_fixed_asset IS NOT TRUE AND ee.is_consignee IS NOT TRUE AND ee.coa_inv=aa.coaid {$coaadd2} $addkat)
					LEFT JOIN mst_bentuk gg ON(gg.kode_bentuk=cc.kode_benbrg)
					LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk $add_join2)
					{$addJOIN}
                WHERE 1=1 
                    {$addSQL} $add_generik
					{$coaadd1}
					---AND aa.coaid IN ($coainv)
					AND date(aa.trans_date) <= date('$tgl_trans')
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  -- AND aa.vol != 0
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, gg.bentuk {$addGROUP}
                --HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0
                  $having_vol

        ) s
	INNER JOIN mst_golongan ff ON(ff.kode_golongan=s.kode_golbrg)
	 	
				ORDER BY s.nama_brg";

      	//new summary report
        $base->kcfg['soft_error'] = true;
       
        //special case
	$h1 = 't';
        if ($h1 == 't')
        {
          $sql = str_replace('v_gl_transdetail_inventory','inventory_daily',$sql);
          $sql = str_replace('gl_transdetail','inventory_daily',$sql);
          //$sql = str_replace('--start','/*',$sql);
          //$sql = str_replace('--end',"*/
              //round(SUM(aa.volume_expired),4)  AS volume_expired, round(SUM(aa.volume_sisa),4)  AS volume_sisa
              //",$sql);
        }
        ////////
        $base->dbquery("set work_mem to '400MB'");

	
		#echo 'TEST!!<br><pre>'.$sql.'</pre>';
		//die();
//        $base->db->debug = true;
        //luki: buat di temporary table spy saat sum() bisa query ke temposrary table
        $base->db->beginTrans();
	/*
	$sqltmp = "CREATE temporary table my_inventory_tmp AS $sql";
        $base->dbquery($sqltmp);
	$sqlnew = "SELECT * FROM my_inventory_tmp";*/
		
        $p = new TeraNavbar($base);
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel == 1) 
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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
		
		if ($rs->recordCount()<1)
        {
			$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
		}
    elseif ($tot_show == 't')
    {
			//hitung total tanpa limit query
			$sh_tall = "";
			$tavg = $tamount = $tstok = $texpired = $tsisa = $amount_manual = 0;
      
			if($gol == "1" && $coaid == ""){
				$sqlmj = "SELECT SUM(b.debet - b.credit) as amount_manual FROM gl_trans a
					JOIN gl_transdetail b ON a.gltid = b.gltid
					WHERE DATE(a.trans_date) <= DATE('$tgl_trans')
					AND b.coaid = 5153";
	
				$rsmj = $base->dbQuery($sqlmj);
				$amount_manual = 0;
			}
				
			$sqlc = "SELECT SUM(x.debminkredit) as debminkredit--SUM(x.wacc * x.stok) as debminkredit
					 FROM (".$sql.") x ";

			$rsx = $base->dbquery($sqlc);
			$tamount  = floatval($rsx->fields['debminkredit']) + floatval($amount_manual);
			$tpl->assign(array(
				'T_VAMOUNT'     => ($is_excel == 1) ? number_format($tamount, 0,'.','') : number_format($tamount, 0,',','.'),
			));
		}
    	
	$amount_semua = 0;
        while (!$rs->EOF)
        {
    		$del_ref  = "<a href=\"#\" onclick=\"NewWindow('?mod=pharmacy_depot_detail_stok&cmd=detail_stok_rev&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&coaid=".$coaid."&tgl_trans=".$tgl_trans."&kode_golbrg=".$kode_golbrg."&mat_group=".$mat_group."&kode_gk=".$kode_gk."&gol=".$gol."&tgljam=".$tgljam."&nama_brg=".$nama_brg."&".MYSID."','detail_stok','600','500','yes');\">[Detail]</a>" ;
		
            $stok_min = ($rs->fields['stok_min']=='')?'0':$rs->fields['stok_min'];
            
            if(($kode_gk!='0') AND (($rs->fields['volume_sisa']-$stok_min)<=0))
                $alert_kurang = "";
            else
                $alert_kurang = "";
           	
	    if($rs->fields['is_aktif']!='t')
                $alert_kurang = "style='color: red;'";
            else
                $alert_kurang = "";		

			//echo $rs->fields['debminkredit']." ".$rs->fields['stok']."<br>";
		if($rs->fields['stok']==0) $stoknya = 1; else  $stoknya = $rs->fields['stok'];
		//if($is_breakdown){
			$avg = $base->dbGetOne("SELECT get_avg_value_by_date_new('".$rs->fields['kode_brg']."','$tgl_trans')");			
		//}else{
         	//	$avg      = $rs->fields['wacc'];//$rs->fields['debminkredit']/$stoknya;
		//}
			//if($avg<0) $avg = $avg * -1;

			/*
			CATATAN WAJIB DIBACA
            amount tetap make debminkredit, kl dipaksakan qty*wac maka akan ada potensi berbeda dengan neraca, 
            karena ada beberapa item yg kondisinya secara stok 0, tetepi secara debet credit ada nilainya
			khusus tuk wac per gudang tidak bisa dipaksakan tampil, jika dipaksakan nominalnya akan aneh ada yg minus positif kegedean dll
			makanya sebaiknya tuk nominal sebaiknya disarankan ke user menggunakan all gudang, filter COA
            */
            //$amount2  = $rs->fields['debminkredit'];//$rs->fields['stok']*round($avg,2);//$rs->fields['debminkredit'];
	    

	    $amount2  = $rs->fields['debminkredit'];
	    if($is_breakdown == 't' && $is_excel == 1) {
                    $amount2 = $avg * ($rs->fields['stok'] * 1);
                    $amount_semua += $amount2;
            }

            if ($wacc_show == 'f')
            {
              $VAVG = '';
              $VAMOUNT = '';
            }
            else
	    {
	      	
                if($avg < 0 AND floatval($avg) > -0.9){
                        $avg = 0;
                }
              //$VAVG = ($is_excel == 1) ? number_format($avg, 0, '', '') : number_format($avg,0,',','.');
              //$VAMOUNT = ($is_excel == 1) ? number_format($amount2,0,'','') : number_format($amount2,0,',','.');
              $VAVG = ($is_excel == 1) ? number_format($avg,4,'.','') : number_format($avg,0,',','.');
              $VAMOUNT = ($is_excel == 1) ? number_format($amount2,4,'.','') : number_format($amount2,0,',','.');
	    }

	    if($is_breakdown == 't'){
		
                if($avg < 0 AND floatval($avg) > -0.9){
                        $avg = 0;
                }

		$avg = (float)$avg;    
		
		$VAVG = number_format($avg, 4, '.', ''); // "1.2346"	
		$VAMOUNT = $avg * ($rs->fields['stok'] * 1);//number_format($avg * ($rs->fields['stok'] * 1),4,'.','');
	    }
 
            if($rs->fields['pna']=='t'){
                $color  = "color:blue";
            }else{
                $color  = "";
            }
      
            if(($kode_gk!='0') AND (($rs->fields['volume_sisa']-$stok_min)<=0))
                $color = "";
            
            if($rs->fields['is_aktif']!='t')
                $color = "color: red;";
 
	    $tpl->assignDynamic('row', array(
            'COLORPNA'   => $color,
			'CODES'       => $rs->fields['kode_brg'],
			'NAME'        => $rs->fields['nama_brg'],
			'VSTOK'       => $rs->fields['stok'] * 1,
      'VSTOK_1'       => $rs->fields['stok_1'] * 1,
      'VSTOK_77'       => round($rs->fields['stok_77'] * 1),
      'VSTOK_73'       => round($rs->fields['stok_73'] * 1),
      'VSTOK_78'       => round($rs->fields['stok_78'] * 1),
      'VSTOK_29'       => round($rs->fields['stok_29'] * 1),

      'VSTOK_OTHER'       => $rs->fields['stok_other'] * 1,
			'VEXPIRED'    => $rs->fields['volume_expired'] * 1,
			'VSISA'       => $rs->fields['volume_sisa'] * 1,
			'VAVG'        => $VAVG,
			'VAMOUNT'     => $VAMOUNT,
			'MIN_UNIT'    => ($kode_gk=='0')?"-":$stok_min,
			'UNIT'        => $rs->fields['kode_satuan'],
			'VGOL'        => $rs->fields['kode_golbrg'].' | '.$rs->fields['golongan'],
			'VMATERIAL'   => $rs->fields['material'],
			'VKOMODITI'   => $rs->fields['komoditi'],
			'DETAIL'      => $del_ref,
			'ALERT'       => $alert_kurang,
			'VAKTIF'      => ($rs->fields['is_aktif']=='t')?"yes":"no",
			'VGUDANG' 		=> ($is_breakdown) ? '<td>'.$rs->fields['otoritas_d'].'</td>' : '',
			'VNAMA_RAK' 	=> ($is_breakdown) ? '<td>'.$rs->fields['nama_rak'].'</td>' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
	if($is_breakdown == 't' && $is_excel == 1) {
                $tpl->assign(array(
                        'T_VAMOUNT'     => $amount_semua,
                ));
        }
    }
    else
    {
        $tpl->assign(array('row'=>'','PREVNEXT'=>''));    
    }

        $base->db->rollbackTrans();
        $base->dbquery("set work_mem to DEFAULT");
        $akhir = $this->myutime();
        //if ($this->S['userdata']->pid == 1)  echo "<br>DEBUG: time needed: ".($akhir - $awal) . 'detik<br>';

	$tpl->assign(array(
	'SH_TALL' => $sh_tall,
	));	
    $this->tpl = $tpl;
  }/*}}}*/


  function sub_list_stok_rekap($base)/*{{{*/
  {
    $awal = $this->myutime();

    set_time_limit(0);
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    //B: use_db_mirror
    $this->_check_use_db_mirror($base);
		# sementara 1==2 sebelum convert ke konsep CTE. karena DB mirroring readonly gabisa CREATE TEMPORARY
    if($this->use_db_mirror == 't' && 1==2) {
        $db = $base->db; // simpan state $base->db ke variabel sementara
        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

        $base->dbQuery("set statement_timeout=0"); // no timeout
        $base->dbQuery("set work_mem to '1GB'"); // set work memory
     }
    //E: use_db_mirror
 

    #if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    
    $kode_gk      = $this->get_var('kode_gk','0');
    $kode_golbrg  = $this->get_var('kode_golbrg');
    $kode_brg     = $this->get_var("kode_brg");
    $nama_brg     = $this->get_var("nama_brg");
    $tgl1         = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2         = $this->get_var('tgl2',date('d-m-Y')); 
    $mat_group    = $this->get_var('mat_group');
	  $tampil       = $this->get_var('tampil');
    $from         = $this->get_var('from');
    $gol 		  = $this->get_var('gol',2);
	  $coaid		  = $this->get_var('coaid');
	  $tgl_trans	  = $this->get_var('tgl_trans',date('d-m-Y'));
	  $is_aktif			= $this->get_var('is_aktif','x'); 
    $tot_show = $this->get_var('tot_show');
    $wacc_show = $this->get_var('wacc_show');
    $pna      = $this->get_var('pna');
    $jam      = $this->get_var('jam');
    $mod  = $this->get_var('mod');
    $id_barcode = $this->get_var('id_barcode');
    $is_asset = $this->get_var('is_asset','f');
    $not_nol = $this->get_var('not_nol'); 
    $only_ed = $this->get_var('only_ed');
    $kel_brg = $this->get_var('kel_brg');
    $kat_brg = $this->get_var('kat_brg');
    $generik = $this->get_var('paten_generik');
   
	if($from=='depo' || $from == 'apotek' ){
		$tpl = $base->_get_tpl('pharmacy_depot_stok_item_depo_new.html');
	}else{
	    $tpl = $base->_get_tpl('pharmacy_depot_stok_item_accounting_rekap.html');
	}

$notes='- Jumlah Total Stock adalah Total Stock Gudang akses <em> <span style="color:green"> '.$this->S['userdata']->real_name.'</span></em><br>
        - Sisa Stock menampilkan stock digudang lainnya ';


	$is_excel = $this->get_var('is_excel');
  if ($is_excel == 1 && $mod!='accounting_report_pharmacy_nh') 
  {
    header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=stok_status_report.xls');
    //$tpl = $base->_get_tpl('pharmacy_depot_stok_item_excel.html');
    if($akses_kolom == true){
      $tpl = $base->_get_tpl('pharmacy_depot_stok_item_excel.html');
    }else{
      $tpl = $base->_get_tpl('pharmacy_depot_stok_item_depo_excel.html');
    }
  }else if($is_excel == 1 && $mod=='accounting_report_pharmacy_nh'){
    header('content-type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=stok_status_report.xls');
    $tpl = $base->_get_tpl('pharmacy_depot_stok_item_accounting_rekap_excel.html');
  }

  	$jm = $this->get_var('h',date('H'));
        $mt = $this->get_var('i',date('i'));
        $det = $this->get_var('i2',date('s'));
        $tgl_jam = $tgl_trans." $jm:$mt:$det";
        $header_print = $this->temp_kop_surat($base);
        $header_excel = $this->temp_kop_excel($base);
        $tpl->assign(array(
                'header_print' => ($is_excel != 1) ? $header_print : '',
                'header_excel' => ($is_excel == 1) ? $header_excel : '',
                'PERIODE' => 'Periode: sampai dengan '.$tgl_jam,
        ));

	//saveexcel
	$add_link = '';
	$arr = $this->P;
	foreach($arr as $k => $v)
	{
		if($k=='mod') $v='pharmacy_depot_nh';
		$add_link .= "&".$k."=".$v;
	}
	$arr = $this->Q;
	foreach($arr as $k => $v)
	{
		if($k=='mod') $v='pharmacy_depot_nh';
		$add_link .= "&".$k."=".$v;
	}
	$link_excel .= $add_link;
	 $save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Simpan ke excel').'" class="buttons"
                                           onClick="frm.is_excel.value=\'1\';frm.mod.value=\'pharmacy_depot_nh\';frm.tampil.value=\'yes\';frm.submit();">&nbsp;';
if($pna==1){
    $cmbpna     = "checked=checked";
}else{
    $cmbpna     = "";
}

   $tpl->assign(array(
	'SAVE_TO_EXCEL'	=> $save_to_excel,
    'VCHECKEDPNA'   =>$cmbpna,
	));

	/*$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
                        $usergudang = @implode(",",unserialize($usergudang));                       

                        if($usergudang==''){
                        die("<script language='javascript'>
            window.alert('Harap Setting Gudang Terlebih dahulu !');
       //     window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&".MYSID."');
       		window.history.back(-1);
          </script>");
                }	
*/	
	if($from=='depo')
	{
		$vmod = 'room_depot';
		
	}
	elseif($from=='apotek')
	{
		$vmod = 'apotek_pharmacy_depot';
    		//$sql_gudang = $gudang_user;
	}
	else if ($from=='')
	{
		$vmod = 'pharmacy_depot';
    		//$sql_gudang = $gudang_user;
	}else{
      $vmod = 'pharmacy_depot_nh';

  }

  if($mod == 'accounting_report_pharmacy'){
    $vmod = 'accounting_report_pharmacy';
  }

    //XLS OR HTML FORMAT 
    $tpl->defineDynamicBlock(array('row'));

    $sql = "(SELECT 'ALL' AS nama_ruang,'0' AS kode_ruang) 
				UNION ALL
			(SELECT 'GUDANG RANAP' AS nama_ruang,'1' AS kode_ruang) 
				UNION ALL
			(SELECT 'GUDANG RAJAL' AS nama_ruang,'2' AS kode_ruang) 
			 ORDER BY kode_ruang";
    $rs  = $base->dbquery($sql);
    
    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);
    
    $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT kode_golongan || ' | ' ||golongan,kode_golongan FROM mst_golongan ORDER BY kode_golongan)";
    $rst = $base->dbquery($sql);
    
	$sql = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '113%%%' and allow_post = 't'";
	$sql = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coaid IN (6301,6302) and allow_post = 't' order by coacode";
    $coa = $base->dbquery($sql);
    
	$sql = "SELECT 'Semua' as status, 'x' as is_aktif
			UNION ALL
			SELECT 'Aktif' as status, 't' as is_aktif
			UNION ALL
			SELECT 'Non Aktif' as status, 'f' as is_aktif";
	$status = $base->dbquery($sql);

    $sql_material        = "(SELECT 'ALL' AS bentuk, '-1' AS kode_bentuk) UNION ALL (SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk)";
    $rs_material_group   = $base->dbQuery($sql_material); 
	$comb_material_group = $rs_material_group->getMenu2('mat_group',$mat_group,false,0,false,'class="textbox" id="mat_group"');

	$rstot = $base->dbquery("SELECT 'No (lebih cepat)','f' UNION ALL SELECT 'Yes (lebih lambat)','t'");
	$show_total = $rstot->getMenu2('tot_show',$tot_show,false,0,false,'class="textbox" id="tot_show"');
	$h1 = $this->get_var('h1','f');
	$rsh1 = $base->dbquery("SELECT 'Yes (paling cepat)','t' UNION ALL SELECT 'No (lambat)','f'");
	$show_h1 = $rsh1->getMenu2('h1',$h1,false,0,false,'class="textbox"');

	//tampilkan wacc
	$rswac = $base->dbquery("SELECT 'No (lebih cepat)','f' UNION ALL SELECT 'Yes (lebih lambat)','t'");
	$show_wacc = $rswac->getMenu2('wacc_show',$wacc_show,false,0,false,'class="textbox" id="wacc_show"');
	//tambah filter jam
	$dp= new dateparse;
	$jm = $this->get_var('h',date('H'));
	$mt = $this->get_var('i',date('i'));
	$det = $this->get_var('i2',date('s'));
	if($jam==1){
	$cmbjam     = "checked=checked";
	}else{
	$cmbjam     = "";
	    }
	$tpl->Assign(array(
	   'HOURS'     => $dp->get_combo_option_hour($jm),
	   'MINUTES'   => $dp->get_combo_option_minute($mt),
	   'SECOND'  => $dp->get_combo_option_minute($det),
	   'VCHECKEDJAM'   =>$cmbjam,
	 ));


	$checked_notnol = '';
	if($not_nol =='t'){
	$checked_notnol = 'checked="checked"';
	}

    $checked_onlyed = '';
     if($only_ed =='t'){
      $checked_onlyed = 'checked="checked"';
     }

  $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rs_kat = $base->dbquery($sql);   
 
	//var_dump($tgl_trans);


     $sql = "SELECT 'ALL' AS name, '' AS id UNION ALL
    		SELECT 'Aktif' AS name, 't' AS id UNION ALL
    		SELECT 'Tidak Aktif' AS name, 'f' AS id";
    $rs_statbrg = $base->dbQuery($sql);
   	$cb_statbrg = $rs_statbrg->getMenu2('is_aktif', $is_aktif, false, false, 0, 'class="textbox" id="is_aktif"');
//B:icep
    $sql_katbrg = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";
    $rs_katbrg=$base->dbQuery($sql_katbrg); 
   	$cb_katbrg = $rs_katbrg->getMenu2('kat_brg',$kat_brg,true,0,true,'class="textbox" id="kat_brg" ');
$sqls = "SELECT 'ALL' AS name, -1 AS id UNION
			SELECT 'Stok Kosong' AS name, 0 AS id UNION
			SELECT 'Stok Isi' AS name, 1 AS id
			ORDER BY id";
    $rss = $base->dbquery($sqls);
    $cbstok = $rss->getMenu2('tampil_stok', $tampil_stok, false, false, 0, 'class="textbox" id="tampil_stok"');
	
    $tpl->assign(array(
	'VMOD'            => $vmod,
	'VFROM'           => $from,
	'LIST'            => $base->getLang('Stok Barang Di Ruangan'),
	'MODE'            => $mode,
	'VKODE_BRG'       => $kode_brg,
	'VNAMA_BRG'       => $nama_brg,
	'CB_MATERIAL'     => $comb_material_group,
  'SUBT'             => $show_total,
  'SUBT2'             => $show_h1,
	'AMOUNT'          => $base->getLang('Amount'),
	'Nama Barang'     => $base->getLang('Nama Barang'),
	'Kode Barang'     => $base->getLang('Kode Barang'),
	'Coa Inven'		  => $base->getLang('Coa Inventory'),
	'Tgl Trans'		  => $base->getLang('Tgl Transaksi'),
	'AWAL'            => $base->getLang('Awal'),
	'AKHIR'           => $base->getLang('Akhir'),
	'VTGL1'           => $tgl1,
	'VTGL2'           => $tgl2,
	'TIPE_ITEM'       => $base->getLang('Tipe Item'),
	'GUDANG'          => $base->getLang('Ruangan'),
	'SEMUA_GDG'       => $base->getLang('Semua'),
	'View'            => $base->getLang('View'),
	'KODE'            => $base->getLang('Kode'),
	'NM_ITEM'         => $base->getLang('Nama Item'),
	'TERSEDIA'        => $base->getLang('Tersedia'),
	'DLM_PESANAN'     => $base->getLang('Dlm Pesanan'),
	'UNIT'            => $base->getLang('Satuan'),
	'Golongan'        => $base->getLang('Golongan'),
	'Material Group'  => $base->getLang('Material Group'),
	'Komoditi'        => $base->getLang('Komoditi'),
	'STOK'            => $base->getLang('TOTAL STOK'),
  'STOK RUANGAN'    => $base->getLang('STOK RUANGAN'),
  'STOK_1'          => $base->getLang('GUDANG UTAMA'),
  'STOK_77'         => $base->getLang('FARMASI RANAP BASEMENT'),
  'STOK_73'         => $base->getLang('LINEN'),
  'STOK_78'         => $base->getLang('FARMASI RAJAL 1'),
  'STOK_29'         => $base->getLang('RG OPERASI'),
  'STOK_OTHER'         => $base->getLang('OTHER'),
	'EXP'             => $base->getLang('Expired'),
	'SISA STOK'       => $base->getLang('SISA STOK'),
	'MIN'             => $base->getLang('Min Qty'),
	'ACTION'          => $base->getLang('ACTION'),
	'Golongan'        => $base->getLang('Golongan'),
	'GOL2'			  => $base->getLang('Tampilkan'),
	'SGUDANG'         => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox', id='kode_gk'"),
	'KEL_BRG'         => $rst->getMenu2('kode_golbrg',$kode_golbrg,false,false,0,"class='textbox' id='kode_golbrg'"),
	'CB_GOL2'		  => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox' id='gol'"),
	'CBCOAID'		  => $coa->getMenu2('coaid',$coaid,false,false,0,"class='textbox' id='coaid'"),
	'CMBSTATUSBARANG' => $status->getMenu2('is_aktif',$is_aktif,false,false,0,"class='textbox' id='status'"),
	'tgl_trans'		  => $tgl_trans,
  'VWACC'         => $show_wacc,
  'VID_BARCODE'     => $id_barcode,
  'VCHECKEDNOTNOL'    => $checked_notnol,
  'VCHECKEDONLYED'    => $checked_onlyed,
  'CKAT'        => $rs_kat->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
	'SID'             => MYSID,
  'VNOTES'    =>$notes,
  'CB_KATBRG'       => $cb_katbrg,//icep
  'CB_STATBRG'	  => $cb_statbrg,
  'CHKGENERIK0'   => $generik == '0' ? 'selected="selected"' : '',
  'CHKGENERIK1'   => $generik == '1' ? 'selected="selected"' : '',
  'CHKGENERIK2'   => $generik == '2' ? 'selected="selected"' : '',
  'CHKGENERIK3'   => $generik == '3' ? 'selected="selected"' : '',
  'CHKGENERIK4'   => $generik == '4' ? 'selected="selected"' : '',
'CB_STOK'   		=> $cbstok
    ));
    $sh_tall = "none";
        
    if($tampil=='yes')
    {
      //check: kalau kode_gk dan kode_brg null maka stop!
      if ( ($kode_brg=='') && ($kode_gk=='0') && ($coaid=='') && ($id_barcode==''))
      {
        die("<script>alert('Harap mengisi salah satu dari kode barang atau kode gudang atau COA Inventory!');history.go(-1);</script>");
      }

      //check: kalau tampil total tapi wacc tidak tampil maka stop!
      if (($wacc_show=='f') && ($tot_show=='t'))
      {
        die("<script>alert('Harap tampilkan WACC bila ingin melihat Sub Total!');history.go(-1);</script>");
      }


      if($kode_gk == '1'){
      	$rs_gudang = $base->dbQuery("SELECT kode_otoritas_d FROM mst_otoritas_d WHERE is_inpatient IS TRUE");
      }else if($kode_gk == '2'){
      	$rs_gudang = $base->dbQuery("SELECT kode_otoritas_d FROM mst_otoritas_d WHERE is_inpatient IS FALSE");
      }else{
      	$rs_gudang = $base->dbQuery("SELECT kode_otoritas_d FROM mst_otoritas_d");
      }

      $list_gudang = '';
      $first = 1;
      while(!$rs_gudang->EOF){
      	if($first == 1){
      		$list_gudang .= $rs_gudang->fields['kode_otoritas_d'];
      		$first = 2;
      	}else{
      		$list_gudang .= ",".$rs_gudang->fields['kode_otoritas_d'];
      	}

      	$rs_gudang->moveNext();
      }

      if($kode_gk == '1'){
		$onlyfor_ranap = "aa.reff_kode_gk IN (select kode_otoritas_d from mst_otoritas_d)";
        }else if($kode_gk == '2'){
                $onlyfor_ranap = "1=2";
        }else{
                $onlyfor_ranap = "aa.reff_kode_gk IN ($list_gudang)";
        }

      if ($wacc_show == 't')
      {
        if($kode_gk=='0')
        {
            $addSQL    = "";
            $add_field = "";
            $add_join2 = " AND dd.kode_gk=-100";
            $add_fields = "SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc, 
                           --(SUM(aa.debet - aa.credit)) as debminkredit,
                           SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END * SUM(aa.vol*bb.isikecil) AS debminkredit,  
                          round( SUM(aa.vol*bb.isikecil),4) AS stok,
                          round( SUM(CASE WHEN (aa.kode_gk = 29) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) AS stok_29,
                          round( SUM(CASE WHEN (aa.kode_gk = 1) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_1,
                           round(SUM(CASE WHEN (aa.kode_gk = 77) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_77,
                           round(SUM(CASE WHEN (aa.kode_gk = 73) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_73,
                           round(SUM(CASE WHEN (aa.kode_gk = 78) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_78,
                          round( SUM(CASE WHEN (aa.kode_gk NOT IN(1,77,78,29)) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_other,
                           --start
                           round(SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS volume_expired,
                          round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil)::NUMERIC END),4)  AS volume_sisa
                           --end
                            ";
        }    
        else
        {
            //$addSQL    = " AND aa.kode_gk={$kode_gk}";
            $addSQL    = "";
            $add_join2 = " AND dd.kode_gk IN (".$list_gudang.")";
            $add_fields = "SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc, 
                           --SUM(CASE WHEN (CASE WHEN aa.kode_gk = -3 THEN aa.reff_kode_gk ELSE aa.kode_gk END) IN (".$list_gudang.") THEN aa.debet - aa.credit ELSE 0 END) as debminkredit, 
                          SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END * SUM(aa.vol*bb.isikecil) AS debminkredit,
                           --SUM(CASE WHEN aa.kode_gk IN (".$list_gudang.") THEN aa.vol*bb.isikecil ELSE 0 END) * SUM(CASE WHEN aa.kode_gk IN (".$list_gudang.") THEN aa.debet - aa.credit ELSE 0 END) / CASE WHEN SUM(CASE WHEN aa.kode_gk IN (".$list_gudang.") THEN aa.vol*bb.isikecil ELSE 0 END)=0 THEN 1 ELSE SUM(CASE WHEN aa.kode_gk IN (".$list_gudang.") THEN aa.vol*bb.isikecil ELSE 0 END) END AS debminkredit,
                            round(SUM(CASE WHEN (CASE WHEN aa.kode_gk = -3 THEN $onlyfor_ranap ELSE aa.kode_gk IN (".$list_gudang.") END) THEN aa.vol*bb.isikecil ELSE 0 END),4)  AS stok,
                          round( SUM(CASE WHEN (aa.kode_gk = 29) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) AS stok_29,

                            round(SUM(CASE WHEN (aa.kode_gk = 1) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_1,
                            round(SUM(CASE WHEN (aa.kode_gk = 77) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_77,
                            round(SUM(CASE WHEN (aa.kode_gk = 73) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_73,
                            round(SUM(CASE WHEN (aa.kode_gk = 78) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_78,
                            round(SUM(CASE WHEN (aa.kode_gk NOT IN(1,77,78,29)) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS stok_other,
                           --start
                            round(SUM(CASE WHEN date(aa.reff_date) <= date(now()) AND (CASE WHEN aa.kode_gk = -3 THEN $onlyfor_ranap ELSE aa.kode_gk IN (".$list_gudang.") END) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4)  AS volume_expired,
                           round(SUM(CASE WHEN date(aa.reff_date) > date(now()) AND (CASE WHEN aa.kode_gk = -3 THEN $onlyfor_ranap ELSE aa.kode_gk IN (".$list_gudang.") END) THEN (aa.vol*bb.isikecil)::NUMERIC  ELSE 0 END),4)  AS volume_sisa
                           --end
                          ";
        }
      }
      else
      {
        if($kode_gk=='0')
        {
            $addSQL    = "";
            //if($this->S['userdata']->is_admin=='f' && $this->S['userdata']->pid != -1897 && $this->S['userdata']->pid != -1084){
            $addSQL    = " AND aa.kode_gk in (".$list_gudang.")";
            //}
            $add_join2 = " AND 1=2";
        }
        else
        {
            $addSQL    = " AND aa.kode_gk IN (".$list_gudang.")";
            $add_join2 = " AND dd.kode_gk IN (".$list_gudang.")";
        }

            if($this->S['userdata']->is_admin=='f' && $this->S['userdata']->pid != -1897 && $this->S['userdata']->pid != -1084){
              $stokall = "round(SUM(CASE WHEN (aa.kode_gk in (".$gudang_gk.")) THEN aa.vol*bb.isikecil ELSE 0 END),4)  AS stok,";
            }else{
              $stokall = " round( SUM(aa.vol*bb.isikecil::NUMERIC),4) AS stok,";
            }

            $add_field = "";
            $add_fields = "0 AS wacc, 
                           0 as debminkredit,
                           --round(SUM(aa.vol*bb.isikecil)::NUMERIC,4) AS stok,
                          ".$stokall."
                          round( SUM(CASE WHEN (aa.kode_gk = 1) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_1,
                           round(SUM(CASE WHEN (aa.kode_gk = 77) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_77,
                           round(SUM(CASE WHEN (aa.kode_gk = 73) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_73,
                           round(SUM(CASE WHEN (aa.kode_gk = 78) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_78,
                            round(SUM(CASE WHEN (aa.kode_gk = 29) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_29,
                           round(SUM(CASE WHEN (aa.kode_gk NOT IN(1,77,78,29)) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS stok_other,
                           --start
                          round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil::NUMERIC) ELSE 0 END),4) AS volume_expired,
                          round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil::NUMERIC) END),4) AS volume_sisa
                            --end
                            ";

      }
        
        if($kode_brg!='')
            $addSQL .= " AND aa.kode_brg='$kode_brg'"; 
        
        if($kode_golbrg!='-1')
            $addSQL .= " AND cc.kode_golbrg='$kode_golbrg'";
            
        if (($nama_brg!='') && ($kode_brg==''))
            $addSQL .= " AND lower(cc.nama_brg) LIKE lower('%".trim($nama_brg)."%')";
      
        if($mat_group!='-1')
            $addSQL .= " AND cc.kode_benbrg='{$mat_group}'";
        
        if($gol!="")
		{
			if($gol=="1")
			{
				$addJOIN = " AND cc.is_logistik='t'";
			}
			elseif($gol=="2")
			{
				$addJOIN = "  AND cc.is_logistik='f'";
			}
		}	
        
		if($coaid!=""){
			$coaadd1 = " AND aa.coaid = $coaid ";
			$coaadd2 = " AND ee.coa_inv = $coaid ";
		}


		if($is_aktif!='x')
			$addSQL .= " AND cc.is_aktif = '".$is_aktif."' ";

        if($pna==1)
            $addSQL .= " AND cc.pna='t'";

      
          $having_nol = "";
        /*if($kode_gk == '-3'){
          $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
        }else if($not_nol == 't'){
          $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
        }*/

          if($kode_gk == '-3'){
            $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
          }else if ($not_nol == 't' && $only_ed !=''){
            $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 AND round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) > 0 ";
          }else if($not_nol == 't' && $only_ed ==''){
            $having_vol = " HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0 ";
          }else if($not_nol != 't' && $only_ed !=''){
            $having_vol = " HAVING round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil)::NUMERIC ELSE 0 END),4) > 0 ";
          }
      
        $tgljam="";
        if ($jam==1)
              { 
               $tgltemp=explode("-",$this->get_var('tgl_trans'));
               $tgljam=$tgltemp[2]."-".$tgltemp[1]."-".$tgltemp[0]." ".$jm.":".$mt.":".$det;
               $addSQL .= "AND (aa.trans_date) <= '$tgljam' "; 
              }
            else
              {
               $addSQL .= "AND date(aa.trans_date) <= date('$tgl_trans')";
              }

        if($id_barcode !=''){
          $addSQL .= " AND cc.mbid = ".$id_barcode;
        }

        $addkat = "";
        if($kat_brg !=''){
          $addkat = " AND ee.kel_brg = '".$kat_brg."'";
	}

	if($generik !='0' && $generik !=''){
	  $add_generik = "AND cc.generik='".$generik."'";
	}

        $filter_asset =($is_asset=='t')?" AND COALESCE(ee.is_fixed_asset,'f')='t'":" AND COALESCE(ee.is_fixed_asset,'f')='f'";
		//else $coainv = str_replace("}","",str_replace("{","",$base->dbgetone("SELECT array(SELECT DISTINCT coa_inv FROM mst_kel_brg)")));
        $sql = "SELECT hh.otoritas_d,s.*, ff.golongan FROM (
          
          SELECT aa.kode_gk,aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, gg.bentuk AS material,/* sementara di comment biar cepet MAX(dd.stok_min) AS stok_min, */
                    $add_fields 
                FROM 
				    gl_transdetail aa
					INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
					INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid {$coaadd2} $addkat)
					LEFT JOIN mst_bentuk gg ON(gg.kode_bentuk=cc.kode_benbrg)
					/* sementara di comment biar cepet
					LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND (CASE WHEN aa.kode_gk = -3 THEN aa.reff_kode_gk ELSE aa.kode_gk END) = dd.kode_gk $add_join2)
					*/
                WHERE 1=1
                    {$addSQL} $add_generik
					{$coaadd1}
					---AND aa.coaid IN ($coainv)
					AND date(aa.trans_date) <= date('$tgl_trans')
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  -- AND aa.vol != 0
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
										 AND (CASE WHEN aa.kode_gk = -3 THEN $onlyfor_ranap ELSE aa.kode_gk IN (".$list_gudang.") END)
                GROUP BY aa.kode_gk,aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, gg.bentuk
                --HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0
                  $having_vol

        ) s
        INNER JOIN mst_golongan ff ON(ff.kode_golongan=s.kode_golbrg)
				INNER JOIN mst_otoritas_d hh ON (s.kode_gk = hh.kode_otoritas_d)
				ORDER BY s.nama_brg";

	$sql2 = "SELECT s.*, ff.golongan FROM (

          SELECT aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, gg.bentuk AS material, /* sementara di comment biar cepet MAX(dd.stok_min) AS stok_min, */
                    $add_fields
                FROM
                                    gl_transdetail aa
                                        INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                        INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                                        INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid {$coaadd2} $addkat)
                                        LEFT JOIN mst_bentuk gg ON(gg.kode_bentuk=cc.kode_benbrg)
																				/* sementara di comment biar cepet
                                        LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND (CASE WHEN aa.kode_gk = -3 THEN aa.reff_kode_gk ELSE aa.kode_gk END) = dd.kode_gk $add_join2) */
                WHERE 1=1
                    {$addSQL} $add_generik
                                        {$coaadd1}
                                        ---AND aa.coaid IN ($coainv)
                                        AND date(aa.trans_date) <= date('$tgl_trans')
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  -- AND aa.vol != 0
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                                                                                AND (CASE WHEN aa.kode_gk = -3 THEN aa.reff_kode_gk ELSE aa.kode_gk END) IN (".$list_gudang.")
                GROUP BY aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, gg.bentuk
                --HAVING SUM(COALESCE(aa.vol,0)*COALESCE(bb.isikecil,0)) > 0
                  $having_vol

        ) s
        INNER JOIN mst_golongan ff ON(ff.kode_golongan=s.kode_golbrg)
                                ORDER BY s.nama_brg";

      	//new summary report
        $base->kcfg['soft_error'] = true;
       
        //special case
        if ($h1 == 't')
        {
          $sql = str_replace('v_gl_transdetail_inventory','inventory_daily',$sql);
          $sql = str_replace('gl_transdetail','inventory_daily',$sql);
          //$sql = str_replace('--start','/*',$sql);
          //$sql = str_replace('--end',"*/
              //round(SUM(aa.volume_expired),4)  AS volume_expired, round(SUM(aa.volume_sisa),4)  AS volume_sisa
              //",$sql);
        }
        ////////
        $base->dbquery("set work_mem to '400MB'");
				if($this->S['userdata']->pid == 1){
        }

	
		#echo 'TEST!!<br><pre>'.$sql.'</pre>';
		//die();
//        $base->db->debug = true;
        //luki: buat di temporary table spy saat sum() bisa query ke temposrary table
        $base->db->beginTrans();
        $sqltmp = "CREATE temporary table my_inventory_tmp AS $sql";
        $base->dbquery($sqltmp);
	$sqlnew = "SELECT * FROM my_inventory_tmp";

        //nilai avg per barang mengacu ke logika get_avg_value_by_date_new, dihitung sekali untuk semua barang
        if ($wacc_show == 't')
        {
          $sql_avg_value = "CREATE TEMPORARY TABLE my_avg_value_tmp AS
                SELECT x.kode_brg,
                       CASE WHEN x.avg_value < 0 AND x.avg_value > -0.9 THEN 0 ELSE x.avg_value END AS avg_value
                FROM (
                  SELECT a.kode_brg,
                         COALESCE(SUM(a.debet - a.credit) / NULLIF(SUM(a.vol), 0), 0) AS avg_value
                  FROM inventory_daily a
                  WHERE a.kode_brg IN (SELECT DISTINCT kode_brg FROM my_inventory_tmp)
                    AND a.trans_date <= date('$tgl_trans')
                  GROUP BY a.kode_brg
                ) x";
          $base->dbquery($sql_avg_value);

          $sqlnew = "SELECT t.*, COALESCE(av.avg_value,0) AS avg_value
                FROM my_inventory_tmp t
                LEFT JOIN my_avg_value_tmp av ON (av.kode_brg = t.kode_brg)
                ORDER BY t.nama_brg";
        }
		
        $p = new TeraNavbar($base);
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel == 1) 
        {
          $rs = $base->dbquery($sqlnew); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sqlnew,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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
		
		if ($rs->recordCount()<1)
        {
			$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
		}
    elseif ($tot_show == 't')
    {
			//hitung total tanpa limit query
			$sh_tall = "";
			$tavg = $tamount = $tstok = $texpired = $tsisa = 0;
			$sqlc = "SELECT SUM(t.stok * COALESCE(av.avg_value,0)) AS total_amount
					 FROM my_inventory_tmp t
					 LEFT JOIN my_avg_value_tmp av ON (av.kode_brg = t.kode_brg)";

			$rsx = $base->dbquery($sqlc);
			$tamount  = $rsx->fields['total_amount'];
			$tpl->assign(array(
			'T_VAMOUNT'     => ($is_excel == 1) ? $tamount : number_format($tamount,2,',','.'),
			'T_VAMOUNT_ORI'     =>round($tamount,2),
			));
		}

        while (!$rs->EOF)
        {
    		$del_ref  = "<a href=\"#\" onclick=\"NewWindow('?mod=pharmacy_depot_detail_stok&cmd=detail_stok_rev&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&coaid=".$coaid."&tgl_trans=".$tgl_trans."&kode_golbrg=".$kode_golbrg."&mat_group=".$mat_group."&kode_gk=".$kode_gk."&gol=".$gol."&tgljam=".$tgljam."&nama_brg=".$nama_brg."&".MYSID."','detail_stok','600','500','yes');\">[Detail]</a>" ;
		
            $stok_min = ($rs->fields['stok_min']=='')?'0':$rs->fields['stok_min'];
            
            if(($kode_gk!='0') AND (($rs->fields['volume_sisa']-$stok_min)<=0))
                $alert_kurang = "";
            else
                $alert_kurang = "";
           	
	    if($rs->fields['is_aktif']!='t')
                $alert_kurang = "style='color: red;'";
            else
                $alert_kurang = "";		
					
            //avg mengacu ke get_avg_value_by_date_new (my_avg_value_tmp), amount = avg * stok
            $avg = (float)$rs->fields['avg_value'];

            if ($wacc_show == 'f')
            {
              $VAVG = '';
              $VAMOUNT = '';
            }
            else
            {
	      $VAVG = ($is_excel == 1) ? $avg : number_format($avg,0,',','.');
	      $VAMOUNT = ($is_excel == 1) ? $avg * ($rs->fields['stok'] * 1) : number_format($avg * ($rs->fields['stok'] * 1),0,',','.');
	    }

            if($rs->fields['pna']=='t'){
                $color  = "color:blue";
            }else{
                $color  = "";
            }
      
            if(($kode_gk!='0') AND (($rs->fields['volume_sisa']-$stok_min)<=0))
                $color = "";
            
            if($rs->fields['is_aktif']!='t')
                $color = "color: red;";
            $tpl->assignDynamic('row', array(
            'COLORPNA'   => $color,
			'VGUDANG'			=> $rs->fields['otoritas_d'],
			'CODES'       => $rs->fields['kode_brg'],
			'NAME'        => $rs->fields['nama_brg'],
			'VSTOK'       => $rs->fields['stok'] * 1,
      'VSTOK_1'       => $rs->fields['stok_1'] * 1,
      'VSTOK_77'       => round($rs->fields['stok_77'] * 1),
      'VSTOK_73'       => round($rs->fields['stok_73'] * 1),
      'VSTOK_78'       => round($rs->fields['stok_78'] * 1),
      'VSTOK_29'       => round($rs->fields['stok_29'] * 1),

      'VSTOK_OTHER'       => $rs->fields['stok_other'] * 1,
			'VEXPIRED'    => $rs->fields['volume_expired'] * 1,
			'VSISA'       => $rs->fields['volume_sisa'] * 1,
			'VAVG'        => $VAVG,
			'VAMOUNT'     => $VAMOUNT,
			'MIN_UNIT'    => ($kode_gk=='0')?"-":$stok_min,
			'UNIT'        => $rs->fields['kode_satuan'],
			'VGOL'        => $rs->fields['kode_golbrg'].' | '.$rs->fields['golongan'],
			'VMATERIAL'   => $rs->fields['material'],
			'VKOMODITI'   => $rs->fields['komoditi'],
			'DETAIL'      => $del_ref,
			'ALERT'       => $alert_kurang,
			'VAKTIF'      => ($rs->fields['is_aktif']=='t')?"yes":"no"
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
    }
    else
    {
        $tpl->assign(array('row'=>'','PREVNEXT'=>''));    
    }

        $base->db->rollbackTrans();
        $base->dbquery("set work_mem to DEFAULT");
        $akhir = $this->myutime();
        //if ($this->S['userdata']->pid == 1)  echo "<br>DEBUG: time needed: ".($akhir - $awal) . 'detik<br>';

	$tpl->assign(array(
	'SH_TALL' => $sh_tall,
	));	
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_stok_ORI($base)/*{{{*/
  {

   	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $kode_gk      = $this->get_var('kode_gk','0');
    $kode_golbrg  = $this->get_var('kode_golbrg');
    $kode_brg     = $this->get_var("kode_brg");
    $nama_brg     = $this->get_var("nama_brg");
    $tgl1         = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2         = $this->get_var('tgl2',date('d-m-Y')); 
    $mat_group    = $this->get_var('mat_group');
	$tampil       = $this->get_var('tampil');
    $from         = $this->get_var('from');
    $gol 		  = $this->get_var('gol');
	$coaid		  = $this->get_var('coaid');
	$tgl_trans	  = $this->get_var('tgl_trans',date('d-m-Y'));
    $printx       = $this->get_var('print');
	$kat_brg      = trim($this->get_var('kat_brg'));//icep
    $rak          = $this->get_var('rak'); 
    $tampil_stok  = $this->get_var('tampil_stok', -1);
    $is_aktif  	  = $this->get_var('is_aktif');
    
	if($from=='depo'){
        
            if($printx==1){
               		$tpl = $base->_get_tpl('pharmacy_depot_stok_item_depo_print.html');
                }else{
            		$tpl = $base->_get_tpl('pharmacy_depot_stok_item_depo.html');
                                    
                }
        
        $tampil_stok  = $this->get_var('tampil_stok', 0);                                     
	}else{
		$tpl = $base->_get_tpl('pharmacy_depot_stok_item.html');
	}
	
	$is_excel = $this->get_var('is_excel');
    
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=stok_status_report.xls');
		$tpl = $base->_get_tpl('pharmacy_depot_stok_item_excel.html');
	}
	//saveexcel
	$add_link = '';
	$arr = $this->P;
	foreach($arr as $k => $v)
	{
		if($k=='mod') $v='pharmacy_depot_nh';
		$add_link .= "&".$k."=".$v;
	}
	$arr = $this->Q;
	foreach($arr as $k => $v)
	{
		if($k=='mod') $v='pharmacy_depot_nh';
		$add_link .= "&".$k."=".$v;
	}
	$link_excel .= $add_link;
	$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Ekspor ke excel').'" class="buttons" 
					   onClick="window.location.replace(\'?'.$link_excel.'&is_excel=1\');">&nbsp;';
	$tpl->assign(array(
	'SAVE_TO_EXCEL'	=> $save_to_excel,
	));
	
	
	
	if($from=='depo')
	{
		$vmod = 'room_depot';
		
		if($_SESSION['userdata']->is_admin=='f')
		{
			$d_gudang = $base->dbgetone("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
			$a_gudang = unserialize($d_gudang);
			
			$new_gudang = @implode(",",$a_gudang);
			
			if($new_gudang=='') 
				$sql_gudang = " AND kode_otoritas_d IN (-9999999)";
			else
				$sql_gudang = " AND kode_otoritas_d IN (".$new_gudang.")";
		}
	}
	elseif($from=='apotek')
	{
		$vmod = 'apotek_pharmacy_depot';
	}
	else
	{
		$vmod = 'pharmacy_depot';
	}

    //XLS OR HTML FORMAT 
    $tpl->defineDynamicBlock(array('row'));
    
    $sql = "(SELECT 'ALL' AS nama_ruang,'0' AS kode_ruang) 
				UNION ALL
		    (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
             WHERE b.is_show='t' $sql_gudang
			 ORDER BY b.otoritas_d)";
    $rs  = $base->dbquery($sql);
    
    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);
    
    $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT kode_golongan || ' | ' ||golongan,kode_golongan FROM mst_golongan ORDER BY golongan)";
    $rst = $base->dbquery($sql);
    
	//$sql = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '116%%%' and allow_post = 't'";
	$sql = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '1141%%' or coacode LIKE '114%%' and allow_post = 't' ORDER BY coacode";
    $coa = $base->dbquery($sql);

    $sql = "SELECT 'ALL' AS name, '' AS id UNION ALL
    		SELECT 'Aktif' AS name, 't' AS id UNION ALL
    		SELECT 'Tidak Aktif' AS name, 'f' AS id";
    $rs_statbrg = $base->dbQuery($sql);
   	$cb_statbrg = $rs_statbrg->getMenu2('is_aktif', $is_aktif, false, false, 0, 'class="textbox" id="is_aktif"');
    
    $sql_material        = "(SELECT 'ALL' AS bentuk, '-1' AS kode_bentuk) UNION ALL (SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk)";
    $rs_material_group   = $base->dbQuery($sql_material); 
	$comb_material_group = $rs_material_group->getMenu2('mat_group',$mat_group,false,0,false,'class="textbox" id="mat_group"');
    
	//B:icep
    $sql_katbrg = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";
    $rs_katbrg=$base->dbQuery($sql_katbrg); 
   	$cb_katbrg = $rs_katbrg->getMenu2('kat_brg',$kat_brg,true,0,true,'class="textbox" id="kat_brg" ');
    //E:icep
    
    $rs_principal = $base->dbQuery("SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik");
    
        if($kode_gk!=0){
	 $rak=$this->get_var('rak');            
		$sql_rak = "SELECT a.nama_rak,a.mrpid FROM mst_rak_penyimpanan a WHERE kode_gk=$kode_gk";
       
		
		}else{
		
		$sql_rak = "SELECT '' FROM mst_rak_penyimpanan ";
		}
		 $rs_rak=$base->dbQuery($sql_rak);
		$comb_rak=$rs_rak->getMenu2('rak',$rak,true,0,true,'class="textbox" id="rak"');
	//var_dump($tgl_trans);

	$sqls = "SELECT 'ALL' AS name, -1 AS id UNION
			SELECT 'Stok Kosong' AS name, 0 AS id UNION
			SELECT 'Stok Isi' AS name, 1 AS id
			ORDER BY id";
    $rss = $base->dbquery($sqls);
    $cbstok = $rss->getMenu2('tampil_stok', $tampil_stok, false, false, 0, 'class="textbox" id="tampil_stok"');

    $tpl->assign(array(
	'VMOD'            => $vmod,
	'VFROM'           => $from,
	'LIST'            => $base->getLang('Stok Barang di Ruangan'),
	'MODE'            => $mode,
	'VKODE_BRG'       => $kode_brg,
	'VNAMA_BRG'       => $nama_brg,
	'CB_MATERIAL'     => $comb_material_group,
	'AMOUNT'          => $base->getLang('Nominal'),
	'Nama Barang'     => $base->getLang('Nama Barang'),
	'Kode Barang'     => $base->getLang('Kode Barang'),
	'Coa Inven'		  => $base->getLang('COA'),
	'Tgl Trans'		  => $base->getLang('Tgl Transaksi'),
	'AWAL'            => $base->getLang('Awal'),
	'AKHIR'           => $base->getLang('Akhir'),
	'VTGL1'           => $tgl1,
	'VTGL2'           => $tgl2,
	'TIPE_ITEM'       => $base->getLang('Tipe Item'),
	'GUDANG'          => $base->getLang('Bagian'),
	'SEMUA_GDG'       => $base->getLang('Semua'),
	'View'            => $base->getLang('View'),
	'KODE'            => $base->getLang('Kode'),
	'NM_ITEM'         => $base->getLang('Nama Item'),
	'TERSEDIA'        => $base->getLang('Tersedia'),
	'DLM_PESANAN'     => $base->getLang('Dlm Pesanan'),
	'UNIT'            => $base->getLang('Satuan'),
	'Golongan'        => $base->getLang('Golongan'),
	'Material Group'  => $base->getLang('Kelompok Barang'),
	'Komoditi'        => $base->getLang('Komoditi'),
	'STOK'            => $base->getLang('STOK'),
	'EXP'             => $base->getLang('KADALUARSA'),
	'SISA STOK'       => $base->getLang('SISA STOK'),
	'MIN'             => $base->getLang('JMLH. MIN'),
	'ACTION'          => $base->getLang('FUNGSI'),
	'Golongan'        => $base->getLang('Golongan'),
	'GOL2'			  => $base->getLang('Tampilkan'),
	'SGUDANG'         => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'onchange='reload();' "),
	'KEL_BRG'         => $rst->getMenu2('kode_golbrg',$kode_golbrg,false,false,0,"class='textbox' id='kode_golbrg'"),
	'CB_GOL2'		  => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox' id='gol'"),
	'CBCOAID'		  => $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'"),
	'tgl_trans'		  => $tgl_trans,
	'kategori barang' => $base->getLang('Kategori Barang'),//icep
        'CB_KATBRG'       => $cb_katbrg,//icep
	'CB_STATBRG'	  => $cb_statbrg,
        'RAK'			  => $base->getLang('Rak Penyimpanan'),
	'VRAK'			=>$comb_rak,
	'SID'             => MYSID,
    'cb_principal'   => $rs_principal->getMenu2('kode_pabrik',$kode_pabrik,true,false,1,'id="kode_pabrik"'),
    'CB_STOK'   		=> $cbstok
    ));
    $sh_tall = "none";

    $addHAVING = "";
    if($tampil=='yes')
    {
        if($kode_gk=='0')
        {
            $addSQL    = "";
            $add_field = "";
            $add_join2 = " AND dd.kode_gk=-100";
            $add_fields = "SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc, 
                           ---(SUM(aa.debet - aa.credit)) as debminkredit,
                           SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END * SUM(aa.vol*bb.isikecil) AS debminkredit,  
                           SUM(aa.vol*bb.isikecil) AS stok,
                           SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                           SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa";

			if ($tampil_stok == 0)
				$addHAVING .= "HAVING SUM(CASE WHEN DATE(aa.reff_date) <= DATE(NOW()) THEN 0 ELSE (aa.vol * bb.isikecil) END) = 0";
			elseif ($tampil_stok == 1)
				$addHAVING .= "HAVING SUM(CASE WHEN DATE(aa.reff_date) <= DATE(NOW()) THEN 0 ELSE (aa.vol * bb.isikecil) END) > 0";
        }    
        else
        {
            $addSQL    = " AND aa.kode_gk={$kode_gk}";
            // $add_join2 = " AND dd.kode_gk=$kode_gk";
            $add_fields = "SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc, 
                           ----SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.debet - aa.credit ELSE 0 END) as debminkredit, 
                           SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END) *
                           SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.debet - aa.credit ELSE 0 END) / CASE WHEN SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END)=0 THEN 1 ELSE SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END) END AS debminkredit,
                           SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END) AS stok,
                           SUM(CASE WHEN date(aa.reff_date) <= date(now()) AND aa.kode_gk=$kode_gk THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                           SUM(CASE WHEN date(aa.reff_date) > date(now()) AND aa.kode_gk=$kode_gk THEN (aa.vol*bb.isikecil)  ELSE 0 END) AS volume_sisa
                          ";
            
            if ($tampil_stok == 0)
				$addHAVING .= "HAVING SUM(CASE WHEN DATE(aa.reff_date) > DATE(NOW()) AND aa.kode_gk = $kode_gk THEN (aa.vol * bb.isikecil) ELSE 0 END) = 0";
			elseif ($tampil_stok == 1)
				$addHAVING .= "HAVING SUM(CASE WHEN DATE(aa.reff_date) > DATE(NOW()) AND aa.kode_gk = $kode_gk THEN (aa.vol * bb.isikecil) ELSE 0 END) > 0";
        }
        #$add_join = ($kode_gk!='0')?" INNER JOIN (SELECT kode_brg FROM gl_transdetail WHERE kode_gk=$kode_gk AND kode_satuan NOTNULL AND reff_date NOTNULL GROUP BY kode_brg) d ON d.kode_brg=aa.kode_brg":"";
        if($kode_brg!='')
            $addSQL .= " AND TRIM(aa.kode_brg)=TRIM('$kode_brg')"; 
          if($rak!='')
            $addSQL .= " AND z.mrpid='".$rak."'"; 
        
        if($kode_golbrg!='-1')
            $addSQL .= " AND TRIM(cc.kode_golbrg)=TRIM('$kode_golbrg')";
            
        if($nama_brg!='') 
            $addSQL .= " AND lower(cc.nama_brg) LIKE lower('%".trim($nama_brg)."%')";
      
        if($mat_group!='-1')
            $addSQL .= " AND cc.kode_benbrg='{$mat_group}'";
        
        if($gol!="")
		{
			if($gol=="1")
			{
				$addJOIN = " AND ff.is_log='t'";
			}
			elseif($gol=="2")
			{
				$addJOIN = "  AND (ff.is_log='f' OR ff.is_log IS NULL)";
			}
		}	
        
		if($coaid!=""){
			$coaadd1 = " AND aa.coaid = $coaid ";
			$coaadd2 = " AND ee.coa_inv = $coaid ";
		}

	//B:icep
        if($kat_brg!=''){
            //$add_fields .= " ,ee.kel_brg";
            $addSQL .= " AND TRIM(upper(ee.kel_brg))=TRIM(upper('".$kat_brg."'))";
        }
        
        if($kode_pabrik!="") $addSQL .=" AND cc.kode_pabrik='$kode_pabrik'";
        //E:icep

        if ($is_aktif) $addSQL .= " AND cc.is_aktif = '$is_aktif'";

		//else $coainv = str_replace("}","",str_replace("{","",$base->dbgetone("SELECT array(SELECT DISTINCT coa_inv FROM mst_kel_brg)")));
        $sql = "SELECT aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, ff.golongan, gg.bentuk AS material, MAX(COALESCE(dd.stok_min,0)) AS stok_min, MAX(COALESCE(z.nama_rak,'')) AS nama_rak, x.nama_pabrik,
                    $add_fields 
                FROM 
				    gl_transdetail aa
                                        	
					LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
					INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid {$coaadd2} )
					INNER JOIN mst_golongan ff ON(ff.kode_golongan=cc.kode_golbrg {$addJOIN})
                    $add_join
					LEFT JOIN mst_bentuk gg ON(gg.kode_bentuk=cc.kode_benbrg)                                                
					LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk $add_join2)
                    LEFT JOIN mst_rak_penyimpanan z ON (z.mrpid=dd.mrpid)
                    LEFT JOIN mst_pabrik x ON x.kode_pabrik=cc.kode_pabrik 
                WHERE 1=1
                    {$addSQL}
					{$coaadd1}
					---AND aa.coaid IN ($coainv)
					AND date(aa.trans_date) <= date('$tgl_trans')
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_golbrg, cc.is_aktif, ff.golongan, gg.bentuk, x.nama_pabrik
                $addHAVING
                ORDER BY cc.nama_brg";
		//echo '<pre>'.$sql.'</pre>';
		//die();
		
        $p = new TeraNavbar($base);
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel == 1) 
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else if($printx== 1)
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }else{
          $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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
		
		if ($rs->recordCount()<1)
        {
			$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
		}else{
			//hitung total tanpa limit query
			$sh_tall = "";
			$tavg = $tamount = $tstok = $texpired = $tsisa = 0;
			$sqlc = "SELECT SUM(x.debminkredit) as debminkredit
					 FROM (".$sql.") x ";
			$rsx = $base->dbquery($sqlc);
			$tamount  = $rsx->fields['debminkredit'];
			$tpl->assign(array(
			'T_VAMOUNT'     => ($is_excel == 1) ? round($tamount,0) : number_format($tamount,0,',','.'),
			));
		}
    	
        while (!$rs->EOF)
        {
    		$del_ref  = "<a href=\"#\" onclick=\"NewWindow('?mod=pharmacy_depot_detail_stok&cmd=detail_stok_rev&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&coaid=".$coaid."&tgl_trans=".$tgl_trans."&kode_golbrg=".$kode_golbrg."&mat_group=".$mat_group."&kode_gk=".$kode_gk."&gol=".$gol."&nama_brg=".$nama_brg."&".MYSID."','detail_stok','600','500','yes');\">[Detail]</a>" ;
		
            $stok_min = ($rs->fields['stok_min']=='')?'0':$rs->fields['stok_min'];
            
            if(($kode_gk!='0') AND (($rs->fields['volume_sisa']-$stok_min)<=0))
                $alert_kurang = "style='color: red;'";
            else
                $alert_kurang = "";
           	
			//echo $rs->fields['debminkredit']." ".$rs->fields['stok']."<br>";
			if($rs->fields['stok']==0) $stoknya = 1; else  $stoknya = $rs->fields['stok'];
            $avg      = $rs->fields['wacc'];//$rs->fields['debminkredit']/$stoknya;
			if($avg<0) $avg = $avg * -1;
            
			//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
            $amount2  = $rs->fields['stok']*round($avg,2);//$rs->fields['debminkredit'];
            
            $tpl->assignDynamic('row', array(
			'CODES'       => $rs->fields['kode_brg'],
			'NAME'        => $rs->fields['nama_brg'],
			'VSTOK'       => number_format($rs->fields['stok'],2,'.',','),
			'VEXPIRED'    => $rs->fields['volume_expired'],
			'VSISA'       => number_format($rs->fields['volume_sisa'],2,'.',','),
			'VAVG'        => ($is_excel == 1) ? round($avg,0) : number_format($avg,0,',','.'),
			'VAMOUNT'     => ($is_excel == 1) ? round($amount2,0) : number_format($amount2,0,',','.'),
			'MIN_UNIT'    => ($kode_gk=='0')?"-":$stok_min,
			'UNIT'        => $rs->fields['kode_satuan'],
			'VGOL'        => $rs->fields['kode_golbrg'].' | '.$rs->fields['golongan'],
			'VMATERIAL'   => $rs->fields['material'],
			'VKOMODITI'   => $rs->fields['komoditi'],
            'vnama_pabrik'=> $rs->fields['nama_pabrik'],
			'DETAIL'      => $del_ref,
			'ALERT'       => $alert_kurang,
            'VRAK'		=>$rs->fields['nama_rak'],
			'VAKTIF'      => ($rs->fields['is_aktif']=='t')?"yes":"no"
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
    }
    else
    {
        $tpl->assign(array('row'=>'','PREVNEXT'=>''));    
    }
	$tpl->assign(array(
	'SH_TALL' => $sh_tall,
	));	
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_stok_OLD($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('pharmacy_depot_stok_item.html');

    $mode = $this->get_var('mode');

		$from = $this->get_var('from');

		if($from=='depo')
			$vmod = 'room_depot';
		else
			$vmod = 'pharmacy_depot';

    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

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

    $kode_gk = $this->get_var('kode_gk', $_SESSION['userdata']->ruang);
    $kel_brg = $this->get_var('kel_brg');
    $brg     = $this->get_var("brg");
    $status  = $this->get_var('status');
	
    
    $sql = "(SELECT 'ALL' AS nama_ruang,'0' AS kode_ruang) 
				UNION ALL
		    (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
             WHERE b.is_show='t' ORDER BY b.otoritas_d)";
    $rs  = $base->dbquery($sql);
    
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
	
	
	
    
    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }
    $tpl->assign(array(
          'VMOD'        => $vmod,
          'VFROM'       => $from,
          'LIST'        => $listxt,
          'MODE'        => $mode,
          'BRG'         => $brg,
          'NMBRG'       => $base->getLang('Nama/Kode Barang'),
          'TIPE_ITEM'   => $base->getLang('Tipe Item'),
          'GUDANG'      => $base->getLang('Ruangan'),
          'SEMUA_GDG'   => $base->getLang('Semua'),
          'LIHAT'       => $base->getLang('Lihat'),
          'KODE'        => $base->getLang('Kode'),
          'NM_ITEM'     => $base->getLang('Nama Item'),
          'TERSEDIA'    => $base->getLang('Tersedia'),
          'DLM_PESANAN' => $base->getLang('Dlm Pesanan'),
          'UNIT'        => $base->getLang('Satuan'),
          'EXP'         => $base->getLang('Expired'),
          'MIN'         => $base->getLang('Min Qty'),
          'FUNGSI'      => $base->getLang('Fungsi'),
          'EXP_TIME'    => $base->getLang('Jenis'),
		  'satuan'        => $base->getLang('Satuan'),
          'SGUDANG'     => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox'"),
          'KEL_BRG'     => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
		  'CMB_SAT'     => $rss->getMenu2('kode_sat',$kode_sat,true,false,0,"class='textbox'"),
          'SID'         => MYSID
          ));

    $addsql = '';
    if ($kode_gk != '' && $kode_gk !='0')
    {
        $addsql = " AND a.kode_gk='$kode_gk' ";
        $addsqlgk = " AND c.kode_gk = '$kode_gk' ";
    }
    elseif ($kode_gk == '')
    {
		$addsql = " AND 1=2";
	}
    if ($kel_brg != '')
    {
        $addsql2 .= " AND b.kel_brg='$kel_brg'";
    }
    
    if ($brg != '')
    {
        $addsql3 .= " AND (b.kode_brg||b.nama_brg) ILIKE '%$brg%'";
    }

    if ($mode == 'barang_kadaluarsa')
    {
        $having = "HAVING SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN a.volume_sisa ELSE 0 END) <> 0";
    }

      
      $sql = "SELECT  b.kode_satuan,a.kode_brg, b.nama_brg,b.kode_satuan,
											(case when a.kode_gk = 1 then
												b.min_stok
											else
												c.stok_min 
											end) as min_stok,
											SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN a.volume_sisa ELSE 0 END) AS vol_expired,
											SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END) AS vol_ok,
											(SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END)-c.stok_min) AS allowance
              FROM
										(  	SELECT a.kode_brg, a.kode_gk,
															(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , 
															a.reff_date,
															SUM(a.vol*b.isikecil) AS volume_sisa
												FROM gl_transdetail a , barang_satuan b
												WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
															AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan  AND a.gttid IS NOT NULL
															$addsql
												GROUP BY a.kode_brg,a.kode_gk,
																(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
										) a, mst_barang b LEFT JOIN mst_setup_minimal c ON b.kode_brg = c.kode_brg $addsqlgk
							WHERE a.kode_brg=b.kode_brg $addsql2 $addsql3
							GROUP BY a.kode_brg, b.nama_brg, b.kode_satuan,a.kode_gk,c.stok_min,b.min_stok,a.kode_gk
										$having
							ORDER BY allowance,b.nama_brg ";
      
			
    $p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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
				'CODES'        => $rs->fields['kode_brg']/*$rs->fields['kode_brg_asli']*/ ,
        'NAME'        => $rs->fields['nama_brg'],
        'ONHAND'      => $rs->fields['vol_ok']/*$rs->fields['banyak']*/,
        'ONORDER'     => $rs->fields['pesanan'],
        'UNIT'        => $rs->fields['kode_satuan'],
        'EXP_UNIT'    => $rs->fields['vol_expired'],
        'MIN_UNIT'    => $rs->fields['min_stok'],
				'DEL_BUTT'	  => $del,
        'ADJUST'      => ''
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }


    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/
 
  function sub_stock_detail($base)/*{{{*/
  {

    set_time_limit(0);
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    //B: use_db_mirror
    $this->_check_use_db_mirror($base);
    if($this->use_db_mirror == 't') {
        $db = $base->db; // simpan state $base->db ke variabel sementara
        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

        $base->dbQuery("set statement_timeout=0"); // no timeout
        $base->dbQuery("set work_mem to '1GB'"); // set work memory
     }
    //E: use_db_mirror
	  
    //if($this->S['userdata']->pid == '1' AND $this->get_var('xls') != 'yes') $base->db->debug = true;
    $tpl = $base->_get_tpl('medical_depot_stock_detil.html');

    $mode = $this->get_var('mode');
    $cari = $this->get_var('search');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $tgl1 = date('Y-m-d 00:00:00', strtotime($tgl1));
    $tgl2 = date('Y-m-d 23:59:59', strtotime($tgl2));
    $tgl1ori = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2ori = $this->get_var('tgl2',date('d-m-Y'));
	$kodebrg = trim($this->get_var('kodebrg'));
    $brg = trim($this->get_var('brg'));
    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
	$kode_bentuk = $this->get_var('kode_bentuk');
    $gol = $this->get_var('gol');
    $brg = $this->get_var('brg');
	$from = $this->get_var('from');
	$coaid    = trim($this->get_var('coaid'));
  $mod = $this->get_var('mod');
	if($from=='apotek'){
		$vmod = "apotek_pharmacy_depot";
	}else{
    if($mod == 'accounting_report_pharmacy')
      $vmod = "accounting_report_pharmacy";
    else
      $vmod = "pharmacy_depot";
	}


    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=info_stock_detail.xls');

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

    //no timeout
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
            FROM mst_otoritas_d b 
            WHERE b.kode_otoritas<>-2 AND b.is_show='t'  ORDER BY lower(b.otoritas_d) ";
    $rs  = $base->dbquery($sql);

    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
    
    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }
    
    if ($this->get_var('xls') != 'yes')
    {
        $fungsi =  $base->getLang('Fungsi');
    }
    
    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);
    //cbcoa
	$sqlcoa = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '114%' and allow_post = 't' ORDER BY coacode";
  $sqlcoa = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coaid IN (select coa_inv from mst_kel_brg) and allow_post = 't' order by coacode";
	$coa 	= $base->dbquery($sqlcoa);
	$cbcoa  = $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'");
	
	$rsbentuk = $base->dbquery("SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk");

	$nama_gudang = "";
	if($kode_gk!=''){
		$nama_gudang = $base->dbGetone("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = ".$kode_gk) ;
	}


  $h1 = $this->get_var('h1','f');
  $rsh1 = $base->dbquery("SELECT 'Yes (paling cepat)','t' UNION ALL SELECT 'No (lambat)','f'");
  $show_h1 = $rsh1->getMenu2('h1',$h1,false,0,false,'class="textbox"');

	$mrpid = $this->get_var('mrpid');
  $rs_rak = $base->dbquery("SELECT nama_rak, mrpid FROM mst_rak_penyimpanan ORDER BY nama_rak");
  $cb_rak = $rs_rak->getMenu2('mrpid', $mrpid, true, 0, false, 'id="mrpid" class="textbox"');

    $tpl->assign(array(
	'Coa Inv'		=> $base->getLang("Coa Inventory"),
	'CBCOA'			=> $cbcoa,
		
          'LIST'           => $listxt,
          'MODE'           => $mode,
          'golongan'       => $base->getLang('Kategori Barang'),
          'gol'       => $base->getLang('Type Barang'),
          'KODE_GOLONGAN'       => $base->getLang('Kode Golongan'),
          'NAMA_GOLONGAN'       => $base->getLang('Golongan'),
          'ruangan'        => $base->getLang('Ruangan'),
          'SEMUA_GDG'      => $base->getLang('Semua'),
          'LIHAT'          => $base->getLang('Lihat'),
          'KODE'           => $base->getLang('Kode Item'),
          'barang'         => $base->getLang('Nama Item'),
          'ITEM'           => $base->getLang('Nama Item'),
          'GOL'            => $base->getLang('Kategori Item'),
          'SAT'            => $base->getLang('Satuan'),
          'AWAL'           => $base->getLang('Awal'),
          'AWALAMOUNT'     => $base->getLang('Awal<br>Amount'),
          'ADJ'            => $base->getLang('Adj.'),
          'ADJAMOUNT'      => $base->getLang('Adj.<br>Amount'),
          'IN'             => $base->getLang('Masuk'),
          'INAMOUNT'       => $base->getLang('Masuk<br>Amount'),
          'OUT'            => $base->getLang('Keluar'),
          'OUTAMOUNT'      => $base->getLang('Keluar<br>Amount'),
          'AKHIR'          => $base->getLang('Akhir'),
		  'kodebrg'		   => $kodebrg,
          'brg'            => $brg,
          'tanggal'        => $base->getLang('Tanggal'),
          'TERSEDIA'       => $base->getLang('Tersedia'),
          'DLM_PESANAN'    => $base->getLang('Dlm Pesanan'),
          'UNIT'           => $base->getLang('Satuan'),
          'EXP'            => $base->getLang('Expired'),
          'MIN'            => $base->getLang('Min Qty'),
		  'Material Group'	=> $base->getLang('Material Group'),
		  'CBMATERIAL'		=> $rsbentuk->getMenu2('kode_bentuk',$kode_bentuk,true,false,0,"class='textbox'"), 
          'FUNGSI'         => $fungsi,
          'EXP_TIME'       => $base->getLang('Jenis'),
          'combo_ruangan'  => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox'"),
          'combo_golongan' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
          'cmbGol' => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox'"),
		  'SID'            => MYSID,
		  'VMOD'			=> $vmod,
		  'VFROM'			=> $from,
          'tgl1'           => $tgl1ori,
          'tgl2'           => $tgl2ori,
          'TITLE'          => $base->getLang("Info stok detail"),
          'KOMODITI'    => $base->getlang('Commodity'),
          'H1'    => $show_h1,
	  'VGUDANG'			=> ($this->get_var('xls')=='yes')?$nama_gudang:'',
          'CBRAK' => $cb_rak,
          ));

    $addsqlnya = '';
    $addwhere = '';

    if ($kel_brg != '')
    {
      $addsqlnya .= " AND cc.kel_brg='$kel_brg'";
    }

	if ($mrpid != '') $addsqlnya .= " AND aa.kode_brg IN (SELECT kode_brg FROM mst_setup_minimal aaa WHERE aaa.mrpid=$mrpid AND aaa.kode_gk=$kode_gk)";
    	
	if($coaid != '') $addsqlnya .= " AND aa.coaid=$coaid ";
	
	if($kodebrg != '')  $addwhere .= " AND lower(cc.kode_brg)=lower('$kodebrg')";
	
	if($brg != '') $addwhere .= " AND lower(cc.nama_brg) LIKE lower('%$brg%')";
	
    if($kode_bentuk != '')
		$addwhere .= " AND cc.kode_benbrg = '".$kode_bentuk."' "; 

	if($gol!="")
	{
	    if($gol=="1")
	    {
	      $addwhere .= " AND cc.is_logistik='t'";
	    }
	    elseif($gol=="2")
	    {
	      $addwhere .= " AND cc.is_logistik='f'";
	    }
	}   

		$sql = "SELECT cc.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg, cc.kode_golbrg, cc.golongan, komoditi, material, SUM(awal) AS awal,
			SUM(masuk) AS masuk, SUM(keluar) AS keluar, SUM(volume_akhir) AS volume_akhir, SUM(amount_awal) AS amount_awal,	SUM(masuk_amount) AS masuk_amount,
			SUM(keluar_amount) AS keluar_amount, SUM(amount) AS amount, SUM(wacc) as wacc, cc.nama_rak
			FROM(
				SELECT aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg, cc.kode_golbrg, xx.golongan, ff.keterangan AS komoditi, kk.bentuk AS material, rak.nama_rak,

		SUM(
			CASE
				WHEN (DATE(aa.trans_date) < DATE('$tgl1'))
				THEN (aa.vol * bb.isikecil::NUMERIC)
				ELSE 0
			END
		) AS awal,

		SUM(
			CASE
				WHEN (
					aa.gttid <> 20
					AND aa.gttid <> 53
					AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
					AND aa.vol > 0
				)
				THEN (aa.vol * bb.isikecil::NUMERIC)
				ELSE 0
			END
		) AS masuk,

		SUM(
			CASE
				WHEN (
					aa.gttid <> 20
					AND aa.gttid <> 53
					AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
					AND aa.vol < 0
				)
				THEN (aa.vol * bb.isikecil::NUMERIC)
				ELSE 0
			END
		) AS keluar,

		SUM(
			CASE
				WHEN (
					aa.gttid = 20
					AND aa.gttid = 53
					AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
					AND aa.vol < 0
				)
				THEN (aa.vol * bb.isikecil::NUMERIC)
				ELSE 0
			END
		) AS adj,

		SUM(aa.vol * bb.isikecil::NUMERIC) AS volume_akhir,

		SUM(
			CASE
				WHEN (DATE(aa.trans_date) < DATE('$tgl1'))
				THEN (aa.debet - aa.credit)
				ELSE 0
			END
		) AS amount_awal,

		SUM(
			CASE
				WHEN (
					aa.gttid <> 20
					AND aa.gttid <> 53
					AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
					AND (
						aa.vol >= 0
						OR (aa.vol < 0 AND (aa.debet - aa.credit) > 0)
					)
				)
				THEN (aa.debet - aa.credit)
				ELSE 0
			END
		) AS masuk_amount,

		SUM(
			CASE
				WHEN (
					aa.gttid <> 20
					AND aa.gttid <> 53
					AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
					AND aa.vol < 0
					AND (aa.credit - aa.debet) >= 0
				)
				THEN (aa.credit - aa.debet)
				ELSE 0
			END
		) AS keluar_amount,

		SUM(aa.debet - aa.credit) AS amount,

		SUM(aa.debet - aa.credit) /
		CASE
			WHEN ROUND(SUM(aa.vol * bb.isikecil::NUMERIC),4) = 0 THEN 1
			ELSE SUM(aa.vol * bb.isikecil::NUMERIC)
		END AS wacc

	FROM gl_transdetail aa

	INNER JOIN barang_satuan bb
		ON aa.kode_brg = bb.kode_brg
		AND aa.kode_satuan = bb.kode_satuan

	INNER JOIN mst_barang cc
		ON aa.kode_brg = cc.kode_brg
		AND cc.is_so = 't'
		AND cc.is_aktif = 't'
		$addwhere

	INNER JOIN mst_kel_brg ee
		ON ee.kel_brg = cc.kel_brg
		AND ee.coa_inv = aa.coaid

	LEFT JOIN mst_golongan xx
		ON xx.kode_golongan = cc.kode_golbrg

	LEFT JOIN mst_lokasi ff
		ON cc.kode_lokasi = ff.kode_lokasi

	LEFT JOIN mst_bentuk kk
		ON cc.kode_benbrg = kk.kode_bentuk

	/* ==== LEFT JOIN pengganti subquery nama_rak ==== */
	LEFT JOIN mst_setup_minimal sm
		ON sm.kode_brg = aa.kode_brg
		AND sm.kode_gk = $kode_gk

	LEFT JOIN mst_rak_penyimpanan rak
		ON rak.mrpid = sm.mrpid

	WHERE
		aa.kode_brg IS NOT NULL
		AND aa.kode_gk IS NOT NULL
		AND aa.kode_satuan IS NOT NULL
		AND aa.reff_date IS NOT NULL
		AND aa.vol IS NOT NULL
		$addsqlnya
		AND DATE(aa.trans_date) <= DATE('$tgl2')

	GROUP BY
		aa.kode_brg,
		cc.nama_brg,
		cc.kel_brg,
		cc.kode_satuan,
		cc.kode_golbrg,
		xx.golongan,
		komoditi,
		material,
		rak.nama_rak
) cc

GROUP BY
	cc.kode_brg,
	cc.nama_brg,
	cc.kel_brg,
	cc.kode_satuan,
	cc.kode_golbrg,
	cc.golongan,
	komoditi,
	material,
	cc.nama_rak

ORDER BY
	cc.nama_brg";

    if($kode_gk!=''){
    	$sql = "SELECT
    cc.kode_brg,
    cc.nama_brg,
    cc.kode_satuan,
    cc.kel_brg,
    cc.kode_golbrg,
    cc.golongan,
    cc.komoditi,
    cc.material,
    SUM(cc.awal) AS awal,
    SUM(cc.masuk) AS masuk,
    SUM(cc.keluar) AS keluar,
    SUM(cc.adj) AS adj,
    SUM(cc.volume_akhir) AS volume_akhir,
    SUM(COALESCE(cc.amount_awal,0)) AS amount_awal,
    SUM(cc.masuk_amount) AS masuk_amount,
    SUM(cc.keluar_amount) AS keluar_amount,
    SUM(cc.adj_amount) AS adj_amount,
    SUM(cc.amount) AS amount,
    SUM(cc.wacc) AS wacc,
    SUM(cc.awal_qty_keseluruhan) AS awal_qty_keseluruhan,
    SUM(cc.awal_amount_keseluruhan) AS awal_amount_keseluruhan,
    SUM(cc.qty_keseluruhan) AS qty_keseluruhan,
    SUM(cc.amount_keseluruhan) AS amount_keseluruhan,
    SUM(cc.akhir_amount) AS akhir_amount,
    cc.nama_rak
FROM
(
    SELECT
        aa.kode_brg,
        cc.nama_brg,
        cc.kode_satuan,
        cc.kel_brg,
        cc.kode_golbrg,
        gol.golongan,
        lok.keterangan AS komoditi,
        ben.bentuk AS material,
        rak.nama_rak,

        SUM(
            CASE
                WHEN aa.trans_date < '$tgl1'
                THEN aa.vol * bs.isikecil::NUMERIC
                ELSE 0
            END
        ) AS awal,

        --start
        SUM(
            CASE
                WHEN aa.gttid NOT IN (20,53)
                     AND aa.trans_date BETWEEN '$tgl1' AND '$tgl2'
                     AND aa.vol > 0
                THEN aa.vol * bs.isikecil::NUMERIC
                ELSE 0
            END
        ) AS masuk,

        SUM(
            CASE
                WHEN aa.gttid NOT IN (20,53)
                     AND aa.trans_date BETWEEN '$tgl1' AND '$tgl2'
                     AND aa.vol < 0
                THEN aa.vol * bs.isikecil::NUMERIC
                ELSE 0
            END
        ) AS keluar,

        SUM(
            CASE
                WHEN aa.gttid IN (20,53)
                     AND aa.trans_date BETWEEN '$tgl1' AND '$tgl2'
                THEN aa.vol * bs.isikecil::NUMERIC
                ELSE 0
            END
        ) AS adj,
        --end

        SUM(aa.vol * bs.isikecil::NUMERIC) AS volume_akhir,

        COALESCE(awal_join.amount_awal,0) AS amount_awal,

        --2ndstart
        SUM(
            CASE
                WHEN aa.gttid NOT IN (20,53)
                     AND aa.trans_date BETWEEN '$tgl1' AND '$tgl2'
                     AND ROUND(aa.vol,4) > 0
                THEN (aa.debet - aa.credit)
                ELSE 0
            END
        ) AS masuk_amount,

        SUM(
            CASE
                WHEN aa.gttid NOT IN (20,53)
                     AND aa.trans_date BETWEEN '$tgl1' AND '$tgl2'
                     AND ROUND(aa.vol,4) < 0
                THEN (aa.debet - aa.credit)
                ELSE 0
            END
        ) AS keluar_amount,

        SUM(
            CASE
                WHEN aa.gttid IN (20,53)
                     AND aa.trans_date BETWEEN '$tgl1' AND '$tgl2'
                THEN (aa.debet - aa.credit)
                ELSE 0
            END
        ) AS adj_amount,
        --2ndend

        SUM(aa.debet - aa.credit) AS amount_keseluruhan,
        SUM(aa.vol * bs.isikecil::NUMERIC) AS qty_keseluruhan,

        SUM(
            CASE
                WHEN aa.trans_date < '$tgl1'
                THEN (aa.debet - aa.credit)
                ELSE 0
            END
        ) AS awal_amount_keseluruhan,

        SUM(
            CASE
                WHEN aa.trans_date < '$tgl1'
                THEN aa.vol * bs.isikecil::NUMERIC
                ELSE 0
            END
        ) AS awal_qty_keseluruhan,

        SUM(
            CASE
                WHEN aa.kode_gk = $kode_gk
                THEN aa.debet - aa.credit
                ELSE 0
            END
        ) AS akhir_amount,

        SUM(aa.debet - aa.credit) /
        CASE
            WHEN SUM(aa.vol * bs.isikecil::NUMERIC) = 0 THEN 1
            ELSE SUM(aa.vol * bs.isikecil::NUMERIC)
        END AS wacc,

        (
            SUM(aa.vol * bs.isikecil::NUMERIC) *
            (
                SUM(aa.debet - aa.credit) /
                CASE
                    WHEN SUM(aa.vol * bs.isikecil::NUMERIC) = 0 THEN 1
                    ELSE SUM(aa.vol * bs.isikecil::NUMERIC)
                END
            )
        ) AS amount

    FROM gl_transdetail aa
    INNER JOIN barang_satuan bs
        ON aa.kode_brg = bs.kode_brg
        AND aa.kode_satuan = bs.kode_satuan
    INNER JOIN mst_barang cc
        ON aa.kode_brg = cc.kode_brg $addwhere
    INNER JOIN mst_kel_brg kb
        ON kb.kel_brg = cc.kel_brg
        AND kb.coa_inv = aa.coaid
    LEFT JOIN mst_golongan gol
        ON gol.kode_golongan = cc.kode_golbrg
    LEFT JOIN mst_lokasi lok
        ON cc.kode_lokasi = lok.kode_lokasi
    LEFT JOIN mst_bentuk ben
        ON cc.kode_benbrg = ben.kode_bentuk
    LEFT JOIN mst_setup_minimal sm
        ON aa.kode_gk = sm.kode_gk
        AND aa.kode_brg = sm.kode_brg
    LEFT JOIN mst_rak_penyimpanan rak
        ON sm.mrpid = rak.mrpid
        AND aa.kode_gk = rak.kode_gk
    /* LEFT JOIN pengganti subquery amount_awal */
    LEFT JOIN (
        SELECT
            xx.kode_brg,
            SUM(xx.debet - xx.credit) AS amount_awal
        FROM gl_transdetail xx
        WHERE
            xx.trans_date < '$tgl1'
            AND xx.kode_gk = $kode_gk
        GROUP BY xx.kode_brg
    ) awal_join
        ON awal_join.kode_brg = aa.kode_brg
    WHERE
        1=1
        AND aa.trans_date <= '$tgl2'
        AND aa.kode_gk = $kode_gk
        AND aa.kode_brg IS NOT NULL
        AND aa.kode_satuan IS NOT NULL
        AND aa.vol IS NOT NULL
        AND aa.reff_date IS NOT NULL
        $addsqlnya
    GROUP BY
        aa.kode_brg,
        cc.nama_brg,
        cc.kode_satuan,
        cc.kel_brg,
        cc.kode_golbrg,
        gol.golongan,
        lok.keterangan,
        ben.bentuk,
        rak.nama_rak,
        awal_join.amount_awal
) cc

GROUP BY
    cc.kode_brg,
    cc.nama_brg,
    cc.kode_satuan,
    cc.kel_brg,
    cc.kode_golbrg,
    cc.golongan,
    cc.komoditi,
    cc.material,
    cc.nama_rak

ORDER BY
    cc.nama_brg";
    }
//myprint_r($sql);die();
    

     $h1 = 't';
      if ($h1 == 't') 
      {
        $sql = str_replace('gl_transdetail','inventory_daily', $sql);
        $sql = str_replace('--start','/*', $sql);
        $sql = str_replace('--end',"*/
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk THEN aa.masuk ELSE 0 END) AS masuk,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk THEN aa.keluar ELSE 0 END) AS keluar,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk THEN aa.adj ELSE 0 END) AS adj,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk THEN aa.masuk_amount ELSE 0 END) AS masuk_amount,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk THEN aa.keluar_amount ELSE 0 END) AS keluar_amount,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk THEN aa.adj_amount ELSE 0 END) AS adj_amount,
            ", $sql);
        $sql = str_replace('--2ndstart','/*', $sql);
        $sql = str_replace('--2ndend','*/', $sql);
      }

      
    if($this->get_var('tampil')=='yes')
    {
      //luki: biar ga 2x query berat ...
        //luki: buat di temporary table spy saat sum() bisa query ke temposrary table
        $base->db->beginTrans();
        /*$sqltmp = "CREATE temporary table my_inventory_tmp AS $sql";
        $base->dbquery($sqltmp);
	$sqlnew = "SELECT * FROM my_inventory_tmp";*/
    }


// echo '<pre>'.$sql.'</pre>';
	//die();

        $base->dbquery("set work_mem to '1GB'");
	
	
    if($this->get_var('tampil')=='yes')
    {
    	/*if ($this->S['userdata']->pid == 1) {
    		die("<pre>".$sql."</pre>");
    	}*/
        $p = new TeraNavbar($base);
    	$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    
		if ($this->get_var('xls') == 'yes')
		{
		  $rs = $base->dbquery($sql); //ngga ada paging
		}
		else
		{
		  $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
		}
		//buat total
		//$rsx = $base->dbquery($sql);
        $base->dbquery("set work_mem to DEFAULT");
		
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

		//$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
		  $tpl->Assign('row','<tr><td colspan="12">'.$base->getLang('Data tidak ditemukan !').'</td></tr>');
		  $tpl->Assign('TVT','none');
		}else{
			$tpl->Assign('TVT','');
			while (!$rs->EOF)
			{
				if ($this->get_var('xls') != 'yes')
				{   
					$del_ref="<a href=\"\" onclick=\"NewWindow('?mod=medical_depot_stock_detil_trans&cmd=stock_detail_trans&tgl1=".$tgl1ori."&tgl2=".$tgl2ori."&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&".MYSID."','stok_detil_trans','800','600','yes');return false\">[Kartu stok]</a>" ;
				}	
		 
				$awal   = $rs->fields['awal'];//$rs_stok->fields['stok_awal'];
				$akhir  = $rs->fields['volume_akhir'];
				//$akhir  = $awal+$rs->fields['masuk']+$rs->fields['keluar']+$rs->fields['adj'];
				if($rs->fields['volume_akhir']==0) $volakhir = 1; else $volakhir = $rs->fields['volume_akhir'];
				$wacc   = $rs->fields['wacc'];//$rs->fields['amount']/$volakhir;//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
		        $wacc_awal = $rs->fields['wacc_awal'];
		        $wacc_tengah = $rs->fields['wacc_tengah'];
				//$awalamount 	= $wacc * $awal; //$rs->fields['amount_awal'];
				$awalamount = $rs->fields['amount_awal'];
				//$masukamount  = $wacc * $rs->fields['masuk'];//$rs->fields['masuk_amount'];
				//$masukamount  = $rs->fields['masuk_amount'];
				//$keluaramount   = $wacc * $rs->fields['keluar'];//$rs->fields['keluar_amount'];//
				$keluaramount   = $rs->fields['keluar_amount'];//$rs->fields['keluar_amount'];//
				$adjamount    = $rs->fields['adj_amount'];
				//$amount     = $wacc * $akhir; //$rs->fields['amount'];//
				$amount     = $rs->fields['amount'];//
				

				if(($rs->fields['masuk'] * 1) + ($rs->fields['keluar'] * 1) + ($rs->fields['adj'] * 1)!=0){
					$wacc_pergerakan = ($rs->fields['amount']-$rs->fields['amount_awal'])/(($rs->fields['masuk'] * 1) + ($rs->fields['keluar'] * 1) + ($rs->fields['adj'] * 1));
					//echo $wacc_pergerakan;
					$masukamount = $wacc_pergerakan * ($rs->fields['masuk'] * 1);
                                 $keluaramount = $wacc_pergerakan * ($rs->fields['keluar'] * 1);
                                 $adjamount = ($wacc_pergerakan * ($rs->fields['adj'] * 1));//+($rs->fields['adj_amount_wac']*1);


				}else {
					$wacc_pergerakan = 0;
					if($awal > 0 ){
						$wac_awal = $awalamount / $awal;
					}else{
						$wac_awal = 0;
					}
					$pergerakan_wac = $amount - $awalamount;
					$masukamount = ($rs->fields['masuk']* $wac_awal)+$pergerakan_wac; 
					$keluaramount = $wac_awal * ($rs->fields['keluar'] * 1);
					$adjamount = $wac_awal * ($rs->fields['adj'] * 1);

					if($pergerakan_wac == 0){
						if($masukamount == 0 && $rs->fields['masuk'] > 0){
							$masukamount = $rs->fields['masuk_amount'];
							$wacnew=$rs->fields['masuk_amount']/$rs->fields['masuk'];
						}

						
						if($adjamount == 0 && $rs->fields['adj'] <> 0){
                                                         $adjamount = $rs->fields['adj_amount'];
							 if($rs->fields['masuk'] > 0) $adjamount = $wacnew*$rs->fields['adj'];
                                                }
						
						if($keluaramount == 0 && $rs->fields['keluar'] < 0){
                                                        $keluaramount = $rs->fields['keluar_amount'];
                                                        if ($rs->fields['masuk']==abs($rs->fields['keluar'])) {$keluaramount =-1*$masukamount;}
							else 
							{
								$keluaramount =$wacnew*$rs->fields['keluar'];
							}
                                                }
						// apabila masuk nol dan ada adjsument untuk pengeluaran 
						if($masukamount == 0 && $rs->fields['keluar'] < 0 && $rs->fields['adj'] > 0){
                                                        $keluaramount = $rs->fields['keluar']*($rs->fields['adj_amount']/$rs->fields['adj']);
                                                }
				
					}	
	
				}
				
				$tpl->assignDynamic('row', array(
				'VKODE'    		=> $rs->fields['kode_brg'],
				'VRAK'    		=> $rs->fields['nama_rak'],
				'VITEM'    		=> $rs->fields['nama_brg'],
				'VGOL'     		=> $rs->fields['kel_brg'],
		        'VKODE_GOLONGAN' => $rs->fields['kode_golbrg'],
		        'VNAMA_GOLONGAN' => $rs->fields['golongan'],
				'VSAT'     		=> $rs->fields['kode_satuan'],
				'VMIN'     		=> $rs->fields['min_stok'],
				'VAWAL'    		=> $awal*1,
				'VAWALAMOUNT' 	=> number_format($awalamount,2,'.',','),
				'VIN'      		=> $rs->fields['masuk'] * 1,
				'VINAMOUNT'		=> number_format($masukamount,2,'.',','),
				'VOUT'     		=> $rs->fields['keluar'] * 1,
				'VOUTAMOUNT'	=> number_format($keluaramount,2,'.',','),
				'VADJ'     		=> $rs->fields['adj'] * 1,
				'VADJAMOUNT'	=> number_format($adjamount,2,'.',','),
				'VAKHIR'   		=> $akhir * 1,
				'VWACC'    		=> number_format($wacc,2,'.',','),
				'VAMOUNT'  		=> number_format($amount,2,'.',','),
				//'VAMOUNT'             => number_format($rs->fields['akhir_amount'],2,'.',','),
				'DEL_BUTT' 		=> $del,
				'VFUNGSI'  		=> $del_ref,
        'VKOMODITI'   => $rs->fields['komoditi'],
        'VMATERIAL' => $rs->fields['material'],
			  ));
		  
			  $tpl->parseConcatDynamic('row');
			  $rs->moveNext();
			}
			//ngitung total
			//ngitung total
			$TVAWALAMOUNT = $TVINAMOUNT = $TVOUTAMOUNT =  $TVADJAMOUNT = $TVAMOUNT = 0;
			$sqlc = "SELECT SUM(x.amount_awal) as tvawalamount,
			      SUM(x.masuk_amount) as tvinamount,
			      SUM(x.keluar_amount) as tvoutamount, 
			      SUM(x.adj_amount) as tvadjamount, 
			      SUM(x.amount) as tvamount,
			      SUM(x.awal) as allawal,
			      SUM(x.masuk) as allmasuk,
                      	      SUM(x.keluar) as allkeluar,
                      	      SUM(x.adj) as alladj
			   FROM (".$sql.") x ";
			//echo "<pre>$sqlc</pre>";
			//

			$sqlc = "
WITH my_inventory_tmp AS (
    $sql
)
SELECT
    SUM(x.amount_awal) as tvawalamount,
    SUM(x.masuk_amount) as tvinamount,
    SUM(COALESCE(x.keluaramount,0)) as keluaramount,
    SUM(COALESCE(x.masukamount,0)) as masukamount,
    SUM(COALESCE(x.adjamount,0)) as adjamount,
    SUM(x.keluar_amount) as tvoutamount,
    SUM(x.adj_amount) as tvadjamount,
    SUM(x.amount) as tvamount,
    SUM(x.awal) as allawal,
    SUM(x.masuk) as allmasuk,
    SUM(x.keluar) as allkeluar,
    SUM(x.adj) as alladj
FROM (
    SELECT
	COALESCE(ROUND(
	    CASE WHEN y.tots != 0
		THEN y.wacc_pergerakan * y.masuk
		WHEN y.pergerakan_wac != 0
		THEN (y.masuk * y.wac_awal) + y.pergerakan_wac
		ELSE y.masuk_amount
	    END
	),0) as masukamount,

	COALESCE(ROUND(
	    CASE WHEN y.tots != 0
		THEN y.wacc_pergerakan * y.keluar
		WHEN y.pergerakan_wac != 0
		THEN y.wac_awal * y.keluar
		ELSE y.keluar_amount * -1
	    END
	),0) as keluaramount,

	COALESCE(ROUND(
	    CASE WHEN y.tots != 0
		THEN y.wacc_pergerakan * y.adj
		WHEN y.pergerakan_wac != 0
		THEN y.wac_awal * y.adj
		ELSE y.adj_amount
	    END
	),0) as adjamount,

	y.*
    FROM (
	SELECT
	    *,
	    (amount - amount_awal)
		/ (CASE WHEN (masuk + keluar + adj) = 0
		   THEN 1 ELSE (masuk + keluar + adj) END)
		as wacc_pergerakan,

	    CASE WHEN awal > 0
		THEN amount_awal / COALESCE(awal,1)
		ELSE 0
	    END as wac_awal,

	    (masuk + keluar + adj) as tots,
	    (amount - amount_awal) as pergerakan_wac,

	    COALESCE(masuk_amount,0)
		/ (CASE WHEN masuk = 0 THEN 1 ELSE masuk END)
		as wacnew

	FROM my_inventory_tmp
    ) y
) x
";

			$sqlc_hide = "SELECT SUM(x.amount_awal) as tvawalamount,
                                SUM(x.masuk_amount) as tvinamount,
                                SUM(COALESCE(x.keluaramount,0)) as keluaramount,
                                SUM(COALESCE(x.masukamount,0)) as masukamount,
                                SUM(COALESCE(x.adjamount,0)) as adjamount,
                                SUM(x.keluar_amount) as tvoutamount,
                                SUM(x.adj_amount) as tvadjamount,
                                SUM(x.amount) as tvamount,
                                SUM(x.awal) as allawal,
                                SUM(x.masuk) as allmasuk,
                                SUM(x.keluar) as allkeluar,
                                SUM(x.adj) as alladj
                                FROM (
                                     SELECT
                                        COALESCE(ROUND(CASE WHEN y.tots != 0
                                        THEN y.wacc_pergerakan * (y.masuk * 1)
                                        WHEN y.pergerakan_wac != 0
                                        THEN (y.masuk * y.wac_awal) + y.pergerakan_wac
                                        WHEN y.pergerakan_wac = 0
                                        THEN y.masuk_amount
                                        END),0) as masukamount,
                                        COALESCE(ROUND(CASE WHEN y.tots != 0
                                        THEN y.wacc_pergerakan * (y.keluar * 1)
                                        WHEN y.pergerakan_wac != 0
                                        THEN y.wac_awal * (y.keluar *1)
                                        WHEN y.pergerakan_wac = 0 THEN
                                        (CASE
                                                WHEN (CASE WHEN ((y.masuk * y.wac_awal) + y.pergerakan_wac) = 0 AND y.masuk > 0
                                                THEN y.masuk_amount
                                                ELSE ((y.masuk * y.wac_awal) + y.pergerakan_wac) END) = 0
                                                AND y.keluar < 0 AND y.adj > 0
                                                THEN y.keluar * (y.adj_amount / y.adj)
                                                WHEN (y.wac_awal * (y.keluar *1)) = 0 AND y.keluar < 0
                                                THEN (CASE WHEN y.masuk = y.keluar
                                                THEN (-1 * (y.masuk * y.wac_awal) + y.pergerakan_wac)
                                                ELSE y.wacnew * y.keluar
                                                END)
                                                ELSE y.keluar_amount*-1
                                        END)
                                        END),0) as keluaramount,
                                        COALESCE(ROUND(CASE WHEN y.tots != 0
                                        THEN y.wacc_pergerakan * (y.adj * 1)
                                        WHEN y.pergerakan_wac   != 0
                                        THEN y.wac_awal * (y.adj *1)
                                        WHEN y.pergerakan_wac = 0 THEN
                                        (CASE
                                                WHEN (y.wac_awal * (y.adj *1)) = 0 AND y.adj <> 0
                                                THEN (CASE WHEN y.masuk > 0
                                                THEN  y.wacnew * y.adj
                                                ELSE y.adj_amount
                                                END)
                                        ELSE y.wac_awal * (y.adj *1)
                                        END)
                                        END),0) as adjamount,
                                        y.* FROM (
                                             SELECT (amount - amount_awal ) / (CASE WHEN (masuk + keluar + adj) = 0 THEN 1
                                             ELSE (masuk + keluar + adj) END) as wacc_pergerakan ,
                                             (CASE WHEN awal > 0 THEN amount_awal / COALESCE(awal,1) ELSE 0 END) as wac_awal,
                                             (masuk + keluar + adj) as tots,
                                             (amount - amount_awal) as pergerakan_wac
                                             ,(COALESCE(masuk_amount,0) / (CASE WHEN masuk = 0 THEN 1 ELSE masuk END))  as wacnew
                                             ,*
                                              FROM my_inventory_tmp
                                             )y
                                        ) x    ";
                        //echo "<pre>$sqlc</pre>";
			$rsx = $base->dbquery($sqlc);
			$TVAWALAMOUNT = $rsx->fields['tvawalamount'];
			$TVINAMOUNT   = $rsx->fields['tvinamount'];
			$TVOUTAMOUNT  = $rsx->fields['tvoutamount'];
			$TVADJAMOUNT  = $rsx->fields['tvadjamount'];
			$TVAMOUNT     = $rsx->fields['tvamount'];

			if(($rsx->fields['allmasuk'] * 1) + ($rsx->fields['allkeluar'] * 1) + ($rsx->fields['alladj'] * 1)!=0){
				$wacc_pergerakan_all = ($rsx->fields['tvamount']-$rsx->fields['tvawalamount'])/(($rsx->fields['allmasuk'] * 1) + ($rsx->fields['allkeluar'] * 1) + ($rsx->fields['alladj'] * 1));
				$TVINAMOUNT = $wacc_pergerakan_all * $rsx->fields['allmasuk'];
                        $TVOUTAMOUNT = $wacc_pergerakan_all * $rsx->fields['allkeluar'];
                        $TVADJAMOUNT  = $wacc_pergerakan_all * $rsx->fields['alladj'];
			}	

			else {
				$wacc_pergerakan_all = 0;
				if($rsx->fields['allawal'] > 0){
					$wac_all_awal = $rsx->fields['tvawalamount'] / $rsx->fields['allawal'];
				}else{
					$wac_all_awal = 0;
				}
				$pergerakan_all_wac = $rsx->fields['tvamount'] - $rsx->fields['tvawalamount'];
				$TVINAMOUNT = ($rsx->fields['allmasuk']*$wac_all_awal) + $pergerakan_all_wac ;
				$TVOUTAMOUNT = $wac_all_awal  * ($rsx->fields['allkeluar'] * 1);
				$TVADJAMOUNT  = $wac_all_awal * ($rsx->fields['alladj'] * 1);
			}

			/*$TVINAMOUNT = $wacc_pergerakan_all * $rsx->fields['allmasuk'];
			$TVOUTAMOUNT = $wacc_pergerakan_all * $rsx->fields['allkeluar'];
			$TVADJAMOUNT  = $wacc_pergerakan_all * $rsx->fields['alladj'];*/

			$tpl->assign(array(
			'TVAWALAMOUNT'  => number_format($TVAWALAMOUNT,2,'.',','),
			'TVINAMOUNT' 	=> number_format($TVINAMOUNT,2,'.',','),
			'TVOUTAMOUNT' 	=> number_format($TVOUTAMOUNT,2,'.',','),
			'TVADJAMOUNT' 	=> number_format($TVADJAMOUNT,2,'.',','),
			'TVAMOUNT'	 	=> number_format($TVAMOUNT,2,'.',','),
			));
			
		}


    $base->db->rollbackTrans();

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
    }
    else
    {
        $tpl->assign(array('row'=>'<tr><td colspan="12">&nbsp</td></tr>','PREVNEXT'=>''));
		$tpl->Assign('TVT','none');
    }      

    if($this->use_db_mirror == 't') {
	    $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
	    $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
	    $base->db = $db; // kembalikan variabel $base->db ke state awal
    }
    

    $this->tpl = $tpl;
  }/*}}}*/ 

	function sub_get_data_rak_by_ruangan($base) /*{{{*/
	{
		$kode_gk = $this->get_var('kode_gk');
		$rs_rak = $base->dbquery("SELECT nama_rak, mrpid FROM mst_rak_penyimpanan WHERE kode_gk = $kode_gk ORDER BY nama_rak");
		$cb_rak = $rs_rak->getMenu2('mrpid', null, true, 0, false, 'id="mrpid" class="textbox"');

		die($cb_rak);
	} /*}}}*/

  /* stock detail */
  function sub_stock_detail_ORI($base)/*{{{*/
  {
//    if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $tpl = $base->_get_tpl('medical_depot_stock_detil.html');

    $mode = $this->get_var('mode');
    $cari = $this->get_var('search');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $tgl1ori = $this->get_var('tgl1');
    $tgl2ori = $this->get_var('tgl2');
	$kodebrg = trim($this->get_var('kodebrg'));
    $brg = trim($this->get_var('brg'));
    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
	$kode_bentuk = $this->get_var('kode_bentuk');
    $gol = $this->get_var('gol');
    $brg = $this->get_var('brg');
	$from = $this->get_var('from');
	$coaid    = trim($this->get_var('coaid'));
	if($from=='apotek'){
		$vmod = "apotek_pharmacy_depot";
	}else{
		$vmod = "pharmacy_depot";
	}


    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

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

    $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
            FROM mst_otoritas_d b 
            WHERE b.kode_otoritas<>-2  ORDER BY lower(b.otoritas_d) ";
    $rs  = $base->dbquery($sql);
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
    
    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }
    
    if ($this->get_var('xls') != 'yes')
    {
        $fungsi =  $base->getLang('Fungsi');
    }
    
    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);
    //cbcoa
	$sqlcoa = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '114%%%' and allow_post = 't' AND is_del = 'f'";
	$coa 	= $base->dbquery($sqlcoa);
	$cbcoa  = $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'");
	
	$rsbentuk = $base->dbquery("SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk");
	
    $tpl->assign(array(
	'Coa Inv'		=> $base->getLang("COA"),
	'CBCOA'			=> $cbcoa,
		
          'LIST'           => $listxt,
          'MODE'           => $mode,
          'golongan'       => $base->getLang('Kategori Barang'),
          'gol'       => $base->getLang('Golongan Barang'),
          'ruangan'        => $base->getLang('Ruangan'),
          'SEMUA_GDG'      => $base->getLang('Semua'),
          'LIHAT'          => $base->getLang('Lihat'),
          'KODE'           => $base->getLang('Kode Item'),
          'barang'         => $base->getLang('Nama Item'),
          'ITEM'           => $base->getLang('Nama Item'),
          'GOL'            => $base->getLang('Kategori Item'),
          'SAT'            => $base->getLang('Satuan'),
          'AWAL'           => $base->getLang('Stok Awal'),
          'AWALAMOUNT'     => $base->getLang('Nominal<br>Awal'),
          'ADJ'            => $base->getLang('Penyesuaian'),
          'ADJAMOUNT'      => $base->getLang('Nominal Peyesuaian'),
          'IN'             => $base->getLang('Stok Masuk'),
          'INAMOUNT'       => $base->getLang('Nominal<br>Masuk'),
          'OUT'            => $base->getLang('Stok Keluar'),
          'OUTAMOUNT'      => $base->getLang('Nominal<br>Keluar'),
          'AKHIR'          => $base->getLang('Akhir'),
		  'kodebrg'		   => $kodebrg,
          'brg'            => $brg,
          'tanggal'        => $base->getLang('Periode'),
          'TERSEDIA'       => $base->getLang('Tersedia'),
          'DLM_PESANAN'    => $base->getLang('Dlm Pesanan'),
          'UNIT'           => $base->getLang('Satuan'),
          'EXP'            => $base->getLang('Expired'),
          'MIN'            => $base->getLang('JMLH. QTY'),
		  'Material Group'	=> $base->getLang('Kelompok Barang'),
		  'CBMATERIAL'		=> $rsbentuk->getMenu2('kode_bentuk',$kode_bentuk,true,false,0,"class='textbox'"), 
          'FUNGSI'         => $fungsi,
          'EXP_TIME'       => $base->getLang('Jenis'),
          'combo_ruangan'  => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox'"),
          'combo_golongan' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
          'cmbGol' => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox'"),
		  'SID'            => MYSID,
		  'VMOD'			=> $vmod,
		  'VFROM'			=> $from,
          'tgl1'           => $tgl1,
          'tgl2'           => $tgl2,
          'TITLE'          => $base->getLang("Informasi (Stok Detail)"),
	  'SUPP'		   => $base->getlang('Suplier'),
	  'MINN'			=> $base->getLang('Min'),
	  'MAX'				=> $base->getLang('Max'),
          ));

	$addJOIN = $addJOIN3 = '';
	    if ($kel_brg != '')
	    {
	      $addJOIN = " AND cc.kel_brg='$kel_brg'";
	      $addJOIN3 = " AND zz.kel_brg = '$kel_brg'";
	    }
	    
	    if($kode_gk!='') 
	    {
	        $addsqlnya = " AND aa.kode_gk={$kode_gk} ";
	        $addSQL2 = " AND xx.kode_gk = ".$kode_gk;
	    }
	   	
	    //$add_join = ($kode_gk!='')?" INNER JOIN (SELECT kode_brg FROM gl_transdetail WHERE kode_gk=$kode_gk AND kode_satuan NOTNULL AND reff_date NOTNULL GROUP BY kode_brg) d ON d.kode_brg=aa.kode_brg":"";
	    
		if($coaid != '') {
			$addsqlnya .= " AND aa.coaid='$coaid' ";
			$addSQL2 .= " AND xx.coaid='$coaid' ";
		}
		
		if($kodebrg != '') {
			$addsqlnya .= " AND lower(cc.kode_brg) LIKE lower('%$kodebrg%')";
			$addSQL2 .= " AND LOWER(zz.kode_brg) LIKE LOWER('%$kodebrg%')";
		}
		
		if($brg != '') {
			$addsqlnya .= " AND lower(cc.nama_brg) LIKE lower('%$brg%')";
			$addSQL2 .= " AND LOWER(zz.nama_brg) LIKE LOWER('%$brg%')";
		}
		
	    if($gol!="")
	    {
			if($gol=="1")
			{
				//$addJOIN2 = "INNER JOIN mst_golongan ff ON (ff.kode_golongan=cc.kode_golbrg AND ff.is_log='t')";
				$addJOIN2 = " AND cc.is_logistik = 't'";
				$addJOIN4 = " AND zz.is_logistik = 't'";
			}
			elseif($gol=="2")
			{
				//$addJOIN2 = " INNER JOIN mst_golongan ff ON (ff.kode_golongan=cc.kode_golbrg AND (ff.is_log='f' OR ff.is_log IS NULL))";
				$addJOIN2 = " AND cc.is_logistik = 'f'";
				$addJOIN4 = " AND zz.is_logistik = 'f'";
			}
		}    
		
		if($kode_bentuk != '') {
			$addsqlnya .= " AND cc.kode_benbrg = '".$kode_bentuk."' "; 
			$addSQL2 .= " AND zz.kode_benbrg = '".$kode_bentuk."' "; 
		}
       
      $sql = "SELECT 
				SUM(CASE WHEN DATE(aa.trans_date) < DATE('$tgl1') THEN 
            	    (aa.debet-aa.credit) ELSE 0 END) AS amount_awal,
				SUM(CASE WHEN DATE(aa.trans_date) < DATE('$tgl1') THEN 
                    (aa.vol*bb.isikecil) ELSE 0 END) AS awal,
							
	  			SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
                    DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0) THEN 
            	    (aa.debet-aa.credit) ELSE 0 END) AS masuk_amount,
				SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0) THEN 
                     (aa.credit-aa.debet) ELSE 0 END) AS keluar_amount,
				SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) THEN 
                     (aa.debet-aa.credit) ELSE 0 END) AS adj_amount, 				
	  			aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,  dd.stok_min,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
                    DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0) THEN 
            	    (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS adj,
				SUM(aa.debet-aa.credit) as amount,
				SUM(aa.vol*bb.isikecil) as volume_akhir,
				(CASE WHEN (SUM(aa.vol*bb.isikecil)) = 0 THEN 
					0 
				ELSE
					(SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / SUM(aa.vol*bb.isikecil))
				END) AS wacc 
                --SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / SUM(aa.vol*bb.isikecil) AS wacc
            FROM gl_transdetail aa
            INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
            INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg {$addJOIN})
            INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
            {$addJOIN2}
            LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
			
            WHERE 1=1
				{$addsqlnya}
                AND DATE(aa.trans_date) <= date('$tgl2')
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
                AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur
            GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,  dd.stok_min,  cc.kode_satuan, aa.kode_gk
			ORDER BY cc.nama_brg";

	if ($kode_gk != '') {
			$sql = "SELECT aa.kode_brg, aa.nama_brg, aa.kode_satuan, aa.kel_brg, --aa.stok_min,
						SUM(aa.amount_awal) AS amount_awal,
						SUM(aa.awal) AS awal,
                        SUM(aa.masuk_amount) AS masuk_amount,
                        SUM(aa.keluar_amount) AS keluar_amount,
						SUM(aa.adj_amount) AS adj_amount,
		                SUM(aa.masuk) AS masuk,
		                SUM(aa.keluar) AS keluar,
		               	SUM(aa.adj) AS adj,
						SUM(aa.amount) AS amount,
						SUM(aa.volume_akhir) AS volume_akhir,
						SUM(aa.wacc) AS wacc
					FROM (
						SELECT aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg, --dd.stok_min,
							(
								SELECT
								    --(SUM(CASE WHEN xx.kode_gk = $kode_gk THEN xx.vol * yy.isikecil ELSE 0 END)
								    (SUM(xx.vol * yy.isikecil)
									*
			                  		SUM(CASE WHEN xx.debet > 0 THEN xx.debet ELSE (-1 * xx.credit) END) / CASE WHEN SUM(xx.vol * yy.isikecil) = 0 THEN
			                  				1
			                  			ELSE
			                  				SUM(xx.vol * yy.isikecil)
			                  			END) AS amount
								FROM gl_transdetail xx
								INNER JOIN barang_satuan yy ON xx.kode_brg = yy.kode_brg AND xx.kode_satuan = yy.kode_satuan
								INNER JOIN mst_barang zz ON xx.kode_brg = zz.kode_brg $addJOIN3
								INNER JOIN mst_kel_brg aaa ON zz.kel_brg = aaa.kel_brg AND aaa.coa_inv = xx.coaid
								$addJOIN4
								--LEFT JOIN mst_setup_minimal xy ON xx.kode_brg = xy.kode_brg AND xx.kode_gk = xy.kode_gk
								WHERE 1 = 1
									AND xx.kode_brg = aa.kode_brg
									AND DATE(xx.trans_date) < DATE('$tgl1')
									AND xx.kode_brg IS NOT NULL AND xx.kode_gk IS NOT NULL AND xx.vol IS NOT NULL
									AND xx.kode_satuan IS NOT NULL AND xx.reff_date IS NOT NULL
									AND (SUBSTRING(xx.log_data, 1, 7) <> 'HD_ADM:' OR xx.log_data ISNULL)
									$addSQL2
								GROUP BY xx.kode_brg, zz.nama_brg, zz.kel_brg, zz.kode_satuan --, xy.stok_min
								ORDER BY zz.nama_brg
	                        ) AS amount_awal,

	                        -- SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1') AND aa.kode_gk = $kode_gk) THEN
	                        SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1')) THEN
	                            	(aa.vol * bb.isikecil)
	                            ELSE
	                            	0
	                            END) AS awal,

	                        -- SUM(CASE WHEN (aa.kode_gk = $kode_gk AND aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
	                        SUM(CASE WHEN (aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
	                        	AND aa.vol > 0) THEN
	                        		(aa.debet - aa.credit)
	                        	ELSE
	                        		0
	                        	END) AS masuk_amount,

	                        -- SUM(CASE WHEN (aa.kode_gk = $kode_gk AND aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
	                        SUM(CASE WHEN (aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
	                        	AND aa.vol < 0) THEN
	                        		(aa.debet - aa.credit)
	                        	ELSE
	                        		0
	                        	END) AS keluar_amount,

							-- SUM(CASE WHEN (aa.kode_gk = $kode_gk AND aa.gttid IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) THEN
							SUM(CASE WHEN ( aa.gttid IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) THEN
									(aa.debet - aa.credit)
								ELSE
									0
								END) AS adj_amount,

			                -- SUM(CASE WHEN (aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0 AND aa.kode_gk = $kode_gk) THEN
			                SUM(CASE WHEN (aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0) THEN
	                            	(aa.vol * bb.isikecil)
	                            ELSE
	                            	0
	                            END) AS masuk,

			                -- SUM(CASE WHEN (aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0 AND aa.kode_gk = $kode_gk) THEN
			                SUM(CASE WHEN (aa.gttid NOT IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0) THEN
	                                (aa.vol * bb.isikecil)
	                            ELSE
	                            	0
	                            END) AS keluar,

			               	-- SUM(CASE WHEN (aa.gttid IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk = $kode_gk) THEN
			               	SUM(CASE WHEN (aa.gttid IN (20, 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) THEN
	                                (aa.vol * bb.isikecil)
	                            ELSE
	                            	0
	                            END) AS adj,

							-- (SUM(CASE WHEN aa.kode_gk = $kode_gk THEN aa.vol * bb.isikecil ELSE 0 END)
							(SUM(aa.vol * bb.isikecil)
							*
	                  		SUM(CASE WHEN aa.debet > 0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol * bb.isikecil) = 0 THEN
	                  				1
	                  			ELSE
	                  				SUM(aa.vol * bb.isikecil)
	                  			END) AS amount,

							-- SUM(CASE WHEN aa.kode_gk = $kode_gk THEN aa.vol * bb.isikecil ELSE 0 END) AS volume_akhir,
							SUM(aa.vol * bb.isikecil) AS volume_akhir,

							SUM(aa.debet - aa.credit) / (CASE WHEN SUM(aa.vol * bb.isikecil) = 0 THEN 1 ELSE SUM(aa.vol * bb.isikecil) END) AS wacc
			            FROM gl_transdetail aa
			            INNER JOIN barang_satuan bb ON aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan
			            INNER JOIN mst_barang cc ON aa.kode_brg = cc.kode_brg $addJOIN
			            INNER JOIN mst_kel_brg ee ON ee.kel_brg = cc.kel_brg AND ee.coa_inv = aa.coaid
			            $addJOIN2
			            --LEFT JOIN mst_setup_minimal dd ON aa.kode_brg = dd.kode_brg AND aa.kode_gk = dd.kode_gk
			            WHERE 1 = 1
			                AND DATE(aa.trans_date) <= DATE('$tgl2')
			                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL
			                AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
			                AND (SUBSTRING(aa.log_data, 1, 7) <> 'HD_ADM:' OR aa.log_data ISNULL)--- hide Hack data akibat retur
							$addsqlnya
						GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg --, dd.stok_min
						) aa
					GROUP BY aa.kode_brg, aa.nama_brg, aa.kode_satuan, aa.kel_brg --, aa.stok_min
					ORDER BY aa.nama_brg";
		}
		//$this->myprint_r($sql);
	 /*
    $sql = "SELECT DISTINCT
	  			aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,  --dd.stok_min,
	sum(CASE WHEN dd.stok_min IS NULL THEN 0 ELSE dd.stok_min END) as stok_min,
                SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1') AND aa.kode_gk=$kode_gk) THEN 
                    (aa.vol*bb.isikecil) ELSE 0 END) AS awal,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
                    DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0  AND aa.kode_gk=$kode_gk) THEN 
            	    (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0  AND aa.kode_gk=$kode_gk) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')  AND aa.kode_gk=$kode_gk) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS adj,
				SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END) as volume_akhir,
                SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc,
                
                (SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1') AND aa.kode_gk=$kode_gk) THEN (aa.vol*bb.isikecil) ELSE 0 END)
                  *
                SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS amount_awal,
                
                (SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0  AND aa.kode_gk=$kode_gk) THEN (aa.vol*bb.isikecil) ELSE 0 END)
                   *
                 SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS masuk_amount,
                 
                (SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0  AND aa.kode_gk=$kode_gk) THEN (aa.vol*bb.isikecil) ELSE 0 END)
                   *
                SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS keluar_amount,
                
                (SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')  AND aa.kode_gk=$kode_gk) THEN (aa.vol*bb.isikecil) ELSE 0 END)
                   *
                 SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS adj_amount,
                 
                (SUM(CASE WHEN aa.kode_gk=$kode_gk THEN aa.vol*bb.isikecil ELSE 0 END)
                   *
                SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS amount
                ,(SELECT gg.nama_supp FROM mst_supplier gg WHERE gg.kode_supp=ff.kode_supp) as supp
		,sum(coalesce(hh.stok_min,'0')) as min,sum(coalesce(hh.stok_max,'0')) as max
            FROM gl_transdetail aa
            INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
            INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg {$addJOIN})
            INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
            $add_join
--            {$addJOIN2}
            LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
	    LEFT JOIN obatsupplier ff ON(cc.kode_brg = ff.kode_brg)
	    LEFT JOIN mst_setup_minimal hh ON(cc.kode_brg = hh.kode_brg AND aa.kode_gk = hh.kode_gk)
			
            WHERE 1=1
				{$addsqlnya}
                AND DATE(aa.trans_date) <= date('$tgl2')
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
                AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur
--		AND cc.kode_brg = ff.kode_brg
--		AND cc.kode_brg = hh.kode_brg
--		AND aa.kode_gk = hh.kode_gk
		{$addJOIN2}
            GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,   cc.kode_satuan ,ff.kode_supp --,hh.stok_min ,hh.stok_max
			ORDER BY cc.nama_brg";*/
    //echo '<pre>'.$sql.'</pre>';
	
	
    if($this->get_var('tampil')=='yes')
    {
        $p = new TeraNavbar($base);
    	$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    
		if ($this->get_var('xls') == 'yes')
		{
		  $rs = $base->dbquery($sql); //ngga ada paging
		}
		else
		{
		  $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
		}
		//buat total
		//$rsx = $base->dbquery($sql);
		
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

		//$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
		  $tpl->Assign('row','<tr><td colspan="12">'.$base->getLang('Data tidak ditemukan !').'</td></tr>');
		  $tpl->Assign('TVT','none');
		}else{
			$tpl->Assign('TVT','');
			while (!$rs->EOF)
			{
				if ($this->get_var('xls') != 'yes')
				{   
					$del_ref="<a href=\"\" onclick=\"NewWindow('?mod=medical_depot_stock_detil_trans&cmd=stock_detail_trans&tgl1=".$tgl1ori."&tgl2=".$tgl2ori."&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&".MYSID."','stok_detil_trans','800','600','yes');return false\">[Kartu stok]</a>" ;
				}	
		 
				/*$sql_stok = "SELECT
								SUM(CASE WHEN DATE(aa.trans_date) < '$tgl1' THEN (aa.vol*bb.isikecil) ELSE 0 END) AS stok_awal
							FROM gl_transdetail aa
							INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
							INNER JOIN mst_barang cc ON(cc.kode_brg=aa.kode_brg)
							INNER JOIN mst_kel_brg dd ON(cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv)
							WHERE 1=1
								AND aa.kode_gk={$kode_gk} AND aa.kode_brg='".$rs->fields['kode_brg']."'
								AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
								AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL";
				$rs_stok = $base->dbQuery($sql_stok);*/
				$awal   = $rs->fields['awal'];//$rs_stok->fields['stok_awal'];
				$akhir  = $rs->fields['volume_akhir'];
				//$akhir  = $awal+$rs->fields['masuk']+$rs->fields['keluar']+$rs->fields['adj'];
				if($rs->fields['volume_akhir']==0) $volakhir = 1; else $volakhir = $rs->fields['volume_akhir'];
				$wacc   = $rs->fields['wacc'];//$rs->fields['amount']/$volakhir;//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
				/*$awalamount 	= $wacc * $awal; //$rs->fields['amount_awal'];
				$masukamount 	= $wacc * $rs->fields['masuk'];//$rs->fields['masuk_amount'];
				$keluaramount 	= $wacc * $rs->fields['keluar'];//$rs->fields['keluar_amount'];//
				$adjamount 		= $wacc * $rs->fields['adj']; //$rs->fields['adj_amount'];
				$amount 		= $wacc * $akhir; //$rs->fields['amount'];//*/

				$awalamount = $rs->fields['amount_awal'];
				$masukamount = $rs->fields['masuk_amount'];
				$keluaramount = $rs->fields['keluar_amount'];
				$adjamount = $rs->fields['adj_amount'];
				$amount = $rs->fields['amount'];

				// if (($rs->fields['masuk'] * 1) + ($rs->fields['keluar'] * 1) + ($rs->fields['adj'] * 1) != 0)
				// 	$wacc_pergerakan = ($rs->fields['amount'] - $rs->fields['amount_awal']) / (($rs->fields['masuk'] * 1) + ($rs->fields['keluar'] * 1) + ($rs->fields['adj'] * 1));
				// else
				// 	$wacc_pergerakan = 0;

				// $masukamount = $wacc_pergerakan * ($rs->fields['masuk'] * 1);
				// $keluaramount = $wacc_pergerakan * ($rs->fields['keluar'] * 1);
				// $adjamount = $wacc_pergerakan * ($rs->fields['adj'] * 1);
				
				$tpl->assignDynamic('row', array(
				'VKODE'    		=> $rs->fields['kode_brg'],
				'VITEM'    		=> $rs->fields['nama_brg'],
				'VGOL'     		=> $rs->fields['kel_brg'],
				'VSAT'     		=> $rs->fields['kode_satuan'],
				'VMIN'     		=> $rs->fields['min_stok'],
				'VAWAL'    		=> $awal,
				'VAWALAMOUNT' 	=> number_format($awalamount,2,'.',','),
				'VIN'      		=> $rs->fields['masuk'],
				'VINAMOUNT'		=> number_format($masukamount,2,'.',','),
				'VOUT'     		=> abs($rs->fields['keluar']),
				'VOUTAMOUNT'	=> number_format(abs($keluaramount),2,'.',','),
				'VADJ'     		=> $rs->fields['adj'],
				'VADJAMOUNT'	=> number_format($adjamount,2,'.',','),
				'VAKHIR'   		=> number_format($akhir,2,'.',','),
				'VWACC'    		=> number_format(abs($wacc),2,'.',','),
				'VAMOUNT'  		=> number_format($amount,2,'.',','),
				'DEL_BUTT' 		=> $del,
				'VFUNGSI'  		=> $del_ref,
				'VSUPP'			=> $rs->fields['supp'],
				'VMIN'			=> $rs->fields['min'],
				'VMAX'			=> $rs->fields['max'],
			  ));
		  
			  $tpl->parseConcatDynamic('row');
			  $rs->moveNext();
			}
			//ngitung total
			$TVAWALAMOUNT = $TVINAMOUNT = $TVOUTAMOUNT =  $TVADJAMOUNT = $TVAMOUNT = 0;
			$sqlc = "SELECT SUM(x.amount_awal) as tvawalamount,
							SUM(x.masuk_amount) as tvinamount,
							SUM(x.keluar_amount) as tvoutamount, 
							SUM(x.adj_amount) as tvadjamount,
							SUM(x.amount) as tvamount
							-- ,
							-- SUM(x.masuk) as allmasuk,
       --                	    SUM(x.keluar) as allkeluar,
       --                	    SUM(x.adj) as alladj
					 FROM (".$sql.") x ";
			//echo "<pre>$sqlc</pre>";
			$rsx = $base->dbquery($sqlc);
			$TVAWALAMOUNT = $rsx->fields['tvawalamount'];
			$TVINAMOUNT   = $rsx->fields['tvinamount'];
			$TVOUTAMOUNT  = $rsx->fields['tvoutamount'];
			$TVADJAMOUNT  = $rsx->fields['tvadjamount'];
			$TVAMOUNT  	  = $rsx->fields['tvamount'];

			// if (($rsx->fields['tvamount'] - $rsx->fields['tvawalamount']) > 0 OR ($rsx->fields['tvamount'] - $rsx->fields['tvawalamount']) < 0)
			// 	$wacc_pergerakan_all = ($rsx->fields['tvamount'] - $rsx->fields['tvawalamount']) / (($rsx->fields['allmasuk'] * 1) + ($rsx->fields['allkeluar'] * 1) + ($rsx->fields['alladj'] * 1));
			// else
			// 	$wacc_pergerakan_all = 0;

			// $TVINAMOUNT = $wacc_pergerakan_all * $rsx->fields['allmasuk'];
			// $TVOUTAMOUNT = $wacc_pergerakan_all * $rsx->fields['allkeluar'];
			// $TVADJAMOUNT  = $wacc_pergerakan_all * $rsx->fields['alladj'];
			
			$tpl->assign(array(
			'TVAWALAMOUNT'  => number_format($TVAWALAMOUNT,2,'.',','),
			'TVINAMOUNT' 	=> number_format($TVINAMOUNT,2,'.',','),
			'TVOUTAMOUNT' 	=> number_format(abs($TVOUTAMOUNT),2,'.',','),
			'TVADJAMOUNT' 	=> number_format($TVADJAMOUNT,2,'.',','),
			'TVAMOUNT'	 	=> number_format($TVAMOUNT,2,'.',','),
			));
			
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
    }
    else
    {
        $tpl->assign(array('row'=>'<tr><td colspan="12">&nbsp</td></tr>','PREVNEXT'=>''));
		$tpl->Assign('TVT','none');
    }      
    

    $this->tpl = $tpl;
  }/*}}}*/
 

/* stock detail trans*/
  function sub_stock_detail_trans($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl     = $base->_get_tpl('medical_depot_stock_detil_trans.html');
    $tgl1    = $this->get_var('tgl1');
    $tgl2    = $this->get_var('tgl2');
    $brg     = trim($this->get_var('brg'));
    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
    $brg     = $this->get_var('brg');
    $kd_brg  = $this->get_var('kode_brg');


    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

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

    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }
    $tpl->assign(array(
          'LIST'        => $listxt,
          'MODE'        => $mode,
          'TUTUP'       => $base->getLang('Tutup'),
          'golongan'    => $base->getLang('Tipe Item'),
          'ruangan'     => $base->getLang('Ruangan'),
          'SEMUA_GDG'   => $base->getLang('Semua'),
          'LIHAT'       => $base->getLang('Lihat'),
          'KODE'        => $base->getLang('Kode'),
          'barang'      => $base->getLang('Nama Item'),
          'ITEM'        => $base->getLang('Nama Item'),
          'GOL'         => $base->getLang('Tipe Item'),
          'SAT'         => $base->getLang('Satuan'),
          'AWAL'        => $base->getLang('Awal'),
          'ADJ'         => $base->getLang('Adjustment'),
          'IN'          => $base->getLang('Masuk'),
          'OUT'         => $base->getLang('Keluar'),
          'AKHIR'       => $base->getLang('Akhir'),
          'brg'         => $brg,
          'tanggal'     => $base->getLang('Tanggal'),
          'TERSEDIA'    => $base->getLang('Tersedia'),
          'DLM_PESANAN' => $base->getLang('Dlm Pesanan'),
          'UNIT'        => $base->getLang('Satuan'),
          'EXP'         => $base->getLang('Expired'),
          'MIN'         => $base->getLang('Min Qty'),
          'FUNGSI'      => $base->getLang('Fungsi'),
          'EXP_TIME'    => $base->getLang('Jenis'),
          'TYPETRANS'   => $base->getLang('Type transaksi'),
          'EXPIRE'      => $base->getLang('Tanggal'),          
          'KODEGK'      => $kode_gk,
          'KELBRG'      => $kel_brg,
          'SID'         => MYSID,
          'tgl1'        => $tgl1,
          'tgl2'        => $tgl2,
          'KDBRG'       => $kd_brg,
          'NMBRG'       => $this->get_var("nm_brg")
          ));

    $sql = "SELECT aa.reff_code,aa.gttid, aa.other_reff_code, aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg, 
                dd.stok_min , ee.typename, aa.trans_date, aa.gttid, gg.nama_supp, hh.name_real, aa.reff_kode_gk, aa.kode_gk,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
                DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0) THEN 
                (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS adj
            FROM gl_transdetail aa
				INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
				INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
				INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
				LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
				INNER JOIN gl_transtype ee ON (aa.gttid=ee.gttid)
                LEFT JOIN mst_supplier gg ON (gg.coid=aa.coid) 
                LEFT JOIN person hh ON (aa.create_id=hh.pid)
            WHERE 1=1
                AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                AND aa.kode_gk={$kode_gk} AND aa.kode_brg='{$kd_brg}'
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                AND aa.kode_satuan IS NOT NULL AND aa.reff_date NOTNULL
                AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur
            GROUP BY aa.gltid,aa.reff_code,aa.gttid,aa.other_reff_code, aa.kode_brg, cc.nama_brg, cc.kel_brg,   
					  dd.stok_min, cc.kode_satuan,ee.typename, aa.gttid, aa.trans_date, aa.kode_gk, aa.reff_kode_gk, gg.nama_supp, hh.name_real
            ORDER BY aa.trans_date";
      
    $rs = $base->dbQuery($sql);
    
    $nama_brg = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE TRIM(kode_brg)=TRIM('$kd_brg')");
    $title  = "
    			<header>
					<div class='search-toggle'>".$base->getLang('Periode')." ".$tgl1." S/D ".$tgl2."</div>
    				Kartu stok
    			</header>
    			<div class='padding-10 form-bg'>
					<fieldset>
						<div>
							<label>".$base->getLang('Barang')."</label>
							<span>[".$kd_brg."] ".$nama_brg."</span>
						</div>
					</fieldset>
					<fieldset class='fth'>
						<div>
							<label>".$base->getLang('Satuan')."</label>
							<span>".$rs->fields['kode_satuan']."</span>
						</div>
					</fieldset>
					<fieldset class='fth'>
						<div>
							<label>".$base->getLang('Minimum Stok')."</label>
							<span>".$rs->fields['stok_min']."</span>
						</div>
					</fieldset>
					<fieldset class='hlf'>
						<div>
							<label>".$base->getLang('Ruang')."</label>
							<span>".$base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d={$kode_gk}")."</span>
						</div>
					</fieldset>
    			</div>
    		  ";

    $tpl->assign("TITLE", $title);
    
    $sql_stok = "SELECT
                    SUM(CASE WHEN DATE(aa.trans_date) < DATE('$tgl1') THEN (aa.vol*bb.isikecil) ELSE 0 END) AS stok_awal
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON(cc.kode_brg=aa.kode_brg)
                INNER JOIN mst_kel_brg dd ON(cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv)
                WHERE 1=1
                    AND aa.kode_gk={$kode_gk} AND aa.kode_brg='{$kd_brg}'
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
                    AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur";
    $rs_stok = $base->dbQuery($sql_stok);
    
    $awal = $rs_stok->fields['stok_awal'];
    $akhir =0;    
     
    if($rs->recordCount()<1)
        $tpl->assign('row','<tr><td>-</td><td>'.date('d F Y',strtotime($tgl2)).'</td><td>'.$awal.'</td><td>0</td><td>0</td><td>0</td><td>'.$awal.'</td></tr>');
        
    $d = new dateparse;
    while (!$rs->EOF)
    {
	    
        $note = '';
		if($rs->fields['gttid']==10 OR $rs->fields['gttid']==69)
			$note = 'Transaksi Resep No : '.$rs->fields['reff_code'].', Pasien : '.strtoupper($rs->fields['other_reff_code']);
		elseif($rs->fields['gttid']==5)
			$note =$rs->fields['reff_code'].', User : '.$rs->fields['name_real'].', Supplier : '.$rs->fields['nama_supp'].', No PO : '.$rs->fields['other_reff_code'];
		elseif($rs->fields['gttid']==52) 
        {
            $asal = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['kode_gk']);
            $tuju = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['reff_kode_gk']);
		    if($rs->fields['masuk']<1)
                $note ='Asal : '.$asal.', Tujuan : '.$tuju;
            else
                $note ='Asal : '.$tuju.', Tujuan : '.$asal;
		}
        elseif(($rs->fields['gttid']==53) || (($rs->fields['gttid']==20)) || ($rs->fields['gttid']==60)) 
        {
            $note ='User : '.$rs->fields['name_real'];
        }
		
						
    	$akhir = $awal + ($rs->fields['masuk'] + $rs->fields['keluar'] + $rs->fields['adj']);
	
		$tpl->assignDynamic('row', array(
			'VKODE'      => $rs->fields['kode_brg'],
			'VITEM'      => $rs->fields['nama_brg'],
			'VGOL'       => $rs->fields['kel_brg']/*$rs->fields['banyak']*/,
			'VSAT'       => $rs->fields['kode_satuan'],
			'VAWAL'      => $awal,
			'VTYPETRANS' => $rs->fields['typename'].' '.$note,
			'VIN'        => $rs->fields['masuk'] ,
			'VMIN'       => $rs->fields['min_stok'],
			'VOUT'       => $rs->fields['keluar'],
			'VAKHIR'     => $this->format_money($base,$akhir,false,3,false)*1,
			'VADJ'       => $rs->fields['adj'],
			'VEXPIRE'    => $d->dbtstamp2string($rs->fields['trans_date'])
		));
		$awal = $akhir;
		  
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
    }
    //echo $rowcount;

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
  
  /* kartu stock*/
  function sub_kartu_stock($base)/*{{{*/
  {
    // if($_SESSION['userdata']->pid=='1') $base->db->debug = true;  
    $tpl = $base->_get_tpl('medical_depot_kartu_stok.html');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    //$kode_gk = $this->get_var('kode_gk', $_SESSION['userdata']->ruang);
    $kode_gk = $this->get_var('kode_gk','1');
    $kel_brg = $this->get_var('kel_brg');
    $brg = $this->get_var('brg');
    $kd_brg = $this->get_var('brg');


    set_time_limit(0);
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    //B: use_db_mirror
    $this->_check_use_db_mirror($base);
    if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
    $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

    $base->dbQuery("set statement_timeout=0"); // no timeout
    $base->dbQuery("set work_mem to '1GB'"); // set work memory
    }
    //E: use_db_mirror

	$from = $this->get_var('from');
	
	if($from=='apotek')
	{
		$vmod = "apotek_pharmacy_depot";
	}elseif ($from=='depo') {
		$vmod = "room_depot";
	}else{
		$vmod = "pharmacy_depot";
	}

    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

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

    /* 
    	Megaloman
    	07 Februari 2019
    	Hak akses per gudang
    */
    $sqladd_gudang = "";
    if($this->S['userdata']->is_admin == 'f')
    {
	    $sql_access = "SELECT gudang FROM web_users WHERE pid = " . $this->S['userdata']->pid;
	    $unserialize_gudang_access = $base->dbGetone($sql_access);
	    if($unserialize_gudang_access) {
	    	$serialize_access = unserialize($unserialize_gudang_access);
	    	$gudang_access = "";
	    	if(is_array($serialize_access) && count($serialize_access) > 0) foreach($serialize_access as $k => $v) {
	    		$gudang_access .= $v . ",";
	    	}
	    	$gudang_access = trim($gudang_access,',');
	    	$sqladd_gudang = " AND b.kode_otoritas_d IN ($gudang_access)";
	    	//$addsql_access = 
	    }
	}

    $sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
			 WHERE b.kode_otoritas  IN(1,2,5,6) $sqladd_gudang ORDER BY nama_ruang
             --WHERE (b.kode_otoritas = 2) OR (b.kode_otoritas = 1)  ORDER BY nama_ruang ";
    $rs  = $base->dbquery($sql);
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
    
    

    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }
	
	 $namab = $base->dbgetone("SELECT nama_brg FROM mst_barang where kode_brg='".$kd_brg."'");
	  
	 
    $tpl->assign(array(
          'TITLE'          => $base->getLang('Kartu Stok'), 
          'LIST'           => $listxt,
          'MODE'           => $mode,
          'TUTUP'          => $base->getLang('Tutup'),
          'golongan'       => $base->getLang('Kategori Item'),
          'ruangan'        => $base->getLang('Ruangan'),
          'SEMUA_GDG'      => $base->getLang('Semua'),
          'LIHAT'          => $base->getLang('Lihat'),
          'KODE'           => $base->getLang('Kode'),
          'barang'         => $base->getLang('Kode Item'),
          'ITEM'           => $base->getLang('Nama Item'),
          'GOL'            => $base->getLang('Tipe Item'),
          'SAT'            => $base->getLang('Satuan'),
          'AWAL'           => $base->getLang('Stok Awal'),
          'ADJ'            => $base->getLang('Penyesuaian Stok'),
          'IN'             => $base->getLang('Stok Masuk'),
          'OUT'            => $base->getLang('Stok Keluar'),
          'AKHIR'          => $base->getLang('Akhir'),
          'brg'            => $brg,
          'tanggal'        => $base->getLang('Tanggal'),
          'TERSEDIA'       => $base->getLang('Tersedia'),
          'DLM_PESANAN'    => $base->getLang('Dlm Pesanan'),
          'UNIT'           => $base->getLang('Satuan'),
          'EXP'            => $base->getLang('Expired'),
		  'MIN'            => $base->getLang('JMLH. MIN'),
		  // start hendri 20-05-2018
		  'UOM'            => $base->getLang('Satuan'),
		  // end hendri 20-05-2018
          'FUNGSI'         => $base->getLang('Fungsi'),
          'EXP_TIME'       => $base->getLang('Jenis'),
          'TYPETRANS'      => $base->getLang('Tipe transaksi'),
          'TGLTRANS'       => $base->getLang('Tanggal Transaksi'),
          'combo_ruangan'  => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'"),
          'combo_golongan' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox' id='kel_brg'"),          
          'KODEGK'         => $kode_gk,
          'KELBRG'         => $kel_brg,
          'SID'            => MYSID,
          'VMOD' 			=> $vmod,
          'VFROM'			=> $from,
          'tgl1'           => $tgl1,
          'tgl2'           => $tgl2,
          'KDBRG'          => $kd_brg,
          'NMBRG'          => $this->get_var("nm_brg"),
		  'VNAMAOBAT'=>$namab,
          ));
        
	$tglcek = explode("-",$tgl1);				
	$tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
	
	$tglcek = explode("-",$tgl2);				
	$tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
				 
    $addJOIN = '';
    if ($kel_brg != '')
    {
      $addJOIN = " AND cc.kel_brg='$kel_brg'";
    }
    
    if($kode_gk=='1')
    {
        $add_field  = " cc.min_stok AS stok_min ";
        $add_field2 = " cc.min_stok ";
    }
        
    else
    {
        $add_field  = " dd.stok_min ";
        $add_field2 = " dd.stok_min ";
    }

    $h1 = 't';
    if ($h1 == 't')
    {
	    $sql = str_replace('gl_transdetail', 'inventory_daily', $sql);
	    $sql_stok = str_replace('gl_transdetail', 'inventory_daily', $sql_stok);
    }
    
    if($this->get_var('tampil')=='yes')
    {
    $sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,   {$add_field} , ee.typename, aa.trans_date, aa.other_reff_code,
                    ff.name_real, gg.nama_supp, aa.gttid, aa.reff_code, aa.kode_gk, aa.reff_kode_gk,aa.subid,
                    SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
            DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0) THEN 
            (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                    SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0) THEN 
                                (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                    SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) THEN 
                                (aa.vol*bb.isikecil) ELSE 0 END) AS adj, aa.regpid, aa.detailnote
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (TRIM(aa.kode_brg)=TRIM(bb.kode_brg) AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg {$addJOIN})
                INNER JOIN mst_kel_brg hh ON (hh.kel_brg=cc.kel_brg AND hh.coa_inv=aa.coaid)
                LEFT JOIN mst_setup_minimal dd ON(TRIM(aa.kode_brg)=TRIM(dd.kode_brg) AND aa.kode_gk=dd.kode_gk)
                INNER JOIN gl_transtype ee ON (aa.gttid=ee.gttid)
                INNER JOIN person ff ON (aa.create_id=ff.pid)
                LEFT JOIN mst_supplier gg ON (gg.coid=aa.coid)
                WHERE 1=1
                    AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                    AND aa.kode_gk={$kode_gk} AND aa.kode_brg='{$kd_brg}'
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.kode_satuan IS NOT NULL AND aa.reff_date NOTNULL
                    AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur
                GROUP BY aa.gltid, aa.reff_code, aa.kode_brg, aa.gttid, aa.other_reff_code, cc.nama_brg, cc.kel_brg,   dd.stok_min ,  
                         cc.kode_satuan,ee.typename, aa.trans_date, ff.name_real, gg.nama_supp, aa.kode_gk, aa.reff_kode_gk, aa.subid, aa.regpid, aa.detailnote, $add_field2
                ORDER BY aa.trans_date";
		//echo  $sql;
		                      
    if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	/*foreach($arr as $k => $v){
      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
  	}  
	$link .= $add_link;
 	
	//print_r($link);
	
	global $QUERY_STRING;
 	$QUERY_STRING = $link; 
	
	$p = new TeraNavbar($base,'row');
	$p->show_page_num=false;
    $maxnum = 40;
	$rs = $p->Execute($sql,$maxnum,$maxnum);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}*/
	$rs = $base->dbQuery($sql);
	$tpl->assign('PREVNEXT','');

    $sql_stok = "SELECT
                     SUM(CASE WHEN DATE(aa.trans_date) < DATE('$tgl1') THEN (aa.vol*bb.isikecil) ELSE 0 END) AS stok_awal,
                     cc.nama_brg, cc.kode_satuan, cc.kel_brg, cc.kode_brg, {$add_field}
                 FROM gl_transdetail aa
                 INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                 INNER JOIN mst_barang cc ON (cc.kode_brg=aa.kode_brg)
				 INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                 LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
			    WHERE 1=1
                     AND aa.kode_gk={$kode_gk} AND aa.kode_brg='{$kd_brg}'
                     AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                     AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
                     AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL)
                 GROUP BY cc.kode_brg,cc.nama_brg,cc.kode_satuan,cc.kel_brg, $add_field2";
				 
    $rs_stok = $base->dbQuery($sql_stok);
    
    $awal  = $rs_stok->fields['stok_awal']; 
    $akhir = 0;    
    
    if($rs->EOF)
	{
		$tpl->assign('row','<tr><td>-</td><td>'.date('d F Y',strtotime($tgl2)).
                           '</td><td>'.$awal.'</td><td>0</td><td>0</td><td>0</td><td>'.$awal.
                           '</td><td>'.$rs->fields['stok_min'].'</td></tr>');
	} 
    while (!$rs->EOF)
    {
        
        $note = '';
		if($rs->fields['gttid']==10 OR $rs->fields['gttid']==69)// note : penjualan obat alkes or hutang patient
    {
      if ($rs->fields['regpid'] != '')
      {
        $nama_pasien = $base->dbGetOne("SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE name_real END) AS nama_pasien
                        FROM regpatient a, person b 
                        WHERE b.pid = a.pid AND a.regpid = ".$rs->fields['regpid']);
      }
      else $nama_pasien = $rs->fields['other_reff_code'];

			$note = 'Transaksi Resep No : '.$rs->fields['reff_code'].', User : '.$rs->fields['name_real'].', Pasien : '.strtoupper($nama_pasien).' Jam '.date('H:i:s',strtotime($rs->fields['trans_date']));
    }
		elseif($rs->fields['gttid']==5)// note : material receipt
			$note =$rs->fields['reff_code'].', User : '.$rs->fields['name_real'].', Supplier : '.$rs->fields['nama_supp'].', No PO : '.$rs->fields['other_reff_code'];
		elseif($rs->fields['gttid']==52) // note : room inventory movement 
        {
            $asal = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['kode_gk']);
            if ($rs->fields['kode_gk'] == -3) $asal .= '-'.$base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = ".$rs->fields['subid']);

            $tuju = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['reff_kode_gk']);
            if ($rs->fields['reff_kode_gk'] == -3) $tuju .= '-'.$base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = ".$rs->fields['subid']);

		    if($rs->fields['masuk']<1)
                $note ='Asal : '.$asal.', Tujuan : '.$tuju.', User : '.$rs->fields['name_real'];
            else
                $note ='Asal : '.$tuju.', Tujuan : '.$asal.', User : '.$rs->fields['name_real'];
		}
        elseif(($rs->fields['gttid']==53) || (($rs->fields['gttid']==20)))// note : stock opname or inventory adjustment 
        {
            $note ='User : '.$rs->fields['name_real'];
        }
        elseif($rs->fields['gttid']==55)// note : inventory return from patient 
        {
			$retur_pasien = $base->dbgetone("SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE name_real END) as nama_pasien
											 FROM regpatient a, person b 
											 WHERE a.pid = b.pid and a.regpid = ".$rs->fields['regpid']);
        	$note = 'Transaksi Retur No : '.$rs->fields['reff_code'].', User : '.$rs->fields['name_real'].', Pasien : '.strtoupper($retur_pasien).' Jam '.date('H:i:s',strtotime($rs->fields['trans_date']));
        }
		elseif($rs->fields['gttid']==59)
		{
			// note : cost item usage 
			$asal = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['kode_gk']);
            $tuju = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['reff_kode_gk']);
			$note ='Asal : '.$asal.', Tujuan : '.$tuju.', User : '.$rs->fields['name_real'];
		}elseif($rs->fields['gttid']==60) // note : item production
		{
			list($grp,$paket) = split('#',$rs->fields['detailnote']);
			$note = $paket.', User : '.$rs->fields['name_real'];
		}
        
        $akhir = $awal + ($rs->fields['masuk'] + $rs->fields['keluar'] + $rs->fields['adj']);

        $tpl->assignDynamic('row', array(
              'VKODE'      => $rs->fields['kode_brg'],
              'VITEM'      => $rs->fields['nama_brg'],
              'VGOL'       => $rs->fields['kel_brg']/*$rs->fields['banyak']*/,
              'VSAT'       => $rs->fields['kode_satuan'],
              'VTGL'       => date('d F Y',strtotime($rs->fields['trans_date'])),
              'VAWAL'      => $awal,
              'VTYPETRANS' => $rs->fields['typename'].' '.$note,
              'VIN'        =>  $this->format_money($base,$rs->fields['masuk'],false,3,false)*1,//$rs->fields['masuk'],
              'VMIN'       => $this->format_money($base,$rs->fields['min_stok'],false,3,false)*1,// $rs->fields['min_stok'],
              'VOUT'       => $this->format_money($base,ABS($rs->fields['keluar']),false,3,false)*1,// $rs->fields['keluar'],
              'VAKHIR'     =>  $this->format_money($base,$akhir,false,3,false)*1,//$akhir,
			  'VADJ'       => $rs->fields['adj'],
			  // start hendri 20-05-2018
			  'VUOM'       => $rs->fields['kode_satuan'],
			  // end hendri 20-05-2018
        ));
        $awal = $akhir;
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    //echo $rowcount;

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
    }
    else
    {
        $tpl->assign(array(
              'row'      =>'<tr><td colspan="12">&nbsp;</td></tr>',
              'PREVNEXT' => ""
        ));
    }

    if($this->use_db_mirror == 't') {
	    $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
	    $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
	    $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    $this->tpl = $tpl;
  }/*}}}*/
 
  // FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] START

  /**
   * Kumpulan event yang membentuk kartu stok item reuse, sudah terurut
   * tanggal & jam. Satu baris = satu kejadian pada satu unit + kode barang.
   *
   * Unit untuk event yang menyangkut kode reuse selalu diambil dari unit
   * tempat item dibuka, bukan dari gudang reuse, supaya saldo satu item
   * tidak berpindah unit di tengah umurnya.
   */
  private function get_reuse_event($base, $kode_gk, $kd_brg, $kel_brg, $tgl2)/*{{{*/
  {
    $f_gudang = ($kode_gk != '') ? " AND t.kode_gk = ".intval($kode_gk)." " : "";
    $f_brg    = ($kd_brg != '')  ? " AND td.kode_brg = '".$kd_brg."' " : "";
    $f_kel    = ($kel_brg != '') ? " AND mb.kel_brg = '".$kel_brg."' " : "";

    // gl_transdetail menyimpan sebagian posting lebih dari satu kali dengan
    // gltdid yang sama, jadi tiap posting disaring satu baris lebih dulu agar
    // mutasi stok tidak terhitung ganda.
    $f_gl_gudang_dedup = ($kode_gk != '') ? " AND gl.kode_gk = ".intval($kode_gk)." " : "";
    $f_gl_brg_dedup    = ($kd_brg != '')  ? " AND gl.kode_brg = '".$kd_brg."' " : "";

    $f_rb_brg = ($kd_brg != '') ? " AND rb.kode_brg = '".$kd_brg."' " : "";

    // Unit pembukaan per kode reuse: reuse_brg.kode_trans_d menunjuk ke baris
    // transaksi_d saat item pertama kali dibuka ke pasien.
    $unit_buka = "SELECT rb.kode_reuse, rb.kode_brg, tb.kode_gk AS unit_buka
                  FROM reuse_brg rb
                  JOIN transaksi_d tdb ON tdb.kode_trans_d = rb.kode_trans_d
                  JOIN transaksi tb ON tb.kode_trans = tdb.kode_trans
                  WHERE COALESCE(rb.kode_reuse, '') NOT IN ('', '-') $f_rb_brg";

    // Kode reuse yang lahir dari satu transaksi pembukaan.
    $kode_lahir = "SELECT rb.kode_trans_d,
                          string_agg(rb.kode_reuse, ', ' ORDER BY rb.kode_reuse) AS kode_list
                   FROM reuse_brg rb
                   WHERE rb.kode_trans_d IS NOT NULL
                     AND COALESCE(rb.kode_reuse, '') NOT IN ('', '-') $f_rb_brg
                   GROUP BY rb.kode_trans_d";

    $f_unit_cssd  = ($kode_gk != '') ? " AND COALESCE(ub2.unit_buka, tb.kode_gk) = ".intval($kode_gk)." " : "";
    $f_unit_pakai = ($kode_gk != '') ? " AND ub.unit_buka = ".intval($kode_gk)." " : "";
    $f_brg_rr     = ($kd_brg != '')  ? " AND rr.kode_brg = '".$kd_brg."' " : "";

    // 1. Mutasi stok barang baru di gudang/unit (GRN, distribusi, penyesuaian,
    //    retur, dll). Transaksi pasien (gttid 10/69) sengaja tidak diambil di
    //    sini karena sudah diwakili baris pembukaan dari transaksi_d, supaya
    //    stok baru tidak berkurang dua kali.
    $sql_gl = "SELECT gd.trans_date AS event_time,
                      (CASE WHEN gd.gttid = 5 THEN 'GRN'
                            WHEN gd.gttid IN (20, 53) THEN 'PENYESUAIAN'
                            ELSE 'MUTASI' END) AS event_type,
                      '' AS kode_reuse,
                      '' AS kode_list,
                      gt.typename AS tipe_nama,
                      COALESCE(gd.reff_code, '') AS no_dok,
                      '' AS department,
                      COALESCE(sp.nama_supp, '') AS supplier,
                      COALESCE(pr.name_real, '') AS user_name,
                      (CASE WHEN gd.vol > 0 THEN  (gd.vol * bs.isikecil) ELSE 0 END) AS qty_masuk,
                      (CASE WHEN gd.vol < 0 THEN -(gd.vol * bs.isikecil) ELSE 0 END) AS qty_keluar,
                      1 AS urut,
                      gd.kode_gk AS unit_ref,
                      gd.kode_brg AS brg_ref
               FROM (SELECT DISTINCT ON (gl.gltdid)
                            gl.gltdid, gl.trans_date, gl.kode_gk, gl.kode_brg, gl.kode_satuan,
                            gl.vol, gl.gttid, gl.reff_code, gl.reff_date, gl.coaid, gl.coid,
                            gl.create_id, gl.log_data
                     FROM gl_transdetail gl
                     JOIN mst_barang mbr ON (mbr.kode_brg = gl.kode_brg AND mbr.is_reuse IS TRUE)
                     WHERE DATE(gl.trans_date) <= DATE('$tgl2')
                       $f_gl_gudang_dedup $f_gl_brg_dedup
                     ORDER BY gl.gltdid) gd
               INNER JOIN barang_satuan bs ON (TRIM(gd.kode_brg) = TRIM(bs.kode_brg) AND gd.kode_satuan = bs.kode_satuan)
               INNER JOIN mst_barang mb ON (mb.kode_brg = gd.kode_brg)
               INNER JOIN mst_kel_brg kb ON (kb.kel_brg = mb.kel_brg AND kb.coa_inv = gd.coaid)
               INNER JOIN gl_transtype gt ON (gt.gttid = gd.gttid)
               LEFT JOIN person pr ON (pr.pid = gd.create_id)
               LEFT JOIN mst_supplier sp ON (sp.coid = gd.coid)
               WHERE gd.gttid NOT IN (10, 69)
                 AND DATE(gd.trans_date) <= DATE('$tgl2')
                 AND gd.kode_brg IS NOT NULL AND gd.kode_gk IS NOT NULL
                 AND gd.vol IS NOT NULL AND gd.kode_satuan IS NOT NULL AND gd.reff_date IS NOT NULL
                 AND (SUBSTRING(gd.log_data, 1, 7) <> 'HD_ADM:' OR gd.log_data IS NULL)
                 $f_kel";

    // 2. Pembukaan + transaksi pasien ke-1: item baru dibuka, kode reuse
    //    terbentuk saat kode diaktifkan CSSD dan ditarik lewat kode_trans_d.
    $sql_buka = "SELECT t.tanggal AS event_time,
                        'PEMBUKAAN' AS event_type,
                        '' AS kode_reuse,
                        COALESCE(kl.kode_list, '') AS kode_list,
                        '' AS tipe_nama,
                        COALESCE(t.no_resep, '') AS no_dok,
                        COALESCE(dp.name_short, '') AS department,
                        '' AS supplier,
                        COALESCE(pr.name_real, '') AS user_name,
                        0 AS qty_masuk,
                        td.banyak AS qty_keluar,
                        2 AS urut,
                        t.kode_gk AS unit_ref,
                        td.kode_brg AS brg_ref
                 FROM transaksi t
                 JOIN transaksi_d td ON td.kode_trans = t.kode_trans
                 JOIN mst_barang mb ON mb.kode_brg = td.kode_brg
                 LEFT JOIN ($kode_lahir) kl ON kl.kode_trans_d = td.kode_trans_d
                 LEFT JOIN department dp ON dp.did = t.kode_ruang
                 LEFT JOIN person pr ON pr.pid = t.create_id
                 WHERE td.is_reuse IS TRUE
                   AND COALESCE(td.kode_reuse, '') IN ('', '-')
                   AND t.not_billed = 'f'
                   AND DATE(t.tanggal) <= DATE('$tgl2')
                   $f_gudang $f_brg $f_kel";

    // 3. Item kotor diterima CSSD (pengajuan reuse dari unit).
    $sql_terima = "SELECT rr.create_time AS event_time,
                          'DITERIMA_CSSD' AS event_type,
                          COALESCE(NULLIF(rr.kode_reuse, '-'), rb.kode_reuse, '') AS kode_reuse,
                          '' AS kode_list,
                          '' AS tipe_nama,
                          'REQ-' || rr.rreid AS no_dok,
                          COALESCE(dp.name_short, '') AS department,
                          '' AS supplier,
                          COALESCE(pr.name_real, '') AS user_name,
                          0 AS qty_masuk,
                          0 AS qty_keluar,
                          3 AS urut,
                          COALESCE(ub2.unit_buka, tb.kode_gk) AS unit_ref,
                          rr.kode_brg AS brg_ref
                   FROM request_reuse rr
                   JOIN transaksi_d tdb ON tdb.kode_trans_d = rr.kode_trans_d
                   JOIN transaksi tb ON tb.kode_trans = tdb.kode_trans
                   JOIN mst_barang mb ON mb.kode_brg = rr.kode_brg
                   LEFT JOIN reuse_brg rb ON (rb.kode_trans_d = rr.kode_trans_d AND COALESCE(NULLIF(rr.kode_reuse, '-'), '') = '')
                   LEFT JOIN ($unit_buka) ub2 ON ub2.kode_reuse = NULLIF(rr.kode_reuse, '-')
                   LEFT JOIN department dp ON dp.did = tb.kode_ruang
                   LEFT JOIN person pr ON pr.pid = rr.create_id
                   WHERE rr.create_time IS NOT NULL
                     AND DATE(rr.create_time) <= DATE('$tgl2')
                     $f_brg_rr $f_kel $f_unit_cssd";

    // 4. Aktivasi kode oleh CSSD. Waktu & user aktivasi berasal dari
    //    request_reuse.approve_time; data lama yang belum punya kolom itu
    //    jatuh ke jejak waktu yang tersisa di reuse_brg.
    $sql_aktif = "SELECT COALESCE(rr.approve_time, rb.modify_time, rb.create_time, rr.create_time) AS event_time,
                         'AKTIVASI' AS event_type,
                         COALESCE(NULLIF(rr.kode_reuse, '-'), rb.kode_reuse, '') AS kode_reuse,
                         '' AS kode_list,
                         '' AS tipe_nama,
                         'REQ-' || rr.rreid AS no_dok,
                         '' AS department,
                         '' AS supplier,
                         COALESCE(pr.name_real, '') AS user_name,
                         0 AS qty_masuk,
                         0 AS qty_keluar,
                         4 AS urut,
                         COALESCE(ub2.unit_buka, tb.kode_gk) AS unit_ref,
                         rr.kode_brg AS brg_ref
                  FROM request_reuse rr
                  JOIN transaksi_d tdb ON tdb.kode_trans_d = rr.kode_trans_d
                  JOIN transaksi tb ON tb.kode_trans = tdb.kode_trans
                  JOIN mst_barang mb ON mb.kode_brg = rr.kode_brg
                  LEFT JOIN reuse_brg rb ON (rb.kode_trans_d = rr.kode_trans_d
                                             AND (COALESCE(NULLIF(rr.kode_reuse, '-'), '') = ''
                                                  OR rb.kode_reuse = rr.kode_reuse))
                  LEFT JOIN ($unit_buka) ub2 ON ub2.kode_reuse = NULLIF(rr.kode_reuse, '-')
                  LEFT JOIN person pr ON pr.pid = COALESCE(rr.approve_id, rr.modify_id, rr.create_id)
                  WHERE rr.status = '1'
                    AND DATE(COALESCE(rr.approve_time, rb.modify_time, rb.create_time, rr.create_time)) <= DATE('$tgl2')
                    $f_brg_rr $f_kel $f_unit_cssd";

    // 5. Transaksi pasien memakai kode reuse yang sudah ada (pemakaian ke-2 dst).
    $sql_pakai = "SELECT t.tanggal AS event_time,
                         'REUSE' AS event_type,
                         td.kode_reuse AS kode_reuse,
                         '' AS kode_list,
                         '' AS tipe_nama,
                         COALESCE(t.no_resep, '') AS no_dok,
                         COALESCE(dp.name_short, '') AS department,
                         '' AS supplier,
                         COALESCE(pr.name_real, '') AS user_name,
                         0 AS qty_masuk,
                         0 AS qty_keluar,
                         5 AS urut,
                         ub.unit_buka AS unit_ref,
                         td.kode_brg AS brg_ref
                  FROM transaksi t
                  JOIN transaksi_d td ON td.kode_trans = t.kode_trans
                  JOIN mst_barang mb ON mb.kode_brg = td.kode_brg
                  JOIN ($unit_buka) ub ON ub.kode_reuse = td.kode_reuse
                  LEFT JOIN department dp ON dp.did = t.kode_ruang
                  LEFT JOIN person pr ON pr.pid = t.create_id
                  WHERE td.is_reuse IS TRUE
                    AND COALESCE(td.kode_reuse, '') NOT IN ('', '-')
                    AND t.not_billed = 'f'
                    AND DATE(t.tanggal) <= DATE('$tgl2')
                    $f_unit_pakai $f_brg $f_kel";

    // 6. Pemusnahan item reuse.
    $sql_musnah = "SELECT COALESCE(rr.approve_time, rb.modify_time, rr.create_time) AS event_time,
                          'PEMUSNAHAN' AS event_type,
                          COALESCE(NULLIF(rr.kode_reuse, '-'), rb.kode_reuse, '') AS kode_reuse,
                          '' AS kode_list,
                          '' AS tipe_nama,
                          'REQ-' || rr.rreid AS no_dok,
                          '' AS department,
                          '' AS supplier,
                          COALESCE(pr.name_real, '') AS user_name,
                          0 AS qty_masuk,
                          0 AS qty_keluar,
                          6 AS urut,
                          COALESCE(ub2.unit_buka, tb.kode_gk) AS unit_ref,
                          rr.kode_brg AS brg_ref
                   FROM request_reuse rr
                   JOIN transaksi_d tdb ON tdb.kode_trans_d = rr.kode_trans_d
                   JOIN transaksi tb ON tb.kode_trans = tdb.kode_trans
                   JOIN mst_barang mb ON mb.kode_brg = rr.kode_brg
                   LEFT JOIN reuse_brg rb ON (rb.kode_trans_d = rr.kode_trans_d
                                              AND (COALESCE(NULLIF(rr.kode_reuse, '-'), '') = ''
                                                   OR rb.kode_reuse = rr.kode_reuse))
                   LEFT JOIN ($unit_buka) ub2 ON ub2.kode_reuse = NULLIF(rr.kode_reuse, '-')
                   LEFT JOIN person pr ON pr.pid = COALESCE(rr.approve_id, rr.modify_id, rr.create_id)
                   WHERE rr.status = '3'
                     AND DATE(COALESCE(rr.approve_time, rb.modify_time, rr.create_time)) <= DATE('$tgl2')
                     $f_brg_rr $f_kel $f_unit_cssd";

    $sql = "SELECT * FROM (
              $sql_gl
              UNION ALL $sql_buka
              UNION ALL $sql_terima
              UNION ALL $sql_aktif
              UNION ALL $sql_pakai
              UNION ALL $sql_musnah
            ) ev
            WHERE ev.event_time IS NOT NULL
            ORDER BY ev.unit_ref, ev.brg_ref, ev.event_time, ev.urut";

    return $base->dbQuery($sql);
  }/*}}}*/

  /**
   * Memutar ulang seluruh event reuse dari awal sampai akhir periode, lalu
   * mengembalikan tiap baris kartu stok beserta saldo berjalan, status kode,
   * dan hasil validasinya. Saldo awal baris pertama dalam periode otomatis
   * benar karena event sebelum periode ikut diputar, hanya tidak ditampilkan.
   */
  private function replay_reuse_event($rows, $limit_reuse, $kd_brg)/*{{{*/
  {
    $nama_tipe = array(
      'GRN'           => 'Penerimaan Barang Baru (GRN)',
      'PENYESUAIAN'   => 'Penyesuaian Stok',
      'MUTASI'        => 'Mutasi Stok',
      'PEMBUKAAN'     => 'Pembukaan + Transaksi Pasien (ke-1)',
      'DITERIMA_CSSD' => 'Diterima CSSD',
      'AKTIVASI'      => 'Aktivasi Kode di CSSD',
      'REUSE'         => 'Transaksi Pasien Reuse',
      'PEMUSNAHAN'    => 'Pemusnahan',
    );

    $status_kode    = array(); // kode reuse => status terakhir
    $pakai_ke       = array(); // kode reuse => pemakaian pasien terakhir
    $limit_kode     = array(); // kode reuse => limit yang berlaku saat dibuka
    $stok_baru      = 0;
    $reuse_aktif    = 0;
    $non_aktif      = 0;
    $limit_habis    = 0;
    $sisa_kapasitas = 0;
    $baris          = array();

    foreach ($rows as $ev)
    {
      $tipe  = $ev['event_type'];
      $waktu = $ev['event_time'];

      // Satu pembukaan bisa melahirkan lebih dari satu kode reuse bila yang
      // dibuka lebih dari satu item sekaligus.
      $kode_list = trim($ev['kode_list']);
      if ($tipe == 'PEMBUKAAN')
        $kode_row = ($kode_list != '') ? array_map('trim', explode(',', $kode_list)) : array('');
      else
        $kode_row = array(trim($ev['kode_reuse']));

      $masuk  = floatval($ev['qty_masuk']);
      $keluar = floatval($ev['qty_keluar']);

      $stok_awal_baris  = $stok_baru;
      $aktif_awal_baris = $reuse_aktif;

      $aktif_masuk  = 0;
      $aktif_keluar = 0;
      $temuan       = array();
      $status_akhir = array();
      $info_kode    = array();

      foreach ($kode_row as $kode)
      {
        if ($kode == '')
          continue;

        $sebelum = isset($status_kode[$kode]) ? $status_kode[$kode] : '';
        $limit_k = isset($limit_kode[$kode]) ? $limit_kode[$kode] : $limit_reuse;
        $ke      = isset($pakai_ke[$kode]) ? $pakai_ke[$kode] : 0;

        // Kode barang di dalam kode reuse harus sama dengan kode barang item.
        $kode_dari_reuse = $this->kode_brg_dari_reuse($kode);
        if ($kd_brg != '' && $kode_dari_reuse != '' && $kode_dari_reuse != $kd_brg)
          $temuan[] = 'Kode Reuse tidak sesuai Kode Barang';

        if ($tipe == 'PEMBUKAAN')
        {
          if ($sebelum != '')
            $temuan[] = 'Kode Reuse sudah pernah dibuka';
          if ($stok_awal_baris < 1)
            $temuan[] = 'Stok baru kosong';

          $limit_kode[$kode] = $limit_reuse;
          $limit_k           = $limit_reuse;
          $ke                = 1;
          $pakai_ke[$kode]   = 1;
          $baru              = ($limit_k > 1) ? 'NON-AKTIF' : 'LIMIT HABIS';
        }
        elseif ($tipe == 'DITERIMA_CSSD')
        {
          if ($sebelum == 'LIMIT HABIS')
            $temuan[] = 'Limit habis - kirim untuk dimusnahkan';

          $baru = ($sebelum != '') ? $sebelum : 'NON-AKTIF';
        }
        elseif ($tipe == 'AKTIVASI')
        {
          if ($sebelum != 'NON-AKTIF')
            $temuan[] = 'Aktivasi tidak valid (status '.($sebelum != '' ? $sebelum : 'belum dibuka').')';
          else
            $aktif_masuk++;

          $baru = 'AKTIF';
        }
        elseif ($tipe == 'REUSE')
        {
          if ($sebelum == '')
            $temuan[] = 'Kode belum pernah dibuka';

          $ke = $ke + 1;
          $pakai_ke[$kode] = $ke;

          if ($ke > $limit_k)
            $temuan[] = 'LEWAT LIMIT';
          if ($sebelum == 'NON-AKTIF' || $sebelum == 'LIMIT HABIS')
            $temuan[] = 'DIPAKAI SAAT KODE '.$sebelum;

          if ($sebelum == 'AKTIF')
            $aktif_keluar++;

          $baru = ($ke < $limit_k) ? 'NON-AKTIF' : 'LIMIT HABIS';
          $sisa_kapasitas--;
        }
        elseif ($tipe == 'PEMUSNAHAN')
        {
          if ($sebelum != 'LIMIT HABIS')
            $temuan[] = 'Dimusnahkan sebelum limit';

          $sisa_item = $limit_k - $ke;
          if ($sisa_item > 0)
            $sisa_kapasitas -= $sisa_item;

          $baru = 'DIMUSNAHKAN';
        }
        else
        {
          $baru = $sebelum;
        }

        if ($tipe == 'PEMBUKAAN')
          $sisa_kapasitas += ($limit_k - 1);

        // Jumlah kode non-aktif dan limit habis dihitung dari perpindahan status.
        if ($sebelum == 'NON-AKTIF') $non_aktif--;
        if ($sebelum == 'LIMIT HABIS') $limit_habis--;
        if ($baru == 'NON-AKTIF') $non_aktif++;
        if ($baru == 'LIMIT HABIS') $limit_habis++;

        $status_kode[$kode] = $baru;
        $status_akhir[]     = $baru;
        $info_kode[]        = $kode.' ke-'.$ke;
      }

      $stok_baru   = $stok_baru + $masuk - $keluar;
      $reuse_aktif = $reuse_aktif + $aktif_masuk - $aktif_keluar;

      // Uraian: tipe transaksi diikuti kode reuse, nomor dokumen, department,
      // supplier (khusus GRN), dan user yang mencatat.
      $uraian = $nama_tipe[$tipe];
      if ($tipe == 'MUTASI' || $tipe == 'PENYESUAIAN')
        $uraian = $ev['tipe_nama'];
      if (count($info_kode) > 0)
        $uraian .= ' | '.implode(', ', $info_kode);
      if (trim($ev['no_dok']) != '')
        $uraian .= ' | Dok: '.$ev['no_dok'];
      if (trim($ev['department']) != '')
        $uraian .= ' | '.$ev['department'];
      if (trim($ev['supplier']) != '')
        $uraian .= ' | Supplier: '.$ev['supplier'];
      if (trim($ev['user_name']) != '')
        $uraian .= ' | User: '.$ev['user_name'];

      $baris[] = array(
        'event_time'     => $waktu,
        'event_type'     => $tipe,
        'kode_reuse'     => implode(', ', $kode_row),
        'uraian'         => $uraian,
        'stok_awal'      => $stok_awal_baris,
        'stok_masuk'     => $masuk,
        'stok_keluar'    => $keluar,
        'stok_akhir'     => $stok_baru,
        'aktif_awal'     => $aktif_awal_baris,
        'aktif_masuk'    => $aktif_masuk,
        'aktif_keluar'   => $aktif_keluar,
        'aktif_akhir'    => $reuse_aktif,
        'non_aktif'      => $non_aktif,
        'limit_habis'    => $limit_habis,
        'sisa_kapasitas' => $sisa_kapasitas,
        'status_kode'    => implode(', ', array_unique($status_akhir)),
        'validasi'       => (count($temuan) > 0) ? implode('; ', array_unique($temuan)) : 'OK',
      );
    }

    return $baris;
  }/*}}}*/

  /**
   * Kelompokkan hasil query event per unit + kode barang. Saldo kartu stok
   * dihitung per pasangan itu, jadi tiap kelompok diputar ulang sendiri-sendiri.
   */
  private function kelompok_reuse_event($rs)/*{{{*/
  {
    $kelompok = array();

    while (!$rs->EOF)
    {
      $kunci = $rs->fields['unit_ref'].'|'.$rs->fields['brg_ref'];
      if (!isset($kelompok[$kunci]))
        $kelompok[$kunci] = array();

      $kelompok[$kunci][] = $rs->fields;
      $rs->moveNext();
    }

    return $kelompok;
  }/*}}}*/

  /** Ubah tanggal tampilan dd-mm-yyyy menjadi format database yyyy-mm-dd */
  private function tgl_ke_db($tgl)/*{{{*/
  {
    $bagian = explode('-', $tgl);
    if (count($bagian) <> 3)
      return $tgl;

    return $bagian[2].'-'.$bagian[1].'-'.$bagian[0];
  }/*}}}*/

  /** Kode barang yang tersimpan di dalam kode reuse: RS<kode barang>-<tahun>-<urut> */
  private function kode_brg_dari_reuse($kode_reuse)/*{{{*/
  {
    if (strpos($kode_reuse, 'RS') !== 0)
      return '';

    $sisa = substr($kode_reuse, 2);
    $pos  = strpos($sisa, '-');

    return ($pos === false) ? $sisa : substr($sisa, 0, $pos);
  }/*}}}*/

  /** Laporan Kartu Stok Item Reuse — Gudang > Laporan > Laporan Stok */
  public function sub_kartu_stok_item_reuse($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('medical_depot_kartu_stok_item_reuse.html');

    $tgl1     = $this->get_var('tgl1', date('01-m-Y'), 'txt');
    $tgl2     = $this->get_var('tgl2', date('d-m-Y'), 'txt');
    $kode_gk  = $this->get_var('kode_gk', '1', 'int');
    $kel_brg  = $this->get_var('kel_brg', '', 'txt');
    $kd_brg   = $this->get_var('brg', '', 'txt');
    $kode_cari = $this->get_var('kode_reuse', '', 'txt');
    $tampil   = $this->get_var('tampil', '', 'txt');
    $xls      = $this->get_var('xls', '', 'txt');

    set_time_limit(0);
    $base->dbquery("set statement_timeout=0");

    if ($xls == 'yes')
    {
      $tpl->defineDynamicBlock(array('row', 'xlshide'));
      $tpl->Assign('xlshide', '');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=kartu_stok_item_reuse.xls');

      $filename = $base->kcfg['basedir']."/images/style.css";
      $fd  = fopen($filename, "r");
      $css = fread($fd, filesize($filename));
      fclose($fd);
      $filename = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd  = fopen($filename, "r");
      $css .= fread($fd, filesize($filename));
      fclose($fd);
      $filename = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd  = fopen($filename, "r");
      $css .= fread($fd, filesize($filename));
      fclose($fd);

      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE', '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
      $this->no_format_money = true;
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }

    // Hak akses gudang mengikuti pola laporan stok lain.
    $sqladd_gudang = "";
    if ($this->S['userdata']->is_admin == 'f')
    {
      $akses_gudang = $base->dbGetone("SELECT gudang FROM web_users WHERE pid = ".$this->S['userdata']->pid);
      if ($akses_gudang)
      {
        $serialize_access = unserialize($akses_gudang);
        if (is_array($serialize_access) && count($serialize_access) > 0)
          $sqladd_gudang = " AND b.kode_otoritas_d IN (".implode(',', array_map('intval', $serialize_access)).")";
      }
    }

    $rs_ruang = $base->dbquery("SELECT b.otoritas_d AS nama_ruang, b.kode_otoritas_d AS kode_ruang
                                FROM mst_otoritas_d b
                                WHERE b.kode_otoritas IN (1,2,5,6) $sqladd_gudang
                                ORDER BY nama_ruang");
    $rs_kel   = $base->dbquery("SELECT kel_brg, kel_brg FROM mst_barang WHERE is_reuse IS TRUE GROUP BY kel_brg ORDER BY kel_brg");

    $nama_unit = '';
    while (!$rs_ruang->EOF)
    {
      if ($rs_ruang->fields['kode_ruang'] == $kode_gk)
      {
        $nama_unit = $rs_ruang->fields['nama_ruang'];
        break;
      }
      $rs_ruang->moveNext();
    }
    $rs_ruang->movefirst();

    $nama_brg = $satuan = '';
    $limit_reuse = 0;
    if ($kd_brg != '')
    {
      $rs_brg = $base->dbQuery("SELECT nama_brg, kode_satuan, COALESCE(limit_reuse, 0) AS limit_reuse
                                FROM mst_barang WHERE kode_brg = '".$kd_brg."'");
      $nama_brg    = $rs_brg->fields['nama_brg'];
      $satuan      = $rs_brg->fields['kode_satuan'];
      $limit_reuse = intval($rs_brg->fields['limit_reuse']);
    }

    $tpl->assign(array(
      'TITLE'          => $base->getLang('Kartu Stok Item Reuse'),
      'tanggal'        => $base->getLang('Tanggal'),
      'ruangan'        => $base->getLang('Ruangan'),
      'golongan'       => $base->getLang('Kategori Item'),
      'barang'         => $base->getLang('Kode Item'),
      'LBL_UNIT'       => $base->getLang('Unit'),
      'LBL_KODE_BRG'   => $base->getLang('Kode Barang'),
      'LBL_NAMA_BRG'   => $base->getLang('Nama Barang'),
      'LBL_LIMIT'      => $base->getLang('Limit Reuse'),
      'LBL_PERIODE'    => $base->getLang('Periode Dari'),
      'LBL_SD'         => $base->getLang('S.D.'),
      'LBL_SATUAN'     => $base->getLang('Satuan'),
      'LBL_POSISI'     => $base->getLang('Posisi Akhir Periode'),
      'LBL_P_BARU'     => $base->getLang('Stok Baru (Belum Dibuka)'),
      'LBL_P_AKTIF'    => $base->getLang('Reuse AKTIF (Siap Pakai)'),
      'LBL_P_NONAKTIF' => $base->getLang('Non-Aktif (di Unit/CSSD)'),
      'LBL_P_HABIS'    => $base->getLang('Limit Habis - Tunggu Musnah'),
      'LBL_P_SISA'     => $base->getLang('Sisa Kapasitas Pakai (Kali)'),
      'NO'             => $base->getLang('No'),
      'TYPETRANS'      => $base->getLang('Tipe Transaksi / Uraian'),
      'TGLTRANS'       => $base->getLang('Tanggal & Jam'),
      'SB_AWAL'        => $base->getLang('Stok Baru Awal'),
      'SB_MASUK'       => $base->getLang('Stok Baru Masuk'),
      'SB_KELUAR'      => $base->getLang('Stok Baru Keluar'),
      'SB_AKHIR'       => $base->getLang('Stok Baru Akhir'),
      'RA_AWAL'        => $base->getLang('Reuse Aktif Awal'),
      'RA_MASUK'       => $base->getLang('Reuse Aktif Masuk'),
      'RA_KELUAR'      => $base->getLang('Reuse Aktif Keluar'),
      'RA_AKHIR'       => $base->getLang('Reuse Aktif Akhir'),
      'NON_AKTIF'      => $base->getLang('Non-Aktif Akhir'),
      'LIMIT_HABIS'    => $base->getLang('Limit Habis Akhir'),
      'SISA_KAP'       => $base->getLang('Sisa Kapasitas (Kali)'),
      'STATUS_KODE'    => $base->getLang('Status Kode'),
      'VALIDASI'       => $base->getLang('Validasi'),
      'combo_ruangan'  => $rs_ruang->getMenu2('kode_gk', $kode_gk, false, false, 0, "class='textbox' id='kode_gk'"),
      'combo_golongan' => $rs_kel->getMenu2('kel_brg', $kel_brg, true, false, 0, "class='textbox' id='kel_brg'"),
      'SID'            => MYSID,
      'tgl1'           => $tgl1,
      'tgl2'           => $tgl2,
      'brg'            => $kd_brg,
      'KODE_REUSE'     => $kode_cari,
      'VUNIT'          => $nama_unit,
      'VKODE_BRG'      => $kd_brg,
      'VNAMA_BRG'      => $nama_brg,
      'VLIMIT'         => $limit_reuse,
      'VSATUAN'        => $satuan,
    ));

    if ($tampil == 'yes' && $kd_brg != '')
    {
      $d1 = $this->tgl_ke_db($tgl1);
      $d2 = $this->tgl_ke_db($tgl2);

      $rs_ev    = $this->get_reuse_event($base, $kode_gk, $kd_brg, $kel_brg, $d2);
      $kelompok = $this->kelompok_reuse_event($rs_ev);
      $baris    = array();
      foreach ($kelompok as $rows)
        $baris = array_merge($baris, $this->replay_reuse_event($rows, $limit_reuse, $kd_brg));

      $no = 0;
      $akhir = array('stok_akhir' => 0, 'aktif_akhir' => 0, 'non_aktif' => 0, 'limit_habis' => 0, 'sisa_kapasitas' => 0);

      foreach ($baris as $b)
      {
        // Event sebelum periode tetap diputar supaya saldo awal benar,
        // tapi tidak ikut ditampilkan.
        if (date('Y-m-d', strtotime($b['event_time'])) < $d1)
          continue;

        if ($kode_cari != '' && strpos($b['kode_reuse'], $kode_cari) === false)
          continue;

        $akhir = $b;

        $tpl->assignDynamic('row', array(
          'VNO'          => ++$no,
          'VURAIAN'      => $b['uraian'],
          'VTGL'         => date('d-m-Y H:i', strtotime($b['event_time'])),
          'VSB_AWAL'     => $b['stok_awal'] * 1,
          'VSB_MASUK'    => $b['stok_masuk'] * 1,
          'VSB_KELUAR'   => $b['stok_keluar'] * 1,
          'VSB_AKHIR'    => $b['stok_akhir'] * 1,
          'VRA_AWAL'     => $b['aktif_awal'] * 1,
          'VRA_MASUK'    => $b['aktif_masuk'] * 1,
          'VRA_KELUAR'   => $b['aktif_keluar'] * 1,
          'VRA_AKHIR'    => $b['aktif_akhir'] * 1,
          'VNON_AKTIF'   => $b['non_aktif'] * 1,
          'VLIMIT_HABIS' => $b['limit_habis'] * 1,
          'VSISA_KAP'    => $b['sisa_kapasitas'] * 1,
          'VSTATUS'      => $b['status_kode'],
          'VVALIDASI'    => $b['validasi'],
          'VSTYLE_VALID' => ($b['validasi'] == 'OK') ? '' : 'color: #a90329; font-weight: bold;',
        ));
        $tpl->parseConcatDynamic('row');
      }

      if ($no == 0)
        $tpl->assign('row', '<tr><td colspan="16" align="center">'.$base->getLang('Tidak ada data').'</td></tr>');

      $tpl->assign(array(
        'VP_BARU'     => $akhir['stok_akhir'] * 1,
        'VP_AKTIF'    => $akhir['aktif_akhir'] * 1,
        'VP_NONAKTIF' => $akhir['non_aktif'] * 1,
        'VP_HABIS'    => $akhir['limit_habis'] * 1,
        'VP_SISA'     => $akhir['sisa_kapasitas'] * 1,
      ));
    }
    else
    {
      $tpl->assign(array(
        'row'         => '<tr><td colspan="16">&nbsp;</td></tr>',
        'VP_BARU'     => 0,
        'VP_AKTIF'    => 0,
        'VP_NONAKTIF' => 0,
        'VP_HABIS'    => 0,
        'VP_SISA'     => 0,
      ));
    }

    if ($xls == 'yes')
    {
      $newtpl->assign('ONE', $tpl, 'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE', '</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/

  /** Laporan Kartu Item Reuse — satu baris mewakili satu kode reuse */
  public function sub_kartu_item_reuse($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('medical_depot_kartu_item_reuse.html');

    $tgl1    = $this->get_var('tgl1', date('01-m-Y'), 'txt');
    $tgl2    = $this->get_var('tgl2', date('d-m-Y'), 'txt');
    $kode_gk = $this->get_var('kode_gk', '', 'int');
    $kel_brg = $this->get_var('kel_brg', '', 'txt');
    $kd_brg  = $this->get_var('brg', '', 'txt');
    $dorman  = $this->get_var('dorman', 30, 'int');
    $tampil  = $this->get_var('tampil', '', 'txt');
    $xls     = $this->get_var('xls', '', 'txt');

    if ($dorman < 1)
      $dorman = 30;

    set_time_limit(0);
    $base->dbquery("set statement_timeout=0");

    if ($xls == 'yes')
    {
      $tpl->defineDynamicBlock(array('row', 'xlshide'));
      $tpl->Assign('xlshide', '');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=kartu_item_reuse.xls');

      $filename = $base->kcfg['basedir']."/images/style.css";
      $fd  = fopen($filename, "r");
      $css = fread($fd, filesize($filename));
      fclose($fd);
      $filename = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd  = fopen($filename, "r");
      $css .= fread($fd, filesize($filename));
      fclose($fd);
      $filename = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd  = fopen($filename, "r");
      $css .= fread($fd, filesize($filename));
      fclose($fd);

      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE', '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
      $this->no_format_money = true;
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }

    $sqladd_gudang = "";
    if ($this->S['userdata']->is_admin == 'f')
    {
      $akses_gudang = $base->dbGetone("SELECT gudang FROM web_users WHERE pid = ".$this->S['userdata']->pid);
      if ($akses_gudang)
      {
        $serialize_access = unserialize($akses_gudang);
        if (is_array($serialize_access) && count($serialize_access) > 0)
          $sqladd_gudang = " AND b.kode_otoritas_d IN (".implode(',', array_map('intval', $serialize_access)).")";
      }
    }

    $rs_ruang = $base->dbquery("SELECT b.otoritas_d AS nama_ruang, b.kode_otoritas_d AS kode_ruang
                                FROM mst_otoritas_d b
                                WHERE b.kode_otoritas IN (1,2,5,6) $sqladd_gudang
                                ORDER BY nama_ruang");
    $rs_kel   = $base->dbquery("SELECT kel_brg, kel_brg FROM mst_barang WHERE is_reuse IS TRUE GROUP BY kel_brg ORDER BY kel_brg");

    $tpl->assign(array(
      'TITLE'          => $base->getLang('Laporan Kartu Item Reuse'),
      'tanggal'        => $base->getLang('Periode'),
      'ruangan'        => $base->getLang('Unit / Gudang'),
      'golongan'       => $base->getLang('Kategori Item'),
      'barang'         => $base->getLang('Kode Item'),
      'LBL_DORMAN'     => $base->getLang('Ambang Hari Dorman'),
      'HINT_DORMAN'    => $base->getLang('Hari tanpa transaksi; item masih punya sisa limit'),
      'NO'             => $base->getLang('No'),
      'RS'             => $base->getLang('RS'),
      'KODE_REUSE'     => $base->getLang('Kode Reuse'),
      'KODE_BRG'       => $base->getLang('Kode Barang'),
      'NAMA_BRG'       => $base->getLang('Nama Barang'),
      'LIMIT'          => $base->getLang('Limit'),
      'TGL_BUKA'       => $base->getLang('Tgl Pembukaan'),
      'JML_PASIEN'     => $base->getLang('Jumlah Transaksi Pasien'),
      'SISA_LIMIT'     => $base->getLang('Sisa Limit'),
      'PCT_LIMIT'      => $base->getLang('% Limit Terpakai'),
      'JML_AKTIVASI'   => $base->getLang('Jumlah Aktivasi CSSD'),
      'TGL_AKHIR'      => $base->getLang('Tgl Transaksi Terakhir'),
      'STATUS_KODE'    => $base->getLang('Status Kode Saat Ini'),
      'JML_TEMUAN'     => $base->getLang('Jumlah Temuan'),
      'HARI_AKHIR'     => $base->getLang('Hari Sejak Kejadian Terakhir'),
      'CATATAN'        => $base->getLang('Catatan Otomatis'),
      'UNIT'           => $base->getLang('Unit'),
      'combo_ruangan'  => $rs_ruang->getMenu2('kode_gk', $kode_gk, true, false, 0, "class='textbox' id='kode_gk'"),
      'combo_golongan' => $rs_kel->getMenu2('kel_brg', $kel_brg, true, false, 0, "class='textbox' id='kel_brg'"),
      'SID'            => MYSID,
      'tgl1'           => $tgl1,
      'tgl2'           => $tgl2,
      'brg'            => $kd_brg,
      'dorman'         => $dorman,
    ));

    if ($tampil == 'yes')
    {
      $d1 = $this->tgl_ke_db($tgl1);
      $d2 = $this->tgl_ke_db($tgl2);

      // Limit dan nama barang untuk seluruh item reuse yang terlibat.
      $f_brg = ($kd_brg != '') ? " AND kode_brg = '".$kd_brg."' " : "";
      $f_kel = ($kel_brg != '') ? " AND kel_brg = '".$kel_brg."' " : "";
      $rs_mst = $base->dbQuery("SELECT kode_brg, nama_brg, COALESCE(limit_reuse, 0) AS limit_reuse
                                FROM mst_barang WHERE is_reuse IS TRUE $f_brg $f_kel");

      $master = array();
      while (!$rs_mst->EOF)
      {
        $master[$rs_mst->fields['kode_brg']] = array(
          'nama'  => $rs_mst->fields['nama_brg'],
          'limit' => intval($rs_mst->fields['limit_reuse']),
        );
        $rs_mst->moveNext();
      }

      // Unit tempat tiap kode reuse dibuka, dipakai sebagai kolom Unit sekaligus
      // penentu kelompok pemutaran event.
      $f_unit = ($kode_gk != '') ? " AND tb.kode_gk = ".intval($kode_gk)." " : "";
      $rs_unit = $base->dbQuery("SELECT rb.kode_reuse, rb.kode_brg, tb.kode_gk AS unit_buka,
                                        COALESCE(ot.otoritas_d, '') AS nama_unit
                                 FROM reuse_brg rb
                                 JOIN transaksi_d tdb ON tdb.kode_trans_d = rb.kode_trans_d
                                 JOIN transaksi tb ON tb.kode_trans = tdb.kode_trans
                                 JOIN mst_barang mb ON mb.kode_brg = rb.kode_brg
                                 LEFT JOIN mst_otoritas_d ot ON ot.kode_otoritas_d = tb.kode_gk
                                 WHERE COALESCE(rb.kode_reuse, '') NOT IN ('', '-')
                                   ".($kd_brg != '' ? " AND rb.kode_brg = '".$kd_brg."' " : "")."
                                   ".($kel_brg != '' ? " AND mb.kel_brg = '".$kel_brg."' " : "")."
                                   $f_unit");

      $unit_kode = array();
      while (!$rs_unit->EOF)
      {
        $unit_kode[$rs_unit->fields['kode_reuse']] = array(
          'unit'     => $rs_unit->fields['unit_buka'],
          'nama'     => $rs_unit->fields['nama_unit'],
          'kode_brg' => $rs_unit->fields['kode_brg'],
        );
        $rs_unit->moveNext();
      }

      // Event seluruh unit dan item diambil sekali, lalu diputar ulang per
      // kelompok unit + kode barang di memori, bukan satu query per kelompok.
      $rs_ev    = $this->get_reuse_event($base, $kode_gk, $kd_brg, $kel_brg, $d2);
      $kelompok = $this->kelompok_reuse_event($rs_ev);

      $item = array();
      foreach ($kelompok as $kunci => $rows)
      {
        list($unit_grup, $brg_grup) = explode('|', $kunci);
        $limit_item = isset($master[$brg_grup]) ? $master[$brg_grup]['limit'] : 0;

        $baris = $this->replay_reuse_event($rows, $limit_item, $brg_grup);

        foreach ($baris as $b)
        {
          $kode_baris = array_map('trim', explode(',', $b['kode_reuse']));
          foreach ($kode_baris as $kode)
          {
            // Kode hanya dihitung pada kelompok unit tempat item itu dibuka.
            if ($kode == '' || !isset($unit_kode[$kode]) || $unit_kode[$kode]['unit'] != $unit_grup)
              continue;

            if (!isset($item[$kode]))
            {
              $item[$kode] = array(
                'unit'       => $unit_kode[$kode]['nama'],
                'kode_brg'   => $brg_grup,
                'limit'      => $limit_item,
                'tgl_buka'   => '',
                'jml_pasien' => 0,
                'jml_aktiv'  => 0,
                'tgl_pasien' => '',
                'tgl_event'  => '',
                'status'     => '',
                'temuan'     => 0,
                'in_periode' => false,
              );
            }

            $tgl_event = date('Y-m-d', strtotime($b['event_time']));
            if ($tgl_event >= $d1 && $tgl_event <= $d2)
              $item[$kode]['in_periode'] = true;

            if ($b['event_type'] == 'PEMBUKAAN')
            {
              $item[$kode]['tgl_buka']   = $b['event_time'];
              $item[$kode]['jml_pasien']++;
              $item[$kode]['tgl_pasien'] = $b['event_time'];
            }
            elseif ($b['event_type'] == 'REUSE')
            {
              $item[$kode]['jml_pasien']++;
              $item[$kode]['tgl_pasien'] = $b['event_time'];
            }
            elseif ($b['event_type'] == 'AKTIVASI')
            {
              $item[$kode]['jml_aktiv']++;
            }

            if ($b['status_kode'] != '')
              $item[$kode]['status'] = $b['status_kode'];

            $item[$kode]['tgl_event'] = $b['event_time'];

            if ($b['validasi'] != 'OK')
              $item[$kode]['temuan']++;
          }
        }
      }

      ksort($item);

      $no = 0;
      foreach ($item as $kode => $dt)
      {
        // Item baru muncul sejak dibuka, dan hanya bila punya transaksi di periode.
        if ($dt['tgl_buka'] == '' || !$dt['in_periode'])
          continue;

        $limit_item = $dt['limit'];
        $sisa_limit = $limit_item - $dt['jml_pasien'];
        if ($sisa_limit < 0)
          $sisa_limit = 0;

        $pct = ($limit_item > 0) ? round(($dt['jml_pasien'] / $limit_item) * 100) : 0;
        if ($pct > 100)
          $pct = 100;

        $hari = ($dt['tgl_event'] != '')
              ? floor((strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', strtotime($dt['tgl_event'])))) / 86400)
              : 0;

        if ($dt['status'] == 'DIMUSNAHKAN')
          $catatan = $base->getLang('Selesai');
        elseif ($dt['status'] == 'LIMIT HABIS')
          $catatan = $base->getLang('Segera musnahkan');
        elseif ($dt['temuan'] > 0)
          $catatan = $base->getLang('Ada temuan - cek kartu stok');
        elseif ($sisa_limit > 0 && $hari > $dorman)
          $catatan = $base->getLang('Dorman - cek fisik item');
        else
          $catatan = '';

        if ($dt['status'] == 'AKTIF')
          $style_status = 'background-color: #d5efd5;';
        elseif ($dt['status'] == 'NON-AKTIF' || $dt['status'] == 'LIMIT HABIS')
          $style_status = 'background-color: #fdf3d1;';
        else
          $style_status = '';

        if ($catatan == $base->getLang('Ada temuan - cek kartu stok'))
          $style_catatan = 'background-color: #f7d9d9; color: #a90329; font-weight: bold;';
        elseif ($catatan == $base->getLang('Dorman - cek fisik item') || $catatan == $base->getLang('Segera musnahkan'))
          $style_catatan = 'background-color: #fdf3d1;';
        else
          $style_catatan = '';

        $link = '?mod=pharmacy_depot&cmd=kartu_stok_item_reuse&tampil=yes'
              . '&kode_gk='.$unit_kode[$kode]['unit']
              . '&brg='.$dt['kode_brg']
              . '&kode_reuse='.urlencode($kode)
              . '&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID;

        $tpl->assignDynamic('row', array(
          'VNO'            => ++$no,
          'VRS'            => ($dt['temuan'] > 0) ? $base->getLang('TEMUAN') : 'OK',
          'VKODE_REUSE'    => $kode,
          'VLINK'          => $link,
          'VKODE_BRG'      => $this->kode_brg_dari_reuse($kode),
          'VNAMA_BRG'      => isset($master[$dt['kode_brg']]) ? $master[$dt['kode_brg']]['nama'] : '',
          'VLIMIT'         => $limit_item,
          'VTGL_BUKA'      => date('d-m-Y H:i', strtotime($dt['tgl_buka'])),
          'VJML_PASIEN'    => $dt['jml_pasien'],
          'VSISA_LIMIT'    => $sisa_limit,
          'VPCT'           => $pct,
          'VJML_AKTIVASI'  => $dt['jml_aktiv'],
          'VTGL_AKHIR'     => ($dt['tgl_pasien'] != '') ? date('d-m-Y H:i', strtotime($dt['tgl_pasien'])) : '-',
          'VSTATUS'        => $dt['status'],
          'VSTYLE_STATUS'  => $style_status,
          'VJML_TEMUAN'    => $dt['temuan'],
          'VHARI'          => $hari,
          'VCATATAN'       => $catatan,
          'VSTYLE_CATATAN' => $style_catatan,
          'VUNIT'          => $dt['unit'],
        ));
        $tpl->parseConcatDynamic('row');
      }

      if ($no == 0)
        $tpl->assign('row', '<tr><td colspan="17" align="center">'.$base->getLang('Tidak ada data').'</td></tr>');
    }
    else
    {
      $tpl->assign('row', '<tr><td colspan="17">&nbsp;</td></tr>');
    }

    if ($xls == 'yes')
    {
      $newtpl->assign('ONE', $tpl, 'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE', '</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/
  // FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] END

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
        
        //echo $kel_brg;echo $kode_gk;echo $kode_ruang;echo $kode_brg;

		$tpl->assign(array(
			'KEL_BRG'          =>$kel_brg,
			'KODE_RUANG'       =>$kode_ruang,
			'TUTUP'            =>$base->GetLang('tutup'),
			'DETAIL_STOK_OBAT' =>$base->GetLang('Detail stok obat'),
			'Kode_Item'        =>$base->GetLang('kode item'),
			'Nama_Ruangan'     =>$base->GetLang('nama ruangan'),
			'Jumlah'           =>$base->GetLang('jumlah'),
			'Total'            =>$base->GetLang('Total'),
		));
	
		$addsql = "";
		if (@intval($kode_gk) > 0)
		{
			$addsql = " AND c.kode_otoritas_d='$kode_gk'";
		}
        if ($kode_brg != '')
        {
            $addsql .= " AND a.kode_brg='$kode_brg'";
        }
        
        $sql = "select * from stok_gudang_kecil a,mst_otoritas_d b where a.kode_gk=b.kode_otoritas_d AND b.kode_otoritas='2' AND a.kode_brg='$kode_brg' AND b.is_apotek='0' order by exp_date";
        
        $sql = "SELECT 
                    b.kode_satuan,
                    a.kode_brg, 
                    b.nama_brg,
                    b.kode_satuan,
                    a.otoritas_d,
                    SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN a.volume_sisa ELSE 0 END) AS vol_expired,
                    SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 0 ELSE a.volume_sisa END) AS vol_ok
                FROM
                (  
                
                SELECT 
                a.kode_brg, c.otoritas_d,
                (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
                SUM(a.vol*b.isikecil) AS volume_sisa
                FROM gl_transdetail a , barang_satuan b, mst_otoritas_d c
                WHERE 
                    a.kode_brg IS NOT NULL 
                    AND a.kode_gk IS NOT NULL 
                    AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL 
                    AND a.kode_satuan IS NOT NULL
                    AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                    AND a.kode_gk=c.kode_otoritas_d
										 AND a.gttid IS NOT NULL
                    $addsql
                GROUP BY 
                    a.kode_brg,
                    (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), 
                    a.reff_date,
                    c.otoritas_d
                HAVING SUM(a.vol*b.isikecil) <>0
                ) a, mst_barang b
                WHERE a.kode_brg=b.kode_brg 
                GROUP BY 
                    a.kode_brg, 
                    b.nama_brg, 
                    b.kode_satuan,
                    a.otoritas_d";
       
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
        }else
        {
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
														'VEXP'=> $rs->fields['vol_expired'],
//														'VEXP'=>$rs->fields['exp_date'],
														'VSTRID'=>$rs->fields['strid'],
														'VJUMLAH'=>$rs->fields['vol_ok'],
														'VRUANGAN'=>$rs->fields['otoritas_d'],
														'VKODE_STOKGK'=>$rs->fields['kode_stokgk'],
														'SID'=> MYSID,
														'ADJ'=>"$adj",
																	));
                $sumjumlah += $rs->fields['vol_ok']; 
                $sumjumlahexp += $rs->fields['vol_expired'];
                
				$tpl->parseConcatDynamic('row');
        $rs->moveNext();
		}
        
        $tpl->assign('SUMVJUMLAH',$sumjumlah);
        $tpl->assign('SUMVEXP',$sumjumlahexp);

		$this->tpl=$tpl;
	}/*}}}*/
    
    function sub_detail_stok_rev($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('pharmacy_depot_detail_stok_rev.html');
		$tpl->defineDynamicBlock('row');
        #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $kode_brg = $this->get_var('kode_brg');
		$kode_gk = $this->get_var('kode_gk');
        $tgl_trans = $this->get_var('tgl_trans',date('d-m-Y'));
        
        $tpl->assign(array(
              'DETAIL_STOK_OBAT' => $base->getLang('Detail Stok'),
              'Nama Ruangan'     => $base->getLang('NAMA RUANGAN'),
              'Stok'             => $base->getLang('STOK'),
              'Expired'          => $base->getLang('EXPIRED'),
              'Sisa Stok'        => $base->getLang('SISA STOK'),
              'Tutup'            => $base->getLang('Tutup'),
              'Total'            => $base->getLang('Total')
        ));
        
		if(@intval($kode_gk) > 0)
			$sql_gk = " AND aa.kode_gk = ".$kode_gk." ";
		
        $sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan, ee.otoritas_d AS nama_ruang,
                    (CASE WHEN aa.kode_gk=1 THEN COALESCE(cc.min_stok,0) ELSE COALESCE(dd.stok_min,0) END) AS min_stok,
                    SUM(aa.vol*bb.isikecil) AS stok,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
                FROM inventory_daily aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
                INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
                LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
                WHERE date(aa.trans_date) <='$tgl_trans'
                    AND aa.kode_brg='{$kode_brg}'
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
					".$sql_gk."
                    --AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur
                GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan, aa.kode_gk, ee.otoritas_d, cc.min_stok, dd.stok_min";
        
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link;  
          
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
            $tpl->assign('row',"<tr><td colspan='5'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $nama_brg = $rs->fields['nama_brg'];
        $tot_stok = 0;
        $tot_exp  = 0;
        $tot_sisa = 0;
        while(!$rs->EOF)
        {
            $no++;
            $tpl->assignDynamic('row',array(
                  'VNO'      => $no,
                  'VRUANGAN' => $rs->fields['nama_ruang'],
                  'VSTOK'    => $this->format_money($base,$rs->fields['stok'],false,2,false)*1,//number_format($rs->fields['stok'],2,'.',',')*1,
                  'VEXPIRED' => $this->format_money($base,$rs->fields['volume_expired'],false,2,false)*1,//number_format($rs->fields['volume_expired'],2,'.',',')*1,
                  'VSISA'    => $this->format_money($base,$rs->fields['volume_sisa'],false,2,false)*1,//number_format($rs->fields['volume_sisa'],2,'.',',')*1, 
            ));
            
            $tot_stok = $tot_stok + $rs->fields['stok'];
            $tot_exp  = $tot_exp  + $rs->fields['volume_expired'];
            $tot_sisa = $tot_sisa + $rs->fields['volume_sisa'];
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $tpl->assign(array(
              'VSUM_STOK'  => $this->format_money($base,$tot_stok,false,2,false)*1,//number_format($tot_stok,2,'.',',')*1,
              'VSUM_EXP'   => $this->format_money($base,$tot_exp,false,2,false)*1,//number_format($tot_exp,2,'.',',')*1,
              'VSUM_SISA'  => $this->format_money($base,$tot_sisa,false,2,false)*1,//number_format($tot_sisa,2,'.',',')*1,
              'VNMBRG'     => $nama_brg 
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/
    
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

    $sql = "SELECT nama_ruang,kode_ruang FROM v_ruang order by nama_ruang";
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
    $sql = "SELECT satuan,kode_satuan FROM mst_satuan order by satuan";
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
						b.*,c.otoritas_d,d.nama_brg,d.kode_brg,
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
				'VKODE'   => $rs->fields['kode_brg'],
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
  
  function sub_reorder_stock($base) /*{{{*/
  {
      if($this->get_var('print')=='yes')
          $tpl = $base->_get_tpl('print_reorder_stok.html');
      elseif($this->get_var('xls')=='yes')
      {
          $tpl = $base->_get_tpl('reorder_stock.html');
  
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=reorder_stock.xls');
    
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
          $tpl = $base->_get_tpl('reorder_stock.html');
      
      $tpl->defineDynamicBlock('row');
      //$base->db->debug =true;
      $tpl->assign(array(
            'TITLE'         => $base->getLang('Reorder Level Obat'),
            'KODE ITEM'     => $base->getLang('KODE ITEM'),
            'NAMA ITEM'     => $base->getLang('NAMA ITEM'),
            'HIDE'          => ($this->get_var('xls')=='')?"":"style='display: none;'",
            'SATUAN'        => $base->getLang('SATUAN'),
            'PEMAKAIAN'     => $base->getLang('PEMAKAIAN'),
            'SISA STOCK'    => $base->getLAng('SISA STOCK'),
            'REORDER LEVEL' => $base->getLang('REORDER LEVEL'),
            'VTGL'          => date('d F Y')
      ));
      
      $sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.min_stok,
                    SUM(aa.vol*bb.isikecil) AS stok,
                	(CASE WHEN gg.stok_pakai IS NULL THEN 0 ELSE gg.stok_pakai END) AS stok_pakai
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                INNER JOIN mst_golongan ff ON(ff.kode_golongan=cc.kode_golbrg AND (ff.is_log='f' OR ff.is_log IS NULL))
                LEFT JOIN (SELECT aa.kode_brg,
                                SUM(CASE WHEN DATE_TRUNC('month', aa.trans_date) = date_trunc('month',now() - interval '1 month')
                                    THEN (aa.vol*bb.isikecil) ELSE 0 END) AS stok_pakai
                            FROM gl_transdetail aa
                            INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                            INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                            INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                            WHERE aa.gttid=10
                                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                                AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                AND aa.gttid IS NOT NULL
                            GROUP BY aa.kode_brg) gg ON(gg.kode_brg=aa.kode_brg)
                WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.kode_brg, cc.nama_brg,  cc.kode_satuan, cc.min_stok, gg.stok_pakai
                ORDER BY cc.nama_brg";
      
      $p = new TeraNavbar($base);
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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
    
        if ($rs->recordCount()<1)
        {
          $tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
        }
    		
        $periode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='periode_order'");
      
        while (!$rs->EOF)
        {
            $reorder  = floor((abs($rs->fields['stok_pakai'])/$periode) - abs($rs->fields['stok']) - $rs->fields['min_stok']);
            $max_stok = $rs->fields['min_stok'] + $reorder;
            
            $avg      = $base->dbGetOne("SELECT get_avg_value_new('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
            $amount2  = floor($reorder*$avg);
            
            $nama_supp = $base->dbGetOne("SELECT b.nama_supp, MAX(a.trans_date) AS tgl FROM gl_transdetail a 
                                          INNER JOIN mst_supplier b ON(a.coid=b.coid)
                                          WHERE a.kode_brg='".$rs->fields['kode_brg']."' AND a.kode_satuan NOTNULL AND  
                                               a.kode_gk NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL
                                          GROUP BY b.nama_supp
                                          ORDER BY tgl DESC");

            $tpl->assignDynamic('row', array(
				  'VKODE'       => $rs->fields['kode_brg'], 
				  'VNAMA_BRG'   => $rs->fields['nama_brg'],
				  'VSATUAN'     => $rs->fields['kode_satuan'],
				  'VMIN_STOCK'  => $rs->fields['min_stok'],
				  'VPEMAKAIAN'  => abs($rs->fields['stok_pakai']),
				  'VSISA'       => abs($rs->fields['stok']),
                  'VREORDER'    => $reorder,
                  'VMAX_STOCK'  => floor($max_stok),
                  'VSUPP'       => $nama_supp,
                  'VNOMINAL'    => number_format($amount2,0,',','.'),
                  'VWACC'       => number_format($avg,0,',','.')
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
        }    
        
      if ($this->get_var('xls') == 'yes')
      {
          $newtpl->assign('ONE',$tpl,'template');
          $newtpl->parseConcat();
          $newtpl->assign('ONE','</body></html>');
          $newtpl->parseConcat();
          $newtpl->echoParsedPage();
          exit;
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

  function fill_detail_terima($base,&$tpl)/*{{{*/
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
		'VKS'      => $rs->fields['kode_brg'],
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
				$sql = "(select a.*,b.nama_brg,b.kode_brg,c.nomorpr from
				approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
				and a.kode_brg=b.kode_brg ";
				if ($aptype==2){$sql.=" and a.apid='{$apid}' and is_capex='f' order by a.apidd )" ;}
				elseif ($aptype==3)
					{
						$apidp=$base->dbgetone("select approval_type from approval_proses where apid='{$apid}'");
					 	if ($apidp=='1'){$sql= "(select a.*,b.nama_brg,b.kode_brg,c.nomorpr from approval_proses_d a,mst_barang b,
					 					approval_proses c where a.apid=c.apid and a.kode_brg=b.kode_brg and a.apid='{$apid}' and is_capex='t' 
										and a.is_proccesed='t' order by is_capex asc,a.apidd)";}
					 	else{$sql.=" and a.apid='{$apid}' order by a.apidd)";}	
					}
				elseif ($aptype==4)
					{
						if ($is_app=='t'){$sql.=" and a.apid='{$apid}' order by is_capex asc,a.apidd)";}
						else{$sql = "select a.*,a.banyak as jumlah,a.kode_satuan as satuan,b.nama_brg,b.kode_brg from spb_gudang_kecil_d a,mst_barang b where 
									a.kode_brg=b.kode_brg and a.kode_spbgk='".$this->get_var(nomorpr)."'";}
					}	
			}	
		else
			{
					$sql="(select a.*,b.nama_brg,c.keterangan,c.approval_date,c.total_app,total_reject,
					total_pending,total_pr,b.kode_brg,c.nomorpr from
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
				'VKODE'=>$rs->fields['kode_brg'],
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
				$sql = "(select a.*,b.nama_brg,b.kode_brg,c.nomorpr,c.total_pr from
					approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
					and a.kode_brg=b.kode_brg ";
				if ($aptype==2){$sql.=" and a.apid='{$apid}' and is_capex='f' order by a.apidd )" ;}
				elseif ($aptype==3){
					$apidp=$base->dbgetone("select approval_type from approval_proses where apid='{$apid}'");
					 if ($apidp=='1'){
						$sql= "
						(select a.*,b.nama_brg,b.kode_brg,c.nomorpr,c.total_pr from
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
					total_pending,total_pr,b.kode_brg,c.nomorpr from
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
							$sql = "SELECT kode_satuan,kode_satuan FROM barang_satuan where kode_brg='".$rs->fields['kode_brg']."' order by kode_satuan";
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
							'VKODE'=>$rs->fields['kode_brg'],
							'VKODEBRGASLI'=>$rs->fields['kode_brg'],
							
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
		$sql = "SELECT * FROM (SELECT 	kode_brg,kode_brg,nama_brg,kode_satuan,get_satuan(kode_brg) AS allsatuan,harga_beli,harga_dasar   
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
			'VKODEASLI' => $rs->fields['kode_brg'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VNAMABRG' 	=> $nm_brg ,
			'VKODEBRGASLI' 	=> $rs->fields['kode_brg'],
			'VKODE' 	=> $rs->fields['kode_brg'],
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
		$sql = " SELECT b.nomorpr_d,a.kode_brg,a.kode_brg,a.nama_brg,b.satuan as kode_satuan,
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
			ORDER BY b.kode_supp_app,kode_brg,nomorpr";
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
			'VKODEASLI' => $rs->fields['kode_brg'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VNAMABRG' 	=> $nm_brg ,
			'VKODEBRGASLI' 	=> $rs->fields['kode_brg'],
			'VKODE' 	=> $rs->fields['kode_brg'],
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
			$vnama_item = $base->getLang('Obat dan Alat Kesehatan').' : '.$base->dbGetOne("SELECT myconcats(kode_brg, myconcats(' - ', nama_brg)) FROM mst_barang WHERE kode_brg='".$kode_brg."'");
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
					   , (SELECT g.kode_brg FROM mst_barang g WHERE g.kode_brg=b.kode_brg) as kode_brg 
				FROM transaksi a
					 JOIN transaksi_d b ON b.kode_trans=a.kode_trans
					 JOIN mst_otoritas_d c ON c.kode_otoritas_d=a.kode_gk
					 JOIN person d ON d.pid=a.create_id
					 LEFT JOIN regpatient f ON f.regpid=a.noreg 
				WHERE DATE(a.tanggal) BETWEEN DATE('".$vtmulai."') AND DATE('".$vtakhir."')
					  $addsql
				";
		$sql .= ($kode_otoritas_d!='') ? " AND a.kode_gk=".$kode_otoritas_d : "";
		$sql .= ($kode_brg!='') ? " AND b.kode_brg=(SELECT kode_brg FROM mst_barang e WHERE e.kode_brg='".$kode_brg."')" : "";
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
					'VKode'		=>	$rs->fields['kode_brg'],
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
					'VKODEOBAT'		=>	$sgk->fields['kode_brg'],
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
	
	/** list Adjustment barang diruangan-ruangan */
	
  function sub_adjustment($base)/*{{{*/
  {
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;



	  set_time_limit(0);
	  $sql = "set statement_timeout=0";
	  $base->dbquery($sql);

	  //B: use_db_mirror
	  $this->_check_use_db_mirror($base);
	  if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
	  $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

	  $base->dbQuery("set statement_timeout=0"); // no timeout
	  $base->dbQuery("set work_mem to '1GB'"); // set work memory
	  }
	  //E: use_db_mirror

    $tpl = $base->_get_tpl('pharmacy_depot_adjustment_list.html');
	$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
	
	$awal = $this->get_var('awal','');
    $tgl1ori = $this->get_var('tgl1');
    $tgl2ori = $this->get_var('tgl2');
	$exp = $this->get_var('exp');
	$sr = $this->get_var('sr');
	//XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=adjustment_report.xls');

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

    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
    $brg = $this->get_var("brg");
    
    $status = $this->get_var('status');
    $sql = "SELECT * FROM (SELECT '' AS nama_ruang ,-1 AS kode_ruang 
                UNION 
				    (SELECT '*',0) 
				UNION 
				    (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
             WHERE b.kode_otoritas <>-2 AND b.is_show='t' 
             ORDER BY lower(b.otoritas_d))) a
             ORDER BY a.nama_ruang
             ";
    $rs  = $base->dbquery($sql);
    $sql = "SELECT kel_brg,kel_brg FROM mst_kel_brg GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
    $listxt = $base->getLang('Laporan Pnyesuaian Stok');
    if ($sr=='adj')
		{
			$sr='adj';
			$btn='button';
			$hilang='';
		}
	else
  	{	$sr='rpt';
		$btn='hidden';
		$hilang='style="display:none"';
		}
	
    $tpl->assign(array(
		  'VSR'=>$sr,
		  'HILANG'=>$hilang,
		  'VTIPE'=>$btn,
          'LIST'  => $listxt,
          'MODE'  => $mode,
          'BRG' => $brg,
		  'TAMBAH'=> $base->getLang('Tambah'),
		  'tanggal'=> $base->getLang('Tanggal'),
		  'NM_RUANG'=> $base->getLang('Department'),
		  'TGL_ADJ'=> $base->getLang('Tanggal Penyesuaian'),
		  'KODE_ADJ'=> $base->getLang('Kode Penyesuaian'),
		  'NMKEL_BRG'=> $base->getLang('Kategori Barang'),
          'NMBRG' => $base->getLang('Nama/Kode Barang'),
          'TIPE_ITEM'  => $base->getLang('Tipe Item'),
          'GUDANG'  => $base->getLang('Ruangan'),
          'SEMUA_GDG'  => $base->getLang('Semua'),
          'LIHAT'  => $base->getLang('View'),
          'Stock Akhir'  => $base->getLang('Stock Akhir'),
		  'User'  => $base->getLang('Petugas'),
          'NM_ITEM'  => $base->getLang('Nama Barang'),
          'Stock System Sebelum Adj'  => $base->getLang('Jumlah Stock System Sebelum Penyesuaian'),
          'Stock Fisik Sesudah Adj'  => $base->getLang('Jumlah Stock Fisik Sesudah Penyesuaian'),
          'Keterangan'  => $base->getLang('Keterangan'),
          'EXP'  => $base->getLang('Tgl Kadaluarsa'),
		  'Adjustment'=> $base->getLang('Penyesuaian'),
		  'Include_EXP'=> $base->getLang('Tampilkan Update Expired date'),
		  'Tampilkan'=> $base->getLang('Tampilkan'),
		  'NOBATCH'=> $base->getLang('NO BATCH'),
          'tgl1' => $tgl1,
          'tgl2' => $tgl2,
		  'VCEK'=>($exp=='')?'':'checked="checked"',
          'FUNGSI'  => $base->getLang('Fungsi'),
          'SGUDANG' => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox'"),
          'KEL_BRG' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
          'VUSER' 	=> $_SESSION['userdata']->pid,
          'VUSERN' 	=> $_SESSION['userdata']->real_name,
          'VDATE' 	=> date('d-m-Y'),
			'SID'=>MYSID
          ));

    $addsql = '';
    if ($kode_gk != '' && $kode_gk !='0') $addsql = " AND a.kode_gk='$kode_gk' ";
    if ($kel_brg != '') $addsql .= " AND b.kel_brg='$kel_brg'";
    if ($brg != '') $addsql .= " AND (b.kode_brg||b.nama_brg) ILIKE '%$brg%'";
	if ($awal) $addsql .= " AND 1=2 ";
	if ($exp=='') $addsql .= " AND coalesce(a.subid,-1) <>'1' ";
	
      
      $sql = "SELECT (a.trans_date) AS tgl,b.kode_brg||' '||b.nama_brg AS item,
      		 a.vol AS qty,CASE WHEN a.vol=0 THEN 0 ELSE ((a.debet-a.credit)/a.vol) END AS hrgsat,COALESCE(a.kode_satuan,'') AS kodesat,a.detailnote,
      		 a.gltid,a.reff_id AS src_row_id,a.reff_code AS kode,a.log_data AS descr,format_id_date(a.reff_date) AS expdate,
      		 d.name_real AS by,a.kode_gk,coalesce(a.other_value,0) AS vol_before_adj,e.otoritas_d as ruangan,
			 (other_text) As no_batch
	  		FROM gl_transdetail a
      		LEFT JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
			LEFT JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d),(SELECT d.pid,d.name_real FROM person d WHERE d.pid<=2) d

      		WHERE a.gttid=20 AND a.gttid_type=1 
            AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur  
      		AND a.create_id=d.pid AND date(a.trans_date) BETWEEN '$tgl1' AND '$tgl2' $addsql
      
      order by DATE(trans_date) DESC, gltid DESC";
      
    $p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
		
    while (!$rs->EOF)
    {
			$del_ref="<a href=?mod=farmasi_revaluation&cmd=adjustment_delete&gltid=".$rs->fields['gltid']."&gltdid=".$rs->fields['gltdid']."&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&brg=".$brg."&exp=".$exp."&tgl1=".$tgl1."&tgl2=".$tgl2."&".MYSID."' onClick=\"return confirm('Anda Yakin akan menghapus Data Adjusmnet ".$rs->fields['item']."?');\" ><img src=\"images/delete.gif\" alt=\"Delete Adjustment\"> </a>" ;
			$kode = '<a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&gltid='.$rs->fields['gltid'].'&jurnal_tipe=" onclick="popFullScreen2(this.href); return false;">'.$rs->fields['kode'].'</a>';
			//$del = ($rs->fields['banyak'] =='0')?"":$del_ref;
			$del = ($sr=='adj')?$del_ref:'';
      $tpl->assignDynamic('row', array(
		'VRUANG'      => $rs->fields['ruangan'],							   
        'VTGLADJ'      => $rs->fields['tgl'],
		'VKODEADJ'      => $rs->fields['detailnote'],
		'NAME'        => $rs->fields['item'],
        'VSS'     => $rs->fields['vol_before_adj'],
		'VSF'     => $rs->fields['vol_before_adj']+$rs->fields['qty'],
		'VSA'     => $rs->fields['vol_before_adj']+$rs->fields['qty'],
		'VKODESAT'  => $rs->fields['kodesat'],
		'VEXP'      => $rs->fields['expdate'],
		'VADJ'     => $rs->fields['qty'],
		'VU'     => $rs->fields['by'],
        'VKET'     => $rs->fields['descr'],
		'DEL_BUTT'	  => $del,
		'VNOB'	=> $rs->fields['no_batch'],
        'VNOMINAL'  => $rs->fields['hrgsat']*$rs->fields['qty'],
				'VKODE' => ($this->get_var('xls') == 'yes') ? $rs->fields['kode'] : $kode,
				'VGLTID' => $rs->fields['gltid'],
    
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }


    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

    if($this->use_db_mirror == 't') {
	    $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
	    $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
	    $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    $this->tpl = $tpl;
  }/*}}}*/
    
    function sub_stok_dashboard($base)
    {
        $tpl = $base->_get_tpl('stok_dashboard.html');

	$is_log = $this->get_var('is_log', 'f');

        $addSQL = "";
        if ($is_log == 't') {
        	$addSQL = "AND a.is_logistik = 't'";
        	$kode_gk = 2;
        } else {
        	$addSQL = "AND a.is_logistik != 't'";
        	$kode_gk = 1;
        }
        
        $sql = "SELECT SUM( CASE WHEN COALESCE(g.stok_min,0) < COALESCE(gg.stok_pakai,0) THEN 1 ELSE 0 END) AS less,
                        SUM( CASE WHEN COALESCE(g.stok_min,0) = COALESCE(gg.stok_pakai,0) THEN 1 ELSE 0 END) AS equal,
                        SUM( CASE WHEN COALESCE(g.stok_min,0) > COALESCE(gg.stok_pakai,0) THEN 1 ELSE 0 END) AS more,
                        SUM( CASE WHEN COALESCE(gg.stok_pakai,0) = 0 THEN 1 ELSE 0 END) AS stoknol
    	           FROM mst_barang a
    			   LEFT JOIN 
    			   		(SELECT aa.kode_brg,
    							SUM(aa.vol * bb.isikecil) AS stok_pakai
    							FROM gl_transdetail aa
    							INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
    							WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
    							AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
    							AND aa.gttid IS NOT NULL and aa.kode_gk=$kode_gk AND aa.gttid<>6
    					GROUP BY aa.kode_brg
    					) gg ON(gg.kode_brg=a.kode_brg)	
    					--INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg AND (f.is_log='f' OR f.is_log IS NULL))
					INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg)
    					LEFT JOIN mst_setup_minimal g ON (g.kode_brg=a.kode_brg AND g.kode_gk=$kode_gk)
                   WHERE a.is_aktif = true $addSQL
                   --AND g.stok_max<>0 AND (COALESCE(gg.stok_pakai,0) <= COALESCE(g.stok_min,0) )
                   --AND g.stok_max-(COALESCE(gg.stok_pakai,0)) > 0
        		   ";
        //$rs = $base->dbQuery($sql);
        
        //$tpl->assign($rs->fields);
        
        $tpl->assign(array(
	    'STAT_STOK'	=> $is_log == 't' ? 'Status Stok Logistik Umum' : 'Status Stok Obat',
            'VIS_LOG'	=> $is_log,
            'SID'   => MYSID,
            
        ));
        $this->tpl = $tpl;
    }
    
    function sub_stok_value($base)
    {
        $type = $this->get_var('type');
	$is_log = $this->get_var('is_log', 'f');
        
        switch($type)
        {
            case 'less' : $addsql = " AND COALESCE(g.stok_min,0) < COALESCE(gg.stok_pakai,0)"; break;
            case 'equal' : $addsql = " AND COALESCE(g.stok_min,0) = COALESCE(gg.stok_pakai,0)"; break;
            case 'more' : $addsql = " AND COALESCE(g.stok_min,0) > COALESCE(gg.stok_pakai,0)"; break;
            case 'stoknol' : $addsql = " AND COALESCE(gg.stok_pakai,0) = 0"; break;
        }

	$addSQL = "";
        if ($is_log == 't') {
        	$addSQL = "AND a.is_logistik = 't'";
        	$kode_gk = 2;
        } else {
        	$addSQL = "AND a.is_logistik != 't'";
        	$kode_gk = 1;
        }
        
        $sql = "SELECT --SUM( CASE WHEN COALESCE(g.stok_min,0) < COALESCE(gg.stok_pakai,0) THEN 1 ELSE 0 END) AS less,
                        --SUM( CASE WHEN COALESCE(g.stok_min,0) = COALESCE(gg.stok_pakai,0) THEN 1 ELSE 0 END) AS equal,
                        --SUM( CASE WHEN COALESCE(g.stok_min,0) > COALESCE(gg.stok_pakai,0) THEN 1 ELSE 0 END) AS more,
                        --SUM( CASE WHEN COALESCE(gg.stok_pakai,0) = 0 THEN 1 ELSE 0 END) AS stoknol
                        COUNT(a.kode_brg) as value
    	           FROM mst_barang a
    			   LEFT JOIN 
    			   		(SELECT aa.kode_brg,
    							SUM(aa.vol * bb.isikecil) AS stok_pakai
    							FROM gl_transdetail aa
    							INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
    							WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
    							AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
    							AND aa.gttid IS NOT NULL and aa.kode_gk=$kode_gk AND aa.gttid<>6
    					GROUP BY aa.kode_brg
    					) gg ON(gg.kode_brg=a.kode_brg)	
    					--INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg AND (f.is_log='f' OR f.is_log IS NULL))
					INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg)
    					LEFT JOIN mst_setup_minimal g ON (g.kode_brg=a.kode_brg AND g.kode_gk=$kode_gk)
                   WHERE a.is_aktif = true $addSQL
                   --AND g.stok_max<>0 AND (COALESCE(gg.stok_pakai,0) <= COALESCE(g.stok_min,0) )
                   --AND g.stok_max-(COALESCE(gg.stok_pakai,0)) > 0
                   {$addsql}
        		   ";
         $rs = $base->dbGetOne($sql);
         if($rs == '') $rs = 0;
         echo $rs;
         exit;
        
    }
  
    function sub_stok_dashboard_detail($base)
    {
        $type = $this->get_var('type');
        $mode = $this->get_var('mode'); 
        $row_perpage = 20;
        $excel = $this->get_var('excel',0);
	$is_log = $this->get_var('is_log', 'f');
        
        switch($type)
        {
            case 'less' : $addtitle = "<b>Minimal Stock <font color=red> < Sisa Stock</font></b>"; break;
            case 'equal' : $addtitle = "<b>Minimal Stock <font color=red> = Sisa Stock</font></b>"; break;
            case 'more' : $addtitle = "<b>Minimal Stock <font color=red> > Sisa Stock</font></b>"; break;
            case 'stoknol' : $addtitle = "<b>Sisa Stock = 0</b>"; break;
        }
        
        if($excel == 1)
        {
            header('Content-Type: application/vnd.ms-excel');
			header('Content-Disposition: attachment;filename="Stok Detail '.strip_tags($addtitle).' '.date('Y-m-d').'.xls "');
			header('Cache-Control: max-age=0');
        }
        
        if($mode == 1)
        {
            $tpl = $base->_get_tpl('stok_dashboard_detail_xml.html');
            if($excel == 1) $tpl = $base->_get_tpl('stok_dashboard_xls.html');
            $tpl->defineDynamicBlock(array('head','row'));
        }
        else
        {
            $tpl = $base->_get_tpl('stok_dashboard_detail.html');
        }
        
        if($mode == 1)
        {
            switch($type)
            {
                case 'less' : $addsql = " AND COALESCE(g.stok_min,0) < COALESCE(gg.stok_pakai,0)"; break;
                case 'equal' : $addsql = " AND COALESCE(g.stok_min,0) = COALESCE(gg.stok_pakai,0)"; break;
                case 'more' : $addsql = " AND COALESCE(g.stok_min,0) > COALESCE(gg.stok_pakai,0)"; break;
                case 'stoknol' : $addsql = " AND COALESCE(gg.stok_pakai,0) = 0"; break;
            }

	    if ($is_log == 't') {
	        	$addsql .= " AND a.is_logistik = 't'";
	        	$kode_gk = 2;
	        } else {
	        	$addsql .= " AND a.is_logistik != 't'";
	        	$kode_gk = 1;
	        }
            
            $sql = "SELECT DISTINCT ON (a.kode_brg) a.kode_brg,a.nama_brg, a.kode_satuan,
		 		        COALESCE(g.stok_min,0) AS stok_min, g.stok_max,COALESCE(gg.stok_pakai,0) AS sisa_stok
                        , ms.nama_supp as supplier
    	           FROM mst_barang a
    			   LEFT JOIN 
    			   		(SELECT aa.kode_brg,
    							SUM(aa.vol * bb.isikecil) AS stok_pakai
    							FROM gl_transdetail aa 
    							INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
    							WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
    							AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
    							AND aa.gttid IS NOT NULL and aa.kode_gk=$kode_gk AND aa.gttid<>6
    					GROUP BY aa.kode_brg
    					) gg ON(gg.kode_brg=a.kode_brg)	
    					--INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg AND (f.is_log='f' OR f.is_log IS NULL))
					INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg)
    					LEFT JOIN mst_setup_minimal g ON (g.kode_brg=a.kode_brg AND g.kode_gk=$kode_gk)
                        LEFT JOIN obatsupplier os ON (os.kode_brg=a.kode_brg AND coalesce(is_supplier_utama,'f')='t')
                        LEFT JOIN mst_supplier ms ON (ms.kode_supp=os.kode_supp)
                   WHERE a.is_aktif = true {$addsql}
        		   ORDER BY a.kode_brg
                    ";
            
            $posStart = $this->get_var('posStart', 0);
            
            $count = $this->get_var('count', $row_perpage);
            if($posStart == 0 && $excel != 1)
            {
                $totalCount = $base->dbGetOne("SELECT COUNT(*) FROM ({$sql}) as tbl");    
            }
            
            if($posStart != 0)
            {
                $tpl->assign('head','');
            }
            
            if($excel != 1)
                $sql .= " LIMIT ".$count." OFFSET ".$posStart;
              
            $rs = $base->dbQuery($sql);
            
            $i = $posStart;
            while(!$rs->EOF)
            {
                $rs->fields['id'] = ++$i;
                if($excel != 1)
                {
                    $rs->fields['nama_brg'] = "<![CDATA[".iconv("UTF-8","UTF-8//IGNORE",$rs->fields['nama_brg'])."]]>";
                    $rs->fields['supplier'] = "<![CDATA[".iconv("UTF-8","UTF-8//IGNORE",$rs->fields['supplier'])."]]>";    
                }
                
                $tpl->assignDynamic('row', $rs->fields);
                $tpl->parseConcatDynamic('row');
                
                $rs->moveNext();
            }
        }
        
        
        
        $tpl->assign(array(
            'SID'   => MYSID,
            'type' => $type,
	    'VIS_LOG' => $is_log,
            'TOTAL_COUNT'   => $totalCount,
            'POS_START' => $posStart,
            'ROW_PERPAGE'   => $row_perpage,
            'ADD_TITLE' => $addtitle,
            'mode' => $mode,
            'excel' => $excel,
        ));
        
        $this->tpl = $tpl;
    }


	function sub_list_retur_resep_ruangan ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('list_retur_resep_ruangan.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_retur_resep_ruangan.xls');
            $tpl = $base->_get_tpl('list_retur_resep_ruangan_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_retur_resep_ruangan_prn.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = $this->get_var('norm');
		$pid = @intval(str_replace("-", "", $norm));
		$nama_pasien = $this->get_var('nama_pasien');
		$noreg = $this->get_var('noreg');
		$no_resep = $this->get_var('no_resep');
		$view = $this->get_var('view');

		if ($view) {
			$addSQL = '';
			if ($noreg)
			  	$addSQL .= " AND c.no_reg LIKE '%$noreg%'";

			if ($norm)
			    $addSQL .= " AND c.pid = ".$pid;

			if ($nama_pasien)
			  	$addSQL .= " AND LOWER(d.name_real) LIKE LOWER('%$nama_pasien%')";

			if ($no_resep)
				$addSQL .= " AND b.no_resep = '$no_resep'";

			$sql = "SELECT b.trrid, b.retur_date, c.pid, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) AS nama_pasien, c.reg_date,
						c.no_reg, get_department_name(c.current_dept_nr) AS poli, (CASE WHEN COALESCE(c.ifirm_id, 0) = 0 THEN '-' ELSE e.ifirm_name END) AS penjamin,
						f.otoritas_d AS gudang, b.total_retur, b.regpid, b.no_resep
					-- FROM transaksi_retur_ruangan_d a
					-- INNER JOIN transaksi_retur_ruangan b ON b.trrid = a.trrid
					FROM transaksi_retur_ruangan b
					INNER JOIN regpatient c ON c.regpid = b.regpid
					INNER JOIN person d ON d.pid = c.pid
					LEFT JOIN insurance_firm e ON c.ifirm_id = e.ifirm_id
					INNER JOIN mst_otoritas_d f ON f.kode_otoritas_d = b.kode_gk
					WHERE 1 = 1 AND DATE(b.retur_date) BETWEEN '$tgl1' AND '$tgl2' $addSQL
					ORDER BY b.trrid DESC";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF)
				$tpl->assign('row', '<tr><td colspan="11" align="center">Data Tidak Ditemukan</td></tr>');

			$no = 1;
			while (!$rs->EOF) {
				$tpl->assignDynamic('row', array(
					'VNO'		=> $no++,
					'VTRRID'	=> $rs->fields['trrid'],
					'VREGPID'	=> $rs->fields['regpid'],
					'VNO_RESEP'	=> $rs->fields['no_resep'],
					'VREQ_RET'	=> $dp->dbtstamp2stringina($rs->fields['retur_date']),
					'VKODE_RET'	=> $this->get_admit_key($rs->fields['trrid']),
					'VNO_RM'	=> $this->get_medical_record_id($rs->fields['pid']),
					'VNAMA'		=> $rs->fields['nama_pasien'],
					'VREG_DATE'	=> $dp->dbtstamp2stringina($rs->fields['reg_date']),
					'VNO_REG'	=> $rs->fields['no_reg'],
					'VPOLI'		=> $rs->fields['poli'],
					'VFIRM' 	=> $rs->fields['penjamin'],
					'VNORESEP' 	=> $rs->fields['no_resep'],
					'VKODE_GK' 	=> $rs->fields['gudang'],
					'VTOTAL' 	=> $this->format_money($base, $rs->fields['total_retur']),
				));

			  	$tpl->parseConcatDynamic('row');
			  	$rs->moveNext();
			}
		} else
			$tpl->assign('row', '<tr><td colspan="13" align="center">Data Tidak Ditemukan</td></tr>');

		$this->_infors($base, $tpl);
		$tpl->assign(array(
            'TITLE'   	=> $base->getLang('List Retur Resep Ruangan'),
            'PERIODE'   => $base->getLang('Periode'),
            'VTGL1'   	=> $tgl1,
            'VTGL2'   	=> $tgl2,
            'RM'   		=> $base->getLang('No. RM'),
            'VRM'   	=> $norm,
            'NAMA'   	=> $base->getLang('Nama Pasien'),
            'VNAMA'   	=> $nama_pasien,
            'REG'   	=> $base->getLang('No. Reg'),
            'VREG'   	=> $noreg,
            'RESEP'   	=> $base->getLang('No. Resep'),
            'VRESEP'   	=> $no_resep,
            'VIEW'   	=> $base->getLang('Tampil'),
            'ADD'   	=> $base->getLang('Cari Pasien Untuk Tambah Retur'),
            'REQ_RET'	=> $base->getLang('Tgl. Permintaan Retur'),
            'KODE_RET'	=> $base->getLang('Kode Permintaan Retur'),
            'REG_DATE'	=> $base->getLang('Tgl. Reg'),
            'POLI'   	=> $base->getLang('Department'),
            'FIRM'   	=> $base->getLang('Penjamin'),
            'KODE_GK'	=> $base->getLang('Gudang'),
            'TOTAL'   	=> $base->getLang('Total Retur'),
            'DEL'   	=> $base->getLang('Delete'),
            'SID'   	=> MYSID,
        ));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_cari_pasien_retur_resep_ruangan ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('cari_pasien_retur_resep_ruangan.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1');
		$tgl2 = $this->get_var('tgl2');
		$norm = $this->get_var('norm');
		$pid = @intval(str_replace("-", "", $norm));
		$nama_pasien = $this->get_var('nama_pasien');
		$noreg = $this->get_var('noreg');
		$no_resep = $this->get_var('no_resep');
		$view = $this->get_var('view');

		$cek_config = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'menggunakan_retur_setelah_bayar'");
		if ($cek_config == 'f')
			die("<script>alert('Konfigurasi tidak membolehkan ada retur setelah pembayaran.');window.location.replace('?mod=room_depot&cmd=list_retur_resep_ruangan&".MYSID."');</script>");

		if ($view) {
			$addSQL = '';

			if ($tgl1 != '' && $tgl2 != '')
		      	$addSQL .= " AND DATE(a.reg_date) BETWEEN '$tgl1' AND '$tgl2'";
		    elseif ($tgl1)
		      	$addSQL .= " AND DATE(a.reg_date) = DATE('$tgl1')";

			if ($noreg)
			  	$addSQL .= " AND a.no_reg LIKE '%$noreg%'";

			if ($norm)
			    $addSQL .= " AND a.pid = ".$pid;

			if ($nama_pasien)
			  	$addSQL .= " AND LOWER(b.name_real) LIKE LOWER('%$nama_pasien%')";

			if ($no_resep)
				$addSQL .= " AND g.no_resep = '$no_resep'";

			$sql = "SELECT a.reg_date, --g.no_resep,
						a.regpid, a.no_reg, b.pid, b.name_real, g.kode_trans,
						(CASE WHEN a.ifirm_id IS NOT NULL THEN '-' ELSE e.ifirm_name END) AS penjamin, get_department_name(a.current_dept_nr) AS poli,
						(CASE WHEN f.bpid IS NOT NULL OR (a.is_inpatient = 'f' AND a.is_discharged = 't') THEN 't' ELSE 'f' END) AS ada_bill, a.doctor_id
					FROM regpatient a
					LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id
					INNER JOIN transaksi g on g.noreg = a.regpid
					LEFT JOIN bill_patient f ON a.regpid = f.regpid, person b
					WHERE a.pid = b.pid $addSQL
					GROUP BY a.reg_date, --g.no_resep,
						a.regpid, a.no_reg, b.pid, b.name_real, g.kode_trans, penjamin, poli, ada_bill, a.doctor_id
					ORDER BY a.reg_date DESC";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF)
				$tpl->assign('row', '<tr><td colspan="10" align="center">Data Tidak Ditemukan</td></tr>');

			$no = 1;
			while (!$rs->EOF) {
				$fungsi = '<input type="button" value="Add New" onclick="window.location.replace(\'?mod=room_depot&cmd=retur_resep_ruangan_add&no_resep='.$rs->fields['no_resep'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\');" />';

				// kalo yang udah pulang kasih hak akses
				if ($rs->fields['ada_bill'] == 't')
					$fungsi = '<input type="button" value="Add New" onclick="NewWindow(\'?mod=retur_resep_popup&cmd=konfirmasi_retur&from=ruangan&no_resep='.$rs->fields['no_resep'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\', \'morbiditas\', \'400\', \'200\', \'yes\');" />';

				$tpl->assignDynamic('row', array(
					'VNO'			=> $no++,
					'VKODE_TRANS'	=> $rs->fields['kode_trans'],
					'VNO_RM'		=> $this->get_medical_record_id($rs->fields['pid']),
					'VNAMA'			=> $rs->fields['name_real'],
					'VREG_DATE'		=> $dp->dbtstamp2stringina($rs->fields['reg_date']),
					'VNO_REG'		=> $rs->fields['no_reg'],
					'VDOK'			=> $this->_get_doctor_name($base, $rs->fields['doctor_id']),
					'VPOLI'			=> $rs->fields['poli'],
					'VFIRM' 		=> $rs->fields['penjamin'],
					'VSTAT_KUN'		=> ($rs->fields['ada_bill'] == 't') ? 'Tutup' : 'Buka',
					'VNO_RESEP'		=> $rs->fields['no_resep'],
					'VFUNGSI'		=> $fungsi,
				));

			  	$tpl->parseConcatDynamic('row');
			  	$rs->moveNext();
			}
		} else
			$tpl->assign('row', '<tr><td colspan="10" align="center">Data Tidak Ditemukan</td></tr>');

		$tpl->assign(array(
            'TITLE'   	=> $base->getLang('Cari Pasien Retur Resep Ruangan'),
            'PERIODE'   => $base->getLang('Periode'),
            'VTGL1'   	=> $tgl1,
            'VTGL2'   	=> $tgl2,
            'RM'   		=> $base->getLang('No. RM'),
            'VRM'   	=> $norm,
            'NAMA'   	=> $base->getLang('Nama Pasien'),
            'VNAMA'   	=> $nama_pasien,
            'REG'   	=> $base->getLang('No. Registrasi'),
            'VREG'   	=> $noreg,
            'RESEP'   	=> $base->getLang('No. Resep'),
            'VRESEP'   	=> $no_resep,
            'VIEW'   	=> $base->getLang('Tampil'),
            'BACK'   	=> $base->getLang('Kembali'),
            'REG_DATE'	=> $base->getLang('Tgl. Registrasi'),
            'DOK'   	=> $base->getLang('Nama Dokter'),
            'POLI'   	=> $base->getLang('Department'),
            'FIRM'   	=> $base->getLang('Penjamin'),
            'STAT_KUN'	=> $base->getLang('Status Kunjungan'),
            'SID'   	=> MYSID,
        ));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_retur_resep_ruangan_add ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('retur_resep_ruangan_add.html');

		$dp = new dateparse;
		$tpl->defineDynamicBlock('row');
		$noresep = $this->get_var('no_resep');
		$regpid = @intval($this->get_var('regpid'));
		$trrid = @intval($this->get_var('trrid'));
		$tglretur = $this->get_var('tglretur', date('d-m-Y'));
		$act = $this->get_var('act');
		$h = date('H');
		$i = date('i');

		$cek_data = @intval($base->dbGetone("SELECT b.bprid
											FROM transaksi_retur_ruangan_d a
											INNER JOIN bill_patient_row b ON b.retur_bprid = a.bprid
											WHERE a.trrid = $trrid LIMIT 1"));

		if ($cek_data > 0)
			die("<script>alert('Tidak Bisa Dihapus, Data Sudah Diproses Farmasi !!!');window.location.replace('?mod=room_depot&cmd=list_retur_resep_ruangan&".MYSID."');</script>");

		$sql = "SELECT *
				FROM transaksi_retur_ruangan_d a
				INNER JOIN transaksi_retur_ruangan b ON b.trrid = a.trrid
				WHERE b.trrid = $trrid
				";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '');

		while (!$rs->EOF) {
			// cek yang sudah diretur
			$sql_cek = "SELECT SUM(vol)
						FROM gl_transdetail 
						WHERE kode_brg = '".$rs->fields['kode_brg']."'
							AND
								( --reff_id = ".$rs->fields['bpid']." OR 
							   	other_id = ".$rs->fields['bprid'].")
							AND gttid = 55 AND gttid_type = 1 AND regpid = ".$regpid;
			$jml_cek = $base->dbGetOne($sql_cek);

			$tpl->assignDynamic('row', array(
				'VBPRID'				=> $rs->fields['bprid'],
				'VBPID'					=> $rs->fields['bpid'],
				'VBILL_NO'				=> ($rs->fields['bpid']) ? $this->get_patient_bill_no($base, $rs->fields['bpid']) : '',
				'VKODE_BRG'				=> $rs->fields['kode_brg'],
				'VNAMA_BRG'				=> $rs->fields['nama_barang'],
				'VSDH_RET'				=> @intval($rs->fields['sudah_retur']),
				'VJML'					=> @intval($rs->fields['jumlah']),
				'VSAT'					=> $rs->fields['kode_satuan'],
				'VAMOUNT'				=> $rs->fields['amount_sales'],
				'VWACC'					=> $rs->fields['wacc'],
				'VCOAID_CREDIT'			=> $rs->fields['coaid_credit'],
				'VCOAID_DEBIT'			=> $rs->fields['coaid_debet'],
				'VCOAID_SALES_DEBIT'	=> $rs->fields['coaid_sales_debet'],
				'VFIRM'					=> ($rs->fields['ifirm_id']) ? 'yes' : '',
				'VNORESEP'				=> $rs->fields['no_resep'],
				'VDISC'					=> $rs->fields['discount'],
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$cek_config = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'menggunakan_retur_setelah_bayar'");
		if ($cek_config == 'f')
			die("<script>alert('Konfigurasi tidak membolehkan ada retur setelah pembayaran.'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");

		$cek_config = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tutup_retur_sesudah_konfirmasi'");
		if ($cek_config == 't') {
			$rs_cek = $base->dbQuery("SELECT bill_status, is_discharged FROM regpatient WHERE regpid = ".$regpid);

			$cek_bill_stat = $rs_cek->fields['bill_status'];
			$cek_is_discharged = $rs_cek->fields['is_discharged'];

			if ($cek_bill_stat > 0 || $cek_is_discharged == 't')
				die("<script>alert('Pasien Sudah di konfirmasi. Hubungi bagian Administrasi pasien atau Kasir.'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");
		}

        $cek_otc = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$regpid);
        if ($cek_otc == '0')
            die("<script>alert('Pasien OTC Tidak bisa retur'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");

        $dept = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$regpid);
		$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);

		$sql_cb = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_apotek = '1' ORDER BY kode_otoritas_d";
		$rs_cb = $base->dbQuery($sql_cb);

		if ($is_inpatient == 't')
			$gudang = '128';
		elseif ($is_inpatient == 'f')
			$gudang = '78';
		else
			$gudang = '94';

		$cmb = $rs_cb->getMenu2('kode_gk', $gudang, false, false, 0, 'class="textbox" id="kode_gk"');

		$sql = "SELECT a.reg_date, a.regpid, a.no_reg, b.pid, b.name_real, c.name_short AS dept, d.name_real AS dokter, e.ifirm_name, a.ifirm_id,
					(CASE WHEN f.bpid IS NOT NULL OR (a.is_inpatient = 'f' AND a.is_discharged = 't') THEN 't' ELSE 'f' END) AS ada_bill
				FROM regpatient a
				LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id
				LEFT JOIN bill_patient f ON a.regpid = f.regpid, person b, department c, person d
				WHERE a.pid = b.pid AND a.current_dept_nr = c.did AND a.doctor_id = d.pid AND a.regpid = ".$regpid;
		$rsid = $base->dbQuery($sql);

		if ($rsid->fields['ada_bill'] == 't' && $act != 't')
			die("<script>alert('".$base->getLang('Konfirmasi gagal.')."'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");

		$tpl->assign(array(
			'TITLE' 		=> $base->getLang('Tambah Retur Resep Ruangan'),
			'noretur'		=> $base->getLang('No. Retur'),
			'tglretur'		=> $base->getLang('Tgl. Retur'),
			'noreg'			=> $base->getLang('No. Registrasi'),
			'tglreg'		=> $base->getLang('Tgl. Registrasi'),
			'dept'			=> $base->getLang('Kamar/Poliklinik'),
			'norm'			=> $base->getLang('No. RM'),
			'namapasien'	=> $base->getLang('Nama Pasien'),
			'gudang'		=> $base->getLang('Gudang Penerima'),
			'dok'			=> $base->getLang('Dokter'),
			'penjamin'		=> $base->getLang('Penjamin'),
			'cmbgudang'		=> $cmb,
			'NORESEP'		=> $noresep,
			'SID'			=> MYSID,
			'vtglexp'		=> date('d-m').'-'.(date('Y')+4),
			'VHH' 			=> '<select name="h" class="textbox">'.$dp->get_combo_option_hour($h).'</select>',
			'VII' 			=> '<select name="i" class="textbox">'.$dp->get_combo_option_minute($i).'</select>',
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
	} /*}}}*/

	function sub_retur_resep_ruangan_act ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$cek_config = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'menggunakan_retur_setelah_bayar'");
		if ($cek_config == 'f')
			die("<script>alert('Konfigurasi tidak membolehkan ada retur setelah pasien keluar.'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");

		$cek_config = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'tutup_retur_sesudah_konfirmasi'");
		if ($cek_config == 't') {
			$rs_cek = $base->dbQuery("SELECT bill_status, is_discharged FROM regpatient WHERE regpid = ".$regpid);

			$cek_bill_stat = $rs_cek->fields['bill_status'];
			$cek_is_discharged = $rs_cek->fields['is_discharged'];

			if ($cek_bill_stat > 0 || $cek_is_discharged == 't')
				die("<script>
						alert('Tagihan pasien sudah dikonfirmasi atau diproses. Hubungi bagian Administrasi pasien atau Kasir.');
						window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');
					</script>");
		}

		$norm = $this->get_var('norm');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$noresep = $this->get_var('noresep');
		$nama_pasien = $this->get_var('nama_pasien');
		$ifirm_id = $this->get_var('ifirm_id');
		$noreg = $this->get_var('noreg');
		$kode_gk = $this->get_var('kode_gk');
		$totcash = $this->get_var('totcash');
		$totjamin = $this->get_var('totjamin');
		$bpid = $this->get_var('bpid');
		$bprid = $this->get_var('bprid');
		$kode_brg = $this->get_var('kode_brg');
		$nama_barang = $this->get_var('nama_barang');
		$ygsudah = $this->get_var('ygsudah');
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
		$userid = $_SESSION['userdata']->pid;

		$base->db->BeginTrans();

		$data = array();
		$data['regpid'] = $regpid;
		$data['retur_date'] = 'NOW()';
		$data['kode_gk'] = $kode_gk;
		$data['no_resep'] = $noresep;
		$data['total_retur'] = $totcash + $totjamin;
		$data['total_dijamin'] = $totjamin;
		$data['modify_id'] = $data['create_id'] = $userid;

		$sql = "SELECT * FROM transaksi_retur_ruangan WHERE 1 = 2";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $data);
		$ok = $base->dbQuery($sqli);

		$newtrrid = $base->dbGetOne("SELECT CURRVAL('transaksi_retur_ruangan_trrid_seq')");

		foreach ($kode_brg as $k => $kode) {
			// cek dulu apakah ada bill yang udah di invoice
			$cek_invoice = $base->dbGetOne("SELECT SUM(amount_invoiced) FROM bill_patient WHERE bpid = ".$bpid[$k]);
			if ($volretur[$k] <= 0) {
				$base->db->rollBackTrans();
				die("<script>alert('Tidak dapat melakukan retur. Jumlah tidak boleh lebih kecil atau sama dengan 0.'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");
			}

			if ($cek_invoice > 0) {
				$base->db->rollBackTrans();
				die("<script>alert('Tidak dapat melakukan retur. Sudah ada invoice ke perusahaan yang bersangkutan.'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");
			}

			$cek_brg = $base->dbGetOne("SELECT COUNT(trrdid) FROM transaksi_retur_ruangan_d WHERE kode_brg = '$kode' AND trrid = ".$newtrrid);
			if ($cek_brg > 0) {
				$base->db->rollBackTrans();
				die("<script>alert('Tidak dapat melakukan retur. Ada item yg double'); window.history.back(-1);</script>");
			}

			// cek yang sudah diretur
			$sql_cek = "SELECT SUM(vol)
						FROM gl_transdetail 
						WHERE kode_brg = '".$kode."'
							AND
								( --reff_id = ".$bpid[$k]." OR 
							   	other_id = ".$bprid[$k].")
							AND gttid = 55 AND gttid_type = 1 AND regpid = ".$regpid;
			$jml_cek = $base->dbGetOne($sql_cek);

			if ($volretur[$k] > ($vol[$k] - $jml_cek)) {
				$base->db->rollBackTrans();
				die("<script>alert('Tidak dapat melanjutkan proses retur. Jumlah item ".$nama_barang[$k]." yang diretur lebih besar dari jumlah yang pernah ditransaksikan .'); window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');</script>");
			}

			$cek_jual = $base->dbGetOne("SELECT amount + potongan + discount FROM bill_patient_row WHERE bprid = ".$bprid[$k]);
			if($amount_sales[$k] == 0 && $cek_jual != 0) { // jika harga returnya nol, tapi harga jualnya tidak nol, maka transaksi gagal
				$base->db->rollBackTrans();
				die("<script>
						alert('Proses Retur BATAL. Harga RETUR NOL tetapi harga JUAL TIDAK NOL.');
						window.location.replace('?mod=room_depot&cmd=cari_pasien_retur_resep_ruangan&".MYSID."');
					</script>");
			}

			$record = array();
			$record['trrid'] = $newtrrid;
			$record['bprid'] = $bprid[$k];
			$record['bpid'] = $bpid[$k];
			$record['no_resep'] = $no_resep[$k];
			$record['kode_brg'] = $kode;
			$record['nama_barang'] = $nama_barang[$k];
			$record['sudah_retur'] = $ygsudah[$k];
			$record['jumlah'] = $volretur[$k];
			$record['kode_satuan'] = $kode_satuan[$k];
			$record['amount_sales'] = $amount_sales[$k];
			$record['wacc'] = $ratarata[$k];
			$record['coaid_debet'] = $coaid_debet[$k];
			$record['coaid_credit'] = $coaid_credit[$k];
			$record['coaid_sales_debet'] = $coaid_sales_debet[$k];
			$record['ifirm_id'] = ($dijamin[$k] == 'yes') ? $ifirm_id : 'null';
			$record['discount'] = $discount[$k];
			$record['modify_id'] = $record['create_id'] = $userid;
		
			$sql = "SELECT * FROM transaksi_retur_ruangan_d WHERE 1 = 2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record);
			$ok  = $base->dbquery($sqli);	
		}

		if ($base->db->debug) {
			$base->db->RollBackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ok) {
			$base->db->CommitTrans();
			die("<script>alert('Data Berhasil Disimpan !!!');window.location.replace('?mod=room_depot&cmd=list_retur_resep_ruangan&".MYSID."');</script>");
		} else {
			$base->db->RollBackTrans();
			die("<script>alert('Data Gagal Disimpan !!!');window.history.back(-1);</script>");
		}
	} /*}}}*/

	function sub_hapus_retur_ruangan ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$trrid = @intval($this->get_var('trrid'));

		$base->db->BeginTrans();

		$cek_data = @intval($base->dbGetone("SELECT b.bprid
											FROM transaksi_retur_ruangan_d a
											INNER JOIN bill_patient_row b ON b.retur_bprid = a.bprid
											WHERE a.trrid = $trrid LIMIT 1"));

		if ($cek_data > 0)
			die("<script>alert('Tidak Bisa Dihapus, Data Sudah Diproses Farmasi !!!');window.location.replace('?mod=room_depot&cmd=list_retur_resep_ruangan&".MYSID."');</script>");

		$sqli[] = "DELETE FROM transaksi_retur_ruangan_d WHERE trrid = ".$trrid;
		$sqli[] = "DELETE FROM transaksi_retur_ruangan WHERE trrid = ".$trrid;

		$ret = $base->array_trans_execute($sqli, false);

		if ($base->db->debug) {
			$base->db->RollBackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ret == '') {
			$base->db->CommitTrans();
			die("<script>alert('Data Berhasil Dihapus !!!');window.location.replace('?mod=room_depot&cmd=list_retur_resep_ruangan&".MYSID."');</script>");
		} else {
			$base->db->RollBackTrans();
			die("<script>alert('Data Gagal Dihapus !!!');window.history.back(-1);</script>");
		}
	} /*}}}*/

	function sub_retur_resep_ruangan_detail ($base) /*{{{*/
	{
		$cek_config = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'menggunakan_retur_setelah_bayar'");
		if ($cek_config == 'f')
			die("<script>alert('Konfigurasi tidak membolehkan ada retur setelah pembayaran.'); window.location.replace('?mod=apotek&".MYSID."');</script>");

		$tpl = $base->_get_tpl('retur_resep_ruangan_detail.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$trrid = @intval($this->get_var('trrid'));

		$sql = "SELECT b.trrid, b.retur_date, c.pid, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) AS nama_pasien,
					c.no_reg, c.reg_date, (CASE WHEN COALESCE(c.ifirm_id, 0) = 0 THEN '-' ELSE e.ifirm_name END) AS penjamin,
					f.otoritas_d AS gudang, b.total_retur, get_name(b.create_id) AS user, a.kode_brg, a.nama_barang, a.jumlah AS qty,
					a.kode_satuan AS satuan, a.amount_sales AS amount
				FROM transaksi_retur_ruangan_d a
				INNER JOIN transaksi_retur_ruangan b ON b.trrid = a.trrid
				INNER JOIN regpatient c ON c.regpid = b.regpid
				INNER JOIN person d ON d.pid = c.pid
				LEFT JOIN insurance_firm e ON c.ifirm_id = e.ifirm_id
				INNER JOIN mst_otoritas_d f ON f.kode_otoritas_d = b.kode_gk
				WHERE b.trrid = $trrid
				ORDER BY b.trrid DESC";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="6" align="center">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$kode_retur = $this->get_admit_key($rs->fields['trrid']);
			$tgl_retur = $dp->dbtstamp2stringina($rs->fields['retur_date']);
			$norm = $this->get_medical_record_id($rs->fields['pid']);
			$nama_pasien = $rs->fields['nama_pasien'];
			$noreg = $rs->fields['no_reg'];
			$reg_date = $dp->dbtstamp2stringina($rs->fields['reg_date']);
			$penjamin = $rs->fields['penjamin'];
			$gudang = $rs->fields['gudang'];
			$user = $rs->fields['user'];

			$tpl->assignDynamic('row', array(
				'VNO'		=> $no++,
				'VKODE_BRG'	=> $rs->fields['kode_brg'],
				'VNAMA_BRG'	=> $rs->fields['nama_barang'],
				'VQTY'		=> round($rs->fields['qty']),
				'VSAT'		=> $rs->fields['satuan'],
				'VAMOUNT'	=> $this->format_money($base, $rs->fields['amount']),
			));

			$tot_amount += $rs->fields['amount'];

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$this->_infors($base, $tpl);
		$tpl->assign(array(
			'TITLE' 		=> $base->getLang('Detail Retur Resep Ruangan Pasien'),
			'KODE_RET' 		=> $base->getLang('Kode Retur'),
			'VKODE_RET'		=> $kode_retur,
			'REQ_RET'  		=> $base->getLang('Tgl Retur'),
			'VREQ_RET'  	=> $tgl_retur,
			'NO_RM'  		=> $base->getLang('No. RM'),
			'VNO_RM'  		=> $norm,
			'NAMA'  		=> $base->getLang('Nama Pasien'),
			'VNAMA'  		=> $nama_pasien,
			'NO_REG'  		=> $base->getLang('No. Registrasi'),
			'VNO_REG'  		=> $noreg,
			'REG_DATE'  	=> $base->getLang('Tgl. Registrasi'),
			'VREG_DATE'		=> $reg_date,
			'FIRM'  		=> $base->getLang('Penjamin'),
			'VFIRM'  		=> $penjamin,
			'GK'  			=> $base->getLang('Gudang Penerima'),
			'VGK'  			=> $gudang,
			'USER'  		=> $base->getLang('User'),
			'VUSER'  		=> $user,
			'KODE_BRG'  	=> $base->getLang('Kode Barang'),
			'NAMA_BRG'  	=> $base->getLang('Nama Barang'),
			'QTY'  			=> $base->getLang('Qty'),
			'SAT'  			=> $base->getLang('Satuan'),
			'AMOUNT'  		=> $base->getLang('Amount'),
			'VTOTAMOUNT'	=> $this->format_money($base, $tot_amount),
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_print_penjualan_resep ($base) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('print_penjualan_resep_depo.html');

        $tpl->defineDynamicBlock('row');

        $kode_trans = $this->get_var('kode_trans');

        $tpl->assign(array(
            'TITLE'			=> $base->getLang('Penjualan Resep'),
            'Nama Pasien' 	=> $base->getLang('Nama Paisen'),
            'Alamat'      	=> $base->getLang('Alamat'),
            'Tanggal'     	=> $base->getLang('Tanggal'),
            'Dokter'      	=> $base->getLang('Dokter'),
            'Nomor Resep' 	=> $base->getLang('Nomor Resep'),
            'Items'       	=> $base->getLang('Items'),
            'Penjamin'    	=> $base->getLang('Penjamin')
        ));

		$this->info_rs($base,$tpl);
        $sql = "SELECT (CASE WHEN d.current_dept_nr = 57 THEN 'INSTALASI FARMASI' ELSE (SELECT aa.name_formal FROM department aa WHERE aa.did = d.current_dept_nr) END) AS current_dept_nr,
					(CASE WHEN d.current_bed_nr IS NULL THEN
						'-' 
					ELSE
						(select xx.room_location from vhotel_allbed xx where xx.hbid = d.current_bed_nr)
					END) AS lokasi, d.regpid, d.current_bed_nr, b.signa, a.nama_pasien, c.addr_str1 AS alamat, a.dr_luar, a.no_resep, a.norm, d.no_reg, c.pid,
					gl.kode_satuan, b.jumlah AS subtotal, br.nama_brg, b.kode_trans_d, gl.subid,
					(CASE WHEN gl.kode_brg= 'OBT00000' THEN b.nama_barang ELSE br.nama_brg END) AS nama_barang,
					CASE WHEN gl.kode_brg = 'OBT00000' THEN MAX(b.banyak) ELSE SUM(abs(gl.vol)) END AS qty, if.ifirm_name, a.notlp, a.tanggal, 
					(CASE WHEN d.pid = 0 THEN AGE(d.lahir_bebas) ELSE AGE(c.date_birth) END) AS usia, b.is_dijamin,
					(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE c.date_birth END) AS tgl_lahir, a.kode_gk, gl.gltid, d.is_inpatient
				FROM transaksi a
				INNER JOIN transaksi_d b ON (a.kode_trans = b.kode_trans)
				INNER JOIN gl_transdetail gl ON (gl.gttid_type = b.kode_trans_d)
				INNER JOIN regpatient d ON (a.noreg = d.regpid) 
				INNER JOIN person c ON (c.pid = d.pid)
				INNER JOIN mst_barang br ON (br.kode_brg = gl.kode_brg)
				LEFT JOIN insurance_firm if ON (if.ifirm_id = d.ifirm_id)
				WHERE a.kode_trans = {$kode_trans} AND gl.gttid = 10 AND gl.kode_brg IS NOT NULL AND gl.kode_gk IS NOT NULL AND gl.vol IS NOT NULL
					AND gl.reff_date IS NOT NULL AND gl.kode_satuan IS NOT NULL
				GROUP BY b.signa, b.kode_trans_d, gl.subid, a.nama_pasien, c.addr_str1, a.tanggal, a.dr_luar, a.no_resep, a.norm, d.no_reg, d.current_dept_nr,
					d.regpid, d.current_bed_nr, b.nama_barang, br.nama_brg, gl.kode_satuan, b.jumlah, br.nama_brg, gl.kode_brg, if.ifirm_name, c.pid, a.notlp, a.tanggal,
					(CASE WHEN d.pid = 0 THEN AGE(d.lahir_bebas) ELSE AGE(c.date_birth) END), b.is_dijamin, a.kode_gk, gl.gltid, d.is_inpatient
				ORDER BY b.kode_trans_d, gl.subid DESC";
        $rs = $base->dbQuery($sql);

        if($rs->EOF)
            $tpl->assign('row', '<tr><td colspan="3" align="center">Data tidak ditemukan</td></tr>');

        if ($rs->fields['is_inpatient'] == 't')
			$asl = 'ip';
		else if($rs->fields['pid'] == 0)
			$asl = 'otc';
		else
			$asl = 'op';

		$usia = str_replace('years', 'Tahun', str_replace('mons', 'Bulan', str_replace('days', 'Hari', $rs->fields['usia'])));
        $usia = str_replace('year', 'Tahun', str_replace('mon', 'Bulan', str_replace('day', 'Hari', $usia)));

        $tpl->assign(array(
            'VNORM'   		=> $this->get_medical_record_id($rs->fields['pid']),
            'VREG'    		=> $rs->fields['no_reg'],
            'VNAMA_PASIEN'	=> $rs->fields['nama_pasien'],
            'VALAMAT'      	=> $rs->fields['alamat'],
            'VTGL'         	=> date('d-M-Y H:i:s', strtotime($rs->fields['tanggal'])),
            'VTG'          	=> date('Y-m-d', strtotime($rs->fields['tanggal'])),
            'VKODE_TRANS'	=> $kode_trans,
            'VGLTID'		=> $rs->fields['gltid'],
            'VKODE_GK'		=> $rs->fields['kode_gk'],
            'VASL'          => $asl,
            'VDOKTER'      	=> $rs->fields['dr_luar'],
            'VNO_RESEP'    	=> $rs->fields['no_resep'],
            'POLYNAME'    	=> $rs->fields['current_dept_nr'],
	      	'VNO_TELP'     	=> $rs->fields['notlp'],
	      	'VPENJAMIN'    	=> $rs->fields['ifirm_name'],
	      	'RUANG'        	=> $rs->fields['lokasi'],
	        'VUSERIN'      	=> $base->dbGetOne('SELECT b.name_real FROM transaksi a, person b WHERE a.create_id = b.pid AND a.kode_trans = '.$kode_trans),
			'VUMUR'        	=> $usia.' / '.date('d-m-Y', strtotime($rs->fields['tgl_lahir'])),
        ));

        $total =  $total_jamin = $total_tunai = 0;
        while (!$rs->EOF) {
			$nma_item = ($rs->fields['subid'] != '') ?'<img border="0" style="border: medium none;" src="images/tree1.gif" title=""> '.$rs->fields['nama_barang'] : $rs->fields['nama_barang'];
			$nma_item = ($rs->fields['is_dijamin'] == 't' ) ? "<b>$nma_item **</b>" : $nma_item;

            $tpl->assignDynamic('row',array(
                'VNAMA_ITEM'	=> $nma_item,
                'VQTY'       	=> $rs->fields['qty'].' '.$rs->fields['kode_satuan'],
                'SIGNA'       	=> ($rs->fields['subid'] == '') ? $rs->fields['signa'] : '',
                'VSUBTOTAL'  	=> ($rs->fields['subid'] != '') ? "" : number_format($rs->fields['subtotal'], 0, ',', '.')
            ));

            if ($rs->fields['subid'] == '') {
                $total = $total +$rs->fields['subtotal'];
				if ($rs->fields['is_dijamin'] == 't' )
					$total_jamin += $rs->fields['subtotal'];
				else
					$total_tunai += $rs->fields['subtotal'];
			}

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $tpl->assign(array(
			'VTOTAL' 		=> number_format($total,0,',','.'),
			'VTOTAL_JAMIN'	=> number_format($total_jamin,0,',','.'),
			'VTOTAL_TUNAI' 	=> number_format($total_tunai,0,',','.'),
		));

        $this->tpl = $tpl;
    } /*}}}*/

    function sub_list_konsinyasi($base)/*{{{*/
	{
		$dp = new dateparse;		
		
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
				
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$dok_or_op = $this->get_var('dok_or_op');
		$pid = $this->get_var('pid');
		$nama = $this->get_var('nama');
		$itemname = $this->get_var('itemname');
		$kel_brg  = $this->get_var('kel_brg');
		$kode_supp = $this->get_var('kode_supp');
		
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		$tgl1X = $dp->iddate2isodate($tgl1);
		$tgl2X = $dp->iddate2isodate($tgl2);
		$pidX = str_replace('-','',$pid);
		
		if ($is_print == 't' or $is_excel=='t') {
			if ($is_excel=='t') {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laporan_pemakaian_lensa.xls');
			}
			$tpl = $base->_get_tpl("laporan_pemakaian_konsinyasi_xls.html");
		} else {
			$tpl = $base->_get_tpl("laporan_pemakaian_konsinyasi.html");
		}
		$tpl->defineDynamicBlock('row');
				
		$this->info_rs($base,$tpl);
		
		$addsql = '';
		$addsql .= ($dok_or_op != '' ) ? " AND a.kode_dr=$dok_or_op ": '';
		$addsql .= ($pid != '' ) ? " AND e.pid=$pidX ": '';
		$addsql .= ($nama != '' ) ? " AND e.name_real ILIKE '%$nama%' ": '';
		$addsql .= ($itemname != '' ) ? " AND LOWER(b.nama_barang) ILIKE '%".strtolower($itemname)."%' ": '';
		$addsql .= " AND DATE(a.tanggal) BETWEEN date('$tgl1X') AND date('$tgl2X')";
		
		if($kel_brg=='')
			$addsql .= " AND c.kel_brg IN ('KONSINYASI','LENSA KONSINYASI') ";
		if($kel_brg!='')
			$addsql .= " AND c.kel_brg IN ('".$kel_brg."') ";		
		
		if($kode_supp!='')
			$addsql .= " AND h.kode_supp ='".$kode_supp."' ";
		
		$sql = "SELECT a.*, b.*, e.pid, e.name_real, f.name_real as dokter, h.nama_supp, d.kode_reg||'#'||d.no_reg AS no_reg,
				COALESCE(ic.kode_spbgb, ia.kode_spbgk) AS kode_spbgb
			FROM transaksi a
				JOIN transaksi_d b ON a.kode_trans = b.kode_trans
				JOIN mst_barang c ON b.kode_brg = c.kode_brg
				JOIN regpatient d ON a.noreg = d.regpid
				JOIN person e ON d.pid = e.pid
				JOIN person f ON a.kode_dr = f.pid
				LEFT JOIN obatsupplier g ON b.kode_brg = g.kode_brg
				LEFT JOIN mst_supplier h ON g.kode_supp = h.kode_supp
				LEFT JOIN spb_gudang_kecil ia ON a.kode_trans = ia.kode_trans
				LEFT JOIN spb_gudang_kecil_d id ON ia.kode_po = id.kode_po AND id.kode_brg = b.kode_brg
				LEFT JOIN spb_gudang_besar_d ib ON ib.nomorpr_d = id.kode_spbgk_d
				LEFT JOIN spb_gudang_besar ic ON ib.po_id = ic.po_id AND ic.is_reject IS NOT TRUE AND ic.is_approve = 3
			WHERE 1=1 AND b.kode_reuse IS NULL
				".$addsql."
			ORDER BY a.tanggal";
				
		//$this->myprint_r($sql);
		
		if ($is_print == 't' or $is_excel=='t') {
			$rs = $base->dbQuery($sql);
			$no= 1;
		} else {
			$p  = new TeraNavbar($base);
			$maxshow = 25;
			$maxpage = 20;
			$rs = $p->Execute($sql,$maxshow,$maxpage);
			
			$l     = "";
			$links = $p->getlinks("all", "on");
			$rss   = $base->db->Execute($sql);
			$count_row = $rss->RecordCount();

			if($count_row >= $maxpage)
			{
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$no = $this->get_var('row')*$maxshow+1;
		}
		
		if ($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='8' align='center'>Tidak ada data.</td></tr>");
		} else {
			while(!$rs->EOF) {
				$create_ksy = '<input type="button" class="btn btn-primary" onclick="createPRHandler(\''.$rs->fields['kode_trans'].'\');" value="Buat PR" />';
				
				$tpl->assignDynamic('row',array(
					'VNO'			=> $no++,
					'VNAMABARANG'	=> $rs->fields['nama_barang'],
					'VPOWER'		=> ($rs->fields['power']=='') ? '' : 'PW : '.$rs->fields['power'],
					'VSERIAL'		=> ($rs->fields['serial']=='') ? '' : 'SN : '.$rs->fields['serial'],
					'VSUPPLIER'	=> $rs->fields['nama_supp'],
					'VJUMLAH'		=> round($rs->fields['banyak']),
					'VSATUAN'		=> $rs->fields['kode_satuan'],
					'VPASIEN'		=> $rs->fields['name_real'],
					'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
					'VDOKTER'		=> $rs->fields['dokter'], 
					'VTANGGAL'	=> $dp->dbtstamp2stringlong($rs->fields['tanggal']),
					'VNO_REG'		=> $rs->fields['no_reg'], 
					'VKODE_PO'	=> $rs->fields['kode_spbgb'] ?: $create_ksy, 
				));
				
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
		}
		
		$rs_dr_or = $base->dbquery("SELECT nama,pid FROM list_dokter ORDER BY nama");
		$cb_dok = $rs_dr_or->getmenu2('dok_or_op',$dok_or_op,true,false,0,'id="dok_or_op" class="textbox"');
				
		$rs_dr_or = $base->dbquery("SELECT 'ALAT KESEHATAN KONSINYASI' as kel_brg, 'ALAT KESEHATAN KONSINYASI' as kel_brg
									UNION ALL
									SELECT 'LENSA KONSINYASI' as kel_brg, 'LENSA KONSINYASI' as kel_brg");
		$cb_kat = $rs_dr_or->getmenu2('kel_brg',$kel_brg,true,false,0,'id="kel_brg" class="textbox"');
		
		$rssupp = $base->dbquery("SELECT DISTINCT b.nama_supp, b.kode_supp
								  FROM obatsupplier a,
								  	   mst_supplier b,
									   mst_barang c
								  WHERE a.kode_supp = b.kode_supp AND
								  		a.kode_brg = c.kode_brg AND 
										-- c.kel_brg IN ('ALAT KESEHATAN KONSINYASI','LENSA KONSINYASI')
										c.kel_brg IN ('KONSINYASI')
								  ORDER BY b.nama_supp");
		$cb_supp = $rssupp->getmenu2('kode_supp',$kode_supp,true,false,0,'id="kode_supp" class="textbox"');
		
		if($kode_supp!='')
			$nama_supp = $base->dbgetone("SELECT nama_supp FROM mst_supplier WHERE kode_supp = '".$kode_supp."'");
		else
			$nama_supp = 'SEMUA SUPPLIER';
	
		$tpl->assign(array(
			'TGL1'		=> $tgl1,
			'TGL2'		=> $tgl2,
			'CBKAT'		=> $cb_kat,
			'CB_DOK'	=> $cb_dok,
			'CBSUPP'	=> $cb_supp,
			'PID'	=> $pid,
			'NAMA'	=> $nama,
			'SID'		=> MYSID,
			'ITEMNAME'	=> $itemname,
			'VSUPPLIER'	=> $nama_supp,
			'VDIRMED'	=> $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_name2' "),
			'VHEAD_OK'	=> $base->dbGetOne("SELECT data FROM configs WHERE confname='head_ok' "),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_temp_ket_so($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('temp_ket_so.html');
		$tpl->defineDynamicBlock('row');


		$sql = "SELECT * FROM mst_keterangan_so";
		$rs  = $base->dbquery($sql);

		if($rs->EOF)
		{
			$tpl->assign('row','<Tr><td colspan="2">Tidak ada data</td></tr>');
		}
		else
		{
			$no = 1;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
					'VNO' => $no,
					'VKETERANGAN'=> $rs->fields['keterangan'],
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->movenext();
			}
		}

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_act_simpan_ket_so($base)/*{{{*/
	{	
		$keterangan = $this->get_var('keterangan');

		$sql = "SELECT * FROM mst_keterangan_so where 1=2";
		$rs  = $base->dbQuery($sql);
		$data_ar = array();
		$data_ar['keterangan'] = $keterangan;
		$data_ar['create_time'] = 'now()';
		$data_ar['create_id']  = $this->S['userdata']->pid;
		$insert = $base->db->getInsertSQL($rs,$data_ar);
		$ok  = $base->dbQuery($insert);

		if($ok)
		{
			die("<script language='javascript'>alert('Berhasil');window.location.replace('?mod=pharmacy_depot&cmd=temp_ket_so&".MYSID."');</script>");
		}
		else
		{
			die('ERROR');
		}

	}/*}}}*/

	function sub_data_resep($base,$type_report,$tgl_key,$tgl_key2,$d2,$m2,$y2)
	{
		if($type_report == 'daily'){
			$tgl_awal = $tgl_key;
			$tgl_akhir = $tgl_key2;
			$tipe = 'day';
		}elseif($type_report == 'monthly'){
			$tgl_awal = '01-01-{$y2}%';
			$tgl_akhir = '31-12-{$y2}%';
			$tipe = 'month';
		}
		
		if($type_report == 'weekly'){
	    	if($d2 > 28) {
	    		$addUnion = "	UNION ALL
					(SELECT aaa.*, 5 as wkt FROM
						(
							--B: Ngitung Jumlah Resep
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'lembar_resep' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								WHERE DATE(a.tanggal) >= '29-{$m2}-{$y2}%' AND DATE(b.order_date) <= '{$d2}-{$m2}-{$y2}%'
							) 
							--E: Ngitung Jumlah Resep
							UNION ALL
							--B: Ngitung Item Obat
							(SELECT 
								SUM(aa.jum_poli) as jum_poli ,
								SUM(aa.jum_emer) as jum_emer ,
								SUM(aa.jum_inp) as jum_inp ,
								SUM(aa.jum_langsung) as jum_langsung ,
								'item_obat' as ket
								FROM (
								SELECT c.kode_trans_d,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr <> 18
								                      AND b.current_dept_nr <> 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_poli , 
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 18
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_emer ,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_inp ,
								(COALESCE(SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND a.kode_trans_daily IS NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_langsung 
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '29-{$m2}-{$y2}%' AND DATE(b.order_date) <= '{$d2}-{$m2}-{$y2}%'
								GROUP BY c.kode_trans_d
								) aa)
							--E: Ngitung Item Obat
							UNION ALL
							--B: Ngitung Jumlah R/
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'jumlah_r' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '29-{$m2}-{$y2}%' AND DATE(b.order_date) <= '{$d2}-{$m2}-{$y2}%'
								)
							--E: Ngitung Jumlah R/
						) aaa)";
			}
			$sql_temp = "SELECT xxx.* FROM (
						(SELECT aaa.*, 1 as wkt FROM
						(
							--B: Ngitung Jumlah Resep
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'lembar_resep' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								WHERE DATE(a.tanggal) >= '01-{$m2}-{$y2}%' AND DATE(b.order_date) <= '07-{$m2}-{$y2}%'
							) 
							--E: Ngitung Jumlah Resep
							UNION ALL
							--B: Ngitung Item Obat
							(SELECT 
								SUM(aa.jum_poli) as jum_poli ,
								SUM(aa.jum_emer) as jum_emer ,
								SUM(aa.jum_inp) as jum_inp ,
								SUM(aa.jum_langsung) as jum_langsung ,
								'item_obat' as ket
								FROM (
								SELECT c.kode_trans_d,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr <> 18
								                      AND b.current_dept_nr <> 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_poli , 
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 18
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_emer ,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_inp ,
								(COALESCE(SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND a.kode_trans_daily IS NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_langsung 
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '01-{$m2}-{$y2}%' AND DATE(b.order_date) <= '07-{$m2}-{$y2}%'
								GROUP BY c.kode_trans_d
								) aa)
							--E: Ngitung Item Obat
							UNION ALL
							--B: Ngitung Jumlah R/
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'jumlah_r' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '01-{$m2}-{$y2}%' AND DATE(b.order_date) <= '07-{$m2}-{$y2}%'
								)
							--E: Ngitung Jumlah R/
						) aaa)
						UNION ALL
						(SELECT aaa.*, 2 as wkt FROM
						(
							--B: Ngitung Jumlah Resep
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'lembar_resep' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								WHERE DATE(a.tanggal) >= '08-{$m2}-{$y2}%' AND DATE(b.order_date) <= '14-{$m2}-{$y2}%'
							) 
							--E: Ngitung Jumlah Resep
							UNION ALL
							--B: Ngitung Item Obat
							(SELECT 
								SUM(aa.jum_poli) as jum_poli ,
								SUM(aa.jum_emer) as jum_emer ,
								SUM(aa.jum_inp) as jum_inp ,
								SUM(aa.jum_langsung) as jum_langsung ,
								'item_obat' as ket
								FROM (
								SELECT c.kode_trans_d,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr <> 18
								                      AND b.current_dept_nr <> 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_poli , 
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 18
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_emer ,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_inp ,
								(COALESCE(SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND a.kode_trans_daily IS NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_langsung 
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '08-{$m2}-{$y2}%' AND DATE(b.order_date) <= '14-{$m2}-{$y2}%'
								GROUP BY c.kode_trans_d
								) aa)
							--E: Ngitung Item Obat
							UNION ALL
							--B: Ngitung Jumlah R/
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'jumlah_r' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '08-{$m2}-{$y2}%' AND DATE(b.order_date) <= '14-{$m2}-{$y2}%'
								)
							--E: Ngitung Jumlah R/
						) aaa)
						UNION ALL
						(SELECT aaa.*, 3 as wkt FROM
						(
							--B: Ngitung Jumlah Resep
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'lembar_resep' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								WHERE DATE(a.tanggal) >= '15-{$m2}-{$y2}%' AND DATE(b.order_date) <= '21-{$m2}-{$y2}%'
							) 
							--E: Ngitung Jumlah Resep
							UNION ALL
							--B: Ngitung Item Obat
							(SELECT 
								SUM(aa.jum_poli) as jum_poli ,
								SUM(aa.jum_emer) as jum_emer ,
								SUM(aa.jum_inp) as jum_inp ,
								SUM(aa.jum_langsung) as jum_langsung ,
								'item_obat' as ket
								FROM (
								SELECT c.kode_trans_d,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr <> 18
								                      AND b.current_dept_nr <> 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_poli , 
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 18
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_emer ,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_inp ,
								(COALESCE(SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND a.kode_trans_daily IS NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_langsung 
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '15-{$m2}-{$y2}%' AND DATE(b.order_date) <= '21-{$m2}-{$y2}%'
								GROUP BY c.kode_trans_d
								) aa)
							--E: Ngitung Item Obat
							UNION ALL
							--B: Ngitung Jumlah R/
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'jumlah_r' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '15-{$m2}-{$y2}%' AND DATE(b.order_date) <= '21-{$m2}-{$y2}%'
								)
							--E: Ngitung Jumlah R/
						) aaa) 
						UNION ALL 
						(SELECT aaa.*, 4 as wkt FROM
						(
							--B: Ngitung Jumlah Resep
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'lembar_resep' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								WHERE DATE(a.tanggal) >= '22-{$m2}-{$y2}%' AND DATE(b.order_date) <= '28-{$m2}-{$y2}%'
							) 
							--E: Ngitung Jumlah Resep
							UNION ALL
							--B: Ngitung Item Obat
							(SELECT 
								SUM(aa.jum_poli) as jum_poli ,
								SUM(aa.jum_emer) as jum_emer ,
								SUM(aa.jum_inp) as jum_inp ,
								SUM(aa.jum_langsung) as jum_langsung ,
								'item_obat' as ket
								FROM (
								SELECT c.kode_trans_d,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr <> 18
								                      AND b.current_dept_nr <> 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_poli , 
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 18
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_emer ,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_inp ,
								(COALESCE(SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND a.kode_trans_daily IS NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_langsung 
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '22-{$m2}-{$y2}%' AND DATE(b.order_date) <= '28-{$m2}-{$y2}%'
								GROUP BY c.kode_trans_d
								) aa)
							--E: Ngitung Item Obat
							UNION ALL
							--B: Ngitung Jumlah R/
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'jumlah_r' as ket
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '22-{$m2}-{$y2}%' AND DATE(b.order_date) <= '28-{$m2}-{$y2}%'
								)
							--E: Ngitung Jumlah R/
						) aaa)
						{$addUnion}
					) xxx";
	    	
	    }else{
	    	$sql_temp = "SELECT aaa.* FROM
						(
							--B: Ngitung Jumlah Resep
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'lembar_resep' as ket , DATE_PART('{$tipe}',a.tanggal) as wkt
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								WHERE DATE(a.tanggal) >= '{$tgl_awal}' AND DATE(a.tanggal) <= '{$tgl_akhir}'
								GROUP BY DATE_PART('{$tipe}',a.tanggal)
							) 
							--E: Ngitung Jumlah Resep
							UNION ALL
							--B: Ngitung Item Obat
							(SELECT 
								SUM(aa.jum_poli) as jum_poli ,
								SUM(aa.jum_emer) as jum_emer ,
								SUM(aa.jum_inp) as jum_inp ,
								SUM(aa.jum_langsung) as jum_langsung ,
								'item_obat' as ket  , aa.tanggal as wkt
								FROM (
								SELECT c.kode_trans_d,DATE_PART('{$tipe}',a.tanggal) as tanggal,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr <> 18
								                      AND b.current_dept_nr <> 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_poli , 
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 18
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_emer ,
								(COALESCE(SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND b.current_dept_nr = 5
								                      AND a.kode_trans_daily IS NOT NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_inp ,
								(COALESCE(SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END),0)+COALESCE(SUM(
											CASE WHEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d	
													  ) > 0 
								                      AND a.kode_trans_daily IS NULL
								            THEN (SELECT COUNT(xx.kode_trans_d) FROM transaksi_puyer_d xx
								            			WHERE xx.kode_trans_d = c.kode_trans_d)
								            ELSE 0
								            END
										),0)) as jum_langsung 
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '{$tgl_awal}' AND DATE(a.tanggal) <= '{$tgl_akhir}'
								GROUP BY c.kode_trans_d,DATE_PART('{$tipe}',a.tanggal)
								) aa GROUP BY aa.tanggal)
							--E: Ngitung Item Obat
							UNION ALL
							--B: Ngitung Jumlah R/
							(SELECT 
								SUM(CASE WHEN 
									b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_poli , 
								SUM(CASE WHEN 
									b.current_dept_nr = 18 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_emer ,
								SUM(CASE WHEN 
									b.current_dept_nr = 5 AND a.kode_trans_daily IS NOT NULL
								THEN 1
								ELSE 0
								END) as jum_inp ,
								SUM(CASE WHEN 
									a.kode_trans_daily IS NULL
								THEN 1
								ELSE 0
								END) as jum_langsung , 'jumlah_r' as ket , DATE_PART('{$tipe}',a.tanggal) as wkt
								FROM transaksi a
								INNER JOIN regpatient b ON (a.noreg = b.regpid)
								INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
								WHERE DATE(a.tanggal) >= '{$tgl_awal}' AND DATE(a.tanggal) <= '{$tgl_akhir}'
								GROUP BY DATE_PART('{$tipe}',a.tanggal)
								)
							--E: Ngitung Jumlah R/
						) aaa";
			
	    }

	    return $sql_temp;
	}

	function sub_laporan_resep_farmasi_new($base)/*{{{*/
	{
		# if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('laporan_resep_farmasi_new.html');

		$exc = $this->get_var('exc');
		
		//ke yg baru
	    
		if ($exc == 't') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_resep_farmasi.'.xls);

			// CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
		}



		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		// echo $this->get_var('d2')." - ".$this->get_var('m2')." - ".$this->get_var('y2')."deui";
		$d2 = date('t',strtotime('01-'.$this->get_var('m2',date('m'))."-".$this->get_var('y2',date('Y'))));//$this->get_var('d2');
		if($d2) $m2 = $this->get_var('m2',date('m'));
		// if(!$d2) $d2 = date("d");
		if($m2) $y2 = $this->get_var('y2',date('Y'));
		// if(!$m2) $m2 = date("m");
		if($y2) $tgl_reg2 = $y2.'-'.$m2.'-'.$d2;
		// if(!$y2) $y2 = date("Y");
		// if(!$tgl_reg2) $tgl_reg2 = date("Y-m-d");

		$d = 1;//$this->get_var('d');
		$m = $m2;
		$y = $y2;
		$tgl_reg = $y.'-'.$m.'-'.$d;
		// if ($d) $m = $this->get_var('m');
	 //    if (!$d) $d = date("d");
	 //    if ($m) $y = $this->get_var('y');
	 //    if (!$m) $m = date("m");
	 //    if ($y) $tgl_reg = $y.'-'.$m.'-'.$d;
	 //    if (!$y) $y = date("Y");
	 //    if (!$tgl_reg) $tgl_reg = date("Y-m-d");

		$hariini = date("Y-m-d H:i:s");
	    $tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
	    $tstamp2 = mktime(date('G'), 0, 0, $m2, $d2, $y2);
		$tgl_key = date('Y-m-d', $tstamp);
		$tgl_key2 = date('Y-m-d', $tstamp2);
		$type_report = $this->get_var('type_report','daily');
		//Dibuat setahuneun, biar sekalian bisa YTD
		if($type_report == 'monthly'){
			$tgl_key = '01-01-'.$y2;
			$lastdate = date('t',strtotime($tgl_key));
                        $tgl_key2 = $lastdate.'-'.$m2.'-'.$y2;
		} else {
			$tgl_key = '01-'.$m2.'-'.$y2;
			$lastdate = date('t',strtotime($tgl_key));
			$tgl_key2 = $lastdate.'-'.$m2.'-'.$y2;
		}
		

		// echo $tgl_reg2."test - ".$tgl_key."";

		$rs_type_report = $base->dbQuery("SELECT 'Daily' as ket, 'daily' as id UNION ALL
											SELECT 'Weekly' as ket, 'weekly' as id UNION ALL
											SELECT 'Monthly' as ket, 'monthly' as id");
		$cb_type_report = $rs_type_report->getMenu2('type_report', $type_report, true, false, 0, 'class="textbox" id="type_report"');

		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
	    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
	    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

	    $tgls2 .= "<select style='display:none;' name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
	    $tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
	    $tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";

		if ($exc == 't') {
			$tgls = $dp->dbtstamp2string($tgl_key);
			$tgls2 = $dp->dbtstamp2string($tgl_key2);
			$tampil = '';
			$excel = '';
		} else {
			$tampil = '<input class="btn btn-default" type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
			$excel = '<input class="btn btn-default" name="bExcel" type="button" id="bExcel" value="SIMPAN to Excel" onclick="saveToExcel(this.form);" />';
		}

		$firm_id = $this->get_var('firm_id');
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$rs_firm = $base->dbQuery("SELECT 'Umum', 1 UNION ALL
			SELECT 'Asuransi', 2 UNION ALL
			SELECT 'Perusahaan', 3 UNION ALL
			SELECT 'BPJS', 4");
		$cb_firm = $rs_firm->GetMenu2('firm_id', $firm_id, true, false, 0, 'id="firm_id"');

		//erik
	    $tpl->Assign(array(
			'mod'	 => $this->get_var('mod'),
			'CB_FIRM'	 => $cb_firm,
			'AWAL'	 => $tgls,
			'AKHIR'	 => $tgls2,
			'TAMPIL' => $tampil,
			'depan'	=> ($exc == 't') ? '' : '<!--',
			'belakang'	=> ($exc == 't') ? '' : '-->',
			'EXCEL'	 => $excel,
			'tglkey'=> date('d M Y',strtotime($tgl_key)),
			'tglkey2'=> date('d M Y',strtotime($tgl_key2)),
			'CB_TYPE_REPORT'	=> $cb_type_report,
			'TH' => '', 
			'TD_LR_POLI' => '', 
			'TD_LR_EMER' => '', 
			'TD_LR_INP' => '', 
			'TD_LR_LANGSUNG' => '', 
			'TD_LR_TOTAL' => '', 
			'TD_IO_POLI' => '', 
			'TD_IO_EMER' => '', 
			'TD_IO_INP' => '', 
			'TD_IO_LANGSUNG' => '', 
			'TD_IO_TOTAL' => '', 
			'TD_R_POLI' => '', 
			'TD_R_EMER' => '', 
			'TD_R_INP' => '', 
			'TD_R_LANGSUNG' => '', 
			'TD_R_TOTAL' => '',
			 'YTD'		=> 'YTD '.$y2,
		));

		
		if ($this->get_var('aksi') == "act") {

			$addSQL = "";
	        
	    $th = '';
	    
	    if($type_report == 'daily'){
			for($x=1;$x<=$d2;$x++){
				$th .= '<th>'.$x.'</th>';
			}
	    }elseif($type_report == 'weekly'){
			for($x=1;$x<=5;$x++){
				if($d2 < 29 && $x == 5) continue;
				$th .= '<th>Week - '.$x.'</th>';
			}
	    }elseif($type_report == 'monthly'){
			for($x=1;$x<=12;$x++){
				$th .= '<th>'.date('M',strtotime('01-'.$x.'-'.$y2)).' - '.$y2.'</th>';
			}
	    }

	    $tpl->assign('TH',$th);
	 //    $sql_t = $this->sub_data_resep($base,$type_report,$tgl_key,$tgl_key2,$d2,$m2,$y2);
	 //    // echo "aa<pre>$sql_t</pre>";
	 //    $rs_temp = $base->dbQuery($sql_t);
	 //    //$base->dbQuery($sql_temp);
		// while (!$rs_temp->EOF) {
		// 	$data_temp[$rs_temp->fields['ket']][$rs_temp->fields['wkt']]['jum_poli'] = $rs_temp->fields['jum_poli'];
		// 	$data_temp[$rs_temp->fields['ket']][$rs_temp->fields['wkt']]['jum_emer'] = $rs_temp->fields['jum_emer'];
		// 	$data_temp[$rs_temp->fields['ket']][$rs_temp->fields['wkt']]['jum_inp'] = $rs_temp->fields['jum_inp'];
		// 	$data_temp[$rs_temp->fields['ket']][$rs_temp->fields['wkt']]['jum_langsung'] = $rs_temp->fields['jum_langsung'];
		// 	$rs_temp->moveNext();
		// }

			switch($firm_id) {
				case '1':
					$addSQL_reg = " AND b.ifirm_id IS NULL";
					break;
				case '2':
					$addSQL_reg = " AND b.ifirm_id IS NOT NULL AND b.ifirm_id IN (SELECT ifirm_id FROM insurance_firm WHERE ftid = 1)";
					break;
				case '3':
					$addSQL_reg = " AND b.ifirm_id IS NOT NULL AND b.ifirm_id IN (SELECT ifirm_id FROM insurance_firm WHERE ftid = 2)";
					break;
				case '4':
					$addSQL_reg = " AND b.ifirm_id = $ifirm_bpjs";
					break;
				default:
					break;
			}

			$rs_gk = $base->dbQuery("SELECT setup_value FROM global_setup WHERE setup_group='apotek'");
      $kode_gk = '';
      while(!$rs_gk->EOF){
      	$kode_gk .= str_replace(';',',',$rs_gk->fields['setup_value']).',';
        $rs_gk->moveNext();
      }
				$kode_gk = rtrim($kode_gk,',');

			$sql = "SELECT aaa.* FROM
			(
			    --B: Ngitung Jumlah Resep
			    (SELECT
			    	DATE(a.tanggal) as tgl , 
			        SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.asal_pasien <> 'OTC' THEN 1 ELSE 0 END) as jum_poli , 
			        SUM(CASE WHEN b.current_dept_nr = 18 THEN 1 ELSE 0 END) as jum_emer ,
			        SUM(CASE WHEN b.current_dept_nr = 5 THEN 1 ELSE 0 END) as jum_inp ,
			        SUM(CASE WHEN a.asal_pasien = 'OTC' THEN 1 ELSE 0 END) as jum_langsung , 'lembar_resep' as ket 
			        FROM transaksi a
			        INNER JOIN regpatient b ON (a.noreg = b.regpid $addSQL_reg)
			        WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
							AND a.kode_gk IN ({$kode_gk})
			        GROUP BY DATE(a.tanggal)
			    ) 
			    --E: Ngitung Jumlah Resep
			    UNION ALL
			    --B: Ngitung Item Obat 	
			   	SELECT 
			    DATE(aa.tgl) as tgl , 
			    SUM(aa.jum_poli) as jum_poli, 
			    SUM(aa.jum_emer) as jum_emer, 
			    SUM(aa.jum_inp) as jum_inp,
			    SUM(aa.jum_langsung) as jum_langsung,
			    'item_obat' as ket
			    FROM (
				 (SELECT 
			     	DATE(a.tanggal) as tgl , 
			        SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.asal_pasien <> 'OTC' THEN 1 ELSE 0 END) as jum_poli , 
			        SUM(CASE WHEN b.current_dept_nr = 18 THEN 1 ELSE 0 END) as jum_emer ,
			        SUM(CASE WHEN b.current_dept_nr = 5 THEN 1 ELSE 0 END) as jum_inp ,
			        SUM(CASE WHEN a.asal_pasien = 'OTC' THEN 1 ELSE 0 END) as jum_langsung 
			        FROM transaksi a
			        INNER JOIN regpatient b ON (a.noreg = b.regpid $addSQL_reg)
			        INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
			        WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
							AND c.kode_brg <> 'OBT00000' AND a.kode_gk IN ({$kode_gk})
			        GROUP BY DATE(a.tanggal)
			        ) 
			    UNION ALL
			    (SELECT 
			    	DATE(a.tanggal) as tgl , 
			        SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 AND a.asal_pasien <> 'OTC' THEN 1 ELSE 0 END) as jum_poli , 
			        SUM(CASE WHEN b.current_dept_nr = 18 THEN 1 ELSE 0 END) as jum_emer ,
			        SUM(CASE WHEN b.current_dept_nr = 5 THEN 1 ELSE 0 END) as jum_inp ,
			        SUM(CASE WHEN a.asal_pasien = 'OTC' THEN 1 ELSE 0 END) as jum_langsung 
			        FROM transaksi a
			        INNER JOIN regpatient b ON (a.noreg = b.regpid $addSQL_reg)
			        INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
			        INNER JOIN transaksi_puyer_d d ON (d.kode_trans = c.kode_trans AND c.kode_trans_d = d.kode_trans_d)
			        WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
							AND a.kode_gk IN ({$kode_gk})
			        GROUP BY DATE(a.tanggal)
			        )
			    ) aa
			    GROUP BY DATE(aa.tgl)
			    --E: Ngitung Item Obat 
			    UNION ALL
			    --B: Ngitung Jumlah R/
			    SELECT 
			    DATE(aa.tgl) as tgl , 
			    ROUND(SUM(aa.jum_poli)) as jum_poli, 
			    ROUND(SUM(aa.jum_emer)) as jum_emer, 
			    ROUND(SUM(aa.jum_inp)) as jum_inp,
			    ROUND(SUM(aa.jum_langsung)) as jum_langsung,
			    'jumlah_r' as ket
			    FROM (
				 (SELECT 
			     	DATE(a.tanggal) as tgl , 
			        SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 THEN c.banyak ELSE 0 END) as jum_poli , 
			        SUM(CASE WHEN b.current_dept_nr = 18 THEN c.banyak ELSE 0 END) as jum_emer ,
			        SUM(CASE WHEN b.current_dept_nr = 5 THEN c.banyak ELSE 0 END) as jum_inp ,
			        SUM(CASE WHEN a.asal_pasien = 'OTC' THEN c.banyak ELSE 0 END) as jum_langsung 
			        FROM transaksi a
			        INNER JOIN regpatient b ON (a.noreg = b.regpid $addSQL_reg)
			        INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
			        WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
							AND c.kode_brg <> 'OBT00000' AND a.kode_gk IN ({$kode_gk})
			        GROUP BY DATE(a.tanggal)
			        ) 
			    UNION ALL
			    (SELECT 
			    	DATE(a.tanggal) as tgl , 
			        SUM(CASE WHEN b.current_dept_nr <> 18 AND b.current_dept_nr <> 5 THEN (d.jumlah/d.harga_satuan) ELSE 0 END) as jum_poli , 
			        SUM(CASE WHEN b.current_dept_nr = 18 THEN (d.jumlah/d.harga_satuan) ELSE 0 END) as jum_emer ,
			        SUM(CASE WHEN b.current_dept_nr = 5 THEN (d.jumlah/d.harga_satuan) ELSE 0 END) as jum_inp ,
			        SUM(CASE WHEN a.asal_pasien = 'OTC' THEN (d.jumlah/d.harga_satuan) ELSE 0 END) as jum_langsung 
			        FROM transaksi a
			        INNER JOIN regpatient b ON (a.noreg = b.regpid $addSQL_reg)
			        INNER JOIN transaksi_d c ON (a.kode_trans = c.kode_trans)
			        INNER JOIN transaksi_puyer_d d ON (d.kode_trans = c.kode_trans AND c.kode_trans_d = d.kode_trans_d)
			        WHERE DATE(a.tanggal) >= '{$tgl_key}' AND DATE(a.tanggal) <= '{$tgl_key2}'
							AND a.kode_gk IN ({$kode_gk})
			        GROUP BY DATE(a.tanggal)
			        )
			    ) aa
			    GROUP BY DATE(aa.tgl)
			    --E: Ngitung Jumlah R/
			) aaa";
			
			// if($type_report == 'daily' || $type_report == 'weekly'){
			// 	$sql .= " WHERE DATE(aaa.tgl) >= '{$tgl_key}' AND DATE(aaa.tgl) <= '{$tgl_key2}'";
			// }elseif($type_report == 'monthly'){
	    		$sql .= " WHERE DATE(aaa.tgl) >= '{$tgl_key}' AND DATE(aaa.tgl) <= '{$tgl_key2}'";
	    	// }

			

			// echo "<pre>$sql</pre>";
			$rs = $base->dbQuery($sql);
			while (!$rs->EOF) {
				if($type_report == 'daily'){
					$data_temp[$rs->fields['ket']][$rs->fields['tgl']]['jum_poli'] = $rs->fields['jum_poli'];
					$data_temp[$rs->fields['ket']][$rs->fields['tgl']]['jum_emer'] = $rs->fields['jum_emer'];
					$data_temp[$rs->fields['ket']][$rs->fields['tgl']]['jum_inp'] = $rs->fields['jum_inp'];
					$data_temp[$rs->fields['ket']][$rs->fields['tgl']]['jum_langsung'] = $rs->fields['jum_langsung'];
				}
				elseif($type_report == 'monthly'){
					$data_temp[$rs->fields['ket']][date('m',strtotime($rs->fields['tgl']))]['jum_poli'] += $rs->fields['jum_poli'];
					$data_temp[$rs->fields['ket']][date('m',strtotime($rs->fields['tgl']))]['jum_emer'] += $rs->fields['jum_emer'];
					$data_temp[$rs->fields['ket']][date('m',strtotime($rs->fields['tgl']))]['jum_inp'] += $rs->fields['jum_inp'];
					$data_temp[$rs->fields['ket']][date('m',strtotime($rs->fields['tgl']))]['jum_langsung'] += $rs->fields['jum_langsung'];
				}
				elseif($type_report == 'weekly'){
					$tgl_na = date('d-m-Y',strtotime($rs->fields['tgl']));
					if(date('m',strtotime($rs->fields['tgl'])) == $m){
						if($tgl_na >= 1 && $tgl_na <= 7) $pemicu_tgl = 1;
						if($tgl_na >= 8 && $tgl_na <= 14) $pemicu_tgl = 2;
						if($tgl_na >= 15 && $tgl_na <= 21) $pemicu_tgl = 3;
						if($tgl_na >= 22 && $tgl_na <= 28) $pemicu_tgl = 4;
						if($tgl_na >= 29 && $tgl_na <= 31) $pemicu_tgl = 5;

						$data_temp[$rs->fields['ket']][$m.'-'.$pemicu_tgl]['jum_poli'] += $rs->fields['jum_poli'];
						$data_temp[$rs->fields['ket']][$m.'-'.$pemicu_tgl]['jum_emer'] += $rs->fields['jum_emer'];
						$data_temp[$rs->fields['ket']][$m.'-'.$pemicu_tgl]['jum_inp'] += $rs->fields['jum_inp'];
						$data_temp[$rs->fields['ket']][$m.'-'.$pemicu_tgl]['jum_langsung'] += $rs->fields['jum_langsung'];
					}
				}
				//YTD
				if(date('m',strtotime($rs->fields['tgl'])) <= $m){
					$data_temp_ytd[$rs->fields['ket']]['jum_poli'] += $rs->fields['jum_poli'];
					$data_temp_ytd[$rs->fields['ket']]['jum_emer'] += $rs->fields['jum_emer'];
					$data_temp_ytd[$rs->fields['ket']]['jum_inp'] += $rs->fields['jum_inp'];
					$data_temp_ytd[$rs->fields['ket']]['jum_langsung'] += $rs->fields['jum_langsung'];
					$data_temp_ytd[$rs->fields['ket']]['all'] += $rs->fields['jum_poli']+$rs->fields['jum_emer']+$rs->fields['jum_inp']+$rs->fields['jum_langsung'];
					$data_temp_ytd['all']['all'] += $rs->fields['jum_poli']+$rs->fields['jum_emer']+$rs->fields['jum_inp']+$rs->fields['jum_langsung'];
				}
				$rs->moveNext();
			}
			// var_dump($data_temp);
			// echo '<pre>' . var_export($data_temp, true) . '</pre>';

			if($type_report == 'daily'){
				$period_akhir = $d2;
			}elseif($type_report == 'monthly'){
				$period_akhir = 12;
			}elseif($type_report == 'weekly'){
				$period_akhir = 5;
			}
			
			//B:Lembar Resep
			$td_poli = $td_emer = $td_inp = $td_langsung = $td_subtot = '';
			$sub_tot_td = $sub_tot_td_total = $sub_tot_td_poli = $sub_tot_td_emer = $sub_tot_td_inp = $sub_tot_td_langsung = 0;
			for($x=1;$x<=$period_akhir;$x++){
				if($type_report == 'daily'){
					$idx_tgl = $y."-".(str_pad($m,2,"0",STR_PAD_LEFT))."-".(str_pad($x,2,"0",STR_PAD_LEFT));
				}elseif($type_report == 'monthly'){
					$idx_tgl = (str_pad($x,2,"0",STR_PAD_LEFT));
				}elseif($type_report == 'weekly'){
					$idx_tgl = $m.'-'.$x;
				}
				$td_poli .= '<td align="center">'.floatval($data_temp['lembar_resep'][$idx_tgl]['jum_poli']).'</td>';
				$td_emer .= '<td align="center">'.floatval($data_temp['lembar_resep'][$idx_tgl]['jum_emer']).'</td>';
				$td_inp .= '<td align="center">'.floatval($data_temp['lembar_resep'][$idx_tgl]['jum_inp']).'</td>';
				$td_langsung .= '<td align="center">'.floatval($data_temp['lembar_resep'][$idx_tgl]['jum_langsung']).'</td>';
				$sub_tot_td = (	floatval($data_temp['lembar_resep'][$idx_tgl]['jum_poli']) + 
								floatval($data_temp['lembar_resep'][$idx_tgl]['jum_emer']) + 
								floatval($data_temp['lembar_resep'][$idx_tgl]['jum_inp']) + 
								floatval($data_temp['lembar_resep'][$idx_tgl]['jum_langsung']) );

				$td_subtot .= '<td align="center"><b>'.floatval($sub_tot_td).'</b></td>';
				
				$total_all_td[$x] += floatval($sub_tot_td);
				$sub_tot_td_poli += floatval($data_temp['lembar_resep'][$idx_tgl]['jum_poli']);
				$sub_tot_td_emer += floatval($data_temp['lembar_resep'][$idx_tgl]['jum_emer']);
				$sub_tot_td_inp += floatval($data_temp['lembar_resep'][$idx_tgl]['jum_inp']);
				$sub_tot_td_langsung += floatval($data_temp['lembar_resep'][$idx_tgl]['jum_langsung']);
				$sub_tot_td_total += floatval($sub_tot_td);

				$sub_tot_tr_poli[$x] += ($data_temp['lembar_resep'][$idx_tgl]['jum_poli']);
				$sub_tot_tr_emer[$x] += ($data_temp['lembar_resep'][$idx_tgl]['jum_emer']);
				$sub_tot_tr_inp[$x] += ($data_temp['lembar_resep'][$idx_tgl]['jum_inp']);
				$sub_tot_tr_langsung[$x] += ($data_temp['lembar_resep'][$idx_tgl]['jum_langsung']);
			}
			$td_poli .= '<td align="center"><b>'.floatval($sub_tot_td_poli).'</b></td>';
			$td_emer .= '<td align="center"><b>'.floatval($sub_tot_td_emer).'</b></td>';
			$td_inp .= '<td align="center"><b>'.floatval($sub_tot_td_inp).'</b></td>';
			$td_langsung .= '<td align="center"><b>'.floatval($sub_tot_td_langsung).'</b></td>';
			$td_subtot .= '<td align="center"><b>'.floatval($sub_tot_td_total).'</b></td>';

			$td_poli .= '<td align="center"><b>'.floatval($data_temp_ytd['lembar_resep']['jum_poli']).'</b></td>';
			$td_emer .= '<td align="center"><b>'.floatval($data_temp_ytd['lembar_resep']['jum_emer']).'</b></td>';
			$td_inp .= '<td align="center"><b>'.floatval($data_temp_ytd['lembar_resep']['jum_inp']).'</b></td>';
			$td_langsung .= '<td align="center"><b>'.floatval($data_temp_ytd['lembar_resep']['jum_langsung']).'</b></td>';
			$td_subtot .= '<td align="center"><b>'.floatval($data_temp_ytd['lembar_resep']['all']).'</b></td>';

			$total_all_td_asli += $sub_tot_td_total;
			$total_all_td_ytd += $data_temp_ytd['jumlah_r']['all'];

			$total_total += $sub_tot_td_total;
			$tpl->assign(array(
				'TD_LR_POLI'			=> $td_poli,
				'TD_LR_EMER'			=> $td_emer,
				'TD_LR_INP'				=> $td_inp,
				'TD_LR_LANGSUNG'		=> $td_langsung,
				'TD_LR_TOTAL'			=> $td_subtot,
			));
			//E:Lembar Resep

			//B:Item Obat
			$td_poli = $td_emer = $td_inp = $td_langsung = $td_subtot = '';
			$sub_tot_td = $sub_tot_td_total = $sub_tot_td_poli = $sub_tot_td_emer = $sub_tot_td_inp = $sub_tot_td_langsung = 0;
			for($x=1;$x<=$period_akhir;$x++){
				if($type_report == 'daily'){
					$idx_tgl = $y."-".(str_pad($m,2,"0",STR_PAD_LEFT))."-".(str_pad($x,2,"0",STR_PAD_LEFT));
				}elseif($type_report == 'monthly'){
					$idx_tgl = (str_pad($x,2,"0",STR_PAD_LEFT));
				}elseif($type_report == 'weekly'){
					$idx_tgl = $m.'-'.$x;
				}

				$td_poli .= '<td align="center">'.floatval($data_temp['item_obat'][$idx_tgl]['jum_poli']).'</td>';
				$td_emer .= '<td align="center">'.floatval($data_temp['item_obat'][$idx_tgl]['jum_emer']).'</td>';
				$td_inp .= '<td align="center">'.floatval($data_temp['item_obat'][$idx_tgl]['jum_inp']).'</td>';
				$td_langsung .= '<td align="center">'.floatval($data_temp['item_obat'][$idx_tgl]['jum_langsung']).'</td>';
				$sub_tot_td = (	floatval($data_temp['item_obat'][$idx_tgl]['jum_poli']) + 
								floatval($data_temp['item_obat'][$idx_tgl]['jum_emer']) + 
								floatval($data_temp['item_obat'][$idx_tgl]['jum_inp']) + 
								floatval($data_temp['item_obat'][$idx_tgl]['jum_langsung']) );

				$td_subtot .= '<td align="center"><b>'.floatval($sub_tot_td).'</b></td>';
				
				$total_all_td[$x] += floatval($sub_tot_td);
				$sub_tot_td_poli += floatval($data_temp['item_obat'][$idx_tgl]['jum_poli']);
				$sub_tot_td_emer += floatval($data_temp['item_obat'][$idx_tgl]['jum_emer']);
				$sub_tot_td_inp += floatval($data_temp['item_obat'][$idx_tgl]['jum_inp']);
				$sub_tot_td_langsung += floatval($data_temp['item_obat'][$idx_tgl]['jum_langsung']);
				$sub_tot_td_total += floatval($sub_tot_td);
			}
			$td_poli .= '<td align="center"><b>'.floatval($sub_tot_td_poli).'</b></td>';
			$td_emer .= '<td align="center"><b>'.floatval($sub_tot_td_emer).'</b></td>';
			$td_inp .= '<td align="center"><b>'.floatval($sub_tot_td_inp).'</b></td>';
			$td_langsung .= '<td align="center"><b>'.floatval($sub_tot_td_langsung).'</b></td>';
			$td_subtot .= '<td align="center"><b>'.floatval($sub_tot_td_total).'</b></td>';

			$td_poli .= '<td align="center"><b>'.floatval($data_temp_ytd['item_obat']['jum_poli']).'</b></td>';
			$td_emer .= '<td align="center"><b>'.floatval($data_temp_ytd['item_obat']['jum_emer']).'</b></td>';
			$td_inp .= '<td align="center"><b>'.floatval($data_temp_ytd['item_obat']['jum_inp']).'</b></td>';
			$td_langsung .= '<td align="center"><b>'.floatval($data_temp_ytd['item_obat']['jum_langsung']).'</b></td>';
			$td_subtot .= '<td align="center"><b>'.floatval($data_temp_ytd['item_obat']['all']).'</b></td>';

			$total_all_td_asli += $sub_tot_td_total;
			$total_all_td_ytd += $data_temp_ytd['jumlah_r']['all'];

			$total_total += $sub_tot_td_total;
			$tpl->assign(array(
				'TD_IO_POLI'			=> $td_poli,
				'TD_IO_EMER'			=> $td_emer,
				'TD_IO_INP'				=> $td_inp,
				'TD_IO_LANGSUNG'		=> $td_langsung,
				'TD_IO_TOTAL'			=> $td_subtot,
			));
			//E:Item Obat

			//B:Total R/
			$td_poli = $td_emer = $td_inp = $td_langsung = $td_subtot = '';
			$sub_tot_td = $sub_tot_td_total = $sub_tot_td_poli = $sub_tot_td_emer = $sub_tot_td_inp = $sub_tot_td_langsung = 0;
			for($x=1;$x<=$period_akhir;$x++){
				if($type_report == 'daily'){
					$idx_tgl = $y."-".(str_pad($m,2,"0",STR_PAD_LEFT))."-".(str_pad($x,2,"0",STR_PAD_LEFT));
				}elseif($type_report == 'monthly'){
					$idx_tgl = (str_pad($x,2,"0",STR_PAD_LEFT));
				}elseif($type_report == 'weekly'){
					$idx_tgl = $m.'-'.$x;
				}

				$td_poli .= '<td align="center">'.floatval($data_temp['jumlah_r'][$idx_tgl]['jum_poli']).'</td>';
				$td_emer .= '<td align="center">'.floatval($data_temp['jumlah_r'][$idx_tgl]['jum_emer']).'</td>';
				$td_inp .= '<td align="center">'.floatval($data_temp['jumlah_r'][$idx_tgl]['jum_inp']).'</td>';
				$td_langsung .= '<td align="center">'.floatval($data_temp['jumlah_r'][$idx_tgl]['jum_langsung']).'</td>';
				$sub_tot_td = (	floatval($data_temp['jumlah_r'][$idx_tgl]['jum_poli']) + 
								floatval($data_temp['jumlah_r'][$idx_tgl]['jum_emer']) + 
								floatval($data_temp['jumlah_r'][$idx_tgl]['jum_inp']) + 
								floatval($data_temp['jumlah_r'][$idx_tgl]['jum_langsung']) );

				$td_subtot .= '<td align="center"><b>'.floatval($sub_tot_td).'</b></td>';
				
				$total_all_td[$x] += floatval($sub_tot_td);
				$sub_tot_td_poli += floatval($data_temp['jumlah_r'][$idx_tgl]['jum_poli']);
				$sub_tot_td_emer += floatval($data_temp['jumlah_r'][$idx_tgl]['jum_emer']);
				$sub_tot_td_inp += floatval($data_temp['jumlah_r'][$idx_tgl]['jum_inp']);
				$sub_tot_td_langsung += floatval($data_temp['jumlah_r'][$idx_tgl]['jum_langsung']);
				$sub_tot_td_total += floatval($sub_tot_td);
			}
			$td_poli .= '<td align="center"><b>'.floatval($sub_tot_td_poli).'</b></td>';
			$td_emer .= '<td align="center"><b>'.floatval($sub_tot_td_emer).'</b></td>';
			$td_inp .= '<td align="center"><b>'.floatval($sub_tot_td_inp).'</b></td>';
			$td_langsung .= '<td align="center"><b>'.floatval($sub_tot_td_langsung).'</b></td>';
			$td_subtot .= '<td align="center"><b>'.floatval($sub_tot_td_total).'</b></td>';

			$td_poli .= '<td align="center"><b>'.floatval($data_temp_ytd['jumlah_r']['jum_poli']).'</b></td>';
			$td_emer .= '<td align="center"><b>'.floatval($data_temp_ytd['jumlah_r']['jum_emer']).'</b></td>';
			$td_inp .= '<td align="center"><b>'.floatval($data_temp_ytd['jumlah_r']['jum_inp']).'</b></td>';
			$td_langsung .= '<td align="center"><b>'.floatval($data_temp_ytd['jumlah_r']['jum_langsung']).'</b></td>';
			$td_subtot .= '<td align="center"><b>'.floatval($data_temp_ytd['jumlah_r']['all']).'</b></td>';

			$total_all_td_asli += $sub_tot_td_total;
			$total_all_td_ytd += $data_temp_ytd['jumlah_r']['all'];

			$total_total += $sub_tot_td_total;
			$tpl->assign(array(
				'TD_R_POLI'			=> $td_poli,
				'TD_R_EMER'			=> $td_emer,
				'TD_R_INP'				=> $td_inp,
				'TD_R_LANGSUNG'		=> $td_langsung,
				'TD_R_TOTAL'			=> $td_subtot,
			));
			//E:Total R/
			
		} else {
			$tpl->assign('row', '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>');
			$tpl->assign('PREVNEXT', '');
		}
		//Buat yg Paling Bawah
		$td_total = $td_total_all = '';
		if($type_report == 'daily'){
			for($x=1;$x<=$d2;$x++){
				$td_total .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
			}
			$td_total_all .= '<td align="center"><b>'.$total_all_td_asli.'</b></td>';
			$td_total_all .= '<td align="center"><b>'.$total_all_td_ytd.'</b></td>';
		}elseif($type_report == 'weekly'){
			for($x=1;$x<=5;$x++){
				if($d2 < 29 && $x == 5) continue;
				$td_total .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
			}
			$td_total_all .= '<td align="center"><b>'.$total_all_td_asli.'</b></td>';
			$td_total_all .= '<td align="center"><b>'.$total_all_td_ytd.'</b></td>';
		}elseif($type_report == 'monthly'){
			for($x=1;$x<=12;$x++){
				$td_total .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
			}
			$td_total_all .= '<td align="center"><b>'.$total_all_td_asli.'</b></td>';
			$td_total_all .= '<td align="center"><b>'.$total_all_td_ytd.'</b></td>';
		}

		$tpl->assign(array(
			'TD_TOTAL'			=> $td_total,
			'Periode'							=> $base->getlang('Periode'),
			'FIRM'								=> $base->getlang('Penjamin'),
			'Tampil'							=> $base->getlang('Tampil'),
			'Sederhana'							=> $base->getlang('Sederhana'),
			'Sedang'							=> $base->getlang('Sedang'),
			'RAJAL'								=> $base->getlang('Rawat Jalan'),
			'RANAP'								=> $base->getlang('Rawat Inap'),
			'Total'								=> $base->getlang('Total'),
			'Total_uang'						=> $base->getlang('Total Uang'),
			'Tutup'								=> $base->getlang('Tutup'),
			's/d'								=> $base->getlang('s/d'),
			'Canggih'							=> $base->getlang('Canggih'),
			'total_sederhana'					=> $base->getlang(''),
			'total_sedang'						=> $base->getlang(''),
			'total_canggih'						=> $base->getlang(''),
			'Jumlah'							=> $base->getlang('Jumlah'),
			'Jumlah_all'						=> $base->getlang('Total Semua'),
			'Tes'								=> $base->getlang('Tes'),
			'total_rj'							=> $total_rj,
			'total_ri'							=> $total_ri,
			'total_all'							=> $total,
			'total_all_uang'					=> $exc == 't' ? $total_all_uang : $this->format_money($base, $total_all_uang),
			'totall_rj'							=> $totall_rj,
			'totall_ri'							=> $totall_ri,
			'totall_all'						=> $totall,
			'totall_all_uang'					=> $exc == 't' ? $totall_all_uang : $this->format_money($base, $totall_all_uang),
			'TD_TOTAL'							=> $td_total,
			'TD_TOTAL_ALL'							=> $td_total_all,
		));

		$this->tpl = $tpl;
	}
	/*}}}*/

  function sub_stock_transaction_report ($base)/*{{{*/
  {

    set_time_limit(0);
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    //B: use_db_mirror
    $this->_check_use_db_mirror($base);
    if($this->use_db_mirror == 't') {
        $db = $base->db; // simpan state $base->db ke variabel sementara
        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

        $base->dbQuery("set statement_timeout=0"); // no timeout
        $base->dbQuery("set work_mem to '1GB'"); // set work memory
     }
    //E: use_db_mirror
	  
    #if($this->S['userdata']->pid=='1' AND $this->get_var('xls') != 'yes')$base->db->debug = true;
    $tpl = $base->_get_tpl('stok_transaction_report.html');

    $mode = $this->get_var('mode');
    $cari = $this->get_var('search');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $tgl1ori = $this->get_var('tgl1');
    $tgl2ori = $this->get_var('tgl2');
  $kodebrg = trim($this->get_var('kodebrg'));
    $brg = trim($this->get_var('brg'));
    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
  $kode_bentuk = $this->get_var('kode_bentuk');
    $gol = $this->get_var('gol');
    $brg = $this->get_var('brg');
  $from = $this->get_var('from');
  $coaid    = trim($this->get_var('coaid'));
  $mod = $this->get_var('mod');
  $is_aktif = $this->get_var('is_aktif',0);
  $is_konsinyasi = $this->get_var('is_konsinyasi');
  if($from=='apotek'){
    $vmod = "apotek_pharmacy_depot";
  }else{
    if($mod == 'accounting_report_pharmacy')
      $vmod = "accounting_report_pharmacy";
    else
      $vmod = "pharmacy_depot";
  }


    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stock_transaction_report.xls');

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

    //no timeout
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
            FROM mst_otoritas_d b 
            WHERE b.kode_otoritas<>-2 AND b.is_show='t'  ORDER BY lower(b.otoritas_d) ";
    $rs  = $base->dbquery($sql);

    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
    
    if ($mode == '')
    {
      $listxt = $base->getLang('Stok Barang Di Ruangan');
    }
    else
    {
      $listxt = $base->getLang('Stok Barang Expired Di Ruangan');
    }
    
    if ($this->get_var('xls') != 'yes')
    {
        $fungsi =  $base->getLang('Fungsi');
    }
    
    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);
    //cbcoa
  $sqlcoa = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE (coacode LIKE '116%' and allow_post = 't') OR coacode='211200' ORDER BY coacode";
  $coa  = $base->dbquery($sqlcoa);
  $cbcoa  = $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'");
  
  $rsbentuk = $base->dbquery("SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk");

  $nama_gudang = "";
  if($kode_gk!=''){
    $nama_gudang = $base->dbGetone("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = ".$kode_gk) ;
  }

  $rsakt = $base->dbquery("SELECT 'ALL' as nama, '0' as kode 
                          UNION ALL
                          SELECT 'Aktif' as nama, 't'  as kode
                          UNION ALL
                          SELECT 'Non Aktif' as nama,'f' as kode
                          ");
  $show_akt = $rsakt->getMenu2('is_aktif',$is_aktif,false,0,false,'class="textbox"');

  $h1 = $this->get_var('h1','t');
  $rsh1 = $base->dbquery("SELECT 'Yes (paling cepat)','t'");
  $show_h1 = $rsh1->getMenu2('h1',$h1,false,0,false,'class="textbox"');

  
    $tpl->assign(array(
  'Coa Inv'   => $base->getLang("Coa Inventory"),
  'CBCOA'     => $cbcoa,
  'VAKT'      => $show_akt,
          'LIST'           => $listxt,
          'MODE'           => $mode,
          'golongan'       => $base->getLang('Kategori Barang'),
          'gol'       => $base->getLang('Type Barang'),
          'KODE_GOLONGAN'       => $base->getLang('Kode Golongan'),
          'NAMA_GOLONGAN'       => $base->getLang('Golongan'),
          'ruangan'        => $base->getLang('Ruangan'),
          'SEMUA_GDG'      => $base->getLang('Semua'),
          'LIHAT'          => $base->getLang('Lihat'),
          'KODE'           => $base->getLang('Kode Item'),
          'barang'         => $base->getLang('Nama Item'),
          'ITEM'           => $base->getLang('Nama Item'),
          'GOL'            => $base->getLang('Kategori Item'),
          'SAT'            => $base->getLang('Satuan'),
          'AWAL'           => $base->getLang('Mutasi In'),
          'AWALAMOUNT'     => $base->getLang('Mutasi Out'),
          'ADJ'            => $base->getLang('Adj.'),
          'ADJAMOUNT'      => $base->getLang('Adj.<br>Amount'),
          'IN'             => $base->getLang('Transfer'),
          'INAMOUNT'       => $base->getLang('Adjustment'),
          'OUT'            => $base->getLang('Ending Inventory'),
          'OUTAMOUNT'      => $base->getLang('Keluar<br>Amount'),
          'AKHIR'          => $base->getLang('Akhir'),
      'kodebrg'      => $kodebrg,
          'brg'            => $brg,
          'tanggal'        => $base->getLang('Tanggal'),
          'TERSEDIA'       => $base->getLang('Tersedia'),
          'DLM_PESANAN'    => $base->getLang('Dlm Pesanan'),
          'UNIT'           => $base->getLang('Satuan'),
          'EXP'            => $base->getLang('Expired'),
          'MIN'            => $base->getLang('Beginning Inventory'),
      'Material Group'  => $base->getLang('Material Group'),
      'CBMATERIAL'    => $rsbentuk->getMenu2('kode_bentuk',$kode_bentuk,true,false,0,"class='textbox'"), 
          'FUNGSI'         => $fungsi,
          'EXP_TIME'       => $base->getLang('Jenis'),
          'combo_ruangan'  => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox'"),
          'combo_golongan' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox'"),
          'cmbGol' => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox'"),
      'SID'            => MYSID,
      'VMOD'      => $vmod,
      'VFROM'     => $from,
          'tgl1'           => $tgl1,
          'tgl2'           => $tgl2,
          'TITLE'          => $base->getLang("Stock Transaction Report"),
          'KOMODITI'    => $base->getlang('Commodity'),
          'H1'    => $show_h1,
    'VGUDANG'     => ($this->get_var('xls')=='yes')?$nama_gudang:'',
          'SELKONT' => ($is_konsinyasi=='t')?'selected="selected"':'',
          'SELKONF' => ($is_konsinyasi=='f')?'selected="selected"':''
          ));

    $addsqlnya = '';
    $addwhere = '';

    if ($kel_brg != '')
    {
      $addsqlnya .= " AND cc.kel_brg='$kel_brg'";
    }
      
  if($coaid != '') $addsqlnya .= " AND aa.coaid=$coaid ";
  
  if($kodebrg != '')  $addwhere .= " AND lower(cc.kode_brg)=lower('$kodebrg')";
  
  if($brg != '') $addwhere .= " AND lower(cc.nama_brg) LIKE lower('%$brg%')";
  
    if($kode_bentuk != '')
    $addwhere .= " AND cc.kode_benbrg = '".$kode_bentuk."' "; 

  if($gol!="")
  {
      if($gol=="1")
      {
        $addwhere .= " AND cc.is_logistik='t'";
      }
      elseif($gol=="2")
      {
        $addwhere .= " AND cc.is_logistik='f'";
      }
  }   
  
  if($is_aktif != '0') $addsqlnya .= " AND cc.is_aktif='".$is_aktif."'";

      //hack:
      $kode_gk10 = $kode_gk;
      $kode_gk11 = $kode_gk;
    if($kode_gk=='')
    {
      $kode_gk10 = "aa.kode_gk";
      $kode_gk11 = "xx.kode_gk";
    }
    //if($kode_gk!=''){
      $sql = "SELECT cc.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg, cc.kode_golbrg, cc.golongan, komoditi, material,
                  SUM(awal) AS awal, SUM(masuk) AS masuk, SUM(keluar) AS keluar, SUM(adj) AS adj, SUM(volume_akhir) AS volume_akhir
                  ,SUM( coalesce(amount_awal,0)) AS amount_awal, SUM(masuk_amount) AS masuk_amount, SUM(keluar_amount) AS keluar_amount, SUM(adj_amount) AS adj_amount
                  ,SUM(amount) AS amount, SUM(wacc) as wacc, SUM(awal_qty_keseluruhan) as awal_qty_keseluruhan, SUM(awal_amount_keseluruhan) as awal_amount_keseluruhan
     ,SUM(qty_keseluruhan) as qty_keseluruhan, SUM(amount_keseluruhan) as amount_keseluruhan, sum(akhir_amount) as akhir_amount
     ,SUM(in_migrasi_qty) AS in_migrasi_qty ,SUM(in_migrasi_amo) AS in_migrasi_amo
     ,SUM(in_pembelian_qty) AS in_pembelian_qty ,SUM(in_pembelian_amo) AS in_pembelian_amo
     ,SUM(in_patient_qty) AS in_patient_qty ,SUM(in_patient_amo) AS in_patient_amo
     ,SUM(out_sales_qty) AS out_sales_qty ,SUM(out_sales_amo) AS out_sales_amo
     ,SUM(out_ciu_qty) AS out_ciu_qty ,SUM(out_ciu_amo) AS out_ciu_amo
     ,SUM(out_supplier_qty) AS out_supplier_qty ,SUM(out_supplier_amo) AS out_supplier_amo
     ,SUM(in_prod_qty) AS in_prod_qty ,SUM(in_prod_amo) AS in_prod_amo
     ,SUM(out_prod_qty) AS out_prod_qty ,SUM(out_prod_amo) AS out_prod_amo
     ,SUM(transfer_qty) AS transfer_qty ,SUM(transfer_amo) AS transfer_amo
     ,SUM(in_migration_qty) AS in_migration_qty ,SUM(in_migration_amo) AS in_migration_amo
                FROM
                (
          (
            SELECT
                          aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg, cc.kode_golbrg, xx.golongan,ff.keterangan AS komoditi,kk.bentuk AS material,
                            SUM(CASE WHEN (DATE(aa.trans_date) < DATE('$tgl1') AND aa.kode_gk=$kode_gk10) THEN 
                              (aa.vol*bb.isikecil) ELSE 0 END) AS awal,

                            --start
                            SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
                            DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0  AND aa.kode_gk=$kode_gk10) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                            
                            SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0  AND aa.kode_gk=$kode_gk10) THEN 
                                (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,

                            SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')  AND aa.kode_gk=$kode_gk10) THEN 
                                (aa.vol*bb.isikecil) ELSE 0 END) AS adj,

                            (
                SELECT 
                    (SUM(CASE WHEN  xx.kode_gk=$kode_gk11 THEN xx.vol*yy.isikecil ELSE 0 END)
                    *
                    SUM(CASE WHEN xx.debet>0 THEN xx.debet ELSE (-1 * xx.credit) END) / CASE WHEN SUM(xx.vol*yy.isikecil)=0 THEN 1 ELSE SUM(xx.vol*yy.isikecil) END) AS amount
                    ---SUM(xx.debet - xx.credit) / CASE WHEN SUM(xx.vol*yy.isikecil)=0 THEN 1 ELSE SUM(xx.vol*yy.isikecil) END) AS amount

                FROM gl_transdetail xx
                INNER JOIN barang_satuan yy ON (xx.kode_brg=yy.kode_brg AND xx.kode_satuan=yy.kode_satuan)
                INNER JOIN mst_barang zz ON (xx.kode_brg=zz.kode_brg )
                INNER JOIN mst_kel_brg aaa ON (zz.kel_brg=aaa.kel_brg 
                    AND aaa.coa_inv=xx.coaid 
                    AND COALESCE(aaa.is_fixed_asset,'f')='f' $filter_konsinyasi)
                WHERE 1=1
                  AND xx.kode_brg = aa.kode_brg

                  AND DATE(xx.trans_date) < '$tgl1'
                  AND xx.kode_brg IS NOT NULL AND xx.kode_gk IS NOT NULL AND xx.vol IS NOT NULL 
                  AND xx.kode_satuan IS NOT NULL AND xx.reff_date IS NOT NULL
                GROUP BY xx.kode_brg, zz.nama_brg, zz.kel_brg, zz.kode_satuan 
                ORDER BY zz.nama_brg 
                            ) AS amount_awal,


                            --end
                                  
                            SUM(CASE WHEN aa.kode_gk=$kode_gk10 THEN aa.vol*bb.isikecil ELSE 0 END) as volume_akhir,
                            
                            --2ndstart
           SUM(CASE WHEN ((aa.kode_gk=$kode_gk10) AND aa.gttid <> 20 AND aa.gttid <> 53 
        AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND ROUND(aa.vol,4) > 0 ) 
                                THEN (aa.debet- aa.credit) ELSE 0 END) AS masuk_amount,

           SUM(CASE WHEN ((aa.kode_gk=$kode_gk10) AND aa.gttid <> 20 AND aa.gttid <> 53 
        AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND ROUND(aa.vol,4) < 0 ) 
                                THEN (aa.debet- aa.credit) ELSE 0 END) AS keluar_amount,

          SUM(CASE WHEN ((aa.kode_gk=$kode_gk10) AND (aa.gttid = 20 OR aa.gttid = 53) 
                              AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')) 
                    THEN (aa.debet- aa.credit) ELSE 0 END) AS adj_amount,

                            (SUM(CASE WHEN  aa.kode_gk=$kode_gk10 THEN aa.vol*bb.isikecil ELSE 0 END)
                               *
                              SUM(CASE WHEN aa.debet>0 THEN aa.debet ELSE (-1 * aa.credit) END) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 
                              -----SUM(aa.debet-aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 
                                THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS amount
                            --2ndend

          ,SUM(aa.debet- aa.credit) / (CASE WHEN ROUND(SUM(aa.vol*bb.isikecil),4)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS wacc

          ,SUM(aa.debet-aa.credit) as amount_keseluruhan

          ,SUM(aa.vol*bb.isikecil) as qty_keseluruhan

          ,SUM(CASE WHEN date(aa.trans_date) < date('$tgl1') THEN (aa.debet-aa.credit) ELSE 0 END) as awal_amount_keseluruhan

          , SUM(CASE WHEN  date(aa.trans_date) < date('$tgl1') THEN (aa.vol*bb.isikecil) ELSE 0 END) as awal_qty_keseluruhan

         ,SUM(CASE WHEN  aa.kode_gk=$kode_gk10  THEN aa.debet-aa.credit ELSE 0 END) as akhir_amount

                            
                        FROM gl_transdetail aa
                        --JOIN gl_trans ab ON (aa.gltid=ab.gltid /*AND ab.is_posted='t'*/)
                        INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                        INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg 
                            $addwhere)
                        INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg
                            AND ee.coa_inv=aa.coaid
                            AND COALESCE(ee.is_fixed_asset,'f')='f' $filter_konsinyasi)
                        LEFT JOIN mst_golongan xx ON (xx.kode_golongan=cc.kode_golbrg)
            LEFT JOIN mst_lokasi ff ON(cc.kode_lokasi=ff.kode_lokasi)
            LEFT JOIN mst_bentuk kk ON(cc.kode_benbrg=kk.kode_bentuk)
                  
                        WHERE 1=1 
                          
                          AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.kode_satuan IS NOT NULL 
                          AND aa.reff_date IS NOT NULL AND aa.vol IS NOT NULL
                          AND DATE(aa.trans_date) <= date('$tgl2')
                          $addsqlnya
                        GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,  cc.kode_satuan, cc.kode_golbrg, xx.golongan, komoditi, material
                        
                    )
                      
              ) cc
              GROUP BY cc.kode_brg, cc.nama_brg, cc.kel_brg,  cc.kode_satuan, cc.kode_golbrg, cc.golongan, komoditi, material
            ORDER BY cc.nama_brg";
    //}

      if ($h1 == 't') 
      {
        $kode_gk2 = $kode_gk;
        $kode_gk3 = $kode_gk;
        if ($kode_gk == '')
        {
          $kode_gk3 = 'aa.kode_gk';
          $kode_gk2 = 'xx.kode_gk';
        }
        $sql = str_replace('gl_transdetail','inventory_daily', $sql);
        $sql = str_replace('--start','/*', $sql);
        $sql = str_replace('--end',"*/

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.supply_qty ELSE 0 END) AS in_migrasi_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.supply_amo ELSE 0 END) AS in_migrasi_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_pembelian_qty ELSE 0 END) AS in_pembelian_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_pembelian_amo ELSE 0 END) AS in_pembelian_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_patient_qty ELSE 0 END) AS in_patient_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_patient_amo ELSE 0 END) AS in_patient_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_prod_qty ELSE 0 END) AS in_prod_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_prod_amo ELSE 0 END) AS in_prod_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_sales_qty ELSE 0 END) AS out_sales_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_sales_amo ELSE 0 END) AS out_sales_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_ciu_qty ELSE 0 END) AS out_ciu_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_ciu_amo ELSE 0 END) AS out_ciu_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_supplier_qty ELSE 0 END) AS out_supplier_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_supplier_amo ELSE 0 END) AS out_supplier_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_prod_qty ELSE 0 END) AS out_prod_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.out_prod_amo ELSE 0 END) AS out_prod_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.transfer_qty ELSE 0 END) AS transfer_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.transfer_amo ELSE 0 END) AS transfer_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_migration_qty ELSE 0 END) AS in_migration_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.in_migration_amo ELSE 0 END) AS in_migration_amo,

            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.supply_qty ELSE 0 END) AS supply_qty,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.supply_amo ELSE 0 END) AS supply_amo,



            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.masuk ELSE 0 END) AS masuk,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.keluar ELSE 0 END) AS keluar,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.adj ELSE 0 END) AS adj,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.masuk_amount ELSE 0 END) AS masuk_amount,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.keluar_amount ELSE 0 END) AS keluar_amount,
            SUM(CASE WHEN  DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.kode_gk=$kode_gk3 THEN aa.adj_amount ELSE 0 END) AS adj_amount,
                            (
                SELECT
                  /*
                    (SUM(CASE WHEN  xx.kode_gk=$kode_gk2 THEN xx.vol*yy.isikecil ELSE 0 END)
                    *
                    SUM(xx.debcre_aneh) / CASE WHEN SUM(xx.vol*yy.isikecil)=0 THEN 1 ELSE SUM(xx.vol*yy.isikecil) END) AS amount
                  */
                SUM(CASE WHEN  xx.kode_gk=$kode_gk2 THEN xx.debet-xx.credit  ELSE 0 END) AS amount
                FROM inventory_daily xx
                INNER JOIN barang_satuan yy ON (xx.kode_brg=yy.kode_brg AND xx.kode_satuan=yy.kode_satuan)
                INNER JOIN mst_barang zz ON (xx.kode_brg=zz.kode_brg )
                INNER JOIN mst_kel_brg aaa ON (zz.kel_brg=aaa.kel_brg AND aaa.coa_inv=xx.coaid AND COALESCE(aaa.is_fixed_asset,'f')='f' $filter_konsinyasi)
                WHERE 1=1
                  AND xx.kode_brg = aa.kode_brg
                  --AND DATE(xx.trans_date) <= (SELECT date('$tgl2') - interval '1 month')
                  AND DATE(xx.trans_date) < '$tgl1'
                  AND xx.kode_brg IS NOT NULL AND xx.kode_gk IS NOT NULL AND xx.vol IS NOT NULL 
                  AND xx.kode_satuan IS NOT NULL AND xx.reff_date IS NOT NULL
                GROUP BY xx.kode_brg, zz.nama_brg, zz.kel_brg, zz.kode_satuan 
                ORDER BY zz.nama_brg 
                            ) AS amount_awal,

            ", $sql);
        $sql = str_replace('--2ndstart','/*', $sql);
        $sql = str_replace('--2ndend',"*/
                            (SUM(CASE WHEN  aa.kode_gk=$kode_gk3 THEN aa.vol*bb.isikecil ELSE 0 END)
                               *
                             SUM(aa.debcre_aneh) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 
                                THEN 1 ELSE SUM(aa.vol*bb.isikecil) END) AS amount
", $sql);
      }

    if($this->get_var('tampil')=='yes')
    {
      //luki: biar ga 2x query berat ...
        //luki: buat di temporary table spy saat sum() bisa query ke temposrary table
        $base->db->beginTrans();
        /*$sqltmp = "CREATE temporary table my_inventory_tmp AS $sql";
        $base->dbquery($sqltmp);
	$sqlnew = "SELECT * FROM my_inventory_tmp";*/
    }


// echo '<pre>'.$sql.'</pre>';
  //die();

    $base->dbquery("set work_mem to '1GB'");
  
  
    if($this->get_var('tampil')=='yes')
    {
      $p = new TeraNavbar($base);
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    
      if ($this->get_var('xls') == 'yes')
      {
        $rs = $base->dbquery($sql); //ngga ada paging
      }
      else
      {
        $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
      }
      //buat total
      //$rsx = $base->dbquery($sql);
      $base->dbquery("set work_mem to DEFAULT");
    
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

      //$rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        $tpl->Assign('row','<tr><td colspan="12">'.$base->getLang('Data tidak ditemukan !').'</td></tr>');
        $tpl->Assign('TVT','none');
      }
      else
      {
        $tpl->Assign('TVT','');
        while (!$rs->EOF)
        {
          if ($this->get_var('xls') != 'yes' && $kode_gk != '') 
          {   
            $del_ref="<a href=\"\" onclick=\"NewWindow('?mod=medical_depot_stock_detil_trans&cmd=stock_detail_trans&tgl1=".$tgl1ori."&tgl2=".$tgl2ori."&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&".MYSID."','stok_detil_trans','800','600','yes');return false\">[Kartu stok]</a>" ;
          } 
       

          $awal   = $rs->fields['awal'];//$rs_stok->fields['stok_awal'];
          $akhir  = $rs->fields['volume_akhir'];
          if($rs->fields['volume_akhir']==0) $volakhir = 1; else $volakhir = $rs->fields['volume_akhir'];
          $wacc   = $rs->fields['wacc'];//$rs->fields['amount']/$volakhir;//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
              $wacc_awal = $rs->fields['wacc_awal'];
              $wacc_tengah = $rs->fields['wacc_tengah'];
          $awalamount = $rs->fields['amount_awal'];
          $keluaramount   = $rs->fields['keluar_amount'];//$rs->fields['keluar_amount'];//
          $adjamount    = $rs->fields['adj_amount'];
          $amount     = $rs->fields['akhir_amount'];//
          

          if(($rs->fields['masuk'] * 1) + ($rs->fields['keluar'] * 1) + ($rs->fields['adj'] * 1)!=0){
            $wacc_pergerakan = ($rs->fields['amount']-$rs->fields['amount_awal'])/(($rs->fields['masuk'] * 1) + ($rs->fields['keluar'] * 1) + ($rs->fields['adj'] * 1));
            //echo $wacc_pergerakan;
            $masukamount = $wacc_pergerakan * ($rs->fields['masuk'] * 1);
                                   $keluaramount = $wacc_pergerakan * ($rs->fields['keluar'] * 1);
                                   $adjamount = ($wacc_pergerakan * ($rs->fields['adj'] * 1));//+($rs->fields['adj_amount_wac']*1);


          }else {
            $wacc_pergerakan = 0;
            if($awal > 0 ){
              $wac_awal = $awalamount / $awal;
            }else{
              $wac_awal = 0;
            }
            $pergerakan_wac = $amount - $awalamount;
            $masukamount = ($rs->fields['masuk']* $wac_awal)+$pergerakan_wac; 
            $keluaramount = $wac_awal * ($rs->fields['keluar'] * 1);
            $adjamount = $wac_awal * ($rs->fields['adj'] * 1);

            if($pergerakan_wac == 0){
              if($masukamount == 0 && $rs->fields['masuk'] > 0){
                $masukamount = $rs->fields['masuk_amount'];
                $wacnew=$rs->fields['masuk_amount']/$rs->fields['masuk'];
              }

              
              if($adjamount == 0 && $rs->fields['adj'] <> 0){
                                                           $adjamount = $rs->fields['adj_amount'];
                 if($rs->fields['masuk'] > 0) $adjamount = $wacnew*$rs->fields['adj'];
                                                  }
              
              if($keluaramount == 0 && $rs->fields['keluar'] < 0){
                                                          $keluaramount = $rs->fields['keluar_amount'];
                                                          if ($rs->fields['masuk']==abs($rs->fields['keluar'])) {$keluaramount =-1*$masukamount;}
                else 
                {
                  $keluaramount =$wacnew*$rs->fields['keluar'];
                }
                                                  }
              // apabila masuk nol dan ada adjsument untuk pengeluaran 
              if($masukamount == 0 && $rs->fields['keluar'] < 0 && $rs->fields['adj'] > 0){
                                                          $keluaramount = $rs->fields['keluar']*($rs->fields['adj_amount']/$rs->fields['adj']);
                                                  }
    
        
            } 
    
          }
          
          $tpl->assignDynamic('row', array(
          'VKODE'       => $rs->fields['kode_brg'],
          'VITEM'       => $rs->fields['nama_brg'],
          'VGOL'        => $rs->fields['kel_brg'],
              'VKODE_GOLONGAN' => $rs->fields['kode_golbrg'],
              'VNAMA_GOLONGAN' => $rs->fields['golongan'],
          'VSAT'        => $rs->fields['kode_satuan'],
          'VMIN'        => $rs->fields['min_stok'],
          'Q0'          => $rs->fields['in_migrasi_qty'] * 1,
          'V0'  => number_format($rs->fields['in_migrasi_amo'],2,'.',','),
          'Q1'        => $awal*1,
          'V1'  => number_format($awalamount,2,'.',','),
          'Q2'          => $rs->fields['in_pembelian_qty'] * 1,
          'V2'  => number_format($rs->fields['in_pembelian_amo'],2,'.',','),
          'Q3'          => $rs->fields['in_patient_qty'] * 1,
          'V3'  => number_format($rs->fields['in_patient_amo'],2,'.',','),
          'Q4'          => $rs->fields['in_prod_qty'] * 1,
          'V4'  => number_format($rs->fields['in_prod_amo'],2,'.',','),
          'Q5'          => $rs->fields['out_sales_qty'] * 1,
          'V5'  => number_format($rs->fields['out_sales_amo'],2,'.',','),
          'Q6'          => $rs->fields['out_ciu_qty'] * 1,
          'V6'  => number_format($rs->fields['out_ciu_amo'],2,'.',','),
          'Q7'          => $rs->fields['out_supplier_qty'] * 1,
          'V7'  => number_format($rs->fields['out_supplier_amo'],2,'.',','),
          'Q8'          => $rs->fields['out_prod_qty'] * 1,
          'V8'  => number_format($rs->fields['out_prod_amo'],2,'.',','),
          'Q9'          => ($rs->fields['transfer_qty']+$rs->fields['in_migration_qty']+$rs->fields['supply_qty']) * 1,
          'V9'  => number_format($rs->fields['transfer_amo']+$rs->fields['in_migration_amo']+$rs->fields['supply_amo'],2,'.',','),
          'Q10'          => $rs->fields['adj'] * 1,
          //'V10'  => number_format($adjamount,2,'.',','),
          'V10'  => number_format($rs->fields['adj_amount'],2,'.',','),
          'Q11'          => $akhir * 1,
          'V11'  => number_format($amount,2,'.',','),

          'VIN'         => $rs->fields['masuk'] * 1,
          'VINAMOUNT'   => number_format($masukamount,2,'.',','),
          'VOUT'        => $rs->fields['keluar'] * 1,
          'VOUTAMOUNT'  => number_format($keluaramount,2,'.',','),
          'VADJ'        => $rs->fields['adj'] * 1,
          'VADJAMOUNT'  => number_format($adjamount,2,'.',','),
          'VAKHIR'      => $akhir * 1,
          'VWACC'       => number_format($wacc,2,'.',','),
          'VAMOUNT'     => number_format($amount,2,'.',','),
          //'VAMOUNT'             => number_format($rs->fields['akhir_amount'],2,'.',','),
          'DEL_BUTT'    => $del,
          'VFUNGSI'     => $del_ref,
          'VKOMODITI'   => $rs->fields['komoditi'],
          'VMATERIAL' => $rs->fields['material'],
          ));
        
          $tpl->parseConcatDynamic('row');
          $amountseluruh +=$amount;
          $rs->moveNext();
        }
        //ngitung total
        //ngitung total
        $TVAWALAMOUNT = $TVINAMOUNT = $TVOUTAMOUNT =  $TVADJAMOUNT = $TVAMOUNT = 0;
        $sqlc = "SELECT SUM(x.amount_awal) as tvawalamount,
              SUM(x.masuk_amount) as tvinamount,
              SUM(x.keluar_amount) as tvoutamount, 
              SUM(x.adj_amount) as tvadjamount, 
              SUM(x.amount) as tvamount,
              SUM(x.awal) as allawal,
              SUM(x.masuk) as allmasuk,
                                SUM(x.keluar) as allkeluar,
                                SUM(x.adj) as alladj
           FROM (".$sql.") x ";
        //echo "<pre>$sqlc</pre>";
        $rsx = $base->dbquery($sqlc);
        $TVAWALAMOUNT = $rsx->fields['tvawalamount'];
        $TVINAMOUNT   = $rsx->fields['tvinamount'];
        $TVOUTAMOUNT  = $rsx->fields['tvoutamount'];
        $TVADJAMOUNT  = $rsx->fields['tvadjamount'];
        $TVAMOUNT     = $rsx->fields['tvamount'];

        if(($rsx->fields['allmasuk'] * 1) + ($rsx->fields['allkeluar'] * 1) + ($rsx->fields['alladj'] * 1)!=0){
          $wacc_pergerakan_all = ($rsx->fields['tvamount']-$rsx->fields['tvawalamount'])/(($rsx->fields['allmasuk'] * 1) + ($rsx->fields['allkeluar'] * 1) + ($rsx->fields['alladj'] * 1));
          $TVINAMOUNT = $wacc_pergerakan_all * $rsx->fields['allmasuk'];
                          $TVOUTAMOUNT = $wacc_pergerakan_all * $rsx->fields['allkeluar'];
                          $TVADJAMOUNT  = $wacc_pergerakan_all * $rsx->fields['alladj'];
        } 

        else {
          $wacc_pergerakan_all = 0;
          if($rsx->fields['allawal'] > 0){
            $wac_all_awal = $rsx->fields['tvawalamount'] / $rsx->fields['allawal'];
          }else{
            $wac_all_awal = 0;
          }
          $pergerakan_all_wac = $rsx->fields['tvamount'] - $rsx->fields['tvawalamount'];
          $TVINAMOUNT = ($rsx->fields['allmasuk']*$wac_all_awal) + $pergerakan_all_wac ;
          $TVOUTAMOUNT = $wac_all_awal  * ($rsx->fields['allkeluar'] * 1);
          $TVADJAMOUNT  = $wac_all_awal * ($rsx->fields['alladj'] * 1);
        }

        /*$TVINAMOUNT = $wacc_pergerakan_all * $rsx->fields['allmasuk'];
        $TVOUTAMOUNT = $wacc_pergerakan_all * $rsx->fields['allkeluar'];
        $TVADJAMOUNT  = $wacc_pergerakan_all * $rsx->fields['alladj'];*/

        $tpl->assign(array(
        'TVAWALAMOUNT'  => number_format($TVAWALAMOUNT,2,'.',','),
        'TVINAMOUNT'    => number_format($TVINAMOUNT,2,'.',','),
        'TVOUTAMOUNT'   => number_format($TVOUTAMOUNT,2,'.',','),
        'TVADJAMOUNT'   => number_format($TVADJAMOUNT,2,'.',','),
        //'TVAMOUNT'    => number_format($TVAMOUNT,2,'.',','),
        'TVAMOUNT'      => number_format($amountseluruh,2,'.',','),
        ));
        
      }


      $base->db->rollbackTrans();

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
    }
    else
    {
        $tpl->assign(array('row'=>'<tr><td colspan="12">&nbsp</td></tr>','PREVNEXT'=>''));
        $tpl->Assign('TVT','none');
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

  	function sub_list_not_billed ($base) /*{{{*/
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$dp = new dateparse;
    	$kode_gk = $this->get_var('kode_gk');
		$hcid = $this->get_var('hcid');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    	$brg = $this->get_var('brg', '');
		$kode_brg = $this->get_var('kodebrg', '');
    	$no_rm = str_replace('-', '', $this->get_var('no_rm', ''));
		$nama_pasien = $this->get_var('nama_pasien', '');
		$tampil = $this->get_var('tampil', '');
		$gol = $this->get_var('gol');
		$kat = $this->get_var('kat');
		$no_reg = $this->get_var('no_reg');
		$ifirm_id = $this->get_var('ifirm_id');
		$tipe = $this->get_var('tipe');
		$mod = $this->get_var('mod', 'report_notbill');

    	//XLS ATAU HTML ?
    	if ($this->get_var('xls') == 'yes') {
      		if($tipe == ''){
						header('Content-Disposition: attachment; filename=Laporan_billed_and_not_billed.'.xls);
      		}else{
      			if($tipe == 't'){
      				header('Content-Disposition: attachment; filename=Laporan_not_billed.'.xls);
      			}else{
      				header('Content-Disposition: attachment; filename=Laporan_billed.'.xls);
      			}
      		}
			if($mod=='room_depot_noheader'){
				$tpl = $base->_get_tpl('list_resep_not_bill_print_depo.html');
			}
			else{
				$tpl = $base->_get_tpl('list_resep_not_bill_print.html');
			}


			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
		} else if ($this->get_var('print') == 'yes'){
			if($mod=='room_depot_noheader'){
                                $tpl = $base->_get_tpl('list_resep_not_bill_print_depo.html');
                        }
                        else{
                                $tpl = $base->_get_tpl('list_resep_not_bill_print.html');
                        }

			//$tpl = $base->_get_tpl('list_resep_not_bill_print.html');
		}
		else{
			$tpl = $base->_get_tpl('list_resep_not_bill.html');
		}

		$tpl->defineDynamicBlock(array('row', 'print'));

		if ($this->get_var('xls') == 'yes')
			$tpl->assign('print', '');

		$sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang
				FROM mst_otoritas_d b 
				WHERE b.kode_otoritas IN(1, 2, 5, 6)
				ORDER BY nama_ruang";
		$rs_gudang = $base->dbQuery($sql);

		$sql = "SELECT class_name, hcid FROM hotel_class ORDER BY hcid";
		$rst = $base->dbQuery($sql);

		$sql_kat_barang = "SELECT DISTINCT kel_brg AS name, kel_brg AS id FROM mst_kel_brg ORDER BY kel_brg";
		$rs_kat_barang = $base->dbQuery($sql_kat_barang);
		$comb_kat = $rs_kat_barang->getMenu2('kat', $kat, true, 0, true, 'class="textbox"');

		$rst = $base->dbQuery("SELECT 'OBAT BILL','f' UNION ALL SELECT 'OBAT NOT BILL','t'");
		$cbtipe = $rst->getMenu2('tipe', $tipe, true, 0, true, 'class="textbox" id="tipe"');

		$addsql = "";
		if ($brg != '')
			$addsql .= " AND lower(d.nama_barang) like '%".strtolower($brg)."%'";

		if ($kode_brg != '')
			$addsql .= " AND lower(d.kode_brg) like '%".strtolower($kode_brg)."%'";

    	if ($no_rm != '')
    		$addsql .= " AND b.pid=".$no_rm;

		if ($nama_pasien != '')
			$addsql .= " AND lower(a.nama_pasien) like '%".strtolower($nama_pasien)."%'";

		if ($kode_gk != '')
			$addsql .= " AND a.kode_gk = ".$kode_gk;

		if ($no_reg != '')
			$addsql .= " AND b.no_reg = '".$no_reg."'";

		if ($ifirm_id != '')
			$addsql .= " AND COALESCE(b.ifirm_id, 0) = ".$ifirm_id;

		if ($tipe) 
			$addsql .= " AND a.not_billed = '$tipe' ";
		

		($kat != '') ? $addsqlkel = " AND j.kel_brg = '".$kat."'" : $addsqlkel = "";


		$sql = "SELECT
    TO_CHAR(a.tanggal, 'DD Mon YYYY') AS tanggal,
    d.kode_brg,
    d.nama_barang,
    d.kode_satuan,
    d.harga_satuan,
    d.banyak::INTEGER,
    d.harga_satuan * d.banyak::INTEGER AS total,
    b.pid,
    p.name_real || ' ' || COALESCE(p.name_marga, '') AS name_real,
    dep.name_formal,
    p.sex,
    a.no_resep,
    c.otoritas_d,
    get_name(a.create_id) AS user,
    b.current_dept_nr,
    b.no_reg,
    j.kel_brg,
    CASE
        WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'UMUM'
        ELSE k.ifirm_name
    END AS penjamin,
    a.not_billed,
    h.is_confirmed
FROM transaksi a
JOIN regpatient b ON b.regpid = a.noreg
JOIN mst_otoritas_d c ON c.kode_otoritas_d = a.kode_gk
JOIN transaksi_d d ON d.kode_trans = a.kode_trans
JOIN mst_barang i ON i.kode_brg = d.kode_brg
JOIN mst_kel_brg j ON j.kel_brg = i.kel_brg
LEFT JOIN person p ON p.pid = b.pid
LEFT JOIN department dep ON dep.did = b.current_dept_nr
LEFT JOIN insurance_firm k ON k.ifirm_id = b.ifirm_id
LEFT JOIN (
    SELECT DISTINCT ON (g.kode_trans)
        g.kode_trans,
        f.is_confirmed
    FROM bill_patient_row f
    JOIN transaksi_d g ON f.bill_id = g.kode_trans_d
    JOIN transaksi x ON g.kode_trans = x.kode_trans
    WHERE
        f.is_confirmed = 't'
        AND f.bphid IN (16, 40)
        AND x.tanggal >= '{$tgl1}'::date
        AND x.tanggal < ('{$tgl2}'::date + INTERVAL '1 day')
) h ON h.kode_trans = a.kode_trans
WHERE
    c.kode_otoritas = '2'
    AND c.is_apotek = '0'
    AND a.tanggal >= '{$tgl1}'::date
    AND a.tanggal < ('{$tgl2}'::date + INTERVAL '1 day')
    $addsql
    $addsqlkel
ORDER BY
    a.tanggal DESC,
    b.pid,
    b.current_dept_nr
";
		if ($this->get_var('xls') == "yes") {
			$rsn = $rs = $base->dbQuery($sql);
		} else {
			// $rss = $base->db->Execute($sql);
			// $count_row = $rss->RecordCount();
			$p = new TeraNavbar($base);
//			$p->show_page_num=false;

			$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$rsn = $base->dbQuery($sql);
			$count_row = $rsn->RecordCount();

			$l = "";
			$links = $p->getlinks("all", "on");
			if ($count_row > $base->kcfg['maxnum']) {
		  	for ($y = 0; $y < count($links); $y++)
			  	$l .= $links[$y] ."&nbsp;&nbsp;";

				$tpl->assign('PREVNEXT', $l);
			} else {
		  	$tpl->assign('PREVNEXT', '');
			}
		}

		$no = ($this->get_var('row', 0) * ($base->kcfg['maxnum']));
		$total_resep = $subtotal = 0;

		if ($rs->EOF)
			$tpl->Assign('row', '<tr><td colspan="15" align="center">Tidak ada data</td></tr>');

		while (!$rs->EOF) {
			$sex = ($rs->fields['sex'] == 'm' ) ? 'L' : 'P';

			$tpl->assignDynamic('row', array(
				'VNO'			=> ++$no,
				'VTANGGAL'		=> $rs->fields['tanggal'],
				'VKODE'			=> $rs->fields['kode_brg'],
				'VNAMA_BRG'		=> $rs->fields['nama_barang'],
				'VSATUAN'		=> $rs->fields['kode_satuan'],
				'VJUMLAH'		=> $rs->fields['banyak'],
				'VHARGA'		=> ($this->get_var('xls') == "yes") ? ($rs->fields['harga_satuan'] * $rs->fields['banyak']) : $this->format_money($base, $rs->fields['harga_satuan'] * $rs->fields['banyak']),
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN'		=> $rs->fields['name_real'],
				'VTIPE'		=> $rs->fields['not_billed'] == 't' ? 'BHP NOTBILL' : 'BHP BILL' ,
				'VUNIT'			=> $rs->fields['name_formal'],
				'VFIRM'			=> $rs->fields['penjamin'],
				'VNO_RESEP'		=> $rs->fields['no_resep'],
				'VGUDANG'		=> $rs->fields['otoritas_d'],
				'VUSER'			=> $rs->fields['user'],
				'VNOREG'		=> $rs->fields['no_reg'],
				'VKATEGORI'		=> $rs->fields['kel_brg'],
				'VWACC'     => ($this->get_var('xls') == "yes") ?$rs->fields['wacc'] : number_format($rs->fields['wacc'],0,',','.'),
			));

			if ($no_resep_temp != $rs->fields['no_resep'])
				$total_resep += 1;

			$no_resep_temp = $rs->fields['no_resep'];
			$subtotal += $rs->fields['total'];
			$tot_wacc += $rs->fields['wacc'];

			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		if ($mod=='room_depot') {
			$allhargatotal = $tot_allpage_wacc = "SELECT 0";
		} else {
			$allhargatotal = "SELECT SUM(xyz.total) AS sub_total FROM ($sql) xyz";
					$tot_allpage_wacc = "SELECT SUM(0) AS sub_total FROM ($sql) xx";
		}

		$url_search = "";
		$url_search .= 'printnew.php?mod=pharmacy_depot_nh&cmd=list_not_billed&xls=yes';
		$url_search .= '&tgl1='.$tgl1.'&tgl2='.$tgl2.'&kode_gk='.$kode_gk;
		$url_search .= '&kode_brg='.$kode_brg.'&brg='.$brg;
		$url_search .= '&no_rm='.$no_rm.'&nama_pasien='.$nama_pasien;
		$url_search .= '&kat='.$kat.'&no_reg='.$no_reg.'&'.MYSID;
		
		$sql_firm = "(SELECT 'UMUM' AS ifirm_name, 0 AS ifirm_id)
                  UNION
                  (SELECT a.ifirm_name, a.ifirm_id
                  FROM insurance_firm a, firm_type b
                  WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.is_penjamin = 't' AND a.ftid = b.ftid
                    AND a.end_date > NOW() AND a.status_aktif = 't'
                    ORDER BY LOWER(a.ifirm_name))
		  ORDER BY ifirm_name";
    $rs_firm = $base->dbQuery($sql_firm);
    $comb_firm = $rs_firm->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');

		$tpl->assign(array(
		'CMBFIRM'         => $comb_firm,
		'cbtipe'         => $cbtipe,
       'TITLE'			=> $tipe == '' ? $base->getLang('Laporan Obat Billed & Not Billed') . "  ".$nmgudang : ($tipe == 't' ? $base->getLang('Laporan Obat Not Billed') . "  ".$nmgudang : $base->getLang('Laporan Obat Billed') . "  ".$nmgudang),
		   'tgl1'        	=> $tgl1,
           'tgl2'        	=> $tgl2,
		   'tanggal'		=> $base->getLang('Periode Tanggal'),
		   'RM'				=> $base->getLang('NO. RM'),
		   'nama_pasien'	=> $nama_pasien,
		   'ruangan'		=> $base->getLang('Ruangan'),
		   'barang'			=> $base->getLang('Nama Barang'),
		   'gudang'			=> $base->getLang('Gudang'),
		   'combo_gudang'  	=> $rs_gudang->getMenu2('kode_gk', $kode_gk, true, false, 0, "class='textbox' id='kode_gk'"),
		   'combo_ruangan'	=> $rst->getMenu2('hotel_class', $hcid, true, false, 0, "class='textbox' id='hcid'"),
		   'NO'				=> $base->getLang('NO'),
		   'TGLTRANS'		=> $base->getLang('TANGGAL TRANSAKSI'),
		   'KODE'			=> $base->getLang('KODE BARANG'),
		   'KODE BRG'		=> $base->getLang('Kode Barang'),
		   'NO RM'			=> $base->getLang('No Rekam Medis'),
		   'no_rm'			=> $no_rm,
		   'brg'			=> $brg,
		   'kodebrg'		=> $kode_brg,
		   'SAT'			=> $base->getLang('SATUAN BARANG'),
		   'TANGGAL'		=> $base->getLang('Tanggal'),
		   'PASIEN'			=> $base->getLang('Nama'),
		   'NAMA_BRG'		=> $base->getLang('Nama Barang'),
		   'HARGA'			=> $base->getLang('Harga'),
		   'SATUAN'			=> $base->getLang('Satuan'),
		   'NO_RESEP'		=> $base->getLang('No. Resep'),
		   'GUDANG'			=> $base->getLang('Gudang'),
		   'USER'			=> $base->getLang('User'),
		   'UNIT'			=> $base->getLang('Department'),
		   'ITEM'			=> $base->getLang('NAMA BARANG'),
		   'JUMLAH'			=> $base->getLang('QTY'),
		   'VSUB_TOTAL'		=> ($this->get_var('xls') != "yes") ? $this->format_money($base, $base->dbGetOne($allhargatotal)) : $subtotal,
		   'VTOT_RESEP'		=> $total_resep,
		  	'R'				=> ($this->get_var('xls') != "yes") ? 'Total R/ Di Halaman Ini : ':'Total R/ : ',
		  	'SID'			=> MYSID,
		  	'MOD'			=> $mod,
		  	'CMBGOL'		=> $comb_kat,
		  	'KATEGORI'		=> $base->getlang('Kategori Barang'),
		  	'REG'			=> $base->getlang('No. Reg'),
		  	'NOREG'			=> $no_reg,
		  	'URL_SEARCH'	=> $url_search,
			'VSUB_TOTAL_WACC'  => ($this->get_var('xls') != "yes") ? $this->format_money($base, $base->dbGetOne($tot_allpage_wacc)) : $tot_wacc,
			'DISP_HARGA'	=> $mod=='room_depot' ? 'none' : '',		
			'MOD_PRINT'	=> $mod=='room_depot' ? 'room_depot_noheader' : 'pharmacy_depot_nh',
		));

        $this->tpl = $tpl;
    }

	function sub_report_penggunaan_reuse ($base) /*{{{*/
	{
		$dp = new dateparse;
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$kode_brg = $this->get_var('kodebrg', '');
		$kode_reuse = $this->get_var('kode_reuse', '');
    	$no_rm = str_replace('-', '', $this->get_var('no_rm', ''));
		$nama_pasien = $this->get_var('nama_pasien', '');
		$tampil = $this->get_var('tampil', '');
		$no_reg = $this->get_var('no_reg');
		$ifirm_id = $this->get_var('ifirm_id');

    	//XLS ATAU HTML ?
    		if ($this->get_var('xls') == 'yes') {	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_penggunaan_reuse.'.xls);
      		
			$tpl = $base->_get_tpl('report_penggunaan_reuse_print.html');

			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
		} else if ($this->get_var('print') == 'yes'){
			$tpl = $base->_get_tpl('report_penggunaan_reuse_print.html');
		}
		else{
			$tpl = $base->_get_tpl('report_penggunaan_reuse.html');
		}

		$tpl->defineDynamicBlock(array('row', 'print'));

		if ($this->get_var('xls') == 'yes')
			$tpl->assign('print', '');

		$addsql = "";
		if ($kode_reuse != '')
			$addsql .= " AND lower(b.kode_reuse) like '%".strtolower($kode_reuse)."%'";

		if ($kode_brg != '')
			$addsql .= " AND lower(b.kode_brg) like '%".strtolower($kode_brg)."%'";

    	if ($no_rm != '')
    		$addsql .= " AND c.pid=".$no_rm;

		if ($nama_pasien != '')
			$addsql .= " AND lower(a.nama_pasien) like '%".strtolower($nama_pasien)."%'";

		if ($no_reg != '')
			$addsql .= " AND c.no_reg = '".$no_reg."'";

		if ($ifirm_id != '')
			$addsql .= " AND COALESCE(c.ifirm_id, 0) = ".$ifirm_id;

		$sql = "SELECT TO_CHAR(a.tanggal, 'DD Mon YYYY') as tanggal, b.kode_trans_d, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE f.name_real END) as nama_pasien,
                           c.pid, b.kode_brg, b.nama_barang, a.no_resep, COALESCE(b.kode_reuse, '-') as kode_reuse,
                           (CASE WHEN c.is_inpatient IS TRUE THEN h.class_name||','||h.room_prefix||h.room_nr||','||h.bed_prefix||h.bed_nr ELSE g.name_short END) as poli,
                           c.no_reg, b.banyak, d.limit_reuse,
                           COALESCE(j.ifirm_name, 'Umum') as penjamin, get_name(a.create_id) as user_create,
                            ROW_NUMBER() OVER (
                                PARTITION BY b.kode_reuse
                                ORDER BY a.tanggal ASC, a.kode_trans ASC
                            ) AS jumlah_reuse
                    FROM transaksi a
                    JOIN transaksi_d b ON a.kode_trans = b.kode_trans
                    JOIN regpatient c ON a.noreg = c.regpid
                    JOIN mst_barang d ON b.kode_brg = d.kode_brg
                    LEFT JOIN person f ON c.pid = f.pid
                    LEFT JOIN department g ON c.current_dept_nr = g.did
                    LEFT JOIN vhotel_allbed h ON c.current_bed_nr = h.hbid
                    LEFT JOIN insurance_firm j ON c.ifirm_id = j.ifirm_id
                    WHERE DATE(a.tanggal) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."')
                    $addsql
                    AND b.kode_reuse <> ''
                    AND b.is_reuse IS TRUE
                    AND a.not_billed = 'f'
                    ORDER BY a.tanggal ASC";

		if ($this->get_var('xls') == "yes") {
			$rsn = $rs = $base->dbQuery($sql);
		} else {
			// $rss = $base->db->Execute($sql);
			// $count_row = $rss->RecordCount();
			$p = new TeraNavbar($base);
//			$p->show_page_num=false;

			$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$rsn = $base->dbQuery($sql);
			$count_row = $rsn->RecordCount();

			$l = "";
			$links = $p->getlinks("all", "on");
			if ($count_row > $base->kcfg['maxnum']) {
		  	for ($y = 0; $y < count($links); $y++)
			  	$l .= $links[$y] ."&nbsp;&nbsp;";

				$tpl->assign('PREVNEXT', $l);
			} else {
		  	$tpl->assign('PREVNEXT', '');
			}
		}

		$no = ($this->get_var('row', 0) * ($base->kcfg['maxnum']));
		$total_resep = $subtotal = 0;

		if ($rs->EOF)
			$tpl->Assign('row', '<tr><td colspan="15" align="center">Tidak ada data</td></tr>');

		while (!$rs->EOF) {
			$sex = ($rs->fields['sex'] == 'm' ) ? 'L' : 'P';

			$tpl->assignDynamic('row', array(
				'VNO'			=> ++$no,
				'VTANGGAL'		=> $rs->fields['tanggal'],
				'VKODE'			=> $rs->fields['kode_brg'],
				'VNAMA_BRG'		=> $rs->fields['nama_barang'],
				'VSATUAN'		=> $rs->fields['kode_satuan'],
				'VJUMLAH'		=> $rs->fields['banyak'],
				'VKODE_REUSE'   => $rs->fields['kode_reuse'],
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN'		=> $rs->fields['nama_pasien'],
				'VUNIT'			=> $rs->fields['poli'],
				'VFIRM'			=> $rs->fields['penjamin'],
				'VNO_RESEP'		=> $rs->fields['no_resep'],
				'VUSER'			=> $rs->fields['user'],
				'VNOREG'		=> $rs->fields['no_reg'],
				'VLIMIT_REUSE'  => $rs->fields['limit_reuse'],
				'VJML_REUSE'	=> $rs->fields['jumlah_reuse'],
				'VPENJAMIN'		=> $rs->fields['penjamin'],
				'VUSER'			=> $rs->fields['user_create']
			));

			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$sql_firm = "(SELECT 'UMUM' AS ifirm_name, 0 AS ifirm_id)
                  UNION
                  (SELECT a.ifirm_name, a.ifirm_id
                  FROM insurance_firm a, firm_type b
                  WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.is_penjamin = 't' AND a.ftid = b.ftid
                    AND a.end_date > NOW() AND a.status_aktif = 't'
                    ORDER BY LOWER(a.ifirm_name))
		  ORDER BY ifirm_name";
		$rs_firm = $base->dbQuery($sql_firm);
		$comb_firm = $rs_firm->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');

		$tpl->assign(array(
			'CMBFIRM'   	=> $comb_firm,
		   'tgl1'        	=> $tgl1,
           'tgl2'        	=> $tgl2,
		   'nama_pasien'	=> $nama_pasien,
		   'no_rm'			=> $no_rm,
		   'brg'			=> $brg,
		   'kodebrg'		=> $kode_brg,
		   'kode_reuse'		=> $kode_reuse,
		  	'SID'			=> MYSID,
		  	'MOD'			=> $mod,
		  	'REG'			=> $base->getlang('No. Reg'),
		  	'NOREG'			=> $no_reg,
			'MOD_PRINT'	=> $mod=='room_depot' ? 'room_depot_noheader' : 'pharmacy_depot_nh',
		));

        $this->tpl = $tpl;
    }

	function sub_report_stok_reuse ($base) /*{{{*/
	{
		//if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$dp = new dateparse;
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$kode_brg = $this->get_var('kodebrg', '');
		$kode_reuse = $this->get_var('kode_reuse', '');
		$nama_barang = $this->get_var('nama_barang', '');
		$tampil = $this->get_var('tampil', '');
		$status_reuse = $this->get_var('status', 1, 'txt');

    		//XLS ATAU HTML ?
	    	if ($this->get_var('xls') == 'yes') {	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_stok_reuse.'.xls);
      		
			$tpl = $base->_get_tpl('report_stok_reuse_print.html');

			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
		} else if ($this->get_var('print') == 'yes'){
			$tpl = $base->_get_tpl('report_stok_reuse_print.html');
		}
		else{
			$tpl = $base->_get_tpl('report_stok_reuse.html');
		}

		$tpl->defineDynamicBlock(array('row', 'print'));

		$sql = "SELECT 'ALL' as status, 0 as id
			UNION ALL
			SELECT 'Active' as status, 1 as id
			UNION ALL
			SELECT 'Ditolak' as status, 2 as id
			UNION ALL
			SELECT 'Sedang Digunakan' as status, 3 as id
			UNION ALL
			SELECT 'Habis' as status, 4 as id
			UNION ALL
			SELECT 'Dihanguskan' as status, 5 as id";
		$status = $base->dbquery($sql);
	

		if ($this->get_var('xls') == 'yes')
			$tpl->assign('print', '');

		$addsql = "";
		if ($kode_reuse != '')
			$addsql .= " AND lower(a.kode_reuse) like '%".strtolower($kode_reuse)."%'";

		if ($kode_brg != '')
			$addsql .= " AND lower(a.kode_brg) like '%".strtolower($kode_brg)."%'";

		if ($nama_barang != '')
			$addsql .= " AND lower(a.nama_brg) like '%".strtolower($nama_barang)."%'";

		if($status_reuse != '' AND $status_reuse != 0)
			$addsql .= " AND a.status = '$status_reuse'";

		$sql = "SELECT a.kode_brg, b.nama_brg, a.kode_reuse, b.limit_reuse, a.status, 
				COALESCE(td2_agg.jumlah_reuse, 0) AS jumlah_reuse, d.name_formal, i.otoritas_d as gudang
			FROM reuse_brg a
			JOIN mst_barang b ON a.kode_brg = b.kode_brg
			LEFT JOIN transaksi_d td ON td.kode_trans_d = a.kode_trans_d
			LEFT JOIN transaksi t ON t.kode_trans = td.kode_trans
			LEFT JOIN regpatient rp ON t.noreg = rp.regpid
			LEFT JOIN department d ON rp.current_dept_nr = d.did
			LEFT JOIN LATERAL (
			    SELECT COUNT(kode_trans) AS jumlah_reuse
			    FROM transaksi_d td2
			    WHERE td2.kode_reuse = a.kode_reuse
			) td2_agg ON true	
			left join mst_otoritas_d i on t.kode_gk = i.kode_otoritas_d
			WHERE 1=1 $addsql
			GROUP BY a.kode_brg, b.nama_brg, a.kode_reuse, b.limit_reuse, a.status, d.name_formal, i.otoritas_d, td2_agg.jumlah_reuse";			

		if ($this->get_var('xls') == "yes") {
			$rsn = $rs = $base->dbQuery($sql);
		} else {
			$p = new TeraNavbar($base);

			$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$rsn = $base->dbQuery($sql);
			$count_row = $rsn->RecordCount();

			$l = "";
			$links = $p->getlinks("all", "on");
			if ($count_row > $base->kcfg['maxnum']) {
		  	for ($y = 0; $y < count($links); $y++)
			  	$l .= $links[$y] ."&nbsp;&nbsp;";

				$tpl->assign('PREVNEXT', $l);
			} else {
		  	$tpl->assign('PREVNEXT', '');
			}
		}

		$no = ($this->get_var('row', 0) * ($base->kcfg['maxnum']));
		$total_resep = $subtotal = 0;

		if ($rs->EOF)
			$tpl->Assign('row', '<tr><td colspan="15" align="center">Tidak ada data</td></tr>');

		while (!$rs->EOF) {
			switch($rs->fields['status']){
				case '0':
						$stats = 'Belum Dikonfirmasi';
						break;
				case '1':
						$stats = 'Active';
						break;
				case '2':
						$stats = 'Ditolak';
						break;
				case '3':
						$stats = 'Sedang digunakan';
						break;
				case '4':
						$stats = 'Habis';
						break;
				case '5': 
						$stats = 'Dihanguskan';
						break;
				default:
						$stats = 'Active';
						break;
			}

			$sisa = floatval($rs->fields['limit_reuse']) - floatval($rs->fields['jumlah_reuse']);

			$tpl->assignDynamic('row', array(
				'VNO'           => ++$no,
				'VKODE'         => $rs->fields['kode_brg'],
				'VNAMA_BRG'     => $rs->fields['nama_brg'],
				'VKODE_REUSE'   => $rs->fields['kode_reuse'],
				'VLIMIT_REUSE'  => $rs->fields['limit_reuse'],
				'VJML_REUSE'    => $rs->fields['jumlah_reuse'],
				'VSISA'			=> $sisa,
				'VDEPT'         => $rs->fields['name_formal'],
				'VGUDANG'         => $rs->fields['gudang'],
				'VSTATS'        => $stats
			));


			if ($no_resep_temp != $rs->fields['no_resep'])
				$total_resep += 1;

			$no_resep_temp = $rs->fields['no_resep'];
			$subtotal += $rs->fields['total'];
			$tot_wacc += $rs->fields['wacc'];

			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$tpl->assign(array(
       		'TITLE'			=> $base->getLang('List Stok Reuse'),
			'RM'			=> $base->getLang('NO. RM'),
			'nama_pasien'	=> $nama_pasien,
			'barang'		=> $base->getLang('Nama Barang'),
			'NO'			=> $base->getLang('NO'),
			'no_rm'			=> $no_rm,
			'brg'			=> $brg,
			'kodebrg'		=> $kode_brg,
			'kode_reuse'	=> $kode_reuse,
			'nama_barang'	=> $nama_barang,
			'NAMA_BRG'		=> $base->getLang('Nama Barang'),
			'ITEM'			=> $base->getLang('NAMA BARANG'),
			'JUMLAH'		=> $base->getLang('QTY'),
			'CBSTAT'		=> $status->getMenu2('status',$status_reuse,false,false,0,"class='textbox' id='status'"),
			'SID'			=> MYSID,
		));

        $this->tpl = $tpl;
    }

  function sub_list_not_billed_25jan2021 ($base) /*{{{*/
	{
		#if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$dp = new dateparse;
    	$kode_gk = $this->get_var('kode_gk');
		$hcid = $this->get_var('hcid');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    	$brg = $this->get_var('brg', '');
		$kode_brg = $this->get_var('kodebrg', '');
    	$no_rm = str_replace('-', '', $this->get_var('no_rm', ''));
		$nama_pasien = $this->get_var('nama_pasien', '');
		$tampil = $this->get_var('tampil', '');
		$gol = $this->get_var('gol');
		$kat = $this->get_var('kat');
		$no_reg = $this->get_var('no_reg');
		$ifirm_id = $this->get_var('ifirm_id');
		$mod = $this->get_var('mod', 'report_notbill');

    	//XLS ATAU HTML ?
    	if ($this->get_var('xls') == 'yes') {
      		header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Laporan_not_billed.'.xls);
			$tpl = $base->_get_tpl('list_resep_not_bill_print.html');

			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
    	} else if ($this->get_var('print') == 'yes')
			$tpl = $base->_get_tpl('list_resep_not_bill_print.html');
		else
			$tpl = $base->_get_tpl('list_resep_not_bill.html');

		$tpl->defineDynamicBlock(array('row', 'print'));

		if ($this->get_var('xls') == 'yes')
			$tpl->assign('print', '');

		$sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang
				FROM mst_otoritas_d b 
				WHERE b.kode_otoritas IN(1, 2, 5, 6)
				ORDER BY nama_ruang";
		$rs_gudang = $base->dbQuery($sql);

		$sql = "SELECT class_name, hcid FROM hotel_class ORDER BY hcid";
		$rst = $base->dbQuery($sql);

		$sql_kat_barang = "SELECT DISTINCT kel_brg AS name, kel_brg AS id FROM mst_kel_brg ORDER BY kel_brg";
		$rs_kat_barang = $base->dbQuery($sql_kat_barang);
		$comb_kat = $rs_kat_barang->getMenu2('kat', $kat, true, 0, true, 'class="textbox"');

		$addsql = "";
		if ($brg != '')
			$addsql .= " AND lower(d.nama_barang) like '%".strtolower($brg)."%'";

		if ($kode_brg != '')
			$addsql .= " AND lower(d.kode_brg) like '%".strtolower($kode_brg)."%'";

    	if ($no_rm != '')
    		$addsql .= " AND b.pid=".$no_rm;

		if ($nama_pasien != '')
			$addsql .= " AND lower(a.nama_pasien) like '%".strtolower($nama_pasien)."%'";

		if ($kode_gk != '')
			$addsql .= " AND a.kode_gk = ".$kode_gk;

		if ($no_reg != '')
			$addsql .= " AND b.no_reg = '".$no_reg."'";

		if ($ifirm_id != '')
			$addsql .= " AND COALESCE(b.ifirm_id, 0) = ".$ifirm_id;

		($kat != '') ? $addsqlkel = " AND j.kel_brg = '".$kat."'" : $addsqlkel = "";

		$sql = "SELECT TO_CHAR(a.tanggal, 'DD Mon YYYY') AS tanggal, d.kode_brg, d.nama_barang, d.kode_satuan, d.harga_satuan,
					d.banyak::INTEGER, (d.harga_satuan * d.banyak::INTEGER) AS total, b.pid,
					(SELECT name_real || ' ' || CASE WHEN (name_marga) IS NULL THEN '' ELSE name_marga END FROM person WHERE pid = b.pid) AS name_real,
					(SELECT name_formal FROM department WHERE did = b.current_dept_nr) AS name_formal,
					(SELECT sex FROM person WHERE pid = b.pid) AS sex, a.no_resep, c.otoritas_d, get_name(a.create_id) as user,
					b.current_dept_nr, b.no_reg, j.kel_brg, (CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'UMUM' ELSE k.ifirm_name END) AS penjamin,
					(SELECT 
            SUM(aa.credit-aa.debet) AS wacc
          FROM gl_transdetail aa
          WHERE 
            aa.gttid=10 AND aa.kode_brg IS NOT NULL AND 
            aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND 
            aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND
            aa.reff_code=a.no_resep AND aa.kode_brg=d.kode_brg
          ) AS wacc
		      	FROM transaksi a
                LEFT JOIN (SELECT f.is_confirmed, g.kode_trans, f.amount
                	FROM bill_patient_row f, transaksi_d g
                    WHERE f.bill_id = g.kode_trans_d AND f.is_confirmed='t' AND (f.bphid = 40 OR f.bphid = 16)
                    LIMIT 1) h ON (h.kode_trans = a.kode_trans)
              	LEFT JOIN transaksi_d d ON (d.kode_trans = a.kode_trans), regpatient b
		LEFT JOIN insurance_firm k ON b.ifirm_id = k.ifirm_id, mst_otoritas_d c, mst_barang i, mst_kel_brg j
			  	WHERE a.not_billed IS TRUE AND c.kode_otoritas_d = a.kode_gk AND c.kode_otoritas = '2' AND c.is_apotek = '0' AND a.noreg = b.regpid
			  		AND i.kode_brg = d.kode_brg AND j.kel_brg = i.kel_brg
					AND DATE(a.tanggal) BETWEEN DATE('{$tgl1}') AND DATE('{$tgl2}') $addsql $addsqlkel
				ORDER BY a.tanggal DESC, b.pid, b.current_dept_nr";
		$rss = $base->db->Execute($sql);
		$count_row = $rss->RecordCount();
		$p = new TeraNavbar($base);
     $p->show_page_num=false;

		if ($this->get_var('xls') == "yes")
			$rsn = $rs = $base->dbQuery($sql);
		else
			$rsn = $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);

		$l = "";
		$links = $p->getlinks("all", "on");

		if ($count_row > $base->kcfg['maxnum']) {
		  	for ($y = 0; $y < count($links); $y++)
			  	$l .= $links[$y] ."&nbsp;&nbsp;";

			$tpl->assign('PREVNEXT', $l);
		} else
		  	$tpl->assign('PREVNEXT', '');

		$no = ($this->get_var('row', 0) * ($base->kcfg['maxnum']));
		$total_resep = $subtotal = 0;

		if ($rs->EOF)
			$tpl->Assign('row', '<tr><td colspan="15" align="center">Tidak ada data</td></tr>');

		while (!$rs->EOF) {
			$sex = ($rs->fields['sex'] == 'm' ) ? 'L' : 'P';

			$tpl->assignDynamic('row', array(
				'VNO'			=> ++$no,
				'VTANGGAL'		=> $rs->fields['tanggal'],
				'VKODE'			=> $rs->fields['kode_brg'],
				'VNAMA_BRG'		=> $rs->fields['nama_barang'],
				'VSATUAN'		=> $rs->fields['kode_satuan'],
				'VJUMLAH'		=> $rs->fields['banyak'],
				'VHARGA'		=> ($this->get_var('xls') == "yes") ? ($rs->fields['harga_satuan'] * $rs->fields['banyak']) : $this->format_money($base, $rs->fields['harga_satuan'] * $rs->fields['banyak']),
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN'		=> ($this->get_var('xls') == 'yes' || $this->get_var('print') == 'yes') ? "($sex) ".$rs->fields['name_real'] : '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" /> '.$rs->fields['name_real'],
				'VUNIT'			=> $rs->fields['name_formal'],
				'VFIRM'			=> $rs->fields['penjamin'],
				'VNO_RESEP'		=> $rs->fields['no_resep'],
				'VGUDANG'		=> $rs->fields['otoritas_d'],
				'VUSER'			=> $rs->fields['user'],
				'VNOREG'		=> $rs->fields['no_reg'],
				'VKATEGORI'		=> $rs->fields['kel_brg'],
				'VWACC'     => ($this->get_var('xls') == "yes") ?$rs->fields['wacc'] : number_format($rs->fields['wacc'],0,',','.'),
			));

			if ($no_resep_temp != $rs->fields['no_resep'])
				$total_resep += 1;

			$no_resep_temp = $rs->fields['no_resep'];
			$subtotal += $rs->fields['total'];
			$tot_wacc += $rs->fields['wacc'];

			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$allhargatotal = "SELECT SUM(xyz.total) AS sub_total FROM ($sql) xyz";

		$tot_allpage_wacc = "SELECT SUM(xx.wacc) AS sub_total FROM ($sql) xx";

		$url_search = "";
		$url_search .= 'printnew.php?mod=pharmacy_depot_nh&cmd=list_not_billed&xls=yes';
		$url_search .= '&tgl1='.$tgl1.'&tgl2='.$tgl2.'&kode_gk='.$kode_gk;
		$url_search .= '&kode_brg='.$kode_brg.'&brg='.$brg;
		$url_search .= '&no_rm='.$no_rm.'&nama_pasien='.$nama_pasien;
		$url_search .= '&kat='.$kat.'&no_reg='.$no_reg.'&'.MYSID;
		
		$sql_firm = "(SELECT 'UMUM' AS ifirm_name, 0 AS ifirm_id)
                  UNION
                  (SELECT a.ifirm_name, a.ifirm_id
                  FROM insurance_firm a, firm_type b
                  WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.is_penjamin = 't' AND a.ftid = b.ftid
                    AND a.end_date > NOW() AND a.status_aktif = 't'
                    ORDER BY LOWER(a.ifirm_name))
		  ORDER BY ifirm_name";
    $rs_firm = $base->dbQuery($sql_firm);
    $comb_firm = $rs_firm->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');

		$tpl->assign(array(
		'CMBFIRM'         => $comb_firm,
           'TITLE'			=> $base->getLang('Laporan Obat Not Billed') . "  ".$nmgudang,
		   'tgl1'        	=> $tgl1,
           'tgl2'        	=> $tgl2,
		   'tanggal'		=> $base->getLang('Periode Tanggal'),
		   'RM'				=> $base->getLang('NO. RM'),
		   'nama_pasien'	=> $nama_pasien,
		   'ruangan'		=> $base->getLang('Ruangan'),
		   'barang'			=> $base->getLang('Nama Barang'),
		   'gudang'			=> $base->getLang('Gudang'),
		   'combo_gudang'  	=> $rs_gudang->getMenu2('kode_gk', $kode_gk, true, false, 0, "class='textbox' id='kode_gk'"),
		   'combo_ruangan'	=> $rst->getMenu2('hotel_class', $hcid, true, false, 0, "class='textbox' id='hcid'"),
		   'NO'				=> $base->getLang('NO'),
		   'TGLTRANS'		=> $base->getLang('TANGGAL TRANSAKSI'),
		   'KODE'			=> $base->getLang('KODE BARANG'),
		   'KODE BRG'		=> $base->getLang('Kode Barang'),
		   'NO RM'			=> $base->getLang('No Rekam Medis'),
		   'no_rm'			=> $no_rm,
		   'brg'			=> $brg,
		   'kodebrg'		=> $kode_brg,
		   'SAT'			=> $base->getLang('SATUAN BARANG'),
		   'TANGGAL'		=> $base->getLang('Tanggal'),
		   'PASIEN'			=> $base->getLang('Nama'),
		   'NAMA_BRG'		=> $base->getLang('Nama Barang'),
		   'HARGA'			=> $base->getLang('Harga'),
		   'SATUAN'			=> $base->getLang('Satuan'),
		   'NO_RESEP'		=> $base->getLang('No. Resep'),
		   'GUDANG'			=> $base->getLang('Gudang'),
		   'USER'			=> $base->getLang('User'),
		   'UNIT'			=> $base->getLang('Department'),
		   'ITEM'			=> $base->getLang('NAMA BARANG'),
		   'JUMLAH'			=> $base->getLang('QTY'),
		   'VSUB_TOTAL'		=> ($this->get_var('xls') != "yes") ? $this->format_money($base, $base->dbGetOne($allhargatotal)) : $subtotal,
		   'VTOT_RESEP'		=> $total_resep,
		  	'R'				=> ($this->get_var('xls') != "yes") ? 'Total R/ Di Halaman Ini : ':'Total R/ : ',
		  	'SID'			=> MYSID,
		  	'MOD'			=> $mod,
		  	'CMBGOL'		=> $comb_kat,
		  	'KATEGORI'		=> $base->getlang('Kategori Barang'),
		  	'REG'			=> $base->getlang('No. Reg'),
		  	'NOREG'			=> $no_reg,
		  	'URL_SEARCH'	=> $url_search,
			'VSUB_TOTAL_WACC'  => ($this->get_var('xls') != "yes") ? $this->format_money($base, $base->dbGetOne($tot_allpage_wacc)) : $tot_wacc,
		));

        $this->tpl = $tpl;
    }

    function sub_getNotif($base){
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    	$sql = "SELECT count(x.nomorpr) FILTER (WHERE x.nomorpr LIKE '%LOG%') as log, 
							count(x.nomorpr) FILTER (WHERE x.nomorpr LIKE '%PMC-RI%') as pmc_ri,
							count(x.nomorpr) FILTER (WHERE x.nomorpr LIKE '%PMC-RJ%') as pmc_rj
							FROM (SELECT c.nomorpr
									FROM approval_proses_d a
                  -- LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
                  LEFT JOIN (SELECT bb.nomorpr_d, SUM(bb.banyak) AS banyak
                  	FROM spb_gudang_besar_d bb
                  	INNER JOIN spb_gudang_besar bc ON bb.po_id = bc.po_id AND bc.is_reject IS NOT TRUE
                  	GROUP BY bb.nomorpr_d) b ON a.nomorpr_d = b.nomorpr_d
                  LEFT JOIN mst_supplier su ON (a.kode_supp_app=su.kode_supp)
                  INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
                  INNER JOIN mst_barang d ON d.kode_brg=a.kode_brg  --AND d.is_logistik='f'
                  INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg) 
									INNER JOIN spb_gudang_kecil_d h ON h.kode_spbgk_d = a.nomorpr_d
									WHERE NOT(h.is_approve AND COALESCE(h.stop_id, 0) <> 0)
									GROUP BY a.nomorpr_d, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app,d.is_oot,d.is_askes, 
										a.satuan_app, a.harga_app, a.discount_app, a.disc_persen_app, a.kode_brg, d.nama_brg, 
										a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg
											,COALESCE(su.nama_supp,''),su.duedate,c.total_app,c.nomorpr
									HAVING  a.jumlah_app > sum(COALESCE(b.banyak,0)) AND a.apidd_app_type='-1a'  -- adam fixing
								) x";
								$rs = $base->dbQuery($sql);
								die(json_encode(['log' => $rs->fields['log'], 'pmc_ri' => $rs->fields['pmc_ri'], 'pmc_rj' => $rs->fields['pmc_rj']]));

    }


    function sub_proses_approval_amprah($base)/*{{{*/
    {
    	   $tpl = $base->_get_tpl('proses_approval_amprah.html');

    	   $kode_po = $this->get_var('kode_po');
    	   $kode_po_d = $this->get_var('kode_po_d');

    	   if ( @intval($kode_po) == 0 ) {
    	   	   die("<script language='javascript'>alert('Nomor Amprah Tidak Ditemukan');</script>");
    	   }

    	   $sql_history = "SELECT get_name(a.user_approval_new) as user,TO_CHAR(a.waktu_approval_new,'DD MON YYYY HH24:MI:SS') as waktu,a.status_approval_old,a.status_approval_new,a.ket_approval_new as keterangan FROM history_approval_amprah a WHERE a.kode_po = ".$kode_po." AND a.kode_po_d = ".$kode_po_d." ORDER BY a.waktu_approval_new ASC";
    	   $rs          = $base->dbQuery($sql_history);

    	   $rs_amprah = $base->dbquery("SELECT a.kode_spbgk,b.kode_brg,c.nama_brg,b.status_approval_amprah FROM spb_gudang_kecil a,spb_gudang_kecil_d b,mst_barang c WHERE a.kode_po = ".$kode_po." AND a.kode_po = b.kode_po AND b.kode_po_d = ".$kode_po_d." AND c.kode_brg = b.kode_brg");
    	   $tpl->assign(array(
    	   	 'vNoAmprah' => $rs_amprah->fields['kode_spbgk'],
    	   	 'vNamaBrg' => $rs_amprah->fields['nama_brg'],
    	   	 'vkode_po'  => $kode_po,
    	   	 'vkode_po_d'  => $kode_po_d,

    	   ));

    	   $ket_status[1] = "<span class='w-badge w-badge-success'>Disetujui</span>";
    	   $ket_status[2] = "<span class='w-badge w-badge-danger'>Ditolak</span>";
    	   $ket_status[3] = "<span class='w-badge w-badge-warning'>Dalam Proses</span>";

    	   $tpl->defineDynamicBlock('row');

    	   if ( $rs->EOF ) {
    	   		$tpl->assign('row',"<tr><td colspan='5'>Tidak ada data</td></tr>");
    	   }else{
    	   	 while ( !$rs->EOF ) {

    	   	 		$tpl->assignDynamic('row',array(
    	   	 				'VUSER' => $rs->fields['user'],
    	   	 				'VWAKTU' => $rs->fields['waktu'],
    	   	 				'VSTATOLD' => $ket_status[$rs->fields['status_approval_old']],
    	   	 				'VSTATNEW' => $ket_status[$rs->fields['status_approval_new']],
    	   	 				'VKET'	=> $rs->fields['keterangan'],
    	   	 		));
    	   	 		$tpl->parseConcatDynamic('row');
    	   	 		$rs->moveNext();
    	   	 }
    	   }

    	   $status_latest = $rs_amprah->fields['status_approval_amprah'];
    	   $cek_sudah_ada_transfer_atau_ciu = $base->dbGetOne("SELECT COUNT(a.*) 
    	   																		FROM gl_trans a 
    	   																		JOIN gl_transdetail b ON (a.gltid = b.gltid)
    	   																		WHERE b.other_reff_code='".$rs_amprah->fields['kode_spbgk']."' AND b.kode_brg = '".$rs_amprah->fields['kode_brg']."' AND a.gttid IN (52,59)
    	   																		AND (CASE WHEN a.gttid = 59 THEN b.other_code != '1' ELSE TRUE END)
    	   																		AND b.reff_date NOTNULL ");

    	   
    	   $tpl->assign(array(
    	   	  'VDISP1' => $status_latest == 1 && @intval($cek_sudah_ada_transfer_atau_ciu) == 0 ? '' : 'none',
    	   	  'VDISP2' => $status_latest != 3 || @intval($cek_sudah_ada_transfer_atau_ciu) > 0 ? 'none' : '',
    	   	  'VDISP3' => $status_latest == 2 || @intval($cek_sudah_ada_transfer_atau_ciu) > 0 ? 'none' : '',
     	   ));

    	   $this->tpl = $tpl;

    }/*}}}*/

    function sub_act_proses_approval_amprah($base)/*{{{*/
    {
    	  $kode_po = $this->get_var('kode_po');
    	  $kode_po_d = $this->get_var('kode_po_d');
    	  $keterangan = $this->get_var('keterangan');
    	  $status = $this->get_var('status');
    	  //$base->db->debug = true;
    	  $base->db->beginTrans();

    	  $sql_history_terakhir = "SELECT * FROM history_approval_amprah WHERE kode_po = '".$kode_po."' AND kode_po_d = '".$kode_po_d."' ORDER BY haaid DESC LIMIT 1";
    	  $rs_history_terakhir      = $base->dbQuery($sql_history_terakhir);
    	  $status_awal = $rs_history_terakhir->fields['status_approval_new'];
    	  if ( $rs_history_terakhir->EOF ) {
    	  	$status_awal = 3;
    	  }

    	  $rec = array();
    	  $rec['kode_po'] = $kode_po;
    	  $rec['kode_po_d'] = $kode_po_d;
    	  $rec['status_approval_old'] = $status_awal;
    	  $rec['user_approval_old'] = $rs_history_terakhir->fields['user_approval_new'];
    	  $rec['waktu_approval_old'] = $rs_history_terakhir->fields['waktu_approval_new'];
    	  $rec['ket_approval_old'] = $rs_history_terakhir->fields['ket_approval_new'];
    	  $rec['status_approval_new'] = $status;
    	  $rec['user_approval_new'] = $this->S['userdata']->pid;
    	  $rec['waktu_approval_new'] = 'now()';
    	  $rec['ket_approval_new'] = $keterangan;
    	  $sql = "SELECT * FROM history_approval_amprah WHERE 1=2";
    	  $rs  = $base->dbQuery($sql);
    	  $insert = $base->db->getInsertSql($rs,$rec);
    	  $ok  = $base->dbQuery($insert);

    	  if ( $ok ) {
    	  	 $ok = $base->dbQuery("UPDATE spb_gudang_kecil_d SET status_approval_amprah=".$status.",user_approval_amprah='".$this->S['userdata']->pid."',waktu_approval_amprah = '".$rec['waktu_approval_new']."',ket_approval_amprah='".$rec['ket_approval_new']."' WHERE kode_po = ".$kode_po." AND kode_po_d = ".$kode_po_d);

    	  	 if ( $status == 2 ) {
    	  	 		$ok = $base->dbQuery("UPDATE spb_gudang_kecil_d SET is_approve='t',stop_id=".$_SESSION['userdata']->pid.",stop_time='NOW()' WHERE kode_po= ". $kode_po." AND kode_po_d = ".$kode_po_d);
    	  	 }
    	  }

				if ( $base->db->debug == true ) {
					 $base->db->rollbackTrans();
					 $ok = false;
				}else{
					 $base->db->commitTrans();
				}

    	  if ( $ok ) {
    	  	 die('1');
    	  }else{
    	  	 die('0');
    	  }
    }/*}}}*/

    function sub_jurnal_balik_persediaan($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('jurnal_balik_persediaan.html');
		
    $nilai = $this->get_var('nilai');
    $dp = new dateparse;
    
    $mnow = date('m');
		$y = $this->get_var('y',date("Y"));

    $rmonth = "<select name='bulan_koreksi' onchange='perubahanKoreksi()'>";
    for ($i=1; $i<=12;$i++)
    {
      $sel = '';
      if ($i == $mnow) $sel = 'selected';
      $nama_bulan = ($i<=12)?"(".date('F',strtotime('2000-'.$i.'-01')).")":"";
      $rmonth .= "<option value='$i' $sel>{$i} {$nama_bulan}</option>";
    }
    $rmonth .= "</select>";

		$mnow2 = date('m');
    $y2 = $this->get_var('y2',date("Y"));

    $rmonth2 = "<select name='bulan_koreksi2'>";
    for ($i=1; $i<=12;$i++)
    {
      $sel2 = '';
      if ($i == $mnow2) $sel2 = 'selected';
      $nama_bulan2 = ($i<=12)?"(".date('F',strtotime('2000-'.$i.'-01')).")":"";
      $rmonth2 .= "<option value='$i' $sel2>{$i} {$nama_bulan2}</option>";
    }
    $rmonth2 .= "</select>";

    // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] START
    // COA asal hanya Persediaan Rawat Inap, COA tujuan otomatis dari mapping (acuan coacode)
    $map_coaid_asal_tujuan = $this->get_map_coa_jurnal_balik_persediaan($base);

    $opt_coa_asal = "<option value=''>-</option>";
    $opt_coa_tujuan = "<option value=''>-</option>";
    foreach ($map_coaid_asal_tujuan as $coaid_asal => $coa_pair) {
      $opt_coa_asal .= "<option value='".$coaid_asal."'>".$coa_pair['label_asal']."</option>";
      $opt_coa_tujuan .= "<option value='".$coa_pair['coaid_tujuan']."'>".$coa_pair['label_tujuan']."</option>";
    }
    $cb_coa_asal = "<select name='coaid_asal' id='coaid_asal' class='combobox' onchange='isiCoaTujuan()'>".$opt_coa_asal."</select>";
    $cb_coa_tujuan = "<select name='coaid' id='coaid' class='combobox' disabled>".$opt_coa_tujuan."</select>";

    $map_coa_js = array();
    foreach ($map_coaid_asal_tujuan as $coaid_asal => $coa_pair) {
      $map_coa_js[$coaid_asal] = $coa_pair['coaid_tujuan'];
    }
    // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] END

    $tpl->assign(array(
		  'VMOD'  => $vmod,
          'LIST'  => 'Jurnal Pembalik Untuk Persediaan',
          'CB_BULAN' => $rmonth,
					'CB_TAHUN' => "<select name=\"tahun_koreksi\" class=\"textbox\" onchange='perubahanKoreksi()'>\r\n".dateparse::get_combo_option_year($y,date('Y')-1,date('Y')+3)."</select>\r\n",
					'CB_BULAN2' => $rmonth2,
          'CB_TAHUN2' => "<select name=\"tahun_koreksi2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-1,date('Y')+3)."</select>\r\n",
          'NILAI' => number_format($nilai,2,',','.'),
          'NILAI_REAL' => $nilai,
          'COA_ASAL' => $cb_coa_asal,
          'COA_TUJUAN' => $cb_coa_tujuan,
          // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] START
          'MAP_COA_JSON' => json_encode($map_coa_js),
          // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] END
          'SID'	=>MYSID,
		));
  
        $this->tpl = $tpl;
  }/*}}}*/

  // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] START
  // mapping COA asal (Persediaan RI) -> COA tujuan (Persediaan RJ) berdasarkan coacode, return array keyed coaid asal
  public function get_map_coa_jurnal_balik_persediaan($base)
  {
    $map_coacode_asal_tujuan = array(
      '101050103' => '101050101', // PERSEDIAAN OBAT RAWAT INAP -> PERSEDIAAN OBAT RAWAT JALAN
      '101050104' => '101050102', // PERSEDIAAN ALKES RAWAT INAP -> PERSEDIAAN ALKES RAWAT JALAN
    );

    $list_coacode = array_merge(array_keys($map_coacode_asal_tujuan), array_values($map_coacode_asal_tujuan));
    $sql = "SELECT coaid, coacode, coacode||' '||coaname AS coa_label
      FROM gl_coa
      WHERE coacode IN ('".implode("','", $list_coacode)."') AND allow_post IS TRUE AND coatid = 1";
    $rs = $base->dbquery($sql);

    $coa_by_coacode = array();
    while ($rs && !$rs->EOF) {
      $coa_by_coacode[$rs->fields['coacode']] = $rs->fields;
      $rs->moveNext();
    }

    $map_coaid_asal_tujuan = array();
    foreach ($map_coacode_asal_tujuan as $coacode_asal => $coacode_tujuan) {
      if (!isset($coa_by_coacode[$coacode_asal]) || !isset($coa_by_coacode[$coacode_tujuan])) continue;
      $map_coaid_asal_tujuan[$coa_by_coacode[$coacode_asal]['coaid']] = array(
        'label_asal'   => $coa_by_coacode[$coacode_asal]['coa_label'],
        'coaid_tujuan' => $coa_by_coacode[$coacode_tujuan]['coaid'],
        'label_tujuan' => $coa_by_coacode[$coacode_tujuan]['coa_label'],
      );
    }
    return $map_coaid_asal_tujuan;
  }
  // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] END

  function sub_act_jurnal_balik_persediaan($base){

  //	$base->db->debug=true;
  	//myprint_r($this->P);
  	// PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] START
  	// COA tujuan tidak diambil dari form, tapi dari mapping COA asal
  	$coaid_asal = $this->get_var('coaid_asal', '', 'int');
  	$map_coaid_asal_tujuan = $this->get_map_coa_jurnal_balik_persediaan($base);
  	if (!isset($map_coaid_asal_tujuan[$coaid_asal])) {
  		die("<script>alert('COA Asal tidak valid / mapping COA Tujuan tidak ditemukan');window.close();</script>");
  	}
  	$coaid = $map_coaid_asal_tujuan[$coaid_asal]['coaid_tujuan'];
  	// PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] END
  	$bulan_koreksi =  $this->get_var('bulan_koreksi');
		$bulan_koreksi2 =  $this->get_var('bulan_koreksi2');
		$tahun_koreksi = $this->get_var('tahun_koreksi');
		$tahun_koreksi2 = $this->get_var('tahun_koreksi2');
  	$nilai =  $this->get_var('nilai_real');
  	$keterangan =  $this->get_var('keterangan');

  	$y = date('Y');
  	$d = date('d');
  	if(!$coaid){
  		die("<script>alert('Harap Pilih COA Tujuan');window.close();</script>");
  	}

  	if(!$coaid_asal){
  		die("<script>alert('Harap Pilih COA Asal');window.close();</script>");
  	}

  	$base->db->soft_error = true;
    $base->db->beginTrans();

  $trans_date_akhir = $tahun_koreksi."-".$bulan_koreksi."-".$d;
	$trans_date_akhir = date("t-m-Y", strtotime($trans_date_akhir));
	$trans_date_akhir = $trans_date_akhir." 23:59:59";
   /// echo $trans_date_akhir;

    $bulan_awal = $bulan_koreksi2;
//    $bulan_awal = $bulan_awal + 1;
    $bulan_awal = (str_pad($bulan_awal,2,"0",STR_PAD_LEFT));
    
    $trans_date_awal = "01-".$bulan_awal.'-'.$tahun_koreksi2." 00:00:01";

    // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] START
    // tolak jika jurnal balik COA asal ini sudah pernah dibuat di tanggal akhir / awal bulan yang sama
    $tgl_jurnal_akhir = date('Y-m-d', strtotime($trans_date_akhir));
    $tgl_jurnal_awal = date('Y-m-d', strtotime($trans_date_awal));
    $sql_cek_jurnal_balik = "SELECT t.gltid, to_char(t.trans_date,'DD-MM-YYYY') AS tgl_jurnal
      FROM gl_trans t
      INNER JOIN gl_transdetail d ON d.gltid = t.gltid
      WHERE t.gttid = 1
        AND t.description ILIKE 'Reklasifikasi Persediaan berdasarkan stock RI RJ%'
        AND d.coaid = $coaid_asal
        AND (
          (t.trans_date >= '$tgl_jurnal_akhir' AND t.trans_date < '$tgl_jurnal_akhir'::date + 1)
          OR (t.trans_date >= '$tgl_jurnal_awal' AND t.trans_date < '$tgl_jurnal_awal'::date + 1)
        )
      LIMIT 1";
    $rs_cek_jurnal_balik = $base->dbquery($sql_cek_jurnal_balik);
    if ($rs_cek_jurnal_balik && !$rs_cek_jurnal_balik->EOF) {
      $base->db->rollbackTrans();
      die("<script>alert('Jurnal balik untuk COA ".addslashes($map_coaid_asal_tujuan[$coaid_asal]['label_asal'])." tanggal ".$rs_cek_jurnal_balik->fields['tgl_jurnal']." sudah pernah dibuat (gltid ".$rs_cek_jurnal_balik->fields['gltid'].").\\nHapus jurnal sebelumnya terlebih dahulu.');window.close();</script>");
    }
    // PF-252453-penyesuaian_jurnal_manual_rekap_stock[AI] END


    $sqlinput_trans = "INSERT INTO gl_trans (gttid,create_id,modify_id,glstatus,trans_date,description,gcid,curr_rate,is_posted)
      VALUES (1,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",4,'$trans_date_akhir','$keterangan',1,1,'t')";

    $ok = $base->dbQuery($sqlinput_trans);

    if($ok){
  		$gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");

  		$sql_ok1 = "INSERT INTO gl_transdetail
        	(gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,regpid,dccid,detailnote,trans_date,gttid,is_posted,is_fast_update) VALUES 
        	(CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid,$nilai,0,$nilai,0,null,null,'".$keterangan."','$trans_date_akhir',1,'t','t')";
        $ok1 = $base->dbQuery($sql_ok1);

        $sql_ok2 = "INSERT INTO gl_transdetail
        	(gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,regpid,dccid,detailnote,trans_date,gttid,is_posted,is_fast_update) VALUES 
        	(CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_asal,0,$nilai,0,$nilai,null,null,'".$keterangan."','$trans_date_akhir',1,'t','t')";
        $ok2 = $base->dbQuery($sql_ok2);
    }


     $sqlinput_transs = "INSERT INTO gl_trans (gttid,create_id,modify_id,glstatus,trans_date,description,gcid,curr_rate,is_posted)
      VALUES (1,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",4,'$trans_date_awal','$keterangan',1,1,'t')";

    $oks = $base->dbQuery($sqlinput_transs);


    if($oks){
  		$sql_ok3 = "INSERT INTO gl_transdetail
        	(gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,regpid,dccid,detailnote,trans_date,gttid,is_posted,is_fast_update) VALUES 
        	(CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid_asal,$nilai,0,$nilai,0,null,null,'".$keterangan."','$trans_date_awal',1,'t','t')";
        $ok3 = $base->dbQuery($sql_ok3);

        $sql_ok4 = "INSERT INTO gl_transdetail
        	(gltid,create_id,modify_id,coaid,debet,credit,debet_curr,credit_curr,regpid,dccid,detailnote,trans_date,gttid,is_posted,is_fast_update) VALUES 
        	(CURRVAL('gl_trans_gltid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$coaid,0,$nilai,0,$nilai,null,null,'".$keterangan."','$trans_date_awal',1,'t','t')";
        $ok4 = $base->dbQuery($sql_ok4);
    }

    if($base->db->debug==true){
    	$base->db->rollbackTrans();	
    	die("DEBUG");
    }

    if(!$oks){
    	$base->db->rollbackTrans();	
    	die("<script>alert('Proses Gagal');window.close();</script>");
    }

    if($oks){
    	$base->db->commitTrans();
    	die("<script>alert('Proses Berhasil');window.close();</script>");
    }

  }

	function sub_proses_approval_amprah_new (&$base)/*{{{*/
	{
	//	if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('proses_approval_amprah_new.html');
		$kode_po = $this->get_var('kode_po');
		$d = new dateparse;

		$sql_gk = "SELECT a.kode_spbgk, a.tgl_spbgk, a.petugas_peminta, a.is_cost, a.keterangan,
				b.otoritas_d AS gudang_asal_permintaan, 
				c.otoritas_d AS gudang_tujuan_permintaan
			FROM spb_gudang_kecil a
			INNER JOIN mst_otoritas_d b ON a.kode_gk = b.kode_otoritas_d
			INNER JOIN mst_otoritas_d c ON a.kode_gk_tujuan = c.kode_otoritas_d
			WHERE a.kode_po = {$kode_po}";
		$rs_gk = $base->dbQuery($sql_gk);

		$tpl->assign(array(
			'VMOD' => $this->get_var('mod'),
			'VKODE_PO' => $kode_po,
			'VKODE' => $rs_gk->fields['kode_spbgk'],
			'VTGL' => $d->dbtstamp2stringina($rs_gk->fields['tgl_spbgk']),
			'VUSER' => $rs_gk->fields['petugas_peminta'],
			'VJNS_PERMINTAAN' => $rs_gk->fields['is_cost'] == 't' ? 'Issued' : 'Stock',
			'VRUANG' => $rs_gk->fields['gudang_asal_permintaan'],
			'VRUANG_TUJUAN' => $rs_gk->fields['gudang_tujuan_permintaan'],
			'VKETERANGAN' => nl2br($rs_gk->fields['keterangan']),

			'VKETERANGAN_APPROVAL' => '',
		));

		// BG-250645-keterangan_detail_tidak_muncul_pada_approval[AI] START
		// tambah kolom keterangan_detail_pr pada query select
		// hilangkan approval_note dari subquery select history_approval_amprah_new
		$sql = "SELECT a.kode_po_d, a.kode_brg, b.nama_brg, a.banyak, a.banyak_ori, c.satuan, a.keterangan_detail_pr,
				(SELECT approval_id FROM history_approval_amprah_new
					WHERE kode_po_d = a.kode_po_d ORDER BY haanid DESC LIMIT 1) AS approval_id
			FROM spb_gudang_kecil_d a
			INNER JOIN mst_barang b ON a.kode_brg = b.kode_brg
			INNER JOIN mst_satuan c ON a.kode_satuan = c.kode_satuan
			WHERE a.kode_po = {$kode_po}";
		// BG-250645-keterangan_detail_tidak_muncul_pada_approval[AI] END
		$rs = $base->dbQuery($sql);
		$tpl->defineDynamicBlock(array('row'));

		$no = 1;
		while (!$rs->EOF)
		{
			// BG-250645-keterangan_detail_tidak_muncul_pada_approval[AI] START
			$approval_id = $rs->fields['approval_id'];
			// BG-250645-keterangan_detail_tidak_muncul_pada_approval[AI] END
			$tpl->assignDynamic('row',array(
				'VNO' => $no++,
				'VID' => $rs->fields['kode_po_d'],
				'VKODE' => $rs->fields['kode_brg'],
				'VITEM' => $rs->fields['nama_brg'],
				'VQTY_ORI' => $rs->fields['banyak_ori'],
				'VQTY' => $rs->fields['banyak'],
				'VSATUAN' => $rs->fields['satuan'],

				/* BG-250645-keterangan_detail_tidak_muncul_pada_approval[AI] START */
				'VKETERANGAN' => $rs->fields['keterangan_detail_pr'],
				/* BG-250645-keterangan_detail_tidak_muncul_pada_approval[AI] END */
				'APPROVAL_1' => $approval_id == 1 ? 'checked' : '',
				'APPROVAL_2' => $approval_id == 2 ? 'checked' : '',
				'APPROVAL_3' => $approval_id == 3 ? 'checked' : '',
			));
			$tpl->parseConcatDynamic('row');

			$rs->moveNext();
		}

		$sql = "SELECT d.approval_time, a.kode_brg, b.nama_brg, d.banyak_ori, d.banyak, c.satuan,
				d.approval_note, get_name(d.approval_by) AS user
			FROM spb_gudang_kecil_d a
			INNER JOIN mst_barang b ON a.kode_brg = b.kode_brg
			INNER JOIN mst_satuan c ON a.kode_satuan = c.kode_satuan
			INNER JOIN history_approval_amprah_new d ON a.kode_po_d = d.kode_po_d 
			WHERE kode_po = {$kode_po}";
		$rs = $base->dbQuery($sql);
		$tpl->defineDynamicBlock(array('history_row'));

		$no = 1;
		if ($rs->EOF) $tpl->assign('history_row', '');
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('history_row',array(
				'VTGL' => $d->dbtstamp2stringlong($rs->fields['approval_time']),
				'VKODE' => $rs->fields['kode_brg'],
				'VITEM' => $rs->fields['nama_brg'],
				'VQTY' => $rs->fields['banyak'],
				'VSATUAN' => $rs->fields['satuan'],
				'VUSER' => $rs->fields['user'],
				'VNOTE' => $rs->fields['approval_note'],
			));
			$tpl->parseConcatDynamic('history_row');

			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_approval_amprah_new (&$base)/*{{{*/
	{
		// if($this->S['userdata']->pid == 1) $base->db->debug = true;
		// $this->myprint_r($_REQUEST);
		$kode_po = $this->get_var('kode_po', '', 'int');
		$kode_po_d = $this->get_var('kode_po_d', array());
		$kode_brg = $this->get_var('kode_brg', array());
		$kode_satuan = $this->get_var('kode_satuan', array());
		$banyak_ori = $this->get_var('banyak_ori', array());
		$banyak = $this->get_var('banyak', array());
		$approval = $this->get_var('approval', array());
		$keterangan = $this->get_var('keterangan', array());
		$user_id = $this->S['userdata']->pid;

		$base->db->beginTrans();

		foreach ($kode_po_d as $po_d) {
			$record = array(
				'kode_po_d' => $po_d,
				'kode_brg' => $kode_brg[$po_d],
				'kode_satuan' => $kode_satuan[$po_d],
				'banyak_ori' => $banyak_ori[$po_d],
				'banyak' => $banyak[$po_d],
				'approval_id' => $approval[$po_d],
				'approval_note' => $keterangan[$po_d],
				'approval_by' => $user_id,
				'approval_time' => 'now()',
				'create_id' => $user_id,
				'create_time' => 'now()',
			);

			$rs = $base->dbQuery("SELECT * FROM history_approval_amprah_new WHERE 1=2");
			$sqli[] = $base->db->GetInsertSQL($rs, $record);

			if ($approval[$po_d] == 1 || $approval[$po_d] == 2) {
				$addUpdate = ($approval[$po_d] == 1) ? ", banyak = {$banyak[$po_d]}" : ", banyak = banyak_ori";
				$sqli[] = "UPDATE spb_gudang_kecil_d SET status_approval_amprah = {$approval[$po_d]},waktu_approval_amprah = 'NOW()', user_approval_amprah = {$user_id} $addUpdate WHERE kode_po_d = {$po_d}";
			}
		}

		$ret = $base->array_trans_execute($sqli, $base->db->debug);

		if ($ret) {
			$this->myprint_r($sqli);
			die($ret);
		}

		die('<script>
			window.location.replace(\'index.php?mod=room_depot&cmd=list\');
		</script>');
	}/*}}}*/

	function sub_create_pr_konsinyasi($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$kode_trans = $this->get_var('kode_trans');
		$base->db->beginTrans();

		if (empty($kode_trans)) die('empty parameter kode_trans');

		$is_exists = $base->dbGetOne("SELECT TRUE FROM spb_gudang_kecil WHERE kode_trans = $kode_trans");
		if ($is_exists == 't') die('<script>
			alert(\'PR sudah dibuat!\');
			window.history.back(-1);
		</script>');

		$rs = $base->dbQuery("SELECT * FROM spb_gudang_kecil WHERE 1=2");
		$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM mst_otoritas_d
			WHERE kode_otoritas_d = (SELECT kode_gk FROM transaksi WHERE kode_trans = $kode_trans)") == 't' ? 't' : 'f';
		$kode_spbgk = $base->dbGetOne("select get_next_kode_pr('PR PHARMACY', '$is_inpatient')");
		$kode_po = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");
		$kode_gk_pr = $base->dbGetOne("SELECT kode_otoritas_d FROM mst_otoritas_d a
			WHERE ((kode_otoritas = 1 AND is_farmasi IS TRUE AND is_inpatient = '$is_inpatient') AND is_req_gudang IS TRUE)
			ORDER BY otoritas_d LIMIT 1");
		$record = array(
			'kode_spbgk' => $kode_spbgk,
			'kode_po' => $kode_po,
			'tgl_spbgk' => date('Y-m-d'),
			'keterangan' => 'Auto PR konsinyasi',
			'status' => '1',
			'total' => 0,
			'kode_gk' => $kode_gk_pr,
			'petugas_peminta' => trim(sprintf("%99s",$_SESSION['userdata']->real_name)),
			'create_id' => $this->S['userdata']->pid,
			'modify_id' => $this->S['userdata']->pid,
			'is_purchase' => 't',
			'is_obat' => 't',
			'kode_trans' => $kode_trans,
			'is_inpatient' => $is_inpatient,
		);
		$sql = $base->db->getInsertSQL($rs, $record);
		$ok = $base->dbQuery($sql);

		$sql = "SELECT c.is_consignee, b.harga_beli, d.isikecil, a.kode_brg, a.kode_satuan, a.banyak FROM transaksi_d a, mst_barang b, mst_kel_brg c, barang_satuan d WHERE a.kode_brg = b.kode_brg AND b.kel_brg = c.kel_brg AND a.kode_brg = d.kode_brg AND a.kode_satuan = d.kode_satuan AND a.kode_trans = {$kode_trans}";
		$rs = $base->dbQuery($sql);

		$rsd = $base->dbQuery("SELECT * FROM spb_gudang_kecil_d WHERE 1=2");
		$zz = 1;
		while(!$rs->EOF) {
			if (!$ok) break;
			if ($rs->fields['is_consignee'] == 'f') {
				$rs->moveNext();
				continue;
			}

			$kode_spbgk_d 		= $this->_get_next_po_ruang_detail($kode_spbgk,$zz++);
			$status 					= 2;
			$harga_beli 			= $rs->fields['harga_beli'];
			$record_d = array(
				'kode_spbgk_d' => $kode_spbgk_d,
				'kode_po' => $kode_po,
				'kode_spbgk' => $kode_spbgk,
				'kode_brg' => $rs->fields['kode_brg'],
				'kode_satuan' => $rs->fields['kode_satuan'],
				'banyak' => $rs->fields['banyak'],
				'harga_dasar' => $rs->fields['harga_beli'],
				'sub_total' => $rs->fields['harga_beli'] * ($rs->fields['banyak'] * $rs->fields['isikecil']),
				'status_item' => $status,
				'kode_gk_ruangan' => $kode_gk_pr,
				'is_approve' => 'f',
				'kode_satuan_awal' => $rs->fields['kode_satuan'],
				'keterangan_detail_pr' => 'Auto PR konsinyasi',
			);
			$sql_d = $base->db->getInsertSQL($rsd, $record_d);
			$ok = $base->dbQuery($sql_d);
			$rs->moveNext();
		}

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('DEBUG');
		}

		if (!$ok) {
			$base->db->rollbackTrans();
			$info = 'gagal';
		} else {
			$base->db->commitTrans();
			$info = 'berhasil';
		}

		die('<script>
			alert(\'PR '.$info.' dibuat!\');
			window.history.back(-1);
		</script>');

		die();
	} /*}}}*/

	function sub_laporan_rekap_detail_mutasi_stok ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$is_excel = $this->get_var('mode') == 'is_excel';
		if ($is_excel) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_rekap_detail_mutasi_stok.xls');
			$tpl = $base->_get_tpl('laporan_rekap_detail_mutasi_stok_xls.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');

			$this->no_format_money = true;
		} else {
			$tpl = $base->_get_tpl('laporan_rekap_detail_mutasi_stok.html');
		}

		$tgl1 = $this->get_var('tgl1', date('d-m-Y'), 'txt');
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'), 'txt');
		$kode_gk = $this->get_var('kode_gk', '', 'int');
		$kode_brg = trim($this->get_var('kode_brg', '', 'txt'));
		$nama_brg = trim($this->get_var('nama_brg', '', 'txt'));
		$is_logistik = $this->get_var('is_logistik', 'f', 'txt');
		$kode_golongan = $this->get_var('kode_golongan', '', 'txt');
		$kel_brg = $this->get_var('kel_brg', '', 'txt');
		$d = new dateparse;

		$rs_gudang = $base->dbQuery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d");
		$cb_gudang = $rs_gudang->GetMenu2('kode_gk', $kode_gk, true, false, 0, 'id="kode_gk"');

    $rs_tipe = $base->dbQuery("SELECT 'Obat/Alkes', 'f' UNION SELECT 'Logistik', 't'");
		$cb_tipe = $rs_tipe->GetMenu2('is_logistik', $is_logistik, false, false, 0, 'id="is_logistik"');

    $rs_golongan = $base->dbQuery("SELECT golongan, kode_golongan FROM mst_golongan ORDER BY golongan");
		$cb_golongan = $rs_golongan->GetMenu2('kode_golongan', $kode_golongan, true, false, 0, 'id="kode_golongan"');

    $rs_kelbrg = $base->dbQuery("SELECT kel_brg, kel_brg FROM mst_kel_brg ORDER BY kel_brg");
		$cb_kelbrg = $rs_kelbrg->GetMenu2('kel_brg', $kel_brg, true, false, 0, 'id="kel_brg"');

		$tpl->assign(array(
			'TITLE' => $base->getLang('Laporan Rekap Detail Mutasi Stok'),
			'VMOD' => $this->get_var('mod'),
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'kode_brg' => $kode_brg,
			'nama_brg' => $nama_brg,
			'CB_GUDANG' => $cb_gudang,
			'CB_TIPE' => $cb_tipe,
			'CB_GOLONGAN' => $cb_golongan,
			'CB_KELBRG' => $cb_kelbrg,
			'TG1' => $d->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
			'TG2' => $d->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
			'PERIODE' => $base->getLang('Periode'),
			'header_excel' => ($is_excel) ? $this->temp_kop_excel($base) : '',
		));

		$tgl1 = $d->iddate2isodate($tgl1);
		$tgl2 = $d->iddate2isodate($tgl2);
		$tgl_open = date('Y-m-d', strtotime($tgl1 . ' -1 days'));

		$addSQL = " AND cc.is_logistik = '$is_logistik'";
		if (!empty($this->get_var('init'))) $addSQL .= " AND 1=2";
		if (!empty($kode_gk)) $addSQL .= " AND aa.kode_gk = $kode_gk";
		if (!empty($kode_brg)) $addSQL .= " AND aa.kode_brg = '$kode_brg'";
		if (!empty($nama_brg)) $addSQL .= " AND cc.nama_brg = '$nama_brg'";
		if (!empty($kode_golongan)) $addSQL .= " AND cc.kode_golbrg = '$kode_golongan'";
		if (!empty($kel_brg)) $addSQL .= " AND cc.kel_brg = '$kel_brg'";

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT
				dd.otoritas_d, aa.kode_brg, cc.nama_brg, ee.golongan, ff.kel_brg, gg.kode_satuan
				, get_avg_value_by_date_new(aa.kode_brg, date('$tgl_open'))::NUMERIC AS open_wacc
				, SUM(CASE WHEN date(trans_date) < date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS open_qty
				, SUM(CASE WHEN date(trans_date) < date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS open_amo
				, SUM(CASE WHEN (aa.vol >= 0 AND aa.gttid = 5) AND date(trans_date) >= date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS grn_qty
				, SUM(CASE WHEN (aa.vol >= 0 AND aa.gttid = 5) AND date(trans_date) >= date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS grn_amo
				, SUM(CASE WHEN (aa.vol >= 0 AND aa.gttid = 52) AND date(trans_date) >= date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS transfer_in_qty
				, SUM(CASE WHEN (aa.vol >= 0 AND aa.gttid = 52) AND date(trans_date) >= date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS transfer_in_amo
				, SUM(CASE WHEN (aa.vol >= 0 AND aa.gttid IN (20,53)) AND date(trans_date) >= date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS adj_in_qty
				, SUM(CASE WHEN (aa.vol >= 0 AND aa.gttid IN (20,53)) AND date(trans_date) >= date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS adj_in_amo
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid = 52) AND date(trans_date) >= date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS transfer_out_qty
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid = 52) AND date(trans_date) >= date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS transfer_out_amo
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid = 10) AND date(trans_date) >= date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS patient_out_qty
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid = 10) AND date(trans_date) >= date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS patient_out_amo
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid IN (20,53)) AND date(trans_date) >= date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS adj_out_qty
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid IN (20,53)) AND date(trans_date) >= date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS adj_out_amo
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid = 59) AND date(trans_date) >= date('$tgl1') THEN aa.vol*bb.isikecil ELSE 0 END)::NUMERIC AS ciu_out_qty
				, SUM(CASE WHEN (aa.vol < 0 AND aa.gttid = 59) AND date(trans_date) >= date('$tgl1') THEN aa.debet - aa.credit ELSE 0 END)::NUMERIC AS ciu_out_amo
				, get_avg_value_by_date_new(aa.kode_brg, date('$tgl2'))::NUMERIC AS close_wacc
				, SUM(aa.vol*bb.isikecil) AS close_qty
				--, SUM(aa.debet - aa.credit) AS close_amo
				, (get_avg_value_by_date_new(aa.kode_brg, date('$tgl2'))::NUMERIC * SUM(aa.vol * bb.isikecil)) AS close_amo
			FROM gl_transdetail aa
			INNER JOIN barang_satuan bb ON (aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan)
			INNER JOIN mst_barang cc ON (aa.kode_brg = cc.kode_brg)
			INNER JOIN mst_otoritas_d dd ON aa.kode_gk = dd.kode_otoritas_d
			INNER JOIN mst_golongan ee ON cc.kode_golbrg = ee.kode_golongan
			INNER JOIN mst_kel_brg ff ON cc.kel_brg = ff.kel_brg
			INNER JOIN barang_satuan gg ON cc.kode_brg = gg.kode_brg AND gg.isikecil = 1
			WHERE 1=1
				AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.kode_satuan IS NOT NULL 
				AND aa.reff_date IS NOT NULL AND aa.vol IS NOT NULL
				AND DATE(aa.trans_date) <= date('$tgl2')
				$addSQL
			GROUP BY aa.kode_brg, cc.kode_brg, aa.kode_gk, dd.kode_otoritas_d, ee.kode_golongan, ff.kel_brg, gg.bsid
			ORDER BY cc.nama_brg, dd.otoritas_d";

		if ($is_excel) {
			$rs = $base->dbQuery($sql);
		} else {
			$p = new TeraNavbar($base);
			$p->show_page_num = false;
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			for ($y = 0; $y < count($links); $y++) {
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT', $l);
		}
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$i = 1;
		$tpl->defineDynamicBlock(array('row'));
		if (!$rs || $rs->EOF) {
			$tpl->assign(array(
				'row' => '<tr><td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="center" colspan="27">Data tidak ditemukan...</td></tr>',
			));
		}

		$t_count = array();
		while (!$rs->EOF) {
			$cols = array_keys($rs->fields);

			$open_wacc = $rs->fields['open_wacc'];
			$rs->fields['open_amo'] = $open_wacc * $rs->fields['open_qty'];
			//$rs->fields['close_amo'] = $rs->fields['open_amo'] - abs($rs->fields['patient_out_amo']);

			foreach($cols AS $key) {
				if (!in_array($key, array('otoritas_d', 'kode_brg', 'nama_brg', 'golongan', 'kel_brg', 'kode_satuan'))) {
					$t_count[$key] += $rs->fields[$key];
					$rs->fields[$key] = $this->format_money($base, $rs->fields[$key]);
				}
			}
			$tpl->assignDynamic('row', array(
				'no' => $i++,
				'T_ROW' => '',
			));
			$tpl->assignDynamic('row', $rs->fields);

			$kode_brg = $rs->fields['kode_brg'];
			$rs->moveNext();

			$t_col = '';
			if ($kode_brg != $rs->fields['kode_brg']) {
				foreach($cols AS $key) {
					if (!in_array($key, array('otoritas_d', 'kode_brg', 'nama_brg', 'golongan', 'kel_brg', 'kode_satuan', 'open_wacc'))) {
						$t_col .= '<td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right" class="label">'.$this->format_money($base, $t_count[$key]).'</td>';
					}
				}

				$t_row = '<tr>
					<td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" colspan="8" align="right" class="label">TOTAL</td>
					'.$t_col.'
				</tr>';
				$tpl->assignDynamic('row', array(
					'T_ROW' => $t_row,
				));
			}

			$tpl->parseConcatDynamic('row');
		}


		$this->tpl = $tpl;
	} /*}}}*/

}
?>
