<?php
/**
 * @author      : Rio <rio@terakorp.com>
 * @author      : dadan <developer7@gmail.com>
 * @author      : icep <icep@terakorp.com>
 * Class Name   : upload_img_rad
 * Created Date : Thursday Jun 15:34 2012
 * Description  : Class untuk mebangun module upload image data radiologi, memfasilitasi dokumen hardcopy yang akan di attach kedalam aplikasi.
*/

class upload_img_rad extends radiologi
{
	var $tpl = "";
	var $modname = "radiologi_upload_img";
	var $mst_dir = "./upload_img_rad/";

  function upload_img_rad(&$base,$submenu="")/*{{{*/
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
        else return $this->sub_list_uploaded_image($base);
    }/*}}}*/

	function sub_list_uploaded_image($base)/*{{{*/
	{
   	    //$base->db->debug =true;	
        $show = $this->get_var('show');
		$tpl = $base->_get_tpl('list_uploaded_image.html');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row_img');
		$dp = new dateparse;
		
		// Ambil variable yg dibutuh-kan
		$regpid = @intval($this->get_var('regpid'));
        $romid  = @intval($this->get_var('romid'));
        $roid   = @intval($this->get_var('roid'));
        $edit   = $this->get_var('edit','f');

		$urut 	= $this->get_var('urut','1');
		$urut 	= $this->add_zero($urut,4);
		//$cat_name = $this->get_var('cat_name');
        
		$filename2 = $this->get_var('filename','C:\WINDOWS\Temp\ScanTM.jpg');
    	$filename = str_replace(array("&amp;"), array("&"), $filename2);
		$_FILES[upload_file]['tmp_name'] =$filename2 ;

		// IDENTITAS PASIEN
        $sql    = "SELECT r.pid,format_rm(r.pid) as no_rm, r.regpid, r.no_reg, date(r.reg_date) as tgl_reg, r.referrer_internal_dr, r.referrer_name, r.is_discharged,
                    	  rom.tester_id,rom.diag_klinik, rom.perujuk_id, rom.jaga_id, rom.is_cito, rom.tgl_selesai, rom.no_scan, rom.is_valid,
                          ifr.ifirm_name, if.ifirm_name as iffirm_member, r.ifirm_id,
                          get_doctor_name(rom.perujuk_id) as perujuk , get_doctor_name(rom.tester_id) as tester,ro.jml_film as rojml_film , jf.jenis_film, ro.tgl_order, 
                          ro.tgl_selesai as tgl_selesai_ro,rs.jenis_periksa, rs.jml_film as rsjml_film, rg.rad_group_name,
                          (CASE WHEN r.pid=0 THEN AGE(cast(cast(r.lahir_bebas as text) as timestamp)) 
                                ELSE AGE(cast(cast(p.date_birth as text) as timestamp)) END) as umur,
                          (CASE WHEN r.pid=0 THEN r.nama_bebas 
                                ELSE p.name_real END) as nama,
                          (CASE WHEN r.pid=0 THEN r.sex_bebas 
                                ELSE p.sex END) as sex,
                          (CASE WHEN r.is_inpatient is TRUE THEN 
                                  (SELECT d.room_location||' '||d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid=r.current_bed_nr)
                                -- dikedoya ada kondisi ini WHEN d.dept_code = 'rad' OR d.dept_code = 'lab' OR d.dept_code = 'odc' OR d.dept_code = 'mcu' THEN '' 
                                ELSE d.name_formal END) as ruang,
                          (CASE WHEN r.is_inpatient is TRUE THEN 
                                  (SELECT hr.hcid FROM hotel_room hr INNER JOIN hotel_bed hb ON (hb.hrid=hr.hrid) WHERE hb.hbid=r.current_bed_nr)
                                ELSE 0 END) as hcid 
                    FROM radiologi_order_mst rom
                    INNER JOIN regpatient r ON rom.regpid=r.regpid
                    LEFT JOIN (SELECT pid, date_birth, name_real, sex FROM person) p ON p.pid=r.pid 
                    LEFT JOIN (SELECT did, name_formal, dept_code FROM department) d ON d.did=r.current_dept_nr 
                    LEFT JOIN (SELECT ifirm_id, ifirm_name FROM insurance_firm) if ON if.ifirm_id=r.firm_member 
                    LEFT JOIN (SELECT ifirm_id, ifirm_name FROM insurance_firm) ifr ON ifr.ifirm_id=r.ifirm_id 
                    LEFT JOIN radiologi_order ro ON ro.romid=rom.romid
                    LEFT JOIN mst_jenis_film jf ON ro.jenis_film = jf.mjfid
                    INNER JOIN radiologi_setup rs ON ro.rsid = rs.rsid
                    INNER JOIN (SELECT rgrid, rad_group_name 
                                FROM radiologi_group) rg ON rg.rgrid = rs.rgrid
                    WHERE rom.romid='".$romid."' AND ro.roid='".$roid."'";
        $rs = $base->dbquery($sql);
		//$sql = "SELECT reg_date FROM regpatient WHERE regpid=".$regpid;
		//$reg_date = $base->dbGetOne($sql);
        
        //$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=".$regpid."");
        //echo $this->get_medical_record_id($pid)."<br/>";
        //echo $this->get_admit_id($regpid)."<br/>";
        $pid = $rs->fields['pid'];
        $mrn = $rs->fields['no_rm'];
        $noreg = $rs->fields['no_reg'];
        //echo $pid," ".$mrn." ".$noreg;
		$tpl->assign(array(
				'VPID'	            => $pid,
				'VREGPID'	        => $regpid,
                'VROMID' 	        => $romid,
                'VROID' 	        => $roid,
                'VNO_PID'           => $rs->fields['no_rm'],
                'VNOREG'            => $rs->fields['no_reg'],
                'VTGL_REG'          => $dp->dbtstamp2string($rs->fields['tgl_reg']),
                'VNAMA'             => $rs->fields['nama'],
                'VTKUNJUNGAN'       => ( $rs->fields['is_discharged']=='t')? '- <b><font color="red">['.$base->getLang('Telah Tutup Kunjungan').']</font></b>' : '' ,
                'VSEX'              => ($rs->fields['sex']=='m')? $base->getLang('Laki-laki') : $base->getLang('Perempuan'),
                'VUMUR'             => str_replace('year','thn.',str_replace('mon','bln',
                    				   str_replace('mons','bln.',str_replace('day','hr.',
                    				   str_replace('years','thn.',str_replace('17:00','',
                    				   str_replace('days','hr.',$rs->fields['umur'])
                    				   ))
                    				   ))
                    				   )),
                'VRUANGAN' 	        => $rs->fields['ruang'],
	            'REF_NOTES'	        => $rs->fields['diag_klinik'],
                'VPENJAMIN'         => $rs->fields['ifirm_name'],
                'VPERUSAHAAN'       => $rs->fields['iffirm_member'],
                'V_ROMID'           => $romid,
                'VDOK_REQ'          => $rs->fields['perujuk'],
                'VDOKRAD'           => $rs->fields['tester'],
                'VNOSCAN'           => $rs->fields['no_scan'],
                'VTINDAKAN'         => $rs->fields['rad_group_name'] . ' - ' . $rs->fields['jenis_periksa'],
                'VJMLFILM'          => ($rs->fields['jenis_film'] == '') ? '-' : $rs->fields['jenis_film'].' : '.$rs->fields['rojml_film'],
                'VTGLSELESAI'       => $rs->fields['tgl_selesai_ro'],
				'SID'	    => MYSID,
		));
    
		// Initiating Folder
		$pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
		$source_dir = $this->mst_dir;
		$dir = $source_dir . $pid_folder . '/';
		
		if($show=='add')// Kondisi untuk tampilan form inputan file baru
		{
			$tampil = "<OBJECT classid=\"clsid:5124D255-8DB0-4946-9C21-785086D02679\" width=415 height=550 align=center hspace=0 vspace=0></OBJECT>";
			$input_type = "<input type=\"file\" name=\"upload_file\">";
			$button = "<input type='submit' name='submit' value='Save' onClick=\"return submit_form(upload);\">";
		}
		else // kondisi untuk nampilin gambar
		{

      /*-----------------MENAMPILKAN GAMBAR-----------------*/
      // Creating Image
      $image_file = $dir . $filename;
      $tampil .= '<img src="'.$image_file.'" class="img_hasil_rad" />';
      //$kategori = '';
      $input_type = "";
      $button .= "<input type=button name=delete value='Delete' onClick='if (window.confirm(\"Delete ?\")) window.location.replace(\"?mod=radiologi_upload_img&cmd=act_del_file&img_file=".$image_file."&edit=".$edit."&".MYSID."\");' />";
      
      // No Image
      if(!file_exists($image_file))
      {
        $tampil = "No image found, please select images upload !";
        $button = "";
      }

      /*$fname = $rs->fields['no_reg'].'_'.$romid.'_'.$roid;

      $tampil = "No image found, please select images upload !";
      $button = '';
      $input_type = "";

      foreach(glob($dir.'/*.*') as $filename)
      {
        if ( strpos($filename, $fname) !== false )
        {
          $tampil .= '<img src="'.$filename.'" width="700px" height="500" />';
          $button .= "<input type=button name=delete value='Delete' onClick='if (window.confirm(\"Delete ?\")) window.location.replace(\"?mod=radiologi_upload_img&cmd=act_del_file&img_file=".$filename."&edit=".$edit."&".MYSID."\");' />";
        }
      }*/

		}
		
		// Tampilnya isi bawah kanan (gambar)
		$tpl->assignDynamic('row_img',array(
						'VIMG'	=> $tampil,
					));
		$tpl->parseConcatDynamic('row_img');
        
	  	$disabled_up = (empty($regpid)) ? 'disabled':'';
      	$tpl->assign(array(
            'UPLOADNEW'		=> $base->getLang('Upload New File'),
            'CLOSE'	    	=> $base->getLang('Close'),
            'Upload Image'	=> $base->getLang('Upload Image Radiology'),
            'Simpan'      	=> $base->getLang('Save'),
            'Delete'    	=> $base->getLang('Delete'),
            'LIST'    	    => $base->getLang('List Upload'),
            'IMAGE'    	    => $base->getLang('Images'),
            'DATA PASIEN'   => $base->getLang('DATA PASIEN'),
            'DATA ORDER'    => $base->getLang('DATA ORDER'),
            'NO_PID'    	=> $base->getLang('No.RM'),
            'No.Reg'    	=> $base->getLang('No.Reg'),
            'TGL_REG'    	=> $base->getLang('Tgl.Reg'),
            'NAMA'    	    => $base->getLang('Nama'),
            'SEX'    	    => $base->getLang('Jenis Kelamin'),
            'UMUR'    	    => $base->getLang('Umur'),
            'RUANGAN'    	=> $base->getLang('Ruangan'),
            'DIAGNOSA'    	=> $base->getLang('Diagnosa'),
            'ROMID'    	    => $base->getLang('No. Order / No. Foto'),
            'DOK_REQ'    	=> $base->getLang('Dokter Peminta'),
            'DOK_RAD'    	=> $base->getLang('Dokter Radiologi'),
            'NOSCAN'    	=> $base->getLang('No.Scan'),
            'TINDAKAN'    	=> $base->getLang('Tindakan Radiologi'),
            'PENJAMIN'    	=> $base->getLang('Penjamin'),
            'PERUSAHAAN'    => $base->getLang('Perusahaan'),
            'JMLFILM'    	=> $base->getLang('Jumlah Film'),
            'TGLSELESAI'    => $base->getLang('Tanggal Selesai'),
            
			'VINPUT_TYPE'	=> $input_type,
			'VBUTTON'		=> $button,
			'DISABLED_UP'	=> $disabled_up,
            'VEDIT'         => $edit,
            'DISRAD'        => ($edit=='t')? '' : 'none',
            
	  	));
        
        /* UNTUK MENAMPILKAN GAMBAR HASIL UPLOAD */
        //if($regpid=='') $regpid->EOF=true;
        $one = false;
        if($regpid){
            $aya = false;
            $child_images = $this->get_filenames($pid,$regpid,$romid,$roid,$noreg);
			if(!empty($child_images))
			{
				$aya = true;
				$one = true;
			}
			else
			{
				//$regpid->moveNext();
				//continue;
			}
            
            $div_child = '';
            foreach($child_images as $k => $v){
                $div_child .= '<div style="text-align:left;margin-left:20px;">
                <a href="?mod=radiologi_upload_img&cmd=list_uploaded_file&pid='.$pid.'&regpid='.$regpid.'&noreg='.$noreg.'&romid='.$romid.'&roid='.$roid.'&urut='.($k+1).'&filename='.rawurlencode($v).'&edit='.$edit.'&'.MYSID.'">'.$v.'</a></div>';
                
            }
            $tpl->assignDynamic('row',array(
				'VCHILD'	=> $div_child,
			));
			$tpl->parseConcatDynamic('row');
			//$regpid->moveNext();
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
# Last Modify     : icep@terakorp.com 14-06-2012
  function sub_act_add_file($base)/*{{{*/
  {
    $pid 	= $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $romid  = $this->get_var('romid');
    $roid   = $this->get_var('roid');
    $va 	= $this->get_var('va');
    $noreg 	= $this->get_var('noreg');
    $edit   = $this->get_var('edit','f');
   
    $pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
    $source_dir = $this->mst_dir;
    $dir = $source_dir . $pid_folder . '/';

    if(!is_dir($dir)) //Cek apakah direktorinya sudah ada, kalau belum ada buat direktori baru
    {
      mkdir($source_dir."/".$pid_folder,0777);
    }

    //Start Upload
    //$files = $base->get_uploaded_files('upload_file',array("jpg","jpeg"),true);
    $files = $_FILES['upload_file'];    
    if (count($files) > 0)
    {      
      //$group_name = $base->dbGetOne("SELECT group_name FROM scan_file_group WHERE sfgid={$sfgid}");
      $handle=opendir($dir);
      $max=0;
      while (false !== ($file = readdir($handle)))
      {
        //$match = preg_match("/".$group_name.$va."/i",$file);
        $match = preg_match("/".$noreg."_".$romid."_".$roid."_"."/i",$file);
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
      
      //$namafile = $group_name.$va.$next_urut.'.jpg';
      $ext = explode(".", $files["name"]);

      $namafile = $noreg."_".$romid."_".$roid."_".$next_urut.'.'.end($ext);
      move_uploaded_file($files["tmp_name"], $dir.$namafile);    
      #$fp = fopen($dir.$namafile,'w');
      #fwrite($fp,$files[0]['content']);
      #fclose($fp);
	  //break;
      die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=radiologi_upload_img&cmd=list_uploaded_file&pid=".$pid."&regpid=".$regpid."&noreg=".$noreg."&romid=".$romid."&roid=".$roid."&urut=".$next_urut."&edit=".$edit."&".MYSID."');</SCRIPT>");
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
	
	function get_filenames($pid,$regpid,$romid,$roid,$noreg) /*{{{*/
	{
		$arr_file = array();
		// Initiating Folder
		$pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
		$source_dir = $this->mst_dir;
		$dir = $source_dir . $pid_folder . '/';
		
		$supported_type = array('jpg','jpeg','png');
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
					$match = @preg_match("/".$noreg."_".$romid."_".$roid."_"."/i",$file);
					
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
