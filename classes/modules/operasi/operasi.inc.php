<?php
/**
 * @author Shandy Rizal
 * @date 9/1/2004
 * @lastupdate 30/1/2004
 * updated: Firman Wandayandi <firman@php.net>, 2004/12/30 17:26:31
 * updated: Antio <antio_7@yahoo.com>, 2008/04/08 13:19
 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class operasi extends Modules
{
  var $tpl = "";
  var $modname = "operasi";
  var $page_msg = "";
  var $ok_title = "OT/IBS/Kamar Bedah";
  
  //parameter 'base' is a caller class that extends base class
  function operasi(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("operasi: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("operasi: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  function sub_view_flow($base)/*{{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG', $this->ok_title.', LDS & Penunjang Lainnya');
    $tpl->assign('notif_ok_vk','true');

    $tpl->defineDynamicBlock('css_ui');
    // $tpl->assign('css_ui', '<link rel="stylesheet" href="assets/uikit/css/uikit.min.css" /><style> body { height: 100%; } </style>');

    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  /** Top menu operasi module **/
  function sub_operasi_menu($base)/*{{{*/
  {
  $tpl = $base->_get_tpl("top_menu.html");
  $tpl->defineDynamicBlock('lst');
  $menus = array(
  $base->getLang('Daftar Pasien ' .  $this->ok_title)     => array('daftar_pasien_bedah.png', '?mod=list_pasien_operasi&ruang=ok&osjid=0&' . MYSID), # myTask : penunjang lainnya
  $base->getLang('Verifikasi ' . $this->ok_title)             => array('daftar_pasien_bedah.png', '?mod=list_approval_ok&osjid=0&' .MYSID), # myTask : penunjang lainnya
  $base->getLang('Daftar Pasien Ruang Bersalin (LDS)') => array('daftar_pasien_bersalin.png', '?mod=list_pasien_operasi&ruang=vk&' . MYSID),
  $base->getLang('Data Kelahiran Bayi')       => array('daftar_pasien_bersalin.png', '?mod=list_data_kelahiran_bayi&' . MYSID),
	$base->getLang('Plasma Operasi')       => array('daftar_pasien_bersalin.png', '?mod=list_data_operasi&' . MYSID),
  #$base->getLang('Plasma OK')   => array('plasma.png','?mod=operasi_plasma&hnsid=1&' .MYSID),
  );
    $mod = $this->get_var('mod');    
    $this->set_topmenu($menus,$tpl);  
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_operasi_menu_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub_or.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign(array(
      'SUBMODULENAME' => ''.$base->getLang('Setup Operasi').' :'));
    $menus = array(
              //$base->getLang('Assign Tarif Operasi') => '?mod=operasi_assign&' . SID,
              //$base->getLang('List Tarif Operasi')=> '?mod=operasi_list&' . SID,
              $base->getLang('Setup Kamar Operasi') => '?mod=operasi_room&' . MYSID,
                            $base->getLang('Setup Kategori') => '?mod=operasi_setup&cmd=setup_kategori_ops&'. MYSID,
                            $base->getLang('Setup Jenis') => '?mod=operasi_setup&cmd=setup_jenis_ops&'. MYSID,
              $base->getLang('Tambah Tindakan Operasi') => '?mod=operasi_tindakan&' . MYSID,
              $base->getLang('List Tindakan Operasi') => '?mod=list_tindakan&' . MYSID
             );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k,
      ));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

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

/* ------------------------ operasi assign ----------------------------- */

/* Add Data Operasi*/
  function sub_operasi_assign($base)/*{{{*/
  {
  $d = new DateParse();
  $tpl = $base->_get_tpl('operasi_assign.html');
  $tpl->defineDynamicBlock(array('row','row1','row2'));
  $tpl->assign(array(
         'TITLE_P' => $base->getLang('DATA TARIF OPERASI'),
         'TITLE'=> $base->getLang('ASSIGN TARIF OPERASI'),
         'HCID'=> $base->getLang('Kelas'),
         'TARIF_KAMAR'=> $base->getLang('Tarif Kamar'),
         'TARIF_DOKTER'=> $base->getLang('Tarif Dokter Bedah'),
         'JENIS_OPERASI'=> $base->getLang('Jenis Operasi'),
         'KAT_OPERASI'=> $base->getLang('Kategori Operasi'),
         'EDIT' =>$base->getLang('Edit'),
         'SUBMIT' => $base->getLang('Simpan'),
         'DELETE' => $base->getLang('Delete'),
         'CANCEL' => $base->getLang('Batal'),
         'TARIF_DOKTER_ANAS'=>$base->getLang('Tarif Dokter Anasthesi')
         ));
  $tpl->assign(array(
         'SEL'=>'',
         'VTARIF_KAMAR'=>$this->get_var('tarif_kamar'),
         'VTARIF_DOKTER'=>$this->get_var('tarif_dokter'),
         'VTARIF_DOKTER_ANAS'=>$this->get_var('tarif_dokter_anas'),
         'SEL1'=>'',
         'URL'  =>  'operasi_register',
         'EDIT' =>  '',
         'URL_2'  =>  'operasi'
         ));

  $sql="SELECT hcid,class_name FROM hotel_class ORDER BY hcid";     
  $rs=$base->dbquery($sql);

  if ($rs->EOF)
  {
    $tpl->assign('row','');
  }
  while (!$rs->EOF)
  {
    $tpl->assignDynamic('row',array(
      'VHCID'=>$rs->fields['hcid'],
      'HCNAME'=>$rs->fields['class_name']
    ));
    $tpl->parseConcatDynamic('row');
    $rs->MoveNext();
  }

  $sql1="SELECT orjid,nama FROM or_jenis ORDER BY orjid";     
  $rs=$base->dbquery($sql1);
  if ($rs->EOF)
  {
    $tpl->assign('row1','');
  }
  while (!$rs->EOF)
  {
    $tpl->assignDynamic('row1',array(
      'VORJID'=>$rs->fields['orjid'],
      'ORNAME'=>$rs->fields['nama']
    ));
    $tpl->parseConcatDynamic('row1');
    $rs->MoveNext();
  }

  $sql2="SELECT orkid,kategori FROM or_kategori ORDER BY orkid";      
  $rs=$base->dbquery($sql2);
  if ($rs->EOF)
  {
    $tpl->assign('row2','');
  }
  while (!$rs->EOF)
  {
    $tpl->assignDynamic('row2',array(
      'VORKID'=>$rs->fields['orkid'],
      'KATEGORI'=>$rs->fields['kategori']
    ));
    $tpl->parseConcatDynamic('row2');
    $rs->MoveNext();
  }
      if ($this->page_msg != "")
      {
        $tpl->assign('ERRORMSG', $this->page_msg);
      }
      else
      {
        $tpl->assign('ERRORMSG', '');
      }
    $this->tpl =& $tpl ;
  }/*}}}*/

  function sub_operasi_register($base)/*{{{*/
  { 
  $ortid=$this->get_var('ortid');
  $hcid=$this->get_var('hcid');
  $tarif_kamar=$this->get_var('tarif_kamar');
  $tarif_dokter=$this->get_var('tarif_dokter');
  $tarif_dokter_anas=$this->get_var('tarif_dokter_anas');
  $orjid=$this->get_var('orjid');
  $orkid=$this->get_var('orkid');
  $modify_id=$_SESSION['userdata']->pid;
  $create_id=$_SESSION['userdata']->pid;
  $act= $this->Q['act'];

  if($act == 'delete') // delete
  {
    $sql = "DELETE FROM or_tarif WHERE ortid=$ortid";
    $base->dbquery($sql);
    return $this->sub_operasi_list($base);
  }

  $sql = "INSERT INTO or_tarif(hcid,tarif_kamar,tarif_dokter,orjid,modify_id,create_id,orkid,tarif_anastesi) VALUES ('$hcid','{$tarif_kamar}','{$tarif_dokter}','{$orjid}','{$modify_id}','{$create_id}','{$orkid}','{$tarif_dokter_anas}')";
  $rs = $base->dbquery($sql);
  $sql="SELECT MAX(ortid) FROM or_tarif";
  $rs = $base->dbquery($sql);
  $this->Q['ortid'] = $rs->fields['max'];

  $this->sub_operasi_detail($base);
  }  /*}}}*/

  /*detail data operasi*/
  function sub_operasi_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_detail.html');
    $d = new DateParse;
    $ortid = $this->get_var('ortid');

    $tpl->assign (array(
              'TITLE_P' => $base->getLang('DATA OPERASI'),
              'TITLE_DETAIL'=> $base->getLang('DETAIL DATA OPERASI'),
              'KELAS'=> $base->getLang('Kelas'),
              'TARIF_KAMAR'=> $base->getLang('Tarif Kamar'),
              'TARIF_DOKTER'=> $base->getLang('Tarif Dokter Bedah'),
              'JENIS_OPERASI'=> $base->getLang('Jenis Operasi'),
              'KATEGORI'=> $base->getLang('Kategori Operasi'),
              'EDIT'  =>$base->getLang('Edit'),
              'VORTID' =>$ortid,
              'DELETE' => $base->getLang('Delete'),
              'LIST'=> $base->getLang('List Operasi'),
              'TARIF_DOKTER_ANAS'=>$base->getLang('Tarif Dokter Anasthesi'),
              'SID'=> SID
                 ));
    
    $sql = "SELECT * FROM or_tarif WHERE ortid=$ortid";
    $rs = $base->dbquery($sql);
    $tpl -> assign (array (
                'VTARIF_KAMAR' => $rs->fields['tarif_kamar'],
                'VTARIF_DOKTER' => $rs->fields['tarif_dokter'],
                'VTARIF_DOKTER_ANAS' => $rs->fields['tarif_anastesi'],
                 ));

    $hcid = $rs->fields['hcid'];
    $orjid = $rs->fields['orjid'];
    $orkid= $rs->fields['orkid'];

    $sql = "SELECT hcid,class_name FROM hotel_class WHERE hcid=$hcid";
    $rs = $base->dbquery($sql);
    $tpl -> assign(array (
                'VKELAS' => $rs->fields['class_name'],
                'VHCID' => $hcid
                ));
      
    $sql = "SELECT nama FROM or_jenis WHERE orjid=$orjid";
    $rs = $base->dbquery($sql);
    $tpl -> assign(array (
                'VJENIS_OPERASI' => $rs->fields['nama'],
                'VORJID' => $orjid
                ));

    $sql = "SELECT kategori FROM or_kategori WHERE orkid=$orkid";
    $rs = $base->dbquery($sql);
    $tpl -> assign(array (
                'VKATEGORI' => $rs->fields['kategori'],
                'VORKID' => $orkid
                ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_operasi_act_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_assign.html');
    $d = new DateParse;
    $ortid=$this->get_var('ortid');
    $tpl->defineDynamicBlock(array('row','row1','row2'));
    $tpl->assign(array(
         'TITLE_P' => $base->getLang('DATA OPERASI'),
         'TITLE'=> $base->getLang('FORM OPERASI'),
         'HCID'=> $base->getLang('Kelas'),
         'TARIF_KAMAR'=> $base->getLang('Tarif Kamar'),
         'TARIF_DOKTER'=> $base->getLang('Tarif Dokter Bedah'),
         'TARIF_DOKTER_ANAS'=> $base->getLang('Tarif Dokter Anasthesi'),
         'JENIS_OPERASI'=> $base->getLang('Jenis Operasi'),
         'KAT_OPERASI'=> $base->getLang('Kategori Operasi'),
         'EDIT' =>$base->getLang('Edit'),
         'SUBMIT' => $base->getLang('Simpan'),
         'DELETE' => $base->getLang('Delete'),
         'CANCEL' => $base->getLang('Batal'),
         'SID' => SID
         ));
    $tpl->assign(array(
         'VTARIF_KAMAR'=>@intval($this->get_var('tarif_kamar')),
         'VTARIF_DOKTER'=>@intval($this->get_var('tarif_dokter')),
         'VTARIF_DOKTER_ANAS'=>@intval($this->get_var('tarif_dokter_anas')),
         'URL'  =>  'operasi_update_detail',
         'EDIT' =>  '<input name="ortid" type="hidden" value="'.$ortid.'">',
         'URL_2'  =>  'operasi_detail&ortid='.$ortid
         ));

  $sql="SELECT hcid,class_name FROM hotel_class ORDER BY hcid";     
  $rs=$base->dbquery($sql);
  if ($rs->EOF)
  {
    $tpl->assign('row','');
  }
  while (!$rs->EOF)
  {
    if ($this->get_var('hcid')==$rs->fields['hcid'])
    {
      $tpl->assignDynamic('row',array(
      'SEL'=>' SELECTED'
        ));
    }
    else
    {
      $tpl->assignDynamic('row',array(
      'SEL'=>''
        ));
    }
    $tpl->assignDynamic('row',array(
      'VHCID'=>$rs->fields['hcid'],
      'HCNAME'=>$rs->fields['class_name']
    ));
    $tpl->parseConcatDynamic('row');
    $rs->MoveNext();
  }

  $sql1="SELECT orjid,nama FROM or_jenis ORDER BY orjid";     
  $rs=$base->dbquery($sql1);
  if ($rs->EOF)
  {
    $tpl->assign('row1','');
  }
  while (!$rs->EOF)
  {
    if ($this->get_var('orjid')==$rs->fields['orjid'])
    {
      $tpl->assignDynamic('row1',array(
      'SEL1'=>' SELECTED'
        ));
    }
    else
    {
      $tpl->assignDynamic('row1',array(
      'SEL1'=>''
        ));
    }
    $tpl->assignDynamic('row1',array(
      'VORJID'=>$rs->fields['orjid'],
      'ORNAME'=>$rs->fields['nama']
    ));
    $tpl->parseConcatDynamic('row1');
    $rs->MoveNext();
  }

  $sql2="SELECT orkid,kategori FROM or_kategori ORDER BY orkid";      
  $rs=$base->dbquery($sql2);
  if ($rs->EOF)
  {
    $tpl->assign('row2','');
  }
  while (!$rs->EOF)
  {
    if ($this->get_var('orkid')==$rs->fields['orkid'])
    {
      $tpl->assignDynamic('row2',array(
      'SEL2'=>' SELECTED'
        ));
    }
    else
    {
      $tpl->assignDynamic('row2',array(
      'SEL2'=>''
        ));
    }
    $tpl->assignDynamic('row2',array(
      'VORKID'=>$rs->fields['orkid'],
      'KATEGORI'=>$rs->fields['kategori']
    ));
    $tpl->parseConcatDynamic('row2');
    $rs->MoveNext();
  }
      if ($this->page_msg != "")
      {

        $tpl->assign('ERRORMSG', $this->page_msg);
      }
      else
      {
        $tpl->assign('ERRORMSG', '');
      }
  $this->tpl = $tpl;
  }/*}}}*/

  function sub_operasi_update_detail($base)/*{{{*/
  {
  $ortid=$this->get_var('ortid');
  $tarif_kamar=$this->get_var('tarif_kamar');
  $tarif_dokter=$this->get_var('tarif_dokter');
  $tarif_dokter_anas=$this->get_var('tarif_dokter_anas');
  $hcid=$this->get_var('hcid');
  $orjid=$this->get_var('orjid');
  $orkid=$this->get_var('orkid');

  $sql="UPDATE or_tarif SET hcid='{$hcid}',tarif_kamar='{$tarif_kamar}',tarif_dokter='{$tarif_dokter}',tarif_anastesi='{$tarif_dokter_anas}',orjid='{$orjid}',orkid='{$orkid}' WHERE ortid=$ortid";
  $rs=$base->dbquery($sql);

  $this->sub_operasi_detail($base);
  }/*}}}*/

  function sub_operasi_room($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_room_list.html');
    $tpl->defineDynamicBlock('room');

    $tpl->assign(array(
         'LIST' => $base->getLang('LIST KAMAR OPERASI'),
         'ROOM_NAME'=> $base->getLang('Nama Kamar'),
         'ROOM_LOCATION'=> $base->getLang('Lokasi Kamar'),
         'SID'=>SID,
         'NO' => $base->getLang('NO')
         ));

    $sql = "select * from or_room order by orrid";
    $rs  = $base->dbquery($sql);
    
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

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

    if($rs->EOF) $tpl->assign('room','');
    
    $num=(@intval($this->Q['row']))*15;
    $no = '1';
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('room',array(
                'VNO' =>$no+$num,
                'VORRID' =>$rs->fields['orrid'],
                'VROOM_NAME'=>$rs->fields['room_name'],
                'VROOM_LOCATION'=>$rs->fields['room_location']
                ));
      $tpl->parseConcatDynamic('room');
      $rs->moveNext();
      $no++;
    }
    $this->tpl = $tpl;
  }/*}}}*/

/* ------------------- Operasi  list ------------------------- */
  /*list data operasi*/
  function sub_operasi_list($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_list.html');
    $tpl->defineDynamicBlock('row');
    $orkid = @intval($this->get_var('orkid'));

    $sql1 = "SELECT kategori,orkid FROM or_kategori ORDER BY orkid";
    $rs1  = $base->dbQuery($sql1);
    $vorkid =  $rs1->getMenu2('orkid',$orkid,true,false,0, 'onchange="this.form.submit();" class="textbox"');

    $tpl->assign(array(
         'TITLE_P' => $base->getLang('DATA OPERASI'),
         'LIST'=> $base->getLang('LIST TARIF OPERASI'),
         'VORKID'=> $vorkid,
         'HCID'=> $base->getLang('Kelas'),
         'TARIF_KAMAR'=> $base->getLang('Tarif Kamar'),
         'TARIF_DOKTER'=> $base->getLang('Tarif Dokter Bedah'),
         'TARIF_ANAS'=> $base->getLang('Tarif Dokter Anasthesi'),
         'JENIS_OPERASI'=> $base->getLang('Jenis Operasi'),
         'KATEGORI'=> $base->getLang('Kategori Operasi'),
         'SID'=>SID
         ));

    $sql = "SELECT a.*,b.class_name,c.*,d.kategori 
        FROM or_tarif a,hotel_class b,or_jenis c,or_kategori d 
        WHERE (a.hcid=b.hcid AND a.orjid=c.orjid AND a.orkid=d.orkid and d.orkid='$orkid') ORDER BY orkid,hcid,tarif_kamar";
        
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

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
    
    $kosong = ($orkid != '0')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='5'><center><font color='#6A6A6A'>Tidak ada data !</font></center></td></tr>": "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='5'><center><font color='red'>Pilih Kategori Operasi !</font></center></td></tr>";
    if ($rs->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    
    while (!$rs->EOF)
    { 
      $tpl->assign('KOSONG' ,'');
      $tpl->assignDynamic('row',array(
                    'VORTID' => $rs->fields['ortid'],
                    'VKELAS' => $rs->fields['class_name'],
                    'VTARIF_KAMAR' =>$rs->fields['tarif_kamar'],
                    'VTARIF_DOKTER' =>$rs->fields['tarif_dokter'],
                    'VTARIF_ANAS' =>$rs->fields['tarif_anastesi'],
                    'VJENIS_OPERASI' =>$rs->fields['nama'],
                    'VKATEGORI' => "<a href='?mod=operasi_detail&ortid={$rs->fields['ortid']}'&".SID.">{$rs->fields['kategori']}</a>"
                    ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

/* --------------- Operasi assign room --------------- */

  /* Add Room Operasi*/
  function sub_operasi_assign_room($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_assign_room.html');
    $orrid = @intval($this->get_var('orrid'));
    $sql = "select * from or_room where orrid = '$orrid'";
    $rs  = $base->dbquery($sql);
    if($rs->EOF)
    {
      $tpl->assign(array(
          'VROOM_NAME' => '',
          'DEL'=> '',
          'VACT' => '',
          'VORRID' =>'',
          'SUBMIT' => "<input name=\"kirim\" type=\"submit\" id=\"kirim\" class=\"buttons\" value=\"Submit\">",
          'VROOM_LOCATION' => ''
          ));
    }else{
      $tpl->assign(array(
          'DEL'=>"<input type=\"button\" class=\"buttons\" name=\"button\" value=\"Delete\" onClick=\"window.location='?mod=operasi_register_room&orrid={VORRID}&act=del&{SID}'\">&nbsp;",
          'VACT' => 'edit',
          'VORRID' =>$orrid,
          'SUBMIT' => "<input name=\"kirim\" type=\"submit\" id=\"kirim\" class=\"buttons\" value=\"Edit\">",
          'VROOM_NAME' => $rs->fields['room_name'],
          'VROOM_LOCATION' =>  $rs->fields['room_location']
          ));
    }

    $tpl->assign(array(
         'TITLE_P' => $base->getLang('KAMAR OPERASI'),
         'TITLE'=> $base->getLang('FORM KAMAR OPERASI'),
         'ROOM_NAME'=> $base->getLang('Nama Kamar'),
         'ROOM_LOCATION'=> $base->getLang('Lokasi Kamar'),
         'URL'  =>  "operasi_register_room&".SID,
         'URL_2'  =>  'operasi_room',
         'SID'=>SID,
         'CANCEL' => $base->getLang('Batal')
         ));
    
      if ($this->page_msg != "")
      {
        $tpl->assign('ERRORMSG', $this->page_msg);
      }
      else
      {
        $tpl->assign('ERRORMSG', '');
      }
    $this->tpl =& $tpl ;
  }/*}}}*/

  function sub_operasi_register_room($base)/*{{{*/
  {
    $orrid = @intval($this->get_var('orrid'));
    $act  = $this->get_var('act');
    $record['room_name'] = $this->get_var('room_name');
    $record['room_location'] = $this->get_var('room_location');
    
    if($orrid =='' ) //add room
    {
      $sql = "SELECT * FROM or_room";
      $rs = $base->dbquery($sql);
      $sql_add = $base->db->getInsertSQL($rs,$record);
      $rs = $base ->dbQuery($sql_add);  
    }elseif($orrid != '' && $act == 'edit'){
      $sql = "SELECT * FROM or_room where orrid='$orrid'";
      $rs = $base->dbquery($sql);
      $sql_edit = $base->db->getUpdateSQL($rs,$record);
      $rs = $base ->dbQuery($sql_edit);
    }elseif($orrid != '0' && $act == 'del'){
      $sql_del = "DELETE from or_room where orrid='$orrid'";
      $base->dbquery($sql_del);
      return $this->sub_operasi_room($base);
    }

    if($rs == false)
    {
      $this->page_msg = $base->getLang('Ada Kesalahan .. !') . $base->db->errormsg();
      die("<script language='javascript'>window.location.replace('?mod=operasi_assign_room&orrid=".$locid."&".SID."');</script>");
    }
      return $this->sub_operasi_room($base);
  }/*}}}*/

    function sub_operasi_type_penggunaan($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_tipe_penggunaan.html');
    $tpl->defineDynamicBlock('row');

    $tpl->assign(array(
      'TITLE'=>$base->getLang('Tipe Penggunaan Operasi'),
      'NO'=>$base->getLang('NO'),
      'TIPEOR'=>$base->getLang('Tipe Penggunaan Operasi'),
      'PersenTarif'=>$base->getLang('Persen Tarif'),
      'OPERATOR'=>$base->getLang('Operator'),
      'ANAS'=>$base->getLang('Anastesi'),
      'RES'=>$base->getLang('Resusitator'),
      'TAMBAH'=>$base->getLang('Tambahan'),
      'ALAT'=>$base->getLang('Alat'),
      'RUANGAN'=>$base->getLang('Ruangan'),
      'TAMBAH'=>$base->getLang('Tambah'),
    ));

    $sql = "SELECT a.*, (CASE WHEN a.fgid IS NULL THEN 'ALL' ELSE b.fgname END) as fgname,
           (CASE WHEN a.ifirm_id IS NULL THEN 'ALL' ELSE c.ifirm_name END) as penjamin
    FROM use_type a
    LEFT JOIN firm_group b ON a.fgid = b.fgid
    LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
    ORDER BY utid";

    $rs = $base->dbquery($sql);
    $i=1;

    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
        'VNO'     =>$i++,
        'UTID'    =>  $rs->fields['utid'],
        'VTIPEOR' =>  $rs->fields['utname'],
        'VTARIF'  =>  round($rs->fields['persentase_tarif'],0).' %',
        'VOP'   => ($rs->fields['use_operator']=='t')? '<img src="images/icon/approved.gif">' : '',
        'VANAS'   => ($rs->fields['use_anastesi']=='t')? '<img src="images/icon/approved.gif">' : '',
        'VRES'    => ($rs->fields['use_resusitator']=='t')? '<img src="images/icon/approved.gif">' : '',
        'VTAMBAH' => ($rs->fields['use_tambahan']=='t')? '<img src="images/icon/approved.gif">' : '',
        'VALAT'   => ($rs->fields['use_alat']=='t')? '<img src="images/icon/approved.gif">' : '',
        'VRUANG'  => ($rs->fields['use_ruangan']=='t')? '<img src="images/icon/approved.gif">' : '',
        'Edit'    =>  " Edit ",
        'VFGNAME' =>  $rs->fields['fgname'],
        'VPENJAMIN' => $rs->fields['penjamin'],
        'vpersen_operator'  => $rs->fields['persentase_operator']*1,
        'vpersen_anastesi'  => $rs->fields['persentase_anastesi']*1,
        'vpersen_resusitator'  => $rs->fields['persentase_resusitator']*1,
        'vpersen_tambahan'  => $rs->fields['persentase_tambahan']*1,
        'vpersen_alat'  => $rs->fields['persentase_alat']*1,
        'vpersen_ruangan'  => $rs->fields['persentase_ruangan']*1,
        'SID'   =>  MYSID,
      ));

      $tpl->parseConcatDynamic('row');

      $rs->movenext();
    }

    $this->tpl =& $tpl ;
  }/*}}}*/

  
  function sub_operasi_type_penggunaan_edit($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_tipe_penggunaan_edit.html');
    $utid = $this->get_var('utid');   
        
    $act = $this->get_var('act');   
    
    $tpl->assign(array(
      'TITLE'   =>$base->getLang('Edit Tipe Penggunaan Operasi'),
      'UTID'    =>$utid,
      'TIPEOR'  =>$base->getLang('Tipe Penggunaan Operasi'),
      'Persentase'=>$base->getLang('Persentase'),
      'Operator'  =>$base->getLang('Operator'),
      'Anas'    =>$base->getLang('Anastesi'),
      'Res'   =>$base->getLang('Resusitator'),
      'Tambahan'  =>$base->getLang('Tambahan'),
      'Alat'    =>$base->getLang('Alat'),
      'Ruangan' =>$base->getLang('Ruangan'),
      'BATAL'   =>$base->getLang('Batal'),
      'SIMPAN'  =>$base->getLang('Simpan'),
      'HAPUS'   =>$base->getLang('Hapus'),
      'SID'   => MYSID,
    ));
    
    if($act=='tambah')
    {

      $fgid = '';
      $ifirm_id = '';

      $tpl->assign(array(
        'UTID'      => '',
        'UTNAME'    => '',
        'VPERSEN'   => 0,
        'CHKOP'     => 'checked="checked"',
        'CHKANAS'   => 'checked="checked"',
        'CHKALAT'   => 'checked="checked"',
        'CHKRUANG'    => 'checked="checked"',
        'CHKRES'    => 'checked="checked"',
        'CHKTAMBAHAN' => 'checked="checked"',
        'VACT'      => 'tambah',
        'VDISPHAPUS'  => 'none',
        'vpersen_operator'  => 0,
        'vpersen_anastesi'  => 0,
        'vpersen_ruangan' => 0,
        'vpersen_alat'  => 0,
        'vpersen_resusitator' => 0,
        'vpersen_tambahan'  => 0,
      ));   
    }
    else
    {     
      $sql = "SELECT * FROM use_type WHERE utid = ".$utid;

      $rs = $base->dbquery($sql);   
      
      $fgid = $rs->fields['fgid'];
      $ifirm_id = $rs->fields['ifirm_id'];

      $tpl->assign(array(
        'UTID'    =>$rs->fields['utid'],
        'UTNAME'  =>$rs->fields['utname'],
        'VPERSEN' => round($rs->fields['persentase_tarif'],0),
        'CHKOP'   => ($rs->fields['use_operator']=='t') ? 'checked="checked"' : '',
        'CHKANAS' => ($rs->fields['use_anastesi']=='t') ? 'checked="checked"' : '',
        'CHKALAT' => ($rs->fields['use_alat']=='t') ? 'checked="checked"' : '',
        'CHKRUANG'  => ($rs->fields['use_ruangan']=='t') ? 'checked="checked"' : '',
        'CHKRES'  => ($rs->fields['use_resusitator']=='t') ? 'checked="checked"' : '',
        'CHKTAMBAHAN'=> ($rs->fields['use_tambahan']=='t') ? 'checked="checked"' : '',
        'vpersen_operator'  => round($rs->fields['persentase_operator'],0),
        'vpersen_anastesi'  => round($rs->fields['persentase_anastesi'],0),
        'vpersen_ruangan' => round($rs->fields['persentase_ruangan'],0),
        'vpersen_alat'  => round($rs->fields['persentase_alat'],0),
        'vpersen_resusitator' => round($rs->fields['persentase_resusitator'],0),
        'vpersen_tambahan'  => round($rs->fields['persentase_tambahan'],0),
        'VACT'    => 'edit',
        'VDISPHAPUS'=> '',
      ));   
    } 

    $sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgname";
    $rs2  = $base->dbQuery($sql2);
    $cbfirm =  $rs2->getMenu2('fgid',$fgid,true,false,0, ' onchange="this.form.submit();" class="textbox"');

    $addSQL = '';
    if($fgid){
      $addSQL .= " AND a.fgid = ".$fgid."";
    }

    $res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
										FROM insurance_firm a,firm_type b 
										WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid AND a.status_aktif = 't'
												AND a.end_date >= now()  $addSQL
										ORDER BY LOWER(a.ifirm_name)");
		$cmbpenjamin = $res_firm1->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'id="ifirm_id"');
    
    $tpl->assign(array(
      'VFIRM' => $cbfirm,
      'VPENJAMIN' => $cmbpenjamin
    ));   

    $this->tpl =& $tpl ;
  }/*}}}*/
  
  function sub_operasi_type_penggunaan_act($base)/*{{{*/
  { 
    // $base->db->debug = true;
    
    $act = $this->get_var('act');     
    $utid = $this->get_var('utid');   
    $utname = $this->get_var('utname');   
    $fgid = $this->get_var('fgid', NULL);
    $ifirm_id = $this->get_var('ifirm_id', NULL);
    $persentase_tarif = $this->get_var('persentase',0);   
        $persentase_operator = $this->get_var('persentase_operator',0);
        $persentase_anastesi = $this->get_var('persentase_anastesi',0);
        $persentase_resusitator = $this->get_var('persentase_resusitator',0);
        $persentase_tambahan = $this->get_var('persentase_tambahan',0);
        $persentase_alat = $this->get_var('persentase_alat',0);
        $persentase_ruangan = $this->get_var('persentase_ruangan',0);
    
    $use_operator   = ($this->get_var('use_operator') == 'on') ? 't' : 'f';
    $use_anastesi   = ($this->get_var('use_anastesi') == 'on') ? 't' : 'f';
    $use_alat   = ($this->get_var('use_alat') == 'on') ? 't' : 'f';
    $use_ruangan  = ($this->get_var('use_ruangan') == 'on') ? 't' : 'f';
    $use_resusitator= ($this->get_var('use_resusitator') == 'on') ? 't' : 'f';
    $use_tambahan   = ($this->get_var('use_tambahan') == 'on') ? 't' : 'f';
    
        $persentase_operator = ($use_operator=='t') ? $persentase_operator : 0;
        $persentase_anastesi = ($use_anastesi=='t') ? $persentase_anastesi : 0;
        $persentase_resusitator = ($use_resusitator=='t') ? $persentase_resusitator : 0;
        $persentase_tambahan = ($use_tambahan=='t') ? $persentase_tambahan : 0;
        $persentase_alat = ($use_alat=='t') ? $persentase_alat : 0;
        $persentase_ruangan = ($use_ruangan=='t') ? $persentase_ruangan : 0;

	$ifirm_val = $ifirm_id == '' ? "NULL" : $ifirm_id;

    if($act=='edit')
    {
      $sql = "UPDATE use_type
          SET utname = '".$utname."',
            fgid = '".$fgid."',
            ifirm_id = ".$ifirm_val.",
            persentase_tarif = ".$persentase_tarif.",
            use_operator = '".$use_operator."',
            use_anastesi = '".$use_anastesi."',
            use_resusitator = '".$use_resusitator."',
            use_tambahan = '".$use_tambahan."',
            use_alat = '".$use_alat."',
            use_ruangan = '".$use_ruangan."',
      persentase_operator=".$persentase_operator.",
      persentase_anastesi=".$persentase_anastesi.",
      persentase_resusitator=".$persentase_resusitator.",
      persentase_tambahan=".$persentase_tambahan.",
      persentase_alat=".$persentase_alat.",
      persentase_ruangan=".$persentase_ruangan."
          WHERE utid = ".$utid;
    }
    elseif($act=='tambah')
    {
      $sql = "INSERT INTO use_type (utname, fgid, ifirm_id, persentase_tarif, use_operator, use_anastesi , use_resusitator, use_tambahan, use_alat, use_ruangan, persentase_operator, persentase_anastesi, persentase_resusitator, persentase_tambahan, persentase_alat, persentase_ruangan) 
                VALUES ('".$utname."', '".$fgid."', ".$ifirm_val.",".$persentase_tarif.",'".$use_operator."','".$use_anastesi."','".$use_resusitator."','".$use_tambahan."','".$use_alat."','".$use_ruangan."', $persentase_operator, $persentase_anastesi, $persentase_resusitator, $persentase_tambahan, $persentase_alat, $persentase_ruangan)";
    }
    
    $ok = $base->dbquery($sql);
    
    if($base->db->debug == true) die('DEBUG');
              
    if($ok)
      die("<script language='javascript'>alert('Data berhasil disimpan.');window.location.replace('?mod=operasi_jenis&cmd=operasi_type_penggunaan&".MYSID."');</script>");
    else
      die("<script language='javascript'>alert('Data GAGAL disimpan.');window.location.replace('?mod=operasi_jenis&cmd=operasi_type_penggunaan&".MYSID."');</script>");
  }/*}}}*/
  
/*---------------------------------OPERASI TIPE--------------------------*/
  function sub_operasi_type($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_tipe.html');
    $tpl->defineDynamicBlock('row');
    
    $tpl->assign(array(
      'TITLE'=>$base->getLang('Tipe Operasi'),
      'NO'=>$base->getLang('NO'),
      'TIPEOR'=>$base->getLang('Tipe Operasi'),
      'TAMBAH'=>$base->getLang('Tambah'),
    ));
    
    $sql = "SELECT * FROM or_type ORDER BY urutan";
    
    $rs = $base->dbquery($sql);
    $i=1;
    
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
        //'VNO'     =>$i++,
        'VNO'     =>  $rs->fields['urutan'],
        'OTID'    =>  $rs->fields['otid'],
        'VTIPEOR' =>  $rs->fields['ortype_name'],
        'Edit'    =>  " Edit ",
        'SID'   =>  MYSID,
      ));

      $tpl->parseConcatDynamic('row');
      
      $rs->movenext();
    }
    
    $this->tpl =& $tpl ;
  }/*}}}*/
  
/*---------------------------------OPERASI TIPE--------------------------*/
  function sub_operasi_type_edit($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_tipe_edit.html');
    $otid = $this->get_var('otid');   
        
    $act = $this->get_var('act');   
    
    $tpl->assign(array(
      'TITLE'   =>$base->getLang('Edit Tipe Operasi'),
      'OTID'    =>$otid,
      'TIPEOR'  =>$base->getLang('Tipe Operasi'),
      'Urutan'  =>$base->getLang('Urutan'),
      'BATAL'   =>$base->getLang('Batal'),
      'SIMPAN'  =>$base->getLang('Simpan'),
      'HAPUS'   =>$base->getLang('Hapus'),
      'SID'   => MYSID,
    ));
    
    if($act=='tambah')
    {
      $tpl->assign(array(
        'VTIPEOR' => '',
        'VURUTAN' => $base->dbgetone("SELECT COALESCE(MAX(urutan),0) + 1 FROM or_type"),
        'VACT'  => 'tambah',
        'VDISPHAPUS'=> 'none',
      ));   
    }
    else
    {     
      $sql = "SELECT * FROM or_type WHERE otid = ".$otid;
      
      $rs = $base->dbquery($sql);   
      
      $tpl->assign(array(
        'VTIPEOR' =>$rs->fields['ortype_name'],
        'VURUTAN' =>$rs->fields['urutan'],
        'VACT'    => 'edit',
        'VDISPHAPUS'=> '',
      ));   
    } 
      
    $this->tpl =& $tpl ;
  }/*}}}*/
  
  function sub_operasi_type_act($base)/*{{{*/
  { 
    $act = $this->get_var('act');     
    $otid = $this->get_var('otid');   
    $tipeor = $this->get_var('tipeor');   
    $urutan = $this->get_var('urutan','null');    
    
    if($act=='edit')
    {
      $sql = "UPDATE or_type
          SET ortype_name = '".$tipeor."',
            urutan = ".$urutan."
          WHERE otid = ".$otid;
      $ok = $base->dbquery($sql);
    }
    elseif($act=='tambah')
    {
      $sql = "INSERT INTO or_type (ortype_name,urutan) VALUES ('".$tipeor."',".$urutan.")";
      $ok = $base->dbquery($sql);
    }
    elseif($act=='hapus')
    {
      $otid = $this->get_var('otid');   
      
      $cek = $base->dbgetone("SELECT count(ooid) FROM or_order WHERE or_type = ".$otid);    
      
      if($cek > 0)
      {
        die("<script language='javascript'>alert('Data tidak bisa dihapus karena sudah pernah melakukan order.');window.location.replace('?mod=operasi_jenis&cmd=operasi_type&{SID}');</script>");
      }
      else
      {
        $sql = "DELETE FROM or_type WHERE otid = ".$otid;
        $ok = $base->dbquery($sql);
      } 
    }
    
    if($act=='hapus')
      $ket = 'hapus';
    else
      $ket = 'simpan';
            
    if($ok)
      die("<script language='javascript'>alert('Data berhasil di".$ket.".');window.location.replace('?mod=operasi_jenis&cmd=operasi_type&{SID}');</script>");
    else
      die("<script language='javascript'>alert('Data GAGAL di".$ket.".');window.location.replace('?mod=operasi_jenis&cmd=operasi_type&{SID}');</script>");
  }/*}}}*/
  
/*---------------------------------OPERASI TINDAKAN--------------------------*/
  function sub_operasi_tindakan($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('operasi_tindakan.html');
    $otdkid=@intval($this->get_var('otdkid'));
    $orjid=$this->get_var('orjid');
    $orkid=$this->get_var('orkid');
    $gmtid_operasi=$this->get_var('gmtid_operasi');
    $gmtid_anasthesi=$this->get_var('gmtid_anasthesi');
    $gmtid_kamar=$this->get_var('gmtid_kamar');
    $nm_tindakan=$this->get_var('nm_tindakan');
    $act=$this->get_var('act');
    $url="window.location.replace('?mod=operasi&".MYSID."');";
    
    if($act=='edit')
    {
	    $check_used = $base->dbQuery("SELECT otdkid FROM or_order_tdk WHERE otdkid = '{$otdkid}' UNION SELECT otdkid FROM or_order_rencana_tdk WHERE otdkid = '{$otdkid}'");
      if($check_used->EOF) {
        $disable_edit = "0";
      } else {
        $disable_edit = "1";
      }
      $tpl->assign('DISABLE_EDIT', $disable_edit);

      $disabled = "disabled";
      $readonly="readonly='readonly'";
      $readonly_select = 'onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;"';
      $sql="SELECT * FROM or_tindakan WHERE otdkid=$otdkid";
      $rs=$base->dbquery($sql);
      $tpl->assign(array('KMN'=>$act,
          'OTDKID'=>$rs->fields['otdkid'],
          //'VNM_TINDAKAN_TAGIH'=>$rs->fields['billname'],
          ));
      $gmtid_anasthesi=$rs->fields['gmtid_anasthesi'];
      $gmtid_kamar=$rs->fields['gmtid_kamar'];
      $gmtid_operasi=$rs->fields['gmtid_operasi'];
      $orjid=$rs->fields['orjid'];
      $orkid=$rs->fields['orkid'];
      $nm_tindakan=$rs->fields['tdkname'];
      $nm_tindakan_tagih=$rs->fields['billname'];
      $is_gross_net=$rs->fields['is_gross_net']; //NEW REY GROSS OK
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
      $is_pacs=$rs->fields['is_pacs'];
      $is_ekspertise=$rs->fields['is_ekspertise'];
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
      $service_code = $rs->fields['service_code'];
      $service_code_ass_dr = $rs->fields['service_code_ass_dr'];
      $service_code_anes = $rs->fields['service_code_anes'];
      $service_code_ass_anes = $rs->fields['service_code_ass_anes'];
      $service_code_resu = $rs->fields['service_code_resu'];
      $service_code_alat = $rs->fields['service_code_alat'];
      $service_code_rr = $rs->fields['service_code_rr'];
      
      $nm_dr_1 = $rs->fields['nama_dokter_1'];
      $nm_dr_2 = $rs->fields['nama_dokter_2'];
      $nm_dr_3 = $rs->fields['nama_dokter_3'];
      $nm_dr_4 = $rs->fields['nama_dokter_4'];
      $nm_dr_5 = $rs->fields['nama_dokter_5'];
    
      $url="window.location.replace('?mod=list_tindakan&orkid=$orkid&orjid=$orjid&nm_tindakan=$nm_tindakan&".SID."');";

      $icd9 = $this->_showDetailIcd9_Mst ($base, $tpl, $otdkid, 9);
    } else if ($act=="add") {
      $disabled = $readonly = "";
      $tpl->assign('OTDKID','');
    }
    
    $tpl->defineDynamicBlock(array('row1','row2','class','class_doctor_pembantu','class_doctor_anas','class_doctor_anas_pembantu'));
    $tpl->assign(array(
      'TITLE'=>$base->getLang('Assign Tindakan Operasi'),
      'TITLE_P'=>$base->getLang('Data Tindakan Operasi'),
      'KAT_OPERASI'=>$base->getLang('Kategori Operasi'),
      'JENIS_OPERASI'=>$base->getLang('Jenis Operasi'),
      'NAMA_TINDAKAN'=>$base->getLang('Nama Tindakan Operasi'),
      'NAMA_TINDAKAN_TAGIH'=>$base->getLang('Nama Tindakan Operasi (di Tagihan )'),
      
      'DOKTER TAMBAHAN' => $base->getLang('DOKTER TAMBAHAN'),
      
      'NAMA_DR1_TAGIH'=>$base->getLang('Nama Dokter 1 Operasi'),
      'NAMA_DR2_TAGIH'=>$base->getLang('Nama Dokter 2 Operasi'),
      'NAMA_DR3_TAGIH'=>$base->getLang('Nama Dokter 3 Operasi'),
      'NAMA_DR4_TAGIH'=>$base->getLang('Nama Dokter 4 Operasi'),
      'NAMA_DR5_TAGIH'=>$base->getLang('Nama Dokter 5 Operasi'),

      'is_gross_net' => $is_gross_net == 't' || $is_gross_net == '' ? 'checked' : '', //NEW REY GROSS OK // NEW OGE 26.08.2020 JPR: DEFAULT CHECKED
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
      'is_pacs' => $is_pacs == 't' ? 'checked' : '',
      'is_ekspertise' => $is_ekspertise == 't' ? 'checked' : '',
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

      'VNM_DR1_TAGIH' => $nm_dr_1,
      'VNM_DR2_TAGIH' => $nm_dr_2,
      'VNM_DR3_TAGIH' => $nm_dr_3,
      'VNM_DR4_TAGIH' => $nm_dr_4,
      'VNM_DR5_TAGIH' => $nm_dr_5,
      'VSERVICECODE'  => $service_code,
      'VSERVICECODE_ASSDR'  => $service_code_ass_dr,
      'VSERVICECODE_ANES'  => $service_code_anes,
      'VSERVICECODE_ASSANES'  => $service_code_ass_anes,
      'VSERVICECODE_RESU'  => $service_code_resu,
      'VSERVICECODE_ALAT'  => $service_code_alat,
      'VSERVICECODE_RR'  => $service_code_rr,
      'ERRORMSG'=> $this->page_msg,
      'SUBMIT'=>$base->getLang('Submit'),
      'CANCEL'=>$base->getLang('Batal'),
      'TIPE_OPERASI'=> $base->getLang('Tipe Operasi'),
      'VOTID'=> $combo_tipe_ok,
      
      'READONLY'=>$readonly,
      'KMN'=>$act,
      'SID'=>MYSID,
      
      /*'CURCOA'=>$base->getLang('Kode transaksi Operasi'),
      'CURCOA_ANAS'=>$base->getLang('Kode transaksi Anastesi'),
      'KAMARCOA'=>$base->getLang('Kode transaksi Kamar Bedah'),
      'TARIF_ASKES'=>$base->getLang('Tarif ASKES'),
      'TARIF_KAMAR'=>$base->getLang('Tarif Kamar'),
      'TARIF_DOKTER'=>$base->getLang('Tarif Dokter Bedah'),
      'TARIF_DOKTER_2'=>$base->getLang('Tarif Dokter Bedah Pembantu'),
      'TARIF_DOKTER_ANAS'=>$base->getLang('Tarif Dokter Anastesi'),
      'TARIF_DOKTER_ANAS_2'=>$base->getLang('Tarif Dokter Anastesi Pembantu'),
        'SHARE_OPERATOR'  => $base->getLang('Sharing Dokter Operasi'),
      'SHARE_ANASTESI'  => $base->getLang('Sharing Dokter Anastesi'),
      'SHARE_PEMBANTU'  => $base->getLang('Sharing Dokter Pembantu'),
      'SHARE_PENATA'    => $base->getLang('Sharing Penata Anastesi'),
      'VSHARE_OPERATOR' => '100.00',
      'VSHARE_ANASTESI' => '100.00',
      'VSHARE_PEMBANTU' => '100.00',
      'VSHARE_PENATA'   => '100.00',
      'Operator_Umum'   =>$base->getlang('Operator Umum'),
      'Operator_Perusahaan'=>$base->getlang('Operator Perusahaan'),
      'Kelas'=>$base->getlang('Kelas'),
      'Kamar_Umum'=>$base->getlang('Kamar Umum'),
      'Kamar_Perusahaan'=>$base->getlang('Kamar Perusahaan'),
      'Tarif'=>$base->getlang('Tarif'),*/
    ));


    //available COA with type 'header'
    //$sql3 = "select gmtcode||' '||gmtdesc as gmtdesc,gmtid from gl_master_trans order by gmtid";
    //$rs3 = $base->dbquery($sql3);
    
    //available COA with type 'detail'
    $sql4 = "select gmtcode||' '||gmtdesc as gmtdesc,gmtid from gl_master_trans order by gmtcode";
    $rs4 = $base->dbquery($sql4);
/*  
     $sql5 = "select gmtcode||' '||gmtdesc as gmtdesc,gmtid from gl_master_trans order by gmtcode";
    $rs5 = $base->dbquery($sql5);

          $sql6 = "select gmtcode||' '||gmtdesc as gmtdesc,gmtid from gl_master_trans order by gmtcode";
    $rs6 = $base->dbquery($sql6);
*/    


    $sql_tipe = "SELECT ortype_name,otid FROM or_type order by otid";
    $rt       = $base->dbQuery($sql_tipe);
    if($otdkid !=''){
	    $otid = $base->dbgetone("SELECT otid from or_tindakan where otdkid=".$otdkid);
    }
    $combo_tipe_ok = $rt->getMenu2('otid',$otid,false,false,0,"class='textbox' id='otid'");

    $tpl->assign(array(
      'TOMBOL'=> '<input type="button" class="buttons" name="tambah2" value="Tambah Akun Baru" onClick="NewWindow(\'?mod=operasi_gl_edit_coa&gctid=4&'.SID.'\', \'myname\', \'600\', \'400\', \'auto\')">',
      'VOTID'=> $combo_tipe_ok,
/*      
      'SCURCOA' => $rs4->getMenu2('gmtid_operasi',$gmtid_operasi,true,false,0,'class="textbox"'),
      'SCURCOA_ANAS' => $rs5->getMenu2('gmtid_anasthesi',$gmtid_anasthesi,true,false,0,'class="textbox"'),
      'SKAMARCOA' => $rs6->getMenu2('gmtid_kamar',$gmtid_kamar,true,false,0,'class="textbox"'),
*/      
      'VNM_TINDAKAN'=>$this->get_var('nm_tindakan'),
      'VNM_TINDAKAN_TAGIH'=>$nm_tindakan_tagih,
      'URL'=>$url
      ));
    $tpl->assign('SCURCOA', $rs4->getMenu2('gmtid_operasi',$gmtid_operasi,false,false,0,'class="textbox"'));
    $rs4->moveFirst();
    $tpl->assign('SCURCOA_ANAS', $rs4->getMenu2('gmtid_anasthesi',$gmtid_anasthesi,false,false,0,'class="textbox"'));
    $rs4->moveFirst();
    $tpl->assign('SKAMARCOA', $rs4->getMenu2('gmtid_kamar',$gmtid_kamar,false,false,0,'class="textbox"'));
  $tarif_khusus_ask = '<a href="?mod=harga_khusus_askes&cmd=operasi_askes&otdkid='.$otdkid.'&'.MYSID.'" OnClick="NewWindow(this.href,\'operasi\',\'550\',\'500\',\'yes\');return false;"><img src="images/icon/rp.gif" alt="Lihat Harga Khusus" width="16" height="16" border="0" align="absmiddle"></a>';
  $tpl->assign('STARIF_ASKES',$tarif_khusus_ask); 
    $sqljenis="SELECT nama,orjid FROM or_jenis ORDER BY orjid";
    $rsjenis=$base->dbquery($sqljenis);
    $tpl->assign('VORJID',$rsjenis->getmenu2('orjid',$orjid,false,false,0,' '.$readonly_select.' class="textbox"'));

    /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
    // map orjid -> osjid, dipakai JS utk tampil/sembunyi checkbox PACS/Ekspertise sesuai Jenis Operasi yg dipilih
    $orjid_osjid_map = array();
    $rs_orjid_osjid = $base->dbquery("SELECT orjid, osjid FROM or_jenis");
    while (!$rs_orjid_osjid->EOF)
    {
        $orjid_osjid_map[$rs_orjid_osjid->fields['orjid']] = $rs_orjid_osjid->fields['osjid'];
        $rs_orjid_osjid->movenext();
    }
    $tpl->assign('ORJID_OSJID_MAP_JSON', json_encode($orjid_osjid_map));
    /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

    $sqlkat="SELECT kategori,orkid FROM or_kategori ORDER BY orkid";
    $rs=$base->dbquery($sqlkat);
    $tpl->assign('VORKID',$rs->getmenu2('orkid',$orkid,false,false,0,''.$readonly_select.' class="textbox"'));

    $sql_edit = "SELECT a.hcid,b.tarif_kamar,b.tarif_kamar_p,b.tarif_dokter, b.tarif_dokter_p,b.tarif_dokter2,b.tarif_anastesi,b.tarif_anastesi2 
           FROM hotel_class a LEFT JOIN or_tarif_standard b ON b.otdkid='$otdkid' and a.hcid=b.hcid
           WHERE a.is_delete = false order by a.hcid";
    $rs = $base->dbquery($sql_edit);
    //die($rs->fields['tarif_kamar'].'');
    
    while(!$rs->EOF)
    {
      $hcid = $rs->fields['hcid'];
      $tarif_kamar = ($rs->fields['tarif_kamar'] != '0' )? substr($rs->fields['tarif_kamar'],0,strlen($rs->fields['tarif_kamar'])-3) : '';
      $tarif_kamar_p = ($rs->fields['tarif_kamar_p'] != '0' )? substr($rs->fields['tarif_kamar_p'],0,strlen($rs->fields['tarif_kamar_p'])-3) : '';
      $tarif_dokter = ($rs->fields['tarif_dokter'] != '0' )? substr($rs->fields['tarif_dokter'],0,strlen($rs->fields['tarif_dokter'])-3) : '';
            $tarif_dokter_p = (int) $rs->fields['tarif_dokter_p'];
      $tarif_dokter_pembantu = ($rs->fields['tarif_dokter2'] != '0' )? substr($rs->fields['tarif_dokter2'],0,strlen($rs->fields['tarif_dokter2'])-3) : '';
      $tarif_anastesi  = ($rs->fields['tarif_anastesi'] != '0' )? substr($rs->fields['tarif_anastesi'],0,strlen($rs->fields['tarif_anasthesi'])-3) : '';
      $tarif_anastesi_pembantu  = ($rs->fields['tarif_anastesi2'] != '0' )? substr($rs->fields['tarif_anastesi2'],0,strlen($rs->fields['tarif_anasthesi2'])-3) : '';
      $tpl->assign(array(
                  'VTARIF_KAMAR'.$hcid=> $tarif_kamar,
                  'VTARIF_KAMAR_P'.$hcid=> $tarif_kamar_p,
                  'VTARIF_DOKTER'.$hcid=>$tarif_dokter,
                                    'VTARIF_DOKTER_P'.$hcid => ($tarif_dokter_p != 0) ? $tarif_dokter_p : '',
                  'VTARIF_DOKTER_PEMBANTU'.$hcid=>$tarif_dokter_pembantu,
                  'VTARIF_DOKTER_ANAS'.$hcid=>$tarif_anastesi,
                  'VTARIF_DOKTER_ANAS_PEMBANTU'.$hcid=>$tarif_anastesi_pembantu
                  ));
        $rs->movenext();
    }

  
    $sql_class = "select hcid,class_name from hotel_class WHERE is_delete = false order by hcid";
    $rs = $base->dbquery($sql_class);

    if($rs->EOF) $tpl->assign('class','');
    while(!$rs->EOF)
    { 
      for($a=0;$a<5;$a++)
      { 
        $tpl->assignDynamic('class',array(
                    'VNAME_CLASS'   =>$rs->fields['class_name'],
                    'VHCID'         =>$rs->fields['hcid'],
                    'VTARIF_KAMAR'  =>$rs->fields['hcid'],
                ));

        if($rs->fields['hcid'] != '')$tpl->parseConcatDynamic('class');
        $rs->moveNext();
      }
    }
    
    $rs = $base->dbquery($sql_class) ;

        /**
         * Skip! by Firman Wandayandi <firman@php.net>, 2004/12/01 12:08:56
         *
    if($rs->EOF) $tpl->assign('class_kamar','');
    while(!$rs->EOF)
    { 
      for($a=0;$a<5;$a++)
      { 
        $tpl->assignDynamic('class_kamar',array(
                    'VHCID' =>$rs->fields['hcid'],
                    'VTARIF_KAMAR'  =>$rs->fields['hcid'],
                    ));
        if($rs->fields['hcid'] != '')$tpl->parseConcatDynamic('class_kamar');
        $rs->moveNext();
      }
    }
        **/

        /**
         * Skip! by Firman Wandayandi <firman@php.net>, 2004/12/01 12:08:44
    $rs = $base->dbquery($sql_class);

    if($rs->EOF) $tpl->assign('class_doctor','');
    while(!$rs->EOF)
    { 
      for($a=0;$a<5;$a++)
      { 

        $tpl->assignDynamic('class_doctor',array(
                    'VHCID' =>$rs->fields['hcid'],
                    ));
        if($rs->fields['hcid'] != '')$tpl->parseConcatDynamic('class_doctor');
        $rs->moveNext();
      }
    }
        **/

    /*
    $rs = $base->dbquery($sql_class);

    if($rs->EOF) $tpl->assign('class_doctor_pembantu','');
    while(!$rs->EOF)
    { 
      for($a=0;$a<5;$a++)
      { 

        $tpl->assignDynamic('class_doctor_pembantu',array(
                    'VHCID' =>$rs->fields['hcid'],
                    ));
        if($rs->fields['hcid'] != '')$tpl->parseConcatDynamic('class_doctor_pembantu');
        $rs->moveNext();
      }
    }

    $rs = $base->dbquery($sql_class);

    if($rs->EOF) $tpl->assign('class_doctor_anas','');
    while(!$rs->EOF)
    { 
      for($a=0;$a<5;$a++)
      { 
        $tpl->assignDynamic('class_doctor_anas',array(
                    'VHCID' =>$rs->fields['hcid'],
                    ));
        if($rs->fields['hcid'] != '')$tpl->parseConcatDynamic('class_doctor_anas');
        $rs->moveNext();
      }
    }

    $rs = $base->dbquery($sql_class);

    if($rs->EOF) $tpl->assign('class_doctor_anas_pembantu','');
    while(!$rs->EOF)
    { 
      for($a=0;$a<5;$a++)
      { 
        $tpl->assignDynamic('class_doctor_anas_pembantu',array(
                    'VHCID' =>$rs->fields['hcid'],
                    ));
        if($rs->fields['hcid'] != '')$tpl->parseConcatDynamic('class_doctor_anas_pembantu');
        $rs->moveNext();
      }
    }
    */
    $tpl->assign('class_doctor_pembantu','');
    $tpl->assign('class_doctor_anas','');
    $tpl->assign('class_doctor_anas_pembantu','');

        /**
         * Add share percentage.
         * By: Firman Wandayandi <firman@php.net>, 2004/12/30 17:18:26
         */
        $sql_share = 'SELECT share_operator, share_anastesi, share_pembantu, share_penata '.
                     'FROM or_tindakan ' .
                     "WHERE otdkid = $otdkid";
        $res_share = $base->dbQuery($sql_share);

        if ($row = $res_share->fetchRow()) {
            $tpl->assign(array(
                'VSHARE_OPERATOR'  => $row['share_operator'],
                'VSHARE_ANASTESI'  => $row['share_anastesi'],
                'VSHARE_PEMBANTU'  => $row['share_pembantu'],
                'VSHARE_PENATA'    => $row['share_penata']
            ));
        } else {
            $tpl->assign(array(
                'VSHARE_OPERATOR'  => '100.00',
                'VSHARE_ANASTESI'  => '100.00',
                'VSHARE_PEMBANTU'  => '100.00',
                'VSHARE_PENATA'    => '100.00'
            ));
        }

    $this->tpl =& $tpl ;
  }/*}}}*/

  function sub_save_tindakan_operasi($base)/*{{{*/
  {
    // if($this->S['userdata']->pid == 1) $base->db->debug=true;
    $otdkid=$this->get_var('otdkid');
    $ortid=$this->get_var('ortid');
    $orjid=$this->get_var('orjid');
    $orkid=$this->get_var('orkid');
    $gmtid_operasi=$this->get_var('gmtid_operasi');
    $nm_tindakan=$this->get_var('nm_tindakan');
    $nm_tindakan_tagih=$this->get_var('nm_tindakan_tagih');
    $service_code = $this->get_var('service_code');
    $service_code_ass_dr = $this->get_var('service_code_ass_dr');
    $service_code_anes = $this->get_var('service_code_anes');
    $service_code_ass_anes = $this->get_var('service_code_ass_anes');
    $service_code_resu = $this->get_var('service_code_resu');
    $service_code_alat = $this->get_var('service_code_alat');
    $service_code_rr = $this->get_var('service_code_rr');
    $modify_id=$_SESSION['userdata']->pid;
    $create_id=$_SESSION['userdata']->pid;
    $arr_aui = $this->get_var('aui');
		$code = $this->get_var('code');
    $act=$this->get_var('act');
    $is_active=$this->get_var('is_active');
    
    if($act=='del')
    {
      //delete
      if ($is_active=='t') { 
        $is_active="f"; 
        $ketact = $base->getLang("penonaktifan tindakan");
      } else { 
        $is_active="t" ;
        $ketact = $base->getLang("pengaktifan tindakan");
      }
      
      $record_tdk['modify_id']=$_SESSION['userdata']->pid;
      $record_tdk['is_active']=$is_active;
      
      // $sql="DELETE FROM or_tindakan WHERE otdkid=$otdkid";
      // $rs=$base->dbquery($sql);
      
      $sql = "select * from or_tindakan where otdkid = '$otdkid' ";
      $rs = $base->dbquery($sql);
      $sql_tdk = $base->db->getUpdateSql($rs,$record_tdk);
      
      //$base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      //cek apabila data kosong
      if($sql_tdk !='' )$act_tdk = $base->dbquery($sql_tdk);
      if($sql_tdk =='' )  $act_tdk = true;

      //$base->kcfg['soft_error'] = false;
    }
    elseif($act=='edit')
    {
      $ketact = $base->getLang("edit tindakan");
      //Update
      //$sql="UPDATE or_tindakan SET tdkname='{$nm_tindakan}',orjid='{$orjid}',orkid='{$orkid}',coaid='{$coaid}',modify_id='{$modify_id}',modify_time=now() WHERE otdkid=$otdkid ";
      //$rs=$base->dbquery($sql);

      $otdkid =$this->get_var('otdkid') ;

      $record_tdk['orkid']=$this->P['orkid'];
      $record_tdk['orjid']=$this->P['orjid'];
      $record_tdk['tdkname']=$this->P['nm_tindakan'];
      $record_tdk['billname']=$this->P['nm_tindakan_tagih'];
      $record_tdk['is_gross_net']= $this->get_var('is_gross_net','f'); //NEW REY GROSS OK
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
      $record_tdk['is_pacs']= $this->get_var('is_pacs','f','string');
      $record_tdk['is_ekspertise']= $this->get_var('is_ekspertise','f','string');
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
      $record_tdk['otid']= $this->P['otid'];
      // $record_tdk['gmtid_operasi']=$this->P['gmtid_operasi'];
      // $record_tdk['gmtid_anasthesi']=$this->P['gmtid_anasthesi'];
      // $record_tdk['gmtid_kamar']=$this->P['gmtid_kamar'];
       $record_tdk['modify_id']=$_SESSION['userdata']->pid;
      $record_tdk['modify_time']='NOW()';
            // $record_tdk['share_operator'] = $this->P['share_operator'];
            // $record_tdk['share_anastesi'] = $this->P['share_anastesi'];
            // $record_tdk['share_pembantu'] = $this->P['share_pembantu'];
            // $record_tdk['share_penata'] = $this->P['share_penata'];
      
      
            $record_tdk['nama_dokter_1'] = $this->get_var('nm_dr1_tagih');
            $record_tdk['nama_dokter_2'] = $this->get_var('nm_dr2_tagih');
            $record_tdk['nama_dokter_3'] = $this->get_var('nm_dr3_tagih');
            $record_tdk['nama_dokter_4'] = $this->get_var('nm_dr4_tagih');
            $record_tdk['nama_dokter_5'] = $this->get_var('nm_dr5_tagih');
      $record_tdk['service_code']  = $service_code;
      $record_tdk['service_code_ass_dr'] = $service_code_ass_dr;
      $record_tdk['service_code_anes'] = $service_code_anes;
      $record_tdk['service_code_ass_anes'] = $service_code_ass_anes;
      $record_tdk['service_code_resu'] = $service_code_resu;
      $record_tdk['service_code_alat'] = $service_code_alat;
      $record_tdk['service_code_rr'] = $service_code_rr;
      
      //entry or_tindakan
      $sql = "select * from or_tindakan where otdkid = '$otdkid' ";
      $rs = $base->dbquery($sql);
      $sql_tdk = $base->db->getUpdateSql($rs,$record_tdk);

      //$base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      //cek apabila data kosong
      if($sql_tdk !='' )$act_tdk = $base->dbquery($sql_tdk);
      if($sql_tdk =='' )  $act_tdk = true;

      //$base->kcfg['soft_error'] = false;

    } else  { //add new
    
      $ketact = $base->getLang("tambah tindakan");
      $record_tdk['orkid']=$this->P['orkid'];
      $record_tdk['orjid']=$this->P['orjid'];
      $record_tdk['tdkname']=$this->P['nm_tindakan'];
      $record_tdk['billname']=$this->P['nm_tindakan_tagih'];
      $record_tdk['gmtid_operasi']=$this->P['gmtid_operasi'];
      $record_tdk['gmtid_anasthesi']=$this->P['gmtid_anasthesi'];
      $record_tdk['gmtid_kamar']=$this->P['gmtid_kamar'];
      $record_tdk['otid']= $this->P['otid'];
      $record_tdk['is_gross_net']= $this->get_var('is_gross_net','f'); //NEW REY GROSS OK
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
      $record_tdk['is_pacs']= $this->get_var('is_pacs','f','string');
      $record_tdk['is_ekspertise']= $this->get_var('is_ekspertise','f','string');
      /* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
      $record_tdk['create_id']=$_SESSION['userdata']->pid;
            //$record_tdk['share_operator'] = $this->P['share_operator'];
            // $record_tdk['share_anastesi'] = $this->P['share_anastesi'];
            // $record_tdk['share_pembantu'] = $this->P['share_pembantu'];
            // $record_tdk['share_penata'] = $this->P['share_penata'];
      $record_tdk['nama_dokter_1'] = $this->get_var('nm_dr1_tagih');
            $record_tdk['nama_dokter_2'] = $this->get_var('nm_dr2_tagih');
            $record_tdk['nama_dokter_3'] = $this->get_var('nm_dr3_tagih');
            $record_tdk['nama_dokter_4'] = $this->get_var('nm_dr4_tagih');
            $record_tdk['nama_dokter_5'] = $this->get_var('nm_dr5_tagih');
      $record_tdk['service_code']  = $service_code;
      $record_tdk['service_code_ass_dr'] = $service_code_ass_dr;
      $record_tdk['service_code_anes'] = $service_code_anes;
      $record_tdk['service_code_ass_anes'] = $service_code_ass_anes;
      $record_tdk['service_code_resu'] = $service_code_resu;
      $record_tdk['service_code_alat'] = $service_code_alat;
      $record_tdk['service_code_rr'] = $service_code_rr;


      //entry or_tindakan
      $sql = "select * from or_tindakan where otdkid = -1 ";
      $rs = $base->dbquery($sql);
      $sql_tdk = $base->db->getInsertSql($rs,$record_tdk);

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      $add_tdk = $base->dbquery($sql_tdk);

      
      
      if($add_tdk)
      {   
      // entry or_tarif_standard
        
          $sql = "select currval('or_tindakan_otdkid_seq')";
          $newotdkid = $base->dbGetOne($sql);
          $otdkid = $newotdkid;

          $record['otdkid'] = $newotdkid;
          $record['create_id']=$_SESSION['userdata']->pid;
          $record['modify_id']=$_SESSION['userdata']->pid;

          $sql = "select hcid from hotel_class order by hcid";
          $rs_hcid = $base->dbquery($sql);

          while(!$rs_hcid->EOF)
          {
            $hcid = $rs_hcid->fields['hcid'];
            $record['hcid']= $hcid;
            $record['tarif_kamar'] = @intval($this->P['kamar_price'][$hcid]);
            $record['tarif_kamar_p'] = @intval($this->P['kamar_price_p'][$hcid]);
            $record['tarif_dokter'] = @intval($this->P['doctor_price'][$hcid]);
            $record['tarif_dokter_p'] = (int) $this->P['doctor_price_p'][$hcid];
            $record['tarif_dokter2'] = @intval($this->P['doctor_pembantu_price'][$hcid]);
            $record['tarif_anastesi'] = @intval($this->P['doctor_anas_price'][$hcid]);
            $record['tarif_anastesi2'] = @intval($this->P['doctor_anas_pembantu_price'][$hcid]);

            $sql = "select * from or_tarif_standard where ortsid = -1";
            $rs = $base->dbquery($sql);
            $sql_tarif = $base->db->getInsertSql($rs,$record);
            $act_tdk = $base->dbquery($sql_tarif);

            if(!$act_tdk)  break;

            $rs_hcid->moveNext();
          }
      }
      
      $base->kcfg['soft_error'] = false;          

    }

			$this->_insertIcd9_Mst($base, $code, $otdkid, $arr_aui, 9);
    
    if($base->db->debug==true)
    {
      $base->db->rollBackTrans();
      die('DEBUGING.........');
    }
    
    // if($act_tdk)
    // {
      // $base->db->commitTrans();
    // }else{
      // $base->db->rollBackTrans();
      // $this->page_msg = $base->getLang('Ada kesalahan system !').$base->db->errormsg();
      // return $this->sub_operasi_tindakan($base);
    // }
    
    if($act_tdk)
    {
      
      $base->db->commitTrans();
      echo"<script language='javascript'>window.alert('".$base->getLang('Proses')." $ketact ".$base->getLang('sukses')."');window.location.replace('?mod=operasi_jenis&cmd=operasi_list_tindakan&".MYSID."');</script>";
    }
    else 
    {
      $base->db->rollbackTrans();
      echo"<script language='javascript'>window.alert('".$base->getLang('Proses')." $ketact ".$base->getLang('gagal')."');window.location.replace('?mod=operasi_jenis&cmd=operasi_list_tindakan&".MYSID."');</script>";
    }

    die ("<script language=\"javascript\">window.location.replace('?mod=operasi_jenis&cmd=operasi_list_tindakan&".MYSID."');</script>");

  }/*}}}*/

  function sub_operasi_list_tindakan($base)/*{{{*/
  {
    //if($this->S['userdata']->pid) $base->db->debug = true;
    $tpl = $base->_get_tpl('operasi_list_tindakan.html');
    $tpl->defineDynamicBlock('row');
    $orkid = @intval($this->get_var('orkid'));
    $orjid=@intval($this->get_var('orjid'));
    
    $mod = $this->get_var('mod');
    $from = $this->get_var('from','');
        $key = rtrim(strtolower($this->get_var('key','')));
        
    if($from == 'crm'){
      $from_crm = 'none';
    }else{
      $from_crm = '';
    }

    $status = $this->get_var("status", 't');
    $rst = $base->dbQuery("SELECT 'All','x' UNION ALL SELECT 'Aktif','t' UNION ALL SELECT 'Nonaktif','f'");
    $CBSTATUS =  $rst->getMenu2('status',$status,false,false,0, 'id="status" class="textbox"');

        $tpl->Assign(array(
          'CBSTATUS' => $CBSTATUS,
    'mod'    => $mod,
    'from'     => $from,
    'from_crm' => $from_crm,
        'Vkey'    => $this->get_var('key',''),
    ));
    
    $sqljns = "SELECT nama,orjid FROM or_jenis ORDER BY orjid";
    $rsjns  = $base->dbQuery($sqljns);
    $vorjid =  $rsjns->getMenu2('orjid',$orjid,true,false,0, ' class="textbox"');
    
    $sqlkat="SELECT kategori,orkid FROM or_kategori ORDER BY orkid";
    $rskat=$base->dbquery($sqlkat);
    $vorkid = $rskat->getmenu2('orkid',$orkid,true,false,0,' class="textbox"');

    $otid = $this->get_var('otid');
    $sqltipe="SELECT ortype_name,otid FROM or_type ORDER BY otid";
    $rstipe=$base->dbquery($sqltipe);
    $vtipe = $rstipe->getmenu2('otid',$otid,true,false,0,' class="textbox"');
    $tpl->assign('VTIPE_OPERASI', $vtipe);

    $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");
    $periode_id = $this->get_var('periode_id',$curr_periode_id);
    $sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id
       FROM periode_tarif ORDER BY periode_start DESC";
    $rs4  = $base->dbQuery($sql4);
    $cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id"');

$sql_cb = "select ttname,ttid from tariff_type";
    $rs_cb = $base->dbquery($sql_cb);

    $cbtipetarif = $rs_cb->getmenu2('ttid',$ttid,false,false,0,'class="textbox" id="ttid"');

		$sql_cbFG = "select fgname,fgid from firm_group ORDER BY fgid";
    $cbFG = $base->dbquery($sql_cbFG);

    $cbFirmGroup = $cbFG->getMenu2('fgid', $fgid, false, false, 0, 'class="textbox" id="fgid"');

    $tpl->assign(array(
      'CB_PERIODE' => $cmb_periode,
      'CB_TIPE' => $cbtipetarif,
      'CB_FG' => $cbFirmGroup,
			'TITLE' => $base->getLang('List Tindakan Operasi'),
			'KATEGORI' => $base->getLang('Kategori Operasi'),
			'TINDAKAN_OPERASI' => $base->getLang('Tindakan Operasi'),
			'JENIS_OPERASI' => $base->getLang('Jenis Operasi'),
			'JENIS' => $base->getLang('Jenis Operasi'),
			'VORKID' => $vorkid,
			'VORJID' => $vorjid,
			'NAMA' => $base->getLang('Nama Tindakan Operasi'),
			'Cari' => $base->getLang('Cari'),
			'ADD_OPERASI' => $base->getLang('Tambah Operasi'),
			'SID' => MYSID,
		));
        //start coding icep 21022012 
      $addSqlKey = "";
        if ($orjid!='') $addSqlOrjid = "AND a.orjid='$orjid'";
        if ($orkid!='') $addSqlOrkid = "AND a.orkid='$orkid'";
        if ($key!='') $addSqlKey .= "AND LOWER(tdkname) LIKE ('%%{$key}%%')";
        if ($otid!='') $addSqlKey .= "AND a.otid = '{$otid}' ";
        if ($status!='x') $addSqlKey .= "AND a.is_active = '{$status}' ";
    
    $sql="SELECT a.*, b.nama --, UPPER(c.ortype_name) as ortype_name
        FROM or_tindakan a, or_jenis b
        --, or_type c
        WHERE 1=1 and a.orjid=b.orjid 
        --AND c.otid = a.otid
          $addSqlOrkid  ".$addSqlOrjid." ".$addSqlKey." 
        ORDER BY tdkname"; //echo $sql;
    //end coding icep 21022012 
    
    $rs = $base->dbQuery($sql);
      
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > s)
      {
        for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
      }else{
        $tpl->assign('PREVNEXT','');
    }
    
    // $kosong = ($orjid != '0')&&($orkid != '0')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='#6A6A6A'>Tidak ada data !</font></center></td></tr>": "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='red'>".$base->getLang('Pilih Kategori dan Jenis Operasi')." !</font></center></td></tr>";
    $kosong = "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='#6A6A6A'>Tidak ada data !</font></center></td></tr>";
    if ($rs->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    
    while (!$rs->EOF)
    {
      if ($rs->fields['is_active']=='t') {
        $status = 'Nonaktif';
        $aktif="menonaktifkan";
        $img_aktif = "mark4.gif";
      } else {
        $status = 'Aktif';
        $aktif="mengaktifkan";
        $img_aktif = "mark1.gif";
      }
      if($from == 'crm'){
        // $tarifnya = '<a href="?mod=operasi_jenis_nh&cmd=operasi_tarif&nm_tindakan='.$rs->fields['tdkname'].'&orjid='.$rs->fields['orjid'].'&orkid='.$rs->fields['orkid'].'&otdkid='.$rs->fields['otdkid'].'&from='.$from.'&'.MYSID.'" onClick="popFullScreen2(this.href);return false;"><img src="images/icon/rp.gif" alt="'.$base->getLang('Edit Tarif Operasi').'!" border=0></a>';
        $tarifnya = '<a href="?mod=operasi_jenis_nh&cmd=operasi_tarif&nm_tindakan='.$rs->fields['tdkname'].'&orjid='.$rs->fields['orjid'].'&orkid='.$rs->fields['orkid'].'&otdkid='.$rs->fields['otdkid'].'&from='.$from.'&'.MYSID.'" onClick="popFullScreen2(this.href);return false;"><button class="btn btn-small btn-default">TARIF</button></a>';
        $editnya  = '';
        $deletnya = '';
      }else{
        // $tarifnya = '<a href="?mod=operasi_jenis&cmd=operasi_tarif&nm_tindakan='.$rs->fields['tdkname'].'&orjid='.$rs->fields['orjid'].'&orkid='.$rs->fields['orkid'].'&otdkid='.$rs->fields['otdkid'].'&from='.$from.'&'.MYSID.'"><img src="images/icon/rp.gif" alt="'.$base->getLang('Edit Tarif Operasi').'!" title="'.$base->getLang('Edit Tarif Operasi').'" border=0></a>';
        $tarifnya = '<a href="?mod=operasi_jenis_nh&cmd=operasi_tarif&nm_tindakan='.$rs->fields['tdkname'].'&orjid='.$rs->fields['orjid'].'&orkid='.$rs->fields['orkid'].'&otdkid='.$rs->fields['otdkid'].'&from='.$from.'&'.MYSID.'" onClick="popFullScreen2(this.href);return false;"><button class="btn btn-small btn-default">TARIF</button></a>';
        // $editnya  = '&nbsp;&nbsp;
        // <a href="?mod=operasi_jenis&cmd=operasi_tindakan&act=edit&nm_tindakan='.$rs->fields['tdkname'].'&orjid='.$rs->fields['orjid'].'&orkid='.$rs->fields['orkid'].'&otdkid='.$rs->fields['otdkid'].'&'.MYSID.'"><img src="images/icon/waiting.gif" alt="'.$base->getLang('Edit Tindakan Operasi').'" title="'.$base->getLang('Edit Tindakan Operasi').'!" border=0></a>';
        $editnya  = '&nbsp;&nbsp;
        <a href="?mod=operasi_jenis&cmd=operasi_tindakan&act=edit&nm_tindakan='.$rs->fields['tdkname'].'&orjid='.$rs->fields['orjid'].'&orkid='.$rs->fields['orkid'].'&otdkid='.$rs->fields['otdkid'].'&'.MYSID.'"><button class="btn btn-small btn-default">EDIT</button></a>';
        // $deletnya = '&nbsp;&nbsp;
        // <a href="?mod=operasi_jenis&cmd=save_tindakan_operasi&act=del&otdkid='.$rs->fields['otdkid'].'&is_active='.$rs->fields['is_active'].'&'.MYSID.'"><img src="images/'.$img_aktif.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan '.$aktif.' data tindakan operasi ini').'?\');" alt="'.$base->getLang('Aktif/Nonaktif Tindakan Operasi').'!" title="'.$base->getLang('Aktifasi Tindakan Operasi').'" border=0></a>';
        $deletnya = '&nbsp;&nbsp;
        <a href="?mod=operasi_jenis&cmd=save_tindakan_operasi&act=del&otdkid='.$rs->fields['otdkid'].'&is_active='.$rs->fields['is_active'].'&'.MYSID.'"><button class="btn btn-small btn-default">'.$status.'</button></a>';
      }

      $detailnya = '&emsp;';
      $detailnya .= '<button class="btn-action get-detail btn btn-primary btn-small" href="javascript:void(0);" title="Detail Tarif Operasi" data-get="?mod=operasi_jenis_nh&cmd=api_get_surgery_rate&nm_tindakan='.$rs->fields['tdkname'].'&orjid='.$rs->fields['orjid'].'&orkid='.$rs->fields['orkid'].'&otdkid='.$rs->fields['otdkid'].'&from='.$from.'&'.MYSID.'" style="font-size: 16px;">DETAIL TARIF</button>';

      $dp = new dateparse;
      if($rs->fields['otdkid'] !=''){
          $user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, or_tarif_standard b where a.pid=b.modify_id AND b.otdkid=".$rs->fields['otdkid']." order by b.modify_time desc LIMIT 1");
          $tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
          $history_edit = $user_edit->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
      }

      $tpl->assign('KOSONG' ,'');
      $tpl->assignDynamic('row',array(
      'VTINDAKAN_OPERASI'=>$rs->fields['tdkname'],
      'VJENIS_OPERASI'=>$rs->fields['nama'],
      // 'VTIPE_OPERASI'=>$rs->fields['ortype_name'],
      'OTDKID'=>$rs->fields['otdkid'],
      'CHECK' =>$tarifnya,
      'EDIT'  =>$editnya,
      'DELETE'=>$deletnya,
      'DETAIL'=>$detailnya,
      'VHISTORY_EDIT'   =>$user_edit->fields['modify_time'] !='' ? $history_edit : '',
      ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }
    $this->tpl =& $tpl ;
  }/*}}}*/

  function sub_operasi_tarif($base)/*{{{*/
  {
    // $base->db->debug = true;
    $tpl = $base->_get_tpl('operasi_tarif.html');
    $mod = $this->get_var('mod');
    $from = $this->get_var('from','');
    if($from == 'crm'){
      $from_crm = 'none';
      $tutup = '<input type="button" onclick="JavaScript:window.close();" value="Tutup">';
    }else{
      $tutup = '';
      $from_crm = '';
    }
        $tpl->Assign(array(
    'mod'    => $mod,
    'from'     => $from,
    'from_crm' => $from_crm,
    'TUTUP'    => $tutup,
    ));
    $tpl->defineDynamicBlock('rowdr');
    $tpl->defineDynamicBlock('rowdrtambah');
    $tpl->defineDynamicBlock('rowruang');
    
    $otdkid = $this->get_var('otdkid');
    $nm_tindakan = $this->get_var('nm_tindakan');
    $ttid = $this->get_var('ttid',1);
    $fgid = $this->get_var('fgid',1);
        
    $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
    $periode_id = $this->get_var('periode_id',$curr_periode_id);  
    $sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
       FROM periode_tarif ORDER BY periode_start DESC";
    $rs4  = $base->dbQuery($sql4);
    $cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod='.$mod.'&cmd=operasi_tarif&ttid=\'+document.getElementById(\'ttid\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&nm_tindakan='.$nm_tindakan.'&orjid=1&orkid=1&otdkid='.$otdkid.'&from='.$from.'&'.MYSID.'\')" ');   
    
    $tpl->Assign(array(
      'Periode' => $base->getLang('Periode'),
      'CMBPERIODE' => $cmb_periode,
      'PERIODE_ID' => $periode_id,
    ));
    
    $sql_cb = "select ttname,ttid from tariff_type";
    $rs_cb = $base->dbquery($sql_cb);
          
    $cbtipetarif = $rs_cb->getmenu2('ttid',$ttid,false,false,0,'class="textbox" id="ttid" onchange="window.location.replace(\'?mod='.$mod.'&cmd=operasi_tarif&ttid=\'+document.getElementById(\'ttid\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&nm_tindakan='.$nm_tindakan.'&orjid=1&orkid=1&otdkid='.$otdkid.'&from='.$from.'&'.MYSID.'\')" '); 
        
    $sql_cbFG = "select fgname,fgid from firm_group ORDER BY fgid";
    $cbFG = $base->dbquery($sql_cbFG);
    
    $cbFirmGroup = $cbFG->getMenu2('fgid', $fgid, false, false, 0, 'class="textbox" id="fgid" onChange="window.location.replace(\'?mod='.$mod.'&cmd=operasi_tarif&ttid=\'+document.getElementById(\'ttid\').value+\'&fgid=\'+this.value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&nm_tindakan='.$nm_tindakan.'&orjid=1&orkid=1&otdkid='.$otdkid.'&from='.$from.'&'.MYSID.'\')"');
    
    $rsdr =$base->dbquery("SELECT a.*, b.nama as jenis_or FROM or_tindakan a, or_jenis b WHERE a.orjid = b.orjid AND a.otdkid = ".$otdkid." ");
          
    $tpl->assign(array(
      'TITLE'       => $base->getLang('Tarif Tindakan Operasi'),
      
      'OTDKID'      => $otdkid,
      
      'JENIS_OPERASI'   => $base->getLang('Jenis Operasi'),
      'VJENIS_OPERASI'  => $rsdr->fields['jenis_or'],
      
      'NAMA_TINDAKAN'   => $base->getLang('Nama Tindakan Operasi'),
      'VNAMA_TINDAKAN'  => $nm_tindakan,
      
      'TIPE_TARIF'    => $base->getLang('Tarif Dokter'),//Tipe Tarif'),
      'VTIPE_TARIF'     => $cbtipetarif,
      
      'FIRM_GROUP'    => $base->getLang('Tarif Group Perusahaan'),
      'VFIRM_GROUP'     => $cbFirmGroup,
      
      'COSTDR'      => $base->getLang('Dokter'),
      'SALESRS'     => $base->getLang('R.S.'),
      'TOTAL'       => $base->getLang('Total'),
      
      'DOKTER'      => $base->getLang('Dokter'),
      
      'DR OPERATOR'   => $base->getLang('Dokter Operator'),
      'DR ASS OPERATOR' => $base->getLang('Ass. Dokter Operator'),
      'DR ANASTESI'   => $base->getLang('Dokter Anastesi'),
      'DR ASS ANASTESI' => $base->getLang('Ass. Dokter Anastesi'),
      'DR RESUSITASI'   => $base->getLang('Dokter Resusitasi'),
      
      'DOKTER TAMBAHAN'   => $base->getLang('Dokter Tambahan'),
            
      'Nama Kelas'    => $base->getLang('Nama Kelas'),
      // 'VNM_DR1_TAGIH'   => ($rsdr->fields['nama_dokter_1']=='') ? $base->getLang('Dokter 1') : $rsdr->fields['nama_dokter_1'],
      // 'VNM_DR2_TAGIH'   => ($rsdr->fields['nama_dokter_2']=='') ? $base->getLang('Dokter 2') : $rsdr->fields['nama_dokter_2'],
      // 'VNM_DR3_TAGIH'   => ($rsdr->fields['nama_dokter_3']=='') ? $base->getLang('Dokter 3') : $rsdr->fields['nama_dokter_3'],
      // 'VNM_DR4_TAGIH'   => ($rsdr->fields['nama_dokter_4']=='') ? $base->getLang('Dokter 4') : $rsdr->fields['nama_dokter_4'],
      // 'VNM_DR5_TAGIH'   => ($rsdr->fields['nama_dokter_5']=='') ? $base->getLang('Dokter 5') : $rsdr->fields['nama_dokter_5'],
      'VNM_DR1_TAGIH'   => $base->dbGetOne("SELECT description FROM or_dokter_configs WHERE odcid = 6"),
      'VNM_DR2_TAGIH'   => $base->dbGetOne("SELECT description FROM or_dokter_configs WHERE odcid = 7"),
      'VNM_DR3_TAGIH'   => $base->dbGetOne("SELECT description FROM or_dokter_configs WHERE odcid = 8"),
      'VNM_DR4_TAGIH'   => $base->dbGetOne("SELECT description FROM or_dokter_configs WHERE odcid = 9"),
      'VNM_DR5_TAGIH'   => $base->dbGetOne("SELECT description FROM or_dokter_configs WHERE odcid = 10"),
      
      'RUANG OPERASI'   => $base->getLang('Ruang Operasi'),
      'PEMAKAIAN ALAT'  => $base->getLang('Pemakaian Alat'),
      
      'SUBMIT'      => $base->getLang('Submit'),
      'CANCEL'      => $base->getLang('Batal'),
    ));
    
    $sql = "SELECT * , a.hcid as valhcid
        FROM hotel_class a 
            LEFT JOIN or_tarif_standard b ON a.hcid = b.hcid AND b.otdkid = ".$otdkid." AND ttid = ".$ttid." AND fgid = ".$fgid."
                  AND b.periode_id = ".$periode_id."
        WHERE a.is_delete IS NOT TRUE --AND a.hcid <> 0
        ORDER BY a.hcid";
    $rs = $base->dbquery($sql);
    #echo '<pre>'.$sql.'</pre>';
    
    while(!$rs->EOF)
    {   
    
      $sales_rs_op = $rs->fields['sales_rs'] - $rs->fields['cost_jp'] - $rs->fields['sales_bahp'] - $rs->fields['cost_other'];
      $sales_rs_anas = $rs->fields['sales_rs_anas'] - $rs->fields['cost_jp_anas'];
    
      // DOKTER UTAMA
      $tpl->assignDynamic('rowdr',array(
        'HCID'      => $rs->fields['valhcid'],
        
        'VKELAS'    => $rs->fields['class_name'],
        
        'VDROP'     => ($rs->fields['cost_dr']),
        'VRSOP'     => $sales_rs_op,
        'VJPOP'     => ($rs->fields['cost_jp']),
        'VBAHPOP'   => ($rs->fields['sales_bahp']),
        'VOTHEROP'    => ($rs->fields['cost_other']),
        'VTOTOP'    => ($rs->fields['cost_dr'] + $rs->fields['sales_rs']),
        
        'VDRASOP'   => ($rs->fields['cost_dr_ass']),
        'VRSASOP'   => ($rs->fields['sales_rs_ass']),
        'VTOTASOP'    => ($rs->fields['cost_dr_ass'] + $rs->fields['sales_rs_ass']),
        
        'VDRANAS'   => ($rs->fields['cost_dr_anas']),
        'VRSANAS'   => $sales_rs_anas,//($rs->fields['sales_rs_anas']),
        'VJPANAS'   => ($rs->fields['cost_jp_anas']),
        'VTOTANAS'    => ($rs->fields['cost_dr_anas'] + $rs->fields['sales_rs_anas']),
        
        'VDRASANAS'   => ($rs->fields['cost_dr_ass_anas']),
        'VRSASANAS'   => ($rs->fields['sales_rs_ass_anas']),
        'VTOTASANAS'  => ($rs->fields['cost_dr_ass_anas'] + $rs->fields['sales_rs_ass_anas']),
      ));
      $tpl->parseConcatDynamic('rowdr');
      
      // DOKTER TAMBAHAN
      $tpl->assignDynamic('rowdrtambah',array(
        'HCID'=>$rs->fields['valhcid'],
        'VKELAS'=>$rs->fields['class_name'],
        
        'VDR1'=>($rs->fields['cost_dr1']),
        'VRS1'=>($rs->fields['sales_rs1']),
        'VTOT1'=>($rs->fields['cost_dr1'] + $rs->fields['sales_rs1']),
        
        'VDR2'=>($rs->fields['cost_dr2']),
        'VRS2'=>($rs->fields['sales_rs2']),
        'VTOT2'=>($rs->fields['cost_dr2'] + $rs->fields['sales_rs2']),
        
        'VDR3'=>($rs->fields['cost_dr3']),
        'VRS3'=>($rs->fields['sales_rs3']),
        'VTOT3'=>($rs->fields['cost_dr3'] + $rs->fields['sales_rs3']),
        
        'VDR4'=>($rs->fields['cost_dr4']),
        'VRS4'=>($rs->fields['sales_rs4']),
        'VTOT4'=>($rs->fields['cost_dr4'] + $rs->fields['sales_rs4']),
        
        'VDR5'=>($rs->fields['cost_dr5']),
        'VRS5'=>($rs->fields['sales_rs5']),
        'VTOT5'=>($rs->fields['cost_dr5'] + $rs->fields['sales_rs5']),
        
      ));
      $tpl->parseConcatDynamic('rowdrtambah');
      
      // RUANGAN DAN ALAT     
      $tpl->assignDynamic('rowruang',array(
        'HCID'      =>$rs->fields['valhcid'],
        'VKELAS'    =>$rs->fields['class_name'],
        
        'VDRRES'    =>($rs->fields['cost_dr_res']),
        'VRSRES'    =>($rs->fields['sales_rs_res']),
        'VTOTRES'   =>($rs->fields['cost_dr_res'] + $rs->fields['sales_rs_res']),
        
        'VTOTROP'   =>($rs->fields['tarif_kamar']),
        'VTOTKSO'   =>($rs->fields['kso']),
        'VUNIT_COST_RO'   =>($rs->fields['unit_cost_ro']),
        
        'VDRALAT'   =>($rs->fields['cost_dr_alat']),
        'VRSALAT'   =>($rs->fields['sales_rs_alat']),
        'VTOTALAT'  =>($rs->fields['cost_dr_alat'] + $rs->fields['sales_rs_alat']),
        'VUNIT_COST_ALAT'   =>($rs->fields['unit_cost_alat']),
      ));
      $tpl->parseConcatDynamic('rowruang');
      
      $rs->movenext();
    }
    
    $this->tpl =& $tpl ;
  }/*}}}*/

  function sub_operasi_tarif_act($base)/*{{{*/
  {
    //$base->db->debug = true; # DEBUG 
    $otdkid=$this->get_var('otdkid');
    $ttid=$this->get_var('ttid');
    $fgid=$this->get_var('fgid');
    
    $periode_id=$this->get_var('periode_id');
    $periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
    $is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
    
    $drop   =$this->get_var('drop');
    $rsop   =$this->get_var('rsop');
    $jpop   =$this->get_var('jpop');
    $bahpop   =$this->get_var('bahpop');
    $otherop  =$this->get_var('otherop');
    
    $drasop   =$this->get_var('drasop');
    $rsasop   =$this->get_var('rsasop');
    $dranas   =$this->get_var('dranas');
    $rsanas   =$this->get_var('rsanas');
    $drasanas =$this->get_var('drasanas');
    $rsasanas =$this->get_var('rsasanas');
    $jpanas =$this->get_var('jpanas');
    $drres    =$this->get_var('drres');
    $rsres    =$this->get_var('rsres');
    
    $dr1    =$this->get_var('dr1');
    $rs1    =$this->get_var('rs1');
    $dr2    =$this->get_var('dr2');
    $rs2    =$this->get_var('rs2');
    $dr3    =$this->get_var('dr3');
    $rs3    =$this->get_var('rs3');
    $dr4    =$this->get_var('dr4');
    $rs4    =$this->get_var('rs4');
    $dr5    =$this->get_var('dr5');
    $rs5    =$this->get_var('rs5');
    
    $totrop   =$this->get_var('totrop');
    $totkso   =$this->get_var('totkso',0);
    $unit_cost_ro = $this->get_var('unit_cost_ro');
          
    $dralat   =$this->get_var('dralat');
    $rsalat   =$this->get_var('rsalat');
    $unit_cost_alat = $this->get_var('unit_cost_alat');
    
    $record = array();
    $sqlu = array();
    
    $i = 1;
    
    foreach($drop as $k => $val)
    {
      //echo $k.' '.$val.'<br>';
      $record['hcid'] = $k;
      
      $record['cost_dr']    = $val;
      $record['sales_rs']   = floatval($rsop[$k]) + floatval($jpop[$k]) + floatval($bahpop[$k]) + floatval($otherop[$k]);
      $record['cost_jp']    = $jpop[$k];
      $record['sales_bahp']   = $bahpop[$k];
      $record['cost_other']   = $otherop[$k];
      
      $record['cost_dr_ass']    = $drasop[$k];
      $record['sales_rs_ass']   = $rsasop[$k];
      $record['cost_dr_anas']   = $dranas[$k];
      $record['sales_rs_anas']  = floatval($rsanas[$k]) + floatval($jpanas[$k]);
      $record['cost_jp_anas']  = $jpanas[$k];
      $record['cost_dr_ass_anas'] = $drasanas[$k];
      $record['sales_rs_ass_anas'] = $rsasanas[$k];
      $record['cost_dr_res']    = $drres[$k];
      $record['sales_rs_res']   = $rsres[$k];
      
      $record['cost_dr1'] = $dr1[$k];
      $record['sales_rs1'] = $rs1[$k];
      $record['cost_dr2'] = $dr2[$k];
      $record['sales_rs2'] = $rs2[$k];
      $record['cost_dr3'] = $dr3[$k];
      $record['sales_rs3'] = $rs3[$k];
      $record['cost_dr4'] = $dr4[$k];
      $record['sales_rs4'] = $rs4[$k];
      $record['cost_dr5'] = $dr5[$k];
      $record['sales_rs5'] = $rs5[$k];
      
      $record['tarif_kamar'] = $totrop[$k];
      $record['kso'] = $totkso[$k];
      $record['unit_cost_ro'] = $unit_cost_ro[$k];
            
      $record['cost_dr_alat'] = $dralat[$k];
      $record['sales_rs_alat'] = $rsalat[$k];
      $record['unit_cost_alat'] = $unit_cost_alat[$k];
            
      $cek = $base->dbgetone("SELECT count(ortsid) FROM or_tarif_standard 
                  WHERE hcid = ".$k." AND ttid = ".$ttid." AND fgid = ".$fgid." AND periode_id = ".$periode_id." AND otdkid = ".$otdkid." ");
              
      if($cek > 0)
      {
	$record['modify_id']    = $this->S['userdata']->pid;
        $record['modify_time']  = 'now()';

        $sql = "SELECT * FROM or_tarif_standard 
            WHERE hcid = ".$k." AND ttid = ".$ttid." AND fgid = ".$fgid." AND periode_id = ".$periode_id." AND otdkid = ".$otdkid." ";
        $rs  = $base->dbQuery($sql);
        $sqlu[] = $base->db->getUpdateSql($rs, $record);
      }
      else
      {
        $record['ttid']       = $ttid;
        $record['fgid']       = $fgid;
        $record['otdkid']       = $otdkid;
        $record['periode_id']     = $periode_id;
        $record['periode_start']  = $periode_start;
        $record['is_active']    = $is_active;
        
        $sql = "SELECT * FROM or_tarif_standard WHERE 1=2";
        $rs  = $base->dbQuery($sql);
        $sqlu[] = $base->db->getInsertSql($rs, $record);
      }
      
      $record = array();
    }
    
    /*echo '<pre>';   
    print_r($sqlu);
    echo '</pre>';*/  
      
    $base->db->beginTrans();
    
    foreach($sqlu as $k => $sql)
    {
      if($sql != '')
      {
        $i++;
        $ok = $base->dbquery($sql);
        if(!$ok)
        {
          break;
        } 
      }
    }
        
    if($base->db->debug == true)
    {
      $base->db->rollBackTrans();
      die('DEBUGING............');
    }
    
    if($ok || $i==1)
    {
      $base->db->commitTrans();
      die('<script language="javascript">alert("Data Berhasil disimpan.");window.location.replace("?mod=operasi_jenis&cmd=operasi_list_tindakan");</script>');
    }
    else
    {
      $base->db->rollBackTrans();
      die('<script language="javascript">alert("Gagal Menyimpan Data.");window.location.replace("?mod=operasi_jenis&cmd=operasi_list_tindakan");</script>');
    }
    
  }/*}}}*/

    /*ADD C.O.A*/
  function sub_operasi_add_coa($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('poly_edit_coa.html');
    
    $gctid = $this->get_var('gctid');
    $coaid = $this->get_var('coaid');

    $sql = "SELECT * FROM gl_coa_type WHERE gctid='{$gctid}'";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Tipe C.O.A tidak ada.'));
      return;
    }

    $sql = "SELECT format_coa(coacode)||' '||coaname,coaid FROM gl_coa 
            WHERE is_summary='t' AND gctid='$gctid'";
    $rs2 = $base->dbquery($sql);
    
    $tipe = $this->get_var('is_summary');
    if ($tipe == 'f' || $tipe == '') $tipes = array('selected','');
    else $tipes = array('','selected');
    
    $tpl->Assign(array(
          'SID' => SID,
          'MSG' => $this->errmsg,
          'OPS'   => $base->getLang('Tambah C.O.A').' : ',
          'ACCTYPE' => $this->format_coa($rs->fields['gctcode']) .' '. $rs->fields['gctname'],
          'GCTID' => $gctid,
          'GCTCODE' => $this->format_coa($rs->fields['gctcode']),
          'COAID' => $coaid,
          'CMD'   => 'act_add_coa',
          'GLTIPE' => $base->getLang('Tipe di Jurnal'),
          'VGLTIPEF' => $tipes[0],
          'VGLTIPET' => $tipes[1],
          'KODE' => $base->getLang('Kode'),
          'VKODE' => $this->format_coa($this->get_var('coacode','0000000000')),
          'NAMA' => $base->getLang('Nama'),
          'VNAMA' => $this->get_var('coaname'),
          'PARENT' => $base->getLang('Gabung ke Akun'),
          'VPARENT' => $rs2->getMenu2('parent_coaid',$this->get_var('parent_coaid'),true,false,0,'class="textbox" onChange="myparse(frm);"'),
          'SUBMIT' => $base->getLang('Tambah'),
          'BATAL' => $base->getLang(' Batal ')
          ));
          
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_operasi_add_coa($base)/*{{{*/
  {
    $gctid = $this->get_var('gctid');
    $coacode = str_replace('.','',$this->get_var('coacode'));
    $coaname = $this->get_var('coaname');
    $is_summary = $this->get_var('is_summary');
    $parent_coaid = $this->get_var('parent_coaid');

    if ($gctid=='' || $coacode=='' || $coaname=='')
    {
      $this->errmsg = $base->getLang('Data input kurang lengkap.');
      return $this->sub_poly_add_coa($base);
    }
    //cek coacode yg sudah ada    
    $sql="SELECT * FROM gl_coa WHERE coacode='$coacode'";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF) //sudah ada
    {
      $this->errmsg = $base->getLang('Kode yg anda masukkan sudah ada.');
      return $this->sub_poly_add_coa($base);
    }
    $sql= "INSERT INTO gl_coa(gctid,parent_coaid,coaname,is_summary,coacode) VALUES ('{$gctid}','{$parent_coaid}','{$coaname}','{$is_summary}','{$coacode}')";
    if (!$parent_coaid)
    {
      $sql= "INSERT INTO gl_coa(gctid,coaname,is_summary,coacode) VALUES ('{$gctid}','{$coaname}','{$is_summary}','{$coacode}')";
    }   
    $rs = $base->dbquery($sql);
    if (!$rs)
    {
      $this->errmsg = $base->db->errorMsg();
      return $this->sub_operasi_add_coa($base);
    }
    
    die('<script language="javascript">window.opener.location.reload();window.close();</script>');
  }/*}}}*/

    //erik 16 juni 2010
    function sub_list_pasien_operasi($base)/*{{{*/
  {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        if($this->get_var('batal')!='')
        {
            unset($_SESSION['tambahalat1']);
            unset($_SESSION['tambahalat2']);
            unset($_SESSION['tambahalat3']);
            unset($_SESSION['tambahalat4']);
        }
        $tpl   = $base->_get_tpl('list_pasien_operasi2.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        $mod = $this->get_var('mod');
        $from = $this->get_var('from');
        $status_operasi = $this->get_var('status_operasi','-1');

        $osjid = $this->get_var('osjid',''); # myTask : penunjang lainnya
        

        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_pasien_operasi.xls');
            $tpl = $base->_get_tpl('list_pasien_operasi_xls.html');
/*
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);
	   // $tpl->assign('IFEXCEL', 'display: none;');
            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '')*/
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_pasien_operasi_prn.html');

    $d     = new dateparse;
    $ruang = $this->get_var('ruang');
    $url   = "list_pasien_operasi&view=all&ruang=".$ruang."&".MYSID;
    $url2  = "list_pasien_operasi&ruang=".$ruang."&".MYSID;
    $tplatas  =& $tpl->defineDynamicBlock('row');
    $tplbawah =& $tplatas->defineDynamicBlock('rowbantu');
    $tplbawah_anas =& $tplatas->defineDynamicBlock('rowbantu_anas');


    if($is_excel == 'yes') $tpl->assign('IFEXCEL', 'display: none;');

    
    $this->_infors($base, $tpl);
    $tpl->assign(array(
      #'TITLE'  => $base->getLang('Patient List of') ." ". strtoupper($ruang) ." ". $base->getLang('Room'),
      'TITLE'  => ($ruang == 'ok') ? $base->getLang('Daftar Pasien ' . $this->ok_title) : $base->getLang('Patient List of') ." ". strtoupper($ruang) ." ". $base->getLang('Room'),
      'NO'     => $base->getLang('No'),
      'OSJID'     => $osjid, # myTask : penunjang lainnya
      'OSJNAME'   => $osjid ? $base->dbGetOne("SELECT code FROM or_sub_jenis WHERE osjid = $osjid") : '', # myTask : penunjang lainnya
      #'TGL'    => $base->getLang('Tanggal operasi'),
      #'JAM'    => $base->getLang('Jam'),
      'TGL'    => $base->getLang('Tanggal'),
      'JAM'    => ($ruang == 'ok') ? $base->getLang(' / Jam Operasi') : $base->getLang('Jam'),
      'NM_PASIEN' => $base->getLang('Nama Pasien'),
      'NM_DOKTER' => $base->getLang('Dokter Rawat'),
      'DOK_OPERATOR' => $base->getLang('Dokter Operator'),
      'NM_DOKTER_PEMBANTU' => $base->getLang('Dokter Bedah'),
      'NM_DOKTER_PEMBANTU_ANAS' => $base->getLang('Dokter Anasthesi'),
      'NM_DANASTHESI' => $base->getLang('Dokter Anasthesi'),
      'VACT'   => '?mod=list_pasien_operasi&ruang='.$ruang.'&'.MYSID,
      // 'VMOD'  => 'list_pasien_operasi',
      'VMOD'   => $mod,
      'VRUANG' => $ruang,
      'CARI'   => $base->getLang('Cari'),
      'SUBMIT' => $base->getLang('Tampilkan Semua List Pasien Operasi'),
      'SID'    => MYSID,
      'ENTRY_BY' => $base->getLang('Petugas Ruangan'),
      'IS_KNOWN' => $base->getLang('Order Diketahui Petugas'),
      'USERV'    => $base->getLang('Petugas Kamar Operasi'),
      'TYPE_OK' => $base->getLang('Tipe '.$this->ok_title),
      'VFROM' => $from,
      'VDISP_KASIR'   => $from ? 'style="display: none;"' : '',
      'VDISP_KASIR2'  => $from ? '' : 'style="display: none;"',
    ));
      
        //erik ---
        $orrid  = $this->get_var('orrid');

        # myTask : penunjang lainnya
        if ( $osjid  )
        {
          $addCond_room = " WHERE osjid = $osjid ";
        }
        else
        {
          $addCond_room = " WHERE osjid ISNULL ";
        }

        # myTask : penunjang lainnya
        $sqlor  = "SELECT room_name,orrid FROM or_room $addCond_room ORDER BY room_name";
      $rsor   = $base->dbquery($sqlor);
      $orroom = $rsor->getMenu2('orrid',$orrid,true,0,true,'class="textbox"');
    
        if($ruang=='vk') $dkamarok = "none"; else $dkamarok = "";
        $start  = $this->get_var('tgl1',date('d-m-Y'));   
      $end  = $this->get_var('tgl2',date('d-m-Y')); 
  
  $room = $this->get_var('room');
      $sql_room = "SELECT b.room_prefix as desc, b.room_prefix as kode from hotel_room b LEFT JOIN hotel_class a ON (a.hcid = b.hcid) GROUP BY b.room_prefix";
      $rs_room = $base->dbQuery($sql_room);
      $cb_room = $rs_room->getMenu2('room',$room,true,0,false,'class="textbox"');

      $type_ok = $this->get_var('type_ok');
      $sqlto = "SELECT 'OK UMUM' AS name, 1 AS id UNION
        SELECT 'OK MATA' AS name, 2 AS id
        ORDER BY id";
    $rsto = $base->dbQuery($sqlto);
  

    $sql_stat_op = "SELECT 'SEMUA' as nama,'-1' as id UNION ALL
            SELECT 'BELUM SELESAI' as nama,'0' as id UNION ALL
            SELECT 'SELESAI' as nama,'1' as id ";
    $ro      = $base->dbquery($sql_stat_op);
    $combo_stat  = $ro->getMenu2('status_operasi',$status_operasi,false,false,0,"class='textbox' id='status_operasi'");

      $tpl->assign(array(
        'CBTYPE_OK' => $rsto->getMenu2('type_ok', $type_ok, true, false, 0, 'class="textbox" id="type_ok"'),
        'CB_STAT_OPERASI'=> $combo_stat,
      'periode' => $base->getlang('Periode'),
      'PRDLAB'  => $base->getlang('Periode') . ' : ' . $start.' - '.$end,
      'tgl1'    => $start,
      'tgl2'    => $end,
      #'kamarok' => $base->getlang('KAMAR ').strtoupper($ruang),
      'kamarok' => ($ruang == 'ok') ? $base->getLang('Kamar Operasi') : $base->getlang('KAMAR ').strtoupper($ruang),
      'dkamarok'=> $dkamarok,
      'slc_kamarok' => $orroom,        
      'CB_ROOM' => $cb_room,
      ));
        //-- CMIIW
        
      //Untuk Akomodir Delete list OK only by admin  (antio)
      $loginid  = $_SESSION['userdata']->login_id;
      $sqladmin = "select a.is_admin from web_users a where a.login_id= ".$loginid;
      $admin    = $base -> dbQuery($sqladmin);
      $isadmin  = $admin->fields['is_admin'];
      $dt       = $this->fill_date_options($base,$tpl);

      $addstatus  = "";
  
    // qury list pasien
        if($this->get_var('view')=="all")
        {
            $add_sql="";
            $tpl->assign('URL1' , $url2);
        }
        else
        {
            #$add_sql="AND (a.tgl_selesai IS NULL OR b.is_discharged='f')";
            #$add_sql = "AND b.is_discharged = 'f'";
            $add_sql = "AND b.is_discharged = 'f'";
            
            if ( $status_operasi == '-1' ) {
              $add_sql = " ";
            }

            $tpl->assign('URL1' , $url);
        }

        if ($status_operasi == '0') $addstatus = " AND a.tgl_selesai IS NULL";
      elseif ($status_operasi == '1') $addstatus = " AND a.tgl_selesai IS NOT NULL";
      elseif ($status_operasi == '1') $addstatus = "";

    if($ruang=="vk")
    {
      $sql = "SELECT *
              FROM (
                (SELECT a.orvkid AS ooid, a.regpid, b.doctor_id, (a.tanggal_order || ' ' || a.jam_order)::TIMESTAMP AS tgl_operasi,
                  NULL AS log_operasi, NULL AS peid, (CASE WHEN b.current_dept_nr = 26 THEN TRUE ELSE FALSE END) AS is_odc,
                  a.create_time AS tgl_pesan, b.pid AS pid, 'f' AS is_perjanjian, get_name(a.create_id) AS petugas,
                  a.create_time, a.tgl_selesai AS tgl_selesai, c.nama AS program_ok
                FROM ob_order_vk a
                LEFT JOIN vpersalinan_jenis c ON a.pjid = c.pjid, regpatient b
                WHERE b.regpid = a.regpid $addstatus) -- AND b.is_inpatient = 't' 

                UNION ALL

                (SELECT x.povid AS ooid, y.regpid AS regpid, x.doctor_id, x.tgl_operasi, x.log_operasi, x.peid,
                  (CASE WHEN y.tipe_janji = 2 THEN TRUE ELSE FALSE END) AS is_odc, x.tgl_pesan, y.pid AS pid,
                  't' AS is_perjanjian, get_name(x.create_id) AS petugas, x.create_time, NULL AS tgl_selesai, NULL AS program_ok
                FROM perjanjian_ok_vk x, perjanjian y
                WHERE y.peid = x.peid AND x.tipe_operasi = 2 AND x.is_valid = 'f')

                UNION ALL

                (SELECT a.regpid AS ooid, a.regpid, a.doctor_id, a.reg_date AS tgl_operasi, a.referrer_notes AS log_operasi,
                  -1 AS peid, NULL AS is_odc, a.reg_date AS tgl_pesan, a.pid, 'f' AS is_perjanjian, get_name(a.create_id) AS petugas,
                  a.create_time, NULL AS program_ok, NULL AS tgl_selesai
                FROM regpatient a
                WHERE a.is_discharged = 'f' AND a.illnes_category = 6
                  AND a.regpid NOT IN (SELECT a.regpid FROM ob_order_vk a, regpatient b WHERE b.regpid = a.regpid))
                ) AS TBL
              WHERE program_ok IS NOT NULL
    AND program_ok <> '' AND  DATE(tgl_operasi) BETWEEN DATE('$start') AND DATE('$end')
              ORDER BY tgl_operasi";
    }
    else
    {
      if($room != ""){$addsql_room = " AND bed IN (SELECT a.hbid from hotel_bed a LEFT JOIN hotel_room b on a.hrid=b.hrid
                LEFT JOIN hotel_class c on b.hcid=c.hcid
                where a.hrid IN (SELECT hrid from hotel_room where lower(room_prefix) like lower('".$room."') ) ) "; }else{$addsql_room = "";}
      if($orrid=="") $addsqlroom = ""; else $addsqlroom = " AND orrid = $orrid";

      $addSQL = '';
      if ($type_ok)
        $addsqlroom = " AND type_ok = ".$type_ok;

      # myTask : penunjang lainnya
      if ( $osjid  )
      {
        $add_sql .= " AND a.osjid = $osjid ";
      }
      else
      {
        $add_sql .= " AND a.osjid ISNULL ";
      }

      $sql="SELECT * FROM (
              (
                SELECT a.orrid, a.ooid,a.regpid,a.doctor_id,a.tgl_operasi AS tgl_operasi,a.log_operasi
                    ,NULL AS peid,a.is_odc,a.tgl_pesan,b.pid,'f' AS is_perjanjian,a.tgl_selesai AS tgl_selesai, 
                    (SELECT f.name_real FROM person f WHERE f.pid=a.create_id) as petugas, a.create_time, a.is_known,
                    b.current_bed_nr as bed, get_name(a.approve_by) AS user_verif
                    ,get_name(a.doc_op) as doc_op
                    --, program_ok
                    , (SELECT array_to_string(array_agg(DISTINCT cc.nama||' - '||bb.tdkname),'<br>')
                       FROM or_order_rencana_tdk aa 
                         JOIN or_tindakan bb ON aa.otdkid = bb.otdkid 
                         JOIN or_jenis cc ON cc.orjid = bb.orjid
                         LEFT JOIN or_order_tdk dd ON aa.otdkid = dd.otdkid
                       WHERE aa.ooid = a.ooid) as program_ok
                    , a.type_ok
                    ,b.is_discharged
                FROM or_order a,regpatient b
                WHERE a.regpid=b.regpid AND a.status_approve = 1 $add_sql
                {$addstatus}
              )
              UNION ALL
              (
                SELECT x.orrid, x.povid AS ooid,y.regpid AS regpid,x.doctor_id,x.tgl_operasi AS tgl_operasi,x.log_operasi
                    ,x.peid AS peid,(CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc,x.tgl_pesan,y.pid AS pid,
                    't' AS is_perjanjian, NULL AS tgl_selesai, (SELECT f.name_real FROM person f WHERE f.pid=x.create_id) as petugas,
                    x.create_time, null as is_known,y.hbid as bed, NULL AS user_verif
                    ,get_name(x.doctor_id) as doc_op, NULL program_ok, NULL AS type_ok
                    ,'f' as is_discharged
                FROM perjanjian_ok_vk x,perjanjian y
                WHERE x.peid=y.peid AND tipe_operasi=1 AND x.is_valid='f'
              )
              /*UNION ALL
              (
                SELECT NULL as orrid, a.regpid as ooid, a.regpid, a.doctor_id, a.reg_date as tgl_operasi
                    , a.referrer_notes as log_operasi, -1 as peid, NULL as is_odc, a.reg_date as tgl_pesan, 
                    a.pid, 'f' AS is_perjanjian,NULL AS tgl_selesai, (SELECT f.name_real FROM person f WHERE f.pid=a.create_id) as petugas, 
                    a.create_time, null as is_known,a.current_bed_nr as bed, NULL AS user_verif
                    ,NULL as doc_op, NULL program_ok, NULL AS type_ok
                FROM regpatient a
                WHERE a.is_discharged='f' AND a.illnes_category=5 
                    AND a.regpid NOT IN (
                                          SELECT a.regpid
                                          FROM or_order a,regpatient b
                                          WHERE a.regpid=b.regpid AND a.orrid='1'
                                              AND (a.tgl_selesai IS NULL OR b.is_discharged='f')
                                        )
              )*/
              UNION ALL
              (
                SELECT x.orrid as orrid,x.poid AS ooid, x.regpid AS regpid, x.dr_operator as doctor_id,x.wkt_mulai AS tgl_operasi,
                    x.diagnosa as log_operasi, NULL as peid, NULL as is_odc, x.wkt_mulai as tgl_pesan, x.pid, 't' AS is_perjanjian, 
                    x.wkt_selesai as tgl_selesai,(SELECT f.name_real FROM person f WHERE f.pid=x.create_id) as petugas, x.create_time, 
                    NULL as is_known,NULL as bed,  get_name(x.approve_by) AS user_verif
                    ,get_name(x.dr_operator) AS doc_op
                    --, z.tdkname AS program_ok
                    , (SELECT array_to_string(array_agg(DISTINCT cc.nama||' - '||bb.tdkname),'<br>')
                       FROM perjanjian_or_order_rencana_tdk aa 
                         JOIN or_tindakan bb ON aa.otdkid = bb.otdkid 
                         JOIN or_jenis cc ON cc.orjid = bb.orjid
                         LEFT JOIN or_order_tdk dd ON aa.otdkid = dd.otdkid
                       WHERE aa.poid = x.poid) as program_ok
                    , NULL AS type_ok
                    ,'f' as is_discharged
                FROM  perjanjian_operasi x
                  LEFT JOIN or_room y ON (x.orrid=y.orrid)
                  LEFT JOIN or_tindakan z ON (x.otdkid = z.otdkid)
                --WHERE x.regpid IS NOT NULL AND (SELECT z.regpid from or_order z where z.regpid = x.regpid) IS NULL
                WHERE (SELECT z.regpid from or_order z where z.regpid = x.regpid) IS NULL AND x.status_approve = 1 
              )
            ) AS TBL
            WHERE date(tgl_operasi) BETWEEN date('$start') AND date('$end') $addsqlroom $addsql_room $addSQL
            ORDER BY tgl_operasi";
    }
    
    // $this->myprint_r($sql);
    
    $p  = new TeraNavbar($base);

    if ($is_excel == 'yes' || $is_print == 'yes')
      $rs = $base->dbQuery($sql);
    else
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    
    $l     = "";
    $links = $p->getlinks("all", "on");
    $rss   = $base->db->Execute($sql);
    $count_row = $rss->RecordCount();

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
        
    $kosong = ($ooid != '0')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='12'><center><font color='#6A6A6A'>".$base->getLang('Tidak ada data')." !</font></center></td></tr>": "";
    if ($rs->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    $dp = new dateparse;
    $no = 1;
    $bgcolor = "";
    while (!$rs->EOF)
    {
      if($rs->fields['is_perjanjian']=='t')
      {
        $bgcolor="#FF9966";
      }
      
      $ooid=$rs->fields['ooid'];
      if($rs->fields['pid']!="")
      {
        $sqlpasien = "SELECT b.pid,b.sex FROM person b WHERE b.pid={$rs->fields['pid']}";
        $rspasien  = $base->dbquery($sqlpasien);
        $sex       = $rspasien->fields["sex"];
        $nama_pasien = $this->_get_patient_name($base,@intval($rspasien->fields['pid']));
        $VURL_ID   = '?mod=patient_select&cmd=view_detail&pid='.@intval($rspasien->fields['pid']).'&cmd=view_detail&'.MYSID.'';
      }
      else
      {
        $sqlpasien = "SELECT * FROM perjanjian WHERE peid={$rs->fields['peid']}";
        $rspasien  = $base->dbquery($sqlpasien);
        $nama_pasien = $rspasien->fields["nama"];
        $sex       = $rspasien->fields["sex"];
        $VURL_ID   ='#';
      }

      if ($sex=='m')
      {
          $hide = "display:none;";
      }
      
      $sqlbantu = "SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']} and is_anastesi='f'";
      $rsbantu  = $base->dbquery($sqlbantu);
      $sqlbantu_anas = "SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']}and is_anastesi='t'";
      $rsbantu_anas  = $base->dbquery($sqlbantu_anas);
      
      /*-------- Dadan(Pak EPi) : Hide Fungsi Delete --------*/
      /*if($isadmin == 't')
      {
        $delete = '<img src="images/icon/cancel_admission.gif" Title="'.$base->getLang('Pembatalan Operasi').'!" border=0 />';
      }
      else
      {
        $delete = '';
      }*/
      $delete = '<img src="images/icon/cancel_admission.gif" Title="'.$base->getLang('Pembatalan Operasi').'!" border=0 />';
      /*-----------------------------------------------------*/
      
      $tpl->assign('KOSONG' ,'');
      //Kondisi untuk pasien perjanjian operasi/VK, tombol fungsi di ganti.
      if(($rs->fields['is_perjanjian']=='f') && ($this->get_var('view_only')!="yes"))
      {     
        if($ruang=='vk')
        {
          if($rs->fields['peid']!=-1) 
          {
            $sql_cek_tindakan = $base->dbGetone("SELECT count(*) from ob_order where orvkid = '".$rs->fields['ooid']."'");

            if($sql_cek_tindakan != 0)
            {
              $get_new_oboid = $base->dbGetone("SELECT oboid from ob_order where orvkid = '".$rs->fields['ooid']."'");
              $vcheck = '<a href=?mod=patient_persalinan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&orvkid='.$rs->fields['ooid'].'&from=vk_mod&oboid='.$get_new_oboid.'&action=edit&'.MYSID.' onClick="popFullScreen(this.href);return false;"><img src="images/icon/note.gif" alt="Edit" border="0"></a>';
            
              /*  $vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" style="margin-bottom:2px;" value=" '.$base->getLang('Anasthesy Record').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=operasi_nursing_notes&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$get_new_oboid.'&'.MYSID.'\',\'anasthesy\',800,600,\'yes\');return false;" /><br>';*/
            
              //new anasthesy
              #$vcheck .='&nbsp;&nbsp;<a href=?mod=dok_keperawatan&cmd=operasi_nursing_notes&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$get_new_oboid.'&'.MYSID.' onClick="popFullScreen2(this.href);return false;"><img src="images/icon/statbel2.gif" title="'.$base->getLang('Anasthesy Record').'" border="0"></a>';

              /*$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" style="margin-bottom:2px;" value=" '.$base->getLang('Obgyn Record').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=form_obgyn_report&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$get_new_oboid.'&'.MYSID.'\',\'obgyn\',800,600,\'yes\');return false;" /><br>';*/
            
              #$vcheck .='&nbsp;&nbsp;<a href=?mod=dok_keperawatan&cmd=form_obgyn_report&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$get_new_oboid.'&'.MYSID.' onClick="popFullScreen2(this.href);return false;">
              #<img src="images/icon/statbel2.gif" title="'.$base->getLang('Obgyn Record').'" border="0"></a>';


              /*$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" value=" '.$base->getLang('Laporan Persalinan').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=laporan_persalinan_ibu&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&page=laporan1&viewonly=no&'.MYSID.'\',\'neonatal\',1350,800,\'yes\',\'yes\');return false;" />';*/


              #$vcheck .= '<a href=?mod=dok_keperawatan&cmd=laporan_persalinan_ibu&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&page=laporan1&viewonly=no&'.MYSID.' onClick="popFullScreen2(this.href);return false;"><img src="images/icon/data_medis.gif" title="'.$base->getLang('Laporan Persalinan').'" border="0"></a>';

              if ($rs->fields['tgl_selesai'] == '')
                $vcheck .= '<a href="?mod=update_ob_order&'.MYSID.'&regpid='.$rs->fields['regpid'].'&orvkid='.$rs->fields['ooid'].'" onClick="NewWindow(this.href, \'or_update\', \'470\', \'280\', \'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Tanggal Selesai VK').'!" border=0></a>';
            }
            else
            {
              #$vcheck = '<a href=?mod=patient_persalinan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&action=edit&'.MYSID.' onClick="popFullScreen(this.href);return false;"><img src="images/icon/note.gif" alt="Edit" border="0"></a>';
              $vcheck = '<a href=?mod=patient_persalinan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&orvkid='.$rs->fields['ooid'].'&from=vk_mod&action=edit&'.MYSID.' onClick="popFullScreen(this.href);return false;"><img src="images/icon/note.gif" alt="Edit" border="0"></a>';
            
              /*$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" style="margin-bottom:2px;" value=" '.$base->getLang('Anasthesy Record').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=operasi_nursing_notes&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&'.MYSID.'\',\'anasthesy\',800,600,\'yes\');return false;" /><br>';*/

              #$vcheck .='&nbsp;&nbsp;<a href=?mod=dok_keperawatan&cmd=operasi_nursing_notes&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&'.MYSID.' onClick="popFullScreen2(this.href);return false;"><img src="images/icon/statbel2.gif" title="'.$base->getLang('Anasthesy Record').'" border="0"></a>';
            
              /*$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" style="margin-bottom:2px;" value=" '.$base->getLang('Obgyn Record').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=form_obgyn_report&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&'.MYSID.'\',\'obgyn\',800,600,\'yes\');return false;" /><br>';*/

              #$vcheck .='&nbsp;&nbsp;<a href=?mod=dok_keperawatan&cmd=form_obgyn_report&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&'.MYSID.' onClick="popFullScreen2(this.href);return false;">
              #<img src="images/icon/not_confirmed.gif" title="'.$base->getLang('Obgyn Record').'" border="0"></a>';

              /*$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" value=" '.$base->getLang('Laporan Persalinan').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=laporan_persalinan_ibu&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&page=laporan1&viewonly=no&'.MYSID.'\',\'neonatal\',1350,800,\'yes\',\'yes\');return false;" />';*/

              #$vcheck .= '<a href=?mod=dok_keperawatan&cmd=laporan_persalinan_ibu&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&page=laporan1&viewonly=no&'.MYSID.' onClick="popFullScreen2(this.href);return false;"><img src="images/icon/data_medis.gif" title="'.$base->getLang('Laporan Persalinan').'" border="0"></a>';

              if ($rs->fields['tgl_selesai'] == '')
                $vcheck .= '&nbsp;<a href="?mod=update_ob_order&'.MYSID.'&regpid='.$rs->fields['regpid'].'&orvkid='.$rs->fields['ooid'].'" onClick="NewWindow(this.href, \'or_update\', \'470\', \'280\', \'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Tanggal Selesai VK').'!" border=0></a>';
            }
            
            $delete = '';
            $vimg_cat_ot='';
            $vimg_add_ot='';
            $tpl->assign('DISPLAY' ,'');
            $img_bd = ''; //
          }
          else 
          {
            $vcheck = '<input name="button" type="button" value=" '.$base->getLang('ORDER VK').' " class="buttons" onClick="NewWindow(\'?mod=patient_persalinan&page=order_bersalin&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&'.MYSID.'\',\'ob_insert\',\'1024\',\'768\',\'yes\');return false;" />';
            $delete = '';
            $vimg_cat_ot='';
            $vimg_add_ot='';
            $tpl->assign('DISPLAY' ,'');
            $img_bd = ''; //
          }
        }
        else
        {     
          if($rs->fields['peid']!=-1) {
            $vcheck = '<a href="?mod=update_or_order&ruang='.$ruang.'&'.MYSID.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'" onClick="NewWindow(this.href,\'or_update\',\'470\',\'280\',\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Tanggal Selesai Operasi').'!" border=0></a>';

            # tombol_batal_selesai
            if($rs->fields['tgl_selesai']!='') {
              $vcheck = '<a href="?mod=act_update_or_order&batal=yes&ruang='.$ruang.'&'.MYSID.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'" onClick="if(confirm(\'Status order operasi akan kembali menjadi belum selesai, lanjutkan ?\')){NewWindow(this.href,\'or_update\',\'470\',\'280\',\'yes\');return false;}"><img src="images/icon/tindakan.gif" title="'.$base->getLang('Batal Selesai Operasi').'!" border=0></a>';
            }

            $delete = $delete;
            $vimg_cat_ot='<img src="images/icon/statbel2.gif" title="'.$base->getLang('Data Operasi').'" border="0">';
            $vimg_add_ot='<img src="images/icon/note.gif" title="'.$base->getLang('Informasi Tindakan Operasi').'" border="0">';
            $tpl->assign('DISPLAY' ,'');

            $cek_baby = $base->dbGetone("SELECT mcid FROM mom_child WHERE regpid = ".$rs->fields['regpid']);
            if ($cek_baby != '') $img_bd = '<img src="images/icon/processed.gif" title="'.$base->getLang('Data Kelahiran Bayi').'" border="0" />';
            else $img_bd = '';
          } 
          else 
          {
            $vcheck = '<input name="button" type="button" value=" '.$base->getLang('ORDER OK').' " class="buttons" onClick="NewWindow(\'?mod=ruang_operasi_order&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&backmod=t&'.MYSID.'\',\'or_insert\',\'800\',\'600\',\'yes\');return false;" />';
            $delete = '';
            $vimg_cat_ot='';
            $vimg_add_ot='';
            $tpl->assign('DISPLAY' ,'');
            $img_bd = ''; //
          }
        }
      }
      elseif($this->get_var('view_only')=="yes")//kondisi untuk menampilkan list jadwal pasien operasi di addmission
      {
        $vcheck = '';
        $delete =  '';
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'none');
        $img_bd = ''; //
      }
      else //kondisi appointment OK/VK
      {
        if($rs->fields['regpid']=="")//Belum punya regpid berarti belum daftar ulang
        {
          $vcheck = '<i>Appointment</i>';
        }
        else //kalau sudah daftar ulang & punya regpid, maka ada tombol untuk validasi perjanjian OK/VK
        {
          if($ruang=='vk')
              $vcheck = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="window.location.replace(\'?mod=patient_persalinan_validate&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&peid='.$rs->fields['peid'].'&action=new&'.MYSID.'\');" ';
          else{
            $cek_kode = $base->dbGetone("select poid from perjanjian_operasi where poid = ".$rs->fields['ooid']." ");
            if($cek_kode != ''){
              $sql_per = "SELECT * from perjanjian_operasi where poid = ".$cek_kode." ";
              $rs_per = $base->dbQuery($sql_per);
              $jam = $rs_per->fields['jam_operasi'];
              $d = date_format(date_create($rs_per->fields['tgl_operasi']),"d");
              $m = date_format(date_create($rs_per->fields['tgl_operasi']),"m");
              $y = date_format(date_create($rs_per->fields['tgl_operasi']),"Y");
              $cat_or = $rs_per->fields['diagnosa'];
              $doc_op = $rs_per->fields['dr_operator'];
              $jenis_anestesi = $rs_per->fields['oaid'];
              $h = date_format(date_create($rs_per->fields['wkt_mulai']),"H");
              $i = date_format(date_create($rs_per->fields['wkt_mulai']),"i");
            }
            else{
              $jam = '';
              $d = '';
              $m = '';
              $y = '';
              $cat_or = '';
              $doc_op = '';
              $jenis_anestesi = '';
              $h = '';
              $i = '';
            }
            
            #$link_janji = "&cat_or=".$cat_or."&jam=".$jam."&d=".$d."&m=".$m."&y=".$y."&h=".$h."&i=".$i."&doc_op=".$doc_op."&oaid=".$jenis_anestesi."";
            $vcheck = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="popFullScreen2(\'?mod=order_or&cmd=order_or_perjanjian_add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&perjanjian_operasi=1'.$link_janji.'&'.MYSID.'\');"></input> ';
            // $vcheck = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="window.location.replace(\'?mod=order_or&cmd=real_order_add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\');" ';
          }
        }
        $delete = $delete;
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'');
        $img_bd = ''; //
      }
      if($rs->fields['is_perjanjian'] == 't'){
        $href_del = "?mod=delete_or_order&".MYSID."&regpid=".$rs->fields['regpid']."&ooid=&ruang=".$this->get_var('ruang').'&tgl1='.$this->get_var('tgl1').'&tgl2='.$this->get_var('tgl2').'&orrid='.$this->get_var('orrid').'&submit2='.$this->get_var('submit2');
      }
      else
      {
        $href_del = "?mod=delete_or_order&".MYSID."&regpid=".$rs->fields['regpid']."&ooid=".$rs->fields['ooid'].'&ruang='.$this->get_var('ruang').'&tgl1='.$this->get_var('tgl1').'&tgl2='.$this->get_var('tgl2').'&orrid='.$this->get_var('orrid').'&submit2='.$this->get_var('submit2');
      }
      
      $rm = ' ('.$this->get_medical_record_id($rs->fields['pid']).')';
      $d = new DateParse;
      
      $tpl->assignDynamic('row',array(
        'disp_del' => $rs->fields['is_discharged'] == 't' ? 'none' : '',
      'VTGL'       => $is_excel == 'yes' ? "'" . date('d M Y : H:i', strtotime($rs->fields['tgl_operasi'])) : $d->dbtstamp2string($rs->fields['tgl_operasi']),
      'VJAM'       => substr($rs->fields['tgl_operasi'],11,5),
      'VNM_PASIEN' => $nama_pasien.$rm,
      'VSEX'       => $this->get_sex_image($rspasien->fields['sex']),
      'SEX_NM'     => $base->getLang($this->get_sex($rspasien->fields['sex'])),
      'VNM_DOKTER' => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
      'VNM_DOKTER_OP' => $rs->fields['doc_op'],
      'CHECK'      => $vcheck,  
      'URL_ID'     => $VURL_ID, 
      'HREF'       => $href_del,//"?mod=delete_or_order&".MYSID."&regpid=".$rs->fields['regpid']."&ooid=".$rs->fields['ooid'].'&ruang='.$this->get_var('ruang').'&tgl1='.$this->get_var('tgl1').'&tgl2='.$this->get_var('tgl2').'&orrid='.$this->get_var('orrid').'&submit2='.$this->get_var('submit2'),
      'BGCOLOR'    => $bgcolor,
      'DEL'        => $delete,
      'VNO'        => $no,
      'VDIAGNOSE'  => $rs->fields['log_operasi'],
      'IMG_CAT_OT' => $vimg_cat_ot,
      'IMG_ADD_OT' => $vimg_add_ot,
      'PID'        => $rs->fields['pid'],
      'REGPID'     => $rs->fields['regpid'],
      'Apakah_data_Operasi_akan_dihapus?' => $base->getLang('Apakah data operasi akan dihapus ?'),
      'OOID'       => $ooid,
      'HIDEN'      => $hide,
      'VENTRY_BY'  => $rs->fields['petugas']." (".$dp->dbtstamp2stringlong($rs->fields['create_time']).")",
      'VKNOWN'     => ($rs->fields['is_known']=='t')?'Ya':'',
      'IMG_BD'     => $img_bd,
      'vkamarok'   => $this->_getname_kamaror($base,$rs->fields['orrid']),
      'VROOM'      => $rs->fields['bed'] != ""  ? $base->dbGetone("SELECT CONCAT(a.class_name ,' - ', b.room_location ,' - ', c.bed_nr) as desc from hotel_room b LEFT JOIN hotel_class a ON (a.hcid = b.hcid) LEFT JOIN hotel_bed c ON (b.hrid = c.hrid) WHERE c.hbid = ".$rs->fields['bed']." ") : " - ",
      'VUSERV'     => $rs->fields['user_verif'],
      'VRENCANA_TINDAKAN' => $rs->fields['program_ok'],
      'REGNUM'  => ($rs->fields['regpid']!='') ? $base->dbGetone("SELECT no_reg FROM regpatient WHERE regpid = '".$rs->fields['regpid']."'") : '',
      'BG_STATUS' => $rs->fields['tgl_selesai'] !='' ? '#f02c48c2' : '',
      ));
            
      $bgcolor = "";
      $hide="";

      if ($rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
        'VNM_DOKTER_PEMBANTU' => '',
        'NODP' => ''
        ));
      }
      
      if ($rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS' => '',
        'NODP' => ''
        ));
      }
      
      $nodp=1;
      while (!$rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
        'VNM_DOKTER_PEMBANTU' => $this->_get_doctor_name($base,@intval($rsbantu->fields['doctor_id'])).'<br>',
        'NODP' => $nodp.'.'
        ));
        $nodp=$nodp+1;
        $tplatas->parseConcatDynamic('rowbantu');
        $rsbantu->moveNext();
      }
      
      $no_anas =1;
      while (!$rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS' => $this->_get_doctor_name($base,@intval($rsbantu_anas->fields['doctor_id'])).'<br>',
        'NODP' => $no_anas.'.'
        ));
        $no_anas++ ;
        $tplatas->parseConcatDynamic('rowbantu_anas');
        $rsbantu_anas->moveNext();
      }
      $tpl->parseConcatDynamic('row');
      $tplbawah->emptyparsedpage();
      $tplbawah_anas->emptyparsedpage();
      $rs->moveNext();
      $no=$no+1;
    }
    
    /* ----  Terdakwa : Haekal ---- */
    $tpl->defineDynamicBlock('ruw');
    if($ruang=="vk")
    {     
      $sql = "SELECT NULL as orrid, a.regpid, a.pid, get_doctor_name(a.doctor_id) as doctor, a.referrer_notes, a.reg_date
              FROM regpatient a
              WHERE a.is_inpatient='t' AND a.is_in_dept='f' AND a.bill_status<>2 AND
                  DATE(a.reg_date) BETWEEN date('$start') AND date('$end') 
                  AND a.regpid NOT IN (
                     SELECT x.regpid
                     FROM ob_order_vk x,regpatient y
                     WHERE x.regpid=y.regpid
                         AND date(x.tanggal_order) BETWEEN date('$start') AND date('$end') 
                  )";
      $rs = $base->dbQuery($sql);   
      if($rs->EOF) $tpl->assign('ruw','');
      else 
            {
        $tpl->assign('KOSONG' , '');
        while(!$rs->EOF)
        {
          $sqlpasien="SELECT b.pid,b.sex FROM person b WHERE b.pid={$rs->fields['pid']}";
          $rspasien = $base->dbquery($sqlpasien);
          $rm = ' ('.$this->get_medical_record_id($rs->fields['pid']).')';
          $VURL_ID   = '?mod=patient_select&cmd=view_detail&pid='.@intval($rs->fields['pid']).'&cmd=view_detail&'.MYSID.''; //add icep
          $tpl->assignDynamic('ruw', array(
            'BGCOLOR'   =>  '#EEEEEE',
            'VNO'     =>  $no,
            'VTGL'      =>  $d->dbtstamp2string($rs->fields['reg_date']),
            'VJAM'      =>  substr($rs->fields['reg_date'],11,5),
            'VSEX'      =>  $this->get_sex_image($rspasien->fields['sex']),
            'SEX_NM'      =>  $base->getLang($this->get_sex($rspasien->fields['sex'])),
            'VNM_PASIEN'  =>  $this->_get_patient_name($base,$rs->fields['pid']) . $rm,
            'VNM_DOKTER'  =>  $rs->fields['doctor'],
            'VDIAGNOSE'   =>  $rs->fields['referrer_notes'],
            'regpid'    =>  $rs->fields['regpid'],
            'pid'     =>  $rs->fields['pid'],
            'vkamarok'      =>  $this->_getname_kamaror($base,$rs->fields['orrid']),
            'sid'     =>  MYSID,
            'URL_ID'   => $VURL_ID,//add icep
          ));
          
          $no++;
          $tpl->parseConcatDynamic('ruw');
          $rs->moveNext();
        }
      }
      //$tpl->assign('PREVNEXT', '');
    }
    else
        {
            $tpl->assign('ruw','');
    }
    /* ----  Terdakwa : Haekal ---- */
        $tpl->assign(array(
        'KETERANGAN'=>$base->getlang('KETERANGAN'),
        'Pasien_ODC'=>$base->getlang('Pasien ODC'),
        'Fungsi'=>$base->getlang('FUNGSI'),
        ));

      # myTask : penunjang lainnya
      $tpl->defineDynamicBlock('header_list');
      if ( $ruang == 'ok' )
      {
        $qdep  = "(SELECT 0 as did, '' as dept_code, 'Daftar Pasien {$this->ok_title}' as name_formal, 0 as osjid)";
        $qdep .= " UNION ALL ";
        $qdep .= "(SELECT a.*, b.osjid 
                   FROM 
                    (SELECT did,dept_code,name_formal
                     FROM department 
                     WHERE dept_type='1' AND is_dept_list='3') a
                    JOIN or_sub_jenis b ON b.code = a.dept_code
                   ORDER BY a.name_formal)";
        $rdep = $base->dbQuery($qdep);

        if ( !$rdep->EOF )
        {
          while( !$rdep->EOF )
          {
            if ($this->get_var('mod') == 'janji_operasi_ranap' || $from == 'ranap') {
              $mod = 'list_pasien_operasi_ranap';
            }else{
              $mod = 'list_pasien_operasi';
            }
            if ( $rdep->fields['did'] == 0 )
            {
              if ( intval($osjid) == 0 )
              {
                $title = '<a class="btn btn-defaul" href="?mod='.$mod.'&from='.$from.'&ruang=ok">'.$rdep->fields['name_formal'].'</a>';
              }
              else
              {
                $title = '<a class="btn btn-primary" href="?mod='.$mod.'&from='.$from.'&ruang=ok">'.$rdep->fields['name_formal'].'</a>';
              }
            }
            else
            {
              if ( intval($osjid) == $rdep->fields['osjid'] )
              {
                $title = '<a class="btn btn-defaul" href="?mod='.$mod.'&from='.$from.'&ruang=ok&osjid='.$rdep->fields['osjid'].'">'.$rdep->fields['name_formal'].'</a>';
              }
              else
              {
                $title = '<a class="btn btn-primary" href="?mod='.$mod.'&from='.$from.'&ruang=ok&osjid='.$rdep->fields['osjid'].'">'.$rdep->fields['name_formal'].'</a>';
              }
            }

            $tpl->assignDynamic('header_list', array(
              'TITLE' => $title,
            ));

            $tpl->parseConcatDynamic('header_list');
            $rdep->moveNext();
          }
        }
        else
        {
          $tpl->assign('header_list', 'Daftar Verifikasi '.$this->ok_title);
        }
      }else{
        $tpl->assignDynamic('header_list', array(
                'TITLE' => 'Daftar Pasien Ruang Bersalin',
              ));  
      }
      

        $this->tpl = $tpl;
    }/*}}}*/

    function _getname_kamaror($base,$orrid="")/*{{{*/
  {
        if($orrid==""){
            $orroom_name = "-";
        }else{
            $orroom_name = $base->dbgetone("SELECT room_name FROM or_room where orrid = $orrid");
        }
        return $orroom_name;
    }

  function sub_list_pasien_operasi_old($base)/*{{{*/
  {
#$base->db->debug = true;
    if($this->get_var('batal')!='')
    {
      unset($_SESSION['tambahalat1']);
      unset($_SESSION['tambahalat2']);
      unset($_SESSION['tambahalat3']);
      unset($_SESSION['tambahalat4']);
    }

    $tpl=$base->_get_tpl('list_pasien_operasi.html');
    $d = new dateparse;
    $ruang=$this->get_var('ruang');
    //$url="liat_semua&ruang=".$ruang."&".MYSID;
    $url="list_pasien_operasi&view=all&ruang=".$ruang."&".MYSID;
    $url2="list_pasien_operasi&ruang=".$ruang."&".MYSID;
    $tplatas =& $tpl->defineDynamicBlock('row');
    $tplbawah =& $tplatas->defineDynamicBlock('rowbantu');
    $tplbawah_anas =& $tplatas->defineDynamicBlock('rowbantu_anas');
    $tpl->assign(array(
              'TITLE'=>$base->getLang('Patient List of') ." ". strtoupper($ruang) ." ". $base->getLang('Room'),
              'NO'=>$base->getLang('No'),
              'TGL'=>$base->getLang('Tanggal operasi'),
              'JAM'=>$base->getLang('Jam'),

              'NM_PASIEN'=>$base->getLang('Nama Pasien'),
              'NM_DOKTER'=>$base->getLang('Dokter Rawat'),
              'NM_DOKTER_PEMBANTU'=>$base->getLang('Dokter Bedah'),
              'NM_DOKTER_PEMBANTU_ANAS'=>$base->getLang('Dokter Anasthesi'),
              'NM_DANASTHESI'=>$base->getLang('Dokter Anasthesi'),
              'VACT'        =>  '?mod=list_pasien_operasi&ruang='.$ruang.'&'.MYSID,
              'VMOD'        =>  'list_pasien_operasi',
              'VRUANG'      =>  $ruang,
              'CARI'        =>  $base->getLang('Cari'),
              'SUBMIT'=>$base->getLang('Tampilkan Semua List Pasien Operasi'),
              //'URL1'=>$url,
              //'URL2'=>$url2,
              'SID'=>MYSID
            ));
            
  $dt = $this->fill_date_options($base,$tpl);
  
    // qury list pasien
    if($this->get_var('view')=="all")
    {
      $add_sql="";
      $tpl->assign('URL1' , $url2);
    }
    else
    {
      $add_sql="AND (a.tgl_selesai IS NULL OR b.is_discharged='f')";
      $tpl->assign('URL1' , $url);
    }
    if($ruang=="vk")
    {
      $sql="SELECT * FROM (
              (SELECT a.oboid AS ooid,a.regpid,a.handle_by AS doctor_id,a.tgl_bersalin AS tgl_operasi,NULL AS log_operasi
                  ,NULL as peid,(CASE WHEN (b.current_dept_nr=26) THEN TRUE ELSE FALSE END) AS is_odc,a.create_time AS tgl_pesan,b.pid AS pid,'f' AS is_perjanjian
              FROM ob_order a,regpatient b
              WHERE a.regpid=b.regpid)
              UNION ALL
              (SELECT x.povid AS ooid,y.regpid AS regpid,x.doctor_id,x.tgl_operasi,x.log_operasi
                  ,x.peid,(CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc,x.tgl_pesan,y.pid AS pid,'t' AS is_perjanjian
              FROM perjanjian_ok_vk x,perjanjian y
              WHERE x.peid=y.peid AND tipe_operasi=2 AND x.is_valid='f')
            ) AS TBL 
      WHERE date(tgl_operasi) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
            ORDER BY tgl_operasi";
    }
    else
    {
      $sql="SELECT * FROM ((SELECT a.ooid,a.regpid,a.doctor_id,a.tgl_operasi AS tgl_operasi,a.log_operasi
                  ,NULL AS peid,a.is_odc,a.tgl_pesan,b.pid,'f' AS is_perjanjian,a.tgl_selesai AS tgl_selesai
            FROM or_order a,regpatient b
            WHERE a.regpid=b.regpid AND a.orrid='1'
                $add_sql)
            UNION ALL
            (SELECT x.povid AS ooid,y.regpid AS regpid,x.doctor_id,x.tgl_operasi AS tgl_operasi,x.log_operasi
                  ,x.peid AS peid,(CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc,x.tgl_pesan,y.pid AS pid,'t' AS is_perjanjian
          ,NULL AS tgl_selesai
            FROM perjanjian_ok_vk x,perjanjian y
            WHERE x.peid=y.peid AND tipe_operasi=1 AND x.is_valid='f')) AS TBL
      WHERE date(tgl_operasi) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
            ORDER BY tgl_operasi";
    }
#echo '<pre>'.$sql."<pre><br>";
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    
    $l = "";
    $links = $p->getlinks("all", "on");
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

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
    $kosong = ($ooid != '0')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='7'><center><font color='#6A6A6A'>".$base->getLang('Tidak ada data')." !</font></center></td></tr>": "";
    if ($rs->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    
    $no=1;
    $bgcolor="";
    while (!$rs->EOF)
    {
      //$dept_nr=$rs->fields['current_dept_nr'];
      //$dept_code=$base->dbGetOne("SELECT dept_code FROM department WHERE did='$dept_nr'");
      if($rs->fields['is_perjanjian']=='t')
      {
        $bgcolor="#FF9966";
      }
      else
      {
        $bgcolor="#EEEEEE";
      }
      $ooid=$rs->fields['ooid'];
      if($rs->fields['pid']!="")
      {
        $sqlpasien="SELECT b.pid,b.sex FROM person b WHERE b.pid={$rs->fields['pid']}";
        $rspasien = $base->dbquery($sqlpasien);
        $nama_pasien = $this->_get_patient_name($base,@intval($rspasien->fields['pid']));
        $VURL_ID = '?mod=patient_select&cmd=view_detail&pid='.$rspasien->fields['pid'].'&cmd=view_detail&'.MYSID.'';
      }
      else
      {
        $sqlpasien="SELECT nama FROM perjanjian WHERE peid={$rs->fields['peid']}";
        $nama_pasien=$base->dbGetOne($sqlpasien);
        $VURL_ID ='#';
      }
      $sqlbantu="SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']} and is_anastesi='f'";
      $rsbantu = $base->dbquery($sqlbantu);
      $sqlbantu_anas="SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']}and is_anastesi='t'";
      $rsbantu_anas = $base->dbquery($sqlbantu_anas);
      //$sqlooa= "SELECT ooaid FROM or_order_alat WHERE regpid={$rs->fields['regpid']}";
      //$rsooa=$base->dbquery($sqlooa);
      //$ooaid=$rsooaid->fields['ooaid'];

      /*-------- Dadan(Pak EPi) : Hide Fungsi Delete --------*/
      $delete = '<img src="images/icon/cancel_admission.gif" alt="'.$base->getLang('Pembatalan Operasi').'!" border=0 onClick="return confirm(\'Hapus Data Operasi?\');">';
      $delete = '';
      /*-----------------------------------------------------*/
      
      $tpl->assign('KOSONG' ,'');
      //Kondisi untuk pasien perjanjian operasi/VK, tombol fungsi di ganti.
      if(($rs->fields['is_perjanjian']=='f') && ($this->get_var('view_only')!="yes"))
      {
        if($ruang=='vk')
        {
          $vcheck = '<a href=?mod=patient_persalinan&&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&action=edit&'.MYSID.' onClick="popFullScreen(this.href);return false;"><img src="images/icon/note.gif" alt="Edit" border="0"></a>';
          $delete = '';
          $vimg_cat_ot='';
          $vimg_add_ot='';
          $tpl->assign('DISPLAY' ,'');
      $img_bd = ''; //
        }
        else
        {
          $vcheck = '<a href="?mod=update_or_order&ruang='.$ruang.'&'.MYSID.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'" onClick="NewWindow(this.href,\'or_update\',\'470\',\'180\',\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Tanggal Selesai Operasi').'!" border=0></a>';
      if($rs->fields['tgl_selesai']!='') $vcheck = '';
          $delete = $delete;
          $vimg_cat_ot='<img src="images/icon/statbel2.gif" title="Edit" border="0">';
          $vimg_add_ot='<img src="images/icon/note.gif" title="Edit" border="0">';
          $tpl->assign('DISPLAY' ,'');
      $img_bd = '<img src="images/icon/processed.gif" title="'.$base->getLang('Data Kelahiran Bayi').'" border="0">'; //
        }
      }
      elseif($this->get_var('view_only')=="yes")//kondisi untuk menampilkan list jadwal pasien operasi di addmission
      {
        $vcheck = '';
        $delete =  '';
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'none');
    $img_bd = ''; //
      }
      else //kondisi appointment OK/VK
      {
        if($rs->fields['regpid']=="")//Belum punya regpid berarti belum daftar ulang
        {
          $vcheck = '<i>Appointment</i>';
        }
        else //kalau sudah daftar ulang & punya regpid, maka ada tombol untuk validasi perjanjian OK/VK
        {
          if($ruang=='vk')
              $vcheck = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="window.location.replace(\'?mod=patient_persalinan_validate&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&peid='.$rs->fields['peid'].'&action=new&'.MYSID.'\');" ';
          else
            $vcheck = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="window.location.replace(\'?mod=order_or&cmd=real_order_add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\');" ';
        }
        $delete = $delete;
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'');
    $img_bd = ''; //
      }
        $rm = ' ('.$this->get_medical_record_id($rs->fields['pid']).')';
            
      $tpl->assignDynamic('row',array(

        'VTGL'=>$d->dbtstamp2string($rs->fields['tgl_operasi']),
        'VJAM'=>substr($rs->fields['tgl_operasi'],11,5),
        //'VNM_PASIEN'=>$this->_get_patient_name($base,@intval($rspasien->fields['pid'])),
        'VNM_PASIEN'=>$nama_pasien.$rm,
        'VSEX'=>$this->get_sex_image($rspasien->fields['sex']),
        'SEX_NM'  => $base->getLang($this->get_sex($rspasien->fields['sex'])),
        'VNM_DOKTER'=>$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
        'CHECK' =>$vcheck,  
        'URL_ID'  =>$VURL_ID, 
        'HREF'=>"?mod=delete_or_order&".MYSID."&regpid=".$rs->fields['regpid']."&ooid=".$rs->fields['ooid']."&from=".$ruang."",
        'BGCOLOR'=>$bgcolor,
        'DEL'=>$delete,
        'VNO'=>$no,
        'VDIAGNOSE'=>$rs->fields['log_operasi'],
        'IMG_CAT_OT'=>$vimg_cat_ot,
        'IMG_ADD_OT'=>$vimg_add_ot,
        'PID'=> $rs->fields['pid'],
        'REGPID'=>$rs->fields['regpid'],
        'Apakah_data_Operasi_akan_dihapus?'=>$base->getLang('apakah data operasi akan dihapus'),
        'OOID'=>$ooid,
        
        'IMG_BD'  =>  $img_bd,
        ));

      if ($rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
        'VNM_DOKTER_PEMBANTU'=>'',
        'NODP'=>''
        ));
      }
      if ($rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS'=>'',
        'NODP'=>''
        ));
      }
      $nodp=1;
      while (!$rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
        'VNM_DOKTER_PEMBANTU'=>$this->_get_doctor_name($base,@intval($rsbantu->fields['doctor_id'])).'<br>',
        'NODP'=>$nodp.'.'
        ));
        $nodp=$nodp+1;
        $tplatas->parseConcatDynamic('rowbantu');
        $rsbantu->moveNext();
      }
      $no_anas =1;
      while (!$rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS'=>$this->_get_doctor_name($base,@intval($rsbantu_anas->fields['doctor_id'])).'<br>',
        'NODP'=>$no_anas.'.'
        ));
        $no_anas++ ;
        $tplatas->parseConcatDynamic('rowbantu_anas');
        $rsbantu_anas->moveNext();
      }
      $tpl->parseConcatDynamic('row');
      $tplbawah->emptyparsedpage();
      $tplbawah_anas->emptyparsedpage();
      $rs->moveNext();
      $no=$no+1;
    }
    
    /* ----  Terdakwa : Haekal ---- */
    $tpl->defineDynamicBlock('ruw');
    if($ruang=="vk")
    {     
      $sql = "SELECT a.regpid, a.pid, get_doctor_name(a.doctor_id) as doctor
               , a.referrer_notes, a.reg_date
          FROM regpatient a
          WHERE a.is_inpatient='t' AND a.is_in_dept='f' AND a.bill_status<>2 AND
             DATE(a.reg_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}'
             AND a.regpid NOT IN (
               SELECT x.regpid
               FROM ob_order x,regpatient y
               WHERE x.regpid=y.regpid
                   AND date(x.tgl_bersalin) BETWEEN '{$dt['start']}' AND '{$dt['end']}'
               )";
      $rs = $base->dbQuery($sql);   
      if($rs->EOF) $tpl->assign('ruw','');
      else {
        $tpl->assign('KOSONG' , '');
        while(!$rs->EOF)
        {
          $sqlpasien="SELECT b.pid,b.sex FROM person b WHERE b.pid={$rs->fields['pid']}";
          $rspasien = $base->dbquery($sqlpasien);
          $rm = ' ('.$this->get_medical_record_id($rs->fields['pid']).')';
          $tpl->assignDynamic('ruw', array(
            'BGCOLOR'   =>  '#EEEEEE',
            'VNO'     =>  $no,
            'VTGL'      =>  $d->dbtstamp2string($rs->fields['reg_date']),
            'VJAM'      =>  substr($rs->fields['reg_date'],11,5),
            'VSEX'      =>  $this->get_sex_image($rspasien->fields['sex']),
            'SEX_NM'      =>  $base->getLang($this->get_sex($rspasien->fields['sex'])),
            'VNM_PASIEN'  =>  $this->_get_patient_name($base,$rs->fields['pid']) . $rm,
            'VNM_DOKTER'  =>  $rs->fields['doctor'],
            'VDIAGNOSE'   =>  $rs->fields['referrer_notes'],
            'regpid'    =>  $rs->fields['regpid'],
            'pid'     =>  $rs->fields['pid'],
            'sid'     =>  MYSID
          ));
          
          $no++;
          $tpl->parseConcatDynamic('ruw');
          $rs->moveNext();
        }
      }
      
      $tpl->assign('PREVNEXT', '');
    }
    else {
      $tpl->assign('ruw','');
    }
    /* ----  Terdakwa : Haekal ---- */
    
    $tpl->assign(array(
      'KETERANGAN'=>$base->getlang('KETERANGAN'),
      'Pasien_ODC'=>$base->getlang('Pasien ODC'),
      'Fungsi'=>$base->getlang('FUNGSI'),
      ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_pasien_operasi_old_2($base)/*{{{*/
  {
#$base->db->debug = true;
    if($this->get_var('batal')!='')
    {
      unset($_SESSION['tambahalat1']);
      unset($_SESSION['tambahalat2']);
      unset($_SESSION['tambahalat3']);
      unset($_SESSION['tambahalat4']);
    }

    
    $tpl=$base->_get_tpl('list_pasien_operasi.html');
    $d = new dateparse;
    $ruang=$this->get_var('ruang');
    //$url="liat_semua&ruang=".$ruang."&".MYSID;
    $url="list_pasien_operasi&view=all&ruang=".$ruang."&".MYSID;
    $url2="list_pasien_operasi&ruang=".$ruang."&".MYSID;
    $tplatas =& $tpl->defineDynamicBlock('row');
    $tplbawah =& $tplatas->defineDynamicBlock('rowbantu');
    $tplbawah_anas =& $tplatas->defineDynamicBlock('rowbantu_anas');
    $tpl->assign(array(
              'TITLE'=>$base->getLang('Patient List of') ." ". strtoupper($ruang) ." ". $base->getLang('Room'),
              'NO'=>$base->getLang('No'),
              'TGL'=>$base->getLang('Tanggal operasi'),
              'JAM'=>$base->getLang('Jam'),
              'NM_PASIEN'=>$base->getLang('Nama Pasien'),
              'NM_DOKTER'=>$base->getLang('Dokter Rawat'),
              'NM_DOKTER_PEMBANTU'=>$base->getLang('Dokter Bedah'),
              'NM_DOKTER_PEMBANTU_ANAS'=>$base->getLang('Dokter Anasthesi'),
              'NM_DANASTHESI'=>$base->getLang('Dokter Anasthesi'),
              'VACT'        =>  '?mod=list_pasien_operasi&ruang='.$ruang.'&'.MYSID,
              'VMOD'        =>  'list_pasien_operasi',
              'VRUANG'      =>  $ruang,
              'CARI'        =>  $base->getLang('Cari'),
              'SUBMIT'=>$base->getLang('Tampilkan Semua List Pasien Operasi'),
              //'URL1'=>$url,
              //'URL2'=>$url2,
              'SID'=>MYSID
            ));
  
  //Untuk Akomodir Delete list OK only by admin  (antio)
  $loginid = $_SESSION['userdata']->login_id;
  $sqladmin = "select a.is_admin from web_users a where a.login_id= ".$loginid;
  $admin = $base -> dbQuery($sqladmin);
  $isadmin = $admin->fields['is_admin'];
    
  $dt = $this->fill_date_options($base,$tpl);
  
    // qury list pasien
    if($this->get_var('view')=="all")
    {
      $add_sql="";
      $tpl->assign('URL1' , $url2);
    }
    else
    {
      $add_sql="AND (a.tgl_selesai IS NULL OR b.is_discharged='f')";
      $tpl->assign('URL1' , $url);
    }
    if($ruang=="vk")
    {
      $sql="SELECT * FROM (
              (SELECT a.oboid AS ooid,a.regpid,a.handle_by AS doctor_id,a.tgl_bersalin AS tgl_operasi,NULL AS log_operasi
                  ,NULL as peid,(CASE WHEN (b.current_dept_nr=26) THEN TRUE ELSE FALSE END) AS is_odc,a.create_time AS tgl_pesan,b.pid AS pid,'f' AS is_perjanjian
              FROM ob_order a,regpatient b
              WHERE a.regpid=b.regpid)
              UNION ALL
              (SELECT x.povid AS ooid,y.regpid AS regpid,x.doctor_id,x.tgl_operasi,x.log_operasi
                  ,x.peid,(CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc,x.tgl_pesan,y.pid AS pid,'t' AS is_perjanjian
              FROM perjanjian_ok_vk x,perjanjian y
              WHERE x.peid=y.peid AND tipe_operasi=2 AND x.is_valid='f')
        
        UNION ALL
        (SELECT a.regpid as ooid, a.regpid, a.doctor_id, a.reg_date as tgl_operasi
            , a.referrer_notes as log_operasi, -1 as peid, NULL as is_odc
            , a.reg_date as tgl_pesan, a.pid, 'f' AS is_perjanjian
             FROM regpatient a
             WHERE a.is_discharged='f' AND a.illnes_category=6
                   AND a.regpid NOT IN (
                                    SELECT a.regpid
                                    FROM ob_order a,regpatient b
                                    WHERE a.regpid=b.regpid
                                       )
             )
        
            ) AS TBL 
      WHERE date(tgl_operasi) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
            ORDER BY tgl_operasi";
    }
    else
    {
      $sql="SELECT * FROM ((SELECT a.ooid,a.regpid,a.doctor_id,a.tgl_operasi AS tgl_operasi,a.log_operasi
                  ,NULL AS peid,a.is_odc,a.tgl_pesan,b.pid,'f' AS is_perjanjian,a.tgl_selesai AS tgl_selesai
            FROM or_order a,regpatient b
            WHERE a.regpid=b.regpid AND a.orrid='1'
                $add_sql)
            UNION ALL
            (SELECT x.povid AS ooid,y.regpid AS regpid,x.doctor_id,x.tgl_operasi AS tgl_operasi,x.log_operasi
                  ,x.peid AS peid,(CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc,x.tgl_pesan,y.pid AS pid,'t' AS is_perjanjian
          ,NULL AS tgl_selesai
            FROM perjanjian_ok_vk x,perjanjian y
            WHERE x.peid=y.peid AND tipe_operasi=1 AND x.is_valid='f')
      
      UNION ALL
            (SELECT a.regpid as ooid, a.regpid, a.doctor_id, a.reg_date as tgl_operasi
            , a.referrer_notes as log_operasi, -1 as peid, NULL as is_odc
            , a.reg_date as tgl_pesan, a.pid, 'f' AS is_perjanjian,NULL AS tgl_selesai
             FROM regpatient a
             WHERE a.is_discharged='f' AND a.illnes_category=5 
                   AND a.regpid NOT IN (
                                    SELECT a.regpid
                                    FROM or_order a,regpatient b
                                    WHERE a.regpid=b.regpid AND a.orrid='1'
                                           AND (a.tgl_selesai IS NULL OR b.is_discharged='f')
                                       )
             )
      
      ) AS TBL
      WHERE date(tgl_operasi) BETWEEN '{$dt['start']}' AND '{$dt['end']}' 
            ORDER BY tgl_operasi";
    }
    #echo '<pre>'.$sql."<pre><br>";
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    
    $l = "";
    $links = $p->getlinks("all", "on");
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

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
    $kosong = ($ooid != '0')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='7'><center><font color='#6A6A6A'>".$base->getLang('Tidak ada data')." !</font></center></td></tr>": "";
    if ($rs->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    
    $no=1;
    $bgcolor="";
    while (!$rs->EOF)
    {
      //$dept_nr=$rs->fields['current_dept_nr'];
      //$dept_code=$base->dbGetOne("SELECT dept_code FROM department WHERE did='$dept_nr'");
      if($rs->fields['is_perjanjian']=='t')
      {
        $bgcolor="#FF9966";
      }
      
      $ooid=$rs->fields['ooid'];
      if($rs->fields['pid']!="")
      {
        $sqlpasien="SELECT b.pid,b.sex FROM person b WHERE b.pid={$rs->fields['pid']}";
        $rspasien = $base->dbquery($sqlpasien);
        $sex = $rspasien->fields["sex"];
        $nama_pasien = $this->_get_patient_name($base,@intval($rspasien->fields['pid']));
        $VURL_ID = '?mod=patient_select&cmd=view_detail&pid='.$rspasien->fields['pid'].'&cmd=view_detail&'.MYSID.'';
      }
      else
      {
        $sqlpasien="SELECT * FROM perjanjian WHERE peid={$rs->fields['peid']}";
        $rspasien = $base->dbquery($sqlpasien);
        $nama_pasien = $rspasien->fields["nama"];
        $sex = $rspasien->fields["sex"];
        $VURL_ID ='#';
      }
      
      if ($sex=='m')
      {
        $hide = "display:none;";
      }
      
      $sqlbantu="SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']} and is_anastesi='f'";
      $rsbantu = $base->dbquery($sqlbantu);
      $sqlbantu_anas="SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']}and is_anastesi='t'";
      $rsbantu_anas = $base->dbquery($sqlbantu_anas);
      //$sqlooa= "SELECT ooaid FROM or_order_alat WHERE regpid={$rs->fields['regpid']}";
      //$rsooa=$base->dbquery($sqlooa);
      //$ooaid=$rsooaid->fields['ooaid'];

      /*-------- Dadan(Pak EPi) : Hide Fungsi Delete --------*/
      
      if($isadmin == 't')
      {
        $delete = '<img src="images/icon/cancel_admission.gif" Title="'.$base->getLang('Pembatalan Operasi').'!" border=0 onClick="return confirm(\'Hapus Data Operasi?\');">';
      }
      else
      {
        $delete = '';
      }
      /*-----------------------------------------------------*/
      
      $tpl->assign('KOSONG' ,'');
      //Kondisi untuk pasien perjanjian operasi/VK, tombol fungsi di ganti.
      if(($rs->fields['is_perjanjian']=='f') && ($this->get_var('view_only')!="yes"))
      {     
        if($ruang=='vk')
        {
          if($rs->fields['peid']!=-1) {
            $vcheck = '<a href=?mod=patient_persalinan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&action=edit&'.MYSID.' onClick="popFullScreen(this.href);return false;"><img src="images/icon/note.gif" alt="Edit" border="0"></a>';
            
            #$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" style="margin-bottom:2px;" value=" '.$base->getLang('Anasthesy Record').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=operasi_nursing_notes&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&'.MYSID.'\',\'anasthesy\',800,600,\'yes\');return false;" /><br>';
            
            #$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" style="margin-bottom:2px;" value=" '.$base->getLang('Obgyn Record').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=form_obgyn_report&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&oboid='.$rs->fields['ooid'].'&'.MYSID.'\',\'obgyn\',800,600,\'yes\');return false;" /><br>';
            
            #$vcheck .= '&nbsp;&nbsp;<input type="button" name="Button" class="buttons" value=" '.$base->getLang('Laporan Persalinan').' " onClick="NewWindow(\'?mod=dok_keperawatan&cmd=laporan_persalinan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&viewonly=no&'.MYSID.'\',\'neonatal\',1024,800,\'yes\',\'yes\');return false;" />';
            
            $delete = '';
            $vimg_cat_ot='';
            $vimg_add_ot='';
            $tpl->assign('DISPLAY' ,'');
            $img_bd = ''; //
          } 
          else 
          {
            $vcheck = '<input name="button" type="button" value=" '.$base->getLang('ORDER VK').' " class="buttons" onClick="NewWindow(\'?mod=patient_persalinan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&'.MYSID.'\',\'ob_insert\',\'1024\',\'768\',\'yes\');return false;" />';
            $delete = '';
            $vimg_cat_ot='';
            $vimg_add_ot='';
            $tpl->assign('DISPLAY' ,'');
            $img_bd = ''; //
          }
        }
        else
        {     
          if($rs->fields['peid']!=-1) {
            $vcheck = '<a href="?mod=update_or_order&ruang='.$ruang.'&'.MYSID.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'" onClick="NewWindow(this.href,\'or_update\',\'470\',\'280\',\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Tanggal Selesai Operasi').'!" border=0></a>';
            if($rs->fields['tgl_selesai']!='') $vcheck = '';
            $delete = $delete;
            $vimg_cat_ot='<img src="images/icon/statbel2.gif" title="'.$base->getLang('Data Operasi').'" border="0">';
            $vimg_add_ot='<img src="images/icon/note.gif" title="'.$base->getLang('Informasi Tindakan Operasi').'" border="0">';
            $tpl->assign('DISPLAY' ,'');
            $img_bd = '<img src="images/icon/processed.gif" title="'.$base->getLang('Data Kelahiran Bayi').'" border="0">'; //
          } else {
            $vcheck = '<input name="button" type="button" value=" '.$base->getLang('ORDER OK').' " class="buttons" onClick="NewWindow(\'?mod=ruang_operasi_order&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&backmod=t&'.MYSID.'\',\'or_insert\',\'800\',\'600\',\'yes\');return false;" />';
            $delete = '';
            $vimg_cat_ot='';
            $vimg_add_ot='';
            $tpl->assign('DISPLAY' ,'');
            $img_bd = ''; //
          }
        }
      }
      elseif($this->get_var('view_only')=="yes")//kondisi untuk menampilkan list jadwal pasien operasi di addmission
      {
        $vcheck = '';
        $delete =  '';
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'none');
    $img_bd = ''; //
      }
      else //kondisi appointment OK/VK
      {
        if($rs->fields['regpid']=="")//Belum punya regpid berarti belum daftar ulang
        {
          $vcheck = '<i>Appointment</i>';
        }
        else //kalau sudah daftar ulang & punya regpid, maka ada tombol untuk validasi perjanjian OK/VK
        {
          if($ruang=='vk')
              $vcheck = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="window.location.replace(\'?mod=patient_persalinan_validate&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&peid='.$rs->fields['peid'].'&action=new&'.MYSID.'\');" ';
          else
            $vcheck = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="window.location.replace(\'?mod=order_or&cmd=real_order_add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\');" ';
        }
        $delete = $delete;
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'');
        $img_bd = ''; //
      }
        $rm = ' ('.$this->get_medical_record_id($rs->fields['pid']).')';
            
      $tpl->assignDynamic('row',array(
        'VTGL'=>$d->dbtstamp2string($rs->fields['tgl_operasi']),
        'VJAM'=>substr($rs->fields['tgl_operasi'],11,5),
        //'VNM_PASIEN'=>$this->_get_patient_name($base,@intval($rspasien->fields['pid'])),
        'VNM_PASIEN'=>$nama_pasien.$rm,
        'VSEX'=>$this->get_sex_image($rspasien->fields['sex']),
        'SEX_NM'  => $base->getLang($this->get_sex($rspasien->fields['sex'])),
        'VNM_DOKTER'=>$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
        'CHECK' =>$vcheck,  
        'URL_ID'  =>$VURL_ID, 
        'HREF'=>"?mod=delete_or_order&".MYSID."&regpid=".$rs->fields['regpid']."&ooid=".$rs->fields['ooid']."&from=".$ruang."",
        'BGCOLOR'=>$bgcolor,
        'DEL'=>$delete,
        'VNO'=>$no,
        'VDIAGNOSE'=>$rs->fields['log_operasi'],
        'IMG_CAT_OT'=>$vimg_cat_ot,
        'IMG_ADD_OT'=>$vimg_add_ot,
        'PID'=> $rs->fields['pid'],
        'REGPID'=>$rs->fields['regpid'],
        'Apakah_data_Operasi_akan_dihapus?'=>$base->getLang('apakah data operasi akan dihapus'),
        'OOID'=>$ooid,
        'HIDEN'=>$hide,
        'IMG_BD'  =>  $img_bd,
        ));
                
                $bgcolor = "";
                $hide="";

      if ($rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
        'VNM_DOKTER_PEMBANTU'=>'',
        'NODP'=>''
        ));
      }
      if ($rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS'=>'',
        'NODP'=>''
        ));
      }
      $nodp=1;
      while (!$rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
        'VNM_DOKTER_PEMBANTU'=>$this->_get_doctor_name($base,@intval($rsbantu->fields['doctor_id'])).'<br>',
        'NODP'=>$nodp.'.'
        ));
        $nodp=$nodp+1;
        $tplatas->parseConcatDynamic('rowbantu');
        $rsbantu->moveNext();
      }
      $no_anas =1;
      while (!$rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS'=>$this->_get_doctor_name($base,@intval($rsbantu_anas->fields['doctor_id'])).'<br>',
        'NODP'=>$no_anas.'.'
        ));
        $no_anas++ ;
        $tplatas->parseConcatDynamic('rowbantu_anas');
        $rsbantu_anas->moveNext();
      }
      $tpl->parseConcatDynamic('row');
      $tplbawah->emptyparsedpage();
      $tplbawah_anas->emptyparsedpage();
      $rs->moveNext();
      $no=$no+1;
    }
    
    /* ----  Terdakwa : Haekal ---- */
    $tpl->defineDynamicBlock('ruw');
    if($ruang=="vk")
    {     
      $sql = "SELECT a.regpid, a.pid, get_doctor_name(a.doctor_id) as doctor
               , a.referrer_notes, a.reg_date
          FROM regpatient a
          WHERE a.is_inpatient='t' AND a.is_in_dept='f' AND a.bill_status<>2 AND
             DATE(a.reg_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}'
             AND a.regpid NOT IN (
               SELECT x.regpid
               FROM ob_order x,regpatient y
               WHERE x.regpid=y.regpid
                   AND date(x.tgl_bersalin) BETWEEN '{$dt['start']}' AND '{$dt['end']}'
               )";
      $rs = $base->dbQuery($sql);   
      if($rs->EOF) $tpl->assign('ruw','');
      else {
        $tpl->assign('KOSONG' , '');
        while(!$rs->EOF)
        {
          $sqlpasien="SELECT b.pid,b.sex FROM person b WHERE b.pid={$rs->fields['pid']}";
          $rspasien = $base->dbquery($sqlpasien);
          $rm = ' ('.$this->get_medical_record_id($rs->fields['pid']).')';
          $tpl->assignDynamic('ruw', array(
            'BGCOLOR'   =>  '#EEEEEE',
            'VNO'     =>  $no,
            'VTGL'      =>  $d->dbtstamp2string($rs->fields['reg_date']),
            'VJAM'      =>  substr($rs->fields['reg_date'],11,5),
            'VSEX'      =>  $this->get_sex_image($rspasien->fields['sex']),
            'SEX_NM'      =>  $base->getLang($this->get_sex($rspasien->fields['sex'])),
            'VNM_PASIEN'  =>  $this->_get_patient_name($base,$rs->fields['pid']) . $rm,
            'VNM_DOKTER'  =>  $rs->fields['doctor'],
            'VDIAGNOSE'   =>  $rs->fields['referrer_notes'],
            'regpid'    =>  $rs->fields['regpid'],
            'pid'     =>  $rs->fields['pid'],
            'sid'     =>  MYSID
          ));
          
          $no++;
          $tpl->parseConcatDynamic('ruw');
          $rs->moveNext();
        }
      }
      
      $tpl->assign('PREVNEXT', '');
    }
    else {
      $tpl->assign('ruw','');
    }
    /* ----  Terdakwa : Haekal ---- */
    
    $tpl->assign(array(
      'KETERANGAN'=>$base->getlang('KETERANGAN'),
      'Pasien_ODC'=>$base->getlang('Pasien ODC'),
      'Fungsi'=>$base->getlang('FUNGSI'),
      ));
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_update_ob_order ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('tgl_ob_sls.html');

    $d = New DateParse;
    $orvkid = $this->get_var('orvkid');
    $regpid = $this->get_var('regpid');

    $yy = $d->get_combo_option_year(date('Y'), date('Y') - 1, date('Y'));
    $mm = $d->get_combo_option_month_long(date('m'));
    $dd = $d->get_combo_option_date(date('d'));
    $hh = $d->get_combo_option_hour(date('H'));
    $ii = $d->get_combo_option_minute(date('i'));

    $sqlor = "SELECT * FROM ob_order_vk WHERE orvkid = $orvkid AND regpid = ".$regpid;
    $rsor = $base->dbQuery($sqlor);

    $sqlpasien = "SELECT * FROM regpatient WHERE regpid = ".$rsor->fields['regpid'];
    $rspasien = $base->dbQuery($sqlpasien);

    $tpl->assign(array(
      'TGL_SLS'   => $base->getLang('Tanggal Selesai Bersalin'),
      'JAM_SLS'   => $base->getLang('Jam'),
      'NP'      => $base->getLang('Nama Pasien'),
      'ND'      => $base->getLang('Dokter Penanggung Jawab'),
      'SUBMIT'    => $base->getLang('Pasien Selesai Bersalin'),
      'BATAL'     => $base->getLang('Batal'),
      'DATA_OPERASI'  => $base->getLang('Data Bersalin'),
      'RUANG'     => $ruang,
      'VTGL_MULAI'  => $d->dbtstamp2stringlong($rsor->fields['tanggal_order'].' '.$rsor->fields['jam_order']),
      'VTGL_SLS'    => $d->dbtstamp2string(date("Y-m-d")),
      'VJAM_SLS'    => date("H:i"),
      'VNP'     => $this->_get_patient_name($base, @intval($rspasien->fields['pid'])),
      'VND'     => $this->_get_doctor_name($base, @intval($rsor->fields['doctor_id'])),
      'ORVKID'    => $rsor->fields['orvkid'],
      'REGPID'    => $rsor->fields['regpid'],
      'YY'      => $yy,
      'MM'      => $mm,
      'DD'      => $dd,
      'HH'      => $hh,
      'II'      => $ii,
      'SID'     => MYSID
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_act_update_ob_order ($base) /*{{{*/
  {
    $orvkid = $this->get_var('orvkid');
    $regpid = $this->get_var('regpid');
    $modify_id = $_SESSION['userdata']->pid;
        $tgl_selesai = $this->P['yy']."-".$this->P['mm']."-".$this->P['dd']." ".$this->P['hh'].":".$this->P['ii'].":00";

    $sql = "UPDATE ob_order_vk SET tgl_selesai = '".$tgl_selesai."', modify_id = '$modify_id', modify_time = 'NOW()' WHERE orvkid = $orvkid AND regpid = ".$regpid;
    $rs = $base->dbquery($sql);

    die("<script language='Javascript'>
        window.opener.location.reload();
        window.close();
      </script>");
  } /*}}}*/

  function sub_update_or_order($base)/*{{{*/
  {
    $tpl=$base->_get_tpl('tgl_or_sls.html');
    $d = new dateparse;
    $ooid=$this->get_var('ooid');
    $regpid=$this->get_var('regpid');
    $ruang=$this->get_var('ruang');
    $tpl->assign(array(
                        'TGL_SLS'=>$base->getLang('Tanggal Selesai Operasi'),
                        'JAM_SLS'=>$base->getLang('Jam Keluar Kamar Pemulihan'),
                        'NP'=>$base->getLang('Nama Pasien'),
                        'ND'=>$base->getLang('Dokter Penanggung Jawab'),
                        'SUBMIT'=>$base->getLang('Pasien Selesai Operasi'),
                        'BATAL'=>$base->getLang('Batal'),
                        'DATA_OPERASI'=>$base->getLang('DATA OPERASI'),
                        'RUANG'=>$ruang,
                        'SID'=>MYSID
                        ));
    
    $yy = $d->get_combo_option_year(date('Y'),date('Y')-1,date('Y'));
    $mm = $d->get_combo_option_month_long(date('m'));
    $dd = $d->get_combo_option_date(date('d'));
    $hh = $d->get_combo_option_hour(date('H'));
    $ii = $d->get_combo_option_minute(date('i'));
    $sqlor="SELECT * FROM or_order WHERE ooid='{$ooid}' AND regpid='{$regpid}'";
    $rsor = $base->dbquery($sqlor);
    $sqlpasien="SELECT * FROM regpatient WHERE regpid={$rsor->fields['regpid']}";
    $rspasien = $base->dbquery($sqlpasien);
    $tpl->assign(array(
                        'VTGL_MULAI'  => $d->dbtstamp2stringlong($rsor->fields['tgl_operasi']),
                        'VTGL_SLS'=>$d->dbtstamp2string(date("Y-m-d")),
                        'VJAM_SLS'=>date("H:i"),
                        'VNP'=>$this->_get_patient_name($base,@intval($rspasien->fields['pid'])),
                        'VND'=>$this->_get_doctor_name($base,@intval($rsor->fields['doctor_id'])),
                        'OOID'=>$rsor->fields['ooid'],
                        'REGPID'=>$rsor->fields['regpid'],
                        
                        'YY'  => $yy,
                        'MM'  => $mm,
                        'DD'  => $dd,
                        'HH'  => $hh,
                        'II'  => $ii,
                      ));
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_update_or_order($base)/*{{{*/
  {
    $ooid=$this->get_var('ooid');
    $regpid=$this->get_var('regpid');
    $ruang=$this->get_var('ruang');
    $modify_id=$_SESSION['userdata']->pid;

    # tombol_batal_selesai
    $batal = $this->get_var('batal','');

    #if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
    #$base->db->beginTrans();
        $tgl_selesai = $this->P['yy']."-".$this->P['mm']."-".$this->P['dd']." ".$this->P['hh'].":".$this->P['ii'].":00";    
    $sql="UPDATE or_order SET tgl_selesai='".$tgl_selesai."',modify_id='{$modify_id}',modify_time=now() WHERE ooid='{$ooid}' AND regpid='{$regpid}'";

    # tombol_batal_selesai
    if ( $batal == 'yes' )
    {
      $sql="UPDATE or_order SET tgl_selesai=NULL,modify_id='{$modify_id}',modify_time=now() WHERE ooid='{$ooid}' AND regpid='{$regpid}'";
    }

    $rs=$base->dbquery($sql);
    #$base->db->rollbackTrans();
        /*die("<script language='Javascript'>window.opener.location.replace('?mod=list_pasien_operasi&ruang=".$ruang."&".MYSID."');window.close();</script>");*/
    die("<script language='Javascript'>
            window.opener.location.reload();
            window.close();
          </script>");
  }/*}}}*/

#SEMENTARA FUNGSI DIBAWAH INI (sub_liat_semua($base))TIDAK TERPAKAI
  function sub_liat_semua($base)/*{{{*/
  {
    $tpl=$base->_get_tpl('list_pasien_operasi.html');
    $d = new dateparse;
    $ruang=$this->get_var('ruang');
    $tplatas =& $tpl->defineDynamicBlock('row');
    $tplbawah =& $tplatas->defineDynamicBlock('rowbantu');
    $tplbawah_anas =& $tplatas->defineDynamicBlock('rowbantu_anas');
    $tpl->assign(array(
      'TITLE'=>$base->getLang('List Pasien of') . strtoupper($ruang) . $base->getLang('Room'),
      'NO'=>$base->getLang('No'),
      'TGL'=>$base->getLang('Tanggal Operasi'),
      'JAM'=>$base->getLang('Jam'),
      'NM_PASIEN'=>$base->getLang('Nama Pasien'),
      'NM_DOKTER'=>$base->getLang('Nama Dokter'),
      'NM_DOKTER_PEMBANTU_ANAS'=>$base->getLang('Dokter Anasthesi'),
      'NM_DOKTER_PEMBANTU'=>$base->getLang('Dokter Pembantu'),
      'SUBMIT'=>$base->getLang('Tampilkan List Pasien Operasi'),
      'KETERANGAN'=>$base->getLang('keterangan'),
      'Pasien_ODC'=>$base->getLang('pasien odc'),
      'Fungsi'=>$base->getLang('FUNGSI'),
      'URL1'=>'',
      'URL2'=>"list_pasien_operasi&ruang=".$ruang."&".MYSID,
      'SID'=>SID,             
    ));
    if($ruang=="vk")
    {
      $sql="SELECT a.*,b.pid,b.current_dept_nr 
        FROM or_order a,regpatient b 
        WHERE a.regpid=b.regpid AND a.orrid='2' ORDER BY a.tgl_operasi
      ";
      //$sql="SELECT * FROM or_order WHERE orrid='2' ORDER BY tgl_operasi";
    }
    else
    {
      $sql="SELECT a.*,b.pid,b.current_dept_nr 
            FROM or_order a,regpatient b 
            WHERE a.regpid=b.regpid AND a.orrid='1' 
            ORDER BY a.tgl_operasi";
      //$sql="SELECT * FROM or_order WHERE orrid='1' ORDER BY tgl_operasi";
    }
    
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $ooid=$rs->fields['ooid'];
    $l = "";
    $links = $p->getlinks("all", "on");
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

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
    $kosong = ($ooid != '0')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='7'><center><font color='#6A6A6A'>Tidak ada data !</font></center></td></tr>": "";
    if ($rs->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    $no=1;
    $bgcolor="";
    while (!$rs->EOF)
    {
      $dept_nr=$rs->fields['current_dept_nr'];
      $dept_code=$base->dbGetOne("SELECT dept_code FROM department WHERE did='$dept_nr'");
      if($rs->fields['is_odc']=="t")
      {
        $bgcolor="#FF9966";
      }
      else
      {
        $bgcolor="#EEEEEE";
      }
      $sqlpasien="SELECT a.pid,b.sex FROM regpatient a,person b WHERE a.pid=b.pid and regpid={$rs->fields['regpid']}";
      $rspasien = $base->dbquery($sqlpasien);
      $sqlooa= "SELECT ooaid FROM or_order_alat WHERE regpid={$rs->fields['regpid']}";
      $rsooa=$base->dbquery($sqlooa);
      $ooaid=$rsooa->fields['ooaid'];
      $sqlbantu="SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']}and is_anastesi='f'";
      $rsbantu = $base->dbquery($sqlbantu);
      $sqlbantu_anas="SELECT * FROM or_order_dokter WHERE ooid={$rs->fields['ooid']}and is_anastesi='t'";
      $rsbantu_anas = $base->dbquery($sqlbantu_anas);
      $tpl->assign('KOSONG' ,'');
      //Kondisi untuk pasien perjanjian operasi/VK, tombol fungsi di ganti.
      if(($rs->fields['is_perjanjian']=='f') && ($this->get_var('view_only')!="yes"))
      {
        $vcheck = '<a href="?mod=update_or_order&ruang='.$ruang.'&'.MYSID.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'" onClick="NewWindow(this.href,\'or_update\',\'470\',\'180\',\'yes\');return false;"><img src="images/icon/discharge.gif" alt="'.$base->getLang('Tanggal Selesai Operasi').'!" border=0></a>';
        $delete = $delete;
        $vimg_cat_ot='<img src="images/icon/statbel2.gif" alt="Edit" border="0">';
        $vimg_add_ot='<img src="images/icon/note.gif" alt="Edit" border="0">';
        $tpl->assign('DISPLAY' ,'');
      }
      elseif($this->get_var('view_only')=="yes")//kondisi untuk menampilkan list jadwal pasien operasi di addmission
      {
        $vcheck = '';
        $delete = '';
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'none');
      }
      else //kondisi appointment OK/VK
      {
        $vcheck = '<i>Appointment</i>';
        $delete = '';
        $vimg_cat_ot='';
        $vimg_add_ot='';
        $tpl->assign('DISPLAY' ,'');
      }
      $delete = '<img src="images/icon/cancel_admission.gif" alt="'.$base->getLang('Pembatalan Operasi').'!" border=0>';
      
      if($rs->fields['tgl_selesai']=='')
      {
        $tpl->assignDynamic('row',array(
                      'VTGL'=>$d->dbtstamp2string($rs->fields['tgl_operasi']),
                      'VJAM'=>substr($rs->fields['tgl_operasi'],11,5),
                      'VNM_PASIEN'=>$this->_get_patient_name($base,@intval($rspasien->fields['pid'])),
                      'VNM_DOKTER'=>$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
                      'VSEX'=>$this->get_sex_image($rspasien->fields['sex']),
                      'SEX_NM'  => $base->getLang($this->get_sex($rspasien->fields['sex'])),
                      'CHECK' =>  $vcheck,
                      'DEL'=>$delete,
                      'HREF'=>"?mod=delete_or_order&SID&regpid=".$rs->fields['regpid']."&ooid=".$rs->fields['ooid']."&from=liat_semua",
                      'VNO'=>$no,
                      'VDIAGNOSE'=>$rs->fields['log_operasi'],
                      'IMG_CAT_OT'=>$vimg_cat_ot,
                      'IMG_ADD_OT'=>$vimg_add_ot,
                      'BGCOLOR'=>$bgcolor,
                      'REGPID'=>$rs->fields['regpid'],
                      'OOID'=>$ooid,
                      'OOAID'=>$ooaid
                      ));
      
      }
      else
      {
        $tpl->assignDynamic('row',array(
                      'VTGL'=>$d->dbtstamp2string($rs->fields['tgl_operasi']),
                      'VJAM'=>substr($rs->fields['tgl_operasi'],11,5),
                      'VNM_PASIEN'=>$this->_get_patient_name($base,@intval($rspasien->fields['pid'])),
                      'VSEX'=>$this->get_sex_image($rspasien->fields['sex']),
                      'SEX_NM'  => $base->getLang($this->get_sex($rspasien->fields['sex'])),
                      'VNM_DOKTER'=>$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
                      'CHECK' =>'',
                      'DEL'=>'',
                      'HREF'=>'',
                      'VNO'=>$no,
                      'VDIAGNOSE'=>$rs->fields['log_operasi'],
                      'IMG_CAT_OT'=>$vimg_cat_ot,
                      'IMG_ADD_OT'=>$vimg_add_ot,
                      'BGCOLOR'=>$bgcolor,
                      'REGPID'=>$rs->fields['regpid'],
                      'OOID'=>$rs->fields['ooid']
                      ));
        
      }
      
      if ($rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
                    'VNM_DOKTER_PEMBANTU'=>'',
                    'NODP'=>''
        
                    ));
      }
      if ($rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS'=>'',
        'NODP'=>''
        ));
      }
    
      $nodp=1;
      while (!$rsbantu->EOF)
      {
        $tplatas->assignDynamic('rowbantu',array(
                  'VNM_DOKTER_PEMBANTU'=>$this->_get_doctor_name($base,@intval($rsbantu->fields['doctor_id'])).'<br>',
                    'NODP'=>$nodp.'.'
                              ));
        $nodp=$nodp+1;
        $tplatas->parseConcatDynamic('rowbantu');
        $rsbantu->moveNext();
      }
      $no_anas =1;
      while (!$rsbantu_anas->EOF)
      {
        $tplatas->assignDynamic('rowbantu_anas',array(
        'VNM_DOKTER_PEMBANTU_ANAS'=>$this->_get_doctor_name($base,@intval($rsbantu_anas->fields['doctor_id'])).'<br>',
        'NODP'=>$no_anas.'.'
        ));
        $no_anas++ ;
        $tplatas->parseConcatDynamic('rowbantu_anas');
        $rsbantu_anas->moveNext();
      }
      $tpl->parseConcatDynamic('row');
      $tplbawah->emptyparsedpage();
      $tplbawah_anas->emptyparsedpage();
      $rs->moveNext();
      $no=$no+1;
      $tpl->assign('OOAID',$rsooa->fields['ooaid']);
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_delete_tindakan($base)/*{{{*/
  {
      //$base->db->debug = true;    
      $regpid = $this->get_var('regpid',0);
      $ooid = $this->get_var('ooid',0);
      $ootid = $this->get_var('ootid',0);
      $cek_bpid = '';
      if ($ootid == '') {
          die("<script language=\"javascript\">window.location.replace('?mod=detail_pasop&regpid={$regpid}&ooid={$ooid}&".MYSID."');</script>");
      }   
      
      //check kalo sudah di closed billnya, maka ga bisa edit ...
      $sql = "SELECT bpid FROM bill_patient_row 
          WHERE regpid=$regpid AND bphid=9 
              AND bill_id = (SELECT a.oodid FROM or_order_dokter a, or_order_tdk b
                WHERE a.status_dokter = 1 AND a.ooid = $ooid and a.ootid=b.ootid and a.ootid=$ootid limit 1)";
      $cek_bpid = $base->dbgetOne($sql);    
      
      if ($cek_bpid != ''){
        $this->tpl = $this->get_error_page_closed_bill($base);
        return;
      }
      
      $base->db->beginTrans();
      $base->kcfg['soft_error'] = true;
      $ok = true;
      
      $otdkid = $base->dbgetone("SELECT otdkid FROM or_order_tdk WHERE ootid = ".$ootid);
      
      # Delete Biaya Kamar Operasi
      $sql = "DELETE FROM bill_patient_row WHERE regpid=$regpid AND bphid=9 AND bill_id=$ooid AND base_id=$otdkid";
      $ok = $base->dbQuery($sql);

      # Delete Biaya2 Tim Dokter Operasi
      $sql = "SELECT oodid,doctor_id FROM or_order_dokter WHERE ooid=$ooid AND ootid=$ootid";
      $rs = $base->dbQuery($sql);   
      while(!$rs->EOF){       
        $oodid=$rs->fields['oodid'];
        $doctor_id=$rs->fields['doctor_id'];    
        
        $sql = "DELETE FROM bill_patient_row WHERE bill_id=$oodid AND (bphid=10 OR bphid=11) ";
        if($ok) $ok = $base->dbQuery($sql);
        else break;
        
        $rs->MoveNext();    
      }
      
      # DELETE BIAYA ALAT OPERASI
      $sql = "DELETE FROM or_order_alat WHERE regpid = $regpid AND ooid = $ooid AND ootid = $ootid";      
      if($ok) $ok = $base->dbQuery($sql);
            
      $sql = "DELETE FROM bill_patient_row WHERE bphid=12 AND bill_id= $ooid AND regpid = $regpid";     
      if($ok) $ok = $base->dbQuery($sql);
      
      # DELETE TINDAKAN OPERASI
      $sql = "DELETE FROM or_order_tdk WHERE ootid='$ootid'";
      if($ok) $ok = $base->dbquery($sql);
      
      $regpid=intval($this->get_var('regpid'));
      $diagnosa=$this->get_var('diagnosa');
      $modify_id=$_SESSION['userdata']->pid;
      $modify_time=date('Y-m-d H:i:s');
      $create_time=date('Y-m-d H:i:s');
      $create_id=$_SESSION['userdata']->pid;
      $diagnosa = $this->get_var('diagnosa');
      
      $rec = array();
      #$rec['hasil'] = $diagnosa;
      #$rec['is_valid'] = 't';
      #$rec['jam_lebih'] = $this->get_var('jam_lebih');   
      $rec['modify_id'] = $modify_id;
      $rec['modify_time'] = date('Y-m-d H:i:s');      
      $sql = "SELECT * FROM or_order WHERE ooid='$ooid'";   
      $rs = $base->dbquery($sql);
      
      $sql = $base->db->getUpdateSQL($rs,$rec);//die($sql);
      if($ok) $ok = $base->dbquery($sql);
      
      if(!$ok || $base->db->debug) {
          $base->db->rollBackTrans();
          
          if($base->db->debug==true) die('DEBUG');
          
          die("<script language=\"javascript\">
                alert(\"Error.\");
                window.location.replace('?mod=detail_pasop&regpid={$regpid}&ooid={$ooid}&".MYSID."');
              </script>");
      } else 
          $base->db->commitTrans();
          
      $base->kcfg['soft_error'] = false;
      
      //delete alkes odc
      #$sql = "DELETE FROM bill_patient_row WHERE regpid=$regpid AND bphid=16 AND bill_id=-1 AND title='$ootid' AND description='Biaya Alkes di ODC'";
      #$ok = $base->dbquery($sql);      
      
      //die();
      die("<script language=\"javascript\">window.location.replace('?mod=detail_pasop&regpid={$regpid}&ooid={$ooid}&".MYSID."');</script>");
  }/*}}}*/


  function sub_delete_or_order($base)/*{{{*/
  {   
    //$base->db->debug = true;
  
    $ooid=@intval($this->get_var('ooid'));
    $regpid=@intval($this->get_var('regpid'));
    $pid=@intval($this->get_var('pid'));
    //$from = $this->get_var('from');   
    //if($from=='ok') $from = 'ruang_operasi_order&page=operasi&pid='.$pid.'&regpid='.$regpid;
    $from = 'list_pasien_operasi&ruang='.$this->get_var('ruang').'&tgl1='.$this->get_var('tgl1').'&tgl2='.$this->get_var('tgl2').'&orrid='.$this->get_var('orrid').'&submit2='.$this->get_var('submit2');
    
    
    // BEGIN Haekal : delete perjanjian ok atau vk 
    $type = $this->get_var('type');   
    if($type!='')
    {
      $vtable = ($type=='ok') ? 'perjanjian_ok' : 'perjanjian_vk';
      $id = ($type=='ok') ? 'pe_ok_id' : 'pe_vk_id';
      $sqd = "DELETE FROM $vtable WHERE $id=".$ooid;
      $base->dbQuery($sqd);
      die("<script language=\"javascript\">
            window.location.replace('?mod=".$from."&".MYSID."');
          </script>");
    }
    // END Haekal : delete perjanjian ok atau vk

    //cek kalo udah bayar ga boleh edit ...
    //...cari dari or_order dulu:
    $sql = "SELECT bpid FROM bill_patient_row WHERE regpid=$regpid AND bphid=9 AND bill_id=$ooid";
    $cek_bpid = $base->dbgetOne($sql);
    if ($cek_bpid != '')
    {
      $this->tpl = $this->get_error_page_closed_bill($base);
      return;
    }
    //ga ada kamar operasi ? ... cari dari dokter operasi
    $sql = "SELECT * FROM or_order_dokter WHERE ooid=$ooid";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $sql1 = "SELECT bpid
        FROM bill_patient_row 
        WHERE (bphid=10 OR bphid=11) AND regpid=$regpid AND bill_id={$rs->fields['oodid']}";
      $cek_bpid = $base->dbgetOne($sql1);
      if ($cek_bpid != '') { //sudah di closed bill nya ...               
        $this->tpl = $this->get_error_page_closed_bill($base);
        return;
      }
      $rs->moveNext();
    }
    
    $sql = "SELECT oodid,doctor_id FROM or_order_dokter WHERE ooid=$ooid";
    $rs=$base->dbQuery($sql);
    while(!$rs->EOF){
      //print_r($rs->fields);
      $oodid=$rs->fields['oodid'];
      $doctor_id=$rs->fields['doctor_id'];          
      $sql = "DELETE FROM bill_patient_row WHERE bill_id=$oodid AND (bphid=10 OR bphid=11) AND doctor_id=$doctor_id";
      //echo $sql."<br>";
      $ex = $base->dbQuery($sql);
      $rs->MoveNext();    
    }   
    
    if($regpid && $ooid)
    {  // delete tabel or_order berdasarkan ooid & regpid
      $base->dbquery("delete from or_order where ooid='$ooid' and regpid ='$regpid'");
    }elseif($regpid != '' && $ooid == ''){
      $base->dbquery("update perjanjian_operasi set regpid = NULL where regpid ='$regpid'");
    }

    //die();
      die("<script language=\"javascript\">alert('Hapus data operasi berhasil');window.location.replace('?mod=".$from."&".MYSID."');</script>");
    }/*}}}*/
    
  // iwenk:
  function sub_select_dr_anastesi($base)/*{{{*/ 
  {   
    //$base->db->debug = true;
    $ooid=intval($this->get_var('ooid'));
    $oodid=intval($this->get_var('oodid'));
    $regpid=intval($this->get_var('regpid'));
    $pid=intval($this->get_var('pid'));
    $dr_ans=intval($this->get_var('dr_ans'));
    $create_time=date('Y-m-d H:i:s');
    $create_id=$_SESSION['userdata']->pid;    
    
    $rec['doctor_id']=$dr_ans;    
    
    if($this->get_var('act')==2){
      $rec['modify_id']=$create_id;
      $rec['modify_time']=$create_time;   
      $sql = "SELECT * FROM or_order_dokter WHERE ooid=$ooid AND oodid=$oodid ";
      $rs = $base->dbQuery($sql);
      $sql_edit = $base->db->getUpdateSQL($rs,$rec);
      //echo "$sql <br>";
      $ex_e = $base->dbQuery($sql_edit);
    }
    else{
      $rec['ooid']=$ooid;   
      $rec['is_anastesi']='t';    
      $rec['create_id']=$create_id;
      $rec['create_time']=$create_time;   
      $sql = "SELECT * FROM or_order_dokter WHERE 1=2";
      $rs = $base->dbQuery($sql);
      $sql_add = $base->db->getInsertSQL($rs,$rec);
      //echo "$sql <br>";
      $ex_a = $base->dbQuery($sql_add);
    }
    //die();
    die("<script language='JavaScript'> alert('".$base->getLang('Dokter anastesi sudah dipilih')."');window.location.replace('?mod=detail_pasop&regpid=".$regpid."&ooid=".$ooid."&".MYSID."'); </script>");
  }
  
  function sub_select_dr_assist($base)/*{{{*/
  {   
    //$base->db->debug = true;
    $ooid=intval($this->get_var('ooid'));
    $oodid=intval($this->get_var('oodid'));
    $regpid=intval($this->get_var('regpid'));
    $pid=intval($this->get_var('pid'));
    $dr_assist=intval($this->get_var('dr_assist'));
    $create_time=date('Y-m-d H:i:s');
    $create_id=$_SESSION['userdata']->pid;    
    
    $rec['doctor_id']=$dr_assist;   
    
    if($this->get_var('act')==2) // EDIT dokter pembantu
    {
      $rec['modify_id']=$create_id;
      $rec['modify_time']=$create_time;   
      $sql = "SELECT * FROM or_order_dokter WHERE ooid=$ooid AND oodid=$oodid ";
      $rs = $base->dbQuery($sql);
      $sql_edit = $base->db->getUpdateSQL($rs,$rec);
      //echo "$sql <br>";
      $ex_e = $base->dbQuery($sql_edit);
    }
    else{ // INSERT dokter pembantu
      $rec['ooid']=$ooid;   
      $rec['is_asisten']='t';   
      $rec['create_id']=$create_id;
      $rec['create_time']=$create_time;   
      $sql = "SELECT * FROM or_order_dokter WHERE 1=2";
      $rs = $base->dbQuery($sql);
      $sql_add = $base->db->getInsertSQL($rs,$rec);
      //echo "$sql <br>";
      $ex_a = $base->dbQuery($sql_add);
    }
    //die();
    die("<script language='JavaScript'> alert('".$base->getLang('Dokter asisten sudah dipilih')."');window.location.replace('?mod=detail_pasop&regpid=".$regpid."&ooid=".$ooid."&".MYSID."'); </script>");
  }
  
  
  function sub_detail_pasop($base)/*{{{*/
  {
    //if($_SESSION['userdata']->pid==1)$base->db->debug = true;
        /*
        print_r($this->Q);echo "<br>\r\n";
        print_r($this->P);
        exit;
        */

    $dp = new dateparse;

    $tpl=$base->_get_tpl('detail_pasop.html');
    $tpl->defineDynamicBlock(array('bedah','anas','row1','row0','resep'));
    $ooid=intval($this->get_var('ooid'));
    $regpid=intval($this->get_var('regpid'));
    $pid = $base->dbgetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
    $act = $this->get_var('act');
    $ooaid = $this->get_var('ooaid');
    $oodid = $base->dbgetOne("SELECT oodid FROM or_order_dokter WHERE ooid=".$ooid." AND is_anastesi='t'");
    $oodid_assist = $base->dbgetOne("SELECT oodid FROM or_order_dokter WHERE ooid=".$ooid." AND is_anastesi='f' AND is_asisten='t'");

    $mdl = $this->get_var('mdl'); # myTask : penunjang lainnya
    # myTask : penunjang lainnya
    if ( $mdl )
    {
      $osjid = $base->dbGetOne("SELECT osjid FROM or_sub_jenis WHERE code = '$mdl'");
      if ( !$osjid ) { $osjid = 0; }
    }
    
    // BEGIN HAEKAL : 13 November 2007
    // Jika Bagian Keuangan Sudah Mengkonfirmasi Billing Pasien Maka Dari Itu Untuk Tambah Data 
    // Yang Berhubungan Ke Billing Sudah TIdak Bisa Dilakukan
    if($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
    {
      $tpl->assign('DISABLE', 'onload="return disable_form(document.all);"');
      $tpl->assign('DISABLE_TDK', "alert('{ANDA_TIDAK_BISA_MENAMBAHKAN_OPERASI} {TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN} {SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN} !'); return false;");
      $tpl->assign('ISDISABLE', "t");
    }
    else
    {
      $tpl->assign('DISABLE', '');
      $tpl->assign('DISABLE_TDK', '');
      $tpl->assign('ISDISABLE', "f");
    }
    // END HAEKAL : 13 November 2007
    
    // delete dr_anatesi
    // Modified by dadan. 2007-11-07
    if($this->get_var('del_anst')=="t"){
      $sql_d = array();
      $sql_d[] = "DELETE FROM or_order_dokter WHERE ooid=".$ooid." AND is_anastesi='t'";
      $sql_d[] = "DELETE FROM bill_patient_row WHERE regpid=".$regpid." AND bill_id=".$oodid." AND bphid=11";
      $base->db->beginTrans();
      $base->kcfg['soft_error'] = true;
      foreach($sql_d as $k => $v)
      {
        $ok = $base->dbQuery($v);
        if(!$ok)
        {
          $base->db->rollBackTrans();
          $err = "window.alert('Ada Kesalahan. hapus dibatalkan !\\n".$v."');";
        }
      }
      if($ok)
        $base->db->commitTrans();
      
      die("<script language='JavaScript'>".$err."window.location.replace('?mod=detail_pasop&regpid=".$regpid."&ooid=".$ooid."&".MYSID." ');</script>");
    }
    
    // delete dr_asisten
    // Modified by dadan. 2007-11-07
    if($this->get_var('del_assist')=="t"){
      $sql_d = array();
      $sql_d[] = "DELETE FROM or_order_dokter WHERE ooid=".$ooid." AND is_anastesi='f' AND is_asisten='t'";
      $sql_d[] = "DELETE FROM bill_patient_row WHERE regpid=".$regpid." AND bill_id=".$oodid_assist." AND bphid=10";
      $base->db->beginTrans();
      $base->kcfg['soft_error'] = true;
      foreach($sql_d as $k => $v)
      {
        $ok = $base->dbQuery($v);
        if(!$ok)
        {
          $base->db->rollBackTrans();
          $err = "window.alert('Ada Kesalahan. hapus dibatalkan !\\n".$v."');";
        }
      }
      if($ok)
        $base->db->commitTrans();
      
      die("<script language='JavaScript'>".$err."window.location.replace('?mod=detail_pasop&regpid=".$regpid."&ooid=".$ooid."&".MYSID." ');</script>");
    }     
    
    /*--------------------- STart dokter Annastesi -----------------------*/
    // cek dokter anastesi
    $sql="SELECT a.oodid,b.name_real,a.doctor_id FROM or_order_dokter a, person b 
      WHERE ooid=$ooid AND is_anastesi='t' AND a.doctor_id = b.pid
    ";
    //echo "<pre>".$sql."</pre>";
    $rs_ans = $base->dbQuery($sql);   
    if($rs_ans->fields['oodid']!="" ){      
      if($this->get_var('dr_anst')!=''){
        $anst = $this->get_var('dr_anst');          
        $tpl->assign(array(
          'OODID' => $rs_ans->fields['oodid'],
          'DR_ANST_SAVED' => $this->get_var('dr_anst'),
          'DISP' => '',
          'DISP2' => 'none',
          'ACT' => '2',
          'VDOKTER_ANS' => $rs_ans->fields['name_real'],
          'DR_ANST' => $rs_ans->fields['doctor_id'],
        ));   
      }
      else{
        $anst = $rs_ans->fields['doctor_id'];
        $tpl->assign(array(
          'DR_ANST_SAVED' => $rs_ans->fields['doctor_id'],
          'OODID'   => '',
          'DISP'    => 'none',
          'DISP2'   => '',
          'ACT'     => '1',
          'VDOKTER_ANS'   => $rs_ans->fields['name_real'],
          'DR_ANST'   => $rs_ans->fields['doctor_id'],
        ));   
      }
    }   
    else{
      $tpl->assign(array('DISP' => '','DISP2' => 'none', 'DR_ANST_SAVED' =>''));
      
    }
    /*--------------------- End dokter Annastesi -----------------------*/
    /*--------------------- STart dokter Asisten -----------------------*/
    // cek dokter asisten
    $sql="  SELECT  a.oodid,b.name_real,a.doctor_id 
        FROM  or_order_dokter a, person b 
        WHERE   ooid=$ooid AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid
      ";
    $rs_assist = $base->dbQuery($sql);    
    if($rs_assist->fields['oodid']!="" ){     
      if($this->get_var('dr_assist')!=''){ // dokter assisten belom di add
        $assist = $this->get_var('dr_assist');
        $tpl->assign(array(
          'OODID'       => $rs_assist->fields['oodid'],
          'DR_ASSIST_SAVED'   => $this->get_var('dr_assist'),
          'DISP_ASSIST_ADD'   => '',
          'DISP_ASSIST'     => 'none',
          'ACT'         => '2',
          'VDOKTER_ASSIST'  => $rs_assist->fields['name_real'],
          'DR_ASSIST'     => $rs_assist->fields['doctor_id'],
        ));   
      }
      else{ // dokter assisten udah di add
        $assist = $rs_assist->fields['doctor_id'];
        $tpl->assign(array(
          'OODID'       => '',
          'DR_ANST_SAVED'   => $rs_assist->fields['doctor_id'],
          'DISP_ASSIST_ADD'   => 'none',
          'DISP_ASSIST'     => '',
          'ACT'         => '1',
          'VDOKTER_ASSIST'  => $rs_assist->fields['name_real'],
          'DR_ASSIST'     => $rs_assist->fields['doctor_id'],
        ));   
      }
    }   
    else{
      $tpl->assign(array('DISP_ASSIST_ADD' => '','DISP_ASSIST' => 'none', 'DR_ASSIST_SAVED' =>''));
      
    }
    /*--------------------- End dokter Asisten -----------------------*/
  
    $sql = "SELECT nama AS dokter,pid FROM list_dokter";
    $rs_ass = $rs1 = $base->dbquery($sql);
    $tpl->assign(array(     
      'CDOKTER'         => $rs1->getMenu2('dr_ans',$anst,true,false,0,'class="textbox" id="dr_ans" '),
      'ADOKTER'         => $rs_ass->getMenu2('dr_assist','',true,false,0,'class="textbox" id="dr_assist" '),
      'ALERT_MSG1'      => $base->getLang('Data dokter anastesi belum disimpan'),
      'ALERT_MSG2'      => $base->getLang('Belum ada tindakan'),
      'SIMPAN'        => $base->getLang('Simpan'),
      'BATAL'         => $base->getLang('Batal'),
      'Dokter_Anastesi'     => $base->getLang('Dokter Anastesi'),
      'Dokter_Asisten'    => $base->getLang('Dokter Asisten'),
      'Pilih_Dokter_Anastesi' => $base->getLang('Pilih Dokter Anastesi'),
      'Pilih_Dokter_Asisten'  => $base->getLang('Pilih Dokter Asisten'),
      'VSTAT'         => @intval($base->dbGetone("SELECT status_approve FROM or_order WHERE ooid = ".$ooid)),
    ));
    
    $sql = "SELECT a.*,b.jam_lebih,c.tdkname,
      (SELECT e.name_real FROM person e WHERE e.pid=d.doctor_id) AS name_real,
      (SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
      c.orjid
      FROM or_order_tdk a,or_order b,or_tindakan c, or_order_dokter d
      WHERE a.ooid=b.ooid 
      AND a.otdkid=c.otdkid 
      AND b.ooid=$ooid 
      AND d.ootid=a.ootid
      AND d.is_referer='f' AND d.status_dokter = 1
      ORDER BY d.oodid
      LIMIT 1
    ";
    $sql = "SELECT a.*, b.jam_lebih, c.tdkname, c.orjid,                   
                   (SELECT xx.nama FROM or_jenis xx WHERE xx.orjid=c.orjid) AS nama
            FROM or_order_tdk a, or_order b, or_tindakan c
            WHERE  a.ooid = b.ooid AND b.ooid = $ooid AND
                   a.otdkid = c.otdkid";
    #echo '<pre>'.$sql.'</pre>';
    $rs = $base->dbquery($sql);   

    if ($rs->EOF)
    {
      $tpl->assign('row0','');
    }         
    if($rs->EOF){
      $tpl->assign('TDK_ADA' , '');     
    }
    else{
      $tpl->assign('TDK_ADA' , '1');      
      while (!$rs->EOF){
        $sqd = "SELECT b.name_real
                FROM or_order_dokter a, person b
                WHERE a.status_dokter = 1 AND a.doctor_id = b.pid AND a.ootid = " . $rs->fields['ootid'];
        $rd = $base->dbquery($sqd);   
        $nama = "";
        while(!$rd->EOF) {
          $nama .= $rd->fields['name_real'] . "<br>";
          $rd->moveNext();
        }
    
        $use_type = (($rs->fields['use_type'] > 0) ? $base->dbgetone("SELECT utname FROM use_type WHERE utid = ".$rs->fields['use_type']) : '');
        if($use_type!= '') $use_type = "<font color='red'><em>[".$use_type."]</em></font>";
    
        $tpl->assignDynamic('row0', array(
            'VTDK'=> $rs->fields['tdkname'].' '.$use_type,
            'VKET'=> $dp->dbtstamp2stringlong($rs->fields['tgl_tindakan']),
            'VUSER'=> $base->dbgetone("SELECT a.name_real FROM person a WHERE a.pid = ".$rs->fields['create_id']),
            'VDOKTER'=> $nama,
            'VORJIN'=> $rs->fields['nama'],
            'ORJID'=> $rs->fields['orjid'],
            'OOTID'=> $rs->fields['ootid'],
            'SID'=> MYSID,
            'VNC'=>'',
            'VDROP'=>'',
            'DROP'=> '&nbsp;',
        ));
        $tpl->parseConcatDynamic('row0');
        $rs->moveNext();
      }
    }
    
    $tpl->assign(array(
      'OSJID'=>$osjid, # myTask : penunjang lainnya
      'PID'=>$pid,
      'OOID'=>$ooid,
      'REGPID'=>$regpid,
      'KODE'      =>$base->getLang('No. Kode Alat'),
      'NAMA_ALAT'   =>$base->getLang('Nama Alat'),
      'OR_JENIS'    =>$base->getLang('Bagian Operasi'),
      'TAMBAH_ALAT' =>$base->getLang('Tambah Alat'),
      'BUTTON1'   =>$base->getLang('Tambah Alat'),
      'SUBMIT'    =>$base->getLang('Submit'),
      'BATAL'     =>$base->getLang('Batal'),
      'NUM'     =>$base->getLang('Jumlah Pemakaian'), 
      'ERR'       =>$this->get_var('error_msg'),
      'No. Rekam Medis'=>$base->getLang('No. Rekam Medis'),
      'LAPORAN PASCA OPERASI'=>$base->getLang('INFORMASI TINDAKAN OPERASI'),
      'Nama Pasien'     =>$base->getLang('Nama Pasien'),
      'Dokter Perawat'    =>$base->getLang('Dokter Perawat'),
      'No. Registrasi'    =>$base->getLang('No Registrasi'),
      'Ruang Tempat Tindakan Dilakukan'=>$base->getLang('Ruang '.$this->ok_title),
      'Kelas'     =>$base->getLang('Kelas'),
      'Jam Lebih Pemakaian Ruangan'=>$base->getLang('Jam Lebih Pemakaian Ruangan'),
      'Dokter'=>$base->getLang('Dokter'),
      'Jam'     =>$base->getLang('Jam '),
      'Tanggal Operasi'=>$base->getLang('Tanggal Operasi'),
      'Diagnosa Awal' =>$base->getLang('Diagnosa Awal'),
      'TINDAKAN_OPERASI_YANG_DILAKUKAN'=>$base->getLang('TINDAKAN OPERASI YANG DILAKUKAN'),
      'Tindakan'    =>$base->getLang('Tindakan'),
      'Waktu Pelaksanaan'=>$base->getLang('Waktu Pelaksanaan'),
      'PEMAKAIAN_OBAT/ALKES_DI_RUANG_OPERASI'=>$base->getLang('PEMAKAIAN OBAT/ALKES DI RUANG OPERASI'),
      'Tgl. Pemberian'=>$base->getLang('Tgl. Pemberian'),
      'Gudang Obat' =>$base->getLang('Gudang Obat'),
      'Nomor Resep' =>$base->getLang('No Resep'),
      'Dokter'    =>$base->getLang('Dokter'),
      'CATATAN_LAPORAN_OPERASI'=>$base->getLang('CATATAN LAPORAN OPERASI'),
      'Tambah Tindakan'=>$base->getLang('Tambah Tindakan'),
      'Tambah Pemakaian Obat &amp; Alkes'=>$base->getLang('Tambah Pemakaian Obat & Alkes'),
      'DATA_PASIEN' =>$base->getLang('DATA PASIEN'),
      'Tindakan'    =>$base->getLang('Tindakan'),
      'tindakan'    =>$base->getLang('tindakan'),
      'User'    =>$base->getLang('User'),
      'SID'     =>MYSID,
    ));
    
    $sql="SELECT a.*,a.jam_lebih,b.pid,
      (SELECT c.room_name FROM or_room c WHERE c.orrid=a.orrid) AS room,
      (SELECT d.class_name FROM hotel_class d WHERE d.hcid=a.hcid) AS class,
      (SELECT e.tdkname FROM or_tindakan e WHERE e.otdkid=a.otdkid) AS tindakan
      FROM or_order a,regpatient b WHERE a.regpid=b.regpid AND a.ooid=$ooid
    ";    #echo $sql;
    $rs = $base->dbquery($sql);
    
    // =================== BEGIN RUANGAN =================== //           
    $sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
    $rj=$base->dbquery($sj);        
    $kelas=$rj->fields['roomprefix'];
    $ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
    $bed=$rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];   
    $vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;                              
    $room_ok = $rs->fields['room'];
    $drope = $rs->fields['doc_op'] != "" ? $base->dbGetOne("SELECT nama from list_dokter where pid = ".$rs->fields['doc_op']."") : "";
    $bb = $rs->fields['berat_badan'];
    $tensi = $rs->fields['tensi_suhu'];
    //$poperasi = $rs->fields['program_ok'];

    // rencana tindakan
    $sql_rt = "SELECT c.nama || ' - ' || e.ortype_name || ' - ' || b.tdkname AS tdkname, b.otdkid, d.ootid
          FROM or_order_rencana_tdk a
          JOIN or_tindakan b ON b.otdkid = a.otdkid
          JOIN or_jenis c ON c.orjid = b.orjid
          JOIN or_type e ON (e.otid = b.otid)
          LEFT JOIN or_order_tdk d ON a.otdkid = d.otdkid AND a.ooid = d.ooid
          WHERE a.ooid = ".$ooid;
    $rs_rt = $base->dbquery($sql_rt);

    $txt_rencana = array();
    while(!$rs_rt->EOF)
    {
      $txt_rencana[] = $rs_rt->fields['tdkname'];

      // yang udah diorder ngga usah diinput lagi
      if($rs_rt->fields['ootid']=='')
        $autodisplay .= " add_terpilih(".$rs_rt->fields['otdkid'].", '".$rs_rt->fields['tdkname']."'); ";

      $rs_rt->moveNext();
    }
    $poperasi = implode("<br>", $txt_rencana);

    $jenisanas = $rs->fields['jenis_anestesi'] != "" ? $base->dbGetOne("SELECT oa_name from or_anastesi where oaid = ".$rs->fields['jenis_anestesi']."") : "";
    $riwayato = $rs->fields['riwayat_penyakit'];
    $spo = $rs->fields['spo'] == 1 ? "Sudah Ada" : "Belum Ada";
    $pa = $rs->fields['pemeriksaan_pa'] == 't' ? "Ya" : "Tidak";
    $approval_note = $rs->fields['approval_note'];

    $sql = "SELECT a.or_type,a.use_type,a.orrid,a.hcid,b.fgid,b.ifirm_id FROM or_order a, regpatient b WHERE a.regpid=b.regpid AND a.regpid=$regpid AND ooid=".$this->get_var('ooid');
    $type = $base->dbQuery($sql);
    
    // untuk or tpye
        $val[1]='Khusus';
        $val[2]=$base->getLang('Besar');
        $val[3]=$base->getLang('Sedang');
        $val[4]=$base->getLang('Kecil');        
        $or_type = "<select name='or_type' class='textbox' id='or_type' >";
        $or_type.="<option value='' selected ></option>";         
        $i=1;
        for($i==1;$i<=4;$i++){                  
          if($i==$type->fields['or_type'])
            $or_type.="<option value=".$i." selected >".$val[$i]."</option>";
          else
            $or_type.="<option value=".$i." >".$val[$i]."</option>";          
        }
    $or_type .="</select>";
    
        // untuk use type       
        $value[1]=$base->getLang('Elektif');
        $value[2]=$base->getLang('Luar Jam Kerja');
        $value[3]=$base->getLang('Emergensi');
        
        $use_type = "<select name='use_type' class='textbox' id='use_type' >";
        $use_type.="<option value='' selected ></option>";        
        $i=1;
        for($i==1;$i<=3;$i++){        
          if($i==$type->fields['use_type'])
            $use_type.="<option value=".$i." selected >".$value[$i]."</option>";
          else
            $use_type.="<option value=".$i." >".$value[$i]."</option>";         
        }
    $use_type .="</select>";                  
    
    $use_type = "";
    $sql_use_type = "SELECT utname, utid FROM use_type ORDER BY utid";
    $rs_use_type = $base->dbQuery($sql_use_type);
    $use_type = $rs_use_type->getMenu2('use_type', $this->get_var('use_type', $type->fields['use_type']), true, false, 0, ' id="use_type" class="textbox"');
        // ================== END RUANGAN ====================== //
   

    $tpl->assign(array(
      'VNP'   => $this->_get_patient_name($base,@intval($rs->fields['pid'])),
      'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
      'VTGL_OR' => $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']),
      'VTGL_BL' => $rs->fields['tgl_bl'],
      'VND'   => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
      'VNOREG'  => $this->get_admit_id($rs->fields['regpid']),
      'VDIAGNOSA' => $rs->fields['log_operasi'],
      'VDIAG'   => $rs->fields['hasil'],
      'VRUANG'  => $room_ok,
      'VRUANG'  => $room_ok,
      'VOR_TYPE'  => $or_type,
      'OR_TYPE' => $base->getLang('Tipe Operasi'),
      'USE_TYPE'  => $base->getLang('Tipe Penggunaan'),
      'VUSE_TYPE' => $use_type,
      'VTIN_OR' => $rs->fields['tindakan'],
      'VKELAS'  => $vroom,//$rs->fields['class'],
      'Dokter Operator'   => 'Dokter Operator',
      'VDROPE'        => $drope,
      'Berat Badan'     => 'Berat Badan',
      'VBB'         => $bb,
      'Tensi / Suhu'      => 'Tensi / Suhu',
      'VTENSI'        => $tensi,
      'Jenis Anastesi'    => 'Jenis Anastesi',
      'VJENISANAS'        => $jenisanas,
      'Program Operasi'   => 'Program Operasi',
      'VPOPERASI'       => $poperasi,
      'Surat Persetujuan Operasi'   => 'Surat Persetujuan Operasi',
      'VSURAT'        => $spo,
      'Riwayat Penyakit'    => 'Riwayat Penyakit',
      'VRIWAYATO'       => $riwayato,
      'JAM_LEBIH' => round($rs->fields['jam_lebih'],0),
      'ANDA_TIDAK_BISA_MENAMBAHKAN_OPERASI'   =>$base->getLang('Anda tidak bisa menambahkan operasi'),
        'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN' =>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
        'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'          =>$base->getLang('Silahkan hubungi bagian keuangan'),
      'PA'    =>$base->getLang('Pemeriksaan PA'),
      'VPA'   =>$pa,
      'APP_NOTE'    =>$base->getLang('Keterangan Approve'),
      'VAPP_NOTE'   =>$approval_note,
    ));

/*    
    // Query untuk team dokter bedah
    $sqlDokter ="SELECT doctor_id,is_anastesi FROM or_order_dokter WHERE is_anastesi='f' AND ooid=$ooid";   
    $rsDokter = $base->dbquery($sqlDokter);
    if ($rsDokter->EOF)
    {
      $tpl->assign('bedah','');
    }
    while (!$rsDokter->EOF)
    {
      $tpl->assignDynamic('bedah',array(
                          'VDOKTER_BEDAH'=>$this->_get_doctor_name($base,$rsDokter->fields['doctor_id']).'<br>',
                          'DID'=>$rsDokter->fields['doctor_id']
                        ));
      $tpl->parseConcatDynamic('bedah'); 
      $rsDokter->moveNext(); 
    }
    // Query untuk dokter anasthesi
    $sqlAnasthesi ="SELECT doctor_id,is_anastesi FROM or_order_dokter WHERE is_anastesi='t' AND ooid=$ooid";
    $rsAnasthesi = $base->dbquery($sqlAnasthesi);
    if ($rsAnasthesi->EOF)
    {
      $tpl->assign('anas','');
    }
    while (!$rsAnasthesi->EOF)
    {
      $tpl->assignDynamic('anas',array(
        'VDOKTER_ANAS'=>$this->_get_doctor_name($base,@intval($rsAnasthesi->fields['doctor_id'])).'<br>',
        ));
      $tpl->parseConcatDynamic('anas');
      $rsAnasthesi->moveNext();
    }
*/    
    
    $eqid = intval($this->get_var('eqid'));
    // dropdown alat
    $sql = "SELECT longname,eqid FROM equipment ORDER BY eqid";
    $rs3 = $base->dbquery($sql);
    $tpl->assign('VALAT'  , $rs3->getMenu2('eqid',$this->get_var('eqid'),true,false,0,'class="textbox" style="width:150" onchange="ganti_detail();" '));
    
    $sql = "SELECT a.class_name,c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid=c.hcid AND c.eqid='{$eqid}' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ORDER BY a.hcid";   
    $rs5 = $base->dbquery($sql);
    $tpl->assign('VKA',$rs5->getMenu2('etid',$this->get_var('etid'),true,false,0,'class="textbox" style="width:75" '));

    $sql_nama = "myconcats(a.short_id,myconcats(b.name_real,myconcats(b.name_family,myconcats(b.name_marga,a.ir_code))))";
    $sql = "SELECT (".$sql_nama.") AS dokter,b.pid FROM emp a,person b WHERE a.pid=b.pid AND b.is_doctor='t' ORDER BY b.pid";
    if (!$doc_id) $doc_id=$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid='$regpid'");
    $rs1 = $rs2 = $rsa = $base->dbquery($sql);
    $tpl->assign('VDOCTOR',$rs2->getMenu2('doc_id',$doc_id,true,false,0,'class="textbox"'));
    $sqlooa= "SELECT * FROM or_order_alat WHERE regpid=$regpid";      
    $rsooa=$base->dbquery($sqlooa);
    //$tpl->assign('VDIAG',$rsooa->fields['diagnosa']);


    //====resep==================================

    $sql_resep = "SELECT a.*,b.tanggal,b.no_resep,c.nama AS nama_dokter, d.otoritas_d AS nama_ruang
      FROM or_order_trobat a,transaksi b ,list_dokter c,mst_otoritas_d d
      WHERE a.kode_trans=b.kode_trans AND b.kode_dr=c.pid AND b.kode_gk=d.kode_otoritas_d AND a.ooid=$ooid";
    $rs_resep = $base->dbquery($sql_resep);
    if ($rs_resep->EOF)
    {
      $tpl->assign('resep','');
    }
    
    $dt = new dateparse;
    $mypid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
    while (!$rs_resep->EOF)
    {
      $tpl->assignDynamic('resep', array(
        'VTGL'    => $dt->dbtstamp2string($rs_resep->fields['tanggal']),
        'VGUDANG' => $rs_resep->fields['nama_ruang'],
        'VNORES'  => $rs_resep->fields['no_resep'],
        'VDOKTER' => $rs_resep->fields['nama_dokter'],
        'KODE_TRANS' => $rs_resep->fields['kode_trans'],
        'PID' => $mypid,
        'REGPID' => $regpid,
        'SID' => MYSID,
      ));
      $tpl->parseConcatDynamic('resep');
      $rs_resep->moveNext();
    }
  
    if($act =='tambah_alat')
    {  
        /*$eqid = intval($this->get_var('eqid'));
        $etid = intval($this->get_var('etid'));
        $nc= intval($this->get_var('nc'));
        $doc_id= intval($this->get_var('doc_id'));        

        if (is_array($_SESSION['tambahalat1']))
        {
          array_push($_SESSION['tambahalat1'],$eqid);
          array_push($_SESSION['tambahalat2'],$nc);
          array_push($_SESSION['tambahalat3'],$doc_id);
          array_push($_SESSION['tambahalat4'],$etid);
        }
        else
        {
          $arr_t1[0] = $eqid;
          $arr_t2[0] = $nc;
          $arr_t3[0] = $doc_id;
          $arr_t4[0] = $etid;
          $_SESSION['tambahalat1'] = $arr_t1;
          $_SESSION['tambahalat2'] = $arr_t2;
          $_SESSION['tambahalat3'] = $arr_t3;
          $_SESSION['tambahalat4'] = $arr_t4;
        }
        
        
        $rs= $base->dbquery("select ooaid from or_order_alat where regpid='$regpid'");

        $no = 0;
        foreach ($_SESSION['tambahalat1'] AS $eqid)
        {
          $etid=@intval($_SESSION['tambahalat4'][$no]);
          
          if($etid)
          {
            $nm_kls = $base->dbgetOne("SELECT a.class_name FROM hotel_class a,equipment b, equipment_tarif c WHERE c.etid='$etid' AND a.hcid=c.hcid AND c.eqid='{$eqid}' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ");
            //$etid = $base->dbgetOne("SELECT c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid='$hcid' AND a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0'");
          }
          if (!$nm_kls) $nm_kls='-';

          $alat = $base->dbquery("select eqid,longname from equipment where eqid='$eqid' ");          
          
          $piddoc=intval($_SESSION['tambahalat3'][$no]);
          if (!$etid) $etid='0';
          
          $ooaid = $rs->fields['ooaid'];
          
          $drop = '<img src="images/icon/drop.jpg" border=0 align="absmiddle" alt="Delete Alat  '.$alat->fields['longname'].'" class="curimg" onclick="if (confirm(\'Hapus Alat ini ?\')) drop_alat('.$ooaid.');">';

          $tpl->assignDynamic('row1',array(
              'DROP' =>$drop,
              'VKODE'  => $alat->fields['eqid'],
              'VNAMA_ALAT'  =>    $alat->fields['longname'],
              'VKLS_ALT'=> $nm_kls,
              'VNC'=> $_SESSION['tambahalat2'][$no],
              'VDR'=> $this->_get_doctor_name($base,$piddoc)
                ));
          $tpl->parseConcatDynamic('row1');
          $no++;
          $rs->moveNext();
        }*/

    }
    elseif(!empty($_SESSION['tambahalat1']))
    {       
      /*$rs= $base->dbquery("select ooaid from or_order_alat where regpid='$regpid' ");
    
      if (is_array($_SESSION['tambahalat1']))
      {
        $no = 0;
        foreach ($_SESSION['tambahalat1'] AS $eqid)
        { 
          $nm_kls='-';
          $etid=$_SESSION['tambahalat4'][$no];
          if($etid!='' && $etid!=0)
          {
            $nm_kls = $base->dbgetOne("SELECT a.class_name FROM hotel_class a,equipment b, equipment_tarif c WHERE c.etid=$etid AND a.hcid=c.hcid AND c.eqid=$eqid AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ORDER BY a.hcid");
            //$etid = $base->dbgetOne("SELECT c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid=$hcid AND a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0'");
          }
          $alat = $base->dbquery("select eqid,longname from equipment where eqid=$eqid");       

          if(!$etid) $etid='0';
          $ooaid= $rs->fields['ooaid'];

          $drop = '<img src="images/icon/drop.jpg" border=0 align="absmiddle" alt="Delete Alat  '.$alat->fields['longname'].'" class="curimg" onclick="if (confirm(\'Hapus Alat ini ?\')) drop_alat('.$ooaid.');">';        
          $piddoc=$_SESSION['tambahalat3'][$no];          
          $tpl->assignDynamic('row1',array(
              'DROP' =>$drop,
              'VKODE' =>  $alat->fields['eqid'],
              'VNAMA_ALAT'  =>    $alat->fields['longname'],
              'VKLS_ALT'=> $nm_kls,
              'VNC'=> $_SESSION['tambahalat2'][$no],
              'VDR'=> ($piddoc!='')?$this->_get_doctor_name($base,$piddoc):'-'
                ));
          $tpl->parseConcatDynamic('row1');
          $no++;
          $rs->moveNext();
        }
      }
      else $tpl->assign('row1','');*/
    }
    else  
    {
      /*$_SESSION['tambahalat1'] = '';
      $_SESSION['tambahalat2'] = '';
      $_SESSION['tambahalat3'] = '';
      $_SESSION['tambahalat4'] = '';
      unset($_SESSION['tambahalat1']);
      unset($_SESSION['tambahalat2']);
      unset($_SESSION['tambahalat3']);
      unset($_SESSION['tambahalat4']);
      
      $sqlooa= "SELECT a.eqid,a.etid,a.numcount,a.doctor_id,(select hcid from equipment_tarif where etid=a.etid)as hcid FROM or_order_alat a WHERE ooid=$ooid";

      $rsooa=$base->dbquery($sqlooa); 
      
      while (!$rsooa->EOF)
      {
        $etid = $rsooa->fields['etid'];
        $eqid = $rsooa->fields['eqid'];
        $nc= $rsooa->fields['numcount'];
        $doc_id= $rsooa->fields['doctor_id'];

        if (is_array($_SESSION['tambahalat1']))
        {
          array_push($_SESSION['tambahalat1'],$eqid);
          array_push($_SESSION['tambahalat2'],$nc);
          array_push($_SESSION['tambahalat3'],$doc_id);
          array_push($_SESSION['tambahalat4'],$etid);
        }
        else
        {
          $arr_t1[0] = $eqid;
          $arr_t2[0] = $nc;
          $arr_t3[0] = $doc_id;
          $arr_t4[0] = $etid;
          $_SESSION['tambahalat1'] = $arr_t1;
          $_SESSION['tambahalat2'] = $arr_t2;
          $_SESSION['tambahalat3'] = $arr_t3;
          $_SESSION['tambahalat4'] = $arr_t4;
        }
        $rsooa->MoveNext();
      }
      
      $rs= $base->dbquery("select ooaid from or_order_alat where regpid='$regpid' ");

      if (is_array($_SESSION['tambahalat1']))
      {
        $no = 0;
        foreach ($_SESSION['tambahalat1'] AS $eqid)
        {
          $nm_kls='-';
          $etid=@intval($_SESSION['tambahalat4'][$no]);
          $piddoc=@intval($_SESSION['tambahalat3'][$no]);

          $alat = $base->dbquery("select eqid,longname from equipment where eqid='$eqid' ");
          if ($etid!='' && $etid!=0) $nm_kls = $base->dbgetOne("SELECT a.class_name FROM hotel_class a,equipment b, equipment_tarif c WHERE c.etid='$etid' AND a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ");

          //$etid = $base->dbgetOne("SELECT c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid='$hcid' AND a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0'");
          
          $ooaid = $rs->fields['ooaid'];
          $drop = '<img src="images/icon/drop.jpg" border=0 align="absmiddle" alt="Delete Alat '.$alat->fields['longname'].'" class="curimg" onclick="drop_alat('.$ooaid.');">';
          //die('stop');
          $tpl->assignDynamic('row1',array(
              'DROP' =>$drop,
              'VKODE' =>  $alat->fields['eqid'],
              'VNAMA_ALAT'  =>    $alat->fields['longname'],
              'VKLS_ALT'=> $nm_kls,
              'VNC'=> $_SESSION['tambahalat2'][$no],
              'VDR'=> $this->_get_doctor_name($base,$piddoc)
                ));
          $tpl->parseConcatDynamic('row1');
          $no++;
          $rs->moveNext();
        }
      }
      else $tpl->assign('row1','');*/
    }
    // Query untuk Tindakan operasi
    //$SqlTdk ="SELECT b.tdkname FROM or_order_tdk a,or_tindakan b WHERE a.otdkid=b.otdkid AND a.ooid=$ooid"

		$rs_reg = $base->dbQuery("SELECT is_inpatient, pid FROM regpatient WHERE regpid = {$regpid}");
		$is_inpatient = $rs_reg->fields['is_inpatient'];
		$pid = $rs_reg->fields['pid'];
		if($osjid){
			$or_sub_jenis = $base->dbGetOne("SELECT code FROM or_sub_jenis WHERE osjid = {$osjid}") ?: 'operasi';
		}else{
			$or_sub_jenis = 'operasi';
		}
		$type_data = ($is_inpatient == 't') ? '3' : '2';
		$href = 'index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&regpid='.$regpid.'&pid='.$pid.'&id_resep=&type_data='.$type_data.'&from='.$or_sub_jenis;
		$btn_eresep = '<input type="button" href="'.$href.'" class="btn btn-primary" onclick="popFullScreen2($(this).attr(\'href\'));return false;" value="Resep Elektronik" />';
		$tpl->assign('BTN_ERESEP', $btn_eresep);

    $this->tpl=$tpl;
  }/*}}}*/

  function sub_add_lap_operasi($base)/*{{{*/
  {
    //echo "Underconstruction";
        //$base->db->debug = true;
    $tpl = $base->_get_tpl('add_laporan_operasi_dr.html');
    $oodid = $this->get_var('oodid');
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $ooid = $this->get_var('ooid');
    $ootid = $this->get_var('ootid');

    $sql = "SELECT d.pid,d.no_reg,get_name(d.pid) as nama_pasien,
        c.tdkname,get_name(d.doctor_id) as dokter_rawat,  
        (SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama_bagian,
        (SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
        (SELECT c.room_name FROM or_room c WHERE c.orrid=b.orrid) AS room,
        (SELECT d.class_name FROM hotel_class d WHERE d.hcid=b.hcid) AS class,
        a.tgl_tindakan,a.note
        FROM or_order_tdk a,or_order b,or_tindakan c, vregpatient d
        WHERE a.ooid=b.ooid 
        AND a.otdkid=c.otdkid 
        AND d.regpid=b.regpid
        AND b.ooid=".$ooid." AND a.ootid =".$ootid." ";

    $rs = $base->dbquery($sql); 

    $tpl->assign(array(
        'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
        'VNOREG'  => $rs->fields['no_reg'],
        'VNAMA_PAS' => $rs->fields['nama_pasien'],
        'VTGL_OP' => $rs->fields['tgl_tindakan'],
        'VTDK'    => $rs->fields['tdkname'],
        'VBAG_OP' => $rs->fields['nama_bagian'],
        'VKELAS'  => $rs->fields['class'],
        'VRESULT' => $rs->fields['note'],
        'VDR_OP'  => ($ootid!='')? $base->db->getOne("SELECT b.name_real FROM or_order_dokter a, person b WHERE a.status_dokter = 1 AND a.doctor_id = b.pid AND a.ootid = $ootid") : '',
        'ooid'      => $ooid,
            'ootid'     => $ootid,
            'pid'       => $pid,
            'regpid'    => $regpid, 
            'SID'   => MYSID,
    ));   

    $tpl->assign(array(
      'TITLE'   => $base->getLang('Laporan Operasi Dokter'),
      'Input laporan operasi dokter' => $base->getLang('Input laporan operasi dokter'),
      'Simpan'  => $base->getLang('Simpan'),
      'Batal'   => $base->getLang('Batal'),
      'Data_pasien' => $base->getLang('Data Pasien'),
      'No_rm'   => $base->getLang('No.Rekam Medis'),
      'Nama'    => $base->getLang('Nama Pasien'),
      'Tgl_operasi' => $base->getLang('Tanggal Operasi'),
      'Bagian_operasi' => $base->getLang('Bagian Operasi '),
      'No_reg'  => $base->getLang('No. Registrasi'),
      'Kelas'   => $base->getLang('Kelas'),
      'Tindakan'  => $base->getLang('Tindakan'),
      'Dokter'  => $base->getLang('Dokter'),
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_lap_operasi_act($base)/*{{{*/
  {
    //echo "Underconstruction";
        $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $ooid = $this->get_var('ooid');
    $ootid = $this->get_var('ootid');
        $result_note = $this->get_var('result_note');
        
        $rec['note'] = $result_note;
        $sql = "SELECT * FROM or_order_tdk WHERE ootid=$ootid";   
    $rs = $base->dbquery($sql);
    
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    $sql = $base->db->getUpdateSQL($rs,$rec);//die($sql);
    $ok = $base->dbquery($sql);
        
        if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('DEBUG.');
    }
    
    if(!$ok) {
      $base->db->rollBackTrans();
      die('ERROR.');
    } else $base->db->commitTrans();    
    $base->kcfg['soft_error'] = false;
    //die();
    die('<script language="javascript">
            window.location.replace(\'?mod=operasi_noheader&cmd=add_lap_operasi&ooid='.$ooid.'&pid='.$pid.'&ootid='.$ootid.'&regpid='.$regpid.'&'.MYSID.'\');
          </script>');
          
  }/*}}}*/

  function sub_act_pasop($base)/*{{{*/
  {       
    $base->db->debug = false; # DEBUG
  
/*    echo '<pre>';
    $base->db->debug = true;
    $base->db->beginTrans();
    echo '<pre>';
*/    $ooid=intval($this->get_var('ooid'));
    $pid=intval($this->get_var('pid'));
    $regpid=intval($this->get_var('regpid'));
    $or_type=intval($this->get_var('or_type'));
    $use_type=intval($this->get_var('use_type'));
    $diagnosa=$this->get_var('diagnosa');
    $modify_id=$_SESSION['userdata']->pid;
    $modify_time=date('Y-m-d H:i:s');
    $create_time=date('Y-m-d H:i:s');
    $create_id=$_SESSION['userdata']->pid;
    
    
    //$base->db->debug = true;
    // Iwenk::is_valid diupdate pas ada dusubmit disini.    
    
    $diagnosa = $this->get_var('diagnosa');
    $rec = array();
    $rec['hasil'] = $diagnosa;
    $rec['or_type'] = $or_type;
    $rec['use_type'] = $use_type;
    $rec['is_valid'] = 't';
    $rec['jam_lebih'] = $this->get_var('jam_lebih');    
    $rec['modify_id'] = $modify_id;
    $rec['modify_time'] = date('Y-m-d H:i:s');
    //$base->db->debug=true;
    $sql = "SELECT * FROM or_order WHERE ooid='$ooid'";   
    $rs = $base->dbquery($sql);
    
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    $sql = $base->db->getUpdateSQL($rs,$rec);//die($sql);
    $ok = $base->dbquery($sql);
    
    /*
    $sql = "SELECT * FROM or_order WHERE ooid=$ooid";
    $rs = $base->dbQuery($sql);
    while(!$rs->EOF){
      $myhcid = $rs->fields['hcid'];      
                  
      $sql = "SELECT * FROM or_order_tdk WHERE ooid=$ooid";
      $rs_tdk = $base->dbQuery($sql);
      
      $sql="SELECT gmtid FROM system_gmt WHERE keyname='kamar_operasi'";                      
      $gmtid_kamar = $base->dbGetOne($sql);
      
      $sql="SELECT e.regpid,e.orrid FROM or_order e WHERE e.ooid=ooid";
      $rs2 = $base->dbQuery($sql);
      $myregpid = $rs2->fields['regpid'];
      $myorrid = $rs2->fields['orrid'];
            
      // cek pasien perusahaan
      $sql ="SELECT a.ifirm_id FROM regpatient a WHERE a.regpid=(SELECT c.regpid FROM or_order c WHERE c.ooid=$ooid)";
      $myifirm_id = $base->dbGetOne($sql);
      
      
      $sql="SELECT MAX(CASE WHEN fgid IS NULL THEN b.tarif_kamar ELSE b.tarif_kamar_p END) AS tarif
        FROM hotel_class a,or_tarif_standard b
        WHERE a.hcid=$myhcid AND a.hcid=b.hcid AND b.otdkid IN (SELECT c.otdkid FROM or_order_tdk c WHERE c.ooid=$ooid)";
      $rs4 = $base->dbQuery($sql);
      $tarif_kamar_tertinggi=$rs4->fields['tarif'];
      if($tarif_kamar_tertinggi=="")
        $tarif_kamar_tertinggi=0;       
              
      $sql="SELECT (CASE WHEN fgid IS NULL THEN b.tarif_kamar ELSE b.tarif_kamar_p END) AS tarif,
            a.class_name 
            FROM hotel_class a,or_tarif_standard b 
            WHERE a.hcid=$myhcid AND a.hcid=b.hcid AND b.otdkid=".$rs_tdk->fields['otdkid']
          ;
          $rs5 = $base->dbQuery($sql);
      //'Gak ada tarif untuk hcid dan tidakan operasi';
      
      // CEK harga tertinggi
      IF ($rs5->fields['tarif'] < $tarif_kamar_tertinggi) 
        $rs5->fields['tarif']=$tarif_kamar_tertinggi;     
              
      IF ($rs_tdk->fields['is_cito'] == 't'){
        $sql = "SELECT ROUND(data::numeric,4) AS persen_cito FROM configs_rs WHERE confname='or_cito_prosentase'";
        $persen_cito = $base->dbGetOne($sql);       
        if ($persen_cito=="")
          $persen_cito=0.25;
      }         
      // kamar operasi
      IF ($rs5->fields['tarif']!="" && $rs5->fields['tarif']>=0)                  
                ///SELECT INTO jml_tdk COUNT(f.otdkid) FROM or_order_tdk f WHERE f.ooid=NEW.ooid AND f.ootid <> rs.ootid;
                //IF NOT FOUND OR jml_tdk <= 0 THEN --insert
                
                $trf = ROUND( ($rs5->fields['tarif'])*(1+$persen_cito) ,-2);
                  $sql ="INSERT INTO bill_patient_row                   
                  (gmtid,regpid,bphid,bill_id,amount,numcount,discount,description,create_time,create_id,input_date) 
                  VALUES ($gmtid_kamar,$myregpid,9,$ooid,$trf,1,0,'$ket','$create_time',$create_id,'".$rs_tdk->fields['tgl_tindakan']."')";
                  //echo $sql."<br>";
                  $ex = $base->dbQuery($sql);
              //--  UPDATE bill_patient_row SET amount=ROUND((myrow.tarif*(1+persen_cito)),-2),description=ket WHERE bphid=9 AND bill_id=NEW.ooid;
      
    
      // cari tarif maksimum jika jumlah > 1
      $tarif_sum=0;
              $sql = "SELECT  DISTINCT a.doctor_id,a.is_anastesi, a.is_asisten, a.ootid, a.prosentase, a.asa,
                b.otdkid, b.tgl_tindakan, b.hcid,b.is_cito, b.is_penyulit, b.penyulit,
                      b.mode, b.is_penyulit_op,a.ooid,a.oodid
                FROM or_order_dokter a, or_order_tdk b WHERE a.ooid=$ooid
                GROUP BY a.oodid,a.doctor_id,a.is_anastesi, a.is_asisten, a.ootid, a.prosentase, a.asa,
                b.otdkid, b.tgl_tindakan, b.hcid,b.is_cito, b.is_penyulit, b.penyulit, b.mode, b.is_penyulit_op
                ,a.ooid,a.oodid";
              $rs_ = $base->dbQuery($sql);
              while(!$rs_->EOF){          
          $sql = "SELECT tarif_dokter
                    FROM or_tarif_standard
            WHERE hcid=".$rs_->fields['hcid']."
            AND otdkid=".$rs_->fields['otdkid']
          ;       
          $tarif_dr = $base->dbGetOne($sql);
          IF ($tarif_dr > $tarif3)
            $tarif_max=$tarif_dr;
          
          $tarif_sum=$tarif_sum+$tarif_dr;          
          $tarif3=$tarif_dr;
          $rs_->moveNext();
                }

              
              $max_tarif=$tarif_max;
              $sum_tarif=$tarif_sum;
              // hitung jumlah tindakan :
              $jml =$base->dbGetOne("SELECT COUNT(*) AS jmlh FROM or_order_tdk WHERE ooid=$ooid");  
              
              $sql ="SELECT a.doctor_id,(SELECT b.ttid FROM person b WHERE a.doctor_id=b.pid) AS ttid
        FROM or_order_dokter a WHERE a.ooid=$ooid"; 
       //GROUP BY doctor_id,ttid"; 
      $rs_2 = $base->dbQuery($sql);
      while(!$rs_2->EOF){
        $diskon = 0;
        $myid2 = 0;
        $ket='Kamar Operasi ';
        $jml_anastesi=0;
          $jml_paramedis=0;
          $persen_resusitasi=0.2;
        $text_cito='';
        $deskripsi_bill='';
        $mystatus2='kepala';
        $ket='Kamar Operasi ';                            
              $default_odc_class=10;              
              $txt_jamlebih='Biaya penambahan kamar operasi';
              $key_title='jamlebih'; //--do not change              
              $persen_cito=0;
        $jml_tdk=0;
        echo"<pre>";
        print_r($rs_2->fields);
        echo"</pre>";
        $sql ="SELECT   a.otdkid,
            a.hcid,
            a.ootid,
            a.mode 
          FROM or_order_tdk a,or_order_dokter b 
          WHERE a.ooid=$ooid AND b.doctor_id=".$rs_2->fields['doctor_id']
        ;
        $rs_3 = $base->dbQuery($sql);
        $otdkid2=$rs_3->fields['otdkid'];
        $hcid2=$rs_3->fields['hcid'];
        $ootid2=$rs_3->fields['ootid'];
        $mode2=$rs_3->fields['mode'];
        
        $doctor_id=$rs_2->fields['doctor_id'];
        
        $sql="SELECT (CASE WHEN fgid IS NULL THEN a.tarif_dokter ELSE a.tarif_dokter_p END) AS tarif_dokter,
            a.tarif_anastesi,
            b.tdkname,
            d.hcid,
            d.mode,
            b.gmtid_operasi,
            b.gmtid_anasthesi,
            b.gmtid_kamar,
            c.regpid,
            c.ooid,
            c.tgl_operasi,
            c.doctor_id,
            d.otdkid,
            d.is_cito,
            d.is_penyulit,
            d.is_penyulit_op,
            (SELECT MYCONCATS(g.short_id,f.name_real) FROM person f,emp g WHERE f.pid=g.pid AND f.pid=".$rs_2->fields['doctor_id']." AND (f.is_doctor='t' OR f.is_nurse='t')) AS nama_dokter,
            (SELECT ' (' || e.class_name || ')' FROM hotel_class e WHERE e.hcid = a.hcid) as kelas,
            ROUND(a.tarif_dokter,0) AS tarif_biaya,
            ROUND(a.cost_dr,0) AS cost_dr,
            ROUND(a.cost_jp,0) AS cost_jp,
            ROUND(a.cost_other,0) AS cost_other,
            ROUND(a.sales_rs,0) AS sales_rs,
            e.nama  AS jenis_operasi,
            d.mode
            ,(CASE WHEN b.billname IS NULL OR b.billname='' THEN b.tdkname ELSE b.billname END) AS jenis_operasi
          FROM or_tarif_standard a,or_tindakan b,or_order_tdk d,or_order c, or_jenis e
          WHERE a.otdkid=b.otdkid AND 
          b.otdkid=d.otdkid AND 
          d.ooid=c.ooid AND 
          b.orjid=e.orjid AND 
          c.ooid=$ooid AND 
          a.hcid=d.hcid AND 
          d.ootid=".$ootid2
          ;
        //echo $sql;
        $rs_data = $base->dbQUery($sql);        
        //echo $rs_data->fields['is_'];
              
                //-- insert / update
                //echo "doctor_id = ". $doctor_id;
        $sql = "SELECT is_anastesi,is_asisten,oodid 
          FROM or_order_dokter 
          WHERE doctor_id=$doctor_id AND ootid=$ootid2 AND ooid=$ooid";     
        $rs_4 = $base->dbQuery($sql);
        $is_anastesi2=$rs_4->fields['is_anastesi'];
        $is_asisten2=$rs_4->fields['is_asisten'];
        $oodid2=$rs_4->fields['oodid'];
        
        //echo "IS anastesi = ". $is_anastesi2."<br>";
        //echo "IS asisten = ". $is_asisten2."<br>";
        
        $is_askes=$base->dbGetOne("SELECT is_patient_askes(z.regpid) FROM or_order z WHERE z.ooid=$ooid");
        if($is_askes=="")
              $is_askes=FALSE;        
                    
          IF ($is_anastesi2=='f') {//-- dokter operator
              $myid2=10;
              IF ($is_asisten2 == 't')
                  $mystatus2 = 'asisten';           
              }
          ELSEIF ($is_anastesi2!='f' && $is_asisten2=='t' ) {//-- dokter resusitasi
              $myid2=10;
              $mystatus2 = 'resusitasi';
            }
          ELSE
              $myid2=11;            
                                  
                
        IF ($is_anastesi2=='f') { //-- dokter operator        
          IF ($is_asisten2 == 'f') { //-- operator kepala
            //-- share dokter kepala
            IF ($mode2!='konsul' && $mode2!='konsultdk'){
              //$deskripsi_bill= $rs_data->fields['jenis_operasi']."".$text_cito || ', operator: ' || myrow.nama_dokter;
              $deskripsi_bill= $rs_data->fields['jenis_operasi']." $text_cito operator: ".  $rs_data->fields['nama_dokter'];
            }
            ELSE{
              //$deskripsi_bill= myrow.jenis_operasi || ', ' || myrow.nama_dokter;
              $deskripsi_bill= $rs_data->fields['jenis_operasi']." ".$rs_data->fields['nama_dokter'];
            }
            
            //--SELECT doctor_id FROM or_order_dokter WHERE ooid=NEW.ooid AND;
            IF ($jml>1 && $mode2=='timsama')
              $tarif4 = $max_tarif+($rs_data->fields['tarif_biaya']*0.5);
            ELSE
              $tarif4 = $rs_data->fields['tarif_biaya'];  
            
            $diskon=0;
            //echo "GMTID Operasi = ". $$rs->fields['gmtid_operasi'];
            
            $sql="INSERT INTO bill_patient_row 
              (regpid,bphid,bill_id,doctor_id,amount,numcount,discount,description,create_id,create_time,input_date,title,gmtid)
                VALUES 
                (".$rs_data->fields['regpid'].",$myid2,$oodid2,".$rs_2->fields['doctor_id'].",$tarif4,1,$diskon,'$deskripsi_bill',$create_id,'$create_time','".$rs_data->fields['tgl_operasi']."','$mystatus2',".$rs_data->fields['gmtid_operasi'].")
              ";
              //echo $sql."<br>";
              $ex2 = $base->dbQuery($sql);
            }
          ELSE {//-- paramedis          
            //-- persen asisten
            $persen_paramedis=$base->dbGetOne("SELECT  ROUND(data::numeric,4) FROM configs_rs WHERE confname='or_paramedik_prosentase'");
            IF ($persen_paramedis=="")
              $persen_paramedis=0.3333;
                      
            //-- jumlah paramedis
            $jml_paramedis =$base->dbGetOne("SELECT COUNT(oodid) AS jml_paramedis  FROM or_order_dokter WHERE is_anastesi='f' AND ooid=$ooid AND is_asisten='t' AND ootid=$ootid2"); 
            
            //--tarif per orang paramedis
            //--tarif2 := ROUND((tarif2*persen_paramedis)/jml_paramedis,-2);
            IF ($jml>1 && $mode2=='timsama')            
              $tarif4=ROUND(($max_tarif*$persen_paramedis)/$jml_paramedis,-2);
            ELSE            
              $tarif4=ROUND(($rs_data->fields['tarif_biaya']*$persen_paramedis)/$jml_paramedis,-2);
            
            
            //--discount := ROUND((diskon*persen_paramedis)/jml_paramedis,-2);
            //-- update dulu data paramedis lain
            //--UPDATE bill_patient_row SET amount=tarif2,discount=diskon WHERE regpid=myrow.regpid AND bphid=myid AND bill_id IN (SELECT c.oodid FROM or_order_dokter c WHERE c.ootid=rs.ootid) AND title = mystatus2;
            //-- baru insert
            $deskripsi_bill=$rs_data->fields['jenis_operasi'] ." tim operasi";
            $sql="INSERT INTO bill_patient_row (regpid,bphid,bill_id,doctor_id,amount,numcount,discount,description,create_id,create_time,input_date,title,gmtid)
                VALUES (".$rs_data->fields['regpid'].",$myid2,$oodid2,$doctor_id,$tarif4,1,$diskon,'$deskripsi_bill',$create_id,'$create_time','".$rs_data->fields['tgl_operasi']."','$mystatus2',".$rs_data->fields['gmtid_operasi'].")
              ";
              //echo $sql."<br>";
              $ex3 = $base->dbQuery($sql);
            }       
                }               
                ELSEIF ($mystatus2='resusitasi') { //-- dokter resusitasi
          //-- persen asisten         
          $persen_resusitasi = $base->dbGetOne("SELECT ROUND(data::numeric,4) AS persen_resusitasi FROM configs_rs WHERE confname='ob_resusitasi_dr_spesialis'");
          IF ($persen_resusitasi=="")
            $persen_resusitasi=0.2;
          
          IF ($jml>1 && $mode2=='timsama'){           
            $tarif4= ROUND(($max_tarif*$persen_resusitasi),-2);
            $diskon= ROUND(($diskon*$persen_resusitasi),-2);
          }
          ELSE{           
            $tarif4 = ROUND(($rs_data->fields['tarif_biaya']*$persen_resusitasi),-2);
            $diskon = ROUND(($diskon*$persen_resusitasi),-2);
          }
          
          $deskripsi_bill = $rs_data->fields['jenis_operasi'] ." ". $rs_data->fields['nama_dokter'];
  
          $sql="INSERT INTO bill_patient_row 
            (regpid,bphid,bill_id,doctor_id,amount,numcount,discount,description,create_id,create_time,input_date,title,gmtid)
            VALUES (".$rs_data->fields['regpid'].",$myid2,$oodid2,$doctor_id,$tarif4,1,$diskon,'$deskripsi_bill',$create_id,'$create_time','".$rs_data->fields['tgl_operasi']."','$mystatus2',".$rs_data->fields['gmtid_operasi'].")
          ";
          
          //echo $sql."<br>";
          $ex4 = $base->dbQuery($sql);
        }
        ELSE { //-- anastesi
          //-- cari jumlah dokter anastesi
          $jml_anastesi =$base->dbGetOne("SELECT COUNT(oodid) FROM or_order_dokter WHERE is_anastesi='t' AND ooid=$ooid AND is_asisten='f' AND ootid=$ootid2"); //-- jumlah anastesi kepala
  
              //-- persen anastesi
          $persen_anastesi = $base->dbGetOne("SELECT ROUND(data::numeric,4) FROM configs_rs WHERE confname='or_anastesi_prosentase'");
          IF ($persen_anastesi=="")
            $persen_anastesi=0.3333;
          
          
          IF ($jml>1 && $mode2=='timsama')
            $tarif4 = ($max_tarif*0.4)+$rs_data->fields['tarif_biaya'];
          ELSE
            $tarif4 = $rs_data->fields['tarif_biaya'];            
          
          //-- tarif per orang anastesi
          //--tarif4 := ROUND((tarif4*persen_anastesi)/jml_anastesi,-2);
          //--diskon := ROUND((diskon*persen_anastesi)/jml_anastesi,-2);
          //-- update dulu data anastesi lain
          //--UPDATE bill_patient_row SET amount=tarif2,discount=diskon WHERE regpid=myrow.regpid AND bphid=11 AND bill_id IN (SELECT c.oodid FROM or_order_dokter c WHERE c.ootid=rs.ootid) AND title = 'kepala';
          //-- baru insert
          $deskripsi_bill = $rs_data->fields['jenis_operasi'] ." anastesi ". $rs_data->fields['nama_dokter'];
          $sql="INSERT INTO bill_patient_row 
            (regpid,bphid,bill_id,doctor_id,amount,numcount,discount,description,create_id,create_time,input_date,title,gmtid) 
            VALUES (".$rs_data->fields['regpid'].",$myid2,$oodid2,$doctor_id,$tarif4,1,$diskon,'$deskripsi_bill',$create_id,'$create_time',".$rs_data->fields['tgl_operasi'].",'$mystatus2',".$rs_data->fields['gmtid_anasthesi'].")
          ";
          //echo $sql."<br>";
          $ex5 = $base->dbQuery($sql);
        }                       
              $rs_2->moveNext();
      }             
      $rs->MoveNext();
    }
    die();
    if($this->get_var('act') == 'drop_alat')
    {
        $sql = "delete from or_order_alat where ooaid='".@intval($this->get_var('ooaid'))."'";
        $rs = $base->dbquery("delete from or_order_alat where ooaid='".@intval($this->get_var('ooaid'))."'");

        if($rs){
          $_SESSION['tambahalat1'] = '';
          $_SESSION['tambahalat2'] = '';
          $_SESSION['tambahalat3'] = '';
          $_SESSION['tambahalat4'] = '';
          unset($_SESSION['tambahalat1']);
          unset($_SESSION['tambahalat2']);
          unset($_SESSION['tambahalat3']);
          unset($_SESSION['tambahalat4']);
        
         die("<script language=\"javascript\">window.location.replace('?mod=detail_pasop&regpid=$regpid&ooid=$ooid&".MYSID."');</script>");
        }else{
          $err = "Data Tidak bisa dihapus !";
          die("<script language=\"javascript\">window.location.replace('?mod=detail_pasop&regpid=$regpid&error_msg=$err&ooid=$ooid&".MYSID."');</script>");
        }
    }

      $sqlooa= "DELETE FROM or_order_alat WHERE ooid='$ooid'";
      $rsooa=$base->dbquery($sqlooa);

      if (is_array($_SESSION['tambahalat1']))
      {
        $no = 0;
        foreach ($_SESSION['tambahalat1'] AS $eqid)
        {         
          $docid= $_SESSION['tambahalat3'][$no];
          $etid= $_SESSION['tambahalat4'][$no];         
          $nc=$_SESSION['tambahalat2'][$no];
          $no++;
          if(($docid != '') && ($etid != ''))
          {
            $sql="INSERT INTO or_order_alat(ooid,regpid,doctor_id,eqid,etid,numcount,diagnosa,modify_id,create_id) VALUES ('{$ooid}','{$regpid}','{$docid}','{$eqid}','{$etid}','{$nc}','{$diagnosa}','{$modify_id}','{$create_id}')";
          }
          elseif (($docid != '') && ($etid == ''))
          {
            $sql="INSERT INTO or_order_alat(ooid,regpid,doctor_id,eqid,numcount,diagnosa,modify_id,create_id) VALUES ('{$ooid}','{$regpid}','{$docid}','{$eqid}','{$nc}','{$diagnosa}','{$modify_id}','{$create_id}')";
          }
          elseif (($docid == '') && ($etid != ''))
          {
            $sql="INSERT INTO or_order_alat(ooid,regpid,etid,numcount,diagnosa,modify_id,create_id) VALUES ('{$ooid}','{$regpid}','{$etid}','{$nc}','{$diagnosa}','{$modify_id}','{$create_id}')";
          }
          else{
            $sql="INSERT INTO or_order_alat(ooid,regpid,eqid,numcount,diagnosa,modify_id,create_id) VALUES ('{$ooid}','{$regpid}','{$eqid}','{$nc}','{$diagnosa}','{$modify_id}','{$create_id}')";
          }
          $rs=$base->dbquery($sql);
        }
        $_SESSION['tambahalat1']=''; 
        $_SESSION['tambahalat2']='';
        $_SESSION['tambahalat3']='';
        $_SESSION['tambahalat4']='';
        unset($_SESSION['tambahalat1']); 
        unset($_SESSION['tambahalat2']);
        unset($_SESSION['tambahalat3']);
        unset($_SESSION['tambahalat3']);
      }   */
      
    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('DEBUG.');
    }
    
    if(!$ok) {
      $base->db->rollBackTrans();
      die('ERROR.');
    } else $base->db->commitTrans();    
    $base->kcfg['soft_error'] = false;
    //die();
    die('<script language="javascript">
            window.location.replace(\'?mod=ruang_operasi_order&page=operasi&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
          </script>');
    #$this->sub_list_pasien_operasi($base);   
  }/*}}}*/

    // {{{ sub_setup_kategori_ops()

    function sub_setup_kategori_ops(&$base)
    {
        $tpl =& $base->_get_tpl('operasi_kategori_list.html');
        $tpl->defineDynamicBlock(array('legend_entry', 'row'));

        $legend = array(
            array(
                'img'  => 'images/icon/waiting.gif',
                'desc' => $base->getLang('Edit Kategori')
            )
        );

        $this->assignLegend($tpl, $legend);

        $tpl->assign(array(
            'SID'       => MYSID,
            'TITLE'     => $base->getLang('DAFTAR KATEGORI OPERASI'),
            'NO'        => $base->getLang('No.'),
            'NAMA_KAT'  => $base->getLang('Nama Kategori'),
            'FUNGSI'    => $base->getLang('Fungsi'),
            'TAMBAH'    => $base->getLang('Tambah Kategori'),
      'Edit_Kategori'=> $base->getLang('Edit Kategori')
        ));

        $sql = 'SELECT '.
                    '*'.
               'FROM '.
                    'or_kategori '.
               'ORDER BY '.
                    'kategori';
        $res =& $base->dbQuery($sql);

        if ($res->EOF) {
            $tpl->assign('row', '');
            $this->_assign_tpl_empty($tpl);
        } else {
            $tpl->assign('EMPTY', '');
        }

        $reccount = $res->recordCount();

        // Build paging if record count greater than maximum record count to
        // display.
        $prevnext = '';
        if ($reccount > $base->kcfg['maxnum']) {
            Base::loadClass('navbar.teranavbar');
            $navbar = new TeraNavbar($base);
            $res =& $navbar->execute($sql, $base->kcfg['maxnum'],
                                     $base->kcfg['maxnum']);
            $links = $navbar->getLinks('all', 'on');
            foreach ($links as $link) {
                $prevnext .= $link . '&nbsp;&nbsp;';
            }
            $prevnext .= "<br>\n";
        }
        $tpl->assign('PREVNEXT', $prevnext);

        $no = 1;
        while ($row = $res->fetchRow()) {
            $tpl->assignDynamic('row', array(
                'VNO'       => $no,
                'ORKID'     => $row['orkid'],
                'VNAMA_KAT' => $row['kategori'],
            ));

            $no++;
            $tpl->parseConcatDynamic('row');
        }

        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ sub_setup_kategori_ops_add()

    function sub_setup_kategori_ops_add(&$base)
    {
        $this->_assign_tpl_setup_kategori_ops_form($base);
    }

    // }}}
    // {{{ sub_kategori_ops_add()

    function sub_kategori_ops_add($base)
    {
        $kategori = $this->get_var('kategori', null);

        if ($kategori !== null) {
            $sql = "INSERT INTO or_kategori(kategori) VALUES('$kategori')";
            $base->dbQuery($sql);
        }

        $this->sub_setup_kategori_ops($base);
    }

    // }}}
    // {{{ sub_setup_kategori_ops_edit()

    function sub_setup_kategori_ops_edit(&$base)
    {
        $this->_assign_tpl_setup_kategori_ops_form($base, 'edit');
    }

    // }}}
    // {{{ sub_kategori_ops_edit()

    function sub_kategori_ops_edit($base)
    {
        $orkid = $this->get_var('orkid', null);
        $kategori = $this->get_var('kategori', null);

        if ($orkid !== null && $kategori !== null) {
            $sql = "UPDATE or_kategori SET kategori = '$kategori'".
                   "WHERE orkid = $orkid";
            $base->dbQuery($sql);
        }

        $this->sub_setup_kategori_ops($base);
    }

    // }}}
    // {{{ _assign_tpl_setup_kategori_ops_form()

    function _assign_tpl_setup_kategori_ops_form(&$base, $mode = 'add')
    {
        $tpl =& $base->_get_tpl('operasi_kategori_form.html');

        $orkid = '';
        $kategori = '';
        $mod_cmd = 'kategori_ops_add';
        $title = $base->getLang('TAMBAH KATEGORI OPERASI');

        if ($mode == 'edit') {
            $orkid = $this->get_var('orkid', null);
            if ($orkid !== null) {
                $kategori = $base->dbgetOne("SELECT kategori FROM or_kategori WHERE orkid = $orkid");
            }
            $mod_cmd = 'kategori_ops_edit';
            $title = $base->getLang('EDIT KATEGORI OPERASI');
        }

        $tpl->assign(array(
            'SID'       => MYSID,
            'MOD_CMD'   => $mod_cmd,
            'ORKID'     => $orkid,
            'KATEGORI'  => $kategori,
            'TITLE'     => $title,
            'KAT_OPR'   => $base->getLang('Kategori Operasi'),
      'Simpan'  => $base->getLang('simpan'),
      'Batal'   => $base->getLang('batal'),
            'NAMA_KAT'  => $base->getLang('Nama Kategori')
        ));

        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ sub_setup_jenis_ops()

    function sub_setup_jenis_operasi(&$base)/*{{{*/
  {
    $tpl =& $base->_get_tpl('operasi_jenis_list.html');
    $tpl->defineDynamicBlock('row');
    $key = $this->get_var('key','');
    $mod = $this->get_var('mod');
    
    $tpl->assign(array(
            'SID'       => MYSID,
            'TITLE'     => $base->getLang('DAFTAR JENIS OPERASI'),
            'NO'        => $base->getLang('No.'),
            'NAMA_JNS'  => $base->getLang('Nama Jenis'),
            'FUNGSI'    => $base->getLang('Fungsi'),
            'TAMBAH'    => $base->getLang('Tambah Jenis'),
      'Edit_Jenis'=>$base->getLang('Edit jenis'),
      'ADD_OPERASI'=>$base->getLang('Tambah'),
      'Cari'=>$base->getLang('Cari'),
      'Vkey'=>$key,
      'mod'=>$mod,
      'SID'=>MYSID,
        ));
    
    $addSql = ($key != "")? "AND UPPER(nama) LIKE UPPER('%$key%') " : "";
    $sql = "SELECT * FROM or_jenis WHERE 1=1 $addSql ORDER BY nama";
    
    if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    foreach($arr as $k => $v){
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }  
      
    $link .= $add_link;
    global $QUERY_STRING;
    $QUERY_STRING = $link; 
      
    $p = new TeraNavbar($base,'row');
    $maxnum = 20;
    $rs = $p->Execute($sql,$maxnum,10);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    $no = 1+$arr['row']*$maxnum;
    
    if($rs->EOF){
      $tpl ->assign("row","<tr><td colspan='3'>tidak ada data</td></tr>");
    } else {
      while (!$rs->EOF) {   
        if ($rs->fields['is_active']=='t') {
          $aktif="menonaktifkan";
          $img_aktif = "mark4.gif";
        } else {
          $aktif="mengaktifkan";
          $img_aktif = "mark1.gif";
        }
        
        $edit ='<a href="#">      
            <img border="0" alt="'.$base->getLang('Edit Jenis Operasi').'!" src="images/icon/waiting.gif" onclick="NewWindow(\'?mod=operasi_jenis_nomenu&cmd=setup_jenis_operasi_form&act=edit&orjid='.$rs->fields['orjid'].'&'.MYSID.'\',\'Operasi\',\'500\',\'400\',\'yes\')">
            </a>'; # myTask : penunjang lainnya, ubah 200 >> 400
        $delete = '<a href="?mod=operasi_jenis&cmd=setup_jenis_operasi_act&act=del&orjid='.$rs->fields['orjid'].'&'.MYSID.'">
              <img border="0" alt="'.$base->getLang('Aktif/Nonaktif Jenis Operasi').'!" onclick="return confirm(\''.$base->getLang('Anda yakin akan '.$aktif.' jenis operasi ini').'?\');" src="images/'.$img_aktif.'">
              </a>';
      
        $tpl->assignDynamic('row',array(
          'VNO'     => $no,
	  'VJENIS_OPERASI'=> $rs->fields['nama'],
	  'VDEPARTEMEN' => $rs->fields['did'] !='' ? $base->dbGetOne("SELECT name_formal from department where did=".$rs->fields['did']) : '',
          'EDIT'      => $edit,
          'DELETE'    => $delete,
        ));
        $tpl->parseConcatDynamic('row');
        
        $no++;
        
        $rs->movenext();
      }
    }
    
    $this->tpl = $tpl;
  }/*}}*/
  
  function sub_setup_jenis_operasi_form(&$base)/*{{{*/
    {
        $tpl =& $base->_get_tpl('operasi_jenis_form.html');
    $act = $this->get_var("act");
        $orkid = '';
        $jenis = '';
        $mod_cmd = 'jenis_ops_add';
        $title = $base->getLang('TAMBAH JENIS OPERASI');
    $disabled ='';
    $addSql ='AND a.did NOT IN (SELECT b.did FROM or_jenis b)';
    
        if ($act == 'edit') {
      $disabled = "disabled='disabled'";
            $orjid = $this->get_var('orjid', null);
            if ($orjid !== null) {
                $jenis = $base->dbgetOne("SELECT nama FROM or_jenis WHERE orjid = $orjid");
        $did = $base->dbgetOne("SELECT did FROM or_jenis WHERE orjid = $orjid");
        $chkcardiologist = $base->dbgetOne("SELECT cardiologist FROM or_jenis WHERE orjid = $orjid");
            }
            $mod_cmd = 'jenis_ops_edit';
            $title = $base->getLang('EDIT JENIS OPERASI');
      $addSql = '';
        }
    
    $sqd = "SELECT a.name_formal, a.did FROM department a
        WHERE 1=1{$addSql}
        ORDER BY UPPER(a.name_formal)";
    $rd = $base->dbQuery($sqd);
    $vdept = $rd->getMenu2('did', $did, false, false, 0, 'class="textbox" '.$disabled.'');

    # myTask : penunjang lainnya
    $qor = "SELECT osjid, name FROM or_sub_jenis ORDER BY osjid";
    $ror = $base->dbQuery($qor);
    $sub_jenis_radio = '';
    $cur_osjid = $orjid ? $base->dbGetOne("SELECT osjid FROM or_jenis WHERE orjid = $orjid") : '';
    while ( !$ror->EOF )
    {
      $checked = $cur_osjid == $ror->fields['osjid'] ? 'checked' : '';
      $sub_jenis_radio .= '<span><input type="radio" name="osjid" value="'.$ror->fields['osjid'].'" '.$checked.'/>' . $ror->fields['name'] . '</span>';
      $ror->moveNext();
    }


        $tpl->assign(array(
            'SUB_JENIS_RADIO' => $sub_jenis_radio, #myTask : penunjang lainnya
            'SID'       => MYSID,
            'MOD_CMD'   => $mod_cmd,
            'ORJID'     => $orjid,
            'JENIS'     => $jenis,
            'TITLE'     => $title,
            'JNS_OPR'   => $base->getLang('Jenis Operasi'),
            'NAMA_JNS'  => $base->getLang('Nama Jenis'),
      'DEPT'    => $base->getLang('Departemen'),
      'VDEPT'   => $vdept,
      'Simpan'  => $base->getLang('Simpan'),
      'Batal'   => $base->getLang('Batal'),
      'CHKCARDIOLOGIST' => $chkcardiologist == 't' ? 'checked="checked"' : '',
      'act'   => $act,
        ));

        $this->tpl =& $tpl;
    }/*}}}*/
  
  function sub_setup_jenis_operasi_act(&$base)/*{{{*/
  {
    //$base->db->debug=true;
    $act = $this->get_var("act");
    $orjid  = $this->get_var('orjid','');
    $jenis = $this->get_var("jenis");
    $did = $this->get_var("did");
    $cardiologist = $this->get_var("cardiologist");
    
    $osjid = $this->get_var("osjid"); # myTask : penunjang lainnya

    if(($act=="edit" && $orjid=="")||($act=="del" && $orjid=="")){
      echo "<script>window.location.replace('main.php');</script>";
    }
    
    if ($act=="add") {
      $ketact = "tambah jenis operasi";     
      # myTask : penunjang lainnya
      $sql = "INSERT INTO or_jenis(nama, did, cardiologist, osjid) VALUES('$jenis', $did, ".($cardiologist == 't' ? 'TRUE' : 'FALSE').", ".($osjid?$osjid:'NULL').")";
      $ok = $base ->dbQuery($sql);
      
    } elseif ($act=="edit" && $orjid!="") {
      $ketact = "edit jenis operasi";
      # myTask : penunjang lainnya
      $sql = "UPDATE or_jenis SET nama = '$jenis', cardiologist = ".($cardiologist == 't' ? 'TRUE' : 'FALSE').", osjid=".($osjid?$osjid:'NULL')." WHERE orjid = $orjid";
      $ok = $base ->dbQuery($sql);
      
    } elseif ($act=="del" && $orjid!="") {
      $is_active = $base->dbgetOne("SELECT is_active FROM or_jenis WHERE orjid = $orjid");
      if ($is_active=='t') { 
        $is_active="f"; 
        $ketact = $base->getLang("penonaktifan jenis operasi");     
      } else { 
        $is_active="t" ;
        $ketact = $base->getLang("pengaktifan jenis operasi");
      }
      
      $sql = "UPDATE or_jenis SET is_active = '$is_active' WHERE orjid = $orjid";
      $ok = $base ->dbQuery($sql);
      
      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('DEBUGING.........');
      }
      
      if($ok)
      {
        
        $base->db->commitTrans();
        die("<script language='javascript'>alert('".$base->getLang('Proses')." $ketact ".$base->getLang('sukses')."'); window.location.replace('?mod=operasi_jenis&cmd=setup_jenis_operasi&".MYSID."');</script>");
        /*die("<script language='javascript'>alert('".$base->getLang('Proses')." $ketact ".$base->getLang('sukses')."'); window.location.reload();</script>");*/
      }
      else 
      {
        $base->db->rollbackTrans();
        die("<script language='javascript'>alert('".$base->getLang('Proses')." $ketact ".$base->getLang('gagal')."');window.location.replace('?mod=operasi_jenis&cmd=setup_jenis_operasi&".MYSID.";</script>");
      }
    }
    
    if($base->db->debug==true)
    {
      $base->db->rollBackTrans();
      die('DEBUGING.........');
    }
    
    if($ok)
    {
      
      $base->db->commitTrans();
      die("<script language='javascript'>alert('".$base->getLang('Proses')." $ketact ".$base->getLang('sukses')."'); window.opener.location.reload(); window.close();</script>");
    }
    else 
    {
      $base->db->rollbackTrans();
      die("<script language='javascript'>alert('".$base->getLang('Proses')." $ketact ".$base->getLang('gagal')."'); window.opener.location.reload(); window.close();</script>");
    }

    /*die ("<script language=\"javascript\">window.location.replace('?mod=operasi_jenis&cmd=operasi_list_tindakan&".MYSID."');</script>");*/
    
  }/*}}}*/
  
    function sub_setup_jenis_ops(&$base)
    {   
        $tpl =& $base->_get_tpl('operasi_jenis_list_old.html');
        $tpl->defineDynamicBlock(array('legend_entry', 'row'));

        $legend = array(
            array(
                'img'  => 'images/icon/waiting.gif',
                'desc' => $base->getLang('Edit Jenis')
            )
        );

        $this->assignLegend($tpl, $legend);

        $tpl->assign(array(
            'SID'       => MYSID,
            'TITLE'     => $base->getLang('DAFTAR JENIS OPERASI'),
            'NO'        => $base->getLang('No.'),
            'NAMA_JNS'  => $base->getLang('Nama Jenis'),
            'FUNGSI'    => $base->getLang('Fungsi'),
            'TAMBAH'    => $base->getLang('Tambah Jenis'),
      'Edit_Jenis'=>$base->getLang('Edit jenis')
        ));

        $sql = 'SELECT '.
                    '*'.
               'FROM '.
                    'or_jenis '.
               'ORDER BY '.
                    'nama';
        $res =& $base->dbQuery($sql);

        if ($res->EOF) {
            $tpl->assign('row', '');
            $this->_assign_tpl_empty($tpl);
        } else {
            $tpl->assign('EMPTY', '');
        }

        $reccount = $res->recordCount();

        // Build paging if record count greater than maximum record count to
        // display.
        $prevnext = '';
        if ($reccount > $base->kcfg['maxnum']) {
            Base::loadClass('navbar.teranavbar');
            $navbar = new TeraNavbar($base);
            $res =& $navbar->execute($sql, $base->kcfg['maxnum'],
                                     $base->kcfg['maxnum']);
            $links = $navbar->getLinks('all', 'on');
            foreach ($links as $link) {
                $prevnext .= $link . '&nbsp;&nbsp;';
            }
            $prevnext .= "<br>\n";
        }
        $tpl->assign('PREVNEXT', $prevnext);

        $no = 1;
        while ($row = $res->fetchRow()) {
            $tpl->assignDynamic('row', array(
                'VNO'       => $no,
                'ORJID'     => $row['orjid'],
                'VNAMA_JNS' => $row['nama'],
            ));

            $no++;
            $tpl->parseConcatDynamic('row');
        }

        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ sub_setup_jenis_ops_add()

    function sub_setup_jenis_ops_add(&$base)
    {
        $this->_assign_tpl_setup_jenis_ops_form($base);
    }

    // }}}
    // {{{ sub_jenis_ops_add()

    function sub_jenis_ops_add($base)
    {
        $jenis = $this->get_var('jenis', null);
    $did = $this->get_var('did', null);
        
        if ($jenis !== null) {
            $sql = "INSERT INTO or_jenis(nama, did) VALUES('$jenis', $did)";
            $base->dbQuery($sql);
        }
    
        $this->sub_setup_jenis_ops($base);
    }

    // }}}
    // {{{ sub_setup_jenis_ops_edit()

    function sub_setup_jenis_ops_edit(&$base)
    {
        $this->_assign_tpl_setup_jenis_ops_form($base, 'edit');
    }

    // }}}
    // {{{ sub_jenis_ops_edit()

    function sub_jenis_ops_edit($base)
    {
        $orjid = $this->get_var('orjid', null);
        $jenis = $this->get_var('jenis', null);

        if ($orjid !== null && $jenis !== null) {
            $sql = "UPDATE or_jenis SET nama = '$jenis'".
                   "WHERE orjid = $orjid";
            $base->dbQuery($sql);
        }

        $this->sub_setup_jenis_ops($base);
    }

    // }}}
    // {{{ _assign_tpl_setup_jenis_ops_form()

    function _assign_tpl_setup_jenis_ops_form(&$base, $mode = 'add')
    {
        $tpl =& $base->_get_tpl('operasi_jenis_form_old.html');

        $orkid = '';
        $jenis = '';
        $mod_cmd = 'jenis_ops_add';
        $title = $base->getLang('TAMBAH JENIS OPERASI');

        if ($mode == 'edit') {
            $orjid = $this->get_var('orjid', null);
            if ($orjid !== null) {
                $jenis = $base->dbgetOne("SELECT nama FROM or_jenis WHERE orjid = $orjid");
        $did = $base->dbgetOne("SELECT did FROM or_jenis WHERE orjid = $orjid");
            }
            $mod_cmd = 'jenis_ops_edit';
            $title = $base->getLang('EDIT JENIS OPERASI');
        }
    
    $sqd = "SELECT name_formal, did FROM department ORDER BY UPPER(name_formal)";
    $rd = $base->dbQuery($sqd);
    $vdept = $rd->getMenu2('did', $did, false, false, 0, 'class="textbox"');

        $tpl->assign(array(
            'SID'       => MYSID,
            'MOD_CMD'   => $mod_cmd,
            'ORJID'     => $orjid,
            'JENIS'     => $jenis,
            'TITLE'     => $title,
            'JNS_OPR'   => $base->getLang('Jenis Operasi'),
            'NAMA_JNS'  => $base->getLang('Nama Jenis'),
      'DEPT'    => $base->getLang('Departemen'),
      'VDEPT'   => $vdept,
      'Simpan'  => $base->getLang('Simpan'),
      'Batal'   => $base->getLang('Batal')
        ));

        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ _assign_tpl_empty()

    function _assign_tpl_empty(&$tpl, $colspan, $message)
    {
        $empty = sprintf(
            '<tr bgcolor="#f5f5f5" height="20">'.
              '<td colspan="%d">'.
                '<center>'.
                  '<font color="red">%s</font>'.
                '</center>'.
              '</td>'.
            '</tr>',
            $colspan, $message);

        $tpl->assign('EMPTY', $message);
    }

    // }}}
    
    function sub_plasma_operasi($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('one_var.html');
        $hnsid=$this->get_var('hnsid');
        $tpl->assign('ONE','<script language="javascript">
        NewWindow(\'plasma.php?mod=operasi_plasma_rain&hnsid='.$hnsid.'&'.MYSID.'\',\'plasma\',1024,1024,\'no\');
        </script>');
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_plasma_operasi_rain($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('plasma_operasi_rawatinap.html'); // HTML ini berisi iframe utl nge-list pasien
        $tpl->assign('SID', MYSID);
        $tpl->assign('HNSID', $this->get_var('hnsid'));
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_plasma_operasi_patient_list_rain($base)/*{{{*/ 
    {
        $dt = new dateparse;
        $hnsid = $this->get_var('hnsid'); //value ngambil dari querystring, sebagai id dari lantai
        $tpl = $base->_get_tpl('plasma_operasi_rain_patient_list.html'); //get html template
        $tpl->defineDynamicBlock('row');
        $tpl->assign(array(
        'ROOM'        => $base->getLang('RUANG'),
        'BED_NUM'        => $base->getLang('Bed #'),
        'NAME'        => $base->getLang('Nama Pasien'),
        'DOCTOR'        => $base->getLang('Dokter'),
        'REG_DATE'        => $base->getLang('Tgl Reg'),
        'VURL'        => $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_patient_list_rain&hnsid='.$hnsid.'&' . MYSID,
        ));
        //Query list pasien dan bed/kamar. Ditampilin hanya bed/room yg ada pasien dirawat.
        $sql="SELECT a.pid,a.regpid,a.reg_date,b.name_real,b.name_marga,b.sex,d.room_prefix,d.room_nr,e.bed_nr,e.start_booked,a.doctor_id
        FROM regpatient a,person b,hotel_class c,hotel_room d,hotel_bed e,hotel_nurse_station f
        WHERE a.pid=b.pid AND a.is_discharged='f' AND a.is_inpatient='t' AND a.current_bed_nr IS NOT NULL AND a.current_bed_nr=e.hbid AND
        c.hcid=d.hcid AND d.hrid=e.hrid AND d.hnsid=f.hnsid AND d.hnsid={$hnsid}";
        $rs = $base->dbQuery($sql);
        if($rs->EOF)
        {
           $tpl->assign('ROOMNO',"");
           $tpl->assign('BEDNO',"");
           $tpl->assign('SEXIMG',"");
           $tpl->assign('NAMA',"");
           $tpl->assign('VSTAR',"");
           $tpl->assign('VTANGGAL_MSK',"");
           $tpl->assign('VDOCTOR',"");
           $tpl->assign('MARQUE',"");
           $tpl->assign('END_MARQUE',"");
        }
        else
        {
            $tpl->assign('MARQUE',"<marquee behavior=\"scroll\" direction=\"down\" scrollamount=\"2\" scrolldelay=\"10\" height=\"420\" width=\"100%\" onmouseover=\"this.stop()\" onmouseout=\"this.start()\">");
            $tpl->assign('END_MARQUE',"</marquee>");
        }
    while (!$rs->EOF)
    {
        $img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">'; //Untuk munculin icon jenis kelamin (l/p)
        $room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}"; // Untuk menampilkan format nama room dan nomer room
        if($rs->fields['regpid'])// Kalau ada pasien yang menempati, maka tanggal booked ditampilin, kalo gak ada gak usah
        {
            $tglmsk = $dt->dbtstamp2string($rs->fields['start_booked']); // Tanggal mulai pasien dimasukankedalam kamar (tanggal book)
        }
        else
        {
            $tglmsk = "";
        }
    
    //perubahan sementara (antio)
    if($rs->fields['pid'] == '8840')
    {
      $nama = '-';
    }
    else
    {
      $nama = $rs->fields['name_real'].' '.$rs->fields['name_marga'];
    }
    
        $tpl->assignDynamic('row', array( //assign value to show on html format
        'ROOMNO'      => $room_no,
        'BEDNO'       => "{$rs->fields['bed_nr']} ",
        'SEXIMG'      => $img,
        'VDOCTOR'      => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
        'SEX'         => $base->getLang($this->get_sex($rs->fields['sex'])),
        
        // 'NAMA'        => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
        'NAMA'        => $nama,
        
        'VTANGGAL_MSK'     => $tglmsk,
        'BGCOL'       => $colisi[$col],
        'IDPASIEN'    => $rs->fields['pid'],
        'VMRN'        => "[".$this->get_medical_record_id($rs->fields['pid'])."]",
        'VSTAR'       => $star,
        'SID'         => MYSID
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
    }    
    $this->tpl = $tpl; 
  }/*}}}*/
  
  function sub_operasi_list_ruangan($base)
  {
    $tpl = $base->_get_tpl('list_ruang_operasi.html');
    $tpl->defineDynamicBlock('row');
    
     $tpl->assign(array(
      'TITLE'       => $base->getLang('Ruang Operasi'),
      'NO'            => $base->getLang('NO'),
      'ROOM_NAME'         => $base->getLang('Nama Ruangan'),
      'LOCATION'          => $base->getLang('Lokasi'),
      'Tambah'      => $base->getLang('Tambah'),
      'ADD_OPERASI_ROOM'  => $base->getLang('Tambah Ruang Operasi'),
    ));
    
    $sql = "SELECT * FROM or_room";
    $rs=$base->dbQuery($sql);
    if($rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VNO'         => '',
        'VROOM_NAME'    => '',
        'VLOCATION'     => '',
        'vfunction'   => '',
      ));
      $tpl->parseConcatDynamic('row');
    }
    $no=1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VNO'         => $no,
        'VROOM_NAME'    => $rs->fields['room_name'],
        'VLOCATION'     => $rs->fields['room_location'],
        'vfunction'   => '<input type="button" name="edit" value="Edit" onclick="window.open(\'?mod=operasi_noheader&cmd=tambah_ruangan&mode=edit&id='.$rs->fields['orrid'].'&'.MYSID.'\',\'Edit Operasi Room\',\'width=500,height=400\');"> &nbsp; <input type="button" name="delete" value="Delete" onclick="window.location.replace(\'?mod=operasi_noheader&cmd=hapus_ruangan&id='.$rs->fields['orrid'].'&'.MYSID.'\');">',
      ));
      $tpl->parseConcatDynamic('row');
      $no++;
      $rs->moveNext();
    }    
    $this->tpl = $tpl; 
  }
  
  
  function sub_tambah_ruangan($base)
  {
    $mode=$this->get_var('mode');
    $id=$this->get_var('id');
    if($mode=='edit')
    {
      $tpl = $base->_get_tpl('one_var.html');
      $sql = "SELECT * FROM or_room WHERE orrid={$id}";
      $rs=$base->dbQuery($sql);
      $is_checked = ($rs->fields['is_mata']=='t')?'checked="checked"':'';

      # myTask : penunjang lainnya
      $qor = "SELECT osjid, name FROM or_sub_jenis ORDER BY osjid";
      $ror = $base->dbQuery($qor);
      $sub_jenis_radio = '';
      $cur_osjid = $rs->fields['osjid'];
      while ( !$ror->EOF )
      {
        $checked = $cur_osjid == $ror->fields['osjid'] ? 'checked' : '';
        $sub_jenis_radio .= '<span><input type="radio" name="osjid" value="'.$ror->fields['osjid'].'" '.$checked.'/>' . $ror->fields['name'] . '</span>';
        $ror->moveNext();
      }

      $tpl->assign('ONE','
          <h1>Edit Ruangan Operasi</h1>
          <div class="listing">
          <form method="POST" action="?mod=operasi_jenis&cmd=add_ruangan&'.MYSID.'">
          <table>
            <input type="hidden" name="mode" value="'.$mode.'">
            <input type="hidden" name="orrid" value="'.$id.'">
            <tr>
              <td class="label">Room Name</td><td><input type="text" name="room_name" value="'.$rs->fields['room_name'].'"></td>
            <tr>
            </tr>
              <td class="label">Room Location</td><td><input type="text" name="room_location" value="'.$rs->fields['room_location'].'"></td>
            </tr>
            </tr>
              <td class="label">Adalah Ruangan OK Mata</td><td><input type="checkbox" name="is_mata" value="t" '.$is_checked.' ></td>
            </tr>
            <!-- myTask : penunjang lainnya -->
            </tr>
              <td class="label">Sub Jenis <i style="color:red">*Untuk keperluan penunjang lainnya</i></td>
              <td>
                '.$sub_jenis_radio.'
              </td>
            </tr>
          <table>
          <input type="submit" name="edit" value="Edit"> &nbsp; <input type="button" name="batal" value="Batal" onclick="window.close();">
          </form>
          </div>
      ');
      $this->tpl = $tpl;
    }
    else if($mode=='add')
    {
      $tpl = $base->_get_tpl('one_var.html');

      # myTask : penunjang lainnya
      $qor = "SELECT osjid, name FROM or_sub_jenis ORDER BY osjid";
      $ror = $base->dbQuery($qor);
      $sub_jenis_radio = '';
      $cur_osjid = '';
      while ( !$ror->EOF )
      {
        $checked = $cur_osjid == $ror->fields['osjid'] ? 'checked' : '';
        $sub_jenis_radio .= '<span><input type="radio" name="osjid" value="'.$ror->fields['osjid'].'" '.$checked.'/>' . $ror->fields['name'] . '</span>';
        $ror->moveNext();
      }

      $tpl->assign('ONE','
          <h1>Add Ruangan Operasi</h1>
          <div class="listing">
          <form method="POST" action="?mod=operasi_jenis&cmd=add_ruangan&'.MYSID.'">
          <table>
            <input type="hidden" name="mode" value="'.$mode.'">
            <tr>
              <td class="label">Room Name</td><td><input type="text" name="room_name" value=""></td>
            <tr>
            </tr>
              <td class="label">Room Location</td><td><input type="text" name="room_location" value=""></td>
            </tr>
            </tr>
              <td class="label">Adalah Ruangan OK Mata</td><td><input type="checkbox" name="is_mata" value="t" ></td>
            </tr>
            <!-- myTask : penunjang lainnya -->
            </tr>
              <td class="label">Sub Jenis <i style="color:red">*Untuk keperluan penunjang lainnya</i></td>
              <td>
                '.$sub_jenis_radio.'
              </td>
            </tr>
          <table>
          <input type="submit" name="add" value="Add"> &nbsp; <input type="button" name="batal" value="Batal" onclick="window.close();">
          </form>
          </div>
      ');
      $this->tpl = $tpl;
    }
  }
  
  function sub_add_ruangan($base)
  {
    $mode=$this->get_var('mode');
    $id=$this->get_var('orrid');
    $room_name=$this->get_var('room_name');
    $room_location=$this->get_var('room_location');
    $is_mata = $this->get_var('is_mata','f');
    
    $osjid = $this->get_var('osjid',''); # myTask : penunjang lainnya
    
    if($mode=='edit')
    {
      # myTask : penunjang lainnya
      $sql = "Update or_room SET room_name='{$room_name}',room_location='{$room_location}', is_mata='{$is_mata}', osjid=".($osjid?$osjid:'NULL')." WHERE orrid={$id}";
      $rs=$base->dbQuery($sql);
      die("<script>window.opener.location.reload();window.close();</script>");
    }
    else if($mode=='add')
    {
      # myTask : penunjang lainnya
      $sql = "INSERT INTO or_room (room_name,room_location, is_mata, osjid) VALUES ('{$room_name}','{$room_location}','{$is_mata}', ".($osjid?$osjid:'NULL').")";
      $rs=$base->dbQuery($sql);
      die("<script>window.opener.location.reload();window.close();</script>");
    }
  }
  
  function sub_hapus_ruangan($base)
  {
    $id=$this->get_var('id');
    
    $cek = $base->dbgetone("SELECT povid FROM perjanjian_ok_vk WHERE orrid = ".$id);
    
    if($cek !='')
    {
      $msg = "alert('Ruangan tidak bisa di hapus karena sudah ada Perjanjian Operasi di ruangan tersebut.');";
    }
    
    $cek2 = $base->dbgetone("SELECT ooid FROM or_order WHERE orrid = ".$id);
    
    if($cek2 !='')
    {
      $msg = "alert('Ruangan tidak bisa di hapus karena sudah ada Pasien Operasi di ruangan tersebut.');";
    }
    
    if($cek == '' && $cek2 == '')
    {
      $sql="DELETE FROM or_room WHERE orrid={$id}";
      $base->dbQuery($sql);
    }
    
    die("<script>".$msg."window.location.replace('?mod=operasi_jenis&cmd=operasi_list_ruangan&".MYSID."');</script>");
  }



  function sub_edit_detail_operasi($base){

  $tpl = $base->_get_tpl('edit_detail_operasi.html');
//  $base->db->debug =true;
  $ooid = $this->get_var('ooid');
  $ootid = $this->get_var('ootid');
  $pid = $this->get_var('pid');


  $sqd = "SELECT a.*,b.jam_lebih,c.tdkname,b.or_type,
      (SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
      (SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
      c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5,
      a.jam_masuk_kamar_ok,a.jam_keluar_kamar_ok,a.jam_selesai_operasi
      FROM or_order_tdk a,or_order b,or_tindakan c
      WHERE a.ooid=b.ooid 
      AND a.otdkid=c.otdkid
      AND a.ootid = $ootid 
      AND b.ooid= $ooid";
  $rs = $base->dbQuery($sqd);
//  echo "<pre>".$sqd."</pre>";
  $var_date = explode(' ', $rs->fields['tgl_tindakan']);
  $var_dt = explode('-', $var_date[0]);
  $var_jam = explode(':', $var_date[1]);

  $d = $var_dt[2];
  $m = $var_dt[1];
  $y = $var_dt[0];


  $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
  $CBTIPE_ANAS  = $rs_tipean->getMenu2('oaid',$rs->fields['oaid'],true,false,0," id='oaid' class='textbox' ");
  
  $rs_tipeasa   = $base->dbquery("SELECT asa_name, oasaid FROM or_asa ORDER BY asa_name");
  $CBTIPE_ASA = $rs_tipeasa->getMenu2('oasaid',$rs->fields['oasaid'],true,false,0," id='oasaid' class='textbox' ");


    $tgls = "<select name=\"d\" id=\"d\" class=\"textbox\" style=\"width:50px\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\" style=\"width:120px\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\" style=\"width:80px\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";    
  

  $sql_or_type = "SELECT ortype_name, otid FROM or_type ORDER BY urutan";
  $rs_or_type  = $base->dbQuery($sql_or_type);
  $or_type     = $rs_or_type->getMenu2('or_type', $this->get_var('or_type', $rs->fields['or_type']), true, false, 0, 'id="or_type"');

  $sql_use_type = "SELECT utname, utid FROM use_type ORDER BY utid";
  $rs_use_type = $base->dbQuery($sql_use_type);
  $use_type = $rs_use_type->getMenu2('use_type', $this->get_var('use_type', $rs->fields['use_type']), true, false, 0, 'id="use_type" class="textbox"');


  $tpl->assign(array(
    'CMBTPANS'      => $CBTIPE_ANAS,
    'CMBTPASA'      => $CBTIPE_ASA,
    'VOR_TYPE'      => $or_type,
    'VOR_USE'     => $use_type,
    'VTGL'          => $tgls,
    'DETAILTINDAKAN'  => $rs->fields['detail_tindakan'],
    'OOID'        => $ooid,
    'OOTID'       => $ootid,
    'VJAM_MO'     => ($rs->fields['jam_masuk_kamar_ok'] != '' ) ? date('H:i',strtotime($rs->fields['jam_masuk_kamar_ok'])): '',
    'VJAM_KO'     => ($rs->fields['jam_keluar_kamar_ok'] != '' ) ? date('H:i',strtotime($rs->fields['jam_keluar_kamar_ok'])): '',
    'VJAM_SO'     => ($rs->fields['jam_selesai_operasi'] != '' ) ? date('H:i',strtotime($rs->fields['jam_selesai_operasi'])): '',
    'VJAM'          => ($this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1]))=='')?date("H:i"):$this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1])),
  ));

  $this->tpl = $tpl;
  }


  function sub_edit_detail_operasi_act($base){
  $ooid = $this->get_var('ooid');
  $ootid = $this->get_var('ootid');

    $d      = $this->get_var('d');
    $m      = $this->get_var('m');
    $y      = $this->get_var('y');
    $jam_mo = $this->get_var('jam_mo');
    $jam_ko = $this->get_var('jam_ko');
    $jam_so = $this->get_var('jam_so');
    $mcid   = $_SESSION['userdata']->pid;
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl    = date('Y-m-d',$tstamp);
    $detail_tindakan = $this->get_var('detail_tindakan');
    $use_type = $this->get_var('use_type');
    $oaid = $this->get_var('oaid');
    $oasaid = ($this->get_var('oasaid')!='' ) ? $this->get_var('oasaid') : 0;
    $or_type = $this->get_var('or_type');

    $get_tgl_selesai_operasi = $base->dbGetone("SELECT tgl_selesai FROM or_order where ooid = '".$ooid."'");
    $new_tgl_selesai = date('d-m-Y',strtotime($get_tgl_selesai_operasi)).' '.$jam_ko.':00';

   
  $sql  = "UPDATE or_order_tdk
            SET 
              tgl_tindakan='".$tgl.' '.$this->get_var('jam2')."',
              detail_tindakan='".$detail_tindakan."',
         --     use_type='".$use_type."', -- di hide karna jadi error, di inputan nya sudah di hide juga
              oaid='".$oaid."',
              oasaid='".$oasaid."',
              jam_masuk_kamar_ok='".$jam_mo."',
              jam_selesai_operasi='".$jam_so."'
          WHERE ootid=".$ootid;
  $ok   = $base->dbQuery($sql);

  $sql2   = "UPDATE or_order set or_type='".$or_type."' where ooid=".$ooid;
  $ok2  = $base->dbQuery($sql2);

  die("<Script language='javascript'>alert('update sukses!');window.close();</script>");
  }

  function sub_edit_detail_operasi_old16agt($base){

  $tpl = $base->_get_tpl('edit_detail_operasi.html');
//  $base->db->debug =true;
  $ooid = $this->get_var('ooid');
  $ootid = $this->get_var('ootid');
  $pid = $this->get_var('pid');


  $sqd = "SELECT a.*,b.jam_lebih,c.tdkname,b.or_type,
      (SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
      (SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
      c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
      FROM or_order_tdk a,or_order b,or_tindakan c
      WHERE a.ooid=b.ooid 
      AND a.otdkid=c.otdkid 
      AND b.ooid= $ooid";
  $rs = $base->dbQuery($sqd);
  $var_date = explode(' ', $rs->fields['tgl_tindakan']);
  $var_dt = explode('-', $var_date[0]);
  $var_jam = explode(':', $var_date[1]);

  $d = $var_dt[2];
  $m = $var_dt[1];
  $y = $var_dt[0];


  $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
  $CBTIPE_ANAS  = $rs_tipean->getMenu2('oaid',$rs->fields['oaid'],true,false,0," id='oaid' class='textbox' ");
  
  $rs_tipeasa   = $base->dbquery("SELECT asa_name, oasaid FROM or_asa ORDER BY asa_name");
  $CBTIPE_ASA = $rs_tipeasa->getMenu2('oasaid',$rs->fields['oasaid'],true,false,0," id='oasaid' class='textbox' ");


    $tgls = "<select name=\"d\" id=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";    
  

  $sql_or_type = "SELECT ortype_name, otid FROM or_type ORDER BY urutan";
  $rs_or_type  = $base->dbQuery($sql_or_type);
  $or_type     = $rs_or_type->getMenu2('or_type', $this->get_var('or_type', $rs->fields['or_type']), true, false, 0, 'id="or_type"');

  $sql_use_type = "SELECT utname, utid FROM use_type ORDER BY utid";
  $rs_use_type = $base->dbQuery($sql_use_type);
  $use_type = $rs_use_type->getMenu2('use_type', $this->get_var('use_type', $rs->fields['use_type']), true, false, 0, 'id="use_type" class="textbox"');


  $tpl->assign(array(
    'CMBTPANS'      => $CBTIPE_ANAS,
    'CMBTPASA'      => $CBTIPE_ASA,
    'VOR_TYPE'      => $or_type,
    'VOR_USE'     => $use_type,
    'VTGL'          => $tgls,
    'DETAILTINDAKAN'  => $rs->fields['detail_tindakan'],
    'OOID'        => $ooid,
    'OOTID'       => $ootid,
    'VJAM'          => ($this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1]))=='')?date("H:i"):$this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1])),
  ));

  $this->tpl = $tpl;
  }


  function sub_edit_detail_operasi_actold16agt($base){
  $ooid = $this->get_var('ooid');
  $ootid = $this->get_var('ootid');

    $d      = $this->get_var('d');
    $m      = $this->get_var('m');
    $y      = $this->get_var('y');
    $mcid   = $_SESSION['userdata']->pid;
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl    = date('Y-m-d',$tstamp);
    $detail_tindakan = $this->get_var('detail_tindakan');
    $use_type = $this->get_var('use_type');
    $oaid = $this->get_var('oaid');
    $oasaid = $this->get_var('oasaid');
    $or_type = $this->get_var('or_type');

  $sql  = "UPDATE or_order_tdk
            SET 
              tgl_tindakan='".$tgl.' '.$this->get_var('jam2')."',
              detail_tindakan='".$detail_tindakan."',
              use_type='".$use_type."',
              oaid='".$oaid."',
              oasaid='".$oasaid."'
          WHERE ootid=".$ootid;
  $ok   = $base->dbQuery($sql);

  $sql2   = "UPDATE or_order set or_type='".$or_type."' where ooid=".$ooid;
  $ok2  = $base->dbQuery($sql2);

  die("<Script language='javascript'>alert('update sukses!');window.close();</script>");
  }

  function sub_ajax_list_is_known_operasi($base)/*{{{*/
  {

    $start = $this->get_var('start');
    $end   = $this->get_var('end');
//	$base->db->debug=true;
    $sql = "SELECT ooid,pid,(CASE WHEN TBL.pid = 0 THEN TBL.nama_bebas ELSE (SELECT f.name_real FROM person f WHERE f.pid=TBL.pid)END) as name_real,is_known, is_already_order FROM ((SELECT a.orrid, a.ooid,a.regpid,a.doctor_id,a.tgl_operasi AS tgl_operasi,a.log_operasi
                  ,NULL AS peid,a.is_odc,a.tgl_pesan,b.pid,'f' AS is_perjanjian,a.tgl_selesai AS tgl_selesai, (SELECT f.name_real FROM person f WHERE f.pid=a.create_id) as petugas, a.create_time, a.is_known , 't' as is_already_order,b.nama_bebas
            FROM or_order a,regpatient b
            WHERE a.regpid=b.regpid AND a.status_approve = 0 AND (a.tgl_selesai IS NULL OR b.is_discharged='f'))
            UNION ALL
            (SELECT x.orrid, x.povid AS ooid,y.regpid AS regpid,x.doctor_id,x.tgl_operasi AS tgl_operasi,x.log_operasi
                  ,x.peid AS peid,(CASE WHEN (y.tipe_janji=2) THEN TRUE ELSE FALSE END) AS is_odc,x.tgl_pesan,y.pid AS pid,'t' AS is_perjanjian
          ,NULL AS tgl_selesai, (SELECT f.name_real FROM person f WHERE f.pid=x.create_id) as petugas, x.create_time, null as is_known, 'f' as is_already_order,y.nama as nama_bebas
            FROM perjanjian_ok_vk x,perjanjian y
            WHERE x.peid=y.peid AND tipe_operasi=1 AND x.is_valid='f')
      /*UNION ALL
            (SELECT NULL as orrid, a.regpid as ooid, a.regpid, a.doctor_id, a.reg_date as tgl_operasi
            , a.referrer_notes as log_operasi, -1 as peid, NULL as is_odc
            , a.reg_date as tgl_pesan, a.pid, 'f' AS is_perjanjian,NULL AS tgl_selesai, (SELECT f.name_real FROM person f WHERE f.pid=a.create_id) as petugas, a.create_time, null as is_known, 'f' as is_already_order
             FROM regpatient a
             WHERE a.is_discharged='f' AND a.illnes_category=5 
                   AND a.regpid NOT IN (
                                    SELECT a.regpid
                                    FROM or_order a,regpatient b
                                    WHERE a.regpid=b.regpid AND a.orrid='1'
                                           AND (a.tgl_selesai IS NULL OR b.is_discharged='f')
                                       )
             )*/
      
      ) AS TBL
      WHERE date(tgl_operasi) BETWEEN date('$start') AND date('$end')  AND (TBL.is_known is FALSE  OR TBL.is_known is null)
            ORDER BY tgl_operasi";
    $rs = $base->dbquery($sql);
    $return  = array();
    $data  = array();
    if($rs->EOF){
      $success = false;
    }
    
    $x=0;
    if(!$rs->EOF){
      $success = true;
      while(!$rs->EOF)
      {
        $data[$x] = array(
          'ooid'=>$rs->fields['ooid'],
          'pid'=>$rs->fields['pid'],
          'name_real'=>$rs->fields['name_real'],
          'is_known'=>$rs->fields['is_known'],
          'is_already_order'=>$rs->fields['is_already_order'],
          );
        $x++;
        $rs->moveNext();
      }
  }
    $return = array(
      'success'=>$success,
      'data'=>$data,
      );

    echo json_encode($return);
    die();
            
  }/*}}}*/

  function sub_ajax_update_isknown($base)/*{{{*/
  {
    //$base->db->debug = true;
    //if($_SESSION['userdata']->pid==1) $base->db->debug = true;

    $success = false;
    $message = "Error Not defined!";
    $data    = json_decode(str_replace('\\', '',$this->get_var('raws')));
    
    if($base->db->debug){
      echo "<h1>sub_ajax_update_isknown</h1>";
      echo "<pre>";
      print_r($data);
      echo "</pre>";
    }

    // , '".$data[$x]->str_is_spv."',".$_SESSION['userdata']->pid.",'now()')
    $base->db->beginTrans();
        for($x=0;$x<count($data);$x++)
        {  
          $ok = $base->dbQuery("UPDATE or_order SET is_known='t' WHERE ooid=".$data[$x]->str_ooid."");

        }


    if($base->db->debug OR !$ok)
        {
            $base->db->rollBackTrans();
            $success = true;
            $message = "DEBUG :: or_order";
        }
        if(!$ok){
           $message = "Transaksi Gagal !";
           $success = false;
           $base->db->rollBackTrans(); 
        
        }else{
          $message = "Transaksi Berhasil";
          $success = true;
          $base->db->commitTrans();
        
        }
    $result = array(
      'success'=>$success,
      'message'=>$message,
      );                      

    echo json_encode($result);
    die();

  }/*}}}*/
  
    function sub_list_approval_ok ($base) /*{{{*/
    {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('list_approval_ok.html');

      $dp = New DateParse;
      $tpl->defineDynamicBlock(array('row','header_list')); # myTask : penunjang lainnya
      $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
      $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
      $orrid = $this->get_var('orrid');
      $stat_id = $this->get_var('stat_id');
      $type_ok = $this->get_var('type_ok');
      
      $osjid = $this->get_var('osjid'); # myTask : penunjang lainnya

      # myTask : penunjang lainnya
      $addSQL_room = '';
      if ( $osjid )
      {
        $addSQL_room = " WHERE osjid = $osjid ";
      }
      else
      {
        $addSQL_room = " WHERE osjid ISNULL ";
      }

      # myTask : penunjang lainnya
      $sqlr = "SELECT room_name, orrid FROM or_room {$addSQL_room} ORDER BY room_name";
      $rsr = $base->dbquery($sqlr);

      $sqls = "SELECT 'Tidak Di Proses' AS name, 0 AS id UNION
          SELECT 'Reject' AS name, 2 AS id
          ORDER BY id";
      $rss = $base->dbquery($sqls);

      $addSQL = '';
      if ($orrid)
        $addSQL .= ' AND a.orrid = '.$orrid;

      if ($stat_id)
        $addSQL .= ' AND a.status_approve = '.$stat_id;

    # myTask : penunjang lainnya
    $addSQL_satu = '';
    if ( $osjid )
    {
      $addSQL_satu .= " AND a.osjid = $osjid ";
    }
    else
    {
      $addSQL_satu .= " AND a.osjid ISNULL ";
    }

    if ($type_ok != '' && $type_ok != '-1'){
			$addSQL .= ' AND a.type_ok = '.$type_ok;
    } else if ($type_ok == '-1'){
      $addSQL_satu .= " AND 1=2 ";
			// $addSQL .= ' AND a.type_ok IS NOT NULL';
    }else{
			// $addSQL .= ' AND a.type_ok IS NULL';
    }

      $sql_21072018 = "SELECT a.ooid, a.tgl_operasi, get_name(b.pid) AS nama_pasien, b.doctor_id, c.room_name, a.log_operasi AS diagnosa,
                  get_name(a.create_id) AS user, a.create_time, a.status_approve, get_name(a.doc_op) doctor_opt,
                  program_ok,(CASE WHEN b.is_inpatient IS TRUE THEN d.class_name ELSE 'RAWAT JALAN' END) AS kelas
              FROM or_order a
              INNER JOIN regpatient b ON (b.regpid = a.regpid)
              INNER JOIN or_room c ON (c.orrid = a.orrid)
              LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
          WHERE a.status_approve IN (0,2) AND DATE(a.tgl_operasi) BETWEEN '$tgl1' AND '$tgl2' $addSQL
          ORDER BY a.tgl_operasi DESC";

      $sql = "(SELECT a.ooid
           , a.tgl_operasi
             , get_name(b.pid) AS nama_pasien
             , b.doctor_id
             , c.room_name
             , a.log_operasi AS diagnosa
             , get_name(a.create_id) AS user
             , a.create_time
             , a.status_approve
             , get_name(a.doc_op) doctor_opt
             --, a.program_ok
             , (SELECT array_to_string(array_agg(DISTINCT cc.nama||' - '||bb.tdkname),'<br>')
                       FROM or_order_rencana_tdk aa 
                         JOIN or_tindakan bb ON aa.otdkid = bb.otdkid 
                         JOIN or_jenis cc ON cc.orjid = bb.orjid
                         LEFT JOIN or_order_tdk dd ON aa.otdkid = dd.otdkid
                       WHERE aa.ooid = a.ooid) as program_ok
             ,(CASE WHEN b.is_inpatient IS TRUE THEN d.class_name ELSE 'RAWAT JALAN' END) AS kelas
             , 'or_order' AS from
        FROM or_order a
        INNER JOIN regpatient b ON (b.regpid = a.regpid)
        INNER JOIN or_room c ON (c.orrid = a.orrid)
        LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
        WHERE a.status_approve IN (0,2) AND DATE(a.tgl_operasi) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') ".$addSQL." {$addSQL_satu}
        ORDER BY a.tgl_operasi DESC)

        UNION ALL

        (SELECT a.poid 
              , (a.tgl_operasi || ' ' || a.jam_operasi)::TIMESTAMP
            , a.name_real
              , x.doctor_id
              , r.room_name
              , a.diagnosa
              , get_name(a.create_id) AS user
              , a.create_time
              , a.status_approve
              , get_name(a.dr_operator) doctor_opt
              --, NULL
              , (SELECT array_to_string(array_agg(DISTINCT cc.nama||' - '||bb.tdkname),'<br>')
                       FROM perjanjian_or_order_rencana_tdk aa 
                         JOIN or_tindakan bb ON aa.otdkid = bb.otdkid 
                         JOIN or_jenis cc ON cc.orjid = bb.orjid
                         LEFT JOIN or_order_tdk dd ON aa.otdkid = dd.otdkid
                       WHERE aa.poid = a.poid) as program_ok
              ,(CASE WHEN x.is_inpatient IS TRUE THEN d.class_name ELSE 'RAWAT JALAN' END) AS kelas
            , 'perjanjian_operasi' AS from
        FROM perjanjian_operasi a 
        LEFT JOIN regpatient x on a.regpid=x.regpid
        INNER JOIN or_room r ON (a.orrid=r.orrid)
        LEFT JOIN or_tindakan t ON (a.otdkid=t.otdkid) 
        INNER JOIN or_anastesi s ON (a.oaid=s.oaid)
        LEFT JOIN or_order z ON (z.regpid= a.regpid)
        LEFT JOIN or_order_tdk otdk ON (otdk.ooid=z.ooid)
        LEFT JOIN vhotel_allbed d ON (X.current_bed_nr = d.hbid)
        WHERE a.status_approve IN (0,2) AND date(a.tgl_operasi) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') ".$addSQL."
        AND otdk.ooid is null
        ORDER BY a.tgl_operasi DESC)";
      $rs = $base->dbQuery($sql);

      if ($rs->EOF)
        $tpl->assign('row', '<tr><td align="center" colspan="9">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs->EOF) {
        $tpl->assignDynamic('row', array(
          'VNO'   => $no++,
          'VOOID'   => $rs->fields['ooid'],
          'VPOIT'   => ($rs->fields['from'] == 'perjanjian_operasi')?'<span style="color:red">[Appointment]</span>':'',
          'VTGL'    => $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']),
          'VNAMA'   => $rs->fields['nama_pasien'],
          'VDOK'    => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
          'VDOK_OPERATOR'   => $rs->fields['doctor_opt'],
          'VROOM'   => $rs->fields['room_name'],
          'VCLASS'  => $rs->fields['kelas'],
          'VDIAG'   => $rs->fields['diagnosa'],
          'VPROGRAM_OK'   => $rs->fields['program_ok'],
          'VFROM'   => $rs->fields['from'],
          'VUSER'   => $rs->fields['user'].'<br>('.$dp->dbtstamp2stringlong($rs->fields['create_time']).')',
          'VCOL'    => ($rs->fields['status_approve'] == 2) ? 'style="background: #E74C3C;"' : '',
        ));

      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

      $sqlto = "SELECT 'OK UMUM' AS name, 1 AS id UNION
          SELECT 'OK MATA' AS name, 2 AS id UNION
          SELECT 'APPOINTMENT' AS name, '-1' AS id
        ORDER BY id";
    $rsto = $base->dbQuery($sqlto);

    # myTask : penunjang lainnya
    $qdep  = "(SELECT 0 as did, '' as dept_code, 'Daftar Verifikasi {$this->ok_title}' as name_formal, 0 as osjid)";
    $qdep .= " UNION ALL ";
    $qdep .= "(SELECT a.*, b.osjid 
               FROM 
                (SELECT did,dept_code,name_formal
                 FROM department 
                 WHERE dept_type='1' AND is_dept_list='3') a
                JOIN or_sub_jenis b ON b.code = a.dept_code
               ORDER BY a.name_formal)";
    $rdep = $base->dbQuery($qdep);

    if ( !$rdep->EOF )
    {
      while( !$rdep->EOF )
      {
        if ( $rdep->fields['did'] == 0 )
        {
          if ( intval($osjid) == 0 )
          {
            $title = '<a class="btn btn-defaul" href="?mod=list_approval_ok">'.$rdep->fields['name_formal'].'</a>';
          }
          else
          {
            $title = '<a class="btn btn-primary" href="?mod=list_approval_ok">'.$rdep->fields['name_formal'].'</a>';
          }
        }
        else
        {
          if ( intval($osjid) == $rdep->fields['osjid'] )
          {
            $title = '<a class="btn btn-defaul" href="?mod=list_approval_ok&osjid='.$rdep->fields['osjid'].'">'.$rdep->fields['name_formal'].'</a>';
          }
          else
          {
            $title = '<a class="btn btn-primary" href="?mod=list_approval_ok&osjid='.$rdep->fields['osjid'].'">'.$rdep->fields['name_formal'].'</a>';
          }
        }

        $tpl->assignDynamic('header_list', array(
          'TITLE' => $title,
        ));

        $tpl->parseConcatDynamic('header_list');
        $rdep->moveNext();
      }
    }
    else
    {
      $tpl->assign('header_list', 'Daftar Verifikasi '.$this->ok_title);
    }

      $tpl->assign(array(
        # 'TITLE'     => $base->getLang('Daftar Verifikasi OK'), # myTask : penunjang lainnya
        'OSJID'   => $osjid, # myTask : penunjang lainnya
        'PERIODE'   => $base->getLang('Periode'),
        'VTGL1'     => $tgl1,
        'VTGL2'     => $tgl2,
				'OSJ_NAME' 	=> ($osjid <> '') ? $base->dbGetOne("SELECT name FROM or_sub_jenis WHERE osjid = {$osjid}") : '',
        'ROOM'      => $base->getLang('Kamar Operasi'),
        'CBROOM'    => $rsr->getMenu2('orrid', $orrid, true, false, 0, 'class="textbox" id="orrid"'),
        'STAT'      => $base->getLang('Status'),
        'CBSTAT'    => $rss->getMenu2('stat_id', $stat_id, true, false, 0, 'class="textbox" id="stat_id"'),
        'TYPE_OK'     => $base->getLang('Tipe '.$this->ok_title),
        'CBTYPE_OK'   => $rsto->getMenu2('type_ok', $type_ok, true, false, 0, 'class="textbox" id="type_ok"'),
        'VIEW'      => $base->getLang('Tampil'),
        'TGL'     => $base->getLang('Tanggal / Jam Operasi'),
        'NAMA'      => $base->getLang('Nama Pasien'),
        'DOK'     => $base->getLang('Dokter Rawat'),
        'DOK_OPERATOR'  => $base->getLang('Dokter Operator'),
        'CLASS'     => $base->getLang('Kelas'),
        'DIAG'      => $base->getLang('Diagnose'),
        'USER'      => $base->getLang('Petugas Ruangan'),
        'APP'     => $base->getLang('Verifikasi'),
        'KET'     => $base->getLang('Keterangan'),
        'VKET'      => $base->getLang('Order Rejected'),
        'SID'     => MYSID,
      ));

      $this->tpl = $tpl;
    } /*}}}*/

    function sub_approval_ok_add ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('approval_ok_add.html');

      $ooid = @intval($this->get_var('ooid'));
      $from = $this->get_var('from');

      $sqlr = "SELECT room_name, orrid FROM or_room ORDER BY room_name";
      $rsr = $base->dbquery($sqlr);

      if($from == 'or_order'){

        $sql = "SELECT a.ooid
             , a.tgl_operasi
             , a.estimasi_waktu AS lama_ok
             , a.orrid
             , b.ortype_name AS or_type
             , c.utname AS or_use
             , d.class_name
             , a.log_operasi AS diagnosa
             , a.berat_badan
             , a.tensi_suhu
             , a.doc_op
             , a.program_ok
             , a.jenis_anestesi
             , a.riwayat_penyakit
             , a.spo
          FROM or_order a
          LEFT JOIN or_type b ON (a.or_type = b.otid)
          LEFT JOIN use_type c ON (a.use_type = c.utid)
          LEFT JOIN hotel_class d ON (a.hcid = d.hcid)
          WHERE a.ooid = ".$ooid;

      // rencana tindakan
      $sql_rt = "SELECT c.nama||' - '||d.ortype_name||' - '||b.tdkname as tdkname, b.otdkid--, d.ootid
            FROM or_order_rencana_tdk a 
              JOIN or_tindakan b ON a.otdkid = b.otdkid 
	      JOIN or_jenis c ON c.orjid = b.orjid
	      JOIN or_type d ON d.otid=b.otid
              --LEFT JOIN or_order_tdk d ON a.otdkid = d.otdkid
            WHERE a.ooid = ".$ooid." ";
      $rs_rt = $base->dbquery($sql_rt);

      $txt_rencana = array();
      while(!$rs_rt->EOF)
      {
        $txt_rencana[] = $rs_rt->fields['tdkname'];

        // yang udah diorder ngga usah diinput lagi
        #if($rs_rt->fields['ootid']=='')
        #  $autodisplay .= " add_terpilih(".$rs_rt->fields['otdkid'].", '".$rs_rt->fields['tdkname']."'); ";

        $rs_rt->moveNext();
      }
      $poperasi = implode("<br>", $txt_rencana);

      }else{

        $sql = "SELECT a.poid AS ooid
             , (a.tgl_operasi || ' ' || a.jam_operasi)::TIMESTAMP AS tgl_operasi 
               , a.estimasi_waktu
               , a.orrid
               , NULL AS or_type
               , NULL AS or_use
               , '-' AS class_name
               , a.diagnosa
               , NULL AS berat_badan
               , NULL AS tensi_suhu
               , a.dr_operator as doc_op
               , NULL AS program_ok
               , a.oaid AS jenis_anestesi
               , NULL AS riwayat_penyakit
               , NULL AS spo
          FROM perjanjian_operasi a
          WHERE a.poid = ".$ooid;

          # rencana tindakan
          $sql_rt = "SELECT c.nama||' - '||b.tdkname as tdkname, b.otdkid--, d.ootid
                FROM perjanjian_or_order_rencana_tdk a 
                  JOIN or_tindakan b ON a.otdkid = b.otdkid 
                  JOIN or_jenis c ON c.orjid = b.orjid
                  --LEFT JOIN or_order_tdk d ON a.otdkid = d.otdkid
                WHERE a.poid = ".$ooid." ";
          $rs_rt = $base->dbquery($sql_rt);

          $txt_rencana = array();
          while(!$rs_rt->EOF)
          {
            $txt_rencana[] = $rs_rt->fields['tdkname'];

            // yang udah diorder ngga usah diinput lagi
            #if($rs_rt->fields['ootid']=='')
            #  $autodisplay .= " add_terpilih(".$rs_rt->fields['otdkid'].", '".$rs_rt->fields['tdkname']."'); ";

            $rs_rt->moveNext();
          }
          $poperasi = implode("<br>", $txt_rencana);

      }

      
      $rs = $base->dbQuery($sql);

      $osj_name	= $this->get_var('osj_name', 'Operasi');
      $tpl->assign(array(
      'TITLE'     => $base->getLang('Order ' . $osj_name),
      'VOOID'     => $ooid,
      'VFROM'     => $from,
      'OSJ_NAME'  => $osj_name,
      'TGL'     => $base->getLang('Tanggal'),
      'VTGL'      => date('d-m-Y', strtotime($rs->fields['tgl_operasi'])),
      'JAM'     => $base->getLang('Jam'),
      'VJAM'      => date('H:i', strtotime($rs->fields['tgl_operasi'])),
      'VLAMA_OK'    => $rs->fields['lama_ok'],
      'PILIH_OK'    => $base->getLang('Pilih Jadwal'),
      'RUANG'     => $base->getLang('Tipe OK'),
      'VRUANG'    => $rsr->getMenu2('orrid', $rs->fields['orrid'], true, false, 0, 'class="textbox" id="orrid"'),
      'OR_TYPE'   => $base->getLang('Tipe'),
      'VOR_TYPE'    => $rs->fields['or_type'],
      'OR_USE'    => $base->getLang('Tipe Penggunaan'),
      'VOR_USE'   => $rs->fields['or_use'],
      'KELAS'     => $base->getLang('Kelas'),
      'VKELAS'    => $rs->fields['class_name'],
      'DIAG'      => $base->getLang('Diagnosa Dokter'),
      'VDIAG'     => $rs->fields['diagnosa'],
      'BERAT_BADAN' => $base->getLang('Berat Badan'),
      'VBERAT_BADAN'  => $rs->fields['berat_badan'],
      'TENSI'     => $base->getLang('Tensi / Suhu'),
      'VTENSI'    => $rs->fields['tensi_suhu'],
      'DOK_OP'    => $base->getLang('Dokter Operator'),
      'VDOK_OP'   => ($rs->fields['doc_op'] == 0 || $rs->fields['doc_op'] == '') ? '' : $this->_get_doctor_name($base, $rs->fields['doc_op']),
      'PROGRAM_OK'  => $base->getLang('Rencana Tindakan'),
      //'VPROGRAM_OK' => $rs->fields['program_ok'],
      'VPROGRAM_OK' => $poperasi,
      'JEN_ANAS'    => $base->getLang('Jenis Anestesi'),
      'VJEN_ANAS'   => $base->dbGetone("SELECT oa_name FROM or_anastesi WHERE oaid = ".@intval($rs->fields['jenis_anestesi'])),
      'RIW_PEN'   => $base->getLang('Riwayat Penyakit'),
      'VRIW_PEN'    => $rs->fields['riwayat_penyakit'],
      'SURAT'     => $base->getLang('Surat Persetujuan'),
      # 'VSURAT'    => ($rs->fields['spo'] == '1') ? $base->getLang('Sudah Ada') : $base->getLang('Belum Ada'), # myTask : editable surat persetujuan operasi
      'VSPO_A'    => ($rs->fields['spo'] == '1') ? 'checked' : '', # myTask : editable surat persetujuan operasi
      'VSPO_T'    => ($rs->fields['spo'] == '1') ? '' : 'checked', # myTask : editable surat persetujuan operasi
      'PA'      => $base->getLang('Pemeriksaan PA'),
      'APP'     => $base->getLang('Approve'),
      'REJ'     => $base->getLang('Reject'),
      'KET_APP'   => $base->getLang('Keterangan Approval'),
      'SAVE'      => $base->getLang('Simpan'),
      'CLOSE'     => $base->getLang('Tutup'),
      'SID'     => MYSID,
      ));

      $this->tpl = $tpl;
    } /*}}}*/

    function sub_approval_ok_act ($base) /*{{{*/
    {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $base->db->BeginTrans();

    $ooid = @intval($this->get_var('ooid'));
    $tgl_ok = date('d-m-Y H:i', strtotime($this->get_var('tgl').' '.$this->get_var('jam')));
    $lama_ok = @intval($this->get_var('lama_ok'));
    $orrid = $this->get_var('orrid');
    $from = $this->get_var('from');
    $pemeriksaan_pa = $this->get_var('pemeriksaan_pa');
    $stat_id = $this->get_var('stat_id');
    $ket_app = $this->get_var('ket_app');
    $userid = $_SESSION['userdata']->pid;

    # myTask : editable surat persetujuan operasi
    $spo = $this->get_var('spo', '');

    if($from == 'or_order'){

      $regpid = $base->dbGetOne("SELECT regpid FROM or_order WHERE ooid = ".$ooid);
      $tgl_reg = $base->dbGetOne("SELECT reg_date FROM regpatient WHERE regpid = ".$regpid);
      $tgl_operasi_orig = $base->dbGetOne("SELECT tgl_operasi FROM $from WHERE ooid = ".$ooid);

      if (strtotime($tgl_ok) < strtotime($tgl_reg)){
        die("<script>
            alert('Tanggal Dan Jam Tidak Boleh Sebelum Tanggal Dan Jam Registrasi');
            window.history.back(-1);
          </script>");
      }

    } else {
      $tgl_operasi_orig = $base->dbGetOne("SELECT (tgl_operasi||' '||jam_operasi||':00')::timestamp FROM perjanjian_operasi WHERE poid = ".$ooid);
    }

    $wkt_end = $base->dbGetone("SELECT TO_TIMESTAMP('$tgl_ok', 'DD-MM-YYYY hh24:mi:ss') + interval '$lama_ok minutes'");

    $sqli[] = "INSERT INTO history_approval_ok (ooid, tgl_operasi, orrid, wkt_mulai, wkt_selesai, estimasi_waktu, pemeriksaan_pa, status_approval, approval_by, approval_note, create_id, modify_id, from_order, spo, tgl_operasi_orig) -- myTask : editable surat persetujuan operasi
          VALUES ($ooid, '$tgl_ok', $orrid, '$tgl_ok', '$wkt_end', $lama_ok, '$pemeriksaan_pa', $stat_id, $userid, '$ket_app', $userid, $userid, '".$from."', '$spo', '$tgl_operasi_orig')";

    if($from == 'or_order'){

      $sqli[] = "UPDATE or_order 
          SET tgl_operasi   = '$tgl_ok',
            orrid       = $orrid,
            status_approve  = $stat_id,
            tgl_operasi_tmp = '$tgl_ok',
            wkt_mulai   = '$tgl_ok',
            wkt_selesai   = '$wkt_end',
            estimasi_waktu  = $lama_ok,
            pemeriksaan_pa  = '$pemeriksaan_pa',
            approve_by    = $userid,
            approve_date  = NOW(),
            spo  = '$spo', -- myTask : editable surat persetujuan operasi
            approval_note = '$ket_app'
          WHERE ooid = ".$ooid;

    }else{

      $sqli[] = "UPDATE perjanjian_operasi 
          SET tgl_operasi   = '$tgl_ok',
            orrid       = $orrid,
            status_approve  = $stat_id,
            estimasi_waktu  = $lama_ok,
            pemeriksaan_pa  = '$pemeriksaan_pa',
            approve_by    = $userid,
            approve_date  = NOW(),
            spo  = '$spo', --myTask : editable surat persetujuan operasi
            approval_note = '$ket_app'
          WHERE poid = ".$ooid;

    }

    if ($base->db->debug) {
      foreach ($sqli as $k => $sql)
      {
        if ($sql != '')
        {
          $ok = $base->dbquery($sql);

          if (!$ok) break;
        }
      }

      $base->db->RollBackTrans();
      die('DEBUG SQL');
    }

    $ret = $base->array_trans_execute($sqli);

    if ($ret == '') {
      $base->db->CommitTrans();
      $msg = 'Berhasil';
      die('<script language="javascript">           
            alert(\'Data Berhasil Disimpan\');
            window.opener.frm.submit();           
            window.close();
          </script>');
    } else {
      $base->db->RollBackTrans();
      die('<script language="javascript">           
            alert(\'Data Gagal Disimpan\');
            window.opener.frm.submit();           
            window.close();
          </script>');
    }

      $this->$tpl = $tpl;
    } /*}}}*/

  function sub_edit_orderan_operasi ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('edit_orderan_operasi.html');

      $ooid = @intval($this->get_var('ooid'));
      $act = $this->get_var('act');

      if ($act) {
            $base->db->BeginTrans();

            $tgl_ok = date('d-m-Y H:i', strtotime($this->get_var('tgl').' '.$this->get_var('jam')));
            $lama_ok = $this->get_var('lama_ok');
            $wkt_end = $base->dbGetone("SELECT TO_TIMESTAMP('$tgl_ok', 'DD-MM-YYYY hh24:mi:ss') + interval '$lama_ok minutes'");

            $record = array();
            $record['tgl_operasi']    = $tgl_ok;
            $record['tgl_bl']       = date('d-m-Y H:i', strtotime($this->get_var('tgl_lahir').' '.$this->get_var('jam_lahir')));
            $record['orrid']      = $this->get_var('orrid');
            $record['or_type']      = $this->get_var('or_type');
            $record['use_type']     = $this->get_var('use_type');
            $record['hcid']       = $this->get_var('hcid');
            $record['log_operasi']    = $this->get_var('cat_or');
            $record['berat_badan']    = $this->get_var('berat_badan');
            $record['tensi_suhu']   = $this->get_var('tensi_suhu');
            $record['doc_op']     = $this->get_var('doc_op');
            $record['program_ok']   = $this->get_var('program_ok');
            $record['jenis_anestesi'] = $this->get_var('jenis_anestesi');
            $record['riwayat_penyakit'] = $this->get_var('riwayat_penyakit');
            $record['type_ok']      = $this->get_var('type_ok');
            $record['spo']        = $this->get_var('spo');
            $record['tgl_operasi_tmp']  = $tgl_ok;
            $record['wkt_mulai']    = $tgl_ok;
            $record['wkt_selesai']    = $wkt_end;
            $record['estimasi_waktu'] = $lama_ok;
            $record['modify_id']    = $_SESSION['userdata']->pid;
            $record['modify_time']    = 'NOW()';

            $sql = "SELECT * FROM or_order WHERE ooid = ".$ooid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $record);
            $ok = $base->dbQuery($newsql);

            if ($base->db->debug) {
                $base->db->RollBackTrans();
                die('DEBUG SYSTEM');
            }

            if ($ok) {
                $base->db->CommitTrans();
                die('<script language="javascript">window.alert(\'Data Berhasil Dirubah !!!\');window.close();window.opener.location.reload();</script>');
            } else {
                $base->db->RollBackTrans();
                die('<script language="javascript">window.alert(\'Data Gagal Dirubah !!!\');window.history.back();</script>');
            }
        }

      $sql = "SELECT a.ooid, a.regpid, a.tgl_operasi, a.estimasi_waktu AS lama_ok, a.orrid, a.or_type, a.use_type, a.log_operasi AS diagnosa,
            a.berat_badan, a.tensi_suhu, a.doc_op, a.program_ok, a.jenis_anestesi, a.riwayat_penyakit, a.spo, a.tgl_bl, a.hcid, a.status_approve, a.type_ok
          FROM or_order a
          WHERE a.ooid = ".$ooid;
      $rs = $base->dbQuery($sql);

      if ($rs->fields['status_approve'] == 1 || $rs->fields['status_approve'] == 2)
        die("<script>alert('Tidak Bisa Diedit, Orderan Sudah Diverifikasi');window.close();</script>");

      if ($rs->fields['spo'] == 1) {
        $chksdh = 'checked="checked"';
        $chkblm = '';
      } elseif ($rs->fields['spo'] == 0) {
        $chksdh = '';
        $chkblm = 'checked="checked"';
      }

      $sqlr = "SELECT room_name, orrid FROM or_room ORDER BY room_name";
      $rsr = $base->dbQuery($sqlr);

      $sqlot = "SELECT ortype_name, otid FROM or_type ORDER BY urutan";
    $rsot  = $base->dbQuery($sqlot);

    $sqlou = "SELECT UPPER(utname), utid FROM use_type ORDER BY utname";
    $rsou  = $base->dbQuery($sqlou);

    $def_hcid = $this->get_patient_default_hcid($base, $rs->fields['regpid']);
      $add_hcid = "UNION SELECT class_name, hcid FROM hotel_class WHERE hcid = ".$def_hcid;

    $sqlc = "SELECT a.class_name, a.hcid
        FROM vhotel_allbed a, regpatient b
        WHERE a.hbid = b.current_bed_nr AND b.regpid = {$rs->fields['regpid'] }
        $add_hcid";

      $cek_hcid = $base->db->GetOne("SELECT a.hcid
                      FROM vhotel_allbed a, regpatient b
                          WHERE a.hbid = b.current_bed_nr AND b.regpid = ".$rs->fields['regpid']);

      if ($cek_hcid == '46')
          $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE hcid = ".$def_hcid;

    $rsc  = $base->dbQuery($sqlc);

    $sqldop = "SELECT a.nama AS dokter, a.pid FROM list_dokter a, doctor_dept b WHERE a.empid = b.empid AND b.did NOT IN (0) GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rsdop = $base->dbQuery($sqldop);

    $sqlja = "SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name";
    $rsja = $base->dbQuery($sqlja);

    $sqlto = "SELECT 'OK UMUM' AS name, 1 AS id UNION
        SELECT 'OK MATA' AS name, 2 AS id
        ORDER BY id";
    $rsto = $base->dbQuery($sqlto);

      $tpl->assign(array(
      'TITLE'     => $base->getLang('Edit Order Operasi'),
      'VOOID'     => $ooid,
      'TGL'     => $base->getLang('Tanggal Operasi'),
      'VTGL'      => date('d-m-Y', strtotime($rs->fields['tgl_operasi'])),
      'JAM'     => $base->getLang('Jam'),
      'VJAM'      => date('H:i', strtotime($rs->fields['tgl_operasi'])),
      'VLAMA_OK'    => $rs->fields['lama_ok'],
      'PILIH_OK'    => $base->getLang('Pilih Jadwal'),
      'REQ_BAYI'    => $base->getLang('Permintaan Tanggal Bayi Lahir'),
      'VTGL_LHR'    => ($rs->fields['tgl_bl'] == '') ? '' : date('d-m-Y', strtotime($rs->fields['tgl_bl'])),
      'VJAM_LHR'    => ($rs->fields['tgl_bl'] == '') ? '' : date('H:i', strtotime($rs->fields['tgl_bl'])),
      'RUANG'     => $base->getLang('Ruangan Tempat dilakukan Tindakan'),
      'VRUANG'    => $rsr->getMenu2('orrid', $rs->fields['orrid'], true, false, 0, 'class="textbox" id="orrid"'),
      'OR_TYPE'   => $base->getLang('Tipe Operasi'),
      'VOR_TYPE'    => $rsot->getMenu2('or_type', $rs->fields['or_type'], true, false, 0, 'class="textbox" id="or_type"'),
      'OR_USE'    => $base->getLang('Tipe Penggunaan'),
      'VOR_USE'   => $rsou->getMenu2('use_type', $rs->fields['use_type'], true, false, 0, 'class="textbox" id="use_type"'),
      'KELAS'     => $base->getLang('Kelas'),
      'VKELAS'    => $rsc->getMenu2('hcid', $rs->fields['hcid'], true, false, 0, 'class="textbox" id="hcid"'),
      'DIAG'      => $base->getLang('Diagnosa Dokter'),
      'VDIAG'     => $rs->fields['diagnosa'],
      'BERAT_BADAN' => $base->getLang('Berat Badan'),
      'VBERAT_BADAN'  => $rs->fields['berat_badan'],
      'TENSI'     => $base->getLang('Tensi / Suhu'),
      'VTENSI'    => $rs->fields['tensi_suhu'],
      'DOK_OP'    => $base->getLang('Dokter Operator'),
      'VDOK_OP'   => $rsdop->getMenu2('doc_op', $rs->fields['doc_op'], true, false, 0, 'class="textbox" id="doc_op"'),
      'PROGRAM_OK'  => $base->getLang('Program Operasi'),
      'VPROGRAM_OK' => $rs->fields['program_ok'],
      'JEN_ANAS'    => $base->getLang('Jenis Anastesi'),
      'VJEN_ANAS'   => $rsja->getMenu2('jenis_anestesi', $rs->fields['jenis_anestesi'], true, false, 0, 'class="textbox" id="jenis_anestesi"'),
      'RIW_PEN'   => $base->getLang('Riwayat Penyakit'),
      'VRIW_PEN'    => $rs->fields['riwayat_penyakit'],
      'TYPE_OK'     => $base->getLang('Type OK'),
      'CBTYPE_OK'   => $rsto->getMenu2('type_ok', $rs->fields['type_ok'], true, false, 0, 'class="textbox" id="type_ok"'),
      'SURAT'     => $base->getLang('Surat Persetujuan Operasi'),
      'SUDAH'     => $base->getLang('Sudah Ada'),
      'CHKSDH'    => $chksdh,
      'BELUM'     => $base->getLang('Belum Ada'),
      'CHKBLM'    => $chkblm,
      'SAVE'      => $base->getLang('Simpan'),
      'CLOSE'     => $base->getLang('Tutup'),
      'SID'     => MYSID,
      ));

      $this->tpl = $tpl;
    } /*}}}*/

    function sub_delete_orderan_operasi ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $ooid = @intval($this->get_var('ooid'));

      $cek_approve = $base->dbGetone("SELECT status_approve FROM or_order WHERE ooid = ".$ooid);

      if ($cek_approve == 1 || $cek_approve == 2)
        die("<script>alert('Tidak Bisa Dihapus, Orderan Sudah Diverifikasi');window.close();</script>");

      $base->db->BeginTrans();

      $sql = "DELETE FROM or_order WHERE ooid = ".$ooid;
        $ok = $base->dbQuery($sql);

        if ($base->db->debug) {
            $base->db->RollBackTrans();
            die('DEBUG SYSTEM');
        }

        if ($ok) {
            $base->db->CommitTrans();
            die('<script language="javascript">window.alert(\'Data Berhasil Dihapus !!!\');window.close();window.opener.location.reload();</script>');
        } else {
            $base->db->RollBackTrans();
            die('<script language="javascript">window.alert(\'Data Gagal Dihapus !!!\');window.history.back();</script>');
        }
    } /*}}}*/

   function sub_list_data_kelahiran_bayi ($base) /*{{{*/
    {
      //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_data_kelahiran_bayi.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');

        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_data_kelahiran_bayi.xls');
            $tpl = $base->_get_tpl('list_data_kelahiran_bayi_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_data_kelahiran_bayi_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));

        /*$sql = "SELECT a.childpid AS rm_child, b.name_real AS nama_child, b.date_birth AS tgl_lahir_child, c.reg_date AS reg_date_child,
              a.peneng AS no_label, a.mompid AS rm_mom, d.name_real AS nama_mom
        FROM mom_child a
        JOIN person b ON b.pid = a.childpid
        JOIN regpatient c ON c.regpid = a.child_regpid
        JOIN person d ON d.pid = a.mompid
        JOIN regpatient e ON e.regpid = a.regpid
        WHERE DATE(b.date_birth) BETWEEN '$tgl1' AND '$tgl2'
        ORDER BY tgl_lahir_child DESC, reg_date_child DESC";*/
        $sql = "SELECT a.childpid AS rm_child, b.name_real AS nama_child, b.date_birth AS tgl_lahir_child, c.reg_date AS reg_date_child,
              a.peneng AS no_label, a.mompid AS rm_mom, d.name_real AS nama_mom, a.regpid
        FROM mom_child a
        JOIN person b ON b.pid = a.childpid
        JOIN regpatient c ON c.regpid = a.child_regpid
        JOIN person d ON d.pid = a.mompid
        JOIN regpatient e ON e.regpid = a.regpid
        WHERE DATE(b.date_birth) BETWEEN '$tgl1' AND '$tgl2'
        ORDER BY tgl_lahir_child DESC, reg_date_child DESC";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
        $tpl->assign('row', '<tr><td align="center" colspan="7">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs->EOF) {
        $tpl->assignDynamic('row', array(
          'VNO'     => $no++,
          'VRM_CHILD'   => $this->get_medical_record_id($rs->fields['rm_child']),
          'VNAMA_CHILD' => $rs->fields['nama_child'],
          'VTGL_LHR'    => $dp->dbtstamp2stringina($rs->fields['tgl_lahir_child']),
          'VTGL_REG'    => $dp->dbtstamp2stringina($rs->fields['reg_date_child']).' '.date('H:i:s', strtotime($rs->fields['reg_date_child'])),
          'VNO_LBL'   => $rs->fields['no_label'],
          'VRM_MOM'   => $this->get_medical_record_id($rs->fields['rm_mom']),
          'VNAMA_MOM'   => $rs->fields['nama_mom'],
          'PIDNYA'      => $rs->fields['rm_mom'],
          'PIDBAYINYA'  => $rs->fields['rm_child'],
          'REGPIDNYA'   => $rs->fields['regpid']
        ));

      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'     => $base->getLang('List Data Kelahiran Bayi'),
            'PERIODE'   => $base->getLang('Periode'),
            'VTGL1'     => $tgl1,
            'VTG1'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'     => $tgl2,
            'VTG2'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
            'LIHAT'     => $base->getLang('Lihat'),
            'RM_CHILD'    => $base->getLang('No. RM Bayi'),
            'NAMA_CHILD'  => $base->getLang('Nama Bayi'),
            'TGL_LHR'   => $base->getLang('Tanggal Lahir'),
            'TGL_REG'   => $base->getLang('Tanggal Registrasi'),
            'NO_LBL'    => $base->getLang('No. Label'),
            'RM_MOM'    => $base->getLang('No. RM Ibu'),
            'NAMA_MOM'    => $base->getLang('Nama Ibu'),
            'SID'     => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

		 function sub_list_data_operasi ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_data_operasi.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock(array('row','row2'));
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $sql = "SELECT a.ooid,a.status_approve
              , DATE(a.tgl_operasi) as tgl_operasi, TO_CHAR(a.tgl_operasi, 'HH24:MI') AS jam_operasi
              , get_name(b.pid) AS nama_pasien,(CASE WHEN e.sex = 'm' THEN 'Laki-Laki' ELSE 'Perempuan' END) as jenis_kelamin
              ,AGE(e.date_birth) AS age
              , a.log_operasi AS diagnosa
              , (SELECT array_to_string(array_agg(DISTINCT cc.nama||' - '||bb.tdkname),'<br>')
                   FROM or_order_rencana_tdk aa
                     JOIN or_tindakan bb ON aa.otdkid = bb.otdkid
                     JOIN or_jenis cc ON cc.orjid = bb.orjid
                     LEFT JOIN or_order_tdk dd ON aa.otdkid = dd.otdkid
                   WHERE aa.ooid = a.ooid) as program_ok
              , get_doctor_name(b.doctor_id) as dokter_dpjp
              , (CASE WHEN f.ifirm_name IS NULL THEN 'UMUM' ELSE f.ifirm_name END) as penjamin
              , c.room_name
              , get_name(a.create_id) AS user
              , a.create_time
              , a.status_approve
              , get_name(a.doc_op) doctor_opt
              --, a.program_ok
              ,(CASE WHEN b.is_inpatient IS TRUE THEN d.class_name ELSE 'RAWAT JALAN' END) AS kelas
              , 'or_order' AS from
              FROM or_order a
              INNER JOIN regpatient b ON (b.regpid = a.regpid)
              INNER JOIN or_room c ON (c.orrid = a.orrid)
              LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
              JOIN person e ON (b.pid = e.pid)
              LEFT JOIN insurance_firm f ON (b.ifirm_id = f.ifirm_id)
              WHERE 1=1 AND a.status_approve = 1
              AND DATE(a.tgl_operasi) = 'NOW()'
              ORDER BY a.tgl_operasi DESC";
    $rs = $base->dbQuery($sql);

		$sql2 = "SELECT a.ooid,a.status_approve
              , DATE(a.tgl_operasi) as tgl_operasi, TO_CHAR(a.tgl_operasi, 'HH24:MI') AS jam_operasi
              , get_name(b.pid) AS nama_pasien,(CASE WHEN e.sex = 'm' THEN 'Laki-Laki' ELSE 'Perempuan' END) as jenis_kelamin
              ,AGE(e.date_birth) AS age
              , a.log_operasi AS diagnosa
              , (SELECT array_to_string(array_agg(DISTINCT cc.nama||' - '||bb.tdkname),'<br>')
                   FROM or_order_rencana_tdk aa
                     JOIN or_tindakan bb ON aa.otdkid = bb.otdkid
                     JOIN or_jenis cc ON cc.orjid = bb.orjid
                     LEFT JOIN or_order_tdk dd ON aa.otdkid = dd.otdkid
                   WHERE aa.ooid = a.ooid) as program_ok
              , get_doctor_name(b.doctor_id) as dokter_dpjp
              , (CASE WHEN f.ifirm_name IS NULL THEN 'UMUM' ELSE f.ifirm_name END) as penjamin
              , c.room_name
              , get_name(a.create_id) AS user
              , a.create_time
              , a.status_approve
              , get_name(a.doc_op) doctor_opt
              --, a.program_ok
              ,(CASE WHEN b.is_inpatient IS TRUE THEN d.class_name ELSE 'RAWAT JALAN' END) AS kelas
              , 'or_order' AS from
              FROM or_order a
              INNER JOIN regpatient b ON (b.regpid = a.regpid)
              INNER JOIN or_room c ON (c.orrid = a.orrid)
              LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
              JOIN person e ON (b.pid = e.pid)
              LEFT JOIN insurance_firm f ON (b.ifirm_id = f.ifirm_id)
              WHERE 1=1 AND a.status_approve = 0
              AND DATE(a.tgl_operasi) < 'NOW()'
              ORDER BY a.tgl_operasi DESC";
    $rs2 = $base->dbQuery($sql2);


    if ($rs->EOF)
        $tpl->assign('row', '<tr><td align="center" colspan="7">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs->EOF) {

						$rs_tindakan = $base->dbQuery("SELECT b.tdkname FROM or_order_tdk a JOIN or_tindakan b ON (a.otdkid = b.otdkid) WHERE a.ooid = ".$rs->fields['ooid']);

							$rs->fields['program_ok'] = '';
						$first=1;
						while(!$rs_tindakan->EOF){
							if($first==1){
								$rs->fields['program_ok'] .= $rs_tindakan->fields['tdkname'];
								$first = 2;
							}else{
								$rs->fields['program_ok'] .= "<br> ".$rs_tindakan->fields['tdkname'];
							}
							$rs_tindakan->moveNext();
						}

						$umur = str_replace('years','tahun',$rs->fields['age']);
            $umur = str_replace('mons','bulan',$umur);
            $umur = str_replace('days','hari',$umur);

            $umur = str_replace('year','tahun',$umur);
            $umur = str_replace('mon','bulan',$umur);
            $umur = str_replace('day','hari',$umur);	


        $tpl->assignDynamic('row', array(
						'VNO'               => $no++,
						'VTGL_OPERASI'      => $dp->dbtstamp2stringina($rs->fields['tgl_operasi']),
            'VJAM_OPERASI'      => $rs->fields['jam_operasi'],
            'VNAMA'             => $rs->fields['nama_pasien'],
            'VJENIS_KELAMIN'    => $rs->fields['jenis_kelamin'],
            'VUMUR'             => $umur,
            'VDIAGNOSA'         => $rs->fields['diagnosa'],
            'VTINDAKAN'         => $rs->fields['program_ok'],
            'VDOKTER_OPERATOR'  => $rs->fields['dokter_dpjp'],
            'VDOKTER_ANESTESI'  => $rs->fields['ss'],
            'VPENJAMIN'         => $rs->fields['penjamin'],
        ));

      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

			if ($rs2->EOF)
        $tpl->assign('row', '<tr><td align="center" colspan="7">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs2->EOF) {

        $umur = str_replace('years','tahun',$rs2->fields['age']);
            $umur = str_replace('mons','bulan',$umur);
            $umur = str_replace('days','hari',$umur);

            $umur = str_replace('year','tahun',$umur);
            $umur = str_replace('mon','bulan',$umur);
            $umur = str_replace('day','hari',$umur);


        $tpl->assignDynamic('row2', array(
            'VNO'               => $no++,
						'VTGL_OPERASI'      => $dp->dbtstamp2stringina($rs2->fields['tgl_operasi']),
            'VJAM_OPERASI'      => $rs2->fields['jam_operasi'],
            'VNAMA'             => $rs2->fields['nama_pasien'],
            'VJENIS_KELAMIN'    => $rs2->fields['jenis_kelamin'],
            'VUMUR'             => $umur,
            'VDIAGNOSA'         => $rs2->fields['diagnosa'],
            'VTINDAKAN'         => $rs2->fields['program_ok'],
            'VDOKTER_OPERATOR'  => $rs2->fields['dokter_dpjp'],
            'VDOKTER_ANESTESI'  => $rs2->fields['ss'],
            'VPENJAMIN'         => $rs2->fields['penjamin'],
        ));

      $tpl->parseConcatDynamic('row2');
        $rs2->MoveNext();
      }


        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'     => $base->getLang('List Data Kelahiran Bayi'),
            'PERIODE'   => $base->getLang('Periode'),
            'VTGL1'     => $tgl1,
            'VTG1'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'     => $tgl2,
            'VTG2'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
            'LIHAT'     => $base->getLang('Lihat'),
            'RM_CHILD'    => $base->getLang('No. RM Bayi'),
            'NAMA_CHILD'  => $base->getLang('Nama Bayi'),
            'TGL_LHR'   => $base->getLang('Tanggal Lahir'),
            'TGL_REG'   => $base->getLang('Tanggal Registrasi'),
            'NO_LBL'    => $base->getLang('No. Label'),
            'RM_MOM'    => $base->getLang('No. RM Ibu'),
            'NAMA_MOM'    => $base->getLang('Nama Ibu'),
            'SID'     => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/


    function sub_list_data_kelahiran_bayi02112020 ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_data_kelahiran_bayi.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');

        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_data_kelahiran_bayi.xls');
            $tpl = $base->_get_tpl('list_data_kelahiran_bayi_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_data_kelahiran_bayi_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));

        $sql = "SELECT a.childpid AS rm_child, b.name_real AS nama_child, b.date_birth AS tgl_lahir_child, c.reg_date AS reg_date_child,
              a.peneng AS no_label, a.mompid AS rm_mom, d.name_real AS nama_mom
        FROM mom_child a
        JOIN person b ON b.pid = a.childpid
        JOIN regpatient c ON c.regpid = a.child_regpid
        JOIN person d ON d.pid = a.mompid
        JOIN regpatient e ON e.regpid = a.regpid
        WHERE DATE(b.date_birth) BETWEEN '$tgl1' AND '$tgl2'
        ORDER BY tgl_lahir_child DESC, reg_date_child DESC";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
        $tpl->assign('row', '<tr><td align="center" colspan="7">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs->EOF) {
        $tpl->assignDynamic('row', array(
          'VNO'     => $no++,
          'VRM_CHILD'   => $this->get_medical_record_id($rs->fields['rm_child']),
          'VNAMA_CHILD' => $rs->fields['nama_child'],
          'VTGL_LHR'    => $dp->dbtstamp2stringina($rs->fields['tgl_lahir_child']),
          'VTGL_REG'    => $dp->dbtstamp2stringina($rs->fields['reg_date_child']).' '.date('H:i:s', strtotime($rs->fields['reg_date_child'])),
          'VNO_LBL'   => $rs->fields['no_label'],
          'VRM_MOM'   => $this->get_medical_record_id($rs->fields['rm_mom']),
          'VNAMA_MOM'   => $rs->fields['nama_mom'],
        ));

      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'     => $base->getLang('List Data Kelahiran Bayi'),
            'PERIODE'   => $base->getLang('Periode'),
            'VTGL1'     => $tgl1,
            'VTG1'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'     => $tgl2,
            'VTG2'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
            'LIHAT'     => $base->getLang('Lihat'),
            'RM_CHILD'    => $base->getLang('No. RM Bayi'),
            'NAMA_CHILD'  => $base->getLang('Nama Bayi'),
            'TGL_LHR'   => $base->getLang('Tanggal Lahir'),
            'TGL_REG'   => $base->getLang('Tanggal Registrasi'),
            'NO_LBL'    => $base->getLang('No. Label'),
            'RM_MOM'    => $base->getLang('No. RM Ibu'),
            'NAMA_MOM'    => $base->getLang('Nama Ibu'),
            'SID'     => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    function sub_list_order_operasi ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_order_operasi.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');

        $sql = "SELECT a.ooid, a.tgl_operasi, get_doctor_name(COALESCE(a.doc_op, a.doctor_id)) AS dokter_operator,
              COALESCE(a.doc_op, a.doctor_id) AS id_dokter_operator
        FROM or_order a
        INNER JOIN regpatient d ON d.regpid = a.regpid
        WHERE a.regpid = $regpid AND d.pid = $pid
        ORDER BY a.tgl_operasi";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
        $tpl->assign('row', '<tr><td align="center" colspan="7">Data Tidak Ditemukan</td></tr>');

      $idx = 0;
      $no = 1;
      while (!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
          'VIDX'      => $idx++,
          'VNO'     => $no++,
          'VOOID'     => $rs->fields['ooid'],
          'VTGL_OP'   => $dp->dbtstamp2stringina($rs->fields['tgl_operasi']),
          'VTGL_OP2'    => date('d-m-Y', strtotime($rs->fields['tgl_operasi'])),
          'VDOC_OP'   => $rs->fields['dokter_operator'],
          'VDOC_OP2'    => $rs->fields['id_dokter_operator'],
        ));

      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

        $tpl->assign(array(
          'VPID'    => $pid,
          'VREGPID' => $regpid,
            'SID'   => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    //JAPAR: INI BUAT DETAIL TARIF PAS LIST TARIF OPERASI
    function sub_api_get_surgery_rate($base) /*{{{*/
    {
      $tpl = $base->_get_tpl('get_surgery_rate.html');
      $tpl->defineDynamicBlock('rowdr');
      $tpl->defineDynamicBlock('rowdrtambah');
      $tpl->defineDynamicBlock('rowruang');

      $otdkid      = $this->get_var('otdkid');
      $nm_tindakan = $this->get_var('nm_tindakan');
      $ttid        = $this->get_var('ttid', 1);
      $fgid        = $this->get_var('fgid', 1);

      $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");
      $periode_id      = $this->get_var('periode_id', $curr_periode_id);
      $sql4            = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
      $rs4         = $base->dbQuery($sql4);
      $cmb_periode = $rs4->getMenu2('periode_id', $periode_id, false, false, 0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=' . $mod . '&cmd=operasi_tarif&ttid=\'+document.getElementById(\'ttid\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&nm_tindakan=' . $nm_tindakan . '&orjid=1&orkid=1&otdkid=' . $otdkid . '&from=' . $from . '&' . MYSID . '\')" ');

      $tpl->Assign(array(
          'Periode'    => $base->getLang('Periode'),
          'CMBPERIODE' => $cmb_periode,
          'PERIODE_ID' => $periode_id,
      ));

      $sql_cb = "select ttname,ttid from tariff_type";
      $rs_cb  = $base->dbquery($sql_cb);

      $cbtipetarif = $rs_cb->getmenu2('ttid', $ttid, false, false, 0, 'class="textbox" id="ttid" onchange="window.location.replace(\'?mod=' . $mod . '&cmd=operasi_tarif&ttid=\'+document.getElementById(\'ttid\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&nm_tindakan=' . $nm_tindakan . '&orjid=1&orkid=1&otdkid=' . $otdkid . '&from=' . $from . '&' . MYSID . '\')" ');

      $sql_cbFG = "select fgname,fgid from firm_group ORDER BY fgid";
      $cbFG     = $base->dbquery($sql_cbFG);

      $cbFirmGroup = $cbFG->getMenu2('fgid', $fgid, false, false, 0, 'class="textbox" id="fgid" onChange="window.location.replace(\'?mod=' . $mod . '&cmd=operasi_tarif&ttid=\'+document.getElementById(\'ttid\').value+\'&fgid=\'+this.value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&nm_tindakan=' . $nm_tindakan . '&orjid=1&orkid=1&otdkid=' . $otdkid . '&from=' . $from . '&' . MYSID . '\')"');
      $rsdr        = $base->dbquery("SELECT a.*, b.nama as jenis_or FROM or_tindakan a, or_jenis b WHERE a.orjid = b.orjid AND a.otdkid = " . $otdkid . " ");

      $tpl->assign(array(
          'TITLE'           => $base->getLang('Tarif Tindakan Operasi'),

          'OTDKID'          => $otdkid,

          'JENIS_OPERASI'   => $base->getLang('Jenis Operasi'),
          'VJENIS_OPERASI'  => $rsdr->fields['jenis_or'],

          'NAMA_TINDAKAN'   => $base->getLang('Nama Tindakan Operasi'),
          'VNAMA_TINDAKAN'  => $nm_tindakan,

          'TIPE_TARIF'      => $base->getLang('Tarif Dokter'), //Tipe Tarif'),
          'VTIPE_TARIF' => $cbtipetarif,

          'FIRM_GROUP'      => $base->getLang('Tarif Group Perusahaan'),
          'VFIRM_GROUP'     => $cbFirmGroup,

          'COSTDR'          => $base->getLang('Dokter'),
          'SALESRS'         => $base->getLang('R.S.'),
          'TOTAL'           => $base->getLang('Total'),

          'DOKTER'          => $base->getLang('Dokter'),

          'DR OPERATOR'     => $base->getLang('Dokter Operator'),
          'DR ASS OPERATOR' => $base->getLang('Ass. Dokter Operator'),
          'DR ANASTESI'     => $base->getLang('Dokter Anastesi'),
          'DR ASS ANASTESI' => $base->getLang('Ass. Dokter Anastesi'),
          'DR RESUSITASI'   => $base->getLang('Dokter Resusitasi'),

          'DOKTER TAMBAHAN' => $base->getLang('Dokter Tambahan'),

          'Nama Kelas'      => $base->getLang('Nama Kelas'),
          'VNM_DR1_TAGIH'   => ($rsdr->fields['nama_dokter_1'] == '') ? $base->getLang('Dokter 1') : $rsdr->fields['nama_dokter_1'],
          'VNM_DR2_TAGIH'   => ($rsdr->fields['nama_dokter_2'] == '') ? $base->getLang('JP RR') : $rsdr->fields['nama_dokter_2'],
          'VNM_DR3_TAGIH'   => ($rsdr->fields['nama_dokter_3'] == '') ? $base->getLang('Perawat NICU') : $rsdr->fields['nama_dokter_3'],
          'VNM_DR4_TAGIH'   => ($rsdr->fields['nama_dokter_4'] == '') ? $base->getLang('Dokter 4') : $rsdr->fields['nama_dokter_4'],
          'VNM_DR5_TAGIH'   => ($rsdr->fields['nama_dokter_5'] == '') ? $base->getLang('Dokter 5') : $rsdr->fields['nama_dokter_5'],

          'RUANG OPERASI'   => $base->getLang('Ruang Operasi'),
          'PEMAKAIAN ALAT'  => $base->getLang('Pemakaian Alat'),

          'SUBMIT'          => $base->getLang('Submit'),
          'CANCEL'          => $base->getLang('Batal'),
      ));

      $sql = "SELECT * , a.hcid as valhcid
        FROM hotel_class a
            LEFT JOIN or_tarif_standard b ON a.hcid = b.hcid AND b.otdkid = " . $otdkid . " AND ttid = " . $ttid . " AND fgid = " . $fgid . "
                  AND b.periode_id = " . $periode_id . "
        WHERE a.is_delete IS NOT TRUE --AND a.hcid <> 0
        ORDER BY a.hcid";
      $rs = $base->dbquery($sql);
      $no = 0;
      while (!$rs->EOF) {

          $sales_rs_op = $rs->fields['sales_rs'] - $rs->fields['cost_jp'] - $rs->fields['sales_bahp'] - $rs->fields['cost_other'];

          // DOKTER UTAMA
          $tpl->assignDynamic('rowdr', array(
              'HCID'       => $rs->fields['valhcid'],

              'VKELAS'     => $rs->fields['class_name'],

              'VDROP'      => round($rs->fields['cost_dr']),
              'VRSOP'      => $sales_rs_op,
              'VJPOP'      => round($rs->fields['cost_jp']),
              'VBAHPOP'    => round($rs->fields['sales_bahp']),
              'VOTHEROP'   => round($rs->fields['cost_other']),
              'VTOTOP'     => round($rs->fields['cost_dr'] + $rs->fields['sales_rs']),

              'VDRASOP'    => round($rs->fields['cost_dr_ass']),
              'VRSASOP'    => round($rs->fields['sales_rs_ass']),
              'VTOTASOP'   => round($rs->fields['cost_dr_ass'] + $rs->fields['sales_rs_ass']),

              'VDRANAS'    => round($rs->fields['cost_dr_anas']),
              'VRSANAS'    => round($rs->fields['sales_rs_anas']),
              'VTOTANAS'   => round($rs->fields['cost_dr_anas'] + $rs->fields['sales_rs_anas']),

              'VDRASANAS'  => round($rs->fields['cost_dr_ass_anas']),
              'VRSASANAS'  => round($rs->fields['sales_rs_ass_anas']),
              'VTOTASANAS' => round($rs->fields['cost_dr_ass_anas'] + $rs->fields['sales_rs_ass_anas']),

          ));
          $tpl->parseConcatDynamic('rowdr');
          // DOKTER TAMBAHAN
          $tpl->assignDynamic('rowdrtambah', array(
              'HCID'    => $rs->fields['valhcid'],
              'VKELAS'  => $rs->fields['class_name'],

              'VDR1'    => round($rs->fields['cost_dr1']),
              'VRS1'    => round($rs->fields['sales_rs1']),
              'VTOT1'   => round($rs->fields['cost_dr1'] + $rs->fields['sales_rs1']),
              'VDR2'    => round($rs->fields['cost_dr2']),
              'VRS2'    => round($rs->fields['sales_rs2']),
              'VTOT2'   => round($rs->fields['cost_dr2'] + $rs->fields['sales_rs2']),

              'VDR3'    => round($rs->fields['cost_dr3']),
              'VRS3'    => round($rs->fields['sales_rs3']),
              'VTOT3'   => round($rs->fields['cost_dr3'] + $rs->fields['sales_rs3']),

              'VDR4'    => round($rs->fields['cost_dr4']),
              'VRS4'    => round($rs->fields['sales_rs4']),
              'VTOT4'   => round($rs->fields['cost_dr4'] + $rs->fields['sales_rs4']),

              'VDR5'    => round($rs->fields['cost_dr5']),
              'VRS5'    => round($rs->fields['sales_rs5']),
              'VTOT5'   => round($rs->fields['cost_dr5'] + $rs->fields['sales_rs5']),

              'VDRRES'  => round($rs->fields['cost_dr_res']),
              'VRSRES'  => round($rs->fields['sales_rs_res']),
              'VTOTRES' => round($rs->fields['cost_dr_res'] + $rs->fields['sales_rs_res']),

          ));
          $tpl->parseConcatDynamic('rowdrtambah');

          // RUANGAN DAN ALAT
          $tpl->assignDynamic('rowruang', array(
              'VNO'      => $no++,
              'HCID'     => $rs->fields['valhcid'],
              'VKELAS'   => $rs->fields['class_name'],

              // 'VDRRES'    =>round($rs->fields['cost_dr_res']),
              // 'VRSRES'    =>round($rs->fields['sales_rs_res']),
              // 'VTOTRES'   =>round($rs->fields['cost_dr_res'] + $rs->fields['sales_rs_res']),

              'VTOTROP'  => round($rs->fields['tarif_kamar']),
              'VTOTKSO'  => round($rs->fields['kso']),

              'VDRALAT'  => round($rs->fields['cost_dr_alat']),
              'VRSALAT'  => round($rs->fields['sales_rs_alat']),
              'VTOTALAT' => round($rs->fields['cost_dr_alat'] + $rs->fields['sales_rs_alat']),
          ));
          $tpl->parseConcatDynamic('rowruang');

          $rs->movenext();
      }

      $tpl->echoParsedPage();
      die();
    } /*}}}*/

    // FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
    /* ---------------- Setup Ketentuan Biaya Operasi (persentase tarif operasi) ---------------- */

    /** Tim operasi yang dipakai (odcid 1-5) urut no_urut: array(odcid => description) */
    private function get_tim_persentase_tarif_operasi($base) /*{{{*/
    {
      $tim_operasi = array();
      $rs_tim = $base->dbquery("SELECT odcid, description
                                FROM or_dokter_configs
                                WHERE odcid BETWEEN 1 AND 5
                                ORDER BY no_urut, odcid");
      while (!$rs_tim->EOF)
      {
        $tim_operasi[(int)$rs_tim->fields['odcid']] = $rs_tim->fields['description'];
        $rs_tim->movenext();
      }

      return $tim_operasi;
    } /*}}}*/

    /** Format persentase DB (1 = 100%) ke angka persen tanpa nol di belakang koma */
    private function format_persentase_tarif_operasi($persentase_db) /*{{{*/
    {
      if ($persentase_db === null || $persentase_db === '') return '';

      $persen = number_format($persentase_db * 100, 2, '.', '');
      return rtrim(rtrim($persen, '0'), '.');
    } /*}}}*/

    /** Kolom asisten (Ass. Dokter Operator & Perawat/Penata Anastesi) tampil miring dengan latar abu-abu */
    private function style_kolom_tim_persentase_tarif_operasi($odcid) /*{{{*/
    {
      return in_array($odcid, array(3, 4)) ? 'background:#e9e9e9;font-style:italic;' : '';
    } /*}}}*/

    /** Header kolom tim operasi (label & style kolom asisten) untuk list dan form */
    private function assign_tim_persentase_tarif_operasi($base, &$tpl, $tim_operasi) /*{{{*/
    {
      $kolom_ke = 1;
      foreach ($tim_operasi as $odcid => $description)
      {
        $tpl->assign(array(
          'ODC_LABEL_'.$kolom_ke => $description,
          'ODC_STYLE_'.$kolom_ke => $this->style_kolom_tim_persentase_tarif_operasi($odcid),
        ));
        $kolom_ke++;
      }
    } /*}}}*/

    function sub_setup_peresentase_tarif_operasi($base) /*{{{*/
    {
      $tpl = $base->_get_tpl('setup_persentase_tarif_operasi.html');
      $tpl->defineDynamicBlock(array('row_kosong', 'row'));

      $tim_operasi = $this->get_tim_persentase_tarif_operasi($base);
      $this->assign_tim_persentase_tarif_operasi($base, $tpl, $tim_operasi);

      $tpl->assign(array(
        'TITLE'           => $base->getLang('Setup Ketentuan Biaya Operasi'),
        'NO'              => $base->getLang('No'),
        'GROUP_TARIF'     => $base->getLang('Nama Group Tarif'),
        'PENJAMIN'        => $base->getLang('Nama Penjamin'),
        'KETENTUAN'       => $base->getLang('Ketentuan'),
        'KRITERIA'        => $base->getLang('Kriteria'),
        'KETENTUAN_KAMAR' => $base->getLang('Ketentuan Kamar Operasi'),
        'KAMAR_OK'        => $base->getLang('Kamar OK'),
        'TINDAKAN_KE'     => $base->getLang('Tindakan Ke'),
        'TIM_OPERASI'     => $base->getLang('Tim Operasi'),
        'TERAKHIR_DIUBAH' => $base->getLang('Terakhir Diubah'),
        'TAMBAH'          => $base->getLang('Tambah'),
        'SID'             => MYSID,
      ));

      $label_tipe_kamar = array(
        1 => $base->getLang('Tarif Kamar OK yang Tertinggi'),
        2 => $base->getLang('Akumulasi Tarif Kamar OK'),
      );
      $label_kriteria = array(
        1 => $base->getLang('Sayatan Sama'),
        0 => $base->getLang('Beda Sayatan'),
      );

      // daftar penjamin per setting (multi penjamin), 1 query
      $nama_penjamin_ketentuan = array();
      $rs_penjamin = $base->dbquery("SELECT p.mptoid, STRING_AGG(c.ifirm_name, '\n' ORDER BY LOWER(c.ifirm_name)) AS daftar_penjamin
                                     FROM mst_persentase_tarif_operasi_penjamin p
                                     JOIN insurance_firm c ON c.ifirm_id = p.ifirm_id
                                     GROUP BY p.mptoid");
      while (!$rs_penjamin->EOF)
      {
        $nama_penjamin_ketentuan[$rs_penjamin->fields['mptoid']] = $rs_penjamin->fields['daftar_penjamin'];
        $rs_penjamin->movenext();
      }

      $sql = "SELECT a.mptoid, a.persentase_kamar, a.tipe_tarif_kamar, a.is_semua_penjamin,
                     COALESCE(b.fgname, 'ALL') AS fgname,
                     COALESCE(a.modify_time, a.create_time) AS waktu_diubah,
                     e.name_real AS nama_pengubah,
                     d.odcid, d.persentase, d.is_sayatan, d.tindakan_ke
              FROM mst_persentase_tarif_operasi a
              LEFT JOIN firm_group b ON a.fgid = b.fgid
              LEFT JOIN person e ON e.pid = COALESCE(a.modify_id, a.create_id)
              LEFT JOIN mst_persentase_tarif_operasi_d d ON a.mptoid = d.mptoid
              ORDER BY b.fgname NULLS FIRST, a.is_semua_penjamin DESC, a.mptoid";
      $rs = $base->dbquery($sql);

      // pivot: header per mptoid + persentase[is_sayatan][tindakan_ke][odcid]
      $data_ketentuan = array();
      while (!$rs->EOF)
      {
        $mptoid = $rs->fields['mptoid'];
        if (!isset($data_ketentuan[$mptoid]))
        {
          $data_ketentuan[$mptoid] = array(
            'fgname'           => $rs->fields['fgname'],
            'ifirm_name'       => ($rs->fields['is_semua_penjamin'] == 't' || !isset($nama_penjamin_ketentuan[$mptoid])) ? 'ALL' : $nama_penjamin_ketentuan[$mptoid],
            'tipe_tarif_kamar' => $rs->fields['tipe_tarif_kamar'],
            'persentase_kamar' => $rs->fields['persentase_kamar'],
            'waktu_diubah'     => $rs->fields['waktu_diubah'],
            'nama_pengubah'    => $rs->fields['nama_pengubah'],
            'persentase'       => array(),
          );
        }

        if ($rs->fields['odcid'] != '')
        {
          $is_sayatan = ($rs->fields['is_sayatan'] == 't') ? 1 : 0;
          $data_ketentuan[$mptoid]['persentase'][$is_sayatan][$rs->fields['tindakan_ke']][$rs->fields['odcid']] = $rs->fields['persentase'];
        }
        $rs->movenext();
      }

      // block yang tidak dipakai dikosongkan agar placeholder tidak tampil
      if (count($data_ketentuan) == 0)
      {
        $tpl->assign('row', '');
        $tpl->assignDynamic('row_kosong', array('DATA_KOSONG' => $base->getLang('Tidak ada data')));
        $tpl->parseConcatDynamic('row_kosong');
      }
      else
      {
        $tpl->assign('row_kosong', '');
      }

      $jumlah_baris_kriteria = 4;
      $jumlah_baris_header   = $jumlah_baris_kriteria * count($label_kriteria);

      $no = 1;
      foreach ($data_ketentuan as $mptoid => $ketentuan)
      {
        $no_kriteria = 1;
        foreach ($label_kriteria as $is_sayatan => $nama_kriteria)
        {
          for ($tindakan_ke = 1; $tindakan_ke <= $jumlah_baris_kriteria; $tindakan_ke++)
          {
            $is_baris_pertama_header   = ($no_kriteria == 1 && $tindakan_ke == 1);
            $is_baris_pertama_kriteria = ($tindakan_ke == 1);

            $row = array(
              'VCELL_HEADER'   => '',
              'VCELL_KRITERIA' => '',
              'VCELL_KAMAR'    => '',
              'VCELL_EDIT'     => '',
              'VTINDAKAN_KE'   => ($tindakan_ke == $jumlah_baris_kriteria) ? $tindakan_ke.', '.$base->getLang('Dan Seterusnya') : $tindakan_ke,
            );

            if ($is_baris_pertama_header)
            {
              $row['VCELL_HEADER'] = '<td rowspan="'.$jumlah_baris_header.'" align="right" valign="top"><b>'.$no.'</b></td>'
                                   . '<td rowspan="'.$jumlah_baris_header.'" valign="top"><b>'.htmlspecialchars($ketentuan['fgname']).'</b></td>'
                                   . '<td rowspan="'.$jumlah_baris_header.'" valign="top"><b>'.nl2br(htmlspecialchars($ketentuan['ifirm_name'])).'</b></td>';
              // ketentuan kamar boleh tidak di-setting (trigger memakai 100%)
              $is_kamar_disetting = isset($label_tipe_kamar[$ketentuan['tipe_tarif_kamar']]);
              $row['VCELL_KAMAR']  = '<td rowspan="'.$jumlah_baris_header.'" valign="top">'.($is_kamar_disetting ? $label_tipe_kamar[$ketentuan['tipe_tarif_kamar']] : '-').'</td>'
                                   . '<td rowspan="'.$jumlah_baris_header.'" valign="top" align="center">'.($is_kamar_disetting ? $this->format_persentase_tarif_operasi($ketentuan['persentase_kamar']).'%' : '-').'</td>';
              $row['VCELL_EDIT']   = '<td rowspan="'.$jumlah_baris_header.'" valign="top">'
                                   . htmlspecialchars($ketentuan['nama_pengubah']).'<br>'
                                   . ($ketentuan['waktu_diubah'] != '' ? date('d-m-Y H:i', strtotime($ketentuan['waktu_diubah'])) : '').'</td>'
                                   . '<td rowspan="'.$jumlah_baris_header.'" valign="top" align="center">'
                                   . '<input class="btn btn-default" type="button" value="'.$base->getLang('Edit').'"'
                                   . ' onclick="window.location.replace(\'?mod=operasi_jenis&cmd=setup_peresentase_tarif_operasi_form&act=edit&mptoid='.$mptoid.'&'.MYSID.'\');" /></td>';
            }

            if ($is_baris_pertama_kriteria)
            {
              $row['VCELL_KRITERIA'] = '<td rowspan="'.$jumlah_baris_kriteria.'" align="center" valign="top">'.$no_kriteria.'</td>'
                                     . '<td rowspan="'.$jumlah_baris_kriteria.'" valign="top">'.$nama_kriteria.'</td>';
            }

            $kolom_ke = 1;
            foreach ($tim_operasi as $odcid => $description)
            {
              $persentase = isset($ketentuan['persentase'][$is_sayatan][$tindakan_ke][$odcid]) ? $ketentuan['persentase'][$is_sayatan][$tindakan_ke][$odcid] : '';
              $row['VP_'.$kolom_ke] = ($persentase === '') ? '' : $this->format_persentase_tarif_operasi($persentase).'%';
              $row['VSTYLE_'.$kolom_ke] = $this->style_kolom_tim_persentase_tarif_operasi($odcid);
              $kolom_ke++;
            }

            $tpl->assignDynamic('row', $row);
            $tpl->parseConcatDynamic('row');
          }
          $no_kriteria++;
        }
        $no++;
      }

      $this->tpl =& $tpl;
    } /*}}}*/

    function sub_setup_peresentase_tarif_operasi_form($base) /*{{{*/
    {
      $tpl = $base->_get_tpl('setup_persentase_tarif_operasi_form.html');
      $tpl->defineDynamicBlock(array('row_satu_sayatan', 'row_beda_sayatan'));

      $act    = ($this->get_var('act', '', 'txt') == 'edit') ? 'edit' : 'tambah';
      $mptoid = $this->get_var('mptoid', 0, 'int');

      $tim_operasi = $this->get_tim_persentase_tarif_operasi($base);
      $this->assign_tim_persentase_tarif_operasi($base, $tpl, $tim_operasi);

      $fgid             = '';
      $tipe_tarif_kamar = '';
      $persentase_kamar = '';
      $data_persentase  = array();

      if ($act == 'edit' && $mptoid > 0)
      {
        $sql = "SELECT a.fgid, a.tipe_tarif_kamar, a.persentase_kamar,
                       d.odcid, d.persentase, d.is_sayatan, d.tindakan_ke
                FROM mst_persentase_tarif_operasi a
                LEFT JOIN mst_persentase_tarif_operasi_d d ON a.mptoid = d.mptoid
                WHERE a.mptoid = ".$mptoid;
        $rs = $base->dbquery($sql);

        if ($rs->EOF)
        {
          die("<script language='javascript'>alert('".$base->getLang('Data tidak ditemukan.')."');window.location.replace('?mod=operasi_jenis&cmd=setup_peresentase_tarif_operasi&".MYSID."');</script>");
        }

        $fgid             = $rs->fields['fgid'];
        $tipe_tarif_kamar = $rs->fields['tipe_tarif_kamar'];
        $persentase_kamar = $this->format_persentase_tarif_operasi($rs->fields['persentase_kamar']);

        while (!$rs->EOF)
        {
          if ($rs->fields['odcid'] != '')
          {
            $is_sayatan = ($rs->fields['is_sayatan'] == 't') ? 1 : 0;
            $data_persentase[$is_sayatan][$rs->fields['tindakan_ke']][$rs->fields['odcid']] = $this->format_persentase_tarif_operasi($rs->fields['persentase']);
          }
          $rs->movenext();
        }
      }
      else
      {
        $act    = 'tambah';
        $mptoid = 0;
      }

      $rs_group = $base->dbquery("SELECT 'ALL' AS fgname, '' AS fgid, 0 AS urutan
                                  UNION ALL
                                  SELECT fgname, fgid::varchar, 1 FROM firm_group
                                  ORDER BY urutan, fgname");
      $cb_group = $rs_group->getMenu2('fgid', $fgid, false, false, 0, 'id="fgid" class="textbox"');

      // multi penjamin: kosong = semua penjamin (ALL); saat edit option terpilih di-prefill
      $penjamin_terpilih = array();
      $rs_penjamin = $base->dbquery("SELECT c.ifirm_name, c.ifirm_id::varchar AS ifirm_id
                                     FROM mst_persentase_tarif_operasi_penjamin p
                                     JOIN insurance_firm c ON c.ifirm_id = p.ifirm_id
                                     WHERE p.mptoid = ".(int)$mptoid."
                                     ORDER BY LOWER(c.ifirm_name)");
      while (!$rs_penjamin->EOF)
      {
        $penjamin_terpilih[] = $rs_penjamin->fields['ifirm_id'];
        $rs_penjamin->movenext();
      }
      $rs_penjamin->movefirst();
      $cb_penjamin = $rs_penjamin->getMenu2('ifirm_id', $penjamin_terpilih, false, true, 0, 'id="ifirm_id" class="textbox"');

      $rs_tipe_kamar = $base->dbquery("SELECT '".$base->getLang('Tarif Kamar OK yang Tertinggi')."' AS tipe_name, '1' AS tipe_tarif_kamar
                                       UNION ALL SELECT '".$base->getLang('Akumulasi Tarif Kamar OK')."', '2'");
      $cb_tipe_kamar = $rs_tipe_kamar->getMenu2('tipe_tarif_kamar', $tipe_tarif_kamar, true, false, 0, 'id="tipe_tarif_kamar" class="textbox"');

      $tpl->assign(array(
        'TITLE'           => ($act == 'edit') ? $base->getLang('Edit Setup Ketentuan Biaya Operasi') : $base->getLang('Tambah Setup Ketentuan Biaya Operasi'),
        'GROUP_TARIF'     => $base->getLang('Group Tarif'),
        'PENJAMIN'        => $base->getLang('Penjamin'),
        'KETENTUAN_KAMAR' => $base->getLang('Ketentuan Kamar Operasi'),
        'KAMAR_OK'        => $base->getLang('Kamar OK'),
        'TINDAKAN_KE'     => $base->getLang('Tindakan Ke'),
        'SATU_SAYATAN'    => $base->getLang('Sayatan Sama'),
        'PENJAMIN_ALL'    => $base->getLang('ALL (semua penjamin)'),
        'BEDA_SAYATAN'    => $base->getLang('Beda Sayatan'),
        'BATAL'           => $base->getLang('Batal'),
        'SIMPAN'          => $base->getLang('Simpan'),
        'HAPUS'           => $base->getLang('Hapus'),
        'VFGID'           => $cb_group,
        'VPENJAMIN'       => $cb_penjamin,
        'VTIPE_KAMAR'     => $cb_tipe_kamar,
        'VPERSEN_KAMAR'   => $persentase_kamar,
        'VACT'            => $act,
        'VMPTOID'         => $mptoid,
        'VDISPHAPUS'      => ($act == 'edit') ? '' : 'none',
        'SID'             => MYSID,
      ));

      $block_sayatan = array(1 => 'row_satu_sayatan', 0 => 'row_beda_sayatan');
      foreach ($block_sayatan as $is_sayatan => $block_name)
      {
        for ($tindakan_ke = 1; $tindakan_ke <= 4; $tindakan_ke++)
        {
          $row = array(
            'VTINDAKAN_KE'    => $tindakan_ke,
            'VTINDAKAN_LABEL' => ($tindakan_ke == 4) ? $tindakan_ke.', '.$base->getLang('Dan Seterusnya') : $tindakan_ke,
          );

          $kolom_ke = 1;
          foreach ($tim_operasi as $odcid => $description)
          {
            $row['VODC_'.$kolom_ke] = $odcid;
            $row['VP_'.$kolom_ke]   = isset($data_persentase[$is_sayatan][$tindakan_ke][$odcid]) ? $data_persentase[$is_sayatan][$tindakan_ke][$odcid] : 100;
            $row['VSTYLE_'.$kolom_ke] = $this->style_kolom_tim_persentase_tarif_operasi($odcid);
            $kolom_ke++;
          }

          $tpl->assignDynamic($block_name, $row);
          $tpl->parseConcatDynamic($block_name);
        }
      }

      $this->tpl =& $tpl;
    } /*}}}*/

    /** Normalisasi input multi penjamin (array dari get_var tidak tersanitasi) => array integer unik > 0 */
    private function ambil_daftar_penjamin_persentase_tarif_operasi($input_ifirm_id) /*{{{*/
    {
      $daftar_ifirm_id = array();
      if (!is_array($input_ifirm_id)) $input_ifirm_id = ($input_ifirm_id === '' || $input_ifirm_id === null) ? array() : array($input_ifirm_id);

      foreach ($input_ifirm_id as $ifirm_id)
      {
        $ifirm_id = (int)$ifirm_id;
        if ($ifirm_id > 0) $daftar_ifirm_id[$ifirm_id] = $ifirm_id;
      }

      return array_values($daftar_ifirm_id);
    } /*}}}*/

    /**
     * Cek bentrok setting (selain mptoid sendiri), mengembalikan pesan ('' = aman):
     * - penjamin kosong (ALL): setting ALL penjamin hanya boleh 1 per group tarif
     * - penjamin dipilih: 1 penjamin hanya boleh di 1 setting & harus sesuai group tarif yang dipilih
     */
    private function cek_bentrok_persentase_tarif_operasi($base, $fgid, $daftar_ifirm_id, $mptoid) /*{{{*/
    {
      $mptoid = (int)$mptoid;

      if (count($daftar_ifirm_id) == 0)
      {
        $sql = "SELECT COUNT(*) FROM mst_persentase_tarif_operasi
                WHERE is_semua_penjamin
                  AND COALESCE(fgid, -1) = ".(($fgid === null) ? -1 : (int)$fgid)."
                  AND mptoid <> ".$mptoid;

        return ($base->dbGetOne($sql) > 0) ? $base->getLang('Ketentuan untuk Group Tarif tersebut dengan penjamin ALL sudah ada.') : '';
      }

      $rs = $base->dbquery("SELECT c.ifirm_name,
                                   (p.mptoid IS NOT NULL) AS is_terpakai,
                                   COALESCE(g.fgname, 'ALL') AS fgname_terpakai,
                                   ".(($fgid === null) ? "FALSE" : "(c.fgid <> ".(int)$fgid.")")." AS is_beda_group
                            FROM insurance_firm c
                            LEFT JOIN mst_persentase_tarif_operasi_penjamin p ON p.ifirm_id = c.ifirm_id AND p.mptoid <> ".$mptoid."
                            LEFT JOIN mst_persentase_tarif_operasi h ON h.mptoid = p.mptoid
                            LEFT JOIN firm_group g ON g.fgid = h.fgid
                            WHERE c.ifirm_id IN (".implode(',', $daftar_ifirm_id).")
                            ORDER BY LOWER(c.ifirm_name)");

      $penjamin_terpakai   = array();
      $penjamin_beda_group = array();
      while (!$rs->EOF)
      {
        if ($rs->fields['is_terpakai'] == 't') $penjamin_terpakai[] = $rs->fields['ifirm_name'].' (Group '.$rs->fields['fgname_terpakai'].')';
        if ($rs->fields['is_beda_group'] == 't') $penjamin_beda_group[] = $rs->fields['ifirm_name'];
        $rs->movenext();
      }

      $pesan = array();
      if (count($penjamin_terpakai) > 0)   $pesan[] = $base->getLang('Penjamin sudah dipakai di setting lain').': '.implode(', ', $penjamin_terpakai);
      if (count($penjamin_beda_group) > 0) $pesan[] = $base->getLang('Penjamin tidak sesuai Group Tarif').': '.implode(', ', $penjamin_beda_group);

      return implode('. ', $pesan);
    } /*}}}*/

    function sub_ajax_cek_duplikat_persentase_tarif_operasi($base) /*{{{*/
    {
      $fgid            = $this->get_var('fgid', 0, 'int');
      $mptoid          = $this->get_var('mptoid', 0, 'int');
      $daftar_ifirm_id = $this->ambil_daftar_penjamin_persentase_tarif_operasi($this->get_var('ifirm_id', array(), ''));

      $pesan_bentrok = $this->cek_bentrok_persentase_tarif_operasi($base, ($fgid > 0) ? $fgid : null, $daftar_ifirm_id, $mptoid);

      header('Content-Type: application/json');
      exit(json_encode(array('exists' => ($pesan_bentrok != ''), 'pesan' => $pesan_bentrok)));
    } /*}}}*/

    function sub_ajax_penjamin_persentase_tarif_operasi($base) /*{{{*/
    {
      $fgid    = $this->get_var('fgid', 0, 'int');
      $mptoid  = $this->get_var('mptoid', 0, 'int');
      $keyword = trim($this->get_var('q', '', 'txt'));

      $filter_penjamin = '';
      if ($fgid > 0) $filter_penjamin .= " AND a.fgid = ".$fgid;
      if ($keyword != '') $filter_penjamin .= " AND a.ifirm_name ILIKE '%".$keyword."%'";

      // penjamin yang sudah dipakai setting lain tidak ditampilkan (1 penjamin = 1 setting)
      $rs = $base->dbquery("SELECT a.ifirm_id, a.ifirm_name
                            FROM insurance_firm a
                            JOIN firm_type b ON b.ftid = a.ftid
                            LEFT JOIN mst_persentase_tarif_operasi_penjamin p ON p.ifirm_id = a.ifirm_id AND p.mptoid <> ".$mptoid."
                            WHERE a.is_valid = 't' AND b.is_cc = 'f' AND a.is_penjamin = 't'
                              AND a.status_aktif = 't' AND a.end_date >= now() ".$filter_penjamin."
                              AND p.mptopid IS NULL
                            ORDER BY LOWER(a.ifirm_name)
                            LIMIT 50");

      $results = array();
      while (!$rs->EOF)
      {
        $results[] = array('id' => (int)$rs->fields['ifirm_id'], 'text' => $rs->fields['ifirm_name']);
        $rs->movenext();
      }

      header('Content-Type: application/json');
      exit(json_encode(array(
        'results'    => $results,
        'pagination' => array('more' => false),
      )));
    } /*}}}*/

    /** Simpan snapshot data sebelum diubah/dihapus (header + detail) ke mst_persentase_tarif_operasi_log */
    private function simpan_log_persentase_tarif_operasi($base, $mptoid, $aksi) /*{{{*/
    {
      $sql = "INSERT INTO mst_persentase_tarif_operasi_log (mptoid, aksi, data_lama, create_id)
              SELECT a.mptoid, '".($aksi == 'hapus' ? 'hapus' : 'edit')."',
                     jsonb_build_object(
                       'fgid', a.fgid,
                       'is_semua_penjamin', a.is_semua_penjamin,
                       'penjamin', (SELECT jsonb_agg(p.ifirm_id ORDER BY p.ifirm_id)
                                    FROM mst_persentase_tarif_operasi_penjamin p
                                    WHERE p.mptoid = a.mptoid),
                       'tipe_tarif_kamar', a.tipe_tarif_kamar,
                       'persentase_kamar', a.persentase_kamar,
                       'create_id', a.create_id,
                       'create_time', a.create_time,
                       'modify_id', a.modify_id,
                       'modify_time', a.modify_time,
                       'detail', jsonb_agg(jsonb_build_object(
                                   'odcid', d.odcid,
                                   'is_sayatan', d.is_sayatan,
                                   'tindakan_ke', d.tindakan_ke,
                                   'persentase', d.persentase
                                 ) ORDER BY d.is_sayatan DESC, d.tindakan_ke, d.odcid)
                     ),
                     ".(int)$_SESSION['userdata']->pid."
              FROM mst_persentase_tarif_operasi a
              LEFT JOIN mst_persentase_tarif_operasi_d d ON d.mptoid = a.mptoid
              WHERE a.mptoid = ".(int)$mptoid."
              GROUP BY a.mptoid";

      return $base->dbquery($sql);
    } /*}}}*/

    function sub_setup_peresentase_tarif_operasi_act($base) /*{{{*/
    {
      $act    = $this->get_var('act', '', 'txt');
      $mptoid = $this->get_var('mptoid', 0, 'int');

      $url_list = "?mod=operasi_jenis&cmd=setup_peresentase_tarif_operasi&".MYSID;

      if ($act == 'hapus')
      {
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();

        $ok = $this->simpan_log_persentase_tarif_operasi($base, $mptoid, 'hapus');
        if ($ok) $ok = $base->dbquery("DELETE FROM mst_persentase_tarif_operasi WHERE mptoid = ".$mptoid);

        if (!$ok)
        {
          $base->db->rollBackTrans();
        }
        else
        {
          $base->db->commitTrans();
        }
        $base->kcfg['soft_error'] = false;

        if ($ok)
          die("<script language='javascript'>alert('".$base->getLang('Data berhasil dihapus.')."');window.location.replace('".$url_list."');</script>");
        else
          die("<script language='javascript'>alert('".$base->getLang('Data GAGAL dihapus.')."');window.location.replace('".$url_list."');</script>");
      }

      $fgid             = $this->get_var('fgid', 0, 'int');
      $tipe_tarif_kamar = $this->get_var('tipe_tarif_kamar', 0, 'int');
      $persentase_kamar = $this->get_var('persentase_kamar', 0, 'float');
      $input_persentase = $this->get_var('persentase', array(), '');

      $fgid = ($fgid > 0) ? $fgid : null;

      // multi penjamin: kosong = semua penjamin (ALL)
      $daftar_ifirm_id   = $this->ambil_daftar_penjamin_persentase_tarif_operasi($this->get_var('ifirm_id', array(), ''));
      $is_semua_penjamin = (count($daftar_ifirm_id) == 0);

      // ketentuan kamar operasi tidak wajib: kosong => NULL (trigger memakai 100%)
      if (!in_array($tipe_tarif_kamar, array(1, 2)))
      {
        $tipe_tarif_kamar = null;
        $persentase_kamar = null;
      }

      $pesan_bentrok = $this->cek_bentrok_persentase_tarif_operasi($base, $fgid, $daftar_ifirm_id, ($act == 'edit') ? $mptoid : 0);
      if ($pesan_bentrok != '')
      {
        die("<script language='javascript'>alert('".str_replace(array("\\", "'"), array("\\\\", "\\'"), $pesan_bentrok)."');history.back();</script>");
      }

      if ($tipe_tarif_kamar !== null && $persentase_kamar <= 0)
      {
        die("<script language='javascript'>alert('".$base->getLang('Persentase Kamar OK wajib diisi lebih dari 0.')."');history.back();</script>");
      }

      // persentase detail wajib diisi > 0
      $tim_operasi       = $this->get_tim_persentase_tarif_operasi($base);
      $persentase_detail = array();
      foreach (array(1, 0) as $is_sayatan)
      {
        for ($tindakan_ke = 1; $tindakan_ke <= 4; $tindakan_ke++)
        {
          foreach ($tim_operasi as $odcid => $description)
          {
            $persentase = isset($input_persentase[$is_sayatan][$tindakan_ke][$odcid]) ? floatval($input_persentase[$is_sayatan][$tindakan_ke][$odcid]) : 0;
            if ($persentase <= 0)
            {
              die("<script language='javascript'>alert('".$base->getLang('Persentase wajib diisi lebih dari 0.')."');history.back();</script>");
            }
            $persentase_detail[$is_sayatan][$tindakan_ke][$odcid] = $persentase;
          }
        }
      }

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $record = array();
      $record['fgid']              = $fgid;
      $record['is_semua_penjamin'] = $is_semua_penjamin ? 't' : 'f';
      $record['tipe_tarif_kamar']  = $tipe_tarif_kamar;
      $record['persentase_kamar'] = ($persentase_kamar === null) ? null : $persentase_kamar / 100;

      if ($act == 'edit')
      {
        $record['modify_id']   = $_SESSION['userdata']->pid;
        $record['modify_time'] = date('Y-m-d H:i:s');

        // log data sebelum diubah, ikut di dalam transaksi
        $ok_log = $this->simpan_log_persentase_tarif_operasi($base, $mptoid, 'edit');

        $rs_header = $base->dbquery("SELECT * FROM mst_persentase_tarif_operasi WHERE mptoid = ".$mptoid);
        $sql_header = $ok_log ? $base->db->GetUpdateSQL($rs_header, $record) : false;
      }
      else
      {
        $mptoid = (int)$base->dbGetOne("SELECT nextval('mst_persentase_tarif_operasi_mptoid_seq')");

        $record['mptoid']      = $mptoid;
        $record['create_id']   = $_SESSION['userdata']->pid;
        $record['create_time'] = date('Y-m-d H:i:s');

        $rs_header = $base->dbquery("SELECT * FROM mst_persentase_tarif_operasi WHERE 1 = 2");
        $sql_header = $base->db->GetInsertSQL($rs_header, $record);
      }
      $ok = ($sql_header) ? $base->dbquery($sql_header) : false;

      if ($ok)
      {
        // detail disimpan sekaligus dalam 1 query (upsert)
        $values_detail = array();
        foreach ($persentase_detail as $is_sayatan => $detail_tindakan)
        {
          foreach ($detail_tindakan as $tindakan_ke => $detail_tim)
          {
            foreach ($detail_tim as $odcid => $persentase)
            {
              $values_detail[] = "(".$mptoid.", ".$odcid.", ".($persentase / 100).", ".(($is_sayatan == 1) ? 'TRUE' : 'FALSE').", ".$tindakan_ke.")";
            }
          }
        }

        $sql_detail = "INSERT INTO mst_persentase_tarif_operasi_d (mptoid, odcid, persentase, is_sayatan, tindakan_ke)
                       VALUES ".implode(",\n", $values_detail)."
                       ON CONFLICT (mptoid, odcid, is_sayatan, tindakan_ke)
                       DO UPDATE SET persentase = EXCLUDED.persentase";
        $ok = $base->dbquery($sql_detail);
      }

      // daftar penjamin: dihapus lalu disimpan ulang dalam 1 query
      if ($ok && $act == 'edit')
      {
        $ok = $base->dbquery("DELETE FROM mst_persentase_tarif_operasi_penjamin WHERE mptoid = ".$mptoid);
      }
      if ($ok && !$is_semua_penjamin)
      {
        $values_penjamin = array();
        foreach ($daftar_ifirm_id as $ifirm_id)
        {
          $values_penjamin[] = "(".$mptoid.", ".$ifirm_id.")";
        }
        $ok = $base->dbquery("INSERT INTO mst_persentase_tarif_operasi_penjamin (mptoid, ifirm_id) VALUES ".implode(", ", $values_penjamin));
      }

      if (!$ok)
      {
        $base->db->rollBackTrans();
      }
      else
      {
        $base->db->commitTrans();
      }
      $base->kcfg['soft_error'] = false;

      if ($ok)
        die("<script language='javascript'>alert('".$base->getLang('Data berhasil disimpan.')."');window.location.replace('".$url_list."');</script>");
      else
        die("<script language='javascript'>alert('".$base->getLang('Data GAGAL disimpan.')."');window.location.replace('".$url_list."');</script>");
    } /*}}}*/
    // FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END
}
?>
