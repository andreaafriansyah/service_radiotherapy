<?php
/**
  * @author erik <erik@terakorp.com>  
  * last: des 08 10:21:44 WIB 2011
*/
loadClass('dateparse');
class ant_awal extends Modules
{
  var $modname = 'Antrian awal';
  function ant_awal(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("authentifikasi: base class not loaded");
    #run parent's constructor
    $this->Modules();
    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else
    {
      htmldie("authentifikasi: no submenu '$submenu' function");
    }
    return $this;
  }/*}}}*/
  
  function sub_controller($base) /*{{{*/
  {
    $submenu = $this->Q['cmd'];
    $func = "sub_".$submenu;
    if(method_exists($this,$func))
    {
      return $this->$func($base);
    }
    else
    {
      die("controller : no submenu '".$submenu."'");
    }
  }/*}}}*/
  
  function sub_ant_kiostombol($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_kiostombol.html');
    $tpl->defineDynamicBlock(array('row'));
    $akid = $this->get_var("akid",1);

    /*
    $sql = "SELECT * 
        FROM ant_kiostombol kt 
          INNER JOIN ant_kios k ON (kt.akid=k.akid) 
          INNER JOIN ant_tombol t ON (kt.atid=t.atid) 
        where kt.akid = ".$akid."  
        ORDER BY t.atid";
    */

    $sql = "SELECT *
        FROM (SELECT MIN(aktid) AS aktid, akid, atid
          FROM ant_kiostombol
          GROUP BY akid, atid) kt
        INNER JOIN ant_kios k ON k.akid = kt.akid
        INNER JOIN ant_tombol t ON t.atid = kt.atid
        WHERE kt.akid = $akid
        ORDER BY t.atid";
    $rs = $base->dbQuery($sql);
    $no = 1;
    
    if($rs->EOF)
    {
      $tpl->assign('row','');
    }
    else
    {
      while(!$rs->EOF)
      {
        $arr_sub_atname = explode(';',$rs->fields['sub_atname']);
        asort($arr_sub_atname);
        
        $sub_atname = "";
        $sub_atname .= "";
        foreach ($arr_sub_atname as $k => $v) {
          $sub_atname .= $v;
        }       
        $sub_atname .= "";
        
        $tpl->assignDynamic('row', array(
        'no'        => $no,
        'aktid'       => $rs->fields['aktid'],
        'atname'    => $rs->fields['atname'],
        // 'sub_antrian'  => $rs->fields['sub_atname'],
        'sub_antrian' => $sub_atname,
        ));
        $no++;
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }
    
    $tpl->assign(array(
      'SID'   => MYSID,
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_klik($base)/*{{{*/
  {
    //$base->db->debug = true;
    $aktid  = $this->get_var('aktid');
    $dtJSON = array();
    if($aktid==""){
      $dtJSON[] = array('status'=>0);
      die(json_encode($dtJSON));
    }
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    $time = date("Y-m-d H:i:s");
    
    $kode = $base->dbGetOne("SELECT kode FROM ant_klik_kiostombol WHERE aktid=$aktid LIMIT 1");
    
    $sqllok = "SELECT * FROM global_setup x 
           WHERE x.setup_name = 'antrian_awal_related' 
           FOR UPDATE";
    $rslok = $base->dbQuery($sqllok);
    
      $sqlc = "SELECT * 
          FROM ant_kiostombol kt 
            INNER JOIN ant_kios k ON (kt.akid=k.akid) 
            INNER JOIN ant_tombol t ON (kt.atid=t.atid) 
          where kt.aktid = ".$aktid;
    $rsc = $base->dbQuery($sqlc);
    
    $jumlah = $base->dbGetOne("SELECT MAX(x.count) FROM ant_klik_kiostombol x WHERE kode='".$rsc->fields['kode']."' AND date(x.create_time) = date('".date('Y-m-d')."') AND akid = ".$rsc->fields['akid']);
    $jumlahnya = @intval($jumlah)+1;

      $record['aktid']  = $aktid;
    $record['akid']   = $rsc->fields['akid'];
    $record['akname']   = $rsc->fields['akname'];
    $record['atid']   = $rsc->fields['atid'];
    $record['atname']   = $rsc->fields['atname'];
    $record['create_time']  = $time;
    $record['count']  = $jumlahnya;
    $record['kode']   = $rsc->fields['kode'];
    $sql = "SELECT * FROM ant_klik_kiostombol WHERE 1=2";
    $rs  = $base->dbquery($sql);
    $sql = $base->db->getInsertSQL($rs,$record);
    if($sql!='')
    {
      $ok  = $base->dbquery($sql);
    }
    if($base->db->debug)
    {
      $base->db->rollbackTrans();
      die("DEBUG");
    }
    if($ok)
    {
      $base->db->commitTrans();
      $dtJSON[] = array('status'=>1);
      $dtJSON[] = array('antrian'=> $rsc->fields['atname'].' : '.$jumlahnya );
    }
    else 
    {
      $base->db->rollbackTrans();
      $dtJSON[] = array('status'=>0);
    }
    die(json_encode($dtJSON));
  }/*}}}*/
  
  function sub_ant_next($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_next.html');
    
    $sql = "SELECT atname, atid FROM ant_tombol ORDER BY atid";
    $rs = $base->dbQuery($sql);
    $cbtombol = $rs->getMenu2('atid', $atid, false, false, 0, 'id="atid"');
    
    $tpl->assign(array(
    'CBTOMBOL' => $cbtombol,
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_setting_kios($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_setting_kios.html');

    $tpl->defineDynamicBlock(array('row', 'row1', 'rowx'));   
    $from = $this->get_var('from');

    $tpl->assign(array(
      'VFROM' => $from,
      'SID' => MYSID
    ));

    $addsql = " WHERE is_kasir = 'f' ";
    $addsql2 = " AND b.is_kasir = 'f' ";
    $addsql3 = " AND c.is_kasir = 'f' ";



    if($from == 'kasir')
    {
      $addsql = " WHERE is_kasir = 't'";
      $addsql2 = " AND b.is_kasir = 't'";
      $addsql3 = " AND c.is_kasir = 't'";
    }

    $sql = "SELECT * 
        FROM ant_kios  $addsql
        ORDER BY akname";
    $rs = $base->dbQuery($sql);
    if($rs->EOF)
    {
      $tpl->assign('row','<tr><td colspan="3">Tidak ada data</td></tr>');
    }
    else
    {
      $no = 1;
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
        'VNO'   => $no,
        'VNAMA'   => $rs->fields['akname'],
        'akid'    => $rs->fields['akid'],
        'SID'   => MYSID,
        ));
        $tpl->parseConcatDynamic('row');
        $no++;
        $rs->moveNext();
      }
    }
    
    $sql1 = "SELECT b.*, a.akname
        FROM ant_tombol b
        LEFT JOIN ant_kios a ON b.akid = a.akid
        WHERE 1 = 1 $addsql2
        ORDER BY b.kode";
    $rs1 = $base->dbQuery($sql1);
    if($rs1->EOF)
    {
      $tpl->assign('row1','<tr><td colspan="6">Tidak ada data</td></tr>');
    }
    else
    {
      $no = 1;
      while(!$rs1->EOF)
      {
        $tpl->assignDynamic('row1', array(
        'VNO'   => $no,
        'VNAMA_K'   => $rs1->fields['akname'],
        'VNAMA'   => $rs1->fields['atname'],
        'VDESC'   => $rs1->fields['sub_atname'],
        'VKODE'   => $rs1->fields['kode'],
        'atid'    => $rs1->fields['atid'],
        'SID'   => MYSID,
        ));
        $tpl->parseConcatDynamic('row1');
        $no++;
        $rs1->moveNext();
      }
    }
    
    $sql2 = "SELECT * FROM ant_kiostombol a 
        INNER JOIN ant_kios b ON (a.akid=b.akid $addsql2)
        INNER JOIN ant_tombol c ON (a.atid=c.atid $addsql3)
        ORDER BY akname, atname";
    $rs2 = $base->dbQuery($sql2);
    if($rs2->EOF)
    {
      $tpl->assign('rowx','<tr><td colspan="4">Tidak ada data</td></tr>');
    }
    else
    {
      $no = 1;
      while(!$rs2->EOF)
      {
        $tpl->assignDynamic('rowx', array(
        'VNO'   => $no,
        'VNAMA_C'   => $rs2->fields['acname'],
        'VNAMA_K'   => $rs2->fields['akname'],
        'VNAMA_T'   => $rs2->fields['atname'],
        'aktid'   => $rs2->fields['aktid'],
        'SID'   => MYSID,
        ));
        $tpl->parseConcatDynamic('rowx');
        $no++;
        $rs2->moveNext();
      }
    }
    //$base->getLang('Kios Antrian') => 'index.php?mod=ant_awal&cmd=ant_kiostombol&'. MYSID.'" onClick="popFullScreen(this.href);return false;',
    //$base->getLang('Plasma Antrian')  => 'plasma.php?mod=ant_awal&cmd=ant_plasma&drf=p&' . MYSID.'" onClick="popFullScreen(this.href);return false;',
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_kiosea($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_setting_kios_ea.html');
    $akid = $this->get_var('akid');
    $from = $this->get_var('from');
    if($akid!=="")
    {
      $act = '2';
      $sql = "SELECT * FROM ant_kios WHERE akid = ".intval($akid);
      $rs = $base->dbQuery($sql);
      $akname = $rs->fields['akname'];
    }
    else
    {
      $act = '1';
      $akname = '';
    }
    $tpl->assign(array(
    'akid'   => $akid,
    'akname' => $akname,
    'act'  => $act,
    'VFROM'  => $from,
    ));
    $this->tpl = $tpl;
  }
  
  function sub_kiosact($base)/*{{{*/
  {
    $akid = $this->get_var('akid');
    $akname = $this->get_var('akname');
    $act  = $this->get_var('act');
    $from = $this->get_var('from');

    $is_kasir = ($from=='kasir') ? 't' : 'f';

    $userid = $_SESSION['userdata']->pid;
    if($act==1)
    {
      $aksi = "Tambah";
      $close = "window.close();window.opener.location.reload();";
      $akid = $base->dbGetOne("SELECT COALESCE(MAX(akid), 0) + 1 FROM ant_kios");

      $sql = "INSERT INTO ant_kios(akid,akname,create_id,create_time,is_kasir) VALUES ($akid, '".$akname."',$userid,now(),'".$is_kasir."')";
      $ok = $base->dbQuery($sql);
    }
    else if($act==2)
    {
      $aksi = "Edit";
      $close = "window.close();window.opener.location.reload();";
      $sql = "UPDATE ant_kios SET
          akname = '".$akname."',
          modify_id = $userid,
          modify_time = now(),
          is_kasir = '".$is_kasir."'  
          WHERE akid = ".intval($akid);
      $ok = $base->dbQuery($sql);
    }
    else if($act==3)
    {
      $aksi = "Hapus";
      if($from=='kasir')
      {
        $close = "window.location.replace('?mod=ant_menu_kasir&from=kasir&cmd=setting_kios');";
      }
      else
      {
        $close = "window.location.replace('?mod=ant_menu&cmd=setting_kios');";
      }
      
      $sql = "DELETE FROM ant_kios WHERE akid = ".intval($akid);
      $ok = $base->dbQuery($sql);
    }
    
    if($ok)
    {
      die("<script>alert('$aksi Berhasil'); $close</script>");
    }
    else
    {
      die("<script>alert('$aksi Gagal'); $close</script>");
    }
  }
  
  function sub_tombolea($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_setting_tombol_ea.html');
    $atid = $this->get_var('atid');
    $from = $this->get_var('from');

    if($atid!=="")
    {
      $act = '2';
      $sql = "SELECT * FROM ant_tombol WHERE atid = ".intval($atid);
      $rs = $base->dbQuery($sql);
      $akid      = $rs->fields['akid'];
      $atname = $rs->fields['atname'];
      $kode   = $rs->fields['kode'];
      $warna  = $rs->fields['warna'];
      $loket  = $rs->fields['loket'];
      $sub_atname  = nl2br($rs->fields['sub_atname']);
    }
    else
    {
      $act    = '1';
      $akid     = '';
      $atname = '';
      $kode   = '';
      $warna  = '';
      $sub_atname  = '';
      $loket  = '';
    }

    $addsql = $from == 'kasir' ? " WHERE is_kasir = 't'" : " WHERE is_kasir = 'f'";
    $sqlkios = "SELECT akname, akid FROM ant_kios $addsql ORDER BY akname";
    $rskios  = $base->dbquery($sqlkios);
    $cbkios  = $rskios->getMenu2('akid',$akid,true,false,0,'id="akid"');

    $tpl->assign(array(
    'atid'   => $atid,
    'CBKIOS'    => $cbkios,
    'atname' => $atname,
    'act'  => $act,
    'kode'   => $kode,
    'warna'  => $warna,
    'sub_atname'   => $sub_atname,
    'loket'   => $loket,
    'VFROM' => $from,
    ));
    $this->tpl = $tpl;
  }
  
  function sub_tombolact($base)/*{{{*/
  {
    $atid = $this->get_var('atid');
    $akid   = $this->get_var('akid');
    $atname = $this->get_var('atname');
    $kode   = $this->get_var('kode');
    $warna  = $this->get_var('warna');
    $sub_atname  = $this->get_var('sub_atname');
    $act    = $this->get_var('act');
    $from   = $this->get_var('from');
    $loket   = $this->get_var('loket');

    $is_kasir = ($from=='kasir') ? 't' : 'f';
      
    $userid = $_SESSION['userdata']->pid;
    if($act==1)
    {
      $aksi = "Tambah";
      $close = "window.close();window.opener.location.reload();";
      $atid = $base->dbGetOne("SELECT COALESCE(MAX(atid), 0)+1 FROM ant_tombol");
      $sql = "INSERT INTO ant_tombol(atid,atname,kode,create_id,create_time,warna,sub_atname,is_kasir,akid,loket)
              VALUES ($atid, '".$atname."','".$kode."',$userid,now(),'".$warna."', '$sub_atname','".$is_kasir."',".$akid.",'".$loket."')";
      $ok = $base->dbQuery($sql);
    }
    else if($act==2)
    {
      $aksi = "Edit";
      $close = "window.close();window.opener.location.reload();";
      $sql = "UPDATE ant_tombol
          SET akid = $akid,
            atname = '$atname',
            kode = '$kode',
            warna = '$warna',
            loket = '$loket',
            sub_atname = '$sub_atname',
            modify_id = $userid,
            modify_time = NOW()
          WHERE atid = ".intval($atid);
      $ok = $base->dbQuery($sql);
    }
    else if($act==3)
    {
      $aksi = "Hapus";
      if($from=='kasir')
      {
        $close = "window.location.replace('?mod=ant_menu_kasir&from=kasir&cmd=setting_kios');";
      }
      else
      {
        $close = "window.location.replace('?mod=ant_menu&cmd=setting_kios');";
      }
      $sql = "DELETE FROM ant_tombol WHERE atid = ".intval($atid);
      $ok = $base->dbQuery($sql);
    }
    
    if($ok)
    {
      die("<script>alert('$aksi Berhasil'); $close</script>");
    }
    else
    {
      die("<script>alert('$aksi Gagal'); $close</script>");
    }
  }
  
  function sub_kiostombolea($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_setting_kiostombol_ea.html');
    $aktid = $this->get_var('aktid');
    $from = $this->get_var('from');

    if($aktid!=="")
    {
      $act = '2';
      $sql = "SELECT * FROM ant_kiostombol WHERE aktid = ".intval($aktid);
      $rs = $base->dbQuery($sql);
      $acname = $rs->fields['acname'];
      $akid = $rs->fields['akid'];
      $atid = $rs->fields['atid'];
    }
    else
    {
      $act = '1';
      $acname = '';
      $akid = '';
      $atid = '';
    }


    $addsql = " WHERE is_kasir = 'f' ";
    $addsql2 = " AND b.is_kasir = 'f' ";
    $addsql3 = " AND c.is_kasir = 'f' ";



    if($from == 'kasir')
    {
      $addsql = " WHERE is_kasir = 't'";
      $addsql2 = " AND b.is_kasir = 't'";
      $addsql3 = " AND c.is_kasir = 't'";
    }

    
    $sqlkios = "SELECT akname, akid FROM ant_kios $addsql ORDER BY akname";
    $rskios  = $base->dbquery($sqlkios);
    $cbkios  = $rskios->getMenu2('akid',$akid,true,false,0,'id="akid"');
    
    $sqltbl = "SELECT atname||'[ '||kode||' ]', atid FROM ant_tombol $addsql ORDER BY atname";
    $rstbl  = $base->dbquery($sqltbl);
    $cbtombol  = $rstbl->getMenu2('atid',$atid,true,false,0,'id="atid"');
    
    $tpl->assign(array(
    'aktid'   => $aktid,
    'acname'  => $acname,
    'CBKIOS'  => $cbkios,
    'CBTOMBOL'  => $cbtombol,
    'VFROM'   => $from,
    'act'   => $act,
    'SID'   => MYSID
    ));
    $this->tpl = $tpl;
  }
  
  function sub_kiostombolact($base)/*{{{*/
  {
    $aktid = $this->get_var('aktid');
    $atid = $this->get_var('atid');
    $akid = $this->get_var('akid');
    $acname = $this->get_var('acname');
    $act  = $this->get_var('act');
    $from = $this->get_var('from');

    $is_kasir = ($from=='kasir') ? 't' : 'f';

    $userid = $_SESSION['userdata']->pid;
    if($act==1)
    {
      $aksi = "Tambah";
      $close = "window.close();window.opener.location.reload();";
      /*
      $cek = $base->dbGetOne("SELECT count(aktid) FROM ant_kiostombol WHERE akid=$akid AND atid=$atid");
      if($cek>0)
      {
        $aksi = "Data sudah ada. Tambah";
        $ok = false;
      }
      else
      {
      */
        $aktid = $base->dbGetOne("SELECT COALESCE(MAX(aktid), 0) + 1 FROM ant_kiostombol");
        $sql = "INSERT INTO ant_kiostombol(aktid,akid,atid,create_id,create_time,acname) VALUES ($aktid, '".$akid."','".$atid."',$userid,now(),'".$acname."')";
        $ok = $base->dbQuery($sql);
      //}
    }
    else if($act==2)
    {
      $aksi = "Edit";
      $close = "window.close();window.opener.location.reload();";
      /*
      $cek = $base->dbGetOne("SELECT count(aktid) FROM ant_kiostombol WHERE akid=$akid AND atid=$atid AND aktid != ".$aktid);
      if($cek>0)
      {
        $aksi = "Data sudah ada. Tambah";
        $ok = false;
      }
      else
      {
      */
        $sql = "UPDATE ant_kiostombol SET
            akid = $akid,
            atid = $atid,
            modify_id = $userid,
            modify_time = now(),
            acname = '$acname'
            WHERE aktid = ".intval($aktid);
        $ok = $base->dbQuery($sql);
      //}
    }
    else if($act==3)
    {
      $aksi = "Hapus";
      if($from=='kasir')
      {
        $close = "window.location.replace('?mod=ant_menu_kasir&from=kasir&cmd=setting_kios');";
      }
      else
      {
        $close = "window.location.replace('?mod=ant_menu&cmd=setting_kios');";
      }
      $sql = "DELETE FROM ant_kiostombol WHERE aktid = ".intval($aktid);
      $ok = $base->dbQuery($sql);
    }
    
    if($ok)
    {
      die("<script>alert('$aksi Berhasil'); $close</script>");
    }
    else
    {
      die("<script>alert('$aksi Gagal'); $close</script>");
    }
  }
  
  function sub_print_antrian($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_antrian.html');
    $tanggal = date('d-M-Y H:i:s');
    $hasil = $this->get_var('hasil');
    $hasil = explode(':',$hasil);
    
    $sql = "SELECT kode FROM ant_tombol WHERE UPPER(atname)=UPPER('".trim($hasil[0])."')";
        $kode = $base->dbGetOne($sql);
    //die($sql);
    $tpl->assign(array(
    'ANTRIAN' => $kode.''.$hasil[1],
    'PRS' => $hasil[0],
    'JAM' => $tanggal,
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_next($base)/*{{{*/
  {
    //$base->db->debug = true;
    $konteur = $this->get_var('konteur');
    $atid    = $this->get_var('atid');
    $dtJSON = array();
    if($atid==""){
      $dtJSON[] = array('status'=>0);
      $dtJSON[] = array('next'=> 'Parsing id failed' );
      die(json_encode($dtJSON));
    }
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    $sqllok = "SELECT * FROM global_setup x 
           WHERE x.setup_name = 'antrian_awal_related' 
           FOR UPDATE";
    $rslok = $base->dbQuery($sqllok);
    
    //cek nextnya siapa
    $time = date("Y-m-d H:i:s");
    $sqlc = "SELECT kkt.akktid, kkt.atname, kkt.count, kkt.kode
        FROM ant_klik_kiostombol kkt
        WHERE kkt.atid = $atid 
          AND date(kkt.create_time) = date('".date('Y-m-d')."') 
          AND kkt.akktid NOT IN 
            (SELECT an.akktid FROM ant_next an 
             WHERE an.atid = $atid 
             AND date(an.create_time) = date('".date('Y-m-d')."') ) 
        ORDER BY kkt.count ASC ";
    $rsc = $base->dbQuery($sqlc);
    if(!$rsc->EOF){
      //update ant_klik_kiostombol untuk item(akktid) yg di next, plasmocurnya jadi true, 
      //yg satu kode dengan akktid tsb plasmocurnya jadi not true jadi  
      $sqlu1 = "UPDATE ant_klik_kiostombol SET 
            plasmocur='f'
            WHERE akktid = ( select akktid from ant_klik_kiostombol where plasmocur='t' AND atid=$atid AND kode='".$rsc->fields['kode']."')";
      $ok = $base->dbQuery($sqlu1);
      if ($ok) {
        $sqlu2 = "UPDATE ant_klik_kiostombol SET 
            plasmocur='t'
            WHERE akktid=".$rsc->fields['akktid']." AND atid=$atid AND kode='".$rsc->fields['kode']."'";
        $ok = $base->dbQuery($sqlu2);
      }

      $record['akktid']   = $rsc->fields['akktid'];
      $record['konteur']  = $konteur;
      $record['atid']   = $atid;
      $record['atname']   = $rsc->fields['atname'];
      $record['count']  = $rsc->fields['count'];
      $record['create_time']  = $time;
      $record['create_id']  = $_SESSION['userdata']->pid;
      
      $sql = "SELECT * FROM ant_next WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);
      if($sql!='')
      {
        $ok  = $base->dbquery($sql);
      }
      if($base->db->debug)
      {
        $base->db->rollbackTrans();
        die("DEBUG");
      }
      if($ok)
      {
        $base->db->commitTrans();
        
        $kodenya = $base->dbGetOne("SELECT kode FROM ant_tombol WHERE atid = $atid");
        
        $dtJSON[] = array('status'=>1);
        //$dtJSON[] = array('next'=> $rsc->fields['atname'].' : '.$rsc->fields['count'] );
        $dtJSON[] = array(
        'next'  => $rsc->fields['count'],
        'loket' => $konteur,
        'kode'  => $kodenya,
        );
      }
      else 
      {
        $base->db->rollbackTrans();
        $dtJSON[] = array('status'=>0);
        $dtJSON[] = array('next'=> 'Insert gagal' );
      }
    }else{
      $dtJSON[] = array('status'=>0);
      $dtJSON[] = array('next'=> 'Tidak ada pasien' );
    }
    die(json_encode($dtJSON));
  }/*}}}*/
  
  function sub_act_ulangi($base)/*{{{*/
  {
    $konteur = $this->get_var('konteur');
    $atid    = $this->get_var('atid');
    $dtJSON = array();
    if($atid==""){
      $dtJSON[] = array('status'=>0);
      $dtJSON[] = array('next'=> 'Parsing id failed' );
      die(json_encode($dtJSON));
    }
    //$base->db->debug = true;
    //cek max next siapa
    $time = date("Y-m-d");
    $usernya = $_SESSION['userdata']->pid;
    if($usernya=='') 
      $userid = 'AND an.create_id IS NULL ';
    else
      $userid = 'AND an.create_id = '.$usernya;
      
    $sqlc = "SELECT * FROM ant_next an 
         WHERE date(an.create_time) = date('$time') 
           AND an.atid = $atid 
           
           AND an.konteur = $konteur
         ORDER BY an.anid DESC LIMIT 1";
    $rsc = $base->dbQuery($sqlc);
    if(!$rsc->EOF){
      $dtJSON[] = array('status'=>1);
      $kodenya = $base->dbGetOne("SELECT kode FROM ant_tombol WHERE atid = $atid");
      $dtJSON[] = array(
      'next'=> $rsc->fields['count'],
      'loket'=> $konteur,
      'kode'  => $kodenya,
      );
    }else{
      $dtJSON[] = array('status'=>0);
      $dtJSON[] = array('next'=> 'Tidak ada pasien' );
    }
    die(json_encode($dtJSON));
  }/*}}}*/
  
  function sub_ant_plasma($base)/*{{{*/
  {
    // $tpl = $base->_get_tpl('ant_setting_plasma.html');
    $tpl = $base->_get_tpl('ant_setting_plasma_new.html');
    $tpl->defineDynamicBlock(array('row','row_blink','row_call','row_call2'));
    $from = $this->get_var("from");
    if($from=='kasir')
    {
      $akid = $this->get_var("akid",1);
    }
    else
    {
      $akid = $this->get_var("akid",2);
    }
  
    $runtext = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_runtext' ");
        $piklan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_iklan' ");
        $pvideo = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_video' ");
        $vidlink = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE tipe = 4 AND show is true");
        $tpl->assign(array(
      'akid'      => $akid,
      'VRTEXT'    => $runtext,//'Running Text Rumah Sakit Dr Cipto Mangunkusumo',
      'VADS'      => $piklan,//'file_antrian/iklan/iklan.gif',
      'VVIDEO'    => $pvideo,//'file_antrian/video/video.mp4',
      'VIDEO'   => $vidlink,
      'VFROM'   => $from,
      'nama_plasma' => $from == 'kasir' ? 'PLASMA KASIR' : 'PLASMA PENDAFTARAN',
    ));
    $now  = date('Y-m-d');

    $addsql1 = " AND k.is_kasir = 'f'";
    $addsql2 = " AND t.is_kasir = 'f'";

    if($from=='kasir')
    {
      $addsql1 = " AND k.is_kasir = 't'";
      $addsql2 = " AND t.is_kasir = 't'";
    }

    $sql = "SELECT kt.aktid, t.atname, 
             akk.noantrian, akk.plasmoid,kt.acname
          FROM ant_kiostombol kt 
          INNER JOIN ant_kios k ON (kt.akid=k.akid $addsql1) 
          INNER JOIN ant_tombol t ON (kt.atid=t.atid $addsql2) 
          LEFT JOIN (SELECT (y.kode||' '||y.count) as noantrian , y.akid, y.aktid 
                  ,y.plasmoid
                 FROM ant_klik_kiostombol y 
                 WHERE date(y.create_time) = date('".date('d-m-Y')."') 
                  AND y.plasmocur = true  
                  AND y.isshow_antrian = 't'
                  AND y.clicked = 'f'
                 ) akk ON (akk.akid = k.akid AND akk.aktid = kt.aktid)
          WHERE kt.akid = $akid 
          ORDER BY t.atid";
  //   echo("<pre>$sql</pre>");
    $rs = $base->dbQuery($sql);
    $no = 1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
      'no'    => $no,
      'aktid'   => $rs->fields['aktid'],
      'atname'  => ucwords(strtolower($rs->fields['acname'])),
      'vno'   => $rs->fields['kode'].$rs->fields['jml'],
      'vantrian'  => ($rs->fields['konteur']=='')? "" : "Ke Loket ".$rs->fields['konteur'] ,
      'vno_antrian'  => ($rs->fields['noantrian']=='')? "" : $rs->fields['noantrian'],
      ));
      
      $tpl->assignDynamic('row_blink', array(
      'no'   => $no,
      ));
      
      $tpl->assignDynamic('row_call', array(
      'no'   => $no,
      ));
      
      $tpl->assignDynamic('row_call2', array(
      'no'   => $no,
      ));
      
      $no++;
      $tpl->parseConcatDynamic('row');
      $tpl->parseConcatDynamic('row_blink');
      $tpl->parseConcatDynamic('row_call');
      $tpl->parseConcatDynamic('row_call2');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_cek_daftarbaru2($base)/*{{{*/
  {
    // $base->db->debug=true;
    $from = $this->get_var('from');
    if($from == 'kasir')
    {
      $akid = $this->get_var('akid',1);
    }
    else
    {
      $akid = $this->get_var('akid',2);
    }

    $dtJSON[] = array('status'=>'1');

    if ($from == 'kasir') {
      $addsql = " WHERE atid IN (SELECT atid FROM ant_tombol WHERE is_kasir = 't')";
    }else{
      $addsql = " WHERE atid IN (SELECT atid FROM ant_tombol WHERE is_kasir = 'f')";
    }

    $rs = $base->dbQuery("SELECT * FROM list_call_antrian ".$addsql."ORDER BY lcaid LIMIT 1 ");

    $dtJSON[] = array(
      'lcaid'   => $rs->fields['lcaid'],
      'kode'   => $rs->fields['kode_ant'],
      'nilai'   => $rs->fields['nilai'],
      'akktid'   => $rs->fields['akktid'],
      'loket' => $rs->fields['atid'] == '' ? '' : $base->dbGetOne("SELECT loket FROM ant_tombol WHERE atid = ".$rs->fields['atid']),
      );
    die(json_encode($dtJSON));
  }/*}}}*/

  function sub_delete_list_call($base)
  {
    $lcaid = $this->get_var("lcaid");
    $delete = $base->dbQuery("DELETE FROM list_call_antrian WHERE lcaid = ".$lcaid);
  }
  
  function sub_cek_daftarbaru($base)/*{{{*/
  {
    $from = $this->get_var('from');
    if($from == 'kasir')
    {
      $akid = $this->get_var('akid',1);
    }
    else
    {
      $akid = $this->get_var('akid',2);
    }

    $dtJSON[] = array('status'=>'1');


    $addsql1 = " AND k.is_kasir = 'f'";
    $addsql2 = " AND t.is_kasir = 'f'";

    if($from=='kasir')
    {
      $addsql1 = " AND k.is_kasir = 't'";
      $addsql2 = " AND t.is_kasir = 't'";
    }

    $sql = "SELECT kt.aktid, t.atname, 
             akk.noantrian, akk.plasmoid,
             kt.atid, akk.clicked, akk.akktid, akk.kode, akk.count,substring(kt.acname from 6 for 2) as no_loket
        FROM ant_kiostombol kt 
          INNER JOIN ant_kios k ON (kt.akid=k.akid $addsql1) 
          INNER JOIN ant_tombol t ON (kt.atid=t.atid $addsql2) 
          LEFT JOIN (SELECT (y.kode||' '||y.count) as noantrian , y.akid, y.aktid 
                  ,y.plasmoid, y.clicked, y.akktid,y.kode,y.count
                 FROM ant_klik_kiostombol y 
                 WHERE date(y.create_time) = date('".date('d-m-Y')."') 
                  AND y.plasmocur = true  
                  AND y.isshow_antrian = 't'
                 ) akk ON (akk.akid = k.akid AND akk.aktid = kt.aktid)
        WHERE kt.akid = $akid 
        ORDER BY t.atid";
    $rs  = $base->dbQuery($sql);
    $i = 1;
    while(!$rs->EOF)
    {
      $count = $rs->fields['noantrian'];
      //if ($count != '' )
        // $count .= "<span style='font-size:0.5em;display:block;'>loket ".$rs->fields['plasmoid']."</span>";
        
      $dtJSON[] = array(
      'count'   => $count,
      'kode'   => $rs->fields['kode'],
      'nilai'   => $rs->fields['count'],
      'akktid'   => $rs->fields['akktid'],
      'clicked'   => $rs->fields['clicked'],
    //  'loket'   => $rs->fields['plasmoid'],
      'loket' => trim($rs->fields['no_loket']),//($rs->fields['plasmoid']=="" || $rs->fields['plasmoid']==0 || $rs->fields["plasmoid"]=='null' || $rs->fields['plasmoid']==null )? $rs->fields['atid'] : $rs->fields['plasmoid'],
      'konteur' => ($rs->fields['konteur']=='')? "" : "Ke Loket ".$rs->fields['konteur'] ,
      );
      $i++;
      $rs->movenext();
    }
    die(json_encode($dtJSON));
  }/*}}}*/
  
  function sub_ant_plasma_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_plasma_x.html');
    $tpl->defineDynamicBlock(array('row','row_blink','row_call','row_call2'));
    $akid = $this->get_var("akid",1);
    $runtext = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_runtext' ");
        $piklan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_iklan' ");
        $pvideo = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_video' ");
        $tpl->assign(array(
    'akid'      => $akid,
        'VRTEXT'    => $runtext,//'Running Text Rumah Sakit Dr Cipto Mangunkusumo',
        'VADS'      => $piklan,//'file_antrian/iklan/iklan.gif',
        'VVIDEO'    => $pvideo,//'file_antrian/video/video.mp4',
    ));
    $now  = date('Y-m-d');
    $sql = "SELECT kt.aktid, z.jml, t.atname, z.kode,
               (SELECT xx.konteur 
              FROM ant_next xx 
              INNER JOIN ant_klik_kiostombol yy ON (xx.akktid=yy.akktid) 
              WHERE date(xx.create_time) BETWEEN date('$now') AND date('$now')
                AND xx.count = z.jml
                AND yy.akid = z.akid
                AND yy.aktid = z.aktid
               ) as konteur
          FROM ant_kiostombol kt 
          INNER JOIN ant_kios k ON (kt.akid=k.akid) 
          INNER JOIN ant_tombol t ON (kt.atid=t.atid)
          LEFT JOIN 
             (SELECT y.akid, y.aktid,y.kode, MAX(x.count) as jml
              FROM ant_next x 
              INNER JOIN ant_klik_kiostombol y ON (x.akktid=y.akktid) 
              WHERE date(x.create_time) BETWEEN date('$now') AND date('$now') 
              AND y.akid = $akid
              GROUP BY y.akid,y.aktid,y.kode) z ON (z.aktid = kt.aktid) 
          WHERE kt.akid = $akid 
          ORDER BY t.atid";
          
    $rs = $base->dbQuery($sql);
    $no = 1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
      'no'    => $no,
      'aktid'   => $rs->fields['aktid'],
      'atname'  => ucwords(strtolower($rs->fields['atname'])),
      'vno'   => $rs->fields['kode'].$rs->fields['jml'],
      'vantrian'  => ($rs->fields['konteur']=='')? "" : "Ke Loket ".$rs->fields['konteur'] ,
      'vno_antrian'  => ($rs->fields['jml']=='')? '&nbsp;' : $rs->fields['kode'].' '.$rs->fields['jml'],
      ));
      
      $tpl->assignDynamic('row_blink', array(
      'no'   => $no,
      ));
      
      $tpl->assignDynamic('row_call', array(
      'no'   => $no,
      ));
      
      $tpl->assignDynamic('row_call2', array(
      'no'   => $no,
      ));
      
      $no++;
      $tpl->parseConcatDynamic('row');
      $tpl->parseConcatDynamic('row_blink');
      $tpl->parseConcatDynamic('row_call');
      $tpl->parseConcatDynamic('row_call2');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_cek_call_pasien($base)/*{{{*/
  {
    $old_ant_next = intval($_SESSION['auto_refresh']['ant_next']);
    
    $akid = $this->get_var('akid',1);
    $now  = date('Y-m-d');
    $sqlant_next = "SELECT count(x.anid) 
            FROM ant_next x 
            INNER JOIN ant_klik_kiostombol y ON (x.akktid=y.akktid) 
            WHERE date(x.create_time) BETWEEN date('$now') AND date('$now') 
              AND y.akid = ".$akid; 
    $ant_next    = intval($base->dbGetOne($sqlant_next));
    
    $dtJSON = array();
    if($ant_next==$old_ant_next)
    {
      $dtJSON[] = array('status'=>'0');
    }
    elseif($ant_next!=$old_ant_next)
    {
      $dtJSON[] = array('status'=>'1');
      
      $sql = "SELECT kt.aktid, z.jml, z.kode, 
               (SELECT xx.konteur 
              FROM ant_next xx 
              INNER JOIN ant_klik_kiostombol yy ON (xx.akktid=yy.akktid) 
              WHERE date(xx.create_time) BETWEEN date('$now') AND date('$now')
                AND xx.count = z.jml
                AND yy.akid = z.akid
                AND yy.aktid = z.aktid
               ) as konteur
          FROM ant_kiostombol kt 
          INNER JOIN ant_kios k ON (kt.akid=k.akid) 
          INNER JOIN ant_tombol t ON (kt.atid=t.atid)
          LEFT JOIN 
             (SELECT y.akid, y.aktid, y.kode, MAX(x.count) as jml
              FROM ant_next x 
              INNER JOIN ant_klik_kiostombol y ON (x.akktid=y.akktid) 
              WHERE date(x.create_time) BETWEEN date('$now') AND date('$now') 
              AND y.akid = $akid
              GROUP BY y.akid,y.aktid,y.kode) z ON (z.aktid = kt.aktid) 
          WHERE kt.akid = $akid 
          ORDER BY t.atid";
      $rs  = $base->dbQuery($sql);
      $i = 1;
      while(!$rs->EOF)
      {
        $dtJSON[] = array(
        'count'   => $rs->fields['jml'],
        'kode'   => $rs->fields['kode'],
        'konteur' => ($rs->fields['konteur']=='')? "" : "Ke Loket ".$rs->fields['konteur'] ,
        );
        $i++;
        $rs->movenext();
      }
    }
    $_SESSION['auto_refresh']['ant_next'] = $ant_next;
    die(json_encode($dtJSON));
  }/*}}}*/
  
  function sub_setting_plasma($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_setting_pheader.html');
    $from = $this->get_var('from');


    $addsql = " WHERE is_kasir = 'f'";

    if($from=='kasir')
    {
      $addsql = " WHERE is_kasir = 't' ";
    }

    $atid = $this->get_var('atid');
    $sql = "(SELECT 'ALL',-1) UNION ALL 
        (SELECT atname,atid FROM ant_tombol $addsql ORDER BY atname)";
    $rstombol  = $base->dbquery($sql);
    
    $plasmoid = $this->get_var('plasmoid');
    $sql = "(SELECT 0, 0) UNION ALL 
        (SELECT 1, 1) UNION ALL 
        (SELECT 2, 2) UNION ALL 
        (SELECT 3, 3) UNION ALL 
        (SELECT 4, 4) UNION ALL 
        (SELECT 5, 5)";
    $rsloket  = $base->dbquery($sql);
    
    $tpl->assign(array(
    'CBTOMBOL' => $rstombol->getMenu2('atid',$atid,false,false,0,'id="atid" style="width:100%" onChange="changeLoket(this,\'plasmoid\');" '),
    'CBLOKET'  => $rsloket->getMenu2('plasmoid',$plasmoid,false,false,0,'id="plasmoid"'),
    'VFROM'   => $from,
    ));
    
    //jika sudah klik pilih tampilkan menu plasma usernya
    if($this->get_var('btnpilih')!='')
    {
      $pu = $this->_plasmauser_view($base);
      $tpl->assign('PLASMAUSER', $pu->parsedPage());
    }
    else
    {
      $tpl->assign('PLASMAUSER', '');
    }
    $this->tpl = $tpl;
  }
  
  function _plasmauser_view($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_setting_pview.html');
    $tpl->defineDynamicBlock(array('row','rowx'));
    $plasmoid = $this->get_var('plasmoid');
    $atid = $this->get_var('atid');
    $from = $this->get_var('from');

    $addsql = "";
    if($atid!=-1) $addsql .= " AND atid = $atid ";
    $addsql .= ($from=='kasir') ? " AND is_kasir = 't'" : " AND is_kasir = 'f'";

    $sql = "SELECT * FROM ant_tombol WHERE 1=1 $addsql ORDER BY atid";
    $rs = $base->dbQuery($sql);
    if($rs->EOF)
    {
      $tpl->assign('row','');
      $tpl->assign('rowx','');
    }
    else
    {
      $no = 1;
      while(!$rs->EOF)
      {
          $sqlx = $this->_query_current_daftar($base, $rs->fields['atid'],$plasmoid);
        $curr = $base->dbQuery($sqlx);
        if($curr->EOF){ 
          $vcr = "0";
          $vdis_snr = 'none';
          $vcurrcount = 0;
        }else{ 
          $vcr = $curr->fields['kode'].$curr->fields['count'];
          $vdis_snr = '';
          $vcurrcount = $curr->fields['count'];
        }
        $tpl->assignDynamic('row', array(
        'VNO'   => $no,
        'NM_TOMBOL' => 'Pasien '.$rs->fields['atname'],
        'VKODE'   => $rs->fields['kode'],
        'atid'    => $rs->fields['atid'],
        'akktid' => $curr->fields['akktid'],
        'SID'   => MYSID,
        'VCNR'    => $vcr, 
        'vdis_snr'  => $vdis_snr,
        'warna'   => $rs->fields['warna'],
        'VCOUNT'  => $vcurrcount,
        ));
        $tpl->parseConcatDynamic('row');
        
        $tpl->assignDynamic('rowx', array(
        'atid'    => $rs->fields['atid'],
        ));
        $tpl->parseConcatDynamic('rowx');
        
        $no++;
        $rs->moveNext();
      }
    }
    switch ($plasmoid) {
    case 1: $tplasmo = "satu"; break;
    case 2: $tplasmo = "dua"; break;
    case 3: $tplasmo = "tiga"; break;
    case 4: $tplasmo = "empat"; break;
    case 5: $tplasmo = "lima"; break;
    }
    $tpl->assign(array(
    'atid' => $atid,
    'SID'  => MYSID,
    'lokplas' => $plasmoid,
    'tplasmo' => $tplasmo,
    'VFROM'=> $from,
    'TITLE' =>($from=='kasir') ? 'KASIR' : 'PENDAFTARAN',
    ));
    return $tpl;
  }

  function sub_list_call($base)
  {
    $tpl = $base->_get_tpl('list_call.html'); 
    $tpl->defineDynamicBlock(array('row','rowx','antrian'));
    $rs_ant = $base->dbQuery("SELECT * FROM list_call_antrian ORDER BY lcaid");
    if($rs_ant->EOF)
    {
      $tpl->assign('antrian','<tr><td align="center">DATA KOSONG</td></tr>');
    }else{
      while(!$rs_ant->EOF){
        $tpl->assignDynamic('antrian', array(
        'ANT'   => $rs_ant->fields['kode_ant']."".$rs_ant->fields['nilai'],
        ));
        $tpl->parseConcatDynamic('antrian');
        $rs_ant->moveNext();
      }
    }
    $this->tpl = $tpl;
  }

  function sub_reset_antrian($base)
  {
    $delete = $base->dbQuery("DELETE FROM list_call_antrian");
  }

  function sub_finish_antrian($base)
  {
    $akktid = $this->get_var('akktid');
    $update = $base->dbQuery("UPDATE ant_klik_kiostombol SET is_finish = 't' WHERE akktid = ".$akktid);
  }
  
  function _query_current_daftar($base, $atid, $plasmoid)/*{{{*/
  {
    $sql = "SELECT *  
        FROM ant_klik_kiostombol a
        WHERE date(a.create_time) = date('".date('d-m-Y')."') 
        AND a.plasmocur = true 
        AND a.atid = $atid 
                AND isshow_antrian = 't' 
        AND ( a.plasmoid IS NULL OR a.plasmoid = $plasmoid ) ";
    return $sql;
  }
  
  function sub_plasmauser_reslist($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ant_setting_reslist.html');
    $tpl->defineDynamicBlock(array('row'));
    $atid = $this->get_var('atid');
    $plasmoid = $this->get_var('plasmoid',1);
    $from = $this->get_var('from');
    $vcr  = "300";

    $boolean_kasir = ($from=='kasir') ? 't' : 'f';

    $sql_loket = "SELECT * FROM ant_kiostombol WHERE akid IN (SELECT akid FROM ant_kios WHERE is_kasir = '".$boolean_kasir."')";
    $rs_loket  = $base->dbquery($sql_loket);


    $header_loket = "";
    $data_loket = array();
    if(!$rs_loket->EOF)
    {
      while(!$rs_loket->EOF)
      {
        $data_loket[$rs_loket->fields['aktid']] = $rs_loket->fields['atid'];
        $header_loket .= "<td style='border-left:1px solid #FFFFFF' width='5%'>".$rs_loket->fields['acname']."</td>";
        $rs_loket->moveNext();
      }
    }

    $tpl->assign(array(
    'atid'      => $atid,
    'header_loket'=> $header_loket,
    'data_loket'  => $data_loket,
    'plasmoid'  => $plasmoid,
    'SID'   => MYSID,
    'rnr_limit' => $vcr,
    'VFROM'=> $from,
    ));
    
    if($atid!=-1) $addsql .= " AND a.atid = $atid ";
    $addsql .= ($from=='kasir') ? " AND a.is_kasir = 't'" : " AND a.is_kasir ='f'";

    $sqlx = "SELECT a.*, b.jml FROM ant_tombol a 
        LEFT JOIN 
        (SELECT count(aktid) as jml, atid FROM ant_klik_kiostombol 
        WHERE date(create_time) = date('".date('d-m-Y')."') 
        AND isshow_antrian = 't' 
        GROUP BY atid) b ON a.atid = b.atid
        WHERE 1=1 $addsql ORDER BY atid";
    $rsx = $base->dbQuery($sqlx); 
    $no = 1;
    while(!$rsx->EOF)
    {
      $tpl->assignDynamic('row', array(
      'VNO'   => $no,
      'NMTOMBOL'  => $rsx->fields['atname'],
      'JML'   => intval($rsx->fields['jml']),
      'atid'    => $rsx->fields['atid'],
      ));
      $tpl->parseConcatDynamic('row');
      $no++;
      $rsx->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_change_loket($base)/*{{{*/
  {

    $akktid = $this->get_var('akktid');
    $aktid  = $this->get_var('aktid');
    $atid  = $this->get_var('atid');

    $urutan = $base->dbGetOne("SELECT count FROM ant_klik_kiostombol  WHERE akktid = ".$akktid);
    $kode = $base->dbGetOne("SELECT kode FROM ant_klik_kiostombol  WHERE akktid = ".$akktid);
    $tampungan = $base->dbQuery("INSERT INTO list_loket (atid,urutan,kode,akktid) VALUES ($atid,$urutan,'".$kode."',$akktid)");

    $ok = $base->dbquery("UPDATE ant_klik_kiostombol SET aktid = '".$aktid."',atid = '".$atid."' WHERE akktid = '".$akktid."'");
    // $ok = $base->dbquery("UPDATE ant_klik_kiostombol SET atid = '".$atid."' WHERE akktid = '".$akktid."'");

  }/*}}}*/
  
  function sub_listantri($base)/*{{{*/
  {
    $atid = $this->get_var('atid');
    $awal = $this->get_var('awal');
    $plasmoid = $this->get_var('plasmoid');
    $from = $this->get_var('from');
    $is_finish = $this->get_var('is_finish','');
    $addsql = "";

    $boolean_kasir = ($from=='kasir') ? 't' : 'f';

    $sql_loket = "SELECT * FROM ant_kiostombol WHERE akid IN (SELECT akid FROM ant_kios WHERE is_kasir = '".$boolean_kasir."')";
    $rs_loket  = $base->dbquery($sql_loket);


    $header_loket = "";
    $data_loket = array();
    if(!$rs_loket->EOF)
    {
      while(!$rs_loket->EOF)
      {
        $data_loket[$rs_loket->fields['aktid']] = $rs_loket->fields['atid'];
        
        $rs_loket->moveNext();
      }
    }


    if($atid!=-1) $addsql .= " AND a.atid = $atid ";
    

    $addsql1 = ($from=='kasir') ? " AND b.is_kasir = 't' " : " AND b.is_kasir = 'f' ";

    if ($is_finish=='t'){
      $addsql2 = "AND a.is_finish = '".$is_finish."'";
    }elseif ($is_finish=='f') {
      $addsql2 = "AND (a.is_finish = 'f' OR a.is_finish is null) ";
    }else{
      $addsql2 = "";
    }
  
    $sql = "SELECT a.* , b.warna 
        FROM ant_klik_kiostombol a 
        INNER JOIN ant_tombol b ON (a.atid = b.atid $addsql1)
        WHERE date(a.create_time) = date('".date('d-m-Y')."') 
        AND isshow_antrian = 't' $addsql $addsql2
        ORDER BY a.create_time DESC";
    $rs  = $base->dbquery($sql);
    $no = 1;
    $beda = false;
    $jml = array();
    while(!$rs->EOF)
    {
      $checked = "";

      foreach ($data_loket as $key => $value) {
        if($key == $rs->fields['aktid'])
        {
          $checked = "checked_".$rs->fields['aktid'];
        }
      }


      $dtJSON[$no] = array(
      'vnoantrian' => $rs->fields['kode'].$rs->fields['count'],
      'status'   => $rs->fields['status_panggil'],
      'create_time'=> $rs->fields['create_time'],
      'plasmocur'  => $rs->fields['plasmocur'],
      'count_array'=> $data_loket,
      'checked_array'  => $checked,
      
  //    'plasmoid'   => ($rs->fields['plasmoid']=="" || $rs->fields['plasmoid']==0 || $rs->fields["plasmoid"]=='null' || $rs->fields['plasmoid']==null )? $rs->fields['atid'] : $rs->fields['plasmoid'],
      'plasmoid'  => $rs->fields['atname'],
      'akktid'  => $rs->fields['akktid'],
      'warna'      => ($rs->fields['plasmocur']=='t')? $rs->fields['warna'] : '',
      'is_done' => $rs->fields['clicked'] == 't' || $rs->fields['status_panggil'] == 4 ? 1 : 0,
      'is_finish'  => $rs->fields['is_finish'],
      );
      if($_SESSION['user_daftar'][$no]!=$dtJSON[$no]){
        $beda = true;
      }
      $jml[$rs->fields['atid']] += 1;
      $no++;
      $rs->moveNext();
    }
    if(($beda == true)||($awal==0)){
      $sql = "SELECT a.* FROM ant_tombol a 
          WHERE 1=1 $addsql ORDER BY atname";
      $rs = $base->dbQuery($sql);
      $not = 0;
      while(!$rs->EOF)
      {
        $dtJSON['jml'.$rs->fields['atid']] = $jml[$rs->fields['atid']];
        $rs->moveNext();
        $not++;
      }
      $dtJSON[0] = array(
      'status'  =>'1',
      'no'    => $no,
      'not'   => $not,
      );
    }else{
      $dtJSON = '';
      $dtJSON[0] = array(
      'status'  =>'0',
      );
    }
    $_SESSION['user_farmasi_list_resep'] = $dtJSON;
    die(json_encode($dtJSON));
  }
  
  function sub_cekdaftar($base)/*{{{*/
  {
    // $base->db->debug=true;
    $curr  = @intval($this->get_var('curr'));
    $atid = $this->get_var('atid');
    $akktid = $this->get_var('akktid');
    $type  = $this->get_var('type'); // next, before, panggil
    $jumpno  = $this->get_var('jumpno');

    $vnoawal = 0;
    $add_jenis = " AND a.atid = $atid ";
    //add extra tambahan wejangan pa luki, ktnya kalo di transaksi udah ada nilai plasmoid nya gak bisa ditake over ama plasma lain
    //intinya cman bisa ngakses yg null atau yg plasmanya sendiri
    //6-8-2012
    $plasma = $this->get_var('plasma');
    $add_jenis .= " AND ( a.plasmoid IS NULL OR a.plasmoid = $plasma ) ";
    
    // if($type=='next'){
    //   $sql = "SELECT a.* , b.warna 
    //       FROM ant_klik_kiostombol a 
    //       INNER JOIN ant_tombol b ON a.atid = b.atid 
    //       WHERE a.count > $curr 
    //         AND date(a.create_time) = date('".date('d-m-Y')."') 
    //                   -- tambahan pas bayar baru muncul
    //                   AND a.isshow_antrian = 't' 
    //         $add_jenis 
    //       ORDER BY a.kode,a.akktid,a.count ASC 
    //       LIMIT 1"; 
    // }else if($type=='before'){
    //   $sql = "SELECT a.* , b.warna 
    //       FROM ant_klik_kiostombol a 
    //       INNER JOIN ant_tombol b ON a.atid = b.atid 
    //       WHERE a.count < $curr 
    //         AND date(a.create_time) = date('".date('d-m-Y')."') 
    //                   -- tambahan pas bayar baru muncul
    //                   AND a.isshow_antrian = 't' 
    //         $add_jenis 
    //       ORDER BY a.count DESC 
    //       LIMIT 1";
    // }else if($type=='first'){
    //   //ini no antriannya ASC limit satu dah dapet first
    //   $sql = "SELECT a.* , b.warna 
    //       FROM ant_klik_kiostombol a 
    //       INNER JOIN ant_tombol b ON a.atid = b.atid 
    //       WHERE date(a.create_time) = date('".date('d-m-Y')."') 
    //         -- tambahan pas bayar baru muncul
    //                   AND a.isshow_antrian = 't' 
    //         $add_jenis 
    //       ORDER BY a.count ASC 
    //       LIMIT 1";
    // }else if($type=='last'){
    //   //ini no antriannya DESC limit satu dah dapet last
    //   $sql = "SELECT a.* , b.warna 
    //       FROM ant_klik_kiostombol a 
    //       INNER JOIN ant_tombol b ON a.atid = b.atid 
    //       WHERE date(a.create_time) = date('".date('d-m-Y')."') 
    //         -- tambahan pas bayar baru muncul
    //                   AND a.isshow_antrian = 't' 
    //         $add_jenis 
    //       ORDER BY a.count DESC 
    //       LIMIT 1";
    // }else if($type=='jump'){
    //   $jumpno  = $this->get_var('jumpno');
    //   $sql = "SELECT a.* , b.warna 
    //       FROM ant_klik_kiostombol a 
    //       INNER JOIN ant_tombol b ON a.atid = b.atid 
    //       WHERE a.count = $jumpno 
    //         AND date(a.create_time) = date('".date('d-m-Y')."') 
    //         -- tambahan pas bayar baru muncul
    //                   AND a.isshow_antrian = 't' 
    //         $add_jenis 
    //       ORDER BY a.count DESC 
    //       LIMIT 1";
    // }


    if ($akktid) {
      if($type=='next'){
        $sql = "SELECT min(a.akktid),a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE date(a.create_time) = date('".date('d-m-Y')."') 
                        -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND  a.akktid > $akktid
                        AND status_panggil  <> 4
              $add_jenis 
              GROUP BY a.akktid, b.warna 
            ORDER BY a.count ASC 
            LIMIT 1"; 
      }else if($type=='before'){
        $sql = "SELECT max(a.akktid) ,a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE date(a.create_time) = date('".date('d-m-Y')."') 
                        -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
                        AND a.akktid < $akktid
              $add_jenis 
              GROUP BY a.akktid, b.warna 
            ORDER BY a.count DESC 
            LIMIT 1";
      }else if($type=='first'){
        //ini no antriannya ASC limit satu dah dapet first
        $sql = "SELECT min(akktid) as id,a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE date(a.create_time) = date('".date('d-m-Y')."') 
              -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND a.akktid > $akktid
                        AND status_panggil  <> 4
              $add_jenis 
            ORDER BY a.count ASC 
            LIMIT 1";
      }else if($type=='last'){
        //ini no antriannya DESC limit satu dah dapet last
        $sql = "SELECT a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE date(a.create_time) = date('".date('d-m-Y')."') 
              -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
              $add_jenis 
            ORDER BY a.count DESC 
            LIMIT 1";
      }else if($type=='jump'){
        $jumpno  = $this->get_var('jumpno');
        $sql = "SELECT a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE a.count = $jumpno 
              AND date(a.create_time) = date('".date('d-m-Y')."') 
              -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
              $add_jenis 
            ORDER BY a.count DESC 
            LIMIT 1";
      }
      
    }else{
      if($type=='next'){
        $sql = "SELECT a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE a.count > $curr 
              AND date(a.create_time) = date('".date('d-m-Y')."') 
                        -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
              $add_jenis 
            ORDER BY a.count ASC 
            LIMIT 1"; 
      }else if($type=='before'){
        $sql = "SELECT a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE a.count < $curr 
              AND date(a.create_time) = date('".date('d-m-Y')."') 
                        -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
              $add_jenis 
            ORDER BY a.count DESC 
            LIMIT 1";
      }else if($type=='first'){
        //ini no antriannya ASC limit satu dah dapet first
        $sql = "SELECT min(akktid) as id,a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE date(a.create_time) = date('".date('d-m-Y')."') 
              -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
                        AND a.akktid > $akktid
              $add_jenis 
            ORDER BY a.count ASC 
            LIMIT 1";
      }else if($type=='last'){
        //ini no antriannya DESC limit satu dah dapet last
        $sql = "SELECT a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE date(a.create_time) = date('".date('d-m-Y')."') 
              -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
              $add_jenis 
            ORDER BY a.count DESC 
            LIMIT 1";
      }else if($type=='jump'){
        $jumpno  = $this->get_var('jumpno');
        $sql = "SELECT a.* , b.warna 
            FROM ant_klik_kiostombol a 
            INNER JOIN ant_tombol b ON a.atid = b.atid 
            WHERE a.count = $jumpno 
              AND date(a.create_time) = date('".date('d-m-Y')."') 
              -- tambahan pas bayar baru muncul
                        AND a.isshow_antrian = 't' 
                        AND status_panggil  <> 4
              $add_jenis 
            ORDER BY a.count DESC 
            LIMIT 1";
      }
    }

    $rs  = $base->dbquery($sql);
    if($rs->EOF){
      $dtJSON[] = array('status'=>'0');
    }else{
      $no = 1;
      while(!$rs->EOF)
      {
        $dtJSON[$no] = array(
        'vnoantrian' => $rs->fields['kode'].$rs->fields['count'],
        'count'      => $rs->fields['count'],
        'atid'     => $rs->fields['atid'],
        'aktid'    => $rs->fields['aktid'], ## add rezon
        'akktid'   => $rs->fields['akktid'], ## add rezon
        );
        $no++;
        $rs->moveNext();
      }
      $dtJSON[0] = array(
      'status'  =>'1',
      );
    }
    die(json_encode($dtJSON));
  }
  
  function sub_uppanggil($base)/*{{{*/
  {
    $curr  = @intval($this->get_var('curr')); // current antrian
    $kode  = $this->get_var('kode'); // kode antrian
    $atid = $this->get_var('atid'); // nr = nonracikan, r = racikan
    $plasma   = $this->get_var('plasma');
    $akktid   = $this->get_var('akktid');
    $aktid    = $this->get_var('aktid');

    //NEW REY
    // $kode_ant    = $this->get_var('kode_ant'); //NEW REY
    $kode_ant    = $base->dbGetOne("SELECT kode FROM ant_klik_kiostombol WHERE akktid = ".$akktid); //NEW REY
    $nilai    = $this->get_var('nilai'); //NEW REY
    $insert_tampungan = $base->dbQuery("INSERT INTO list_call_antrian (atid,kode_ant,nilai,akktid,aktid) VALUES ($atid,'".$kode_ant."',$nilai,$akktid,$aktid)");
    //NEW REY

    //update jika antrian tidak 000 //dan noresep dan regpid ada //cecked ada
    if( ($curr!=0) && ($atid!=""))
    {
      $oke = $this->_update_current($base,$kode, $curr, $atid, $plasma,$akktid,$aktid);
      if(!$oke){
        $dtJSON[] = array('status'=>'0');
      }else{
        $dtJSON[] = array('status'  =>'1');
      } 
    }else{
      $dtJSON[] = array('status'=>'0');
    } 
    die(json_encode($dtJSON));
  }

  function _update_current ($base, $kode, $curr, $atid, $plasma, $akktid, $aktid) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $oke = false;
    $now = date('d-m-Y');
    $userid = $_SESSION['userdata']->pid;

    // cek dulu kalo ternyata plasmoid nya udah disiian gak bisa
    // terkait wejangan pa luki multiplasma
    $sql = "SELECT plasmoid
        FROM ant_klik_kiostombol
        WHERE count = '$curr' AND atid = $atid AND DATE(create_time) = DATE('$now')";
    $cek = $base->dbGetOne($sql);

    if ($cek == '' || $cek == $plasma)
    {
      // update yg lain false dulu
      // jadi intinya dalam sehari dalam 1 plasma hanya boleh ada 2 plasmocur row true
      $base->db->BeginTrans();

      $aktid_db = $base->dbGetOne("SELECT aktid FROM ant_klik_kiostombol WHERE akktid = ".$akktid);

      // hari ini husus plasmanya aja
      $sql = "UPDATE ant_klik_kiostombol SET plasmocur = false WHERE aktid = $aktid_db AND DATE(create_time) = DATE('$now')";
      $ok = $base->dbQuery($sql);

      $sql = "UPDATE ant_klik_kiostombol SET clicked = 'f' WHERE clicked = 't' AND kode = '$kode' AND DATE(create_time) = DATE('$now')";
          if ($ok) $ok = $base->dbQuery($sql);

      $sql = "UPDATE ant_klik_kiostombol
          SET clicked = 't',
            waktu_panggil = NOW(),
            pid_pemanggil = $userid,
            status_panggil = 4,
            plasmocur = true,
            plasmoid = $plasma
          WHERE akktid = ".$akktid;
      if ($ok) $ok = $base->dbQuery($sql);

      if ($base->db->debug == true)
      {
        $base->db->rollBackTrans();
        die('DEBUG QUE');
      }

      if ($ok)
      {
        $base->db->CommitTrans();
        $oke = true; 
      }
      else
        $base->db->rollBackTrans();
    }

    return $oke;
  } /*}}}*/
  
  function _update_current_old ($base, $kode, $curr, $atid, $plasma, $akktid, $aktid) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $oke = false;
    $now = date('d-m-Y');
    $userid = $_SESSION['userdata']->pid;

    // cek dulu kalo ternyata plasmoid nya udah disiian gak bisa
    // terkait wejangan pa luki multiplasma
    $sql = "SELECT plasmoid
        FROM ant_klik_kiostombol
        WHERE count = '$curr' AND atid = $atid AND DATE(create_time) = DATE('$now')";
    $cek = $base->dbGetOne($sql);

    if ($cek == '' || $cek == $plasma)
    {
      // update yg lain false dulu
      // jadi intinya dalam sehari dalam 1 plasma hanya boleh ada 2 plasmocur row true
      $base->db->BeginTrans();

      // hari ini husus plasmanya aja
      $sql = "UPDATE ant_klik_kiostombol SET plasmocur = false WHERE aktid = $aktid AND DATE(create_time) = DATE('$now')";
      $ok = $base->dbQuery($sql);

      $sql = "UPDATE ant_klik_kiostombol
          SET plasmocur = true,
            plasmoid = $plasma
          WHERE count = '$curr' AND akktid = $akktid AND DATE(create_time) = DATE('$now')";
      if ($ok) $ok = $base->dbQuery($sql);

      $sql = "UPDATE ant_klik_kiostombol SET clicked = 'f' WHERE clicked = 't' AND kode = '$kode' AND DATE(create_time) = DATE('$now')";
      if ($ok) $ok = $base->dbQuery($sql);

      $sql = "UPDATE ant_klik_kiostombol
          SET clicked = 't',
            waktu_panggil = NOW(),
            pid_pemanggil = $userid,
            status_panggil = 4
          WHERE kode = '$kode' AND count = '$curr' AND DATE(create_time) = DATE('$now')";
      if ($ok) $ok = $base->dbQuery($sql);

      if ($base->db->debug == true)
      {
        $base->db->rollBackTrans();
        die('DEBUG QUE');
      }

      if ($ok)
      {
        $base->db->CommitTrans();
        $oke = true; 
      }
      else
        $base->db->rollBackTrans();
    }

    return $oke;
  } /*}}}*/

  function _update_current_ORIG($base,$kode, $curr, $atid, $plasma)/*{{{*/
  {
    $oke = false;
    //cek dulu kalo ternyata plasmoid nya udah disiian gak bisa
    //terkait wejangan pa luki multiplasma
    $cek = $base->dbGetOne("SELECT plasmoid FROM ant_klik_kiostombol WHERE count = '".$curr."' 
        AND atid = ".$atid." AND date(create_time) = date('".date('d-m-Y')."') ");
    if(($cek=='')||($cek==$plasma))
    {
      //update yg lain false dulu untuk jeninsya nonracikan dan racikan
      //jadi intinya dalam sehari dalam 1 plasma hanya boleh ada 2 plasmocur row true
      $base->db->begintrans();
      
      $ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET plasmocur = false
                  WHERE atid = $atid  
                  -- hari ini
                  AND date(create_time) = date('".date('d-m-Y')."') 
                  -- husus plasmanya aja");
      $ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET 
                  plasmocur = true, 
                  plasmoid = $plasma 
                  WHERE count = '".$curr."' 
                AND atid = ".$atid." AND date(create_time) = date('".date('d-m-Y')."') ");

      $ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET clicked='f' WHERE clicked='t'");
      $ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET clicked='t' WHERE kode='$kode' AND count = '".$curr."' 
                AND date(create_time) = date('".date('d-m-Y')."') ");
      
      if ($ok){
        $base->db->commitTrans();
        $oke = true; 
      }else{
        $base->db->rollBackTrans();
      }
    }
    return $oke;
  }
  
  function sub_reset_clicked($base){
    //$base->db->debug=true;
    $akktid = $this->get_var('akktid');
    $ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET clicked='f' WHERE akktid=$akktid");
    
    if ($base->db->debug==true){
      $base->db->rollBackTrans();
      die('debug');
    }
    if ($ok){
      $base->db->commitTrans();
      $oke = true; 
    }else{
      $base->db->rollBackTrans();
      $oke = false; 
    }
    
    die();
  }

  function sub_ant_plasma_poli ($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $new = $this->get_var('new');

    if ($new) {
      $tpl = $base->_get_tpl('ant_setting_plasma_poli_new.html');
    }else{
      $tpl = $base->_get_tpl('ant_setting_plasma_poli.html');
    }

    $tpl->defineDynamicBlock('row');
    $plid = @intval($this->get_var('plid'));

    $sql_video = "SELECT * from show_antrian_plasma where tipe=4 ORDER BY sapid ASC";
    $rs_video  = $base->dbQuery($sql_video);

    $arr_video = array();

    while (!$rs_video->EOF) {
      $arr_video[] = $rs_video->fields['data'];

      $rs_video->moveNext();
    }

     $tpl->assign('LIST_VIDEO',json_encode($arr_video));

    // if ($dlid!='') {
    //     if (!$new) {
    //       $rs_new = $base->dbQuery("SELECT * FROM doctor_schedule WHERE dsid = ".$dlid);
    //       // $vidlink = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE show is TRUE");
    //       $vidlink = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE tipe = 4");

    //       $no_ant = $base->dbGetOne("SELECT no_urut FROM regpatient WHERE dsid = ".$dlid." AND DATE(reg_date) BETWEEN date('".date('d-m-Y')."') AND date('".date('d-m-Y')."') AND patient_status = '1' ORDER BY regpid DESC LIMIT 1");

    //       $urutan = $base->dbGetOne("SELECT urutan FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dlid.") AND is_panggil is TRUE");

    //       $urutan_baru = $base->dbGetOne("SELECT urutan FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dlid.")");
          
    //       $regpid = $base->dbGetOne("SELECT regpid FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dlid.") AND is_panggil is TRUE");

    //       $tpl->assign(array(
    //         'POLI' => $base->dbGetOne("SELECT name_short FROM department WHERE did = ".$rs_new->fields['did']),
    //         'NAMA' => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs_new->fields['pid']),
    //         // 'NO_ANT' => $no_ant,
    //         'NO_ANT' => $urutan_baru,
    //         'urutan' => $urutan,
    //         'plid' => $plid,
    //         'regpid' => $regpid==''?'0':$regpid,
    //         'VIDLINK' => $vidlink,
    //       ));  
    //     }else{
    //       $rs = $base->dbQuery("SELECT dlid FROM disp_loket WHERE is_khusus is TRUE ORDER BY dlid");
    //       $dlid_x = "";
    //       while (!$rs->EOF) {
    //         $dlid_x .= $rs->fields['dlid'].",";
    //         $rs->moveNext();
    //       }
    //       $dlid_x = explode(',', substr($dlid_x, 0,-1));
    //       if (count($dlid_x) > 0) {
    //         foreach ($dlid_x as $key => $value) {
    //           $dsid = $base->dbGetOne("SELECT dsid FROM disp_loket WHERE dlid = ".$value);
    //           $rs_new = $dsid == '' ? '' : $base->dbQuery("SELECT * FROM doctor_schedule WHERE dsid = ".$dsid);
    //           // $vidlink = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE show is TRUE");
    //           $vidlink = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE tipe = 4");

    //           $no_ant = $dsid == '' ? '' : $base->dbGetOne("SELECT no_urut FROM regpatient WHERE dsid = ".$dsid." AND DATE(reg_date) BETWEEN date('".date('d-m-Y')."') AND date('".date('d-m-Y')."') AND patient_status = '1' ORDER BY regpid DESC LIMIT 1");

    //           $urutan = $dsid == '' ? '' : $base->dbGetOne("SELECT urutan FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dsid.") AND is_panggil is TRUE");

    //           $urutan_baru = $dsid == '' ? '' : $base->dbGetOne("SELECT urutan FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dsid.")");
              
    //           $regpid = $dsid == '' ? '' : $base->dbGetOne("SELECT regpid FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dsid.") AND is_panggil is TRUE");

    //           $tpl->assign(array(
    //             'POLI_'.$key => $dsid == '' ? '' : $base->dbGetOne("SELECT name_short FROM department WHERE did = ".$rs_new->fields['did']),
    //             // 'NO_ANT' => $no_ant,
    //             'NO_ANT_'.$key => $dsid == '' ? '' : $urutan_baru,
    //             'urutan' => $urutan,
    //             'plid' => $plid,
    //             'regpid' => $regpid==''?'0':$regpid,
    //             'VIDLINK' => $vidlink,
    //           ));  

    //         }
    //       }

    //       $vidlink = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE tipe = 4");

    //       $tpl->assign(array(
    //         'NO_ANT' => $no_ant,
    //         'VIDLINK' => $vidlink,
    //       ));  
    //     }
    // }else{
        $vidlink = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE tipe = 4");
        
          $tpl->assign(array(
            'NO_ANT' => '-',
            'NO_ANT_0' => '-',
            'NO_ANT_1' => '-',
            'NO_ANT_2' => '-',
            'POLI' => '-',
            'NAMA' => '-',
            'POLI_0' => '-',
            'POLI_1' => '-',
            'POLI_2' => '-',
            'VIDLINK' => $vidlink,
          ));  
    // }

    $tpl->assign(array(
      'RUNTEXT' => $base->dbGetOne("SELECT description FROM configs_rs WHERE confname = 'plasma_title'"),
      'VPLID'   => $plid,
      'plid'   => $plid,
      // 'RUANG' => $base->dbGetOne("SELECT lokasi FROM disp_loket WHERE dlid = ".$plid),
      'SID'   => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_ant_plasma_poli_nomor_new($base)
  {
    // $base->db->debug=true;
    $plid = @intval($this->get_var('plid'));
    $tpl = $base->_get_tpl('ant_setting_plasma_poli_nomor_new.html');
    $rs = $base->dbQuery("SELECT dlid FROM disp_loket WHERE plid = $plid AND date(create_time) = date(NOW())");
    $dlid_x = "";
    if ($rs->EOF) {
      $tpl->assign(array(
            'POLI_0' => '-',
            'POLI_1' => '-',
            'POLI_2' => '-',
            'POLI_3' => '-',
            'NO_ANT_0' => '-',
            'NO_ANT_1' => '-',
            'NO_ANT_2' => '-',
            'NO_ANT_3' => '-',
            'dokter_0' => '-',
            'dokter_1' => '-',
            'dokter_2' => '-',
            'dokter_3' => '-',
            'regpid_0' => 0,
            'regpid_1' => 0,
            'regpid_2' => 0,
            'regpid_3' => 0,
            'urutan_0' => 0,
            'urutan_1' => 0,
            'urutan_2' => 0,
            'urutan_3' => 0,
            'plid' => $plid,
            'regpid' => $regpid==''?'0':$regpid,
          ));  
    }else{
      while (!$rs->EOF) {
        $dlid_x .= $rs->fields['dlid'].",";
        $rs->moveNext();
      }
      $dlid_x = explode(',', substr($dlid_x, 0,-1));
      if (count($dlid_x) > 0) {
        
        $jumlah = count($dlid_x);
        if ($jumlah==1) {
          $tpl->assign(array(
            'POLI_1' => '-','POLI_2' => '-','POLI_3' => '-',
            'NO_ANT_1' => '-','NO_ANT_2' => '-','NO_ANT_3' => '-',
            'dokter_1' => '-','dokter_2' => '-','dokter_3' => '-',
            'regpid_1' => 0,'regpid_2' => 0,'regpid_3' => 0,
            'urutan_1' => 0,'urutan_2' => 0,'urutan_3' => 0,
          ));  
        }elseif ($jumlah==2) {
          $tpl->assign(array(
            'POLI_2' => '-','POLI_3' => '-',
            'NO_ANT_2' => '-','NO_ANT_3' => '-',
            'dokter_2' => '-','dokter_3' => '-',
            'regpid_2' => 0,'regpid_3' => 0,
            'urutan_2' => 0,'urutan_3' => 0,
          ));  
        }elseif ($jumlah==3) {
          $tpl->assign(array(
            'POLI_3' => '-',
            'NO_ANT_3' => '-',
            'dokter_3' => '-',
            'regpid_3' => 0,
            'urutan_3' => 0,
          ));  
        }

        foreach ($dlid_x as $key => $value) {
          $dsid = $base->dbGetOne("SELECT dsid FROM disp_loket WHERE dlid = ".$value);
          $rs_new = $dsid == '' ? '' : $base->dbQuery("SELECT * FROM doctor_schedule WHERE dsid = ".$dsid);

          $urutan = $dsid == '' ? '0' : $base->dbGetOne("SELECT urutan FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dsid.") AND is_panggil is TRUE");

          $urutan_baru = $dsid == '' ? '' : $base->dbGetOne("SELECT urutan FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dsid.") AND date(tanggal) = date('".date('d-m-Y')."') ORDER BY tanggal DESC LIMIT 1");
          
          $regpid = $dsid == '' ? '' : $base->dbGetOne("SELECT regpid FROM list_panggil_antri WHERE doctor_id = (SELECT pid FROM doctor_schedule WHERE dsid = ".$dsid.") AND is_panggil is TRUE");
          $tpl->assign(array(
            'POLI_'.$key => $dsid == '' ? '-' : $base->dbGetOne("SELECT name_short FROM department WHERE did = ".$rs_new->fields['did']),
            'dokter_'.$key => $dsid == '' ? '-' : $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs_new->fields['pid']),
            // 'NO_ANT' => $no_ant,
            'NO_ANT_'.$key => $dsid == '' ? '-' : ($urutan_baru == '' ? ' --- ' : $urutan_baru),
            'urutan' => $urutan,
            'urutan_'.$key => $urutan,
            'plid' => $plid,
            // 'regpid' => $regpid==''?'0':$regpid,
            'regpid_'.$key => $regpid==''?'0':$regpid,
          ));  

        }
      }else{
        $tpl->assign(array(
            'POLI_0' => '-',
            'POLI_1' => '-',
            'POLI_2' => '-',
            'POLI_3' => '-',
            'NO_ANT_0' => '-',
            'NO_ANT_1' => '-',
            'NO_ANT_2' => '-',
            'NO_ANT_3' => '-',
            'dokter_0' => '-',
            'dokter_1' => '-',
            'dokter_2' => '-',
            'dokter_3' => '-',
            'regpid_0' => 0,
            'regpid_1' => 0,
            'regpid_2' => 0,
            'regpid_3' => 0,
            'urutan_0' => 0,
            'urutan_1' => 0,
            'urutan_2' => 0,
            'urutan_3' => 0,
            'plid' => $plid,
            'regpid' => $regpid==''?'0':$regpid,
          ));  
      }
    }

    $this->tpl = $tpl;
  }

  function sub_updateAntrian($base)
  {
    $regpid = $this->get_var('regpid');
    $update = $base->dbQuery("UPDATE list_panggil_antri SET is_panggil = 'f' WHERE regpid = ".$regpid);
  }

  function sub_ant_plasma_poli_old ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('ant_setting_plasma_poli.html');

    $tpl->defineDynamicBlock('row');
    $plid = @intval($this->get_var('plid'));

    $sql = "SELECT d.name_formal, p.name_real, ds.pid, ds.did, p.sex, ds.dsid,
                  ds.start_hour, ds.start_minute, ds.end_hour, ds.end_minute
                  ,x.nomor_dokter as sip
                FROM doctor_schedule ds
                INNER JOIN department d ON d.did = ds.did
                INNER JOIN person p ON p.pid = ds.pid
                INNER JOIN emp x ON x.pid = p.pid
                WHERE ds.weekday = EXTRACT(DOW FROM now())
                ORDER BY d.name_formal";
    $rs = $base->dbQuery($sql);

        while (!$rs->EOF) {
        //jadwal
            $starthour = str_pad($rs->fields['start_hour'], 2 , "0", STR_PAD_LEFT);
            $startminute = str_pad($rs->fields['start_minute'], 2 , "0", STR_PAD_LEFT);
            $endhour = str_pad($rs->fields['end_hour'], 2 , "0", STR_PAD_LEFT);
            $endminute = str_pad($rs->fields['end_minute'], 2 , "0", STR_PAD_LEFT);
            $jadwal = $starthour.':'.$startminute.' - '.$endhour.':'.$endminute;

            //foto
            $folder = "images/vf_plasma/images/";
            $namafile = $folder.$rs->fields['pid'].".jpg";

            if ($rs->fields['sex'] == 'm') {
                $thefile = "avatar-male.png";
                $vclass = "poli1";
            } else {
              $thefile = "avatar-female.png";
              $vclass = "poli2";
            }

            if (!file_exists($namafile))
                $namafile = $folder.$thefile;

      $tpl->assignDynamic('row', array(
        'vname_formal'  => $rs->fields['name_formal'],
              'vname_real'  => $rs->fields['name_real'],
              'vjadwal'       => $jadwal,
              'vimage'        => $namafile,
              'vclass'        => $vclass,
              'vsip'        => $rs->fields['sip'] ? $rs->fields['sip'] : '-',
      ));

            $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $tpl1 =& $tpl->defineDynamicBlock('row2');
    $tpl2 =& $tpl1->defineDynamicBlock('row3');

    $sql = "SELECT *
        FROM (
          SELECT a.pid, b.sex,
            (CASE WHEN g.pid_change IS NOT NULL THEN
              (b.name_real || ' > ' || get_doctor_name(g.pid_change))
            ELSE
              b.name_real END) AS name_real, e.name_formal, e.name_short, a.dsid,
            (CASE WHEN DATE(a.delay_date) = DATE(now()) THEN
              a.delay_period
            ELSE
              0
            END) AS delay_period, a.start_hour, a.start_minute, a.end_hour, a.end_minute, f.is_break, g.pid_change
          FROM doctor_schedule a
          INNER JOIN person b ON a.pid = b.pid
          INNER JOIN emp c ON c.pid = b.pid
          INNER JOIN doctor_dept d ON d.empid = c.empid
          LEFT JOIN department e ON e.did = d.did
          LEFT JOIN doctor_work_begin f ON f.doc_id = a.pid AND f.dsid = a.dsid AND DATE(f.date_work) = DATE(now())
          LEFT JOIN doctor_unschedule g ON g.pid = a.pid AND DATE(g.mulai) = DATE(NOW())
          WHERE a.weekday = EXTRACT(DOW FROM now()) AND e.plid = $plid
            AND ((DATE_PART('hour', now()) BETWEEN a.start_hour AND a.end_hour)
              OR
              (DATE_PART('hour', now()) + 1 BETWEEN a.start_hour AND a.end_hour))
            AND a.dsid NOT IN (SELECT a.dsid
              FROM doctor_work_begin a
              WHERE DATE(a.date_work) = DATE(now()) AND a.date_finish_work IS NULL) AND e.is_sub_dept = 't'
            AND e.dept_type = '0' AND e.dept_code <> 'ugd'
          UNION ALL
          SELECT a.doc_id, b.sex, (CASE WHEN g.pid_change IS NOT NULL THEN
              (b.name_real||' > '||get_doctor_name(g.pid_change))
            ELSE b.name_real END) AS name_real, e.name_formal, e.name_short, a.dsid,
            (CASE WHEN DATE(f.delay_date) = DATE(now()) THEN
              f.delay_period
            ELSE
              0
            END) AS delay_period, f.start_hour, f.start_minute, f.end_hour, f.end_minute, a.is_break, NULL AS pid_change
          FROM doctor_work_begin a
          INNER JOIN person b ON b.pid = a.doc_id
          INNER JOIN emp c ON c.pid = b.pid
          INNER JOIN doctor_dept d ON d.empid = c.empid
          LEFT JOIN department e ON e.did = d.did
          INNER JOIN doctor_schedule f ON f.dsid = a.dsid
          LEFT JOIN doctor_unschedule g ON g.pid = a.doc_id AND DATE(g.mulai) = DATE(NOW())
          WHERE DATE(a.date_work) = DATE(now()) AND a.date_finish_work IS NULL AND e.is_sub_dept = 't'
            AND e.dept_type = '0' AND e.dept_code <> 'ugd') x
        ORDER BY x.start_hour, x.name_real";
    $rss = $base->dbQuery($sql);

    if ($rss->EOF) {
      $tpl->assign('row2', '');
      $tpl->assign('row3', '');
    }

    while (!$rss->EOF) {
      $starthour = str_pad($rss->fields['start_hour'], 2 , "0", STR_PAD_LEFT);
            $startminute = str_pad($rss->fields['start_minute'], 2 , "0", STR_PAD_LEFT);
            $endhour = str_pad($rss->fields['end_hour'], 2 , "0", STR_PAD_LEFT);
            $endminute = str_pad($rss->fields['end_minute'], 2 , "0", STR_PAD_LEFT);
            $jadwal = $starthour.':'.$startminute.' - '.$endhour.':'.$endminute;
      $vclass = ($rss->fields['sex'] == 'm') ? "pasien1" : "pasien2";

            $sqld = $this->_query_list_pasien_dsid($base, $rss->fields['dsid'], $base->kcfg['plasma']);
            $rsd = $base->dbQuery($sqld);

            $no = 1;
            while (!$rsd->EOF) {
              if ($no == 1)
          $status = 'Now';
        elseif ($no == 2)
          $status = 'Next';
        else
          $status = 'Next';

        $norm = ($rsd->fields['pid']) ? $this->get_medical_record_id($rsd->fields['pid']) : '';
        $nama = ($rsd->fields['name_real']) ? $rsd->fields['name_real'] : $rsd->fields['nick'];

        $app = '';
        if ($rsd->fields['is_perjanjian'] == 't')
          $app = '<span style="color:red; display: inline;">(App)</span>';

              $tpl1->assignDynamic('row3', array(
          'VSTAT'   => $status,
          'VPASIEN' => $norm.' '. $nama .' '. $app .' ['. $rsd->fields['urutan'].']',
        ));

        $no++;

            $tpl1->parseConcatDynamic('row3');
              $rsd->MoveNext();
            }

      $tpl->assignDynamic('row2', array(
        'VDEPT' => $rss->fields['name_formal'],
              'VDOC'  => $rss->fields['name_real'],
              'VCLSS' => $vclass,
              'VJAD'  => $jadwal,
      ));

            $tpl->parseConcatDynamic('row2');
            $tpl2->emptyparsedpage();
      $rss->MoveNext();
    }

    $tpl->assign(array(
      'RUNTEXT' => $base->dbGetOne("SELECT description FROM configs_rs WHERE confname = 'plasma_title'"),
      'VPLID'   => $plid,
      'SID'   => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function _query_list_pasien_dsid ($base, $dsid, $plasma) /*{{{*/
  {
    //untuk di plasma ini yg dimunculkan yg masih belum diberikan status 1=insert, 3, belum diambil
    $sql = "SELECT *
        FROM (
          SELECT (CASE WHEN a.urutan = -1 THEN
              'Break'
            ELSE
              MYCONCATS('Delayed', MYCONCATS((a.examine_period / 60)::varchar, ' Minutes'))
            END) AS name_real, '' AS nick, a.reg_date, a.doc_id AS doctor_id, 0 AS dsid,
            '' AS jam, a.urutan, 'f' AS is_perjanjian, NULL AS pid, a.regpid
          FROM regpatient_sequence a
          WHERE a.urutan < 1 AND a.examine_period IS NOT NULL
          UNION ALL
          SELECT (CASE WHEN c.name_nick IS NULL THEN
              c.name_real
            ELSE
              c.name_nick
            END) AS name_real, c.name_real AS nick, a.reg_date, b.doctor_id, b.dsid,
            MYCONCATS('(', MYCONCATS(date_part('hour', a.reg_date)::varchar,
            MYCONCATS(':', MYCONCATS(date_part('minute', a.reg_date)::varchar, ')')))) AS jam,
            a.urutan, a.is_perjanjian, b.pid, a.regpid
          FROM regpatient_sequence a
          LEFT JOIN regpatient b ON b.regpid = a.regpid AND a.is_perjanjian = 'f' AND b.is_discharged = 'f' AND a.is_done = 'f'
          LEFT JOIN person c ON c.pid = b.pid
          UNION ALL
          SELECT (CASE WHEN b.pid IS NULL THEN
              b.nama
            ELSE
              (CASE WHEN c.name_nick IS NULL THEN
                  c.name_real
              ELSE
                c.name_nick
              END)
            END) AS name_real, c.name_real AS nick, a.reg_date, b.doctor_id, b.dsid,
            MYCONCATS('(', MYCONCATS(date_part('hour', a.reg_date)::varchar,
            MYCONCATS(':', MYCONCATS(date_part('minute', a.reg_date)::varchar, ')')))) AS jam, a.urutan, a.is_perjanjian, b.pid
          ,b.peid as regpid
          FROM regpatient_sequence a
          LEFT JOIN perjanjian b ON  b.peid = a.regpid AND a.is_perjanjian = 't' AND a.is_done = 'f'
          LEFT JOIN person c ON c.pid = b.pid) x
        WHERE DATE(x.reg_date) = DATE(now()) 
          AND x.dsid = $dsid
        ORDER BY x.urutan LIMIT $plasma";
    return $sql;
    } /*}}}*/

    function sub_listpasienpoli ($base) /*{{{*/
  {
    $plid = @intval($this->get_var('plid'));
    
    $sql = "SELECT *
        FROM (
          SELECT a.pid, b.sex,
            (CASE WHEN g.pid_change IS NOT NULL THEN
              (b.name_real || ' > ' || get_doctor_name(g.pid_change))
            ELSE
              b.name_real END) AS name_real, e.name_formal, e.name_short, a.dsid,
            (CASE WHEN DATE(a.delay_date) = DATE(now()) THEN
              a.delay_period
            ELSE
              0
            END) AS delay_period, a.start_hour, a.start_minute, a.end_hour, a.end_minute, f.is_break, g.pid_change
          FROM doctor_schedule a
          INNER JOIN person b ON a.pid = b.pid
          INNER JOIN emp c ON c.pid = b.pid
          INNER JOIN doctor_dept d ON d.empid = c.empid
          LEFT JOIN department e ON e.did = d.did
          LEFT JOIN doctor_work_begin f ON f.doc_id = a.pid AND f.dsid = a.dsid AND DATE(f.date_work) = DATE(now())
          LEFT JOIN doctor_unschedule g ON g.pid = a.pid AND DATE(g.mulai) = DATE(NOW())
          WHERE a.weekday = EXTRACT(DOW FROM now()) AND plid = $plid
            AND ((DATE_PART('hour', now()) BETWEEN a.start_hour AND a.end_hour)
              OR
              (DATE_PART('hour', now()) + 1 BETWEEN a.start_hour AND a.end_hour))
            AND a.dsid NOT IN (SELECT a.dsid
              FROM doctor_work_begin a
              WHERE DATE(a.date_work) = DATE(now()) AND a.date_finish_work IS NULL) AND e.is_sub_dept = 't'
            AND e.dept_type = '0' AND e.dept_code <> 'ugd'
          UNION ALL
          SELECT a.doc_id, b.sex, (CASE WHEN g.pid_change IS NOT NULL THEN
              (b.name_real||' > '||get_doctor_name(g.pid_change))
            ELSE b.name_real END) AS name_real, e.name_formal, e.name_short, a.dsid,
            (CASE WHEN DATE(f.delay_date) = DATE(now()) THEN
              f.delay_period
            ELSE
              0
            END) AS delay_period, f.start_hour, f.start_minute, f.end_hour, f.end_minute, a.is_break, NULL AS pid_change
          FROM doctor_work_begin a
          INNER JOIN person b ON b.pid = a.doc_id
          INNER JOIN emp c ON c.pid = b.pid
          INNER JOIN doctor_dept d ON d.empid = c.empid
          LEFT JOIN department e ON e.did = d.did
          INNER JOIN doctor_schedule f ON f.dsid = a.dsid
          LEFT JOIN doctor_unschedule g ON g.pid = a.doc_id AND DATE(g.mulai) = DATE(NOW())
          WHERE DATE(a.date_work) = DATE(now()) AND a.date_finish_work IS NULL AND e.is_sub_dept = 't'
            AND e.dept_type = '0' AND e.dept_code <> 'ugd') x
        ORDER BY x.start_hour, x.name_real";
    $rs = $base->dbQuery($sql);

    $no = 1;
    $beda = false;
    while (!$rs->EOF) {
      $starthour = str_pad($rs->fields['start_hour'], 2 , "0", STR_PAD_LEFT);
            $startminute = str_pad($rs->fields['start_minute'], 2 , "0", STR_PAD_LEFT);
            $endhour = str_pad($rs->fields['end_hour'], 2 , "0", STR_PAD_LEFT);
            $endminute = str_pad($rs->fields['end_minute'], 2 , "0", STR_PAD_LEFT);
            $jadwal = $starthour.':'.$startminute.' - '.$endhour.':'.$endminute;
      $vclass = ($rs->fields['sex'] == 'm') ? "pasien1" : "pasien2";

      $sqld = $this->_query_list_pasien_dsid($base, $rs->fields['dsid'], $base->kcfg['plasma']);
            $rsd = $base->dbQuery($sqld);

            $noo = 1;
            $detail = '';
            while (!$rsd->EOF) {
              if ($noo == 1)
          $status = 'Now';
        elseif ($noo == 2)
          $status = 'Next';
        else
          $status = 'Next';

        $norm = ($rsd->fields['pid']) ? $this->get_medical_record_id($rsd->fields['pid']) : '';
        $nama = ($rsd->fields['name_real']) ? $rsd->fields['name_real'] : $rsd->fields['nick'];

        $app = '';
        if ($rsd->fields['is_perjanjian'] == 't')
          $app = '<span style="color:red; display: inline;">(App)</span>';
        //$urutan = $rsd->fields['regpid'] != "" ? $base->dbGetOne("SELECT urutan from regpatient WHERE regpid = ".$rsd->fields['regpid']." ") : "";
        $urutan = $rsd->fields['is_perjanjian'] != "t" ? $base->dbGetOne("SELECT urutan from regpatient WHERE regpid = ".$rsd->fields['regpid']." ") : 
        $base->dbGetOne("SELECT urutan from perjanjian WHERE peid = ".$rsd->fields['regpid']." ");
        $pasien = $norm.' '. $nama .' '. $app .' ['. $urutan.']';
        $detail .= '<div class="poli"><span>'.$pasien.'</span>'.$status.' :</div>';
        $noo++;

              $rsd->MoveNext();
            }

      $dtJSON[$no] = array(
            'VDEPT' => $rs->fields['name_formal'],
              'VDOC'  => $rs->fields['name_real'],
              'VCLSS' => $vclass,
              'VJAD'  => $jadwal,
              'VDET'  => $detail,
      );

      $no++;
      $beda = true;

      $rs->MoveNext();
    }

    if ($beda == true) {
      $dtJSON[0] = array(
        'status'  => '1',
        'no'    => $no,
      );
    } else {
      $dtJSON = '';
      $dtJSON[0] = array(
        'status'  =>'0',
      );
    }

    $_SESSION['list_pasien_plasma'] = $dtJSON;

    die(json_encode($dtJSON));
  } /*}}}*/ 

  function sub_makeCurr($base)
  {
  $sapid = $this->get_var('sapid');
  $base->dbQuery("UPDATE show_antrian_plasma SET show = 'f' WHERE tipe = 4");
  $base->dbQuery("UPDATE show_antrian_plasma SET show = 't' WHERE sapid = ".$sapid);
  // $base->dbQuery("UPDATE show_antrian_plasma SET no_antrian = 0 WHERE sapid <> ".$sapid." AND tipe = 3 ");
  // $base->dbQuery("UPDATE show_antrian_plasma SET no_antrian = 1, modify_time = 'now()' WHERE sapid = ".$sapid." ");
  die("<script type='text/javascript'>window.location.replace('?mod=ant_awal&cmd=customVideo');</script>");
  }

  function sub_delThisVid($base)
  {
        $sapid = $this->get_var('sapid');
  $data = $base->dbGetOne('SELECT data FROM show_antrian_plasma WHERE sapid = '.$sapid.' ');
  $is_del = @unlink('images/upload_videos/'.$data) or
                                die('<script>alert("Video can not be deleted"); window.history.back(-1);</script>');

        $base->dbQuery("DELETE FROM show_antrian_plasma WHERE sapid = ".$sapid." ");
        die("<script type='text/javascript'>window.location.replace('?mod=ant_awal&cmd=customVideo');</script>");
  }

  function sub_customVideo($base)
  {
    $tpl = $base->_get_tpl('plasma_antrian_custom_video.html');
    $tpl->defineDynamicBlock('row_custom');
    $sql = "SELECT * FROM show_antrian_plasma WHERE tipe = 4 ORDER BY sapid";
    $rs = $base->dbQuery($sql);
    if($rs->EOF){$tpl->assign('row_custom','');}
    else{$no=1;
    $fungsi = "";
      while(!$rs->EOF){
      if($rs->fields['no_antrian'] == 1){
        $fungsi = "<strong style='color:red;'>[SHOW IN PLASMA]</strong>";
      }else{
        $fungsi = "<input type='button' value='Hapus' onclick='delThisVid(".$rs->fields['sapid'].")'></input>";
        $fungsi .= "<input type='button' value='Set Current' onclick='makeCurr(".$rs->fields['sapid'].");'></input>";
      }
      //$fungsi = "";
        $tpl->assignDynamic('row_custom',array(
        'VNO'   => $no,
        'VFILE'   => $rs->fields['data'],
        'VFUNGSI'   => $fungsi,
        ));
        $tpl->parseConcatDynamic('row_custom');
        $no++;
        $rs->moveNext();
      }
    }
    $this->tpl = $tpl;
  }
  
  function sub_act_show_video($base){
   // if($this->S['userdata']->pid==1)$base->db->debug=true;
  $dir = "images/upload_videos/";
  $no = 1;
  $cek = $base->dbgetone("SELECT COUNT(*) FROM show_antrian_plasma WHERE tipe = 4");
  if($cek > 0){$no = $cek+1;}
   $files_name = $this->get_uploaded_files('deskripsi',array("mp4"),false,true);
    // print_r($files_name);
    // print_r('<br>wakwaw1<br>');
    // echo $this->myprint_r($_FILES);
    // print_r('<br>wakwaw2<br>');
    // print_r($this->P);
   $cek_name = $base->dbgetone("SELECT data FROM show_antrian_plasma WHERE data = '".$files_name[0]['name']."'");
   if($cek_name){die("<script type='text/javascript'>alert('Nama File Sudah Ada');window.location.replace('?mod=ant_awal&cmd=customVideo');</script>");}
   $cek_jum = $base->dbGetOne("SELECT COUNT(sapid) FROM show_antrian_plasma WHERE tipe = 4 ");
   if($cek_jum == 10){die("<script type='text/javascript'>alert('Batas Maximal 10 File');window.location.replace('?mod=ant_awal&cmd=customVideo');</script>");}
  //Start Upload
    $files = $this->get_uploaded_files('deskripsi',array("mp4"),false);
    // print_r($files);
    if (count($files) > 0)
    {
      //$group_name = $base->dbGetOne("SELECT group_name FROM scan_file_group WHERE sfgid={$sfgid}");
      $handle=opendir($dir);
      $max=0;
      while (false !== ($file = readdir($handle)))
      {
        //$match = preg_match("/".$group_name.$va."/i",$file);
        $match = preg_match("/".$noreg."_".$romid."_".$roid."_"."/i",$file);
    $is_file = is_file($dir.$file);
        if(!$is_file)
        {
          continue;
        }
    if(!$match)
        {
          continue;
        }
        $no_urut=intval(substr($file,-7,4));

        if($no_urut > $max)
        {
          $max = $no_urut;
        }
      }
      $next_urut=$this->add_zero($max+1,4);
      closedir($handle);
      
      if (stristr(substr($files[0]['name'],-3,3),'dcm') !== FALSE) //dicom
      {
        /*** for auto export dcm to jpg
        loadclass('nanodicom');
        $dicom  = Nanodicom::factory($files[0]['tmp_name'], 'pixeler');
        $images = $dicom->get_images();
        if ($images !== FALSE)
        {
          foreach ($images as $index => $image)
          {
            $namafile = $noreg."_".$romid."_".$roid."_".$next_urut;
            // Defaults to jpg
            $dicom->write_image($image,$dir .  $namafile);
            // To write another format, pass the format in second parameter.
            // This will write a png image instead
            // $test->write_image($image, $dir.$file.'.'.$index, 'png');
            $next_urut++;
          }
        }
        else
        {
          //echo "There are no DICOM images or transfer syntax not supported yet.\n";
        }
        $images = NULL;
        **/
        $namafile = $no.'.mp4';
  $namafile = $files_name[0]['name'];
        $fp = fopen($dir.$namafile,'w');
        fwrite($fp,$files[0]['content']);
        fclose($fp);
      }
      else
      {
        //$namafile = $group_name.$va.$next_urut.'.jpg';
    
        $namafile = $no.'.mp4';
    $namafile = $files_name[0]['name'];
        $fp = fopen($dir.$namafile,'w');
        fwrite($fp,$files[0]['content']);
        fclose($fp);
      }
    $base->dbQuery("INSERT INTO show_antrian_plasma (modify_time,tipe,data,no_antrian,show) VALUES ('now()',4,'".$files_name[0]['name']."',0,'f')");
  }
   die("<script type='text/javascript'>window.location.replace('?mod=ant_awal&cmd=customVideo');</script>");

  //echo $this->get_var('deskripsi')."wakwaw".$files_name[0]['name'];
  }

  function sub_getUpdateVideo($base)
  {
     $sql = "SELECT data FROM show_antrian_plasma WHERE modify_time > now()- interval '5 second' AND tipe = 4 AND no_antrian = 1";
    $rs = $base->dbQuery($sql);
    if($rs->EOF){
      $dtJSON['ada'] = '';
    }else{
      $dtJSON['ada'] = 'images/upload_videos/'.$rs->fields['data'];
    }
    die(json_encode($dtJSON));
  }

  function get_uploaded_files($varname,$arrtypes,$base64=false, $return_filename_only=false)/*{{{*/
  {
    
    $img = array();

    $inipath = php_ini_loaded_file();

    // if ($inipath) {
    //     // echo 'Loaded php.ini: ' . $inipath;
    // } else {
    //    // echo 'A php.ini file is not loaded';
    // }

    if ($_FILES[$varname]['tmp_name'] == '') return $img;
    // print_r($_FILES[$varname]['tmp_name']);
    $imgtypes = '';
    for ($i=0; $i < count($arrtypes); $i++)
    {
      if ($i > 0) $imgtypes .= "|";
      
      $imgtypes .= "\.{$arrtypes[$i]}\$";
    }
    
    if (is_array($_FILES[$varname]['tmp_name']))
    {
      for ($i=0; $i < count($_FILES[$varname]['tmp_name']);$i++)
      {
        if (!eregi($imgtypes,$_FILES[$varname]['name'][$i]))
        {
          htmldie("Please use file type: $imgtypes");
        }

        $img[$i]['tmp_name'] = $_FILES[$varname]['tmp_name'][$i];
        $img[$i]['name'] = $_FILES[$varname]['name'][$i];

        if ($return_filename_only===false)
        {
          $filecontent = Base::ReadFile($_FILES[$varname]['tmp_name'][$i]);
          if ($base64)
            $img[$i]['content'] = @base64_encode($filecontent);
          else
            $img[$i]['content'] = $filecontent;
        }
      }
    }
    else //not an array
    {
        if (!eregi($imgtypes,$_FILES[$varname]['name']))
        {
          htmldie("Please use file type: $imgtypes");
        }

        $img[0]['name'] = $_FILES[$varname]['name'];
        $img[0]['tmp_name'] = $_FILES[$varname]['tmp_name'];


        if ($return_filename_only===false)
        {
          $filecontent = Base::ReadFile($_FILES[$varname]['tmp_name']);
        
          if ($base64)
            $img[0]['content'] = @base64_encode($filecontent);
          else
            $img[0]['content'] = $filecontent;
        }
    }
  
    return $img;
  }/*}}}*/

  function ReadFile($filename)/*{{{*/
  {
    if (!$this->_is_uploaded_file($filename)) htmldie("ReadFile: upload error, not an uploaded file ?");
    $fp = @fopen($filename,"rb") or htmldie("ReadFile: file $filename tidak bisa dibuka");
    $str = fread($fp,filesize($filename));
    @fclose($fp);
    return $str;
  }/*}}}*/

  function _is_uploaded_file($filename) /*{{{*/
  {
    if (!$tmp_file = get_cfg_var('upload_tmp_dir')) 
    {
      $tmp_file = dirname(tempnam('', ''));
    }
    $tmp_file .= '/' . basename($filename);
    /* User might have trailing slash in php.ini... */
    return (ereg_replace('/+', '/', $tmp_file) == $filename);
  }/*}}}*/


  function sub_plasma($base)
  {
    $tpl = $base->_get_tpl('list_plasma.html');
    $this->tpl = $tpl;
  }
}
?>
