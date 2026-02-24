<?php
/**
 * Adityo <a_d_i_t@yahoo.com>
 * Last edited by Jaya <jaya_studiocs@yahoo.com> on 2004-2-24
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class MasterData_group extends Modules
{
  var $tpl     = "";
  var $modname = "Akses Aplikasi";
	var $errmsg  = "";
	var $group_tpp = array(35=>'yes',36=>'yes');

  //parameter 'base' is a caller class that extends base class
  function masterdata_group(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata_group : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata_group : no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/masterdata_group_flow.png');
    $this->tpl =& $tpl;
	}/*}}}*/

  function sub_masterdata_user_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang($this->modname)));

    $menus = array(
          $base->getLang('User') => '?mod=masterdata_group&cmd=list_user&' . SID,
          $base->getLang('Group') => '?mod=masterdata_group&cmd=list_group&' . SID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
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


  /** list user */
  function sub_list_group($base)/*{{{*/
  {

   //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	 $tpl = $base->_get_tpl('group_list.html');
    $tpl->defineDynamicBlock(array('row'));
    $nama_group = $this->get_var('nama_group','');
    $tpl->assign('VNAMA_GROUP',$nama_group);
    
    $sql = "SELECT * FROM web_group WHERE LOWER(wgname) like LOWER('%$nama_group%') order by wgname";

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

    if ($rs->EOF)
    {
      $tpl->assign('row','<tr><td colspan=4>'.$base->GetLang('Data Tidak Ditemukan').'</td></tr>');
    }

    $tpl->assign(array(
      'TITLE'    => 'List Group Permission',
			'SID'    => SID,
			'Nama_Group'=>$base->getLang('Nama Group'),
            'Cari'=>$base->getLang('Cari'),
			'Tambah'=>$base->getLang('tambah'),
			));

    while (!$rs->EOF)
    {
			$wgperm = unserialize($rs->fields['wgperm']);
			$nr = 0;
			unset($wg);
      if (is_array($wgperm))
			foreach($wgperm as $k =>$v)
			{		
					$v =explode('-',$v); // amid = $v[0], asmid = $v[1] 
					$perm = $base->dbquery("select a.*,b.* from appsubmodule a,appmodule b where a.amid=b.amid and a.asmid ='$v[1]' ");

					$mod =  ($v[0] != $perm->fields['amid'])? '': '<strong>'.$perm->fields['modtitle'].'</strong>'.'<br>';

					if($cek == $v[0] && $nr >0 )$mod ='';

					$wg .= $mod.$perm->fields['description'].'<br> '  ;
					$cek = $v[0];
					$nr++;
			}
			
      $tpl->assignDynamic('row', array(
        'VGROUP'  => $rs->fields['wgname'] . " [ID:{$rs->fields['wgid']}]",
				'VWGID'    =>$rs->fields['wgid'],
        'VWGPERM'   => $wg,
									));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_add_group($base)/*{{{*/
	{
		if($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('group_add.html');
		$tpl->defineDynamicBlock(array('row'));
		$wgid = @intval($this->get_var('wgid'));
		$act = ($wgid !='')? 'edit':'add';
		
		$name ='';
		$button ='';
		if($wgid !='')
		{
			$swl_gr = "select wgname,wgperm from web_group where wgid = '$wgid'";
			$rs_gr = $base->dbquery($swl_gr);
			$name = $rs_gr->fields['wgname'];
			$button = "<input type='button' class='buttons' name='delete' value=' Delete ' onclick=\"window.location.replace('?mod=masterdata_group&cmd=add_group_act&act=delete&wgid=".$wgid."&".SID."');\"";
		}
		
		$tpl->assign(array(
      'TITLE'    => $base->getLang('Tambah')."&nbsp;"."Group Permission",
			'VWGID'=>$wgid,
			'VACT' =>$act,
			'VNAMA_GROUP'=>$name,
			'BUTTON'=>$button,
			'Nama_Group'=>$base->getLang('Nama Grup'),
			'Tutup'=>$base->getLang('tutup'),
			'SID'    => SID
			));
	
		$sql = "select a.*,b.modtitle from appsubmodule a,appmodule b
						LEFT JOIN appmenu c ON (c.apmid = b.amid)
						where a.amid=b.amid --AND c.is_show = 't'  
						order by b.amid,a.description";
		$rss= $base->db->Execute($sql);
		$jml_row= $rss->RecordCount();
		
		$rs = $base->dbquery($sql);

		if($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$cek="f";
		$no=-1;
		while(!$rs->EOF)
		{		
				$max=$base->dbGetOne("SELECT COUNT(asmid) FROM appsubmodule WHERE amid=".$rs->fields['amid']." GROUP BY amid");
        $asmid=array();
				if($wgid != '')
				{
					$asmid = unserialize($rs_gr->fields['wgperm']);					
					$as = $rs->fields['asmid'];
          if (is_array($asmid))
					foreach($asmid as $v => $k)
					{
						$cek_as = explode('-',$k);
						($cek_as[1] == $as )? $check ="CHECKED" : $check ="";
						if ($cek_as[1]==$as) break;
					}
				}
				
				if($jml_row % 2 == '0')
				{
					$jml_baris = $jml_row / 2;
				}else{
					$jml_baris = ceil($jml_row / 2) ;
				}
					
				for($a=0;$a<3;$a++)
				{	
				($a == 0 )?$tr = "<tr>": $tr = "";
				($a == 2 )?$tre = "</tr>": $tre = "";

				if($amid == $rs->fields['amid'] )
					{	
						
						$tpl->assignDynamic('row',array(
													'TR'=>$tr,
													'TRE'=>$tre,													
													'VMOD'=>'',
													'VSUBMOD'=>"<tr style=\"display:none;\" id=\"trc[".$no."][".($mo)."]\"><td align=\"left\" class=\"linebuttom_grey\">&nbsp;&nbsp;&nbsp;&nbsp;<input type=\"checkbox\" name=\"asmid[]\" id=\"t[$no][$mo]\" value=\"{VAMID}-{VASMID}\" onClick=\"toogle_parent($no,$max);\" class=\"small_checkbox\" {CHECK}>{VDESC}</td></tr>\r\n",
													'VDESC'	=>$rs->fields['description'],
													'VASMID'	=>$rs->fields['asmid'],
													'VAMID'	=>$rs->fields['amid'],
													'CHECK'=>$check
													));
						}else{
						$temp_maxparent=0;
            if (is_array($asmid))
						foreach($asmid as $v => $k)
						{
							$cek_as = explode('-',$k);
							if ($cek_as[0]==$rs->fields['amid']) $temp_maxparent++;	
						}
						($temp_maxparent==$max)?$check1="CHECKED" : $check1="";
						$mo=0;
						$no++;
						$tpl->assignDynamic('row',array(
													'TR'=>'',
													'TRE'=>'',
													//'VMOD'=>"<tr><td align=\"left\" colspan=\"2\"><input type=\"checkbox\" name=\"amid[".$no."]\" value=\"{VAMID}\" ><strong>".$rs->fields['modtitle']."</strong></td></tr>",
													'VMOD'=>"<tr><td align=\"left\" class=\"linebuttom_grey\" bgcolor=\"#E2E2E2\"><a href=\"#\" onClick=\"showHide($no,$max,this);return false;\">[+]</a><input type=\"checkbox\" name=\"amid[{VAMID}]\" id=\"t[$no][$mo]\" value=\"{VAMID}\" $check1 onclick=\"toogle_child(this,$no,$max);\"><strong>".$rs->fields['modtitle']."</strong></td></tr>\r\n",
													'VSUBMOD'=>"<tr style=\"display:none;\" id=\"trc[".$no."][".($mo+1)."]\"><td align=\"left\" class=\"linebuttom_grey\">&nbsp;&nbsp;&nbsp;&nbsp;<input type=\"checkbox\" name=\"asmid[]\" id=\"t[$no][".($mo+1)."]\" value=\"{VAMID}-{VASMID}\" {CHECK} onClick=\"toogle_parent($no,$max);\" class=\"small_checkbox\">{VDESC}</td></tr>\r\n",
													'VDESC'	=>$rs->fields['description'],
													'VAMID'	=>$rs->fields['amid'],
													'VASMID'	=>$rs->fields['asmid'],
													'CHECK'=>$check
													));
						$mo++;
						}
					}
					$mo++;
					$amid = $rs->fields['amid'];
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_add_group_act($base)/*{{{*/
	{
		$act = $this->get_var('act');
		$wgperm = $this->P['asmid'];
		$ser_wgperm = serialize($wgperm);
		$nm_group = $this->get_var('nama_group');

		if($act =='add')
		{
            //cek jika dah ada alert
            $jml = $base->dbgetone("select count(*) as JML from web_group where upper(wgname) like upper('$nm_group')");
			if($jml>0){
                die("<script language='javascript'>
                alert('".$base->getLang('Group $nm_group sudah ada, tambah gagal')."');
                window.location.replace('?mod=masterdata_group_add&cmd=add_group&".MYSID."');
                </script>");
			}
			$sql = "insert into web_group(wgname,wgperm) values ('$nm_group','$ser_wgperm')";
			$base->dbquery($sql);
		
		}elseif($act =='edit'){  
			//$base->dbquery("delete from web_group where wgid='".$this->get_var('wgid')."'");

			//$sql = "insert into web_group(wgname,wgperm) values ('$nm_group','$ser_wgperm')";
			$sql = "UPDATE web_group SET wgperm='$ser_wgperm',wgname='$nm_group' WHERE wgid='".@intval($this->get_var('wgid'))."'";
			$base->dbquery($sql);

		}elseif($act =='delete')
		{
			$wgid = $this->get_var('wgid');
			//check: tpp ga bisa di hapus ya ...
			foreach ($this->group_tpp as $k=>$v)
			{
				if ($k == $wgid)
				{
					htmldie("Anda Tidak dapat menghapus group TPP");
				}
			}
			$base->dbquery("delete from web_group where wgid='".$this->get_var('wgid')."'");

		}
		$rnd = rand(0,10000);
		die("<script language='javascript'>window.opener.location.replace('?mod=masterdata_group&cmd=list_group&rnd={$rnd}&".MYSID."');window.close();</script>");

	}/*}}}*/


}

?>
