<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup farmasi
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('JSON');
class template_paket extends MasterData
{
  var $tpl     = "";
  var $modname = "Template Paket";
  var $errmsg  = "";
 

  //parameter 'base' is a caller class that extends base class
  function template_paket(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("{$modname}: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("{$modname}: no submenu '$submenu' function");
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
		else return $this->sub_list($base);
	}/*}}}*/
	
	function sub_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('template_paket_list.html');
		$tpl->defineDynamicBlock('row');
		//$pid = $_SESSION['userdata']->pid;
		
		$judul = $this->get_var('judul');
		$deskripsi = $this->get_var('deskripsi');
		
		$tpl->assign(array(
				'VJUDUL'	=> $judul,
				'VDESKRIPSI'	=> $deskripsi,
		));
		
		if($judul!='')
			$sqlcari = " AND LOWER(title) like '%".strtolower($judul)."%' ";
		if($deskripsi!='')
			$sqlcari .= " AND LOWER(description) like '%".strtolower($deskripsi)."%' ";
		
		$add="";
		
		/*
		if($pid!=1)
			$add.=" AND a.create_id=$pid";
		*/
		
		$sql = "SELECT a.* FROM template_paket a WHERE 1=1 $sqlcari ORDER BY title";
		$p = new TeraNavbar($base);
		
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="5" align="center"><em>Data tidak ada</em></td></tr>');
		}
		
		$isitampil='';
		$i=1;
        
