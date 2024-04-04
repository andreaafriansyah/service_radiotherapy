<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class jamsostek extends Payroll {
	var $tpl = "";
	var $modname = "jamsostek";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function jamsostek(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("jamsostek: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("jamsostek: no submenu '$submenu' function");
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
	
	/** sub_list_jamsostek
	*	buat nampilin daftar jamsostek yang tersedia di dalem database jamsostek
	*/
	function sub_list_jamsostek($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_jamsostek.html");
		
		$tpl->Assign(array(
					'TITLE1'						=> $base->getLang('Jamsostek Company Contribution'),
					'TITLE2'						=> $base->getLang('Jamsostek Employee Contribution'),
					'CODE'							=> $base->getLang('Code'),
					'NAME'							=> $base->getLang('Name'),
					'DESC'							=> $base->getLang('Description'),
					'PROSENTASE'				=> $base->getLang('Prosentase'),
				//	'MAX'								=> $base->getLang('Maximum Value'),
					'IS_COMPONENTPPH21'	=> $base->getLang('Component PPH 21'),
					'TAMPILKAN'					=> $base->getLang('Is Paid')
		));
		
		
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');
		$sql = "select * from p_jamsostek order by jamsostekname";

		$rs = $base->dbquery($sql);

		$counter_company = 0;
		$counter_employee = 0;

		while(!$rs->EOF){
			if($rs->fields['jamsostektype'] == '1'){		// company
				$tpl->assignDynamic('row1', array(
					'VCODE'								=> $rs->fields['jamsostekcode'],
					'VNAME'								=> $rs->fields['jamsostekname'],
					'VDESC'								=> $rs->fields['jamsostekdesc'],
					'VPROSENTASE'					=> $rs->fields['prosentase'] . " %",
				//	'VMAX'								=> $rs->fields['maxvalue']=="0" ? "<i>No Limit</i>":$rs->fields['maxvalue'],
					'VIS_COMPONENTPPH21'	=> $rs->fields['is_componentpph']=="t" ? "Yes":"No",
					'VJAMSOSTEKID'				=> $rs->fields['jamsostekid'],
					'VTAMPILKAN'					=> $rs->fields['tampilkan']=='t' ? "Yes":"No"
				));
				$tpl->parseConcatDynamic('row1');
				$counter_company++;
			}else if($rs->fields['jamsostektype'] == '2'){	// employee
				$tpl->assignDynamic('row2', array(
					'VCODE'								=> $rs->fields['jamsostekcode'],
					'VNAME'								=> $rs->fields['jamsostekname'],
					'VDESC'								=> $rs->fields['jamsostekdesc'],
					'VPROSENTASE'					=> $rs->fields['prosentase'] . " %",
				//	'VMAX'								=> $rs->fields['maxvalue']=="0" ? "<i>No Limit</i>":$rs->fields['maxvalue'],
					'VIS_COMPONENTPPH21'	=> $rs->fields['is_componentpph']=="t" ? "Yes":"No",
					'VJAMSOSTEKID'				=> $rs->fields['jamsostekid'],
					'VTAMPILKAN'					=> $rs->fields['tampilkan']=='t' ? "Yes":"No"
				));
				$tpl->parseConcatDynamic('row2');
				$counter_employee++;
			}
			
			$rs->MoveNext();
		}
		
		if($counter_company == 0){
			$tpl->assign('row1', '');$statusdata1="<i>Tidak Ada Record Untuk Jamsostek Company Contribution";
		}
		else
			$statusdata1="";
		
		if($counter_employee == 0){
			$tpl->assign('row2', '');$statusdata2="<i>Tidak Ada Record Untuk Jamsostek Employee Contribution";
		}
		else
			$statusdata2="";

		$tpl->assign(array('VSTATUSDATA1'=>$statusdata1, 'VSTATUSDATA2'=>$statusdata2));

		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_jamsostek
	*	buat NAMPILIN halaman tambah data person jamsostek
	*/
	function sub_add_jamsostek($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputjamsostek.html");

		// ambil jamsostek type dari database
		$sql_jamsostektype = "select jtname, jid from p_jamsostek_type";
		$rs_jamsostektype = $base->db->Execute($sql_jamsostektype);
		
		$tpl->Assign(array(
				'JAMSOSTEKTYPE'			=> $base->getLang('Jamsostek Type'),
				'JAMSOSTEKNAME'			=> $base->getLang('Jamsostek Name'),
				'JAMSOSTEKDESC'			=> $base->getLang('Jamsostek Description'),
				'JAMSOSTEKCODE'			=> $base->getLang('Jamsostek Code'),
				'PROSENTASE'				=> $base->getLang('Prosentase'),
				//'MAX'								=> $base->getLang('Max Value'),
				'IS_COMPONENTPPH21'	=> $base->getLang('Component PPH 21'),
				'TAMPILKAN'					=> $base->getLang('Show This Field'),

				'JAMSOSTEKTYPE_MENUITEM'	=> $rs_jamsostektype->getMenu('jamsostektype', '', false, false, 0, ' class=textbox'),
				'VNAME'				=> $base->getLang(''),
				'VDESC'				=> $base->getLang(''),
				'VCODE'				=> $base->getLang(''),
				'VPROSENTASE'	=> $base->getLang(''),
				//'VMAX'				=> $base->getLang('0'),
				'VSTATUS'			=> $base->getLang('add'),
				'VTAMPILKAN'	=> $base->getLang('')
		));
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_jamsostek
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_jamsostek($base){/*{{{*/
		$submit = $this->get_var('Submit');
		$jamsostekid	 = $this->get_var('jamsostekid');
		$jamsostektype = $this->get_var('jamsostektype');
		$jamsostekname = $this->get_var('name');
		$jamsostekdesc = $this->get_var('desc');
		$jamsostekcode = $this->get_var('code');
		$prosentase		 = $this->get_var('prosentase');
		$maxvalue			 = $this->get_var('maxvalue');
		$componentpph21= $this->get_var('is_componentpph21');
		$tampilkan		 = $this->get_var('tampilkan');
		
		$tampilkan = $tampilkan=='t' ? "t":"f";

		if($submit == 'Cancel'){
			// do nothing
		}
		else if($submit == 'Save'){
			if($this->get_var('status') == 'add'){
				//$sql = "insert into p_jamsostek values(nextval('public.p_jamsostek_jamsostekid_seq'::text), '$jamsostektype', '$jamsostekname', '$jamsostekcode', '$jamsostekdesc', '$prosentase', '$componentpph21', '$maxvalue', '$tampilkan')";
				
				$sql = "insert into p_jamsostek values(nextval('public.p_jamsostek_jamsostekid_seq'::text), '$jamsostektype', '$jamsostekname', '$jamsostekcode', '$jamsostekdesc', '$prosentase', '$componentpph21', '$tampilkan')";
				$base->dbquery($sql);
			}else if($this->get_var('status') == 'edit'){
				// jamsostek cuman bisa di edit nilainya saja
				//$sql = "update p_jamsostek set jamsostektype='$jamsostektype', jamsostekname='$jamsostekname', jamsostekcode='$jamsostekcode', jamsostekdesc='$jamsostekdesc', prosentase='$prosentase', is_componentpph='$componentpph21', maxvalue='$maxvalue', tampilkan='$tampilkan' where jamsostekid='$jamsostekid'";
				$sql = "update p_jamsostek set jamsostekname='$jamsostekname', jamsostekdesc='$jamsostekdesc', prosentase='$prosentase', is_componentpph='$componentpph21', tampilkan='$tampilkan' where jamsostekid='$jamsostekid'";
				
				$base->db->Execute($sql);
			}
		}
		
		echo	"<body onLoad=document.location='?mod=payroll_jamsostek&cmd=list_jamsostek'>";
	}/*}}}*/
	
	/*	sub_edit_delete_jamsostek
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputjamsostek' menjadi halaman 'editjamsostek'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_jamsostek($base){/*{{{*/
		$jamsostekid = $this->get_var('jamsostekid');
		
		if($this->get_var('Submit') == 'D'){	// delete
			$sql = "delete from p_jamsostek where jamsostekid = '$jamsostekid'";
			$base->db->Execute($sql);

			$this->sub_list_jamsostek($base);
		}else if($this->get_var('Submit') == 'E'){	// edit
			$tpl = $base->_get_tpl("payroll_inputjamsostek.html");

			// ambil data lama dari tabel jamsostek
			$sql = "select * from p_jamsostek where jamsostekid = '$jamsostekid'";
			$rs = $base->db->Execute($sql);

			// ambil jamsostek type dari database
			$sql_jamsostektype = "select jtname, jid from p_jamsostek_type";
			$rs_jamsostektype = $base->db->Execute($sql_jamsostektype);
		
			$tpl->Assign(array(
				'JAMSOSTEKTYPE'			=> $base->getLang('Jamsostek Type'),
				'JAMSOSTEKNAME'			=> $base->getLang('Jamsostek Name'),
				'JAMSOSTEKDESC'			=> $base->getLang('Jamsostek Description'),
				'JAMSOSTEKCODE'			=> $base->getLang('Jamsostek Code'),
				'PROSENTASE'				=> $base->getLang('Prosentase'),
				//'MAX'								=> $base->getLang('Max Value'),
				'IS_COMPONENTPPH21'	=> $base->getLang('Component PPH 21'),
				'TAMPILKAN'					=> $base->getLang('Show This Field'),

				'VJAMSOSTEKID'=> $rs->fields['jamsostekid'],
				'JAMSOSTEKTYPE_MENUITEM'	=> $rs_jamsostektype->getMenu('jamsostektype', $base->dbGetOne("select jtname from p_jamsostek_type where jid='".$rs->fields['jamsostektype']."'"), false, false, 0, ' class=textbox'),
				'VJAMSOSTEKTYPE'	=> $rs->fields['jamsostektype'],
				'VNAME'				=> $rs->fields['jamsostekname'],
				'VDESC'				=> $rs->fields['jamsostekdesc'],
				'VCODE'				=> $rs->fields['jamsostekcode'],
				'VPROSENTASE'	=> $rs->fields['prosentase'],
				//'VMAX'				=> $rs->fields['maxvalue'],
				'VSTATUS'			=> $base->getLang('edit'),
				'VTAMPILKAN'	=> $rs->fields['tampilkan']=='t' ? "checked":"",
				'TSELECTED'		=> $rs->fields['is_componentpph']=="t"? "selected":"",
				'FSELECTED'		=> $rs->fields['is_componentpph']=="t"? "":"selected"
			));
			$this->tpl=$tpl;
		}

	}/*}}}*/
	
}
?>
