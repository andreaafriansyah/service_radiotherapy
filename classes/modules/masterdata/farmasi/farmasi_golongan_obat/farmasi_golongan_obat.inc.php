<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup Golongan Obat
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_golongan_obat extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Golongan Obat";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_golongan_obat(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Golongan Obat: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi Golongan Obat: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
	function sub_farmasi_golongan_obat($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_golongan_obat.html');
		$tpl->defineDynamicBlock('row');
			
		$name=$this->get_var('name');
		$tipe=$this->get_var('tipe');
		$sel1=$sel2=$sel0=$sel='';
		if($tipe=='0') $sel0="selected='selected'";
		else if($tipe=='1') $sel1="selected='selected'";
		else if($tipe=='2') $sel2="selected='selected'";
		else $sel="selected='selected'";
		$tpl->assign(array(
			'CARI'		=> $base->getLang('  CARI '),
			'Kode Golongan'=>$base->getLang('Kode Golongan'),
			'Golongan Obat'		=> $base->getLang('Golongan Obat'),
			'Nama Golongan'		=> $base->getLang('Nama Golongan'),
			'Golongan'		=> $base->getLang('Golongan'),
			'Type Budget'		=> $base->getLang('Type Budget'),
			'TAMBAH'		=> $base->getLang('TAMBAH'),
			'Logistik'		=> $base->getLang('Jenis Item'),
			'SEL'		=> $sel,
			'SEL0'		=> $sel0,
			'Nama'		=> $base->getLang('Nama'),
			'SEL1'		=> $sel1,
			'SEL2'		=> $sel2,
			'Kontak Person'		=> $base->getLang('Kontak Person'),
			'VKEY'		=> $name,
			'VKEY2'		=> $address,
		));
		if($tipe!="") $sqladd=" AND type_budget=".$tipe;
		$sql = "SELECT * from mst_golongan where upper(golongan) LIKE '%%".strtoupper($name)."%%' $sqladd ORDER BY golongan";
		//$rs  = $base->dbQuery($sql);
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
    		$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
	  	$maxnum = 30;
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		if($rs->EOF)
		{
			$tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
		
		$no=1*$arr['row']*30;
		
		while(!$rs->EOF)
		{	
			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"window.location.replace('?mod=farmasi_add_golongan_obat&cmd=farmasi_add_golongan_obat&kode_gol=".$rs->fields['kode_golongan']."&act=2','2');\"></a>";
			$fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"hapusGol('".$rs->fields['kode_golongan']."','".$rs->fields['golongan']."');\"></a>";
			$no++;
			$tp='';
			if($rs->fields['type_budget']==0) $tp="ATK";
			else if($rs->fields['type_budget']==1) $tp="CAPEX";
			else if($rs->fields['type_budget']==2) $tp="LAIN-LAIN";
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VKODE'		=> $rs->fields['kode_golongan'],
				'VNAME'		=> $rs->fields['golongan'],
				'VGEN'		=> $rs->fields['is_log']=='t' ? 'Logistik':'Obat / Alkes',
				'VTIPE'		=> $tp,
				'FUNGSI'		=> $fungsi,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_farmasi_add_golongan_obat($base) /*{{{*/
	{
		$kode_gol = $this->get_var('kode_gol');
		$nama     = $this->get_var('nama');
		$namaori  = $this->get_var('namaori');
		$tipe     = $this->get_var('tipe');
		$is_log   = $this->get_var('logistik','f');
        $is_mims  = $this->get_var('is_mims');
		$islogori = $this->get_var('islogori');
        
		//inisialisasi variabel--------------
		if($kode_gol!='' && $this->get_var('main')!='t'){
			$sq_load   = "SELECT * FROM mst_golongan WHERE kode_golongan='".$kode_gol."'";
			$rs_load   = $base->dbQuery($sq_load);
			$nama	   = $rs_load->fields['golongan'];
			$tipe	   = $rs_load->fields['type_budget'];
      		$is_log    = $rs_load->fields['is_log'];
            $is_mims   = $rs_load->fields['is_mims'];
			$namaori   = $rs_load->fields['golongan'];
			$islogori  = $rs_load->fields['is_log'];
		}
		//tambah data------------------------
		if($this->get_var('main')=='t' && $this->get_var('act')=='1'){
		    /* OLD 26 July 2010
			if ($nama == "" ){
		        $res['status']='failed';
				$res['message']='Nama Golongan Harus Di Isi !!!';
			}
            elseif($kode_gol=="")
            {
                $res['status']='failed';
				$res['message']='Kode Golongan Harus Di Isi !!!';
            }
            else{ 
				// cek data dulu //
				$sql   = "select count(REPLACE(a.golongan, ' ', '')) as jml from mst_golongan a
						  where upper(golongan) LIKE '%%".strtoupper(str_replace(" ","",$nama))."%%'";
				$cekrs = $base->dbQuery($sql);
				$jmlrs = $cekrs->fields['jml'];
				if($jmlrs>0){
					$res['status']='failed';
					$res['message']='Nama Golongan '.$nama.' Sudah Ada !!!';
				}else{
				    
					$create_new_kode=$base->dbGetOne("select max(kode_golongan) from mst_golongan")+1;
					if($create_new_kode < 10) $create_new_kode = "000" . $create_new_kode;
					elseif($create_new_kode < 100) $create_new_kode = "00" . $create_new_kode;
					elseif($create_new_kode < 1000) $create_new_kode = "0" . $create_new_kode;
					else $create_new_kode = $create_new_kode;
					$sql="insert into mst_golongan(kode_golongan,golongan,type_budget,generik)
						values('".$create_new_kode."','".$nama."','".$tipe."','$is_log')";
					$rs=$base->dbQuery($sql);
                    
                    if($rs) {
						$res['status']='ok';
						$res['message']=$sql;
					}else {
						$res['status']='failed';
						$res['message']=$sql;
					}
				}
			}
			die(json_encode($res));
            */
            
            $sql= "INSERT INTO mst_golongan(kode_golongan,golongan, is_log, is_mims)
				   VALUES('{$kode_gol}','{$nama}','{$is_log}','{$is_mims}')";
			$rs = $base->dbQuery($sql);
            
            if($rs)
            {
                echo "<script language='javascript'>
                            window.alert('Golongan baru berhasil ditambah !');
                            location.replace('?mod=farmasi_golongan_obat');         
                      </script>";
            }
            else
            {
                echo "<script language='javascript'>
                            window.alert('Proses tambah golongan GAGAL !');
                            location.replace('?mod=farmasi_add_golongan_obat&cmd=farmasi_add_golongan_obat&act=1');         
                      </script>";
            }
		}
		
		//edit data-----------------
		if($this->get_var('main')=='t' && $this->get_var('act')=='2'){
			if ($nama == "" ){
				$res['status']='failed';
				$res['message']='Nama Golongan Harus Di Isi !!!';
			}else{
				// 1. cek data dulu jika nama awal dan nama setelah edit beda //
				if($nama<>$namaori){
					$sql   = "select count(REPLACE(a.golongan, ' ', '')) as jml from mst_golongan a
							  where upper(golongan) LIKE '%%".strtoupper(str_replace(" ","",$nama))."%%'";
					$cekrs = $base->dbQuery($sql);
					$jmlrs = $cekrs->fields['jml'];
					if($jmlrs>0){
						$res['status']='failed';
						$res['message']='Nama Golongan '.$nama.' Sudah Ada !!!';
					}
				}
				if(($nama==$namaori)||($jmlrs==0)){
					// 2. cek data dulu jika log awal dan log setelah edit beda //
					// < jika data ditemukan pd mst_golongan_obat dan mst_barang maka edit gagal >
					if($is_log<>$islogori){
						$sqllog = "select c.kode_golongan, 
								  ((select count(a.kode_golongan) from mst_golongan_obat a where a.kode_golongan = c.kode_golongan) 	
								  +(select count(b.kode_golbrg) from mst_barang b where b.kode_golbrg = c.kode_golongan)) 
								  as plusjml
								  from mst_golongan c
								  where c.kode_golongan = '".$kode_gol."'";
						$logrs = $base->dbQuery($sqllog);
						$jmllogrs = $logrs->fields['plusjml'];
						if($jmllogrs>0){
							$res['status'] ='failed';
							$res['message']='Golongan ini dipakai pada data lain, Edit Gagal  !!!';
						}
					}
					if(($is_log==$islogori)||($jmllogrs==0)){
						$sql="UPDATE mst_golongan SET golongan='".$nama."', is_log='$is_log', is_mims='$is_mims'
						      WHERE kode_golongan='".$kode_gol."'";
						$rs=$base->dbQuery($sql);
						 if($rs)
				            {
				                echo "<script language='javascript'>
				                            window.alert('Data berhasil disimpan !');
				                            location.replace('?mod=farmasi_golongan_obat');         
				                      </script>";
				            }
				            else
				            {
				                echo "<script language='javascript'>
				                            window.alert('Gagal merubah data !');
				                            history.back();         
				                      </script>";
				            }
						// if($rs) {
						// 	$res['status']='ok';
						// 	$res['message']='Data Berhasil Disimpan';
						// }
						// else {
						// 	$res['status']='failed';
						// 	$res['message']='Gagal Rubah Data...??';
						// }
					} // end kemungkinan 2.
				} // end kemungkinan 1.
			}
			echo json_encode($res);
			die();
		}
		
		//hapus data----------------
		if($this->get_var('main')=='t' && $this->get_var('act')=='3'){
			$cek_gol = $base->dbGetOne("SELECT kode_golbrg FROM mst_barang WHERE TRIM(kode_golbrg)=TRIM('$kode_gol')");
            
			if($cek_gol!=''){
				echo "<script language='javascript'>
                            window.alert('Golongan yang telah digunkan pada Master Barang tidak bisa dihapus !'); 
                            location.replace('?mod=farmasi_golongan_obat&".MYSID."');         
                      </script>";
			}else{
				$sql="DELETE FROM mst_golongan WHERE kode_golongan='".$kode_gol."'";
				$rs=$base->dbQuery($sql);
				if($rs) {
					echo "<script language='javascript'>
                            window.alert('Golongan telah dihapus !'); 
                            location.replace('?mod=farmasi_golongan_obat&".MYSID."');         
                      </script>";
				}
				else {
					echo "<script language='javascript'>
                            window.alert('Hapus golongan GAGAL !'); 
                            location.replace('?mod=farmasi_golongan_obat&".MYSID."');         
                      </script>";
				}
			}
		}
		
		$sel1=$sel2=$sel0=$sel='';
		if($tipe=='0') $sel0="selected='selected'";
		else if($tipe=='1') $sel1="selected='selected'";
		else if($tipe=='2') $sel2="selected='selected'";
		else $sel="selected='selected'";
        
        $cek_gol = $base->dbGetOne("SELECT kode_golbrg FROM mst_barang WHERE TRIM(kode_golbrg)=TRIM('$kode_gol')");
        
		$tpl = $base->_get_tpl('farmasi_add_golongan_obat.html');
		$tpl->assign(array(
			'Data Golongan'	=> $base->getLang('  Data Golongan  '),
			'Nama Golongan'	=> $base->getLang('Nama Golongan'),
			'Type Budget'	=> $base->getLang('Type Budgetrg'),
			'ACT'		    => $this->get_var('act'),
			'ID'		    => $this->get_var('id'),
			'VNAMA'		    => $nama,
			'VNAMAORI'	    => $namaori,
			'VISLOGORI'	    => $islogori,
			'LOGISTIK'	    => $base->getLang('Tipe Item'),
            'Kode Golongan' => $base->getLang('Kode Golongan'),
            'VKODE_GOL'     => $kode_gol,
            'HIDE'          => ($cek_gol=='')?"":"readonly='readonly'",
			'Batal'		    => $base->getLang('Batal'),
			'Simpan'	    => $base->getLang('Simpan'),
			'SEL'		    => $sel,
			'SEL0'		    => $sel0,
			'SEL1'		    => $sel1,
			'SEL2'		    => $sel2,
			'SELG'   	    => $is_log=='t' ? '':'checked',
			'SELNG'		    => $is_log=='t' ? 'checked':'',
            'MIMS'          => ($is_mims=='t') ? "checked='checked'":"",
            'NONMIMS'       => ($is_mims=='f') ? "checked='checked'":"",

		));
		$this->tpl = $tpl;
	} /*}}}*/
	
}

?>
