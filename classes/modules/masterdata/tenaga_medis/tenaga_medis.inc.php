<?php
/**
 * @author  dadan <developer7@gmail.com>
*/
loadClass('dateparse');
class tenaga_medis extends masterdata
{
	var $tpl = "";
	var $modname = "tenaga_medis";
	var $errormsg="";
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	function tenaga_medis(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		
		if (method_exists($this,"sub_$submenu"))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else htmldie("masterdata tenaga medis: no submenu '$submenu' function");
		return $this;
	}/*}}}*/  
	  
	function sub_controller(&$base,$submenu="")/*{{{*/
	{

		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else return $this->sub_list_tenaga_medis($base);
	}/*}}}*/


	//by rino 20 jun 2013
	function sub_list_tenaga_medis($base)/*{{{*/
	{
		//die('masuk');
		//$base->db->debug = false;
		$exc = $this->get_var('exc');
		$desc = $this->get_var('desc');
		if($exc) 
		{			
			$tpl = $base->_get_tpl("tenaga_medis_excel.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_harian_jalan_aminah.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else 
			$tpl = $base->_get_tpl("tenaga_medis.html");
		$tpl->defineDynamicBlock('row');
		
		
		
		if($desc!=''){
			$sql_add = " WHERE lower(description) like('%$desc%') ORDER BY status";
		}else{
			$sql_add = "  ORDER BY status";
		}
		
		$sql = "SELECT * FROM tenaga_medis $sql_add";
		$rs = $base->dbQuery($sql);
		//echo "<pre>$sql</pre>";
		$no = 1;
		if($rs->EOF) $tpl->assign('row', $base->getLang('Tidak ada data'));
		else while(!$rs->EOF) {
			
			$rl1 = ($rs->fields['rl1']=='f')?'Tidak':'Iya';
			$rl2 = ($rs->fields['rl2']=='f')?'Tidak':'Iya';
			
			if ($rs->fields['status']==1){
				$for_doctor = 'Doctor';
			}else if($rs->fields['status']==2){
				$for_doctor = 'Perawat';
			}else if ($rs->fields['status']==3){
				$for_doctor = 'Bidan';
			}else if($rs->fields['status']==4){
				$for_doctor = 'Farmasi';
			}else{
				$for_doctor = 'Tenaga Kesehatan Lainnya';
			}
			
			
			$tpl->assignDynamic('row', array(
				'vno' 		=> $no++,
				'vtitle' 	=> $rs->fields['title'],
				'vdescription'	=> $rs->fields['description'],
				'vrl1' 		=> $rl1,
				'vrl2' 		=> $rl2,
				'vfor_doctor'	=> $for_doctor,
				'vtmid'		=> $rs->fields['tmid'],
				'v6' 		=> $v6,
				'v7' 		=> $v7,
				'v8' 		=> $v8,
				'v9' 		=> $v9,			
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		
		// static
		$tpl->assign(array(
			'deskripsi'			=> $base->getLang('Description'),
			'title' 			=> $base->getLang('Title'),
			'dipake_rl1'		=> $base->getLang('Dipakai Lap Rl 1.1 ?'),
			'dipake_rl2'		=> $base->getLang('Dipakai Lap Rl 2 ?'),
			'for_doctor'	 	=> $base->getLang('Status'),
			'LIST TITLE'		=> $base->getLang('List Title'),
			'no' 				=> $base->getLang('No'),
			'vdesc'				=> $this->get_var('desc'),
			'aksi'				=> $base->getLang('Fungsi'),
			'SID' 				=> MYSID
						
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_edit_tenaga_medis($base)/*{{{*/
	{
		//die('masuk');
		$base->db->debug = true;
		$exc = $this->get_var('exc');
		$tmid = $this->get_var('tmid');
		if($exc) 
		{			
			$tpl = $base->_get_tpl("tenaga_medis_excel.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_harian_jalan_aminah.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else 
			$tpl = $base->_get_tpl("add_tenaga_medis.html");
		//$tpl->defineDynamicBlock('row');
		
		
		$sql = "SELECT * FROM tenaga_medis WHERE tmid = $tmid";
		$rs = $base->dbQuery($sql);
		//echo "<pre>$sql</pre>";
		//combo 
			$combo = "SELECT 'Doctor' as nama, 1 as id 
					  UNION ALL 
					  SELECT 'Perawat' as nama,2 as id
					  UNION ALL
					  SELECT 'Bidan' as nama,3 as id
					  UNION ALL 
					  SELECT 'Farmasi' as nama,4 as id
					  UNION ALL
					  SELECT 'Tenaga Kesehatan Lainnya' as nama,5 as id";
			$rs_combo = $base->dbquery($combo);
			$rs_combo2=$rs_combo->getmenu2('status',$this->get_var('status',$rs->fields['status']),true,false,0,'class=\"textbox\" id =\"status\"');

		$jenis = "SELECT jenis_medis, mjmid FROM mst_jenis_medis WHERE is_aktif IS TRUE";
		$rs_jenis = $base->dbquery($jenis);
		$rs_jenis2=$rs_jenis->getmenu2('jenis_medis',$rs->fields['mjmid'],true,false,0,'class=\"textbox\" id =\"jenis_medis\"');
			
		if($rs->numRows()>0)
        {
			$rl1 = ($rs->fields['rl1']=='t')?'checked':'';
			$rl2 = ($rs->fields['rl2']=='t')?'checked':'';
			$for_doctor = ($rs->fields['status']==1)?'checked':'';
			
			 $tpl->assign(array(
				'vno' 		=> $no++,
				'vtitle' 	=> $rs->fields['title'],
				'vdescription'	=> $rs->fields['description'],
				'vrl1' 		=> $rl1,
				'vrl2' 		=> $rl2,
				'vfor_doctor'	=> $for_doctor,
				'vtmid'		=> $rs->fields['tmid'],
				'v6' 		=> $v6,
				'v7' 		=> $v7,
				'v8' 		=> $v8,
				'v9' 		=> $v9,			
			));
			
			
		}
		
		// mulai di update
        if($this->get_var('aksi')=='ok')
		{
			$base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();
			
			$sql = "SELECT title,description,status,rl1,rl2,modify_time,modify_id, mjmid FROM tenaga_medis WHERE tmid=".$this->get_var('tmid');
            $rs = $base->dbquery($sql);
			
			if($this->get_var('rl1') && $this->get_var('rl1')=='on'){
				$rl1 = 't';
			}else{
				$rl1 = 'f';
			}
			if($this->get_var('rl2') && $this->get_var('rl2')=='on'){
				$rl2 = 't';
			}else{
				$rl2 = 'f';
			}
			
			$record = array();
            $record['title']	    = $this->get_var('etitle');
            $record['description']  = $this->get_var('desc');
            $record['status']	    = $this->get_var('status');
            $record['rl1']	    = $rl1;
            $record['rl2']    = $rl2;
			$record['mjmid']	= $this->get_var('jenis_medis');
            $record['modify_time']   = 'now()';
            $record['modify_id']     = $_SESSION['userdata']->pid;
			
			$sqli = $base->db->getUpdateSQL($rs,$record);
            //die($sqli);
			$ret = $base->array_trans_execute(array($sqli));
			
			if ($ret == '')
			{
                $base->db->CommitTrans();

                // SYNC MOBILE DATA
				$config = $this->set_config_api_upload($base);
			    $rsid = $config['rsid_v2'];
			    $token = $config['token_v2'];
			    $arr_data['rskey'] = $token;
      			$arr_data['rsid'] = $rsid;
			    $item_act = 'add';
			    $sql = "SELECT $rsid as rsid, tmid, title, description, true as status
						FROM tenaga_medis
						WHERE status = 1 and  tmid=".$this->get_var('tmid')." 
						order by tmid";
				$data_db = $base->dbquery($sql);
				if (!$data_db->EOF)
		      	{
					while(!$data_db->EOF) {

						$data['tmid']	= $data_db->fields['tmid'];
						$data['title']		= $data_db->fields['title'];
						$data['description']		= $data_db->fields['description'];
						$data['status']		= $data_db->fields['status'];
						$data['rsid']		= $data_db->fields['rsid'];

						$arr[] = $data;

						$data_db->moveNext();
					}

					$arr_data['data'] = $arr;

				}
				$json_data = json_encode($arr_data);
				$result_push = $this->sub_PushApi($base, '/push/hospital_save_tenagamedis', $item_act, $json_data);
				// $this->myprint_r($result_push);
				$value = json_decode($result_push, true);
                // SYNC MOBILE DATA

                die("<script>alert('Update Sukses');window.location.replace(\"index.php?mod=masterdata_tenaga_medis&".MYSID."\");</script>");
			}
			else //error
			{
                $base->db->RollBackTrans();
                die("<script>alert('Update Gagal');window.location.replace(\"index.php?mod=masterdata_tenaga_medis&".MYSID."\");</script>");
			}
		}
		// static
		$tpl->assign(array(
			'deskripsi'			=> $base->getLang('Description'),
			'title' 			=> $base->getLang('Title'),
			'dipake_rl1'		=> $base->getLang('Dipakai Lap Rl 1.1 ?'),
			'dipake_rl2'		=> $base->getLang('Dipakai Lap Rl 2 ?'),
			'for_doctor'	 	=> $base->getLang('Untuk Doctor ?'),
			'LIST TITLE'		=> $base->getLang('List Title'),
			'no' 				=> $base->getLang('No'),
			'vdesc'				=> $this->get_var('desc'),
			'aksi'				=> $base->getLang('Fungsi'),
			'TAMBAH'			=> $base->getLang('Edit Tenaga Medis'),
			'Tambah'			=> $base->getLang('Edit'),
			'BATAL'				=> $base->getLang('Batal'),
			'vtmid'				=> $this->get_var('tmid'),
			'VSTATUS'			=> $rs_combo2,
			'VJENIS_MEDIS' => $rs_jenis2,
			'SID' 				=> MYSID
						
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_add_tenaga_medis($base)/*{{{*/
	{
		//die('masuk');
		//$base->db->debug = false;
		$exc = $this->get_var('exc');
		$tmid = $this->get_var('tmid');
		if($exc) 
		{			
			$tpl = $base->_get_tpl("tenaga_medis_excel.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_harian_jalan_aminah.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else 
			$tpl = $base->_get_tpl("add_tenaga_medis.html");
		//$tpl->defineDynamicBlock('row');
		
		// mulai di insert
        if($this->get_var('aksi')=='ok')
		{
			$base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();
			
			$sql = "SELECT title,description,status,rl1,rl2,create_id,modify_time,modify_id FROM tenaga_medis WHERE 1=2";
            $rs = $base->dbquery($sql);
			
			
			if($this->get_var('rl1') && $this->get_var('rl1')=='on'){
				$rl1 = 't';
			}else{
				$rl1 = 'f';
			}
			if($this->get_var('rl2') && $this->get_var('rl2')=='on'){
				$rl2 = 't';
			}else{
				$rl2 = 'f';
			}
			
			$record = array();
            $record['title']	    = $this->get_var('etitle');
            $record['description']  = $this->get_var('desc');
            $record['status']	    = $this->get_var('status');
            $record['rl1']	    	= $rl1;
            $record['rl2']    		= $rl2;
			$record['mjmid']		= $this->get_var('jenis_medis');
            $record['modify_time']   = 'now()';
            $record['modify_id']     = $_SESSION['userdata']->pid;
			$record['create_id']     = $_SESSION['userdata']->pid;
			
			$sqli = $base->db->getInsertSQL($rs,$record);
            //die($sqli);
			$ret = $base->array_trans_execute(array($sqli));
			
			if ($ret == '')
			{
                $base->db->CommitTrans();
                die("<script>alert('Insert Sukses');window.location.replace(\"index.php?mod=masterdata_tenaga_medis&".MYSID."\");</script>");
			}
			else //error
			{
                $base->db->RollBackTrans();
                die("<script>alert('Insert Gagal');window.location.replace(\"index.php?mod=masterdata_tenaga_medis&".MYSID."\");</script>");
			}
		}

		//combo 
		$combo = "SELECT 'Doctor' as nama, 1 as id 
					UNION ALL 
					SELECT 'Perawat' as nama,2 as id
					UNION ALL
					SELECT 'Bidan' as nama,3 as id
					UNION ALL 
					SELECT 'Farmasi' as nama,4 as id
					UNION ALL
					SELECT 'Tenaga Kesehatan Lainnya' as nama,5 as id";
		$rs_combo = $base->dbquery($combo);
		$rs_combo2=$rs_combo->getmenu2('status',$this->get_var('status'),true,false,0,'class=\"textbox\" id =\"status\"');

		$jenis = "SELECT jenis_medis, mjmid FROM mst_jenis_medis WHERE is_aktif IS TRUE";
		$rs_jenis = $base->dbquery($jenis);
		$rs_jenis2=$rs_jenis->getmenu2('jenis_medis',$this->get_var('jenis_medis'),true,false,0,'class=\"textbox\" id =\"jenis_medis\"');

		// static
		$tpl->assign(array(
			'deskripsi'			=> $base->getLang('Description'),
			'title' 			=> $base->getLang('Title'),
			'dipake_rl1'		=> $base->getLang('Dipakai Lap Rl 1.1 ?'),
			'dipake_rl2'		=> $base->getLang('Dipakai Lap Rl 2 ?'),
			'for_doctor'	 	=> $base->getLang('Status ?'),
			'LIST TITLE'		=> $base->getLang('List Title'),
			'no' 				=> $base->getLang('No'),
			'vdesc'				=> $this->get_var('desc'),
			'aksi'				=> $base->getLang('Fungsi'),
			'TAMBAH'			=> $base->getLang('Edit Tenaga Medis'),
			'Tambah'			=> $base->getLang('Tambah'),
			'BATAL'				=> $base->getLang('Batal'),
			'vtmid'				=> $this->get_var('tmid'),
			'vdescription'		=> $this->get_var('desc'),
			'vtitle'			=> $this->get_var('title'),
			'VSTATUS'			=> $rs_combo2,
			'VJENIS_MEDIS'		=> $rs_jenis2,
			'SID' 				=> MYSID
						
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
}
?>