		while(!$rs->EOF)
		{
			$arrobt=split(':',$rs->fields['isi']);
			//print_r ($arrobt);
			$isitampil='';
            $jml=0;
			foreach ($arrobt as $k=>$v)
			{
				
				$isi=split(';',$v);
                $jml=$jml+($isi[5]*$isi[2]);
				$isitampil .='/R ';
				foreach ($isi as $kk=>$vv)
				{
					$isitampil .= $vv."&nbsp;&nbsp;&nbsp;&nbsp;";
				}
				$isitampil .='<br>';
			}
			
			$sqd = "select ('/R ' || coalesce(b.kode_brg, '') || ' ' || coalesce(b.nama_brg, '')) as isi
					from template_paket_d a, mst_barang b
					where a.kode_brg=b.kode_brg and a.tpid={$rs->fields['tpid']}";
			$rd = $base->dbQuery($sqd);
			
			$isitampil = "";
			if(!$rd->EOF)
			{				
				while(!$rd->EOF)
				{
					$isitampil .= $rd->fields['isi'].'<br>';
					$rd->moveNext();
				}
			}
			
			$tpl->assignDynamic('row',array(
				'TPID'		=> $rs->fields['tpid'],
                'VTIPE'     => ($rs->fields['tipe']=='1')?'PAKET':'RACIKAN',
				'VTITLE'	=> trim($rs->fields['title']),
				'VNAMA'	=> trim($rs->fields['name_real']),
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> $isitampil, //nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'SID'		=> MYSID,
                'VTOT'      => 'Rp '.number_format($jml,0,",","."),
				'VNO'		=> $i++,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		
		$tpl->assign(array(
			'INFO'	=> 'List Formula Obat',
			'Judul Resep'=>$base->getlang('Nama Paket'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Cari'=>$base->getlang('Cari'),
			'TEMPLATE_PAKET'=>$base->getlang('Template Paket Obat'),
			'Judul'=>$base->getlang('Nama Paket'),
			'Nilai_Normal'=>$base->getlang('Nilai Normal'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Ubah'=>$base->getlang('Edit'),
			'Tambah'=>$base->getlang('Tambah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Hapus formula'=> 'Delete Template',
            'total'=>$base->getlang('Total Harga'),
			'Rubah Data Paket'=>$base->getlang('Rubah Data Paket'),
			'Hapus Data Paket'=>$base->getlang('Hapus Data Paket'),
			'SID'		=> MYSID,			
		));
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_add($base)/*{{{*/
	{
		#$base->db->debug=true;
		$tpl = $base->_get_tpl('template_paket_add.html');
		$tpl->defineDynamicBlock('row');
		$act=$this->get_var('act');
		$obat=$this->get_var('obat');
		$tpid=$this->get_var('tpid');
		$idx=$this->get_var('idx')-1;
		$title=$this->get_var('title');
        $tipe = $this->get_var('tipe');
		$description=$this->get_var('desc');
		
		$data = $this->P;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
				
		if ($act=='viewedit')
			{
				$hdr='Edit Template Paket ';
				$sql = "select * from template_paket where tpid={$tpid}";
				$rs  = $base->dbQuery($sql);
				$isi=split(':',$rs->fields['isi']);
				$_SESSION['TEMPLATEPAKET']=$isi;
				$title=$rs->fields['title'];
				$description=$rs->fields['description'];
			}
		elseif ($act=='viewadd'){unset($_SESSION['TEMPLATEPAKET']);}
		elseif ($act=='hapusdetail')
			{	
			  $hdr='Edit Template Paket ';
			  $this->_get_dataobat($base,$data,$obat,$act);
			  unset($_SESSION['TEMPLATEPAKET'][$idx]);
			}
		elseif ($act=='adddetail')
			{
				$hdr='Tambah Template Paket ';
				$title=$this->get_var('title','');
				$description=$data['description'];
				$this->_get_dataobat($base,$data,$obat,$act);
			}
		else// ACT tambah,edit hapus formula 
		{ 
				
			$data['isi']=$this->_get_dataobat($base,$data,$obatbaru,$act);
			
			if ($act=='hapus') #hapus formula nih..
			{
				$sqli = "delete from template_paket where tpid=".$tpid;
			 }
			elseif ($data['tpid']=='') #tambah formula
			{
				$data['tpid']=$base->dbGetOne("select nextval('template_paket_tpid_seq')");
				$sql = "select * from template_paket where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$data);
			}
			elseif ($data['tpid']!='')# edit formula
			{
				$sql = "select * from template_paket where tpid={$tpid}";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getUpdateSql($rs,$data);
			}
			
				$base->kcfg['soft_error'] = true;
				$base->db->beginTrans();
				$ok = $base->dbQuery($sqli);
				if(!$ok)
				{
					
					$base->db->rollBackTrans();
					$base->kcfg['soft_error'] = false;
					die("<script language='javascript'> alert('Data Gagal diupdate');document.location='?mod=template_paket&cmd=list&".MYSID."';</script>");	
				
				}
				else
				{
					$base->db->commitTrans();
					$base->kcfg['soft_error'] = false;
					unset($_SESSION['TEMPLATEPAKET']);
					die("<script language='javascript'> alert('Data Berhasil diupdate');document.location='?mod=template_paket&cmd=list&".MYSID."';</script>");	
				}
				

				
		}
		
        $rs_tipe = $base->dbQuery("SELECT 'Paket' AS nama, 1 AS id UNION SELECT 'Racikan' AS nama, 2 AS id");
		
		$tpl->assign(array(
			'VTITLE'	     => $title,
			'VDESC'		     => $description,
			'CMD'		     => 'act&tpid='.$tpid,
			'INFO'		     => $base->getLang('info'),
			'TPID'		     => $tpid,
			'tambah_template'=> $base->getlang($hdr),
            'Kode'           => $base->getLang('Kode Paket'),
			'Keterangan'     => $base->getLang('Keterangan'),
			'Simpan'         => $base->getLang('Simpan'),
			'Batal'          => $base->getLang('Batal'),
			'SID'		     => MYSID,
			'Kode_Item'      => $base->getLang('Kode Obat'),
			'Nama_Item'      => $base->getLang('Nama Obat'),
			'Banyak'         => $base->getLang('Jumlah'),
			'Satuan'         => $base->getLang('Satuan'),
			'Aturan_Pakai'   => $base->getLang('Aturan Pakai'),
			'fungsi'         => $base->getLang('Fungsi'),
			'Tambah Obat'    => $base->getLang('Tambah Obat'),
			'Hapus'          => $base->getLang('Hapus'),
            'VTIPE'          => $rs_tipe->getMenu2('tipe',$tipe,false,false,1,'id="tipe"'),
		));
		
		//print_r($_SESSION['TEMPLATEPAKET']);
		
		if (!empty($_SESSION['TEMPLATEPAKET']))
		  {
				foreach ($_SESSION['TEMPLATEPAKET'] as $k=>$v)
				 {
					$isi=split(';',$v);
					$tpl->assignDynamic('row',array(
					'VNO'		=> $k+1,
					'VKODE'		=> $isi[0],
					'VNAMA'		=> $isi[1],
					'VBANYAK'	=> $isi[2],
					'VSATUAN'	=> $isi[3],
					'VATURAN'	=> $isi[4],
					));
					$tpl->parseConcatDynamic('row');
				 }
				 $tpl->assign('VJML',$k+1);
		  }
		else
		{$tpl->assign(array(
							'row'=>'',
							'VJML'=>'',
				));
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function _get_dataobat($base,$data,$obatbaru,$status)/*{{{*/
	{
		unset($buffarray);
		if ($status=='adddetail' || $status=='hapusdetail')
		{
			unset($_SESSION['TEMPLATEPAKET']);
			if (!empty($data['kode']))
			{
			  foreach($data['kode'] as $k=>$v)
				{
					if ($data['kode'][$k]!='')
						{
							$_SESSION['TEMPLATEPAKET'][]  .=$data['kode'][$k].';'.$data['nama'][$k].';'.$data['banyak'][$k].';'.$data['satuan'][$k].';'.$data['aturan'][$k].';'.$data['harga'][$k];
							$buffarray[]=$data['kode'][$k];	
						}
				}
			}
			if ($status=='adddetail') 
			{	
				$yangbaru=split(';',$obatbaru);
				if (!empty($buffarray[0]))
				{
				$key = strlen(array_search($yangbaru[0],$buffarray));
				}
				else
				{$key =0;}
				if ($key == 0){$_SESSION['TEMPLATEPAKET'][]=$obatbaru;}
				
			}
			return true;
		}
		
		
		if (!empty($data['kode']))
	  	   {
			  foreach($data['kode'] as $k=>$v)
				{
				if ($data['kode'][$k]!='')
					{
					$data['isi']  .=$data['kode'][$k].';'.$data['nama'][$k].';'.$data['banyak'][$k].';'.$data['satuan'][$k].';'.$data['aturan'][$k].';'.$data['harga'][$k].':';}
					}
				 $data['isi']=substr($data['isi'],0,strlen($data['isi'])-1);
				 return $data['isi'];
			}
				
				
	}/*}}}*/
	
	 function sub_formula_select_item($base)/*{{{*/
    {
	//$base->db->debug=true;
    	$tpl = $base->_get_tpl('select_resep2.html');
   	 	$tpl->defineDynamicBlock(array('row'));
		
		$keyw 	  = strtoupper($this->get_var('keyw',''));
		$keyw = trim($keyw);
		$var_temp = $this->get_var('var_temp',0);
		$formularesep=$this->get_var('formularesep',0);		
		$tpl->assign('var_textarea_2',$var_textarea_2);
		
		if($var_temp!=0)
		{
			$sql = "SELECT  a.kode_satuan,a.kode_brg, a.nama_brg,a.kode_satuan,a.min_stok,
						0 AS jml,
                        case when e.selling is null THEN a.harga_dasar ELSE e.selling END as jual
              FROM mst_barang a
                INNER JOIN mst_golongan b ON a.kode_golbrg=b.kode_golongan
                INNER JOIN mst_satuan c ON a.kode_satuan=c.kode_satuan
                INNER JOIN mst_pabrik d ON a.kode_pabrik=d.kode_pabrik
                LEFT JOIN mst_harga_perusahaan e ON a.kode_brg=e.kode_brg AND e.fgid=1 and e.hcid=0
			  WHERE a.is_aktif=true and (a.kode_brg LIKE '%%{$keyw}%%' OR lower(a.nama_brg) LIKE '%".strtolower($keyw)."%')
              AND ((b.is_log is Null) or (b.is_log = 'f')) 
              ORDER BY a.nama_brg
              ";
		}
		else
		{
		
			$sql = "SELECT  null as kode_brg, null as jml,null as kode_satuan,
											null as nama_brg ";		
					
		}
		//echo $sql;
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if(!$rs->EOF)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		else
			$tpl->assign('PREVNEXT','');
	
		
		
		if ($rs->EOF)
		  $tpl->assign('row','<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>'.$base->getLang('Item Tidak Tersedia').' !</B></td></tr>');
		
		
    
		while (!$rs->EOF)
		{
		  //---
		  $sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
		  $rs_sat = $base->dbquery($sql_sat);
		  $sats = '';
		  while (!$rs_sat->EOF)
		  {
			$sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
			$rs_sat->moveNext();
		  }
		  //---
	
		 if ($formularesep=='1') // pilih barang dari formu;a resep rawat inap
		 	{
				$nm_brg = $rs->fields['kode_brg'].';'.$rs->fields['nama_brg'].';'.'0;'.$rs->fields['kode_satuan'].';-;'.$rs->fields['jual'];
			}
		 else
		 	{$nm_brg = $rs->fields['nama_brg'];}
			$nmbrg=$rs->fields['nama_brg'];
		  $allsat = $rs->fields['allsatuan'];
		  $psat = ",'".str_replace(" ","','",trim($allsat))."'";
		  
		  if ($psat == ",''")
		  {
			$psat = ",'{$rs->fields['kode_satuan']}'";
			$allsat = $rs->fields['kode_satuan'];
		  }
		  
		  $jmlb = @floatval($rs->fields['jml']);
		  if ($jmlb == '') $jmlb = 0;
		 
		  if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
		  {
			$script="<script language=\"JavaScript\">";
			$script.="window.opener.list_cbsatuan('{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'" . ",$jmlb);";
			$script.="window.close();";
			$script.="</script>";
			die($script);
		  }
		 
		 
		  if($var_textarea_2=='')
		  	$all_brg=$nm_brg . ',';
		  else
		  	{
				$all_brg=$var_textarea_2 . '\n'.  $nm_brg . ',';
			}
			
		
		// ALL BARANG
		
		//$all_brg=$hg . $nm_brg  . ',';	
			
			  $tpl->AssignDynamic('row', array(
				'VKODE' => $rs->fields['kode_brg'],
				'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'" . ",$jmlb",
				'VITEM' =>$nm_brg,
				'VITEMNAMA'=>$nmbrg,
				'VITEM2'=>$all_brg,
				'VSAT'  => $allsat,
				'VJUM'  => $jmlb,
                
			  ));
			  
			  $tpl->parseConcatDynamic('row');
		  	  $rs->moveNext();
		}
		
		
		$tpl->assign(array(
			'keyw'		=> $base->getLang('keyw'),
			'Kode_Item'	=> $base->getLang('Kode Item'),
			'Nama_Item'	=> $base->getLang('Nama Item'),
			'Satuan'	=> $base->getLang('Satuan'),
			'Jumlah'	=> $base->getLang('Jumlah'),
			'Tutup'		=> $base->getLang('tutup'),
			'Cari'		=> $base->getLang('Cari'),
            
            'VCARI'     => $keyw,
			'TITLE'		=> 'Formularium',
			'DISPDIJAMIN'	=>  'style="display:none"',
			'formularesep'=>$formularesep,
			));
		
			
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_add_rev($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('template_paket_add_rev.html');
      
      $tpl->defineDynamicBlock('row');
      
      $tpid = $this->get_var('tpid');
      
      $from = $this->get_var('from','add');

      $tipe_racikan = $this->get_var('mtrid');
      
      $rs_tipe = $base->dbQuery("SELECT 'Paket' AS nama, 1 AS id UNION SELECT 'Racikan' AS nama, 2 AS id");
      
      $cb_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
      
      $signa  = "<select id='signa[]' name='signa[]'>";
      while(!$cb_signa->EOF)
      {
	    $signa .= "<option value='".$cb_signa->fields['scode']."'>".$cb_signa->fields['sdesc']."</option>";
		$cb_signa->movenext();
      }
		
      $signa .= "</select>";
      
      $tpl->assign(array(
            'TITLE'       => ($from=='add')?'Tambah Template Obat':'Edit Template Obat',
            'VNAMA_PAKET' => '',
            'VDESC'       => '',
            'VTIPE'       => $rs_tipe->getMenu2('tipe',$tipe,false,false,1,'id="tipe" onchange="set_jenis(this.value);"'),
            'VCB_SIGNA'   => '',//$signa,
            'VCMD'        => 'act_insert_paket_obat'
      ));
      
      if($from=='edit')
      {
        $rs = $base->dbQuery("SELECT a.*, b.*, c.nama_brg FROM template_paket a 
                              LEFT JOIN template_paket_d b ON (a.tpid=b.tpid)
                              LEFT JOIN mst_barang c ON(b.kode_brg=c.kode_brg)
                              WHERE a.tpid=".$tpid);
        
        $rs_tipe->movefirst();

        $tipe_racikan = $rs->fields['mtrid'];

        $tpl->assign(array(
            'VNAMA_PAKET' => $rs->fields['title'],
            'VDESC'       => $rs->fields['description'],
            'VTIPE'       => $rs_tipe->getMenu2('tipe',$rs->fields['tipe'],false,false,1,'id="tipe"'),
            'VCB_SIGNA'   => $signa,
            'VCMD'        => 'act_update_paket_obat',
            'TPID'        => $rs->fields['tpid']
        ));
        
		if($rs->EOF)
			$tpl->assign('row','');
		
        while(!$rs->EOF)
        {
            $tpl->AssignDynamic('row', array(
				'additem'	=> "addItem('{kode_brg}','{nama_brg}','{kode_satuan}','{jumlah}','{signa}','{signa_free}','{tpdid}');",
                  'kode_brg' => $rs->fields['kode_brg'],
                  'nama_brg' => $rs->fields['nama_brg'],
                  'kode_satuan' => $rs->fields['kode_satuan'],
                  'jumlah'      => $rs->fields['vol'],
                  'signa'       => $rs->fields['signa'],
                  'signa_free'  => '',
                  'tpdid'       => $rs->fields['tpdid'],                  
            ));
            
            $tpl->parseConcatDynamic('row');
	  	    $rs->moveNext();
        }
      }
      else
      {
        $tpl->assign('row','');
      }

		$sql_racikan = "SELECT tipe_racikan,mtrid FROM mst_tipe_racikan WHERE is_active='t' ORDER BY mtrid";
		$rr          = $base->dbquery($sql_racikan);
		$combo_rac   = $rr->getMenu2('tipe_racikan',$tipe_racikan,true,false,0,"class='textbox' id='tipe_racikan' {$disp_rac} ");

		$tpl->assign('VCOMBO_RACIKAN',$combo_rac);
      
      $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_delete_template($base) /*{{{*/
  {
    $tpid = $this->get_var('tpid');
    
    $ok = $base->dbQuery("DELETE FROM template_paket WHERE tpid=".$tpid);
    
    if($ok)
    {
        echo "<script>
            alert('Template berhasil dihapus !');
            window.location.replace('?mod=template_paket');
        </script>";
    }
    else
    {
        echo "<script>
            alert('Hapus Template GAGAL !');
            window.location.replace('?mod=template_paket');
        </script>";
    }
    
  }/*}}}*/
  
  function sub_delete_template_rev($base) /*{{{*/
  {
    $tpid = $this->get_var('tpid');
    
    $base->db->beginTrans();
    
    $ok = $base->dbQuery("DELETE FROM template_paket_d WHERE tpid=".$tpid);
    
    if($ok) $ok = $base->dbQuery("DELETE FROM template_paket WHERE tpid=".$tpid);
    
    if($ok)
    {
        $base->db->commitTrans();
        echo "<script>
            alert('Template berhasil dihapus !');
            window.location.replace('?mod=template_paket');
        </script>";
    }
    else
    {
        $base->db->rollbackTrans();
        echo "<script>
            alert('Hapus Template GAGAL !');
            window.location.replace('?mod=template_paket');
        </script>";
    }
    
  }/*}}}*/
  
  function sub_searchLim($base) /*{{{*/
  {
    $q   = $this->get_var('q');
		$ifirm_id = $this->get_var('ifirm_id');

		if($ifirm_id){
			if($ifirm_id == 1000){
				$add = " AND p_bpjs IS TRUE";
			}
		}else{
			$add = " AND (p_bpjs IS TRUE AND p_umum IS TRUE OR p_umum IS TRUE)";
		}

	$sql = "SELECT kode_brg,nama_brg, kode_satuan 
				, CASE WHEN satuan_dosis ISNULL OR satuan_dosis='' THEN kode_satuan ELSE kode_satuan || ':::' || 	satuan_dosis END AS list_satuan 
			FROM mst_barang 
			WHERE kel_brg IN (SELECT kel_brg FROM mst_kel_brg WHERE is_log IS NOT TRUE) 
				  AND is_aktif='t' AND lower(nama_brg) LIKE lower('%$q%') $add";
   
    $rs  = $base->dbQuery($sql);
	while(!$rs->EOF)
	{    
     //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
		//if ($pos!== false) {
		  $cb_list_satuan = '';
        	if ( $rs->fields['list_satuan'] )
			{
				
				$list_satuan = explode(":::",$rs->fields['list_satuan']);
				foreach($list_satuan as $k => $v ) {
					$cb_list_satuan .= "<option value=\"$v\" class=\"satuan_config\">".strtoupper($v)."</option>";
				}

			}



		  echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg'].'|'.$rs->fields['kode_satuan'].'|'.$cb_list_satuan."\n";				
   	 //}
		$rs->moveNext();
	}
    
    die();
	
  }/*}}}*/
  
  function sub_act_insert_paket_obat($base) /*{{{*/
  {
    
    #$base->db->debug =true;
    
    $nama_paket = $this->get_var('nama_paket');
    
    $description = $this->get_var('description');
    
    $tipe = $this->get_var('tipe');
    
    $kode_brg = $this->get_var('kode_brg');
    
    $nama_brg = $this->get_var('nama_brg');
    
    $kode_satuan = $this->get_var('kode_satuan');
    
    $jumlah = $this->get_var('jumlah');
    
    $signa = $this->get_var('signa');

    $tipe_racikan = $this->get_var('tipe_racikan',0);
   
    if(is_array($kode_brg))
    {
        $base->db->beginTrans();
        
        $tpid = $base->dbGetOne("select nextval('template_paket_tpid_seq')");

        if ( $tipe_racikan )
        {
        	$nama_racikan = $base->dbGetOne("SELECT tipe_racikan FROM mst_tipe_racikan WHERE mtrid = $tipe_racikan");
        	$nama_paket = $nama_racikan .' '. $nama_paket;
        }
        
        $ok = $base->dbQuery("INSERT INTO template_paket(tpid,title, description,tipe,mtrid) VALUES(".$tpid.",'".$nama_paket."','".$description."','".$tipe."',".$tipe_racikan.")");            
        
        $isi ='';
        foreach($kode_brg AS $key=>$value)
        {
            if(!$ok) break;
            
            $ok = $base->dbQuery("INSERT INTO template_paket_d(tpid, kode_brg, kode_satuan, vol, signa) VALUES(".$tpid.",'".$value."','".$kode_satuan[$key]."',".$jumlah[$key].",'".$signa[$key]."')");
            
            $isi .= $value.';'.$nama_brg[$key].';'.$jumlah[$key].';'.$kode_satuan[$key].':';
        }
        
        $isi =trim($isi,':');
        
        if($ok) $base->dbQuery("UPDATE template_paket SET isi='".$isi."' WHERE tpid=".$tpid);
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG CX");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
            
            echo "<script>
                    alert('Proses simpan berhasil');
                    window.location.replace('?mod=template_paket'); 
                 </script>";
        }
        else
        {
            $base->db->rollbackTrans();
            echo "<script>
                    alert('Proses simpan GAGAL');
                    window.location.replace('?mod=template_paket&cmd=add_rev'); 
                 </script>";
        }
    }
    
  }/*}}}*/
  
  function sub_act_update_paket_obat($base) /*{{{*/
  {
    
    #$base->db->debug =true;
    
    $nama_paket = $this->get_var('nama_paket');
    
    $description = $this->get_var('description');
    
    $tipe = $this->get_var('tipe');
    
    $kode_brg = $this->get_var('kode_brg');
    
    $nama_brg = $this->get_var('nama_brg');
    
    $kode_satuan = $this->get_var('kode_satuan');
    
    $jumlah = $this->get_var('jumlah');
    
    $signa = $this->get_var('signa');

    $tipe_racikan = $this->get_var('tipe_racikan',0);  
    
    $tpdid = $this->get_var('tpdid');
    
    $tpdid_list = implode(',',$tpdid);
    
    $tpid = $this->get_var('tpid');
   
    if(is_array($kode_brg))
    {
        $base->db->beginTrans();
        
        $ok = $base->dbQuery("UPDATE template_paket SET title='".$nama_paket."', description='".$description."',tipe='".$tipe."',mtrid=".$tipe_racikan." WHERE tpid=".$tpid);            
        
        if($ok) $base->dbQuery("DELETE FROM template_paket_d WHERE tpid=".$tpid." and tpdid NOT IN(".$tpdid_list.")");
        foreach($kode_brg AS $key=>$value)
        {
            if(!$ok) break;
            
            if($tpdid[$key]=='-1')
                $ok = $base->dbQuery("INSERT INTO template_paket_d(tpid, kode_brg, kode_satuan, vol, signa) VALUES(".$tpid.",'".$value."','".$kode_satuan[$key]."',".$jumlah[$key].",'".$signa[$key]."')");
            else
            {
                $ok = $base->dbQuery("UPDATE template_paket_d SET kode_brg='".$value."', kode_satuan='".$kode_satuan[$key]."', vol=".$jumlah[$key].", signa='".$signa[$key]."' WHERE tpdid=".$tpdid[$key]);
            }
            $isi .= $value.';'.$nama_brg[$key].';'.$jumlah[$key].';'.$kode_satuan[$key].':';
                   
        }
        
        $isi =trim($isi,':');
        
        if($ok) $base->dbQuery("UPDATE template_paket SET isi='".$isi."' WHERE tpid=".$tpid);
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG CX");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
            
            echo "<script>
                    alert('Proses simpan berhasil');
                    window.location.replace('?mod=template_paket'); 
                 </script>";
        }
        else
        {
            $base->db->rollbackTrans();
            echo "<script>
                    alert('Proses simpan GAGAL');
                    window.location.replace('?mod=template_paket&cmd=add_rev'); 
                 </script>";
        }
    }
    
  }/*}}}*/
}
?>
