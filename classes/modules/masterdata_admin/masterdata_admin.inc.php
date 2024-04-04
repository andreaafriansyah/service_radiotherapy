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
class MasterData_Admin extends Modules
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
    var $modname = "Admin Aplikasi";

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
 function masterdata_admin(&$base,$submenu="")/*{{{*/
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
	
	function sub_admin_menu($base)/*{{{*/
	{
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang($this->modname)));

    $menus = array(
	    // tambahan untuk admin
		  $base->getLang('Temp IT List') => '?mod=masterdata_admin&cmd=list_temp_it&' . MYSID,
		  $base->getLang('Complain List ') => '?mod=masterdata_admin&cmd=complain_list&' . MYSID,
		  $base->getLang('Asset IT Maintenance') => '?mod=masterdata_admin&cmd=asset_it_maintenance&' . MYSID,
		  $base->getLang('Asset Management') => '?mod=masterdata_admin&cmd=asset_management&' . MYSID,
		  $base->getLang('Asset Movement') => '?mod=masterdata_admin_movement&cmd=asset_movement&' . MYSID,
		  $base->getLang('IT Consumables') => '?mod=masterdata_admin_cs&' . MYSID,
		  $base->getLang('IT Check Up') => '?mod=masterdata_admin_cu&' . MYSID,
		  $base->getLang('IT Modification') => '?mod=masterdata_admin_modification&' . MYSID,
		  $base->getLang('Report') => '?mod=masterdata_admin&cmd=report_list&' . MYSID,
		  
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
  
  function sub_cu_it_menu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->Assign('SUBMODULE',$base->getLang('Check Up IT'));
		$tpl->defineDynamicBlock('lst');
	
			$menus = array(
	      		$base->getLang('Download') => "?mod=masterdata_admin_cu&cmd=download_cu_it&".MYSID,
	      		$base->getLang('Upload') => "?mod=masterdata_admin_cu&cmd=upload_cu_it&".MYSID,
	      	);
    
    		foreach ($menus as $k=>$v){
	      		$tpl->assignDynamic('lst',array(
			        'AHREF' => $v,
		        	'TITLE' => $k));
	      		$tpl->parseConcatDynamic('lst');
    		}
    		$this->tpl =& $tpl;
   	}/*}}}*/
  function sub_movement_asset_it_menu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->Assign('SUBMODULE',$base->getLang('Movement Asset It'));
		$tpl->defineDynamicBlock('lst');
	
			$menus = array(
	      		$base->getLang('Temporary Movement') => "?mod=masterdata_admin_movement&cmd=temp_movement_list&".MYSID,
	      		$base->getLang('Permanent Movement') => "?mod=masterdata_admin_movement&cmd=permanent_movement_list&".MYSID,
	      	);
    
    		foreach ($menus as $k=>$v){
	      		$tpl->assignDynamic('lst',array(
			        'AHREF' => $v,
		        	'TITLE' => $k));
	      		$tpl->parseConcatDynamic('lst');
    		}
    		$this->tpl =& $tpl;
   	}/*}}}*/
	
	  function sub_cs_it_menu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->Assign('SUBMODULE',$base->getLang('Consumables IT'));
		$tpl->defineDynamicBlock('lst');
	
			$menus = array(
	      		$base->getLang('Master') => "?mod=masterdata_admin_cs&cmd=cs_it_master&".MYSID,
	      		$base->getLang('GRN') => "?mod=masterdata_admin_cs&cmd=cs_it_grn&".MYSID,
				$base->getLang('Out') => "?mod=masterdata_admin_cs&cmd=cs_it_out&".MYSID,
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
	
	function sub_list_password($base)/*{{{*/
	{
			$message = "Line 1\nLine 2\nLine 3";
	
		// In case any of our lines are larger than 70 characters, we should use wordwrap()
		$message = wordwrap($message, 70);
		
		// Send
		//mail('kris@brawijaya.com', 'My Subject', $message);
		
	
			$sql = 'select a.login_name,a.modify_time, b.name_real from web_users a, person b  where a.pid = a.modify_id and a.pid = b.pid order by a.modify_time';
			$this->_fill_list_login($base, $sql);
	}
	function _fill_list_login(&$base, $sql) 
	{
      $tpl = $base->_get_tpl('password_list.html');
      $tpl->defineDynamicBlock(array('row'));
        
      $rss= $base->db->Execute($sql);
	  $count_row= $rss->RecordCount();
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
      
        $tpl->assign(array(
            'TITLE'      => $base->getLang('List Password'),
            'MYSID'=> MYSID,
            'LOGIN_ID'   => $rs->fields['login_id']
         ));
	 while (!$rs->EOF)
		{
         $tpl->assignDynamic('row', array(
                'VNORM'     => $rs->fields['login_name'],
                'NAMA'      => ucwords($rs->fields['name_real']),
                'VTIME'     => ucwords($rs->fields['modify_time']),
                'MYSID'=> MYSID,
            ));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		
		$tpl->assign(array(	
				'Nama_Asli'=>$base->getlang('Nama Asli'),
			));

		


        $this->tpl = $tpl;
    }
	
	function sub_complain_list($base)/*{{{*/
	{
       $sql = 'select a.caiid,a.complain, a.finish_complain,a.is_cito,a.date_finish,get_name(a.complain_id) as username,a.create_date,a.time_complain,a.date_complain,b.name,a.is_finish from complain_asset_it a,asset_it b where a.aid= b.aid order by a.is_finish,a.date_complain desc';
        $this->_fill_list_complain($base, $sql);
	}
	
	function _fill_list_complain(&$base, $sql) 
	{
		$tpl = $base->_get_tpl('complain_list.html');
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
				$finishurl = '[<a href="?mod=masterdata_admin_popup&cmd=complain_finish&caiid='.$rs->fields['caiid'].'&{MYSID}" onClick="NewWindow(this.href,\'finishcomplain\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Finish').'</a>]';
			}
			else
			{
				$finishurl = '[<a>'.$base->getLang('Finish').'</a>]';
			}
			
			$date = split(" ",$rs->fields['date_complain']);
			$datefinish = split(" ",$rs->fields['date_finish']);
			
			$time = substr($rs->fields['time_complain'], 0, 5);  
			$timefinish = substr($datefinish[1], 0, 5);  
			
			
			$tpl->assignDynamic('row', array(
				'VID'   	=> $a++,
				'VITEMNAME'	=> $rs->fields['name'],
				'VCOMPLAIN'	=> $rs->fields['complain'],
				'VCITO'		=> $cito ,
				'VCOMPLAINDATE'	=> $date[0] . ' / ' .$time,
				'VFINISH'	=> $datefinish[0] .' / ' .$timefinish,
				'HREF' => '?mod=masterdata_admin_popup&cmd=complain_it_view&caiid='.$rs->fields['caiid'].'&'.MYSID,
				'CLICK' => 'NewWindow(this.href,\'viewcomplainit\',\'1000\',\'390\',\'yes\');return false;',	
				'UFINISH' 	=> $finishurl,
				'VNAME' => $rs->fields['username'],
				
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
		
	function sub_complain_it_view($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('view_complain.html');
		$tpl->defineDynamicBlock(array('row'));
		$caiid = $this->get_var('caiid');
		
		$sql = 'select a.caiid,a.complain, a.finish_complain,a.is_cito,a.date_finish,get_name(a.complain_id) as username,a.create_date,a.is_finish,a.date_complain,b.name,b.lid,b.aitid,a.is_part_replacement,a.part_replacement from complain_asset_it a,asset_it b where a.caiid ='.$caiid .' and  a.aid= b.aid order by a.date_complain';
		$rs= $base->db->Execute($sql);	
		
		$sqlloc = "select a.name as name from location a where a.lid = ".$rs->fields['lid'];
		$loc = $base -> dbQuery($sqlloc);
		$locname = $loc->fields['name'];
		
		$sqltype = "select a.name as name from asset_it_type a where a.aitid = ".$rs->fields['aitid'];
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
		//echo $rs->fields['is_part_replacement'];
		$tpl->assign(array(
		
			'VDATETIMECOMPLAIN' => $rs->fields['date_complain'],
			'VUSERCOMPLAIN' 	=> $rs->fields['username'],
			'VITEM'				=> $rs->fields['name'],
			'VLOCATION'			=> $locname,
			'VTYPE'				=> $typename,
			'VCOMPLAIN'			=> $rs->fields['complain'],
			'VCITO'				=> $cito,
			'VFINISHNOTE'		=> $rs->fields['finish_complain'],
			'VISPARTREPLACE'	=> ($rs->fields['is_part_replacement']=='t') ? 'True':'False',
			'VPARTREPLACE'		=> $rs->fields['part_replacement'],
			'VDISPPART' 		=> ($rs->fields['is_part_replacement']=='t') ? '':'none', 
			'VFINISH' 			=> ($rs->fields['is_finish']=='t') ? 'True':'False',
			'ISPARTREPLACE'		=> $base->getLang('Perlu Penggantian Suku Cadang'),
			'PARTREPLACE'		=> $base->getLang('Suku Cadang'),
			'DATETIMECOMPLAIN' => $base->getLang('Tanggal Complain'),
			'USERCOMPLAIN'		=> $base->getLang('User Complain'),
			'ITEM'				=> $base->getLang('Item'),
			'LOCATION' 			=> $base->getLang('Lokasi'),
			'TYPE'				=> $base->getLang('Tipe'),
			'COMPLAIN'			=> $base->getLang('Complain'),
			'CITO'				=> $base->getLang('Darurat'),
			'FINISH_NOTE'		=> $base->getLang('Finish Note'),
			'FINISH'			=> $base->getLang('Selesai'),
			'YA' 				=> $base->getLang('Ya'),
			'TIDAK'				=> $base->getLang('No'),
			'TITLE'				=> $base->getLang('View Complain'),
			'SUBMIT' => $base->getLang('Simpan'),
			'CANCEL'  => $base->getLang('Batal'),
			'VCAIID' =>$caiid,
			'MYSID'=> MYSID,
			'ERRORMSG' =>'',
		));
			
		$this->tpl = $tpl;
	}	
	function sub_complain_finish($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('finish_complain.html');
		$tpl->defineDynamicBlock(array('row'));
		$caiid = $this->get_var('caiid');
		
		$sql = 'select a.caiid,a.complain, a.finish_complain,a.is_cito,a.date_finish,get_name(a.complain_id) as username,a.create_date,a.is_finish,a.date_complain,b.name,b.lid,b.aitid from complain_asset_it a,asset_it b where a.caiid ='.$caiid .' and  a.aid= b.aid order by a.date_complain';
		$rs= $base->db->Execute($sql);	
		
		
		$sqlloc = "select a.name as name from location a where a.lid = ".$rs->fields['lid'];
		$loc = $base -> dbQuery($sqlloc);
		$locname = $loc->fields['name'];
		
		$sqltype = "select a.name as name from asset_it_type a where a.aitid = ".$rs->fields['aitid'];
		$type = $base -> dbQuery($sqltype);
		$typename = $type->fields['name'];
		
		$sqlcomplaintype = "select a.name as name,a.catid as kode_complain_type from complain_type a";
		$cty = $base -> dbQuery($sqlcomplaintype);
		$complaintype = $cty-> getMenu2('kode_complain_type',$this ->get_var('kode_complain_type',$rs->fields['catid']),true,false,0,'class="textbox"');
		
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
			'VUSERCOMPLAIN' 	=> $rs->fields['username'],
			'VITEM'				=> $rs->fields['name'],
			'VLOCATION'			=> $locname,
			'VTYPE'				=> $typename,
			'VCOMPLAIN'			=> $rs->fields['complain'],
			'VCITO'				=> $cito,
			'VFINISHNOTE'		=> $rs->fields['finish_complain'],
			'VCOMPLAINTYPE' 	=> $complaintype,
			'yes_checkedfinish' => ($rs->fields['is_finish']=='t') ? 'checked':'',
			'no_checkedfinish' 	=> ($rs->fields['is_finish']=='f') ? 'checked':'',
			'yes_checkedsparepart' => ($rs->fields['is_part_replacement']=='t') ? 'checked':'',
			'no_checkedsparepart' 	=> ($rs->fields['is_part_replacement']=='f') ? 'checked':'',
			'VPARTREPLACE'		=> $rs->fields['part_replacement'],
			
			'ISPARTREPLACE'		=> $base->getLang('Perlu Penggantian Suku Cadang'),
			'PARTREPLACE'		=> $base->getLang('Suku Cadang'),
			'DATETIMECOMPLAIN' => $base->getLang('Tanggal Complain'),
			'USERCOMPLAIN'		=> $base->getLang('User Complain'),
			'ITEM'				=> $base->getLang('Item'),
			'LOCATION' 			=> $base->getLang('Lokasi'),
			'TYPE'				=> $base->getLang('Tipe'),
			'COMPLAIN'			=> $base->getLang('Complain'),
			'CITO'				=> $base->getLang('Darurat'),
			'FINISH_NOTE'		=> $base->getLang('Finish Note'),
			'FINISH'			=> $base->getLang('Selesai'),
			
			'YA' 				=> $base->getLang('Ya'),
			'TIDAK'				=> $base->getLang('No'),
			'TITLE'				=> $base->getLang('Finish Complain'),
			'SUBMIT' => $base->getLang('Simpan'),
			'CANCEL'  => $base->getLang('Batal'),
			'VCAIID' =>$caiid,
			'MYSID'=> MYSID,
			'ERRORMSG' => '',
			'COMPLAINTYPE'   =>  $base->getLang('Type Complain'),
		));
			
		$this->tpl = $tpl;
	}
	
	function sub_complain_finish_act($base)/*{{{*/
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
			
		$rec["finish_complain"]=$this->P['FINISHNOTE'];
		$rec["tiid"]=$this->get_var('tiid');
		$rec["is_finish"]= $this->get_var('finish');
		$rec["part_replacement"]=$this->P['SPAREPART'];
		$rec["is_part_replacement"]= $this->get_var('needsparepart');
		$rec["date_finish"]= $finish_date;
		$rec["update_id"] =$update_id;
		$rec["update_date" ] = date("d-m-Y  H:i:s",time());
		$rec["catid"]= $this->get_var('kode_complain_type');
			
		$sql = "select * from complain_asset_it WHERE caiid =". $this->P['caiid'];
		
		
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
			echo $this->page_msg;
			break;
			return;
		}
		else
		{
			$tiid = $this->get_var('tiid');
			if(!empty($tiid))
			{
				$sqlperson  = "select frompid from  temp_it  where tiid = ".$this->get_var('tiid');
				$person  = $base->db->Execute($sqlperson);
				
				$body = 'Complain anda Telah diselesaikan, harap melakukan confirmasi';
				
				$records['judul'] = "Finish IT Work";
				$records['isi'] = $body;
				$records['create_id'] =  $update_id;
				$records['frompid'] =  $update_id;
				$records['pid'] = $person->fields['frompid'];
				$records['modify_id'] = $update_id;
				
				$res = $base->dbQuery('SELECT * FROM messages where 1=2');
				
				$sql = $base->db->GetInsertSQL($res, $records);
				$base->dbQuery($sql);
				if ($rs)
				{
					$base->db->commitTrans();
				}
			}
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();window.opener.location.replace('?mod=masterdata_admin&cmd=complain_list&{MYSID}');;</script>");
			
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
	function sub_add_complain($base)/*{{{*/
	{
	

		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
		$tpl = $base->_get_tpl('add_complain.html');
		$tpl->defineDynamicBlock(array('row'));
		$reload = $this->get_var('reload');
		$finish = $this->get_var('finish');
		
		
		if($reload  == 'yes')
		{
		
			$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid");
			$user = $rd->getMenu2('iduser', $this->get_var('iduser',$rs->fields['lid']), true, false, 1, 'class="textbox"');
			
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc',$rs->fields['lid']),true,false,0,'class="textbox"');
			
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type',$rs->fields['type']),true,false,0,'class="textbox"');
			
			$sqlcomplaintype = "select a.name as name,a.catid as kode_complain_type from complain_type a";
			$cty = $base -> dbQuery($sqlcomplaintype);
			$complaintype = $cty-> getMenu2('kode_complain_type',$this ->get_var('kode_complain_type',$rs->fields['catid']),true,false,0,'class="textbox"');
			
			if ($finish != 'true')
			{
				$display = 'none';
				
			}
			else
			{
				$display = '';
			}
			
			if($this->get_var('kode_type') != '' and $this->get_var('kode_loc') != '')
			{
				
				$sqlitem = "select a.name,a.aid from asset_it a where a.aitid = ".$this->get_var('kode_type')." and a.lid = ".$this->get_var('kode_loc') ;
				$it = $base -> dbQuery($sqlitem);
				
				$jumlah = $it->recordCount();
				
				if($jumlah > 0)
				{
					$item = $it-> getMenu2('aid',$this ->get_var('aid'),true,false,0,'class="textbox" onChange="_reload();"');
					$tpl->assign(array(
							'DISP' => '',
							'VITEM' => $item ,
					));
				}
				else
				{
					echo "<script language='javascript'>alert('".$base->getLang('Tidak Ada Item untuk Type dan Lokasi ini')."');</script>";
					
					$tpl->assign(array(
							'DISP' => 'none',
					));
					
				}
			}
			else
			{
				$tpl->assign(array(
							'DISP' => 'none',
					));
			}
			
			
			if($this->get_var('aid') != '')
			{
					$detail = '[<a href="?mod=masterdata_asset_it_view&cmd=asset_it_view&aid='.$this->get_var('aid').'&{MYSID}" onClick="NewWindow(this.href,\'editasetit\',\'1000\',\'500\',\'yes\');return false;" enable>'.$base->getLang('detail').'</a>]';
						
			}
			else
			{
					$detail= '<FONT COLOR="#C0C0C0">['.$base->getLang('detail').']</FONT>';
			}
			$tpl->assign(array(
							'DISPF' =>$display,
							'VTYPE' => $type,
							'VLOCATION' => $loc,
							'VUSERCOMPLAIN' => $user,
							'VCOMPLAINTYPE' => $complaintype,
							'VDETAIL' => $detail ,
							
					));
			
		}
		else
		{
			$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid");
			$user = $rd->getMenu2('iduser', $this->get_var('iduser'), true, false, 1, 'class="textbox"');
			
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
				
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
				
			$sqlcomplaintype = "select a.name as name,a.catid as kode_complain_type from complain_type a";
			$cty = $base -> dbQuery($sqlcomplaintype);
			$complaintype = $cty-> getMenu2('kode_complain_type',$this ->get_var('kode_complain_type'),true,false,0,'class="textbox"');
			
			 $tpl->assign(array(
						'VLOCATION' => $loc,
						'VTYPE' => $type,
						'VITEM' => $item ,
						'VUSERCOMPLAIN' => $user,
						'ctimecomplain' => $this ->get_var('timecomplain'),
						'ctimefinish' => $this ->get_var('timefinish'),
						'cdatecomplain' => $this ->get_var('datecomplain'),
						'VCOMPLAINNOTE' => $this ->get_var('COMPLAINNOTE'),
						'VFINISHNOTE' => $this ->get_var('FINISHNOTE'),
						'VDATEINPUT' => $date,
						'VCOMPLAINTYPE' => $complaintype,
						'DISP' => 'none',
						'DISPF' => 'none',
						'HREF' => '',
						'CLICK' => '',
						
			));
		}
		 $tpl->assign(array(
				'TITLE' 	=>  $base->getLang('Add Complain'),
				'yes_checked' => ($this->P['cito']=='true') ? 'checked':'',
				'no_checked' => ($this->P['cito']=='false') ? 'checked':'',
				'yes_checkedfinish' => ($this->P['finish']=='true') ? 'checked':'',
				'no_checkedfinish' => ($this->P['finish']=='false') ? 'checked':'',
				'yes_checkedsparepart' => ($this->P['needsparepart']=='true') ? 'checked':'',
				'no_checkedsparepart' 	=> ($this->P['needsparepart']=='false') ? 'checked':'',
				'YA' => $base->getLang('Ya'),
				'TIDAK' => $base->getLang('No'),
				'ctimecomplain' => $this->P['timecomplain'],
				'cdatecomplain' => $this ->P['datecomplain'],
				'ctimefinish' => $this ->P['timefinish'],
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
				'VFINISHNOTE' => $this ->P['FINISHNOTE'],
				'needsparepart' => $this ->P['needsparepart'],
				'VTIID' => $this->P['tiid'],
				'VDATEINPUT' => $date,
				'VUSERINPUT' =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
				'USERINPUT'=> $base->getLang('User Input'),
				'DATETIMEINPUT'=> $base->getLang('Tanggal dan Waktu Input'),
				'DATECOMPLAIN'	=> $base->getLang('Tanggal Complain'),
				'TIMECOMPLAIN' 	=> $base->getLang('Jam Complain'),
				'USERCOMPLAIN' 	=> $base->getLang('User Complain'),
				'FINISHNOTE' => $base->getLang('Finish Note'),
				'LOCATION' 	=> $base->getLang('Lokasi'),
				'TYPE'	=> $base->getLang('Tipe'),
				'ITEM' 	=> $base->getLang('Item'),
				'COMPLAIN' 	=> $base->getLang('Complain'),
				'CITO'=> $base->getLang('Darurat'),
				'FINISH'=> $base->getLang('Selesai'),
				'SUBMIT' => $base->getLang('Simpan'),
				'CANCEL'  => $base->getLang('Batal'),
				'UCHECKASSET' => '[<a onClick="_reload();">'.$base->getLang('Check Asset').'</a>]',
				'MYSID'=> MYSID,
				'VPARTREPLACE'		=> $this ->P['SPAREPART'],
				'ISPARTREPLACE'		=>  $base->getLang('Perlu Penggantian Suku Cadang'),
				'PARTREPLACE'		=>  $base->getLang('Suku Cadang'),
				'COMPLAINTYPE'   =>  $base->getLang('Type Complain'),
				'ISITCS'		=> $base->getLang('Use CS IT'),
				'FINISHTIME' 	=> $base->getLang('Jam Finish'),
		));
	
		if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   $this->tpl = $tpl;
	}	
	function sub_complain_add($base)/*{{{*/
	{	
		if($this->get_var('finish') == 'true')
		{
			//$finish_date = $this->get_var('timefinish') ;
			$timefinish =split(":",$this->get_var('timefinish'));
			$finish_date = mktime($timefinish[0],$timefinish [1]);
		}
		$created_id = $_SESSION['userdata']->pid;
		$created_date = date('Y-m-d H:i:s');
		
		$rec["time_complain"]= $this->get_var('timecomplain') ;
		$rec["date_complain"] = $this->get_var('datecomplain');
		$rec["complain_id"]= $this->get_var('iduser');
	
		$rec["create_id"]=$created_id;
		$rec["create_date"]=date('Y-m-d H:i:s');
		$rec["aid"]= $this ->get_var('aid');
		$rec["complain"]=$this->P['COMPLAINNOTE'];
		$rec["finish_complain"]=$this->P['FINISHNOTE'];
		$rec["is_cito"]= $this->get_var('cito');
		$rec["is_finish"]= $this->get_var('finish');
		$rec["date_finish"]= $finish_date;
		$rec["update_id"] =$created_id;
		$rec["is_part_replacement"]= $this->get_var('needsparepart');
		$rec["part_replacement"]= $this->get_var('SPAREPART');
		$rec["catid"]= $this->get_var('kode_complain_type');
		$rec["tiid"] =$this->get_var('tiid');

		
		//$base->db -> debug = true;
		$sql = "SELECT * FROM complain_asset_it WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);
		
		if($this->get_var('tiid') != '')
		{
			$sql1 = "update temp_it set is_verify = 'true',verifyid = ".$created_id." ,modify_id = ".$created_id .", modify_time  = now() ,verifydate = now()   WHERE tiid =".$this->get_var('tiid');
			$base->dbquery($sql1);
			
			$sqlperson  = "select frompid from  temp_it  where tiid = ".$this->get_var('tiid');
			$person  = $base->db->Execute($sqlperson);
			
			$body = 'Complain anda Telah diselesaikan, harap melakukan confirmasi';
			
			$records['judul'] = "Finish IT Work";
			$records['isi'] = $body;
			$records['create_id'] =  $created_id ;
			$records['frompid'] =  $created_id ;
			$records['pid'] = $person->fields['frompid'];
			$records['modify_id'] =$created_id ;
			
			$res = $base->dbQuery('SELECT * FROM messages where 1=2');
			
			$sql = $base->db->GetInsertSQL($res, $records);
			$base->dbQuery($sql);
		}
		
		//die();
		
		//-------------------------- Swift Mailer
			//Load in the files we'll need
 			require_once "/var/www/teramedik/classes/Swift/Swift.php";
			require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
			 
			//Start Swift
			$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
			 
			//Create the message
			$body = "There is new complain Plese cek, ".$this->P['COMPLAINNOTE']. " and finish note : ".$this->P['FINISHNOTE']; 
			//$message =& new Swift_Message("Another Complain", "My body");
			$message =& new Swift_Message("Another Complain", $body, "text/html");
			 
			//Now check if Swift actually sends it
			if ($swift->send($message, "kris@brawijaya.com", "teramedik@brawijaya.com")) echo "Sent";
			else echo "Failed";
		//--------------------------*/
			
			
		
		$sql = "SELECT * FROM complain_asset_it  order by create_date desc limit 1";
		$rs  = $base->dbQuery($sql);
		$id = $rs->fields['caiid'];
		if($this->get_var('itcs') == 'true')
		{
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin_cs&cmd=cs_it_out&id=C$id&{MYSID}');</script>");
		}
		else
		{
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin&cmd=complain_list&{MYSID}');</script>");
		}
       $this->tpl = $tpl;	
	  // $base->db -> debug = false;
	}/*}}}*/
	
	function sub_asset_it_maintenance($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('asset_it_maintenance.html');
	
		$sql = 'select a.maiid,a.create_date,a.treatment,a.date_treatment,a.is_finish,b.name as itemname,c.name as location,get_name(a.create_id) as user,d.name as type from maintenance_asset_it a,asset_it b,location c ,asset_it_type d where a.aid = b.aid and b.lid =c.lid and b.aitid=d.aitid order by a.date_treatment desc';
		
			$tpl->assign(array(
				  'TITLE' 	=>  $base->getLang('Asset IT Maintenance List'),
				  'TAMBAH' 	=>  $base->getLang('Add'),
		));
						
		$tpl->defineDynamicBlock(array('row'));
			
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		
			
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
	
		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
	
		if ($rs->EOF)
		{
		  $tpl->assign('row','');
		}
		  
	  $a=1;
	   while (!$rs->EOF)
		{
		
		
		 $input = split(" ",$rs->fields['create_date']);
		 $timeinput = substr( $input[1], 0, 5);  
		 
		 $treatment = split(" ",$rs->fields['date_treatment']);
		 $timetreatment = substr( $treatment[1], 0, 5);  
		 
		 $tpl->assignDynamic('row', array(
		 		'VNO' => $a++,
				'VDATEINPUT'     => $input[0] .' / ' . $timeinput,
				'VDATEDO'      => $treatment[0] .' / ' . $timetreatment,
				'VLOCATION'     => $rs->fields['location'],
				'VITEM'     => $rs->fields['itemname'],
				'VTREATMENT'     => $rs->fields['treatment'],
				'VUSERTREATMENT'     =>$rs->fields['user'],
				'VTYPE'  => $rs->fields['type'],
			));
	
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
			
		$this->tpl = $tpl;
	}

	function sub_add_asset_it_maintenance($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('add_asset_it_maintenance.html');
		$date = date("d-m-Y  H:i:s");
		$loginid = $_SESSION['userdata']->login_id;
		$reload = $this->get_var('reload');
			
		if($reload  == 'yes')
		{
		
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc',$rs->fields['lid']),true,false,0,'class="textbox"');
			
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type',$rs->fields['aitid']),true,false,0,'class="textbox"');
			
			
			if($this->get_var('kode_type') != '' and $this->get_var('kode_loc') != '')
			{
			
				$sqlitem = "select a.name,a.aid from asset_it a where a.aitid = ".$this->get_var('kode_type')." and a.lid = ".$this->get_var('kode_loc') ;
				$it = $base -> dbQuery($sqlitem);
				
				$jumlah = $it->recordCount();
				
				if($jumlah > 0)
				{
					$item = $it-> getMenu2('aid',$this ->get_var('aid'),true,false,0,'class="textbox"');
					
					$tpl->assign(array(
							'DISP' => '',
					));
				}
				else
				{
					echo "<script language='javascript'>alert('".$base->getLang('Tidak Ada Item untuk Type dan Lokasi ini')."');</script>";
					
					$tpl->assign(array(
							'DISP' => 'none',
					));
					
				}
				
				 $tpl->assign(array(
					'VITEM' => $item ,
					'VTYPE' => $type,
					'VLOCATION' => $loc,
				));
				
			}
		}
		else
		{
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
				
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
				
			
			 $tpl->assign(array(
						'VLOCATION' => $loc,
						'VTYPE' => $type,
						'VITEM' => $item ,
						'ctimemaintenance' => $this ->get_var('timemaintenance'),
						'cdatemaintenance' => $this ->get_var('datecomplain'),
						'VTREATMENT' => $this ->get_var('TREATMENTNOTE'),
						'VDATEINPUT' => $date,
						'DISP' => 'none',
			));
		}
		 $tpl->assign(array(
						'TITLE' 	=>  $base->getLang('Add Asset It Maintenance'),
						'yes_checkedfinish' => ($this->P['finish']=='true') ? 'checked':'',
						'no_checkedfinish' => ($this->P['finish']=='false') ? 'checked':'',
						'YA' => $base->getLang('Ya'),
						'TIDAK' => $base->getLang('No'),
						'ctimemaintenance' => $this ->get_var('timemaintenance'),
						'cdatemaintenance' => $this ->get_var('datecomplain'),
						'VTREATMENT' => $this ->P['TREATMENTNOTE'],
						'VDATEINPUT' => $date,
						'VUSERINPUT' =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
						'USERINPUT'=> $base->getLang('User Input'),
						'TREATMENT' => $base->getLang('Tindakan'),
						'DATETIMEINPUT'=> $base->getLang('Tanggal dan Waktu Input'),
						'DATEMAINTENANCE'	=> $base->getLang('Tanggal Maintenance'),
						'TIMEMAINTENANCE' 	=> $base->getLang('Jam Maintenance'),
						'LOCATION' 	=> $base->getLang('Lokasi'),
						'TYPE'	=> $base->getLang('Tipe'),
						'ITEM' 	=> $base->getLang('Item'),
						'COMPLAIN' 	=> $base->getLang('Complain'),
						'FINISH'=> $base->getLang('Selesai'),
						'SUBMIT' => $base->getLang('Simpan'),
						'CANCEL'  => $base->getLang('Batal'),
						'UCHECKASSET' => '[<a onClick="_reload();">'.$base->getLang('Check Asset').'</a>]',
		));
	
		if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   $this->tpl = $tpl;
	}

	function sub_save_asset_it_maintenance($base)
	{
		$created_id = $_SESSION['userdata']->pid;
		$created_date = date('Y-m-d H:i:s');
		
		$rec["date_treatment"] = $this->get_var('datecomplain');
	
		$rec["create_id"]=$created_id;
		$rec["create_date"]=date('Y-m-d H:i:s');
		$rec["aid"]= $this ->get_var('aid');
		$rec["treatment"]=$this->P['TREATMENTNOTE'];
		$rec["is_finish"]= $this->get_var('finish');
		$rec["update_id"] =$created_id;
		
		$sql = "SELECT * FROM maintenance_asset_it WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);
		
		//die();
		die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin&cmd=asset_it_maintenance&{MYSID}');</script>");
		
       $this->tpl = $tpl;	
	}

	function sub_asset_management($base)/*{{{*/
	{
		$order = $this->get_var('order');
		
		if($order == 'name')
		{
			$sort = 'order by a.name';	
		}
		else if($order == 'item')
		{
			$sort = 'order by a.item_code';	
		}
		else if($order == 'lid')
		{
			$sort = 'order by a.lid';	
		}
		else if($order == 'ccid')
		{
			$sort = 'order by a.ccid';	
		}
		else if($order == 'assetcode')
		{
			$sort = 'order by a.fixed_asset_code';	
		}
		else
		{
			$sort = 'order by a.name';	
		}
		
       $sql = "select a.aid,a.name,a.description,a.item_code,a.is_fixed_asset,c.name as costcenter ,a.fixed_asset_code,a.received_date,b.name as location,b.floor from asset_it a,location b,cost_center c where a.ccid = c.ccid and a.lid = b.lid $sort";
	   
	   $this->_fill_list_asset_management($base, $sql);
	}
	
	function _fill_list_asset_management(&$base, $sql) 
	{
		$tpl = $base->_get_tpl('asset_it_database.html');
		$tpl->defineDynamicBlock(array('row'));
			
			
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		
		$rc = $base->dbquery($sql);
		$count_row = $rc->RecordCount();
		
		$l= "";
		$links = $p->getlinks("all","on");
	
		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}
	
		if ($rs->EOF)
		{
		  $tpl->assign('row','');
		}
		  
		$tpl->assign(array(
			'TITLE'      => $base->getLang('List Of IT Asset'),
			'MYSID'=> MYSID,
			'Fungsi'  => $base->getLang('Fungsi'),
			'LOGIN_ID' =>  $_SESSION['userdata']->login_id,
		));
		$a = 1;
		while (!$rs->EOF)
		{
		
			if($rs->fields['is_fixed_asset'] =='t')
			{
				$ifa = 'True';
			}
			else
			{
				$ifa = 'False';
			
			}
			
			$tpl->assignDynamic('row', array(
					'VID' => $a++,
					'VAID'     => $rs->fields['aid'],
					'VNAME'      => ucwords($rs->fields['name']),
					'VDESCRPTION'     => ucwords($rs->fields['description']),
					'VITEMCODE'     => ucwords($rs->fields['item_code']),
					'VISFA'     => $ifa ,
					'VFACODE'     => ucwords($rs->fields['fixed_asset_code']),
					'VRECEIVEDDATE'     => ucwords($rs->fields['received_date']),
					'VLOCATION'     => $rs->fields['location'].' / '.$rs->fields['floor'],
					'VCOSTCENTER' => $rs->fields['costcenter'],
					'MYSID'=> MYSID,
					'UEDIT' => '[<a href="?mod=masterdata_asset_it_add&act=edit&aid='.$rs->fields['aid'].'&{MYSID}" onClick="NewWindow(this.href,\'editasetit\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('Ubah').'</a>]',
					'UDELETE' => '[<a href="?mod=masterdata_admin&cmd=asset_it_add&act=delete&aid='.$rs->fields['aid'].'&{MYSID}" >'.$base->getLang('Hapus').'</a>]',
					'HREF' => '?mod=masterdata_asset_it_view&cmd=asset_it_view&aid='.$rs->fields['aid'].'&{MYSID}',
					'CLICK' => 'NewWindow(this.href,\'viewasetit\',\'1000\',\'450\',\'yes\');return false;',
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}

	function sub_asset_it_add($base)
	{
		$tpl = $base->_get_tpl('add_asset_it.html');
		$reload = $this->get_var('reload');
		$keyfa = $this->get_var('isfa');
		$login = $_SESSION['userdata']->login_id;
		$act = $this->get_var('act');
		$aid = $this->get_var('aid');
		
		$this->_fill_tpl_static_vars($base,$d,$tpl);
		
		if($act == 'delete') // delete
		{
			$sql = "DELETE FROM asset_it WHERE aid = $aid";
			$base->dbquery($sql);
			return $this->sub_asset_management($base);
		}
		
		if($act == 'edit')
		{
			$sql = "select * from asset_it where aid = $aid";
			$rs= $base->db->Execute($sql);
			
			$on_ch = "_reloadloc();";
			$sqllocation = "select a.name  as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc',$rs->fields['lid']),true,false,0,'class="textbox" onChange="'.$on_ch.'"');
			
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type',$rs->fields['aitid']),true,false,0,'class="textbox"');
			
			$sqlcost = "select a.name as name,a.ccid as kode_cost from cost_center a";
			$cc = $base -> dbQuery($sqlcost);
			$cost = $cc-> getMenu2('kode_cost',$this ->get_var('kode_cost',$rs->fields['ccid']),true,false,0,'class="textbox"');
			
			$on_ch = "_reloadfacode();";
			$sqfixedasset = "select '".$base->getLang('True')."' as isfa, 't' as kd_isfa UNION
						select '".$base->getLang('False')."' as isfa, 'f' as kd_isfa";
			$fa = $base->dbQuery($sqfixedasset);
			$isfa = $fa->getMenu2('kd_isfa',$this->get_var('kd_isfa', $rs->fields['is_fixed_asset']),true,false,0,'class="textbox" onChange="'.$on_ch.'"');	
			
			$on_ch = "_reloadpc();";
			$sqpc = "select '".$base->getLang('True')."' as ispc, 't' as kd_ispc UNION
						select '".$base->getLang('False')."' as ispc, 'f' as kd_ispc";
			$pc = $base->dbQuery($sqpc);
			$ispc = $pc->getMenu2('kd_ispc',$this->get_var('kd_ispc',$rs->fields['is_pc']),true,false,0,'class="textbox" onChange="'.$on_ch.'"');
			
			$sqlloc = "select a.floor from location a where a.lid =  ".$rs->fields['lid'];
			$floor = $base -> dbQuery($sqlloc);
			$tpl->assign('VFLOOR',$floor->fields['floor']);	
			
			 //$rs->fields['received_date'] = '2008-03-17 11:24:07';
			$a = explode(" ",$rs->fields['received_date']);
			
			$tpl->assign(array(
				'VFACODE' => $rs->fields["fixed_asset_code"],
				'MYSID'=> MYSID,
				'DISP'			=> ($rs->fields["is_fixed_asset"]=='t') ? '' : 'none',
				'VNAME'			=>$rs->fields["name"],
				'VDESCRIPTION'	=> $rs->fields["description"],
				'VITEM_CODE'	=> $rs->fields["item_code"],
				//'VITEM_CODE'	=>$rs->fields["received_date"],
				'VDATE'			=> substr($a[0],8,2),
				'VMONTH'		=> substr($a[0],5,2),
				'VYEAR'			=> substr($a[0],0,4),
				'VSERIAL_NUMBER' => $rs->fields['serial_number'],
				'VMAC_ADDRESS' => $rs->fields["mac_address"],
				'VMOTHERBOARD' => $rs->fields["motherboard"],
				'VRAM' => $rs->fields["momory"],
				'VMERK' => $rs->fields["merk"],
				'VHD' => $rs->fields["hardisk"],
				'VPROCESSOR' => $rs->fields["processor"],
				'VMONITOR' => $rs->fields["monitor"],
				'VKEYBOARD' => $rs->fields["keyboard"],
				'VMOUSE' => $rs->fields["mouse"],
				'VOPTICAL_DRIVE' => $rs->fields["optical_drive"],
				'VDISK_DRIVE' => $rs->fields["disk_drive"],
				'VIP' => $rs->fields["ip"],
				'VNOTE' => $rs->fields["note"],
				'DISP2'			=> ($rs->fields["is_pc"]=='t') ? '' : 'none',
				'VEDIT' => 't',
     		));
		
		}
		else
		{
			$on_ch = "_reloadloc();";
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox" onChange="'.$on_ch.'"');
			
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
			
			$sqlcost = "select a.name as name,a.ccid as kode_cost from cost_center a";
			$cc = $base -> dbQuery($sqlcost);
			$cost = $cc-> getMenu2('kode_cost',$this ->get_var('kode_cost'),true,false,0,'class="textbox"');
			
			$on_ch = "_reloadfacode();";
			$sqfixedasset = "select '".$base->getLang('True')."' as isfa, 't' as kd_isfa UNION
						select '".$base->getLang('False')."' as isfa, 'f' as kd_isfa";
			$fa = $base->dbQuery($sqfixedasset);
			$isfa = $fa->getMenu2('kd_isfa',$this->get_var('kd_isfa'),true,false,0,'class="textbox" onChange="'.$on_ch.'"');	
			
			$on_ch = "_reloadpc();";
			$sqpc = "select '".$base->getLang('True')."' as ispc, 't' as kd_ispc UNION
						select '".$base->getLang('False')."' as ispc, 'f' as kd_ispc";
			$pc = $base->dbQuery($sqpc);
			$ispc = $pc->getMenu2('kd_ispc',$this->get_var('kd_ispc'),true,false,0,'class="textbox" onChange="'.$on_ch.'"');	
		
			$tpl->assign(array(
			'TITLE'      => $base->getLang('Add IT Asset'),
			'VLOCATION' => $loc,
			'VTYPE' => $type,
			'MYSID'=> MYSID,
			'Fungsi'  => $base->getLang('Fungsi'),
			'VSTATUSFA' =>$isfa,
			'VPID' => $login,
			'VCOSTCENTER' => $cost,
			'DISP'			=> ($this->P['kd_isfa']=='t') ? '' : 'none',
			'VNAME'			=> $this->P['name'],
			'VDESCRIPTION'			=> $this->P['description'],
			'VITEM_CODE'			=> $this->P['item_code'],
			'VDATE'			=> $this->P['vdate'],
			'VMONTH'			=> $this->P['vmonth'],
			'VYEAR'			=> $this->P['vyear'],
			'VFACODE' => $this->P['facode'],
			'VMERK' => $this->P['merk'],
			'VISPC' => $ispc,
			'VSERIAL_NUMBER' => $this->P['serial_number'],
			'VMAC_ADDRESS' => $this->P['mac_adress'],
			'VMOTHERBOARD' => $this->P['motherboard'],
			'VRAM' => $this->P['ram'],
			'VHD' => $this->P['hd'],
			'VPROCESSOR' => $this->P['processor'],
			'VMONITOR' => $this->P['monitor'],
			'VKEYBOARD' => $this->P['keyboard'],
			'VMOUSE' => $this->P['mouse'],
			'VOPTICAL_DRIVE' => $this->P['optical_drive'],
			'VDISK_DRIVE' => $this->P['disk_drive'],
			'VIP' => $this->P['ip'],
			'VNOTE' => $this->P['note'],
			'DISP2'			=> ($this->P['kd_ispc']=='t') ? '' : 'none',
			));
	 	}
		
		$tpl->assign(array(
			'TITLE'      => $base->getLang('Add IT Asset'),
			'VLOCATION' => $loc,
			'VTYPE' => $type,
			'MYSID'=> MYSID,
			'Fungsi'  => $base->getLang('Fungsi'),
			'VSTATUSFA' =>$isfa,
			'VPID' => $login,
			'VISPC' => $ispc,
			'VACT' => $act,
			'VAID' => $aid,
			'VCOSTCENTER' => $cost,
		));
		
		$this->tpl = $tpl;	
	}


	function sub_act_asset_save($base)
	{
		$aid = $this->get_var('aid');
		$act = $this->P['edit'];		
		$created_id =  $_SESSION['userdata']->pid;
		$datereceived = mktime(date('G'),0,0,$this->P['vmonth'],$this->P['vdate'], $this->P['vyear']);		
	
		$rec["name"]=$this->P['name'];
		$rec["description"]= $this->P['description'];
		$rec["item_code"]=$this->P['item_code'];
		$rec["is_fixed_asset"]=$this->P['kd_isfa'];
		$rec["serial_number"]=$this->P['serial_number'];
		$rec["fixed_asset_code"]=$this->P['facode'];
		$rec["is_pc"]=$this->P['kd_ispc'];
		$rec["aitid"]=$this->P['kode_type'];
		$rec["note"]=$this->P['note'];
		$rec["motherboard"]=$this->P['motherboard'];
		$rec["momory"]=$this->P['ram'];
		$rec["hardisk"]=$this->P['hd'];
		$rec["processor"]=$this->P['processor'];
		$rec["monitor"]=$this->P['monitor'];
		$rec["keyboard"]=$this->P['keyboard'];
		$rec["mouse"]= $this->P['mouse'];
		$rec["optical_drive"]= $this->P['optical_drive'];
		$rec["disk_drive"]= $this->P['disk_drive'];
		$rec["ip"]=$this->P['ip'];
		$rec["mac_address"]=$this->P['mac_adress'];
		$rec["merk"]=$this->P['merk'];
		$rec["lid"]=$this->P['kode_loc'];
		$rec["ccid"]=$this->P['kode_cost'];
		$rec["create_id"]=$created_id;
		//$rec["create_date"]=;
		$rec["update_id"]=$created_id;
		//$rec["update_date"]=;
		$rec["received_date"]=$datereceived;
		
		
		if($act == 'edit')
		{
			
			$rec["update_date" ] = date("d-m-Y  H:i:s",time());
			
			$sql = "SELECT * FROM asset_it WHERE aid =". $aid;
			
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $rec);
			
		}
		else
		{
			$sql = "SELECT * FROM asset_it WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $rec);
			
		}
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
				//$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
				die("<script language>alert('".$base->db->errormsg()."');</script>");
			 	return;
			}
		  else
		  {
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=masterdata_admin&cmd=asset_management&{MYSID}');window.close();;</script>");
		  }
    $this->tpl = $tpl;
	}
	
	function _fill_tpl_static_vars(&$base,&$d,&$tpl) /*{{{*/
	{
			$tpl->assign(array(
				'TITLE_P' => $base->getLang('Katagori Utama'),
				'NAME' => $base->getLang('NAMA'),
				'DESCRIPTION'=> $base->getLang('Keterangan'),
				'ITEM_CODE'=> $base->getLang('Kode Barang'),
				'MAC_ADDRESS'=> $base->getLang('Alamat Mac'),
				'SERIAL_NUMBER'=> $base->getLang('Nomor Seri'),
				'RECEIVED_DATE'=> $base->getLang('Tanggal Terima'),
				'Tanggal'=> $base->getLang('TANGGAL'), 
				'Bulan'=> $base->getLang('BULAN'),
				'Tahun'=> $base->getLang('TAHUN'),
				'Isi_tgl/bln/thn_dengan_angka'=> $base->getLang('Isi tgl/bln/thn dengan angka'),
				'LOCATION'=> $base->getLang('Lokasi'),
				'TYPE'=> $base->getLang('Tipe'),
				'FIXED ASSET'=> $base->getLang('Fixed Asset'),
				'FIXED_ASSET_CODE'=> $base->getLang('Kode Fixed Aset'),
				'TITLE_P2'=> $base->getLang('Katagori Komputer'),
				'MOTHERBOARD'=> $base->getLang('Motherboard'),
				'RAM'=> $base->getLang('Memory RAM'),
				'HD'=> $base->getLang('Hardisk'),
				'PROCESSOR'=> $base->getLang('Processor'),
				'MONITOR'=> $base->getLang('Monitor'),
				'KEYBOARD'=> $base->getLang('Keyboard'),
				'MOUSE'=> $base->getLang('Mouse'),
				'OPTICAL_DRIVE'=> $base->getLang('Optical Drive'),
				'DISK_DRIVE'=> $base->getLang('Disk Drive'),
				'IP'=> $base->getLang('IP'),
				'NOTE'=> $base->getLang('Note'),
				'PC'=> $base->getLang('PC'),
				'SUBMIT' => $base->getLang('Simpan'),
				'CANCEL' => $base->getLang('Batal'),
				'TITLE'      => $base->getLang('Add IT Asset'),
				'Fungsi'  => $base->getLang('Fungsi'),
				'MERK' => $base->getLang('Merk'),
				'COST_CENTER' => $base->getLang('Cost Center'),
			));
		
	}


	function sub_reload_data($base)
	{
		$reload = $this->get_var('reload');
		$tpl = $base->_get_tpl('add_asset_it.html');
		
		
		$this->_fill_tpl_static_vars($base,$d,$tpl);
		
		$on_ch = "_reloadloc();";
		$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
		$lo = $base -> dbQuery($sqllocation);
		$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc',$rs->fields['lid']),true,false,0,'class="textbox" onChange="'.$on_ch.'"');
		
		$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
		$ty = $base -> dbQuery($sqltype);
		$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type',$rs->fields['aitid']),true,false,0,'class="textbox"');
		
		$sqlcost = "select a.name as name,a.ccid as kode_cost from cost_center a";
		$cc = $base -> dbQuery($sqlcost);
		$cost = $cc-> getMenu2('kode_cost',$this ->get_var('kode_cost',$rs->fields['ccid']),true,false,0,'class="textbox"');
		
		$on_ch = "_reloadfacode();";
		$sqfixedasset = "select '".$base->getLang('True')."' as isfa, 't' as kd_isfa UNION
	            	select '".$base->getLang('False')."' as isfa, 'f' as kd_isfa";
		$fa = $base->dbQuery($sqfixedasset);
    	$isfa = $fa->getMenu2('kd_isfa',$this->get_var('kd_isfa', $rs->fields['is_fixed_asset']),true,false,0,'class="textbox" onChange="'.$on_ch.'"');	
		
		$on_ch = "_reloadpc();";
		$sqpc = "select '".$base->getLang('True')."' as ispc, 't' as kd_ispc UNION
	            	select '".$base->getLang('False')."' as ispc, 'f' as kd_ispc";
		$pc = $base->dbQuery($sqpc);
    	$ispc = $pc->getMenu2('kd_ispc',$this->get_var('kd_ispc',$rs->fields['is_pc']),true,false,0,'class="textbox" onChange="'.$on_ch.'"');
		
		if($reload == 'yes' && $this->P['kd_isfa'] =='t')
		{
			$sqlfaid = "select a.lid as lid,a.asset_code as kode_aset from location a where a.lid = ".$this->get_var('kode_loc');
			$faloc = $base -> dbQuery($sqlfaid);
			$locfa = $faloc->fields['kode_aset'];
			
			$sqlfaid = "select a.aitid as aitid,a.asset_code as kode_aset from asset_it_type a where a.aitid = ".$this->get_var('kode_type');
			$faty = $base -> dbQuery($sqlfaid);
			$tycfa = $faty->fields['kode_aset'];
				
			$sqlcost = "select a.name as name,a.asset_code as kode_aset from cost_center a where a.ccid= ".$this->get_var('kode_cost');;
			$cc = $base -> dbQuery($sqlcost);
			$costfa = $cc->fields['kode_aset'];
			
			$sqlfaid = "select a.fixed_asset_code from asset_it a where a.is_fixed_asset = 't' and a.aitid = ".$this->get_var('kode_type');
			$faurut = $base -> dbQuery($sqlfaid);
			
			
			$jumlah = $faurut->recordCount()+1;
			$next_urut=$this->add_zero($jumlah,5);
			
			$lafacode = "BAT/".$locfa."/".$tycfa."/".$costfa . "/". $next_urut;
		}
		else
		{
			$lafacode= "-";
		}
		
		if($reload == 'yes' && $this->P['kode_loc'] !='')
		{
			$sqlloc = "select a.floor from location a where a.lid =  ".$this->get_var('kode_loc');
			$floor = $base -> dbQuery($sqlloc);
			$tpl->assign('VFLOOR',$floor->fields['floor']);	 	
		}
		else
		{	
			 $tpl->assign('VFLOOR','');	
		}
		//break;
		$tpl->assign(array(
			'VFACODE' => $lafacode,
			'VLOCATION' => $loc,
			'VTYPE' => $type,
     		'MYSID'=> MYSID,
			'VSTATUSFA' =>$isfa,
			'VCOSTCENTER' => $cost,
			'DISP'			=> ($this->P['kd_isfa']=='t') ? '' : 'none',
			'DISP2'			=> ($this->P['kd_ispc']=='t') ? '' : 'none',
			'VNAME'			=> $this->P['name'],
			'VDESCRIPTION'			=> $this->P['description'],
			'VITEM_CODE'			=> $this->P['item_code'],
			'VDATE'			=> $this->P['vdate'],
			'VMONTH'			=> $this->P['vmonth'],
			'VYEAR'			=> $this->P['vyear'],
			'VISPC' => $ispc,
			'VSERIAL_NUMBER' => $this->P['serial_number'],
			'VMAC_ADDRESS' => $this->P['mac_adress'],
			'VMOTHERBOARD' => $this->P['motherboard'],
			'VRAM' => $this->P['ram'],
			'VHD' => $this->P['hd'],
			'VPROCESSOR' => $this->P['processor'],
			'VMONITOR' => $this->P['monitor'],
			'VKEYBOARD' => $this->P['keyboard'],
			'VMOUSE' => $this->P['mouse'],
			'VOPTICAL_DRIVE' => $this->P['optical_drive'],
			'VDISK_DRIVE' => $this->P['disk_drive'],
			'VIP' => $this->P['ip'],
			'VNOTE' => $this->P['note'],
			'VACT' => $this->P['edit'],
			'VPID'  => $this->P['VPID'],
			'VAID' => $this->P['aid'],
			'VMERK' => $this->P['merk'],
			
			
			
	 	));
		$this->tpl = $tpl;	
	}
	
	
	function sub_asset_it_view($base)
	{
		$tpl = $base->_get_tpl('asset_it_view.html');
		$aid = $this->get_var('aid');
		
		if($aid == '')
		{
			$this->sub_asset_it_add($base);
			return ;
		}
		$sql = "SELECT * FROM asset_it WHERE aid =". $aid;
				
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}
		
		$sqltype = "select a.name as name from asset_it_type a where a.aitid = ".$rs->fields['aitid'];
		$type = $base -> dbQuery($sqltype);
		$typename = $type->fields['name'];
		
		$sqlloc = "select a.name as name from location a where a.lid = ".$rs->fields['lid'];
		$loc = $base -> dbQuery($sqlloc);
		$locname = $loc->fields['name'];
		
		$sqlcost = "select a.name as name from cost_center a where a.ccid = ".$rs->fields['ccid'];
		$cost = $base -> dbQuery($sqlcost);
		$costname = $cost ->fields['name'];
		
		if($rs->fields['is_pc'] == 't')
		{
			$ispc = 'True';
			$detailpc = '[<a href="?mod=masterdata_asset_it_view&cmd=asset_it_view_pc&aid='.$rs->fields['aid'].'&{MYSID}" onClick="NewWindow(this.href,\'editasetit\',\'1000\',\'500\',\'yes\');return false;" enable>'.$base->getLang('detail').'</a>]';
		}
		else
		{
			$ispc = 'False';
			$detailpc= '<FONT COLOR="#C0C0C0">['.$base->getLang('detail').']</FONT>';
		}
		
		$tpl->assign(array(
			'VNAME'			=> $rs->fields['name'],
			'VDESCRIPTION'			=> $rs->fields['description'],
			'VITEMCODE'			=> $rs->fields['item_code'],
			'VFIXEDASSETCODE'			=> $rs->fields['fixed_asset_code'],
			'VTYPE'			=> $typename,
			'VLOCATION'			=> $locname,
			'VRECEIVEDATE' =>$rs->fields['received_date'],
			'VNOTE' =>$rs->fields['note'],
			'UDETAIL' => $detailpc,
			'VISPC' => $ispc,
			'VCOSTCENTER' =>$costname,
			'COST_CENTER' => $base->getLang('Cost Center'),
			'NAME'			=> $base->getLang('Name'),
			'DESCRIPTION'			=>  $base->getLang('Keterangan'),
			'ITEM_CODE'			=> $base->getLang('Kode Barang'),
			'FIXED_ASSET_CODE'			=>  $base->getLang('Kode Fixed Asset'),
			'TYPE'			=>  $base->getLang('jenis'),
			'LOCATION'			=>  $base->getLang('lokasi'),
			'RECEIVED_DATE' => $base->getLang('Tanggal Terima'),
			'NOTE' =>  $base->getLang('note'),
			'DETAIL' =>  $base->getLang('Detail Komputer'),
			'IS_PC' =>  $base->getLang('Komputer'),
			'VAID' => $aid,
			'EDIT' => $base->getLang('Ubah'),
			'TITLE_DETAIL'=> $base->getLang('Deskripsi Utama'),
			'PC_DETAIL' => $base->getLang('Deskripsi PC'),
			'DATA_ASSET_IT' => $base->getLang('Detail Asset IT'),
			'Tutup' => $base->getLang('Tutup'),
			'MYSID' => MYSID,
			'SERIAL_NUMBER' => $base->getLang('Nomor Seri'),
			'MERK' => $base->getLang('Merk'),
			'VMERK' =>  $rs->fields['merk'],
			'VSERIALNUMBER' =>  $rs->fields['serial_number'],
			
			
		));
		$this->tpl = $tpl;
	}
	
	function sub_asset_it_view_pc($base)
	{
		$tpl = $base->_get_tpl('detail_system_change.html');
		$aid = $this->get_var('aid');
		
	 if($aid == '')
		{
			$this->sub_asset_it_add($base);
			return ;
		}
		$sql = "SELECT * FROM asset_it WHERE aid =". $aid;
				
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}
		
			
		$tpl->assign(array(
			'VNAME'			    => $rs->fields['name'],
			'VDESCRIPTION'		=> $rs->fields['description'],
			'VFIXEDASSETCODE'	=> $rs->fields['fixed_asset_code'],
			'VMOTHERBOARD' => $rs->fields['motherboard'],
			'VMEMORY' => $rs->fields['momory'],
			'VHARDISK' => $rs->fields['hardisk'],
			'VPROCESSOR' => $rs->fields['processor'],
			'VMONITOR' => $rs->fields['monitor'],
			'VKEYBOARD' => $rs->fields['keyboard'],
			'VMOUSE' => $rs->fields['mouse'],
			'VOPTICAL' => $rs->fields['optical_drive'],
			'VDISK' => $rs->fields['disk_drive'],
			'VIP' => $rs->fields['ip'],
			'VMACADDRESS' => $rs->fields['mac_address'],
			'IP' =>  $base->getLang('IP'),
			'DISK_DRIVE' =>  $base->getLang('Disket'),
			'OPTICAL_DRIVE' =>  $base->getLang('CD'),
			'MEMORY' =>  $base->getLang('Memori'),
			'HARDISK' =>  $base->getLang('Hardisk'),
			'PROCESSOR' =>  $base->getLang('Processor'),
			'MONITOR' =>  $base->getLang('Monitor'),
			'KEYBOARD' =>  $base->getLang('Keyboard'),
			'MOUSE' =>  $base->getLang('Mouse'),
			'NAME'			    => $base->getLang('Name'),
			'DESCRIPTION'		=>  $base->getLang('Keterangan'),
			'FIXED_ASSET_CODE'	=>  $base->getLang('Kode Fixed Asset'),
			'MOTHERBOARD' => $base->getLang('Motherboard'),
			'MAC_ADDRESS' =>  $base->getLang('MAC Address'),
			'TITLE_DETAIL'=> $base->getLang('Deskripsi Utama'),
			'PC_DETAIL' => $base->getLang('Deskripsi PC'),
			'DATA_ASSET_IT' => $base->getLang('Detail Asset IT'),
			'Tutup' => $base->getLang('Tutup'),
			
				));
		$this->tpl = $tpl;
	}
	
	function sub_search_complain($base)
	{
	   if (($pattern = $this->get_var('pattern', '')) !== '')
        // pattern send by opened window.
        {
           /* $patt_login = strtolower($pattern);
            $patt_name = ucwords($pattern);*/
            $sql = "select a.caiid,a.complain, a.finish_complain,a.is_cito,a.date_finish,get_name(a.complain_id) as username,a.create_date,a.date_complain,b.name,a.is_finish from complain_asset_it a,asset_it b where a.aid= b.aid and (b.name like '%".$pattern."%' or get_name(a.complain_id) like '%".$pattern."%') order by a.is_finish,a.date_complain"; 
            $this->_fill_list_complain($base, $sql);
            return;
        }
        else
        // pattern sent or empty.
        {
            // see if the window has opened a search window.
            if (($is_replace = $this->get_var('is_replace', 0)) == 1) {
                $this->sub_complain_list($base);
                return;
            }

            $tpl = &$base->_get_tpl('complain_search_form.html');
            $tpl->assign('MYSID', MYSID);
			$tpl->assign(array(
				'Cari'=>$base->getLang('Cari'),
				'Nama_Barang'=>$base->getLang('Nama Item'),
				'Tutup'=>$base->getLang('tutup'),
				));
            $this->tpl = &$tpl;
        }
	}
	
	function sub_search_asset_it($base)
	{
	   if (($pattern = $this->get_var('pattern', '')) !== '')
        {
           $sql = "select a.aid,a.name,a.description,a.item_code,a.is_fixed_asset,a.fixed_asset_code,a.received_date from asset_it a where a.name like '%". $pattern ."%' or  a.fixed_asset_code like '%".$pattern ."%' or  a.description like '%".$pattern ."%'";
		     $this->_fill_list_asset_management($base, $sql);
            return;
        }
        else
        // pattern sent or empty.
        {
            // see if the window has opened a search window.
            if (($is_replace = $this->get_var('is_replace', 0)) == 1) {
                $this->sub_asset_management($base);
                return;
            }

            $tpl = &$base->_get_tpl('asset_it_search_form.html');
            $tpl->assign('MYSID', MYSID);
			$tpl->assign(array(
				'Cari'=>$base->getLang('Cari'),
				'Nama_Barang'=>$base->getLang('Nama Item'),
				'Tutup'=>$base->getLang('tutup'),
				));
            $this->tpl = &$tpl;
        }
	}
	
	function sub_temp_movement_list($base)/*{{{*/
	{
		$order = $this->get_var('order');
		
		if($order == 'name')
		{
			$sort = 'order by a.name';	
		}
		else if($order == 'item')
		{
			$sort = 'order by a.item_code';	
		}
		else if($order == 'loc')
		{
			$sort = 'order by a.lid';	
		}
		else if($order == 'ccid')
		{
			$sort = 'order by a.ccid';	
		}
		else if($order == 'assetcode')
		{
			$sort = 'order by a.fixed_asset_code';	
		}
		else if($order == 'ploc')
		{
			$sort = 'order by c.recent_location';	
		}
		else if($order == 'nloc')
		{
			$sort = 'order by c.new_location';	
		}
		else if($order == 'date')
		{
			$sort = 'order by c.movement_date';	
		}
		else
		{
			$sort = 'order by c.movement_date';	
		}
		
       $sql = "SELECT a.name, a.item_code,a.fixed_asset_code,  b.name as location,b.floor as florlo, d.name as rlocation, d.floor as flrloc, e.name as newlocation, e.floor as flnloc,c.note,  c.movement_date, f.name as costcenter FROM  asset_it a  INNER JOIN location b ON (a.lid = b.lid)  INNER JOIN location_temporary_asset_it c ON (a.aid = c.aid)  INNER JOIN location d ON (c.recent_location = d.lid) INNER JOIN location e ON (c.new_location = e.lid)  INNER JOIN cost_center f on (a.ccid = f.ccid) $sort";
	   
	  // echo  $sql;
	   
	   $this->_fill_list_temp_movement($base, $sql);
	}
	
	function _fill_list_temp_movement(&$base, $sql) 
	{
		$tpl = $base->_get_tpl('movement_temp_asset_it_list.html');
		$tpl->defineDynamicBlock(array('row'));
			
			
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		
		$rc = $base->dbquery($sql);
		$count_row = $rc->RecordCount();
		
		$l= "";
		$links = $p->getlinks("all","on");
	
		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}
	
		if ($rs->EOF)
		{
		  $tpl->assign('row','');
		}
		  
		$tpl->assign(array(
			'TITLE'      => $base->getLang('List Of Temporary Movement of IT Asset'),
			'MYSID'=> MYSID,
		));
		$a = 1;
		while (!$rs->EOF)
		{
		
			$movementdate= split(' ',$rs->fields['movement_date']);
			
			$tpl->assignDynamic('row', array(
					'VID' => $a++,
					'VNAME'     => $rs->fields['name'],
					'VITEMCODE'      => ucwords($rs->fields['item_code']),
					'VFACODE'     => ucwords($rs->fields['fixed_asset_code']),
					'VLOCATION'     => $rs->fields['location'].' / '.$rs->fields['florlo'],
					'VCOSTCENTER'     => $rs->fields['costcenter'] ,
					'VPREVLOCATION'     => $rs->fields['rlocation'].' / '.$rs->fields['flrloc'],
					'VNEWLOCATION'     => $rs->fields['newlocation'].' / '.$rs->fields['flnloc'],
					'VMOVEMENTDATE'     => $movementdate[0],
					'VREASON' => $rs->fields['note'],
					'MYSID'=> MYSID,
				));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}
	
	
	function sub_temp_movement_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("movement_temp_asset_it.html");	
		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
	
		$reload = $this->get_var('reload');
		
		
		if($reload  == 'yes')
		{
		
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
			
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
			
			$sqllocation = "select a.name as name,a.lid as kode_new_loc from location a";
			$newlo = $base -> dbQuery($sqllocation);
			$newloc = $newlo -> getMenu2('kode_new_loc',$this ->get_var('kode_new_loc'),true,false,0,'class="textbox"');
			
			if($this->get_var('kode_type') != '' and $this->get_var('kode_loc') != '')
			{
				
				$sqlitem = "select a.name,a.aid from asset_it a where a.aitid = ".$this->get_var('kode_type')." and a.lid = ".$this->get_var('kode_loc') ;
				$it = $base -> dbQuery($sqlitem);
				
				$jumlah = $it->recordCount();
				
				if($jumlah > 0)
				{
					$item = $it-> getMenu2('aid',$this ->get_var('aid'),true,false,0,'class="textbox" onChange="_reload();"');
					$tpl->assign(array(
							'DISP' => '',
							'VITEM' => $item ,
					));
				}
				else
				{
					echo "<script language='javascript'>alert('".$base->getLang('Tidak Ada Item untuk Type dan Lokasi ini')."');</script>";
					
					$tpl->assign(array(
							'DISP' => 'none',
					));
					
				}
			}
			else
			{
				$tpl->assign(array(
							'DISP' => 'none',
					));
			}
			
		
			if($this->get_var('aid') != '')
			{
			
					$sqlploca = "select b.name,b.lid from location_temporary_asset_it a,location b where a.aid = ".$this->get_var('aid')." and a.new_location = b.lid order by a.movement_date desc" ;
					$rloc = $base -> dbQuery($sqlploca);
					
					
					$jumlah = $rloc->recordCount();
					//echo $sqlploca.'/'.$jumlah;
					if($jumlah >0)
					{
						$plocation = $rloc->fields['name'];
						$plocationid = $rloc->fields['lid'];
					}
					else
					{
						$sqlloca = "select a.name,a.lid,a.floor from location a  where a.lid = ".$this->get_var('kode_loc');
						$loca = $base -> dbQuery($sqlloca);
					
						$plocation	= $loca->fields['name'].' / '.$loca->fields['floor']; 
						$plocationid = $loca->fields['lid'];
					}
					
					$detail = '[<a href="?mod=masterdata_asset_it_view&cmd=asset_it_view&aid='.$this->get_var('aid').'&{MYSID}" onClick="NewWindow(this.href,\'editasetit\',\'1000\',\'500\',\'yes\');return false;" enable>'.$base->getLang('detail').'</a>]';
					
					$tpl->assign(array(
						'DISPP' 			=> '',
						'VPRESENTLOCATION' 	=> $plocation,
						'VRLID' 			=> $plocationid,
					));
						
			}
			else
			{
					$detail= '<FONT COLOR="#C0C0C0">['.$base->getLang('detail').']</FONT>';
					$tpl->assign(array(
						'DISPP' => 'none',
						'VPRESENTLOCATION' 	=> '',
					));
			}
			$tpl->assign(array(
					'VTYPE' => $type,
					'VLOCATION' => $loc,
					'VDETAIL' => $detail ,
					'VNEWLOCATION'		=> $newloc,
			));
			
		}
		else
		{
				
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
				
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
			
			$sqllocation = "select a.name as name,a.lid as kode_new_loc from location a";
			$newlo = $base -> dbQuery($sqllocation);
			$newloc = $newlo -> getMenu2('kode_new_loc',$this ->get_var('kode_new_loc'),true,false,0,'class="textbox"');
			 $tpl->assign(array(
						'VLOCATION' 		=> $loc,
						'VTYPE' 			=> $type,
						'VITEM' 			=> $item ,
						'VUSERCOMPLAIN' 	=> $user,
						'cdatemovement' 	=> $this ->P['datemovement'],
						'VMOVENOTE' 		=> $this ->P['MOVENOTE'],
						'VDATEINPUT' 		=> $date,
						'VNEWLOCATION'		=> $newloc,
						'DISP' 				=> 'none',
						'DISPP' 				=> 'none',
						'HREF' 				=> '',
						'CLICK' 			=> '',
						
			));
		}
		 $tpl->assign(array(
				'TITLE' 			=>  $base->getLang('Add Movement Temporary'),
				'cdatemovement' 	=> $this ->P['datemovement'],
				'VMOVENOTE' 		=> $this ->P['MOVENOTE'],
				'VDATEINPUT' 		=> $date,
				'VUSERINPUT' 		=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
				'USERINPUT'			=> $base->getLang('User Input'),
				'DATETIMEINPUT'		=> $base->getLang('Tanggal dan Waktu Input'),
				'DATEMOVEMENT'		=> $base->getLang('Tanggal Pemindahan'),
				'PRESENT_LOCATION' 	=> $base->getLang('Lokasi Saat Ini'),
				'NEW_LOCATION' 		=> $base->getLang('Lokasi Baru'),
				'LOCATION' 			=> $base->getLang('Lokasi'),
				'TYPE'				=> $base->getLang('Tipe'),
				'ITEM' 				=> $base->getLang('Item'),
				'SUBMIT' 			=> $base->getLang('Simpan'),
				'CANCEL' 			=> $base->getLang('Batal'),
				'MOVE_NOTE'  		=> $base->getLang('Note'),
				'UCHECKASSET' 		=> '[<a onClick="_reload();">'.$base->getLang('Check Asset').'</a>]',
				'MYSID'				=> MYSID,
		));
	
		if ($this->page_msg != ""){
			$tpl->assign('ERRORMSG', $this->page_msg);
			die("<script language>alert('".$base->db->errormsg()."');</script>");
		}
		else{
			$tpl->assign('ERRORMSG', '');
		}		
	
	
		$this->tpl = $tpl;
	}
	
	
	function sub_temp_movement_add_acc($base)
	{
		$aid = $this->get_var('aid');
		$created_id =  $_SESSION['userdata']->login_id;
		$plocationid=  $this->P['rlid'];
		
		$rec["aid"]				= $aid;
		$rec["recent_location"]	= $plocationid;
		$rec["new_location"]	= $this->P['kode_new_loc'];
		$rec["note"]			= $this->P['MOVENOTE'];
		$rec["movement_date"]	= $this->P['datemovement'];
		$rec["create_id"]		= $created_id;
		$rec["update_id"]		= $created_id;
		
		$sql = "SELECT * FROM location_temporary_asset_it WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$newsql = $base->db->GetInsertSQL($rs, $rec);
		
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
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin_movement&cmd=temp_movement_list&{MYSID}');window.close();;</script>");
		  }
    $this->tpl = $tpl;
	}
	
	function sub_permanent_movement_list($base)/*{{{*/
	{
		$order = $this->get_var('order');
	
		if($order == 'name')
		{
			$sort = 'order by b.name';	
		}
		else if($order == 'assetcode')
		{
			$sort = 'order by a.recent_fixed_asset_code';	
		}
		else if($order == 'nassetcode')
		{
			$sort = 'order by a.new_fixed_asset_code';	
		}
		else if($order == 'loc')
		{
			$sort = 'order by a.recent_location';	
		}
		else if($order == 'ccid')
		{
			$sort = 'order by a.recent_costcenter';	
		}
		else if($order == 'date')
		{
			$sort = 'order by a.movement_date';	
		}
		else
		{
			$sort = 'order by a.movement_date';	
		}
		
	  	$sql = "SELECT a.fmaiid,a.recent_fixed_asset_code as rfacoded ,  a.new_fixed_asset_code as nfacoded,  b.name as asetname , c.floor as rfloorloc, c.name as rnameloc , d.name as costcenter,a.note,  a.movement_date  FROM  fixed_movement_asset_it a,asset_it b,location c,cost_center d  where a.aid = b.aid and a.recent_location = c.lid and a.recent_costcenter = d.ccid $sort";
	   
	  // echo  $sql;
	   
	   $this->_fill_list_fixed_movement($base, $sql);
	}
	
	function _fill_list_fixed_movement(&$base, $sql) 
	{
		$tpl = $base->_get_tpl('fixed_moved_asset_it_list.html');
		$tpl->defineDynamicBlock(array('row'));
			
			
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		
		$rc = $base->dbquery($sql);
		$count_row = $rc->RecordCount();
		
		$l= "";
		$links = $p->getlinks("all","on");
	
		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}
	
		if ($rs->EOF)
		{
		  $tpl->assign('row','');
		}
		  
		$tpl->assign(array(
			'TITLE'      => $base->getLang('List Of Fixed Movement of IT Asset'),
			'MYSID'=> MYSID,
		));
		$a = 1;
		while (!$rs->EOF)
		{
		
			$movementdate= split(' ',$rs->fields['movement_date']);
			
			$detail = '<a href="?mod=masterdata_admin_popup&cmd=fixed_movement_view&fmaiid='.$rs->fields['fmaiid'].'&{MYSID}" onClick="NewWindow(this.href,\'deatilmovement\',\'500\',\'400\',\'yes\');return false;" enable>'.$rs->fields['asetname'].'</a>';
			
			$tpl->assignDynamic('row', array(
					'VID' 			=> $a++,
					'VNAME'     	=> $detail,
					'VFACODE'     	=> ucwords($rs->fields['rfacoded']),
					'VLOCATION'     => $rs->fields['rnameloc'].' / '.$rs->fields['rfloorloc'],
					'VCOSTCENTER'   => $rs->fields['costcenter'] ,
					'VNEWFACODE'    => $rs->fields['nfacoded'],
					'VMOVEMENTDATE' => $movementdate[0],
					'VREASON' 		=> $rs->fields['note'],
					'MYSID'			=> MYSID,
				));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}
	
	
	function sub_fixed_movement_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("fixed_movement_asset_it.html");	
		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
	
		$reload = $this->get_var('reload');
		
		
		if($reload  == 'yes')
		{
		
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
			
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
			
			$sqllocation = "select a.name as name,a.lid as kode_new_loc from location a";
			$newlo = $base -> dbQuery($sqllocation);
			$newloc = $newlo -> getMenu2('kode_new_loc',$this ->get_var('kode_new_loc'),true,false,0,'class="textbox"');
			
				
			$sqlcost = "select a.name as name,a.ccid as kode_cost from cost_center a";
			$newcc = $base -> dbQuery($sqlcost);
			$newcost = $newcc-> getMenu2('kode_cost',$this ->get_var('kode_cost'),true,false,0,'class="textbox"');
			
			
			if($this->get_var('kode_type') != '' and $this->get_var('kode_loc') != '')
			{
				
				$sqlitem = "select a.name,a.aid from asset_it a where a.aitid = ".$this->get_var('kode_type')." and a.lid = ".$this->get_var('kode_loc') ;
				$it = $base -> dbQuery($sqlitem);
				
				$jumlah = $it->recordCount();
				
				if($jumlah > 0)
				{
					$item = $it-> getMenu2('aid',$this ->get_var('aid'),true,false,0,'class="textbox" onChange="_reload();"');
					$tpl->assign(array(
							'DISP' => '',
							'VITEM' => $item ,
					));
				}
				else
				{
					echo "<script language='javascript'>alert('".$base->getLang('Tidak Ada Item untuk Type dan Lokasi ini')."');</script>";
					
					$tpl->assign(array(
							'DISP' => 'none',
					));
					
				}
			}
			else
			{
				$tpl->assign(array(
							'DISP' => 'none',
					));
			}
			
		
			if($this->get_var('aid') != '')
			{
			
					$sqlploca = "select b.name,b.lid from location_temporary_asset_it a,location b where a.aid = ".$this->get_var('aid')." and a.new_location = b.lid order by a.movement_date desc" ;
					$rloc = $base -> dbQuery($sqlploca);
					
					
					$jumlah = $rloc->recordCount();
					//echo $sqlploca.'/'.$jumlah;
					if($jumlah >0)
					{
						$plocation = $rloc->fields['name'];
						$plocationid = $rloc->fields['lid'];
					}
					else
					{
						$sqlloca = "select a.name,a.lid,a.floor from location a  where a.lid = ".$this->get_var('kode_loc');
						$loca = $base -> dbQuery($sqlloca);
					
						$plocation	= $loca->fields['name'].' / '.$loca->fields['floor']; 
						$plocationid = $loca->fields['lid'];
					}
					
					$detail = '[<a href="?mod=masterdata_asset_it_view&cmd=asset_it_view&aid='.$this->get_var('aid').'&{MYSID}" onClick="NewWindow(this.href,\'editasetit\',\'1000\',\'500\',\'yes\');return false;" enable>'.$base->getLang('detail').'</a>]';
					
					
					$sqlfacode = "select a.fixed_asset_code from asset_it a where a.aid = ".$this->get_var('aid');
					$fa = $base -> dbQuery($sqlfacode);
					$facode = $fa ->fields['fixed_asset_code'];
					
					$tpl->assign(array(
						'DISPP' 					=> '',
						'VPRESENTLOCATION' 			=> $plocation,
						'VRLID' 					=> $plocationid,
						'VPRESENTFIXEEDASSETCODE'	=> $facode,
						
					));
						
			}
			else
			{
					$detail= '<FONT COLOR="#C0C0C0">['.$base->getLang('detail').']</FONT>';
					$tpl->assign(array(
						'DISPP' => 'none',
						'VPRESENTLOCATION' 	=> '',
						'VPRESENTFIXEEDASSETCODE'	=> '',
					));
			}
			$tpl->assign(array(
					'VTYPE' => $type,
					'VLOCATION' => $loc,
					'VDETAIL' => $detail ,
					'VNEWLOCATION'		=> $newloc,
					'VNEWCOSTCENTER'	=> $newcost,
					'VAID' =>  $this->get_var('aid'),
			));
			
		}
		else
		{
				
			$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
			$lo = $base -> dbQuery($sqllocation);
			$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
				
			$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
			$ty = $base -> dbQuery($sqltype);
			$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
			
			$sqllocation = "select a.name as name,a.lid as kode_new_loc from location a";
			$newlo = $base -> dbQuery($sqllocation);
			$newloc = $newlo -> getMenu2('kode_new_loc',$this ->get_var('kode_new_loc'),true,false,0,'class="textbox"');
			
			$sqlcost = "select a.name as name,a.ccid as kode_cost from cost_center a";
			$newcc = $base -> dbQuery($sqlcost);
			$newcost = $newcc-> getMenu2('kode_cost',$this ->get_var('kode_cost'),true,false,0,'class="textbox"');
			
			$tpl->assign(array(
						'VLOCATION' 		=> $loc,
						'VTYPE' 			=> $type,
						'VITEM' 			=> $item ,
						'VUSERCOMPLAIN' 	=> $user,
						'cdatemovement' 	=> $this ->P['datemovement'],
						'VMOVENOTE' 		=> $this ->P['MOVENOTE'],
						'VDATEINPUT' 		=> $date,
						'VNEWLOCATION'		=> $newloc,
						'DISP' 				=> 'none',
						'DISPP' 				=> 'none',
						'HREF' 				=> '',
						'CLICK' 			=> '',
						'VNEWCOSTCENTER'	=> $newcost,

						
			));
		}
		 $tpl->assign(array(
				'TITLE' 			=>  $base->getLang('Add Fixed Movement'),
				'cdatemovement' 	=> $this ->P['datemovement'],
				'VMOVENOTE' 		=> $this ->P['MOVENOTE'],
				'VDATEINPUT' 		=> $date,
				'VUSERINPUT' 		=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
				'USERINPUT'			=> $base->getLang('User Input'),
				'DATETIMEINPUT'		=> $base->getLang('Tanggal dan Waktu Input'),
				'DATEMOVEMENT'		=> $base->getLang('Tanggal Pemindahan'),
				'PRESENT_LOCATION' 	=> $base->getLang('Lokasi Saat Ini'),
				'NEW_LOCATION' 		=> $base->getLang('Lokasi Baru'),
				'LOCATION' 			=> $base->getLang('Lokasi'),
				'TYPE'				=> $base->getLang('Tipe'),
				'ITEM' 				=> $base->getLang('Item'),
				'SUBMIT' 			=> $base->getLang('Simpan'),
				'CANCEL' 			=> $base->getLang('Batal'),
				'MOVE_NOTE'  		=> $base->getLang('Note'),
				'UCHECKASSET' 		=> '[<a onClick="_reload();">'.$base->getLang('Check Asset').'</a>]',
				'PRESENT_FIXEEDASSETCODE'  => $base->getLang('Kode Fixed Asset'),
				'NEW_COSTCENTER' 	=> $base->getLang('Cost Center Baru'),
				'MYSID'				=> MYSID,
		));
	
		if ($this->page_msg != ""){
			$tpl->assign('ERRORMSG', $this->page_msg);
			die("<script language>alert('".$base->db->errormsg()."');</script>");
		}
		else{
			$tpl->assign('ERRORMSG', '');
		}		
	
	
		$this->tpl = $tpl;
	}
	
	
	function sub_fixed_movement_add_acc($base)
	{
		$aid = $this->P['aid'];
		$created_id =  $_SESSION['userdata']->login_id;
		$plocationid=  $this->P['kode_loc'];
		$pfa	=  $this->P['VPRESENTFIXEEDASSETCODE'];
		$pfasplit =split('/',$pfa);
		
		$sqlaset = "select a.ccid, a.lid, a.fixed_asset_code from asset_it a where a.aid = ".$aid;
		$aset = $base -> dbQuery($sqlaset);
		$ccaset = $aset ->fields['ccid'];
		$locaset = $aset ->fields['lid'];
		$pfa	= $aset ->fields['fixed_asset_code'];
		$pfasplit =split('/',$pfa);
			
		if($this->P['kode_cost'] != '')
		{
			$sqlcost = "select a.asset_code from cost_center a where a.ccid = ".$this->P['kode_cost'];
			$cc = $base -> dbQuery($sqlcost);
			$cost = $cc ->fields['asset_code'];
			$costid = $this->P['kode_cost'];
		}
		else
		{
			$cost = $pfasplit[3];
			$costid = $ccaset;
		}
		
		if($this->P['kode_new_loc'] != '')
		{
			$sqlloc = "select a.asset_code from location a where a.lid = ".$this->P['kode_new_loc'];
			$loc = $base -> dbQuery($sqlloc);
			$location = $loc ->fields['asset_code'];
			$locid = $this->P['kode_new_loc'];
		}
		else
		{
			$location =$pfasplit[1];
			$locid = $locaset ;
		}
		
		$nfacode = "BAT/".$location."/".$pfasplit[2]."/".$cost . "/".$pfasplit[4];
		
		$rec["aid"]				= $aid;
		$rec["recent_location"]	= $plocationid;
		$rec["new_location"]	= $locid;
		$rec["recent_costcenter"]	= $ccaset;
		$rec["new_costcenter"]	= $costid;
		$rec["recent_fixed_asset_code"]	= $pfa;
		$rec["new_fixed_asset_code"]	= $nfacode;
		$rec["note"]			= $this->P['MOVENOTE'];
		$rec["movement_date"]	= $this->P['datemovement'];
		$rec["create_id"]		= $created_id;
		$rec["update_id"]		= $created_id;
		
		$sql = "SELECT * FROM fixed_movement_asset_it WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$newsql = $base->db->GetInsertSQL($rs, $rec);
		
		$base->db->beginTrans();
		$add = $base->dbquery($newsql);
		
		
		//Update Tabel Asset_it
		$reca["lid" ] = $locid;
		$reca["update_date" ] = date("d-m-Y  H:i:s",time());
		$reca["fixed_asset_code" ] = $nfacode;
		$reca["ccid" ] = $costid;
		
		$sql = "SELECT * FROM asset_it WHERE aid =". $aid;
			
		$rs2 = $base->db->Execute($sql);
		$newsql2 = $base->db->GetUpdateSQL($rs2, $reca);
		$rs = $base->dbquery($newsql2);
			
	
		if ($rs )
		{
			$base->db->commitTrans();
		}
		else
		{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
		}
		
		$base->kcfg['soft_error'] = true;
		/*$rs = $base->Execute($newsql);
		$rsaset = $base->dbquery($newsqlaset);*/
		$base->kcfg['soft_error'] = false;
	
			//if error ...
			if ($rs == FALSE){
				die("<script language>alert('".$base->db->errormsg()."');</script>");
				return;
			}
		  else
		  {
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')." with new code $nfacode');window.location.replace('?mod=masterdata_admin_movement&cmd=permanent_movement_list&{MYSID}');</script>");
		  }
    $this->tpl = $tpl;
	}
	
	
	function sub_fixed_movement_view($base)/*{{{*/
	{
	
		$tpl = $base->_get_tpl('fixed_movement_asset_it_view.html');
		$fmaiid = $this->get_var('fmaiid');
		
	 	if($fmaiid == '')
		{
			$this->fixed_movement_add($base);
			return ;
		}
		$sql = "SELECT a.movement_date,a.note,a.recent_fixed_asset_code,a.new_fixed_asset_code,b.name,b.serial_number,b.item_code,c.name as rloc,c.floor as rlocflor, d.name as nloc,d.floor as nlocflor,e.name as runit,f.name as nunit FROM fixed_movement_asset_it a,asset_it b,location c,location d,cost_center e, cost_center f WHERE a.aid = b.aid and a.recent_location = c.lid and a.recent_location = d.lid and a.recent_costcenter = e.ccid and a.new_costcenter = f.ccid and a.fmaiid =". $fmaiid;
				
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}
		
		
		$date = split(' ',$rs->fields['movement_date']);
		$tpl->assign(array(
			'VNAME'			    => $rs->fields['name'],
			'VNOTE'		=> $rs->fields['note'],
			'VITEMCODE'	=> $rs->fields['item_code'],
			'VSERIALNUMBER' => $rs->fields['serial_number'],
			'VOLDFIXEDASSETCODE' => $rs->fields['recent_fixed_asset_code'],
			'VNEWFIXEDASSETCODE' => $rs->fields['new_fixed_asset_code'],
			'VOLDLOCATION' => $rs->fields['rloc'].' / '. $rs->fields['rlocflor'],
			'VNEWLOCATION' => $rs->fields['nloc'].' / '. $rs->fields['nlocflor'],
			'VOLDCOSTCENTER' => $rs->fields['runit'],
			'VNEWCOSTCENTER' => $rs->fields['nunit'],
			'VMOVEMENTDATE' => $date[0],
			'NAME' =>  $base->getLang('Name'),
			'NOTE' =>  $base->getLang('Keterangan'),
			'ITEM_CODE' =>  $base->getLang('Kode Barang'),
			'SERIAL_NUMBER' =>  $base->getLang('Nomor Seri'),
			'OLD_FIXED_ASSET_CODE' =>  $base->getLang('Kode Fixed Asset Awal'),
			'NEW_FIXED_ASSET_CODE' =>  $base->getLang('Kode Fixed Asset Baru'),
			'OLDLOCATION' =>  $base->getLang('Lokasi Awal'),
			'NEWLOCATION' =>  $base->getLang('Lokasi Baru'),
			'OLDCOSTCENTER' =>  $base->getLang('Unit Awal'),
			'NEWCOSTCENTER'			    => $base->getLang('Unit Baru'),
			'MOVEMENTDATE'		=>  $base->getLang('Tanggal Pemindahan'),
			'DETAIL_PERMANENT_MOVEMENT_ASSET_IT' => $base->getLang('Detail Permanent Movement Asset IT'),
			'Tutup' => $base->getLang('Tutup'),
			
				));
		$this->tpl = $tpl;
	}
	
	
	
	function sub_list_temp_it($base)/*{{{*/
	{
		
		$sql = 'select *,b.name_real,c.name as loc,c.floor as floor,d.name as type from temp_it a,person b, location c, asset_it_type d  where   a.is_del = \'f\' and  a.frompid = b.pid and a.lid = c.lid and a.aitid = d. aitid and (a.is_verify = \'f\' or (a.tiid not in (select tiid from complain_asset_it where tiid is not null) and  a.tiid not in (select tiid from system_change where tiid is not null))) order by a.datetimecomplain desc';
		$this->_fill_list_temp_it($base, $sql);
	}
	function _fill_list_temp_it(&$base, $sql) 
	{
      	$tpl = $base->_get_tpl('temp_it_list.html');
      	$tpl->defineDynamicBlock(array('row'));
        
      	$rss= $base->db->Execute($sql);
	  	$count_row= $rss->RecordCount();
	
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
      
        $tpl->assign(array(
            'TITLE'      => $base->getLang('List Temp IT'),
            'MYSID'=> MYSID,
         ));
	$a = 1;
	 while (!$rs->EOF)
		{
		
			$sqlcomplain = "select count(caiid) from complain_asset_it where tiid = '" . $rs->fields['tiid'] .'';
			$complain = $base->db->Execute($sqlcomplain);
			
			$sqlsystem = "select count(scid) from complain_asset_it where tiid = '" . $rs->fields['tiid'] .'';
			$system = $base->db->Execute($sqlsystem);
		
			$date = split(' ',$rs->fields['datetimecomplain']);
			if($rs->fields['is_cito'] == 't')
			{
				$cito = 'True';
			}
			else
			{
				$cito = 'False';
			}
			
			if($rs->fields['is_verify'] == 'f' and ($complain  == 0 or $sqlsystem == 0))
			{
				//$verify = '[<a href="?mod=masterdata_admin&cmd=verify_temp&tiid='.$rs->fields['tiid'].'&{MYSID}" >Verify</a>]';
				$verify = '[<a href="?mod=masterdata_admin&cmd=verify_temp&pilih=true&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'verify\',\'500\',\'500\',\'no\');return false;">Verify</a>]';
			
			}
			else
			{
				$verify = '[Verify]';
			}
			
			if($rs->fields['is_read'] == 'f')
			{
				$read = '[<a href="?mod=masterdata_admin_popup&cmd=read_temp&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'500\',\'no\');return false;">Read</a>]';
			}
			else
			{
				$read = '[Read]';
			}
			
			if($rs->fields['is_confirm'] == 'f')
			{
				$confirm = '[<a href="?mod=masterdata_admin_popup&cmd=confirm_temp&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'300\',\'no\');return false;">Confirm</a>]';
			}
			else
			{
				$confirm = '[Confirm]';
			}
			
			$disable = '[<a href="?mod=masterdata_admin_popup&cmd=read_temp&tiid='.$rs->fields['tiid'].'&disable=true&{MYSID}" onClick="NewWindow(this.href,\'Disable\',\'500\',\'300\',\'no\');return false;">Disable</a>]';
			
					
         	$tpl->assignDynamic('row', array(
		 		'VNO'		=> $a++,
				'VNAMA'		=> $rs->fields['name_real'],
				'VLOC'		=> $rs->fields['loc'].' / ' .$rs->fields['floor'],
				'VTYPE'		=> $rs->fields['type'],
				'VCOMPLAIN'	=> $rs->fields['complain'],
				'VCITO'		=> $cito,
				'VDATE'		=> $date[0],
				'UVER'		=> $verify,
				'UREAD'		=> $read,
				'UCONFRM' 	=> $confirm,
				'UDISABLE' 	=> $disable,
                'MYSID'=> MYSID,
            ));
			
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		
		$tpl->assign(array(	
				'User'		=>	$base->getlang('Nama Asli'),
				'Lokasi'	=>  $base->getLang('lokasi'),
				'Fungsi'	=>  $base->getLang('fungsi'),
				'Type' 		=> 	$base->getLang('Tipe'),
			));

		


        $this->tpl = $tpl;
    }
	
	function sub_read_temp($base)/*{{{*/
	{
		$tpl 		= $base->_get_tpl('read_user_complain_it.html');
		$tiid 	= $this->get_var('tiid');
		$disable  = $this->get_var('disable');
		$tpl->defineDynamicBlock(array('row'));
		$loginid = $_SESSION['userdata']->pid;
		$savedel 	= $this->get_var('savedel');
		
		
		if($disable == 'true') // disable
		{
			if($savedel == 'true')
			{
				$sql = "update temp_it set is_del = 'true',del_reason = '$delreason'  WHERE tiid = $tiid ";
				$base->dbquery($sql);
				
				die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();window.opener.location.replace('?mod=masterdata_admin&cmd=list_temp_it&{MYSID}');;</script>");
			}
			else
			{
				$tpl 		= $base->_get_tpl('del_temp.html');
				
				$tpl->assign(array(
							'VTIID' => $tiid,
							'vreason' => '',
							'SUBMIT' 	=>  $base->getLang('Simpan'),
							'Tutup' 	=>  $base->getLang('Tutup'),
				));
				$this->tpl = $tpl;
			}
		}
		else
		{
			//set is_read = true and userread and dateread 
			$sql = "update temp_it set is_read = 'true',readid = $loginid , read_time = now()   WHERE tiid = $tiid ";
			$base->dbquery($sql);
			
			$sqltempit = "select * from temp_it where tiid = " . $tiid;
			$tempit = $base->db->Execute($sqltempit);
			
			$rd = $base->dbQuery("select name_real   from person  where pid = ".$tempit->fields['frompid']);
			$user =  $rd->fields['name_real'] ;
			
			$sqllocation = "select name,floor  from location   where lid = ". $tempit->fields['lid'];
			$lo = $base -> dbQuery($sqllocation);
			$loc =  $lo->fields['name'] . ' / ' .  $lo->fields['floor'];
			
			$sqltype = "select  name    from asset_it_type where aitid = ". $tempit->fields['aitid'];
			$ty = $base -> dbQuery($sqltype);
			$type =  $ty->fields['name'] ;
			
			$datetime = split(' ',$tempit->fields['datetimecomplain']);
			$date = $datetime[0];
			$time = $datetime[1];			
			
			$tpl->assign(array(
					'VLOCATION' => $loc,
					'VTYPE' => $type,
					'VITEM' => $item ,
					'VDATEREAD' => date("d-m-Y  H:i:s"),
					'VUSERCOMPLAIN' => $user,
					'VTIMECOMPLAIN' => $time,
					'VDATECOMPLAIN' => $date,
					'VCOMPLAINNOTE' => $tempit->fields['complain'],
					'VDATEINPUT' => $date,
					'VCOMPLAINTYPE' => $complaintype,
					'TITLE' 	=>  $base->getLang('Read Complain'),
					'yes_checked' => ($this->P['confirm']=='true') ? 'checked':'',
					'no_checked' => ($this->P['confirm']=='false') ? 'checked':'',
					'YA' => $base->getLang('Ya'),
					'TIDAK' => $base->getLang('No'),
					'USERINPUT'=> $base->getLang('User Input'),
					'DATETIMEINPUT'=> $base->getLang('Tanggal dan Waktu Input'),
					'DATECOMPLAIN'	=> $base->getLang('Tanggal Complain'),
					'TIMECOMPLAIN' 	=> $base->getLang('Jam Complain'),
					'USERCOMPLAIN' 	=> $base->getLang('User Complain'),
					'COMPLAIN' 	=> $base->getLang('Complain'),
					'LOCATION' 	=> $base->getLang('Lokasi'),
					'TYPE'	=> $base->getLang('Tipe'),
					'SUBMIT' => $base->getLang('Simpan'),
					'CANCEL'  => $base->getLang('Batal'),
					'CONFIRM' => $base->getLang('Confirm'),
					'USERREAD' => $base->getLang('User Pembaca'),
					'DATETIMEREAD' => $base->getLang('Tanggal Dibaca'),
					'VUSERREAD' =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a WHERE a.pid= $loginid ")),
					'VTIID' => $tiid,
			));
			if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   		$this->tpl = $tpl;
		}
	}	
	
	function sub_read_temp_save($base)
	{
		$tiid = $this->get_var('tiid');
		$loginid = $_SESSION['userdata']->pid;
		
		if($this->P['confirm'] == 'true' )
		{
			$rec["is_confirm"]		= 'true';
			$rec["confirmid"]		= $loginid;
			$rec["confirmdate"]		= date("d-m-Y  H:i:s");
			$sql = "SELECT * FROM temp_it WHERE tiid = $tiid";
		
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $rec);
			//break;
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
				//break;
				die("<script language>alert('".$base->db->errormsg()."');</script>");
				return;
				
			}
			else
			{
				//die();
				//break;
				die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();window.opener.location.replace('?mod=masterdata_admin&cmd=list_temp_it&{MYSID}');;</script>");
			}
			$this->tpl = $tpl;
		}
		else
		{
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();window.opener.location.replace('?mod=masterdata_admin&cmd=list_temp_it&{MYSID}');;</script>");
		}
	}
	
	function sub_confirm_temp($base)/*{{{*/
	{
		$tpl 		= $base->_get_tpl('confirm_user_complain_it.html');
		$tiid 	= $this->get_var('tiid');
		$tpl->defineDynamicBlock(array('row'));
		
		
		
		$sqltempit = "select * from temp_it where tiid = " . $tiid;
		$tempit = $base->db->Execute($sqltempit);
		
		if($tempit->fields['is_read'] == 'f')
		{
			//set is_read = true and userread and dateread 
			$sql = "update temp_it set is_read = 'true',readid = $loginid , read_time = now()   WHERE tiid = $tiid ";
			$base->dbquery($sql);
		}
		
		$tpl->assign(array(
				'VDATEREAD' => date("d-m-Y  H:i:s",$tempit->fields['datetimecomplain']),
				'VUSERREAD' =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $tempit->fields['readid'])),
				'VCOMPLAINNOTE' => $tempit->fields['complain'],
				'TITLE' 	=>  $base->getLang('Confirm Complain'),
				'DATETIMEREAD'=> $base->getLang('Tanggal dan Waktu Baca'),
				'USERREAD'=> $base->getLang('User Baca'),
				'COMPLAIN'	=> $base->getLang('Complain'),
				'VTIID' => $tiid,
		));
		if ($this->page_msg != ""){
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else{
			$tpl->assign('ERRORMSG', '');
		}		
		$this->tpl = $tpl;
			
	}	
	
	function sub_confirm_temp_save($base)
	{
		$tiid = $this->get_var('tiid');
		$loginid = $_SESSION['userdata']->pid;
		
			
	  	$rec["is_confirm"]		= 'true';
		$rec["confirmid"]		= $loginid;
		$rec["confirmdate"]		= date("d-m-Y  H:i:s");
		
		$sql = "SELECT * FROM temp_it WHERE tiid = $tiid";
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
			die("<script language>alert('".$base->db->errormsg()."');</script>");
			return;
		}
		else
		{
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();window.opener.location.replace('?mod=masterdata_admin&cmd=list_temp_it&{MYSID}');;</script>");
		}
    	$this->tpl = $tpl;
	}
	
	
	function sub_verify_temp($base)/*{{{*/
	{
		$loginid = $_SESSION['userdata']->pid;
		$date = date("d-m-Y  H:i:s");
		$tiid = $this->get_var('tiid');
		$pilih = $this->get_var('pilih');
		$type_temp = $this->get_var('type_temp');
		$save = $this->get_var('save');
		
		if($pilih == 'true')
		{
			if($save == 'true')
			{
				$sql = "update temp_it set type_complain = '$type_temp' WHERE tiid = $tiid ";
				$base->dbquery($sql);
				
				die("<script language>window.close();window.opener.location.replace('?mod=masterdata_admin&cmd=verify_temp&type_temp={$type_temp}&tiid={$tiid}');;</script>");
			}
			else
			{
				$tpl = $base->_get_tpl('ver_temp_it.html');
				$tpl->assign(array(
								'SUBMIT' 	=>  $base->getLang('Simpan'),
								'Tutup' 	=>  $base->getLang('Tutup'),
								'vtiid'		=>  $tiid ,
				));
			}
		}
		else
		{
			$sql = "update temp_it set is_verify = 'true',verifyid = $loginid , verifydate = now()   WHERE tiid = $tiid ";
			$base->dbquery($sql);
				
			$sqltempit = "select * from temp_it where tiid = " . $tiid;
			$tempit = $base->db->Execute($sqltempit);
				 
			if($tempit->fields['is_read'] == 'f')
			{
				//set is_read = true and userread and dateread 
				$sql = "update temp_it set is_read = 'true',readid = $loginid , read_time = now()   WHERE tiid = $tiid ";
				$base->dbquery($sql);
			}
			if($tempit->fields['is_confirm'] == 'f')
			{
				$sql = "update temp_it set is_confirm = 'true',confirmid = $loginid , confirmdate = now()   WHERE tiid = $tiid ";
				$base->dbquery($sql);
			}
			
			if($type_temp == '1')
			{
				$tpl = $base->_get_tpl('add_complain.html');
				$sqlcomplain = "select count(caiid) from complain_asset_it where tiid = '" . $tiid .'';
				$complain = $base->db->Execute($sqlcomplain);
				
				if($complain > 1)
				{
					die("<script language>alert('".$base->getLang('Plese Use Complain List Asset')."') ;window.location.replace('?mod=masterdata_admin&cmd=complain_list&{MYSID}');;</script>");
				}
				else
				{
					$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid");
					$user = $rd->getMenu2('iduser', $this->get_var('iduser',$tempit->fields['frompid']), true, false, 1, 'class="textbox"');
						
					$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
					$lo = $base -> dbQuery($sqllocation);
					$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc',$tempit->fields['lid']),true,false,0,'class="textbox"');
						
					$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
					$ty = $base -> dbQuery($sqltype);
					$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type',$tempit->fields['aitid']),true,false,0,'class="textbox"');
						
					$sqlcomplaintype = "select a.name as name,a.catid as kode_complain_type from complain_type a";
					$cty = $base -> dbQuery($sqlcomplaintype);
					$complaintype = $cty-> getMenu2('kode_complain_type',$this ->get_var('kode_complain_type'),true,false,0,'class="textbox"');
					
					if ($finish != 'true')
					{
						$display = 'none';
					}
					else
					{
						$display = '';
					}
						
					$datetime = split(" ",$tempit->fields['datetimecomplain']);
					$datecomplain = split("-",$datetime[0]);
				
					$tpl->assign(array(
							'VLOCATION' 		=> $loc,
							'VTYPE' 			=> $type,
							'VITEM' 			=> $item ,
							'VUSERCOMPLAIN' 	=> $user,
							'ctimecomplain' 	=> $datetime[1],
							'cdatecomplain' 	=> $datecomplain[2] .'/'.$datecomplain[1].'/'.$datecomplain[0],
							'VCOMPLAINNOTE' 	=> $tempit->fields['complain'],
							'VFINISHNOTE' 		=> $this ->get_var('FINISHNOTE'),
							'VPARTREPLACE' 		=> $this ->get_var('SPAREPART'),
							'VDATEINPUT' 		=> $date,
							'VCOMPLAINTYPE'		=> $complaintype,
							'VTIID' 			=> $tiid,
							'VPID' 				=> $loginid,
							'DISP' 				=> 'none',
							'DISPF' 			=> 'none',
							'HREF' 				=> '',
							'CLICK' 			=> '',
							'TITLE' 			=>  $base->getLang('Add Complain'),
							'yes_checked' 		=> ($tempit->fields['is_cito']=='true') ? 'checked':'',
							'no_checked' 		=> ($tempit->fields['is_cito']=='false') ? 'checked':'',
							'YA' 				=> $base->getLang('Ya'),
							'TIDAK' 			=> $base->getLang('No'),
							'VUSERINPUT' 		=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid=$loginid ")),
							'USERINPUT'			=> $base->getLang('User Input'),
							'DATETIMEINPUT'		=> $base->getLang('Tanggal dan Waktu Input'),
							'DATECOMPLAIN'		=> $base->getLang('Tanggal Complain'),
							'TIMECOMPLAIN' 		=> $base->getLang('Jam Complain'),
							'USERCOMPLAIN' 		=> $base->getLang('User Complain'),
							'FINISHNOTE' 		=> $base->getLang('Finish Note'),
							'LOCATION' 			=> $base->getLang('Lokasi'),
							'TYPE'				=> $base->getLang('Tipe'),
							'ITEM' 				=> $base->getLang('Item'),
							'COMPLAIN' 			=> $base->getLang('Complain'),
							'CITO'				=> $base->getLang('Darurat'),
							'FINISH'			=> $base->getLang('Selesai'),
							'SUBMIT' 			=> $base->getLang('Simpan'),
							'CANCEL'  			=> $base->getLang('Batal'),
							'UCHECKASSET' 		=> '[<a onClick="_reload();">'.$base->getLang('Check Asset').'</a>]',
							'MYSID'				=> MYSID,
							'ISPARTREPLACE'		=> $base->getLang('Perlu Penggantian Suku Cadang'),
							'PARTREPLACE'		=> $base->getLang('Suku Cadang'),
							'COMPLAINTYPE'   	=> $base->getLang('Type Complain'),
							'ISITCS'			=> $base->getLang('CS IT'),
					));
				
					if ($this->page_msg != ""){
						$tpl->assign('ERRORMSG', $this->page_msg);
					}
					else{
						$tpl->assign('ERRORMSG', '');
					}		
				}
			}
			elseif($type_temp == '2' or $type_temp == '3')
			{
				$tpl = $base->_get_tpl('add_software_change.html');
				$sqlcomplain = "select count(caiid) from complain_asset_it where tiid = '" . $tiid .'';
				$complain = $base->db->Execute($sqlcomplain);
				
				if($complain > 1)
				{
					die("<script language>alert('".$base->getLang('Plese Use Complain List software')."') ;window.location.replace('?mod=masterdata_admin&cmd=complain_list&{MYSID}');;</script>");
				}
				else
				{
					$datetime = split(" ",$tempit->fields['datetimecomplain']);
					$datecomplain = split("-",$datetime[0]);
					
					$tpl->assign(array(
							'VUSERCOMPLAIN' 	=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid=".$tempit->fields['frompid'])),
							'ctimecomplain' 	=> $datetime[1],
							'cdatecomplain' 	=> $datecomplain[2] .'/'.$datecomplain[1].'/'.$datecomplain[0],
							'VCOMPLAINNOTE' 	=> $tempit->fields['complain'],
							'VFINISHNOTE' 		=> $this ->get_var('FINISHNOTE'),
							'VDATEINPUT' 		=> $date,
							'VTIID' 			=> $tiid,
							'VPID' 				=> $loginid,
							'VUCPID'			=> $tempit->fields['frompid'],
							'TITLE' 			=>  $base->getLang('Add Software and Data Change'),
							'yes_checked' 		=> ($tempit->fields['is_cito']=='t') ? 'checked':'',
							'no_checked' 		=> ($tempit->fields['is_cito']=='f') ? 'checked':'',
							'YA' 				=> $base->getLang('Ya'),
							'TIDAK' 			=> $base->getLang('No'),
							'udoc'				=> ($tempit->fields['file_name'] != '') ?'[<a href="../upload_file/complain/'.$tempit->fields['file_name'].'" onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]' :$base->getLang('View'),
							'VUSERINPUT' 		=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid=$loginid ")),
							'USERINPUT'			=> $base->getLang('User Input'),
							'DOCUMENT'			=> $base->getLang('Dokument'),
							'DATETIMEINPUT'		=> $base->getLang('Tanggal dan Waktu Input'),
							'DATECOMPLAIN'		=> $base->getLang('Tanggal Complain'),
							'TIMECOMPLAIN' 		=> $base->getLang('Jam Complain'),
							'USERCOMPLAIN' 		=> $base->getLang('User Complain'),
							'FINISH_NOTE' 		=> $base->getLang('Finish Note'),
							'ADDITIONAL_NOTE'	=> $base->getLang('Additional Notes'),
							'COMPLAIN' 			=> $base->getLang('Complain'),
							'CITO'				=> $base->getLang('Darurat'),
							'FINISH'			=> $base->getLang('Selesai'),
							'SUBMIT' 			=> $base->getLang('Simpan'),
							'CANCEL'  			=> $base->getLang('Batal'),
							'ESTIMATED_FINISH'	=> $base->getLang('Perkiraan Pengerjaan'),
							'vestimatedvalue'	=> '',
							'MYSID'				=> MYSID,
							'COMPLAINTYPE'   	=> $base->getLang('Type Complain'),
							'DOCUMENT_RELATED'	=> $base->getLang('Document Related'),
							'VADDITIONALNOTE'	=> '',
							'NEED_APPROVAL'		=> $base->getLang('Approval Needed'),
					));
				
					if ($this->page_msg != ""){
						$tpl->assign('ERRORMSG', $this->page_msg);
					}
					else{
						$tpl->assign('ERRORMSG', '');
					}		
				}
			}
		}
	   	$this->tpl = $tpl;
	}
	function sub_act_add_cs_it($base)
	{
		$loginid = $_SESSION['userdata']->pid;
		
			
	  	$rec["name"]		=  $this ->get_var('name');
		$rec["uom"]			=  $this ->get_var('kode_satuan');
		$rec["note"]		=  $this ->get_var('desc');
		$rec["create_id"]	=  $loginid ;
		$rec["create_date"]	=  $date = date("d-m-Y  H:i:s");
		$rec["update_id"]	=  $loginid ;
		$rec["update_date"]	=  $date = date("d-m-Y  H:i:s");
		
		$sql = "SELECT * FROM cs_it WHERE 1 = 2";
		$rs  = $base->dbQuery($sql);
		$newsql = $base->db->GetInsertSQL($rs, $rec);
		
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
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin_cs&{MYSID}');</script>");
		  }
		  
    $this->tpl = $tpl;
	}
	
	function sub_cs_it_master($base)/*{{{*/
	{
			$tpl = $base->_get_tpl('add_cs_it.html');
			$loginid = $_SESSION['userdata']->pid;
	
	  		
			$uom = $base->dbQuery("select  satuan, kode_satuan as kode_satuan from mst_satuan");
			$uomname = $uom->getMenu2('kode_satuan', $this->get_var('kode_satuan'), true, false, 1, 'class="textbox"');
		
			$tpl->assign(array(
				'ADD_CS' 	=>  $base->getLang('ADD CONSUMABLES'),
				
				'NAME'		=> $base->getLang('NAME'),
				'SATUAN'	=> $base->getLang('SATUAN'),
				'KET'		=> $base->getLang('NOTE'),
				'VNAME'		=> $this ->get_var('name'),
				'VSATUAN'	=> $uomname,
				'VDESC'		=> $this ->get_var('desc'),
				'ADD_IT_CONSUMABLE'	=> $base->getLang('ADD IT CONSUMABLES'),
				'SIMPAN'	=> $base->getLang('SIMPAN'),
				'BATAL'		=> $base->getLang('BATAL'),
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
	
	function sub_cs_it_grn($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('cs_it_grn.html');
		$loginid = $_SESSION['userdata']->pid;
	
	  	$item = $base->dbQuery("select  name, csitid as csitid from cs_it");
		$itemname = $item->getMenu2('csitid', $this->get_var('csitid'), true, false, 1, 'class="textbox"');
				
		
			$tpl->assign(array(
				'LOG_DATA' 	=>  $base->getLang('LOGGING DATA'),
				'USER'		=> $base->getLang('User'),
				'SATUAN'	=> $base->getLang('SATUAN'),
				'KET'		=> $base->getLang('Ket'),
				'VQTY'		=> $this ->get_var('qty'),
				'VITEM'		=> $itemname ,
				'VDESC'		=> $this ->get_var('desc'),
				'GRN_IT_CONSUMABLE'	=> $base->getLang('GRN IT CONSUMABLES'),
				'SIMPAN'	=> $base->getLang('SIMPAN'),
				'BATAL'		=> $base->getLang('BATAL'),
				'QTY'		=> $base->getLang('Qty'),
				'ITEM'		=> $base->getLang('Item'),
				'DATE'		=> $base->getLang('TANGGAL'),
				'VDATE' 	=> date("d-m-Y  H:i:s"),
				'VUSER' 	=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $loginid)),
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
	
	function sub_act_cs_it_grn($base)
	{
		$loginid = $_SESSION['userdata']->pid;
		
		$sqlsaldo = "select saldo from cs_it_movement where csitid = '" . $this ->get_var('csitid')."' order by csitmid desc limit 1  ";
		$saldo = $base->db->Execute($sqlsaldo);	
		$saldoqty = $saldo->fields['saldo'];
		if($saldoqty == null)
		{
			$saldoqty = 0;
		}
			
		$saldoakhir = 	$saldoqty + $this ->get_var('qty');
		$rec["saldo"]		=  $saldoakhir;
	  	$rec["masuk"]			=  $this ->get_var('qty');
		$rec["csitid"]		=  $this ->get_var('csitid');
		$rec["note"]		=  $this ->get_var('desc');
		$rec["create_id"]	=  $loginid ;
		$rec["create_date"]	=  $date = date("d-m-Y  H:i:s");
		$rec["update_id"]	=  $loginid ;
		$rec["update_date"]	=  $date = date("d-m-Y  H:i:s");
		
		
		$sql = "SELECT * FROM cs_it_movement WHERE 1 = 2";
		$rs  = $base->dbQuery($sql);
		
		//$base->db->debug = true; 
		$sql = $base->db->GetInsertSQL($rs,$rec);
		$base->dbQuery($sql);
		//$base->db->debug = false;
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
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin_cs&{MYSID}');</script>");
		}
   		$this->tpl = $tpl;
	}
	
	function sub_popup_select_item($base)/*{{{*/
    {
  		$tpl = $base->_get_tpl('select_mst_barang.html');
		$tpl->defineDynamicBlock(array('row'));
		$keyw = strtoupper($this->get_var('keyw',''));
		
		$sql = "SELECT 	a.csitid,a.name,a.uom 
				FROM 	cs_it a 
				WHERE 	 (a.name LIKE '%%{$keyw}%%') 
				--and a.csitid not in (select csitid from cs_it_movement where saldo = '0' order by csitmid desc limit 1  )					
				group by a.csitid,a.name,a.uom 
				order by a.csitid
				";
		$p = new TeraNavbar($base);
		
		//$base -> db -> debug = true;
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		//$base -> db -> debug = false;
		$l= "";
		$links = $p->getlinks("all","on");
		
		if(!$rs->EOF)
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
			$sqlsaldo = "select saldo from cs_it_movement where csitid = '" . $rs->fields['csitid']."' order by csitmid desc limit 1  ";
			$saldo = $base->db->Execute($sqlsaldo);	
			$saldoqty = $saldo->fields['saldo'];
			
			$nm_brg = $rs->fields['name'];
			$allsat = $rs->fields['uom'];
			$psat = ",'".str_replace(" ","','",trim($allsat))."'";
			
			if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
			{
				$kode="'{$rs->fields['csitid']}' {$psat},'".$saldoqty."','{$rs->fields['csitid']}'";
				$script="<script language=\"JavaScript\">";
				$script.="window.opener.list_cbsatuan(".$kode.");";
				$script.="window.close();";
				$script.="</script>";
				die($script);
			}
		
			$tpl->AssignDynamic('row', array(
				'VKODE' => $rs->fields['csitid'],
				'VKODEASLI'=> $rs->fields['csitid'],
				'VKODES'=> "'{$rs->fields['csitid']}' {$psat},'".$saldoqty."'",
				'VITEM' =>$nm_brg ,
				'VSAT'  => $allsat
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
  
	function sub_cs_it_out($base)
	{
		$tpl = $base->_get_tpl('cs_it_out.html');
		$loginid = $_SESSION['userdata']->pid;
		$id = $this ->get_var('id');
		$tpl->defineDynamicBlock('row');
		$numitem = 0;
		
	   	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{
			$_SESSION['input_brg'] = array();
      		$tpl->assign('row','');
	  	}
    	else
		{
			if ($this->get_var('inp') == 'remove')
			{
        		$num = @intval($this->get_var('num'));
        		if (is_array($_SESSION['input_brg'])){
          			$_SESSION['input_brg'][$num] = '';
          			unset($_SESSION['input_brg'][$num]);
        		}
      		}
      		elseif ($this->get_var('pesan') == '' && ($this->get_var('inp') == 'add'))
			{
				
       			$data = array();
	       		$data['csitid']    	= $this->get_var('csitid');
				$data['banyak']     = @floatval($this->get_var('banyak',0));
	       		$data['nama']   	= $base->dbGetOne("SELECT name FROM cs_it WHERE csitid='{$data['csitid']}'");
       			$data['uom'] 		= $base->dbGetOne("SELECT uom FROM cs_it WHERE csitid='{$data['csitid']}'");
				$data['note'] 		= $this->get_var('note');
				$data['reference'] 	= $id ;
		     	
				if ($errmsg == '') {//valid{
         			//check if same regpid and kode_brg is exists
         			$found = false;
         			foreach ($_SESSION['input_brg'] as $k=>$v){
					$i = 0;
           				if (($v['csitid'] == $data['csitid']) 
							)
							{
								$i++;
             					$found = true;
             					$_SESSION['input_brg'][$k]['banyak'] = $v['banyak']+$data['banyak'];
             					break;
           					}
         			}
         			if (!$found){
           				//add to session
           				$_SESSION['input_brg'][] = $data;
         			}
				}
      		}
       
      		//loop through session data, 
      		$j = 0;
      		foreach ($_SESSION['input_brg'] as $k=>$v){
        		$j++;
        		$numitem++;
				
        		$tpl->assignDynamic('row', array(
					'VNORM'   => $j,
          			'VPAS'    => $VPAS,
          			'VKODE'   => $v['csitid'],
					'VITEM'   => $v['nama'],
          			'VJUMLAH' => $v['banyak'],
		        	'VNUM'    => $k,
		          	'VSAT'    => $v['uom'],
					'VNOTE'    => $v['note'],
				));
        		$tpl->parseConcatDynamic('row');
      		}
      		if (count($_SESSION['input_brg']) == 0){
        		$tpl->assign('row','');
      		}
    	}
			$tpl->assign(array(
				'LIST' 			=> $base->getLang('CS IT'),
				'TGL'  			=> $base->getLang('Tanggal'),
				'SID' 			=> MYSID,
				'JUMLAH'  		=> $base->getLang('Jumlah'),
				'USER'  		=> $base->getLang('User'),
				'SAT'  			=> $base->getLang('Satuan'),
				'KET'  			=> $base->getLang('Keterangan'),
				'Saldo'  		=> $base->getLang('Saldo'),
				'INSERT'  		=> $base->getLang('Insert To List'),
				'VKET'  		=> $this->get_var('keterangan'),
				'Nama_Item'  	=> $base->getLang('Nama Item'),
				'ERR'   		=> $errmsg,
				'NONE'			=> $none,
				'NUMVAL' 			=> $numitem,
				'List_Barang_Pesanan'=>$base->getlang('List Item'),
				'Kode_Item'		=>$base->getlang('Kode Item'),
				'Jumlah'		=>$base->getlang('Jumlah'),
				'Satuan'		=>$base->getlang('Satuan'),
				'submit'		=>$base->getlang('Order'),
				'Pilihan_Item'	=>$base->getlang('Pilihan Item'),	
				'VDATE' 		=>  date("d-m-Y  H:i:s"),  
				'VUSER' 		=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid=$loginid ")),
				'id'			=> $id,
    		));
	  	$this->tpl = $tpl;
	}
	
	function sub_act_cs_it_out($base)/*{{{*/
  	{
		$loginid 	= $_SESSION['userdata']->pid;
		$date 		= date("d-m-Y  H:i:s");
		 
		if (is_array($_SESSION['input_brg']))
    	{
               $zz=1;				 
			  foreach($_SESSION['input_brg'] as $k=>$v)
			  {
			  		$sql = "SELECT * FROM cs_it_movement WHERE 1=2";
					$rs  = $base->dbquery($sql);
			
					$sqlsaldo = "select saldo from cs_it_movement where csitid = '" .$v['csitid']."' order by csitmid desc limit 1  ";
					$saldo = $base->db->Execute($sqlsaldo);	
					$saldoqty = $saldo->fields['saldo'];
					$saldoakhir = $saldoqty  - $v['banyak'] ;
					
					$v['note'] 			= $v['note'];	
					$v['csitid'] 		= $v['csitid'];
					$v['update_id']  	= $loginid;
					$v['create_id']  	= $loginid;
					$v['keluar'] 		= $v['banyak'] ;
					$v['saldo']			= $saldoakhir;
					$v['create_date'] 	= $date;
					$v['update_date'] 	= $date;
					
					$sql1 = $base->db->getInsertSQL($rs,$v);	
					$base->kcfg['soft_error'] = true;
     				$base->db->beginTrans();	
					$ok  = $base->dbquery($sql1);
					$zz++;		
			  }
			  if ($ok)
			  {
				$base->db->commitTrans();
				$_SESSION['input_brg'] = '';
				unset($_SESSION['input_brg']);
				die("<script language>alert('".$base->getLang("Sudah Diproses")."');window.location.replace('?mod=masterdata_admin&{MYSID}');</script>");
				//return $this->sub_view_flow($base);
			  }
			  else
			  {
			  
				$base->db->rollbackTrans();
				die("<script language>alert('".str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()))."');</script>"); 
				return $this->sub_cs_it_out($base);
			  }
		}
		else
		{
		 	// $this->page_msg = $base->getLang("Tidak ada Item yang di digunakan");
		  	die("<script language>alert('".$base->getLang("Tidak ada Item yang di digunakan")."');;</script>"				);
		   	return $this->sub_cs_it_out($base);
		}
	
	 
		$this->tpl = $tpl;
	}/*}}}*/
	
	//untuk insert emaillist table
	function sub_email_list_add($base)/*{{{*/
  	{
		$loginid 	= $_SESSION['userdata']->pid;
		$date 		= date("d-m-Y  H:i:s");
		
		$sql = "SELECT * FROM email_list WHERE 1=2";
		$rs  = $base->dbquery($sql);

		$toid = array("-72");
		$ccid = array("-550","-734");
		$to   = '';
		$cc   = '';
		
		$v['toemail'] 		= '-';	
		$v['ccemail'] 		= '-';
		$v['update_id']  	= $loginid;
		$v['create_id']  	= $loginid;
		$v['toid'] 			= serialize($toid) ;
		$v['ccid'] 			= serialize($ccid) ;
		$v['create_date'] 	= $date;
		$v['update_date'] 	= $date;
		$v['rid'] 			= 74;
		$v['rable'] 		= "doctor_dept"	;
		$v['rcolumn'] 		= "did";
		
		$sql1 = $base->db->getInsertSQL($rs,$v);
		//$sql1 = $base->db->GetUpdateSQL($rs, $v);
		$base->dbQuery($sql1);	
		$base->db->debug=false;
		if ($rs)
		{
			$base->db->commitTrans();
		}
				
		echo "done";
		
		$this->tpl = $tpl;
	}/*}}}*/

	//check list it downlaod
	function sub_download_cu_it($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('dowwnload_cu_it.html');
		$loginid = $_SESSION['userdata']->pid;
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		$dp = new dateparse;
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		
		$tglm  = "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
	    $tgly  = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		
	  	$itemtype = $base->dbQuery("select  name, aitid as aitid from asset_it_type");
		$itemname = $itemtype->getMenu2('aitid', $this->get_var('aitid'), true, false, 1, 'class="textbox"');
				
		
			$tpl->assign(array(
				'USER'		=> $base->getLang('User'),
				'DATE'		=> $base->getLang('TANGGAL'),
				'MONTH'		=> $base->getLang('Bulan'),
				'YEAR'		=> $base->getLang('Tahun'),
				'NOTE'		=> $base->getLang('Pesan'),
				'SIMPAN'		=> $base->getLang('Simpan'),
				'CLOSE'		=> $base->getLang('Tutup'),
				'VDATE' 	=> date("d-m-Y  H:i:s"),
				'VTYPE'		=>  $itemname,
				'vnote' 	=> '',
				'VMONTH'	=> $tglm,
				'VYEAR'		=>  $tgly,
				'VUSER' 	=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $loginid)),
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
	
	function sub_download_cu_it_act($base)/*{{{*/
  	{
		$loginid = $_SESSION['userdata']->pid;
		$date = date('Y-m-d H:i:s');
		$print_number = 1;
		//break;
		
		 $sqlceklog = "select count(itucid) as saldo from it_upload_checklist where month = '" . $this ->get_var('m')."' and year = '" . $this ->get_var('y')."' and aset_it_type = '" . $this ->get_var('aitid')."' ";
		$saldo = $base->db->Execute($sqlceklog);	
		$ceklog = $saldo->fields['saldo']; 
		
		
		$rec["aset_it_type"]		=  $this ->get_var('aitid');
	  	$rec["month"]				=  $this ->get_var('m');
		$rec["year"]				=  $this ->get_var('y');
		$rec["print_date"]			=  $date;
		$rec["print_id"]			=  $loginid ;
		$rec["print_number"]		=  $ceklog + $print_number  ;
		$rec["note"]				=  $this ->get_var('desc');
		 
		
		 $sql = "SELECT * FROM it_upload_checklist WHERE 1 = 2";
		 $rs  = $base->dbQuery($sql);
		
		$sql = $base->db->GetInsertSQL($rs,$rec);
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
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.open('?mod=masterdata_admin_cu_print&month=".$this ->get_var('m')."&year=".$this ->get_var('y')."&aitid=".$this ->get_var('aitid')."&{MYSID}','cek_dobel',800,600,'yes');window.location.replace('?mod=masterdata_admin_cu&{MYSID}');</script>");
		 }
		  
    	$this->tpl = $tpl;
	}
	
	function sub_check_double($base)
	{
		$tpl = $base->_get_tpl('cu_it_check_double.html');
		$tpl->defineDynamicBlock('row');
		$aitid 	 = $this->get_var('aitid');
		$month = $this->get_var('month');
		$years = $this->get_var('year');
		
		 
		$tpl->assign(array(
				'MONTH'	    => $base->getLang('Bulan'),
				'YEAR'		=> $base->getLang('Tahun'),
				'TYPE' 		=> $base->getLang('Type'),
				'UPLOAD'	=> $base->getLang('Upload'),
			));
			
		$sql = "SELECT * FROM it_upload_checklist 
						WHERE month =  $month. 
									AND year =  $years
									AND aset_it_type = $aitid			";
	   $rs  = $base->dbQuery($sql);
	   if($rs->EOF)
		{
			//$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Matches</td></tr>');
			die("<script language='javascript'>window.opener.chkform_addform(this);window.close();</script>");
		}
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VMONTH'		=> $rs->fields['month'],
				'VYEAR' 		=> $rs->fields['year'],
				'VTYPE' 		=> $rs->fields['aset_it_type'],
				'VUPLOAD'		=> $rs->fields['is_upload'],
	 		));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}
	
	function sub_cu_it_print($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('cu_it_print.html');
		$loginid = $_SESSION['userdata']->pid;
		$m=$this->get_var('month');		
		$y=$this->get_var('year');
		$aitid=$this->get_var('aitid');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
	 		$tpl->assign(array(
				'DATE'		=> $base->getLang('TANGGAL'),
				'MONTH'		=> $base->getLang('Bulan'),
				'YEAR'		=> $base->getLang('Tahun'),
				'VDATE' 	=> date("d-m-Y  H:i:s"),
				'VTYPE' 	=> $base->dbGetOne("SELECT a.name  FROM asset_it_type a  WHERE a.aitid= ". $aitid),
				'VMONTH'	=> $dp->monthnamelong[$m],
				'VYEAR'		=> $y,
				'VUSER' 	=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $loginid)),
				'MYSID'=> MYSID,
				));
	
			$sql = "SELECT a.name as itemname,b.name as locname,b.floor as floor FROM asset_it a,location b 
						WHERE a.aitid =  $aitid and a.lid = b.lid order by b.floor	";
			$rs  = $base->dbQuery($sql);
			
			if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
			$a=1;
			while(!$rs->EOF)
			{
				
				$tpl->assignDynamic('row',array(
					'VNO'			=> $a++,
					'VITEM' 		=> $rs->fields['itemname'],
					'VLOC' 			=> $rs->fields['locname'],
					'VFLOOR'		=> $rs->fields['floor'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

	
	   $this->tpl = $tpl;
	   	echo("<script language='javascript'>window.print(); </script>");	
	}
	//end chekc list it downlaod
	
	//start check list it upload
	function sub_upload_cu_it($base)/*{{{*/
	{
      	$tpl = $base->_get_tpl('upload_cs_it_list.html');
		$tpl->defineDynamicBlock(array('row'));
		$dp = new dateparse;
		
		$sql = "select * from it_upload_checklist a,asset_it_type b where a.aset_it_type = b.aitid and is_del = 'f' order by a.print_date  desc";
		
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
			if($rs->fields['is_finish_upload'] == 'f')
			{
				$uploadurl = '[<a href="?mod=masterdata_admin_cu_it_popup&cmd=upload_cu_it_popup&itucid='.$rs->fields['itucid'].'&{MYSID}" onClick="NewWindow(this.href,\'upload\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Upload').'</a>]';
			}
			else
			{
				$uploadurl = '[<a>'.$base->getLang('Upload').'</a>]';
			}
			
			if($rs->fields['is_upload'] == 'f')
			{
				$dateupload = '';
				$is_upload = 'False';
				$approveurl = '[<a>'.$base->getLang('Approve').'</a>]';
			}
			else
			{
				$dateupload = split(" ",$rs->fields['upload_date']);
				$is_upload = 'True';
				$approveurl = '[<a href="?mod=masterdata_admin_cu_it_popup&cmd=upload_cu_it_approve&itucid='.$rs->fields['itucid'].'&{MYSID}" onClick="NewWindow(this.href,\'upload\',\'10000\',\'10000\',\'yes\');return false;">'.$base->getLang('Approve').'</a>]';
			}
			
			$datedownload = split(" ",$rs->fields['print_date']);
			
				
			$tpl->assignDynamic('row', array(
				'VID'   		=> $a++,
				'VMONTH'		=> $dp->monthnamelong[$rs->fields['month']],
				'VYEAR'			=> $rs->fields['year'],
				'VITEM'			=> $rs->fields['name'],
				'VDOWNLOADUSER'	=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['print_id'])),
				'VDOWNLOADDATE'	=> $datedownload,
				'VUPLOAD' 		=> $is_upload,
				'VUPLOADDATE' 	=> $dateupload,	
				'UUPLOAD' 		=> $uploadurl,
				'UAPPROVE'		=> $approveurl,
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
	
	function sub_upload_cu_it_popup($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('upload_cu_it.html');
		$loginid = $_SESSION['userdata']->pid;
		$itucid=$this->get_var('itucid');	
		$dp = new dateparse;	
		 
		$sql = "select * from it_upload_checklist a,asset_it_type b where a.aset_it_type = b.aitid and a.itucid = $itucid and is_del = 'f' order by a.print_date  desc";
		
		$rs= $base->db->Execute($sql);
	  				
		
		$tpl->assign(array(
			'USER'		=> $base->getLang('User'),
			'DATE'		=> $base->getLang('TANGGAL'),
			'SIMPAN'	=> $base->getLang('Simpan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'VDATE' 	=> date("d-m-Y  H:i:s"),
			'vuppage'	=>  '',
			'vitucid'	=> $itucid,
		 	'VUSER' 	=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $loginid)),
			'MYSID'		=> MYSID,
			'VMONTH'	=> $dp->monthnamelong[$rs->fields['month']],
			'VYEAR'		=> $rs->fields['year'],
			'VTYPE'		=> $rs->fields['name'],
			'VUPLOADEDPAGES'	=> $rs->fields['upload_page'],
		));
	
			if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
			
	
	   	$this->tpl = $tpl;
	}
	
	function sub_upload_cu_it_act($base)/*{{{*/
  	{
		$loginid = $_SESSION['userdata']->pid;
		$date = date('Y-m-d H:i:s');
 		$itucid=$this->get_var('itucid');	
		$mst_dir = "./upload_file/it/";
	 		
			 $sql = "select * from it_upload_checklist a,asset_it_type b where a.aset_it_type = b.aitid and a.itucid = $itucid order by a.print_date  desc";
			
			$rs= $base->db->Execute($sql);
			 
			//Start Upload
		 
				$namafile =  $rs->fields['name']. $rs->fields['month']. $rs->fields['year'].'.pdf';
			  	if (copy($_FILES['upload_file']['tmp_name'], $mst_dir.$namafile))
				{
				
					$rec["is_finish_upload"]	=  $this ->get_var('is_finish');
					$rec["is_upload"]			=  't';
					$rec["upload_page"]			=  (int) $this ->get_var('uppage') + $rs->fields['upload_page'];
					$rec["upload_date"]			=  $date;
					$rec["upload_id"]			=  $loginid ;
					
					 $sql = "SELECT * FROM it_upload_checklist WHERE itucid = $itucid";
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
						die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=masterdata_admin_cu&cmd=upload_cu_it&{MYSID}');window.close();</script>");
					 }
					 
				}
				else
				{
					die("<script language>alert('".$base->getLang('Failed To Copy')."');window.close();</script>");
				}
	 			 //end upload file
 	}
	
	function sub_upload_cu_it_approve($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('upload_cu_it_approve.html');
		$loginid = $_SESSION['userdata']->pid;
		$itucid=$this->get_var('itucid');	
		$dp = new dateparse;		
		$mst_dir = "./upload_file/it/";
		 
		$sql = "select * from it_upload_checklist a,asset_it_type b where a.aset_it_type = b.aitid and a.itucid = $itucid order by a.print_date  desc";
		$rs= $base->db->Execute($sql);
	  	
		$namafile =  $rs->fields['name']. $rs->fields['month']. $rs->fields['year'].'.pdf';
		
		$tpl->assign(array(
			'USER'		=> $base->getLang('User'),
			'DATE'		=> $base->getLang('TANGGAL'),
			'SIMPAN'	=> $base->getLang('Simpan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'VDATE' 	=> date("d-m-Y  H:i:s"),
			'vuppage'	=>  '',
			'vitucid'	=> $itucid,
		 	'VUSER' 	=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $loginid)),
			'MYSID'=> MYSID,
			'VMONTH'	=> $dp->monthnamelong[$rs->fields['month']],
			'VYEAR'		=> $rs->fields['year'],
			'VTYPE'		=> $rs->fields['name'],
			'VUPLOADEDPAGES'	=> $rs->fields['upload_page'],
			'V_TOPFRAME' => $mst_dir.$namafile,
		));
	
			if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
			
	
	   	$this->tpl = $tpl;
	}
	
	function sub_upload_cu_it_approve_act($base)/*{{{*/
  	{
		$loginid = $_SESSION['userdata']->pid;
		$date = date('Y-m-d H:i:s');
 		$itucid=$this->get_var('itucid');	
	 
	 	$rec["is_approve"]			=  $this->get_var('is_approve');
		$rec["note"]				=  $this->get_var('note') ;
		$rec["approve_date"]		=  $date;
		$rec["approve_id"]			=  $loginid ;
		
		$base->db->debug= true;
		$sql = "SELECT * FROM it_upload_checklist WHERE itucid = $itucid";
		$rs  = $base->dbQuery($sql);
		
		$sql = $base->db->GetUpdateSQL($rs,$rec);
		$base->dbQuery($sql);
		$base->db->debug= false;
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
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=masterdata_admin_cu&cmd=upload_cu_it&{MYSID}');window.close();</script>");
		 }
 
 	}
	//finish approve
	
	//Start software and data modification
	function sub_software_change_act_add($base)
	{
	
		$loginid = $_SESSION['userdata']->pid;
		$date = date("M-d-Y  H:i:s");
		$tiid =  $this ->get_var('tiid');
		$mst_dir = "./upload_file/it/";
		$apprneed =  $this ->get_var('needapproval');
		
		//$base->db->debug=true;
		$sqltempit = "select * from temp_it where tiid = " . $tiid;
		$tempit = $base->db->Execute($sqltempit);
		
		$datetime = split(" ",$tempit->fields['datetimecomplain']);
		$datecomplain = split("-",$datetime[0]);
					
		$rec["date_complain"]		=   mktime(0,0,0,$datecomplain[1],$datecomplain[2],$datecomplain[0]);
		$rec["time_complain"]		=  $datetime[1];
		$rec["complain_id"]			=  $tempit->fields['frompid'];
		$rec["complain"]			=  $tempit->fields['complain'] ;
		$rec["is_cito"]				=  $this ->get_var('cito');
		$rec["addtional_note"]		=  $this ->get_var('additionalnote');
		$rec["is_approval_need"]	=  $apprneed;
		$rec["estimatedfinish"]		=  $this ->get_var('estimatedvalue').' '.$this ->get_var('estimatedtype') ;
		$rec["complain_type"]		=  $this ->get_var('typecomplain');
		$rec["finish"]				=  $this ->get_var('FINISHNOTE');
		$rec["is_finish"]			=  $this ->get_var('finish');
		$rec["finish_id"]			=  ($this ->get_var('finish')=='t')? $loginid : '' ;
		$rec["finish_time"]			=  ($this ->get_var('finish')=='t')? $date: '' ;;
		$rec["tiid"]				=  $tiid;
		$rec["modify_time"]			=  $date ;
		$rec["create_id"]			=  $loginid ;
		$rec["create_time"]			=  $date ;
		$rec["approve_id_hod"]		=  -734;
		$rec["approve_id_gm"]		=  -550 ;
		
		$sql = "SELECT * FROM system_change WHERE 1 = 2";
		$rs  = $base->dbQuery($sql);
		$newsql = $base->db->GetInsertSQL($rs, $rec);
		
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
			$scid = $base->dbGetOne("SELECT scid from system_change where tiid=$tiid and  create_time = '$date' ");
			if(isset($_FILES['upload_file']))
			{
				
				
				$namafile =  $scid. $_FILES['upload_file']['name'];
				if(copy($_FILES['upload_file']['tmp_name'], $mst_dir.$namafile))
				{
					$sql = "update system_change set filename = '$namafile' WHERE scid = $scid ";
					$base->dbquery($sql);
					if($apprneed == 'true')
					{
						die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin&cmd=send_mail&scid=$scid&{MYSID}');</script>");
					}
					else
					{
						 
						die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin&cmd=list_temp_it&{MYSID}');</script>");
					}
				}
			}
			else
			{
				if($apprneed == 'true')
					{
						die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin&cmd=send_mail&scid=$scid&{MYSID}');</script>");
					}
					else
					{
						
						die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=masterdata_admin&cmd=list_temp_it&{MYSID}');</script>");
						
					}
			}
		}
		  //$base->db->debug=false;
    	$this->tpl = $tpl;
	}
	
	function sub_send_mail($base)/*{{{*/
	{
		  
		$tpl = $base->_get_tpl('add_email.html');
		$loginid = $_SESSION['userdata']->pid;
		$scid=$this->get_var('scid');	
		$dp = new dateparse;		
	 	 
		$sql = "SELECT * FROM system_change WHERE scid = $scid";
		$rs  = $base->dbQuery($sql);
		 
		$sqltempit = "select * from temp_it where tiid = " . $rs->fields['tiid'];
		$tempit = $base->db->Execute($sqltempit);
	  	
		$person  = $base->dbGetOne("select name_real from  Person  where pid = ".$tempit->fields['frompid']);
		$type = ($rs->fields['tiid'] == 1)? "Data modification": "System Modification";
		
		$message = " Dear, \n Terdapat Request dari user sebagai berikut : \n\n 1. Tanggal 		: ". date("d-m-Y  H:i:s",$datecomplain). "\n 2. Request / Complain	: ".  $tempit->fields['complain'] ."\n 3. IT Comment		: ".$rs->fields['addtional_note']."\n 4. Estimated Time	: ".$rs->fields['estimatedfinish']."\n 5. Type			: ".$type." \n 6. User			: ". $person ."\n Mohon untuk Segera Di Follow Up. \n\n\n Terima Kasih "	;
					
					
	 	
		$tpl->assign(array(
			'vmessage'	=> $message ,
			'vto'		=> '',
			'vcc'		=> 'ali@brawijaya.com;rima@brawijaya.com;kris@brawijaya.com',
			'TITLE'		=> $base->getLang('Send Email'),
			'vhref'		=> '<script language>alert('.$base->getLang('Email Sent').');window.location.replace(\'?mod=masterdata_admin&cmd=list_temp_it&{MYSID}\');</script>',
			'SUBMIT'	=> $base->getLang('Simpan'),
			'CANCEL'	=> $base->getLang('Batal'),
		));
	
			if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
			
	
	   	$this->tpl = $tpl;
	}
	
