<?php
/**
  * @author Luki Rustianto [luki@terakorp.com)
  * last: Mon Jan  5 13:22:54 WIT 2004
  * last edited by adit Wed, Feb 11 2004 16:00:00 WIB
*/
loadclass('dateparse');
class persalinan extends Patient
{
  var $modname = 'Persalinan Pasien';
  var $errmsg = '';
  
  function persalinan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Persalinan Pasien: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
          $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Persalinan Pasien: no submenu '$submenu' function");
    return $this;
  
  }
  /*}}}*/

    function sub_persalinan_delete ($base) /*{{{*/
    {
      $oboid = $this->get_var('oboid');
      $regpid = $this->get_var('regpid');
      $orvkid = $this->get_var('orvkid');
      $pid = $this->get_var('pid');
      $cur_pid = $_SESSION['userdata']->pid;
      $create_id = $base->dbGetOne("SELECT create_id FROM ob_order WHERE oboid = ".$oboid);

    if ($create_id == $cur_pid || $_SESSION['userdata']->is_admin == 't')
    {
      $sql = "DELETE FROM ob_order WHERE oboid = ".$oboid;
      $ok = $base->dbQuery($sql);

        if (!$ok)
          echo "<script language='javascript'>window.alert('".$base->getLang('Penghapusan gagal')."');</script>";
    }
    else
      echo "<script language='javascript'>window.alert('".$base->getLang('Akses anda ditolak')."');</script>";

    die("<script language='javascript'>
        alert('Data berhasil dihapus');
        window.location.replace('?mod=patient_persalinan&regpid=".$regpid."&pid=".$pid."&orvkid=".$orvkid."&".MYSID."');
      </script>");
  } /*}}}*/

  function sub_add_order_vk_new($base,$orvkid,$regpid,$pid)
  {
     $tpl = $base->_get_tpl("add_order_vk_new.html");
     $tpl->defineDynamicBlock('row');

     $sql = "SELECT * from ob_order_vk where regpid = '".$regpid."'";
     $rs = $base->dbquery($sql);

     if($rs->EOF)
     {
      $tpl->assign('row','<TR><TD align="center" colspan="4">TIDAK ADA DATA</TD></TR>');
     }
     else
     {     
      $no=1;
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('row',array(
          'VNO'=>$no,
          'VTGL'=> date('d F Y',strtotime($rs->fields['tanggal_order'])).' - '.$rs->fields['jam_order'],
          'VUSER'=> $base->dbGetone("SELECT name_real from person where pid ='".$rs->fields['create_id']."'"),
          'VORVKID'=> $rs->fields['orvkid'],


          ));

        $tpl->parseConcatDynamic('row');
        $no++;
        $rs->moveNext();
      }
     }

     $tpl->assign(array(
    'USERTAB' => $base->getLang('PETUGAS (INPUT)'),
      'ORDERVK' => $base->getLang('Order'),
     
      'VORVKID' => $orvkid, 
    'VREGPID' => $regpid,
      'VPID'=> $pid,
      ));

     $this->tpl = $tpl;
  }

  function sub_form_add_order_vk($base)
  {
      $tpl = $base->_get_tpl('input_order_vk.html');
      $orvkid = $this->get_var('orvkid');
      $regpid = $this->get_var('regpid');
      $edit = $this->get_var('edit');
      $pid = $this->get_var('pid');



      if($orvkid != '')
      {
        $sql = "SELECT * from ob_order_vk where orvkid = '".$orvkid."'";
        $rs = $base->dbQuery($sql);
      }


      $tpl->assign(array(
        'VTGL1'=> ($edit != '') ? date('d-m-Y',strtotime($rs->fields['tanggal_order'])) : date('d-m-Y'),
        'JNOW'=> ($edit != '') ? date('H:i',strtotime($rs->fields['jam_order'])) : date('H:i'),
        'REGPID'=> $regpid,
        'VEDIT'=> $edit,
        'VORVKID'=> $orvkid,
        'VPID'=> $pid,

        ));

      $this->tpl = $tpl;
  }

  function sub_act_input_order_vk ($base)
    {
      $regpid = $this->get_var('regpid');
      $tgl1 = $this->get_var('tgl1');
      $jam_order = $this->get_var('jam_order');
      $edit = $this->get_var('edit');
      $pid = $this->get_var('pid');
      $orvkid = $this->get_var('orvkid', 0);

        $data = array();
        $data['tanggal_order']  = $tgl1;
        $data['jam_order']    = $jam_order;
        $data['regpid']     = $regpid;

        if ($orvkid != 0)
        {
          $data['modify_time']  = 'NOW()';
          $data['modify_id']    = $_SESSION['userdata']->pid;

            $sql = "SELECT * FROM ob_order_vk WHERE orvkid = ".$orvkid;
          $rs = $base->dbQuery($sql);
          $ok = $base->db->GetUpdateSQL($rs, $data);
          $base->dbQuery($ok);
    }
    else
    {
      $orvkid = $base->dbGetone("SELECT NEXTVAL('ob_order_vk_orvkid_seq')");

      $data['orvkid']     = $orvkid;
      $data['create_time']  = 'NOW()';
      $data['create_id']    = $_SESSION['userdata']->pid;

            $sql = "SELECT * FROM ob_order_vk WHERE 1 = 2";
          $rs = $base->dbQuery($sql);
          $ok = $base->db->getInsertSQL($rs, $data);
          $base->dbQuery($ok);
    }

    die("<script>window.location.replace('?mod=patient_persalinan&page=order_bersalin&orvkid=".$orvkid."&regpid=".$regpid."&pid=".$pid."');</script>");
  }

  function sub_persalinan_list($base)/*{{{*/
  {
        //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true; # D E B U G

    $tpl = $base->_get_tpl("persalinan_list.html");
  $tpl->defineDynamicBlock('row');  
  $regpid = $this->get_var('regpid');
  $pid = $this->get_var('pid');
  $orvkid = $this->get_var('orvkid');

  $dp = new dateparse;

  if($this->get_var('page') == 'order_bersalin')
  {
    return $this->sub_add_order_vk_new($base,$orvkid,$regpid,$pid);
  }

  // BEGIN HAEKAL : 13 November 2007
  // Jika Bagian Keuangan Sudah Mengkonfirmasi Billing Pasien Maka Dari Itu Untuk Tambah Data 
  // Yang Berhubungan Ke Billing Sudah TIdak Bisa Dilakukan
  if($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
  {
    $tpl->assign('DISABLE', 'onload="return disable_form(document.all);"');
  }
  else
  {
    $tpl->assign('DISABLE', '');
  }
  // END HAEKAL : 13 November 2007
  if($orvkid != '')
  {
    $add_kondisi = " a.orvkid = '".$orvkid."' AND ";
  }
  else
  {
    $add_kondisi = '';
  }

    $sql = "SELECT  DISTINCT a.*,date(a.tgl_bersalin) as tgl_salin,c.nama,COALESCE(c.nama, f.tdkname) AS nama,
                    d.is_confirmed, d.bill_id as rowid,
          e.name_real as user
    FROM ob_order a 
                  LEFT JOIN bill_patient_row d
                          ON (d.bill_id=a.oboid AND d.bphid=14)
            LEFT JOIN person e ON a.create_id = e.pid
      LEFT JOIN vpersalinan_tarif b ON b.prstid=a.prstid
      LEFT JOIN vpersalinan_jenis c ON c.pjid=b.pjid
      LEFT JOIN poly_tdk_list f ON b.pjid = f.ptiid
      WHERE {$add_kondisi} a.regpid=".$regpid;

  $rs  = $base->dbQuery($sql);
  if($rs->EOF)
  {
    $tpl->assign('row' , '<tr align="center" bgcolor="#FFFFFF"><td colspan=6>'.$base->getLang('Belum ada tindakan').'</td></tr>');
  }
  $no = 1;
  while(!$rs->EOF)
  {
      if ($rs->fields["is_confirmed"] == "t")
        {
            $is_confirm = "yes";
        }                    
        else
        {
            $is_confirm = "no";
        }   
        
       
    $edit = '<a href="javascript:;" onclick="delete_row('.$rs->fields['oboid'].', this, \'edit\');"><img src="images/icon/note.gif" border="0" title="edit"></a>';
    //$fungsi = '<a href="javascript:;" onclick="delete_row('.$rs->fields['oboid'].', this, \'del\');"><img src="images/icon/cancel_admission.gif" border="0" title="delete"></a>';

    //edit icep
    $fungsi = '<a href="javascript:;" onclick="if (confirm(\'Menghapus Tindakan Ini menyebabkan IBU dan BAYI terlepas KELAS IBU-nya!\')){ delete_row('.$rs->fields['oboid'].', this, \'del\'); } else {return false;}"><img src="images/icon/cancel_admission.gif" border="0" title="delete"></a>';
    $view='<a href="?mod=view_vk&cmd=persalinan_view&pid='.$pid.'&regpid='.$regpid.'&orvkid='.$orvkid.'&oboid='.$rs->fields['oboid'].'&action=view" onClick="NewWindow(this.href, \'view\', 900, 500, \'yes\');return false;"><img align="absmiddle" border="0" alt="View" title="view" src="images/icon/data_medis.gif"></a>';
    //$view = '<a href="?mod=view_vk&oboid='.$rs->fields['oboid'].':;" onclick="window.opener('');"><img src="images/icon/note.gif"  border="0"></a>';
    $tpl->assignDynamic('row',array(
      'VNO'   => $no,
            'ISCONFM' => $is_confirm,
            'ROWID'  => $rs->fields['oboid'],
            'LOCATIONDEL' => '?mod=persalinan_delete&&regpid='.$regpid.'&pid='.$pid.'&orvkid='.$orvkid.'&oboid='.$rs->fields['oboid'].'&'.MYSID,
            'LOCATIONEDIT' => '?mod=patient_persalinan&&regpid='.$regpid.'&pid='.$pid.'&orvkid='.$orvkid.'&oboid='.$rs->fields['oboid'].'&action=edit&'.MYSID,
      'VTGL'    => $dp->isodate2string($rs->fields['tgl_salin']),
      'VTDK'    => $rs->fields['nama'],
      'VOBOID'  => $rs->fields['oboid'],
      'VUSER'   => $rs->fields['user'],
      'VFUNGSI' => $edit."&nbsp;&nbsp;".$fungsi,
      'VFUNGSII'  =>$view,
    ));
    $tpl->parseConcatDynamic('row');
    $rs->movenext();
    $no++;
  }
  
  $tpl->assign(array(
    'ADD'   => '<input class="btn btn-primary" type="button" name="button" value="'.$base->getLang('Tambah Tindakan').'" class="buttons" onClick="window.location=(\'?mod=patient_persalinan&regpid='.$regpid.'&pid='.$pid.'&orvkid='.$orvkid.'&action=new&'.MYSID.'\');">',
    'DLB'   => '<input class="btn btn-default" type="button" name="button2" value="'.$base->getLang('Data Kelahiran Bayi').'" class="buttons" onClick="window.location=(\'?mod=patient_kelahiran&regpid='.$regpid.'&orvkid='.$orvkid.'&pid='.$pid.'&'.MYSID.'\');">',
    'NO'    => $base->getLang("No"),
    'TGL'   => $base->getLang("Tanggal Tindakan"),
    'TDK'   => $base->getLang("Tindakan"),
    'FUNGSI'  => $base->getLang("Fungsi"),
    'ANDA_TIDAK_BISA_MENAMBAHKAN_RUANG_BERSALIN'    =>$base->getLang('Anda tidak bisa menambahkan ruang bersalin'),
    'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN' =>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
    'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'          =>$base->getLang('Silahkan hubungi bagian keuangan'),
  ));
  
  $this->tpl = $tpl;
  } /*}}}*/
  
  //erik tambah cek tarif
  function sub_persalinan_add_erik($base)/*{{{*/
  {
    //$base->db->debug = true;
  if($this->get_var('action')=='')
  {
    return '';
  }
  $tpl = $base->_get_tpl('patient_persalinan_add2.html');
  $tpl->assign('MY_ACT' , $this->get_var('action'));
  $tpl->defineDynamicBlock('row');
  $regpid = $this->get_var('regpid');
    $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
  
  if($this->get_var('status')=='ok')
  {
        $tpl->Assign('BODY','');
  }
  else
  {
    $tpl->Assign('BODY','');
  }
    
    //Disable form
    if($this->is_orderable($base,$regpid)==false)
    {
        $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
        $tpl->assign('VDISPLAY1',' style="display:none"');
        $tpl->assign('VDISPLAY2','');
    }
    else
    {
        $tpl->assign('VDISPLAY1','');
        $tpl->assign('VDISPLAY2',' style="display:none"');
    }
    
  $oboid = $this->get_var('oboid');
  if($oboid!='')
  {
    $where_oboid = " AND oboid=".$oboid;
  }
  else
  {
    $where_oboid = " AND oboid=-1";
  }
  $cek_edit1=$base->dbquery("select * from ob_order_alat where regpid='".$regpid."'".$where_oboid);
  $cek_edit2=$base->dbquery("select * from ob_order where regpid='".$regpid."'".$where_oboid);
  $edit = (!$cek_edit1->EOF  || !$cek_edit2->EOF )? TRUE : FALSE; 
  //isi session
  if ($edit && $this->get_var('act') == '')
  {
    $rs= $base->dbquery("select * from ob_order_alat where regpid='".$this->get_var('regpid')."'");
    while(!$rs->EOF)
    {
      $eqid[0]=$rs->fields['eqid'];
      $eqid[1]=$rs->fields['etid'];
      $eqid[2]=$rs->fields['numcount'];
      $eqid[3]=$rs->fields['doctor_id'];
      if (is_array($_SESSION['pers_alat'])) 
      {
                if(!in_array($eqid,$_SESSION['pers_alat'])) array_push($_SESSION['pers_alat'],$eqid);
      }
            else
            {
        $alat_arr[0]=$eqid;
        $_SESSION['pers_alat']=$alat_arr;
      }
        $rs->moveNext();
      } 
        $this->_fill_persalinan_alat($base,$tpl);
  }
  elseif(!$edit && $this->get_var('act') == '')
  {
    $tpl->assignDynamic('row',array(
    'DROP'  =>  '&nbsp;',
    'VNM_ALAT'  =>  '&nbsp;',
    'VCLASS'  =>  '&nbsp;',
    'VJML_ALAT' =>  '&nbsp;',
    'VNM_DOC' =>'&nbsp;'
    ));
      $tpl->parseConcatDynamic('row');          
  } 
    
    $tpl->Assign('MSG',$this->page_msg);
    $this->_fill_dynamic_aksi_or($base,$tpl,$edit,$view,$oboid);
    $this->_fill_static_aksi_or($base,$tpl,$edit,$view,$oboid);
  $tpl->assign(array(
  'VPID'       => $this->get_medical_record_id($this->get_var('pid')),
  'VNM_PASIEN' => $this->_get_patient_name($base,$this->get_var('pid')),
  'PHOTO'      =>  $this->show_person_photo($this->get_var('pid')),
  'VREGPID'  => $this->get_admit_id($this->get_var('regpid')),
  'Ya'         => $base->getLang('ya'),
  'Tidak'      => $base->getLang('tidak'),
  'Anastesi'   => $base->getLang('anastesi'),
  'Bidan'    => $base->getLang('Bidan'),
  'Dokter Spesialis'  =>$base->getLang('dokter spesialis'),
  'Dokter Umum'   =>$base->getLang('Dokter Umum'),
  'Tipe Anasthesi'  =>$base->getLang('Tipe Anasthesi'),
  'Nama Dokter'   =>$base->getLang('Nama Dokter'),
  'Harap isi dengan lengkap' => $base->getLang('Harap isi dengan lengkap'),
    'Tambah parameter baru' => $base->getLang('Tambah tindakan baru'),
    'VREGPID' => $regpid,
    'VIFIRM'  => $ifirm_id,
  ));

  if($this->get_var('act') == 'tambah_alat')
  {
    $eqid[0]=$this->get_var('eqid');
    $eqid[1]=$this->get_var('etid');
    $eqid[2]=$this->get_var('jml_alat');
    $eqid[3]=$this->get_var('doc_id');
    if (!$eqid) break;
    if($this->get_var('eqid') !='' && $this->get_var('jml_alat') !='')
    {
      if (is_array($_SESSION['pers_alat'])) 
      {
                if(!in_array($eqid,$_SESSION['pers_alat'])) array_push($_SESSION['pers_alat'],$eqid);
      } 
            else  
            {
        $alat_arr[0]=$eqid;
        $_SESSION['pers_alat']=$alat_arr;
      }
    }
    $this->_fill_persalinan_alat($base,$tpl);
  }
  if($this->get_var('act') == 'reset')
    {
        $_SESSION['pers_alat']='';
        unset($_SESSION['pers_alat']);
    }
  if($this->get_var('act') == 'ganti_pilihan')
  {
    if (is_array($_SESSION['pers_alat']))
        {         
      $this->_fill_persalinan_alat($base,$tpl);
    }
        elseif($this->get_var('jml_alat') !='')
        {
            $this->_fill_persalinan_alat($base,$tpl); 
    } 
        else
        {
            $this->_fill_persalinan_alat($base,$tpl);
        }
  }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_persalinan_view($base)
  {
    #$base->db->debug=true;
    $tpl = $base->_get_tpl('patient_persalinan_print.html');
    $regpid=$this->get_var('regpid');
    $pid=$this->get_var('pid');
    $oboid=$this->get_var('oboid');
    
     $sql="SELECT  a.*,date(tgl_bersalin) as tgl_salin,b.pjid,b.is_doctor,b.hcid,d.class_name,
                      (e.room_name||','||e.room_location)as room,
                      // c.nama as jenis_salin
              FROM  ob_order a
                    LEFT JOIN vpersalinan_tarif b ON b.prstid=a.prstid
                    LEFT JOIN vpersalinan_jenis c ON c.pjid=b.pjid
                    LEFT JOIN hotel_class d ON d.hcid=b.hcid
                    LEFT JOIN ob_room e ON e.obrid=a.obrid
              WHERE   a.oboid={$oboid}";
    $rs=$base->dbQuery($sql);
    $tpl->assign(array(
      'TGL_OR'      => $base->getLang('Tanggal Order'),
      'IS_DOC'      => $base->getLang('Nama Dokter/Bidan yang melakukan'),
      'DOKTER'      => $base->getLang('Nama Dokter/Bidan yang Melakukan'),
      'DOKTER_GANTI'    => $base->getLang('Nama Dokter Pengganti'),
      'ASISTEN'     => $base->getLang('Asisten'),
      'KELAS'       => $base->getLang('Kelas'),
      'RUANG_BERSALIN'  => $base->getLang('Ruang Bersalin'),
      'RUANG_OBSERVASI' => $base->getLang('Ruang Observasi'),
      'Nama Dokter'   => $base->getLang('Nama Dokter'),
      'LAHIR'       => $base->getLang('Melahirkan Bayi'),     
      'TIND'        => $base->getLang('Tindakan'),
      'VTGL'        => $rs->fields['tgl_bersalin'],
      'VDETAIL_JENIS'   => $rs->fields['jenis_salin'],
      'VDOKTER1'      => (($rs->fields['handle_by'] != '') && ($rs->fields['handle_by'] != 0))? $base->dbGetOne("SELECT name_real from person Where pid={$rs->fields['handle_by']}"): '',
      'VDOKTER1_GANTI'  => (($rs->fields['doc_ref'] != '') && ($rs->fields['doc_ref'] != 0))? $base->dbGetOne("SELECT name_real from person Where pid={$rs->fields['doc_ref']}"): '',
      'VDOKTER2'      => (($rs->fields['handle_by2'] != '') && ($rs->fields['handle_by2'] != 0))? $base->dbGetOne("SELECT name_real from person Where pid={$rs->fields['handle_by2']}"): '',
      'VLAHIR'      => ($rs->fields['is_born']=='t')?$base->getLang('YA'):$base->getLang('TIDAK'),
      'VKELAS'      => $rs->fields['class_name'],
      'VDOC_ANASTESI'   => ($rs->fields['doc_anastesi'] != '')? $base->dbGetOne("SELECT name_real from person Where pid={$rs->fields['doc_anastesi']}"): '',
      'VDOC_ANASTESI2'  => ($rs->fields['doc_anastesi2'] != '')? $base->dbGetOne("SELECT name_real from person Where pid={$rs->fields['doc_anastesi']}"): '',
      'TREATMENT_ANASTESI'=> ($rs->fields['pttid_anesthesi'] != '')? $base->dbGetOne("SELECT b.tdkname from poly_tdk_tarif a LEFT JOIN poly_tdk_list b on (a.ptiid=b.ptiid) Where pttid={$rs->fields['pttid_anesthesi']}"): '',
      'VPED_TREATMENT'  => ($rs->fields['pttid_pediatric'] != '')? $base->dbGetOne("SELECT b.tdkname from poly_tdk_tarif a LEFT JOIN poly_tdk_list b on (a.ptiid=b.ptiid) Where pttid={$rs->fields['pttid_pediatric']}"): '',
      'VDOC_RESUSITASI' => ($rs->fields['doc_res'] != '')? $base->dbGetOne("SELECT name_real from person Where pid={$rs->fields['doc_res']}"): '',
      'VDOC_RESUSITASI2'  => ($rs->fields['doc_res2'] != '')? $base->dbGetOne("SELECT name_real from person Where pid={$rs->fields['doc_res2']}"): '',
      'VRUANG'      => $rs->fields['room'],
      'VRUANG_OBSERVATION'=> ($rs->fields['obrid_observation'] != '') ? $base->dbGetOne("SELECT room_name from ob_room Where obrid={$rs->fields['obrid_observation']}"): '',
      'VDIAGNOSA' => ($rs->fields['icdid']==0)? $base->getLang('-') : $rs->fields['icdid'] ,
    ));
    $this->tpl = $tpl;
  }
  
function sub_persalinan_view_old($base)/*{{{*/
  {
    //$base->db->debug = true;
  if($this->get_var('action')=='')
  {
    return '';
  }
      $tpl = $base->_get_tpl('patient_persalinan_view.html');
    $tpl->assign('MY_ACT' , $this->get_var('action'));
    $tpl->defineDynamicBlock('row');
    $regpid = $this->get_var('regpid');
    
    if($this->get_var('status')=='ok')
    {
        $tpl->Assign('BODY','');
    
    }
      else
      {
      $tpl->Assign('BODY','');
    }
  if ($this->get_var('action')=='view'){
    $tpl->assign('VIEWW',' style="display:none"');
    $tpl->assign('VMSG','');
  }else {
    $tpl->assign('VIEWW','style="display:none"');
  }
    
    //Disable form
    if($this->is_orderable($base,$regpid)==false)
    {
      //$tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
      $tpl->assign('VDISPLAY1',' style="display:"');
      $tpl->assign('VDISPLAY2','none');
    }
    else
    {
      $tpl->assign('VDISPLAY1','');
      $tpl->assign('VDISPLAY2',' style="display:none"');
    }
    
    $oboid = $this->get_var('oboid');
    if($oboid!='')
    {
      $where_oboid = " AND oboid=".$oboid;
    }
    else
    {
      $where_oboid = " AND oboid=-1";
    }
    
    
    $cek_edit1=$base->dbquery("select * from ob_order_alat where regpid='".$this->get_var('regpid')."'".$where_oboid);
    $cek_edit2=$base->dbquery("select * from ob_order where regpid='".$this->get_var('regpid')."'".$where_oboid);
    $edit = (!$cek_edit1->EOF  || !$cek_edit2->EOF )? TRUE : FALSE; 
    
      
    //isi session
    if ($edit && $this->get_var('act') == '')
    {
      $rs= $base->dbquery("select * from ob_order_alat where regpid='".$this->get_var('regpid')."'");
      
      while(!$rs->EOF)
      {
        $eqid[0]=$rs->fields['eqid'];
        $eqid[1]=$rs->fields['etid'];
        $eqid[2]=$rs->fields['numcount'];
        $eqid[3]=$rs->fields['doctor_id'];
        
          if (is_array($_SESSION['pers_alat']) )  
            {
              if(!in_array($eqid,$_SESSION['pers_alat'])) array_push($_SESSION['pers_alat'],$eqid);
          } else  {
              $alat_arr[0]=$eqid;
              $_SESSION['pers_alat']=$alat_arr;
          }
        $rs->moveNext();
      } 

      
        $this->_fill_persalinan_alat($base,$tpl);
    }
    elseif(!$edit && $this->get_var('act') == '')
    {
    $tpl->assignDynamic('row',array(
              'DROP'  =>  '&nbsp;',
              'VNM_ALAT'  =>  '&nbsp;',
              'VCLASS'  =>  '&nbsp;',
              'VJML_ALAT' =>  '&nbsp;',
              'VNM_DOC' =>'&nbsp;'
                ));
            $tpl->parseConcatDynamic('row');
              
  } 
    
    $tpl->Assign('MSG',$this->page_msg);
    $this->_fill_dynamic_aksi_or($base,$tpl,$edit,$view,$oboid);
    $this->_fill_static_aksi_or($base,$tpl,$edit,$view,$oboid);
    
    $tpl->assign(array(
                  'VPID'  =>  $this->get_medical_record_id($this->get_var('pid')),
                  'VNM_PASIEN'  =>  $this->_get_patient_name($base,$this->get_var('pid')),
                  'PHOTO' =>  $this->show_person_photo($this->get_var('pid')),
                  'VREGPID' =>  $this->get_admit_id($this->get_var('regpid')),
                  'Harap isi dengan lengkap'=>$base->getLang('Harap isi dengan lengkap'),
                  'Ya'=>$base->getLang('ya'),
                  'Tidak'=>$base->getLang('tidak'),
                  'Anastesi'=>$base->getLang('anastesi'),
                  'Dokter Spesialis'  =>$base->getLang('dokter spesialis'),
                  'Dokter Umum'   =>$base->getLang('Dokter Umum'),
                  'Bidan'       =>$base->getLang('Bidan'),
                  'Tipe Anasthesi'  =>$base->getLang('Tipe Anasthesi'),
                  'Nama Dokter'   =>$base->getLang('Nama Dokter'),
                  ));

    if($this->get_var('act') == 'tambah_alat')
    {
      $eqid[0]=$this->get_var('eqid');
      $eqid[1]=$this->get_var('etid');
      $eqid[2]=$this->get_var('jml_alat');
      $eqid[3]=$this->get_var('doc_id');
      //$etid=$this->get_var('etid');
      if (!$eqid) break;
      if($this->get_var('eqid') !='' && $this->get_var('jml_alat') !='')
      {
        if (is_array($_SESSION['pers_alat'])) 
        {
              if(!in_array($eqid,$_SESSION['pers_alat'])) array_push($_SESSION['pers_alat'],$eqid);
        } else  {
              $alat_arr[0]=$eqid;
              $_SESSION['pers_alat']=$alat_arr;
        }
      }
        $this->_fill_persalinan_alat($base,$tpl);
    }
    
    if($this->get_var('act') == 'reset')
   {
      $_SESSION['pers_alat']='';
      unset($_SESSION['pers_alat']);
   }

    if($this->get_var('act') == 'ganti_pilihan')
    {
      if (is_array($_SESSION['pers_alat'])){          
        $this->_fill_persalinan_alat($base,$tpl);

      }else if($this->get_var('jml_alat') !=''){
          $this->_fill_persalinan_alat($base,$tpl);

        
      } else{
              $this->_fill_persalinan_alat($base,$tpl);


        }
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_persalinan_add($base)/*{{{*/
  {
    //$base->db->debug = true;
    if($this->get_var('action')=='')
    {
      return '';
    }
    
    $tpl = $base->_get_tpl('patient_persalinan_add.html');
    $tpl->assign('MY_ACT' , $this->get_var('action'));
    $tpl->defineDynamicBlock('row');
    $regpid = $this->get_var('regpid');
    $orvkid = $this->get_var('orvkid');
    $from   = $this->get_var('from');

    //echo $orvkid;

    if($this->get_var('status')=='ok')
    {
      $tpl->Assign('BODY','');    
    }
    else
    {
      $tpl->Assign('BODY','');
    }
    
    //Disable form
    if($this->is_orderable($base,$regpid)==false)
    {
      $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
      $tpl->assign('VDISPLAY1',' style="display:none"');
      $tpl->assign('VDISPLAY2','');
    }
    else
    {
      $tpl->assign('VDISPLAY1','');
      $tpl->assign('VDISPLAY2',' style="display:none"');
    }
    
    $oboid = $this->get_var('oboid');
    if($oboid!='')
    {
      $where_oboid = " AND oboid=".$oboid;
    }
    else
    {
      $where_oboid = " AND oboid=-1";
    }   
    
    $cek_edit1=$base->dbquery("select * from ob_order_alat where regpid='".$this->get_var('regpid')."'".$where_oboid);
    $cek_edit2=$base->dbquery("select * from ob_order where regpid='".$this->get_var('regpid')."'".$where_oboid);
    $edit = (!$cek_edit1->EOF  || !$cek_edit2->EOF )? TRUE : FALSE; 
        
    //isi session
    if ($edit && $this->get_var('act') == '')
    {
      $rs= $base->dbquery("select * from ob_order_alat where regpid='".$this->get_var('regpid')."'");
      
      while(!$rs->EOF)
      {
        $eqid[0]=$rs->fields['eqid'];
        $eqid[1]=$rs->fields['etid'];
        $eqid[2]=$rs->fields['numcount'];
        $eqid[3]=$rs->fields['doctor_id'];
        
        if (is_array($_SESSION['pers_alat']) )  
        {
          if(!in_array($eqid,$_SESSION['pers_alat'])) array_push($_SESSION['pers_alat'],$eqid);
        } 
        else  
        {
          $alat_arr[0]=$eqid;
          $_SESSION['pers_alat']=$alat_arr;
        }
        $rs->moveNext();
      } 
      
      
      $this->_fill_persalinan_alat($base,$tpl);
    }
    elseif(!$edit && $this->get_var('act') == '')
    {
      $tpl->assignDynamic('row',array(
      'DROP'  =>  '&nbsp;',
      'VNM_ALAT'  =>  '&nbsp;',
      'VCLASS'  =>  '&nbsp;',
      'VJML_ALAT' =>  '&nbsp;',
      'VNM_DOC' =>'&nbsp;'
      ));
      $tpl->parseConcatDynamic('row');
    
    } 
    
    $tpl->Assign('MSG',$this->page_msg);
    $this->_fill_dynamic_aksi_or($base,$tpl,$edit,$view,$oboid);
    $this->_fill_static_aksi_or($base,$tpl,$edit,$view,$oboid);


    

    
    $tpl->assign(array(
      'VPID'        =>  $this->get_medical_record_id($this->get_var('pid')),
      'VNM_PASIEN'    =>  $this->_get_patient_name($base,$this->get_var('pid')),
      'PHOTO'       =>  $this->show_person_photo($this->get_var('pid')),
      'VREGPID'     =>  $this->get_admit_id($this->get_var('regpid')),
      'Harap isi dengan lengkap'=>$base->getLang('Harap isi dengan lengkap'),
      'Ya'        =>$base->getLang('ya'),
      'Tidak'       =>$base->getLang('tidak'),
      'Anastesi'      =>$base->getLang('anastesi'),
      'Dokter Spesialis'  =>$base->getLang('dokter spesialis'),
      'Dokter Umum'   =>$base->getLang('Dokter Umum'),
      'Bidan'       =>$base->getLang('Bidan'),
      'Tipe Anasthesi'  =>$base->getLang('Tipe Anasthesi'),
      'Nama Dokter'   =>$base->getLang('Nama Dokter'),
      'VORVKID' => $orvkid,
      # 'VDIAGNOSA'=> '',
      'VFROM'   => $from,
    ));
    
    if($this->get_var('act') == 'tambah_alat')
    {
      $eqid[0]=$this->get_var('eqid');
      $eqid[1]=$this->get_var('etid');
      $eqid[2]=$this->get_var('jml_alat');
      $eqid[3]=$this->get_var('doc_id');
      //$etid=$this->get_var('etid');
      if (!$eqid) break;
      if($this->get_var('eqid') !='' && $this->get_var('jml_alat') !='')
      {
        if (is_array($_SESSION['pers_alat'])) 
        {
          if(!in_array($eqid,$_SESSION['pers_alat'])) array_push($_SESSION['pers_alat'],$eqid);
        } 
        else  
        {
          $alat_arr[0]=$eqid;
          $_SESSION['pers_alat']=$alat_arr;
        }
      }
      $this->_fill_persalinan_alat($base,$tpl);
    }
    
    if($this->get_var('act') == 'reset')
    {
      $_SESSION['pers_alat']='';
      unset($_SESSION['pers_alat']);
    }
    
    if($this->get_var('act') == 'ganti_pilihan')
    {
      if (is_array($_SESSION['pers_alat']))
      {         
        $this->_fill_persalinan_alat($base,$tpl);     
      }
      elseif($this->get_var('jml_alat') !='')
      {
        $this->_fill_persalinan_alat($base,$tpl);     
      }
      else
      {
        $this->_fill_persalinan_alat($base,$tpl); 
      }
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  

  function sub_ob_order_act($base)/*{{{*/
  { 
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true; # D E B U G
  
    $d = $this->get_var('d');
    $m = $this->get_var('m');
    $y = $this->get_var('y');
    $from = $this->get_var('from');
    $tstamp  = mktime(date('G'),0,0,$m,$d,$y);
    $tgl     = date('Y-m-d',$tstamp)." ".date('H:i:s');
    $tipe_persalinan     = intval($this->get_var('tipe_persalinan'));
    $pid     = intval($this->get_var('pid'));
    $regpid  = intval($this->get_var('regpid'));
    $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
    $peid    = intval($this->get_var('peid'));
    $doc_id  = $this->get_var('doc_id');
    $doc_res = $this->get_var('doc_res');
    $ass_id  = $this->get_var('ass_id');
    $pjid    = $this->get_var('pjid');
    $is_doc  = $this->get_var('is_doc');
    $hcid    = $this->get_var('hcid');
    $obrid   = $this->get_var('obrid');
    $doc_id_ganti = $this->get_var('doc_id_ganti');
    $doc_anastesi = $this->get_var('doc_anastesi');
    $modify_id    = $_SESSION['userdata']->pid; 
    $modify_time  = time();
    $create_id    = $_SESSION['userdata']->pid; 
    $treatment_anastesi = $this->get_var('treatment_anastesi');
    $treatment_anak     = $this->get_var('treatment_anak');
    $obrid_observation  = $this->get_var('obrid_observation');
    $orvkid = $this->get_var('orvkid');

    //CEK ORDER
    $cek_order = $base->dbGetOne("SELECT orvkid FROM ob_order_vk WHERE orvkid = ".$orvkid);
    if(!$cek_order)
    {
      die("<script>
            alert('".$base->getLang('Tambah tindakan gagal. Order telah dihapus')."');
            window.location.replace('?mod=list_pasien_operasi&ruang=vk');
          </script>");
    }
    //CEK ORDER

    $diag = $this->get_var('nama_diagnosa');

    $ppid = $this->get_var('ppid',0);

    //Query untuk mencari kelompok tarif dari perusahaan penjamin
    $fgid = $base->dbGetOne("SELECT c.fgid FROM regpatient a,insurance_firm b,firm_group c WHERE a.ifirm_id=b.ifirm_id AND b.fgid=c.fgid AND a.regpid={$regpid}");
    if($fgid=='')
    {
        $fgid=1; // Jika pasien umum, maka menggunakan tipe tarif standard
    }
    else
    {
        $fgid=$fgid;
    }
  
  $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl);

    //Query untuk pencarian kelompok tarif dari pelaksana treatment
    $ttid = $base->dbGetOne("SELECT ttid FROM list_dokter_perawat WHERE pid={$doc_id}");
    if($ttid=='')
    {
        $ttid=1; // Jika dokter/perawat/bidan yg tidak punya kelompok tarif, maka menggunakan tipe tarif standard
    }
    else
    {
        $ttid=$ttid;
    }
    //anasthesi
    if($doc_anastesi)
    {
        $ttid_anasthesi = $base->dbGetOne("SELECT ttid FROM list_dokter_perawat WHERE pid={$doc_anastesi}");
        if($ttid_anasthesi=='')
        {
            $ttid_anasthesi=1; // Jika dokter/perawat/bidan yg tidak punya kelompok tarif, maka menggunakan tipe tarif standard
        }
        else
        {
            $ttid_anasthesi=$ttid_anasthesi;
        }
    }
    //anak
    if($doc_res)
    {
        $ttid_anak = $base->dbGetOne("SELECT ttid FROM list_dokter_perawat WHERE pid={$doc_res}");
        if($ttid_anak=='')
        {
            $ttid_anak=1; // Jika dokter/perawat/bidan yg tidak punya kelompok tarif, maka menggunakan tipe tarif standard
        }
        else
        {
            $ttid_anak=$ttid_anak;
        }
    }
    // variable is_doc ini digunakan untuk pemisahan tarif jika treatment dilaksanakan oleh selain dokter (RS Sari Asih/BMC only)
    if($is_doc=='')
    {
        $addsql="";
    }
    else
    {
        $addsql="AND is_doctor='{$is_doc}'";
    }
    //Cek tarif untuk tindakan ANASTESI dari table poly_tdk_tarif
    //Kalau tidak ditemukan tarif di table poly_tdk_tarif, maka transaksi digagalkan.
    if($treatment_anastesi>0)
    {
        $sqlcek="SELECT pttid 
        FROM poly_tdk_tarif 
        WHERE ptiid={$treatment_anastesi} AND hcid={$hcid} AND ttid={$ttid_anasthesi} AND fgid={$fgid} AND 
            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
        ORDER BY periode_start DESC 
        LIMIT 1 ";
        $pttid_anastesi=$base->dbGetOne($sqlcek);
    
    // kalau ngga ada tarif coba cek tarif umum
        if($pttid_anastesi=="")
        {
      $sqlcek="SELECT pttid 
          FROM poly_tdk_tarif 
          WHERE ptiid={$treatment_anastesi} AND hcid={$hcid} AND ttid={$ttid_anasthesi} AND fgid=1 AND 
              periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
          ORDER BY periode_start DESC 
          LIMIT 1 ";
      $pttid_anastesi=$base->dbGetOne($sqlcek);
    }
    
        if($pttid_anastesi=="")
        {
            die("Transaction aborted, There's no charge master for <b>".$base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid='.$treatment_anastesi.'')."</b>. Class :<b>".$base->dbGetOne('SELECT class_name FROM hotel_class WHERE hcid='.$hcid.'')."</b>");
        }
        else
        {
            $treatment_anastesi=$pttid_anastesi;
        }
    }
    //Cek tarif untuk tindakan PEDIATRIC / RESUSITASI dari table poly_tdk_tarif
    //Kalau tidak ditemukan tarif di table poly_tdk_tarif, maka transaksi digagalkan.
    if($treatment_anak)
    {
    $sqlcek2="SELECT pttid 
        FROM poly_tdk_tarif 
        WHERE ptiid={$treatment_anak} AND hcid={$hcid} AND ttid={$ttid_anak} AND fgid={$fgid} AND 
            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
        ORDER BY periode_start DESC 
        LIMIT 1 ";    
        $pttid_anak=$base->dbGetOne($sqlcek2);
    
    // kalau ngga ada tarif coba cek tarif umum
        if($pttid_anak=="")
        {
      $sqlcek2="SELECT pttid 
          FROM poly_tdk_tarif 
          WHERE ptiid={$treatment_anak} AND hcid={$hcid} AND ttid={$ttid_anak} AND fgid=1 AND 
              periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
          ORDER BY periode_start DESC 
          LIMIT 1 ";    
      $pttid_anak=$base->dbGetOne($sqlcek2);
    }
    
        if($pttid_anak=="")
        {
            //last modified by icep 240711
            die("Transaction aborted, There's no charge master for <b>".$base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid='.$treatment_anak.'')."</b>. Class :<b>".$base->dbGetOne('SELECT class_name FROM hotel_class WHERE hcid='.$hcid.'')."</b>");
        }
        else
        {
            $pttid_anak = $pttid_anak;
        }
    }
    //Cek tarif untuk SEWA KAMAR VK DELIVERY dari table ob_room_tarif
    //Kalau tidak ditemukan tarif di table ob_room_tarif, maka transaksi digagalkan.
    if($obrid)
    {
			$sqlcek3="SELECT obrtid 
				FROM ob_room_tarif
				WHERE obrid={$obrid} AND hcid={$hcid} AND fgid={$fgid} AND 
					periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
				ORDER BY periode_start DESC 
				LIMIT 1 ";
			$tarif_ob_room=$base->dbGetOne($sqlcek3);
    
			// kalau ngga ada tarif coba cek tarif umum
			if($tarif_ob_room=="")
			{
				$sqlcek3="SELECT obrtid 
					FROM ob_room_tarif
					WHERE obrid={$obrid} AND hcid={$hcid} AND fgid=1 AND 
						periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
					ORDER BY periode_start DESC 
					LIMIT 1 ";
				$tarif_ob_room=$base->dbGetOne($sqlcek3);
			}
    
			if($tarif_ob_room=="")
			{
				die("Transaction aborted, There's no charge master for <b>".$base->dbGetOne('SELECT room_name FROM ob_room WHERE obrid='.$obrid.'')."</b>. Class <b>:".$base->dbGetOne('SELECT class_name FROM hotel_class WHERE hcid='.$hcid.'')."</b>");
			}
    }
        
    //Cek tarif untuk SEWA KAMAR OBSERVASI dari table ob_room_tarif
    //Kalau tidak ditemukan tarif di table ob_room_tarif, maka transaksi digagalkan.
    if($obrid_observation)
    {
        $sqlcek3="SELECT obrtid 
          FROM ob_room_tarif
          WHERE obrid={$obrid_observation} AND hcid={$hcid} AND fgid={$fgid} AND 
              periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
          ORDER BY periode_start DESC 
          LIMIT 1 ";
        $tarif_obs_room=$base->dbGetOne($sqlcek3);
    
    // kalau ngga ada tarif coba cek tarif umum
    if($tarif_obs_room=="")
        {
      $sqlcek3="SELECT obrtid 
            FROM ob_room_tarif
            WHERE obrid={$obrid_observation} AND hcid={$hcid} AND fgid=1 AND 
                periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
            ORDER BY periode_start DESC 
            LIMIT 1 ";
      $tarif_obs_room=$base->dbGetOne($sqlcek3);
    }
    
        if($tarif_obs_room=="")
        {
            die("Transaction aborted, There's no charge master for <b>".$base->dbGetOne('SELECT room_name FROM ob_room WHERE obrid='.$obrid_observation.'')."</b>. Class <b>:".$base->dbGetOne('SELECT class_name FROM hotel_class WHERE hcid='.$hcid.'')."</b>");
        }
    }

    //cek tarif persalinan
  $sql = "SELECT * 
      FROM vpersalinan_tarif 
      WHERE pjid={$pjid} and hcid={$hcid} AND ttid={$ttid} AND fgid={$fgid} {$addsql} AND 
          periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_jasa > 0 
      ORDER BY periode_start DESC 
      LIMIT 1 ";
  $rsv = $base->dbquery($sql);
    $prstid     = $rsv->fields['prstid'];
    $tarifnya_1 = $rsv->fields['tarif_jasa'];
    //echo "tarifnya:".$tarifnya_1." ifirm_id".$ifirm_id;
    if(((!$tarifnya_1)||($tarifnya_1<1))&&($ifirm_id!=""))
  {
        //jika tarifnya ga ada cek config dan fgidnya untuk standarkan -> erik
        if($fgid==1){
            $tindakan = $base->dbgetone("select tdkname from poly_tdk_list where ptiid=$pjid");
            die('<script language="javascript">alert("'.$tindakan." ".$base->getLang("Belum memiliki harga standar sesuai kelasnya. Cek Master Data.").'");history.go(-1);</script>');
        }
        /*
				//cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'vk_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("Settingan general setup config vk null, cek tarif gagal"); }
				*/
        
    $sql = "SELECT * 
        FROM vpersalinan_tarif 
        WHERE pjid={$pjid} and hcid={$hcid} AND ttid={$ttid} AND fgid=1 {$addsql} AND 
            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_jasa > 0 
        ORDER BY periode_start DESC 
        LIMIT 1 ";
      $rsv = $base->dbquery($sql);
        $prstid     = $rsv->fields['prstid'];
        $tarifnya_1 = $rsv->fields['tarif_jasa'];
        if((!$tarifnya_1)||($tarifnya_1<1))
      {
          $tindakan = $base->dbgetone("select tdkname from poly_tdk_list where ptiid=$pjid");
            die('<script language="javascript">alert("'.$tindakan." ".$base->getLang("Belum memiliki harga standar sesuai kelasnya. Cek Master Data.").'");history.go(-1);</script>');
        }
    }
    //add icep 160913, jika tarif menurut kelasnya tidak ada dan penjaminnya tidak ada maka :
    if(((!$tarifnya_1)||($tarifnya_1<1))&&($ifirm_id=="")){
        $tindakan = $base->dbgetone("select tdkname from poly_tdk_list where ptiid=$pjid");
            die('<script language="javascript">alert("'.$tindakan." ".$base->getLang("Belum memiliki harga standar sesuai kelasnya. Cek Master Data.").'");history.go(-1);</script>');
    }

    $record['prstid'] = $prstid;
  $record['regpid'] = $regpid;
  $record['hcid'] = $hcid;
  $record['handle_by'] = $doc_id;
  $record['doc_ref'] = $doc_id_ganti;
  $record['handle_by2']= $ass_id;
  $record['tgl_bersalin'] = $tgl;
  $record['modify_id'] = $modify_id;
  $record['modify_time'] = $modify_time;
  $record['is_born'] = $this->get_var('lahir');
  $record['obrid'] = $obrid;
  $record['obrid_observation'] = $obrid_observation;
  $record['data'] = @serialize($this->get_var('otdkids'));
    $record['pttid_anesthesi'] = $treatment_anastesi;
    $record['pttid_pediatric'] = $pttid_anak;
  $record['doc_anastesi'] = $this->get_var('doc_anastesi','null');
  $record['doc_anastesi2']= $this->get_var('doc_anastesi2','null');
  $record['doc_res'] = $this->get_var('doc_res','null');
  $record['doc_res2']= $this->get_Var('doc_res2','null');
  $record['tipe_anastesi'] = ($record['doc_anastesi']=='null') ? 'null' : $this->get_var('tipe_anastesi');
  $record['tipe_res'] = ($record['doc_res']=='null') ? 'null' : $this->get_var('tipe_res');   
  $record['tipe_persalinan'] = $tipe_persalinan;
  $record['orvkid'] = $orvkid;
  $record['icdid'] = $diag;

  $record['ppid'] = $ppid;
  
  define('ADODB_FORCE_NULLS',1);
  if ($this->get_var('act')=='drop_alat')
  {
    $rs = $base->dbquery("delete from ob_order_alat where obaid='".$this->get_var('obaid')."'");
    if($rs)
        {
            $_SESSION['pers_alat']='';
            unset($_SESSION['pers_alat']);
            die("<script language='javascript'>window.location.replace('?mod=patient_persalinan&pid=".$pid."&regpid=".$regpid."&status=ok&".MYSID."');</script>");
      }
        else
        {
            die('error'.$rs);
    }
    }

    if ($this->get_var('act')=='add')
  {
        $record['create_id'] = $_SESSION['userdata']->pid;
        //sql insert or_order
        $sql = "SELECT * FROM ob_order WHERE oboid= -1";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
        // die($sql);
        //$base->kcfg['soft_error'] = true;
        //gunakan transaction...
        $base->db->beginTrans();
        $ok = $base->dbquery($sql);
        if($ok && $peid!='')
    {
      $sql = "UPDATE perjanjian_ok_vk SET is_valid='t' WHERE peid=".$peid." AND tipe_operasi=2";
      $ok2 = $base->dbQuery($sql);
    }
    }
    
    if ($this->get_var('act')=='edit')
    {
        $oboid=intval($this->get_var('oboid'));
        $sql="DELETE FROM ob_order WHERE oboid=$oboid";
        $rs = $base->dbquery($sql);
        $record['create_id'] = $_SESSION['userdata']->pid;
        //sql insert or_order
        $sql = "SELECT * FROM ob_order WHERE oboid= -1";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
        $base->kcfg['soft_error'] = true;
        //gunakan transaction...
        $base->db->beginTrans();
        $ok = $base->dbquery($sql); 
    }
  
    if($base->db->debug == true)
    {
        $base->db->rollbackTrans();
        die('DEBUG'.$orvkid.$from);
    } 
    if ($ok)
    {
        $msg = $base->getLang('Data berhasil disimpan.');         
        $base->db->commitTrans();
        $base->kcfg['soft_error'] = false;
    }
    if (!$ok)
    {   
        $arrError = explode('||', $base->db->errormsg());
        $msg = $arrError[1];
        $this->page_msg = "sql: $sql ".$base->db->errormsg();                           
        $base->db->rollbackTrans();   
        $base->kcfg['soft_error'] = false;      
        $_SESSION['pers_alat']='';
        unset($_SESSION['pers_alat']);
        die('<script language="javascript">alert(\''.$msg.'\');   
        window.location.replace(\'?mod=patient_persalinan&pid='.$pid.'&regpid='.$regpid.'&status=ok&'.MYSID.'\');             
        </script>');        
        return '';  
    }
      
    /*if($this->get_var('lahir')=='t')
        die("<script language=\"javascript\">alert(\"".$msg."\");window.location.replace('?mod=aksi_kelahiran&aksi=add&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
    else*/
        // die("<script language=\"javascript\">alert(\"".$msg."\");window.location.replace('?mod=patient_persalinan&pid=".$pid."&regpid=".$regpid."&status=ok&".MYSID."');</script>");

        if($from == 'vk_mod')
        { 
          die("<script language=\"javascript\">
              alert('Data berhasil disimpan');
              window.opener.location.replace('?mod=list_pasien_operasi&ruang=vk&".MYSID."');
              window.location.replace('?mod=patient_persalinan&regpid=".$regpid."&orvkid=".$orvkid."&pid=".$pid."&".MYSID."');
            </script>");
        }
        else
        {
          die("<script language=\"javascript\">
              alert(\"".$msg."\");
              window.location.replace('?mod=patient_persalinan&pid=".$pid."&regpid=".$regpid."&orvkid=".$orvkid."&status=ok&".MYSID."');
            </script>");
        }

  }/*}}}*/

  function sub_pilih_bayi($base,&$mom_regpid,&$link)/*{{{*/
  {
      $tpl = $base->_get_tpl("patient_pilih_bayi.html");
      $tpl->definedynamicBlock('child');
      //$mom_regpid = @intval($this->get_var('regpid'));
      $list = $base->dbquery("select a.child_regpid,b.name_real from mom_child a,person b where a.childpid=b.pid and a.regpid='$mom_regpid'");
      $no=1;
      while(!$list->EOF)
      {
        $tpl->assignDynamic('child',array(
                'VNO'=>$no,
                'VNAMA_BAYI' =>"<a href=\"?mod=".$link."&regpid=".$mom_regpid."&child_regpid=".$list->fields['child_regpid']."&pilih_bayi=t&".SID."\" onClick=\"newWindow(this.href,'window','400','400','no');return false;\">".$list->fields['name_real']."</a>"
                  ));
        $tpl->parseConcatDynamic('child');
        $list->moveNext();
        $no++;
      }
  
      $this->tpl =$tpl;
  }/*}}}*/

  function sub_patient_laporan_persalinan($base)/*{{{*/
  {
    
    $tpl = $base->_get_tpl("patient_lap_rrpp.html");
    $tpl->definedynamicBlock('child1');
    $d = new dateparse;
    $mom_regpid = @intval($this->get_var('regpid'));
    
    // its just 4 header
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
    $address =  $base->dbGetOne("select data from configs where confname='company_address'");
    $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
    $city    =  $base->dbGetOne("select data from configs where confname='city'");
    $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
    
    // cek apakah ada data bayi
    $cek = $base->dbquery("select child_regpid from mom_child where regpid='$mom_regpid'");
    if($cek->fields['child_regpid'] == '')
    {
      $tpl = $base->_get_tpl("patient_lap_rrpo_err.html");
      $this->errmsg = "".$base->getLang('Tidak Ada Data Bayi').".. ! ";
      $tpl->assign(array(
            'ERROR_MSG' => $this->errmsg,
            'VCOMPANY'  => $base->getLang($company),
            'VADDRESS'  => $base->getLang($address),
            'PHONEFAX'  => $base->getLang('Phone/Fax'),
            'VPHONE'  => $phone,
            'VCITY' => $city,
            'VPROV' => $base->getLang($provinsi),
      ));
      $this->tpl = $tpl;
      return ;
    }
    
    $hit_bayi = $base->dbgetOne("select count(child_regpid) from mom_child where regpid='$mom_regpid'");
    
    if ($hit_bayi > 1 && $this->get_var('pilih_bayi') =='')
    {
        $link = "patient_laporan_persalinan";
        return $this->sub_pilih_bayi($base,$mom_regpid,$link);
    }
    
    $button = "<input type=\"button\" value =\"Print\" class=\"buttons\" onclick=\"printPage();\">   ";
    if($hit_bayi > 1)
    {
     $button .= "<input type=\"button\" value =\"".$base->getLang('kembali')."\" class=\"buttons\" onclick=\"window.history.back();\">";
    }
    else
    {
     $button .= "<input type=\"button\" value =\"".$base->getLang('Tutup')."\" class=\"buttons\" onclick=\"window.close();\">";
    }

    $child_regpid = @intval($this->get_var('child_regpid'));
    if($child_regpid ==''){
      $child_regpid=$base->dbgetone("select child_regpid from mom_child where regpid='$mom_regpid'");
    }
    // edited from data bayi
    $data_anak = "select (myconcats(a.name_real,a.name_marga))as nama,AGE(cast(cast(a.date_birth as text) as timestamp)) as umur,a.sex,b.religion,b.citizenship,a.referrer_dr,a.doctor_id,b.ethnic_orig,a.regpid,(select 'Ruang '||room_nr||', '||room_location from hotel_room where hrid=a.hrid)as lokasi,a.reg_date,a.discharge_date,(myconcats(a.addr_str,a.kabupaten))as alamat from vregpatient a,person b where a.pid=b.pid and regpid='$child_regpid' ";
    $rs = $base->dbquery($data_anak);
    $today = getdate();

    $tpl->assign(array(
            'VCOMPANY'  => $base->getLang($company),
            'VADDRESS'  => $base->getLang($address),
            'PHONEFAX'  => $base->getLang('Phone/Fax'),
            'VPHONE'  => $phone,
            'VCITY' => $city,
            'VPROV' => $base->getLang($provinsi),
    
                  'BUTTON'=>$button,
                  'VNAMA'=>$rs->fields['nama'],
                  'VUMUR'=>str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umur'])))),
                  'VJK'=>$this->get_sex($rs->fields['sex']), 
                  'VSK'=>$rs->fields['ethnic_orig'], 
                  'VAGAMA'=>$rs->fields['religion'], 
                  'VWHO'=>$rs->fields['referrer_dr'], 
                  'VNORM'=>$this->get_admit_id($rs->fields['regpid']), 
                  'VLANTAI'=>$rs->fields['lokasi'], 
                  'VTGLIN'=>$d->isodate2string(substr($rs->fields['reg_date'],0,10)), 
                  'VTGLOUT'=>$rs->fields['discharge_date'], 
                  'VDOCTOR'=>$this->_get_doctor_name($base,$rs->fields['doctor_id']), 
                  'VADDR'=>$rs->fields['alamat'],
                  'VDATE'=>$today['mday'],
                  'VMONTH'=>$today['month'],
                  'VYEAR'=>$today['year']
                      ));
    
    
    $query_child =($child_regpid !='' )? "and child_regpid='$child_regpid'" : "";

    $sql_bayi = "select a.*,b.*,c.date_birth,c.sex from ob_order a LEFT JOIN mom_child b ON b.oboid=a.oboid LEFT JOIN person c ON b.childpid=c.pid where a.regpid=b.regpid and b.regpid='$mom_regpid' ".$query_child;
    $rs=$base->dbquery($sql_bayi);//echo $sql_bayi;
    
    $minute= ($rs->fields['date_minute']=='0')? "00":$rs->fields['date_minute'];
    $tpl->assign(array(
              'VTGL_LHR'=>$d->isodate2string($rs->fields['date_birth']), 
              'VJAM_LHR'=>$rs->fields['date_hour'].':'.$minute,
              'VSEX_BAYI'=>$this->get_sex($rs->fields['sex']),
              'VBERAT_BAYI'=>$rs->fields['berat']*100,
              'VPJG_BAYI'=>$rs->fields['panjang'],
              'VLK_KEPALA'=>$rs->fields['lk_kepala'],
              'VDOKTER'=>($rs->fields['handle_by']!='')?$this->_get_doctor_name($base,$rs->fields['handle_by']):'',
                  ));

    //".................."

    $this->tpl = $tpl;
  }/*}}}*/

    function sub_patient_laporan_persalinan_r2po($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("patient_lap_rrpo.html");
    $d = new dateparse;
    $mom_regpid = $this->get_var('regpid'); 

    $cek = $base->dbquery("select child_regpid from mom_child where regpid='$mom_regpid'");
    // just 4 header
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
    $address =  $base->dbGetOne("select data from configs where confname='company_address'");
    $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
    $city    =  $base->dbGetOne("select data from configs where confname='city'");
    $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");    

    if($cek->fields['child_regpid'] == '')
    {
      $tpl = $base->_get_tpl("patient_lap_rrpo_err.html");
      $this->errmsg = "".$base->getLang('Tidak Ada Data Bayi').".. ! ";
      $tpl->assign(array(
        'ERROR_MSG' => $this->errmsg,
        'VCOMPANY'  => $base->getLang($company),
        'VADDRESS'  => $base->getLang($address),
        'PHONEFAX'  => $base->getLang('Phone/Fax'),
        'VPHONE'  => $phone,
        'VCITY' => $city,
        'VPROV' => $base->getLang($provinsi),     
      ));
      $this->tpl = $tpl;
      return ;
    }

    $hit_bayi = $base->dbgetOne("select count(child_regpid) from mom_child where regpid='$mom_regpid'");
    
    if ($hit_bayi > 1 && $this->get_var('pilih_bayi') =='')
    {  
        $link = "patient_laporan_persalinan_r2po";
        return $this->sub_pilih_bayi($base,$mom_regpid,$link);
    }

    $button = "<input type=\"button\" value =\"Print\" class=\"buttons\" onclick=\"printPage();\">   ";
    if($hit_bayi > 1)
    {
     $button .= "<input type=\"button\" value =\"".$base->getLang('kembali')."\" class=\"buttons\" onclick=\"window.history.back();\">";
    }
    else
    {
     $button .= "<input type=\"button\" value =\"".$base->getLang('Tutup')."\" class=\"buttons\" onclick=\"window.close();\">";
    }

    $child_regpid = @intval($this->get_var('child_regpid'));
    if($child_regpid ==''){
      $child_regpid=$base->dbgetone("select child_regpid from mom_child where regpid='$mom_regpid'");
    }
    $data_anak = "select (myconcats(a.name_real,a.name_marga))as nama,AGE(cast(cast(a.date_birth as text) as timestamp)) as umur,a.sex,b.religion,b.citizenship,a.referrer_dr,a.doctor_id,b.ethnic_orig,a.regpid,(select 'Ruang '||room_nr||', '||room_location from hotel_room where hrid=a.hrid)as lokasi,a.reg_date,a.discharge_date,(myconcats(a.addr_str,a.kabupaten))as alamat from vregpatient a,person b where a.pid=b.pid and regpid='$child_regpid' ";
    $rs = $base->dbquery($data_anak);
    $today = getdate();

    $tpl->assign(array(
            'VCOMPANY'  => $base->getLang($company),
            'VADDRESS'  => $base->getLang($address),
            'PHONEFAX'  => $base->getLang('Phone/Fax'),
            'VPHONE'  => $phone,
            'VCITY' => $city,
            'VPROV' => $base->getLang($provinsi),
    
                  'BUTTON' =>$button,
                  'VNAMA'=>$rs->fields['nama'],
                  'VUMUR'=>str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umur'])))),
                  'VJK'=>$this->get_sex($rs->fields['sex']), 
                  'VSK'=>$rs->fields['ethnic_orig'], 
                  'VAGAMA'=>$rs->fields['religion'], 
                  'VWHO'=>$rs->fields['referrer_dr'], 
                  'VNORM'=>$this->get_admit_id($rs->fields['regpid']), 
                  'VLANTAI'=>$rs->fields['lokasi'], 
                  'VTGLIN'=>$d->isodate2string(substr($rs->fields['reg_date'],0,10)), 
                  'VTGLOUT'=>$rs->fields['discharge_date'], 
                  'VDOCTOR'=>$this->_get_doctor_name($base,$rs->fields['doctor_id']), 
                  'VADDR'=>$rs->fields['alamat'],
                  'VDATE'=>$today['mday'],
                  'VMONTH'=>$today['month'],
                  'VYEAR'=>$today['year']
                      ));
    
    $query_child =($child_regpid !='' )? "and child_regpid='$child_regpid'" : "";

    $sql_bayi = "select a.*,b.*,c.date_birth,c.sex from ob_order a LEFT JOIN mom_child b ON b.oboid=a.oboid LEFT JOIN person c ON b.childpid=c.pid where a.regpid=b.regpid and b.regpid='$mom_regpid'".$query_child;
    $rs=$base->dbquery($sql_bayi);
    $minute= ($rs->fields['date_minute']=='0')? "00":$rs->fields['date_minute'];
    $tpl->assign(array(
              'VTGL_LHR'=>$d->isodate2string($rs->fields['date_birth']), 
              'VJAM_LHR'=>$rs->fields['date_hour'].':'.$minute,
              'VSEX_BAYI'=>$this->get_sex($rs->fields['sex']),
              'VBERAT_BAYI'=>$rs->fields['berat']*100,
              'VPJG_BAYI'=>$rs->fields['panjang'],
              'VLK_KEPALA'=>$rs->fields['lk_kepala'],
              'VDOKTER'=>($rs->fields['handle_by']!='')?$this->_get_doctor_name($base,$rs->fields['handle_by']):'',
                  ));

    $this->tpl = $tpl;
  }/*}}}*/

  //==============================private==================
 
  function _fill_persalinan_alat($base,&$tpl)/*{{{*/
  {
    $dt=new DateParse;
    $d = $this->get_var('d');
    if (!$d)  $d=date('d');
    $m = $this->get_var('m');
    if (!$m)  $m=date('m');
    $y = $this->get_var('y');
    if (!$y)  $y=date('Y');
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);
    
    if(is_array($_SESSION['pers_alat']))
    {
      foreach ($_SESSION['pers_alat'] AS $v)
      {
        //die($eqid[0].'');
        $eqid=intval($v[0]);
        $etid=intval($v[1]);
        $jml_alat=intval($v[2]);
        $doc_id=intval($v[3]);

        $drop = '<img src="images/icon/drop.jpg" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Persalinan').' !" class="curimg" onclick="drop_dokter('.$eqid.');">';
        $nm_alat = $base->dbgetOne("select longname from equipment where eqid='$eqid'");
        $nm_kls = $base->dbgetOne("SELECT a.class_name,c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' and etid='$etid'");
        $obaid= $base->dbgetOne("select obaid from ob_order_alat where eqid='$eqid' and etid='$etid' and regpid='".$this->get_var('regpid')."'");
        $drop = '<img src="images/icon/drop.jpg" border=0 align="absmiddle" alt="Hapus alat '.$nm_alat.'" class="curimg" onclick="drop_alat('.$obaid.');">';
        $nm_doc = ($doc_id !='')? $this->_get_doctor_name($base,$doc_id): '';

        $tpl->assignDynamic('row',array(
              'DROP'=>$drop,
              'VNM_ALAT'  => $nm_alat,
              'VCLASS'  =>  $nm_kls,
              'VJML_ALAT' =>  $jml_alat,
              'VNM_DOC' =>  $nm_doc
              ));
        $tpl->parseConcatDynamic('row');
      }
    }else{
        $tpl->assignDynamic('row',array(
              'DROP'  =>  '&nbsp;',
              'VNM_ALAT'  =>  '&nbsp;',
              'VCLASS'  =>  '&nbsp;',
              'VJML_ALAT' =>  '&nbsp;',
              'VNM_DOC' =>'&nbsp;'
                ));
            $tpl->parseConcatDynamic('row');

    }

  }/*}}}*/

  function _fill_dynamic_aksi_or($base,&$tpl,&$edit,&$view,&$oboid)/*{{{*/
  {
    $regpid = $this->get_var('regpid');
    $pid  = $this->get_var('pid');
    $peid = $this->get_var('peid');
    $orvkid = $this->get_var('orvkid');
    $dp = new dateparse;
    
    $fgid = $base->dbgetone("SELECT b.fgid FROM regpatient a,insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = ".$regpid);
    
    if($fgid=='')
    {
      $fgid = 1;
    }
    
    //$base->db->debug = true;
    //set/get data
    if(empty($this->P))
    {
      if(!$edit)//add
      {       
        if($peid!='')
        {
          $sql = "SELECT obrid,DATE(tgl_operasi) AS tgl_operasi FROM perjanjian_ok_vk WHERE peid=".$peid."";
          $rs_op = $base->dbQuery($sql);
          $tgl_op = $rs_op->fields['tgl_operasi'];
          $tgl_op_exp = explode("-",$tgl_op);
          $d = $tgl_op_exp[2];
          $m = $tgl_op_exp[1];
          $y = $tgl_op_exp[0];
          $obrid = $rs_op->fields['obrid'];
        }
        else
        {
          $d = date('d');
          $m = date('m');
          $y = date('Y');
        }

        $doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=".$regpid);
        $is_inpatient = $base->dbGetOne("SELECT a.is_inpatient FROM regpatient a WHERE a.regpid=".$regpid);

        $hcid = $base->dbGetOne("SELECT hcid FROM ob_order_vk WHERE regpid = ".$regpid);
        if ($hcid == '') $hcid = $this->get_patient_default_hcid($base, $regpid);

            /*
        $disp_tr_anas_1  = "none";
        $disp_tr_resus_1 = "none";
        $dis_doc_anas    = "disabled";
        $dis_doc_anas2   = "disabled";
        $dis_doc_resus   = "disabled";
        $dis_doc_resus2  = "disabled";
          */
      }

      if($edit)//get them from db
      { 
        //$sql = "SELECT  a.*,date(tgl_bersalin) as tgl_salin,b.pjid,b.is_doctor,b.hcid,d.class_name,
        //    (e.room_name||','||e.room_location)as room, c.nama as jenis_salin
        //    FROM  ob_order a,vpersalinan_tarif b,vpersalinan_jenis c,hotel_class d,ob_room e ";
        //$sql .= "WHERE  c.pjid=b.pjid AND b.prstid=a.prstid AND d.hcid=b.hcid AND e.obrid=a.obrid AND a.oboid=".$oboid;
        //echo $sql;
        $sql="SELECT  a.*,date(tgl_bersalin) as tgl_salin,b.pjid,b.is_doctor,b.hcid,d.class_name,
                      (e.room_name||','||e.room_location)as room,
                      c.nama as jenis_salin
              FROM  ob_order a
                    LEFT JOIN vpersalinan_tarif b ON b.prstid=a.prstid
                    LEFT JOIN vpersalinan_jenis c ON c.pjid=b.pjid
                    LEFT JOIN hotel_class d ON d.hcid=b.hcid
                    LEFT JOIN ob_room e ON e.obrid=a.obrid
              WHERE   a.oboid={$oboid}";
        $rs  = $base->dbQuery($sql);
        $tgl_salin = explode("-",$rs->fields['tgl_salin']);
        $d    = $tgl_salin[2];
        $m    = $tgl_salin[1];
        $y    = $tgl_salin[0];
        $pjid   = $rs->fields['pjid'];
        $is_doc = $rs->fields['is_doctor'];
        $doc_id = $rs->fields['handle_by'];
        $doc_id_ganti = $rs->fields['doc_ref'];
        $ass_id = $rs->fields['handle_by2'];
        $hcid   = $rs->fields['hcid'];
        $obrid  = $rs->fields['obrid'];
        $obrid_observation = $rs->fields['obrid_observation'];
        $is_born = $rs->fields['is_born'];
        $treatment_anastesi = $rs->fields['pttid_anesthesi'];
        $tipe_anastesi = $rs->fields['tipe_anastesi'];
        $doc_anastesi = $rs->fields['doc_anastesi'];
        $doc_anastesi2 = $rs->fields['doc_anastesi2'];
        $treatment_anak = $rs->fields['pttid_pediatric'];
        $tipe_res = $rs->fields['tipe_res'];
        $doc_res = $rs->fields['doc_res'];
        $doc_res2= $rs->fields['doc_res2'];
        $tipe_persalinan = $rs->fields['tipe_persalinan'];

        $vdiagnosa = $rs->fields['icdid'];

      /*  
        if($rs->fields['doc_anastesi']=='')$disp_tr_anas_1 = "none";
        if($rs->fields['doc_res']=='')$disp_tr_resus_1 = "none";
        if($rs->fields['doc_anastesi']=='')
        {
          $dis_doc_anas = "disabled";
          $dis_doc_anas2="disabled";
        }
        if($rs->fields['doc_res']=='')
        {
          $dis_doc_resus = "disabled";
          $dis_doc_resus2 = "disabled";
        }
        */
      } 
    }
    else//ambil dari posted variable
    {
      $d = $this->P['d'];
      $m = $this->P['m'];
      $y = $this->P['y'];
      $pjid = $this->P['pjid'];
      $is_doc = $this->P['is_doc'];
      $doc_id = $this->P['doc_id'];
      $doc_id_ganti = $this->P['doc_id_ganti'];
      $ass_id = $this->P['ass_id'];
      $hcid = $this->P['hcid'];
      $obrid = $this->P['obrid'];
      $obrid_observation = $this->P['obrid_observation'];
      $is_born = $this->P['lahir'];
      $treatment_anastesi = $this->P['treatment_anastesi'];
      $tipe_anastesi = $this->P['tipe_anastesi'];
      $doc_anastesi = $this->P['doc_anastesi'];
      $doc_anastesi2= $this->P['doc_anastesi2'];
      $treatment_anak = $this->P['treatment_anak'];  
      $tipe_res = $this->P['tipe_res'];
      $doc_res = $this->P['doc_res'];
      $doc_res2 = $this->P['doc_res2'];
      $tipe_persalinan = $this->P['tipe_persalinan'];

      $vdiagnosa = $this->P['nama_diagnosa'];
    /*  
      if($doc_anastesi=='')$disp_tr_anas_1 = "none";
      if($doc_res=='')$disp_tr_resus_1 = "none";      
      if($doc_anastesi=='')$dis_doc_anas = "disabled";
      if($doc_res=='')$dis_doc_anas = "disabled";
    */
    }
    // start processing data
    if(!$edit) $add = true;
    if($edit && $view) $view = true;
    if($edit && !$view) $edit = true;

    if($add || $edit)
    {
      // tanggal bersalin
      $tgls  = '<select name="d" class="textbox" style="width:50px">'.$dp->get_combo_option_date($d)."</select>";
      $tgls .= '<select name="m" class="textbox" style="width:150px">'.$dp->get_combo_option_month_long($m)."</select>";
      $tgls .= '<select name="y" class="textbox" style="width:80px">'.$dp->get_combo_option_year($y,$y-1,$y+1)."</select>";     

      if ($pjid == "") 
        {
          if($orvkid != '')
            $rs_pjid = $base->dbquery("SELECT a.pjid, a.ppid FROM ob_order_vk a WHERE a.regpid = ".$regpid." AND orvkid = ".$orvkid);
          else
            $rs_pjid = $base->dbquery("SELECT a.pjid, a.ppid FROM ob_order_vk a WHERE a.regpid = ".$regpid);

          $pjid = $rs_pjid->fields['pjid'];
          $ppid = $rs_pjid->fields['ppid'];
        }

      //combo kelas/jenis persalinan
      //pau:2007-12-02: req firman filter
      $sql1 = "SELECT   a.nama,a.pjid
              FROM  vpersalinan_jenis a
              --WHERE   a.pjid in(SELECT pjid FROM vpersalinan_tarif WHERE fgid = ".$fgid.") 
						  WHERE a.ptsid = 7 AND a.is_del IS FALSE
              ORDER BY a.nama";
      $rs1 = $base->dbQuery($sql1);
      //if($_SESSION['userdata']->pid==1) echo "<pre>".$sql1."</pre>";
      $onchange = "onChange=\"ubah_value(this.form);\"";
      //$vdetail_jenis = $rs1->getMenu2('pjid',$pjid,true,false,0,'class="textbox" '.$onchange);
      $vdetail_jenis = $rs1->getMenu2('pjid',$pjid,true,false,0,'class="textbox" id="pjid"');
      
      //dokter / bidan
      #cek pelaksana
      if($pjid != '')
      {
        $sql_jum_doc = "SELECT 
              (SELECT count(is_doctor) as doc FROM vpersalinan_tarif WHERE is_doctor='t' AND pjid=".$pjid.") as count_doc
              ,(SELECT count(is_doctor) as bid FROM vpersalinan_tarif WHERE is_doctor='f' AND pjid=".$pjid.") as count_bid
              ";        
        $rs_jum_doc = $base->dbQuery($sql_jum_doc);
        $jum_doc = $rs_jum_doc->fields['count_doc'];
        $jum_bid = $rs_jum_doc->fields['count_bid'];
        if($jum_doc > 0 && $jum_bid == 0) $is_doc = 't';
        if($jum_doc == 0 && $jum_bid > 0) $is_doc = 'f';        
      }
      else $is_doc = '';      
      
      $check1 = $check2 = "";
      if($is_doc == 't') $check1 = 'checked';
      if($is_doc == 'f') $check2 = 'checked';
      $onclick = "onClick=\"ubah_value(this.form);\"";
      $vis_doc = '<input type="radio" name="is_doc" value="t" '.$check1.' '.$onclick.'>'.$base->getLang('dokter').'
            <input type="radio" name="is_doc" value="f" '.$check2.' '.$onclick.'>'.$base->getLang('bidan').'
            ';
      
      //nama pelaksana
      if($is_doc == '')
      {
        $sql_p = "SELECT nama,pid FROM list_dokter_perawat WHERE is_dead='f' AND is_discharged='f'";
      }
      else
      {
        if($is_doc == 't')
        {
          $sql_p = "SELECT nama,pid FROM list_dokter WHERE is_dead='f' AND is_discharged='f'";
        }
        else
        {
          $sql_p = "SELECT nama,pid FROM list_perawat WHERE is_dead='f' AND is_discharged='f' ORDER BY nama";
        }
      }
      
      $sql_p = "SELECT a.nama, a.pid
          FROM list_dokter a
          INNER JOIN emp b ON b.pid = a.pid
          INNER JOIN doctor_dept c ON c.empid = b.empid
          INNER JOIN department d ON d.did = c.did
          WHERE a.is_dead = 'f' AND a.is_discharged = 'f' AND d.dept_code = 'kandungan'
          ORDER BY a.nama";
      $rs_pelaksana = $base->dbQuery($sql_p);     
      $vpelaksana = $rs_pelaksana->getMenu2('doc_id',$doc_id,true,false,0,'class="textbox" id="doc_id"');
      
      // ---------------- Dokter Pengganti
      $rs_pelaksana_ganti = $base->dbQuery($sql_p);
      $vpelaksana_ganti = $rs_pelaksana_ganti->getMenu2('doc_id_ganti',$doc_id_ganti,true,false,0,'class="textbox" id="doc_id_ganti"');
      
      // ---------------- Asisten Dokter
      $sql_p = "SELECT nama, pid FROM list_dokter_perawat WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY nama";
      $rs_pelaksana2 = $base->dbQuery($sql_p);
      $vpelaksana2 = $rs_pelaksana2->getMenu2('ass_id',$ass_id,true,false,0,'class="textbox" id="ass_id"');
      
      //kelas hotel
      if($pjid!='') $and_pjid = "and pjid=".$pjid;
      if($is_doc!='') $and_is_doctor = "and is_doctor='".$is_doc."'";
      if($pjid!='' || $is_doc!='')
        $sql_add_class = "WHERE hcid in (select hcid from vpersalinan_tarif where 1=1 ".$and_pjid." ".$and_is_doctor.")";
      
      $sql_class = "SELECT  class_name,hcid 
              FROM  hotel_class
              $sql_add_class 
	      ORDER BY hcid";
//myprint_r($sql_class);
      $rs_class = $base->dbQuery($sql_class);     
      $vkelas = $rs_class->getMenu2('hcid', $hcid,true,false,0,'class="textbox" id="hcid"');
      
      //utk ruang bersalin
      $sql_ruang = "SELECT room_name as room,obrid FROM ob_room WHERE type=1 ORDER BY obrid";
      $rs_ruang = $base->dbquery($sql_ruang);
      $vruang = $rs_ruang->getMenu2('obrid',$obrid,true,false,0,'class="textbox" id="obrid"');  
      
      //Untuk Ruang Observasi
      $sql_observation = "SELECT room_name AS room,obrid FROM ob_room WHERE type=2 ORDER BY obrid";
      $rs_observation = $base->dbQuery($sql_observation);
      $vruang_observation = $rs_observation->getMenu2('obrid_observation',$obrid_observation,true,false,0,'class="textbox" id="obrid_observation"');
      //melahirkan
      if($is_born=='t') $check_born_t = 'checked';
      if($is_born=='f') $check_born_f = 'checked';      
      if($tipe_anastesi=='1') $ta_1 = 'checked';      
      if($tipe_anastesi=='2') $ta_2 = 'checked';  
      if($tipe_anastesi=='3') $ta_3 = 'checked';    
      if($tipe_res=='1') $tr_1 = 'checked';     
      if($tipe_res=='2') $tr_2 = 'checked';     
      if($tipe_res=='3') $tr_3 = 'checked';     
      
      //link_bayi & tindakan still empty
      $link_bayi = "";
      $tind = "";     
      
      $add_url = "&change=yes";
    }
    if($is_born=='t') 
    {
      $link_bayi = "<input class=\"buttons\" type=\"button\" name=\"Button\" value=\"".$base->getLang('Isi Data Bayi')."\" onclick=\"location.replace('?mod=patient_kelahiran&regpid=".$regpid."&pid=".$pid."&".MYSID."')\">";        
    }
    
    // --------------- ANASTESI
    //$selected_anastesi berfungsi untuk selected drop-down pada mode edit
    if($treatment_anastesi=="")
    {
      $selected_anastesi="";
    }
    elseif($treatment_anastesi==-1)
    {
      $selected_anastesi=-1;
    }
    else
    {
      $selected_anastesi=$base->dbGetOne("SELECT a.ptiid FROM poly_tdk_list a,poly_tdk_tarif b WHERE a.ptiid=b.ptiid AND b.pttid={$treatment_anastesi}");
    }
  
    // Hardcoded query [ANMINOR] dibawah dimaksudkan untuk pilihan tindakan anasthesi yang tarifnya variable, tergantung dari jasa dokter pelaksana
  $ptsid_list = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'ob_anastesi_ptsid'");
  if($ptsid_list=='') $ptsid_list = 105;  
    $sql_treatment_anastesi = "/* (SELECT '[ANMINOR] ANESTESI CURETAGE, HYDROTUBASI, AFF IUD/TINDAKAN MINOR'::text,-1::integer)
                              UNION ALL */
                              (SELECT a.tdkname,a.ptiid 
                 FROM poly_tdk_list a, poly_tdk_list_sub b
                 WHERE a.ptiid = b.ptiid AND b.ptsid IN (".$ptsid_list.") AND a.is_del IS FALSE
                 ORDER BY UPPER(a.tdkname)) ";
                 
    $rs_treatment_anastesi = $base->dbQuery($sql_treatment_anastesi);
    $treatment_anastesi = $rs_treatment_anastesi->getMenu2('treatment_anastesi',$selected_anastesi,true,false,0,'class="textbox" id="treatment_anastesi"');

    $sql_anastesi = "SELECT a.nama, a.pid
          FROM list_dokter a
          INNER JOIN emp b ON b.pid = a.pid
          INNER JOIN doctor_dept c ON c.empid = b.empid
          INNER JOIN department d ON d.did = c.did
          WHERE a.is_dead = 'f' AND a.is_discharged = 'f' AND d.dept_code = 'anasthesi'
          ORDER BY a.nama";
      $rs_anastesi = $base->dbQuery($sql_anastesi);
    $doc_anastesi1 = $rs_anastesi->getMenu2('doc_anastesi',$doc_anastesi,true,false,0,'class="textbox" id="doc_anastesi"');

    $sql_anastesi2 = "SELECT nama,pid FROM list_dokter_perawat WHERE is_dead='f' AND is_discharged='f'";  
    $rs_anastesi2 = $base->dbQuery($sql_anastesi2);
    $doc_anastesi2 = $rs_anastesi2->getMenu2('doc_anastesi2',$doc_anastesi2,true,false,0,'class="textbox" id="doc_anastesi2"');
    
    //--------------- RESUSITASI (DOKTER ANAK)
    if($treatment_anak=="")
    {
      $selected_anak="";
    }
    else
    {
      $selected_anak=$base->dbGetOne("SELECT a.ptiid FROM poly_tdk_list a,poly_tdk_tarif b WHERE a.ptiid=b.ptiid AND b.pttid={$treatment_anak}");
    }
  
  $ptsid_list = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'ob_anak_ptsid'");
  if($ptsid_list=='') $ptsid_list = 14; 
  
  $sql_treatment_anak = "SELECT a.tdkname,a.ptiid 
              FROM poly_tdk_list a, poly_tdk_list_sub b
              WHERE a.ptiid = b.ptiid AND b.ptsid IN (".$ptsid_list.") AND a.is_del IS FALSE
              ORDER BY UPPER(tdkname)";
  $rs_treatment_anak = $base->dbQuery($sql_treatment_anak);
  $treatment_anak = $rs_treatment_anak->getMenu2('treatment_anak',$selected_anak,true,false,0,'class="textbox" id="treatment_anak"');
  
  $sql_resusitasi = "SELECT a.nama,a.pid FROM list_dokter a,doctor_dept b WHERE a.empid=b.empid AND b.did IN (10,3,36) AND is_dead='f' AND is_discharged='f'";
  $sql_resusitasi2 ="SELECT nama,pid FROM list_dokter_perawat WHERE is_dead='f' AND is_discharged='f'";
  $rs_resusitasi = $base->dbQuery($sql_resusitasi);
  $rs_resusitasi2 = $base->dbQuery($sql_resusitasi2);
  $doc_res1 = $rs_resusitasi->getMenu2('doc_res',$doc_res,true,false,0,'class="textbox" id="doc_res"');
  $doc_res3 = $rs_resusitasi2->getMenu2('doc_res2',$doc_res2,true,false,0,'class="textbox" id="doc_res2"');
  
    // untuk view ------------------------------------------
    if($view)
    {
      $tgls       = $y."-".$m."-".$d;
      $tgls       = $dp->isodate2string($tgls);
      $vdetail_jenis  = ucwords($rs->fields['jenis_salin']);
      $pelaksana['t'] = "Dokter";
      $pelaksana['f'] = "Bidan";
      $vis_doc    = $pelaksana[$rs->fields['is_doctor']];
      $vpelaksana   = $this->_get_doctor_name($base,$doc_id);
      $vpelaksana_ganti   = $this->_get_doctor_name($base,$doc_id_ganti);
      $vpelaksana2    = $this->_get_doctor_name($base,$ass_id);
      $doc_anastesi1  = $this->_get_doctor_name($base,$doc_anastesi);
      $doc_anastesi2  = $this->_get_doctor_name($base,$doc_anastesi2);
      $doc_res1     = $this->_get_doctor_name($base,$doc_res);
      $doc_res3   = $this->_get_doctor_name($base,$doc_res2);
      $vkelas     = $rs->fields['class_name'];
      $vruang     = $rs->fields['room'];
      if($is_born=='t') $check_born_t = 'checked';
      if($is_born=='t') $link_bayi = "<input class=\"buttons\" type=\"button\" name=\"Button\" value=\"Isi Data Bayi\" onclick=\"location.replace('?mod=patient_kelahiran&regpid=".$regpid."&pid=".$pid."&".MYSID."')\">";
      if($is_born=='f') $check_born_f = 'checked';
      $check_born_t .= " disabled";
      $check_born_f .= " disabled";
/*      
      $ta_1 .= " disabled";
      $ta_2 .= " disabled";
      $tr_1 .= " disabled";
      $tr_2 .= " disabled";
      $tr_3 .= " disabled";
*/
      $tdks = array();
      $tdks = unserialize($rs->fields['data']);//print_r($tdks);
      $tdks = $this->_get_tindakan_persalinan($base,$tdks);
    }
    
    $sql_tipesalin ="SELECT ob_tipe_name, obtid FROM ob_tipe ORDER BY obtid";
    $rs_tipesalin = $base->dbquery($sql_tipesalin);
    $cmbtipesalin = $rs_tipesalin->getMenu2('tipe_persalinan',$tipe_persalinan,false,false,0,'class="textbox" id="tipe_persalinan"');
    
    $tpl->assign(array(
      'CMBTIPESALIN'      => $cmbtipesalin,
      'PID'                 => $pid,
      'REGPID'              => $regpid,
      'PEID'                => $peid,
      'ADD_URL'             => $add_url,
      'VJAM'                => ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
      'VTGL'                => $tgls,
      'VDETAIL_JENIS'       => $vdetail_jenis,
      'VIS_DOC'             => $vis_doc,
      'VDOKTER1'            => $vpelaksana,
      'VDOKTER1_GANTI'    => $vpelaksana_ganti,
      'VDOKTER2'            => $vpelaksana2,
      'VKELAS'              => $vkelas,
      'VRUANG'              => $vruang,
      'VRUANG_OBSERVATION'  => $vruang_observation,
      'CHECK_Y'             => $check_born_t,
      'CHECK_T'             => $check_born_f,
      'DISP_TR_ANAS_1'      => $disp_tr_anas_1,
      'DISP_TR_RESUS_1'     => $disp_tr_resus_1,
      'TA_1'                => $ta_1,
      'TA_2'                => $ta_2,
      'TA_3'                => $ta_3,
      'TR_1'                => $tr_1,
      'TR_2'                => $tr_2,
      'TR_3'                => $tr_3,
      'LINK_BAYI'           => $link_bayi,
      'TIND'                => $tdks,
      'TREATMENT_ANASTESI'  => $treatment_anastesi,
      'VPED_TREATMENT'      => $treatment_anak,
      'VDOC_ANASTESI'       => $doc_anastesi1,
      'VDOC_ANASTESI2'      => $doc_anastesi2,
      'VDOC_RESUSITASI'     => $doc_res1,
      'VDOC_RESUSITASI2'    => $doc_res3,
      'SID'                 => MYSID,
      'VDIAGNOSA'           => $vdiagnosa,
      'VPPID'               => $ppid,
    ));
    
  } /*}}}*/

  function _fill_static_aksi_or($base,&$tpl,&$edit,&$view,&$oboid)/*{{{*/
  { 
    $tpl->assign(array(
        'NOCHECK'    => $base->getLang('Tindakan radiologi belum dipilih'),
    'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
    'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
    'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
    
          'TITLE' =>$base->getLang('Keterangan Tindakan dilakukan di Ruang Bersalin')." (VK)",
          'TITLE_P' =>  $base->getLang('Keterangan'),
          'TGL_OR'  =>  $base->getLang('Tanggal Tindakan'),
          'DOKTER'  =>  $base->getLang('Nama Dokter/Bidan yang Melakukan'),
          'DOKTER_GANTI'  =>  $base->getLang('Nama Dokter Pengganti'),
          'Resusitasi'=>$base->getLang('resusitasi'),
          'Nama_Dokter/Bidan'=> $base->getLang('Nama Dokter/Bidan'),
          'KELAS' =>  $base->getLang('Kelas'),
          'RUANG_BERSALIN'  =>  $base->getLang('Ruang Bersalin'),
          'RUANG_OBSERVASI' =>  $base->getLang('Observation Room'),
          'JENIS' =>  $base->getLang('Nama Tindakan'),
          'NM_ALAT' =>  $base->getLang('Nama Alat'),
          'JUMLAH'  =>  $base->getLang('Jumlah Pemakaian'),
          'NORM'  =>  $base->getLang('No. Rekam Medis'),
          'NOREGPID'  =>  $base->getLang('No Registrasi'),
          'LAHIR' =>  $base->getLang('Melahirkan Bayi'),
          'ASISTEN'=>$base->getLang('Asisten'),
          'NM'  =>  $base->getLang('Nama Pasien'),
          'CLOSE' =>  $base->getLang('Tutup'),
          'IS_DOC'  => $base->getLang('Pelaksana')
          ));
          
          $regpid = @intval($this->get_var('regpid'));
          $pid =  @intval($this->get_var('pid'));
                    
          if($view)
          {
            $tpl->assign(array(
                                  'VOBOID' =>'',
                                  'ADD' =>'',
                                  'VIEW'=>"onClick=\"window.location.replace('?mod=patient_persalinan&regpid=".$regpid."&pid=".$pid."&view=1&".MYSID."');\"",
                                  'TYPE'=>'button',
                                  'SUBMIT'=>$base->getLang('Edit')
                                  ));
          }else{

            if ($edit)
            {
              $oboid = $base->dbgetOne("select oboid from ob_order where regpid='".$this->get_var('regpid')."' AND oboid=".$oboid);

              $tpl->assign(array(
                                  'VOBOID' =>"<input type=\"hidden\" name=\"oboid\" value=\"$oboid\">",
                                  'ADD' =>'edit',
                                  'VIEW'=>'',
                                  'TYPE'=>'submit',
                                  'SUBMIT'=>$base->getLang('Update')
                                  ));
            }else{
              $tpl->assign(array(
                                  'VOBOID' =>'',
                                  'ADD' =>'add',
                                  'VIEW'=>'',
                                  'TYPE'=>'submit',
                                  'SUBMIT'=>$base->getLang('Simpan')
                                  ));
            }
          }
    }/*}}}*/
    
  function _get_tindakan_persalinan($base,$val=array())/*{{{*/
  {
    $sql = "SELECT tdkname,otdkid FROM or_tindakan WHERE orjid=6 AND orkid=4 ";
    $rs = $base->dbquery($sql);
    if (is_array($val)) $myval = $val;
    else $myval = array();

    if ($rs->EOF)
    {
      return;
    }
    $s = "<strong>".$base->getLang('Tindakan Persalinan')."</strong><br>\r\n";
    $i = 0;
    while (!$rs->EOF)
    {
      $i++;
      if ($val[$rs->fields['otdkid']] != '') $sel = 'checked';
      else $sel = '';
      $s .= "<input type='checkbox' name='otdkids[{$rs->fields['otdkid']}]' $sel> &nbsp; {$rs->fields['tdkname']} &nbsp;&nbsp;&nbsp;&nbsp;";
      $rs->moveNext();
      //if ($i % 2 == 0) $s .= "<br>\r\n";
      $s .= "<br>\r\n";
    }

    return $s;
  }/*}}}*/

}
?>

