<?php
/**
 * 
 * 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_insert extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Data Satuan";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_insert(&$base,$submenu="")/*{{{*/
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
  
	
	function sub_form_upload($base)
	{
		$tpl = $base->_get_tpl('form_upload_obat.html');
		$tpl->assign(array(
			'SID'	=> MYSID,
			'obat'			=>$base->getLang('Master Obat'),
			'untuk'			=>$base->getLang('untuk'),
			'Simpan'		=>$base->getLang('simpan'),
			
		));
		
		$this->tpl = $tpl;
	}
  
  function sub_act_upload($base)
	{
		
		
			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			//$xls->setOutputEncoding('CP1251'); //menentukan encoding
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$remove_header = true;
			$auto_exit = false;
			/*if($remove_header)
				unset($data[1]);*/
			
			#print_r($data);
			#die('test');
			/*=============
			[1] => Kategori Barang 				=>kel_brg
            [2] => Kode Barang					=>kode_brg
            [3] => Nama Barang					=>nama_brg
            [4] => Satuan TER Kecil (UOM1)		=>kode_satuan
            [5] => Satuan Besar
            [6] => isi Satuan Besar
            [7] => HNA									=>harga_dasar & harga_beli
            [8] => HNA+PPN								=>hna
            [9] => Margin Apotik ( per UOM1)			=>marginop
            [10] => Harga Jual Apotik ( per UOM1)		=>sellingop
            [11] => Margin Rawat Inap
            [12] => Harga Jual Rawat Inap ( per UOM1)
            [13] => zat aktif 							=>komposisi
            [14] => indikasi							=>no_batch
            [15] => kode principal						=>kode_pabrik					
            [16] => principal
            [17] => kode gol barang						=>kode_golbrg
            [18] => gol. barang
            [19] => kode material group					=>kode_benbrg
            [20] => signa 								=>signa
            [21] => signa tambahan						=>signa_tambahan
            [22] => peringatan							=>peringatan
            [23] => kode distributor utama
            [24] => Expire								=>expire
			=============*/
			$proses=false;
			$msgerror='';
			$recbrg='';
			$base->db->debug=true;
			
			foreach($data as $key=>$row)
			{
					/* insert mst_barang */
				$ok=true;
				if($row[1]=='END'){$proses=false;break;}
				if($proses==true)
				{
					$base->db->BeginTrans();
					$recbrg['kel_brg']		=$row[1];
					$recbrg['kode_brg']		=$row[2];
					$recbrg['nama_brg']		=$row[3];
					$recbrg['kode_satuan']	=$row[4];
					$recbrg['harga_dasar']	=$row[7];
					$recbrg['harga_beli']	=$row[7];
					$recbrg['hna']			=$row[8];
					$recbrg['marginop']		=$row[9];
					$recbrg['sellingop']	=$row[10];
					$recbrg['no_batch']		=$row[14];	
					$recbrg['kode_golbrg']	=$row[17];	
					$recbrg['signa']		=$row[20];	
					$recbrg['signa_tambahan']=$row[21];	
					$recbrg['peringatan']	=$row[22];	
					$recbrg['expire']		=$row[24];
					$recbrg['persenhna']		=10;
					$recbrg['kode_pabrik']		=$row[15];
					$sql='select * from mst_barang where 1=2';
					$rs=$base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rs, $recbrg);
					$ok = $base->dbQuery($sqli);
					
					if(!$ok) 
					{
					  $msgerror .=$recbrg['nama_brg'].'<br>';
					 
					}
					else
					{
					
							/* insert barang_satuan */
							$recsatuan['kode_brg']		=$row[2];
							$recsatuan['kode_satuan']	=$row[4];
							$recsatuan['isikecil']		='1';
							$sql='select * from barang_satuan where 1=2';
							$rs=$base->dbQuery($sql);
							$sqli = $base->db->getInsertSql($rs, $recsatuan);
							$ok = $base->dbQuery($sqli);
							
							if ($row[6]!='' && $row[5]!='' && $ok)//satuan besar ada insert kembali
							{
								$recsatuan['kode_brg']		=$row[2];
								$recsatuan['kode_satuan']	=$row[5];
								$recsatuan['isikecil']		=$row[6];
								$sql='select * from barang_satuan where 1=2';
								$rs=$base->dbQuery($sql);
								$sqli = $base->db->getInsertSql($rs, $recsatuan);
								$ok = $base->dbQuery($sqli);
								if(!$ok) 
								{
								  $msgerror .=$recbrg['nama_brg'].'  '.$recsatuan['kode_satuan'].'<br>';
								  $base->db->RollBackTrans();
								}
								else {$msgerror .=$recbrg['nama_brg'].'  '.$recsatuan['kode_satuan'].'<br>';}
							}
							
							if($ok)
							{
							/* insert mst_harga_perusahaan */
							$recharga['kode_brg']=$row[2];
							$recharga['fgid']=1;
							$recharga['hcid']=0;
							$recharga['hna']=$row[8];
							$recharga['margin_persen']=$row[9];
							$recharga['margin_rp']=$row[10]-$row[8];
							$recharga['selling']=$row[10];
							$recharga['create_id']=1;
							$recharga['modify_id']=1;
							$sql='select * from mst_harga_perusahaan where 1=2';
							$rs=$base->dbQuery($sql);
							$sqli = $base->db->getInsertSql($rs, $recharga);
							$ok = $base->dbQuery($sqli);
								if(!$ok) 
								{
									$msgerror .=$recbrg['nama_brg'].'  '.$recsatuan['kode_satuan'].' fgid='.$recharga['fgid'].'<br>';
									$base->db->RollBackTrans();
								}
								elseif ($base->db->debug==true)
								{
									$msgerror .='DEBUG';
									$base->db->RollBackTrans();
								}
								else
								{
									$base->db->CommitTrans();
								}
							}
					}
				
				}	
				if($row[1]=='BEGIN'){$proses=true;}	
					
			} //end foreach
			$proses=false;
			
			die('<strong>
			
			Jika Tidak ada nama barang yang tampil berarti semuanya sudah masuk </strong> 
			
			<form name="frm" id="frm" method="post" action="?mod=farmasi_insert&cmd=form_upload&{SID}" class="centered">
				  <input type="submit" name="Button" value="Back"> 
			</form>
			
			<br>'.$msgerror);
	}
	
}
?>
