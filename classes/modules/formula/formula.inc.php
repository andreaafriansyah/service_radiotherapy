<?php
/**
 * dadan doohon@gmail.com
 * lastupdated  2005-03-04
 * lat update 20 - september - 2007 ' Yuniar Kurniawan
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class formula extends Modules
{
	var $tpl = "";
	var $modname = "Formula";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function formula(&$base,$submenu="")/*{{{*/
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
		else return $this->sub_formula_list($base);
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

	function sub_formula_add ($base)
	{
		$tpl = $base->_get_tpl('formula_add.html');

		$tpl->defineDynamicBlock('row');
		$tipe = $this->get_var('tipe', '');
		$is_perawat = $base->dbGetOne("SELECT is_nurse FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		/*
		if ($_SESSION['userdata']->is_admin == 't' || $is_perawat == 't')
		{
			$tpl->assign('none', '');
			$sql2 = "SELECT get_name(a.pid) nama, a.pid
					FROM list_dokter a
					LEFT JOIN doctor_dept b ON b.empid = a.empid
					WHERE b.did = 16";
			$rs2 = $base->dbQuery($sql2);
			$get2 = $rs2->GetMenu2('doc_id', $doc_id, false, false, 0, 'class="textbox" id="doc_id"');

			$tpl->assign(array(
				'VDOKTER'	=> $get2,
				'temp'		=> ''
			));
		}
		else
		{
			$doc_id = $_SESSION['userdata']->pid;

			$tpl->assign(array(
				'none'	=> 'none',
				'temp'	=> '<input type="hidden" name="doc_id" value="'.$doc_id.'" />',
			));
		}
		*/

		if($tipe == 'rad') $addSqltipe = ' AND b.did = 16';
		if($tipe == 'rdt') $addSqltipe = ' AND (b.did = 189 OR b.did = 16)';
		if($this->S['userdata']->is_admin != 't'){
			$addSqltipe .= " AND a.pid = ".$this->S['userdata']->pid;
		}

		$tpl->assign('none', '');
                        $sql2 = "SELECT c.name_real as nama, a.pid
					FROM list_dokter a
					JOIN person c ON (a.pid = c.pid)
					LEFT JOIN doctor_dept b ON b.empid = a.empid
				WHERE c.is_doctor='t' ".$addSqltipe." 
				GROUP BY c.name_real, a.pid
				ORDER BY c.name_real";
                        $rs2 = $base->dbQuery($sql2);
                        $get2 = $rs2->GetMenu2('doc_id', $this->S['userdata']->pid, false, false, 0, 'class="textbox" id="doc_id"');

                        $tpl->assign(array(
                                'VDOKTER'       => $get2,
                                'temp'          => ''
                        ));

		$judul = $base->getLang('Template Formularium Obat');
		if ($tipe == 'lab') $judul = $base->getLang('Template Laboratorium');
		if ($tipe == 'rad') $judul = $base->getLang('Template Radiologi');
		if($tipe == 'rdt') $judul = $base->getLang('Template Radioterapi');
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		if ($tipe == 'cathlab') $judul = $base->getLang('Template Ekspertise Cathlab');
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
		if ($tipe == '') $judul = $base->getLang('Template Resep Manual');

		if ($tipe == 'cathlab') {
                        $vmod = 'doctor_template';
                } else if (empty($tipe)) {
                        $vmod = 'formula_resep_manual';
                } else {
                        $vmod = 'formula_obat';
                }

		$tpl->assign(array(
			'row'				=> '',
			'TYPE'				=> $tipe,
			'tipe'				=> $tipe,
			'INFO'				=> 'Tambah Formula',
			'CMD'				=> 'cmd=formula_add_act',
			'SID'				=> MYSID,
			'VTITLE'			=> '',
			'VDESC'				=> '',
			'VISI'				=> '',
			'INFO'				=> $base->getLang('info'),
			'Formularium_Obat'	=> $judul,
			'Test/Tindakan'		=> $base->getLang('Nama Templates'),
			'Nilai_Normal'		=> ($tipe) == ''? 'Resep Manual' : $base->getLang('Nilai Normal'),
			'VDISDESC'		=> ($tipe) == ''? 'none' : '',
			'Deskripsi'			=> $base->getLang('Deskripsi'),
			'Simpan'			=> $base->getLang('Simpan'),
			'Batal'				=> $base->getLang('Batal'),
			'Dokter'			=> $base->getLang('Dokter'),
			'VRAD'				=> $tipe == 'rad' || $tipe == 'rdt' ? '' : 'style="display: none;"',
			'VMOD'          => $vmod,
		));

		$this->tpl = $tpl;
	}

	function sub_formula_add_act($base)
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();

		$tipe = $this->get_var('tipe', '');
		$userid = $_SESSION['userdata']->pid;

		$data = $this->P;
		$data['create_id'] = $userid;
		$data['modify_id'] = $userid;

		if ($tipe == 'lab')
		{
			$mod = 'reff_lab&formula_list';
			$data['is_lab'] = 't';
		}

		if ($tipe == 'rad')
		{
			$mod = 'formula_obat';
			$data['is_rad'] = 't';
		}
		if ($tipe == 'rdt')
		{
			$mod = 'formula_obat';
			$data['is_rdt'] = 't';
		}

		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		if ($tipe == 'cathlab')
		{
			$mod = 'doctor_template';
			$data['is_cathlab'] = 't';
		}
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

		if ($tipe == '')
		{
			$mod = 'formula_resep_manual';
                        $data['is_farmasi'] = 't';
		}

		$sql = "SELECT * FROM formula_obat WHERE 1 = 2";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->GetInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqli);

		if ($ok && $tipe == 'rad')
		{
			$arr_rsid = $this->get_var('rsid');

			foreach ($arr_rsid as $k => $rsid)
			{
				$sql = "INSERT INTO formula_obat_d (fobid, rsid, create_id, modify_id)
						VALUES (CURRVAL('formula_obat_fobid_seq'), $rsid, $userid, $userid)";
				$ok = $base->dbQuery($sql);
			}
		}
		if($ok && $tipe == 'rdt')
		{
			$arr_rsid = $this->get_var('rsid');

			foreach ($arr_rsid as $k => $rsid)
			{
				$sql = "INSERT INTO formula_obat_d (fobid, rtsid, create_id, modify_id)
						VALUES (CURRVAL('formula_obat_fobid_seq'), $rsid, $userid, $userid)";
				$ok = $base->dbQuery($sql);
			}
		}

		if ($base->db->debug)
		{
			$base->db->RollbackTrans();
			die('DEBUG MODE');
		}

		if (!$ok) $base->db->RollbackTrans();
		else $base->db->CommitTrans();

		$base->kcfg['soft_error'] = false;

		if ($tipe != '') $url = $mod."&tipe=".$tipe;
		else $url = "formula_resep_manual";

		die("<script language='javascript'>document.location='?mod=".$url."&".MYSID."';</script>");
	}

	function sub_formula_list($base)
	{
		//if($this->S['userdata']->pid==1)$base->db->debug=true;
		$tpl = $base->_get_tpl('formula_list.html');
		$tipe= $this->get_var('tipe','');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row_jenis');

		$cari=$this->get_var('cari','');

		$tipe=$this->get_var('tipe','');

		if($tipe == 'rdt')
		{
			$sql_jenis = "SELECT jenis_periksa, rtsid as rsid from radio_therapy_setup where is_active = 't'";
			$rj = $base->dbQuery($sql_jenis);
		} else {
			$sql_jenis = "SELECT jenis_periksa, rsid from radiologi_setup where is_active = 't'";
			$rj = $base->dbQuery($sql_jenis);
		}

		$combo_jenis = $rj->getMenu2('jenis_rsid',$this->get_var('jenis_rsid'),true,false,0,' class="textboxt"');

		$tpl->assign(array(
		'Tambah'	   => ($tipe == '') ? $base->getLang('Tambah Resep Manual') : $base->getLang('Tambah Nilai Normal'),
		'Cari Template'=> $base->getLang('Cari Judul Template'),
		'VCARI'        => $cari,
		'Simpan'	   => $base->getLang('Cari'),
		'TYPE'	       => $tipe,
		'COMBO_JENIS'  => $combo_jenis,
		'SID'	       => MYSID,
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
			$sql_cari = " AND lower(title) like LOWER('%".$cari."%') ";
		}

		$judul = $base->getLang('Template Resep Manual');
		if($tipe=='lab') $judul = $base->getLang('Template Laboratorium');
		if($tipe=='rad') $judul = $base->getLang('Template Radiologi');
		if($tipe=='rdt') $judul = $base->getLang('Template Radioterapi');
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		if($tipe=='cathlab') $judul = $base->getLang('Template Ekspertise Cathlab');
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
		if($this->get_var('jenis_rsid') != '')
    	{
			if($tipe=='rdt')
				$add_jenis = " AND (SELECT count(b.rtsid) from formula_obat_d b where b.fobid=a.fobid and b.rtsid=".$this->get_var('jenis_rsid').") > 0";
			else
				$add_jenis = " AND (SELECT count(b.rsid) from formula_obat_d b where b.fobid=a.fobid and b.rsid=".$this->get_var('jenis_rsid').") > 0";
			
		}

		$add_sql="";
		if($tipe=='rad')
			$add_sql.=" AND a.is_rad='t'";
		if($tipe=='lab')
			$add_sql.= " AND a.is_lab='t'";
		if($tipe=='rdt')
			$add_sql.= " AND a.is_rdt='t'";
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		if($tipe=='cathlab')
			$add_sql.= " AND a.is_cathlab='t'";
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
		if($tipe==''){
			$add_sql.= " AND a.is_farmasi='t'";
			$add_sql.= ($this->S['userdata']->is_admin == 't') ? '' : " AND a.doc_id = ".$this->S['userdata']->pid;
		}

		// $base->db->debug = true;
		$sql = "select a.* from formula_obat a WHERE true $add_sql $add_jenis $sql_cari  order by a.title";

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$links_new = $links[$y];
			//$l .= $links[$y] . "&nbsp;&nbsp;";
			$links_new = str_replace('">','&cari='.$cari.'&tipe='.$tipe.'&jenis_rsid='.$this->get_var('jenis_rsid').'&'.MYSID.'">',$links_new);
			$l .= $links_new . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="5" align="center"><em>Data tidak ada</em></td></tr>');
		}
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		$pilih = $this->get_var('pilih', '', 'string');
		$target_id = $this->get_var('target_id', '', 'string');
		$tpl->assign(array('PILIH' => $pilih, 'TARGET_ID' => $target_id, 'DISP_MANAGE' => ($pilih == '1') ? 'none' : ''));
		/* FT-241456-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

		if ($tipe == 'cathlab') {
			$vmod = 'doctor_template';
		} else if (empty($tipe)) {
			$vmod = 'formula_resep_manual';
		} else {
			$vmod = 'formula_obat';
		}

		while(!$rs->EOF)
		{

			if($tipe == 'rdt')
			{
				$sql_periksa = "SELECT b.jenis_periksa
					FROM formula_obat_d a
					INNER JOIN radio_therapy_setup b ON b.rtsid = a.rtsid
					WHERE a.fobid = ".$rs->fields['fobid']."
					ORDER BY a.fobdid";
			}
			else if ($tipe == 'cathlab')
			{
				/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI]: cathlab tidak punya relasi formula_obat_d */
				$sql_periksa = '';
			}
			else
			{
				$sql_periksa = "SELECT b.jenis_periksa
					FROM formula_obat_d a
					INNER JOIN radiologi_setup b ON b.rsid = a.rsid
					WHERE a.fobid = ".$rs->fields['fobid']."
					ORDER BY a.fobdid";
			}

			$jenis_periksa = '';
			if ($sql_periksa != '')
			{
	        	$rs_periksa = $base->dbQuery($sql_periksa);
	        	while (!$rs_periksa->EOF) {
	        		$jenis_periksa .=  '- '.$rs_periksa->fields['jenis_periksa'].'<br>';

					$rs_periksa->movenext();
	        	}
			}

			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
			// mode "pilih" (dipanggil sebagai popup template picker): tombol Pakai menggantikan Ubah/Hapus
			if ($pilih == '1')
			{
				$js_pakai = 'window.opener.document.getElementById('.json_encode($target_id).').value = '.json_encode($rs->fields['isi']).'; window.close();';
				$btn_aksi = '<input class="btn btn-small btn-primary" type="button" value="'.$base->getLang('Pakai').'" '
					. 'onclick="'.htmlspecialchars($js_pakai, ENT_QUOTES).'">';
			}
			else
			{
				$vtipe_row = (empty($tipe)) ? '' : $tipe;
				$btn_aksi = '<input class="btn btn-small btn-default" type="button" name="Button" value="Ubah"  onClick="window.location.replace(\'?mod='.$vmod.'&cmd=formula_ubah&tipe='.$vtipe_row.'&fobid='.$rs->fields['fobid'].'&doc_id='.$rs->fields['doc_id'].'&'.MYSID.'\');">'
					. '<input class="btn btn-small btn-default" type="button" name="Button2" value="'.$base->getLang('Hapus').'"  onClick="if(window.confirm(\''.$base->getLang('Hapus formula').' ?\')){window.location.replace(\'?mod='.$vmod.'&cmd=formula_hapus&tipe='.$vtipe_row.'&fobid='.$rs->fields['fobid'].'&'.MYSID.'\');}else{return false;}" />';
			}
			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

			$tpl->assignDynamic('row',array(
				'FOBID'		=> $rs->fields['fobid'],
				'VMOD'		=> $vmod,
				'VTITLE'	=> trim($rs->fields['title']),
				'VTIPE'		=> (empty($tipe))?'':$tipe,
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['doc_id']),//($tipe == '') ? $this->_get_doctor_name($base,$rs->fields['doc_id']) : $this->_get_doctor_name($base,$rs->fields['create_id']),
				'DOC_ID'	=> $rs->fields['doc_id'],
				'VDISDOK'	=> ($this->S['userdata']->is_admin == 't') ? '' : ($this->S['userdata']->pid == $rs->fields['doc_id'] ? '' : 'none'),
				'VJENIS_PERIKSA'	=> $jenis_periksa,
				'DISP_TIPE' => ($tipe=='rad' || $tipe == 'rdt') ? '' : 'none',
				'BTN_AKSI'	=> $btn_aksi, // FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI]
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
			'Ubah'=>$base->getlang('Rubah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Dokter'=>$base->getlang('Dokter'),
			'Hapus formula'=> 'Delete Formula',
			'DISP_TIPE' => ($tipe=='rad' || $tipe == 'rdt') ? '' : 'none',
			'VMOD'          => $vmod,
		));
		$this->tpl = $tpl;
	}

	function sub_formula_list_31agustus2020($base)
	{
		$tpl = $base->_get_tpl('formula_list.html');
		$tipe= $this->get_var('tipe','');
		$tpl->defineDynamicBlock('row');
		
		$cari=$this->get_var('cari','');
		
		$tipe=$this->get_var('tipe','');
		
		$tpl->assign(array(
		'Tambah'	   => $base->getLang('Tambah Nilai Normal'),
		'Cari Template'=> $base->getLang('Cari Judul Template'),
		'VCARI'        => $cari,
		'Simpan'	   => $base->getLang('Cari'),
		'TYPE'	       => $tipe,
		'SID'	       => MYSID,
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
			$sql_cari = " AND lower(title) like '%".$cari."%' ";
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
		$sql = "select * from formula_obat WHERE true $add_sql $sql_cari order by title";
			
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
				'VMOD'		=> (empty($tipe))?'formula_obat':'formula_obat',
				'VTITLE'	=> trim($rs->fields['title']),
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
			'Ubah'=>$base->getlang('Rubah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Hapus formula'=> 'Delete Formula',
		));
		$this->tpl = $tpl;
	}

	function sub_formula_ubah ($base)
	{
		$tpl = $base->_get_tpl('formula_add.html');

		$tpl->defineDynamicBlock('row');
		$fobid = $this->get_var('fobid', 0);
		$doc_id = $this->get_var('doc_id', 0);
		$tipe = $this->get_var('tipe');
		$is_perawat = $base->dbGetOne("SELECT is_nurse FROM person WHERE pid = ".$_SESSION['userdata']->pid);

		if ($_SESSION['userdata']->is_admin == 't' || $is_perawat == 't')
		{
			$tpl->assign('none', '');

			if ($tipe == 'cathlab') {
				$sql2 = "SELECT get_name(a.pid) nama, a.pid
					FROM list_dokter a
					LEFT JOIN doctor_dept b ON b.empid = a.empid";
			} else {
				$sql2 = "SELECT get_name(a.pid) nama, a.pid
					FROM list_dokter a
					LEFT JOIN doctor_dept b ON b.empid = a.empid
					WHERE b.did = 16";
			}
			$rs2 = $base->dbQuery($sql2);
			$get2 = $rs2->GetMenu2('doc_id', $doc_id, false, false, 0, 'class="textbox" id="doc_id"');

			$tpl->assign(array(
				'VDOKTER'	=> $get2,
				'temp'		=> ''
			));
		}
		else
		{
			$doc_id = $_SESSION['userdata']->pid;

			$tpl->assign(array(
				'none'	=> 'none',
				'temp'	=> '<input type="hidden" name="doc_id" value="'.$doc_id.'" />',
			));
		}

		$judul = $base->getLang('Template Formularium Obat');
		if ($tipe == 'lab') $judul = $base->getLang('Template Laboratorium');
		if ($tipe == 'rad') $judul = $base->getLang('Template Radiologi');
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		if ($tipe == 'cathlab') $judul = $base->getLang('Template Ekspertise Cathlab');
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

		if ($tipe == 'cathlab') {
			$sql2 = "SELECT get_name(a.pid) nama, a.pid
				FROM list_dokter a
				LEFT JOIN doctor_dept b ON b.empid = a.empid";
		} else {

			$sql2 = "SELECT get_name(a.pid) nama, a.pid
				FROM list_dokter a
				LEFT JOIN doctor_dept b ON b.empid = a.empid
				WHERE b.did = 16";
		}

		$rs2 = $base->dbQuery($sql2);
		$get2 = $rs2->GetMenu2('doc_id', $doc_id, false, false, 0, 'class="textbox" id="doc_id"');

		$sql = "SELECT * FROM formula_obat WHERE fobid = ".$fobid;
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
            $tpl->assign('row', '');
        else
        {
        	$sql = "SELECT a.rsid, b.jenis_periksa, c.rad_group_name
        			FROM formula_obat_d a
        			INNER JOIN radiologi_setup b ON b.rsid = a.rsid
        			INNER JOIN radiologi_group c ON c.rgrid = b.rgrid
        			WHERE a.fobid = $fobid
        			ORDER BY a.fobdid";
			$rss = $base->dbQuery($sql);

			if ($rss->EOF)
            	$tpl->assign('row', '');

        	while (!$rss->EOF)
	        {
	            $tpl->assignDynamic('row', array(
	                'VRSID'    	=> $rss->fields['rsid'],
	                'VPARAM'    => $rss->fields['jenis_periksa'],
	                'VKATEGORI'	=> $rss->fields['rad_group_name'],
	            ));

	            $tpl->parseConcatDynamic('row');
	            $rss->MoveNext();
	        }
        }

		$tpl->assign(array(
			'tipe'				=> $tipe,
			'VMOD'				=> $this->get_var('mod'),
			'VTITLE'			=> $rs->fields['title'],
			'VDESC'				=> $rs->fields['description'],
			'VISI'				=> $rs->fields['isi'],
			'CMD'				=> 'cmd=formula_ubah_act&fobid='.$fobid,
			'INFO'				=> $base->getLang('info'),
			'Formularium_Obat'	=> $judul,
			'VDOKTER'			=> $get2,
			'Test/Tindakan'		=> $base->getLang('Test/Tindakan'),
			'Nilai_Normal'		=> $base->getLang('Nilai Normal'),
			'Deskripsi'			=> $base->getLang('Deskripsi'),
			'Simpan'			=> $base->getLang('Simpan'),
			'Dokter'			=> $base->getLang('Dokter'),
			'Batal'				=> $base->getLang('Batal'),
			'TYPE'				=> $tipe,
			'VRAD'				=> $tipe == 'rad' ? '' : 'style="display: none;"',
			'SID'				=> MYSID,
		));

		$this->tpl = $tpl;
	}

	function sub_formula_ubah_act ($base)
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();

		$fobid = $this->get_var('fobid');
		$tipe = $this->get_var('tipe');
		$userid = $_SESSION['userdata']->pid;

		$this->P['modify_id'] = $userid;

		$sql = "SELECT * FROM formula_obat WHERE fobid = ".$fobid;
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->GetUpdateSQL($rs, $this->P);
		$ok = $base->dbQuery($sqlu);

		if ($ok && $tipe == 'rad')
		{
			$arr_rsid = $this->get_var('rsid');
			$oldrsid = 0;

			foreach ($arr_rsid as $k => $rsid)
			{
				$fobdid = $base->dbGetOne("SELECT fobdid FROM formula_obat_d WHERE fobid = $fobid AND rsid = ".$rsid);

				if ($fobdid == '')
				{
					$sql = "INSERT INTO formula_obat_d (fobid, rsid, create_id, modify_id)
							VALUES ($fobid, $rsid, $userid, $userid)";
					$ok = $base->dbQuery($sql);
				}
				else
				{
					$sql = "UPDATE formula_obat_d SET modify_id = $userid, modify_time = 'NOW()' WHERE fobdid = ".$fobdid;
					$ok = $base->dbQuery($sql);
				}

				$oldrsid .= ', '.$rsid;
			}

			if ($ok)
			{
				$sql = "DELETE FROM formula_obat_d WHERE fobid = $fobid AND rsid NOT IN ($oldrsid)";
				$ok = $base->dbQuery($sql);
			}
		}

		if ($base->db->debug)
		{
			$base->db->RollbackTrans();
			die('DEBUG MODE');
		}

		if (!$ok) $base->db->RollbackTrans();
		else $base->db->CommitTrans();

		$base->kcfg['soft_error'] = false;

		if ($tipe == 'lab') $mod = 'reff_lab&formula_list';
		if ($tipe == 'rad') $mod = 'formula_obat';
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		if ($tipe == 'cathlab') $mod = 'formula_obat';
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

		if ($tipe != '') $url = $mod."&tipe=".$tipe;
		else $url = "formula_obat&formula_list";

		die("<script language='javascript'>document.location='?mod=".$url."&".MYSID."';</script>");
	}
	
	function sub_formula_hapus($base)
	{	
		$fobid = $this->Q['fobid'];
		$tipe = $this->get_var('tipe');

		$sql = "delete from formula_obat_d where fobid=".$fobid;
		$hapus = $base->dbQuery($sql);
		
		$sql = "delete from formula_obat where fobid=".$fobid;
		$hapus = $base->dbQuery($sql);
		
		if($tipe=='lab')
			$mod = 'reff_lab&formula_list';
		if($tipe=='rad')
			$mod = 'formula_obat';
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		if($tipe=='cathlab')
			$mod = 'formula_obat';
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

		if(!$hapus)
			die('Delete Failed...!');
		else
		{
			if($tipe!='')
				die("<script language='javascript'>document.location='?mod=".$mod."&tipe=".$tipe."&".MYSID."';</script>");
			else
				die("<script language='javascript'>document.location='?mod=formula_obat&formula_list&".MYSID."';</script>");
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
											0 AS jml
              FROM mst_barang a
                INNER JOIN mst_golongan b ON a.kode_golbrg=b.kode_golongan
                INNER JOIN mst_satuan c ON a.kode_satuan=c.kode_satuan
                INNER JOIN mst_pabrik d ON a.kode_pabrik=d.kode_pabrik
			  WHERE (a.kode_brg LIKE '%%{$keyw}%%' OR lower(a.nama_brg) LIKE '%".strtolower($keyw)."%')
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
				$nm_brg = $rs->fields['kode_brg'].';'.$rs->fields['nama_brg'].';'.'0;'.$rs->fields['kode_satuan'].';-';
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
            'VCARI'     => $keyw,
			'TITLE'		=> 'Formularium',
			'DISPDIJAMIN'	=>  'style="display:none"',
			'formularesep'=>$formularesep,
			));
		
			
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_formula_select ($base)
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('formula_select.html');

		$tpl->defineDynamicBlock('row');
		$locid = $this->get_var('locid');
		$reply = $this->get_var('reply');
		$lpid = $this->get_var('lpid');
		$lpid_h = $this->get_var('lpid_h');
		$vjudul = $this->get_var('judul');
		$roid = $this->get_var('roid', 0);
		$rsid = $this->get_var('rsid', 0);
		$is_child = $this->get_var('is_child');
		$is_rad = $this->get_var('is_rad', '');

		if ($roid == 0)
		{
			if ($is_child == 'yes')
				$roid2 = $locid."-".$lpid;
			elseif ($is_child == 'yes2')
				$roid2 = $locid."-".$lpid_h."-".$lpid;
			else
				$roid2 = $locid;
		}
		else
			$roid2 = $roid;

		// isi hasil javascript value
		// jika lab cari yang sesuai dengan lpidnya
		if ($lpid != '')
			$sql_lpid = " AND a.lpid = ".$lpid;

		$sql_rad = $sql_lab = '';

    	$is_perawat = $base->dbGetOne("SELECT is_nurse FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		if ($_SESSION['userdata']->pid != 1 && $is_perawat != 't')
			$doc_id = $this->get_var('doc_id', $_SESSION['userdata']->pid);
		else
			$doc_id = $this->get_var('doc_id', 0);

		if ($doc_id != 0)
		{
			// cek empid dari table emp berdasarkan doc_id-nya
			$sql_temp = "SELECT empid FROM emp WHERE pid = ".$doc_id;
			$rs_temp = $base->dbQuery($sql_temp);

			$empid = $rs_temp->fields['empid']; 
			if ($empid != '')
			{
				// cek apakah dokter ini dari gizi
				$sql_temp = "SELECT COUNT(ddid) AS jml FROM doctor_dept WHERE empid = $empid AND did = 61";
				$rs_temp = $base->dbQuery($sql_temp);

				if ($rs_temp->fields['jml'] > 0)
				{
					$info = $base->getLang('List Diagnosa Template');
					$judul = $base->getLang('Diagnosa Template');
				}
				else
				{
					$info = $base->getLang('List Nilai Normal Template');
					$judul = $base->getLang('Nilai Normal Template');
				}

				// cek apakah dokter di radiologi? (radiologi/did = 16)
				$sql_temp = "SELECT COUNT(ddid) AS jml FROM doctor_dept WHERE empid = $empid AND did = 16";
				$rs_temp = $base->dbQuery($sql_temp);

				if ($rs_temp->fields['jml'] > 0)
					$sql_rad = " is_rad = 't'";

				// cek lagi apakah dokter berada di laboratori ( radiologi/did = 15)
				$sql_temp = "SELECT COUNT(ddid) AS jml FROM doctor_dept WHERE empid = $empid AND did = 15";
				$rs_temp = $base->dbQuery($sql_temp);

				if ($rs_temp->fields['jml'] > 0)
					$sql_lab = " is_lab = 't'";
			}
		}

		if ($sql_rad != '' && $sql_lab != '')
			$sql_add = " ($sql_rad OR $sql_lab)";
		elseif ($sql_rad != '' && $sql_lab == '')
			$sql_add = $sql_rad;
		elseif ($sql_rad == '' && $sql_lab != '')
			$sql_add = $sql_lab;
		elseif ($sql_rad == '' && $sql_lab == '')
			$sql_add = " is_rad = 'f' AND is_lab = 'f'";

		if ($_SESSION['userdata']->is_admin == 't')
			$sql_add .= "";
		else
			$sql_add .=  " AND doc_id = ".$doc_id;

		if ($vjudul != '')
			$sql_cari = " AND LOWER(title) ILIKE '%".$vjudul."%'";

		if ($rsid != 0)
			$sql_cari .= " AND fobid IN (SELECT fobid FROM formula_obat_d WHERE rsid = $rsid)";

		if ($sql_rad != '' || $is_rad == 't') {
			// $sql = "SELECT * FROM formula_obat WHERE is_farmasi IS NOT TRUE AND 1 = 1 AND ($sql_add) $sql_cari $sql_lpid ORDER BY title";
			$sql = "SELECT * FROM formula_obat WHERE is_farmasi IS NOT TRUE AND 1 = 1 AND ($sql_add) $sql_cari ORDER BY title";
		} elseif ($sql_lab != '') {
			$sql = "SELECT * FROM formula_obat a, laboratory_param b WHERE a.is_farmasi IS NOT TRUE AND a.lpid = b.lpid AND ($sql_add) $sql_cari $sql_lpid ORDER BY title";
		} else {
			$sql = "SELECT * FROM formula_obat WHERE is_farmasi IS NOT TRUE AND 1 = 1 AND ($sql_add) $sql_cari $sql_lpid ORDER BY title";
		}

		$p = New TeraNavbar($base);
		$maxnum = $base->kcfg['maxnum'];
		$rs = $p->Execute($sql, $maxnum, $maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
			$l .= $links[$y] . "&nbsp;&nbsp;";

		$tpl->assign('PREVNEXT', $l);

		if ($rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'FOBID'			=> '',
				'VROID'			=> '',
				'VTITLE'		=> '',
				'VDESC'			=> '',
				'VISI'			=> '',
				'VISI_PILIH'	=> '',
				'VDOK'			=> '',
				'ISI_HASIL_JAV'	=> '',
			));

			$tpl->parseConcatDynamic('row');
		}

		if ($reply != 't')
			$val_ro = $roid2;
		else
			$val_ro = 0;

		if ($rs->EOF)
		{
			$tpl->assign('row', '<tr><td colspan="6" style="text-align: center; color: red;">Tidak ada Data Ditemukan...</td></tr>');
		}

		while (!$rs->EOF)
		{
			// catatan yes untuk isi formula cucu dan yes2 untuk isi formula cicit khusus untuk lab2 add by zuly
			if ($is_child == 'yes')
			{
				//$jav_val ="alert({$val_ro});";
				$jav_val = "window.opener.isi_formula2(getElementById('pilihan{$rs->fields['fobid']}').value,{$val_ro});window.close();";
			}
			elseif ($is_child == 'yes2')
			{
				//$jav_val ="string {$val_ro}; alert({$val_ro});";
				$jav_val = "window.opener.isi_formula2(getElementById('pilihan{$rs->fields['fobid']}').value,{$val_ro});window.close();";
			}
			else
				$jav_val = "window.opener.isi_formula(getElementById('pilihan{$rs->fields['fobid']}').value,{$val_ro});window.close();";

			$tpl->assignDynamic('row', array(
				'FOBID'			=> $rs->fields['fobid'],
				'VROID'			=> $val_ro,
				'VTITLE'		=> $sql_lab != '' ? $rs->fields['lpname'] : $rs->fields['title'],
				'VDESC'			=> $rs->fields['description'],
				'VISI'			=> nl2br(str_replace(" ", "&nbsp;", $rs->fields['isi'])),
				'VISI_PILIH'	=> nl2br($rs->fields['isi']),
				'VDOK'			=> $this->_get_doctor_name($base, $rs->fields['create_id']),
				'ISI_HASIL_JAV'	=> $jav_val,
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		if (!empty($roid)) {
			$rs_rsid = $base->dbQuery("SELECT jenis_periksa, rsid FROM radiologi_setup ORDER BY jenis_periksa ASC");
			$cb_rsid = $rs_rsid->GetMenu2('rsid', $rsid, true, false, false, 'id="rsid"');
		}

		$tpl->assign(array(
			'INFO'				=> $info,
			'Isi'				=> $base->getLang('Isi'),
			'Deskripsi'			=> $base->getLang('Deskripsi'),
			'Fungsi'			=> $base->getLang('Fungsi'),
			'Pilih'				=> $base->getLang('Pilih'),
			'Tutup'				=> $base->getLang('Tutup'),
			'Formularium Obat'	=> $judul,
			'Cari Template'		=> $base->getLang('Cari Template'),
			'Cari'				=> $base->getLang('Cari'),
			'VROID'				=> $roid,
			'VRSID'				=> $rsid,
			'VDOCID'			=> $doc_id,
			'VJUDUL'			=> $vjudul,
			'VLOCID'			=> $locid,
			'VIS_RAD'			=> $is_rad,
			'CB_RSID'			=> $cb_rsid,
			'DISP_CB_RSID'=> $cb_rsid == '' ? 'hidden' : '',
			'SID'				=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_searchLim ($base) /*{{{*/
	{
		$q = $this->get_var('q');

		$sql = "SELECT rsid, jenis_periksa, rad_group_name
				FROM radiologi_setup a
				INNER JOIN radiologi_group b ON b.rgrid = a.rgrid
				WHERE b.is_aktif = 't' AND a.is_active = 't' AND LOWER(jenis_periksa) LIKE LOWER('%$q%')
				ORDER BY LOWER(rad_group_name), LOWER(jenis_periksa)";
		$rs = $base->dbQuery($sql);

		while (!$rs->EOF)
		{
			echo $rs->fields['jenis_periksa'].'|'.$rs->fields['rsid'].'|'.$rs->fields['rad_group_name']."\n";

			$rs->MoveNext();
		}

		die();
  	} /*}}}*/

	function sub_searchRDT ($base) /*{{{*/
	{
		$q = $this->get_var('q');

		$sql = "SELECT rtsid, jenis_periksa, rad_group_name
				FROM radio_therapy_setup a
				INNER JOIN radio_therapy_group b ON b.rtgrid = a.rtgrid
				WHERE b.is_aktif = 't' AND a.is_active = 't' AND LOWER(jenis_periksa) LIKE LOWER('%$q%')
				ORDER BY LOWER(rad_group_name), LOWER(jenis_periksa)";
		$rs = $base->dbQuery($sql);

		while (!$rs->EOF)
		{
			echo $rs->fields['jenis_periksa'].'|'.$rs->fields['rtsid'].'|'.$rs->fields['rad_group_name']."\n";

			$rs->MoveNext();
		}

		die();
  	} /*}}}*/
}
?>
