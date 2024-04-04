<?php
// $Id: masterdata_suportservice.inc.php, v 1.1 2004/09/17 11:32:18 firman Exp $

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
class MasterData_SuportService extends Modules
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
    var $modname = "Aplikasi Suport Service";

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
 function masterdata_suportservice(&$base,$submenu="")/*{{{*/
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
	
	function sub_suportservice_menu($base)/*{{{*/
	{
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang($this->modname)));

    $menus = array(
	    // tambahan untuk suport service
		  $base->getLang('Complain List ') => '?mod=masterdata_suportservice&cmd=complain_list&' . MYSID,
		  $base->getLang('Report') => '?mod=masterdata_suportservice&cmd=report_list&' . MYSID,
		  
    );   
	foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
	}
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
	}
	
		function sub_complain_list($base)/*{{{*/
	{
       $sql = 'select a.*,b.name as location,c.name as unit from complain_suport_service a,location b,cost_center c where a.lid= b.lid and a.ccid = c.ccid order by a.is_finish,a.date_complain desc';
        $this->_fill_list_complain($base, $sql);
	}
	
	function _fill_list_complain(&$base, $sql) 
	{
		$tpl = $base->_get_tpl('complain_suportservice_list.html');
		$tpl->defineDynamicBlock(array('row'));
		
		
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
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
		
			if($rs->fields['is_cito'] == 't')
			{
				$cito = 'True';
			}
			else
			{
				$cito = 'False';
			}
			
			if($rs->fields['is_finish'] == 'f')
			{
				$finishurl = '[<a href="?mod=masterdata_suportservice_popup&cmd=complain_finish&cssid='.$rs->fields['cssid'].'&{MYSID}" onClick="NewWindow(this.href,\'finishcomplain\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Ubah').'</a>]';
				$finish = 'False';
			}
			else
			{
				$finishurl = '[<a>'.$base->getLang('Ubah').'</a>]';
				$finish = 'True';
			}
			
			$date = split(' ', $rs->fields['date_complain']);
			
			$tpl->assignDynamic('row', array(
				'VID'   			=> $a++,
				'VCOMPLAIN'			=> $rs->fields['report'],
				'VCOMPLAINNAME'		=> $rs->fields['complain_user'],
				'VCITO'				=> $cito ,
				//'VCOMPLAINDATE'		=> $date[0].' / '. $rs->fields['time_complain'],
				'VCOMPLAINDATE'		=> $date[0],
				'VFINISH'			=> $finish,
				'VWORKNOTE'			=> $rs->fields['work_note'],
				'VFINISHDATE'		=> $rs->fields['date_finish'],
				'VLOCATION'			=> $rs->fields['location'],
				'VUNIT'				=> $rs->fields['unit'],
				'UEDIT' 			=> $finishurl,
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
            'TITLE'      => $base->getLang('Complain List '),
            'Fungsi'   => $base->getLang('Fungsi'),
			'MYSID'=> MYSID,
         ));
		
		$this->tpl = $tpl;
	}
	
	function sub_add_complain($base)/*{{{*/
	{
		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s",time());
		$tpl = $base->_get_tpl('add_complain_suportservice.html');
		$tpl->defineDynamicBlock(array('row'));
		
		$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
		$lo = $base -> dbQuery($sqllocation);
		$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
			
			
		$sqlunit = "select a.name as name,a.ccid as kode_cost_center from cost_center a";
		$unit = $base -> dbQuery($sqlunit);
		$unitname = $unit-> getMenu2('kode_cost_center',$this ->get_var('kode_cost_center'),true,false,0,'class="textbox"');
		
		
		 $tpl->assign(array(
		 		'VDATEINPUT' => $date,
				'VUSERINPUT' =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
				'VUSERCOMPLAIN'  => $this ->P['USERCOMPLAIN'],
				'VLOCATION' => $loc,
				'VUNIT' => $unitname,
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
				'VWORKNOTE' => $this ->P['WORKNOTE'],
				'TITLE' 	=>  $base->getLang('Add Complain Suport Service'),
				'yes_checked' => ($this->P['cito']=='true') ? 'checked':'',
				'no_checked' => ($this->P['cito']=='false') ? 'checked':'',
				'yes_checkedfinish' => ($this->P['finish']=='true') ? 'checked':'',
				'no_checkedfinish' => ($this->P['finish']=='false') ? 'checked':'',
				'YA' => $base->getLang('Ya'),
				'TIDAK' => $base->getLang('No'),
				'cdatecomplain' => $this ->P['datecomplain'],
				'USERINPUT'=> $base->getLang('User Input'),
				'DATETIMEINPUT'=> $base->getLang('Tanggal dan Waktu Input'),
				'DATECOMPLAIN'	=> $base->getLang('Tanggal Complain'),
				'USERCOMPLAIN' 	=> $base->getLang('User Complain'),
				'WORK_NOTE' => $base->getLang('Work Note'),
				'LOCATION' 	=> $base->getLang('Lokasi'),
				'COMPLAIN' 	=> $base->getLang('Complain'),
				'CITO'=> $base->getLang('Darurat'),
				'FINISH'=> $base->getLang('Selesai'),
				'SUBMIT' => $base->getLang('Simpan'),
				'CANCEL'  => $base->getLang('Batal'),
				'UNIT' => $base->getLang('Unit'),
				'MYSID'=> MYSID,
		));
	
		if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   $this->tpl = $tpl;
	}	
	function sub_complain_save($base)/*{{{*/
	{	
		if($this->get_var('finish') == 'true')
		{
			$finish_date = date('Y-m-d H:i:s');
		}
		$created_id = $_SESSION['userdata']->pid;
		$created_date = date('Y-m-d H:i:s');
		
		//$rec["time_complain"]= $this->get_var('timecomplain')  ;
		$rec["date_complain"] = $this->get_var('datecomplain');
		
		$rec["create_id"]=$created_id;
		$rec["create_date"]=date('Y-m-d H:i:s');
		$rec["lid"]= $this ->get_var('kode_loc');
		$rec["report"]=$this->P['COMPLAINNOTE'];
		$rec["work_note"]=$this->P['WORKNOTE'];
		$rec["is_cito"]= $this->get_var('cito');
		$rec["is_finish"]= $this->get_var('finish');
		$rec["date_finish"]= $finish_date;
		$rec["update_id"] =$created_id;
		$rec["complain_user"]= $this->get_var('USERCOMPLAIN');
		$rec["ccid"]= $this->get_var('kode_cost_center');
		
		$sql = "SELECT * FROM complain_suport_service WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);
		
		//die();
		die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_suportservice&cmd=complain_list&{MYSID}');</script>");
		
       $this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_complain_finish($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('update_complain_suportservice.html');
		$tpl->defineDynamicBlock(array('row'));
		$cssid = $this->get_var('cssid');
		
		$sql = 'select a.* from complain_suport_service a,location b,cost_center c where a.cssid = '.$cssid ;
       	$rs= $base->db->Execute($sql);	
		
		
		$sqlloc = "select a.name as name from location a where a.lid = ".$rs->fields['lid'];
		$loc = $base -> dbQuery($sqlloc);
		$locname = $loc->fields['name'];
		
		$sqltype = "select a.name as name from cost_center a where a.ccid = ".$rs->fields['ccid'];
		$type = $base -> dbQuery($sqltype);
		$typename = $type->fields['name'];
		
		
		if($rs->fields['is_cito'] == 't')
		{
			$cito = 'True';
		}
		else
		{
			$cito = 'False';
		}
		
		$tpl->assign(array(
		
			'VDATETIMECOMPLAIN' => $rs->fields['date_complain'],
			'VUSERCOMPLAIN' 	=> $rs->fields['complain_user'],
			'VREPORT'				=> $rs->fields['report'],
			'VWORKNOTE'				=> $rs->fields['work_note'],
			'VLOCATION'			=> $locname,
			'VUNIT'				=> $typename,
			'VCITO'				=> $cito,
			'yes_checkedfinish' => ($rs->fields['is_finish']=='t') ? 'checked':'',
			'no_checkedfinish' 	=> ($rs->fields['is_finish']=='f') ? 'checked':'',
			'DATETIMECOMPLAIN' => $base->getLang('Tanggal Complain'),
			'USERCOMPLAIN'		=> $base->getLang('User Complain'),
			'UNIT'				=> $base->getLang('Unit'),
			'LOCATION' 			=> $base->getLang('Lokasi'),
			'REPORT'			=> $base->getLang('Complain'),
			'CITO'				=> $base->getLang('Darurat'),
			'WORK_NOTE'		=> $base->getLang('Work Note'),
			'FINISH'			=> $base->getLang('Selesai'),
			'YA' 				=> $base->getLang('Ya'),
			'TIDAK'				=> $base->getLang('No'),
			'TITLE'				=> $base->getLang('Finish Complain Suport Service'),
			'SUBMIT' => $base->getLang('Simpan'),
			'CANCEL'  => $base->getLang('Batal'),
			'VSSID' =>$cssid,
			'MYSID'=> MYSID,
			'ERRORMSG' => '',
		));
			
		$this->tpl = $tpl;
	}
	
	function sub_complain_finish_save($base)/*{{{*/
	{
		if($this->P['finish'] == 'true')
		{
			$finish_date = date('Y-m-d H:i:s',time());
		}
		else
		{	
			
			$finish_date = '';
		}
		
		
		$update_id = $_SESSION['userdata']->pid;
			
		$rec["work_note"]=$this->P['WORKNOTE'];
		$rec["is_finish"]= $this->get_var('finish');
		$rec["date_finish"]= $finish_date;
		$rec["update_id"] =$update_id;
		$rec["update_date" ] = date("d-m-Y  H:i:s",time());
			
		$sql = "select * from complain_suport_service WHERE cssid =". $this->P['cssid'];
		
		
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $rec);
		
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
			$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
			return;
		}
		else
		{
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();window.opener.location.replace('?mod=masterdata_suportservice&cmd=complain_list&{MYSID}');;</script>");
			
		}
		
		if ($this->page_msg != "")
		{
				$tpl->Assign('ERRORMSG', $this->page_msg);
				
		}
		else
		{
				$tpl->Assign('ERRORMSG', '');
		}		
		
        $this->tpl = $tpl;	
	}
	
	function sub_suportservice_complain_finish_auth($base)
	{
		//$print = $this->get_var('print');
		if($this->get_var('print')=='yes') {
			$user = $this->get_var('user');
			$pass = $this->get_var('pass');
			$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
			$rs = $base->dbQuery($sql);
			if($rs->EOF) {
				die('<script language="javascript">
					alert(\'Password Salah\');
					window.location.replace(\'?mod=popup_confirm_auth_complan_suportservice&'.MYSID.'\');					
				</script>');
			} else {
				$tpl = $base->_get_tpl('one_var.html');		
				$tpl->assign('ONE','<script language="javascript">													
									window.opener.document.addform.finish[0].checked="checked";									
									window.close();
									</script>
									');		
				$this->tpl = $tpl;
			}
		} else {			
			$tpl = $base->_get_tpl('complain_suportservice_finish_auth.html');
			$dp = new dateparse;
			$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);
			$tpl->assign(array(
				'HEADER'	=>	$base->getLang('Konfirmasi'),
				'TGL'		=>	$base->getLang('Tanggal'),
				'PETUGAS'	=>	$base->getLang('Petugas'),
				'PASSWORD'	=>	$base->getLang('Password'),
				'SUBMIT'	=>	$base->getLang('Submit'),
				'TUTUP'		=>	$base->getLang('Tutup'),
				'VTGL'		=>	$dp->dbtstamp2string(date('Y-m-d')),
				'VPETUGAS'	=>	$name_real,
				'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
				'locid'		=>	$this->get_var('locid'),
			));
			
			$this->tpl = $tpl;
		}
	}
		// Report It area
//------------------------------------------------------------------------------------------------------------------
	function sub_report_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("report_ss_list.html");
		$tpl->assign(array(
		  'DISPLAY'				=> '',
          'IMG'=>'images/hotel_flow.png',
          'SID' => MYSID,
		  'Laporan_Complain' 	=>	$base->getLang('Laporan Complain'),
		  'Laporan_Complain' 	=>	$base->getLang('Laporan Complain'),
		));
		
    $this->tpl =  $tpl;
  }/*}}}*/
}
?>
