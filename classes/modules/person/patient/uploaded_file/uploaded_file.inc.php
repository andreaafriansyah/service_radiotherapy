<?php
/**
 * @author      : Rio <rio@terakorp.com>
 * @author      : dadan <developer7@gmail.com>
 * Class Name   : uploaded_file
 * Created Date : Fri Dec  7 16:21:01 PST 2007 
 * Description  : Class untuk membangun module upload file data medis, untuk memfasilitasi dokumen hard copy yang akan di attach
                  kedalam aplikasi.
*/

class uploaded_file extends patient
{
	var $tpl = "";
	var $modname = "uploaded_file";
	var $mst_dir = "./scanned_files/";

  function uploaded_file(&$base,$submenu="")/*{{{*/
  {
        if (!defined("BASE_LOADED")) die("CRM : base class not loaded");
          //run parent's constructor
          $this->Modules();

        if (method_exists($this,"sub_$submenu")){
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else htmldie("CRM: no submenu '$submenu' function");
        return $this;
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
        else return $this->sub_list_uploaded_file($base);
    }/*}}}*/

	function sub_list_uploaded_file($base)/*{{{*/
	{
   	$show = $this->get_var('show');
		$tpl = $base->_get_tpl('list_uploaded_file.html');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row_img');
		$dp = new dateparse;
		
		// AMbil variable yg dibutuh-kan
		$pid 	= @intval($this->get_var('pid'));
		$regpid = @intval($this->get_var('regpid'));
	  if(!$this->get_var('va'))
    {
      $sql_va = "SELECT is_inpatient,reg_type,v_counter,a_counter FROM regpatient WHERE regpid={$regpid}";
      $rs_va = $base->dbQuery($sql_va);
      if($rs_va->fields['is_inpatient']=='t') $va=$rs_va->fields['reg_type'].$rs_va->fields['a_counter'];
      else $va=$rs_va->fields['reg_type'].$rs_va->fields['v_counter'];
    }
    else
    {
		  $va 	= $this->get_var('va');
    }
		$cat_no = $this->get_var('cat_no');
		$urut 	= $this->get_var('urut','1');
		$urut 	= $this->add_zero($urut,4);
		$cat_name = $this->get_var('cat_name');
		$filename2 = $this->get_var('filename','C:\WINDOWS\Temp\ScanTM.jpg');
    		$filename = str_replace(array("&amp;"), array("&"), $filename2);
		$_FILES[upload_file]['tmp_name'] =$filename2 ;

		// TAMPILIN IDENTITAS PASIEN
		$sql = "SELECT reg_date FROM regpatient WHERE regpid=".$regpid;
		$reg_date = $base->dbGetOne($sql);
		$tpl->assign(array(
				'TITLE' => $base->getLang('Gambar yang Sudah Diunggah'), // andri faj
				'NEWFILE' => $base->getLang('Unggah Gambar Baru'), // andri faj
				'VNAME'	=> $this->_get_patient_name($base,$pid),
				'VMRN'	=> $this->get_medical_record_id($pid),
				'VREG'	=> $this->get_admit_id($regpid),
				'VPID'	=> $pid,
				'VREGPID'	=> $regpid,
				'VVNUM'	=> $va,
				'VREG_DATE'	=> $dp->dbtstamp2string($reg_date),
				'SID'	=> MYSID,
		));
    
		// Initiating Folder
		$pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
		$source_dir = $this->mst_dir;
		$dir = $source_dir . $pid_folder . '/';
		
		if($show=='add')// Kondisi untuk tampilan form inputan scan file baru
		{
			$sql 	= "SELECT group_name,sfgid FROM scan_file_group ORDER BY group_name";
			$rs 	= $base->dbQuery($sql);
			$kategori = $rs->getMenu2('sfgid',$sfgid,true,false,0,'class="textbox"');
			$tampil = "<OBJECT classid=\"clsid:5124D255-8DB0-4946-9C21-785086D02679\" width=415 height=550 align=center hspace=0 vspace=0></OBJECT>";
			$input_type = "<input type=\"file\" name=\"upload_file\">";
			$button = "<input type=submit name=submit value=\"Simpan\" onClick=\"return submit_form(upload);\">";
			 
		}
		else // kondisi untuk nampilin gambar
		{
			/*-----------------MENAMPILKAN GAMBAR-----------------*/
			// Creating Image
			$image_file = $dir . $filename;
			$tampil = '<img src="'.$image_file.'" width="843px" height="1224" />';
			$kategori = '';
			$input_type = "";
			$button = "<input type=button name=delete value='D e l e t e' onClick='if (window.confirm(\"Delete ?\")) window.location.replace(\"?mod=uploaded_file&cmd=act_del_file&img_file=".$image_file."&".MYSID."\");' />";
		  
			// No Image
			if(!file_exists($image_file))
			{
				$tampil = '<div class="tableTitle" style="margin: 0pt;">Tidak Ada Image</div>';
				$button = "";
			}
		}
		
		// Tampilnya isi kanan
		$tpl->assignDynamic('row_img',array(
						'VIMG'	=> $tampil,
					));
		$tpl->parseConcatDynamic('row_img');
    
	  	$disabled_up = (empty($regpid)) ? 'disabled':'';
      	$tpl->assign(array(
	  		'VCAT'			=> $kategori,
			  'VINPUT_TYPE'	=> $input_type,
			  'VBUTTON'		=> $button,
			  'DISABLED_UP'	=> $disabled_up,
	  	));
	  
		/*-----------------MENAMPILKAN GROUP SCAN-----------------*/
		$sql = "SELECT * FROM scan_file_group";
		$rs  = $base->dbQuery($sql);	
		if($regpid=='') $rs->EOF=true;
		
		$one = false;
		while (!$rs->EOF)
		{
			$aya = false;
			
			$child_images = $this->get_filenames($pid,$rs->fields['group_name'],$va);
			if(!empty($child_images))
			{
				$aya = true;
				$one = true;
			}
			else
			{
				$rs->moveNext();
				continue;
			}
			
			$div_child = '';
			foreach($child_images as $k => $v)
			{
				$div_child .= '<div style="text-align:left;margin-left:20px;">
          <a href="?mod=uploaded_file&cmd=list_uploaded_file&pid='.$pid.'&regpid='.$regpid.'&va='.$va.'&urut='.($k+1).'&cat_name='.$rs->fields['group_name'].'&filename='.rawurlencode($v).'&'.MYSID.'">'.$v.'</a></div>';
			}
			$tpl->assignDynamic('row',array(
				'VCAT' 		=> $rs->fields['group_name'],
				'VCHILD'	=> $div_child,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		if(!$one)
		{
			$tpl->assign('row' , '');
		}
		
		
		$this->tpl=$tpl;
	}/*}}}*/

# Function Name   : sub_act_add_file($base)
# Author          : rio@terakorp.com
# Create Date     : Wed Dec 12 10:57:28 PST 2007
# Description     : Fungsi untuk menangani aksi upload file hasil scan, 
#                   File hasil upload disimpan di lokal direktori dengan nama direktori menggunakan 10 digit nomer pid.
#                   Nama file disesuaikan dengan kategori (see: table scan_file_group) dengan format : <cat_group><visit_no><no_urut>.jpg 
  function sub_act_add_file($base)/*{{{*/
  {
    $pid 	= $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $va 	= $this->get_var('va');
    $sfgid 	= $this->get_var('sfgid');
   
    $pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
    $source_dir = $this->mst_dir;
    $dir = $source_dir . $pid_folder . '/';

    if(!is_dir($dir)) //Cek apakah direktorinya sudah ada, kalau belum ada buat direktori baru
    {
      mkdir($source_dir."/".$pid_folder,0777);
    }

    //Start Upload
    $files = $base->get_uploaded_files('upload_file',array("jpg"),false);
    if (count($files) > 0)
    {
      $group_name = $base->dbGetOne("SELECT group_name FROM scan_file_group WHERE sfgid={$sfgid}");
      $handle=opendir($dir);
      $max=0;
      while (false !== ($file = readdir($handle)))
      {
        $match = preg_match("/".$group_name.$va."/i",$file);
		$is_file = is_file($dir.$file);
        if(!$is_file)
        {
          continue;
        }
		if(!$match)
        {
          continue;
        }
        $no_urut=intval(substr($file,-7,4));

        if($no_urut > $max)
        {
          $max = $no_urut;
        }
      }
      $next_urut=$this->add_zero($max+1,4);
      closedir($handle);
      
      $namafile = $group_name.$va.$next_urut.'.jpg';
      $fp = fopen($dir.$namafile,'w');
      fwrite($fp,$files[0]['content']);
      fclose($fp);
	  //break;
      die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=uploaded_file&cmd=list_uploaded_file&pid=".$pid."&regpid=".$regpid."&cat_no=".$cat_no."&va=".$va."&urut=".$next_urut."&cat_name=".$group_name."&".MYSID."');</SCRIPT>");
    }

  }/*}}}*/
  
  function sub_act_del_file($base)/*{{{*/
  {
	$is_del = @unlink($this->get_var('img_file')) or 
				die('<script>alert("File can not be deleted"); window.history.back(-1);</script>');
	die('<script>window.history.back(-1)</script>');
	
  }/*}}}*/

  	
	/*------------- PRIVATE function ------------*/
	function get_file_extension($filename) /*{{{*/
	{
		if(empty($filename)) return;
		$dotsplit = explode(".",$filename);
		$last = count($dotsplit);
		$ext = $dotsplit[$last-1];
		return $ext;
	}/*}}}*/
	
	function get_filenames($pid,$cat_name,$va) /*{{{*/
	{
		$arr_file = array();
		// Initiating Folder
		$pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
		$source_dir = $this->mst_dir;
		$dir = $source_dir . $pid_folder . '/';
		
		$supported_type = array('jpg','jpeg');
		if (is_dir($dir)) 
		{
			if ($dh = opendir($dir)) 
			{
				while (($file = readdir($dh)) !== false) 
				{
					$filetype = filetype($dir . $file);
					
					$ext = strtolower($this->get_file_extension($file));
					
					#---Kalo bukan gambar LEWAT AJE!!!---
					if(!in_array($ext,$supported_type))	continue;
					
					// Khusus ngitungnye untuk kategori yg dimaksud ajaa
					#echo $cat_name.$va." ------- ". $file."<br>";
					$match = @preg_match("/".$cat_name.$va."/i",$file);
					
					if(!$match)	continue;
					
					// ADa.. itung !
					#echo $file."<br>";
					$arr_file[] = $file;
				}
				closedir($dh);
			}
		}
		
		// REturn nama file in array form
		return $arr_file;
		
	} /*}}}*/
	
}
?>
