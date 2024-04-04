<?php
/**
 * @author ary andriansyah 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class diagnosa extends modules
{
	var $tpl = "";
	var $modname = "Diagnosa";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
    function diagnosa(&$base,$submenu="")/*{{{*/
		{
    if (!defined("BASE_LOADED")) die("Diagnosa: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Diagnosa: no submenu '$submenu' function");
    return $this;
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
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/modul_mcu.png');
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_diagnosa_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("diagnosa_list.html");
		$tpl->defineDynamicBlock('row');
		$key = $this->get_var('key');
		
		$tpl->assign(array(
			'KEY'		=>	$key,
			'No.Daftar_Terperinci'=>$base->getlang('No.Daftar Terperinci'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Hapus_Data'=>$base->getlang('Hapus Data'),
			'SID'		=>	MYSID
			));
		
		$key = strtolower($key);
		$sql = "select * from icd_diagnosa ";
		$sql .= ($key!='')?" where ((lower(no_dtd) like '%%".$key."%%') or (lower(diagnosa_name) like '%%".$key."%%') or (lower(no_terperinci) like '%%".$key."%%'))":"";
		$sql .= " order by no_dtd, lower(diagnosa_name)";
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
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan=5>No Data Found</td></tr>');
		else {
			$i = 1+($this->get_var('row')*$base->kcfg['maxnum']);
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'NO'		=>	$i,
					'DTD'		=>	$rs->fields['no_dtd'],
					'NDT'		=>	$rs->fields['no_terperinci'],
					'DIAG'		=>	$rs->fields['diagnosa_name'],
					'ICDDID'	=>	$rs->fields['icddid'],
					'SID'		=>	MYSID
				));
				
				$i++;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_diagnosa_edit($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('diagnosa_edit.html');
		$icddid = $this->get_var('icddid', 0);
		$sql = "select * from icd_diagnosa where icddid=".$icddid;
		$rs = $base->dbQuery($sql);
        

		if($rs->fields['penyebab_kecelakaan'] == 't') $checked_kecelakaan = 'checked';
		else  $checked_kecelakaan = '';

		if($rs->fields['uncheck_rl2b'] == 't') $checked_rl2b = 'checked';
		else  $checked_rl2b = '';
		
		if($rs->fields['uncheck_rl2a'] == 't') $checked_rl2a = 'checked';
		else  $checked_rl2a = '';
		
		if($rs->fields['check_rl2b1'] == 't') $checked_rl2b1 = 'checked';
		else  $checked_rl2b1 = '';
		
		if($rs->fields['check_rl2a1'] == 't') $checked_rl2a1 = 'checked';
		else  $checked_rl2a1 = '';
		
		$tpl->assign(array(
			'ICDDID'		=>	$icddid,
			'DTD'			=>	$rs->fields['no_dtd'],
			'NDT'			=>	$rs->fields['no_terperinci'],
			'DIAG'			=>	$rs->fields['diagnosa_name'],
			'checked_rl2b'	=>	$checked_rl2b,
			'checked_rl2a'	=>	$checked_rl2a,
			'checked_rl2b1'	=>	$checked_rl2b1,
			'checked_rl2a1'	=>	$checked_rl2a1,
			'checked_kecelakaan'	=>	$checked_kecelakaan,            
			'Diagnosa'		=>$base->getLang('Diagnosa'),
			'No.Daftar_Terperinci'=>$base->getLang('No.Daftar Terperinci'),
			'Simpan'=>$base->getLang('Simpan'),
			'Batal'=>$base->getLang('Batal'),
			'SID'		=>	MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_diagnosa_act($base)/*{{{*/
	{
		//$base->db->debug = false;
		$rec = $this->P;
		$diagnosa_name=$this->get_var('diagnosa_name');
		$no_dtd=$this->get_var('no_dtd');
		$icddid = $this->get_var('icddid', 0);
		$no_terperinci = $this->get_var('no_terperinci');
		$sql = "select * from icd_diagnosa where icddid=".$icddid;
		$check_rl2a=$this->get_var('uncheck_rl2a');
		$check_rl2b=$this->get_var('uncheck_rl2b');
		$check_rl2a1=$this->get_var('check_rl2a1');
		$check_rl2b1=$this->get_var('check_rl2b1');
		$penyebabkecelakaan=$this->get_var('penyebab_kecelakaan');
		$rs = $base->dbQuery($sql);
		
		if ($check_rl2a=='t') $check_rl2a='t';
		else  $check_rl2a='f';
		if ($check_rl2b=='t') $check_rl2b='t';
		else  $check_rl2b='f';
		if ($check_rl2a1=='t') $check_rl2a1='t';
		else  $check_rl2a1='f';
		if ($check_rl2b1=='t') $check_rl2b1='t';
		else  $check_rl2b1='f';
		if ($penyebabkecelakaan=='t') $sebab='t';
		else  $sebab='f';
		
		if($rs->EOF)
		{
			//$rec['icddid'] = $base->dbGetOne("select nextval('icd_diagnosa_icddid_seq')");
			$rec['icddid'] = $base->dbGetOne("select max(icddid)+1 from icd_diagnosa");
			$sqli = $base->db->getInsertSql($rs, $rec);
			$base->dbQuery($sqli);
		}
		else
		{			
			
			$sql1 = "UPDATE icd_diagnosa 
						SET no_dtd='$no_dtd',no_terperinci='$no_terperinci',diagnosa_name='$diagnosa_name',
						uncheck_rl2a='$check_rl2a',uncheck_rl2b='$check_rl2b',check_rl2a1='$check_rl2a1',check_rl2b1='$check_rl2b1' ,
                        penyebab_kecelakaan='".$sebab."'
						WHERE icddid='$icddid'";
			$rs  = $base->dbQuery($sql1);
			
            
			//$sqli = $base->db->getUpdateSql($rs, $rec);
			//$base->dbQuery($sqli);
		}
		die('<script language="javascript">
				window.opener.location.reload();
				window.close();
			</script>');
	
	}/*}}}*/
	
	function sub_diagnosa_delete($base)/*{{{*/
	{
		$base->db->debug = false;
		$row = $this->get_var('row', 0);
		$icddid = $this->get_var('icddid', 0);
		$sql = "delete from icd_diagnosa where icddid=".$icddid;
		$rs = $base->dbQuery($sql);
		//die();
		die('<script language="javascript">
				window.location.replace(\'?mod=diagnosa_assign&cmd=diagnosa_list&row='.$row.'&'.MYSID.'\');
			</script>');
	}/*}}}*/
  	
}	
?>
