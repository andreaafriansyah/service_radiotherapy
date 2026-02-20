<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2004-10-10
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class persalinan extends Modules
{
  var $tpl     = "";
  var $modname = "Persalinan";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function persalinan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("persalinan: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie(".$persalinan: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/persalinan_fl.png');
    $this->tpl =& $tpl;
	}/*}}}*/

 	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/

	function sub_persalinan_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
		$tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));
    $menus = array(
					$base->getLang('Persalinan Jenis') => '?mod=persalinan_jenis&' . SID,
     			$base->getLang('Persalinan Tarif') => '?mod=persalinan_tarif&' . SID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
		//else return $this->sub_view_flow($base);
	}/*}}}*/

	//-- List tipe persalinan --//
	function sub_persalinan_tipe($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('persalinan_tipe.html');
		$tpl->defineDynamicBlock('row');
		
		$tpl->assign(array(
			'TITLE_PERSALINAN' =>  $base->getLang('Tipe Persalinan'), 
			'SID'				=> MYSID
		));
		
		$sql = "Select * from ob_tipe order by obtid ";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9"> '.$base->getLang('DATA KOSONG').' </td></tr>');
		
		$no = 1;
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO' 			=> $no++,
				'VTIPE'			=> $rs->fields['ob_tipe_name'],
				'VPERSEN'		=> $rs->fields['persen'],
				'VPERSALINAN'	=> ($rs->fields['is_operator']=='t') ? '<img src="images/icon/approved.gif">' : '',
				'VANASTESI'		=> ($rs->fields['is_anastesi']=='t') ? '<img src="images/icon/approved.gif">' : '',
				'VPEDIATRIC'	=> ($rs->fields['is_pediatric']=='t') ? '<img src="images/icon/approved.gif">' : '',
				'VKAMAR'		=> ($rs->fields['is_room']=='t') ? '<img src="images/icon/approved.gif">' : '',
				'VOBSERVASI'	=> ($rs->fields['is_observasi']=='t') ? '<img src="images/icon/approved.gif">' : '',
				'OBTID'			=> $rs->fields['obtid'], 
				'SID'			=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	//-- List tipe persalinan --//
	function sub_persalinan_tipe_edit($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('persalinan_tipe_edit.html');
		
		$act = $this->get_var('act');
		$obtid = $this->get_var('obtid');
		
		$tpl->assign(array(
			'TITLE'				=> $base->getLang('Tipe Persalinan'), 
			'ACT'				=> $act,
			'SID'				=> MYSID
		));
		
		if($act=='edit')		
		{
			$sql = "Select * from ob_tipe where obtid = ".$obtid;
			$rs = $base->dbquery($sql);
						
			$ob_tipe_name	= $rs->fields['ob_tipe_name'];
			$persen			= $rs->fields['persen'];
			$is_operator	= $rs->fields['is_operator'];
			$is_anastesi	= $rs->fields['is_anastesi'];
			$is_pediatric	= $rs->fields['is_pediatric'];
			$is_room		= $rs->fields['is_room'];
			$is_observasi	= $rs->fields['is_observasi'];

			$persen_operator	= $rs->fields['persen_operator'];
			$persen_anastesi	= $rs->fields['persen_anastesi'];
			$persen_pediatric	= $rs->fields['persen_pediatric'];
			$persen_room		= $rs->fields['persen_room'];
			$persen_observasi	= $rs->fields['persen_observasi'];
			$obtid			= $rs->fields['obtid'];
		}
		
		$tpl->assign(array(
			'VTIPE'			=> $ob_tipe_name, 
			'VPERSEN'		=> ($persen=='') ? '0' : $persen,
			'VPERSENOPERATOR'	=> $rs->fields['persen_operator'],
			'VPERSENANASTESI'	=> $rs->fields['persen_anastesi'],
			'VPERSENPEDIATRIC'	=> $rs->fields['persen_pediatric'],
			'VPERSENROOM'		=> $rs->fields['persen_room'],
			'VPERSENOBSERVASI'	=> $rs->fields['persen_observasi'],
			'CHKOP'			=> ($is_operator=='t') ? 'checked' : '',
			'CHKANAS'		=> ($is_anastesi=='t') ? 'checked' : '',
			'CHKPEDIATRIC'	=> ($is_pediatric=='t') ? 'checked' : '',
			'CHKKAMAR'		=> ($is_room=='t') ? 'checked' : '',
			'CHKOBSERVASI'	=> ($is_observasi=='t') ? 'checked' : '',
			'OBTID'			=> $obtid, 
			'SID'			=> MYSID,
		));
			
		$this->tpl = $tpl;
	}/*}}}*/
	
	//-- List tipe persalinan --//
	function sub_persalinan_tipe_edit_act($base)/*{{{*/
	{				
		$act 			= $this->get_var('act');		
		$obtid 			= $this->get_var('obtid');
		$ob_tipe_name 	= $this->get_var('ob_tipe_name');
		$persentase 	= $this->get_var('persentase','0');
		$is_operator 	= $this->get_var('is_operator','f');
		$is_anastesi 	= $this->get_var('is_anastesi','f'); 
		$is_pediatric 	= $this->get_var('is_pediatric','f');
		$is_room 		= $this->get_var('is_room','f');
		$is_observasi 	= $this->get_var('is_observasi','f');
		$persen_operator 	= ($is_operator=='f') ?'0' : $this->get_var('persen_operator','0');
		$persen_anastesi 	= ($is_anastesi=='f') ?'0' : $this->get_var('persen_anastesi','f'); 
		$persen_pediatric 	= ($is_pediatric=='f') ?'0' : $this->get_var('persen_pediatric','0');
		$persen_room 		= ($is_room=='f') ?'0' : $this->get_var('persen_room','0');
		$persen_observasi 	= ($is_observasi=='f') ?'0' : $this->get_var('persen_observasi','0');
		
		if($act == 'tambah')
		{
			$sql = "INSERT INTO ob_tipe (ob_tipe_name, is_operator, is_anastesi, is_pediatric, is_room, is_observasi,persen_operator, persen_anastesi, persen_pediatric, persen_room, persen_observasi)
					VALUES ('".$ob_tipe_name."','".$is_operator."','".$is_anastesi."','".$is_pediatric."','".$is_room."','".$is_observasi."','".$persen_operator."','".$persen_anastesi."','".$persen_pediatric."','".$persen_room."','".$persen_observasi."') ";
		}
		
		if($act == 'edit')
		{
			$sql = "UPDATE ob_tipe 
					SET ob_tipe_name = '".$ob_tipe_name."', 
						--persen = '".$persentase."', 
						is_operator = '".$is_operator."', 
						is_anastesi = '".$is_anastesi."', 
						is_pediatric = '".$is_pediatric."', 
						is_room = '".$is_room."', 
						is_observasi = '".$is_observasi."',
						persen_operator = '".$persen_operator."', 
						persen_anastesi = '".$persen_anastesi."', 
						persen_pediatric = '".$persen_pediatric."', 
						persen_room = '".$persen_room."', 
						persen_observasi = '".$persen_observasi."'
					WHERE obtid= ".$obtid;
		}
		
		$ok = $base->dbquery($sql);
		
		if($ok) 
			die("<script>window.location.replace('?mod=persalinan_tipe&cmd=persalinan_tipe');</script>"); 
		else
			die("<script>alert('Gagal Simpan Data');window.location.replace('?mod=persalinan_tipe&cmd=persalinan_tipe');</script>");
		
	}/*}}}*/
	
	//-- List jenis persalinan --//
	function sub_persalinan_jenis($base)/*{{{*/
	{
		#$base->db->debug=true;
		$tpl = $base->_get_tpl('persalinan_jenis.html');
		$tpl->DefineDynamicBlock('persalinan');

		$pid_user=$_SESSION["userdata"]->pid;
		
		if($pid_user == 1)
		{
			$sql_hc = "select class_name,hcid from hotel_class order by hcid";
			$rs_hc = $base->dbquery($sql_hc);			
			$cmb_hc = $rs_hc->getmenu2('hcid',$rs->fields['hcid'],false,false,0,' id="hcid" class="textbox"');	
			$tpl->assign('HCID',$cmb_hc);
			$tpl->assign('DISPLAY_D','show;');
		}
		else
		{
			$tpl->assign('DISPLAY_D','none;');
			$tpl->assign('HCID','');
		}
		$sql_cb = "select fgname,fgid from firm_group order by fgid";
		$rs_cb = $base->dbquery($sql_cb);			
		$cmb = $rs_cb->getmenu2('fgid',$rs->fields['fgid'],false,false,0,' id="fgid" class="textbox"');	
		$tpl->assign('CBFGID',$cmb);
		
		$sql_cb = "select ttname,ttid from tariff_type order by ttname ";
		$rs_cb = $base->dbquery($sql_cb);			
		$cmb = $rs_cb->getmenu2('ttid',$rs->fields['ttid'],false,false,0,' id="ttid" class="textbox"');	
		$tpl->assign('CBTTID',$cmb);

		$nm_tdkn = $this->get_var('nm_tdkn','');
		$status = $this->get_var("status", 'f');
		$this->_static_vars_persalinan_jenis($tpl,$base);
		
		
		$sqlAdd = "";
		if($nm_tdkn!='') $sqlAdd .= "AND nama ILIKE '%$nm_tdkn%'";


		if($status!='x') $sqlAdd .= "AND is_del = '".$status."'";

		//NEW TASK :: Standarisasi nama dan fitur tombol ketika hapus atau nonaktif master data
		//RUBAH YA VPERSALINANYA HILANGKAN IS DEL NYA AGAR TETAP MUNCUL
		//$sql	= "SELECT * FROM persalinan_jenis order by pjid";
		$sql = "SELECT 	a.nama,a.pjid, a.tdkcode,a.is_del
				FROM 	vpersalinan_jenis a
				WHERE 	1=1 $sqlAdd 
					/*a.pjid in(SELECT pjid FROM vpersalinan_tarif)*/
				ORDER BY a.nama";
		$rs		= $base->dbQuery($sql);
		//print_r("<pre>$sql</pre>");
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
		
		$num = ($this->Q['row'])*20;
		$no = '1';

		if($rs->EOF)
		{
			$tpl->assign('persalinan','');
		}
		while(!$rs->EOF)
		{
			$dp = new dateparse;
	        if($rs->fields['pjid'] !=''){
	            $user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, poly_tdk_tarif b where a.pid=b.modify_id AND b.ptiid=".$rs->fields['pjid']." ORDER BY b.modify_time DESC LIMIT 1");
	            $tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
	            $history_edit = $user_edit->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
	        }
			$tpl->assignDynamic('persalinan',array(
				'VNO' 				=>$no+$num,
				'VCODE' 	=>$rs->fields['tdkcode'],
				'VNAMA_PERSALINAN' 	=>$rs->fields['nama'],
				//NEW TASK :: Standarisasi nama dan fitur tombol ketika hapus atau nonaktif master data
				'VBG'	=> $rs->fields['is_del'] == 't' ? '#ffb0b0' : '',
				'HAPUS'	=> $rs->fields['is_del'] == 't' ? 'AKTIF' : 'NONAKTIF',
				'aksi'	=> $rs->fields['is_del'] == 't' ? 'f' : 't',
				//NEW TASK :: Standarisasi nama dan fitur tombol ketika hapus atau nonaktif master data
				'EDIT'				=>$base->getLang('Edit'),
				// 'HAPUS'				=>$base->getLang('Delete'),
				'VPJID' 			=>$rs->fields['pjid'],
				'VHISTORY_EDIT' 	=>$user_edit->fields['modify_time'] !='' ? $history_edit : '',
				'hapus'				=> $base->getLang('Hapus tindakan')."  ".$rs->fields['nama']."?",
			));
			$tpl->parseConcatDynamic('persalinan');
			$rs->moveNext();
			$no++;
		}

		if ($this->page_msg != "")
		{
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else
		{
			$tpl->assign('ERRORMSG', '');
		}

		$rst = $base->dbQuery("SELECT 'All','x' UNION ALL SELECT 'Aktif','f' UNION ALL SELECT 'Nonaktif','t'");
		$CBSTATUS =  $rst->getMenu2('status',$status,false,false,0, 'id="status" class="textbox"');
		$tpl->assign('CBSTATUS',$CBSTATUS);
		
		$tpl->assign('VNM_TDKN',$nm_tdkn);

		$this->tpl = $tpl;
	}/*}}}*/

  	//-- Entry / Edit jenis persalinan --//
	function sub_persalinan_jenis_add ($base) /*{{{*/
	{
	    $tpl = $base->_get_tpl('persalinan_jenis_add.html');

	    $this->_static_vars_persalinan_jenis($tpl, $base);
	    $pjid = @intval($this->get_var('pjid'));

	    $sql = "SELECT * FROM vpersalinan_jenis WHERE pjid = ".$pjid;
	    $rs = $base->dbQuery($sql);

		$sql_cb = "SELECT subname, ptsid FROM poly_tdk_sub WHERE did = 107";
		$rs_cb = $base->dbQuery($sql_cb);
		$cmb = $rs_cb->GetMenu2('ptsid', $rs->fields['ptsid'], false, false, 0, 'class="textbox" id="ptsid"');

		//echo $rs->fields['ptsid'];

		$tpl->assign(array(
			'SUB_TDK'	=> 'Sub Tindakan',
			'VCODE'		=> $rs->fields['tdkcode'],
			'VSUB' 		=> $cmb
		));

	    if ($pjid != '')
	    	$tpl->assign('TAMBAH', 'Edit');

		if ($rs->EOF)
		{
			$tpl->assign(array(
				'VJENIS'		=> '',
				'VDOK_SHARE'	=> '',
				'VPJID' 		=> '',
				'Dokter'		=> $base->getLang('dokter'),
			));
		}

		if (!$rs->EOF)
		{
			$tpl->assign(array(
				'VCODE' 		=> $rs->fields['tdkcode'],
				'VJENIS' 		=> $rs->fields['nama'],
				'VDOK_SHARE'	=> $rs->fields['doctor_share'],
				'VPJID' 		=> $pjid
			));
		}

		if ($this->page_msg != "")
			$tpl->assign('ERRORMSG', $this->page_msg);
		else
			$tpl->assign('ERRORMSG', '');

		$this->tpl = $tpl;
	} /*}}}*/

  	//-- jenis persalinan Action form--//
	function sub_persalinan_jenis_act ($base) /*{{{*/
	{
		// $base->db->debug = true;

		$pjid = @intval($this->get_var('pjid'));
		$action = $this->get_var('action');
      	$kode = $this->get_var('kode');
      	$ptsid = $this->get_var('ptsid');
      	$aksi = $this->get_var('aksi');//NEW TASK :: Standarisasi nama dan fitur tombol ketika hapus atau nonaktif master data
      	$userid = $_SESSION['userdata']->pid;

		$record['ptsid'] 		= $ptsid;
		$record['tdkcode'] 		= $kode;
		$record['tdkname'] 		= $this->P['jenis'];
		$record['billname'] 	= $this->P['jenis'];
		$record['create_id'] 	= $userid;
		$record['modify_id']	= $userid;

		// Detail Sub
		$record2['ptsid'] 		= $ptsid;
		$record2['create_id']	= $userid;
		$record2['modify_id']	= $userid;

      	if ($pjid == '') // add
		{
			$sql = "SELECT * FROM poly_tdk_list WHERE 1 = 2";
			$rs = $base->db->Execute($sql);
			$sql_add = $base->db->GetInsertSQL($rs, $record);

			$base->kcfg['soft_error'] = true;
			$rs = $base->dbQuery($sql_add);

			if ($rs)
			{
				$record2['ptiid'] = $base->dbGetOne("SELECT CURRVAL('poly_tdk_list_ptiid_seq')");

				$sql = "SELECT * FROM poly_tdk_list_sub WHERE 1 = 2";
				$rs = $base->db->Execute($sql);
				$sql_add = $base->db->GetInsertSQL($rs, $record2);
				$rs = $base->dbQuery($sql_add);
			}
		}

		if ($pjid != '' && $action == 'Edit') // edit
		{
			$sql = "SELECT * FROM poly_tdk_list WHERE ptiid = ".$pjid;
			$rs  = $base->db->Execute($sql);
			$sql_edit = $base->db->GetUpdateSQL($rs, $record);

			if ($sql_edit != '')
			{
				$base->kcfg['soft_error'] = true;
				$rs = $base->dbQuery($sql_edit);
			}

			if ($rs)
			{
				$sql = "DELETE FROM poly_tdk_list_sub WHERE ptiid = ".$pjid;
				$rs = $base->db->Execute($sql);

				if ($rs)
				{
					$record2['ptiid'] = $pjid;

					$sql = "SELECT * FROM poly_tdk_list_sub WHERE 1 = 2";
					$rs = $base->db->Execute($sql);
					$sql = $base->db->GetInsertSQL($rs, $record2);
					$rs = $base->dbQuery($sql);
				}
			}
		}

		if ($pjid != ''  && $action == 'delete') // delete
		{
			//NEW TASK :: Standarisasi nama dan fitur tombol ketika hapus atau nonaktif master data
			$sql_del = "UPDATE poly_tdk_list SET is_del = '".$aksi."' WHERE ptiid = ".$pjid;
			//$sql_del = "UPDATE poly_tdk_list SET is_del = 't' WHERE ptiid = ".$pjid;

			$base->kcfg['soft_error'] = true;
			$rs_del = $base->dbQuery($sql_del);

			if ($rs_del == FALSE)
			{
				$this->page_msg = $base->getLang('Data tidak bisa di hapus, berhubungan dengan data lain ! ');
				return $this->sub_persalinan_jenis($base);
			}

			return $this->sub_persalinan_jenis($base);
		}

		$base->kcfg['soft_error'] = false;

		if (!$rs)
		{
			$this->page_msg = $base->getLang('Kesalahan pengisian data ! '). $base->db->errormsg();
			return $this->sub_persalinan_jenis_add($base);
		}

		die('<script>
				window.opener.location.reload();
				window.close();
			</script>');
	} /*}}}*/

  //-- List tarif persalinan --//
	function sub_persalinan_tarif($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('persalinan_tarif.html');
			$tpl->DefineDynamicBlock('persalinan');
			$this->_static_vars_persalinan_tarif($tpl,$base);
			$key = $this->get_var('key');
			$is_doctor = $this->get_var('is_doctor');						
			$rd = $base->dbQuery("select '".$base->getLang('Dokter')."', 't' union select '".$base->getLang('Bidan')."', 'f'");
			$ditangani = $rd->getMenu2('is_doctor', $is_doctor, true, false, 0, 'class="textbox"');
			$tpl->assign(array('DTGN'	=>	$ditangani, 'key'	=>	$key));

			$sql	= "SELECT a.*,b.nama,c.class_name FROM vpersalinan_tarif a,vpersalinan_jenis b,hotel_class c 
							 WHERE a.pjid=b.pjid AND a.hcid=c.hcid ";
			$sql 	.= ($is_doctor!='')?" and a.is_doctor='".$is_doctor."'":"";
			$sql	.= ($key!='')?" and ((lower(b.nama) like '%%".$key."%%') or (lower(c.class_name) like '%%".$key."%%')) ":"";
			$sql	.= " order by prstid";				
			$rs		= $base->dbQuery($sql);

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
			
			$num = ($this->Q['row'])*15;
			$no = '1';

			if($rs->EOF)
			{
				$tpl->assign('persalinan','');
			}
			while(!$rs->EOF)
			{
				($rs->fields['tarif_jasa'] != '0')? $tarif_jasa = $this->format_money($base,$rs->fields['tarif_jasa']) : $tarif_jasa = '-';
				($rs->fields['tarif_jasa_p'] != '0')? $tarif_jasa_p = $this->format_money($base,$rs->fields['tarif_jasa_p']) : $tarif_jasa_p = '-';
				($rs->fields['tarif_kamar'] != '0')? $tarif_kamar = $this->format_money($base,$rs->fields['tarif_kamar']):$tarif_kamar ='-';
				($rs->fields['tarif_kamar_p'] != '0')? $tarif_kamar_p = $this->format_money($base,$rs->fields['tarif_kamar_p']):$tarif_kamar_p ='-';
				($rs->fields['is_doctor'] == 't')? $ditangani = $base->getLang('Dokter') : $ditangani = $base->getLang('Bidan'); 
				
        $tpl->assignDynamic('persalinan',array(
												'VNO' =>$no+$num,
												'VNAMA_PERSALINAN'		=>$rs->fields['nama'],
												'VNAMA_CLASS'		=>$rs->fields['class_name'],
												'VDITANGANI' => $ditangani,
												'VTARIF_JASA'		=>$tarif_jasa,
												'VTARIF_JASA_P'		=>$tarif_jasa_p,
												'VTARIF_KAMAR' =>$tarif_kamar,
												'VTARIF_KAMAR_P' =>$tarif_kamar_p,
												'EDIT'		=>$base->getLang('Edit'),
												'HAPUS'		=>$base->getLang('Delete'),
												'VPJID'	=>$rs->fields['pjid'],
												'VHCID'	=>$rs->fields['hcid'],
												'VPRSTID' =>$rs->fields['prstid']
											));
				$tpl->parseConcatDynamic('persalinan');
				$rs->moveNext();
				$no++;
			}

			$this->tpl = $tpl;
		}/*}}}*/

  //-- Entry / Edit tarif persalinan --//
	function sub_persalinan_tarif_add($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('persalinan_tarif_add.html');
    $this->_static_vars_persalinan_tarif($tpl,$base);
    $hcid  = @intval($this->get_var('hcid'));
    $pjid  = @intval($this->get_var('pjid'));
    $prstid = @intval($this->get_var('prstid'));
    
    $sql_jenis ="select nama,pjid from vpersalinan_jenis order by pjid";
    $rs = $base->dbquery($sql_jenis);
    $tpl->assign('VPERSALINAN_JENIS',$rs->getmenu2('pjid',$pjid,true,false,0,'class="textbox"'));
    
    $sql_jenis ="select class_name,hcid from hotel_class order by hcid";
    $rs2 = $base->dbquery($sql_jenis);
    $tpl->assign('VHOTEL_CLASS',$rs2->getmenu2('hcid',$hcid,true,false,0,'style="width:140" class="textbox"'));
    
    $sql5 = "select gmtcode||' '||gmtdesc as gmtdesc,gmtid from gl_master_trans order by gmtcode";
    $rs5 = $base->dbquery($sql5);
    
    if($prstid != '')
    {
      $tpl->assign(array(
            'TAMBAH'	=>$base->getLang('Edit Tarif'),
            'VEDIT'		=>'edit'
            ));
    }


			$sql = "SELECT * FROM vpersalinan_tarif WHERE prstid='$prstid'";
			$rs  = $base->dbquery($sql);

			if($rs->EOF)
			{
				$tpl->assign(array(
							'VTARIF_KAMAR'=>'',
							'VTARIF_KAMAR_P'=>'',
							'VTARIF_JASA'=>'',
							'VTARIF_JASA_P'=>'',
							));
			}
			//die($rs->fields['is_doctor'].'');
			//(!$rs->EOF)
			//
				if($rs->fields['is_doctor'] == 't')
				{
					$doctor_checked = 'CHECKED' ;
					$nurse_checked  = '';
				}else{
					$doctor_checked = '';
					$nurse_checked  = 'CHECKED';
				}
				
				$tpl->assign(array(
							'DOCTOR_CHECKED' =>$doctor_checked,
							'NURSE_CHECKED' =>$nurse_checked,
							'VTARIF_KAMAR'=>($rs->fields['tarif_kamar']!='')? number_format($rs->fields['tarif_kamar'],'','.',''):'',
							'VTARIF_KAMAR_P'=>($rs->fields['tarif_kamar_p']!='')? number_format($rs->fields['tarif_kamar_p'],'','.',''):'',
							'VTARIF_JASA'=>($rs->fields['tarif_jasa'] !='')?number_format($rs->fields['tarif_jasa'],'','.',''):'',
							'VTARIF_JASA_P'=>($rs->fields['tarif_jasa_p'] !='')?number_format($rs->fields['tarif_jasa_p'],'','.',''):'',
							'VPRSTID'	=>$prstid,
							'VKD_TRANS'=>$rs5->getMenu2('gmtid',$rs->fields['gmtid'],true,false,0,'class="textbox"'),
								));
			//

			if ($this->page_msg != "" || $this->get_var('error') != '')
			{
				$tpl->assign('ERRORMSG', $this->page_msg." ".$this->get_var('error'));
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}

			$this->tpl = $tpl;
		}/*}}}*/
	
  //-- Trif persalinan action form--//
	function sub_persalinan_tarif_act($base)/*{{{*/
		{
			$prstid = @intval($this->get_var('prstid'));
			$action = $this->get_var('action');
			$pjid		= $this->P['pjid'];
			$hcid		= $this->P['hcid'];
			$tarif_kamar = $this->P['tarif_kamar'];
			$tarif_jasa  = $this->P['tarif_jasa'];
			$is_doctor   = $this->P['is_doktor'];
			$cek_add = true;
			$cek_edit = true;

			//cek pjid & hcid
			$sql ="SELECT * FROM persalinan_tarif";
			$rs_cek  = $base->dbQuery($sql);

			while(!$rs_cek->EOF)
			{
				if(($pjid == $rs_cek->fields['pjid']) && ($hcid == $rs_cek->fields['hcid'])){	$cek_add = false; }
				if(($pjid == $rs_cek->fields['pjid']) && ($hcid == $rs_cek->fields['hcid']) && ($prstid != $rs_cek->fields['prstid'])){				
							$cek_edit = false; }
				$rs_cek->moveNext();
			}
			
			$record = array(
									'pjid' =>@intval($this->P['pjid']),
									'hcid' =>$this->P['hcid'],
									'tarif_kamar' =>$this->P['tarif_kamar'],
									'tarif_kamar_p' =>$this->P['tarif_kamar_p'],
									'tarif_jasa' =>$this->P['tarif_jasa'],
									'tarif_jasa_p' =>$this->P['tarif_jasa_p'],
									'is_doctor' =>$this->P['is_doctor'],
									'modify_id' =>$_SESSION['userdata']->pid,
									'gmtid'=>$this->P['gmtid'],
									'modify_time' =>time()
								);
			
			if($prstid == ''  && $action == '') // add
			{
				if($cek_add == false) //cek add
				{
					$error = "".$base->getLang('Jenis persalinan dan kelas tidak boleh sama')." ! ";
					die("<script language=\"javascript\">window.location.replace('?mod=persalinan_tarif_add&error={$error}');</script>");
				}
			
				$record['create_id'] = $_SESSION['userdata']->pid;
				$sql = "select * from persalinan_tarif";
				$rs  = $base->db->Execute($sql);
				$sql_add = $base->db->getInsertSql($rs,$record);
				$base->kcfg['soft_error'] = true;
				$rs = $base->dbQuery($sql_add);
			}
			if($prstid != ''  && $action == 'edit')//edit
			{
				if($cek_edit == false)  // cek edit
				{
					$error = "Jenis persalinan dan kelas sudah ada ! ";
					die("<script language=\"javascript\">window.location.replace('?mod=persalinan_tarif_add&error={$error}&prstid={$prstid}&pjid={$pjid}&hcid={$hcid}');</script>");
				}
				$sql = "select * from persalinan_tarif WHERE prstid='$prstid'";
				$rs  = $base->db->Execute($sql);
				$sql_edit = $base->db->getUpdateSql($rs,$record);
				$base->kcfg['soft_error'] = true;
				$rs =  $base->dbQuery($sql_edit);
			}
			if($prstid != ''  && $action == 'delete')//delete
			{
				$sql_del = "DELETE FROM persalinan_tarif WHERE prstid='$prstid'";
				$base->dbQuery($sql_del);
				return $this->sub_persalinan_tarif($base);
			}

			$base->kcfg['soft_error'] = false;

			if ($rs == FALSE)
			{
				$this->page_msg = $base->getLang('Ada Kesalahan sistem pengisian data ! ');
				return $this->sub_persalinan_tarif_add($base);
			}
	
			return $this->sub_persalinan_tarif($base);
			$this->tpl = $tpl;
		}/*}}}*/

  	// -- List kamar persalinan -- //
	function sub_persalinan_kamar ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('persalinan_kamar.html');

		$tpl->DefineDynamicBlock('row');
		$from_operasi = $this->get_var('from_operasi');
		$type = $this->get_var('type', 1);

		if ($from_operasi != 'yes')
		{
			$sql_add = "type = ".$type;
			$vshow = '';
		}
		else
		{
			$sql_add = "type = '3'";
			$vshow = 'none';
		}

		$tpl->assign(array(
			'VSHOW'			=> $vshow,
			'FROM_OPERASI'	=> $from_operasi,
			'SEL1'			=> $type == 1 ? 'selected="selected"' : '',
			'SEL2' 			=> $type == 2 ? 'selected="selected"' : '',
			'SEL3' 			=> $type == 3 ? 'selected="selected"' : '',
			'SID'			=> MYSID,
		));

		$this->_static_vars_persalinan_jenis($tpl, $base);

		$sql = "SELECT * FROM ob_room WHERE $sql_add ORDER BY UPPER(room_name)";
		$rs = $base->dbQuery($sql);

        if ($rs->EOF)
            $tpl->assign('row', '<tr><td align="center" colspan="3">Data Tidak Ditemukan</td></tr>');

		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO' 			=> $no + 1,
				'VNAMA' 		=> $rs->fields['room_name'],
				'VOBRID' 		=> $rs->fields['obrid'],
				'hapus_kamar'	=> $base->getLang('Hapus ruangan')."  ".$rs->fields['room_name']."?",
				'TARIF'			=> $base->getLang('Tarif'),
				'EDIT'			=> $base->getLang('Edit'),
				'HAPUS'			=> $base->getLang('Hapus'),
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();

			$no++;
		}

		$this->tpl = $tpl;
	} /*}}}*/

  //-- List kamar persalinan --//
	function sub_persalinan_kamar_add($base)/*{{{*/
	{
			$tpl = $base->_get_tpl('persalinan_kamar_add.html');
			$obrid = $this->get_var('obrid');
			$nama = $this->get_var('nama');
			$aksi = $this->get_var('aksi');
			$type = $this->get_var('type');
			$from_operasi = $this->get_var('from_operasi');
			if ($from_operasi!='yes'){
				$type = $type;	
			}else {
				$type=3;	
			}
			if($aksi=='hapus')
			{
				$cek = $base->dbgetone("SELECT count(obrid) FROM ob_order WHERE obrid = ".$obrid);
				if($cek > 0)
				{
					die('<script language="javascript">window.opener.location.reload();alert("Data tidak bisa dihapus. Sudah pernah melakukan order.");window.close();</script>');
				}
			}
			
			$tpl->assign(array(
					'VAKSI'			=>$aksi,
					'VTYPE' 		=>$type,
					'VOBRID' 		=>$obrid,
					'VNAMAKAMAR' 		=>$nama,
					'simpan'				=> ($aksi=='hapus') ? $base->getlang('Hapus') : $base->getlang('Simpan'),
					'tutup'				=> $base->getlang('Tutup'),
					'FROM_OPERASI'	=> $from_operasi,
			));
			
			$this->tpl = $tpl;
	}
	
  //-- aksi kamar persalinan --//
	function sub_persalinan_kamar_aksi($base)/*{{{*/
	{
			$obrid = $this->get_var('obrid');
			$nama = $this->get_var('nama');
			$aksi = $this->get_var('aksi');
			$type = $this->get_var('type');
			
			if($aksi == 'edit')
			{
				$sql_u = "UPDATE ob_room SET room_name = '".$nama."' WHERE obrid = ".$obrid;
			}
			elseif($aksi == 'tambah')
			{
				$sql_u = "INSERT INTO ob_room(room_name,room_location,type) VALUES('".$nama."',1,".$type.")";
			}
			elseif($aksi == 'hapus')
			{				
				$sql_u = "DELETE FROM ob_room WHERE obrid = ".$obrid;
			}
			
			$ok = $base->dbquery($sql_u);
			
			if (!$ok)
			{
				$this->page_msg = $base->getLang('Kesalahan pengisian data ! '). $base->db->errormsg();
				die('<script language="javascript">window.close();</script>');
			}
			
			die('<script language="javascript">window.opener.location.reload();alert("Data berhasil disimpan");window.close();</script>');
	}

	// -- List tarif kamar persalinan -- //
	function sub_persalinan_kamar_tarif ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('persalinan_kamar_tarif.html');

		$tpl->DefineDynamicBlock('row');
		$obrid = $this->get_var('obrid');
		$nama = $this->get_var('nama');
		$curr_periode_id = $base->dbGetOne("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");
		$periode_id = $this->get_var('periode_id', $curr_periode_id);
		$fgid = $this->get_var('fgid', 1);

		$sql = "SELECT periode_name || ' [Start : ' || TO_CHAR(periode_start, 'dd-Mon-yyyy hh24:mi:ss') || ']', periode_id
				FROM periode_tarif
				ORDER BY periode_start DESC";
		$rs  = $base->dbQuery($sql);
		$cmb_periode = $rs->GetMenu2('periode_id', $periode_id, false, false, 0, 'class="textbox" id="periode_id"');

		$sql = "SELECT fgname, fgid FROM firm_group ORDER BY fgid";
		$rs_cb = $base->dbQuery($sql);
		$cmbfgid = $rs_cb->GetMenu2('fgid', $fgid, false, false, 0, 'class="textbox" id="fgid"');

		$tpl->assign(array(
			'TITLE'				=> $nama,
			'VOBRID' 			=> $obrid,
			'CMBPERIODE' 		=> $cmb_periode,
			'GROUP PERUSAHAAN'	=> $base->getLang('Group Perusahaan'),
			'CMBFGID'			=> $cmbfgid,
			'SID'				=> MYSID
		));

		$sql = "SELECT a.hcid AS vhcid, *
				FROM hotel_class a
				LEFT JOIN ob_room_tarif b ON a.hcid = b.hcid AND b.obrid = $obrid AND b.fgid = $fgid AND b.periode_id = $periode_id
				ORDER BY a.urutan";
		$rs = $base->dbQuery($sql);

		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNO' 			=> $no + 1,
				'VHCID'			=> $rs->fields['vhcid'],
				'VNAMAKELAS'	=> $rs->fields['class_name'],
				'VTARIF'		=> $rs->fields['tarif'],
				'VUNIT_COST'	=> $rs->fields['unit_cost']
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();

			$no++;
		}

		$this->tpl = $tpl;
	} /*}}}*/

	// -- tambah tarif kamar persalinan -- //
	function sub_persalinan_kamar_tarif_add ($base) /*{{{*/
	{
		// $base->db->debug = true; # DEBUG

		$obrid = $this->get_var('obrid');
		$nama = $this->get_var('nama');
		$tarif = $this->get_var('tarif');
		$unit_cost = $this->get_var('unit_cost');
		$periode_id = $this->get_var('periode_id');
		$fgid = $this->get_var('fgid', 1);

		$periode_start = $base->dbGetOne("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbGetOne("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);

		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();

		foreach($tarif as $k => $l)
		{

			$unit_cost_new = (empty($unit_cost[$k])) ? 0 : $unit_cost[$k];	
			
			if ($l != '')
			{
				$sql = "SELECT * FROM ob_room_tarif WHERE obrid = $obrid AND hcid = $k AND fgid = $fgid AND periode_id = ".$periode_id;
				$rs = $base->dbquery($sql);

				if ($rs->EOF)
				{
					$sql_u = "INSERT INTO ob_room_tarif (obrid, hcid, tarif, unit_cost, fgid, periode_id, periode_start, is_active)
							VALUES ($obrid, $k, $l, $unit_cost_new, $fgid, $periode_id, '$periode_start', '$is_active')";
				}
				else
				{
					$sql_u = "UPDATE ob_room_tarif
							SET tarif = $l, unit_cost = $unit_cost_new
							WHERE obrid = $obrid
								AND hcid = $k
								AND fgid = $fgid
								AND periode_id = ".$periode_id;
				}

				$ok = $base->dbQuery($sql_u);

				if (!$ok) break;
			}
		}

		if (!$ok || $base->db->debug)
		{
			$this->page_msg = $base->getLang('Kesalahan pengisian data ! '). $base->db->errormsg();
			$base->db->rollbackTrans();
			die('DIE');
		}
		else
			$base->db->commitTrans();

		$base->kcfg['soft_error'] = false;

		die('<script language="javascript">alert("Data berhasil disimpan");window.close();</script>');
	} /*}}}*/

	//===============private===============
	function _static_vars_persalinan_jenis(&$tpl,&$base)/*{{{*/
	{
		
		$tpl->assign(array(
			'TITLE_PERSALINAN'		 =>$base->getLang('List Jenis Persalinan'),
			'TITLE_PERSALINAN_KAMAR' =>$base->getLang('List Kamar Persalinan'),
			'TITLE_ADD'				 =>$base->getLang('Tambah Jenis Persalinan'),
			'NO'			  		 =>$base->getLang('No'),
			'CODE'					 =>$base->getLang('Kode'),
			'NAMA_PERSALINAN'		 =>$base->getLang('Nama Persalinan'),
			'FGID'					 =>$base->getLang('Tarif Group Perusahaan'),//Grup Perusahaan'),
			'TTID'					 =>$base->getLang('Tarif Dokter'),//Tipe Tarif'),
			'NAMA_KAMAR'			 =>$base->getLang('Nama Kamar'),
			'TARIF'					 =>$base->getLang('Tarif'),
			'CARI'				 	 =>$base->getLang('CARI'),
			'TAMBAH'				 =>$base->getLang('Tambah'),
			'BATAL'					 =>$base->getLang('Batal'),
			'Hapus'					 =>$base->getLang('Hapus '),
			'NAMA_TINDAKAN'			 =>$base->getLang('Nama Tindakan'),
			'ini'					 =>'',
			'SHARE'					 =>$base->getLang('Sharing Dokter'),
			'SID'					 =>MYSID
		));
	}/*}}}*/

	function _static_vars_persalinan_tarif(&$tpl,&$base)/*{{{*/
		{
            $action = $this->get_var('action', 'add');
            if ($action == 'edit') {
                $title = 'Edit Tarif Persalinan';
            } else {
                $title =''.$base->getLang('Tambah').' '.$base->getLang('Tarif Persalinan').'';
            }

			$tpl->assign(array(
										'TITLE_PERSALINAN_TARIF' =>$base->getLang('List Tarif Persalinan'),
										'TITLE_ADD'	=>$base->getLang($title),
										'NO'				=>$base->getLang('No'),
										'NAMA_CLASS'	=>$base->getLang('Kelas'),
										'HOTEL_CLASS'			=>'&nbsp;&nbsp;'.$base->getLang('Nama Kelas'),
										'NAMA_TARIF'			=>'&nbsp;&nbsp;'.$base->getLang('Nama Tarif'),
										'DITANGANI' =>'&nbsp;&nbsp;'.$base->getLang('Ditangani'),
										'TARIF_JASA'	=>'&nbsp;&nbsp;'.$base->getLang('Tarif Jasa Umum'),	
										'TARIF_JASA_P'	=>'&nbsp;&nbsp;'.$base->getLang('Tarif Jasa Perusahaan'),	
										'TARIF_KAMAR' =>'&nbsp;&nbsp;'.$base->getLang('Tarif Kamar Umum'),
										'TARIF_KAMAR_P' =>'&nbsp;&nbsp;'.$base->getLang('Tarif Kamar Perusahaan'),
										'NAMA_PERSALINAN'	=>$base->getLang('Persalinan'),
										'DOCTOR'	=>$base->getLang('Dokter'),
										'NURSE'	=>$base->getLang('Bidan'),
										'PERSALINAN_JENIS'	=>'&nbsp;&nbsp;'.$base->getLang('Jenis Persalinan'),
										'VEDIT'		=>'',
										'TAMBAH'		=>$base->getLang('Tambah Tarif'),
										'BATAL'		=>$base->getLang('Batal'),
										'KD_TRANS'=>'&nbsp;&nbsp;'.$base->getLang('Kode Transaksi'),
										'Ditangani'=>$base->getLang('Ditangani'),
										'Tarif_Persalinan'=>$base->getLang('Tarif Persalinan'),
										'Hapus'=>$base->getLang('Hapus'),
										'SID' =>MYSID
										));
		}/*}}}*/
		/*
		function sub_list_tindakan_csv($base)
		{
			loadclass('Bs_CsvUtil');
			$ttid=$this->get_var('ttid');
			$fgid=$this->get_var('fgid');
			$hcid=$this->get_var('hcid');
			$mode=$this->get_var('mode');
			if($mode=='download')
			{
				$csv = new Bs_CsvUtil;
				$deptname = "Persalinan";
				$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename="Tariff '.$deptname.'_TYPE_'.$fgname.'.csv"');
				
				$separator = ",";
				$hdr = array("Kode_Tindakan","Nama_Tindakan","Tipe_Pasien","Tipe_Dokter","Group_Tarif","Tarif_Jasa_Tindakan",
							  "Tarif dokter","Tarif RS","Tarif Pelayanan","Tarif Lain-lain");
				echo $csv->arrayToCsvString($hdr,$separator)."\r\n";		

				$sql="SELECT a.tdkcode,a.nama,(SELECT class_name FROM hotel_class WHERE hcid=b.hcid) as tipe_pasien,
							(SELECT ttname FROM tariff_type WHERE ttid=b.ttid) as tipe_dokter,
							(SELECT fgname FROM firm_group WHERE fgid=b.fgid) as group_tarif,
							b.tarif_jasa,b.cost_dr,b.sales_rs,b.cost_jp,b.cost_other
						FROM vpersalinan_jenis a,vpersalinan_tarif b 
						WHERE a.pjid=b.pjid AND b.hcid={$hcid} AND b.ttid={$ttid} AND b.fgid={$fgid} order by nama";
				$rs=$base->dbQuery($sql);
				while(!$rs->EOF)
				{
					$arr = array($rs->fields['tdkcode'],$rs->fields['nama'],$rs->fields['tipe_pasien'],$rs->fields['tipe_dokter'],
							$rs->fields['group_tarif'],$rs->fields['tarif_jasa'],$rs->fields['cost_dr'],$rs->fields['sales_rs'],
							$rs->fields['cost_jp'],$rs->fields['cost_other']);
					echo $csv->arrayToCsvString($arr,$separator)."\r\n";
					$rs->moveNext();
				}
				
				exit;
			}
			else if($mode=='upload')
			{
				
			}
		}*/

}

?>
