<?php

class farmasi_average extends transaksi_farmasi
{
    var $tpl = "";
    var $modname = "Retur Resep";
    var $page_msg = "";
    //parameter 'base' is a caller class that extends base class
    function farmasi_average(&$base,$submenu="")/*{{{*/
    {
		if (!defined("BASE_LOADED")) die("Average : base class not loaded");
			  //run parent's constructor
			$this->modules();
	
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("Average: no submenu '$submenu' function");
		return $this;
    }/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu qty*/
	function sub_controller($base)/*{{{*/
	{ 
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{	
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Average: no submenu '$submenu' function");
	}/*}}}*/
	  
	function sub_farmasi_average_list($base)/*{{{*/
	{
		
		#$base->db->debug =true;
		$tpl = $base->_get_tpl('farmasi_average_list.html');
		    
    $kode_gk      = $this->get_var('kode_gk','0');
    $kode_golbrg  = $this->get_var('kode_golbrg');
    $kode_brg     = $this->get_var("kode_brgsearch");
    $nama_brg     = $this->get_var("nama_brg");
    $tgl1         = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2         = $this->get_var('tgl2',date('d-m-Y')); 
    $mat_group    = $this->get_var('mat_group');
	$tampil       = $this->get_var('tampil');
    $from         = $this->get_var('from');
    $obat        = $this->get_var('obat');
	$ismin		= $this->get_var('ismin');
	$mod		= $this->get_var('mod','keuangan_farmasi_average');	
	if($from=='depo')
	{
		$vmod = 'room_depot';
	}
	elseif($from=='apotek')
	{
		$vmod = 'apotek_pharmacy_depot';
	}
	else
	{
		$vmod = 'pharmacy_depot';
	}

    //XLS OR HTML FORMAT 
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd         = fopen ($filename, "r");
      $css       .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd         = fopen ($filename, "r");
      $css       .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl     = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }
    
    /*$sql = "(SELECT 'ALL' AS nama_ruang,'0' AS kode_ruang) 
				UNION ALL
		    (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b 
             WHERE b.is_show='t' ORDER BY b.otoritas_d)";
    $rs  = $base->dbquery($sql);*/
    
    $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT kode_golongan || ' | ' ||golongan,kode_golongan FROM mst_golongan ORDER BY golongan)";
    $rst = $base->dbquery($sql);
    
	
	// satuan
	$kode_sat  = $this->get_var('kode_sat');
	$sqls="select  'MiliLiter' as satuan,'ML' as kode_sat UNION 
			select 'SACHET' as satuan,'SACH' as kode_sat UNION
			select 'TABLET' as satuan,'TAB' as kode_sat UNION
			select 'VIAL' as satuan,'VIAL' as kode_sat ";
	$rss = $base->dbquery($sqls);		
	/*$namagudang=$base->db->getone("select otoritas_d from mst_otoritas_d where kode_otoritas_d=$kode_gk");
	$namagudang=($namagudang=='')?" ALL ":$namagudang;
	$namagudang=$namagudang . '<br> Tanggal : '.date('d-M-Y (H:i:s)');
	*/
	
    $sql_material        = "(SELECT 'ALL' AS bentuk, '-1' AS kode_bentuk) UNION ALL (SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk)";
    $rs_material_group   = $base->dbQuery($sql_material); 
	$comb_material_group = $rs_material_group->getMenu2('mat_group',$mat_group,false,0,false,'class="textbox" id="mat_group"');
    
