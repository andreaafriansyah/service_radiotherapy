<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');

class location extends Payroll {
	var $tpl = "";
	var $modname = "location";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function location(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("location: base class not loaded");

		//run parent's constructor
		$this->Modules();
		//register blocks
		$this->register_block(array("menu","shortdesc"));

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("location: no submenu '$submenu' function");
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
	
	/** sub_list_location
	*	buat nampilin daftar person location yang tersedia di dalem database location
	*/
	function sub_list_location($base){/*{{{*/
		$tpl = $base->_get_tpl("payroll_geograpical.html");
		
		$tpl->Assign(array(
		  'TITLE'   => $base->getLang('List Of Location'),
			'CODE'		=> $base->getLang('Code'),
			'DESC'		=> $base->getLang('Desc'),
			'PROSENTASI'=> $base->getLang('Prosentasi'),
			'PEMBAGI'		=> $base->getLang('Pengali'),
		));
		
		
		$tpl->defineDynamicBlock('row');
		$sql = "select * from p_location order by lcode";
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while(!$rs->EOF){
			$tpl->assignDynamic('row', array(
				'LID'		=> $rs->fields['lid'],
				
				'VCODE'		=> $rs->fields['lcode'],
				'VDESC'		=> $rs->fields['lname'],
				'VAMOUNT'	=> $rs->fields['bonus'],
				'VPEMBAGI'=> $rs->fields['pembagi_hari_cuti'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*	sub_add_location
	*	buat NAMPILIN halaman tambah data person location
	*/
	function sub_add_location($base, $message="", $name="", $code="", $amount="", $pembagi=""){/*{{{*/
		$tpl = $base->_get_tpl("payroll_inputlocation.html");
        $lid = $this->get_var('LID', '');
		$tpl->Assign(array(
		    'TITLE'   => $base->getLang('New Location'),
                'LID'       => $lid,
				'NAME'		=> $base->getLang('Name'),
				'CODE'		=> $base->getLang('Code'),
				'AMOUNT'	=> $base->getLang('Percentage'),
				'PEMBAGI'	=> $base->getLang('Mejoration'),

				'MESSAGE'	=> $message,
				
				'VNAME'		=> $name,
				'VCODE'		=> $code,
				'VAMOUNT'	=> $amount,
				'VPEMBAGI'=> $pembagi,
				'DISABLED_CODE'	=> ""
		));
		$this->tpl=$tpl;
	}/*}}}*/
	
	/*	sub_act_add_location
	*	berisi rutin buat ngemasukkin data yang udah diisi di form ke dalem database
	*	fungsi ini berfungsi buat nge-insert + nge-update record
	*/
	function sub_act_add_location($base){/*{{{*/
        $base->kcfg['soft_error'] = true;
        //$base->db->debug = true;
		$submit = $this->get_var('Submit');
		
		/*
		if($submit == 'Cancel'){
			echo	"<body onLoad=window.close();window.opener.location='?mod=payroll_location&cmd=list_location'>";
		}
		else if($submit == 'Save'){
		*/
			$submit = $this->get_var("Submit");
			$lid = $this->get_var("lid");
			$lcode = $this->get_var("code");
			$lname = $this->get_var("name");
			$bonus = $this->get_var("amount");
			$pembagi = $this->get_var("pembagi");
			
			if(!empty($lid)){
				$sql = "update p_location set lcode='$lcode', lname='$lname', bonus='$bonus', pembagi_hari_cuti='$pembagi' where lid='$lid'";
			
				if($base->db->Execute($sql) === false){
					print 'error inserting : '.$base->db->ErrorMsg(	);
				}
//				echo	"<body onLoad=document.location='?mod=payroll_location&cmd=list_location'>";
				echo	"<body onLoad=window.close();window.opener.location='?mod=payroll_location&cmd=list_location'>";
			}
			else{
				$udah_ada = $base->dbGetOne("select lcode from p_location where lcode='$lcode'");
				if($udah_ada){
					echo	"<script language=\"JavaScript\">window.alert('The Location Code For This Location is exist');</script>";
					$this->sub_add_location($base, "The Location Code for this Location is exist", $lname, $lcode, $bonus);
				}else{
					$sql = "insert into p_location values(nextval('public.location_lid_seq'::text), '$lcode', '$lname', '$bonus', '$pembagi')";
					#die($sql);
					if($base->db->Execute($sql) === false){
						print 'error inserting : '.$base->db->ErrorMsg(	);
					}				
//					echo	"<body onLoad=document.location='?mod=payroll_location&cmd=list_location'>";
					echo	"<body onLoad=window.close();window.opener.location='?mod=payroll_location&cmd=list_location'>";
				}
			}
		//}
	}/*}}}*/
	
	/*	sub_edit_delete_location
	*	kalo $status = 'E', maka:
	*		nyiapin halaman 'inputlocation' menjadi halaman 'editlocation'
	*	kalo $status = 'D', maka:
	*		ngedelete record yang mau didelete
	*/
	function sub_edit_delete_location($base){/*{{{*/
		$lid = $this->get_var("lid");
		$name = $this->get_var("desc");
		$code = $this->get_var("code");
		$amount = $this->get_var("amount");
		$pembagi = $this->get_var("pembagi");
		$submit = $this->get_var("Submit");
		/*
		echo	"hihihi : $did";
		echo	"<br>submit = $submit";
		*/
		if($submit == 'E'){
			//echo	"edit $did";
			$tpl = $base->_get_tpl("payroll_inputlocation.html");
			$tpl->Assign(array(
			  'TITLE'   => $base->getLang('Edit Location'),
				'NAME'		=> $base->getLang('Name'),
				'CODE'		=> $base->getLang('Code'),
				'AMOUNT'	=> $base->getLang('Percentage'),
				'PEMBAGI'	=> $base->getLang('Majoration'),
				'MESSAGE'	=> "",
				
				'VNAME'		=> $base->getLang($name),
				'VCODE'		=> $base->getLang($code),
				'VAMOUNT'	=> $base->getLang($amount),
				'VPEMBAGI'=> $base->getLang($pembagi),

				//'DISABLED_CODE'	=> "disabled",
				'DISABLED_CODE'	=> "",
				
				'LID'		=> $base->getLang($lid)
			));			
			$this->tpl = $tpl;
		}
		else if($submit == 'D'){
			//echo	"delete $did";
			$sql = "delete from p_location where lid = '$lid'";
			if($base->db->Execute($sql) === false){
				print 'error deleting : '.$base->db->ErrorMsg(	);
			}
			$this->sub_list_location($base);
		}
	}/*}}}*/
	
}
?>
