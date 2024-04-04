<?php
// $Id: masterdata_admin.inc.php, v 1.1 2004/09/17 11:32:18 firman Exp $

/**
 * Load TeraNavbar for paging.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parsing.
 */
loadClass('dateparse');

/**
 * Class for handling user access management.
 *
 * @author Luki R <luki@terakorp.com>
 * @package Modules
 */
class kepustakaan extends Modules
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl     = "";

    /**
     * Formal module name.
     *
     * @var string
     * @access protected
     */
    var $modname = "Library";

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg  = "";

    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of Base object family.
     * @param string $submenu Submenu to be call.
     *
     * @access public
     */
 function kepustakaan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata: no submenu '$submenu' function");
    return $this;
  }
  
	function callMethod(&$base, $submenu, $modsname = '')
	{
        if ($submenu === null || empty($submenu)) {
            return;
        }

        $function = 'sub_'. $submenu;
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("$modsname error: undifined '$submenu' function");
        }
    }
	
	function sub_view_flow($base)
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/extra_flow.png');
		$this->tpl =& $tpl;
	}
	
	function sub_pustaka_menu($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->Assign(array(
		  'SUBMODULENAME' => $base->getLang($this->modname)));
	
		$menus = array(
			// tambahan untuk kepustakaan
			  $base->getLang('View Document') => '?mod=pustaka_view&' . MYSID,
			  $base->getLang('Upload Document') => '?mod=pustaka_upload&' . MYSID,
		);   
		foreach ($menus as $k=>$v)
		{
		  $tpl->assignDynamic('lst',array(
			'AHREF' => $v,
			'TITLE' => $k));
		  $tpl->parseConcatDynamic('lst');
		}
		$this->tpl =& $tpl;
  	}
  
   
	function sub_view_dokumen($base)/*{{{*/
	{
     
		$tpl = $base->_get_tpl('list_document.html');
		$tpl->defineDynamicBlock(array('row'));
		$tdid = $this->get_var('tdid');
		$where ='';
		
		$sqltype = "select name, tdid from typedocument";
		$ti = $base->dbQuery($sqltype);
		$type = $ti->getMenu2('tdid', $tdid, true, false, 0, 'class="textbox" ');
		
		
		if(is_array($_SESSION['userdata']->dept))
		{
			foreach ($_SESSION['userdata']->dept as $k=>$v)
      		{
			 
			  	if($k==0 and count($_SESSION['userdata']->dept) == 1)
				{
					$where .= " and c.did = ".$v;
				}
				else if($k==0)
				{
					$where .= " and (c.did = ".$v;
				}
				else  if ($k==count($_SESSION['userdata']->dept)-1)
				{
				 	$where  .= " or c.did = ".$v.")";
				}
				else
				{ 
					$where  .= " or c.did = ".$v;
				}
			}
		}
	 
	 	if($tdid != '')
		{
			$where2 = ' and a.tdid = '.$tdid;
		}
		else
		{
			$where2 ='';
		}
		
		$sql = "select distinct(a.doid),a.*,b.name as type from document a,typedocument b, documentaccess c where a.tdid= b.tdid $where2  and a.doid = c.doid   $where order by doid";
   
   		//$base->db->debug = true;
		$rss= $base->db->Execute($sql);
		//$base->db->debug = false;
		$count_row= $rss->RecordCount();
		
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
		
		$a = 1;
		if($count_row > 15)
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
		while (!$rs->EOF)
		{
	 		$date = split(" ",$rs->fields['create_time']);
		 	
			$viewurl = '[<a href="/upload_file/pdf/'.$rs->fields['filename'].'" onClick="NewWindow(this.href,\'view\',\'1500\',\'1500\',\'yes\');return false;">'.$base->getLang('view').'</a>]';
	 		
			$tpl->assignDynamic('row', array(
				'VID'   	=> $a++,
				'VDOCNAME'	=> $rs->fields['name'],
				'VTYPE'		=> $rs->fields['type'],
				'VDESC'		=> $rs->fields['description'],
				'VDATE'		=> $date[0],
			  	'UVIEW' 	=> $viewurl,
				'VVERSI'	=> $rs->fields['versi'],
			 ));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
			'vtype'		=> $type,
			'VTDID'		=> $this->get_var('tdid'),
        	'MYSID'		=> MYSID,
			'DOCUMENT_NAME'	=> $base->getLang('Nama Dokument'), 
			'TYPE'		=> $base->getLang('Tipe'), 
			'DESCRIPTION'	=> $base->getLang('Keterangan'), 
			'UPLOAD DATE'	=> $base->getLang('Upload Date'), 
			'FUNGSI'		=> $base->getLang('Fungsi'), 
			'Type'			=> $base->getLang('Tipe'), 
			'Tampil'		=> $base->getLang('Tampil'),
			'Tutup'			=> $base->getLang('Tutup'),
			'VERSI'			=> $base->getLang('Versi'),
         ));
		
		$this->tpl = $tpl;
	}
		
	
	function sub_upload_dokumen($base)/*{{{*/
	{
     
		$tpl = $base->_get_tpl('uploaded_document_list.html');
		$tpl->defineDynamicBlock(array('row'));
	 
		$sql = "select a.*,b.name as type from document a,typedocument b  where a.tdid= b.tdid ";
   
   		//$base->db->debug = true;
		$rss= $base->db->Execute($sql);
		//$base->db->debug = false;
		$count_row= $rss->RecordCount();
		
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
		
		$a = 1;
		if($count_row > 15)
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
		while (!$rs->EOF)
		{
	 		$date = split(" ",$rs->fields['upload_date']);
		 	
			$viewurl = '[<a href="/upload_file/pdf/'.$rs->fields['filename'].'" onClick="NewWindow(this.href,\'view\',\'1500\',\'1500\',\'yes\');return false;">'.$base->getLang('View').'</a>]';
	 		
			$updateurl = '[<a href="?mod=pustaka_upload_form&act=update&doid='.$rs->fields['doid'].'" onClick="NewWindow(this.href,\'view\',\'1500\',\'1500\',\'yes\');return false;">'.$base->getLang('Update').'</a>]';
			
			$delurl = '[<a href="?mod=pustaka_upload_form&act=del&doid='.$rs->fields['doid'].'" onClick="NewWindow(this.href,\'view\',\'1500\',\'1500\',\'yes\');return false;">'.$base->getLang('Delete').'</a>]';
			
			$tpl->assignDynamic('row', array(
				'VID'   	=> $a++,
				'VDOCNAME'	=> $rs->fields['name'],
				'VTYPE'		=> $rs->fields['type'],
				'VDESC'		=> $rs->fields['description'],
				'VDATE'		=> $date[0],
			  	'UVIEW' 	=> $viewurl,
				'UUPDATE'	=> $updateurl,
				'UDEL'		=> $delurl,
				'VVERSI'	=> $rs->fields['versi'],
			 ));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
			'vtype'		=> $type,
			'VTDID'		=> $this->get_var('tdid'),
        	'MYSID'		=> MYSID,
			'DOCUMENT_NAME'	=> $base->getLang('Nama Dokumen'), 
			'TYPE'		=> $base->getLang('Tipe'), 
			'DESCRIPTION'	=> $base->getLang('Keterangan'), 
			'UPLOAD DATE'	=> $base->getLang('Upload Date'), 
			'FUNGSI'		=> $base->getLang('Fungsi'), 
			'Type'			=> $base->getLang('Tipe'), 
			'Tampil'		=> $base->getLang('Tampil'),
			'Tutup'			=> $base->getLang('Tutup'),
			'VERSI'			=> $base->getLang('Versi'),
         ));
		
		$this->tpl = $tpl;
	}
	
	function sub_form_upload_dokumen($base)
	{
		$tpl = $base->_get_tpl('upload_doc_form.html');
		$login = $_SESSION['userdata']->login_id;
		$act = $this->get_var('act');
		$doid = $this->get_var('doid');
		$tpl->defineDynamicBlock('row');
		$check='';
		// $base->db->debug = true;
		$sqldept = "SELECT * FROM department  ";
        $rsdept = $base->db->query($sqldept);
		 
		if($rsdept->EOF)
        {
            $tpl->assign('row','');
        }
		
		if($act == 'del') // delete
		{
			$sql = "update document set is_del = 't' WHERE doid = $doid";
			$base->dbquery($sql);
			return $this->sub_upload_dokumen($base);
		}
		else if($act == 'update')
		{
			$sql = "select * from document where doid = $doid";
			$rs= $base->db->Execute($sql);
			
		 	
			$sqltype = "select a.name ,a.tdid from typedocument a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('tdid',$this ->get_var('tdid',$rs->fields['tdid']),true,false,0,'class="textbox"');
		 
	  	
			$tpl->assign(array(
					'TITLE'      	=> $base->getLang('Add IT Asset'),
					'vversi' 		=> $rs->fields['versi'],
					'VNAME' 		=> $rs->fields['name'],
					'VDESCRIPTION' 	=> $rs->fields['description'],
					'vtype' 	 => $type,
			));
			
			
			
		}
		else 
		{
			$sqltype = "select a.name ,a.tdid from typedocument a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty->getMenu2('tdid',$this ->get_var('tdid'),true,false,0,'class="textbox"');
		 	
			
			$tpl->assign(array(
				'TITLE'      	=> $base->getLang('Add IT Asset'),
				'vversi' =>'',
				'VNAME' =>'',
				'VDESCRIPTION' =>'',
				'vtype' 	 => $type,
			));
	 	}
		
		
        $no=0;
        while(!$rsdept->EOF)
        {
			if($act == 'update')
			{ 
				$akses = $base->dbgetOne("SELECT count(doaid) FROM documentaccess WHERE doid=$doid and did = ".$rsdept->fields['did']);
				if ($akses > 0)
				{
					$check='CHECKED';
				}
				else
				{
					$check='';
				}
			}
		    $no +=1;
            $tpl->assignDynamic('row',array(
                      'VNO' => $no+1,
                      'departmentname'    => ucwords($rsdept->fields['name_formal']).'<br>',
                      'did'  => $rsdept->fields['did'],
                      'CHECK'=> $check,
             ));

            $tpl->parseConcatDynamic('row');
            $rsdept->moveNext();
            $no++;
        }
    	//$base->db->debug = false;
  		$tpl->assign(array(
			'MYSID'   	 => MYSID,
			'VERSI'  	 => $base->getLang('Versi'),
			'FILE'		 =>  $base->getLang('File'),
			'DEPARTMENT' =>  $base->getLang('Department'),
			'SUBMIT'  	 =>  $base->getLang('SUBMIT'),
			'CANCEL' 	 =>  $base->getLang('CANCEL'),
			'NAME' 	 	 =>  $base->getLang('Nama'),
			'DESCRIPTION' 	 =>  $base->getLang('Keterangan'),
			'TYPE' 	 	 =>  $base->getLang('Tipe'),
			'VACT'		 => $act,
			'VDOID'		 => $doid,
			
	     ));
		
		$this->tpl = $tpl;	
	}


	function sub_upload_dokumen_act($base)
	{
		$doid = $this->get_var('doid');
		$act = $this->P['act'];		
		$created_id =  $_SESSION['userdata']->pid;
		$mst_dir = "./upload_file/pdf/";	 	
	
		$rec["name"]		= $this->P['name'];
		$rec["description"]	= $this->P['description'];
		$rec["versi"]		= $this->P['versi'];
		$rec["tdid"]		= $this->P['tdid'];
		$rec["upload_date"]	= date("d-m-Y  H:i:s",time());
		
		//Start Upload
		//$base->db->debug=true;
		$type = $base->dbgetOne("SELECT name FROM typedocument WHERE tdid = ". $this->P['tdid']);
		 
		$namafile =  $this->P['name']. $type.$this->P['versi'].'.pdf';
		$rec["filename"]	= $namafile;
	  	if (copy($_FILES['upload_file']['tmp_name'], $mst_dir.$namafile))
		{
				if($act == 'update')
				{
					$rec["update_id"]	= $created_id;
					$rec["update_date" ] = date("d-m-Y  H:i:s",time());
					
					$sql = "SELECT * FROM document WHERE doid =". $doid;
		
					
					$rs = $base->db->Execute($sql);
					$newsql = $base->db->GetUpdateSQL($rs, $rec);
					
				}
				else
				{
					$rec["create_id"]	= $created_id;
					$rec["create_date"]	= date("d-m-Y  H:i:s",time());
					$rec["update_date"]	= date("d-m-Y  H:i:s",time());
		
					$sql = "SELECT * FROM document WHERE 1=2";
					$rs  = $base->dbQuery($sql);
					$newsql = $base->db->GetInsertSQL($rs, $rec);
					
				}
				if ($rs)
				{
					$base->db->commitTrans();
				}
				else
				{
					$emsg = $base->db->errormsg();
					$base->db->rollBackTrans();
				}
				$base->kcfg['soft_error'] = true;
				$rs = $base->dbquery($newsql);
				$base->kcfg['soft_error'] = false;
		}
			//if error ...
			if ($rs == FALSE){
				//$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
				die("<script language>alert('".$base->db->errormsg()."');</script>");
			 	return;
		}
		else
		{
			//die();
					
					$akses = $this->P['department'];
					if (is_array($akses)) 
					{
						if($act == 'add')
						{	
							$sql = " select doid from document order by doid desc limit 1";
						 	$rs = $base->dbquery($sql);
						 	$doid = $rs->fields['doid'];
							foreach ($akses as $k=>$v)
							{
								$sql = "INSERT INTO documentaccess (\"doid\", \"did\") VALUES ($doid, $v);";
								$base->dbquery($sql);
							}
						}
						else if ($act =='update')
						{
							$sql = "delete from  documentaccess  where doid = $doid";
							$base->dbquery($sql);
							foreach ($akses as $k=>$v)
							{
								$sql = "INSERT INTO documentaccess (\"doid\", \"did\") VALUES ($doid, $v);";
								$base->dbquery($sql);
							}
						}
					}
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=pustaka_upload&{MYSID}');window.close();;</script>");
		  }
		  //$base->db->debug=false;
    	  $this->tpl = $tpl;
	}
}
?>