    $tpl->assign(array(
          'VMOD'            => $vmod,
          'VFROM'           => $from,
          'LIST'            => $base->getLang('List Harga Rata-Rata'),
          'MODE'            => $mode,
          'VKODE_BRG'       => $kode_brg,
          'VNAMA_BRG'       => $nama_brg,
          'CB_MATERIAL'     => $comb_material_group,
         
          'Nama Barang'     => $base->getLang('Nama Barang'),
          'Kode Barang'     => $base->getLang('Kode Barang'),
         
          'VTGL1'           => $tgl1,
          'VTGL2'           => $tgl2,
          'TIPE_ITEM'       => $base->getLang('Tipe Item'),
          'GUDANG'          => $base->getLang('Ruangan'),
          'Material Group'       => $base->getLang('Material Group'),
          'View'            => $base->getLang('View'),
          'KODE'            => $base->getLang('Kode'),
          'NM_ITEM'         => $base->getLang('Nama Item'),
		  'UNIT'			=> $base->getLang('Kode Satuan'), 
          'Harga_Jual'      => $base->getLang('HNA'),
          'HAVERAGE'        => $base->getLang('Harga Rata-Rata Baru'),
          'OPT'          	=> $base->getLang('SAVE'),
          'Golongan'        => $base->getLang('Golongan'),
         // 'SGUDANG'         => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox'"),
          'KEL_BRG'         => $rst->getMenu2('kode_golbrg',$kode_golbrg,false,false,0,"class='textbox' id='kode_golbrg'"),
		  'CB_SAT'          => $rss->getMenu2('kode_sat',$kode_sat,true,false,0,"class='textbox' id='kode_golbrg'"),
		  'satuan'          => $base->getLang('Satuan'),
          'SID'             => MYSID,
		  'vmin'			=> ($ismin=='ismin')?'CHECKED':'',
    ));
    $addSQL='';
	$addSQLavg='';
	
    if($tampil=='yes')
    {
        		
        if($kode_brg!='')
          {  $addSQL .= " AND (a.kode_brg)=('$kode_brg')"; 
			$addSQLavg .= " AND (a.kode_brg)=('$kode_brg')"; 
		  }
        if($kode_golbrg!='-1')
           { $addSQL .= " AND (a.kode_golbrg)=('$kode_golbrg')";
			$addSQLavg .= " AND (c.kode_golbrg)=('$kode_golbrg')";
		   }
        if($nama_brg!='') 
            {
				$addSQL .= " AND lower(a.nama_brg) LIKE lower('%".trim($nama_brg)."%')";
				$addSQLavg .= " AND lower(c.nama_brg) LIKE lower('%".trim($nama_brg)."%')";
			}
        if($mat_group!='-1')
            {
				$addSQL .= " AND a.kode_benbrg='{$mat_group}'";
				$addSQLavg .= " AND c.kode_benbrg='{$mat_group}'";
				
			}
        if ($obat=='f')
		  {
				$addSQL .= " AND f.is_log=true";
				$addSQLavg .= " AND e.is_log=true";
				$checked1="checked";
				$checked='';
		 }
		else
				{
					$addSQL .= " AND f.is_log=false";
					$addSQLavg .= " AND e.is_log=false";
					$checked="checked";
					$checked1='';
				}
				
		if($kode_sat!='')
           { $addSQL .= " AND a.kode_satuan='{$kode_sat}'";
		   	 $addSQLavg .= " AND a.kode_satuan='{$kode_sat}'";
		   }
		if($ismin!='')
		{
			$addSQL .= " AND get_avg_value_new(a.kode_brg,a.kode_satuan) > a.harga_beli ";
		}
		
		
		
        $sql = " select * from 
					(
					 SELECT a.kode_brg,a.nama_brg,a.kode_satuan,get_avg_value_new(a.kode_brg,a.kode_satuan) as  wac,a.harga_beli,a.hna
					 from mst_barang a 
					 	LEFT JOIN mst_golongan f ON a.kode_golbrg=f.kode_golongan 
					 where a.is_aktif=true 
					 $addSQL
					) xx 
					--where wac <>0 
					
                	ORDER BY xx.nama_brg";
			/*echo('<PRE>');
			echo $sql;
			echo('</PRE>');*/
		#echo '<PRE>'.$sql.'</PRE>';
			
       	//$rs = $base->dbquery($sql); //ngga ada paging
			$p = new TeraNavbar($base);
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('xls') == 'yes')
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  $rs = $p->Execute($sql,300,300);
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
		