// Report It area
//------------------------------------------------------------------------------------------------------------------
	function sub_report_list($base)/*{{{*/
	{
		//$this->sub_email_list_add($base);
		$tpl = $base->_get_tpl("report_it_list.html");
		$tpl->assign(array(
		  'DISPLAY'					=> '',
          'IMG'=>'images/hotel_flow.png',
          'SID' => MYSID,
		  'Laporan_Asset' 	=>	$base->getLang('Laporan Asset'),
		  'Laporan_Fixed_Asset'		=>	$base->getLang('Laporan Fixed Asset'),
		  'Laporan_Montly_Complain_IT' =>	$base->getLang('Laporan Complain Asset IT'),
		  'Laporan_Complain_IT' 	=>	$base->getLang('Laporan Complain IT'),
		  'Laporan_Top_Most_Complain_IT' =>	$base->getLang('Laporan Complain IT Berdasarkan Type'),
		  'Laporan_Fixed_Asset_by_Cost_center' =>	$base->getLang('Laporan Asset IT Berdasarkan Type'),
		  'Laporan_Temporary_Movement' =>	$base->getLang('Laporan Pergerakan Sementara Asset IT '),
		  'Laporan_Movement' =>	$base->getLang('Laporan Pergerakan Asset IT '),
		  'Laporan_Audit_IT' =>	$base->getLang('Laporan Audit IT '),
		  'Laporan_User_Access_Matrix' =>	$base->getLang('Laporan User Akses Matrix '),
		  'Laporan_Group_Access_Matrix' =>	$base->getLang('Laporan Group Akses Matrix '),
		  'Laporan_User_Group_Matrix' =>	$base->getLang('Laporan User Group Matrix '),
		  'Movement_Per_Item' 	=>	$base->getLang('Movement Consumables IT Per Item '),
		  'Movement_All' 		=>	$base->getLang('Movement Consumables IT All Item '),
		  'Laporan_Movement_Consumable' =>	$base->getLang('Laporan Pergerakan CS IT '),
		  'Laporan_Maintenance_IT'		=>  $base->getLang('Laporan Maintenance IT '),
		  'Laporan_Montly_Maintenance_IT'		=>  $base->getLang('Laporan Maintenance IT Bulanan'),
		  'Laporan_Grafik'			=>  $base->getLang('Laporan Grafik'),
		  'complain_by_type'		=>  $base->getLang('Laporan Complain By type'),
		  'Laporan_Check_Up_IT'		=>  $base->getLang('Laporan Check Up'),
		  'Preview_Check_Up'		=>  $base->getLang('Preview Check Up'),
		));
		
    $this->tpl =  $tpl;
  }/*}}}*/
  
 
}
?>