<?php
/**
	* @author nur.ihsan@teramedik.com
	* @description Fabrikasi CSSD
	* @create_time 2023-09-14
**/

loadClass('dateparse');
loadClass('navbar.teranavbar');

class cssd_fabrikasi extends modules
{
	var $tpl = "";
	var $modname = "cssd_fabrikasi";
	var $errmsg = "";

  //parameter 'base' is a caller class that extends base class
  function cssd_fabrikasi (&$base, $submenu= "") /*{{{*/
  {
    if (!defined("BASE_LOADED")) die("cssd_fabrikasi: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this, "sub_$submenu")) {
      $func = "sub_$submenu";
      $this->$func($base);
    } else
      htmldie("cssd_fabrikasi: no submenu '$submenu' function");

    return $this;
  } /*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
  *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base) /*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu))) {
      $func = "sub_$submenu";
      $this->$func($base);
    } else
      return $this->sub_view_flow($base);
  } /*}}}*/

  function sub_view_flow ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG', $base->getLang('CSSD Fabrikasi'));
    $this->info_rs($base,$tpl);

    $this->tpl =& $tpl;
  } /*}}}*/

  function sub_list_fabrikasi ($base) /*{{{*/
  {
    if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $tpl = $base->_get_tpl('cssd/list_fabrikasi.html');
    $tpl->defineDynamicBlock(array('row'));
    
    $tgl1     = $this->get_var("tgl1",date('01-m-Y'));
    $tgl2     = $this->get_var("tgl2",date('d-m-Y'));
    $kode_brg = $this->get_var("kode_brg");
    $nama_brg = $this->get_var("nama_brg");
    $user     = $this->get_var("user");
    $d        = new dateparse;
      
    $tpl->assign(array(
      'TITLE'       => $base->getLang("List Item Fabrikasi CSSD"),
      'tgl_awal'    => $base->getLang("Tanggal Awal"),
      'tgl_akhir'   => $base->getLang("Tanggal Akhir"),
      'Kode Barang' => $base->getLang("Kode Barang"),
      'Nama Barang' => $base->getLang("Nama Barang"),
      'User'        => $base->getLang("User"),
      'tgl1'        => $tgl1,
      'tgl2'        => $tgl2,
      'kode_brg'    => $kode_brg,
      'nama_brg'    => $nama_brg,
      'user'        => $user,
      'SID'         => MYSID,
    ));

    $sql = "SELECT a.tgl_fabrikasi, a.kode_fabrikasi, b.kode_brg, b.nama_brg, b.satuan AS kode_satuan,
        SUM(aa.vol) AS qty, get_name(a.create_id) AS create_user, b.estimasi_harga AS harga, a.notes
      FROM cssd_fabrikasi_transaksi a
      INNER JOIN cssd_fabrikasi_transaksi_d aa ON a.ftid = aa.ftid
      INNER JOIN cssd_item b ON aa.cssdiid = b.cssdiid 
      -- WHERE a.vol>0 {$addSQL} AND date(a.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
      GROUP BY a.tgl_fabrikasi, a.kode_fabrikasi, b.kode_brg, b.nama_brg, b.satuan, a.create_id, 
        b.estimasi_harga, a.notes
      ORDER BY b.nama_brg";
  
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; 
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
    
    if ($rs->EOF) 
      $tpl->assign('row','<tr><td colspan="10" class="text-danger" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

    while(!$rs->EOF)
    {
      // $url = "cetak.php?mod=fabrikasi_nh&cmd=print_barcode&id=".base64_encode($rs->fields['gltid'])."&exp=".base64_encode($rs->fields['reff_date']);
      // $label = "<img src='images/icon/tb_print.png' onclick='NewWindow(\"".$url."\",\"view\",450,450,\"auto\")' style='cursor:pointer;' title='Print Barcode' />";
      $tpl->assignDynamic('row',array(
        // 'VLABEL'          => $label,
        'VKODE_FAB'       => $rs->fields['kode_fabrikasi'],
        'VKODE'           => $rs->fields['kode_brg'],
        'VNAMA_ITEM'      => $rs->fields['nama_brg'],
        'VSATUAN'         => $rs->fields['kode_satuan'],
        'VJUM'            => (int) $rs->fields['qty'],
        'VHARGA'          => number_format($rs->fields['harga']/$rs->fields['qty'],2,',','.'),
        'VUSER'           => $rs->fields['create_user'],
        'VTGL_PRODUKSI'   => $d->isodate2string($rs->fields['tgl_fabrikasi']),
        'VKET'            => $rs->fields['notes'],
      ));

      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $this->tpl =& $tpl;
  } /*}}}*/

  function sub_template_fabrikasi ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('cssd/fabrikasi_template.html');

    $kode_brg = $this->get_var('kode_brg','');

    if($kode_brg){
      $sql = "SELECT a.*,b.nama_brg,c.coa_inv FROM fabrikasi a
        JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
        INNER JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
        WHERE a.kode_brg = '{$kode_brg}' ";
      $rs = $base->dbQuery($sql);

      $nama_brg = $rs->fields['nama_brg'];
      $uom = $rs->fields['kode_satuan'];
      $coa_inv = $rs->fields['coa_inv'];
      $ket = $rs->fields['notes'];
    }
    // echo $ket."test";
    $tpl->assign(array(
      'VDISADD'         => ($kode_brg) ? 'none' : '',
      'VKODE_BRG'       => $kode_brg,
      'VNAMA_BRG'       => $nama_brg,
      'VUOM'            => $uom,
      'VCOA_INV'        => $coa_inv,
      'VKET'            => $ket,
      'TITLE'           => $base->getLang('Template Fabrikasi CSSD'),
      'Item Produce'    => $base->getLang('Item Produce'),
      'Notes'           => $base->getLang('Notes'),
      'Ingredient List' => $base->getLang('Ingredient List'),
      'Kode Item'       => $base->getLang('Kode Item'),
      'Nama Item'       => $base->getLang('Nama Item'),
      'Kode Satuan'     => $base->getLang('Kode Satuan'),
      'Jumlah'          => $base->getLang('Jumlah'),
      'Action'          => $base->getLang('Action'),
      'Add Items'       => $base->getLang('Add Items'),
      'target'          => $target
    ));

    $this->tpl = $tpl;
  }/*}}}*/
    
  function sub_popup_select_item($base)/*{{{*/
  {
    // $base->db->debug = true;
    
    $target = $this->get_var('target');
    $keyw   = trim($this->get_var('keyw',''));
    $cmd    = $this->get_var('cmd');
    $mod    = $this->get_var('mod');
    $kode_produce = $this->get_var('kode_produce');
     
    $sql =  "SELECT a.cssdiid, a.kode_brg, a.nama_brg, a.satuan as kode_satuan
      FROM cssd_item a
      WHERE a.kode_brg <> '{$kode_produce}' AND (a.kode_brg ~* '{$keyw}' OR a.nama_brg ~* '{$keyw}')
      ORDER BY a.nama_brg";

    if($target!='bahan') $tpl = $base->_get_tpl('cssd/select_cssd_item.html'); 
    else $tpl = $base->_get_tpl('cssd/select_cssd_item_bahan.html');
    $tpl->defineDynamicBlock(array('row'));        
    
    $tpl->assign(array(
      'VKEYW'     => $keyw,
      'VMOD'      => $mod,
      'VCMD'      => $cmd,
      'VTARGET'   => $target,
      'TITLE'     => $base->getLang("List Bahan CSSD"),
      'Nama Item' => $base->getLang('Nama Bahan'),
      'Search'    => $base->getLang('Search'),
      'Stok'      => $base->getLang('Stok'),
      'Tutup'     => $base->getLang('Tutup'),
      'Satuan'    => $base->getLang('Satuan'),
      'Action'    => $base->getLang('Action'),
      'Pilih'     => $base->getLang('Pilih')
    ));
               
    if(!empty($this->P)) $arr=$this->P;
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
    $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));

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
    {
      $tpl->assign('row','');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $id=0;
    while (!$rs->EOF)
    {
      $nm_brg = $rs->fields['nama_brg'];

      $tpl->AssignDynamic('row', array(
        'VKODE'     => $rs->fields['kode_brg'],
        'VKODES'    => "'".$rs->fields['kode_brg']."','".htmlentities($nm_brg)."','".$rs->fields['kode_satuan']."','".$rs->fields['coa_inv']."'",
        'VCOA'      => $rs->fields['coa_inv'],
        'VITEM'     => $nm_brg,
        'VSAT'      => $rs->fields['kode_satuan'],
        'VDOSIS'    => $rs->fields['dosis'],
        'VSTOK'     => $rs->fields['volume_sisa'],
        'VCSSDIID'   => $rs->fields['cssdiid'],
        'VNO'       => ++$no,
        'VID'       => $id++,
        
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_add_template_fabrikasi ($base) /*{{{*/
  {
    // $base->db->debug = true;
    myprint_r($_POST);
    $kode_brg = $this->get_var('kode_brg');
    $fdid_exist = $this->get_var('fdid_exist');
    $pid = $this->S['userdata']->pid;

    // cssd_fabrikasi
    $cssdiid_produce = $this->get_var('cssdiid_produce');
    $fid_exist = $base->dbGetOne("SELECT fid FROM cssd_fabrikasi WHERE cssdiid = '$cssdiid_produce'");
    $keterangan = $this->get_var('keterangan');
    $jumjum = $this->get_var('jumjum');

    // cssd_fabrikasi_d
    $cssdiid = $this->get_var('cssdiid', array());
    $jumlah = $this->get_var('jumlah', array());

    $base->db->beginTrans();

    if (is_array($kode_brg))
    {
      if (empty($fid_exist))
      {
        $fid = $base->dbGetOne("SELECT nextval('fabrikasi_fid_sec')");
        $sql_m = "INSERT INTO cssd_fabrikasi (fid, cssdiid, notes, create_id, modify_id, def_jum_produce)
          VALUES($fid, $cssdiid_produce, '$keterangan', $pid, $pid, $jumjum)";

        $ok = $base->dbQuery($sql_m);
        foreach($kode_brg as $id=>$value)
        {
          if(!$ok) break;

          $sql_d = "INSERT INTO cssd_fabrikasi_d (cssdiid, jumlah, fid) 
            VALUES('{$cssdiid[$id]}', {$jumlah[$id]}, {$fid})";

          $ok = $base->dbQuery($sql_d);
        }
      }
    }
    else
    {
      $ok = $base->dbQuery("UPDATE cssd_fabrikasi SET def_jum_produce = $jumjum, notes = '{$keterangan}'
        WHERE kode_brg = '{$kode_produce}'");
      $ok = $base->dbQuery("DELETE FROM cssd_fabrikasi_d WHERE fid = {$fid_exist} AND fdid NOT IN ($fdid_exist)");

      foreach($kode_brg as $id=>$value)
      {
        if(!$ok) break;

        if($fdid[$id]=='-1')
        {
          $sql_d = "INSERT INTO cssd_fabrikasi_d (cssdiid, jumlah, cssdfid)
            VALUES('{$kode_brg[$id]}', {$jumlah[$id]}, {$fid})";
        }
        else
        {
          $sql_d = "UPDATE cssd_fabrikasi_d SET jumlah = {$jumlah[$id]} 
            WHERE fid = {$fid_exist} AND fdid = {$fdid[$id]}";
        }

        $ok = $base->dbQuery($sql_d);
      }
    }

    if ($base->db->debug)
    {
      $base->db->RollbackTrans();
      die('D.E.B.U.G');
    }
    else if (!$ok)
    {
      $base->db->RollbackTrans();
      $alert_msg = 'Data gagal disimpan!';
    }
    else
    {
      $base->db->CommitTrans();
      $alert_msg = 'Data berhasil disimpan!';
    }

    echo '<script>
      alert(\''.$alert_msg.'\');
      window.location.replace(\'?mod=cssd_fabrikasi&cmd=list_fabrikasi&'.MYSID.'\');
    </script>';
    die();

  }/*}}}*/
    
  function sub_fabrikasi_item($base) /*{{{*/
  {
    $tpl = $base->_get_tpl("cssd/fabrikasi_item.html");
    $tpl->defineDynamicBlock('row');

    $cssd_room = $base->dbQuery("SELECT nama, cssdrid FROM cssd_room WHERE is_utama IS TRUE ORDER BY nama");
    $cb_room = $cssd_room->getMenu2('cssdrid', $cssdrid, false, false, 0, 'class="textbox" id="cssdrid"');

    $tpl->assign(array(
      'TITLE'             => $base->getLang("Fabrikasi Item CSSD"),
      'Item Produce'      => $base->getLang("Item Produce"),
      'Quantity'          => $base->getLang("Quantity"),
      'Expire Date'       => $base->getLang("Expire Date"),
      'Boxed Costs'       => $base->getLang("Boxed Costs"),
      'Item Price'        => $base->getLang("Item Price"),
      'Ingredient List'   => $base->getLang("Ingredient List"),
      'Kode Item'         => $base->getLang("Kode Item"),
      'Nama Item'         => $base->getLang("Nama Item"),
      'Jumlah'            => $base->getLang("Jumlah"),
      'Harga Rata-Rata'   => $base->getLang("Harga Rata-Rata"),
      'Add Items'         => $base->getLang("Add Items"),
      'Stok Gudang'       => $base->getLang('Stok Gudang'),
      'Minimal Stok'      => $base->getLang('Minimal Stok'),
      'Produksi Per Unit' => $base->getLang('Produksi Per Unit'),
      'Notes'             => $base->getLang('Notes'),
      'Action'            => $base->getLang("Action"),
      'Warehouse'         => $base->getLang('Warehouse'),

      'CB_GUDANG'         => $cb_room,

      'SID'               => MYSID,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_popup_select_item_produce($base)/*{{{*/
  {
    // if($this->S['userdata']->pid == 1) $base->db->debug = true;
    $tpl = $base->_get_tpl('cssd/select_item_produce.html');
    $tpl->defineDynamicBlock(array('row'));

    $keyw    = trim($this->get_var('keyw',''));
    $kode_gk = $this->get_var('kode_gk');
    $cmd     = $this->get_var('cmd');
    $mod     = $this->get_var('mod');
            
    $tpl->assign(array(
      'IS_LOG'    => $is_log, 
      'VKEY'      => $keyw,
      'VKEYW'     => $keyw,
      'VMOD'      => $mod,
      'VCMD'      => $cmd,
      'VTARGET'   => $target,
      'TITLE'     => $base->getLang("Item Produce"),
      'Nama Item' => $base->getLang('Nama Bahan'),
      'Search'    => $base->getLang('Search'),
      'Stok'      => $base->getLang('Stok'),
      'Tutup'     => $base->getLang('Tutup'),
      'Satuan'    => $base->getLang('Satuan'),
      'Action'    => $base->getLang('Action'),
      'Pilih'     => $base->getLang('Pilih'),
      'VKODE_GK'  => $kode_gk,
    ));

    $sql = "SELECT a.*, b.kode_brg, b.nama_brg, b.estimasi_harga AS harga, b.satuan AS kode_satuan
      FROM cssd_fabrikasi a
      INNER JOIN cssd_item b ON a.cssdiid = b.cssdiid
      WHERE b.nama_brg ~* '{$keyw}'";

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
    $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));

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
    {
      $tpl->assign('row','');
    }

    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $id =0;
    while (!$rs->EOF)
    {
      $tpl->AssignDynamic('row', array(
        'VCSSDIID'  => $rs->fields['cssdiid'],
        'VKODE'     => $rs->fields['kode_brg'],
        'VCOA'      => $rs->fields['coaid'],
        'VITEM'     => $rs->fields['nama_brg'],
        'VSAT'      => $rs->fields['kode_satuan'],
        'VVOL'      => $rs->fields['def_jum_produce'],
        'VHARGA'    => number_format($rs->fields['harga'], 0, '.', ''),
        'VNO'       => ++$no,
        'VID'       => $id++,
        
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_get_template_item($base) /*{{{*/
  {
    $kode_brg   = $this->get_var('kode_brg');
    $kode_gk    = $this->get_var('kode_gk');
    // $base->db->debug = true;

    $base->db->SetFetchMode(ADODB_FETCH_ASSOC);
    $sql = "SELECT b.cssdiid, c.kode_brg, c.satuan AS kode_satuan, b.jumlah, c.estimasi_harga AS harga,
        COALESCE(SUM(d.vol), 0) AS stok, c.nama_brg
      FROM cssd_fabrikasi a
      INNER JOIN cssd_item aa ON a.cssdiid = aa.cssdiid
      INNER JOIN cssd_fabrikasi_d b ON a.fid = b.fid
      INNER JOIN cssd_item c ON b.cssdiid = c.cssdiid
      LEFT JOIN cssd_stock d ON c.cssdiid = d.cssdiid AND d.cssdrid = ?
      WHERE aa.kode_brg = ?
      GROUP BY b.cssdiid, c.kode_brg, c.satuan, b.jumlah, c.estimasi_harga, b.fdid, c.nama_brg
      ORDER BY b.fdid";
    $rs = $base->db->Execute($sql, array($kode_gk, $kode_brg));
    $base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

    $status = ($rs->EOF) ? '0' : '1';
    $data = $rs->GetArray();

    $dtJSON = array(
      'status' => $status,
      'data' => $data,
    );

    die(json_encode($dtJSON));
  }/*}}}*/

  function sub_act_add_fabrikasi($base) /*{{{*/
  {
    // $base->db->debug = true;
    $sqli = array();
    $base->db->beginTrans();

    $pre = 'FBR';
    $dmY = date('dmY');
    $ftid = $base->dbGetOne("SELECT nextval('cssd_fabrikasi_transaksi_ftid_seq')");
    $seq = $base->dbGetOne("SELECT '{$pre}-{$dmY}-'||LPAD((COALESCE(MAX(split_part(kode_fabrikasi, '-', 3)::NUMERIC), 0) + 1)::TEXT, 5, '0')
      FROM cssd_fabrikasi_transaksi WHERE kode_fabrikasi LIKE '{$pre}-{$dmY}-%'");
    $rs = $base->dbQuery("SELECT * FROM cssd_fabrikasi_transaksi WHERE 1=2");
    $record = [
      'ftid' => $ftid,
      'kode_fabrikasi' => $seq,
      'cssdrid' => $_REQUEST['cssdrid'],
      'tgl_fabrikasi' => date('Y-m-d'),
      'notes' => $_REQUEST['keterangan'],
      'create_id' => $this->S['userdata']->pid,
    ];
    $sqli[] = $base->db->GetInsertSQL($rs, $record);

    $rs_d = $base->dbQuery("SELECT * FROM cssd_fabrikasi_transaksi_d WHERE 1=2");
    for ($i = 1; $i <= $_REQUEST['quantity']; $i++) {
      $seq_d = $seq . '-' . str_pad($i, 5, '0', STR_PAD_LEFT);
      $record_d = [
        'ftid' => $ftid,
        'kode_fabrikasi' => $seq,
        'kode_fabrikasi_d' => $seq_d,
        'cssdiid' => $_REQUEST['cssdiid_produce'],
        'cssdrid' => $_REQUEST['cssdrid'],
        'vol' => 1,
        'harga' => str_replace('.', '', $_REQUEST['harga_item']),
        'create_id' => $this->S['userdata']->pid,
      ];
      $sqli[] = $base->db->GetInsertSQL($rs_d, $record_d);
    }

    $rs_s = $base->dbQuery("SELECT * FROM cssd_stock WHERE 1=2");
    foreach ($_REQUEST['kode_brg'] as $k => $kode_brg) {
      $record_s = [
        'trans_date' => date('Y-m-d'),
        'cssdiid' => $_REQUEST['cssdiid'][$k],
        'cssdrid' => $_REQUEST['cssdrid'],
        'vol' => $_REQUEST['jumlah'][$k] * -1,
        'reff_id' => $seq,
      ];
      $sqli[] = $base->db->GetInsertSQL($rs_s, $record_s);
    }

    $record_s = [
      'trans_date' => date('Y-m-d'),
      'cssdiid' => $_REQUEST['cssdiid_produce'],
      'cssdrid' => $_REQUEST['cssdrid'],
      'vol' => $_REQUEST['quantity'],
      'reff_id' => $seq,
    ];
    $sqli[] = $base->db->GetInsertSQL($rs_s, $record_s);

    if ($base->db->debug) {
      myprint_r($sqli);
      $ok = $base->array_trans_execute($sqli, true);
    } else {
      $ok = $base->array_trans_execute($sqli);

      if ($ok == '')
        $base->db->CommitTrans();
      else
        $base->db->RollBackTrans();
    }

    die('<script>
        window.location.replace(\'index.php?mod=cssd_fabrikasi&cmd=list_fabrikasi&'.MYSID.'\');
      </script>');
  } /*}}}*/
}