			//$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			}
		
		
		
	  	$this->no_format_money =true;
        
		/*if ($rs->recordCount()<1)
        {
          $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
        }*/
    		
       // $rs = $base->dbquery($sql); 
			 $i=0;
        while (!$rs->EOF)
        {
    		$wac=($rs->fields['wac']=='')?0:($rs->fields['wac']);
			
            $tpl->assignDynamic('row', array(
    		      'CODES'       => $rs->fields['kode_brg'],
				  'VKODEBRG'	=> '<input type="hidden" name="kode_brg['.$i.']" id="kode_brg['.$i.']" value="'.$rs->fields['kode_brg'].'" />',
                  'NAME'        => $rs->fields['nama_brg'],
                  'VAVG'        => number_format($wac,2),
                  'UNIT'        => $rs->fields['kode_satuan'],
                  // 'VJUAL'  		=> number_format($rs->fields['harga_beli'],2),
                  'VJUAL'  		=> number_format($rs->fields['hna'],2),
				  'VHN'			=> '<input type="text" name="wac['.$i.']" id="wac['.$i.']" value="'.number_format($wac,0,"","").'" onkeypress="return chk_number(event);" align="right" />',
				  'VOPT'		=> '<input type="checkbox" name="is_save['.$i.']" id="is_save['.$i.']" />',
				  'VSAT'		=> '<input type="hidden" name="kode_satuan['.$i.']" id="kode_satuan['.$i.']" value="'.$rs->fields['kode_satuan'].'"/>',
				  'VHNA'		=> '<input type="hidden" name="hna['.$i.']" id="hna['.$i.']" value="'.number_format($rs->fields['harga_beli'],0,"","").'"/>',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
						$i++;
        }
    }
    else
    {
        $tpl->assign(array('row'=>'','PREVNEXT'=>''));    
    }

    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
	$tpl->assign(array(
			'checked'=>$checked,
			'checked1'=>$checked1,
			'VMOD' => $mod,
			 ));
    $this->tpl = $tpl;
	}/*}}}*/
	
