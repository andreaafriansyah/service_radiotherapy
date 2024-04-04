<?php
// $Id: masterdata_admin.inc.php, v 1.1 2004/09/17 11:32:18 firman Exp $

/**
 * Load TeraNavbar for paging.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parsing.
 */
loadClass('dateparse');

/**
 * Class for handling user access management.
 *
 * @author Luki R <luki@terakorp.com>
 * @package Modules
 */
class modification extends MasterData_Admin
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl     = "";

    /**
     * Formal module name.
     *
     * @var string
     * @access protected
     */
    var $modname = "Modifikasi Aplikasi";

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg  = "";

    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of Base object family.
     * @param string $submenu Submenu to be call.
     *
     * @access public
     */
	function modification(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("masterdata: no submenu '$submenu' function");
		return $this;
	}
  
	function callMethod(&$base, $submenu, $modsname = '')
	{
        if ($submenu === null || empty($submenu)) {
            return;
        }

        $function = 'sub_'. $submenu;
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("$modsname error: undifined '$submenu' function");
        }
    }
	
	function sub_view_flow($base)
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/extra_flow.png');
		$this->tpl =& $tpl;
	}
	function sub_modification_menu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->Assign('SUBMODULE',$base->getLang('Modification IT'));
		$tpl->defineDynamicBlock('lst');
	
			$menus = array(
	      		$base->getLang('Modification Task') => "?mod=masterdata_admin_modification&cmd=modification_list&mode=1&".MYSID,
				$base->getLang('On Progress Modification') => "?mod=masterdata_admin_modification&cmd=modification_list&mode=2&".MYSID,
	      		$base->getLang('Finish List') => "?mod=masterdata_admin_modification&cmd=modification_list&mode=3&".MYSID,
				$base->getLang('Pending and Cancel List') => "?mod=masterdata_admin_modification&cmd=modification_list&mode=4&".MYSID,
	      	);
    
    		foreach ($menus as $k=>$v){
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
	}
	
	function sub_modification_list($base)/*{{{*/
	{
		$mode = $this->get_var('mode');
		$tpl = $base->_get_tpl('modification_list.html');
		$tpl->defineDynamicBlock(array('row'));
		$sql = '';
		
		if($mode == '1')
		{
			$sql = 'select * from system_change a , temp_it b where a.tiid = b.tiid and (is_approval_need = \'f\' or is_approve_gm= \'1\') and is_start = \'f\' order by a.date_complain  desc';
      	}
		else if($mode =='2')
		{
			$sql = 'select * from system_change a , temp_it b where a.tiid = b.tiid and (is_approval_need = \'f\' or is_approve_gm= \'1\') and is_finish = \'f\' and is_start = \'t\' order by a.date_complain  desc';
		}
		else if($mode =='3')
		{
			$sql = 'select * from system_change a , temp_it b where a.tiid = b.tiid and (is_approval_need = \'f\' or is_approve_gm= \'1\') and is_finish = \'t\'   order by a.date_complain  desc';
		}
		else if($mode =='4')
		{
			$sql = 'select * from system_change a , temp_it b where a.tiid = b.tiid and (is_approve_hod in (\'2\',\'3\') or is_approve_gm in (\'2\',\'3\'))   order by a.date_complain  desc';
		}
		else
		{
			$this->sub_view_flow($base);
		}
		
		// $base->db->debug = true;
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		 //$base->db->debug = true;
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
		
		$a = 1;
		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		else
		{
			$tpl->assign('PREVNEXT','');
		}
		
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while (!$rs->EOF)
		{
			$date = split(" ",$rs->fields['finish_time']);
			$datecomplain = split(" ",$rs->fields['date_complain']);
			$datestart= split(" ",$rs->fields['start_time']);
			
			if($rs->fields['is_approval_need'] == 'f')
			{
				$status = '-';
				$href 	= '';
				$click 	= '';
			}
			else if($rs->fields['is_approval_need'] == 't' && ($rs->fields['is_approve_gm'] == '1' or  $rs->fields['is_approve_gm'] == '2' or  $rs->fields['is_approve_gm'] == '3' or $rs->fields['is_approve_hod'] == '1' or  $rs->fields['is_approve_hod'] == '2' or  $rs->fields['is_approve_hod'] == '3'))
			{
				$status = 'Approve';
				$href 	= '?mod=masterdata_admin_modification_popup&cmd=view_approval&scid='.$rs->fields['scid'].'&'.MYSID;
				$click 	= 'NewWindow(this.href,\'view\',\'400\',\'400\',\'yes\');return false;';
			}
			 
		 	$tpl->assignDynamic('row', array(
				'VSTATUS'	=> $status,
				'HREF' 		=> $href ,
				'CLICK' 	=> $click,
				'VID'   	=> $a++,
				'VCOMPLAIN'	=> $rs->fields['complain'],
				'VCITO'		=> ($rs->fields['is_cito'] =='t')? 'True' : 'False',
				'VCOMPLAINDATE'	=> $datecomplain[0] . ' / ' .substr($rs->fields['time_complain'], 0, 5),
				'VFINISH'	=>  $date[0] .' / ' .substr($date[1], 0, 5),
				'VSTART'	=>  $datestart[0] .' / ' .substr($datestart[1], 0, 5),
				'UFINISH' 	=> ($mode =='2')? '[<a href="?mod=masterdata_admin_modification_popup&cmd=finish_modification&scid='.$rs->fields['scid'].'&{MYSID}" onClick="NewWindow(this.href,\'finishmodification\',\'600\',\'300\',\'yes\');return false;">'.$base->getLang('Finish').'</a>]': '',
				'USTART' 	=> ($mode =='1')? '[<a href="?mod=masterdata_admin_modification&cmd=modification_start&scid='.$rs->fields['scid'].'&{MYSID}"  >'.$base->getLang('Start').'</a>]' : '',
				'VNAME' 	=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['complain_id'])),
				'VTYPE'		=> ($rs->fields['complain_type'] =='1')? 'Data' : 'System',
				'VDOCUMENT'	=> ($rs->fields['file_name'] != '')? '[<a href="../upload_file/complain/'.$rs->fields['file_name'].'" onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]' : '[<a>'.$base->getLang('View').'</a>]',
				'UCHANGE'	=> ($mode =='2')? '[<a href="?mod=masterdata_admin_modification_popup&cmd=programer_add&scid='.$rs->fields['scid'].'&{MYSID}" onClick="NewWindow(this.href,\'finishcomplain\',\'600\',\'450\',\'yes\');return false;">'.$base->getLang('Change').'</a>]' : '',
				'UDETAIL'	=> ($mode !='1')? '[<a href="?mod=masterdata_admin_modification_popup&cmd=system_detail&scid='.$rs->fields['scid'].'&{MYSID}" onClick="NewWindow(this.href,\'finishcomplain\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('Detail').'</a>]' : '',
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
            'TITLE'      => $base->getLang('Modification List '),
            'Fungsi'   => $base->getLang('Fungsi'),
			'MYSID'=> MYSID,
         ));
		$this->tpl = $tpl;
	}
	
	function sub_modification_start($base)/*{{{*/
  	{
		$loginid 	= $_SESSION['userdata']->pid;
		$date 		= date('Y-m-d H:i:s');
 		$scid		=	$this->get_var('scid');	
	 
	 	$rec["is_start"]			=  't';
		$rec["start_id"]			=  $loginid ;
		$rec["start_time"]			=  $date;
		 
		$sql = "SELECT * FROM system_change WHERE scid = $scid";
		$rs  = $base->dbQuery($sql);
		
		$sql = $base->db->GetUpdateSQL($rs,$rec);
		$base->dbQuery($sql);
		
		if ($rs)
		{
				$base->db->commitTrans();
		}
			//if error ...
		if ($rs == FALSE){
			die("<script language>alert('".$base->db->errormsg()."');</script>");
			return;
		}
		else
		{
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin_modification&cmd=modification_list&mode=2&{MYSID}');</script>");
		 }
 	}
	
	function sub_view_approval($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('view_appoval.html');
		$tpl->defineDynamicBlock(array('row'));
		$scid = $this->get_var('scid');
		$statusgm =='';
		 $statushod =='';
		
		$sql = 'select *  from system_change a  where a.scid ='.$scid ;
		$rs= $base->db->Execute($sql);	
		 
		if($rs->fields['is_approve_gm'] == '1')
		{
			$statusgm = 'Approve';
			$dateapprovegm =$rs->fields['approve_time_gm'];
			$userstatusgm = ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['approve_id_gm']));		
		}
		else if($rs->fields['is_approve_gm'] == '2')
		{
			$statusgm = 'Pending';
			$dateapprovegm =$rs->fields['approve_time_gm'];
			$userstatusgm = ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['approve_id_gm']));		
		}
		else if($rs->fields['is_approve_gm'] == '3')
		{
			$statusgm = 'Cancel';
			$dateapprovegm =$rs->fields['approve_time_gm'];
			$userstatusgm = ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['approve_id_gm']));		
		}
		else  
		{
			$dateapprovegm ='-';
			$userstatusgm ='-';		
			$statusgm = 'Not Check';
		}
		
		if($rs->fields['is_approve_hod'] == '1')
		{
			$statushod = 'Approve';
			$dateapprovehod =$rs->fields['approve_time_hod'];
			$userstatushod =  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['approve_id_hod']));
		}
		else if($rs->fields['is_approve_hod'] == '2')
		{
			$statushod = 'Pending';
			$dateapprovehod =$rs->fields['approve_time_hod'];
			$userstatushod =  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['approve_id_hod']));
		}
		else if($rs->fields['is_approve_hod'] == '3')
		{
			$statushod = 'Cancel';
			$dateapprovehod =$rs->fields['approve_time_hod'];
			$userstatushod =  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['approve_id_hod']));		
		}
		else  
		{	
			$dateapprovehod ='-';
			$userstatushod ='-';		
			$statushod = 'Not Check';
		}
	 	$tpl->assign(array(
			'VAPPROVALDATEHOD' 	=> $dateapprovehod,
			'VAPPROVEUSERHOD' 	=> $userstatushod,
			'VAPPROVENOTEHOD'	=> $rs->fields['approve_note_hod'],
			'VAPPROVALDATEGM' 	=> $dateapprovegm,
			'VAPPROVEUSERGM' 	=> $userstatusgm,
			'VAPPROVENOTEGM'	=> $rs->fields['approve_note_gm'],
			'VSTATUSHOD'	    => $statushod,
			'VSTATUSGM'	    	=> $statusgm,
			'APPROVALDATE'		=> $base->getLang('Approval Date'),
			'APPROVEUSER'		=> $base->getLang('Approval User'),
			'APPROVENOTE' 		=> $base->getLang('Approval Note'),
			'TITLE'				=> $base->getLang('View Approval'),
		 	'CANCEL'  			=> $base->getLang('Batal'),
			'DETAIL_HOD'		=> $base->getLang('Detail HOD IT'),	
			'DETAIL_GM'			=> $base->getLang('Detail GM'),	
		 ));	
			
		$this->tpl = $tpl;
	}
	
	function sub_finish_modification($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('modification_finish.html');
		$tpl->defineDynamicBlock(array('row'));
		$scid = $this->get_var('scid');
		
		$sql = 'select *  from programer_report a  where a.is_finish = \'f\' and a.scid ='.$scid ;
		$rs= $base->db->Execute($sql);	
		
		if($rs->RecordCount() > 0)
		{
			die("<script language>alert('".$base->getLang('Ada Task Yang belum Finish')."');window.close();</script>");
		}
		 
		$tpl->assign(array(
			'VFINISHNOTE'		=> '',
			'FINISH'			=> $base->getLang('Finish'),
			'FINISH_NOTE'		=> $base->getLang('Finish Note'),
			'SUBMIT' 			=> $base->getLang('Simpan'),
			'TITLE'				=> $base->getLang('View Approval'),
		 	'CANCEL'  			=> $base->getLang('Batal'),
			'YA'				=>	$base->getLang('Ya'),
			'TIDAK'				=>	$base->getLang('Tidak'),
			'VSCID' 			=> $scid ,
		 ));
			
		$this->tpl = $tpl;
	}		
	
	function sub_finish_modification_act($base)/*{{{*/
  	{
	 
		$loginid 	= $_SESSION['userdata']->pid;
		$date 		= date('Y-m-d H:i:s');
 		$scid		= $this->get_var('scid');	
		$mst_dir = "./upload_file/complain/";
		$namafile = $prid. $_FILES['upload_file']['name'];
	 
	  	$rec["is_finish"]			=  $this->get_var('finish');
		$rec["finish_id"]			=  $loginid  ;
		$rec["finish_time"]			=  $date;
		$rec["filename"]			=  $namafile ;
		$rec["finish"]				=  $this->get_var('FINISHNOTE');
		 
		$sql = "SELECT * FROM system_change WHERE scid = $scid";
		$rs  = $base->dbQuery($sql);
		
		$sql = $base->db->GetUpdateSQL($rs,$rec);
		$base->dbQuery($sql);
		
		if ($rs)
		{
				$base->db->commitTrans();
		}
			//if error ...
		if ($rs == FALSE){
			die("<script language>alert('".$base->db->errormsg()."');</script>");
			break;
		}
		else
		{
			$sql2 = "SELECT * FROM system_change WHERE scid = $scid";
			$rs2  = $base->dbQuery($sql2);
			
			if(!isset($_FILES['upload_file']))
			{
				if(copy($_FILES['upload_file']['tmp_name'], $mst_dir.$namafile))
				{
 				die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=masterdata_admin_modification&cmd=modification_list&mode=3&{MYSID}');window.close();</script>");
				}
			}
			else
			{
 			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=masterdata_admin_modification&cmd=modification_list&mode=3&{MYSID}');window.close();</script>");
			}
		 }
 	}
	function sub_programer_add($base)/*{{{*/
	{
		$tpl 		= $base->_get_tpl('add_programer_report.html');
		$scid 		= $this->get_var('scid');
		$date 		= date('Y-m-d H:i:s');
		$loginid = $_SESSION['userdata']->pid;
		$prid 		= $this->get_var('prid');
		
		//$base ->db->debug =true;
	 	
		if($prid != '')
		{
			$sql = "SELECT * FROM programer_report WHERE prid = $prid";
			$rs  = $base->dbQuery($sql);
		}
		
		$sqlmodule = "select a.modtitle ,a.amid as amid from appmodule a";
		$module = $base -> dbQuery($sqlmodule);
		$modulename = $module-> getMenu2('amid',$this ->get_var('amid',$rs->fields['amid']),true,false,0,'class="textbox"');
		 
		$tpl->assign(array(
			'vfunction'			=> $rs->fields['function'],
			'vmodule'			=> $modulename,
			'vline'				=> $rs->fields['line'],
			'vfilename'			=> $rs->fields['file_name'],
			'vnote'				=> $rs->fields['note'],
			'ATTACHMENT'		=> $base->getLang('Lampiran'),
			'FUNCTION'			=> $base->getLang('Function'),
			'SUBMIT' 			=> $base->getLang('Simpan'),
			'LINE'				=> $base->getLang('Baris'),
			'FILE_NAME' 		=> $base->getLang('File Name'),
			'USERINPUT'			=> $base->getLang('User'),
			'DATETIMEINPUT' 	=> $base->getLang('Tanggal'),
			'TYPE_CODING'		=> $base->getLang('Type'),
		 	'CANCEL'  			=> $base->getLang('Batal'),
			'YA'				=>	$base->getLang('Ya'),
			'TIDAK'				=>	$base->getLang('Tidak'),
			'FINISH'			=>	$base->getLang('Selesai'),
			'NOTE'				=>	$base->getLang('Keterangan'),
			'MODULE'			=>	$base->getLang('Modul'),
			'VSCID' 			=> ($prid != '') ? $rs->fields['scid'] : $scid ,
			'VPRID' 			=> $prid ,
			'TITLE'				=> $base->getLang('Programer Input'),
			'VUSERINPUT' 		=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $loginid)),
			'VDATEINPUT'		=> $date ,
		 ));
			
		$this->tpl = $tpl;
		//$base -> db->debug =false;
	}	
	function sub_programer_add_act($base)/*{{{*/
  	{
	 	//$base->db->debug=true;
		$loginid 	= $_SESSION['userdata']->pid;
		$date 		= date('Y-m-d H:i:s');
 		$scid		= $this->get_var('scid');
		$prid		= $this->get_var('prid');	
		$mst_dir 	= "./upload_file/complain/";
	 	
	 	$rec["is_finish"]			=  $this->get_var('finish');
		$rec["amid"]				=  $this->get_var('amid');
		$rec["finish_id"]			=  $loginid  ;
		$rec["finish_time"]			=  $date;
		$rec["file_name"]			=  $this->get_var('filename');
		$rec["line"]				=  $this->get_var('line');
		$rec["function"]			=  $this->get_var('function');
		$rec["type"]				=  $this->get_var('typecd');
		$rec["note"]				=  $this->get_var('note');
		$rec["scid"]				=  $scid;
		//$rec["modify_id"]			=  $loginid;
		$rec["modify_time"]			=  $date;
		
		//$rec["file_attach"]			=  $namafile ;
		 
		if($prid != '')
		{
			//break;
			$rec["modify_id"]			=  $loginid;
			$sql = "SELECT * FROM programer_report WHERE prid= $prid";
			$rs  = $base->dbQuery($sql);
			$newsql= $base->db->GetUpdateSQL($rs, $rec);
			//break;
		}
		else
		{
			$rec["create_id"]			=  $loginid;
			$rec["create_time"]			=  $date;
			$sql = "SELECT * FROM programer_report WHERE 1 = 2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs,$rec);
		}
		
		//$base->dbQuery($sql);
		
		if ($rs)
		{
			$base->db->commitTrans();
		}
		else
		{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
		}
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($newsql);
		$base->kcfg['soft_error'] = false;
	
			//if error ...
		if ($rs == FALSE){
			die("<script language>alert('".$base->db->errormsg()."');</script>");
			return;
		}
		else
		{
		 	if(!isset($_FILES['upload_file']))
			{
			    
				$prid = $base->dbGetOne("SELECT prid from programer_report where scid=$scid and create_time= '$date' ");
				$namafile = $prid. $_FILES['upload_file']['name'];
				if ($_FILES["upload_file"]["error"] > 0)
				{
					echo "Return Code: " . $_FILES["upload_file"]["error"]; 
					echo "Return Code: " . $_FILES["upload_file"]["error"]; 
				}
				else
				{
					
					if(move_uploaded_file($_FILES['upload_file']['tmp_name'], $mst_dir.$namafile))
					{
						$sql = "update programer_report set file_attach = '$namafile' WHERE prid = $prid ";
						$base->dbquery($sql);
						die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=masterdata_admin_modification&cmd=modification_list&mode=2&{MYSID}');window.close();;</script>");
					}
				}
			}
			else
			{
			//break;
				die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=masterdata_admin_modification&cmd=modification_list&mode=2&{MYSID}');window.close();;</script>");
			}
			
		 }	
		// $base->db->debug=false;
		 	
 	}	
	
	function sub_system_detail($base)/*{{{*/
	{
		$tpl 		= $base->_get_tpl('detail_system_change.html');
		$tpl->defineDynamicBlock(array('row'));
		$scid 		= $this->get_var('scid');
		$date 		= date('Y-m-d H:i:s');
		$loginid = $_SESSION['userdata']->pid;
	 	
		$sql = "select a.*,b.file_name as filetemp from system_change a,temp_it b  where a.tiid = b.tiid and  a.scid = $scid";
		$rs = $base -> dbQuery($sql);
		
		$sql2 = "select a.*,b.modtitle  from programer_report a,appmodule b where a.amid = b.amid and  a.scid =  $scid order by a.create_time";
		$rs2 = $base -> dbQuery($sql2);
		 
		$tpl->assign(array(
			'VNAME'				=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a WHERE a.pid= ".$rs->fields['complain_id'])),
			'VDESCRIPTION'		=> $rs->fields['complain'],
			'VDATE_TIME'		=> $rs->fields['date_complain'],
			'VCITO'				=> ($rs->fields['is_cito'] == 't') ? "True" : "False",
			'VADDNOTE'			=> $rs->fields['addtional_note'],
			'VESTTIME'			=> $rs->fields['estimatedfinish'],
			'VTYPE'				=> ($rs->fields['complain_type'] == '1') ? "Data":"System",
			'UITDOC'			=> ($rs->fields['filename'] != '') ?'[<a href="../upload_file/complain/'.$rs->fields['filename'].'" onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]' :$base->getLang('View'),
			'UUDOC'				=> ($rs->fields['filetemp'] != '') ?'[<a href="../upload_file/complain/'.$rs->fields['filetemp'].' " onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]' : $base->getLang('View'),
			
			'NAME'				=> $base->getLang('Name'),
			'DESCRIPTION'		=> $base->getLang('Keterangan'),
			'DATE_TIME' 		=> $base->getLang('Date time'),
			'CITO' 				=> $base->getLang('Cito'),
			'ADDITIONAL_NOTE'	=> $base->getLang('Additional Note'),
			'ESTIMATED_TIME' 	=> $base->getLang('Estimated Time'),
			'TYPE'				=> $base->getLang('Type'),
		 	'DOCUMENT'  		=> $base->getLang('Document'),
			'Tutup'				=> $base->getLang('Tutup'),
			'Fungsi'			=> $base->getLang('Fungsi'),
			'DETAIL_SYSTEM_CHANGE'  		=> $base->getLang('Detail System Change'),
			'USER_DETAIL'		=> $base->getLang('User Detail'),
			'IT_DETAIL'			=> $base->getLang('IT Detail'),
			'PROGRAMER_REPORT'	=> $base->getLang('Programer Report'),
		 ));
		 
		if ($rs2->EOF)
		{
			$tpl->assign('row','');
		}
		$a =1;
		while (!$rs2->EOF)
		{
			if($rs2->fields['type'] =='1')
			{
				$type = "PHP";
			}
			else if($rs2->fields['type'] =='2')
			{
				$type = "VB";
			}
			else
			{
				$type = "Postgress";
			}
	 		 
		 	$tpl->assignDynamic('row', array(
				'VMODUL'	=> $rs2->fields['modtitle'],
				'VFILENAME' => $rs2->fields['file_name'] ,
				'VLINE' 	=> $rs2->fields['line'],
				'VID'   	=> $a++,
				'VFUNCTION'	=> $rs2->fields['function'],
				'VNOTE'		=> $rs2->fields['note'],
				'VTYPE'		=> $type,
				'VFINISH'	=> ($rs2->fields['is_finish'] == 't')? "True" : "False",
				'VDOCUMENT'	=> ($rs2->fields['file_attach'] != '') ? '[<a href="../upload_file/complain/'.$rs2->fields['file_attach'].' " onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]': $base->getLang('View') ,
				'UCHANGE'	=>  ($rs2->fields['is_finish'] == 'f')? '[<a href="?mod=masterdata_admin_modification_popup&cmd=programer_add&prid='.$rs2->fields['prid'].'" >'.$base->getLang('Change').'</a>]':$base->getLang('Change') ,
			));
		
			$tpl->parseConcatDynamic('row');
			$rs2->moveNext();
		}
			
		$this->tpl = $tpl;
	}	

}
?>