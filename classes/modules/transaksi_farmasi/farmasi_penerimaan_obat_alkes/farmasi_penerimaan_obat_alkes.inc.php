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
        // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('farmasi_list_penerimaan_obat_alkes.html');
        //$tpl->defineDynamicBlock('row');
            $dp = new dateparse;
        
    $kode_penerimaan = $this->get_var('kode_penerimaan');
    $kode_po = $this->get_var('kode_po');
        $xls                 = $this->get_var('xls');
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
        $from            = $this->get_var('from');
        $is_inpatient    = $this->get_var('is_inpatient');
        
        if ($xls == 'yes')
    {
      // $tpl->defineDynamicBlock(array('row','row_d','xlshide'));
      // $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=farmasi_list_penerimaan_obat_alkes_excel.xls');
        $tpl = $base->_get_tpl('farmasi_list_penerimaan_obat_alkes_excel.html');
        // CSS. dadan 2006-08-31
        $filename   = $base->kcfg['basedir']."/images/style.css";
        $fd         = fopen ($filename, "r");
        $css        = fread ($fd, filesize ($filename));
        fclose ($fd);
        $tpl->assign('STYLE.CSS'    , $css);
      // header('content-type: application/vnd.ms-excel');
      // header('Content-Disposition: attachment; filename=listPenerimaan_barang.xls');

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
    }
    $tpl->defineDynamicBlock(array('row','row_d','xlshide'));
      
        
        $sql = "SELECT c.nama_supp,c.nama_supp FROM mst_supplier c GROUP BY c.nama_supp ORDER BY c.nama_supp";
        $rst = $base->dbquery($sql);

        $title = ($is_log=='t') ? $base->getLang('List Penerimaan Logistik Umum') : $base->getLang('Laporan Penerimaan Obat/Alkes');
        if ($is_log != 't') $title .= ' ' . $base->getLang(($is_inpatient == 't' ? 'Rawat Inap' : 'Rawat Jalan'));
			  if ($is_log == 't') $title .= ' ' . $base->getLang(($is_inpatient == 't' ? 'Asset' : 'Umum'));
        
        $tpl->assign(array(
            'TITLE1'                 => $title,
            'CARI'                   => $base->getLang('Cari'),
            'Tampilkan Berdasarkan'  => $base->getLang('Tampilkan Berdasarkan'),
            'Kode Penerimaan'        => $base->getLang('Kode Penerimaan'),
            'No Faktur'              => $base->getLang('No Faktur'),
            'Tanggal Awal'           => $base->getLang('Tanggal Awal'),
            'Tanggal Akhir'          => $base->getLang('Tanggal Akhir'),
            'Periode'                => $base->getLang('Periode'),
            'Kode Terima'            => $base->getLang('Kode Terima'),
            'Tgl Terima'             => $base->getLang('Tgl Terima'),
            'Qty'                    => $base->getLang('Qty'),
            'Sat'                               => $base->getLang('Sat'),
            'VKODE_PENERIMAAN'       => $kode_penerimaan,
            'VNOFAKTUR'              => $no_faktur,
            'VTGL_TERIMA1'           => $VTGL_TERIMA1,
            'VTGL_TERIMA2'           => $VTGL_TERIMA2,
            'VBATCH'                 => $batch,
            'VKODE_PO'                 => $kode_po,
            'VIS_LOG'                => $is_log,
            'VNAMABARANG'            => $vnamabarang,
            'nama_supp'          => $nama_supp,
            'VPBF'                   => $rst->getMenu2('nama_supp',$nama_supp,true,false,0,"class='textbox' id='nama_supp'"),
            'NEW'                    => $base->getLang('Baru'),
            'Tgl Faktur'             => $base->getLang('Tgl Faktur'),
            'Asal Barang'            => $base->getLang('Asal Barang'),
            'Cara Bayar'             => $base->getLang('Cara Bayar'),
            'Supplier'               => $base->getLang('Supplier'),
            'Keterangan'             => $base->getLang('Keterangan'),
            'Penerima'               => $base->getLang('Penerima'),
            'Nomor PO'               => $base->getLang('Nomor PO'),
            'Harga Satuan'           => $base->getLang('Harga Satuan'),
            'PBF'                    => $base->getLang('PBF'),
            'Kode Barang'                       => $base->getLang('Kode Barang'),
            'Nama Barang'            => $base->getLang('Nama Barang'),
            'SID'                    => MYSID,
            'VMOD'                   => ($from=='purchas')?'list_ttb&from=purchas':'farmasi_list_penerimaan_obat_alkes',
            'VFROM'                  => $from,
            'VSHOW'                  => ($from=='purchas')?'none':'',
            'VIS_INPATIENT'          => $is_inpatient,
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

				$is_inpatient_txt = $is_inpatient == 't' ? 'inpatient' : 'outpatient';
        if($is_log=='t') {
						$is_inpatient_txt .= '-log';
            $addJOIN .=" AND b.is_logistik='t'";
        } else {
            $addJOIN .=" AND b.is_logistik='f'";
        }
				$sql_add .= " AND glt.other_text = '$is_inpatient_txt'";

        
        if ($xls == 'yes') {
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
								-- , (select gl.other_text from gl_transdetail gl WHERE a.reff_code = gl.log_data AND gl.gttid_type = 1) AS faktur_pajak -- komen_faktur_pajak
								, a.other_data AS ket_item
            FROM gl_transdetail a 
            LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
            INNER JOIN  gl_trans glt ON (a.gltid=glt.gltid)
            INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg $addJOIN) 
            LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
      ---- (lambat) LEFT JOIN gl_transdetail gl ON a.reff_code = gl.log_data AND gl.gttid_type = 1
            WHERE a.gttid=5 AND a.gttid_type=1  AND date(a.trans_date) BETWEEN DATE('$tgl1_query') AND DATE('$tgl2_query')
                         $sql_add
            ORDER BY glt.trans_date DESC, b. nama_brg";
        }else{
            $sql = "SELECT a.trans_date AS tgl,c.nama_supp AS pbf,a.gltid,SUM(a.other_value) as discount,SUM(a.debet) as sub_total,
                        a.other_date AS tglfaktur,glt.other_value as ppn,glt.other_data as materai,a.other_code AS faktur,a.reff_code AS kode,
                        d.name_real AS by,a.other_reff_code AS po,a.gltid, 
                        -- (select gl.other_text from gl_transdetail gl WHERE a.reff_code = gl.log_data AND gl.gttid_type = 1) AS faktur_pajak, -- komen_faktur_pajak
                        a.other_data AS ket_item,glt.kode_gk,glt.description
                FROM gl_transdetail a 
                LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
                INNER JOIN  gl_trans glt ON (a.gltid=glt.gltid)
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg $addJOIN) 
                LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                WHERE a.gttid=5 AND a.gttid_type=1  AND date(a.trans_date) BETWEEN DATE('$tgl1_query') AND DATE('$tgl2_query')
                      $sql_add
                GROUP BY a.trans_date,c.nama_supp,a.gltid,a.other_date,glt.other_value,glt.other_data,a.other_code,a.reff_code,d.name_real,
                a.other_reff_code,a.other_data,glt.trans_date,glt.kode_gk,glt.description
                ORDER BY glt.trans_date DESC";
        }

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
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
            $tpl->assign('row','<tr><td align="left" colspan="18">Tidak ada data</td></tr>');
        } 
        $no=1*$arr['row']*30;
        $det=0;
        $kode = "";
        
        if ($xls == 'yes') {
            while(!$rs->EOF)
        {
            $no++;
            $det++;
            if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
            $no_po = $rs->fields['po'];
            $id_brg = $rs->fields['kode_brg'];
            $id = $rs->fields['gltid'];
                        
            //$pilih="<input type=\"button\" value=\"Detail\" onclick=\"document.location.replace('index.php?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=$id&no_po=$no_po&id_brg=$id_brg&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');\">";
            if($from=='purchas'){
                $pilih="<input class=\"btn btn-default\" type=\"button\" value=\"Print\" onclick=\"NewWindow('index.php?mod=print_penerimaan_rev&gltid=".$rs->fields['gltid']."&from=AP&".MYSID."','view_ttb',800,900,'yes');\">";
            }else{
                $pilih = "<input class=\"btn btn-default\" type=\"button\" value=\"Detail\" onclick=\"document.location.replace('index.php?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=$id&no_po=$no_po&id_brg=$id_brg&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');\">";
            }
            
            if($kode!=$rs->fields['kode'])
            {
                $tpl->assignDynamic('row',array(            
                    'PILIH'         => $pilih,
                    'VKODE_TERIMA'  => $rs->fields['kode'],
                    #'VTGL_TERIMA'  => date('d-m-Y H:i:s',strtotime($rs->fields['tgl'])),
                    'VTGL_TERIMA'   => $xls == 'yes' ? $rs->fields['tgl'] : $dp->dbtstamp2stringlong($rs->fields['tgl']),
                    #'VTGLFAKTUR'   => $rs->fields['tglfaktur'],
                    'VTGLFAKTUR'    => $xls == 'yes' ? $rs->fields['tglfaktur'] : $dp->dbtstamp2string($rs->fields['tglfaktur']),
                    'VNOFAKTUR'     => $rs->fields['faktur'],
            'VFAKTUR_PAJAK' => $rs->fields['faktur_pajak'],
                    'VNO_PO'        => $rs->fields['po'],
                    'VPBF'          => $rs->fields['pbf'],
                    'VPENERIMA'     => $rs->fields['by']
                ));
            }
            else
            {
                $tpl->assignDynamic('row',array(            
                    'PILIH'         => "",
                    'VKODE_TERIMA'  => "",
                    'VTGL_TERIMA'   => "",
                    'VTGLFAKTUR'    => "",
                    'VNOFAKTUR'     => "",
            'VFAKTUR_PAJAK' => "",
                    'VNO_PO'        => "",
                    'VPBF'          => "",
                    'VPENERIMA'     => ""
                ));
            }
            
            $jml_harga = 1*$rs->fields['qty']*$rs->fields['hrgsat'];
            
            $tpl->assignDynamic('row',array(            
                'VKODE'         => $rs->fields['kode_brg'],
                'VITEM'         => $rs->fields['item'],
                'VBATCH'        => $rs->fields['other_text'],
                'VQTY'          => $rs->fields['qty']*1,
                'VSAT'          => $rs->fields['kode_satuan'],
                'VJML_HARGA' => ($xls == 'yes') ? number_format($jml_harga,2,',','') : $this->format_money($base,$jml_harga),
                'VHARGASATUAN'  => ($xls == 'yes') ? number_format($rs->fields['hrgsat'],2,',','') : $this->format_money($base,$rs->fields['hrgsat']),
                'VASL_BUY'      => $rs->fields['ket_item'],
                'VKETERANGAN'   => $rs->fields['descr']
                //'VA'          => $this->format_money($base,$rs->fields['ppn']),
                //'VB'          => $this->format_money($base,$rs->fields['discount']),
                //'VC'          => $this->format_money($base,$rs->fields['materai']),
                //'VD'          => $this->format_money($base,$rs->fields['sub_total']),
                //'VE'          => $this->format_money($base,($rs->fields['materai']+$rs->fields['sub_total']+$rs->fields['ppn'])-$rs->fields['discount']), 
            ));
            
            $kode = $rs->fields['kode'];
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        }else{
            while(!$rs->EOF)
            {
                $no++;
                $det++;
                if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
                $no_po = $rs->fields['po'];
                $id_brg = $rs->fields['kode_brg'];
                $id = $rs->fields['gltid'];
                            
                //$pilih="<input type=\"button\" value=\"Detail\" onclick=\"document.location.replace('index.php?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=$id&no_po=$no_po&id_brg=$id_brg&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');\">";
                if($from=='purchas'){
                    $pilih="<input class=\"btn btn-small btn-default\" type=\"button\" value=\"Print\" onclick=\"NewWindow('index.php?mod=print_penerimaan_rev&gltid=".$rs->fields['gltid']."&from=AP&".MYSID."','view_ttb',800,900,'yes');\">";
                }else{
                    $pilih = "<input class=\"btn btn-small btn-default\" type=\"button\" value=\"Detail\" onclick=\"document.location.replace('index.php?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=$id&no_po=$no_po&id_brg=$id_brg&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');\">";
                }
                
                $jml_harga = 1*$rs->fields['qty']*$rs->fields['hrgsat'];
                
                $tpl->assignDynamic('row',array(    
                    'PILIH'         => $pilih,
                    'VKODE_TERIMA'  => $rs->fields['kode'],
                    'VTGL_TERIMA'   => $xls == 'yes' ? $rs->fields['tgl'] : $dp->dbtstamp2stringlong($rs->fields['tgl']),
                    'VTGLFAKTUR'    => $xls == 'yes' ? $rs->fields['tglfaktur'] : $dp->dbtstamp2string($rs->fields['tglfaktur']),
                    'VNOFAKTUR'     => $rs->fields['faktur'],
                    'VFAKTUR_PAJAK' => $rs->fields['faktur_pajak'],
                    'VNO_PO'        => $rs->fields['po'],
                    'VPBF'          => $rs->fields['pbf'],
                    'VPENERIMA'     => $rs->fields['by'],       
                    'GLTID'         => $rs->fields['gltid'],
                    'IS_LOG'            => $is_log,
                    'VKODE'         => $rs->fields['kode_brg'],
                    'VITEM'         => $rs->fields['item'],
                    'VBATCH'        => $rs->fields['other_text'],
                    'VQTY'          => $rs->fields['qty']*1,
                    'VSAT'          => $rs->fields['kode_satuan'],
                    'VGUDANG'           => $base->dbGetone("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = ".$rs->fields['kode_gk']),
                    'VTOTAL' => ($xls == 'yes') ? number_format($rs->fields['sub_total']+$rs->fields['ppn'],2,',','') : $this->format_money($base,$rs->fields['sub_total']+$rs->fields['ppn']),
                    'VJML_HARGA' => ($xls == 'yes') ? number_format($jml_harga,2,',','') : $this->format_money($base,$jml_harga),
                    'VHARGASATUAN'  => ($xls == 'yes') ? number_format($rs->fields['hrgsat'],2,',','') : $this->format_money($base,$rs->fields['hrgsat']),
                    'VASL_BUY'      => $rs->fields['ket_item'],
                    'VKETERANGAN'   => $rs->fields['description'],
                    'VIS_INPATIENT'            => $is_inpatient,
                ));
                
                $kode = $rs->fields['kode'];
                
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign('JUM',$det);

        //NEW DETAIL BARANG
        if ($xls == 'yes') {
            $sql = 'SELECT 1=2';
        }else{
            $sql = "SELECT a.trans_date AS tgl,b.kode_brg,b.nama_brg AS item,a.vol AS qty,a.kode_satuan,
                        (CASE WHEN (a.vol IS NULL) OR (a.vol=0) THEN 0 ELSE (a.debet/a.vol) END) AS hrgsat,
                        c.nama_supp AS pbf,a.gltid,a.other_value as discount,a.debet as sub_total,
                        a.other_date AS tglfaktur,glt.other_value as ppn,glt.other_data as materai, 
                        a.other_code AS faktur,a.reff_code AS kode,a.detailnote AS descr,format_id_date(a.reff_date) AS expdate,
                        d.name_real AS by,a.other_reff_code AS po, a.other_text,a.gltid, 
                        -- (select gl.other_text from gl_transdetail gl WHERE a.reff_code = gl.log_data AND gl.gttid_type = 1) AS faktur_pajak, -- komen_faktur_pajak
                        a.other_data AS ket_item
                FROM gl_transdetail a 
                LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
                INNER JOIN  gl_trans glt ON (a.gltid=glt.gltid)
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg $addJOIN) 
                LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                WHERE a.gttid=5 AND a.gttid_type=1  AND date(a.trans_date) BETWEEN DATE('$tgl1_query') AND DATE('$tgl2_query')
                      $sql_add
                ORDER BY glt.trans_date DESC, b. nama_brg";
        }
        $rs = $base->dbQuery($sql);

        if($rs->EOF)
        {
            $tpl->assign('row_d','');
        }

        while(!$rs->EOF)
        {   
            $jml_harga = 1*$rs->fields['qty']*$rs->fields['hrgsat'];
             $tpl->assignDynamic('row_d',array(
                'GLTID'         => $rs->fields['gltid'],
                'VKODE'         => $rs->fields['kode_brg'],
                'VITEM'         => $rs->fields['item'],
                'VBATCH'        => $rs->fields['other_text'],
                'VQTY'          => $rs->fields['qty']*1,
                'VSAT'          => $rs->fields['kode_satuan'],
                'VJML_HARGA' => ($xls == 'yes') ? number_format($jml_harga,2,',','') : $this->format_money($base,$jml_harga),
                'VHARGASATUAN'  => ($xls == 'yes') ? number_format($rs->fields['hrgsat'],2,',','') : $this->format_money($base,$rs->fields['hrgsat']),
                'VKETERANGAN'   => $rs->fields['descr']
             ));
            $tpl->parseConcatDynamic('row_d');
            $rs->movenext();
        }

        //NEW DETAIL BARANG
        
        // if ($xls == 'yes')
     //    {
     //      $tpl->assign("PREVNEXT"," ");  
     //      $newtpl->assign("PREVNEXT"," ");  
     //      $newtpl->assign('ONE',$tpl,'template');
     //      $newtpl->parseConcat();
     //      $newtpl->assign('ONE','</body></html>');
     //      $newtpl->parseConcat();
     //      $newtpl->echoParsedPage();
     //      exit;
     //    }
        
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_list_expired_barang($base)
    {
      $tpl = $base->_get_tpl('list_expired_barang.html');
      $tpl->defineDynamicBlock('row');
     $sql = "SELECT a.kode_brg,b.nama_brg,a.reff_date,c.trans_date as tanggal_terima,c.reff_name as kode_po
      ,(a.vol*x.isikecil) as jumlah_terima,a.vol as terima_asli,a.kode_satuan as satuan_terima,b.kode_satuan as satuan_kecil
      ,
    (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2) = 0
        THEN 0 ELSE
      (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2
    AND (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) < '0 days'
    )
      END) as jumlah_terima_retur,(CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2) = 0
        THEN 0 ELSE
      (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2)
      END) as jumlah_retur
      ,u.reff_date as tanggal_expired_new
 

      FROM gl_transdetail a
JOIN mst_barang b on a.kode_brg = b.kode_brg
JOIN gl_trans c on a.gltid = c.gltid
join barang_satuan x on (a.kode_brg = x.kode_brg and a.kode_satuan = x.kode_satuan)
LEFT JOIN
(SELECT q.reff_date,q.kode_brg from gl_transdetail q 
      where q.kode_gk = 1 and q.reff_kode_gk = -2 and q.vol > 0
      /*AND (cast(date(now())as timestamp) - cast(TO_CHAR(q.reff_date,'yyyy')||'-'||TO_CHAR(q.reff_date,'mm')|| '-' ||TO_CHAR(q.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(q.reff_date,'yyyy')||'-'||TO_CHAR(q.reff_date,'mm')|| '-' ||TO_CHAR(q.reff_date,'dd') as timestamp)) < '0 days')*/)
      u on u.kode_brg = a.kode_brg
--left join (SELECT p.vol as retur,p.kode_brg from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(now())) o on o.kode_brg = a.kode_brg
WHERE a.gttid = 5 --and a.gttid_type = 1
/*AND a.kode_brg not in(SELECT p.kode_brg from gl_transdetail p 
join gl_trans c on p.gltid = c.gltid
and c.kode_gk = -2)*/
AND (
    (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) < '0 days'
    AND(
    (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) < '0 days'
    OR u.reff_date is null))
/*AND (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg) = 0
        THEN 0 ELSE
      (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2)
      END) < (a.vol*x.isikecil)*/
      AND   (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2) = 0
        THEN 0 ELSE
      (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2)
      END) <=  (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2) = 0
        THEN 0 ELSE
      (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2
        AND (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) < '0 days'
        )
      END) 

ORDER BY date(c.trans_date) DESC";
        
        $sql = "select * from (
                            SELECT a.kode_brg,b.nama_brg,a.reff_date,c.trans_date as tanggal_terima,c.reff_name as kode_po,
                                (a.vol*x.isikecil) as jumlah_terima,a.vol as terima_asli,a.kode_satuan as satuan_terima,
                                    b.kode_satuan as satuan_kecil,
                                (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2) = 0
                                         THEN 0 ELSE
                                            (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2
                                        AND (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) > '- 180 days' 
                                                    and (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) < '0 days'
                                    )
                                END) as jumlah_terima_retur,
                                    (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2) = 0
                                        THEN 0 ELSE
                                            (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2)
                                    END) as jumlah_retur,
                                    u.reff_date as tanggal_expired_new
                            FROM gl_transdetail a
                                    JOIN mst_barang b on a.kode_brg = b.kode_brg
                                    JOIN gl_trans c on a.gltid = c.gltid
                                    join barang_satuan x on (a.kode_brg = x.kode_brg and a.kode_satuan = x.kode_satuan)
                                LEFT JOIN
                                (SELECT q.reff_date,q.kode_brg from gl_transdetail q 
                                        where q.kode_gk = 1 and q.reff_kode_gk = -2 and q.vol > 0
                                            and q.vol is not null and q.kode_brg is not null and q.kode_satuan is not null 
                                            and q.reff_date is not null and q.kode_gk is not null) u on u.kode_brg = a.kode_brg
                            WHERE a.gttid = 5 and a.vol is not null 
                                    and a.kode_brg is not null and a.kode_satuan is not null 
                                    and a.reff_date is not null and a.kode_gk is not null 
                                    AND (
                                            (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) > '- 180 days' and 
                                            (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) < '0 days'
                                            AND(
                                                 (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) > '- 180 days' and 
                                                 (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) < '0 days'
                                                 OR u.reff_date is null
                                            )
                                )
                                    AND (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2 and p.vol is not null 
                                    and p.kode_brg is not null and p.kode_satuan is not null 
                                    and p.reff_date is not null and p.kode_gk is not null) = 0
                                                 THEN 0 ELSE
                                                 (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2 and p.vol is not null 
                                                                    and p.kode_brg is not null and p.kode_satuan is not null 
                                                                    and p.reff_date is not null and p.kode_gk is not null)
                                            END) 
                                            <= 
                                            (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2 and p.vol is not null 
                                    and p.kode_brg is not null and p.kode_satuan is not null 
                                    and p.reff_date is not null and p.kode_gk is not null) = 0
                                                 THEN 0 ELSE (
                                                     SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2
                                                        AND (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) > '- 180 days' 
                                                                    and (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) < '0 days' and p.vol is not null 
                                                                    and p.kode_brg is not null and p.kode_satuan is not null 
                                                                    and p.reff_date is not null and p.kode_gk is not null
                                                 )
                                        END) 
                            ORDER BY date(c.trans_date) DESC
                        ) xx
                        order by (CASE WHEN xx.jumlah_retur <> 0 THEN xx.tanggal_expired_new ELSE xx.reff_date END) ASC, date(xx.tanggal_terima) DESC
                        ";
        // echo "<pre>".$sql."</pre>";

       $rs = $base->dbquery($sql);

       if($rs->EOF)
       {
         $tpl->assign('row','<tr><td colspan="9" align="center">Tidak ada data</td></tr>');
       }
       else
       {
        $no = 1;
         while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
            'VNO' => $no,
            'VKD_BARANG'=> $rs->fields['kode_brg'],
            'VNM_BARANG'=> $rs->fields['nama_brg'],
            'VEXPIRED_BARANG'=>($rs->fields['jumlah_retur']!=0) ? $rs->fields['tanggal_expired_new']: date('d F Y',strtotime($rs->fields['reff_date'])),
            'VTGL_TERIMA'   => date('d F Y',strtotime($rs->fields['tanggal_terima'])),
            'VPO'=> $rs->fields['kode_po'],
            'VKODE_SATUAN_TERIMA' => $rs->fields['satuan_terima'],
            'VJML_TERIMA_ASLI'=> $rs->fields['terima_asli'],
            'VKODE_SATUAN_ASLI'=> $rs->fields['satuan_kecil'],
            'VJML_TERIMA'=> $rs->fields['jumlah_terima'], 
            'VJML_RETUR' => $rs->fields['jumlah_retur'],
            'VJML_SISA'=> $rs->fields['jumlah_terima_retur'],//-$rs->fields['jumlah_retur'],

            )); 

            $tpl->parseConcatDynamic('row');
            $no++;
            $rs->moveNext();

        }
       }

      $this->tpl = $tpl;
    
    }

    
    function sub_get_expired_barang($base)
    {       
        $sql = "SELECT count(*) 
                                        FROM gl_transdetail a
                                JOIN mst_barang b on a.kode_brg = b.kode_brg
                                JOIN gl_trans c on a.gltid = c.gltid
                                join barang_satuan x on (a.kode_brg = x.kode_brg and a.kode_satuan = x.kode_satuan)
                                LEFT JOIN
                                (SELECT q.reff_date,q.kode_brg from gl_transdetail q 
                                            where q.kode_gk = 1 and q.reff_kode_gk = -2 and q.vol > 0
                                            --AND (cast(date(now())as timestamp) - cast(TO_CHAR(q.reff_date,'yyyy')||'-'||TO_CHAR(q.reff_date,'mm')|| '-' ||TO_CHAR(q.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(q.reff_date,'yyyy')||'-'||TO_CHAR(q.reff_date,'mm')|| '-' ||TO_CHAR(q.reff_date,'dd') as timestamp)) < '0 days'
                                            and q.vol is not null 
                                            and q.kode_brg is not null 
                                            and q.kode_satuan is not null 
                                            and q.reff_date is not null 
                                            and q.kode_gk is not null
                                )
                                            u on u.kode_brg = a.kode_brg
                                --left join (SELECT p.vol as retur,p.kode_brg from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(now())) o on o.kode_brg = a.kode_brg
                                WHERE a.gttid = 5 and a.vol is not null 
                                            and a.kode_brg is not null 
                                            and a.kode_satuan is not null 
                                            and a.reff_date is not null 
                                            and a.kode_gk is not null --and a.gttid_type = 1
                                /*AND a.kode_brg not in(SELECT p.kode_brg from gl_transdetail p 
                                join gl_trans c on p.gltid = c.gltid
                                and c.kode_gk = -2)*/
                                AND (
                                    (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) < '0 days'
                                    AND(
                                        (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) < '0 days'
                                        OR u.reff_date is null))
                                /*AND (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg) = 0
                                                THEN 0 ELSE
                                            (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2)
                                            END) < (a.vol*x.isikecil)*/
                                            AND (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2) = 0
                                                THEN 0 ELSE
                                            (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2)
                                            END) <=  (CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2) = 0
                                                THEN 0 ELSE
                                            (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2
                                                AND (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) < '0 days'
                                                )
                                            END) 

                                ";
        $sql = "SELECT count(*) 
                        FROM gl_transdetail a
                                JOIN mst_barang b on a.kode_brg = b.kode_brg
                                JOIN gl_trans c on a.gltid = c.gltid
                                JOIN barang_satuan x on (a.kode_brg = x.kode_brg and a.kode_satuan = x.kode_satuan)
                            LEFT JOIN
                                (SELECT q.reff_date,q.kode_brg from gl_transdetail q 
                                 WHERE q.kode_gk = 1 and q.reff_kode_gk = -2 and q.vol > 0
                                        and q.vol is not null and q.kode_brg is not null and q.kode_satuan is not null 
                                        and q.reff_date is not null and q.kode_gk is not null
                                ) u on u.kode_brg = a.kode_brg
                        WHERE a.gttid = 5 and a.vol is not null 
                                and a.kode_brg is not null and a.kode_satuan is not null 
                                and a.reff_date is not null and a.kode_gk is not null 
                                AND (
                                    (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) > '- 180 days' and 
                                        (cast(date(now())as timestamp) - cast(TO_CHAR(a.reff_date,'yyyy')||'-'||TO_CHAR(a.reff_date,'mm')|| '-' ||TO_CHAR(a.reff_date,'dd') as timestamp)) < '0 days' AND(
                                    (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) > '- 180 days' and 
                                        (cast(date(now())as timestamp) - cast(TO_CHAR(u.reff_date,'yyyy')||'-'||TO_CHAR(u.reff_date,'mm')|| '-' ||TO_CHAR(u.reff_date,'dd') as timestamp)) < '0 days'
                                OR u.reff_date is null)
                                )
                            AND (
                                    CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2 and p.vol is not null 
                                and p.kode_brg is not null and p.kode_satuan is not null 
                                and p.reff_date is not null and p.kode_gk is not null) = 0
                                THEN 0 ELSE
                                (SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = -2 and p.vol is not null 
                                and p.kode_brg is not null and p.kode_satuan is not null 
                                and p.reff_date is not null and p.kode_gk is not null)
                                END
                            ) <= (
                                    CASE WHEN (SELECT count(*) from gl_transdetail p where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2 and p.vol is not null 
                                and p.kode_brg is not null and p.kode_satuan is not null 
                                and p.reff_date is not null and p.kode_gk is not null) = 0
                                THEN 0 ELSE
                                (
                                            SELECT sum(CASE WHEN p.vol > 0  THEN p.vol ELSE 0 END) 
                                                from gl_transdetail p 
                                                where p.credit = 0 and p.gttid = 52 and date(p.trans_date) >= date(a.trans_date) 
                                                    and p.kode_brg = a.kode_brg AND p.reff_kode_gk = 1 and p.kode_gk = -2
                                        AND (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) > '- 180 days' and (cast(date(now())as timestamp) - cast(TO_CHAR(p.reff_date,'yyyy')||'-'||TO_CHAR(p.reff_date,'mm')|| '-' ||TO_CHAR(p.reff_date,'dd') as timestamp)) < '0 days' and p.vol is not null 
                                and p.kode_brg is not null and p.kode_satuan is not null 
                                and p.reff_date is not null and p.kode_gk is not null
                                )
                        END)
