<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');

class adm_rawat_inap extends masterdata
{
  var $tpl     = "";
  var $modname = "Administrasi Rawat Inap";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function adm_rawat_inap(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata adm_rawat_inap: no submenu '$submenu' function");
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
		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_view_adm_rawat_inap($base)/*{{{*/
	{
		//	if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('view_adm_rawat_inap.html');
			$tpl->defineDynamicBlock(array('row'));
			$tpl->defineDynamicBlock(array('riw'));
			
			$mode = $this->get_var('mode','');
			$fgid = $this->get_var('fgid',1);
			$setup = $this->get_var('setup');
			$gsetup =$base->dbgetone("Select data From configs_rs where confname = 'perhitungan_biaya_adm'");
			$sql_g = "select fgname,fgid from firm_group order by fgid";
			$rs_g = $base->dbquery($sql_g);				
					
			$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
			$periode_id = $this->get_var('periode_id',$curr_periode_id);	
			$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
				 FROM periode_tarif ORDER BY periode_start DESC";
			$rs4  = $base->dbQuery($sql4);
			
			if($mode=='edit')
			{
				$cbogroup = $rs_g->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&mode=edit&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');
				$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&mode=edit&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');		
				
				if(($gsetup=='Perkelas') || ($setup=='Perkelas'))
				{
					$kelas_chk = 'checked="checked"';
					$dispersen = 'none';
					$disperkelas = 'show';
				}
				else
				{
					$persen_chk = 'checked="checked"';
					$dispersen = 'show';
					$disperkelas = 'none';
				}	
				$gsetup = '<input name="general_s" type="radio" value="Perkelas" '.$kelas_chk.' onchange="display_kelas(this);" /> Perkelas &nbsp;&nbsp;&nbsp;&nbsp;<input name="general_s" type="radio" value="Persentasi" '.$persen_chk.' onchange="display_persen(this);"  /> Persentasi';
			}
			else
			{
				$cbogroup = $rs_g->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&'.MYSID.'\')"');
			
				$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');		
				if($gsetup=='Perkelas')
				{
					$dispersen = 'none';
					$disperkelas = 'show';
					
				}
				else
				{
					$dispersen = 'show';
					$disperkelas = 'none';
				}	
			}
			
			$tpl->Assign(array(
				'Periode' => $base->getLang('Periode'),
				'CMBPERIODE' => $cmb_periode,
				'PERIODE_ID' => $periode_id,
			));
			
//======================= START SQL Looping Untuk Perkelas ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\
			$sql = "SELECT a.*,b.tarif_adm, b.unit_cost
					FROM hotel_class a 
						LEFT JOIN adm_inap_tarif b ON a.hcid= b.hcid AND fgid = ".$fgid." AND periode_id = ".$periode_id."
					WHERE a.is_delete is not true AND a.hcid <> 0
					ORDER BY a.urutan";						
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{
				if($mode=='edit'){
					$tarif = '<input name="tarif['.$rs->fields['hcid'].']" type="text" value="'.(($rs->fields['tarif_adm']=='') ? 0 : str_replace(".00","",$rs->fields['tarif_adm'])).'" />';
					$unit_cost = '<input name="unit_cost['.$rs->fields['hcid'].']" type="text" value="'.(($rs->fields['unit_cost']=='') ? 0 : str_replace(".00","",$rs->fields['unit_cost'])).'" />';;
				}else{
					$tarif = ($rs->fields['tarif_adm']=='') ? 0 : $this->format_money2($base, $rs->fields['tarif_adm']);
					$unit_cost = ($rs->fields['unit_cost']=='' || $rs->fields['unit_cost'] == 0) ? 0 : $this->format_money2($base, $rs->fields['unit_cost']);
				}
				
				$tpl->assignDynamic('row',array(
					'VHCID'						=> $rs->fields['hcid'],
					'VKELAS'					=> $rs->fields['class_name'],
					'VTARIF'					=> $tarif,
					'VUNIT_COST'				=> $unit_cost,
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->movenext();
			}
//======================= END SQL Looping Untuk Perkelas ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\

//======================= START SQL Looping Untuk Persentasi ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\
			$sql2 = "SELECT a.afgid,b.fgid,b.fgname,c.ifirm_name, c.ifirm_id, a.is_min,a.is_max,a.harga_min,a.harga_max,a.persentasi, a.periode_id, COALESCE(a.unit_cost, 0) as unit_cost
					 FROM firm_group b 
					 		LEFT JOIN adm_firm_group_inap a ON a.fgid= b.fgid AND periode_id = ".$periode_id." 
					 		LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
					 ORDER BY b.fgid,(CASE WHEN c.ifirm_id IS NULL THEN 0 ELSE 1 END), c.ifirm_id";
			$rs2 = $base->dbquery($sql2);
			
			if($rs2->EOF)
			{
				$tpl->assignDynamic('riw','');
				$tpl->parseConcatDynamic('riw');
			}
			
			while(!$rs2->EOF)
			{
				if($mode=='edit')
				{
					$cek_min = ($rs2->fields['is_min']=='t')?'checked="checked"':'';
					$cek_max = ($rs2->fields['is_max']=='t')?'checked="checked"':'';
					$dis_minv = ($rs2->fields['is_min']=='t')?'':'disabled';
					$dis_maxv = ($rs2->fields['is_max']=='t')?'':'disabled';
					$persentasi='<input type="text" name="persentasi['.$rs2->fields['afgid'].']" value="'.$rs2->fields['persentasi'].'" size="3" maxlength="3" onchange="cek_val(this);" style="width:50"> % ';
					$hrg_min = '<input type="text" name="harga_min['.$rs2->fields['afgid'].']" id="harga_min['.$rs2->fields['afgid'].']" value="'.$rs2->fields['harga_min'].'" size="12" '.$dis_minv.' >';
					$hrg_max = '<input type="text" name="harga_max['.$rs2->fields['afgid'].']" id="harga_max['.$rs2->fields['afgid'].']" value="'.$rs2->fields['harga_max'].'" size="12" '.$dis_maxv.' >';
					$unit_cost = '<input type="text" name="unit_cost['.$rs2->fields['afgid'].']" id="unit_cost['.$rs2->fields['afgid'].']" value="'.$rs2->fields['unit_cost'].'" size="12" >';
				}
				else
				{
					$cek_min = ($rs2->fields['is_min']=='t')?'checked="checked"':'';
					$cek_max = ($rs2->fields['is_max']=='t')?'checked="checked"':'';
					$dis_min = 'disabled';
					$dis_max = 'disabled';
					$persentasi=$rs2->fields['persentasi'];
					$hrg_min = $rs2->fields['harga_min'];
					$hrg_max = $rs2->fields['harga_max'];
					$unit_cost = $rs2->fields['unit_cost'];
				}
				
				if($rs2->fields['ifirm_name']=='')
					$tambah_penjamin = "<input class=\"btn btn-small btn-primary\" name=\"tambah\" type=\"button\" onclick=\"NewWindow('?mod=adm_rawat_inap_np&cmd=adm_rawat_inap_add_penjamin&fgid=".$rs2->fields['fgid']."&periode_id=".$rs2->fields['periode_id']."&".MYSID."','paket','600','300','yes')\" value=\"".$base->getlang("Tambah Penjamin")."\" />";
				else
					$tambah_penjamin = "<input class=\"btn btn-small btn-default\" name=\"hapus\" type=\"button\" onclick=\"if(confirm('".$base->getlang('Hapus biaya administrasi rawat inap, teruskan')."?')) NewWindow('?mod=adm_rawat_inap_np&cmd=del_adm_rawat_inap_add_penjamin&afgid=".$rs2->fields['afgid']."&".MYSID."','paket','600','300','yes')\" value=\"".$base->getlang("Hapus")."\" />";;	

				$tpl->assignDynamic('riw',array(
					'VAFGID'					=> $rs2->fields['afgid'],
					'FGID_V'					=> $rs2->fields['fgid'],
					'VGROUP'					=> $rs2->fields['fgname'],
					'IFIRMID_V'					=> $rs2->fields['ifirm_id'],
					'VPENJAMIN'					=> ($rs2->fields['ifirm_name']=='') ? 'ALL' : $rs2->fields['ifirm_name'],
					'VPERSENTASI'				=> $persentasi,
					'CEK_MIN'					=> $cek_min,
					'HRG_MIN'					=> $hrg_min,
					'CEK_MAX'					=> $cek_max,
					'HRG_MAX'					=> $hrg_max,
					'VUNIT_COST'				=> $unit_cost,
					'DISMIN'					=> $dis_min,
					'DISMAX'					=> $dis_max,
					'TAMBAHPENJAMIN'			=> $tambah_penjamin,
				));
				$tpl->parseConcatDynamic('riw');
				
				$rs2->movenext();
			}
//======================= END SQL Looping Untuk Persentasi ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\
						
			$tpl->assign(array(
				'TITLE'						=> (($mode=='edit') ? 'Edit' : 'Setup').' '.$base->getLang('Tarif Administrasi Rawat Inap'),
				'General Setup'		=> $base->getLang('General Setup Administrasi Rawat Inap'),
				'VGENERAL'				=> $gsetup,
				'Firm Group'			=> $base->getLang('Tarif Grup Perusahaan'),
				'CBOGROUP'				=> $cbogroup,
				'Tarif Perkelas'	=> $base->getLang('Tarif Perkelas'),
				'KELAS'						=> $base->getLang('Nama Kelas'),
				'TARIF'						=> $base->getLang('Tarif'),
				'Simpan'					=> $base->getLang('Simpan'),
				'Batal'						=> $base->getLang('Batal'),
				'DISPEDIT'				=> ($mode=='edit') ? 'none' : '',
				'DISPSAVE'				=> ($mode=='edit') ? '' : 'none',
				'Group'					=> $base->getLang('Group Tarif'),
				'Persentasi'			=> $base->getLang('Persentasi'),
				'Minimum'				=> $base->getLang('Minimum'),
				'FMinimum'				=> $base->getLang('Nilai Minimum'),
				'Maximum'				=> $base->getLang('Maximum'),
				'FMaximum'				=> $base->getLang('Nilai Maximum'),
				'FGID'						=> $fgid,
				'DISPERCEN'					=> $dispersen,
				'DISPKELAS'					=> $disperkelas,
				'Tarif_Per_group_tarif'		=> $base->getLang('Group Per Tarif'),
				'war_val_per'				=> $base->getLang('Tidak Bisa Lebih dari 100'),
				'SID'							=> MYSID
			));
			
			$this->tpl = $tpl;
	} /*{{{*/

	function sub_act_adm_rawat_inap($base)/*{{{*/
	{
		//$base->db->debug = true;		
		
		$fgid = $this->get_var('fgid');
		$tarif = $this->get_var('tarif');
		$general_s = $this->get_var('general_s');
		$persentasi = $this->get_var('persentasi');
		$is_min = $this->get_var('is_min');
		$is_max = $this->get_var('is_max');
		$harga_min = $this->get_var('harga_min');
		$harga_max = $this->get_var('harga_max');
		$unit_cost = $this->get_var('unit_cost');
		$fgid_arr = $this->get_var('fgid_arr');
		$ifirm_id_arr = $this->get_var('ifirm_id_arr');
		
		$periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
		$base->db->beginTrans();
		
		$sqlu = "UPDATE configs_rs SET data = '".$general_s."' WHERE confname='perhitungan_biaya_adm'";
		$ok = $base->dbquery($sqlu);
		if(!ok)
		{
			$base->db->rollBackTrans();
			die('<script language="JavaScript">alert("Gagal menyimpan data.");window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&fgid='.$fgid.'&'.MYSID.'\')</script>');
		}
		
		if($general_s == 'Perkelas')
		{	
			$rs_i = $base->dbquery('SELECT * FROM adm_inap_tarif WHERE 1<>1 ');
			
			if(is_array($tarif))
			{
				foreach($tarif as $hcid => $tarif_adm)
				{
					$cek = $base->dbgetone('SELECT aitid FROM adm_inap_tarif WHERE fgid='.$fgid.' and hcid = '.$hcid.' and periode_id = '.$periode_id.'');
					
					$rec['fgid'] = $fgid;
					$rec['hcid'] = $hcid;
					$rec['tarif_adm'] = $tarif_adm;
					if($unit_cost[$hcid]=='') $rec['unit_cost'] = 0;
					else $rec['unit_cost'] = $unit_cost[$hcid];

					if($cek != '')
					{
						$rs_u = $base->dbquery('SELECT * FROM adm_inap_tarif WHERE aitid = '.$cek);
						$sqlu = $base->db->getUpdateSql($rs_u, $rec);
						
						$ok = $base->dbquery($sqlu);
					}
					else
					{
						$rec["periode_id"] 		= $periode_id;
						$rec["periode_start"] 	= $periode_start;
						$rec["is_active"]		= $is_active;
						
						$sqlu = $base->db->getInsertSql($rs_i, $rec);
						
						$ok = $base->dbquery($sqlu);
					}
					
					if(!ok)
						break;
				}
			}
		}
		else
		{
			if(is_array($persentasi))
			{
				foreach($persentasi as $afgid => $vpercent)
				{
					if($is_min[$afgid] !='t')
					{
						$is_min[$afgid] = 'f';
					}
					if($is_max[$afgid] !='t')
					{
						$is_max[$afgid] = 'f';
					}
					
					if($vpercent == '') 
					{
						$vpercent = 'null';
					}
					
					if(($harga_min[$afgid] == '') && ($is_min[$afgid] != 't'))
					{
						$harga_min[$afgid] = 'null';
					}
					else if(($harga_min[$afgid] == '') && ($is_min[$afgid] == 't'))
					{
						die("<script>alert('Nilai Minimum harus diisi!!');history.back();</script>");
					}
					
					if(($harga_max[$afgid] == '') && ($is_max[$afgid] != 't'))
					{
						$harga_max[$afgid] = 'null';
					}
					else if(($harga_max[$afgid] == '') && ($is_max[$afgid] == 't'))
					{
						die("<script>alert('Nilai Maximum harus diisi!!');history.back();</script>");
					}
					
					$myifirm_id = ($ifirm_id_arr[$afgid]=='') ? 0 : $ifirm_id_arr[$afgid];

					if($unit_cost[$afgid]=='') $myunit_cost = 0;
					else $myunit_cost = $unit_cost[$afgid];	

					$cek = $base->dbgetone('SELECT afgid FROM adm_firm_group_inap WHERE periode_id='.$periode_id.' AND fgid='.$fgid_arr[$afgid].' AND COALESCE(ifirm_id,0)='.$myifirm_id.' ');
											
					if($cek > 0)
						$base->dbQuery("UPDATE adm_firm_group_inap SET fgid={$fgid_arr[$afgid]},persentasi={$vpercent}, unit_cost = {$myunit_cost},
										is_min='{$is_min[$afgid]}',is_max='{$is_max[$afgid]}',harga_min={$harga_min[$afgid]},harga_max={$harga_max[$afgid]}
										WHERE fgid={$fgid_arr[$afgid]} AND periode_id={$periode_id} AND COALESCE(ifirm_id,0)=".$myifirm_id." ");
					else
						$base->dbQuery("INSERT INTO adm_firm_group_inap (fgid, ifirm_id, persentasi, is_min, is_max, harga_min, harga_max, unit_cost, periode_id, periode_start, is_active) 
										VALUES ({$fgid_arr[$afgid]},".$myifirm_id.",{$vpercent}, '{$is_min[$afgid]}','{$is_max[$afgid]}',{$harga_min[$afgid]},{$harga_max[$afgid]}, {$myunit_cost}, ".$periode_id.", '".$periode_start."', '".$is_active."')");
				}
			}
		}
		if($base->db->debug==true)
		{
			die('D.E.B.U.G.');				
		}		
		
		if(!ok)
		{
			$base->db->rollBackTrans();
			die('<script language="JavaScript">alert("Gagal menyimpan data.");window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&fgid='.$fgid.'&'.MYSID.'\')</script>');
		}
			
		$base->db->commitTrans();
		die('<script language="JavaScript">alert("Data telah disimpan.");window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&fgid='.$fgid.'&'.MYSID.'\')</script>');
	} /*{{{*/

	function sub_adm_rawat_inap_add_penjamin($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('adm_rawat_inap_add_penjamin.html');

		$fgid = $this->get_var('fgid');
		$periode_id = $this->get_var('periode_id');

		$groupname = $base->dbgetone("SELECT fgname FROM firm_group WHERE fgid = ".$fgid);

		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
										FROM insurance_firm a,firm_type b 
										WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid AND a.status_aktif = 't'
												AND a.end_date >= now() AND a.fgid = ".$fgid." 
										ORDER BY LOWER(a.ifirm_name)");
		$cmbpenjamin = $res_firm1->getMenu2('ifirm_id', $this->get_var('ifirm_id'), true, false, 0, 'id="ifirm_id"');

		$tpl->assign(array(
			'VFGID'			=> $fgid,
			'VPERIODE_ID'	=> $periode_id,
			'VGROUP'		=> $groupname,
			'VPENJAMIN'		=> $cmbpenjamin,
			'SID'			=> MYSID
		));

		$this->tpl = $tpl;
	} /*{{{*/

	function sub_act_adm_rawat_inap_add_penjamin($base)/*{{{*/
	{
		//$base->db->debug = true;		
		
		$periode_id		= $this->get_var('periode_id');
		$fgid 			= $this->get_var('fgid');
		$ifirm_id 		= $this->get_var('ifirm_id');
		$persentasi 	= $this->get_var('persentasi','null');
		$is_min 		= $this->get_var('is_min','f');
		$is_max 		= $this->get_var('is_max','f');
		$harga_min 		= $this->get_var('harga_min');
		$harga_max 		= $this->get_var('harga_max');
		
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
		$base->db->beginTrans();
		
		if(($harga_min == '') && ($is_min != 't'))
		{
			$harga_min = 'null';
		}
		else if(($harga_min == '') && ($is_min == 't'))
		{
			$base->db->rollBackTrans();
			die("<script>alert('Nilai Minimum harus diisi!!');history.back();</script>");
		}
		
		if(($harga_max == '') && ($is_max != 't'))
		{
			$harga_max = 'null';
		}
		else if(($harga_max == '') && ($is_max == 't'))
		{
			$base->db->rollBackTrans();
			die("<script>alert('Nilai Maximum harus diisi!!');history.back();</script>");
		}
		
		$cek = $base->dbgetone('SELECT afgid FROM adm_firm_group_inap WHERE periode_id='.$periode_id.' AND fgid='.$fgid.' AND ifirm_id='.$ifirm_id.' ');
								
		if($cek > 0)
			$base->dbQuery("UPDATE adm_firm_group_inap 
							SET persentasi 	={$persentasi},
								is_min 		='{$is_min}',
								is_max 		='{$is_max}',
								harga_min 	={$harga_min},
								harga_max	={$harga_max}
							WHERE afgid = ".$cek);
		else
			$base->dbQuery("INSERT INTO adm_firm_group_inap (fgid, ifirm_id, persentasi, is_min, is_max, harga_min, harga_max, periode_id, periode_start, is_active) 
							VALUES ({$fgid},{$ifirm_id},{$persentasi}, '{$is_min}','{$is_max}',{$harga_min},{$harga_max}, ".$periode_id.", '".$periode_start."', '".$is_active."')");
	
		if($base->db->debug==true)
		{
			$base->db->rollBackTrans();
			die('D.E.B.U.G.');				
		}		
		
		if(!ok)
		{
			$base->db->rollBackTrans();
			die('<script language="JavaScript">alert("Gagal menyimpan data.");window.close();window.opener.location.reload();</script>');
		}
			
		$base->db->commitTrans();
		die('<script language="JavaScript">alert("Data telah disimpan.");window.close();window.opener.location.reload();</script>');
	} /*{{{*/

	function sub_del_adm_rawat_inap_add_penjamin($base)/*{{{*/
	{
		$afgid = $this->get_var('afgid');
		$ok = $base->dbquery("DELETE FROM adm_firm_group_inap WHERE afgid = ".$afgid);

		if(!ok)
			$msg = $base->getlang('Data GAGAL dihapus');
		else
			$msg = $base->getlang('Data telah dihapus');

		die('<script language="JavaScript">alert("'.$msg.'.");window.close();window.opener.location.reload();</script>');
	} /*{{{*/

	//Edit By Zuly
	function sub_view_adm_rawat_inap_old($base)/*{{{*/
	{
			$tpl = $base->_get_tpl('view_adm_rawat_inap.html');
			$tpl->defineDynamicBlock(array('row'));
			$tpl->defineDynamicBlock(array('riw'));
			
			$mode = $this->get_var('mode','');
			$fgid = $this->get_var('fgid',1);
			$setup = $this->get_var('setup');
			$gsetup =$base->dbgetone("Select data From configs_rs where confname = 'perhitungan_biaya_adm'");
			$sql_g = "select fgname,fgid from firm_group order by fgid";
			$rs_g = $base->dbquery($sql_g);				
					
			$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
			$periode_id = $this->get_var('periode_id',$curr_periode_id);	
			$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
				 FROM periode_tarif ORDER BY periode_start DESC";
			$rs4  = $base->dbQuery($sql4);
			
			if($mode=='edit')
			{
				$cbogroup = $rs_g->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&mode=edit&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');
				$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&mode=edit&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');		
				
				if(($gsetup=='Perkelas') || ($setup=='Perkelas'))
				{
					$kelas_chk = 'checked="checked"';
					$dispersen = 'none';
					$disperkelas = 'show';
				}
				else
				{
					$persen_chk = 'checked="checked"';
					$dispersen = 'show';
					$disperkelas = 'none';
				}	
				$gsetup = '<input name="general_s" type="radio" value="Perkelas" '.$kelas_chk.' onchange="display_kelas(this);" /> Perkelas &nbsp;&nbsp;&nbsp;&nbsp;<input name="general_s" type="radio" value="Persentasi" '.$persen_chk.' onchange="display_persen(this);"  /> Persentasi';
			}
			else
			{
				$cbogroup = $rs_g->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&'.MYSID.'\')"');
			
				$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');		
				if($gsetup=='Perkelas')
				{
					$dispersen = 'none';
					$disperkelas = 'show';
					
				}
				else
				{
					$dispersen = 'show';
					$disperkelas = 'none';
				}	
			}
			
			$tpl->Assign(array(
				'Periode' => $base->getLang('Periode'),
				'CMBPERIODE' => $cmb_periode,
				'PERIODE_ID' => $periode_id,
			));
			
//======================= START SQL Looping Untuk Perkelas ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\
			$sql = "SELECT a.*,b.tarif_adm 
					FROM hotel_class a 
						LEFT JOIN adm_inap_tarif b ON a.hcid= b.hcid AND fgid = ".$fgid." AND periode_id = ".$periode_id."
					WHERE a.is_delete is not true AND a.hcid <> 0
					ORDER BY a.urutan";						
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{
				if($mode=='edit')
					$tarif = '<input name="tarif['.$rs->fields['hcid'].']" type="text" value="'.(($rs->fields['tarif_adm']=='') ? 0 : str_replace(".00","",$rs->fields['tarif_adm'])).'" />';
				else
					$tarif = ($rs->fields['tarif_adm']=='') ? 0 : $this->format_money2($base, $rs->fields['tarif_adm']);
				
				$tpl->assignDynamic('row',array(
					'VHCID'						=> $rs->fields['hcid'],
					'VKELAS'					=> $rs->fields['class_name'],
					'VTARIF'					=> $tarif,
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->movenext();
			}
//======================= END SQL Looping Untuk Perkelas ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\

//======================= START SQL Looping Untuk Persentasi ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\
			$sql2 = "SELECT a.afgid,b.fgid,b.fgname,a.is_min,a.is_max,a.harga_min,a.harga_max,a.persentasi
					FROM firm_group b LEFT JOIN adm_firm_group_inap a ON a.fgid= b.fgid AND periode_id = ".$periode_id."
					ORDER BY a.afgid";						
			$rs2 = $base->dbquery($sql2);
			
			if($rs2->EOF)
			{
				$tpl->assignDynamic('riw','');
				$tpl->parseConcatDynamic('riw');
			}
			
			while(!$rs2->EOF)
			{
				if($mode=='edit')
				{
					$cek_min = ($rs2->fields['is_min']=='t')?'checked="checked"':'';
					$cek_max = ($rs2->fields['is_max']=='t')?'checked="checked"':'';
					$dis_minv = ($rs2->fields['is_min']=='t')?'':'disabled';
					$dis_maxv = ($rs2->fields['is_max']=='t')?'':'disabled';
					$persentasi='<input type="text" name="persentasi['.$rs2->fields['afgid'].']" value="'.$rs2->fields['persentasi'].'" size="3" maxlength="3" onchange="cek_val(this);" style="width:50"> % ';
					$hrg_min = '<input type="text" name="harga_min['.$rs2->fields['afgid'].']" id="harga_min['.$rs2->fields['afgid'].']" value="'.$rs2->fields['harga_min'].'" size="12" '.$dis_minv.' >';
					$hrg_max = '<input type="text" name="harga_max['.$rs2->fields['afgid'].']" id="harga_max['.$rs2->fields['afgid'].']" value="'.$rs2->fields['harga_min'].'" size="12" '.$dis_maxv.' >';
				}
				else
				{
					$cek_min = ($rs2->fields['is_min']=='t')?'checked="checked"':'';
					$cek_max = ($rs2->fields['is_max']=='t')?'checked="checked"':'';
					$dis_min = 'disabled';
					$dis_max = 'disabled';
					$persentasi=$rs2->fields['persentasi'];
					$hrg_min = $rs2->fields['harga_min'];
					$hrg_max = $rs2->fields['harga_max'];
				}
				
				$tpl->assignDynamic('riw',array(
					'VAFGID'					=> $rs2->fields['afgid'],
					'FGID_V'					=> $rs2->fields['fgid'],
					'VGROUP'					=> $rs2->fields['fgname'],
					'VPERSENTASI'				=> $persentasi,
					'CEK_MIN'					=> $cek_min,
					'HRG_MIN'					=> $hrg_min,
					'CEK_MAX'					=> $cek_max,
					'HRG_MAX'					=> $hrg_max,
					'DISMIN'					=> $dis_min,
					'DISMAX'					=> $dis_max,
				));
				$tpl->parseConcatDynamic('riw');
				
				$rs2->movenext();
			}
//======================= END SQL Looping Untuk Persentasi ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\
						
			$tpl->assign(array(
				'TITLE'						=> (($mode=='edit') ? 'Edit' : 'Setup').' '.$base->getLang('Tarif Administrasi Rawat Inap'),
				'General Setup'		=> $base->getLang('General Setup Administrasi Rawat Inap'),
				'VGENERAL'				=> $gsetup,
				'Firm Group'			=> $base->getLang('Tarif Grup Perusahaan'),
				'CBOGROUP'				=> $cbogroup,
				'Tarif Perkelas'	=> $base->getLang('Tarif Perkelas'),
				'KELAS'						=> $base->getLang('Nama Kelas'),
				'TARIF'						=> $base->getLang('Tarif'),
				'Simpan'					=> $base->getLang('Simpan'),
				'Batal'						=> $base->getLang('Batal'),
				'DISPEDIT'				=> ($mode=='edit') ? 'none' : '',
				'DISPSAVE'				=> ($mode=='edit') ? '' : 'none',
				'Group'					=> $base->getLang('Group Tarif'),
				'Persentasi'			=> $base->getLang('Persentasi'),
				'Minimum'				=> $base->getLang('Minimum'),
				'FMinimum'				=> $base->getLang('Nilai Minimum'),
				'Maximum'				=> $base->getLang('Maximum'),
				'FMaximum'				=> $base->getLang('Nilai Maximum'),
				'FGID'						=> $fgid,
				'DISPERCEN'					=> $dispersen,
				'DISPKELAS'					=> $disperkelas,
				'Tarif_Per_group_tarif'		=> $base->getLang('Group Per Tarif'),
				'war_val_per'				=> $base->getLang('Tidak Bisa Lebih dari 100'),
				'SID'							=> MYSID
			));
			
			$this->tpl = $tpl;
	} /*{{{*/
	
	
	function sub_act_adm_rawat_inap_old($base)/*{{{*/
	{
		#$base->db->debug = true;		
		
		$fgid = $this->get_var('fgid');
		$tarif = $this->get_var('tarif');
		$general_s = $this->get_var('general_s');
		$persentasi = $this->get_var('persentasi');
		$is_min = $this->get_var('is_min');
		$is_max = $this->get_var('is_max');
		$harga_min = $this->get_var('harga_min');
		$harga_max = $this->get_var('harga_max');
		$fgid_arr = $this->get_var('fgid_arr');
		
		$periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
		$base->db->beginTrans();
		
		$sqlu = "UPDATE configs_rs SET data = '".$general_s."' WHERE confname='perhitungan_biaya_adm'";
		$ok = $base->dbquery($sqlu);
		if(!ok)
		{
			$base->db->rollBackTrans();
			die('<script language="JavaScript">alert("Gagal menyimpan data.");window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&fgid='.$fgid.'&'.MYSID.'\')</script>');
		}
		
		if($general_s == 'Perkelas')
		{	
			$rs_i = $base->dbquery('SELECT * FROM adm_inap_tarif WHERE 1<>1 ');
			
			if(is_array($tarif))
			{
				foreach($tarif as $hcid => $tarif_adm)
				{
					$cek = $base->dbgetone('SELECT aitid FROM adm_inap_tarif WHERE fgid='.$fgid.' and hcid = '.$hcid.' and periode_id = '.$periode_id.'');
					
					$rec['fgid'] = $fgid;
					$rec['hcid'] = $hcid;
					$rec['tarif_adm'] = $tarif_adm;
					
					if($cek != '')
					{
						$rs_u = $base->dbquery('SELECT * FROM adm_inap_tarif WHERE aitid = '.$cek);
						$sqlu = $base->db->getUpdateSql($rs_u, $rec);
						
						$ok = $base->dbquery($sqlu);
					}
					else
					{
						$rec["periode_id"] 		= $periode_id;
						$rec["periode_start"] 	= $periode_start;
						$rec["is_active"]		= $is_active;
						
						$sqlu = $base->db->getInsertSql($rs_i, $rec);
						
						$ok = $base->dbquery($sqlu);
					}
					
					if(!ok)
						break;
				}
			}
		}
		else
		{
			if(is_array($persentasi))
			{
				foreach($persentasi as $afgid => $vpercent)
				{
					if($is_min[$afgid] !='t')
					{
						$is_min[$afgid] = 'f';
					}
					if($is_max[$afgid] !='t')
					{
						$is_max[$afgid] = 'f';
					}
					
					if($vpercent == '') 
					{
						$vpercent = 'null';
					}
					
					if(($harga_min[$afgid] == '') && ($is_min[$afgid] != 't'))
					{
						$harga_min[$afgid] = 'null';
					}
					else if(($harga_min[$afgid] == '') && ($is_min[$afgid] == 't'))
					{
						die("<script>alert('Nilai Minimum harus diisi!!');history.back();</script>");
					}
					
					if(($harga_max[$afgid] == '') && ($is_max[$afgid] != 't'))
					{
						$harga_max[$afgid] = 'null';
					}
					else if(($harga_max[$afgid] == '') && ($is_max[$afgid] == 't'))
					{
						die("<script>alert('Nilai Maximum harus diisi!!');history.back();</script>");
					}
					
					$cek = $base->dbgetone('SELECT afgid FROM adm_firm_group_inap WHERE fgid='.$fgid_arr[$afgid].' ');
											
					if($cek > 0)
						$base->dbQuery("UPDATE adm_firm_group_inap SET fgid={$fgid_arr[$afgid]},persentasi={$vpercent},
										is_min='{$is_min[$afgid]}',is_max='{$is_max[$afgid]}',harga_min={$harga_min[$afgid]},harga_max={$harga_max[$afgid]}
										WHERE fgid={$fgid_arr[$afgid]} AND periode_id={$periode_id} ");
					else
						$base->dbQuery("INSERT INTO adm_firm_group_inap (fgid, persentasi, is_min, is_max, harga_min, harga_max, periode_id, periode_start, is_active) 
										VALUES ({$fgid_arr[$afgid]},{$vpercent}, '{$is_min[$afgid]}','{$is_max[$afgid]}',{$harga_min[$afgid]},{$harga_max[$afgid]}, ".$periode_id.", '".$periode_start."', '".$is_active."')");
				}
			}
		}
		if($base->db->debug==true)
		{
			die('D.E.B.U.G.');				
		}		
		
		if(!ok)
		{
			$base->db->rollBackTrans();
			die('<script language="JavaScript">alert("Gagal menyimpan data.");window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&fgid='.$fgid.'&'.MYSID.'\')</script>');
		}
			
		$base->db->commitTrans();
		die('<script language="JavaScript">alert("Data telah disimpan.");window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&fgid='.$fgid.'&'.MYSID.'\')</script>');
	} /*{{{*/
	//End OF Edit By Zuly
}

?>

