<?php
/**
 * @author  faizal <faizalakbaralfaridzi@gmail.com>
*/
loadClass('dateparse');
class pekerjaan extends masterdata
{
	var $tpl = "";
	var $modname = "pekerjaan";
	var $errormsg="";
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	//parameter 'base' is a caller class that extends base class
	function pekerjaan(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		
		if (method_exists($this,"sub_$submenu"))
		{
		$func = "sub_$submenu";
		$this->$func($base);
		}
		else htmldie("masterdata pekerjaan: no submenu '$submenu' function");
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
		else return $this->sub_list_pekerjaan($base);
	}/*}}}*/


	function sub_list_pekerjaan($base)/*{{{*/
	{
		//die('masuk');
		//$base->db->debug = false;
		$exc = $this->get_var('exc');
		$pekerjaan = $this->get_var('pekerjaan');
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
			$tpl = $base->_get_tpl("pekerjaan.html");
		$tpl->defineDynamicBlock('row');

		//fungsi pencarian
		if($pekerjaan !="")
		{
			$add_sql = "where lower(pekerjaan) like lower('%$pekerjaan%')";
		}
		else{
			$add_sql = "order by id_job asc";
		}			
		
		$sql = "SELECT * FROM pekerjaan $add_sql";
		$rs = $base->dbQuery($sql);
		//echo "<pre>$sql</pre>";

		$no = 1;
		if($rs->EOF) $tpl->assign('row', $base->getLang('Tidak ada data'));
		else while(!$rs->EOF) {
			$id_job = $rs->fields['id_job'];
			$tpl->assignDynamic('row', array(
				'vno' 		=> $no++,
				'VK'		=> $rs->fields['pekerjaan'],
				'FUNGSI'	=> ($rs->fields['is_status']=='t') ? "<a href='?mod=masterdata_pekerjaan&cmd=update_status&id_job=".$id_job."' style='text-decoration:none;'><input type='button' class=\"btn btn-default\" value='NON-AKTIFKAN'/></a>" : "<a href='?mod=masterdata_pekerjaan&cmd=update_status&id_job=".$id_job."' style='text-decoration:none;'><input type='button' class=\"btn btn-default\" value='AKTIFKAN'/></a>" ,				
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		
		// static
		$tpl->assign(array(
			'pekerjaan'			=> $base->getLang('Pekerjaan'),
			'LIST TITLE'		=> $base->getLang('Master Data Pekerjaan'),
			'no' 				=> $base->getLang('No'),
			'aksi' 				=> $base->getLang('Aksi'),
		));
		
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_add_pekerjaan($base)/*{{{*/
	{
		//die('masuk');
		//$base->db->debug = false;
		$exc = $this->get_var('exc');
		$pekerjaan = $this->get_var('pekerjaan');		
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
			$tpl = $base->_get_tpl("add_pekerjaan.html");
		//$tpl->defineDynamicBlock('row');

        $sql_id = "SELECT id_job from pekerjaan order by id_job desc limit 1";
		$rs_id = $base->dbquery($sql_id);
		$id_baru = $rs_id->fields['id_job']+1;
		
		// mulai di insert
		if($this->get_var('aksi')=='ok')
		{
			$sql2        = "Insert Into pekerjaan(id_job,pekerjaan)values('".$id_baru."','".$pekerjaan."')";    
            $ok         = $base->dbquery($sql2); 

        
          if ($ok)
          {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            echo "<script language='javascript'>
                      window.alert('Pekerjaan Berhasil Ditambah');
                      location.replace('?mod=masterdata_pekerjaan');
                 </script>";
          }
          else
          {
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                      window.alert('Gagal Menambah Pekerjaan !');
                      location.replace('?mod=masterdata_pekerjaan');         
                  </script>";
          }
		}
		// static
		$tpl->assign(array(
			'deskripsi'			=> $base->getLang('Description'),
			'title' 			=> $base->getLang('Title'),
			'dipake_rl1'		=> $base->getLang('Dipakai Lap Rl 1.1 ?'),
			'dipake_rl2'		=> $base->getLang('Dipakai Lap Rl 2 ?'),
			'for_doctor'	 	=> $base->getLang('Status ?'),
			'LIST TITLE'		=> $base->getLang('Master Data Pekerjaan'),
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
			'SID' 				=> MYSID
						
		));
		
		$this->tpl = $tpl;		
			
	}/*}}}*/

	function sub_update_status($base)/*{{{*/
	{
		#$base->db->debug = true;
		$sql = "SELECT * from pekerjaan where id_job='".$this->get_var('id_job')."'";
		$rs  = $base->dbquery($sql);
		
		// mulai di update
		if($rs->fields['is_status']=='t')
		{
			$status = 'f';
			$sql2    = "UPDATE pekerjaan set is_status='$status' where id_job = '".$this->get_var('id_job')."' ";    
            $base->dbquery($sql2); 
         }
          else
          {
          	$status = 't';
          	$sql2    = "UPDATE pekerjaan set is_status='$status' where id_job = '".$this->get_var('id_job')."' ";    
            $base->dbquery($sql2); 
          }

            echo "<script language='javascript'>
                      window.location.replace('?mod=masterdata_pekerjaan');         
                 </script>";
			
		
		$this->tpl = $tpl;		
	}/*}}}*/
}
?>

