<?php
/**
 * antio <antio_7@yahoo.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class legal extends Modules
{
  var $tpl     = "";
  var $modname = "Legal Application";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function legal(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("legal: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("legal: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/extra_flow.png');
    $this->tpl =& $tpl;
	}/*}}}*/

  function sub_masterdata_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
			$base->getLang('Legal Project') => '?mod=legal_input&cmd=project_list&' . MYSID,
			$base->getLang('Master Reviewer') => '?mod=legal_input&cmd=master_reviewer&' . MYSID,
			$base->getLang('Project Type') => '?mod=legal_input&cmd=project_type_update&update_type=add&' . MYSID,
			$base->getLang('Document Type') => '?mod=legal_input&cmd=document_type&' . MYSID,
			);


    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/
  
   
	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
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
	
	function sub_approve_menu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("sub_menu.html");
		$tpl->Assign('SUBMODULE',$base->getLang('Modification IT'));
		$user = $this->get_var('user');
		
		$tpl->defineDynamicBlock('lst');
	
			$menus = array(
	      		$base->getLang('Need Approval') 			=> "?mod=input_extra_app_approve&cmd=approval_it&mode=1&user=$user&".MYSID,
				$base->getLang('On Progress Modification')  => "?mod=input_extra_app_approve&cmd=approval_it&mode=2&user=$user&".MYSID,
				$base->getLang('Pending or Cancel') 		=> "?mod=input_extra_app_approve&cmd=approval_it&mode=3&user=$user&".MYSID,
	       	);
    
    		foreach ($menus as $k=>$v){
	      		$tpl->assignDynamic('lst',array(
			        'AHREF' => $v,
		        	'TITLE' => $k));
	      		$tpl->parseConcatDynamic('lst');
    		}
    		$this->tpl =& $tpl;
   	}/*}}}*/
	
 
	
	function sub_input_it($base)/*{{{*/
	{
	 	$tpl = $base->_get_tpl('add_user_it.html');
		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
		$tpl->defineDynamicBlock(array('row'));
		$mode =  $this->get_var('mode');
		$tiid =  $this->get_var('tiid');
		
		if($mode =='update')
		{
			$sql = "select * from temp_it WHERE tiid=$tiid";;
			$rs  = $base->dbQuery($sql);
		}
			
		$sqllocation = "select a.name as name,a.lid as kode_loc from location a";
		$lo = $base -> dbQuery($sqllocation);
		$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
			
		$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
		$ty = $base -> dbQuery($sqltype);
		$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
			
		
		 $tpl->assign(array(
		 		'VLOCATION' => $loc,
				'VTYPE' => $type,
				'TITLE' 	=>  $base->getLang('Add Complain'),
				'yes_checked' => ($this->P['cito']=='true') ? 'checked':'',
				'no_checked' => ($this->P['cito']=='false') ? 'checked':'',
				'YA' => $base->getLang('Ya'),
				'TIDAK' => $base->getLang('No'),
				'ctimecomplain' => $this ->get_var('timecomplain'),
				'cdatecomplain' => $this ->get_var('datecomplain'),
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
				'needsparepart' => $this ->P['needsparepart'],
				'VDATEINPUT' => $date,
				'VUSERINPUT' =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid")),
				'USERINPUT'=> $base->getLang('User Input'),
				'DATETIMEINPUT'=> $base->getLang('Tanggal dan Waktu Input'),
				'DATECOMPLAIN'	=> $base->getLang('Tanggal Complain'),
				'TIMECOMPLAIN' 	=> $base->getLang('Jam Complain'),
				'LOCATION' 	=> $base->getLang('Lokasi'),
				'COMPLAIN' 	=> $base->getLang('Complain'),
				'SUBMIT' => $base->getLang('Simpan'),
				'CANCEL'  => $base->getLang('Batal'),
				'TYPE'	=> $base->getLang('Tipe'),
				'CITO'=> $base->getLang('Darurat'),
				'MYSID'=> MYSID,
		));
	
		if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   $this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_input_it_add($base)/*{{{*/
	{
		require_once "/home/terakorp/swift/Swift.php";
		require_once "/home/terakorp/swift/Swift/Connection/SMTP.php";
		$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
		$mst_dir = "./upload_file/complain/";
		 	
		//$base->db->debug = true;
		$update_id = $_SESSION['userdata']->pid;
			
		$date = split('/', $this->get_var('datecomplain'));
		$time = split(':',$this->get_var('timecomplain')) ;
		$datecomplain = mktime($time[0],$time[1],0,$date[1],$date[0],$date[2]);
		$datecreate = date("d-m-Y  H:i:s",time());
		
		$rec["complain"]	= $this->P['COMPLAINNOTE'];
		$rec["is_cito"]		= $this->get_var('cito');
		$rec["lid"]			= $this->get_var('kode_loc');
		$rec["aitid"]		= $this->get_var('kode_type');
		$rec["modify_id"] 	=	$update_id;
		$rec["create_id"] 	=$update_id;
		$rec["update_date" ] = $datecreate;
		$rec["frompid"]		= $update_id;
		$rec["create_time" ] = $datecreate;
		$rec["datetimecomplain" ] = $datecomplain;
		
		$sql = "select * from temp_it WHERE 1=2";;
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);
		
		$person  = $base->dbGetOne("select name_real from  Person  where pid = ".$update_id);
		
		$sqlpersonadd = "select * from  Person_add where dept = 1";
		$personadd = $base->db->Execute($sqlpersonadd);
		
		$sqlloc = "select name,floor from  location where lid  = ".$this->get_var('kode_loc');
		$loc = $base->db->Execute($sqlloc);
		
		$type = $base->dbGetOne("select name from  asset_it_type where aitid =  ".$this->get_var('kode_type'));
		
		$message = " Dear, \n Terdapat Perbaikan/keluhan baru sebagai berikut : \n\n 1. Tanggal 	: ". date("d-m-Y  H:i:s",$datecomplain). "\n 2. Complain	: ".  $this->P['COMPLAINNOTE'] ."\n 3. Lokasi		: ".  $loc->fields['name'] ." / ".  $loc->fields['floor'] ."\n 4. Type		: ".$type." \n 5. User		: ". $person ."\n Mohon untuk Segera Ditindak lanjuti. \n\n\n Terima Kasih "	;
	
	
		$messagea =& new Swift_Message("Another Complain",$message);
		$recipients =& new Swift_RecipientList();
		$recipients->addTo("alik@brawijaya.com");
		$recipients->addCc("kris@brawijaya.com");
		
	 	if(!$recipients->null)
		{
				if ($swift->send($messagea, $recipients, "teramedik@brawijaya.com")) echo "Sent";
				else echo "Failed";
		}// Send
		
		$msg = $this->P['COMPLAINNOTE']." di ". $loc->fields['name']." oleh " .$person;
		$nomer_hp[] = '08161195544';
		$nomer_hp[] = '081514733467';
		$nomer_hp[] = '08569978210';
		
		foreach($nomer_hp as $k => $v)
		{
			if (strlen($msg) > 160)
			{
				$smslen = ceil(strlen($msg)/160);
				$f=0;
				$l=159;
				for($i=0; $i<$smslen; $i++)
				{
					$message=substr($msg,$f,$l);
					$qry[] = sprintf($base->kcfg["sms_url"],$v,urlencode($message));
					$f+=159;
				}
			}
			else
			{
				$qry[] = sprintf($base->kcfg["sms_url"],$v,urlencode($msg));
			}
		}
					
		foreach($qry as $k => $v)
		{
		  //echo  $v;
		  $v = str_replace(array("\"","'","`"),array(" "," "," "),$v);
		  system("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
		}
				
							
		if(isset($_FILES['upload_file']))
		{
			$tiid = $base->dbGetOne("SELECT tiid from temp_it where frompid=$update_id and  create_time = '$datecreate' ");
			$namafile = $prid. $_FILES['upload_file']['name'];
			if(copy($_FILES['upload_file']['tmp_name'], $mst_dir.$namafile))
			{
				$sql1 = "update temp_it set file_name = '$namafile'  WHERE tiid = $tiid ";
				$base->dbquery($sql1);
				die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=input_extra_app&cmd=list_input_it&{MYSID}');</script>");
			}
		}
		else
		{
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=input_extra_app&cmd=list_input_it&{MYSID}');</script>");
		}
		$this->tpl = $tpl;		
		//$base->db->debug = false;
	}
	
	function sub_complain_it(&$base)
    {
     	$tpl = $base->_get_tpl('main_complain.html');
	    $pid = $_SESSION['userdata']->pid;

        $sqlunread = 'SELECT COUNT(1) AS unread FROM ' .
                        '(SELECT tiid FROM temp_it ' .                             
                         'WHERE ' .                                                
                            ' is_read = \'f\'' .        
                          ') AS foo';                                             
		//break;
        $unread = (int) $base->dbGetOne($sqlunread);
   
        $warnmsg = '';
        if ($unread > 0)
        {
			
            if ($warnmsg == '') {
                $warnmsg = ''.$base->getLang('Anda mempunyai').' <b>' . $unread . '</b> '.$base->getLang('pesan yang belum dibaca').'';
            } else {
                $warnmsg .= ' '.$base->getLang('dan').' <b>' . $unread . '</b> '.$base->getLang('pesan yang belum dibaca').'';
            }
        }

		 $tpl->assign(array(
			'SID'           => MYSID,
			'VCOMPLAINSG'      => $warnmsg,
			));
		
	}	
	
	function sub_list_input_it($base)/*{{{*/
	{
		$pid = $_SESSION['userdata']->pid;
		
		if ($_SESSION['userdata']->is_admin == 't')
    	{
			$addsql = '';
		}
		else
		{
			$addsql = 'and a.frompid = '.$pid;
		}
		
		$sql = 'select a.*,b.name_real,c.name as loc,c.floor as floor,d.name as type,c.lid,d.aitid,e.aid from temp_it a left outer join complain_asset_it e on (a.tiid = e.tiid),person b, location c, asset_it_type d   where   a.frompid = b.pid and a.lid = c.lid and a.aitid = d. aitid '. $addsql .' order by e.is_finish, a.datetimecomplain desc';
		
	
		$this->_fill_list_input_it($base, $sql);
	}
	function _fill_list_input_it(&$base, $sql) 
	{
      	$tpl = $base->_get_tpl('list_input_it.html');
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
		
			$date = split(' ',$rs->fields['datetimecomplain']);
			
			$sql = "select b.floor, b.name as loc,c.name as type,a.lid,a.aitid from asset_it a, location b, asset_it_type c where a.lid = b.lid and a.aitid = c.aitid and a.aid = ". $rs->fields['aid'];
			$asetit = $base->db->Execute($sql);
			
			
			if($rs->fields['type_complain'] == '1')
			{
				$sql2 = "select a.is_finish,a.date_finish,a.aid from complain_asset_it a where a.tiid   = ". $rs->fields['tiid'];
				$rs2 = $base->db->Execute($sql2);
				
				$status = '-';
				$href 	= '';
				$click 	= '';
			}
			else
			{
				$sql2 = "select a.is_finish,a.finish_time as date_finish,is_approval_need,is_approve_gm,is_approve_hod,scid from system_change a where a.tiid   = ". $rs->fields['tiid'];
				$rs2 = $base->db->Execute($sql2);
				
				if($rs2->fields['is_approval_need'] == 'f')
				{
					$status = '-';
					$href 	= '';
					$click 	= '';
				}
				else if($rs2->fields['is_approval_need'] == 't')
				{
					if($rs2->fields['is_approve_gm'] == '1' and $rs2->fields['is_approve_hod'] == '1')
					{
						$status = 'Approve';
						$href 	= '?mod=masterdata_admin_modification_popup&cmd=view_approval&scid='.$rs2->fields['scid'].'&'.MYSID;
						$click 	= 'NewWindow(this.href,\'view\',\'400\',\'400\',\'yes\');return false;';
						$uupdate = '[<a>Update</a>]';
					}
					else if($rs2->fields['is_approve_gm'] == '0' or $rs2->fields['is_approve_gm'] == '2' or  $rs2->fields['is_approve_gm'] == '3'  or  $rs2->fields['is_approve_hod'] == '2' or  $rs2->fields['is_approve_hod'] == '3') 
					{
						$status = 'Pending Or Cancel';
						$href 	= '?mod=masterdata_admin_modification_popup&cmd=view_approval&scid='.$rs2->fields['scid'].'&'.MYSID;
						$click 	= 'NewWindow(this.href,\'view\',\'400\',\'400\',\'yes\');return false;';
						$uupdate = '[<a href="?mod=input_extra_app&cmd=input_it&mode=update&tiid='.$rs->fields['tiid'].'&{MYSID}");return false;">Update</a>]';
					}
				}
			}
			
			if($rs->fields['is_cito'] == 't')
			{
				$cito = 'True';
			}
			else
			{
				$cito = 'False';
			}
			
			if($rs2->fields['is_finish'] == 't' and $rs->fields['is_aprove'] == 'f'  )
			{
				$ufinish = '[<a href="?mod=extra_app_popup&cmd=user_confirm&tiid='.$rs->fields['tiid'].'&{MYSID}"  onClick="NewWindow(this.href,\'Verify\',\'500\',\'400\',\'no\');return false;">Finish</a>]';
			}
			else 
			{
				$ufinish = '[<a>Finish</a>]';
			}
			
			if($rs->fields['is_verify'] == 't')
			{
				$dateverify = split(' ',$rs->fields['verifydate']);
				$timeverify = substr($dateverify[1], 0, 5);  
				$verify = '[<a href="?mod=extra_app_popup&cmd=display_note&mode=verify&tiid='.$rs->fields['tiid'].'&{MYSID}"  onClick="NewWindow(this.href,\'Verify\',\'500\',\'250\',\'no\');return false;">'.$dateverify[0] . ' / ' . $timeverify. '</a>]';
			
			}
			else
			{
				$verify = '';
			}
			
			if($rs->fields['is_read'] == 't')
			{
				$dateread = split(' ',$rs->fields['read_time']);
				$timeread = substr($dateread[1], 0, 5);  
				$read = '[<a href="?mod=extra_app_popup&cmd=display_note&mode=read&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'250\',\'no\');return false;">'.$dateread[0] . ' / ' . $timeread.'</a>]';
			}
			else
			{
				$read = ' ';
			}
			
			if($rs->fields['is_confirm'] == 't')
			{
				$dateconfirm = split(' ',$rs->fields['confirmdate']);
				$timeconfirm = substr($dateconfirm[1], 0, 5); 
				$confirm = '[<a href="?mod=extra_app_popup&cmd=display_note&mode=confirm&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'250\',\'no\');return false;">'.$dateconfirm[0] . ' / ' . $timeconfirm.'</a>]';
			}
			else
			{
				$confirm = ' ';
			}
			
			if($rs2->fields['is_finish'] == 't')
			{
				$datefinish = split(' ',$rs2->fields['date_finish']);
				$timefinish = substr($datefinish[1], 0, 5); 
				$finish = '[<a href="?mod=extra_app_popup&cmd=display_note&mode=finish&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'250\',\'no\');return false;">'.$datefinish[0] . ' / ' . $timefinish.'</a>]';
				$ureminder = '[<a>Reminder</a>]';
			}
			else
			{
				$finish = ' ';
				$ureminder = '[<a href="?mod=extra_app_popup&cmd=remind&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'250\',\'no\');return false;">Reminder</a>]';
			}
			
			if($asetit->fields['lid'] == $rs->fields['lid'] or $rs->fields['is_verify'] == 't')
			{
				$location = $rs->fields['loc'].' / ' .$rs->fields['floor'];
			}
			else
			{
				$location = $rs->fields['loc'].' / ' .$rs->fields['floor']. "\n ".' (';
				$location .=   $asetit->fields['loc'].' / ' .$asetit->fields['floor']. ')';
			}
			
			if($rs->fields['is_del'] == 't')
			{
				$vclass= '#FF0000';
			}
			else
			{
				$vclass = ' ';
			}
         	$tpl->assignDynamic('row', array(
		 		'VNO'		=> $a++,
				'VNAMA'		=> $rs->fields['name_real'],
				'VLOC'		=> $location,
				'VTYPE'		=> $rs->fields['type'],
				'VCOMPLAIN'	=> $rs->fields['complain'],
				'VCITO'		=> $cito,
				'VDATE'		=> $date[0],
				'VVERIFY'	 => $verify,
				'VREAD'		=> $read,
				'VCONFIRM' 	=> $confirm,
				'UREMINDEDR' 	=> $ureminder,
                'MYSID'		=> MYSID,
				'VFINIS' 	=> $finish,
				'UUSERFINISH'=> $ufinish,
				'BGCOLOR'	=> $vclass,
				'VSTATUS'	=> $status,
				'HREF' 		=> $href ,
				'CLICK' 	=> $click,
				'UUPDATE'	=> $uupdate ,
            ));
			
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		
		$tpl->assign(array(	
				'User'		=>	$base->getlang('Nama Asli'),
				'Lokasi'	=>  $base->getLang('lokasi'),
				'Fungsi'	=>  $base->getLang('fungsi'),
				'Type' 		=> 	$base->getLang('Tipe'),
				'Complain'  => 	$base->getLang('Keluhan'),
			));

		


        $this->tpl = $tpl;
    }
	
	function sub_remind($base)/*{{{*/
	{
		$pid = $_SESSION['userdata']->pid;
		$tpl = $base->_get_tpl('remind_progress_complain.html');
		$tiid = $this->get_var('tiid');
		
		$tpl->assign(array(	
				'OK'		=>	$base->getlang('OK'),
				'Cancel'	=>  $base->getLang('Batal'),
				'TITLE'		=>  $base->getLang('Reminder'),
				'VTIID'		=> 	$tiid,
				));
		
	   $this->tpl = $tpl;
    }
	
	function sub_remind_confirm($base)/*{{{*/
	{
		require_once "/home/terakorp/swift/Swift.php";
		require_once "/home/terakorp/swift/Swift/Connection/SMTP.php";
		$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
		
		$pid = $_SESSION['userdata']->pid;
		$tiid = $this->P['tiid'];
		
		$sqltempit = "select a.*,b.floor,b.name as loc,c.name as type from temp_it a, location b, asset_it_type c where a.lid = b.lid and a.aitid = c.aitid and a.tiid = " . $tiid;
		$tempit = $base->db->Execute($sqltempit);
		
		$sqlperson = "select * from  Person_add where dept = 1";
		$person = $base->db->Execute($sqlperson);
			
		$message = " Dear, \n Untuk Mengingatkan Kembali perbaikan/keluhan yang pernah disampaikan sebagai berikut : \n\n 1. Tanggal 	: ". $tempit->fields['datetimecomplain'] . "\n 2. Complain	: ".  $tempit->fields['complain'] ."\n 3. Lokasi		: ".  $tempit->fields['loc'] ." / ".  $tempit->fields['floor'] ."\n 4. Type		: ".$tempit->fields['type']." \n Mohon untuk Segera Ditindak lanjuti. \n\n\n Terima Kasih "	;
	
	
		// In case any of our lines are larger than 70 characters, we should use wordwrap()
		
		$messagea =& new Swift_Message("Reminder  Complain", $message );
		$recipients =& new Swift_RecipientList();
		$recipients->addTo("alik@brawijaya.com");
		$recipients->addCc("kris@brawijaya.com");
		
		if(!$recipients->null)
		{
			if ($swift->send($messagea, $recipients, "admin@brawijaya.com")) echo "Sent";
			else echo "Failed";
		}
	 
		//die();
		die("<script language>alert('".$base->getLang('Messange has been sent')."');window.close();window.opener.location.replace('?mod=input_extra_app&cmd=list_input_it&{MYSID}');</script>");
	
	
	    $this->tpl = $tpl;
    }
	
	function sub_display_note($base)/*{{{*/
	{
		$tiid = $this->get_var('tiid');
		$mode = $this->get_var('mode');
		
		$tpl = $base->_get_tpl('view_progress_complain.html');
      
		
		$sql = 'select get_name(a.readid) as readname, a.read_time,get_name(a.verifyid) as verifyname,a.verifydate, get_name(a.confirmid) as confirmname, a.confirmdate,a.type_complain from temp_it a where a.tiid = '.$tiid;
		
		$rs= $base->db->Execute($sql);	
		
		
		if($rs->fields['type_complain'] == '1')
		{
			$sql2 = "select get_name(a.update_id) as updatename,a.finish_complain,a.date_finish from complain_asset_it a where a.tiid   = ". $tiid;
			$rs2 = $base->db->Execute($sql2);
		}
		else
		{
			$sql2 = "select get_name(a.finish_id) as updatename,a.finish as finish_complain,a.finish_time as date_finish from system_change a where a.tiid   = ".  $tiid;
			$rs2 = $base->db->Execute($sql2);
		}
		
		if($mode == 'finish' )
		{
			$tpl->assign(array(	
				'VDATE'		=>	$rs2->fields['date_finish'],
				'VUSER'		=>	$rs2->fields['updatename'],
				'VNOTE'		=>	$rs2->fields['finish_complain'],
			));
		}
		else  if($mode == 'confirm' )
		{
			$tpl->assign(array(	
				'VDATE'		=>	$rs->fields['confirmdate'],
				'VUSER'		=>	$rs->fields['confirmname'],
				'VNOTE'		=>	'',
			));
		}
		else  if($mode == 'read' )
		{
			$tpl->assign(array(	
				'VDATE'		=>	$rs->fields['read_time'],
				'VUSER'		=>	$rs->fields['readname'],
				'VNOTE'		=>	'',
			));
		}
		else  if($mode == 'verify' )
		{
			$tpl->assign(array(	
				'VDATE'		=>	$rs->fields['verifydate'],
				'VUSER'		=>	$rs->fields['verifyname'],
				'VNOTE'		=>	'',
			));
		}
		
		$tpl->assign(array(	
				'DATE'	=>	$base->getlang('Tanggal'),
				'USER'	=>  $base->getLang('Pengguna'),
				'NOTE'	=>  $base->getLang('Keterangan'),
				'OK' 	=> 	$base->getLang('OK'),
				'ERRORMSG' => '',
				'TITLE' =>  $base->getLang('Detail'),
			));
			
		
	    $this->tpl = $tpl;
    }
	function sub_user_confirm($base)/*{{{*/
	{
		$tiid = $this->get_var('tiid');
		
		$tpl = $base->_get_tpl('finish_progress_complain.html');
      
		
		$sql = 'select  get_name(a.frompid) as usercomplain, a.datetimecomplain,a.type_complain ,a.is_cito, a.complain  from temp_it a   where  a.tiid = '.$tiid;
		
		$rs= $base->db->Execute($sql);	
		
		if($rs->fields['type_complain'] == '1')
		{
			$sql2 = "select get_name(a.update_id) as updatename,a.finish_complain,a.date_finish from complain_asset_it a where a.tiid   = ". $tiid;
			$rs2 = $base->db->Execute($sql2);
		}
		else
		{
			$sql2 = "select get_name(a.finish_id) as updatename,a.finish as finish_complain,a.finish_time as date_finish from system_change a where a.tiid   = ".  $tiid;
			$rs2 = $base->db->Execute($sql2);
		}
		
		if( $rs->fields['is_cito'] =='f')
		{
			$cito = 'False';
		}
		else
		{
			$cito = 'True';
		}
		
		$tpl->assign(array(	
				'DATETIMECOMPLAIN'	=>	$base->getlang('Tanggal'),
				'USERCOMPLAIN'		=>  $base->getLang('Pengguna'),
				'ITEM'				=>  $base->getLang('Keterangan'),
				'SUBMIT' 			=> 	$base->getLang('OK'),
				'LOCATION' 			=> 	$base->getLang('Lokasi'),
				'COMPLAIN' 			=> 	$base->getLang('Complain'),
				'CITO' 				=> 	$base->getLang('Darurat'),
				'DATEFINISH' 		=> 	$base->getLang('Tanggal Selesai'),
				'FINISH_NOTE' 		=> 	$base->getLang('Keterangan Selesai'),
				'ERRORMSG' 			=> 	'',
				'TITLE'	 			=>  $base->getLang('Approve Finish Complain'),
				'CANCEL'			=>	$base->getLang('Batal'),
				'ISFINISH'			=> 	$base->getLang('Finish'),
				//'USERFINISH'		=> 	$base->getLang('User Finish'),
				'VDATETIMECOMPLAIN'	=>	$rs->fields['datetimecomplain'],
				'VUSERCOMPLAIN'		=>	$rs->fields['usercomplain'],
				'VITEM'				=>	($rs->fields['type_complain'] == '1')? $rs->fields['asset'] :'-',
				'VLOCATION'			=>	($rs->fields['type_complain'] == '1')? $rs->fields['loc'] .' / ' .$rs->fields['floor']: '-',
				'VCOMPLAIN'			=>	$rs->fields['complain'],
				'VCITO'				=>	$cito,
				'VDATEFINISH'		=>	$rs2 ->fields['date_finish'],	
				'VFINISHNOTE'		=>	$rs2 ->fields['finish_complain'],
				'VTIID'				=>	$tiid,
				'YA'				=>	$base->getLang('Ya'),
				'TIDAK'				=>	$base->getLang('Tidak'),
				//'VUSERFINISH'		=> 	$rs->fields['confirmdate'],
			));
			
		
	    $this->tpl = $tpl;
    }
	
	function sub_user_confirm_act($base)/*{{{*/
	{
	
		$update_id = $_SESSION['userdata']->pid;
			
		$rec["approveid"]= $update_id;
		$rec["approvedate"]= date("d-m-Y  H:i:s",time());
		$rec["is_aprove"]= $this->get_var('finish');
		
		$sql = "select * from temp_it WHERE tiid=".$this->P['tiid'];;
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
			return;
		}
		else
		{
/*			$sqlperson  = "select name_real from  Person  where pid = ".$update_id;
			$person  = $base->db->Execute($sqlperson);
			
			$sqlpersonadd = "select * from  Person_add where dept = 1";
			$personadd = $base->db->Execute($sqlpersonadd);
			
			$message = " Dear, \n Perbaikan/keluhan baru sebagai berikut : \n\n 1. Tanggal 	: ". date("d-m-Y  H:i:s",$datecomplain). "\n 2. User		: ". $person->fields['name_real'] ."\n Telah di approve oleh user yang bersangkutan. \n\n\n Terima Kasih "	;
		
		
			// In case any of our lines are larger than 70 characters, we should use wordwrap()
			
			$message = wordwrap($message, 70);
		
			while (!$personadd->EOF)
			{	
				// Send
				mail($personadd->fields['email'], 'Approve Order', $message);
				$personadd->moveNext();
			}*/
			
			//die();
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();</script>");
			
		}
		
		
       $this->tpl = $tpl;		
    }
	
	function sub_antrian_plasma(&$base) 
	{
      	$tpl = $base->_get_tpl('antrian_plasma.html');
      	$tpl->defineDynamicBlock(array('row'));
		$doctor_id = $this->get_var('doctor_id','');
        
		
		$sql1 = "SELECT 	myconcats(a.name_real, myconcats(' (', myconcats(c.start_hour::varchar
						, myconcats(':', myconcats((CASE WHEN c.start_minute = 0
						  THEN '00' ELSE c.start_minute::varchar END)
						,myconcats('-',myconcats(c.end_hour::varchar
						,myconcats(':', myconcats((CASE WHEN c.end_minute = 0
						  THEN '00' ELSE c.end_minute::varchar END), ')'))))))))) as name_real,a.pid 
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
					  AND c.weekday=".date('w')."{$addsql} 
				ORDER BY LOWER(a.name_real), c.start_hour
						";
		//$base -> db -> debug = true;	
		$rsd = $base->dbquery($sql1);
	
		if($doctor_id != '')
		{
			$sql = "select format_rm(b.pid) as mrn,get_name(b.pid) as name,a.reg_date, a.reg_date_orig from regpatient_sequence a,regpatient b where a.regpid = b.regpid and doc_id = $doctor_id and date(reg_date_orig) = date(now())
and date(a.reg_date) > date(a.reg_date_orig)";
			
			$rs= $base->db->Execute($sql);
			//$base -> db -> debug = false;
	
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
						$tpl->assignDynamic('row', array(
						'VNO'			=> $a++,
						'VMRN'			=> $rs->fields['mrn'],
						'VNAME'			=> $rs->fields['name'],
						'VREGDATE'		=> $rs->fields['reg_date'],
						'VREGDATEORIG'	=> $rs->fields['reg_date_orig'],
						));
					
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
			}
			else
			{
			  $tpl->assign('row','');
			}
			
			$tpl->assign(array(	
					'DOK'		=>  $rsd ->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox" onChange="frm.submit();"'),
					'doctor_id'	=> $doctor_id,
					
				));
    	$this->tpl = $tpl;
    }
	
	function sub_proses_antrian($base)/*{{{*/
	{
	
		$update_id = $_SESSION['userdata']->pid;
		$doctor_id = $this->get_var('doctor_id','');
			
		$rec["reg_date"]	= date("d-m-Y  H:i:s",time());
		$rec["modify_time"] = date("d-m-Y  H:i:s",time());
		$rec["modify_id"]	= $update_id;
		$rec["modify_time"] = date("d-m-Y  H:i:s",time());
		
		$sql = "select * from regpatient_sequence  where  doc_id = '$doctor_id' and date(reg_date_orig) = date(now())and date(reg_date) > date(reg_date_orig)";
		//$base -> db -> debug = true;	
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $rec);
		//$base -> db -> debug = false;	
		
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
			return;
		}
		else
		{
			$this -> sub_antrian_plasma($base, $sql);
		}
		
		
       $this->tpl = $tpl;		
    }
	//start list IT Approval (Antio)
	function sub_approval_it($base)/*{{{*/
	{
		$pid = $_SESSION['userdata']->pid;
		$mode = $this->get_var('mode');
		$user = $this->get_var('user');
		
		if($mode == '1')
		{
			if($user == '1') //pak ali
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_hod = \'0\') ';
			}
			else if($user == '2') //RF
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_gm = \'0\' and is_approve_hod =\'1\') ';
			}
      	}
		else if($mode =='2')
		{
			if($user == '1') //pak ali
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_hod= \'1\' and is_start =\'t\' and is_finish =\'f\') ';
			}
			else if($user == '2') //RF
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_gm= \'1\' and is_start =\'t\' and is_finish =\'f\') ';
			}
		}
		else if($mode =='3')
		{
			if($user == '1') //pak ali
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_hod in (\'2\',\'3\')  ) ';
			}
			else if($user == '2') //RF
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_gm in (\'2\',\'3\')  ) ';
			}
		}
		
		if ($_SESSION['userdata']->is_admin == 't')
    	{
			$addsql = '';
		}
		else
		{
			if($user == '1') //pak ali
			{
				$addsql = "and a.approve_id_hod =  -734 and a.approve_id_hod = ". $pid;
			}
			else if($user == '2') //RF
			{
				$addsql = "and a.approve_id_gm = -550 and a.approve_id_gm = ".$pid;
			}
			
		}
		
		$sql = 'select  a.*,b.file_name  from system_change a,temp_it b    where a.tiid = b.tiid and a.is_approval_need = \'t\'   '. $addsql .$addsql2.' order by a.date_complain desc';
		
	 	$this->_fill_list_approval_it($base, $sql);
	}
	function _fill_list_approval_it(&$base, $sql) 
	{
      	$tpl = $base->_get_tpl('list_approval_it.html');
      	$tpl->defineDynamicBlock(array('row'));
		$user = $this->get_var('user');
        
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
      
		$a = 1;
		while (!$rs->EOF)
		{
		
			$date = split(' ',$rs->fields['date_complain']);
			 
         	$tpl->assignDynamic('row', array(
		 		'VNO'			=> $a++,
				'VCOMPLAIN'		=> $rs->fields['complain'],
				'VUSER'			=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['complain_id'])),
				'VTYPE'			=> ($rs->fields['complain_type'] =='1')? 'Data' : 'System',
				'VCITO'			=> ($rs->fields['is_cito'] =='t')? 'True' : 'False',
				'VDATE'			=> $date[0],
				'VNOTE'			=> $rs->fields['addtional_note'],
				'VEST'	 		=> $rs->fields['estimatedfinish'],
				'UDOC'			=> ($rs->fields['file_name'] != '')? '[<a href="../upload_file/complain/'.$rs->fields['file_name'].'" onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]' : '[<a>'.$base->getLang('View').'</a>]',
				'UFOLLOWUP' 	=>  '[<a href="?mod=input_extra_app_approve&cmd=approve_add&scid='.$rs->fields['scid'].'&user='.$user.'&{MYSID}" onClick="NewWindow(this.href,\'finishcomplain\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Follow Up').'</a>]',
		     ));
			
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		
		$tpl->assign(array(	
				'User'		=>	$base->getlang('Nama Asli'),
				'Lokasi'	=>  $base->getLang('lokasi'),
				'Fungsi'	=>  $base->getLang('fungsi'),
				'Type' 		=> 	$base->getLang('Tipe'),
				'Complain'  => 	$base->getLang('Keluhan'),
				'TITLE'      => $base->getLang('List Approval IT'),
            	'MYSID'=> MYSID,
			));
    	$this->tpl = $tpl;
    }
	
	function sub_approve_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('approve_add.html');
		$tpl->defineDynamicBlock(array('row'));
		$scid = $this->get_var('scid');
		$user = $this->get_var('user');
		$pid = $_SESSION['userdata']->pid;
		
		$sql = 'select *  from system_change a  where a.scid ='.$scid ;
		$rs= $base->db->Execute($sql);	
		 
		//echo $rs->fields['is_part_replacement'];
		$tpl->assign(array(
			'VDATEINPUT' 			=> date("d-m-Y  H:i:s",time()),
			'VUSERINPUT' 			=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $pid)),
			'cdatecomplain' 		=> $rs->fields['date_complain'],
			'ctimecomplain' 		=> $rs->fields['time_complain'],
			'VUSERCOMPLAIN' 		=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['complain_id'])),
			'VCOMPLAINNOTE' 		=> $rs->fields['complain'],
			'vcito' 				=> ($rs->fields['is_cito'] == 't') ? 'True':'False',
			'vneedapproval' 		=> ($rs->fields['is_approval_need'] == 't') ? 'True':'False',
			'VADDITIONALNOTE' 		=> $rs->fields['addtional_note'],
			'vestimatedvalue' 		=> $rs->fields['estimatedfinish'],
			'vtypesomplain' 		=> ($rs->fields['complain_type'] == '1')? 'Data': 'System',
			'VAPPROVENOTE'			=> '',
			'DATETIMECOMPLAIN'		=> $base->getLang('Perlu Penggantian Suku Cadang'),
			'APPROVE'				=> $base->getLang('Approve'),
			'APPROVE_NOTE' 			=> $base->getLang('Approve Note'),
			'DATETIMEINPUT'			=> $base->getLang('Date Input'),
			'USERINPUT'				=> $base->getLang('User'),
			'DATECOMPLAIN'			=> $base->getLang('Tanggal Complain'),
			'TIMECOMPLAIN' 			=> $base->getLang('Time Complain'),
			'USERCOMPLAIN'			=> $base->getLang('User Complain'),
			'COMPLAIN'				=> $base->getLang('Complain'),
			'CITO'					=> $base->getLang('Cito'),
			'NEED_APPROVAL' 		=> $base->getLang('Need Apprival'),
			'ADDITIONAL_NOTE'		=> $base->getLang('Additional Note'),
			'ESTIMATED_FINISH'		=> $base->getLang('Estimade Finish'),
			'COMPLAINTYPE'			=> $base->getLang('Type Complain'),
			'TITLE'					=> $base->getLang('Add Approval'),
		 	'CANCEL'  				=> $base->getLang('Batal'),
			'SUBMIT'  				=> $base->getLang('Simpan'),
			'VSCID'					=> $scid,
			'vuser'					=> $user,
		 ));
			
		$this->tpl = $tpl;
	}
	
	function sub_approval_add_Act($base)/*{{{*/
	{
	
		$update_id = $_SESSION['userdata']->pid;
		$scid = $this->get_var('scid');
		$user = $this->get_var('user');
		
		//$base -> db -> debug = true;	
		 
		if($user == 1)
		{
			$rec["is_approve_hod"]	= $this->get_var('approve');
			$rec["approve_id_hod"] = $update_id;
			$rec["approve_time_hod"] = time();
			$rec["approve_note_hod"] = $this->get_var('APPROVENOTE');
		}
		else if($user == 2)
		{
			$rec["is_approve_gm"]	= $this->get_var('approve');
			$rec["approve_id_gm"] = $update_id;
			$rec["approve_time_gm"] = time();
			$rec["approve_note_gm"] = $this->get_var('APPROVENOTE');
		}
		
		$sql = "select * from system_change  where  scid = $scid ";
		
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $rec);
		//$base -> db -> debug = false;	
		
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
			return;
		}
		else
		{
			die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.replace('?mod=input_extra_app_approve&cmd=approval_it&mode=1&user=".$user."&{MYSID}');window.close();</script>");
		}
		
		
       $this->tpl = $tpl;		
    }
    
