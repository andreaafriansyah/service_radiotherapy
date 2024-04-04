<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class jobtitle extends Payroll {
	var $tpl = "";
	var $modname = "jobtitle";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function jobtitle(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("jobtitle: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("jobtitle: no submenu '$submenu' function");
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
		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	/** sub_list_jobtitle
	*	buat nampilin daftar jobtitle yang tersedia di dalem database jobtitle
	*/
	function sub_list_jobtitle($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_listjobtitle.html");
		
		$did = $this->get_var("did");
		$sql_did = "select name_short, did from p_department";
		
		$tpl->Assign(array(
		  
		  'TITLE1'      => $base->getLang('List Of Job Title'),
			'CODE'				=> $base->getLang('Code'),
			'DEPARTEMENT'	=> $base->getLang('Departement'),
			'DESCRIPTION'	=> $base->getLang('Description'),
			'UP_LINER'		=> $base->getLang('Up-Liner'),
			'BASE_SALLARY'	=> $base->getLang('Base SAllary')
		));
		
		$tpl->defineDynamicBlock('row');
		$sql = "SELECT p_department.*, p_departement_title.* FROM p_department INNER JOIN p_departement_title ON p_department.did = p_departement_title.did";
		$name_short="";
		if($did != ""){
			$sql .= " where p_department.did='$did'";
			$name_short = $base->dbGetOne("select name_short from p_department where did='$did'");
		}
		
		$sql .= "  order by p_department.did";
		
		$sql_did .= " order by did";
		$rs_did = $base->db->Execute($sql_did);
		$tpl->assign(array(
					'DEPARTMENT_MENUITEM'	=> $rs_did->GetMenu('did', $name_short, true, false, 0, "class='textbox'")
		));

		//die($sql)
        $p = new TeraNavBar($base);
        $rs = $p->execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        $links = $p->getlinks('all', 'on');

        $rss = $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

		if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);	
		}else{
			$tpl->assign('PREVNEXT','');
		}

		//$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'VCODE'				=> $rs->fields['dtcode'],
				'VDEPARTMENT'	=> $rs->fields['name_short'],
				'VDESCRIPTION'=> $rs->fields['dtname'],
				'VUP_LINER'		=> $base->getLang('Up-Liner'),
				'VBASE_SALLARY'	=> $this->format_money($base, $rs->fields['base_sallary']),
				'DTID'				=> $rs->fields['dtid'],
				'DID'					=> $rs->fields['did']
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_jobtitle
	*	buat NAMPILIN halaman tambah data person jobtitle
	*/
	function sub_add_jobtitle($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputposition.html");
		$tpl->Assign(array(
		    'TITLE'     => $base->getLang('New Job Title'),
				'GROUP'			=> $base->getLang('Group'),
				'DEPARTMENT'=> $base->getLang('Department'),
				'NAME'			=> $base->getLang('Name'),
				'CODE'			=> $base->getLang('Code'),
				'UP_LINER'	=> $base->getLang('Up-Liner'),
				'READONLY'	=> "",
				'BASE_SALLARY'	=> $base->getLang('Base Sallary'),
				'VSALLARY'	=> '',
				'VNAME'			=> $base->getLang(''),
				'VCODE'			=> $base->getlang('')
		));
		
		$sql = "select dept_code, did from p_department";
		$rs = $base->db->Execute($sql);

		$tpl->Assign(array(
				'MENUITEM'	=> $rs->GetMenu('did', '', false, false, 0, " class='textbox'")
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_jobtitle
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_jobtitle($base){/*{{{*/
		$submit = $this->get_var('Submit');
		$dtid = $this->get_var('dtid');
		$name = $this->get_var('name');
		$code = $this->get_var('code');
		$base_sallary = $this->get_var('base_sallary',0);
		$did = $this->get_var('did');
		
		if($submit == 'Cancel'){
			// do nothing
		}
		else if($submit == 'Save'){
			if($dtid == '{DTID}'){		// add new record
				$sql = "insert into p_departement_title(dtid,dtname,did,dtcode,base_sallary) values(nextval('public.p_departement_title_dtid_seq'::text), '$name', '$did', '$code', $base_sallary)";
				if($base->db->Execute($sql) == false){
					print 'error inserting : '.$base->db->ErrorMsg(	);
				}
			}
			else{				// edit record
				//$sql = "update p_departement_title set dtname='$name', did='$did', dtcode='$code' where dtid='$dtid'";
				// department code tidak dapat diedit
				$sql = "update p_departement_title set dtname='$name', dtcode='$code', base_sallary=$base_sallary where dtid='$dtid'";
				if($base->db->Execute($sql) == false){
					print 'error updating : '.$base->db->ErrorMsg(	);
				}
			}
		}
		
//		echo	"<body onLoad=document.location='?mod=payroll_jobtitle&cmd=list_jobtitle'>";
//		command diatas diubah jd dibwh ini - ddn
		echo	"<script>window.close();window.opener.location='?mod=payroll_jobtitle&cmd=list_jobtitle';</script>";

	}/*}}}*/
	
	/*	sub_edit_delete_jobtitle
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputjobtitle' menjadi halaman 'editjobtitle'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_jobtitle($base){/*{{{*/
		
		$dtid = $this->get_var("dtid");
		$name = $this->get_var("name");
		$code = $this->get_var("code");
		$dept_code = $this->get_var("dept_code");
		$submit = $this->get_var("Submit");
		/*
		echo	"hihihi : $did";
		echo	"<br>submit = $submit";
		*/
		
		if($submit == 'E'){
			$tpl = $base->_get_tpl("payroll_inputposition.html");
			$rs = $base->dbQuery("SELECT * FROM p_departement_title WHERE dtid=".$dtid."");
			$tpl->Assign(array(
			    'TITLE'     => $base->getLang('Edit Job Title'),
					'GROUP'			=> $base->getLang('Group'),
					'DEPARTMENT'=> $base->getLang('Department'),
					'NAME'			=> $base->getLang('Name'),
					'CODE'			=> $base->getLang('Code'),
					'UP_LINER'	=> $base->getLang('Up-Liner'),
					//'READONLY'	=> "readonly=\"true\"",
					'READONLY'	=> "",
					'BASE_SALLARY'	=> $base->getLang('Base Sallary'),
					'VNAME'			=> $rs->fields['dtname'],
					'VCODE'			=> $rs->fields['dtcode'],
					'VSALLARY'	=> $rs->fields['base_sallary'],
					'DTID'			=> $base->getLang($dtid)
			));
			
			$sql = "select dept_code, did from p_department";
			$rs = $base->db->Execute($sql);
			$did = $base->dbGetOne("select did from p_departement_title where dtid='$dtid'");
			$defval = $base->dbGetOne("select dept_code from p_department where did='$did'");
			$tpl->Assign(array(
					'MENUITEM'	=> $rs->GetMenu('did', $defval, false, false, 0, " class='textbox' disabled")
			));
			$this->tpl=$tpl;
		}
		else if($submit == 'D'){
			$sql = "delete from p_departement_title where dtid = '$dtid'";
			if($base->db->Execute($sql) === false){
				print 'error deleting : '.$base->db->ErrorMsg(	);
			}
			$this->sub_list_jobtitle($base);
		}
		
	}/*}}}*/
}
?>
