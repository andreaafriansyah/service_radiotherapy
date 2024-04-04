<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class pph21 extends Payroll {
	var $tpl = "";
	var $modname = "pph21";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function pph21(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("pph21: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("pph21: no submenu '$submenu' function");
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
	
	/** sub_list_pph21
	*	buat nampilin daftar pph21 yang tersedia di dalem database pph21
	*/
	function sub_list_pph21($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_pph21.html");
		
		$tpl->Assign(array(
			//'CODE'	=> $base->getLang('Code'),
			'TITLE'  => $base->getLang('PPH21'),
			'LAPISAN'	=> $base->getLang('Range'),
			'TARIF'	=> $base->getLang('Prosentasi')
		));
		
		
		$tpl->defineDynamicBlock('row');
		$sql = "select * from p_pph21_tarif order by min_num";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'PPHTID'	=> $rs->fields['pphtid'],
				
				'MIN_NUM'	=> $this->format_money($base,$rs->fields['min_num']),
				'MAX_NUM'	=> $this->format_money($base,$rs->fields['max_num']),
				'PROSENTASE'=> $rs->fields['prosentase']
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_pph21
	*	buat NAMPILIN halaman tambah data person pph21
	*/
	function sub_add_pph21($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputpph21.html");
		$pphtid = $this->get_var('pphtid');
		$min_num = $this->get_var('min_num');
		$max_num = $this->get_var('max_num');
		$prosentase = $this->get_var('prosentase');
		$status = $this->get_var('status');
		
		$tpl->Assign(array(
				'PPHTID'	=> $base->getLang($pphtid),
				'TITLE'   => $base->getLang('Form Input For PPH 21'),
				'MIN_VAL'	=> $base->getLang('Minimum Value'),
				'MAX_VAL'	=> $base->getLang('Maximum Value'),
				'PROSENTASE'=> $base->getLang('Prosentase')
		));
		
		if($status == 'addnew'){
			$tpl->Assign(array(
				'STATUS'	=> $base->getLang('addnew'),
				
				'PPHTID'	=> $base->getLang(''),
				'VMIN_VAL'	=> $base->getLang(''),
				'VMAX_VAL'	=> $base->getLang(''),
				'VPROSENTASE'=>$base->getLang('')
			));
		}
		else if($status == 'edit'){
			$sql = "select * from p_pph21_tarif where pphtid = '$pphtid'";
			$rs = $base->db->Execute($sql);
			
			$tpl->Assign(array(
				'STATUS'	=> $base->getLang('edit'),
				
				'PPHTID'	=> $rs->fields('pphtid'),
				'VMIN_VAL'	=> $rs->fields('min_num'),
				'VMAX_VAL'	=> $rs->fields('max_num'),
				'VPROSENTASE'=>$rs->fields('prosentase')
			));
		}
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_pph21
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_pph21($base){/*{{{*/
		$pphtid = $this->get_var('pphtid');
		$status = $this->get_var('status');
		$min_val = $this->get_var('min_val');
		$max_val = $this->get_var('max_val');
		$prosentase = $this->get_var('prosentase');
		$submit = $this->get_var('Submit');
		
		/*if($submit == 'Cancel'){
			// do nothing
		}
		else if($submit == 'Save'){*/
			if($status == 'addnew'){
				$sql = "insert into p_pph21_tarif values(nextval('public.p_pph21_tarif_pphtid_seq'::text), '$min_val', '$max_val', '$prosentase')";
				if($base->db->Execute($sql) === false){
					print 'error inserting : '.$base->db->ErrorMsg(	);
				}
			}
			else if($status == 'edit'){
				$sql = "update p_pph21_tarif set min_num = '$min_val', max_num='$max_val', prosentase = '$prosentase' where pphtid = '$pphtid'";
				if($base->db->Execute($sql) === false){
					print 'error updating : '.$base->db->ErrorMsg(	);
				}
			}
		//}

		echo	"<script language=\"JavaScript\">window.alert('The PPH21 Has Been Saved');window.close();window.opener.location.reload();</script>";
	}/*}}}*/
	
	/*	sub_edit_delete_pph21
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputpph21' menjadi halaman 'editpph21'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_delete_pph21($base){/*{{{*/
		$pphtid = $this->get_var('pphtid');
		$sql = "delete from p_pph21_tarif where pphtid = '$pphtid'";
		$base->db->Execute($sql);
		
		echo	"<body onload=document.location='?mod=payroll_pph21&cmd=list_pph21'>";
	}/*}}}*/
	
}
?>
