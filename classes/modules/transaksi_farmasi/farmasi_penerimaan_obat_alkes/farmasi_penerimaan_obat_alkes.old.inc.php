 	<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * Erik syarif edited 30Maret2010 searching revisi
 * setup farmasi_data_pbf
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_penerimaan_obat_alkes extends transaksi_farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Data PBF";
  var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_penerimaan_obat_alkes(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_penerimaan_obat_alkes : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_penerimaan_obat_alkes: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    //echo( "HERE submenu=$submenu <br>\r\n");
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

    function sub_farmasi_list_penerimaan_obat_alkes($base) /*{{{*/
	{
	
	#$base->db->debug=true;
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_penerimaan_obat_alkes.html');
		//$tpl->defineDynamicBlock('row');
			$dp = new dateparse;
		
    $kode_penerimaan = $this->get_var('kode_penerimaan');
    $kode_po = $this->get_var('kode_po');
		$xls        		 = $this->get_var('xls');
		$no_faktur       = $this->get_var('no_faktur');
		$nama_supp       = $this->get_var('nama_supp');
		$vnamabarang     = $this->get_var('nama_barang');
		$cari            = $this->get_var('btn_search');
    $batch           = $this->get_var('batch');
		$VTGL_TERIMA1    = $this->get_var('tgl_terima1',date('d-m-Y'));
		$VTGL_TERIMA2    = $this->get_var('tgl_terima2',date('d-m-Y'));
		$tgl1_query      = date('Y-m-d',strtotime($VTGL_TERIMA1)); 
		$tgl2_query      = date('Y-m-d',strtotime($VTGL_TERIMA2)); 
		$is_log          = $this->get_var('is_log');
		$from 			 = $this->get_var('from');
		
		if ($xls == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=listPenerimaan_barang.xls');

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
    	
		$sql = "SELECT c.nama_supp,c.nama_supp FROM mst_supplier c GROUP BY c.nama_supp ORDER BY c.nama_supp";
    	$rst = $base->dbquery($sql);
		
		$tpl->assign(array(
			'TITLE1'                 =>($is_log=='t')?$base->getLang('List Penerimaan Logistik'):$base->getLang('List Penerimaan Obat/Alkes'),						   
			'CARI'			         => $base->getLang('Cari'),
			'Tampilkan Berdasarkan'	 => $base->getLang('Tampilkan Berdasarkan'),
			'Kode Penerimaan'	     => $base->getLang('Kode Penerimaan'),
			'No Faktur'		         => $base->getLang('No Faktur'),
			'Tanggal Awal'  	     => $base->getLang('Tanggal Awal'),
            'Tanggal Akhir'  	     => $base->getLang('Tanggal Akhir'),
			'Periode'		         => $base->getLang('Periode'),
			'Kode Terima'		     => $base->getLang('Kode Terima'),
			'Tgl Terima'		     => $base->getLang('Tgl Terima'),
			'Qty'			         => $base->getLang('Qty'),
			'Sat'								=> $base->getLang('Sat'),
			'VKODE_PENERIMAAN'	     => $kode_penerimaan,
			'VNOFAKTUR'		         => $no_faktur,
			'VTGL_TERIMA1'		     => $VTGL_TERIMA1,
			'VTGL_TERIMA2'		     => $VTGL_TERIMA2,
            'VBATCH'                 => $batch,
            'VKODE_PO'                 => $kode_po,
            'VIS_LOG'                => $is_log,
			'VNAMABARANG'			 => $vnamabarang,
			'VPBF' 					 => $rst->getMenu2('nama_supp',$nama_supp,true,false,0,"class='textbox' id='nama_supp'"),
			'NEW'		             => $base->getLang('Baru'),
			'Tgl Faktur'		     => $base->getLang('Tgl Faktur'),
			'Asal Barang'		     => $base->getLang('Asal Barang'),
			'Cara Bayar'		     => $base->getLang('Cara Bayar'),
			'Supplier'		         => $base->getLang('Supplier'),
			'Keterangan'		     => $base->getLang('Keterangan'),
			'Penerima'		         => $base->getLang('Penerima'),
			'Nomor PO'		         => $base->getLang('Nomor PO'),
			'Harga Satuan'		     => $base->getLang('Harga Satuan'),
			'PBF'			         => $base->getLang('PBF'),
			'Kode Barang'						=> $base->getLang('Kode Barang'),
			'Nama Barang'		     => $base->getLang('Nama Barang'),
			'SID'                    => MYSID,
			'VMOD'					 => ($from=='purchas')?'list_ttb&from=purchas':'farmasi_list_penerimaan_obat_alkes',
			'VFROM'					 => $from,
			'VSHOW'					 => ($from=='purchas')?'none':'',
		));
		
		if($cari == 'Cari' || $xls == 'yes' ){
			if($no_faktur!=""){
				$sql_add .= " AND upper(a.other_code) like '%%".strtoupper($no_faktur)."%%' ";
			}
			if($nama_supp!=""){
				$sql_add .= " AND upper(c.nama_supp) like '%%".strtoupper($nama_supp)."%%' ";
			}
			if($kode_penerimaan!=""){
				$sql_add .= " AND upper(a.reff_code) like '%%".strtoupper($kode_penerimaan)."%%' ";
			}
			 if($kode_po!=""){
                                $sql_add .= " AND upper(a.other_reff_code) like '%%".strtoupper($kode_po)."%%' ";
                        }
			if($vnamabarang!=""){
				$sql_add .= " AND upper(b.kode_brg||' - '||b.nama_brg) like '%%".strtoupper($vnamabarang)."%%' ";
			}
            if($batch!='')
            {
                $sql_add .= " AND UPPER(a.other_text) LIKE UPPER('%{$batch}%')";
            }
		}
		
        $addJOIN ="";
        
        if($is_log=='t')
            $addJOIN .=" AND b.is_logistik='t'";
        else
            $addJOIN .=" AND b.is_logistik='f'";
        
		$sql = "SELECT a.trans_date AS tgl,b.kode_brg,
				--b.kode_brg||' - '||b.nama_brg AS item,
				b.nama_brg AS item,
    			      --a.vol ||' - '||a.kode_satuan AS qty,
				a.vol AS qty,
				a.kode_satuan,
				(CASE WHEN (a.vol IS NULL) OR (a.vol=0) THEN 0 ELSE (a.debet/a.vol) END) AS hrgsat,
    			      c.nama_supp AS pbf,a.gltid,a.other_value as discount,a.debet as sub_total,
    			      --format_id_date(a.other_date) AS tglfaktur,
				a.other_date AS tglfaktur,
				glt.other_value as ppn,glt.other_data as materai, 
    			      a.other_code AS faktur,a.reff_code AS kode,
    			      a.detailnote AS descr,format_id_date(a.reff_date) AS expdate,
    			      d.name_real AS by,a.other_reff_code AS po, a.other_text
				,a.gltid
			FROM gl_transdetail a 
			LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
			INNER JOIN  gl_trans glt ON (a.gltid=glt.gltid)
			INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg $addJOIN) 
            LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
			WHERE a.gttid=5 AND a.gttid_type=1  AND date(a.trans_date) BETWEEN DATE('$tgl1_query') AND DATE('$tgl2_query')
                         $sql_add
			ORDER BY glt.trans_date DESC, b. nama_brg";

		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
		$link .= $add_link;
	 	
		//print_r($link);
		
		global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
		$p->show_page_num=false;
	    $maxnum = 30;
		if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
			$rs = $p->Execute($sql,$maxnum,$maxnum);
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
			$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
		} 
		$no=1*$arr['row']*30;
		$det=0;
        $kode = "";
		while(!$rs->EOF)
		{
			$no++;
			$det++;
			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
			$no_po = $rs->fields['po'];
			$id_brg = $rs->fields['kode_brg'];
			$id = $rs->fields['gltid'];
						
			//$pilih="<input type=\"button\" value=\"Detail\" onclick=\"document.location.replace('index.php?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=$id&no_po=$no_po&id_brg=$id_brg&is_log=$is_log&".MYSID."');\">";
			if($from=='purchas'){
				$pilih="<input type=\"button\" value=\"Print\" onclick=\"NewWindow('index.php?mod=print_penerimaan_rev&gltid=".$rs->fields['gltid']."&from=AP&".MYSID."','view_ttb',800,900,'yes');\">";
			}else{
				$pilih = "<input type=\"button\" value=\"Detail\" onclick=\"document.location.replace('index.php?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=$id&no_po=$no_po&id_brg=$id_brg&is_log=$is_log&".MYSID."');\">";
			}
			
            if($kode!=$rs->fields['kode'])
            {
                $tpl->assignDynamic('row',array(			
    				'PILIH'         => $pilih,
    				'VKODE_TERIMA' 	=> $rs->fields['kode'],
    				#'VTGL_TERIMA'	=> date('d-m-Y H:i:s',strtotime($rs->fields['tgl'])),
					'VTGL_TERIMA'	=> $xls == 'yes' ? $rs->fields['tgl'] : $dp->dbtstamp2stringlong($rs->fields['tgl']),
    				#'VTGLFAKTUR'	=> $rs->fields['tglfaktur'],
					'VTGLFAKTUR'	=> $xls == 'yes' ? $rs->fields['tglfaktur'] : $dp->dbtstamp2string($rs->fields['tglfaktur']),
    				'VNOFAKTUR'		=> $rs->fields['faktur'],
    				'VNO_PO'		=> $rs->fields['po'],
                    'VPBF'		    => $rs->fields['pbf'],
                    'VPENERIMA'	    => $rs->fields['by']
                ));
            }
            else
            {
                $tpl->assignDynamic('row',array(			
    				'PILIH'         => "",
    				'VKODE_TERIMA' 	=> "",
    				'VTGL_TERIMA'	=> "",
    				'VTGLFAKTUR'	=> "",
    				'VNOFAKTUR'		=> "",
    				'VNO_PO'		=> "",
                    'VPBF'		    => "",
                    'VPENERIMA'	    => ""
                ));
            }
			
			$jml_harga = 1*$rs->fields['qty']*$rs->fields['hrgsat'];
            
            $tpl->assignDynamic('row',array(			
				'VKODE'			=> $rs->fields['kode_brg'],
				'VITEM'			=> $rs->fields['item'],
                'VBATCH'        => $rs->fields['other_text'],
				'VQTY'			=> $rs->fields['qty']*1,
				'VSAT'			=> $rs->fields['kode_satuan'],
				'VJML_HARGA' => ($xls == 'yes') ? $jml_harga : $this->format_money($base,$jml_harga),
				'VHARGASATUAN'	=> ($xls == 'yes') ? $rs->fields['hrgsat'] : $this->format_money($base,$rs->fields['hrgsat']),
				'VKETERANGAN'	=> $rs->fields['descr']
				//'VA'			=> $this->format_money($base,$rs->fields['ppn']),
				//'VB'			=> $this->format_money($base,$rs->fields['discount']),
				//'VC'			=> $this->format_money($base,$rs->fields['materai']),
				//'VD'			=> $this->format_money($base,$rs->fields['sub_total']),
				//'VE'			=> $this->format_money($base,($rs->fields['materai']+$rs->fields['sub_total']+$rs->fields['ppn'])-$rs->fields['discount']), 
			));
            
            $kode = $rs->fields['kode'];
            
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign('JUM',$det);
		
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
		
		$this->tpl = $tpl;
	} /*}}}*/
  

	function sub_farmasi_list_penerimaan_obat_alkes_rename_by_yahya($base) /*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_penerimaan_obat_alkes.html');
		$tpl->defineDynamicBlock('row');
		
        $kode_penerimaan = $this->get_var('kode_penerimaan');
		$no_faktur       = $this->get_var('no_faktur');
		$nama_supp       = $this->get_var('nama_supp');
		$vnamabarang     = $this->get_var('nama_barang');
		$cari            = $this->get_var('btn_search');
        $batch           = $this->get_var('batch');
		$VTGL_TERIMA1    = $this->get_var('tgl_terima1',date('01-m-Y'));
    	$VTGL_TERIMA2    = $this->get_var('tgl_terima2',date('d-m-Y'));
        $tgl1_query      = date('Y-m-d',strtotime($VTGL_TERIMA1)); 
        $tgl2_query      = date('Y-m-d',strtotime($VTGL_TERIMA2)); 
        $is_log          = $this->get_var('is_log');
    	
		$sql = "SELECT c.nama_supp,c.nama_supp FROM mst_supplier c GROUP BY c.nama_supp ORDER BY c.nama_supp";
    	$rst = $base->dbquery($sql);
		
		$tpl->assign(array(
			'TITLE1'                 =>($is_log=='t')?$base->getLang('List Penerimaan Logistik'):$base->getLang('List Penerimaan Obat/Alkes'),						   
			'CARI'			         => $base->getLang('Cari'),
			'Tampilkan Berdasarkan'	 => $base->getLang('Tampilkan Berdasarkan'),
			'Kode Penerimaan'	     => $base->getLang('Kode Penerimaan'),
			'No Faktur'		         => $base->getLang('No Faktur'),
			'Tanggal Awal'  	     => $base->getLang('Tanggal Awal'),
            'Tanggal Akhir'  	     => $base->getLang('Tanggal Akhir'),
			'Periode'		         => $base->getLang('Periode'),
			'Kode Terima'		     => $base->getLang('Kode Terima'),
			'Tgl Terima'		     => $base->getLang('Tgl Terima'),
			'Qty'			         => $base->getLang('Qty'),
			'VKODE_PENERIMAAN'	     => $kode_penerimaan,
			'VNOFAKTUR'		         => $no_faktur,
			'VTGL_TERIMA1'		     => $VTGL_TERIMA1,
			'VTGL_TERIMA2'		     => $VTGL_TERIMA2,
            'VBATCH'                 => $batch,
            'VIS_LOG'                => $is_log,
			'VNAMABARANG'			 => $vnamabarang,
			'VPBF' 					 => $rst->getMenu2('nama_supp',$nama_supp,true,false,0,"class='textbox' id='nama_supp'"),
			'NEW'		             => $base->getLang('Baru'),
			'Tgl Faktur'		     => $base->getLang('Tgl Faktur'),
			'Asal Barang'		     => $base->getLang('Asal Barang'),
			'Cara Bayar'		     => $base->getLang('Cara Bayar'),
			'Supplier'		         => $base->getLang('Supplier'),
			'Keterangan'		     => $base->getLang('Keterangan'),
			'Penerima'		         => $base->getLang('Penerima'),
			'Nomor PO'		         => $base->getLang('Nomor PO'),
			'Harga Satuan'		     => $base->getLang('Harga Satuan'),
			'PBF'			         => $base->getLang('PBF'),
			'Nama Barang'		     => $base->getLang('Nama Barang'),
			'SID'                    => MYSID,
		));
		
		if($cari == 'Cari'){
			if($no_faktur!=""){
				$sql_add .= " AND upper(a.other_code) like '%%".strtoupper($no_faktur)."%%' ";
			}
			if($nama_supp!=""){
				$sql_add .= " AND upper(c.nama_supp) like '%%".strtoupper($nama_supp)."%%' ";
			}
			if($kode_penerimaan!=""){
				$sql_add .= " AND upper(a.reff_code) like '%%".strtoupper($kode_penerimaan)."%%' ";
			}
			if($vnamabarang!=""){
				$sql_add .= " AND upper(b.kode_brg||' - '||b.nama_brg) like '%%".strtoupper($vnamabarang)."%%' ";
			}
            if($batch!='')
            {
                $sql_add .= " AND UPPER(a.other_text) LIKE UPPER('%{$batch}%')";
            }
		}
		
        $addJOIN ="";
        
        if($is_log=='t')
            $addJOIN =" AND gol.is_log='t'";
        else
            $addJOIN =" AND(gol.is_log='f' OR is_log IS NULL)";
        
		$sql = "SELECT a.trans_date AS tgl,b.kode_brg,b.kode_brg||' - '||b.nama_brg AS item,
    			      a.vol ||' - '||a.kode_satuan AS qty,(CASE WHEN (a.vol IS NULL) OR (a.vol=0) THEN 0 ELSE (a.debet/a.vol) END) AS hrgsat,
    			      c.nama_supp AS pbf,a.gltid,a.other_value as discount,a.debet as sub_total,
    			      format_id_date(a.other_date) AS tglfaktur,glt.other_value as ppn,glt.other_data as materai, 
    			      a.other_code AS faktur,a.reff_code AS kode,
    			      a.detailnote AS descr,format_id_date(a.reff_date) AS expdate,
    			      d.name_real AS by,a.other_reff_code AS po, a.other_text
				FROM gl_transdetail a 
						 LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
						 INNER JOIN  gl_trans glt ON (a.gltid=glt.gltid)
						 INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                         INNER JOIN mst_golongan gol ON (b.kode_golbrg=gol.kode_golongan {$addJOIN}) 
                         INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
				WHERE a.gttid=5 AND a.gttid_type=1  AND date(a.trans_date) BETWEEN '$tgl1_query' AND '$tgl2_query'
                         $sql_add
				ORDER BY glt.trans_date DESC, b. nama_brg";

		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
		$link .= $add_link;
	 	
		//print_r($link);
		
		global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
		$p->show_page_num=false;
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
			$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
		} 
		$no=1*$arr['row']*30;
		$det=0;
        $kode = "";
		while(!$rs->EOF)
		{
			$no++;
			$det++;
			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
			$no_po = $rs->fields['po'];
			$id_brg = $rs->fields['kode_brg'];
			$id = $rs->fields['gltid'];
						
			$pilih="<input type=\"button\" value=\"Detail\" onclick=\"document.location.replace('index.php?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=$id&no_po=$no_po&id_brg=$id_brg&is_log=$is_log&".MYSID."');\">";
			
            if($kode!=$rs->fields['kode'])
            {
                $tpl->assignDynamic('row',array(			
    				'PILIH'         => $pilih,
    				'VKODE_TERIMA' 	=> $rs->fields['kode'],
    				'VTGL_TERIMA'	=> date('d-m-Y H:i:s',strtotime($rs->fields['tgl'])),
    				'VTGLFAKTUR'	=> $rs->fields['tglfaktur'],
    				'VNOFAKTUR'		=> $rs->fields['faktur'],
    				'VNO_PO'		=> $rs->fields['po'],
                    'VPBF'		    => $rs->fields['pbf'],
                    'VPENERIMA'	    => $rs->fields['by']
                ));
            }
            else
            {
                $tpl->assignDynamic('row',array(			
    				'PILIH'         => "",
    				'VKODE_TERIMA' 	=> "",
    				'VTGL_TERIMA'	=> "",
    				'VTGLFAKTUR'	=> "",
    				'VNOFAKTUR'		=> "",
    				'VNO_PO'		=> "",
                    'VPBF'		    => "",
                    'VPENERIMA'	    => ""
                ));
            }
            
            $tpl->assignDynamic('row',array(			
				'VITEM'			=> $rs->fields['item'],
                'VBATCH'        => $rs->fields['other_text'],
				'VQTY'			=> $rs->fields['qty'],
				'VHARGASATUAN'	=> $this->format_money($base,$rs->fields['hrgsat']),
				'VKETERANGAN'	=> $rs->fields['descr']
				//'VA'			=> $this->format_money($base,$rs->fields['ppn']),
				//'VB'			=> $this->format_money($base,$rs->fields['discount']),
				//'VC'			=> $this->format_money($base,$rs->fields['materai']),
				//'VD'			=> $this->format_money($base,$rs->fields['sub_total']),
				//'VE'			=> $this->format_money($base,($rs->fields['materai']+$rs->fields['sub_total']+$rs->fields['ppn'])-$rs->fields['discount']), 
			));
            
            $kode = $rs->fields['kode'];
            
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/
    
    function sub_farmasi_add_penerimaan_obat_alkes($base) /*{{{*/
	{
        // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_add_penerimaan_obat_alkes_rev.html');
		$tpl->defineDynamicBlock('row');
		
        $aksi   = $this->get_var('act');
        $is_log = $this->get_var('is_log');
       // if($_SESSION['userdata']->pid=='1')$base->db->debug = true; 		
		
        if($this->get_var('prosesInput')=="yes" && $aksi=="1") 
            $this->_action_insert_rev($base, $is_log);

		//add cv
        $rs_cb            = $base->dbQuery("select name,name from location order by name asc");    
        $cblok = "<select name='lokasi[]' id='lokasi[]'><option value=''></option>";
        while(!$rs_cb->EOF)
        {
            $cblok .="<option value='".$rs_cb->fields['name']."'>".$rs_cb->fields['name']."</option>";
            
            $rs_cb->movenext();
        }
        $cblok .="</select>";

	$kode_gk = ($is_log=='t') ? 2 : 1;
	    
		$tpl->assign(array(
	    'CMBGUDANGTERIMA'	   => $cmbgudang,
            'CURR'                 => "(Rp)",
			'VCURR'                => ($aksi=='2')?$gcid:'1',  
			'VCURR_FMT'            => ($aksi=='2')?$curr_fmt:'Rp',
			'VCURR_RATE'           => ($aksi=='2')?$rs->fields['curr_rate']:'1',
            'VTOTAL_ALL'           => '0',
            'VTOTAL_ALL_CURR'      => '0',
            'VTOT_AFTER_PPN'       => '0', 
            'VDISC_ALL'       	   => '0', 
			'ASAL_PO'			   => ($this->get_var('asal_bayar')=='1')?"selected='selected'":"",
			'ASAL_TANPA_PO'		   => ($this->get_var('asal_bayar')=='2')?"selected='selected'":"",
			'ASAL_KONSINYASI_PO'   => ($this->get_var('asal_bayar')=='3')?"selected='selected'":"",
            'ASAL_KONSINYASI_NONPO'=> ($this->get_var('asal_bayar')=='4')?"selected='selected'":"",
            'VMAKS_BELI'           => $maks_beli,  
			'NO_PO'				   => $this->get_var('no_po',$rs->fields['reff_name']),
			'COID'				   => $this->get_var('coid',$rs->fields['coid']),
			'NAMA_SUPPLIER'		   => $this->get_var('nama_supplier',$rs->fields['nama_supp']),
			'KET'				   => $this->get_var('ket',$rs->fields['description']),
			'NO_FAKTUR'			   => $this->get_var('no_faktur',$rs->fields['other_code']),
			'MATERAI'			   => $this->get_var('materai',$rs->fields['materai']),
			'ONGKIR'			   => $this->get_var('ongkir',$rs->fields['ongkir']),
			'PPN_PERSEN'		   => $this->get_var('ppn_persen',0),
			'PPN_RP'			   => $this->get_var('ppn_curr',$ppn),
			'ID'				   => $this->get_var('id'),
			'ACT'				   => $aksi,
            'VIS_LOG'              => $is_log,
			'TITLE'	               => ($is_log=='t')?$base->getLang('Penerimaan Logistik'):$base->getLang('Penerimaan Obat/Alkes'),
			'Kode Penerimaan'	   => $base->getLang('Kode Penerimaan'),
			'Tanggal Penerimaan'   => $base->getLang('Tanggal Penerimaan'),
			'Nomor Faktur'		   => $base->getLang('Nomor Faktur'),
			'Surat Jalan'		   => $base->getLang('Surat Jalan'),
			'Tanggal Faktur'	   => $base->getLang('Tanggal Faktur'),
			'Petugas Penerima'	   => $base->getLang('Petugas Penerima'),
			'Keterangan'		   => $base->getLang('Keterangan'),
			'Cara Bayar'		   => $base->getLang('Cara Bayar'),
			'Tgl Jatuh Tempo'	   => $base->getLang('Tgl Jatuh Tempo'),
			'Asal Barang'		   => $base->getLang('Asal Barang'),
			'Nomor PO'			   => $base->getLang('Nomor PO'),
			'Nama Supplier'		   => $base->getLang('Nama Supplier'),
			'Tambah Barang'		   => $base->getLang('Tambah Barang'),
            'Bonus Item'           => $base->getLang('Bonus Item'),  
			'Nama Barang'		   => $base->getLang('Nama Barang'),
			'Exp Date'			   => $base->getLang('Exp Date'),
			'Jumlah'			   => $base->getLang('Jumlah'),
			'Pesan'				   => $base->getLang('Pesan'),
			'Sudah_Terima'	       => $base->getLang('Sudah'),
			'Terima'			   => $base->getLang('Terima'),
			'Proses'			   => $base->getLang('Proses'),
			'VPETUGAS'			   => $_SESSION['userdata']->real_name,
			'Back'				   => $base->getLang('Back'),
			'Satuan'			   => $base->getLang('Satuan'),
			'@ Harga'			   => $base->getLang('@ Harga'),
			'Beli'				   => $base->getLang('Beli'),
			'Dasar'				   => $base->getLang('Dasar'),
			'Discount'			   => $base->getLang('Discount'),
			'No Batch'			   => $base->getLang('No Batch'),
			'After Discount'       => $base->getLang('After Discount'),
			'Action'			   => $base->getLang('Action'),
			'Sub Total'			   => $base->getLang('Sub Total'),
            'VMAX_TOTAL'           => $base->dbGetOne("SELECT g.setup_value FROM global_setup g WHERE g.setup_name='max_receipt_item_price'"),//tuk tanpa PO  
			'VTGL_TERIMA'	 	   => date('d-m-Y'),
			'VTGL_JATUH_TEMPO'	   => date('d-m-Y'),
			'VTGL_FAKTUR'		   => date('d-m-Y'),
			'PRINT_PENERIMAAN'     => $base->getLang('Print Penerimaan'),
			'CANCEL_PENERIMAAN'    => $base->getLang('Cancel Penerimaan'),
            'CHECK_LIST'           => "",
            'DISABLE'              => "",
            'READ_ONLY'            => "",
            'OFF'                  => "",
            'SHOWBTN_SAVE'         => "",
            'SHOWBTN_PRINT'        => "style='display: none;'" ,
			'PO_ID'				   => "",
            'VDISKON_FINAL'        => "0",
	    'POToP'		   => '',
		'VTOKO_LAINLAIN'       => '',
		'VDISP_LAIN_LAIN' => 'none',
		'VDISABLE_LAIN_LAIN' => '',			
			'VLOKASI'              => ($is_log=='t')?$cblok:'',//add cv
	));
        
        $id = $this->get_var('id');
        if($this->get_var('act')=='2') //sebetulnya jgn ada total sudah terima, lama ... ga ada gunanya (luki)
        {
            $sql = "SELECT a.gltdid, a.gltid,a.gttid ,a.coaid, a.kode_satuan ,a.debet , 
                             a.debet_curr ,a.detailnote ,a.gcid, a.curr_rate, a.kode_brg,
                             a.kode_gk ,a.coid, a.gttid_type ,a.other_code AS no_faktur, a.reff_code AS kode_terima,
                             a.other_reff_code AS no_po, a.other_id AS asal_bayar, a.other_value AS disc_rp, a.other_text AS no_batch,
                             a.trans_date AS tgl_terima, a.reff_date AS expired_date, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                             b.nama_brg, spbd.harga_satuan AS harga_po, spbd.harga_satuan_curr AS harga_po_curr,
                             spbd.banyak AS jum_po, spb.lain_lain
                             --  , x.sudah_terima, (spbd.banyak-x.sudah_terima) AS belum_terima
                            ,(
                             SELECT SUM(aa.vol) AS sudah_terima
                                         FROM gl_transdetail aa 
                                         WHERE gttid = 5 AND gttid_type = 1 AND gttid_sub_type<>'bonus'
                                               AND aa.kode_brg=a.kode_brg AND aa.other_reff_code =a.other_reff_code
                             ) AS sudah_terima
                               , a.vol AS terima, 
                             glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, glt.description, d.name_real
							 , a.gttid_sub_type, e.is_consignee, glt.other_data2 AS ongkir
							 , a.other_subtotal AS disc_all, spbd.ppn AS ppn_persen, spb.term
                      FROM gl_transdetail a
                             LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                             LEFT JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                             LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                             LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                             INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                             INNER JOIN mst_kel_brg e ON (e.kel_brg = b.kel_brg)
                             LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                      WHERE a.gttid = 5 AND a.gttid_type = 1 AND a.gltid = {$id}
		      ORDER BY b.nama_brg ";
            $rs = $base->dbQuery($sql);
			//var_dump($sql);
            $kode_po = $rs->fields['no_po'];
	    $kode_gk = $rs->fields['kode_gk'];
			$grn = $rs->fields['kode_terima'];
			/*
			   $sql_cek_hapus =  "(SELECT a.kode_brg 
                               FROM gl_transdetail a
                               INNER JOIN gl_transdetail b ON(a.gltdid=b.reff_id)
                               INNER JOIN spb_gudang_besar c ON(a.other_reff_code=c.kode_spbgb)
                               WHERE b.vol<0 AND a.other_reff_code='{$kode_po}' AND a.reff_code='{$grn}'
                               LIMIT 1)
                                  UNION ALL
                              (SELECT kode_brg FROM gl_transdetail a
                               WHERE gttid=6 AND other_reff_code='{$kode_po}' LIMIT 1)"; */
            $sql_cek_hapus = "(SELECT a.kode_brg
                               FROM gl_transdetail a
                               INNER JOIN gl_transdetail b ON(a.gltdid=b.reff_id)
                               INNER JOIN spb_gudang_besar c ON(a.other_reff_code=c.kode_spbgb)
                               WHERE b.vol<0 AND a.other_reff_code='{$kode_po}' AND a.reff_code='{$grn}'
                               LIMIT 1)
                                  UNION ALL
                              (SELECT DISTINCT a.kode_brg FROM gl_transdetail a, gl_transdetail b 
				WHERE a.other_reff_code='{$kode_po}' AND a.gttid=6 AND b.other_reff_code='{$kode_po}' 
	  			AND b.gttid=5 AND b.reff_code='{$grn}' AND a.gltdid=b.other_id LIMIT 1)";
            $rs_cek_hapus = $base->dbQuery($sql_cek_hapus);
            $ppn_rp = $rs->fields['ppn_rp'];
            $materai = $rs->fields['materai'];
            $ongkir = $rs->fields['ongkir'];
			$POToP = $rs->fields['term'];
											
		if(is_numeric($POToP)) 
		{
			if($POToP == '0')
				$POToP == 'COD';
			else
				$POToP == $POToP.' Setelah Tukar Faktur';
		}
		else
			$POToP = 'Lain-lain: '.$POToP;


	    if($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4'){
                $display_lain_lain = '';
            }else{
                $display_lain_lain = 'none';
            }

            $tpl->assign(array(
                    'NO_FAKTUR'             => $rs->fields['no_faktur'],
                    'ASAL_PO'			    => ($rs->fields['asal_bayar']=='1')?"selected='selected'":"",
        			'ASAL_TANPA_PO'		    => ($rs->fields['asal_bayar']=='2')?"selected='selected'":"",
        			'ASAL_KONSINYASI_PO'    => ($rs->fields['asal_bayar']=='3')?"selected='selected'":"",
                    'ASAL_KONSINYASI_NONPO' => ($rs->fields['asal_bayar']=='4')?"selected='selected'":"",
        			'VTGL_TERIMA'	 	    => date('d-m-Y',strtotime($rs->fields['tgl_terima'])),
        			'VTGL_JATUH_TEMPO'	    => date('d-m-Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
					'POToP'					=> $POToP,
        			'VTGL_FAKTUR'		    => date('d-m-Y',strtotime($rs->fields['tgl_faktur'])),
                    'NO_PO'                 => $rs->fields['no_po'],
					'VGRN'					=> $grn,
                    'NAMA_SUPPLIER'         => $rs->fields['nama_supp'],
                    'COID'                  => $rs->fields['coid'],
                    'KET'                   => $rs->fields['description'],
                    'VPETUGAS'              => $rs->fields['name_real'],
        			'VCURR_FMT'             => $base->dbGetOne("SELECT fmtcode FROM gl_currency WHERE gcid=".$rs->fields['gcid']),
                    'VCURR'                 => $rs->fields['gcid'],
        			'VCURR_RATE'            => $rs->fields['curr_rate'],
                    'MATERAI'               => $materai,
                    'ONGKIR'               => $ongkir,
                    'PPN_RP'                => $rs->fields['ppn_rp'],
                    'DISABLE'               => "style='display: none;'",
                    'READ_ONLY'             => "readonly='readonly'",
                    'OFF'                   => "disabled=disabled",
                    'SHOWBTN_SAVE'          => "style='display: none;'",
                    'SHOWBTN_PRINT'         => "",
                    'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":"",
                    'VTOKO_LAINLAIN'        => $rs->fields['lain_lain'],
        //            'VDISP_LAIN_LAIN'       => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"":"none",
          	    'VDISP_LAIN_LAIN'       => $display_lain_lain,
	            'VDISABLE_LAIN_LAIN'    => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"readonly=\"readonly\"":""
          
           ));
            $total = 0;
            $total_curr = 0;
            while(!$rs->EOF)
            {   
                if($rs->fields['gttid_sub_type']=='bonus')
                {
                    $beli       = 0;
                    $beli_curr  = 0;
                    $discount   = 0;
                    $discount   = 0;
                    $disc_curr  = 0;
                }
                else
                {
                    //$beli       = ($rs->fields['debet']+$rs->fields['disc_rp'])/$rs->fields['terima'];
                    $beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];
                    $beli_curr  = $beli/$rs->fields['curr_rate'];
                    $discount   = ($rs->fields['disc_rp']/($rs->fields['debet']+$rs->fields['disc_rp']))*100;
                    $discount   = floatval(number_format($discount,2,'.',''));
                    $disc_curr  = $rs->fields['disc_rp']/$rs->fields['curr_rate'];
                    $diss 		= $rs->fields['disc_rp']*$rs->fields['terima'];
                
	                $discount   = $diss/(($diss+$rs->fields['debet'])/100);
	                $disc_curr  = $diss/$rs->fields['curr_rate'];
                }
                
                $total      = $total + $rs->fields['debet'];
                $total_curr = $total_curr + $rs->fields['debet_curr'];
				(!empty($rs->fields['disc_all'])) ? $disc_all	= $rs->fields['disc_all'] : $disc_all = 0;
				(!empty($rs->fields['ppn_persen'])) ? $ppn_persen	= $rs->fields['ppn_persen'] : $ppn_persen = 0;
              
                $tpl->assignDynamic('row',array(
                            'is_bonus'      => $rs->fields['gttid_sub_type'],
                            'coa_inv'       => $rs->fields['coaid'],
                            'kode_brg'      => addslashes($rs->fields['kode_brg']),
                            'nama_brg'      => addslashes($rs->fields['nama_brg']),
                            'expired'       => date('d-m-Y',strtotime($rs->fields['expired_date'])),
                            'jum_po'        => $rs->fields['jum_po']*1,
                            'sudah_terima'  => $rs->fields['sudah_terima']*1,
                            'jum_belum'     => $rs->fields['belum_terima']*1,
                            'jum_terima'    => $rs->fields['terima']*1,
                            'satuan'        => addslashes($rs->fields['kode_satuan']),
                            'beli'          => $beli,
                            'beli_curr'     => $beli_curr,
                            'harga_po'      => $rs->fields['harga_po'],
                            'harga_po_curr' => $rs->fields['harga_po_curr'],
                            'discount'      => floatval(number_format($discount,2,'.','')),
                            'disc_rp'       => $rs->fields['disc_rp'],
                            'disc_curr'     => $disc_curr,
                            'no_batch'      => $rs->fields['no_batch'],
                            'subtotal'      => $rs->fields['debet'],
                            'subtotal_curr' => $rs->fields['debet_curr']
                ));
                $tpl->parseConcatDynamic('row');
				$rs->movenext();
            }
			$total_curr = $total_curr - $disc_all;
            //$ppn_persen = ($ppn_rp /$total) * 100;
            $tot_after_ppn = $total+$ppn_rp- $disc_all+$materai+$ongkir;

            $tpl->assign(array(
                'VTOTAL_ALL'      => $total,
                'VTOTAL_ALL_CURR' => $total_curr,
				'PPN_PERSEN'      => $ppn_persen,
                'VTOT_AFTER_PPN'  => $tot_after_ppn,
                'VDISKON_FINAL'   => $disc_all,
            ));
        }
        else
        {
            $tpl->assign('row','');
        }

	$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
			
		if($_SESSION['userdata']->is_admin == 't')
		{
			$sql_where = " AND 1=1 ";
		}
		else
		{
			$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
			$usergudang = @implode(",",unserialize($usergudang));
			$sql_where = " AND kode_otoritas_d IN (".$usergudang.")";
		}
		
		// gudang penerima
		$sql_cb = "SELECT otoritas_d, kode_otoritas_d 
					FROM mst_otoritas_d 
					WHERE is_show IS TRUE $sql_where 
					ORDER BY otoritas_d";
		$rs_cb = $base->dbquery($sql_cb);

		$cmbgudang = $rs_cb->getmenu2('kode_gk',$kode_gk,true,false,0,'class="textbox" id="kode_gk"');	
		
		$tpl->assign(array(
			'Gudang Penerima'		=> $base->getLang('Gudang Penerima'),
			'CMBGUDANGTERIMA'		=> $cmbgudang,
		));
        
		$this->tpl = $tpl;
	} /*}}}*/
    
    function sub_delete_penerimaan($base) /*{{{*/
    {
	
        $gltid   = $this->get_var('gltid');
        $kode_po = $this->get_var('kode_po');
		$grn	 = $this->get_var('grn');
        $is_log  = $this->get_var('is_log');
        $pid     = $_SESSION['userdata']->pid;
        $petugas = $_SESSION['userdata']->real_name;
        
//			$base->db->debug=true;
        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
        $base->dbquery($this->lock_sql);
        
        if($gltid != '')
        {
		
		$sql_fa_cek		= "SELECT gltid FROM gl_fixed_asset WHERE gltid =".$gltid." AND gfastatus = '4'";
        $rsfa			= $base->dbGetOne($sql_fa_cek);
			if ($rsfa != ""){
			die( "
				<script>
					alert('Barang sudah di approve (Fixed Asset), penerimaan barang tidak dapat di cancel');
                    location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid&is_log=$is_log');   
				</script>			
			");			
			}else {
			$ok		= $base->dbQuery("DELETE FROM gl_fixed_asset WHERE gltid = $gltid");
			
			}
		

            $sql = "(SELECT a.kode_brg 
                     FROM gl_transdetail a
                     INNER JOIN gl_transdetail b ON(a.gltdid=b.reff_id)
                     INNER JOIN spb_gudang_besar c ON(a.other_reff_code=c.kode_spbgb)
                     WHERE b.vol<0 AND a.other_reff_code='{$kode_po}' AND a.reff_code='{$grn}'
                     LIMIT 1)
                         UNION ALL
                    (SELECT kode_brg FROM gl_transdetail a
                     WHERE gttid=6 AND other_reff_code='{$kode_po}' LIMIT 1)";
            $rs = $base->dbquery($sql);
            
            
            if($rs->EOF)
            {
                $ok  = $base->dbquery("SELECT reverse_journal_by_gltid($gltid)");
                
                if(eregi('XPO',$kode_po)) //jika barang yg diterima tanpa PO maka hapus data pada spb_gudang_besar/ biar Ga dianggap PO
                {
                    $po_id       = $base->dbGetOne("SELECT po_id FROM spb_gudang_besar WHERE kode_spbgb='{$kode_po}'"); 
                    $revno_old   = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
                    $kode_po     = $base->dbGetOne("SELECT SUBSTRING(kode_spbgb,1,19) FROM spb_gudang_besar WHERE po_id={$po_id}"); //jika fungsi get_next_spbgb() diubah, yang ini jgn lupa diubah jg
                    $revno       = $revno_old+1;
                    
                    $kode_po = $kode_po.'-CNL'.$revno;
                    $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup SELECT * FROM spb_gudang_besar WHERE po_id=$po_id");
                
                    if($ok)
                        $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup SELECT * FROM spb_gudang_besar_d WHERE po_id=$po_id");
                    
                    if($ok)
                        $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup SET kode_spbgb='{$kode_po}', keterangan='{$keterangan}', petugas_peminta='$petugas', modify_time=now(), create_time=now(), create_id=$pid, modify_id=$pid WHERE po_id=$po_id AND revno=$revno_old");
                    
            
                    if($ok)
                        $ok = $base->dbQuery("DELETE FROM spb_gudang_besar_d WHERE po_id=$po_id");
                    
                    if($ok)
                        $ok = $base->dbQuery("DELETE FROM spb_gudang_besar WHERE po_id=$po_id");
                
                }
				
				if ($base->db->debug){
				
				$base->db->rollbackTrans();
				die();
				}

				                
                if($ok)
                {
                    $base->db->commitTrans();
                    //$base->db->rollbackTrans();
                    echo '<script language="javascript">
    							alert("Data penerimaan berhasil dihapus !!!");
    							window.location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'&'.MYSID.'\');
    					  </script>';
                }
                else
                {
                    $base->db->rollbackTrans();
                    echo"Proses hapus data penerimaan GAGAL !!!";
                    echo "<script language='javascript'>
                              window.alert('Proses hapus data penerimaan GAGAL !!!');
                              location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid&is_log=$is_log');   
                          </script>";
                }
            }  
            else 
            {
                $base->db->rollbackTrans();
                echo"Proses hapus data penerimaan ditolak !!!\t\nNote : Item yang diterima telah digunakan";
                    echo "<script language='javascript'>
                          window.alert('Proses hapus data penerimaan ditolak !!!\\t\\nNote : Item yang diterima telah digunakan');
                          location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid');
                          
                  </script>";
            }      
                    
        }
    
    $this->tpl = $tpl;
    } /*}}}*/


	function _action_update($base){/*{{{*/
		//$base->db->debug=true;
		$kode_penerimaan=$this->get_var('kode_penerimaan');
		$cara_bayar=$this->get_var('cara_bayar');
		$tgl_terima=$this->get_var('tgl_terima');
		$tgl_jatuh_tempo=$this->get_var('tgl_jatuh_tempo');
		$no_faktur=$this->get_var('no_faktur');
		$asal_bayar=$this->get_var('asal_bayar');
		$tgl_faktur=$this->get_var('tgl_faktur');
		$no_po=$this->get_var('no_po');
		$petugas=$this->get_var('petugas');
		$nama_supplier=$this->get_var('nama_supplier');
		$coid=$this->get_var('coid');
		$ket=$this->get_var('ket');
		$materai=$this->get_var('materai');
		$ppn=($this->get_var('ppn_persen')>0)?$this->get_var('ppn_persen'):$this->get_var('ppn_rp');
		$id=$this->get_var('id');
		$base->db->beginTrans();
		$sql="UPDATE gl_trans SET description='".$ket."' ,modify_id='".$_SESSION['userdata']->pid."',
			trans_date='".$tgl_terima."',coid='".$coid."' ,reff_code='".$kode_penerimaan."' ,reff_name='".$no_po."',
			other_value='".$ppn."',other_data='".$materai."',other_id='".$asal_bayar."',is_posted=FALSE, other_code='$no_faktur'
			WHERE gltid='".$id."'";
		$ok=$base->dbQuery($sql);
		$total=0;
		if($ok){
			$sql="delete from gl_transdetail where gltid='".$id."'";
			$ok=$base->dbQuery($sql);
		}
		if($ok){
			$id_brg=$this->get_var('id_brg');
			foreach($id_brg as $x => $barang){
				echo "$x";
				$coa_inv=$this->get_var('coa_inv'.$x);
				$terima=$this->get_var('terima'.$x);
				$satuan=$this->get_var('satuan'.$x);
				$sub_total=$this->get_var('sub_total'.$x);
				$nama_brg=$this->get_var('nama_brg'.$x);
				$rupiah=$this->get_var('rupiah'.$x);
				$beli=$this->get_var('beli'.$x);
				$dd=$this->get_var('dd'.$x);
				$mm=$this->get_var('mm'.$x);
				$yyyy=$this->get_var('yyyy'.$x);
				$exp_date=$dd.'-'.$mm.'-'.$yyyy;
				$total=$total+$sub_total;
				$gltdid=$base->dbGetOne("select max(gltdid) from gl_transdetail")+1;
				$sql="INSERT INTO gl_transdetail 
					(gltdid,gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr ,detailnote ,modify_id,create_id ,trans_date ,gcid ,kode_brg ,
					kode_gk ,coid ,gttid_type ,other_date ,other_code ,reff_code ,reff_date ,other_reff_code,other_id,other_value) 
					VALUES 
					('".$gltdid."',$id,5 ,'".$coa_inv."' ,'".$terima."' ,'".$satuan."' ,'".$sub_total."' ,'".$sub_total."' 
					,'GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$barang." ".$nama_brg." ".$terima." ".$satuan." @".$beli."' ,'".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."' , '".$tgl_terima."' ,1 ,'".$barang."' ,
					1,'".$coid."' ,1 ,'".$tgl_faktur."' ,'".$no_faktur."' ,'".$kode_penerimaan."' ,'".$exp_date."' ,'".$no_po."','".$asal_bayar."','".$rupiah."')";
				$ok=$base->dbQuery($sql);
				if(!$ok) {
					$ok=false;
					break;
				}
			}
		}
		if($ok){
			$coaid=$base->dbGetOne("select coaid from gl_coa where default_account='V_LIABILITY_ACCT'");
			$sql="INSERT INTO gl_transdetail (gltdid,gltid,gttid ,coaid ,credit ,credit_curr ,detailnote ,modify_id,create_id ,trans_date ,gcid ,
				coid ,gttid_type ,other_date ,other_code ,reff_code ,other_reff_code,other_id) 
				VALUES ('".($gltdid+1)."',$id,5 , '".$coaid."' ,
				'".$total."' ,'".$total."' ,'GRN PO#".$no_po." FAKTUR#".$no_faktur."' ,'".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."' , '".$tgl_terima."' ,1 
				,'".$coid."' ,0 ,'".$tgl_faktur."','".$no_faktur."' ,'".$kode_penerimaan."' ,'".$no_po."','".$asal_bayar."')";
			$ok=$base->dbQuery($sql);
		}
		
		if($ok){
			$sql="Update gl_trans SET is_posted=TRUE WHERE gltid=$id";
			$ok=$base->dbQuery($sql);
		}
		if($ok){
			$base->db->commitTrans();
			echo "<script language='javascript'>window.alert('Data Berhasil Disimpan...');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes');</script>";
		}
		else{
			$base->db->rollBackTrans();
			echo "<script language='javascript'>window.alert('Data Gagal Disimpan Silahkan Hubungi pihak Admin...');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes');</script>";
		}
	}/*}}}*/
	
	function _action_insert($base) /*{{{*/
    {
        loadclass('dateparse');
        //$base->db->debug = true;
        unset($_SESSION['listBarang']);
        unset($_SESSION['dataPenerimaan']);
                
        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
        $base->dbquery($this->lock_sql);
        $ok=true;
        
		$kode_penerimaan = $this->get_var('kode_penerimaan');
		$cara_bayar      = $this->get_var('cara_bayar');
		$tgl_terima      = $this->get_var('tgl_terima');
		if (dateparse::iddate2unixtime($tgl_terima) == dateparse::iddate2unixtime(date('d-m-Y')))
		{
		  $tgl_terima = date('Y-m-d H:i:s');
		}
		
		$tgl_jatuh_tempo = $this->get_var('tgl_jatuh_tempo');
		$no_faktur       = $this->get_var('no_faktur');
		$asal_bayar      = $this->get_var('asal_bayar');
		$tgl_faktur      = $this->get_var('tgl_faktur');
		$no_po           = ($this->get_var('asal_bayar')=='2')?$base->dbGetOne("SELECT get_next_kodespbgb('TANPAPO')"): $this->get_var('no_po');
		$petugas         = $this->get_var('petugas');
		$nama_supplier   = $this->get_var('nama_supplier');
		$coid            = trim($this->get_var('coid'));
		$ket             = $this->get_var('ket');
        $gcid            = $this->get_var('gcid');
        $curr_rate       = $this->get_var('curr_rate');
		$materai         = ($this->get_var('materai')=='')?0:$this->get_var('materai');
        $curr_fmt        = $this->get_var('curr');
		$id_brg          = $this->get_var('id_brg');
		if(empty($id_brg)) echo '<script language="javascript">
									alert(\''.$base->getLang('Tidak ada barang yang dipilih !').'\');
									window.location.replace(\'?mod=farmasi_add_penerimaan_obat_alkes&act=1&'.MYSID.'\');
								</script>';
        
        		
		// apabila ppn dengan persen maka * dengan total/unbilled
		$tot = 0;
        $total_curr  = 0; 
        $total_curr2 = 0;
        $listBarang= array();
		foreach($id_brg as $k => $v)
		{
			$sub_total=$this->get_var('sub_total'.$k);
			$tot += $sub_total;
            $total_curr += $this->get_var('sub_total_curr'.$k)+$this->get_var('disc_curr'.$k);
            $total_curr2 += $this->get_var('sub_total_curr'.$k);
            $listBarang[$v]['id_brg']       = $v;
            $listBarang[$v]['banyak']       = $listBarang[$v]['banyak']+$this->get_var('terima'.$k);
            $listBarang[$v]['kode_satuan']  = trim($this->get_var('satuan'.$k));
            $listBarang[$v]['subtot']       = $listBarang[$v]['subtot']+($this->get_var('sub_total'.$k)+($this->get_var('rupiah'.$k)*$this->get_var('terima'.$k)));
            $listBarang[$v]['harga_satuan'] = $this->get_var('beli'.$k);
            $listBarang[$v]['harga_awal']   = $this->get_var('beli'.$k);
		}
        
		if($this->get_var('ppn_persen')>0)
		{
			$ppn_persen = $this->get_var('ppn_persen',0);
			$ppn        = (($ppn_persen/100) * $tot);
            $ppn_curr   = (($ppn_persen/100) * $total_curr2);
		}
		else
		{
			$ppn = $this->get_var('ppn_rp',0);
            $ppn_curr = $this->get_var('ppn_curr',0);
		}
    	
        #CEK APABILA TANPA PO MAKA TOTAL HARGA PENERIMAAN TIDAK BOLEH BESAR DARI HARGA BATAS MAKSIMUM
		if($asal_bayar==2) {
			$sqC = "SELECT g.setup_value FROM global_setup g WHERE g.setup_name='max_receipt_item_price'";
			$batas_harga_maksimum = $base->dbGetOne($sqC);
            $total = $tot+$ppn;
			if($total > $batas_harga_maksimum) {
                $ok=false;
                $this->Q['btn_submit'] = '';
                $this->P['btn_submit'] = '';
                $this->Q['gagal'] = true;
				echo '<script language="javascript">
					        alert(\''.$base->getLang('Total harga penerimaan barang tanpa PO tidak boleh melebihi dari batas maksimum harga: '.$this->format_money2($base,$batas_harga_maksimum).' !!!').'\');
				      </script>';
                echo "<font color=red>Total harga penerimaan barang tanpa PO tidak boleh melebihi dari batas maksimum harga: $this->format_money2($base,$batas_harga_maksimum) !!!</font>\n";

                return $this->sub_farmasi_add_penerimaan_obat_alkes($base);
			}
            
            //Jika Penerimaan dimungkinkan Tanpa PO maka Buat PO Bayangan, data disesuaikan dengan data penerimaan
            
    		$record['kode_spbgb']       = $no_po;
    		$record['kode_gk']          = 1; //Gudang Pharmacy
    		$record['po_id']            = $base->dbGetOne("select nextval('spb_gudang_besar_po_id_seq')");
    		$record['petugas_peminta']  = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
    		$record['create_id']        = $record['modify_id'] = $_SESSION['userdata']->pid;
    		$record['tgl_spbgb']        = date('Y-m-d');
    		$record['keterangan']       = 'Penerimaan Barang Tanpa PO';
    		$record['kode_supp']        = $coid;
    		$record['request_ddate']    = date('Y-m-d');
    		$record['vendor_invoice']   = '';
    		$record['vendor_quotation'] = '';
    		$record['projectcode']      = '';
    		$record['term']             = '';
    		$record['ppn']              = $ppn;
    		$record['totalall']         = $tot;
    		$record['keterangan_pr']    = 'Penerimaan Barang Tanpa PO';
            
            $sql = "SELECT * FROM spb_gudang_besar WHERE 1=2";
            $rs  = $base->dbquery($sql);
            $sql = "SELECT * FROM spb_gudang_besar_d WHERE 1=2";
            $rss = $base->dbquery($sql);
            
            $sql  = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            foreach($listBarang as $k => $v)
		    {
                if (!$ok) break;

                $kode_spbgb_d = $base->dbGetOne("select nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
                $po_id    	  = $record['po_id'];
                $kode_brg     = $v['id_brg'];
                $banyak       = $v['banyak'];
				$kode_satuan  = $v['kode_satuan'];
				$subtot       = $v['subtot'];
                $harga_satuan = $v['harga_satuan'];
                $harga_awal   = $v['harga_awal'];
            
                $sql="INSERT INTO spb_gudang_besar_d 
					     (kode_spbgb_d, po_id, kode_brg, banyak, kode_satuan, subtot, harga_satuan, harga_awal) 
				 	          VALUES 
					     ($kode_spbgb_d,$po_id,'$kode_brg',$banyak,'$kode_satuan',$subtot,$harga_satuan,$harga_awal)";		                
                $ok=$base->dbQuery($sql);
            }
 		}
        
        $list = array();
        $list['kode_penerimaan'] = $kode_penerimaan;
        $list['cara_bayar']      = "Kredit";
        $list['tgl_terima']      = $tgl_terima;
        $list['tgl_jatuh_tempo'] = $tgl_jatuh_tempo;
        $list['no_faktur']       = $no_faktur;
        $list['asal_barang']     = ($asal_bayar=='1')?"PO":"Supplier";;
        $list['tgl_faktur']      = $tgl_faktur;
        $list['no_po']           = $no_po;
        $list['nama_supp']       = $nama_supplier;
        $list['penerima']        = $petugas;
        $list['keterangan']      = $ket;
        $list['materai']         = $materai;
        $list['total']           = $tot;
        $list['total_curr']      = $total_curr;
        $list['ppnrp']           = $ppn;
        $list['ppn_curr']        = $ppn_curr;
        $list['curr_fmt']        = $curr_fmt;
        
        $_SESSION['dataPenerimaan'][] = $list;
        				
		$sql="INSERT INTO gl_trans(gttid, description, modify_id, create_id, trans_date, other_date, reff_date, 
                                  gcid, curr_rate, is_posted, kode_gk, coid, reff_name, other_value,other_data,other_id,other_code) 
		                  VALUES 
                                  (5,'".$ket."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$tgl_terima."','".$tgl_faktur."','".$tgl_jatuh_tempo."',".$gcid.",".$curr_rate.",FALSE,1,".$coid.",'".$no_po."',".$ppn.",".$materai.",".$asal_bayar.",'$no_faktur')";
        if($ok)
		  $ok=$base->dbQuery($sql);
        
        $gltid =$base->dbGetOne("SELECT currval('gl_trans_gltid_seq')"); //tuk print penerimaan
        
		$total=0;
		$tot_terima = 0;
		if($ok)
		{
			$rec = array();
			foreach($id_brg as $k => $v)
			{
				$terima = $this->get_var('terima'.$k);
				$pesan = $this->get_var('pesan'.$k);
				
				$rec[$v]['terima'] += $terima;
				$rec[$v]['pesan'] = $pesan;				
			}
			
			if (count($rec) > 0)
			{
				foreach($rec as $key => $val)
				{
					if($no_po!="")
					{					
						$sql = "SELECT COALESCE(sum(gl.vol * get_isikecil(gl.kode_brg,
												spbd.kode_satuan)),0) as vol_terima,MAX(spbd.banyak * get_isikecil(gl.kode_brg,
												spbd.kode_satuan)) AS banyak
								FROM spb_gudang_besar spb
										 JOIN mst_supplier b ON (spb.kode_supp = b.kode_supp)
										 JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id)
										 JOIN mst_barang d ON (d.kode_brg = spbd.kode_brg)
										 JOIN mst_kel_brg c ON (c.kel_brg = d.kel_brg)
										 LEFT JOIN gl_transdetail gl ON (gl.gttid = 5 AND spbd.kode_brg =
											gl.kode_brg AND spb.kode_spbgb = gl.other_reff_code AND gl.kode_brg IS NOT
											 NULL AND gl.kode_gk IS NOT NULL AND gl.vol IS NOT NULL AND gl.reff_date
												IS NOT NULL AND gl.kode_satuan IS NOT NULL AND gl.other_reff_code IS NOT
												 NULL)
								WHERE gl.other_reff_code='$no_po' AND gl.kode_brg='$key'
								--GROUP BY gl.kode_brg";
								//echo "<pre>$sql</pre>";
							$rs2=$base->dbQuery($sql);

							$sisa_pesan = $val['pesan'] - $rs2->fields['vol_terima'] - $val['terima'];
							if(($sisa_pesan<0) AND $this->get_var('asal_bayar')!=2)
							{
							    $ok=false;
                                $this->Q['btn_submit'] = '';
                                $this->P['btn_submit'] = '';
                                $this->Q['gagal'] = true;
								echo '<script language="javascript">
									alert(\''.$base->getLang('Penerimaan Tidak Boleh Lebih Dari Pemesanan..!').'\');
								</script>';
                                echo "<font color=red>Penerimaan Tidak Boleh Lebih Dari Pemesanan !!!</font>\n";
      
                                return $this->sub_farmasi_add_penerimaan_obat_alkes($base);
							}
														
					}
				}
			}
			$data = array();
			$i=1;
            $total = 0;
            $total_curr = 0;
            
            foreach($id_brg as $i => $v)
		    {
			//for($i=1;$i<=count($id_brg);$i++)
			//{
				$barang         = $id_brg[$i];
				$coa_inv        = $this->get_var('coa_inv'.$i);
				$terima         = $this->get_var('terima'.$i);
				$pesan          = $this->get_var('pesan'.$i);
				$satuan         = trim($this->get_var('satuan'.$i));
				$sub_total      = $this->get_var('sub_total'.$i);
                $sub_total_curr = $this->get_var('sub_total_curr'.$i);
				$nama_brg       = $this->get_var('nama_brg'.$i);
				$rupiah         = ($this->get_var('rupiah'.$i)=='')?0:$this->get_var('rupiah'.$i);
				$beli           = $this->get_var('beli'.$i);
				$no_batch       = $this->get_var('no_batch'.$i);
				/*$dd             = $this->get_var('dd'.$i);
				$mm             = $this->get_var('mm'.$i);
				$yyyy           = $this->get_var('yyyy'.$i);
				$exp_date       = $dd.'-'.$mm.'-'.$yyyy;*/
				
				$exp_date = $this->get_var('date'.$i);
				
				$total          = $total+$sub_total;	
                $total_curr     = $total_curr+$sub_total_curr;
                
                $data['nama_brg']       = $this->get_var('nama_brg'.$i);
                $data['banyak_terima']  = $this->get_var('terima'.$i);
				$data['satuan']         = trim($this->get_var('satuan'.$i));
                $data['harga_beli']     = $this->get_var('beli'.$i);
                $data['harga_beli_curr']= $this->get_var('beli_curr'.$i);
                $data['diskon']         = $this->get_var('persen'.$i);
                $data['diskonrp']       = ($this->get_var('rupiah'.$i)=='')?0:$this->get_var('rupiah'.$i);
                $data['diskon_curr']    = ($this->get_var('disc_curr'.$i)=='')?0:$this->get_var('disc_curr'.$i);;
                //$data['sub_total']      = $this->get_var('sub_total'.$i)+($this->get_var('rupiah'.$i)*$this->get_var('terima'.$i));
                $data['sub_total']      = $this->get_var('sub_total'.$i);
                $data['sub_total_curr'] = $this->get_var('sub_total_curr'.$i)+$this->get_var('disc_curr'.$i);
                
				$sql="INSERT INTO gl_transdetail 
					(gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,kode_brg ,
					kode_gk ,coid ,gttid_type ,other_date ,other_code ,reff_code ,reff_date ,other_reff_code,other_id,other_value,other_text) 
					VALUES 
					(currval('gl_trans_gltid_seq'),5,".$coa_inv.",".$terima.",'".$satuan."',".$sub_total.",".$sub_total_curr.",".$curr_rate.",
                    'GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$barang." ".$nama_brg." ".$terima." ".$satuan." @".$beli."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$tgl_terima."','".$gcid."','".$barang."',
					1,".$coid.",1,'".$tgl_faktur."','".$no_faktur."','".$kode_penerimaan."','".$exp_date."','".$no_po."',".$asal_bayar.",".$rupiah.",'".$no_batch."')";
				
                $_SESSION['listBarang'][] = $data;
                $ok=$base->dbQuery($sql);

				if(!$ok) {
					$ok=false;
					break;
				}
			}
		}
 	
		if($ok)
		{
			$coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
            
			$sql="INSERT INTO gl_transdetail (gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                              modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                              other_date, other_code, reff_code, other_reff_code, other_id) 
				  VALUES (currval('gl_trans_gltid_seq'),5 , ".$coaid.",
				  ".$total." ,".$total_curr." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur."' ,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
				  ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."' ,'".$kode_penerimaan."' ,'".$no_po."',".$asal_bayar.")";
                      
			$ok=$base->dbQuery($sql);
		}

    //debug
    //$base->db->rollBackTrans();exit;
		
		if($ok){
			$sql="UPDATE gl_trans SET is_posted=TRUE WHERE gltid=currval('gl_trans_gltid_seq')";
			$ok=$base->dbQuery($sql);
		}		
		if ($ok){
              $sql = "SELECT currval('gl_trans_gltid_seq')";
        			$base->db->commitTrans();
        			//$base->db->rollBackTrans();
              
              $id = $base->dbGetOne($sql);
                    
              $this->Q['act'] = '2';
              $this->P['act'] = '2';       
              $this->Q['id'] = $id;
              $this->P['id'] = $id;
              
                    echo "<script language='javascript'>
                                  window.alert('Data Berhasil Disimpan...');
                                  if(window.confirm('Print Bukti Penerimaan ?'))
                                      window.open('print.php?mod=print_penerimaan&gltid=$gltid','Window1','menubar=no,,,toolbar=no');
                                  location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&no_po=".$no_po."&id=$id');
                                  
                          </script>";
          
		}
		else{
			$base->db->rollBackTrans();

            $this->Q['btn_submit'] = '';
            $this->P['btn_submit'] = '';
            $this->Q['gagal'] = true;
			echo "<script language='javascript'>window.alert('Data Gagal Disimpan.');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&".MYSID."')</script>";
      
            //return $this->sub_farmasi_add_penerimaan_obat_alkes($base);
		}
	}/*}}}*/
    
    function _action_insert_rev_olds($base, $is_log) /*{{{*/
    {
        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
        $base->dbquery($this->lock_sql);
        #$base->db->debug = true;
        
        $no_faktur       = $this->get_var('no_faktur');
        $tgl_terima      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_terima').' '.date('H:i:s')));
        $tgl_faktur      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_faktur').' '.date('H:i:s')));
        $tgl_jatuh_tempo = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_jatuh_tempo').' '.date('H:i:s')));
        $asal_bayar      = $this->get_var('asal_bayar');
        $no_po           = (($asal_bayar=='2')OR($asal_bayar=='4'))?$base->dbGetOne("SELECT get_next_kodespbgb('TANPAPO','now()')"): $this->get_var('no_po');
        $coid            = $this->get_var('coid');
        $kode_supp       = $this->get_var('kode_supp');
        $pid             = $_SESSION['userdata']->pid;
        $keterangan      = $this->get_var('ket');
        $ppn             = $this->get_var('ppn_persen',0);
        $ppn_rp          = $this->get_var('ppn_rp',0);
        $totalall        = $this->get_var('totalall');
        $totalall_curr   = $this->get_var('totalall_curr');
        $gcid            = $this->get_var('gcid',1);
        $curr_rate       = $this->get_var('curr_rate',1);
        $curr            = $this->get_var('curr','Rp');
        $materai         = $this->get_var('materai',0);
        
        $bonus_item      = $this->get_var('bonus_item');
        $coa_inv         = $this->get_var('coa_inv');
        $no_batch        = $this->get_var('no_batch');
        $expired_date    = $this->get_var('expired'); 
        $kode_brg        = $this->get_var('kode_brg');
        $nama_brg        = $this->get_var('nama_brg');
        $kode_satuan     = $this->get_var('satuan');
        $jumlah          = $this->get_var('jum_terima');
        $harga           = $this->get_var('beli_rp');
        $harga_curr      = $this->get_var('beli_curr');
        $discount        = $this->get_var('discount');
        $disc_rp         = $this->get_var('disc_rp');
        $disc_curr       = $this->get_var('disc_curr');
        $subtotal        = $this->get_var('subtotal_rp');
        $subtotal_curr   = $this->get_var('subtotal_curr');
        $ok              = true;
        
        /*Penerimaan tanpa PO */
        if(($asal_bayar=='2') OR ($asal_bayar=='4'))
        {
            $record['kode_spbgb']       = $no_po;
        	$record['kode_gk']          = 1; 
        	$record['po_id']            = $base->dbGetOne("select nextval('spb_gudang_besar_po_id_seq')");
        	$record['petugas_peminta']  = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
        	$record['create_id']        = $record['modify_id'] = $pid;
        	$record['tgl_spbgb']        = date('Y-m-d H:i:s');
        	$record['keterangan']       = 'Penerimaan Barang Tanpa PO';
        	$record['kode_supp']        = $kode_supp;
        	$record['request_ddate']    = date('Y-m-d H:i:s');
        	$record['vendor_invoice']   = '';
        	$record['vendor_quotation'] = '';
        	$record['projectcode']      = '';
        	$record['term']             = '';
        	$record['ppn']              = $ppn_rp;
            $record['gcid']             = $gcid;
            $record['curr_rate']        = $curr_rate;
        	$record['totalall']         = $totalall;
        	$record['keterangan_pr']    = 'Penerimaan Barang Tanpa PO';
            
            $sql = "SELECT * FROM spb_gudang_besar WHERE 1=2";
            $rs  = $base->dbquery($sql);
            $sql = "SELECT * FROM spb_gudang_besar_d WHERE 1=2";
            $rss = $base->dbquery($sql);
            
            $sql  = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            
            $listBarang= array();
    		foreach($kode_brg as $id => $v)
    		{
                $listBarang[$v]['kode_brg']     = $kode_brg[$id];
                $listBarang[$v]['banyak']       = $listBarang[$v]['banyak']+$jumlah[$id];
                $listBarang[$v]['kode_satuan']  = $kode_satuan[$id];
                $listBarang[$v]['subtot']       = $listBarang[$v]['subtot']+$subtotal[$id];
                $listBarang[$v]['harga']        = $harga[$id]; //harga_satuan, harga_satuan_curr, harga_awal sama semua tuk penerimaan Tanpa PO
                $listBarang[$v]['discount']     = ($discount[$id]=='')?0:$discount[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
                $listBarang[$v]['discount_rp']  = ($$disc_rp[$id]=='')?0:$$disc_rp[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
    		}
            
            foreach($listBarang as $id => $value)
            {
                if (!$ok) break;
        
                $kode_spbgb_d = $base->dbGetOne("select nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
                $po_id    	  = $record['po_id'];
            
                $sql="INSERT INTO spb_gudang_besar_d 
        			     (kode_spbgb_d, po_id, kode_brg, banyak, kode_satuan, subtot, harga_satuan, harga_satuan_curr, harga_awal, discount, discount_rp, ppn, ppnrp, gcid, curr_rate) 
  		 	              VALUES 
        			     (".$kode_spbgb_d.",".$po_id.",'".$listBarang[$id]['kode_brg']."',".$listBarang[$id]['banyak'].",'".$listBarang[$id]['kode_satuan']."',".$listBarang[$id]['subtot'].",".$listBarang[$id]['harga'].",".$listBarang[$id]['harga'].",".$listBarang[$id]['harga'].",".$listBarang[$id]['discount'].",".$listBarang[$id]['discount_rp'].",".$ppn.",".$ppn_rp.",1,1)";		                
                $ok=$base->dbQuery($sql);
            }
        }
		
        $sql="INSERT INTO gl_trans(gttid, description, modify_id, create_id, trans_date, other_date, reff_date, 
                                  gcid, curr_rate, is_posted, kode_gk, coid, reff_name, other_value,other_data,other_id,other_code) 
		                          VALUES 
                                  (5,'".$keterangan."',".$pid.",".$pid.",'".$tgl_terima."','".$tgl_faktur."','".$tgl_jatuh_tempo."',".$gcid.",".$curr_rate.",FALSE,1,".$coid.",'".$no_po."',".$ppn_rp.",".$materai.",".$asal_bayar.",'".$no_faktur."')";
        if($ok)
		  $ok=$base->dbQuery($sql);
        
        $gltid =$base->dbGetOne("SELECT currval('gl_trans_gltid_seq')");
        $tot_credit = 0; 
        $tot_credit_curr = 0;
        foreach($kode_brg as $id => $value)
        {
			if(!$ok) break;
            
            $sql="INSERT INTO gl_transdetail 
    					(gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,kode_brg ,
    					kode_gk ,coid ,gttid_type ,other_date ,other_code ,reff_date ,other_reff_code,other_id,other_value,other_text, gttid_sub_type) 
    					VALUES 
    					(".$gltid.",5,".$coa_inv[$id].",".$jumlah[$id].",'".$kode_satuan[$id]."',".$subtotal[$id].",".$subtotal_curr[$id].",".$curr_rate.",
                        'GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$kode_brg[$id]." ".$nama_brg[$id]." ".$jumlah[$id]." ".$kode_satuan[$id]." @ ".$curr." ".$harga_curr[$id]."',".$pid.",".$pid.",'".$tgl_terima."','".$gcid."','".$kode_brg[$id]."',
    					1,".$coid.",1,'".$tgl_faktur."','".$no_faktur."','".$expired_date[$id]."','".$no_po."',".$asal_bayar.",".$disc_rp[$id].",'".$no_batch[$id]."','".$bonus_item[$id]."')";
            $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$id];
            $tot_credit = $tot_credit + $subtotal[$id];
            $ok=$base->dbQuery($sql);
        }
        
        if($ok)
		{
		    $is_tunai = $base->dbGetOne("SELECT is_tunai FROM mst_supplier WHERE coid='$coid'");
            
            if($is_tunai=='t')
                $coaid= $base->dbGetOne("SELECT coaid_ap FROM mst_supplier WHERE coid='$coid'");
            else
			    $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
            
			$sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                             modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                             other_date, other_code, other_reff_code, other_id) 
				  VALUES (".$gltid.",5 , ".$coaid.",
				  ".$tot_credit." ,".$tot_credit_curr." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur."' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
				  ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.")";
                      
			$ok=$base->dbQuery($sql);
		}

		if($ok)
        {
			$sql="UPDATE gl_trans SET is_posted=TRUE WHERE gltid=".$gltid;
			$ok=$base->dbQuery($sql);
		}
        
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          if(window.confirm('Print Bukti Penerimaan ?'))
                              window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid','Window1','menubar=no,,,toolbar=no');
                          location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log={$is_log}');                                  
                  </script>";
            $this->Q['act'] = '2';
            $this->Q['id']  = $gltid;
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...');                          
                  </script>";
            $this->Q['gagal'] = true;
        }
        
	}/*}}}*/
	
	
    function _action_insert_rev($base, $is_log) /*{{{*/
    {
        // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
        $base->dbquery($this->lock_sql);
        #$base->db->debug = true;
        
        $no_faktur       = $this->get_var('no_faktur');
        $tgl_terima      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_terima').' '.date('H:i:s')));
        $tgl_faktur      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_faktur').' '.date('H:i:s')));
        $tgl_jatuh_tempo = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_jatuh_tempo').' '.date('H:i:s')));
        $asal_bayar      = $this->get_var('asal_bayar');
        $no_po           = (($asal_bayar=='2')OR($asal_bayar=='4'))?$base->dbGetOne("SELECT get_next_kodespbgb('TANPAPO','now()')"): $this->get_var('no_po');
        $coid            = $this->get_var('coid');
        $kode_supp       = $this->get_var('kode_supp');
        $pid             = $_SESSION['userdata']->pid;
        $keterangan      = $this->get_var('ket');
        $ppn             = $this->get_var('ppn_persen',0);
        $ppn_rp          = $this->get_var('ppn_rp',0);
        $diskon_final    = $this->get_var('diskon_final',0);
        $totalall        = $this->get_var('totalall');
        $totalall_curr   = $this->get_var('totalall_curr');
        $gcid            = $this->get_var('gcid',1);
        $curr_rate       = $this->get_var('curr_rate',1);
        $curr            = $this->get_var('curr','Rp');
        $materai         = $this->get_var('materai',0);
        $ongkir         = $this->get_var('ongkir',0);
        
        $bonus_item      = $this->get_var('bonus_item');
        $coa_inv         = $this->get_var('coa_inv');
        $is_fixed_asset  = $this->get_var('is_fixed_asset');
        $is_service      = $this->get_var('is_service');
        $kel_brg         = $this->get_var('kel_brg');
        $no_batch        = $this->get_var('no_batch');
        $expired_date    = $this->get_var('expired'); 
        $kode_brg        = $this->get_var('kode_brg');
        $nama_brg        = $this->get_var('nama_brg');
        $kode_satuan     = $this->get_var('satuan');
        $jumlah          = $this->get_var('jum_terima');
        $harga           = $this->get_var('beli_rp');
        $harga_curr      = $this->get_var('beli_curr');
        $discount        = $this->get_var('discount');
        $disc_rp         = $this->get_var('disc_rp');
        $disc_curr       = $this->get_var('disc_curr');
        $subtotal        = $this->get_var('subtotal_rp');
        $subtotal_curr   = $this->get_var('subtotal_curr');
        #$kode_gk         = ($is_log=='t')?2:1; //1 gudang utama farmasi; 2gudang utama logistik

		$kode_gk         = $this->get_var('kode_gk');
        $modify_time_po  = $this->get_var('modify_time_po');
        $ok              = true;
    	$lain_lain       = $this->get_var('toko_lain_lain');
		$lokasi           = $this->get_var('lokasi');//add cv
	    
        /*Penerimaan tanpa PO */
        if(($asal_bayar=='2') OR ($asal_bayar=='4'))
        {
		$record['kode_spbgb']       = $no_po;
        	$record['kode_gk']          = 1; 
        	$record['po_id']            = $base->dbGetOne("select nextval('spb_gudang_besar_po_id_seq')");
        	$record['petugas_peminta']  = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
        	$record['create_id']        = $record['modify_id'] = $pid;
        	$record['tgl_spbgb']        = date('Y-m-d H:i:s');
        	$record['keterangan']       = 'Penerimaan Barang Tanpa PO';
        	$record['kode_supp']        = $kode_supp;
        	$record['request_ddate']    = date('Y-m-d H:i:s');
        	$record['vendor_invoice']   = '';
        	$record['vendor_quotation'] = '';
        	$record['projectcode']      = '';
        	$record['term']             = '';
        	$record['ppn']              = $ppn_rp;
            $record['gcid']             = $gcid;
            $record['curr_rate']        = $curr_rate;
        	$record['totalall']         = $totalall;
        	$record['keterangan_pr']    = 'Penerimaan Barang Tanpa PO';
            $record['lain_lain']        = $lain_lain;
            $sql = "SELECT * FROM spb_gudang_besar WHERE 1=2";
            $rs  = $base->dbquery($sql);
            $sql = "SELECT * FROM spb_gudang_besar_d WHERE 1=2";
            $rss = $base->dbquery($sql);
            
            $sql  = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            
            $listBarang= array();
    		foreach($kode_brg as $id => $v)
    		{
				$disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
                $listBarang[$v]['kode_brg']     = $kode_brg[$id];
                $listBarang[$v]['banyak']       = $listBarang[$v]['banyak']+$jumlah[$id];
                $listBarang[$v]['kode_satuan']  = $kode_satuan[$id];
                $listBarang[$v]['subtot']       = $listBarang[$v]['subtot']+$subtotal[$id];
                $listBarang[$v]['harga']        = $harga[$id]; //harga_satuan, harga_satuan_curr, harga_awal sama semua tuk penerimaan Tanpa PO
                $listBarang[$v]['discount']     = ($discount[$id]=='')?0:$discount[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
                $listBarang[$v]['discount_rp']  = ($disc_rp[$id]=='')?0:$disc_rp[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
    		}
            
            foreach($listBarang as $id => $value)
            {
                if (!$ok) break;
        
                $kode_spbgb_d = $base->dbGetOne("select nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
                $po_id    	  = $record['po_id'];
            
                $sql="INSERT INTO spb_gudang_besar_d 
        			     (kode_spbgb_d, po_id, kode_brg, banyak, kode_satuan, subtot, harga_satuan, harga_satuan_curr, harga_awal, discount, discount_rp, ppn, ppnrp, gcid, curr_rate) 
  		 	              VALUES 
        			     (".$kode_spbgb_d.",".$po_id.",'".$listBarang[$id]['kode_brg']."',".$listBarang[$id]['banyak'].",'".$listBarang[$id]['kode_satuan']."',".$listBarang[$id]['subtot'].",".$listBarang[$id]['harga'].",".$listBarang[$id]['harga'].",".$listBarang[$id]['harga'].",".$listBarang[$id]['discount'].",".$listBarang[$id]['discount_rp'].",".$ppn.",".$ppn_rp.",1,1)";		                
                $ok=$base->dbQuery($sql);
            }
        }
        else
        {
            $cek_last_update_po = $base->dbGetOne("SELECT modify_time FROM spb_gudang_besar WHERE kode_spbgb='$no_po'");
            
            if(($cek_last_update_po!=$modify_time_po) OR ($cek_last_update_po==''))
            {
                $base->db->rollbackTrans();
                echo "<script language='javascript'>
                          window.alert('Terjadi Perubahan pada data PO (PO telah diedit atau dicancel)');                          
                  </script>";
            $this->Q['gagal'] = true;
            $ok = false;
            }
        }
		
        $sql="INSERT INTO gl_trans(gttid, description, modify_id, create_id, trans_date, other_date, reff_date, 
                                  gcid, curr_rate, is_posted, kode_gk, coid, reff_name, other_value,other_data,other_id,other_code,other_data2) 
		                          VALUES 
                                  (5,'".$keterangan."',".$pid.",".$pid.",'".$tgl_terima."','".$tgl_faktur."','".$tgl_jatuh_tempo."',".$gcid.",".$curr_rate.",FALSE,".$kode_gk.",".$coid.",'".$no_po."',".$ppn_rp.",".$materai.",".$asal_bayar.",'".$no_faktur."',$ongkir)";
        if($ok)
		  $ok=$base->dbQuery($sql);
        
        $ada_asset = false;
        $gltid =$base->dbGetOne("SELECT currval('gl_trans_gltid_seq')");
        $tot_credit = 0; 
        $tot_credit_curr = 0;
        foreach($kode_brg as $id => $value)
        {
			if(!$ok) break;
            
            $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
            $reff_id_konsinyasi = 'null';
            if(($asal_bayar=='3') OR ($asal_bayar=='4'))
            {
                $reff_id_konsinyasi = $gltdid;
                $po_reff = $no_po;
            }
            
			$disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
            $exp_date = ($is_service[$id]=='t')?"null":"'".$expired_date[$id]."'";
            $sql="INSERT INTO gl_transdetail 
    					(gltdid,gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,kode_brg ,
    					kode_gk ,coid ,gttid_type ,other_date ,other_code ,reff_date ,other_reff_code,other_id,other_value,other_text, gttid_sub_type, other_subtotal, po_reff) 
    					VALUES 
    					(".$gltdid.",".$gltid.",5,".$coa_inv[$id].",".$jumlah[$id].",'".$kode_satuan[$id]."',".$subtotal[$id].",".$subtotal_curr[$id].",".$curr_rate.",
                        'GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$kode_brg[$id]." ".$nama_brg[$id]." ".$jumlah[$id]." ".$kode_satuan[$id]." @ ".$curr." ".$harga_curr[$id]."',".$pid.",".$pid.",'".$tgl_terima."','".$gcid."','".$kode_brg[$id]."',
    					".$kode_gk.",".$coid.",1,'".$tgl_faktur."','".$no_faktur."',".$exp_date.",'".$no_po."',".$asal_bayar.",".$disc_rp[$id].",'".$no_batch[$id]."','".$bonus_item[$id]."',".$diskon_final.",'".$po_reff."')";

            $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$id];
            $tot_credit = $tot_credit + $subtotal[$id];
            $ok=$base->dbQuery($sql);
            
            if($is_fixed_asset[$id]=='t') 
            {
                if(!$ok) break;
                $rs_fa = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='".$kel_brg[$id]."' LIMIT 1");
             
                if(!$rs_fa->EOF)
                {
			$i=0;
                   // $kode_fixed_asset = $base->dbGetOne("SELECT get_next_kode_fixed_asset()");
                    for($j=1;$j<=$jumlah[$id];$j++)
                    {
			$i++;
                        if(!$ok) break;
			//$original_amount = $harga[$id] - ($harga[$id]*$discount[$id]/100);
			$disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
			$original_amount = $harga[$id] - $disc_rp[$id];
                        $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
			//revisi cv, tambah lokasi
                        $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,coaid_cashbank,gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) values
                                            (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$id]."','".$kode_fixed_asset."',".$original_amount.",0,'	Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$id]."]".$nama_brg[$id]."','".$tgl_terima."','".$rs_fa->fields['is_monthly']."',
                                              2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$id]."',".$gltid.")";
                        
                        $ok = $base->dbQuery($sql_fixed_asset);
                    }

       		    if($jumlah[$id] > $i)
                    {
                      $n = $jumlah[$id] - $i;

                      $disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
                      $original_amount = $harga[$id] - $disc_rp[$id];
                      $original_amount = $original_amount*$n;


                      $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                      $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,coaid_cashbank,gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) values
                                            (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$id]."','".$kode_fixed_asset."',".$original_amount.",0,' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$id]."]".$nama_brg[$id]."','".$tgl_terima."','".$rs_fa->fields['is_monthly']."',
                                              2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','',".$gltid.")";

                      $ok = $base->dbQuery($sql_fixed_asset);
                    }
	
                }
                else
                {
                    echo "<script language='javascript'>
                          window.alert('Auto Generate Item Fixed Asset tidak dapat dilakukan. Kategori Fixed Item ".$kel_brg[$id]." belum disetting. \\t\\nNote :Create Item Fixed Asset harus dilakukan secara manual');                    
                  </script>";
                }
            }
        }
        
        if($ok)
		{
		    $is_tunai = $base->dbGetOne("SELECT is_tunai FROM mst_supplier WHERE coid='$coid'");
            
            if($is_tunai=='t'){
                $coaid= $base->dbGetOne("SELECT coaid_ap FROM mst_supplier WHERE coid='$coid'");

				//kalo ppn diisi insert journal permintaan pak yahya
				if($ppn_rp>0){
					$coaid_pajak = $base->dbgetone("SELECT b.coaid
													FROM gl_default_coa a
													LEFT JOIN gl_coa b ON (a.default_account=b.default_account)
													WHERE a.is_mandatory='t' 
													AND a.gdcid = 67");
													
					$sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
										 modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
										 other_date, other_code, other_reff_code, other_id, other_subtotal) 
							  VALUES (".$gltid.",5 , ".$coaid_pajak.",
							  ".$ppn_rp." ,".$ppn_rp." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." PPN' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
							  ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
					$ok = $base->dbquery($sql);
					$tot_credit = $tot_credit + $ppn_rp;
					$tot_credit_curr = $tot_credit_curr + $ppn_rp;
				}

				if($materai>0){
					$coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE upper(coaname) = 'BEBAN MATERAI'");
													
					$sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
										 modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
										 other_date, other_code, other_reff_code, other_id, other_subtotal) 
							  VALUES (".$gltid.",5 , ".$coaid_materai.",
							  ".$materai." ,".$materai." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." MATERAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
							  ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
					$ok = $base->dbquery($sql);
					$tot_credit = $tot_credit + $materai;
					$tot_credit_curr = $tot_credit_curr + $materai;
				}

				$ket_ongkir = '';
				if($ongkir>0){
					$ket_ongkir = " BIAYA_ANGKUT_PEMBELIAN#" . number_format($ongkir,2,',','.');
					$coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE upper(coaname) = 'BEBAN ANGKUT PEMBELIAN'");
													
					$sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
										 modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
										 other_date, other_code, other_reff_code, other_id, other_subtotal) 
							  VALUES (".$gltid.",5 , ".$coaid_ongkir.",
							  ".$ongkir." ,".$ongkir." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #BIAYA ANGKUT PEMBELIAN' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
							  ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
					$ok = $base->dbquery($sql);
					$tot_credit = $tot_credit + $ongkir;
					$tot_credit_curr = $tot_credit_curr + $ongkir;
				}
				
				//rounding
				$nom_round = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'nom_round_grn'");
				if($nom_round !='' && @intval($nom_round) > 0){
					$coaid_round = $base->dbgetone("SELECT a.coaid FROM gl_coa a, configs_rs b WHERE a.coacode=b.data AND confname = 'coa_rounding_grn' ");
					
					if ($coaid_round !='') {
						$totround = $tot_credit % $nom_round;
						$totround2 = fmod($tot_credit_curr,$nom_round);
						$totround2 = floatval(round($totround2,2));

						if($totround!=0) $totround = $nom_round - ($tot_credit% $nom_round);
						if($totround2!=0) $totround2 = $nom_round - $totround2;
						// $totround = 100 - ($tot_credit% 100);
						
						if($totround != '' ) {
							$sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
										 modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
										 other_date, other_code, other_reff_code, other_id, other_subtotal) 
							  VALUES (".$gltid.",5 , ".$coaid_round.",
							  ".$totround." ,".$totround2." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #ROUNDING PENERIMAAN TUNAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
							  ,".$coid." ,2 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
							$ok = $base->dbquery($sql);
							$tot_credit = $tot_credit + $totround;
							$tot_credit_curr = $tot_credit_curr + $totround2;
						}
					}
				}
			}
            else
			    $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
            
			$sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                             modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                             other_date, other_code, other_reff_code, other_id, other_subtotal) 
				  VALUES (".$gltid.",5 , ".$coaid.",
				  ".$tot_credit." ,".$tot_credit_curr." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur.$ket_ongkir."' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
				  ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                      
			$ok=$base->dbQuery($sql);
		}

		if($ok)
        {
			$sql="UPDATE gl_trans SET is_posted=TRUE WHERE gltid=".$gltid;
			$ok=$base->dbQuery($sql);
		}
        
        if($base->db->debug==true)
	{
	$base->db->rollbackTrans();
	die("DEBUG");
        }
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          if(window.confirm('Print Bukti Penerimaan ?'))
                              window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid&is_log={$is_log}&".MYSID."','Window1','menubar=no,,,toolbar=no');
                          location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log={$is_log}');                                  
                  </script>";
            $this->Q['act'] = '2';
            $this->Q['id']  = $gltid;
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...');                          
                  </script>";
            $this->Q['gagal'] = true;
        }
        
	}/*}}}*/

	
	
	
	function sub_farmasi_list_obat_barang_penerimaan($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_list_obat_barang_penerimaan.html');
			
		$auto_add = $this->get_var('auto_add');
			
		$is_log=$this->get_var('is_log');
		if($is_log=='f') $log_is_f='selected="selected"';
		if($is_log=='t') $log_is_t='selected="selected"';
		
		$kode=$this->get_var('kode');
		$no_po=$this->get_var('no_po');
		
		if($is_log=='') $is_log='f';
		$brg=$this->get_var('kode_penerimaan');
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(
			'Cari Data Obat'=> $base->getLang('Cari Data Obat'),
			'Cari Item'		=> $base->getLang('Cari Item'),
			'CARI'			=> $base->getLang('CARI'),
			'Nama Item'		=> $base->getLang('Nama Item'),
			'Satuan'		=> $base->getLang('Satuan'),
			'No Batch'		=> $base->getLang('No Batch'),
			'Di Pesan'		=> $base->getLang('Di Pesan'),
			'Sudah diterima'=> $base->getLang('Sudah diterima'),
			'KODE_ROW'		=> $kode,
			'Stok Available'=> $base->getLang('Belum diterima'),
			'TUTUP'			=> $base->getLang('TUTUP'),
			'VKODE_PENERIMAAN'	=> $kode_penerimaan,
			'LOGIS_F'		=> $log_is_f,
			'LOGIS_T'		=> $log_is_t,
			'PREVNEXT' => ''			
		));
		
		$addsql = '';
    
    if ($brg != '')
    {
      $addsql3 .= " AND (d.kode_brg||d.nama_brg) ILIKE '%$brg%'";
    }

		//$base->db->debug = true;
		
	if($no_po!="")
	{
		$addsql2 .= " AND spb.kode_spbgb='$no_po'";
	}
	
    if(($this->get_var('asal_barang')=='1') OR (($this->get_var('asal_barang')=='3') AND $no_po!=''))
    {
    $sql = "SELECT spb.kode_spbgb, d.kode_brg,spbd.kode_satuan,d.nama_brg,
                   spbd.harga_satuan,spbd.harga_awal AS harga_dasar, spbd.harga_satuan_curr,
                   max(spbd.banyak) - 
                   COALESCE(SUM(gl.vol), 0) as vol_b_terima,
                   COALESCE(SUM(gl.vol), 0) AS vol_terima,
                   max(spbd.banyak) as pesan, c.coa_inv
									 
                  -- max(spbd.banyak * get_isikecil(gl.kode_brg,spbd.kode_satuan)) - 
                   --COALESCE(SUM(gl.vol * get_isikecil(gl.kode_brg,spbd.kode_satuan)), 0) as vol_b_terima,
                   --COALESCE(SUM(gl.vol * get_isikecil(gl.kode_brg, spbd.kode_satuan)), 0) AS vol_terima,
                  -- max(spbd.banyak * get_isikecil(gl.kode_brg,gl.kode_satuan)) as pesan, c.coa_inv
									
            FROM spb_gudang_besar spb
                 LEFT JOIN mst_supplier b ON (spb.kode_supp = b.kode_supp)
                 JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id)
                 JOIN mst_barang d ON (d.kode_brg = spbd.kode_brg)
                 JOIN mst_kel_brg c ON (c.kel_brg = d.kel_brg)
                 LEFT JOIN gl_transdetail gl ON (gl.gttid = 5 AND spbd.kode_brg = gl.kode_brg AND 
                                                 spb.kode_spbgb = gl.other_reff_code AND gl.kode_brg IS NOT NULL AND 
                                                 gl.kode_gk IS NOT NULL AND gl.vol IS NOT NULL AND gl.reff_date IS NOT NULL AND 
                                                 gl.kode_satuan IS NOT NULL AND gl.other_reff_code IS NOT NULL)
            WHERE 1 = 1 $addsql2 $addsql3
            GROUP BY spb.kode_spbgb,d.kode_brg,
                     spbd.banyak,
                     c.coa_inv,
                     spbd.kode_satuan,
                     d.nama_brg,
                     spbd.harga_satuan,
                     spbd.harga_awal,
                     spbd.harga_satuan_curr
            HAVING 1 = 1 $addsql2 $addsql3 AND 
										--COALESCE(SUM(gl.vol * get_isikecil(gl.kode_brg, spbd.kode_satuan)), 0) < max(spbd.banyak)
										COALESCE(SUM(gl.vol * get_isikecil(gl.kode_brg, spbd.kode_satuan)), 0) < max(spbd.banyak * get_isikecil(gl.kode_brg,gl.kode_satuan))
            ORDER BY spb.kode_spbgb";
        }
        else
        {
        $sql =  "SELECT a.kode_brg, a.kode_satuan, nama_brg, (harga_beli*c.isikecil) As harga_satuan, (harga_beli*c.isikecil) AS harga_satuan_curr,
                        (harga_beli*c.isikecil) AS harga_dasar, 0 AS vol_b_terima, 0 AS vol_terima, 0 AS pesan, b.coa_inv 
                 FROM mst_barang a 
                 LEFT JOIN mst_kel_brg b ON (b.kel_brg = a.kel_brg)
                 INNER JOIN barang_satuan c ON (c.kode_brg=a.kode_brg AND c.kode_satuan=a.kode_satuan)
                 WHERE UPPER(a.kode_brg) LIKE UPPER('%".$brg."%') OR UPPER(nama_brg) LIKE UPPER('%".$brg."%')
    		     ORDER BY nama_brg";    
        }
		//echo $sql;		
				
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v)
		{
	   		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  }  
		$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link;
		
        $tpl->assign('VNO_PO',$no_po);
		//if($this->get_var('ok')==1)
		//{
			$p = new TeraNavbar($base,'row');
			$p->show_page_num=false;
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
			$det=0;
			while(!$rs->EOF)
			{
				if($no_po!=""){
					$sql2="select sum(gl.vol) as sisa_pesan from gl_transdetail gl
						where gl.kode_brg='".$rs->fields['kode_brg']."' and gl.other_reff_code='".$no_po."'
					";
					$rs2=$base->dbQuery($sql2);
					//$rs->fields['pesan']= $rs->fields['pesan'] - $rs2->fields['sisa_pesan'];
				}
				
				
				$kode_brg = $rs->fields['kode_brg'];
				$kode_satuan = $rs->fields['kode_satuan'];
				$jum_brg = $rs->fields['vol_b_terima'];
				
				if($rs->fields['stok_all']=="")$rs->fields['stok_all']=0;
				if($rs->fields['avail']=="")$rs->fields['avail']=0;
				if($rs->fields['pesan']=="")$rs->fields['pesan']=0;
				$pilih='<input type="button" value="Pilih" onclick="choseData(\''.$rs->fields['pesan'].'\',\''.$rs->fields['kode_brg'].'\',\''.$rs->fields['nama_brg'].'\',\''.$rs->fields['harga_satuan'].'\',\''.$rs->fields['harga_satuan_curr'].'\',\''.$rs->fields['harga_satuan'].'\',\''.$rs->fields['harga_satuan_curr'].'\',\''.$rs->fields['kode_satuan'].'\',\''.$rs->fields['nobatch'].'\',\''.$rs->fields['coa_inv'].'\',\''.$rs->fields['vol_terima'].'\');window.close();">';
															
				$tpl->assignDynamic('row',array(
					'VNAMA_ITEM'	  => $rs->fields['nama_brg'],
					'VSATUAN'		  => $rs->fields['kode_satuan'],
					//'VNO_BATCH'		=> $rs->fields['nobatch'],
					'VPESAN'	      => $this->format_money($base,$rs->fields['pesan']),
					'VTERIMA'		  => $rs->fields['vol_terima'],
					'VSTOK_AVAILABLE' => $jum_brg,
					'PILIH'			  => $pilih,
				));
				$tpl->parseConcatDynamic('row');
				
				if($auto_add=='yes')
				{
					$auto_add_script = "<script language='JavaScript'>";
					$auto_add_script .= 'choseData(\''.$rs->fields['pesan'].'\',\''.$rs->fields['kode_brg'].'\',\''.$rs->fields['nama_brg'].'\',\''.$rs->fields['harga_satuan'].'\',\''.$rs->fields['harga_satuan_curr'].'\',\''.$rs->fields['harga_satuan'].'\',\''.$rs->fields['harga_satuan_curr'].'\',\''.$rs->fields['kode_satuan'].'\',\''.$rs->fields['nobatch'].'\',\''.$rs->fields['coa_inv'].'\',\''.$rs->fields['vol_terima'].'\');';
					$auto_add_script .= "</script>";
				}
								
				$rs->movenext();
			}
								
			if($auto_add=='yes')
			{
				$auto_add_script .= "<script language='JavaScript'>window.close();</script>";
				$tpl->assign(array(
					'AUTO_ADD'=> $auto_add_script,
				));
			}
			else
			{
				$tpl->assign(array(
					'AUTO_ADD'=> '',
				));
			}
		/*
        }
		else
		{
			$tpl->assign('row','');
		}
        */
		$this->tpl = $tpl;
	} /*}}}*/
	
    function sub_farmasi_list_obat_barang_penerimaan_rev($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_list_obat_barang_penerimaan_rev.html');
		$tpl->defineDynamicBlock(array('row','listTanpaPO'));
 	    
        #$base->db->debug = true;   
		$is_log      = $this->get_var('is_log','f');
		$no_po       = $this->get_var('no_po');
        $key_search  = $this->get_var('key_search');
        $asal_barang = $this->get_var('asal_barang'); 
        $konsinyasi  = $this->get_var('konsinyasi');
        $addJOIN     = '';
        $addJOIN2    = '';
      
        if(($asal_barang=='3') OR ($asal_barang=='4'))
        {
            $addJOIN2 = "AND c.is_consignee='t'";
        }		
        else
        {
            $addJOIN2 = "AND COALESCE(c.is_consignee,'f')='f'";
        }
        
        if(($asal_barang=='1') OR ($asal_barang=='3'))
        {
            $tpl->assign("HIDE2","style='display:none;'");
            $tpl->assign("HIDE1","");
        }
            
        else
        {
            $tpl->assign("HIDE2","");
            $tpl->assign("HIDE1","style='display:none;'");
        }
            
   
        $tpl->assign(array(
            'Title'         => $base->getLang('List Items'),
            'Jenis Items'   => $base->getLang('Jenis Items'),
			'Cari Item'		=> $base->getLang('Cari Item'),
			'CARI'			=> $base->getLang('CARI'),
			'Nama Item'		=> $base->getLang('Nama Item'),
			'Satuan'		=> $base->getLang('Satuan'),
			'No Batch'		=> $base->getLang('No Batch'),
			'Di Pesan'		=> $base->getLang('Di Pesan'),
			'Sudah diterima'=> $base->getLang('Sudah diterima'),
			'Belum Diterima'=> $base->getLang('Belum diterima'),
            'Harga Beli'    => $base->getLang('Harga Beli'),
            'Kode Item'     => $base->getLang('Kode Item'),    
			'Tutup'			=> $base->getLang('Tutup'),
			'VKEY'	        => $key_search,
            'VASAL_BRG'     => $asal_barang,
            'VIS_LOG'       => $is_log,
            'VNO_PO'        => $this->get_var('no_po'),
            'VKONSINYASI'   => $konsinyasi,
			'PREVNEXT'      => ''
		));
        
        if($no_po=='')
        {
            
            $sql="SELECT * FROM
				  (SELECT a.kode_brg, get_satuan(a.kode_brg) AS allsatuan, nama_brg, a.kode_satuan,
                        (harga_beli*b.isikecil) AS harga_beli, c.coa_inv, c.is_consignee AS konsinyasi, c.is_fixed_asset, a.kel_brg, a.is_aktif, c.is_service
                  FROM mst_barang a 
                  INNER JOIN mst_golongan gol ON (gol.kode_golongan = a.kode_golbrg)
                  INNER JOIN barang_satuan b ON (b.kode_brg=a.kode_brg AND b.kode_satuan=a.kode_satuan)
                  INNER JOIN mst_kel_brg c ON (c.kel_brg = a.kel_brg {$addJOIN2})
                  WHERE a.is_aktif='t' AND a.is_logistik='$is_log' AND (UPPER(a.kode_brg) LIKE UPPER('%".$key_search."%') OR UPPER(nama_brg) LIKE UPPER('%".$key_search."%'))
    		      ORDER BY nama_brg) aa
				  WHERE aa.is_aktif = true";
        }
        else
        {
            $sql= "SELECT COALESCE(sum(gl.vol * get_isikecil(gl.kode_brg,spbd.kode_satuan)),0) AS jum_telah_terima,
                           MAX(spbd.banyak * get_isikecil(spbd.kode_brg, spbd.kode_satuan))-
                           COALESCE(sum(gl.vol * get_isikecil(gl.kode_brg,gl.kode_satuan)),0) AS jum_belum_terima,
                           MAX(spbd.banyak * get_isikecil(spbd.kode_brg,spbd.kode_satuan)) AS jum_po,       
                           b.nama_supp, spb.kode_supp, b.coid,spbd.kode_brg, d.nama_brg, spbd.kode_satuan, 
                           spbd.harga_satuan, spbd.harga_satuan_curr, spbd.discount, spbd.discount_rp AS disc_rp, spbd.subtot, 
                           spbd.ppn, spbd.ppnrp, spb.totalall,spbd.gcid, curr.fmtcode, 
                           spbd.curr_rate, spb.kode_spbgb, c.coa_inv, c.is_consignee AS konsinyasi, c.is_fixed_asset, d.kel_brg, c.is_service
                    FROM spb_gudang_besar spb 
                        LEFT JOIN mst_supplier b ON (spb.kode_supp=b.kode_supp)
                        INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id)
                        INNER JOIN mst_barang d ON (d.kode_brg=spbd.kode_brg)
                        INNER JOIN mst_golongan gol ON (gol.kode_golongan=d.kode_golbrg)
                        INNER JOIN mst_kel_brg c ON (c.kel_brg = d.kel_brg {$addJOIN2})
                        LEFT JOIN gl_transdetail gl ON (gl.gttid = 5 AND 
                                spbd.kode_brg=gl.kode_brg AND 
                                spb.kode_spbgb = gl.other_reff_code AND 
                                gl.kode_brg IS NOT NULL AND
                                gl.kode_gk IS NOT NULL AND
                                gl.vol IS NOT NULL AND
                                gl.reff_date IS NOT NULL AND
                                gl.kode_satuan IS NOT NULL) AND
                                gl.gttid_sub_type<>'bonus'
                        LEFT JOIN gl_currency curr ON curr.gcid=spbd.gcid
                    WHERE d.is_aktif = true AND d.is_logistik='$is_log' AND spb.kode_spbgb='{$no_po}' 
                    GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,spbd.kode_brg, 
                             d.nama_brg, spbd.kode_satuan, spbd.harga_satuan, spbd.harga_satuan_curr, 
                             spbd.discount, spbd.discount_rp, spbd.subtot, spbd.ppn, spbd.ppnrp,
                             spb.totalall,spb.keterangan,spb.kode_supp, b.coid, spbd.gcid, curr.fmtcode, 
                             spbd.curr_rate, spb.kode_spbgb, c.coa_inv, c.is_consignee, c.is_fixed_asset, d.kel_brg, c.is_service
                    HAVING MAX(spbd.banyak * get_isikecil(gl.kode_brg,
                    spbd.kode_satuan))-COALESCE(SUM(gl.vol * get_isikecil(gl.kode_brg,
                    spbd.kode_satuan)),0)>0";
        }
        //echo $sql;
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
        
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
            $tpl->assign('listTanpaPO','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
        }
		    
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $id=0;
        while((!$rs->EOF) AND (($asal_barang=='2') OR ($asal_barang=='4')))
        {
            $kode_satuan = "<select name='kode_satuan_nonpo' id='kode_satuan_non' class='textbox'>";
            $all_satuan = explode(' ',trim($rs->fields['allsatuan']));
        
            foreach($all_satuan as $key=>$value)
            {
                if(trim($value)==trim($rs->fields['kode_satuan']))
                    $kode_satuan .="<option value='".$value."' selected='selected'>".$value."</option>";
                else
                    $kode_satuan .="<option value='".$value."'>".$value."</option>";
            }
            $kode_satuan .= "</select>";
            $no++;
       	    $tpl->assignDynamic('listTanpaPO',array(
                    'VNO'         => $no,
                    'VID'         => $id++,  
                    'VKODE_BRG'   => $rs->fields['kode_brg'],
                    'VCOA_INV'    => $rs->fields['coa_inv'],
                    'VITEM'       => $rs->fields['nama_brg'],
                    'VSATUAN'     => $kode_satuan,
                    'VKODE_SATUAN'=> $rs->fields['kode_satuan'],
                    'VHARGA'      => $rs->fields['harga_beli'],
                    'VKONSINYASI' => $rs->fields['konsinyasi'],
                    'VKEL_BRG'    => $rs->fields['kel_brg'],
                    'VIS_FIXED_ASSET' => $rs->fields['is_fixed_asset'],
                    'VIS_SERVICE'   => $rs->fields['is_service']
            ));
            
            $tpl->parseConcatDynamic('listTanpaPO');
            $rs->movenext();
        }
        
        while((!$rs->EOF) AND (($asal_barang=='1') OR($asal_barang=='3')))
        {
            $tpl->assignDynamic('row',array(
                    'VNO'          => $no, 
                    'VCOA_INV'     => $rs->fields['coa_inv'],
                    'VKODE_BRG'    => $rs->fields['kode_brg'],
                    'VITEM'        => $rs->fields['nama_brg'],
                    'VSATUAN'      => $rs->fields['kode_satuan'],
                    'VHARGA'       => $rs->fields['harga_satuan'],
                    'VHARGA_CURR'  => $rs->fields['harga_satuan_curr'],
                    'VJUM_PO'      => $rs->fields['jum_po'],
                    'VKONSINYASI'  => $rs->fields['konsinyasi'],
                    'VJUM_TELAH'   => $rs->fields['jum_telah_terima'],
                    'VJUM_BELUM'   => $rs->fields['jum_belum_terima'],
                    'VDISC'        => $rs->fields['discount'],
                    'VDISKON_RP'   => $rs->fields['disc_rp'],
                    'VDISKON_CURR' => floatval(number_format(($rs->fields['disc_rp']/$rs->fields['curr_rate']),5,'.','')),
                    'VIS_SERVICE'  => $rs->fields['is_service'],
		    'VKEL_BRG'    => $rs->fields['kel_brg'],//add cv
                    'VIS_FIXED_ASSET' => $rs->fields['is_fixed_asset'],//add cv
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
		$this->tpl = $tpl;
	} /*}}}*/
    
    function sub_print_penerimaan_rev($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('print_penerimaan.html');
        //$tpl = $base->_get_tpl('print_penerimaan_hide_price.html');
        $tpl->defineDynamicBlock('list');
		$dp = new dateparse;
        //$base->db->debug=true;
		
		$this->info_rs($base,$tpl);
        
        $is_log = $this->get_var('is_log');
        $gltid = $this->get_var('gltid');
        $from = $this->get_var('from');
        $sql ="SELECT b.nama_brg, a.vol AS terima, a.kode_satuan ,a.debet, a.debet_curr,
                       a.other_code AS no_faktur, a.reff_code AS kode_terima, a.gcid, a.reff_date as exp_date, a.other_text as batch,
                       a.other_reff_code AS no_po, a.other_id AS asal_bayar,  a.other_value AS disc_rp,
                       a.trans_date AS tgl_terima, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                       glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real, 
                       glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, spb.term
					   ,spb.lain_lain, a.other_subtotal AS disc_all, glt.other_data2 AS ongkir
					    ,spbd.discount,spbd.harga_satuan,c.is_tunai --,spbd.discount_rp as disc_rp
            FROM gl_transdetail a
                       LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                       LEFT JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                       LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                       LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                       INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                       INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                       LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                WHERE a.gttid = 5 AND a.gttid_type=1 AND a.gltid = {$gltid}
				ORDER BY b.nama_brg";
        
        $rs = $base->dbQuery($sql);
        
        $ppn = $rs->fields['ppn_rp']/$rs->fields['curr_rate'];
        $materai = $rs->fields['materai']/$rs->fields['curr_rate'];
        $ongkir = $rs->fields['ongkir']/$rs->fields['curr_rate'];
		$disc_all = (!empty($rs->fields['disc_all'])) ? $rs->fields['disc_all'] : 0;
		$is_tunai = $rs->fields['is_tunai'];
		
		if ($is_tunai == 't') {
			$disp_round = '';
			$rounding = $base->dbGetOne("SELECT SUM(debet_curr) FROM gl_transdetail WHERE gltid = {$gltid} AND gttid_type=2 ");
		} else {
			$disp_round = 'display:none;';
			$rounding = 0;
		}

		$POToP = $rs->fields['term'];
										
		if(is_numeric($POToP)) 
		{
			if($POToP == '0')
				$POToP == 'COD';
			else
				$POToP == $POToP.' Setelah Tukar Faktur';
		}
		else
			$POToP = 'Lain-lain: '.$POToP;

	if($rs->fields['asal_bayar']=='1') $asal_bayar = 'PO';
        elseif($rs->fields['asal_bayar']=='2') $asal_bayar = 'Tanpa PO';
        elseif($rs->fields['asal_bayar']=='3') $asal_bayar = 'Konsinyasi';
        else $asal_bayar = 'Konsinyasi Tanpa PO';

        if($rs->fields['lain_lain']!=''){
           $rs->fields['lain_lain'] = '/ '.$rs->fields['lain_lain']; 
        }else{
            $rs->fields['lain_lain'] = '';
        }

        $tpl->assign(array(
            'SURAT TERIMA BARANG' => $base->getLang('TANDA TERIMA BARANG'),
			'Kode Penerimaan'	  => $base->getLang('Kode Penerimaan'),
            'Tanggal Terima'      => $base->getLang('Tanggal Terima'),
			'No Faktur'		      => $base->getLang('No Faktur'),
			'Tgl Faktur'		  => $base->getLang('Tgl Faktur'),
			'Cara Bayar'		  => $base->getLang('Cara Bayar'),
			'Tanggal Jatuh tempo' => $base->getLang('Tanggal Jatuh Tempo'),
			'Keterangan'		  => $base->getLang('Keterangan'),
			'Asal Barang'		  => $base->getLang('Asal Barang'),
			'No. PO'			  => $base->getLang('No. PO'),
			'Nama Supplier'		  => $base->getLang('Nama Supplier'),
			'Penerima'		      => $base->getLang('Penerima'),
			'KOTA'		          => $base->dbgetone("SELECT data FROM configs WHERE confname='city'"),
			'TANGGAL_LENGKAP'	  => date('d F Y'),
            'NAME'                => "..................................................",
			'VNAME'                => $rs->fields['name_real'],
            'CURR'                => $base->dbGetOne("SELECT fmtcode FROM gl_currency WHERE gcid=".$rs->fields['gcid']),  
            'VKODE_TERIMA'        => $rs->fields['kode_terima'],
            'VTGL_TERIMA'         => date('d F Y',strtotime($rs->fields['tgl_terima'])),
            'VNO_FAKTUR'          => $rs->fields['no_faktur'],
            'VTGL_FAKTUR'         => date('d F Y',strtotime($rs->fields['tgl_faktur'])),
            'VCARA_BAYAR'         => 'Kredit',
            'VTGL_JATUH_TEMPO'    => date('d F Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
			'POToP'					=> $POToP,
            'VKETERANGAN'         => $rs->fields['description'],
            'VASAL_BARANG'        => $asal_bayar,
            'VNO_PO'              => $rs->fields['no_po'],
            'VNAMA_SUPP'          => $rs->fields['nama_supp'],
            'VPENERIMA'           => $rs->fields['name_real'],
            'VMATERAI'            => number_format($rs->fields['materai'],2,',','.'),
            'VONGKIR'            => number_format($rs->fields['ongkir'],2,',','.'),
            'VPPN'                => number_format($ppn,2,',','.'),
            'VROUNDING'                => number_format($rounding,2,',','.'),
            'VDISP_ROUND'                => (floatval($rounding) > 0 ) ? $disp_round : "display:none;",
            // 'VDISP'               => ($from == 'AP') ? '' : 'display:none;',
            'VDISP'               => '',
	    'VDISKON_FINAL'		=> number_format($disc_all,2,',','.'),
            'VPOTONGAN_TAMBAHAN'  => 0,
            'LAIN-LAIN'           => $rs->fields['lain_lain'],			
            'VIS_LOG'           => $is_log,			
            'DISP_PEMINTA'           => ($is_log != 't' ) ? "display:none;" : "",
	));
        $no=1;
        $total_disc = 0;
        $total_curr = 0;
        $gcid = $rs->fields['gcid'];
        while(!$rs->EOF)
        {
            if($rs->fields['gttid_sub_type']=='bonus')
            {
                $beli       = 0;
                $beli_curr  = 0;
                $discount   = 0;
                $disc_curr  = 0;
            }
            else
            {
                //$beli       = ($rs->fields['debet']+$rs->fields['disc_rp'])/$rs->fields['terima'];
                //$beli       = ($rs->fields['debet'])/$rs->fields['terima'];
                $beli       = ($rs->fields['debet']+($rs->fields['terima']*$rs->fields['disc_rp']))/$rs->fields['terima'];
                $beli_curr  = $beli/$rs->fields['curr_rate'];
                //$discount   = ($rs->fields['disc_rp']/($rs->fields['debet']+$rs->fields['disc_rp']))*100;
                $diss = $rs->fields['disc_rp']*$rs->fields['terima'];
                
                $discount   = $diss/(($diss+$rs->fields['debet'])/100);
                $disc_curr  = $diss/$rs->fields['curr_rate'];
            }
            $total_disc = $total_disc + $disc_curr;
            $total_curr = $total_curr + $rs->fields['debet_curr'];
            
            if($gcid=='1')
            {
                $vdisc_curr = number_format($disc_curr,2,',','.');
                $discount   = number_format($discount,3,',','.');
                $harga      = number_format($beli_curr,2,',','.');
                $subtot     = number_format($rs->fields['debet_curr'],2,',','.');
            }
            else
            {
                $vdisc_curr = number_format($disc_curr,2,',','.');
                $discount   = number_format($discount,3,',','.');
                $harga      = number_format($beli_curr,2,',','.');
                $subtot     = number_format($rs->fields['debet_curr'],2,'.',',');
            }
            
            $tpl->assignDynamic('list', array(
    			'VNO'         => $no,
    			'VEXP'        => $dp->iddate2isodate($rs->fields['exp_date']),
    			'VBATCH'      => $rs->fields['batch'],
    			'VNAMA_ITEM'  => $rs->fields['nama_brg'],
    			'VJML'        => $rs->fields['terima']*1,
    			'VSATUAN'     => $rs->fields['kode_satuan'],
    			'VHARGA'      => $harga, //hrg beli
    			//'VHARGA'	  => $rs->fields['harga_satuan'], //hrg PO
    			'VDISKON'     => $discount, 
    			'VAFTER_DISC' => $vdisc_curr,
    			'VSUB_TOTAL'  => $subtot   			
    		));
            $no++;
            
            $tpl->parseConcatDynamic('list');
            $rs->movenext();
        }
        
        if($gcid=='1')
        {
            $vtotal_disc  = number_format($total_disc,2,',','.');
            $vtotal       = number_format($total_curr,2,',','.');
            $vgrand_total = number_format($total_curr+$ppn+$materai+$ongkir-$disc_all+$rounding,2,',','.');
        }
        else
        {
            $vtotal_disc  = number_format($total_disc,2,'.',',');
            $vtotal       = number_format($total_curr,2,'.',',');
            $vgrand_total = number_format($total_curr+$ppn+$materai+$ongkir-$disc_all+$rounding,2,'.',',');
        }
        
        $tpl->assign(array(
                'VTOTAL_DISC'  => $vtotal_disc,
                'VTOTAL'       => $vtotal,
                'VGRAND_TOTAL' => $vgrand_total,
        ));
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_get_items_po($base) /*{{{*/
    {
        $kode_po    = $this->get_var('kode_po');
        $konsinyasi = $this->get_var('konsinyasi');
        $is_log     = $this->get_var('is_log','f');
       # if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        if($konsinyasi=='yes')
            $addJOIN =" AND c.is_consignee='t'";
            
        $sql = "SELECT COALESCE(sum(gl.vol),0) AS jum_telah_terima,
                     MAX(spbd.banyak)-COALESCE(sum(gl.vol),0) AS jum_belum_terima, MAX(COALESCE(spb.diskon_final,0)) - MAX(COALESCE(gl.other_subtotal,0)) AS diskon_final,
                     MAX(spbd.banyak) AS jum_po,       
                     b.nama_supp, spb.kode_supp, b.coid,spbd.kode_brg, d.nama_brg, spbd.kode_satuan,MAX(spb.term) AS term, 
                     spbd.harga_satuan, spbd.harga_satuan_curr, spbd.discount, spbd.discount_rp AS disc_rp, spbd.subtot, 
                     spbd.ppn, spbd.ppnrp, spb.totalall,spbd.gcid, curr.fmtcode, spbd.curr_rate, spb.kode_spbgb, c.coa_inv,
					 c.is_consignee AS konsinyasi,spb.po_id,spbd.kode_spbgb_d, MAX(spb.modify_time) AS modify_time_po, c.is_service,c.is_fixed_asset, c.kel_brg
                FROM spb_gudang_besar spb 
                    LEFT JOIN mst_supplier b ON (spb.kode_supp=b.kode_supp)
                    INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id)
                    INNER JOIN mst_barang d ON (d.kode_brg=spbd.kode_brg)
                    INNER JOIN mst_golongan gol ON (gol.kode_golongan=d.kode_golbrg)
                    INNER JOIN mst_kel_brg c ON (c.kel_brg = d.kel_brg {$addJOIN})
                    LEFT JOIN gl_transdetail gl ON (gl.gttid = 5 AND 
                            spbd.kode_brg=gl.kode_brg AND 
                            spb.kode_spbgb = gl.other_reff_code AND 
                            gl.kode_brg IS NOT NULL AND
                            gl.kode_gk IS NOT NULL AND
                            gl.vol IS NOT NULL AND
                            gl.reff_date IS NOT NULL AND
                            gl.kode_satuan IS NOT NULL) AND
                            gl.gttid_sub_type<>'bonus'
                    LEFT JOIN gl_currency curr ON curr.gcid=spbd.gcid
                WHERE spb.kode_spbgb='{$kode_po}' AND d.is_logistik='$is_log'
                GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,spbd.kode_brg, 
                         d.nama_brg, spbd.kode_satuan, spbd.harga_satuan, spbd.harga_satuan_curr, 
                         spbd.discount, spbd.discount_rp, spbd.subtot, spbd.ppn, spbd.ppnrp,
                         spb.totalall,spb.keterangan,spb.kode_supp, b.coid, spbd.gcid, curr.fmtcode, 
                         spbd.curr_rate, spb.kode_spbgb, c.coa_inv, c.is_consignee,spb.po_id,spbd.kode_spbgb_d, c.is_fixed_asset, c.kel_brg, c.is_service
                HAVING MAX(spbd.banyak)-COALESCE(SUM(gl.vol),0)>0"; 
        $rs = $base->dbQuery($sql);
        #echo $sql;
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
            
        die(json_encode($dtJSON));
    }/*}}}*/
    
    function sub_get_harga($base)/*{{{*/
    {
        $kode_brg    = $this->get_var('kode_brg');
        $kode_satuan = $this->get_var('kode_satuan');
        
        $rs=$base->dbGetOne("SELECT (a.harga_beli*b.isikecil) AS harga_beli 
                FROM mst_barang a 
                INNER JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND b.kode_satuan='{$kode_satuan}')
                WHERE a.kode_brg='{$kode_brg}'");
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            $dtJSON[] = array('harga_beli'=>$rs);
        }
            
        die(json_encode($dtJSON));
        
    }/*}}}*/
    
	function sub_farmasi_list_obat_supplier($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_penerimaan_supplier.html');
		$tp=$this->get_var('tp');
		$nama_supplier=$this->get_var('nama_supplier');
		$kode_supplier=$this->get_var('kode_supplier');
		$dp=new dateparse;
		$no_po=$this->get_var('no_po');
		$tgl_po=$this->get_var('tgl_po');
		$nama_item=$this->get_var('nama_item');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row2');
        
		$tpl->assign(array(
			'Cari Data Supplier' => $base->getLang('Cari Data Supplier'),
			'Nama Supplier'		 => $base->getLang('Nama Supplier'),
			'Nama Item'		     => $base->getLang('Nama Item'),
			'CARI'			     => $base->getLang('Cari'),
			'Kode Supplier'		 => $base->getLang('Kode Supplier'),
			'Supplier'		     => $base->getLang('Supplier'),
			'Alamat'		     => $base->getLang('Alamat'),
			'Kota'			     => $base->getLang('Kota'),
			'Kode Pos'		     => $base->getLang('Kode Pos'),
			'Telepon'		     => $base->getLang('Telepon'),
			'Kontak Person'		 => $base->getLang('Kontak Person'),
			'Hp'			     => $base->getLang('Hp'),
			'Keterangan'		 => $base->getLang('Keterangan'),
			'Total'			     => $base->getLang('Jumlah dipesan'),
			'Cari Data PO'		 => $base->getLang('Cari Data PO'),
			'No PO'			     => $base->getLang('No PO'),
			'Tanggal PO'		 => $base->getLang('Tanggal PO'),
			'Kode PO'		     => $base->getLang('Kode PO'),
			'VNO_PO'		     => $no_po,
			'VTGL_PO'		     => $tgl_po,
			'VNAMA_SUPPLIER'	 => $nama_supplier,
			'TP'			     => $tp,
			'VKODE_SUPPLIER'	 => $kode_supplier,
			'VNAMA_ITEM'		 => $nama_item,
		));

		if($tp=="supplier")
		{
			$tpl->assign(array(
				'DISPLAY_PO'		=> 'none',
				'DISPLAY_SUPPLIER'	=> '',				
			));
			$sql="SELECT *, '1' AS gcid, 'Rp' AS fmtcode, '1' AS curr_rate from mst_supplier WHERE lower(kode_supp) like '%%".strtolower($kode_supplier)."%%' and lower(nama_supp) like '%%".strtolower($nama_supplier)."%%' order by nama_supp";
			
			if(!empty($this->P))	$arr=$this->P;
			else if(!empty($this->Q))	$arr=$this->Q;
			foreach($arr as $k => $v){
							if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
				}
			$link .= $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			
			$p = new TeraNavbar($base,'row');
			$p->show_page_num=false;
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
				$tpl->assign('row',"<tr><td colspan='10'>Data tidak ditemukan</td></tr>");
			}
			$no=1*$arr['row']*30;
			$det=0;
            $i=1;
			while(!$rs->EOF)
			{
				if($rs->fields['stok_all']=="")$rs->fields['stok_all']=0;
				if($rs->fields['avail']=="")$rs->fields['avail']=0;
				$pilih='<input type="button" value="Pilih" onClick="choseData(\''.$rs->fields['kode_po'].'\',\''.$rs->fields['nama_supp'].'\',\''.$rs->fields['coid'].'\',\''.$rs->fields['gcid'].'\',\''.$rs->fields['fmtcode'].'\',\''.$rs->fields['curr_rate'].'\');">';
				$tpl->assignDynamic('row',array(
                    'VNO'            => $i++,
					'VKODE_SUPPLIER' => $rs->fields['coid'],
					'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
					'VALAMAT'		 => $rs->fields['alamat_supp'],
					'VKOTA'			 => $rs->fields['kota_supp'],
					'VKODE_POS'		 => $rs->fields['kode_pos'],
					'VKONTAK_PERSON' => $rs->fields['kontak_person'],
					'VTELEPON'		 => $rs->fields['tlp'],
					'VHP'			 => $rs->fields['hp'],
					'VKETERANGAN'	 => $rs->fields['ket'],
					'PILIH'			 => $pilih
				));
				$tpl->parseConcatDynamic('row');
				$rs->movenext();
			}
		}
		
		if($tp=="po"){
			$tpl->assign(array(
				'DISPLAY_PO'		=> '',
				'DISPLAY_SUPPLIER'	=> 'none',				
			));
			if($tgl_po!=""){
				$sqladd=" and date(spb.tgl_spbgb)='".$tgl_po."'";
			}
			if($no_po!=""){
				$sqladd.=" and lower(spb.kode_spbgb) like '%".strtolower($no_po)."%'";
			}
			if($nama_supplier!=""){
				$sqladd.=" and lower(b.nama_supp) like '%%".strtolower($nama_supplier)."%%'";
			}
			if($nama_item!=""){
				$sqladd.=" and lower(d.nama_brg) like '%%".strtolower($nama_item)."%%'";
			}
			/* OLD 17-03-2010
            $sql ="SELECT COALESCE(sum(gl.vol * get_isikecil(gl.kode_brg,spbd.kode_satuan)),0) as vol_terima,
                           MAX(spbd.banyak * get_isikecil(gl.kode_brg, spbd.kode_satuan))-
                           COALESCE(sum(gl.vol * get_isikecil(gl.kode_brg,spbd.kode_satuan)),0) sisa_pesan,
                           MAX(spbd.banyak * get_isikecil(gl.kode_brg,spbd.kode_satuan)) AS banyak,       
                           spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                           d.nama_brg,spb.totalall,spb.keterangan, spbd.gcid, curr.fmtcode, spbd.curr_rate  
                    FROM spb_gudang_besar spb 
                        LEFT JOIN mst_supplier b ON (spb.kode_supp=b.kode_supp)
                        JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id)
                        JOIN mst_barang d ON (d.kode_brg=spbd.kode_brg)
                        LEFT JOIN gl_transdetail gl ON (gl.gttid = 5 AND spbd.kode_brg=gl.kode_brg AND spb.kode_spbgb = gl.other_reff_code AND gl.kode_brg IS NOT NULL AND
                                gl.kode_gk IS NOT NULL AND
                                gl.vol IS NOT NULL AND
                                gl.reff_date IS NOT NULL AND
                                gl.kode_satuan IS NOT NULL)
                        LEFT JOIN gl_currency curr ON curr.gcid=spbd.gcid
                    GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,d.nama_brg,spb.totalall,spb.keterangan,b.kode_supp, b.coid, spbd.gcid, curr.fmtcode, spbd.curr_rate
                    HAVING MAX(spbd.banyak * get_isikecil(gl.kode_brg,
                    spbd.kode_satuan))-COALESCE(SUM(gl.vol * get_isikecil(gl.kode_brg,
                    spbd.kode_satuan)),0)>0
                    ORDER BY spb.kode_spbgb";  
             */
            $sql ="SELECT spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                           spb.keterangan, spbd.gcid, curr.fmtcode, spbd.curr_rate  
                    FROM spb_gudang_besar spb 
                        LEFT JOIN mst_supplier b ON (spb.kode_supp=b.kode_supp)
                        JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id)
                        JOIN mst_barang d ON (d.kode_brg=spbd.kode_brg)
                        LEFT JOIN gl_transdetail gl ON (gl.gttid = 5 AND spbd.kode_brg=gl.kode_brg AND spb.kode_spbgb = gl.other_reff_code AND 
																	gl.kode_brg IS NOT NULL AND
																	gl.kode_gk IS NOT NULL AND
																	gl.vol IS NOT NULL AND
																	gl.reff_date IS NOT NULL AND
																	gl.kode_satuan IS NOT NULL)
                        LEFT JOIN gl_currency curr ON curr.gcid=spbd.gcid
										WHERE 1=1 ".$sqladd."
                    GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,spb.keterangan,b.kode_supp, b.coid, spbd.gcid, curr.fmtcode, spbd.curr_rate
													HAVING MAX(spbd.banyak * get_isikecil(gl.kode_brg,spbd.kode_satuan))
																		-COALESCE(SUM(gl.vol * get_isikecil(gl.kode_brg,spbd.kode_satuan)),0)>0
                    ORDER BY spb.tgl_spbgb DESC";  
						
			if(!empty($this->P))	$arr=$this->P;
			else if(!empty($this->Q))	$arr=$this->Q;
			foreach($arr as $k => $v){
						if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
			}
			$link .= $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 


			$p = new TeraNavbar($base,'row');			
			$p->show_page_num=false;
		    $maxnum = 10;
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
				$tpl->assign('row2',"<tr><td colspan='10'>Data tidak ditemukan</td></tr>");
			}
			$no=1*$arr['row']*30;
			$det=0;
			while(!$rs->EOF)
			{
				if($rs->fields['stok_all']=="")$rs->fields['stok_all']=0;
				if($rs->fields['avail']=="")$rs->fields['avail']=0;
				$pilih='<input type="button" value="'.$base->getLang('Pilih').'" onClick="choseData(\''.$rs->fields['kode_spbgb'].'\',\''.$rs->fields['nama_supp'].'\',\''.$rs->fields['coid'].'\',\''.$rs->fields['gcid'].'\',\''.$rs->fields['fmtcode'].'\',\''.$rs->fields['curr_rate'].'\');">';
				$tpl->assignDynamic('row2',array(
					'VNAMA_ITEM'	 => $rs->fields['nama_brg'],
					'VKODE_PO'		 => $rs->fields['kode_spbgb'],
					'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
					'VTANGGAL_PO'	 => $dp->dbtstamp2string($rs->fields['tgl_spbgb']),
					'VTOTAL'		 => $this->format_money($base,$rs->fields['banyak']),
					'VKETERANGAN'	 => $rs->fields['keterangan_pr'],
					'PILIH'			 => $pilih,
				));
				$tpl->parseConcatDynamic('row2');
				$rs->movenext();
			}
		}
		$this->tpl = $tpl;
	} /*}}}*/
    
    
    function sub_farmasi_list_obat_supplier_rev($base) /*{{{*/
	{
		#$base->db->debug=true;   
		$tpl = $base->_get_tpl('farmasi_penerimaan_supplier_rev.html');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row2');
        
        $nama_supplier = $this->get_var('nama_supplier');
		$kode_supplier = $this->get_var('kode_supplier');
		$no_po         = $this->get_var('no_po');
		$tgl_po        = $this->get_var('tgl_po');
		$nama_item     = $this->get_var('nama_item');
        $tp            = $this->get_var('tp');
        $konsinyasi    = $this->get_var('konsinyasi');
        $is_log        = $this->get_var('is_log');
        
	    //if($_SESSION['userdata']->pid=='1')
		$tpl->assign(array(
			'Cari Data Supplier' => $base->getLang('Cari Data Supplier'),
			'Nama Supplier'		 => $base->getLang('Nama Supplier'),
			'Nama Item'		     => $base->getLang('Nama Item'),
			'CARI'			     => $base->getLang('Cari'),
			'Kode Supplier'		 => $base->getLang('Kode Supplier'),
			'Supplier'		     => $base->getLang('Supplier'),
			'Alamat'		     => $base->getLang('Alamat'),
			'Kota'			     => $base->getLang('Kota'),
			'Kode Pos'		     => $base->getLang('Kode Pos'),
			'Telepon'		     => $base->getLang('Telepon'),
			'Kontak Person'		 => $base->getLang('Kontak Person'),
			'Hp'			     => $base->getLang('Hp'),
			'Keterangan'		 => $base->getLang('Keterangan'),
			'Total'			     => $base->getLang('Jumlah dipesan'),
			'Cari Data PO'		 => $base->getLang('Cari Data PO'),
			'No PO'			     => $base->getLang('No PO'),
			'Tanggal PO'		 => $base->getLang('Tanggal PO'),
			'Kode PO'		     => $base->getLang('Kode PO'),
			'VNO_PO'		     => $no_po,
			'VTGL_PO'		     => $tgl_po,
			'VNAMA_SUPPLIER'	 => $nama_supplier,
			'TP'			     => $tp,
            'VKONSINYASI'        => $konsinyasi,
            'VIS_LOG'            => $is_log,
			'VKODE_SUPPLIER'	 => $kode_supplier,
			'VNAMA_ITEM'		 => $nama_item,
		));
      
		if($tp=="supplier")
		{
			$tpl->assign(array(
				'DISPLAY_PO'		=> 'none',
				'DISPLAY_SUPPLIER'	=> '',				
			));
			$sql="SELECT *, '1' AS gcid, 'Rp' AS fmtcode, '1' AS curr_rate from mst_supplier WHERE lower(kode_supp) like '%%".strtolower($kode_supplier)."%%' and lower(nama_supp) like '%%".strtolower($nama_supplier)."%%' order by nama_supp";
			
			if(!empty($this->P))	$arr=$this->P;
			else if(!empty($this->Q))	$arr=$this->Q;
			foreach($arr as $k => $v){
							if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
				}
			$link .= $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			
			$p = new TeraNavbar($base,'row');
			$p->show_page_num=false;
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
				$tpl->assign('row',"<tr><td colspan='10'>Data tidak ditemukan</td></tr>");
			}
			$no=1*$arr['row']*$maxnum;
			$det=0;
            $i=1;
            
			while(!$rs->EOF)
			{
				if($rs->fields['stok_all']=="")$rs->fields['stok_all']=0;
				if($rs->fields['avail']=="")$rs->fields['avail']=0;
				$pilih='<input type="button" id="pilih" value="Pilih">';
				$tpl->assignDynamic('row',array(
                    'VNO'            => $i++,
					'VCOID'          => $rs->fields['coid'],
                    'VKODE_SUPP'     => $rs->fields['kode_supp'],   
					'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
					'VALAMAT'		 => $rs->fields['alamat_supp'],
					'VKOTA'			 => $rs->fields['kota_supp'],
					'VKODE_POS'		 => $rs->fields['kode_pos'],
					'VKONTAK_PERSON' => $rs->fields['kontak_person'],
					'VTELEPON'		 => $rs->fields['tlp'],
					'VHP'			 => $rs->fields['hp'],
					'VKETERANGAN'	 => $rs->fields['ket'],
					'PILIH'			 => $pilih
				));
				$tpl->parseConcatDynamic('row');
				$rs->movenext();
			}
		}
		
		if($tp=="po"){
			$tpl->assign(array(
				'DISPLAY_PO'		=> '',
				'DISPLAY_SUPPLIER'	=> 'none',				
			));
			if($tgl_po!=""){
				$sqladd=" and date(spb.tgl_spbgb)='".$tgl_po."'";
			}
			if($no_po!=""){
				$sqladd.=" and lower(spb.kode_spbgb) like '%".strtolower($no_po)."%'";
			}
			if($nama_supplier!=""){
				$sqladd.=" and lower(b.nama_supp) like '%".strtolower($nama_supplier)."%'";
			}
			if($nama_item!=""){
				$sqladd.=" and lower(d.nama_brg) like '%".strtolower($nama_item)."%'";
			}
			$addJOIN = "";
            if($konsinyasi=='yes')
                $addJOIN = "INNER JOIN mst_kel_brg c ON (c.kel_brg = d.kel_brg AND c.is_consignee='t')";
            
            if($is_log=='t')
                $addJOIN2 = " AND gol.is_log='t'";
            else
                $addJOIN2 = " AND (gol.is_log='f' OR gol.is_log IS NULL)";
            
            $sqlold =" SELECT spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                           spb.keterangan, spbd.gcid, spbd.curr_rate, curr.fmtcode,spb.po_id, spb.modify_time
                    FROM spb_gudang_besar_d spbd 
                    INNER JOIN spb_gudang_besar spb ON (spb.po_id = spbd.po_id)
                    LEFT JOIN mst_supplier b ON (spb.kode_supp=b.kode_supp)
                    INNER JOIN mst_barang d ON (d.kode_brg=spbd.kode_brg)
                    INNER JOIN mst_golongan gol ON (gol.kode_golongan=d.kode_golbrg {$addJOIN2}) 
                    {$addJOIN}
                    LEFT JOIN gl_currency curr ON curr.gcid=spbd.gcid
                    LEFT JOIN (SELECT other_reff_code, kode_brg, kode_satuan, SUM(vol) as jumlah_terima
                               FROM gl_transdetail 
                               WHERE gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND vol NOTNULL AND 
                                     kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
                               GROUP BY other_reff_code,kode_brg, kode_satuan) gl ON 
                    (gl.other_reff_code = spb.kode_spbgb AND spbd.kode_brg = gl.kode_brg)
                    WHERE 1=1 {$sqladd}
                    GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                           spb.keterangan, spbd.gcid, spbd.curr_rate, curr.fmtcode, spb.modify_time
                    HAVING MAX((spbd.banyak * get_isikecil(spbd.kode_brg,spbd.kode_satuan))
                                        -(COALESCE(gl.jumlah_terima * get_isikecil(gl.kode_brg,gl.kode_satuan),0)))>0
                    ORDER BY spb.tgl_spbgb DESC";  

      $sql = "
            SELECT 
          DISTINCT ON (aa.kode_spbgb,aa.tgl_spbgb,aa.nama_supp,aa.kode_supp, aa.coid,
                                     aa.keterangan, aa.gcid, aa.curr_rate, aa.fmtcode)
                                     
          aa.kode_spbgb,aa.tgl_spbgb,aa.nama_supp,aa.kode_supp, aa.coid,
                                     aa.keterangan, aa.gcid, aa.curr_rate, aa.fmtcode,aa.po_id

          FROM
          (
          SELECT 
           spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                                     spb.keterangan, spbd.gcid, spbd.curr_rate, curr.fmtcode
                                     ,spbd.kode_brg,SUM(spbd.banyak * get_isikecil(spbd.kode_brg,spbd.kode_satuan)) AS jml,spb.po_id
                              FROM spb_gudang_besar_d spbd 
                              INNER JOIN spb_gudang_besar spb ON (spb.po_id = spbd.po_id)
                              LEFT JOIN mst_supplier b ON (spb.kode_supp=b.kode_supp)
                              INNER JOIN mst_barang d ON (d.kode_brg=spbd.kode_brg)
                              INNER JOIN mst_golongan gol ON (gol.kode_golongan=d.kode_golbrg  {$addJOIN2})                     
                              {$addJOIN}
                              LEFT JOIN gl_currency curr ON curr.gcid=spbd.gcid
                              WHERE 1=1 and lower(spb.kode_spbgb) not ilike '%%xpo%%' {$sqladd}
                              GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                                     spb.keterangan, spbd.gcid, spbd.curr_rate, curr.fmtcode
                                     ,spbd.kode_brg,spb.po_id
          ) aa
          WHERE aa.jml-coalesce((SELECT SUM(bb.vol*get_isikecil(bb.kode_brg,bb.kode_satuan)) FROM gl_transdetail bb
          WHERE bb.gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL
          AND bb.kode_brg=aa.kode_brg AND bb.vol>0 AND bb.gttid_sub_type<>'bonus' 
          AND bb.other_reff_code = aa.kode_spbgb),0) >0
      ";
					
			if(!empty($this->P))	$arr=$this->P;
			else if(!empty($this->Q))	$arr=$this->Q;
			foreach($arr as $k => $v){
						if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
			}
			$link .= $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
      $first_run = false;
      if ($nama_item == '' && $no_po == '' && $tgl_po == '' && $nama_supplier == '')
      {
        $first_run = true;
        $sql = "SELECT 1 where 1=2";
      }
      else
      {
      //echo "<pre>$sql</pre>";exit;
      }


			$p = new TeraNavbar($base,'row');			
			$p->show_page_num=false;
		    $maxnum = 10;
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
        if ($first_run) $msg = "<font color=red><Strong>Minimal salah satu dari No. PO, Nama Item, Tgl. PO, Nama Supplier harus diisi</strong></font>";
        else $msg = "Data tidak ditemukan";
				$tpl->assign('row2',"<tr><td colspan='10'>$msg</td></tr>");
			}
			$no=1*$arr['row']*30;
			$det=0;
            
			while(!$rs->EOF)
			{
				if($rs->fields['stok_all']=="")$rs->fields['stok_all']=0;
				if($rs->fields['avail']=="")$rs->fields['avail']=0;
				$pilih='<input type="button" id="pilih" value="'.$base->getLang('Pilih').'">';
				$tpl->assignDynamic('row2',array(
					'VNAMA_ITEM'	 => $rs->fields['nama_brg'],
					'VKODE_PO'		 => $rs->fields['kode_spbgb'],
					'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
					'VTANGGAL_PO'	 => date('d-m-Y',strtotime($rs->fields['tgl_spbgb'])),
					'VTOTAL'		 => $this->format_money($base,$rs->fields['banyak']),
					'VKETERANGAN'	 => $rs->fields['keterangan_pr'],
                    'VMODIFY_TIME'   => $rs->fields['modify_time'],
					'PILIH'			 => $pilih,
				));
				$tpl->parseConcatDynamic('row2');
				$rs->movenext();
			}
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_is_alive($base) /*{{{*/
    {
        $po_id    = $this->get_var('po_id');
		$kode     = $this->get_var('kode');
		$jml      = $this->get_var('jml');
		$harga    = $this->get_var('hrg');
		$sudah    = $this->get_var('sudah');
		
		$adasemua = true;
		
		$kodespbgb_d=explode(":",$kode);
		$vjml=explode(":",$jml);
		$vharga=explode(":",$harga);
		$vsudah=explode(":",$sudah);
		 
		/*print_r($kodespbgb_d);
		print_r($vjml);
		print_r($vharga);
		print_r($vsudah);*/
		
        $sql = "select coalesce(kode_spbgb,'-') as kode FROM spb_gudang_besar where po_id=".$po_id; 
		
        $rs = $base->dbQuery($sql);
        $dtJSON = array();
        if($rs->EOF) {$dtJSON = array('status'=>'0');}
        else
        {   
            
			foreach($kodespbgb_d as $k=>$v)
			{
				if ($v!=0)
				{
					$sql = "select * FROM spb_gudang_besar_d where kode_spbgb_d=".$v; 
					$rsd = $base->dbQuery($sql);
					if($rsd->EOF)
					{	$adasemua=false;
						break;
					}
					else
					{	if ((($vjml[$k]+$vsudah[$k]) > $rsd->fields['banyak']) || (round($vharga[$k]) > round($rsd->fields['harga_satuan'])))
						{	$adasemua=false;
							break;
						}
					}
				}
				
			}
			if($adasemua==false){$dtJSON = array('status'=>'0');}
			else {$dtJSON = array('status'=>'1');}
        }
            
        die(json_encode($dtJSON));
    }/*}}}*/
	
	
	function sub_cek_supp_konsinyasi($base) /*{{{*/
    {
        $kode_supp   = $this->get_var('kode_supp');
		$kodebrg     = $this->get_var('kode_brg');
		$beda 		 = false;
		
		$kode_brg=explode(":",$kodebrg);
		 
		#print_r($kode_brg);
		/*print_r($vjml);
		print_r($vharga);
		print_r($vsudah);*/
		#$base->db->debug=true;
		$coid=$base->db->getOne("select coid from mst_supplier where kode_supp='".$kode_supp."'");
		
		$dtJSON = array('status'=>'0');
       	foreach($kode_brg as $k=>$v)
			{
				if ($k!=0)
				{
					$sql = "select * FROM gl_transdetail where 
					gttid=5 and kode_brg is not NULL and vol IS NOT NULL and kode_satuan IS NOT NULL  
					AND kode_brg='".$v."' order by gltdid limit 1"; 
					
					$rsd = $base->dbQuery($sql);
					if($rsd->EOF)
					{	$beda=false;
						break;
					}
					else
					{	
						if ($coid != $rsd->fields['coid'])
						{	
							$beda=true;
							$nama_brg=$base->db->getOne("select nama_brg from mst_barang where kode_brg='".$v."'");
							$nama_supp=$base->db->getOne("select nama_supp from mst_supplier where coid=".$rsd->fields['coid']);
							break;
						}
					}
				}
				
			}
			if($beda==false){$dtJSON = array('status'=>'0');}
			else {
				$dtJSON = array(
						'status'	=>'1',
						'nama_supp'	=>$nama_supp,
						'nama_brg'	=>$nama_brg,
					);
			}
   
        die(json_encode($dtJSON));
    }/*}}}*/
	
    function sub_farmasi_update_penerimaan($base)
    {
        $gltid = $this->get_var('id');
        
        $no_faktur = $this->get_var('no_faktur');
        
        $tgl_faktur = $this->get_var('tgl_faktur');
        
        $tgl_jatuh_tempo = $this->get_var('tgl_jatuh_tempo');
        
        $ket = $this->get_var('ket');
        
        $no_po = $this->get_var('no_po');
        
        #$base->db->debug =true;
        
        $base->db->beginTrans();
        
        $ok = $base->dbQuery("UPDATE gl_transdetail SET other_code='".$no_faktur."', other_date='".$tgl_faktur."' WHERE gltid=".$gltid);
        
        if($ok)
        $ok = $base->dbQuery("UPDATE gl_trans SET description='".$ket."', other_code='".$no_faktur."', other_date='".$tgl_faktur."', reff_date='".$tgl_jatuh_tempo."' WHERE gltid=".$gltid);
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUGCX");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
            
            echo"<script>
                     alert('Data berhasil disimpan !');
                     window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=f');
                 </script>";
        }
        else
        {
            $base->db->rollbackTrans();
            
            echo"<script>
                     alert('Data GAGAL disimpan !');
                     window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=f');
                 </script>";
        }
    }
}
?>
