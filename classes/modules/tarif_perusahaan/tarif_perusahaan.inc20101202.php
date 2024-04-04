<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

loadClass('navbar.teranavbar');
loadClass('dateparse');
class tarif_perusahaan extends modules
{
  var $tpl = '';
  var $lock_sql = 'LOCK TABLE gl_transdetail IN SHARE ROW EXCLUSIVE MODE';

  function tarif_perusahaan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("transaksi_farmasi: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("transaksi_farmasi: no submenu '$submenu' function");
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
	
	//-------- List tarif perusahaan List --------//
	function sub_tarif_perusahaan_list($base)/*{{{*/
	{
			$tpl = $base->_get_tpl('tarif_perusahaan_list.html');
            $tpl->defineDynamicBlock('row');   
            //$base->db->debug =true;
			$key       = trim($this->get_var('key'));
			$fgid      = $this->get_var('fgid');
			$hcid      = $this->get_var('hcid',0);
            $principal = $this->get_var('principal');
           
            $rt        = $base->dbQuery("select fgname,fgid from firm_group order by fgname");
			$tipe      = $rt->getMenu2('fgid', $fgid, true, false, '', 'id="fgid" class="textbox" onchange="viewItemsGroup();"');
			$rs_kelas  = $base->dbQuery("SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name");
            $kelas     = $rs_kelas->getMenu2('hcid',$hcid,false, false,'', 'id="hcid" class="textbox" onchange="viewItemsGroup();"');
            $rharga1   = $this->get_var('rharga1');
            $rharga2   = $this->get_var('rharga2');  
            $rs_principal    = $base->dbQuery("SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik");
            $combo_principal = $rs_principal->getMenu2('principal',$principal,true,false,'',"id='principal' class='textbox'");
            
            $tpl->assign(array(
                  'TITLE'              => $base->getLang('Setup Harga Jual'),  
                  'TIPE'               => $tipe,
                  'VKEY'	           => $key,
                  'Group Tarif'        => $base->getLang('Group Tarif'), 
                  'Kelas'              => $base->getLang('Kelas'),
                  'Range Harga'        => $base->getLang('Range Harga'),
                  'CB_KELAS'           => $kelas,
                  'SEARCH'             => $base->getLang('Cari Item'),
                  'Views'              => $base->getLang('Views'),
                  'Update Items'       => $base->getLang('Update Items'),
                  'Tambah Item'        => $base->getLang('Tambah Item'), 
                  'HIDE'               => ($fgid=='')?"style='display: none;'":"",
                  'HIDE2'              => "style='display: none;'",
                  'KODE ITEM'          => $base->getLang('Kode Item'), 
                  'NAMA ITEM'          => $base->getLang('Nama Item'),
                  'SATUAN'             => $base->getLang('SATUAN'),
                  'HARGA STANDAR'      => $base->getLang('HARGA STANDAR'),
                  'Principal'          => $base->getLang('Principal'),
                  'VRHARGA1'           => $rharga1,
                  'VRHARGA2'           => $rharga2, 
                  'COMBO_PRINCIPAL'    => $combo_principal,
                  'Apply To All Items In Group' => $base->getLang('Apply To All Items In Group'),
                  'SID'                => MYSID
            ));
            
            $addSQL = ($key!='')?" AND (lower(b.nama_brg) LIKE lower('%{$key}%') OR lower(b.kode_brg) LIKE lower('%{$key}%'))":"";
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addSQL .= " AND (h.hna>={$rharga1} AND h.hna<={$rharga2})";
            }
            if($principal!='')
            {
                $addJOIN = " INNER JOIN mst_pabrik c ON(c.kode_pabrik=b.kode_pabrik AND c.kode_pabrik='$principal')";
            }
            
            if($fgid!='')
            {
                $sql = "SELECT h.*,b.nama_brg,b.kode_satuan
						FROM mst_harga_perusahaan h
						INNER JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
                        {$addJOIN}
						WHERE h.fgid={$fgid} AND h.hcid={$hcid} {$addSQL}
                        ORDER BY b.nama_brg";
                
                if(!empty($this->P))	$arr=$this->P;
        		else if(!empty($this->Q))	$arr=$this->Q;
        		foreach($arr as $k => $v){
        	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        	  	}  
        		$link .= $add_link;
        	 	
        		//print_r($link);
        		
        		global $QUERY_STRING;
        	 	$QUERY_STRING = $link; 
        		
        		$p = new TeraNavbar($base,'row');
        		$p->show_page_num=false;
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
        			$tpl->assign(array(
                          'row'   => '<tr><td align="left" colspan="8">Tidak ada data</td></tr>',
                          'HIDE2' => 'style="display: none;"'));
        		}
                else
                {
                    $tpl->assign('HIDE2','');
                }
                
        		$no=1*$arr['row']*30;
                $id=0;
        		while(!$rs->EOF)
        		{
                    $tpl->assignDynamic('row',array(
                          'VNO' 	       => "<img src='images/mark1.gif' border='0' style='cursor :pointer;' onclick='removeItem(".$rs->fields['mhpid'].",$id);'>",  
                          'VID'            => $id++, 
						  'VKODE'	       => $rs->fields['kode_brg'],
                          'VMHPID'         => $rs->fields['mhpid'],
						  'VITEM_NAME'     => $rs->fields['nama_brg'],
						  'VSATUAN'	       => $rs->fields['kode_satuan'],
						  'VHARGADSR'      => number_format($rs->fields['hna'],0,'',''),
						  'VMARGIN_PERSEN' => $rs->fields['margin_persen'],
						  'VMARGIN_RP'     => $rs->fields['margin_rp'],
						  'VSELLING'       => $rs->fields['selling'],
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
      		    }
            }
            else
            {
                $tpl->assign(array('row'=>'<tr><td colspan="8">&nbsp;</td></tr>','PREVNEXT'=>''));
                
            }         
			
			$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_list_tarif_perusahaan($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('list_tarif_perusahaan.html');
     
        $fgid        = $this->get_var('fgid', -1);
        $hcid        = $this->get_var('hcid',-1);
		$kode_obat   = $this->get_var('kode_obat');
        $tampil      = $this->get_var('tampil');
    
        //$kode_obat   = 'AKS00564';
     
        $sql_brg     = "SELECT nama_brg, kode_satuan, hna, persenop, persenip FROM mst_barang WHERE kode_brg='{$kode_obat}' LIMIT 1";
        $rs_brg      = $base->dbQuery($sql_brg);
        
        $nama_obat   = $rs_brg->fields['nama_brg'];
        $kode_satuan = $rs_brg->fields['kode_satuan'];
        if(($hcid=='0') || ($hcid=='-1'))
        {
            $harga_dasar = $rs_brg->fields['hna']+(($rs_brg->fields['persenop']/100)*$rs_brg->fields['hna']);
            $harga_dasar = number_format($harga_dasar,0,'','');    
        }
        else
        {
            $harga_dasar = $rs_brg->fields['hna']+(($rs_brg->fields['persenip']/100)*$rs_brg->fields['hna']);
            $harga_dasar = number_format($harga_dasar,0,'','');
        }
        
        
        $rs_group = $base->dbQuery("(SELECT 'ALL' AS fgname, -1 AS fgid) UNION ALL (SELECT fgname,fgid FROM firm_group ORDER BY fgname)");
        $tipe     = $rs_group->getMenu2('fgid', $fgid, false, false, '', 'id="fgid" class="textbox" onChange="tampil_data();"');
        $rs_kelas = $base->dbQuery("((SELECT 'ALL' AS class_name, -1 AS hcid) UNION ALL (SELECT 'INPATIENT ONLY' AS class_name, -2 AS hcid)) UNION ALL (SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name)");
        $kelas    = $rs_kelas->getMenu2('hcid',$hcid,false, false,'', 'id="hcid" class="textbox" onChange="tampil_data();"');
        
        $tpl->assign(array(
              'TITLE'            => $base->getLang('Setup Harga Perusahaan'),  
              'Group Perusahaan' => $base->getLang('Group Perusahaan'),
              'Kelas'            => $base->getLang('Kelas'),
              'Kode Obat'        => $base->getLang('Kode Obat'),
              'Nama Obat'        => $base->getLang('Nama Obat'),
              'Kode Satuan'      => $base->getLang('Kode Satuan'),
              'Principal'        => $base->getLang('Principal'),
              'Harga Dasar'      => $base->getLang('Harga Dasar'),
              'Save'             => $base->getLang('Save'),
              'CB_GROUP'         =>	$tipe,
              'CB_KELAS'         => $kelas,
              'VKODE_OBAT'       => $kode_obat,
              'VNAMA_OBAT'       => $nama_obat,
              'VKODE_SATUAN'     => $kode_satuan,
              'VHARGA_DASAR'     => $harga_dasar,
              'VMARGIN_PERSEN'   => 0,
              'VMARGIN_RP'       => 0,
              'VSELLING'         => $harga_dasar,
        ));
        
        if($tampil=='yes')
        {
            if(($fgid!='-1') && ($hcid!='-1') && ($hcid!='-2'))
            {
                $sql_view = "SELECT * FROM mst_harga_perusahaan WHERE fgid={$fgid} AND hcid={$hcid} AND kode_brg='{$kode_obat}' LIMIT 1";
                $rs_view  = $base->dbQuery($sql_view);
                
                if(!$rs_view->EOF)
                {
                    if($harga_dasar==$rs_view->fields['hna'])//jika tidak terjadi perubahan harga maka tampilkan margin,
                    {                                        //jika tidak maka margin diset nol agar user tahu margin harga baru blum diset
                        $tpl->assign(array(
                          'VHARGA_DASAR'   => $rs_view->fields['hna'],
                          'VMARGIN_PERSEN' => $rs_view->fields['margin_persen'],
                          'VMARGIN_RP'     => $rs_view->fields['margin_rp'],
                          'VSELLING'       => $rs_view->fields['selling'],
                    ));
                    }
                }
            }
        }
        
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_html_result($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('tarif_perusahaan_list_ajax.html');
		$this->_static_vars_penjamin($tpl,$base);
		$tpl->DefineDynamicBlock('row');

		$tpl->assign(array(
			'SID'   => MYSID,
            'SEARCH'    =>$base->getLang('Cari Barang'),
            'GRUPID'    => $this->get_var('fgid')
			));
		
		$hcid = $this->get_var('fgid');

		if($this->get_var('fgid')!="")
		{				
			$groupid = $this->get_var('fgid');
			$sql = "SELECT h.*,b.nama_brg,b.kode_satuan,b.harga_dasar 
							FROM mst_harga_perusahaan h
									JOIN firm_group f ON(h.fgid=f.fgid)
									LEFT JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
							WHERE h.fgid=$groupid ";
			#echo $sql;
			
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
			
			$p = new TeraNavbar($base);
			$base->kcfg['maxnum'] = 30;
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
				}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$num = $this->Q['row']*($base->kcfg['maxnum']+3);			
			$no = '1';

			if($rs->EOF)
			{
				$tpl->assign('row','<input type="hidden" name="r_kosong" id="r_kosong" value="1" />');
			}
			$parent_name = '';
			
			while(!$rs->EOF)
			{			
					$nomin = $no - 1;			
					$tpl->assignDynamic('row',array(
						  'SID'   		  => MYSID,
						  'VNO' 		  => "<img src='images/mark1.gif' border='0' style='cursor :pointer;' onclick=''>",
						  'VKODE'		  => $rs->fields['kode_brg'],
						  'VITEM_NAME'	  => $rs->fields['nama_brg'],
						  'VSATUAN'		  => $rs->fields['kode_satuan'],
						  'VHARGADSR'	  => '<input type="text" name="harga_dasar[]" id="harga_dasar" size="6" value="'.$rs->fields['harga_dasar'].'" style="text-align:right;" readonly/>',
						  'VMARGIN_OP'	  => '<input type="text" name="persenop[]" size="6" id="persenop" value="'.$rs->fields['persenop'].'" style="text-align:right;" onkeyup="UbahMargOP('.$nomin.')"/>',
						  'VMARGIN_IP'	  => '<input type="text" name="persenip[]" size="6" id="persenip" value="'.$rs->fields['persenip'].'" style="text-align:right;"  onkeyup="UbahMargIP('.$nomin.')"/>',
						  'VMARGIN_OP_RP' => '<input type="text" name="hargaop[]" size="6" id="hargaop" value="'.$rs->fields['hargaop'].'" style="text-align:right;"  onkeyup="UbahHargOP('.$nomin.')"/>',
						  'VMARGIN_IP_RP' => '<input type="text" name="hargaip[]" size="6" id="hargaip" value="'.$rs->fields['hargaip'].'" style="text-align:right;"  onkeyup="UbahHargIP('.$nomin.')"/>',
						  'VSELLING_OP'	  => '<input type="hidden" name="kode_brg[]" id="kode_brg" value="'.$rs->fields['kode_brg'].'" /><input type="hidden" name="hsellingop[]" id="hsellingop" value="'.$rs->fields['sellingop'].'"/><input type="text" name="sellingop[]" size="6" id="sellingop" value="'.$rs->fields['sellingop'].'" style="text-align:right;" onkeyup="UbahSellOP('.$nomin.')"/>',
						  'VSELLING_IP'	  => '<input type="hidden" name="hsellingip[]" id="hsellingip" value="'.$rs->fields['sellingip'].'"/><input type="text" name="sellingip[]" size="6" id="sellingip" value="'.$rs->fields['sellingip'].'" style="text-align:right;" onkeyup="UbahSellIP('.$nomin.')"/>',
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
					$no++;
			}
		}
        else
        {
            $tpl->assign('row','<tr><td colspan="10">&nbsp;</td></tr>');
        }
        //print_r($tpl);
        //die;
		$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_cari_barang($base)/*{{{*/
	{
	   $tpl = $base->_get_tpl('tarif_perusahaan_list_cari_brg.html');
	   $tpl->DefineDynamicBlock('row');
        
       if($this->get_var('fgid')!="")
			{				
				$groupid = $this->get_var('fgid');
                $namabrg = $this->get_var('namabrg');
				$sql = "SELECT h.*,b.nama_brg,b.kode_satuan,b.harga_dasar FROM mst_harga_perusahaan h
									JOIN firm_group f ON(h.fgid=f.fgid)
									LEFT JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
									WHERE h.fgid=$groupid
                                    AND b.nama_brg ILIKE '%{$namabrg}%'";
				#echo $sql;
				
				/*$rss= $base->db->Execute($sql);
                
				$count_row= $rss->RecordCount();
				
				$p = new TeraNavbar($base);
				$base->kcfg['maxnum'] = 30;
				$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
				$l= "";
				$links = $p->getlinks("all","on");
	
				if($count_row > $base->kcfg['maxnum'])
				{
					for ($y = 0; $y < count($links); $y++)
						{
							
							$l .= $links[$y] ."&nbsp;&nbsp;";
						}
						$tpl->assign('PREVNEXT',$l);
					}else{
					$tpl->assign('PREVNEXT','');
				}
				
				$num = $this->Q['row']*($base->kcfg['maxnum']+3);*/			
				$no = 1;
                
                $rs = $base->dbquery($sql); 
	
				if($rs->EOF)
				{
					$tpl->assign('row','<input type="hidden" name="r_kosong" id="r_kosong" value="1" />');
				}
				$parent_name = '';
				
				while(!$rs->EOF)
				{						
						/*$tpl->assignDynamic('row',array(
									'SID'   			=> 	MYSID,
									'VNO' 				=>	$no,
									'VKODE'		=>  $rs->fields['kode_brg'],
									'VITEM_NAME'		=>	$rs->fields['nama_brg'],
									'VSATUAN'				=>	$rs->fields['kode_satuan'],
									'VHARGADSR'			=> '<input type="text" name="harga_dasar[]" id="harga_dasar" size="6" value="'.$rs->fields['harga_dasar'].'" style="text-align:right;" readonly/>',
									'VSELLING_OP'				=>	'<input type="hidden" name="kode_brg[]" id="kode_brg" value="'.$rs->fields['kode_brg'].'" /><input type="hidden" name="hsellingop[]" id="hsellingop" value="'.$rs->fields['sellingop'].'"/><input type="text" name="sellingop[]" size="6" id="sellingop" value="'.$rs->fields['sellingop'].'" style="text-align:right;"/>',
									'VSELLING_IP'		=>	'<input type="hidden" name="hsellingip[]" id="hsellingip" value="'.$rs->fields['sellingip'].'"/><input type="text" name="sellingip[]" size="6" id="sellingip" value="'.$rs->fields['sellingip'].'" style="text-align:right;"/>',
									'VMARGIN_OP'				=>	'<input type="text" name="persenop[]" size="6" id="persenop" value="'.$rs->fields['persenop'].'" style="text-align:right;"/>',
									'VMARGIN_IP'		=>	'<input type="text" name="persenip[]" size="6" id="persenip" value="'.$rs->fields['persenip'].'" style="text-align:right;"/>',
									'VMARGIN_OP_RP'				=>	'<input type="text" name="hargaop[]" size="6" id="hargaop" value="'.$rs->fields['hargaop'].'" style="text-align:right;"/>',
									'VMARGIN_IP_RP'		=>	'<input type="text" name="hargaip[]" size="6" id="hargaip" value="'.$rs->fields['hargaip'].'" style="text-align:right;"/>',
                                    
									
							));
						$tpl->parseConcatDynamic('row');*/
                        
                        //$rs->fields['nama_brg'] = str_($namabrg, "<b>".$namabrg."</b>", $namabrg);
                        
                        $VNO           = $no;
						$VKODE		   =  $rs->fields['kode_brg'];
						$VITEM_NAME	   =	$rs->fields['nama_brg'];
						$VSATUAN	   =	$rs->fields['kode_satuan'];
						$VHARGADSR	   = '<input type="text" name="harga_dasar[]" id="harga_dasar" size="6" value="'.$rs->fields['harga_dasar'].'" style="text-align:right;" readonly/>';
						$VSELLING_OP   = '<input type="hidden" name="kode_brg[]" id="kode_brg" value="'.$rs->fields['kode_brg'].'" /><input type="hidden" name="hsellingop[]" id="hsellingop" value="'.$rs->fields['sellingop'].'"/><input type="text" name="sellingop[]" size="6" id="sellingop" value="'.$rs->fields['sellingop'].'" style="text-align:right;"/>';
						$VSELLING_IP   = '<input type="hidden" name="hsellingip[]" id="hsellingip" value="'.$rs->fields['sellingip'].'"/><input type="text" name="sellingip[]" size="6" id="sellingip" value="'.$rs->fields['sellingip'].'" style="text-align:right;"/>';
						$VMARGIN_OP	   = '<input type="text" name="persenop[]" size="6" id="persenop" value="'.$rs->fields['persenop'].'" style="text-align:right;"/>';
						$VMARGIN_IP	   = '<input type="text" name="persenip[]" size="6" id="persenip" value="'.$rs->fields['persenip'].'" style="text-align:right;"/>';
						$VMARGIN_OP_RP = '<input type="text" name="hargaop[]" size="6" id="hargaop" value="'.$rs->fields['hargaop'].'" style="text-align:right;"/>';
						$VMARGIN_IP_RP = '<input type="text" name="hargaip[]" size="6" id="hargaip" value="'.$rs->fields['hargaip'].'" style="text-align:right;"/>';
                        
                        $html .= "
                        <tr> 
                            <td align=\"center\">{$VNO}&nbsp;</td>
                            <!--td align=\"center\">{$VKODE}&nbsp;</td-->
                            <td align=\"left\">{$VITEM_NAME}&nbsp;</td>
                            <td align=\"center\">{$VSATUAN}</a>&nbsp;</td>
        		            <td align=\"right\">{$VHARGADSR}</td>					
                            
                            <td align=\"right\">{$VMARGIN_OP}&nbsp;</td>
                            <td align=\"right\">{$VMARGIN_IP}&nbsp;</td>
                            <td align=\"right\">{$VMARGIN_OP_RP}&nbsp;</td>
                            <td align=\"right\">{$VMARGIN_IP_RP}&nbsp;</td>	
                            <td align=\"right\">{$VSELLING_OP}&nbsp;</td>
                            <td align=\"right\">{$VSELLING_IP}&nbsp;</td>	
                        </tr>";
						
                        $rs->moveNext();
						$no++;
				}
			} 
       
       //$this->tpl = $tpl;
       die($html);
	}/*}}}*/
    
	function sub_addnew_group($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('group_perusahaan_add.html');
		$tpl->assign(array(
			'SID'   => MYSID,
			'tambah_firm' =>$base->getLang('Tambah Group Perusahaan'),
			'firm_name' =>$base->getLang('Nama Group'),
			'price_notes' =>$base->getLang('Catatan Harga'),
			'SIMPAN' =>$base->getLang('Simpan'),
			'DISABLE' => '',
			'ONE' => ''
		));
		
		if($this->get_var('ok')=='1')
		{
			$sql = "SELECT fgname,create_id,modify_id,price_notes FROM firm_group WHERE 2=1";
			$rs = $base->dbquery($sql);
	
			$record = array();
			$record['fgname'] = $this->get_var('fgname');
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['modify_id'] = $record['create_id'];
			$record['price_notes'] = $this->get_var('price_notes');
			
			$sqli = $base->db->getInsertSQL($rs,$record);
	
			//echo $sqli;exit;
			$ret = $base->array_trans_execute(array($sqli));
	
			if ($ret == '')
			{
				$tpl->assign('ONE','OK. Please wait ...<script>window.opener.location.replace(\'index.php?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&'.MYSID.'\')</script><script>window.close();</script>');
			}
			else //error
			{
				$tpl->assign('ONE',$ret);
			}	
		}		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_addnew_item($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('item_perusahaan_add.html');
		$tpl->DefineDynamicBlock('row');
		#$base->db->debug =true;
        $kel_brg       = $this->get_var('kel_brg', -1);
		$kode_golongan = $this->get_var('kode_golongan', -1);
		$nama          = $this->get_var('nama');
        $fgid          = $this->get_var('fgid');
        $hcid          = $this->get_var('hcid'); 
		$ci            = $base->dbQuery("(select 'ALL' as kel_brg, '-1' as coa_inv) UNION ALL (SELECT kel_brg,kel_brg FROM mst_kel_brg ORDER BY kel_brg)");                        
		$cat           = $ci->getMenu2('kel_brg', $kel_brg, false, false, '-1', 'id="kel_brg" class="textbox"');
	    $rharga1       = $this->get_var('rharga1');
        $rharga2       = $this->get_var('rharga2');
        $askes         = $this->get_var('askes');

        $gi = $base->dbQuery("(select 'ALL' as golongan, '-1' as kode_golongan) 
                              UNION ALL 
                              (SELECT golongan,kode_golongan FROM mst_golongan WHERE is_log='f' OR is_log IS NULL ORDER BY golongan)"); // kategori item
		$gol = $gi->getMenu2('kode_golongan', $kode_golongan, false, false, '-1', 'id="kode_golongan" class="textbox"');
		
		$tpl->assign(array(
				'SID'              => MYSID,
				'KATEGORI'         => $cat,
				'GOLONGAN'         => $gol,
                'TIPE'	           => $tipe,
                'kel_brg'	       => $kel_brg,
                'kode_golongan'	   => $kode_golongan,
                'VFGID'            => $fgid,
                'VHCID'            => $hcid, 
                'VKEY'             => $nama,
                'VRHARGA1'         => $rharga1,
                'VRHARGA2'         => $rharga2, 
                'CENTANG'          => ($askes=='on')?"checked='checked'":"", 
				'TITLE_ITEM_LIST'  => $base->getLang('Tambah & Setting Harga Jual'),
                'Margin Persen'    => $base->getLang('Margin Persen'),
				'kategori_item'    => $base->getLang('Kategori Item'),
				'golongan_item'    => $base->getLang('Golongan Item'),
                'Range Harga'      => $base->getLang('Range Harga'),
                'All Selected Items' => $base->getLang('All Selected Items'),
				'item_name'        => $base->getLang('Nama Item'),
				'Save'             => $base->getLang('save'),
				'close_window'     => $base->getLang('Tutup')." Window",
				'KODE'             => $base->getLang('Kode'),
                'KODE ITEM'        => $base->getLang('KODE ITEM'), 
				'NAMA ITEM'        => $base->getLang('Nama Item'),
				'SATUAN'           => $base->getLang('Satuan'),
				'HARGA STANDAR'    => $base->getLang('Harga Standar'),				
				'PREVNEXT'         => '',
				'set'              => $base->getLang('Set'),
				'reset'            => $base->getLang('Reset'),
				'CHECK'            => '',
				'VNO'              => '',
				'VKODE'            => '',
				'VITEM_NAME'       => '',
				'VSATUAN'          => '',
				'VHARGADSR'        => '',
                'Apply To All Items' => $base->getLang('Apply To All Items')
		));
		
		if($this->get_var('bview')=='ok')
		{
			$addsql = '';
            $addsql2 = '';
			if($kel_brg!='-1' && $kel_brg!='')
			{
				$addsql .= " AND c.kel_brg='$kel_brg'";
			}
			
			if($kode_golongan!='-1' && $kode_golongan!='')
			{
				$addsql .= " AND g.kode_golongan='$kode_golongan'";
			}
			
			if($nama!='')
			{
				$addsql .= " AND lower(b.nama_brg) LIKE lower('%".$nama."%')";
			}
            
            if($askes=='on') 
            {
                $addsql .=" AND is_askes='t'";
            }
            else
            {
                $addsql .=" AND (is_askes='f' OR is_askes IS NULL)";
            }
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addsql2 = " AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2}+1)";
            }
            
			
			$sql = "SELECT b.kode_brg,b.nama_brg,b.kode_satuan,b.hna, b.persenop, b.persenip,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_standar1
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid) $addsql $addsql2
                    ORDER BY b.nama_brg";
				
				if(!empty($this->P))	$arr=$this->P;
        		else if(!empty($this->Q))	$arr=$this->Q;
        		foreach($arr as $k => $v){
        	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        	  	}
        		$link .= $add_link;
        	 	
        		//print_r($link);
        		
        		global $QUERY_STRING;
        	 	$QUERY_STRING = $link; 
        		
        		$p = new TeraNavbar($base,'row');
        		$p->show_page_num=false;
        	    $maxnum = 50;
        		$rs = $p->Execute($sql,$maxnum,$maxnum);
        		$l = "";
        		$links = $p->getlinks("all", "on");
        		for ($y = 0; $y < count($links); $y++)
        		{
        			$l .= $links[$y] . "&nbsp;&nbsp;";
        		}
        		$tpl->assign('PREVNEXT',$l);
        	
        		$no=1*$arr['row']*50;
				if($rs->recordCount()<1)
				{
					$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
				}
				$parent_name = '';
				
				$id = 0;
				while(!$rs->EOF)
				{				
				    if($hcid=='0')
                    {
                        $harga_standar = $rs->fields['harga_standar1'];
                        $harga_standar = number_format($harga_standar,0,'','');
                    }
                    else
                    {
                        $harga_standar = $rs->fields['hna']+(($rs->fields['persenip']/100)*$rs->fields['hna']);
                        $harga_standar = number_format($harga_standar,0,'','');
                    }
				    
					$tpl->assignDynamic('row',array(
							'SID'   	 => MYSID,
							'VNO' 		 => $no,
                            'VID'        => $id++,   
							'VKODE_BRG'	 => trim($rs->fields['kode_brg']),
							'VITEM_NAME' => $rs->fields['nama_brg'],
							'VSATUAN'	 => $rs->fields['kode_satuan'],
							'VHARGADSR'	 => $harga_standar
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
					$no++;
				}

			$tpl->assign(array('JML' => $jml));

			}
            else
            {
                $tpl->assign('row','');
            }
		$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_act_add_items($base)/*{{{*/
    {
        $pid              = $_SESSION['userdata']->pid;
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $nama_brg         = $this->get_var('nama_brg');
        $is_cek           = $this->get_var('is_cek');
        $all_data         = $this->get_var('all_data');
        $all_selected     = $this->get_var('all_selected2');
        $rharga1          = $this->get_var('rharga_1');
        $rharga2          = $this->get_var('rharga_2');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen2','0');
        $hmargin_rp       = $this->get_var('hmargin_rp2','0');
        $askes            = $this->get_var('is_askes');
        //$base->db->debug  = true;
        $base->db->beginTrans();
        $ok = true;
      
        if($all_data=='yes')
        {
            $addsql2 = "";
            if($askes=='on')
            {
                $addsql2 = " AND is_askes='t'";
            }
            else
            {
                $addsql2 = " AND (is_askes='f' OR is_askes IS NULL)";
            }
            $sql = "SELECT b.kode_brg,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid) {$addsql2}
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $selling       = $rs->fields['harga_dasar']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['harga_dasar'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['harga_dasar'];
                    $selling       = $rs->fields['harga_dasar']+(($hmargin_persen/100)*$rs->fields['harga_dasar']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
         
        }
        elseif($all_selected=='yes')
        {
            $addsql2 = "";
            
            if($askes=='on')
            {
                $addsql2 = " AND is_askes='t'";
            }
            else
            {
                $addsql2 = " AND (is_askes='f' OR is_askes IS NULL)";
            }
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addsql2 .= " AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2}+1)";
            }
			
			$sql = "SELECT b.kode_brg,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid) $addsql2
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $selling       = $rs->fields['harga_dasar']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['harga_dasar'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['harga_dasar'];
                    $selling       = $rs->fields['harga_dasar']+(($hmargin_persen/100)*$rs->fields['harga_dasar']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
                if($is_cek[$id]=='yes')
                {
                    if(!$ok) break;
                    
                    $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
		                          VALUES 
                                  ({$fgid},{$hcid},{$pid},{$pid},'{$value}',".$harga_dasar[$id].",".$selling[$id].",".$margin_persen[$id].",".$margin_rp[$id].")"; 
		            $ok=$base->dbQuery($sql);    
                }
                
            }    
        }
        
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.opener.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$hcid}&".MYSID."');
                          window.close();                               
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          window.location.replace('popupW.php?mod=addnew_item_perusahaan&fgid={$fgid}&hcid={$hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
    
    function sub_act_add_items_rev($base)/*{{{*/
    {
        $pid              = $_SESSION['userdata']->pid;
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $nama_brg         = $this->get_var('nama_brg');
        $is_cek           = $this->get_var('is_cek');
        $all_data         = $this->get_var('all_data');
        $all_selected     = $this->get_var('all_selected');
        $rharga1          = $this->get_var('rharga1');
        $rharga2          = $this->get_var('rharga2');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen2','0');
        $hmargin_rp       = $this->get_var('hmargin_rp2','0');
        //$base->db->debug  = true;
        $base->db->beginTrans();
        $ok = true;
        //var_dump($all_data,$fgid,$hcid,$hmargin_persen,$hmargin_rp);
        if($all_data=='yes')
        {
            $sql = "SELECT b.kode_brg,b.hna AS harga_dasar 
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid)
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $selling       = $rs->fields['harga_dasar']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['harga_dasar'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['harga_dasar'];
                    $selling       = $rs->fields['harga_dasar']+(($hmargin_persen/100)*$rs->fields['harga_dasar']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
         
        }
        elseif($all_selected=='yes')
        {
			
			$sql = "SELECT b.kode_brg,b.nama_brg,b.kode_satuan,b.hna, b.persenop, b.persenip,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid) 
                          AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2})
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $selling       = $rs->fields['harga_dasar']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['harga_dasar'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['harga_dasar'];
                    $selling       = $rs->fields['harga_dasar']+(($hmargin_persen/100)*$rs->fields['harga_dasar']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
                if($is_cek[$id]=='yes')
                {
                    if(!$ok) break;
                    
                    $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
		                          VALUES 
                                  ({$fgid},{$hcid},{$pid},{$pid},'{$value}',".$harga_dasar[$id].",".$selling[$id].",".$margin_persen[$id].",".$margin_rp[$id].")"; 
		            $ok=$base->dbQuery($sql);    
                }
                
            }    
        }
        
        if($ok)
        {
       	    //$base->db->commitTrans();
            $base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          //window.opener.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$hcid}&".MYSID."');
                          //window.close();                               
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          //window.alert('Data GAGAL Disimpan...'); 
                          //window.location.replace('popupW.php?mod=addnew_item_perusahaan&fgid={$fgid}&hcid={$hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
    
    function sub_act_add_item_new($base)/*{{{*/
    {
        $pid              = $_SESSION['userdata']->pid;
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid');
        $kode_obat        = $this->get_var('kode_obat');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen',0);
        $margin_rp        = $this->get_var('margin_rp',0);
        $selling          = $this->get_var('selling');
        //$base->db->debug = true;
        $base->db->beginTrans();
                
        if(($fgid!='-1') && ($hcid!='-1') && ($hcid!='-2')) //group tertentu & kelas tertentu
        {//echo"tertentu";
            $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid={$fgid} AND hcid={$hcid} AND kode_brg='{$kode_obat}'");
            
            if($mhpid=='')
            {
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
                              VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'{$kode_obat}',{$harga_dasar},{$selling},{$margin_persen},{$margin_rp})"; 
                $ok=$base->dbQuery($sql);
            }
            else
            {
                $sql="UPDATE mst_harga_perusahaan
                      SET modify_id={$pid}, 
                          modify_time=now(), 
                          selling={$selling}, 
                          margin_persen={$margin_persen}, 
                          margin_rp={$margin_rp}
                      WHERE mhpid={$mhpid}"; 
                $ok=$base->dbQuery($sql);
            }
        }
        elseif(($fgid=='-1') && ($hcid=='-1')) //Set harga semua group & semua kelas
        {//echo"semua g&k";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");
            while(!$rs_group->EOF)
            {
                
                $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL");
                while(!$rs_kelas->EOF)
                {
                    $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid=".$rs_group->fields['fgid']." AND hcid=".$rs_kelas->fields['hcid']." AND kode_brg='{$kode_obat}'");
                    if($mhpid=='')
                    {
                        
                    $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
                                  VALUES 
                                  (".$rs_group->fields['fgid'].",".$rs_kelas->fields['hcid'].",{$pid},{$pid},'{$kode_obat}',{$harga_dasar},{$selling},{$margin_persen},{$margin_rp})"; 
                    $ok=$base->dbQuery($sql);
                    }
                    else
                    {
                        $sql="UPDATE mst_harga_perusahaan
                              SET modify_id={$pid}, 
                                  modify_time=now(), 
                                  hna={$harga_dasar},
                                  selling={$selling}, 
                                  margin_persen={$margin_persen}, 
                                  margin_rp={$margin_rp} 
                              WHERE mhpid={$mhpid}"; 
                        $ok=$base->dbQuery($sql);
                    }
                    $rs_kelas->movenext();
                }
                
                $rs_group->movenext();
            }
        }
        elseif(($fgid=='-1') && ($hcid!='-1') && ($hcid!='-2')) //set harga semua group & kelas tertentu
        {//echo"semua g & k tertentu";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");
            while(!$rs_group->EOF)
            {
                $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid=".$rs_group->fields['fgid']." AND hcid={$hcid} AND kode_brg='{$kode_obat}'");
                if($mhpid=='')
                {
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
                              VALUES 
                              (".$rs_group->fields['fgid'].",{$hcid},{$pid},{$pid},'{$kode_obat}',{$harga_dasar},{$selling},{$margin_persen},{$margin_rp})"; 
                $ok=$base->dbQuery($sql);
                }
                else
                {
                    $sql="UPDATE mst_harga_perusahaan
                              SET modify_id={$pid}, 
                                  modify_time=now(), 
                                  hna={$harga_dasar},
                                  selling={$selling}, 
                                  margin_persen={$margin_persen}, 
                                  margin_rp={$margin_rp}
                              WHERE mhpid={$mhpid}"; 
                        $ok=$base->dbQuery($sql);
                }
                $rs_group->movenext();
            }
        }
        elseif(($fgid!='-1') && ($hcid=='-1')) //group tertentu & semua kelas
        {//echo"g tertentu & semua k";
            $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL");
            while(!$rs_kelas->EOF)
            {
                $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid={$fgid} AND hcid=".$rs_kelas->fields['hcid']." AND kode_brg='{$kode_obat}'");
                if($mhpid=='')
                {
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
                              VALUES 
                              ({$fgid},".$rs_kelas->fields['hcid'].",{$pid},{$pid},'{$kode_obat}',{$harga_dasar},{$selling},{$margin_persen},{$margin_rp})"; 
                $ok=$base->dbQuery($sql);
                }
                else
                {
                    $sql="UPDATE mst_harga_perusahaan
                              SET modify_id={$pid}, 
                                  modify_time=now(), 
                                  hna={$harga_dasar},
                                  selling={$selling}, 
                                  margin_persen={$margin_persen}, 
                                  margin_rp={$margin_rp}
                              WHERE mhpid={$mhpid}";
                        $ok=$base->dbQuery($sql);
                }
                $rs_kelas->movenext();
            }
        }
        elseif(($fgid=='-1') && ($hcid=='-2')) //Set harga semua group & semua kelas inpatient
        { //echo"semua g & semua k inpatient";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");
            while(!$rs_group->EOF)
            {
                
                $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE hcid<>0 AND (is_delete='f' OR is_delete IS NULL)");
                while(!$rs_kelas->EOF)
                {
                    $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid=".$rs_group->fields['fgid']." AND hcid=".$rs_kelas->fields['hcid']." AND kode_brg='{$kode_obat}'");
                    if($mhpid=='')
                    {
                        
                    $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
                                  VALUES 
                                  (".$rs_group->fields['fgid'].",".$rs_kelas->fields['hcid'].",{$pid},{$pid},'{$kode_obat}',{$harga_dasar},{$selling},{$margin_persen},{$margin_rp})"; 
                    $ok=$base->dbQuery($sql);
                    }
                    else
                    {
                        $sql="UPDATE mst_harga_perusahaan
                              SET modify_id={$pid}, 
                                  modify_time=now(), 
                                  hna={$harga_dasar},
                                  selling={$selling}, 
                                  margin_persen={$margin_persen}, 
                                  margin_rp={$margin_rp} 
                              WHERE mhpid={$mhpid}"; 
                        $ok=$base->dbQuery($sql);
                    }
                    $rs_kelas->movenext();
                }
                
                $rs_group->movenext();
            }
        }
        elseif(($fgid!='-1') && ($hcid=='-2')) //set harga group tertentu & semua kelas inpatient
        {//echo"g tertentu & semua k inpatient";
            $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE hcid<>0 AND (is_delete='f' OR is_delete IS NULL)");
            while(!$rs_kelas->EOF)
            {
                $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid={$fgid} AND hcid=".$rs_kelas->fields['hcid']." AND kode_brg='{$kode_obat}'");
                if($mhpid=='')
                {
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
                              VALUES 
                              ({$fgid},".$rs_kelas->fields['hcid'].",{$pid},{$pid},'{$kode_obat}',{$harga_dasar},{$selling},{$margin_persen},{$margin_rp})"; 
                $ok=$base->dbQuery($sql);
                }
                else
                {
                    $sql="UPDATE mst_harga_perusahaan
                              SET modify_id={$pid}, 
                                  modify_time=now(), 
                                  hna={$harga_dasar},
                                  selling={$selling}, 
                                  margin_persen={$margin_persen}, 
                                  margin_rp={$margin_rp}
                              WHERE mhpid={$mhpid}"; 
                        $ok=$base->dbQuery($sql);
                }
                $rs_kelas->movenext();
            }
        }
        
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$kode_obat}&".MYSID."');                              
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$kode_obat}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
    
    function sub_act_hapus_item($base)/*{{{*/
    {
        $mhpid = $this->get_var('mhpid');
        $fgid  = $this->get_var('fgid');
        $hcid  = $this->get_var('hcid');
        
        $ok = $base->dbQuery("DELETE FROM mst_harga_perusahaan WHERE mhpid={$mhpid}");
        
        if($ok)
        {
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Dihapus...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$hcid}&".MYSID."');                               
                  </script>";
        }
        else
        {
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Dihapus...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$hcid}&".MYSID."');                               
                  </script>";
        }
 
    }/*}}}*/
    
    function sub_act_update_item($base)/*{{{*/
    {
        // $base->db->debug = true;
        $pid              = $_SESSION['userdata']->pid;
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $mhpid            = $this->get_var('mhpid');
        $all_data         = $this->get_var('all_item');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen','0');
        $hmargin_rp       = $this->get_var('hmargin_rp','0');
 
        $base->db->beginTrans();
        $ok = true;
       
        if($all_data=='on')
        {
            $sql = "SELECT b.kode_brg,b.harga_dasar 
                    FROM mst_barang b
                        INNER JOIN mst_harga_perusahaan d ON (b.kode_brg=d.kode_brg AND d.fgid={$fgid} AND d.hcid={$hcid})
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL))
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $selling       = $rs->fields['harga_dasar']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['harga_dasar'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['harga_dasar'];
                    $selling       = $rs->fields['harga_dasar']+(($hmargin_persen/100)*$rs->fields['harga_dasar']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = number_format($selling,0,'','');
                }
         
                $sql="UPDATE mst_harga_perusahaan
                      SET modify_id =($pid),
                          modify_time=now(),
                          hna=".number_format($rs->fields['harga_dasar'],0,'','').", 
                          selling={$selling}, 
                          margin_persen=($persen_margin),
                          margin_rp={$rp_margin}
                      WHERE fgid={$fgid} AND hcid={$hcid} AND kode_brg='".$rs->fields['kode_brg']."'";
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
         
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
             
                if(!$ok) break;
                
                $sql="UPDATE mst_harga_perusahaan 
                      SET modify_id= {$pid},
                          hna=".$harga_dasar[$id].",
                          selling=".$selling[$id].", 
                          margin_persen=".$margin_persen[$id].", 
                          margin_rp=".$margin_rp[$id]."
                      WHERE mhpid=".$mhpid[$id]; 
	            $ok=$base->dbQuery($sql);    
            }    
        }
        
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$hcid}&".MYSID."');                              
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          //window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
    
	function sub_simpan_items($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$kode_brg = $this->get_var('kode_brg');
		$fgid = $this->get_var('fgid');
		$hna = $this->get_var('hna');		
		$sellingip = $this->get_var('sellingip');
		$sellingop = $this->get_var('sellingop');
		$marginip = $this->get_var('marginip');
		$marginop = $this->get_var('marginop');
		$persenip = $this->get_var('persenip');
		$persenop = $this->get_var('persenop');
		$hargaop = $this->get_var('hargaop');
		$hargaip = $this->get_var('hargaip');
			
		if($this->get_var('save')=='ok')
		{			
			$sql = "SELECT fgid,kode_brg,hna,sellingip,sellingop,marginip,marginop,persenip,persenop,create_id,modify_id,hargaop,hargaip
	FROM mst_harga_perusahaan WHERE 2=1";
			$rs = $base->dbquery($sql);
			$sqli = array();
			foreach($kode_brg as $key => $value)
			{
				$record = array();
				$record['fgid'] = $fgid;
				$record['kode_brg'] = $value;
				$record['hna'] = $hna[$key];
				$record['sellingip'] = $sellingip[$key];
				$record['sellingop'] = $sellingop[$key];
				$record['marginip'] = $marginip[$key];
				$record['marginop'] = $marginop[$key];
				$record['persenip'] = $persenip[$key];
				$record['persenop'] = $persenop[$key];						
				$record['create_id'] = $_SESSION['userdata']->pid;
				$record['modify_id'] = $record['create_id'];
				$record['hargaop'] = $hargaop[$key];
				$record['hargaip'] = $hargaip[$key];
				
				// check apabila data sudah ada.
				if($this->is_bexists($base, $value,$fgid))
				{
						$sql2 = "SELECT fgid,kode_brg,hna,sellingip,sellingop,marginip,marginop,persenip,persenop,create_id,modify_id,hargaop,hargaip
	FROM mst_harga_perusahaan WHERE kode_brg='$value' AND fgid=$fgid";
						$rs2 = $base->dbquery($sql2);
					$sqli[] = $base->db->getUpdateSQL($rs2,$record);
				}
				else
				{
					$sqli[] = $base->db->getInsertSQL($rs,$record);
				}	
			}
			
			//var_dump($sqli);
			$ret = $base->array_trans_execute($sqli);
			//$ret='';
			if ($ret == '')
			{
				echo json_encode(array('status'=>'ok'));
				die;
			}
			else //error
			{
				echo json_encode(array('status'=>'failed'));
				die;
			}
		}
	}/*}}}*/
	
	function sub_delete_group($base)/*{{{*/
	{
		$fgid = $this->get_var('fgid');
		// check dahulu apakah group di pakai oleh penjamin
		$sql = "SELECT fgid FROM insurance_firm WHERE fgid=$fgid";
		$rs = $base->dbquery($sql);

		if($rs->numRows()>0)
		{
			echo json_encode(array('error' => 1, 'message' => $base->getLang('Error: Ada perusahaan yang memakai group ini.')));
		}
		else
		{
			$sqli[0] = "DELETE FROM mst_harga_perusahaan WHERE fgid=$fgid";
			//$sqli[1] = "DELETE FROM firm_group WHERE fgid=$fgid";
			
			$ret = $base->array_trans_execute($sqli);
			//$ret='';
			if ($ret == '')
			{
				echo json_encode(array('error' => 0, 'message' => $base->getLang('Record Deleted')));
			}
			else //error
			{
				echo json_encode(array('error' => 1, 'message' => $base->getLang($ret)));
			}

		}
		die;
	}/*}}}*/
	
	function is_bexists($base,$kode_brg, $fgid)/*{{{*/
	{
		$sql ="SELECT fgid,kode_brg	FROM mst_harga_perusahaan WHERE kode_brg='$kode_brg' AND fgid=$fgid";
		$rs = $base->dbquery($sql);
		
		if($rs->numRows()>0)
		{
			return true; // sudah ada
		}
		return false;
	}/*}}}*/
	
	function _static_vars_penjamin(&$tpl,&$base)/*{{{*/
	{
			$tpl->assign(array(
					'SID'   => MYSID,
					'NO' =>$base->getLang('NO'),
					'TITLE_PENJAMIN' =>$base->getLang('Data Perusahaan'),
					'TITLE_PENJAMIN_LIST' =>$base->getLang('Group Harga Perusahaan'),
					'TITLE_PENJAMIN_DETAIL' =>$base->getLang('Detail Data Penjamin'),
					'KODE' =>$base->getLang('Kode'),
					'ITEM_NAME' =>$base->getLang('Nama Item'),
					'SATUAN'=>$base->getLang('Satuan'),
					'SELLING_OP'=>$base->getLang('Selling Op'),
					'SELLING_IP'=>$base->getLang('Selling Ip'),
					'Tambah Item'=>$base->getLang('Tambah Item'),
					'Simpan Item'=>$base->getLang('Simpan Item'),
					'BATAL'		=>$base->getLang('Batal'),
					'TUTUP'		=>$base->getLang('Tutup')." Window",
					'FIRM_ANAK'		=>	$base->getLang('Anak Perusahaan'),
					'group_perusahaan'=>	$base->getLang('Group Harga Perusahaan'),
					'Pengali_Harga_Obat'=>$base->getLang('Pengali Harga Obat'),
					'Sebagai_pengali_harga_obat_untuk_perusahaan'=>$base->getLang('Sebagai pengali harga obat untuk perusahaan'),
					'Ya'	=>$base->getLang('ya'),
					'Tidak'=>$base->getLang('tidak'),
					'VHIDE' => '',
					'MARGIN_OP' => $base->getLang('Margin Op'),
					'MARGIN_IP' => $base->getLang('Margin Ip'),
					'MARGIN_OP_RP' => $base->getLang('Margin Op RP'),
					'MARGIN_IP_RP' => $base->getLang('Margin Ip RP'),
					'margin_op_persen' =>$base->getLang('Margin OP'),
					'margin_op_rp' =>$base->getLang('Margin OP RP'),
					'margin_ip_persen' =>$base->getLang('Margin IP'),
					'margin_ip_rp'=>$base->getLang('Margin IP RP'),
					'set' => $base->getLang('Set'),
					'reset' => $base->getLang('Reset'),	
					'HARGADSR' => $base->getLang('Harga Dasar'),
			));
		}/*}}}*/		
}
?>