<?php

class farmasi_template extends Farmasi
{

	function sub_controller($base)/*{{{*/
		  {
			$submenu = $this->get_var('cmd');
			if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
			{
			  $func = "sub_$submenu";
			  $this->$func($base);
			}
			else return $this->sub_formula_list_resep_ip($base);
		  }/*}}}*/
	
	function sub_formula_list_resep_ip($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('formula_list_resep_ip.html');
		$tpl->defineDynamicBlock('row');
		$pid = $_SESSION['userdata']->pid;
		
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
		
		if($pid!=1)
			$add.=" AND a.create_id=$pid";
		
		$sql = "SELECT a.* FROM formula_obat a WHERE (is_farmasi='t') $sqlcari ORDER BY title";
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
			$tpl->assignDynamic('row',array(
				'FOBID'		=> $rs->fields['fobid'],
				'VTITLE'	=> trim($rs->fields['title']),
				'VNAMA'	=> trim($rs->fields['name_real']),
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> $isitampil, //nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'DOC_ID'	=> $rs->fields['doc_id'],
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
			'TEMPLATE_RESEP'=>$base->getlang('Template Paket Obat'),
			'Judul'=>$base->getlang('Nama Paket'),
			'Nilai_Normal'=>$base->getlang('Nilai Normal'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Ubah'=>$base->getlang('Edit'),
			'Tambah'=>$base->getlang('Tambah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Hapus formula'=> 'Delete Template',
            'total'=>$base->getlang('Total Harga'),
			'SID'		=> MYSID,
			'Nama Dokter'=>$base->getlang('Nama Dokter'),
		));
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_formula_resep_ip_act($base)/*{{{*/
	{
		#$base->db->debug=true;
		$tpl = $base->_get_tpl('add_resep_template_ip.html');
		$tpl->defineDynamicBlock('row');
		$pid=$_SESSION['userdata']->pid;
		$act=$this->get_var('act');
		$obat=$this->get_var('obat');
		$kondisi=$base->dbGetOne("SELECT is_doctor FROM person WHERE pid='$pid'");
		$fobid=$this->get_var('fobid');
		$doc_id=$this->get_var('doc_id');
		$idx=$this->get_var('idx')-1;
		$title=$this->get_var('title');
		$description=$this->get_var('desc');
		
		$data = $this->P;
		$data['is_farmasi']='t';
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
        $data['total']      =$this->get_var('totharga');
		
		if($kondisi=='f')
		{	
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t' ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$get2=$rs2->getMenu2('doc_id',$doc_id,false,false,0,'class="textbox"');
			$tpl->assign('VDOK',$get2);
		}
		else
		{
			$tpl->assign(array(
				'none'=>'none',
				'doc_id'=>$pid,
				));		
		}		
		
		if ($act=='viewedit')
			{
				$hdr='Edit Template Resep Rawat Inap ';
				$sql = "select * from formula_obat where fobid={$fobid}";
				$rs  = $base->dbQuery($sql);
				$isi=split(':',$rs->fields['isi']);
				$_SESSION['FORMULARESEP']=$isi;
				$title=$rs->fields['title'];
				$description=$rs->fields['description'];
			}
		elseif ($act=='viewadd'){unset($_SESSION['FORMULARESEP']);}
		elseif ($act=='hapusdetail')
			{	
			  $hdr='Edit Template Resep Rawat Inap ';
			  $this->_get_dataobat($base,$data,$obat,$act);
			  unset($_SESSION['FORMULARESEP'][$idx]);
			}
		elseif ($act=='adddetail')
			{
				$hdr='Tambah Template Resep Rawat Inap ';
				$title=$this->get_var('title','');
				$description=$data['description'];
				$this->_get_dataobat($base,$data,$obat,$act);
			}
		else// ACT tambah,edit hapus formula 
		{ 
				
			$data['isi']=$this->_get_dataobat($base,$data,$obatbaru,$act);
			
			if ($act=='hapus') #hapus formula nih..
			{
				$sqli = "delete from formula_obat where fobid=".$fobid;
			 }
			elseif ($data['fobid']=='') #tambah formula
			{
				$data['fobid']=$base->dbGetOne("select nextval('formula_obat_fobid_seq')");
				$sql = "select * from formula_obat where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$data);
			}
			elseif ($data['fobid']!='')# edit formula
			{
				$sql = "select * from formula_obat where fobid={$fobid}";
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
						die("<script language='javascript'> alert('Data Gagal diupdate');document.location='?mod=formula_resep&cmd=formula_list_resep_ip&".MYSID."';</script>");	
					
					}
				else
				{
					$base->db->commitTrans();
					$base->kcfg['soft_error'] = false;
					unset($_SESSION['FORMULARESEP']);
					die("<script language='javascript'> alert('Data Berhasil diupdate');document.location='?mod=formula_resep&cmd=formula_list_resep_ip&".MYSID."';</script>");	
				}
				

				
		}
			
		
		$tpl->assign(array(
			'VTITLE'	=> $title,
			'VDESC'		=> $description,
			'CMD'		=> 'formula_ubah_act&fobid='.$fobid,
			'INFO'		=>$base->getLang('info'),
			'FOBID'		=>$fobid,
			'tambah_template'=>$base->getlang($hdr),
            'Kode'=>$base->getLang('Nama Paket'),
			'Keterangan'=>$base->getLang('Keterangan'),
			'Simpan'=>$base->getLang('Simpan'),
			'Dokter'=>$base->getLang('Dokter'),
			'Batal'=>$base->getLang('Batal'),
			'SID'		=> MYSID,
			'Kode_Item'=>$base->getLang('Kode Obat'),
			'Nama_Item'=>$base->getLang('Nama Obat'),
			'Banyak'=>$base->getLang('Jumlah'),
			'Satuan'=>$base->getLang('Satuan'),
			'Aturan_Pakai'=>$base->getLang('Aturan Pakai'),
			'fungsi'=>$base->getLang('Fungsi'),
			'Tambah Obat'=>$base->getLang('Tambah Obat'),
			'Hapus'=>$base->getLang('Hapus'),
            'harga'		=> $base->getLang('Harga'),
            'subharga'	=> $base->getLang('Sub Total'),
			'doc_id'=>$doc_id,
		));
		
		//print_r($_SESSION['FORMULARESEP']);
		
		if (!empty($_SESSION['FORMULARESEP']))
		  {
		      $subtot=0;
				foreach ($_SESSION['FORMULARESEP'] as $k=>$v)
				 {
					$isi=split(';',$v);
					$tpl->assignDynamic('row',array(
					'VNO'		=> $k+1,
					'VKODE'		=> $isi[0],
					'VNAMA'		=> $isi[1],
					'VBANYAK'	=> $isi[2],
					'VSATUAN'	=> $isi[3],
					'VATURAN'	=> $isi[4],
                    'VHARGA'	=> $isi[5],
                    'VSUBHARGA'	=> $isi[2]*$isi[5],
                    
					));
                    $subtot = $subtot + ($isi[2]*$isi[5]);
					$tpl->parseConcatDynamic('row');
				 }
				 $tpl->assign(array(
                 'VJML'=>$k+1,
                 'VSUBTOT'=>$subtot,
                 ));
                 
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
			unset($_SESSION['FORMULARESEP']);
			if (!empty($data['kode']))
			{
			  foreach($data['kode'] as $k=>$v)
				{
					if ($data['kode'][$k]!='')
						{
							$_SESSION['FORMULARESEP'][]  .=$data['kode'][$k].';'.$data['nama'][$k].';'.$data['banyak'][$k].';'.$data['satuan'][$k].';'.$data['aturan'][$k].';'.$data['harga'][$k];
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
				if ($key == 0){$_SESSION['FORMULARESEP'][]=$obatbaru;}
				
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
		//die($formularesep);
		#$var_textarea_2=str_replace(',',',',$this->get_var('var_textarea_2'));
		#$var_textarea_2=$this->get_var('var_textarea_2');
		//echo($var_textarea_2);
		
		//$var_textarea_2=$this->get_var('var_textarea_2');
/*		
		$arr_string=array();
		
		if($var_textarea_2!='')
		{
			$arr_string=explode(",",$var_textarea_2);
			$arr_string2=array();
		
			while(list($key,$val)=each($arr_string))
			{
				$arr_string2[$key]=$val . '\n';
				//print '<font color=red>' . $arr_string2[$key] . '</font>';
			}
			
				$hg=implode('',$arr_string2);
		}
		//else
		//	$hg='';
		
	*/	
		
		//hg=str_replace(',',' \n ',$hg);
		
		//print '<br><br>HG : ' . $hg;		
		//$var_textarea_2=$this->get_var('var_textarea_2','');					
		
		//$yuni_string="YUNIAR,TESTING";
		//$hsil_string=str_replace(",","-",$yuni_string);
		
		//print '<font color=red>' . $hsil_string . '</font>';
		
		$tpl->assign('var_textarea_2',$var_textarea_2);
		//$tpl->assign('var_textarea_2',$hg);
		
		//print '<font color=blue>Hasil</font> : ' . $hg . '<br>';		
		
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
		
			/*$sql = "SELECT  a.kode_brg,sum(a.jumlah) AS jml,C.kode_satuan,
											b.nama_brg 
							FROM stok_gudang_kecil a 
										INNER JOIN mst_barang b ON a.kode_brg=b.kode_brg 
										INNER JOIN barang_satuan C ON C.kode_brg=b.kode_brg
              WHERE  date(now())<= a.exp_date
										and (a.kode_brg LIKE '%%{$keyw}%%' OR b.nama_brg LIKE '%%{$keyw}%%')
										and a.isold='f'
							group by a.kode_brg,C.kode_satuan,b.nama_brg ";	*/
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
}
?>