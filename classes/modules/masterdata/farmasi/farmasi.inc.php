<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup farmasi
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('JSON');
class Farmasi extends MasterData
{
  var $tpl     = "";
  var $modname = "Farmasi";
	var $errmsg  = "";
 // var $lock_sql = 'LOCK TABLE gl_transdetail IN SHARE ROW EXCLUSIVE MODE';
  var $lock_sql = "SELECT * FROM global_setup WHERE  setup_group='lock' AND setup_name='inventory_related' FOR UPDATE";

  //parameter 'base' is a caller class that extends base class
  function farmasi(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi setup: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
	/*function sub_farmasi_list_obat_barang($base)
	{		
		if($data==1) {			
			$js = new Services_JSON();			
			$tpl->defineDynamicBlock('row');
			
			$sql = "SELECT a.kode_brg, a.nama_brg, b.golongan, c.satuan, a.hna, d.nama_pabrik as principal
					FROM   mst_barang a, mst_golongan b
					       , mst_satuan c, mst_pabrik d
					WHERE a.kode_golbrg=b.kode_golongan AND a.kode_satuan=c.kode_satuan AND a.kode_pabrik=d.kode_pabrik
					ORDER BY UPPER(a.nama_brg)";
			$rs = $base->dbQuery($sql);
			
			$no = 1;
			while(!$rs->EOF) {
				$items[] = array(
							"no"			=>	$no++,
							"kode"			=>	$rs->fields['kode_brg'], 
							"nama"			=>	$rs->fields['nama_brg'], 
							"gol"		=>	$rs->fields['golongan']
							'Satuan'		=>	$rs->fields['satuan'],  
							'Harga Beli'	=>	$rs->fields['golongan'],  
							'Harga Dasar'	=>	$rs->fields['golongan'],  
							'Principal'		=>	$rs->fields['principal'],  
							'Margin OP'		=>	$rs->fields['golongan'],  
							'Margin IP'		=>	$rs->fields['golongan'], 
							'PPN OP' 		=>	$rs->fields['golongan'], 
							'PPN IP'		=>	$rs->fields['golongan'],  
							'Kelompok'		=>	$rs->fields['golongan'], 
							);
				$rs->moveNext();
			}
			
			$matches = Array();

			if(!isset($_REQUEST['pattern']) || $_REQUEST['pattern'] == '') {
			  $matches = $items;
			} else {
			  foreach ($items as $item) {
			    if (eregi($_REQUEST['pattern'], $item['kode'])) {
			      $matches[] = $item;
			    }
			  }
			}
			
			echo $js->encode(Array('totalCount' => count($matches), 'matches' => $matches));
			die($matches);
		}
		
		$tpl = $base->_get_tpl('farmasi.list_obat_barang.html');		
		$this->tpl = $tpl;
	} */
	
    /*
    * @author icep (icep@terakorp.com)
    * @last 12-06-2012
    * digunakan untuk mengambil nama barang
    */
    function sub_farmasi_list_obat_barang_getdata($base) /*{{{*/
	{
	   $id = $this->get_var('id');
       $data=$base->dbGetOne("SELECT nama_brg FROM mst_barang where kode_brg='".$id ."'");
       if($data)
            //die("$data");
            die (json_encode($data));
	}/*}}}*/
    
	function sub_farmasi_list_obat_barang($base) /*{{{*/
	{	
        // if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        $_SESSION["datax"] = ""; 
        unset($_SESSION["datax"]);
        
        $_SESSION["deleted"] = ""; 
        unset($_SESSION["deleted"]);
        
		//if($_SESSION['userdata']->pid==1)$base->db->debug = true;
		$is_log=$this->get_var('is_log');

		$xls = $this->get_var('xls');
		if ($xls == 'yes')
        {
        	$tipe_barang = ($is_log=='t')?'logistik':'farmasi';

    	  if ($this->get_var('is_rekap') == 't'){
    	  	$tpl = $base->_get_tpl('farmasi_list_obat_barang_print_rekap.html');
		  		$tpl->defineDynamicBlock(array('row','row2','xlshide'));
		  		header('content-type: application/vnd.ms-excel');
		  		header('Content-Disposition: attachment; filename=master_barang_'.$tipe_barang.'_rekap.xls');
    	  }else{
    	  	$tpl = $base->_get_tpl('farmasi_list_obat_barang_print.html');
		  		$tpl->defineDynamicBlock(array('row','row2','xlshide'));	
		  		header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=master_barang_'.$tipe_barang.'_detail.xls');
    	  }
		  $tpl->Assign('xlshide','');
		  
	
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
			$tpl = $base->_get_tpl('farmasi_list_obat_barang.html');
			$tpl->defineDynamicBlock('row');
			$tpl->defineDynamicBlock('row2');
		 }

	$header_print = $this->temp_kop_surat($base);
     	$header_excel = $this->temp_kop_excel($base);
     	$tpl->assign(array(
        	'header_print' => ($xls != 'yes') ?  $header_print : '',
        	'header_excel' => ($xls == 'yes') ? $header_excel : '',
     	));
		 
		 $btn_search = $this->get_var('btn_search');
		
		$key_name=$this->get_var('key_name');
		$gol=$this->get_var('gol');
		$kat=$this->get_var('kat');
		$lokasi=$this->get_var('lokasi');

		$tgl1=$this->get_var('tgl1');
		$tgl2=$this->get_var('tgl2');
		$tipe_periode=$this->get_var('tipe_periode',1);
		$tipe_tampilan=$this->get_var('tipe_tampilan',1);
		$kode_brg_lama = $this->get_var('kode_brg_lama');

		$sqladd='';
		if($is_log=='t') {
			$sqladdme =" AND a.is_logistik = 't' ";
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log='t'  ORDER BY golongan";
			$dt_bt=$base->getLang('Data Logistik');
			$ae_bt=$base->getLang('Logistik');
			$nm_bt=$base->getLang('Nama Logistik');
			$gol_bt=$base->getLang('Golongan Logistik');
		}
		else{
			$is_log='f';
			$sqladdme =" AND a.is_logistik='f' ";
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log is Null or is_log='f'  ORDER BY golongan";
			$dt_bt= $base->getLang('Data Obat dan Barang');
			$ae_bt= $base->getLang('Obat dan Barang');
			$nm_bt= $base->getLang('Nama Obat/Alkes');
			$gol_bt= $base->getLang('Golongan Obat/Alkes');
		}
        
		$rs_gol_obat=$base->dbQuery($sql_gol_obat); 
		$comb_gol=$rs_gol_obat->getMenu2('gol',$gol,true,0,true,'class="textbox"');
		
		$sql_kat_barang = "select distinct kel_brg as name,kel_brg as id from mst_kel_brg ORDER BY kel_brg";
		$rs_kat_barang=$base->dbQuery($sql_kat_barang); 
		$comb_kat=$rs_kat_barang->getMenu2('kat',$kat,true,0,true,'class="textbox"');

		$sqlc = "SELECT keterangan, kode_lokasi FROM mst_lokasi ORDER BY keterangan";
		$rsc = $base->dbQuery($sqlc);

			# S :COMBO AKTIF NON AKTIF
		$sc = "SELECT 'AKTIF','t' UNION ALL
			   SELECT 'TIDAK AKTIF','f'";
		$rc = $base->dbQuery($sc);
	    $combo_status = $rc->getMenu2('status_barang',$this->get_var('status_barang'),true,false,0,"class='texboxt'");
		# E :COMBO AKTIF NON AKTIF

        $tpl->assign(array(
			'VDISLOG'	=> ($this->get_var('is_log') != 't')?'none':'',
			'CARI'		           => $base->getLang('Cari'),
			'Data Obat dan Barang' => $dt_bt,
			'Obat dan Barang'	   => $ae_bt,
			'COMBO_STATUS'			=> $combo_status,
			'Nama Obat/Alkes'	   => $nm_bt,
			'Golongan Obat/Alkes'  => $gol_bt,
			'Kode'		           => $base->getLang('Kode'),
			'Satuan'		       => $base->getLang('Satuan'),
			'Satuan Besar'		   => $base->getLang('Satuan Besar'),
			'Isi'		      	   => $base->getLang('Isi'),
            'Material Group'       => $base->getLang('Kelompok Barang'),
            'Komoditi'             => $base->getLang('Komoditi'),
			'Harga Standar'		   => $base->getLang('HNA+PPN'),
			'Principal'		       => $base->getLang('Principal'),
			'harga_jual'		   => $base->getLang('Harga Jual IP/OP (group standar)'),
			'Nama'		           => $base->getLang('Nama Barang'),
			'LOG'		           => $is_log,
			'TAMBAH'		       => $base->getLang('Tambah'),
			'Golongan Barang'	   => $base->getLang('Golongan Barang'),
			'Kategori Barang'	   => $base->getLang('Kategori Barang'),
			'Kode Golongan'		   => $base->getLang('Kode Golongan'),	 
			'VKEY'		           => $key_name,
			'VGOL'		           => $comb_gol,
			'VKAT'		           => $comb_kat,
			'USERINPUT'		       => $base->getLang('Petugas Input'),
			'USERUPDATE'		   => $base->getLang('Petugas Edit'),
			'CBCOMO'			   => $rsc->getMenu2('lokasi', $lokasi, true, false, 0, 'class="textbox" id="lokasi"'),

			'tgl1'					=> $tgl1,
			'tgl2'					=> $tgl2,
			'tipe_periode1'					=> $tipe_periode == 1 ? 'checked' : '',
			'tipe_periode2'					=> $tipe_periode == 2 ? 'checked' : '',
			'tipe_tampilan1'					=> $tipe_tampilan == 1 ? 'selected' : '',
			'tipe_tampilan2'					=> $tipe_tampilan == 2 ? 'selected' : '',
			'disp_com'					=> $tipe_tampilan == 1 ? '' : 'none',
			'disp_det'					=> $tipe_tampilan == 2 ? '' : 'none',
			'JS_DET'					=> $tipe_tampilan == 2 ? "if(typeof tableScroll == 'function'){tableScroll('scrolled');}" : '',
			'VKODE_BRG_LAMA' => $kode_brg_lama,
      'VID_KONSOL' => $id_konsol,
      'VHIDELOG' => $is_log == 't' ? 'none' : '',
		));
        
        $sql_add  = "";
		$sql_add2 = "";
        
        if($gol!="")
			$sql_add=" AND a.kode_golbrg='".$gol."'";
			
		if($kat!="")
			$sql_add=" AND a.kel_brg='".$kat."'";

		if ($lokasi)
			$sql_add = " AND a.kode_lokasi = '".$lokasi."'";

		if ($kode_brg_lama)
			$sql_add = " AND a.kode_brg_lama ILIKE '%".$kode_brg_lama."%'";
        
		//keaktifan ====
		$keaktifan = $this->get_var('aktif');
		if($keaktifan!="")
			$sql_add.= " AND  a.is_aktif = $keaktifan ";
		
		$sqlaktif = "select 'Aktif', 'true' UNION
					 select 'Tidak Aktif', 'false' ";
		$rsaktif=$base->dbQuery($sqlaktif); 
		$cbaktif=$rsaktif->getMenu2('aktif',$keaktifan,true,0,true,'class="textbox"');
		$tpl->assign('VAKTIF',$cbaktif);
		//==============
		
        if($key_name!="")    
		    $sql_add2 = " AND upper(a.kode_brg||a.nama_brg) LIKE upper('%".$key_name."%') ";
			//$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";

		if ($tgl1 && $tgl2) {
			if ($tipe_periode == 1) {
				$add_date = " AND date(a.create_time) BETWEEN date('".$tgl1."') AND date('".$tgl2."')";
			}else{
				$add_date = " AND date(a.modify_time) BETWEEN date('".$tgl1."') AND date('".$tgl2."') AND a.create_time <> a.modify_time";
			}
		}
			
			if($btn_search=='' AND $xls !='yes') // awal buka menu, kosongkan list
				$sql_add .= ' AND 1=2 ';
        
        $sql = "SELECT a.harga_beli,a.kode_brg,a.nama_brg, a.kode_golbrg, b.golongan, f.keterangan AS komoditi, 
						e.bentuk AS material, c.satuan,a.hna,d.nama_pabrik as principal,
						a.is_aktif,a.kode_satuan, a.kfa_form_code ||':'|| a.kfa_form_display AS kfa_form, a.route,
						(SELECT selling FROM mst_harga_perusahaan g
						 WHERE a.kode_brg=g.kode_brg and g.fgid=1 and hcid=0 AND is_active = true AND periode_start <= now()
						 ORDER BY periode_start DESC 
						 LIMIT 1) as selling,
						h.name_real as userinput,i.name_real as useredit,a.create_time,a.modify_time,a.kel_brg,
						(select z.kode_satuan || '. Isi. ' || z.isikecil 
						from barang_satuan z where kode_brg=a.kode_brg and z.is_aktif='t' order by bsid desc limit 1) as satuan_besar,
						(select z.kode_satuan from barang_satuan z where kode_brg=a.kode_brg and z.is_aktif='t' order by bsid desc limit 1) as sb,
						(select z.isikecil from barang_satuan z where kode_brg=a.kode_brg and z.is_aktif='t' order by bsid desc limit 1) as isi
						, a.kode_brg_lama, a.id_konsol
            -- detail
            , a.persenhna, a.persenip, a.persenop, a.komposisi, a.is_aktif, a.is_obat_luar, a.satuan_dosis, j.produk, (CASE
              WHEN a.generik = '1' THEN 'GENERIK'
              WHEN a.generik = '2' THEN 'NON GENERIK'
              WHEN a.generik = '3' THEN 'LAIN-LAIN'
              ELSE NULL
            END) AS generik, a.dosis, a.p_umum, a.p_bpjs,
            --(CASE WHEN a.skid = '1' THEN 'DRUGS' WHEN a.skid = '2' THEN 'CONSUMABLE' ELSE NULL END) AS tipe_tarif
						k.skname as tipe_tarif
            -- FT-242857-TC103326-CR_2476_-_Tambahan_kolom_data_reuse_pada_tarikan_data_leadtime[AI] START
            , a.keterangan_dosis, a.limit_reuse, a.special_reuse
            -- FT-242857-TC103326-CR_2476_-_Tambahan_kolom_data_reuse_pada_tarikan_data_leadtime[AI] END
            -- detail
                FROM mst_barang a
                INNER JOIN mst_golongan b ON a.kode_golbrg=b.kode_golongan
                INNER JOIN mst_satuan c ON a.kode_satuan=c.kode_satuan
                LEFT JOIN mst_pabrik d ON a.kode_pabrik=d.kode_pabrik
                LEFT JOIN mst_bentuk e ON(a.kode_benbrg=e.kode_bentuk)
                LEFT JOIN mst_lokasi f ON(a.kode_lokasi=f.kode_lokasi)
                LEFT JOIN mst_produk j ON(a.kode_produk=j.kode_produk)
				--LEFT JOIN mst_harga_perusahaan g ON(a.kode_brg=g.kode_brg and g.fgid=1 and hcid=0)
				LEFT JOIN person h ON a.create_id=h.pid
				LEFT JOIN person i ON a.modify_id=i.pid
				LEFT JOIN sub_kategori k ON (a.skid = k.skid)
			    WHERE 1=1 $sqladdme $sql_add2 $sql_add $add_date
			    --AND a.is_aktif = 't'
			    ORDER BY a.nama_brg";
		#$this->myPrint_r($sql);

		//$rs  = $base->dbQuery($sql);
		
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
			if ($tipe_tampilan==1 || $this->get_var('is_rekap') == 't') {
				if($k!='row2' && $k!='mod')$add_link .= "&".$k."=".$v;
			}else{
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
			}
	  	}  
    	$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		if ($xls == 'yes')
        {
			$rs  = $base->dbQuery($sql);
			#echo 'xls==>'.$sql;
			}
		else
		{
			#echo 'bukan xls==>'.$sql;
			if ($tipe_tampilan==1 || $this->get_var('is_rekap') == 't') {
				$p = new TeraNavbar($base,'row');
			}else{
				$p = new TeraNavbar($base,'row');
			}
			$maxnum = 30;
			$rs = $p->Execute($sql,$maxnum,$maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		
		
		if($rs->EOF)
		{
			if($btn_search=='') // awal buka menu, kosongkan list
			{
				$tpl->assign('row','<tr><td align="left" colspan="8">Lakukan pencarian</td></tr>');
				$tpl->assign('row2','<tr><td align="left" colspan="8">Lakukan pencarian</td></tr>');
			}
			else
			{
				$tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
				$tpl->assign('row2','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
			}
		}
		
		$no=1*$arr['row']*30;
		$no2=1*$arr['row']*30;
		while(!$rs->EOF)
		{
			// $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"confirm_fungtion('?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=2','2');\">";
				$fungsi = '<i class="fas fa-edit" title="Edit Barang" style="font-weight:bold;font-size:15pt;"  onclick="confirm_fungtion(\'?is_log='.$is_log.'&mod=farmasi_add_obat_barang&id='.$rs->fields['kode_brg'].'&form_kfa='.$rs->fields['kfa_form'].'&route_kfa='.$rs->fields['route'].'&act=2\',\'2\');"></i>';

				if($this->get_var('is_log') != 't'){
					$fungsi .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-tag" title="Edit HNA Barang" style="font-weight:bold;font-size:15pt;"  onclick="confirm_fungtion(\'?is_log='.$is_log.'&mod=farmasi_add_obat_barang&id='.$rs->fields['kode_brg'].'&is_edit_hna=t&act=2\',\'2\');"></i>';
				}


			//$fungsi.=" &nbsp;<img border='0' src='images/icns/delete.gif' style='cursor: pointer;' onClick=\"removeObat('?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=3&main=t','".$rs->fields['nama_brg']."');\">";
            
			// MASTER BARANG JANGAN DI DELETE BERBAHAYA (PAKE AKTIF/INAKTIF AJA)
			
			//$fungsi.=" &nbsp;<img border='0' src='images/icns/delete.gif' style='cursor: pointer;' onClick='removeObat(\"?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=3&main=t\",\"".$rs->fields['kode_brg']."\");'>";
			
			
			#$fungsi.=" &nbsp;<img border='0' src='images/icon/documents.gif' style='cursor: pointer;' onClick=\"NewWindow('popupW.php?mod=farmasi_edit_satuan_default&kode_brg=".$rs->fields['kode_brg']."&act=addedit','Pilih_Satuan', 400, 430,'yes');return false;\">";
			
			$no++;
			$no2++;
			
			//cek apakah kode barang ini sudah pernah ada pada transakasi test
			//$ceksql="select count(trans_id) from transaksi_test where kode_brg='".$rs->fields['kode_brg']."'";
			//$ada=$base->dbGetOne($ceksql);
			//if($ada>0) $fungsi='';

			// $fungsi2 = '<input type="button" name="btnedit" value="EDIT" class="btn btn-default btn-small" onclick="confirm_fungtion(\'?is_log='.$is_log.'&mod=farmasi_add_obat_barang&id='.$rs->fields['kode_brg'].'&act=2\',\'2\');">';
			 $fungsi2 = '<i class="fas fa-edit" title="Edit Barang" style="font-weight:bold;font-size:15pt;"  onclick="confirm_fungtion(\'?is_log='.$is_log.'&mod=farmasi_add_obat_barang&id='.$rs->fields['kode_brg'].'&form_kfa='.$rs->fields['kfa_form'].'&route_kfa='.$rs->fields['route'].'&act=2\',\'2\');"></i>';
			if($this->get_var('is_log') != 't'){
				$fungsi2 .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-tag" title="Edit HNA Barang" style="font-weight:bold;font-size:15pt;"  onclick="confirm_fungtion(\'?is_log='.$is_log.'&mod=farmasi_add_obat_barang&id='.$rs->fields['kode_brg'].'&is_edit_hna=t&act=2\',\'2\');"></i>';
			}
			$fungsi2 .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-history" title="Log Barang" style="font-weight:bold;font-size:15pt;"  onclick="NewWindow(\'index.php?mod=farmasi_add_obat_barang_nh&cmd=log_barang&kode_brg='.$rs->fields['kode_brg'].'&act=addedit\',\'Pilih_Satuan\', 900, 430,\'yes\');return false;"></i>';
			if($this->get_var('is_log') == 't'){
				$fungsi2 .= '&nbsp;&nbsp;&nbsp;<i class="fas fa-image" title="Gambar Item" style="font-weight:bold;font-size:15pt;"  onclick="showPopup(\''.$rs->fields['kode_brg'].'\');"></i>';
			}

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));
    		$hrg1=($xls == 'yes')? number_format($rs->fields['hna'], 2, ',', ''):$this->format_money($base,$rs->fields['hna']);
			$hrg2=($xls == 'yes')? number_format($rs->fields['selling'], 2, ',', ''):$this->format_money($base,$rs->fields['selling']);
			
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VKODE'		=> $rs->fields['kode_brg'],
				'VNAME'		=> $rs->fields['nama_brg'],
				'VGOL'	=> $rs->fields['kode_golbrg'],
				'HNA'	=> $xls == 'yes' ? number_format($rs->fields['harga_beli'], 2, ',', '') : $rs->fields['harga_beli'],
				'VGOLONGAN'	=> $rs->fields['golongan'],
				'VSATUAN'	=> $rs->fields['satuan'],
				'VKDSATUAN'	=> $rs->fields['kode_satuan'],
				'VSATUAN_BESAR'	=> $rs->fields['satuan_besar'],
				'VSATUAN_BESAR2'	=> $rs->fields['sb'],
				'VISI'		=> $rs->fields['isi'],
				'VKATEGORI_BARANG'	=> $rs->fields['kel_brg'],
                'VMATERIAL' => $rs->fields['material'],
                'VKOMODITI' => $rs->fields['komoditi'],
				'VHARGAS'	=> $hrg1,
				'VJUAL'	=> $hrg2,
				'VPRINCIPAL'=> $rs->fields['principal'],
				'VUSERINPUT'=> $rs->fields['userinput'].' ['.date('d-m-Y H:i',strtotime($rs->fields['create_time'])).']',
				'VUSERUPDATE'=> $rs->fields['useredit'].' ['.date('d-m-Y H:i',strtotime($rs->fields['modify_time'])).']',
				'FUNGSI'	=> $fungsi,
				'FUNGSI2'	=> $fungsi2,
				'VKODE_BRG_LAMA' => $rs->fields['kode_brg_lama'],
        'VID_KONSOL' => $rs->fields['id_konsol'],
        'VPERSENHNA' => $rs->fields['persenhna'],
        'VPPPNRI' => $rs->fields['persenip'],
        'VPPPNRJ' => $rs->fields['persenop'],
        'VGENERIC' => $rs->fields['generik'],
        'VZAT_AKTIF' => $rs->fields['komposisi'],
        'VIS_AKTIF' => $rs->fields['is_aktif'],
        'VPRODUCT_TYPE' => $rs->fields['produk'],
        'VTIPE_TARIF' => $rs->fields['tipe_tarif'],
        'VOBAT_LUAR' => $rs->fields['is_obat_luar'],
        'VSATUAN_DOSIS' => $rs->fields['satuan_dosis'],
        'VDOSIS' => $rs->fields['dosis'],
        'VP_BPJS' => $rs->fields['p_bpjs'],
        'VP_UMUM' => $rs->fields['p_umum'],
        // FT-242857-TC103326-CR_2476_-_Tambahan_kolom_data_reuse_pada_tarikan_data_leadtime[AI] START
        'VKETERANGAN_DOSIS' => $rs->fields['keterangan_dosis'],
        'VLIMIT_REUSE' => $xls == 'yes' ? number_format($rs->fields['limit_reuse'], 2, ',', '') : $rs->fields['limit_reuse'],
		'VSPECIAL_REUSE' => $rs->fields['special_reuse'] == 't' ? 'Ya' : 'Tidak',
        // FT-242857-TC103326-CR_2476_-_Tambahan_kolom_data_reuse_pada_tarikan_data_leadtime[AI] END
			));
			$tpl->parseConcatDynamic('row');

			 if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row2',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row2',array('VLEGEND'=>""));
    		$hrg1=($xls == 'yes')? number_format($rs->fields['hna'], 2, ',', ''):$this->format_money($base,$rs->fields['hna']);
			$hrg2=($xls == 'yes')? number_format($rs->fields['selling'], 2, ',', ''):$this->format_money($base,$rs->fields['selling']);
			
			$tpl->assignDynamic('row2',array(
				'VNO2'		=> $no2,
				'VKODE'		=> $rs->fields['kode_brg'],
				'VNAME'		=> $rs->fields['nama_brg'],
				'VGOL'	=> $rs->fields['kode_golbrg'],
				'HNA'	=> $xls == 'yes' ? number_format($rs->fields['harga_beli'], 2, ',', '') : $rs->fields['harga_beli'],
				'VGOLONGAN'	=> $rs->fields['golongan'],
				'VSATUAN'	=> $rs->fields['satuan'],
				'VSATUAN_BESAR'	=> $rs->fields['satuan_besar'],
				'VSATUAN_BESAR2'	=> $rs->fields['sb'],
				'VISI'		=> $rs->fields['isi'],
				'VKATEGORI_BARANG'	=> $rs->fields['kel_brg'],
                'VMATERIAL' => $rs->fields['material'],
                'VKOMODITI' => $rs->fields['komoditi'],
				'VHARGAS'	=> $hrg1,
				'VJUAL'	=> $hrg2,
				'VPRINCIPAL'=> $rs->fields['principal'],
				'VUSERINPUT'=> $rs->fields['userinput'].' ['.$rs->fields['create_time'].']',
				'VUSERUPDATE'=> $rs->fields['useredit'].' ['.$rs->fields['modify_time'].']',
				'FUNGSI'	=> $fungsi,
				'FUNGSI2'	=> $fungsi2,
				'VKODE_BRG_LAMA' => $rs->fields['kode_brg_lama'],
				'VID_KONSOL' => $rs->fields['id_konsol'],
			));
			$tpl->parseConcatDynamic('row2');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_farmasi_list_obat_barang_old_yahya($base) /*{{{*/
	{
		
        #$base->db->debug =true;
        $_SESSION["datax"] = ""; 
        unset($_SESSION["datax"]);
        
        $_SESSION["deleted"] = ""; 
        unset($_SESSION["deleted"]);
        
		//if($_SESSION['userdata']->pid==1)$base->db->debug = true;
		
		if ($this->get_var('xls') == 'yes')
        {
	      $tpl = $base->_get_tpl('farmasi_list_obat_barang_print.html');
		  $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=master_obat.xls');
	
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
			$tpl = $base->_get_tpl('farmasi_list_obat_barang.html');
			$tpl->defineDynamicBlock('row');
		 }
		 
		
		$key_name=$this->get_var('key_name');
		$gol=$this->get_var('gol');
		$is_log=$this->get_var('is_log');
		$sqladd='';
		if($is_log=='t') {
			$sqladdme =" AND a.is_logistik = 't' ";
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log='t'  ORDER BY golongan";
			$dt_bt=$base->getLang('Data Logistik');
			$ae_bt=$base->getLang('Logistik');
			$nm_bt=$base->getLang('Nama Logistik');
			$gol_bt=$base->getLang('Golongan Logistik');
		}
		else{
			$is_log='f';
			$sqladdme =" AND a.is_logistik='f' ";
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log is Null or is_log='f'  ORDER BY golongan";
			$dt_bt= $base->getLang('Data Obat dan Barang');
			$ae_bt= $base->getLang('Obat dan Barang');
			$nm_bt= $base->getLang('Nama Obat/Alkes');
			$gol_bt= $base->getLang('Golongan Obat/Alkes');
		}
        
		$rs_gol_obat=$base->dbQuery($sql_gol_obat); 
		$comb_gol=$rs_gol_obat->getMenu2('gol',$gol,true,0,true,'class="textbox"');
		
        $tpl->assign(array(
			'CARI'		           => $base->getLang('  CARI  '),
			'Data Obat dan Barang' => $dt_bt,
			'Obat dan Barang'	   => $ae_bt,
			'Nama Obat/Alkes'	   => $nm_bt,
			'Golongan Obat/Alkes'  => $gol_bt,
			'Kode'		           => $base->getLang('Kode'),
			'Satuan'		       => $base->getLang('Satuan'),
			'Satuan Besar'		       => $base->getLang('Satuan Besar'),
			'Isi'		      	   => $base->getLang('Isi'),
            'Material Group'       => $base->getLang('Material Group'),
            'Komoditi'             => $base->getLang('Komoditi'),
			'Harga Standar'		   => $base->getLang('HNA+PPN'),
			'Principal'		       => $base->getLang('Principal'),
			'harga_jual'		   => $base->getLang('Harga Jual IP/OP (group standar)'),
			'Nama'		           => $base->getLang('Key Search'),
			'LOG'		           => $is_log,
			'TAMBAH'		       => $base->getLang('TAMBAH'),
			'Golongan Barang'	   => $base->getLang('Golongan Barang'),
			'Kode Golongan'		   => $base->getLang('Kode Golongan'),	 
			'VKEY'		           => $key_name,
			'VGOL'		           => $comb_gol,
			'USERINPUT'		       => $base->getLang('User Input'),
			'USERUPDATE'		       => $base->getLang('User Edit'),
		));
        
        $sql_add  = "";
		$sql_add2 = "";
        
        if($gol!="")
			$sql_add=" AND a.kode_golbrg='".$gol."'";
        
		//keaktifan ====
		$keaktifan = $this->get_var('aktif');
		if($keaktifan!="")
			$sql_add.= " AND  a.is_aktif = $keaktifan ";
		
		$sqlaktif = "select 'Aktif', 'true' UNION
					 select 'Tidak Aktif', 'false' ";
		$rsaktif=$base->dbQuery($sqlaktif); 
		$cbaktif=$rsaktif->getMenu2('aktif',$keaktifan,true,0,true,'class="textbox"');
		$tpl->assign('VAKTIF',$cbaktif);
		//==============
		
        if($key_name!="")    
		    $sql_add2 = " AND upper(a.kode_brg||a.nama_brg) LIKE upper('%".$key_name."%') ";
			//$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";
			
        
        $sql = "SELECT a.kode_brg,a.nama_brg, a.kode_golbrg, b.golongan, f.keterangan AS komoditi, e.bentuk AS material, c.satuan,a.hna,d.nama_pabrik as principal, a.is_aktif,g.selling,h.name_real as userinput,i.name_real as useredit,a.create_time,a.modify_time,(select z.kode_satuan || '. Isi. ' || z.isikecil from barang_satuan z where kode_brg=a.kode_brg and z.is_aktif='t' order by bsid desc limit 1) as satuan_besar
                FROM mst_barang a
                INNER JOIN mst_golongan b ON a.kode_golbrg=b.kode_golongan
                INNER JOIN mst_satuan c ON a.kode_satuan=c.kode_satuan
                LEFT JOIN mst_pabrik d ON a.kode_pabrik=d.kode_pabrik
                LEFT JOIN mst_bentuk e ON(a.kode_benbrg=e.kode_bentuk)
                LEFT JOIN mst_lokasi f ON(a.kode_lokasi=f.kode_lokasi)
				LEFT JOIN mst_harga_perusahaan g ON(a.kode_brg=g.kode_brg and g.fgid=1 and hcid=0)
				LEFT JOIN person h ON a.create_id=h.pid
				LEFT JOIN person i ON a.modify_id=i.pid
			    WHERE 1=1 $sqladdme $sql_add2 $sql_add
			    ORDER BY a.nama_brg";
		//$this->myPrint_r($sql);
		//$rs  = $base->dbQuery($sql);
		
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
    	$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		if ($this->get_var('xls') == 'yes')
        {
			$rs  = $base->dbQuery($sql);
			#echo 'xls==>'.$sql;
			}
		else
		{
			#echo 'bukan xls==>'.$sql;
			$p = new TeraNavbar($base,'row');
			$maxnum = 30;
			$rs = $p->Execute($sql,$maxnum,$maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		
		
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
		}
		
		$no=1*$arr['row']*30;
		while(!$rs->EOF)
		{
			$fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"confirm_fungtion('?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=2','2');\">";
			//$fungsi.=" &nbsp;<img border='0' src='images/icns/delete.gif' style='cursor: pointer;' onClick=\"removeObat('?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=3&main=t','".$rs->fields['nama_brg']."');\">";
            
			// MASTER BARANG JANGAN DI DELETE BERBAHAYA (PAKE AKTIF/INAKTIF AJA)
			
			//$fungsi.=" &nbsp;<img border='0' src='images/icns/delete.gif' style='cursor: pointer;' onClick='removeObat(\"?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=3&main=t\",\"".$rs->fields['kode_brg']."\");'>";
			
			
			$fungsi.=" &nbsp;<img border='0' src='images/icon/documents.gif' style='cursor: pointer;' onClick=\"NewWindow('popupW.php?mod=farmasi_edit_satuan_default&kode_brg=".$rs->fields['kode_brg']."&act=addedit','Pilih_Satuan', 400, 430,'yes');return false;\">";
			
			$no++;
			
			//cek apakah kode barang ini sudah pernah ada pada transakasi test
			//$ceksql="select count(trans_id) from transaksi_test where kode_brg='".$rs->fields['kode_brg']."'";
			//$ada=$base->dbGetOne($ceksql);
			//if($ada>0) $fungsi='';

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));
    		$hrg1=($this->get_var('xls') == 'yes')? $rs->fields['hna']:$this->format_money($base,$rs->fields['hna']);
			$hrg2=($this->get_var('xls') == 'yes')? $rs->fields['selling']:$this->format_money($base,$rs->fields['selling']);
			
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VKODE'		=> $rs->fields['kode_brg'],
				'VNAME'		=> $rs->fields['nama_brg'],
				'VGOL'	=> $rs->fields['kode_golbrg'],
				'VGOLONGAN'	=> $rs->fields['golongan'],
				'VSATUAN'	=> $rs->fields['satuan'],
				'VSATUAN_BESAR'	=> $rs->fields['satuan_besar'],
                'VMATERIAL' => $rs->fields['material'],
                'VKOMODITI' => $rs->fields['komoditi'],
				'VHARGAS'	=> $hrg1,
				'VJUAL'	=> $hrg2,
				'VPRINCIPAL'=> $rs->fields['principal'],
				'VUSERINPUT'=> $rs->fields['userinput'].' ['.$rs->fields['create_time'].']',
				'VUSERUPDATE'=> $rs->fields['useredit'].' ['.$rs->fields['modify_time'].']',
				'FUNGSI'	=> $fungsi,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_list_principal_select($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('list_principal_select.html');
		$tpl->defineDynamicBlock('row');
		$name=$this->get_var('name');
		$address=$this->get_var('address');
		$tpl->assign(array(
			'CARI'		=> $base->getLang('  CARI  '),
			'Data Principal' => $base->getLang('Data Principal'),
			'Nama Principal' => $base->getLang('Nama Principal'),
			'Alamat'		 => $base->getLang('Alamat'),
			'Kode Principal' => $base->getLang('Kode Principal'),
			'Kota'		     => $base->getLang('Kota'),
			'Kode Pos'		 => $base->getLang('Kode Pos'),
			'Keterangan'	 => $base->getLang('Keterangan'),
			'Nama'		     => $base->getLang('Nama'),
			'TAMBAH'		 => $base->getLang('TAMBAH'),
			'Kontak Person'	 => $base->getLang('Kontak Person'),
			'VKEY'		     => $name,
			'VKEY2'		     => $address,
		));
		
		// 20100805, joko : yang nullnya ngga dapat, harus pake coalesce
		$sql = "SELECT * from mst_pabrik where upper(coalesce(alamat_pabrik,'')) LIKE '%".strtoupper($address)."%'
			AND upper(coalesce(nama_pabrik,'')) LIKE '%".strtoupper($name)."%'
			ORDER BY nama_pabrik";
		//echo $sql;	
			
		//$rs  = $base->dbQuery($sql);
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
		$rs = $p->Execute($sql,$maxnum,$maxnum);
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
		
		$no=1*$arr['row']*30;
		while(!$rs->EOF)
		{	
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VKODE'		=> $rs->fields['kode_pabrik'],
				'VNAME'		=> $rs->fields['nama_pabrik'],
				'VADDRESS'		=> $rs->fields['alamat_pabrik'],
				'VCITY'		=> $rs->fields['kota_pabrik'],
				'VKET'		=> $rs->fields['ket_pabrik'],
				'VKONTAK'		=> $rs->fields['kontak'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_farmasi_add_obat_barang_14april2020($base) /*{{{*/
	{
		 // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$id=$this->get_var('id');
		$is_log=$this->get_var('is_log','f');

		if($is_log =='t'){
	    		$disp_log = 'none';
		    }
		    else{
		    	$disp_log = '';
		    }

		//delete data
		//--------------------------------start delete------------------------------------

		if(($this->get_var('main')=='t') && ($this->get_var('act')=='3')){
               // if($_SESSION['userdata']->pid==1){ var_dump($id); $base->db->debug = true;}
			$base->db->beginTrans();
            $base->dbquery($this->lock_sql);
	      	$ok=false;

			$rs=$base->dbGetOne("SELECT kode_brg FROM gl_transdetail WHERE kode_brg='".$id."'");

			if($rs=='')
                $ok=true;

			if($ok){
				$ok=$base->dbQuery("DELETE FROM barang_satuan WHERE TRIM(kode_brg)=TRIM('$id')");
			}
            if($ok)
                $ok=$base->dbQuery("DELETE FROM mst_harga_perusahaan WHERE TRIM(kode_brg)=TRIM('{$id}')");

			if($ok)
				$ok=$base->dbQuery("DELETE FROM mst_barang WHERE TRIM(kode_brg)=TRIM('$id')");
			if(!$ok)
			{
				$base->db->rollBackTrans();
				die('gagal');
				/*echo"<script language='javascript'>window.alert('Gagal Menghapus Data  !!!');window.location.replace('?mod=farmasi_list_obat_barang&is_log=".$is_log."');</script>";*/
			}
			else
			{
				$base->db->commitTrans();
				die('sukses');
				/*echo"<script language='javascript'>window.alert('Data Berhasil Dihapus');window.location.replace('?mod=farmasi_list_obat_barang&is_log=".$is_log."'); </script>";*/
			}
			exit;
		}
		//--------------------------------end delete------------------------------------

		$tpl = $base->_get_tpl('farmasi_add_obat_barang.html');
		$tpl->defineDynamicBlock('row');

		$kate_brg     = $this->get_var('kate_brg');
		$dosis        = $this->get_var('dosis',0);
		$signa        = $this->get_var('signa');
		$signa_tamb   = $this->get_var('signa_tamb');
		$expire       = $this->get_var('expire');
		$peringatan   = $this->get_var('peringatan');
		$kd_brg       = trim($this->get_var('kd_brg'));
		$default_lama = $this->get_var('default_lama');
		$nm_brg       = $this->get_var('nm_brg');
		$nama_brg_alias       = $this->get_var('nm_brg_alias');
		$hrg_dsr      = $this->get_var('hrg_dsr2',0);
        $hrg_dsr2     = $this->get_var('hrg_dsr',0);
		$hrg_bli      = $this->get_var('hrg_bli',0);
		$hrg_stndr    = $this->get_var('hrg_stndr',10);
		$hrg_stndr2   = $this->get_var('hrg_stndr2',0);
		$ppn_ri       = $this->get_var('ppn_ri',0);
		$ppn_ri2      = $this->get_var('ppn_ri2',0);
		$ppn_rj       = $this->get_var('ppn_rj',0);
		$ppn_rj2      = $this->get_var('ppn_rj2',0);
		$mrgn_op      = $this->get_var('mrgn_op',0);
		$mrgn_op2     = $this->get_var('mrgn_op2',0);
		$mrgn_ip      = $this->get_var('mrgn_ip',0);
		$mrgn_ip2     = $this->get_var('mrgn_ip2',0);
		$avg_hrg      = $this->get_var('avg_hrg',0);
		$stok_min     = $this->get_var('stok_min',0);
		$reorder_level= $this->get_var('reorder_level',0);
		$ket          = $this->get_var('ket');
		$komp         = $this->get_var('komp');
		$cls_type     = $this->get_var('cls_type');
		$aktif        = $this->get_var('aktif');
		$indikasi     = $this->get_var('indikasi');
        $kd_principal = $this->get_var('kd_principal');
		$nm_principal = $this->get_var('nm_principal');
		$lokasi       = $this->get_var('lokasi',0);
        $mat_group    = $this->get_var('mat_group');
		$gol          = $this->get_var('gol');
		$act          = $this->get_var('act');
		$satuan       = $this->get_var('satuan');
		$default      = $this->get_var('default');
        $askes        = ($this->get_var('askes')!='t')?"f":$this->get_var('askes');
        $satuan_dosis = $this->get_var('satuan_dosis');
        $is_pembulatan = $this->get_var('is_pembulatan','f');
        $paten_generik = $this->get_var('paten_generik') ;
        $is_oot        = $this->get_var('is_oot', 'f');


    $route = $this->get_var('route', '');
    $instruksi_tambahan = $this->get_var('instruksi_tambahan', '');
    $jenis_penjamin = $this->get_var('jenis_penjamin', 'umum');
    $lama_hari = $this->get_var('lama_hari', 0);
    $keterangan_dosis = $this->get_var('keterangan_dosis', '');

    $atc_class = $this->get_var('atc_class', '');
    $atc_class_id = $this->get_var('atc_class_id', '');
    $regulatory = $this->get_var('regulatory', '');
    $regulatory_id = $this->get_var('regulatory_id', '');

    $tpl->assign(array(
    	'DISP_CEK'	=> $disp_log,
    ));

		//pengecekan nilai jika eksekusi unutk edit data
		//-----------------------start---------------------
			if($this->get_var('main')!='t'  && $id!="")
			{
				$tpl->assign(array(
					'KODE' => '',
					'LASTCODE' => '',
				));


				//[TID: 55521] JAPAR: UNTUK BLOCK PERUBAHAN SATUAN TERKECIL JIKA ADA STOK ATAU TRANSAKSI
				$search_stock_q = $base->dbQuery("SELECT kode_brg FROM gl_transdetail aa WHERE aa.kode_brg = '{$id}'");
				if($search_stock_q->EOF) {
					$tpl->assign('BLOCK_EDIT_SATUAN_TERKECIL', '0');
				} else {
					$tpl->assign('BLOCK_EDIT_SATUAN_TERKECIL', '1');
				}

				$sqlEdit="SELECT a.*,rtrim(a.kode_satuan) as kode_satuan, b.margin_persen
                          FROM mst_barang a
                          LEFT JOIN mst_harga_perusahaan b ON(a.kode_brg=b.kode_brg AND b.fgid=1 AND b.hcid=0)
                          WHERE a.kode_brg='".$id."'";
				# $this->myprint_r($sqlEdit);
                $data_barang   = $base->dbQuery($sqlEdit);
				$hrg_bli       = $data_barang->fields['harga_beli'];
				$lokasi        = $data_barang->fields['kode_lokasi'];
                $mat_group     = $data_barang->fields['kode_benbrg'];
				$kd_principal  = $data_barang->fields['kode_pabrik'];
				$default       = $data_barang->fields['kode_satuan'];
				$gol           = $data_barang->fields['kode_golbrg'];
				$kate_brg      = $data_barang->fields['kel_brg'];
				$nm_brg        = $data_barang->fields['nama_brg'];
				$hrg_dsr       = $data_barang->fields['harga_dasar_old'];
                $hrg_dsr2      = $data_barang->fields['harga_dasar'];
				$ket           = $data_barang->fields['ketbrg'];
				$stok_min      = $data_barang->fields['min_stok'];
				$komp          = $data_barang->fields['komposisi'];
                $indikasi      = $data_barang->fields['no_batch'];
				$kd_brg        = $data_barang->fields['kode_brg'];
				$reorder_level = $data_barang->fields['level'];
				$hrg_stndr     = $data_barang->fields['persenhna'];
				$signa         = $data_barang->fields['signa'];
				$signa_tamb    = $data_barang->fields['signa_tambahan'];
				$dosis         = $data_barang->fields['dosis'];
				$expire        = $data_barang->fields['expire'];
				$peringatan    = $data_barang->fields['peringatan'];
				$ppn_rj        = $data_barang->fields['persenop'];
				$ppn_ri        = $data_barang->fields['persenip'];
				$mrgn_op       = $data_barang->fields['margin_persen']; //diambil dari mst_harga_perusahaan
				$mrgn_ip       = $data_barang->fields['marginip'];
				$mrgn_op2      = $data_barang->fields['sellingop'];
				$mrgn_ip2      = $data_barang->fields['sellingip'];
				$aktif         = $data_barang->fields['is_aktif'];
                $centang       = ($data_barang->fields['is_askes']=='t')?"checked='checked'":"";
                $askes         = ($data_barang->fields['is_askes']!='t')?"f":$data_barang->fields['is_askes'];
				$cls_type      = $data_barang->fields['moving'];
				$avg_hrg       = $data_barang->fields['hargaratarata'];
				$nm_principal  = $base->dbGetOne("SELECT nama_pabrik FROM mst_pabrik where kode_pabrik='".$kd_principal."'");//mencari nama pabrik
                $is_pembulatan = $data_barang->fields['is_pembulatan'];
                $paten_generik = $data_barang->fields['generik'];

				$hrg_stndr2    = $data_barang->fields['hrg_stndr2'];
				$ppn_ri2       = $data_barang->fields['ppn_ri2'];
				$ppn_rj2       = $data_barang->fields['ppn_rj2'];
				$satuan        = $data_barang->fields['satuan'];
                $satuan_dosis  = $data_barang->fields['satuan_dosis'];

                $centang_oot   = $data_barang->fields['is_oot'] == 't' ? "checked='checked'" : "";
                $is_oot        = $data_barang->fields['is_oot'] == 't' ? $data_barang->fields['is_oot'] : 'f';

        $route = $data_barang->fields['route'];
        $instruksi_tambahan = $data_barang->fields['instruksi_tambahan'];
        $jenis_penjamin = $data_barang->fields['jenis_penjamin'];
        $lama_hari = $data_barang->fields['lama_hari'];
        $keterangan_dosis = $data_barang->fields['keterangan_dosis'];
				$nama_brg_alias        = $data_barang->fields['nama_brg_alias'];

				$atc_class_id = $data_barang->fields['acid'];
				$regulatory_id = $data_barang->fields['reguid'];

                $sqlsat="SELECT rtrim(kode_satuan) AS kode_satuan,isikecil, is_aktif FROM barang_satuan WHERE kode_brg='".$id."' ORDER BY bsid";
				$sat=$base->dbQuery($sqlsat);
				$i=0;
                if(!$_SESSION["datax"])
                {
                    $_SESSION["deleted"] = "";
                    unset($_SESSION["deleted"]);

    				while(!$sat->EOF){
    					$i++;

                        $_SESSION["datax"][$i]["kode_satuan"] = $sat->fields['kode_satuan'];
                        $_SESSION["datax"][$i]["isikecil"] = $sat->fields['isikecil'];
                        $_SESSION["datax"][$i]["is_aktif"] = $sat->fields['is_aktif'];

                        $satuan[$i][0] = $_SESSION["datax"][$i]["kode_satuan"];
    					$satuan[$i][1] = $_SESSION["datax"][$i]["isikecil"];
                        $satuan[$i][2] = $_SESSION["datax"][$i]["is_aktif"];

                        //echo $_SESSION["datax"][$i]["kode_satuan"];

                        $sat->movenext();
    				}
                }
                else
                {
                    for($j=1; $j<=count($_SESSION["datax"]); $j++)
                    {
                        $i++;
                        //echo $_SESSION["datax"][$j]['kode_satuan'];

    					//$satuan[$i][0]=$v['kode_satuan'];
    					//$satuan[$i][1]=$v['isikecil'];

                        $satuan[$j][0]=$_SESSION["datax"][$j]['kode_satuan'];
    					$satuan[$j][1]=$_SESSION["datax"][$j]['isikecil'];
                        $satuan[$j][2]=$_SESSION["datax"][$j]['is_aktif'];
                    }
                }
				$g=0;
                //echo count($_SESSION["datax"]);
                $xx=0;
				foreach($_SESSION["datax"] as $x => $st){
				    $xx++;
					if($st['kode_satuan']==$data_barang->fields['kode_satuan']){
						$def='t';
					}
					else $def='f';
					$tpl->assignDynamic('row',array(
						'NAME' =>$data_barang->fields['kode_satuan'],
						'KODE' => $st['kode_satuan'],
						'KECIL' => $st['isikecil'],
						'DEFAULT' => $def,
                        'IS_AKTIF' => $st['is_aktif'],
						'NO' => $g,
						));
					$tpl->parseConcatDynamic('row');
					$g++;
				}
			}
			else{

				// 20100805 joko: nambahin kode terakhir , khusus obat, jadi enak kalo nambahin master data baru
				//if($is_log == 't')
				//{
					$tpl->assign(array(
						'KODE' => '',
						'LASTCODE' => '',
					));
				/*}
				else
				{
					$tpl->assign(array(
						'KODE' => $base->getLang('Kode Terakhir'),
						'LASTCODE' => $base->dbgetone("SELECT max(a.kode_brg)
													   FROM mst_barang a, mst_golongan b
													   WHERE a.kode_brg <> 'OBT00000' AND a.kode_golbrg = b.kode_golongan AND b.is_log = 'f'"),
					));
				}*/

				$tpl->assign('row','');
			}
		//-----------------------end---------------------


		// add
		//--------------------start add-----------------------------------------
		if($this->get_var('main')=='t'  && $this->get_var('act')=='1'){
		     if ($kate_brg == "" ){
		          $msg_alert=" Kelompok Barang Tidak Boleh Kosong !!!";
		          $focus='kate_brg';
		      }
		      else If ($nm_brg == "" ){
		         $msg_alert="Nama Barang Tidak Boleh Kosong !!!";
		         $focus='nm_brg';
		      }
		      else If (trim($hrg_bli) == "" ){
		         $msg_alert="Harga Beli Tidak Boleh Kosong !!!";
		         $focus='hrg_dsr';
		      }
		      else If ($gol == "" ){
		         $msg_alert="Golongan Barang Tidak Boleh Kosong !!!";
		         $focus='gol';
		      }
              /*
		      else If ($lokasi == "" ){
		         $msg_alert="Lokasi Barang Masih Kosong !!!";
		         $focus='lokasi';
		      }
              */
		      else If ($default == "" ){
		         $msg_alert="Satuan Barang Masih Kosong !!!";
		         $focus='sat_brg';
		      }
		      else If ($stok_min == "" ){
		         $msg_alert="Stok Minimal Tidak Boleh Kosong !!!";
		         $focus='stok_min';
		      }
		      else{
		       	 $msg_alert="";
		         $focus='';
			}

			// print_r($this->P);
			 // Cem Kasteb rarang
			  $kodebrglama=$base->dbGetone("select kode_brg from mst_barang where kode_brg='{$kd_brg}'");
			  if ($kodebrglama!='')
			  {
				 	$_SESSION["datax"] = "";
	                unset($_SESSION["datax"]);
			  		echo"<script language='javascript'>window.alert('Kode Barang : ".$kd_brg." Sudah ada  !!!');window.location.replace('?act=1&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."');</script>";
			  }

		      if($msg_alert=="" && $focus==""){
		      	$base->db->beginTrans();
				$ok=true;
				//--- tara ini dirubah algi setekah barangnya yang baru
	      	 	/*$new_kode_barang=$base->dbGetOne("select max(kode_brg) from mst_barang where kode_brg not like 'OBT%' and kode_brg not like 'AKS%'
and kode_brg not like 'FA%' and kode_brg not like 'BRG%'")*1+1;

				if($new_kode_barang < 10) $new_kode_barang = "0000000" . $new_kode_barang;
				elseif($new_kode_barang < 100) $new_kode_barang =  "000000" . $new_kode_barang;
				elseif($new_kode_barang < 1000) $new_kode_barang = "00000" . $new_kode_barang;
				elseif($new_kode_barang < 10000) $new_kode_barang = "0000" . $new_kode_barang;
				elseif($new_kode_barang < 100000) $new_kode_barang = "000" . $new_kode_barang;
				elseif($new_kode_barang < 1000000) $new_kode_barang = "00" . $new_kode_barang;
				elseif($new_kode_barang < 10000000) $new_kode_barang = "0" . $new_kode_barang;
				else $new_kode_barang = $new_kode_barang;*/
    			$new_kode_barang=$kd_brg;
    			/*
                $valueadd="";
    			$fieldadd="";
		      	 if($is_log=='t')  {
		      	 	$fieldadd=',is_logistik';
		      	 	$valueadd=",'t'";
		      	}
                */

		      	if($regulatory_id=='')
		      	{
		      		$regulatory_id = 'Null';
		      	}

		      	if($atc_class_id=='')
		      	{
		      		$atc_class_id = 'Null';
		      	}



		      	 $sql="
		      	 	 INSERT INTO
			      	 mst_barang(kode_brg,kode_benbrg,kode_lokasi,kode_pabrik,kode_satuan,kode_golbrg,kel_brg,
			      	 nama_brg,harga_dasar,ketbrg,harga_jual,min_stok,harga_askes,harga_dasar_old,harga_jual_old,
			      	 komposisi,no_batch, create_id,modify_id,
					 persen,persen_jaminan,persenhna,hna,
			      	 signa,signa_tambahan,dosis,expire,peringatan,
			      	 hargaratarata,persenop,persenip,marginop,marginip,
			      	 sellingop,sellingip,minfm,discount,is_aktif,is_askes,harga_beli,is_logistik, satuan_dosis, is_pembulatan, generik, is_oot
			      	 , route, instruksi_tambahan, jenis_penjamin, lama_hari,nama_brg_alias,keterangan_dosis,acid,reguid) VALUES
			      	 ('".$new_kode_barang."','".$mat_group."','".$lokasi."','".$kd_principal."','".$default."','".$gol."','".$kate_brg."',
			      	 '".$nm_brg."',".$hrg_dsr.",'".$ket."',0,'".$stok_min."',0,".$hrg_dsr.",0,
			      	 '".$komp."','".$indikasi."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."',
			      	  0,0,".$hrg_stndr.",".$hrg_stndr2.",
			      	 '".$signa."','".$signa_tamb."',".$dosis.",'".$expire."','".$peringatan."',
			      	 0,".$ppn_rj.",".$ppn_ri.",".$mrgn_op.",".$mrgn_ip.",
			      	 ".$mrgn_op2.",".$mrgn_ip2.",0,0,'".$aktif."','".$askes."',".$hrg_bli.",'".$is_log."','".$satuan_dosis."','".$is_pembulatan."', '".$paten_generik."', '".$is_oot."'
			      	 ,'$route', '$instruksi_tambahan', '$jenis_penjamin', '$lama_hari', '".$nama_brg_alias."','".$keterangan_dosis."',".$atc_class_id.",".$regulatory_id.")";
				$ok=$base->dbQuery($sql);
				//print_r($ok);
				//die();

			if($ok)
				{
					$i=1;
					foreach($satuan as $x => $sat)
					{
						if($sat[1]=="")$sat[1]=1;
                        if($sat[2]=="")$sat[2]="f";
						$sql2="insert into barang_satuan(no_item,kode_brg,kode_satuan,isikecil, is_aktif) values(".$i++.",'".$new_kode_barang."','".$sat[0]."','".$sat[1]."','".$sat[2]."')";
						//echo($sql2."<br>");
						$ok=$base->dbQuery($sql2);
						if(!$ok)
						{
							$ok=false;
							break;
						}
					}
				}
			/*else
			{
				die('Salah Mang');}*/

            $margin_rp = $mrgn_op2 - $ppn_rj2;
            /*
            if($ok)
            {
                if($is_log!='t')
                {
                    $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan
                                                (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id)
                                         VALUES (1,0,'{$new_kode_barang}', {$ppn_rj2},{$mrgn_op2}, {$mrgn_op}, {$margin_rp},".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")");
                }

            }
            */

		// if($ok)
  //           {
  //              //if($bisa_dijual=='t') // di comment, ini hanya ada di kedoya
  //               {

	 //                    $rs_periode = $base->dbQuery("SELECT * FROM periode_tarif");
	 //                    $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");
	 //                    $rs_kelas = $base->dbQuery("SELECT hcid, class_name FROM hotel_class");

	 //                    while(!$rs_periode->EOF)
	 //                    {
	 //                        if(!$ok) break;
	 //                        $rs_group->movefirst();

	 //                        while(!$rs_group->EOF)
	 //                        {
	 //                            if(!$ok) break;
	 //                            $rs_kelas->movefirst();

	 //                            while(!$rs_kelas->EOF)
	 //                            {
	 //                              if(!$ok) break;

	 //                              $margin_jual_persen = $base->dbGetone("SELECT margin FROM mst_margin_obat_kelas a, range_harga b WHERE a.hcid = {$rs_kelas->fields['hcid']} AND a.fgid={$rs_group->fields['fgid']} AND a.rhid=b.rhid AND $hrg_stndr2 BETWEEN b.batas_bawah AND b.batas_atas");

	 //                             	$margin_rp = $hrg_stndr2 * ($margin_jual_persen) / 100;
		// 		                    $selling = $hrg_stndr2 * ($margin_jual_persen+100) / 100;
		// 		                    $selling = ($ppn_rj/100 * $selling) + $selling;

		// 		                    if($margin_jual_persen=='' OR $margin_jual_persen=='0')
		// 		                    {
		// 		                        $ok = false;
		// 		                        $base->db->rollbackTrans();
		// 		                        die("<script>
		// 		                                alert('Margin harga jual untuk kelas {$rs_kelas->fields['class_name']} belum disetting. Hubungi Keuangan !');
		// 		                                window.location.replace('?mod=farmasi_add_obat_barang&act=1&is_log=$is_log=is_fa=$is_fa');
		// 		                            </script>");
		// 		                    }

	 //                              $mhpid = $base->dbgetOne("SELECT mhpid
	 //                                                        FROM mst_harga_perusahaan
	 //                                                        WHERE fgid=".$rs_group->fields['fgid']." AND
	 //                                                              hcid=".$rs_kelas->fields['hcid']." AND
	 //                                                              kode_brg='".$new_kode_barang."' AND
	 //                                                              periode_id=".$rs_periode->fields['periode_id']);

	 //                              if($mhpid=='')
	 //                              {
	 //                                $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan
	 //                                                (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id,
	 //                                                periode_id, periode_start, is_active)
	 //                                         VALUES (".$rs_group->fields['fgid'].",".$rs_kelas->fields['hcid'].",'{$new_kode_barang}', {$hrg_stndr2},{$selling},
	 //                                                {$margin_jual_persen}, {$margin_rp},".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",
	 //                                          ".$rs_periode->fields['periode_id'].", '".$rs_periode->fields['periode_start']."', '".$rs_periode->fields['is_active']."')");
	 //                              }
	 //                              else
	 //                              {
	 //                                $ok = $base->dbQuery("UPDATE mst_harga_perusahaan
	 //                                                     SET hna=$hrg_stndr2,
	 //                                                         selling=$selling,
	 //                                                         margin_persen=$margin_jual_persen,
	 //                                                         margin_rp=$margin_rp,
	 //                                                         modify_id=".$this->S['userdata']->pid.",
	 //                                                         modify_time='now()'
	 //                                                    WHERE mhpid=".$mhpid);
	 //                              }

	 //                              $rs_kelas->movenext();
	 //                          }

	 //                          $rs_group->movenext();
	 //                      }

	 //                      $rs_periode->movenext();
	 //                   }




  //               }
  //               /*
  //               if($is_log!='t')
  //               {
  //                   $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan
  //                                               (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id)
  //                                        VALUES (1,0,'{$new_kode_barang}', {$ppn_rj2},{$mrgn_op2}, {$mrgn_op}, {$margin_rp},".$this->S['userdata']->pid.",".$this->S['userdata']->pid.")");
  //               }
  //               */

  //           }

			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}
			//die();
			if(!$ok)
			{
				$base->db->rollBackTrans();
				echo"<script language='javascript'>window.alert('Gagal Menyimpan Data  !!!');window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."');</script>";
			}
			else
			{
			    //$base->db->rollBackTrans();
				$base->db->commitTrans();
                $_SESSION["datax"] = "";
                unset($_SESSION["datax"]);

                $_SESSION["deleted"] = "";
                unset($_SESSION["deleted"]);

                $addurl = $is_log == 't' ? '&is_log=t' : '';

                if($is_log != 't'){
                	echo"<script language='javascript'>
                        window.alert('Data Berhasil Disimpan');
                        // window.location.replace('?mod=farmasi_list_obat_barang".$addurl."&".MYSID."');
                        window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$new_kode_barang}&".MYSID."');
                     </script>";
                }
                else{
                	echo"<script language='javascript'>
                        window.alert('Data Berhasil Disimpan');
                        window.location.replace('?mod=farmasi_list_obat_barang".$addurl."&".MYSID."');
                        // window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$new_kode_barang}&".MYSID."');
                     </script>";
                }
			}
		      }
		      else
		      {
			echo"<script language='javascript'>window.alert('".$msg_alert."');
                      window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."');
                 </script>";
		      }
		}
		//--------------------end add-----------------------------------------
		//edit data
		//--------------------start edit-----------------------------------------
		if($this->get_var('main')=='t' && $this->get_var('act')=='2'){
			if ($kate_brg == "" ){
		          $msg_alert=" Kelompok Barang Tidak Boleh Kosong !!!";
		          $focus='kate_brg';
		      }
		      else If ($nm_brg == "" ){
		         $msg_alert="Nama Barang Tidak Boleh Kosong !!!";
		         $focus='nm_brg';
		      }
		      else If (trim($hrg_bli) == "" ){
		         $msg_alert="Harga Beli Tidak Boleh Kosong !!!!";
		         $focus='hrg_dsr';
		      }
		      else If ($gol == "" ){
		         $msg_alert="Golongan Barang Tidak Boleh Kosong !!!";
		         $focus='gol';
		      }
              /*
		      else If ($lokasi == "" ){
		         $msg_alert="Lokasi Barang Masih Kosong !!!";
		         $focus='lokasi';
		      }
              */
		      else If ($default == "" ){
		         $msg_alert="Satuan Barang Masih Kosong !!!";
		         $focus='sat_brg';
		      }
		      else If ($stok_min == "" ){
		         $msg_alert="Stok Minimal Tidak Boleh Kosong !!!";
		         $focus='stok_min';
		      }
		      else{
		       	 $msg_alert="";
		         $focus='';
			}

		    if($msg_alert=="" && $focus=="")
            {
		      	$base->db->beginTrans();
                $base->dbquery($this->lock_sql);
			$ok=true;
			$base->debug=true;

			//cek ke gl_transdetail where kode_brg= and kode_satuan limit 1
			//cek apakah nilai defaulnya berubah...
			$lama=$this->get_var('lama');

			//default satuan berubah ngga ...
			/*if($default_lama!=$default)
			{
				//check ke gl_transdetail kalo maka gagal. kode_brg aja
				$sql="select * from gl_transdetail where kode_brg='".$id."' limit 1";
				$rs=$base->dbQuery($sql);
				if($rs->fields['gltdid']!="") $ok=false;
			}
			if($ok){
				$lama=$this->get_var('lama');

				//check
				foreach ($lama as $k=>$v)
				{
					$myfound = false;
					foreach($satuan as $kk=>$vv)
					{
						if ($v[0] == $vv[0])
						{
							$myfound = true;
						}
						if (($v[0] == $vv[0]) && ($v[1] != $vv[1]))
						{
							//check ke gl_transdetail kalo maka gagal. kode_brg dana kode satuan
							$sql="select * from gl_transdetail where kode_brg='".$id."' and kode_satuan='".$v[0]."' limit 1";
							$rs=$base->dbQuery($sql);
							if($rs->fields['gltdid']!="") {
								$ok=false;
								break;
							}

						}
					}
					if($ok==false){
						break;
					}
					if ($myfound == false)
					{
						//check ada di gl_transdetil, kalo ada fail
						$sql="select * from gl_transdetail where kode_brg='".$id."' and kode_satuan='".$v[0]."' limit 1";
						$rs=$base->dbQuery($sql);
						if($rs->fields['gltdid']!="") {
							$ok=false;
							break;
						}
					}
				}
			}*/

            //cek satuan barang, jika satuan barang pernah dipakai di gl_trans detail
            //maka update data gagal...
            //
            //////BEGIN:CEK//////////////////
           /* $sql_cek = "SELECT DISTINCT a.kode_satuan,b.kode_brg,
			                 b.kode_satuan as default
                        FROM gl_transdetail a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                        WHERE a.kode_brg='{$id}'
                        	AND a.kode_satuan IS NOT NULL
                            AND a.kode_brg IS NOT NULL
                            AND a.kode_gk IS NOT NULL
                            AND a.vol IS NOT NULL
                        	AND a.reff_date IS NOT NULL";*/
			$sql_cek = "
						select DISTINCT * from
						(
						 	SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default
                        	FROM gl_transdetail a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}'
                        	AND a.kode_satuan IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL
							UNION ALL
							SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default
                        	FROM  spb_gudang_besar_d a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}'
							UNION ALL
							SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default
                        	FROM  spb_gudang_kecil_d a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}'

						) aa
						";
            $rs_cek = $base->dbquery($sql_cek);

            while (!$rs_cek->EOF)
            {
                $satuan_barang[] = trim($rs_cek->fields["kode_satuan"]);
                $satuan_default[] = trim($rs_cek->fields["default"]);

                $rs_cek->MoveNext();
            }

            $sql_cek2 = "SELECT * FROM barang_satuan
                         WHERE kode_brg='{$id}'";
            $rs_cek2 = $base->dbquery($sql_cek2);

            while (!$rs_cek2->EOF)
            {
                $satuan_kode[] = trim($rs_cek2->fields["kode_satuan"]);
                $satuan_isi[] = trim($rs_cek2->fields["isikecil"]);

                $rs_cek2->MoveNext();
            }

            $err_default = false;

            for ($count1=0; $count1<count($satuan_kode); $count1++)
            {
                for ($count2=0; $count2<count($satuan_barang); $count2++)
                {
                    if ($satuan_kode[$count1] == $satuan_barang[$count2])
                    {
                        for ($count3=1; $count3<=count($_SESSION["deleted"]); $count3++)
                        {
                            //echo($satuan_kode[$count1]."+".$_SESSION["deleted"][$count3]."--");

                            if ($satuan_kode[$count1] == $_SESSION["deleted"][$count3]["kode"])
                            {
                                //$_SESSION["deleted"] = "";
                                //unset($_SESSION["deleted"]);

                                /*$banyak = $_SESSION["deleted"][$count3]["count"];
                                for($jjj=$banyak; $jjj<=count($_SESSION["datax"]); $jjj++)
                                {
                                    $kkk=$jjj+1;
                                    $_SESSION["datax"][$kkk]["kode_satuan"] = $_SESSION["datax"][$jjj]["kode_satuan"];
                                    $_SESSION["datax"][$kkk]["isikecil"] = $_SESSION["datax"][$jjj]["isikecil"];
                                }

                                $_SESSION["datax"][$banyak]["kode_satuan"] = $_SESSION["deleted"][$count3]["kode"];
                                $_SESSION["datax"][$banyak]["isikecil"] = $_SESSION["deleted"][$count3]["isikecil"];
                                */

                                $ok = false;

                                $errmsg .= "Satuan ".$satuan_kode[$count1]." pada barang {$id} tidak bisa dihapus  !!!\\n";
                            }
                        }

                        foreach($satuan as $x => $sat)
                        {
                            if (trim($sat[0])==$satuan_kode[$count1])
                            {
                                if (trim($sat[1])!=$satuan_isi[$count1])
                                {
                                    $ok = false;
                                    $errmsg .= "Isi satuan ".$sat[0]." tidak bisa diganti\\n";
                                }
                            }
                        }

                        if (($default!=$satuan_default[$count2]) && !$err_default)
                        {
                            $ok=false;
                            $err_default=true;
                            $errmsg .= "Satuan default tidak bisa diganti\\n";
                        }
                    }
                }
            }

            if (!$ok)
            {
                $_SESSION["datax"] = "";
                unset($_SESSION["datax"]);

                $_SESSION["deleted"] = "";
                unset($_SESSION["deleted"]);

                $base->db->rollBackTrans();
                die("<script language='javascript'>window.alert('".$errmsg."');window.location.replace('".$_SERVER["HTTP_REFERER"]."');</script>");
            }

            /////END:CEK////////////////

			if($ok){
				$SQLdelSat="DELETE FROM barang_satuan WHERE kode_brg='".$id."'";
				$ok=$base->dbQuery($SQLdelSat);
			}

			// insert into mst_barang history
			$mbhid=$base->dbgetOne("select nextval('mst_barang_history_mbhid_seq'::regclass) as kode ");

			if ($atc_class_id == '') $atc_class_id = 'Null';

			if ($regulatory_id == '') $regulatory_id = 'Null';

			//if($ok){$ok=$base->dbQuery("INSERT INTO mst_barang_history SELECT *,'OLD',".$mbhid.",'".$_SESSION['userdata']->pid."' FROM mst_barang where kode_brg='".$id."'");}
			if($ok){
				$sqlin="
		      	 	 INSERT INTO
			      	 mst_barang_history SELECT kode_brg,kode_benbrg,kode_pabrik,kode_satuan,kode_golbrg,kel_brg,
			      	 nama_brg,harga_dasar,generik,ketbrg,thnproduksi,no_batch,harga_jual,min_stok,is_standar, is_fast,
               minfm, hna, harga_askes, harga_kesepakatan, judul, level, konversi, komposisi, harga_dasar_old,harga_jual_old,
			      	 create_id, create_time,modify_id, modify_time,
					 		 persen,persen_jaminan,persenhna,
			      	 signa,signa_tambahan,expire,peringatan,
			      	 hargaratarata,jenis_barang, kode_gk,persenip,persenop,marginop,marginip,
			      	 sellingop,sellingip,harga_beli,moving, mbid,discount,kode_supp, is_aktif,kode_lokasi, is_askes,modify_id_kodesatuan, modify_time_kodesatuan,is_logistik
			      	 , 'OLD',nextval('mst_barang_history_mbhid_seq'),".$_SESSION['userdata']->pid.",'now()', satuan_dosis, dosis, is_pembulatan, is_oot
			      	 , route, instruksi_tambahan, jenis_penjamin FROM mst_barang WHERE kode_brg='$id' ";
					 $ok=$base->dbQuery($sqlin);
			 }

			//===============================


			if($ok){
				$sql="SELECT harga_dasar,harga_jual_old FROM mst_barang WHERE kode_brg='".$id."'";
				$rs=$base->dbQuery($sql);
				$hrg_dsr_old=$rs->fields['harga_dasar'];
				$harga_jual_old=$rs->fields['harga_jual_old'];
		      	 	$sql="
		      	 	 UPDATE mst_barang set
		      	 	 kode_lokasi=".$lokasi.",
                     kode_benbrg='".$mat_group."',
                    -- moving=".$cls_type.",
		      	 	 KODE_PABRIK='".$kd_principal."',
		      	 	 KODE_SATUAN='".$default."',
		      	 	 KODE_GOLBRG='".$gol."',
		      	 	 KEL_BRG='".$kate_brg."',
			      	 NAMA_BRG='".$nm_brg."',
			      	 nama_brg_alias='".$nama_brg_alias."',
			      	 HARGA_DASAR=".$hrg_dsr.",
			      	 KETBRG='".$ket."',
			      	 min_stok='".$stok_min."',
			      	 harga_dasar_old=".$hrg_dsr_old.",
			      	 harga_jual_old=".$harga_jual_old.",
			      	 komposisi='".$komp."',
                     no_batch='".$indikasi."',
			      	 modify_id='".$_SESSION['userdata']->pid."',
			 	 	 modify_time=now(),
			      	 persenhna=".$hrg_stndr.",
			      	 hna=".$hrg_stndr2.",
			      	 signa='".$signa."',
			      	 signa_tambahan='".$signa_tamb."',
			      	 dosis=".$dosis.",
			      	 expire='".$expire."',
			      	 peringatan='".$peringatan."',
			      	 hargaratarata=".$avg_hrg.",
			      	 persenop=".$ppn_rj.",
			      	 persenip=".$ppn_ri.",
			      	 marginop=".$mrgn_op.",
			      	 marginip=".$mrgn_ip.",
			      	 sellingop= ".$mrgn_op2.",
			      	 sellingip=".$mrgn_ip2.",
			      	 is_aktif='".$aktif."',
                     is_askes='".$askes."',
                     is_oot='".$is_oot."',
			      	 harga_beli=".$hrg_bli.",
                     satuan_dosis='".$satuan_dosis."',
                     is_pembulatan='".$is_pembulatan."',
                     generik='".$paten_generik."',
                     route='$route',
                     instruksi_tambahan='$instruksi_tambahan',
                     jenis_penjamin='$jenis_penjamin',
                     lama_hari='$lama_hari',
                     keterangan_dosis='$keterangan_dosis',
                     acid=$atc_class_id,
                     reguid=$regulatory_id
			      	 where kode_brg='".$id."'";
				$ok=$base->dbQuery($sql);
			}
			if($ok){
				foreach($satuan as $x => $sat){
					if($sat[1]=="")$sat[1]=1;
                    if($sat[2]=="")$sat[2]="f";
					$sql2="INSERT INTO barang_satuan(no_item,kode_brg,kode_satuan,isikecil,is_aktif) VALUES(1,'".$id."','".$sat[0]."','".$sat[1]."','".$sat[2]."')";
					$ok=$base->dbQuery($sql2);
					if(!$ok) {
						$ok=false;
						break;
					}
				}
			}
            /*
            $margin_rp = $mrgn_op2 - $ppn_rj2;

            if($ok)
            {
                if($is_log!='t')
                {
                    $ok= $base->dbQuery("UPDATE mst_harga_perusahaan
                                         SET hna={$ppn_rj2},
                                             selling={$mrgn_op2},
                                             margin_persen={$mrgn_op},
                                             margin_rp={$margin_rp},
                                             modify_time=now(),
                                             modify_id=".$_SESSION['userdata']->pid."
                                         WHERE fgid=1 AND hcid=0 AND kode_brg='{$id}'");
                }

            }
            */

		// if(($rs_data_ori->fields['harga_beli'] != $this->get_var('hrg_bli')) OR ($rs_data_ori->fields['hna'] != $hrg_stndr2) ){
  //         //if($hrgbeli_asli != $this->get_var('hrg_bli')){
  //           if($ok)
  //           {
  //               //if($bisa_dijual=='t')
  //               {

		// 			$periode_id = $base->dbgetone("select periode_id FROM periode_tarif WHERE periode_start <= now() ORDER BY periode_start DESC LIMIT 1");
		// 			$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		// 			$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);

  //                   $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");

  //                   $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class");

  //                   while(!$rs_group->EOF)
  //                   {
  //                       if(!$ok) break;

  //                       $rs_kelas->movefirst();

  //                       while(!$rs_kelas->EOF)
  //                       {
  //                           if(!$ok) break;

  //                           $margin_jual_persen = $base->dbGetOne("SELECT margin FROM mst_margin_obat_kelas a, range_harga b WHERE a.hcid={$rs_kelas->fields['hcid']} AND a.fgid={$rs_group->fields['fgid']} AND a.rhid=b.rhid AND $hrg_stndr2 BETWEEN b.batas_bawah AND b.batas_atas");

		//                     if($margin_jual_persen=='' OR $margin_jual_persen=='0')
		//                     {
		//                         $ok = false;
		//                         $base->db->rollbackTrans();
		//                         die("<script>
		//                                 alert('Margin harga jual untuk kategori $kate_brg belum disetting. Hubungi Keuangan !');
		//                                 window.location.replace('?mod=farmasi_add_obat_barang&act=2&is_log=$is_log&id=$id&is_fa=$is_fa');
		//                             </script>");
		//                     }

		//                     $margin_rp = $hrg_stndr2 * ($margin_jual_persen) / 100;
		//                     $selling = $hrg_stndr2 * ($margin_jual_persen+100) / 100;
		//                     $selling = ($ppn_rj/100 * $selling) + $selling;

  //                           $mhpid = $base->dbgetOne("SELECT mhpid FROM mst_harga_perusahaan
  //                           WHERE fgid=".$rs_group->fields['fgid']." AND hcid=".$rs_kelas->fields['hcid']." AND kode_brg='".$id."'");

  //                           if($mhpid=='')
  //                           {
  //                               $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan
  //                                               (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id,
  //                       periode_id, periode_start, is_active)
  //                                        VALUES (".$rs_group->fields['fgid'].",".$rs_kelas->fields['hcid'].",'{$id}', {$hrg_stndr2},{$selling}, {$margin_jual_persen}, {$margin_rp},".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",
  //                       ".$periode_id.", '".$periode_start."', '".$is_active."')");
  //                           }
  //                           else
  //                           {
		// 		                $margin_persen = $margin_jual_persen;

		// 		                $margin_rpp = $hrg_stndr2 * ($margin_persen)/100;
		// 		                $selling_new =  $hrg_stndr2 * ($margin_persen+100) / 100;
		// 		                $selling_new = ($ppn_rj/100 * $selling_new) + $selling_new;

  //               				$ok = $base->dbQuery("UPDATE mst_harga_perusahaan
		// 				                            SET hna=$hrg_stndr2,
		// 				                              selling=$selling_new,
		// 				                              margin_persen=$margin_persen,
		// 				                              margin_rp=$margin_rpp,
		// 				                              modify_id=".$this->S['userdata']->pid.",
		// 				                              modify_time='now()'
		// 				                            WHERE kode_brg='".$id."' AND
		// 				                                fgid=".$rs_group->fields['fgid']." AND
		// 				                                hcid=".$rs_kelas->fields['hcid']." AND
		// 				                                periode_id >= ".$periode_id." ");
  //                           }

  //                           $rs_kelas->movenext();
  //                       }

  //                       $rs_group->movenext();
  //                   }

  //               }

  //               //begin update hna yang fabrikasi
  //               //check dia sudah ikut anggota fabrikasi mana saja
  //               /*
  //               if($ok){
  //                   $sql_fab = "SELECT b.fid,b.kode_brg,c.harga_dasar,c.harga_jual_old,c.persenhna,a.jumlah FROM fabrikasi_d a,fabrikasi b,mst_barang c WHERE  a.fid=b.fid AND b.kode_brg=c.kode_brg AND a.kode_brg = '".$id."' ";
  //                   $rs_fab = $base->dbquery($sql_fab);

  //                   while(!$rs_fab->EOF){

  //                     if(!$ok) break;


  //                     //check detail nya selain id detail masternya
  //                     $sql_fab_d = "SELECT b.harga_dasar,b.kode_brg,a.jumlah FROM fabrikasi_d a,mst_barang b WHERE a.kode_brg=b.kode_brg AND a.fid = ".$rs_fab->fields['fid']." AND a.kode_brg<>'".$id."' ";
  //                     $rs_fab_d = $base->dbquery($sql_fab_d);


  //                     $rs_fab_d->movefirst();

  //                       $harga_dasar_d = 0;
  //                       while(!$rs_fab_d->EOF){

  //                           $harga_dasar_d += round($rs_fab_d->fields['harga_dasar']);

  //                         $rs_fab_d->movenext();
  //                       }

  //                   $hrg_dsr_old=$rs_fab->fields['harga_dasar'];
  //                   $harga_jual_old=$rs_fab->fields['harga_jual_old'];

  //                   $harga_id = $hrg_dsr;
  //                   $harga_dasar = $harga_id+$harga_dasar_d;
  //                   $hna_fab = round($harga_dasar + ($harga_dasar*$rs_fab->fields['persenhna']/100));


  //                   $ok = $base->dbquery("UPDATE mst_barang SET
  //                                             harga_dasar_old=".$hrg_dsr_old.",
  //                                             harga_jual_old=".$harga_jual_old.",
  //                                             harga_dasar = ".$harga_dasar.",
  //                                             harga_beli = ".$harga_dasar.",
  //                                             hna = ".$hna_fab."
  //                                         WHERE kode_brg = '".$rs_fab->fields['kode_brg']."'
  //                                       ");

  //                   $rs_fab->moveNext();
  //                  }
  //               }
  //               */
  //               //end update hna yg dari fabrikasi
  //               /*
  //               if($is_log!='t')
  //               {
  //                   $ok= $base->dbQuery("UPDATE mst_harga_perusahaan
  //                                        SET hna={$ppn_rj2},
  //                                            selling={$mrgn_op2},
  //                                            margin_persen={$mrgn_op},
  //                                            margin_rp={$margin_rp},
  //                                            modify_time=now(),
  //                                            modify_id=".$this->S['userdata']->pid."
  //                                        WHERE fgid=1 AND hcid=0 AND kode_brg='{$id}'");
  //               }
  //               */

  //           }
  //         }

			if(!$ok)
			{
				$base->db->rollBackTrans();
				echo"<script language='javascript'>window.alert('Gagal Menyimpan Data  !!!');window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."');</script>";
			}
			else
			{
			    //$base->db->rollBackTrans();
				$base->db->commitTrans();
                $_SESSION["datax"] = "";
                unset($_SESSION["datax"]);

                $_SESSION["deleted"] = "";
                unset($_SESSION["deleted"]);

                $addurl = $is_log == 't' ? '&is_log=t' : '';

                if($is_log != 't'){
                	echo "<script language='javascript'>
                        window.alert('Data Berhasil Disimpan');
                        // window.location.replace('?mod=farmasi_list_obat_barang".$addurl."&".MYSID."');
                        window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$id}&".MYSID."');
                     </script>";
                }
                else{
                	echo "<script language='javascript'>
                        window.alert('Data Berhasil Disimpan');
                        window.location.replace('?mod=farmasi_list_obat_barang".$addurl."&".MYSID."');
                        // window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$id}&".MYSID."');
                     </script>";
                }

                // echo"<script language='javascript'>window.alert('Data Berhasil Disimpan');
                          // window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."&".MYSID."');
                     // </script>";
			}
		      }
		      else
		      {
			echo"<script language='javascript'>window.alert('".$msg_alert."');window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."'); </script>";
		      }
		}
		//--------------------end edit-----------------------------------------

		//pemberian nilai default untuk rawat jalan dan rawat inap...........
		if($mrgn_ip=='') $mrgn_ip=$base->dbGetOne("select data from configs_rs where confname='margin_ip'");
		if($mrgn_op=='') $mrgn_op=$base->dbGetOne("select data from configs_rs where confname='margin_op'");
		if($ppn_rj=='') $ppn_rj=$base->dbGetOne("select data from configs_rs where confname='ppn_op'");
		if($ppn_ri=='') $ppn_ri=$base->dbGetOne("select data from configs_rs where confname='ppn_ip'");
		//.................................................................

		//-------------start set Combobox------------------------------
		//--0.golongan
		//$this->myPrint_r($is_log);
		if($is_log=='t'){
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log='t'
            ORDER BY golongan";
			$dt_jg =$base->getLang('Data Logistik');
		}else{
			$sql_gol_obat = "select distinct (kode_golongan || ' | ' || golongan) as name,kode_golongan as id,is_log from mst_golongan where is_log is Null or is_log='f'
            ORDER BY kode_golongan";
			$dt_jg =$base->getLang('Data Obat dan Barang');
		}
		$rs_gol_obat=$base->dbQuery($sql_gol_obat);
    		$comb_gol=$rs_gol_obat->getMenu2('gol',$gol,true,0,true,'class="textbox" id="gol"');
		//--1.kategori barang
		if($id!="")
		{
			$cek = $base->dbgetone("select count(gltdid) from gl_transdetail where kode_brg = '".$id."'");
			if($cek > 0)
				$kate_readonly =  'onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;"';
			else
				$kate_readonly = '';
		}
		else $kate_readonly = '';

		if ($is_log=='t'){$sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg where is_log='t'
        ORDER BY kel_brg";}
		else {
		  $sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg where is_log is not true ORDER BY kel_brg";
          //$sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";
        }

		$rs_kate_brg=$base->dbQuery($sql_kate_brg);

    	$comb_kate_brg=$rs_kate_brg->getMenu2('kate_brg',$kate_brg,true,0,true,'class="textbox" id="kate_brg" '.$kate_readonly);

        /* Komen cx : Ini bukan master, tergantung transaksi(pasien)
        	//--2.Dosis
		$sql_dosis = "select sdesc,scode from signa where type='0' ORDER BY sdesc";
		$rs_dosis=$base->dbQuery($sql_dosis);
    		$comb_dosis=$rs_dosis->getMenu2('dosis',$dosis,true,0,true,'class="textbox" id="dosis"');
    		//--2.Signa
		$sql_signa = "select sdesc,scode from signa where type=1 ORDER BY sdesc";
		$rs_signa=$base->dbQuery($sql_signa);
    		$comb_signa=$rs_signa->getMenu2('signa',$signa,true,0,true,'class="textbox" id="signa"');
    		//--3.Signa tambahan
		$sql_signa_tamb = "select sdesc,scode from signa where type=2 ORDER BY sdesc";
		$rs_signa_tamb=$base->dbQuery($sql_signa_tamb);
    		$comb_signa_tamb=$rs_signa_tamb->getMenu2('signa_tamb',$signa_tamb,true,0,true,'class="textbox" id="signa_tamb"');
    		//--5.Peringatan
		$sql_pering = "select sdesc,scode from signa where type='4' ORDER BY sdesc";
		$rs_pering=$base->dbQuery($sql_pering);
    		$comb_pering=$rs_pering->getMenu2('peringatan',$peringatan,true,0,true,'class="textbox" id="peringatan"');
        */
		/* B : Cek apakah item sudah dibuatkan resep : kondisi untuk satuan dosis */
		$ItemsUsed = $base->dbGetOne("SELECT SUM(x.kode_brg) AS itemUsed FROM
		(
			SELECT count(b.kode_brg) AS kode_brg FROM transaksi_puyer_d b
			WHERE b.kode_brg ='{$kd_brg}' AND b.kode_satuan ='{$satuan_dosis}'
			UNION ALL
			SELECT count(d.kode_brg) AS kode_brg FROM transaksi_daily_puyer_d d
			WHERE d.kode_brg ='{$kd_brg}' AND d.kode_satuan ='{$satuan_dosis}'
		) x");
		/* E : Cek apakah item sudah dibuatkan resep : kondisi untuk satuan dosis */

        //--4.Expire
		$sql_expire = "select sdesc,scode from signa where type=3 ORDER BY sdesc";
		$rs_expire=$base->dbQuery($sql_expire);
		$comb_expire=$rs_expire->getMenu2('expire',$expire,true,0,true,'class="textbox" id="expire"');

        //Combo satuan dosis (untuk racikan)
		$readSatuanDosis = ($ItemsUsed > 0 ) ? 'pointer-events:none' : '';
        $rs_satuan_dosis = $base->dbQuery("SELECT satuan, kode_satuan FROM mst_satuan ORDER BY satuan");
        $comb_satuan_dosis = $rs_satuan_dosis->getMenu2('satuan_dosis',$satuan_dosis,true,false,1,'id="satuan_dosis" style="'.$readSatuanDosis.'"');

    		//--6.Table Lokasi Barang di RS kedoya diisi dengan Commodity
		$sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan";
		$rs_lokasi=$base->dbQuery($sql_lokasi);
    		$comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');
        //7.Table Bentuk barang di RS kedoya diisi dengan Material Group
        $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material);
    		$comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
		//--8.Zat Aktif
		$sql_zataktif = "select sdesc,scode from signa where type='5' ORDER BY sdesc";
		$rs_zataktif=$base->dbQuery($sql_zataktif);
    		$comb_zataktif=$rs_zataktif->getMenu2('komp',$komp,true,0,true,'class="textbox" id="komp"');
    		//---------end set combobox------------------------------------------------

    		//set radio button
    		//----start--------------------

		$aktif_f=$aktif_t=$type_a=$type_b=$type_c='';
		if($aktif=='f') $aktif_f='checked="checked"';
		else $aktif_t='checked="checked"';

        //Moving type diganti dengan field etiket, karena field moving type nilainya dinamis ga bisa dimasterin om
        if($cls_type=='2') $type_b='checked="checked"';
    		else if($cls_type=='3') $type_c='checked="checked"';
    		else $type_a='checked="checked"';
    		//-----end---------------------

		if ($is_log == 't')
		{
			$btn_simpan = '<input class="btn btn-primary" type="submit" name="submit" value="Simpan"/>';
		}
		else
		{
			if($act == 2)
			{
				$btn_simpan = '<input class="btn btn-primary" type="button" name="simpan" value="Simpan" onclick="otorisasi(\''.$_SESSION['userdata']->pid.'_'.$_SESSION['userdata']->pid.'\');"/> ';
			}
			else
			{
				$btn_simpan = '<input class="btn btn-primary" type="submit" name="submit" value="Simpan"/>';
			}
		}

		$tpl->assign(array(
			'CHKGENERIK1'	=> $paten_generik == '1' ? 'selected' : '',
			'CHKGENERIK2'	=> $paten_generik == '2' ? 'selected' : '',
			'CHKGENERIK3'	=> $paten_generik == '3' ? 'selected' : '',
			'CHKGENERIK4'   => $paten_generik == '4' ? 'selected' : '',		
		));

		$tpl->assign(array(

			'vroute' => $route,
			'vinstruksi_tambahan' => $instruksi_tambahan,
			'vlama_hari' => $lama_hari,
			'vketerangan_dosis' => $keterangan_dosis,

			'vatc_class' => $atc_class ? $atc_class : ($atc_class_id ? $base->dbGetOne("SELECT nama FROM atc_class WHERE acid = $atc_class_id") : ''),
			'vatc_class_id' => $atc_class_id,
			'vregulatory' => $regulatory ? $regulatory : ($regulatory_id ? $base->dbGetOne("SELECT nama FROM regulatory WHERE reguid = $regulatory_id") : ''),
			'vregulatory_id' => $regulatory_id,

			'c_umum' => $jenis_penjamin == 'umum' ? 'checked' : '',
			'c_bpjs' => $jenis_penjamin == 'bpjs' ? 'checked' : '',
			'c_inhealth' => $jenis_penjamin == 'inhealth' ? 'checked' : '',

            'DISP_LOG'              => ($is_log=='t')?'style="display:none"':'',//RIOOO
			'Data Obat/Alkes'		=> $dt_jg,
			'COMBO_STATUS'			=> $combo_status,
			'COMB_GOL_BRG'  	    => $comb_gol,
			'COMB_KEL_BRG'  	    => $comb_kate_brg,
            'VDOSIS'                => $dosis,
			'COMB_SIGNA'  	        => $comb_signa,
			'COMB_SIGNA_ADD'  	    => $comb_signa_tamb,
			'COMB_EXPIRE'  	        => $comb_expire,
			'COMB_Peringatan'  	    => $comb_pering,
			'COMB_Zataktif'  	    => $comb_zataktif,
            'COMB_SATUAN_DOSIS'     => $comb_satuan_dosis,
            'VSATUAN_DOSIS_TXT'     => '',
			'LOG'  	                => $is_log,
			'READDOSIS'             => ($ItemsUsed > 0 ) ? 'readonly' : '',
			'COMB_LOKASI_BRG'  	    => $comb_lokasi, //di RS kedoya field ini diisi dengan Commodity
			'COMB_MATERIAL_GROUP'   => $comb_material_group,
            'ACT'  	                => $act,
			'TAMBAH SATUAN'		    => $base->getLang('Tambah Satuan'),
			'Commodity'		        => $base->getLang('Commodity'),
            'Material Group'        => $base->getLang('Material Group'),
			'kode barang'		    => $base->getLang('Kode Barang'),
			'nama barang'		    => $base->getLang('Nama Barang'),
			'golongan barang'		=> $base->getLang('Golongan Barang'),
			'Input Satuan Barang Dari Yang Terkecil'		=> $base->getLang('Input Satuan Barang Dari Yang Terkecil'),
			'Satuan Besar'		    => $base->getLang('Satuan Besar'),
			'Satuan Kecil'		    => $base->getLang('Satuan Kecil'),
			'Isi'		            => $base->getLang('Isi'),
			'ID_BRG'		        => $id,
			'kecil'		            => $base->getLang('kecil'),
			'Simpan'		        => $base->getLang('Simpan'),
			'Batal'		            => $base->getLang('Batal'),
			'Satuan Default Barang'	=> $base->getLang('Satuan Default Barang'),
			'Harga Beli'		    => $base->getLang('HNA'),
			'Harga Dasar'		    => $base->getLang('Harga Dasar'),
			'Harga Standar'		    => $base->getLang('HNA+PPN'),
			'Margin RJ'		        => $base->getLang('Margin RJ'),
			'Margin RI'		        => $base->getLang('Margin RI'),
			'PPN RJ'		        => $base->getLang('PPN RJ'),
			'PPN RI'		        => $base->getLang('PPN RI'),
			'Harga Rata-Rata'		=> $base->getLang('Harga Rata-Rata'),
			'Dosis'		            => $base->getLang('Dosis'),
			'Signa'		            => $base->getLang('Signa'),
			'Default'		        => $base->getLang('Default'),
			'Signa Tambahan'		=> $base->getLang('Signa Tambahan'),
			'Expire'		        => $base->getLang('Expire'),
			'Peringatan'		    => $base->getLang('Peringatan'),
            'Indikasi'              => $base->getLang('Indikasi'),
			'Aktif'		            => $base->getLang('Aktif'),
			'Ya'		            => $base->getLang('Ya'),
			'Tidak'		            => $base->getLang('Tidak'),
			'kategori barang'		=> $base->getLang('Kategori Barang'),
			'Stok Minimal'		    => $base->getLang('Stok Minimal'),
			'Reorder Level'		    => $base->getLang('Reorder Level'),
			'Keterangan'		    => $base->getLang('Zat Aktif Tambahan'),
			'Komposisi'		        => $base->getLang('Komposisi'),
            'Zat Aktif'             => $base->getLang('Zat Aktif'),
			'Class Type'		    => $base->getLang('Moving Type'),
			'Kode Principal'		=> $base->getLang('Kode Principal'),
			'Nama Principal'		=> $base->getLang('Nama Principal'),
			'LAst User Update'		=> $base->getLang('Last User Update'),
			'Tanggal dan Jam'		=> $base->getLang('Tanggal dan Jam'),
            'Jenis'                 => $base->getLang('Jenis'),
			'VHRG_DSR2'		        => '0',//$hrg_bli? ((100*($hrg_dsr2-$hrg_bli))/$hrg_bli) : "0",
			'VKD_BRG'		        => $kd_brg,
			'VNM_BRG'		        => $nm_brg,
			'VNM_BRG_ALIAS'		    => $nama_brg_alias,
			'VSAT_BRG'		        => $sat_brg,
			'VHRG_DSR'		        => $hrg_dsr2,
			'VHRG_STNDR'		    => ($is_log=='t') ? 0 : $hrg_stndr,
			'VHRG_STNDR2'		    => $hrg_stndr2,
			'VHRG_BLI'		        => $hrg_bli,
			'VSELL_OP2'		        => $sell_op,
			'VSELL_IP2'		        => $sell_ip,
			'VMRGN_OP'		        => ($mrgn_op=='')?0:$mrgn_op,
			'VMRGN_OP2'		        => $mrgn_op2,
			'VMRGN_IP'		        => ($mrgn_ip=='')?0:$mrgn_ip,
			'VMRGN_IP2'		        => $mrgn_ip2,
			'VPPN_RI'		        => ($ppn_ri=='')?0:$ppn_ri,
			'VPPN_RI2'		        => $ppn_ri2,
			'VPPN_RJ'		        => ($ppn_rj=='')?0:$ppn_rj,
			'VPPN_RJ2'		        => $ppn_rj2,
			'VAVG_HRG'		        => $avg_hrg,
			'VSTOK_MIN'		        => $stok_min,
			'VREORDER_LEVEL'		=> $reorder_level,
			'VKET'		            => $ket,
			'VKOMP'		            => $komp,
            'VINDIKASI'             => $indikasi,
			'TYPE_A'		        => $type_a,
			'TYPE_B'		        => $type_b,
			'TYPE_C'		        => $type_c,
			'AKTIF_F'		        => $aktif_f,
			'AKTIF_T'		        => $aktif_t,
			'VKD_PRINCIPAL'		    => $kd_principal,
			'VNM_PRINCIPAL'		    => $nm_principal,
			'VUSER'		            => $user,
			'VDATENTIME'		    => $datentime,
            'CENTANG'               => $centang,
            'CHKOOT'                => $centang_oot,
			'BTN_SIMPAN'            => $btn_simpan,
            'IS_CHECKED'            => ($is_pembulatan=='t')?'checked="checked"':'',
            'regulatory_id'		=> $regulatory_id,
		));

		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_farmasi_add_obat_barang($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true; 

		$id=$this->get_var('id');
		$is_log=$this->get_var('is_log','f');

		if($id !=''){
			$disp_kode = 'none';
			$read_kode = 'readonly="readonly"';
		}
		else{
			$disp_kode = '';
			$read_kode = 'readonly="readonly"';
		}

		// B: FORM KODE KFA
		$form_kfa = $this->get_var('form_kfa', '', 'txt');
		$rs_code_form_kfa  = $base->dbQuery("SELECT display_form,code_form || ':' || display_form AS form_kfa FROM mst_form_kode_kfa ORDER BY code_form");
		$cb_code_form_kfa =  $rs_code_form_kfa->getMenu2('kfa_form_code',$form_kfa,false,false,0, 'class="textbox" style="width: 95%;"');

		$parts = $this->get_var('kfa_form_code','','txt');
		$arr_code_form_kfa = explode(':', $parts);
		// E: FORM KODE KFA

		// B: ROUTE KFA
		$route_kfa = $this->get_var('route_kfa', '', 'txt');
		$rs_route_kfa  = $base->dbQuery("SELECT display_route,code_route FROM mst_route_kfa ORDER BY display_route");
		$cb_route_kfa =  $rs_route_kfa->getMenu2('route_kfa',$route_kfa,false,false,0, 'class="textbox" style="width: 95%;"');
		// E: ROUTE KFA

		// B: DETAIL ZAT AKTIF -> TO ARRAY
		$arr_detail_zat_aktif = explode('|', $this->get_var('komposisi_d', '', 'txt'));
		$arr_komposisi_d = [];

		foreach ($arr_detail_zat_aktif as $value) {
			$temp = explode(';', $value);
			$temp_arr = array(
				'kode_bza' => $temp[0],
				'nama' => $temp[1],
				'value' => $temp[2],
				'kode' => $temp[3]
			);
			array_push($arr_komposisi_d, $temp_arr);
		}
		// E: DETAIL ZAT AKTIF -> TO ARRAY

		//delete data
		//--------------------------------start delete------------------------------------
		
		if(($this->get_var('main')=='t') && ($this->get_var('act')=='3')){
               // if($_SESSION['userdata']->pid==1){ var_dump($id); $base->db->debug = true;}	      
			$base->db->beginTrans();
            # $base->dbquery($this->lock_sql);
	      	$ok=false;
                
			$rs=$base->dbGetOne("SELECT kode_brg FROM gl_transdetail WHERE kode_brg='".$id."'");
            
			if($rs=='') 
                $ok=true;

	
			if($ok){
				$ok=$base->dbQuery("DELETE FROM barang_satuan WHERE TRIM(kode_brg)=TRIM('$id')");
			}
            if($ok)
                $ok=$base->dbQuery("DELETE FROM mst_harga_perusahaan WHERE TRIM(kode_brg)=TRIM('{$id}')");



			if($ok) 
				$ok=$base->dbQuery("DELETE FROM mst_barang WHERE TRIM(kode_brg)=TRIM('$id')");
			if(!$ok)
			{
				$base->db->rollBackTrans();
				die('gagal');
				/*echo"<script language='javascript'>window.alert('Gagal Menghapus Data  !!!');window.location.replace('?mod=farmasi_list_obat_barang&is_log=".$is_log."');</script>";*/
			}
			else
			{
				$base->db->commitTrans();
				die('sukses');
				/*echo"<script language='javascript'>window.alert('Data Berhasil Dihapus');window.location.replace('?mod=farmasi_list_obat_barang&is_log=".$is_log."'); </script>";*/
			}
			exit;
		}
		//--------------------------------end delete------------------------------------
		
		$tpl = $base->_get_tpl('farmasi_add_obat_barang.html');
		$tpl->defineDynamicBlock('row');

		// di hide aja walaupun admin
		// if($_SESSION['userdata']->pid == 1) {
		// 	$tpl->assign('DISP_ADMIN','display: unset;');
		// } else {
		$tpl->assign('DISP_ADMIN','display: none;');
		// }

		if($this->get_var('act') == 1 && $this->get_var('is_log') == 't') {
			$tpl->assign('ADD_LOGISTIK', '1');
		}

		$tpl->assign('ONLY_ADD', ($this->get_var('act') == 1 ? '' : 'hidden'));

		$default_ppn = $this->get_ppn_beli($base);
		
		$kate_brg     = $this->get_var('kate_brg');
		$dosis        = $this->get_var('dosis',0);
		$signa        = $this->get_var('signa');
		$signa_tamb   = $this->get_var('signa_tamb');
		$expire       = $this->get_var('expire');
		$peringatan   = $this->get_var('peringatan');
		$kd_brg       = trim($this->get_var('kd_brg'));
		$default_lama = $this->get_var('default_lama');
		$nm_brg       = $this->get_var('nm_brg');
		$nama_brg_alias       = $this->get_var('nm_brg_alias');
		$hrg_dsr      = $this->get_var('hrg_dsr2',0);
        $hrg_dsr2     = $this->get_var('hrg_dsr',0);
		$hrg_bli      = $this->get_var('hrg_bli',0);
		$hrg_stndr    = $this->get_var('hrg_stndr',$default_ppn);
		$hrg_stndr2   = $this->get_var('hrg_stndr2',0);
		$ppn_ri       = $this->get_var('ppn_ri',0); 
		$ppn_ri2      = $this->get_var('ppn_ri2',0); 
		$ppn_rj       = $this->get_var('ppn_rj',0); 
		$ppn_rj2      = $this->get_var('ppn_rj2',0); 
		$mrgn_op      = $this->get_var('mrgn_op',0);
		$mrgn_op2     = $this->get_var('mrgn_op2',0);
		$mrgn_ip      = $this->get_var('mrgn_ip',0);
		$mrgn_ip2     = $this->get_var('mrgn_ip2',0);
		$avg_hrg      = $this->get_var('avg_hrg',0);
		$stok_min     = $this->get_var('stok_min',0);
		
		$reorder_level= $this->get_var('reorder_level',0);
		$ket          = $this->get_var('ket');
		$komp         = $this->get_var('komp');
		$cls_type     = $this->get_var('cls_type');
		$aktif        = $this->get_var('aktif');
		$indikasi     = $this->get_var('indikasi');
        $kd_principal = $this->get_var('kd_principal');
		$nm_principal = $this->get_var('nm_principal');
		$lokasi       = $this->get_var('lokasi',0);
        $mat_group    = $this->get_var('mat_group');
		$gol          = $this->get_var('gol');
		$act          = $this->get_var('act');
		$satuan       = $this->get_var('satuan');
		$default      = $this->get_var('default');  
        $askes        = ($this->get_var('askes')!='t')?"f":$this->get_var('askes');
        $satuan_dosis = $this->get_var('satuan_dosis');
        $is_pembulatan = $this->get_var('is_pembulatan','f');
        $is_obat_luar = $this->get_var('is_obat_luar','f');
				$is_depleting_stok = $this->get_var('is_depleting_stok','f');
        $paten_generik = $this->get_var('paten_generik') ;
        $is_oot        = $this->get_var('is_oot', 'f');
        $skid = $this->get_var('skid') ;
        $kode_brg_lama = $this->get_var('kode_brg_lama');
        $id_konsol = $this->get_var('id_konsol');
		// B: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
        $kode_bza        = $this->get_var('kode_bza', '', 'txt');
        $kode_pov        = $this->get_var('kode_pov', '', 'txt');
        $kode_poa        = $this->get_var('kode_poa', '', 'txt');
        $kode_poak       = $this->get_var('kode_poak', '', 'txt');
		$is_reuse		 = $this->get_var('is_reuse', 'f', 'txt');
	$is_rutin = $this->get_var('is_rutin', 'f', 'txt');
		$special_reuse		 = $this->get_var('special_reuse', 'f', 'txt');
		$limit_reuse     = $this->get_var('limit_reuse', 0, 'int');
		// E: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT

        $tipe_obat     = $this->get_var('tipe_obat') != '' ? $this->get_var('tipe_obat') : ($this->get_var('tipe_obat2') == '' ? '0' : $this->get_var('tipe_obat2')); # dyn_grouping


    $route = $this->get_var('route', '');
    $instruksi_tambahan = $this->get_var('instruksi_tambahan', '');
    $jenis_penjamin = $this->get_var('jenis_penjamin', 'umum');
    $lama_hari = $this->get_var('lama_hari', 0);
    $keterangan_dosis = $this->get_var('keterangan_dosis', '');

		$jenis_penjamin_umum = $this->get_var('jenis_penjamin_umum', 'f');
    $jenis_penjamin_bpjs = $this->get_var('jenis_penjamin_bpjs','f');

    $atc_class = $this->get_var('atc_class', '');
    $atc_class_id = $this->get_var('atc_class_id', '');
    $regulatory = $this->get_var('regulatory', '');
    $regulatory_id = $this->get_var('regulatory_id', '');
    $ijin_edar = $this->get_var('ijin_edar', '');
    $is_high_alert = $this->get_var('is_high_alert', 'f');
    $kode_produk = $this->get_var('kode_produk');
    $kategori_iso = $this->get_var('kategori_iso', '', 'txt');
    $subkategori_iso = $this->get_var('subkategori_iso', '', 'txt');
    $indikasi_iso = $this->get_var('indikasi_iso', '', 'txt');
    $kontraindikasi = $this->get_var('kontraindikasi', '', 'txt');
    $interaksi_obat = $this->get_var('interaksi_obat', '', 'txt');
    $komposisi_d = $this->get_var('komposisi_d', '', 'txt');
	$kfa_form_code = $this->get_var('kfa_form_code', '', 'txt');
	$kfa_form_display = $this->get_var('kfa_form_display', '', 'txt');
        
		//pengecekan nilai jika eksekusi unutk edit data
		//-----------------------start---------------------
			if($this->get_var('main')!='t'  && $id!="")
			{ 
				$tpl->assign(array(
					'KODE' => '',
					'LASTCODE' => '',
				));
				//[TID: 55521] JAPAR: UNTUK BLOCK PERUBAHAN SATUAN TERKECIL JIKA ADA STOK ATAU TRANSAKSI
				$search_stock_q = $base->dbQuery("SELECT kode_brg FROM gl_transdetail aa WHERE aa.kode_brg = '{$id}'");
				if($search_stock_q->EOF) {
					$tpl->assign('BLOCK_EDIT_SATUAN_TERKECIL', '0');
				} else {
					$tpl->assign('BLOCK_EDIT_SATUAN_TERKECIL', '1');
				}

				//[TID: 57140] Cek Dulu Jumlah Stok
				$sisa_stok_all = $base->dbQuery("
					SELECT round( SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil::NUMERIC) END),4) AS volume_sisa
                FROM 
				    gl_transdetail aa
					INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                WHERE 
                     TRIM(aa.kode_brg)=TRIM('{$id}') AND date(aa.trans_date) <= date('".date('d-m-Y')."') 
					AND date(aa.trans_date) <= date('".date('d-m-Y')."')
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
		GROUP BY aa.coaid, aa.kode_brg
		");
				$tpl->assign('STOCK_LEFT', number_format((float)$sisa_stok_all->fields['volume_sisa'], 2, '.', ''));
				
				$sqlEdit="SELECT a.*,rtrim(a.kode_satuan) as kode_satuan, b.margin_persen 
	       				FROM mst_barang a
                          LEFT JOIN mst_harga_perusahaan b ON(a.kode_brg=b.kode_brg AND b.fgid=1 AND b.hcid=0)
                          WHERE a.kode_brg='".$id."'";
				# $this->myprint_r($sqlEdit);
                $data_barang   = $base->dbQuery($sqlEdit);
				$hrg_bli       = $data_barang->fields['harga_beli'];
				$lokasi        = $data_barang->fields['kode_lokasi'];
                $mat_group     = $data_barang->fields['kode_benbrg'];
				$kd_principal  = $data_barang->fields['kode_pabrik'];
				$default       = $data_barang->fields['kode_satuan'];
				$gol           = $data_barang->fields['kode_golbrg'];
				$kate_brg      = $data_barang->fields['kel_brg'];
				$nm_brg        = $data_barang->fields['nama_brg'];
				$hrg_dsr       = $data_barang->fields['harga_dasar_old'];
                $hrg_dsr2      = $data_barang->fields['harga_dasar'];
				$ket           = $data_barang->fields['ketbrg'];
				$stok_min      = $data_barang->fields['min_stok'];
				$komp          = $data_barang->fields['komposisi'];
                $indikasi      = $data_barang->fields['no_batch'];
				$kd_brg        = $data_barang->fields['kode_brg'];
				$reorder_level = $data_barang->fields['level'];
				$hrg_stndr     = $data_barang->fields['persenhna'];
				$signa         = $data_barang->fields['signa'];
				$signa_tamb    = $data_barang->fields['signa_tambahan'];
				$dosis         = $data_barang->fields['dosis'];
				$expire        = $data_barang->fields['expire'];
				$peringatan    = $data_barang->fields['peringatan'];
				$ppn_rj        = $data_barang->fields['persenop']; 
				$ppn_ri        = $data_barang->fields['persenip']; 
				$mrgn_op       = $data_barang->fields['margin_persen']; //diambil dari mst_harga_perusahaan
				$mrgn_ip       = $data_barang->fields['marginip'];
				$mrgn_op2      = $data_barang->fields['sellingop'];
				$mrgn_ip2      = $data_barang->fields['sellingip']; 
				$aktif         = $data_barang->fields['is_aktif'];
                $centang       = ($data_barang->fields['is_askes']=='t')?"checked='checked'":""; 
                $askes         = ($data_barang->fields['is_askes']!='t')?"f":$data_barang->fields['is_askes']; 
				$cls_type      = $data_barang->fields['moving'];
				$avg_hrg       = $data_barang->fields['hargaratarata'];
				$nm_principal  = $base->dbGetOne("SELECT nama_pabrik FROM mst_pabrik where kode_pabrik='".$kd_principal."'");//mencari nama pabrik
                $is_pembulatan = $data_barang->fields['is_pembulatan'];
                $is_obat_luar  = $data_barang->fields['is_obat_luar'];
				$is_depleting_stok  = ($data_barang->fields['is_depleting_stok']) ? $data_barang->fields['is_depleting_stok'] : 'f';
                $paten_generik = $data_barang->fields['generik'];
                $skid 		   = $data_barang->fields['skid'];
				// B: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
                $kfa_bza = $data_barang->fields['kfa_bza'];
                $kfa_pov = $data_barang->fields['kfa_pov'];
                $kfa_poa = $data_barang->fields['kfa_poa'];
                $kfa_poak = $data_barang->fields['kfa_poak'];
				// E: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
				$kfa_form_code = $data_barang->fields['kfa_form_code'];
				$kfa_form_display = $data_barang->fields['kfa_form_display'];

	 			$tpl->assign(array(
					'CHKGENERIK1'   => $paten_generik == '1' ? 'selected' : '',
					'CHKGENERIK2'   => $paten_generik == '2' ? 'selected' : '',
					'CHKGENERIK3'   => $paten_generik == '3' ? 'selected' : '',
					'CHKGENERIK4'   => $paten_generik == '4' ? 'selected' : '',
					'CHKTIPETARIF1'   => $skid == '1' ? 'selected' : '',
					'CHKTIPETARIF2'   => $skid == '2' ? 'selected' : '',
					'CHKTIPETARIF3'   => $skid == '3' ? 'selected' : '',
					'CHKTIPETARIF4'   => $skid == '4' ? 'selected' : '',
					'CHKTIPETARIF5'   => $skid == '5' ? 'selected' : '',
					'CHKTIPETARIF6'   => $skid == '6' ? 'selected' : '',
                ));

			
				$hrg_stndr2    = $data_barang->fields['hrg_stndr2'];
				$ppn_ri2       = $data_barang->fields['ppn_ri2']; 
				$ppn_rj2       = $data_barang->fields['ppn_rj2']; 
				$satuan        = $data_barang->fields['satuan'];
                $satuan_dosis  = $data_barang->fields['satuan_dosis'];

                $centang_oot   = $data_barang->fields['is_oot'] == 't' ? "checked='checked'" : ""; 
                $is_oot        = $data_barang->fields['is_oot'] == 't' ? $data_barang->fields['is_oot'] : 'f';

                $tipe_obat 	= $data_barang->fields['tipe_obat']; # dyn_grouping
                $chk_kemo 	= $tipe_obat == '1' ? "checked='checked'" : ""; # dyn_grouping
                $chk_kronis = $tipe_obat == '2' ? "checked='checked'" : ""; # dyn_grouping

				$route = $data_barang->fields['route'];
				$instruksi_tambahan = $data_barang->fields['instruksi_tambahan'];
				$jenis_penjamin = $data_barang->fields['jenis_penjamin'];
				$lama_hari = $data_barang->fields['lama_hari'];
				$keterangan_dosis = $data_barang->fields['keterangan_dosis'];
				$nama_brg_alias        = $data_barang->fields['nama_brg_alias'];

				$jenis_penjamin_umum = $data_barang->fields['p_umum'];
        		$jenis_penjamin_bpjs = $data_barang->fields['p_bpjs'];

				$atc_class_id = $data_barang->fields['acid'];
				$regulatory_id = $data_barang->fields['reguid'];

				$ijin_edar = $data_barang->fields['ijin_edar'];
				$is_high_alert = ($data_barang->fields['is_high_alert']) ? $data_barang->fields['is_high_alert'] : 'f';
				$kode_produk = $data_barang->fields['kode_produk'];

				$is_reuse = $data_barang->fields['is_reuse'];
				$is_rutin = $data_barang->fields['is_rutin'];
				$special_reuse = $data_barang->fields['special_reuse'];
				$limit_reuse = $data_barang->fields['limit_reuse'];

			// B: DECODE DETAIL ZAT AKTIF -> TO ARRAY
			$arr = json_decode($komposisi_d, true);
			$arr_komposisi_d_decode = '';
			foreach ($arr as $item) {
				$arr_komposisi_d_decode .= $item['kode_bza'] .';'. $item['nama'] .';'. $item['value'] .';'. $item['kode'].'|';
			}
			$arr_komposisi_d_decode = rtrim($arr_komposisi_d_decode, '|'); //DELETE LAST CHARACTER '|'
			// E: DECODE DETAIL ZAT AKTIF -> TO ARRAY

                $sqlsat="SELECT rtrim(kode_satuan) AS kode_satuan,isikecil, is_aktif FROM barang_satuan WHERE kode_brg='".$id."' ORDER BY bsid";
				$sat=$base->dbQuery($sqlsat);
				$i=0;
                if(!$_SESSION["datax"])
                {
                    $_SESSION["deleted"] = ""; 
                    unset($_SESSION["deleted"]);
                    
    				while(!$sat->EOF){
    					$i++;    					                        
                        
                        $_SESSION["datax"][$i]["kode_satuan"] = $sat->fields['kode_satuan'];
                        $_SESSION["datax"][$i]["isikecil"] = $sat->fields['isikecil'];
                        $_SESSION["datax"][$i]["is_aktif"] = $sat->fields['is_aktif'];
    					
                        $satuan[$i][0] = $_SESSION["datax"][$i]["kode_satuan"];
    					$satuan[$i][1] = $_SESSION["datax"][$i]["isikecil"];
                        $satuan[$i][2] = $_SESSION["datax"][$i]["is_aktif"];
                        
                        //echo $_SESSION["datax"][$i]["kode_satuan"];
                        
                        $sat->movenext();
    				}                    
                }
                else
                {
                    for($j=1; $j<=count($_SESSION["datax"]); $j++)
                    {
                        $i++;
                        //echo $_SESSION["datax"][$j]['kode_satuan'];
                        
    					//$satuan[$i][0]=$v['kode_satuan'];
    					//$satuan[$i][1]=$v['isikecil'];
                        
                        $satuan[$j][0]=$_SESSION["datax"][$j]['kode_satuan'];
    					$satuan[$j][1]=$_SESSION["datax"][$j]['isikecil'];
                        $satuan[$j][2]=$_SESSION["datax"][$j]['is_aktif'];
                    }
                } 
				$g=0;
                //echo count($_SESSION["datax"]);
                $xx=0;
				foreach($_SESSION["datax"] as $x => $st){ 
				    $xx++;    
					if($st['kode_satuan']==$data_barang->fields['kode_satuan']){
						$def='t';
					}
					else $def='f';
					$tpl->assignDynamic('row',array(
						'NAME' =>$data_barang->fields['kode_satuan'],
						'KODE' => $st['kode_satuan'],
						'KECIL' => $st['isikecil'],
						'DEFAULT' => $def,
                        'IS_AKTIF' => $st['is_aktif'],
						'NO' => $g,
						));
					$tpl->parseConcatDynamic('row');
					$g++;
				}
			}
			else{
			
				// 20100805 joko: nambahin kode terakhir , khusus obat, jadi enak kalo nambahin master data baru
				//if($is_log == 't')
				//{
					$tpl->assign(array(
						'KODE' => '',
						'LASTCODE' => '',
					));
				/*}
				else
				{
					$tpl->assign(array(
						'KODE' => $base->getLang('Kode Terakhir'),
						'LASTCODE' => $base->dbgetone("SELECT max(a.kode_brg) 
													   FROM mst_barang a, mst_golongan b
													   WHERE a.kode_brg <> 'OBT00000' AND a.kode_golbrg = b.kode_golongan AND b.is_log = 'f'"),
					));
				}*/
				
				$tpl->assign('row','');
			}
		//-----------------------end---------------------

		// $conf_relocate_after_safe=$base->dbGetOne("select data from configs_rs where confname='relocate_after_save_mst_barang'");

		if($this->get_var('act')=='1'){
			$conf_relocate_after_safe=$base->dbGetOne("select data from configs_rs where confname='relocate_after_save_mst_barang'");
			// $conf_relocate_after_safe = 2;
		} else if ($this->get_var('act') == '2') {
			if ($this->get_var('is_edit_hna') == 't') {
				$conf_relocate_after_safe=$base->dbGetOne("select data from configs_rs where confname='relocate_after_edit_hna_mst_brg'");
			} else {
				$conf_relocate_after_safe=$base->dbGetOne("select data from configs_rs where confname='relocate_after_edit_mst_brg'");
			}
		}

		if($conf_relocate_after_safe==1) {
			$url_relocate = "?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&is_log=".$is_log."&kode_obat=".$kd_brg;
		} elseif($conf_relocate_after_safe==2) {
			if($this->get_var('act')=='1'){
				$url_relocate = "?mod=farmasi_list_obat_barang&is_log=".$is_log;
			} else {
				// $url_relocate = "?mod=tarif_perusahaan&cmd=list_margin_jual";
				$periode_id = $base->dbGetOne("select periode_id FROM periode_tarif WHERE periode_start <= now() AND is_active IS TRUE ORDER BY periode_start DESC LIMIT 1");
				$url_relocate = "?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&periode_id=$periode_id&fgid=1&hcid=-1&key=$kd_brg";
			}
		} else {
			$url_relocate = "?mod=farmasi_list_obat_barang&is_log=".$is_log;
		}
		
		// add
		//--------------------start add-----------------------------------------
		if($this->get_var('main')=='t'  && $this->get_var('act')=='1'){
		     if ($kate_brg == "" ){
		          $msg_alert=" Kelompok Barang Tidak Boleh Kosong !!!";
		          $focus='kate_brg';
		      }
		      else If ($nm_brg == "" ){
		         $msg_alert="Nama Barang Tidak Boleh Kosong !!!";
		         $focus='nm_brg';
		      }
		      else If (trim($hrg_bli) == "" ){
		         $msg_alert="Harga Beli Tidak Boleh Kosong !!!";
		         $focus='hrg_dsr';
		      }
		      else If ($gol == "" ){
		         $msg_alert="Golongan Barang Tidak Boleh Kosong !!!";
		         $focus='gol';
		      }
              /*
		      else If ($lokasi == "" ){
		         $msg_alert="Lokasi Barang Masih Kosong !!!";
		         $focus='lokasi';
		      }
              */
		      else If ($default == "" ){
		         $msg_alert="Satuan Barang Masih Kosong !!!";
		         $focus='sat_brg';
		      }
		      else If ($stok_min == "" ){
		         $msg_alert="Stok Minimal Tidak Boleh Kosong !!!";
		         $focus='stok_min';
		      }
		      else{
		       	 $msg_alert="";
		         $focus='';
			}
		      
			// print_r($this->P);
			 // Cem Kasteb rarang
				//B: is_bayangan
			  // $kodebrglama=$base->dbGetone("select kode_brg from mst_barang where kode_brg='{$kd_brg}'");
			  $kodebrglama=$base->dbGetone("SELECT kode_brg FROM mst_barang WHERE kode_brg = '{$kd_brg}'");
				if ($this->get_var('is_bayangan') != 't') {
			  	$cek_di_pr_bayangan = $base->dbGetOne("SELECT kode_brg FROM spb_gudang_kecil_d WHERE kode_brg = '{$kd_brg}'");
					if (!empty($cek_di_pr_bayangan)) $kodebrglama = $cek_di_pr_bayangan." [PR Bayangan]";
				}
				//E: is_bayangan
			  if ($kodebrglama!='')
			  {
				 	$_SESSION["datax"] = ""; 
	                unset($_SESSION["datax"]);
			  		die("<script language='javascript'>window.alert('Kode Barang : ".$kodebrglama." Sudah ada  !!!');window.location.replace('?act=1&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."');</script>");
			  }
			  
		      if($msg_alert=="" && $focus==""){
		      	$base->db->beginTrans();
				$ok=true;
				//--- tara ini dirubah algi setekah barangnya yang baru
	      	 	/*$new_kode_barang=$base->dbGetOne("select max(kode_brg) from mst_barang where kode_brg not like 'OBT%' and kode_brg not like 'AKS%'
and kode_brg not like 'FA%' and kode_brg not like 'BRG%'")*1+1;
				
				if($new_kode_barang < 10) $new_kode_barang = "0000000" . $new_kode_barang;
				elseif($new_kode_barang < 100) $new_kode_barang =  "000000" . $new_kode_barang;
				elseif($new_kode_barang < 1000) $new_kode_barang = "00000" . $new_kode_barang;
				elseif($new_kode_barang < 10000) $new_kode_barang = "0000" . $new_kode_barang;
				elseif($new_kode_barang < 100000) $new_kode_barang = "000" . $new_kode_barang;
				elseif($new_kode_barang < 1000000) $new_kode_barang = "00" . $new_kode_barang;
				elseif($new_kode_barang < 10000000) $new_kode_barang = "0" . $new_kode_barang;
				else $new_kode_barang = $new_kode_barang;*/
    			$new_kode_barang=$kd_brg;
    			/*
                $valueadd="";
    			$fieldadd="";
		      	 if($is_log=='t')  {
		      	 	$fieldadd=',is_logistik';
		      	 	$valueadd=",'t'";
		      	}
                */

		      	if($regulatory_id=='')
		      	{
		      		$regulatory_id = 'Null';
		      	}

		      	if($atc_class_id=='')
		      	{
		      		$atc_class_id = 'Null';
		      	}

			$targetDirectory = "photo_logistik/"; // Direktori tempat menyimpan file yang diunggah
    			// Loop melalui semua file yang diunggah
			    $totalFiles = count($_FILES['file_upload']['name']);
			        $targetFile = $targetDirectory . basename($new_kode_barang); // Path lengkap file yang akan disimpan
		
			        // Pindahkan file yang diunggah ke direktori tujuan
			        if (move_uploaded_file($_FILES["file_upload"]["tmp_name"], $targetFile)) {
			            // File berhasil diunggah, lakukan tindakan tambahan jika diperlukan
			        } else {
				            echo "Terjadi kesalahan saat mengunggah file.";
			        }

							if($is_log == 't'){
                $mat_group = '';
              }

		      	# dyn_grouping : tambah field tipe_obat saat insert
		      	 $sql="
		      	 	 INSERT INTO 
			      	 mst_barang(kode_brg,kode_benbrg,kode_lokasi,kode_pabrik,kode_satuan,kode_golbrg,kel_brg,
			      	 nama_brg,harga_dasar,ketbrg,harga_jual,min_stok,harga_askes,harga_dasar_old,harga_jual_old,
			      	 komposisi,no_batch, create_id,modify_id,
					 persen,persen_jaminan,persenhna,hna,
			      	 signa,signa_tambahan,dosis,expire,peringatan,
			      	 hargaratarata,persenop,persenip,marginop,marginip,
			      	 sellingop,sellingip,minfm,discount,is_aktif,is_askes,harga_beli,is_logistik, satuan_dosis, is_pembulatan, generik, is_oot
			      	 , route, instruksi_tambahan, jenis_penjamin, lama_hari,nama_brg_alias,keterangan_dosis,acid,reguid,tipe_obat,is_obat_luar,is_depleting_stok
			      	 , ijin_edar, is_high_alert,kode_produk,skid,p_umum, p_bpjs
               , kode_brg_lama, id_konsol,indikasi,kontradiksi,interaksi_obat,kode_subkategori_iso,komposisi_d,kfa_form_code, kfa_form_display, is_reuse, limit_reuse, special_reuse, is_rutin) 
			      	 VALUES 
			      	 ('".$new_kode_barang."','".$mat_group."','".$lokasi."','".$kd_principal."','".$default."','".$gol."','".$kate_brg."',
			      	 '".$nm_brg."',".$hrg_dsr.",'".$ket."',0,'".$stok_min."',0,".$hrg_dsr.",0,
			      	 '".$komp."','".$indikasi."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."',
			      	  0,0,".$hrg_stndr.",".$hrg_stndr2.",
			      	 '".$signa."','".$signa_tamb."',".$dosis.",'".$expire."','".$peringatan."',
			      	 0,".$ppn_rj.",".$ppn_ri.",".$mrgn_op.",".$mrgn_ip.",
			      	 ".$mrgn_op2.",".$mrgn_ip2.",0,0,'".$aktif."','".$askes."',".$hrg_bli.",'".$is_log."','".$satuan_dosis."','".$is_pembulatan."', '".$paten_generik."', '".$is_oot."' 
			      	 ,'$route_kfa', '$instruksi_tambahan', '$jenis_penjamin', '$lama_hari', '".$nama_brg_alias."','".$keterangan_dosis."',".$atc_class_id.",".$regulatory_id.",".$tipe_obat.",'".$is_obat_luar."','".$is_depleting_stok."', '".$ijin_edar."', '".$is_high_alert."', '".$kode_produk."',".$skid." , '".$jenis_penjamin_umum."' , '".$jenis_penjamin_bpjs."'
               , '".$kode_brg_lama."', '".$id_konsol."','".$kategori_iso."','".$kontraindikasi."','".$interaksi_obat."','".$subkategori_iso."','".json_encode($arr_komposisi_d)."','".$arr_code_form_kfa[0]."','".$arr_code_form_kfa[1]."', '".$is_reuse."', '".$limit_reuse."', '".$special_reuse."', '".$is_rutin."')";
				$ok=$base->dbQuery($sql);
				//print_r($ok);
				//die();
				
			if($ok)
				{
					$i=1;
					foreach($satuan as $x => $sat)
					{
						if($sat[1]=="")$sat[1]=1;
                        if($sat[2]=="")$sat[2]="f";
						$sql2="insert into barang_satuan(no_item,kode_brg,kode_satuan,isikecil, is_aktif) values(".$i++.",'".$new_kode_barang."','".$sat[0]."','".$sat[1]."','".$sat[2]."')";
						//echo($sql2."<br>");
						$ok=$base->dbQuery($sql2);
						if(!$ok) 
						{
							$ok=false;
							break; 
						}
					}
				}
			/*else
			{
				die('Salah Mang');}*/

            $margin_rp = $mrgn_op2 - $ppn_rj2;
            /*
            if($ok)
            {
                if($is_log!='t')
                {
                    $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan 
                                                (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id)
                                         VALUES (1,0,'{$new_kode_barang}', {$ppn_rj2},{$mrgn_op2}, {$mrgn_op}, {$margin_rp},".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")");    
                }
                
            }
            */

            if($ok)
	    {
				if($is_log!='t')
                {
	               //if($bisa_dijual=='t') // di comment, ini hanya ada di kedoya
                	// harga otomatis berubah jika confignya margin jual
                	if($conf_relocate_after_safe==2)
	                {         
	                  
	                    $rs_periode = $base->dbQuery("SELECT * FROM periode_tarif WHERE is_active IS TRUE");   
	                    $rs_group = $base->dbQuery("SELECT fgid,fgname FROM firm_group");
	                    $rs_kelas = $base->dbQuery("SELECT hcid, class_name FROM hotel_class");
	                   
	                    while(!$rs_periode->EOF)
	                    {
	                        if(!$ok) break;           
	                        $rs_group->movefirst();
	               
	                        while(!$rs_group->EOF)
	                        {
	                            if(!$ok) break;	                
	                            $rs_kelas->movefirst();
	                        
	                            while(!$rs_kelas->EOF)
	                            {
	                              if(!$ok) break;

	                              $margin_jual_persen = $base->dbGetone("SELECT COALESCE(margin,0) FROM mst_margin_obat_kelas a, range_harga b WHERE a.hcid = {$rs_kelas->fields['hcid']} AND a.fgid={$rs_group->fields['fgid']} AND a.rhid=b.rhid AND a.skid = $skid AND a.periode_id = {$rs_periode->fields['periode_id']} AND $hrg_stndr2 BETWEEN b.batas_bawah AND b.batas_atas");

	                             	$margin_rp = $hrg_stndr2 * ($margin_jual_persen) / 100;
				                    $selling = $hrg_stndr2 * ($margin_jual_persen+100) / 100;
														$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
                            if($cek_ppn_op == 't'){
                              $selling = ($ppn_rj/100 * $selling) + $selling;
                            }
														if($margin_jual_persen == '') $margin_jual_persen=0; 
				                    if(($margin_jual_persen=='' OR $margin_jual_persen=='0') AND $rs_group->fields['fgid'] != 2 AND $rs_kelas->fields['hcid'] != 20 )
				                    {
//														echo $rs_group->fields['fgid'] ;
															  $tipe_tarifnya = $base->dbGetOne("SELECT skname FROM sub_kategori WHERE skid = ".$skid);

				                        $ok = false;
				                        $base->db->rollbackTrans();
	//															die("Margin harga jual untuk kelas {$rs_kelas->fields['class_name']} dan group tarif {$rs_group->fields['fgname']} dan tipe tarif {$tipe_tarifnya} belum disetting. Hubungi Keuangan !");
				                        die("<script>
				                                alert('Margin harga jual untuk kelas {$rs_kelas->fields['class_name']} dan group tarif {$rs_group->fields['fgname']} dan tipe tarif {$tipe_tarifnya} belum disetting. Hubungi Keuangan !');
				                                window.location.replace('?mod=farmasi_add_obat_barang&act=1&is_log=$is_log&is_fa=$is_fa&is_edit_hna=".$this->get_var('is_edit_hna')."');
				                            </script>");
				                    }
	                            
	                              $mhpid = $base->dbgetOne("SELECT mhpid 
	                                                        FROM mst_harga_perusahaan 
	                                                        WHERE fgid=".$rs_group->fields['fgid']." AND 
	                                                              hcid=".$rs_kelas->fields['hcid']." AND 
	                                                              kode_brg='".$new_kode_barang."' AND
	                                                              periode_id=".$rs_periode->fields['periode_id']);
	                            
	                              if($mhpid=='')
	                              {
	                                $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan 
	                                                (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id,
	                                                periode_id, periode_start, is_active)
	                                         VALUES (".$rs_group->fields['fgid'].",".$rs_kelas->fields['hcid'].",'{$new_kode_barang}', {$hrg_stndr2},{$selling}, 
	                                                {$margin_jual_persen}, {$margin_rp},".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",
	                                          ".$rs_periode->fields['periode_id'].", '".$rs_periode->fields['periode_start']."', '".$rs_periode->fields['is_active']."')");
	                              }
	                              else
	                              {
	                                $ok = $base->dbQuery("UPDATE mst_harga_perusahaan 
	                                                     SET hna=$hrg_stndr2, 
	                                                         selling=$selling, 
	                                                         margin_persen=$margin_jual_persen, 
	                                                         margin_rp=$margin_rp, 
	                                                         modify_id=".$this->S['userdata']->pid.", 
	                                                         modify_time='now()' 
	                                                    WHERE mhpid=".$mhpid);
	                              }
	                              
	                              $rs_kelas->movenext();
	                          }
	                        
	                          $rs_group->movenext();
	                      }
	           
	                      $rs_periode->movenext();
	                   }



					}
                }
                /*
                if($is_log!='t')
                {
                    $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan 
                                                (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id)
                                         VALUES (1,0,'{$new_kode_barang}', {$ppn_rj2},{$mrgn_op2}, {$mrgn_op}, {$margin_rp},".$this->S['userdata']->pid.",".$this->S['userdata']->pid.")");    
                }
                */
                
            }
            
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}
			if(!$ok)
			{
				$base->db->rollBackTrans();
				echo"<script language='javascript'>window.alert('Gagal Menyimpan Data  !!!');window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."');</script>";
			}
			else
			{
			    //$base->db->rollBackTrans();
				$base->db->commitTrans();
                $_SESSION["datax"] = ""; 
                unset($_SESSION["datax"]);
                
                $_SESSION["deleted"] = ""; 
                unset($_SESSION["deleted"]);

                $addurl = $is_log == 't' ? '&is_log=t' : '';
                
                echo"<script language='javascript'>
                        window.alert('Data Berhasil Disimpan');
                       // window.location.replace('?mod=farmasi_list_obat_barang".$addurl."&".MYSID."');
                     // window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&is_log=".$is_log."&kode_obat={$new_kode_barang}&".MYSID."');
                        window.location.replace('".$url_relocate."&".MYSID."');
                     </script>";
			}
		      }
		      else
		      {
			echo"<script language='javascript'>window.alert('".$msg_alert."');
                      window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."'); 
                 </script>";
		      }
		}
		//--------------------end add-----------------------------------------
		//edit data
		//--------------------start edit-----------------------------------------
		if($this->get_var('main', '', 'txt')=='t' && $this->get_var('act', '', 'txt')=='2'){
			// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			if ($kate_brg == "" ){
		          $msg_alert=" Kelompok Barang Tidak Boleh Kosong !!!";
		          $focus='kate_brg';
		      }
		      else If ($nm_brg == "" ){
		         $msg_alert="Nama Barang Tidak Boleh Kosong !!!";
		         $focus='nm_brg';
		      }
		      else If (trim($hrg_bli) == "" ){
		         $msg_alert="Harga Beli Tidak Boleh Kosong !!!!";
		         $focus='hrg_dsr';
		      }
		      else If ($gol == "" ){
		         $msg_alert="Golongan Barang Tidak Boleh Kosong !!!";
		         $focus='gol';
		      }
              /*
		      else If ($lokasi == "" ){
		         $msg_alert="Lokasi Barang Masih Kosong !!!";
		         $focus='lokasi';
		      }
              */
		      else If ($default == "" ){
		         $msg_alert="Satuan Barang Masih Kosong !!!";
		         $focus='sat_brg';
		      }
		      else If ($stok_min == "" ){
		         $msg_alert="Stok Minimal Tidak Boleh Kosong !!!";
		         $focus='stok_min';
		      }
		      else{
		       	 $msg_alert="";
		         $focus='';
			}

			if($aktif=='f')
			{
				$cek_stok = $base->dbGetOne("select get_item_qty_new('".$id."',1,'".$default."','".date('d-m-Y')."',true);");

				if($cek_stok > 0)
				{
					$msg_alert="Stok barang masih ada ".$cek_stok." Non Aktif barang ditolak!";
		      $focus='is_active';
				}
			}

			if($aktif=='f')
			{
					$cek_stok = $base->dbGetOne("select get_item_qty_new('".$id."',1,'".$default."','".date('d-m-Y')."',true);");

					if($cek_stok > 0)
					{
						$msg_alert="Proses di Tolak masih terdapat nilai persediaan stok silhkan lakukan adjustment 0 untuk menonaktifkan !";
			      $focus='is_active';
					}

					$cek_so = $base->dbQuery("SELECT kode_gk FROM stock_take WHERE is_freeze='t'");

					while (!$cek_so->EOF) 
					{
							$cek_item = $base->dbGetOne("select kode_brg from gl_transdetail where kode_brg='".$id."' and kode_satuan notnull and reff_date notnull and kode_gk=".$cek_so->fields['kode_gk']." LIMIT 1");

							if($cek_item !='')
							{
								$msg_alert="Proses di tolak Sedang dilakukan Stok Opname di sistem !";
					      $focus='is_active';
					      break;
							}

							$cek_so->movenext();
					}
			}

		  if($msg_alert=="" && $focus=="")
      {
		    $base->db->beginTrans();
                # $base->dbquery($this->lock_sql);
			$ok=true;
			$base->debug=true;
			
			//cek ke gl_transdetail where kode_brg= and kode_satuan limit 1
			//cek apakah nilai defaulnya berubah...
			$lama=$this->get_var('lama');
			
			//default satuan berubah ngga ...
			/*if($default_lama!=$default)
			{
				//check ke gl_transdetail kalo maka gagal. kode_brg aja
				$sql="select * from gl_transdetail where kode_brg='".$id."' limit 1";
				$rs=$base->dbQuery($sql);
				if($rs->fields['gltdid']!="") $ok=false;
			}
			if($ok){			
				$lama=$this->get_var('lama');
			
				//check			
				foreach ($lama as $k=>$v)
				{ 
					$myfound = false;
					foreach($satuan as $kk=>$vv)
					{
						if ($v[0] == $vv[0])
						{
							$myfound = true;
						}
						if (($v[0] == $vv[0]) && ($v[1] != $vv[1]))
						{
							//check ke gl_transdetail kalo maka gagal. kode_brg dana kode satuan
							$sql="select * from gl_transdetail where kode_brg='".$id."' and kode_satuan='".$v[0]."' limit 1";
							$rs=$base->dbQuery($sql);
							if($rs->fields['gltdid']!="") {
								$ok=false;
								break;
							}
							
						}					
					}
					if($ok==false){
						break;
					}
					if ($myfound == false)
					{
						//check ada di gl_transdetil, kalo ada fail
						$sql="select * from gl_transdetail where kode_brg='".$id."' and kode_satuan='".$v[0]."' limit 1";
						$rs=$base->dbQuery($sql);
						if($rs->fields['gltdid']!="") {
							$ok=false;
							break;
						}
					}
				}
			}*/
            
            //cek satuan barang, jika satuan barang pernah dipakai di gl_trans detail
            //maka update data gagal...
            //
            //////BEGIN:CEK//////////////////
           /* $sql_cek = "SELECT DISTINCT a.kode_satuan,b.kode_brg,
			                 b.kode_satuan as default 
                        FROM gl_transdetail a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg)  
                        WHERE a.kode_brg='{$id}' 
                        	AND a.kode_satuan IS NOT NULL 
                            AND a.kode_brg IS NOT NULL 
                            AND a.kode_gk IS NOT NULL 
                            AND a.vol IS NOT NULL 
                        	AND a.reff_date IS NOT NULL";*/
			$sql_cek = "
						select DISTINCT * from
						( 
						 	SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default 
                        	FROM gl_transdetail a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}' 
                        	AND a.kode_satuan IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL 
							UNION ALL
							SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default 
                        	FROM  spb_gudang_besar_d a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}' 
							UNION ALL
							SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default 
                        	FROM  spb_gudang_kecil_d a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}' 
							
						) aa
						";
            $rs_cek = $base->dbquery($sql_cek);            
            
            while (!$rs_cek->EOF)
            {
                $satuan_barang[] = trim($rs_cek->fields["kode_satuan"]);
                $satuan_default[] = trim($rs_cek->fields["default"]);

                $rs_cek->MoveNext();
            }
            
            $sql_cek2 = "SELECT * FROM barang_satuan
                         WHERE kode_brg='{$id}'";
            $rs_cek2 = $base->dbquery($sql_cek2);   
            
            while (!$rs_cek2->EOF)
            {  
                $satuan_kode[] = trim($rs_cek2->fields["kode_satuan"]);
                $satuan_isi[] = trim($rs_cek2->fields["isikecil"]); 
                
                $rs_cek2->MoveNext();
            }
            
            $err_default = false;
            
            for ($count1=0; $count1<count($satuan_kode); $count1++)
            {
                for ($count2=0; $count2<count($satuan_barang); $count2++)
                {
                    if ($satuan_kode[$count1] == $satuan_barang[$count2])
                    {
                        for ($count3=1; $count3<=count($_SESSION["deleted"]); $count3++)
                        {
                            //echo($satuan_kode[$count1]."+".$_SESSION["deleted"][$count3]."--");
                            
                            if ($satuan_kode[$count1] == $_SESSION["deleted"][$count3]["kode"])
                            {
                                //$_SESSION["deleted"] = ""; 
                                //unset($_SESSION["deleted"]);
                                
                                /*$banyak = $_SESSION["deleted"][$count3]["count"];
                                for($jjj=$banyak; $jjj<=count($_SESSION["datax"]); $jjj++)
                                {
                                    $kkk=$jjj+1;
                                    $_SESSION["datax"][$kkk]["kode_satuan"] = $_SESSION["datax"][$jjj]["kode_satuan"];
                                    $_SESSION["datax"][$kkk]["isikecil"] = $_SESSION["datax"][$jjj]["isikecil"];
                                }
                                
                                $_SESSION["datax"][$banyak]["kode_satuan"] = $_SESSION["deleted"][$count3]["kode"];
                                $_SESSION["datax"][$banyak]["isikecil"] = $_SESSION["deleted"][$count3]["isikecil"];
                                */                                                                
                                                                
                                $ok = false;     
                                
                                $errmsg .= "Satuan ".$satuan_kode[$count1]." pada barang {$id} tidak bisa dihapus  !!!\\n";                            				                
                            }
                        }
                        
                        foreach($satuan as $x => $sat)
                        {
                            if (trim($sat[0])==$satuan_kode[$count1])
                            {
                                if (trim($sat[1])!=$satuan_isi[$count1])
                                {
                                    $ok = false; 
                                    $errmsg .= "Isi satuan ".$sat[0]." tidak bisa diganti\\n";
                                }
                            }
                        }
                        
                        if (($default!=$satuan_default[$count2]) && !$err_default)
                        {
                            $ok=false;
                            $err_default=true;
                            $errmsg .= "Satuan default tidak bisa diganti\\n";
                        }
                    }
                }
            }
            
            if (!$ok)
            {
                $_SESSION["datax"] = ""; 
                unset($_SESSION["datax"]);
                
                $_SESSION["deleted"] = ""; 
                unset($_SESSION["deleted"]);
                
                $base->db->rollBackTrans();
                die("<script language='javascript'>window.alert('".$errmsg."');window.location.replace('".$_SERVER["HTTP_REFERER"]."');</script>");                
            }
            
            /////END:CEK////////////////
            
			if($ok){
				$SQLdelSat="DELETE FROM barang_satuan WHERE kode_brg='".$id."'";
				$ok=$base->dbQuery($SQLdelSat);
			}
			
			// insert into mst_barang history
			$mbhid=$base->dbgetOne("select nextval('mst_barang_history_mbhid_seq'::regclass) as kode ");

			if ($atc_class_id == '') $atc_class_id = 'Null';

			if ($regulatory_id == '') $regulatory_id = 'Null';

			//if($ok){$ok=$base->dbQuery("INSERT INTO mst_barang_history SELECT *,'OLD',".$mbhid.",'".$_SESSION['userdata']->pid."' FROM mst_barang where kode_brg='".$id."'");}	
			if($ok){ 
				$sqlin="
		      	 	 INSERT INTO 
			      	 mst_barang_history SELECT kode_brg,kode_benbrg,kode_pabrik,kode_satuan,kode_golbrg,kel_brg,
			      	 nama_brg,harga_dasar,generik,ketbrg,thnproduksi,no_batch,harga_jual,min_stok,is_standar, is_fast, 
               minfm, hna, harga_askes, harga_kesepakatan, judul, level, konversi, komposisi, harga_dasar_old,harga_jual_old,
			      	 create_id, create_time,modify_id, modify_time,
					 		 persen,persen_jaminan,persenhna,
			      	 signa,signa_tambahan,expire,peringatan,
			      	 hargaratarata,jenis_barang, kode_gk,persenip,persenop,marginop,marginip,
			      	 sellingop,sellingip,harga_beli,moving, mbid,discount,kode_supp, is_aktif,kode_lokasi, is_askes,modify_id_kodesatuan, modify_time_kodesatuan,is_logistik
			      	 , 'OLD',nextval('mst_barang_history_mbhid_seq'),".$_SESSION['userdata']->pid.",'now()', satuan_dosis, dosis, is_pembulatan, is_oot
			      	 , route, instruksi_tambahan, jenis_penjamin,is_obat_luar, ijin_edar, is_high_alert, kode_produk,skid, p_umum, p_bpjs, is_depleting_stok, id_konsol, kode_brg_lama FROM mst_barang WHERE kode_brg='$id'";
					 $ok=$base->dbQuery($sqlin);
			 }
			
			//===============================
			$targetDirectory = "photo_logistik/"; // Direktori tempat menyimpan file yang diunggah
    			// Loop melalui semua file yang diunggah
			    $totalFiles = count($_FILES['file_upload']['name']);
			        $targetFile = $targetDirectory . basename($id); // Path lengkap file yang akan disimpan
		
			        // Pindahkan file yang diunggah ke direktori tujuan
			        if (move_uploaded_file($_FILES["file_upload"]["tmp_name"], $targetFile)) {
			            // File berhasil diunggah, lakukan tindakan tambahan jika diperlukan
			        } else {
				            echo "Terjadi kesalahan saat mengunggah file.";
			        }
			
			
			if($ok){
				$sql="SELECT harga_dasar,harga_jual_old FROM mst_barang WHERE kode_brg='".$id."'";
				$rs=$base->dbQuery($sql);
				$hrg_dsr_old=$rs->fields['harga_dasar'];
				$harga_jual_old=$rs->fields['harga_jual_old'];

				# start update harga ke master obat supplier - isal (22 januari 2021)
				$sql = "UPDATE obatsupplier SET harga=".$hrg_dsr." WHERE kode_brg='".$id."'";
				$ok  = $base->dbQuery($sql);
				# end update harga ke master obat supplier - isal (22 januari 2021)

					# dyn_grouping : tambah field tipe_obat, jangan lupa koma sebelumnya
		      	 	$sql="
		      	 	 UPDATE mst_barang set 
		      	 	 kode_lokasi=".$lokasi.",
                     kode_benbrg='".$mat_group."',
                    -- moving=".$cls_type.",
		      	 	 KODE_PABRIK='".$kd_principal."',
		      	 	 KODE_SATUAN='".$default."',
		      	 	 KODE_GOLBRG='".$gol."',
		      	 	 KEL_BRG='".$kate_brg."',
			      	 NAMA_BRG='".$nm_brg."',
			      	 nama_brg_alias='".$nama_brg_alias."',
			      	 HARGA_DASAR=".$hrg_dsr.",
			      	 KETBRG='".$ket."',
			      	 min_stok='".$stok_min."',
			      	 harga_dasar_old=".$hrg_dsr_old.",
			      	 harga_jual_old=".$harga_jual_old.",
			      	 komposisi='".$komp."',
                     no_batch='".$indikasi."',
			      	 modify_id='".$_SESSION['userdata']->pid."',
			 	 	 modify_time=now(),
			      	 persenhna=".$hrg_stndr.",
			      	 hna=".$hrg_stndr2.",
			      	 signa='".$signa."',
			      	 signa_tambahan='".$signa_tamb."',
			      	 dosis=".$dosis.",
			      	 expire='".$expire."',
			      	 peringatan='".$peringatan."',
			      	 hargaratarata=".$avg_hrg.",
			      	 persenop=".$ppn_rj.",
			      	 persenip=".$ppn_ri.",
			      	 marginop=".$mrgn_op.",
			      	 marginip=".$mrgn_ip.",
			      	 sellingop= ".$mrgn_op2.",
			      	 sellingip=".$mrgn_ip2.",
			      	 is_aktif='".$aktif."',
                     is_askes='".$askes."',
                     is_oot='".$is_oot."',
			      	 harga_beli=".$hrg_bli.",
                     satuan_dosis='".$satuan_dosis."',
                     is_pembulatan='".$is_pembulatan."',
                     generik='".$paten_generik."',
					 route='$route_kfa', -- route='$route',
                     instruksi_tambahan='$instruksi_tambahan',
                     jenis_penjamin='$jenis_penjamin',
                     lama_hari='$lama_hari',
                     keterangan_dosis='$keterangan_dosis',
                     acid=$atc_class_id,
                     reguid=$regulatory_id,
                     tipe_obat=$tipe_obat,
                     is_obat_luar='".$is_obat_luar."',
										 is_depleting_stok='".$is_depleting_stok."',
                     ijin_edar='".$ijin_edar."',
                     is_high_alert='".$is_high_alert."',
                     kode_produk='".$kode_produk."',
                     skid=".$skid.",
										p_umum='".$jenis_penjamin_umum."',
                     p_bpjs='".$jenis_penjamin_bpjs."',
                     kode_brg_lama = '".$kode_brg_lama."',
                     id_konsol = '".$id_konsol."',
                     indikasi='".$indikasi_iso."',
                     kontradiksi='".$kontraindikasi."',
                     interaksi_obat='".$interaksi_obat."',
                     kode_subkategori_iso='".$subkategori_iso."',
                     komposisi_d='".json_encode($arr_komposisi_d)."',
					 kfa_form_code='".$arr_code_form_kfa[0]."',
					 kfa_form_display='".$arr_code_form_kfa[1]."',
					 -- B: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
					 kfa_bza='".$kode_bza."',
					 kfa_pov='".$kode_pov."',
					 kfa_poa='".$kode_poa."',
					 kfa_poak='".$kode_poak."',
					 is_reuse='".$is_reuse."',
					 limit_reuse='".$limit_reuse."',
					 special_reuse='".$special_reuse."',
					 -- E: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
					 is_rutin='".$is_rutin."'
			      	 where kode_brg='".$id."'";
				$ok=$base->dbQuery($sql);

				// BG-231255-TC95656-template_resep_dokter[AI] START
				// sync nama barang yang sudah tersimpan (denormalized) di template resep dokter
				if($ok){
					$this->sync_nama_barang_template_resep($base, $id, $nm_brg);
				}
				// BG-231255-TC95656-template_resep_dokter[AI] END

				// B: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
				$prev_kfa_bza = $_POST['previous_kfa_bza'];
				$prev_kfa_pov = $_POST['previous_kfa_pov'];
				$prev_kfa_poa = $_POST['previous_kfa_poa'];
				$prev_kfa_poak = $_POST['previous_kfa_poak'];
				
				$record = array();
				$record['name_user'] = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'");
				$record['create_id'] = $_SESSION['userdata']->pid;
				$record['create_time'] = 'now()';

				$sql = "SELECT * FROM log_perubahan_kodeobat WHERE 1=2";
				$rs  = $base->dbQuery($sql);

				if($prev_kfa_bza != $kode_bza) {
					$record['lpkid'] = $base->dbGetOne("SELECT nextval('log_perubahan_kodeobat_lpkid_seq')");
					$record['label'] = 'BZA';
					$record['before'] = $prev_kfa_bza;
					$record['after'] = $kode_bza;

					$sqli = $base->db->getInsertSql($rs, $record);
					$ok = $base->dbquery($sqli);
				} 
				if ($prev_kfa_pov != $kode_pov) {
					$record['lpkid'] = $base->dbGetOne("SELECT nextval('log_perubahan_kodeobat_lpkid_seq')");
					$record['label'] = 'POV';
					$record['before'] = $prev_kfa_pov;
					$record['after'] = $kode_pov;

					$sqli = $base->db->getInsertSql($rs, $record);
					$ok = $base->dbquery($sqli);
				} 
				if ($prev_kfa_poa != $kode_poa) {
					$record['lpkid'] = $base->dbGetOne("SELECT nextval('log_perubahan_kodeobat_lpkid_seq')");
					$record['label'] = 'POA';
					$record['before'] = $prev_kfa_poa;
					$record['after'] = $kode_poa;

					$sqli = $base->db->getInsertSql($rs, $record);
					$ok = $base->dbquery($sqli);
				} 
				if ($prev_kfa_poak != $kode_poak) {
					$record['lpkid'] = $base->dbGetOne("SELECT nextval('log_perubahan_kodeobat_lpkid_seq')");
					$record['label'] = 'POAK';
					$record['before'] = $prev_kfa_poak;
					$record['after'] = $kode_poak;

					$sqli = $base->db->getInsertSql($rs, $record);
					$ok = $base->dbquery($sqli);
				}
				// E: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
			}
			if($ok){
				foreach($satuan as $x => $sat){
					if($sat[1]=="")$sat[1]=1;
                    if($sat[2]=="")$sat[2]="f";
					$sql2="INSERT INTO barang_satuan(no_item,kode_brg,kode_satuan,isikecil,is_aktif) VALUES(1,'".$id."','".$sat[0]."','".$sat[1]."','".$sat[2]."')";
					$ok=$base->dbQuery($sql2);
					if(!$ok) {
						$ok=false;
						break; 
					}
				}
			} 
            /*
            $margin_rp = $mrgn_op2 - $ppn_rj2;
            
            if($ok)
            {
                if($is_log!='t')
                {
                    $ok= $base->dbQuery("UPDATE mst_harga_perusahaan 
                                         SET hna={$ppn_rj2}, 
                                             selling={$mrgn_op2}, 
                                             margin_persen={$mrgn_op}, 
                                             margin_rp={$margin_rp}, 
                                             modify_time=now(), 
                                             modify_id=".$_SESSION['userdata']->pid."
                                         WHERE fgid=1 AND hcid=0 AND kode_brg='{$id}'");    
                }
                
            }
            */

            //die("{$rs_data_ori->fields['harga_beli']} != {$this->get_var('hrg_bli')} OR {$rs_data_ori->fields['hna']} != $hrg_stndr2");
            if(($rs_data_ori->fields['harga_beli'] != $this->get_var('hrg_bli')) OR ($rs_data_ori->fields['hna'] != $hrg_stndr2) ){
          //if($hrgbeli_asli != $this->get_var('hrg_bli')){
            if($ok)
            {
                //if($bisa_dijual=='t')
            	// harga otomatis berubah jika confignya margin jual
            	if($conf_relocate_after_safe==2)
                {                    
                              
					$periode_id = $base->dbgetone("select periode_id FROM periode_tarif WHERE periode_start <= now() AND is_active IS TRUE ORDER BY periode_start DESC LIMIT 1"); 
					$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
					$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
          
                    $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");
                    
                    $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class");
                    
                    while(!$rs_group->EOF)
                    {
                        if(!$ok) break;
                        
                        $rs_kelas->movefirst();
                        
                        while(!$rs_kelas->EOF)
                        {
                            if(!$ok) break;

                            $margin_jual_persen = $base->dbGetOne("SELECT margin FROM mst_margin_obat_kelas a, range_harga b WHERE a.hcid={$rs_kelas->fields['hcid']} AND a.fgid={$rs_group->fields['fgid']} AND a.skid = $skid AND a.rhid=b.rhid AND a.periode_id = {$periode_id} AND $hrg_stndr2 BETWEEN b.batas_bawah AND b.batas_atas");
                 
		                    // if($margin_jual_persen=='' OR $margin_jual_persen=='0')
												if($margin_jual_persen == '') $margin_jual_persen=0; 
												if(($margin_jual_persen=='' OR $margin_jual_persen=='0') AND $rs_group->fields['fgid'] != 2 AND $rs_kelas->fields['hcid'] != 20 )
		                    {
		                        $ok = false;
		                        $base->db->rollbackTrans();
		                        $setting_margin_kelas = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = " . $rs_kelas->fields['hcid']);
		                        $setting_margin_group = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid = " . $rs_group->fields['fgid']);
		                        die("<script>
		                                alert('Margin harga jual untuk kategori $kate_brg di kelas $setting_margin_kelas dan di group tarif $setting_margin_group belum disetting. Hubungi Keuangan !');
		                                window.location.replace('?mod=farmasi_add_obat_barang&act=2&is_log=$is_log&id=$id&is_fa=$is_fa');    
		                            </script>");
												}
		                    
		                    $margin_rp = $hrg_stndr2 * ($margin_jual_persen) / 100;
		                    $selling = $hrg_stndr2 * ($margin_jual_persen+100) / 100;
												$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
												if($cek_ppn_op == 't'){
													$selling = ($ppn_rj/100 * $selling) + $selling;
												}
                                                        
                            // $mhpid = $base->dbgetOne("SELECT mhpid FROM mst_harga_perusahaan 
                            // WHERE fgid=".$rs_group->fields['fgid']." AND hcid=".$rs_kelas->fields['hcid']." AND kode_brg='".$id."'");
														$mhpid = $base->dbgetOne("SELECT mhpid 
															FROM mst_harga_perusahaan 
															WHERE fgid=".$rs_group->fields['fgid']." AND 
																hcid=".$rs_kelas->fields['hcid']." AND 
																kode_brg='".$id."' AND
																periode_id=".$periode_id);
                            
                            if($mhpid=='')
                            {
                                $ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan 
                                                (fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id,
                        periode_id, periode_start, is_active)
                                         VALUES (".$rs_group->fields['fgid'].",".$rs_kelas->fields['hcid'].",'{$id}', {$hrg_stndr2},{$selling}, {$margin_jual_persen}, {$margin_rp},".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",
                        ".$periode_id.", '".$periode_start."', '".$is_active."')");
                            }
                            else
                            {
				                $margin_persen = $margin_jual_persen;
				                
				                $margin_rpp = $hrg_stndr2 * ($margin_persen)/100;
				                $selling_new =  $hrg_stndr2 * ($margin_persen+100) / 100;
												if($cek_ppn_op == 't'){
													$selling_new = ($ppn_rj/100 * $selling_new) + $selling_new;
												}

				                // backup dulu
				                $ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *,".$selling_new.",".$this->S['userdata']->pid.", now(), ".$hrg_stndr2.", ".$margin_persen.", ".$margin_rpp." FROM mst_harga_perusahaan WHERE kode_brg='".$id."' AND 
						                                fgid=".$rs_group->fields['fgid']." AND 
						                                hcid=".$rs_kelas->fields['hcid']." AND
						                                periode_id >= ".$periode_id." ");
                                
                				$ok = $base->dbQuery("UPDATE mst_harga_perusahaan 
						                            SET hna=$hrg_stndr2, 
						                              selling=$selling_new, 
						                              margin_persen=$margin_persen, 
						                              margin_rp=$margin_rpp, 
						                              modify_id=".$this->S['userdata']->pid.", 
						                              modify_time='now()' 
						                            WHERE kode_brg='".$id."' AND 
						                                fgid=".$rs_group->fields['fgid']." AND 
						                                hcid=".$rs_kelas->fields['hcid']." AND
						                                periode_id >= ".$periode_id." ");
                            }
                            
                            $rs_kelas->movenext();
                        }
                        
                        $rs_group->movenext();
                    }
                
                }
            }
          }

			//$base->db->rollBackTrans(); die('DEBUG EDIT');

			if($base->db->debug==true){
				$base->db->rollBackTrans();
				die("DEBUG");
			}


			if(!$ok)
			{
				$base->db->rollBackTrans();
				echo"<script language='javascript'>window.alert('Gagal Menyimpan Data  !!!');window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."');</script>";
			}
			else
			{
			    //$base->db->rollBackTrans(); 
				$base->db->commitTrans();
                $_SESSION["datax"] = ""; 
                unset($_SESSION["datax"]);
                
                $_SESSION["deleted"] = ""; 
                unset($_SESSION["deleted"]);

                $addurl = $is_log == 't' ? '&is_log=t' : '';
                
                echo "<script language='javascript'>
                        window.alert('Data Berhasil Disimpan');
                        //window.location.replace('?mod=farmasi_list_obat_barang".$addurl."&".MYSID."');
                        //window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$id}&".MYSID."'); 
                         window.location.replace('".$url_relocate."&".MYSID."');
                     </script>";
										 
                // echo"<script language='javascript'>window.alert('Data Berhasil Disimpan');
                          // window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."&".MYSID."');
                     // </script>";
			}
		      }
		      else
		      {
			echo"<script language='javascript'>window.alert('".$msg_alert."');window.location.replace('?act=2&id=".$id."&mod=farmasi_add_obat_barang&is_log=".$is_log."'); </script>";
		      }
		}
		//--------------------end edit-----------------------------------------
	
		//pemberian nilai default untuk rawat jalan dan rawat inap...........
		if($mrgn_ip=='') $mrgn_ip=$base->dbGetOne("select data from configs_rs where confname='margin_ip'");
		if($mrgn_op=='') $mrgn_op=$base->dbGetOne("select data from configs_rs where confname='margin_op'");
		if($ppn_rj=='') $ppn_rj=$base->dbGetOne("select data from configs_rs where confname='ppn_op'");
		if($ppn_ri=='') $ppn_ri=$base->dbGetOne("select data from configs_rs where confname='ppn_ip'");
		//.................................................................
		
		//-------------start set Combobox------------------------------
		//--0.golongan
		//$this->myPrint_r($is_log);
		if($is_log=='t'){
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log='t'  
            ORDER BY golongan";
			$dt_jg =$base->getLang('Data Logistik');
			$kode_brg_log = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'default_golongan_master_logistik'");
			if (empty($gol)) $gol = $kode_brg_log;
		}else{
			$sql_gol_obat = "select distinct (kode_golongan || ' | ' || golongan) as name,kode_golongan as id,is_log from mst_golongan where is_log is Null or is_log='f' 
            ORDER BY kode_golongan";
			$dt_jg =$base->getLang('Data Obat dan Barang');
		}
		$rs_gol_obat=$base->dbQuery($sql_gol_obat); 
    		$comb_gol=$rs_gol_obat->getMenu2('gol',$gol,true,0,true,'class="textbox" id="gol"');
		//--1.kategori barang
		if($id!="") 
		{
			$cek = $base->dbgetone("select count(gltdid) from gl_transdetail where kode_brg = '".$id."'");
			if($cek > 0)
				$kate_readonly =  'onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;"';
			else
				$kate_readonly = '';
		}
		else $kate_readonly = '';
		
		if ($is_log=='t'){$sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg where is_log='t' 
        ORDER BY kel_brg";}
		else {
		  $sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg where is_log is not true ORDER BY kel_brg";
          //$sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";
        }
		
		$rs_kate_brg=$base->dbQuery($sql_kate_brg); 
        
    	$comb_kate_brg=$rs_kate_brg->getMenu2('kate_brg',$kate_brg,true,0,true,'class="textbox" id="kate_brg" onChange="setKarakter(this.value);" '.$kate_readonly);
    	
        //--4.Expire
		$sql_expire = "select sdesc,scode from signa where type=3 ORDER BY sdesc";
		$rs_expire=$base->dbQuery($sql_expire); 
		$comb_expire=$rs_expire->getMenu2('expire',$expire,true,0,true,'class="textbox" id="expire"');
        
        //Combo satuan dosis (untuk racikan)
        $rs_satuan_dosis = $base->dbQuery("SELECT satuan, kode_satuan FROM mst_satuan ORDER BY satuan");
        $comb_satuan_dosis = $rs_satuan_dosis->getMenu2('satuan_dosis',$satuan_dosis,true,false,1,'id="satuan_dosis"');
        
    		//--6.Table Lokasi Barang di RS kedoya diisi dengan Commodity
		$sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan"; 
		$rs_lokasi=$base->dbQuery($sql_lokasi); 
    		$comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');
        //7.Table Bentuk barang di RS kedoya diisi dengan Material Group
        $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material); 
    		$comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
		//--8.Zat Aktif
		$sql_zataktif = "select sdesc,scode from signa where type='5' ORDER BY sdesc";
		$rs_zataktif=$base->dbQuery($sql_zataktif); 
    		$comb_zataktif=$rs_zataktif->getMenu2('komp',$komp,true,0,true,'class="textbox" id="komp"');

    	$sql_product_type= "SELECT produk, kode_produk FROM mst_produk ORDER BY produk";
        $rs_product_type=$base->dbQuery($sql_product_type); 
    		$comb_product_type=$rs_product_type->getMenu2('kode_produk',$kode_produk,true,0,true,'class="textbox" id="kode_produk"');
    		//---------end set combobox------------------------------------------------
    		
    		//set radio button
    		//----start--------------------
            
		$aktif_f=$aktif_t=$type_a=$type_b=$type_c='';
		if($aktif=='f') $aktif_f='checked="checked"';
		else $aktif_t='checked="checked"';
		
        //Moving type diganti dengan field etiket, karena field moving type nilainya dinamis ga bisa dimasterin om
        if($cls_type=='2') $type_b='checked="checked"';
    		else if($cls_type=='3') $type_c='checked="checked"';
    		else $type_a='checked="checked"';
    		//-----end---------------------
		
		if ($is_log == 't')
		{
			$btn_simpan = '<input class="btn btn-primary" type="submit" name="submit" value="Simpan"/>';
		}
		else
		{
			if($act == 2)
			{
				$btn_simpan = '<input class="btn btn-primary" type="button" name="simpan" value="Simpan" onclick="if(chkform_(this)){otorisasi(\''.$_SESSION['userdata']->pid.'_'.$_SESSION['userdata']->pid.'\');}"/> '; 
			}
			else
			{
				$btn_simpan = '<input class="btn btn-primary" type="submit" name="submit" value="Simpan"/>';
			}
		}

		$tpl->assign(array(
			'CHKGENERIK'	=> $paten_generik == '0' ? 'selected' : '',
			'CHKPATEN'	=> $paten_generik == '1' ? 'selected' : '',
			'CHKLAIN'	=> $paten_generik == '2' ? 'selected' : '',
		));
		
		//var_dump($is_high_alert);


		$rs_kat_iso = $base->dbQuery("SELECT kategori,kode FROM mst_kategori_iso");
		$rs_subkat_iso = $base->dbQuery("SELECT subkategori,kode FROM mst_subkategori_iso");

		$tpl->assign(array(

			'CBKATEGORI_ISO' => $rs_kat_iso->getMenu2('kategori_iso',$kategori_iso,true,0,true,'class="textbox" id="kategori_iso"'),
			'CBSUBKATEGORI_ISO' => $rs_subkat_iso->getMenu2('subkategori_iso',$subkategori_iso,true,0,true,'class="textbox" id="subkategori_iso"'),
			'vindikasi_iso' => $indikasi_iso,
			'vkontraindikasi' => $kontraindikasi,
			'vinteraksi_obat' => $interaksi_obat,
			'VKOMPOSISI_D' => $arr_komposisi_d_decode,

			'vtipe_obat' => $tipe_obat, # dyn_grouping
			'vchk_kemo' => $chk_kemo, # dyn_grouping
			'vchk_kronis' => $chk_kronis, # dyn_grouping

			'vroute' => $route,
			'vinstruksi_tambahan' => $instruksi_tambahan,
			'vlama_hari' => $lama_hari,
			'vketerangan_dosis' => $keterangan_dosis,
			'vijin_edar' => $ijin_edar,
			'IS_HIGH_ALERT_T' => $is_high_alert == 't' ? 'checked' : '',
			'IS_HIGH_ALERT_F' => $is_high_alert == 'f' ? 'checked' : '',

			'vatc_class' => $atc_class ? $atc_class : ($atc_class_id ? $base->dbGetOne("SELECT nama FROM atc_class WHERE acid = $atc_class_id") : ''),
			'vatc_class_id' => $atc_class_id,
			'vregulatory' => $regulatory ? $regulatory : ($regulatory_id ? $base->dbGetOne("SELECT nama FROM regulatory WHERE reguid = $regulatory_id") : ''),
			'vregulatory_id' => $regulatory_id,
			'c_reuse' => $is_reuse == 't' ? 'checked' : '',
			'cb_rutin' => $is_rutin == 't' ? 'checked' : '',
			'vlimit_reuse' => $limit_reuse,
			'special_reuse' => $special_reuse == 't' ? 'checked' : '',
			//'c_umum' => $jenis_penjamin == 'umum' ? 'checked' : '',
			//'c_bpjs' => $jenis_penjamin == 'bpjs' ? 'checked' : '',
			'c_umum' => $jenis_penjamin_umum == 't' ? 'checked' : '',
      'c_bpjs' => $jenis_penjamin_bpjs == 't' ? 'checked' : '',
			'c_inhealth' => $jenis_penjamin == 'inhealth' ? 'checked' : '',

            'DISP_LOG'              => ($is_log=='t')?'style="display:none"':'',//RIOOO
	    'SHOW_ON_LOG' => ($is_log=='t') ? '' : 'style="display:none"',
			'DISP_REUSE'			=> ($is_reuse != 't') ? 'style="display:none"' : '',//RIOOO
			'DISP_DROP'    => ($skid=='1' || $skid =='2' || $skid =='3')?'style="pointer-events:none"':'', 
			'Data Obat/Alkes'		=> $dt_jg,
			'COMBO_STATUS'			=> $combo_status,
			'COMB_PRODUCT_TYPE'		=> $comb_product_type,
			'COMB_GOL_BRG'  	    => $comb_gol, 
			'COMB_KEL_BRG'  	    => $comb_kate_brg,
            'VDOSIS'                => $dosis,
			'COMB_SIGNA'  	        => $comb_signa,
			'COMB_SIGNA_ADD'  	    => $comb_signa_tamb,
			'COMB_EXPIRE'  	        => $comb_expire,
			'COMB_Peringatan'  	    => $comb_pering,
			'COMB_Zataktif'  	    => $comb_zataktif,
            'COMB_SATUAN_DOSIS'     => $comb_satuan_dosis,
            'VSATUAN_DOSIS_TXT'     => '',
			'LOG'  	                => $is_log,
			'COMB_LOKASI_BRG'  	    => $comb_lokasi, //di RS kedoya field ini diisi dengan Commodity 
			'COMB_MATERIAL_GROUP'   => $comb_material_group,
            'ACT'  	                => $act,
			'TAMBAH SATUAN'		    => $base->getLang('Tambah Satuan'),
			'Commodity'		        => $base->getLang('Commodity'),
      // 'Material Group'        => $base->getLang('Material Group'),
      'Material Group'        => $base->getLang('Material Type'),
			'kode barang'		    => $base->getLang('Kode Barang'),
			'nama barang'		    => $base->getLang('Nama Barang'),
			// 'golongan barang'		=> $base->getLang('Golongan Barang'),
			'golongan barang'		=> $base->getLang('Class Therapy'),
			'Input Satuan Barang Dari Yang Terkecil'		=> $base->getLang('Input Satuan Barang Dari Yang Terkecil'),
			'Satuan Besar'		    => $base->getLang('Satuan Besar'),
			'Satuan Besar'		    => $base->getLang('Purchase Unit'),
			// 'Satuan Kecil'		    => $base->getLang('Satuan Kecil'),
			'Satuan Kecil'		    => $base->getLang('Item Unit'),
			// 'Isi'		            => $base->getLang('Isi'),
			'Isi'		            => $base->getLang('Conversion Factor'),
			'ID_BRG'		        => $id,
			'kecil'		            => $base->getLang('kecil'),
			'Simpan'		        => $base->getLang('Simpan'),
			'Batal'		            => $base->getLang('Batal'),
			'Satuan Default Barang'	=> $base->getLang('Satuan Default Barang'),
			'Harga Beli'		    => $base->getLang('HNA'), 
			'Harga Dasar'		    => $base->getLang('Harga Dasar'), 
			'Harga Standar'		    => $base->getLang('HNA+PPN'), 
			'Margin RJ'		        => $base->getLang('Margin RJ'),
			'Margin RI'		        => $base->getLang('Margin RI'),
			'PPN RJ'		        => $base->getLang('PPN RJ'),
			'PPN RI'		        => $base->getLang('PPN RI'),
			'Harga Rata-Rata'		=> $base->getLang('Harga Rata-Rata'),
			'Dosis'		            => $base->getLang('Dosis'),
			'Signa'		            => $base->getLang('Signa'),
			'Default'		        => $base->getLang('Default'),
			'Signa Tambahan'		=> $base->getLang('Signa Tambahan'),
			'Expire'		        => $base->getLang('Expire'),
			'Peringatan'		    => $base->getLang('Peringatan'),
            'Indikasi'              => $base->getLang('Indikasi'),
			'Aktif'		            => $base->getLang('Aktif'),
			'Ya'		            => $base->getLang('Ya'),
			'Tidak'		            => $base->getLang('Tidak'),
			'kategori barang'		=> $base->getLang('Kategori Barang'),
			'Stok Minimal'		    => $base->getLang('Stok Minimal'),
			'Reorder Level'		    => $base->getLang('Reorder Level'),
			'Keterangan'		    => $base->getLang('Zat Aktif Tambahan'),
			'Komposisi'		        => $base->getLang('Komposisi'),
            'Zat Aktif'             => $base->getLang('Zat Aktif'),
			'Class Type'		    => $base->getLang('Moving Type'),
			'Kode Principal'		=> $base->getLang('Kode Principal'),
			'Nama Principal'		=> $base->getLang('Nama Principal'),
			'LAst User Update'		=> $base->getLang('Last User Update'),
			'Tanggal dan Jam'		=> $base->getLang('Tanggal dan Jam'),
            'Jenis'                 => $base->getLang('Jenis'),
			'VHRG_DSR2'		        => '0',//$hrg_bli? ((100*($hrg_dsr2-$hrg_bli))/$hrg_bli) : "0", 
			
			'VKD_BRG'		        => $kd_brg, 
			'VNM_BRG'		        => $nm_brg, 
			'VNM_BRG_ALIAS'		    => $nama_brg_alias, 
			'VSAT_BRG'		        => $sat_brg, 
			'VHRG_DSR'		        => $hrg_dsr2, 
			'VHRG_STNDR'		    => $hrg_stndr, 
			'VHRG_STNDR2'		    => $hrg_stndr2, 
			'VHRG_BLI'		        => $hrg_bli, 
			'VSELL_OP2'		        => $sell_op, 
			'VSELL_IP2'		        => $sell_ip, 
			'VMRGN_OP'		        => ($mrgn_op=='')?0:$mrgn_op, 
			'VMRGN_OP2'		        => $mrgn_op2, 
			'VMRGN_IP'		        => ($mrgn_ip=='')?0:$mrgn_ip, 
			'VMRGN_IP2'		        => $mrgn_ip2, 
			'VPPN_RI'		        => ($ppn_ri=='')?0:$ppn_ri, 
			'VPPN_RI2'		        => $ppn_ri2,
			'VPPN_RJ'		        => ($is_log == 't') ? (($ppn_rj == '') ? 0 : $ppn_rj) : (($this->get_var('act') == '1') ? 11 : $ppn_rj), 
			'VPPN_RJ2'		        => $ppn_rj2,
			'VAVG_HRG'		        => $avg_hrg, 
			'VSTOK_MIN'		        => $stok_min, 
			'VREORDER_LEVEL'		=> $reorder_level, 
			'VKET'		            => $ket, 
			'VKOMP'		            => $komp, 
            'VINDIKASI'             => $indikasi,
			'TYPE_A'		        => $type_a, 
			'TYPE_B'		        => $type_b, 
			'TYPE_C'		        => $type_c, 
			'AKTIF_F'		        => $aktif_f, 
			'AKTIF_T'		        => $aktif_t, 
			'VKD_PRINCIPAL'		    => $kd_principal, 
			'VNM_PRINCIPAL'		    => $nm_principal, 
			'VUSER'		            => $user, 
			'VDATENTIME'		    => $datentime,
            'CENTANG'               => $centang,
            'CHKOOT'                => $centang_oot,
			'BTN_SIMPAN'            => $btn_simpan,
            'IS_CHECKED'            => ($is_pembulatan=='t')?'checked="checked"':'',
            'IS_CHECKED_OL'         => ($is_obat_luar=='f')?'':'checked="checked"',
						'IS_CHECKED_DS'         => ($is_depleting_stok=='f')?'':'checked="checked"',
            'regulatory_id'		=> $regulatory_id,
            'disp_kode'				=> $disp_kode,
            'read_kode'				=> $read_kode,
			'VKODE_BRG_LAMA'		    => $data_barang->fields['kode_brg_lama'], 
			'VID_KONSOL'		        => $data_barang->fields['id_konsol'], 

			'IS_EDIT_HNA'		        => $this->get_var('is_edit_hna', 'f'),
			'HIDE_IS_EDIT_HNA'		  => $this->get_var('is_edit_hna', 'f') == 't' ? 'HIDDEN' : '',
			// B: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
			'VKFA_BZA'				=> $kfa_bza,
			'VKFA_POV'				=> $kfa_pov,
			'VKFA_POA'				=> $kfa_poa,
			'VKFA_POAK'				=> $kfa_poak,
			// E: KEBUTUHAN RIWAYAT EDIT KFA DI MASTERDATA OBAT
			'VCB_KODE_FORM_KFA'		=> $cb_code_form_kfa,
			'VCB_ROUTE_KFA'			=> $cb_route_kfa,
		)); 
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	// BG-231255-TC95656-template_resep_dokter[AI] START
	private function sync_nama_barang_template_resep($base, $id, $nm_brg)/*{{{*/
	{
		// sinkronkan nama barang (denormalized) yang tersimpan di template resep dokter
		// supaya perubahan nama di master barang langsung kepakai tanpa perlu edit ulang template
		$base->dbQuery("UPDATE template_paket_d SET nama_barang='".$nm_brg."' WHERE kode_brg='".$id."'");
		$base->dbQuery("UPDATE template_paket_puyer_d SET nama_barang='".$nm_brg."' WHERE kode_brg='".$id."'");

		// kumpulkan tpid yang datanya berubah, baik sebagai item biasa maupun detail racikan
		$tpid_list = array();
		$rs = $base->dbQuery("SELECT DISTINCT tpid FROM template_paket_d WHERE kode_brg='".$id."'
								UNION
								SELECT DISTINCT tpid FROM template_paket_puyer_d WHERE kode_brg='".$id."'");
		while(!$rs->EOF)
		{
			$tpid_list[] = $rs->fields['tpid'];
			$rs->moveNext();
		}

		// regenerate kolom 'isi' (preview teks resep di List Template Resep) supaya nama barang ikut ter-update
		foreach($tpid_list as $tpid)
		{
			$isi = $this->build_isi_template_resep($base, $tpid);
			$base->dbQuery("UPDATE template_paket SET isi='".$base->db->escape($isi)."' WHERE tpid=".$tpid);
		}
	}/*}}}*/

	private function build_isi_template_resep($base, $tpid)/*{{{*/
	{
		// susun ulang teks 'isi' persis format yang dipakai saat resep disimpan (doctor_resep.inc.php::sub_formula_resep_op_act)
		$isi = "Isi Resep :<br>";
		$isi .= "-----------------------------";

		$rs = $base->dbQuery("SELECT tpdid, kode_brg, nama_barang, vol, kode_satuan, signa, signa_tambahan
								FROM template_paket_d WHERE tpid=".$tpid." ORDER BY tpdid");
		while(!$rs->EOF)
		{
			$isi .= "<br>R/ ".htmlspecialchars($rs->fields['nama_barang']);
			$isi .= "&nbsp;&nbsp;&nbsp;".$rs->fields['vol']." ".$rs->fields['kode_satuan'];
			$isi .= "&nbsp;&nbsp;&nbsp;".$rs->fields['signa']."  ".$rs->fields['signa_tambahan'];

			if($rs->fields['kode_brg'] == 'OBT00000') //racikan, tampilkan juga detail komposisinya
			{
				$rs_puyer = $base->dbQuery("SELECT nama_barang, vol, kode_satuan
									FROM template_paket_puyer_d WHERE tpdid=".$rs->fields['tpdid']." ORDER BY tppdid");
				while(!$rs_puyer->EOF)
				{
					$isi .= "<br>&nbsp;&nbsp;&nbsp;&nbsp;".htmlspecialchars($rs_puyer->fields['nama_barang']);
					$isi .= "&nbsp;&nbsp;&nbsp;".$rs_puyer->fields['vol']." ".$rs_puyer->fields['kode_satuan'];
					$rs_puyer->moveNext();
				}
			}

			$rs->moveNext();
		}

		return $isi;
	}/*}}}*/
	// BG-231255-TC95656-template_resep_dokter[AI] END

	function sub_farmasi_list_satuan($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_list_satuan.html'); 
		$tpl->assign('Satuan',$base->getLang('Satuan'));
		$tpl->defineDynamicBlock('row');
        
        $sat = $this->get_var("satuan", "%");
        
		$sql = "SELECT trim(satuan) as satuan,trim(kode_satuan) as kode_satuan
                from mst_satuan
                WHERE satuan ILIKE '%{$sat}%'
                order by satuan";
		
        $tpl->assign(array("SATUAN" => $base->getLang('Satuan'),
                           "CARI" =>  $base->getLang('Cari'),
        ));
        
        $rs  = $base->dbQuery($sql);
		$no=0;
        if ($rs->fields['satuan'])
        {
    		while(!$rs->EOF)
    		{
    			$no++;
    			$tpl->assignDynamic('row',array(
    				'VNO'		=> $no,
    				'VSATUAN'	=> $rs->fields['satuan'],
                    'KODESAT'   => $rs->fields['kode_satuan'],
    				'PILIH'		=> '',
    			));
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    		}
        }
        else
        {
            $tpl->assign("row", "<span class=\"font1\" >tidak ada data</span>");
        }
        
		$this->tpl = $tpl;
	} /*}}}*/
    
    
    function sub_farmasi_ins_satuan($base) /*{{{*/
	{
	   $count = $this->get_var("count");
       $kode_satuan = $this->get_var("kode_satuan");
       $isikecil = $this->get_var("isikecil");              
       
       //for ($i=1; $i<=count($_SESSION["datax"]); $i++)
	   for ($i=1; $i<$count; $i++)
       {
            if (trim($_SESSION["datax"][$i]["kode_satuan"]) == $kode_satuan)
            {
                die("ada");
                break;
            }
       }
       
       $_SESSION["datax"][$count]["kode_satuan"] = $kode_satuan;
       $_SESSION["datax"][$count]["isikecil"] = $isikecil;
       
       die("tidak");
    } /*}}}*/
    
    function sub_farmasi_rem_satuan($base) /*{{{*/
	{
	   $count = $this->get_var("count");       
       $rowCount= $this->get_var("rowCount");  
       //$_SESSION["datax"][$count] = "";
       //unset ($_SESSION["datax"][$count]);
       $delcount = count($_SESSION["deleted"]);
       $_SESSION["deleted"][$delcount+1]["kode"] = trim($_SESSION["datax"][$count]["kode_satuan"]);
       $_SESSION["deleted"][$delcount+1]["isikecil"] = trim($_SESSION["datax"][$count]["isikecil"]);
       $_SESSION["deleted"][$delcount+1]["count"] = $count; 
       
       $banyak = $count;//count($_SESSION["datax"]);
       
      /* for ($i=$count; $i<=$banyak; $i++ )
       {
          $_SESSION["datax"][$i]["kode_satuan"] = $_SESSION["datax"][$i+1]["kode_satuan"];
          $_SESSION["datax"][$i]["isikecil"]  = $_SESSION["datax"][$i+1]["isikecil"];
       }*/
       
       $_SESSION["datax"][$banyak] = "";
       unset ($_SESSION["datax"][$banyak]);
       
       die("h");
    } /*}}}*/

    function sub_farmasi_max_code($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_max_code.html');
		//$base->db->debug = true;
		$kode_brg = $this->get_var('kode_brg');

		if($kode_brg != '')
		{
			$maxkode = $base->dbgetone("SELECT MAX(kode_brg) FROM mst_barang WHERE kode_brg <> 'OBT00000' AND lower(kode_brg) like '".strtolower($kode_brg)."%'");
			$nextmaxkode = str_replace($kode_brg, "", $maxkode);

			$strlen  = strlen($nextmaxkode);

			$nextmaxkode = intval($nextmaxkode) + 1;

			$nextmaxkode = str_pad($nextmaxkode,$strlen,"0", STR_PAD_LEFT);

			$nextmaxkode = $kode_brg.$nextmaxkode;
		}
		else
		{
			$maxkode = '';
			$nextmaxkode = '';
		}

        $tpl->assign(array(
            "KODEBRG" =>  $kode_brg,
            "MAXCODE" =>  $maxkode,
            'NEXTMAXCODE' => $nextmaxkode,
        ));

		$this->tpl = $tpl;
    } /*}}}*/
	
    function sub_farmasi_max_code_13april2020($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_max_code.html'); 
		//$base->db->debug = true;
		$kode_brg = $this->get_var('kode_brg');
		
		if($kode_brg != '')
			$maxkode = $base->dbgetone("SELECT MAX(kode_brg) FROM mst_barang WHERE kode_brg <> 'OBT00000' AND lower(kode_brg) like '".strtolower($kode_brg)."%'");
		else
			$maxkode = '';
			
        $tpl->assign(array(		
            "KODEBRG" =>  $kode_brg,
            "MAXCODE" =>  $maxkode,
        ));
			
		$this->tpl = $tpl;
    } /*}}}*/
	
	function sub_farmasi_edit_satuan_obat($base) /*{{{*/
	{
		
		$kode_brg=$this->get_var('kode_brg');
		$mbid=$this->get_var('mbid');
		$mbid=$this->get_var('mbid');
		$kode_satuan=$this->get_var('kode_satuan');
		$kode_satuan_new=$this->get_var('kode_satuan_new');
		$act=$this->get_var('act');
		$userid=$this->get_var('userid');
		$sql = "select * from mst_barang where kode_brg='".$kode_brg."'";
		$rs=$base->dbQuery($sql); 
		
		if($rs->EOF)
		{
			die("Tidak ada data");
		}
		
		if($this->get_var('act')=='addedit')
		{
			$tpl = $base->_get_tpl('farmasi_edit_satuan_default.html'); 
			$sql_sat = "select satuan,kode_satuan from mst_satuan ORDER BY kode_satuan";
			$rs_sat=$base->dbQuery($sql_sat); 
    		$comb_sat=$rs_sat->getMenu2('kode_satuan_new',$kode_satuan_new,true,0,true,'class="textbox" id="kode_satuan_new"');
			$tpl->assign(array(		
               'barang' 		=>  $base->getLang('Nama Obat '),
               'satuan' 		=>  $base->getLang('Satuan Terkecil '),
			   'combosatuan'	=>	$base->getLang('Satuan BARU '),
			   'VNAMA'			=>	$rs->fields['nama_brg'],
			   'VKODE'			=>	$rs->fields['kode_brg'],
			   'VSATUAN'		=>	$rs->fields['kode_satuan'],
			   'COMB_SATUAN'	=>	$comb_sat,
			   'VACT'			=>	'actedit',
			   'VPID'			=>$_SESSION['userdata']->pid."_".$_SESSION['userdata']->pid,
		 	));
			
			$this->tpl = $tpl;
			}
		elseif($this->get_var('act')=='actedit')
		{
			
		#$base->db->debug=true;
		$base->db->BeginTrans();
		$base->db->Query($this->lock_sql);
		
		$sqlu[]="update mst_barang set modify_time_kodesatuan=Now(),modify_id_kodesatuan=".$userid.", modify_time=Now(),modify_id=".$userid.", kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."';";
		$sqlu[]="update barang_satuan set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		
		//$sqlu[]="LOCK TABLE gl_transdetail;";
		//$sqlu[]="ALTER TABLE gl_transdetail  DISABLE TRIGGER tfaiud_gl_transdetail;";
		$sqlu[]="update gl_transdetail set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		$sqlu[]="update gl_transdetail_backup set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		//$sqlu[]="ALTER TABLE gl_transdetail  ENABLE TRIGGER tfaiud_gl_transdetail;";
		
		$sqlu[]="ALTER TABLE transaksi_d DISABLE TRIGGER ALL;";
		$sqlu[]="update transaksi_d set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		$sqlu[]="update transaksi_d_backup set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		$sqlu[]="ALTER TABLE transaksi_d ENABLE TRIGGER ALL;";
		
		$sqlu[]="update transaksi_puyer_d set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		$sqlu[]="update transaksi_puyer_d_backup set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		$sqlu[]="update transaksi_daily_d set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		
		
		$sqlu[]="update spb_gudang_besar_d set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		$sqlu[]="update spb_gudang_besar_d_backup set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		
		$sqlu[]="update spb_gudang_kecil_d set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
	
		$sqlu[]="update approval_proses_d set satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and satuan='".$kode_satuan."';";
		$sqlu[]="update stock_take_detail set kode_satuan='".$kode_satuan_new."' where kode_brg='".$kode_brg."' and kode_satuan='".$kode_satuan."';";
		
		$ret = $base->array_execute($sqlu);
				
				if ($ret != '' || $base->db->debug == true)
				{
					$base->db->RollBackTrans();
					echo($ret);
					/*die('<script language="javascript"> alert( \'Masih Ada Yang salah \'); window.opener.location.reload();</script>');
					*/
					die('<script language="javascript"> alert( \'Masih Ada Yang salah \');</script>');
				}
				else
				{
					$base->db->CommitTrans();
					die('<script language="javascript"> alert( \'Update Data Sukses \'); window.opener.location.reload();window.close();</script>');
				}
				
					
		}
				
				
    } /*}}}*/
	
	function sub_farmasi_list_nama_zataktif($base) /*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_namazataktif.html'); 
		$tpl->assign('Satuan',$base->getLang('Nama Generik'));
		$tpl->defineDynamicBlock('row');
        
        $sat = $this->get_var("satuan");
        
		$sql = "select sdesc,scode from signa where type='5' AND lower(sdesc) LIKE lower('%{$sat}%')
                ORDER BY sdesc";
				
		
        $tpl->assign(array("SATUAN" => $base->getLang('Nama Zat Aktif'),
                           "CARI" =>  $base->getLang('Cari'),
        ));
        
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
        $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
        
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $id=0;
	
		while(!$rs->EOF)
		{
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VSATUAN'	=> $rs->fields['sdesc'],
                'KODESAT'   => $rs->fields['scode'],
				'PILIH'		=> '',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
  
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_farmasi_add_zat_aktif_act($base) /*{{{*/
	{
	
		#$base->db->debug = true;
		$namagenerik  = $this->get_var("nama_generik");
        $kode_generik = $this->get_var("kode_generik");
        $status       = $this->get_var("status");
        
        if(($status=='edit') && ($kode_generik!=''))
        {
            $sql = "UPDATE signa SET sdesc='".$namagenerik."' WHERE scode='".$kode_generik."' AND type=5";
        }
        else
        {
            $sql   = "insert into signa(scode,sdesc,type) values ('".$namagenerik."','".$namagenerik."',5)";
        }
		
		$rs  = $base->dbQuery($sql);
		
		echo"<script language='javascript'>window.alert('Data Berhasil Disimpan');
                              window.location.replace('?mod=select_zat_aktif&cmd=farmasi_list_nama_zataktif&".MYSID."'); 
                         </script>";
	} /*}}}*/

	function sub_satuan_barang($base) /*{{{*/
  {
        $tpl = $base->_get_tpl('farmasi_satuan_barang.html');
				
				$from = $this->get_var('from');
				$id = $this->get_var('id');
				$asal_bayar = $this->get_var('asal_bayar');
				$last_satuan = $this->get_var('lastsatuan');
				
				if($from=='penerimaan')
					$last_isikecil = $base->dbgetone("SELECT isikecil FROM barang_satuan WHERE kode_brg = '".$this->get_var('kd_brg')."' AND kode_satuan = '".$last_satuan."'");
						
				if($last_isikecil=='') $last_isikecil = 1;
				
                $tpl->defineDynamicBlock('row');

                $sql = "select a.nama_brg, b.kode_satuan, b.isikecil, b.is_aktif, a.kode_satuan as kd_st_def,a.harga_dasar
                                from mst_barang a, barang_satuan b
                                where a.kode_brg=b.kode_brg and a.kode_brg = '{$this->get_var('kd_brg')}'
                                order by b.no_item";
                //echo $sql;
                $rs = $base->dbQuery($sql);
                $nama_brg = $rs->fields['nama_brg'];
                if(!$rs->EOF) while(!$rs->EOF) {

						if($from=='penerimaan' && $rs->fields['is_aktif']=='t' && ($asal_bayar =='2' || $asal_bayar =='4'))
							$kode_satuan = '<a href="" onclick="window.opener.change_satuan('.$id.',\''.$rs->fields['kode_satuan'].'\','.$rs->fields['isikecil'].',\''.$last_isikecil.'\','.$rs->fields['harga_dasar'].'); window.close(); return false;">'.$rs->fields['kode_satuan'].'</a>';
						else
							$kode_satuan = $rs->fields['kode_satuan'];

                        $tpl->assignDynamic('row', array(
                                'v1' => '1',
                                'v2' => $kode_satuan,
                                //'v2' => $rs->fields['kode_satuan'],
                                'v3' => $rs->fields['isikecil'],
                                'v4' => $rs->fields['kd_st_def'],
                                'v5' => $rs->fields['is_aktif']=='t' ? '<img border="0" align="absmiddle" src="images/icon/ceklist.gif">' : '',
                        ));

                        $tpl->parseConcatDynamic('row');
                        $rs->moveNext();
                }

                $tpl->assign(array(
                        'vkode_brg' => $this->get_var('kd_brg'),
                        'vnm_brg' => $nama_brg,
                ));

                $this->tpl = $tpl;
        } /*}}}*/
    
	function sub_cek_kode_brg ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$kode_brg = trim($this->get_var('kode_brg'));

		$sql = "SELECT kode_brg, nama_brg FROM mst_barang WHERE kode_brg = '$kode_brg'";
		$rs = $base->dbQuery($sql);

        if ($rs->EOF)
            $result = 1;
        elseif ($base->db->debug)
        	$result = 1;
        else
            $result = "Kode Barang ".$rs->fields['kode_brg']." Sudah Ada Disystem Dengan Nama Barang ".$rs->fields['nama_brg']." !!!";

        $dtJSON[] = array(
            'result' => $result,
        );

        die(json_encode($dtJSON));
	} /*}}}*/

	function sub_cek_kode_barang_last ($base) /*{{{*/
    {
        $kel_brg = trim($this->get_var('kel_brg'));

        $cek_kode_brg = $base->dbGetone("SELECT MAX(kode_brg)
        								FROM mst_barang
        								WHERE (CASE WHEN kel_brg = 'ALAT KESEHATAN' THEN
        										kode_brg LIKE 'ALK%'
        									WHEN kel_brg = 'OBAT' THEN
        										kode_brg LIKE 'OBT%'
        									WHEN kel_brg = 'AKSESORIS OPTIK' THEN
        										kode_brg LIKE 'AKS%'
        									WHEN kel_brg = 'BAHAN LABORATORIUM' THEN
        										kode_brg LIKE 'BLAB%'
        									WHEN kel_brg = 'BAHAN MEDIS LAINNYA' THEN
        										kode_brg LIKE 'BML%'
        									WHEN kel_brg = 'BAHAN RADIOLOGI' THEN
        										kode_brg LIKE 'BRAD%'
        									WHEN kel_brg = 'FRAME OPTIK' THEN
        										kode_brg LIKE 'FO%'
        									WHEN kel_brg = 'KACAMATA BACA & APHAKIA' THEN
        										kode_brg LIKE 'AKS%'
        									WHEN kel_brg = 'PERSEDIAAN LENSA OPTIK' THEN
        										kode_brg LIKE 'LSA%'
        									WHEN kel_brg = 'ALAT RUMAH TANGGA' THEN
        										kode_brg LIKE 'ART%'
        									WHEN kel_brg = 'F/A PERALATAN MEDIS KELOMPOK 1' THEN
        										kode_brg LIKE 'IVM%'
        									ELSE
        										1 = 1
        									END) AND kel_brg = '$kel_brg'");
        #$cek_kode_brg = $base->dbGetone("SELECT MAX(kode_brg) FROM mst_barang WHERE kel_brg = '$kel_brg'");

        die($cek_kode_brg);
    } /*}}}*/

    function sub_getRoute($base)
    {
    	$tpl = $base->_get_tpl('masterdata_farmasi_getRoute.html');

    	$tpl->defineDynamicBlock('data');

    	$r = $base->dbQuery("SELECT mrid, kode, notes FROM mst_route ORDER BY kode");

    	if ( $r->EOF )
    		$tpl->assign('data', '<tr><td colspan="4"> Tidak ada data </td></tr>');

    	while ( !$r->EOF )
    	{
    		$func = '<input type="button" onclick="window.opener.setRoute(\''.$r->fields['kode'].'\')" value=" Pilih " />';
    		$tpl->assignDynamic('data', array(
    			'no' => $r->fields['mrid'],
    			'kode' => $r->fields['kode'],
    			'notes' => $r->fields['notes'],
    			'func' => $func
    		));

    		$tpl->parseConcatDynamic('data');

    		$r->moveNext();
    	}

    	$this->tpl = $tpl;
    }

    function sub_getAtcClass($base)
    {
    	$tpl = $base->_get_tpl('atc_class_list.html');

    	$tpl->defineDynamicBlock('data');

    	$r = $base->dbQuery("SELECT acid, kode, nama FROM atc_class ORDER BY kode");

    	if ( $r->EOF )
    		$tpl->assign('data', '<tr><td colspan="4"> Tidak ada data </td></tr>');

    	while ( !$r->EOF )
    	{
    		$func = '<input type="button" onclick="window.opener.setAtcClass(\''.$r->fields['acid'].'\',\''.$r->fields['kode'].'-'.$r->fields['nama'].'\'); window.close();" value=" Pilih " />';
    		$tpl->assignDynamic('data', array(
    			'no' => $r->fields['acid'],
    			'kode' => $r->fields['kode'],
    			'nama' => $r->fields['nama'],
    			'func' => $func
    		));

    		$tpl->parseConcatDynamic('data');

    		$r->moveNext();
    	}

    	$this->tpl = $tpl;
    }

    function sub_getRegulatory($base)
    {
    	$tpl = $base->_get_tpl('regulatory_list.html');

    	$tpl->defineDynamicBlock('data');

    	$r = $base->dbQuery("SELECT reguid, kode, nama FROM regulatory ORDER BY kode");

    	if ( $r->EOF )
    		$tpl->assign('data', '<tr><td colspan="4"> Tidak ada data </td></tr>');

    	while ( !$r->EOF )
    	{
    		$func = '<input type="button" onclick="window.opener.setRegulatory(\''.$r->fields['reguid'].'\',\''.$r->fields['kode'].'-'.$r->fields['nama'].'\'); window.close();" value=" Pilih " />';
    		$tpl->assignDynamic('data', array(
    			'no' => $r->fields['reguid'],
    			'kode' => $r->fields['kode'],
    			'nama' => $r->fields['nama'],
    			'func' => $func
    		));

    		$tpl->parseConcatDynamic('data');

    		$r->moveNext();
    	}

    	$this->tpl = $tpl;
    }

     function sub_set_karakter_barang($base){
                //$base->db->debug=true;
                $kel_brg = $this->get_var('kel_brg');
             	
                $karakter = $base->dbGetone("SELECT karakter_kode_brg FROM mst_kel_brg WHERE kel_brg = '".$kel_brg."'");

                die($karakter);
        }

		function sub_get_max_karakter_barang($base) {
			// $base->db->debug=true;
			$kd_brg = $this->get_var('kd_brg');

			// $karakter = $base->dbGetone("SELECT karakter_kode_brg FROM mst_kel_brg WHERE kel_brg = '".$kel_brg."'");


			// $karakter = $kd_brg.str_pad($base->dbGetone("SELECT MAX(REPLACE(kode_brg, '".$kd_brg."',''))::INT+1 FROM mst_barang WHERE kode_brg LIKE '".$kd_brg."%'"), 5, '0', STR_PAD_LEFT);
			// $karakter = $kd_brg.str_pad($base->dbGetone("SELECT (CASE WHEN (SELECT MAX(REPLACE(kode_brg, '".$kd_brg."',''))::INT+1 FROM mst_barang WHERE kode_brg LIKE '".$kd_brg."%') IS NULL THEN 1 ELSE (SELECT MAX(REPLACE(kode_brg, '".$kd_brg."',''))::INT+1 FROM mst_barang WHERE kode_brg LIKE '".$kd_brg."%') END )"), 5, '0', STR_PAD_LEFT);
			// $karakter = $kd_brg.str_pad($base->dbGetone("SELECT (CASE WHEN (SELECT (REPLACE(kode_brg,'".$kd_brg."',''))::INT + 1 FROM mst_barang WHERE kode_brg LIKE '".$kd_brg."%' ORDER BY (REPLACE(kode_brg,'".$kd_brg."',''))::INT DESC LIMIT 1) IS NULL THEN 1 ELSE (SELECT (REPLACE(kode_brg,'".$kd_brg."',''))::INT + 1 FROM mst_barang WHERE kode_brg LIKE '".$kd_brg."%' ORDER BY (REPLACE(kode_brg,'".$kd_brg."',''))::INT DESC LIMIT 1) END )"), 5, '0', STR_PAD_LEFT);

			$karakter = $base->dbGetOne("SELECT get_next_kode_brg('{$kd_brg}')");

			die($karakter);
		}

    function sub_log_barang($base)
    {
    	$tpl = $base->_get_tpl('log_barang.html');
    	$tpl->defineDynamicBlock('row');
    	$kode_brg = $this->get_var('kode_brg');

    	$rs = $base->dbQuery("SELECT * FROM mst_barang WHERE kode_brg = '".$kode_brg."'");
    	$nama_brg = $rs->fields['nama_brg'];
    	$tpl->assign(array(
    		'NAMA_BARANG' => $rs->fields['nama_brg'],
    		'user'=> $base->dbGetone("SELECT  name_real FROM person WHERE pid = ".$rs->fields['create_id']),
    		'create_time'=> date('d-m-Y H:i',strtotime($rs->fields['create_time'])),
    	));

    	$rs = $base->dbQuery("SELECT *,split_part(description,'::',2) as ket FROM auth_history WHERE autgid = 2 AND split_part(description,'::',1) = '".$kode_brg."' ORDER BY authid DESC");
    	if ($rs->EOF) {
    		$tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
    	}

    	while (!$rs->EOF) {
    		$tpl->assignDynamic('row',array(
    			'user' => $base->dbGetone("SELECT  name_real FROM person WHERE pid = ".$rs->fields['pid']),
    			'modify_time'=> date('d-m-Y H:i',strtotime($rs->fields['modify_time'])),
    			'desc' => str_replace($nama_brg, '', $rs->fields['ket']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
    	}

 		$this->tpl = $tpl;
    }

    function sub_item_pr_bayangan ($base) /*{{{*/
    {
    	$base->db->debug = true;
    	$tpl = $base->_get_tpl('item_pr_bayangan.html');

    	$tpl->defineDynamicBlock('row');
    	$kode_brg = $this->get_var('kode_brg');
    	$nama_brg = $this->get_var('nama_barang');
    	$islog = $this->get_var('is_log', 'f');
    	$kode_pr = $islog == 'f' ? 'PMC' : 'LOG';

    	if ($kode_brg != '') $addsql .= " AND LOWER(a.kode_brg) LIKE LOWER('%$kode_brg%')";

    	if ($nama_brg != '') $addsql .= " AND LOWER(a.nama_barang) LIKE LOWER('%$nama_brg%')";

    	$sql = "SELECT TRIM(a.kode_spbgk) AS kode_spbgk, a.kode_brg, a.kode_satuan, a.nama_barang, c.harga_app, e.kel_brg
  			FROM spb_gudang_kecil_d a
  			JOIN approval_proses b ON a.kode_spbgk = b.nomorpr AND b.approval_type = 1
  			JOIN approval_proses_d c ON b.apid = c.apid AND a.kode_brg = c.kode_brg
  			JOIN mst_kel_brg e ON a.prefix_kode_brg = e.karakter_kode_brg
  			LEFT JOIN mst_barang d ON a.kode_brg = d.kode_brg
  			WHERE d.kode_brg ISNULL 
  				-- AND split_part(a.kode_spbgk, '/', 3) = '$kode_pr'
  				AND a.kode_spbgk ~ '\d{5}\/PR\/{$kode_pr}-(?:RI|RJ)\/\d{2}\/\d{4}'
  				$addsql
  			ORDER BY a.kode_brg";
    	$rs = $base->dbQuery($sql);

    	if ($rs->EOF) $tpl->assign('row', '<tr><td align="center" colspan="4">Data Kosong</td></tr>');

    	while (!$rs->EOF)
    	{
    		$kode_satuan = $base->dbQuery("SELECT TRIM(satuan) AS satuan, TRIM(kode_satuan) AS kode_satuan FROM mst_satuan WHERE kode_satuan LIKE '%".$rs->fields['kode_satuan']."%' ORDER BY satuan LIMIT 1");

    		$tpl->assignDynamic('row', array(
					'VKODEBRG'	=> $rs->fields['kode_brg'],
					'VKODESAT'	=> $rs->fields['kode_satuan'],
					'VNAMABRG'	=> $rs->fields['nama_barang'],
					'VSAT'			=> $kode_satuan->fields['satuan'],
					'KODESAT'   => $kode_satuan->fields['kode_satuan'],
					'VHARGA'		=> $rs->fields['harga_app'],
					'VSPBGK'		=> $rs->fields['kode_spbgk'],
					'VKEL_BRG'	=> $rs->fields['kel_brg'],
    		));

    		$tpl->parseConcatDynamic('row');
    		$rs->MoveNext();
    	}

    	$tpl->assign(array(
    		'kode_brg'		=> $kode_brg,
    		'nama_barang' => $nama_barang,
    		'is_log'			=> $islog,
    		'SID'					=> MYSID,
    	));

    	$this->tpl = $tpl;
	} /*}}}*/

	function sub_masterdata_barang_satuan($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('masterdata_barang_satuan.html');
		$is_log = $this->get_var('is_log');

		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=masterdata_barang_satuan.xls');

		$filename   = $base->kcfg['basedir']."/images/style.css";
		$fd         = fopen ($filename, "r");
		$css        = fread ($fd, filesize ($filename));
		fclose ($fd);

		$tpl->assign('STYLE.CSS', $css);

		$addSQL = "";
		if ($is_log) $addSQL .= " AND a.is_logistik = '{$is_log}'";
		$sql = "SELECT a.kode_brg, a.kode_brg_lama, a.id_konsol, nama_brg, a.kel_brg, c.kode_satuan,
				c.satuan, b.isikecil, aa.kode_satuan AS kode_satuan_kecil, ab.satuan AS satuan_kecil,
				(CASE WHEN b.is_aktif IS TRUE THEN 'Ya' ELSE 'Tidak' END) AS is_active
			FROM mst_barang a
			INNER JOIN barang_satuan b ON a.kode_brg = b.kode_brg
			INNER JOIN mst_satuan c ON b.kode_satuan = c.kode_satuan
			INNER JOIN barang_satuan aa ON a.kode_brg = aa.kode_brg AND aa.isikecil = 1
			LEFT JOIN barang_satuan aaa ON a.kode_brg = aaa.kode_brg AND aaa.isikecil = 1 AND aaa.bsid < aa.bsid
			INNER JOIN mst_satuan ab ON aa.kode_satuan = ab.kode_satuan
			WHERE 1=1
				{$addSQL}
			GROUP BY a.kode_brg, b.bsid, c.kode_satuan, aa.bsid, ab.kode_satuan
			HAVING COUNT(aaa.bsid) < 1
			ORDER BY a.kode_brg, b.isikecil";
		$rs = $base->dbQuery($sql);

     		$header_excel = $this->temp_kop_excel($base);
		$tpl->assign(array(
			'TITLE' => 'Masterdata Barang Satuan',
			'header_excel' => $header_excel,
		));

		$tpl->defineDynamicBlock(array('row'));

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td colspan="10" align="center">Tidak ada data ditemukan...</td></tr>');
		}

		while (!$rs->EOF) {
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_update_harga_barang_via_upload ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('update_harga_barang_via_upload.html');

		$rs_periode = $base->dbQuery("SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']', periode_id
			FROM periode_tarif ORDER BY periode_start DESC");
		$cb_periode = $rs_periode->getMenu2('periode_id', NULL, false, 0, false, 'id="periode_id"');
		$rs_group = $base->dbQuery("SELECT fgname, fgid FROM firm_group ORDER BY fgid");
		$cb_group = $rs_group->getMenu2('fgid', NULL, true, 0, false, 'id="fgid"');

		$tpl->assign(array(
			'TITLE' => 'Update Harga Barang Via Upload',
			'ERROR_JSON' => $this->S['userdata']->update_harga_barang_via_upload,
			'CB_PERIODE' => $cb_periode,
			'CB_GROUP' => $cb_group,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_update_harga_barang_via_upload ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$files = $base->get_uploaded_files('file', array('csv','xls'), false, true)[0];
		$files['mime'] = strtolower($_FILES['file']['type']);
		$fp = @fopen($files['tmp_name'],'r');
		$fgid = intval($this->get_var('fgid', 0, 'int'));
		$periode_id = intval($this->get_var('periode_id', 0, 'int'));
		if(!$fp){
			return $this->sub_error_page($base, 'Can not open '.htmlentities($files['tmp_name']));
		}

		$fgid_bpjs = $base->dbGetOne("SELECT fgid FROM firm_group WHERE fgname = 'BPJS'");
		$periode_start = $base->dbGetOne("SELECT periode_start FROM periode_tarif WHERE periode_id = $periode_id");

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$addSQL_group = ($fgid > 0) ? "AND fgid = {$fgid}" : "";
		$rs_group = $base->dbQuery("SELECT fgid FROM firm_group WHERE 1=1 {$addSQL_group} ORDER BY fgid");
		$data_fgid = $rs_group->GetArray();
		$rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class ORDER BY hcid");
		$data_hcid = $rs_kelas->GetArray();
		$rs_margin = $base->dbQuery("SELECT a.skid, a.fgid, a.hcid, json_agg(c) AS data
				FROM mst_margin_obat_kelas a
				INNER JOIN range_harga b ON a.rhid = b.rhid
				INNER JOIN LATERAL (
					SELECT b.batas_bawah, b.batas_atas, a.margin
					ORDER BY b.batas_bawah
				) c ON TRUE
				WHERE 1=1
					AND a.periode_id = $periode_id
				GROUP BY a.skid, a.fgid, a.hcid
				ORDER BY a.skid, a.fgid, a.hcid");
		while (!$rs_margin->EOF) {
			$data_margin[$rs_margin->fields['skid']][$rs_margin->fields['fgid']][$rs_margin->fields['hcid']] = json_decode($rs_margin->fields['data'], true);
			$rs_margin->moveNext();
		}
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		if ($files['mime'] == 'application/vnd.ms-excel') {
			// myprint_r('XLS');
			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
					
			$xls->read($files['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$data = array_values($data);
			foreach ($data as $k => $v) {
				$data[$k] = array_values($v);
			}
		} else if ($files['mime'] == 'text/csv') {
			loadclass('Bs_CsvUtil');
			// myprint_r('CSV');
			$bs = new Bs_CsvUtil;
			$data = NULL;
			while (($row = fgetcsv($fp)) !== FALSE) {
				$data[] = $bs->csvArrayToArray($row,';')[0];
			}
			if (count($data) < 1) {
				return $this->sub_error_page($base, 'No data in the given file!');
			}
		}

		unset ($data[0]);
		$base->db->beginTrans();

		$ok = true;
		// myprint_r('START ACTION');

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$list_kode_brg = implode(array_column($data, 0), "','");
		$rs_skid = $base->dbQuery("SELECT kode_brg, skid FROM mst_barang WHERE kode_brg IN ('$list_kode_brg')");
		$list_skid = $rs_skid->GetAssoc();

		// setup rs
		$rs = $base->dbQuery("SELECT * FROM mst_harga_perusahaan WHERE 1=2"); // setup rs
		$rs_backup = $base->dbQuery("SELECT * FROM mst_harga_perusahaan_history WHERE 1=2"); // setup rs backup
		// setup rs

		$data_harga = array();
		$rs_harga = $base->dbQuery("SELECT a.kode_brg, a.periode_id, a.fgid, a.hcid, a.*
			FROM mst_harga_perusahaan a
			WHERE 1=1
				AND a.kode_brg IN ('$list_kode_brg')
				AND a.periode_id = $periode_id
			ORDER BY a.kode_brg, a.periode_id, a.fgid, a.hcid");
		while (!$rs_harga->EOF) {
			$data_harga[$rs_harga->fields['kode_brg']][$rs_harga->fields['periode_id']][$rs_harga->fields['fgid']][$rs_harga->fields['hcid']] = $rs_harga->fields;
			$rs_harga->moveNext();
		}
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");

		$sqli = [];
		$error = array(
			'hna_nol' => [],
			'hna_kecil' => [],
		);
		foreach ($data as $k => $barang) {
			$kode_brg = $barang[0];
			$harga_baru = $barang[1];
			$skid = $list_skid[$kode_brg];
			$margin_baru = 0;

			if ($harga_baru <= 0) {
				$error['hna_nol'][] = $kode_brg;
				continue;
			}

			foreach ($data_fgid as $i => $fg) {
				$fgid = $fg['fgid'];
				foreach ($data_hcid as $i => $hc) {
					if(!$ok) break;
					$hcid = $hc['hcid'];
					foreach ($data_margin[$skid][$fgid][$hcid] as $margin) {
						if ($harga_baru >= $margin['batas_bawah'] && $harga_baru <= $margin['batas_atas']) {
							$margin_baru = $margin['margin'];
							break;
						}
					}

					if(floatval($harga_baru) == 0 AND $fgid != $fgid_bpjs AND $hcid != 20)
					{
						$txt_str = $kode_brg. ' : Rp.'.$this->format_money($base, $harga_baru);
						if (!in_array($txt_str, $error['margin_nol'])) $error['margin_nol'][] = $txt_str;
						continue;
					}

					$harga_ori = $data_harga[$kode_brg][$periode_id][$fgid][$hcid];

					/*
					if ($harga_baru < $harga_ori['hna']) {
						if (!in_array($kode_brg, $error['hna_kecil'])) $error['hna_kecil'][] = $kode_brg;
						continue;
					}
					*/

					$margin_rp = $harga_baru * ($margin_baru) / 100;
					$selling = $harga_baru * ($margin_baru+100) / 100;
					if($cek_ppn_op == 't'){
						$selling = ($ppn_rj / 100 * $selling) + $selling;
					}

					$record = array(
						'hna' => $harga_baru,
						'kode_brg' => $kode_brg,
						'periode_id' => $periode_id,
						'periode_start' => $periode_start,
						'fgid' => $fgid,
						'hcid' => $hcid,
						'selling' => $selling,
						'margin_persen' => $margin_baru,
						'margin_rp' => $margin_rp,
						'modify_id' => $this->S['userdata']->pid,
						'modify_time' => 'now()',
					);
					if (!$harga_ori) {
						$sqli[] = $base->db->getInsertSQL($rs, $record);
					} else {
						// backup dulu
						$record_backup = $harga_ori;
						$record_backup = array_merge($record_backup, array(
							'selling_new' => $selling,
							'create_id_edit' => $user_id,
							'create_time_edit' => 'now()',
							'hna_new' => $harga_baru,
							'margin_persen_new' => $margin_baru,
							'margin_rp_new' => $margin_rp,
						));
						$sqli[] = $base->db->getInsertSQL($rs_backup, $record_backup);
						// backup done

						$sql_update = $base->db->getUpdateSQL($rs, $record, true); // forced update
						$where_to = "1=1 AND kode_brg = '$kode_brg' AND periode_id = '$periode_id' AND fgid = '$fgid' AND hcid = '$hcid'";
						$sqli[] = str_replace('1=2', $where_to, $sql_update);
					}
				}
			}
		}

		if ($base->db->debug) {
			myprint_r($sqli);
			myprint_r($error);
			$base->db->rollbackTrans();
			die("DEBUG");
		}

		if (count($error['hna_nol']) > 0 || count($error['hna_kecil']) > 0 || count($error['margin_nol']) > 0) {
			$this->S['userdata']->update_harga_barang_via_upload = json_encode($error);
			die('<script>
				alert(\'Data gagal disimpan!\');
				window.location.assign(\'?mod=farmasi_master_migrasi&cmd=update_harga_barang_via_upload\');
			</script>');
		}
		$this->S['userdata']->update_harga_barang_via_upload = null;

		$ret = $base->array_trans_execute($sqli, $base->db->debug);

		if ($ret != '') {
			myprint_r($ret);
			$base->db->rollbackTrans();
			$msg = "Data gagal disimpan!";
		} else {
			$base->db->commitTrans();
			$msg = "Data berhasil disimpan!";
		}
		// myprint_r('END ACTION');

		die('<script>
			alert(\''.$msg.'\');
			window.location.assign(\'?mod=farmasi_master_migrasi&cmd=update_harga_barang_via_upload\');
		</script>');
	} /*}}}*/
    function sub_log_edit_kode($base)
    {
    	$tpl = $base->_get_tpl('log_edit_kode.html');
		$tpl->defineDynamicBlock('row');

		$dp = new dateparse;
		$sql = "SELECT * FROM log_perubahan_kodeobat ORDER BY lpkid DESC LIMIT 10";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF) {
    		$tpl->assign('row','<tr><td align="left" colspan="5">Tidak ada data</td></tr>');
    	}
		
    	while (!$rs->EOF) {
    		$tpl->assignDynamic('row',array(
    			'VLABEL' => $rs->fields['label'],
    			'VBEFORE' => $rs->fields['before'],
    			'VAFTER' => $rs->fields['after'],
    			'VDATE' => $dp->isodate2stringina(date('Y-m-d', strtotime($rs->fields['create_time']))).' :: '.date('H:i', strtotime($rs->fields['create_time'])),
    			'VUSER' => $rs->fields['name_user'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
    	}
    	$this->tpl = $tpl;
    }

	
	function sub_farmasi_list_obat_barang_kfa($base)
	{
		$tpl = $base->_get_tpl('farmasi_list_obat_barang_kfa.html');

		$this->tpl = $tpl;
	}

	function sub_datatable_farmasi_list_obat_barang_kfa($base)
	{
		$base->dbsetMode(ADODB_FETCH_ASSOC);

		$offset = $this->get_var('start', 0, 'int');
		$limit = $this->get_var('length', 0, 'int');

		$kode_brg = $this->get_var('kode_brg', '', 'txt');
		$nama_brg = $this->get_var('nama_brg', '', 'txt');
		$status_mapping = $this->get_var('status_mapping', '', 'txt');

		// $sql = "SELECT b.satuan, b.display_hl7 AS satuan_hl7, c.display_route AS route_kfa, a.*
		// 	    FROM mst_barang a
		// 	    JOIN mst_satuan b ON a.kode_satuan = b.kode_satuan 
		// 	    LEFT JOIN mst_route_kfa c ON a.route = c.code_route
		// 	    WHERE a.is_logistik IS FALSE
		// 	    ORDER BY a.nama_brg";

		// $rs = $base->db->selectLimit($sql, $limit, $offset);
		// $rc = $base->db->execute("SELECT COUNT(*) FROM ($sql) AS alias");

		// die(json_encode([
		// 	"draw"            => $this->get_var('draw', 0, 'int'),
		// 	"recordsTotal"    => $rc->fields['count'],
		// 	"recordsFiltered" => $rc->fields['count'],
		// 	"data"            => $rs->getAll()
		// ]));

		// Adjustment SQL For filter
		$sql_base = "FROM mst_barang a
                 JOIN mst_satuan b ON a.kode_satuan = b.kode_satuan 
                 LEFT JOIN mst_route_kfa c ON a.route = c.code_route
                 WHERE a.is_logistik IS FALSE";

		if (!empty($kode_brg)) {
			$sql_base .= " AND a.kode_brg ILIKE '%" . $base->db->escape($kode_brg) . "%'";
		}

		if (!empty($nama_brg)) {
			$sql_base .= " AND a.nama_brg ILIKE '%" . $base->db->escape($nama_brg) . "%'";
		}

		if(!empty($status_mapping)){
			switch ($status_mapping) {
				case '1':
					$sql_base .= " AND (
						a.kfa_bza IS NULL 
						AND a.kfa_pov IS NULL 
						AND a.kfa_poa IS NULL 
						AND a.kfa_poak IS NULL 
						AND a.komposisi_d IS NULL)";
					break;
				case '2':
					$sql_base .= " AND (
						a.kfa_bza IS NULL 
						OR a.kfa_pov IS NULL 
						OR a.kfa_poa IS NULL 
						OR a.kfa_poak IS NULL 
						OR a.komposisi_d IS NULL)";
					break;
				case '3':
					$sql_base .= " AND COALESCE(a.kfa_bza, '') != '' AND COALESCE(a.kfa_pov, '') != '' AND COALESCE(a.kfa_poa, '') != '' AND COALESCE(a.kfa_poak, '') != ''  AND COALESCE(a.komposisi_d, '') != ''" ;
					break;
				default:
					# code...
					break;
			}
		}

		$sql_data = "SELECT b.satuan, b.display_hl7 AS satuan_hl7, c.display_route AS route_kfa, a.*
					$sql_base
					ORDER BY a.nama_brg";

		$rs = $base->db->selectLimit($sql_data, $limit, $offset);

		if (!$rs) {
			die(json_encode(["error" => $base->db->ErrorMsg()]));
		}

		// Query count total records
		$sql_count = "SELECT COUNT(*) AS total $sql_base";
		$rc = $base->db->execute($sql_count);

		if (!$rc) {
			die(json_encode(["error" => $base->db->ErrorMsg()]));
		}

		die(json_encode([
			"draw"            => $this->get_var('draw', 0, 'int'),
			"recordsTotal"    => $rc->fields['total'],
			"recordsFiltered" => $rc->fields['total'],
			"data"            => $rs->getAll()
		]));
	}

	function sub_edit_kode_kfa($base)
	{
		$kode_brg = $this->get_var('kode_brg', '', 'txt');

		$tpl = $base->_get_tpl('edit_kode_kfa.html');

		$sql = "SELECT * FROM mst_barang WHERE kode_brg = '$kode_brg'";

		$rs = $base->dbQuery($sql); 

		// $cb_med_form = $base->dbQuery("SELECT display_form, code_form || ':' || display_form AS code_display FROM mst_form_kode_kfa ORDER BY display_form")
		// 					->getMenu2('kfa_med_form', $rs->fields['kfa_form_code'] . ':' . $rs->fields['kfa_form_display'], true,0,true,'class="textbox" id="kfa_med_form"');
		// $cb_med_form_prev = $base->dbQuery("SELECT display_form, code_form || ':' || display_form AS code_display FROM mst_form_kode_kfa ORDER BY display_form")
		// 					->getMenu2('kfa_med_form_prev', $rs->fields['kfa_form_code'] . ':' . $rs->fields['kfa_form_display'], true,0,true,'class="textbox kfa_med_form_prev" id="kfa_med_form_prev"');

		// query medication form
		$sql_med_form = $base->dbQuery("SELECT display_form, code_form || ':' || display_form AS code_display FROM mst_form_kode_kfa ORDER BY display_form");
		$sql_med_form_prev = clone $sql_med_form; // clone digunakan untuk duplikasi hasil query karena query pertama tidak dapat digunakan pada getMenu2 k-2
		$cb_med_form = $sql_med_form->getMenu2('kfa_med_form', $rs->fields['kfa_form_code'] . ':' . $rs->fields['kfa_form_display'], true, 0, true, 'class="textbox" id="kfa_med_form"');
		$cb_med_form_prev = $sql_med_form_prev->getMenu2('kfa_med_form_prev', $rs->fields['kfa_form_code'] . ':' . $rs->fields['kfa_form_display'], true, 0, true, 'class="textbox kfa_med_form_prev" id="kfa_med_form_prev"');

		// query route
		$sql_route =  $base->dbQuery("SELECT display_route, code_route FROM mst_route_kfa ORDER BY display_route");
		$sql_cb_route_prev = clone $sql_route;  // clone digunakan untuk duplikasi hasil query karena query pertama tidak dapat digunakan pada getMenu2 k-2
		$cb_route = $sql_route->getMenu2('route', $rs->fields['route'], true,0,true,'class="textbox" id="route"');
		$cb_route_prev = $sql_cb_route_prev->getMenu2('route_prev', $rs->fields['route'], true,0,true,'class="textbox route_prev" id="route_prev"');


		$kom_d = json_decode($rs->fields['komposisi_d'], true);
		if ($kom_d && is_array($kom_d)) {
			$kom_d = array_map(function($d) {
				return implode(';', array_values($d));
			}, $kom_d);

			$kom_d = implode('|', $kom_d);
		} else {
			$kom_d = $rs->fields['komposisi_d'];
		}

		$tpl->assign([
			'VKODE_BRG' => $rs->fields['kode_brg'],
			'VNAMA_BRG' => $rs->fields['nama_brg'],
			'VKFA_BZA' => $rs->fields['kfa_bza'],
			'VKFA_POV' => $rs->fields['kfa_pov'],
			'VKFA_POA' => $rs->fields['kfa_poa'],
			'VKFA_POAK' => $rs->fields['kfa_poak'],
			'CB_MED_FORM' => $cb_med_form,
			'CB_MED_FORM_PREV' => $cb_med_form_prev,
			'CB_ROUTE' => $cb_route,
			'CB_ROUTE_PREV' => $cb_route_prev,
			'VKOMPOSISI_D' => $kom_d
		]);

		$this->tpl = $tpl;
	}

	function sub_auth_update_kode_kfa($base){
		$tpl = $base->_get_tpl('authentication_master_kfa.html');

		// get user
		$autid =  $_SESSION['userdata']->pid;
		$sql = $sql = "SELECT name_real, pid FROM person WHERE pid = '$autid'";
		$rs  = $base->dbQuery($sql);
		$vuser = $rs->getmenu2('autid',$autid,true,false,0,' id="autid" ');

		$tpl->assign([
			'VUSER' => $vuser,
			'TITLE' => 'Otorisasi Akses',
			'SUBTITLE' => 'Untuk update master KFA',
			"autid"		=> $autid,
		]);

		$this->tpl = $tpl;
	}

	function sub_update_kode_kfa_act($base)
	{
		$kode_brg = $this->get_var('kode_brg', '', 'txt');

		// current data after changes
		$kfa_med_form =  $this->get_var('kfa_med_form', '', 'txt');
		list($kfa_form_code, $kfa_form_display) = explode(':', $kfa_med_form);
		$komposisi_d = explode('|', $this->get_var('komposisi_d', '', 'txt'));

		$arr_komposisi_d = [];
		foreach ($komposisi_d as $kom_d) {
			$temp = explode(';', $kom_d);
			$temp_arr = [
				'kode_bza' => $temp[0],
				'nama' => $temp[1],
				'value' => $temp[2],
				'kode' => $temp[3]
			];
			array_push($arr_komposisi_d, $temp_arr);
		}

		$update_arr_mst_barang = [
			'kfa_bza' => $this->get_var('kfa_bza', '', 'txt'),
			'kfa_pov' => $this->get_var('kfa_pov', '', 'txt'),
			'kfa_poa' => $this->get_var('kfa_poa', '', 'txt'),
			'kfa_poak' => $this->get_var('kfa_poak', '', 'txt'),
			'kfa_form_code' => $kfa_form_code,
			'kfa_form_display' => $kfa_form_display,
			'route' => $this->get_var('route', '', 'txt'),
			'komposisi_d' => json_encode($arr_komposisi_d),
		];

		$log_entries = [];
		$current_data = [
			'kfa_bza' => $this->get_var('kfa_bza', '', 'txt'),
			'kfa_pov' => $this->get_var('kfa_pov', '', 'txt'),
			'kfa_poa' => $this->get_var('kfa_poa', '', 'txt'),
			'kfa_poak' => $this->get_var('kfa_poak', '', 'txt'),

			// Uncomment jika nanti dibutuhakan untuk log
			// 'kfa_med_form' => $this->get_var('kfa_med_form', '', 'txt'),
			// 'route' =>  $this->get_var('route', '', 'txt'),
			// 'komposisi_d' => $this->get_var('komposisi_d', '', 'txt'),
		];
		$previous_data = [
			'kfa_bza' => $this->get_var('prev_kfa_bza', '', 'txt'),
			'kfa_pov' => $this->get_var('prev_kfa_pov', '', 'txt'),
			'kfa_poa' => $this->get_var('prev_kfa_poa', '', 'txt'),
			'kfa_poak' => $this->get_var('prev_kfa_poak', '', 'txt'),

			// Uncomment jika nanti dibutuhakan untuk log
			// 'kfa_med_form' => $this->get_var('prev_kfa_med_form', '', 'txt'),
			// 'route' =>  $this->get_var('prev_route', '', 'txt'),
			// 'komposisi_d' => $this->get_var('prev_komposisi_d', '', 'txt'),
		];

		$sql_update = $base->dbQuery("SELECT * FROM mst_barang WHERE kode_brg = '{$kode_brg}'");
		if (!$sql_update) {
			die(json_encode([
				'status' => 404,
				'message' => false,
				'status_message' => 'Data master barang tidak ditemukan!'
			]));
		}

		// update mst_barang table
		$update_mst_barang = $base->db->getUpdateSQL($sql_update, $update_arr_mst_barang);
		$status_update = $base->dbquery($update_mst_barang);

		if($status_update){

			foreach ($current_data as $key => $new_value) {
				$old_value = $previous_data[$key] ? $previous_data[$key] : null;
				$label = strtoupper(str_replace('_', ' ', $key));
				$label = str_replace('KFA ', '', $label);

				// Uncomment jika nanti dibutuhakan untuk log
				// $custom_labels = [
				// 	'MED FORM' => 'MEDICATION FORM',
				// 	'KOMPOSISI D' => 'KOMPOSISI DETAIL',
				// ];

				$label = $custom_labels[$label] ?  $custom_labels[$label] : $label;

				if ($old_value != $new_value) { 
					$log_entries[] = [
						'label' => $label, 
						'before' => $old_value,
                		'after' => $new_value,
						'name_user' => $_SESSION['userdata']->real_name,
						'create_id' => $_SESSION['userdata']->pid ,
						'create_time' => date('Y-m-d H:i:s'),
					];
				}
			}

			if (!empty($log_entries)) {
				foreach ($log_entries as $entry) {
					$insertLog = $base->dbQuery("INSERT INTO log_perubahan_kodeobat (label, before, after, name_user, create_id, create_time)
					VALUES ('{$entry['label']}', '{$entry['before']}', '{$entry['after']}', '{$entry['name_user']}', '{$entry['create_id']}', '{$entry['create_time']}')");
				}
			}

			$response  = json_encode([
				'status' => 200,
				'message' => $status_update,
				'status_message' => 'Data master barang berhasil diperbarui !',
			]);

			die($response);
		}

		die(json_encode([
			'status' => 404,
			'message' => $status_update,
			'status_message' => 'Tidak ada perubahan data. Data master barang gagal diperbarui !'
		]));
	}	
}
?>

