<?php
/**
 * @author Jaya <jaya_studiocs@yahoo.com>
 * TODO:
 * - ICD Grouping
*/

class icd_group extends nurse
{
	var $tpl = "";
	var $modname = "ICD Group";

	function sub_icd_group_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
		$tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));
    $menus = array(
					$base->getLang('Setup Group') => '?mod=icdgroup_setup&' . MYSID,
     			$base->getLang('ICD Group') => '?mod=icdgroup_assign&' . MYSID,
     			$base->getLang('Assign ICD') => '?mod=icd_assign&' . MYSID,
				Assign."&nbsp;".$base->getLang('Diagnosa') => '?mod=diagnosa_assign&cmd=diagnosa_list&' . MYSID,
          Assign."&nbsp;".$base->getLang('Diagnosa Departemen') => '?mod=icd_assign_dept&' . MYSID
					);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

	//==========Setup Group===============
	function sub_icdgroup($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('icdgroup_list.html');
		$tpl->defineDynamicBlock('row');
		//static assign
		$tpl->assign(array(
					'LIST'	=>	$base->getLang('Setup Group'),
					'KODE'	=>	$base->getLang('No'),
					'NM'	=>	$base->getLang('Nama Group ICD'),					
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'ADDNEW'	=>	$base->getLang('Tambah Group ICD'),
					'SID'	=>	SID
					));
		//sql
		$sql = "SELECT * FROM icd_igroup ORDER BY igid";
		$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		
		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KET',''.$base->getLang('Data masih Kosong').' !!!');
		}
		else $tpl->assign('KET','');
		$no=1;
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=setup_aksi_icdgroup&aksi=edit&igid='.$rs->fields['igid'].'&'.SID.'" onClick="NewWindow(this.href,\'setupicdgroup\',\'400\',\'150\',\'no\');return false;"><img src="images/icon/waiting.gif" align="absmiddle" border="0" alt="'.$base->getLang('Edit Group ICD').'!"></a> <a href="?mod=icdgroup_act&aksi=delete&igid='.$rs->fields['igid'].'&'.SID.'" onClick="return confirm(\''.$base->getLang('Anda Yakin akan menghapus ICD Group').' '.$rs->fields['igname'].' ?\');"><img src="images/icon/cancel_admission.gif" align="absmiddle" border="0" alt=Delete ICD Group!"></a>';
			$tpl->assignDynamic('row',array(
						'VKODE'	=>	$no,
						'VNM'	=>	$rs->fields['igname'],							
						'VFUNGSI'	=>	$fungsi
						));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
		
	function sub_aksi_icdgroup($base)/*{{{*/
	{
		$igid=$this->get_var('igid');
		if ($this->get_var('aksi')=='edit')
		{			
			$tpl = $base->_get_tpl('edit_icdgroup.html');
			//sql
			$sql = "SELECT * FROM icd_igroup WHERE igid=$igid";
			$rs = $base->dbquery($sql);			
			$tpl->assign(array(
						'TITLE'	=>	$base->getLang('Edit Group ICD'),
						'NM'	=>	$rs->fields('igname'),
						'AKSI'	=>	'edit&igid='.$igid,
						'BUTTON'	=>	$base->getLang('Update'),'Batal'=>$base->getLang('batal'),
						'Nama_Grup_ICD'=>$base->getLang('Nama group ICD')
						));
			
			$this->tpl = $tpl;
		}
		elseif ($this->get_var('aksi')=='add')
		{			
			$tpl = $base->_get_tpl('edit_icdgroup.html');		
			$tpl->assign(array(
						'TITLE'	=>	$base->getLang('Tambah Group ICD'),
						'NM'	=>	'',
						'AKSI'	=>	'add',
						'BUTTON'	=>	$base->getLang('Tambah'),
						'Batal'=>$base->getLang('batal'),
						'Nama_Grup_ICD'=>$base->getLang('Nama group ICD')
						));
			
			$this->tpl = $tpl;
		}			
	}/*}}}*/

	function sub_icdgroup_act($base)/*{{{*/
	{
		if ($this->get_var('aksi')=='edit')
		{
			//update
			$sql = "UPDATE icd_igroup SET igname='".$this->get_var('nm_igid')."' WHERE igid='".$this->get_var('igid')."'";
			$rs = $base->dbquery($sql);
			die("<script language='javascript'>window.opener.location.replace('?mod=icdgroup_setup&".SID."');window.close();</script>");
		}
		elseif ($this->get_var('aksi')=='add')
		{
			//insert
			$nmigid = $this->get_var('nm_igid');
			$sql = "INSERT INTO icd_igroup(igname) VALUES('{$nmigid}')";
			$rs = $base->dbquery($sql);
			die("<script language='javascript'>window.opener.location.replace('?mod=icdgroup_setup&".SID."');window.close();</script>");
		}
		elseif ($this->get_var('aksi')=='delete')
		{
			$igid = $this->get_var('igid');
			//delete
			$sql = "DELETE FROM icd_igroup WHERE igid=$igid";
			$rs = $base->dbquery($sql);

			die("<script language='javascript'>window.location.replace('?mod=icdgroup_setup&".SID."');</script>");
		}		
	}/*}}}*/

	//==========ICDGroup Assign===============
	function sub_icdgroup_assign($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('assign_icdgroup_list.html');
		$tpl->defineDynamicBlock('row');
		//static assign
		$tpl->assign(array(
					'LIST'	=>	$base->getLang('Assign ICD Group'),
					'KODE'	=>	$base->getLang('No'),
					'NM'	=>	$base->getLang('Nama ICD'),					
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'ADDNEW'	=>	$base->getLang('Assign ICD'),
					'IGID'	=>	$this->get_var('igid'),
					'SID'	=>	MYSID
					));
		$sql="SELECT igname,igid FROM icd_igroup ORDER BY igid";
		$rs_ig=$base->dbquery($sql);
		$tpl->assign('ICDGROUP',$rs_ig->getMenu2('igid',$this->get_var('igid'),true,false,0, 'class="textbox" onchange="this.form.submit();"'));
		//sql
		$sql = ($this->get_var('igid')=='')?"SELECT a.*,b.*,c.* FROM icd_grdetail a,icd_igroup b,icd10 c WHERE a.igid=b.igid AND a.icdid=c.icdid ORDER BY c.icdid":"SELECT a.*,b.*,c.* FROM icd_grdetail a,icd_igroup b,icd10 c WHERE a.igid=b.igid AND a.igid=".$this->get_var('igid')." AND a.icdid=c.icdid ORDER BY c.icdid ";
		$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
	
		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KET','Data masih Kosong !!!');
		}
		else $tpl->assign('KET','');
		$no=1;$igid_parent='';
		while (!$rs->EOF)
		{			
			$fungsi = '<a href="?mod=assign_icdgroup_act&aksi=delete&igid='.$this->get_var('igid').'&igdid='.$rs->fields['igdid'].'&'.SID.'" onClick="return confirm(\''.$base->getLang('Anda Yakin akan menghapus menghilangkan ICD tersebut dari Grup').' '.$rs->fields['igname'].' ?\');"><img src="images/icon/cancel_admission.gif" align="absmiddle" border="0" alt="Delete '.$base->getLang('dari').' ICD Group!"></a>';
			if ($rs->fields['igid']!=$igid_parent)
			{
				$tpl->assignDynamic('row',
						array('PARENT'	=>	'<tr bgcolor="#E2E2E2"><td align="center">&nbsp;</td><td align="left" colspan="2"><strong>'.$rs->fields['igname'].'</strong></td></tr>'));
			}
			else
			{
				$tpl->assignDynamic('row',
						array('PARENT'	=>	''));
			}
			$tpl->assignDynamic('row',array(
						'VKODE'	=>	$rs->fields['kode'],
						'VNM'	=>	$rs->fields['nama'],							
						'VFUNGSI'	=>	$fungsi
						));
			$igid_parent=$rs->fields['igid'];
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;			
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_aksi_icdgroup_assign($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('assign_icd_list_group.html');
		$tpl->defineDynamicBlock('row1');
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('DRG ICD-10'),
					'KODE_ICD'	=>	$base->getLang('Kode ICD'),
					'NM_ICD'	=>	$base->getLang('Nama ICD'),
					'GROUPNM'	=>	$base->getLang('Nama Group'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'IGID'	=>	$this->get_var('igid'),
					'KEY'	=>	$this->get_var('key'),
					'SEL1'	=>	($this->get_var('by')==1)?' SELECTED':'',
					'SEL2'	=>	($this->get_var('by')==2)?' SELECTED':'',
					));
		$key = ucwords($this->get_var('key'));		
		if ($this->get_var('by')==1)	$sql_search=" WHERE kode LIKE '{$key}%'";
		elseif ($this->get_var('by')==2) $sql_search=" WHERE nama LIKE '{$key}%'";
		//sql
		$sql = "SELECT * FROM icd10".$sql_search." ORDER BY kode";
		$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'KET'	=>	'Tidak Ada Data yang cocok dengan Key yang anda masukkan.'
						));
		}
		else
		{
			$tpl->assign('KET','<br><input type="submit" name="submit" class="buttons" value="'.$base->getLang(' Assign ICD ').'">');
			$min=$rs->fields['icdid'];
			$max=$min;						
			$sql_igd=($this->get_var('igid')=='')?"SELECT igname,igid FROM icd_igroup ORDER BY igid":"SELECT igname,igid FROM icd_igroup WHERE igid=".$this->get_var('igid')." ORDER BY igid";
			$gr_rs=$base->dbquery($sql_igd);			
		}
    $i=1;
		while (!$rs->EOF)
		{
			if (strlen($rs->fields['kode'])==3)
			{ //parent
				$rs->fields['kode'] = "<strong>".$rs->fields['kode']."</strong>";
				$rs->fields['nama'] = "<strong>".$rs->fields['nama']."</strong>";
				$bgcolor="#EAF6EC";
				$img = '';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	'<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>'));
			}
			else
			{	//child
				$bgcolor="#f5f5f5";
				$img = '<img src="images/icon/child1.gif" align="absmiddle" border=0 alt="Child">';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	''));
			}
			$group=($this->get_var('igid')=='')?$gr_rs->getMenu2('igidnm'.$rs->fields['icdid'],$this->get_var('igid'),true,false,0, 'class="buttons"'):$gr_rs->getMenu2('igidnm'.$rs->fields['icdid'],$this->get_var('igid'),false,false,0, 'class="buttons"');
			$gr_rs->moveFirst();
			$max=$rs->fields['icdid'];
			$tpl->assignDynamic('row1',array(
						'BGCOLOR'	=>	$bgcolor,
						'VKODE_ICD'	=>	$rs->fields['kode'],
						'VNAMA_ICD'	=>	$img." ".$rs->fields['nama'],
						'VFUNGSI'	=>	"",
						'MOD'	=>	"aksi_icdgroupassign",
						'ICDID'	=>	$rs->fields['icdid'],
						'IGID'	=>	$this->get_var('igid'),
						'GROUP'	=>	$group
						));
			$tpl->parseConcatDynamic('row1');
      $i++;
			$rs->moveNext();
		}
		$tpl->assign(array('MIN'	=>	$min,'MAX'	=>	$max));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_add_icdgroupassign($base)/*{{{*/
	{	
		$min=$this->get_var('min');
		$max=$this->get_var('max');
		$igid = $this->get_var('igid');				
		$by = $this->get_var('by');
		$key = $this->get_var('key');
		$cari = $this->get_var('cari');
		for ($i=$min;$i<=$max;$i++)
		{
			if (($this->get_var('icdid'.$i))&&($this->get_var('igid')))
			{
				$icdid = $this->get_var('icdid'.$i);
				$igidnm = $this->get_var('igid');
				//check data yg ada
				$sql = "SELECT * FROM icd_grdetail WHERE igid=$igidnm AND icdid=$icdid";
				$rs = $base->dbquery($sql);
				if (!$rs->EOF)
				{
					//data sudah ada
					die("<script language='javascript'>alert('Sudah ada Data yang sama!');window.location.replace('?mod=aksi_icdgroupassign&igid=$igid&key=$key&by=$by&".MYSID."');</script>");
				}
				else
				{									
					//sql insert
					$sql = "INSERT INTO icd_grdetail(igid,icdid) VALUES($igidnm,$icdid)";
					$rs = $base->dbquery($sql);					
				}
			}
		}
		die("<script language='javascript'>window.opener.location.replace('?mod=icdgroup_assign&igid=$igid&".SID."');window.close();</script>");
	}/*}}}*/

	function sub_assign_icdgroup_act($base)/*{{{*/
	{
		if ($this->get_var('aksi')=='delete')
		{
			$igdid = $this->get_var('igdid');
			$igid = $this->get_var('igid');
			//delete
			$sql = "DELETE FROM icd_grdetail WHERE igdid=$igdid";
			$rs = $base->dbquery($sql);

			die("<script language='javascript'>window.location.replace('?mod=icdgroup_assign&igid=$igid&".SID."');</script>");
		}		
	}/*}}}*/

}