";
        // $this->myprint_r($sql);
        $jml_expired = $base->dbgetone($sql);
      $jumlah = '';
      $jumlah .= 'Ada ';
      $jumlah .= $jml_expired;
        $jumlah .= ' Barang yang akan mendekati expired date (6 bulan kurang)';
        $jumlah .= ' , Tekan OK untuk melihat list barangnya';
        
        $jumlah = ($jml_expired <= 0) ? '0' : $jumlah;
        die($jumlah);

    }  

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
            'CARI'                   => $base->getLang('Cari'),
            'Tampilkan Berdasarkan'  => $base->getLang('Tampilkan Berdasarkan'),
            'Kode Penerimaan'        => $base->getLang('Kode Penerimaan'),
            'No Faktur'              => $base->getLang('No Faktur'),
            'Tanggal Awal'           => $base->getLang('Tanggal Awal'),
            'Tanggal Akhir'          => $base->getLang('Tanggal Akhir'),
            'Periode'                => $base->getLang('Periode'),
            'Kode Terima'            => $base->getLang('Kode Terima'),
            'Tgl Terima'             => $base->getLang('Tgl Terima'),
            'Qty'                    => $base->getLang('Qty'),
            'VKODE_PENERIMAAN'       => $kode_penerimaan,
            'VNOFAKTUR'              => $no_faktur,
            'VTGL_TERIMA1'           => $VTGL_TERIMA1,
            'VTGL_TERIMA2'           => $VTGL_TERIMA2,
            'VBATCH'                 => $batch,
            'VIS_LOG'                => $is_log,
            'VNAMABARANG'            => $vnamabarang,
            'VPBF'                   => $rst->getMenu2('nama_supp',$nama_supp,true,false,0,"class='textbox' id='nama_supp'"),
            'NEW'                    => $base->getLang('Baru'),
            'Tgl Faktur'             => $base->getLang('Tgl Faktur'),
            'Asal Barang'            => $base->getLang('Asal Barang'),
            'Cara Bayar'             => $base->getLang('Cara Bayar'),
            'Supplier'               => $base->getLang('Supplier'),
            'Keterangan'             => $base->getLang('Keterangan'),
            'Penerima'               => $base->getLang('Penerima'),
            'Nomor PO'               => $base->getLang('Nomor PO'),
            'Harga Satuan'           => $base->getLang('Harga Satuan'),
            'PBF'                    => $base->getLang('PBF'),
            'Nama Barang'            => $base->getLang('Nama Barang'),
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

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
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
                    'VKODE_TERIMA'  => $rs->fields['kode'],
                    'VTGL_TERIMA'   => date('d-m-Y H:i:s',strtotime($rs->fields['tgl'])),
                    'VTGLFAKTUR'    => $rs->fields['tglfaktur'],
                    'VNOFAKTUR'     => $rs->fields['faktur'],
                    'VNO_PO'        => $rs->fields['po'],
                    'VPBF'          => $rs->fields['pbf'],
                    'VPENERIMA'     => $rs->fields['by']
                ));
            }
            else
            {
                $tpl->assignDynamic('row',array(            
                    'PILIH'         => "",
                    'VKODE_TERIMA'  => "",
                    'VTGL_TERIMA'   => "",
                    'VTGLFAKTUR'    => "",
                    'VNOFAKTUR'     => "",
                    'VNO_PO'        => "",
                    'VPBF'          => "",
                    'VPENERIMA'     => ""
                ));
            }
            
            $tpl->assignDynamic('row',array(            
                'VITEM'         => $rs->fields['item'],
                'VBATCH'        => $rs->fields['other_text'],
                'VQTY'          => $rs->fields['qty'],
                'VHARGASATUAN'  => $this->format_money($base,$rs->fields['hrgsat']),
                'VKETERANGAN'   => $rs->fields['descr']
                //'VA'          => $this->format_money($base,$rs->fields['ppn']),
                //'VB'          => $this->format_money($base,$rs->fields['discount']),
                //'VC'          => $this->format_money($base,$rs->fields['materai']),
                //'VD'          => $this->format_money($base,$rs->fields['sub_total']),
                //'VE'          => $this->format_money($base,($rs->fields['materai']+$rs->fields['sub_total']+$rs->fields['ppn'])-$rs->fields['discount']), 
            ));
            
            $kode = $rs->fields['kode'];
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $tpl->assign('JUM',$det);
        $this->tpl = $tpl;
    } /*}}}*/


  function sub_farmasi_add_penerimaan_obat_alkes_old($base) /*{{{*/
    {
    if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('farmasi_add_penerimaan_obat_alkes_rev.html');
        $tpl->defineDynamicBlock('row');
    $aksi   = $this->get_var('act');
    $is_log = $this->get_var('is_log');
       // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;       
        
    if($this->get_var('prosesInput')=="yes" && $aksi=="1") {
            $this->_action_insert_rev($base, $is_log);
            return;
    }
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
        
            // munculkan tombol supplier karena memungkinkan untuk edit supplier
            'ISEDIT'               => ($this->get_var('act')=='2') ? 'yes' : '',
            'EDITSCRIPT'           => ($this->get_var('act')=='2') ? 'document.getElementById("btn_sup").style.display=""; ' : '',
        
            'CMBGUDANGTERIMA'      => $cmbgudang,
            'CURR'                 => "(Rp)",
            'VCURR'                => ($aksi=='2')?$gcid:'1',  
            'VCURR_FMT'            => ($aksi=='2')?$curr_fmt:'Rp',
            'VCURR_RATE'           => ($aksi=='2')?$rs->fields['curr_rate']:'1',
            'VTOTAL_ALL'           => '0',
            'VTOTAL_ALL_CURR'      => '0',
            'VTOT_AFTER_PPN'       => '0', 
            'VDISC_ALL'            => '0', 
            'ASAL_PO'              => ($this->get_var('asal_bayar')=='1')?"selected='selected'":"",
            'ASAL_TANPA_PO'        => ($this->get_var('asal_bayar')=='2')?"selected='selected'":"",
            'ASAL_KONSINYASI_PO'   => ($this->get_var('asal_bayar')=='3')?"selected='selected'":"",
            'ASAL_KONSINYASI_NONPO'=> ($this->get_var('asal_bayar')=='4')?"selected='selected'":"",
            'VMAKS_BELI'           => $maks_beli,  
            'NO_PO'                => $this->get_var('no_po',$rs->fields['reff_name']),
            'COID'                 => $this->get_var('coid',$rs->fields['coid']),
            'NAMA_SUPPLIER'        => $this->get_var('nama_supplier',$rs->fields['nama_supp']),
            'KET'                  => $this->get_var('ket',$rs->fields['description']),
            'NO_FAKTUR'            => $this->get_var('no_faktur',$rs->fields['other_code']),
            'MATERAI'              => $this->get_var('materai',$rs->fields['materai']),
            'ONGKIR'               => $this->get_var('ongkir',$rs->fields['ongkir']),
            'PPN_PERSEN'           => $this->get_var('ppn_persen',0),
            'PPN_RP'               => $this->get_var('ppn_curr',$ppn),
            'ID'                   => $this->get_var('id'),
            'ACT'                  => $aksi,
            'VIS_LOG'              => $is_log,
            'TITLE'                => ($is_log=='t')?$base->getLang('Penerimaan Logistik'):$base->getLang('Penerimaan Obat/Alkes'),
            'Kode Penerimaan'      => $base->getLang('Kode Penerimaan'),
            'Tanggal Penerimaan'   => $base->getLang('Tanggal Penerimaan'),
            'Nomor Faktur'         => $base->getLang('Nomor Faktur'),
            'Surat Jalan'          => $base->getLang('Surat Jalan'),
            'Tanggal Faktur'       => $base->getLang('Tanggal Faktur'),
            'Petugas Penerima'     => $base->getLang('Petugas Penerima'),
            'Keterangan'           => $base->getLang('Keterangan'),
            'Cara Bayar'           => $base->getLang('Cara Bayar'),
            'Tgl Jatuh Tempo'      => $base->getLang('Tgl Jatuh Tempo'),
            'Asal Barang'          => $base->getLang('Asal Barang'),
            'Nomor PO'             => $base->getLang('Nomor PO'),
            'Nama Supplier'        => $base->getLang('Nama Supplier'),
            'Tambah Barang'        => $base->getLang('Tambah Barang'),
            'Bonus Item'           => $base->getLang('Bonus Item'),  
            'Nama Barang'          => $base->getLang('Nama Barang'),
            'Exp Date'             => $base->getLang('Exp Date'),
            'Jumlah'               => $base->getLang('Jumlah'),
            'Pesan'                => $base->getLang('Pesan'),
            'Sudah_Terima'         => $base->getLang('Sudah'),
            'Terima'               => $base->getLang('Terima'),
            'Proses'               => $base->getLang('Proses'),
            'VPETUGAS'             => $_SESSION['userdata']->real_name,
            'Back'                 => $base->getLang('Back'),
            'Satuan'               => $base->getLang('Satuan'),
            '@ Harga'              => $base->getLang('@ Harga'),
            'Beli'                 => $base->getLang('Beli'),
            'Dasar'                => $base->getLang('Dasar'),
            'Discount'             => $base->getLang('Discount'),
            'No Batch'             => $base->getLang('No Batch'),
            'After Discount'       => $base->getLang('After Discount'),
            'Action'               => $base->getLang('Action'),
            'Sub Total'            => $base->getLang('Sub Total'),
            'VMAX_TOTAL'           => $base->dbGetOne("SELECT g.setup_value FROM global_setup g WHERE g.setup_name='max_receipt_item_price'"),//tuk tanpa PO  
            'VTGL_TERIMA'          => date('d-m-Y'),
            'VTGL_JATUH_TEMPO'     => date('d-m-Y'),
            'VTGL_FAKTUR'          => date('d-m-Y'),
            'PRINT_PENERIMAAN'     => $base->getLang('Print Penerimaan'),
            'CANCEL_PENERIMAAN'    => $base->getLang('Cancel Penerimaan'),
            'CHECK_LIST'           => "",
            'DISABLE'              => "",
            'READ_ONLY'            => "",
            'OFF'                  => "",
            'SHOWBTN_SAVE'         => "",
            'SHOWBTN_PRINT'        => "style='display: none;'" ,
            'PO_ID'                => "",
            'VDISKON_FINAL'        => "0",
            'POToP'        => '',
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
                                               AND aa.gltid <> ".$id."
                             ) AS sudah_terima
                               , a.vol AS terima, 
                             glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, glt.description, d.name_real
                             , a.gttid_sub_type, e.is_consignee, glt.other_data2 AS ongkir
                             , a.other_subtotal AS disc_all, spbd.ppn AS ppn_persen, spb.term
                             , e.is_fixed_asset, b.kel_brg, e.is_service, spb.po_id
                             , spb.bedaharga 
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
            $rsbedaharga = $rs->fields['bedaharga'];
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
                    'ASAL_PO'               => ($rs->fields['asal_bayar']=='1')?"selected='selected'":"",
                    'ASAL_TANPA_PO'         => ($rs->fields['asal_bayar']=='2')?"selected='selected'":"",
                    'ASAL_KONSINYASI_PO'    => ($rs->fields['asal_bayar']=='3')?"selected='selected'":"",
                    'ASAL_KONSINYASI_NONPO' => ($rs->fields['asal_bayar']=='4')?"selected='selected'":"",
                    'VTGL_TERIMA'           => date('d-m-Y',strtotime($rs->fields['tgl_terima'])),
                    'VTGL_JATUH_TEMPO'      => date('d-m-Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
                    'POToP'                 => $POToP,
                    'VTGL_FAKTUR'           => date('d-m-Y',strtotime($rs->fields['tgl_faktur'])),
                    'NO_PO'                 => $rs->fields['no_po'],
                    'PO_ID'                 => $rs->fields['po_id'],
                    'VGRN'                  => $grn,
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
                    //'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":"",
                    'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":($rsbedaharga=='t'?"style='display:none;'":""),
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
                    $disc_rp    = $rs->fields['disc_rp'] * $rs->fields['terima'];  // discount itu di simpan per item       
                    $beli       = ($rs->fields['debet']+$disc_rp)/$rs->fields['terima'];
                    //$beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];                    
                    $beli_curr  = $beli/$rs->fields['curr_rate'];
                    $discount   = ($disc_rp/($rs->fields['debet']+$disc_rp))*100;
                    $discount   = floatval(number_format($discount,2,'.',''));
                    
                    $disc_curr  = $disc_rp/$rs->fields['curr_rate'];
                    //$diss         = $rs->fields['disc_rp']*$rs->fields['terima'];                
                    //$discount   = $diss/(($diss+$rs->fields['debet'])/100);
                    //$disc_curr  = $diss/$rs->fields['curr_rate'];
                }               
                
                
                $total      = $total + $rs->fields['debet'];
                $total_curr = $total_curr + $rs->fields['debet_curr'];
                (!empty($rs->fields['disc_all'])) ? $disc_all   = $rs->fields['disc_all'] : $disc_all = 0;
                (!empty($rs->fields['ppn_persen'])) ? $ppn_persen   = $rs->fields['ppn_persen'] : $ppn_persen = 0;
              
                $tpl->assignDynamic('row',array(
                            'is_bonus'      => $rs->fields['gttid_sub_type'],
                            'coa_inv'       => $rs->fields['coaid'],
                            'kode_brg'      => addslashes($rs->fields['kode_brg']),
                            'nama_brg'      => addslashes($rs->fields['nama_brg']),
                            'expired'       => date('d-m-Y',strtotime($rs->fields['expired_date'])),
                            'jum_po'        => $rs->fields['jum_po']*1,
                            'sudah_terima'  => $rs->fields['sudah_terima']*1,
                            //'jum_belum'     => $rs->fields['belum_terima']*1,
                            'jum_belum'     => ($rs->fields['jum_po'] - $rs->fields['sudah_terima']) *1,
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
                            'subtotal_curr' => $rs->fields['debet_curr'],
                            'gltdid'        => $rs->fields['gltdid'],                           
                            'is_service'    => $rs->fields['is_service'],
                            'kel_brg'       => $rs->fields['kel_brg'],
                            'is_fixed_asset' => $rs->fields['is_fixed_asset'],
                            'kode_spbgb_d'  => '',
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

    #$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
            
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
            'Gudang Penerima'       => $base->getLang('Gudang Penerima'),
            'CMBGUDANGTERIMA'       => $cmbgudang,
        ));
        
        $this->tpl = $tpl;
  } /*}}}*/

  function sub_farmasi_add_penerimaan_obat_alkes($base) /*{{{*/
    {
         //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('farmasi_add_penerimaan_obat_alkes_rev.html');
        $tpl->defineDynamicBlock('row');
        $aksi   = $this->get_var('act');
        $is_log = $this->get_var('is_log');
        $is_inpatient = $this->get_var('is_inpatient');
           // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;       
            
        if($this->get_var('prosesInput')=="yes" && $aksi=="1") {
                $this->_action_insert_rev($base, $is_log);
                return;
        }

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

        $cek_ptkp = $base->dbGetone("SELECT data FROM configs_rs where confname = 'is_use_ptkp'"); // ptkp
			  if($is_log == 't' && $is_inpatient == 't') $cek_ptkp = 't';
//				$cek_ptkp = 't';
        /*$user_edit_faktur = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'pid_edit_faktur'");
                $arr_user_edit_faktur = explode(',', $user_edit_faktur);

                    if(!in_array($this->S['userdata']->pid, $arr_user_edit_faktur)){
                        $disp_faktur = 'none';
                    }
                    else{*/
                        if($this->get_var('act') == '2'){
                            $disp_faktur = '';
                            $disp_lain = 'none';
                        }
                        else{
                            $disp_faktur = 'none';
                            $disp_lain = '';
                        }
        //}

                if($this->get_var('act')=='2'){
                        $disp_onclick = "";
                    }
                    else{
                        $disp_onclick = 'onclick="input_faktur(\''.$this->get_var('id').'\',\''.$this->get_var('no_faktur',$rs->fields['other_code']).'\'); "';
                    }
        
        $judul = ($is_log == 't') ? 'Logistik' : 'Obat/Alkes';
        $judul .= ' ' . ($is_inpatient == 't' && $is_log == 't' ? 'Asset' : 'Umum');

        $tpl->assign(array(
        
            // munculkan tombol supplier karena memungkinkan untuk edit supplier
            'ISEDIT'               => ($this->get_var('act')=='2') ? 'yes' : '',
            'EDITSCRIPT'           => ($this->get_var('act')=='2') ? 'document.getElementById("btn_sup").style.display=""; ' : '',
        
            'CMBGUDANGTERIMA'      => $cmbgudang,
            'CURR'                 => "(Rp)",
            'VCURR'                => ($aksi=='2')?$gcid:'1',  
            'VCURR_FMT'            => ($aksi=='2')?$curr_fmt:'Rp',
            'VCURR_RATE'           => ($aksi=='2')?$rs->fields['curr_rate']:'1',
            'VTOTAL_ALL'           => '0',
            'VTOTAL_ALL_CURR'      => '0',
            'VTOT_AFTER_PPN'       => '0', 
            'VDISC_ALL'            => '0', 
            'CEK_PTKP'              => $cek_ptkp, # ptkp - isal
            'ASAL_PO'              => ($this->get_var('asal_bayar')=='1')?"selected='selected'":"",
            'ASAL_TANPA_PO'        => ($this->get_var('asal_bayar')=='2')?"selected='selected'":"",
            'ASAL_KONSINYASI_PO'   => ($this->get_var('asal_bayar')=='3')?"selected='selected'":"",
            'ASAL_KONSINYASI_NONPO'=> ($this->get_var('asal_bayar')=='4')?"selected='selected'":"",
            'ASAL_DONASI'=> ($this->get_var('asal_bayar')=='5')?"selected='selected'":"",
            'VMAKS_BELI'           => $maks_beli,  
            'NO_PO'                => $this->get_var('no_po',$rs->fields['reff_name']),
            'COID'                 => $this->get_var('coid',$rs->fields['coid']),
            'NAMA_SUPPLIER'        => $this->get_var('nama_supplier',$rs->fields['nama_supp']),
            'KET'                  => $this->get_var('ket',$rs->fields['description']),
            'NO_FAKTUR'            => $this->get_var('no_faktur',$rs->fields['other_code']),
            'MATERAI'              => $this->get_var('materai',$rs->fields['materai']),
            'ONGKIR'               => $this->get_var('ongkir',$rs->fields['ongkir']),
            'PPN_PERSEN'           => $this->get_var('ppn_persen',0),
            'PPN_RP'               => $this->get_var('ppn_curr',$ppn),
            'ID'                   => $this->get_var('id'),
            'ACT'                  => $aksi,
            'VIS_LOG'              => $is_log,
            // 'TITLE'                => ($is_log=='t')?$base->getLang('Penerimaan Logistik'):$base->getLang('Penerimaan Obat/Alkes'),
            'TITLE'                => $base->getLang('Penerimaan '.$judul),
            'Kode Penerimaan'      => $base->getLang('Kode Penerimaan'),
            'Tanggal Penerimaan'   => $base->getLang('Tanggal Penerimaan'),
            'Nomor Faktur'         => $base->getLang('Nomor Faktur'),
            'Surat Jalan'          => $base->getLang('Surat Jalan'),
            'Tanggal Faktur'       => $base->getLang('Tanggal Faktur'),
            'Petugas Penerima'     => $base->getLang('Petugas Penerima'),
            'Keterangan'           => $base->getLang('Keterangan'),
            'Cara Bayar'           => $base->getLang('Cara Bayar'),
            'Tgl Jatuh Tempo'      => $base->getLang('Tgl Jatuh Tempo'),
            'Asal Barang'          => $base->getLang('Asal Barang'),
            'Nomor PO'             => $base->getLang('Nomor PO'),
            'Nama Supplier'        => $base->getLang('Nama Supplier'),
            'Tambah Barang'        => $base->getLang('Tambah Barang'),
            'Bonus Item'           => $base->getLang('Bonus Item'),  
            'Nama Barang'          => $base->getLang('Nama Barang'),
            'Exp Date'             => $base->getLang('Exp Date'),
            'Jumlah'               => $base->getLang('Jumlah'),
            'Pesan'                => $base->getLang('Pesan'),
            'Sudah_Terima'         => $base->getLang('Sudah'),
            'Terima'               => $base->getLang('Terima'),
            'Proses'               => $base->getLang('Proses'),
            'VPETUGAS'             => $_SESSION['userdata']->real_name,
            'Back'                 => $base->getLang('Back'),
            'Satuan'               => $base->getLang('Satuan'),
            '@ Harga'              => $base->getLang('@ Harga'),
            'Beli'                 => $base->getLang('Beli'),
            'Dasar'                => $base->getLang('Dasar'),
            'Discount'             => $base->getLang('Discount'),
            'No Batch'             => $base->getLang('No Batch'),
            'After Discount'       => $base->getLang('After Discount'),
            'Action'               => $base->getLang('Action'),
            'Sub Total'            => $base->getLang('Sub Total'),
            'VMAX_TOTAL'           => $base->dbGetOne("SELECT g.setup_value FROM global_setup g WHERE g.setup_name='max_receipt_item_price'"),//tuk tanpa PO  
            'VTGL_TERIMA'          => date('d-m-Y'),
            'VTGL_JATUH_TEMPO'     => date('d-m-Y'),
            'VTGL_FAKTUR'          => date('d-m-Y'),
            'PRINT_PENERIMAAN'     => $base->getLang('Print Penerimaan'),
            'CANCEL_PENERIMAAN'    => $base->getLang('Cancel Penerimaan'),
            'CHECK_LIST'           => "",
            'DISABLE'              => "",
            //'DISABLE'              => "style='display: none'",
            'READ_ONLY'            => "",
            'OFF'                  => "",
            'SHOWBTN_SAVE'         => "",
            'SHOWBTN_PRINT'        => "style='display: none;'" ,
            'PO_ID'                => "",
            'VDISKON_FINAL'        => "0",
            'POToP'        => '',
            'VTOKO_LAINLAIN'       => '',
            'VDISP_LAIN_LAIN' => 'none',
            'VDISABLE_LAIN_LAIN' => '',         
            'VLOKASI'              => ($is_log=='t')?$cblok:'',//add cv
            'CONFIG_PTKP'          => ($cek_ptkp == 't') ? 10 : 0,
            'CEK_PTKP'              => $cek_ptkp,
        'VNONE_PKP'         => ($cek_ptkp == 't') ? '': 'none',
        'DISP_FAKTUR'   => $disp_faktur,
                'DISP_ONCLICK'  => $disp_onclick,
                'DISP_LAIN' => $disp_lain,
            'VDISKON_PERSEN' => '',
            'VIS_INPATIENT' => $is_inpatient,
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
                             SUM(spbd.banyak) AS jum_po, spb.lain_lain
                             --  , x.sudah_terima, (spbd.banyak-x.sudah_terima) AS belum_terima
                            ,(
                             SELECT SUM(aa.vol) AS sudah_terima
                                         FROM gl_transdetail aa 
                                         WHERE gttid = 5 AND gttid_type = 1 AND gttid_sub_type<>'bonus'
                                               AND aa.kode_brg=a.kode_brg AND aa.other_reff_code =a.other_reff_code
                                               AND aa.gltid <> ".$id."
                             ) AS sudah_terima
                               , a.vol AS terima, 
                             glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, glt.description, d.name_real
                             , a.gttid_sub_type, e.is_consignee, glt.other_data2 AS ongkir
                             , a.other_subtotal AS disc_all, spbd.ppn AS ppn_persen, spb.term
                             , e.is_fixed_asset, b.kel_brg, e.is_service, spb.po_id, a.ppn_persen_barang AS ptkp
                             , spb.bedaharga, a.other_data AS ket_item,a.ppn_persen_barang -- ptkp - isal
                             ,COALESCE(glt.is_ptkp,'f') as is_ptkp
                      FROM gl_transdetail a
                             LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                             LEFT JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                             LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                             LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                             INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                             INNER JOIN mst_kel_brg e ON (e.kel_brg = b.kel_brg)
                             LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                      WHERE a.gttid = 5 AND a.gttid_type = 1 AND a.gltid = {$id}
                      GROUP BY a.gltdid, a.gltid, a.gttid, a.coaid, a.kode_satuan, a.debet, a.debet_curr, a.detailnote, a.gcid, a.curr_rate, a.kode_brg,
                      a.kode_gk, a.coid, a.gttid_type, a.other_code, a.reff_code, a.other_reff_code, a.other_id, a.other_value, a.other_text, a.trans_date,
                      a.reff_date, a.other_date, glt.reff_date, b.nama_brg, spbd.harga_satuan, spbd.harga_satuan_curr, spb.lain_lain, a.vol, glt.other_data,
                      glt.other_value, c.nama_supp, glt.description, d.name_real, a.gttid_sub_type, e.is_consignee, glt.other_data2, a.other_subtotal,
                      spbd.ppn, spb.term, e.is_fixed_asset, b.kel_brg, e.is_service, spb.po_id, spb.bedaharga, ket_item,COALESCE(glt.is_ptkp,'f'), a.ppn_persen_barang
              ORDER BY b.nama_brg ";
            $rs = $base->dbQuery($sql);
            //var_dump($sql);
            $kode_po = $rs->fields['no_po'];
            $kode_gk = $rs->fields['kode_gk'];
            $grn = $rs->fields['kode_terima'];
            $rsbedaharga = $rs->fields['bedaharga'];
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

            //NEW TASK :: Pegecekan laporan hutang belum proses AP Purchasing
            $cek_create_ap = $base->dbGetOne(" SELECT DISTINCT gltid
                                             FROM gl_transdetail 
                                             WHERE other_reff_code='{$kode_po}'  AND gttid = 6 AND log_data='{$grn}'");
            //NEW TASK :: Pegecekan laporan hutang belum proses AP Purchasing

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

            $data_id_update = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'pid_update_penerimaan'");
            $show_tombol = false;
            if($data_id_update !=''){
              $query_pid = $base->dbquery("SELECT pid FROM person WHERE pid IN ($data_id_update)");

              while (!$query_pid->EOF) {
                
                if($_SESSION['userdata']->pid==$query_pid->fields['pid']){
                  $show_tombol = true;
                  break;
                }
                $query_pid->movenext();
              }
            }

            $sql_cek = "SELECT trans_date, kode_gk, kode_brg, kode_satuan, sum(vol) AS vol, reff_date FROM gl_transdetail WHERE gttid=5 AND gltid=$id AND kode_gk IS NOT NULL AND reff_date IS NOT NULL
              GROUP BY trans_date, kode_gk, kode_brg, kode_satuan, reff_date";
            $rs_cek = $base->dbquery($sql_cek);
            // $rec = $rs_cek->fields;
            $kode_gk = $rs_cek->fields['kode_gk'];

            //mencari list kode_brg sambil check
            $kode_brg = array();
            while (!$rs_cek->EOF)
            {
              $kode_brg[$rs_cek->fields['kode_brg']] = $rs_cek->fields['kode_brg'];

                    $cek_used = $base->dbgetone("SELECT get_minus_date('{$rs_cek->fields['kode_brg']}','{$rs_cek->fields['kode_satuan']}',{$rs_cek->fields['kode_gk']},'{$rs_cek->fields['reff_date']}',{$rs_cek->fields['vol']},'{$rs_cek->fields['trans_date']}', DATE(NOW()))");
              if ($cek_used != '')
              {
                $disp_cancel = 'none';
              }
              else{
                if ($cek_create_ap) {
                    $disp_cancel = 'none';  
                }else{
                    $disp_cancel = '';  
                }
              }

              $rs_cek->moveNext();
            }

            $hide_add_and_update_btn = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'hide_add_update_btn_penerimaan'");
            $show_add = true;
            if($hide_add_and_update_btn=='t')
            {
                $show_add = false;
                $show_tombol = false;
            }

            $tpl->assign(array(
                    'NO_FAKTUR'             => $rs->fields['no_faktur'],
                    'ASAL_PO'               => ($rs->fields['asal_bayar']=='1')?"selected='selected'":"",
                    'ASAL_TANPA_PO'         => ($rs->fields['asal_bayar']=='2')?"selected='selected'":"",
                    'ASAL_KONSINYASI_PO'    => ($rs->fields['asal_bayar']=='3')?"selected='selected'":"",
                    'ASAL_KONSINYASI_NONPO' => ($rs->fields['asal_bayar']=='4')?"selected='selected'":"",
                    'ASAL_DONASI'           => ($rs->fields['asal_bayar']=='5')?"selected='selected'":"",
                    'VTGL_TERIMA'           => date('d-m-Y',strtotime($rs->fields['tgl_terima'])),
                    'VTGL_JATUH_TEMPO'      => date('d-m-Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
                    'POToP'                 => $POToP,
                    'VTGL_FAKTUR'           => date('d-m-Y',strtotime($rs->fields['tgl_faktur'])),
                    'NO_PO'                 => $rs->fields['no_po'],
                    'PO_ID'                 => $rs->fields['po_id'],
                    'VGRN'                  => $grn,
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
                    'DISP_ADD'              => $show_add == true ? '' : 'none',
                    'VTOMBOL_UPDATE'    => ($show_tombol==true)?'':'none',
                    //'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":"",
                    'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":($rsbedaharga=='t'?"style='display:none;'":""),
                    'VTOKO_LAINLAIN'        => $rs->fields['lain_lain'],
                    //'VDISP_LAIN_LAIN'       => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"":"none",
                    'VDISP_LAIN_LAIN'       => $display_lain_lain,
                    'DISP_CANCEL'           => $disp_cancel,
                    'btn_satuan'            => $this->get_var('id') ? 'none' : '',
                    'VDISABLE_LAIN_LAIN'    => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"readonly=\"readonly\"":"",
                    'CEK_PTKP' => $rs->fields['is_ptkp'],
                    'VNONE_PKP'         => ($rs->fields['is_ptkp'] == 't') ? '': 'none',
          
            ));
            $total = 0;
            $total_curr = 0;
            while(!$rs->EOF)
            {   
                if($rs->fields['gttid_sub_type']=='bonus')
                {
                    $disc_rp    = $rs->fields['disc_rp'] * $rs->fields['terima'];  // discount itu di simpan per item       
                    $beli       = ($rs->fields['debet']+$disc_rp)/$rs->fields['terima'];
                    //$beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];                    
                    $beli_curr  = $beli/$rs->fields['curr_rate'];

                    if($rs->fields['debet']+$disc_rp == 0)
                        $discount = 0;
                    else
                        $discount   = ($disc_rp/($rs->fields['debet']+$disc_rp))*100;                    

                    $discount   = floatval(number_format($discount,2,'.',''));
                    
                    $disc_curr  = $disc_rp/$rs->fields['curr_rate'];
                }
                else
                {                   
                    //$beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];                    
                    /*
                    $disc_rp    = $rs->fields['disc_rp'] * $rs->fields['terima']; // discount itu di simpan per item
                    $beli       = ($rs->fields['debet'] + $disc_rp) / $rs->fields['terima'];
                    $beli_curr  = $beli / $rs->fields['curr_rate'];

                    $discount   = ($disc_rp / ($rs->fields['debet'] + $disc_rp)) * 100;
                    $discount   = floatval(number_format($discount, 2, '.', ''));

                    $disc_curr  = $disc_rp/$rs->fields['curr_rate'];
                    */

                    // Cek Diskon Per Item nya
                    $disc_rp = $rs->fields['disc_rp'] * $rs->fields['terima']; // discount itu di simpan per item

                    // Cek Harga Beli Sesudah PTKP
                    $beli_before_ptkp = ($rs->fields['debet'] + $disc_rp) / $rs->fields['terima'];

                    // B: Cek PTKP
                    // Cek PTKP Dalam %
                    $ptkp = $rs->fields['ptkp'] <> 0 ? ($rs->fields['ptkp'] + 100) / 100 : 0;

                    // Cek Subtotal Sebelum PTKP
                    $subtotal_before_ptkp = $rs->fields['ptkp'] <> 0 ? $rs->fields['debet'] / $ptkp : $rs->fields['debet'];

                    // Cek PTKP Dalam Rp
                    $ptkp_rp = $rs->fields['ptkp'] <> 0 ? ($subtotal_before_ptkp * $rs->fields['ptkp']) / 100 : 0;
                    // E: Cek PTKP

                    // Cek Harga Beli Sebelum Diskon & PTKP
                    $beli = ($subtotal_before_ptkp + $disc_rp) / $rs->fields['terima'];

                    // Cek Harga Beli Sebelum Diskon & PTKP (Curr Rate)
                    $beli_curr  = $beli / $rs->fields['curr_rate'];

                    $discount   = $disc_rp <> 0 ? ($disc_rp / ($subtotal_before_ptkp + $disc_rp)) * 100 : 0;
                    $discount   = floatval(number_format($discount, 2, '.', ''));

                    $disc_curr  = $disc_rp / $rs->fields['curr_rate'];

                    //$diss         = $rs->fields['disc_rp']*$rs->fields['terima'];                
                    //$discount   = $diss/(($diss+$rs->fields['debet'])/100);
                    //$disc_curr  = $diss/$rs->fields['curr_rate'];
                }               
                
                
                $total      = $total + $rs->fields['debet'];
                $total_curr = $total_curr + $rs->fields['debet_curr'];
                (!empty($rs->fields['disc_all'])) ? $disc_all   = $rs->fields['disc_all'] : $disc_all = 0;
                (!empty($rs->fields['ppn_persen'])) ? $ppn_persen   = $rs->fields['ppn_persen'] : $ppn_persen = 0;

                /*if($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4') // untuk yang tanpa PO
                {
                    $rs->fields['jum_po'] = $rs->fields['terima'];
                }*/

                if($rs->fields['gttid_sub_type']=='bonus')
                {
                    $rs->fields['jum_po'] = 0;
                }

                $tpl->assignDynamic('row',array(
                            'is_bonus'      => $rs->fields['gttid_sub_type'],
                            'coa_inv'       => $rs->fields['coaid'],
                            'kode_brg'      => addslashes($rs->fields['kode_brg']),
                            'nama_brg'      => addslashes($rs->fields['nama_brg']),
                            'expired'       => date('d-m-Y',strtotime($rs->fields['expired_date'])),
                            'jum_po'        => $rs->fields['jum_po']*1,
                            'sudah_terima'  => $rs->fields['sudah_terima']*1,
                            //'jum_belum'     => $rs->fields['belum_terima']*1,
                            'jum_belum'     => ($rs->fields['jum_po'] - $rs->fields['sudah_terima']) *1,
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
                            'subtotal_curr' => $rs->fields['debet_curr'],
                            'gltdid'        => $rs->fields['gltdid'],                           
                            'is_service'    => $rs->fields['is_service'],
                            'kel_brg'       => $rs->fields['kel_brg'],
                            'is_fixed_asset' => $rs->fields['is_fixed_asset'],
                            'kode_spbgb_d'  => '',
                            'ket_item'      => $rs->fields['ket_item'],
                            'ptkp'          => $rs->fields['ptkp'],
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

        #$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
            
        if($_SESSION['userdata']->is_admin == 't')
        {
            if($is_log=='f')
            {
                $sql_where .= " AND is_req_gudang ='t' AND kode_otoritas = 1 AND is_farmasi='t'";
            }
            elseif($is_log == 't')
            {
                $sql_where .= " AND is_req_gudang = 't' AND is_farmasi = 'f'";
            }
        }
        else
        {
            $usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
            $usergudang = @implode(",",unserialize($usergudang));
            $sql_where = " AND kode_otoritas_d IN (".$usergudang.")";

            if($usergudang==''){
                        die("<script language='javascript'>
            window.alert('Harap Setting Gudang Terlebih dahulu !');
            window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');
          </script>");
                }
        }


/*      if($usergudang==''){
            die("<script language='javascript'>
            window.alert('Harap Setting Gudang Terlebih dahulu !');
            window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');
          </script>");
        }*/


        if ($is_log == 'f') $sql_where .= " AND is_inpatient = '$is_inpatient'";

        // gudang penerima
        $sql_cb = "SELECT otoritas_d, kode_otoritas_d 
                    FROM mst_otoritas_d 
                    WHERE is_show IS TRUE $sql_where 
                    ORDER BY otoritas_d";
        $rs_cb = $base->dbquery($sql_cb);

        $cmbgudang = $rs_cb->getmenu2('kode_gk',$kode_gk,true,false,0,'class="textbox" id="kode_gk"');  
        
        $tpl->assign(array(
            'Gudang Penerima'       => $base->getLang('Gudang Penerima'),
            'CMBGUDANGTERIMA'       => $cmbgudang,
        ));
        
        $this->tpl = $tpl;
    } /*}}}*/

  function sub_farmasi_add_penerimaan_obat_alkes_6agustus2020($base) /*{{{*/
    {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('farmasi_add_penerimaan_obat_alkes_rev.html');
        $tpl->defineDynamicBlock('row');
    $aksi   = $this->get_var('act');
    $is_log = $this->get_var('is_log');
       // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;       
        
    if($this->get_var('prosesInput')=="yes" && $aksi=="1") {
            $this->_action_insert_rev($base, $is_log);
            return;
    }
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
        
            // munculkan tombol supplier karena memungkinkan untuk edit supplier
            'ISEDIT'               => ($this->get_var('act')=='2') ? 'yes' : '',
            'EDITSCRIPT'           => ($this->get_var('act')=='2') ? 'document.getElementById("btn_sup").style.display=""; ' : '',
        
            'CMBGUDANGTERIMA'      => $cmbgudang,
            'CURR'                 => "(Rp)",
            'VCURR'                => ($aksi=='2')?$gcid:'1',  
            'VCURR_FMT'            => ($aksi=='2')?$curr_fmt:'Rp',
            'VCURR_RATE'           => ($aksi=='2')?$rs->fields['curr_rate']:'1',
            'VTOTAL_ALL'           => '0',
            'VTOTAL_ALL_CURR'      => '0',
            'VTOT_AFTER_PPN'       => '0', 
            'VDISC_ALL'            => '0', 
            'ASAL_PO'              => ($this->get_var('asal_bayar')=='1')?"selected='selected'":"",
            'ASAL_TANPA_PO'        => ($this->get_var('asal_bayar')=='2')?"selected='selected'":"",
            'ASAL_KONSINYASI_PO'   => ($this->get_var('asal_bayar')=='3')?"selected='selected'":"",
            'ASAL_KONSINYASI_NONPO'=> ($this->get_var('asal_bayar')=='4')?"selected='selected'":"",
            'ASAL_DONASI'=> ($this->get_var('asal_bayar')=='5')?"selected='selected'":"",
            'VMAKS_BELI'           => $maks_beli,  
            'NO_PO'                => $this->get_var('no_po',$rs->fields['reff_name']),
            'COID'                 => $this->get_var('coid',$rs->fields['coid']),
            'NAMA_SUPPLIER'        => $this->get_var('nama_supplier',$rs->fields['nama_supp']),
            'KET'                  => $this->get_var('ket',$rs->fields['description']),
            'NO_FAKTUR'            => $this->get_var('no_faktur',$rs->fields['other_code']),
            'MATERAI'              => $this->get_var('materai',$rs->fields['materai']),
            'ONGKIR'               => $this->get_var('ongkir',$rs->fields['ongkir']),
            'PPN_PERSEN'           => $this->get_var('ppn_persen',0),
            'PPN_RP'               => $this->get_var('ppn_curr',$ppn),
            'ID'                   => $this->get_var('id'),
            'ACT'                  => $aksi,
            'VIS_LOG'              => $is_log,
            'TITLE'                => ($is_log=='t')?$base->getLang('Penerimaan Logistik'):$base->getLang('Penerimaan Obat/Alkes'),
            'Kode Penerimaan'      => $base->getLang('Kode Penerimaan'),
            'Tanggal Penerimaan'   => $base->getLang('Tanggal Penerimaan'),
            'Nomor Faktur'         => $base->getLang('Nomor Faktur'),
            'Surat Jalan'          => $base->getLang('Surat Jalan'),
            'Tanggal Faktur'       => $base->getLang('Tanggal Faktur'),
            'Petugas Penerima'     => $base->getLang('Petugas Penerima'),
            'Keterangan'           => $base->getLang('Keterangan'),
            'Cara Bayar'           => $base->getLang('Cara Bayar'),
            'Tgl Jatuh Tempo'      => $base->getLang('Tgl Jatuh Tempo'),
            'Asal Barang'          => $base->getLang('Asal Barang'),
            'Nomor PO'             => $base->getLang('Nomor PO'),
            'Nama Supplier'        => $base->getLang('Nama Supplier'),
            'Tambah Barang'        => $base->getLang('Tambah Barang'),
            'Bonus Item'           => $base->getLang('Bonus Item'),  
            'Nama Barang'          => $base->getLang('Nama Barang'),
            'Exp Date'             => $base->getLang('Exp Date'),
            'Jumlah'               => $base->getLang('Jumlah'),
            'Pesan'                => $base->getLang('Pesan'),
            'Sudah_Terima'         => $base->getLang('Sudah'),
            'Terima'               => $base->getLang('Terima'),
            'Proses'               => $base->getLang('Proses'),
            'VPETUGAS'             => $_SESSION['userdata']->real_name,
            'Back'                 => $base->getLang('Back'),
            'Satuan'               => $base->getLang('Satuan'),
            '@ Harga'              => $base->getLang('@ Harga'),
            'Beli'                 => $base->getLang('Beli'),
            'Dasar'                => $base->getLang('Dasar'),
            'Discount'             => $base->getLang('Discount'),
            'No Batch'             => $base->getLang('No Batch'),
            'After Discount'       => $base->getLang('After Discount'),
            'Action'               => $base->getLang('Action'),
            'Sub Total'            => $base->getLang('Sub Total'),
            'VMAX_TOTAL'           => $base->dbGetOne("SELECT g.setup_value FROM global_setup g WHERE g.setup_name='max_receipt_item_price'"),//tuk tanpa PO  
            'VTGL_TERIMA'          => date('d-m-Y'),
            'VTGL_JATUH_TEMPO'     => date('d-m-Y'),
            'VTGL_FAKTUR'          => date('d-m-Y'),
            'PRINT_PENERIMAAN'     => $base->getLang('Print Penerimaan'),
            'CANCEL_PENERIMAAN'    => $base->getLang('Cancel Penerimaan'),
            'CHECK_LIST'           => "",
            'DISABLE'              => "",
            //'DISABLE'              => "style='display: none'",
            'READ_ONLY'            => "",
            'OFF'                  => "",
            'SHOWBTN_SAVE'         => "",
            'SHOWBTN_PRINT'        => "style='display: none;'" ,
            'PO_ID'                => "",
            'VDISKON_FINAL'        => "0",
            'POToP'        => '',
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
                             SUM(spbd.banyak) AS jum_po, spb.lain_lain
                             --  , x.sudah_terima, (spbd.banyak-x.sudah_terima) AS belum_terima
                            ,(
                             SELECT SUM(aa.vol) AS sudah_terima
                                         FROM gl_transdetail aa 
                                         WHERE gttid = 5 AND gttid_type = 1 AND gttid_sub_type<>'bonus'
                                               AND aa.kode_brg=a.kode_brg AND aa.other_reff_code =a.other_reff_code
                                               AND aa.gltid <> ".$id."
                             ) AS sudah_terima
                               , a.vol AS terima, 
                             glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, glt.description, d.name_real
                             , a.gttid_sub_type, e.is_consignee, glt.other_data2 AS ongkir
                             , a.other_subtotal AS disc_all, spbd.ppn AS ppn_persen, spb.term
                             , e.is_fixed_asset, b.kel_brg, e.is_service, spb.po_id
                             , spb.bedaharga, a.other_data AS ket_item
                      FROM gl_transdetail a
                             LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                             LEFT JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                             LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                             LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                             INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                             INNER JOIN mst_kel_brg e ON (e.kel_brg = b.kel_brg)
                             LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                      WHERE a.gttid = 5 AND a.gttid_type = 1 AND a.gltid = {$id}
                      GROUP BY a.gltdid, a.gltid, a.gttid, a.coaid, a.kode_satuan, a.debet, a.debet_curr, a.detailnote, a.gcid, a.curr_rate, a.kode_brg,
                      a.kode_gk, a.coid, a.gttid_type, a.other_code, a.reff_code, a.other_reff_code, a.other_id, a.other_value, a.other_text, a.trans_date,
                      a.reff_date, a.other_date, glt.reff_date, b.nama_brg, spbd.harga_satuan, spbd.harga_satuan_curr, spb.lain_lain, a.vol, glt.other_data,
                      glt.other_value, c.nama_supp, glt.description, d.name_real, a.gttid_sub_type, e.is_consignee, glt.other_data2, a.other_subtotal,
                      spbd.ppn, spb.term, e.is_fixed_asset, b.kel_brg, e.is_service, spb.po_id, spb.bedaharga, ket_item
              ORDER BY b.nama_brg ";
            $rs = $base->dbQuery($sql);
            //var_dump($sql);
            $kode_po = $rs->fields['no_po'];
        $kode_gk = $rs->fields['kode_gk'];
            $grn = $rs->fields['kode_terima'];
            $rsbedaharga = $rs->fields['bedaharga'];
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

            $data_id_update = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'pid_update_penerimaan'");
            $show_tombol = false;
            if($data_id_update !=''){
              $query_pid = $base->dbquery("SELECT pid FROM person WHERE pid IN ($data_id_update)");

              while (!$query_pid->EOF) {
                
                if($_SESSION['userdata']->pid==$query_pid->fields['pid']){
                  $show_tombol = true;
                  break;
                }
                $query_pid->movenext();
              }
        }

        $sql_cek = "SELECT trans_date, kode_gk, kode_brg, kode_satuan, sum(vol) AS vol, reff_date FROM gl_transdetail WHERE gttid=5 AND gltid=$id AND kode_gk IS NOT NULL AND reff_date IS NOT NULL
              GROUP BY trans_date, kode_gk, kode_brg, kode_satuan, reff_date";
            $rs_cek = $base->dbquery($sql_cek);
            // $rec = $rs_cek->fields;
            $kode_gk = $rs_cek->fields['kode_gk'];

            //mencari list kode_brg sambil check
            $kode_brg = array();
            while (!$rs_cek->EOF)
            {
              $kode_brg[$rs_cek->fields['kode_brg']] = $rs_cek->fields['kode_brg'];

                    $cek_used = $base->dbgetone("SELECT get_minus_date('{$rs_cek->fields['kode_brg']}','{$rs_cek->fields['kode_satuan']}',{$rs_cek->fields['kode_gk']},'{$rs_cek->fields['reff_date']}',{$rs_cek->fields['vol']},'{$rs_cek->fields['trans_date']}', DATE(NOW()))");
              if ($cek_used != '')
              {
                $disp_cancel = 'none';
              }
              else{
                $disp_cancel = '';
              }

              $rs_cek->moveNext();
            }

            $tpl->assign(array(
                    'NO_FAKTUR'             => $rs->fields['no_faktur'],
                    'ASAL_PO'               => ($rs->fields['asal_bayar']=='1')?"selected='selected'":"",
                    'ASAL_TANPA_PO'         => ($rs->fields['asal_bayar']=='2')?"selected='selected'":"",
                    'ASAL_KONSINYASI_PO'    => ($rs->fields['asal_bayar']=='3')?"selected='selected'":"",
                    'ASAL_KONSINYASI_NONPO' => ($rs->fields['asal_bayar']=='4')?"selected='selected'":"",
                    'ASAL_DONASI'           => ($rs->fields['asal_bayar']=='5')?"selected='selected'":"",
                    'VTGL_TERIMA'           => date('d-m-Y',strtotime($rs->fields['tgl_terima'])),
                    'VTGL_JATUH_TEMPO'      => date('d-m-Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
                    'POToP'                 => $POToP,
                    'VTGL_FAKTUR'           => date('d-m-Y',strtotime($rs->fields['tgl_faktur'])),
                    'NO_PO'                 => $rs->fields['no_po'],
                    'PO_ID'                 => $rs->fields['po_id'],
                    'VGRN'                  => $grn,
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
                    'VTOMBOL_UPDATE'    => ($show_tombol==true)?'':'none',
                    //'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":"",
                    'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":($rsbedaharga=='t'?"style='display:none;'":""),
                    'VTOKO_LAINLAIN'        => $rs->fields['lain_lain'],
        //            'VDISP_LAIN_LAIN'       => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"":"none",
            'VDISP_LAIN_LAIN'       => $display_lain_lain,
            'DISP_CANCEL'           => $disp_cancel,
                'VDISABLE_LAIN_LAIN'    => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"readonly=\"readonly\"":""
          
           ));
            $total = 0;
            $total_curr = 0;
            while(!$rs->EOF)
            {   
                if($rs->fields['gttid_sub_type']=='bonus')
                {
                    $disc_rp    = $rs->fields['disc_rp'] * $rs->fields['terima'];  // discount itu di simpan per item       
                    $beli       = ($rs->fields['debet']+$disc_rp)/$rs->fields['terima'];
                    //$beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];                    
                    $beli_curr  = $beli/$rs->fields['curr_rate'];
                    $discount   = ($disc_rp/($rs->fields['debet']+$disc_rp))*100;
                    $discount   = floatval(number_format($discount,2,'.',''));
                    
                    $disc_curr  = $disc_rp/$rs->fields['curr_rate'];
                }
                else
                {                   
                    $disc_rp    = $rs->fields['disc_rp'] * $rs->fields['terima'];  // discount itu di simpan per item       
                    $beli       = ($rs->fields['debet']+$disc_rp)/$rs->fields['terima'];
                    //$beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];                    
                    $beli_curr  = $beli/$rs->fields['curr_rate'];
                    $discount   = ($disc_rp/($rs->fields['debet']+$disc_rp))*100;
                    $discount   = floatval(number_format($discount,2,'.',''));
                    
                    $disc_curr  = $disc_rp/$rs->fields['curr_rate'];
                    //$diss         = $rs->fields['disc_rp']*$rs->fields['terima'];                
                    //$discount   = $diss/(($diss+$rs->fields['debet'])/100);
                    //$disc_curr  = $diss/$rs->fields['curr_rate'];

                    $total      = $total + $rs->fields['debet'];
                    $total_curr = $total_curr + $rs->fields['debet_curr'];
                }               
                
                
                
                (!empty($rs->fields['disc_all'])) ? $disc_all   = $rs->fields['disc_all'] : $disc_all = 0;
                (!empty($rs->fields['ppn_persen'])) ? $ppn_persen   = $rs->fields['ppn_persen'] : $ppn_persen = 0;
              
                $tpl->assignDynamic('row',array(
                            'is_bonus'      => $rs->fields['gttid_sub_type'],
                            'coa_inv'       => $rs->fields['coaid'],
                            'kode_brg'      => addslashes($rs->fields['kode_brg']),
                            'nama_brg'      => addslashes($rs->fields['nama_brg']),
                            'expired'       => date('d-m-Y',strtotime($rs->fields['expired_date'])),
                            'jum_po'        => $rs->fields['jum_po']*1,
                            'sudah_terima'  => $rs->fields['sudah_terima']*1,
                            //'jum_belum'     => $rs->fields['belum_terima']*1,
                            'jum_belum'     => ($rs->fields['jum_po'] - $rs->fields['sudah_terima']) *1,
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
                            'subtotal_curr' => $rs->fields['debet_curr'],
                            'gltdid'        => $rs->fields['gltdid'],                           
                            'is_service'    => $rs->fields['is_service'],
                            'kel_brg'       => $rs->fields['kel_brg'],
                            'is_fixed_asset' => $rs->fields['is_fixed_asset'],
                            'kode_spbgb_d'  => '',
                            'ket_item'      => $rs->fields['ket_item'],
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

    #$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
            
        if($_SESSION['userdata']->is_admin == 't')
        {
            if($is_log=='f')
            {
                $sql_where .= " AND is_req_gudang ='t' AND kode_otoritas = 1 AND is_farmasi='t'";
            }
            elseif($is_log == 't')
            {
                $sql_where .= " AND is_req_gudang = 't' AND is_farmasi = 'f'";
            }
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
            'Gudang Penerima'       => $base->getLang('Gudang Penerima'),
            'CMBGUDANGTERIMA'       => $cmbgudang,
        ));
        
        $this->tpl = $tpl;
    } /*}}}*/
 

    function sub_delete_penerimaan_old($base) /*{{{*/
    {
    //$base->db->debug = true;
        $gltid   = intval($this->get_var('gltid'));
        $kode_po = $this->get_var('kode_po');
        $grn         = $this->get_var('grn');
        $is_log  = $this->get_var('is_log');
        $pid     = $_SESSION['userdata']->pid;
        $petugas = $_SESSION['userdata']->real_name;
        
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
        
    $sql = "SELECT * FROM gl_transdetail WHERE gttid=5 AND gltid=$gltid AND kode_gk IS NOT NULL AND reff_date IS NOT NULL LIMIT 1";
    $rs = $base->dbquery($sql);
    $rec = $rs->fields;
    $kode_gk = $rs->fields['kode_gk'];
    
    if ($kode_gk == '')
    {
      die('G/L Not found');
    }
        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
    $this->_lock_sql($base, $kode_gk);
            
        if($gltid != '')
        {
    
            $sql_fa_cek     = "SELECT gltid FROM gl_fixed_asset WHERE gltid =".$gltid." AND gfastatus = '4'";
            $rsfa           = $base->dbGetOne($sql_fa_cek);
            if ($rsfa != ""){
                die( "
                    <script>
                        alert('Barang sudah di approve (Fixed Asset), penerimaan barang tidak dapat di cancel');
                        location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid&is_log=$is_log');   
                    </script>           
                ");         
            }else {
                $ok     = $base->dbQuery("DELETE FROM gl_fixed_asset WHERE gltid = $gltid");
            }
    
            $sql = "(SELECT a.kode_brg 
                             FROM gl_transdetail a
                                    INNER JOIN gl_transdetail b ON(a.gltdid=b.reff_id)
                                    INNER JOIN spb_gudang_besar c ON(a.other_reff_code=c.kode_spbgb)
                             WHERE b.vol<0 AND a.other_reff_code='{$kode_po}' AND a.reff_code='{$grn}'
                             LIMIT 1
                            )
                             UNION ALL
                            (SELECT kode_brg 
                             FROM gl_transdetail a
                                    JOIN (
                                        /*cek udah ada AP belum dari penerimaan ini*/
                                        select gltd.gltdid as gltdid_penerimaan
                                        from gl_transdetail gltd 
                                        where gltd.gltid=$gltid and gltd.debet>0 and gltd.gttid=5
                                    ) b ON (a.other_id=b.gltdid_penerimaan)
                             WHERE gttid=6 AND other_reff_code='{$kode_po}' LIMIT 1
                            )";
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

        if ($ok)
        {
          //update inventory_daily ==============================================
          //cara singkat tp agak lama prosesnyadr manual 1-1
          $sql = "SELECT refresh_inventory_daily(DATE('{$rec['trans_date']}'),DATE('{$rec['trans_date']}'), $kode_gk)";
          $ok = $base->dbquery($sql);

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
                        // echo"Proses hapus data penerimaan ditolak !!!\t\nNote : Item yang diterima telah digunakan atau PO tersebut {$kode_po} sudah dibuat AP";
                        echo "<script language='javascript'>
                                    window.alert('Proses hapus data penerimaan ditolak !!!\\t\\nNote : Item yang diterima telah digunakan ATAU \\nPO : {$kode_po} sudah dibuat AP dari penerimaan ini.');
                                    location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid');
                                    
                    </script>";
            }      
            
        }
    
        $this->tpl = $tpl;
    } /*}}}*/

  //1.cek minus per transaksi per hari
  //2. cek A/P
  //3. cek F/A
  //4. replay wac per transaksi
    function sub_delete_penerimaan($base) /*{{{*/
    {
    //$base->db->debug = true;
        $gltid   = intval($this->get_var('gltid'));
        $kode_po = $this->get_var('kode_po');
        $grn         = $this->get_var('grn');
        $is_log  = $this->get_var('is_log');
        $is_inpatient  = $this->get_var('is_inpatient');
        $pid     = $_SESSION['userdata']->pid;
        $petugas = $_SESSION['userdata']->real_name;
        
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        //PENGECEKAN APAKAH SUDAH ADA PENGAKUAN APA BELUM
        $cek_create_ap = $base->dbGetOne(" SELECT DISTINCT gltid
                                             FROM gl_transdetail 
                                             WHERE other_reff_code='{$kode_po}'  AND gttid = 6 AND log_data='{$grn}'");
        if ($cek_create_ap!='') {
            die("<script language='javascript'>
                                            window.alert('Proses hapus data penerimaan GAGAL !!! Karena ".$grn." sudah dibuat pengakuan !');
                                            location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid&is_log=$is_log&is_inpatient=$is_inpatient');   
                                    </script>");
        }
        //PENGECEKAN APAKAH SUDAH ADA PENGAKUAN APA BELUM
        
    $sql = "SELECT trans_date, kode_gk, kode_brg, kode_satuan, sum(vol) AS vol, reff_date FROM gl_transdetail WHERE gttid=5 AND gltid=$gltid AND kode_gk IS NOT NULL AND reff_date IS NOT NULL
      GROUP BY trans_date, kode_gk, kode_brg, kode_satuan, reff_date";
    $rs = $base->dbquery($sql);
    $rec = $rs->fields;
    $kode_gk = $rs->fields['kode_gk'];

    //mencari list kode_brg sambil check
    $kode_brg = array();
    while (!$rs->EOF)
    {
      $kode_brg[$rs->fields['kode_brg']] = $rs->fields['kode_brg'];

            $cek_used = $base->dbgetone("SELECT get_minus_date('{$rs->fields['kode_brg']}','{$rs->fields['kode_satuan']}',{$rs->fields['kode_gk']},'{$rs->fields['reff_date']}',{$rs->fields['vol']},'{$rs->fields['trans_date']}', DATE(NOW()))");
      if ($cek_used != '')
      {
        die("Error: bila dihapus maka {$rs->fields['kode_brg']} akan minus pada $cek_used");
      }

      $rs->moveNext();
    }

    
    if ($kode_gk == '')
    {
      die('G/L Not found');
    }
        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
    //$this->_lock_sql($base, $kode_gk); //harus all gudang lock krn ada wac fix
            
        if($gltid != '')
        {
            $rs_barang = $base->dbQuery("SELECT kode_brg, kode_gk FROM gl_transdetail WHERE gltid=".$gltid." AND reff_date NOTNULL");

            $kode_gk = $rs_barang->fields['kode_gk'];

            $list_lock_barang = array();

            while (!$rs_barang->EOF)
            {
                $list_lock_barang[] = $rs_barang->fields['kode_brg'];
                $rs_barang->movenext();
            }

            $this->inventory_lock_system($base,$kode_gk,$list_lock_barang);

            $sql_fa_cek     = "SELECT gltid FROM gl_fixed_asset WHERE gltid =".$gltid." AND gfastatus = '4'";
            $rsfa           = $base->dbGetOne($sql_fa_cek);
            if ($rsfa != ""){
                die( "
                    <script>
                        alert('Barang sudah di approve (Fixed Asset), penerimaan barang tidak dapat di cancel');
                        location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid&is_log=$is_log&is_inpatient=$is_inpatient');   
                    </script>           
                ");         
            }else {
                $ok     = $base->dbQuery("DELETE FROM gl_fixed_asset WHERE gltid = $gltid");
            }



      //check A/P
            $sql = "SELECT kode_brg 
                             FROM gl_transdetail a
                                    JOIN (
                                        /*cek udah ada AP belum dari penerimaan ini*/
                                        select gltd.gltdid as gltdid_penerimaan
                                        from gl_transdetail gltd 
                                        where gltd.gltid=$gltid and gltd.debet>0 and gltd.gttid=5
                                    ) b ON (a.other_id=b.gltdid_penerimaan)
                             WHERE gttid=6 AND other_reff_code='{$kode_po}' LIMIT 1
                            ";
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
                    window.location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'&is_inpatient='.$is_inpatient.'&'.MYSID.'\');
                </script>';
                }
                else
                {
                        $base->db->rollbackTrans();
                        echo"Proses hapus data penerimaan GAGAL !!!";
                        echo "<script language='javascript'>
                                            window.alert('Proses hapus data penerimaan GAGAL !!!');
                                            location.replace('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=$gltid&is_log=$is_log&is_inpatient=$is_inpatient');   
                                    </script>";
                }
            }  
            else 
            {
                $base->db->rollbackTrans();
                        // echo"Proses hapus data penerimaan ditolak !!!\t\nNote : Item yang diterima telah digunakan atau PO tersebut {$kode_po} sudah dibuat AP";
                        echo "<script language='javascript'>
                                    window.alert('Proses hapus data penerimaan ditolak !!!\\t\\nNote : Item yang diterima telah digunakan ATAU \\nPO : {$kode_po} sudah dibuat AP dari penerimaan ini.');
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
                $po_id        = $record['po_id'];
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
    
    function _action_insert_rev_old($base, $is_log) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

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
        $harga_po        = $this->get_var('harga_po');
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
        

        /*B: jika ada perubahan harga beli */
        $bedaharga = array();
        $naikharga = array();
        $nourutbeda = 0;
        $nourutnaik = 0;
        foreach($kode_brg as $id => $v)
        {
            if($harga[$id] != $harga_po[$id] && $bonus_item[$id]!='bonus')
            {
                $bedaharga[$nourutbeda]['no_po'] = $no_po;
                $bedaharga[$nourutbeda]['kode_brg'] = $kode_brg[$id];
                $bedaharga[$nourutbeda]['kode_satuan'] = $kode_satuan[$id];
                $bedaharga[$nourutbeda]['harga_beli'] = $harga[$id];
                $bedaharga[$nourutbeda]['harga_po'] = $harga_po[$id];
                $nourutbeda++;
            }
            
            //cari harga_dasar master
            $mst_harga_dasar[$id] = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$kode_brg[$id]}'");
            if((round($harga[$id]) > round($harga_po[$id]) || round($harga[$id]) > round($mst_harga_dasar[$id])) && $bonus_item[$id]!='bonus') {
                $naikharga[$nourutnaik]['no_po'] = $no_po;
                $naikharga[$nourutnaik]['kode_brg'] = $kode_brg[$id];
                $naikharga[$nourutnaik]['kode_satuan'] = $kode_satuan[$id];
                $naikharga[$nourutnaik]['harga_beli'] = $harga[$id];
                $naikharga[$nourutnaik]['harga_po'] = $harga_po[$id];
                $nourutnaik++;
            }
        }
        /*E: jika ada perubahan harga beli */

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
                $po_id        = $record['po_id'];
            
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
            
            if($coa_inv[$id] == '' or $coa_inv[$id] == 'null') {
                $errMsg = "Data gagal disimpan.\\nCOA Inventori Kategori {$kel_brg[$id]} \\nuntuk item {$nama_brg[$id]} belum disetting.";
                $base->db->rollbackTrans();
                die("<script language='javascript'>window.alert('$errMsg');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&".MYSID."');</script>");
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
                                                                    (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$id]."','".$kode_fixed_asset."',".$original_amount.",0,'   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$id]."]".$nama_brg[$id]."','".$tgl_terima."','".$rs_fa->fields['is_monthly']."',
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
                    $coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514200'");
                                                    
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

                if($ongkir>0){
                    $coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514100'");
                                                    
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

                if ($diskon_final > 0) {
                    $coaid_diskon_final = $base->dbgetone("SELECT * FROM gl_coa WHERE default_account = 'MY_INCOME_PAYMENT' AND allow_post = 't'");

                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                other_date, other_code, other_reff_code, other_id, other_subtotal)
                            VALUES (".$gltid.", 5, ".$coaid_diskon_final.", ".$diskon_final.", ".$diskon_final.", 'GRN PO#".$no_po." FAKTUR#".$no_faktur." #DISKON FINAL', ".$pid.", ".$pid.",
                                '".$tgl_terima."', '".$gcid."', '".$curr_rate."', ".$coid.", 0, '".$tgl_faktur."', '".$no_faktur."', '".$no_po."', ".$asal_bayar.", ".$diskon_final.")";
                    $ok = $base->dbQuery($sql);

                    $tot_credit = $tot_credit - $diskon_final;
                    $tot_credit_curr = $tot_credit_curr - $diskon_final;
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
                              ".$totround2." ,".$totround2." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #ROUNDING PENERIMAAN TUNAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,2 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                            $ok = $base->dbquery($sql);
                            $tot_credit = $tot_credit + $totround2;
                            $tot_credit_curr = $tot_credit_curr + $totround2;
                        }
                    }
                }
            }
            else
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
                #$coaid = $base->dbGetOne("SELECT coaid_ap FROM mst_supplier WHERE coid='$coid'");
            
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

            // if($bedaharga && is_array($bedaharga) && count($bedaharga) > 0)
            if($is_log!='t' && $naikharga && is_array($naikharga) && count($naikharga) > 0)
            {
                
                echo '<script language="javascript">
                            if(confirm(\'Ada kenaikan harga dasar item dari harga beli di penrimaan ini,\\napakah mau diupdate harga jualnya ?\'))
                            {
                                window.location.replace(\'?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid='.$gltid.'&is_log='.$is_log.'&'.MYSID.' \');
                            }
                            else
                            {
                                window.alert(\'Data Berhasil Disimpan...\');
                                if(window.confirm(\'Print Bukti Penerimaan ?\'))
                                window.open(\'print.php?mod=print_penerimaan_rev&gltid='.$gltid.'\',\'Window1\',\'menubar=no,,,toolbar=yes\');
                                location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'\');
                            }
                        </script>';
                
                
                // loadClass('modules.tarif_perusahaan');
                // return tarif_perusahaan::sub_tarif_perusahaan_list($base,$bedaharga);
                // return tarif_perusahaan::sub_tarif_perusahaan_bedaharga_list($base,$bedaharga);
                //return $this->sub_test_return($base,2);
                // die( );
            }
            else
            {
                echo "<script language='javascript'>
                                            window.alert('Data Berhasil Disimpan...');
                                            if(window.confirm('Print Bukti Penerimaan ?'))
                                                    window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid&is_log={$is_log}&".MYSID."','Window1','menubar=no,,,toolbar=no');
                                            location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log={$is_log}');                                  
                            </script>";
                $this->Q['act'] = '2';
                $this->Q['id']  = $gltid;
            }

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

    function _action_insert_rev_orig($base, $is_log) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
    $this->_lock_sql($base, $this->get_var('kode_gk'));
    require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
    $app = new inventory_transaction($base);

        #$base->db->debug = true;
        
        $no_faktur       = $this->get_var('no_faktur');
        $tgl_terima      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_terima').' '.date('H:i:s')));
        $tgl_faktur      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_faktur').' '.date('H:i:s')));
        $tgl_jatuh_tempo = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_jatuh_tempo').' '.date('H:i:s')));
        $asal_bayar      = $this->get_var('asal_bayar');
        $no_po           = (($asal_bayar=='2')OR($asal_bayar=='4') OR ($asal_bayar=='5'))?$base->dbGetOne("SELECT get_next_kodespbgb('TANPAPO','now()')"): $this->get_var('no_po');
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
        $harga_po        = $this->get_var('harga_po');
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
        

        /*B: jika ada perubahan harga beli */
        $bedaharga = array();
        $naikharga = array();
        $nourutbeda = 0;
        $nourutnaik = 0;
        foreach($kode_brg as $id => $v)
        {
            if($harga[$id] != $harga_po[$id] && $bonus_item[$id]!='bonus')
            {
                $bedaharga[$nourutbeda]['no_po'] = $no_po;
                $bedaharga[$nourutbeda]['kode_brg'] = $kode_brg[$id];
                $bedaharga[$nourutbeda]['kode_satuan'] = $kode_satuan[$id];
                $bedaharga[$nourutbeda]['harga_beli'] = $harga[$id];
                $bedaharga[$nourutbeda]['harga_po'] = $harga_po[$id];
                $nourutbeda++;
            }
            
            //cari harga_dasar master
            $mst_harga_dasar[$id] = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$kode_brg[$id]}'");
            if((round($harga[$id]) > round($harga_po[$id]) || round($harga[$id]) > round($mst_harga_dasar[$id])) && $bonus_item[$id]!='bonus') {
                $naikharga[$nourutnaik]['no_po'] = $no_po;
                $naikharga[$nourutnaik]['kode_brg'] = $kode_brg[$id];
                $naikharga[$nourutnaik]['kode_satuan'] = $kode_satuan[$id];
                $naikharga[$nourutnaik]['harga_beli'] = $harga[$id];
                $naikharga[$nourutnaik]['harga_po'] = $harga_po[$id];
                $nourutnaik++;
            }
        }
        /*E: jika ada perubahan harga beli */

        /*Penerimaan tanpa PO */
        if(($asal_bayar=='2') OR ($asal_bayar=='4') OR ($asal_bayar=='5'))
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
                $po_id        = $record['po_id'];
            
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
            
            if($coa_inv[$id] == '' or $coa_inv[$id] == 'null') {
                $errMsg = "Data gagal disimpan.\\nCOA Inventori Kategori {$kel_brg[$id]} \\nuntuk item {$nama_brg[$id]} belum disetting.";
                $base->db->rollbackTrans();
                die("<script language='javascript'>window.alert('$errMsg');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&".MYSID."');</script>");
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

            $ok=$base->dbQuery($sql);

            if($bonus_item[$id]!='bonus'){
                $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$id];
                $tot_credit = $tot_credit + $subtotal[$id]; 
            }
            else{
                $coaid_bonus = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_BONUS_ITEM'");

                //Jurnal bonus
                $sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                             modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                             other_date, other_code, other_reff_code, other_id, other_subtotal) 
                  VALUES (".$gltid.",5 , ".$coaid_bonus.",
                  ".$subtotal[$id]." ,".$subtotal_curr[$id]." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur.$ket_ongkir." BONUS' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                  ,".$coid." ,7 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                          
                $ok=$base->dbQuery($sql);
            }

      //update inventory_daily ==============================================
      /**
            $rec = array();
            $rec['gttid'] = 5;
            $rec['coa_inv'] = $coa_inv[$id];
            $rec['kode_brg'] = $kode_brg[$id];
            $rec['kode_gk'] = $kode_gk;
            $rec['trans_date'] = $tgl_terima;
            $rec['modify_id'] = $pid;
            $rec['reff_date'] = $expired_date[$id];
      $rec['tipe'] = 'in_pembelian';//terima pembelian
      $sql_satuan = "SELECT (b.isikecil*{$jumlah[$id]}) AS jml,a.kode_satuan as satuan_terkecil FROM mst_barang a, barang_satuan b WHERE a.kode_brg=b.kode_brg AND a.kdoe_brg='{$kode_brg[$id]}' AND b.kode_satuan='{$kode_satuan[$id]}'";
      $rs_jml = $base->dbquery($sql_satuan);
      $jml_new = $rs_jml->fields['jml'];
      if (floatval($jml_new) <= 0)
      {
        $jml_new = $jumlah[$id];
      }
            $rec['vol'] = $jml_new;
      $rec['avg'] = $subtotal[$id] / $rec['vol'];
            $rec['kode_satuan'] = $rs_jml->fields['satuan_terkecil'];

      if ($ok)
      {
        $ok = $app->update_inventory_daily($base, $rec, 'boolean');
      }
      **/
      if ($ok)
      {
        $ok = $base->dbquery("SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY['{$kode_brg[$id]}'])");;
      }

      //====END UPDATE inventory_daily =======================================

            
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
                                                                    (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$id]."','".$kode_fixed_asset."',".$original_amount.",0,'   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$id]."]".$nama_brg[$id]."','".$tgl_terima."','".$rs_fa->fields['is_monthly']."',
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
            
            if($is_tunai=='t' AND $asal_bayar!='3' AND $asal_bayar!='4' AND $asal_bayar!='5'){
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
                              ,".$coid." ,3 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $ppn_rp;
                    $tot_credit_curr = $tot_credit_curr + $ppn_rp;
                }

                if($materai>0){
                    $coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514200'");
                                                    
                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                              VALUES (".$gltid.",5 , ".$coaid_materai.",
                              ".$materai." ,".$materai." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." MATERAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,4 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $materai;
                    $tot_credit_curr = $tot_credit_curr + $materai;
                }

                if($ongkir>0){
                    $coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514100'");
                                                    
                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                              VALUES (".$gltid.",5 , ".$coaid_ongkir.",
                              ".$ongkir." ,".$ongkir." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #BIAYA ANGKUT PEMBELIAN' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,5 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $ongkir;
                    $tot_credit_curr = $tot_credit_curr + $ongkir;
                }

                if ($diskon_final > 0) {
                    $coaid_diskon_final = $base->dbgetone("SELECT * FROM gl_coa WHERE default_account = 'MY_INCOME_PAYMENT' AND allow_post = 't'");

                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                other_date, other_code, other_reff_code, other_id, other_subtotal)
                            VALUES (".$gltid.", 5, ".$coaid_diskon_final.", ".$diskon_final.", ".$diskon_final.", 'GRN PO#".$no_po." FAKTUR#".$no_faktur." #DISKON FINAL', ".$pid.", ".$pid.",
                                '".$tgl_terima."', '".$gcid."', '".$curr_rate."', ".$coid.", 6, '".$tgl_faktur."', '".$no_faktur."', '".$no_po."', ".$asal_bayar.", ".$diskon_final.")";
                    $ok = $base->dbQuery($sql);

                    $tot_credit = $tot_credit - $diskon_final;
                    $tot_credit_curr = $tot_credit_curr - $diskon_final;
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
                              ".$totround2." ,".$totround2." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #ROUNDING PENERIMAAN TUNAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,2 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                            $ok = $base->dbquery($sql);
                            $tot_credit = $tot_credit + $totround2;
                            $tot_credit_curr = $tot_credit_curr + $totround2;
                        }
                    }
                }
            }
            else{
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
                
                if($asal_bayar=='3' OR $asal_bayar=='4')
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_KONSINYASI'");

                if($asal_bayar=='5')
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_DONASI'");
            }
                
                #$coaid = $base->dbGetOne("SELECT coaid_ap FROM mst_supplier WHERE coid='$coid'");
            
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

            // if($bedaharga && is_array($bedaharga) && count($bedaharga) > 0)
            if($is_log!='t' && $naikharga && is_array($naikharga) && count($naikharga) > 0)
            {
                
                echo '<script language="javascript">
                            if(confirm(\'Ada kenaikan harga dasar item dari harga beli di penrimaan ini,\\napakah mau diupdate harga jualnya ?\'))
                            {
                                window.location.replace(\'?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid='.$gltid.'&is_log='.$is_log.'&'.MYSID.' \');
                            }
                            else
                            {
                                window.alert(\'Data Berhasil Disimpan...\');
                                if(window.confirm(\'Print Bukti Penerimaan ?\'))
                                window.open(\'print.php?mod=print_penerimaan_rev&gltid='.$gltid.'\',\'Window1\',\'menubar=no,,,toolbar=yes\');
                                location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'\');
                            }
                        </script>';
                
                
                // loadClass('modules.tarif_perusahaan');
                // return tarif_perusahaan::sub_tarif_perusahaan_list($base,$bedaharga);
                // return tarif_perusahaan::sub_tarif_perusahaan_bedaharga_list($base,$bedaharga);
                //return $this->sub_test_return($base,2);
                // die( );
            }
            else
            {
                echo "<script language='javascript'>
                                            window.alert('Data Berhasil Disimpan...');
                                            if(window.confirm('Print Bukti Penerimaan ?'))
                                                    window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid&is_log={$is_log}&".MYSID."','Window1','menubar=no,,,toolbar=no');
                                            location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log={$is_log}');                                  
                            </script>";
                $this->Q['act'] = '2';
                $this->Q['id']  = $gltid;
            }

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
        
//       if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;


        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
    #$this->_lock_sql($base, $this->get_var('kode_gk'));
    $base->dbquery($this->_new_lock_sql_gk($base,$this->get_var('kode_gk')));
    require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
    $app = new inventory_transaction($base);

        #$base->db->debug = true;
        
        $no_faktur       = $this->get_var('no_faktur');
        $tgl_terima      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_terima').' '.date('H:i:s')));
        $tgl_faktur      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_faktur').' '.date('H:i:s')));
        // $tgl_jatuh_tempo = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_jatuh_tempo').' '.date('H:i:s')));
        $tgl_jatuh_tempo = NULL; // TID 109504
        $asal_bayar      = $this->get_var('asal_bayar');
        $no_po           = (($asal_bayar=='2')OR($asal_bayar=='4') OR ($asal_bayar=='5'))?$base->dbGetOne("SELECT get_next_kodespbgb('TANPAPO','now()')"): $this->get_var('no_po');
        // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
        // tanggal PO untuk fixed asset yang otomatis terbentuk dari penerimaan (diambil sekali, di luar loop item)
        $tgl_po_asset     = $base->dbGetOne("SELECT to_char(tgl_spbgb,'YYYY-MM-DD') FROM spb_gudang_besar WHERE kode_spbgb = '".$no_po."'");
        $val_tgl_po_asset = ($tgl_po_asset != '') ? "'".$tgl_po_asset."'" : 'NULL';
        // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
        $coid            = $this->get_var('coid');
        $kode_supp       = $this->get_var('kode_supp');
        $pid             = $_SESSION['userdata']->pid;
        $keterangan      = $this->get_var('ket');
        $user_id         = $this->S['userdata']->pid;
        $ppn             = $this->get_var('ppn_persen',0);
        $ppn_rp          = $this->get_var('ppn_rp',0);
        $ppn_ptkp        = $this->get_var('ppn_ptkp'); # ptkp - isal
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
        $harga_po        = $this->get_var('harga_po');
        $harga_curr      = $this->get_var('beli_curr');
        $discount        = $this->get_var('discount');
        $disc_rp         = $this->get_var('disc_rp');
        $disc_curr       = $this->get_var('disc_curr');
        $subtotal        = $this->get_var('subtotal_rp');
        $subtotal_curr   = $this->get_var('subtotal_curr');
        $ket_item        = $this->get_var('ket_item');
    $list_po_did = $this->get_var('list_po_did', array());
        #$kode_gk         = ($is_log=='t')?2:1; //1 gudang utama farmasi; 2gudang utama logistik

        $kode_gk         = $this->get_var('kode_gk');
        $modify_time_po  = $this->get_var('modify_time_po');
        $ok              = true;
        $lain_lain       = $this->get_var('toko_lain_lain');
        $lokasi           = $this->get_var('lokasi');//add cv
        $is_inpatient    = $this->get_var('is_inpatient','f');
        $is_inpatient_txt= $is_inpatient == 't' ? 'inpatient' : 'outpatient';
        if($is_log == 't'){
            $is_inpatient_txt = $is_inpatient_txt.'-log';    
        }

        /*B: jika ada perubahan harga beli */
        $bedaharga = array();
        $naikharga = array();
        $nourutbeda = 0;
        $nourutnaik = 0;
        foreach($kode_brg as $id => $v)
        {
            if($harga[$id] != $harga_po[$id] && $bonus_item[$id]!='bonus')
            {
                $bedaharga[$nourutbeda]['no_po'] = $no_po;
                $bedaharga[$nourutbeda]['kode_brg'] = $kode_brg[$id];
                $bedaharga[$nourutbeda]['kode_satuan'] = $kode_satuan[$id];
                $bedaharga[$nourutbeda]['harga_beli'] = $harga[$id];
                $bedaharga[$nourutbeda]['harga_po'] = $harga_po[$id];
                $nourutbeda++;
            }
            
            //cari harga_dasar master
            $mst_harga_dasar[$id] = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$kode_brg[$id]}'");
            if((round($harga[$id]) > round($harga_po[$id]) || round($harga[$id]) > round($mst_harga_dasar[$id])) && $bonus_item[$id]!='bonus') {
                $naikharga[$nourutnaik]['no_po'] = $no_po;
                $naikharga[$nourutnaik]['kode_brg'] = $kode_brg[$id];
                $naikharga[$nourutnaik]['kode_satuan'] = $kode_satuan[$id];
                $naikharga[$nourutnaik]['harga_beli'] = $harga[$id];
                $naikharga[$nourutnaik]['harga_po'] = $harga_po[$id];
                $nourutnaik++;
            }
        }
        /*E: jika ada perubahan harga beli */

        /*Penerimaan tanpa PO */
        if(($asal_bayar=='2') OR ($asal_bayar=='4') OR ($asal_bayar=='5'))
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
            $record['is_inpatient']     = $is_inpatient;
            $sql = "SELECT * FROM spb_gudang_besar WHERE 1=2";
            $rs  = $base->dbquery($sql);
            $sql = "SELECT * FROM spb_gudang_besar_d WHERE 1=2";
            $rss = $base->dbquery($sql);
            
            $sql  = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            
            $listBarang= array();
            foreach($kode_brg as $id => $v)
            {
                if($bonus_item[$id]!='bonus') // yang bonus jgn di masukin ke PO karena nilainya jadi double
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
            }
            
            foreach($listBarang as $id => $value)
            {
                if (!$ok) break;

                $kode_spbgb_d = $base->dbGetOne("select nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
                $po_id        = $record['po_id'];
            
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
        
        $tgl_jatuh_tempo = (!empty($tgl_jatuh_tempo)) ? "'{$tgl_jatuh_tempo}'" : "NULL";
        $is_ptkp = $this->get_var('cek_ptkp','f');
        $sql="INSERT INTO gl_trans(gttid, description, modify_id, create_id, trans_date, other_date, reff_date, 
                                  gcid, curr_rate, is_posted, kode_gk, coid, reff_name, other_value,other_data,other_id,other_code,other_data2, other_text,is_ptkp) 
                                  VALUES 
                                  (5,'".$keterangan."',".$pid.",".$pid.",'".$tgl_terima."','".$tgl_faktur."',".$tgl_jatuh_tempo.",".$gcid.",".$curr_rate.",FALSE,".$kode_gk.",".$coid.",'".$no_po."',".$ppn_rp.",".$materai.",".$asal_bayar.",'".$no_faktur."',$ongkir, '$is_inpatient_txt','".$is_ptkp."')";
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
            
            if($coa_inv[$id] == '' or $coa_inv[$id] == 'null') {
                $errMsg = "Data gagal disimpan.\\nCOA Inventori Kategori {$kel_brg[$id]} \\nuntuk item {$nama_brg[$id]} belum disetting.";
                $base->db->rollbackTrans();
                die("<script language='javascript'>window.alert('$errMsg');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');</script>");
            }
            
            $disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
            $exp_date = ($is_service[$id]=='t')?"null":"'".$expired_date[$id]."'";
            //$is_use_ptkp = $base->dbGetone("SELECT data FROM configs_rs where confname = 'is_use_ptkp'"); //ptkp - isal
            $is_use_ptkp = $this->get_var('cek_ptkp','f');

            if($is_use_ptkp == 'f') $ppn_ptkp[$id] = 0; //ptkp - isal

            $sql="INSERT INTO gl_transdetail 
                (gltdid,gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,kode_brg ,
                kode_gk ,coid ,gttid_type ,other_date ,other_code ,reff_date ,other_reff_code,other_id,other_value,other_text, gttid_sub_type, other_subtotal, po_reff, log_data, other_data,ppn_persen_barang) 
                VALUES 
                (".$gltdid.",".$gltid.",5,".$coa_inv[$id].",".$jumlah[$id].",'".$kode_satuan[$id]."',".$subtotal[$id].",".$subtotal_curr[$id].",".$curr_rate.",
                                    'GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$kode_brg[$id]." ".$nama_brg[$id]." ".$jumlah[$id]." ".$kode_satuan[$id]." @ ".$curr." ".$harga_curr[$id]."',".$pid.",".$pid.",'".$tgl_terima."','".$gcid."','".$kode_brg[$id]."',
                ".$kode_gk.",".$coid.",1,'".$tgl_faktur."','".$no_faktur."',".$exp_date.",'".$no_po."',".$asal_bayar.",".$disc_rp[$id].",'".$no_batch[$id]."','".$bonus_item[$id]."',".$diskon_final.",'".$po_reff."','{$list_po_did[$id]}', '".$ket_item[$id]."',".$ppn_ptkp[$id].")";

            $ok=$base->dbQuery($sql);

            $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$id];
            $tot_credit = $tot_credit + $subtotal[$id]; 

            // kalau bonus nilainya 0, kalau mau ada jurnal pakai opsi donasi
            /*if($bonus_item[$id]!='bonus'){
                $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$id];
                $tot_credit = $tot_credit + $subtotal[$id]; 
            }
            else{
                $coaid_bonus = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_BONUS_ITEM'");

                //Jurnal bonus
                $sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                             modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                             other_date, other_code, other_reff_code, other_id, other_subtotal, other_data) 
                  VALUES (".$gltid.",5 , ".$coaid_bonus.",
                  ".$subtotal[$id]." ,".$subtotal_curr[$id]." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur.$ket_ongkir." BONUS' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                  ,".$coid." ,7 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.", '".$ket_item[$id]."')";
                          
                $ok=$base->dbQuery($sql);
            }*/

      //update inventory_daily ==============================================
      /**
            $rec = array();
            $rec['gttid'] = 5;
            $rec['coa_inv'] = $coa_inv[$id];
            $rec['kode_brg'] = $kode_brg[$id];
            $rec['kode_gk'] = $kode_gk;
            $rec['trans_date'] = $tgl_terima;
            $rec['modify_id'] = $pid;
            $rec['reff_date'] = $expired_date[$id];
      $rec['tipe'] = 'in_pembelian';//terima pembelian
      $sql_satuan = "SELECT (b.isikecil*{$jumlah[$id]}) AS jml,a.kode_satuan as satuan_terkecil FROM mst_barang a, barang_satuan b WHERE a.kode_brg=b.kode_brg AND a.kdoe_brg='{$kode_brg[$id]}' AND b.kode_satuan='{$kode_satuan[$id]}'";
      $rs_jml = $base->dbquery($sql_satuan);
      $jml_new = $rs_jml->fields['jml'];
      if (floatval($jml_new) <= 0)
      {
        $jml_new = $jumlah[$id];
      }
            $rec['vol'] = $jml_new;
      $rec['avg'] = $subtotal[$id] / $rec['vol'];
            $rec['kode_satuan'] = $rs_jml->fields['satuan_terkecil'];

      if ($ok)
      {
        $ok = $app->update_inventory_daily($base, $rec, 'boolean');
      }
      **/
      if ($ok)
      {
        $ok = $base->dbquery("SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY['{$kode_brg[$id]}'])");;
      }

      //====END UPDATE inventory_daily =======================================

            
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
                                $original_amount = $subtotal_curr[$id] / $jumlah[$id] ; //$original_amount = $harga[$id] - $disc_rp[$id];
                                $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                                //revisi cv, tambah lokasi
                                // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
                                $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,coaid_cashbank,gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid, kode_spbgb, tgl_po) values
                                                                    (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$id]."','".$kode_fixed_asset."',".$original_amount.",0,'   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$id]."]".$nama_brg[$id]."','".$tgl_terima."','".$rs_fa->fields['is_monthly']."',
                                                                    2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$id]."',".$gltid.", '".$no_po."', ".$val_tgl_po_asset.")";
                                // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END
                                    
                                    $ok = $base->dbQuery($sql_fixed_asset);
                        }

                        if($jumlah[$id] > $i)
                        {
                            $n = $jumlah[$id] - $i;

                            $disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
                            $original_amount = $harga[$id] - $disc_rp[$id];
                            $original_amount = $original_amount*$n;


                            $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                            // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] START
                            $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,coaid_cashbank,gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid, kode_spbgb, tgl_po) values
                                                                        (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$id]."','".$kode_fixed_asset."',".$original_amount.",0,' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$id]."]".$nama_brg[$id]."','".$tgl_terima."','".$rs_fa->fields['is_monthly']."',
                                                                            2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','',".$gltid.", '".$no_po."', ".$val_tgl_po_asset.")";
                            // FT-240256-TC100651-CR_2473_-_Penambahan_Tanggal_PO_di_Daftar_Aktiva_Tetap[AI] END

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
            
            if($is_tunai=='t' AND $asal_bayar!='3' AND $asal_bayar!='4' AND $asal_bayar!='5'){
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
                              ,".$coid." ,3 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $ppn_rp;
                    $tot_credit_curr = $tot_credit_curr + $ppn_rp;
                }

                if($materai>0){
                    $coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514200'");
                                                    
                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                              VALUES (".$gltid.",5 , ".$coaid_materai.",
                              ".$materai." ,".$materai." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." MATERAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,4 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $materai;
                    $tot_credit_curr = $tot_credit_curr + $materai;
                }

                if($ongkir>0){
                    $coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514100'");
                                                    
                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                              VALUES (".$gltid.",5 , ".$coaid_ongkir.",
                              ".$ongkir." ,".$ongkir." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #BIAYA ANGKUT PEMBELIAN' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,5 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $ongkir;
                    $tot_credit_curr = $tot_credit_curr + $ongkir;
                }

                if ($diskon_final > 0) {
                    $coaid_diskon_final = $base->dbgetone("SELECT * FROM gl_coa WHERE default_account = 'MY_INCOME_PAYMENT' AND allow_post = 't'");

                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                other_date, other_code, other_reff_code, other_id, other_subtotal)
                            VALUES (".$gltid.", 5, ".$coaid_diskon_final.", ".$diskon_final.", ".$diskon_final.", 'GRN PO#".$no_po." FAKTUR#".$no_faktur." #DISKON FINAL', ".$pid.", ".$pid.",
                                '".$tgl_terima."', '".$gcid."', '".$curr_rate."', ".$coid.", 6, '".$tgl_faktur."', '".$no_faktur."', '".$no_po."', ".$asal_bayar.", ".$diskon_final.")";
                    $ok = $base->dbQuery($sql);

                    $tot_credit = $tot_credit - $diskon_final;
                    $tot_credit_curr = $tot_credit_curr - $diskon_final;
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
                              ".$totround2." ,".$totround2." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #ROUNDING PENERIMAAN TUNAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,2 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                            $ok = $base->dbquery($sql);
                            $tot_credit = $tot_credit + $totround2;
                            $tot_credit_curr = $tot_credit_curr + $totround2;
                        }
                    }
                }
            }
            else{
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
                
                if($asal_bayar=='3' OR $asal_bayar=='4')
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_KONSINYASI'");

                if($asal_bayar=='5')
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_DONASI'");
            }
                
                #$coaid = $base->dbGetOne("SELECT coaid_ap FROM mst_supplier WHERE coid='$coid'");

            if($ppn_rp>0){
							if($is_log == 't'){
	           		$coaid_ppn = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK_LOG' AND allow_post='t'");							
							}else{
								if($is_inpatient == 't'){
                  $coaid_ppn = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'");
                }else{
                  $coaid_ppn = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK_RJ' AND allow_post='t'");
                }
							}

              $nilai_curr = ($gcid==1)?0:$ppn_rp;

              $ppn_rp = ($gcid==1)?$ppn_rp:$ppn_rp * $curr_rate;

              $tot_credit_curr += $ppn_rp;
              $tot_credit += $ppn_rp;

              if($ok)
                $ok = $base->dbQuery("INSERT INTO gl_transdetail ( other_reff_code,GLTID, COAID, DEBET, DEBET_CURR, DETAILNOTE, MODIFY_ID, CREATE_ID, TRANS_DATE,  COID, GTTID, GTTID_TYPE, OTHER_CODE, REFF_CODE, OTHER_VALUE, GCID, IS_POSTED, OTHER_TEXT ,curr_rate) VALUES 
                 ( '', currval('gl_trans_gltid_seq'), $coaid_ppn, $ppn_rp, $nilai_curr, 'GRN PO#".$no_po." FAKTUR#".$invoice." FAKTUR#".$no_faktur.$ket_ongkir." PPN', $user_id, $user_id, '$tgl_terima', $coid, 5, 3,'$invoice', '', $ppn_rp, $gcid, 'f', '$faktur_pajak',$curr_rate)");
            }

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


            /* kondisi beda harga di bypass dulu, permintaaan mang ervil / mang andi */

            // if($is_log!='t' && $naikharga && is_array($naikharga) && count($naikharga) > 0)
            if($bedaharga && is_array($bedaharga) && count($bedaharga) > 0)
            {
                echo '<script language="javascript">
                            if(confirm(\'Ada perbedaan (Harga Naik/Turun) antara harga dasar di master data dengan harga beli yang di inputkan di penerimaan ini ,\\n Silahkan klik OK untuk mengkonfirmasi kenaikan harga dasar dan harga jual yang akan di update pada halaman selanjutnya.\')){
                                window.location.replace(\'?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid='.$gltid.'&is_log='.$is_log.'&is_inpatient='.$is_inpatient.'&'.MYSID.' \');
                            }
                            else
                            {
                                window.alert(\'Data Berhasil Disimpan...\');
                                if(window.confirm(\'Print Bukti Penerimaan ?\'))
                                window.open(\'print.php?mod=print_penerimaan_rev&gltid='.$gltid.'\',\'Window1\',\'menubar=no,,,toolbar=yes\');
                                location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'&is_inpatient='.$is_inpatient.'\');
                            }
                        </script>';
                
                
                // loadClass('modules.tarif_perusahaan');
                // return tarif_perusahaan::sub_tarif_perusahaan_list($base,$bedaharga);
                // return tarif_perusahaan::sub_tarif_perusahaan_bedaharga_list($base,$bedaharga);
                //return $this->sub_test_return($base,2);
                // die( );
            }
            else
            {
                echo "<script language='javascript'>
                                            window.alert('Data Berhasil Disimpan...');
                                            if(window.confirm('Print Bukti Penerimaan ?'))
                                                    window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid&is_log={$is_log}&is_inpatient={$is_inpatient}&".MYSID."','Window1','menubar=no,,,toolbar=no');
                                            location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log={$is_log}&is_inpatient={$is_inpatient}');                                  
                            </script>";
                $this->Q['act'] = '2';
                $this->Q['id']  = $gltid;
            }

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

    function _action_insert_rev_6agustus2020($base, $is_log) /*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
    #$this->_lock_sql($base, $this->get_var('kode_gk'));
    $base->dbquery($this->_new_lock_sql_gk($base,$this->get_var('kode_gk')));
    require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
    $app = new inventory_transaction($base);

        #$base->db->debug = true;
        
        $no_faktur       = $this->get_var('no_faktur');
        $tgl_terima      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_terima').' '.date('H:i:s')));
        $tgl_faktur      = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_faktur').' '.date('H:i:s')));
        $tgl_jatuh_tempo = date('Y-m-d H:i:s',strtotime($this->get_var('tgl_jatuh_tempo').' '.date('H:i:s')));
        $asal_bayar      = $this->get_var('asal_bayar');
        $no_po           = (($asal_bayar=='2')OR($asal_bayar=='4') OR ($asal_bayar=='5'))?$base->dbGetOne("SELECT get_next_kodespbgb('TANPAPO','now()')"): $this->get_var('no_po');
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
        $harga_po        = $this->get_var('harga_po');
        $harga_curr      = $this->get_var('beli_curr');
        $discount        = $this->get_var('discount');
        $disc_rp         = $this->get_var('disc_rp');
        $disc_curr       = $this->get_var('disc_curr');
        $subtotal        = $this->get_var('subtotal_rp');
        $subtotal_curr   = $this->get_var('subtotal_curr');
        $ket_item        = $this->get_var('ket_item');
    $list_po_did = $this->get_var('list_po_did', array());
        #$kode_gk         = ($is_log=='t')?2:1; //1 gudang utama farmasi; 2gudang utama logistik

        $kode_gk         = $this->get_var('kode_gk');
        $modify_time_po  = $this->get_var('modify_time_po');
        $ok              = true;
        $lain_lain       = $this->get_var('toko_lain_lain');
        $lokasi           = $this->get_var('lokasi');//add cv
        

        /*B: jika ada perubahan harga beli */
        $bedaharga = array();
        $naikharga = array();
        $nourutbeda = 0;
        $nourutnaik = 0;
        foreach($kode_brg as $id => $v)
        {
            if($harga[$id] != $harga_po[$id] && $bonus_item[$id]!='bonus')
            {
                $bedaharga[$nourutbeda]['no_po'] = $no_po;
                $bedaharga[$nourutbeda]['kode_brg'] = $kode_brg[$id];
                $bedaharga[$nourutbeda]['kode_satuan'] = $kode_satuan[$id];
                $bedaharga[$nourutbeda]['harga_beli'] = $harga[$id];
                $bedaharga[$nourutbeda]['harga_po'] = $harga_po[$id];
                $nourutbeda++;
            }
            
            //cari harga_dasar master
            $mst_harga_dasar[$id] = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$kode_brg[$id]}'");
            if((round($harga[$id]) > round($harga_po[$id]) || round($harga[$id]) > round($mst_harga_dasar[$id])) && $bonus_item[$id]!='bonus') {
                $naikharga[$nourutnaik]['no_po'] = $no_po;
                $naikharga[$nourutnaik]['kode_brg'] = $kode_brg[$id];
                $naikharga[$nourutnaik]['kode_satuan'] = $kode_satuan[$id];
                $naikharga[$nourutnaik]['harga_beli'] = $harga[$id];
                $naikharga[$nourutnaik]['harga_po'] = $harga_po[$id];
                $nourutnaik++;
            }
        }
        /*E: jika ada perubahan harga beli */

        /*Penerimaan tanpa PO */
        if(($asal_bayar=='2') OR ($asal_bayar=='4') OR ($asal_bayar=='5'))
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
                $po_id        = $record['po_id'];
            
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
            
            if($coa_inv[$id] == '' or $coa_inv[$id] == 'null') {
                $errMsg = "Data gagal disimpan.\\nCOA Inventori Kategori {$kel_brg[$id]} \\nuntuk item {$nama_brg[$id]} belum disetting.";
                $base->db->rollbackTrans();
                die("<script language='javascript'>window.alert('$errMsg');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&".MYSID."');</script>");
            }
            
            $disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
            $exp_date = ($is_service[$id]=='t')?"null":"'".$expired_date[$id]."'";
            $sql="INSERT INTO gl_transdetail 
                (gltdid,gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,kode_brg ,
                kode_gk ,coid ,gttid_type ,other_date ,other_code ,reff_date ,other_reff_code,other_id,other_value,other_text, gttid_sub_type, other_subtotal, po_reff, log_data, other_data) 
                VALUES 
                (".$gltdid.",".$gltid.",5,".$coa_inv[$id].",".$jumlah[$id].",'".$kode_satuan[$id]."',".$subtotal[$id].",".$subtotal_curr[$id].",".$curr_rate.",
                                    'GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$kode_brg[$id]." ".$nama_brg[$id]." ".$jumlah[$id]." ".$kode_satuan[$id]." @ ".$curr." ".$harga_curr[$id]."',".$pid.",".$pid.",'".$tgl_terima."','".$gcid."','".$kode_brg[$id]."',
                ".$kode_gk.",".$coid.",1,'".$tgl_faktur."','".$no_faktur."',".$exp_date.",'".$no_po."',".$asal_bayar.",".$disc_rp[$id].",'".$no_batch[$id]."','".$bonus_item[$id]."',".$diskon_final.",'".$po_reff."','{$list_po_did[$id]}', '".$ket_item[$id]."')";

            $ok=$base->dbQuery($sql);

            if($bonus_item[$id]!='bonus'){
                $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$id];
                $tot_credit = $tot_credit + $subtotal[$id]; 
            }
            else{
                $coaid_bonus = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_BONUS_ITEM'");

                //Jurnal bonus
                $sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                             modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                             other_date, other_code, other_reff_code, other_id, other_subtotal, other_data) 
                  VALUES (".$gltid.",5 , ".$coaid_bonus.",
                  ".$subtotal[$id]." ,".$subtotal_curr[$id]." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur.$ket_ongkir." BONUS' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                  ,".$coid." ,7 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.", '".$ket_item[$id]."')";
                          
                $ok=$base->dbQuery($sql);
            }

      //update inventory_daily ==============================================
      /**
            $rec = array();
            $rec['gttid'] = 5;
            $rec['coa_inv'] = $coa_inv[$id];
            $rec['kode_brg'] = $kode_brg[$id];
            $rec['kode_gk'] = $kode_gk;
            $rec['trans_date'] = $tgl_terima;
            $rec['modify_id'] = $pid;
            $rec['reff_date'] = $expired_date[$id];
      $rec['tipe'] = 'in_pembelian';//terima pembelian
      $sql_satuan = "SELECT (b.isikecil*{$jumlah[$id]}) AS jml,a.kode_satuan as satuan_terkecil FROM mst_barang a, barang_satuan b WHERE a.kode_brg=b.kode_brg AND a.kdoe_brg='{$kode_brg[$id]}' AND b.kode_satuan='{$kode_satuan[$id]}'";
      $rs_jml = $base->dbquery($sql_satuan);
      $jml_new = $rs_jml->fields['jml'];
      if (floatval($jml_new) <= 0)
      {
        $jml_new = $jumlah[$id];
      }
            $rec['vol'] = $jml_new;
      $rec['avg'] = $subtotal[$id] / $rec['vol'];
            $rec['kode_satuan'] = $rs_jml->fields['satuan_terkecil'];

      if ($ok)
      {
        $ok = $app->update_inventory_daily($base, $rec, 'boolean');
      }
      **/
      if ($ok)
      {
        $ok = $base->dbquery("SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY['{$kode_brg[$id]}'])");;
      }

      //====END UPDATE inventory_daily =======================================

            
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
                                                                    (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$id]."','".$kode_fixed_asset."',".$original_amount.",0,'   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$id]."]".$nama_brg[$id]."','".$tgl_terima."','".$rs_fa->fields['is_monthly']."',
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
            
            if($is_tunai=='t' AND $asal_bayar!='3' AND $asal_bayar!='4' AND $asal_bayar!='5'){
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
                              ,".$coid." ,3 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $ppn_rp;
                    $tot_credit_curr = $tot_credit_curr + $ppn_rp;
                }

                if($materai>0){
                    $coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514200'");
                                                    
                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                              VALUES (".$gltid.",5 , ".$coaid_materai.",
                              ".$materai." ,".$materai." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." MATERAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,4 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $materai;
                    $tot_credit_curr = $tot_credit_curr + $materai;
                }

                if($ongkir>0){
                    $coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514100'");
                                                    
                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, debet, debet_curr, detailnote, 
                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                              VALUES (".$gltid.",5 , ".$coaid_ongkir.",
                              ".$ongkir." ,".$ongkir." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #BIAYA ANGKUT PEMBELIAN' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,5 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                    $ok = $base->dbquery($sql);
                    $tot_credit = $tot_credit + $ongkir;
                    $tot_credit_curr = $tot_credit_curr + $ongkir;
                }

                if ($diskon_final > 0) {
                    $coaid_diskon_final = $base->dbgetone("SELECT * FROM gl_coa WHERE default_account = 'MY_INCOME_PAYMENT' AND allow_post = 't'");

                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                other_date, other_code, other_reff_code, other_id, other_subtotal)
                            VALUES (".$gltid.", 5, ".$coaid_diskon_final.", ".$diskon_final.", ".$diskon_final.", 'GRN PO#".$no_po." FAKTUR#".$no_faktur." #DISKON FINAL', ".$pid.", ".$pid.",
                                '".$tgl_terima."', '".$gcid."', '".$curr_rate."', ".$coid.", 6, '".$tgl_faktur."', '".$no_faktur."', '".$no_po."', ".$asal_bayar.", ".$diskon_final.")";
                    $ok = $base->dbQuery($sql);

                    $tot_credit = $tot_credit - $diskon_final;
                    $tot_credit_curr = $tot_credit_curr - $diskon_final;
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
                              ".$totround2." ,".$totround2." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur." #ROUNDING PENERIMAAN TUNAI' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                              ,".$coid." ,2 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";
                            $ok = $base->dbquery($sql);
                            $tot_credit = $tot_credit + $totround2;
                            $tot_credit_curr = $tot_credit_curr + $totround2;
                        }
                    }
                }
            }
            else{
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
                
                if($asal_bayar=='3' OR $asal_bayar=='4')
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_KONSINYASI'");

                if($asal_bayar=='5')
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='MY_DONASI'");
            }
                
                #$coaid = $base->dbGetOne("SELECT coaid_ap FROM mst_supplier WHERE coid='$coid'");
            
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

            // if($bedaharga && is_array($bedaharga) && count($bedaharga) > 0)

            /* kondisi beda harga di bypass dulu, permintaaan mang ervil / mang andi */

            /*if($is_log!='t' && $naikharga && is_array($naikharga) && count($naikharga) > 0)
            {
                
                echo '<script language="javascript">
                            if(confirm(\'Ada kenaikan harga dasar item dari harga beli di penrimaan ini,\\napakah mau diupdate harga jualnya ?\'))
                            {
                                window.location.replace(\'?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid='.$gltid.'&is_log='.$is_log.'&'.MYSID.' \');
                            }
                            else
                            {
                                window.alert(\'Data Berhasil Disimpan...\');
                                if(window.confirm(\'Print Bukti Penerimaan ?\'))
                                window.open(\'print.php?mod=print_penerimaan_rev&gltid='.$gltid.'\',\'Window1\',\'menubar=no,,,toolbar=yes\');
                                location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'\');
                            }
                        </script>';*/
                
                
                // loadClass('modules.tarif_perusahaan');
                // return tarif_perusahaan::sub_tarif_perusahaan_list($base,$bedaharga);
                // return tarif_perusahaan::sub_tarif_perusahaan_bedaharga_list($base,$bedaharga);
                //return $this->sub_test_return($base,2);
                // die( );
            /*}
            else
            {*/
                echo "<script language='javascript'>
                                            window.alert('Data Berhasil Disimpan...');
                                            if(window.confirm('Print Bukti Penerimaan ?'))
                                                    window.open('print.php?mod=print_penerimaan_rev&gltid=$gltid&is_log={$is_log}&".MYSID."','Window1','menubar=no,,,toolbar=no');
                                            location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log={$is_log}');                                  
                            </script>";
                $this->Q['act'] = '2';
                $this->Q['id']  = $gltid;
            #}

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

    function sub_test_return($base,$a){
        $tpl = $base->_get_tpl("farmasi_list_obat_barang_penerimaan.html");
        echo $a;
        $this->tpl &= $tpl;
    }
    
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
            'Cari Item'     => $base->getLang('Cari Item'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Satuan'        => $base->getLang('Satuan'),
            'No Batch'      => $base->getLang('No Batch'),
            'Di Pesan'      => $base->getLang('Di Pesan'),
            'Sudah diterima'=> $base->getLang('Sudah diterima'),
            'KODE_ROW'      => $kode,
            'Stok Available'=> $base->getLang('Belum diterima'),
            'TUTUP'         => $base->getLang('TUTUP'),
            'VKODE_PENERIMAAN'  => $kode_penerimaan,
            'LOGIS_F'       => $log_is_f,
            'LOGIS_T'       => $log_is_t,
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
                
        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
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
                    'VNAMA_ITEM'      => $rs->fields['nama_brg'],
                    'VSATUAN'         => $rs->fields['kode_satuan'],
                    //'VNO_BATCH'       => $rs->fields['nobatch'],
                    'VPESAN'          => $this->format_money($base,$rs->fields['pesan']),
                    'VTERIMA'         => $rs->fields['vol_terima'],
                    'VSTOK_AVAILABLE' => $jum_brg,
                    'PILIH'           => $pilih,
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
        
        //$base->db->debug = true;   
        $is_log      = $this->get_var('is_log','f');
        $no_po       = $this->get_var('no_po');
        $key_search  = $this->get_var('key_search');
        $asal_barang = $this->get_var('asal_barang'); 
        $konsinyasi  = $this->get_var('konsinyasi');
        $addJOIN     = '';
        $addJOIN2    = '';
        $gltid       = $this->get_var('id',-1);
      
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
            'Cari Item'     => $base->getLang('Cari Item'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Satuan'        => $base->getLang('Satuan'),
            'No Batch'      => $base->getLang('No Batch'),
            'Di Pesan'      => $base->getLang('Di Pesan'),
            'Sudah diterima'=> $base->getLang('Sudah diterima'),
            'Belum Diterima'=> $base->getLang('Belum diterima'),
            'Harga Beli'    => $base->getLang('Harga Beli'),
            'Kode Item'     => $base->getLang('Kode Item'),    
            'Tutup'         => $base->getLang('Tutup'),
            'VKEY'          => $key_search,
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
            $sql= "SELECT COALESCE(sum(gl.vol * get_isikecil(gl.kode_brg,spbd.kode_satuan) / bs.isikecil),0) AS jum_telah_terima,
                           MAX(spbd.banyak * get_isikecil(spbd.kode_brg, spbd.kode_satuan) / bs.isikecil)-
                           COALESCE(sum(gl.vol * get_isikecil(gl.kode_brg,gl.kode_satuan) / bs.isikecil),0) AS jum_belum_terima,
                           MAX(spbd.banyak * get_isikecil(spbd.kode_brg,spbd.kode_satuan) / bs.isikecil) AS jum_po,       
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
                        INNER JOIN barang_satuan bs ON (bs.kode_brg = spbd.kode_brg AND bs.kode_satuan = spbd.kode_satuan AND bs.is_aktif IS TRUE)
                        LEFT JOIN gl_transdetail gl ON (gl.gttid = 5 AND 
                                spbd.kode_brg=gl.kode_brg AND 
                                spb.kode_spbgb = gl.other_reff_code AND 
                                gl.kode_brg IS NOT NULL AND
                                gl.kode_gk IS NOT NULL AND
                                gl.vol IS NOT NULL AND
                                gl.reff_date IS NOT NULL AND
                                gl.kode_satuan IS NOT NULL) AND
                                gl.gttid_sub_type<>'bonus' AND
                                gl.gltid <> ".$gltid."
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
        while((!$rs->EOF) AND (($asal_barang=='2') OR ($asal_barang=='4') OR ($asal_barang=='5')))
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
        //$base->db->debug=true;

        //$tpl = $base->_get_tpl('print_penerimaan.html');
					$tpl = $base->_get_tpl('print_penerimaan_new.html');
        //$tpl = $base->_get_tpl('print_penerimaan_hide_price.html');
        $tpl->defineDynamicBlock('list');
        $dp = new dateparse;
        
        $this->info_rs($base,$tpl);
        
        $is_log = $this->get_var('is_log');
        $gltid = $this->get_var('gltid');
        $from = $this->get_var('from');
        
        $sql ="SELECT b.nama_brg, a.vol AS terima, a.kode_satuan ,a.debet, a.debet_curr,
                       a.other_code AS no_faktur, a.reff_code AS kode_terima, a.gcid, a.reff_date as exp_date, a.other_text as batch,
                       a.other_reff_code AS no_po, a.other_id AS asal_bayar, a.other_value AS disc_rp,
                       a.trans_date AS tgl_terima, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                       glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real, c.alamat_supp,
                       glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, spb.term
                       ,spb.lain_lain, a.other_subtotal AS disc_all, glt.other_data2 AS ongkir
                        ,c.is_tunai,spbd.discount,spbd.harga_satuan, a.ppn_persen_barang as ptkp --,spbd.discount_rp as disc_rp
                        ,COALESCE(glt.is_ptkp,'f') as is_ptkp,ee.otoritas_d as nama_gudang
                  FROM gl_transdetail a
                       LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                       LEFT JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                       LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                       LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                       INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                       INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                       LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
											 LEFT JOIN mst_otoritas_d ee ON (a.kode_gk = ee.kode_otoritas_d)
                  WHERE a.gttid = 5 AND a.gttid_type=1 AND a.gltid = {$gltid}
          GROUP BY b.nama_brg, a.vol, a.kode_satuan, a.debet, a.debet_curr, a.other_code, a.reff_code,
                a.gcid, a.reff_date, a.other_text, a.other_reff_code, a.other_id, a.other_value, a.trans_date,
                a.other_date, glt.reff_date, glt.other_data, glt.other_value, c.nama_supp, d.name_real,c.alamat_supp,
                glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, spb.term, spb.lain_lain,
                a.other_subtotal, glt.other_data2, c.is_tunai, spbd.discount, spbd.harga_satuan,a.ppn_persen_barang  --, spbd.discount_rp
                ,COALESCE(glt.is_ptkp,'f'),ee.otoritas_d 
                  ORDER BY b.nama_brg";
        
        $rs = $base->dbQuery($sql);
        $is_use_ptkp = $rs->fields['is_ptkp'];
        
        $ppn = $rs->fields['ppn_rp']/$rs->fields['curr_rate'];
        $materai = $rs->fields['materai']/$rs->fields['curr_rate'];
        $ongkir = $rs->fields['ongkir']/$rs->fields['curr_rate'];
        $disc_all = (!empty($rs->fields['disc_all'])) ? $rs->fields['disc_all'] : 0;
        $is_tunai = $rs->fields['is_tunai'];
        
        if ($is_tunai == 't') {
            $disp_round = '';
            $rounding = $base->dbGetOne("SELECT SUM(debet_curr) FROM gl_transdetail WHERE gltid = {$gltid} AND gttid_type=2 ");
            $cara_bayar = 'Tunai';
        } else {
            $disp_round = 'display:none;';
            $rounding = 0;
            $cara_bayar = 'Kredit';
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
        elseif($rs->fields['asal_bayar']=='4') $asal_bayar = 'Konsinyasi Tanpa PO';
        else $asal_bayar = 'Donasi';

        if($rs->fields['lain_lain']!=''){
           $rs->fields['lain_lain'] = '/ '.$rs->fields['lain_lain']; 
        }else{
            $rs->fields['lain_lain'] = '';
        }

        $tpl->assign(array(
            'SURAT TERIMA BARANG' => $base->getLang('TANDA TERIMA BARANG'),
            'Kode Penerimaan'     => $base->getLang('Kode Penerimaan'),
            'Tanggal Terima'      => $base->getLang('Tanggal Terima'),
            'No Faktur'           => $base->getLang('No Faktur'),
            'Tgl Faktur'          => $base->getLang('Tgl Faktur'),
            'Cara Bayar'          => $base->getLang('Cara Bayar'),
            'Tanggal Jatuh tempo' => $base->getLang('Tanggal Jatuh Tempo'),
            'Keterangan'          => $base->getLang('Keterangan'),
            'Asal Barang'         => $base->getLang('Asal Barang'),
            'No. PO'              => $base->getLang('No. PO'),
            'Nama Supplier'       => $base->getLang('Nama Supplier'),
            'Penerima'            => $base->getLang('Penerima'),
            'KOTA'                => $base->dbgetone("SELECT data FROM configs WHERE confname='city'"),
            'TANGGAL_LENGKAP'     => date('d F Y'),
            'NAME'                => "..................................................",
            'NAME2'               => ($is_log != 't' ) ? "...................................................................................................." : "..................................................",
            'VNAME'                => $rs->fields['name_real'],
            'CURR'                => $base->dbGetOne("SELECT fmtcode FROM gl_currency WHERE gcid=".$rs->fields['gcid']),  
            'VKODE_TERIMA'        => $rs->fields['kode_terima'],
						'VNAMA_GUDANG'        => $rs->fields['nama_gudang'],
            'VTGL_TERIMA'         => date('d F Y',strtotime($rs->fields['tgl_terima'])),
            'VNO_FAKTUR'          => $rs->fields['no_faktur'],
            'VJAM_TERIMA'         => date('H:i:s'),
            'VTGL_FAKTUR'         => date('d F Y',strtotime($rs->fields['tgl_faktur'])),
            'VCARA_BAYAR'         => $cara_bayar,
            'VTGL_JATUH_TEMPO'    => date('d F Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
            'POToP'                 => $POToP,
            'VKETERANGAN'         => $rs->fields['description'],
            'VASAL_BARANG'        => $asal_bayar,
            'VNO_PO'              => $rs->fields['no_po'],
            'VNAMA_SUPP'          => $rs->fields['nama_supp'],
            'VPENERIMA'           => $rs->fields['name_real'],
            'VALAMAT_SUPP'        => $rs->fields['alamat_supp'],
            'VMATERAI'            => number_format($rs->fields['materai'],2,',','.'),
            'VONGKIR'            => number_format($rs->fields['ongkir'],2,',','.'),
            'VPPN'                => number_format($ppn,2,',','.'),
            'VROUNDING'                => number_format($rounding,2,',','.'),
            'VDISP_ROUND'                => (floatval($rounding) > 0 ) ? $disp_round : "display:none;",
            // 'VDISP'               => ($from == 'AP') ? '' : 'display:none;',
            'VDISP'               => '',
            'VDISPPKP'          => $is_use_ptkp =='f' ? 'display:none;' : '',
            'COLTOTAL'          => $is_use_ptkp =='f' ? '8' : '9',
            'VDISKON_FINAL'     => number_format($disc_all,2,',','.'),
            'VPOTONGAN_TAMBAHAN'  => 0,
            'LAIN-LAIN'           => $rs->fields['lain_lain'],          
            'VIS_LOG'           => $is_log,         
            'VIS_LOG_T'           => $is_log == 't' ? '' : 'hidden',
            'VIS_LOG_F'           => $is_log != 't' ? '' : 'hidden',
            'DISP_PEMINTA'           => ($is_log != 't' ) ? "display:none;" : "",
            'TTD_NAME2'           => ($is_log != 't' ) ? "APOTEKER / ASISTEN APOTEKER" : "LOGISTIK UMUM",
						'DISPLOGMUM'						=> ($is_log == 't' && $this->get_var('is_inpatient') == 'f' )? 'none' : '',
    ));
        $no=1;
        $total_disc = 0;
        $total_curr = 0;
        $gcid = $rs->fields['gcid'];
        while(!$rs->EOF)
        {
            if($rs->fields['gttid_sub_type']=='bonus')
            {
                $beli       = (($rs->fields['debet'])/$rs->fields['terima']) + +$rs->fields['disc_rp'];
                // $beli       = ($rs->fields['debet'])/$rs->fields['terima'];
                $beli_curr  = $beli/$rs->fields['curr_rate'];
                //$discount   = ($rs->fields['disc_rp']/($rs->fields['debet']+$rs->fields['disc_rp']))*100;
                $diss = $rs->fields['disc_rp']*$rs->fields['terima'];
                
                if($diss+$rs->fields['debet']!=0)
                    $discount   = $diss/(($diss+$rs->fields['debet'])/100);
                else
                    $discount = 0;

                $disc_curr  = $diss/$rs->fields['curr_rate'];
            }
            else
            {
                $beli       = (($rs->fields['debet'])/$rs->fields['terima']) + +$rs->fields['disc_rp'];
                // $beli       = ($rs->fields['debet'])/$rs->fields['terima'];
                $beli_curr  = $beli/$rs->fields['curr_rate'];
                //$discount   = ($rs->fields['disc_rp']/($rs->fields['debet']+$rs->fields['disc_rp']))*100;
                $diss = $rs->fields['disc_rp']*$rs->fields['terima'];
                
                if($diss+$rs->fields['debet']!=0)
                    $discount   = $diss/(($diss+$rs->fields['debet'])/100);
                else
                    $discount = 0;

                // start ptkp - isal
                if($is_use_ptkp=='t') {
                    //perhitungan diskon yg ptkp
                    $ppn_ptkp = $rs->fields['ptkp'];
                    $hrg_sebelumm_ppn = $rs->fields['debet']/(1+($ppn_ptkp/100));   
                    $discount   = $diss/(($diss+$hrg_sebelumm_ppn)/100);
                    //perhitungan diskon yg ptkp
                }
                // end ptkp - isal
                $disc_curr  = $diss/$rs->fields['curr_rate'];

            }
            
            $total_disc = $total_disc + $disc_curr;
            $total_curr = $total_curr + $rs->fields['debet'];
            
            if($gcid=='1')
            {
                $vdisc_curr = number_format($disc_curr,2,',','.');
                $discount   = number_format($discount,2,',','.');
                $harga      = number_format($beli_curr,2,',','.');
                $subtot     = number_format($rs->fields['debet'],2,',','.');
            }
            else
            {
                $vdisc_curr = number_format($disc_curr,2,',','.');
                $discount   = number_format($discount,2,',','.');
                $harga      = number_format($beli_curr,2,',','.');
                $subtot     = number_format($rs->fields['debet_curr'],2,'.',',');
            }
            
            $tpl->assignDynamic('list', array(
                'VNO'         => $no,
                'VEXP'        => $dp->iddate2isodate($rs->fields['exp_date']),
                'VBATCH'      => $rs->fields['batch'],
                'VNAMA_ITEM'  => $rs->fields['nama_brg'].' '.$rs->fields['gttid_sub_type'],
                'VJML'        => $rs->fields['terima']*1,
                'VSATUAN'     => $rs->fields['kode_satuan'],
                'VHARGA'      => $harga,
                // 'VHARGA'   => $rs->fields['harga_satuan'],
                'VDISKON'     => $discount, 
                'VAFTER_DISC' => $vdisc_curr,
                'VSUB_TOTAL'  => $subtot ,
                'VEXPIRE'     => date('d F Y',strtotime($rs->fields['exp_date'])),  
                'VPPN'        => $ppn_ptkp,         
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
    
    function sub_print_penerimaan_rev_6agustus2020($base) /*{{{*/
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
                       a.other_reff_code AS no_po, a.other_id AS asal_bayar, a.other_value AS disc_rp,
                       a.trans_date AS tgl_terima, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                       glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, d.name_real, 
                       glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, spb.term
                       ,spb.lain_lain, a.other_subtotal AS disc_all, glt.other_data2 AS ongkir
                        ,c.is_tunai,spbd.discount,spbd.harga_satuan --,spbd.discount_rp as disc_rp
                  FROM gl_transdetail a
                       LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                       LEFT JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                       LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                       LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                       INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                       INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                       LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                  WHERE a.gttid = 5 AND a.gttid_type=1 AND a.gltid = {$gltid}
          GROUP BY b.nama_brg, a.vol, a.kode_satuan, a.debet, a.debet_curr, a.other_code, a.reff_code,
                a.gcid, a.reff_date, a.other_text, a.other_reff_code, a.other_id, a.other_value, a.trans_date,
                a.other_date, glt.reff_date, glt.other_data, glt.other_value, c.nama_supp, d.name_real,
                glt.description, a.gcid, a.curr_rate, a.gttid_sub_type, e.is_consignee, spb.term, spb.lain_lain,
                a.other_subtotal, glt.other_data2, c.is_tunai, spbd.discount, spbd.harga_satuan --, spbd.discount_rp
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
            $cara_bayar = 'Tunai';
        } else {
            $disp_round = 'display:none;';
            $rounding = 0;
            $cara_bayar = 'Kredit';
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
        elseif($rs->fields['asal_bayar']=='4') $asal_bayar = 'Konsinyasi Tanpa PO';
        else $asal_bayar = 'Donasi';

        if($rs->fields['lain_lain']!=''){
           $rs->fields['lain_lain'] = '/ '.$rs->fields['lain_lain']; 
        }else{
            $rs->fields['lain_lain'] = '';
        }

        $tpl->assign(array(
            'SURAT TERIMA BARANG' => $base->getLang('TANDA TERIMA BARANG'),
            'Kode Penerimaan'     => $base->getLang('Kode Penerimaan'),
            'Tanggal Terima'      => $base->getLang('Tanggal Terima'),
            'No Faktur'           => $base->getLang('No Faktur'),
            'Tgl Faktur'          => $base->getLang('Tgl Faktur'),
            'Cara Bayar'          => $base->getLang('Cara Bayar'),
            'Tanggal Jatuh tempo' => $base->getLang('Tanggal Jatuh Tempo'),
            'Keterangan'          => $base->getLang('Keterangan'),
            'Asal Barang'         => $base->getLang('Asal Barang'),
            'No. PO'              => $base->getLang('No. PO'),
            'Nama Supplier'       => $base->getLang('Nama Supplier'),
            'Penerima'            => $base->getLang('Penerima'),
            'KOTA'                => $base->dbgetone("SELECT data FROM configs WHERE confname='city'"),
            'TANGGAL_LENGKAP'     => date('d F Y'),
            'NAME'                => "..................................................",
            'NAME2'               => ($is_log != 't' ) ? "...................................................................................................." : "..................................................",
            'VNAME'                => $rs->fields['name_real'],
            'CURR'                => $base->dbGetOne("SELECT fmtcode FROM gl_currency WHERE gcid=".$rs->fields['gcid']),  
            'VKODE_TERIMA'        => $rs->fields['kode_terima'],
            'VTGL_TERIMA'         => date('d F Y',strtotime($rs->fields['tgl_terima'])),
            'VNO_FAKTUR'          => $rs->fields['no_faktur'],
            'VTGL_FAKTUR'         => date('d F Y',strtotime($rs->fields['tgl_faktur'])),
            'VCARA_BAYAR'         => $cara_bayar,
            'VTGL_JATUH_TEMPO'    => date('d F Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
            'POToP'                 => $POToP,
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
            'VDISKON_FINAL'     => number_format($disc_all,2,',','.'),
            'VPOTONGAN_TAMBAHAN'  => 0,
            'LAIN-LAIN'           => $rs->fields['lain_lain'],          
            'VIS_LOG'           => $is_log,         
            'DISP_PEMINTA'           => ($is_log != 't' ) ? "display:none;" : "",
            'TTD_NAME2'           => ($is_log != 't' ) ? "APOTEKER / ASISTEN APOTEKER" : "LOGISTIK UMUM",
    ));
        $no=1;
        $total_disc = 0;
        $total_curr = 0;
        $gcid = $rs->fields['gcid'];
        while(!$rs->EOF)
        {
            if($rs->fields['gttid_sub_type']=='bonus')
            {
                $beli       = (($rs->fields['debet'])/$rs->fields['terima']) + +$rs->fields['disc_rp'];
                // $beli       = ($rs->fields['debet'])/$rs->fields['terima'];
                $beli_curr  = $beli/$rs->fields['curr_rate'];
                //$discount   = ($rs->fields['disc_rp']/($rs->fields['debet']+$rs->fields['disc_rp']))*100;
                $diss = $rs->fields['disc_rp']*$rs->fields['terima'];
                
                $discount   = $diss/(($diss+$rs->fields['debet'])/100);
                $disc_curr  = $diss/$rs->fields['curr_rate'];
            }
            else
            {
                $beli       = (($rs->fields['debet'])/$rs->fields['terima']) + +$rs->fields['disc_rp'];
                // $beli       = ($rs->fields['debet'])/$rs->fields['terima'];
                $beli_curr  = $beli/$rs->fields['curr_rate'];
                //$discount   = ($rs->fields['disc_rp']/($rs->fields['debet']+$rs->fields['disc_rp']))*100;
                $diss = $rs->fields['disc_rp']*$rs->fields['terima'];
                
                $discount   = $diss/(($diss+$rs->fields['debet'])/100);
                $disc_curr  = $diss/$rs->fields['curr_rate'];

                $total_disc = $total_disc + $disc_curr;
                $total_curr = $total_curr + $rs->fields['debet'];
            }
            
            
            if($gcid=='1')
            {
                $vdisc_curr = number_format($disc_curr,2,',','.');
                $discount   = number_format($discount,2,',','.');
                $harga      = number_format($beli_curr,2,',','.');
                $subtot     = number_format($rs->fields['debet'],2,',','.');
            }
            else
            {
                $vdisc_curr = number_format($disc_curr,2,',','.');
                $discount   = number_format($discount,2,',','.');
                $harga      = number_format($beli_curr,2,',','.');
                $subtot     = number_format($rs->fields['debet_curr'],2,'.',',');
            }
            
            $tpl->assignDynamic('list', array(
                'VNO'         => $no,
                'VEXP'        => $dp->iddate2isodate($rs->fields['exp_date']),
                'VBATCH'      => $rs->fields['batch'],
                'VNAMA_ITEM'  => $rs->fields['nama_brg'].' '.$rs->fields['gttid_sub_type'],
                'VJML'        => $rs->fields['terima']*1,
                'VSATUAN'     => $rs->fields['kode_satuan'],
                'VHARGA'      => $harga,
                // 'VHARGA'   => $rs->fields['harga_satuan'],
                'VDISKON'     => $discount, 
                'VAFTER_DISC' => $vdisc_curr,
                'VSUB_TOTAL'  => $subtot ,
                'VEXPIRE'     => date('d F Y',strtotime($rs->fields['exp_date'])),              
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
				// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        $kode_po    = $this->get_var('kode_po');
        $konsinyasi = $this->get_var('konsinyasi');
        $is_log     = $this->get_var('is_log','f');
        // if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
        if($konsinyasi=='yes')
            $addJOIN =" AND c.is_consignee='t'";
            
        $sql = "SELECT COALESCE(sum(gl.vol),0) AS jum_telah_terima,
                     MAX(spbd.banyak) - MAX(COALESCE(pt.jml_po_turunan, 0)) - COALESCE(sum(gl.vol),0) AS jum_belum_terima, MAX(COALESCE(spb.diskon_final,0)) - MAX(COALESCE(gl.other_subtotal,0)) AS diskon_final,MAX(COALESCE(spb.ongkir,0)) AS ongkir,
                     MAX(spbd.banyak) - MAX(COALESCE(pt.jml_po_turunan, 0)) AS jum_po,       
                     b.nama_supp, spb.kode_supp, b.coid,spbd.kode_brg, d.nama_brg, spbd.kode_satuan,MAX(spb.term) AS term, 
                     spbd.harga_satuan, spbd.harga_satuan_curr, spbd.discount, spbd.discount_rp AS disc_rp, spbd.subtot, 
                     spbd.ppn, spbd.ppnrp, spb.totalall,spbd.gcid, curr.fmtcode, spbd.curr_rate, spb.kode_spbgb, c.coa_inv,
                     c.is_consignee AS konsinyasi,spb.po_id,spbd.kode_spbgb_d, MAX(spb.modify_time) AS modify_time_po, c.is_service,c.is_fixed_asset, c.kel_brg,d.is_aktif,split_part(spbd.nomorpr_d,'-',1) as nomor_prnya
                     -- ,COALESCE((SELECT kode_gk FROM spb_gudang_kecil WHERE kode_spbgk = split_part(spbd.nomorpr_d,'-',1))::VARCHAR, '') as kode_gk_pr
                     ,COALESCE((SELECT kode_gk FROM spb_gudang_kecil WHERE kode_spbgk = split_part(spbd.nomorpr_d,'-',1)||'-'||split_part(spbd.nomorpr_d,'-',2))::VARCHAR, '') as kode_gk_pr
                     ,COALESCE(spb.is_aset,'f') as is_aset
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
                    LEFT JOIN (SELECT a.kode_spbgb_d, a.po_id AS po_id_lama, b.po_id AS po_id_baru, b.kode_brg, b.kode_satuan,
                            SUM(b.banyak * get_isikecil(b.kode_brg, b.kode_satuan)) AS jml_po_turunan
                        FROM spb_gudang_besar_d a
                        LEFT JOIN spb_gudang_besar_d b ON a.turunan_to::INTEGER = b.po_id AND a.kode_brg = b.kode_brg AND a.kode_satuan = b.kode_satuan
                        WHERE a.turunan_to IS NOT NULL
                        GROUP BY a.kode_spbgb_d, po_id_lama, po_id_baru, b.kode_brg, b.kode_satuan) pt ON spbd.kode_spbgb_d = pt.kode_spbgb_d
                WHERE spb.kode_spbgb='{$kode_po}' AND d.is_logistik='$is_log'
                GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,spbd.kode_brg, 
                         d.nama_brg, spbd.kode_satuan, spbd.harga_satuan, spbd.harga_satuan_curr, 
                         spbd.discount, spbd.discount_rp, spbd.subtot, spbd.ppn, spbd.ppnrp,
                         spb.totalall,spb.keterangan,spb.kode_supp, b.coid, spbd.gcid, curr.fmtcode, 
                         spbd.curr_rate, spb.kode_spbgb, c.coa_inv, c.is_consignee,spb.po_id,spbd.kode_spbgb_d, c.is_fixed_asset, c.kel_brg, c.is_service,d.is_aktif,split_part(spbd.nomorpr_d,'-',1),(SELECT kode_gk FROM spb_gudang_kecil WHERE kode_spbgk = split_part(spbd.nomorpr_d,'-',1)),COALESCE(spb.is_aset,'f')
                HAVING MAX(spbd.banyak) - MAX(COALESCE(pt.jml_po_turunan, 0)) - COALESCE(SUM(gl.vol),0)>0"; 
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
            'Nama Supplier'      => $base->getLang('Nama Supplier'),
            'Nama Item'          => $base->getLang('Nama Item'),
            'CARI'               => $base->getLang('Cari'),
            'Kode Supplier'      => $base->getLang('Kode Supplier'),
            'Supplier'           => $base->getLang('Supplier'),
            'Alamat'             => $base->getLang('Alamat'),
            'Kota'               => $base->getLang('Kota'),
            'Kode Pos'           => $base->getLang('Kode Pos'),
            'Telepon'            => $base->getLang('Telepon'),
            'Kontak Person'      => $base->getLang('Kontak Person'),
            'Hp'                 => $base->getLang('Hp'),
            'Keterangan'         => $base->getLang('Keterangan'),
            'Total'              => $base->getLang('Jumlah dipesan'),
            'Cari Data PO'       => $base->getLang('Cari Data PO'),
            'No PO'              => $base->getLang('No PO'),
            'Tanggal PO'         => $base->getLang('Tanggal PO'),
            'Kode PO'            => $base->getLang('Kode PO'),
            'VNO_PO'             => $no_po,
            'VTGL_PO'            => $tgl_po,
            'VNAMA_SUPPLIER'     => $nama_supplier,
            'TP'                 => $tp,
            'VKODE_SUPPLIER'     => $kode_supplier,
            'VNAMA_ITEM'         => $nama_item,
        ));

        if($tp=="supplier")
        {
            $tpl->assign(array(
                'DISPLAY_PO'        => 'none',
                'DISPLAY_SUPPLIER'  => '',              
            ));
            $sql="SELECT *, '1' AS gcid, 'Rp' AS fmtcode, '1' AS curr_rate from mst_supplier WHERE lower(kode_supp) like '%%".strtolower($kode_supplier)."%%' and lower(nama_supp) like '%%".strtolower($nama_supplier)."%%' order by nama_supp";
            
            if(!empty($this->P))    $arr=$this->P;
            else if(!empty($this->Q))   $arr=$this->Q;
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
                    'VALAMAT'        => $rs->fields['alamat_supp'],
                    'VKOTA'          => $rs->fields['kota_supp'],
                    'VKODE_POS'      => $rs->fields['kode_pos'],
                    'VKONTAK_PERSON' => $rs->fields['kontak_person'],
                    'VTELEPON'       => $rs->fields['tlp'],
                    'VHP'            => $rs->fields['hp'],
                    'VKETERANGAN'    => $rs->fields['ket'],
                    'PILIH'          => $pilih
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }
        
        if($tp=="po"){
            $tpl->assign(array(
                'DISPLAY_PO'        => '',
                'DISPLAY_SUPPLIER'  => 'none',              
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
                        
            if(!empty($this->P))    $arr=$this->P;
            else if(!empty($this->Q))   $arr=$this->Q;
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
                    'VNAMA_ITEM'     => $rs->fields['nama_brg'],
                    'VKODE_PO'       => $rs->fields['kode_spbgb'],
                    'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
                    'VTANGGAL_PO'    => $dp->dbtstamp2string($rs->fields['tgl_spbgb']),
                    'VTOTAL'         => $this->format_money($base,$rs->fields['banyak']),
                    'VKETERANGAN'    => $rs->fields['keterangan_pr'],
                    'PILIH'          => $pilih,
                ));
                $tpl->parseConcatDynamic('row2');
                $rs->movenext();
            }
        }
        $this->tpl = $tpl;
    } /*}}}*/
    
    
    function sub_farmasi_list_obat_supplier_rev($base) /*{{{*/
    {
       // if($_SESSION['userdata']->pid=='1') $base->db->debug=true;

        $tpl = $base->_get_tpl('farmasi_penerimaan_supplier_rev.html');
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('row2');
        
        $nama_supplier = $this->get_var('nama_supplier');
        $kode_supplier = $this->get_var('kode_supplier');
        $no_po         = $this->get_var('no_po');
        $tgl_po        = $this->get_var('tgl_po', '', 'txt');
        $nama_item     = $this->get_var('nama_item');
        $tp            = $this->get_var('tp');
        $konsinyasi    = $this->get_var('konsinyasi');
        $is_log        = $this->get_var('is_log');
	$is_inpatient  = $this->get_var('is_inpatient');
	$cari = $this->get_var('btn_search', null, 'txt');

        if ($is_log == 't') {
          $is_medis = 'f';
        }else{
          $is_medis = 't';
        }
        
        //if($_SESSION['userdata']->pid=='1')
        $tpl->assign(array(
            'Cari Data Supplier' => $base->getLang('Cari Data Supplier'),
            'Nama Supplier'      => $base->getLang('Nama Supplier'),
            'Nama Item'          => $base->getLang('Nama Item'),
            'CARI'               => $base->getLang('Cari'),
            'Kode Supplier'      => $base->getLang('Kode Supplier'),
            'Supplier'           => $base->getLang('Supplier'),
            'Alamat'             => $base->getLang('Alamat'),
            'Kota'               => $base->getLang('Kota'),
            'Kode Pos'           => $base->getLang('Kode Pos'),
            'Telepon'            => $base->getLang('Telepon'),
            'Kontak Person'      => $base->getLang('Kontak Person'),
            'Hp'                 => $base->getLang('Hp'),
            'Keterangan'         => $base->getLang('Keterangan'),
            'Total'              => $base->getLang('Jumlah dipesan'),
            'Cari Data PO'       => $base->getLang('Cari Data PO'),
            'No PO'              => $base->getLang('No PO'),
            'Tanggal PO'         => $base->getLang('Tanggal PO'),
            'Kode PO'            => $base->getLang('Kode PO'),
            'VNO_PO'             => $no_po,
            'VTGL_PO'            => $tgl_po,
            'VNAMA_SUPPLIER'     => $nama_supplier,
            'TP'                 => $tp,
            'VKONSINYASI'        => $konsinyasi,
            'VIS_LOG'            => $is_log,
            'VKODE_SUPPLIER'     => $kode_supplier,
            'VNAMA_ITEM'         => $nama_item,
            'VIS_INPATIENT'      => $is_inpatient,
            // FT-242854-TC103324-CR_2475_-_Lock_GRN_dan_revisi_tarikan_data_leadtime[AI] START
            'DISP_INFO_ESIGN_PO' => ($is_log == 't') ? 'none' : '',
            // FT-242854-TC103324-CR_2475_-_Lock_GRN_dan_revisi_tarikan_data_leadtime[AI] END
        ));
      
        if($tp=="supplier")
        {
            $tpl->assign(array(
                'DISPLAY_PO'        => 'none',
                'DISPLAY_SUPPLIER'  => '',              
            ));
            $sql="SELECT *, '1' AS gcid, 'Rp' AS fmtcode, '1' AS curr_rate from mst_supplier WHERE COALESCE(is_aktif,'f') = 't' AND is_medis = '".$is_medis."' AND lower(kode_supp) like '%%".strtolower($kode_supplier)."%%' and lower(nama_supp) like '%%".strtolower($nama_supplier)."%%' AND COALESCE(coaid_ap, 0) <> 0 order by nama_supp";
            
            if(!empty($this->P))    $arr=$this->P;
            else if(!empty($this->Q))   $arr=$this->Q;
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
                $pilih='<input class="btn btn-primary" type="button" id="pilih" value="Pilih">';
                $coa_name = $base->dbGetOne("SELECT coaname FROM gl_coa where coaid=".$rs->fields['coaid_ap']);
                $tpl->assignDynamic('row',array(
                    'VNO'            => $i++,
                    'VCOID'          => $rs->fields['coid'],
                    'VKODE_SUPP'     => $rs->fields['kode_supp'],   
                    'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
                    'VALAMAT'        => $rs->fields['alamat_supp'],
                    'VKOTA'          => $rs->fields['kota_supp'],
                    'VKODE_POS'      => $rs->fields['kode_pos'],
                    'VKONTAK_PERSON' => $rs->fields['kontak_person'],
                    'VTELEPON'       => $rs->fields['tlp'],
                    'VHP'            => $rs->fields['hp'],
                    'VKETERANGAN'    => $rs->fields['ket'],
                    'VCOA'           => '<br><p1 style="color:red"> [ '.$coa_name.' ] </p1>',
                    'PILIH'          => $pilih
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }
        
        if($tp=="po"){
            $tpl->assign(array(
                'DISPLAY_PO'        => '',
                'DISPLAY_SUPPLIER'  => 'none',              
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
            else
                $addJOIN = "INNER JOIN mst_kel_brg c ON (c.kel_brg = d.kel_brg AND COALESCE(c.is_consignee, FALSE) IS NOT TRUE)";
            
            if($is_log=='t')
                $addJOIN2 = " AND gol.is_log='t'";
            else
                $addJOIN2 = " AND (gol.is_log='f' OR gol.is_log IS NULL)";

            if ($is_log != 't') $addJOIN2 .= " AND spb.is_inpatient = '$is_inpatient'";

						if ($is_log == 't' && $is_inpatient == 't') {
							$sqladd .= " AND spb.is_aset IS TRUE ";
					  } else {
							$sqladd .= " AND spb.is_aset IS NOT TRUE ";
						}

						//B: setting kondisi approval PO
						if ($is_log == 't') {
							$sqladd .= " AND COALESCE(spb.is_approve, 0) = (CASE WHEN spb.totalall >= 5000000 THEN 3 ELSE 2 END)
								AND COALESCE(spb.reject_at, 0) <> (CASE WHEN spb.totalall >= 5000000 THEN 3 ELSE 2 END)";
						} else {
							$sqladd .= " AND COALESCE(spb.is_approve, 0) = 3 AND COALESCE(spb.reject_at,0) <> 3";
							// FT-242854-TC103324-CR_2475_-_Lock_GRN_dan_revisi_tarikan_data_leadtime[AI] START
							// PO obat/alkes hanya tampil jika sudah selesai di-esign (semua signer tanda tangan), reuse logic esign_status dari cmd=list_po
							// PO yang dibuat pada/sebelum 17 November 2026 tetap bisa dicari walau belum di-esign
							$sqladd .= " AND (
								spb.tgl_spbgb < '2026-11-17'
								OR EXISTS (
									SELECT 1 FROM esign_document ed
									WHERE ed.reff_id = spb.po_id AND ed.source = 'purchasing'
									AND EXISTS (SELECT 1 FROM esign_document_signer eds WHERE eds.edid = ed.edid)
									AND NOT EXISTS (SELECT 1 FROM esign_document_signer eds2 WHERE eds2.edid = ed.edid AND COALESCE(eds2.signer_status, 0) <> 1)
								)
							)";
							// FT-242854-TC103324-CR_2475_-_Lock_GRN_dan_revisi_tarikan_data_leadtime[AI] END
						}
						//E: setting kondisi approval PO
  

        $sql = "SELECT DISTINCT ON (aa.kode_spbgb,aa.tgl_spbgb,aa.nama_supp,aa.kode_supp, 
                aa.coid, aa.keterangan, aa.gcid, aa.curr_rate, aa.fmtcode)
                aa.kode_spbgb,aa.tgl_spbgb,aa.nama_supp,aa.kode_supp, aa.coid,
                aa.keterangan, aa.gcid, aa.curr_rate, aa.fmtcode,aa.po_id
            FROM
            (
                SELECT spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                    spb.keterangan, spbd.gcid, spbd.curr_rate, curr.fmtcode,
                    spbd.kode_brg,--SUM(spbd.banyak * get_isikecil(spbd.kode_brg,spbd.kode_satuan)) AS jml,
                    SUM((spbd.banyak * get_isikecil(spbd.kode_brg,spbd.kode_satuan))- COALESCE(pt.jml_po_turunan, 0)) AS jml, 
                    spb.po_id
                FROM spb_gudang_besar_d spbd 
                INNER JOIN spb_gudang_besar spb ON (spb.po_id = spbd.po_id)
                LEFT JOIN mst_supplier b ON (spb.kode_supp=b.kode_supp)
                INNER JOIN mst_barang d ON (d.kode_brg=spbd.kode_brg)
                INNER JOIN mst_golongan gol ON (gol.kode_golongan=d.kode_golbrg  {$addJOIN2})                     
                {$addJOIN}
                LEFT JOIN gl_currency curr ON curr.gcid=spbd.gcid
                LEFT JOIN (SELECT a.kode_spbgb_d, a.po_id AS po_id_lama, b.po_id AS po_id_baru, b.kode_brg, b.kode_satuan,
                        SUM(b.banyak * get_isikecil(b.kode_brg, b.kode_satuan)) AS jml_po_turunan
                    FROM spb_gudang_besar_d a
                    LEFT JOIN spb_gudang_besar_d b ON a.turunan_to::INTEGER = b.po_id 
                        AND a.kode_brg = b.kode_brg AND a.kode_satuan = b.kode_satuan
                    WHERE a.turunan_to IS NOT NULL
                    GROUP BY a.kode_spbgb_d, po_id_lama, po_id_baru, b.kode_brg, b.kode_satuan
                ) pt ON spbd.kode_spbgb_d = pt.kode_spbgb_d
                WHERE 1=1 AND spb.is_closed <> 't' and lower(spb.kode_spbgb) not ilike '%%xpo%%' 
                    {$sqladd}
                GROUP BY spb.kode_spbgb,spb.tgl_spbgb,b.nama_supp,b.kode_supp, b.coid,
                    spb.keterangan, spbd.gcid, spbd.curr_rate, curr.fmtcode,
                    spbd.kode_brg,spb.po_id
            ) aa
            WHERE aa.jml-coalesce((
                SELECT SUM(bb.vol*get_isikecil(bb.kode_brg,bb.kode_satuan)) FROM gl_transdetail bb
                WHERE bb.gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL
                AND bb.kode_brg=aa.kode_brg AND bb.vol>0 AND bb.gttid_sub_type<>'bonus' 
                AND bb.other_reff_code = aa.kode_spbgb)
                ,0) > 0";
                    
            if(!empty($this->P))    $arr=$this->P;
            else if(!empty($this->Q))   $arr=$this->Q;
            foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
            }
            $link .= $add_link;
            global $QUERY_STRING;
            $QUERY_STRING = $link; 
      $first_run = false;
//      if ($nama_item == '' && $no_po == '' && $tgl_po == '' && $nama_supplier == '')
	if($cari == null)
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
                $pilih='<input class="btn btn-primary" type="button" id="pilih" value="'.$base->getLang('Pilih').'">';
                $tpl->assignDynamic('row2',array(
                    'VNAMA_ITEM'     => $rs->fields['nama_brg'],
                    'VKODE_PO'       => $rs->fields['kode_spbgb'],
                    'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
                    'VTANGGAL_PO'    => date('d-m-Y',strtotime($rs->fields['tgl_spbgb'])),
                    'VTOTAL'         => $this->format_money($base,$rs->fields['banyak']),
                    'VKETERANGAN'    => $rs->fields['keterangan'],
                    'VMODIFY_TIME'   => $rs->fields['modify_time'],
                    'PILIH'          => $pilih,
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
                    {   $adasemua=false;
                        break;
                    }
                    else
                    {   if ((($vjml[$k]+$vsudah[$k]) > $rsd->fields['banyak']) || (round($vharga[$k]) > round($rsd->fields['harga_satuan'])))
                        {   $adasemua=false;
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
        $beda        = false;
        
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
                    {   $beda=false;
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
                        'status'    =>'1',
                        'nama_supp' =>$nama_supp,
                        'nama_brg'  =>$nama_brg,
                    );
            }
   
        die(json_encode($dtJSON));
    }/*}}}*/


    function sub_farmasi_update_penerimaan_old($base) /*{{{*/
    {
        $base->db->debug =true;     
        $dp = new dateparse;
    
        $is_log             = $this->get_var('is_log');
    
        $gltid              = $this->get_var('id');  
        $po_id              = $this->get_var('po_id');
        $tgl_terima         = $this->get_var('tgl_terima');
        $no_faktur          = $this->get_var('no_faktur');        
        $tgl_faktur         = $this->get_var('tgl_faktur');        
        $tgl_jatuh_tempo    = $this->get_var('tgl_jatuh_tempo');        
        $ket                = $this->get_var('ket');        
        $no_po              = $this->get_var('no_po');        
        $coid               = $this->get_var('coid');   
        $kode_gk            = $this->get_var('kode_gk');
        $diskon_final       = $this->get_var('diskon_final',0);
        $curr               = $this->get_var('curr','Rp');
        $curr_rate          = $this->get_var('curr_rate',1);
        $gcid               = $this->get_var('gcid',1);
        $ppn                = $this->get_var('ppn_persen',0);
        $ppn_rp             = $this->get_var('ppn_rp',0);
        $materai            = $this->get_var('materai');
        $ongkir             = $this->get_var('ongkir');
        $totalall           = $this->get_var('totalall');
    
        $gltdid             = $this->get_var('gltdid');
        $nama_brg           = $this->get_var('nama_brg');
        $kode_brg           = $this->get_var('kode_brg');
        $jum_terima_edit    = $this->get_var('jum_terima_edit'); // jumlah lama, sebelum di edit
        $jum_terima         = $this->get_var('jum_terima');
        $satuan             = $this->get_var('satuan');     
        $bonus_item         = $this->get_var('bonus_item');
        $coa_inv            = $this->get_var('coa_inv');
        $is_fixed_asset     = $this->get_var('is_fixed_asset');     
        $is_service         = $this->get_var('is_service');
        $kel_brg            = $this->get_var('kel_brg');
        $no_batch           = $this->get_var('no_batch');
        $expired_edit       = $this->get_var('expired_edit');
        $expired            = $this->get_var('expired');
        $harga              = $this->get_var('beli_rp');
        $harga_po               = $this->get_var('harga_po');
        $harga_curr         = $this->get_var('beli_curr');
        $discount           = $this->get_var('discount');
        $disc_rp            = $this->get_var('disc_rp');
        $disc_curr          = $this->get_var('disc_curr');
        $subtotal           = $this->get_var('subtotal_rp');
        $subtotal_curr      = $this->get_var('subtotal_curr');
        $lokasi             = $this->get_var('lokasi');
            
        if(empty($kode_brg)) // list item tidak boleh kosong
        {
            die("<script>
                     alert('Data GAGAL diupdate ! Barang tidak boleh kosong. ');
                     window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                 </script>");
        }
        
        /*B: jika ada perubahan harga beli */
        $naikharga = array();
        $nourutnaik = 0;
        foreach($kode_brg as $id => $v)
        {           
            //cari harga_dasar master
            $mst_harga_dasar[$id] = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$kode_brg[$id]}'");
            if((round($harga[$id]) > round($harga_po[$id]) || round($harga[$id]) > round($mst_harga_dasar[$id])) && $bonus_item[$id]!='bonus') {
                $naikharga[$nourutnaik]['no_po'] = $no_po;
                $naikharga[$nourutnaik]['kode_brg'] = $kode_brg[$id];
                $naikharga[$nourutnaik]['kode_satuan'] = $kode_satuan[$id];
                $naikharga[$nourutnaik]['harga_beli'] = $harga[$id];
                $naikharga[$nourutnaik]['harga_po'] = $harga_po[$id];
                $nourutnaik++;
            }
        }
        /*E: jika ada perubahan harga beli */   
    
        $ok = true;
            
        $base->db->beginTrans();
            
        //check penerimaan sudah pernah dibuat A/P nya atau belum? kalau udah pernah dibuat A/P ngga boleh di edit
        $sql = "SELECT reff_code FROM gl_transdetail 
                WHERE gttid=6 AND gttid_type=1 AND other_reff_code='".$no_po."' 
                        AND other_id IN (SELECT gltdid FROM gl_transdetail WHERE gltid = ".$gltid.")
                LIMIT 1";
        $cek_ap = $base->dbgetone($sql);
        if($cek_ap != '')
        {
            $base->db->rollbackTrans();             
            die("<script>
                 alert('Data GAGAL diupdate ! Penerimaan sudah dilakukan AP Purchasing ".$cek_ap.". ');
                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
             </script>");
        }
                
        // postednya di false dulu
        $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 'f' WHERE gltid = ".$gltid);
        
        // cek supplier baru apakah berbeda dengan yang lama
        $sqlcek = "SELECT * FROM gl_trans WHERE gltid = ".$gltid;
        $rs_cek = $base->dbquery($sqlcek); 
        if($coid != $rs_cek->fields['coid']) // kalau berbeda ubah juga coid pada PO dan Penerimaan sebelumnya kalau ada
        {
            // coaid lama
            $rs_supp_lama = $base->dbquery("SELECT * FROM mst_supplier WHERE coid = ".$rs_cek->fields['coid']);         
            if($rs_supp->fields['is_tunai']=='t')
                $coaid_lama = $rs_supp_lama->fields['coaid_ap'];
            else
                    $coaid_lama = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
            
            // coaid baru           
            $rs_supp = $base->dbquery("SELECT * FROM mst_supplier WHERE coid = ".$coid);
            if($rs_supp->fields['is_tunai']=='t')
                $coaid = $rs_supp->fields['coaid_ap'];
            else
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
                
            // update PO
            $sqlu = "UPDATE spb_gudang_besar 
                     SET kode_supp = '".$rs_supp->fields['kode_supp']."', 
                         modify_id = ".$_SESSION['userdata']->pid.",
                         modify_time = now()
                     WHERE kode_spbgb = '".$no_po."'";
            $ok = $base->dbQuery($sqlu);
            
            // update penerimaan yang pernah terjadi
            $rs_gltid = $base->dbquery("SELECT * FROM gl_trans WHERE gttid = 5 AND reff_name = '".$no_po."'");
            while(!$rs_gltid->EOF)
            {                           
                // postednya di false dulu
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 'f' WHERE gltid = ".$rs_gltid->fields['gltid']);
                
                // update gl_trans
                $sqlu = "UPDATE gl_trans
                         SET coid = ".$coid.", 
                             modify_id = ".$_SESSION['userdata']->pid.",
                             modify_time = now()
                         WHERE gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                                
                $sqlu = "UPDATE gl_transdetail
                         SET coid = ".$coid."
                         WHERE gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                
                // update jurnal pembalik, materai, pajak, dan ongkos jgn sampai kena update
                $sqlu = "UPDATE gl_transdetail
                         SET coaid = ".$coaid.", 
                             modify_id = ".$_SESSION['userdata']->pid.",
                             modify_time = now()
                         WHERE gttid_type = 0 AND coaid = ".$coaid_lama." AND gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                
                // postednya di true
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$rs_gltid->fields['gltid']);
                
                $rs_gltid->movenext();
            }
        }
        // END - cek supplier baru apakah berbeda dengan yang lama
    
        if($ok)
        {           
            $record = array();
            $record['other_code']       = $no_faktur;
            $record['other_date']       = $tgl_faktur;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            
            $sql = "SELECT * FROM gl_transdetail WHERE gltid=".$gltid;
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rs, $record);  
            $ok = $base->dbQuery($sqli);
        }
    
        if($ok)
        {           
            $record = array();
            $record['description']      = $ket;
            $record['other_value']      = $ppn_rp;
            $record['other_data']       = $materai;
            $record['other_data2']      = $ongkir;
            $record['other_code']       = $no_faktur;
            $record['other_date']       = $tgl_faktur;
            $record['reff_date']        = $tgl_jatuh_tempo;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=".$gltid;
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rs, $record);  
            $ok = $base->dbQuery($sqli);
        }
                    
        // cek gl_transdetail yang hilang / dihapus (batal edit, kalau yg dihapus sudah pernah dipakai)
        $gltdid_list = @implode(",",$gltdid);
        $sql_removed = "SELECT gltdid, kode_satuan, kode_gk, kode_brg, reff_date, vol
                        FROM gl_transdetail 
                        WHERE gttid <> 6 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND kode_satuan IS NOT NULL AND reff_date IS NOT NULL
                                AND gltid = ".$gltid." AND gltdid NOT IN (".$gltdid_list.")";
        $rs_removed = $base->dbquery($sql_removed);
        while(!$rs_removed->EOF)
        {
            // cek apakah sdh sipakai
            $cek_used = $base->dbgetone("SELECT gltdid 
                                        FROM gl_transdetail 
                                        WHERE gttid <> 6 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND kode_satuan IS NOT NULL AND reff_date IS NOT NULL
                                            AND vol < 0 AND reff_id = ".$rs_removed->fields['gltdid']);
            if($cek_used!='') // kalau sudah pernah dipakai tidak boleh dihapus
            {
                            $base->db->rollbackTrans();             
                $rs_used = $base->dbquery("SELECT b.kode_brg||'-'||b.nama_brg as barang, c.typename, a.trans_date, a.vol, a.kode_satuan
                                            FROM gl_transdetail a, mst_barang b, gl_transtype c
                                            WHERE a.kode_brg = b.kode_brg AND a.gttid = c.gttid AND a.gltdid = ".$cek_used);
                die("<script>
                         alert('Data GAGAL diupdate ! Barang ".$rs_used->fields['barang']." sudah pernah digunakan pada tanggal ".$dp->dbtstamp2stringlong($rs_used->fields['trans_date'])." untuk transaksi ".$rs_used->fields['typename']." - ".$rs_used->fields['reff_code']." sejumlah ".$rs_used->fields['vol']." ".$rs_used->fields['kode_satuan'].". ');
                         window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                     </script>");
            }
            
            // cek kalau asset apakah sudah di approve/register atau belum, kalau sudah, batal edit
            $cek_susut = $base->dbgetone("SELECT COUNT(a.gltdid)
                                        FROM gl_transdetail a, mst_barang b, gl_fixed_asset c 
                                        WHERE a.kode_brg = b.kode_brg AND a.gltid = c.gltid AND b.nama_brg = c.gfaname AND c.gfastatus = 4
                                                AND a.gltdid = ".$rs_removed->fields['gltdid']);            
            if($cek_susut > 0)
            {
                $base->db->rollbackTrans();             
                die("<script>
                     alert('Data GAGAL diupdate ! Barang Fixed Asset sudah di register (1). Barang ".$mykode_brg." - ".$nama_brg[$key].". ');
                     window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                 </script>");
            }
            
            $rs_removed->movenext();
        }
        $ok = $base->dbquery("DELETE FROM gl_transdetail WHERE gltid = ".$gltid." AND gttid_type = 1 AND gltdid NOT IN (".$gltdid_list.")");
        // END - cek gl_transdetail yang hilang / dihapus
            
        $asal_bayar = $base->dbgetone("SELECT other_id FROM gl_transdetail WHERE gltid = ".$gltid);     
        // SPB - untuk penerimaan tanpa PO update juga PO nya
        // untuk penerimaan dengan PO mesti edit manual PO nya di menu PO, soalnya bisa jadi penerimaan parsial
        if(($asal_bayar=='2') OR ($asal_bayar=='4'))
        {
            // backup dulu PO nya
            $revno_old = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
            $revno     = $revno_old+1;
            $kode_revisi = '-REV'.$revno;
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup
                                                        SELECT * 
                                                        FROM spb_gudang_besar 
                                                        WHERE po_id = ".$po_id);    
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup
                                                        SELECT * 
                                                        FROM spb_gudang_besar_d 
                                                        WHERE po_id = ".$po_id);
            $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup 
                                                        SET modify_time=now(), 
                                                            create_time=now(), 
                                                            create_id=".$_SESSION['userdata']->pid.", 
                                                            modify_id=".$_SESSION['userdata']->pid.", 
                                                            note_revisi='Edit Penerimaan' 
                                                        WHERE po_id=$po_id AND revno=$revno_old");
            // END - backup dulu PO nya 
        
            $record = array();
            $record['ppn']              = $ppn_rp;
            $record['totalall']         = $totalall;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            $record['revno']            = $revno;
            $sql = "SELECT * FROM spb_gudang_besar WHERE po_id = ".$po_id;
            $rs  = $base->dbquery($sql);
            $sql  = $base->db->getUpdateSQL($rs,$record);
            $ok = $base->dbquery($sql);
        
            $listBarang= array();
            foreach($kode_brg as $id => $v)
            {
                $disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
                $listBarang[$v]['kode_brg']     = $kode_brg[$id];   
                $listBarang[$v]['kode_satuan']  = $satuan[$id];
                if($bonus_item[$id]!='bonus')
                {
                    $listBarang[$v]['banyak']       = $listBarang[$v]['banyak']+$jum_terima[$id];
                    $listBarang[$v]['harga']        = $harga[$id]; //harga_satuan, harga_satuan_curr, harga_awal sama semua tuk penerimaan Tanpa PO
                }               
                $listBarang[$v]['kode_satuan']  = $satuan[$id];
                $listBarang[$v]['subtot']       = $listBarang[$v]['subtot']+$subtotal[$id];
                $listBarang[$v]['discount']     = ($discount[$id]=='')?0:$discount[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
                $listBarang[$v]['discount_rp']  = ($disc_rp[$id]=='')?0:$disc_rp[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
            }
            
            /*echo '<pre>';
            print_r($listBarang);
            echo '</pre>';*/
                 
            foreach($listBarang as $id => $value)
            {
                if (!$ok) break;
     
                // cek kalau sudah ada di update
                $cek_spbd = $base->dbgetone("SELECT kode_spbgb_d FROM spb_gudang_besar_d WHERE kode_brg = '".$listBarang[$id]['kode_brg']."' AND po_id = ".$po_id);
            
                // barang lama
                if($cek_spbd != '')
                {
                    $record = array();
                    $record['banyak']               = $listBarang[$id]['banyak'];
                    $record['kode_satuan']          = $listBarang[$id]['kode_satuan'];
                    $record['subtot']               = $listBarang[$id]['subtot'];
                    $record['harga_satuan']         = $listBarang[$id]['harga'];
                    $record['harga_satuan_curr']    = $listBarang[$id]['harga'];
                    $record['harga_awal']           = $listBarang[$id]['harga'];
                    $record['discount']             = $listBarang[$id]['discount'];
                    $record['discount_rp']          = $listBarang[$id]['discount_rp'];
                    $record['ppn']                  = $ppn;
                    $record['ppnrp']                = $ppn_rp;
                    $record['revno']            = $revno;
                    
                    $sql = "SELECT * FROM spb_gudang_besar_d WHERE kode_spbgb_d= ".$cek_spbd;
                    $rss = $base->dbquery($sql);
                    $sqli = $base->db->getUpdateSql($rss, $record); 
                    if($sqli!='') $ok = $base->dbQuery($sqli);
                }
                // barang baru
                else
                {
                    $record = array();
                    $kode_spbgb_d = $base->dbGetOne("select nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
                    $record['kode_spbgb_d']         = $kode_spbgb_d;
                    $record['po_id']                = $po_id;
                    $record['kode_brg']             = $listBarang[$id]['kode_brg'];
                    $record['banyak']               = $listBarang[$id]['banyak'];
                    $record['kode_satuan']          = $listBarang[$id]['kode_satuan'];
                    $record['subtot']               = $listBarang[$id]['subtot'];
                    $record['harga_satuan']         = $listBarang[$id]['harga'];
                    $record['harga_satuan_curr']    = $listBarang[$id]['harga'];
                    $record['harga_awal']           = $listBarang[$id]['harga'];
                    $record['discount']             = $listBarang[$id]['discount'];
                    $record['discount_rp']          = $listBarang[$id]['discount_rp'];
                    $record['ppn']                  = $ppn;
                    $record['ppnrp']                = $ppn_rp;
                    $record['gcid']                 = 1;
                    $record['curr_rate']            = 1;
                    
                    $sql = "SELECT * FROM spb_gudang_besar_d WHERE 1=2 ";
                    $rss = $base->dbquery($sql);
                    $sqli = $base->db->getInsertSql($rss, $record); 
                    if($sqli!='') $ok = $base->dbQuery($sqli);
                }               
            }
        
            //hapus yang tidak ada di list
            $list_kode_brg = @implode("','",$kode_brg);
            $ok = $base->dbQuery("DELETE FROM spb_gudang_besar_d WHERE po_id = ".$po_id." AND kode_brg NOT IN ('".$list_kode_brg."')");         
        }
    
        // list item            
        $tot_credit = 0; 
        $tot_credit_curr = 0;       
        // update gl_transdetail
        foreach($kode_brg as $key => $mykode_brg)
        {
            $tot_credit = $tot_credit + $subtotal[$key];
            $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$key];
        
            // jumlah tidak boleh kosong
            if($jum_terima[$key]==0)
            {
                die("<script>
                         alert('Data GAGAL diupdate ! Jumlah tidak boleh 0. Barang ".$mykode_brg." - ".$nama_brg[$key].". ');
                         window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                     </script>");
            }
        
            // update
            $record = array();
            $record['detailnote']       = "GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$kode_brg[$key]." ".$nama_brg[$key]." ".$jum_terima[$key]." ".$satuan[$key]." @ ".$curr." ".$harga_curr[$key];
            $record['vol']              = $jum_terima[$key];
            $record['kode_satuan']      = $satuan[$key];
            $record['debet']            = $subtotal[$key];
            $record['debet_curr']       = $subtotal_curr[$key];
            $record['curr_rate']        = $curr_rate;
            $disc_rp[$key]              = ($discount[$key]/100)*$harga[$key];           
            $record['other_value']      = $disc_rp[$key];                       
            $exp_date = ($is_service[$key]=='t')?"null":"'".$expired[$key]."'";         
            $record['reff_date']        = $exp_date;
            $record['other_text']       = $no_batch[$key];
            $record['gttid_sub_type']   = $bonus_item[$key];
            $record['other_subtotal']   = $diskon_final;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
        
            // row lama
            if($gltdid[$key] > 0)
            {
                $cek_used = $base->dbquery("SELECT MAX(a.gltdid) as gltdid, (SUM(a.vol * isikecil) * -1) as vol, b.kode_satuan
                                                                        FROM gl_transdetail a, barang_satuan b
                                                                        WHERE a.gttid <> 6 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL
                                                                            AND a.kode_brg = b.kode_brg AND a.kode_satuan = b.kode_satuan AND a.vol < 0
                                                                            AND a.reff_id = ".$gltdid[$key]."
                                                                        GROUP BY b.kode_satuan");
                // kalau sudah pernah dipakai, ngga bisa ganti expired date
                if($cek_used->fields['gltdid']!='')
                {
                    if($expired[$key]!=$expired_edit[$key])
                    {
                        $base->db->rollbackTrans();             
                        $rs_used = $base->dbquery("SELECT b.kode_brg||'-'||b.nama_brg as barang, c.typename, a.trans_date, a.vol, a.kode_satuan, a.reff_code
                                                                                FROM gl_transdetail a, mst_barang b, gl_transtype c
                                                                                WHERE a.kode_brg = b.kode_brg AND a.gttid = c.gttid AND a.gltdid = ".$cek_used->fields['gltdid']);
                        die("<script>
                                 alert('Data GAGAL diupdate ! Expired Date tidak dapat diubah dari ".$expired[$key]." ke ".$expired_edit[$key].". Barang ".$rs_used->fields['barang']." sudah pernah digunakan pada tanggal ".$dp->dbtstamp2stringlong($rs_used->fields['trans_date'])." untuk transaksi ".$rs_used->fields['typename']." - ".$rs_used->fields['reff_code']." sejumlah ".$rs_used->fields['vol']." ".$rs_used->fields['kode_satuan'].". ');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                             </script>");
                    }
                }
            
                // ngga boleh edit kalau jumlahnya lebih kecil dari yang yang sudah pernah dipakai
                $isikecil = $base->dbgetone("SELECT isikecil FROM barang_satuan WHERE kode_brg = '".$mykode_brg."' AND kode_satuan = '".$satuan[$key]."'");
                $old_vol = $jum_terima_edit[$key] * $isikecil;
                $used_vol = $cek_used->fields['vol'];
                $new_vol = $jum_terima[$key] * $isikecil;
                if($new_vol < $used_vol)
                {
                    $base->db->rollbackTrans();             
                    $rs_used = $base->dbquery("SELECT b.kode_brg||'-'||b.nama_brg as barang, c.typename, a.trans_date, a.vol, a.kode_satuan, a.reff_code
                                                FROM gl_transdetail a, mst_barang b, gl_transtype c
                                                WHERE a.kode_brg = b.kode_brg AND a.gttid = c.gttid AND a.gltdid = ".$cek_used->fields['gltdid']);
                    die("<script>
                             alert('Data GAGAL diupdate ! Jumlah tidak boleh lebih kecil dari yang sudah dipakai. Barang ".$rs_used->fields['barang']." sudah pernah digunakan pada tanggal ".$dp->dbtstamp2stringlong($rs_used->fields['trans_date'])." untuk transaksi ".$rs_used->fields['typename']." - ".$rs_used->fields['reff_code']." sejumlah ".$rs_used->fields['vol']." ".$rs_used->fields['kode_satuan'].". ');
                             window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                         </script>");                   
                }
                                        
                /*echo '<pre>';
                print_r($record);
                echo '</pre>';*/
                            
                $sql = "SELECT * FROM gl_transdetail WHERE gltdid = ".$gltdid[$key];
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rs, $record);  
                $ok = $base->dbQuery($sqli);
            
                // untuk yang fix assets            
                if($is_fixed_asset[$key]=='t') 
                {
                    $selisih = $new_vol - $old_vol;
                    
                    // cek asset apakah sudah di register atau belum, kalau sudah ngga boleh edit penerimaan
                    if($selisih<0)
                    {
                        $cek_susut = $base->dbgetone("SELECT COUNT(a.gltid)
                                                    FROM gl_transdetail a, mst_barang b, gl_fixed_asset c 
                                                    WHERE a.kode_brg = b.kode_brg AND a.gltid = c.gltid AND b.nama_brg = c.gfaname AND c.gfastatus = 4
                                                            AND a.gltdid = ".$gltdid[$key]);                                                          
                        if($cek_susut > $new_vol)
                        {
                            $base->db->rollbackTrans();             
                            die("<script>
                                 alert('Data GAGAL diupdate ! Barang Fixed Asset sudah di register (2). Barang ".$mykode_brg." - ".$nama_brg[$key]." di-Approve/Register sejumlah ".$cek_susut.". ');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                             </script>");
                        }
                    }
                
                    // untuk yang berkurang
                    if($selisih < 0)
                    {
                        $jml_berkurang = $selisih * -1;
                        $yg_dihapus = $base->dbgetone("SELECT array(SELECT gfaid 
                                                                                        FROM gl_fixed_asset
                                                                                        WHERE gltid = ".$gltid." AND gfaname = '".$nama_brg[$key]."' AND gfastatus <> 4
                                                                                        ORDER BY gfaid DESC 
                                                                                        LIMIT ".$jml_berkurang.")");
                        $yg_dihapus = str_replace("{", "", $yg_dihapus);
                        $yg_dihapus = str_replace("}", "", $yg_dihapus);
                        $yg_dihapus = str_replace('"', "", $yg_dihapus);
                        if($yg_dihapus!='')
                            $ok = $base->dbQuery("DELETE FROM gl_fixed_asset WHERE gfaid IN (".$yg_dihapus.")");
                    }
                    // untuk yang lebih
                    if($selisih > 0)
                    {
                        if(!$ok) break;
                        
                        $rs_fa = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='".$kel_brg[$key]."' LIMIT 1");
                     
                        if(!$rs_fa->EOF)
                        {
                            $i=0;
                            
                            for($j=1;$j<=$selisih;$j++)
                            {
                                $i++;
                                if(!$ok) break;
                                
                                $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                                $original_amount = $harga[$key] - $disc_rp[$key];
                                $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                                
                                $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,
                                                                                coaid_cashbank,gfaname,gfacode,original_amount,
                                                                                minimum_value,gfadesc,startdate,is_monthly,gfastatus,
                                                                                coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                    values (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                            '".$kode_fixed_asset."',".$original_amount.",0,
                                                            '   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                            '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",
                                                            ".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
                                                            ".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                        
                                $ok = $base->dbQuery($sql_fixed_asset);
                            }
    
                            if($jumlah[$key] > $i)
                            {
                                $n = $jumlah[$key] - $i;
                                
                                $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                                $original_amount = $harga[$key] - $disc_rp[$key];
                                $original_amount = $original_amount*$n;
                                
                                $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                                $sql_fixed_asset = "INSERT INTO gl_fixed_asset 
                                                                            (coaid_depreciation,coaid_accumulated,coaid_cashbank,
                                                                            gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,
                                                                            gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                        VALUES
                                                                            (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                            '".$kode_fixed_asset."',".$original_amount.",0,
                                                                            ' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                            '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",
                                                                            ".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",
                                                                            '".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                          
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
            }
            // row baru, langsung input aja karena tidak berpengaruh
            else
            {
                $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
                $record['gltdid']           = $gltdid;
                $record['gltid']            = $gltid;
                $record['coaid']            = $coa_inv[$key];
                $record['trans_date']       = $tgl_terima;
                $record['gcid']             = $gcid;
                $record['kode_gk']          = $kode_gk;
                $record['coid']             = $coid;
                $record['gttid_type']       = 1;
                $record['other_date']       = $tgl_faktur;
                $record['other_code']       = $no_faktur;
                $record['other_reff_code']  = $no_po;
                $record['other_id']         = $asal_bayar;
                $record['po_reff']          = $no_po;
                $record['create_id']        = $_SESSION['userdata']->pid;
                $record['create_time']      = 'now()';
                
                $sql = "SELECT * FROM gl_transdetail WHERE 1 = 2 ";
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSql($rs, $record);  
                $ok = $base->dbQuery($sqli);
                
                // untuk yang fix assets            
                if($is_fixed_asset[$key]=='t') 
                {
                    if(!$ok) break;
                    
                    $rs_fa = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='".$kel_brg[$key]."' LIMIT 1");
                 
                    if(!$rs_fa->EOF)
                    {
                        $i=0;
                        
                        for($j=1;$j<=$jumlah[$key];$j++)
                        {
                            $i++;
                            if(!$ok) break;
                            
                            $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                            $original_amount = $harga[$key] - $disc_rp[$key];
                            $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                            
                            $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,
                                                                        coaid_cashbank,gfaname,gfacode,original_amount,
                                                                        minimum_value,gfadesc,startdate,is_monthly,gfastatus,
                                                                        coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                    VALUES (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                        '".$kode_fixed_asset."',".$original_amount.",0,
                                                                        '   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                        '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",
                                                                        ".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
                                                                        ".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                        
                            $ok = $base->dbQuery($sql_fixed_asset);
                        }

                        if($jumlah[$key] > $i)
                        {
                            $n = $jumlah[$key] - $i;
                            
                            $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                            $original_amount = $harga[$key] - $disc_rp[$key];
                            $original_amount = $original_amount*$n;                         
                            
                            $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                            $sql_fixed_asset = "INSERT INTO gl_fixed_asset 
                                                                        (coaid_depreciation,coaid_accumulated,coaid_cashbank,
                                                                        gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,
                                                                        gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                    VALUES
                                                                        (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                        '".$kode_fixed_asset."',".$original_amount.",0,
                                                                        ' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                        '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",
                                                                        ".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",
                                                                        '".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                          
                            $ok = $base->dbQuery($sql_fixed_asset);
                        }
        
                    }
                    else
                    {
                        echo "<script language='javascript'>
                                    window.alert('Auto Generate Item Fixed Asset tidak dapat dilakukan. Kategori Fixed Item ".$kel_brg[$key]." belum disetting. \\t\\nNote :Create Item Fixed Asset harus dilakukan secara manual');
                                                        window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                            </script>";
                    }
                }
            }
        }
        // END - list item
    
        // jurnal lain selain jurnal item / barang
        $pid = $_SESSION['userdata']->pid;
        if($ok)
        {
            // hapus dulu semuanya
            $ok = $base->dbquery("DELETE FROM gl_transdetail WHERE gttid_type = 0 AND gltid = ".$gltid);
            
            $is_tunai = $base->dbGetOne("SELECT is_tunai FROM mst_supplier WHERE coid='$coid'");
            
            if($is_tunai=='t')
            {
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
                    $coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514200'");
                                                    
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

                if($ongkir>0){
                    $coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514100'");
                                                    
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

                if ($diskon_final > 0) {
                    $coaid_diskon_final = $base->dbgetone("SELECT * FROM gl_coa WHERE default_account = 'MY_INCOME_PAYMENT' AND allow_post = 't'");

                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                other_date, other_code, other_reff_code, other_id, other_subtotal)
                            VALUES (".$gltid.", 5, ".$coaid_diskon_final.", ".$diskon_final.", ".$diskon_final.", 'GRN PO#".$no_po." FAKTUR#".$no_faktur." #DISKON FINAL', ".$pid.", ".$pid.",
                                '".$tgl_terima."', '".$gcid."', '".$curr_rate."', ".$coid.", 0, '".$tgl_faktur."', '".$no_faktur."', '".$no_po."', ".$asal_bayar.", ".$diskon_final.")";
                    $ok = $base->dbQuery($sql);

                    $tot_credit = $tot_credit - $diskon_final;
                    $tot_credit_curr = $tot_credit_curr - $diskon_final;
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
            {
                    $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
            }
            
            // jurnal pembalik
            $sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                                                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                                                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                    VALUES (".$gltid.",5 , ".$coaid.",
                    ".$tot_credit." ,".$tot_credit_curr." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur.$ket_ongkir."' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                    ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";                      
            $ok=$base->dbQuery($sql);
        }               
        // END - jurnal lain selain jurnal item / barang
    
        $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid);

        // PERBAIKAN WACC
        //echo 'START WACC FIX';
        // ngga pakai tanggal karena penerimaan ngga ada jam nya, jadi ngga akurat  , pakai > gltid
        foreach($kode_brg as $id => $brg)
        {
            $sqlgroup = "SELECT a.gltid  
                                    FROM gl_trans a
                                        JOIN gl_transdetail aa ON (a.gltid=aa.gltid)
                                    WHERE
                                        TRIM(aa.kode_brg)=TRIM('$brg')
                                        AND a.gltid > ".$gltid."
                                        --AND date(aa.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
                                        AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                                        AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                        AND (aa.gttid IN (10,52,53, 59) OR (aa.gttid = 20 AND COALESCE(a.other_code,'') NOT LIKE 'ADJWAC%'))
                                    GROUP BY a.gltid ";

            //step 2: cari semua transaksi utk dibenerin
            $sql = "SELECT  e.coacode,e.coaname,d.*,COALESCE(c.isikecil,1) AS isikecil, a.*
                                ,i.gltid AS mygltid
                            FROM gl_transdetail a
                                JOIN
                                (
                                 $sqlgroup
                                ) i ON (a.gltid=i.gltid)
                                LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)
                                , mst_barang b, mst_kel_brg d,gl_coa e
                            WHERE  a.kode_brg=b.kode_brg  AND b.kel_brg=d.kel_brg 
                                AND a.coaid=e.coaid
                                AND TRIM(a.kode_brg)=TRIM('$brg')
                                AND a.coaid IN (d.coa_inv, d.coa_cogs, d.coa_cogs_inpatient,d.coa_adjustment)
                                AND a.gttid IN (10,20,52,53, 59) 
                                AND a.gltid > ".$gltid."
                                -- AND date(a.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
                            ORDER BY a.trans_date,a.gltid,a.credit DESC,a.gltdid";

            //echo "<pre>$sql</pre>";exit;

            $totdeb = 0;$totcre = 0;
            //$sqlu = array();
            //$sqlu[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL";

            $stmt = $base->db->Prepare('SELECT 
                                                                            SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc 
                                                                    FROM  gl_transdetail aa
                                                                            LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                                                            INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                                                                            INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                                                                    WHERE
                                                                         TRIM(aa.kode_brg)=TRIM(\''.$brg.'\')
                                                                         AND aa.gltid < ?
                                                                        --AND aa.trans_date < ?
                                                                        AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                                                                        AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                                                        AND aa.gttid IS NOT NULL                    
                                                                    ');     
            $oldg = '';
            $oldg_postfalse = '';
            $rs = $base->dbquery($sql);
                
            // ngga boleh disable trigger, kalau udah lock jurnal ngga boleh edit
            //$base->dbquery("ALTER TABLE gl_transdetail DISABLE TRIGGER ALL");
        
            while (!$rs->EOF)
            {
                $debet = 0;
                $credit = 0;
                if ($oldg != $rs->fields['gltid'])
                {                 
                    if ($oldg != '')
                    {
                        //check
                        if (abs($deb - $cre) > 20)
                        {
                            $base->db->rollbackTrans();                   
                            die("<script>
                                 alert('Data GAGAL disimpan ! Transaksi gltid $oldg tidak balance $deb :: $cre. ');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                                 </script>");
                            //$this->htmldie("Transaksi gltid $oldg tidak balance $deb :: $cre");
                            exit;
                        }
                        //reset
                        $deb = 0;
                        $cre = 0;
                        //unset($sqlu);
                        //$sqlu = array();
        
                    }
                    //cari wac
                    //$base->db->debug = false;
                    //$rsw = $base->db->Execute($stmt,array((string) $rs->fields['trans_date']));
                    $rsw = $base->db->Execute($stmt,array((string) $rs->fields['gltid']));
                    //$base->db->debug = true;
                    $wacc = $rsw->fields['wacc'];
                    //echo "\n<br>WACC: $wacc , gltdid={$rs->fields['gltdid']}";
                }
                //
                if (($rs->fields['gttid'] == 10) || ($rs->fields['gttid'] == 52) || ($rs->fields['gttid'] == 59))
                {
                    if ($rs->fields['vol'] > 0) //cogs
                    {
                    $debet = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
                    }
                    else//if ($rs->fields['credit'] > 0)
                    {
                    $credit = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
                    }
                }
                else
                {
                    if ($rs->fields['debet'] > 0)
                    {
                    $debet = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
                    }
                    elseif ($rs->fields['credit'] > 0)
                    {
                    $credit = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
                    }
                    elseif ($rs->fields['debet'] < 0)
                    {
                    $debet = -1 * (floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']));
                    }
                    else
                    {
                    $credit = -1 * (floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']));
                    }       
                }
        
                if($oldg != $rs->fields['gltid'])
                {
                    // post=true yg lama
                    if($oldg!='') $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$oldg);
                    // post false yang baru supaya bisa di edit
                    $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 'f' WHERE gltid = ".$rs->fields['gltid']);
                    $oldg_postfalse = $rs->fields['gltid'];  /// supaya bisa di true in yang terakhir
                }
                
                //
                if (ABS(($debet+$credit) - ($rs->fields['debet']+$rs->fields['credit'])) > 20)
                {
                    //echo "\n<br> ++ update gltdid={$rs->fields['gltdid']} wacc=".($debet+$credit)." , orig=" . ($rs->fields['debet']+$rs->fields['credit']);
                    $totdeb += $debet;
                    $totcre += $credit;
        
                    $deb += $debet;
                    $cre += $credit;
                            
                    $rec_update = array();
                    $rec_update['debet']        = round($debet,2);
                    $rec_update['credit']       = round($credit,2);
                    $rec_update['debet_curr']   = round($debet,2);
                    $rec_update['credit_curr']  = round($credit,2);
            
                    $sql = "SELECT * FROM gl_transdetail WHERE gltdid={$rs->fields['gltdid']}";
                    $rs_update  = $base->dbQuery($sql);     
                    $sql_update = $base->db->getUpdateSql($rs_update, $rec_update);
                    $ok = $base->dbquery($sql_update);
                                
                    //$sqlu[] = "UPDATE gl_transdetail SET debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs->fields['gltdid']}";
                    //$ok = $base->dbquery("UPDATE gl_transdetail SET debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs->fields['gltdid']}");
                    
                    if ($ok == FALSE)
                    {
                        $err = $base->db->errormsg();
                        $base->db->rollbackTrans();
                        //$this->htmldie($err . " . transaksi di rollback.");
                        die("<script>
                                    alert('Data GAGAL disimpan ! ".$err." ');
                                    window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                                </script>");
                        exit;
                    }
                }
                else
                {
                    $myvalx = ABS($rs->fields['vol']) * $rs->fields['isikecil'];
                    //echo "\n<br> -- skip gltdid={$rs->fields['gltdid']} wacc=".($debet+$credit)/$myvalx." , orig=" . ($rs->fields['debet']+$rs->fields['credit'])/$myvalx;
                }
                    
                $oldg = $rs->fields['gltid'];
                    
                $rs->moveNext();
            }
        
            // post true supaya di cek dan update
            if($oldg_postfalse!='')
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$oldg_postfalse);
            
            //$base->dbquery("ALTER TABLE gl_transdetail ENABLE TRIGGER ALL");

            //=======++CHECK
        
            if (ABS(round($totdeb) - round($totcre)) > 5)
            {
                $base->db->rollbackTrans();
                //echo "<br>TOTAL GA BALANCE $totdeb :::: $totcre <pre>";
                //print_r($sqlu);echo "\n</pre>\n";
                die("<script>
                         alert('Data GAGAL disimpan ! TOTAL GA BALANCE $totdeb :::: $totcre ');
                         window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                     </script>");
                exit;
            }
        }
        // END - PERBAIKAN WACC

        if($base->db->debug)
        {
                $base->db->rollbackTrans();
                die("DEBUG");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
                                
            if($is_log!='t' && $naikharga && is_array($naikharga) && count($naikharga) > 0)
            {
                echo '<script language="javascript">
                            if(confirm(\'Ada kenaikan harga dasar item dari harga beli di penrimaan ini,\\napakah mau diupdate harga jualnya ?\'))
                            {
                                window.location.replace(\'?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid='.$gltid.'&is_log='.$is_log.'&'.MYSID.' \');
                            }
                            else
                            {
                                window.alert(\'Data Berhasil Disimpan...\');
                                if(window.confirm(\'Print Bukti Penerimaan ?\'))
                                window.open(\'print.php?mod=print_penerimaan_rev&gltid='.$gltid.'\',\'Window1\',\'menubar=no,,,toolbar=yes\');
                                location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'\');
                            }
                        </script>';
                
                
                // loadClass('modules.tarif_perusahaan');
                // return tarif_perusahaan::sub_tarif_perusahaan_list($base,$bedaharga);
                // return tarif_perusahaan::sub_tarif_perusahaan_bedaharga_list($base,$bedaharga);
                //return $this->sub_test_return($base,2);
                // die( );
            } else {                
                die("<script>
                                 alert('Data berhasil disimpan !');
                                 window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=".$is_log."');
                         </script>");
            }
        }
        else
        {
                $base->db->rollbackTrans();
                
                die("<script>
                                 alert('Data GAGAL disimpan !');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                         </script>");
        }
    }/*}}}*/

  //1.cek minus per transaksi per hari
  //2. cek A/P
  //3. cek F/A
    //4. replay wac per transaksi
    function sub_farmasi_update_penerimaan($base) /*{{{*/
    {
        $base->db->debug =true;
        $dp = new dateparse;
    
        $is_log             = $this->get_var('is_log');
    
        $gltid              = $this->get_var('id');  
        $po_id              = $this->get_var('po_id');
        $tgl_terima         = $this->get_var('tgl_terima');
        $no_faktur          = $this->get_var('no_faktur');        
        $tgl_faktur         = $this->get_var('tgl_faktur');        
        $tgl_jatuh_tempo    = $this->get_var('tgl_jatuh_tempo');        
        $ket                = $this->get_var('ket');        
        $no_po              = $this->get_var('no_po');        
        $coid               = $this->get_var('coid');   
        $kode_gk            = $this->get_var('kode_gk');
        $diskon_final       = $this->get_var('diskon_final',0);
        $curr               = $this->get_var('curr','Rp');
        $curr_rate          = $this->get_var('curr_rate',1);
        $gcid               = $this->get_var('gcid',1);
        $ppn                = $this->get_var('ppn_persen',0);
        $ppn_rp             = $this->get_var('ppn_rp',0);
        $materai            = $this->get_var('materai');
        $ongkir             = $this->get_var('ongkir');
        $totalall           = $this->get_var('totalall');
        $ket_item           = $this->get_var('ket_item');
        $ppn_ptkp           = $this->get_var('ppn_ptkp');
    
        $gltdid             = $this->get_var('gltdid');
        $nama_brg           = $this->get_var('nama_brg');
        $kode_brg           = $this->get_var('kode_brg');
        $jum_terima_edit    = $this->get_var('jum_terima_edit'); // jumlah lama, sebelum di edit
        $jum_terima         = $this->get_var('jum_terima');
        $satuan             = $this->get_var('satuan');     
        $bonus_item         = $this->get_var('bonus_item');
        $coa_inv            = $this->get_var('coa_inv');
        $is_fixed_asset     = $this->get_var('is_fixed_asset');     
        $is_service         = $this->get_var('is_service');
        $kel_brg            = $this->get_var('kel_brg');
        $no_batch           = $this->get_var('no_batch');
        $expired_edit       = $this->get_var('expired_edit');
        $expired            = $this->get_var('expired');
        $harga              = $this->get_var('beli_rp');
        $harga_po               = $this->get_var('harga_po');
        $harga_curr         = $this->get_var('beli_curr');
        $discount           = $this->get_var('discount');
        $disc_rp            = $this->get_var('disc_rp');
        $disc_curr          = $this->get_var('disc_curr');
        $subtotal           = $this->get_var('subtotal_rp');
        $subtotal_curr      = $this->get_var('subtotal_curr');
        $lokasi             = $this->get_var('lokasi');

        $is_inpatient       = $this->get_var('is_inpatient');
            
        if(empty($kode_brg)) // list item tidak boleh kosong
        {
            die("<script>
                     alert('Data GAGAL diupdate ! Barang tidak boleh kosong. ');
                     window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                 </script>");
        }
        
        /*B: jika ada perubahan harga beli */
        $naikharga = array();
        $nourutnaik = 0;
        foreach($kode_brg as $id => $v)
        {           
            //cari harga_dasar master
            $mst_harga_dasar[$id] = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$kode_brg[$id]}'");
            if((round($harga[$id]) > round($harga_po[$id]) || round($harga[$id]) > round($mst_harga_dasar[$id])) && $bonus_item[$id]!='bonus') {
                $naikharga[$nourutnaik]['no_po'] = $no_po;
                $naikharga[$nourutnaik]['kode_brg'] = $kode_brg[$id];
                $naikharga[$nourutnaik]['kode_satuan'] = $kode_satuan[$id];
                $naikharga[$nourutnaik]['harga_beli'] = $harga[$id];
                $naikharga[$nourutnaik]['harga_po'] = $harga_po[$id];
                $nourutnaik++;
            }
        }
        /*E: jika ada perubahan harga beli */   
    
        $ok = true;
            
        $base->db->beginTrans();
            
        //check penerimaan sudah pernah dibuat A/P nya atau belum? kalau udah pernah dibuat A/P ngga boleh di edit
        $sql = "SELECT reff_code FROM gl_transdetail 
                WHERE gttid=6 AND gttid_type=1 AND other_reff_code='".$no_po."' 
                        AND reff_id IN (SELECT gltdid FROM gl_transdetail WHERE gltid = ".$gltid.")
                LIMIT 1";
        $cek_ap = $base->dbgetone($sql);
        if($cek_ap != '')
        {
            $base->db->rollbackTrans();             
            die("<script>
                 alert('Data GAGAL diupdate ! Penerimaan sudah dilakukan AP Purchasing ".$cek_ap.". ');
                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
             </script>");
        }
                
        // postednya di false dulu
        $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 'f',gmtid=-1 WHERE gltid = ".$gltid);
        
        // cek supplier baru apakah berbeda dengan yang lama
        $sqlcek = "SELECT * FROM gl_trans WHERE gltid = ".$gltid;
        $rs_cek = $base->dbquery($sqlcek); 
    $mytgl1 = $rs_cek->fields['trans_date'];
        if($coid != $rs_cek->fields['coid']) // kalau berbeda ubah juga coid pada PO dan Penerimaan sebelumnya kalau ada
        {
      $asal_bayar = $base->dbGetOne("SELECT other_id FROM gl_trans WHERE gltid = ".$gltid);

            // coaid lama
            $rs_supp_lama = $base->dbquery("SELECT * FROM mst_supplier WHERE coid = ".$rs_cek->fields['coid']);         
            if($rs_supp->fields['is_tunai']=='t')
                $coaid_lama = $rs_supp_lama->fields['coaid_ap'];
            else
      {
                    $coaid_lama = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");

          if ($asal_bayar == '3' OR $asal_bayar == '4')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_KONSINYASI'");

              if ($asal_bayar == '5')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DONASI'");
      }
            
            // coaid baru           
            $rs_supp = $base->dbquery("SELECT * FROM mst_supplier WHERE coid = ".$coid);
            if($rs_supp->fields['is_tunai']=='t')
                $coaid = $rs_supp->fields['coaid_ap'];
            else
      {
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");

          if ($asal_bayar == '3' OR $asal_bayar == '4')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_KONSINYASI'");

              if ($asal_bayar == '5')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DONASI'");
      }
                
            // update PO
            $sqlu = "UPDATE spb_gudang_besar 
                     SET kode_supp = '".$rs_supp->fields['kode_supp']."', 
                         modify_id = ".$_SESSION['userdata']->pid.",
                         modify_time = now()
                     WHERE kode_spbgb = '".$no_po."'";
            $ok = $base->dbQuery($sqlu);
            
            // update penerimaan yang pernah terjadi
            $rs_gltid = $base->dbquery("SELECT * FROM gl_trans WHERE gttid = 5 AND reff_name = '".$no_po."'");
            while(!$rs_gltid->EOF)
            {                           
                // postednya di false dulu
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 'f' WHERE gltid = ".$rs_gltid->fields['gltid']);
                
                // update gl_trans
                $sqlu = "UPDATE gl_trans
                         SET coid = ".$coid.", 
                             modify_id = ".$_SESSION['userdata']->pid.",
                             modify_time = now()
                         WHERE gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                                
                $sqlu = "UPDATE gl_transdetail
                         SET coid = ".$coid."
                         WHERE gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                
                // update jurnal pembalik, materai, pajak, dan ongkos jgn sampai kena update
                $sqlu = "UPDATE gl_transdetail
                         SET coaid = ".$coaid.", 
                             modify_id = ".$_SESSION['userdata']->pid.",
                             modify_time = now()
                         WHERE gttid_type = 0 AND coaid = ".$coaid_lama." AND gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                
                // postednya di true
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$rs_gltid->fields['gltid']);
                
                $rs_gltid->movenext();
            }
        }
        // END - cek supplier baru apakah berbeda dengan yang lama
    
        if($ok)
        {           
            $record = array();
            $record['other_code']       = $no_faktur;
            $record['other_date']       = $tgl_faktur;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            
            $sql = "SELECT * FROM gl_transdetail WHERE gltid=".$gltid;
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rs, $record);  
            $ok = $base->dbQuery($sqli);
        }
    
        if($ok)
        {           
            $record = array();
            $record['description']      = $ket;
            $record['other_value']      = $ppn_rp;
            $record['other_data']       = $materai;
            $record['other_data2']      = $ongkir;
            $record['other_code']       = $no_faktur;
            $record['other_date']       = $tgl_faktur;
            $record['reff_date']        = $tgl_jatuh_tempo;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=".$gltid;
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rs, $record);  
            $ok = $base->dbQuery($sqli);
        }
                    
        // cek gl_transdetail yang hilang / dihapus (batal edit, kalau yg dihapus sudah pernah dipakai)
        $gltdid_list = @implode(",",$gltdid);
        $sql_removed = "SELECT gltdid, kode_satuan, kode_gk, kode_brg, reff_date, vol, trans_date AS mytrans_date
                        FROM gl_transdetail 
                        WHERE gttid <> 6 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND kode_satuan IS NOT NULL AND reff_date IS NOT NULL
                                AND gltid = ".$gltid." AND gltdid NOT IN (".$gltdid_list.")";
        $rs_removed = $base->dbquery($sql_removed);
        $remove_kode_brg = [];
        while(!$rs_removed->EOF)
        {
            // cek apakah akan minus dari tgl penerimaan sampai hari ini bila item ini dihapus ?
            $cek_used = $base->dbgetone("SELECT get_minus_date('{$rs_removed->fields['kode_brg']}','{$rs_removed->fields['kode_satuan']}',{$rs_removed->fields['kode_gk']},'{$rs_removed->fields['reff_date']}',{$rs_removed->fields['vol']},'{$rs_removed->fields['mytrans_date']}', DATE(NOW()))");
            if($cek_used!='') // kalau sudah pernah dipakai tidak boleh dihapus
            {
                $base->db->rollbackTrans();             
                die("<script>
                         alert('Data GAGAL diupdate ! Barang ".$rs_removed->fields['kode_brg']." akan minus pada tanggal ".$cek_used."');
                         window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                     </script>");
            }
            
            // cek kalau asset apakah sudah di approve/register atau belum, kalau sudah, batal edit
            $cek_susut = $base->dbgetone("SELECT COUNT(a.gltdid)
                                        FROM gl_transdetail a, mst_barang b, gl_fixed_asset c 
                                        WHERE a.kode_brg = b.kode_brg AND a.gltid = c.gltid AND b.nama_brg = c.gfaname AND c.gfastatus = 4
                                                AND a.gltdid = ".$rs_removed->fields['gltdid']);            
            if($cek_susut > 0)
            {
                $base->db->rollbackTrans();             
                die("<script>
                     alert('Data GAGAL diupdate ! Barang Fixed Asset sudah di register (1). Barang ".$mykode_brg." - ".$nama_brg[$key].". ');
                     window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                 </script>");
            }

            $remove_kode_brg[] = $rs_removed->fields['kode_brg'];
            
            $rs_removed->movenext();
        }

        $list_lock_barang = array_merge($kode_brg,$remove_kode_brg);

        $this->inventory_lock_system($base,$kode_gk,$list_lock_barang);

        $ok = $base->dbquery("DELETE FROM gl_transdetail WHERE gltid = ".$gltid." AND gttid_type = 1 AND gltdid NOT IN (".$gltdid_list.")");
        // END - cek gl_transdetail yang hilang / dihapus
            
        $asal_bayar = $base->dbgetone("SELECT other_id FROM gl_transdetail WHERE gltid = ".$gltid);     
        // SPB - untuk penerimaan tanpa PO update juga PO nya
        // untuk penerimaan dengan PO mesti edit manual PO nya di menu PO, soalnya bisa jadi penerimaan parsial
        if(($asal_bayar=='2') OR ($asal_bayar=='4'))
        {
            // backup dulu PO nya
            $revno_old = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
            $revno     = $revno_old+1;
            $kode_revisi = '-REV'.$revno;
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup
                                                        SELECT * 
                                                        FROM spb_gudang_besar 
                                                        WHERE po_id = ".$po_id);    
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup
                                                        SELECT * 
                                                        FROM spb_gudang_besar_d 
                                                        WHERE po_id = ".$po_id);
            $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup 
                                                        SET modify_time=now(), 
                                                            create_time=now(), 
                                                            create_id=".$_SESSION['userdata']->pid.", 
                                                            modify_id=".$_SESSION['userdata']->pid.", 
                                                            note_revisi='Edit Penerimaan' 
                                                        WHERE po_id=$po_id AND revno=$revno_old");
            // END - backup dulu PO nya 
        
            $record = array();
            $record['ppn']              = $ppn_rp;
            $record['totalall']         = $totalall;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            $record['revno']            = $revno;
            $sql = "SELECT * FROM spb_gudang_besar WHERE po_id = ".$po_id;
            $rs  = $base->dbquery($sql);
            $sql  = $base->db->getUpdateSQL($rs,$record);
            $ok = $base->dbquery($sql);
        
            $listBarang= array();
            foreach($kode_brg as $id => $v)
            {
                $disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
                $listBarang[$v]['kode_brg']     = $kode_brg[$id];   
                $listBarang[$v]['kode_satuan']  = $satuan[$id];
                if($bonus_item[$id]!='bonus')
                {
                    $listBarang[$v]['banyak']       = $listBarang[$v]['banyak']+$jum_terima[$id];
                    $listBarang[$v]['harga']        = $harga[$id]; //harga_satuan, harga_satuan_curr, harga_awal sama semua tuk penerimaan Tanpa PO
                }               
                $listBarang[$v]['kode_satuan']  = $satuan[$id];
                $listBarang[$v]['subtot']       = $listBarang[$v]['subtot']+$subtotal[$id];
                $listBarang[$v]['discount']     = ($discount[$id]=='')?0:$discount[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
                $listBarang[$v]['discount_rp']  = ($disc_rp[$id]=='')?0:$disc_rp[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
            }
            
            /*echo '<pre>';
            print_r($listBarang);
            echo '</pre>';*/
                 
            foreach($listBarang as $id => $value)
            {
                if (!$ok) break;
     
                // cek kalau sudah ada di update
                $cek_spbd = $base->dbgetone("SELECT kode_spbgb_d FROM spb_gudang_besar_d WHERE kode_brg = '".$listBarang[$id]['kode_brg']."' AND po_id = ".$po_id);
            
                // barang lama
                if($cek_spbd != '')
                {
                    $record = array();
                    $record['banyak']               = $listBarang[$id]['banyak'];
                    $record['kode_satuan']          = $listBarang[$id]['kode_satuan'];
                    $record['subtot']               = $listBarang[$id]['subtot'];
                    $record['harga_satuan']         = $listBarang[$id]['harga'];
                    $record['harga_satuan_curr']    = $listBarang[$id]['harga'];
                    $record['harga_awal']           = $listBarang[$id]['harga'];
                    $record['discount']             = $listBarang[$id]['discount'];
                    $record['discount_rp']          = $listBarang[$id]['discount_rp'];
                    $record['ppn']                  = $ppn;
                    $record['ppnrp']                = $ppn_rp;
                    $record['revno']            = $revno;
                    
                    $sql = "SELECT * FROM spb_gudang_besar_d WHERE kode_spbgb_d= ".$cek_spbd;
                    $rss = $base->dbquery($sql);
                    $sqli = $base->db->getUpdateSql($rss, $record); 
                    if($sqli!='') $ok = $base->dbQuery($sqli);
                }
                // barang baru
                else
                {
                    $record = array();
                    $kode_spbgb_d = $base->dbGetOne("select nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
                    $record['kode_spbgb_d']         = $kode_spbgb_d;
                    $record['po_id']                = $po_id;
                    $record['kode_brg']             = $listBarang[$id]['kode_brg'];
                    $record['banyak']               = $listBarang[$id]['banyak'];
                    $record['kode_satuan']          = $listBarang[$id]['kode_satuan'];
                    $record['subtot']               = $listBarang[$id]['subtot'];
                    $record['harga_satuan']         = $listBarang[$id]['harga'];
                    $record['harga_satuan_curr']    = $listBarang[$id]['harga'];
                    $record['harga_awal']           = $listBarang[$id]['harga'];
                    $record['discount']             = $listBarang[$id]['discount'];
                    $record['discount_rp']          = $listBarang[$id]['discount_rp'];
                    $record['ppn']                  = $ppn;
                    $record['ppnrp']                = $ppn_rp;
                    $record['gcid']                 = 1;
                    $record['curr_rate']            = 1;
                    
                    $sql = "SELECT * FROM spb_gudang_besar_d WHERE 1=2 ";
                    $rss = $base->dbquery($sql);
                    $sqli = $base->db->getInsertSql($rss, $record); 
                    if($sqli!='') $ok = $base->dbQuery($sqli);
                }               
            }
        
            //hapus yang tidak ada di list
            $list_kode_brg = @implode("','",$kode_brg);
            $ok = $base->dbQuery("DELETE FROM spb_gudang_besar_d WHERE po_id = ".$po_id." AND kode_brg NOT IN ('".$list_kode_brg."')");         
        }
    
        // list item            
        $tot_credit = 0; 
        $tot_credit_curr = 0;       
        // update gl_transdetail
        foreach($kode_brg as $key => $mykode_brg)
        {
            $tot_credit = $tot_credit + $subtotal[$key];
            $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$key];
        
            // jumlah tidak boleh kosong
            if($jum_terima[$key]==0)
            {
                die("<script>
                         alert('Data GAGAL diupdate ! Jumlah tidak boleh 0. Barang ".$mykode_brg." - ".$nama_brg[$key].". ');
                         window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                     </script>");
            }
        
            // update
            $record = array();
            $record['detailnote']       = "GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$kode_brg[$key]." ".$nama_brg[$key]." ".$jum_terima[$key]." ".$satuan[$key]." @ ".$curr." ".$harga_curr[$key];
            $record['vol']              = $jum_terima[$key];
            $record['kode_satuan']      = $satuan[$key];
            $record['debet']            = $subtotal[$key];
            $record['debet_curr']       = $subtotal_curr[$key];
            $record['curr_rate']        = $curr_rate;
            $disc_rp[$key]              = ($discount[$key]/100)*$harga[$key];           
            $record['other_value']      = $disc_rp[$key];                       
            $exp_date = ($is_service[$key]=='t')?"null":"'".$expired[$key]."'";         
            $record['reff_date']        = $exp_date;
            $record['other_text']       = $no_batch[$key];
            $record['gttid_sub_type']   = $bonus_item[$key];
            $record['other_subtotal']   = $diskon_final;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            $record['other_data']       = $ket_item[$key];
            $record['ppn_persen_barang']= $ppn_ptkp[$key];      
        
            // row lama
            if($gltdid[$key] > 0)
            {
            $sql_removed = "SELECT gltdid, kode_satuan, kode_gk, kode_brg, reff_date, vol, trans_date AS mytrans_date
                        FROM gl_transdetail 
                        WHERE gttid <> 6 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND kode_satuan IS NOT NULL AND reff_date IS NOT NULL
                                AND gltdid = ".$gltdid[$key];
            $rs_removed = $base->dbquery($sql_removed);

                // kalau ganti expired date
                if ($expired[$key]!=$expired_edit[$key])
                {
            //check minus pe hari  per transaksi
                  $cek_minus = $base->dbgetone("SELECT get_minus_date('{$rs_removed->fields['kode_brg']}','{$rs_removed->fields['kode_satuan']}',{$rs_removed->fields['kode_gk']},'{$rs_removed->fields['reff_date']}',{$rs_removed->fields['vol']},'{$rs_removed->fields['mytrans_date']}', DATE(NOW()))");
            if ($cek_minus != '')
            {
              $base->db->rollbackTrans();               
              $rs_used = $base->dbquery("SELECT b.kode_brg||'-'||b.nama_brg as barang, c.typename, a.trans_date, a.vol, a.kode_satuan, a.reff_code
                                          FROM gl_transdetail a, mst_barang b, gl_transtype c
                                          WHERE a.kode_brg = b.kode_brg AND a.gttid = c.gttid AND a.gltdid = ".$cek_used->fields['gltdid']);
              die("<script>
                   alert('Data GAGAL diupdate ! Expired Date tidak dapat diubah dari ".$expired[$key]." ke ".$expired_edit[$key].". Barang ".$rs_removed->fields['kode_brg']." akan minus pada tanggal {$cek_minus}');
                   window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                 </script>");
            }
                }
            
                // ngga boleh edit kalau stok ada yg minus
                $isikecil = $base->dbgetone("SELECT isikecil FROM barang_satuan WHERE kode_brg = '".$mykode_brg."' AND kode_satuan = '".$satuan[$key]."'");
                $old_vol = $jum_terima_edit[$key] * $isikecil;
                $new_vol = $jum_terima[$key] * $isikecil;
                if($new_vol < $old_vol)
                {
          $berkurang = $old_vol - $new_vol;
          //check minus pe hari  per transaksi
              $cek_minus = $base->dbgetone("SELECT get_minus_date('{$rs_removed->fields['kode_brg']}','{$satuan[$key]}',{$rs_removed->fields['kode_gk']},'{$rs_removed->fields['reff_date']}',{$berkurang},'{$rs_removed->fields['mytrans_date']}', DATE(NOW()))");

          if ($cek_minus != '')
          {
                      $base->db->rollbackTrans();               
                      die("<script>
                             alert('Data GAGAL diupdate ! Barang ".$rs_removed->fields['kode_brg']." akan minus pada tanggal {$cek_minus}');
                             window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                         </script>");                   
          }
                }
                                        
                /*echo '<pre>';
                print_r($record);
                echo '</pre>';*/
                            
                $sql = "SELECT * FROM gl_transdetail WHERE gltdid = ".$gltdid[$key];
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rs, $record);  
                $ok = $base->dbQuery($sqli);
            
                // untuk yang fix assets            
                if($is_fixed_asset[$key]=='t') 
                {
                    $selisih = $new_vol - $old_vol;
                    
                    // cek asset apakah sudah di register atau belum, kalau sudah ngga boleh edit penerimaan
                    if($selisih<0)
                    {
                        $cek_susut = $base->dbgetone("SELECT COUNT(a.gltid)
                                                    FROM gl_transdetail a, mst_barang b, gl_fixed_asset c 
                                                    WHERE a.kode_brg = b.kode_brg AND a.gltid = c.gltid AND b.nama_brg = c.gfaname AND c.gfastatus = 4
                                                            AND a.gltdid = ".$gltdid[$key]);                                                          
                        if($cek_susut > $new_vol)
                        {
                            $base->db->rollbackTrans();             
                            die("<script>
                                 alert('Data GAGAL diupdate ! Barang Fixed Asset sudah di register (2). Barang ".$mykode_brg." - ".$nama_brg[$key]." di-Approve/Register sejumlah ".$cek_susut.". ');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                             </script>");
                        }
                    }
                
                    // untuk yang berkurang
                    if($selisih < 0)
                    {
                        $jml_berkurang = $selisih * -1;
                        $yg_dihapus = $base->dbgetone("SELECT array(SELECT gfaid 
                                                                                        FROM gl_fixed_asset
                                                                                        WHERE gltid = ".$gltid." AND gfaname = '".$nama_brg[$key]."' AND gfastatus <> 4
                                                                                        ORDER BY gfaid DESC 
                                                                                        LIMIT ".$jml_berkurang.")");
                        $yg_dihapus = str_replace("{", "", $yg_dihapus);
                        $yg_dihapus = str_replace("}", "", $yg_dihapus);
                        $yg_dihapus = str_replace('"', "", $yg_dihapus);
                        if($yg_dihapus!='')
                            $ok = $base->dbQuery("DELETE FROM gl_fixed_asset WHERE gfaid IN (".$yg_dihapus.")");
                    }
                    // untuk yang lebih
                    if($selisih > 0)
                    {
                        if(!$ok) break;
                        
                        $rs_fa = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='".$kel_brg[$key]."' LIMIT 1");
                     
                        if(!$rs_fa->EOF)
                        {
                            $i=0;
                            
                            for($j=1;$j<=$selisih;$j++)
                            {
                                $i++;
                                if(!$ok) break;
                                
                                $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                                $original_amount = $harga[$key] - $disc_rp[$key];
                                $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                                
                                $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,
                                                                                coaid_cashbank,gfaname,gfacode,original_amount,
                                                                                minimum_value,gfadesc,startdate,is_monthly,gfastatus,
                                                                                coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                    values (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                            '".$kode_fixed_asset."',".$original_amount.",0,
                                                            '   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                            '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",
                                                            ".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
                                                            ".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                        
                                $ok = $base->dbQuery($sql_fixed_asset);
                            }
    
                            if($jumlah[$key] > $i)
                            {
                                $n = $jumlah[$key] - $i;
                                
                                $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                                $original_amount = $harga[$key] - $disc_rp[$key];
                                $original_amount = $original_amount*$n;
                                
                                $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                                $sql_fixed_asset = "INSERT INTO gl_fixed_asset 
                                                                            (coaid_depreciation,coaid_accumulated,coaid_cashbank,
                                                                            gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,
                                                                            gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                        VALUES
                                                                            (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                            '".$kode_fixed_asset."',".$original_amount.",0,
                                                                            ' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                            '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",
                                                                            ".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",
                                                                            '".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                          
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
            }
            // row baru, langsung input aja karena tidak berpengaruh
            else
            {
                $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
                $record['gltdid']           = $gltdid;
                $record['gltid']            = $gltid;
                $record['coaid']            = $coa_inv[$key];
                $record['trans_date']       = $tgl_terima;
                $record['gcid']             = $gcid;
                $record['kode_gk']          = $kode_gk;
        $record['kode_brg']         = $kode_brg[$key];
        $record['gttid']            = 5;
                $record['coid']             = $coid;
                $record['gttid_type']       = 1;
                $record['other_date']       = $tgl_faktur;
                $record['other_code']       = $no_faktur;
                $record['other_reff_code']  = $no_po;
                $record['other_id']         = $asal_bayar;
                $record['po_reff']          = $no_po;
                $record['create_id']        = $_SESSION['userdata']->pid;
                $record['create_time']      = 'now()';
                $record['other_data']       = $ket_item[$key];
                
                $sql = "SELECT * FROM gl_transdetail WHERE 1 = 2 ";
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSql($rs, $record);  
                $ok = $base->dbQuery($sqli);
                
                // untuk yang fix assets            
                if($is_fixed_asset[$key]=='t') 
                {
                    if(!$ok) break;
                    
                    $rs_fa = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='".$kel_brg[$key]."' LIMIT 1");
                 
                    if(!$rs_fa->EOF)
                    {
                        $i=0;
                        
                        for($j=1;$j<=$jumlah[$key];$j++)
                        {
                            $i++;
                            if(!$ok) break;
                            
                            $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                            $original_amount = $harga[$key] - $disc_rp[$key];
                            $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                            
                            $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,
                                                                        coaid_cashbank,gfaname,gfacode,original_amount,
                                                                        minimum_value,gfadesc,startdate,is_monthly,gfastatus,
                                                                        coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                    VALUES (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                        '".$kode_fixed_asset."',".$original_amount.",0,
                                                                        '   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                        '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",
                                                                        ".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
                                                                        ".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                        
                            $ok = $base->dbQuery($sql_fixed_asset);
                        }

                        if($jumlah[$key] > $i)
                        {
                            $n = $jumlah[$key] - $i;
                            
                            $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                            $original_amount = $harga[$key] - $disc_rp[$key];
                            $original_amount = $original_amount*$n;                         
                            
                            $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                            $sql_fixed_asset = "INSERT INTO gl_fixed_asset 
                                                                        (coaid_depreciation,coaid_accumulated,coaid_cashbank,
                                                                        gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,
                                                                        gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                    VALUES
                                                                        (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                        '".$kode_fixed_asset."',".$original_amount.",0,
                                                                        ' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                        '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",
                                                                        ".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",
                                                                        '".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                          
                            $ok = $base->dbQuery($sql_fixed_asset);
                        }
        
                    }
                    else
                    {
                        echo "<script language='javascript'>
                                    window.alert('Auto Generate Item Fixed Asset tidak dapat dilakukan. Kategori Fixed Item ".$kel_brg[$key]." belum disetting. \\t\\nNote :Create Item Fixed Asset harus dilakukan secara manual');
                                                        window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                            </script>";
                    }
                }
            }
        }
        // END - list item
    
        // jurnal lain selain jurnal item / barang
        $pid = $_SESSION['userdata']->pid;
        if($ok)
        {
            // hapus dulu semuanya
            $ok = $base->dbquery("DELETE FROM gl_transdetail WHERE gttid_type = 0 AND gltid = ".$gltid);
            
            $is_tunai = $base->dbGetOne("SELECT is_tunai FROM mst_supplier WHERE coid='$coid'");
            
            if($is_tunai=='t')
            {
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
                    $coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514200'");
                                                    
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

                if($ongkir>0){
                    $coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514100'");
                                                    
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

                if ($diskon_final > 0) {
                    $coaid_diskon_final = $base->dbgetone("SELECT * FROM gl_coa WHERE default_account = 'MY_INCOME_PAYMENT' AND allow_post = 't'");

                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                other_date, other_code, other_reff_code, other_id, other_subtotal)
                            VALUES (".$gltid.", 5, ".$coaid_diskon_final.", ".$diskon_final.", ".$diskon_final.", 'GRN PO#".$no_po." FAKTUR#".$no_faktur." #DISKON FINAL', ".$pid.", ".$pid.",
                                '".$tgl_terima."', '".$gcid."', '".$curr_rate."', ".$coid.", 0, '".$tgl_faktur."', '".$no_faktur."', '".$no_po."', ".$asal_bayar.", ".$diskon_final.")";
                    $ok = $base->dbQuery($sql);

                    $tot_credit = $tot_credit - $diskon_final;
                    $tot_credit_curr = $tot_credit_curr - $diskon_final;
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
            {
                    $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");

          if ($asal_bayar == '3' OR $asal_bayar == '4')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_KONSINYASI'");

              if ($asal_bayar == '5')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DONASI'");
            }
            
            // jurnal pembalik
            $sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                                                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                                                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                    VALUES (".$gltid.",5 , ".$coaid.",
                    ".$tot_credit." ,".$tot_credit_curr." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur.$ket_ongkir."' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                    ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";                      
            $ok=$base->dbQuery($sql);
        }               
        // END - jurnal lain selain jurnal item / barang
    
        $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid);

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
        'tgl1' => $tgl1,
        'tgl2' => $tgl2,
        'brg' => $brg,
        'gltid' => $gltid,
      );

      $ok = $app->sub_fix_wac_transaction($base, true);
      if (!$ok)
      {
                $base->db->rollbackTrans();
        die( '<script language="javascript">alert(\''.$app->msg.'\');
            '."window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');".'
            </script>');
        break;
      }
        }
        // END - PERBAIKAN WACC


    //update inventory_daily
    //lock smeua gudang (terpaksa)
    if ($ok)
    {
      # $base->dbGetOne("SELECT * FROM mst_otoritas_d FOR UPDATE");
      $base->dbGetOne("SELECT * FROM mst_otoritas_d_lock FOR UPDATE");
      $sql = "SELECT refresh_inventory_daily(DATE('$mytgl1'), DATE(NOW()))";
      $ok = $base->dbquery($sql);
    }

        if($base->db->debug)
        {
                $base->db->rollbackTrans();
                die("DEBUG");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
                                
            if($is_log!='t' && $naikharga && is_array($naikharga) && count($naikharga) > 0)
            {
                echo '<script language="javascript">
                            if(confirm(\'Ada kenaikan harga dasar item dari harga beli di penrimaan ini,\\napakah mau diupdate harga jualnya ?\'))
                            {
                                window.location.replace(\'?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid='.$gltid.'&is_log='.$is_log.'&is_inpatient='.$is_inpatient.'&'.MYSID.' \');
                            }
                            else
                            {
                                window.alert(\'Data Berhasil Disimpan...\');
                                if(window.confirm(\'Print Bukti Penerimaan ?\'))
                                window.open(\'print.php?mod=print_penerimaan_rev&gltid='.$gltid.'\',\'Window1\',\'menubar=no,,,toolbar=yes\');
                                location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'&is_inpatient='.$is_inpatient.'\');
                            }
                        </script>';
                
                
                // loadClass('modules.tarif_perusahaan');
                // return tarif_perusahaan::sub_tarif_perusahaan_list($base,$bedaharga);
                // return tarif_perusahaan::sub_tarif_perusahaan_bedaharga_list($base,$bedaharga);
                //return $this->sub_test_return($base,2);
                // die( );
            } else {                
                die("<script>
                                 alert('Data berhasil disimpan !');
                                 window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                         </script>");
            }
        }
        else
        {
                $base->db->rollbackTrans();
                
                die("<script>
                                 alert('Data GAGAL disimpan !');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."&is_inpatient=".$is_inpatient."');
                         </script>");
        }
    }/*}}}*/
    
    function sub_farmasi_update_penerimaan_6agustus2020($base) /*{{{*/
    {
        //$base->db->debug =true;       
        $dp = new dateparse;
    
        $is_log             = $this->get_var('is_log');
    
        $gltid              = $this->get_var('id');  
        $po_id              = $this->get_var('po_id');
        $tgl_terima         = $this->get_var('tgl_terima');
        $no_faktur          = $this->get_var('no_faktur');        
        $tgl_faktur         = $this->get_var('tgl_faktur');        
        $tgl_jatuh_tempo    = $this->get_var('tgl_jatuh_tempo');        
        $ket                = $this->get_var('ket');        
        $no_po              = $this->get_var('no_po');        
        $coid               = $this->get_var('coid');   
        $kode_gk            = $this->get_var('kode_gk');
        $diskon_final       = $this->get_var('diskon_final',0);
        $curr               = $this->get_var('curr','Rp');
        $curr_rate          = $this->get_var('curr_rate',1);
        $gcid               = $this->get_var('gcid',1);
        $ppn                = $this->get_var('ppn_persen',0);
        $ppn_rp             = $this->get_var('ppn_rp',0);
        $materai            = $this->get_var('materai');
        $ongkir             = $this->get_var('ongkir');
        $totalall           = $this->get_var('totalall');
        $ket_item           = $this->get_var('ket_item');
    
        $gltdid             = $this->get_var('gltdid');
        $nama_brg           = $this->get_var('nama_brg');
        $kode_brg           = $this->get_var('kode_brg');
        $jum_terima_edit    = $this->get_var('jum_terima_edit'); // jumlah lama, sebelum di edit
        $jum_terima         = $this->get_var('jum_terima');
        $satuan             = $this->get_var('satuan');     
        $bonus_item         = $this->get_var('bonus_item');
        $coa_inv            = $this->get_var('coa_inv');
        $is_fixed_asset     = $this->get_var('is_fixed_asset');     
        $is_service         = $this->get_var('is_service');
        $kel_brg            = $this->get_var('kel_brg');
        $no_batch           = $this->get_var('no_batch');
        $expired_edit       = $this->get_var('expired_edit');
        $expired            = $this->get_var('expired');
        $harga              = $this->get_var('beli_rp');
        $harga_po               = $this->get_var('harga_po');
        $harga_curr         = $this->get_var('beli_curr');
        $discount           = $this->get_var('discount');
        $disc_rp            = $this->get_var('disc_rp');
        $disc_curr          = $this->get_var('disc_curr');
        $subtotal           = $this->get_var('subtotal_rp');
        $subtotal_curr      = $this->get_var('subtotal_curr');
        $lokasi             = $this->get_var('lokasi');
            
        if(empty($kode_brg)) // list item tidak boleh kosong
        {
            die("<script>
                     alert('Data GAGAL diupdate ! Barang tidak boleh kosong. ');
                     window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                 </script>");
        }
        
        /*B: jika ada perubahan harga beli */
        $naikharga = array();
        $nourutnaik = 0;
        foreach($kode_brg as $id => $v)
        {           
            //cari harga_dasar master
            $mst_harga_dasar[$id] = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$kode_brg[$id]}'");
            if((round($harga[$id]) > round($harga_po[$id]) || round($harga[$id]) > round($mst_harga_dasar[$id])) && $bonus_item[$id]!='bonus') {
                $naikharga[$nourutnaik]['no_po'] = $no_po;
                $naikharga[$nourutnaik]['kode_brg'] = $kode_brg[$id];
                $naikharga[$nourutnaik]['kode_satuan'] = $kode_satuan[$id];
                $naikharga[$nourutnaik]['harga_beli'] = $harga[$id];
                $naikharga[$nourutnaik]['harga_po'] = $harga_po[$id];
                $nourutnaik++;
            }
        }
        /*E: jika ada perubahan harga beli */   
    
        $ok = true;
            
        $base->db->beginTrans();
            
        //check penerimaan sudah pernah dibuat A/P nya atau belum? kalau udah pernah dibuat A/P ngga boleh di edit
        $sql = "SELECT reff_code FROM gl_transdetail 
                WHERE gttid=6 AND gttid_type=1 AND other_reff_code='".$no_po."' 
                        AND reff_id IN (SELECT gltdid FROM gl_transdetail WHERE gltid = ".$gltid.")
                LIMIT 1";
        $cek_ap = $base->dbgetone($sql);
        if($cek_ap != '')
        {
            $base->db->rollbackTrans();             
            die("<script>
                 alert('Data GAGAL diupdate ! Penerimaan sudah dilakukan AP Purchasing ".$cek_ap.". ');
                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
             </script>");
        }
                
        // postednya di false dulu
        $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 'f',gmtid=-1 WHERE gltid = ".$gltid);
        
        // cek supplier baru apakah berbeda dengan yang lama
        $sqlcek = "SELECT * FROM gl_trans WHERE gltid = ".$gltid;
        $rs_cek = $base->dbquery($sqlcek); 
    $mytgl1 = $rs_cek->fields['trans_date'];
        if($coid != $rs_cek->fields['coid']) // kalau berbeda ubah juga coid pada PO dan Penerimaan sebelumnya kalau ada
        {
      $asal_bayar = $base->dbGetOne("SELECT other_id FROM gl_trans WHERE gltid = ".$gltid);

            // coaid lama
            $rs_supp_lama = $base->dbquery("SELECT * FROM mst_supplier WHERE coid = ".$rs_cek->fields['coid']);         
            if($rs_supp->fields['is_tunai']=='t')
                $coaid_lama = $rs_supp_lama->fields['coaid_ap'];
            else
      {
                    $coaid_lama = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");

          if ($asal_bayar == '3' OR $asal_bayar == '4')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_KONSINYASI'");

              if ($asal_bayar == '5')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DONASI'");
      }
            
            // coaid baru           
            $rs_supp = $base->dbquery("SELECT * FROM mst_supplier WHERE coid = ".$coid);
            if($rs_supp->fields['is_tunai']=='t')
                $coaid = $rs_supp->fields['coaid_ap'];
            else
      {
                    $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");

          if ($asal_bayar == '3' OR $asal_bayar == '4')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_KONSINYASI'");

              if ($asal_bayar == '5')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DONASI'");
      }
                
            // update PO
            $sqlu = "UPDATE spb_gudang_besar 
                     SET kode_supp = '".$rs_supp->fields['kode_supp']."', 
                         modify_id = ".$_SESSION['userdata']->pid.",
                         modify_time = now()
                     WHERE kode_spbgb = '".$no_po."'";
            $ok = $base->dbQuery($sqlu);
            
            // update penerimaan yang pernah terjadi
            $rs_gltid = $base->dbquery("SELECT * FROM gl_trans WHERE gttid = 5 AND reff_name = '".$no_po."'");
            while(!$rs_gltid->EOF)
            {                           
                // postednya di false dulu
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 'f' WHERE gltid = ".$rs_gltid->fields['gltid']);
                
                // update gl_trans
                $sqlu = "UPDATE gl_trans
                         SET coid = ".$coid.", 
                             modify_id = ".$_SESSION['userdata']->pid.",
                             modify_time = now()
                         WHERE gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                                
                $sqlu = "UPDATE gl_transdetail
                         SET coid = ".$coid."
                         WHERE gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                
                // update jurnal pembalik, materai, pajak, dan ongkos jgn sampai kena update
                $sqlu = "UPDATE gl_transdetail
                         SET coaid = ".$coaid.", 
                             modify_id = ".$_SESSION['userdata']->pid.",
                             modify_time = now()
                         WHERE gttid_type = 0 AND coaid = ".$coaid_lama." AND gltid = ".$rs_gltid->fields['gltid'];
                $ok = $base->dbQuery($sqlu);
                
                // postednya di true
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$rs_gltid->fields['gltid']);
                
                $rs_gltid->movenext();
            }
        }
        // END - cek supplier baru apakah berbeda dengan yang lama
    
        if($ok)
        {           
            $record = array();
            $record['other_code']       = $no_faktur;
            $record['other_date']       = $tgl_faktur;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            
            $sql = "SELECT * FROM gl_transdetail WHERE gltid=".$gltid;
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rs, $record);  
            $ok = $base->dbQuery($sqli);
        }
    
        if($ok)
        {           
            $record = array();
            $record['description']      = $ket;
            $record['other_value']      = $ppn_rp;
            $record['other_data']       = $materai;
            $record['other_data2']      = $ongkir;
            $record['other_code']       = $no_faktur;
            $record['other_date']       = $tgl_faktur;
            $record['reff_date']        = $tgl_jatuh_tempo;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=".$gltid;
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rs, $record);  
            $ok = $base->dbQuery($sqli);
        }
                    
        // cek gl_transdetail yang hilang / dihapus (batal edit, kalau yg dihapus sudah pernah dipakai)
        $gltdid_list = @implode(",",$gltdid);
        $sql_removed = "SELECT gltdid, kode_satuan, kode_gk, kode_brg, reff_date, vol, trans_date AS mytrans_date
                        FROM gl_transdetail 
                        WHERE gttid <> 6 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND kode_satuan IS NOT NULL AND reff_date IS NOT NULL
                                AND gltid = ".$gltid." AND gltdid NOT IN (".$gltdid_list.")";
        $rs_removed = $base->dbquery($sql_removed);
        while(!$rs_removed->EOF)
        {
            // cek apakah akan minus dari tgl penerimaan sampai hari ini bila item ini dihapus ?
            $cek_used = $base->dbgetone("SELECT get_minus_date('{$rs_removed->fields['kode_brg']}','{$rs_removed->fields['kode_satuan']}',{$rs_removed->fields['kode_gk']},'{$rs_removed->fields['reff_date']}',{$rs_removed->fields['vol']},'{$rs_removed->fields['mytrans_date']}', DATE(NOW()))");
            if($cek_used!='') // kalau sudah pernah dipakai tidak boleh dihapus
            {
                $base->db->rollbackTrans();             
                die("<script>
                         alert('Data GAGAL diupdate ! Barang ".$rs_removed->fields['kode_brg']." akan minus pada tanggal ".$cek_used."');
                         window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                     </script>");
            }
            
            // cek kalau asset apakah sudah di approve/register atau belum, kalau sudah, batal edit
            $cek_susut = $base->dbgetone("SELECT COUNT(a.gltdid)
                                        FROM gl_transdetail a, mst_barang b, gl_fixed_asset c 
                                        WHERE a.kode_brg = b.kode_brg AND a.gltid = c.gltid AND b.nama_brg = c.gfaname AND c.gfastatus = 4
                                                AND a.gltdid = ".$rs_removed->fields['gltdid']);            
            if($cek_susut > 0)
            {
                $base->db->rollbackTrans();             
                die("<script>
                     alert('Data GAGAL diupdate ! Barang Fixed Asset sudah di register (1). Barang ".$mykode_brg." - ".$nama_brg[$key].". ');
                     window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                 </script>");
            }
            
            $rs_removed->movenext();
        }
        $ok = $base->dbquery("DELETE FROM gl_transdetail WHERE gltid = ".$gltid." AND gttid_type = 1 AND gltdid NOT IN (".$gltdid_list.")");
        // END - cek gl_transdetail yang hilang / dihapus
            
        $asal_bayar = $base->dbgetone("SELECT other_id FROM gl_transdetail WHERE gltid = ".$gltid);     
        // SPB - untuk penerimaan tanpa PO update juga PO nya
        // untuk penerimaan dengan PO mesti edit manual PO nya di menu PO, soalnya bisa jadi penerimaan parsial
        if(($asal_bayar=='2') OR ($asal_bayar=='4'))
        {
            // backup dulu PO nya
            $revno_old = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
            $revno     = $revno_old+1;
            $kode_revisi = '-REV'.$revno;
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup
                                                        SELECT * 
                                                        FROM spb_gudang_besar 
                                                        WHERE po_id = ".$po_id);    
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup
                                                        SELECT * 
                                                        FROM spb_gudang_besar_d 
                                                        WHERE po_id = ".$po_id);
            $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup 
                                                        SET modify_time=now(), 
                                                            create_time=now(), 
                                                            create_id=".$_SESSION['userdata']->pid.", 
                                                            modify_id=".$_SESSION['userdata']->pid.", 
                                                            note_revisi='Edit Penerimaan' 
                                                        WHERE po_id=$po_id AND revno=$revno_old");
            // END - backup dulu PO nya 
        
            $record = array();
            $record['ppn']              = $ppn_rp;
            $record['totalall']         = $totalall;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            $record['revno']            = $revno;
            $sql = "SELECT * FROM spb_gudang_besar WHERE po_id = ".$po_id;
            $rs  = $base->dbquery($sql);
            $sql  = $base->db->getUpdateSQL($rs,$record);
            $ok = $base->dbquery($sql);
        
            $listBarang= array();
            foreach($kode_brg as $id => $v)
            {
                $disc_rp[$id] = ($discount[$id]/100)*$harga[$id];//icep, untuk diskon rp nya harus per item juga
                $listBarang[$v]['kode_brg']     = $kode_brg[$id];   
                $listBarang[$v]['kode_satuan']  = $satuan[$id];
                if($bonus_item[$id]!='bonus')
                {
                    $listBarang[$v]['banyak']       = $listBarang[$v]['banyak']+$jum_terima[$id];
                    $listBarang[$v]['harga']        = $harga[$id]; //harga_satuan, harga_satuan_curr, harga_awal sama semua tuk penerimaan Tanpa PO
                }               
                $listBarang[$v]['kode_satuan']  = $satuan[$id];
                $listBarang[$v]['subtot']       = $listBarang[$v]['subtot']+$subtotal[$id];
                $listBarang[$v]['discount']     = ($discount[$id]=='')?0:$discount[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
                $listBarang[$v]['discount_rp']  = ($disc_rp[$id]=='')?0:$disc_rp[$id]; //ambigu karena di spb_gudang_besar item yg sama tidak bisa satu PO
            }
            
            /*echo '<pre>';
            print_r($listBarang);
            echo '</pre>';*/
                 
            foreach($listBarang as $id => $value)
            {
                if (!$ok) break;
     
                // cek kalau sudah ada di update
                $cek_spbd = $base->dbgetone("SELECT kode_spbgb_d FROM spb_gudang_besar_d WHERE kode_brg = '".$listBarang[$id]['kode_brg']."' AND po_id = ".$po_id);
            
                // barang lama
                if($cek_spbd != '')
                {
                    $record = array();
                    $record['banyak']               = $listBarang[$id]['banyak'];
                    $record['kode_satuan']          = $listBarang[$id]['kode_satuan'];
                    $record['subtot']               = $listBarang[$id]['subtot'];
                    $record['harga_satuan']         = $listBarang[$id]['harga'];
                    $record['harga_satuan_curr']    = $listBarang[$id]['harga'];
                    $record['harga_awal']           = $listBarang[$id]['harga'];
                    $record['discount']             = $listBarang[$id]['discount'];
                    $record['discount_rp']          = $listBarang[$id]['discount_rp'];
                    $record['ppn']                  = $ppn;
                    $record['ppnrp']                = $ppn_rp;
                    $record['revno']            = $revno;
                    
                    $sql = "SELECT * FROM spb_gudang_besar_d WHERE kode_spbgb_d= ".$cek_spbd;
                    $rss = $base->dbquery($sql);
                    $sqli = $base->db->getUpdateSql($rss, $record); 
                    if($sqli!='') $ok = $base->dbQuery($sqli);
                }
                // barang baru
                else
                {
                    $record = array();
                    $kode_spbgb_d = $base->dbGetOne("select nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
                    $record['kode_spbgb_d']         = $kode_spbgb_d;
                    $record['po_id']                = $po_id;
                    $record['kode_brg']             = $listBarang[$id]['kode_brg'];
                    $record['banyak']               = $listBarang[$id]['banyak'];
                    $record['kode_satuan']          = $listBarang[$id]['kode_satuan'];
                    $record['subtot']               = $listBarang[$id]['subtot'];
                    $record['harga_satuan']         = $listBarang[$id]['harga'];
                    $record['harga_satuan_curr']    = $listBarang[$id]['harga'];
                    $record['harga_awal']           = $listBarang[$id]['harga'];
                    $record['discount']             = $listBarang[$id]['discount'];
                    $record['discount_rp']          = $listBarang[$id]['discount_rp'];
                    $record['ppn']                  = $ppn;
                    $record['ppnrp']                = $ppn_rp;
                    $record['gcid']                 = 1;
                    $record['curr_rate']            = 1;
                    
                    $sql = "SELECT * FROM spb_gudang_besar_d WHERE 1=2 ";
                    $rss = $base->dbquery($sql);
                    $sqli = $base->db->getInsertSql($rss, $record); 
                    if($sqli!='') $ok = $base->dbQuery($sqli);
                }               
            }
        
            //hapus yang tidak ada di list
            $list_kode_brg = @implode("','",$kode_brg);
            $ok = $base->dbQuery("DELETE FROM spb_gudang_besar_d WHERE po_id = ".$po_id." AND kode_brg NOT IN ('".$list_kode_brg."')");         
        }
    
        // list item            
        $tot_credit = 0; 
        $tot_credit_curr = 0;       
        // update gl_transdetail
        foreach($kode_brg as $key => $mykode_brg)
        {
            $tot_credit = $tot_credit + $subtotal[$key];
            $tot_credit_curr = $tot_credit_curr + $subtotal_curr[$key];
        
            // jumlah tidak boleh kosong
            if($jum_terima[$key]==0)
            {
                die("<script>
                         alert('Data GAGAL diupdate ! Jumlah tidak boleh 0. Barang ".$mykode_brg." - ".$nama_brg[$key].". ');
                         window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                     </script>");
            }
        
            // update
            $record = array();
            $record['detailnote']       = "GRN PO#".$no_po." FAKTUR#".$no_faktur." BRG#".$kode_brg[$key]." ".$nama_brg[$key]." ".$jum_terima[$key]." ".$satuan[$key]." @ ".$curr." ".$harga_curr[$key];
            $record['vol']              = $jum_terima[$key];
            $record['kode_satuan']      = $satuan[$key];
            $record['debet']            = $subtotal[$key];
            $record['debet_curr']       = $subtotal_curr[$key];
            $record['curr_rate']        = $curr_rate;
            $disc_rp[$key]              = ($discount[$key]/100)*$harga[$key];           
            $record['other_value']      = $disc_rp[$key];                       
            $exp_date = ($is_service[$key]=='t')?"null":"'".$expired[$key]."'";         
            $record['reff_date']        = $exp_date;
            $record['other_text']       = $no_batch[$key];
            $record['gttid_sub_type']   = $bonus_item[$key];
            $record['other_subtotal']   = $diskon_final;
            $record['modify_id']        = $_SESSION['userdata']->pid;
            $record['modify_time']      = 'now()';
            $record['other_data']       = $ket_item[$key];
        
            // row lama
            if($gltdid[$key] > 0)
            {
            $sql_removed = "SELECT gltdid, kode_satuan, kode_gk, kode_brg, reff_date, vol, trans_date AS mytrans_date
                        FROM gl_transdetail 
                        WHERE gttid <> 6 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND kode_satuan IS NOT NULL AND reff_date IS NOT NULL
                                AND gltdid = ".$gltdid[$key];
            $rs_removed = $base->dbquery($sql_removed);

                // kalau ganti expired date
                if ($expired[$key]!=$expired_edit[$key])
                {
            //check minus pe hari  per transaksi
                  $cek_minus = $base->dbgetone("SELECT get_minus_date('{$rs_removed->fields['kode_brg']}','{$rs_removed->fields['kode_satuan']}',{$rs_removed->fields['kode_gk']},'{$rs_removed->fields['reff_date']}',{$rs_removed->fields['vol']},'{$rs_removed->fields['mytrans_date']}', DATE(NOW()))");
            if ($cek_minus != '')
            {
              $base->db->rollbackTrans();               
              $rs_used = $base->dbquery("SELECT b.kode_brg||'-'||b.nama_brg as barang, c.typename, a.trans_date, a.vol, a.kode_satuan, a.reff_code
                                          FROM gl_transdetail a, mst_barang b, gl_transtype c
                                          WHERE a.kode_brg = b.kode_brg AND a.gttid = c.gttid AND a.gltdid = ".$cek_used->fields['gltdid']);
              die("<script>
                   alert('Data GAGAL diupdate ! Expired Date tidak dapat diubah dari ".$expired[$key]." ke ".$expired_edit[$key].". Barang ".$rs_removed->fields['kode_brg']." akan minus pada tanggal {$cek_minus}');
                   window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                 </script>");
            }
                }
            
                // ngga boleh edit kalau stok ada yg minus
                $isikecil = $base->dbgetone("SELECT isikecil FROM barang_satuan WHERE kode_brg = '".$mykode_brg."' AND kode_satuan = '".$satuan[$key]."'");
                $old_vol = $jum_terima_edit[$key] * $isikecil;
                $new_vol = $jum_terima[$key] * $isikecil;
                if($new_vol < $old_vol)
                {
          $berkurang = $old_vol - $new_vol;
          //check minus pe hari  per transaksi
              $cek_minus = $base->dbgetone("SELECT get_minus_date('{$rs_removed->fields['kode_brg']}','{$satuan[$key]}',{$rs_removed->fields['kode_gk']},'{$rs_removed->fields['reff_date']}',{$berkurang},'{$rs_removed->fields['mytrans_date']}', DATE(NOW()))");

          if ($cek_minus != '')
          {
                      $base->db->rollbackTrans();               
                      die("<script>
                             alert('Data GAGAL diupdate ! Barang ".$rs_removed->fields['kode_brg']." akan minus pada tanggal {$cek_minus}');
                             window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                         </script>");                   
          }
                }
                                        
                /*echo '<pre>';
                print_r($record);
                echo '</pre>';*/
                            
                $sql = "SELECT * FROM gl_transdetail WHERE gltdid = ".$gltdid[$key];
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rs, $record);  
                $ok = $base->dbQuery($sqli);
            
                // untuk yang fix assets            
                if($is_fixed_asset[$key]=='t') 
                {
                    $selisih = $new_vol - $old_vol;
                    
                    // cek asset apakah sudah di register atau belum, kalau sudah ngga boleh edit penerimaan
                    if($selisih<0)
                    {
                        $cek_susut = $base->dbgetone("SELECT COUNT(a.gltid)
                                                    FROM gl_transdetail a, mst_barang b, gl_fixed_asset c 
                                                    WHERE a.kode_brg = b.kode_brg AND a.gltid = c.gltid AND b.nama_brg = c.gfaname AND c.gfastatus = 4
                                                            AND a.gltdid = ".$gltdid[$key]);                                                          
                        if($cek_susut > $new_vol)
                        {
                            $base->db->rollbackTrans();             
                            die("<script>
                                 alert('Data GAGAL diupdate ! Barang Fixed Asset sudah di register (2). Barang ".$mykode_brg." - ".$nama_brg[$key]." di-Approve/Register sejumlah ".$cek_susut.". ');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                             </script>");
                        }
                    }
                
                    // untuk yang berkurang
                    if($selisih < 0)
                    {
                        $jml_berkurang = $selisih * -1;
                        $yg_dihapus = $base->dbgetone("SELECT array(SELECT gfaid 
                                                                                        FROM gl_fixed_asset
                                                                                        WHERE gltid = ".$gltid." AND gfaname = '".$nama_brg[$key]."' AND gfastatus <> 4
                                                                                        ORDER BY gfaid DESC 
                                                                                        LIMIT ".$jml_berkurang.")");
                        $yg_dihapus = str_replace("{", "", $yg_dihapus);
                        $yg_dihapus = str_replace("}", "", $yg_dihapus);
                        $yg_dihapus = str_replace('"', "", $yg_dihapus);
                        if($yg_dihapus!='')
                            $ok = $base->dbQuery("DELETE FROM gl_fixed_asset WHERE gfaid IN (".$yg_dihapus.")");
                    }
                    // untuk yang lebih
                    if($selisih > 0)
                    {
                        if(!$ok) break;
                        
                        $rs_fa = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='".$kel_brg[$key]."' LIMIT 1");
                     
                        if(!$rs_fa->EOF)
                        {
                            $i=0;
                            
                            for($j=1;$j<=$selisih;$j++)
                            {
                                $i++;
                                if(!$ok) break;
                                
                                $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                                $original_amount = $harga[$key] - $disc_rp[$key];
                                $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                                
                                $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,
                                                                                coaid_cashbank,gfaname,gfacode,original_amount,
                                                                                minimum_value,gfadesc,startdate,is_monthly,gfastatus,
                                                                                coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                    values (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                            '".$kode_fixed_asset."',".$original_amount.",0,
                                                            '   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                            '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",
                                                            ".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
                                                            ".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                        
                                $ok = $base->dbQuery($sql_fixed_asset);
                            }
    
                            if($jumlah[$key] > $i)
                            {
                                $n = $jumlah[$key] - $i;
                                
                                $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                                $original_amount = $harga[$key] - $disc_rp[$key];
                                $original_amount = $original_amount*$n;
                                
                                $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                                $sql_fixed_asset = "INSERT INTO gl_fixed_asset 
                                                                            (coaid_depreciation,coaid_accumulated,coaid_cashbank,
                                                                            gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,
                                                                            gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                        VALUES
                                                                            (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                            '".$kode_fixed_asset."',".$original_amount.",0,
                                                                            ' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                            '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",
                                                                            ".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",
                                                                            '".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                          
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
            }
            // row baru, langsung input aja karena tidak berpengaruh
            else
            {
                $gltdid = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
                $record['gltdid']           = $gltdid;
                $record['gltid']            = $gltid;
                $record['coaid']            = $coa_inv[$key];
                $record['trans_date']       = $tgl_terima;
                $record['gcid']             = $gcid;
                $record['kode_gk']          = $kode_gk;
        $record['kode_brg']         = $kode_brg[$key];
        $record['gttid']            = 5;
                $record['coid']             = $coid;
                $record['gttid_type']       = 1;
                $record['other_date']       = $tgl_faktur;
                $record['other_code']       = $no_faktur;
                $record['other_reff_code']  = $no_po;
                $record['other_id']         = $asal_bayar;
                $record['po_reff']          = $no_po;
                $record['create_id']        = $_SESSION['userdata']->pid;
                $record['create_time']      = 'now()';
                $record['other_data']       = $ket_item[$key];
                
                $sql = "SELECT * FROM gl_transdetail WHERE 1 = 2 ";
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSql($rs, $record);  
                $ok = $base->dbQuery($sqli);
                
                // untuk yang fix assets            
                if($is_fixed_asset[$key]=='t') 
                {
                    if(!$ok) break;
                    
                    $rs_fa = $base->dbQuery("SELECT * FROM fixed_asset_category WHERE kel_brg='".$kel_brg[$key]."' LIMIT 1");
                 
                    if(!$rs_fa->EOF)
                    {
                        $i=0;
                        
                        for($j=1;$j<=$jumlah[$key];$j++)
                        {
                            $i++;
                            if(!$ok) break;
                            
                            $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                            $original_amount = $harga[$key] - $disc_rp[$key];
                            $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                            
                            $sql_fixed_asset = "INSERT INTO gl_fixed_asset (coaid_depreciation,coaid_accumulated,
                                                                        coaid_cashbank,gfaname,gfacode,original_amount,
                                                                        minimum_value,gfadesc,startdate,is_monthly,gfastatus,
                                                                        coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                    VALUES (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                        '".$kode_fixed_asset."',".$original_amount.",0,
                                                                        '   Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                        '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",
                                                                        ".$rs_fa->fields['fatid'].",".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
                                                                        ".$rs_fa->fields['dccid'].",'".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                        
                            $ok = $base->dbQuery($sql_fixed_asset);
                        }

                        if($jumlah[$key] > $i)
                        {
                            $n = $jumlah[$key] - $i;
                            
                            $disc_rp[$key] = ($discount[$key]/100)*$harga[$key];//icep, untuk diskon rp nya harus per item juga
                            $original_amount = $harga[$key] - $disc_rp[$key];
                            $original_amount = $original_amount*$n;                         
                            
                            $age_month = ($rs_fa->fields['taksir_umur_tahun']*12) + $rs_fa->fields['taksir_umur_bulan'];
                            $sql_fixed_asset = "INSERT INTO gl_fixed_asset 
                                                                        (coaid_depreciation,coaid_accumulated,coaid_cashbank,
                                                                        gfaname,gfacode,original_amount,minimum_value,gfadesc,startdate,is_monthly,
                                                                        gfastatus,coaid,fatid,age_month,modify_id,create_id,dccid,original_startdate,location, gltid) 
                                                                    VALUES
                                                                        (".$rs_fa->fields['coaid_depreciation'].",".$rs_fa->fields['coaid_accumulated'].",0,'".$nama_brg[$key]."',
                                                                        '".$kode_fixed_asset."',".$original_amount.",0,
                                                                        ' Purchasing Receive PO: ".$no_po. " Faktur:".$no_faktur." Item:[".$kode_brg[$key]."]".$nama_brg[$key]."',
                                                                        '".$tgl_terima."','".$rs_fa->fields['is_monthly']."', 2,".$rs_fa->fields['coaid_fa'].",".$rs_fa->fields['fatid'].",
                                                                        ".$age_month.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$rs_fa->fields['dccid'].",
                                                                        '".date('d-m-Y',strtotime('now'))."','".$lokasi[$key]."',".$gltid.")";                          
                            $ok = $base->dbQuery($sql_fixed_asset);
                        }
        
                    }
                    else
                    {
                        echo "<script language='javascript'>
                                    window.alert('Auto Generate Item Fixed Asset tidak dapat dilakukan. Kategori Fixed Item ".$kel_brg[$key]." belum disetting. \\t\\nNote :Create Item Fixed Asset harus dilakukan secara manual');
                                                        window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                            </script>";
                    }
                }
            }
        }
        // END - list item
    
        // jurnal lain selain jurnal item / barang
        $pid = $_SESSION['userdata']->pid;
        if($ok)
        {
            // hapus dulu semuanya
            $ok = $base->dbquery("DELETE FROM gl_transdetail WHERE gttid_type = 0 AND gltid = ".$gltid);
            
            $is_tunai = $base->dbGetOne("SELECT is_tunai FROM mst_supplier WHERE coid='$coid'");
            
            if($is_tunai=='t')
            {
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
                    $coaid_materai = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514200'");
                                                    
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

                if($ongkir>0){
                    $coaid_ongkir = $base->dbgetone("SELECT coaid FROM gl_coa WHERE coacode = '514100'");
                                                    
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

                if ($diskon_final > 0) {
                    $coaid_diskon_final = $base->dbgetone("SELECT * FROM gl_coa WHERE default_account = 'MY_INCOME_PAYMENT' AND allow_post = 't'");

                    $sql = "INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                other_date, other_code, other_reff_code, other_id, other_subtotal)
                            VALUES (".$gltid.", 5, ".$coaid_diskon_final.", ".$diskon_final.", ".$diskon_final.", 'GRN PO#".$no_po." FAKTUR#".$no_faktur." #DISKON FINAL', ".$pid.", ".$pid.",
                                '".$tgl_terima."', '".$gcid."', '".$curr_rate."', ".$coid.", 0, '".$tgl_faktur."', '".$no_faktur."', '".$no_po."', ".$asal_bayar.", ".$diskon_final.")";
                    $ok = $base->dbQuery($sql);

                    $tot_credit = $tot_credit - $diskon_final;
                    $tot_credit_curr = $tot_credit_curr - $diskon_final;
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
            {
                    $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");

          if ($asal_bayar == '3' OR $asal_bayar == '4')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_KONSINYASI'");

              if ($asal_bayar == '5')
                $coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DONASI'");
            }
            
            // jurnal pembalik
            $sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                                                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, gttid_type,
                                                                                         other_date, other_code, other_reff_code, other_id, other_subtotal) 
                    VALUES (".$gltid.",5 , ".$coaid.",
                    ".$tot_credit." ,".$tot_credit_curr." ,'GRN PO#".$no_po." FAKTUR#".$no_faktur.$ket_ongkir."' ,".$pid.",".$pid." , '".$tgl_terima."', '".$gcid."', '".$curr_rate."'
                    ,".$coid." ,0 ,'".$tgl_faktur."','".$no_faktur."','".$no_po."',".$asal_bayar.",".$diskon_final.")";                      
            $ok=$base->dbQuery($sql);
        }               
        // END - jurnal lain selain jurnal item / barang
    
        $ok = $base->dbQuery("UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid);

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
        'tgl1' => $tgl1,
        'tgl2' => $tgl2,
        'brg' => $brg,
        'gltid' => $gltid,
      );

      $ok = $app->sub_fix_wac_transaction($base, true);
      if (!$ok)
      {
                $base->db->rollbackTrans();
        die( '<script language="javascript">alert(\''.$app->msg.'\');
            '."window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');".'
            </script>');
        break;
      }
        }
        // END - PERBAIKAN WACC


    //update inventory_daily
    //lock smeua gudang (terpaksa)
    if ($ok)
    {
      # $base->dbGetOne("SELECT * FROM mst_otoritas_d FOR UPDATE");
      $base->dbGetOne("SELECT * FROM mst_otoritas_d_lock FOR UPDATE");
      $sql = "SELECT refresh_inventory_daily(DATE('$mytgl1'), DATE(NOW()))";
      $ok = $base->dbquery($sql);
    }

        if($base->db->debug)
        {
                $base->db->rollbackTrans();
                die("DEBUG");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
                                
            if($is_log!='t' && $naikharga && is_array($naikharga) && count($naikharga) > 0)
            {
                echo '<script language="javascript">
                            if(confirm(\'Ada kenaikan harga dasar item dari harga beli di penrimaan ini,\\napakah mau diupdate harga jualnya ?\'))
                            {
                                window.location.replace(\'?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid='.$gltid.'&is_log='.$is_log.'&'.MYSID.' \');
                            }
                            else
                            {
                                window.alert(\'Data Berhasil Disimpan...\');
                                if(window.confirm(\'Print Bukti Penerimaan ?\'))
                                window.open(\'print.php?mod=print_penerimaan_rev&gltid='.$gltid.'\',\'Window1\',\'menubar=no,,,toolbar=yes\');
                                location.replace(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log='.$is_log.'\');
                            }
                        </script>';
                
                
                // loadClass('modules.tarif_perusahaan');
                // return tarif_perusahaan::sub_tarif_perusahaan_list($base,$bedaharga);
                // return tarif_perusahaan::sub_tarif_perusahaan_bedaharga_list($base,$bedaharga);
                //return $this->sub_test_return($base,2);
                // die( );
            } else {                
                die("<script>
                                 alert('Data berhasil disimpan !');
                                 window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=".$is_log."');
                         </script>");
            }
        }
        else
        {
                $base->db->rollbackTrans();
                
                die("<script>
                                 alert('Data GAGAL disimpan !');
                                 window.location.replace('?mod=farmasi_penerimaan_obat_alkes&cmd=farmasi_add_penerimaan_obat_alkes&act=2&id=".$gltid."&no_po=".$no_po."&is_log=".$is_log."');
                         </script>");
        }
    }/*}}}*/

     function sub_cek_tanggal($base)/*{{{*/
     {
                $bulan = $this->get_var('bulan');
                $tahun = $this->get_var('tahun');

                $hari = date('01-'.$bulan.'-'.$tahun);
                $hari = date('t-m-Y',strtotime($hari));
                $hari = explode('-', $hari);
                die($hari[0]);

     }/*}}}*/
   
     function sub_edit_faktur($base){
        $tpl        = $base->_get_tpl('edit_faktur.html');

        $gltid      = $this->get_var('gltid');
        $no_faktur  = $this->get_var('no_faktur');
        $no_faktur_lama     = $this->get_var('no_faktur_lama');
        $no_po  = $this->get_var('no_po');
        $no_grn     = $this->get_var('no_grn');
        $act        = $this->get_var('act');
        $coid       = $this->get_var('coid');

        $tpl->Assign(array(
            'GLTID'     => $gltid,
            'NO_FAKTUR' => $no_faktur,
            'NO_PO' => $no_po,
            'NO_GRN'    => $no_grn,
            'NO_FAKTUR_LAMA'    => $no_faktur_lama,
            'COID'  => $coid,
        ));

        $no_po = $base->dbGetone("SELECT other_reff_code FROM gl_transdetail where gltid=".$gltid);

        // $cek_pengakuan = $base->dbGetOne("SELECT gaaid FROM gl_ap_ar WHERE ref_text = '".$no_faktur."' AND mynote = '".$no_po."'");
        $cek_pengakuan = $base->dbGetOne("SELECT TRUE FROM gl_transdetail
          WHERE gttid = 6 AND gttid_type = 1 AND other_code = '{$no_faktur}' AND other_reff_code = '{$no_po}'
          LIMIT 1");

        if($cek_pengakuan !=''){
            die("<script>alert('Nomor Faktur Sudah Dilakukan Proses Pengakuan');window.close();</script>");
        }

        $cek_faktur = $base->dbGetone("SELECT count(other_code) FROM gl_trans where other_code='".$no_faktur."' AND coid='".$coid."' AND gltid!=".$gltid);      
        if($cek_faktur > 0){
            die("<script>alert('Nomor Faktur Sudah Ada');window.history.back();</script>");
        }

        if($act =='yes'){
            $record2 = array();
                $record2['no_po']       = $no_po;
                $record2['no_grn']      = $no_grn;
                $record2['no_faktur_lama']  = $no_faktur_lama;
                $record2['no_faktur']       = $no_faktur;
                $record2['user_edit']       = $this->S['userdata']->pid;
                $record2['tgl_edit']        = 'now()';
                
                $sql = "SELECT * FROM history_edit_faktur";
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSql($rs, $record2); 
                $ok1 = $base->dbQuery($sqli);
        
            $record = array();
            $record['other_code']       = $no_faktur;
            $record['modify_id']        = $this->S['userdata']->pid;
            $record['modify_time']      = 'now()';
            
            $sql = "SELECT * FROM gl_transdetail WHERE gltid=".$gltid;
            $rs  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rs, $record);  
            $ok = $base->dbQuery($sqli);
            // }
        
            if($ok)
            {           
                $record = array();
                $record['other_code']       = $no_faktur;
                $record['modify_id']        = $this->S['userdata']->pid;
                $record['modify_time']      = 'now()';
                
                $sql = "SELECT * FROM gl_trans WHERE gltid=".$gltid;
                $rs  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rs, $record);  
                $ok = $base->dbQuery($sqli);
            }

            die("<script>alert('Data Berhasil Disimpan');window.opener.location.reload();window.close();</script>");
        }

        $this->tpl = $tpl;
    }

    function sub_input_faktur($base){
        $tpl        = $base->_get_tpl('input_faktur.html');

        $no_faktur  = $this->get_var('no_faktur',null,'txt');
        $act        = $this->get_var('act');
        $gltid      = $this->get_var('gltid');

	if($no_faktur){
		$cek_faktur = $base->dbGetone("SELECT count(other_code) FROM gl_trans where other_code='".$no_faktur."'");
	} else $cek_faktur = null;

        $tpl->Assign(array(
            'GLTID'     => $gltid,
            'act'       => $act,
            'NO_FAKTUR' => $no_faktur,
            'CEK_FAKTUR'    => $cek_faktur,
        ));

        $this->tpl = $tpl;
    }


    function sub_search_keterangan_supplier($base) {
        $q = $base->dbQuery("SELECT lain_lain FROM spb_gudang_besar WHERE lain_lain LIKE '%{$this->get_var('q')}%' AND lain_lain IS NOT NULL AND lain_lain <> ''");
        while(!$q->EOF) {
            echo $q->fields['lain_lain']."|".$q->fields['lain_lain']."\n";
            $q->moveNext();
        }
        die();
     }


}
?>
