<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup farmasi_setup_embalase_pembulatan_harga
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_setup_embalase_pembulatan_harga extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi List Karyawan";
  var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_setup_embalase_pembulatan_harga(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi farmasi_setup_embalase_pembulatan_harga: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Farmasi farmasi_setup_embalase_pembulatan_harga: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  function sub_farmasi_setup_embalase_pembulatan_harga($base) /*{{{*/
  {
    $jum=0;
    $v1=$base->dbGetOne("select tuslah from mst_tuslah_obat where id_tuslah=1");
    $v2=$base->dbGetOne("select tuslah from mst_tuslah_obat where id_tuslah=2");
    $v3=$base->dbGetOne("select data from configs where confname='pembulatan_harga_obat'");
    $tpl = $base->_get_tpl('farmasi_setup_embalase_pembulatan_harga.html');
    $tpl->defineDynamicBlock('row');
    $is_in=$this->get_var('is_in');
    if($is_in=='t'){
      $status="IP";
      $tpl->assign('IS_F','"');
      $tpl->assign('IS_T','checked="checked"');
      $sqladd=" AND status_pasien='t'";
    }
    else{
      $status="OP";
      $tpl->assign('IS_F','checked="checked"');
      $tpl->assign('IS_T','"');
    }
    $kate_brg=$this->get_var('kateg');
    $sql_kate_brg = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";
    $rs_kate_brg=$base->dbQuery($sql_kate_brg); 
        $comb_kate_brg=$rs_kate_brg->getMenu2('kate_brg',$kate_brg,true,0,true,' onChange="change_Kategori(this.form, this.value);" class="textbox" id="kate_brg"');
    if($kate_brg!=''){
      $sql="select * from persentase_margin_apotik where kategori='".$kate_brg."' AND status_pasien='".$status."'";
      $rs=$base->dbQuery($sql);
      if($rs->EOF){
        $tpl->assign('row','');
        $tpl->assign('ADDITEM','');
      }
      $no=1;
      while(!$rs->EOF){
        $tpl->assignDynamic('row',array(
          'ADDITEM'=> "addItem('".$no."','".$rs->fields['min']."','".$rs->fields['max']."','".$rs->fields['persen']."','".$rs->fields['pmaid']."')",
        ));
        $no++;
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
    }
    else{
      $tpl->assign('ADDITEM','');
    }
    $tpl->assign(array(
      'CARI'    => $base->getLang('  CARI  '),
      'Biaya Tuslah Obat / Alkes'   => $base->getLang('Biaya Tuslah Obat / Alkes'),
      'Biaya Tuslah Racikan'    => $base->getLang('Biaya Tuslah Racikan'),
      'Pembulatan Harga Obat / Alkes'   => $base->getLang('Pembulatan Harga Obat / Alkes'),
      'Simpan'    => $base->getLang('Simpan'),
      'Setting Harga'   => $base->getLang('Setting Harga'),
      'Embalase'    => $base->getLang('Embalase'),
      'No'    => $base->getLang('No'),
      'Set Default'   => $base->getLang('Set Default'),
      'Harga Minimum'   => $base->getLang('Harga Minimum'),
      'Harga Maximum'   => $base->getLang('Harga Maximum'),
      'Persen(%)'   => $base->getLang('Persen(%)'),
      'Tambah'    => $base->getLang('Tambah'),
      'Kategori Barang'   => $base->getLang('Kategori Barang'),
      'COM_KAT'   => $comb_kate_brg,
      'V1'    => $v1,
      'V2'    => $v2,
      'V3'    => $v3,
      'JUM'   => $jum,
      'ACT'   => '1',
    ));
    
    $this->tpl = $tpl;
  } /*}}}*/
  
  function sub_farmasi_setup_embalase_pembulatan_harga_exec($base)/*{{{*/
  {
    if($this->get_var('tipe')=='1'){
      $v1=$this->get_var('v1');
      $v2=$this->get_var('v2');
      $v3=$this->get_var('v3');
      $base->db->beginTrans();
      $ok=true;
      $sql="Update mst_tuslah_obat set tuslah=".$v1.",modify_id='".$_SESSION['userdata']->pid."',modify_time='now()' where id_tuslah = 1 ";
      $ok = $base->dbQuery($sql);
      if($ok){
        $sql="Update mst_tuslah_obat set tuslah=".$v2.",modify_id='".$_SESSION['userdata']->pid."',modify_time='now()' where id_tuslah = 2 ";
        $ok  = $base->dbQuery($sql);
      }
      if($ok){
        $sql="Update configs set data='".$v3."' where confname='pembulatan_harga_obat'";
        $ok  = $base->dbQuery($sql);
      }
    }
    else if($this->get_var('tipe')=='2'){
      $kate_brg=$this->get_var('kate_brg');
      $satuan=$this->get_var('satuan');
      $is_inpatient=$this->get_var('is_inpatient');
      if($is_inpatient=='t') $status="IP";
      else $status="OP";
      $base->db->beginTrans();
      $ok=$base->dbQuery("DELETE FROM persentase_margin_apotik where kategori='".$kate_brg."' and status_pasien='".$status."'");
      foreach($satuan as $x => $hrg){
        if($ok){
          $ok=$base->dbQuery("insert into persentase_margin_apotik(persen,min,max,status_pasien,kategori) values(".$hrg[2].",".$hrg[0].",".$hrg[1].",'".$status."','".$kate_brg."')");
        }
        else{
          $ok=false;
          break;
        }
      }
    }
    if(!$ok)
    {
      $res['status']='failed';
      $res['message']='Gagal Input Data...??';
      $base->db->rollBackTrans();
    }
    else
    {
      $res['status']='ok';
      $res['message']='Berhasil Input Data...??';
      $base->db->commitTrans();
    }
    echo json_encode($res);
    die();
  }/*}}}*/

  function sub_farmasi_setup_embalase($base)/*{{{*/
  {
    # $base->db->debug = true;
    $tpl = $base->_get_tpl('farmasi_setup_embalase.html');
    $tpl->defineDynamicBlock('row');
    
    $id_tuslah = $this->get_var('id_tuslah');
    
    if($id_tuslah!='') // mode edit
    {
      $rs_detail = $base->dbquery("SELECT * FROM mst_tuslah_obat WHERE id_tuslah = ".$id_tuslah);     
      $act = 'edit';
    }
    else
      $act = 'add';
    
    $sql_cb = "select 'Obat/Alkes' as tipename,1 as tipe 
           union ALL
           select 'Racikan' as tipename,2 as tipe";
    
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbjenis = $rs_cb->getmenu2('tipe',$rs_detail->fields['tipe'],false,false,0,'class="textbox" onchange="disp_tipe_racikan(this.value)"');
    
    $sql_cb = "select 'Rawat Jalan' as jenisrawat,  1 as jenis_perawatan 
           union ALL
           select 'Rawat Inap' as jenisrawat, 2 as jenis_perawatan";
    
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbtiperawat = $rs_cb->getmenu2('jenis_perawatan',$rs_detail->fields['jenis_perawatan'],false,false,0,'class="textbox"');
    
    $sql_cb = "select tipe_racikan, tipe_racikan FROM mst_tipe_racikan ORDER BY mtrid";   
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbtiperacikan = $rs_cb->getmenu2('tipe_racikan',$rs_detail->fields['tipe_racikan'],false,false,0,'class="textbox"');
    
    $sql_cb = "select 'Pembulatan Atas' as ket,1 as id
               union ALL
               select 'Pembulatan Bawah' as ket,2 as id";
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbpembulatan = $rs_cb->getmenu2('pembulatan',$rs_detail->fields['pembulatan'],false,false,0,'id="pembulatan" class="textbox"');
    
    $tpl->assign(array(
      'TITLE'             => $base->getLang('Setup Embalase / Tuslah'),
      'Jenis'             => $base->getLang('Jenis'),
      'TipeRawat'         => $base->getLang('Tipe Rawat'),
      'TIPE'              => $base->getLang('Tipe'),
      'Tipe Racikan'      => $base->getLang('Tipe Racikan'),
      'Rentang Jumlah'    => $base->getLang('Rentang Jumlah'),
      'Rentang'           => $base->getLang('Rentang'),
      'Jumlah Item'   => $base->getLang('Jumlah Item'),
      'Per Jumlah Item'   => $base->getLang('Per Jumlah Item'),
      'Pembulatan Item'   => $base->getLang('Pembulatan Jumlah Item'),
      'Pembulatan'        => $base->getLang('Pembulatan'),
      'Perhitungan Tuslah'=> $base->getLang('Perhitungan Tuslah'),
      'per-satuan'        => $base->getLang('Per-Satuan'),
      'Dari'              => $base->getLang('Dari'),
      'Sampai'            => $base->getLang('Sampai'),
      'Tarif'             => $base->getLang('Tarif'),
      'Default'           => $base->getLang('Default'),
      'YA'                => $base->getLang('Ya'),
      'Simpan'            => $base->getLang('Simpan'),
      
      'TAMBAH/EDIT'     => ($act=='add') ? 'Tambah Data Baru' : 'Edit Data',
      'VACT'            => $act,
      'IDTUSLAH'        => $id_tuslah,
      'CMBJENIS'        => $cmbjenis,
      'DISPTIPERACIKAN' => ($rs_detail->fields['tipe'] != 2) ? 'style="display:none"' : '',
      
      'CHKPERSATUAN'    => ($rs_detail->fields['dari'] == '') ? 'checked="checked"' : '',
      'CHKRENTANG'      => ($rs_detail->fields['dari'] != '') ? 'checked="checked"' : '',
      'CHKROUND'        => ($rs_detail->fields['pembulatan'] != '') ? 'checked="checked"' : '',
      
      'DISPDARI'        => ($rs_detail->fields['dari'] == '') ? 'style="display:none"' : '',
      'DISPSAMPAI'      => ($rs_detail->fields['dari'] == '') ? 'style="display:none"' : '',
      
      'CMBTIPERACIKAN'  => $cmbtiperacikan,
      'CMBTIPERAWAT'    => $cmbtiperawat,
      'CMBPEMBULATAN'   => $cmbpembulatan,
      'VEDARI'          => $rs_detail->fields['dari'],
      'VESAMPAI'        => $rs_detail->fields['sampai'],
      'VJML_ITEM'       => $rs_detail->fields['jml_item'],
      'VETARIF'         => $rs_detail->fields['tuslah'],
      'CHK_KALI_QTY'    => ($rs_detail->fields['kali_qty']=='t') ? "checked" : "" ,
      'CHKDEFAULT'      => ($rs_detail->fields['is_default']=='t') ? "checked" : "",
      'SID'             => MYSID
    ));
    
    $sql = "Select * from mst_tuslah_obat 
        ORDER BY tipe,tipe_racikan, jenis_perawatan, dari";
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)
      $tpl->assign('row','');

    while(!$rs->EOF)
    {
      $tipe = '';
      $jenis_perawatan = '';
      
      if($rs->fields['tipe']==1)
        $tipe = 'Obat/Alkes';
      elseif($rs->fields['tipe']==2)
        $tipe = 'Racikan';
      
      if($rs->fields['jenis_perawatan']==1)
        $jenis_perawatan = 'Rawat Jalan';
      elseif($rs->fields['jenis_perawatan']==2)
        $jenis_perawatan = 'Rawat Inap';
        
      if($rs->fields['pembulatan']=='1')
        $pembulatan = 'Pembulatan Atas';
      elseif($rs->fields['pembulatan']=='2')
        $pembulatan = 'Pembulatan Bawah';
      else
        $pembulatan = '';
        
      $tpl->assignDynamic('row',array(
        'VJenis'      => ($oldtipe == $rs->fields['tipe']) ? '' : $tipe,
        'VTipe'       => ($oldtipe_racikan == $rs->fields['tipe_racikan']) ? '' : $rs->fields['tipe_racikan'],
        'VTipeRawat'  => ($oldtipe == $rs->fields['tipe'] && $oldjenisperawatan == $rs->fields['jenis_perawatan']) ? '' : $jenis_perawatan,
        'VDari'       => ($rs->fields['dari']=='') ? '-' : $rs->fields['dari'],
        'VSampai'     => ($rs->fields['sampai']=='') ? '-' : $rs->fields['sampai'],
        'VJml_Item'   => ($rs->fields['jml_item']=='') ? '-' : ($rs->fields['jml_item']. "<br>($pembulatan)") ,
        'VTarif'      => (($rs->fields['dari']=='' && $rs->fields['jml_item']=='' &&  $rs->fields['kali_qty']=='t') ? '@ ' : '').$this->format_money($base,$rs->fields['tuslah']),
        'VDefault'    => ($rs->fields['is_default']=='t') ? 'default' : '',
        'VIDTUSLAH'   => $rs->fields['id_tuslah'],
      ));
      $tpl->parseConcatDynamic('row');
      
      $oldtipe = $rs->fields['tipe'];
      $oldtipe_racikan = $rs->fields['tipe_racikan'];
      $oldjenisperawatan = $rs->fields['jenis_perawatan'];
      
      
      $rs->movenext();
    }
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_farmasi_setup_embalase_act($base)/*{{{*/
  {
    $act = $this->get_var('act');
    $id_tuslah = $this->get_var('id_tuslah');
    $tipe_racikan = $this->get_var('tipe_racikan');
    $carahitung = $this->get_var('carahitung');
    $jml_item = $this->get_var('jml_item');
    $pembulatan = $this->get_var('pembulatan');
    $chk_kali_qty = $this->get_var('chk_kali_qty');
    
    // $base->db->debug = true;
    // $base->db->beginTrans();
    
    if($act != 'delete')
    {
      if($id_tuslah!='') // khusus untuk edit yang di cek adalah yang lain bukan row itu
        $sqlcek = "AND id_tuslah <> ".$id_tuslah;
      
      if($this->get_var('tipe')==1) // jika obat/alkes
      {
        $tipe_racikan = 'null';
        $tipe_racikan_msg = '';
        $sqlcek .= '';
      }
      else
      {
        $tipe_racikan_msg = $tipe_racikan;
        $sqlcek .= " AND tipe_racikan = '".$tipe_racikan."' ";
      }
      
      if($carahitung=='per_jml_item')
      {
        // cek pembulatan
        $cekpembulatan = $base->dbgetone("SELECT id_tuslah FROM mst_tuslah_obat 
                      WHERE tipe = ".$this->get_var('tipe')."
                          AND jenis_perawatan = ".$this->get_var('jenis_perawatan')."
                          AND jml_item IS NOT NULL "
                          .$sqlcek);
      }
      else if($carahitung=='rentang')
      {
        // cek dari
        $cekdari = $base->dbgetone("SELECT id_tuslah FROM mst_tuslah_obat 
                      WHERE tipe = ".$this->get_var('tipe')."
                          AND jenis_perawatan = ".$this->get_var('jenis_perawatan')."
                          AND ".$this->get_var('dari')." BETWEEN dari AND sampai "
                          .$sqlcek);                      
        
        // cek sampai
        $ceksampai = $base->dbgetone("SELECT id_tuslah FROM mst_tuslah_obat 
                      WHERE tipe = ".$this->get_var('tipe')."
                          AND jenis_perawatan = ".$this->get_var('jenis_perawatan')."
                          AND ".$this->get_var('sampai')." BETWEEN dari AND sampai ".
                          $sqlcek);
      }
      else
      {
        // cek persatuan
        $cekpersatuan = $base->dbgetone("SELECT id_tuslah FROM mst_tuslah_obat 
                      WHERE tipe = ".$this->get_var('tipe')."
                          AND jenis_perawatan = ".$this->get_var('jenis_perawatan')."
                          AND dari IS NULL 
                          AND sampai IS NULL ".
                          $sqlcek);
      }
      
      if($this->get_var('tipe')==1)
        $tipe = 'Obat/Alkes';
      else
        $tipe = 'Racikan';
      
      if($this->get_var('jenis_perawatan')==1)
        $jenisrawat = 'Rawat Jalan';
      else
        $jenisrawat = 'Rawat Inap';
        
      if($cekdari!='')
        $msgbatal = "Isian Dari dengan nilai = ".$this->get_var('dari').", sudah ada untuk tipe ".$tipe." ".$tipe_racikan." dan jenis perawatan ".$jenisrawat.". ";
      
      if($ceksampai!='')
        $msgbatal = "Isian Sampai dengan nilai = ".$this->get_var('sampai').", sudah ada untuk tipe ".$tipe." ".$tipe_racikan." dan jenis perawatan ".$jenisrawat.". ";
        
      if($cekpersatuan != '')
        $msgbatal = "Isian Per-satuan sudah ada untuk tipe ".$tipe." ".$tipe_racikan_msg." dan jenis perawatan ".$jenisrawat.". ";
      
      if($cekpembulatan != '')
        $pembulatan_val = ($pembulatan=='1') ? 'Pembulatan Atas' : 'Pembulatan Bawah';
        $msgbatal = "Isian dengan per jumlah item sudah ada \\nuntuk tipe ".$tipe." ".$tipe_racikan." dan jenis perawatan ".$jenisrawat.". ";
        
      if($cekdari!='' || $ceksampai!='' || $cekpersatuan != '' || $cekpembulatan != '')
        die("<script>
            alert('Proses Batal. ".$msgbatal."');
            window.location.replace('?mod=farmasi_setup_embalase&".MYSID."');
          </script>");
        
      
      $record['tipe']       = $this->get_var('tipe');
      // $record['tipe_racikan']  = $this->get_var('tipe_racikan');
      $record['tipe_racikan']   = $tipe_racikan;
      $record['jenis_perawatan']  = $this->get_var('jenis_perawatan');
      
      if($carahitung=='per_jml_item')
      {
        $record['jml_item']       = $jml_item;
        $record['pembulatan']       = $pembulatan;
      }
      
      if($carahitung=='rentang')
      {
        $record['dari']       = $this->get_var('dari');
        $record['sampai']       = $this->get_var('sampai');
      }
      
      $record['tuslah']       = $this->get_var('tarif');
      $record['kali_qty']       = ($this->get_var('chk_kali_qty')=='t') ? 't' : 'f';
      $record['is_default']     = ($this->get_var('is_default')=='t') ? 't' : 'f';    
    }
    
    if($act == 'add') // add
    {
      $record['create_id']    = $this->S['userdata']->pid;
      $record['modify_id']    = $this->S['userdata']->pid;
      $record['id_tuslah']  = $base->dbgetone("SELECT MAX(id_tuslah) FROM mst_tuslah_obat") + 1;
      
      $sql = "SELECT * FROM mst_tuslah_obat WHERE 1=2";
      $rs  = $base->dbQuery($sql);
      $sqlact = $base->db->getInsertSql($rs, $record);
    }
    elseif($act == 'edit') // edit
    {
      $record['modify_id']    = $this->S['userdata']->pid;
      
      $sql = "SELECT * FROM mst_tuslah_obat WHERE id_tuslah = ".$id_tuslah;
      $rs  = $base->dbQuery($sql);
      $sqlact = $base->db->getUpdateSql($rs, $record);
    }
    elseif($act == 'delete') // delete
      $sqlact = "DELETE FROM mst_tuslah_obat WHERE id_tuslah = ".$id_tuslah;
      
    $ok = $base->dbquery($sqlact);
    
    if($base->db->debug==true)
      die('DEBUG');
    
    if($ok)
      die("<script>
          alert('Proses Berhasil.');
          window.location.replace('?mod=farmasi_setup_embalase&".MYSID."');
        </script>");
    else
      die("<script>
          alert('Proses Gagal.');
          window.location.replace('?mod=farmasi_setup_embalase&".MYSID."');
        </script>");
  } /*}}}*/
  
  function sub_farmasi_setup_tipe_racikan($base) /*{{{*/
  {
    $tpl = $base->_get_tpl("farmasi_setup_tipe_racikan.html");
    $tpl->defineDynamicBlock('row');
    
    $tipe_racikan = $this->get_var('tipe_racikan');
    $rad_aktif = $this->get_var('rad_aktif','1');
    
    $addSql = "";
    $addSql .= ($tipe_racikan!='') ? " AND tipe_racikan ILIKE '%$tipe_racikan%'" : "";
    if ($rad_aktif=='1') { //aktif
      $addSql .= " AND is_active='t' ";
    } else if ($rad_aktif=='2') { //non aktif
      $addSql .= " AND is_active='f'";
    } else { //all
      $addSql .= "";
    }
    
    $sql = "SELECT * FROM mst_tipe_racikan WHERE 1=1 $addSql ORDER BY tipe_racikan";
    // $this->myprint_r($sql);
    $rs = $base->dbQuery($sql);
    
    if($rs->EOF) {
      $tpl->assign('row',"<tr><td colspan='3'>Data tidak ada.</td></tr>");
    } else {
      $no=1;
      while(!$rs->EOF) {
        
        if($rs->fields['is_active'] =='t') {
          $aktifasi = 'Aktif';
          $aktifasi_img = 'mark4.gif';
        } else {
          $aktifasi = 'Non Aktif';
          $aktifasi_img = 'mark1.gif';
        }
        
        $tpl->assignDynamic('row',array(
          'VNO'          => $no++,
          'MTRID'        => $rs->fields['mtrid'],
          'VTIPE'        => $rs->fields['tipe_racikan'],
          'VSATUAN'      => $rs->fields['satuan'],
          'IS_ACTIVE'    => $rs->fields['is_active'],
          'AKTIFASI'     => $aktifasi,
          'AKTIFASI_IMG' => $aktifasi_img,
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }
    
    $checked = "checked='checked'";
    $tpl->assign(array(
      'TIPE_RACIKAN'    => $tipe_racikan,
      'CHK_0'           => ($rad_aktif == '0') ? $checked : "" ,
      'CHK_1'           => ($rad_aktif == '1') ? $checked : "" ,
      'CHK_2'           => ($rad_aktif == '2') ? $checked : "" ,
      'SID'             => MYSID,
    ));
    
    $this->tpl = $tpl;
  } /*}}}*/
  
  function sub_farmasi_setup_tipe_racikan_act($base) /*{{{*/
  {
    // $base->kcfg['soft_error'] = true;
    // $base->db->beginTrans();
    // $base->db->debug = true;

    $mtrid = $this->get_var('mtrid');
    $tipe_racikan = $this->get_var('tipe_racikan');
    $satuan = $this->get_var('satuan');
    $is_aktif = ($this->get_var('is_aktif')=='1') ? 't' : 'f';

    $base->db->beginTrans();
    
    if($mtrid=='0') { //add
      $rec = array();
      $rec['tipe_racikan']  = $tipe_racikan;
      $rec['is_active'] = $is_aktif;
      $rec['satuan']  = $satuan;
      
      $s = "SELECT * FROM mst_tipe_racikan WHERE 1=2";
      $rs = $base->dbQuery($s);
      $sql = $base->db->getInsertSql($rs, $rec);
    } else { //update
      $rec = array();
      if($tipe_racikan!='') $rec['tipe_racikan']  = $tipe_racikan;
      $rec['is_active'] = $is_aktif;
      $rec['satuan']  = $satuan;
      
      $s = "SELECT * FROM mst_tipe_racikan WHERE mtrid=$mtrid";
      $rs = $base->dbQuery($s);
      $sql = $base->db->getUpdateSql($rs, $rec);
    }
    
    $ok = $base->dbQuery($sql);
    
    if ($base->db->debug) {
      $base->db->rollBackTrans();
      die('DEBUG');
    }
    
    if($ok) {
      $base->db->commitTrans();
      die('0');
    } else {
      $base->db->rollBackTrans();
      die('1');
    }
    
  } /*}}}*/
  
}

?>
