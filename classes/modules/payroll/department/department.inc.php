<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class department extends Payroll {
	var $tpl = "";
	var $modname = "Department";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function department(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("department: base class not loaded");

    	//run parent's constructor
    	$this->Modules();
    	//register blocks
    	$this->register_block(array("menu","shortdesc"));

    	if (method_exists($this,"sub_$submenu"))
    	{
      		$func = "sub_$submenu";
      		$this->$func($base);
    	}
    	else htmldie("department: no submenu '$submenu' function");
    	return $this;
	}/*}}}*/

  	/** controller, sub command dari module ini dari param 'cmd',
 	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this, "sub_$submenu") && (! eregi('controller', $submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else
			return $this->sub_view_flow($base);
	} /*}}}*/

	/*	sub_list_department
	*	buat nampilin daftar department yang tersedia di dalem database department
	*/
	function sub_list_department ($base)
	{
		$tpl = $base->_get_tpl("payroll_listdepartement.html");
		$tpl->Assign(array(
		  'TITLE' =>$base->getLang('List Of Departement'),
			'CODE'					=> $base->getLang('Code'),
			'NAME_OF_DEPARTMENT'	=> $base->getLang('Name Of Department')
		));
		
		$tpl->defineDynamicBlock('row');
		$sql = "select a.*,b.coacode,b.coaname,c.dcccode||' '||c.dccname AS ccenter 
		from p_department a 
		LEFT JOIN gl_coa b ON (a.dept_type=b.coacode)
		LEFT JOIN dept_cost_center c ON (c.dccid=a.dccid)
      order by a.did desc ";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'VCODE'			=> $rs->fields['dept_code'],
				'VNAME'			=> $rs->fields['name_short'],
				'VCC'			=> $rs->fields['coacode'].' '.$rs->fields['coaname'],
				'VCCC'			=> $rs->fields['ccenter'],			
				'VFORM_ACTION'	=> $rs->fields['did']
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}
	
	/*	sub_edit_delete_department
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputdepartement' menjadi halaman 'editdepartement'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_department($base){
		//$tpl = $base->_get_tpl("payroll_listdepartement.html");
		$did = $this->get_var("did");
		$name = $this->get_var("name");
		$code = $this->get_var("code");
		$submit = $this->get_var("Submit");
		/*
		echo	"hihihi : $did";
		echo	"<br>submit = $submit";
		*/
		if($submit == 'E'){
//			$base->db->debug = true;
			//echo	"edit $did";
			$tpl = $base->_get_tpl("payroll_inputdepartement.html");
			
			$sql = "select dept_type,dccid from p_department where did='$did'";
			$rsd = $base->dbquery($sql);
			
			$sql = "SELECT coacode||' '||coaname,coacode FROM gl_coa WHERE allow_post='t' AND coacode >= '500000' ORDER BY coacode";
			$rs = $base->dbquery($sql);
			$coa = $rs->getMenu2('coacode',$rsd->fields['dept_type'],true,0,0);
			$sql = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center ORDER BY dccname";
			$rs = $base->dbquery($sql);
			$dcc = $rs->getMenu2('dccid',$rsd->fields['dccid'],false,0,0);
			
			
			$tpl->Assign(array(
			    'TITLE' 	=> $base->getLang('Edit Departement'),
					'DID'			=> $did,
					'CODE'		=> $base->getLang('Code'),
//					'READONLY'=> "readonly=\"true\"",
					'READONLY'=> "",
					'NAME'		=> $base->getLang('Name'),
					'VCODE' 	=> $base->dbGetOne("select dept_code from p_department where did='$did'"),//$base->getLang($code),
					'VNAME'		=> $base->getLang($name),
			'VCOACODE' => $coa,
			'VCCCODE' => $dcc,
			));			
			$this->tpl = $tpl;
		}
		else if($submit == 'D'){
			//echo	"delete $did";
			$sql = "delete from p_department where did = '$did'";
			if($base->db->Execute($sql) === false){
				print 'error deleting : '.$base->db->ErrorMsg(	);
			}
			$this->sub_list_department($base);
		}
		//$this->tpl=$tpl;
	}

		/*	sub_add_department
	*	buat NAMPILIN halaman tambah data database
	*/
	function sub_add_department ($base)
	{
		$tpl = $base->_get_tpl("payroll_inputdepartement.html");
		
		$sql = "SELECT coacode||' '||coaname,coacode FROM gl_coa WHERE allow_post='t' AND coacode >= '500000' ORDER BY coacode";
		$rs = $base->dbquery($sql);
		$coa = $rs->getMenu2('coacode','',true,0,0);
			$sql = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center ORDER BY dccname";
			$rs = $base->dbquery($sql);
			$dcc = $rs->getMenu2('dccid','',false,0,0);		
		$tpl->Assign(array(
		'TITLE' => $base->getLang('New Departement'), 
			'CODE' => $base->getLang('Code'), 
			'READONLY' => "", 
			'NAME' => $base->getLang('Name'), 
			'VCODE' => $base->getLang(''), 
			'VCOACODE' => $coa,
		    'VCCCODE' => $dcc,
			'VNAME' => $base->getLang('')));
		$this->tpl = $tpl;
	}
	
	/*	sub_act_department
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_department($base){
		//$tpl = $base->_get_tpl("payroll_listdepartement.html");
		
		$submit = $this->get_var("Submit");
		$did = $this->get_var("did");
		$dept_code = $this->get_var("dept_code");
		$name_short = $this->get_var("name_short");
		$coacode = $this->get_var('coacode');
		$dccid = $this->get_var('dccid');
//		$base->db->debug = true;
		
		
		if($submit == 'Cancel'){
			//$this->sub_list_department($base);
			// do nothing
		}
		else if($submit == 'Save'){
			if($did != "{DID}" && $did!=""){
				$sql = "update p_department set dept_code = '$dept_code', 
				name_short = '$name_short',dept_type='$coacode', dccid=$dccid 
				where did='$did'";
			
				if($base->db->Execute($sql) === false){
					print 'error inserting : '.$base->db->ErrorMsg(	);exit;
				}
				//$this->sub_list_department($base);
			}
			else{
				$sql = "insert into p_department(did, dept_code, name_short, dept_type) values(nextval('public.p_department_did_seq'::text), '$dept_code', '$name_short','$coacode')";
				
				if($base->db->Execute($sql) === false){
					print 'error inserting : '.$base->db->ErrorMsg(	);exit;
				}				
			}
		}

		//$this->tpl = $tpl;
		//$this->sub_list_department($base);
		//echo	"<body onload=document.location='?mod=payroll_department&cmd=list_department'>";
//perubahan -> jendela ditutup setelah button 'save' diclick. - ddn
		echo "<script>window.close();window.opener.location.reload();</script>";
	}
}
?>