	function sub_farmasi_average_act($base)/*{{{*/
	{
		$data =$this->P;
		$kode_golbrg  = $data['kode_golbrg'];
		$nama_brg     = $data['nama_brg'];
		$mat_group    = $data['mat_group'];
		$tampil       = $tdata['tampil'];
		$obat        = $data['obat'];
		$ismin		= $data['ismin'];
		$kode_sat  = $data['kode_sat'];
		$mod            = $this->get_var('mod','keuangan_farmasi_average');
	
		$iduser=$_SESSION['userdata']->pid;
	#	print_r($data);
//		$base->db->debug=true;
		
		$base->db->BeginTrans();
		$base->db->Query($this->_lock_sql);
		
		
		foreach ($data['is_save'] as $k=>$v)
		{
		
		  
		  $kode_brg=$data['kode_brg'][$k];
		  $coaadj=$base->dbGetOne("SELECT coa_adjustment FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");
		  $coainv=$base->dbGetOne("SELECT a.coa_inv FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");
		  //cek stok real
          $stok =$base->dbGetOne("SELECT
                                    SUM(aa.vol*bb.isikecil) AS stok
                                FROM gl_transdetail aa
                                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                                WHERE aa.kode_brg='".$kode_brg."' AND aa.vol IS NOT NULL AND 
                                      aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                                      aa.gttid IS NOT NULL");
		
		 if($coaadj != '' && $coainv != '') // JIKA COANYA SUDAH ADA
		  {	
			  //Query SQL untuk mengetahui mana saja row dari penerimaan barang yang masih menyisakan sejumlah barang adalah sbb:
			   $sql=" SELECT (a.kode_brg) as kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id 
				  ,to_char(a.reff_date,'DD-MM-YYYY') as reff_date1,a.reff_date ,round(sum(a.vol*b.isikecil)::NUMERIC,2) AS volume_sisa,
				  coalesce(other_text,'') As no_batch ,a.kode_gk,cc.kode_satuan
				  FROM 
				  gl_transdetail a INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
						  INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
						  INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
				  WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
				  --AND a.kode_gk=$kode_gk 
				  and (a.kode_brg)=('$kode_brg')
				  GROUP BY (a.kode_brg),(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date,coalesce(a.other_text,''),a.kode_gk
				  ,cc.kode_satuan
				  HAVING round(sum(a.vol*b.isikecil)::NUMERIC,2) <>0 
				  order by round(sum(a.vol*b.isikecil)::NUMERIC,2) desc,reff_date desc limit 1";
				  #echo '<PRE>'.$sql.'</PRE>';
		  		$rs=$base->dbquery($sql);
				
				if ($rs->EOF)
				{
					//  ???????????
				}
				else
				{
					
					$gltid=$base->dbGetOne("select nextval('gl_trans_gltid_seq') as kode");
					$sqli[]="INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code) values($gltid,20,'GADJ Perbaikan Harga Rata-Rata'
					,$iduser,$iduser,1,".$rs->fields['kode_gk'].",'GADJ2')";
					
					$dccid=$base->dbGetOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$rs->fields['kode_gk']);
		  			$dccid=($dccid=='')?"NULL":$dccid;
					$kode_satuan=$rs->fields['kode_satuan'];
		  			$pavg=$base->dbGetOne("SELECT get_avg_value_new('$kode_brg','$kode_satuan') as credit ");
					$newvol=-1*$rs->fields['volume_sisa'];
					$credit=$pavg*$rs->fields['volume_sisa'];;
					$debet=0;
					#1. langkah pertama insert dengan nilai vol negatif ;
					//-- Step 2.1 : insert dengan jumlah volume adj=-1 ,tgl expired yang lama
					$gltdidnew=$base->dbGetOne("select nextval('gl_transdetail_gltdid_seq') as kode");
					
					$sqli[]="INSERT INTO gl_transdetail (gltdid,gltid, gttid,coaid,vol,kode_satuan,other_value,credit,debet,
					credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk ,reff_id,reff_code ,reff_date,log_data,other_text) 
					VALUES ($gltdidnew,$gltid,20,$coainv,$newvol,'".$rs->fields['kode_satuan']."',$newvol,$credit,$debet,$credit,$debet,'GADJ BRG#".$kode_brg."($newvol ".$rs->fields['kode_satuan'].")',$iduser,$iduser,1,1
					,'$kode_brg',".$rs->fields['kode_gk']."
					,".$rs->fields['stock_id'].",'GADJ2','".$rs->fields['reff_date1']."','Perbaikan HargaRataRata','".$rs->fields['no_batch']."')";
							
							//-- Step 2.2 : insert dengan jumlah volume adj ,reff_date DIHILANGKAN, reff_id Step 2.1
								if ($credit<>0)
									{	
										$debet=$credit;
										$credit=0;	
									}
								else
									{
										$credit=$debet;	
										$debet=0;
									}
									
								$sqli[]="INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote 
								,modify_id,create_id,gcid,kode_brg ,kode_gk,reff_code,reff_id,gttid_type,log_data,dccid,vol) 
								VALUES ($gltid,20,$coaadj,$credit,$debet,$credit,$debet,'GADJ BRG#".$kode_brg."($newvol".$rs->fields['kode_satuan'].") Perbaikan HargaRataRata',$iduser,$iduser,1,'$kode_brg'
								,".$rs->fields['kode_gk'].",'GADJ2',$gltdidnew,2,'Perbaikan HargaRataRata',$dccid,$newvol)";
								
								
					// Insert kembali dengan harga rata2 yang baru, caranya...
					#1. ambil stok all ,
					#2. ( (stok all * Harga-rata2 BARU)-(stock all * hargarata2 LAMA) ) + harga rata2 LAMA
					//$newavrg=(($stok*$data['wac'][$k])-($stok*$pavg))+$pavg;
					
					$newavrg=($stok*$data['wac'][$k])-(($stok-abs($newvol))*$pavg);
                    
					#echo $stok.":".$data['wac'][$k].":".$pavg.":".$newavrg;
					//$base->db->RollBackTrans();
					//die();
					//$newavrg=(2*$data['wac'][$k])-$pavg;	
					//jika harga rata baru lebih kecil dari yang lama
					if ($newavrg<0)
					{
						$credit=abs($newavrg);
						$debet=0;
					}
					else
					{
						$credit=0;
						$debet=$newavrg;
					}
					$gltdidnew=$base->dbGetOne("select nextval('gl_transdetail_gltdid_seq') as kode");
					$sqli[]="INSERT INTO gl_transdetail (gltdid,gltid, gttid,coaid,vol,kode_satuan,other_value,credit,debet,
								credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk ,reff_id,
								reff_code ,reff_date,log_data,other_text) VALUES ($gltdidnew,$gltid,20,$coainv,".abs($newvol).",'".$rs->fields['kode_satuan']."',0,$credit,
								$debet,$credit,$debet,'GADJ BRG#".$kode_brg."(".abs($newvol)." ".$rs->fields['kode_satuan'].")',$iduser,$iduser,
								1 ,1,'$kode_brg',".$rs->fields['kode_gk'].",".$rs->fields['stock_id'].",'GADJ2','".$rs->fields['reff_date1']."'
								,'Perbaikan HargaRataRata','".$rs->fields['no_batch']."')";
							 if ($credit>0)
									{	
										$debet=$credit;
										$credit=0;	
									}
								else
									{
										$credit=$debet;	
										$debet=0;
									}
					$sqli[]="INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid,
								kode_brg ,kode_gk,reff_code,reff_id,gttid_type,log_data,dccid,vol) 
								VALUES ($gltid,20,$coaadj,$credit,$debet,$credit,$debet,
								'GADJ BRG#".$kode_brg."(".$rs->fields['volume_sisa']." ".$rs->fields['kode_satuan'].") Perbaikan HargaRataRata',$iduser,$iduser,1,'$kode_brg'
								,".$rs->fields['kode_gk'].",'GADJ2',$gltdidnew,2,'Perbaikan HargaRataRata',$dccid,".abs($newvol).")";				
								
					$sqli[]="UPDATE gl_trans SET is_posted=true WHERE gltid=$gltid";			
				}// END EOF
		  } // end if COAID
		}// end for each
		
		#print_r($sqli);
				$ret = $base->array_execute($sqli);
				if ($ret != '' || $base->db->debug == true)// jika ada error maka...
					{
					$base->db->RollBackTrans();
					#die('salah');
					//$this->redirect('?mod=farmasi_revaluation&cmd=stock_adjustment&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&'.MYSID, '$ret');
					$this->redirect('?mod='.$mod.'&cmd=farmasi_average_list&obat ='.$obat.'&ismin ='.$ismin.'&nama_brg ='.$nama_brg.'&kode_golbrg ='.$kode_golbrg.'&'.MYSID,'Masih Ada yang salah');
					}
				else
				{
					$base->db->CommitTrans();
					$this->redirect('?mod='.$mod.'&cmd=farmasi_average_list&obat ='.$obat.'&ismin ='.$ismin.'&nama_brg ='.$nama_brg.'&kode_golbrg ='.$kode_golbrg.'&kode_sat='.$kode_sat.'&'.MYSID, 'Data berhasil diupdate');
					
				}
	
	}/*}}}*/
	
}    
?>
