<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

loadClass('navbar.teranavbar');
loadClass('dateparse');
class transaksi_farmasi extends modules
{
  var $tpl = '';
  // buat error aja, biar keliatan
  //var $lock_sql = "SELECT * FROM global_setup WHERE  setup_group='lock' AND setup_name='inventory_related' FOR UPDATE";
  var $lock_sql = "PLEASE UPDATE to \$this->_lock_sql(\$base, kode_gk); !!";

  function transaksi_farmasi(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("transaksi_farmasi: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("transaksi_farmasi: no submenu '$submenu' function");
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

  function sub_penerimaan_obat($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('transaksi_farmasi_penerimaan_obat.html');
    $tpl->defineDynamicBlock(array('row'));

    $xls = $this->get_var('xls');
    $tgl1 = $this->get_var('tgl1');
    $tgl2 = $this->get_var('tgl2');
    $brg = $this->get_var('brg');
    $pbf = $this->get_var('pbf');
    $code = $this->get_var('code');
    $po = $this->get_var('po');
    $rtype = $this->get_var('rtype');
    $arr_status = array(array("supplier","Supplier"),array("donasi","Donation"),array("outside","Other Store"),array("konsinyasi","Konsinyasi"));
    $options = "<option></option>";
    foreach ($arr_status as $k=>$v)
    {
      $sel = ("{$v[0]}"=="$rtype") ? "selected" : "";
      $options .= "<option $sel value='{$v[0]}'>{$v[1]}</option>";
    }

    $tpl->Assign(array(
      'TITLE' => $base->getLang('Penerimaan Barang'),
      'mod' => 'transaksi_farmasi',
      'cmd' => 'penerimaan_obat',
      'tgl1' => $tgl1,
      'tgl2' => $tgl2,
      'pbf' => $pbf,
      'brg' => $brg,
      'code' => $code,
      'po' => $po,
      'tanggal' => $base->getLang('Tanggal'),
      'barang' => $base->getLang('Item'),
      'kode_terima' => $base->getLang('Receipt Code'),
      'option' => $options,
    ));

    //===================FILTER========================
    if ($tgl1 != '' && $tgl2 != '')
    {
      $addsql .= " AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2'";
    }
    elseif ($tgl1 != '')
    {
      $addsql .= " AND DATE(a.trans_date) = '$tgl1'";
    }

    if ($po != '')
    {
      $addsql .= " AND other_reff_code ILIKE '%$po%'";
    }

    if ($brg != '')
    {
      $addsql .= " AND (b.kode_brg||' '||b.nama_brg) ILIKE '%$brg%'";
    }

    if ($pbf != '')
    {
      $addsql .= " AND c.nama_supp ILIKE '%$pbf%'";
    }

    if ($code != '')
    {
      $addsql .= " AND a.reff_code ILIKE '%$code%'";
    }

    $sql = "
      SELECT format_id_date(a.trans_date) AS tgl,b.kode_brg||' '||b.nama_brg AS item,
      a.vol ||' '||a.kode_satuan AS qty,(a.debet/a.vol) AS hrgsat,
      c.nama_supp AS pbf,a.gltid,
      format_id_date(a.other_date) AS tglfaktur, 
      a.other_code AS faktur,a.reff_code AS kode,
      a.detailnote AS descr,format_id_date(a.reff_date) AS expdate,
      d.name_real AS by,a.other_reff_code AS po
      FROM gl_transdetail a LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
      LEFT JOIN mst_barang b ON (a.kode_brg=b.kode_brg), (SELECT d.pid,d.name_real FROM person d WHERE d.pid<2) d
      WHERE a.gttid=5 AND a.gttid_type=1 
      AND a.create_id=d.pid
      $addsql
      order by DATE(trans_date) DESC, gltid DESC 
      ";

    if (($addsql == '') && ($this->get_var('search')==''))
    {
      $sql = "select 1 where 1=2";
    }


    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;

    if ($xls == 'yes')
    {
      $rs = $base->dbquery($sql);
      $tpl->defineDynamicBlock('search');
      $tpl->Assign('search','');
      $this->no_format_money = true;
    }
    else
    {
      $p = new TeraNavbar($base,'row');
      $p->show_page_num = false;
      $maxnum = 30;
      $rs = $p->Execute($sql,$maxnum,$maxnum);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
    }
    //echo "INI: $link ::: $l ::: $links";
    $tpl->assign('PREVNEXT',$l);
    if($rs->EOF)
    {
      $tpl->assign('row','tidak ada data');
    }
    //select coaname from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode

    $no=1*$arr['row']*30;
    $det=0;
    while(!$rs->EOF)
    {
      if ($xls != 'yes')
      {
        $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"location.replace('?mod=transaksi_farmasi&cmd=edit_penerimaan&id=".$rs->fields['gltid']."');\"></a>";
      }
      //$fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_data_pbf&id=".$rs->fields['kode_supp']."&cmd=farmasi_add_data_pbf&act=3&main=t','3');\"></a>";
      $no++;
      $det++;
      //if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
      $tpl->assignDynamic('row',$rs->fields);
      $tpl->assignDynamic('row',array(
        'opt' => $fungsi,
        //'status' => $mystatus,
        'hrgsat' => $this->format_money($base,$rs->fields['hrgsat']),
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    if ($xls != 'yes')
    {
      $this->tpl = $tpl;
    }
    else
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=goods_receipt.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = @fopen ($filename, "r");
      $css    = @fread ($fd, filesize ($filename));
      @fclose ($fd);
      /*
      echo "<head><style>
        $css
        </style></head>";
        */
      $tpl->echoParsedPage();exit;
    }

  }/*}}}*/

  function sub_tambah_penerimaan ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_edit_penerimaan.html');

    $xls = $this->get_var('xls');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl_faktur = $this->get_var('tgl_faktur',date('d-m-Y'));
    $brg = $this->get_var('brg');
    $pbf = $this->get_var('pbf');
    $code = $this->get_var('code');
    $po = $this->get_var('po');
    $rtype = $this->get_var('rtype');
    $arr_status = array(array("supplier","Supplier"),array("donasi","Donation"),array("outside","Other Store"),array("konsinyasi","Konsinyasi"));
    $options = "<option></option>";
    foreach ($arr_status as $k=>$v)
    {
      $sel = ("{$v[0]}"=="$rtype") ? "selected" : "";
      $options .= "<option $sel value='{$v[0]}'>{$v[1]}</option>";
    }

    $tpl->Assign(array(
      'TITLE' => $base->getLang('Penerimaan Barang'),
      'mod' => 'transaksi_farmasi',
      'cmd' => 'penerimaan_obat',
      'tgl1' => $tgl1,
      'tgl_faktur' => $tgl_faktur,
      'tglfaktur' => $base->getLang('Tanggal Faktur'),
      'nomorfaktur' => $base->getLang('Nomor Faktur'),
      'tpbf' => $base->getLang('PBF'),
      'pbf' => $pbf,
      'code' => $code,
      'po' => $po,
      'tanggal' => $base->getLang('Tanggal Terima'),
      'barang' => $base->getLang('Item'),
      'kode_terima' => $base->getLang('Receipt Code'),
      'option' => $options,
    ));


    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_resep_pasien($base)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_daftar_resep_pasien.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	$base->db->debug = false; # DEBUG
	
	$tgl1 = $this->get_var('tgl1', date('01-m-Y'));
	$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
	$norm = $this->get_var('norm');
	$nama = $this->get_var('nama');
	$noresep = $this->get_var('noresep');
	$dok = $this->get_var('dok');
	
	$sql = "SELECT a.noreg,a.kode_trans,a.no_resep, b.pid, a.tanggal, a.total, a.norm, b.no_reg,
				   a.asal_pasien, a.nama_user, a.dr_luar, c.name_formal, b.current_bed_nr as hbid
			FROM transaksi a, regpatient b, department c
			WHERE b.regpid=a.noreg AND c.did=b.current_dept_nr AND DATE(a.tanggal) BETWEEN '{$tgl1}' AND '{$tgl2}'";
	$sql .= $norm==''?"":" AND a.norm = '".$norm."'";
	$sql .= $nama==''?"":" AND UPPER(a.nama_pasien) LIKE '%".strtoupper($nama)."%'";
	$sql .= $noresep==''?"":" AND UPPER(a.no_resep) LIKE '%".strtoupper($noresep)."%'";
	$sql .= $dok==''?"":" AND UPPER(a.dr_luar) LIKE '%".strtoupper($dok)."%'";
	$sql .= " ORDER BY a.tanggal DESC";
	$rss = $base->db->Execute($sql);
	$count_row = $rss->RecordCount();

	$p = new TeraNavbar($base);
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$l= "";
	$links = $p->getlinks("all","on");

	if($count_row > 15)
	{
		for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
		$tpl->assign('PREVNEXT','');
	}
	
	$row = $this->get_var('row');
	$no = ($row * $base->kcfg['maxnum'])+ 1;
	if(!$rs->EOF) while(!$rs->EOF) {
		if($rs->fields['is_inpatient']==true) { 
			$sqc = "SELECT room_prefix,room_nr FROM vhotel_bed where hbid=".intval($rs->fields['hbid']);
			$rc = $base->dbQuery($sqc);
			$vdept = $rs->fields['name_formal'] . '(' . $rc->fields['room_prefix'] . ' ' . $rc->fields['room_nr'] . ')';
		} else $vdept = $rs->fields['name_formal'];
		if($rs->fields['pid']==0) $nama = $this->_get_patient_bebas_name($base,$rs->fields['noreg']);
		else $nama = $this->_get_patient_name($base,$rs->fields['pid']);
		$tpl->assignDynamic('row', array(
			'kode_trans'=>	$rs->fields['kode_trans'],
			'vno'		=>	$no++,
			'vdept'		=>	$vdept,
			'vnoresep'	=>	$rs->fields['no_resep'],
			'vnama'		=>	$nama,
			'vnorm'		=>	$this->get_medical_record_id($rs->fields['norm']),
			'vnoreg'	=>	$rs->fields['no_reg'],
			'vtgltrans'	=>	$dp->dbtstamp2string($rs->fields['tanggal']),
			'vtotal'	=>	$rs->fields['total'],
			'vasal'		=>	$rs->fields['asal_pasien'],
			'vuser'		=>	$rs->fields['nama_user'],
			'vdok'		=>	$rs->fields['dr_luar'],
			'edit'		=>	'edit.png',
			'del'		=>	'cross.png',
		));
		
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
	} else $tpl->assign('row', $base->getLang('Tidak ada data'));
	
	$tpl->assign(array(		
		'header'		=>	$base->getLang('Resep Pasien'),
		'Tgl. Trans'	=>	$base->getLang('Tgl. Trans'),		
		'No. RM'		=>	$base->getLang('No. RM'),
		'No. Resep'		=>	$base->getLang('No. Resep'),
		'Nama Pasien'	=>	$base->getLang('Nama Pasien'),
		'Nama Dokter'	=>	$base->getLang('Nama Dokter'),
		'Department'	=>	$base->getLang('Departemen'),
		'No. Reg'		=>	$base->getLang('No. Reg'),
		'Total'			=>	$base->getLang('Total'),
		'Asal Pasien'	=>	$base->getLang('Asal Pasien'),
		'User Insert'	=>	$base->getLang('User Insert'),
		'title'			=>	$base->getLang('Daftar Resep Pasien'),
		
		'mod'			=>	$this->get_var('mod'),
		'cmd'			=>	$this->get_var('cmd'),
		'tgl1'			=>	$tgl1,
		'tgl2'			=>	$tgl2,
		'norm'			=>	$this->get_var('norm'),
		'noresep'		=>	$this->get_var('noresep'),
		'nama'			=>	$this->get_var('nama'),
		'dok'			=>	$this->get_var('dok'),
		'SID'			=>	MYSID
	));
	
  	$this->tpl = $tpl;
  }
  
  function sub_resep_pasien_detail($base)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_daftar_resep_pasien_detail.html');
	$tpl->defineDynamicBlock('row');
	$kode_trans = $this->get_var('kode_trans',-1);
	
	$sql = "SELECT a.nama_pasien, a.no_resep, c.no_reg, b.* 
			FROM transaksi a, transaksi_d b, regpatient c 
			WHERE a.kode_trans=b.kode_trans AND c.regpid=a.noreg AND b.kode_trans=$kode_trans";
	$rs = $base->dbQuery($sql);
	
	$nama = $rs->fields['nama_pasien'] . '(' . $rs->fields['no_reg'] . '), No. Resep : ' . $rs->fields['no_resep'];
	
	if(!$rs->EOF) while(!$rs->EOF) {
		$vr = $rs->fields['kode_brg']=='OBT00000'?'tick.png':'none.png';
		$tpl->assignDynamic('row', array(
			'vr'			=>	$vr,
			'vobat'			=>	$rs->fields['nama_barang'],
			'vjml'			=>	$rs->fields['banyak'],
			'vsatuan'		=>	$rs->fields['kode_satuan'],
			'vhargajual'	=>	$rs->fields['harga_satuan'],
			'vjaminan'		=>	$rs->fields['harga_jaminan'],
			'vsubtotal'		=>	$rs->fields['jumlah'],
			'vsigna'		=>	$rs->fields['signa'],
			'vsignatambahan'=>	$rs->fields['signa_tambahan'],
			'vdosis'		=>	$rs->fields['dosis'],
			'vperingatan'	=>	$rs->fields['peringatan'],
		));
		
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
	} else $tpl->assign('row', $base->getLang('Tidak ada data'));
	
	$tpl->assign(array(
		'title'		=>	$base->getLang('Detail Resep Pasien : ') . $nama, 
		'Nama Obat'	=>	$base->getLang('Nama Obat'),
		'Jml'		=>	$base->getLang('Jml'),
		'Satuan'	=>	$base->getLang('Satuan'),
		'Harga Jual'=>	$base->getLang('Harga Jual'),
		'Jaminan'	=>	$base->getLang('Jaminan'),
		'Sub Total'	=>	$base->getLang('Sub Total'),
		'Signa'		=>	$base->getLang('Signa'),
		'Signa Tambahan'=>	$base->getLang('Signa Tambahan'),
		'Dosis'		=>	$base->getLang('Dosis'),
		'Peringatan'=>	$base->getLang('Peringatan'),
	));
	
  	$this->tpl = $tpl;
  }
  
  
  
}
?>
