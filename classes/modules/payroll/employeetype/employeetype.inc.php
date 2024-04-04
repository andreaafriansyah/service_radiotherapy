<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class employeetype extends Payroll {
	var $tpl = "";
	var $modname = "employeetype";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function employeetype(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("employeetype: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("employeetype: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	*  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_employeetype($base);
	}/*}}}*/
	
	/** sub_list_employeetype
	*	buat nampilin daftar employeetype yang tersedia di dalem database employeetype
	*/
	function sub_list_employeetype_OLD($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_detailtype1.html");
		
		$tpl->Assign(array(
		  'TITLE' => $base->getLang('List Of Employee Type'),
			'CODE'		=> $base->getLang('Code'),
			'EMPTYPE'	=> $base->getLang('Employee Type'),
			'PARAMETER'	=> $base->getLang('Parameter')
		));
		
		
		$tpl->defineDynamicBlock('row');
		$sql = "select * from p_emp_type order by etid";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$etid = $rs->fields['etid'];
			
			$sql_kom = "select * from p_emp_type_komponen a, p_komponen_pp b where a.kopid=b.kopid AND a.etid='$etid'";
			$rs_kom = $base->dbquery($sql_kom);
			$i = 0;
			
			for($j = 1; $j <= 11; $j++){
				$kom[$j] = "";
			}
			
			while(!$rs_kom->EOF){
				$i++;
				$kom[$i] = $rs_kom->fields['data'];
				$rs_kom->MoveNext();
			}	
					
			$tpl->assignDynamic('row', array(
				'ETID'		=> $rs->fields['etid'],
				'VCODE'		=> $rs->fields['typecode'],
				'VEMPTYPE'	=> $rs->fields['typename'],
				
				'K[1]'	=> $base->getLang($kom[1]),
				'K[2]'	=> $base->getLang($kom[2]),
				'K[3]'	=> $base->getLang($kom[3]),
				'K[4]'	=> $base->getLang($kom[4]),
				'K[5]'	=> $base->getLang($kom[5]),
				'K[6]'	=> $base->getLang($kom[6]),
				'K[7]'	=> $base->getLang($kom[7]),
				'K[8]'	=> $base->getLang($kom[8]),
				'K[9]'	=> $base->getLang($kom[9]),
				'K[10]'	=> $base->getLang($kom[10]),
				'K[11]'	=> $base->getLang($kom[11])
			));
						
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_list_employeetype($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("payroll_detailtype1.html");
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row_d');
		
		$tpl->Assign(array(
		  'TITLE' => $base->getLang('List Of Employee Type'),
			'CODE'		=> $base->getLang('Code'),
			'EMPTYPE'	=> $base->getLang('Employee Type'),
			'PARAMETER'	=> $base->getLang('Parameter')
		));
				
		$sql = "SELECT a.etid, a.typecode, a.typename, b.kopid, b.numval, b.data, b.fungsi, c.kom_name, b.fungsi
								, (SELECT count(kopid) from p_emp_type_komponen where etid=a.etid) as jum_komp 
							FROM p_emp_type a
							LEFT JOIN p_emp_type_komponen b ON (a.etid=b.etid)
							LEFT JOIN p_komponen_pp c ON (b.kopid=c.kopid)
							ORDER BY a.typecode, c.kom_name";
		$rs = $base->dbQuery($sql);
		
		if ($rs->EOF)
			$tpl->assign('row','');
		
		$first = true;
		while(!$rs->EOF)
		{			
			
			if($etid != $rs->fields['etid'])
			{
				$etid = $rs->fields['etid'];
				$i = 0;
				if(!$first)
				{
					$tpl->parseConcatDynamic('row');
					$tpl2->emptyParsedPage();
				}
				
				$tpl->assignDynamic('row', array(
					'ETID'		=> $rs->fields['etid'],
					'VCODE'		=> $rs->fields['typecode'],
					'VEMPTYPE'	=> $rs->fields['typename'],
					'ROWSPAN'	=> $rs->fields['jum_komp'] + 2,
				));
			}
			
			$tpl1->assignDynamic('row_d', array(
				'VCOMPONENT'	=> $rs->fields['kom_name'],
				'VFORMULA'		=> $rs->fields['fungsi'],
			));
			$tpl1->parseConcatDynamic('row_d');	
				
			$first = false;
			$rs->moveNext();
			
			if($rs->EOF)
				$tpl->parseConcatDynamic('row');
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_employeetype
	*	buat NAMPILIN halaman tambah data employeetype
	*/
	function sub_add_employeetype($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputtype1.html");
		$tpl->defineDynamicBlock('row');
		
		
		$sq_c = "SELECT kom_name, kopid FROM p_komponen_pp";
		$rs_c = $base->dbQuery($sq_c);
		$cb_component = $rs_c->getMenu2('kopid_add', $kopid_add, false, false, '', 'style="width: 250px;" id="kopid_add"');
		
		$tpl->Assign(array( 
				'TITLE'  => $base->getLang('Edit Employee Type'),
				'STATUS'	=> $base->getLang('addnew'),
				'NAME'		=> $base->getLang('Name'),
				'CODE'		=> $base->getLang('Code'),
				'NAMA_KOMPONEN'=> $base->getLang('Nama Komponen'),
				'FORMULA'	=> $base->getLang('Formula'),
				'TAMBAH_KOMPONEN'	=> $base->getLang('Tambah Komponen'),
				'CB_COMPONENT'	=> $cb_component,
				'PARAMETER'	=> $base->getLang('Parameter'),
				'DISABLED'=> "disabled",
				'ETID'	=> $base->getLang($etid),
				'VNAME'	=> $base->getLang($name),
				'VCODE'	=> $base->getLang($code),
				'row'		=> ''
		));
		
		//$sql = "SELECT * FROM "
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_employeetype
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_employeetype($base){/*{{{*/
		//$base->db->debug = true;
		$submit = $this->get_var("Submit");
		$status = $this->get_var("status");
		$etid = $this->get_var("etid");
		$name = $this->get_var("name");
		$code = $this->get_var("code");
		$komponen = $this->get_var("k", array());
		$nilai = $this->get_var("Nilai");
		//print_r($this->P); die();
		$ada = $base->dbGetOne("SELECT CASE WHEN lower(typename)='".strtolower($name)."' THEN 'Component Name already exists' ELSE 'Component Code already exists' END 
				FROM p_emp_type WHERE typename='{$name}' OR typecode='{$code}'");

		if($submit == 'Cancel'){
			// do nothing
		}
		else if($ada != '' && $status == 'addnew')
		{
			$msg = $ada;
		}
		else if($submit == 'Save'){			
			if($status == 'addnew'){
				
				$etid = $base->dbgetone("SELECT nextval('p_emp_type_etid_seq')");
				
				$sql = "SELECT * FROM p_emp_type WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$rec1 = array('etid' => $etid,'typename' => $name, typecode => $code);
				$sqli[] = $base->db->getInsertSql($rs, $rec1);
				
				
				$sql = "SELECT * FROM p_emp_type_komponen WHERE 1=2";
				$rs = $base->dbQuery($sql);
				foreach($komponen as $k => $v)
				{				
					$rec2 = array(
						'etid'	=> $etid,
						'kopid'	=> $k,
						'fungsi'	=> $v,
					);
					$sqli[] = $base->db->getInsertSql($rs, $rec2);
				}
				
			} 
			else if($status == 'edit')
			{
				$sql = "SELECT * FROM p_emp_type WHERE etid='$etid'";
				$rs = $base->dbQuery($sql);
				$rec1 = array('typename' => $name, typecode => $code);
				$sqli[] = $base->db->getUpdateSql($rs, $rec1);
				
				$sqli[] = "DELETE FROM p_emp_type_komponen where etid='$etid'";
				
				$sql = "SELECT * FROM p_emp_type_komponen WHERE 1=2";
				$rs = $base->dbQuery($sql);
				foreach($komponen as $k => $v)
				{
					$rec2 = array(
						'etid'	=> $etid,
						'kopid'	=> $k,
						'fungsi'	=> $v,
					);
					
					$sqli[] = $base->db->getInsertSql($rs, $rec2);
					
				}
				
			}
			$sqli = array_filter($sqli);
			
			
			$ret = $base->array_trans_execute($sqli);
			if($ret == '')
			{
				$msg = 'Data Has Been Saved';
			}
			else
			{
				$msg = 'Error: ' . urlencode($ret);
			}
			
		}
		
		$url = '?mod=payroll_employeetype&cmd=list_employeetype';
		$this->redirect($url, $msg);
		
	}/*}}}*/
	
	/*	sub_edit_delete_employeetype
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputemployeetype' menjadi halaman 'editemployeetype'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_employeetypeOLD($base){/*{{{*/
		$name = $this->get_var("name");
		$code = $this->get_var("code");
		$etid = $this->get_var("etid");
		$status = $this->get_var("Submit");
		
		if($status == 'E'){			
			$tpl = $base->_get_tpl("payroll_inputtype1.html");
			$sql_kom = "select * from p_emp_type_komponen where etid='$etid'";
			$rs_kom = $base->dbquery($sql_kom);
			//echo $sql_kom;
			$i = 0;
			while(!$rs_kom->EOF){
				$i++;
				//$kom[$i] = $rs_kom->fields['data'];
				$kom[$rs_kom->fields['kopid']] = $rs_kom->fields['data'];
				if($i == '1'){
					$nilai = $rs_kom->fields['fungsi'];
					$tmp = "selected_".$i."_".$nilai;
					$tpl->assign(array($tmp=>"selected"));
				}elseif($i == '9'){
					$nilai = $rs_kom->fields['fungsi'];
					$tmp = "selected_".$i."_".$nilai;
					$tpl->assign(array($tmp=>"selected"));
				}
				$rs_kom->MoveNext();
			}

			$tpl->Assign(array( 
			    'TITLE'  => $base->getLang('Edit Employee Type'),
					'STATUS'	=> $base->getLang('edit'),
					'NAME'		=> $base->getLang('Name'),
					'CODE'		=> $base->getLang('Code'),
					'PARAMETER'	=> $base->getLang('Parameter'),
					'disabled'	=> "disabled",
					
					'ETID'	=> $base->getLang($etid),
					'VNAME'	=> $base->getLang($name),
					'VCODE'	=> $base->getLang($code),
					
					
					'K[1]'	=> $base->getLang($kom[1]),
					'K[2]'	=> $base->getLang($kom[2]),
					'K[3]'	=> $base->getLang($kom[3]),
					'K[4]'	=> $base->getLang($kom[4]),
					'K[5]'	=> $base->getLang($kom[5]),
					'K[6]'	=> $base->getLang($kom[6]),
					'K[7]'	=> $base->getLang($kom[7]),
					'K[8]'	=> $base->getLang($kom[8]),
					'K[9]'	=> $base->getLang($kom[9]),
					'K[10]'	=> $base->getLang($kom[10]),
					'K[11]'	=> $base->getLang($kom[11])
			));
			$this->tpl=$tpl;
		}
		else if($status == 'D'){
			$sql = "delete from p_emp_type where etid = '$etid'";
			if($base->db->Execute($sql) === false){
				print 'error deleting : '.$base->db->ErrorMsg(	);
			}
			$this->sub_list_employeetype($base);
		}
	}/*}}}*/
	
	/*	sub_edit_delete_employeetype
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputemployeetype' menjadi halaman 'editemployeetype'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_employeetype($base){/*{{{*/
		$name = $this->get_var("name");
		$code = $this->get_var("code");
		$etid = $this->get_var("etid");
		$status = $this->get_var("Submit");
		
		if($status == 'E'){			
			$tpl = $base->_get_tpl("payroll_inputtype1.html");
			//$tpl1 =& $tpl->defineDynamicBlock('row');
			//$tpl2 =& $tpl1->defineDynamicBlock('row_d');
			$tpl->defineDynamicBlock('row');
			
			$sq_c = "SELECT kom_name, kopid FROM p_komponen_pp";
			$rs_c = $base->dbQuery($sq_c);
			$cb_component = $rs_c->getMenu2('kopid_add', $kopid_add, false, false, '', 'style="width: 200px;" id="kopid_add"');
			
			$tpl->Assign(array( 
			    'TITLE'  => $base->getLang('Edit Employee Type'),
					'STATUS'	=> $base->getLang('edit'),
					'NAME'		=> $base->getLang('Employee Type Name'),
					'CODE'		=> $base->getLang('Employee Type Code'),
					'NAMA_KOMPONEN'=> $base->getLang('Nama Komponen'),
					'FORMULA'	=> $base->getLang('Formula'),
					'TAMBAH_KOMPONEN'	=> $base->getLang('Tambah Komponen'),
					'CB_COMPONENT'	=> $cb_component,
					'PARAMETER'	=> $base->getLang('Parameter'),
					'DISABLED'=> "disabled",
					'ETID'	=> $base->getLang($etid),
					'VNAME'	=> $base->getLang($name),
					'VCODE'	=> $base->getLang($code),
			));
			
			$sql = "SELECT a.kopid, a.kom_name, b.data, b.fungsi, a.is_default
							FROM p_komponen_pp a
							JOIN p_emp_type_komponen b ON (b.kopid=a.kopid AND b.etid={$etid})
							ORDER BY a.kom_name";
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
				$tpl->assign('row', '');
			
			$first = true;
			while(!$rs->EOF)
			{
				/*$i++;
				if($i % 5 == 0 || $first)
				{
					$etid = $rs->fields['etid'];
					$i = 1;
					if(!$first)
					{
						$tpl->parseConcatDynamic('row');
						$tpl2->emptyParsedPage();
					}
				}
			
				$tpl1->assignDynamic('row_d', array(
					'KOPID'	=> $rs->fields['kopid'],
					'KOM_NAME'	=> $rs->fields['kom_name'],
					'CHECK'	=> $rs->fields['data'],
				));
				$tpl1->parseConcatDynamic('row_d');
				
				$first = false;
				$rs->moveNext();
				
				if($rs->EOF)
					$tpl->parseConcatDynamic('row');*/
				
				$tpl->assignDynamic('row', array(
					'KOPID'	=> $rs->fields['kopid'],
					'KOM_NAME'	=> $rs->fields['kom_name'],
					'CHECK'	=> $rs->fields['data'],
					'VFORMULA'	=> $rs->fields['fungsi'],
					'E_DISP'	=> ($rs->fields['is_default'] == 't') ? 'none' : '',
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
			
			$this->tpl=$tpl;
		}
		else if($status == 'D'){
			$sql = "delete from p_emp_type where etid = '$etid'";
			if($base->db->Execute($sql) === false){
				print 'error deleting : '.$base->db->ErrorMsg(	);
			}
			$this->sub_list_employeetype($base);
		}
	}/*}}}*/

	function sub_detail_fungsi($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_keteranganfungsi.html");
		$this->tpl = $tpl;
	}/*}}}*/
}
?>
