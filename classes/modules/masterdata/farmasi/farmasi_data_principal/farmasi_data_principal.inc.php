<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup farmasi_data_principal
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_data_principal extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Data Principal";
  var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_data_principal(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Data Principal : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi Data Principal: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  
  
  function sub_farmasi_data_principal($base) /*{{{*/
  {
    
    if ($this->get_var('xls') == 'yes')
        {
        $tpl = $base->_get_tpl('farmasi_data_principal_print.html');
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Data_principal.xls');
  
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
    
    $tpl = $base->_get_tpl('farmasi_data_principal.html');
    $tpl->defineDynamicBlock('row');
    
     }
    
    $name=$this->get_var('name');
    $address=$this->get_var('address');
        //$base->db->debug = true;
    $tpl->assign(array(
      'CARI'    => $base->getLang('  CARI  '),
      'Data Principal' => $base->getLang('Data Principal'),
      'Nama Principal' => $base->getLang('Nama Principal'),
      'Alamat'     => $base->getLang('Alamat'),
      'Kode Principal' => $base->getLang('Kode Principal'),
      'Kota'         => $base->getLang('Kota'),
      'Kode Pos'     => $base->getLang('Kode Pos'),
      'Keterangan'   => $base->getLang('Keterangan'),
      'Nama'         => $base->getLang('Nama'),
      'TAMBAH'     => $base->getLang('TAMBAH'),
      'Kontak Person'  => $base->getLang('Kontak Person'),
      'VKEY'         => $name,
      'VKEY2'        => $address,
    )); 
        if($name!='')
            $addSQL = " AND upper(nama_pabrik) LIKE '%".strtoupper($name)."%'";
        
        if($address!='')
             $addSQL .= " AND upper(alamat_pabrik) LIKE '%".strtoupper($address)."%'";
        
    $sql = "SELECT * from mst_pabrik 
                WHERE 1=1 {$addSQL}
      ORDER BY nama_pabrik";
    if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        /*
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        $link .= "&no=1"; 
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        */
        // add---------------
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
        if ($rs->EOF) 
            $tpl->assign('row',"<tr><td colspan='9'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
   
        $no=$this->get_var('no',0);
    while(!$rs->EOF)
    { 
      $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_data_principal&cmd=farmasi_add_data_principal&id=".$rs->fields['kode_pabrik']."&act=2','2');\"></a>";
      $fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_data_principal&cmd=farmasi_add_data_principal&id=".$rs->fields['kode_pabrik']."&act=3&main=t','3');\"></a>";
      $no++;
      $tpl->assignDynamic('row',array(
        'VNO'   => $no,
        'VKODE'   => $rs->fields['kode_pabrik'],
        'VNAME'   => $rs->fields['nama_pabrik'],
        'VADDRESS'    => $rs->fields['alamat_pabrik'],
        'VCITY'   => $rs->fields['kota_pabrik'],
        'VCODEPOST'   => $rs->fields['kode_pos'],
        'VKET'    => $rs->fields['ket_pabrik'],
        'FUNGSI'    => $fungsi,
        'VKONTAK'   => $rs->fields['kontak'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    $this->tpl = $tpl;
  } /*}}}*/
  
  function sub_farmasi_add_data_principal($base) /*{{{*/
  {
    #$base->db->debug=true;
    $kode=$this->get_var('id');
    $nama=$this->get_var('nama');
    $alamat=$this->get_var('alamat');
    $kode_pos=$this->get_var('kode_pos');
    $kota=$this->get_var('kota');
    $ket_pabrik=$this->get_var('ket_pabrik'); 
    $kontak=$this->get_var('kontak');
    $periode_retur=$this->get_var('periode_retur');
    $krid=$this->get_var('krid',null);
    $infoexp=$this->get_var('angka');
    $vread='';
                 $tlp=$this->get_var('tlp');
               $fax=$this->get_var('fax');
               $email=$this->get_var('email');


    $ket_retur = $this->get_var('ket_retur');

    loadclass('modules.masterdata.farmasi.farmasi_data_pbf');
      $app = new farmasi_data_pbf($base, '_dummy');

      $kode_pabrik = $app->_createRandomKode($base);
    $kode_pabrik = strtoupper(substr($kode_pabrik, 0, 4));

    if($kode!=''  && $this->get_var('main')!='t'){
      $sq_load="SELECT * FROM mst_pabrik where kode_pabrik='".$kode."'";
      $rs_load=$base->dbQuery($sq_load);

      $kode_pabrik = $rs_load->fields['kode_pabrik'];
      $nama=$rs_load->fields['nama_pabrik'];
      $alamat=$rs_load->fields['alamat_pabrik'];
      $kode_pos=$rs_load->fields['kode_pos'];
      $kota=$rs_load->fields['kota_pabrik'];
      $ket_pabrik=$rs_load->fields['ket_pabrik']; 
      $kontak=$rs_load->fields['kontak'];
      $infoexp=$rs_load->fields['info_expired'];
        $vread='readonly="readonly"';
                         $vtlp=$rs_load->fields['tlp'];
                         $vfax=$rs_load->fields['fax'];
                         $vemail=$rs_load->fields['email'];
                         $periode_retur=$rs_load->fields['periode_retur'];
             $krid=$rs_load->fields['krid'];
             $ket_retur = $rs_load->fields['ket_retur'];
      //$kontak=$kode;
    }
    
    if($this->get_var('main')=='t' && $this->get_var('act')=='1'){
      $kode=$this->get_var('kodep');
      if ($nama == "" )
        {
                $res['status']='failed';
          $res['message']='Nama Pabrik Harus Di Isi !!!';
            }
      elseif ($kode == "" )
        {
                $res['status']='failed';
          $res['message']='Kode Pabrik Harus Di Isi !!!';
            }
            else{
        //$create_new_kode=$base->dbGetOne("select max(kode_pabrik) from mst_pabrik")+1;
        
        if($create_new_kode < 10) $create_new_kode = "000" . $create_new_kode;
        elseif($create_new_kode < 100) $create_new_kode = "00" . $create_new_kode;
        elseif($create_new_kode < 1000) $create_new_kode = "0" . $create_new_kode;
        else $create_new_kode = $create_new_kode;
        $create_new_kode=$kode;


        $cek_krid = $base->dbGetOne("SELECT krid FROM keterangan_retur WHERE keterangan = '$ket_retur'");
        if ( $cek_krid ) $krid = $cek_krid;

        if ( !$krid ) $krid = 0;
        if ( !$periode_retur ) $periode_retur = 0;

      /*  $sql="insert into mst_pabrik(kode_pabrik,nama_pabrik,alamat_pabrik,kota_pabrik,kode_pos,ket_pabrik,kontak,info_expired)
          values('".$create_new_kode."','".$nama."','".$alamat."','".$kota."','".$kode_pos."','".$ket_pabrik."','".$kontak."','".$infoexp."')
        ";*/
$sql="insert into mst_pabrik(kode_pabrik,nama_pabrik,alamat_pabrik,kota_pabrik,kode_pos,ket_pabrik,kontak,info_expired,tlp,fax,email,periode_retur,krid,ket_retur)
          values('".$create_new_kode."','".$nama."','".$alamat."','".$kota."','".$kode_pos."','".$ket_pabrik."','".$kontak."','".$infoexp."','".$tlp."','".$fax."','".$email."','".$periode_retur."','".$krid."','".$ket_retur."')
        ";
        $rs=$base->dbQuery($sql);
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
      
      
      $cek_krid = $base->dbGetOne("SELECT krid FROM keterangan_retur WHERE keterangan = '$ket_retur'");
        if ( $cek_krid ) $krid = $cek_krid;

        if ( !$krid ) $krid = 0;
        if ( !$periode_retur ) $periode_retur = 0;

      if ($nama == "" ){
                $res['status']='failed';
        $res['message']='Nama Pabrik Harus Di Isi !!!';
            }
            else{
      /*  $sql="update mst_pabrik set nama_pabrik='".$nama."',alamat_pabrik='".$alamat."'
          ,kota_pabrik='".$kota."',kode_pos='".$kode_pos."',ket_pabrik='".$ket_pabrik."',kontak='".$kontak."',info_expired='".$infoexp."'
          where kode_pabrik='".$kode."'
        ";*/
$sql="update mst_pabrik set nama_pabrik='".$nama."',alamat_pabrik='".$alamat."'
          ,kota_pabrik='".$kota."',kode_pos='".$kode_pos."',ket_pabrik='".$ket_pabrik."',kontak='".$kontak."',info_expired='".$infoexp."',tlp='".$tlp."',fax='".$fax."',email='".$email."', periode_retur='".$periode_retur."', krid = '".$krid."', ket_retur = '".$ket_retur."'
          where kode_pabrik='".$kode."'
        ";
        $rs=$base->dbQuery($sql);
        if($rs) {
          $res['status']='ok';
          $res['message']='Data Berhasil DiRubah';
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
      $sql="select * from mst_barang where kode_pabrik='".$kode."'";
      $rs=$base->dbQuery($sql); 
      if($rs->EOF){
        $sql="delete from mst_pabrik where kode_pabrik='".$kode."'";
        $rs=$base->dbQuery($sql);
        if($rs) {
          $res['status']='ok';
          $res['message']='Data Berhasil DiHapus';
        }
        else {
          $res['status']='failed';
          $res['message']='Gagal Hapus Data...??';
        }
      }
      else{
        $res['status']='failed';
        $res['message']='Data Tidak Boleh DIhapus...!!!';
      }
      echo json_encode($res);
      die();
    }
    $tpl = $base->_get_tpl('farmasi_add_data_principal.html');
    
    $cmbAngka = '<SELECT name="angka" id="angka">';
    for($i=1;$i<=12;$i++)
    {
      $cmbAngka .= '<option value="'.$i.'">'.$i.'</option>';
    }
    $cmbAngka .= '</SELECT>';

    $cmbBulan = '<SELECT name="periode_retur" id="periode_retur"><option></option>';
    for($i=1;$i<=12;$i++)
    {
      $cmbBulan .= '<option value="'.$i.'">'.$i.' Bulan</option>';
    }
    $cmbBulan .= '</SELECT>';
    
    //$sqlWaktu = "SELECT 'hari','hari' UNION SELECT 'bulan','bulan' UNION SELECT 'tahun','tahun'";
    $sqlWaktu = "SELECT 'bulan','bulan'";
    $rsWaktu = $base->dbQuery($sqlWaktu);
    $waktu = $rsWaktu->getMenu2('waktu', $this->get_var('waktu'), false,false,0,'class="textbox"');

    $sqlKeterangan = "SELECT keterangan,krid FROM keterangan_retur";
    $rsKeterangan = $base->dbQuery($sqlKeterangan);
    $cmb_keterangan = $rsKeterangan->getMenu2('krid', $this->get_var('krid'), false,false,0,'class="textbox"');
    $tpl->assign(array(
      'Kode Principal'    => $base->getLang('  Kode Principal  '),         
      'Data Principal'    => $base->getLang('  Data Principal  '),
      'Nama Principal'    => $base->getLang('Nama Principal'),
      'Alamat'    => $base->getLang('Alamat'),
      'Kota'    => $base->getLang('Kota'),
      'Kode Principal'    => $base->getLang('Kode Principal'),
      'Kota'    => $base->getLang('Kota'),
      'ID'    => $kode,
      'Kode Pos'    => $base->getLang('Kode Pos'),
      'Keterangan'    => $base->getLang('Keterangan'),
      'Batal'   => $base->getLang('Batal'),
      'Simpan'    => $base->getLang('Simpan'),
      'Kontak Person'   => $base->getLang('Kontak Person'),
                        'Telepon'   => $base->getLang('No.Telepon (Principal)'),
                  'Fax'   => $base->getLang('Fax'),
                    'Email'   => $base->getLang('Alamat Email'),
      #'VKODEP'  =>$kode,
      'VKODEP'  =>$kode_pabrik,
      'VNAMA'   => $nama,
      'VADDRESS'    => $alamat,
      'VKOTA'   => $kota,
      'VKODE_POS'   => $kode_pos,
      'ACT'   => $this->get_var('act'),
      'VKET'    => $ket_pabrik,
      'VKONTAK'   => $kontak,
      'Expire Date' => $base->getLang('Info Expire'),
      'vtgl_expire' => date('d-m-Y'),
      'VWAKTU' => $waktu,
      'VANGKA' => $cmbAngka,
      'CMB_PERIODE_RETUR' => $cmbBulan,
      'CMB_KETERANGAN' => $cmb_keterangan,
      'VREAD'=>$vread,
                        'VTLP'=>$vtlp,
                        'VFAX'=>$vfax,
                        'VEMAIL'=>$vemail,
                        'vket_retur'=>$ket_retur,
    ));
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_get_ket_retur($base)
  {
    $q = $this->get_var('q');

    $q = "SELECT keterangan,krid FROM keterangan_retur WHERE lower(keterangan) LIKE lower('%$q%')";
    $r = $base->dbQuery($q);

    while( !$r->EOF )
    {
      echo $r->fields['keterangan']."|".$r->fields['krid']."\n";      
      $r->moveNext();
    }

    die();
  }

}
?>

