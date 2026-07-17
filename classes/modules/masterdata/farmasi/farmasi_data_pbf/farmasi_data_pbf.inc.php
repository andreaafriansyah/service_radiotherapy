<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup farmasi_data_pbf
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_data_pbf extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Data PBF";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_data_pbf(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Data PBF : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi Data PBF: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  
	function sub_farmasi_data_pbf($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_data_pbf_new.html');
		//$xls = $this->get_var('xls');
		//echo $xls = $$_REQUEST['xls'];
		//$tpl->defineDynamicBlock('row');
		$lab = $this->get_var('lab');
		$name=$this->get_var('name');
		$kode=$this->get_var('kode');
		$alamat=$this->get_var('alamat');
		$cari = $this->get_var('btn_search');
		$orderby= $this->get_var('cek');
		$mod= $this->get_var('mod');
		$tipe_tunai= $this->get_var('tipe_tunai','0');
		$coaid= $this->get_var('coaid');
		$coaid2= $this->get_var('coaid2');
		$status= $this->get_var('status', '0');
		$tipe= $this->get_var('tipe', 'x');
		$is_medis= $this->get_var('is_medis','t');
		


		if($this->get_var('from') == "keuangan") {
			$fromData = array(
					'ADD_DATA_MOD' => 'keuangan_add_data_pbf&from=keuangan'
				);
		} else {
			$fromData = array(
                                        'ADD_DATA_MOD' => 'farmasi_add_data_pbf'
				);
		}
		
		$tpl->assign($fromData);	

		if($mod == 'laboratory_set_rujukan')
			$from_lab = 't';
		//echo 'order:'.$orderby;
		//echo 'kode:'.$kode.'- btn_search: '.$cari.'- name: '.$name.'- alamat: '.$alamat.'- xls: '.$this->get_var('xls') ;
		$xls = $this->get_var('xls');
        if ($this->get_var('xls') == 'yes')
        {
	      // $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  // header('content-type: application/vnd.ms-excel');
		  // header('Content-Disposition: attachment; filename=PBF.xls');
	
		  // $filename = $base->kcfg['basedir']."/images/style.css";
		  // $fd       = fopen ($filename, "r");
		  // $css      = fread ($fd, filesize ($filename));
		  // fclose ($fd);
		  // $filename = $base->kcfg['basedir']."assets/styles/reset.css";
		  // $fd       = fopen ($filename, "r");
		  // $css     .= fread ($fd, filesize ($filename));
		  // fclose ($fd);
		  // $filename = $base->kcfg['basedir']."assets/styles/frame.css";
		  // $fd       = fopen ($filename, "r");
		  // $css     .= fread ($fd, filesize ($filename));
		  // fclose ($fd);
		  // $newtpl   = $base->_get_tpl('one_var.html');
		  // $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
		  // $newtpl->parseConcat();
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=PBF.xls');
			$tpl = $base->_get_tpl('farmasi_data_pbf_new_xls.html');
		}
		// else
		// {
		  $tpl->defineDynamicBlock(array('row'));
		// }		
		
	$header_print = $this->temp_kop_surat($base);
     	$header_excel = $this->temp_kop_excel($base);
     	$tpl->assign(array(
        	'header_print' => ($xls != 'yes') ?  $header_print : '',
        	'header_excel' => ($xls == 'yes') ? $header_excel : '',
		'TITLE' => ($xls == 'yes') ? 'Data Supplier' : '',
     	));
		
		if($lab=='t')
		{
			$addsql .= " AND is_lab='t' ";
		}
		
		if ($cari == "search" || $this->get_var('xls') == 'yes')
		{
			if ($kode != "")
			{
			  $addsql .= " AND upper(kode_supp) LIKE '".strtoupper($kode)."%' ";
			}
			
			if ($name != "")
			{
				$addsql .= " AND upper(nama_supp) LIKE '%".strtoupper($name)."%' ";
			}
			
			if ($alamat != "")
			{
				$addsql .= " AND upper(alamat_supp) LIKE '%".strtoupper($alamat)."%' ";
			}

			
			if ($tipe_tunai == "t")
			{
				$addsql .= " AND is_tunai = 't' ";

				if($coaid2!=''){
					$addsql .= "AND coaid_ap ='".$coaid2."'";
				}
			}
			else if ($tipe_tunai == "f")
			{
				$addsql .= " AND is_tunai != 't' ";

				if($coaid!=''){
					$addsql .= "AND coaid_ap ='".$coaid."'";
				}
			}
			else{
				$addsql .= "";
			}

			if ($status == "t")
			{
				$addsql .= " AND is_aktif = 't' ";
			}
			else if ($status == "f")
			{
				$addsql .= " AND is_aktif != 't' ";
			}

			

		}  
		if ($tipe!='x') {
			$addsql .= " AND is_medis = '".$tipe."'";
		}
		
		if ($orderby=='kode')
		{	$addsql .= " ORDER BY kode_supp ";
			$kodecek='checked="checked"';}
		else 
		{$addsql .= " ORDER BY nama_supp ";
		$namacek='checked="checked"';}
		
				
			$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), b.coaid
						FROM gl_coa a,setup_coa_supplier b
						WHERE  a.coaid = b.coaid AND a.is_del='f' AND b.is_tunai = 'f' AND a.allow_post IS TRUE AND b.is_del IS NOT TRUE
						ORDER BY a.coacode";
			$rs_coaid = $base->dbQuery($sql_coaid);
			$combcoaid = $rs_coaid->getMenu2('coaid', $coaid, true, 0, false, 'id="coaid" class="textbox" ');


			$sql_coaid2 = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), b.coaid
						FROM gl_coa a,setup_coa_supplier b
						WHERE  a.coaid = b.coaid AND a.is_del='f' AND b.is_tunai = 't' AND a.allow_post IS TRUE AND b.is_del IS NOT TRUE
						ORDER BY a.coacode";
			$rs_coaid2 = $base->dbQuery($sql_coaid2);
			$combcoaid2 = $rs_coaid2->getMenu2('coaid2', $coaid2, true, 0, false, 'id="coaid2" class="textbox" ');

			$rst = $base->dbQuery("SELECT 'ALL','x' UNION ALL SELECT 'Medis','t' UNION ALL SELECT 'Logistik','f'");
			$CBTIPE = $rst->getMenu2('tipe', $tipe, true, 0, false, 'id="tipe" class="textbox" ');

		$tpl->assign(array(
			'CBTIPE'	=> $CBTIPE,
			'Kode PBF'=>$base->getLang('Kode PBF'),						   
			'CARI'		=> $base->getLang('  CARI  '),
			'Data PBF'		=> ($lab=='t')?$base->getLang('Laboratory Rujukan'):$base->getLang('Data Supplier'),
			'Nama PBF'		=>($lab=='t')?$base->getLang('Nama Laboratory'):$base->getLang('Nama Supplier'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Kode PBF'		=> ($lab=='t')?$base->getLang('Kode Laboratory'):$base->getLang('Kode Supplier'),
			'Kode'		=> $base->getLang('Kode'),
			'Kota'		=> $base->getLang('Kota'),
			'Kode Post'		=> $base->getLang('Kode Post'),
			'Keterangan'		=> $base->getLang('Keterangan'),
			'Nama'		=> $base->getLang('Nama'),
			'Telepon'		=> $base->getLang('Telepon'),
			'TAMBAH'		=> $base->getLang('TAMBAH'),
			'HandPhone'		=> $base->getLang('HandPhone'),
			'Coa Name'		=> $base->getLang('Coa Name'),
			'FAX'		=> $base->getLang('FAX'),
			'Limit Amount'		=> $base->getLang('Limit Amount'),
			'Kontak Person'		=> $base->getLang('Kontak Person'),
			'VNAMA'		=> $name,
			'Valamat'		=> $alamat,
			'VKODE'		=> $kode,
			'VCEK1'		=>$kodecek,
			'VCEK2'		=>$namacek,
			'LAB'		=> $lab,
			'is_medis'		=> $is_medis,
			'VTIPE_TUNAI0'	=>$tipe_tunai == '0' ? 'checked="checked"' : '',
			'VTIPE_TUNAI1'	=>$tipe_tunai == 't' ? 'checked="checked"' : '',
			'VTIPE_TUNAI2'	=>$tipe_tunai == 'f' ? 'checked="checked"' : '',
			'VSTATUS0'	=>$status == '0' ? 'checked="checked"' : '',
			'VSTATUS1'	=>$status == 't' ? 'checked="checked"' : '',
			'VSTATUS2'	=>$status == 'f' ? 'checked="checked"' : '',
			'VCOAID'	=> $combcoaid,
			'VCOAID2'	=> $combcoaid2
		));
		$sql = "SELECT is_tunai, CONCAT(gl_coa.coacode,' :: ', gl_coa.coaname) as coa, trim(kode_supp) as kode_supp, 
								mst_supplier.kode_pos , 
								mst_supplier.nama_supp , 
								mst_supplier.kota_supp , 
								mst_supplier.kontak_person , 
								mst_supplier.ket , 
								mst_supplier.kode_suppnew , 
								mst_supplier.fax, 
								mst_supplier.judul , 
								mst_supplier.level , 
								mst_supplier.alamat_supp2 , 
								mst_supplier.alamat_supp ,
								mst_supplier.tlp, 
								mst_supplier.hp , 
								mst_supplier.coid , 
								mst_supplier.coaid_ap , 
								mst_supplier.limitamount,     
								mst_supplier.npwp,
								mst_supplier.is_aktif,
								mst_supplier.is_medis,
								CONCAT_WS(' - ', NULLIF(bank, ''), no_rekening) AS info_bank 
						from mst_supplier 
						left join gl_coa on (gl_coa.coaid = mst_supplier.coaid_ap)
						where coid is not null 
						AND is_medis = '".$is_medis."'
						$addsql ";
		/*				where upper(alamat_supp) LIKE '%".strtoupper($alamat)."%'
									AND upper(nama_supp) LIKE '%".strtoupper($name)."%'
									AND upper(kode_supp) LIKE '%".strtoupper($kode)."%'
						ORDER BY nama_supp";
		
		echo '<PRE>';
		echo $sql;
		echo '</PRE>';
		*/
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
    		$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
	  	$maxnum = 30;
		//$rs = $p->Execute($sql,$maxnum,$maxnum);
		
            if ($this->get_var('xls') == 'yes')
            {
                 $rs = $base->dbquery($sql); //ngga ada paging
				 
            }
         	else
			{
			  $rs = $p->Execute($sql,($base->kcfg['maxnum']*3),($base->kcfg['maxnum']*3));
			  //$rs = $p->Execute($sql,$maxnum,$maxnum);
			}
            		
		
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		if($rs->EOF)
		{
			$tpl->assign('row','tidak ada data');
		}
		
		
		//select coaname from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode
		if($mod=="farmasi_data_pbf"){
			$modedit = "farmasi_add_data_pbf"; 
		}elseif($mod=="keuangan_data_pbf"){
			$modedit = "keuangan_add_data_pbf&from=keuangan"; 
		}else{
			$modedit = $mod;
		} 
		$no=1*$arr['row']*30;
		$det=0;
		while(!$rs->EOF)
		{
		    
			// $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&cmd=farmasi_add_data_pbf&act=2&id=".$rs->fields['kode_supp']."&lab=".$from_lab."','2');\"></a>";
			if($rs->fields['is_aktif'] == "t")
				//Ini Mengganti Icon Dan is_aktif = f (Untuk Menonaktifkan)
				$fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=farmasi_add_data_pbf&act=3&is_aktif=f&main=t&lab=".$from_lab."','3','f');\"></a>";	
			else if($rs->fields['is_aktif'] == "f")
				//Ini Mengganti Icon Dan is_aktif = T (Untuk Mengaktifkan)
				$fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/check.png' onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=farmasi_add_data_pbf&act=3&is_aktif=t&main=t&lab=".$from_lab."','3','t');\"></a>";

			$fungsi = "<input class=\"btn btn-default\" onClick=\"confirm_fungtion('?mod=".$modedit."&cmd=farmasi_add_data_pbf&act=2&id=".$rs->fields['kode_supp']."&lab=".$from_lab."','2');\" type=\"button\" name=\"btn_add\" value=\"EDIT\">";

			if($rs->fields['is_aktif'] == "t"){
				//Ini Mengganti Icon Dan is_aktif = f (Untuk Menonaktifkan)
				$fungsi .= "<input class=\"btn btn-default\"  onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=farmasi_add_data_pbf&act=3&is_aktif=f&main=t&lab=".$from_lab."','3','f');\" type=\"button\" name=\"btn_add\" value=\"NONAKTIFKAN\">";
				$bg = '';
			}else if($rs->fields['is_aktif'] == "f"){
				//Ini Mengganti Icon Dan is_aktif = T (Untuk Mengaktifkan)
				$fungsi .= "<input class=\"btn btn-default\"  onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=farmasi_add_data_pbf&act=3&is_aktif=t&main=t&lab=".$from_lab."','3','t');\" type=\"button\" name=\"btn_add\" value=\"AKTIFKAN\">";
				$bg = '#ffc2b4';
			}


			$no++;
			$det++;
			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
			$tpl->assignDynamic('row',array(
				'bg'		=> $bg,
				'VNO'		=> $no,
				'VDET'		=> $det,
				'VKODE'		=> $rs->fields['kode_supp'],
				'VNAME'		=> $rs->fields['nama_supp'],
				'VALAMAT'		=> $rs->fields['alamat_supp'],
				'VKOTA'		=> $rs->fields['kota_supp'],
				'VKODE_POS'		=> $rs->fields['kode_pos'],
				'VTELEPONE'		=> $rs->fields['tlp'],
				'FUNGSI'		=> $fungsi,
				'VKONTAK_PERSON'		=> $rs->fields['kontak_person'],
				'VHP'		=> $rs->fields['hp'],
				'VFAX'		=> $rs->fields['fax'],
				'VKETERANGAN'		=> $rs->fields['ket'],
				'VCOA_NAME'		=> $coa_name,
				'VLIMIT_AMOUNT'		=> $rs->fields['limitamount'],
				'VTIPETUNAI'		=> ($rs->fields['is_tunai'] == "t") ? 'Tunai' : 'Non Tunai',
				'VTIPE'		=> ($rs->fields['is_medis'] == "t") ? 'Medis' : 'Umum/Logistik',
				'VCOA'			=> $rs->fields['coa'],
				'VSTATUS'		=> ($rs->fields['is_aktif'] == "t") ? 'Aktif' : 'Nonaktif',
				'VNOREK'		=> $rs->fields['info_bank'] ? $rs->fields['info_bank'] : '-',
							
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
    // if ($this->get_var('xls') == 'yes')
    // {
    //     $tpl->assign("PREVNEXT"," ");  
    //   $newtpl->assign("PREVNEXT"," ");  
    //   $newtpl->assign('ONE',$tpl,'template');
    //   $newtpl->parseConcat();
    //   $newtpl->assign('ONE','</body></html>');
    //   $newtpl->parseConcat();
    //   $newtpl->echoParsedPage();
    //   exit;
    // }
     
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/



	function sub_farmasi_data_pbfOLD15082020($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_data_pbf.html');
		//$xls = $this->get_var('xls');
		//echo $xls = $$_REQUEST['xls'];
		//$tpl->defineDynamicBlock('row');
		$lab = $this->get_var('lab');
		$name=$this->get_var('name');
		$kode=$this->get_var('kode');
		$alamat=$this->get_var('alamat');
		$cari = $this->get_var('btn_search');
		$orderby= $this->get_var('cek');
		$mod= $this->get_var('mod');
		
		if($mod == 'laboratory_set_rujukan')
			$from_lab = 't';
		//echo 'order:'.$orderby;
		//echo 'kode:'.$kode.'- btn_search: '.$cari.'- name: '.$name.'- alamat: '.$alamat.'- xls: '.$this->get_var('xls') ;
        if ($this->get_var('xls') == 'yes')
        {
	      $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=PBF.xls');
	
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
		}
		else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}		
		
		
		if($lab=='t')
		{
			$addsql .= " AND is_lab='t' ";
		}
		
		if ($cari == "search" || $this->get_var('xls') == 'yes')
		{
			if ($kode != "")
			{
			  $addsql .= " AND upper(kode_supp) LIKE '".strtoupper($kode)."%' ";
			}
			
			if ($name != "")
			{
				$addsql .= " AND upper(nama_supp) LIKE '%".strtoupper($name)."%' ";
			}
			
			if ($alamat != "")
			{
				$addsql .= " AND upper(alamat_supp) LIKE '%".strtoupper($alamat)."%' ";
			}

		}  
		
		if ($orderby=='kode')
		{	$addsql .= " ORDER BY kode_supp ";
			$kodecek='checked="checked"';}
		else 
		{$addsql .= " ORDER BY nama_supp ";
		$namacek='checked="checked"';}
		
				
		
		$tpl->assign(array(
			'Kode PBF'=>$base->getLang('Kode PBF'),						   
			'CARI'		=> $base->getLang('  CARI  '),
			'Data PBF'		=> ($lab=='t')?$base->getLang('Laboratory Rujukan'):$base->getLang('Data PBF'),
			'Nama PBF'		=>($lab=='t')?$base->getLang('Nama Laboratory'):$base->getLang('Nama PBF'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Kode PBF'		=> ($lab=='t')?$base->getLang('Kode Laboratory'):$base->getLang('Kode PBF'),
			'Kode'		=> $base->getLang('Kode'),
			'Kota'		=> $base->getLang('Kota'),
			'Kode Post'		=> $base->getLang('Kode Post'),
			'Keterangan'		=> $base->getLang('Keterangan'),
			'Nama'		=> $base->getLang('Nama'),
			'Telepon'		=> $base->getLang('Telepon'),
			'TAMBAH'		=> $base->getLang('TAMBAH'),
			'HandPhone'		=> $base->getLang('HandPhone'),
			'Coa Name'		=> $base->getLang('Coa Name'),
			'FAX'		=> $base->getLang('FAX'),
			'Limit Amount'		=> $base->getLang('Limit Amount'),
			'Kontak Person'		=> $base->getLang('Kontak Person'),
			'VNAMA'		=> $name,
			'Valamat'		=> $alamat,
			'VKODE'		=> $kode,
			'VCEK1'		=>$kodecek,
			'VCEK2'		=>$namacek,
			'LAB'		=> $lab,
		));
		$sql = "SELECT trim(kode_supp) as kode_supp, 
								kode_pos , 
								nama_supp , 
								kota_supp , 
								kontak_person , 
								ket , 
								kode_suppnew , 
								fax, 
								judul , 
								level , 
								alamat_supp2 , 
								alamat_supp ,
								tlp, 
								hp , 
								coid , 
								coaid_ap , 
								limitamount,     
								npwp 
						from mst_supplier 
						where coid is not null $addsql ";
		/*				where upper(alamat_supp) LIKE '%".strtoupper($alamat)."%'
									AND upper(nama_supp) LIKE '%".strtoupper($name)."%'
									AND upper(kode_supp) LIKE '%".strtoupper($kode)."%'
						ORDER BY nama_supp";
		
		echo '<PRE>';
		echo $sql;
		echo '</PRE>';
		*/
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
    		$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
	  	$maxnum = 30;
		//$rs = $p->Execute($sql,$maxnum,$maxnum);
		
            if ($this->get_var('xls') == 'yes')
            {
                 $rs = $base->dbquery($sql); //ngga ada paging
				 
            }
         	else
			{
			  $rs = $p->Execute($sql,($base->kcfg['maxnum']*3),($base->kcfg['maxnum']*3));
			  //$rs = $p->Execute($sql,$maxnum,$maxnum);
			}
            		
		
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		if($rs->EOF)
		{
			$tpl->assign('row','tidak ada data');
		}
		
		
		//select coaname from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode
		if($mod=="farmasi_data_pbf") $modedit = "farmasi_add_data_pbf"; else $modedit = $mod;
		$no=1*$arr['row']*30;
		$det=0;
		while(!$rs->EOF)
		{
		    
			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&cmd=farmasi_add_data_pbf&act=2&id=".$rs->fields['kode_supp']."&lab=".$from_lab."','2');\"></a>";
			$fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=farmasi_add_data_pbf&act=3&main=t&lab=".$from_lab."','3');\"></a>";	
			$no++;
			$det++;
			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VDET'		=> $det,
				'VKODE'		=> $rs->fields['kode_supp'],
				'VNAME'		=> $rs->fields['nama_supp'],
				'VALAMAT'		=> $rs->fields['alamat_supp'],
				'VKOTA'		=> $rs->fields['kota_supp'],
				'VKODE_POS'		=> $rs->fields['kode_pos'],
				'VTELEPONE'		=> $rs->fields['tlp'],
				'FUNGSI'		=> $fungsi,
				'VKONTAK_PERSON'		=> $rs->fields['kontak_person'],
				'VHP'		=> $rs->fields['hp'],
				'VFAX'		=> $rs->fields['fax'],
				'VKETERANGAN'		=> $rs->fields['ket'],
				'VCOA_NAME'		=> $coa_name,
				'VLIMIT_AMOUNT'		=> $rs->fields['limitamount'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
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
     
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/
	

function _createRandomKode($base) /*{{{*/
	{
    $chars = "abcdefghijkmnopqrstuvwxyz023456789";
    srand((double)microtime()*1000000);
    $i = 0;
    $pass = '' ;

    while ($i <= 7) {
        $num = rand() % 33;
        $tmp = substr($chars, $num, 1);
        $pass = $pass . $tmp;

        $i++;
    }

    return $pass;
} /*}}}*/

	function sub_farmasi_add_data_pbf ($base) /*{{{*/
	{
		
		$kode = $this->get_var('id');
		$nama = $this->get_var('nama');
		$npwp = $this->get_var('npwp');
		$alamat = $this->get_var('alamat');
		$kode_pos = $this->get_var('kode_pos');

		$kota = $this->get_var('kota');
		$tlpn = $this->get_var('tlpn');
		$fax = $this->get_var('fax');
		$hp = $this->get_var('hp');
		$ket = $this->get_var('ket');
		$limit = $this->get_var('limit');
		$coaid = $this->get_var('coaid');
		$izin_edar = $this->get_var('izin_edar');
    $email = $this->get_var('email');
        $is_tunai = $this->get_var('is_tunai','f');
        $is_medis = $this->get_var('is_medis','t');
		$kontak = $this->get_var('kontak');
		$kode_supp = $this->_createRandomKode($base);
		$kode_supp = strtoupper(substr($kode_supp, 0, 4));
		$is_lab = $this->get_var('tsupp', 'f');
		$duedate = $this->get_var('duedate', '30');
			$izin_edar = $rs_load->fields['izin_edar'];

		if ($kode != ''  && $this->get_var('main') != 't')
		{
			$sq_load = "SELECT * FROM mst_supplier WHERE kode_supp = '".$kode."'";
		//	$this->myprint_r($sq_load);
			$rs_load = $base->dbQuery($sq_load);

			$nama = $rs_load->fields['nama_supp'];
			$npwp = $rs_load->fields['npwp'];
			$alamat = $rs_load->fields['alamat_supp'];
			$kode_pos = $rs_load->fields['kode_pos'];
			$kota = $rs_load->fields['kota_supp'];
			$tlpn = $rs_load->fields['tlp']; 
			$fax = $rs_load->fields['fax'];
			$is_fixed_asset = $rs_load->fields['is_fixed_asset'];
			$hp = $rs_load->fields['hp'];
			$ket = $rs_load->fields['ket'];
			$limit = $rs_load->fields['limitamount'];
			$kode_supp_asset = $rs_load->fields['kode_supp_fixed_asset'];
			$coaid = $rs_load->fields['coaid_ap'];
            $is_tunai = $rs_load->fields['is_tunai'];
            $is_medis = $rs_load->fields['is_medis'];
			$kontak = $rs_load->fields['kontak_person'];
			$kode_supp = $rs_load->fields['kode_supp'];
			$is_lab = $rs_load->fields['is_lab'];
			$bank_pbf = $rs_load->fields['bank_pbf'];
			$atas_nama = $rs_load->fields['atas_nama'];
			$rek_pbf = $rs_load->fields['rek_pbf'];
			$duedate = $rs_load->fields['duedate'];
			$izin_edar = $rs_load->fields['izin_edar'];
      $email = $rs_load->fields['email'];

			$addw = "";
		}else{
			$addw = " AND b.is_tunai = '".$is_tunai."'";
		}

		/*$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
						FROM gl_coa a
						WHERE a.allow_post IS TRUE AND a.coacode LIKE '211%' OR a.coacode LIKE '1111%' OR a.coacode LIKE '1112%'
						ORDER BY a.coacode";*/

		$sql_coaid_lampau = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
					FROM gl_coa a
					WHERE  a.is_del='f' AND a.allow_post IS TRUE AND a.coacode LIKE '211%' OR a.coacode LIKE '1111%' OR a.coacode LIKE '1112%' OR a.coacode = '11100100' OR a.coacode = '11140100'
					OR (a.parent_coaid = 5224 OR a.parent_coaid IN (SELECT a.coaid FROM gl_coa a WHERE a.parent_coaid = 5224 ))
					OR a.coacode IN ('22120300', '22120400', '22120500')
					ORDER BY a.coacode";

		# start coa ambil dari settingan master supplier - isal (7 april 2020)

		$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), b.coaid
						FROM gl_coa a,setup_coa_supplier b
						WHERE  a.coaid = b.coaid AND a.is_del='f' AND a.allow_post IS TRUE AND b.is_del IS NOT TRUE 
						$addw
						ORDER BY a.coacode";

		$rs_coaid = $base->dbQuery($sql_coaid);

		$cek_transaksi = $base->dbGetOne("SELECT count(kode_supp) FROM spb_gudang_besar where kode_supp='".$kode_supp."'");

		if($cek_transaksi > 0){
			$combcoaid = $base->dbGetOne("SELECT coaname from gl_coa where coaid=".$coaid).' <p1 style="color:red;font-weight:bold;"> [ Data PBF Sudah Ada Transaksi ]</p1>'.$rs_coaid->getMenu2('coaid', $coaid, false, 0, false, 'id="coaid" class="textbox" style="display:none;"');
			$disp_id   = '';
			$disp_pembayaran = 'style="display:none;"';
			$disp_pembayaran2 = '';
		}
		else{
			$combcoaid = $rs_coaid->getMenu2('coaid', $coaid, false, 0, false, 'id="coaid" class="textbox" ');
			$disp_id   = 'id="td_coa"';
			$disp_pembayaran = '';
			$disp_pembayaran2 = 'style="display:none;"';
		}

		# end coa ambil dari settingan master supplier - isal (7 april 2020)

		// $combcoaid = $rs_coaid->getMenu2('coaid', $coaid, true, 0, true, 'id="coaid" class="textbox" onclick="cek_coa();"');

		if ($this->get_var('main') == 't' && $this->get_var('act') == '1')
		{

			if (!function_exists('json_encode'))
			{
		   		function json_encode ($data)
				{
	        		$json = New Services_JSON();
	        		return ($json->encode($data));
		    	}
			}

			// Future-friendly json_decode
			if (!function_exists('json_decode'))
			{
	    		function json_decode ($data)
				{
        			$json = New Services_JSON();
        			return ($json->decode($data));
    			}
			}


			/* [05/08/2020] CEK DULU APAKAH KODENYA SUDAH ADA: */
			$search_code = $base->dbGetone("SELECT kode_supp FROM mst_supplier WHERE kode_supp = '{$this->get_var('kode_supp')}'");
			if($search_code != "") {
				$res['status']	= 'failed';
				$res['message']	= 'Kode Supplier Sudah Ada';
			} else

			if ($nama == "")
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'Nama Supplier Harus Di Isi !!!';
	      	}
			else if ($coaid == "")
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'COA ID MASIH KOSONG !!!';
	      	}
		    else
			{
				if ($this->get_var('kode_supp') == "")
				{
					$create_new_kode = $base->dbGetOne("SELECT NEXTVAL('mst_supplier_coid_seq'::regclass)");
					$create_new_kode = "S" . $create_new_kode;
				}
				else
					$create_new_kode = $this->get_var('kode_supp');

				$data['kode_supp'] 		= $create_new_kode;
				$data['nama_supp'] 		= $this->get_var('nama');
				$data['npwp'] 			= $this->get_var('npwp');
				$data['alamat_supp'] 	= $this->get_var('alamat');
				$data['kode_pos'] 		= $this->get_var('kode_pos');
				$data['kota_supp'] 		= $this->get_var('kota');
				$data['tlp'] 			= $this->get_var('tlpn');
				$data['fax'] 			= $this->get_var('fax');
				$data['hp'] 			= $this->get_var('hp');
				$data['ket'] 			= $this->get_var('ket');
				$data['limitamount'] 	= $this->get_var('limit');
				$data['coaid_ap'] 		= $this->get_var('coaid');
                $data['is_tunai'] 		= $this->get_var('is_tunai');
                $data['is_medis'] 		= $this->get_var('is_medis');
                $data['kode_supp_fixed_asset'] = $this->get_var('kode_supp_asset');
				$data['kontak_person']	= $this->get_var('kontak');
				$data['is_fixed_asset'] = $this->get_var('is_fixed_asset');
				$data['is_lab'] 		= $is_lab;
				$data['bank'] 			= $data['bank_pbf']		= $this->get_var('bank_pbf');
				$data['atas_nama'] 		= $this->get_var('atas_nama');
				$data['rek_pbf'] 		= $data['no_rekening']	= $this->get_var('rek_pbf');
				$data['duedate'] 		=  $this->get_var('duedate','30');
				$data['izin_edar'] 		=  $this->get_var('izin_edar');	
        $data['email']    =  $this->get_var('email');

				$sql = "SELECT * FROM mst_supplier WHERE 1 = 2";
				$rs = $base->dbQuery($sql);
				$sql_add = $base->db->getInsertSQL($rs, $data);
				$rs = $base->dbQuery($sql_add);

				if ($rs) {
					$res['status']	= 'ok';
					$res['message']	= 'Data Berhasil Disimpan';

					//Pengiriman data supplier ke hamster
					$apiResult = $this->_sendVendorToExternalAPI($create_new_kode,$this->get_var('nama'),$base);

					if (!$apiResult['success']) {
						$res['api_warning'] = 'Supplier tersimpan, namun gagal sinkronisasi ke vendor eksternal.';
					}
				}
				else
				{
					$res['status']	= 'failed';
					$res['message']	= 'Gagal Input Data...??';
				}
			}

			echo json_encode($res);
			die();
		}

		if ($this->get_var('main') == 't' && $this->get_var('act') == '2')
		{

			if ($nama == "")
			{
		        $res['status']	= 'failed';
				$res['message']	= 'Nama Supplier Harus Di Isi !!!';
		    }
			else if ($coaid == "")
			{
		    	$res['status']	= 'failed';
				$res['message']	= 'COA ID MASIH KOSONG !!!';
		    }
		    else
		    {
				$sql = "UPDATE mst_supplier
						SET nama_supp = '".$nama."',
							npwp = '".$npwp."',
							alamat_supp = '".$alamat."',
							kode_pos = '".$kode_pos."',
							kota_supp = '".$kota."',
							tlp = '".$tlpn."',
							fax = '".$fax."',
							is_tunai = '".$is_tunai."',
							is_medis = '".$is_medis."',
							hp = '".$hp."',
							ket = '".$ket."',
							limitamount = '".$limit."',
							coaid_ap = '".$coaid."',
							kontak_person = '".$kontak."',
							is_lab = '".$is_lab."',
							rek_pbf = '".$this->get_var('rek_pbf')."',
							no_rekening = '".$this->get_var('rek_pbf')."',
							bank_pbf = '".$this->get_var('bank_pbf')."',
							bank = '".$this->get_var('bank_pbf')."',
							atas_nama = '".$this->get_var('atas_nama')."',
							is_fixed_asset='".$this->get_var('is_fixed_asset')."',
							kode_supp_fixed_asset = '".$this->get_var('kode_supp_asset')."',
							izin_edar = '".$this->get_var('izin_edar')."',
              email = '".$this->get_var('email')."',
							duedate='$duedate'
					WHERE kode_supp = '".$kode."'";
				$rs = $base->dbQuery($sql);

				if ($rs)
				{
					$res['status']	= 'ok';
					$res['message']	= 'Data Berhasil Dirubah';
				}
				else
				{
					$res['status']	= 'failed';
					$res['message']	= 'Gagal Rubah Data...??';
				}
			}

			echo json_encode($res);
			die();
		}

		if ($this->get_var('main') == 't' && $this->get_var('act') == '3')
		{
/*            $cek_exist = $base->dbGetOne("(SELECT kode_supp FROM spb_gudang_kecil_d WHERE kode_supp = '{$kode}' LIMIT 1)
                                          UNION ALL
                                         (SELECT kode_supp FROM spb_gudang_besar WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp FROM approval_proses_d WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp_app FROM approval_proses_d WHERE kode_supp_app ='{$kode}')");
            if ($cek_exist != '')
            {
                $res['status']	= 'failed';
                $res['message']	= 'Data Supplier yang telah digunakan tidak bisa dihapus. Proses Hapus Supplier ditolak !';
            }
            else
            {
                $sql = "DELETE FROM mst_supplier WHERE kode_supp = '".$kode."'";
    			$rs = $base->dbQuery($sql);

    			if ($rs)
    			{
    				$res['status']	= 'ok';
    				$res['message']	= 'Data Berhasil diHapus';
    			}
    			else
    			{
    				$res['status']	= 'failed';
    				$res['message']	= 'Gagal Hapus Data...??';
    			}
            }

			echo json_encode($res);
die();*/

			$query = $base->dbQuery("UPDATE mst_supplier SET is_aktif = '{$this->get_var('is_aktif')}' WHERE kode_supp = '{$kode}'");
            if($query) {
            		$res['status']	= 'ok';
            		if($this->get_var('is_aktif') == "t") $typeStatus = "Diaktifkan"; else $typeStatus = "Dinonaktifkan";
    				$res['message']	= "Data Berhasil {$typeStatus}";
            } else {
    				$res['status']	= 'failed';
    				$res['message']	= 'Gagal';
    			}
			echo json_encode($res);
			die();
		}

		$tpl = $base->_get_tpl('farmasi_add_data_pbf.html');

		$from_lab = $this->get_var('lab');

		if ($from_lab == 't')
			$lab_check = "checked='checked'";
		else
		{
			if ($is_lab == 't')
				$lab_check = "checked='checked'";
			else
				$lab_check = "";
		}


		if($this->get_var('from') == "keuangan") {
                        $fromData = array(
                                        'ADD_DATA_MOD' => 'keuangan_add_data_pbf&from=keuangan',
					'LIST_PBF_MOD' => 'keuangan_data_pbf'	
				);
                } else {
                        $fromData = array(
				'ADD_DATA_MOD' => 'farmasi_add_data_pbf',
					'LIST_PBF_MOD' => 'farmasi_data_pbf'

                                );
                }
		$tpl->assign($fromData);


		//PILIH BANK
		$list_bank = $this->get_var('list_bank');
		$sql_bank = "SELECT coname, coid FROM company0 WHERE is_bank = 't' AND is_valid = 't'";
		$rb = $base->dbQuery($sql_bank);
		$cb_bank = $rb->getMenu2('list_bank', $list_bank, true, false, 0, "class='textboxt");

		if($this->get_var('act') == 1) {
			$tpl->assign(array(
				'PBFCODE_ATTR' => '',
				'MAXBTN_STYLE'	=> ''
				)); // Pas Tambah Data KODE nya bisa custom
		} else if($this->get_var('act') == 2) {
			$tpl->assign(array(
				'PBFCODE_ATTR' => 'readonly="readonly"',
				'MAXBTN_STYLE'	=> 'display: none;'
			)); // Pas Edit Data KODE nya hanya readonly
		}

		$tpl->assign(array(
			'DISP_PEMBAYARAN'	=> $disp_pembayaran,
			'DISP_PEMBAYARAN2'	=> $disp_pembayaran2,
			'DISP_ID'			=> $disp_id,
			'Bank PBF'			=> $cb_bank,
			'Data PBF'		 	=> ($from_lab == 't') ? $base->getLang('Laboratory Rujukan') : $base->getLang('Data Supplier'),
			'Nama PBF'		 	=> ($from_lab == 't') ? $base->getLang('Nama Laboratory') : $base->getLang('Nama Supplier'),
			'Kode PBF'		 	=> ($from_lab == 't') ? $base->getLang('Kode Laboratory') : $base->getLang('Kode Supplier'),
			'Alamat PBF'	 	=> $base->getLang('Alamat Supplier'),
			'Kota'		     	=> $base->getLang('Kota'),
			'Kode Principal' 	=> $base->getLang('Kode Principal'),
			'Kota'		     	=> $base->getLang('Kota'),
			'ID'		     	=> $kode,
			'rek_pbf'		 	=> $rek_pbf,
			'atas_nama'		 	=> $atas_nama,
			'bank_pbf'		 	=> $bank_pbf,
			'vizin_edar'		=> $izin_edar,
      'vemail'    => $email,
			'Kode Pos'		 	=> $base->getLang('Kode Pos'),
			'Keterangan'	 	=> $base->getLang('Keterangan'),
			'Batal'		     	=> $base->getLang('Batal'),
			'Simpan'		 	=> $base->getLang('Simpan'),
			'Limit Amount'	 	=> $base->getLang('Limit Amount'),
			'Tlp PBF'		 	=> ($from_lab == 't') ? $base->getLang('Tlp Laboratory') : $base->getLang('Tlp Supplier'),
			'Fax'		     	=> $base->getLang('Fax'),
			'HandPhone'		 	=> $base->getLang('HandPhone'),
			'Kontak Person'	 	=> $base->getLang('Kontak Person'),
			'Type Supplier'	 	=> $base->getLang('Type Supplier'),
            'Pembayaran Tunai'	=> $base->getLang('Pembayaran Tunai'),
			'VNAMA'		       	=> $nama,
			'VNPWP'		       	=> $npwp,
			'VADDRESS'		   	=> $alamat,
			'VKOTA'		       	=> $kota,
			'VKODE_POS'		   	=> $kode_pos,
			'ACT'		       	=> $this->get_var('act'),
			'VKET'		       	=> $ket,
			'VKONTAK'		   	=> $kontak,
			'VCOAID'		   	=> $combcoaid,
			'VLIMIT'		   	=> $limit,
			'VTLPN'		       	=> $tlpn,
			'VFAX'		       	=> $fax,
			'VHP'		       	=> $hp,
			'VKODE'            	=> $kode_supp,
            'VCEK1'            	=> ($is_tunai == 't') ? "checked='checked'" : "",
            'VCEK2'            	=> ($is_tunai != 't') ? "checked='checked'" : "",
            'VMEDIS'       => ($is_medis == 'f') ? "Umum (Logistik)" : "Medis",
            'is_medis' 	 	=> $is_medis,
            'VCEK_MEDIS1' 	 	=> ($is_medis == 't') ? "checked='checked'" : "",
            'VCEK_MEDIS2'       => ($is_medis == 'f') ? "checked='checked'" : "",
            'VDISP_MED1' 	 	=> ($is_medis == 't') ? 'style="display:"' : 'style="visibility:hidden;"',
            'VDISP_MED2'       => ($is_medis == 'f') ? 'style="display:"' : 'style="visibility:hidden;"',
			'VCHK'				=> $lab_check,
			'FROM_LAB'			=> $from_lab,
			'FIX1'				=> ($is_fixed_asset == 1) ? "checked='checked'":"",
			'FIX2'				=> ($is_fixed_asset == 0) ? "checked='checked'":"",
			'duedate'			=> $duedate,
			'vkode_supp_asset'=> $kode_supp_asset,
			'VPEMBAYARAN'		=> $is_tunai == 't' ? 'Ya' : 'Tidak',
		));

		$this->tpl = $tpl;
  	} /*}}}*/

	function sub_farmasi_add_data_pbf_21april2020 ($base) /*{{{*/
	{
		$kode = $this->get_var('id');
		$nama = $this->get_var('nama');
		$npwp = $this->get_var('npwp');
		$alamat = $this->get_var('alamat');
		$kode_pos = $this->get_var('kode_pos');

		$kota = $this->get_var('kota');
		$tlpn = $this->get_var('tlpn');
		$fax = $this->get_var('fax');
		$hp = $this->get_var('hp');
		$ket = $this->get_var('ket');
		$limit = $this->get_var('limit');
		$coaid = $this->get_var('coaid');
        $is_tunai = $this->get_var('is_tunai');
		$kontak = $this->get_var('kontak');
		$kode_supp = $this->_createRandomKode($base);
		$kode_supp = strtoupper(substr($kode_supp, 0, 4));
		$is_lab = $this->get_var('tsupp', 'f');
		$duedate = $this->get_var('duedate', '30');

		if ($kode != ''  && $this->get_var('main') != 't')
		{
			$sq_load = "SELECT * FROM mst_supplier WHERE kode_supp = '".$kode."'";
		//	$this->myprint_r($sq_load);
			$rs_load = $base->dbQuery($sq_load);

			$nama = $rs_load->fields['nama_supp'];
			$npwp = $rs_load->fields['npwp'];
			$alamat = $rs_load->fields['alamat_supp'];
			$kode_pos = $rs_load->fields['kode_pos'];
			$kota = $rs_load->fields['kota_supp'];
			$tlpn = $rs_load->fields['tlp']; 
			$fax = $rs_load->fields['fax'];
			$is_fixed_asset = $rs_load->fields['is_fixed_asset'];
			$hp = $rs_load->fields['hp'];
			$ket = $rs_load->fields['ket'];
			$limit = $rs_load->fields['limitamount'];
			$kode_supp_asset = $rs_load->fields['kode_supp_fixed_asset'];
			$coaid = $rs_load->fields['coaid_ap'];
            $is_tunai = $rs_load->fields['is_tunai'];
			$kontak = $rs_load->fields['kontak_person'];
			$kode_supp = $rs_load->fields['kode_supp'];
			$is_lab = $rs_load->fields['is_lab'];
			$bank_pbf = $rs_load->fields['bank_pbf'];
			$atas_nama = $rs_load->fields['atas_nama'];
			$rek_pbf = $rs_load->fields['rek_pbf'];
			$duedate = $rs_load->fields['duedate'];
		}

		/*$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
						FROM gl_coa a
						WHERE a.allow_post IS TRUE AND a.coacode LIKE '211%' OR a.coacode LIKE '1111%' OR a.coacode LIKE '1112%'
						ORDER BY a.coacode";*/

		$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
					FROM gl_coa a
					WHERE  a.is_del='f' AND a.allow_post IS TRUE AND a.coacode LIKE '211%' OR a.coacode LIKE '1111%' OR a.coacode LIKE '1112%' OR a.coacode = '11100100' OR a.coacode = '11140100'
					OR (a.parent_coaid = 5224 OR a.parent_coaid IN (SELECT a.coaid FROM gl_coa a WHERE a.parent_coaid = 5224 ))
					OR a.coacode IN ('22120300', '22120400', '22120500')
					ORDER BY a.coacode";

		$rs_coaid = $base->dbQuery($sql_coaid);
		$combcoaid = $rs_coaid->getMenu2('coaid', $coaid, true, 0, true, 'id="coaid" class="textbox" onclick="cek_coa();"');

		if ($this->get_var('main') == 't' && $this->get_var('act') == '1')
		{
			if (!function_exists('json_encode'))
			{
		   		function json_encode ($data)
				{
	        		$json = New Services_JSON();
	        		return ($json->encode($data));
		    	}
			}

			// Future-friendly json_decode
			if (!function_exists('json_decode'))
			{
	    		function json_decode ($data)
				{
        			$json = New Services_JSON();
        			return ($json->decode($data));
    			}
			}

			if ($nama == "")
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'Nama Supplier Harus Di Isi !!!';
	      	}
			else if ($coaid == "")
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'COA ID MASIH KOSONG !!!';
	      	}
		    else
			{
				if ($this->get_var('kode_supp') == "")
				{
					$create_new_kode = $base->dbGetOne("SELECT NEXTVAL('mst_supplier_coid_seq'::regclass)");
					$create_new_kode = "S" . $create_new_kode;
				}
				else
					$create_new_kode = $this->get_var('kode_supp');

				$data['kode_supp'] 		= $create_new_kode;
				$data['nama_supp'] 		= $this->get_var('nama');
				$data['npwp'] 			= $this->get_var('npwp');
				$data['alamat_supp'] 	= $this->get_var('alamat');
				$data['kode_pos'] 		= $this->get_var('kode_pos');
				$data['kota_supp'] 		= $this->get_var('kota');
				$data['tlp'] 			= $this->get_var('tlpn');
				$data['fax'] 			= $this->get_var('fax');
				$data['hp'] 			= $this->get_var('hp');
				$data['ket'] 			= $this->get_var('ket');
				$data['limitamount'] 	= $this->get_var('limit');
				$data['coaid_ap'] 		= $this->get_var('coaid');
                $data['is_tunai'] 		= $this->get_var('is_tunai');
                $data['kode_supp_fixed_asset'] = $this->get_var('kode_supp_asset');
				$data['kontak_person']	= $this->get_var('kontak');
				$data['is_fixed_asset'] = $this->get_var('is_fixed_asset');
				$data['is_lab'] 		= $is_lab;
				$data['bank'] 			= $data['bank_pbf']		= $this->get_var('bank_pbf');
				$data['atas_nama'] 		= $this->get_var('atas_nama');
				$data['rek_pbf'] 		= $data['no_rekening']	= $this->get_var('rek_pbf');
				$data['duedate'] 		=  $this->get_var('duedate','30');

				$sql = "SELECT * FROM mst_supplier WHERE 1 = 2";
				$rs = $base->dbQuery($sql);
				$sql_add = $base->db->getInsertSQL($rs, $data);
				$rs = $base->dbQuery($sql_add);

				if ($rs) {
					$res['status']	= 'ok';
					$res['message']	= 'Data Berhasil Disimpan';
				}
				else
				{
					$res['status']	= 'failed';
					$res['message']	= 'Gagal Input Data...??';
				}
			}

			echo json_encode($res);
			die();
		}

		if ($this->get_var('main') == 't' && $this->get_var('act') == '2')
		{
			if ($nama == "")
			{
		        $res['status']	= 'failed';
				$res['message']	= 'Nama Supplier Harus Di Isi !!!';
		    }
			else if ($coaid == "")
			{
		    	$res['status']	= 'failed';
				$res['message']	= 'COA ID MASIH KOSONG !!!';
		    }
		    else
		    {
				$sql = "UPDATE mst_supplier
						SET nama_supp = '".$nama."',
							npwp = '".$npwp."',
							alamat_supp = '".$alamat."',
							kode_pos = '".$kode_pos."',
							kota_supp = '".$kota."',
							tlp = '".$tlpn."',
							fax = '".$fax."',
							is_tunai = '".$is_tunai."',
							hp = '".$hp."',
							ket = '".$ket."',
							limitamount = '".$limit."',
							coaid_ap = '".$coaid."',
							kontak_person = '".$kontak."',
							is_lab = '".$is_lab."',
							rek_pbf = '".$this->get_var('rek_pbf')."',
							no_rekening = '".$this->get_var('rek_pbf')."',
							bank_pbf = '".$this->get_var('bank_pbf')."',
							bank = '".$this->get_var('bank_pbf')."',
							atas_nama = '".$this->get_var('atas_nama')."',
							is_fixed_asset='".$this->get_var('is_fixed_asset')."',
							kode_supp_fixed_asset = '".$this->get_var('kode_supp_asset')."',
							duedate='$duedate'
					WHERE kode_supp = '".$kode."'";
				$rs = $base->dbQuery($sql);

				if ($rs)
				{
					$res['status']	= 'ok';
					$res['message']	= 'Data Berhasil Dirubah';
				}
				else
				{
					$res['status']	= 'failed';
					$res['message']	= 'Gagal Rubah Data...??';
				}
			}

			echo json_encode($res);
			die();
		}

		if ($this->get_var('main') == 't' && $this->get_var('act') == '3')
		{
            $cek_exist = $base->dbGetOne("(SELECT kode_supp FROM spb_gudang_kecil_d WHERE kode_supp = '{$kode}' LIMIT 1)
                                          UNION ALL
                                         (SELECT kode_supp FROM spb_gudang_besar WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp FROM approval_proses_d WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp_app FROM approval_proses_d WHERE kode_supp_app ='{$kode}')");
            if ($cek_exist != '')
            {
                $res['status']	= 'failed';
                $res['message']	= 'Data Supplier yang telah digunakan tidak bisa dihapus. Proses Hapus Supplier ditolak !';
            }
            else
            {
                $sql = "DELETE FROM mst_supplier WHERE kode_supp = '".$kode."'";
    			$rs = $base->dbQuery($sql);

    			if ($rs)
    			{
    				$res['status']	= 'ok';
    				$res['message']	= 'Data Berhasil diHapus';
    			}
    			else
    			{
    				$res['status']	= 'failed';
    				$res['message']	= 'Gagal Hapus Data...??';
    			}
            }

			echo json_encode($res);
			die();
		}

		$tpl = $base->_get_tpl('farmasi_add_data_pbf.html');

		$from_lab = $this->get_var('lab');

		if ($from_lab == 't')
			$lab_check = "checked='checked'";
		else
		{
			if ($is_lab == 't')
				$lab_check = "checked='checked'";
			else
				$lab_check = "";
		}

		//PILIH BANK
		$list_bank = $this->get_var('list_bank');
		$sql_bank = "SELECT coname, coid FROM company0 WHERE is_bank = 't' AND is_valid = 't'";
		$rb = $base->dbQuery($sql_bank);
		$cb_bank = $rb->getMenu2('list_bank', $list_bank, true, false, 0, "class='textboxt");

		$tpl->assign(array(
			'Bank PBF'			=> $cb_bank,
			'Data PBF'		 	=> ($from_lab == 't') ? $base->getLang('Laboratory Rujukan') : $base->getLang('Data PBF'),
			'Nama PBF'		 	=> ($from_lab == 't') ? $base->getLang('Nama Laboratory') : $base->getLang('Nama PBF'),
			'Kode PBF'		 	=> ($from_lab == 't') ? $base->getLang('Kode Laboratory') : $base->getLang('Kode PBF'),
			'Alamat PBF'	 	=> $base->getLang('Alamat PBF'),
			'Kota'		     	=> $base->getLang('Kota'),
			'Kode Principal' 	=> $base->getLang('Kode Principal'),
			'Kota'		     	=> $base->getLang('Kota'),
			'ID'		     	=> $kode,
			'rek_pbf'		 	=> $rek_pbf,
			'atas_nama'		 	=> $atas_nama,
			'bank_pbf'		 	=> $bank_pbf,
			'Kode Pos'		 	=> $base->getLang('Kode Pos'),
			'Keterangan'	 	=> $base->getLang('Keterangan'),
			'Batal'		     	=> $base->getLang('Batal'),
			'Simpan'		 	=> $base->getLang('Simpan'),
			'Limit Amount'	 	=> $base->getLang('Limit Amount'),
			'Tlp PBF'		 	=> ($from_lab == 't') ? $base->getLang('Tlp Laboratory') : $base->getLang('Tlp PBF'),
			'Fax'		     	=> $base->getLang('Fax'),
			'HandPhone'		 	=> $base->getLang('HandPhone'),
			'Kontak Person'	 	=> $base->getLang('Kontak Person'),
			'Type Supplier'	 	=> $base->getLang('Type Supplier'),
            'Pembayaran Tunai'	=> $base->getLang('Pembayaran Tunai'),
			'VNAMA'		       	=> $nama,
			'VNPWP'		       	=> $npwp,
			'VADDRESS'		   	=> $alamat,
			'VKOTA'		       	=> $kota,
			'VKODE_POS'		   	=> $kode_pos,
			'ACT'		       	=> $this->get_var('act'),
			'VKET'		       	=> $ket,
			'VKONTAK'		   	=> $kontak,
			'VCOAID'		   	=> $combcoaid,
			'VLIMIT'		   	=> $limit,
			'VTLPN'		       	=> $tlpn,
			'VFAX'		       	=> $fax,
			'VHP'		       	=> $hp,
			'VKODE'            	=> $kode_supp,
            'VCEK1'            	=> ($is_tunai == 't') ? "checked='checked'" : "",
            'VCEK2'            	=> ($is_tunai != 't') ? "checked='checked'" : "",
			'VCHK'				=> $lab_check,
			'FROM_LAB'			=> $from_lab,
			'FIX1'				=> ($is_fixed_asset == 1) ? "checked='checked'":"",
			'FIX2'				=> ($is_fixed_asset == 0) ? "checked='checked'":"",
			'duedate'			=> $duedate,
			'vkode_supp_asset'=> $kode_supp_asset,
		));

		$this->tpl = $tpl;
  	} /*}}}*/

	function sub_farmasi_add_data_pbf_old($base) /*{{{*/
	{
		
		$kode=$this->get_var('id');
		$nama=$this->get_var('nama');
		$alamat=$this->get_var('alamat');
		$kode_pos=$this->get_var('kode_pos');
		$kota=$this->get_var('kota');
		$tlpn=$this->get_var('tlpn'); 
		$fax=$this->get_var('fax'); 
		$hp=$this->get_var('hp'); 
		$ket=$this->get_var('ket'); 
		$limit=$this->get_var('limit'); 
		$coaid=$this->get_var('coaid');
        $is_tunai=$this->get_var('is_tunai');
		$kontak=$this->get_var('kontak');
		if($kode!=''  && $this->get_var('main')!='t')
		{
			
			$sq_load="SELECT * FROM mst_supplier where kode_supp='".$kode."'";
			$rs_load=$base->dbQuery($sq_load);
			$nama=$rs_load->fields['nama_supp'];
			$alamat=$rs_load->fields['alamat_supp'];
			$kode_pos=$rs_load->fields['kode_pos'];
			$kota=$rs_load->fields['kota_supp'];
			$tlpn=$rs_load->fields['tlp']; 
			$fax=$rs_load->fields['fax'];
			$hp=$rs_load->fields['hp'];
			$ket=$rs_load->fields['ket'];
			$limit=$rs_load->fields['limitamount'];
			$coaid=$rs_load->fields['coaid_ap'];
            $is_tunai=$rs_load->fields['is_tunai'];
			$kontak=$rs_load->fields['kontak_person'];
			$kode_supp=$rs_load->fields['kode_supp'];
			$is_lab=$rs_load->fields['is_lab'];
		}
		$sql_coaid = "select myconcats(a.coacode,myconcats(' :: ',a.coaname)),a.coaid from gl_coa a where a.allow_post='t' and (a.coacode like '21%' OR a.coacode like '44%' OR a.coacode LIKE '11%') order by a.coacode";
		$rs_coaid=$base->dbQuery($sql_coaid); 
		$combcoaid=$rs_coaid->getMenu2('coaid',$coaid,true,0,true,'id="coaid" class="textbox" onclick="cek_coa();"');
		
		if($this->get_var('main')=='t' && $this->get_var('act')=='1')
		{
			if( !function_exists('json_encode') ) 
				{
		   		 function json_encode($data) 
				 	{
		        		$json = new Services_JSON();
		        		return( $json->encode($data) );
		    		}
				}
			// Future-friendly json_decode
			if( !function_exists('json_decode') ) 
				{
		    		function json_decode($data) 
						{
		        			$json = new Services_JSON();
		        			return( $json->decode($data) );
		    			}
				}
		
			
			if ($nama == "" )
				{
		          	$res['status']='failed';
					$res['message']='Nama Supplier Harus Di Isi !!!';
		      	}
			else if ($coaid == "" )
				{
		          	$res['status']='failed';
					$res['message']='COA ID MASIH KOSONG !!!';
		      	}
		    else
			 	{
				
				if ($this->get_var('kode_supp')=="")
				{	$create_new_kode=$base->dbGetOne("select nextval('mst_supplier_coid_seq'::regclass)");
					$create_new_kode = "S" . $create_new_kode;
				}
				else
				{
					$create_new_kode=$this->get_var('kode_supp');
				}
				
				
				/*$sql="insert into mst_supplier(kode_supp,nama_supp,alamat_supp,kode_pos,kota_supp,tlp,fax,hp,ket,limitamount,coaid_ap,kontak_person)
				values('".$create_new_kode."','".$nama."','".$alamat."','".$kode_pos."','".$kota."','".$tlpn."',
				'".$fax."','".$hp."','".$ket."','".$limit."','".$coaid."','".$kontak."')";
				*/
				$sql="select * from mst_supplier where 1=2";
				$data['kode_supp']=$create_new_kode;
				$data['nama_supp']=$this->get_var('nama');
				$data['alamat_supp']=$this->get_var('alamat');
				$data['kode_pos']=$this->get_var('kode_pos');
				$data['kota_supp']=$this->get_var('kota');
				$data['tlp']=$this->get_var('tlpn'); 
				$data['fax']=$this->get_var('fax'); 
				$data['hp']=$this->get_var('hp'); 
				$data['ket']=$this->get_var('ket'); 
				$data['limitamount']=$this->get_var('limit'); 
				$data['coaid_ap']=$this->get_var('coaid');
                $data['is_tunai'] = $this->get_var('is_tunai');
				$data['kontak_person']=$this->get_var('kontak');
				$rs = $base->dbquery($sql);
				$sql_add = $base->db->getInsertSQL($rs,$data);
				$rs = $base->dbQuery($sql_add);		
				//echo($create_new_kode);
				
				if($rs) {
					$res['status']='ok';
					$res['message']='Data Berhasil Disimpan';
				}
				else {
					$res['status']='failed';
					$res['message']='Gagal Input Data...??';
				}
			}
			echo json_encode($res);
			die();
		}
		if($this->get_var('main')=='t' && $this->get_var('act')=='2'){
			if ($nama == "" ){
		          	$res['status']='failed';
				$res['message']='Nama Supplier Harus Di Isi !!!';
		      	}
			else if ($coaid == "" ){
		          	$res['status']='failed';
				$res['message']='COA ID MASIH KOSONG !!!';
		      	}
		      	else{
				$sql="update mst_supplier set nama_supp='".$nama."',alamat_supp='".$alamat."'
					,kode_pos='".$kode_pos."',kota_supp='".$kota."',tlp='".$tlpn."',fax='".$fax."',is_tunai='".$is_tunai."'
					,hp='".$hp."',ket='".$ket."',limitamount='".$limit."',coaid_ap='".$coaid."',kontak_person='".$kontak."'
					,is_lab='".$is_lab."'
					where kode_supp='".$kode."'
				";
				$rs=$base->dbQuery($sql);
				if($rs) {
					$res['status']='ok';
					$res['message']='Data Berhasil Dirubah';
				}
				else {
					$res['status']='failed';
					$res['message']='Gagal Rubah Data...??';
				}
			}
			echo json_encode($res);
			die();
		}
		if($this->get_var('main')=='t' && $this->get_var('act')=='3'){
			
			
            $cek_exist = $base->dbGetOne("(SELECT kode_supp FROM spb_gudang_kecil_d WHERE kode_supp='{$kode}' LIMIT 1)
                                          UNION ALL
                                         (SELECT kode_supp FROM spb_gudang_besar WHERE kode_supp='{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp FROM approval_proses_d WHERE kode_supp='{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp_app FROM approval_proses_d WHERE kode_supp_app='{$kode}')");
            if($cek_exist!='')
            {
                $res['status']='failed';
                $res['message']='Data Supplier yang telah digunakan tidak bisa dihapus. Proses Hapus Supplier ditolak !';
            }
            else
            {
                $sql="delete from mst_supplier where kode_supp='".$kode."'";
    			$rs=$base->dbQuery($sql);
    			if($rs) {
    				$res['status']='ok';
    				$res['message']='Data Berhasil diHapus';
    			}
    			else {
    				$res['status']='failed';
    				$res['message']='Gagal Hapus Data...??';
    			}
            }
			
			echo json_encode($res);
			die();
		}
		$tpl = $base->_get_tpl('farmasi_add_data_pbf.html');
		$tpl->assign(array(
			'Data PBF'		 => $base->getLang('  Data PBF  '),
			'Nama PBF'		 => $base->getLang('Nama PBF'),
			'Kode PBF'		 => $base->getLang('Kode PBF'),
			'Alamat PBF'	 => $base->getLang('Alamat PBF'),
			'Kota'		     => $base->getLang('Kota'),
			'Kode Principal' => $base->getLang('Kode Principal'),
			'Kota'		     => $base->getLang('Kota'),
			'ID'		     => $kode,
			'Kode Pos'		 => $base->getLang('Kode Pos'),
			'Keterangan'	 => $base->getLang('Keterangan'),
			'Batal'		     => $base->getLang('Batal'),
			'Simpan'		 => $base->getLang('Simpan'),
			'Limit Amount'	 => $base->getLang('Limit Amount'),
			'Tlp PBF'		 => $base->getLang('Tlp PBF'),
			'Fax'		     => $base->getLang('Fax'),
			'HandPhone'		 => $base->getLang('HandPhone'),
			'Kontak Person'	 => $base->getLang('Kontak Person'),
            'Pembayaran Tunai' => $base->getLang('Pembayaran Tunai'),
			'VNAMA'		       => $nama,
			'VADDRESS'		   => $alamat,
			'VKOTA'		       => $kota,
			'VKODE_POS'		   => $kode_pos,
			'ACT'		       => $this->get_var('act'),
			'VKET'		       => $ket,
			'VKONTAK'		   => $kontak,
			'VCOAID'		   => $combcoaid,
			'VLIMIT'		   => $limit,
			'VTLPN'		       => $tlpn,
			'VFAX'		       => $fax,
			'VHP'		       => $hp,
			'VKODE'            => $kode_supp,
            'VCEK1'            => ($is_tunai=='t')?"checked='checked'":"",
            'VCEK2'            => ($is_tunai!='t')?"checked='checked'":"",
			
			
		));
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_farmasi_setup_supplier($base){
  	// $base->db->debug=true;
  	$tpl = $base->_get_tpl('farmasi_setup_supplier.html');


	if($this->get_var('from') == "keuangan") {
                        $fromData = array(
                                        'LIST_PBF_MOD' => 'keuangan_setup_supplier&from=keuangan'
                                );
                } else {
                        $fromData = array(
                                        'LIST_PBF_MOD' => 'farmasi_setup_supplier'
                                );
                }
	$tpl->assign($fromData);
  	$name=$this->get_var('name');
  	$stat=$this->get_var('stat','f');
	$kode=$this->get_var('kode');
	$cari = $this->get_var('btn_search');
	$orderby= $this->get_var('cek');
	$mod= $this->get_var('mod');

	if ($this->get_var('xls') == 'yes')
        {
	      $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=PBF.xls');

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
		}
	else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}

		if ($stat != "x")
		{
			$addsql .= " AND a.is_del = '".$stat."'";
		}

		if ($cari == "search" || $this->get_var('xls') == 'yes')
		{

			if ($name != "")
			{
				$addsql .= " AND (upper(coaname) LIKE '%".strtoupper($name)."%' OR upper(coacode) LIKE '%".strtoupper($name)."%') ";
			}

		}

		// if ($orderby=='kode')
		// {	$addsql .= " ORDER BY kode_supp ";
		// 	$kodecek='checked="checked"';}
		// else
		// {$addsql .= " ORDER BY nama_supp ";
		// $namacek='checked="checked"';}

		$rsstat = $base->dbQuery("SELECT 'ALL','x' UNION ALL SELECT 'Aktif','f' UNION ALL SELECT 'Nonaktif','t'");
		$cbstat = $rsstat->getMenu2('stat', $stat, true, 0, true, 'id="stat" class="textbox"');

		$tpl->assign(array(
			'Kode PBF'=>$base->getLang('Kode PBF'),
			'CARI'		=> $base->getLang('  CARI  '),
			'Data PBF'		=> ($lab=='t')?$base->getLang('Laboratory Rujukan'):$base->getLang('Data PBF'),
			'Nama PBF'		=>($lab=='t')?$base->getLang('Nama Laboratory'):$base->getLang('Nama PBF'),
			'Alamat'		=> $base->getLang('Alamat'),
			'Kode PBF'		=> ($lab=='t')?$base->getLang('Kode Laboratory'):$base->getLang('Kode PBF'),
			'Kode'		=> $base->getLang('Kode'),
			'Kota'		=> $base->getLang('Kota'),
			'Kode Post'		=> $base->getLang('Kode Post'),
			'Keterangan'		=> $base->getLang('Keterangan'),
			'Nama'		=> $base->getLang('Nama'),
			'Telepon'		=> $base->getLang('Telepon'),
			'TAMBAH'		=> $base->getLang('TAMBAH'),
			'HandPhone'		=> $base->getLang('HandPhone'),
			'Coa Name'		=> $base->getLang('Coa Name'),
			'FAX'		=> $base->getLang('FAX'),
			'Limit Amount'		=> $base->getLang('Limit Amount'),
			'Kontak Person'		=> $base->getLang('Kontak Person'),
			'VNAMA'		=> $name,
			'Valamat'		=> $alamat,
			'VKODE'		=> $kode,
			'VCEK1'		=>$kodecek,
			'VCEK2'		=>$namacek,
			'CBSTAT'		=>$cbstat,
			'LAB'		=> $lab,
		));

		$sql = "SELECT a.*,MYCONCATS(c.coacode, MYCONCATS(' :: ', c.coaname)) as coaname
						from setup_coa_supplier a,gl_coa c
						where a.coaid = c.coaid --AND a.is_del IS NOT TRUE  
						$add_bank $addsql ";
		/*				where upper(alamat_supp) LIKE '%".strtoupper($alamat)."%'
									AND upper(nama_supp) LIKE '%".strtoupper($name)."%'
									AND upper(kode_supp) LIKE '%".strtoupper($kode)."%'
						ORDER BY nama_supp";

		echo '<PRE>';
		echo $sql;
		echo '</PRE>';
		*/
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}
    		$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link;

		$p = new TeraNavbar($base,'row');
	  	$maxnum = 30;
		//$rs = $p->Execute($sql,$maxnum,$maxnum);

            if ($this->get_var('xls') == 'yes')
            {
                 $rs = $base->dbquery($sql); //ngga ada paging

            }
         	else
			{
			  $rs = $p->Execute($sql,($base->kcfg['maxnum']*3),($base->kcfg['maxnum']*3));
			  //$rs = $p->Execute($sql,$maxnum,$maxnum);
			}


		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		if($rs->EOF)
		{
			$tpl->assign('row','tidak ada data');
		}


		//select coaname from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode
		//if($mod=="farmasi_data_pbf") $modedit = "farmasi_add_data_pbf"; else $modedit = $mod;
		if($mod=="farmasi_setup_supplier"){
		  $modedit = "farmasi_setup_supplier";
		} else {
		  $modedit = $mod;
		}

		$no=1*$arr['row']*30;
		$det=0;
		while(!$rs->EOF)
		{

			// $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&cmd=farmasi_add_data_pbf&act=2&id=".$rs->fields['kode_supp']."&lab=".$from_lab."'&is_bank_darah=".$is_bank_darah."','2');\"></a>";
			// $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&cmd=farmasi_add_setup_supplier&act=2&id=".$rs->fields['scsid']."&lab=".$from_lab."','2');\"></a>";
			// $fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['scsid']."&cmd=farmasi_add_setup_supplier&act=3&main=t','3');\"></a>";

			if ($rs->fields['is_del']=='t') {
				$STAT_VAL = 'AKTIFKAN';
				$bg = '#ffc2b4';
			}else{
				$STAT_VAL = 'NONAKTIFKAN';
				$bg = '';
			}

			$fungsi="<input class=\"btn btn-default\" onclick=\"confirm_fungtion('?mod=".$modedit."&cmd=farmasi_add_setup_supplier&act=2&id=".$rs->fields['scsid']."&lab=".$from_lab."','2');\" type=\"button\" name=\"btn_add\" value='EDIT'>";
			$fungsi.="<input class=\"btn btn-default\" onclick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['scsid']."&cmd=farmasi_add_setup_supplier&act=3&main=t','3');\" type=\"button\" name=\"btn_add\" value=".$STAT_VAL.">";
			$no++;
			$det++;

			$tpl->assignDynamic('row',array(
				'bg'		=> $bg,
				'VNO'		=> $no,
				'VDET'		=> $det,
				'VNAME'		=> $rs->fields['nama_supp'],
				'FUNGSI'	=> $fungsi,
				'VCOA_NAME'	=> $rs->fields['coaname'],
				'VTUNAI'	=> $rs->fields['is_tunai'] == 't' ? 'Tunai' : 'Non Tunai',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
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

		$tpl->assign('JUM',$det);


  	$this->tpl = $tpl;
  }

  function sub_farmasi_add_setup_supplier ($base) /*{{{*/
	{
		// $base->db->debug=true;
		$kode = $this->get_var('id');
		$coid = $this->get_var('coid');
		$coaid = $this->get_var('coaid');
        $is_tunai = $this->get_var('is_tunai');

		if ($kode != ''  && $this->get_var('main') != 't')
		{
			$sq_load = "SELECT * FROM setup_coa_supplier WHERE scsid = '".$kode."'";
			$rs_load = $base->dbQuery($sq_load);

			$coaid = $rs_load->fields['coaid'];
            $is_tunai = $rs_load->fields['is_tunai'];
		}


		//CEK SUDAH ADA TRANSAKSI BELUM
		if ($this->get_var('act') == '2') {
			$coaid2 = $base->dbGetone("SELECT coaid FROM setup_coa_supplier WHERE scsid = '".$kode."'");
	    $rse = $base->dbQuery("SELECT nama_supp FROM mst_supplier  WHERE coaid_ap = ".$coaid2." AND is_aktif = 't'");
	    $nmsupp = '';
	    $ada = '';
	    while (!$rse->EOF) {
	    	$ada = 't';
	    	$nmsupp .= $rse->fields['nama_supp']."\n";
	    	$rse->movenext();
	    }
	    if ($ada) {
	    	$disp = 'style = "display:none;"';
	    	$vvcoaid = '<label style="font-size:10pt;">'.$base->dbGetOne("SELECT coacode || ' :: ' || coaname FROM gl_coa WHERE coaid = ".$coaid2).'</label>';
	    }else{
	    	$disp = 'style = "display:;"';
	    	$vvcoaid = '';
	    }
  	}
		//CEK SUDAH ADA TRANSAKSI BELUM

		$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
						FROM gl_coa a
						WHERE  a.is_del='f' AND a.allow_post IS TRUE
						ORDER BY a.coacode";

		$rs_coaid = $base->dbQuery($sql_coaid);
		$combcoaid = $rs_coaid->getMenu2('coaid', $coaid, true, 0, true, 'id="coaid" class="textbox" '.$disp);

		$sql_coid = "SELECT a.nama_supp, a.coid
						FROM mst_supplier a
						ORDER BY a.nama_supp";

		$rs_coid = $base->dbQuery($sql_coid);
		$combcoid = $rs_coid->getMenu2('coid', $coid, true, 0, true, 'id="coid" class="textbox"');


		if ($this->get_var('main') == 't' && $this->get_var('act') == '1')
		{

			if (!function_exists('json_encode'))
			{
		   		function json_encode ($data)
				{
	        		$json = New Services_JSON();
	        		return ($json->encode($data));
		    	}
			}

			// Future-friendly json_decode
			if (!function_exists('json_decode'))
			{
	    		function json_decode ($data)
				{
        			$json = New Services_JSON();
        			return ($json->decode($data));
    			}
			}

	      	$cek_data = $base->dbGetOne("SELECT count(coaid) from setup_coa_supplier where coaid = ".$coaid."");

			if ($coaid == "")
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'COA ID MASIH KOSONG !!!';
	      	}
	      	else if ($cek_data > 0)
			{
	          	$res['status']	= 'failed';
				$res['message']	= 'COA SUDAH ADA DI LIST !!!';
	      	}
		    else
			{

				$data['coaid'] 			= $this->get_var('coaid');
                $data['is_tunai'] 		= $this->get_var('is_tunai');
				$data['create_time']	= 'now()';
				$data['create_id']   	= $this->S['userdata']->pid;
				$data['modify_time']	= 'now()';
				$data['modify_id']    	= $this->S['userdata']->pid;

				$sql = "SELECT * FROM setup_coa_supplier WHERE 1 = 2";
				$rs = $base->dbQuery($sql);
				$sql_add = $base->db->getInsertSQL($rs, $data);
				$rs = $base->dbQuery($sql_add);

				if ($rs) {
					$res['status']	= 'ok';
					$res['message']	= 'Data Berhasil Disimpan';
				}
				else
				{
					$res['status']	= 'failed';
					$res['message']	= 'Gagal Input Data...??';
				}
			}

			echo json_encode($res);
			die();
		}

		if ($this->get_var('main') == 't' && $this->get_var('act') == '2')
		{
			$cek_data = $base->dbGetOne("SELECT count(coaid) from setup_coa_supplier where coaid = ".$coaid."");

			// if ($coaid == "")
			// {
		 //    	$res['status']	= 'failed';
			// 	$res['message']	= 'COA ID MASIH KOSONG !!!';
		 //    }
		 //    else if ($cek_data > 0)
			// {
	  //         	$res['status']	= 'failed';
			// 	$res['message']	= 'COA SUDAH ADA DI LIST !!!';
	  //     	}
		    // else
		    // {
				$sql = "UPDATE setup_coa_supplier
						SET
							coaid = '".$coaid."',
							is_tunai = '".$is_tunai."',
							modify_id = '".$this->S['userdata']->pid."',
							modify_time = 'now()'
					WHERE scsid = '".$kode."'";
				$rs = $base->dbQuery($sql);

				if ($rs)
				{
					$res['status']	= 'ok';
					$res['message']	= 'Data Berhasil Dirubah';
				}
				else
				{
					$res['status']	= 'failed';
					$res['message']	= 'Gagal Rubah Data...??';
				}
			// }

			echo json_encode($res);
			die();
		}

		if ($this->get_var('main') == 't' && $this->get_var('act') == '3')
		{
            $cek_exist_old = $base->dbGetOne("(SELECT kode_supp FROM spb_gudang_kecil_d WHERE kode_supp = '{$kode}' LIMIT 1)
                                          UNION ALL
                                         (SELECT kode_supp FROM spb_gudang_besar WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp FROM approval_proses_d WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp_app FROM approval_proses_d WHERE kode_supp_app ='{$kode}')");
            $coaid = $base->dbGetone("SELECT coaid FROM setup_coa_supplier WHERE scsid = '".$kode."'");
            $rse = $base->dbQuery("SELECT nama_supp FROM mst_supplier  WHERE coaid_ap = ".$coaid." AND is_aktif = 't'");
            $nmsupp = '';
            while (!$rse->EOF) {
            	$nmsupp .= $rse->fields['nama_supp']."\n";
            	$rse->movenext();
            }
            // echo $nmsupp;

            if ($nmsupp) 
            {
                $res['status']	= 'failed';
                $res['message']	= 'COA tidak dapat di nonaktifkan , karena masih terikat dengan beberapa supplier sebagai berikut : '."\n".$nmsupp;
            }
            else
            {
            	$cek_del = $base->dbGetone("SELECT is_del FROM setup_coa_supplier WHERE scsid = '".$kode."'");
            	if ($cek_del=='t') {
            		$sql = "UPDATE setup_coa_supplier
							SET
								is_del = 'f',
								delete_id = '".$this->S['userdata']->pid."',
								delete_time = 'now()'
							WHERE scsid = '".$kode."'";	
					$msg = 'Data berhasil di aktifkan';
            	}else{
            		$sql = "UPDATE setup_coa_supplier
							SET
								is_del = 't',
								delete_id = '".$this->S['userdata']->pid."',
								delete_time = 'now()'
							WHERE scsid = '".$kode."'";	
					$msg = 'Data berhasil di Nonaktifkan';
            	}
				$rs = $base->dbQuery($sql);

    			if ($rs)
    			{
    				$res['status']	= 'ok';
    				$res['message']	= $msg;
    			}
    			else
    			{
    				$res['status']	= 'failed';
    				$res['message']	= 'Gagal Update Data';
    			}
            }

			echo json_encode($res);
			die();
		}

		$tpl = $base->_get_tpl('farmasi_add_setup_supplier.html');

		if($this->get_var('from') == "keuangan") {
                        $fromData = array(
                                        'LIST_PBF_MOD' => 'keuangan_setup_supplier&from=keuangan'
                                );
                } else {
                        $fromData = array(
                                        'LIST_PBF_MOD' => 'farmasi_setup_supplier'
                                );
                }
		$tpl->assign($fromData);


		$from_lab = $this->get_var('lab');

		if ($from_lab == 't')
			$lab_check = "checked='checked'";
		else
		{
			if ($is_lab == 't')
				$lab_check = "checked='checked'";
			else
				$lab_check = "";
		}

		//PILIH BANK
		$list_bank = $this->get_var('list_bank');
		$sql_bank = "SELECT coname, coid FROM company0 WHERE is_bank = 't' AND is_valid = 't'";
		$rb = $base->dbQuery($sql_bank);
		$cb_bank = $rb->getMenu2('list_bank', $list_bank, true, false, 0, "class='textboxt");

		$tpl->assign(array(
			'Bank PBF'			=> $cb_bank,
			'Data PBF'		 	=> ($from_lab == 't') ? $base->getLang('Laboratory Rujukan') : $base->getLang('Data PBF'),
			'Nama PBF'		 	=> ($from_lab == 't') ? $base->getLang('Nama Laboratory') : $base->getLang('Nama PBF'),
			'Kode PBF'		 	=> ($from_lab == 't') ? $base->getLang('Kode Laboratory') : $base->getLang('Kode PBF'),
			'Alamat PBF'	 	=> $base->getLang('Alamat PBF'),
			'Kota'		     	=> $base->getLang('Kota'),
			'Kode Principal' 	=> $base->getLang('Kode Principal'),
			'Kota'		     	=> $base->getLang('Kota'),
			'ID'		     	=> $kode,
			'rek_pbf'		 	=> $rek_pbf,
			'atas_nama'		 	=> $atas_nama,
			'bank_pbf'		 	=> $bank_pbf,
			'Kode Pos'		 	=> $base->getLang('Kode Pos'),
			'Keterangan'	 	=> $base->getLang('Keterangan'),
			'Batal'		     	=> $base->getLang('Batal'),
			'Simpan'		 	=> $base->getLang('Simpan'),
			'Limit Amount'	 	=> $base->getLang('Limit Amount'),
			'Tlp PBF'		 	=> ($from_lab == 't') ? $base->getLang('Tlp Laboratory') : $base->getLang('Tlp PBF'),
			'Fax'		     	=> $base->getLang('Fax'),
			'HandPhone'		 	=> $base->getLang('HandPhone'),
			'Kontak Person'	 	=> $base->getLang('Kontak Person'),
			'Type Supplier'	 	=> $base->getLang('Type Supplier'),
            'Pembayaran Tunai'	=> $base->getLang('Pembayaran Tunai'),
			'VNAMA'		       	=> $nama,
			'VNPWP'		       	=> $npwp,
			'VADDRESS'		   	=> $alamat,
			'VKOTA'		       	=> $kota,
			'VKODE_POS'		   	=> $kode_pos,
			'ACT'		       	=> $this->get_var('act'),
			'VKET'		       	=> $ket,
			'VKONTAK'		   	=> $kontak,
			'VCOAID'		   	=> $combcoaid,
			'VVCOAID'		   	=> $vvcoaid,
			'VCOID'		   		=> $combcoid,
			'VLIMIT'		   	=> $limit,
			'VTLPN'		       	=> $tlpn,
			'VFAX'		       	=> $fax,
			'VHP'		       	=> $hp,
			'VKODE'            	=> $kode_supp,
            'VCEK1'            	=> ($is_tunai == 't') ? "checked='checked'" : "",
            'VCEK2'            	=> ($is_tunai != 't') ? "checked='checked'" : "",
			'VCHK'				=> $lab_check,
			'FROM_LAB'			=> $from_lab,
		));

		$this->tpl = $tpl;
  	} /*}}}*/

  	function sub_get_combo_coa ($base) /*{{{*/
    {
    	// $base->db->debug=true;
        $is_tunai = $this->get_var('is_tunai');

        $addSQL = "";
        if ($is_tunai)
            $addSQL = "AND b.is_tunai = '".$is_tunai."'";

        $sql = "SELECT a.coacode||' :: '||a.coaname, b.coaid
        		FROM gl_coa a,setup_coa_supplier b
        		WHERE  a.coaid = b.coaid AND a.is_del='f' AND a.allow_post IS TRUE AND b.is_del IS NOT TRUE $addSQL
        		ORDER BY a.coacode";
        $rs = $base->dbQuery($sql);

        $dtJSON = "";
        if (!$rs->EOF)
            $combo = $rs->getMenu2('coaid', $coaid, false, false, 0, 'class="textbox"');
        else
            $combo = "";

        $dtJSON[] = array('combo' => $combo);

        die(json_encode($dtJSON));
    } /*}}}*/

    /* [05/08/2020] JPR: Ini Function Untuk Cari Kode PBF Terbesar Lalu +1 */
    function sub_get_max_pbf_code($base) {
    	$find_max['code'] = "S".str_pad($base->dbGetone("SELECT MAX(REPLACE(kode_supp, 'S',''))::INT+1 FROM mst_supplier WHERE kode_supp LIKE 'S%' AND kode_supp <> 'SCMM'"), 3, '0', STR_PAD_LEFT);
    	die(json_encode($find_max));
    }

	// Helper untuk kirim data supplier ke Hamster
	function _sendVendorToExternalAPI($kode_supp, $nama_supp, $base)
	{
		$base_url = $base->dbGetOne("SELECT data FROM configs_rs where confname = 'url_api_hamster'");
		$url = $base_url . "/api/external/vendors"; 
		$token = "token";       

		$payload = [
			"hospitalCode" => "04",
			"vendorCode"   => $kode_supp,
			"vendorName"   => $nama_supp,
		];

		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => json_encode($payload),
			CURLOPT_HTTPHEADER     => [
				"Content-Type: application/json",
				"x_token: " . $token,
			],
			CURLOPT_TIMEOUT => 10,
		]);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlErr  = curl_error($ch);
		curl_close($ch);

		$isSuccess = ($httpCode == 200 && $curlErr == '') ? 1 : 0;

		$logResponse = [
			"http_code"  => $httpCode,
			"curl_error" => $curlErr,
			"body"       => $response,
		];

		$safeUrl      = str_replace("'", "''", $url);
		$safePayload  = str_replace("'", "''", json_encode($payload));
		$safeResponse = str_replace("'", "''", json_encode($logResponse));
		$createdBy    = isset($_SESSION['userdata']->pid) ? (int)$_SESSION['userdata']->pid : 0;

		$sql_log = "INSERT INTO api_hamster_log 
						(endpoint, data, log_response, status, created_by, created_at)
					VALUES
						('{$safeUrl}', '{$safePayload}', '{$safeResponse}', {$isSuccess}, {$createdBy}, NOW())";
		$base->dbQuery($sql_log);

		return [
			"http_code"  => $httpCode,
			"response"   => $response,
			"curl_error" => $curlErr,
			"success"    => $isSuccess,
		];
	}

}
?>
