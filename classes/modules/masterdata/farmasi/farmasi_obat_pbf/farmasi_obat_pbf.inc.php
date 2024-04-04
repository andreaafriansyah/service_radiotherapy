<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup Golongan Obat
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_obat_pbf extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Golongan Obat";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_obat_pbf(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Obat PBF: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Farmasi Obat PBF: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
    function sub_controller($base)/*{{{*/
      {
        $submenu = $this->get_var('cmd');
        //echo( "HERE submenu=$submenu <br>\r\n");
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else return;
      }/*}}}*/

  function _act_upload($base)
  {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      $xls->read($_FILES['fileu']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $loggingerror = "";
      $rs = $base->dbquery("SELECT * FROM obatsupplier WHERE 1=2");
 			if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		  $base->kcfg['soft_error'] = true;
			$base->db->BeginTrans();
      $sqls = array();
      $ok = true;
			foreach($data as $key=>$row)
			{
        if ($key < 9) continue;

				//B: REMOVE HIDDEN CHAR
				foreach($row as $k => $v) {
					$row[$k] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $v);
				}
				//E: REMOVE HIDDEN CHAR

        $arr = array();
        $arr['kode_brg'] = $row[1];
        $arr['kode_supp'] = $row[2];
        $arr['harga'] = $row[3];
        $arr['disc_persen'] = $row[4];
        $arr['is_supplier_utama'] = $row[5];
        if($pemicu_kode_brg != $arr['kode_brg']){
          //hapus dulu , baru insert
          // $sql = "DELETE FROM obatsupplier WHERE kode_brg=? AND is_supplier_utama='t'";
          // $base->db->Execute($sql, array($arr['kode_brg']));
          $sql = "DELETE FROM obatsupplier WHERE kode_brg= '{$arr['kode_brg']}' AND is_supplier_utama='t'";
          $base->dbQuery($sql);
          $pemicu_kode_brg = $arr['kode_brg'];
        }
        $sql = $base->db->getInsertSQL($rs, $arr);
        $ok = $base->dbquery($sql);
        //echo $sql . "\n";
        if (!$ok) break;
      }

      if($base->db->debug == true){
       $base->db->rollbackTrans();
       die('debug'); 
      }
      if ($ok)
      {
        $base->db->commitTrans();
        return null;
      }
      else
      {
        $base->db->rollbackTrans();
        return $row;
      }
  }

	function sub_farmasi_obat_pbf($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_obat_pbf.html');
		if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$is_excel = $this->get_var('is_excel');
    $is_medis = $this->get_var('is_medis','t');
		$setting  = $this->get_var('setting','set_obat');
    $msg= '';
		if ($this->get_var('is_upload') == 't')
		{
      $ret = $this->_act_upload($base);
      if ($ret === null)
      {
        $msg = "<font color='blue'><b>Data uploaded.</b></font>";
      }
      else
      {
        $msg = "<font color='red'><b>Cancelled. Error data kode_brg='{$ret[1]}' kode_supp='{$ret[2]}'</b></font>";
      }
		}
    $tpl->Assign('UPLOAD_MSG', $msg);

		if ($this->get_var('is_excel') == '1')
		{
		  	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=farmasi_obat_pbf.xls');
			$tpl = $base->_get_tpl('farmasi_obat_pbf_excel.html');
		}
		$tpl->defineDynamicBlock(array('row','row2'));
//	if($_SESSION['userdata']->pid=='1') $base->db->debug=true;		
        $name     = $this->get_var('name');
		$oto      = $this->get_var('oto');
        $kode_brg = $this->get_var('kode_brg');
        $nama_brg = $this->get_var('nama_brg',($kode_brg!='')?$base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$kode_brg}'"):"");
        $setting  = $this->get_var('setting','set_obat');
		$itemsearch = $this->get_var('itemsearch');
        
        //$base->db->debug = true;
		$sql1 = "SELECT nama_supp,kode_supp FROM mst_supplier WHERE is_medis = '".$is_medis."' ORDER BY nama_supp";
		$rs1=$base->dbQuery($sql1); 
		$comb_name=$rs1->getMenu2('name',$name,true,0,true,'class="textbox" onchange="document.getElementById(\'myForm\').submit();" id="name"');
		$act = $this->get_var('act');
        $os_id = $this->get_var('os_id');
   
        if($act=='remove')
        {
            $base->dbQuery("DELETE FROM obatsupplier WHERE os_id=$os_id");
        }
        
		$tpl->assign(array(
			'CARI'		        => $base->getLang('  CARI  '),
			'Golongan Obat'		=> $base->getLang('Golongan Obat'),
			'Nama Obat / Alkes'	=> $base->getLang('Nama Item'),
			'Kode'		        => $base->getLang('Kode'),
			'Stok'		        => $base->getLang('Stok'),
			'Nama PBF'		    => $base->getLang('Nama Supplier'),
			'Gudang'		    => $base->getLang('Gudang'),
			'TAMBAH'		    => $base->getLang('TAMBAH'),
            'Harga'             => $base->getLang('Harga'),
			'Satuan'		    => $base->getLang('Satuan'),
			'Obat PBF'		    => $base->getLang('Item Supplier'),
            'Nama Obat'         => $base->getLang('Nama Obat'),
            'Nama Supplier'     => $base->getLang('Nama Supplier'),
            'Alamat'            => $base->getLang('ALamat'),
            'Contact Person'    => $base->getLang('Contact Person'),
            'Set sebagai supplier utama' => $base->getLang('Set sebagai supplier utama'),
			'COMB_PBF'		    => $comb_name,
            'Action'            => $base->getLang('Action'),
            'VNAMA_BRG'         => $nama_brg,
            'VKODE_BRG'         => $kode_brg,
            'IS_MEDIS'         => $is_medis,
            'CHK1'              => ($setting=='set_obat')?"checked='checked'":"",
            'CHK2'              => ($setting=='set_supp')?"checked='checked'":"",
            'HIDE1'             => ($setting=='set_supp')?"style='display:none'":"",
            'HIDE2'             => ($setting=='set_obat')?"style='display:none'":"",
		'VITEM'				=> $itemsearch,
			//'COMB_GUDANG'		=> $comb_oto,
		));
		if((($name!="") && ($setting=='set_obat')) or ($itemsearch!="")) {
	
		//if($oto!="") $sqladd.=" AND b.kode_gk=".$oto;
		$sql_add2='';
		if($name!='') $sql_add2 .= " AND TRIM(a.kode_supp)=TRIM('$name')";
		if($itemsearch!="") {$sql_add2 .= " AND (upper(c.nama_brg) LIKE upper('%".$itemsearch."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$itemsearch."%') )";}
			$sql = "SELECT a.os_id, a.kode_brg ,c.nama_brg, a.harga, a.disc_persen
                    FROM obatsupplier a
				    INNER JOIN mst_barang c on c.kode_brg=a.kode_brg  
				    WHERE 1=1 AND c.is_aktif='t' $sql_add2 ORDER BY c.nama_brg";
                    
			
			if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        // $this->myprint_r($sql);
        // add---------------
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        //if ($this->get_var('xls') == 'yes')
	if ($is_excel == '1')//kalo copas makanya cek dulu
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

			if($rs->EOF)
			{
				$tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Tidak ada data')."</td></tr>");
			}
			$no=1*$arr['row']*$base->kcfg['maxnum'];	
			//$no=1*$arr['row']*$maxnum;
			while(!$rs->EOF)
			{
				$no++;
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
                    'VSOID'     => $rs->fields['os_id'],
					'VKODE'		=> $rs->fields['kode_brg'],
					'VNAME'		=> addslashes($rs->fields['nama_brg']),
					'VSTOCK'	=> $rs->fields['stok'],
                    'VHARGA'    => $rs->fields['harga'],
                    'VDISKON'   => $rs->fields['disc_persen'],
					'VSATUAN'	=> $rs->fields['kode_satuan'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->movenext();
			}
		}
		else {
			$tpl->assign('row',"<tr><td colspan='7'>&nbsp;</td></tr>");
		}
        if(($kode_brg!='') && ($setting=='set_supp'))
        {
            $sql = "SELECT b.kode_supp, b.nama_supp, b.alamat_supp, b.kontak_person, a.is_supplier_utama FROM obatsupplier a 
                    INNER JOIN mst_supplier b ON(a.kode_supp=b.kode_supp) WHERE kode_brg='{$kode_brg}'";
            
			// $this->myprint_r($sql);
            	if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        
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
			if($rs->EOF)
			{
				$tpl->assign('row2',"<tr><td colspan='7'>".$base->getLang('Tidak ada data')."</td></tr>");
			}
			$no=1*$arr['row']*$base->kcfg['maxnum'];
			//$no=1*$arr['row']*$maxnum;
			while(!$rs->EOF)
			{
				$no++;
				$tpl->assignDynamic('row2',array(
					'VNO'		 => $no,
                    'VKODE_SUPP' => $rs->fields['kode_supp'],
                    'VNAMA_SUPP' => $rs->fields['nama_supp'],
					'VALAMAT'	 => $rs->fields['alamat'],
					'VCONTACT'	 => $rs->fields['kontak_person'],
					'VSTATUS'	 => ($rs->fields['is_supplier_utama']=='t')?"yes":"no",
				));
				$tpl->parseConcatDynamic('row2');
				$rs->movenext();
			}
        }
        else
        {
            $tpl->assign('row2',"<tr><td colspan='7'>&nbsp;</td></tr>");
         
        }
        
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_farmasi_list_obat($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_list_obat.html');
		$tpl->defineDynamicBlock('row');
		$is_medis = $this->get_var('is_medis');
        //$base->db->debug =true;
		#echo 'test akim';
        $kode        = $this->get_var('kode');
		$name        = $this->get_var('name'); 
        $kode_pabrik = $this->get_var('kode_pabrik');
		
        $rs_principal = $base->dbQuery("(SELECT 'ALL' AS nama_pabrik, '' AS kode_pabrik) UNION ALL (SELECT nama_pabrik,kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)");
		
        $tpl->assign(array(
			'CARI'		        => $base->getLang('  CARI  '),
			'List Obat'		    => $base->getLang('List Obat'),
			'Nama Obat / Alkes'	=> $base->getLang('Nama Obat / Alkes'),
			'Kode'		        => $base->getLang('Kode'),
			'Stok'		        => $base->getLang('Stok'),
			'Nama PBF'		    => $base->getLang('Nama PBF'),
			'Gudang'		    => $base->getLang('Gudang'),
			'Satuan'		    => $base->getLang('Satuan'),
			'Simpan'		    => $base->getLang('Simpan'),
			'Obat PBF'		    => $base->getLang('Obat PBF'),
            'Principal'         => $base->getLang('Principal'),
            'Tutup'             => $base->getLang('Tutup'),
            'Harga'             => $base->getLang('Harga'),
			'COMB_PBF'		    => $comb_name,
			'COMB_GUDANG'		=> $comb_oto,
            'CB_PRINCIPAL'      => $rs_principal->getMenu2('kode_pabrik',$kode_pabrik,false,false,0,'id="kode_pabrik" onchange="document.getElementById(\'myForm\').submit();"'),
			'VNAME'		        => $name,
			'VKODE'		        => $kode,
			'ACT'		        => '1',
			'IS_MEDIS'			=> $is_medis,
		));
	
            
        $addSQL = ($kode_pabrik!='')?" AND kode_pabrik='{$kode_pabrik}'":"";
       	
					if($is_medis == 't'){
						$addSQL .= " AND is_logistik = 'f'";
					}else{
						$addSQL .= " AND is_logistik = 't'";
					}

		$sql = "SELECT a.kode_brg,a.nama_brg,a.harga_beli FROM mst_barang a
                --INNER JOIN mst_golongan b ON(a.kode_golbrg=b.kode_golongan AND (b.is_log='f' OR b.is_log IS NULL))
			    WHERE a.is_aktif='t' AND a.kode_brg NOT IN (SELECT kode_brg FROM obatsupplier WHERE kode_supp='".$kode."')
			          AND upper(a.nama_brg) LIKE '%%".strtoupper($name)."%%' {$addSQL} order by a.nama_brg";
		
        if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;

        foreach($arr as $k => $v)
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;

        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
        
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
        
		if($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='4'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
        $id =0;

    $no=1*$arr['row']*$base->kcfg['maxnum'];
		while(!$rs->EOF)
		{
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
                'VID'       => $id++,
				'VKODE_BRG'	=> $rs->fields['kode_brg'],
				'VNAME'		=> $rs->fields['nama_brg'],
				'VHARGA'	=> $rs->fields['harga_beli'],
				'VSTOCK'	=> $rs->fields['stok'],
				'VSATUAN'	=> $rs->fields['kode_satuan'],
				'VCHECK'	=> '<input type="checkbox" id="data['.$no.']" name="data['.$no.']" value="'.$rs->fields['kode_brg'].'">',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
    
		$this->tpl = $tpl;
	} /*}}}*/
	
	
    function sub_act_add_obat_pbf($base) /*{{{*/
    {
        $is_tikma    = $this->get_var("is_tikma");
        $kode_supp   = $this->get_var("kode_supp");
        $kode_brg    = $this->get_var("kode_brg");
        $harga       = $this->get_var("harga");
        $disc_persen = $this->get_var("disc_persen");
        $pid         = $_SESSION['userdata']->pid;
				$is_medis    = $this->get_var("is_medis");
    
        $base->db->beginTrans();
        if(is_array($kode_brg))
        {
            foreach ($kode_brg as $id=>$value) {
                if($is_tikma[$id]=='yes')
                {
                    $ok = $base->dbQuery("INSERT INTO obatsupplier (kode_brg,kode_supp,harga,disc_persen, create_id, modify_id) 
                                          VALUES('".$kode_brg[$id]."','".$kode_supp."',".$harga[$id].",".$disc_persen[$id].",{$pid},{$pid})");
                    
                    if(!$ok) break;
                                                             
                }
            } 
            
            if($ok)
            {
                $base->db->commitTrans();
                //$base->db->rollBackTrans();
                echo"
                    <script language='javascript'>
                        alert('Proses berhasil !');
                        window.opener.location.replace('index.php?mod=farmasi_obat_pbf&name=".$kode_supp."&is_medis=".$is_medis."');
                        window.close();
                    </script>
                ";
            }
            else
            {
                $base->db->rollBackTrans();
                echo"
                    <script>
                        alert('Proses GAGAL !');
                        window.close();
                    </script>
                ";
            }
        }
    }/*}}}*/
    
    function sub_popup_obat($base) /*{{{*/
    {
        $tpl = $base->_get_tpl("farmasi_pbf_select_obat.html");
        $base->db->debug = 0;
        $tpl->defineDynamicBlock('row');
       # echo 'test akim';
        $name = $this->get_var('name');
        $is_medis = $this->get_var('is_medis','t');
        $rs_principal = $base->dbQuery("(SELECT 'ALL' AS nama_pabrik, '' AS kode_pabrik) UNION ALL (SELECT nama_pabrik,kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)");
		
        $tpl->assign(array(
              'List Obat'         => $base->getLang('List Item'),
              'CARI'              => $base->getLang('Cari'),
              'Principal'         => $base->getLang('Principal'),
              'Nama Obat / Alkes' => $base->getLang('Nama Obat / Alkes'),
              'Kode'              => $base->getLang('Kode'),
              'Satuan'            => $base->getLang('Satuan'),
              'Select'            => $base->getLang('Select'),
              'VNAME'             => $name,
							'IS_MEDIS'				  => $is_medis,
			  'CB_PRINCIPAL'      => $rs_principal->getMenu2('kode_pabrik',$kode_pabrik,false,false,0,'id="kode_pabrik" onchange="document.getElementById(\'myForm\').submit();"'),
        ));
//			 $base->db->debug=true;
        if($is_medis == 't'){
          $add = " AND is_logistik IS NOT TRUE";
        }else{
          $add = " AND is_logistik IS TRUE";
        }
        
        $sql = "SELECT nama_brg, kode_satuan, kode_brg FROM mst_barang a 
                --INNER JOIN mst_golongan b ON(a.kode_golbrg=b.kode_golongan AND (b.is_log='f' OR b.is_log IS NULL))
                WHERE is_aktif='t' $add AND LOWER(nama_brg) LIKE LOWER('%$name%') order by nama_brg";
 //      myprint_r($sql);die(); 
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
       
        $no = $arr['row']*$base->kcfg['maxnum'];
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                  'VNO' => ++$no,
                  'VKODE_BRG' => $rs->fields['kode_brg'],
                  'VNAMA_BRG' => $rs->fields['nama_brg'],
                  'VSATUAN'   => $rs->fields['kode_satuan']
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_set_supplier_utama($base) /*{{{*/
    {
        $kode_brg  = $this->get_var('kode_brg');
        $kode_supp = $this->get_var('kode_supp');
        
        $base->db->beginTrans();
        
        $ok = $base->dbQuery("UPDATE obatsupplier SET is_supplier_utama='f' WHERE kode_brg='{$kode_brg}' AND is_supplier_utama='t'");
        
        if($ok)
            $ok = $base->dbQuery("UPDATE obatsupplier SET is_supplier_utama='t' WHERE kode_brg='{$kode_brg}' AND kode_supp='{$kode_supp}'");
        
        if($ok)
        {
            $base->db->commitTrans();
             echo"
                <script>
                    window.location.replace('?mod=farmasi_obat_pbf&kode_brg=$kode_brg&setting=set_supp&kode_supp=$kode_supp');
                </script>";
        }
            
        else
        {
            $base->db->rollbackTrans();
            echo"
                <script>
                    window.location.replace('?mod=farmasi_obat_pbf&kode_brg=$kode_brg&setting=set_supp&kode_supp=$kode_supp');
                </script>";
        }
    }/*}}}*/

    function sub_farmasi_obat_pbf_act_edit($base) /*{{{*/
  {
    $osid = $this->get_var('osid');
    $harga = $this->get_var('harga');
    $diskon = $this->get_var('diskon');
    $modify_id = $this->S['userdata']->pid;
    $modify_time = 'now()';

    if ($osid!='' && $harga!='') {
        // $base->db->debug = true;
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();

        $sql = "UPDATE obatsupplier SET
                        -- harga = $harga,
                        disc_persen = $diskon,
                        modify_id = $modify_id,
                        modify_time = '$modify_time'
                    WHERE os_id=$osid";

        $ok = $base->dbQuery($sql);

        if($base->db->debug) {
            $base->db->rollbackTrans();
            die('DEBUG');
        }

        if ($ok) {
            $base->db->commitTrans();
            $res['status'] = 0;
            $res['msg'] = 'Edit berhasil';
        } else {
            $base->db->rollbackTrans();
            $emsg = $base->db->errormsg();
            $res['status'] = 1;
            $res['msg'] = "Edit gagal.\n$emsg";
        }

    } else {
        $res['status'] = 1;
        $res['msg'] = "Edit gagal.\nID obat supplier dan harga kosong";
    }
    //$res['msg'] = $sql;
    die(json_encode($res));

  } /*}}}*/
}

?>
