<?php
/**
 * @Author by Adityo K (a_d_i_t@yahoo.com)
 * @last Edited : Fri Jan 09 15:00:00 WIB 2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class Onedaycare extends Modules
{
  var $tpl     = "";
  var $modname = "OneDayCare";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function onedaycare(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("onedaycares: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("onedaycare: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/onedaycare_fl.png');
    $this->tpl =& $tpl;
	}/*}}}*/


	function sub_onedaycare_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

    $tpl->defineDynamicBlock('lst');
    $menus = array(
					$base->getLang('ODC jenis') => '?mod=onedaycare_jenis&' . SID,
     			$base->getLang('ODC Tarif') => '?mod=onedaycare_tarif&' . SID);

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
		else return $this->sub_view_flow($base);
	}/*}}}*/

	//------ OneDayCare jenis list ------//
	function sub_onedaycare_jenis($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('onedaycare_jenis.html');
			$tpl->DefineDynamicBlock('odc');

			$this->_static_vars_odc_jenis($tpl,$base);

			$sql	= "SELECT * FROM ocd_jenis order by odjid";
			$rs		= $base->dbQuery($sql);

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
			
			$num = ($this->Q['row'])*15;
			$no = '1';

			if($rs->EOF)
			{
				$tpl->assign('odc','');
			}
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('odc',array(
												'VNO' =>$no+$num,
												'VNAMA_ODC' =>$rs->fields['jenis'],
												'EDIT'		=>$base->getLang('Edit'),
												'HAPUS'		=>$base->getLang('Delete'),
												'VODJID' =>$rs->fields['odjid']
											));
				$tpl->parseConcatDynamic('odc');
				$rs->moveNext();
				$no++;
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

		//------ OneDayCare entry / edit form ------//
	function sub_onedaycare_jenis_add($base)
		{
			$tpl = $base->_get_tpl('onedaycare_jenis_add.html');
			$this->_static_vars_odc_jenis($tpl,$base);
			$odjid = @intval($this->get_var('odjid'));

			$sql = "SELECT * FROM ocd_jenis WHERE odjid='$odjid'";
			$rs  = $base->dbquery($sql);

			if($odjid != ''){
					$tpl->assign('TAMBAH','edit');
			}

			if($rs->EOF)
			{
				$tpl->assign('VJENIS','');
			}
			if(!$rs->EOF)
			{
				$tpl->assign(array(
								'VJENIS' =>$rs->fields['jenis'],
								'VODJID' =>$odjid,
								'SID'=>SID
								));
			}
			$tpl->assign('SID',SID);
			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}

			$this->tpl = $tpl;
		}

	//------ OneDayCare jenis form action ------//
	function sub_onedaycare_jenis_act($base)/*{{{*/
		{
			$odjid = @intval($this->get_var('odjid'));
			$action = $this->get_var('action');

			$record['jenis'] = $this->P['jenis']; 
			
			if($odjid == '') // add
			{
				$sql = "select * from ocd_jenis";
				$rs  = $base->db->Execute($sql);
				$sql_add = $base->db->getInsertSql($rs,$record);
				$base->kcfg['soft_error'] = true;
				$rs = $base->dbQuery($sql_add);
			}
			if($odjid != '' && $action == 'edit')//edit
			{
				$sql = "select * from ocd_jenis WHERE odjid='$odjid'";
				$rs  = $base->db->Execute($sql);
				$sql_edit = $base->db->getUpdateSql($rs,$record);
				if($sql_edit != ''){
				$base->kcfg['soft_error'] = true;
				$rs = $base->dbQuery($sql_edit);
				}
			}
			if($odjid != ''  && $action == 'delete')//delete
			{
				$sql_del = "DELETE FROM ocd_jenis WHERE odjid='$odjid'";
				$base->kcfg['soft_error'] = true;
				$rs_del = $base->dbQuery($sql_del);
				if ($rs_del == FALSE)
				{
					$this->page_msg = $base->getLang('Data tidak bisa di hapus, berhubungan dengan data lain ! ');
					return $this->sub_onedaycare_jenis($base);
				}	
				return $this->sub_onedaycare_jenis($base);
			}

			$base->kcfg['soft_error'] = false;
			if ($rs == FALSE)
			{
				$this->page_msg = $base->getLang('Kesalahan sistem :').$base->db->errormsg();
				return $this->sub_onedaycare_jenis_add($base);
			}
	
			return $this->sub_onedaycare_jenis($base);
			$this->tpl = $tpl;
		}/*}}}*/

	//------ OneDayCare tarif List ------//
	function sub_onedaycare_tarif($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('onedaycare_tarif.html');
			$tpl->DefineDynamicBlock('odc');

			$this->_static_vars_odc_tarif($tpl,$base);

			$sql	= "SELECT a.*,b.jenis FROM odc_tarif a,ocd_jenis b WHERE a.odjid=b.odjid order by odctid";
			$rs		= $base->dbQuery($sql);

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
			
			$num = ($this->Q['row'])*15;
			$no = '1';

			if($rs->EOF)
			{
				$tpl->assign('odc','');
			}
			while(!$rs->EOF)
			{
				($rs->fields['tarif_rs'] != '0')? $tarif_rs = $this->format_money($base,$rs->fields['tarif_rs']) : $tarif_rs = '-';
				($rs->fields['tarif_peserta'] != '0')? $tarif_peserta = $this->format_money($base,$rs->fields['tarif_peserta']):$tarif_peserta ='-';
				($rs->fields['tarif_askes'] != '0')? $tarif_askes = $this->format_money($base,$rs->fields['tarif_askes']):$tarif_askes = '-';
				($rs->fields['discount_askes'] != '0')? $discount_askes = $this->format_money($base,$rs->fields['discount_askes']): $discount_askes ='-';
				$tpl->assignDynamic('odc',array(
												'VNO' =>$no+$num,
												'VNAMA_ODC'		=>$rs->fields['jenis'],
												'VNAMA_TARIF' =>$rs->fields['nama'],
												'VTARIF_RS'		=>$tarif_rs,
												'VTARIF_PESERTA' =>$tarif_peserta,
												'VTARIF_ASKES'   =>$tarif_askes,
												'VDISCOUNT_ASKES'=>$discount_askes,
												'EDIT'		=>$base->getLang('Edit'),
												'HAPUS'		=>$base->getLang('Delete'),
												'VODJID'	=>$rs->fields['odjid'],
												'VODCTID' =>$rs->fields['odctid']
											));
				$tpl->parseConcatDynamic('odc');
				$rs->moveNext();
				$no++;
			}
			$tpl->assign('SID',SID);

			$this->tpl = $tpl;
		}/*}}}*/

	//------ OneDayCare entry /edit form ------//
	function sub_onedaycare_tarif_add($base)
		{
			$tpl = $base->_get_tpl('onedaycare_tarif_add.html');
			$this->_static_vars_odc_tarif($tpl,$base);
			$odjid  = @intval($this->get_var('odjid'));
			$odctid = @intval($this->get_var('odctid'));

			$sql_jenis ="select jenis,odjid from ocd_jenis order by odjid";
			$rs = $base->dbquery($sql_jenis);
			$tpl->assign('VODC_JENIS',$rs->getmenu2('odjid',$odjid,true,false,0,'style="width:140" class="textbox"'));
			if($odctid != ''){
			$tpl->assign(array(
								'TAMBAH'	=>$base->getLang('Edit Tarif'),
								'VEDIT'		=>'edit'
								));
			}


			$sql = "SELECT * FROM odc_tarif WHERE odctid='$odctid'";
			$rs  = $base->dbquery($sql);

			if($rs->EOF)
			{
				$tpl->assign(array(
							'VNAMA'=>'',
							'VTARIF_RS'=>'',
							'VTARIF_PESERTA'=>'',
							'VTARIF_ASKES'=>'',
							'VDISCOUNT_ASKES'=>''
							));
			}
			if(!$rs->EOF)
			{
				$tpl->assign(array(
							'VNAMA' =>$rs->fields['nama'],
							'VTARIF_RS'=>number_format($rs->fields['tarif_rs'],'','.',''),
							'VTARIF_PESERTA'=>number_format($rs->fields['tarif_peserta'],'','.',''),
							'VTARIF_ASKES'=>number_format($rs->fields['tarif_askes'],'','.',''),
							'VODCTID'	=>$odctid,
							'VDISCOUNT_ASKES'=>number_format($rs->fields['discount_askes'],'','.','')
								));
			}
					//		= number_format($number, 2, '.', '');
			$tpl->assign('SID',SID);
			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}

			$this->tpl = $tpl;
		}
	
	//------ OneDayCare form action ------//
	function sub_onedaycare_tarif_act($base)/*{{{*/
		{
			$odctid = @intval($this->get_var('odctid'));
			$action = $this->get_var('action');

			$record = array(
									'odjid' =>@intval($this->P['odjid']),
									'nama' =>$this->P['nama'],
									'tarif_rs' =>$this->P['tarif_rs'],
									'tarif_peserta' =>$this->P['tarif_peserta'],
									'tarif_askes' =>$this->P['tarif_askes'],
									'discount_askes' =>$this->P['discount_askes'],
									'modify_id' =>$_SESSION['userdata']->pid
								);
			
			if($odctid == ''  && $action == '') // add
			{
				$record['create_id'] = $_SESSION['userdata']->pid;
				$sql = "select * from odc_tarif";
				$rs  = $base->db->Execute($sql);
				$sql_add = $base->db->getInsertSql($rs,$record);
				$base->kcfg['soft_error'] = true;
				$rs = $base->dbQuery($sql_add);
			}
			if($odctid != ''  && $action == 'edit')//edit
			{
				$sql = "select * from odc_tarif WHERE odctid='$odctid'";
				$rs  = $base->db->Execute($sql);
				$sql_edit = $base->db->getUpdateSql($rs,$record);
				if($sql_edit != ''){
				$base->kcfg['soft_error'] = true;
				$rs =  $base->dbQuery($sql_edit);
				}
			}
			if($odctid != ''  && $action == 'delete')//delete
			{
				$sql_del = "DELETE FROM odc_tarif WHERE odctid='$odctid'";
				$base->dbQuery($sql_del);
				return $this->sub_onedaycare_tarif($base);
			}

			$base->kcfg['soft_error'] = false;

			if ($rs == FALSE)
			{
				$this->page_msg = $base->getLang('Ada Kesalahan sistem pengisian data ! '). $base->db->errormsg();
				return $this->sub_onedaycare_tarif_add($base);
				
			}
	
			return $this->sub_onedaycare_tarif($base);
			$this->tpl = $tpl;
		}/*}}}*/

	//===============private===============
	function _static_vars_odc_jenis(&$tpl,&$base)
		{
			$tpl->assign(array(
										'TITLE_ODC' =>$base->getLang('List Jenis Pelayanan'),
										'TITLE_ADD'	=>$base->getLang('Add Jenis Pelayanan'),
										'NO'				=>$base->getLang('No'),
										'NAMA_ODC'	=>$base->getLang('Nama Pelayanan'),
										'TAMBAH'		=>$base->getLang('Tambah'),
										'BATAL'		=>$base->getLang('Batal')
										));
		}

	function _static_vars_odc_tarif(&$tpl,&$base)
		{
			$tpl->assign(array(
										'TITLE_ODC_TARIF' =>$base->getLang('List Tarif Pelayanan'),
										'TITLE_ADD'	=>$base->getLang('Add Tarif Pelayanan'),
										'NO'				=>$base->getLang('No'),
										'NAMA'			=>'&nbsp;&nbsp;'.$base->getLang('Nama Tarif'),
										'NAMA_TARIF'			=>'&nbsp;&nbsp;'.$base->getLang('Nama Tarif'),
										'ODC_JENIS' =>'&nbsp;&nbsp;'.$base->getLang('Jenis Pelayanan'),
										'TARIF_RS'	=>'&nbsp;&nbsp;'.$base->getLang('Tarif RS'),	
										'TARIF_PESERTA' =>'&nbsp;&nbsp;'.$base->getLang('Tarif Peserta'),
										'TARIF_ASKES'		=>'&nbsp;&nbsp;'.$base->getLang('Tarif Askes'),	
										'DISCOUNT_ASKES'=>'&nbsp;&nbsp;'.$base->getLang('Disc. Askes'), 
										'NAMA_ODC'	=>$base->getLang('Pelayanan'),
										'VEDIT'		=>'',
										'TAMBAH'		=>$base->getLang('Tambah Tarif'),
										'BATAL'		=>$base->getLang('Batal')
										));
		}

}

?>
