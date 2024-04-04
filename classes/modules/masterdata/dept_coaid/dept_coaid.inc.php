<?php
/**
 * Adit <a_d_i_t@yahoo.com>
 * created on fri 30-01-2004 11:00
*/

class dept_coaid extends MasterData
{
  var $modname = "Coaid Department";
	
	//parameter 'base' is a caller class that extends base class
  function dept_coaid(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("dept_coaid: base class not loaded");

    //run parent's constructor
    $this->MasterData($base,$submenu);

    return $this;
  }/*}}}*/

 	function sub_dept_coaid_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('dept_coaid_list.html');
		$tpl->defineDynamicBlock(array('row'));

		$tpl->assign(array(
		          'SID' => SID,
							'MSG' =>$this->errmsg,
							'TITLE' =>$base->getlang('List Kode Transaksi Department'),
						  'NO'  =>$base->getlang('No.'),
						  'DEPT_NAME' =>$base->getlang('Nama Departemen'),
						  'COAID_NAME'=>$base->getlang('Kode Transaksi'),
							'ADD_BUTTON'=>$base->getlang('ISI KODE TRANSAKSI')
							));

    $sql = "SELECT b.did,b.name_formal,a.gmtcode||' '||a.gmtdesc AS gmt,a.gmtid
            FROM gl_master_trans a,department b
						WHERE b.gmtid=a.gmtid and b.gmtid IS NOT NULL";
		$rs = $base->dbquery($sql);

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

		if($rs->EOF)
		{	
			$tpl->assign('row','');
		}

		$num=(@intval($this->Q['row']))*15;
		$no = '1';
    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
						'VNO' =>$no+$num,
            'SID' => SID,
						'VDID'=> $rs->fields['did'],
            'VDEPT_NAME' => $rs->fields['name_formal'],
            'VCOAID_NAME' => $rs->fields['gmt'],
						'VCOAID'=> $rs->fields['gmtid']
            ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
			$no++;
    }
    
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_dept_coaid_add($base)/*{{{*/
	{
		$tpl				= $base->_get_tpl('dept_coaid_add.html');

		$act			= $this->get_var('act');
		$gmtid		= @intval($this->get_var('gmtid'));
		$did			= @intval($this->get_var('did'));
		$error		=	$this->get_var('error');

    $sql_a = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
		$rs_a  = $base->dbquery($sql_a);
		$vcoaid = $rs_a->getmenu2('gmtid',$gmtid,true,false,0,'class="textbox"');

			$tpl->assign(array(
											'SID'			=>SID,
											'NEW_COA'=>$base->getLang('Tambah Data'),
											'SUBMIT'=>$base->getLang('SUBMIT'),
											'CLOSE'=>$base->getLang('Tutup'),
											'DEPT'=>$base->getLang('Departemen'),
											'NO_COAID'=>$base->getLang('Kode Transaksi'),
											'VCOAID'=>$vcoaid,
											'MSG' => $error
												));
		
		if($act == 'add')
		{
			$tpl->assign('ADD_TITTLE'	,$base->getLang('Tambah Data Kode Transaksi Departemen'));
			$tpl->assign('VACT'	,'add');
			$tpl->assign('VDID'	,'');
			$sql_dept = "(SELECT '[".$base->getLang('Pilih Departemen')."]' as name_formal,-1 as did) UNION select name_formal,did from department where gmtid is null and is_inactive='f' and (admit_inpatient='t' OR admit_outpatient='t') ORDER BY name_formal desc";
			$rs_dept = $base->dbquery($sql_dept);
			$tpl->assign('VDEPT',$rs_dept->getmenu2('did',$did,false,false,0,'class="textbox"'));
		}
    else
    {
			$tpl->assign('ADD_TITTLE'	,$base->getLang('Edit Kode Transaksi Departemen'));
			$tpl->assign('VACT'	,'edit');
			$tpl->assign('VDID'	,"<input type=\"hidden\" name=\"did\" value=\"".$did."\">");
			$rs_name = $base->dbquery("select name_formal from department where did='$did'");
			$tpl->assign('VDEPT','<strong>'.$rs_name->fields['name_formal'].'</strong>');
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_dept_coaid_act($base)/*{{{*/
	{		
			$gmtid = @intval($this->get_var('gmtid'));
			$did		= @intval($this->get_var('did'));
			$act    = $this->get_var('act');
		
			$modify_id	=$_SESSION['userdata']->pid;
			$modify_time	=time();
	
			//$rs_cek = $base->dbquery("select coaid from department where coaid='$coaid'");
			//if(!$rs_cek->EOF && $rs_cek->fields['coaid'] != $coaid)
			//{
		//		$error = "COAID tidak boleh sama !";
		//		die("<script language='javascript'>window.location='?mod=dept_coaid_add&did=".$did."&act=".$act."&error=".$error."&".SID."'
		//	}
			if($gmtid != ''  && $did !=''){
				$sql = "UPDATE department SET gmtid='$gmtid',modify_id='$modify_id',modify_time=now() where did='$did'";
				$rs = $base->dbquery($sql);
			}
      elseif ($gmtid == ''  && $did !='')
      {
				$sql = "UPDATE department SET gmtid = NULL,modify_id='$modify_id',modify_time=now() where did='$did'";
				$rs = $base->dbquery($sql);
      }

			if(!$rs)
			{
				$error = "".$base->getLang('Ada kesalahan system')." !";
				die("<script language='javascript'>window.location='?mod=dept_coaid_add&did=".$did."&act=".$act."&error=".$error."&".SID."'</script>");
			}
			
			$this->sub_dept_coaid_list($base);
		}/*}}}*/
}

?>
