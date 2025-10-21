<?php
/**
 * @author adit <a_d_i_t@yahoo.com>
 * @author Firman Wandayandi <firman@php.net>
 * Edited: 2004/11/30 11:13:18, Firman Wandayandi <firman@php.net>
*/

class icd extends nurse
{
	var $tpl = "";
	var $modname = "ICD";

	//==========Setup ICD===============
	function sub_icd_list($base)/*{{{*/
	{
	
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('assign_icd_list.html');
		$tpl->defineDynamicBlock('row1');
		$tpl->assign(array(
					'ROW'		=>	$this->get_var('row'),
					'TITLE'	    =>	$base->getLang('DRG ICD-10'),
					'KODE_ICD'	=>	$base->getLang('Kode ICD'),
					'NM_ICD'	  =>	$base->getLang('Nama ICD'),
					'GROUPNM'	  =>	$base->getLang('Nama Group'),
					'FUNGSI'	  =>	$base->getLang('Fungsi'),
					'IGID'	    =>	$this->get_var('igid'),
					'KEY'	      =>	$this->get_var('key'),
          			'KODE_D'    =>  $base->getLang('Kode Diagnosa'),
          			'NM_D'      =>  $base->getLang('Diagnosa'),
		  			'Cari'=>$base->getlang('Cari'),
					'pada'=>$base->getlang('pada'),
					'Diagnosa'=>$base->getlang('Diagnosa'),
					'Anda_Yakin_akan_menghapus_Data_ICD'=>$base->getlang('anda yakin akan menghapus data ICD'),
					'Pencarian Dengan Kode' => $base->getLang('Pencarian Dengan Kode ICD'),
					'VKODE'	=> $this->get_var('kode'),
					));
		$key = strtolower($this->get_var('key', '', 'txt'));	
		$is_dig = $this->get_var('is_dig', '', 'txt');
		
		$kode = strtoupper($this->get_var('kode', '', 'txt'));
		$is_aktif = $this->get_var('is_aktif', 't', 'txt');
		$tpl->assign('aktif', $is_aktif == 't' ? 'checked' : '');
		$tpl->assign('nonaktif', $is_aktif == 't' ? '' : 'checked');
		
		for($i==0;$i<=2;$i++) {
			if ($this->get_var('by')==$i) $tpl->assign('SEL'.$i,'SELECTED');
			else $tpl->assign('SEL'.$i,'');
		}
	
		$ch = ($is_dig=='t') ? 'checked':'';
		$tpl->assign('CH', $ch);
    
    		/*
		if($key !='');
		if ($this->get_var('by')==1)	$sql_search=" AND kode LIKE '{$key}%'";
		elseif ($this->get_var('by')==2) $sql_search=" AND nama LIKE '{$key}%'";
		*/
		//sql
		//$sql = "SELECT * FROM icd10".$sql_search." ORDER BY kode";
    $sql = "SELECT * FROM icd10 a LEFT JOIN icd_diagnosa b ON (a.icddid=b.icddid) WHERE 1=1 AND icd2010 = 't' ";
    //$sql .= $sqlsearch;	
	if($this->get_var('by')==0) $sql .= ""; // all
	elseif($this->get_var('by')==1) $sql .= " AND a.icddid is NULL "; // icd
	else $sql .= " AND a.icddid is NOT NULL "; // diagnosa
    if($key !='') {
	   $sql .=" AND ((LOWER(b.no_dtd) LIKE '%%{$key}%') OR (LOWER(b.no_terperinci) LIKE '%%{$key}%%') OR (LOWER(b.diagnosa_name) LIKE '%%{$key}%%') OR (LOWER(a.nama) LIKE '%%{$key}%%'))";
    }
    if($kode !=''){
    	$sql .=" AND (UPPER(kode) LIKE '%%{$kode}%%')";
    }

    $sql .= ($is_dig=='t')?" AND ((a.kode_lokal <> '') OR (a.nama_lokal <> ''))":"";
    $sql .= ($is_aktif=='t')?" AND a.is_aktif = 't'":"AND a.is_aktif = 'f'";
    $sql .= " ORDER BY a.kode";    
	
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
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
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'KET'	=>	$base->getLang('Tidak Ada Data yang cocok dengan Key yang anda masukkan.')
						));
		}
		else
		{
			$tpl->assign('KET','');
			$min=$rs->fields['icdid'];
			$max=$min;						
		//	$sql_igd=($this->get_var('icdid')=='')?"SELECT kode,nama FROM icd10 ORDER BY icdid":"SELECT nama,kode FROM icd10 WHERE igid=".$this->get_var('icdid')." ORDER BY icdid";
			//$gr_rs=$base->dbquery($sql_igd);			
		}

		while (!$rs->EOF)
		{
            $kode = $rs->fields['kode'];
            //$kd = $rs->fields['no_dtd'];
			$kd = ($rs->fields['no_dtd']!='')?$base->dbGetOne("select no_dtd from icd_diagnosa where no_dtd='".$rs->fields['no_dtd']."'"):'';
			if (strlen($rs->fields['kode'])==3)
			{ //parent
				$kode = "<strong>" . $kode ."</strong>";
        $kd = "<strong>" . $kd ."</strong>";
				$rs->fields['nama'] = "<strong>".$rs->fields['nama']."</strong>";
        $rs->fields['nama_lokal'] = "<strong>".$rs->fields['diagnosa_name']."</strong>";
				$bgcolor="#EAF6EC";
				$img = '';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	'<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>'));
			}
			else
			{	//child
				$bgcolor="#f5f5f5";
				$img = '<img src="images/tree1.gif" align="absmiddle" border=0 alt="Child">';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	''));
			}

			$max=$rs->fields['icdid'];
			$tpl->assignDynamic('row1',array(
				'SID'           => MYSID,
				'BGCOLOR'       => $bgcolor,
				'VKODE_ICD'     => $kode,
				'VKODE_ICD_ORG' => $rs->fields['kode'],
				'VNAMA_ICD'     => $img." ".$rs->fields['nama'].'',
				'VICDID'        => $rs->fields['icdid'],
				'K'             => $kd,
				'D'             => $rs->fields['diagnosa_name'],
						));
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}
			
		$this->tpl = $tpl;
	}/*}}}*/

	 function sub_icd_list_9($base)/*{{{*/
        {

               // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
                $tpl = $base->_get_tpl('assign_icd_list_9.html');
                $tpl->defineDynamicBlock('row1');
                $tpl->assign(array(
                                        'ROW'           =>      $this->get_var('row'),
                                        'TITLE'     =>  $base->getLang('DRG ICD-9'),
                                        'KODE_ICD'      =>      $base->getLang('Kode ICD'),
                                        'NM_ICD'          =>    $base->getLang('Nama ICD'),
                                        'GROUPNM'         =>    $base->getLang('Nama Group'),
                                        'FUNGSI'          =>    $base->getLang('Fungsi'),
                                        'IGID'      =>  $this->get_var('igid'),
                                        'KEY'         =>        $this->get_var('key'),
                                        'KODE_D'    =>  $base->getLang('Kode Diagnosa'),
                                        'NM_D'      =>  $base->getLang('Diagnosa'),
                                        'Cari'=>$base->getlang('Cari'),
                                        'pada'=>$base->getlang('pada'),
                                        'Diagnosa'=>$base->getlang('Diagnosa'),
                                        'Anda_Yakin_akan_menghapus_Data_ICD_9'=>$base->getlang('anda yakin akan menghapus data ICD dengan kode'),
                                        'Pencarian Dengan Kode' => $base->getLang('Pencarian Dengan Kode ICD'),
                                        'VKODE' => $this->get_var('kode', '', 'txt'),
                                        'aktif' => $this->get_var('is_aktif', 't', 'txt') == 't' ? 'checked' : '',
                                        'nonaktif' => $this->get_var('is_aktif', 't', 'txt') == 't' ? '' : 'checked',
                                        ));
                $key = strtolower($this->get_var('key', '', 'txt'));
                $is_dig = $this->get_var('is_dig', '', 'txt');
                $is_aktif = $this->get_var('is_aktif', 't', 'txt');

                $kode = strtoupper($this->get_var('kode'));

                for($i==0;$i<=2;$i++) {
                        if ($this->get_var('by')==$i) $tpl->assign('SEL'.$i,'SELECTED');
                        else $tpl->assign('SEL'.$i,'');
                }

                $ch = ($is_dig=='t') ? 'checked':'';
                $tpl->assign('CH', $ch);                        
            
                $sql = "SELECT a.code,a.str,a.is_aktif, a.snomedct_procedure_code, a.snomedct_procedure_display FROM icd9_rel a
                            LEFT JOIN icd9 b ON (a.aui = b.paui)
                            WHERE 1=1 
													--	AND	(b.paui IS NULL OR b.paui = '') 
														AND a.icd9_2010 = 't'";     

                //$sql .= $sqlsearch;
                if($this->get_var('by')==0) $sql .= ""; // all
                elseif($this->get_var('by')==1) $sql .= " AND a.icddid is NULL "; // icd
                else $sql .= " AND a.icddid is NOT NULL "; // diagnosa

                if($key !='') {
                   $sql .=" AND (lower(a.str) LIKE lower('%".$key."%') OR lower(a.code) LIKE lower('%".$key."%'))";
                }
                if($kode !=''){
                $sql .=" AND (UPPER(a.code) LIKE '%%{$kode}%%')";
                }

				if($is_aktif == 't'){
					$sql .= "AND a.is_aktif = 't'";
				}else{
					$sql .= "AND a.is_aktif = 'f'";
				}

                $sql .= " GROUP BY a.code,a.str,a.is_aktif, a.snomedct_procedure_code, a.snomedct_procedure_display ORDER BY a.code";

                $rss= $base->db->Execute($sql);
                $count_row= $rss->RecordCount();

                $p = new TeraNavbar($base);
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

                if ($rs->EOF)
                {
                        $tpl->assign(array(
                                                'row1'  =>      '',
                                                'KET'   =>      $base->getLang('Tidak Ada Data yang cocok dengan Key yang anda masukkan.')
                                                ));
                }
                else
                {
                        $tpl->assign('KET','');
                        $min=$rs->fields['icdid'];
                        $max=$min;
                //      $sql_igd=($this->get_var('icdid')=='')?"SELECT kode,nama FROM icd10 ORDER BY icdid":"SELECT nama,kode FROM icd10 WHERE igid=".$this->get_var('icdid')." ORDER BY icdid";
                        //$gr_rs=$base->dbquery($sql_igd);
                }

                while (!$rs->EOF)
                {
            $kode = $rs->fields['code'];
            //$kd = $rs->fields['no_dtd'];
                        $kd = ($rs->fields['no_dtd']!='')?$base->dbGetOne("select no_dtd from icd_diagnosa where no_dtd='".$rs->fields['no_dtd']."'"):'';
                        if (strlen($rs->fields['kode'])==3)
                        { //parent
                                $kode = "<strong>" . $kode ."</strong>";
        $kd = "<strong>" . $kd ."</strong>";
                                $rs->fields['nama'] = "<strong>".$rs->fields['nama']."</strong>";
        $rs->fields['nama_lokal'] = "<strong>".$rs->fields['diagnosa_name']."</strong>";
                                $bgcolor="#EAF6EC";
                                $img = '';
                                $tpl->assignDynamic('row1',
                                                array('PARENT'  =>      '<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>'));
                        }
                        else
                        {       //child
                                $bgcolor="#f5f5f5";
                                $img = '<img src="images/tree1.gif" align="absmiddle" border=0 alt="Child">';
                                $tpl->assignDynamic('row1',
                                                array('PARENT'  =>      ''));
                        }
                        $max=$rs->fields['icdid'];
                        $tpl->assignDynamic('row1',array(
                                'SID'           => MYSID,
								'bgnonaktif'	=> $rs->fields['is_aktif'] == 't' ? '' : '#FFCBCB', 
                                'BGCOLOR'       => $bgcolor,
                                'VKODE_ICD'     => $kode,
                                'VKODE_ICD_ORG' => $rs->fields['kode'],
                                'VNAMA_ICD'     => $rs->fields['str'].'',
                                'VKODE'         => $rs->fields['code'],
								'VPROCEDURE'    => $rs->fields['snomedct_procedure_code'].':'.$rs->fields['snomedct_procedure_display'],
                                'K'             => $kd,
                                'D'             => $rs->fields['diagnosa_name'],
                                                ));
                        $tpl->parseConcatDynamic('row1');
                        $rs->moveNext();
                }

                $this->tpl = $tpl;
        }/*}}}*/

		function sub_aksi_icd_assign_9($base)/*{{{*/
        {
            
		$kode = $this->get_var('kode');
		$procedure = $this->get_var('procedure', '', 'txt');
		$rs_proc  = $base->dbQuery("SELECT prosedur,code || ':' || prosedur FROM mst_tdk_medis ORDER BY mtmid");
		$cb_proc =  $rs_proc->getMenu2('snomedct_procedure_code',$procedure,false,false,0, 'class="textbox" id="snomedct_procedure_code"');

                if ($this->get_var('aksi')=='edit')
                {
                        $tpl = $base->_get_tpl('icd_assign_form_9.html');
                        $sql = "SELECT * FROM icd9_rel WHERE code='".$kode."' ";
                        $rs = $base->dbquery($sql);

                        $rd = $base->dbQuery("select myconcats(no_dtd,diagnosa_name) as nama, icddid from icd_diagnosa order by no_dtd,lower(diagnosa_name)");
                        $diag = $rd->getMenu2('icddid', $rs->fields['icddid'],true,false,0,'');

            if($rs->fields['header']=='t'){
                $checkd     = "checked=checked";
            }else{
                $checkd     = "";
            }
                if($rs->fields['penyakit'] == 't') $checkpenyakit = 'checked';
                else  $checkpenyakit = '';

                        $tpl->assign(array(
                        'VCHECKPENYAKIT'    => $checkpenyakit,
                                                'ROW'   =>      $this->get_var('row'),
                                                'TITLE' =>      $base->getLang('Edit ICD'),
                                                'NAMA'  =>      $rs->fields('str'),
                                                'KODE'  =>      $rs->fields('code'),
                                                'NL'    =>  $rs->fields('nama_lokal'),
                                                'KL'    =>  $rs->fields('kode_lokal'),
                                                'ERROR'=>$this->get_var('error'),
                                                'AKSI'  =>      'edit&kode='.$rs->fields('code'),
                                                'DIAG'  =>      $diag,
												'VCHECKED'  =>$checkd,
                                                'BUTTON'        =>      $base->getLang('Update'),
                                                'KODE_ICD'=>    $base->getLang('KODE ICD'),
                                                'Nama_ICD'=>    $base->getLang('Nama ICD'),
                                                'Diagnosa'=>    $base->getLang('Diagnosa'),
                                                'Kode_Diagnosa'=>       $base->getLang('Kode Diagnosa'),
                                                'Nama_Diagnosa'=>       $base->getLang('Nama Diagnosa'),
                                                'Batal'=>       $base->getLang('Batal'),
                                                'aktif'    =>  $rs->fields('is_aktif') == 't' ? 'checked' : '',
                                                'nonaktif'    =>  $rs->fields('is_aktif') == 't' ? '' : 'checked',
												'CBPROCEDURE' => $cb_proc,
												'VSNOMEDCT_PROCEDURE_DISPLAY' => $rs->fields['snomedct_procedure_display'],
                                                ));

                        $this->tpl = $tpl;
                }       elseif ($this->get_var('aksi')=='add')
                {
                        $rd = $base->dbQuery("select myconcats(no_dtd,diagnosa_name) as nama, icddid from icd_diagnosa order by no_dtd,lower(diagnosa_name)");
                        $diag = $rd->getMenu2('icddid', $rs->fields['icddid'],true,false,0,'style="width:400px;" class="textbox"');

                        $tpl = $base->_get_tpl('icd_assign_form_9.html');
                        $tpl->assign(array(
                                                'ROW'   =>      $this->get_var('row'),
                                                'TITLE' =>      $base->getLang('Tambah ICD'),
                                                'KODE'  =>      '',
                                                'NAMA'  =>      '',
            'NL'    =>  '',
            'KL'    =>  '',
                                                'ERROR'=>$this->get_var('error'),
                                                'AKSI'  =>      'add',
                                                'DIAG'  =>      $diag,
                                                'BUTTON'        =>      $base->getLang('Tambah'),
                                                'KODE_ICD'=>    $base->getLang('KODE ICD'),
                                                'Nama_ICD'=>    $base->getLang('Nama ICD'),
                                                'Diagnosa'=>    $base->getLang('Diagnosa'),
                                                'Kode_Diagnosa'=>       $base->getLang('Kode Diagnosa'),
                                                'Nama_Diagnosa'=>       $base->getLang('Nama Diagnosa'),
                                                'Batal'=>       $base->getLang('Batal'),
												'CBPROCEDURE' => $cb_proc,
												'VSNOMEDCT_PROCEDURE_DISPLAY' => $this->get_var('snomedct_procedure_display', '', 'txt'),
                                                ));

                        $this->tpl = $tpl;
                }
        }/*}}}*/

        function sub_icd_assign_act_9($base)/*{{{*/
        {
            //    $base->db->debug = true;
                $cek = $base->dbgetOne("select code from icd9_rel where code='".$this->get_var('kode')."'");

                /*
                        if($cek !='')
                        {
                                $error = "Kode ICD Sudah Ada !...";
                                die("<script language='javascript'>window.location.replace('?mod=aksi_icdassign&aksi=".$this->get_var('aksi')."&error=".$error."&".SID."');</script>");
                        }
                */

				$parts = $this->get_var('snomedct_procedure_code','','txt');
				$arr_snomedct_procedure = explode(':', $parts);

                $rec['str'] = $this->get_var('nama', '', 'txt');
                $rec['code'] = $this->get_var('kode', '', 'txt');
                $rec['is_aktif'] = $this->get_var('is_aktif', 't', 'txt');
               
                if ($this->get_var('aksi')=='edit')
                {
                                //update
                        $sql = "select * from icd9_rel where code='".$this->get_var('kode', '', 'txt')."' and icd9_2010 = 't'";
                        $rs = $base->dbQuery($sql);

                        if($rs->fields['aui']=="        ")
                                $rec['aui'] = $rec['code'];

						$rec['snomedct_procedure_code'] = $arr_snomedct_procedure[0];
						$rec['snomedct_procedure_display'] = $arr_snomedct_procedure[1];

                        $sqli = $base->db->getUpdateSql($rs,$rec);
                                //$sql = "UPDATE icd10 SET nama='".$this->get_var('nama')."',kode='".$this->get_var('kode')."' WHERE icdid='".$this->get_var('icdid')."'";
                        $ok = $base->dbQuery($sqli);
                                die("<script language='javascript'>alert('Data telah diedit');window.opener.location.replace('?mod=icd_assign_9&kode=".$rec['code']."&submit=Cari&".SID."');window.close();</script>");

                }       elseif ($this->get_var('aksi')=='add'){
                        //insert
                        if($cek !='')
                        {
                                $error = "Kode ICD Sudah Ada !...";
                                die("<script language='javascript'>window.location.replace('?row=".$this->get_var('row')."&mod=aksi_icdassign_9&aksi=".$this->get_var('aksi')."&error=".$error."&".SID."');</script>");
                        }
			
			$rec['cui'] = '';
			$rec['lat'] = '';
			$rec['ts'] = '';
			$rec['lui'] = '';
			$rec['stt'] = '';
			$rec['sui'] = '';
			$rec['ispref'] = '';
			$rec['aui'] = $rec['code'];
			$rec['sab'] = '';
			$rec['tty'] = '';
			$rec['srl'] = '';
			$rec['suppress'] = '';
			$rec['icd9_2010'] = 't';
			$rec['snomedct_procedure_code'] = $arr_snomedct_procedure[0];
			$rec['snomedct_procedure_display'] = $arr_snomedct_procedure[1];
                       $sql = "select * from icd9_rel where 1=2";
                        $rs = $base->dbQuery($sql);
                        //$sql = "INSERT INTO icd10(kode,nama) VALUES('{$kode}','{$nama}')";
                        $sqli = $base->db->getInsertSql($rs,$rec);
                        $ok = $base->dbquery($sqli);
                        die("<script language='javascript'>alert('Data telah disimpan');window.opener.location.replace('?row=".$this->get_var('row')."&mod=icd_assign_9&kode=".$rec['code']."&submit=Cari&".SID."');window.close();</script>");
                }
                elseif ($this->get_var('aksi')=='delete')
                {
                        $icdid = $this->get_var('icdid');
                        //delete
                        $sql = "DELETE FROM icd9_rel WHERE code = '".$this->get_var('kode', '', 'txt')."' AND icd9_2010 = 't'";
                        $rs = $base->dbquery($sql);

                        die("<script language='javascript'>alert('Data telah dihapus');window.location.replace('?row=".$this->get_var('row', '', 'txt')."&mod=icd_assign_9&".SID."');</script>");
                }
        }/*}}}*/

	function sub_aksi_icd_assign_oollddss($base)/*{{{*/
	{
		$icdid=$this->get_var('icdid');
				
		if ($this->get_var('aksi')=='edit')
		{			
			$tpl = $base->_get_tpl('icd_assign_form.html');			
			$sql = "SELECT * FROM icd10 WHERE icdid=$icdid";
			$rs = $base->dbquery($sql);
			
			$rd = $base->dbQuery("select myconcats(no_dtd,diagnosa_name) as nama, icddid from icd_diagnosa order by no_dtd,lower(diagnosa_name)");			
			$diag = $rd->getMenu2('icddid', $rs->fields['icddid'],true,false,0,'style="width:400px;" class="textbox"');
			$tpl->assign(array(
						'ROW'	=>	$this->get_var('row'),
						'TITLE'	=>	$base->getLang('Edit ICD'),
						'NAMA'	=>	$rs->fields('nama'),
						'KODE'	=>	$rs->fields('kode'),
						'NL'    =>  $rs->fields('nama_lokal'),
						'KL'    =>  $rs->fields('kode_lokal'),
						'ERROR'=>$this->get_var('error'),
						'AKSI'	=>	'edit&icdid='.$icdid,
						'DIAG'	=>	$diag,
						'BUTTON'	=>	$base->getLang('Update'),
						'KODE_ICD'=>	$base->getLang('KODE ICD'),
						'Nama_ICD'=>	$base->getLang('Nama ICD'),
						'Diagnosa'=>	$base->getLang('Diagnosa'),
						'Kode_Diagnosa'=>	$base->getLang('Kode Diagnosa'),
						'Nama_Diagnosa'=>	$base->getLang('Nama Diagnosa'),
						'Batal'=>	$base->getLang('Batal')
						));
			
			$this->tpl = $tpl;
		}	elseif ($this->get_var('aksi')=='add')
		{			
			$rd = $base->dbQuery("select myconcats(no_dtd,diagnosa_name) as nama, icddid from icd_diagnosa order by no_dtd,lower(diagnosa_name)");			
			$diag = $rd->getMenu2('icddid', $rs->fields['icddid'],true,false,0,'style="width:400px;" class="textbox"');
			
			$tpl = $base->_get_tpl('icd_assign_form.html');		
			$tpl->assign(array(
						'ROW'	=>	$this->get_var('row'),
						'TITLE'	=>	$base->getLang('Tambah ICD'),
						'KODE'	=>	'',
						'NAMA'	=>	'',
            'NL'    =>  '',
            'KL'    =>  '',
						'ERROR'=>$this->get_var('error'),
						'AKSI'	=>	'add',
						'DIAG'	=>	$diag,
						'BUTTON'	=>	$base->getLang('Tambah'),
						'KODE_ICD'=>	$base->getLang('KODE ICD'),
						'Nama_ICD'=>	$base->getLang('Nama ICD'),
						'Diagnosa'=>	$base->getLang('Diagnosa'),
						'Kode_Diagnosa'=>	$base->getLang('Kode Diagnosa'),
						'Nama_Diagnosa'=>	$base->getLang('Nama Diagnosa'),
						'Batal'=>	$base->getLang('Batal')
						));
			
			$this->tpl = $tpl;
		}			
	}/*}}}*/


	function sub_aksi_icd_assign($base)/*{{{*/
	{
		$icdid=$this->get_var('icdid');
				
		if ($this->get_var('aksi')=='edit')
		{			
			$tpl = $base->_get_tpl('icd_assign_form.html');			
			$sql = "SELECT * FROM icd10 WHERE icdid=$icdid";
			$rs = $base->dbquery($sql);
			
			$rd = $base->dbQuery("select myconcats(no_dtd,diagnosa_name) as nama, icddid from icd_diagnosa order by no_dtd,lower(diagnosa_name)");			
			$diag = $rd->getMenu2('icddid', $rs->fields['icddid'],true,false,0,'');
            
            if($rs->fields['header']=='t'){
                $checkd     = "checked=checked";
            }else{
                $checkd     = "";
            }
		if($rs->fields['penyakit'] == 't') $checkpenyakit = 'checked';
		else  $checkpenyakit = '';

			$tpl->assign(array(
                        'VCHECKPENYAKIT'    => $checkpenyakit,
						'ROW'	=>	$this->get_var('row'),
						'TITLE'	=>	$base->getLang('Edit ICD'),
						'NAMA'	=>	$rs->fields('nama'),
						'KODE'	=>	$rs->fields('kode'),
						'NL'    =>  $rs->fields('nama_lokal'),
						'KL'    =>  $rs->fields('kode_lokal'),
						'ERROR'=>$this->get_var('error'),
						'AKSI'	=>	'edit&icdid='.$icdid,
						'DIAG'	=>	$diag,
                        'VCHECKED'  =>$checkd,
						'BUTTON'	=>	$base->getLang('Update'),
						'KODE_ICD'=>	$base->getLang('KODE ICD'),
						'Nama_ICD'=>	$base->getLang('Nama ICD'),
						'Diagnosa'=>	$base->getLang('Diagnosa'),
						'Kode_Diagnosa'=>	$base->getLang('Kode Diagnosa'),
						'Nama_Diagnosa'=>	$base->getLang('Nama Diagnosa'),
						'Batal'=>	$base->getLang('Batal'),
						'aktif'    =>  $rs->fields('is_aktif') == 't' ? 'checked' : '',
						'nonaktif'    =>  $rs->fields('is_aktif') == 't' ? '' : 'checked',
						));
			
			$this->tpl = $tpl;
		}	elseif ($this->get_var('aksi')=='add')
		{			
			$rd = $base->dbQuery("select myconcats(no_dtd,diagnosa_name) as nama, icddid from icd_diagnosa order by no_dtd,lower(diagnosa_name)");			
			$diag = $rd->getMenu2('icddid', $rs->fields['icddid'],true,false,0,'style="width:400px;" class="textbox"');
			
			$tpl = $base->_get_tpl('icd_assign_form.html');		
			$tpl->assign(array(
						'ROW'	=>	$this->get_var('row'),
						'TITLE'	=>	$base->getLang('Tambah ICD'),
						'KODE'	=>	'',
						'NAMA'	=>	'',
            'NL'    =>  '',
            'KL'    =>  '',
						'ERROR'=>$this->get_var('error'),
						'AKSI'	=>	'add',
						'DIAG'	=>	$diag,
						'BUTTON'	=>	$base->getLang('Tambah'),
						'KODE_ICD'=>	$base->getLang('KODE ICD'),
						'Nama_ICD'=>	$base->getLang('Nama ICD'),
						'Diagnosa'=>	$base->getLang('Diagnosa'),
						'Kode_Diagnosa'=>	$base->getLang('Kode Diagnosa'),
						'Nama_Diagnosa'=>	$base->getLang('Nama Diagnosa'),
						'Batal'=>	$base->getLang('Batal')
						));
			
			$this->tpl = $tpl;
		}			
	}/*}}}*/

	function sub_icd_assign_act($base)/*{{{*/
	{
//		$base->db->debug = true;
		$cek = $base->dbgetOne("select kode from icd10 where kode='".$this->get_var('kode')."'");

		/*
			if($cek !='')
			{
				$error = "Kode ICD Sudah Ada !...";
				die("<script language='javascript'>window.location.replace('?mod=aksi_icdassign&aksi=".$this->get_var('aksi')."&error=".$error."&".SID."');</script>");
			}
		*/

		$rec['nama'] = $this->get_var('nama', '', 'txt');
		$rec['kode'] = $this->get_var('kode', '', 'txt');
		$rec['nama_lokal'] = $this->get_var('nama_lokal', '', 'txt');
		$rec['kode_lokal'] = $this->get_var('kode_lokal', '', 'txt');
		$rec['kode_l'] = $this->get_var('icdid', '', 'int');
		$rec['icddid'] = $this->get_var('icddid', '', 'int');
		$rec['header'] = $this->get_var('header', 'f', 'txt');
		$rec['penyakit'] = $this->get_var('penyakit', 'f', 'txt');
		$rec['is_aktif'] = $this->get_var('is_aktif', 't', 'txt');
		
		if ($this->get_var('aksi')=='edit')
		{
				//update
			$sql = "select * from icd10 where icdid=".$this->get_var('icdid');
			$rs = $base->dbQuery($sql);
			
			$sqli = $base->db->getUpdateSql($rs,$rec);
				//$sql = "UPDATE icd10 SET nama='".$this->get_var('nama')."',kode='".$this->get_var('kode')."' WHERE icdid='".$this->get_var('icdid')."'";
			$ok = $base->dbQuery($sqli);
				die("<script language='javascript'>window.opener.location.replace('?row=".$this->get_var('row')."&mod=icd_assign&".SID."');window.close();</script>");
			
		}	elseif ($this->get_var('aksi')=='add'){
			//insert
			if($cek !='')
			{
				$error = "Kode ICD Sudah Ada !...";
				die("<script language='javascript'>window.location.replace('?row=".$this->get_var('row')."&mod=aksi_icdassign&aksi=".$this->get_var('aksi')."&error=".$error."&".SID."');</script>");
			}
     
			$rec['icdid'] = $base->dbGetOne("select nextval('icd10_icdid_seq')");
			$rec['kode_l'] = $rec['icdid'];
			$sql = "select * from icd10 where 1=2";
			$rs = $base->dbQuery($sql);
			//$sql = "INSERT INTO icd10(kode,nama) VALUES('{$kode}','{$nama}')";
			$sqli = $base->db->getInsertSql($rs,$rec);
			$ok = $base->dbquery($sqli);
			die("<script language='javascript'>window.opener.location.replace('?row=".$this->get_var('row')."&mod=icd_assign&".SID."');window.close();</script>");
		}
		elseif ($this->get_var('aksi')=='delete')
		{
			$icdid = $this->get_var('icdid');
			//delete
			$sql = "DELETE FROM icd10 WHERE icdid=$icdid";
			$rs = $base->dbquery($sql);
			
			die("<script language='javascript'>alert('Data telah dihapus');window.location.replace('?row=".$this->get_var('row')."&mod=icd_assign&".SID."');window.close();</script>");
		}		
	}/*}}}*/


	function sub_icd_assign_act______($base)/*{{{*/
	{
		$base->db->debug = false;
		$cek = $base->dbgetOne("select kode from icd10 where kode='".$this->get_var('kode')."'");

		/*
			if($cek !='')
			{
				$error = "Kode ICD Sudah Ada !...";
				die("<script language='javascript'>window.location.replace('?mod=aksi_icdassign&aksi=".$this->get_var('aksi')."&error=".$error."&".SID."');</script>");
			}
		*/

		$rec['nama'] = $this->get_var('nama');
		$rec['kode'] = $this->get_var('kode');
		$rec['nama_lokal'] = $this->get_var('nama_lokal');
		$rec['kode_lokal'] = $this->get_var('kode_lokal');
		$rec['kode_l'] = $this->get_var('icdid');
		$rec['icddid'] = $this->get_var('icddid');
		
		if ($this->get_var('aksi')=='edit')
		{
				//update
			$sql = "select * from icd10 where icdid=".$this->get_var('icdid');
			$rs = $base->dbQuery($sql);
			
			$sqli = $base->db->getUpdateSql($rs,$rec);
				//$sql = "UPDATE icd10 SET nama='".$this->get_var('nama')."',kode='".$this->get_var('kode')."' WHERE icdid='".$this->get_var('icdid')."'";
			$ok = $base->dbQuery($sqli);
				die("<script language='javascript'>window.opener.location.replace('?row=".$this->get_var('row')."&mod=icd_assign&".SID."');window.close();</script>");
			
		}	elseif ($this->get_var('aksi')=='add'){
			//insert
			if($cek !='')
			{
				$error = "Kode ICD Sudah Ada !...";
				die("<script language='javascript'>window.location.replace('?row=".$this->get_var('row')."&mod=aksi_icdassign&aksi=".$this->get_var('aksi')."&error=".$error."&".SID."');</script>");
			}
     
			$rec['icdid'] = $base->dbGetOne("select nextval('icd10_icdid_seq')");
			$rec['kode_l'] = $rec['icdid'];
			$sql = "select * from icd10 where 1=2";
			$rs = $base->dbQuery($sql);
			//$sql = "INSERT INTO icd10(kode,nama) VALUES('{$kode}','{$nama}')";
			$sqli = $base->db->getInsertSql($rs,$rec);
			$ok = $base->dbquery($sqli);
			die("<script language='javascript'>window.opener.location.replace('?row=".$this->get_var('row')."&mod=icd_assign&".SID."');window.close();</script>");
		}
		elseif ($this->get_var('aksi')=='delete')
		{
			$icdid = $this->get_var('icdid');
			//delete
			$sql = "DELETE FROM icd10 WHERE icdid=$icdid";
			$rs = $base->dbquery($sql);
			
			die("<script language='javascript'>window.location.replace('?row=".$this->get_var('row')."&mod=icd_assign&".SID."');window.close();</script>");
		}		
	}/*}}}*/

  function sub_icd_dept_list($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('assign_icd_dept_list.html');
    $tpl->defineDynamicBlock('row1');
    $did = $this->get_var('did');
    $key = $this->get_var('key');
    
    $sqd = "select name_formal, did 
			from department 
			where dept_type = '0'
			order by name_formal";
    $rd = $base->dbQuery($sqd);
    $dept = $rd->getMenu2('did', $did,true,false,0,'class="textbox"');

    $tpl->assign(array(
          'DEPT'      =>  $dept,
          'KEY'       =>  $key,
          'TITLE'     =>  'ICD-10 Department',
		  'Diagnosa'=>$base->getlang('Diagnosa'),
		  'No.Daftar_Terperinci'=>$base->getlang('No.Daftar Terperinci'),
		  'Diagnosa_Departemen'=>$base->getlang('Diagnosa Departemen'),
		   'Departemen'=>$base->getlang('Departemen'),
		  'Cari'=>$base->getlang('Cari'),
		  'Anda_Yakin_akan_menghapus_Data_ICD-Department_yang_dimaksud'=>$base->getlang('Anda Yakin akan menghapus Data ICD-Departemen yang dimaksud'),
		  'VKODE' =>$code,
          ));

    $sql = "select a.idid, b.did, b.name_formal
             , c.*
             from icd10_dept a, department b, icd_diagnosa c
             where a.did=b.did and a.icddid=c.icddid";
    $sql .= ($did=='')?'':' and b.did='.$did;
    if($key !='') {
    	$sql .=" AND ((lower(c.diagnosa_name) LIKE '%%".strtolower($key)."%%') or (lower(c.no_terperinci) LIKE '%%".strtolower($key)."%%') or (lower(c.no_dtd) LIKE '%%".strtolower($key)."%%'))";	
    }
    $sql .= " order by b.name_formal";
   
    $rss= $base->db->Execute($sql);
    //$count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    //if($count_row > $base->kcfg['maxnum'])
    //{
        for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
    //}else{
        //$tpl->assign('PREVNEXT','');
    //}

    if ($rs->EOF)
    {
      $tpl->assign(array(
            'row1'  =>  '',
            'KET' => $base->getLang('Tidak Ada Data Yang Cocok Dengan Key Yang Anda Masukkan.'),
            ));
    }
    else
    {
      $tpl->assign('KET','');
      $no = 1;
      
      $lastdept = '';
      while(!$rs->EOF)
      {   
        if($lastdept!=$rs->fields['name_formal'])
        {			
          $lastdept = $rs->fields['name_formal'];
         
		  $tpl->assignDynamic('row1',
                  array('PARENT'  =>  '<tr><td colspan="4"><b>'.$rs->fields['name_formal'].'</b></td></tr>'));
		   /*
		  $tpl->assignDynamic('row1',
                  array('PARENT'  =>  ''));*/
        }
        else
        {
          $rs->fields['name_formal'] = '';
          $tpl->assignDynamic('row1',
                  array('PARENT'  =>  ''));
        }
        
        $tpl->assignDynamic('row1',array(
				'BGCOLOR'     =>  ($no++%2==1)?'#EAF6EC':'#f5f5f5',
				'VDIAG'   =>  $rs->fields['diagnosa_name'],
				'VDTD'	    =>	$rs->fields['no_dtd'],
				'VNDT'	    =>  $rs->fields['no_terperinci'],
				'VIDID'       =>  $rs->fields['idid'],
				'SID'         =>  MYSID
              ));
        
        $tpl->parseConcatDynamic('row1');
        $rs->moveNext();
      }
    } // endif($rs->EOF)
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_log_icd_dept($base)/*{{{*/
  {  	
  	$tpl = $base->_get_tpl('assign_icd_dept_add.html');
	$tpl->defineDynamicBlock('row1');
	
	//print('<pre>');
	//print_r($this->P);
	//print('</pre>');
	
	//print('<pre>');
	//print_r($this->Q);
	//print('</pre>');
	
	$did = $this->get_var('did');
	$sqd = "select name_formal, did from department order by name_formal";
    $rd = $base->dbQuery($sqd);
    $dept = $rd->getMenu2('did', $did,true,false,0,'class="textbox"');
	
	$tpl->assign(array(
				'ROW'		=>	$this->get_var('row'),
				'TITLE'	    =>	$base->getLang('DRG ICD-10'),
				'KODE_ICD'	=>	$base->getLang('No. DTD'),
				'NM_ICD'	=>	$base->getLang('Nama Diagnosa'),
				//'GROUPNM'	=>	$base->getLang('Nama Group'),
				'FUNGSI'	=>	$base->getLang('Fungsi'),
				'IGID'	    =>	$this->get_var('igid'),
				'KEY'	    =>	$this->get_var('key'),
				//'SEL1'	    =>	($this->get_var('by')==1)?' SELECTED':'',
				//'SEL2'	    =>	($this->get_var('by')==2)?' SELECTED':'',
				//'KODE_D'    =>  $base->getLang('Kode Diagnosa'),
				//'NM_D'      =>  $base->getLang('Diagnosa'),
				'DEPT'		=>	$dept,

			));
		
		$key = strtolower($this->get_var('key'));	
		//$is_dig = $this->get_var('is_dig');
		
		//$ch = ($is_dig=='t') ? 'checked':'';
		//$tpl->assign('CH', $ch);
    
		$sql = "SELECT * FROM icd_diagnosa WHERE 1=1 ";
		if($key !='') {
			//if ($this->get_var('by')==1)    
				$sql .=" AND ((LOWER(no_terperinci) LIKE '{$key}%') OR (LOWER(name_diagnosa) LIKE '{$key}%') OR (LOWER(no_dtd) LIKE '{$key}%'))";
			//elseif ($this->get_var('by')==2) 
				//$sql .=" AND ((LOWER(kode_lokal) LIKE '{$key}%') OR (LOWER(nama_lokal) LIKE '{$key}%'))";
		}
		//$sql .= ($is_dig=='t')?" AND ((kode_lokal <> '') OR (nama_lokal <> ''))":"";
		$sql .= " ORDER BY lower(diagnosa_name)";
    	//echo $sql;
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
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
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'KET'	=>	'Tidak Ada Data yang cocok dengan Key yang anda masukkan.'
					));
		}
		else
		{
			$tpl->assign('KET','');
			$min=$rs->fields['icddid'];
			$max=$min;						
		}
		$lastdept = '';
		while (!$rs->EOF)
		{
			/*
			$kode = $rs->fields['kode'];
			$kd = $rs->fields['kode_lokal'];
			if (strlen($rs->fields['kode'])==3)
			{ 	
				//parent
				$kode = "<strong>" . $kode ."</strong>";
				$kd = "<strong>" . $kd ."</strong>";
				$rs->fields['nama'] = "<strong>".$rs->fields['nama']."</strong>";
				$rs->fields['nama_lokal'] = "<strong>".$rs->fields['nama_lokal']."</strong>";
				$bgcolor="#EAF6EC";
				$img = '';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	'<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>'));
			}
			else
			{	
				//child
				$bgcolor="#f5f5f5";
				$img = '<img src="images/icon/child1.gif" align="absmiddle" border=0 alt="Child">';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	''));
			}
			*/
			
			if($lastdept!=$rs->fields['name_formal'])
			{			
				$lastdept = $rs->fields['name_formal'];
				$bgcolor="#EAF6EC";
				$tpl->assignDynamic('row1',
					  array('PARENT'  =>  '<tr><td colspan="4"><b>'.$rs->fields['name_formal'].'</b></td></tr>'));
				/*
				$tpl->assignDynamic('row1',
					  array('PARENT'  =>  ''));*/
			}
			else
			{
				$bgcolor="#f5f5f5";
				$rs->fields['name_formal'] = '';
				$tpl->assignDynamic('row1',
					  array('PARENT'  =>  ''));
			}

			$max=$rs->fields['icdid'];
			$tpl->assignDynamic('row1',array(
					'SID'           => MYSID,
					'BGCOLOR'       => $bgcolor,
					'VKODE_ICD'     => $rs->fields['no_dtd'],
					//'VKODE_ICD_ORG' => $rs->fields['kode'],
					'VNAMA_ICD'     => $rs->fields['diagnosa_name'],
					'VICDID'        => $rs->fields['icddid'],
					//'K'             => $kd,
					//'D'             => $rs->fields['nama_lokal'],
				));
				
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}
	
		$this->tpl = $tpl;
  }

  function sub_log_icd_dept_old($base)/*{{{*/
  {
      $tpl = $base->_get_tpl('log_tbh_icd_dept.html');
      $sqd = "select name_formal, did from department order by name_formal";
      $rd = $base->dbQuery($sqd);
      $dept = $rd->getMenu2('did','',false,false,0,'class="textbox"');
      //assign static
      $tpl->assign(array(
          'TITLE' =>  $base->getLang('Tambah ICD - Departemen'),
          'DEPT'  =>  $dept,
          ));
      
      $this->tpl = $tpl;
  }/*}}}*/

  function sub_aksi_icd_dept_assign($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('aksi_icd_dept.html');
    $tpl->defineDynamicBlock('row');
    $jml = $this->get_var('jml');
    $did = $this->get_var('did');

    if ($jml<1) {
        die('<script language="javascript">window.location.replace(\'?mod=log_icd_dept&'.SID.'\');</script>');
    } else {
      $dept = $base->dbGetOne('select name_formal from department where did='.$did);
    
      $tpl->assign(array(
            'TITLE'   => 'ICD - Departement',
            'NM_TDK'  =>  'Tambah Data ICD - Departemen '.$dept,
            'JML'     =>  $jml,
            'DID'     =>  $did
            ));

      for ($i=1;$i<=$jml;$i++)
      {        
        $sqd = "select myconcats(kode, nama_lokal) as nama,icdid 
                from icd10 where character_length(kode) <> 3 
                     and nama_lokal <> '' 
                order by lower(kode)";
        $rd = $base->dbQuery($sqd);
        $icd = $rd->getMenu2('icdid[]','',true,false,0,'class="textbox"');
        
        $tpl->assignDynamic('row',array(
              'BGCOLOR'    => ($i%2==1)?'#EAF6EC':'#FFFFFF',
              'ICD10'      => $icd,
              ));
        
        $tpl->parseConcatDynamic('row');
      }
    } // endif ($jml<1)
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_icd_dept($base)
  {
  	$rec = $this->P;	
	
	if($rec['did'] == '')
	{
		die('<script language="javascript">alert(\'Please fill with data first\');window.location.replace(\'?mod=log_icd_dept&'.MYSID.'\');</script>');
	}
	
	if($rec['icdid'] == '')
	{
		die('<script language="javascript">alert(\'Please fill Department with data first\');window.location.replace(\'?mod=log_icd_dept&'.MYSID.'\');</script>');
	}
	
	foreach($rec['icdid'] as $k => $v)
    {
		$rec['idid'] = $base->dbGetOne("select nextval('icd10_dept_idid_seq')");		
		$rec['icddid'] = $v;
		
		$sql = 'select * from icd10_dept where 1=2';
		$rs = $base->dbQuery($sql);		
		$sqli[] = $base->db->getInsertSql($rs,$rec);
	}
	
	// start insert
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    foreach($sqli as $kk => $vv)
    {
      $ok = $base->dbQuery($vv);
      if(!$ok)
      {
        break;
      }
    }
    
    if(!$ok)
    {
        $base->db->rollBackTrans();
        die("Insert Failed...");
    }
    else
    {
      $base->db->commitTrans();
    }
    $base->kcfg['soft_error'] = false;

    die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	/* die('<script language="javascript">window.location.replace(\'?mod=log_icd_dept&'.MYSID.'\');</script>'); */
  }

  function sub_act_icd_dept_old($base)/*{{{*/
  {  	
    $did = $this->get_var('did');
    $jml = $this->get_var('jml');
    $icdid = $this->get_var('icdid');

    foreach($icdid as $k => $v)
    {
      $rec['idid'] = $base->dbGetOne("select nextval('icd10_dept_idid_seq')");
      $rec['did'] = $did;
      $rec['icdid'] = $v;
		
	  if(!$v)
	  {
	  	continue;
	  }
      // check apakah ada yg sama
      $sqc = "select * from icd10_dept where did=$did and icdid=$v";
      $rc = $base->dbQuery($sqc);

      if(!$rc->EOF)
      {
        die('<script language="javascript">alert(\'Data jangan sama\');window.location.replace(\'?mod=aksi_icd_deptassign&did='.$did.'&jml='.$jml.'&act=add\');</script>');
      }

      $sql = 'select * from icd10_dept where 1=2';
      $rs = $base->dbQuery($sql);

      $sqli[] = $base->db->getInsertSql($rs,$rec);
      //$ok = $base->dbQuery($sqli);
    } // end foreach

    // start insert
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    foreach($sqli as $k => $v)
    {
      $ok = $base->dbQuery($v);
      if(!$ok)
      {
        break;
      }
    }
    
    if(!$ok)
    {
        $base->db->rollBackTrans();
        die("Insert Failed...");
    }
    else
    {
      $base->db->commitTrans();
    }
    $base->kcfg['soft_error'] = false;

    die('<script language="javascript">window.opener.location.reload();window.close();</script>');

  }/*}}}*/
  
  function sub_icd_dept_assign_act($base)/*{{{*/
  {
    $idid = $this->get_var('idid');
    $sql = "delete from icd10_dept where idid=".$idid;
    $ok = $base->dbQuery($sql);
    
    die('<script language="javascript">window.location.replace(\'?mod=icd_assign_dept&'.MYSID.'\');</script>');
  }/*}}}*/
	
}
?>
