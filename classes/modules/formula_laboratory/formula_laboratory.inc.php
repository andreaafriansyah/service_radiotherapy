<?php
/**
 * dadan doohon@gmail.com
 * lastupdated  2005-03-04
 * lat update 20 - september - 2007 ' Yuniar Kurniawan
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class formula_laboratory extends Modules
{
	var $tpl = "";
	var $modname = "formula_laboratory";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function formula_laboratory(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("formula: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("formula: no submenu '$submenu' function");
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
		//else return $this->sub_formula_list($base);
	}/*}}}*/
	
	
	function sub_formula_dokter_add($base)/*{{{*/
	{
		$data = $this->P;
		$data['create_id'] = $_SESSION['userdata']->pid;
		//$data['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "select * from doctor_formula where 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs,$data);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>document.location='?mod=formula_obat&formula_dokter_list&".MYSID."';</script>");
	
	
	}/*}}}*/
	
	/*function sub_formula_dokter($base){{{
	{
		$tpl = $base->_get_tpl('formula_add_form_doc.html');
		
		
		$sql="SELECT A.title,A.fobid FROM formula_obat A";
		$rs=$base->dbquery($sql);
		$get=$rs->getMenu2('fobid','',false,false,0,'class="textbox"');
		
		$tpl->assign('VFORMALIUM',$get);
		
		$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t'";
		$rs2=$base->dbquery($sql2);
		$get2=$rs2->getMenu2('pid','',false,false,0,'class="textbox"');
		
		$tpl->assign('VDOKTER',$get2);
		
		$tpl->assign(array(
			'Dokter Formalium'=>$base->getLang('Dokter Formalium'),
			'Test/Tindakan'	  =>$base->getLang('Test/Tindakan'),
			'Dokter'	      =>$base->getLang('Dokter'),
			'INFO'			  =>$base->getLang('INFO'),
			'Simpan'		  =>$base->getLang('Simpan'),
			'Batal'			  =>$base->getLang('Batal'),
			'CMD'			  =>'cmd=formula_dokter_add',
			'SID'			  => MYSID,
					));	
		
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	
	/*function sub_formula_hapus_dok_form($base){{{
	{	
		$id_doc_form = $this->Q['id_doc_form'];
		$sql = "delete from doctor_formula where id_doc_form=".$id_doc_form;
		$hapus = $base->dbQuery($sql);
		if(!$hapus)
		{
			die('Delete Failed...!');
		}
		else
		{
			die("<script language='javascript'>document.location='?mod=formula_obat&cmd=formula_dokter_list&".MYSID."';</script>");
		}
	}/*}}}*/
	
	/*function sub_formula_dokter_list($base){{{
	{
		$tpl=$base->_get_tpl('formula_dokter_list.html');
		$tpl->defineDynamicBlock('row');
		
		
		$sql="SELECT A.id_doc_form,B.title,C.name_real FROM doctor_formula A INNER JOIN formula_obat B ON A.fobid=B.fobid INNER JOIN person C ON A.pid=C.pid";
		$rs=$base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','Data Masih Kosong');
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VTITLE'	=> $rs->fields['title'],
				'VTITLE'	=> trim($rs->fields['title']),
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			
			
			$rs->MoveNext();
		}
		
		$tpl->assign(array(
			'Daftar Dokter Formalium'=>$base->getLang('Daftar Dokter Formalium'),
			'Test/Tindakan'=>$base->getLang('Test/Tindakan'),
			'Dokter'=>$base->getLang('Dokter'),
			'Fungsi'=>$base->getLang('Fungsi'),
			'Ubah'=>$base->getLang('Ubah'),
			'Hapus'=>$base->getLang('Hapus'),
			));
		
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	function sub_formula_submenu($base)/*{{{*/
    {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

	$tipe=$this->get_var('tipe','');
	
	$tpl->assign(array(
				'Tambah'	=> $base->getLang('Tambah Nilai Normal'),
				'TYPE'	=> $tipe,
	));
	
	if($tipe=='')
	{
    	$tpl->defineDynamicBlock('lst');
    	$menus = array(
			$base->getLang('Daftar Nilai Normal') => '?mod=formula_obat&cmd=formula_list&' . SID,
			$base->getLang('Tambah Nilai Normal') => '?mod=formula_obat&cmd=formula_add&' . SID,
				);
	}
	else
	{
		$tpl->defineDynamicBlock('lst');
    	$menus = array(
			$base->getLang('Daftar Nilai Normal') => '?mod=reff_lab&cmd=formula_list&tipe='.$tipe.'&' . SID,
			$base->getLang('Tambah Nilai Normal') => '?mod=reff_lab&cmd=formula_add&tipe='.$tipe.'&' . SID,
				);
	
	
	}
		
    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/
	
	function sub_formula_add($base)
	{
		$tpl = $base->_get_tpl('formula_laboratory_add.html');
		$tipe=$this->get_var('tipe','');
				
		if($_SESSION['userdata']->is_admin=='t')
		{
			$tpl->assign('none','');
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t'  ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$get2=$rs2->getMenu2('doc_id','',false,false,0,'class="textbox"');
			
			$tpl->assign(array(
				'VDOKTER'=>$get2,
				'temp'=>''
					));
		}
		else
		{
			$doc_id=$_SESSION['userdata']->pid;
			$tpl->assign(array(
				'none'	=>'none',
				'temp'  =>'<input type="hidden" name="doc_id" value="'.$doc_id.'" />',
			));
		
		}
        
        /*
        $sql_lp = "SELECT  a.lpname,a.lpid
                   FROM laboratory_param a
                   ORDER BY a.lpname ";
                   */
        //edit icep, parameter lab yg muncul harusnya yg tipe text ajah, tipe_hasil=2
        $sql_lp = "SELECT  a.lpname,a.lpid
                   FROM laboratory_param a WHERE a.tipe_hasil = 2
                   ORDER BY a.lpname ";
        $rs_lp = $base->dbquery($sql_lp);
        
        $tpl->assign("CBLABPRM", $rs_lp->getMenu2('lpid','',false,false,0,'class="textbox"'));
		
		$judul = $base->getLang('Template Formularium Obat');
		if($tipe=='lab') $judul = $base->getLang('Template Laboratorium');
		if($tipe=='rad') $judul = $base->getLang('Template Radiologi');			
		
		$tpl->assign(array(
			'TYPE'=>$tipe,
			'tipe'=>$tipe,
			'INFO'	=> 'Tambah Formula',
			'CMD'	=> 'cmd=formula_add_act',
			'SID'	=> MYSID,
			'VTITLE'	=> '',
			'VDESC'		=> '',
			'VISI'		=> '',
			'INFO'		=>$base->getLang('info'),
			'Formularium_Obat'=> $judul,
			'Test/Tindakan'=>$base->getLang('Test/Tindakan'),
			'Nilai_Normal'=>$base->getLang('Nilai Normal'),
			'Deskripsi'=>$base->getLang('Deskripsi'),
			'Simpan'=>$base->getLang('Simpan'),
			'Batal'=>$base->getLang('Batal'),
			'Dokter'=>$base->getLang('Dokter'),
		));
		
		
		$this->tpl = $tpl;
	}
	
	function sub_formula_add_act($base)
	{
		$data = $this->P;
				
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
		
		$tipe=$this->get_var('tipe','');
		
		if($tipe=='lab')
		{
			$mod = 'reff_laboratory&cmd=formula_list';
			$data['is_lab']='t';
		}
		if($tipe=='rad')
		{
			$mod = 'reff_laboratory&cmd=formula_list';
			$data['is_rad']='t';
		}
		
		$sql = "select * from formula_obat where 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs,$data);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		
		if($tipe!='')
			die("<script language='javascript'>document.location='?mod=".$mod."&tipe=".$tipe."&".MYSID."';</script>");
		else
			die("<script language='javascript'>document.location='?mod=reff_laboratory&cmd=formula_list&".MYSID."';</script>");
	}
	
	function sub_formula_list($base)
	{
		$tpl = $base->_get_tpl('formula_laboratory_list.html');
		$tipe= $this->get_var('tipe','');
		$tpl->defineDynamicBlock('row');
		
		$cari=$this->get_var('cari','');
		
		$tipe=$this->get_var('tipe','');
		
		$tpl->assign(array(
					'Tambah'	=> $base->getLang('Tambah Nilai Normal'),
					'Cari Template'=> $base->getLang('Cari Judul Template'),
					'VCARI'   => $cari,
					'Simpan'	=> $base->getLang('Cari'),
					'TYPE'	=> $tipe,
					'SID'	=> MYSID,
		));
		
		/*** cut by yadhilho!
		$add_sql="";
		if($_SESSION['userdata']->is_admin!='t')
		{
			$doc_id=$_SESSION['userdata']->pid;
			if($tipe=='')
				$add_sql.=" AND doc_id=$doc_id AND is_rad='t'";
			else
				$add_sql.=" AND doc_id=$doc_id AND is_lab='t'";
		}
		else
		{
			if($tipe=='')
				$add_sql.=" AND is_rad='t'";
			else
				$add_sql.= " AND is_lab='t'";			
		}
		****/
	
		if($cari!='')
		{
			$sql_cari = " AND lower(b.lpname) like '%".strtolower($cari)."%' ";
		}
		
		$judul = $base->getLang('Template Formularium Obat');
		if($tipe=='lab') $judul = $base->getLang('Template Laboratorium');
		if($tipe=='rad') $judul = $base->getLang('Template Radiologi');
		
		$add_sql="";
		if($tipe=='rad')
			$add_sql.=" AND is_rad='t'";
		if($tipe=='lab')
			$add_sql.= " AND is_lab='t'";			
		
		//$base->db->debug = true;
		$sql = "select * 
                from 
                    formula_obat a 
                        LEFT JOIN laboratory_param b
                        ON (a.lpid=b.lpid)
                WHERE 
                    true 
                    AND (b.is_header=false or b.is_header is NULL)
                    $add_sql $sql_cari 
                order by title";
			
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
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'FOBID'		=> $rs->fields['fobid'],
				'VMOD'		=> (empty($tipe))?'formula_obat':'reff_laboratory',
				'VTITLE'	=> trim($rs->fields['lpname']),
				'VTIPE'		=> (empty($tipe))?'':$tipe,
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'DOC_ID'	=> $rs->fields['doc_id'],
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign(array(
			'INFO'	=> 'List Formula Obat',
			'Nilai_Normal_Radiologi'=>$judul,
			'Test/Tindakan'=>$base->getlang('Test/Tindakan'),
			'Nilai_Normal'=>$base->getlang('Nilai Normal'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Ubah'=>$base->getlang('Ubah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Hapus formula'=> 'Delete Formula',
		));
		$this->tpl = $tpl;
	}
	function sub_formula_ubah($base)
	{
		$tpl = $base->_get_tpl('formula_laboratory_add.html');
		$fobid = $this->get_var('fobid');
		$doc_id=$this->get_var('doc_id');
		$tipe=$this->get_var('tipe');
		
		if($_SESSION['userdata']->is_admin=='t')
		{
			$tpl->assign('none','');
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t'  ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$get2=$rs2->getMenu2('doc_id',$doc_id,false,false,0,'class="textbox"');
			
			$tpl->assign(array(
				'VDOKTER'=>$get2,
				'temp'=>''
					));
		}
		else
		{
			$doc_id=$_SESSION['userdata']->pid;
			$tpl->assign(array(
				'none'	=>'none',
				'temp'  =>'<input type="hidden" name="doc_id" value="'.$doc_id.'" />',
			));
		
		}
        
        $sql_lp = "SELECT  a.lpname,a.lpid
                   FROM laboratory_param a
                   ORDER BY a.lpname ";
        $rs_lp = $base->dbquery($sql_lp);
        
		
		
		$judul = $base->getLang('Template Formularium Obat');
		if($tipe=='lab') $judul = $base->getLang('Template Laboratorium');
		if($tipe=='rad') $judul = $base->getLang('Template Radiologi');
				
		$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t' ORDER BY A.name_real";
		$rs2=$base->dbquery($sql2);
		$get2=$rs2->getMenu2('doc_id',$doc_id,false,false,0,'class="textbox"');
		
		$tpl->assign('VDOKTER',$get2);
		
		
		$sql = "select * 
                from formula_obat a
                    LEFT JOIN laboratory_param b
                        ON (a.lpid=b.lpid) 
                where a.fobid={$fobid}";
		$rs  = $base->dbQuery($sql);
		$tpl->assign(array(
			'tipe'=>$tipe,
			'VTITLE'	=> $rs->fields['title'],
			'VDESC'		=> $rs->fields['description'],
			'VISI'		=> $rs->fields['isi'],
			'CMD'		=> 'cmd=formula_ubah_act&fobid='.$fobid,
			'INFO'		=>$base->getLang('info'),
			'Formularium_Obat'=> $judul,
			'Test/Tindakan'=>$base->getLang('Test/Tindakan'),
			'Nilai_Normal'=>$base->getLang('Nilai Normal'),
			'Deskripsi'=>$base->getLang('Deskripsi'),
			'Simpan'=>$base->getLang('Simpan'),
			'Dokter'=>$base->getLang('Dokter'),
			'Batal'=>$base->getLang('Batal'),
			'TYPE'=>$tipe,
			'SID'		=> MYSID,
            'CBLABPRM' =>$rs_lp->getMenu2('lpid',$rs->fields['lpid'],false,false,0,'class="textbox"')
		));
		$this->tpl = $tpl;
	}
	
	function sub_formula_ubah_act($base)
	{
		$fobid = $this->get_var('fobid');
		$tipe=$this->get_var('tipe');
		
		$this->P['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "select * from formula_obat where fobid=".$fobid;
		
		$rs  = $base->dbQuery($sql);
		$sqlu = $base->db->getUpdateSql($rs,$this->P);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqlu);
		
		if(!$ok)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;
		
		if($tipe=='lab')
			$mod = 'reff_laboratory&cmd=formula_list';
		if($tipe=='rad')
			$mod = 'reff_laboratory&cmd=formula_list';
		
		if($tipe!='')
			die("<script language='javascript'>document.location='?mod=".$mod."&tipe=".$tipe."&".MYSID."';</script>");
		else
			die("<script language='javascript'>document.location='?mod=reff_laboratory&cmd=formula_list&".MYSID."';</script>");
		
	}
	
	function sub_formula_hapus($base)
	{	
		$fobid = $this->Q['fobid'];
		$tipe = $this->get_var('tipe');
		
		$sql = "delete from formula_obat where fobid=".$fobid;
		$hapus = $base->dbQuery($sql);
		
		if($tipe=='lab')
			$mod = 'reff_laboratory&cmd=formula_list';
		if($tipe=='rad')
			$mod = 'reff_laboratory&cmd=formula_list';
		
		if(!$hapus)
			die('Delete Failed...!');
		else
		{
			if($tipe!='')
				die("<script language='javascript'>document.location='?mod=".$mod."&tipe=".$tipe."&".MYSID."';</script>");
			else
				die("<script language='javascript'>document.location='?mod=reff_laboratory&cmd=formula_list&".MYSID."';</script>");
		}
	}


    function sub_formula_select_item($base)/*{{{*/
    {
	//$base->db->debug=true;
    	$tpl = $base->_get_tpl('select_resep2.html');
   	 	$tpl->defineDynamicBlock(array('row'));
		
		$keyw 	  = strtoupper($this->get_var('keyw',''));
		$keyw = trim($keyw);
		$var_temp = $this->get_var('var_temp',0);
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
			$sql = "SELECT  a.kode_brg,sum(a.jumlah) AS jml,C.kode_satuan,
							b.nama_brg FROM stok_gudang_kecil a INNER JOIN mst_barang b
					ON a.kode_brg=b.kode_brg INNER JOIN barang_satuan C
                    ON C.kode_brg=b.kode_brg
                    WHERE  date(now())<= a.exp_date
					 	  and (a.kode_brg LIKE '%%{$keyw}%%' OR b.nama_brg LIKE '%%{$keyw}%%')
							and a.isold='f'
					group by a.kode_brg,C.kode_satuan,b.nama_brg ";	
		}
		else
		{
			$sql = "SELECT  a.kode_brg,sum(a.jumlah) AS jml,C.kode_satuan,
							b.nama_brg FROM stok_gudang_kecil a INNER JOIN mst_barang b
					ON a.kode_brg=b.kode_brg INNER JOIN barang_satuan C
                    ON C.kode_brg=b.kode_brg
                    WHERE 1=2  group by a.kode_brg,C.kode_satuan,b.nama_brg ";		
					
		}
		
		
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
	
		  $nm_brg = $rs->fields['nama_brg'];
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
				'VITEM2'=>$all_brg,
				'VSAT'  => $allsat,
				'VJUM'  => $jmlb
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
			));
		
			
    $this->tpl = $tpl;
  }/*}}}*/



	function sub_formula_select($base)
	{
		$tpl = $base->_get_tpl('formula_select.html');
		$tpl->defineDynamicBlock('row');
		$locid=$this->get_var('locid');
		$reply=$this->get_var('reply');
		$lpid=$this->get_var('lpid');
		$vjudul=$this->get_var('judul');
		$roid = $this->get_var('roid',0);
		//$base->db->debug = true;
		
		if($roid==0)
			$roid2=$locid;
		else
			$roid2=$roid;
		
		//jika lab cari yang sesuai dengan lpidnya
		if($lpid!='')
		{
			$sql_lpid = " and lpid = ".$lpid." ";
		}
			
		$sql_rad = $sql_lab = '';	
		
		if($_SESSION['userdata']->pid != 1)
			$doc_id=$this->get_var('doc_id',$_SESSION['userdata']->pid);
		else
			$doc_id=$this->get_var('doc_id',0);
		
		if ($doc_id != 0)
		{
			//cek empid dari table emp berdasarkan doc_id-nya
			$sql_temp = "SELECT empid FROM emp WHERE pid = '$doc_id'";
			$rs_temp = $base->dbQuery($sql_temp);
			$empid = $rs_temp->fields['empid']; 
			if ($empid != '')
			{
				//cek apakah dokter ini dari gizi
				$sql_temp = "SELECT count(ddid) as jml FROM doctor_dept WHERE empid = $empid AND did = 61";
				$rs_temp = $base->dbQuery($sql_temp);
				if ( $rs_temp->fields['jml'] > 0)
				{
					$info = $base->getLang('List Diagnosa Template');
					$judul = $base->getLang('Diagnosa Template');
				}						
				else
				{
					$info = $base->getLang('List Nilai Normal Template');
					$judul = $base->getLang('Nilai Normal Template');
				}
				
				//cek apakah dokter di radiologi? (radiologi/did = 16)
				$sql_temp = "SELECT count(ddid) as jml FROM doctor_dept WHERE empid = $empid AND did = 16";
				$rs_temp = $base->dbQuery($sql_temp);
				if ( $rs_temp->fields['jml'] > 0)
				{
					$sql_rad = " is_rad='t'";
				}			
				
				//cek lagi apakah dokter berada di laboratori ( radiologi/did = 15)
				$sql_temp = "SELECT count(ddid) as jml FROM doctor_dept WHERE empid = $empid AND did = 15";
				$rs_temp = $base->dbQuery($sql_temp);
				if ( $rs_temp->fields['jml'] > 0)
				{
					$sql_lab = " is_lab='t'";
				}			
			}			
		}		
		
		var_dump($info);
//		$sql_add=' 2 = 2';
		if($sql_rad!='' && $sql_lab!='')
			$sql_add=" $sql_rad  OR  $sql_lab ";
		elseif($sql_rad!='' && $sql_lab=='')
			$sql_add= $sql_rad;
		elseif($sql_rad=='' && $sql_lab!='')
			$sql_add= $sql_lab;
		elseif($sql_rad=='' && $sql_lab=='')
			$sql_add= " is_rad='f' AND is_lab='f' AND doc_id=$doc_id ";
		
		if($vjudul!='')
			$sql_cari = " AND lower(title) like '%".$vjudul."%' ";
					
		$sql = "select * from formula_obat WHERE 1 = 1 AND ( $sql_add ) $sql_cari $sql_lpid order by title";
		//echo ($sql);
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
			$tpl->assign('row' , '<tr><td colspan="5" align="center"><em>'.$base->getLang('Data tidak ada').'</em></td></tr>');
		}
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'FOBID'		=> $rs->fields['fobid'],
				'VROID'		=> ($reply!='t')?$roid2:0,
				'VTITLE'	=> $rs->fields['title'],
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> nl2br(str_replace(" ","&nbsp;",$rs->fields['isi'])),
				'VISI_PILIH'	=> $rs->fields['isi'],
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
				
		$tpl->assign(array(
			'INFO'	=> $info,
			'Isi'	=>$base->getLang('Isi'),
			'Deskripsi'	=>$base->getLang('Deskripsi'),
			'Fungsi'	=>$base->getLang('Fungsi'),
			'Pilih'		=>$base->getLang('Pilih'),
			'Tutup'		=>$base->getLang('Tutup'),
			'Formularium Obat'=>$judul,
			'Cari Template'=>$base->getLang('Cari Template'),
			'Cari'=>$base->getLang('Cari'),
			'VROID'		=> $roid,
			'VDOCID'		=> $doc_id,
			'VJUDUL'		=> $vjudul,
		));		
		$this->tpl = $tpl;
	} /*}}}*/
}
?>
