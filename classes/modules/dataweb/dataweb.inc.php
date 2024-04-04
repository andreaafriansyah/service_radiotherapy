<?php
/**
 * Luki R <luki@terakorp.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class dataweb extends Modules
{
	var $tpl = "";
	var $modname = "Administrasi Data Umum";
	
	//parameter 'base' is a caller class that extends base class
	function dataweb(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("dataweb: base class not loaded");

    //run parent's constructor
    $this->Modules();
    //register blocks
    $this->register_block(array("menu","shortdesc"));

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("dataweb: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	//block di index / mainpage
	function sub_view_inventaris(&$base)/*{{{*/
	{
		return $this->_view($base,8);
	}/*}}}*/
	function sub_view_pustaka(&$base)/*{{{*/
	{
		return $this->_view($base,9);
	}/*}}}*/
	function sub_view_sekwan(&$base)/*{{{*/
	{
		return $this->_view($base,10);
	}/*}}}*/

	function _view(&$base,$kategori)/*{{{*/
	{
		switch ($kategori)
		{
			case 8:
				$mod = "vinventaris";
				$img = "inventaris_title.gif";
				$tit = array('No','No. Reg','Keterangan');
				break;
			case 9:
				$mod = "vpustaka";
				$img = "pustaka_title.gif";
				$tit = array('Judul','Pengarang','Subyek');
				break;
			case 10:
				$mod = "vsekwan";
				$img = "acara_title.gif";
				$tit = array('Bagian','Jabatan','Nama');
				break;
			default:
				$mod = "vinventaris";
				$img = "inventaris_title.gif";
				$tit = array('No','No. Reg','Keterangan');
				break;
		}
		$tpl = $base->_get_tpl("dataweb_block.html");
		$tpl->definedynamicblock(array("dataweb_block"));
		$tpl->assign("IMG_TITLE",$img);
		for ($i=1;$i<=count($tit);$i++)
		{
			$tpl->assign("T$i",$tit[$i-1]);
		}
		
		//$tpl->htmlentities=true;
		$sql = "SELECT snid,judul,deskripsi,isi,a.image as image FROM {$base->kcfg['table']['sidenews']} a WHERE a.kategori_id='$kategori' ORDER BY tanggal DESC";

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,10,10);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

		//$rs = $base->dbSelectLimit($sql,10,0);
    if ($rs->fields['snid'] == "")
    {
			$tpl->assign("dataweb_block","");
    }
    else
    {
			$dd = new DateParse();
			$i = 0;
			while (!$rs->EOF)
			{
				if ($i %2 == 0) $rowcol = "#008ACC";
				else $rowcol = "#508BC7";
				$i++;
	      $tpl->assigndynamic("dataweb_block",array(
            "JUDUL" 			=> $rs->fields['judul'],
            "LINK_DETAIL" 	=> "index.php?mod={$mod}&snid=".$rs->fields['snid'],
            "DESKRIPSI"	  => $rs->fields['deskripsi'],
            "ISI"	    => $rs->fields['isi'],
            "ROWCOL"	    => $rowcol,
						"IMAGE"       => $rs->fields['image'] ? "<img src={$base->kcfg['url']}classes/modules/dataweb/image.php?snid=".$rs->fields['snid']."&rand=". rand(1,100)." align=left hspace=5 border=1 width=70 height=60>" : ""));
				$tpl->parseconcatdynamic("dataweb_block");

				$rs->moveNext();
			}
    }	



		$this->tpl =& $tpl;
	}/*}}}*/

	//list index
	function sub_list_inventaris(&$base)/*{{{*/
	{
		return $this->_list($base,5);
	}/*}}}*/
	function sub_list_pustaka(&$base)/*{{{*/
	{
		return $this->_list($base,6);
	}/*}}}*/
	function sub_list_sekwan(&$base)/*{{{*/
	{
		return $this->_list($base,7);
	}/*}}}*/
	
	function _list($base,$kategori)/*{{{*/
	{
		$tpl = $base->_get_tpl("dataweb_list.html");
		switch ($kategori)
		{
				case 2:
					$img = "info.gif";
					$mod = "vinfo";
					break;
				default:
					$img = "berita.gif";
					$mod = "vberita";
					break;
		}
		$tpl->assign("KATEGORI_IMAGE",$img);

		$tpl->definedynamicblock(array("lst"));

		//$tpl->htmlentities=true;
		$sql = "SELECT snid,judul,deskripsi,tanggal,a.image as image FROM {$base->kcfg['table']['sidenews']} a WHERE a.kategori_id='$kategori' ORDER BY tanggal DESC";
		$rs = $base->dbSelectLimit($sql,10,0);
    if ($rs->fields['snid'] == "")
    {
      //$base->_clearkey($tpl,array("JUDUL","DESKRIPSI","TANGGAL"));
			$tpl->assign("lst","");
    }
    else
    {
			while (!$rs->EOF)
			{
	      $tpl->assigndynamic("lst",array(
            "JUDUL" 			=> $rs->fields['judul'],
            "LINK_DETAIL" 	=> "index.php?mod={$mod}&snid=".$rs->fields['snid']."",
            "TANGGAL"	    => $rs->fields['tanggal']));
				$tpl->parseconcatdynamic("lst");
				$rs->moveNext();
			}
    }	
		$this->tpl =& $tpl;
	}/*}}}*/
	
	//detail page
	function sub_detail_berita(&$base)/*{{{*/
	{
		return $this->_detail($base,1);
	}/*}}}*/
	function sub_detail_info(&$base)/*{{{*/
	{
		return $this->_detail($base,2);
	}/*}}}*/
	function sub_detail_artikel(&$base)/*{{{*/
	{
		return $this->_detail($base,4);
	}/*}}}*/
	
	function _detail(&$base,$kategori)/*{{{*/
	{
		$snid = $this->Q['snid'];
		switch ($kategori)
		{
				case 2:
					$img = "info.gif";
					$mod = "vinfo";
					break;
				default:
					$img = "berita.gif";
					$mod = "vberita";
					break;
		}

		$tpl = $base->_get_tpl("dataweb_detail.html");
		$tpl->assign("IMAGE_KATEGORI",$img);

		$sqlDetail = "SELECT snid,judul,isi,a.image as image,a.tanggal FROM {$base->kcfg['table']['sidenews']} a WHERE a.snid='$snid'";
		$rsDetail = $base->dbQuery($sqlDetail);
    if ($rsDetail->fields['snid'] == "")
    {
      $base->_clearkey($tpl,array("ISI","JUDUL","TANGGAL","IMAGE"),"static","","");
    }
		else
		{
		 $tpl->assign(array(
            "JUDUL"       => nl2br(htmlentities($rsDetail->fields['judul'])),
            "ISI"			   	=> nl2br(htmlentities($rsDetail->fields['isi'])),
						"IMAGE"       => $rsDetail->fields['image'] ? "<img src={$base->kcfg['url']}classes/modules/dataweb/image.php?snid=".$rsDetail->fields['snid']."&rand=". rand(1,100)." align=left hspace=5 border=1>" : "",
            "TANGGAL"     => 'Tanggal: ' . $rsDetail->fields['tanggal']));
		}
		$this->tpl =& $tpl;
	}/*}}}*/

	//view archives
	function sub_archive_berita(&$base)/*{{{*/
	{
	 	return $this->_view_archive($base,1);
	}/*}}}*/
	function sub_archive_info(&$base)/*{{{*/
	{
	 	return $this->_view_archive($base,2);
	}/*}}}*/
	function sub_archive_artikel(&$base)/*{{{*/
	{
	 	return $this->_view_archive($base,4);
	}/*}}}*/

  function _view_archive(&$base,$kategori)/*{{{*/
  {
    $tpl = $base->_get_tpl('dataweb_archive.html');
    $tpl->defineDynamicBlock('archive');
		switch ($kategori)
		{
				case 2:
					$img = "I N F O";
					$mod = "vinfo";
					break;
				default:
					$img = "B E R I T A";
					$mod = "vberita";
					break;
		}
		$tpl->assign("KATEGORI",$img);

    //latest news
    $sql = "SELECT snid,tanggal,judul,deskripsi,image FROM sidenews WHERE kategori_id=$kategori ORDER BY tanggal DESC";
    //prevnext

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,10,10);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
			if (($y+1) == count($links)) $l .= "<br>\n";
      $l .= $links[$y] . "&nbsp;&nbsp;";
			if (($y % 4) == 0) $l .= "<br>\n";
    }
    $tpl->assign('PREVNEXT',$l);

    //$rs = $base->dbSelectLimit($sql,10,0);
    if ($rs->EOF)
    {
      $base->_clearkey($tpl,array("TANGGAL","DESKRIPSI","ID","JUDUL"),"dynamic","archive");
    }
    else
    {
      while (!$rs->EOF)
      {
        $tpl->assignDynamic('archive',array(
          "TANGGAL" => $rs->fields['tanggal'],
          "LINK_DETAIL" 	=> "index.php?mod={$mod}&snid=".$rs->fields['snid']."&row={$this->Q['row']}",
          "ID" => $rs->fields['snid'],
          "JUDUL" => $rs->fields['judul']
        ));
        $tpl->parseConcatDynamic('archive');
        $rs->moveNext();
      }
    }

    $this->tpl =& $tpl;
  }/*}}}*/


	//==================ADMIN=====================


  //dummy function to show menu in admin page
  function sub_menu_admin($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("admin_menu.html");
    $tpl->defineDynamicBlock(array("db_link"));
    //list functions link at admin menu to admins this module
		$this->_register_admin_special_menu($tpl,"dataweb","<br><strong>Inventaris</strong><hr>");
    $this->_register_admin_link($tpl, "dataweb", array(
        "list_admin_inventaris" => "Listing Inventaris",
        "add_admin_inventaris" => "Tambah Inventaris Baru"));
		$this->_register_admin_special_menu($tpl,"dataweb","<br><strong>Pustaka</strong><hr>");
    $this->_register_admin_link($tpl, "dataweb", array(
        "list_admin_pustaka" => "Listing Pustaka",
        "add_admin_pustaka" => "Tambah Pustaka Baru"));
		$this->_register_admin_special_menu($tpl,"dataweb","<br><strong>Sekwan</strong><hr>");
    $this->_register_admin_link($tpl, "dataweb", array(
        "list_admin_sekwan" => "Listing Sekwan",
        "add_admin_sekwan" => "Tambah Sekwan Baru"));

    $this->tpl = $tpl;
    //return $tpl;
  }/*}}}*/

	//admin listing
	function sub_list_admin_inventaris($base)/*{{{*/
	{
		return $this->_list_admin($base,8,'inventaris');
	}/*}}}*/
	function sub_list_admin_pustaka($base)/*{{{*/
	{
		return $this->_list_admin($base,9,'pustaka');
	}/*}}}*/
	function sub_list_admin_sekwan($base)/*{{{*/
	{
		return $this->_list_admin($base,10,'sekwan');
	}/*}}}*/

  function _list_admin($base,$kategori,$kname)/*{{{*/
  {
		switch ($kategori)
		{
			case 8:
				$tit = array('No','No. Reg','Keterangan');
				break;
			case 9:
				$tit = array('Judul','Pengarang','Subyek');
				break;
			case 10:
				$tit = array('Bagian','Jabatan','Nama');
				break;
			default:
				$tit = array('No','No. Reg','Keterangan');
				break;
		}

		$tpl = $base->_get_tpl("admin_list_dataweb.html");
		$tpl->defineDynamicBlock(array('list_article'));
    $tpl->assign('KATEGORI',ucfirst($kname));
		for ($i=1;$i<=count($tit);$i++)
		{
			$tpl->assign("T$i",$tit[$i-1]);
		}


		$tpl->Assign('ADDREF', $base->kcfg['adminpage']."?mod=admin&submod=dataweb&sub=add_admin_{$kname}&row=".$this->Q['row'] ."&" . sid);

    $sql = "SELECT snid,isi,judul,deskripsi,image FROM sidenews WHERE kategori_id='$kategori' ORDER BY tanggal DESC";

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,10,10);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    //$rs = $base->dbSelectLimit($sql,10,0);
    if ($rs->EOF)
    {
			$tpl->assign("list_article","");
    }
    else
    {
			$dd = new DateParse();
      while (!$rs->EOF)
      {
        $tpl->assignDynamic('list_article',array(
          "ISI" => $rs->fields['isi'],
					"IMAGE"       => $rs->fields['image'] ? "<img src={$base->kcfg['url']}classes/modules/dataweb/image.php?snid=".$rs->fields['snid']."&rand=". rand(1,100)."&".sid." align=left hspace=5 border=1>" : "",
          "DESKRIPSI" => $rs->fields['deskripsi'],
          "ID" => $rs->fields['snid'],
          "JUDUL" => $rs->fields['judul'],
					"EDITREF" => $base->kcfg['adminpage'].'?mod=admin&submod=dataweb&sub=edit_admin_'.$kname.'&snid='.$rs->fields['snid']."&row={$this->Q['row']}&" . sid,
					"DELREF" => $base->kcfg['adminpage'].'?mod=admin&submod=dataweb&sub=del_admin&snid='.$rs->fields['snid']."&row={$this->Q['row']}&kname={$kname}&".sid
        ));
        $tpl->parseConcatDynamic('list_article');
        $rs->moveNext();
      }
    }

    $this->tpl =& $tpl;

  }/*}}}*/

	//admin edit
	function sub_edit_admin_inventaris($base)/*{{{*/
	{
		return $this->_edit_admin($base,8,'inventaris');
	}/*}}}*/
	function sub_edit_admin_pustaka($base)/*{{{*/
	{
		return $this->_edit_admin($base,9,'pustaka');
	}/*}}}*/
	function sub_edit_admin_sekwan($base)/*{{{*/
	{
		return $this->_edit_admin($base,10,'sekwan');
	}/*}}}*/
	
  function _edit_admin($base,$kategori,$kname)/*{{{*/
  {
		switch ($kategori)
		{
			case 8:
				$tit = array('No','No. Reg','Keterangan');
				break;
			case 9:
				$tit = array('Judul','Pengarang','Subyek');
				break;
			case 10:
				$tit = array('Bagian','Jabatan','Nama');
				break;
			default:
				$tit = array('No','No. Reg','Keterangan');
				break;
		}

		$tpl = $base->_get_tpl("admin_edit_dataweb.html");
		$tpl->Assign('OPS','Edit '.ucfirst($kname));
		for ($i=1;$i<=count($tit);$i++)
		{
			$tpl->assign("T$i",$tit[$i-1]);
		}

		if ($this->Q['snid'] == '')
		{
			$this->tpl = $this->error_page($base,"No data. Update cancelled.");
			return;
		}

		$sql = "SELECT * FROM {$base->kcfg['table']['sidenews']} WHERE snid=".@intval($this->Q['snid']);
		$rs = $base->dbquery($sql);
		if ($rs->fields['snid'] == '')
		{
			$this->tpl = $this->error_page($base,"No data. Update cancelled.");
			return;
		}
		
		$tpl->assign(array(
			'JUDUL'	=> htmlentities($rs->fields['judul']),
			'DESKRIPSI'	=> htmlentities($rs->fields['deskripsi']),
			'ISI'		=> htmlentities($rs->fields['isi']),
			'SNID'	=> $rs->fields['snid'],
			'KATEGORI'	=> $kategori,
			'KNAME'	=> $kname,
			'ACT'		=> $base->kcfg['adminpage'].'?mod=admin&submod=dataweb&sub=actedit_admin&row='.$this->Q['row']
		));
    $this->tpl =& $tpl;
  }/*}}}*/

	
	function sub_actedit_admin($base)/*{{{*/
	{
		if ($this->P['snid']=='' || $this->P['judul']=='' || $this->P['deskripsi']=='')
		{
			$this->tpl = $this->error_page($base,"Insufficient data. Update cancelled.");
			return;
		}
		
		$img = $base->get_uploaded_files("image",array("gif","jpg","tif","bmp","png"),true);
		if (count($img) > 0) $imagefile = ",image='" . $img[0]['content'] . "'";
		else $imagefile = "";

		$sql = "UPDATE {$base->kcfg['table']['sidenews']} SET judul='{$this->P['judul']}',deskripsi='{$this->P['deskripsi']}',isi='{$this->P['isi']}',tanggal='{$this->P['tanggal']}' $imagefile WHERE snid='{$this->P['snid']}'";

		$base->dbquery($sql);

		die($base->get_refresh_page($base->kcfg['adminpage']."?mod=admin&submod=dataweb&sub=list_admin_".htmlentities($this->P['kname'])."&row={$this->Q['row']}&" . sid));
		
	}/*}}}*/


	/** add news admin */
	function sub_add_admin_inventaris($base)/*{{{*/
	{
		return $this->_add_admin($base,8,'inventaris');
	}/*}}}*/
	function sub_add_admin_pustaka($base)/*{{{*/
	{
		return $this->_add_admin($base,9,'pustaka');
	}/*}}}*/
	function sub_add_admin_sekwan($base)/*{{{*/
	{
		return $this->_add_admin($base,10,'sekwan');
	}/*}}}*/
	
	function _add_admin($base,$kategori,$kname)/*{{{*/
	{
		switch ($kategori)
		{
			case 8:
				$tit = array('No','No. Reg','Keterangan');
				break;
			case 9:
				$tit = array('Judul','Pengarang','Subyek');
				break;
			case 10:
				$tit = array('Bagian','Jabatan','Nama');
				break;
			default:
				$tit = array('No','No. Reg','Keterangan');
				break;
		}

		$tpl = $base->_get_tpl("admin_edit_dataweb.html");
		for ($i=1;$i<=count($tit);$i++)
		{
			$tpl->assign("T$i",$tit[$i-1]);
		}

		$tpl->Assign(array(
			'OPS'	=> 'Tambah ' . ucfirst($kname) . ' Baru',
			'KATEGORI' => $kategori,
			'KNAME' => $kname,
			'ACT' => $base->kcfg['adminpage'].'?mod=admin&submod=dataweb&sub=actadd_admin&row='.$this->Q['row']
		));

		$base->_clearkey($tpl,array('JUDUL','DESKRIPSI','ISI','SNID'),'static','','');
    $this->tpl =& $tpl;
	}/*}}}*/


	/** act add news */
	function sub_actadd_admin($base)/*{{{*/
	{
		if ($this->P['judul']=='' || $this->P['deskripsi']=='' || $this->P['kategori']=='' || $this->P['kname']=='')
		{
			$this->tpl = $this->error_page($base,'Harap mengisi data yang diperlukan');
			return;
		}

		$img = $base->get_uploaded_files("image",array("gif","jpg","tif","bmp","png"),true);
		if (count($img) > 0) $imagefile = "'" . $img[0]['content'] . "'";
		else $imagefile = "NULL";

		//get userid
		$userid = $_SESSION['userid'];

		$sql = "INSERT INTO {$base->kcfg['table']['sidenews']} VALUES ('',{$this->P['kategori']},'{$this->P['judul']}','{$this->P['deskripsi']}','{$this->P['isi']}',NOW(),$imagefile,'$userid')";

		$base->dbquery($sql);

		die($base->get_refresh_page($base->kcfg['adminpage']."?mod=admin&submod=dataweb&sub=list_admin_".htmlentities($this->P['kname'])."&".sid));
	}/*}}}*/

	function sub_del_admin($base)/*{{{*/
	{
	
		$sql = "DELETE FROM {$base->kcfg['table']['sidenews']} WHERE snid='{$this->Q['snid']}'";
		$base->dbquery($sql);

		die($base->get_refresh_page($base->kcfg['adminpage']."?mod=admin&submod=dataweb&sub=list_admin_".htmlentities($this->Q['kname'])."&row=".$this->Q['row']."&".sid));
		//die($base->kcfg['adminpage']."?mod=admin&submod=dataweb&sub=list_admin_".htmlentities($this->Q['kname'])."&row=".$this->Q['row']."&".sid);
	}/*}}}*/
}

?>
