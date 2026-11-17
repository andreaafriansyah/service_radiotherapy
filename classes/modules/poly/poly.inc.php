<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by jaya on Januari 28th 2004 17:44
 * Last update by Shandy 29 Jan 2004
 * Updated: Firman Wandayandi <firman@php.net>, 2004/11/25 12:04:02
 * Last update by Antio (antio_7@yahoo.com) 20 Feb 2008 (line 1081,line 1088)
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class Poly extends Modules
{
 	var $tpl = "";
 	var $modname = "Poliklinik";

        //parameter 'base' is a caller class that extends base class
        function poly(&$base,$submenu="")/*{{{*/
        {
    if (!defined("BASE_LOADED")) die("poly: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("poly: no submenu '$submenu' function");
    return $this;
        }/*}}}*/

   function sub_view_flow($base)/*{{{*/
   {
      $tpl = $base->_get_tpl('module_flow.html');
      $tpl->assign('IMG','images/poly_flow.png');
      $this->tpl =& $tpl;

		}/*}}}*/

  function sub_poly_menu($base)/*{{{*/
  {
                $tpl = $base->_get_tpl("top_menu.html");
                $tpl->defineDynamicBlock('lst');
                $menus = array(
								//$base->getLang('Setup Poliklinik') => '?mod=setup_poly&'.MYSID,
 //                               $base->getLang('Doctor On Duty') => '?mod=poly_doctor_dutty&' . SID,
                         //       $base->getLang('Department List')=> '?mod=poly_list&' . SID,
                                $base->getLang('Daftar Tunggu') => '?mod=poly_wait&' . MYSID
												//			$base->getLang('List Tindakan Poliklinik') => '?mod=poly_tindakan&'.SID
																
                                );

                foreach ($menus as $k=>$v)
                {
            $tpl->assignDynamic('lst',array(
                                        'AHREF' => $v,
                                        'TITLE' => $k,
                                        ));
                        $tpl->parseConcatDynamic('lst');
                }
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_poly_menu_setup ($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub_poly.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->Assign(array(
      'SUBMODULENAME' => 'Setup Poly'));
		$menus = array(
					$base->getLang('Data Poliklinik')=> '?mod=poly_list&' . MYSID,
                    $base->getLang('Data Tindakan Poliklinik') => '?mod=poly_tindakan&'.MYSID,
					$base->getLang('Data Gambar')=> '?mod=poly_image&cmd=list_image&' . MYSID,
					//$base->getLang('Setup Pembagian Dokter')=> '?mod=poly_share&cmd=pembagian_dokter&' . MYSID,
					$base->getLang('Tariff')=> '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
	 				 );

		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'AHREF' => $v,
					'TITLE' => $k,
					));
			$tpl->parseConcatDynamic('lst');
		}
    //$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_poly_menu_setup2($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub_poly.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->assign('SUBMODULENAME', 'Report');
		
		$menus = array(
			$base->getLang('Rekap Pasien')	=>	'?mod=poly_rekap_patient&' . MYSID,
			);
		
		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'AHREF' => $v,
					'TITLE' => $k,
					));
			$tpl->parseConcatDynamic('lst');
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	

  function sub_poly_dept_list($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('dept_list.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('LIST',$base->getLang('List Poliklinik'));
    $tpl->assign('TAMBAH',$base->getLang('Tambah'));
  $tpl->assign('SID',MYSID);

  	$mod = $this->get_var('mod','','txt');
    $is_inactive = $this->get_var('is_inactive', '', 'txt');
    $isdel = $this->get_var('isdel', '', 'txt');
    $name= $this->get_var('name', '', 'txt');
    $dept_list= $this->get_var('dept_list', '', 'txt');
    $dept_type= $this->get_var('dept_type', '', 'txt');
    $is_mobile= $this->get_var('is_mobile', '', 'txt');
	$is_vip= $this->get_var('is_vip', '', 'txt');
	$kode_satusehat= $this->get_var('kode_satusehat', '', 'txt');
    $dgid = $this->get_var('dgid');

    $cbsql = "SELECT 'Active' as name, 'f' as status UNION ALL SELECT 'Inactive' as name, 't' as status";
  $cbrs  = $base->dbQuery($cbsql);
  $cb_inactive =  $cbrs->getMenu2('is_inactive',$is_inactive,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT 'True' as name, 't' as status UNION ALL SELECT 'False' as name, 'f' as status";
  $cbrs  = $base->dbQuery($cbsql);
  $cb_isdel =  $cbrs->getMenu2('isdel',$isdel,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT 'Poly & IGD', 0 
              UNION ALL
              SELECT 'Lainnya', 1";
  $cbrs  = $base->dbQuery($cbsql);
  $cb_dept_type =  $cbrs->getMenu2('dept_type',$dept_type,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT 'Administrasi' as name, '1' as id 
              UNION ALL SELECT 'Poliklinik dan UGD' as name, '2' as id
              UNION ALL SELECT 'Unit Penunjang' as name, '3' as id
              UNION ALL SELECT 'Office' as name, '4' as id
              UNION ALL SELECT 'Lain-lain' as name, '5' as id";
  $cbrs  = $base->dbQuery($cbsql);
  $cb_dept_list =  $cbrs->getMenu2('dept_list',$dept_list,true,false,0, ' onchange="this.form.submit();" class="textbox"');

  $rstipepoli  = $base->dbQuery("SELECT type_name,mtdid FROM mst_type_dept ORDER BY mtdid");
  $cbtipepoli =  $rstipepoli->getMenu2('kode_satusehat',$kode_satusehat,true,false,0, ' class="textbox"');

  $rs_dgid  = $base->dbQuery("SELECT nama_group, dgid FROM department_group ORDER BY nama_group");
  $cb_dgid =  $rs_dgid->getMenu2('dgid', $dgid, true, false, 0, ' onchange="this.form.submit();" class="textbox"');

  $tpl->assign(array(
        'VNAMA'=>$name,
        'CB_DEPT_TYPE'=>$cb_dept_type,
        'CB_DEPT_LIST'=>$cb_dept_list,
        'CBINACTIVE'=>$cb_inactive,
        'CBISDEL'=>$cb_isdel,
        'CB_DEPT_GROUP'=>$cb_dgid,
        'sel_mobile' => $is_mobile == '' ? 'selected' : '',
        'sel_f_mobile' => $is_mobile == 'f' ? 'selected' : '',
        'sel_t_mobile' => $is_mobile == 't' ? 'selected' : '',
		'CBTIPEPOLI' => $cbtipepoli,
    ));

    $addSql = "";
    if($name!='')
        $addSql .= " AND lower(a.name_short) LIKE lower('%".$name."%') ";
    
    if($is_inactive!='')
        $addSql .= " AND a.is_inactive = '".$is_inactive."'";
    
    if($isdel!='')
        $addSql .= " AND a.is_del = '".$isdel."' ";
        
    if($dept_list!='')
        $addSql .= " AND a.is_dept_list = '".$dept_list."' ";
        
    if($dept_type!='')
        $addSql .= " AND a.dept_type= '".$dept_type."' ";

    if($is_mobile!='')
        $addSql .= " AND a.is_mobile= '".$is_mobile."' ";

    if($dgid!='')
        $addSql .= " AND a.dgid = ".$dgid." ";

	if($kode_satusehat!='')
        $addSql .= " AND kode_satusehat= '".$kode_satusehat."' ";

    $sql = "SELECT a.*, b.nama_group, c.type_name,
              (SELECT string_agg('<span class=\"badge-eoc\">' || mteoc.display || '</span>', '' ORDER BY mteoc.display)
               FROM department_episodeofcare deo
               INNER JOIN mst_type_episodeofcare mteoc ON mteoc.mteocid = deo.mteocid
               WHERE deo.did = a.did) AS eoc_types
			FROM department a
			LEFT JOIN department_group b ON a.dgid = b.dgid
			LEFT JOIN mst_type_dept c ON a.kode_satusehat = c.mtdid
            WHERE --(dept_type IN ('0','1') AND is_del<>'t') or did IN (15,16)
                  1=1 
                  ".$addSql."
            ORDER BY a.name_short";
    $rs = $base->dbquery($sql);

  if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
      $href = "?mod=".$mod."&cmd=poly_edit&did={$rs->fields['did']}&".MYSID;
      //echo $href;
      $edit = $base->getLang('Edit');
      //$fungsi = "<a href=\"{$href}\">  {$edit} </a>";
      $fungsi = '<input type="button" name="edit" value="'.$edit.'" onClick="window.location.replace(\''.$href .'\');" class="btn btn-small btn-default">';

      if($mod=='migrasi_panel_department')
      {
        $href = "?mod=".$mod."&cmd=poly_hapus&did={$rs->fields['did']}&".MYSID;

        $edit = $base->getLang('Hapus');
        /*$fungsi .= "<a href=\"{$href}\"  onclick=\"if(confirm('Apakah anda yakin menghapus departemen ".$rs->fields['name_formal'].", teruskan?')) return true; else return false;\">
                     {$edit}
                   </a>";   */     
        $fungsi .= '<input type="button" name="edit" value="'.$edit.'" onClick="if(confirm(\'Apakah anda yakin menghapus departemen '.$rs->fields['name_formal'].', teruskan?\')) window.location.replace(\''.$href .'\'); else return false;" class="btn btn-small btn-default">';
      }
                             
      $tpl->AssignDynamic('row', array(
            'did'     => $rs->fields['did'],
            'NAME'    => $rs->fields['name_short'],
            'LONGNAME'=> $rs->fields['name_formal'],
            'GROUP'		=> $rs->fields['nama_group'],
            'CODE'    => "&nbsp;{$rs->fields['iphone']}",
            'WAIT'    => "&nbsp;{$rs->fields['waitnum']}",
            'START'   => "&nbsp;{$rs->fields['start_hour']}",
            'END'     => "&nbsp;{$rs->fields['end_hour']}",
            'LOCATION'=> "&nbsp;{$rs->fields['dept_location']}",
			'TYPE_NAME'=> "&nbsp;{$rs->fields['type_name']}",
			// BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
            'EOC_TYPES'=> $rs->fields['eoc_types'],
            // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END
            'CLASS' => ($rs->fields['is_del']=='t' || $rs->fields['is_inactive']=='t') ? 'bg-color-red' : '',
            'is_mobile' => ($rs->fields['is_mobile']=='t') ? '<i style="font-size:18px;color:#03C988 " class="fa fa-check"></i>' : '<i style="font-size:18px;color:#CD0404 " class="fa fa-times"></i>',
            'VFUNGSI'=>$fungsi
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

  $tpl->assign(array(
    'Nama'=>$base->getlang('Nama'),
    'Telepon'=>$base->getlang('Telepon'),
    'Jml.Pasien_Tunggu'=>$base->getlang('Jml.Pasien Tunggu'),
    'Jam_Kerja'=>$base->getlang('Jam Kerja'),
    'Lokasi'=>$base->getlang('Lokasi'),
    'Tambah'=>$base->getlang('Tambah'),
    'MOD'   => $mod,
        'FUNGSI'=>"Fungsi"
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_poly_dept_list_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('dept_list.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('LIST',$base->getLang('List Poliklinik'));
    $tpl->assign('TAMBAH',$base->getLang('Tambah'));
	$tpl->assign('SID',SID);

    $sql = "SELECT * FROM department
            WHERE (dept_type IN ('0','1') AND is_del<>'t') or did IN (15,16)
            ORDER BY name_short";
    $rs = $base->dbquery($sql);

	if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
      $href = "?mod=poly_add&did={$rs->fields['did']}&".MYSID;
      //echo $href;
      $edit = $base->getLang('Edit');
      $fungsi = "<a href='?mod=poly_add&did={$rs->fields['did']}&'>
                   <button class=\"btn btn-default\">Ubah</button>
                 </a>";
                             
      $tpl->AssignDynamic('row', array(
            'NAME'    => $rs->fields['name_short'],
	    'LONGNAME'=> $rs->fields['name_formal'],
	    'did'     => $rs->fields['did'],
            'CODE'    => "&nbsp;{$rs->fields['iphone']}",
						'WAIT'    => "&nbsp;{$rs->fields['waitnum']}",
						'START'		=> "&nbsp;{$rs->fields['start_hour']}",
						'END'			=> "&nbsp;{$rs->fields['end_hour']}",
            'LOCATION'=> "&nbsp;{$rs->fields['dept_location']}",
            'VFUNGSI'=>$fungsi
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

	$tpl->assign(array(
		'Nama'=>$base->getlang('Nama'),
		'Telepon'=>$base->getlang('Telepon'),
		'Jml.Pasien_Tunggu'=>$base->getlang('Jml.Pasien Tunggu'),
		'Jam_Kerja'=>$base->getlang('Jam Kerja'),
		'Lokasi'=>$base->getlang('Lokasi'),
		'Tambah'=>$base->getlang('Tambah'),
        'FUNGSI'=>"Fungsi"
		));
		
    $this->tpl = $tpl;
  }/*}}}*/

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

  function sub_poly_mandatory($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('poly_mandatory.html');
    $tpl->defineDynamicBlock('row');

    $tpl->assign('LIST',$base->getLang('List Department Mandatory'));

    $sql = "SELECT a.*, b.is_del, b.is_inactive, b.did as real_did
            FROM department_mandatory a 
                 LEFT JOIN department b ON a.did = b.did
            WHERE 1=1 
                  ".$addSql."
            ORDER BY name_short";
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {

      if($rs->fields['is_del']=='t' || $rs->fields['is_inactive'] == 't')
      {
        $act = 'activate';
        $edit = $base->getLang('Aktifkan');
      }
      elseif($rs->fields['real_did']=='')
      {
        $act = 'insert';
        $edit = $base->getLang('Tambahkan');
      }
      else
      {
        $act = 'None';
        $edit = $base->getLang('Sudah Ada');
      }

      if($act=='None')
      {
        $fungsi = $edit;
      }
      else
      {
        $href = "?mod=poly_nh&cmd=poly_mandatory_act&did={$rs->fields['did']}&act=".$act."&".MYSID;
        $fungsi = '<input type="button" name="edit" value="'.$edit.'" onClick="window.location.replace(\''.$href .'\');" class="btn btn-small btn-default">';
        /*$fungsi = "<a href=\"{$href}\">
                     {$edit}
                   </a>";*/
      }

      $tpl->AssignDynamic('row', array(
            'NAME'    => $rs->fields['name_short'],
            'VSTATUS' => $status,
            'VFUNGSI' =>$fungsi
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->assign(array(
      'Nama'=>$base->getlang('Nama'),
      'FUNGSI'=>"Fungsi"
    ));
    
    $this->tpl = $tpl;
  
  }/*}}}*/

  function sub_poly_mandatory_act($base)/*{{{*/
  {
    $act = $this->get_var('act','','txt');
    $did = $this->get_var('did','','int');

    if($act=='activate')
      $sql = "UPDATE department SET is_inactive = 'f', is_del = 'f' WHERE did = ".$did;

    if($act=='insert')
      $sql = "INSERT INTO department 
              SELECT * FROM department_mandatory WHERE did =".$did;

    $ok = $base->dbquery($sql);

    die('<script>
            alert("Data disimpan");
            window.close();
            window.opener.location.reload();
        </script>');
  }/*}}}*/


  function sub_pembagian_dokter($base)/*{{{*/
  {
    $persen = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='poli'");
    $tpl = $base->_get_tpl('poly_pembagian_dokter.html');
    $tpl->Assign(array(
      'TITLE'  => $base->getLang('Setup Pembagian Pendapatan Dokter'),
      'TITLE2' => $base->getLang('Detail Pembagian'),
      'KET'    => $base->getLang('Persentase untuk Dokter'),
      'VJML'   => $persen . ' %',
      'EDIT'   => $base->getLang('Edit'),
      'SID'    => MYSID
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_edit_pembagian_dokter($base)/*{{{*/
  {
    $persen = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='poli'");
    $tpl = $base->_get_tpl('poly_edit_pembagian_dokter.html');
    $tpl->Assign(array(
      'TITLE'  => $base->getLang('Setup Pembagian Pendapatan Dokter'),
      'TITLE2' => $base->getLang('Detail Pembagian'),
      'KET'    => $base->getLang('Persentase untuk Dokter'),
      'VP'      => '%',
      'VJML'   => $persen,
      'EDIT'   => $base->getLang('Edit'),
      'SID'    => MYSID
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_edit_pembagian_dokter($base)/*{{{*/
  {
    $persen = @floatval($this->get_var('persentase_dokter'));
    $pid = $_SESSION['userdata']->pid;
    $sql = "UPDATE share_dokter SET persentase_dokter='$persen',modify_id=$pid,modify_time=NOW() WHERE kode='poli'";
    $base->dbquery($sql);
    $this->sub_pembagian_dokter($base);
  }/*}}}*/

function sub_poly_select_dept($base)/*{{{*/
{
	#$base->db->debug=true;
    $tpl = $base->_get_tpl('dept_select.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign(array(
          'MSG'  => $base->getLang('Daftar Tunggu'),
          'TITLE'=> $base->getLang('Pilih Departement untuk melihat daftar tunggu')));

    $now = date('Y-m-d');	
    $sql = 'SELECT '.
                'a.*, '.
                '(a.waitnum + '.
                '(SELECT COUNT(b.peid) '.
                 'FROM perjanjian b '.
                 'WHERE b.did = a.did AND '.
                 "DATE(tgl_janji) = DATE('$now')) ".
				 '+ '.
				'( '.
				'	select count(c.okid) '.
				'	from order_konsul c '.
				'		left join emp d on (d.pid=c.to_doctor_id) '.
				'		left join doctor_dept e on (e.empid=d.empid) '.
				'	where date(c.konsul_date)=date(now()) '.
				'		and e.did=a.did '.
				') '.
                ') AS total_waitnum '.
           'FROM '.
               'poly_list a '.
           'WHERE '.
               "a.is_sub_dept = 't' and a.dept_type='0' ORDER BY name_formal";//echo $sql."<br><br>";
	$sql = "
			SELECT a.did, a.name_formal
			, ((SELECT COUNT(b.peid)
			FROM perjanjian b
			WHERE b.did=a.did AND b.tipe_janji = 0 
				AND DATE(b.tgl_janji)=DATE(now()))
			+
			(SELECT COUNT(c.regpid)
			FROM regpatient c
			WHERE c.current_dept_nr=a.did AND c.is_discharged='f' AND c.is_phone_call='f' 
				AND DATE(c.reg_date)=DATE(now()))
			) AS total_waitnum
			FROM department a
			WHERE a.is_sub_dept='t' AND a.dept_type='0' AND ((a.dept_code <> 'ugd')  AND (a.dept_code <> 'Facility') AND (a.dept_code <> 'Finance') AND (a.dept_code <> 'RS01'))
			ORDER BY name_formal
			";
    //$sql = "SELECT * FROM poly_list WHERE is_sub_dept='t' ORDER BY name_formal ";// edited on 31.01.04 by adit

/*	
	$sql = "SELECT * 
			FROM department a, regpatient b
			WHERE a.is_sub_dept='t' AND a.did=b.regpid AND b.is_in_dept='f' ORDER BY a.name_formal ";
*/  
		// start edited on 31.01.04 by adit
		
		$d=date("d");
		$m=date("m");
		$y=date("Y");
		
/*
		$sql ="select d.did,d.name_formal,d.did,(select count(*)as jumlah_antri
									from regpatient a,all_doctor_schedule b,person c 
									where a.is_discharged='f' and date_part('day',a.reg_date)='$d' and date_part('month',a.reg_date)='$m' and date_part('year',a.reg_date)='$y' 
														and a.doctor_id=b.pid and b.did=d.did and a.pid=c.pid and b.start_hour<=date_part('hour',a.reg_date) and b.end_hour>=date_part('hour',a.reg_date) and a.current_dept_nr=d.did )as waitnum 
							from poly_list d ORDER BY name_formal";
	*/	// end edited on 31.01.04 by adit


	//echo("<pre> {$sql} </pre>");
	$rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
	
    while (!$rs->EOF)
    {
      //$sql2 = "SELECT * FROM poly_list";
      //$rs2 = $base->dbquery($sql2);
		//echo $rs->fields['total_waitnum']."<br>";
      $tpl->assignDynamic('row',array(		
            'DEPTNAME'		=> $rs->fields['name_formal'],
						'TOTAL'				=> $base->getLang('Orang'),
						'WAIT'				=> $rs->fields['total_waitnum'],
            'AHREF'				=> "?mod=poly_wait_list&did=".$rs->fields['did']."&" . SID,
            'SELECT'			=> $base->getLang("Pilih")));
      $tpl->parseConcatDynamic('row');		
      $rs->moveNext();
    }

    $this->tpl = $tpl;
}/*}}}*/

function sub_view_detail_poly($base)/*{{{*/
{
	$tpl = $base->_get_tpl('poly_view_detail.html');

	$did = $this->get_var('did');
	$tpl->assign('SID',MYSID);
	$tpl->defineDynamicBlock('row');
	
	
	$sql = "SELECT a.*,(b.dcccode || '  ' || b.dccname) as dccname  FROM department a    
			LEFT JOIN dept_cost_center b ON a.dccid=b.dccid  
			WHERE a.did='" . $did . "'";
	$rs = $base->dbquery($sql);

	$sql2 = "SELECT * FROM department WHERE did='" . $did . "'";
	$rs2 = $base->dbquery($sql2);

	if (!$rs)
	{
    $tpl = $base->getMessagePage('No data.');
	}
	else
	{

	$tpl->assign('TITLE', $base->getLang('Detail Poliklinik') );

	$plasma_lokasi = ($rs->fields('plid')) ? $base->dbGetOne("SELECT plname FROM plasma_lokasi WHERE plid = " . $rs->fields('plid')) : '';

  if($rs->fields['smf_group'] == 1)
    $smf_group = 'COE SMF';
  elseif($rs->fields['smf_group'] == 2)
    $smf_group = 'GENERAL SMF';
  elseif($rs->fields['smf_group'] == 3)
    $smf_group = 'ANCILLARY';
  elseif($rs->fields['smf_group'] == 4)
    $smf_group = 'OTHERS';  

	$tpl->assign(array(
    'VSMFG'  => $smf_group,
	  'KODE' =>  '&nbsp;' . $base->getLang('Kode'),
      'DEPT_CODE' => '&nbsp;' . $rs->fields('dept_code'),
      'BPJS_DEPT_CODE' => $rs->fields['bpjs_dept_code'],
      'NAMA' => '&nbsp;' . $base->getLang('Nama'),
      'DEPTNAME'   => '&nbsp;' . $rs->fields('name_short'),
      'NAMA_LONG'  => '&nbsp;' . $base->getLang('Nama Poliklinik'),
      'DEPTNAME_LONG' => '&nbsp;' . $rs->fields('name_formal'),
      'TELEPON' => '&nbsp;' . $base->getlang('Telepon'),
      'IPHONE' => '&nbsp;' . $rs->fields('iphone'),
      'TIPE' => '&nbsp;' . $base->getLang('Tipe'),
      'DEPT_TYPE' => '&nbsp;' . $rs->fields('dept_type'),
      'DESKRIPSI' => '&nbsp;' . $base->getLang('Deskripsi'),
      'DESCRIPTION' => '&nbsp;' . $rs->fields('description'),
      'JAM_KERJA' => '&nbsp;' . $base->getLang('Jam Kerja'),
      'START' => '&nbsp;' . $rs2->fields('start_hour'),
	  'END' => '&nbsp;' . $rs2->fields('end_hour'),
      'LOKASI' => '&nbsp;' . $base->getLang('Lokasi'),
      'DEPT_LOCATION' => '&nbsp;' . $rs->fields('dept_location'),
	  'DID' => $rs->fields('did'),
      'DOBACK' => $base->getLang('Kembali'),
      'COA' => $base->getLang('COA'),
      'SALES' => $base->getLang('COA SALES'),
      'DOEDIT'     => $base->getLang('Edit'),
	  'DFT_TINDAKAN'     => $base->getLang('Daftar Tindakan'),
	  'VDID'     => $this->get_var('did')				,												
	  'TCOST' => $base->getLang('Cost Center'),
	  'JDOC' => $base->getLang('Hutang Jasa Dokter'),
	  'VCOST' =>'&nbsp;' . $rs->fields('dccname'),	  
		'LOKASI PLASMA'	=>	$base->getLang('Lokasi Plasma'),
		'PLASMA_LOCATION'	=>	$plasma_lokasi,
    'tindakan_medik' =>$rs->fields['pplid_medik'] == '' ? '' : $base->dbGetOne("SELECT nama_pl FROM pos_pl WHERE pplid=".$rs->fields['pplid_medik']),
    'tindakan_keperawatan' =>$rs->fields['pplid_keperawatan'] == '' ? '' :  $base->dbGetOne("SELECT nama_pl FROM pos_pl WHERE pplid=".$rs->fields['pplid_keperawatan']),
    'tindakan_bhp' =>$rs->fields['pplid_bhp'] == '' ? '' : $base->dbGetOne("SELECT nama_pl FROM pos_pl WHERE pplid=".$rs->fields['pplid_bhp']),
    'tindakan_alat' =>$rs->fields['pplid_alat'] == '' ? '' : $base->dbGetOne("SELECT nama_pl FROM pos_pl WHERE pplid=".$rs->fields['pplid_alat']),
    'tindakan_adm' =>$rs->fields['pplid_adm'] == '' ? '' : $base->dbGetOne("SELECT nama_pl FROM pos_pl WHERE pplid=".$rs->fields['pplid_adm']),
      //'GMTID'   => $base->getLang('Kode Transaksi'),
      //'VGMTID'  => $rs->fields['gmtcode'],
      //'GMTID2'  => $base->getLang('Kode Transaksi Dokter Visite'),
      //'VGMTID2'  => $rs->fields['gmtcode_visite']
			));
    }
    
    $mytype = array(
		'COA Consult Fee (inpatient)' 		=> 'consult_in',
		'COA Consult Fee (outpatient)' 		=> 'consult_out',
		'COA OT Fee (inpatient)' 			=> 'ot_in',
		'COA OT Fee (outpatient)' 			=> 'ot_out',
		'COA Treatment Fee (inpatient)' 	=> 'treatment_in',
		'COA Treatment Fee (outpatient)' 	=> 'treatment_out',
    'MCU'                 => 'mcu',
  //   'COA PAKET Treatment Fee (outpatient)' => 'paket_tindakan_rajal',
  //   'COA PAKET Treatment Fee (inpatient)'                 => 'paket_tindakan_ranap',
		// 'COA PAKET OK (outpatient)'                => 'paket_ok_rajal',
  //   'COA PAKET OK (inpatient)'                 => 'paket_ok_ranap',
  //   'COA PAKET Visite'                 => 'paket_visite',
		'COA JP (inpatient)' 			=> 'jp_in',
		'COA JP (outpatient)'			=> 'jp_out',
		'COA BAHP (inpatient)' 			=> 'bahp_in',
		'COA BAHP (outpatient)' 		=> 'bahp_out',
		'COA OTHER (inpatient)' 		=> 'other_in',
		'COA OTHER (outpatient)' 		=> 'other_out',
	);
			
	foreach($mytype as $k=>$v)
	{	
		$coa = $base->dbquery("SELECT g.coacode||' '||g.coaname as coaname,g.coaid, h.coacode||' '||h.coaname as coaname_cogs,d.coaid_cost,(SELECT coacode||' '||coaname FROM gl_coa WHERE coaid=d.coaid_provision) AS provisi
							   FROM department_coa d
										LEFT JOIN gl_coa g ON (d.coaid=g.coaid)
										LEFT JOIN gl_coa h ON (d.coaid_cost=h.coaid)
								where mytype='$v' AND did=$did ORDER BY d.coaid");

		$tpl->assignDynamic('row',array(
            'VCOA' => $coa->fields['coaname'],
            'VCOACOGS' => $coa->fields['coaname_cogs'],
            'TCOA' => $k,
        ));
        
        $coaid_provision = $coa->fields['provisi'];
        
        
        //$selected->fields['coaid'] = '';
        $tpl->parseConcatDynamic('row');
	}
    
    $tpl->assign(array('VJDOC' =>'&nbsp;' . $coaid_provision));
	
	$this->tpl = $tpl;
}/*}}}*/

	function sub_poly_edit($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('poly_edit.html');
    $tpl->defineDynamicBlock('row');

    $did = $this->get_var('did','','int');

    if($did=='') // add
    {
      $tpl->assign('TITLE', $base->getLang('Tambah Department') );
    }
    else // edit
    {
      $tpl->assign('TITLE', $base->getLang('Edit Department') );

      $rs = $base->dbquery("SELECT * FROM department WHERE did = ".$did);

      $is_dept_list = $rs->fields['is_dept_list'];
    }

    $rs_dept = $base->dbquery("(SELECT 'Administrasi', 1) UNION ALL
                (SELECT 'Poliklinik dan UGD', 2) UNION ALL
                (SELECT 'Unit Penunjang', 3) UNION ALL 
                (SELECT 'Office', 4) UNION ALL
                (SELECT 'Other', 5)");
    
    $sql4 = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center";
    $rs4 = $base->dbquery($sql4);

    $rs5 = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
        FROM gl_coa
        WHERE coacode LIKE '2%' AND allow_post=TRUE
        ORDER BY coacode");

    if ($rs->fields['is_dept_list']==3 && $rs->fields['dept_type']=='1')
    {
      $khusus_display = '';
      $khusus_checked = 'checked';
    }
    else
    {
      $khusus_display = 'none';
      $khusus_checked = '';
    }

    $rs_smfg = $base->dbQuery("SELECT 'COE SMF', 1 UNION ALL 
                              SELECT 'GENERAL SMF', 2 UNION ALL
                              SELECT 'ANCILLARY' , 3 UNION ALL
                              SELECT 'OTHERS' , 4 ");
    $cb_smfg = $rs_smfg->getMenu2('smfg',$rs->fields['smf_group'],true,false,0,'id="smfg" class="textbox"');

    $sqP = "SELECT plname,plid FROM plasma_lokasi";
    $rsP = $base->dbquery($sqP);
    $cbPlasma = $rsP->getMenu2('plid', $rs->fields['plid'], true,false,0, 'class="textbox"');

    $cbsql = "SELECT 'Active' as name, 'f' as status UNION ALL SELECT 'Inactive' as name, 't' as status";
    $cbrs  = $base->dbQuery($cbsql);
    $cb_inactive =  $cbrs->getMenu2('is_inactive',$rs->fields['is_inactive'],true,false,0, ' class="textbox"');

    $cbsql = "SELECT 'Poly & IGD', 0 
              UNION ALL
              SELECT 'Lainnya', 1";
    $cbrs  = $base->dbQuery($cbsql);
    $cb_dept_type =  $cbrs->getMenu2('dept_type',$rs->fields['dept_type'],true,false,0, ' class="textbox"');

    $cbsql = "SELECT nama_group, dgid FROM department_group ORDER BY nama_group";
    $cbrs  = $base->dbQuery($cbsql);
    $cb_dgid =  $cbrs->getMenu2('dgid', $rs->fields['dgid'], true, false, 0, 'class="textbox" id="dgid"');

    $mytype = array(
      'COA Consult Fee (inpatient)'     => 'consult_in',
      'COA Consult Fee (outpatient)'    => 'consult_out',
      'COA OT Fee (inpatient)'          => 'ot_in',
      'COA OT Fee (outpatient)'         => 'ot_out',
      'COA Treatment Fee (inpatient)'   => 'treatment_in',
      'COA Treatment Fee (outpatient)'  => 'treatment_out',
      'COA MCU'                         => 'mcu',
      // 'COA PAKET Treatment Fee (outpatient)'  => 'paket_tindakan_rajal',
      // 'COA PAKET Treatment Fee (inpatient)'  => 'paket_tindakan_ranap',
      // 'COA PAKET OK (outpatient)'  => 'paket_ok_rajal',
      // 'COA PAKET OK (inpatient)'  => 'paket_ok_ranap',
      // 'COA PAKET Visite'  => 'paket_visite',
      'COA JP (inpatient)'          => 'jp_in',
      'COA JP (outpatient)'         => 'jp_out',
      'COA BAHP (inpatient)'        => 'bahp_in',
      'COA BAHP (outpatient)'       => 'bahp_out',
      'COA OTHER (inpatient)'       => 'other_in',
      'COA OTHER (outpatient)'      => 'other_out',
    );

    $mytype_ex = array('jp_in', 'jp_out', 'bahp_in', 'bahp_out', 'other_in', 'other_out');  // hide cogs untuk tipe ini
    
    foreach($mytype as $k=>$v)
    { 
      if($did!=''){
        $selected = $base->dbquery("SELECT coaid,coaid_cost,coaid_provision,coaid_doctor FROM department_coa 
                                    where mytype='$v' AND did=$did");
        $default_jasmed = $selected->fields['coaid_provision'];
      }
      else{
        $default_jasmed = '4441';
      }
        
      $coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                  FROM gl_coa
                  WHERE coacode LIKE '4%' AND allow_post=TRUE
                  ORDER BY coacode");
            
      $coacogs = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                    FROM gl_coa
                    WHERE (coacode LIKE '4%' OR coacode LIKE '5%') AND allow_post=TRUE
                    ORDER BY coacode");
      
      $coadoctor = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                  FROM gl_coa
                  WHERE coacode LIKE '4%' AND allow_post=TRUE
                  ORDER BY coacode");

      $cmbcoa = $coa->getMenu2("mytype[".$v."]",$this->get_var($v,$selected->fields['coaid']),true,false,0,'class="textbox pilih_coa"');
      $cmbcogs = $coacogs->getMenu2("mytypecogs[".$v."]",$this->get_var($v,$selected->fields['coaid_cost']),true,false,0,'class="textbox pilih_coa"');
      $cmbdoctor = $coadoctor->getMenu2("mytypedoctor[".$v."]",$this->get_var($v,$selected->fields['coaid_doctor']),true,false,0,'class="textbox pilih_coa"');

      if(in_array($v,$mytype_ex)){
        $cmbcogs = '';
        $cmbdoctor = '';
      }
      
      $tpl->assignDynamic('row',array(
          'VCOA' => $cmbcoa,
          'VCOACOGS' => $cmbcogs,
          'VCOADOCTOR' => $cmbdoctor,
          'TCOA' => $k,
       ));
      //$selected->fields['coaid'] = '';
       $tpl->parseConcatDynamic('row');
    }

    $tpl->assign(array(
      'MOD'         => $this->get_var('mod','','txt'),
      'CBSMFG'      => $cb_smfg,
      'KHUSUS_DISPLAY' => $khusus_display,
      'KHUSUS_CHECKED' => $khusus_checked,
      'CB_DEPT_TYPE'  => $cb_dept_type,
      'CBINACTIVE'  => $cb_inactive,
      'KODE' =>  $base->getLang('Kode'),
      'DEPT_CODE' => $rs->fields['dept_code'],
      'NAMA' => $base->getLang('Nama'),
      'DEPTNAME'   => $rs->fields['name_short'],
      'NAMA_LONG'  => $base->getLang('Nama Poliklinik'),
      'DEPTNAME_LONG' => $rs->fields['name_formal'],
      'TELEPON' => $base->getlang('Telepon'),
      'IPHONE' => $rs->fields['iphone'],
      'TIPE' => $base->getLang('Tipe'),
      'DESKRIPSI' => $base->getLang('Deskripsi'),
      'DESCRIPTION' => $rs->fields['description'],
      'DEPT_CODE_BPJS' => $rs->fields['bpjs_dept_code'],
      'JAM_KERJA' => $base->getLang('Jam Kerja'),
      'START' => $rs2->fields['start_hour'],
      'END' => $rs2->fields['end_hour'],
      'LOKASI' => $base->getLang('Lokasi'),
      'DEPT_LOCATION' => $rs->fields['dept_location'],
      'DID' => $rs->fields['did'],
      'Y' => $base->getLang('Ya'),
      'T' => $base->getLang('Tidak'),
      'DOBACK' => $base->getLang('Kembali'),
      'COA' => $base->getLang('COA'),
      'SALES' => $base->getLang('COA SALES'),
      'CONSULT_IN'  =>  $base->getLang('COA Consult Fee (inpatient)'),
      'CONSULT_OUT' =>  $base->getLang('COA Consult Fee (outpatient)'),
      'OT_IN' =>  $base->getLang('COA OT Fee (inpatient)'),
      'OT_OUT'  =>  $base->getLang('COA OT Fee (outpatient)'),//Kode Transaksi Dokter Visite
      'TREATMENT_IN'  =>  $base->getLang('COA Treatment Fee (inpatient)'),
      'TREATMENT_OUT' =>  $base->getLang('COA Treatment Fee (outpatient)'),//Kode Transaksi Dokter Visite
      'SID' => MYSID,
      'COSTC'=>$base->getLang('Cost Center'),
      'JDOC'=>$base->getLang('Jasa Hutang Dokter'),
      'LOKASI PLASMA' =>  $base->getLang('Lokasi Plasma'),
      'cbPlasma'      =>  $cbPlasma,
      'MENU_LIST_D'=> $base->getLang('Menu List Department'),//add icep 100712   
      'NEED_ANASTESI_CHECKED' => $rs->fields['need_anastesi']=='t' ? 'checked' : '', 
      'CB_MENU_LIST_D'=>$rs_dept->getMenu2('is_dept_list',$is_dept_list,true,false,0,'id="is_dept_list" class="textbox" onChange="cek_khusus();"'),
      'VCOSTC' => $rs4->getMenu2('dccid',$rs->fields['dccid'],true,false,0, 'class="textbox pilih_coa"'),
      'VJDOC' => $rs5->getMenu2('jdoc',$this->get_var('jdoc',$default_jasmed),true,false,0, 'class="textbox pilih_coa"'),

      'CB_DGID' => $cb_dgid,
    ));

    $pplid_medik = $this->_cb_pos_pl($base,'pplid_medik',$rs->fields['pplid_medik']);
    $pplid_perawat = $this->_cb_pos_pl($base,'pplid_keperawatan',$rs->fields['pplid_keperawatan']);
    $pplid_bhp = $this->_cb_pos_pl($base,'pplid_bhp',$rs->fields['pplid_bhp']);
    $pplid_alat = $this->_cb_pos_pl($base,'pplid_alat',$rs->fields['pplid_alat']);
    $pplid_adm = $this->_cb_pos_pl($base,'pplid_adm',$rs->fields['pplid_adm']);
	
	$rstipepoli  = $base->dbQuery("SELECT type_name,mtdid FROM mst_type_dept ORDER BY mtdid");
    $cbtipepoli =  $rstipepoli->getMenu2('kode_satusehat',$rs->fields['kode_satusehat'],true,false,0, ' class="textbox"');

	// BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
    $mteocids = array();
    if ($did != '') {
      $rs_eoc_existing = $base->dbQuery("SELECT mteocid FROM department_episodeofcare WHERE did = $did");
      while (!$rs_eoc_existing->EOF) {
        $mteocids[] = $rs_eoc_existing->fields['mteocid'];
        $rs_eoc_existing->MoveNext();
      }
    }
    $rs_eoc = $base->dbQuery("SELECT display, mteocid FROM mst_type_episodeofcare ORDER BY display");
    $cb_eoc = $rs_eoc->getMenu2('mteocid[]', $mteocids, false, true, 0, 'id="mteocid" class="select2"');
    // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END
	
    $tpl->assign(array(
      'TOMBOL'=> '<input type="button" class="buttons" name="tambah2" value="Tambah Akun Baru" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.SID.'\', \'myname\', \'600\', \'400\', \'auto\')">',
      'cb_tindakan_medik' => $pplid_medik,
      'cb_bhp' => $pplid_bhp,
      'cb_tindakan_perawat' => $pplid_perawat,
      'cb_alat' => $pplid_alat,
      'cb_adm' => $pplid_adm,
      'sel_f_mobile' => $rs->fields['is_mobile'] != 't' ? 'selected' : '',
      'sel_t_mobile' => $rs->fields['is_mobile'] == 't' ? 'selected' : '',
	  'CBTIPEPOLI' => $cbtipepoli,
	  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
      'CB_EOC' => $cb_eoc,
      // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END
      //'VCONSULT_IN' => $consultIn->getMenu2('consultin',$this->get_var('consultin',$rs->fields['coaid']),false,false,0,'class="textbox"'),
      //'VCONSULT_OUT' => $consultOut->getMenu2('consultout',$this->get_var('consultout',$rs->fields['coaid']),false,false,0,'class="textbox"'),
      //'VOT_IN' => $otIn->getMenu2('otin',$this->get_var('otin',$rs->fields['coaid']),false,false,0,'class="textbox"'),
      //'VOT_OUT' => $otOut->getMenu2('otout',$this->get_var('otout',$rs->fields['coaid']),false,false,0,'class="textbox"'),
      //'VTREATMENT_IN' => $treatmentIn->getMenu2('treatmentin',$this->get_var('treatmentin',$rs->fields['coaid']),false,false,0,'class="textbox"'),
      //'VTREATMENT_OUT' => $treatmentOut->getMenu2('treatmentout',$this->get_var('treatmentout',$rs->fields['coaid']),false,false,0,'class="textbox"'),
      ));

    $this->tpl = $tpl;
  }/*}}}*/

	function sub_poly_edit_25sep2020($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('poly_edit.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('SID',SID);
		$did = $this->get_var('did');
		
		#if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
		$sql = "SELECT * FROM department WHERE did='" . $this->Q['did']."'";
		$rs = $base->dbquery($sql);
		$plid = $rs->fields['plid'];

		$sql2 = "SELECT * FROM department WHERE did='" . $this->Q['did'] . "'";
		$rs2 = $base->dbquery($sql2);
		$dccid=$rs->fields['dccid'];
		$sql4 = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center";
    	$rs4 = $base->dbquery($sql4);
    	$tpl->assign('VCOSTC', $rs4->getMenu2('dccid',$dccid,false,false,0, 'class="textbox"'));
			
		$sqP = "SELECT plname,plid FROM plasma_lokasi";
  	$rsP = $base->dbquery($sqP);
		$cbPlasma = $rsP->getMenu2('plid', $plid, true,false,0, 'class="textbox"');
        
        //add icep 100712,  Flaging untuk keperluan list department di laporan atau menu2 lainnya yang berhubungan
        $is_dept_list = $rs->fields['is_dept_list'];
        $rs_dept = $base->dbquery("(SELECT 'Administrasi', 1) UNION ALL
                    (SELECT 'Polikklinik dan UGD', 2) UNION ALL
                    (SELECT 'Unit Penunjang', 3) UNION ALL 
                    (SELECT 'Office', 4) UNION ALL
                    (SELECT 'Other', 5)");
       
    $rs_smfg = $base->dbQuery("SELECT 'COE SMF', 1 UNION ALL 
                              SELECT 'GENERAL SMF', 2 UNION ALL
                              SELECT 'ANCILLARY' , 3 UNION ALL
                              SELECT 'OTHERS' , 4 ");
    $cb_smfg = $rs_smfg->getMenu2('smfg',$rs->fields['smf_group'],true,false,0,'id="smfg" class="textbox"');
 
		if (!$rs)
		{
		}
		else
		{
      $khusus_display = 'none';
      $khusus_checked = '';
      if ($rs->fields['is_dept_list']==3 && $rs->fields['dept_type']=='1')
      {
        $khusus_display = '';
        $khusus_checked = 'checked';
      }
			$tpl->assign('TITLE', $base->getLang('Edit Detail Poliklinik') );
			$tpl->assign(array(
        'CBSMFG'      => $cb_smfg,
        'KHUSUS_DISPLAY' => $khusus_display,
        'KHUSUS_CHECKED' => $khusus_checked,
				'KODE' =>  $base->getLang('Kode'),
				'DEPT_CODE' => $rs->fields['dept_code'],
				'NAMA' => $base->getLang('Nama'),
				'DEPTNAME'   => $rs->fields['name_short'],
				'NAMA_LONG'  => $base->getLang('Nama Poliklinik'),
				'DEPTNAME_LONG' => $rs->fields['name_formal'],
				'TELEPON' => $base->getlang('Telepon'),
				'IPHONE' => $rs->fields['iphone'],
				'TIPE' => $base->getLang('Tipe'),
				'DESKRIPSI' => $base->getLang('Deskripsi'),
				'DESCRIPTION' => $rs->fields['description'],
				'DEPT_CODE_BPJS' => $rs->fields['bpjs_dept_code'],
				'JAM_KERJA' => $base->getLang('Jam Kerja'),
				'START' => $rs2->fields['start_hour'],
				'END' => $rs2->fields['end_hour'],
				'LOKASI' => $base->getLang('Lokasi'),
				'DEPT_LOCATION' => $rs->fields['dept_location'],
				'DID' => $rs->fields['did'],
				'Y' => $base->getLang('Ya'),
				'T' => $base->getLang('Tidak'),
				'DOBACK' => $base->getLang('Kembali'),
				  'COA' => $base->getLang('COA'),
				  'SALES' => $base->getLang('COA SALES'),
				'CONSULT_IN'	=>	$base->getLang('COA Consult Fee (inpatient)'),
				'CONSULT_OUT'	=>	$base->getLang('COA Consult Fee (outpatient)'),
				'OT_IN'	=>	$base->getLang('COA OT Fee (inpatient)'),
				'OT_OUT'	=>	$base->getLang('COA OT Fee (outpatient)'),//Kode Transaksi Dokter Visite
				'TREATMENT_IN'	=>	$base->getLang('COA Treatment Fee (inpatient)'),
				'TREATMENT_OUT'	=>	$base->getLang('COA Treatment Fee (outpatient)'),//Kode Transaksi Dokter Visite
				'SID' => MYSID,
				'COSTC'=>$base->getLang('Cost Center'),
				'JDOC'=>$base->getLang('Jasa Hutang Dokter'),
				'LOKASI PLASMA'	=>	$base->getLang('Lokasi Plasma'),
				'cbPlasma'			=>	$cbPlasma,
                'MENU_LIST_D'=> $base->getLang('Menu List Department'),//add icep 100712  
                'CB_MENU_LIST_D'=>$rs_dept->getMenu2('is_dept_list',$is_dept_list,false,false,0,'id="is_dept_list" class="textbox" onChange="cek_khusus();"'),//add icep 100712 
				'NEED_ANASTESI_CHECKED' => $rs->fields['need_anastesi']=='t' ? 'checked' : '', 
			));
			//$sql4 = "SELECT * FROM department_coa where mytype='consult_in'";
			$mytype = array(
				'COA Consult Fee (inpatient)' 		=> 'consult_in',
				'COA Consult Fee (outpatient)' 		=> 'consult_out',
				'COA OT Fee (inpatient)' 			=> 'ot_in',
				'COA OT Fee (outpatient)' 			=> 'ot_out',
				'COA Treatment Fee (inpatient)' 	=> 'treatment_in',
				'COA Treatment Fee (outpatient)' 	=> 'treatment_out',
				'COA MCU' 							=> 'mcu',
/*        'COA PAKET Treatment Fee (outpatient)'  => 'paket_tindakan_rajal',
        'COA PAKET Treatment Fee (inpatient)'  => 'paket_tindakan_ranap',
        'COA PAKET OK (outpatient)'  => 'paket_ok_rajal',
        'COA PAKET OK (inpatient)'  => 'paket_ok_ranap',
        'COA PAKET Visite'  => 'paket_visite',*/
				'COA JP (inpatient)' 				=> 'jp_in',
				'COA JP (outpatient)'				=> 'jp_out',
				'COA BAHP (inpatient)' 				=> 'bahp_in',
				'COA BAHP (outpatient)' 			=> 'bahp_out',
				'COA OTHER (inpatient)' 			=> 'other_in',
				'COA OTHER (outpatient)' 			=> 'other_out',
			);
			
			$mytype_ex = array('jp_in', 'jp_out', 'bahp_in', 'bahp_out', 'other_in', 'other_out');  // hide cogs untuk tipe ini
			
			foreach($mytype as $k=>$v)
			{	
				$selected = $base->dbquery("SELECT coaid,coaid_cost,coaid_provision FROM department_coa 
						where mytype='$v' AND did=$did");
					
				$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
										FROM gl_coa
										WHERE coacode LIKE '4%' AND allow_post=TRUE
										ORDER BY coacode");
							
				$coacogs = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
											FROM gl_coa
											WHERE (coacode LIKE '4%' OR coacode LIKE '5%') AND allow_post=TRUE
											ORDER BY coacode");
				
				$cmbcoa = $coa->getMenu2("mytype[".$v."]",$this->get_var($v,$selected->fields['coaid']),true,false,0,'class="textbox"');
				$cmbcogs = $coacogs->getMenu2("mytypecogs[".$v."]",$this->get_var($v,$selected->fields['coaid_cost']),true,false,0,'class="textbox"');
				
				if(in_array($v,$mytype_ex))
					$cmbcogs = '';
				
				$tpl->assignDynamic('row',array(
                    'VCOA' => $cmbcoa,
                    'VCOACOGS' => $cmbcogs,
                    'TCOA' => $k,
                 ));
                //$selected->fields['coaid'] = '';
                 $tpl->parseConcatDynamic('row');
			}
			
			$rs5 = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
					FROM gl_coa
					WHERE coacode LIKE '2%' AND allow_post=TRUE
					ORDER BY coacode");
			$tpl->assign('VJDOC', $rs5->getMenu2('jdoc',$this->get_var('jdoc',$selected->fields['coaid_provision']),false,false,0, 'class="textbox"'));
		
			//print_r($rs);	
		  
      $pplid_medik = $this->_cb_pos_pl($base,'pplid_medik',$rs->fields['pplid_medik']);
      $pplid_perawat = $this->_cb_pos_pl($base,'pplid_keperawatan',$rs->fields['pplid_keperawatan']);
      $pplid_bhp = $this->_cb_pos_pl($base,'pplid_bhp',$rs->fields['pplid_bhp']);
      $pplid_alat = $this->_cb_pos_pl($base,'pplid_alat',$rs->fields['pplid_alat']);
      $pplid_adm = $this->_cb_pos_pl($base,'pplid_adm',$rs->fields['pplid_adm']);
			$tpl->assign(array(
					'TOMBOL'=> '<input type="button" class="buttons" name="tambah2" value="Tambah Akun Baru" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.SID.'\', \'myname\', \'600\', \'400\', \'auto\')">',
          'cb_tindakan_medik' => $pplid_medik,
          'cb_bhp' => $pplid_bhp,
          'cb_tindakan_perawat' => $pplid_perawat,
          'cb_alat' => $pplid_alat,
          'cb_adm' => $pplid_adm
					//'VCONSULT_IN' => $consultIn->getMenu2('consultin',$this->get_var('consultin',$rs->fields['coaid']),false,false,0,'class="textbox"'),
					//'VCONSULT_OUT' => $consultOut->getMenu2('consultout',$this->get_var('consultout',$rs->fields['coaid']),false,false,0,'class="textbox"'),
					//'VOT_IN' => $otIn->getMenu2('otin',$this->get_var('otin',$rs->fields['coaid']),false,false,0,'class="textbox"'),
					//'VOT_OUT' => $otOut->getMenu2('otout',$this->get_var('otout',$rs->fields['coaid']),false,false,0,'class="textbox"'),
					//'VTREATMENT_IN' => $treatmentIn->getMenu2('treatmentin',$this->get_var('treatmentin',$rs->fields['coaid']),false,false,0,'class="textbox"'),
					//'VTREATMENT_OUT' => $treatmentOut->getMenu2('treatmentout',$this->get_var('treatmentout',$rs->fields['coaid']),false,false,0,'class="textbox"'),
					));
			//$rs4->moveFirst();
			/*$tpl->assign(array(
					'SGMTV' => $rs4->getMenu2('gmtid_visite',$rs->fields['gmtid_visite'],false,false,0,'class="textbox"')					
					));*/
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_poly_update($base)/*{{{*/
  {
    //$base->db->debug = true;

    $tpl = $base->_get_tpl('one_var.html');
    $mod = $this->get_var('mod','','txt');
    $did = $this->get_var('did','','int');
    $tpl->assign('SID',SID);

    $sqli = array();
        
    //last edit icep 100712
    /*$sql = "SELECT dept_type,dept_code,name_short,name_formal,iphone,description,start_hour,end_hour,dept_location,modify_id,modify_time,dccid,is_dept_list,bpjs_dept_code,plid , smf_group, pplid_medik, pplid_bhp, pplid_adm, pplid_alat, pplid_keperawatan
        FROM department WHERE did=$did";*/

    $record = array();

    if($did=='') // add
    {
      $add = true;
      $did = $base->dbGetOne("SELECT nextval('department_did_seq')");
      $record['did'] = $did;
    }
    
    $record['bpjs_dept_code'] = $this->get_var('bpjs_dept_code');
    $record['dept_code'] = $this->get_var('dept_code');
    $record['name_short'] = $this->get_var('deptname');
    $record['name_formal'] = $this->get_var('deptname_long');
    $record['iphone'] = $this->get_var('iphone');
    $record['description'] = $this->get_var('description');
    $record['start_hour'] = $this->get_var('start_hour');
    $record['end_hour'] = $this->get_var('end_hour');
    $record['dept_location'] = $this->get_var('dept_location');
    $record['modify_id'] = $_SESSION['userdata']->pid;
    $record['modify_time'] = date('Y-m-d');
    $record['dccid'] = $this->get_var('dccid','null');
    $record['plid'] = $this->get_var('plid','null');
    $record['is_dept_list'] = $this->get_var('is_dept_list');//add icep 100712
    $record['need_anastesi'] = $this->get_var('need_anastesi','f'); 
    $record['smf_group'] = $this->get_var('smfg',''); 
    $record['dept_type'] = '0';
    $record['pplid_medik'] = $this->get_var('pplid_medik');
    $record['pplid_keperawatan'] = $this->get_var('pplid_keperawatan');
    $record['pplid_bhp'] = $this->get_var('pplid_bhp');
    $record['pplid_alat'] = $this->get_var('pplid_alat');
    $record['pplid_adm'] = $this->get_var('pplid_adm');
    $record['dept_type'] = $this->get_var('dept_type');
    $record['is_inactive'] = $this->get_var('is_inactive');
    $record['is_del'] = $record['is_inactive'];
    $record['is_mobile'] = $this->get_var('is_mobile', '', 'txt');
	$record['is_vip'] = $this->get_var('is_vip', '', 'txt');
	$record['kode_satusehat'] = $this->get_var('kode_satusehat', 0, 'int');
    $record['dgid'] = $this->get_var('dgid');

    if (($record['is_dept_list'] == 3) && ($this->get_var('dept_type')==1))
    {
      $record['dept_type'] = '1';
    }

    $sql = "SELECT * FROM department WHERE did = $did";
    $rs = $base->dbquery($sql);

    if($add==true) // add      
      $sqli[] = $base->db->getInsertSQL($rs,$record);
    else
      $sqli[] = $base->db->getUpdateSQL($rs,$record);

	// BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
    $mteocids = array_filter(array_map('intval', (array) $this->get_var('mteocid', array(), 'int')));
    $sqli[] = "DELETE FROM department_episodeofcare WHERE did = $did";
    if (count($mteocids) > 0) {
      $ids = implode(', ', $mteocids);
      $sqli[] = "INSERT INTO department_episodeofcare (did, mteocid)
                 SELECT $did, mteocid FROM mst_type_episodeofcare WHERE mteocid IN ($ids)";
    }
    // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END
        
    $mytype = $this->get_var('mytype');
    $mytypecogs = $this->get_var('mytypecogs');
    $mytypedoctor = $this->get_var('mytypedoctor');

    foreach($mytype as $k=>$v)
    {
      $sql2 = "SELECT * FROM department_coa WHERE mytype='$k' AND did=$did";
      $rs2 = $base->dbquery($sql2);
      //var_dump($mytype[$k]);
			
      $record2 = array();
      $record2['coaid'] = $mytype[$k];
      $record2['coaid_cost'] = $mytypecogs[$k];
      $record2['coaid_doctor'] = $mytypedoctor[$k];
      $record2['modify_id'] = $_SESSION['userdata']->pid;
      $record2['modify_time'] = date('Y-m-d');
      $record2['coaid_provision'] = $this->get_var('jdoc');
    
			if($mytype[$k] != 0 ){
      if($rs2->EOF)
      {
        $record2['create_id'] = $_SESSION['userdata']->pid;
        $record2['create_time'] = date('Y-m-d');
        $record2['did'] = $did;
        $record2['mytype'] = $k;        
      
        $sqli[] = $base->db->getInsertSQL($rs2,$record2);
      }
      else
        $sqli[] = $base->db->getUpdateSQL($rs2,$record2);       
			}
    }
    
    
    // khusus untuk LAB dan RAD, update juga ke parameter/tindakan masing2
    if($did == 15)
    {
      $sqli[] = "UPDATE laboratory_param 
                 SET coaid = ".$mytype['treatment_out'].",
                     coaid_inpatient = ".$mytype['treatment_in'].",
                     coaid_cost = ".$mytypecogs['treatment_out'].",
                     coaid_cost_inpatient = ".$mytypecogs['treatment_in'].",
                     coaid_provision = ".$this->get_var('jdoc');
    } 
    if($did == 16)
    {
      $sqli[] = "UPDATE radiologi_setup 
                 SET coaid = ".$mytype['treatment_out'].",
                     coaid_inpatient = ".$mytype['treatment_in'].",
                     coaid_cost = ".$mytypecogs['treatment_out'].",
                     coaid_cost_inpatient = ".$mytypecogs['treatment_in'].",
                     coaid_provision = ".$this->get_var('jdoc');
    } 
    
    if($base->db->debug == true)
    {
      echo '<pre>';
      print_r($this->P);
      print_r($sqli);
      echo '</pre>';
      die('DEBUG');
    }

    
    $ret = $base->array_trans_execute($sqli, $base->db->debug);
    
    // SYNC MOBILE DATA
    $config = $this->set_config_api_upload($base);
    $rsid = $config['rsid_v2'];
    $token = $config['token_v2'];

    $data_dept['did']  = $did;
    $data_dept['name_short']   = $this->get_var('deptname');
    $data_dept['rsid']   = $rsid;
    $data_dept['is_active'] = $this->get_var('is_mobile') == 't' ? true : false;
    $arr[] = $data_dept;

    $arr_data['rskey'] = $token;
    $arr_data['rsid'] = $rsid;
    $arr_data['data'] = $arr;
    $json_data = json_encode($arr_data);
    $item_act = 'add';
    $result_push = $this->sub_PushApi($base, '/push/hospital_save_poli', $item_act, $json_data);
    // $value = json_decode($result_push, true);
    // SYNC MOBILE DATA

    if ($ret == '')
    {
      $tpl->assign('ONE','<script>window.location.replace(\'index.php?mod='.$mod.'&cmd=poly_dept_list&name='.$record['name_formal'].'&'.MYSID.'\');</script>');
    }
    else //error
    {
      $tpl->Assign('ONE',$ret);
    }       
    
    $this->tpl = $tpl;

  }/*}}}*/

	function sub_poly_update_25sep2020($base)/*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('one_var.html');
		$did = $this->get_var('did');
		$tpl->assign('SID',SID);

        $sqli = array();
        
		//last edit icep 100712
        $sql = "SELECT dept_type,dept_code,name_short,name_formal,iphone,description,start_hour,end_hour,dept_location,modify_id,modify_time,dccid,is_dept_list,bpjs_dept_code,plid , smf_group, pplid_medik, pplid_bhp, pplid_adm, pplid_alat, pplid_keperawatan
				FROM department WHERE did=$did";
		$rs = $base->dbquery($sql);
		
		$record = array();
		$record['bpjs_dept_code'] = $this->get_var('bpjs_dept_code');
		$record['dept_code'] = $this->get_var('dept_code');
		$record['name_short'] = $this->get_var('deptname');
		$record['name_formal'] = $this->get_var('deptname_long');
		$record['iphone'] = $this->get_var('iphone');
		$record['description'] = $this->get_var('description');
		$record['start_hour'] = $this->get_var('start_hour');
		$record['end_hour'] = $this->get_var('end_hour');
		$record['dept_location'] = $this->get_var('dept_location');
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['modify_time'] = date('Y-m-d');
		$record['dccid'] = $this->get_var('dccid');
		$record['plid'] = $this->get_var('plid');
        $record['is_dept_list'] = $this->get_var('is_dept_list');//add icep 100712
		$record['need_anastesi'] = $this->get_var('need_anastesi','f');	
    $record['smf_group'] = $this->get_var('smfg',''); 
		$record['dept_type'] = '0';
    $record['pplid_medik'] = $this->get_var('pplid_medik');
    $record['pplid_keperawatan'] = $this->get_var('pplid_keperawatan');
    $record['pplid_bhp'] = $this->get_var('pplid_bhp');
    $record['pplid_alat'] = $this->get_var('pplid_alat');
    $record['pplid_adm'] = $this->get_var('pplid_adm');

    if (($record['is_dept_list'] == 3) && ($this->get_var('dept_type')==1))
    {
      $record['dept_type'] = '1';
    }

		$sqli[] = $base->db->getUpdateSQL($rs,$record);
				
		$mytype = $this->get_var('mytype');
		$mytypecogs = $this->get_var('mytypecogs');
		foreach($mytype as $k=>$v)
		{
			$sql2 = "SELECT * FROM department_coa WHERE mytype='$k' AND did=$did";
			$rs2 = $base->dbquery($sql2);
			# var_dump($mytype[$k]);
			$record2 = array();
			$record2['coaid'] = $mytype[$k];
			$record2['coaid_cost'] = $mytypecogs[$k];
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			$record2['modify_time'] = date('Y-m-d');
			$record2['coaid_provision'] = $this->get_var('jdoc');
			
			if($rs2->EOF)
			{
				$record2['create_id'] = $_SESSION['userdata']->pid;
				$record2['create_time'] = date('Y-m-d');
				$record2['did'] = $did;
				$record2['mytype'] = $k;
				
			
				$sqli[] = $base->db->getInsertSQL($rs2,$record2);
			}
			else
				$sqli[] = $base->db->getUpdateSQL($rs2,$record2);				
		}
		
		
		// khusus untuk LAB dan RAD, update juga ke parameter/tindakan masing2
		if($did == 15)
		{
			$sqli[] = "UPDATE laboratory_param 
					   SET coaid = ".$mytype['treatment_out'].",
					   	   coaid_inpatient = ".$mytype['treatment_in'].",
						   coaid_cost = ".$mytypecogs['treatment_out'].",
						   coaid_cost_inpatient = ".$mytypecogs['treatment_in'].",
						   coaid_provision = ".$this->get_var('jdoc');
		}	
		if($did == 16)
		{
			$sqli[] = "UPDATE radiologi_setup 
					   SET coaid = ".$mytype['treatment_out'].",
					   	   coaid_inpatient = ".$mytype['treatment_in'].",
						   coaid_cost = ".$mytypecogs['treatment_out'].",
						   coaid_cost_inpatient = ".$mytypecogs['treatment_in'].",
						   coaid_provision = ".$this->get_var('jdoc');
		}	
		
		if($base->db->debug == true)
		{
			echo '<pre>';
			print_r($this->P);
			print_r($sqli);
			echo '</pre>';
			die('DEBUG');
		}
		
		$ret = $base->array_trans_execute($sqli);
		if ($ret == '')
		{			
			$tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'index.php?mod=poly_view&did='.$did.'&'.MYSID.'\');</script>');
		}
		else //error
		{
			$tpl->Assign('ONE',$ret);
		}				
		

    $this->tpl = $tpl;

  }/*}}}*/

  /** list daftar tunggu pasien */
  function sub_poly_view_wait($base)/*{{{*/
  {
	//$base->db->debug = true;	
		//print_r(print_r($this->P));
        $dsid = $this->get_var('dsid');
        //print_r($dsid);	
		$tpl = $base->_get_tpl('poly_wait_list.html');
		$tpl->defineDynamicBlock('row');
		$did = @intval($this->get_var('did'));
		$dsid = @intval($this->get_var('dsid'));
		$dsid_new = $this->get_var('dsid');
		$upd = $this->get_var('upd');
		$doc_id = $this->get_var('doc_id');
		$old_doc_id = $this->get_var('old_doc_id');

		// tgl search
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d)	$d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m)	$m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y)	$y=date("Y");
		if (!$tgl_reg) $tgl_reg=date("Y-m-d");
		$tgl_key = $tgl_reg;

    if($upd == 'yes') {
      $sqs = "select pid from doctor_schedule where dsid=".$doc_id;
      $rd = $base->dbQuery($sqs);

      //$sds = "update doctor_schedule set pid=";
      $sqr = "update regpatient set doctor_id={$rd->fields['pid']},dsid={$doc_id}, old_doctor_id={$old_doc_id} where regpid=".$this->get_var('regpid');
      //die($sqr);
      $ok = $base->dbQuery($sqr);

      $sqn = "select b.name_formal 
              from regpatient a, department b 
              where a.current_dept_nr=b.did and a.regpid=".$this->get_var('regpid');
      $name_dept = $base->dbGetOne($sqn);
      
      $sqb = "update bill_patient_row set bill_id=".$rd->fields['pid']." where regpid=".$this->get_var('regpid')." and description='".$name_dept."'";
      $ok = $base->dbQuery($sqb);
      
      die('<script language="javascript">
            window.location.replace(\'?mod=poly_wait_list&did='.$did.'&d='.$d.'&m='.$m.'&y='.$y.'\');
           </script>');
    }
    
		//untuk tgl search
		$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>&nbsp;/&nbsp;\r\n";
   	$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>&nbsp;/&nbsp;\r\n";
   	$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year($y,date('Y')-3,date('Y')) .
            "</select>\r\n";

		$today = getdate(); 
		$hour_now = $today['hours'];

   	$tpl->Assign(array(
							'VTGLREG'=>$tgls,
							'VDID' =>$did,

							'SID' =>SID
								));
		
		$weekday=date("w", mktime(0,0,0,$m,$d,$y));
		
		 //jam schedule dokter`
/*		$sql = "select a.start_hour||'.00 - '||a.end_hour||'.00' as jam,a.dsid 
							 from all_doctor_schedule a,poly_list b,regpatient c 
							 where a.did='$did' and a.weekday='$weekday' and a.did=b.did and b.did=c.current_dept_nr and c.is_discharged='f' and date_part('day',c.reg_date)='$d' 						and date_part('month',c.reg_date)='$m' and date_part('year',c.reg_date)='$y' group by a.dsid,a.start_hour,a.end_hour order by a.dsid ";
*/
		$sql ="	SELECT 	start_hour||'.00 - '||end_hour||'.00 |'||get_doctor_name(pid) as jam, dsid
				FROM 	doctor_schedule 
				WHERE 	weekday='$weekday' and did='$did'";
		
		$rs_jdw = $base->dbquery($sql);
		$dsid=$vdsid=$rs_jdw->fields['dsid'];
		$rs_pil= $base->dbquery("select dsid,start_hour,end_hour from doctor_schedule where weekday='$weekday' and did='$did'");
		
		while(!$rs_pil->EOF)
		{
			if ($rs_pil->fields['start_hour'] <= $hour_now &&  $rs_pil->fields['end_hour'] >= $hour_now)
			{
				$dsid=$rs_pil->fields['dsid'];
				$start_hour = @intval($rs_pil->fields['start_hour']);
			}
			$rs_pil->movenext();
		}
    
		
    if($dsid_new !='') {
      $sqladd1 = "b.dsid = '$dsid_new' AND ";
      $sqladd2 = " AND a.dsid = '$dsid_new' ";
    } else {
      $sqladd1 = "";
      $sqladd2 = "";
    }
    
		//$ddsid = ($this->get_var('dsid') !='') ? $sqladd = "@intval($this->get_var('dsid')) : @intval($dsid);
		$tpl->Assign('VWDAY',$rs_jdw->getmenu2('dsid',$dsid_new,true,false,0,'class="textbox" onchange="this.form.submit();"'));
		if($dsid == ''  &&  $this->get_var('cek') != '1'){
			$tpl->assign('VSUBMIT',"onload=\"select_hour.submit();\"");
			$tpl ->assign('CEK','1');
		}else{
			$tpl->assign('VSUBMIT','');
			$tpl ->assign('CEK','');

		}

//		}else{
//			$tpl->Assign('VWDAY','<font color=maroon>'.'Hari ini tidak ada jadwal dokter'.'</font');
//		}
	
    $deptname = $base->dbgetOne("SELECT name_formal FROM department WHERE did='$did'");
/*	
		if($this->get_var('dsid') != '')die($this->get_var('dsid'));
    $sql = "SELECT
    c.name_real,c.name_marga,a.pid,b.name_short,b.did,to_char(a.reg_date,'DD Mon YYYY') AS reg_date,
    b.name_formal,c.sex,a.regpid,a.status AS nopanggil,
    (SELECT d.nama FROM list_dokter d WHERE pid=a.doctor_id) AS nama_dokter,
    (SELECT e.start_hour||'.00 - '||e.end_hour ||'.00'
     FROM doctor_schedule e 
     WHERE 
			e.pid=a.doctor_id AND 
              date_part('dow',a.reg_date)=e.weekday AND
              date_part('hour',a.reg_date) >= e.start_hour AND
              date_part('hour',a.reg_date) <= e.end_hour
    ) AS jadwal
    FROM person c, regpatient a, department b,all_doctor_schedule f 
    WHERE
			f.dsid='$dsid' AND
			a.current_dept_nr=b.did AND a.pid=c.pid AND
      a.is_discharged='f' AND cast(cast(a.reg_date as text) as timestamp) > (NOW()- interval '1 days') AND 
      cast(cast(a.reg_date as text) as timestamp)< (NOW()+ interval '1 days') AND a.is_in_dept != 't' AND 
      b.did='{$this->Q['did']}' ORDER BY a.regpid
    ";
		
*/ // edited by adit 31.01.2004

        // @since 2004/10/05 14:32:45
		//echo $ddsid;
		/*
        $sql=$sqll = "SELECT 
                    --(SELECT pid FROM list_dokter WHERE pid = b.pid) AS dokter_id, 
					doctor_id AS dokter_id, 
                    c.name_real, c.name_marga, c.sex, a.pid, a.regpid, 
                    a.urutan AS nopanggil, 
                    (select b.start_hour||'.00 - '||b.end_hour||'.00') AS jadwal, 
                    (SELECT text 'f') AS is_janji 
					,a.old_doctor_id AS dokter_old_id 
					, 0 as hcid, b.dsid, b.did, 0  as peid, '0001-01-01 00:00:00' as tgl_janji,a.is_done
					, date(a.reg_date) as reg_date
               FROM 
                    regpatient a, all_doctor_schedule b, person c 
               WHERE 
                    a.pid = c.pid AND a.current_dept_nr='$did' AND 
                    a.current_dept_nr = b.did AND 
                    --b.start_hour <= date_part('hour', a.reg_date) AND 
                    --b.end_hour >= date_part('hour',a.reg_date) AND 
                    --a.dsid='$ddsid' AND 
                    a.is_discharged = 'f' AND 
                    date_part('day', a.reg_date)='$d' AND 
                    date_part('month', a.reg_date)='$m' AND 
                    date_part('year',a.reg_date)='$y' AND 
                    (a.doctor_id = b.pid OR a.old_doctor_id = b.pid) AND weekday = '$weekday' AND 
                    --b.dsid = '$ddsid' AND 
                    $sqladd1 
                    b.dsid = a.dsid AND
                    a.is_perjanjian='f' ";//echo $sqll;
         $sql .="UNION 
				SELECT 
                    (SELECT pid FROM list_dokter WHERE pid = b.pid) AS dokter_id, 
                    a.nama AS name_real, (SELECT text '') AS name_marga, 
                    a.sex,a.pid, (SELECT integer '-1') AS regpid, 
                    a.urutan AS nopanggil, 
                    (select b.start_hour||'.00 - '||b.end_hour||'.00') AS jadwal, 
                    (SELECT text 't') AS is_janji 
					,NULL AS dokter_old_id , hcid, a.dsid, a.did,a.peid,a.tgl_janji, 'f' as is_done
					,'0001-01-01' as reg_date
               FROM 
                    perjanjian a, all_doctor_schedule b 
               WHERE 
                    a.dsid = b.dsid AND 
                    DATE(a.tgl_janji) = DATE('$y-$m-$d') 
                    --AND a.dsid = '$ddsid'
                    $sqladd2
               ORDER BY nopanggil";#echo $sqll;
		*/
        //print $sql;			
		$weekday=date('w', mktime(0,0,0,$this->get_var('m', date('m')),$this->get_var('d', date('d')),$this->get_var('y', date('Y')))); 
		$sqc = "
				select a.dwbid, date_part('hour', a.date_work) as hour
					   , date_part('minute', a.date_work) as minute
					   , b.spare_time, b.start_hour, b.start_minute
				from doctor_work_begin a, doctor_schedule b
				where b.pid=a.doc_id and b.weekday=".$weekday."
					  and date(a.date_work)='".$tgl_reg."'
					  and b.dsid=".@intval($dsid_new);								
		$rc = $base->dbQuery($sqc);
		
		$jadwal_dokter = $base->dbGetOne("select (b.start_hour||'.00 - '|| b.end_hour ||'.00') as jadwal from doctor_schedule b where b.dsid = " . @intval($dsid_new));
		
		$dept_inap = "(select did from department where dept_code='RI')";
		/*
		if($rc->EOF) {							
				$sql = "SELECT * FROM ( ";
				$sql .= "SELECT
						 a.pid, a.name_real, a.name_marga, a.date_birth,
						 a.birth_place, a.sex, a.addr_str, b.doctor_id,b.ifirm_id,
						 b.current_dept_nr, b.reg_date, b.regpid, c.name_formal,b.urutan,b.is_done, 0 as peid
					   FROM
						 person a, regpatient b, department c
					   WHERE
						 a.pid = b.pid AND b.current_dept_nr = c.did AND
						 b.current_dept_nr != {$dept_inap} AND
						 b.is_discharged = 'f' AND is_perjanjian = 'f' AND 
						 b.dsid=".@intval($dsid_new)." AND 
						 b.urutan <> 0 
						 ";
				$sql .= " AND date(b.reg_date)='".$tgl_key."'";
				$sql .= " UNION ALL 
						SELECT a.pid,a.nama, '' as name_marga, a.date_birth
							   , a.birth_place, a.sex, a.alamat as addr_str, a.doctor_id
							   , 0 as ifirm_id, a.did as current_dept_nr
							   ,a.tgl_janji as reg_date, 0 as regpid
							   , 'Appointment' as name_formal, a.urutan, 'f' as is_done, a.peid
						FROM perjanjian a
						WHERE date(a.tgl_janji)='".$tgl_key."' and a.dsid=".@intval($dsid_new)." 
						";
				$sql .= " UNION ALL
						SELECT b.pid, b.name_real, b.name_marga, b.date_birth
							   , b.birth_place, b.sex, b.addr_str, c.doctor_id
							   , c.ifirm_id, c.current_dept_nr, a.konsul_date as reg_date
							   , c.regpid, 'Consultation' as name_formal
							   , a.urutan,'f' as is_done, 0 as peid
						FROM order_konsul a, person b, regpatient c
						WHERE a.to_doctor_id = (select d.pid from doctor_schedule d where dsid=".@intval($dsid_new).") AND a.is_finished='f' AND
							  (a.regpid = c.regpid AND c.pid = b.pid)
							  and date(a.konsul_date)='".$tgl_key."'
						";
				$sql .= ") z ";
				$sql .= " ORDER BY date(reg_date),urutan";//b.reg_date	
			} else {
				// query next patient berhubungan dengan no urut antrian
				$squ = "
						select count(a.regpid) as regpid_count
						from regpatient a
						where date(a.reg_date)='".$tgl_key."' and a.dsid = '{$dsid_new}'
							  and a.current_dept_nr != (select did from department
														  where dept_code='RI')
							  and a.is_discharged = 'f' and a.is_done='t'
						";
				$regpid_count = $base->dbGetOne($squ);
				$plasma_next = @intval($regpid_count) + $base->kcfg['plasma'];
				
				$sql = "
						(SELECT * FROM (
					 SELECT a.pid, a.name_real, a.name_marga, a.date_birth,
							 a.birth_place, a.sex, a.addr_str, b.doctor_id,b.ifirm_id,
							 b.current_dept_nr, b.reg_date, b.regpid, c.name_formal
							 ,b.urutan,b.is_done, 'a' as tipe, b.examine_period, 0 as peid
								   FROM
									 person a, regpatient b, department c
								   WHERE
									 a.pid = b.pid AND b.current_dept_nr = c.did AND
									 b.current_dept_nr != (select did from department where dept_code='RI') AND
									 b.is_discharged = 'f' AND is_perjanjian = 'f' AND 
						 			 b.urutan <> 0 AND 
									 b.dsid='{$dsid_new}' 
						AND date(b.reg_date)='".$tgl_key."'
				UNION ALL
					  SELECT a.pid,a.nama, '' as name_marga, a.date_birth
							   , a.birth_place, a.sex, a.alamat as addr_str, a.doctor_id
							   , 0 as ifirm_id, a.did as current_dept_nr
							   ,a.tgl_janji as reg_date, a.peid as regpid
							   , 'Appointment' as name_formal, a.urutan, 'f' as is_done, 'b' as tipe, 0 as examine_period, a.peid
									FROM perjanjian a
									WHERE date(a.tgl_janji)='".$tgl_key."' and a.dsid='{$dsid_new}'
					 UNION ALL
					 SELECT b.pid, b.name_real, b.name_marga, b.date_birth
							   , b.birth_place, b.sex, b.addr_str, c.doctor_id
							   , c.ifirm_id, c.current_dept_nr, a.konsul_date as reg_date
							   , a.okid as regpid, 'Consultation' as name_formal
							   , a.urutan,'f' as is_done, 'c' as tipe, 0 as examine_period, 0 as peid
									FROM order_konsul a, person b, regpatient c
									WHERE a.to_doctor_id = (select d.pid from doctor_schedule d where dsid='{$dsid_new}') AND a.is_finished='f' AND
										  a.regpid = c.regpid AND c.pid = b.pid
										  and date(a.konsul_date)='".$tgl_key."'
				) z
				ORDER BY date(reg_date),tipe,urutan LIMIT ".$plasma_next.")
UNION ALL

(SELECT * FROM (
					 SELECT a.pid, a.name_real, a.name_marga, a.date_birth,
						 a.birth_place, a.sex, a.addr_str, b.doctor_id,b.ifirm_id,
						 b.current_dept_nr, b.reg_date, b.regpid, c.name_formal
						 ,b.urutan,b.is_done, 'a' as tipe, b.examine_period, 0 as peid
								   FROM
									 person a, regpatient b, department c
								   WHERE
									 a.pid = b.pid AND b.current_dept_nr = c.did AND
									 b.current_dept_nr != (select did from department where dept_code='RI') AND
									 b.is_discharged = 'f' AND is_perjanjian = 'f' AND 
									 b.dsid='{$dsid_new}' AND 
						 			 b.urutan <> 0 
						AND date(b.reg_date)='".$tgl_key."'
				UNION ALL
					  SELECT a.pid,a.nama, '' as name_marga, a.date_birth
							   , a.birth_place, a.sex, a.alamat as addr_str, a.doctor_id
							   , 0 as ifirm_id, a.did as current_dept_nr
							   ,a.tgl_janji as reg_date, a.peid as regpid
							   , 'Appointment' as name_formal, a.urutan, 'f' as is_done, 'b' as tipe, 0 as examine_period, a.peid
									FROM perjanjian a
									WHERE date(a.tgl_janji)='".$tgl_key."' and a.dsid='{$dsid_new}'
					 UNION ALL
					 SELECT b.pid, b.name_real, b.name_marga, b.date_birth
							   , b.birth_place, b.sex, b.addr_str, c.doctor_id
							   , c.ifirm_id, c.current_dept_nr, a.konsul_date as reg_date
							   , a.okid as regpid, 'Consultation' as name_formal
							   , a.urutan,'f' as is_done, 'c' as tipe, 0 as examine_period, 0 as peid
									FROM order_konsul a, person b, regpatient c
									WHERE a.to_doctor_id = (select d.pid from doctor_schedule d where dsid='{$dsid_new}') AND a.is_finished='f' AND
										  (a.regpid = c.regpid AND c.pid = b.pid)
										  and date(a.konsul_date)='".$tgl_key."'
				) z
				WHERE pid NOT IN
				(
				SELECT pid FROM (
					 SELECT a.pid,a.name_real,b.regpid,b.reg_date,b.urutan, 'a' as tipe
								   FROM
									 person a, regpatient b, department c
								   WHERE
									 a.pid = b.pid AND b.current_dept_nr = c.did AND
									 b.current_dept_nr != (select did from department where dept_code='RI') AND
									 b.is_discharged = 'f' AND is_perjanjian = 'f' AND
									 b.dsid='{$dsid_new}' AND 
						 			 b.urutan <> 0 
						AND date(b.reg_date)='".$tgl_key."'
				UNION ALL
					  SELECT a.pid, a.nama as name_real, a.peid as regpid, a.tgl_janji as reg_date
							 , a.urutan, 'b' as tipe
									FROM perjanjian a
									WHERE date(a.tgl_janji)='".$tgl_key."' and a.dsid='{$dsid_new}'
					 UNION ALL
					 SELECT b.pid, b.name_real,a.okid as regpid, a.konsul_date as reg_date
							, a.urutan, 'c' as tipe
									FROM order_konsul a, person b, regpatient c
									WHERE a.to_doctor_id = (select d.pid from doctor_schedule d where dsid='{$dsid_new}') AND a.is_finished='f' AND
										  (a.regpid = c.regpid AND c.pid = b.pid)
										  and date(a.konsul_date)='".$tgl_key."'
				) z
				ORDER BY date(reg_date),tipe,urutan LIMIT ".$plasma_next."
                )
				ORDER BY date(reg_date),urutan)
						";						
			}
		*/
		
		$sql = "SELECT * FROM (
						SELECT c.pid,b.regpid,myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) as name_real,c.name_nick
							   , d.ifirm_name, e.name_formal,b.is_perjanjian
							   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq, 0 as peid
						FROM regpatient_sequence a
							 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f' AND b.is_discharged='f' 
							 LEFT JOIN person c ON c.pid=b.pid
							 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
							 LEFT JOIN department e ON e.did=b.current_dept_nr
						UNION ALL
						SELECT c.pid,b.peid,(CASE WHEN b.pid IS NULL THEN b.nama ELSE myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) END) as name_real,c.name_nick
							   , '' as ifirm_name, 'Appointment' as name_formal,'t' as is_perjanjian
							   , a.is_done, b.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq, b.peid 
						FROM regpatient_sequence a
							 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
							 LEFT JOIN person c ON c.pid=b.pid
							 LEFT JOIN department e ON e.did=b.did
						) x
				WHERE x.dsid=".@intval($dsid_new)." AND DATE(x.reg_date) = '".$tgl_key."'
				ORDER BY x.urutan
				";
		$rs = $base->dbquery($sql);
		
		$kosong = ($this->get_var('dsid') == ''  && $this->get_var('cek') == '' &&  $rs->fields['doctor_id'] != '')? "Belum pilih Jadwal !" : "";
		
	
	
	
    $tpl->assign(array(
			'DSID'	  => $dsid,
			'MSG'   => $base->getLang("Daftar tunggu "). $deptname,
			'NORED' => $base->getLang('No. Rekam Medis'),
			'NOREG' => $base->getLang('No. Kunjungan'),
			'NOPGL' => $base->getLang('No. Panggil'),
			'PNAME' => $base->getLang('Nama Pasien'),
			'KOSONG' =>$kosong,
			'PSTATUS' =>  $base->getLang('Status'),
			'PTRIMESTERI' =>  $base->getLang('Trimester I'),
			'PTRIMESTERII' =>  $base->getLang('Trimester III'),
          'DOCTOR' => $base->getLang('Dokter Pemeriksa'),
          'PJADWAL'=> $base->getLang('Jadwal'),
          'PJANJI' => $base->getLang('Pasien Perjanjian'),
		  'Dokter Pengganti'=>$base->getLang('Dokter Pengganti'),
		  'FUNGSI'	=>$base->getLang('FUNGSI'),
          'PPENJAMIN' => $base->getLang('Penjamin'),
		  'Pasien_Baru'=> $base->getLang('Pasien Baru'),
		  'Pasien_Lama'	 => $base->getLang('Pasien Lama'),
		  'Pilih'=>$base->getLang('pilih'),
		  'Kembali'=>$base->getLang('kembali'),
		  'Dikembalikan_Ke_Rekam_Medis'		 => $base->getLang('Dikembalikan ke Rekam Medis'),
		  'Sudah_Diterima_Dari_Rekam_Medis'	 => $base->getLang('Sudah Diterima dari Rekam Medis'),
		  'Belum_terima_dari_Rekam_Medis'	 => $base->getLang('Belum terima dari rekam medis'),
		  'File_Tidak_Ada_di_Rekam_Medis'	 => $base->getLang('File tidak ada di Rekam Medis'),
		  'Checklist data pasien-nya terlebih dahulu'=>'Checklist patient data first',
		  
          'URL' => $base->kcfg['url']."index.php?mod=poly_wait_list&did={$did}&d={$d}&m={$m}&y={$y}&dsid=".$this->get_var('dsid'),
          'did' => $did,
          'd'     => $d,
          'm'     => $m,
          'y'     => $y,
		  'break_none'	=>	($this->get_var('dsid')!='')?'':'none',
		  'Plasma'		=>	$base->getLang('plasma'),
		  'Perjanjian'		=>	$base->getLang('Perjanjian'),
		  'Konsul'		=>	$base->getLang('Konsultasi'),
          ));

			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
      $base->kcfg['maxnum'] = 1000;
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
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
		$tpl->Assign('row','');
		
		if($kosong =='' && $dsid != '')	{
			$tpl->Assign('KOSONG',''.$base->getLang('Tidak ada pasien di jam ini').' ....');
		}else{
			$tpl->Assign('KOSONG',''.$base->getLang('Tidak ada jadwal pada hari ini').' ....');
		}
			
		$tpl->assign('tr_none','none');
    }
	if(!$rs->EOF)
    {
		/*
		$edit_dokter = '<input type="button" name="Button" value="Ubah dokter untuk semua pasien diatas" class="buttons" onClick="NewWindow(\'?mod=poly_edit_dokter&cmd=poly_edit_dokter&dsid='.$dsid.'&y=\'+select_hour.y.value+\'&m=\'+select_hour.m.value+\'&d=\'+select_hour.d.value,\'edit_dokter\',500,250,\'auto\');">';
		*/
		$edit_dokter = '<input type="button" name="Button" value="'.$base->getLang('Ubah dokter untuk semua pasien diatas').'" class="buttons" onClick="on_check();">';				
		$tpl->assign('tr_none',($this->get_var('dsid')=='')?'none':'');
	}
	
	// dokter mau istirahat dulu
	$sqd = "select b.is_break
			from doctor_schedule a, person b
			where a.pid=b.pid and a.dsid=".@intval($this->get_var('dsid'));
	$is_break = $base->dbGetOne($sqd);
	if($is_break == 't') {
		$vis_break = 'f';
		$bbreak = 'Un Break';				
	} else {
		$vis_break = 't';
		$bbreak = 'Break';				
	}
	
	$tpl->assign(array(
			'is_break'	=> 	$vis_break,
			'break'		=>	$base->getLang($bbreak),
		));
	
    $i = 0; $no_urut = 1;
	$no_plasma = $vplasma = 1;
    while (!$rs->EOF)
    {      
	
		if($rs->fields['pid']!='') 
		{
			$sqltriI = "select date(order_date) as order_date
									from laboratory_order_chem a,laboratory_order_chem_detail b
											 ,laboratory_param c,regpatient d
									where a.locid = b.locid
												and b.lpid = c.lpid
												and c.lpid = 298
												and a.regpid = d.regpid
												and age(a.order_date) < '10 mons'
												and d.pid in (select  b.pid  
																			from general a,regpatient b
																			where a.first_date_haid is not null
																						and a.regpid = to_char(b.regpid,'99999999999')::integer
																						and age(a.first_date_haid) < '2 mons'
																						and age(a.first_date_haid) < '10 mons'
																						and b.pid=".$rs->fields['pid'] .")";
			//$base->db->debug = true; 
			
			
			$tri1 = $base->dbQuery($sqltriI);
			
		
			$sqltriII = "select date(order_date) as order_date
									from laboratory_order_chem a,laboratory_order_chem_detail b
											 ,laboratory_param c,regpatient d
									where a.locid = b.locid
												and b.lpid = c.lpid
												and c.lpid = 298
												and a.regpid = d.regpid
												and age(a.order_date) < '10 mons'
												and d.pid in (select  b.pid  from
																			general a,regpatient b
																			where a.first_date_haid is not null
																						and a.regpid = to_char(b.regpid,'99999999999')::integer
																						and age(a.first_date_haid) > '7 mons'
																						and age(a.first_date_haid) < '9 mons'
																						and b.pid=".$rs->fields['pid'] .")";
			$tri2 = $base->dbQuery($sqltriII);
		
			$sqllmp  = "select  (date(now()) - date(a.first_date_haid))   as periode 
									from general a,regpatient b
									where a.first_date_haid is not null
												and a.regpid = to_char(b.regpid,'99999999999')::integer
												and b.pid=".$rs->fields['pid'] ."
									order by a.create_time DESC
									limit 1" ;
			
			$lmp = $base->dbQuery($sqllmp);
			//$base->db->debug = false; 
			
			if($lmp->fields['periode'] < '70' && $lmp->fields['periode'] != ''  )
			{
				 $status = "Trimester I";
			}
			else if($lmp->fields['periode'] > '230' && $lmp->fields['periode'] < '280' && $lmp->fields['periode'] != '')
			{
			
				 $status = "Trimester III";
			}
	}
      $nopanggil = @intval($rs->fields['nopanggil']);
      if ($nopanggil == 0) $nopanggil = 1;
	
      //if ($rs->fields['is_janji'] == 'f') {
	  if($rs->fields['name_formal']!='Appointment') {	  		
          /*$ptarget_page = '?mod=patient_view_admit&pid=' .$rs->fields['pid'].
                         '&regpid=' . $rs->fields['regpid'] . '&' . MYSID;*/
          $ptarget_page = '?mod=patient_select&cmd=view_detail&pid=' .$rs->fields['pid'].
                         '&' . MYSID;               
          $ponclick = 'window.location = this.href; return true;';
      } else {
	  		$sqp = "select pid,dsid,did,doctor_id,nama, birth_place, date_part('day',date_birth) as hari
											, date_part('month',date_birth) as bulan, date_part('hour',tgl_janji) as jam, 
												date_part('minutes',tgl_janji) as menit, date_part('year',tgl_janji) as thn,
												date_part('month',tgl_janji) as bln, date_part('day',tgl_janji) as hr
											, date_part('year',date_birth) as tahun, alamat, sex, telp, telp_kantor, peid, hcid, hrid, hbid 
								from perjanjian 
								where peid=".$rs->fields['peid'];
			$rp = $base->dbQuery($sqp);
			if($rs->fields['pid']!='') {
				$url_p = '?mod=patient_admit&tipe=1&pid='.$rp->fields['pid'].'&dsid='.$rp->fields['dsid'].'&did='.$rp->fields['did'].'&doctor_id='.$rp->fields['doctor_id'].'&d='.$rp->fields['hr'].'&m='.$rp->fields['bln'].'&y='.$rp->fields['thn'].'&h='.$rp->fields['jam'].'&i='.$rp->fields['menit'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID;
			} else {
				$url_p = '?mod=person_add&name_real='.$rp->fields['nama'].'&birth_place='.$rp->fields['birth_place'].'&bdate='.$rp->fields['hari'].'&bmonth='.$rp->fields['bulan'].'&byear='.$rp->fields['tahun'].'&addr_str='.$rp->fields['alamat'].'&sex='.$rp->fields['sex'].'&ph_nr='.$rp->fields['telp'].'&contact_phnr='.$rp->fields['telp_kantor'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID;
			}
          $ptarget_page = $url_p;
          //$ponclick = "alert('".$base->getLang('Pasien belum registrasi').".'); return false";
		  $ponclick = 'window.location = this.href; return true;';
      }
	  //print_r($ptarget_page);
	  if($rs->fields['dokter_old_id']!='')
	  {
	  	$ndoctor = $this->_get_doctor_name($base,$rs->fields['dokter_old_id']);
	  	$new_doctor = $this->_get_doctor_name($base,$rs->fields['dokter_id']);
	  }
	  else
	  {
	  	$ndoctor = $this->_get_doctor_name($base,$rs->fields['dokter_id']);	
	  }

    $sqd = "SELECT DISTINCT a.name_real,a.pid
            FROM person a,emp b
            WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t'
                  AND (SELECT c.did FROM doctor_dept c
                          WHERE c.empid=b.empid AND c.did='{$did}') ='{$did}'
            ORDER BY a.name_real";
    $sqd =" SELECT  start_hour||'.00 - '||end_hour||'.00 |'||get_doctor_name(pid) as jam, dsid
						FROM  doctor_schedule
						WHERE   weekday='$weekday' and did='$did'";
    $rd = $base->dbQuery($sqd);
    $ndoc = $rd->getMenu2('doc_id', $doc_id,true,false,0,' class="textbox" onChange="window.location.replace(\'?mod=poly_wait_list&did='.$did.'&doc_id=\' + this.value + \'&old_doc_id='.$rs->fields['dokter_id'].'&regpid='.$rs->fields['regpid'].'&upd=yes&d='.$d.'&m='.$m.'&y='.$y.'\');"');

      $sqi = "select b.ifirm_name 
							from regpatient a, insurance_firm b 
              where a.ifirm_id=b.ifirm_id and a.regpid=".$rs->fields['regpid'];
      $vpenjamin = ($base->dbGetOne($sqi) == '')?'-':$base->dbGetOne($sqi);     

      $sqr = "select file_status from regpatient where regpid=".$rs->fields['regpid'];
      $fs = $base->dbGetOne($sqr);

      $sqp = "select count(regpid) from regpatient where pid=".@intval($rs->fields['pid']);
      $bl = $base->dbGetOne($sqp);
      if($bl > 1) {
        if($fs == '') {
          // belum diapa-apain (Pasien Lama)
          $fimg = 'i07_1.gif';
          $ftitle = $base->getLang("Dalam Tahap Pengiriman");
          $st = '';
          $bgcolor = "#FFFFCC";
		  $vbg = "#FFFFCC";
        } elseif($fs==0) {
          // lg dlm pengiriman (Belum terima dari Rekam Medis)
          $fimg = 'i07_1.gif';
          $ftitle = $base->getLang("Sudah Diterima File-nya");
          $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=poly_file_update&did='.$did.'&d='.$d.'&m='.$m.'&y='.$y.'&fs='.$fs.'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          $bgcolor = "#FFCCCC";
		  $vbg = "#FFFFCC";
        } elseif($fs==1) {
          // baru diterima (Sudah Diterima Dari Rekam Medis)
          $fimg = 'i07_3.gif';
          $ftitle = "Sudah Dikeluarkan File-nya";
          $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=poly_file_update&did='.$did.'&d='.$d.'&m='.$m.'&y='.$y.'&fs='.$fs.'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          $bgcolor = "#99CCFF";
		  $vbg = "#FFFFCC";
        } elseif($fs==2) {
		  // dikirim ke rekam medis (Dikembalikan Ke Rekam Medis)
          $st = '';
          $bgcolor = "#CCFFCC";
		  $vbg = "#FFFFCC";
        } 
      } else {
        if($fs == '') {
          // belum diapa-apain (Pasien Baru)
          $fimg = 'i07_1.gif';
          $ftitle = "Dalam Tahap Pengiriman";
          $st = '';
          $bgcolor = "#FFFFCC";
		  $vbg = "#FFCC66";
        } elseif($fs==0) {
          // lg dlm pengiriman (Belum terima dari Rekam Medis)
          $fimg = 'i07_1.gif';
          $ftitle = "Sudah Diterima File-nya";
          $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=poly_file_update&did='.$did.'&d='.$d.'&m='.$m.'&y='.$y.'&fs='.$fs.'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          $bgcolor = "#FFCCCC";
		  $vbg = "#FFCC66";
        } elseif($fs==1) {
          // baru diterima (Sudah Diterima Dari Rekam Medis)
          $fimg = 'i07_3.gif';
          $ftitle = "Sudah Dikeluarkan File-nya";
          $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=poly_file_update&did='.$did.'&d='.$d.'&m='.$m.'&y='.$y.'&fs='.$fs.'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          $bgcolor = "#99CCFF";
		  $vbg = "#FFCC66";
        } elseif($fs==2) {
		  // dikirim ke rekam medis (Dikembalikan Ke Rekam Medis)
          $st = '';
          $bgcolor = "#CCFFCC";
		  $vbg = "#FFCC66";
        }
      }

		if($rs->fields['is_janji'] == 't') {
			if($rs->fields['hcid']=='') $tipe=1;
			else $tipe=0;
			$tgl_janji = explode(' ',$rs->fields['tgl_janji']);
			$poe_janji = explode('-',$tgl_janji[0]);
			$jam_janji = explode(':',$tgl_janji[1]);
			
			$masuk_h = $jam_janji[0];
			$masuk_i = $jam_janji[1];
			
			if($masuk_h!='' && $masuk_i!='')
			{
				$jam_masuk_info = "Jam Periksa = ". $this->add_zero($masuk_h,2) .":". $this->add_zero($masuk_i,2);
				$jam_masuk = date("H",mktime($masuk_h,$masuk_i,0,date('m'),date('d'),date('Y')));
				if($jam_masuk > 1 && $jam_masuk < 12) // pagi
				{
					$is_malam = "f";					
				}
				else 
				{
					$is_malam = "t";
				}
			}
			
			$st .= '&nbsp;<img src="images/icon/admit.gif" border="0" width="16" onClick="window.location.replace(\'?mod=patient_do_admit&tipe='.$tipe.'&pid='.$rs->fields['pid'].'&ddsid='.$rs->fields['dsid'].'&ddid='.$rs->fields['did'].'&ddoctor_id='.$rs->fields['dokter_id'].'&dd='.$poe_janji[2].'&mm='.$poe_janji[1].'&yy='.$poe_janji[0].'&h='.$jam_janji[0].'&i='.$jam_janji[1].'&peid='.$rs->fields['peid'].'&is_malam='.$is_malam.'&urutan='.$rs->fields['nopanggil'].'&'.MYSID.'\');" title="'.$ftitle.'">';
		}

		$ch = '<input name="ch" type="checkbox" value="'.$rs->fields['regpid'].'">';
		
		//echo '('.$no_plasma.'<4) && ('.$rs->fields['is_done'].'==\'f\') && ('.$rs->fields['reg_date'].'>='.date('Y-m-d').')<br>';
		if(($no_plasma<4) && ($rs->fields['is_done']=='f') && ($rs->fields['reg_date']>=date('Y-m-d'))) {										
			$none_up = 'none';
			$plasma="plasma_doctor";					
			//-- membedakan pasien perjanjian, konsultasi dan poly --//
			if($rs->fields['name_formal']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
			elseif($rs->fields['name_formal']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
			else  $plasma_plus = $plasma;			
			//-- membedakan pasien perjanjian, konsultasi dan poly --//
			$no_plasma++;								
		} else {		
			$plasma="";
			//-- membedakan pasien perjanjian, konsultasi dan poly --//
			if($rs->fields['name_formal']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
			elseif($rs->fields['name_formal']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
			else  $plasma_plus = $plasma;			
			//-- membedakan pasien perjanjian, konsultasi dan poly --//
			if($rs->fields['reg_date']>=date('Y-m-d')) {
				if($rs->fields['is_done']=='f') {
					if(($vplasma<2) && ($no_plasma==4)) {
						$none_up='none';
						$vplasma++;
					} else {
						$none_up=($is_break=='t')?'none':'';
					}
				} else $none_up='none';
			} else {
				$none_up='none';
			}
		}
    	
		if($tipe_2=='b') $none_up='none';
		
		$nokunj = ($rs->fields['name_formal']=='Appointment')?'-':"&nbsp;". $this->get_admit_id($rs->fields['regpid']);
		
		//  Tambahan  untuk jam (Antio)
		
		$vjam = explode(' ', $rs->fields['reg_date']);
		$vjam = explode(':', $vjam[1]);
		$vjam = $vjam[0].':'.$vjam[1];
		
		if($rs->fields['pid']==0){
			$namanya = $base->dbGetOne("select nama from perjanjian where peid = ".$rs->fields['regpid']);
		}else{
			$namanya = $rs->fields['name_real'] . '  ' . $rs->fields['name_marga'];
		}
		
      $tpl->assignDynamic('row', array(	  	
	  	'C'		  => $ch,
		'VJAM' => $vjam,
		'NDOC'    => $ndoc,
		'VBG'		=> $vbg,
        'BGCOLOR' => $bgcolor,
        'NAME'    => $namanya,
        'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
        'SEXIMG'  => $this->get_sex_image($rs->fields['sex']),
        'NUM'     => "&nbsp;". $i,
        'SID'     => MYSID,
        'PID'     => $rs->fields['pid'],
        'REGPID'  => $rs->fields['regpid'],
        'NDOCTOR' => $ndoctor,
		'VNEW_DOCTOR' => $new_doctor,
        //'VJADWAL' => $rs->fields['jadwal'],
		'VJADWAL' => $jadwal_dokter,
        //'NOP'     => $nopanggil,
		'NOP'     => $no_urut++,
        'SELECT'  => $base->getLang("Sudah Periksa"),
        'SELESAI' => $base->getLang("Pasien Sudah Selesai"),
        'REGID'   => "&nbsp;". $this->get_medical_record_id($rs->fields['pid']),
        'NOKUNJ'  => $nokunj,
        'AHREF'   => "?mod=poly_wait_update&regpid={$rs->fields['regpid']}&did={$did}",
        'PILIH'   => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".SID."'>".$base->getLang('Pilih')."</a>",
        'VPJANJI' => sprintf('<font color="#ff0000">%s</font>', ($rs->fields['name_formal']=='Appointment') ? 'Yes' : 'No'),
        'VPTARGET_PAGE' => $ptarget_page,
        'VPONCLICK' => $ponclick,
        'VPENJAMIN' => $vpenjamin,
        'FUNGSI'    => $st,
		'plasma'	=>	$plasma,
		'plasma_plus'	=>	$plasma_plus,
		'none_up'	=>	$none_up,
		'bnext_none'=>	($doctor_id!='')?'':'none',
		'urutan'	=>	$rs->fields['urutan'],
		'doctor_id'	=>	@intval($dsid_new),
		'tipe'		=>	$rs->fields['tipe'],
		'no'		=>	$rs->fields['urutan'],					
		'vid'		=>	$rs->fields['regseq'],
		'vtgl'		=>	$rs->fields['reg_date'],
		'tipe_2'		=>	$tipe_2,
		'no_2'		=>	$no_2,					
		'vid_2'		=>	$vid_2,
		'VPTRIMESTERI' => $tri1->fields['order_date'],
		'VPTRIMESTERII' => $tri2->fields['order_date'],
		'VSTATUS'		=> $status,
		'vtgl_2'		=>	$vtgl_2
      ));
	  
		$tipe_2 = $rs->fields['tipe'];
		$vid_2 = $rs->fields['regseq'];
		$vtgl_2 = $rs->fields['reg_date'];
		$no_2 = $rs->fields['urutan'];

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
			$i++;			
    }
	
	// dokter mau istirahat dulu
	if($this->get_var('dsid')!='') {
		$doctor_id = $base->dbGetOne("select b.pid
									from doctor_schedule a, person b
									where a.pid=b.pid and a.dsid=".@intval($this->get_var('dsid')));
		$squ = "
				SELECT b.regpid
				FROM regpatient b
				WHERE b.current_dept_nr = '{$did}' AND b.is_discharged = 'f' AND is_perjanjian = 'f'
				AND b.doctor_id=".$doctor_id." AND b.is_done='f'
				ORDER BY b.urutan,b.regpid limit 1
				";
		$next = $base->dbGetOne($squ);
	}
	
	$tpl->Assign(array(
		'EDIT_DOKTER'	=> $edit_dokter,
		'Legenda'=>$base->getlang('Legenda'),
		'Pilih tanggal'=>$base->getlang('Pilih tanggal'),
		'Jadwal Dokter'=>$base->getlang('Jadwal Dokter'),
		'Sudah Diterima Filenya'=>$base->getlang('Sudah Diterima Filenya'),
		'Dikembalikan Ke Rekam Medis'=>$base->getlang('Dikembalikan Ke Rekam Medis'),
		'regpid'	=>	$next,
		'dsid'		=>	$dsid_new,
		'next'	=>	$base->getLang('Next'),
		'doctor_id'		=>	$doctor_id,
		'SID'			=>	MYSID
	));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_poly_file_update($base)/*{{{*/
  {
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $fs = $this->get_var('fs');
    $did = $this->get_var('did');
    $d = $this->get_var('d');
    $m = $this->get_var('m');
    $y = $this->get_var('y');

    if($fs==2) {
      die('<script language="javascript">
             alert(\'File Yang Bersangkutan Sudah Tidak Ada Di Poli\');
             window.location.replace(\'?mod=poly_wait_list&did='.$did.'&d='.$d.'&m='.$m.'&y='.$y.'\');
           </script>');
    }

    $sql = "update regpatient set file_status={$fs}+1 where regpid=".$regpid;
    $ok = $base->dbQuery($sql);
    
    die('<script language="javascript">
          window.location.replace(\'?mod=poly_wait_list&did='.$did.'&d='.$d.'&m='.$m.'&y='.$y.'\');
        </script>');
  }/*}}}*/

function sub_poly_wait_update($base)/*{{{*/
  {
    //$tpl = $base->_get_tpl('poly_wait_update.html');

  $did = $this->get_var('did');
	$sql = "UPDATE regpatient set is_in_dept = 't' WHERE regpid = '" . $this->Q['regpid'] . "'";
    
	$rs = $base->dbquery($sql);

	//$this->tpl = $tpl;

     die("<script language=\"javascript\">window.location.replace('?mod=poly_wait_list&did={$did}');</script>");
  }/*}}}*/

   function sub_poly_add($base)/*{{{*/
   {
		$tpl = $base->_get_tpl('poly_add.html');
		$tpl->assign('SID',SID);
		
		$did = $this->get_var('did');
		
		$sql = "SELECT * FROM department WHERE is_sub_dept='t' AND did='".intval($did)."'";

		$rs = $base->dbquery($sql);
		if (!$rs)
		{
		}
		else
		{
      $rs_smfg = $base->dbQuery("SELECT 'COE SMF', 1 UNION ALL
                              SELECT 'GENERAL SMF', 2 UNION ALL
                              SELECT 'ANCILLARY' , 3 UNION ALL
                              SELECT 'OTHERS' , 4 ");
    $cb_smfg = $rs_smfg->getMenu2('smfg','',true,false,0,'id="smfg" class="textbox"');

			$tpl->assign('TITLE', $base->getLang('Tambah Poliklinik') );
			$tpl->assign(array(
      			'KODE' =>  $base->getLang('Kode'),
				'DEPT_CODE' => $rs->fields('dept_code'),
				'NAMA' => $base->getLang('Nama'),
				'DEPTNAME'   => $rs->fields('name_short'),
				'NAMA_LONG'  => $base->getLang('Nama Poliklinik'),
				'DEPTNAME_LONG' => $rs->fields('name_formal'),
				'TELEPON' => $base->getlang('Telepon'),
				'IPHONE' => $rs->fields('iphone'),
				'DESKRIPSI' => $base->getLang('Deskripsi'),
				'DESCRIPTION' => $rs->fields('description'),
				'JAM_KERJA' => $base->getLang('Jam Kerja'),
				'WORK_HOURS' => $rs->fields('work_hours'),
				'SAMPLE'	=> $base->getLang('(Contoh : 07:30 - 17:00)'),
				'LOKASI' => $base->getLang('Lokasi'),
				'DEPT_LOCATION' => $rs->fields('dept_location'),
				'DID' => $rs->fields('did'),
				'Y' => $base->getLang('Ya'),
				'T' => $base->getLang('Tidak'),
				'SAMPAI' => $base->getLang('Sampai'),
				'DOBACK' => $base->getLang('Kembali'),
				'CONSULT_IN'	=>	$base->getLang('COA Consult Fee (inpatient)'),
				'CONSULT_OUT'	=>	$base->getLang('COA Consult Fee (outpatient)'),
				'OT_IN'	=>	$base->getLang('COA OT Fee (inpatient)'),
				'OT_OUT'	=>	$base->getLang('COA OT Fee (outpatient)'),//Kode Transaksi Dokter Visite
				'TREATMENT_IN'	=>	$base->getLang('COA Treatment Fee (inpatient)'),
				'TREATMENT_OUT'	=>	$base->getLang('COA Treatment Fee (outpatient)'),//Kode Transaksi Dokter Visite
				'COSTC'=> $base->getLang('Cost Center'),
				'JDOC'=> $base->getLang('Jasa Hutang Dokter'),
				'MENU_LIST_D'=> $base->getLang('Menu List Department'),//add icep 100712  
        'CBSMFG'    => $cb_smfg,
		));
			//$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
			//$rs4 = $base->dbquery($sql4);
			$consultIn = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$consultOut = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$otIn = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$otOut = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$treatmentIn = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$treatmentOut = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$rs5 = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
					FROM gl_coa
					WHERE coacode LIKE '2%' AND allow_post=TRUE
					ORDER BY coacode");
            //add icep 100712,  Flaging untuk keperluan list department di laporan atau menu2 lainnya yang berhubungan
            $rs_dept = $base->dbquery("(SELECT 'Administrasi', 1) UNION ALL
                        (SELECT 'Polikklinik dan UGD', 2) UNION ALL
                        (SELECT 'Unit Penunjang', 3) UNION ALL 
                        (SELECT 'Office', 4) UNION ALL
                        (SELECT 'Other', 5)");

			$rstipepoli  = $base->dbQuery("SELECT type_name,mtdid FROM mst_type_dept ORDER BY mtdid");
			$cbtipepoli =  $rstipepoli->getMenu2('kode_satusehat','',true,false,0, ' class="textbox"');	
			
			$tpl->assign(array(
				'TOMBOL'=> '<input type="button" class="buttons" name="tambah2" value="Tambah Akun Baru" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.MYSID.'\', \'myname\', \'600\', \'400\', \'auto\')">',
				'VCONSULT_IN' => $consultIn->getMenu2('mytype[consult_in]',$this->get_var('consult_in'),false,false,0,'class="textbox"'),
				'VCONSULT_OUT' => $consultOut->getMenu2('mytype[consult_out]',$this->get_var('consult_out'),false,false,0,'class="textbox"'),
				'VOT_IN' => $otIn->getMenu2('mytype[ot_in]',$this->get_var('ot_in'),false,false,0,'class="textbox"'),
				'VOT_OUT' => $otOut->getMenu2('mytype[ot_out]',$this->get_var('ot_out'),false,false,0,'class="textbox"'),
				'VTREATMENT_IN' => $treatmentIn->getMenu2('mytype[treatment_in]',$this->get_var('treatment_in'),false,false,0,'class="textbox"'),
				'VTREATMENT_OUT' => $treatmentOut->getMenu2('mytype[treatment_out]',$this->get_var('treatment_out'),false,false,0,'class="textbox"'),
				'VJDOC' => $rs5->getMenu2('jdoc',$jdoc,false,false,0, 'class="textbox"'),
				'CB_MENU_LIST_D'=>$rs_dept->getMenu2('is_dept_list',$is_dept_list,false,false,0,'id="is_dept_list" class="textbox" onChange="cek_khusus();"'),//add icep 100712  
				'CBTIPEPOLI' => $cbtipepoli,
			));			
			/*$rs4->moveFirst();
			$tpl->assign(array(
					'SCURCOA2' => $rs4->getMenu2('gmtid_visite',$this->get_var('gmtid_visite'),false,false,0,'class="textbox"')					
					));*/
		$sql4 = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center";
		$rs4 = $base->dbquery($sql4);
		$tpl->assign('VCOSTC', $rs4->getMenu2('dccid',$dccid,false,false,0, 'class="textbox"'));
		
    }		
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_poly_add_submit($base)/*{{{*/
	{
		//$tpl = $base->_get_tpl('poly_add_submit.html');
		$tpl = $base->_get_tpl('one_var.html');
		
		$tpl->assign('SID',MYSID);
		
		$did = $this->get_var('did');
		
		$sql = "SELECT * FROM department WHERE did=-1";
		$rs = $base->dbquery($sql);

		$record = array();
		$record['dept_code'] = $this->P['dept_code'];
		$record['name_short'] = $this->P['deptname'];
		$record['name_formal'] = $this->P['deptname_long'];
		$record['iphone'] = $this->P['iphone'];
		$record['description'] = $this->P['description'];
		$record['start_hour'] = $this->P['start_hour'];
		$record['end_hour'] = $this->P['end_hour'];
		$record['dept_location'] = $this->P['dept_location'];
		$record['sig_line'] = 't';
		$record['sig_stamp'] = 't';
		$record['admit_inpatient'] = 't';
		$record['admit_outpatient'] = 't';
		$record['has_oncall_doc'] = 't';
		$record['has_oncall_nurse'] = 't';
		$record['does_surgery'] = 't';
		$record['modify_id'] = $this->P['userdata']->pid;
		$record['create_id'] = $this->P['userdata']->pid;
		$record['dccid'] = $this->P['dccid'];
		//$record['gmtid'] = $this->get_var('gmtid');
		//$record['gmtid_visite'] = $this->get_var('gmtid_visite');	
        $record['is_dept_list'] = $this->get_var('is_dept_list');//add icep 100712
		$record['need_anastesi'] = $this->get_var('need_anastesi','f');	
		$record['dept_type'] = '0';
    if (($record['is_dept_list'] == 3) && ($this->get_var('dept_type')==1))
    {
      $record['dept_type'] = '1';
    }
		
		$sqli[] = $base->db->getInsertSQL($rs,$record);
		
		$mytype = $this->get_var('mytype');
		foreach($mytype as $k=>$v)
		{
			/*$sql2 = "SELECT did,coaid,mytype,modify_id,modify_time FROM department_coa WHERE 1=2";
			$rs2 = $base->dbquery($sql2);
			
			$record2 = array();
			$record2['did'] = "currval('department_did_seq')";
			$record2['coaid'] = $v;
			$record2['mytype'] = $k;
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			$record2['modify_time'] = date('Y-m-d');
			$sqli[] = $base->db->getInsertSQL($rs2,$record2); */
			
			$sqli[] = "INSERT INTO department_coa(did,coaid,mytype,coaid_provision,modify_id,modify_time) VALUES(currval('department_did_seq'),".$v.",'".$k."','".$this->get_var('jdoc')."',".$_SESSION['userdata']->pid.",now()) ";
		}
		/*
		echo '<pre>';
		print_r($sqli);
		echo '</pre>';
		die;
    */
		
		$ret = $base->array_trans_execute($sqli);
		if ($ret == '')
		{			
			$tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'index.php?mod=poly_list&'.MYSID.'\');</script>');
		}
		else //error
		{
			$tpl->Assign('ONE',$ret);
		}				
	
    $this->tpl = $tpl;
  }/*}}}*/

function sub_poly_doctor_dutty($base)/*{{{*/
{
	$tpl  = $base->_get_tpl('poly_doctor_dutty.html');
	$tpl->defineDynamicBlock('row');

	$tgl = date('d M Y',time());
	$jam = date('H:i',time());	
	$tpl->assign(array(
				'TGL' => $tgl,
				'JAM' => $jam));
	$tpl->assign('TITLE', $base->getLang('Daftar Dokter Jaga'));
	$tpl->assign('JAMPRAKTEK', $base->getLang('Jam Praktek'));
	$tpl->assign('DEPTNAME', $base->getLang('Departemen'));
	$tpl->assign('DOCTORNAME', $base->getLang('Dokter'));

	$tgls = getdate(time());
	
	$sql = "SELECT 
					a.*,b.*,c.name_formal
					FROM list_dokter a, doctor_schedule b,department c
					WHERE a.pid=b.pid AND b.did=c.did AND c.is_sub_dept='t' AND 
						b.weekday='{$tgls['wday']}'
					ORDER BY b.did,b.start_hour
    ";

	 $rs = $base->dbquery($sql);


	if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
            'DEPT'   => $rs->fields['name_formal'],
	    'JAM_PRAKTEK' =>$rs->fields['start_hour'].'.00 :'.$rs->fields['end_hour'].'.00',
            'DOCTOR' => $rs->fields['nama']
			));

      $tpl->parseConcatDynamic('row');

      $rs->moveNext();
    }
	$this->tpl = $tpl;
}/*}}}*/

	//----------------daftar tindakan------------------
	function sub_daftar_tindakan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('daftar_tindakan.html');
		$tpl->defineDynamicBlock('row1');

		$did = $this->get_var('did');
		$sql = "SELECT * FROM department WHERE is_sub_dept='t' AND did='".$this->get_var('did')."'";
		$rs = $base->dbquery($sql);
		$title='Daftar Tindakan Poliklinik '.$rs->fields['name_short'];
		//assign static
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang($title),
					'KODE_TDK'	=>	$base->getLang('Kode'),
					'NM_TDK'	=>	$base->getLang('Nama Tindakan'),
					'TARIF'	=>	$base->getLang('Tarif Umum'),
					'ADD'	=>	$base->getLang('Tambah'),
					'BACK'	=>	$base->getLang('Kembali'),
					'DID'	=>	$did,
					'SID'	=>	MYSID
					));		
		$button = '<input type="submit" name="del" class="buttons" value="'.$base->getLang('Hapus').'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data Tindakan yang anda pilih').'?\');"> <input type="submit" name="edit" class="buttons" value="'.$base->getLang('Edit').'"> ';		
		//sql#1
		$sql = "SELECT a.* FROM poly_tdk_sub a WHERE a.did=$did ORDER BY a.ptsid";
		$rs1 = $base->dbquery($sql);
		if ($rs1->EOF):
			$tpl->assign(array(
						'BUTTON'	=>	'',
						'row1'	=>	'',
						'KET'	=>	$base->getLang('Data Masih Kosong')
					));
		else:
			$tpl->assign(array(
						'BUTTON'	=>	$button,
						'KET'	=>	''
						));
		endif;		
		$no = 1;
		$max = 0;
		while (!$rs1->EOF):
			$ptsid=$rs1->fields['ptsid'];
			//sql#2
			$sql = "SELECT * FROM poly_tdk_list WHERE ptsid=$ptsid ORDER BY ptiid";
			$rs2 = $base->dbquery($sql);
			$tpl->assignDynamic('row1',array(
						'PARENT'	=>	'<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>',
						'BGCOLOR'	=>	"#DEE0E0",
						'CHECK'	=>	'<a href=""><img src="images/icon/waiting.gif" onClick="NewWindow(\'?mod=edit_subtindakan&did='.$did.'&ptsid='.$ptsid.'&'.SID.'\',\'Edit '.$base->getLang('Tindakan').'\',\'490\',\'150\',\'yes\');return false;" alt="Edit '.$base->getLang('Nama Sub Tindakan').'!" border=0></a> <a href="?mod=del_subtindakan&did='.$did.'&ptsid='.$ptsid.'&'.SID.'"><img src="images/icon/cancel_admission.gif" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Sub+Data Tindakan ini').'?\');" alt="Delete '.$base->getLang('Sub Tindakan').'!" border=0></a>',
						'VKODE_TDK'	=>	'<strong>'.$no.'<strong>',
						'VNAMA_TDK'	=>	'<strong>'.$rs1->fields['subname'].'<strong>',
						'VTARIF'	=>	''
						));
			$tpl->parseConcatDynamic('row1');
			while (!$rs2->EOF):
				$check = '<input type="checkbox" name="ptiid'.$max.'" value="'.$rs2->fields['ptiid'].'">';
				$kd_tdk = $rs2->fields['tdkcode'];
				$nm_tdk	=	$rs2->fields['tdkname'];
				$tarif = $rs2->fields['tdkprice'];				
				$tpl->assignDynamic('row1',array(
						'PARENT'	=>	'',
						'BGCOLOR'	=>	"#F3F3F8",
						'CHECK'	=>	$check,
						'VKODE_TDK'	=>	$kd_tdk,
						'VNAMA_TDK'	=>	$nm_tdk,
						'VTARIF'	=>	$tarif
						));
				$tpl->parseConcatDynamic('row1');
	      $rs2->moveNext();
				$max++;
			endwhile;			
			$no++;			
      $rs1->moveNext();
		endwhile;		
		$tpl->assign(array(
					'MAX'	=>	$max
					));
		
		$this->tpl = $tpl;
	}/*}}}*/

  function sub_log_edit_tindakan ($base) /*{{{*/
	{
    //$base ->db->debug = true;

    $tpl = $base->_get_tpl('edit_tindakan.html');

    $ttid = $this->get_var('ttid', 0);
    $fgid = $this->get_var('fgid', 0);
    $ptiid = $this->get_var('ptiid', 0);
    $pttid = $this->get_var('pttid', 0);
    // $ptsid = $this->get_var('ptsid', 0);
    $tdkname = $this->get_var('tdkname', 0);
    $did = $this->get_var('did');
    $title = $base->getLang('Edit Tindakan Poliklinik : ').''.ucfirst(strtolower($tdkname));

    $did_rehab = $base->dbGetOne("SELECT did FROM department WHERE lower(dept_code) like '%rehab%' ");
    // echo $did_rehab."wakwaw";
		// assign static
		$tpl->assign(array(
		  'TITLE'               => $title,
      'Edit'                => $base->getLang('Edit'),
      'Batal'               => $base->getLang('Batal'),
      'Kode'                => $base->getLang('Kode'),
      'Tindakan'            => $base->getLang('Tindakan'),
      'Tindakan Ditagihan'  => $base->getLang('Tindakan Ditagihan'),
      'Butuh Dokter'        => $base->getLang('Butuh Dokter'),
      'Sub Tindakan'        => $base->getLang('Sub Tindakan'),
      'ya'                  => $base->getLang('Ya'),
      'tidak'               => $base->getLang('Tidak'),
      'Konsul'              => $base->getLang('Konsultasi'),
      'adalah Konsultasi'   => $base->getLang('Adalah Konsultasi'),
		  'autocharge'		      => $base->getLang('Otomatis ditagih saat pendafataran'),
			'JMLJIKAPAKET'	      => $base->getLang('Default jml paket perawatan'),
      'DID'                 => $did,
      'FGID'                => $fgid,
      'TTID'                => $pttid,
      'TIID'                => $ptiid,
      'VDISREHAB'           => ($did_rehab==$did)?'':'none',
		));

    $sql = "SELECT * FROM poly_tdk_list WHERE ptiid = ".$ptiid;
    $rs = $base->dbQuery($sql);

    $sqlTreat = "SELECT a.tdkname, a.ptiid 
                FROM poly_tdk_list a, poly_tdk_list_sub b, poly_tdk_sub c
                WHERE a.is_del IS NOT TRUE AND a.ptiid=b.ptiid AND b.ptsid=c.ptsid AND c.did = {$did}
                ORDER BY UPPER(a.tdkname)";
    //echo "<pre>$sqlTreat</pre>";
    $rsTreat = $base->dbQuery($sqlTreat);
    $cbTreat = $rsTreat->getMenu2('ptiid_header', $rs->fields['ptiid_header'], true, false, 0, 'id="ptiid_header"');

    $tpl->assign(array(
			'VKODE'           => $rs->fields['tdkcode'],
			'VTINDAKAN'       => $rs->fields['tdkname'],
			'VTINDAKBILL'     => $rs->fields['billname'],
			'VALCHK'	        => $rs->fields['is_konsul'] == 't' ? 'checked="checked"' : '',
			'VALCHKX'	        => $rs->fields['is_vaksin'] == 't' ? 'checked="checked"' : '',
			'VALCHKAUTO'      => $rs->fields['is_autocharge'] == 't' ? 'checked="checked"' : '',
			'DISPJML'	        => $did == 23 || $did == 81 ? '' : 'style="display:none"',
			'JML_TDK'	        => $rs->fields['jml_tdk_paket'],
			'VCHKGROSSNET'    => $rs->fields['is_gross_net'] == 't' ? 'checked="checked"' : '',
      		'packet_expired'  => $rs->fields['packet_expired'],
			'cbTreat'         => $cbTreat,
      		'jml_tdk_rehab'   => $rs->fields['jml_tdk_rehab'],
	  		'VALCHKR'	        => $rs->fields['is_rad'] == 't' ? 'checked="checked"' : '',
			'KODE_RAD_LOINC' => $rs->fields['kode_rad_loinc'],
			'NAMA_RAD_LOINC' => $rs->fields['nama_rad_loinc'],
			'GROUP_RAD_LOINC'=> $rs->fields['group_rad_loinc'],
			'DISP_RAD_LOINC' => $rs->fields['display_rad_loinc'],
			// Logika menampilkan section LOINC hanya jika is_rad true
			'SHOW_RAD_SECTION' => ($rs->fields['is_rad'] == 't') ? '' : 'none',
		));

		$is_req_dokter = $rs->fields['is_req_doctor'];
    if ($is_req_dokter == 't')
    {
      $tpl->assign(array(
        'SELECT_T'  => 'selected',
        'SELECT_F'  => '',
      ));
    }
    else
    {
      $tpl->assign(array(
        'SELECT_T'  => '',
        'SELECT_F'  => 'selected',
      ));
    }

    // custom COA
    $coa = $base->dbQuery("SELECT COALESCE(coacode || ' :: ' || coaname), coaid
                          FROM gl_coa
                          WHERE coacode LIKE '4%' AND allow_post = TRUE
                          ORDER BY coacode");
    $coaout = $coa->GetMenu2("coaid", $rs->fields['coaid'], true, false, 0, 'class="textbox"');

    $coa = $base->dbquery("SELECT COALESCE(coacode || ' :: ' || coaname), coaid
                          FROM gl_coa
                          WHERE coacode LIKE '4%' AND allow_post = TRUE
                          ORDER BY coacode");
        $coain = $coa->getMenu2("coaid_inpatient",$rs->fields['coaid_inpatient'],true,false,0,'class="textbox"');

    // add dikdik
    $coa_prov = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '2%' AND allow_post=TRUE
                ORDER BY coacode");
        $coaprov = $coa_prov->getMenu2("coaid_provision",$rs->fields['coaid_provision'],true,false,0,'class="textbox"');



    $coa_cinp = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
                AND allow_post=TRUE
                ORDER BY coacode");
        $coacostinp = $coa_cinp->getMenu2("coaid_cost_inpatient",$rs->fields['coaid_cost_inpatient'],true,false,0,'class="textbox"');


    $coa_cost = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
                AND allow_post=TRUE
                ORDER BY coacode");
        $coacost = $coa_cost->getMenu2("coaid_cost",$rs->fields['coaid_cost'],true,false,0,'class="textbox"');
    // JP   
    $coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '4%' AND allow_post=TRUE
                ORDER BY coacode");
        $coajpin = $coa->getMenu2("coaid_cost_jp_in",$rs->fields['coaid_cost_jp_in'],true,false,0,'class="textbox"');

    $coa->movefirst();
        $coajpout = $coa->getMenu2("coaid_cost_jp_out",$rs->fields['coaid_cost_jp_out'],true,false,0,'class="textbox"');

    // bahp
    $coa->movefirst();
        $coabahpin = $coa->getMenu2("coaid_sales_bahp_in",$rs->fields['coaid_sales_bahp_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coabahpout = $coa->getMenu2("coaid_sales_bahp_out",$rs->fields['coaid_sales_bahp_out'],true,false,0,'class="textbox"');

    // other
    $coa->movefirst();
        $coaotherin = $coa->getMenu2("coaid_cost_other_in",$rs->fields['coaid_cost_other_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coaotherout = $coa->getMenu2("coaid_cost_other_out",$rs->fields['coaid_cost_other_out'],true,false,0,'class="textbox"');
  
    //doctor
    $coa->movefirst();
        $coadoctorin = $coa->getMenu2("coaid_doctor_in",$rs->fields['coaid_doctor_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coadoctorout = $coa->getMenu2("coaid_doctor_out",$rs->fields['coaid_doctor_out'],true,false,0,'class="textbox"');

   $show_coa = '';
   if ((intval($rs->fields['coaid']) != 0) || (intval($rs->fields['coaid_inpatient']) != 0))
   {
     $show_coa = 'yes';
   }

    $tpl->defineDynamicBlock('alat_penunjang');
    $maptid = $base->dbGetOne("SELECT maptid FROM mst_alat_penunjang_type WHERE did = ".$did);

    /*if ($maptid != '' || $rs->fields['is_rad'] == 't')
    {*/
	$final_maptid = ($maptid != '') ? $maptid : 1;
      $tpl->assignDynamic('alat_penunjang', array(
        'CHK_USE_EQUIP_T' => $rs->fields['is_use_equip'] == 't' ? 'checked' : '',
        'CHK_USE_EQUIP_F' => $rs->fields['is_use_equip'] != 't' ? 'checked' : '',
      ));

      $rsd = $this->_showDetailAlatPenunjang ($base, $tpl, $final_maptid, $ptiid);
    /*}
    else
	    $tpl->assign('alat_penunjang', '');*/

	$rsd = $this->_showDetailIcd9_Mst ($base, $tpl, $ptiid, 3);

    $pplid_medik = $this->_cb_pos_pl($base,'pplid_medik',$rs->fields['pplid_medik']);
    $pplid_perawat = $this->_cb_pos_pl($base,'pplid_keperawatan',$rs->fields['pplid_keperawatan']);
    $pplid_bhp = $this->_cb_pos_pl($base,'pplid_bhp',$rs->fields['pplid_bhp']); 

    $tpl->assign(array(
      'SHOW_COA'      => $show_coa,
      'COAIDIN'       => $base->getLang('COA INCOME INPATIENT'),
      'COAIDOUT'      => $base->getLang('COA INCOME OUTPATIENT'),
      'COAPROV'       => $base->getLang('COA PROVISION'),
      'COACOSTOUT'    => $base->getLang('COA COST OUTPATIENT'),
      'COACOSTINP'    => $base->getLang('COA COST INPATIENT'),

      'COAJPIN'       => $base->getLang('COA JP INPATIENT'),
      'COAJPOUT'      => $base->getLang('COA JP OUTPATIENT'),
      'COABAHPIN'     => $base->getLang('COA BAHP INPATIENT'),
      'COABAHPOUT'    => $base->getLang('COA BAHP OUTPATIENT'),
      'COAOTHERIN'    => $base->getLang('COA OTHER INPATIENT'),
      'COAOTHEROUT'   => $base->getLang('COA OTHER OUTPATIENT'),
      'COADOCTORIN'   => $base->getLang('COA DOCTOR INPATIENT'),
      'COADOCTOROUT'   => $base->getLang('COA DOCTOR OUTPATIENT'),

      'VCOAIDIN'      => $coain,
      'VCOAIDOUT'     => $coaout,
      'VCOAPROV'      => $coaprov,
      'VCOACOST'      => $coacost,
      'VCOACOSTINP'   => $coacostinp,

      'VCOAJPIN'      => $coajpin,
      'VCOAJPOUT'     => $coajpout,
      'VCOABAHPIN'    => $coabahpin,
      'VCOABAHPOUT'   => $coabahpout,
      'VCOAOTHERIN'   => $coaotherin,
      'VCOAOTHEROUT'  => $coaotherout,
      'VCOADOCTORIN'  => $coadoctorin,
      'VCOADOCTOROUT' => $coadoctorout,
      'VMAPTID'       => $maptid,
      'cb_tindakan_medik' => $pplid_medik,
      'cb_tindakan_perawat' => $pplid_perawat,
      'cb_bhp' => $pplid_bhp,
      'check' => ($rs->fields['is_custom_pos']=='t')?'checked="checked"':'',
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_act_edit_tindakan ($base) /*{{{*/
	{
    	// if($this->S['userdata']->pid == 1) $base->db->debug = true;

    $base->db->beginTrans();

    $did  = $this->get_var('did', 0);
    $fgid  = $this->get_var('fgid', 0);
    $ttid  = $this->get_var('ttid', 0);
    $ptiid = $this->get_var('tiid', 0);
    $maptid = $this->get_var('maptid', 0);
    $mapid = $this->get_var('mapid');
	$arr_aui = $this->get_var('aui');
	$code = $this->get_var('code');

    $record['tdkcode']        = $this->get_var('kode');
	$record['tdkname']        = $this->get_var('tindakan');
	$record['billname']       = $this->get_var('tindakan_tagih');
	$record['is_req_doctor']  = $this->get_var('is_dokter');
	$record['is_konsul']      = $this->get_var('konsul', 'false');
	$record['is_vaksin']      = $this->get_var('vaksin', 'false');
	$record['is_autocharge']  = $this->get_var('autocharge', 'false');
	$record['is_gross_net']   = $this->get_var('is_gross_net', 'false');
	$record['jml_tdk_paket']	= ($did == 23 || $did == 81) && $this->get_var('jml_tdk') > 0 ? $this->get_var('jml_tdk') : 'null';
    $record['packet_expired'] = $this->get_var('packet_expired');
    $record['is_use_equip']   = $this->get_var('is_use_equip', 'f');
    $record['ptiid_header']   = $this->get_var('ptiid_header');
    $record['jml_tdk_rehab']   = $this->get_var('jml_tdk_rehab');
    $record['is_custom_pos']  = $this->get_var('is_custom_pos','f');
    $record['pplid_medik']    = $this->get_var('pplid_medik');
    $record['pplid_keperawatan']  = $this->get_var('pplid_keperawatan',null);
    $record['pplid_bhp']    = $this->get_var('pplid_bhp',null);
	$record['is_rad']      = $this->get_var('radiologi', 'false');

    // custom coa, biar cepet
    foreach ($this->P as $k => $v)
    {
      if (substr($k, 0, 5) == 'coaid')
        $record[$k] = $v;
    }

    $sql = "SELECT * FROM poly_tdk_list WHERE ptiid = ".$ptiid;
    $rs = $base->db->Execute($sql);
    $newsql = $base->db->GetUpdateSQL($rs, $record);
    $rs = $base->dbQuery($newsql);

	if(is_array($arr_aui)){
		$this->_insertIcd9_Mst($base, $code, $ptiid, $arr_aui, 3);
	}

    if (is_array($mapid) && $rs)
      $this->_insertDetailAlatPenunjang($base, 1, $ptiid, $mapid);

    if ($base->db->debug == true)
    {
      $base->db->rollbackTrans();
      die('DEBUG');
    }
    else
    {
      $base->db->commitTrans();
    }

    die("<script language=\"JavaScript\">
          window.opener.location.reload();
          window.close();
        </script>");
  } /*}}}*/

	function sub_log_tambah_tindakan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('log_tbh_tindakan.html');
        $ttid = $this->get_var('ttid',0);
        $fgid = $this->get_var('fgid',0);
		$did = $this->get_var('did');
		if(!$did)
		{
			die("<script language='javascript'>alert('".$base->getLang('Pilih nama departement terlebih dahulu!')."');window.close();</script>");
		}
		else
		{
			$sql = "SELECT * FROM department WHERE is_sub_dept='t' AND did='".$this->get_var('did')."'";
			$rs = $base->dbquery($sql);
			$title=''.$base->getLang('Tambah Tindakan Poliklinik : ').''.ucfirst(strtolower($rs->fields['name_short']));
			//assign static
			$tpl->assign(array(
			'TITLE'	             =>	$base->getLang($title),
			'Tambah_Baru'        =>	$base->getLang('Tambah Baru'),
			'Jumlah_Data'        =>	$base->getLang('Jumlah Data'),
			'Kategori_Tindakan'  =>	$base->getLang('Kategori Tindakan'),
			'Jenis_Tindakan'     =>	$base->getLang('Jenis Tindakan'),
			'Simpan'             =>	$base->getLang('Simpan'),
			'Batal'              =>	$base->getLang('Batal'),
			'FGID'               =>	$fgid,
			'TTID'               =>	$ttid,
			'DID'	             =>	$did,
			));
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_tambah_tindakan($base)/*{{{*/
	{		
       	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $ttid = $this->get_var('ttid',0);
        $fgid = $this->get_var('fgid',0);
		$did = $this->get_var('did');
		$jml = $this->get_var('jml');		
		if ($jml<1):
			die('<script language="javascript">window.location.replace(\'?mod=tambah_tindakan&did='.$did.'&'.SID.'\');</script>');
		else:
			$sql = "SELECT * FROM department WHERE is_sub_dept='t' AND did='".$this->get_var('did')."'";
			$rs = $base->dbquery($sql);		
			if ($this->get_var('jns_tdk')==1):
				$title=''.$base->getLang('Tambah Sub Tindakan Poliklinik : ').ucfirst(strtolower($rs->fields['name_short']));
				$tpl = $base->_get_tpl('tambah_subtindakan.html');
				$tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('row_sub');
				$tpl->assign(array(
						'TITLE'	=> $title,
						'FGID'	=>	$fgid,
						'TTID'	=>	$ttid,
						'DID'	=>	$did,
						'JML'	=>	$jml,
						'Nama Sub Tindakan'=>$base->getLang('Nama Sub Tindakan'),
						'Tambah'=>$base->getLang('Tambah'),
						'Batal'	=>$base->getLang('Batal'),
						));
				for ($i=1;$i<=$jml;$i++)
				{
					$tpl->assignDynamic('row',array('NO'	=>	$i));
					$tpl->parseConcatDynamic('row');
				}

        //NEW TASK :: FT8 - Fitur mitigasi migrasi data tindakan poli
        $rs=$base->dbQuery("SELECT * FROM poly_tdk_sub WHERE did = ".$did." ORDER BY ptsid");
        while (!$rs->EOF) {

          $readonly = '';
          if($rs->fields['subkode']!='')
          {
            // cek apakah tindakan dengan kode ini sudah pernah digunakan
            $cek_pakai = $base->dbGetOne("SELECT COUNT(ptiid) FROM poly_tdk_list WHERE tdkcode LIKE '".$rs->fields['subkode']."%'");
            if($cek_pakai > 0)
              $readonly = 'readonly="readonly"';
          }

          $tpl->assignDynamic('row_sub',array(
            'subkode'  =>  $rs->fields['subkode'],
            'subname'  =>  $rs->fields['subname'],
            'ptsid'  =>  $rs->fields['ptsid'],
            'READONLY'  => $readonly,
          ));
          $tpl->parseConcatDynamic('row_sub');
          $rs->moveNext();
        }
        //NEW TASK :: FT8 - Fitur mitigasi migrasi data tindakan poli

			elseif ($this->get_var('jns_tdk')==2):
				//check ptsid apakah sudah ada
				$sql = "SELECT * FROM poly_tdk_sub WHERE did=$did";
				$rs = $base->dbquery($sql);
				if ($rs->EOF): //belum ada sub di Depratemen tsb!
					die('<script language="javascript">alert(\''.$base->getLang('Sub Tindakan di Departemen ini belum ada').'!\');window.location.replace(\'?mod=tambah_tindakan&did='.$did.'&'.SID.'\');</script>');
				endif;
				$title=''.$base->getLang('Tambah Tindakan Poliklinik : ').ucfirst(strtolower($rs->fields['name_short']));
				$tpl = $base->_get_tpl('tambah_tindakan.html');
				$tpl2 =& $tpl->defineDynamicBlock('row1');
				$tpl3 =& $tpl2->defineDynamicBlock('row2');

        $pplid_medik = $this->_cb_pos_pl($base,'pplid_medik',$rs->fields['pplid_medik']);
        $pplid_perawat = $this->_cb_pos_pl($base,'pplid_keperawatan',$rs->fields['pplid_keperawatan']);
        $pplid_bhp = $this->_cb_pos_pl($base,'pplid_bhp',$rs->fields['pplid_bhp']); 
        
				$tpl->assign(array(
						'TITLE'	=> $title,
						'FGID'	=>	$fgid,
						'TTID'	=>	$ttid,
						'DID'	=>	$did,
						'JML'	=>	$jml,
						'KODE_TDK'	=>	$base->getLang('Kode'),
						'NM_TDK'	=>	$base->getLang('Tindakan'),
						'NMBILL_TDK'	=>	$base->getLang('Tindakan di Tagihan'),
						'REQDOC'	=>	$base->getLang('Butuh Dokter'),
						'SUB_BDG'	=>	$base->getLang('Sub Tindakan'),
						'TARIF'	=>	$base->getLang('Tarif Umum'),
						'TARIF_P'	=>	$base->getLang('Tarif Perusahaan'),
						'SHARE_DOK'		=> $base->getLang('Sharing Dokter')."(%)",
						'SHARE_RS'		=> $base->getLang('Sharing Rumah Sakit')."(%)",
						'CURCOA'=> $base->getLang('Kode Transaksi'),
						'KONSULTASI'=> $base->getLang('Konsultasi'),
						'ya'	=>$base->getLang('ya'),
						'tidak'	=>$base->getLang('tidak'),
						'Batal'	=>$base->getLang('Batal'),
						'Pagi'	=>$base->getLang('Pagi'),
						'Sore'	=>$base->getLang('sore'),
            'cb_tindakan_medik' => $pplid_medik,
            'cb_tindakan_perawat' => $pplid_perawat,
            'cb_bhp' => $pplid_bhp,
						));				
				
				 

			 $tpl->assignDynamic('row1',array(
			 ));

				//sql
				$sql = "SELECT * FROM poly_tdk_sub WHERE did=$did ORDER BY ptsid";				
		    $sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
				$rs4 = $base->dbquery($sql4);

				
				$kode_next = $base->dbGetOne("select MAX(tdkcode::NUMERIC)+1 from poly_tdk_list a, poly_tdk_list_sub b where a.ptiid=b.ptiid and tdkcode ~ '^\d+$'");
				$kode_next = $kode_next == '' ? 1 : $kode_next;

				for ($i=1;$i<=$jml;$i++)
				{
					$rs = $base->dbquery($sql);
					while (!$rs->EOF):
						$tpl2->assignDynamic('row2',array(
									'PTSID'	=>	$rs->fields['ptsid'],
									'SUBNAME'	=>	$rs->fields['subname']
									));
						$tpl2->parseConcatDynamic('row2');
						$rs->moveNext();
					endwhile;

					$tpl->assignDynamic('row1',array(
								'TOMBOL'=> '<input type="button" class="buttons" name="tambah2" value="'.$base->getLang('Tambah Akun Baru').'" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.MYSID.'\', \'myname\', \'600\', \'400\', \'auto\')">',
								'SCURCOA' => $rs4->getMenu2('gmtid'.$i,$gmtid,false,false,0,'class="textbox"'),
								'NO'	=>	$i,
								// 'VK'	=>	$this->get_var('kd'.$i, $kode_next++),
                'VK'  =>  $this->get_var('kd'),
								'VT'	=>	$this->get_var('tdk'.$i),
								'VTT'	=>	$this->get_var('tdkbill'.$i),
								'VTR'   =>      $this->get_var('tarif'.$i),
								'VTR_P' =>      $this->get_var('tarif_p'.$i),
								'VSD'   =>      $this->get_var('share_dok'.$i),
								'VSR'   =>      $this->get_var('share_rs'.$i),
								'VSD_M'   =>      $this->get_var('share_dok_m'.$i),
								'VSR_M'   =>      $this->get_var('share_rs_m'.$i),
								'BGCOLOR'	=>	'#F3F3F8',
								));
          $rs4->moveFirst();
					$ind++;
					$tpl->parseConcatDynamic('row1');
					$tpl3->emptyparsedpage();
				}
			endif;
		endif;
	
      //custom COA
    $coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '4%' AND allow_post=TRUE
                ORDER BY coacode");
        $coaout = $coa->getMenu2("coaid",$rs->fields['coaid'],true,false,0,'class="textbox"');
          
          
    $coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa 
                WHERE coacode LIKE '4%' AND allow_post=TRUE
                ORDER BY coacode");
        $coain = $coa->getMenu2("coaid_inpatient",$rs->fields['coaid_inpatient'],true,false,0,'class="textbox"');
          
          

//add dikdik
    $coa_prov = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '2%' AND allow_post=TRUE
                ORDER BY coacode");
        $coaprov = $coa_prov->getMenu2("coaid_provision",$rs->fields['coaid_provision'],true,false,0,'class="textbox"');



    $coa_cinp = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
                AND allow_post=TRUE
                ORDER BY coacode");
        $coacostinp = $coa_cinp->getMenu2("coaid_cost_inpatient",$rs->fields['coaid_cost_inpatient'],true,false,0,'class="textbox"');


    $coa_cost = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
                AND allow_post=TRUE
                ORDER BY coacode");
        $coacost = $coa_cost->getMenu2("coaid_cost",$rs->fields['coaid_cost'],true,false,0,'class="textbox"');
    // JP   
    $coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '4%' AND allow_post=TRUE
                ORDER BY coacode");
        $coajpin = $coa->getMenu2("coaid_cost_jp_in",$rs->fields['coaid_cost_jp_in'],true,false,0,'class="textbox"');

    $coa->movefirst();
        $coajpout = $coa->getMenu2("coaid_cost_jp_out",$rs->fields['coaid_cost_jp_out'],true,false,0,'class="textbox"');

    // bahp
    $coa->movefirst();
        $coabahpin = $coa->getMenu2("coaid_sales_bahp_in",$rs->fields['coaid_sales_bahp_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coabahpout = $coa->getMenu2("coaid_sales_bahp_out",$rs->fields['coaid_sales_bahp_out'],true,false,0,'class="textbox"');

    // other
    $coa->movefirst();
        $coaotherin = $coa->getMenu2("coaid_cost_other_in",$rs->fields['coaid_cost_other_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coaotherout = $coa->getMenu2("coaid_cost_other_out",$rs->fields['coaid_cost_other_out'],true,false,0,'class="textbox"');
  
   $show_coa = '';
   if ((intval($rs->fields['coaid']) != 0) || (intval($rs->fields['coaid_inpatient']) != 0))
   {
     $show_coa = 'yes';
   }

   $tpl->assign(array(
          'SHOW_COA'  => $show_coa,
          'COAIDIN' =>  $base->getLang('COA INCOME INPATIENT'),
          'COAIDOUT'  =>  $base->getLang('COA INCOME OUTPATIENT'),
          'COAPROV' =>  $base->getLang('COA PROVISION'),
          'COACOSTOUT'  =>  $base->getLang('COA COST OUTPATIENT'),
          'COACOSTINP'  =>  $base->getLang('COA COST INPATIENT'),

          'COAJPIN'   =>  $base->getLang('COA JP INPATIENT'),
          'COAJPOUT'    =>  $base->getLang('COA JP OUTPATIENT'),
          'COABAHPIN'   =>  $base->getLang('COA BAHP INPATIENT'),
          'COABAHPOUT'  =>  $base->getLang('COA BAHP OUTPATIENT'),
          'COAOTHERIN'  =>  $base->getLang('COA OTHER INPATIENT'),
          'COAOTHEROUT' =>  $base->getLang('COA OTHER OUTPATIENT'),

          'VCOAIDIN'  =>  $coain,
          'VCOAIDOUT' =>  $coaout,
          'VCOAPROV'  =>  $coaprov,
          'VCOACOST'  =>  $coacost,
          'VCOACOSTINP' =>  $coacostinp,

          'VCOAJPIN'    =>  $coajpin,
          'VCOAJPOUT'   =>  $coajpout,
          'VCOABAHPIN'  =>  $coabahpin,
          'VCOABAHPOUT' =>  $coabahpout,
          'VCOAOTHERIN' =>  $coaotherin,
          'VCOAOTHEROUT'  =>  $coaotherout,
  ));		 


	
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_get_newcode ($base) /*{{{*/
	{
    // if($_SESSION['userdata']->pid == 1) $base->db->debug=true;
		$ptsid = $this->get_var('ptsid', 0);

    // $kode_tdk = $base->dbGetOne("SELECT COALESCE(MAX(tdkcode)::numeric, 0) + 1 FROM poly_tdk_list a, poly_tdk_list_sub b WHERE a.ptiid = b.ptiid AND b.ptsid = ".$ptsid);
    /*$kodetdk = $base->dbGetOne("SELECT REGEXP_MATCHES(a.tdkcode,'([A-Za-z]+)','g')
                          FROM poly_tdk_list a, poly_tdk_list_sub b , poly_tdk_sub c , department d
                          WHERE a.ptiid = b.ptiid AND b.ptsid=c.ptsid AND c.did=d.did AND b.ptsid = $ptsid");
    // $ambil_kode = explode('-', $kodetdk);
    $ambil_kode = str_replace('{', '', $kodetdk);
    $ambil_kode = str_replace('}', '', $ambil_kode);
    $kodenya    = $ambil_kode;*/

    $kodenya = $base->dbgetone("SELECT subkode FROM poly_tdk_sub WHERE ptsid = ".$ptsid);

    if($kodenya=='') die('empty');

    /*$last_kode_tdk = $base->dbGetOne("SELECT MAX(NULLIF(regexp_replace(tdkcode, '\D','','g'), '')::numeric)+1
                          FROM poly_tdk_list a, poly_tdk_list_sub b , poly_tdk_sub c , department d
                          WHERE a.ptiid = b.ptiid AND b.ptsid=c.ptsid AND c.did=d.did AND b.ptsid = $ptsid");*/
    //$last_kode_tdk = $base->dbGetOne("SELECT MAX(tdkcode) FROM poly_tdk_list a WHERE tdkcode LIKE '".$kodenya."%'");
    $last_kode_tdk = $base->dbGetOne("SELECT MAX(NULLIF(regexp_replace(tdkcode, '\D','','g'), '')::numeric) FROM poly_tdk_list a WHERE tdkcode LIKE '".$kodenya."%'");

    $last_kode_tdk = $last_kode_tdk + 1;

    $hitung_kode = str_pad($last_kode_tdk,4,"0", STR_PAD_LEFT);

    die($kodenya.$hitung_kode );
	} /*}}}*/

	function sub_act_tambah_subtindakan($base)/*{{{*/
	{
//		$base->db->debug=true;
		//echo"<pre>";print_r($this->P);echo "</pre>";die();
		$base->db->beginTrans();
		$did = $this->get_var('did');
		$jml = $this->get_var('jml');
		$act = $this->get_var('act');
		
        
		for ($i=1;$i<=$jml;$i++)
		{
            $subkode = $this->get_var('kdsub'.$i);
            $subname = $this->get_var('nmsub'.$i);
			if($subname!=""){
				//sql insert
    			$sqli[] = "INSERT INTO poly_tdk_sub(did,subname,subkode) VALUES($did,'{$subname}','{$subkode}')";
    		}			
		}
		
		if(!empty($sqli))
		{
			foreach($sqli as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)
				{
					break;
				}			
			}
		}
		else
		{
			$base->db->rollBackTrans();
			die("<script>alert('Tidak ada data yang disimpan');window.close();</script>");
		}
		
		if($base->db->debug==true)
		{
				$base->db->rollBackTrans();
				die("DEBUG...");
		}
		
		if(!$ok)
		{
				$base->db->rollBackTrans();
				die("Insert Failed...");
		}
		else
		{
			$base->db->commitTrans();
			if($act=='tamlist')
			{
				die("<script language='javascript'>window.opener.location.replace('?mod=poly_tindakan&did=$did&".SID."');window.close();</script>");
			}
			else
			{
				die("<script language='javascript'>window.opener.location.replace('?mod=poly_dftr_tdk&did=$did&".SID."');window.close();</script>");
			}
		}
	}/*}}}*/

	function sub_act_tambah_tindakan($base)/*{{{*/
	{
		// if($this->S['userdata']->pid == 1) $base->db->debug=true;
		
		// start insert
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

        $ttid = $this->get_var('ttid',0);
        $fgid = $this->get_var('fgid',0);
		$did  = $this->get_var('did');
		$jml  = $this->get_var('jml');
		$act  = $this->get_var('act');
		$gctid = $this->get_var('gctid');
		$cmid = $_SESSION['userdata']->pid;
		$arr_aui = $this->get_var('aui');
		$code = $this->get_var('code');

        if ($ttid == 0 && $fgid == 0)
        {
          die('Please set compny and tariff type.');
        }
				
		// start kel
		$addurl = '';
		for($z=1;$z<=$jml;$z++) {
			$addurl .= "&kd".$z."=".$this->get_var('kd'.$z);
			$addurl .= "&tdk".$z."=".$this->get_var('tdk'.$z);
			$addurl .= "&tdkbill".$z."=".$this->get_var('tdkbill'.$z);
			$addurl .= "&sub_bdg".$z."=".$this->get_var('sub_bdg'.$z);
			$addurl .= "&tarif".$z."=".$this->get_var('tarif'.$z);
			$addurl .= "&tarif_p".$z."=".$this->get_var('tarif_p'.$z);
			$addurl .= "&share_dok".$z."=".$this->get_var('share_dok'.$z);
			$addurl .= "&share_rs".$z."=".$this->get_var('share_rs'.$z);
			$addurl .= "&share_dok_m".$z."=".$this->get_var('share_dok_m'.$z);
            $addurl .= "&share_rs_m".$z."=".$this->get_var('share_rs_m'.$z);
		}
		// end kel
		
		$sql = "SELECT hcid FROM hotel_class";
		$myrs = $base->dbquery($sql);
		$myclass = array();
		while (!$myrs->EOF)
		{
		$myclass[] = $myrs->fields['hcid'];
		$myrs->moveNext();
		}

		$n = 0;
		$sqli = array();		
		for ($i=1;$i<=$jml;$i++)
		{
			$tdkname = $this->get_var('tdk'.$i);
            if($tdkname!=""){
        			$tdkbill = $this->get_var('tdkbill'.$i);
        			$is_req_doctor = $this->get_var('is_req_doctor'.$i);
        			$is_konsul = $this->get_var('is_konsul'.$i,'false');
					$is_vaksin = $this->get_var('is_vaksin'.$i,'false');
        			$gmtid = $this->get_var('gmtid'.$i);
        			$tdkcode = $this->get_var('kd'.$i);
        			$tdkprice = $this->get_var('tarif'.$i);
        			$tdkprice_p = $this->get_var('tarif_p'.$i);
        			$tdksub = $this->get_var('sub_bdg'.$i);
        			$share_dok = $this->get_var('share_dok'.$i);
        			$share_rs = $this->get_var('share_rs'.$i);
        			$share_dok_m = $this->get_var('share_dok_m'.$i);
        			$share_rs_m = $this->get_var('share_rs_m'.$i);
              		$packet_expired = $this->get_var('packet_expired');
					$is_rad = $this->get_var('is_rad'.$i,'false');
        						
        			$cekIt = array(	"".$base->getLang('Kode tindakan').""		=>$tdkcode,	
        							"".$base->getLang('Nama tindakan').""		=>$tdkname,
        							"".$base->getLang('Sub tindakan').""		=>$tdksub,
        						);
        			foreach($cekIt as $k => $v)
        			{
        				if($v == "")
        				{
                                die("<script language='javascript'>
        						window.alert('$k ".$base->getLang('masih kosong \\nProses tambah dibatalkan\\nSilahkan ulangi lagi')."!');
        						history.go(-1);</script>");
        				}
        			}
        
        			//check kesamaan data
        			$sql = "SELECT * FROM poly_tdk_list WHERE ( tdkcode='{$tdkcode}')";
        			$rs = $base->dbquery($sql);
        			if (!$rs->EOF):
        				if($act=='tamlist')
        				{
        					die("<script language='javascript'>alert('".$base->getLang('Kode sudah ada yang sama')."!');
                            history.go(-1);</script>");
        				}
        				else
        				{
        					die("<script language='javascript'>alert('".$base->getLang('Kode sudah ada yang sama')."!');
                            history.go(-1);</script>");
        				}
        			else:
        				
        				$data['tdkname'] = $tdkname;
        				$data['tdkcode'] = $tdkcode;
        				$data['modify_id'] = $cmid;
        				$data['create_id'] = $cmid;
        				$data['doctor_share'] = $share_dok;
        				$data['hospital_share'] = $share_rs;
        				$data['doctor_share_m'] = $share_dok_m;
                		$data['hospital_share_m'] = $share_rs_m;
        				$data['billname'] = $tdkbill;
        				$data['is_req_doctor'] = $is_req_doctor;
        				$data['is_konsul'] = $is_konsul;
						$data['is_vaksin'] = $is_vaksin;
						$data['packet_expired'] = $packet_expired;
						$data['is_custom_pos']  = $this->get_var('is_custom_pos','f');
						$data['pplid_medik']    = $this->get_var('pplid_medik');
						$data['pplid_keperawatan']  = $this->get_var('pplid_keperawatan',null);
						$data['pplid_bhp']    = $this->get_var('pplid_bhp',null);
						$data['is_gross_net'] = $this->get_var('is_gross_net','f'); //24.08.2020
						$data['is_rad'] = $is_rad;

						//custom coa, biar cepet
						foreach ($this->P as $k=>$v)
						{
							if (substr($k,0,5) == 'coaid')
							{
							$data[$k] = $v;
							}
						}

        				$sql = "select * from poly_tdk_list where 1=2";
        				$rs  = $base->dbQuery($sql);
        				$sqli= $base->db->getInsertSql($rs,$data);
						$ok = $base->dbQuery($sqli);
						$cost_dr = round(($share_dok/100) * $tdkprice);
						$sales_rs = $tdkprice - $cost_dr;
				
						$rsId = $base->dbQuery("SELECT currval('poly_tdk_list_ptiid_seq') as ptiid");
    					$ptiid = $rsId->fields['ptiid'];
				
				// matrix tindakan				
				if($tdksub=='')
					die('Pilih sub tindakan.');	
						
                $n++;
					
				$sqli = "INSERT INTO poly_tdk_list_sub(ptiid,ptsid,modify_id,create_id) 
							VALUES(currval('poly_tdk_list_ptiid_seq'),$tdksub,$cmid,$cmid)";
				$ok = $base->dbQuery($sqli);

        		endif;			
              $n++;
           }
		}

		if(is_array($arr_aui)){
			$this->_insertIcd9_Mst($base, $code, $ptiid, $arr_aui, 3);
		}

		if($base->db->debug==true)
		{
				$base->db->rollBackTrans();
				die("DEBUG...");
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
		// -- end insert --
		
		
		if($act=='tamlist')
		{
			die("<script language='javascript'>window.opener.location.replace('?mod=poly_tindakan&did=$did&ttid=$ttid&fgid=$fgid&".MYSID."');window.close();</script>");
		}
		else
		{
			die("<script language='javascript'>window.opener.location.replace('?mod=poly_dftr_tdk&did=$did&ttid=$ttid&fgid=$fgid&".MYSID."');window.close();</script>");
		}
	}/*}}}*/

	function sub_edit_del_tindakan($base)/*{{{*/
	{
		$did = $this->get_var('did');
		$gctid = $this->get_var('gctid');
		$cmid = $_SESSION['userdata']->pid;
		if ($this->get_var('del')):
			for ($i=0;$i<=$this->get_var('max');$i++)
			{
				if ($this->get_var('ptiid'.$i)):
					$ptiid = $this->get_var('ptiid'.$i);
					//sql del
					$sql = "DELETE FROM poly_tdk_list WHERE ptiid=$ptiid";
					$rs = $base->dbquery($sql);
				endif;
			}
			$this->sub_daftar_tindakan($base);
		elseif ($this->get_var('edit')):
			$this->_edit_daftar_tindakan($base);
		elseif ($this->get_var('update')):
			for ($i=0;$i<=$this->get_var('max');$i++)
			{
				if ($this->get_var('code'.$i)):
					$code = $this->get_var('code'.$i);
					$coaid = $this->get_var('coaid'.$i);
					$nama = $this->get_var('nama'.$i);
					$price = $this->get_var('tarif'.$i);
					$tdksub = $this->get_var('ptsid'.$i);
					$ptiid = $this->get_var('ptiid'.$i);
					//check kesamaan data
					$sql = "SELECT * FROM poly_tdk_list WHERE (ptsid=$tdksub AND tdkcode='{$code}' AND ptiid<>$ptiid)";
					$rs = $base->dbquery($sql);
					if (!$rs->EOF):
						die("<script language='javascript'>alert('".$base->getLang('Kode sudah ada yang sama')."!');window.location.replace('?mod=poly_dftr_tdk&did=$did&".SID."');</script>");
					else:
						//sql update
						$sql2 = "SELECT * FROM gl_coa WHERE gctid='{$gctid}'";
						$rs2 = $base->dbquery($sql2);

						$sql = "UPDATE poly_tdk_list
									SET tdkcode='{$code}',tdkname='{$nama}',tdkprice='{$price}',coaid='{$coaid}',modify_id=$cmid,modify_time='".date("Y-m-d H:i:s")."' WHERE ptiid=$ptiid";
						$rs = $base->dbquery($sql);
					endif;
				endif;
			}
			$this->sub_daftar_tindakan($base);
		endif;		
	}/*}}}*/

	function _edit_daftar_tindakan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('edit_daftar_tindakan.html');
		$tpl->defineDynamicBlock('row1');

		$did = @intval($this->get_var('did'));
		$sql = "SELECT * FROM department WHERE is_sub_dept='t' AND did='".$this->get_var('did')."'";
		$rs = $base->dbquery($sql);
		$title='Daftar Tindakan Poliklinik '.$rs->fields['name_short'];
		//assign static
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang($title),
					'KATEGORI'	=>	$base->getLang('Kategori'),
					'KODE_TDK'	=>	$base->getLang('Kode'),
					'NM_TDK'	=>	$base->getLang('Nama Tindakan'),
					'TARIF'	=>	$base->getLang('Tarif Umum'),
					'BACK'	=>	$base->getLang('Kembali'),
					'DID'	=>	$did
					));		

    
		$button = '<input type="submit" name="del" class="buttons" value="'.$base->getLang('Hapus').'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data Tindakan yang anda pilih').'?\');"> <input type="submit" name="update" class="buttons" value="'.$base->getLang('Update').'"> ';		
		//sql#1
		$sql = "SELECT a.* FROM poly_tdk_sub a WHERE a.did=$did";
		$rs1 = $base->dbquery($sql);
		if ($rs1->EOF):
			$tpl->assign(array(
						'BUTTON'	=>	'',
						'KET'	=>	$base->getLang('Data Masih Kosong')
					));
		else:
			$tpl->assign(array(
						'BUTTON'	=>	$button,
						'KET'	=>	''
						));
		endif;		
		$no = 1; 
		$max = 0;

		$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
		$rs4 = $base->dbquery($sql4);

		while (!$rs1->EOF):
			$ptsid=$rs1->fields['ptsid'];
			//sql#2
			$sql = "SELECT * FROM poly_tdk_list WHERE ptsid=$ptsid ORDER BY ptiid";
			$rs2 = $base->dbquery($sql);
			$tpl->assignDynamic('row1',array(
						'PARENT'	=>	'<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>',
						'BGCOLOR'	=>	"#DEE0E0",
						'CHECK'	=>	'',
						'VKODE_TDK'	=>	'<strong>'.$no.'<strong>',
						'VNAMA_TDK'	=>	'<strong>'.$rs1->fields['subname'].'<strong>',
						'VTARIF'	=>	'',
						'PTSID'	=>	$ptsid,
						'PTIID'	=>	'',
						'NO'	=>	$max,
						'SCURCOA' => '',
						'SPARENT' => '',
						'TOMPLUS' => '',
						'COAID'=>$rs1->fields['gmtid'],
						));
			

			$tpl->parseConcatDynamic('row1');
			while (!$rs2->EOF):				
				if ($this->get_var('ptiid'.$max)):
					$gmtid=$rs2->fields['gmtid'];
					$check = '';
					$kd_tdk = '<input name="code'.$max.'" type="text" class="textbox" value="'.$rs2->fields['tdkcode'].'" size="5" maxlength="16">';
					$nm_tdk	=	'<input name="nama'.$max.'" type="text" class="textbox" value="'.$rs2->fields['tdkname'].'" size="64" maxlength="64">';
					$tarif = '<input name="tarif'.$max.'" type="text" class="textbox" value="'.$rs2->fields['tdkprice'].'" size="13" maxlength="14">';
					$curcoa=$rs4->getMenu2('gmtid'.$max,$gmtid,false,false,0,'class="textbox"');
					$tombol='<input type="button" class="buttons" name="tambah2" value="'.$base->getLang('Tambah Akun Baru').'" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.SID.'\', \'myname\', \'600\', \'400\', \'auto\')">';
					$tpl->assignDynamic('row1',array(
								 'SCURCOA' => $curcoa,
								 'TOMPLUS' => ''
								 ));
					$rs4->MoveFirst();
				else:
					$check = '<input type="checkbox" name="ptiid'.$max.'" value="'.$rs2->fields['ptiid'].'">';
					$kd_tdk = $rs2->fields['tdkcode'];
					$nm_tdk	=	$rs2->fields['tdkname'];
					$tarif = $rs2->fields['tdkprice'];
					$tpl->assignDynamic('row1',array(
								 'SCURCOA' => '',
								 'SPARENT' => '',
								 'TOMPLUS' => ''
								 ));
				endif;
				$tpl->assignDynamic('row1',array(
						'PARENT'	=>	'',
						'BGCOLOR'	=>	"#F3F3F8",
						'CHECK'	=>	$check,
						'VKODE_TDK'	=>	$kd_tdk,
						'VNAMA_TDK'	=>	$nm_tdk,
						'VTARIF'	=>	$tarif,
						'PTSID'	=>	$ptsid,
						'PTIID'	=>	$rs2->fields['ptiid'],
						'COAID' =>  $rs2->fields['gmtid'],
						'NO'	=>	$max
						));
				$tpl->parseConcatDynamic('row1');
	      $rs2->moveNext();
				$max++;
			endwhile;			
			$no++;			
      $rs1->moveNext();
		endwhile;		
		$tpl->assign(array(
					'MAX'	=>	$max
					));
		
		$this->tpl = $tpl;
	}/*}}}*/

	/*ADD C.O.A*/
	function sub_poly_add_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('poly_edit_coa.html');
		
		$gctid = $this->get_var('gctid');
		$coaid = $this->get_var('coaid');

		$sql = "SELECT * FROM gl_coa_type WHERE gctid='{$gctid}'";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$this->tpl = $base->getMessagePage($base->getLang('Tipe C.O.A tidak ada.'));
			return;
		}

		$sql = "SELECT format_coa(coacode)||' '||coaname,coaid FROM gl_coa 
						WHERE is_summary='t' AND gctid='$gctid'";
		$rs2 = $base->dbquery($sql);
		
		$tipe = $this->get_var('is_summary');
		if ($tipe == 'f' || $tipe == '') $tipes = array('selected','');
		else $tipes = array('','selected');
		
		$tpl->Assign(array(
					'SID' => SID,
					'MSG' => $this->errmsg,
					'OPS'   => $base->getLang('Tambah C.O.A').' : ',
					'ACCTYPE' => $this->format_coa($rs->fields['gctcode']) .' '. $rs->fields['gctname'],
					'GCTID' => $gctid,
					'GCTCODE' => $this->format_coa($rs->fields['gctcode']),
					'COAID' => $coaid,
		            'CMD'   => 'act_add_coa',
					'GLTIPE' => $base->getLang('Tipe di Jurnal'),
					'VGLTIPEF' => $tipes[0],
					'VGLTIPET' => $tipes[1],
					'KODE' => $base->getLang('Kode'),
					'VKODE' => $this->format_coa($this->get_var('coacode','0000000000')),
					'NAMA' => $base->getLang('Nama'),
					'VNAMA' => $this->get_var('coaname'),
					'PARENT' => $base->getLang('Gabung ke Akun'),
					'VPARENT' => $rs2->getMenu2('parent_coaid',$this->get_var('parent_coaid'),true,false,0,'class="textbox" onChange="myparse(frm);"'),
					'SUBMIT' => $base->getLang('Tambah'),
					'BATAL' => $base->getLang(' Batal ')
					));
					
					
		$this->tpl = $tpl;
	}/*}}}*/

		function sub_act_poly_add_coa($base)/*{{{*/
	{
		$gctid = $this->get_var('gctid');
		$coacode = str_replace('.','',$this->get_var('coacode'));
		$coaname = $this->get_var('coaname');
		$is_summary = $this->get_var('is_summary');
		$parent_coaid = $this->get_var('parent_coaid');

		if ($gctid=='' || $coacode=='' || $coaname=='')
		{
			$this->errmsg = $base->getLang('Data input kurang lengkap.');
			return $this->sub_poly_add_coa($base);
		}
		//cek coacode yg sudah ada		
		$sql="SELECT * FROM gl_coa WHERE coacode='$coacode'";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF) //sudah ada
		{
			$this->errmsg = $base->getLang('Kode yg anda masukkan sudah ada.');
			return $this->sub_poly_add_coa($base);
		}
		$sql= "INSERT INTO gl_coa(gctid,parent_coaid,coaname,is_summary,coacode) VALUES ('{$gctid}','{$parent_coaid}','{$coaname}','{$is_summary}','{$coacode}')";
		if (!$parent_coaid)
		{
			$sql= "INSERT INTO gl_coa(gctid,coaname,is_summary,coacode) VALUES ('{$gctid}','{$coaname}','{$is_summary}','{$coacode}')";
		}		
		$rs = $base->dbquery($sql);
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg();
			return $this->sub_poly_add_coa($base);
		}
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}/*}}}*/


  function sub_poly_tindakan_list($base)/*{{{*/
  {
	// if ($this->S['userdata']->pid == 1) $base->db->debug=true;
	$tpl = $base->_get_tpl('list_tindakan_poliklinik.html');	
	$ptiid=$this->get_var('ptiid');
	$did = $this->get_var('did');		
	$key = rtrim(strtolower($this->get_var('key','')));	
	$hcid = intval($this->get_var('hcid', 0));
	$is_detail = $this->get_var('is_detail');
		
	$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
	$periode_id = $this->get_var('periode_id',$curr_periode_id);	
	$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
		 FROM periode_tarif ORDER BY periode_start DESC";
	$rs4  = $base->dbQuery($sql4);
	$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, ' onchange="this.form.submit();" id="periode_id" class="textbox"');		
	
	$tpl->Assign(array(
		'Periode' => $base->getLang('Periode'),
		'CMBPERIODE' => $cmb_periode,
		'PERIODE_ID' => $periode_id,
	));
	
	if($this->get_var('fgid')=="")
		$fgid=1;
	else
		$fgid=$this->get_var('fgid',0);		
		
	if($this->get_var('ttid')=="")
		$ttid=1;
	else
		$ttid = $this->get_var('ttid');		
		
	if ($ptiid)
		$did=$base->dbGetOne("SELECT b.did FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptiid=$ptiid AND a.ptsid=b.ptsid"); 
	else 
		$did = $this->get_var('did');
		
	// if($did == "") $did = 29;
  if($did == "") $did = 0;
					
	$tpl->defineDynamicBlock('row');
		
	$tpl->defineDynamicBlock('type');
	$tpl1 = & $tpl->defineDynamicBlock('poly');
	$tpl2 = & $tpl1->defineDynamicBlock('subpoly');

	$act= $this->get_var('act');
	$is_del= $this->get_var('is_del','f');
		
	//dirubah by Erik biar departemen muncul smua
	//$sql1 = "SELECT name_short,did FROM poly_list WHERE did IN (select did from poly_tdk_sub) ORDER BY name_short";

	if($this->get_var('darimana')=='persalinan'){
			$adds = " AND did IN (SELECT did FROM poly_tdk_sub WHERE ptsid IN (3, 7, 38))";
	}

	$sql1 = "SELECT x.name_short,x.did FROM (
						-- SELECT 'Unassigned' as name_short,-1 as did 
            -- UNION ALL 
           SELECT name_short,did FROM poly_list WHERE is_del IS NOT TRUE AND is_inactive IS NOT TRUE  AND dept_type IN ('0','1') $adds ) x
           ORDER BY case x.name_short 
                      when 'Unassigned' then 0
                      else null 
                        end,x.name_short ASC";
	$rs1  = $base->dbQuery($sql1);
	$lnd =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox" id="did"');
	
	$sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgname";
	$rs2  = $base->dbQuery($sql2);
	$data =  $rs2->getMenu2('fgid',$fgid,false,false,0, ' onchange="this.form.submit();" class="textbox"');
	
	$sql3 = "SELECT ttname,ttid FROM tariff_type ORDER BY ttname";
	$rs3  = $base->dbQuery($sql3);
	$data2 =  $rs3->getMenu2('ttid',$ttid,false,false,0, ' onchange="this.form.submit();" class="textbox"');		
		
	$cols = 0;
	$ccols = 0;		
				
	$sql = "SELECT ttname,ttid FROM tariff_type WHERE ttid=".$ttid;				
	$rs_type_name = $base->dbGetOne($sql);

	$sql4 = "SELECT 'ALL' AS name, 'x' AS id UNION
			SELECT 'Aktif' AS name, 'f' AS id UNION
			SELECT 'Tidak Aktif' AS name, 't' AS id";
	$rs4  = $base->dbQuery($sql4);
	$data4 =  $rs4->getMenu2('is_del', $is_del, false, false, 0, ' onchange="this.form.submit();" class="textbox" id="is_del"');

	$ptsid = intval($this->get_var('ptsid', 0));
  $sql_group = "SELECT subname,ptsid FROM poly_tdk_sub where did=$did ORDER BY ptsid ASC";
  $rs_group  = $base->dbQuery($sql_group);
  $cb_group =  $rs_group->getMenu2('ptsid',$ptsid,true,false,0, ' onchange="this.form.submit();" class="textbox"');

	$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_delete IS NOT TRUE ORDER BY urutan, class_name";
	$rsc  = $base->dbQuery($sqlc);
	$cmb_class =  $rsc->GetMenu2('hcid', $hcid, false, false, 0, ' onchange="this.form.submit();" class="textbox" id="hcid"');
	$rsc->moveFirst();
	$arr_rsc = $rsc->getAssoc();
	$class_name = array_search($hcid, $arr_rsc);
	
	$tpl->assign(array(
	'TYPE' => $rs_type_name,
	'COLS' => $cols,
	));
									
	$dept_name = ($from == 'tarif') ? 'Department' : 'Poliklinik';
	$tpl->assign(array(
		'TITLE'	=> $base->getLang('Daftar Tindakan Poliklinik'),
		'ND'	=> $base->getLang('Nama Poliklinik'),
		'LND'	=> $lnd,
		'FIRM'	=> $base->getLang('Group Tarif'),//Tipe Perusahaan'),
		'VFIRM'	=> $data,
		'TTYPE'	=> $base->getLang('Tarif Dokter'),//Tipe Tarif'),
		'VTTYPE'=> $data2,
		'KODE'	=> $base->getLang('KODE'),
		'NAMA'	=> $base->getLang('Nama Tindakan'),
		'TARIF'	=> $base->getLang('Tarif Umum'),
		'TARIF_KHUSUS' => $base->getLang('Tarif Khusus'),
		'ADD'	=> $base->getLang('Tambah Tindakan'),
		'Tarif_RJ' => $base->getLang('Tarif RJ'),
		'Umum'	=> $base->getLang('Umum'),
		'Perusahaan' => $base->getLang('Perusahaan'),
		'Tarif_Ra-In' => $base->getLang('Tarif Ra-In'),
		'DID'	=> $did,
    'FROMNYA' => ($did == 81) ? '&from=hemo' : '',
    'DISP_HEMO' => ($did == 81) ? '' : 'none',
    'COLS_HEMO' => ($did == 81) ? 7 : 5,
		'NO'	=> "No",
		'FUNGSI' => $base->getLang('Tarif'),
		'EDIT'	=> $base->getLang('Edit'),
		'SID'	=> MYSID,
		//icep
		'TKEY'	=> $base->getLang('Kata kunci'),
		'Cari'	=> $base->getLang('Cari'),
		'Vkey'	=> $this->get_var('key',''),
		'VKEY'	=> $this->get_var('key',''),
		'DEPT'	=> $base->getLang('DEPT'),

		'CBAKTIF'	=> $data4,

		'CLASS' 		=> $base->getLang('Kelas'),
		'VCLASS' 		=> $cmb_class,
		'DEPARTMENT_NAME' => $dept_name,
		'CB_GROUP' 	=> $cb_group,
		'CLASS_NAME'=> $class_name,
		'CHK_TDK'=> $is_detail == 't' ? 'checked' : '',
	));
	
	if($did!="") $add_did = " AND did=".$did;
	if($ptsid != "") $add_ptsid = " AND ptsid=".$ptsid;

  if($did == -1){
    $sql = "SELECT -1 as ptsid, 'Unassigned' as subname";
  }else{
    $sql = "SELECT * FROM poly_tdk_sub a
            LEFT JOIN department b on a.did = b.did
            WHERE a.did = ".$did." $add_ptsid ORDER BY a.subname ASC";  
  }
	
	
    $rsd = $base->dbQuery($sql);
	$no=1;
	// if($key!='') $addSQLKey = " AND (LOWER(l.tdkname) LIKE ('%%{$key}%%') OR LOWER(l.tdkcode) LIKE ('%%{$key}%%') )";
  if ($key != '') $addSQLKey .= " AND TRIM(LOWER(l.tdkcode || l.tdkname)) LIKE ('%{$key}%')";

	if ($is_del!='x')
		$addSQLKey .= " AND l.is_del = '$is_del'";

	// $sqlsub = "SELECT *
 //                FROM poly_tdk_sub a
 //                     LEFT JOIN department b on a.did = b.did
 //                WHERE a.did = ".$did."";
 //    $rssub = $base->dbQuery($sqlsub);

	$addSELECT = $addJOIN = "";
	if ($is_detail == 't') {
		$addSELECT = ", string_agg(' - '||y.name_short||' <b>[ '||w.subname||' ]</b> ', '<br>') AS department";
		$addJOIN = "INNER JOIN poly_tdk_list_sub v ON l.ptiid = v.ptiid
			INNER JOIN poly_tdk_sub w ON v.ptsid = w.ptsid
			INNER JOIN department y ON w.did = y.did";
	}

  if ($rsd->EOF)
  {
    $tpl->Assign('poly','');
  }

	while(!$rsd->EOF)
	{
		$tpl->assignDynamic('poly',array(
			'POLY_NAME' => strtoupper($rsd->fields['subname']),
			'COLS2' => $ccols+4,
		));

    if($did == -1){
      $sql = "SELECT l.tdkcode,
                     l.tdkname,
                     l.ptiid,
                     '' as subname,
                     0 as ptsid,
                     l.is_del,
                     t.cost_dr,
                     t.cost_dr_2,
                     t.cost_dr_3,
                     t.sales_rs,
                     t.cost_jp,
                     t.cost_other,
                     t.tarif_tdk,
                     t.pttid,
                     t.sales_bahp,
                     t.kso,
					 t.unit_cost,
                     u.name_real as user_tarif,
                     t.modify_time as time_tarif
                     , l.tdkcode_old,l.id_konsol
										 $addSELECT
                FROM poly_tdk_list l
                LEFT JOIN poly_tdk_tarif t ON (l.ptiid=t.ptiid AND t.hcid=0  AND t.fgid=1 AND t.ttid=1 AND t.periode_id = 6) 
                LEFT JOIN person u ON t.modify_id = u.pid
								$addJOIN
                WHERE 1=1  AND l.is_del = 'f' AND l.ptiid NOT IN (SELECT ptiid FROM poly_tdk_list_sub GROUP BY ptiid)  $addSQLKey 
  				    GROUP BY l.ptiid, s.ptsid, t.pttid, u.pid
                ORDER BY l.tdkname ";
    }else{
  		$sql = "SELECT l.tdkcode, l.tdkname, l.ptiid, s.subname, s.ptsid, l.is_del, t.cost_dr,t.cost_dr_hemo2,t.cost_dr_hemo3, t.sales_rs, t.cost_jp, t.cost_other, t.tarif_tdk, t.pttid, t.sales_bahp, t.kso, t.unit_cost
                      ,u.name_real as user_tarif, t.modify_time as time_tarif
                     , l.tdkcode_old,l.id_konsol
										 $addSELECT
  				    FROM poly_tdk_list l 
  					  JOIN poly_tdk_list_sub x ON l.ptiid = x.ptiid
  					  JOIN poly_tdk_sub s ON x.ptsid = s.ptsid
  					  LEFT JOIN poly_tdk_tarif t ON (l.ptiid=t.ptiid AND t.hcid=".$hcid." AND t.fgid=".$fgid." AND t.ttid=".$ttid." AND t.periode_id = ".$periode_id.") 
              LEFT JOIN person u ON t.modify_id = u.pid
							$addJOIN
  				    WHERE 1=1 AND s.ptsid = ".$rsd->fields['ptsid']." $addSQLKey 
  				    GROUP BY l.ptiid, s.ptsid, t.pttid, u.pid
  				    ORDER BY l.tdkname ";
    }
									
		$rst = $base->dbQuery($sql);
		if ($rst->EOF)
		{
			$tpl1->assignDynamic('subpoly',array(
				'EMPTYROW' 		=> 'style="display:none"',
			));
			$tpl1->parseConcatDynamic('subpoly');
		}
		else
		{               
			while(!$rst->EOF)
			{	
				$edit = $base->getLang('Tarif');
				
				// list department				
				  /*$sqldept = "SELECT --c.name_short||' - '||b.subname as  dept
									  c.name_short as dept
						FROM poly_tdk_list_sub a, 
						   poly_tdk_sub b, 
						   department c
						WHERE a.ptiid = ".$rst->fields['ptiid']."
							AND a.ptsid = b.ptsid
							AND b.did = c.did
						ORDER BY c.name_short, b.subname";
				  $rs_dept = $base->dbquery($sqldept);
				  $vdept = array();
				  while(!$rs_dept->EOF)
				  {
					$vdept[] = $rs_dept->fields['dept'];
					$rs_dept->movenext();
				  }
				  
				  $listdept = @implode("<br>",$vdept);*/
				  
				// sales rs adalah gabungan komponen tarif kecuali dokter, jadi harus dikurangi kalau mau di pecah tampilannya
				  $tarif_rs = $rst->fields['sales_rs'] - $rst->fields['cost_jp'] - $rst->fields['sales_bahp'] - $rst->fields['cost_other'];
				  $dp = new dateparse;

        if($rst->fields['ptiid'] !=''){
            //$user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, poly_tdk_tarif b where a.pid=b.modify_id AND b.ptiid=".$rst->fields['ptiid']);
            //$tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
            $tgl_edit  = $dp->dbtstamp2stringlong($rst->fields['time_tarif']);
            $history_edit = $rst->fields['user_tarif'].'<br><p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
        }
				
                $tpl1->assignDynamic('subpoly',array(
					'EMPTYROW' 		=> '',	
					'VNO' 			=> $no,
					'VKODE' 		=> $rst->fields['tdkcode'],
          'VKODE_OLD' => $rst->fields['tdkcode_old'],
					'VNAMATDK' 		=> $rst->fields['tdkname'],
					'VDEPT'			=> $listdept,
					'VDOKTER' 		=> $this->format_money($base,$rst->fields['cost_dr']),
          'VDOKTER_HEMO2'     => $this->format_money($base,$rst->fields['cost_dr_hemo2']),
          'VDOKTER_HEMO3'     => $this->format_money($base,$rst->fields['cost_dr_hemo3']),
					'VRS' 			=> $this->format_money($base,$tarif_rs),
					'VJP' 			=> $this->format_money($base,$rst->fields['cost_jp']),																
					'VBAHP' 		=> $this->format_money($base,$rst->fields['sales_bahp']),	
					'VOTHER' 		=> $this->format_money($base,$rst->fields['cost_other']),													
					'VTOTAL' 		=> $this->format_money($base,$rst->fields['tarif_tdk']),														
					'VKSO' 			=> $this->format_money($base,$rst->fields['kso']),	
					'VUNIT_COST' 			=> $this->format_money($base,$rst->fields['unit_cost']),	
					'VTTID'     	=> $ttid,
					'VFGID'     	=> $fgid,
					'VPTIID'    	=> $rst->fields['ptiid'],
          'DISP_HEMO' => ($did == 81) ? '' : 'none',
					'VPTTID'    	=> $rst->fields['pttid'],
					'VTDKNAME'  	=> $rst->fields['tdkname'],
					'VID_KONSOL'	=> $rst->fields['id_konsol'],
					'VPTSID'    	=> $rst->fields['ptsid'],
					'VBANA' 		=> ($rst->fields['is_del']=='t')? 'AKTIFKAN' : 'NON-AKTIFKAN',
					'VSTATUS'		=> ($rst->fields['is_del']=='t')? 'f' : 't',
					'VCOL'			=> ($rst->fields['is_del']=='t')? 'style="color: #CC0000;"' : '',
					'PERIODE_ID'	=> $periode_id,
					'VHISTORY_EDIT' => $rst->fields['time_tarif'] !='' ? $history_edit : '',
					'VDEPT'    	=> $rst->fields['department'],
				));
				$tpl1->parseConcatDynamic('subpoly');
				$rst->moveNext();
				$no++;
			}
		}
		$tpl->parseConcatDynamic('poly');
		$tpl2->emptyparsedpage();
		$rsd->moveNext();			
	}
	$this->tpl=$tpl;
  }/*}}}*/
	
  function sub_treatment_dept($base)/*{{{*/
  {
    //$base->db->debug = true;
    
        $tpl      = $base->_get_tpl('treatment_dept.html');
    
    $tpl->defineDynamicBlock('row');
    
    $ptiid    = $this->get_var('ptiid');
    
    $tdkname  = $base->dbgetone("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$ptiid);
    
    $tpl->assign(array(
      'TITLE'     => $base->getLang('Edit Departemen Tindakan'),
      'Simpan'    => $base->getLang('Simpan'),
      'Batal'       => $base->getLang('Batal'),
      
      'TDKNAME'   => $tdkname,
      'PTIID'     => $ptiid,
    ));
    
    $sql = "SELECT a.*, b.*, c.ptlsid
        FROM department a
           JOIN poly_tdk_sub b ON a.did = b.did
           LEFT JOIN poly_tdk_list_sub c ON b.ptsid = c.ptsid AND c.ptiid = ".$ptiid."
        WHERE a.is_del IS NOT TRUE
        ORDER BY a.did, b.subname";
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan=2>No Data</td></tr>');
    
    while(!$rs->EOF)
    {     
      if($olddept != $rs->fields['name_short'])
        $dept = '<tr><td class="bg-color-blue"><strong>'.$rs->fields['name_short'].'</strong></td></tr>';
      else
        $dept = '';
      
      $tpl->assignDynamic('row',array(
        'DEPARTMENT'  => $dept,
        'VPTSID'    => $rs->fields['ptsid'],
        'VPTSIDCHECKED' => ($rs->fields['ptlsid']!='') ? 'checked = "checked"' : '',
        'VCHECKEDCLASS' => ($rs->fields['ptlsid']!='') ? 'red' : '',
        'SUBNAME'   => $rs->fields['subname'],
      ));
      $tpl->parseConcatDynamic('row');
      
      $olddept = $rs->fields['name_short'];
      
      $rs->movenext();
    }
    
        $this->tpl = $tpl;   
  }/*}}}*/
  
  function sub_treatment_dept_act ($base)/*{{{*/
  {
    //$base->db->debug = true;
    
    $ptiid    = $this->get_var('ptiid');
    $ptsid    = $this->get_var('ptsid');
    
    $allnewptsid = implode(",", $ptsid);
    
    /*echo '<pre>';
    print_r($ptsid);
    echo '<br> allptsid : '.$allptsid;
    echo '</pre>';*/
    
    $base->db->beginTrans();
    
    $ok = true;
    
    foreach($ptsid as $no => $newptsid)
    {
      // cek sudah ada atau belum
      $cek = $base->dbgetone("SELECT ptlsid FROM poly_tdk_list_sub WHERE ptiid = ".$ptiid." AND ptsid = ".$newptsid);
      
      // kalau belum ada buat baru
      if($cek=='')
      {
        $rec['ptiid']     = $ptiid;
        $rec['ptsid']   = $newptsid;
        $rec['create_id'] = $_SESSION['userdata']->pid;
        $rec['modify_id']   = $_SESSION['userdata']->pid;
        
        $sql = "SELECT * FROM poly_tdk_list_sub WHERE 1=2";
        $rs  = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSql($rs, $rec);
        $ok = $base->dbquery($sqli);
      }
    }
    
    // hapus sisa diluar yg baru dipilih
    if($allnewptsid!='')
    {
      $ok = $base->dbquery("DELETE FROM poly_tdk_list_sub WHERE ptiid = ".$ptiid." AND ptsid NOT IN (".$allnewptsid.")");
    }
    // kalau tidak ada yg dipilih berarti hapus semua
    else
    {
      $ok = $base->dbquery("DELETE FROM poly_tdk_list_sub WHERE ptiid = ".$ptiid);
    }
    
    /*-----------------DEBUG-----------------*/
    if($base->db->debug == true)
    {
      $base->db->rollBackTrans();
      die('DEBUG - ptiid : '.$ptiid);
    }
    /*-----------------DEBUG-----------------*/
    
    if($ok)
    {
      $base->db->CommitTrans();
      die("<script language=\"JavaScript\">
          window.opener.location.reload();
          window.close();
        </script>");
    }
    else
      die('ERROR - ptiid : '.$ptiid);
  }/*}}}*/
  
  function sub_edit_status_tdk($base)/*{{{*/
  {
	//$base->db->debug=true;
	$ptiid	= $this->get_var("ptiid"); 
	$status = $this->get_var("status");
	$did	= $this->get_var("did");
	$fgid	= $this->get_var("fgid");
	$ttid	= $this->get_var("ttid");
	$key	= $this->get_var("key");
	
	$base->db->beginTrans;
	$date = date("d-m-Y  H:i:s");
	$loginid = $_SESSION['userdata']->pid;
	
	var_dump($status);
	$rec["is_del"] = $status;
	$rec["modify_time"] = $date;
	$rec["modify_id"]   = $loginid;
    
	$sql = "SELECT * FROM poly_tdk_list WHERE ptiid=".$ptiid;
    $rs = $base->dbquery($sql);
	$sql_add = $base->db->getUpdateSQL($rs, $rec);	   
    $ok = $base ->dbQuery($sql_add);         
    
	if($base->db->debug==true){
		$base->db->rollBackTrans();
		die('DEBUG');
	}
	
	$url = "?mod=poly_tindakan&did=$did&fgid=$fgid&ttid=$ttid&key=$key&".MYSID;
	if($ok)
    {
		$base->db->commitTrans();
		echo "<script>alert('Proses pengaktifan / nonaktifan berhasil');";
		echo "window.location.replace('$url');";
		echo "</script>";
	}
	else
	{
		$base->db->rollBackTrans();
		echo "<script>alert('Proses pengaktifan / nonaktifan gagal');";
		echo "window.location.replace('$url')";
		echo "</script>";
	}
  }/*}}}*/
  
	
	function sub_inpatient_tarif($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('inpatient_tarif.html');						
    	$tpl->defineDynamicBlock('hot_class');       
							
		// $base->db->debug = true;
		$pttid=$this->get_var('pttid');
		$fgid=$this->get_var('fgid');
		$ttid = $this->get_var('ttid');
		$ptiid = $this->get_var('ptiid');
		$ptsid = $this->get_var('ptsid');
		$tdkname = $this->get_var('tdkname');
    	$from = $this->get_var('from');
		$mode = $this->get_var('mode');
		
        if($from=='crm')
		{
			$tpl->assign(array(
			'VCRM'		=> "none",
			));
		}
				
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
		$periode_id = $this->get_var('periode_id',$curr_periode_id);	
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');		
		
		$tpl->Assign(array(
			'Periode' => $base->getLang('Periode'),
			'CMBPERIODE' => $cmb_periode,
			'PERIODE_ID' => $periode_id,
		));

		$use_skb=$base->db->getOne("select coalesce(use_skb,'f') as skb from firm_group where fgid=".$fgid);
		
		if ($from == 'crm')
    {
      $disp_crm = 'none;';

      $tpl->assign(array(
       'VCRM'  => "none",
      ));
    }

    $sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs2  = $base->dbQuery($sql2);
		$cbfgid =  $rs2->getMenu2('fgid',$fgid,false,false,0, 'id="fgid" class="textbox"');
        
    $sql3 = "SELECT ttname,ttid FROM tariff_type ORDER BY ttname";
		$rs3  = $base->dbQuery($sql3);
		$cbttid =  $rs3->getMenu2('ttid',$ttid,false,false,0, ' id="ttid" class="textbox"');		
    //tambahan dedy    		
    $sql4 = "SELECT tdkname from poly_tdk_list where ptiid=$ptiid";
        $rs4 = $base->dbquery($sql4);
 
		$i=0;
		$tpl->assign(array(
			'TITLE'		=>$base->getLang('Tarif Tindakan'),
			'NAMA_CLASS'  	=>$base->getLang('Nama kelas'),
			'HARGA'  	=>$base->getLang('Total'),
			'SKB'  	=>$base->getLang('SKB'),
			'IURBAYAR'  	=>$base->getLang('Iurbayar'),
			'DOKTER'       	=>$base->getLang('Tarif Dokter'),
			'RS'       	=>$base->getLang('Tarif RS'),
			'JP'       	=>$base->getLang('JP'),
						//'TDK'       	=>$base->getLang('Tarif Tindakan'),
			'OTHER'       	=>$base->getLang('Tarif Lain'),
			'TOTAL'       	=>$base->getLang('Total'),
			'VLTPID'	=> $ltpid,
			'VACTION'	=> $action,
      'VHEMO' => ($this->get_var('from') == 'hemo') ? '' : 'none',
			'TDK_NAME'	=>$base->getLang('Nama Tindakan'),
			//edit by dedy
						'VTDK_NAME'	=>$rs4->fields['tdkname'],//$this->get_var('tdkname'),
			'Tarif Askes'	=>$base->getLang('Tarif Askes'),
			'Tutup'		=>$base->getLang('tutup'),		
            'AddEdit'=>$base->getLang('Add/Edit'),
            'FIRMGRUP'	=>$base->getLang('Tarif Group Perusahaan'),//Tipe Perusahaan'),
            'CBFGID' => $cbfgid,
            'TRFGRUP'	=>$base->getLang('Tarif Dokter'),//Tipe Tarif'),
            'CBTTID' => $cbttid,
            'PARAMACT' => "mod=inpatient_tarif&cmd=inpatient_tarif_act&".MYSID,
            'PARAM' => str_replace("&mode=edit", "", $_SERVER["QUERY_STRING"])."&mode=edit",
            'PARAMP'=> str_replace("&periode_id={$periode_id}", "", $_SERVER["QUERY_STRING"]),
            'PARAMF'=> str_replace("&fgid={$fgid}", "", $_SERVER["QUERY_STRING"]),
            'PARAMT'=> str_replace("&ttid={$ttid}", "", $_SERVER["QUERY_STRING"]),
		));
        
        
		if ($mode=="edit")
    { 
        $batal = $base->getLang('Batal');
        $tpl->assign("SUBMIT", "<input class=\"btn btn-primary\" type=\"submit\" name=\"submit\" value=\"submit\" />");
        $tpl->assign("BATAL", "<input class=\"btn btn-default\" type=\"button\" name=\"batal\" id=\"batal\" value=\"{$batal}\" />");
    }
    else
    {
        $tpl->assign("SUBMIT", "<input class=\"btn btn-primary\" type=\"button\" name=\"submitBtn3\" id=\"addedit\" value=\"Add / Edit\" style=\"display: ".$disp_crm."\" />");
        $tpl->assign("BATAL", "<input class=\"btn btn-default\" type=\"button\" name=\"cancel\" value=\"Tutup Window\" onClick=\"window.close();\" />");
    }
		
		$sql = "SELECT 	a.cost_dr,a.sales_rs,
						a.cost_jp,a.sales_bahp, a.cost_other,
						a.tarif_tdk, a.skb, (a.tarif_tdk - a.skb) as iurbayar, a.kso,
						a.pttid, b.class_name,
						b.hcid,a.cost_dr_hemo2,a.cost_dr_hemo3, a.unit_cost
			FROM hotel_class b 
				LEFT JOIN poly_tdk_tarif a 
						ON (a.hcid=b.hcid AND a.fgid={$fgid} 
								AND a.ttid={$ttid} AND a.ptiid={$ptiid}) AND periode_id = ".$periode_id."
			WHERE b.is_delete IS NOT TRUE 
			ORDER BY b.urutan,b.class_name
		";
		#if($_SESSION['userdata']->pid == 2) echo $sql;
		$rs2 = $base->dbQuery($sql);
					
					$width = "width: 90px";
		$i = 0;
											
		while(!$rs2->EOF)
		{
		 	
		 	$salesrs_net =  $rs2->fields['sales_rs'] - $rs2->fields['cost_jp'] - $rs2->fields['sales_bahp'] - $rs2->fields['cost_other'];
		 
			$costdr =  $rs2->fields['cost_dr'] ? $this->format_money2($base, $rs2->fields['cost_dr']) : "0";
			$costdr_hemo2 =  $rs2->fields['cost_dr_hemo2'] ? $this->format_money2($base, $rs2->fields['cost_dr_hemo2']) : "0";
			$costdr_hemo3 =  $rs2->fields['cost_dr_hemo3'] ? $this->format_money2($base, $rs2->fields['cost_dr_hemo3']) : "0";
			$costjp =  $rs2->fields['cost_jp'] ? $this->format_money2($base, $rs2->fields['cost_jp']) : "0";
			$sales_bahp =  $rs2->fields['sales_bahp'] ? $this->format_money2($base, $rs2->fields['sales_bahp']) : "0";
			$costoth =  $rs2->fields['cost_other'] ? $this->format_money2($base, $rs2->fields['cost_other']) : "0";
			$salesrs =  $salesrs_net ? $this->format_money2($base, $salesrs_net) : "0";    
			
			$total 		= $this->format_money($base,$rs2->fields['tarif_tdk']);     
			$skb 		=  $rs2->fields['skb'] ? $this->format_money2($base, $rs2->fields['skb']) : "0";                    
			$iurbayar 	=  $rs2->fields['iurbayar'] ? $this->format_money2($base, $rs2->fields['iurbayar']) : "0";         
			$kso 		=  $rs2->fields['kso'] ? $this->format_money2($base, $rs2->fields['kso']) : "0";               
			$unit_cost  =  $rs2->fields['unit_cost'] ? $this->format_money2($base, $rs2->fields['unit_cost']) : "0";
			
			$pttid = $rs2->fields['pttid'];
			$hcid = $rs2->fields['hcid'];
			
			$i++;
			
			if ($mode=="edit")
			{                                              
				$periode_id_text = "<input type=\"hidden\" name=\"periode_id[]\" value=\"{$periode_id}\" /> ";
				$hcid_text = "<input type=\"hidden\" name=\"hcid[]\" value=\"{$hcid}\" /> ";
				$pttid_text = "<input type=\"hidden\" name=\"pttid[]\" value=\"{$pttid}\" /> ";      
				$fgid_text = "<input type=\"hidden\" name=\"fgid[]\" value=\"{$fgid}\" /> ";
				$ttid_text = "<input type=\"hidden\" name=\"ttid[]\" value=\"{$ttid}\" /> ";
				$ptiid_text = "<input type=\"hidden\" name=\"ptiid[]\" value=\"{$ptiid}\" /> ";
				
				$costdr =  $rs2->fields['cost_dr'];
				$costdr_hemo2 =  $rs2->fields['cost_dr_hemo2'];
				$costdr_hemo3 =  $rs2->fields['cost_dr_hemo3'];
				$costjp =  $rs2->fields['cost_jp'];
				$sales_bahp =  $rs2->fields['sales_bahp'];
				$costoth =  $rs2->fields['cost_other'];
				$salesrs = $salesrs_net;
				
				$total =$rs2->fields['tarif_tdk'];     
				$skb =  $rs2->fields['skb'];                  
				$iurbayar =  $rs2->fields['iurbayar'];
				$kso =  $rs2->fields['kso'];          
				$unit_cost =  $rs2->fields['unit_cost'];          
			
				$costdr = "<input style=\"{$width}\" type=\"text\" name=\"cost_dr[]\" id=\"cost_dr".$i."\" value=\"".$costdr."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$costdr_hemo2 = "<input style=\"{$width}\" type=\"text\" name=\"cost_dr_hemo2[]\" id=\"cost_dr_hemo2".$i."\" value=\"".$costdr_hemo2."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$costdr_hemo3 = "<input style=\"{$width}\" type=\"text\" name=\"cost_dr_hemo3[]\" id=\"cost_dr_hemo3".$i."\" value=\"".$costdr_hemo3."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$costjp = "<input style=\"{$width}\" type=\"text\" name=\"cost_jp[]\" id=\"cost_jp".$i."\" value=\"".$costjp."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$sales_bahp = "<input style=\"{$width}\" type=\"text\" name=\"sales_bahp[]\" id=\"sales_bahp".$i."\" value=\"".$sales_bahp."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$costoth = "<input style=\"{$width}\" type=\"text\" name=\"cost_other[]\" id=\"cost_other".$i."\" value=\"".$costoth."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$salesrs = "<input style=\"{$width}\" type=\"text\" name=\"sales_rs[]\" id=\"sales_rs".$i."\" value=\"".$salesrs."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\"  /> ";
				
				$total = "<input style=\"{$width}\" type=\"text\" name=\"total[]\" id=\"total".$i."\" value=\"".$total."\" readonly=\"readonly\" /> ";
				$skb = "<input style=\"{$width}\" type=\"text\" name=\"skb[]\" id=\"skb".$i."\" value=\"".$skb."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$iurbayar="<input style=\"{$width}\" type=\"text\" name=\"iurbayar[]\" id=\"iurbayar".$i."\" value=\"".$iurbayar."\" readonly=\"readonly\" /> ";
				$kso = "<input style=\"{$width}\" type=\"text\" name=\"kso[]\" id=\"kso".$i."\" value=\"".$kso."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
				$unit_cost = "<input style=\"{$width}\" type=\"text\" name=\"unit_cost[]\" id=\"unit_cost".$i."\" value=\"".$unit_cost."\" onkeypress=\"return cek_angka(event);\" /> ";
			}
					 
			$tpl->assignDynamic('hot_class',array(
				'VNAMA_CLASS' 	=>$rs2->fields['class_name'],
				'VLTPID' 	=>$ltpid,
				'VDOKTER' =>$costdr.$periode_id_text.$hcid_text.$pttid_text.$fgid_text,					
				'VDOKTER_HEMO2' =>($costdr_hemo2) ? $costdr_hemo2 : 0,         
				'VDOKTER_HEMO3' =>($costdr_hemo3) ? $costdr_hemo3 : 0,         
				'VJP'			=>$costjp,				
				'VBAHP'			=>$sales_bahp,
				'VRS'			=>$salesrs.$ttid_text.$ptiid_text,
				'VOTHER'	=>$costoth,
				'VSKB'		=>$skb,
				'VIURBAYAR'	=>$iurbayar,
				'VTOTAL'	=> $total,
				'KSO'		=>$kso,
				'UNIT_COST' => $unit_cost,
			));
			$tpl->ParseConcatDynamic('hot_class');
			$rs2->moveNext();
		}
				
		$this->tpl=$tpl;
	}/*}}}*/
    
    function sub_inpatient_tarif_act($base)/*{{{*/
  {
    //die ("asd");
		//$base->db->debug = true;
      $pttid = $this->get_var("pttid");
      $ttid = $this->get_var("ttid");
      $periode_id = $this->get_var("periode_id"); 
      $hcid = $this->get_var("hcid"); 
      $fgid = $this->get_var("fgid"); 
      $ptiid = $this->get_var("ptiid"); 
      
      $cost_dr = $this->get_var("cost_dr");
      $cost_dr_hemo2 = $this->get_var("cost_dr_hemo2");
      $cost_dr_hemo3 = $this->get_var("cost_dr_hemo3");
      $cost_jp = $this->get_var("cost_jp");
      $cost_other = $this->get_var("cost_other");
      $sales_rs = $this->get_var("sales_rs");  
      $sales_bahp = $this->get_var("sales_bahp");  
      $skb = $this->get_var("skb");  
      $kso = $this->get_var("kso");  
	  $unit_cost = $this->get_var("unit_cost");  
			
      $base->db->beginTrans();
      
      $date = date("d-m-Y  H:i:s");
      $loginid = $_SESSION['userdata']->pid;
      
      $ok = true;      
      for ($i=0; $i<(count($pttid)); $i++)
      { 
        if (!$ok) break;
        $rec["cost_dr"] = intval($cost_dr[$i]);
        $rec["cost_dr_hemo2"] = intval($cost_dr_hemo2[$i]);
        $rec["cost_dr_hemo3"] = intval($cost_dr_hemo3[$i]);
        $rec["cost_jp"] = intval($cost_jp[$i]);
        $rec["cost_other"] = intval($cost_other[$i]);
        $rec["sales_bahp"] = intval($sales_bahp[$i]);
		
        //$rec["sales_rs"] = intval($sales_rs[$i]);
		$rec["sales_rs"] = intval($sales_rs[$i]) + $rec["cost_jp"] + $rec["cost_other"] + $rec["sales_bahp"];
        $rec["tarif_tdk"] = $rec["cost_dr"] + $rec["cost_dr_hemo2"] + $rec["cost_dr_hemo3"] + $rec["sales_rs"];
				
        $rec["skb"] = intval($skb[$i]);
        $rec["kso"] = intval($kso[$i]);
		$rec["unit_cost"] = intval($unit_cost[$i]);
        
        if ($pttid[$i])
        {
            $rec["modify_time"] = $date;
            $rec["modify_id"] = $loginid;
            
            $sql = "SELECT * FROM poly_tdk_tarif WHERE pttid=".$pttid[$i];
            $rs = $base->dbquery($sql);
						$sql_add = $base->db->getUpdateSQL($rs, $rec);	   
            $ok = $base ->dbQuery($sql_add);         
        }
        else
        {						
						$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id[$i]);
						$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id[$i]);
						
						$rec["periode_id"] 		= $periode_id[$i];
						$rec["periode_start"] 	= $periode_start;
						$rec["is_active"] 		= $is_active;
						$rec["hcid"] = $hcid[$i];
						$rec["fgid"] = $fgid[$i];
						$rec["ttid"] = $ttid[$i];
						$rec["ptiid"] = $ptiid[$i];
						
						$rec["modify_time"] = $rec["create_time"] = $date;
						$rec["modify_id"] = $rec["create_id"]  = $loginid;
						
						$sql = "SELECT * FROM poly_tdk_tarif WHERE 1=2";
						$rs = $base->dbquery($sql);
						$sql_add = $base->db->getInsertSQL($rs, $rec);	   
						$ok = $base ->dbQuery($sql_add);
        }
        
        $rec = "";unset($rec);
      }
      				
      $url = $_SERVER["HTTP_REFERER"];
      $url = str_replace("&mode=edit", "", $url);
      
	  if($base->db->debug == true)
	  {
		$base->db->rollBackTrans();				
		die('DEBUG');
	  }
	  
      if($ok)
      {
        $base->db->commitTrans();
        echo "<script>alert('data berhasil disimpan');";
        echo "window.location.replace('$url');";
        echo "</script>";
      }
      else
      {
        $base->db->rollBackTrans();
        echo "<script>alert('data gagal disimpan')";
        echo "window.location.replace('$url')";
        echo "</script>";
      }
  }/*}}}*/
	

	function sub_poly_tindakan_medis($base)/*{{{*/
	{
		//$base->db->debug = true;
		$ptiid=$this->get_var('ptiid',0);
		if ($ptiid)
		{
			$did=$base->dbGetOne("SELECT b.did FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptiid=$ptiid AND a.ptsid=b.ptsid"); 
		}
		else $did = $this->get_var('did');
		$tpl = $base->_get_tpl('list_tindakan_medis.html');
		$tpl -> defineDynamicBlock('row');
		
		$act= $this->get_var('act');
		
		$sql1 = "SELECT name_short,did FROM department WHERE is_sub_dept='t' OR did > 28  ORDER BY name_short";
		$rs1  = $base->dbQuery($sql1);
		$lnd =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
		
		$tpl->assign(array(
							'TITLE'=>$base->getLang('Daftar Tindakan Medis'),
							'ND'=>$base->getLang('Nama Departemen'),
							'LND'=>$lnd,
							'KODE'=>$base->getLang('KODE'),
							'NAMA'=>$base->getLang('Nama Tindakan'),
							'TARIF'=>$base->getLang('Tarif Umum'),
							'TARIF_KHUSUS'=>$base->getLang('Tarif Khusus'),
							'ADD'	=>	$base->getLang('Tambah Tindakan'),
							'Tarif_RJ'=>$base->getLang('tarif rawat jalan'),
							'Umum'=>$base->getLang('umum'),
							'Perusahaan'=>$base->getLang('perusahaan'),
							'Tarif_Ra-In'=>$base->getLang('tarif rawat inap'),
							'DID'=>$did,
							'SID'=>SID
							));
		
		$sql = ($did != '')?"SELECT a.* FROM poly_tdk_sub a WHERE a.did=$did ORDER BY a.ptsid":"SELECT a.* FROM poly_tdk_sub a WHERE a.did=-1 ORDER BY a.ptsid";
		$rs1 = $base->dbquery($sql);
		$kosong = ($did != '')? "<tr bgcolor=\"#f5f5f5\" height=\"20\"><td colspan='5'><center><font color='#6A6A6A'>".$base->getLang('Tidak ada data')." !</font></center></td></tr>": "<tr bgcolor=\"#f5f5f5\" height=\"20\"><td colspan='5'><center><font color='red'>".$base->getLang('Pilih Nama Departemen')." !</font></center></td></tr>";
		if ($rs1->EOF)
		{
			$tpl->assign('KOSONG' , $kosong);
			$tpl->assign('row','');
		}
		$no = 1;
		$max = 0;
		while (!$rs1->EOF):
			$tpl->assign('KOSONG' ,'');			
			$ptsid=$rs1->fields['ptsid'];
			$sql = "SELECT * FROM poly_tdk_list WHERE ptsid=$ptsid ORDER BY ptiid";
			$rs2 = $base->dbquery($sql);

			$tpl->assignDynamic('row',array(
						'PARENT'	=>	'<tr height="2" bgcolor="#000000"><td colspan="5"></td></tr>',
						'BGCOLOR'	=>	'#DEE0E0',
            'BGCOLOR_SPEC' => '#DEE0E0',
						'CHECK'	=>	'<a href=""><img src="images/icon/waiting.gif" onClick="NewWindow(\'?mod=edit_subtindakan&act=polist&did='.$did.'&ptsid='.$ptsid.'&'.SID.'\',\'EditTindakan\',\'490\',\'150\',\'yes\');return false;" alt="Edit '.$base->getLang('Nama Sub Tindakan').'" border=0></a> <a href="?mod=del_subtindakan&act=polist&did='.$did.'&ptsid='.$ptsid.'&'.SID.'"><img src="images/icon/cancel_admission.gif" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Sub+Data Tindakan ini').'?\');" alt="Delete '.$base->getLang('Sub Tindakan').'" border=0></a>',
						'VKODE'	=>	'<strong>&nbsp;'.$no.'<strong>',
						'VNAMA'	=>	'<strong>&nbsp;'.$rs1->fields['subname'].'<strong>',
						'VTARIF'	=>	'',
						'VTARIF_P'	=>	'',
						'VTARIF_KHUSUS'=>''
						));

			$tpl->parseConcatDynamic('row');

			while (!$rs2->EOF):
				$ptiid = $rs2->fields['ptiid'];	
				$kd_tdk = $rs2->fields['tdkcode'];
				$nm_tdk	= $rs2->fields['tdkname'];
				$tarif = $this->format_money($base,$rs2->fields['tdkprice']);	
				$tarif_p = $this->format_money($base,$rs2->fields['tdkprice_p']);	
				$tarif_khusus = '<a href="?mod=poly_harga_khusus&ptiid='.$ptiid.'&'.SID.'" OnClick="NewWindow(this.href,\'harga_poly\',\'550\',\'500\',\'yes\');return false;"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Harga Khusus').'" width="16" height="16" border="0" align="absmiddle"></a>';
				$tpl->assignDynamic('row',array(
						'PARENT'	=>	'',
						'CHECK'	=>	'',
						'BGCOLOR'	=>	'#f5f5f5',
            'BGCOLOR_SPEC' => '#f3f3f8',
						'VKODE'	=>	'&nbsp;'.$kd_tdk,
						'VNAMA'	=>	'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="?mod=edit_list_tindakan&did='.$did.'&ptsid='.$ptsid.'&ptiid='.$ptiid.'&'.SID.'#aedit">'.$nm_tdk.'</a>',
						'VTARIF'	=>	$tarif,
						'VTARIF_P'	=>	$tarif_p,
						'VTARIF_KHUSUS'	=>	$tarif_khusus
						));
				$tpl->parseConcatDynamic('row');
	      $rs2->moveNext();
				$max++;
			endwhile;			
			$no++;			
      $rs1->moveNext();
		endwhile;		
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_edit_list_tindakan($base)/*{{{*/
	{
		#$base->db->debug = true;	
		$tpl = $base->_get_tpl('edit_list_tindakan_poly.html');
		$did = $this->get_var('did');
		$ptiid = $this->get_var('ptiid');
		$sql = "SELECT * FROM department WHERE is_sub_dept='t' AND did='".$this->get_var('did')."'";
		$rs = $base->dbquery($sql);
		$title=''.$base->getLang('EDIT DATA TINDAKAN POLIKLINIK').' '.$rs->fields['name_short'];

		$tarif_khusus = '<a href="?mod=poly_harga_khusus&ptiid='.$ptiid.'&'.MYSID.'" OnClick="NewWindow(this.href,\'poly\',\'550\',\'500\',\'yes\');return false;"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Harga Khusus').'" width="16" height="16" border="0" align="absmiddle"></a>';
		$tarif_khusus_ask = '<a href="?mod=harga_khusus_askes&cmd=poly_harga_khusus_askes&ptiid='.$ptiid.'&'.MYSID.'" OnClick="NewWindow(this.href,\'poly\',\'550\',\'550\',\'yes\');return false;"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Harga Khusus').'" width="16" height="16" border="0" align="absmiddle"></a>';
	
		$tpl->assign(array(
							'NONE' => ($did==45)?'':'none',
							'TITLE'=>$base->getLang($title),
							'KODE'=>$base->getLang('Kode'),
							'KATEGORI'=>$base->getLang('Kategori'),
							'NAMA'=>$base->getLang('Nama Tindakan'),
							'NAMABILL'=>$base->getLang('Nama Tindakan (di Tagihan)'),
							'REQDOC'=>$base->getLang('Membutuhkan Dokter'),
							'Ya'=>$base->getLang('Ya'),
							'Tidak'=>$base->getLang('Tidak'),
							'Pagi'=>$base->getLang('Pagi'),
							'Sore'=>$base->getLang('Sore'),
							'TARIF'=>$base->getLang('Tarif Umum'),
							'TARIF_P'=>$base->getLang('Tarif Perusahaan'),
							'TARIF_ASK'=>$base->getLang('Tarif ASKES'),
							'CURCOA'=>$base->getLang('Kode Transaksi'),
							'RUBAH'=>$base->getLang('Submit'),
							'HAPUS'=>$base->getLang('Hapus'),
							'BATAL'=>$base->getLang('Batal'),
							'Hapus_Data_Tindakan_?'=>$base->getLang('Hapus data tindakan ini?'),
							'DID'	=>	$did,
							'PTIID'=>$ptiid,
							'SID'=>SID,
							'VTARIF_KHUSUS'=>$tarif_khusus,
							'VTARIF_KHUSUS_ASK'=>$tarif_khusus_ask,
              'DSHARE' =>  $base->getLang('Pemb. Dokter')." (%)",
              'HSHARE' => $base->getLang('Sharing Rumah Sakit')." (%)",
	      'DSHARE_P' => $base->getLang('Sahring Dokter Penanggung Jawab')." (%)",
	      'DSHARE_K' => $base->getLang('Sahring Dokter Konsultan')." (%)",
					));
		
		$sql = "SELECT a.subname,a.ptsid FROM poly_tdk_sub a WHERE a.did=$did";
		$rs1 = $base->dbquery($sql);
    
		$ptsid=$rs1->fields['ptsid'];
		$sql = "SELECT * FROM poly_tdk_list WHERE ptiid=$ptiid";
		$rs2 = $base->dbquery($sql);

		$coaid=$rs2->fields['coaid'];
		$gmtid=$rs2->fields['gmtid'];

		$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
		$rs4 = $base->dbquery($sql4);

		$tombol='<input type="button" class="buttons" name="tambah2" value="Tambah Akun Baru" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.MYSID.'\', \'myname\', \'600\', \'400\', \'auto\')">';

		if($did == 45)
		{
		  $doctor_share = 100 - $rs2->fields['hospital_share'];
		}
		else
		{
		  $doctor_share = $rs2->fields['doctor_share'];
		}

		$tpl->assign(array(
							'VKODE'		=>$rs2->fields['tdkcode'],
							'VKATEGORI'	=>$rs1->getMenu2('ptsid',$rs2->fields['ptsid'],false,false,0,'class="textbox"'),
							'VNAMA'		=>$rs2->fields['tdkname'],
							'VNAMABILL'	=>$rs2->fields['billname'],
							'VREQDOC_T'	=>($rs2->fields['is_req_doctor']=='t')?'checked':'',
							'VREQDOC_F'	=>($rs2->fields['is_req_doctor']=='f')?'checked':'',
							'VTARIF'	=>number_format($rs2->fields['tdkprice'],0,',',''),
							'VTARIF_P'	=>number_format($rs2->fields['tdkprice_p'],0,',',''),
							'SCURCOA'	=>$rs4->getMenu2('gmtid'.$max,$gmtid,false,false,0,'class="textbox"'),
							'PLUS'		=>$tombol,
              'VDSHARE' => $doctor_share,
              'VHSHARE' => $rs2->fields['hospital_share'],
							'VDSHARE_M' => $rs2->fields['doctor_share_m'],
              'VHSHARE_M' => $rs2->fields['hospital_share_m'],
	      'VDSHARE_P' => $rs2->fields['doctor_share'],
	      'VDSHARE_P_M' => $rs2->fields['doctor_share_m'],
	      'VDSHARE_K' => $rs2->fields['doctor_share_k'],
	      'VDSHARE_K_M' => $rs2->fields['doctor_share_k_m'],
							));

		$this->tpl=$tpl;
	}/*}}}*/

	function sub_act_edit_list_tindakan($base)/*{{{*/
	{
		#$base->db->debug=true;
		$did 	= $this->get_var('did');
		$gctid 	= $this->get_var('gctid');
		$ptiid 	= $this->get_var('ptiid');
		/*
		$ptsid 	= $this->get_var('ptsid');
		$act	= $this->get_var('act');
		$kode	= $this->get_var('kode');
		$nama	= $this->get_var('nama');
		$tarif	= $this->get_var('tarif');
		$tarif_p= $this->get_var('tarif_p');
		$gmtid	= $this->get_var('gmtid');
		$cmid	= $_SESSION['userdata']->pid;
		$billname = $this->get_var('billname');
		$is_req_doctor = $this->get_var('is_req_doctor');
		*/

		$doctor_share = $this->get_var('doctor_share');
		$doctor_share_m = $this->get_var('doctor_share_m');

		if($did==45)
		{
		  $doctor_share = $this->get_var('doctor_share_p');
		  $doctor_share_m = $this->get_var('doctor_share_p_m');
		}
		
		$rec['ptsid']  = $this->get_var('ptsid');
                $rec['act']    = $this->get_var('act');
                $rec['tdkcode']   = $this->get_var('kode');
                $rec['tdkname']   = $this->get_var('nama');
                $rec['tdkprice']  = $this->get_var('tarif');
                $rec['tdkprice_p']= $this->get_var('tarif_p');
                $rec['gmtid']  = $this->get_var('gmtid');
                $rec['modify_id']   = $_SESSION['userdata']->pid;
		$rec['doctor_share'] = floatval($doctor_share);
		$rec['hospital_share'] = floatval($this->get_var('hospital_share'));
		$rec['doctor_share_m'] = floatval($doctor_share_m);
		$rec['hospital_share_m'] = floatval($this->get_var('hospital_share_m'));
		$rec['doctor_share_k'] = floatval($this->get_var('doctor_share_k'));
		$rec['doctor_share_k_m'] = floatval($this->get_var('doctor_share_k_m'));
                $rec['billname'] = $this->get_var('billname');
                $rec['is_req_doctor'] = $this->get_var('is_req_doctor');
		
		if($act == 'delete') // delete
		{
			$sql = "DELETE FROM poly_tdk_list WHERE ptiid=$ptiid";
			$base->dbquery($sql);

			$sql3 = "SELECT * FROM poly_tdk_list";
			$rs3 = $base->dbquery($sql3);
			$rs3->MoveLast();
			$this->Q['ptiid']=$ptiid;
			
			//return $this->sub_poly_tindakan_list($base);
			die("<script language='javascript'>window.location.replace('?mod=poly_tindakan&did=".$did."&".MYSID."');</script>");
		}

		$sql = "select * from poly_tdk_list where ptiid=$ptiid";
		$rs = $base->dbquery($sql);
		$sqlu = $base->db->getUpdateSql($rs, $rec);
		$ok = $base->dbquery($sqlu);
		/*
		$sql = "UPDATE poly_tdk_list 
				SET tdkcode='{$kode}',tdkname='{$nama}',tdkprice='{$tarif}',tdkprice_p='{$tarif_p}',
      				gmtid='{$gmtid}',modify_id=$cmid,modify_time='".date("Y-m-d H:i:s")."',
      				doctor_share='".floatval($this->get_var('doctor_share'))."',
      				hospital_share='".floatval($this->get_var('hospital_share'))."',
					doctor_share_m='".floatval($this->get_var('doctor_share_m'))."',
      				hospital_share_m='".floatval($this->get_var('hospital_share_m'))."',
					ptsid=$ptsid,
					billname='{$billname}',is_req_doctor='{$is_req_doctor}'	
				WHERE ptiid=$ptiid";
		$rs = $base->dbquery($sql);
		*/
		
		$this->sub_poly_tindakan_list($base);
	}/*}}}*/

	function sub_edit_subtindakan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('edit_subtindakan.html');
		$did = $this->get_var('did');
		$ptsid = $this->get_var('ptsid');
		$sql = "SELECT a.name_short,b.ptsid,b.subname FROM department a,poly_tdk_sub b WHERE (a.did=$did AND a.did=b.did) AND b.ptsid=$ptsid";
		$rs = $base->dbquery($sql);
		$title='Edit '.$base->getLang('Nama SubTindakan Poliklinik').' '.$rs->fields['name_short'];
		//assign static
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang($title),
					'KODE_TDK'	=>	$base->getLang('Kode'),
					'NM_TDK'	=>	$base->getLang('Nama Tindakan'),
					'BACK'	=>	$base->getLang('Kembali'),
					'Batal'	=>$base->getLang('Batal'),
					'Nama_Sub_Tindakan'=>$base->getLang('Nama Sub Tindakan'),
					'DID'	=>	$did,
					'NMSUB'	=>	$rs->fields['subname'],
					'PTSID'	=>	$rs->fields['ptsid']
					));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_edit_subtindakan($base)/*{{{*/
	{
        /**
         * @author Firman Wandayandi <firman@php.net>, 2004/11/25 12:01:33
         * Debug Purpose,
         */
        #$base->kcfg['soft_error'] = true;
        #$base->db->debug = true;

		$did = $this->get_var('did');
		$ptsid = $this->get_var('ptsid');
		$subname = $this->get_var('nmsub');
		$act = $this->get_var('act');
		//sql update
		$sql = "UPDATE poly_tdk_sub SET subname='{$subname}' WHERE ptsid=$ptsid";
		$rs = $base->dbquery($sql);
		if($act=='polist')
		{
			die("<script language='javascript'>window.opener.location.replace('?mod=poly_tindakan&did=$did&".SID."');window.close();</script>");
		}
		else
		{
			die("<script language='javascript'>window.opener.location.replace('?mod=poly_dftr_tdk&did=$did&".SID."');window.close();</script>");
		}
	}/*}}}*/

	function sub_del_subtindakan($base)/*{{{*/
	{
		$act=$this->get_var('act');
		$ptsid = $this->get_var('ptsid');
		//sql del
		$sql = "DELETE FROM poly_tdk_sub WHERE ptsid=$ptsid";
		$rs = $base->dbquery($sql);
		if($act=='polist')
		{
			$this->sub_poly_tindakan_list($base);
		}
		else
		{
			$this->sub_daftar_tindakan($base);
		}
	}/*}}}*/
	
	function sub_poly_edit_dokter($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('poly_edit_dokter.html');
		$dsid = $this->get_var('dsid');
		$y = $this->get_var('y');
		$m = $this->get_var('m');
		$d = $this->get_var('d');
		$ch = substr($this->get_var('ch'),1);		
		
		$sql = "SELECT * FROM doctor_schedule WHERE dsid=".$dsid;
		$rs  = $base->dbQuery($sql);
		
		$sql = "SELECT nama,pid FROM list_dokter";
		$rs_d  = $base->dbQuery($sql);
		$cb_doc = $rs_d->getMenu2('new_doc_id',$rs->fields['pid'],false,false,0,'class="textbox"');
		
		$tpl->assign(array(
			'DSID'				=> $dsid,
			'OLD_DOCTOR_NAME'	=> $this->_get_doctor_name($base,$rs->fields['pid']),
			'NEW_DOCTOR'		=> $cb_doc,
			'Y-M-D'				=> $y."-".$m."-".$d,
			'ch'				=> $ch,
			'Dokter Sebelumnya'	=>$base->getLang('Dokter Sebelumnya'),
			'Dokter Pengganti'	=>$base->getLang('Dokter Pengganti'),
			'Tutup'				=>$base->getLang('tutup'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
  function sub_poly_edit_dokter_act($base)/*{{{*/
	{
		$dsid = $this->get_var('dsid');
		$ymd = $this->get_var('ymd');
		$new_doc_id = $this->get_var('new_doc_id');
		$ch = $this->get_var('ch');
		
		#$base->db->debug = true;
		#$base->kcfg['soft_error'] = true;
		#$base->db->beginTrans();
		$sql = "SELECT pid FROM doctor_schedule WHERE dsid=".$dsid;
		$old_doc_id = $base->dbGetOne($sql);
		
		$arr_ch = explode(':', $ch);
		foreach($arr_ch as $k => $v)
		{
			$sqlu[] = "UPDATE regpatient SET old_doctor_id=".$old_doc_id.", doctor_id=".$new_doc_id." WHERE dsid=".$dsid." AND DATE(reg_date)='".$ymd."' AND regpid=".$v;
		}
		
		foreach($sqlu as $kk => $vv)
		{
			$ok   = $base->dbQuery($vv);
			if(!$ok) 
				$msg = "Update ".$base->getLang('Gagal')."";
			else 
				$msg = "Update ".$base->getLang('Sukses')."";
		}
		#die();
		die("<script language='javascript'>window.alert('".$msg."');window.opener.location.reload();window.close();</script>");
  }/*}}}*/

  //UPLOAD / DOWNLOAD TARIF
  //LAST MODIFIED ICEP 210912
  //LAST MODIFIED ICEP 131013
  
	function sub_setup_tarif($base)/*{{{*/
        {
                loadclass('Bs_CsvUtil');
                $tpl = $base->_get_tpl('setup_tarif_poly.html');
                $mode = $this->get_var('mode');

                $ttid = $this->get_var('ttid',0);
                $fgid = $this->get_var('fgid',0);
                $did = intval($this->get_var('did'));

                if ($mode=='download')
                {
					$periode_id = $this->get_var('periode_id');

					$csv = new Bs_CsvUtil;
					$deptname = $base->dbGetOne("SELECT name_short FROM poly_list WHERE did=".intval($did));
					$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
					$ttname = $base->dbGetOne("SELECT ttname FROM tariff_type WHERE ttid=".intval($ttid));

					header('content-type: application/vnd.ms-excel');
					header('Content-Disposition: attachment; filename="Tariff_'.$deptname.'_'.$fgname.'_'.$ttname.'.csv"');

					$separator = "\t";

					// ================= HEADER AWAL =================
					$hdr = array("TTID","TARIFF TYPE","FGID","FIRM GROUP","DID","POLYNAME");
					echo $csv->arrayToCsvString($hdr,$separator)."\r\n";

					$hdr = array($ttid,$ttname,$fgid,$fgname,$did,"","",$deptname);
					echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";


					// ================= HEADER KELAS =================

					$hdr  = array(
						"ID#",
						"ID KONSOL",
						"CODE",
						"NAME",
						"BUTUH DOKTER (t/f)",
						"PTSID LIST"
					);

					$hdr2 = array("","","","","","");

					// ambil class
					$sql = "SELECT hcid,class_name
							FROM hotel_class
							WHERE is_delete IS NOT TRUE
							ORDER BY urutan, class_name";

					$rs = $base->dbquery($sql);

					while (!$rs->EOF)
					{
						$class_name = $rs->fields['class_name'].':'.$rs->fields['hcid'];

						// ===== SUB HEADER =====
						$subHeader = array();

						//$subHeader[] = 'DR';
						$subHeader[] = str_pad('DR', 25, " ");

						if($did == 81){
							$subHeader[] = 'DR HEMO 2';
							$subHeader[] = 'DR HEMO 3';
						}

						$subHeader[] = 'RS';
						$subHeader[] = 'JP';
						$subHeader[] = 'BAHP';
						$subHeader[] = 'OTHER';
						$subHeader[] = 'TOTAL';
						$subHeader[] = 'KSO';
						$subHeader[] = 'UNIT COST';

						// ===== HEADER ATAS (SUITE:2 tepat di atas DR) =====
						$hdr[] = $class_name;
						//$hdr[] = str_pad($class_name, 20, " ");

						// isi kosong sesuai jumlah sub header
						for($i=1; $i<count($subHeader); $i++){
							$hdr[] = '';
						}

						// HEADER BAWAH
						foreach($subHeader as $sh){
							$hdr2[] = $sh;
						}

						$rs->moveNext();
					}

					// OUTPUT HEADER
					echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
					echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";

					// ================= DATA =================

					$sql = "SELECT b.ptiid,b.tdkcode,b.tdkname,b.is_req_doctor,b.id_konsol
							FROM poly_tdk_list b
							INNER JOIN poly_tdk_list_sub bb ON (b.ptiid=bb.ptiid)
							INNER JOIN poly_tdk_sub d ON (bb.ptsid=d.ptsid)
							WHERE d.did=$did AND b.is_del<>'t'
							ORDER BY b.tdkname";

					$rs = $base->dbQuery($sql);

					while (!$rs->EOF)
					{
						$ptsid_list = $base->dbgetone("SELECT array(SELECT ptsid FROM poly_tdk_list_sub WHERE ptiid = ".$rs->fields['ptiid'].")");
						$ptsid_list = str_replace("{","",$ptsid_list);
						$ptsid_list = str_replace("}","",$ptsid_list);
						$ptsid_list = str_replace(",","&",$ptsid_list);

						$arr = array(
							' '.$rs->fields['ptiid'],
							$rs->fields['id_konsol'],
							$rs->fields['tdkcode'],
							str_replace(",","",str_replace("/"," atau ",str_replace("'","",$rs->fields['tdkname']))),
							$rs->fields['is_req_doctor'],
							$ptsid_list
						);

						// detail harga per class
						$sql = "SELECT tarif_tdk,cost_dr,cost_dr_hemo2,cost_dr_hemo3,
									cost_jp,sales_bahp,cost_other,sales_rs,b.kso, b.unit_cost
								FROM hotel_class a
								LEFT JOIN poly_tdk_tarif b
								ON (a.hcid=b.hcid
									AND ptiid={$rs->fields['ptiid']}
									AND fgid={$fgid}
									AND ttid={$ttid}
									AND periode_id={$periode_id})
								ORDER BY a.urutan, a.class_name";

						$rs2 = $base->dbquery($sql);

						while (!$rs2->EOF)
						{
							$sales_rs = $rs2->fields['sales_rs']
										- $rs2->fields['cost_jp']
										- $rs2->fields['sales_bahp']
										- $rs2->fields['cost_other'];

							$arr[] = floatval($rs2->fields['cost_dr']);

							if($did == 81){
								$arr[] = floatval($rs2->fields['cost_dr_hemo2']);
								$arr[] = floatval($rs2->fields['cost_dr_hemo3']);
							}

							$arr[] = floatval($sales_rs);
							$arr[] = floatval($rs2->fields['cost_jp']);
							$arr[] = floatval($rs2->fields['sales_bahp']);
							$arr[] = floatval($rs2->fields['cost_other']);
							$arr[] = floatval($rs2->fields['tarif_tdk']);
							$arr[] = floatval($rs2->fields['kso']);
							$arr[] = floatval($rs2->fields['unit_cost']);

							$rs2->moveNext();
						}

						echo $csv->arrayToCsvString($arr,$separator)."\r\n";
						$rs->moveNext();
					}

					exit;
                }
				elseif ($mode == 'upload')
                {
                        //$base->db->debug = true;

                        $periode_id = $this->get_var('periode_id_upload');
                        $periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
                        $is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);

                        $bs = new Bs_CsvUtil;
                        $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
                        $fp = @fopen($files[0]['tmp_name'],'r');
                        if(!$fp){
                                return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
                        }
                        $alldata = array();

                        $base->db->BeginTrans();
                        $sep   = "\t";//default, tp bisa disesuaikan, lihat code dibawah
                        $i         = 0;
                        $kelas = array();
                        $ok    = true;
                        $loggingerror = "";
                        while(!feof($fp))
                        {
                                $str = rtrim(fgets($fp,16384));
                                $csv = $bs->csvArrayToArray(array($str),$sep);
                                if($i == 0) //check for separator first and other rewuirement
                                {
                                        if(count($csv[0]) < 6)//separatornya salah
                                        {
                                                $old_csv = $csv;
                                                $sep = ';';
                                                $csv = $bs->csvArrayToArray(array($str),$sep);
                                                //check again
                                                if(count($csv[0]) < 6)
                                                {
                                                        $old_csv = $csv;
                                                        $sep = ',';
                                                        $csv = $bs->csvArrayToArray(array($str),$sep);
                                                        //check again
                                                        if(count($csv[0]) < 6){
                                                                return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
                                                        }
                                                }
                                        }
                                        //valid?
                                        if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
                                        if (strtoupper(rtrim($csv[0][2]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
                                        $i++;continue;//skip header
                                }
                                elseif ($i==1) //header content
                                {
                                        $ttid   = $csv[0][0];
                                        $fgid   = $csv[0][2];
                                        $did    = $csv[0][4];
                                        $i++;continue;//skip header
                                }
                                elseif ($i==2)//blank
                                {
                                        $i++;continue;//skip header
                                }

				elseif ($i==3)//detail header
                                {
                                        //cari ID hcid
          				if($did == 81){
				            for ($n=6;;$n+=10)
				            {
				             	if ($csv[0][$n]=='') break;
              					$_kelas = explode(':',$csv[0][$n]);
              					$kelas[$n] = $_kelas[1];
            				    }
          				}else{
                                        	for ($n=6;;$n+=8)
                                        	{
                                                	if ($csv[0][$n]=='') break;
                                                	$_kelas = explode(':',$csv[0][$n]);
							$kelas[$n] = $_kelas[1];
							//if($this->S['userdata']->pid == 1) echo 'kelas ' . $kelas[$n];
                                        	}
          				}
                                        $i++;continue;//skip header
                                }
                                elseif ($i==4)//detail header2
                                {
                                        $i++;continue;//skip header
                                }

                                //cek ID di csv
                                if(($csv[0][0]=='')&&($csv[0][3]!=''))
                                {

          $cek_nama = $base->dbGetOne("SELECT count(ptiid) FROM poly_tdk_list WHERE lower(tdkname) = lower('".$csv[0][3]."')");
          if ($cek_nama>0 ) {
            $loggingerror = "Nama tindakan > ".$csv[0][3]. "Sudah ada pada sistem ";
            return $this->rollback_and_error_page($base,"UPDATE ERROR : ".$loggingerror);
          }else{
            // tindakan
            $sqltdk = "INSERT INTO poly_tdk_list (tdkcode,tdkname,is_req_doctor,id_konsol) VALUES ('".$csv[0][2]."','".$csv[0][3]."','".$csv[0][4]."',".$csv[0][1].")";
            $ok = $base->dbquery($sqltdk);
            if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
            $csv[0][0] = $base->dbGetOne("SELECT CURRVAL('poly_tdk_list_ptiid_seq')");
          }

                                }
                                elseif($csv[0][0]!='')
                                {
                                        //cek tdknamena hapus bukan, kalau hapus = non aktif
                                        if(trim(strtolower($csv[0][1]))=='hapus'){
                                                $sqltdk = "UPDATE poly_tdk_list
                                                                        SET is_del = 't',
                                                                                is_active = 'f'
                                                                        WHERE ptiid = ".$csv[0][0];
                                                $ok = $base->dbquery($sqltdk);
                                                if(!$ok) return $this->rollback_and_error_page($base,"HAPUS ERROR $sqltdk");
                                                $i++;continue;
                                        }
                                }
                                else
								{
                                        $i++;continue;
                                }

                                //cek id ptiid na aya teu
                                $cek_ptiid = $base->dbGetOne("SELECT count(ptiid) FROM poly_tdk_list WHERE ptiid = ".@intval($csv[0][0]));
                                if($cek_ptiid==0){
                                        $loggingerror = "Data > ".$csv[0][0]. " : ".$csv[0][2]." : ".$csv[0][3]." > tidak ada di database";
                                        return $this->rollback_and_error_page($base,"UPDATE ERROR : ".$loggingerror);
                                }

                                //jika kode / nama tindakan = 'hapus' maka dinonaktifkan kalo kode tindakan = 1 aktifkan lagi
                                if (strtolower($csv[0][2])=='hapus' || strtolower($csv[0][3])=='hapus')
                                        $sql_update_desc = "UPDATE poly_tdk_list
                                                                                SET is_del = TRUE
                                                                                WHERE ptiid = ".$csv[0][0];
                                else
                                        $sql_update_desc = "UPDATE poly_tdk_list
                                                                                SET id_konsol = ". $csv[0][1].",
                                                                                        tdkname         = '". $csv[0][3]."',
                                                                                        billname        = '". $csv[0][3]."',
                                                                                        tdkcode         = '".$csv[0][2]."',
                                                                                        is_del          = FALSE ,
                                                                                        is_req_doctor = '".$csv[0][4]."'
                                                                                WHERE ptiid = ".$csv[0][0];

                                if($sql_update_desc) $ok = $base->dbquery($sql_update_desc);

                                // cek matrix
                                $ptsid_list = explode("&",$csv[0][5]);
								
								if(empty($ptsid_list[0]))
                                {
                                        // cek ptsid yang sudah di assign
                                        $ptsid = $base->dbGetOne("SELECT a.ptsid FROM poly_tdk_sub a, poly_tdk_list_sub b
                                                                                                WHERE a.ptsid = b.ptsid AND a.did=$did AND b.ptiid = ".$csv[0][0]."
                                                                                                LIMIT 1");
                                        // jika kosong cek ptsid yang tersedia
                                        if($ptsid=='')
                                        {
                                                //ambil ptsid yang tersedia
                                                if($did)
                                                        $ptsid = $base->dbGetOne("SELECT ptsid FROM poly_tdk_sub WHERE did=$did LIMIT 1");
                                                else
                                                        return $this->rollback_and_error_page($base,"DID invalid");

                                                //jika masih kosong insert polytdklist jika ptsidnya ga ada insert dulu sama kaya polinya
                                                if(!$ptsid)
                                                {
                                                        $didname = $base->dbGetOne("SELECT name_formal FROM department WHERE did=$did");
                                                        $sqlsub = "INSERT INTO poly_tdk_sub (did,subname) VALUES ($did,'".$didname."')";
                                                        $ok = $base->dbquery($sqlsub);
                                                        if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqlsub");
                                                        $ptsid = $base->dbGetOne("SELECT CURRVAL('poly_tdk_sub_ptsid_seq')");
                                                }
                                        }

                                        $ptsid_list[0] = $ptsid;
                                }
                                else
                                {
                                        // cek ptsid departement ini sudah ada di array atau belum
                                        $cek_array = $base->dbgetone("SELECT count(ptsid) FROM poly_tdk_sub WHERE did = ".$did." AND ptsid IN (".implode(",",$ptsid_list).")");

                                        // kalau belum ada tambahkan
                                        if($cek_array==0)
                                        {
                                                // cek sudah ada ptsid nya atau belum
                                                $ptsid = $base->dbGetOne("SELECT ptsid FROM poly_tdk_sub WHERE did=$did LIMIT 1");
                                                if(!$ptsid)
                                                {
                                                        $didname = $base->dbGetOne("SELECT name_formal FROM department WHERE did=$did");
                                                        $sqlsub = "INSERT INTO poly_tdk_sub (did,subname) VALUES ($did,'".$didname."')";
                                                        $ok = $base->dbquery($sqlsub);
                                                        if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqlsub");
                                                        $ptsid = $base->dbGetOne("SELECT CURRVAL('poly_tdk_sub_ptsid_seq')");
                                                }
                                                // tambahkan ptsid
                                                $ptsid_list[] = $ptsid;
                                        }
                                }
if($csv[0][0]){
          $del = $base->dbQuery("DELETE FROM poly_tdk_list_sub WHERE ptiid = ".$csv[0][0]." ");
        }
                                foreach($ptsid_list as $ptsid_row => $ptsid_val)
                                {
                                        if($ptsid_val!='')
                                        {
                                                // cek sudah ada di matrix atau belum
                                                $cek_matrix= $base->dbgetone("SELECT ptlsid FROM poly_tdk_list_sub WHERE ptiid = ".$csv[0][0]." AND ptsid = ".$ptsid_val);

                                                // kalau belum ada insert
                                                if($cek_matrix=='')
                                                {
                                                        // matrik
                                                        $sqltdk = "INSERT INTO poly_tdk_list_sub (ptsid,ptiid,create_id,modify_id)
                                                                                VALUES (".$ptsid_val.",".$csv[0][0].",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
                                                        $ok = $base->dbquery($sqltdk);
                                                }
                                        }
                                }

                                //tataripanna didieu
                                if((!empty($kelas)) && $cek_ptiid>0 )
                                {
                                        foreach($kelas as $n=>$hcid)
                                        {
                                                //echo 'Mulai:'.$csv[0][2].'::'.$hcid;
                                        if($did==81){
                                                $cost_dr  = floatval($csv[0][$n]);
                                                $cost_dr_hemo2  = floatval($csv[0][$n+1]);
                                                $cost_dr_hemo3  = floatval($csv[0][$n+2]);
                                                $sales_rs   = floatval($csv[0][$n+3]);
                                                $cost_jp  = floatval($csv[0][$n+4]);
                                                $sales_bahp = floatval($csv[0][$n+5]);
                                                $cost_other = floatval($csv[0][$n+6]);
                                                $kso    = floatval($csv[0][$n+8]);
                                                $unit_cost    = floatval($csv[0][$n+9]);
                                        }else{
                                                $cost_dr  = floatval($csv[0][$n]);
                                                $sales_rs   = floatval($csv[0][$n+1]);
                                                $cost_jp  = floatval($csv[0][$n+2]);
                                                $sales_bahp = floatval($csv[0][$n+3]);
                                                $cost_other = floatval($csv[0][$n+4]);
                                                $kso    = floatval($csv[0][$n+6]);
                                                $unit_cost    = floatval($csv[0][$n+7]);
                                                $cost_dr_hemo2  = 0;
                                                $cost_dr_hemo3  = 0;
                                        }


                                                $sales_rs       = $sales_rs + $cost_jp + $sales_bahp + $cost_other;
                                                $total          = $cost_dr + $sales_rs + $cost_dr_hemo2 + $cost_dr_hemo3 ;

                                                $cek_pttid = $base->dbGetOne("SELECT count(pttid)
                                                                                                          FROM poly_tdk_tarif a
                                                                                                          WHERE a.fgid=$fgid AND a.ttid=$ttid AND a.ptiid = ".$csv[0][0]." AND hcid=".$hcid." AND periode_id = ".$periode_id);


                                                //cek id pttid na aya teu
                                                if($cek_pttid==0)
                                                {
                                                        $sql = "INSERT INTO poly_tdk_tarif
                                                                        (ptiid, hcid, ttid,
                                                                         fgid, create_id, modify_id, tarif_tdk,
                                                                         cost_dr, cost_dr_hemo2, cost_dr_hemo3, cost_jp,sales_bahp, cost_other, sales_rs,kso,unit_cost,
                                                                         periode_id, periode_start, is_active)
                                                                         VALUES
                                                                        (".$csv[0][0].",".$hcid.",".$ttid.",".
                                                                         $fgid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$total.",
                                                                         ".$cost_dr.", ".$cost_dr_hemo2.", ".$cost_dr_hemo3.", ".$cost_jp.", ".$sales_bahp.", ".$cost_other.", ".$sales_rs.", ".$kso.",".$unit_cost.",
                                                                         ".$periode_id.", '".$periode_start."', '".$is_active."')";
                                                }
                                                elseif($cek_pttid==1)
                                                {
                                                        $sql = "UPDATE poly_tdk_tarif
                                                                        SET modify_id           = ".$_SESSION['userdata']->pid.",
                                                                                modify_time             = NOW(),
                                                                                tarif_tdk               = ".$total.",
                                                                                cost_dr                 = ".$cost_dr.",
                                                                                cost_dr_hemo2     = ".$cost_dr_hemo2.",
                                                                                cost_dr_hemo3     = ".$cost_dr_hemo3.",
                                                                                cost_jp                 = ".$cost_jp.",
                                                                                sales_bahp              = ".$sales_bahp.",
                                                                                cost_other              = ".$cost_other.",
                                                                                sales_rs                = ".$sales_rs.",
                                                                                kso                             = ".$kso.",
                                                                                unit_cost               = ".$unit_cost."
                                                                        WHERE fgid=$fgid AND ttid=$ttid AND ptiid = ".$csv[0][0]." AND hcid=".$hcid." AND periode_id = ".$periode_id;
                                                }elseif($cek_pttid>1){
                                                        $loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2]." : ".$csv[0][3].
                                                                                          " : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > duplicate count tarif";
                                                        continue;
                                                }else{
                                                        $loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2]." : ".$csv[0][3].
                                                                                          " : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > minus count tarif";
                                                        continue;
                                                }
                                                $ok = $base->dbquery($sql);
                                                if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
                                        }//end looping kelas
                                }
                        }

						
                        if(!empty($loggingerror)){
                                $alertnya = 'alert("Tapi terdapat beberapa invalid data';
                                foreach($loggingerror as $kl=>$kv){
                                        $alertnya .= '\n'.$kv;
                                }
                                $alertnya .= '");';
                        }

                        if($base->db->debug==true){
                                $base->db->rollBackTrans();
                                die('DEBUG');
                        }

                        if($ok){
                                $urlbalik = "?mod=poly_ctrl&cmd=setup_tarif&".MYSID;
                                $base->db->commitTrans();
                                die("<script>alert('Upload berhasil');$loggingerror
                                         window.location.replace('$urlbalik');</script>");
                        }
                        else
                        {
                                return $this->rollback_and_error_page($base,"UPDATE ERROR");
                        }
                }

                //periode tarif
                $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");
                $periode_id = $this->get_var('periode_id',$curr_periode_id);
                $sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
                $rs4  = $base->dbQuery($sql4);
                $cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
                $rs4  = $base->dbQuery($sql4);
                $cmb_periode2 =  $rs4->getMenu2('periode_id_upload',$periode_id,false,false,0, 'id="periode_id" class="textbox"');

                //company
                $sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
                $rs = $base->dbQuery($sql);
                $ctipe = $rs->getMenu2('fgid',$fgid,false,0);

                //tipe tariff
                $sql = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
                $rs = $base->dbQuery($sql);
                $ttipe = $rs->getMenu2('ttid',$ttid,false,0);

                //poly
                $sql = "SELECT name_short,did FROM poly_list
                                WHERE (dept_type='0' OR (dept_type='1' AND is_dept_list='3'))
                                ORDER BY name_short";
                $rs = $base->dbQuery($sql);
                $ptipe = $rs->getMenu2('did',$did,false,0);
                $tpl->assign(array(
                        'Periode'   => $base->getLang('Periode tarif'),
                        'CMBPERIODE'  => $cmb_periode,
                        'CMBPERIODEUPLOAD'  => $cmb_periode2,
                        'TTIPE'   => $ttipe,
                        'CTIPE'   => $ctipe,
                        'PTIPE'   => $ptipe,
                        'Company Type' => $base->getLang('Tarif Group Perusahaan'),
                        'Tariff Type'  => $base->getLang('Tarif Dokter'),
                        'Poly Type'=> $base->getLang('Tipe Poly'),
                        'Download Tarif' => $base->getLang('Download Tarif Tindakan'),
                ));

                $tpl->defineDynamicBlock('rowsub');

                $sql = "SELECT *
                                FROM department a, poly_tdk_sub b
                                WHERE a.did = b.did AND (a.dept_type='0' OR (a.dept_type='1' AND a.is_dept_list='3'))
                                ORDER BY a.name_formal,b.subname ";
                $rs = $base->dbquery($sql);

                if($rs->EOF)
                        $tpl->assign('rowsub','<tr><td colspan="3">'.$base->getLang('Data Kosong').'</td></tr>');

                while(!$rs->EOF)
                {
                        if($last_sub == $rs->fields['name_formal'])
                                $subname = "";
                        else
                                $subname = $rs->fields['name_formal'];

                        $tpl->assignDynamic('rowsub',array(
                                'VDEPT'         => $subname,
                                'VPTSID'        => $rs->fields['ptsid'],
                                'VSUBNAME'      => $rs->fields['subname'],
                        ));
                        $tpl->parseConcatDynamic('rowsub');

                        $last_sub = $rs->fields['name_formal'];

                        $rs->movenext();
                }

                $this->tpl = $tpl;
        }/*}}}*/

  
  //UPLOAD / DOWNLOAD TARIF
  
  function sub_setup_tarif_old210912($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');
    $tpl = $base->_get_tpl('setup_tarif_poly.html');
    $mode = $this->get_var('mode');

    $ttid = $this->get_var('ttid',0);
    $fgid = $this->get_var('fgid',0);
    $did = intval($this->get_var('did'));

    if ($mode=='download')
    {
		$csv = new Bs_CsvUtil;
		$deptname = $base->dbGetOne("SELECT name_short FROM poly_list WHERE did=".intval($did));
		$fgname = $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
		$ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="Tariff '.$deptname.'.csv"');

		$separator = "\t";
		//line1=header
		$hdr = array("TTID","TARIFF TYPE","FGID","FIRM GROUP","DID","POLYNAME");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		$hdr = array($ttid,$ttname,$fgid,$fgname,$did,$deptname);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";

		//kelas
		$hdr = $hdr2 = array();
		$hdr[] = "ID#";
		$hdr[] = "CODE";
		$hdr[] = "NAME";
		$hdr2 = array("","","");
		$sql = "SELECT hcid,class_name FROM hotel_class  WHERE is_delete IS NOT TRUE ORDER BY hcid";
		$rs = $base->dbquery($sql);
		$kelas = array();
		while (!$rs->EOF)
		{
			$hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
			$hdr[] = '';
			$hdr[] = '';
			$hdr[] = '';
			$hdr[] = '';
			$hdr2[] = 'Doctor Cost';
			$hdr2[] = 'Services Cost';
			$hdr2[] = 'Other Cost';
			$hdr2[] = 'Hospital Revenue';
			$hdr2[] = 'TOTAL PRICE';
			$rs->moveNext();
		}
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
		
		$sql = "SELECT b.ptiid,b.tdkcode,b.tdkname
				FROM poly_tdk_list b
				INNER JOIN poly_tdk_sub d ON (d.ptsid=b.ptsid)
				WHERE d.did=$did 
				ORDER BY b.tdkname";
		$rs = $base->dbQuery($sql);
		$arr = array();
		while (!$rs->EOF)
		{
			$arr = array($rs->fields['ptiid'],$rs->fields['tdkcode'],str_replace(",","",str_replace("/"," atau ",str_replace("'","",$rs->fields['tdkname']))));
			//cari detail harga yg sdh ada per kalas
			$sql = "SELECT tarif_tdk,cost_dr,cost_jp,cost_other,sales_rs 
					FROM hotel_class a 
					LEFT JOIN poly_tdk_tarif b ON (a.hcid=b.hcid AND ptiid={$rs->fields['ptiid']} AND fgid={$fgid} AND ttid={$ttid}) 
					ORDER BY a.hcid";
			$rs2 = $base->dbquery($sql);
			while (!$rs2->EOF)
			{
				$arr[] = floatval($rs2->fields['cost_dr']);
				$arr[] = floatval($rs2->fields['cost_jp']);
				$arr[] = floatval($rs2->fields['cost_other']);
				$arr[] = floatval($rs2->fields['sales_rs']);
				$arr[] = floatval($rs2->fields['tarif_tdk']);
				$rs2->moveNext();
        	}
			echo $csv->arrayToCsvString($arr,$separator)."\r\n";
			$rs->moveNext();
		}
		exit;
	}
	elseif ($mode == 'upload')
	{
		//$base->db->debug = true;
		$bs = new Bs_CsvUtil;
      	$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
      	$fp = @fopen($files[0]['tmp_name'],'r');
		if(!$fp){
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
		}
      	$alldata = array();
		$base->kcfg['soft_error'] = true;
		
		$base->db->BeginTrans();
		$sep   = "\t";//default, tp bisa disesuaikan, lihat code dibawah
		$i 	   = 0;
		$kelas = array();
		$ok    = true;
		$loggingerror = "";
		while(!feof($fp))
		{
			$str = rtrim(fgets($fp,16384));
			$csv = $bs->csvArrayToArray(array($str),$sep);
			if($i == 0) //check for separator first and other rewuirement
			{
				if(count($csv[0]) < 6)//separatornya salah
				{
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if(count($csv[0]) < 6)
					{
						$old_csv = $csv;
						$sep = ',';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if(count($csv[0]) < 6){
							return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
						}
					}
				}
				//valid?
				if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
				if (strtoupper(rtrim($csv[0][2]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
				$i++;continue;//skip header
			}
			elseif ($i==1) //header content
			{
				$ttid 	= $csv[0][0];
				$fgid 	= $csv[0][2];
				$did 	= $csv[0][4];
				$i++;continue;//skip header
			}
			elseif ($i==2)//blank
			{
				$i++;continue;//skip header
			}
			elseif ($i==3)//detail header 
			{
				//cari ID hcid
				for ($n=3;;$n+=5)
				{		  		
					if ($csv[0][$n]=='') break;
					$_kelas = explode(':',$csv[0][$n]);
					$kelas[$n] = $_kelas[1];
				}
				$i++;continue;//skip header
			}
			elseif ($i==4)//detail header2
			{
				$i++;continue;//skip header
			}
			
			//cek ID di csv
			if(($csv[0][0]=='')&&($csv[0][2]!=''))
			{
				//get ptsidnya heula kmh tina did nu paling atas
				if($did)
					$ptsid = $base->dbGetOne("SELECT ptsid FROM poly_tdk_sub WHERE did=$did LIMIT 1");
				else
					return $this->rollback_and_error_page($base,"DID invalid");
				//insert polytdklist jika ptsidnya ga ada insert dulu sama kaya polinya
				if(!$ptsid)
				{	
					$didname = $base->dbGetOne("SELECT name_formal FROM department WHERE did=$did");
					$sqlsub = "INSERT INTO poly_tdk_sub (did,subname) VALUES ($did,'".$didname."')";
					$ok = $base->dbquery($sqlsub);
					if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqlsub");
					$ptsid = $base->dbGetOne("SELECT CURRVAL('poly_tdk_sub_ptsid_seq')");
				}
				$sqltdk = "INSERT INTO poly_tdk_list (ptsid,tdkcode,tdkname) VALUES ($ptsid,'".$csv[0][1]."','".$csv[0][2]."')";
				$ok = $base->dbquery($sqltdk);
				if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
				$csv[0][0] = $base->dbGetOne("SELECT CURRVAL('poly_tdk_list_ptiid_seq')");
			}
			elseif($csv[0][0]!='')
			{
				//cek tdknamena hapus bukan
				if(trim(strtolower($csv[0][1]))=='hapus'){ 
					$sqltdk = "DELETE FROM poly_tdk_list WHERE ptiid = ".$csv[0][0];
					$ok = $base->dbquery($sqltdk);
					if(!$ok) return $this->rollback_and_error_page($base,"HAPUS ERROR $sqltdk");
					$i++;continue;
				}
			}
			else
			{
				$i++;continue;
			}
			
			//cek id ptiid na aya teu
			$cek_ptiid = $base->dbGetOne("SELECT count(ptiid) FROM poly_tdk_list WHERE ptiid = ".@intval($csv[0][0]));
			if($cek_ptiid==0){ 
				$loggingerror[] = "Data > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2]." > tidak ada ditabase";
				$i++;continue;
			}
			
			//jika kode tindakan = 'DEL' maka dinonaktifkan kalo kode tindakan = 1 aktifkan lagi
			if ($csv[0][1]=='DEL') 
				$sql_update_desc = "UPDATE poly_tdk_list SET 
									is_del = TRUE 
									WHERE ptiid = ".$csv[0][0];
			else 
				$sql_update_desc = "UPDATE poly_tdk_list SET 
									tdkname 	= '". $csv[0][2]."', 
									billname 	= '". $csv[0][2]."',
									tdkcode 	= '".$csv[0][1]."', 
									is_del 		= FALSE 
									WHERE ptiid = ".$csv[0][0];
			if($sql_update_desc) $ok = $base->dbquery($sql_update_desc);
			
			//tataripanna didieu
			if((!empty($kelas)) && $cek_ptiid>0 )
			{
				foreach($kelas as $n=>$hcid)
				{
					$tarif = floatval($csv[0][$n+4]);
					$total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
					
					if ($total > 0) $tarif = $total;
					$cek_pttid = $base->dbGetOne("SELECT count(pttid) 
												  FROM poly_tdk_tarif a 
												  WHERE a.fgid=$fgid AND a.ttid=$ttid AND a.ptiid = ".$csv[0][0]." AND hcid=$hcid ");
					if ($tarif > 0)
					{
						//cek id pttid na aya teu
						if($cek_pttid==0)
						{
							$sql = "INSERT INTO poly_tdk_tarif 
									(ptiid, hcid, ttid,
									 fgid, create_id, modify_id,
									 tarif_tdk, cost_dr, cost_jp, 
									 cost_other, sales_rs) VALUES 
									(".$csv[0][0].",".$hcid.",".$ttid.",".
									 $fgid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".
									 $tarif.",".floatval($csv[0][$n]).",".floatval($csv[0][$n+1]).",".
									 floatval($csv[0][$n+2]).",".floatval($csv[0][$n+3]).")";
						}
						elseif($cek_pttid==1)
						{
							$pttid = $base->dbGetOne("SELECT pttid 
													  FROM poly_tdk_tarif a 
													  WHERE a.fgid=$fgid AND a.ttid=$ttid AND a.ptiid = ".$csv[0][0]." AND hcid=$hcid 
													  LIMIT 1");
							$sql = "UPDATE poly_tdk_tarif SET 
									modify_id	= ".$_SESSION['userdata']->pid.", 
									modify_time	= NOW(), 
									tarif_tdk	= ".$tarif.", 
									cost_dr		= ".floatval($csv[0][$n]).", 
									cost_jp		= ".floatval($csv[0][$n+1]).", 
									cost_other	= ".floatval($csv[0][$n+2]).",
									sales_rs	= ".floatval($csv[0][$n+3])." 
									WHERE pttid = $pttid";
						}elseif($cek_pttid>1){
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2].
											  " : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > duplicate count tarif";
							continue;
						}else{
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2].
										      " : fgid(".$fgid.") ttid(".$ttid.") hcid(".$hcid.") > minus count tarif";
							continue;
						}
						$ok = $base->dbquery($sql);
						if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
					}
					else
					{
						if($cek_pttid==1) //update
						{
							$pttid = $base->dbGetOne("SELECT pttid 
													  FROM poly_tdk_tarif a 
													  WHERE a.fgid=$fgid AND a.ttid=$ttid AND a.ptiid = ".$csv[0][0]." AND hcid=$hcid 
													  LIMIT 1");
							$sql = "UPDATE poly_tdk_tarif SET modify_id=".$_SESSION['userdata']->pid.", 
									modify_time=NOW(), tarif_tdk=0, cost_dr=0, 
									cost_jp=0, cost_other=0,
									sales_rs=0 WHERE pttid = $pttid ";
							$ok = $base->dbquery($sql);
							if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
						}
					}
				}//end looping kelas
			}
		}	
	   
		if(!empty($loggingerror)){ 
			$alertnya = 'alert("Tapi terdapat beberapa invalid data';
			foreach($loggingerror as $kl=>$kv){
				$alertnya .= '\n'.$kv;
			}
			$alertnya .= '");';
		}
		
		if($base->db->debug==true){
			$base->db->rollBackTrans();
			die('<script>alert("DEBUG");'.$alertnya.'</script>');
		}
		
		if($ok){
			$urlbalik = "?mod=poly_ctrl&cmd=setup_tarif&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Upload berhasil');$loggingerror
				 window.location.replace('$urlbalik');</script>");
		}
		else
		{
			return $this->rollback_and_error_page($base,"UPDATE ERROR");
		}
    }

    //company
    $sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
    $rs = $base->dbQuery($sql);
    $ctipe = $rs->getMenu2('fgid',$fgid,false,0);

    //tipe tariff
    $sql = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
    $rs = $base->dbQuery($sql);
    $ttipe = $rs->getMenu2('ttid',$ttid,false,0);

    //poly
    $sql = "SELECT name_short,did FROM poly_list 
            WHERE dept_type='0'
            ORDER BY name_short";
    $rs = $base->dbQuery($sql);
    $ptipe = $rs->getMenu2('did',$did,false,0);

    $tpl->assign(array(
	'TTIPE'   => $ttipe,
	'CTIPE'   => $ctipe,
	'PTIPE'   => $ptipe,
	'Company Type' => $base->getLang('Tarif Group Perusahaan'),
	'Tariff Type'  => $base->getLang('Tarif Dokter'),
	'Poly Type'=> $base->getLang('Tipe Poly'),
	'Download Tarif' => $base->getLang('Download Tarif Tindakan'),
    ));
    $this->tpl = $tpl;
  }/*}}}*/
	
	//--------------------------------------------------------------------------------------------
  function sub_setup_tarif_old($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');
    $tpl = $base->_get_tpl('setup_tarif_poly.html');
    $mode = $this->get_var('mode');

    $ttid = $this->get_var('ttid',0);
    $fgid = $this->get_var('fgid',0);
    $did = intval($this->get_var('did'));

    if ($mode=='download')
    {
      $csv = new Bs_CsvUtil;
      $deptname = $base->dbGetOne("SELECT name_short FROM poly_list WHERE did=".intval($did));
      $fgname = $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
      $ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="Tariff '.$deptname.'.csv"');

      $separator = "\t";
      //line1=header
      $hdr = array("TTID","TARIFF TYPE","FGID","FIRM GROUP","DID","POLYNAME");
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
      $hdr = array($ttid,$ttname,$fgid,$fgname,$did,$deptname);
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";

      //kelas
      $hdr = $hdr2 = array();
      $hdr[] = "ID#";
      $hdr[] = "CODE";
      $hdr[] = "NAME";
      $hdr2 = array("","","");
      $sql = "SELECT hcid,class_name FROM hotel_class ORDER BY hcid";
      $rs = $base->dbquery($sql);
      $kelas = array();
      while (!$rs->EOF)
      {
        $hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
        $hdr[] = '';
        $hdr[] = '';
        $hdr[] = '';
        $hdr[] = '';
        $hdr2[] = 'Doctor Cost';
        $hdr2[] = 'Services Cost';
        $hdr2[] = 'Other Cost';
        $hdr2[] = 'Hospital Revenue';
        $hdr2[] = 'TOTAL PRICE';
        $rs->moveNext();
      }
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
      echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";


      $sql = "
        SELECT
        b.ptiid,b.tdkcode,b.tdkname
        FROM poly_list a
        JOIN poly_tdk_sub d ON (a.did=d.did)
        JOIN poly_tdk_list b ON (d.ptsid=b.ptsid)
        --ORDER BY b.tdkcode
        WHERE a.did=$did ORDER BY b.ptiid
        ";
      $rs = $base->dbQuery($sql);
      $arr = array();
      while (!$rs->EOF)
      {
        $arr = array($rs->fields['ptiid'],$rs->fields['tdkcode'],$rs->fields['tdkname']);
        //cari detail harga yg sdh ada per kalas
        $sql = "SELECT tarif_tdk,cost_dr,cost_jp,cost_other,sales_rs FROM hotel_class a 
            LEFT JOIN poly_tdk_tarif b ON (a.hcid=b.hcid AND ptiid={$rs->fields['ptiid']} AND fgid={$fgid} AND ttid={$ttid}) 
            ORDER BY a.hcid";
        $rs2 = $base->dbquery($sql);
        while (!$rs2->EOF)
        {
          $arr[] = $rs2->fields['cost_dr'];
          $arr[] = $rs2->fields['cost_jp'];
          $arr[] = $rs2->fields['cost_other'];
          $arr[] = $rs2->fields['sales_rs'];
          $arr[] = $rs2->fields['tarif_tdk'];
          $rs2->moveNext();
        }

        echo $csv->arrayToCsvString($arr,$separator)."\r\n";
        $rs->moveNext();
      }


      exit;
    }
    elseif ($mode == 'upload')
    {
      $bs = new Bs_CsvUtil;
      $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
      $fp = @fopen($files[0]['tmp_name'],'r');
      if (!$fp)
      {
        return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
        //htmldie('Can not open '.htmlentities($files[0]['tmp_name']));
      }

      $alldata = array();
      
      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
      $i = 0;
      $kelas = array();
      $ok = true;
      while (!feof($fp))
      {
        $str = rtrim(fgets($fp,16384));
        $csv = $bs->csvArrayToArray(array($str),$sep);
        if ($i == 0) //check for separator first and other rewuirement
        {
          if (count($csv[0]) < 6)//separatornya salah
          {
            $old_csv = $csv;
            $sep = ';';
            $csv = $bs->csvArrayToArray(array($str),$sep);
            //check again
            if (count($csv[0]) < 6)
            {
              $old_csv = $csv;
              $sep = ',';
              $csv = $bs->csvArrayToArray(array($str),$sep);
              //check again
              if (count($csv[0]) < 6)
              {
                return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
              }
            }
          }
          //valid?
          if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
          if (strtoupper(rtrim($csv[0][2]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
          $i++;continue;//skip header
        }
        elseif ($i==1) //header content
        {
          $ttid = $csv[0][0];
          $fgid = $csv[0][2];
          $did = $csv[0][4];

          $sql = "SELECT a.* FROM poly_tdk_tarif a,poly_tdk_list b, poly_tdk_sub c
            WHERE a.fgid=$fgid AND a.ttid=$ttid AND a.ptiid=b.ptiid AND b.ptsid=c.ptsid AND c.did=$did";
          $rsall = $base->dbquery($sql);
          while (!$rsall->EOF)
          {
            $key = $rsall->fields['ttid'].'-'.$rsall->fields['fgid'].'-'.$rsall->fields['ptiid'].'-'.$rsall->fields['hcid'];
            $alldata[$key] = $rsall->fields['pttid'];
            $rsall->moveNext();
          }

          $i++;continue;//skip header
        }
        elseif ($i==2)//blank
        {
          $i++;continue;//skip header
        }
        elseif ($i==3)//detail header 
        {
          //cari ID hcid
          for ($n=3;;$n+=5)
          {		  		
              if ($csv[0][$n]=='') break;
              $_kelas = explode(':',$csv[0][$n]);
              $kelas[$n] = $_kelas[1];
          }
          $i++;continue;//skip header
        }
        elseif ($i==4)//detail header2
        {
          $i++;continue;//skip header
        }
        if ($csv[0][0]==''){$i++;continue;}
        
        /**PAU: di edit aja
        //cleaning up
        $sql = "DELETE FROM poly_tdk_tarif WHERE ptiid={$csv[0][0]}
            AND fgid={$fgid} AND ttid={$ttid}";
        //echo $sql . "<br>\r\n";
        if ($ok) $ok = $base->dbquery($sql);
        else return $this->rollback_and_error_page($base,"CLEANING ERROR");
        */

        

        //$base->db->debug = true;
        foreach($kelas as $n=>$hcid)
        {
          $tarif = floatval($csv[0][$n+4]);
          $total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
		  
          if ($total > 0) $tarif = $total;
          if ($tarif > 0)
          {
            $osql = $sql;
            $key = $ttid.'-'.$fgid.'-'.$csv[0][0].'-'.$hcid;
            if ($alldata[$key] != '') //update
            {
              $sql = "UPDATE poly_tdk_tarif SET modify_id=".$_SESSION['userdata']->pid.", 
                modify_time=NOW(), tarif_tdk=$tarif, cost_dr=".floatval($csv[0][$n]).", 
                cost_jp=".floatval($csv[0][$n+1]).", cost_other=".floatval($csv[0][$n+2]).",
                sales_rs=".floatval($csv[0][$n+3])." WHERE pttid={$alldata[$key]}";
            }
            else //new
            {
              $sql = "INSERT INTO poly_tdk_tarif (ptiid,hcid,ttid,fgid,create_id,modify_id,tarif_tdk,cost_dr,cost_jp,cost_other,sales_rs) VALUES ({$csv[0][0]},$hcid,$ttid,$fgid,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$tarif,".floatval($csv[0][$n]).",".floatval($csv[0][$n+1]).",".floatval($csv[0][$n+2]).",".floatval($csv[0][$n+3]).")";
            }
            if ($ok) $ok = $base->dbquery($sql);
            else return $this->rollback_and_error_page($base,"INSERT ERROR $osql");
          //echo $sql ."<br>\r\n";
          }
        }
      }	 
      if ($ok) {echo "<b>OK.</b>"; $ok = $base->db->commitTrans();}
      else return $this->rollback_and_error_page($base,"UPDATE ERROR");
    }

    //company
    $sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
    $rs = $base->dbQuery($sql);
    $ctipe = $rs->getMenu2('fgid',$fgid,false,0);

    //tipe tariff
    $sql = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
    $rs = $base->dbQuery($sql);
    $ttipe = $rs->getMenu2('ttid',$ttid,false,0);

    //poly
    $sql = "SELECT name_short,did FROM poly_list ORDER BY name_short";
    $rs = $base->dbQuery($sql);
    $ptipe = $rs->getMenu2('did',$did,false,0);

    $tpl->assign(array(
      'TTIPE'   => $ttipe,
      'CTIPE'   => $ctipe,
      'PTIPE'   => $ptipe,
    ));


    $this->tpl = $tpl;
  }  /*}}}*/

  //B: JKN Mobile 2.0
  function sub_poly_dept_sub_spesialis($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('sub_dept_list.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('LIST',$base->getLang('List Poliklinik'));
    $tpl->assign('TAMBAH',$base->getLang('Tambah'));
    $tpl->assign('SID',SID);
    $did = $this->get_var('did');

    $sql = "SELECT name_formal, did FROM department
            WHERE (dept_type IN ('0','1') AND is_del<>'t') or did IN (15,16)
            ORDER BY name_short";
    $rs = $base->dbquery($sql);
    $cmb_dept =  $rs->getMenu2('did',$did,false,false,0, '  id="did" class="textbox"');

    $tpl->Assign(array(
      'VDEPT'           => $cmb_dept,
    ));

    if($did != '') $addsql = " AND sd.did = ".$did;

    $sql = "SELECT sd.* ,d.name_formal
            FROM sub_departemen sd
              JOIN department d ON d.did = sd.did
            WHERE sd.is_active = 't' --and is_delete = 'f'
              $addsql
            ORDER BY nama_sub";
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
      $href = "?mod=poly_view_sub&sdid={$rs->fields['sdid']}&did={$rs->fields['did']}&".MYSID;
      //echo $href;
      $edit = $base->getLang('Edit');
      $fungsi  = "<a href=\"{$href}\">
                    <span style=\"border-bottom: medium none;\">{$edit}</span>
                  </a>";

      $tpl->AssignDynamic('row', array(
        'vnama_sub_spesialis' => $rs->fields['nama_sub'],
        'vdept'                           => $rs->fields['name_formal'],
        'vkode_jkn'                     => $rs->fields['kode_jkn_sub'],
        'vketerangan'         => $rs->fields['keterangan'],
        'VFUNGSI'                         => $fungsi
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->assign(array(
      'Nama'              => $base->getlang('Nama'),
      'Telepon'           => $base->getlang('Telepon'),
      'Jml.Pasien_Tunggu' => $base->getlang('Jml.Pasien Tunggu'),
      'Jam_Kerja'         => $base->getlang('Jam Kerja'),
      'Lokasi'            => $base->getlang('Lokasi'),
      'Tambah'            => $base->getlang('Tambah'),
      'FUNGSI'            => "Fungsi"
                ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_sub_poly_add($base)/*{{{*/
  {
                $tpl = $base->_get_tpl('sub_poly_add.html');
                $tpl->assign('SID',SID);

                $did = $this->get_var('did');
                $sdid = $this->get_var('sdid');

                if($sdid != '') $readonly = 'disabled';

                $sql = "SELECT * FROM sub_departemen WHERE did='".intval($did)."'";
                $rs  = $base->dbquery($sql);

                $sql_dept  = "SELECT name_formal, did
                  FROM department
                  WHERE (dept_type IN ('0','1') AND is_del<>'t') or did IN (15,16)
                  ORDER BY name_short";
    $rs_dept = $base->dbquery($sql_dept);
                $cmb_dept =  $rs_dept->getMenu2('did',$did,false,false,0, '  id="did" class="textbox" ' );
                $tpl->assign(array(
      'TITLE'                             => "Departemen Sub Spesialis",
                        'nama'                            => "Nama Sub Spesialis",
                        'cmb_dept'                      => $cmb_dept,
                        'vnama_sub_spesialis'   => $rs->fields['nama_sub'],
                        'vketerangan'                 => $rs->fields['keterangan'],
                        'vkode_jkn_sub'             => $rs->fields['kode_jkn_sub'],
                        'vdid'                            => $rs->fields['did'],
                        'vsdid'                           => $rs->fields['sdid'],
                        'vis_aktip'                     => $rs->fields['is_active'] == 't' ? 'checked' : '',
                ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_poly_sub_add_submit($base)/*{{{*/
  {
    //$tpl = $base->_get_tpl('poly_add_submit.html');
    $tpl = $base->_get_tpl('one_var.html');

    $tpl->assign('SID',MYSID);

    $did    = $this->get_var('did');
    $sdid   = $this->get_var('sdid');
    $record = array();

    $record['did']          = $did;
    $record['nama_sub']     = $this->get_var('nama_sub');
    $record['kode_jkn_sub'] = $this->get_var('kode_jkn');
    $record['keterangan']   = $this->get_var('keterangan');
    $record['is_active']    = $this->get_var('is_active','f','txt');


    if($sdid != ''){
            $sql = "SELECT * FROM sub_departemen WHERE sdid = $sdid";
            $rs = $base->dbquery($sql);
            $record['modify_id']    = $this->S['userdata']->pid;
            $record['modify_time']  = 'now()';
            $sqli[] = $base->db->getUpdateSQL($rs,$record);
    } else {
            $sql = "SELECT * FROM sub_departemen WHERE sdid=-1";
            $rs = $base->dbquery($sql);
            $record['create_id']    = $this->S['userdata']->pid;
            $record['create_time']  = 'now()';
            $sqli[] = $base->db->getInsertSQL($rs,$record);
    }

    $ret    = $base->array_trans_execute($sqli);

    if ($ret == '')
    {
            $tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'index.php?mod=poly_list_sub_spesialis&'.MYSID.'\');</script>');
    }
    else //error
    {
            $tpl->Assign('ONE',$ret);
    }

    $this->tpl = $tpl;
  }/*}}}*/
  //E: JKN Mobile 2.0

  function sub_treatment_detail($base)/*{{{*/
  {
    //$base->db->debug = true;
    
    $tpl      = $base->_get_tpl('treatment_detail.html');
    
    $tpl->defineDynamicBlock('row');
    
    $ptiid        = $this->get_var('ptiid');
    $tdkname  = $base->dbgetone("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$ptiid);
    
    $tpl->assign(array(
      'TITLE'     => $base->getLang('Edit Departemen Tindakan'),
      'Simpan'    => $base->getLang('Simpan'),
      'Batal'       => $base->getLang('Batal'),
      
      'TDKNAME'   => $tdkname,
      'PTIID'     => $ptiid,
    ));
    
    $sql = "SELECT b.subname 
            FROM  poly_tdk_list_sub a
            LEFT JOIN poly_tdk_sub b ON b.ptsid = a.ptsid
            LEFT JOIN department d ON b.did = d.did
            WHERE a.ptiid = $ptiid
            ORDER BY d.name_formal";
    $rs = $base->dbquery($sql);

    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan=2>No Data</td></tr>');

    $no = 1;
    while(!$rs->EOF)
    {     
      $tpl->assignDynamic('row',array(
        'VNO'           => $no,
        'DEPARTMENT'    => $rs->fields['subname'],
      ));
      $tpl->parseConcatDynamic('row');
      $no++;
      $rs->movenext();
    }
      
      $this->tpl = $tpl;   
  }/*}}}*/

  function sub_edit_data_ptsid($base)
  {
      $subname = $this->get_var('subname');
      $subkode = $this->get_var('subkode');
      $ptsid = $this->get_var('ptsid');

      $kode_lama = $base->dbGetOne("SELECT subkode FROM poly_tdk_sub WHERE ptsid = ".$ptsid);

      if($kode_lama!='')
      {
        if(strtoupper($subkode) != $kode_lama) // jika kodelama tidak sama dengan kode baru
        {
          // cek apakah tindakan dengan kode ini sudah pernah digunakan
          $cek_pakai = $base->dbGetOne("SELECT COUNT(ptiid) FROM poly_tdk_list WHERE tdkcode LIKE '".$kode_lama."%'");
          if($cek_pakai > 0)
            die(json_encode(-1));
        }
      }

      $update = $base->dbQuery("UPDATE poly_tdk_sub SET subname = '".$subname."', subkode = '".strtoupper($subkode)."' WHERE ptsid = ".$ptsid);
      if ($update) {
        $status = 1;
      }else{
        $status = 0;
      }

      die(json_encode($status));
  }

  function sub_cek_name_tdk($base)
  {
      // $base->db->debug=true;
      $tdkname = $this->get_var('tdkname');
      $nama = $base->dbGetOne("SELECT count(ptiid) FROM poly_tdk_list WHERE lower(tdkname) = lower('".$tdkname."')");
      if ($nama>0) {
        $status = 0;
      }else{
        $status = 1;
      }

      die(json_encode($status));
  }


  function sub_poly_dept_group_list($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('poly_dept_group_list.html');
    $nama = trim($this->get_var('nama_group'));

    $tpl->defineDynamicBlock('row');

    $tpl->assign(array(
      'TITLE' => $base->getLang('Masterdata Report Medis'),
      'VNAMA' => $nama,
    ));

    if(!empty($nama)) $addSQL = "WHERE nama_group ILIKE '%$nama%'";

    $sql = "SELECT * FROM department_group {$addSQL} order by nama_group asc";

    $rs = $base->dbQuery($sql);

    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

    $no = 1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
        'DGID'          => $rs->fields['dgid'],
        'VNO'           => $no++,
        'NAMA_GROUP'    => $rs->fields['nama_group'],
        'MYSID'         => MYSID,
      ));

      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $this->tpl = $tpl;

  }/*}}}*/

  function sub_poly_dept_group_add($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('poly_dept_group_add.html');

    $dgid = $this->get_var('dgid');

    $addSQL = !empty($dgid) ? "dgid = $dgid" : "1=2";
    $rs = $base->dbQuery("SELECT * FROM department_group WHERE $addSQL");

    $tpl->assign(array(
      'TITLE'           => $base->getLang('Tambah Report Medis'),
      'DGID'            => $rs->fields['dgid'],
      'NAMA_GROUP'      => $rs->fields['nama_group'],
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_poly_dept_group_act($base) /*{{{*/
  {
    // $base->db->debug = true;
    $base->db->BeginTrans();
    $dgid = $this->get_var('dgid');
    $mode = $this->get_var('mode');

    if ($mode == 'delete') {
      $sql = "DELETE FROM department_group WHERE dgid = $dgid";
    } else {
      $record['nama_group'] = trim($this->get_var('nama_group'));
      $addSQL = !empty($dgid) ? "dgid = $dgid" : "1=2";
      $rs = $base->dbQuery("SELECT * FROM department_group WHERE $addSQL");
      if ($rs->EOF) {
        $record['create_id'] = $this->S['userdata']->pid;
        $record['create_time'] = 'now()';
        $sql = $base->db->GetInsertSQL($rs, $record);
      } else {
        $record['modify_id'] = $this->S['userdata']->pid;
        $record['modify_time'] = 'now()';
        $sql = $base->db->GetUpdateSQL($rs, $record);
      }
    }

    $ok = $base->dbQuery($sql);

    if ($base->db->debug) {
      $base->db->RollbackTrans();
      myprint_r($record);
      die('D.E.B.U.G');
    }

    if (!$ok) {
      $base->db->RollbackTrans();
      $msg = 'Data gagal disimpan';
    } else {
      $base->db->CommitTrans();
      $msg = 'Data berhasil disimpan';
    }

    die('<script>
        alert(\''.$msg.'\');
        window.location.replace(\'?mod=poly_ctrl&cmd=poly_dept_group_list&'.MYSID.'\');
      </script>');

    die('DEBUG');
  }/*}}}*/

	function sub_poly_setup_ruang ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('poly_setup_ruang.html');
		$tpl->defineDynamicBlock(array('row', 'row_lantai'));

		$sql = "SELECT a.plname, a.plid FROM poly_lantai a ORDER BY a.plname";
		$rs = $base->db->Execute($sql);

 		$no = 1;
 		if ($rs->EOF) {
 			$tpl->assign('row_lantai', '');
 		}
 
 		while (!$rs->EOF) {
 			$tpl->assignDynamic('row_lantai', array(
 				'no' => $no++,
 				'id' => $rs->fields['plid'],
 				'lantai' => $rs->fields['plname'],
 				'data_json' => base64_encode(json_encode($rs->fields)),
 			));
 			$tpl->parseConcatDynamic('row_lantai');
 			$rs->moveNext();
 		}

		$rs->moveFirst();
		$cb_plid = $rs->getMenu2('plid', null, false, 0, false, 'id="plid"');

		$sql = "SELECT a.plid, a.plname, b.prid, b.prname
			FROM poly_lantai a
			INNER JOIN poly_ruang b ON a.plid = b.plid
			ORDER BY a.plname, b.prname";
		$rs = $base->db->Execute($sql);

 		$no = 1;
 		if ($rs->EOF) {
 			$tpl->assign('row', '');
 		}
 
 		while (!$rs->EOF) {
 			$tpl->assignDynamic('row', array(
 				'no' => $no++,
 				'id' => $rs->fields['prid'],
 				'plid' => $rs->fields['plid'],
 				'lantai' => $rs->fields['plname'],
 				'ruang' => $rs->fields['prname'],
 				'data_json' => base64_encode(json_encode($rs->fields)),
 			));
 			$tpl->parseConcatDynamic('row');
 			$rs->moveNext();
 		}

		$tpl->assign(array(
 			'TITLE' => $base->GetLang('Setup Ruang Poliklinik'),
 			'CB_PLID' => $cb_plid,
 		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_poly_setup_lantai ($base) /*{{{*/
 	{
 		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
 		$act = $this->get_var('act', '', 'txt');
 		$plid = $this->get_var('id', -1, 'int');
 		$name = $this->get_var('name', '', 'txt');
 		$user_id = $this->S['userdata']->pid;
 		$base->db->beginTrans();

 		$rs = $base->db->Execute("SELECT * FROM poly_lantai WHERE plid = ?", array($plid));

 		if ($act == 'delete') {
 			$sql = "DELETE FROM poly_lantai WHERE plid = ?";
 			$ok = $base->db->Execute($sql, array($plid));
 		} else {
 			$record = array();
 			$record['plname'] = $name;

 			if ($rs->EOF) {
 				$record['create_id'] = $user_id;
 				$record['create_time'] = 'now()';
 				$sql = $base->db->GetInsertSQL($rs, $record);
 				$ok = $base->db->Execute($sql);
 			} else {
 				$record['modify_id'] = $user_id;
 				$record['modify_time'] = 'now()';
 				$sql = $base->db->GetUpdateSQL($rs, $record, true);
 				$ok = $base->db->Execute($sql, array($plid));
 			}
 		}

 		if ($base->db->debug) {
 			myprint_r($record);
 			$base->db->rollbackTrans();
 			die('D.E.B.U.G');
 		}

 		if (!$ok) {
 			$base->db->rollbackTrans();
 		} else {
 			$base->db->commitTrans();
 		}

 		echo json_encode(array(
 			'success' => (bool) $ok,
 			'message' => $ok ? 'Ok' : 'Error',
 		));
 		die();
 	} /*}}}*/

	function sub_act_poly_setup_ruang ($base) /*{{{*/
 	{
 		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
 		$act = $this->get_var('act', '', 'txt');
 		$plid = $this->get_var('plid', '', 'int');
 		$prid = $this->get_var('id', -1, 'int');
 		$name = $this->get_var('name', '', 'txt');
 		$user_id = $this->S['userdata']->pid;
 		$base->db->beginTrans();

 		$rs = $base->db->Execute("SELECT * FROM poly_ruang WHERE prid = ?", array($prid));

 		if ($act == 'delete') {
 			$sql = "DELETE FROM poly_ruang WHERE prid = ?";
 			$ok = $base->db->Execute($sql, array($prid));
 		} else {
			if (!$plid) {
				die('Empty plid!');
			}
 			$record = array();
 			$record['plid'] = $plid;
 			$record['prname'] = $name;

 			if ($rs->EOF) {
 				$record['create_id'] = $user_id;
 				$record['create_time'] = 'now()';
 				$sql = $base->db->GetInsertSQL($rs, $record);
 				$ok = $base->db->Execute($sql);
 			} else {
 				$record['modify_id'] = $user_id;
 				$record['modify_time'] = 'now()';
 				$sql = $base->db->GetUpdateSQL($rs, $record, true);
 				$ok = $base->db->Execute($sql, array($prid));
 			}
 		}

 		if ($base->db->debug) {
 			myprint_r($record);
 			$base->db->rollbackTrans();
 			die('D.E.B.U.G');
 		}

 		if (!$ok) {
 			$base->db->rollbackTrans();
 		} else {
 			$base->db->commitTrans();
 		}

 		echo json_encode(array(
 			'success' => (bool) $ok,
 			'message' => $ok ? 'Ok' : 'Error',
 		));
 		die();
 	} /*}}}*/


	function sub_poly_push_mobile($base, $rows)/*{{{*/
  {
    $config = $this->set_config_api_upload($base);
    $rsid   = $config['rsid_v2'];
    $token  = $config['token_v2'];

    $arr = array();
    foreach ($rows as $r)
    {
      $arr[] = array(
        'did'        => (int) $r['did'],
        'name_short' => $r['name_short'],
        'rsid'       => $rsid,
        'is_active'  => ($r['is_mobile'] == 't'),
      );
    }

    $arr_data = array(
      'rskey' => $token,
      'rsid'  => $rsid,
      'data'  => $arr,
    );

    return $this->sub_PushApi($base, '/push/hospital_save_poli', 'add', json_encode($arr_data));
  }/*}}}*/

  function sub_poly_sync_mobile($base)/*{{{*/
  {
    $did         = $this->get_var('did', '', 'int');
    $dry         = $this->get_var('dry', '', 'int');
    $only_mobile = $this->get_var('only_mobile', '', 'int');
    $chunk_size  = 50;

    // Ambil poli. Hanya yang aktif (belum dihapus/inactive).
    $where = "WHERE COALESCE(is_del,'f') <> 't' AND COALESCE(is_inactive,'f') <> 't'";
    if ($did != '')       $where .= " AND did = " . (int) $did;
    if ($only_mobile == 1) $where .= " AND is_mobile = 't'";

    $sql = "SELECT did, name_short, COALESCE(is_mobile,'f') AS is_mobile
            FROM department
            $where
            ORDER BY did";
    $rs = $base->dbquery($sql);

    $rows = array();
    while (!$rs->EOF)
    {
      $rows[] = array(
        'did'        => $rs->fields['did'],
        'name_short' => $rs->fields['name_short'],
        'is_mobile'  => $rs->fields['is_mobile'],
      );
      $rs->MoveNext();
    }

    die($sql);

    $out  = '<pre>';
    $out .= 'Total poli ditemukan : ' . count($rows) . "\n";

    if ($dry == 1)
    {
      $out .= "MODE DRY-RUN (tidak ada yang dikirim)\n\n";
      foreach ($rows as $r)
        $out .= $r['did'] . ' | ' . $r['name_short'] . ' | is_mobile=' . $r['is_mobile'] . "\n";
      $out .= '</pre>';
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->assign('ONE', $out);
      $this->tpl = $tpl;
      return;
    }

    $ok = 0; $fail = 0;
    foreach (array_chunk($rows, $chunk_size) as $i => $chunk)
    {
      $result = $this->sub_PushApi_safe($base, $chunk);
      $dids   = $chunk[0]['did'] . '..' . $chunk[count($chunk) - 1]['did'];

      if ($result['success'])
      {
        $ok += count($chunk);
        $out .= 'Batch ' . ($i + 1) . " [did $dids] OK\n";
      }
      else
      {
        $fail += count($chunk);
        $out .= 'Batch ' . ($i + 1) . " [did $dids] GAGAL: " . htmlspecialchars($result['msg']) . "\n";
      }
    }

    $out .= "\nBerhasil : $ok\nGagal    : $fail\n</pre>";

    $tpl = $base->_get_tpl('one_var.html');
    $tpl->assign('ONE', $out);
    $this->tpl = $tpl;
  }/*}}}*/

  // Wrapper agar error API tidak menghentikan batch berikutnya
  function sub_PushApi_safe($base, $chunk)/*{{{*/
  {
    try
    {
      $res = $this->sub_poly_push_mobile($base, $chunk);
      $val = json_decode($res, true);

      // Sesuaikan pengecekan ini dengan format response API Anda
      $success = true;
      if (is_array($val))
      {
        if (isset($val['status']) && !in_array($val['status'], array('success', 'ok', 200, '200', true), true))
          $success = false;
        if (isset($val['error']) && $val['error'])
          $success = false;
      }
      return array('success' => $success, 'msg' => is_string($res) ? $res : json_encode($res));
    }
    catch (Exception $e)
    {
      return array('success' => false, 'msg' => $e->getMessage());
    }
  }/*}}}*/

}
?>
