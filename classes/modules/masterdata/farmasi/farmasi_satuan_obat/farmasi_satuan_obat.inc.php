<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup farmasi_data_principal
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_satuan_obat extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Data Satuan";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_satuan_obat(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Data Satuan : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi Data Satuan: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_farmasi_satuan_obat($base);
  }/*}}}*/
  

	function sub_farmasi_satuan_obat($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_satuan_obat.html');
		$tpl->defineDynamicBlock('row');
		$name=$this->get_var('name');
		$address=$this->get_var('address');

		$rs = $base->dbquery("SELECT nama_brg FROM mst_barang LIMIT 1");

		$rs = $base->dbquery("SELECT nama_brg FROM mst_barang LIMIT 1");
		
		// var_dump($rs->fields['nama_brg']);
        //$base->db->debug = true;
		$tpl->assign(array(
			'CARI'		=> $base->getLang('  CARI  '),
			'Satuan Obat' => $base->getLang('Satuan Obat'),
			'Kode Satuan' => $base->getLang('Kode Satuan'),
			'Satuan'		 => $base->getLang('Satuan'),
			'Decs1' => $base->getLang('Etiket Awal'),
			'Decs2'		     => $base->getLang('Etiket Akhir'),
			'Kode Pos'		 => $base->getLang('Kode Pos'),
			'Keterangan'	 => $base->getLang('Keterangan'),
			'Nama'		     => $base->getLang('Nama'),
			'TAMBAH'		 => $base->getLang('TAMBAH'),
			
			'VKEY'		     => $name,
			'VKEY2'		     => $address,
		)); 
        if($name!='')
            $addSQL = " AND upper(satuan) LIKE '%".strtoupper($name)."%'";
        
         
		$sql = "SELECT * from mst_satuan
                WHERE 1=1 {$addSQL}
			ORDER BY satuan";
		if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        /*
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        $link .= "&no=1"; 
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        */
        // add---------------
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
    
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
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
            $tpl->assign('row',"<tr><td colspan='9'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
   
        $no=$this->get_var('no',0);
		while(!$rs->EOF)
		{	
			$fungsi = "";
			$fungsi .="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"window.location.replace('?mod=farmasi_satuan_obat&cmd=farmasi_add_satuan_obat&id=".$rs->fields['kode_satuan']."&hl7=".$rs->fields['kode_hl7'].':'.$rs->fields['display_hl7']."&act=2','2');\"></a>";
			$fungsi .=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=farmasi_satuan_obat&cmd=farmasi_add_satuan_obat&id=".$rs->fields['kode_satuan']."&act=3&main=t','3');\"></a>";
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VKODE'		=> $rs->fields['kode_satuan'],
				'VNAME'		=> $rs->fields['satuan'],
				'VGEN1'		=> $rs->fields['desc'],
				'VGEN2'		=> $rs->fields['desc2'],
				'VKODE_HL7' => $rs->fields['kode_hl7'],
				'VDISPLAY_HL7' => $rs->fields['display_hl7'],
				'FUNGSI'		=> $fungsi,
				
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_farmasi_add_satuan_obat($base) /*{{{*/
	{
		// $base->db->debug = true;
		$kode = $this->get_var('id', '', 'txt');
		$nama = $this->get_var('satuan', '', 'txt');
		$desc = $this->get_var('desc', '', 'txt');
		$desc2 = $this->get_var('desc2', '', 'txt');
		$hl7 = $this->get_var('hl7', '', 'txt');

		$rs_hl7  = $base->dbQuery("SELECT display_hl7,kode_hl7 || ':' || display_hl7 AS hl7 FROM mst_satuan_hl7 ORDER BY display_hl7");
		$cb_hl7 =  $rs_hl7->getMenu2('kode_hl7',$hl7,false,false,0, 'class="textbox"');
		
		$parts = $this->get_var('kode_hl7','','txt');
		$arr_hl7 = explode(':', $parts);
		
		$vread='';
		if($kode!=''  && $this->get_var('main')!='t'){
			$sq_load="SELECT * FROM mst_satuan where kode_satuan='".$kode."'";
			$rs_load=$base->dbQuery($sq_load);
			$nama=$rs_load->fields['satuan'];
			$desc=$rs_load->fields['desc'];
			$desc2=$rs_load->fields['desc2'];
			$vread='readonly="readonly"';
			//$kontak=$kode;
		}
		
		if($this->get_var('main')=='t' && $this->get_var('act')=='1'){
			$kode=$this->get_var('kode_satuan');
			$kodelama=$base->dbQuery("select kode_satuan from mst_satuan where kode_satuan='".$kode."'");
			if ($nama == "" )
				{
		          	$res['status']='failed';
					$res['message']='Nama Satuan Harus Di Isi !!!';
		      	}
			elseif ($kode == "" )
				{
		          	$res['status']='failed';
					$res['message']='Kode Satuan Harus Di Isi !!!';
		      	}
			elseif ($kode == $kodelama )
				{
		          	$res['status']='failed';
					$res['message']='Kode Satuan Sudah Ada !!!';
		      	}
					
				
		      	else{
				//$create_new_kode=$base->dbGetOne("select max(kode_pabrik) from mst_pabrik")+1;
				
				/*if($create_new_kode < 10) $create_new_kode = "000" . $create_new_kode;
				elseif($create_new_kode < 100) $create_new_kode = "00" . $create_new_kode;
				elseif($create_new_kode < 1000) $create_new_kode = "0" . $create_new_kode;
				else $create_new_kode = $create_new_kode;*/
				//die('akim :'.$kode);
				#$base->db->debug=true;
				//$sql="insert into mst_satuan(kode_satuan,satuan,\desc,desc2) ;
				$sql='INSERT INTO "public"."mst_satuan" ("kode_satuan", "satuan", "desc", "desc2", "kode_hl7", "display_hl7")';
				$sql .=" values('".$kode."','".$nama."','".$desc."','".$desc2."', '".$arr_hl7[0]."', '".$arr_hl7[1]."')";
				
				$rs=$base->dbQuery($sql);
				if($rs) {
					$res['status']='ok';
					$res['message']='Data Berhasil Disimpan';
					echo"<script language='javascript'>
                         window.alert('Data Berhasil Disimpan');
                         window.location.replace('?mod=farmasi_satuan_obat&cmd=farmasi_satuan_obat&".MYSID."');
                     </script>";
				}
				else {
					$res['status']='failed';
					$res['message']='Gagal Input Data...??';
				}
			}
			//echo json_encode($res);
			  
		}
		if($this->get_var('main', '', 'txt')=='t' && $this->get_var('act', '', 'txt')=='2'){
			$kode = $this->get_var('kode_satuan', '', 'txt');
			
			if ($nama == "" ){
		          	$res['status']='failed';
				$res['message']='Nama Satuan Harus Di Isi !!!';
		      	}
		      	else{
					
				$sql="update mst_satuan set satuan='".$nama."',desc2='".$desc2."',kode_hl7='".$arr_hl7[0]."',display_hl7='".$arr_hl7[1]."' where kode_satuan='".$kode."'";
				$rs=$base->dbQuery($sql);
				if($rs) {
					$res['status']='ok';
					$res['message']='Data Berhasil DiRubah';
					echo"<script language='javascript'>
                         window.alert('Data Berhasil Disimpan');
                         window.location.replace('?mod=farmasi_satuan_obat&cmd=farmasi_satuan_obat&".MYSID."');
                    </script>";
				}
				else {
					$res['status']='failed';
					$res['message']='Gagal Rubah Data...??';
				}
			}
			echo json_encode($res);
			die();
		}
		if($this->get_var('main')=='t' && $this->get_var('act')=='3'){
			$sql ="select kode_satuan from mst_barang where kode_satuan='".$kode."' limit 1";
			$sql .="UNION ALL ";
			$sql ="select kode_satuan from barang_satuan where kode_satuan='".$kode."' limit 1";
			
			$rs=$base->dbQuery($sql); 
			if($rs->EOF){
				$sql="delete from mst_satuan where kode_satuan='".$kode."'";
				$rs=$base->dbQuery($sql);
				if($rs) {
					$res['status']='ok';
					$res['message']='Data Berhasil DiHapus';
				}
				else {
					$res['status']='failed';
					$res['message']='Gagal Hapus Data...??';
				}
			}
			else{
				$res['status']='failed';
				$res['message']='Data Tidak Boleh Dihapus...!!!';
			}
			echo json_encode($res);
			die();
		}
		$tpl = $base->_get_tpl('farmasi_add_satuan.html');
	
		$tpl->assign(array(
			'Kode Satuan'		=> $base->getLang('  Kode Satuan  '),			   
			'Data satuan'		=> $base->getLang('  Data Satuan  '),
			'Nama Satuan'		=> $base->getLang('Nama Satuan'),
			'Etiket Awal'		=> $base->getLang('Etiket Awal'),
			'Etiket Akhir'		=> $base->getLang('Etiket Akhir'),
			'ID'				=> $kode,
			'Batal'				=> $base->getLang('Batal'),
			'Simpan'			=> $base->getLang('Simpan'),
			'VKODE_SAT'			=> $kode,
			'VSATUAN'			=> $nama,
			'VDESC'				=> $desc,
			'VDESC2'			=> $desc2,
			'ACT'				=> $this->get_var('act'),
			'VREAD'				=> $vread,
			'VCB_HL7'			=> $cb_hl7,
		));
		$this->tpl = $tpl;
  } /*}}}*/
  
 
  
  
}
?>
