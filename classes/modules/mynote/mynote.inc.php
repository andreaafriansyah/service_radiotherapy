<?php
/**
 * dadan 	doohon@gmail.com
 * build 	2005-03-04 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class mynote extends Modules
{
        var $tpl = "";
        var $modname = "mynote";
        var $page_msg = "";

        //parameter 'base' is a caller class that extends base class
    function mynote(&$base,$submenu="")/*{{{*/
    {
      if (!defined("BASE_LOADED")) die("mynote: base class not loaded");

     //run parent's constructor
      $this->Modules();

      if (method_exists($this,"sub_$submenu"))
      {
        $func = "sub_$submenu";
        $this->$func($base);
      }
      else htmldie("mynote: no submenu '$submenu' function");
      return $this;
    }/*}}}*/
	function sub_mynote_submenu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

    $tpl->defineDynamicBlock('lst');
    $menus = array(
		$base->getLang('List Notes') => '?mod=mynote&cmd=list' . SID,
		$base->getLang('Tambah Note') => '?mod=mynote&cmd=add&' . SID);
    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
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
        else return $this->sub_mynote_list($base);
    }/*}}}*/
    function sub_list($base)/*{{{*/
    {
      $tpl = $base->_get_tpl('mynote_list.html');
      $tpl->defineDynamicBlock('row');
      $sql = "select *,date(create_time) as tgl from messages_doctor where doctor_id=".$_SESSION['userdata']->pid;	  
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

      if($rs->EOF)
      {
      	$tpl->assign('row' , '<tr><td colspan="5" align="center">'.$base->getLang('Tidak ada data').'</td></tr>');
      }
      while(!$rs->EOF)
      {
	  	if($rs->fields['doctor_id']==$_SESSION['userdata']->pid)//pengkondisian author messages
		{
			$edit = '<input type="button" class="buttons" value="'.$base->getLang('Ubah').'" onclick="document.location=\'?mod=mynote&cmd=add&medid='.$rs->fields['medid']."&".MYSID.'\';">';
			$delete = '<input type="button" class="buttons" value="'.$base->getLang('Hapus').'" onclick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=mynote&cmd=delete&medid='.$rs->fields['medid']."&".MYSID.'\';}">';
	    }
		else
		{
			$edit = '<input disabled type="button" class="buttons" value="'.$base->getLang('Ubah').'" onclick="document.location=\'?mod=mynote&cmd=add&medid='.$rs->fields['medid']."&".MYSID.'\';">';
			$delete = '<input disabled type="button" class="buttons" value="'.$base->getLang('Hapus').'" onclick="document.location=\'?mod=mynote&cmd=delete&medid='.$rs->fields['medid']."&".MYSID.'\';">';
		}
		// ngaparse isi biar ga teralu manjang ke kanan
		//$text = preg_replace("/\n|\r\n|\r/"," ",$rs->fields['isi']);
		/*
		$text = $rs->fields['isi'];
		$max  = 60;
		$text_len = strlen($text);		
		for($i=0; $i<($text_len/$max); $i++)
		{
			$isi .= substr($text,$i*$max,$max)."\n";
		}
				
		//judul oge
		$j = $rs->fields['judul'];
		$max_j = 15;
		$j_len = strlen($j);
		for($i=0; $i<($j_len/$max_j); $i++)
		{
			$judul .= substr($j,$i*$max_j,$max_j)."\n";
		}
		*/
		$isi = $rs->fields['isi'];
		$judul = $rs->fields['judul'];

		$dp = new dateparse;
        $tpl->assignDynamic('row',array(
          'MEDID' 	=> $rs->fields['medid'],
		  'VTGL'	=> $dp->isodate2string($rs->fields['tgl']),
		  'VJUDUL'	=> nl2br(str_replace(" ","&nbsp;",$judul)),
		  //'VISI'	=> nl2br(str_replace(" ","&nbsp;",$isi)),
		  'VISI'	=> $this->str_parser(nl2br($isi),200,'<br>'),
		  'VDOK'   	=> $this->_get_doctor_name($base,$rs->fields['doctor_id']),
		  'VFUNGSI'	=> $edit." ".$delete,
        ));
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
      $tpl->assign(array(
         'A'  => '',  
		 'Tanggal'=>$base->getLang('tanggal'),
		 'Judul'=>$base->getLang('Judul'),
		 'Dokter'=>$base->getLang('Dokter'),
		 'Fungsi'=>$base->getLang('fungsi'), 
		 'My Notes'	=> $base->getLang('My Notes'),
      ));
      $this->tpl = $tpl;
    }/*}}}*/

    function sub_add($base)/*{{{*/
    {
      $tpl = $base->_get_tpl('mynote_add.html');
      $medid = $this->get_var('medid');
	  $cmd = 'cmd=act_add_or_edit';
      if($medid!='')
      {
        $sql = "select * from messages_doctor where medid=".$medid;
		$rs  = $base->dbQuery($sql);
		$cmd .= '&medid='.$medid;
      }
      $tpl->assign(array(
          'MEDID' 	=> $rs->fields['medid'],
		  'VJUDUL'	=> $rs->fields['judul'],
		  'VISI'	=> $rs->fields['isi'],
		  'VDOCTOR_ID'   => $rs->fields['doctor_id'],
		  'SID'		=> MYSID,
		  'CMD'		=> $cmd,
		  'Tambah_Note'	=> $base->getLang('Tambah Note'),
		  'Judul'	=> $base->getLang('Judul'),
		  'Isi'		=> $base->getLang('Isi'),
		  'Batal'	=> $base->getLang('Batal'),
		  'Simpan'	=> $base->getLang('Simpan'),
      ));
      $this->tpl = $tpl;
    }/*}}}*/
	function sub_act_add_or_edit($base)/*{{{*/
	{
		$data = $this->P;
		if($this->get_var('medid')!='')
		{
			$medid = $this->get_var('medid');
			$data['doctor_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
			$sql = "select * from messages_doctor where medid=".$medid;
			$rs  = $base->dbQuery($sql);
			$sqliu = $base->db->getUpdateSql($rs,$data);
		}
		else
		{
			$data['doctor_id'] = $data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
			$sql = "select * from messages_doctor where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqliu = $base->db->getInsertSql($rs,$data);			
		}
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqliu);
		if(!$ok)
		{
			$base->db->rollBackTrans();
			die("<script language='javascript'>window.alert('No changes has been made');document.location='?mod=mynote&cmd=list&".MYSID."';</script>");
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>document.location='?mod=mynote&cmd=list&".MYSID."';</script>");
	}/*}}}*/
	function sub_delete($base)/*{{{*/
	{
		$medid = $this->get_var('medid');
		$sql = "delete from messages_doctor where medid=".$medid;
		$ok  = $base->dbQuery($sql);
		if(!$ok)
		{
			die('Erase Failed...!');
		}
		else
		{
			die("<script language='javascript'>document.location='?mod=mynote&cmd=list&".MYSID."';</script>");
		}
	} /*}}}*/
}
?>
