<?php
/**
 * antio <antio_7@yahoo.com>
@last Edited : Mon Oct 24 9:51:00 WIB 2012 by nurezio@gmail.com
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class Extra_App extends Modules
{
  var $tpl     = "";
  var $modname = "Extra Application";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function extra_app(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("extra_app: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("extra_app: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
        
		$tpl = $base->_get_tpl('module_flow_ss.html');
		$tpl->assign('IMG','images/extra_flow.png');
		$this->tpl =& $tpl;
  }/*}}}*/

  function sub_masterdata_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
			$base->getLang('IT') 				=> array('setup.png','?mod=input_extra_app&cmd=list_input_it&' . MYSID),
			$base->getLang('SS') 				=> array('setup.png','?mod=input_extra_app_ss&cmd=list_input_ss&' . MYSID),
			$base->getLang('Driver')			=> array('setup.png','?mod=input_extra_app_driver&cmd=driver&' . MYSID),
			$base->getLang('Setup')=>array('akses_aplikasi.png',
			array( 
				$base->getLang('Support Contact') 		=> '?mod=input_extra_app_setup&cmd=support_contact&' . MYSID,
            	$base->getLang('Location') 				=> '?mod=input_extra_app_setup&cmd=location&' . MYSID,
            	$base->getLang('Type') 					=> '?mod=input_extra_app_setup&cmd=type&' . MYSID,
            	$base->getLang('Complain Type') 		=> '?mod=input_extra_app_setup&cmd=complain_type&' . MYSID,
				)),
                      $base->getLang('Report')=>array('laporan.png',
              array(
                    	$base->getLang('Laporan User Akses Metrix') =>'?mod=masterdata_admin_report&cmd=report_user_access_matrix&' . MYSID,
			$base->getLang('Laporan User Akses Metrix (Per Group Akses)') =>'?mod=input_extra_app&cmd=link_report_user_access_matrix_group&' . MYSID,
              )),  
			
      	/*	$base->getLang('SPK SS')=>array('akses_aplikasi.png',
			array( 
				$base->getLang('SPK SS') 			  	=> '?mod=input_extra_app&cmd=list_input_ss&' . MYSID,
            	$base->getLang('Form Pengajuan Driver') => '?mod=input_extra_app&cmd=driver&' . MYSID,
				)),
			//$base->getLang('Driver') => '?mod=input_extra_app&cmd=driver&' . MYSID, gak jd disini by nurez
			$base->getLang('Approval HOD IT') => array('setup.png','?mod=input_extra_app_approve&cmd=approval_it&mode=1&user=1&' . MYSID),
			$base->getLang('Approval GM') => array('setup.png','?mod=input_extra_app_approve&cmd=approval_it&mode=1&user=2&' . MYSID),
      		$base->getLang('IT Support')=>array('setup.png',
			array( 
				$base->getLang('Temp IT List') 			=> '?mod=masterdata_admin&cmd=list_temp_it&' . MYSID,
				$base->getLang('Complain Asset List') 			=> '?mod=masterdata_admin&cmd=complain_list&' . MYSID,
				$base->getLang('Asset IT Maintenance List') 			=> '?mod=masterdata_admin&cmd=asset_it_maintenance&' . MYSID,
				$base->getLang('Asset Management') 			=> '?mod=masterdata_admin&cmd=asset_management&' . MYSID,
                $base->getLang('Asset Movement') => array('setup.png',
                    array(
						$base->getLang('Temporary Movement') => '?mod=masterdata_admin_movement&cmd=temp_movement_list&' . MYSID,
						$base->getLang('Permanent Movement') => '?mod=masterdata_admin_movement&cmd=permanent_movement_list&' . MYSID,
						)),
                $base->getLang('IT Consumable') => array('setup.png',
                    array(
						$base->getLang('Master') => '?mod=masterdata_admin_cs&cmd=cs_it_master&' . MYSID,
						$base->getLang('GRN') => '?mod=masterdata_admin_cs&cmd=cs_it_grn&' . MYSID,
						$base->getLang('Out') => '?mod=masterdata_admin_cs&cmd=cs_it_out&' . MYSID,
						)),*/
                /*$base->getLang('IT Check Up') => array('setup.png',
                    array(
						$base->getLang('Download') => '?mod=masterdata_admin_cu&cmd=download_cu_it&' . MYSID,
						$base->getLang('Upload') => '?mod=masterdata_admin_cu&cmd=upload_cu_it&' . MYSID,
						)),*/
                /*$base->getLang('IT Modification') => array('setup.png',  
                    array(
						$base->getLang('Modification Task') 	   => '?mod=masterdata_admin_modification&cmd=modification_list&mode=1&' . MYSID,
						$base->getLang('On Progress Modification') => '?mod=masterdata_admin_modification&cmd=modification_list&mode=2&' . MYSID,
						$base->getLang('Finish List') 			   => '?mod=masterdata_admin_modification&cmd=modification_list&mode=3&' . MYSID,
						$base->getLang('Pending and Cancel List')  => '?mod=masterdata_admin_modification&cmd=modification_list&mode=4&' . MYSID,
						)),*/
               /* $base->getLang('IT Back Up') => array('setup.png',
                    array(
						$base->getLang('Back Up List') => '?mod=masterdata_admin_backup&cmd=backup_list&' . MYSID,
						$base->getLang('Back Up New Item') => '?mod=masterdata_admin_backup&cmd=backup_new&' . MYSID,
						)),*/
				//$base->getLang('Report') 			=> '?mod=masterdata_admin&cmd=report_list&' . MYSID,
				
				// asset harusnya di atus di fixed asset (kalau tambah lagi ini jadinya banyak yg mesti diatur)
				
            	/*$base->getLang('Asset IT Maintenance') 	=> '?mod=masterdata_admin&cmd=asset_it_maintenance&' . MYSID,
            	$base->getLang('Asset Management') 			=> '?mod=masterdata_admin&cmd=asset_management&' . MYSID,
            	$base->getLang('Asset Movement') 			=> '?mod=masterdata_admin_movement&cmd=asset_movement&' . MYSID,
            	$base->getLang('IT Consumables') 			=> '?mod=masterdata_admin_cs&' . MYSID,
            	$base->getLang('IT Check Up') 				=> '?mod=masterdata_admin_cu&' . MYSID,*/
		/*		)),
				
      		$base->getLang('Support Service')=>array('setup.png',
			array( 
                $base->getLang('Asset List') 			=> '?mod=masterdata_asset_building&cmd=asset_list&' . MYSID,
                $base->getLang('Maintenance Asset List') => '?mod=masterdata_asset_building&cmd=maintenance_asset_list&' . MYSID,
                $base->getLang('Complain Asset List') => array('setup.png',
                    array(
						$base->getLang('User List') 	=> '?mod=masterdata_suportservice_complain&cmd=user_list_complain&' . MYSID,
						$base->getLang('Verified List') => '?mod=masterdata_suportservice_complain&cmd=ver_list_complain&' . MYSID,
						$base->getLang('Finish List') 	=> '?mod=masterdata_suportservice_complain&cmd=finish_list&' . MYSID,
						)),
				$base->getLang('Report') 			=> '?mod=masterdata_admin&cmd=report_list&' . MYSID,
				)),*/
			//$base->getLang('Change Patient List') => array('setup.png','?mod=input_extra_app&cmd=antrian_plasma&' . MYSID),
			);


    $this->set_topmenu($menus,$tpl);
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
	
	function sub_complain_type($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('itss_complain_type.html');
		$tpl->defineDynamicBlock('row');
		
		$carinama 			= $this->get_var('nama');
		$is_active 			= $this->get_var('is_active');
		$use_for 			= $this->get_var('use_for');
		
		$sql_cb = "SELECT 'Active' as is_active,'1' as is_active
					UNION ALL
					SELECT 'Not Active' as is_active,'2' as is_active";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbactive = $rs_cb->getmenu2('is_active',$is_active,true,false,0, 'class="textbox" ');	
		
		$sql_cb = "SELECT 'SS' as use_for,'1' as use_for
					UNION ALL
					SELECT 'IT' as use_for,'2' as use_for";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbfor = $rs_cb->getmenu2('use_for',$use_for,true,false,0, 'class="textbox" ');	
		
		$tpl->assign(array(
			'SID'           	=> MYSID,
			'TITLE'      		=> $base->getLang('Complain Type'),
			'Tipe'      		=> $base->getLang('Complain Type'),
			'Aktif'      		=> $base->getLang('Aktif'),
			'No'      			=> $base->getLang('No'),
			'cari'      		=> $base->getLang('Cari'),
			'Function'			=> $base->getLang('Function'),
			
			'VCARINAMA'			=> $carinama,
			'CMBAKTIF'			=> $cmbactive,
			'CMBFOR'			=> $cmbfor,
		));
				
		if($carinama!='') 			$sql_add .= " AND LOWER(type_desc) LIKE '%".strtolower($carinama)."%' ";
		if($is_active!='') 			$sql_add .= " AND active = '".$is_active."'";
		if($use_for!='') 			$sql_add .= " AND use_for = '".$use_for."'";
		
		$sql = "SELECT *
				FROM ss_complain_type
				WHERE 1=1 
						".$sql_add."
				ORDER BY use_for, type_desc";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="5">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		$ceklist = '<img src="images/ceklist.gif" />';

		while(!$rs->EOF)
		{
			if($rs->fields['active']!='1') // NOT ACTIVE
				$vclass = 'red';
			else							// ACTIVE
			{
				if($rs->fields['use_for'] == 1) // SS
					$vclass = 'pink';
				else							// IT
					$vclass = 'green';
			}
			
			$tpl->assignDynamic('row',array(
				'VNo' 					=> $no++,
				'TYPEID'				=> $rs->fields['type_id'],
				'VCTYPE' 				=> $rs->fields['type_desc'],
				'VFOR' 					=> ($rs->fields['use_for'] == 1) ? 'SS' : 'IT',
				'VCLASS'				=> $vclass,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_complain_type_add($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('itss_complain_type_add.html');
		
		$type_id =  $this->get_var('type_id');
		
		if($type_id!='')
		{
			$rs_sc = $base->dbquery("SELECT *
									FROM ss_complain_type
									WHERE type_id = ".$type_id);
									
			$type_desc 			= $rs_sc->fields['type_desc'];
			$active 			= $rs_sc->fields['active'];
			$use_for 			= $rs_sc->fields['use_for'];
		}
								
		$tpl->assign(array(
			'TITLE'      		=> $base->getLang('Form Complain Type'),
			'TYPEID'			=> $type_id,
			'SID'           	=> MYSID,
			'Simpan'      		=> $base->getLang('Simpan'),
			'Tutup'      		=> $base->getLang('Tutup'),
			
			'VTYPEDESC'			=> $type_desc,
			'VDESCRIPTION'		=> $description,
			'CHKSS'				=> ($use_for=='1' || $use_for =='') ? 'checked="checked"' : '',
			'CHKIT'				=> ($use_for=='2') ? 'checked="checked"' : '',	
			'CHKACTIVE'			=> ($active=='1' || $is_active=='') ? 'checked="checked"' : '',
			'CHKNOTACTIVE'		=> ($active=='2') ? 'checked="checked"' : '',	
		));
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_complain_type_act($base)/*{{{*/
  	{
		//print_r($this->P);		
		$type_id = $this->get_var('type_id');
		
		$record2 = array(
			'type_desc'    => $this->get_var('type_desc'),
			'active'       => $this->get_var('active'),
			'use_for'		=> $this->get_var('use_for'),
		);
		
		if($type_id == '')  // add
		{
			$sql = "SELECT * FROM ss_complain_type WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record2);
		}
		else //edit
		{
			$sql = "SELECT * FROM ss_complain_type WHERE type_id = ".$type_id;
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $record2);
		}
		
		//die($sqli);
		
		if($sqli!='')
			$ok = $base->dbquery($sqli);
					
		if($ok)
			die('<script>alert("'.$base->getLang('Data Sudah disimpan').'"); window.opener.location.reload(); window.close();</script>');
		else
			die('<script>alert("'.$base->getLang('Data GAGAL disimpan').'"); window.opener.location.reload(); window.close();</script>');
	}/*}}}*/
	
	function sub_type($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('itss_type.html');
		$tpl->defineDynamicBlock('row');
		
		$carinama 			= $this->get_var('nama');
		
		$tpl->assign(array(
			'SID'           	=> MYSID,
			'TITLE'      		=> $base->getLang('Tipe'),
			'No'      			=> $base->getLang('No'),
			'Tipe'      		=> $base->getLang('Tipe'),
			'Description'      	=> $base->getLang('Deskripsi'),
			'cari'      		=> $base->getLang('Cari'),
			'Function'			=> $base->getLang('Function'),
			
			'VCARINAMA'			=> $carinama,
		));
				
		if($carinama!='') 			$sql_add .= " AND LOWER(name) LIKE '%".strtolower($carinama)."%' ";
		
		$sql = "SELECT *
				FROM asset_it_type
				WHERE 1=1 
						".$sql_add."
				ORDER BY name";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="5">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		$ceklist = '<img src="images/ceklist.gif" />';

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNo' 					=> $no++,
				'AITID'					=> $rs->fields['aitid'],
				'VLOCATION' 			=> $rs->fields['name'],
				'VDESCRIPTION' 			=> $rs->fields['description'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_type_add($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('itss_type_add.html');
		
		$aitid =  $this->get_var('aitid');
		
		if($aitid!='')
		{
			$rs_sc = $base->dbquery("SELECT *
									FROM asset_it_type
									WHERE aitid = ".$aitid);
									
			$type 			= $rs_sc->fields['name'];
			$description 		= $rs_sc->fields['description'];
		}
								
		$tpl->assign(array(
			'TITLE'      		=> $base->getLang('Form Type'),
			'AITID'				=> $aitid,
			'SID'           	=> MYSID,
			'Description'      	=> $base->getLang('Deskripsi'),
			'Simpan'      		=> $base->getLang('Simpan'),
			'Tutup'      		=> $base->getLang('Tutup'),
			
			'VTYPE'				=> $type,
			'VDESCRIPTION'		=> $description,
		));
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_type_act($base)/*{{{*/
  	{
		//print_r($this->P);		
		$aitid = $this->get_var('aitid');
		
		$record2 = array(
			'name'          	=> $this->get_var('name'),
			'description'       => $this->get_var('description'),
		);
		
		if($aitid == '')  // add
		{
			$sql = "SELECT * FROM asset_it_type WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record2);
		}
		else //edit
		{
			$sql = "SELECT * FROM asset_it_type WHERE aitid = ".$aitid;
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $record2);
		}
		
		//die($sqli);
		
		if($sqli!='')
			$ok = $base->dbquery($sqli);
					
		if($ok)
			die('<script>alert("'.$base->getLang('Data Sudah disimpan').'"); window.opener.location.reload(); window.close();</script>');
		else
			die('<script>alert("'.$base->getLang('Data GAGAL disimpan').'"); window.opener.location.reload(); window.close();</script>');
	}/*}}}*/
	
	function sub_location($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('itss_location.html');
		$tpl->defineDynamicBlock('row');
		
		$carinama 			= $this->get_var('nama');
		$floor				= $this->get_var('floor');
		$is_active 			= $this->get_var('is_active');
				
		$sql_cb = "SELECT DISTINCT floor, floor FROM location ORDER BY floor";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbfloor = $rs_cb->getmenu2('floor',$floor,true,false,0, 'class="textbox" ');	
		
		$sql_cb = "SELECT 'Active' as is_active,'t' as is_active
					UNION ALL
					SELECT 'Not Active' as is_active,'f' as is_active";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbactive = $rs_cb->getmenu2('is_active',$is_active,true,false,0, 'class="textbox" ');	
		
		$tpl->assign(array(
			'SID'           	=> MYSID,
			'TITLE'      		=> $base->getLang('Lokasi'),
			'No'      			=> $base->getLang('No'),
			'Location'      	=> $base->getLang('Location'),
			'Description'      	=> $base->getLang('Deskripsi'),
			'Floor'      		=> $base->getLang('Floor'),
			'Function'      	=> $base->getLang('Function'),
			'cari'      		=> $base->getLang('Cari'),
			'Aktif'				=> $base->getLang('Aktif'),
			
			'CMBFLOOR'			=> $cmbfloor,
			'VCARINAMA'			=> $carinama,
			'CMBAKTIF'			=> $cmbactive,
		));
				
		if($carinama!='') 			$sql_add .= " AND LOWER(name) LIKE '%".strtolower($carinama)."%' ";
		if($floor!='') 				$sql_add .= " AND LOWER(floor) = '".strtolower($floor)."' ";
		if($is_active!='') 			$sql_add .= " AND is_active = '".$is_active."'";
		
		$sql = "SELECT *
				FROM location
				WHERE 1=1 
						".$sql_add."
				ORDER BY name";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="5">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		$ceklist = '<img src="images/ceklist.gif" />';

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNo' 					=> $no++,
				'LID'					=> $rs->fields['lid'],
				'VLOCATION' 			=> $rs->fields['name'],
				'VDESCRIPTION' 			=> $rs->fields['description'],
				'VFLOOR' 				=> $rs->fields['floor'],
				'VCLASS'				=> ($rs->fields['is_active']=='f') ? 'class="red"' : '',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_location_add($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('itss_location_add.html');
		
		$lid =  $this->get_var('lid');
		
		if($lid!='')
		{
			$rs_sc = $base->dbquery("SELECT *
									FROM location
									WHERE lid = ".$lid);
									
			$location 			= $rs_sc->fields['name'];
			$description 		= $rs_sc->fields['description'];
			$floor 				= $rs_sc->fields['floor'];
			$is_active 			= $rs_sc->fields['is_active'];
		}
								
		$tpl->assign(array(
			'TITLE'      		=> $base->getLang('Form Location'),
			'LID'				=> $lid,
			'SID'           	=> MYSID,
			'Location'      	=> $base->getLang('Location'),
			'Description'      	=> $base->getLang('Deskripsi'),
			'Floor'      		=> $base->getLang('Floor'),
			'Simpan'      		=> $base->getLang('Simpan'),
			'Tutup'      		=> $base->getLang('Tutup'),
			'Aktif'				=> $base->getLang('Aktif'),
			
			'VLOCATION'			=> $location,
			'VDESCRIPTION'		=> $description,
			'VFLOOR'			=> $floor,
			'CHKACTIVE'			=> ($is_active=='t' || $is_active=='') ? 'checked="checked"' : '',
			'CHKNOTACTIVE'		=> ($is_active=='f') ? 'checked="checked"' : '',			
		));
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_location_act($base)/*{{{*/
  	{
		//print_r($this->P);		
		$lid = $this->get_var('lid');
		
		$record2 = array(
			'name'          	=> $this->get_var('name'),
			'description'       => $this->get_var('description'),
			'floor'          	=> $this->get_var('floor'),
			'is_active'   		=> $this->get_var('is_active','t'),
		);
		
		if($lid == '')  // add
		{
			$sql = "SELECT * FROM location WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record2);
		}
		else //edit
		{
			$sql = "SELECT * FROM location WHERE lid = ".$lid;
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $record2);
		}
		
		//die($sqli);
		
		if($sqli!='')
			$ok = $base->dbquery($sqli);
					
		if($ok)
			die('<script>alert("'.$base->getLang('Data Sudah disimpan').'"); window.opener.location.reload(); window.close();</script>');
		else
			die('<script>alert("'.$base->getLang('Data GAGAL disimpan').'"); window.opener.location.reload(); window.close();</script>');
	}/*}}}*/
	
	function sub_support_contact($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('support_contact.html');
		$tpl->defineDynamicBlock('row');
		
		$divisi 			= $this->get_var('divisi');
		$is_active 			= $this->get_var('is_active');
		$carinama 			= $this->get_var('nama');
		$is_notif_it        = $this->get_var('is_notif_it','f');
		$is_notif_ss        = $this->get_var('is_notif_ss','f');
		$is_notif_driver    = $this->get_var('is_notif_driver','f');
		
		$sql_cb = "SELECT 'IT' as divisi,'IT' as divisi
					UNION ALL
					SELECT 'SS' as divisi,'SS' as divisi
					UNION ALL
					SELECT 'Driver' as divisi,'Driver' as divisi";
		
		$rs_cb = $base->dbquery($sql_cb);
		$cmbbagian = $rs_cb->getmenu2('divisi',$divisi,true,false,0, 'class="textbox" ');	
		
		$sql_cb = "SELECT 'Active' as is_active,'t' as is_active
					UNION ALL
					SELECT 'Not Active' as is_active,'f' as is_active";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbactive = $rs_cb->getmenu2('is_active',$is_active,true,false,0, 'class="textbox" ');	
		
		$tpl->assign(array(
			'SID'           	=> MYSID,
			'TITLE'      		=> $base->getLang('Support Contact'),
			'No'      			=> $base->getLang('No'),
			'Nama'      		=> $base->getLang('Nama'),
			'Phone'      		=> $base->getLang('Phone'),
			'Notification'      => $base->getLang('Notification'),
			'Function'      	=> $base->getLang('Function'),
			'IT'      			=> $base->getLang('IT'),
			'SS'      			=> $base->getLang('SS'),
			'DRIVER'      		=> $base->getLang('Driver'),
			'Bagian'			=> $base->getLang('Bagian'),
			'Aktif'				=> $base->getLang('Aktif'),
			'cari'				=> $base->getLang('Cari'),
			'CHKIT'				=> ($is_notif_it == 'true') ? 'checked="checked"' : '',
			'CHKSS'				=> ($is_notif_ss == 'true') ? 'checked="checked"' : '',
			'CHKDRIVER'			=> ($is_notif_driver == 'true') ? 'checked="checked"' : '',
			'CMBBAGIAN'			=> $cmbbagian ,
			'CMBAKTIF'			=> $cmbactive,
			'VCARINAMA'			=> $carinama,
		));
				
		if($divisi!='') 			$sql_add .= " AND a.divisi = '".$divisi."' ";
		if($is_active!='') 			$sql_add .= " AND a.is_active = '".$is_active."'";
		if($carinama!='') 			$sql_add .= " AND LOWER(b.name_real) LIKE '%".strtolower($carinama)."%' ";
		
		if($is_notif_it	=='true') 		$sql_add .= " AND a.is_notif_it = 't' ";
		if($is_notif_ss	=='true') 		$sql_add .= " AND a.is_notif_ss = 't' ";
		if($is_notif_driver	=='true') 	$sql_add .= " AND a.is_notif_driver = 't' ";
		
		$sql = "SELECT a.*, b.name_real 
				FROM support_contact a, person b
				WHERE 1=1 AND a.pid = b.pid
						".$sql_add."
				ORDER BY a.divisi, b.name_real ";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		$ceklist = '<img src="images/ceklist.gif" />';

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNo' 					=> $no++,
				'VNama' 				=> $rs->fields['name_real'],
				'VPhone' 				=> $rs->fields['phone'],
				'VEmail' 				=> $rs->fields['email'],
				'VBagian' 				=> $rs->fields['divisi'],
				'VNotificationIT' 		=> ($rs->fields['is_notif_it']=='t') ? $ceklist : '',
				'VNotificationSS' 		=> ($rs->fields['is_notif_ss']=='t') ? $ceklist : '',
				'VNotificationDRIVER' 	=> ($rs->fields['is_notif_driver']=='t') ? $ceklist : '',
				'VFunction' 			=> '',
				'SCID'					=> $rs->fields['scid'],
				'VCLASS'				=> ($rs->fields['is_active']=='f') ? 'class="red"' : '',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_support_contact_add($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('support_contact_add.html');
		$empid = $this->get_var('empid');
		$scid =  $this->get_var('scid');
		
		if($scid!='')
		{
			$rs_sc = $base->dbquery("SELECT *
									FROM support_contact
									WHERE scid = ".$scid);
									
			$empid 				= $rs_sc->fields['empid'];
			$phone 				= $rs_sc->fields['phone'];
			$email 				= $rs_sc->fields['email'];
			$divisi 			= $rs_sc->fields['divisi'];
			$is_notif_it        = $rs_sc->fields['is_notif_it'];
			$is_notif_ss        = $rs_sc->fields['is_notif_ss'];
			$is_notif_driver    = $rs_sc->fields['is_notif_driver'];
			$is_active 			= $rs_sc->fields['is_active'];
		}
				
		if($this->get_var('empid')!='') // untuk yng pilih emp
		{
			$rs_emp = $base->dbquery("SELECT * FROM emp a, person b
									WHERE a.pid = b.pid AND a.empid = ".$this->get_var('empid'));
			$empid 	= $rs_emp->fields['empid'];
			$phone 	= $rs_emp->fields['mobile_nr'];
			$email 	= $rs_emp->fields['email'];
			$divisi = $rs_emp->fields['bagian'];
		}
						
		$sql_cb = "SELECT b.name_real, a.empid
					FROM emp a, person b
					WHERE a.pid = b.pid AND b.is_dead IS NOT TRUE AND b.is_doctor IS NOT TRUE AND b.is_nurse IS NOT TRUE
							AND a.is_discharged IS NOT TRUE
					ORDER BY b.name_real";
		
		$rs_cb = $base->dbquery($sql_cb);			
		/*
		if($scid !='')
			$cmbnama = $rs_cb->getmenu2('empid',$empid,false,false,0, 'class="textbox" ');	
		else*/
		
		$cmbnama = $rs_cb->getmenu2('empid',$empid,false,false,0,
							'class="textbox" onchange="window.location.replace(\'?mod=input_extra_app_noheader&cmd=support_contact_add&scid='.$scid.'&empid=\'+this.value+\'\');"');	
						
		$sql_cb =  "SELECT 'IT' as divisi,'IT' as divisi
					UNION ALL
					SELECT 'SS' as divisi,'SS' as divisi
					UNION ALL
					SELECT 'Driver' as divisi,'Driver' as divisi";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbbagian = $rs_cb->getmenu2('divisi',$divisi,false,false,0, 'class="textbox" ');		
				
		$tpl->assign(array(
			'TITLE'      		=> $base->getLang('Form Support Contact'),
			'Nama'      		=> $base->getLang('Nama'),
			'Phone'      		=> $base->getLang('Phone'),
			'Notification'      => $base->getLang('SMS Notification'),
			'Bagian'			=> $base->getLang('Bagian'),
			'Simpan'			=> $base->getLang('Simpan'),
			'Tutup'				=> $base->getLang('Tutup'),
			'SCID'				=> $scid,
			'CMBNAMA'			=> $cmbnama,
			'VPHONE'			=> $phone,
			'VEMAIL'			=> $email,
			'CMBBAGIAN'			=> $cmbbagian,
			'CHKIT'				=> ($is_notif_it=='t') ? 'checked="checked"' : '',
			'CHKSS'				=> ($is_notif_ss=='t') ? 'checked="checked"' : '',
			'CHKDRIVER'			=> ($is_notif_driver=='t') ? 'checked="checked"' : '',
			'CHKACTIVE'			=> ($is_active=='t' || $is_active=='') ? 'checked="checked"' : '',
			'CHKNOTACTIVE'		=> ($is_active=='f') ? 'checked="checked"' : '',			
		));
		
		$this->tpl =& $tpl;
	}/*}}}*/
  
	function sub_support_contact_act($base)/*{{{*/
  	{
		//print_r($this->P);		
		$scid = $this->get_var('scid');
		
		$pid = $base->dbgetone("SELECT pid FROM emp WHERE empid = ".$this->get_var('empid'));
		
		$record2 = array(
			'empid'          	=> $this->get_var('empid'),
			'pid'          		=> $pid,
			'phone'          	=> $this->get_var('phone'),
			'email'          	=> $this->get_var('email'),
			'divisi'          	=> $this->get_var('divisi'),
			'is_notif_it'       => $this->get_var('is_notif_it','f'),
			'is_notif_ss'       => $this->get_var('is_notif_ss','f'),
			'is_notif_driver'   => $this->get_var('is_notif_driver','f'),
			'is_active'   		=> $this->get_var('is_active','t'),
		);
		
		if($scid == '')  // add
		{
			$sql = "SELECT * FROM support_contact WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $record2);
		}
		else //edit
		{
			$sql = "SELECT * FROM support_contact WHERE scid = ".$scid;
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getUpdateSql($rs, $record2);
		}
		
		//die($sqli);
		
		if($sqli!='')
			$ok = $base->dbquery($sqli);
					
		if($ok)
			die('<script>alert("'.$base->getLang('Data Sudah disimpan').'"); window.opener.location.reload(); window.close();</script>');
		else
			die('<script>alert("'.$base->getLang('Data GAGAL disimpan').'"); window.opener.location.reload(); window.close();</script>');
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
//---------------------------
function sub_start1($base)/*{{{*/
	                { 	
				$base->db -> debug = true;
				$regpid=$this->get_var('regpid');
				$date4 = date("Y-m-d  H:i:s"); 
				$userid =$_SESSION['userdata']->login_id;

				$cekgenid = $base->dbgetOne("select genid from general where regpid= $regpid");
				

				if ($cekgenid !=''){ echo "data udh keinput";} else {
				$genid = $base->dbgetOne("select MAX(genid)+1 as max from general");
				$sql2 = "insert into general (genid,create_time,create_id,regpid) values ($genid,'$date4','$userid',$regpid) ";
				$rs2 = $base->dbquery($sql2);}
				
			
                                die('<script language="javascript">
			           
			                window.close();
		                </script>');

	                }

///======================================
//unutk ubah jadwal dokter

//======================================
//refdok bwt di menu raadiologi by nurez
function sub_reles($base)/*{{{*/
  {
//-745 ref dokter test : attila : -236
    		$romid = $this->get_var('romid');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon1&cmd=reles1' method='post'>
                <input type='text' name='login' value='' class='textbox' placeholder='username only'> 
                <input type='submit' name='submit' value='release' class='buttons'>
                </form>username ex: nameuser / fluser / druser /nsuser<br>menu ini mengaktifkan password yang expired lebih dari 3bln. tanpa mengganti pass lama anda<br><br>";
		                echo "release your userid ? : $valergy";
                $this->tpl = $tpl;
  }/*}}}*/
function sub_reles1($base)/*{{{*/
	                { 	
				//$base->db -> debug = true;
				$loginid=$this->get_var('login');
				$date4 = date("Y-m-d  H:i:s",time()); 

				$sql2 = "update web_users set  change_pass_time = '$date4', is_lock = 'f' where login_name= '$loginid'";
				$rs2 = $base->dbquery($sql2);
				
				echo "done. user <b>$loginid</b> has release.please relogin";
                               
	
		

	                }

///======================================
//unutk ubah jadwal dokter
function sub_nurez($base)/*{{{*/
  {
    		$sql = "update doctor_schedule set  start_hour = 14 where dsid=1988";
                $rs = $base->dbquery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec);
		echo $sql;
    
  }/*}}}*/
//by nurez dsid=1988 buat dr.diana
	
 
	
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
		
		$sqllocation = "select 'Lantai ' || a.floor || ' - ' || a.name as name,a.lid as kode_loc from location a where a.is_active='t' order by floor,name";	
		$lo = $base -> dbQuery($sqllocation);
		$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
			
		$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a";
		$ty = $base -> dbQuery($sqltype);
		$type = $ty-> getMenu2('kode_type',$this ->get_var('kode_type'),true,false,0,'class="textbox"');
			
		
	    	$sql = "select type_desc,type_desc from ss_complain_type where use_for = 2 AND active = 1 order by type_desc";
		$rs_type = $base -> dbQuery($sql);
		$complain_type = $rs_type -> getMenu2('COMPLAINNOTE',$this ->get_var('COMPLAINNOTE'),true,false,0,'class="textbox"');
	  	
		$tgl = $this->get_var('tgl_operasi_h',date('d-m-Y')); // andri faj
			
		$tpl->assign(array(
		 		'VLOCATION' => $loc,
				'VTYPE' => $type,
				'TITLE' 	=>  $base->getLang('Add Complain IT'),
				'yes_checked' => ($this->P['cito']=='true') ? 'checked':'',
				'no_checked' => ($this->P['cito']=='false') ? 'checked':'',
				'YA' => $base->getLang('Ya'),
				'TIDAK' => $base->getLang('No'),
				'ctimecomplain' => date('H:i',time()),
				'cdatecomplain' => $tgl,
				'VCOMPLAINTYPE'	=> $complain_type,
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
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
		// $base->db->beginTrans();
		// $base->db->debug = true;
				
		require_once "classes/Swift/Swift.php";
	    require_once "classes/Swift/Swift/Connection/SMTP.php";
			 
		//$swift =& new Swift(new Swift_Connection_SMTP("192.168.0.13"));
		$mst_dir = "./upload_file/complain/";
		 	
		$update_id = $_SESSION['userdata']->pid;
			
		//$date = split('-', $this->get_var('datecomplain'));
		//$time = split(':',$this->get_var('timecomplain')) ;
		//$datecomplain = mktime($time[0],$time[1],0,$date[1],$date[0],$date[2]);

		$datecomplain = $this->get_var('datecomplain').' '.date("H:i:s",time());
		$datecreate = date("d-m-Y  H:i:s",time());
		
		$rec["complain"]	= $this->P['COMPLAINNOTE'];
		$rec["is_cito"]		= $this->get_var('cito');
		$rec["ket"]			= $this->get_var('vket');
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
		
		$message = " Dear, \n Terdapat Perbaikan/keluhan baru sebagai berikut : \n\n 1. Tanggal 	: ". $datecomplain. "\n 2. Complain	: ".  $this->P['COMPLAINNOTE'] ."\n 3. Lokasi		: ".  $loc->fields['name'] ." / ".  $loc->fields['floor'] ."\n 4. Type		: ".$type." \n 5. User		: ". $person ."\n Mohon untuk Segera Ditindak lanjuti. \n\n\n Terima Kasih "	;
		
		$messagea =& new Swift_Message("Another Complain",$message);
		$recipients =& new Swift_RecipientList();
				
		// get penerima
		$rs_penerima = $base->dbquery("SELECT * FROM support_contact WHERE is_notif_it = 't'");
		
		$email_cc = array();
		$nomer_hp = array();
		
		while(!$rs_penerima->EOF)
		{
			if($rs_penerima->fields['phone']!='')
				$nomer_hp[] = $rs_penerima->fields['phone'];
				
			if($rs_penerima->fields['email']!='')
				$email_cc[] = $rs->fields['email'];

			$rs_penerima->movenext();
		}
		
		$recipients->addTo("it@dianharapan.com");
		$recipients->addCc($email_cc);
		
	 	if(!$recipients->null)
		{		/*echo "<pre>";
				print_r($recipients);
				print_r($messagea);
				echo "</pre>";*/
				// if ($swift->send($messagea, $recipients, "complain-dh@dianharapan.com")) echo "Sent";
				// else echo "Failed send mail";
		}// Send
		
		$msg = $this->P['COMPLAINNOTE']." di ". $loc->fields['name']." oleh " .$person;
		
		//$nomer_hp[] = '08567974000'; //miki		
		//$nomer_hp[] = '08119891490'; //hp IT
		
		if(!empty($nomer_hp))
		{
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
			  //die("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
			  system("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
			}				
		}
		
		if(isset($_FILES['upload_file']))
		{
			$tiid = $base->dbGetOne("SELECT tiid from temp_it where frompid=$update_id and  create_time = '$datecreate' ");
			
			$namafile = $prid. $_FILES['upload_file']['name'];
			if($_FILES['upload_file']['error']!=4){
				if(copy($_FILES['upload_file']['tmp_name'], $mst_dir.$namafile))
				{
					$sql1 = "update temp_it set file_name = '$namafile'  WHERE tiid = $tiid ";
					$base->dbquery($sql1);
				}
			}
			
			die("<script language>
					alert('".$base->getLang('Data sudah disimpan')."');
					window.opener.location.replace('?mod=input_extra_app&cmd=list_input_it&".MYSID."');
					window.close();
				</script>");
			
		}
		else
		{
			die("<script language>
					alert('".$base->getLang('Data sudah disimpan')."');
					window.opener.location.replace('?mod=input_extra_app&cmd=list_input_it&".MYSID."');
					window.close();
				</script>");
		}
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
		
		$complain = $this->get_var('complain');		
		$kode_loc = $this->get_var('kode_loc');		
		$kode_type = $this->get_var('kode_type');		
		$type_id = $this->get_var('type_id');		
		$cito = $this->get_var('cito');	
		$mycomplain	= $this->get_var('mycomplain', 2);	
		$status = $this->get_var('status',5);
			
		$tgl1 = $this->get_var('tgl1');		
		$tgl2 = $this->get_var('tgl2');	
		
		if($kode_loc!='')
			$addsql .= 'and c.lid = '.$kode_loc;
			
		if($kode_type!='')
			$addsql .= 'and a.aitid = '.$kode_type;
			
		if($type_id!='')
			$addsql .= 'and lower(a.complain) = (select lower(type_desc) FROM ss_complain_type WHERE type_id= '.$type_id.")";
		
		if($cito!='')
			$addsql .= " and a.is_cito = '".$cito."' ";
			
		if($complain!='')
			$addsql .= " and LOWER(a.complain) like '%".strtolower($complain)."%' ";
			
		if($mycomplain == 2)
			$addsql .= " and a.create_id = ".$_SESSION['userdata']->pid." ";
		
		if($status==1) // unread
			$addsql .= " and a.is_read = 'f' ";
		if($status==2) // read
			$addsql .= " and a.is_read = 't' ";
		if($status==3) // disable
			$addsql .= " and a.is_del = 't' ";
		if($status==4) // finish		
			$addsql .= " and a.is_finish = 't' ";
		if($status==5) // finish		
			$addsql .= " and coalesce(a.is_finish,'f') != 't' and a.is_del != 't' ";
		
		if($tgl1!= '')
			$addsql .= " and DATE(a.create_time) >= '".$tgl1."' ";
		if($tgl2!= '')
			$addsql .= " and DATE(a.create_time) <= '".$tgl2."' ";		
			
		$sql = 'select a.*,
						b.name_real,
						c.name as loc,
						c.floor as floor,
						d.name as type,
						c.lid,
						d.aitid,
						e.name_real as pic,
						f.name_real as pic_finish,
						h.name_real as pic_verify
				from temp_it a 
					 LEFT JOIN person b ON a.create_id = b.pid
					 LEFT JOIN location c ON  a.lid = c.lid 
					 LEFT JOIN asset_it_type d ON a.aitid = d.aitid
					 LEFT JOIN person e ON a.delid = e.pid
					 LEFT JOIN person f ON a.finishid = f.pid
					 LEFT JOIN person h ON a.verifyid = h.pid
				where 1 = 1
						'. $addsql .' 
				order by a.create_time desc';
		
		//echo '<pre>'.$sql.'</pre>';
		
		$this->_fill_list_input_it($base, $sql);
	}
	
	function _fill_list_input_it(&$base, $sql) 
	{
		$dp = new dateparse;
		$is_excel=$this->get_var('is_excel');
		
		if ($is_excel == '1') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=complain_IT.'.xls);
			$tpl=$base->_get_tpl('list_input_it_excel.html');
			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('list_input_it.html');
		}
		
      	$tpl->defineDynamicBlock(array('row'));
        
		if ($is_excel != '1') 
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}	
					
			foreach($this->Q as $k => $v)
			{
				if($k!='row' && $k!='mod' && $k!='cmd')
				$add_link .= "&".$k."=".$v;
			}	
					
			$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$p = new TeraNavbar($base);
			$p->show_page_num=true;
			$rs = $p->Execute($sql,'25','25');
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				 $l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		else
			$rs = $base->dbquery($sql);
			
		$tgl1 = $this->get_var('tgl1');		
		$tgl2 = $this->get_var('tgl2');		
		$complain = $this->get_var('complain');		
		$kode_loc = $this->get_var('kode_loc');		
		$kode_type = $this->get_var('kode_type');		
		$type_id = $this->get_var('type_id');	
		$mycomplain	= $this->get_var('mycomplain', 1);	
	
		$sqllocation = "select 'Lantai ' || a.floor || ' - ' || a.name as name,a.lid as kode_loc from location a order by floor,name";	
		$lo = $base -> dbQuery($sqllocation);
		$loc = $lo -> getMenu2('kode_loc',$kode_loc,true,false,0,'class="textbox"');
		
		$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a ORDER BY a.name ";
		$ty = $base -> dbQuery($sqltype);
		$type = $ty-> getMenu2('kode_type',$kode_type,true,false,0,'class="textbox"');
		
		$sqlcito = "select 'Urgent','t' 
					UNION ALL
					select 'Bukan Urgent','f' ";
				
		$rscito = $base -> dbQuery($sqlcito);
		$cito = $rscito-> getMenu2('cito',$this ->get_var('cito'),true,false,0,'class="textbox"');
		
		$sqlcito = "select 'ALL','6' 
					UNION ALL
					select 'Un-Done','5' 
					UNION ALL
					select 'Un-Read','1' 
					UNION ALL
					select 'Read','2' 
					UNION ALL
					select 'Verified','7' 
					UNION ALL
					select 'Disable','3' 
					UNION ALL
					select 'Finish','4' ";
		$rscito = $base -> dbQuery($sqlcito);
		$cmb_status = $rscito-> getMenu2('status',$this->get_var('status', 5),false,false,0,'class="textbox"');
		
		$sqltype = "select type_desc as name,a.type_id as type 
					from ss_complain_type a 
					WHERE active = 1 AND use_for = 2
					ORDER BY a.type_desc ";
		$rstype = $base->dbQuery($sqltype);
		$cmbtype = $rstype->getMenu2('type_id',$type_id,true,false,0,'class="textbox"');
		
        $tpl->assign(array(
            'TITLE'      => $base->getLang('Complain/Request IT'),
            'Cari'      => $base->getLang('Cari'),
			'Sampai'	=> $base->getLang('<strong>s/d</strong>'),
			'VTGL1'		=> $tgl1,
			'VTGL2'		=> $tgl2,
			'CBTYPE'	=> $type,
			'CBLOKASI'	=> $loc,
			'CBCITO'	=> $cito,
			'VCOMPLAIN'	=> $complain,
			'CBSTATUS'	=> $cmb_status,
			'CMBCOMPLAINTYPE'	=> $cmbtype,
			'chkall'	=> ($mycomplain==1) ? 'checked' : '',
			'chkmyc'	=> ($mycomplain==2) ? 'checked' : '',
            'MYSID'		=> MYSID,
         ));
		 
		$a = 1;
		
		$page = $this->get_var('row');
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data Kosong').'</td></tr>');
			
		while (!$rs->EOF)
		{			
			if($rs->fields['is_cito'] == 't')
				$cito = '<b> URGENT </b>';
			else
				$cito = '';
						
			$vclass = "";
			
			if($rs->fields['is_read']=='f')
			{
				$bgstatus = "class='yellow'";
				$status = "UnRead";
			}
			
			if($rs->fields['is_read']=='t')
			{
				$bgstatus = "class='purple'";
				$status = "Read";
			}
			
			$spk = "";
			if($rs->fields['is_verify']=='t')
			{
				$bgstatus = "class='blue'";
				$status = "Verified";
				// kalau sudah verify baru bisa print spk
				$spk = '<br><a href="?mod=extra_app_popup&cmd=print_spk&menu=it&tiid='.$rs->fields['tiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'Confim\',\'700\',\'550\',\'yes\');return false;">[SPK]</a>';
			}
			
			if($rs->fields['is_del']=='t')
			{
				$bgstatus = "class='pink'";
				$status = "Disabled";
				$vclass = "class='pink'";
			}
			
			if($rs->fields['is_finish']=='t')
			{
				$bgstatus = "class='green'";
				$status = "Finish";
				$vclass = "class='green'";
			}
			
			// default
			$respond = 'No Response';
			
			if($rs->fields['is_verify']=='t')
				$respond = '<strong><u><em>Verify By :</em></u></strong> '.$rs->fields['pic_verify'].'<br />
			<strong><u><em>Work Note : </em></u></strong><br />'.nl2br($rs->fields['work_note']);
				
			if($rs->fields['is_del']=='t')
				$respond = '<strong><u><em>PIC :</em></u></strong> '.$rs->fields['pic'].'<br />
			<strong><u><em>{Respon} : </em></u></strong><br />'.nl2br($rs->fields['del_reason']);
			
			if($rs->fields['is_finish']=='t')
				$respond = '<strong><u><em>PIC :</em></u></strong> '.$rs->fields['pic_finish'].'<br />
			<strong><u><em>{Respon} : </em></u></strong><br />'.nl2br($rs->fields['finish_response']);
						
			if($rs->fields['is_del']=='t' || $rs->fields['is_finish']=='t')
			{
				$result = ($rs->fields['is_del']=='t') ? 'disabled' : 'finish';
				$ureminder = '<a onclick="alert(\'This Complain already '.$result.'. Click view to read the detail.\');">[Reminder]</a>';
			}
			else
				$ureminder = '<a href="?mod=extra_app_popup&cmd=remind&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'250\',\'yes\');return false;">[Reminder]</a>';
			
			// function
			$read = '<a href="?mod=extra_app_popup&cmd=display_note&menu=it&mode=read&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'700\',\'550\',\'yes\');return false;">[View]</a>';			
			$verify = '<a href="?mod=extra_app_popup&cmd=display_note&menu=it&mode=verify&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'900\',\'550\',\'yes\');return false;">[Verify]</a>'.$spk;			
			$response = '<a href="?mod=extra_app_popup&cmd=display_note&menu=it&mode=response&tiid='.$rs->fields['tiid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'700\',\'550\',\'yes\');return false;">[Response]</a>';
			
			if ($is_excel != '1') 
			{
				$ket = substr($rs->fields['ket'], 0, 25); // munculkan hanya 25 karakter supaya di read
				$complain_ket = substr($rs->fields['complain'], 0, 25); // munculkan hanya 25 karakter supaya di read
			}
			else
			{
				$ket = $rs->fields['ket'];
				$complain_ket = $rs->fields['complain'];
			}
			
         	$tpl->assignDynamic('row', array(
		 		'VNO'		=> $page*25 + $a++,
				'VUSER'		=> strip_tags($rs->fields['name_real']),
				'VFLOOR'	=> $rs->fields['floor'],
				'VLOC'		=> $rs->fields['loc'],
				'VTYPE'		=> $rs->fields['type'],
				'VCOMPLAIN'	=> $complain_ket.'...', 
				'VKETERANGAN' => nl2br($ket).'...', 
				'BGCITO'		=> ($cito!='') ? 'style="background-color:#F00"' : '',
				'VCITO'		=> $cito,
				'VDATE'		=> $dp->dbtstamp2stringlong($rs->fields['create_time']),
				
				'VRESPON'	=> $respond, 
				'VSTATUS'	=> $status,
				'VREAD'		=> $read,
				'VVERIFY'	=> $verify,
				'ARESPONSE'	=> $response,
				'AREMINDER'	=> $ureminder,
				
               	'MYSID'		=> MYSID,
				'BGCOLOR'	=> $vclass,
				'BGSTATUS'	=> $bgstatus,
		      ));
			
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		
		$tpl->assign(array(	
			'User'		=>	$base->getlang('Nama Asli'),
			'Lokasi'	=>  $base->getLang('lokasi'),
			'Fungsi'	=>  $base->getLang('fungsi'),
			'Type' 		=> 	$base->getLang('Tipe'),
			'Complain/Request'  => 	$base->getLang('Complain/Request'),
			'Respon'	=> 	$base->getLang('Response'),
			'Complain Type'  => 	$base->getLang('Complain Type'),
			'Tanggal'	=> 	$base->getLang('Tanggal'),
			'Keterangan'  => 	$base->getLang('Keterangan'),
			'Save To Excel'	=> 	$base->getLang('Ekspor Ke Excel'),
			'BGCOLOR'	=> $vclass,
		));

        $this->tpl = $tpl;
    }
	
	function sub_remind($base)/*{{{*/
	{
		$pid = $_SESSION['userdata']->pid;
		$tpl = $base->_get_tpl('remind_progress_complain.html');
		$tiid = $this->get_var('tiid');
		$cssid = $this->get_var('cssid');
		
		$tpl->assign(array(	
			'OK'		=>	$base->getlang('OK'),
			'Cancel'	=>  $base->getLang('Batal'),
			'TITLE'		=>  $base->getLang('Reminder'),
			'VTIID'		=> 	$tiid,
			'VCSSID'	=> 	$cssid,
		));
		
	   $this->tpl = $tpl;
    }
	
	function sub_remind_confirm($base)/*{{{*/
	{
		$dp = new dateparse;

		require_once "classes/Swift/Swift.php";
		require_once "classes/Swift/Swift/Connection/SMTP.php";
			 
			//Start Swift
		$swift =& new Swift(new Swift_Connection_SMTP("192.168.0.13"));
		
		$pid = $_SESSION['userdata']->pid;
		$tiid = $this->P['tiid'];
		$cssid = $this->P['cssid'];
		
		if($tiid!='')
			$sqltempit = "select a.*,b.floor,b.name as loc,c.name as type 
							from temp_it a, location b, asset_it_type c 
							where a.lid = b.lid and a.aitid = c.aitid and a.tiid = " . $tiid;		
		if($cssid!='')
			$sqltempit = "select a.*,b.floor,b.name as loc,c.type_desc as complain
							from complain_suport_service a, location b, ss_complain_type c 
							where a.lid = b.lid and a.type_id = c.type_id and a.cssid = " . $cssid;


		
		$tempit = $base->db->Execute($sqltempit);		
						
		$reminder_person	= $base->dbgetone("SELECT name_real FROM Person WHERE pid = ".$_SESSION['userdata']->pid);		
		
		$message = " Dear, \n Untuk Mengingatkan Kembali perbaikan/keluhan yang pernah disampaikan sebagai berikut : \n\n 1. Tanggal 	: ".$dp->dbtstamp2stringlong($tempit->fields['create_time']) . "\n 2. Complain	: ".  $tempit->fields['complain'] ."\n 3. Lokasi		: ".  $tempit->fields['loc'] ." / ".  $tempit->fields['floor'] ."\n Mohon untuk Segera Ditindak lanjuti. \n\n\n Terima Kasih \n Reminded by : ".$reminder_person	;
	
		$messagea =& new Swift_Message("Reminder Complain", $message );
		$recipients =& new Swift_RecipientList();
		
		// get penerima
		// $base->db->debug = true;
		if($tiid!=''){
			$rs_penerima = $base->dbQuery("SELECT * FROM support_contact WHERE is_notif_it = 't'");
		}
		if($tiid!=''){
			$rs_penerima = $base->dbQuery("SELECT * FROM support_contact WHERE is_notif_ss = 't'");
		}else{
			$rs_penerima = $base->dbQuery("SELECT * FROM support_contact WHERE is_notif_ss = 't'");
		}	
		
		
		$email_cc = array();
		$nomer_hp = array();
		
		while(!$rs_penerima->EOF)
		{
			if($rs_penerima->fields['phone']!='')
				$nomer_hp[] = $rs_penerima->fields['phone'];
				
			if($rs_penerima->fields['email']!='')
				$email_cc[] = $rs_penerima->fields['email'];

			$rs_penerima->moveNext();
		}
		
		if($tiid!='')
			$recipients->addTo("it@dianharapan.com"); 
		if($tiid!='')
			$recipients->addTo("teknik@dianharapan.com"); 
		
		$recipients->addCc($email_cc); 
		
		if(!$recipients->null)
		{
			if ($swift->send($messagea, $recipients, "complain-bwch@brawijaya.com")) echo "Sent";
			else echo "Failed";
		}
	 	
		if(!empty($nomer_hp))
		{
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
		}
		
		//die();
		die("<script language>
				alert('".$base->getLang('Messange has been sent')."');
				window.close();
			</script>");
    }
	
	function sub_display_note($base)/*{{{*/
	{
		$dp = new dateparse;
		
		$tiid = $this->get_var('tiid');
		$cssid = $this->get_var('cssid');
		$menu = $this->get_var('menu');
		$mode = $this->get_var('mode');
		
		$tpl = $base->_get_tpl('view_progress_complain.html');
      	
		if($tiid!='') // dari IT
		{
			$sql = "select a.*, 
							b.name_real as user, 
							c.name_real as readuser, 
							h.name_real as pic_verify, 
							d.name_real as pic_disable, 
							e.name_real as pic_finish,
							f.name as loc,
							f.floor as floor,
							g.name as type
					from temp_it a
						 LEFT JOIN person b ON a.create_id = b.pid
						 LEFT JOIN person c ON a.readid = c.pid
						 LEFT JOIN person d ON a.delid = d.pid
						 LEFT JOIN person e ON a.finishid = e.pid		
						 LEFT JOIN location f ON  a.lid = f.lid 
						 LEFT JOIN asset_it_type g ON a.aitid = g.aitid	
						 LEFT JOIN person h ON a.verifyid = h.pid			 
					WHERE a.tiid = ".$tiid;		
		}
		
		if($cssid!='') // dari SS
		{
			$sql = "select a.*, 
							a.finish_note as finish_response,
							a.create_date as create_time,
							a.report as ket,
							h.type_desc as complain,
							b.name_real as user, 
							c.name_real as readuser, 
							i.name_real as pic_verify, 
							d.name_real as pic_disable, 
							e.name_real as pic_finish,
							f.name as loc,
							f.floor as floor
					from complain_suport_service a
						 LEFT JOIN person b ON a.create_id = b.pid
						 LEFT JOIN person c ON a.read_id = c.pid
						 LEFT JOIN person d ON a.del_id = d.pid
						 LEFT JOIN person e ON a.finish_id = e.pid		
						 LEFT JOIN location f ON  a.lid = f.lid 
						 LEFT JOIN ss_complain_type h on a.type_id = h.type_id	
						 LEFT JOIN person i ON a.verify_id = i.pid			 
					WHERE a.cssid = ".$cssid;		
		}
		
		$rs= $base->dbquery($sql);	
		
		// kalau belum di read, update status read		
		if($rs->fields['is_read']!='t' && ($mode=='response' || $mode=='verify'))
		{
			if($tiid!='')
			{
				$sqlu = "UPDATE temp_it 
						 SET is_read = 't',
							 readid = ".$_SESSION['userdata']->pid."
						 WHERE tiid = ".$tiid;
			}
			if($cssid!='')
			{
				$sqlu = "UPDATE complain_suport_service 
						 SET is_read = 't',
							 read_id = ".$_SESSION['userdata']->pid."
						 WHERE cssid = ".$cssid;
			}
			
			$ok = $base->dbquery($sqlu);
			/*echo '<script>window.opener.location.reload();window.focus();</script>';*/
		}
						
		if($mode=='response') // mode response
		{
			if($rs->fields['pic_disable']!='')
			{
				$chkdel = 'checked';
				$pic = $rs->fields['pic_disable'];
				$response = $rs->fields['del_reason'];
			}
			
			if($rs->fields['pic_finish']!='')
			{
				$chkfinish = 'checked';
				$pic = $rs->fields['pic_finish'];
				$response = $rs->fields['finish_response'];
			}
					
			$status = "<label><input type='radio' name='status' value='1' ".$chkfinish."> Finish</label> &nbsp;&nbsp;&nbsp; 
						<label><input type='radio' name='status' value='2' ".$chkdel."> Disable</label>";
			$response = "<textarea name='response' style='width:100%' rows='6' placeholder='Write your response here ...'>".$response."</textarea>";
			$button_aksi = '<input name="btnresponse" type="submit" id="btnresponse" value="'.$base->getLang('Simpan').'">';
		}	
		elseif($mode=='verify') // mode verify
		{
			$statusverify = "<label><input type='radio' name='verify' value='1' checked> Verify</label> ";
			$responseverify = "<textarea name='worknote' style='width:100%' rows='6' placeholder='Write your work note here ...'>".$response = $rs->fields['work_note']."</textarea>";
			$pic = $rs->fields['pic_verify'];
			$button_aksi = '<input name="btnresponse" type="submit" id="btnresponse" value="'.$base->getLang('Simpan').'">';
		}
		else // mode read
		{
			$statusverify = ($rs->fields['is_verify']=='t') ? 'Verified' : '';
			$responseverify = nl2br($rs->fields['work_note']);
			$picverify = $rs->fields['pic_verify'];
			
			if($rs->fields['pic_disable']!='')
			{
				$status = 'Disabled';
				$pic = $rs->fields['pic_disable'];
				$response = $rs->fields['del_reason'];
			}
			
			if($rs->fields['pic_finish']!='')
			{
				$status = 'Finish';
				$pic = $rs->fields['pic_finish'];
				$response = $rs->fields['finish_response'];
			}
			
			$response = nl2br($response);
				
			$button_aksi = '<input name="btnresponse" type="button" id="response" value="'.$base->getLang('Verify').'"  onClick="window.location.replace(\'?mod=extra_app_popup&cmd=display_note&menu='.$menu.'&mode=verify&tiid='.$tiid.'&cssid='.$cssid.'&'.MYSID.'\');">
							<input name="btnresponse" type="button" id="response" value="'.$base->getLang('Response').'"  onClick="window.location.replace(\'?mod=extra_app_popup&cmd=display_note&menu='.$menu.'&mode=response&tiid='.$tiid.'&cssid='.$cssid.'&'.MYSID.'\');">';
		}
				
		$tpl->assign(array(	
			'TITLE'					=>	$base->getlang('Complain Detail'),
			'VMENU'					=>	$menu,
			'VMODE'					=>	$mode,
			'TIID'					=>	$tiid,
			'CSSID'					=>	$cssid,
			'SID'					=>	MYSID,
			'BTNAKSI'				=> 	$button_aksi, 
			'DATE'					=>	$base->getlang('Tanggal'),
			'USER'					=>  $base->getLang('Pengguna'),
			'FLOOR'					=>  $base->getLang('Lantai'),
			'LOCATION'				=>  $base->getLang('Lokasi'),
			'CITO'					=>  $base->getLang('Cito'),
			'TYPE'					=>  $base->getLang('Type'),
			'COMPLAIN TYPE'			=>  $base->getLang('Complain Type'),
			'COMPLAIN DESCRIPTION'	=>  $base->getLang('Complain Description'),
			'TUTUP'					=>  $base->getLang('Tutup'),
			
			'DISPVERIFY'			=>  ($mode == 'response') ? 'style="display:none"' : '',
			'DISPSTATUS'			=>  ($mode == 'verify') ? 'style="display:none"' : '',
			
			'STATUSVERIFY'			=>  $base->getLang('Verify'),
			'RESPONSEVERIFY'		=>  $base->getLang('Work Note'),			
			'PICVERIFY'				=>  $base->getLang('Verify By'),		
			
			'STATUS'				=>  $base->getLang('Status'),
			'RESPONSE'				=>  $base->getLang('Response'),			
			'PIC'					=>  $base->getLang('PIC'),		
						
			'VDATE'					=>  $dp->dbtstamp2stringlong($rs->fields['create_time']),
			'VUSER'					=>  $rs->fields['user'],
			'VFLOOR'				=>  $rs->fields['floor'],
			'VLOCATION'				=>  $rs->fields['loc'],
			'VCITO'					=>  ($rs->fields['is_cito']=='t') ? 'CITO' : '' ,
			'DISPLAYTYPE'			=> ($cssid != '') ? 'style="display:none"' : '',	
			'VTYPE'					=>  $rs->fields['type'],
			'VCOMPLAINTYPE'			=>  $rs->fields['complain'],
			'VCOMPLAINDESCRIPTION'	=>  nl2br($rs->fields['ket']),
			
			'VSTATUSVERIFY'			=>  $statusverify,
			'VRESPONSEVERIFY'		=>  $responseverify,
			'VPICVERIFY'			=>  $picverify,
			
			'VSTATUS'				=>  $status,
			'VRESPONSE'				=>  $response,
			'VPIC'					=>  $pic,
			// 'ERRORMSG' 			    => $err,
			// 'NOTE' 					=> $base->getlang('NOTE'),
			// 'VNOTE' 				=> $err,
			// 'OK' 					=> $base->getlang('OK'),
		));			
		
	    $this->tpl = $tpl;
    }
	
	function sub_act_response($base)/*{{{*/
	{
		$menu = $this->get_var('menu');
		$mode = $this->get_var('mode');
		
		$tiid = $this->get_var('tiid');
		$cssid = $this->get_var('cssid');
		$status = $this->get_var('status');
		$response = $this->get_var('response');
		
		$verify = $this->get_var('verify');
		$worknote = $this->get_var('worknote');
		
		if($verify!='' && $mode=='verify') // mode verify
		{
			if($tiid!= '')  // dari IT
			{
				$sqlu = "UPDATE temp_it 
						 SET is_verify = 't',
							 verifyid = ".$_SESSION['userdata']->pid.",
							 work_note = '".$worknote."'
						 WHERE tiid = ".$tiid;
			}
			
			if($cssid!= '')  // dari SS
			{
				$sqlu = "UPDATE complain_suport_service 
						 SET is_verify = 't',
							 verify_id = ".$_SESSION['userdata']->pid.",
							 work_note = '".$worknote."'
						 WHERE cssid = ".$cssid;
			}
						
			$ok = $base->dbquery($sqlu);
		}
		
		//die($sqlu);
		
		if($status!='' && $mode=='response')  // mode response
		{
			if($tiid!= '')  // dari IT
			{
				if($status==1) // finish
				{
					$sqlu = "UPDATE temp_it 
							 SET is_finish = 't',
								 finishid = ".$_SESSION['userdata']->pid.",
								 finish_response = '".$response."'
							 WHERE tiid = ".$tiid;
				}
				if($status==2) // disable
				{
					$sqlu = "UPDATE temp_it 
							 SET is_del = 't',
								 delid = ".$_SESSION['userdata']->pid.",
								 del_reason = '".$response."'
							 WHERE tiid = ".$tiid;
				}
			}
			
			if($cssid!= '')  // dari SS
			{
				if($status==1) // finish
				{
					$sqlu = "UPDATE complain_suport_service 
							 SET is_finish = 't',
								 finish_id = ".$_SESSION['userdata']->pid.",
								 finish_note = '".$response."'
							 WHERE cssid = ".$cssid;
				}
				if($status==2) // disable
				{
					$sqlu = "UPDATE complain_suport_service 
							 SET is_del = 't',
								 del_id = ".$_SESSION['userdata']->pid.",
								 del_reason = '".$response."'
							 WHERE cssid = ".$cssid;
				}
			}
			
			$ok = $base->dbquery($sqlu);
		}
		
		//die($sqlu);
		die('<script>window.opener.location.reload();window.close();</script>');
    }
	
    function sub_print_spk($base)/*{{{*/
	{
		// $base->db->debug = true;
		
		$tpl = $base->_get_tpl('print_spk_ss.html');
		$loginid = $_SESSION['userdata']->pid;
		$m=$this->get_var('month');		
		$y=$this->get_var('year');
		
		$tiid=$this->get_var('tiid');
		$cssid=$this->get_var('cssid');
		
		$tpl->defineDynamicBlock(array('row'));
		$tpl->defineDynamicBlock(array('row'));
		$dp = new dateparse;
		
		if($tiid!='')
		{
			$sql = "SELECT a.*,b.name,b.floor, to_char(a.create_time,'DD-MM-YYYY HH24:MI:SS') as create_date,
							complain as type_desc, a.ket as report, a.verifyid as verify_id
					FROM temp_it a,location b 
					WHERE a.tiid =  $tiid and a.lid = b.lid ";
		}
		if($cssid!='')
		{
			$sql = "SELECT a.*,b.name,b.floor, to_char(a.create_date,'DD-MM-YYYY HH24:MI:SS') as create_date,
							c.type_desc
					FROM complain_suport_service a,location b , ss_complain_type c
					WHERE a.cssid =  $cssid and a.lid = b.lid AND a.type_id = c.type_id ";
		}
		$rs  = $base->dbQuery($sql);
		
		$printed = ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ".$loginid));
				
		 $date = split(" ",$rs->fields['create_date']);
		 
		 $complaintype = $rs->fields['type_desc'];
		 $complain = $rs->fields['report'];		 
		
		$pengguna_temp = $_SESSION['userdata']->pid;
		 $temp_it = "SELECT name_real FROM person WHERE pid IN
		 		(SELECT verifyid FROM temp_it WHERE verifyid ={$pengguna_temp})";
		 $rs_user_verifyid = $base->dbQuery($temp_it);
	 
		 $tpl->assign(array(
		 	'VREQUESTNO'	=> (($cssid!='') ? 'SS' : 'IT').'-'.$rs->fields['cssid'].$rs->fields['tiid'],
			'DATE'		=> $base->getLang('TANGGAL'),
			'MONTH'		=> $base->getLang('Bulan'),
			'YEAR'		=> $base->getLang('Tahun'),
			'VTGL_NOW' 	=> date("d-m-Y"),
			'VJAM_NOW' 	=> date("H:i:s"),
			'VPREPARED_BY' 	=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['verify_id'])),
			'MYSID'		=> MYSID,
			'VREQUESTOR'	=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['create_id'])),
			'VLOC'			=> $rs->fields['name'] .' / '.$rs->fields['floor'],
			'VCOMPLAINTYPE'	=> $complaintype,
			'VCOMPLAIN'		=> nl2br($complain), 
			'VORDERTIME'	=> $date[1],
			'VORDERDATE'	=> $date[0],
			'VWORKNOTE'		=> nl2br($rs->fields['work_note']),
			'VCITO'		=> ($rs->fields['is_cito'] == 't')? 'True': 'False',
			'VDEPT'		=>  ucwords($base->dbGetOne("SELECT name  FROM cost_center a  WHERE a.ccid= (select ccid from location where lid =  ". $rs->fields['lid'].")")),
			'VPRINTED'		=> $printed ,	
			'VCSSID' 		=> $cssid,
			'VSS_MANAGER' 	=>  ucwords($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ss_manager'")), //add cv 160317
			//'VTECHNISIAN' 	=>  ucwords($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ss_technisian'")), //add cv 160317
			'VTECHNISIAN' 	=>  (empty($rs_user_verifyid->fields['name_real'])) ? ucwords($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ss_technisian'")) : ucwords($rs_user_verifyid->fields['name_real'])  ,
			));

		if ($this->page_msg != ""){
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else{
			$tpl->assign('ERRORMSG', '');
		}		

		$tpl->assign(array(	
				'SPK_TITLE'		=>	$base->getlang('Surat Perintah Kerja'),
				'Department'	=>  $base->getLang('Department'),
				'Tanggal'		=>  $base->getLang('Tanggal'),
				'Jam' 			=> 	$base->getLang('Jam'),
				'Request'		=>	$base->getlang('Request'),
				'OrderDate'		=>  $base->getLang('Order Date'),
				'OrderTime'		=>  $base->getLang('Order Time'),
				'Location' 		=> 	$base->getLang('Lokasi'),
				'Complain'		=>	$base->getlang('Complain'),
				'Work_Note'		=>  $base->getLang('Work Note'),
				'NO'			=>  $base->getLang('No'),
				'NAME' 			=> 	$base->getLang('Name'),
				'QTY' 			=> 	$base->getLang('Qty'),
				'PRICE'			=>	$base->getlang('Harga'),
				'Printed'		=>  $base->getLang('Printed '),
				'Prepared_By'	=>  $base->getLang('Prepared By'),
				'CETAK_HEADER'	=> '',
				'Cito'			=>  $base->getLang('Cito'),
	 		));
	    $this->tpl = $tpl;
	   	echo("<script language='javascript'>window.print(); </script>");	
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

	//$base -> db -> debug = true;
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
			
		$rsd = $base->dbquery($sql1);
	
		if($doctor_id != '')
		{
			$sql = "select a.*,format_rm(b.pid) as mrn,get_name(b.pid) as name,a.reg_date, a.reg_date_orig from regpatient_sequence a,regpatient b where a.regpid = b.regpid and doc_id = $doctor_id and date(reg_date_orig) = date(now())
and a.is_done='f'

order by urutan
--and date(a.reg_date) > date(a.reg_date_orig)";
			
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
						'regseq'			=> $rs->fields['regseq'],
						'VNAME'			=> $rs->fields['name'],
						'VREGDATE'		=> $rs->fields['reg_date'],
						'VREGDATEORIG'	=> $rs->fields['reg_date_orig'],
						'noantri'	=> $rs->fields['urutan'],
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
		//antrian di buat sistem jd update all.. dudulll nih sistem...
		if ($_SESSION['userdata']->is_admin == 'f')
		{$newsql = $base->db->GetUpdateSQL($rs, $rec);}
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
		
		$cito = $this->get_var('cito');
		$kode_type = $this->get_var('kode_type');
		$complain = $this->get_var('complain');
		
		$citoss = $this->get_var('citoss');
		$kode_typess = $this->get_var('kode_typess');
		$complainss = $this->get_var('complainss');
				
		if($mode == '1')
		{
			if($user == '1') //NS
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_hod = \'0\') ';
				$addsqlss = ' and (funding =  \'2\'  and is_approve_hod = \'0\')';
			}
			else if($user == '2') //RF
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_gm = \'0\' and is_approve_hod =\'1\') ';
				$addsqlss = ' and (funding =  \'3\'  and is_approve_hod = \'1\' and is_approve_gm = \'0\')';
			}
      	}
		else if($mode =='2')
		{
			if($user == '1') //NS
			{
				$addsql2 = ' and (((is_approval_need = \'t\' and is_approve_hod= \'1\') or is_approval_need = \'f\') and is_start =\'t\' and is_finish =\'f\') ';
				$addsqlss = ' and ((funding =  \'2\' or  funding =  \'3\') and is_finish = \'f\')';
			}
			else if($user == '2') //RF
			{
				$addsql2 = ' and (((is_approval_need = \'t\' and is_approve_gm= \'1\' ) or is_approval_need = \'f\') and is_start =\'t\' and is_finish =\'f\') ';
				$addsqlss = ' and ((funding =  \'2\' or  funding =  \'3\') and is_finish = \'f\')';
			}
		}
		else if($mode =='3')
		{
			if($user == '1') //NS
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_hod in (\'2\',\'3\')  ) ';
				$addsqlss = ' and ((funding =  \'2\' or  funding =  \'3\') and and is_approve_hod in (\'2\',\'3\'))';
			}
			else if($user == '2') //RF
			{
				$addsql2 = ' and (is_approval_need = \'t\' and is_approve_gm in (\'2\',\'3\')  ) ';
				$addsqlss = ' and ((funding =  \'2\' or  funding =  \'3\') and and is_approve_hod in (\'2\',\'3\'))';
			}
		}
		
		if ($_SESSION['userdata']->is_admin == 't')
    	{
			$addsql = '';
			$addsqlss2 ='';
		}
		else
		{
			if($user == '1') //NS
			{
				$addsql = "and a.approve_id_hod =  -888 and a.approve_id_hod = ". $pid;
				$addsqlss2 = "and a.approve_id_hod =  -888 and a.approve_id_hod = ". $pid;
			}
			else if($user == '2') //RF
			{
				$addsql = "and a.approve_id_gm = -550 and a.approve_id_gm = ".$pid;
				$$addsqlss = "and a.approve_id_hod =  -550 and a.approve_id_hod = ". $pid;
			}
			
		}
		
		if($cito != '') 	 	$addsql .= " AND a.is_cito = '".$cito."' ";
		if($kode_type != '') 	$addsql .= " AND b.aitid = '".$kode_type."' ";
		if($complain != '') 	$addsql .= " AND LOWER(a.complain) LIKE  '%".strtolower($complain)."%' ";
				
		if($citoss != '') 	 	$addsqlss .= " AND a.is_cito = '".$citoss."' ";
		if($kode_typess != '') 	$addsqlss .= " AND a.type_id = '".$kode_typess."' ";
		if($complainss != '') 	$addsqlss .= " AND LOWER(a.report) LIKE  '%".strtolower($complainss)."%' ";
		
		$sql = 'SELECT  a.*,b.file_name  , d.name
				FROM system_change a,
					  temp_it b,
					  asset_it_type d 
				WHERE a.tiid = b.tiid AND b.aitid = d.aitid
					'. $addsql .$addsql2.' 
				ORDER BY  a.date_complain desc';
		
		$sqlss = 'SELECT  a.* , e.type_desc
				FROM complain_suport_service a    
					 left outer join ss_complain_type e on (a.type_id = e.type_id)
				WHERE a.from_id is not null    
						'. $addsqlss .$addsqlss2.' 
				ORDER BY a.date_complain desc';
		
		//echo '<pre>'.$sql.'</pre>';
		//echo '<pre>'.$sqlss.'</pre>';
		
	 	$this->_fill_list_approval_it($base, $sql, $sqlss);
	}
	
	function _fill_list_approval_it(&$base, $sql, $sql2) 
	{
      	$tpl = $base->_get_tpl('list_approval_it.html');
      	$tpl->defineDynamicBlock(array('row'));
		$tpl->defineDynamicBlock(array('rowss'));
		$user = $this->get_var('user');
		
		$ss = $this->get_var('ss');
        
		$complain = $this->get_var('complain');
		$complainss = $this->get_var('complainss');
		
		$cito = $this->get_var('cito');
		$kode_type = $this->get_var('kode_type');
		
		$citoss = $this->get_var('citoss');
		$kode_typess = $this->get_var('kode_typess');
		
		$sqltype = "select a.name as name,a.aitid as kode_type from asset_it_type a ORDER BY a.name ";
		$ty = $base -> dbQuery($sqltype);
		$type = $ty-> getMenu2('kode_type',$kode_type,true,false,0,'class="textbox"');
		
		$sqltype = "select a.type_desc as name,a.type_id as kode_type from ss_complain_type a ORDER BY a.type_desc ";
		$tyss = $base -> dbQuery($sqltype);
		$typess = $tyss-> getMenu2('kode_typess',$kode_typess,true,false,0,'class="textbox"');
		
		$sqlcito = "select 'Cito','t' 
					UNION ALL
					select 'Bukan Cito','f' ";
		$rscito = $base -> dbQuery($sqlcito);
		$cito = $rscito-> getMenu2('cito',$cito,true,false,0,'class="textbox"');
		
		$rscitoss = $base -> dbQuery($sqlcito);
		$citoss = $rscitoss-> getMenu2('citoss',$citoss,true,false,0,'class="textbox"');
		
		$tpl->assign(array(	
			'CBCITO'	=> $cito,
			'CBCITOSS'	=> $citoss,
			'CBTYPE'	=> $type,
			'CBTYPESS'	=> $typess,
			'VCOMPLAIN'	=> $complain,
			'VCOMPLAINSS'=> $complainss,
			'SELECTTAB'=> ($ss==1) ? 'tab-2' : 'tab-1',
		));
		
		/// IT side
		//$base->db->debug=true;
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
				'VTYPE'			=> $rs->fields['name'] , //($rs->fields['complain_type'] =='1')? 'Data' : 'System',
				'VCITO'			=> ($rs->fields['is_cito'] =='t')?  '<font color="red">cito</font>' : '',
				'VDATE'			=> $date[0],
				'VNOTE'			=> $rs->fields['addtional_note'],
				'VEST'	 		=> $rs->fields['estimatedfinish'],
				'UDOC'			=> ($rs->fields['file_name'] != '')? '[<a href="../upload_file/complain/'.$rs->fields['file_name'].'" onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]' : '[<a>'.$base->getLang('View').'</a>]',
				'UFOLLOWUP' 	=>  '[<a href="?mod=input_extra_app_approve&cmd=approve_add&scid='.$rs->fields['scid'].'&user='.$user.'&{MYSID}" onClick="NewWindow(this.href,\'finishcomplain\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Follow Up').'</a>]',
		     ));
			
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		//----------------------------
		
		//SS side
		//$base->db->debug=true;
      	$rss= $base->db->Execute($sql2);
	  	$count_row= $rss->RecordCount();
	
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql2,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
		  $tpl->assign('rowss','');
		}
      
		$a = 1;
		while (!$rs->EOF)
		{
		
			$date = split(' ',$rs->fields['date_complain']);
			 
         	$tpl->assignDynamic('rowss', array(
		 		'VNO'			=> $a++,
				'VCOMPLAIN'		=> $rs->fields['report'],
				'VUSER'			=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['from_id'])),
				'VTYPE'			=> $rs->fields['type_desc'],
				'VCITO'			=> ($rs->fields['is_cito'] =='t')? '<font color="red">cito</font>' : '',
				'VDATE'			=> $date[0],
				'VNOTE'			=> $rs->fields['work_note'],
		 		'UDOC'			=>  '[<a href="?mod=masterdata_suportservice_popup&cmd=print_spk&cssid='.$rs->fields['cssid'].'&{MYSID}" onClick="NewWindow(this.href,\'view\',\'1000\',\'1000\',\'yes\');return false;">'.$base->getLang('View').'</a>]' ,
				'UFOLLOWUP' 	=>  '[<a href="?mod=input_extra_app_approve&cmd=approve_add&cssid='.$rs->fields['cssid'].'&user='.$user.'&{MYSID}" onClick="NewWindow(this.href,\'finishcomplain\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Follow Up').'</a>]',
		     ));
			
            $tpl->parseConcatDynamic('rowss');
            $rs->moveNext();
        }
		//-------------------------------------
		$tpl->assign(array(	
				'User'		=>	$base->getlang('Nama Asli'),
				'Lokasi'	=>  $base->getLang('lokasi'),
				'Fungsi'	=>  $base->getLang('fungsi'),
				'Type' 		=> 	$base->getLang('Tipe'),
				'Complain'  => 	$base->getLang('Keluhan'),
				'Cari'  	=> 	$base->getLang('Cari'),
				'TITLE'      => $base->getLang('List Approval IT'),
				'TITLESS'	 => $base->getLang('List Approval SS'),
            	'MYSID'=> MYSID,
			));
    	$this->tpl = $tpl;
    }
	
	function sub_approve_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('approve_add.html');
		$tpl->defineDynamicBlock(array('row'));
		$scid = $this->get_var('scid');
		$cssid = $this->get_var('cssid');
		$user = $this->get_var('user');
		$pid = $_SESSION['userdata']->pid;
		
		if($scid != '')
		{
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
				'NEED_APPROVAL' 		=> $base->getLang('Need Approval'),
				'ADDITIONAL_NOTE'		=> $base->getLang('Additional Note'),
				'ESTIMATED_FINISH'		=> $base->getLang('Estimated Finish'),
				'COMPLAINTYPE'			=> $base->getLang('Type Complain'),
				'TITLE'					=> $base->getLang('Add Approval'),
				'CANCEL'  				=> $base->getLang('Batal'),
				'SUBMIT'  				=> $base->getLang('Simpan'),
				'VSCID'					=> $scid,
				'vuser'					=> $user,
				'VCSSID'				=> '',
			 ));
		}
		else if($cssid != '')
		{
			$sql = 'select *  from complain_suport_service a  where a.cssid ='.$cssid ;
			$rs= $base->db->Execute($sql);	
			 
			//echo $rs->fields['is_part_replacement'];
			$tpl->assign(array(
				'VDATEINPUT' 			=> date("d-m-Y  H:i:s",time()),
				'VUSERINPUT' 			=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $pid)),
				'cdatecomplain' 		=> $rs->fields['date_complain'],
				'ctimecomplain' 		=> '',
				'VUSERCOMPLAIN' 		=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid= ". $rs->fields['from_id'])),
				'VCOMPLAINNOTE' 		=> $rs->fields['report'],
				'vcito' 				=> ($rs->fields['is_cito'] == 't') ? 'True':'False',
				'vneedapproval' 		=> '',
				'VADDITIONALNOTE' 		=> $rs->fields['work_note'],
				'vestimatedvalue' 		=> '',
				'vtypesomplain' 		=> '',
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
				'NEED_APPROVAL' 		=> $base->getLang('Need Approval'),
				'ADDITIONAL_NOTE'		=> $base->getLang('Additional Note'),
				'ESTIMATED_FINISH'		=> $base->getLang('Estimated Finish'),
				'COMPLAINTYPE'			=> $base->getLang('Type Complain'),
				'TITLE'					=> $base->getLang('Add Approval'),
				'CANCEL'  				=> $base->getLang('Batal'),
				'SUBMIT'  				=> $base->getLang('Simpan'),
				'VCSSID'				=> $cssid,
				'vuser'					=> $user,
				'VSCID'					=> '',
			 ));
		}
		$this->tpl = $tpl;
	}
	
	function sub_approval_add_Act($base)/*{{{*/
	{
	
		$update_id = $_SESSION['userdata']->pid;
		$scid = $this->get_var('scid');
		$cssid = $this->get_var('cssid');
		$user = $this->get_var('user');
		$sql = '';
		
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
		
		if($scid != '')
		{
			$sql = "select * from system_change  where  scid = $scid ";
		}
		else if ($cssid != '')
		{
			$sql = "select * from complain_suport_service  where  cssid = $cssid ";
		}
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
	
	function sub_list_input_ss($base)/*{{{*/
	{
		$pid = $_SESSION['userdata']->pid;
		
		$complain = $this->get_var('complain');		
		$kode_loc = $this->get_var('kode_loc');		
		$type_id = $this->get_var('type_id');		
		$cito = $this->get_var('cito');	
		$mycomplain	= $this->get_var('mycomplain', 2);	
		$status = $this->get_var('status',5);
			
		$tgl1 = $this->get_var('tgl1');	
		$tgl2 = $this->get_var('tgl2');
		
		if($kode_loc!='')
			$addsql .= 'and c.lid = '.$kode_loc;
			
		if($type_id!='')
			$addsql .= 'and a.type_id = '.$type_id;
		
		if($cito!='')
			$addsql .= " and a.is_cito = '".$cito."' ";
			
		if($complain!='')
			$addsql .= " and LOWER(e.type_desc||a.report) like '%".strtolower($complain)."%' ";
			
		if($mycomplain == 2)
			$addsql .= " and a.create_id = ".$_SESSION['userdata']->pid." ";
		
		if($status==1) // unread
			$addsql .= " and a.is_read = 'f' ";
		if($status==2) // read
			$addsql .= " and a.is_read = 't' ";
		if($status==3) // disable
			$addsql .= " and a.is_del = 't' ";
		if($status==4) // finish		
			$addsql .= " and a.is_finish = 't' ";
		if($status==5) // finish		
			$addsql .= " and coalesce(a.is_finish,'f') != 't' and coalesce(a.is_del,'f') != 't' ";
		if($status==7) // verified		
			$addsql .= " and coalesce(a.is_verify,'f') = 't' ";
		
		if($tgl1!= '')
			$addsql .= " and DATE(a.create_date) >= '".$tgl1."' ";
		if($tgl2!= '')
			$addsql .= " and DATE(a.create_date) <= '".$tgl2."' ";
			
		
		$sql = 'SELECT a.*,b.name_real as user,c.name as loc,c.floor as floor ,c.lid , e.type_desc,
						f.name_real as pic, g.name_real as pic_finish, h.name_real as pic_verify
				FROM  complain_suport_service a 
						left join ss_complain_type e on (a.type_id = e.type_id)
						left join person f on (a.del_id = f.pid)
						left join person g on (a.finish_id = g.pid)
						left join person h on (a.verify_id = h.pid)
					 ,person b, 
					 location c 
				WHERE a.from_id = b.pid and a.lid = c.lid   
					'.$addsql."
				order by a.create_date desc"  ;		
				
		// echo '<pre>'.$sql.'</pre>';
				
		$this->_fill_list_input_ss($base, $sql);
	}
	
	function _fill_list_input_ss(&$base, $sql) 
	{ 
		//$base->db->debug = true;
		
		$dp = new dateparse;
		$is_excel = $this->get_var('is_excel');	
		
		if ($is_excel == '1') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=complain_SS.'.xls);
			$tpl=$base->_get_tpl('list_input_ss_excel.html');
			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('list_input_ss.html');
		}
		
      	$tpl->defineDynamicBlock(array('row'));
		
				
		$tgl1 = $this->get_var('tgl1');		
		$tgl2 = $this->get_var('tgl2');		
		$complain = $this->get_var('complain');		
		$kode_loc = $this->get_var('kode_loc');		
		$kode_type = $this->get_var('kode_type');	
		$type_id = $this->get_var('type_id');	
		$mycomplain	= $this->get_var('mycomplain', 2);	
        		
		if ($is_excel != '1') 
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}	
					
			foreach($this->Q as $k => $v)
			{
				if($k!='row' && $k!='mod' && $k!='cmd')
				$add_link .= "&".$k."=".$v;
			}	
					
			$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$p = new TeraNavbar($base);
			$p->show_page_num=true;
			$rs = $p->Execute($sql,'25','25');
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				 $l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		else
			$rs = $base->dbquery($sql);
      
		$sqllocation = "select a.name as name,a.lid as kode_loc from location a ORDER BY a.name ";
		$lo = $base -> dbQuery($sqllocation);
		$loc = $lo -> getMenu2('kode_loc',$kode_loc,true,false,0,'class="textbox"');
				
		$sqlcito = "select 'Cito','t' 
					UNION ALL
					select 'Bukan Cito','f' ";
		$rscito = $base -> dbQuery($sqlcito);
		$cito = $rscito-> getMenu2('cito',$this ->get_var('cito'),true,false,0,'class="textbox"');
		
		$sqlcito = "select 'ALL','6' 
					UNION ALL
					select 'Un-Done','5' 
					UNION ALL
					select 'Un-Read','1' 
					UNION ALL
					select 'Read','2' 
					UNION ALL
					select 'Verified','7' 
					UNION ALL
					select 'Disabled','3' 
					UNION ALL
					select 'Finished','4' ";
		$rscito = $base -> dbQuery($sqlcito);
		$cmb_status = $rscito-> getMenu2('status',$this->get_var('status', 5),false,false,0,'class="textbox"');
		
		$sqltype = "select type_desc as name,a.type_id as type 
					from ss_complain_type a 
					WHERE active = 1 AND use_for = 1
					ORDER BY a.type_desc ";
		$type = $base->dbQuery($sqltype);
		$cmbtype = $type->getMenu2('type_id',$type_id,true,false,0,'class="textbox"');
		
        $tpl->assign(array(
            'TITLE'      			=> $base->getLang('Complain/Request SS'),
			'Complain/Request'		=> $base->getLang('Complain/Request'),
			'Tanggal'				=> $base->getLang('Tanggal'),
			'Sampai'				=> $base->getLang('Sampai'),
			'Cito'					=> $base->getLang('CITO'),
			'Status'				=> $base->getLang('Status'),
			'Add Complain/Request'	=> $base->getLang('Add Complain/Request'),
			'Save To Excel'			=> $base->getLang('Save To Excel'),
			
			'Search'				=> $base->getLang('Search'),
			'No'					=> $base->getLang('No'),
			
			'VComplain/Request'		=> $complain,
			'VTGL1'					=> $tgl1,
			'VTGL2'					=> $tgl2,
			'CMB_LOKASI'			=> $loc,
			'CMBCITO'				=> $cito,
			'CBSTATUS'				=> $cmb_status,
			'CMBCOMPLAINTYPE'		=> $cmbtype,
			'chkall'				=> ($mycomplain==1) ? 'checked' : '',
			'chkmyc'				=> ($mycomplain==2) ? 'checked' : '',
			
            'MYSID'=> MYSID,
         ));
		 
		$a = 1;
		$page = $this->get_var('row');
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data Kosong').'</td></tr>');
			
	 	while (!$rs->EOF)
		{
		
			$date = split(' ',$rs->fields['date_complain']);
		 		
			if($rs->fields['is_cito'] == 't')
				$cito = '<b> CITO </b>';
			else
				$cito = '';			
				
			$vclass = "";
			
			if($rs->fields['is_read']=='f')
			{
				$bgstatus = "class='yellow'";
				$status = "UnRead";
			}
			
			if($rs->fields['is_read']=='t')
			{
				$bgstatus = "class='purple'";
				$status = "Read";
			}
			
			$spk = "";
			if($rs->fields['is_verify']=='t')
			{
				$bgstatus = "class='blue'";
				$status = "Verified";
				// spk keluar kalau sudah verify
				$spk = '<br><a href="?mod=extra_app_popup&cmd=print_spk&menu=ss&cssid='.$rs->fields['cssid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'Confim\',\'700\',\'550\',\'yes\');return false;">[SPK]</a>';
			}
			
			if($rs->fields['is_del']=='t')
			{
				$bgstatus = "class='pink'";
				$status = "Disabled";
				$vclass = "class='pink'";
			}
			
			if($rs->fields['is_finish']=='t')
			{
				$bgstatus = "class='green'";
				$status = "Finish";
				$vclass = "class='green'";
			}
			
			// default			
			$respond = 'No Response';
				
			if($rs->fields['is_verify']=='t')
				$respond = '<strong><u><em>Verify By :</em></u></strong> '.$rs->fields['pic_verify'].'<br />
			<strong><u><em>Work Note : </em></u></strong><br />'.nl2br($rs->fields['work_note']);
			
			if($rs->fields['is_del']=='t')
				$respond = '<strong><u><em>Disabled By :</em></u></strong> '.$rs->fields['pic'].'<br />
			<strong><u><em>{Respon} : </em></u></strong><br />'.nl2br($rs->fields['del_reason']);
			
			if($rs->fields['is_finish']=='t')
				$respond = '<strong><u><em>Finish By :</em></u></strong> '.$rs->fields['pic_finish'].'<br />
			<strong><u><em>{Respon} : </em></u></strong><br />'.nl2br($rs->fields['finish_note']);
						
			if($rs->fields['is_del']=='t' || $rs->fields['is_finish']=='t')
			{
				$result = ($rs->fields['is_del']=='t') ? 'disabled' : 'finish';
				$ureminder = '<a onclick="alert(\'This Complain already '.$result.'. Click view to read the detail.\');">[Reminder]</a>';
			}
			else
				$ureminder = '<a href="?mod=extra_app_popup&cmd=remind&cssid='.$rs->fields['cssid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'250\',\'yes\');return false;">[Reminder]</a>';
			
			// function
			$read = '<a href="?mod=extra_app_popup&cmd=display_note&menu=ss&mode=read&cssid='.$rs->fields['cssid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'700\',\'550\',\'yes\');return false;">[View]</a>';			
			$verify = '<a href="?mod=extra_app_popup&cmd=display_note&menu=ss&mode=verify&cssid='.$rs->fields['cssid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'900\',\'550\',\'yes\');return false;">[Verify]</a>'.$spk;			
			$response = '<a href="?mod=extra_app_popup&cmd=display_note&menu=ss&mode=response&cssid='.$rs->fields['cssid'].'&{MYSID}" onClick="NewWindow(this.href,\'Confim\',\'700\',\'550\',\'yes\');return false;">[Response]</a>';
			
			if ($is_excel != '1') 
			{
				$ket = substr($rs->fields['type_desc'], 0, 25).' ...'; // munculkan hanya 25 karakter supaya di read
				$complain_ket = substr($rs->fields['report'], 0, 25).' ...'; // munculkan hanya 25 karakter supaya di read
			}
			else
			{
				$ket = $rs->fields['type_desc'];
				$complain_ket = $rs->fields['report'];
			}
			
         	$tpl->assignDynamic('row', array(
				'VNO'			=> $page * 25 + $a++,
				'VUSER'			=> $rs->fields['user'],
				'VFLOOR'		=> $rs->fields['floor'],
				'VLOC'			=> $rs->fields['loc'],
				'VCOMPLAIN'		=> $ket,
				'VKETERANGAN'	=> $complain_ket,
				'BGCITO'		=> ($cito!='') ? 'style="background-color:#F00"' : '',
				'VCITO'			=> $cito,
				'VDATE'			=> $dp->dbtstamp2stringlong($rs->fields['create_date']),
				'UREMINDEDR'	=> $ureminder,
				'MYSID'			=> MYSID,
				'UUSERFINISH'	=> $ufinish,
				'UUSERCOMMENT'	=> $coment,
				'BGCOLOR'		=> $vclass,
				'VSTATUS'		=> "Status",
				'HREF' 			=> $href ,
				'CLICK' 		=> $click,
				
				'VVERIFY'	=> $verify,
				'VRESPON'	=> $respond, 
				'VSTATUS'	=> $status,
				'VREAD'		=> $read,
				'ARESPONSE'	=> $response,
				'AREMINDER'	=> $ureminder,
				
               	'MYSID'		=> MYSID,
				'BGCOLOR'	=> $vclass,
				'BGSTATUS'	=> $bgstatus,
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
				'Keterangan' => $base->getLang('Keterangan'),
				'Respon'	=> $base->getLang('Response'),
				'BGCOLOR'	=> $vclass,
			));
        $this->tpl = $tpl;
    }
	
	function sub_input_ss($base)/*{{{*/
	{
	 	$tpl = $base->_get_tpl('add_user_ss.html');
		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
		$tpl->defineDynamicBlock(array('row'));
		$mode =  $this->get_var('mode');
	 	
		/*if($mode =='update')
		{
			$sql = "select * from temp_it WHERE tiid=$tiid";;
			$rs  = $base->dbQuery($sql);
		}*/
			
		$sqllocation = "select 'Lantai ' || a.floor || ' - ' || a.name as name,a.lid as kode_loc from location a order by floor,name";
		$lo = $base -> dbQuery($sqllocation);
		$loc = $lo -> getMenu2('kode_loc',$this ->get_var('kode_loc'),true,false,0,'class="textbox"');
			
	    $sql = "select type_desc,type_id from ss_complain_type where use_for = 1 AND active = 1 order by type_desc";
		$rs_type = $base -> dbQuery($sql);
		$type = $rs_type -> getMenu2('type_id',$this ->get_var('type_id'),true,false,0,'class="textbox"');
	  			
		
		 $tpl->assign(array(
		 		'VLOCATION' => $loc,
		 		'VTYPE' => $type,
			 	'TITLE' 	=>  $base->getLang('Add Complain SS'),
				'yes_checked' => ($this->P['cito']=='true') ? 'checked':'',
				'no_checked' => ($this->P['cito']=='false') ? 'checked':'',
				'YA' => $base->getLang('Ya'),
				'TIDAK' => $base->getLang('No'),
				'ctimecomplain' => $this ->get_var('timecomplain',date("H:i")),
				'cdatecomplain' => $this ->get_var('datecomplain',date("d-m-Y")),
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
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
	
	function sub_input_ss_add($base)/*{{{*/
	{
	    require_once "classes/Swift/Swift.php";
	    require_once "classes/Swift/Swift/Connection/SMTP.php";
			 		
		///$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
		$mst_dir = "./upload_file/complain/";
 
		//$base->db->debug = true;
		$update_id = $_SESSION['userdata']->pid;
		$type_id   = $this->get_var('type_id');
			
		$date = $this->get_var('datecomplain');
		$time = $this->get_var('timecomplain') ;
		$datecomplain = $date." ".$time.":00";
				
		$rec["report"]	= $this->P['COMPLAINNOTE'];
		$rec["is_cito"]		= $this->get_var('cito');
		$rec["lid"]			= $this->get_var('kode_loc');
		$rec["type_id"]			= $type_id;
		$rec["update_id"] 	=	$update_id;
		$rec["create_id"] 	= $update_id;
		$rec["update_date" ] = $datecreate;
		$rec["from_id"]		= $update_id;
		$rec["create_date" ] = 'now()'; //$datecreate;
		$rec["date_complain" ] = $datecomplain;
		
		$sql = "select * from complain_suport_service WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		
		//die($sql);
		
		$rs2 = $base->dbQuery($sql);
		
		$person  = $base->dbGetOne("select name_real from  Person  where pid = ".$update_id);
		$type = $base->dbGetOne("select type_desc from ss_complain_type where type_id = $type_id");
			
		$sqlloc = "select name,floor from  location where lid  = ".$this->get_var('kode_loc');
		$loc = $base->db->Execute($sqlloc);
		if  ($this->get_var('cito') == 'true')
		{$stat = 'darurat';}
		else {$stat = 'tidak darurat';}
		//add nurez karena emailnya error
		

		$message = " Dear, \n Terdapat Perbaikan/hardware baru sebagai berikut : \n\n 1. Tanggal 	: ". date("d-m-Y  H:i:s",$datecomplain). "\n 2. Complain	: ".  $this->P['COMPLAINNOTE'] ."\n 3. Lokasi		: ".  $loc->fields['name'] ." / ".  $loc->fields['floor'] ."\n 4. Type		: ".$type." \n 5. Status Complain	: ". $stat ."\n 6. User		: ". $person ."\n Mohon untuk Segera Ditindak lanjuti. \n\n\n Terima Kasih "	;
	
	
		$messagea =& new Swift_Message("Another Complain",$message);
		$recipients =& new Swift_RecipientList();
		
		// get penerima
		$rs_penerima = $base->dbquery("SELECT * FROM support_contact WHERE is_notif_ss = 't'");
		
		$email_cc = array();
		$nomer_hp = array();
		
		while(!$rs_penerima->EOF)
		{
			if($rs_penerima->fields['phone']!='')
				$nomer_hp[] = $rs_penerima->fields['phone'];
				
			if($rs_penerima->fields['email']!='')
				$email_cc[] = $rs_penerima->fields['email'];

			$rs_penerima->movenext();
		}
		
		$recipients->addTo("teknik@brawijaya.com");
		$recipients->addTo($email_cc);
		
	 	if(!$recipients->null)
		{
				//////if ($swift->send($messagea, $recipients, "support-services@brawijaya.com")) echo "Sent";
				//////else echo "Failed";
		}// Send
		
		if(!empty($nomer_hp))
		{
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
		}
		
		die("<script language>
				alert('".$base->getLang('Data sudah disimpan')."');
				window.opener.location.replace('?mod=input_extra_app&cmd=list_input_ss&".MYSID."');
				window.close();
			</script>");
			
	}
	
	//add driver mobil by nurez:
	function sub_driver($base)/*{{{*/
	{
	 	$tpl = $base->_get_tpl('form_angkut.html');
		$pid = $_SESSION['userdata']->pid;
		
		$tgl1 = $this->get_var('tgl1',date("d-m-Y"));
		$tgl2 = $this->get_var('tgl2',date("d-m-Y"));
		$driver_name = $this->get_var('driver_name');
		
		//echo $sekarang;
		$tpl->defineDynamicBlock(array('row'));
		$mode =  $this->get_var('mode');
		$lihat = $this ->get_var('datecomplain1');
		$lihat2 = $this ->get_var('datecomplain12');
		
		if ($lihat2 != '')
		{$sekarang = $lihat; $sekarang1 = $lihat2;}
		else {$sekarang = $sekarang;$sekarang1 = $sekarang;}

		$addSql = '';
		$addSql = ($driver_name != '') ? " AND c.name_real ILIKE '%$driver_name%' " : "";

		//ALTER TABLE driver ADD COLUMN jam_pesan1 time without time zone;	
		$sql = "SELECT nodrive,get_name(a.create_id) as pembuat,tgl_pesan,(ket_time) as jam_pesan1,
		 				user_pesan,keterangan,driver_id , tgl_create,canceled,get_name(cancel_by)as cancel_by,
						c.name_real as driver
				 FROM driver a
				 		LEFT JOIN support_contact b ON a.driver_id = b.scid
						LEFT JOIN person c ON b.pid = c.pid
				 WHERE tgl_pesan between '$tgl1' and '$tgl2' 
						$addSql
				 ORDER BY tgl_pesan ";
		// echo $sql;

		$rs = $base->db->Execute($sql);

		$sql2 = "delete from driver where tgl_pesan is null";
		$rs2 = $base->db->Execute($sql2);
		$i=1;
		if ($rs->EOF) 
			$tpl->assign('row','<tr><td colspan=10>'.$base->getLang('Tidak Ada Data Pemesanan Kendaraan hari ini').'</tr></td>');         
			
		while(!$rs->EOF)
		{	
			if ($rs->fields['canceled'] =='1')
			{$sts = '<b><font color=red>cancel by</b></font>';} 
			else 
			if ($rs->fields['canceled'] =='2')
			{$sts = '<b>done by</b>';} 
			else
			if ($rs->fields['canceled'] =='3')
			{$sts = '<b>pending by</b>';} 
			else 
			{$sts = '';} 
			
			if ($rs->fields['tgl_pesan'] !== date("Y-m-d"))
			{ $a=  $rs->fields['nodrive']; }
			else
			{$a ='';}
			
			$btn3 = '[<a href="?mod=input_extra_app&cmd=cancel_driver&aksi=3&nodrive={nodrive}" onClick="NewWindow(this.href,\'Confim\',\'500\',\'250\',\'no\');return false;">pending</a>]';
			
			$tpl->assignDynamic('row',array(
				'no'=>$i,
				'nodrive'		=> $rs->fields['nodrive'],
				'pembuat'    	=> $rs->fields['pembuat'],
				'tgl_pesan'    	=> $rs->fields['tgl_pesan'],
				//'jam_pesan'   => $rs->fields['jam_pesan'],
				'jam_pesan1'    => $rs->fields['jam_pesan1'],
				'user_pesan'    => $rs->fields['user_pesan'],
				'keterangan'    => $rs->fields['keterangan'],
				'cancel'    	=> $sts,
				'driver_id'    	=> $rs->fields['driver'], 
				'btn3'    		=> $btn3 ,
				'tglcreate'    	=> $rs->fields['tgl_create'],
				'cancel1'    	=> $rs->fields['cancel_by'],
				
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$i++;
		}   
		
		
	    $sql = "SELECT b.name_real, a.scid 
				FROM support_contact a, person b 
				WHERE a.pid = b.pid AND a.divisi = 'Driver' and is_active='t'
				ORDER BY name_real";
		$rs_type = $base -> dbQuery($sql);
		$cmbdriver = $rs_type -> getMenu2('driver_id',$this ->get_var('driver_id'),true,false,0,'class="textbox"');
		
		
		$tpl->assign(array(
			'VLOCATION' 						=> $loc,
			'VTYPE' 							=> $type,
			'form pengajuan driver' 			=> $base->getLang('Form Pengajuan Driver'),
			'data penyewaan kendaraan dinas'  	=> $base->getLang('Data Penyewaan Kendaraan Dinas'),
			'TITLE' 							=>  $base->getLang('Add Complain'),
			'yes_checked' 						=> ($this->P['cito']=='true') ? 'checked':'',			
			'no_checked' 						=> ($this->P['cito']=='false') ? 'checked':'',
			'YA' 								=> $base->getLang('Ya'),
			'TIDAK' 							=> $base->getLang('No'),
			'ctimecomplain' 					=> $this ->get_var('timecomplain'),
			'cdatecomplain' 					=> $this ->get_var('datecomplain'),
			'VCOMPLAINNOTE' 					=> $this ->P['COMPLAINNOTE'],
			'VDATEINPUT' 						=> date('d-m-Y H:i:s'),
			'cdatecomplain'						=> date('d-m-Y'),
			'VUSERINPUT' 						=>  ucwords($base->dbGetOne("SELECT a.name_real FROM person a WHERE a.pid=".$pid)),
			'USERINPUT'							=> $base->getLang('User Input'),
			'DATETIMEINPUT'						=> $base->getLang('Tanggal Input'),
			'Tanggal Request'					=> $base->getLang('Tanggal Request'),
			'Jam Pemakaian' 					=> $base->getLang('Jam Request'),
			'COMPLAIN' 							=> $base->getLang('Complain'),
			'user pemakai'						=> $base->getLang('user pemakai'),
			'Keterangan'						=> $base->getLang('Keterangan'),
			'fungsi'							=> $base->getLang('Fungsi'),
			'SUBMIT' 							=> $base->getLang('Simpan'),
			'CANCEL' 			 				=> $base->getLang('Batal'),
			'CITO'								=> $base->getLang('Darurat'),
			'sampai'							=> $base->getLang('Sampai'),
			'Periode'							=> $base->getLang('Periode'),
			'cari'								=> $base->getLang('Cari'),
			'selesai'							=> $base->getLang('Selesai'),
			'pending'							=> $base->getLang('Pending'),
			'batal'								=> $base->getLang('batal'),
			'VTGL1'								=> $tgl1,
			'VTGL2'								=> $tgl2,
			'CMBDRIVER'							=> $cmbdriver,
			'VDRIVER_NME'							=> $driver_name,
			'MYSID'								=> MYSID,
		));
	
		if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   $this->tpl = $tpl;
	}/*}}}*/
	
	function sub_driver1($base)/*{{{*/
	{
		// $base->db->beginTrans(); 
		//$base->db->debug = true;
		$create_id = $_SESSION['userdata']->pid;
		$type_id   = $this->get_var('type_id');
		$driver_id	= $this->get_var('driver_id');

		$a1  = $this->get_var('jam1');
		$a2  = $this->get_var('jam12');
		$a3  = $this->get_var('jam2');
		$a4  = $this->get_var('jam22');
		$b= ($a1*100) +$a2;
	      	$c= ($a3*100) +$a4;
		$d= $a1.':'.$a2 .' s/d '. $a3.':'.$a4;
		
			
		$date = split('-', $this->get_var('datecomplain'));
		$time = split(':',$this->get_var('timecomplain')) ;
		//$datecomplain = mktime($time[0],$time[1],0,$date[1],$date[0],$date[2]);

		$next  = $base->dbGetOne("select max(nodrive)+1 from driver ");
		$next  = (!$next) ? 1 : $next ;
		$datecreate = date("d-m-Y  H:i:s",time());
		
		
		$rec["nodrive"] 	= $next ;
		$rec["create_id"] 	= $create_id;
		
		
		$rec["ket_time"] 	= $d;
		$rec["time1"] 	= $b;
		$rec["time2"] 	= $c;
		
		
		$rec["user_pesan"] 	=	$this->get_var('pemakai');
		
		$rec["tgl_create" ] = $datecreate;
		$rec["tgl_pesan" ] =$this->get_var('datecomplain');
	
		//$rec["jam_pesan1"] 	= $jamdtg;
		//$rec["jam_pesan"] 	= $jamblk;
		$rec["driver_id"] 	= $this->get_var('driver_id');
		$rec["keterangan"]	= $this->P['COMPLAINNOTE'];
		
		$sql = "select * from driver WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->db->Execute($sql);
		
		if($base->db->debug) {
			$base->db->rollBackTrans();
			die('debug');
		}
		
		$d1= $this->get_var('driver');
		$tg= $this->get_var('datecomplain');
		$kett= $this->P['COMPLAINNOTE'];
		$uss=$this->get_var('pemakai');
		$smsn='2';
		/*if ($d1== '1')
			//$deriver = '082121601985';
			$deriver = '081387687006';
		if ($d1== '2')
			$deriver = '088802308845';
		if ($d1== '3')
			$deriver = '085719250743';
		if ($d1== '4')
			$deriver = '0817144308';
		if ($d1== '5')
			$deriver = '085719250743';
		if ($d1== '6')
			$deriver = '02199825928';//masi aga salah.. si nur blm..*/
			
		$deriver = $base->dbgetone("SELECT phone FROM support_contact WHERE scid = ".$driver_id);
			  
		if ($smsn !="")
        { 
		
			$msg = "booking driver: \n$tg \n$d \ntujuan: $kett \noleh: $uss" ;
			
			$nomer_hp[] = $deriver ; 
			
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
				//die("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
				system("wget --delete-after \"$v\" 2>>/dev/null 1>>/dev/null");
			}
			
			//die("<script language>alert('".$base->getLang('booking driver sudah ter-sms ke driver ybs.')."');window.location.replace('?mod=input_extra_app&cmd=driver&".MYSID."');</script>");
			die("<script language>alert('".$base->getLang('booking driver berhasil.')."');window.location.replace('?mod=input_extra_app&cmd=driver&".MYSID."');</script>");
			
			$this->tpl = $tpl;
		} 
//-----------------------------sms driver//
		
		die('<script language="javascript">
				window.location.replace(\'?mod=input_extra_app&cmd=driver&'.MYSID.'\');
			</script>');
		
			
		$this->tpl = $tpl;			
		
	}		
	
	function sub_cancel_driver($base)/*{{{*/
	{
 
		//$base->db->debug = true;
		

		$ket = $this->get_var('aksi');
		$no = $this->get_var('nodrive');
		$create_id = $_SESSION['userdata']->pid;
		//ket 1 : cancel by admin ket 2: cancel by user ket 3 : pending ket 4 : done 
		//ALTER TABLE driver ADD COLUMN ket int;

		$sql = "update driver set canceled =$ket, cancel_by = $create_id where nodrive =$no ";
		$rs = $base->db->Execute($sql);

		if ($ket =='1')
		{$gw = 'sudah dibatalkan by user';} 
		else
		if ($ket =='2')
		{$gw = 'done...!';}
		else
		{$gw = 'sudah dibatalkan by admin';}
		
		echo"<script language='javascript'>alert('$gw');</script>";
		echo"<script language='javascript'>window.opener.location.reload();window.close();</script>"; 		
		
	}
//--------------
//==================
//http://192.168.1.13/index.php?mod=input_extra_app&cmd=printlab&%27%20.%20MYSID
 function sub_printlab($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('cardlab.html');
	$autoprint = $this->get_var('autoprint');
    $pid = $this->get_var('pid');

    $sql = "SELECT
      (SELECT data FROM configs WHERE confname='company_name') as company,
      (SELECT data FROM configs WHERE confname='company_address') as addr,
      pid,name_real,name_family, name_marga,sex,date_birth,photo
      FROM person
      WHERE pid='{$pid}'";

    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
      $tpl->echoParsedPage();
      exit;
    }

    srand(time());
    $rnd = rand(0,1000);

	switch($rs->fields['sex'])
	{
		case 'm' : $se='Male';
				   break;
		default  : $se='Female';
				   break;
	}
/*
  if(file_exists('photo/'.$pid.'.'.$rs->fields['photo']))
  {
    $this->cropImage(77, 100, 'photo/'.$pid.'.'.$rs->fields['photo'], 'jpg', 'photo/card/'.$pid.'.'.$rs->fields['photo']);
    $photos = "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>";
  }
  else
  {
    $photos = "";
  }
*/
	$ngaran = $rs->fields['name_real'] . ' ' . $rs->fields['name_marga'];
	$ngaran = substr($ngaran, 0, 20);
    $tpl->assign(array(
      'NAMA'   => $ngaran,
      'PID'  => $pid,
	    'TGL_LAHIR'=>$rs->fields['date_birth'],
	    'SEX'	=> $se,
      //'PHOTO' => "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>",
      'PHOTO' => $photos,
      'SID' => MYSID,
      'RND' => $rnd,
      'NORM' => $this->get_medical_record_id($pid)
    ));
    $tpl->echoParsedPage();
	if($autoprint=='t')
	{
		$htm = "<html><body>" . $tpl->parsedPage() . "</body></html>";
		$this->sub_autoprint_id_card($base,$htm);
	}
    exit;
  }/*}}}*/
//CARD LAB BY NUREZ
//***************


	//add tag buat counter di kasir
	function sub_tag($base)/*{{{*/
	{
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$waktu  = date("d-m-Y  H:i:s",time());

			$soap1="select 'n' from bill_patient_row  where regpid = $regpid and is_billed='t' limit 1";
			$soap = $base->dbGetOne($soap1);

		if ($soap !='n')
		{
		$id  = $base->dbGetOne("select max(id_antri)+1 from tbantrian");
		
		
		$user1 = $_SESSION['userdata']->pid;

		$rec["id_antri"]= $id ;
		$rec["regpid"] 	= $regpid;
		$rec["waktu"] 	= $waktu;
		$rec["user1"] 	= $user1;
		
		$sql = "select * from tbantrian WHERE 1=2";

		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->db->Execute($sql);

		echo"<script language='javascript'>window.close();</script>"; 

		} else 
			{
			echo"<script language='javascript'>window.close();</script>"; 
			//echo"tddk kesave";
			}		
	}	
	
	//add buat edit CC yg error di update dikasir
	function sub_updatecc($base)/*{{{*/
		{
			$base->db->debug = true;
			$cc_id = 2 ;
		
			$sql = "UPDATE insurance_firm  SET gmtid_um = 2,  gmtid_payment =2 FROM firm_type
	  WHERE firm_type.is_cc='t'and firm_type.ftid=6
	  AND insurance_firm.ftid = firm_type.ftid";
			//$rs = $base->db->dbQuery($sql);
			$rs2 = $base->db->Execute($sql);

			if ($cc_id !=='')
			{$gw = 'udah perbaiki oleh anda sendiri, coba lg :D';} 
			else
		
			{$gw = 'cancel...kg ada datanya!';}
		
			echo"<script language='javascript'>alert('$gw');</script>";
			echo"<script language='javascript'>window.close();</script>"; 		
		
		}	
	
//---------
//tambah telp input by user :nurez
function sub_telpon($base)/*{{{*/
	{       //$base->db->debug = true;
                //require_once("config/url.php"); 
                //$url = curPageURL();

                $ip = $_SERVER['REMOTE_ADDR']; echo 'IP anda : '.$ip;

		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
		$time  = date("H:i");
                
		$tpl = $base->_get_tpl('add_phone_it1.html');
		$tpl->defineDynamicBlock(array('row'));
	
		
//edit nuris user by asc biar gampang dicarinya :P
			$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid and a.is_del='f' order by b.name_real asc");
//			$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid");
			$user = $rd->getMenu2('iduser', $this->get_var('iduser'), true, false, 1, 'class="textbox" hidden');
	 
		 $tpl->assign(array(
				'TITLE' 	=>  $base->getLang(' Add Phone IT'),
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
				'VUSERINPUT' =>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid and b.is_del ='f'")),

				'vnpid' =>  ucwords($base->dbGetOne("SELECT a.pid FROM person a,web_users b WHERE b.login_id=$loginid AND a.pid=b.pid and b.is_del ='f'")),
				'USERINPUT'=> $base->getLang('Petugas IT'),
				'DATETIMEINPUT'=> $base->getLang('Tanggal dan Waktu Input'),
				'DATECOMPLAIN'	=> $base->getLang('Tanggal Complain'),
				'TIMECOMPLAIN' 	=> $base->getLang('Jam Complain'),
				'USERCOMPLAIN' 	=> $base->getLang('User Complain'),
				'COMPLAIN' 	=> $base->getLang('Complain'),
				'SUBMIT' => $base->getLang('Simpan'),
				'CANCEL'  => $base->getLang('Batal'),
				'MYSID'=> MYSID,
			      'VUSERCOMPLAIN' => $user,
				'ctimecomplain' => $time  ,
                                'url' => $url  ,
				'cdatecomplain' => $this ->get_var('datecomplain'),
				'VCOMPLAINNOTE' => $this ->get_var('COMPLAINNOTE'),
			        'VDATEINPUT' => $date,
				'VCOMPLAINTYPE' => $complaintype,
				//'vjawaban' => 'Do Not use This for Answer, please verify for answer, thanks',
		));
	
		if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   $this->tpl = $tpl;
	}	
	function sub_telpon1($base)/*{{{*/
	{	
		$ip = $_SERVER['REMOTE_ADDR']; //echo $ip;
                
		$created_id = $_SESSION['userdata']->pid;
		//$uid=$this->get_var('npid');
		$created_date = date('Y-m-d H:i:s');
                //$url=$this->get_var('url');
                $note=$this->get_var('note');
		$smsn=$this->get_var('smsn');

		//$rec["time"]= $this->get_var('timecomplain') ;
		//$rec["date"] = $this->get_var('datecomplain');
		//user complain
		$rec["userid"]= $created_id;
		//petugas IT nya
		$rec["create_id"]= $created_id;
		$rec["create_date"]=date('Y-m-d H:i:s');
		$rec["comp1"]=$this->P['COMPLAINNOTE'];
		$rec["update_id"] =$created_id;
		$rec["ituserid"] =$created_id;
		//add bwt jawaban :
		$rec["lok1"]=$this->P['vjawaban'];
	        $rec["ipad"]= $ip;
		$rec["note"]= $this->get_var('note') ;
		//$base->db -> debug = true;
		$sql = "SELECT * FROM it_phone WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);

$vmr = array ('','loading lemot','internet tidak koneksi','tidak bisa link ke bwcc','mozilla tidak bisa dibuka','tidak bisa ngeprint','plasma mati','pc hank/mati','email internal error','email eksternal error','wifii tidak connect','install aplikasi','keyboard error','mouse error','print label error ','print kartu error','printer error','tidak bisa ngeprint','tidak bisa submit','lupa password','install PC / inul','jam server 100 error','update software teramedik','edit data teramedik','error software teramedik','update software teramedik','minta kirim email','minta scan USB','create user teramedik','create user email','pasang pC / printer','nyalakan pc server bwcc','request user baru','tambah bed','add guarantor baru','tambah akses teramedik','cacncel order OK','sms gateway error','lain-lain');

$comp = $vmr[$this->P['COMPLAINNOTE']];
$person  = $base->dbGetOne("select name_real from  Person  where pid = ".$created_id);

/*
//-------------------------- Swift Mailer
			//Load in the files we'll need
 			require_once "/var/www/teramedik/classes/Swift/Swift.php";
			require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
			 
			//Start Swift
			$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
			 
			//Create the message
			$body = "<br>Ada Complain : $comp <br>keterangan : $note <br>By : $person <br> ip address : $ip <br>harap segera dicek. <br><br>Trims <br>IT Team"; 
			//$message =& new Swift_Message("Another Complain", "My body");
			$message =& new Swift_Message("Complain bwch", $body, "text/html");
                        $emails= "";
			 
			//Now check if Swift actually sends it 
//sementara pke email "nuris", nanti klo dh jalan, baru pke email teramedik@brawijaya.com bwt send all IT team
			if ($swift->send($message,"nuris@brawijaya.com","complain.bwch@brawijaya.com")) echo "email Sent";
			else echo "Failed";
//--------------------------
*/


          if ($smsn !="")
          {
                        
                
                

		$msg = "Ada complain : $comp, $note \nby: $person" ;
		
		//$nomer_hp[] = '02180200297'; //nurez
		//$nomer_hp[] = '02194627245'; //mas bem
		$nomer_hp[] = '087886782946'; //erwin
                $nomer_hp[] = '08567974000'; //micki
                //$nomer_hp[] = '085716381061'; //sylviana 08119891490
		$nomer_hp[] = '08119891490'; //hp IT
		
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
                die("<script language>alert('".$base->getLang('Data sudah disimpan & disms')."');window.close();</script>");
		$this->tpl = $tpl;
        } 
        
		
            /*die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();</script>");*/
die('<script language="javascript">
			                
window.location.replace(\'?mod=telepon1&cmd=komen2\');

			               // window.close();
		                </script>');
		$this->tpl = $tpl;	
	  	// $base->db -> debug = false;
	}/*}}}*/
//---------------------------------
//ganti pass diluar by nurez
function sub_telpon35($base)/*{{{*/
	{
	$login=$this->get_var('login');
	$tpl = $base->_get_tpl('sms2.html');

	$userdata = $_SESSION['userdata']->pid;	
	$hp = $base->dbGetOne("select mobile_nr from  Person  where pid = ".$userdata);	
	if ($hp !="") {$hp2="$hp";} else {$hp2="no number?";} 


		$sql = "SELECT date_part('day',date_birth) as bdate, 
            	date_part('month',date_birth) as bmonth, 
            	date_part('year',date_birth) as byear 	
							FROM person a WHERE a.pid=".$userdata;

			$rs = $base->dbquery($sql);

         $tpl->assign(array(
            'VLOGIN_ID'=>$login_id,
	    'bdate'	=> $rs->fields['bdate'],'bmonth' => $rs->fields['bmonth'],'byear' => $rs->fields['byear'],
            'hp' =>$hp2.''.$data,
            
            ));				
				
	$this->tpl = $tpl;
	}/*}}}*/
//ganti pass diluar by nurez
function sub_telpon336($base)/*{{{*/
	{
		//$base->db -> debug = true;
	
		$userdata = $_SESSION['userdata']->pid;
                $loginid=$this->get_var('login');

$a1=$this->get_var('lahir1');
$a2=$this->get_var('lahir2');
$a3=$this->get_var('lahir3');

		$lahir= "$a3-$a2-$a1"; //YYYY-mm-dd

	 	$sql = "update person set  date_birth ='$lahir',mobile_nr = '$loginid'   where pid= $userdata";
                $rs = $base->dbquery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec);				
				
	

		echo"<script language='javascript'>alert('nice sekali...\nenjoy teramedik :D');</script>";
		echo"<script language='javascript'>window.close();</script>"; 
		$this->tpl = $tpl;

	}/*}}}*/

//ganti dokter, karena jadwal dokternya berubah.. by nurez
function sub_gantidokter($base)/*{{{*/
	{
	$regseq=$this->get_var('regseq');
	$tpl = $base->_get_tpl('gantidokter.html');

	$sql = "SELECT * from regpatient_sequence  where  regseq=".$regseq;
	$rs = $base->dbquery($sql);
	$doc_id=$rs->fields['doc_id'];

	$sql1 = "SELECT 	myconcats(a.name_real, myconcats(' (', myconcats(c.start_hour::varchar
						, myconcats(':', myconcats((CASE WHEN c.start_minute = 0
						  THEN '00' ELSE c.start_minute::varchar END)
						,myconcats('-',myconcats(c.end_hour::varchar
						,myconcats(':', myconcats((CASE WHEN c.end_minute = 0
						  THEN '00' ELSE c.end_minute::varchar END), ')'))))))))) as name_real,c.dsid 
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
					  AND c.weekday=".date('w')." and a.pid=$doc_id
				ORDER BY LOWER(a.name_real), c.start_hour
						";
			
		$rsd = $base->dbquery($sql1);

		$dok=$rsd ->getMenu2('dsid',$doctor_id,true,false,0,'class="textbox"');
         $tpl->assign(array(
            'VLOGIN_ID'=>$login_id,'DOK'=>$dok,'regseq'=>$rs->fields['regseq'],
            'hp' =>$hp2,
            
            ));				
				
	$this->tpl = $tpl;
	}/*}}}*/
///////kirim email keluar dari teramedik:
function sub_email3($base)/*{{{*/
  {
//$base->db -> debug = true; koneknya ada di patient.inc.php dan kasir> downpayment.inc.php dan kasir.inc.php
//$pid = $this->get_var('pid');
//$mbr=$base->dbgetone("select  komen FROM tbkokom where createid=".$pid);
    				
		                $valergy = "<pre><br>
	==========================================
<marquee direction=left width=200> email teramedik </marquee>
                <form name='frm' id='frm' action='?mod=telepon&cmd=email31' method='post'>
	sender : <input type='text' name='penerima' value='' class='textbox' placeholder='email address?'>
	title  : <input type='text' name='judul' value='' class='textbox' placeholder='title email?'>
	body message:
	<textarea name='komen' class='textbox' placeholder='email notes' cols=40 rows=4></textarea>
	 <input type='submit' name='submit' value='submit' class='buttons'><input type='reset' name='reset' value='reset' class='buttons'>
                </form>
	==========================================";
		                echo "$valergy";


                $this->tpl = $tpl;
  }/*}}}*/
function sub_email31($base)/*{{{*/
  {
$title = $this->get_var('judul'); 
$penerima = $this->get_var('penerima'); 
$body = $this->get_var('komen'); 
//-------------------------- Swift Mailer
			//Load in the files we'll need
 			require_once "/var/www/teramedik/classes/Swift/Swift.php";
			require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
			 
			//Start Swift
			$swift =& new Swift(new Swift_Connection_SMTP("192.168.0.13"));
			 
			//Create the message
			//$body = $body ; 
			//$message =& new Swift_Message("Another Complain", "My body");
			$message =& new Swift_Message("$title", $body, "text/html");
                        $emails= "";
			 
			//Now check if Swift actually sends it
			if ($swift->send($message,"$penerima","no-reply@brawijaya.com")) echo "email Sent to $penerima";
			else echo "Failed";
//--------------------------
  }/*}}}*/
///////////
////////////// 
function sub_update_po($base)/*{{{*/
  {		$keyword1=$this ->get_var('act'); $ks =$this->get_var('kode_supp'); $poid =$this->get_var('poid');
		$rd = $base->dbQuery("select nama_supp,kode_supp from mst_supplier order by nama_supp asc");
		$user = $rd->getMenu2('kode_supp', $this->get_var('kode_supp'), true, false, 1, 'class="textbox"');
    		if ($poid=='')	{$DIS='DISABLED=TRUE';}
		                $valergy = "<pre><br>
	==========================================
                <form name='frm' id='frm' action='#' method='post'>
	update kode PO : <input type='text' name='act' value='' placeholder='isi apa saja...ga diisi gbs update' class=textbox>
	$user
	<input type='submit' name='submit' value='submit' class='buttons' $DIS>
                </form>
	==========================================";
		                echo "$valergy";

		
		if ($keyword1!='')

{
		$sql = "update spb_gudang_besar  set kode_supp ='$ks' where po_id='$poid'";
		$rs = $base->db->Execute($sql); echo "<br> update suksess :<br> $sql";
}
                $this->tpl = $tpl;
  }/*}}}*/

////////////// 
function sub_find_po($base)
  {		
  		$keyword1=$this ->get_var('kodepo'); $keyword2=$this ->get_var('supplier');
  		$tpl = $base->_get_tpl('find_po.html');
		

		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
	      // $base->db -> debug = true;


    if ($keyword1 !='') 
	{
        $sql1 = " and (LOWER(po.kode_spbgb) LIKE '%%{$keyword1}%%')";
        
 	}
    
    if ($keyword2 !='') {
    $sql1 = "and (LOWER(po.petugas_peminta) LIKE '%%{$keyword2}%%')";
    
	}
				
		$sql = "SELECT * FROM spb_gudang_besar po WHERE ltrim(po.kode_supp) ='' $sql1";
		$rs = $base->dbQuery($sql);


		
		
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$tpl->assignDynamic('row', array(
					'VNO'			=>	$i++,
					//'VMRN'			=>	
					'VNAMA'			=>	$dp->dbtstamp2string($rs->fields['tgl_spbgb']).' s/d '.$dp->dbtstamp2string($rs->fields['request_ddate']).'<br>'.$rs->fields['petugas_peminta'].'-'.$rs->fields['keterangan'],
					'vps'			=>	$rs->fields['kode_spbgb'], 
					'vlink'			=>	$rs->fields['po_id'],
					
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		
				
		$tpl->assign(array(
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
		
			'VLISTDOK'		=> $dok_ok,
			'VLISTDOK2'		=> $dok_3,
			//'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
  } 

//////////////
//////////////
// RACIKAN
function sub_racikan($base)
  {
	$resep=$this ->get_var('resep');
  	//$base->db->debug = true;
  	$tpl = $base->_get_tpl('racikan.html');
	$dp = new dateparse;
	$tpl1 = & $tpl->defineDynamicBlock('row');
	$tpl2 = & $tpl1->defineDynamicBlock('row1');
	//noreg_new di transaksi, di regpatient no_reg :
	
$nama2 = $base->dbGetOne("select nama_pasien from transaksi where noreg_new ='$resep'");
$tanggal = $base->dbGetOne("select tanggal from transaksi where noreg_new ='$resep'");
$dok = $base->dbGetOne("select get_name(kode_dr) from transaksi where noreg_new ='$resep'");
$mrn = $base->dbGetOne("select norm from transaksi where noreg_new ='$resep'");
	
$noresep = $base->dbGetOne("select no_resep from transaksi where noreg_new ='$resep'");

	$tpl->defineDynamicBlock('row');
	$dt = $this->fill_date_options($base,$tpl);
	
	
	$tpl->assign(array(
		'DATE' => $base->getlang('PERIODE') . ' : ' . $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
		'SID'	 => MYSID,
	));
	
	
	$sql = "SELECT distinct(c.kode_trans_d) as golongan,e.nama_barang AS nama_racikan
   FROM transaksi b, transaksi_puyer_d c, transaksi_d e
  WHERE b.kode_trans = c.kode_trans AND b.kode_trans = e.kode_trans AND e.kode_trans_d = c.kode_trans_d
and b.no_resep ='$noresep'";
	
		
	$rs = $base->dbQuery($sql);


		$rs= $base->db->Execute($sql);
		$count_row= $rs->RecordCount();


	

	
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
		
		if($rs->EOF) 
		$tpl->assign('row', '');

		else {

		while(!$rs->EOF)
		{
$gol = $rs->fields['golongan']; //2039678
$nama23 = $base->dbGetOne("SELECT e.banyak ||'&nbsp;'||e.kode_satuan FROM  transaksi_d e  WHERE e.kode_trans_d ='$gol'");

			$tpl->assignDynamic('row',array(
		     'VPOLI' =>		$rs->fields['nama_racikan'],
		     'vitpid' =>	$rs->fields['golongan'],
		     'vnama' => ucwords($nama),'vitem' =>	     $nama23,
				
					));
			$abc=$rs->fields['golongan'];
			$sql2 = "SELECT b.nama_pasien, b.tanggal, b.nama_user, b.kode_trans, e.embalase, e.tuslah, e.jumlah AS total, c.kode_brg, d.nama_brg AS nama_barang, c.kode_satuan, c.banyak, c.jumlah, c.kode_trans_d, e.nama_barang AS nama_racikan
   FROM transaksi b, transaksi_puyer_d c, mst_barang d, transaksi_d e
  WHERE b.kode_trans = c.kode_trans AND c.kode_brg = d.kode_brg AND b.kode_trans = e.kode_trans AND e.kode_trans_d = c.kode_trans_d
and b.no_resep ='$noresep' and c.kode_trans_d =$abc";
			$rs2 = $base->dbQuery($sql2);
			
			if($rs2->EOF) {
					$tpl1->assignDynamic('row1',array(
						'VDOK' 		=>	'',
						'VST'		=>	'',
						'vnama'		=>	'',
						'vdate'		=>	'',
						'vlike'		=>	'',
						'VP'		=>	''
					));
			} else {
				$vt_sum = 0;
				while(!$rs2->EOF) 				
				{


			
										
					$tpl1->assignDynamic('row1',array(
						'vtgl' 		=>	$rs2->fields['tanggal'],
						'vnama2' 		=>	$rs2->fields['nama_pasien'],
						'VST' 		=>	$rs2->fields['nama_barang'],
						'vnama' 	=>	$logo.'&nbsp;'.$rs2->fields['nama'],
						'VT' 	=>	$rs2->fields['banyak'].'&nbsp;'.$rs2->fields['kode_satuan'],
						
						
					
						
					));
					
				
					
					$tpl1->parseConcatDynamic('row1');
					$rs2->moveNext();
				}
			}
			
			$tpl->assignDynamic('row',array(
							'VT'	=>	$vt_sum,				
					));
			
			$tpl->parseConcatDynamic('row');
			$tpl2->emptyparsedpage();
			$rs->moveNext();
		}
	}		
	

	

	$tpl->assign(array(
		'POLI / DOK'	=>	$base->getLang('Poliklinik') . ' / ' . $base->getLang('Dokter'),
		'ST'			=>	$base->getLang('Total Pasien'),
		'P'			=>	$base->getLang('Persentase'),
		'Tampil'		=>$base->getlang('Tampil'),
		'Tutup'			=>$base->getlang('Tutup'),
'vnama2'			=>$nama2,
'vdok'			=>$dok,
'vtgl'			=>$dp->dbtstamp2string($tanggal),
'vresep'			=>$noresep,
'vnoreg'			=>$mrn.'/'.$resep,
//noreg_new di transaksi, di regpatient no_reg :
'date'			=>date(dd-mm-YYY), 

		
	));
	
	$this->tpl = $tpl;
  } 

////////////// 
function sub_find_racikan($base)
  {		$keyword1=$this ->get_var('resep');
  		$tpl = $base->_get_tpl('racikan2.html');
		

		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
	       //$base->db -> debug = true;

if ($keyword1 !='')
 {
    if (!is_numeric($keyword1)) 
	{
        $sql1 = " where (LOWER(nama_pasien) LIKE '%%{$keyword1}%%')";
        
 	}
    
    else {
    $sql1 = " where norm ='$keyword1'";
    
	}
 }
	
	
		
		
		if ($keyword1 !='')
		{	
		$sql = "SELECT nama_pasien, noreg_new as no_reg,create_time as reg_date from transaksi  $sql1 --limit 50";
	} else { $sql = "SELECT nama_pasien, noreg_new as no_reg,create_time as reg_date from transaksi where norm ='1'";}
		$rs = $base->dbQuery($sql);


		
		
		
		
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				
				
					$tpl->assignDynamic('row', array(
					'VNO'			=>	$i++,
					'VMRN'			=>	$rs->fields['no_reg'],
					'VNAMA'			=>	$rs->fields['reg_date'],
					'vps'			=>	$rs->fields['nama_pasien'],
					
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		
				
		$tpl->assign(array(
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
		
			'VLISTDOK'		=> $dok_ok,
			'VLISTDOK2'		=> $dok_3,
			//'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
  } 

////////////////////////
function sub_gantidokter1($base)/*{{{*/
	{
	$regseq=$this->get_var('regseq');
	$dsid=$this->get_var('dsid');
//$base->db -> debug = true;
	$sql1="update regpatient_sequence set dsid=$dsid where regseq=".$regseq;
        $rs1 = $base->dbquery($sql1); //echo $sql1;
				
/*
                                die('<script language="javascript">
			                window.opener.location.reload();
			                window.close();
		                </script>');
*/
	
	}/*}}}*/
//refdok bwt di menu raadiologi by nurez
function sub_editdok($base)/*{{{*/
  {
$regpid = $this->get_var('regpid');
$id  = $base->dbGetOne("select reg_date from regpatient where regpid=".$regpid);
//edit nuris user by asc biar gampang dicarinya :P
$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid and a.is_del='f' and b.is_doctor='t' order by b.name_real asc");
$user = $rd->getMenu2('vdok', $this->get_var('vdok'), true, false, 1, 'class="textbox"');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=editdok1&regpid={$regpid}' method='post'> {$user}
                <!--&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type='text' name='vdok' value='' class='textbox' placeholder='-1200 = dr. nico febriyanto'>--> 
                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type='submit' name='submit' value='submit' class='buttons'>
                </form> setelah disubmit, direfresh yoo.. ojolali...";
		                echo "ganti dokter ke : $valergy";
                $this->tpl = $tpl;
  }/*}}}*/
function sub_editdok1($base)/*{{{*/
	                { 	
				//$base->db -> debug = true;
				
                                $vdok = $this->get_var('vdok');
				$regpid = $this->get_var('regpid');
	if (($_SESSION['userdata']->is_admin == 't'))
				//if ($regpid !== '')
		    		{
						$sql1="update regpatient set doctor_id='$vdok' where regpid=".$regpid;
				                $rs1 = $base->dbquery($sql1);
						die('<script language="javascript">
							window.open.location.reload();
							window.close();
						</script>');		
				}
				else
				{
					die("<script language>alert('maap, anda bukan admin. hub admin aje.. :D');window.close();</script>");
				}    

	                }

//*************** edit diagnosa by nurez
function sub_editdiagnosa($base)
  {
    $regpid = $this->get_var('regpid');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=perjanjian_baru&cmd=actdiagnosa&regpid=$regpid' method='post'>
                <textarea name='valergi' value='' class='textbox' placeholder='edit first diagnosa here?'></textarea> 
                <input type='submit' name='submit' OnClick='mod=perjanjian_baru&cmd=actdiagnosa(this.frm)' value='submit' class='buttons'>
                </form>";
		                echo "first diagnosa : $valergy";
                $this->tpl = $tpl;
  }/*}}}*/

//add sweep cashier by nurez
function sub_sweep($base)/*{{{*/
  {
//$base->db -> debug = true; koneknya ada di patient.inc.php dan kasir> downpayment.inc.php dan kasir.inc.php
    $regpid = $this->get_var('regpid');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon1&cmd=actsweep&regpid=$regpid' method='post'>
                <input type='text' name='vsweep' value='' class='textbox' placeholder='for DP/payment'> 
                <input type='submit' name='submit' OnClick='mod=telepon1&cmd=actsweep(this.frm)' value='submit' class='buttons'>
                </form>";
		                echo "<br>$valergy";
$idsweep  = $base->dbGetOne("select sweepid from  tbsweep  where regpid =$regpid");
echo "<br>";
$pid = $this->get_var('pid');
 $valergy = "
                <form name='frm' id='frm' action='?mod=telepon1&cmd=actsweep&regpid=$pid' method='post'>
                <input type='text' name='vsweep' value='' class='textbox' placeholder='for insurance'> 
                <input type='submit' name='submit' OnClick='mod=telepon1&cmd=actsweep(this.frm)' value='submit' class='buttons'>
                </form>";
		                echo "$valergy";

                $this->tpl = $tpl;
  }/*}}}*/
function sub_actsweep($base)/*{{{*/
	                { 	//$base->db -> debug = true;
				$nex = @intval($base->dbgetone('SELECT MAX(idsw) FROM tbsweep')) + 1;
                                $regpid = $this->get_var('regpid');
                                $vsweep = $this->get_var('vsweep');
				
                                $sql1="insert into tbsweep (sweepid,regpid,idsw) values ('$vsweep',$regpid,$nex)";
                                $rs1 = $base->dbquery($sql1); echo $sql1;
				

                                die('<script language="javascript">
			                window.opener.location.reload();
			                window.close();
		                </script>');

	                }
		//add nurez
		//add sweep cashier by nurez
		function sub_bmc3($base)/*{{{*/
		{
			//$base->db -> debug = true; koneknya ada di patient.inc.php dan kasir> downpayment.inc.php dan kasir.inc.php
			$pid = $this->get_var('pid');
			$is_catpasien = $this->get_var('is_catpasien');
			
			if($is_catpasien=='t')
			{
				$mbr=$base->dbgetone("select  patient_note FROM person where pid=".$pid);
				$membershipnotes = "Catatan Pasien";
			}
			else
			{
				$mbr=$base->dbgetone("select  komen FROM tbkokom where createid=".$pid);
				$membershipnotes = "Member Description";
			}
			
			$valergy = "<form name='frm' id='frm' action='?mod=telepon&cmd=bmc33&is_catpasien=".$is_catpasien."&pid=$pid' method='post'>
					<textarea name='komen' class='textbox' placeholder='".$membershipnotes."' cols=40 rows=4 style='width:100%'>$mbr</textarea><br>&nbsp;
					<input type='submit' name='submit' OnClick='mod=telepon&cmd=bmc33&pid=$pid(this.frm)' value='submit' class='buttons'>
					</form>";
			echo "<br> $valergy";
			echo "<br>";
			
			
			$this->tpl = $tpl;
		}/*}}}*/
		
	function sub_bmc33($base)/*{{{*/
	{ 	//$base->db -> debug = true;
		
		$is_catpasien = $this->get_var('is_catpasien');
		$komen = $this->get_var('komen');
		$pid = $this->get_var('pid'); 
		
		if($is_catpasien == 't')
		{
				$sql1="update person set patient_note = '$komen', modify_id=".$_SESSION['userdata']->pid.", modify_time='now()' WHERE pid=$pid";
				$rs1 = $base->dbquery($sql1); //echo $sql1;
		}
		else
		{
			$nex = @intval($base->dbgetone('SELECT MAX(idkom) FROM tbkokom')) + 1;
			
			$user=$_SESSION['userdata']->pid;
			$cek=$base->dbgetone("SELECT createid FROM tbkokom where createid=".$pid);				
			if ($cek=='')
			{
				$sql1="insert into tbkokom (komen,createid,idkom,itpid,create_date) values ('$komen',$pid,$nex,$user,now())";
				$rs1 = $base->dbquery($sql1); //echo $sql1;
			}
			else
			{
				$sql1="update tbkokom set komen='$komen',itpid=$user,create_date='now()' where createid=$pid";
				$rs1 = $base->dbquery($sql1); //echo $sql1;
			}
		}
		
	   die('<script language="javascript">
				window.opener.location.reload();
				window.close();
			</script>');
	}
	
////add kode upload di MR
function sub_kodemr($base)/*{{{*/
  {
$nex = $base->dbgetone('SELECT cat_no FROM scan_file_group order by sfgid desc');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=kodemr2' method='post'><br>&nbsp;&nbsp;&nbsp;
		<input type='text' name='ket1' class='textbox' placeholder='name scan group' title='name scan group'> <input type='text' name='ket2' class='textbox' value='$nex' placeholder='CAT_NO' size=8 title='isilah dgn : $nex +1 yaa..'><br>&nbsp;
                <textarea name='ket3' class='textbox' placeholder='deskripsi file group? semua hrs diisi lengkap, krna akan mempengaruhi tampilan list file upload. untuk cat_no, isilah dgn : $nex +1 yaa..' title='deskripsi file group? semua hrs diisi lengkap, krna akan mempengaruhi tampilan list file upload.' cols=40 rows=4></textarea>
		<br>&nbsp;&nbsp;&nbsp;
                <input type='submit' name='submit' OnClick='mod=telepon&cmd=kodemr2(this.frm)' value='submit' class='buttons'>
		<input type='reset' name='reset'  value='reset' class='buttons'>             
		</form>";
		                echo "<br>&nbsp;&nbsp;&nbsp; create kode group scan file: <br> $valergy";
echo "<br>";


                $this->tpl = $tpl;
  }/*}}}*/
function sub_kodemr2($base)/*{{{*/ //http://192.168.1.12/login.php?mod=telepon&cmd=kodemr add nurez
	                {       //$base->db -> debug = true;
				$nex = @intval($base->dbgetone('SELECT MAX(sfgid) FROM scan_file_group')) + 1;
                                $ket1 = $this->get_var('ket1');
				$ket2 = $this->get_var('ket2');//cat_no
				$ket3 = $this->get_var('ket3');
								

                $sql1="insert into scan_file_group (sfgid,cat_no,group_name,description) values ($nex,'$ket2','$ket1','$ket3')";
                $base->dbquery($sql1); //echo $sql1;
		die('<script>window.location.replace("?mod=rekam_medis&'.MYSID.'");</script>');

				
		
                               
		                


	                }

function sub_telpon31($base)/*{{{*/
	{
	$login=$this->get_var('login');
$tpl = $base->_get_tpl('sms1.html');			
				
	$this->tpl = $tpl;
	}/*}}}*/


function sub_telpon33($base)/*{{{*/
	{	
	
	$ip = $_SERVER['REMOTE_ADDR']; //echo $ip;
        $created_date = date('Y-m-d');
        //menghindari input lebih dari 5 x..
	/*
        $sql_lab = "SELECT count(itpid) FROM it_phone WHERE  date(create_date) = '$created_date' and ipad = '$ip' ";
        
	if($base->dbGetOne($sql_lab)=='5')
	{
		$tpl = $base->_get_tpl('message_action.html');
		$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('<font color=blue><blink>anda sudah 5 x input hari ini,harap login.'),
			'CLOSE'		=> $base->getLang('Tutup'),
		));
		return $this->tpl = $tpl;
	}
         */       
		//$created_id = -1030;
		//$uid=$this->get_var('npid');
		$created_date = date('Y-m-d H:i:s');
                $loginid=$this->get_var('login');

$a1=$this->get_var('lahir1');
$a2=$this->get_var('lahir2');
$a3=$this->get_var('lahir3');

		$lahir= "$a3-$a2-$a1"; //YYYY-mm-dd
		
                
		

		//$rec["time"]= $this->get_var('timecomplain') ;
		//$rec["date"] = $this->get_var('datecomplain');
		//user complain
		$rec["userid"]= $loginid;
		//petugas IT nya
		$rec["create_id"]= $loginid;
		$rec["create_date"]=date('Y-m-d H:i:s');
		$rec["comp1"]=19;
		$rec["update_id"] =$created_id;
		//$rec["ituserid"] =$created_id;
		//add bwt jawaban :
		$rec["lok1"]= 37;
	        $rec["ipad"]= $ip;
		$rec["note"]= "ganti password login dgn nama: $loginid" ;
		//$base->db -> debug = true;
		
/*
$vmr = array ('','loading lemot','internet tidak koneksi','tidak bisa link ke bwcc','mozilla tidak bisa dibuka','tidak bisa ngeprint','plasma mati','pc hank/mati','email internal error','email eksternal error','wifii tidak connect','install aplikasi','keyboard error','mouse error','print label error ','print kartu error','printer error','tidak bisa ngeprint','tidak bisa submit','lupa password','install PC / inul','jam server 100 error','update software teramedik','edit data teramedik','error software teramedik','update software teramedik','minta kirim email','minta scan USB','create user teramedik','create user email','pasang pC / printer','nyalakan pc server bwcc','request user baru','tambah bed','add guarantor baru','tambah akses teramedik','cacncel order OK','sms gateway error','lain-lain');

$comp = $vmr[$this->P['COMPLAINNOTE']];
//$person  = $base->dbGetOne("select name_real from  Person  where pid = ".$created_id);

//-------------------------- Swift Mailer
			//Load in the files we'll need
 			require_once "/var/www/teramedik/classes/Swift/Swift.php";
			require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
			 
			//Start Swift
			$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
			 
			//Create the message
			$body = "<br>Ada Complain : $comp <br>keterangan : $note <br>By : $person <br> ip address : $ip <br>harap segera dilakukan pengecekan. <br><br>Trims <br>IT Team"; 
			//$message =& new Swift_Message("Another Complain", "My body");
			$message =& new Swift_Message("Complain bwch", $body, "text/html");
                        $emails= "";
			 
			//Now check if Swift actually sends it
			if ($swift->send($message,"nuris@brawijaya.com","complain.bwch@brawijaya.com")) echo "email Sent";
			else echo "Failed";
//--------------------------
*/

//$base->db -> debug = true;
$cekhp  = $base->dbGetOne("select a.mobile_nr from  person a,web_users b where a.pid=b.pid and b.login_name= '$loginid' and date(a.date_birth)='$lahir'");
$ceklahir  = $base->dbGetOne("select date(a.date_birth) from  person a,web_users b where a.pid=b.pid and b.login_name= '$loginid' and date(a.date_birth)='$lahir'");
echo $ceklahir;echo $lahir;

if($cekhp =="" || $ceklahir !== $lahir)
{echo "nomer hp/tgl lahir tidak ada. harap melengkapi pada saat login di teramedik\nthanks";
 return false;} else {$smsn='2';}


          if ($smsn !="" || $loginid !="")
          {
		///nyimpen di tabel complain
                $sql = "SELECT * FROM it_phone WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);        
                         
   		$nohp  = $base->dbGetOne("select mobile_nr from  person a,web_users b where a.pid=b.pid and b.login_name= '$loginid'");
			//random pass number
     		$passbaru1  = $base->dbGetOne("SELECT pid FROM person ORDER BY RANDOM() LIMIT 1 ");
			//random pass huruf
		$passbaru2  = $base->dbGetOne("SELECT ipadd FROM emp_log where emplogid  between 1 and 20 ORDER BY RANDOM() LIMIT 1 ");
		$passbaru= "$passbaru1$passbaru2";

                $date4 = date("Y-m-d  H:i:s",time());   
                $sql2 = "update web_users set  login_pass = md5('$passbaru'),change_pass_time = '$date4',is_lock = 'f' where login_name= '$loginid'";
                $rs2 = $base->dbquery($sql2);
                //$sqli = $base->db->getUpdateSQL($rs,$rec); 
                
		//$msg = "Ada complain : $comp, $note \nby: $person" ;
		$msg = "login teramedik \nhttp://192.168.1.12 \nuser: $loginid \nPass: $passbaru" ;

		$nomer_hp[] = $nohp; 
		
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
                die("<script language>alert('".$base->getLang('Data sudah terkirim ke hp anda')."');window.close();</script>");
		$this->tpl = $tpl;
        } 
        
		
         /* die("<script language>alert('".$base->getLang('Data sudah terkirim ke hp anda')."');window.close();</script>");*/
		$this->tpl = $tpl;	
	  	// $base->db -> debug = false;
	}/*}}}*/	
//---------diluar
function sub_telpon22($base)/*{{{*/
	{       //$base->db->debug = true;
                //require_once("config/url.php"); 
                //$url = curPageURL();

                $ip = $_SERVER['REMOTE_ADDR']; echo 'IP anda : '.$ip;

		//$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
		$time  = date("H:i");
                
//edit nuris user by asc biar gampang dicarinya :P
		$rd = $base->dbQuery("select b.name_real,a.pid as iduser from web_users a, person b where a.pid = b.pid and a.is_del='f' order by b.name_real asc");
		$user = $rd->getMenu2('iduser', $this->get_var('iduser'), true, false, 1, 'class="textbox"');

		$tpl = $base->_get_tpl('add_phone_it22.html');
		$tpl->defineDynamicBlock(array('row'));
	
		
	 
		 $tpl->assign(array(
				'TITLE' 	=>  $base->getLang(' Add Phone IT'),
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
				
				'USERINPUT'=> $base->getLang('Petugas IT'),
				'DATETIMEINPUT'	=> $base->getLang('Tanggal dan Waktu Input'),
				'DATECOMPLAIN'	=> $base->getLang('Tanggal Complain'),
				'TIMECOMPLAIN' 	=> $base->getLang('Jam Complain'),
				'USERCOMPLAIN' 	=> $base->getLang('User Complain'),
				'COMPLAIN' 	=> $base->getLang('Complain'),
				'SUBMIT' 	=> $base->getLang('Simpan'),
				'CANCEL'  	=> $base->getLang('Batal'),
				'MYSID'		=> MYSID,
			        'VUSER' 	=> $user,
				'ctimecomplain' => $time  ,
                                'url' => $url  ,
				'cdatecomplain' => $this ->get_var('datecomplain'),
				'VCOMPLAINNOTE' => $this ->get_var('COMPLAINNOTE'),
			        'VDATEINPUT' => $date,
				'VCOMPLAINTYPE' => $complaintype,
		));
	
		if ($this->page_msg != ""){
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else{
				$tpl->assign('ERRORMSG', '');
			}		
	   $this->tpl = $tpl;
	}
//refdok bwt di menu raadiologi by nurez
function sub_refdok($base)/*{{{*/
  {
//-745 ref dokter test : attila : -236
    		$romid = $this->get_var('romid');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=refdok1&romid=$romid' method='post'>
                <input type='text' name='vdok' value='' class='textbox'> 
                <input type='submit' name='submit' value='submit' class='buttons'>
                </form>max: 50 char";
		                echo "other ref doctor? : $valergy";
                $this->tpl = $tpl;
  }/*}}}*/
function sub_refdok1($base)/*{{{*/
	                { 	
				$base->db -> debug = true;
				$id  = $base->dbGetOne("select max(idsw)+1 from tbsweep");
                                $dok = $this->get_var('vdok');
				$romid = $this->get_var('romid');
				
                                $sql1="insert into tbsweep (idsw,sweepid,regpid,is_rad) values ($id,'$dok',$romid,'y')";
                                $rs1 = $base->dbquery($sql1); echo $sql1;
				
				
                                die('<script language="javascript">
			                window.open.location.reload();
			                window.close();
		                </script>');

	                }
//ganti pid, karena salah input soap by nurez
function sub_delreg($base)/*{{{*/
  {
$regpid = $this->get_var('regpid');
$id  = $base->dbGetOne("select reg_date from regpatient where regpid=".$regpid);
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=delreg1&regpid={$regpid}' method='post'>
                <input type=text name=batal value='' placeholder='pid here ex:123'>
                <input type='submit' name='submit' value='submit' class='buttons'>
                </form>";
		                echo "ganti PID registrasi : $valergy";
                $this->tpl = $tpl;
  }/*}}}*/
function sub_delreg1($base)/*{{{*/
	                { 	
				$base->db -> debug = true;
				
                                $pid = $this->get_var('batal');
				$regpid = $this->get_var('regpid');
				if ($_SESSION['userdata']->is_admin =='t')
		    		{
				if ($vdok==1)	{
						$sql1="update regpatient set pid=$pid where regpid=".$regpid;
				                $rs1 = $base->dbquery($sql1);
						die('<script language="javascript">
							window.open.location.reload();
							window.close();
						</script>');
						}		
				}
				else
				{
					die("<script language>alert('maap, anda bukan admin. hub admin aje.. :D');window.close();</script>");
				}    

	                }

//refdok bwt di menu raadiologi by nurez
function sub_edittgl($base)/*{{{*/
  {
$regpid = $this->get_var('regpid');
$id  = $base->dbGetOne("select reg_date from regpatient where regpid=".$regpid);
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=edittgl1&regpid={$regpid}' method='post'>
                <input type='text' name='vdok' value='{$id}' class='textbox' placeholder='2009-03-18 18:56:00'> 
                <input type='submit' name='submit' value='submit' class='buttons'>
                </form> setelah disubmit, direfresh yoo.. ojolali...";
		                echo "back date to : $valergy";
                $this->tpl = $tpl;
  }/*}}}*/
function sub_edittgl1($base)/*{{{*/
	                { 	
				//$base->db -> debug = true;
				
                                $vdok = $this->get_var('vdok');
				$regpid = $this->get_var('regpid');
	//if (($_SESSION['userdata']->is_admin == 't')
 //|| ($_SESSION['userdata']->pid== -807) || ($_SESSION['userdata']->pid== -1255) || ($_SESSION['userdata']->pid== -475) )
				if ($regpid !== '')
		    		{
						$sql1="update regpatient set reg_date='$vdok' where regpid=".$regpid;
				                $rs1 = $base->dbquery($sql1);
						die('<script language="javascript">
							window.open.location.reload();
							window.close();
						</script>');		
				}
				else
				{
					die("<script language>alert('maap, anda bukan admin. hub admin aje.. :D');window.close();</script>");
				}    

	                }

function sub_pesan($base)/*{{{*/
  {
    				
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=pesan3' method='post'>
                <textarea name='komen' class='textbox' placeholder='write PM here..' cols=40 rows=4>$mbr</textarea><br>&nbsp;
                <input type='submit' name='submit' OnClick='?mod=telepon&cmd=pesan3(this.frm)' value='sent?' class='buttons'>
                </form>";

		                echo "<br>&nbsp; PM Desc: <br> $valergy";
echo "<br>";


                $this->tpl = $tpl;
  }/*}}}*/
function sub_pesan34($base)/*{{{*/
	                { 	//$base->db -> debug = true;

//messages : meid,dept=1,isi,frompid,create_time,pid
				$nex = @intval($base->dbgetone('SELECT MAX(idkom) FROM tbkokom')) + 1;
                                $komen = $this->get_var('komen');
                                $pid = $this->get_var('pid'); 
				$user=$_SESSION['userdata']->pid;
$cek=$base->dbgetone("SELECT createid FROM tbkokom where createid=".$pid);				
if ($cek=='')
{
                $sql1="insert into tbkokom (komen,createid,idkom,itpid,create_date) values ('$komen',$pid,$nex,$user,now())";
                $rs1 = $base->dbquery($sql1); //echo $sql1;
}
else
{
  		$sql1="update tbkokom set komen='$komen',itpid=$user,create_date='now()' where createid=$pid";
                $rs1 = $base->dbquery($sql1); //echo $sql1;


}
				

                                die('<script language="javascript">
			                window.opener.location.reload();
			                window.close();

		                </script>');



	                }

function sub_telpon23($base)/*{{{*/
	{	
	$ip = $_SERVER['REMOTE_ADDR']; //echo $ip;
        $created_date = date('Y-m-d');
        //menghindari input lebih dari 5 x..
        $sql_lab = "SELECT count(itpid) FROM it_phone WHERE  date(create_date) = '$created_date' and ipad = '$ip' ";
        
	if($base->dbGetOne($sql_lab)=='5')
	{
		$tpl = $base->_get_tpl('message_action.html');
		$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('<font color=blue><blink>anda sudah 5 x input hari ini,harap login!'),
			'CLOSE'		=> $base->getLang('Tutup'),
		));
		return $this->tpl = $tpl;
	}
                
		$created_id = $this->get_var('iduser');
		//$uid=$this->get_var('npid');
		$created_date = date('Y-m-d H:i:s');
                $url=$this->get_var('url');
                $note=$this->get_var('note');
		$smsn=$this->get_var('smsn');

		//$rec["time"]= $this->get_var('timecomplain') ;
		//$rec["date"] = $this->get_var('datecomplain');
		//user complain
		$rec["userid"]= $created_id;
		//petugas IT nya
		$rec["create_id"]= $created_id;
		$rec["create_date"]=date('Y-m-d H:i:s');
		$rec["comp1"]=$this->P['COMPLAINNOTE'];
		$rec["update_id"] =$created_id;
		$rec["ituserid"] =$created_id;
		//add bwt jawaban :
		$rec["lok1"]=$this->P['vjawaban'];
	        $rec["ipad"]= $ip;
		$rec["note"]= $this->get_var('note') ;
		//$base->db -> debug = true;
		$sql = "SELECT * FROM it_phone WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);

$vmr = array ('','loading lemot','internet tidak koneksi','tidak bisa link ke bwcc','mozilla tidak bisa dibuka','tidak bisa ngeprint','plasma mati','pc hank/mati','email internal error','email eksternal error','wifii tidak connect','install aplikasi','keyboard error','mouse error','print label error ','print kartu error','printer error','tidak bisa ngeprint','tidak bisa submit','lupa password','install PC / inul','jam server 100 error','update software teramedik','edit data teramedik','error software teramedik','update software teramedik','minta kirim email','minta scan USB','create user teramedik','create user email','pasang pC / printer','nyalakan pc server bwcc','request user baru','tambah bed','add guarantor baru','tambah akses teramedik','cacncel order OK','sms gateway error','lain-lain');

$comp = $vmr[$this->P['COMPLAINNOTE']];
$person  = $base->dbGetOne("select name_real from  Person  where pid = ".$created_id);

//bwt klo si dh minta di emailin complainnya
/*
//-------------------------- Swift Mailer
			//Load in the files we'll need
 			require_once "/var/www/teramedik/classes/Swift/Swift.php";
			require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
			 
			//Start Swift
			$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
			 
			//Create the message
			$body = "<br>Ada Complain : $comp <br>keterangan : $note <br>By : $person <br> ip address : $ip <br>harap segera dilakukan pengecekan. <br><br>Trims <br>IT Team"; 
			//$message =& new Swift_Message("Another Complain", "My body");
			$message =& new Swift_Message("Complain bwch", $body, "text/html");
                        $emails= "";
			 
			//Now check if Swift actually sends it
			if ($swift->send($message,"nuris@brawijaya.com","complain.bwch@brawijaya.com")) echo "email Sent";
			else echo "Failed";
//--------------------------
*/


          if ($smsn !="")
          {
                        
                
                

		$msg = "Ada complain : $comp, $note \nip: $ip \ $person" ;
		
		$nomer_hp[] = '085694943500'; //mamat
		//$nomer_hp[] = '02194627245'; //mas bem
		$nomer_hp[] = '087886782946'; //erwin
                $nomer_hp[] = '08567974000'; //micki
                $nomer_hp[] = '08119891490'; //hp IT
		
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
                die("<script language>alert('".$base->getLang('Data sudah disimpan & disms')."');window.close();</script>");
		$this->tpl = $tpl;
        } 
        
		
            die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.close();</script>");
		$this->tpl = $tpl;	
	  	// $base->db -> debug = false;
	}/*}}}*/	
//--------diluar
//tambah del membership nurez
function sub_delbmc($base)/*{{{*/
	{
		//$base->db->debug = true; test nya : 49501
		$mp_id = $this->get_var('mp_id');
		$create_id = $_SESSION['userdata']->pid;
		$create = $base->dbgetOne("SELECT name_real FROM person WHERE pid=$create_id");

        	//$sql2 = "UPDATE membership_person SET membership_id ='9' WHERE mp_id=$mp_id";
		$sql2 = "delete from membership_person WHERE mp_id=$mp_id";
         	$rs2 = $base->dbquery($sql2);

		if ($login_id !=='')
		{$gw = 'data sudah di delete\n\n\ thanks';} 
		else
		{$gw = 'error no pid?';}
		
		echo"<script language='javascript'>alert('$gw');</script>";
		echo"<script language='javascript'>window.close();</script>"; 	

		//kirim inpohh via email , klo gbs.. pake require once by nurez
		//require_once "/var/www/teramedik/classes/Swift/Swift.php";
	      	//require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";

		$message = " Dear, ada hapus membership dgn mpid =$mp_id ,\nentry by:$create ";
	
		require_once "/var/www/teramedik/classes/Swift/Swift.php";
	        require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
		$swift =& new Swift(new Swift_Connection_SMTP("192.168.0.13"));

		$messagea =& new Swift_Message("Delete BMC",$message);
		$recipients =& new Swift_RecipientList();
		$recipients->addTo("nuris@brawijaya.com");
		//$recipients->addTo("yulianti@brawijaya.com");
		//$recipients->addCc("it@brawijaya.com");
		//$recipients->addCc("nuris@brawijaya.com");
		
		
		
	 	if(!$recipients->null)
		{
				if ($swift->send($messagea, $recipients, "bmc-delete@brawijaya.com")) echo "Sent";
				else echo "Failed";
		}// Send
		die("<script>window.opener.location.replace('?mod=kasir&{MYSID}');</script>");
		//end kirim
		$this->tpl = $tpl;	
		
	}

///----------

	function sub_edit_soap($base)/*{{{*/
	{
 
		//$base->db->debug = true;
/*
		regpid: <input type='text' name='vreg' value='$dok3' class='textbox' placeholder=''>
	doc id: <input type='text' name='vdoc' value='$dok' class='textbox' placeholder=''>
	crt id: <input type='text' name='vcreate' value='$dok4' class='textbox' placeholder=''>
	time  : <input type='text' name='vtime' value='$dok14' class='textbox' placeholder=''>

	SOap  :<textarea name='vsoap' class='textbox' placeholder='' cols=40 rows=12>$dok2</textarea>

*/ 
 $doctor_id= $this->get_var('vdoc');
 $create_id = $this->get_var('vcreate');
$create_time= $this->get_var('vtime');
$diagnosa = $this->get_var('vsoap');
$odid = $this->get_var('odid');
//, diagnosa='$diagnosa'

		$sql = "update ops_diagnosa set doctor_id = $doctor_id, create_id=$create_id, create_time ='$create_time' ,diagnosa='$diagnosa' where odid =$odid  ";
		$rs = $base->db->Execute($sql);

		
		echo"<script language='javascript'>alert('$gw');</script>";
		echo"<script language='javascript'>window.close();</script>"; 
		
		
	}

//---------	
	
	function sub_ss_status($base)/*{{{*/
	{
	 	$tpl = $base->_get_tpl('status_ss.html');
		$loginid = $_SESSION['userdata']->login_id;
		$date = date("d-m-Y  H:i:s");
		$tpl->defineDynamicBlock(array('row'));
		$cssid =  $this->get_var('cssid');
	 	
		$sql = "select  * from complain_suport_service a where cssid = $cssid";
		$lo = $base -> dbQuery($sql);
		
		$tpl->assign(array(
		 		'VLOCATION' => $loc,
			 	'TITLE' 	=>  $base->getLang('Add Complain'),
				'yes_checked' => ($this->P['cito']=='true') ? 'checked':'',
				'no_checked' => ($this->P['cito']=='false') ? 'checked':'',
				'YA' => $base->getLang('Ya'),
				'TIDAK' => $base->getLang('No'),
				'ctimecomplain' => $this ->get_var('timecomplain'),
				'cdatecomplain' => $this ->get_var('datecomplain'),
				'VCOMPLAINNOTE' => $this ->P['COMPLAINNOTE'],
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
	
	function _send_mail(&$base,$from,$to,$subject,$message)/*{{{*/
	{
		require_once "/var/www/brawijaya_v3.1/classes/Swift/Swift.php";
	        require_once "/var/www/brawijaya_v3.1/classes/Swift/Swift/Connection/SMTP.php";
	   	$swift =& new Swift(new Swift_Connection_SMTP("192.168.0.13"));
		 	
		$messagea =& new Swift_Message($subject,$message);
		$recipients =& new Swift_RecipientList();
		$recipients->addTo($from);
		$recipients->addCc($to);
		
	 	if(!$recipients->null)
		{
				if ($swift->send($messagea, $recipients, $from)) echo "Sent";
				else echo "Failed";
		}// Send
	
	}
/////////////////////// edit mrn  app karena tiap doble mrn app dihari yg sama tidak bisa..

function sub_editapp($base)/*{{{*/
	                {
		
		                $regpid = $this->get_var('peid');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=editapp1&peid=$regpid' method='post'>
                <input type='text' name='valergi' value='' class=textbox> 
                <input type='submit' name='submit' OnClick='?mod=telepon&cmd=editapp1&peid=$regpid(this.frm)' value='submit'>
                </form>";
		                echo "App disamping , akan di ganti dgn MRN : $valergy";
                $this->tpl = $tpl;
                               	
	                }

                function sub_editapp1($base)/*{{{*/
	                {	$base->db -> debug = true;
                                $regpid = $this->get_var('peid');
                                $alergi = $this->get_var('valergi');
                               		
                                $sql1="update perjanjian set pid = '$alergi'  where peid = $regpid";
                                $rs = $base->db->Execute($sql1); 


	                }
                //add nurez
///////////////////////// del app yg batal atw pindah ke IP..

function sub_delapp($base)/*{{{*/
	                {
		
		                $regpid = $this->get_var('peid');
		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=delapp1&peid=$regpid' method='post'>
                <input type='text' name='valergi' value='' class=textbox placeholder='reason: isi apa aja.. asal ga kosong'> 
                <input type='submit' name='submit' value='submit'>
                </form>";
		                echo "App tersebut akan di hapus? : $valergy";
                $this->tpl = $tpl;
                               	
	                }

                function sub_delapp1($base)/*{{{*/
	                {	$base->db -> debug = true;
                                $regpid = $this->get_var('peid');
                                $alergi = $this->get_var('valergi');
                               	if ($alergi !=''){	
                                $sql1="delete from perjanjian  where peid =".$regpid; 
				//$sql1 ="delete from regpatient_sequence  where regpid =".$regpid;
                                $rs = $base->db->Execute($sql1);
 				$sql12="delete from perjanjian  where peid =".$regpid; 
				//$sql1 ="delete from regpatient_sequence  where regpid =".$regpid;
                                $rs = $base->db->Execute($sql12); } else {echo "harap input reasonnya dul...";}


	                }
                //add nurez



function sub_kecamatan($base)/*{{{*/
	                { 	
		$base->db -> debug = true;
				
		$pid = $this->get_var('pid');
		$userid = $_SESSION['userdata']->pid;
		
		//kecamatan jd mrn trs diubah jadi foto, select by kecamatan 
			
		
		$sql = "update person set kecamatan='$pid' where pid=$userid";
		$rs = $base->db->Execute($sql); //echo $sql;
		//$gw = 'delete/flag user OK';
		
		/*echo"<script language='javascript'>window.close();</script>";*/

		}

function sub_kecamatan1($base)/*{{{*/
  {

		                $valergy = "
                <form name='frm' id='frm' action='?mod=telepon&cmd=kecamatan' method='post'><br>&nbsp;&nbsp;&nbsp;
		<input type='text' name='pid' class='textbox' placeholder='MRN bwch anda?' title='name scan group'> 

                <input type='submit' name='submit' OnClick='mod=telepon&cmd=kecamatan(this.frm)' value='submit' class='buttons'>
		             
		</form>";
		                echo "<br>&nbsp;&nbsp;&nbsp; connect to foto bwch: <br> $valergy";
echo "<br>";


                $this->tpl = $tpl;
  }/*}}}*/

function sub_radiologi($base)/*{{{*/
  {
$romid = $this->get_var('roid');
$umur4 = $base->dbGetOne("SELECT history FROM radiologi_order WHERE  history !='' and roid='$romid'");

		                $valergy = "
   <form name='frm' id='frm' action='?mod=telepon1&cmd=radiologi1' method='post'><br>&nbsp;&nbsp;&nbsp;
   <input type='text' name='pid' class='textbox' placeholder='usia pasien?' title='ubah usia lahir?' value='$umur4'>
<input type='text' name='pid2' class='textbox' placeholder='dokter pengganti?' title='dokter pengganti?' value=''>
<input type='hidden' name='romid' value='$romid'>
   <input type='submit' name='submit' value='submit' class='buttons'>
		             

		</form>";
		                echo "<br>&nbsp;&nbsp;&nbsp; update usia ps/dokter penganti: <br> $valergy";
echo "";


                $this->tpl = $tpl;
  }/*}}}*/

function sub_radiologi3($base)/*{{{*/
  {
$romid = $this->get_var('roid');
$umur4 = $base->dbGetOne("SELECT history FROM radiologi_order WHERE  history !='' and roid='$romid'");

		                $valergy = "
   <form name='frm' id='frm' action='?mod=telepon1&cmd=radiologi1&nama=1' method='post'><br>&nbsp;&nbsp;&nbsp;
<input type='text' name='pid2' class='textbox' placeholder='dokter pengganti?' title='dokter pengganti?' value=''>
<input type='hidden' name='romid' value='$romid'>
   <input type='submit' name='submit' value='submit' class='buttons'>
		             

		</form>";
		                echo "<br>&nbsp;&nbsp;&nbsp; update dokter penganti: <br> $valergy";
echo "";


                $this->tpl = $tpl;
  }/*}}}*/
function sub_radiologi1($base)/*{{{*/
	        { 	
		$base->db -> debug = true;
				
		$pid = $this->get_var('pid'); $pid2 = $this->get_var('pid2');
		$roid = $this->get_var('romid'); $nama1 = $this->get_var('nama');
		
		//kecamatan jd mrn trs diubah jadi foto, select by kecamatan 
			//sweepid	character varying(50)		
	//regpid
		if ($nama1 !='')
		{
		$sql = "update radiologi_order set status='$pid2' where roid=$roid";
		$rs = $base->db->Execute($sql); //echo $sql;
		} else 
		{
		$sql = "update radiologi_order set history='$pid' where roid=$roid";
		$rs = $base->db->Execute($sql); //echo $sql;
		//$gw = 'delete/flag user OK';
		}
		
		/*echo"<script language='javascript'>window.close();</script>";*/

		}
function sub_del_ok2($base)/*{{{*/
	                { 	
		//$base->db -> debug = true;
				
		$kode_trans= $this->get_var('transid');
		$regpid= $this->get_var('regpid');
		$sql_soap = "SELECT is_billed FROM bill_patient_row WHERE regpid='".$regpid."'";
	if($base->dbGetOne($sql_soap) =='t')
	{
		$tpl = $base->_get_tpl('message_action.html');
		$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('<blink>pasien sudah bayar. Maaf data tidak bisa di delete.'),
			'CLOSE'		=> $base->getLang('Tutup'),
		));
		return $this->tpl = $tpl;
	}
		
		if ($kode_trans!='')
		{
		$sql = "delete from or_order_trobat where kode_trans = $kode_trans";
		$rs = $base->db->Execute($sql); //echo $sql;
		//$gw = 'delete/flag user OK';
		
		echo"data sudah ke hapus.. hub billing untuk confirm delete order tsb. thanks";
		} else {echo"no data to delete?";}
		}
/////////////
///////////
function sub_patient_icd2($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('icd2.html');
		$tpl->defineDynamicBlock('row1');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$temp_now=$this->get_var('temp_now',0);
	
		//sql info	
		$sql = "SELECT a.regpid,a.current_dept_nr,a.pid,b.sex,AGE(cast(cast(b.date_birth as text) as timestamp)) as umurp
						,b.name_real,b.name_marga, c.name_formal
						,(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter
						,(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar
						,(SELECT f.ir_code FROM emp f WHERE f.pid=a.doctor_id) AS ir_code 
				FROM regpatient a 
					LEFT JOIN department c ON a.current_dept_nr=c.did
					,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));		
		//assign info
		
		$vdid = $rs->fields['current_dept_nr'];
		
		$tpl->assign(array(

					'TITLE'	=>	$base->getLang('DRG ICD-10'),
					'NO_REG'	=>	$base->getLang('No REGistrasi'),
					'pada'		=>$base->getLang('pada'),
					'Diagnosa'	=>$base->getLang('diagnosa'),
					'NO_RM'	=>	$base->getLang('No. Rekam medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'JNS_KEL'	=>	$base->getLang('Jenis Kelamin'),
					'UMUR'	=>	$base->getLang('Umur'),
					'VJNS_KEL'	=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'VUMUR'	=>	$umur,
					'KDIAG'	=>	$base->getLang('No. DTD'),
					'DIAG'	=>	$base->getLang('Nama Diagnosa'),
					'KICD'		=>	$base->getLang('Kode ICD'),
					'ICD'		=>	$base->getLang('Nama ICD'),
					'STATUS'	=>	$base->getLang('Status'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
/*
					'FIND'	=>	$base->getLang('Cari'),
					'VKEY'	=>	$this->get_var('key'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'	=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'	=>	ucwords($rs->fields['name_real']),
					'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
					'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
					'VREGPID'	=>	$rs->fields['regpid'],
					'TUTUP'	=>	$base->getLang('Tutup'),
					'POLI'	=>	$base->getLang('Poliklinik'),
					'No. Daftar Terperinci' =>$base->getlang('No. Daftar Terperinci'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					'P'		=>	$rs->fields['name_formal'],
					'VDID'	=>	$vdid,
					'VPID'	=>	$rs->fields['pid']
*/
					));
		//sql utk. assign row
		//$sql = "SELECT a.*,b.* FROM patient_icd a,icd_diagnosa b WHERE (a.regpid=$regpid AND a.icdid=b.icddid)";
		$sql = "
				SELECT a.keterangan,a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah
				FROM patient_icd a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
				WHERE a.regpid=$regpid and a.keterangan ='f' ORDER BY lower(b.kode), lower(b.nama) 
				";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		for ($i=1;$i<=3;$i++)
		{
			if ($this->get_var('by')==$i)
			{
				$tpl->assign('PILIH'.$i,' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH'.$i,'');
			}
		}
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&temp_now='.$temp_now.'&c_vr='.$c_vr.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&'.SID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';		
			
			
			
			$tpl->assignDynamic('row1',array(
						'KDIAG'	=>	$rs->fields['no_dtd'],
						'DIAG'	=>	$rs->fields['diagnosa_name'],
						'KICD'		=>	$rs->fields['kode'],
						'ICD'		=>	$rs->fields['nama'],
						'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
						'rinci'		=>$rs->fields['no_terperinci'],
						'VSTATUS'	=>	$rs->fields['status'],
						'VFUNGSI'	=>	$fungsi
						));
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/
//////////
function sub_patient_icd3($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('icd3.html');
		$tpl->defineDynamicBlock('row1');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$temp_now=$this->get_var('temp_now',0);
	
		//sql info	
		$sql = "SELECT a.regpid,a.current_dept_nr,a.pid,b.sex,AGE(cast(cast(b.date_birth as text) as timestamp)) as umurp
						,b.name_real,b.name_marga, c.name_formal
						,(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter
						,(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar
						,(SELECT f.ir_code FROM emp f WHERE f.pid=a.doctor_id) AS ir_code 
				FROM regpatient a 
					LEFT JOIN department c ON a.current_dept_nr=c.did
					,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));		
		//assign info
		
		$vdid = $rs->fields['current_dept_nr'];
		
		$tpl->assign(array(

					'TITLE'	=>	$base->getLang('DRG ICD-10'),
					'NO_REG'	=>	$base->getLang('No REGistrasi'),
					'pada'		=>$base->getLang('pada'),
					'Diagnosa'	=>$base->getLang('diagnosa'),
					'NO_RM'	=>	$base->getLang('No. Rekam medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'JNS_KEL'	=>	$base->getLang('Jenis Kelamin'),
					'UMUR'	=>	$base->getLang('Umur'),
					'VJNS_KEL'	=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'VUMUR'	=>	$umur,
					'KDIAG'	=>	$base->getLang('No. DTD'),
					'DIAG'	=>	$base->getLang('Nama Diagnosa'),
					'KICD'		=>	$base->getLang('Kode ICD'),
					'ICD'		=>	$base->getLang('Nama ICD'),
					'STATUS'	=>	$base->getLang('Status'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
/*
					'FIND'	=>	$base->getLang('Cari'),
					'VKEY'	=>	$this->get_var('key'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'	=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'	=>	ucwords($rs->fields['name_real']),
					'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
					'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
					'VREGPID'	=>	$rs->fields['regpid'],
					'TUTUP'	=>	$base->getLang('Tutup'),
					'POLI'	=>	$base->getLang('Poliklinik'),
					'No. Daftar Terperinci' =>$base->getlang('No. Daftar Terperinci'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					'P'		=>	$rs->fields['name_formal'],
					'VDID'	=>	$vdid,
					'VPID'	=>	$rs->fields['pid']
*/
					));
		//sql utk. assign row
		//$sql = "SELECT a.*,b.* FROM patient_icd a,icd_diagnosa b WHERE (a.regpid=$regpid AND a.icdid=b.icddid)";
		$sql = "
				SELECT a.keterangan,a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah
				FROM patient_icd a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
				WHERE a.regpid=$regpid and a.keterangan ='i' ORDER BY lower(b.kode), lower(b.nama) 
				";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		for ($i=1;$i<=3;$i++)
		{
			if ($this->get_var('by')==$i)
			{
				$tpl->assign('PILIH'.$i,' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH'.$i,'');
			}
		}
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&temp_now='.$temp_now.'&c_vr='.$c_vr.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&'.SID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';		
			
			
			
			$tpl->assignDynamic('row1',array(
						'KDIAG'	=>	$rs->fields['no_dtd'],
						'DIAG'	=>	$rs->fields['diagnosa_name'],
						'KICD'		=>	$rs->fields['kode'],
						'ICD'		=>	$rs->fields['nama'],
						'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
						'rinci'		=>$rs->fields['no_terperinci'],
						'VSTATUS'	=>	$rs->fields['status'],
						'VFUNGSI'	=>	$fungsi
						));
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

/////////////
// pesbokerbwch..... by nurez
function sub_komen2($base)
  {
  	//$base->db->debug = true;
  	$tpl = $base->_get_tpl('komen2.html');
	$dp = new dateparse;
	$tpl1 = & $tpl->defineDynamicBlock('row');
	$tpl2 = & $tpl1->defineDynamicBlock('row1');
	
	
	
	$tpl->defineDynamicBlock('row');
	$dt = $this->fill_date_options($base,$tpl);
	
	
	$tpl->assign(array(
		'DATE' => $base->getlang('PERIODE') . ' : ' . $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
		'SID'	 => MYSID,
	));
	
	
	$sql = "SELECT a.*, get_name(a.userid) as namanya from it_phone a order by a.create_date desc";
	
		
	$rs = $base->dbQuery($sql);


		$rs= $base->db->Execute($sql);
		$count_row= $rs->RecordCount();


	

	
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
		
		if($rs->EOF) 
		$tpl->assign('row', '');

		else {

		while(!$rs->EOF)
		{

$vmr = array ('','loading lemot','internet tidak koneksi','tidak bisa link ke bwcc','mozilla tidak bisa dibuka','tidak bisa ngeprint','plasma mati','pc hank/mati','email internal error','email eksternal error','wifii tidak connect','install aplikasi','keyboard error','mouse error','print label error ','print kartu error','printer error','tidak bisa ngeprint','tidak bisa submit','lupa password','install PC / inul','jam server 100 error','update software teramedik','edit data teramedik','error software teramedik','update software teramedik','minta kirim email','minta scan USB','create user teramedik','create user email','pasang pC / printer','nyalakan pc server bwcc');

if ($rs->fields['comp1'] !=='')
{ 
$comp = $vmr[$rs->fields['comp1']];
$gak_oke = $oke[$rs->fields['comp1']];
} else { $comp = $rs->fields['complain'];}

 $vkmr = array ('', 
        'lab basement ',
	'farmasi basement ',
	'teknisi basement ',
	'gizi/kitchen room ',
	'support services room ',
	'poly room ',
	'ns1 room ',
	'admission room ',
	'kasir room ',
	'farmasi lobi room ',
	'ugd room ',
	'radiologi room ',
	'marketing room ',
	'ns2 room ',
	'VK/OK/icu room ',
	'HRD room ',
	'MCU room ',
	'finance / legal room ',
	'MQM room ',
	'GM / DIR room ',
	'Dokter room ',
	'ns3 room ',
	'ns4 room ',
	'PJU room ',
	'ns5 room ',
	'MR room ',
	'dokter jaga room ',
	'RI 2 room ',
	'RI 3 room ',
	'RI 4 room ',
	'RI 5 room ',
 	'informasi room ',
	'billing room ',
	'admin lab ',
	'401 IT ',
	'BWCC-FX',
	'By sms',
	'wonderland room',
	'rehab medik');

if ($rs->fields['namanya']=='Px Bebas')
{$nama= "by system";} else { $nama=$rs->fields['namanya'];}

$like= $base->dbGetOne("SELECT like1 FROM it_phone where itpid=".$rs->fields['itpid']);
if ($like==0)
{$like2='';}
else {$like2=$like;}

$momod= $base->dbGetOne("SELECT is_admin FROM web_users where pid=".$rs->fields['userid']);
if ( $momod =="t")
{$logo="<img src='http://192.168.1.12/images/icon/admin1.jpg' width='12' height='12' class=textbox title='momod'>";
$finish="<img src='http://192.168.1.12/images/icon/admin1.jpg' width='12' height='12' class=textbox title='done?'>";
$grup='Admin';}
else {$logo="<img src='http://192.168.1.12/images/icon/user.png' width='16' height='14' class=textbox title='user $nama'>";
$grup='User';}

if ( $rs->fields['status'] =="3")
{$vbg="<img src='http://192.168.1.12/images/icon/pin.jpg' width='12' height='12' title='done' class='textbox'>";}
else {$vbg='';}

$joined= $base->dbGetOne("SELECT create_time FROM web_users where pid=".$rs->fields['userid']);
$member= $base->dbGetOne("SELECT login_id FROM web_users where pid=".$rs->fields['userid']);
$post= $base->dbGetOne("SELECT count(itpid) FROM it_phone where userid=".$rs->fields['userid']);
$tweet = $base->dbGetOne("select count(idkom) as tweet from tbkokom where createid =".$rs->fields['userid']);


$foto3= $base->dbGetOne("SELECT kecamatan FROM person where pid=".$rs->fields['userid']);
echo $foto3; 
if ($foto3 !='')
{$foto4= $base->dbGetOne("SELECT photo FROM person where pid=".$foto3);
$foto5=$foto3.'.'.$foto4;} else {$foto5='';}


$ss = array ('','newbie','si gesit-irit','tobrut','mimin','ngomod','momod abezz','bangkotan..');
$ss1 = array ('','20','50','100','300','500','1000','5000');
//$post1 = $ss1['$post']; update person set kelurahan=$pid where pid =-1041 // select photo from person where pid =-1041
if ($post <= $ss1[1])
{$post1= $ss[1];}
else if ($post <= $ss1[2])
{$post1= $ss[2];}
else if ($post <= $ss1[3])
{$post1= $ss[3];}
else if ($post <= $ss1[4])
{$post1= $ss[4];}
else if ($post <= $ss1[5])
{$post1= $ss[5];}
else if ($post <= $ss1[6])
{$post1= $ss[6];} else {$post1= $ss[7];}
			$tpl->assignDynamic('row',array(
		     'VPOLI' =>	$comp.'&nbsp;&nbsp;'.$rs->fields['note'],
		     'vitpid' =>	$rs->fields['itpid'],
			'vuserid' =>	ucwords($nama),'vnama' => ucwords($nama),
			'vkamar'			=>  $vkmr[$rs->fields['lok1']],
 			'vdate' =>	$dp->dbtstamp2string($rs->fields['create_date']).'&nbsp;&nbsp;'.($rs->fields['time']),
			'vlike' 	=>	$like2,'ipad' =>	$rs->fields['ipad'],
			'vbg' 	=>	$vbg,
			'grup' 	=>	$grup,
			'joined' 	=>	$dp->dbtstamp2stringlong($joined),
			'member' 	=>	$member,'post' 	=>	$post.' - <i>tweet '.$tweet,
			'lvl' 	=>	$post1,
			'user' =>	$nama,'foto' =>	$foto5,'pid' =>	$rs->fields['userid'],
						
													
					));
			$abc=$rs->fields['itpid'];
			$sql2 = "select createid,komen,get_name(createid) as nama,(create_date) as date from tbkokom where itpid=$abc order by create_date asc";
			$rs2 = $base->dbQuery($sql2);
			
			if($rs2->EOF) {
					$tpl1->assignDynamic('row1',array(
						'VDOK' 		=>	'',
						'VST'		=>	'',
						'vnama'		=>	'',
						'vdate'		=>	'',
						'vlike'		=>	'',
						'VP'		=>	''
					));
			} else {
				$vt_sum = 0;
				while(!$rs2->EOF) 				
				{

$momod= $base->dbGetOne("SELECT is_admin FROM web_users where pid=".$rs2->fields['createid']);
if ( $momod =="t")
{$logo="<img src='http://192.168.1.12/images/icon/admin1.jpg' width='12' height='12' title='momod'>";}
else {$logo="";}
			
										
					$tpl1->assignDynamic('row1',array(
						'VDOK' 		=>	$rs2->fields['createid'],
						'VST' 		=>	$rs2->fields['komen'],
						'vnama' 	=>	$logo.'&nbsp;'.$rs2->fields['nama'],
						'vdate' 	=>	$dp->dbtstamp2stringlong($rs2->fields['date']),
						
						
					
						
					));
					
				
					
					$tpl1->parseConcatDynamic('row1');
					$rs2->moveNext();
				}
			}
			
			$tpl->assignDynamic('row',array(
							'VT'	=>	$vt_sum,				
					));
			
			$tpl->parseConcatDynamic('row');
			$tpl2->emptyparsedpage();
			$rs->moveNext();
		}
	}		
	
	$user= $base->dbGetOne("SELECT get_name(pid) FROM person where pid=".$_SESSION['userdata']->pid);
		//cek login user di tiap pc by now
		$date = date("Y-m-d"); 
		$sqllocation = "select  time ||','|| ipadd ||','|| get_name(emp_id) as emp_id,time,date  from emp_log where date(date)='$date' order by date desc";
		$lo = $base -> dbQuery($sqllocation); 
		$loc = $lo -> getMenu2('emp_id',$this ->get_var('emp_id'),true,false,0,'class="textbox"');
		//echo $loc;
//cek jml yg login user
$date = date('Y-m-d');
$total = $base->dbGetOne("SELECT count(emp_id) from emp_log where date(date)='$date'");
$momod= $base->dbGetOne("SELECT is_admin FROM web_users where pid=".$_SESSION['userdata']->pid);
$log1 = $base->dbGetOne("SELECT get_name(emp_id) as emp from emp_log where date(date)='$date' order by emplogid asc");
$log12 = $base->dbGetOne("SELECT time as emp from emp_log where date(date)='$date' order by emplogid asc");
$log2 = $base->dbGetOne("SELECT get_name(emp_id) as emp from emp_log where date(date)='$date' order by emplogid desc");
$log22 = $base->dbGetOne("SELECT time as emp from emp_log where date(date)='$date' order by emplogid desc");


	$tpl->assign(array(
		'POLI / DOK'	=>	$base->getLang('Poliklinik') . ' / ' . $base->getLang('Dokter'),
		'ST'			=>	$base->getLang('Total Pasien'),
		'P'			=>	$base->getLang('Persentase'),
		'user'			=>	$user, 'total'			=>	$total,
		
		'REKAPITULASI_DATA_KUNJUNGAN_POLIKILNIK_PER_DOKTER'	=>$base->getlang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
		'PERIODA'		=>$base->getlang('PERIODE'),
		'Tampil'		=>$base->getlang('Tampil'),
		'Tutup'			=>$base->getlang('Tutup'),
		'user2'			=>$loc,'log2'			=>$log2.' @ '.$log22,'log1'			=>$log1.' @ '.$log12,
	
	));
	
	$this->tpl = $tpl;
  }  
function sub_komen23($base)/*{{{*/
	                { 	
				//$base->db -> debug = true;
				$id  = $base->dbGetOne("select max(idkom)+1 from tbkokom"); //echo $id;
                                $dok = $this->get_var('vkomen');
				$itpid = $this->get_var('itpid');
				$createid = $_SESSION['userdata']->pid;

                       $sql1="insert into tbkokom (idkom,komen,itpid,createid,create_date) values ($id,'$dok',$itpid,$createid,now())";
                       $rs1 = $base->dbquery($sql1); //echo $sql1;
				

				
                                die('<script language="javascript">
			                
window.location.replace(\'?mod=masterdata_admin_phone&cmd=list_phone_it\');

			               // window.close();
		                </script>');

	                }
function sub_dondon1($base)/*{{{*/
	                { 	
		$base->db -> debug = true;
				
			$itpid = $this->get_var('itpid');
			
			
		
		$sql = "update it_phone set finish_date=now(), status=3 where itpid=". $itpid;
		$rs = $base->db->Execute($sql); echo $sql;
		$gw = 'delete/flag user OK';
		
		echo"<script language='javascript'>window.close();</script>";


			}

function sub_komen24($base)/*{{{*/
	                { 	
				//$base->db -> debug = true;
				
			$itpid = $this->get_var('itpid');
			$id  = $base->dbGetOne("select like1 from it_phone where itpid= $itpid");
			if ($id=='')
			{ $sql12="update it_phone set like1=0 where itpid= $itpid";
                       $rs12 = $base->dbquery($sql12);}
				

                       $sql1="update it_phone set like1=like1+1 where itpid= $itpid";
                       $rs1 = $base->dbquery($sql1); //echo $sql1;
				

				
                                die('<script language="javascript">
			                
window.location.replace(\'?mod=masterdata_admin_phone&cmd=list_phone_it\');

			               // window.close();
		                </script>');


	                }

	//cv, 240415, nitip hiji mang ah :D ,link ke masterdata_admin.report => sub_report_user_access_matrix_group
    function sub_link_report_user_access_matrix_group($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$one = '<script language="javascript">
							popFullScreen(\'?mod=masterdata_admin_report&cmd=report_user_access_matrix_group&' . MYSID .'\');
						</script>';
		$tpl->assign('ONE', $one);
		$this->tpl = $tpl;
	}/*}}}*/

}
//yg bawah dh abis.. jgn idisi lg.. kec ditengan di pastenya.. :D by nurez

?>