//---------------------------------------------

function sub_project_list($base)/*{{{*/
  	{	
  		$tpl = $base->_get_tpl("legal_project_list.html");  		
  		$tpl->defineDynamicBlock('row');	    	
  		  		 
	    //$base->db->debug = true;
	    
	   
	   $fungsi_add=	'<image src="images/icon/add.png" border="0" title="Add Package" onclick="NewWindow(/?mod=package&cmd=paket_list&'.MYSID.',/Print_Invoice_Company_Bill/,600,800,/yes/);">';    
	    
	   $tpl->assign(array(
			'SID'   			=> MYSID
		
			));
	    
	    
	    $sql = "select a.project_name,a.notes,a.project_id,b.name,c.project_type
							from legal_project a 
							inner join cost_center b on (a.ccid=b.ccid)
							inner join legal_project_type c on (c.project_type_id = a.project_type_id)   
							where a.is_delete='f'";									
					
	    $class=="odd";
	    
	    //echo $sql;
	    
	    $rec = $base->dbquery($sql);
	    
	    if (!$rec->EOF) 
	    {
				while(!$rec->EOF)
				{		  
				  
				  //$fungsi = '<img src="images/icon/detail.png" border=0 align="absmiddle" onclick="window.location.replace(\?mod=package&cmd=display_paket_detail&paket_id='.$rec->fields['paket_id'].'&'.MYSID.'\)">';
				  $fungsi_open = '<a href="?mod=package&cmd=display_project&project_id='.$rec->fields['project_id'].'&'.MYSID.'"><image src="images/icon/open.png" border="0" title="Edit Detail"></a>';
				  //$fungsi_delete = '<a href="?mod=package&cmd=paket_delete&paket_id='.$rec->fields['paket_id'].'&'.MYSID.'" onclick = "if (! confirm(/Are you sure deleting package ->'.$rec->fields['paket_name'] .'/)) return false;" ><image src="images/icon/del.png" border="0" title="Delete Package"></a>';
				  
				  $tpl->assignDynamic('row',array(
			    				'VPROJECT' 			=> $rec->fields['project_name'],
			    				'VPROJECT_ID' 	=> $rec->fields['project_id'],
			    				'VNOTES' 				=> $rec->fields['notes'],
			    				'OPEN_DETAIL'		=> $fungsi_open,    			
			    				'DELETE'				=> $fungsi_delete,  
			    				'CLASS' 				=> $class,
			    				'SID'   				=> MYSID
			    			));			    			
			    			
			    if($class=="odd")
		    		$class = "even";
		    	elseif($class=="even")
		    		$class = "odd";	
	    		
	    		$tpl->parseConcatDynamic('row');	  				    				    	
		      
		      $rec->moveNext();
		      $no++;		
		     }			    
		  } 
	    
	   $this->tpl = $tpl;	
  
	}/*}}}*/


  //----------------------------------------
  
  function sub_project_type_update($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	
    	$type_id = $this->get_var('project_type_id');
    	$update_type = $this->get_var('update_type');
    	
    	if ($update_type=='add')
    	 {$title = 'ADD PROJECT TYPE';}
    	else $title = 'EDIT PROJECT TYPE';
    	
    	
    	$type_name = $this->get_var('project_type_name');
    	$user_id = $_SESSION['userdata']->pid;    	
    	
    	$tpl = $base->_get_tpl("legal_project_type_add.html");  
    	$tpl->defineDynamicBlock('row');
    	
    	$tpl->assign(array(
  			'SID' 							=> MYSID,
  			'VPROJECT_TYPE' 		=> $type_name,
  			'VTITLE'						=> $title,
  			'VUPDATE_TYPE'			=> $update_type,
  			'VPROJECT_TYPE_ID'	=> $type_id,
  			
  		));
    	
    	  		 
	    //$base->db->debug = true;
	    
	   
	   $fungsi_add=	'<image src="images/icon/add.png" border="0" title="Add Package" onclick="NewWindow(/?mod=package&cmd=paket_list&'.MYSID.',/Print_Invoice_Company_Bill/,600,800,/yes/);">';    
	    
	    
	    $sql = "select * from legal_project_type a ";									
					
	    $class=="odd";
	    
	    //echo $sql;
	    
	    $rec = $base->dbquery($sql);
	    
	    if (!$rec->EOF) 
	    {
				while(!$rec->EOF)
				{		  
				  
				  $fungsi_edit = '<a href="?mod=legal_input&cmd=project_type_update&update_type=edit&project_type_name='.$rec->fields['project_type'].'&project_type_id='.$rec->fields['project_type_id'].'&'.MYSID.'"><image src="images/icon/open.png" border="0" title="Edit Detail"></a>';
				  
				  $tpl->assignDynamic('row',array(
			    				'VPROJECT_TYPE' 		=> $rec->fields['project_type'],
			    				'VPROJECT_TYPE_ID' 	=> $rec->fields['project_type_id'],
			     				'OPEN_DETAIL'				=> $fungsi_edit,    			
			    				'DELETE'						=> $fungsi_delete,  
			    				'CLASS' 						=> $class,
			    				'SID'   						=> MYSID
			    			));			    			
			    			
			    if($class=="odd")
		    		$class = "even";
		    	elseif($class=="even")
		    		$class = "odd";	
	    		
	    		$tpl->parseConcatDynamic('row');	  				    				    	
		      
		      $rec->moveNext();
		      $no++;		
		     }			    
		  } 
			
			 $this->tpl = $tpl;	
			
  }/*}}}*/
  
  
  //----------------------------------------  
    
 function sub_project_type_update_act($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	
    	$type_id = $this->get_var('project_type_id');
    	$update_type = $this->get_var('update_type');
    	
    	$type_name = $this->get_var('project_type_name');
    	$user_id = $_SESSION['userdata']->pid;    	
    	    	
    	if ($update_type=='edit')
    	{
    		$sql = "update legal_project_type set project_type ='$type_name' ,create_id=$user_id, create_date = now()
    		        where project_type_id = $type_id ";
    		$rs=$base->dbQuery($sql);
			
				echo"<script language='javascript'>window.close();alert('Edited Project Type Saved');</script>";	
    	}
    	else
    	{
				
				$sql = "insert into legal_project_type (project_type,create_id,create_date) values ('$type_name',$user_id,now())";
				$rs=$base->dbQuery($sql);
			
				echo"<script language='javascript'>window.close();alert('New Project Type Saved');</script>";	
				
			}
			
			die("<script language=\"javascript\">window.location.replace('?mod=legal_input&cmd=project_type_update&update_type=add&".MYSID."');</script>");
	}		   
}

?>
