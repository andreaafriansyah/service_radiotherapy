<?php
/**
 * @author M.Shandy
 * @edited by adit(a_d_i_t@yahoo.com)
 * @Last update by Jaya On Jan 29th 2004 11:34:05 WIB
 * @TODO : function sub_nurse_icd ...
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class Nurse extends Modules
{
	var $tpl = "";
	var $modname = "Pegawai";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function nurse(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("nurse: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("nurse: no submenu '$submenu' function");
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
      else return $this->sub_view_flow($base);
	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/nurse_flow.png');
		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu nurse module **/
  function sub_nurse_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
			$base->getLang('Tambah Data Pegawai') => '?mod=nurse_assign&act=add&' . MYSID,
			$base->getLang('Daftar Pegawai')=> '?mod=nurse_list&' . MYSID,
			//	$base->getLang('ICD Pasien') => '?mod=nurse_icd_search&' . MYSID,
			//	$base->getLang('Internal ICD Grouping')=> '?mod=icd_group&' . MYSID	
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

		/** Add Nurse data **/
	function sub_nurse_assign($base)/*{{{*/
	{
		$d = new DateParse();
		$tpl = $base->_get_tpl('nurse_assign.html');		
		$act= $this->Q['act'];
		$pid = $this->get_var('pid');
		$mod = $this->get_var('mod');
		$tpl->defineDynamicBlock('dept');
/*			
		if($this->get_var('act') == 'add' )
		{
			$tpl->assign(array(
				'RSP'	=>	'rowspan="3"',
				'USER_NAME'=>'<td bgcolor="F3F3F8" width="28%" height="17"><div align="right">'.$base->getLang('User Name').'</div>
        </td>',
				'PASS'=>'<tr align="left" valign="top"><td bgcolor="F3F3F8" width="28%" height="20"><div align="right">'.$base->getLang('Password').'</div></td>',
				'CONF_PASS'=>'<tr align="left" valign="top"> 
        <td bgcolor="F3F3F8" width="28%" height="20"> 
          <div align="right">'.$base->getLang('Confirm Password').'</div>
        </td>',
				'EUN'	=>	'<td bgcolor="#F5F5F5" height="17" width="54%"><div align="left"><input name="user_name" type="text" class="textbox" id="username" value="{VUSER_NAME}" size="30" maxlength="30"></td></div>
        </td></tr>',
				'EP1'	=>	'<td bgcolor="#F5F5F5" width="54%" height="20"> 
          <div align="left"><input name="pass" type="password" class="textbox" id="login" value="{VPASS}" size="15" maxlength="15"></div>
        </td></tr>',
				'EP2'	=>	'<td bgcolor="#F5F5F5" width="54%" height="20"> 
          <div align="left"><input name="pass1" type="password" class="textbox" id="login" value="{VPASS}" size="15" maxlength="15"></div>
        </td>'
			));
		}
		else
		{
			$tpl->assign(array(
				'RSP'	=>	'',
				'USER_NAME'=>'<td bgcolor="F3F3F8" width="28%" height="17" ><div align="right"></div></td>',
				'PASS'=>'',
				'CONF_PASS'=>'',
				'EUN'	=>	'<td bgcolor="#F5F5F5" height="19" ><div align="left"><input name="change_pass" type="button" id="changepass" value="'.$base->getLang('Ganti Password').'" class="buttons" onClick="NewWindow(\'?mod=nurse_login&pid='.$pid.'&'.SID.'\',\'nurse\',\'470\',\'230\',\'no\');return false;"></div></td>',
				'EP1'	=>	'',
				'EP2'	=>	'',
				
			));
		}
*/	
		//combo buat tenaga medis by rino 
		$sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status<>1";
		$rs_tenaga = $base->dbquery($sql_tenaga);
		
		$rs_tenaga2=$rs_tenaga->getmenu2('id_tenaga',$this->get_var('id_tenaga',$rs->fields['tmid']),true,false,0,'id =\"id_tenaga\"');
		$tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);
		
		$this ->_fill_tpl_static_vars($base,$d,$tpl);  //static
		$this ->_fill_dynamic_vars($base,$d,$tpl,$rs);  //dynamic
			if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}
      //Departemen
      /*$sql = "SELECT a.did,a.name_short,b.ddid
        FROM department a
        LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid=-1
        WHERE a.admit_inpatient='t' OR a.admit_outpatient='t'
        ";
      */
      $sql = "SELECT a.did,a.name_formal,a.name_short,b.ddid
        FROM department a
        LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid=-1
        WHERE 
				-- a.dept_type='1' AND 
				a.is_inactive='f' AND a.is_del='f'
        ";
	   $rs = $base->dbquery($sql);
		
      if($rs->EOF) $tpl->assign('dept','');
      $no=0;
      while(!$rs->EOF)
      {
        for($a=0;$a<4;$a++)
        {
          ($rs->fields['ddid'] != '')? $check ="CHECKED" :$check = "";
          ($a == 0 )?$tr = "<tr>": $tr = "";
          ($a == 3 )?$tre = "</tr>": $tre = "";
          $tpl->assignDynamic('dept',array(
                'TR' =>$tr,
                'TRE' =>$tre,
                'VNO' => $no,
                'VDID'  =>$rs->fields['did'],
                'VDDID' =>$rs->fields['ddid'],
                'VNAME_DEPT' =>$rs->fields['name_short'],
                'CHECK'=>$check
                ));
          if($rs->fields['did'] != '')$tpl->parseConcatDynamic('dept');
          $rs->moveNext();
          $no++;
        }
      }
	  $tpl->assign(array('Ya'=>$base->getLang('ya'),
	  	'Tidak'=>$base->getLang('tidak'),
		'(Ayah/Ibu/Suami/Istri/Marga)'=>$base->getLang('(ayah/ibu/suami/istri)'),
		));

		$this ->tpl =& $tpl ;
	}/*}}}*/
	
	/** Search nurse **/
	function sub_nurse_search($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_search.html');
		$nam_dok = $this->Q['nama_nurse'];
		$is_nurse = $this->get_var('is_nurse');
		$is_discharged = $this->get_var('is_discharged','f');
		
		if ($is_nurse == 'f')
		{
			$s[0] = "checked";
			$s[1] = "";
			$s[2] = "";
		}
		else if($is_nurse == 't')
		{
			$s[0] = "";
			$s[1] = "checked";
			$s[2] = "";
		} 
		else 
		{
			$s[0] = "";
			$s[1] = "";
			$s[2] = "checked";
		}
		
		($nam_dok != '' )? $tpl->assign('VNAMA_NURSE', $nam_dok) : $tpl->assign('VNAMA_NURSE', '');
		
		//assign static
		$tpl->assign(array(
				'AHREF' => '?',
				'TITLE' => $base->getLang('Cari Data Pegawai'),
				'CARI_NURSE' => $base->getLang('Nama'),
				'vnut' => $s[1],
				'vnuf' => $s[0],
				'vnu_all' => $s[2],
				'CARI_NURSE' => $base->getLang('Nama'),
				'HIDDEN' => "<input type=hidden name=\"mod\" value=\"nurse_search_result\">",
				'FIND' => $base->getLang('CARI'),
				'Pegawai_adalah_perawat?'=>$base->getlang('Pegawai adalah perawat?'),
				'Ya'=>$base->getlang('Ya'),
				'Tidak'=>$base->getlang('Tidak'),
				'Semua'=>$base->getlang('Semua'),
				'SID'    => MYSID, 
				'chk_disc_f' => ($is_discharged=="f")? "checked" : "",
		                'chk_disc_t' => ($is_discharged=="f")? "" : "checked",
				));
		
		$this->tpl = $tpl;
	}/*}}}*/

	/** View List Nurses **/
  function sub_nurse_list($base)/*{{{*/
  {
    $base->db->debug=0;
    // if($_SESSION['userdata']->pid=='1') $base->db->debug=true; 
	$is_print = $this->get_var('is_print');
	$is_discharged = $this->get_var('is_discharged','f');

	if ($is_print == 't') {
		$tpl = $base->_get_tpl('nurse_list_prn.html');		
		if ($this->get_var('is_excel') == 't') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=list_daftar_karyawan.xls');
		}
	} else {
    		$tpl = $base->_get_tpl('nurse_list.html');
	}

		$nama_nurse = $this->Q['nama_nurse'];
		$nama_nurse = strtolower($nama_nurse);
		$is_nurse = $this->get_var('is_nurse','t');
		$d = new dateParse();
		
    $tpl->defineDynamicBlock('row');
    $tpl->assign('LIST',$base->getLang('Hasil Pencarian Pegawai'));

	$addSql = '';
	$addSql .= ($is_nurse !='0') ? " AND a.is_nurse='$is_nurse' " : "";

	if($is_discharged!='')
        $addSql .= " AND b.is_discharged='".$is_discharged."' ";

    $sql = "SELECT 
              a.name_real,a.name_marga,a.pid,b.short_id,a.ph_code,a.ph_nr,a.mobile_nr, 
              a.sex,b.job_function_title,b.ir_code,b.date_join,b.is_discharged,a.is_nurse, b.empid
							, a.esign_certified
            FROM person a,emp b 
            WHERE a.pid=b.pid AND (a.is_nurse='t' OR a.is_emp='t') AND a.is_doctor is not true {$addSql}";
						//AND b.is_discharged='f'

		if($nama_nurse != '')
		{
		$sql .= " AND ((LOWER(a.name_real) LIKE '%%{$nama_nurse}%%') or (LOWER(a.name_marga) LIKE '%%{$nama_nurse}%%')) ORDER BY a.name_real";
		}else{
		$sql .= " ORDER BY LOWER(a.name_real)";
		}
    	
		if ($is_print == 't') {
			$rs = $base->dbQuery($sql);
			$no = 1;
    		} else { 						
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
		}

		if ($rs->EOF)
    {
			$tpl->assign('KOSONG',"<tr align='center'><td colspan='7' bgcolor=\"#EEEEEE\">".$base->getLang('Tidak ada perawat yang bernama')." '$nama_nurse' ... </td></tr>");
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {

			//$cek_sts=$rs->fields['is_discharged'];
			if($rs->fields['is_discharged']=='f'){
				$sts=''.$base->getLang('Aktif').'';
			}else{
				$sts=''.$base->getLang('Tidak Aktif').'';
			}

			if ($rs->fields['is_nurse'] == 'f')
			{
				$is_nurse = $base->getLang('Tidak');
			}
			else
			{
				$is_nurse = $base->getLang('Ya');
			}
			
			$jk = ($rs->fields['sex'] =='f') ? 'P' : 'L' ;
			$nama = ($is_print == 't') ? "($jk) ".$rs->fields['name_real'] : "<a href='?mod=nurse_detail&pid={$rs->fields['pid']}'>{$rs->fields['name_real']} {$rs->fields['name_marga']} {$rs->fields['ir_code']}</a>";

			$tpl->assign('KOSONG', '');
			      $tpl->AssignDynamic('row', array(
				'VNO' => $no++,
            'TITEL'   => '&nbsp;' . $rs->fields['short_id'],
				'NAMA'    => $nama,
						'VSEX'    =>$this->get_sex_image($rs->fields['sex']),
						'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
            'JABATAN' => '&nbsp;' . $rs->fields['job_function_title'],
						'TELEPON' => '&nbsp;' . $rs->fields['ph_code'].'-'. $rs->fields['ph_nr'],
						'MOBILE' => '&nbsp;' . $rs->fields['mobile_nr'],
						'JOIN' =>  '&nbsp;' . $d->isodate2string($rs->fields['date_join']),
						'STATUS'=> $is_nurse,
            'DEPARTEMENT' => $base->getLang('DEPARTEMEN'),
            'GUDANG'  => $base->getLang('GUDANG'),
            'AKTIVASI'  => $base->getLang('AKTIVASI'),
            'VPID'  => $rs->fields['pid'],
            'SID' => MYSID,
            'VEMPID'  => $rs->fields['empid'],
						'VESIGN' => $rs->fields['esign_certified'] == 't' ? '<label style="color: green;">Certified</label>' : '<label style="color: red;">Not Certified</label>',
						));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	
	$link_excel = explode('?',$_SERVER['REQUEST_URI']);
	$link_excelnya = $link_excel[1]."&is_excel=t";
	$tpl->assign(array(
		'Titel'			=>$base->getLang('Title'),
		'Nama'			=>$base->getLang('nama'),
		'Jabatan'		=>$base->getLang('jabatan'),
		'Telepon'		=>$base->getLang('Telepon'),
		'Tanggal_Masuk'	=>$base->getLang('Tanggal masuk'),
		'Perawat'		=>$base->getLang('perawat'),
		'Plafon'		=>$base->getLang('PLAFON'),
		'BRG'    		=> $base->getLang('Barang'),
    'FUNGSI'    => $base->getLang('Fungsi'), 
		'LINK_EXCEL' => $link_excelnya,
		));
			

	    $this->tpl = $tpl;
  }/*}}}*/

	/** view detail nurse data */
	
	function sub_nurse_detail($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_detail.html');
		$d = new DateParse;
		$pid =$this->get_var('pid');
		$tpl->defineDynamicBlock('dept');
		if($pid == '')
		{
		$this->sub_view_flow($base);
		return ;
		}

		$sql = "SELECT a.*,b.*,c.* FROM emp b,person a LEFT JOIN web_users c ON c.pid='$pid' WHERE (a.is_nurse='t' OR a.is_emp='t') AND a.pid='$pid' AND b.pid=a.pid" ;						
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}else{
			$tpl->assign('VEMPID',$rs->fields['empid']);
		}

		$tpl->assign('VPID',$pid);
		//die($pid.'stop');
		$this->_fill_tpl_static_vars($base,$d,$tpl);
		$this->_fill_dynamic_vars($base,$d,$tpl,$rs);
	  //dept
    $sql_dept = "select a.did,a.name_short,a.dept_code,b.did as isi from department a,doctor_dept b WHERE a.did=b.did AND
      b.empid='{$rs->fields['empid']}' order by a.did";
    $rs       = $base->dbQuery($sql_dept);
    if($rs->EOF)$tpl->assign('dept','');
    while(!$rs->EOF)
    {
      for($a=0;$a<4;$a++)
      {
        ($rs->fields['isi'] != '')? $field .= "<td width=\"25%\" bgcolor=\"#EAEAEA\"> - ".$rs->fields['name_short']."</td>" : $field .= "<td bgcolor=\"#EAEAEA\">&nbsp;</td>" ;

        $tpl->assignDynamic('dept',array(
              'VDEPT_TARGET' =>$field
              ));
        $rs->moveNext();
      }
      $tpl->parseConcatDynamic('dept');
      $field = '';
    }
			
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_nurse_act_detail($base)/*{{{*/
  	{
			$tpl = $base->_get_tpl('nurse_assign.html');
       $tpl->defineDynamicBlock('dept');
			$d = new DateParse;
		
	    if ($this->P['pid'] == '' || $this->P['edit'] == '')
    	{
				return $this->sub_nurse_detail($base);
    	}
			$pid = $this->get_var('pid');
			$tpl->assign('VPID',$pid);
			
			
			$sql = "SELECT a.*,b.*,c.login_name,c.login_pass,
							date_part('day',date_birth) as bday, 
            	date_part('month',date_birth) as bmonth, 
            	date_part('year',date_birth) as byear,
							
							date_part('day',date_join) as join_bdate, 
            	date_part('month',date_join) as join_bmonth, 
            	date_part('year',date_join) as join_byear,
							
							date_part('day',date_exit) as exit_bdate, 
            	date_part('month',date_exit) as exit_bmonth, 
            	date_part('year',date_exit) as exit_byear,

							date_part('day',contract_start) as con_start_bdate, 
            	date_part('month',contract_start) as con_start_bmonth, 
            	date_part('year',contract_start) as con_start_byear,
							
							date_part('day',contract_end) as con_end_bdate, 
            	date_part('month',contract_end) as con_end_bmonth, 
            	date_part('year',contract_end) as con_end_byear
								
							FROM emp b,person a LEFT JOIN web_users c ON c.pid='{$this->P['pid']}'	WHERE a.pid='{$this->P['pid']}' AND b.pid='{$this->P['pid']}'";

			$rs = $base->dbquery($sql);
			/*
			$tpl->assign(array(
				'RSP'	=>	'',
				'USER_NAME'=>'<td bgcolor="F3F3F8" width="28%" height="17" ><div align="right"></div></td>',
				'PASS'=>'',
				'CONF_PASS'=>'',
				'EUN'	=>	'<td bgcolor="#F5F5F5" height="19" ><div align="left"><input name="change_pass" type="button" id="changepass" value="'.$base->getLang('Ganti Password').'" class="buttons" onClick="NewWindow(\'?mod=nurse_login&pid='.$this->P['pid'].'&'.SID.'\',\'nurse\',\'470\',\'230\',\'no\');return false;"></div></td>',
				'EP1'	=>	'',
				'EP2'	=>	'',
				'VPID'	=>	$pid,
			));
*/
			
			//combo buat tenaga medis by rino 
			$sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status<>1";
			$rs_tenaga = $base->dbquery($sql_tenaga);

			$rs_tenaga2=$rs_tenaga->getmenu2('id_tenaga',$this->get_var('id_tenaga',$rs->fields['tmid']),true,false,0,'id =\"id_tenaga\"');
			$tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);
			
			$this->_fill_tpl_static_vars($base,$d,$tpl);
			
		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}
			
		$this->_fill_dynamic_vars($base,$d,$tpl,$rs);

		# s : myTask : soap perawat dept
      /*$qdept = "SELECT 'Farmasi Klinis', 'farmasi' UNION ALL
                SELECT 'Fisioterapi', 'fisio' UNION ALL
                SELECT 'Speech Therapist', 'speech' UNION ALL
                SELECT 'Occupation Therapist', 'occupation' UNION ALL
                SELECT 'Gizi', 'gizi'";
      $rdept = $base->dbQuery($qdept);
      $nurse_dept = $rdept->getMenu2('nurse_dept', $rs->fields['nurse_dept'], true, false, 0, 'class="input-sm" id="nurse_dept"');

      $tpl->assign(array(
      	'NURSE_DEPT' => $nurse_dept
      ));*/
    # e : myTask : soap perawat dept

		$mod = $this->get_var('mod');
					
		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}
      //Departemen
      $empid =$base->dbGetOne("SELECT empid FROM emp WHERE pid = '$pid'");
	  /*
	  $sqe = "select b.*
				from emp a
     				left join doctor_dept b ON (a.empid=b.empid)
				where pid='$pid'";
		$re = $base->dbQuery($sqe);
		if(!$re->EOF)
			while(!$re->EOF)
			{
				
				$re->moveNext();
			}
		*/
      /*$sql = "SELECT a.did,a.name_formal,a.name_short,b.ddid
        FROM department a
        LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid='{$empid}'
        WHERE a.admit_inpatient='t' OR a.admit_outpatient='t' AND a.dept_type='1' AND a.is_inactive='f' AND is_del='f'
        ";*/
      $sql = "SELECT a.did,a.name_formal,a.name_short,b.ddid
        FROM department a
        LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid='{$empid}'
        WHERE 
				-- a.dept_type='1' AND 
				a.is_inactive='f' AND a.is_del='f'
        ";
		/*
		$sql = "SELECT a.did,a.name_formal,a.name_short,b.ddid
				FROM department a
				LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid=-1
				WHERE 
						a.dept_type='1' AND 
						a.is_inactive='f' AND a.is_del='f'
		";
		*/
      $rs = $base->dbquery($sql);

      if($rs->EOF) $tpl->assign('dept','');
      $no=0;
      while(!$rs->EOF)
      {

        for($a=0;$a<4;$a++)
        {
          ($rs->fields['ddid'] != '')? $check ="CHECKED" :$check = "";
		  //($rs->fields['did'] == $re->fields['did'])? $check ="CHECKED" :$check = "";
          ($a == 0 )?$tr = "<tr>": $tr = "";
          ($a == 3 )?$tre = "</tr>": $tre = "";
          $tpl->assignDynamic('dept',array(
                'TR' =>$tr,
                'TRE' =>$tre,
                'VNO' => $no,
                'VDID'  =>$rs->fields['did'],
                'VDDID' =>$rs->fields['ddid'],
                'VNAME_DEPT' =>$rs->fields['name_short'],
                'CHECK'=>$check
                ));
          if($rs->fields['did'] != '')$tpl->parseConcatDynamic('dept');
          $rs->moveNext();
          $no++;
        }
      }
							
			$this->tpl = $tpl;
  	}/*}}}*/

 /** act insert / update nurse */	
	function sub_nurse_register($base)/*{{{*/
	{
		// if($this->S['userdata']->pid==1) $base->db->debug = true;

		//check
		$pid = @intval($this->P['pid']);
		$pid_delete=@intval($this->Q['pid']);
		$empid_delete=@intval($this->Q['empid']);
		$act= $this->Q['act'];

    $esign_name=$this->get_var('esign_name', '', 'txt');
    $esign_other=$this->get_var('esign_other', '', 'txt');
    $esign_certified=$this->get_var('esign_certified', 'f', 'txt');

    $email=$this->get_var('email', '', 'txt');

		if($pid == '' && $pid_delete == '')
		{
			if ((!$this->P['sex']))
			{
				$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
				$this->sub_nurse_assign($base);
				return;
			}
		}

		$record = $this->_fill_record_from_db();
		$record2 = $this ->_fill_record_from_db_emp();

		$record3 = array(
								'login_name' =>strtolower($this->P['user_name']),
								'login_pass' =>md5($this->get_var('pass')),
								'modify_id' =>$_SESSION['userdata']->pid,
								'modify_time' => date("Y-m-d H:i:s")
								);

		if($act != '') // delete
		{
			$sql = "DELETE FROM person WHERE pid='$pid_delete'";
			$base->dbquery($sql);
			return $this->sub_nurse_search($base);
		}

   	if (!$pid)
    {	
			loadclass('modules.doctor');
			$newpid = doctor::get_next_doctor_id($base);
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record2['create_id'] = $_SESSION['userdata']->pid;
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			$record['tmid'] = $this->get_var('id_tenaga');
			$record['pid'] = $newpid;
			$record['fgid'] = $this->get_var('fgid');

      $record['email'] = $email;
      // B: e-Sign
      $record['esign_name'] = $esign_name;
      $record['esign_other'] = json_encode(array('data' => $esign_other));
      //$record['esign_certified'] = $esign_certified;

			// Cek dlu apakah perlu update uuid_data
			$email_changed = ($rs->fields['email'] != $record['email']); // Cek apakah email berubah
			$mobile_changed = ($rs->fields['mobile_nr'] != $record['phone']); // Cek apakah nomor telepon berubah

			// Update esign_uuid hanya jika:
			// Email atau nomor telepon berubah
			if ($email_changed || $mobile_changed) {
				$record['esign_uuid'] = null;
			}
      // E: e-Sign

			//unset($record['pid']);
	  		//insert
			#echo '<pre>';
			#print_r($record);
			#echo '<pre>';
			$sql = "SELECT * FROM person WHERE pid= -1";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$record);
			#die($sql);
			$rs_ins = $base->dbquery($sql);
			$base->kcfg['soft_error'] = true;

			$base->db->beginTrans();			

			if ($rs_ins)
			{
				//$sql = "SELECT currval('person_pid_seq') as newid FROM person";
				//$newpid = $base->dbquery($sql);
				//$record2['pid'] = $newpid->fields['newid'];				
				$record2['pid'] = $newpid;				

				$sql = "SELECT * FROM emp WHERE empid= -1";
				$rs2 = $base->db->Execute($sql);
		  		$sql = $base->db->GetInsertSQL($rs2, $record2);
				$rs = $base->dbquery($sql);
			}
			
			if ($rs)
			{
        $sql_did = "SELECT currval('emp_empid_seq')";
        $new_rec['empid'] = $base->dbGetOne($sql_did);

        foreach($this->P['did'] as $k =>$v)
        {
          if($this->P['num_row'][$k] != '' && $this->P['ddid'][$k] == '') // add
          {
            $new_rec['did'] = $this->P['did'][$k];
            $rs3=$base->db->Execute("SELECT * FROM doctor_dept WHERE 1=2");
            $sql3 = $base->db->GetInsertSQL($rs3, $new_rec);
            $rs = $base->dbquery($sql3);
            if(!$rs) break ;
          }
        }

/*				if($rs)
					{	
						$record3['create_id'] = $_SESSION['userdata']->pid;
						$record3['pid'] = $newpid->fields['max'];
						$sql="select * from web_users where login_id = -1";
						$rs7 = $base->db->execute($sql);
						$sql = $base->db->GetInsertSQL($rs7,$record3);
						$rs = $base->dbquery($sql);
					} */
				$base->db->commitTrans();
			}
			else
			{
				$base->db->rollBackTrans();
			}

    } 
		else 
		{
      //update
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			$record['tmid'] = $this->get_var('id_tenaga');
			$record['fgid'] = $this->get_var('fgid');

      $record['email'] = $email;
      // B: e-Sign
      $record['esign_name'] = $esign_name;
      $record['esign_other'] = json_encode(array('data' => $esign_other));
      $record['esign_certified'] = $esign_certified;

			// Cek dlu apakah perlu update uuid_data
			$email_changed = ($rs->fields['email'] != $record['email']); // Cek apakah email berubah
			$mobile_changed = ($rs->fields['mobile_nr'] != $record['phone']); // Cek apakah nomor telepon berubah

			// Update esign_uuid hanya jika:
			// Email atau nomor telepon berubah
			if ($email_changed || $mobile_changed) {
				$record['esign_uuid'] = null;
			}
      // E: e-Sign

			//$record['modify_time'] = "";
			//$record2['modify_time'] = "";
			$sql = "SELECT * FROM person WHERE pid = '$pid' ";
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $record);

			$sql = "SELECT * FROM emp WHERE pid = '$pid'";
			$rs2 = $base->db->Execute($sql);
			$newsql2 = $base->db->GetUpdateSQL($rs2, $record2);
  
      //doctor_dept
      $new_rec['empid'] = $base->dbGetOne("SELECT empid FROM emp WHERE pid = '$pid'");
	  //$sqm = "select max(ddid)+1 as ddid from doctor_dept";
	  //$mddid = $base->dbGetOne($sqm);
      foreach($this->P['did'] as $k =>$v)
      {
        if($this->P['ddid'][$k] != '' && $this->P['num_row'][$k] == '')//del
        {
          $rs_dept[]="DELETE FROM doctor_dept WHERE empid='{$new_rec['empid']}' AND did='{$this->P['did'][$k]}'";
        }
        elseif($this->P['ddid'][$k] == '' && $this->P['num_row'][$k] != '')//insert
        {
		  //$new_rec['ddid'] = $mddid++;
          $new_rec['did'] = $this->P['did'][$k];
          $rs3=$base->db->Execute("SELECT * FROM doctor_dept WHERE 1=2");
          $rs_dept[] = $base->db->GetInsertSQL($rs3, $new_rec);
        }
      }

			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();

		  if($newsql!='')$rs = $base->dbquery($newsql);

      if (($rs) && ($newsql2 != ''))$rs = $base->dbquery($newsql2);

      if (!empty($rs_dept))
      {
        foreach($rs_dept as $k => $v)
        {
          if(!$rs)break;
          $rs = $base->dbquery($v);
        }
      }

      if($base->db->debug == true)
      {
      	$base->db->rollBackTrans();
      	die('DEBUG');
      }

      if ($rs)
      {
        $base->db->commitTrans();
      }
      else
      {
        $emsg = $base->db->errormsg();
        $base->db->rollBackTrans();
      }
    }
	

		$base->kcfg['soft_error'] = false;

		//if error ...
		if ($rs == FALSE)
		{
				$this->page_msg = $base->getLang('Ada kesalahan  : ').$sql." ". $emsg;
				$this->sub_nurse_assign($base);
				return;
		}
			
		if ($pid == '')
		{
		  $this->Q['pid'] = $newpid->fields['max'];
		  $this->P['pid'] = $newpid->fields['max'];
		} else {
		  $this->Q['pid'] = $pid;
		  $this->P['pid'] = $pid;
		}

		if($pid=='') $pid = $newpid;

		die("<script>alert('Data Berhasil Disimpan.'); window.location.replace('?mod=nurse_detail&pid=".$pid."');</script>");
		//$this->sub_nurse_detail($base);
	}/*}}}*/

	function sub_nurse_login($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_login_new.html');
		$d = new DateParse;
		$pid =@intval($this->Q['pid']);
		$sid =$this->get_var('sid');
		$pass =$this->get_var('pass');
		$conf =$this->get_var('conf_pass');
		$tpl->assign(array(
				 'TITLE' => $base->getLang('GANTI PASSWORD'),
				 'NAMA_NURSE'=> $base->getLang('Nama'),
				 'LOG_NAME'=> $base->getLang('User Name'),
				 'PASS_LAMA'=> $base->getLang('Password Lama'),
				 'PASS'=> $base->getLang('Password Baru'),
				 'KONF_PASS'=>$base->getLang('Confirm Password'),
				 'SUBMIT'=>$base->getLang('Submit'),
				 'VPID'	=>	$pid,
				 'SID'=>SID
				 ));
		$sql="SELECT * FROM web_users WHERE pid=$pid";
		$rs  = $base->dbquery($sql);
		$sql1="SELECT a.*,b.short_id,b.ir_code FROM person a,emp b WHERE a.pid=$pid AND a.is_nurse='t' AND b.pid=a.pid";
		$rs1  = $base->dbquery($sql1);
		$tpl->assign(array(
							'VLOGIN_NAME' => $rs->fields['login_name'],
							'VNAMA_NURSE'=> $rs1->fields['short_id'].' '.$rs1->fields['name_real'].' '.$rs1->fields['name_marga'].' '.$rs1->fields['ir_code']
							));
		$this->tpl = $tpl;
	}/*}}}*/

	
	function sub_nurse_login_act($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_login.html');
		$d = new DateParse;
		$pid =$this->get_var('pid');
		$pass =md5($this->get_var('pass'));
		$conf =$this->get_var('conf_pass');
		
		$tpl->assign(array(
				 'TITLE' => $base->getLang('Password Telah Diganti'),
				 'NAMA_NURSE'=> $base->getLang('Nama'),
				 'VPID'	=>	$pid,
				 'SID'=>SID
				 ));

		$sql="UPDATE web_users SET login_pass='{$pass}' WHERE pid=$pid";
	    $rs=$base->dbquery($sql);
		
		$sql1="SELECT a.*,b.short_id,b.ir_code FROM person a,emp b WHERE a.pid=$pid AND a.is_nurse='t' AND b.pid=a.pid";
		$rs1  = $base->dbquery($sql1);
		$tpl->assign(array(
							'VNAMA_NURSE'=> $rs1->fields['short_id'].' '.$rs1->fields['name_real'].' '.$rs1->fields['name_marga'].' '.$rs1->fields['ir_code']));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_nurse_icd_search_old($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_icd_search.html');
		$regpid = $this->Q['regpid'];
		$pid = $this->Q['pid'];
		$icd_only = $this->Q['icd_only'];
		$is_discharge = $this->Q['is_discharge'];	
    $did = $this->get_var('did');
    $hcid = $this->get_var('hcid');
		if($icd_only !='')
		{
		$check ="CHECKED";
		}else{
		$check ="";
		}
		if($is_discharge !='')
		{
		$check_discharge="CHECKED";		  		
		}
		else
		{
		$check_discharge="";
		}
		($regpid != '' )? $tpl->assign('VREGPID', $regpid) : $tpl->assign('VREGPID', '');
    
    $sql_dep = "SELECT name_short, did FROM department WHERE dept_type = '0'
                AND is_del = FALSE AND is_sub_dept = true ORDER BY name_short";
    $rs_dep = $base->dbQuery($sql_dep);
    $cb_dp = $rs_dep->getMenu2('did', $did, true, false, 0, '');
    
    $sql_class = "SELECT class_name, hcid FROM hotel_class ORDER BY class_name";
    $rs_class = $base->dbQuery($sql_class);
    $cb_class = $rs_class->getMenu2('hcid', $hcid, true, false, 0, '');

		//assign static
		$tpl->assign(array(
			'AHREF' => '?',
			'TITLE' => $base->getLang('Cari Data ICD-10 Pasien'),
			'CARI_REGPID' => $base->getLang('No. Rekam Medis'),
			'CEK_ICD' => $base->getLang('Hanya pasien yang belum mempunyai data ICD'),
			'IS_DISCHARGE' => $base->getLang('Hanya pasien yang sudah discharge/keluar'),
			'HIDDEN' => "<input type=hidden name=\"mod\" value=\"nurse_icd_search_result\">",
			'FIND' => $base->getLang('CARI'),
			'CHECK' =>$check,
			'CHECK_DISCHARGE' => $check_discharge,
			'VREGPID' =>$regpid,
			'PID' =>$pid,
			'NAMEREAL'=>$this->Q['name_real'],
			'VCOMBO_DEPT' => $cb_dp,
			'VCOMBO_KELAS'  => $cb_class,
			'SID'		=>MYSID
		));

		$this->tpl = $tpl;
	}/*}}}*/


	/** View List pasien ICD**/
  function sub_nurse_icd_search_result_olddd($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('nurse_icd_search_result.html');
		$pid = $this->Q['pid'];
        if (!empty($pid)) {
            if (strpos($pid, '-')) {
                $tmp = explode('-', $pid);
                $pid = implode('', $tmp);
            }
            settype($pid, 'int');
        }

		$icd_only = $this->Q['icd_only'];
		$is_discharge = $this->Q['is_discharge'];
    $did = $this->get_var('did');
    $hcid = $this->get_var('hcid');
		$d = new dateParse();

		if($icd_only !='')
		{
		$icd_cek = " AND b.regpid NOT IN (select regpid from patient_icd group by regpid) " ;
		$check ="CHECKED";
		$icd_str = "data ICD";
		}else{
		$icd_cek =  "";
		$check ="";
		$icd_str = "data";
		}
		// Edited By Rio (Wed Mar  3 11:52:41 WIT 2004) 	
		if($is_discharge !='')
		{
		$discharge_cek = " AND b.is_discharged='t'";
		$check_discharge="CHECKED";
		}
		else
		{
		$discharge_cek = "";
		$check_discharge="";
		}
		//---------------
		$cek_regpid = ($regpid != '' )? "AND b.regpid LIKE '%%{$regpid}%%'" : ""; 
		$cek_pid = ($pid != '' )? " AND b.pid = '{$pid}'" : ""; 
		$cek_name_real= ($this->Q['name_real'] != '' )? "AND lower(a.name_real) LIKE '%%".strtolower($this->Q['name_real'])."%%'" : ""; 
		
		$tpl->defineDynamicBlock('row');
    		$tpl->assign(array(
		'LIST' =>$base->getLang('List Pasien'),
		'No.RM'=>$base->getLang('No.RM'),
		'Nama'=>$base->getLang('Nama'),
		'Umur'=>$base->getLang('Umur'),
		'No.Registrasi'=>$base->getLang('No.Registrasi'),
		'Tgl.Registrasi'=>$base->getLang('Tgl.Registrasi'),
		'Departemen'=>$base->getLang('Departemen'),
		'Penjamin'=>$base->getLang('Penjamin'),
		'Fungsi'=>$base->getLang('Fungsi'),
		'Lihat_Data_ICD_Pasien'=>$base->getLang('Lihat Data ICD Pasien'),
		
		));
		// ORIGINAL
		//$sql = "SELECT distinct(myconcats(a.name_real,a.name_marga))as name,a.pid,b.regpid,a.sex,b.reg_date,
		//	( select name_short from department where did = b.current_dept_nr)as dept
		//	FROM person a,regpatient b,patient_icd c,department z 
		//	WHERE a.pid=b.pid {$icd_cek} {$cek_regpid} AND a.is_dead='f' AND b.is_discharged='f' 
		//	AND b.current_dept_nr=z.did AND z.dept_code<>'rad' AND z.dept_code<>'lab' order by b.regpid";

		// EDITED BY RIO (Wed Mar  3 11:52:41 WIT 2004)
        // Updated by Firman Wandayandi <firman@php.net>, 2004/12/27 13:10:04
        // - Changed SQL select order to reg_date desc.
    $addsql = "";
    $addsql .= ($did != "") ? " AND b.current_dept_nr={$did} " : "";
    $addsql .= ($hcid != "") ? " AND d.hcid={$hcid} " : "";
    //$base->db->debug = true;
    
        //tambahan erik, ganti sql 21 okt 10    
		$sql = "SELECT distinct(myconcats(a.name_real,a.name_marga))as name,a.pid,b.regpid,a.sex,b.reg_date,
                       ( select name_short from department where did = b.current_dept_nr)as dept,
                       AGE(cast(cast(a.date_birth as text) as timestamp)) as umur
                       , a.ifirm_id, z.did,  e.jml_icd
                FROM person a,department z,regpatient b
                  LEFT JOIN hotel_bed c ON(b.current_bed_nr=c.hbid)
                  LEFT JOIN hotel_room d ON (c.hrid=d.hrid)
                  LEFT JOIN (SELECT regpid, COUNT(paid) as jml_icd FROM patient_icd GROUP BY regpid) e ON (e.regpid=b.regpid)
                WHERE a.pid=b.pid {$icd_cek} {$cek_pid} {$discharge_cek} {$cek_name_real} 
                  AND b.current_dept_nr=z.did
                  AND a.pid > 0
                  AND b.current_dept_nr not in (15,16,27,57)  
                  {$addsql}
                ORDER BY b.reg_date DESC, b.regpid";
						//echo "<pre>($sql)</pre>";
		//AND b.parent_regpid IS NULL
		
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
		$tpl->assign('KOSONG',"<tr align='center'><td colspan='6' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada')." ".$icd_str." ".$base->Getlang('pasien')." </td></tr>");
      	$tpl->assign('row','');
    }
		$num = @intval($this->Q['ror'])*15;
		$no = 1;
    while (!$rs->EOF)
    {
		$umur = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
			$tpl->assign('KOSONG', '');
			      $tpl->AssignDynamic('row', array(
              'VPEN'  => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
            	'VRM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VREGPID' =>$this->get_admit_id($rs->fields['regpid']),
				'VUMUR'		=>$umur,
				'VREGPID2' =>$rs->fields['regpid'],
				'VPID' =>$rs->fields['pid'],
				'VDID'	=> $rs->fields['did'],
				'TITEL'   => '&nbsp;' . $rs->fields['short_id'],
            	'NAMA' => $rs->fields['name'],
				'VSEX'    =>$this->get_sex_image($rs->fields['sex']),
				'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
				'VTGL_REG' =>  $d->dbtstamp2string($rs->fields['reg_date']),
				'VDEPT'		=> $rs->fields['dept'],
				'SID'			=>MYSID,
        'BGCOLOR' => ($rs->fields['jml_icd'] > 0) ? "#ccffcc" : "",
				));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
			$no++;
    }

	    $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_nurse_icd_search($base)/*{{{*/
	{
		//$base->db->debug=true;
		
		$tpl = $base->_get_tpl('nurse_icd_search.html');
		$regpid = $this->Q['regpid'];
		$pid = $this->Q['pid'];
		$icd_only = $this->Q['icd_only'];
		$is_discharge = $this->Q['is_discharge'];	
		$did = $this->get_var('did');
		$hcid = $this->get_var('hcid');
		$is_inp = $this->get_var('is_inp');
		$is_soap = $this->get_var('is_soap');
		$icd_only = $this->get_var('icd_only');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		
		if($icd_only !='')
		{
			$check ="CHECKED";
		}else{
			$check ="";
		}
		
		if($is_discharge !='')
		{
			$check_discharge="CHECKED";		  		
		}
		else
		{
			$check_discharge="";
		}
		
		$d = new dateParse();
		$dp = new dateParse();
		$d=$this->get_var('d');
		$m=$this->get_var('m');
		$y=$this->get_var('y');
		$d2=$this->get_var('d2');
		$m2=$this->get_var('m2');
		$y2=$this->get_var('y2');
		if (!$d) $d=date("d");
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		if (!$d2) $d2=date("d");
		if (!$m2) $m2=date("m");
		if (!$y2) $y2=date("Y");
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		
		$tgls .= "<select name=\"d\">\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
		$tgls .= "<select name=\"m\">\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
		$tgls .= "<select name=\"y\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	
		$tgls2 .= "<select name=\"d2\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
		$tgls2 .= "<select name=\"m2\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tgls2 .= "<select name=\"y2\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		
		($regpid != '' )? $tpl->assign('VREGPID', $regpid) : $tpl->assign('VREGPID', '');
    
		$sql_dep = "SELECT name_short, did FROM department WHERE dept_type IN ('0', '1') AND is_del = FALSE AND is_sub_dept = true OR did=16 ORDER BY name_short";
		$rs_dep = $base->dbQuery($sql_dep);
		$cb_dp = $rs_dep->getMenu2('did', $did, true, false, 0, '');
		
		$sql_class = "SELECT class_name, hcid FROM hotel_class ORDER BY class_name";
		$rs_class = $base->dbQuery($sql_class);
		$cb_class = $rs_class->getMenu2('hcid', $hcid, true, false, 0, '');

		$sqlt = "SELECT 'Rawat Jalan' AS name, 'f' AS id UNION
				SELECT 'Rawat Inap' AS name, 't' AS id
				ORDER BY id";
		$rst = $base->dbQuery($sqlt);

		//assign static
		$tpl->assign(array(
			'AHREF' 		=> '?',
			'tgl1'			=> $tgl1,
			'tgl2'			=> $tgl2,
			'AWAL'			=> $tgls,
			'AKHIR'			=> $tgls2,
			'PERIODA'		=> 'Periode',
			's/d'			=> 'S/D',
			'TITLE' 		=> $base->getLang('Monitoring Pasien'),
			'CARI_REGPID' 	=> $base->getLang('No. Rekam Medis'),
			'CEK_ICD' 		=> $base->getLang('Hanya pasien yang belum mempunyai data ICD'),
			'IS_DISCHARGE'	=> $base->getLang('Hanya pasien yang sudah discharge/keluar'),
			'HIDDEN' 		=> "<input type=hidden name=\"mod\" value=\"nurse_icd_search_result\">",
			'FIND' 			=> $base->getLang('CARI'),
			'CHECK' 		=>$check,
			'CHECK_DISCHARGE' => $check_discharge,
			'VREGPID' 		=>$regpid,
			'PID' 			=>$pid,
			'NAMEREAL'		=>$this->Q['name_real'],
			'VCOMBO_DEPT' 	=> $cb_dp,
			'VCOMBO_KELAS'  => $cb_class,
			'CHECK_SOAP' => $is_soap == 't' ? 'checked' : '',
			'CHECK' => $icd_only == 't' ? 'checked' : '',
			'CHECK_DISCHARGE' => $is_discharge == 't' ? 'checked' : '',
			'TYPE_KUN'		=> $base->getLang('Type Kunjungan'),
			'CBTYPE_KUN'	=> $rst->getMenu2('is_inp', $is_inp, true, false, 0, 'id="is_inp"'),
			'SID'			=>MYSID
		));

		$this->tpl = $tpl;
	}/*}}}*/


	/** View List pasien ICD**/
  function sub_nurse_icd_search_result($base)/*{{{*/
  {
   // $base->db->debug=true; 
   //tambah dedy
        $print   	= $this->get_var('print');
 		
         		if($print==1)
		{
            
    		$tpl = $base->_get_tpl('nurse_icd_search_result_print.html');
				if ($this->get_var('is_excel') == 't') {
//					header('content-type: application/vnd.ms-excel');
//					header('Content-Disposition: attachment; '.'filename=nurse_icd_search_result_print.xls');
				}
		}
		else
		{
    		 $tpl = $base->_get_tpl('nurse_icd_search_result.html');
         } 


		$pid = $this->Q['pid'];
        if (!empty($pid)) {
            if (strpos($pid, '-')) {
                $tmp = explode('-', $pid);
                $pid = implode('', $tmp);
            }
            settype($pid, 'int');
        }

		$icd_only = $this->Q['icd_only'];
		$is_discharge = $this->Q['is_discharge'];
		$is_soap = $this->get_var('is_soap');
		$did = $this->get_var('did');
		$hcid = $this->get_var('hcid');
		$is_inp = $this->get_var('is_inp');
		$tgl1 = $this->get_var('tgl1');
		$tgl2 = $this->get_var('tgl2');
		$d = new dateParse();
		
		//yahya
		$d = new dateParse();
		$dp = new dateParse();
		$d=$this->get_var('d');
		$m=$this->get_var('m');
		$y=$this->get_var('y');
		$d2=$this->get_var('d2');
		$m2=$this->get_var('m2');
		$y2=$this->get_var('y2');
		if (!$d) $d=date("d");
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		if (!$d2) $d2=date("d");
		if (!$m2) $m2=date("m");
		if (!$y2) $y2=date("Y");
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;

		if($icd_only !='')
		{
		$icd_cek = " AND b.regpid NOT IN (select regpid from patient_icd group by regpid) " ;
		$check ="CHECKED";
		$icd_str = "data ICD";
		}else{
		$icd_cek =  "";
		$check ="";
		$icd_str = "data";
		}
		// Edited By Rio (Wed Mar  3 11:52:41 WIT 2004) 	
		if($is_discharge !='')
		{
		$discharge_cek = " AND b.is_discharged='t' AND date(b.discharge_date) between '".$tgl1 ."' and '" .$tgl2."'";
		$check_discharge="CHECKED";
		
		}
		else
		{
		$discharge_cek = "AND date(b.reg_date)  between '".$tgl1 ."' and '" .$tgl2."'";
		$check_discharge="";
		
		}
		//---------------
		$cek_regpid = ($regpid != '' )? "AND b.regpid LIKE '%%{$regpid}%%'" : ""; 
		$cek_pid = ($pid != '' )? " AND b.pid = '{$pid}'" : ""; 
		$cek_name_real= ($this->Q['name_real'] != '' )? "AND lower(a.name_real) LIKE '%%".strtolower($this->Q['name_real'])."%%'" : ""; 
		
		
		
		
		$tpl->defineDynamicBlock('row');
    		$tpl->assign(array(
		'LIST' =>$base->getLang('List Pasien'),
		'No.RM'=>$base->getLang('No.RM'),
		'Nama'=>$base->getLang('Nama'),
		'Umur'=>$base->getLang('Umur'),
		'No.Registrasi'=>$base->getLang('No.Registrasi'),
		'Tgl.Registrasi'=>$base->getLang('Tgl.Registrasi'),
		'Departemen'=>$base->getLang('Departemen'),
		'Penjamin'=>$base->getLang('Penjamin'),
		'Fungsi'=>$base->getLang('Fungsi'),
		'Lihat_Data_ICD_Pasien'=>$base->getLang('Lihat Data ICD Pasien'),
		
		));
		// ORIGINAL
		//$sql = "SELECT distinct(myconcats(a.name_real,a.name_marga))as name,a.pid,b.regpid,a.sex,b.reg_date,
		//	( select name_short from department where did = b.current_dept_nr)as dept
		//	FROM person a,regpatient b,patient_icd c,department z 
		//	WHERE a.pid=b.pid {$icd_cek} {$cek_regpid} AND a.is_dead='f' AND b.is_discharged='f' 
		//	AND b.current_dept_nr=z.did AND z.dept_code<>'rad' AND z.dept_code<>'lab' order by b.regpid";

		// EDITED BY RIO (Wed Mar  3 11:52:41 WIT 2004)
        // Updated by Firman Wandayandi <firman@php.net>, 2004/12/27 13:10:04
        // - Changed SQL select order to reg_date desc.
    $addsql = "";
    $addsql .= ($did != "") ? " AND b.current_dept_nr={$did} " : "";
    $addsql .= ($hcid != "") ? " AND d.hcid={$hcid} " : "";
    $having = ($is_soap != "") ? " HAVING (CASE WHEN b.is_inpatient = 't' THEN (count(y.kdid) < 1) ELSE (count(x.odid) < 1) END) " : "";
    // $addsql .= ($icd_only != "") ? " AND e.jml_icd < 1 " : "";

    if ($is_inp)
    	$addsql .= " AND b.is_inpatient = '$is_inp'";

    //$base->db->debug = true;
    
        //tambahan erik, ganti sql 21 okt 10    
		$sql = "SELECT distinct(myconcats(a.name_real,a.name_marga))as name,a.pid,b.regpid,a.sex,b.reg_date,b.is_discharged,
                       ( select name_short from department where did = b.current_dept_nr)as dept,
                       AGE(cast(cast(a.date_birth as text) as timestamp)) as umur
                       , a.ifirm_id, z.did,  e.jml_icd,COUNT(y.kdid) as jml_soap_ranap,COUNT(x.odid) as jml_soap_rajal,b.is_inpatient,f.class_name,a.title
                FROM person a,department z,regpatient b
                  LEFT JOIN hotel_bed c ON(b.current_bed_nr=c.hbid)
                  LEFT JOIN hotel_room d ON (c.hrid=d.hrid)
                  LEFT JOIN hotel_class f ON (f.hcid = d.hcid)
                  LEFT JOIN (SELECT regpid, COUNT(paid) as jml_icd FROM patient_icd GROUP BY regpid) e ON (e.regpid=b.regpid)
                  LEFT JOIN ops_diagnosa x  ON x.regpid = b.regpid AND x.is_perawat IS FALSE
                  LEFT JOIN kunjungan_dokter y  ON y.regpid = b.regpid
                WHERE a.pid=b.pid {$icd_cek} {$cek_pid} {$discharge_cek} {$cek_name_real} 
                  AND b.current_dept_nr=z.did
                  AND a.pid > 0
                  AND b.current_dept_nr not in (15,27,57) --AND date(b.discharge_date) between '".$tgl1 ."' and '" .$tgl2."'
                  {$addsql}
                  GROUP BY a.name_real,a.name_marga,a.pid,b.regpid,a.sex,b.reg_date,b.is_discharged,z.did,e,jml_icd,b.is_inpatient,f.class_name,a.title
                  {$having}
                ORDER BY b.reg_date DESC, b.regpid";
						//echo "<pre>($sql)</pre>";
		//AND b.parent_regpid IS NULL
		
        if($print || $this->get_var('is_excel') == 't') {
        $rs = $base->dbQuery($sql);
        } 
        else {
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
		}

		if ($rs->EOF)
    {
		$tpl->assign('KOSONG',"<tr align='center'><td colspan='6' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada')." ".$icd_str." ".$base->Getlang('pasien')." </td></tr>");
      	$tpl->assign('row','');
    }
		$num = @intval($this->Q['ror'])*15;
		$no = 1;
    while (!$rs->EOF)
    {
		/*if ($rs->fields['is_discharged'] == 't'){
			$dischar = "none";
		}else {
			$dischar = "";
		}*/
		$umur = str_replace('mon','Bulan',str_replace('mons','Bulan',str_replace('day','Hari',str_replace('days','Hari',str_replace('year','Tahun',str_replace('years','Tahun',str_replace('17:00','',$rs->fields['umur'])))))));
		$chk_abvs = $base->dbGetOne("SELECT COUNT(a.roid) AS jml FROM radiologi_order a, radiologi_setup b WHERE b.rsid=a.rsid AND b.rgrid IN (89,91) AND a.regpid=".$rs->fields['regpid']);
			$tpl->assign('KOSONG', '');


			if ($rs->fields['is_discharged'] == 't') {

				$mon_keluar = $this->get_var('print') ? 'Sudah  Keluar' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:#B0EB98" title="Sudah Keluar"></div>';
			}else{
				$mon_keluar = $this->get_var('print') ? 'Belum Keluar' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:white" title="Belum Keluar"></div>';
			}


			if ($rs->fields['is_inpatient'] == 't') {
				if ($rs->fields['jml_soap_ranap'] > 0) {

					$mon_soap = $this->get_var('print') ? 'Sudah  Terisi' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:#B0EB98" title="Sudah Terisi"></div>';
				}else{
					$mon_soap = $this->get_var('print') ? 'Belum Terisi' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:white" title="Belum Terisi"></div>';
				}
			}else{
				if ($rs->fields['jml_soap_rajal'] > 0) {

					$mon_soap = $this->get_var('print') ? 'Sudah  Terisi' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:#B0EB98" title="Sudah Terisi"></div>';
				}else{
					$mon_soap = $this->get_var('print') ? 'Belum Terisi' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:white" title="Belum Terisi"></div>';
				}
			}

			if ($rs->fields['jml_icd'] > 0) {

				$mon_icd = $this->get_var('print') ? 'Sudah  Terisi' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:#B0EB98" title="Sudah Terisi"></div>';
			}else{
				$mon_icd = $this->get_var('print') ? 'Belum Terisi' : '<div style="border:1px solid #000;width:20px;height:20px;border-radius:100px;background:white" title="Belum Terisi"></div>';
			}

			
			      $tpl->AssignDynamic('row', array(
              'VPEN'  => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
            	'VRM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VREGPID' =>$this->get_admit_id($rs->fields['regpid']),
				'VUMUR'		=>$umur,
				'DISCHAR'		=>$dischar,
				'VREGPID2' =>$rs->fields['regpid'],
				'VPID' =>$rs->fields['pid'],
				'VDID'	=> $rs->fields['did'],
				'VCLASS'	=> $rs->fields['class_name'],
				'TITEL'   => '&nbsp;' . $rs->fields['short_id'],
            	'NAMA' => $rs->fields['name'].", ".$rs->fields['title'],
						//'VSEX'    =>$this->get_sex_image($rs->fields['sex']),
						'VSEX'    => $rs->fields['sex'] == 'f' ? 'person-female.png' : 'person-male.png' ,
				'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
				'VTGL_REG' =>  $dp->dbtstamp2string($rs->fields['reg_date']),
				'VDEPT'		=> $rs->fields['dept'].($chk_abvs>0 ? '<br /><strong><font color="red">[ ABVS ]</font></strong>' : ""),
				'SID'			=>MYSID,
        'BGCOLOR' => ($rs->fields['jml_icd'] > 0) ? "#ccffcc" : "",
        'VNO' => $no,
        'VMON_SOAP' => $mon_soap,
        'VMON_ICD' => $mon_icd,
        'VMON_KELUAR' => $mon_keluar,
				));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
			$no++;
    }

	    $this->tpl = $tpl;
  }/*}}}*/


	//=========================private functions====================

  //mengisi record dari hasil POST add / edit nurse
  function _fill_record_from_db() /*{{{*/
  {
		$record = array();
							
		$record["name_family"] = $this->P['name_family'];
		$record["name_marga"] = ($this->P['name_marga']=='')?"null":$this->P['name_marga'];
		$record["name_real"] = $this->P['name_real'];
		$record["birth_place"] = $this->P['birth_place'];
	    $date_birth = "{$this->P['byear']}-{$this->P['bmonth']}-{$this->P['bdate']}";
		$record["date_birth"] = $date_birth;
		$record["sex"] = $this->P['sex'];	
		$record["addr_str"] = $this->P['addr_str'];
		$record["job"] = $this->P['job'];
		$record["addr_zip"] = $this->P['addr_zip'];
		$record["kelurahan"] = $this->P['kelurahan'];
		$record["kecamatan"] = $this->P['kecamatan'];
		$record["kabupaten"] = $this->P['kabupaten'];
		$record["addr_province"] = $this->P['addr_prov'];
		$record["citizenship"] = $this->P['citizenship'];
		$record["ph_code"] = $this->P['ph_code'];
		$record["ph_nr"] = $this->P['ph_nr'];
		$record["office_ph_code"] = $this->P['oph_code'];
		$record["office_ph_nr"] = $this->P['oph_nr'];
		$record["mobile_nr"] = $this->P['mobile_nr'];
		$record["office_addr"] = $this->P['off_addr'];
		$record["last_education"] = $this->P['last_edu'];
		$record["nat_id_nr"] = $this->P['nat_idnr'];
		$record["religion"] = $this->P['religion'];
		$record["is_nurse"] = $this->get_var('is_nurse', '', 'txt');
		$record["is_apoteker"] = $this->get_var('is_apoteker', '', 'txt');
    if ($record["is_nurse"] == 't') {
  		$record["is_emp"] = 'f';
  		$record["is_apoteker"] = 'f';
	} else {
  		$record["is_emp"] = 't';
	}
		$record["pid"] = $this->P['pid'];
		$record["modify_id"] = $_SESSION['userdata']->login_id;
		$record["user_name"] = $this->P['user_name'];
		$record["pass"] = $this->P['pass'];		
		$record["nurse_dept"] = $this->P['nurse_dept']; # myTask : soap perawat dept
		$record["sip"] = $this->P['sip'];
		$record["str"] = $this->P['str'];
		$record["expire_date"] = $this->P['expire_date'];
		$record["ihs_nakes"] = $this->P['ihs_nakes'];
		$record["satusehat_nama"] = $this->P['satusehat_nama'];	
			
    return $record;
		
  }/*}}}*/

	/* Hasil post untuk tabel employee */
		function _fill_record_from_db_emp() 	/*{{{*/
  {
		$record = array();
							
		$record["short_id"] = $this->P['short_id'];
		$record["job_function_title"] = $this->P['job_function_title'];
		$record["sip"] = $this->P['sip'];
		$record["str"] = $this->P['str'];
		$record["expire_date"] = $this->P['expire_date'];
		$record["expire_date_str"] = $this->P['expire_date_str'];

		
		if ($this->P['join_byear'] != '')
		{
		$date_join = "{$this->P['join_byear']}-{$this->P['join_bmonth']}-{$this->P['join_bdate']}";
		$record["date_join"] = $date_join;
		}else{
		$record["date_join"] = '';
		}
		
		if ($this->P['exit_byear'] != '')
		{
		$date_exit = "{$this->P['exit_byear']}-{$this->P['exit_bmonth']}-{$this->P['exit_bdate']}";
		$record["date_exit"] = $date_exit;
		}else{
		$record["date_exit"] = '';
		}
		
		$record["contract_class"] = $this->P['contract_class'];	
		//$record["stdrate"] = $this->P['nurse_tarif'];
		$record["nik"] = $this->get_var('nik');	
		$record["nomor_dokter"] = $this->P['nurse_id'];	
		if ($this->P['con_start_byear'] != '')
		{
		$contract_start  = "{$this->P['con_start_byear']}-{$this->P['con_start_bmonth']}-{$this->P['con_start_bdate']}";
		$record["contract_start"] = $contract_start;
		}else{
		$record["contract_start"] = '';
		}

		if ($this->P['con_end_byear'] != '')
		{
		$contract_end = "{$this->P['con_end_byear']}-{$this->P['con_end_bmonth']}-{$this->P['con_end_bdate']}";
		$record["contract_end"] = $contract_end;
		}else{
		$record["contract_end"] = '';
		}
		return $record;
		
  }  /*}}}*/
		
		/* Static Variables  */	
		function _fill_tpl_static_vars(&$base,&$d,&$tpl) /*{{{*/
		{
		$tpl->assign(array(
          'Person registration'  => $base->getLang('Form Identitas Dokter'),
          'REG_DATE' => $base->getLang('Tanggal Registrasi'),
			'REG_TIME' => $base->getLang('Waktu Registrasi'),
					'DATENOW' => date('d M Y',time()),
			        'TIMENOW' => date('H:m',time()),					
          'TITLE_P' => $base->getLang('DATA PEGAWAI'),
					'TITLE' => $base->getLang('Form Data Pegawai'),
					'TITLE_DETAIL' => $base->getLang('Data Pribadi'),
					'Data_Identitas_Perawat'=>$base->getLang('Data Identitas Perawat'),
					'Kembali'=>$base->getLang('Kembali'),
					'ID_NURSE'  => $base->getLang('No ID'),
					'NURSE_ID'	=> $base->getLang('No.ID'),
					'NIK'	=> $base->getLang('NIK'),
          'NAME'=> $base->getLang('Nama'),
          'NAME_DESC'      => $base->getLang('Nama lengkap'),
					'NAME_FAMILY' => $base->getLang('Nama Keluarga'),
					'NAME_REAL' => $base->getLang('Nama Asli'),
					'WORKPLACE' => $base->getLang('Tempat Kerja'),
					'JOB' => $base->getLang('Pekerjaan'),
					'LOGIN_ID'=>$base->getLang('User ID'),					
					'BIRTH_PLACE' => $base->getLang('Tempat Lahir'),
					'DATE_BIRTH' => $base->getLang('tanggal Lahir'),
					'SEX' => $base->getLang('Jenis Kelamin'),
					'MALE' => $base->getLang('Laki-laki'),
					'FEMALE' => $base->getLang('Perempuan'),
					'BLOOD_GROUP' => $base->getLang('Golongan Darah'),
          'ADDR_DESC'  => $base->getLang('Alamat Rumah'),
					'ADDR_STR' => $base->getLang('Jalan'),
					'ADDR_CITY' => $base->getLang('Kota'),
					'ADDR_ZIP' => $base->getLang('Kode POS'),
					'KELURAHAN' => $base->getLang('Kelurahan'),
					'KECAMATAN' => $base->getLang('Kecamatan'),
					'KABUPATEN' => $base->getLang('Kabupaten'),
					'RELIGION'		=> $base->getLang('Agama'),
					'ADDR_PROV' => $base->getLang('Propinsi'),
					'CITIZENSHIP' => $base->getLang('Kewarganegaraan'),
					'PH_CODE' => $base->getLang('Kode Telepon'),
					'PH_NR' => $base->getLang('Telepon'),
					'OPH_CODE' => $base->getLang('Kode Telepon Kantor'),
					'OPH_NR' => $base->getLang('Telepon'),
					'MOBILE_NR' => $base->getLang('Handphone'),
					'OFF_ADDRESS' => $base->getLang('Alamat Kantor'),
					'OFF_ADDR' => $base->getLang('Alamat'),
					'FAX_CODE' => $base->getLang('Kode FAX'),
					'FAX_NR' => $base->getLang('Nomor FAX'),
					'EMAIL' => $base->getLang('Email'),
					'CIVIL_STATUS' => $base->getLang('Status'),
					'SINGLE' => $base->getLang('Belum Menikah'),
					'MARRIED' => $base->getLang('Nikah'),
					'DIVORCED' => $base->getLang('Divorced'),
					'WIDOWED' => $base->getLang('Widowed'),
					'SEPARATED' => $base->getLang('Separated'),
					'LAST_EDU' => $base->getLang('Pendidikan Terakhir'),
					'ETHNIC' => $base->getLang('Suku'),
					'OTHER_ID' => $base->getLang('ID Lain'),
					'OTHER_IDNR' => $base->getLang('Nomor ID Lain'),
					'NAT_IDNR' => $base->getLang('Nomor KTP'),
					'JOB_DESC' => $base->getLang('Keterangan Pekerjaan'),
					'SHORT_ID' => $base->getLang('Title'),
					'CONTRACT_CLASS' => $base->getLang('Jenis Kontrak'),
					'JOB_FUNCTION_TITLE' =>$base->getLang('Jabatan'),
					'DATE_JOIN' => $base->getLang('Tanggal masuk'),  
					'DATE_EXIT' => $base->getLang('Tanggal keluar'),
					'CONTRACT_START' => $base->getLang('Tanggal awal kontrak'),    
					'CONTRACT_END' => $base->getLang('Tanggal akhir kontrak'),
					'EDIT'		=>$base->getLang('Edit'),
					'SUBMIT' => $base->getLang('Simpan'),
					'DELETE' => $base->getLang('Delete'),
					'CANCEL' => $base->getLang('Batal'),
					'VACTIVE' =>$base->getLang('Aktivasi'),
					'IS_NURSE' =>$base->getLang('Pegawai ini adalah Perawat'),
					'Ya'=>$base->getLang('ya'),
					'(Ayah/Ibu/Suami/Istri/Marga)'=>$base->getLang('(Ayah/Ibu/Suami/Istri)'),
					'Tidak'=>$base->getLang('tidak'),
          'DEPT'=>$base->getLang('Departemen'),
					'SID'=>MYSID
						));
		
		}/*}}}*/

	  /* Dynamic variables*/
		function _fill_dynamic_vars(&$base,&$d,&$tpl,&$rs) /*{{{*/
		{
		$d = new DateParse;
		($rs->fields['contract_end'] != '')? $vcontract_end = $d->isodate2string($rs->fields['contract_end']): $vcontract_end = "-";
		($rs->fields['contract_start'] != '')? $vcontract_start = $d->isodate2string($rs->fields['contract_start']): $vcontract_start = "-";
		($rs->fields['date_join'] != '')? $date_join = $d->isodate2string($rs->fields['date_join']) : $date_join = "-";
		($rs->fields['date_exit'] != '')? $date_exit = $d->isodate2string($rs->fields['date_exit']) : $date_exit = "-";
		($rs->fields['stdrate'] != '')? $vnurse_tarif = $this->format_money($base,$rs->fields['stdrate']): $vnurse_tarif = "";
		($rs->fields['expire_date'] != '')? $vexpire_date = $d->isodate2string($rs->fields['expire_date']): $vexpire_date = "";
		$vexpire_date = ($rs->fields['expire_date'] != '') ? $d->isodate2string($rs->fields['expire_date']) : "";
                $vexpire_date_str = ($rs->fields['expire_date_str'] != '') ? $d->isodate2string($rs->fields['expire_date_str']) : "";	
		$status = '';
		if($rs->fields['tmid']!=''){
			$status = $base->dbgetone("SELECT description FROM tenaga_medis WHERE tmid=".$rs->fields['tmid']);
		}

		$sql_group_tarif = "SELECT fgname,fgid FROM firm_group WHERE fgid in (4,5,6,7)";
		$rs_group_tarif = $base->dbquery($sql_group_tarif);
		$cgroup_tarif = $rs_group_tarif->getMenu2('fgid', $rs->fields['fgid'], true, false, 0, ' d="fgid"');

		$qdept = "SELECT 'SOAP Perawat (Default)', '' UNION ALL
						SELECT 'Farmasi Klinis', 'farmasi' UNION ALL
		        SELECT 'Fisioterapi', 'fisio' UNION ALL
		        SELECT 'Speech Therapist', 'speech' UNION ALL
		        SELECT 'Occupation Therapist', 'occupation' UNION ALL
		        SELECT 'Gizi', 'gizi'";
		$rdept = $base->dbQuery($qdept);
		$nurse_dept = $rdept->getMenu2('nurse_dept', $rs->fields['nurse_dept'], false, false, 0, 'class="input-sm" id="nurse_dept"');

		$rs_jab = $base->dbQuery("SELECT jabatan,jabatan FROM mst_jabatan_pegawai ORDER BY jabatan ASC");
		$cb_jabatan = $rs_jab->getMenu2('job_function_title', $rs->fields['job_function_title'], true, false, 0, 'class="combobox" id="job_function_title"');

    // B: e-Sign
    $esign = json_decode($rs->fields['esign_other'], true);
    $esign_other = isset($esign['data']) ? $esign['data'] : '';
    $esgin_configs = !empty($this->S['userdata']->esign_configs);
    $esign_display = $esgin_configs == 't' ? '' : 'display:none;';
    $esign_uuid = json_decode($rs->fields['esign_uuid']);
    // E: e-Sign

		$tpl->assign(array(
					'CB_JABATAN' => $cb_jabatan,			
					'NURSE_DEPT' => $nurse_dept,
					'VUSER_NAME'	=> $rs->fields['login_name'],
					'VPASS'			=> $rs->fields['login_pass'],
					'VNAME_REAL' 	=> $rs->fields['name_real'],
					'VNAME_MARGA' 	=> $rs->fields['name_marga'],
					'VNAME_FAMILY' 	=> $rs->fields['name_family'],
					'MALE_CHECKED' 	=> ($rs->fields['sex']=='m') ? 'checked':'',
					'FEMALE_CHECKED' => ($rs->fields['sex']=='f') ? 'checked':'',
					'VSEX' 					=> $this->get_sex($rs->fields['sex']) . "&nbsp;",
					'VNAT_IDNR' 		=> $rs->fields['nat_id_nr'],
					'VBIRTH_PLACE' 	=> $rs->fields['birth_place'],
				  'VBIRTH_DATE'		=> 	$d->isodate2string($rs->fields['date_birth'])." &nbsp;",
					'OPT_DATE' 			=> $d->get_combo_option_date($rs->fields['bday']),
          'OPT_MONTH'  		=> $d->get_combo_option_month($rs->fields['bmonth']),
					'BYEAR'					=> $rs->fields['byear'],
					'VCITIZENSHIP' 	=> $rs->fields['citizenship'],
					'VRELIGION' 		=> $rs->fields['religion'],
					'VLAST_EDU' 		=> $rs->fields['last_education'],
					'VJOB'					=> $rs->fields['job'],
					'VADDR_STR' 		=> $rs->fields['addr_str'],
					'VKELURAHAN' 		=> $rs->fields['kelurahan'],
					'VKECAMATAN' 		=> $rs->fields['kecamatan'],
					'VKABUPATEN' 		=> $rs->fields['kabupaten'],
					'VADDR_PROV' 		=> $rs->fields['addr_province'],
					'VADDR_ZIP' 		=> $rs->fields['addr_zip'],
					'VMOBILE_NR'		=> $rs->fields['mobile_nr'],
					'VOFF_ADDR' 		=> $rs->fields['office_addr'],
					'VPH_CODE' 			=> $rs->fields['ph_code'],
					'VPH_NR' 				=> $rs->fields['ph_nr'],
					'VOPH_CODE' 		=> $rs->fields['office_ph_code'],
					'VOPH_NR' 			=> $rs->fields['office_ph_nr'],
					'VDATE_JOIN' 		=> $date_join ." &nbsp;",
					'VDATE_EXIT'		 =>$date_exit ." &nbsp;",
					'VCONTRACT_START' =>$vcontract_start." &nbsp;", 
					'VCONTRACT_END' =>	$vcontract_end." &nbsp;", 					
					'VSHORT_ID' 		=> $rs->fields['short_id'],
					'VNURSE_ID' 		=> $rs->fields['nomor_dokter'],
					'VNIK'	=> $rs->fields['nik'],
					'VDOCTOR_TARIF' 		=> $vnurse_tarif ,
					'VCONTRACT_CLASS' 	=> $rs->fields['contract_class'],
					'VJOIN_BDATE'  			=> $d->get_combo_option_date($rs->fields['join_bdate']),
          'VJOIN_BMONTH'  		=> $d->get_combo_option_month($rs->fields['join_bmonth']),
					'VJOIN_BYEAR'				=> $rs->fields['join_byear'],
					'VEXIT_BDATE'  			=> $d->get_combo_option_date($rs->fields['exit_bdate']),
			    'VEXIT_BMONTH'  		=> $d->get_combo_option_month($rs->fields['exit_bmonth']),
					'VEXIT_BYEAR'				=> $rs->fields['exit_byear'],
					'VCON_START_BDATE'  => $d->get_combo_option_date($rs->fields['con_start_bdate']),
			    'VCON_START_BMONTH'  => $d->get_combo_option_month($rs->fields['con_start_bmonth']),
					'VCON_START_BYEAR'	=> $rs->fields['con_start_byear'],
					'VCON_END_BDATE'  	=> $d->get_combo_option_date($rs->fields['con_end_bdate']),
			    'VCON_END_BMONTH'  	=> $d->get_combo_option_month($rs->fields['con_end_bmonth']),
					'VCON_END_BYEAR'					=> $rs->fields['con_end_byear'],
					'VJOB_FUNCTION_TITLE' 		=> $rs->fields['job_function_title'],
					'VWHOAMI' => $this->P['user_id'],
          'VIS_NURSE' => ($rs->fields['is_nurse']=='t') ? ''.$base->getLang('Ya').'' : ''.$base->getLang('Tidak').'',
          'VIS_APOTEKER' => ($rs->fields['is_apoteker']=='t') ? ''.$base->getLang('Ya').'' : ''.$base->getLang('Tidak').'',
          'nel' => ($rs->fields['is_nurse']=='t') ? '' : 'selected',
          'SEL_APOTEKER' => ($rs->fields['is_apoteker']=='t') ? '' : 'selected',
          'DISPTIPENURSE' => ($rs->fields['is_nurse']=='t') ? 'display:none' : '',
		  'STATUS'	=> $status,
					'CGROUP_PENJAMIN'		=> $cgroup_tarif,
					//'VPID' => $rs->fields['pid'],
					'VSIP' => $rs->fields['sip'],
					'VSTR' => $rs->fields['str'],
					'VEXPIRE_DATE' => $vexpire_date,
					'VEXPIRE_DATE_RAW' => date('d-m-Y', strtotime($rs->fields['expire_date'])),
					'VEXPIRE_DATE_STR' => $vexpire_date_str,
					'VEXPIRE_DATE_STR_RAW' => date('d-m-Y', strtotime($rs->fields['expire_date_str'])),

          // B: e-Sign
          'VESIGN_NAME' => $rs->fields['esign_name'],
          'VESIGN_OTHER' => $esign_other === '' ? '' : $esign_other,
          'VESIGN_DISPLAY' => $esign_display,
          'VESIGN_CERTIFIED' => $rs->fields['esign_certified'],
          'VDRIVER' => $this->S['userdata']->esign_configs->driver,
          'REGISTRATION_URL' => $esign_uuid->registration_url,
          // E: e-Sign
          'VEMAIL' => $rs->fields['email'],
		  'VSATUSEHAT_NAMA' => $rs->fields['satusehat_nama'],
		  'VIHS_NAKES' => $rs->fields['ihs_nakes'],
					));
			
		}/*}}}*/
    
    function sub_setup_gudang($base)/*{{{*/
    {
      $tpl = $base->_get_tpl('nurse_setup_gudang.html');
      // if($_SESSION['userdata']->pid=='1') $base->db->debug=true; 
      
	  #$base->db->debug=true;      
      $pid = $this->get_var('pid');
      $sql = "SELECT a.name_real, a.name_family, b.login_id, c.job_function_title
              FROM emp c, person a LEFT JOIN web_users b ON (a.pid=b.pid) WHERE a.pid=c.pid AND a.pid=$pid";
      $rs = $base->dbquery($sql);
      
      if($rs->fields['login_id'] == '')
      {
        $tpl->defineDynamicBlock(array('row', 'row2'));
        $tpl->assign('row2', '<div class="tableFoot">Pegawai belum mempunyai user akses</div><br />');
      }
      else
      {
        $tpl->defineDynamicBlock('row');
      }
        
      
      $tpl->assign(array(
        'VJABATAN'  => $rs->fields['job_function_title'],
        'VNAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_family'],
        'NAMA'      => $base->getlang('Nama'),
        'JABATAN'   => $base->getlang('Jabatan'),
        'LOKASI'    => $base->getlang('Lokasi'),
        'NAMA_GUDANG' => $base->getlang('Nama Gudang'),
      ));
      
      $access_arr = array();
      $access = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid=$pid");
      if($access != '') $access_arr = unserialize($access);
      
      $sql = "SELECT * FROM mst_otoritas_d a WHERE a.kode_otoritas<>-2 ORDER BY a.otoritas_d";
      /*$p = new TeraNavbar($base);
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
			}*/
			
      $rs =$base->dbquery($sql);
      if($rs->EOF)
        $tpl->assign('row', '<tr><td colspan=3>Tidak ada data</td></tr>');
      
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
          'VNAMA_GUDANG'  => $rs->fields['otoritas_d'],
          'VLOKASI'       => $rs->fields['lokasi'],
          'VKODE'         => $rs->fields['kode_otoritas_d'],
          'CHECKED'       => (in_array($rs->fields['kode_otoritas_d'], $access_arr)) ? 'checked' : '',
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
      
      $tpl->assign(array(
        'VPID'  => $pid,
        'SID' => MYSID,
        'TITLE' => $base->getLang('Setup Gudang'),
        
      ));
      
      $this->tpl = $tpl; 
    }/*}}}*/
    
    function sub_setup_gudang_act($base)/*{{{*/
    {
      $base->db->debug = false;
      $pid = $this->get_var('pid');
      $kode_otoritas_d = $this->get_var('kode_otoritas_d', array());
      
      
      $rs = $base->dbQuery("SELECT gudang FROM web_users WHERE pid=$pid");
      $rec['gudang'] = serialize($kode_otoritas_d);
      echo  $rec['gudang'];
	  
	  //echo $kode_otoritas_d;
      $sqlu = $base->db->getUpdateSql($rs, $rec);
      
      if($sqlu != '')
        $ret = $base->array_trans_execute(array($sqlu));
      
      if($ret != '')
        die("<script>alert('Error, Proses gagal dilakukan'); window.location.replace('?mod=nurse_pop&cmd=setup_gudang&pid=".$pid."&".MYSID."')");
      else
        die("<script>window.close();</script>");
        
    }/*}}}*/
    
    function sub_setup_departemen($base)/*{{{*/
    {
      $tpl = $base->_get_tpl('nurse_setup_departemen.html');
      $tpl->defineDynamicBlock('row');
      $empid = $this->get_var('empid');
      
      $sql = "SELECT a.name_real, a.name_family, c.job_function_title
              FROM emp c, person a 
			  WHERE a.pid=c.pid AND c.empid=$empid";
      $rs = $base->dbquery($sql);
        
      $tpl->assign(array(
        'TITLE'     => $base->getlang('Setup Departemen'),
        'VJABATAN'  => $rs->fields['job_function_title'],
        'VNAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_family'],
        'NAMA'      => $base->getlang('Nama'),
        'JABATAN'   => $base->getlang('Jabatan'),
        'DEPARTEMEN' => $base->getlang('Departemen'),
        'VEMPID'    => $empid,
      ));
      
      $sql = "SELECT a.did,a.name_short,a.dept_code,b.did as isi 
              FROM department a 
			  		LEFT JOIN doctor_dept b ON (a.did=b.did AND b.empid='{$empid}') 
              WHERE a.is_inactive<>'t' AND a.is_del<>'t'
              ORDER BY a.name_short";
      
			$rs = $base->dbquery($sql);
      if($rs->EOF)
        $tpl->assign('row', '<tr><td colspan=3>Tidak ada data</td></tr>');
      
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
          'VDEPARTEMEN'  => $rs->fields['name_short'],
          'VDID'         => $rs->fields['did'],
          'CHECKED'       => ($rs->fields['isi'] != '') ? 'checked' : '',
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
      
      $this->tpl = $tpl;
    
    }/*}}}*/
    
    function sub_setup_departemen_act($base)/*{{{*/
    {
      $did = $this->get_var('did', array());
      $empid = $this->get_var('empid');
      
      $sqli[] = "DELETE FROM doctor_dept WHERE empid=".$empid;
      
      $rs = $base->dbquery("SELECT * FROM doctor_dept WHERE 1=2");
      foreach($did as $k => $v)
      {
        $rec = array(
          'did' => $v,
          'empid' => $empid
        );
        $sqli[] = $base->db->getInsertSql($rs, $rec);
      }
      
      $sqli = array_filter($sqli);
      $ret = $base->array_trans_execute($sqli);
      
      if($ret != '')
        die("<script>alert('Error, Proses gagal dilakukan'); window.location.replace('?mod=nurse_pop&cmd=setup_departemen&empid=".$empid."&".MYSID."')");
      else
        die("<script>window.close();</script>");
        
    }/*}}}*/
  
    function sub_setup_plafon($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('nurse_setup_plafon.html');
		$tpl->defineDynamicBlock('row');
		
		$empid = $this->get_var('empid');		
		
		$sql = "SELECT a.name_real, a.name_family, c.job_function_title, c.plafon, c.plid
			  FROM emp c, person a 
			  WHERE a.pid=c.pid AND c.empid=$empid";
		$rs = $base->dbquery($sql);
				
		$sqh = "
				select '".$base->getLang('Ayah')."', 'Ayah' as id union
				select '".$base->getLang('Ibu')."', 'Ibu' as id union
				select '".$base->getLang('Suami')."', 'Suami' as id union
				select '".$base->getLang('Istri')."', 'Istri' as id union
				select '".$base->getLang('Anak Pertama')."', 'Anak Pertama' as id union
				select '".$base->getLang('Anak Kedua')."', 'Anak Kedua' as id union
				select '".$base->getLang('Anak Ketiga')."', 'Anak Ketiga' as id union
				select '".$base->getLang('Saudara Kandung Laki-laki')."', 'Saudara Kandung Laki-laki' as id union
				select '".$base->getLang('Saudara Kandung Perempuan')."', 'Saudara Kandung Perempuan' as id union
				select '".$base->getLang('Sendiri')."', 'Sendiri' as id union
				select '".$base->getLang('Lain-Lain')."', 'Lain-Lain' as id			
				order by id desc
				";
		$rh = $base->dbQuery($sqh);
		$cmbhub = $rh->getMenu2('hubungan', $this->get_var('hubungan'), true, false, 0, '');
		
		$sql_cb = "SELECT plname, plid FROM promo_list WHERE pgid = 3";
		$rs_cb = $base->dbquery($sql_cb);			
		$cmb_promo = $rs_cb->getmenu2('plid',$rs->fields['plid'],true,false,0,'class="textbox"');		

		$tpl->assign(array(
			'TITLE'     	=> $base->getlang('Setup Plafon Pegawai'),
			'NAMA'     		=> $base->getlang('Nama Pegawai'),
			'JABATAN'     	=> $base->getlang('Jabatan'),
			'PLAFON'		=> $base->getlang('Plafon'),
			'VNAMA'			=> $rs->fields['name_real'],
			'VJABATAN'		=> $rs->fields['job_function_title'],
			'VPLAFON'		=> $rs->fields['plafon'],
			'CMBPROMO'		=> $cmb_promo,
			'VEMPID'		=> $empid,
			'CMBHUBUNGAN'	=> $cmbhub,
			'SID'			=> MYSID,
		));
		
		$sql = "SELECT b.hubungan, b.pid, c.name_real
			  FROM emp_relation b, person c
			  WHERE c.pid = b.pid AND 
					b.empid = ".$empid;
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=3>Tidak ada data</td></tr>');
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
			  'VHUB'  		=> $rs->fields['hubungan'],
			  'VRM'         => $this->get_medical_record_id($rs->fields['pid']),
			  'VNAMAPASIEN' => $rs->fields['name_real'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
    }/*}}}*/
    
	
    function sub_setup_plafon_act($base)/*{{{*/
    {
    	//$base->db->debug = true;

		$empid 		= $this->get_var('empid');	
		$plafon 	= $this->get_var('plafon');	
		$hubungan 	= $this->get_var('hubungan');	
		$rm 		= $this->get_var('rm');		
		$plid 		= $this->get_var('plid','NULL');	
						
		$base->db->beginTrans();
		
		$sqlu = "UPDATE emp SET plafon = ".$plafon.", plid = ".$plid." WHERE empid = ".$empid;		
		$ok = $base->dbQuery($sqlu);
				
		if($ok && $hubungan != '' && $rm != '')
		{
			// cek data sudah ada atau belum
			$cek = $base->dbgetone("SELECT erid FROM emp_relation WHERE empid = ".$empid." AND pid = ".$rm);
		
			if($cek =='')
			{
				$sqlu = "INSERT INTO emp_relation (empid, hubungan, pid) VALUES (".$empid.", '".$hubungan."', ".$rm.")";		
				$ok = $base->dbQuery($sqlu);
			}
		}
		
		/*-----------------DEBUG-----------------*/
		if(!$ok || $base->db->debug)
		{
			$base->db->rollBackTrans();
			die('ERROR or DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
		}
		
		die("<script>window.location.replace('?mod=nurse_pop&cmd=setup_plafon&empid=".$empid."&".MYSID."')</script>");
    }/*}}}*/
    
    function sub_pilih_pasien($base)/*{{{*/
    {
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('nurse_setup_plafon_pilih_pasien.html');
		$tpl->defineDynamicBlock('row');
						
		$carirm = $this->get_var('carirm');		
		$carinama = $this->get_var('carinama');	
		
		$tpl->assign(array(
			'TITLE'     	=> $base->getlang('Pilih Pasien'),
			'VCARIRM'		=> $carirm,
			'VCARINAMA'		=> $carinama,
		));
		
		$carirm = str_replace(" ","",$carirm);
		$carirm = str_replace("-","",$carirm);
		$carirm = str_replace("/","",$carirm);
		
		if($carirm == '' && $carinama=='')
			$srcsql = " AND 1=2 ";
		
		if($carirm != '')
			$srcsql = " AND pid = ".$carirm." ";
			
		if($carinama != '')
			$srcsql .= " AND LOWER(name_real) LIKE '%".strtolower($carinama)."%' ";
		
		$sql = "SELECT a.name_real, a.pid
			  FROM person a 
			  WHERE a.pid > 0 
			  		".$srcsql."
			  ORDER BY name_real";
		$rs = $base->dbquery($sql);		
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=3>Tidak ada data</td></tr>');
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VPID'			=> $rs->fields['pid'],
			  	'VRM'  			=> $this->get_medical_record_id($rs->fields['pid']),
			  	'VNAMAPASIEN'  	=> $rs->fields['name_real'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
    }/*}}}*/  
    

    function sub_setup_barang ($base) /*{{{*/
    {
    	$tpl = $base->_get_tpl('setup_barang.html');

      	$pid = $this->get_var('pid');
      	$sql = "SELECT a.name_real, a.name_family, b.login_id, c.job_function_title
      			FROM emp c, person a
      			LEFT JOIN web_users b ON a.pid = b.pid
      			WHERE a.pid = c.pid AND a.pid = ".$pid;
      	$rs = $base->dbQuery($sql);

      	if ($rs->fields['login_id'] == '') {
        	$tpl->defineDynamicBlock(array('row', 'row2'));
        	$tpl->assign('row2', '<div class="tableFoot">Pegawai belum mempunyai user akses</div><br />');
      	} else
        	$tpl->defineDynamicBlock('row');

      	$tpl->assign(array(
        	'NAMA'      	=> $base->getlang('Nama'),
        	'VNAMA'     	=> $rs->fields['name_real'].' '.$rs->fields['name_family'],
        	'JABATAN'   	=> $base->getlang('Jabatan'),
        	'VJABATAN'  	=> $rs->fields['job_function_title'],
        	'BRG'			=> $base->getlang('Jenis Barang'),
      	));

      	$access_arr = array();
      	$access = $base->dbGetOne("SELECT jenis_barang FROM web_users WHERE pid = ".$pid);

      	if ($access != '')
      		$access_arr = unserialize($access);

      	$sql = "SELECT 'OBAT / ALKES' AS jenis_barang, 'f' AS jbid UNION
			  	SELECT 'LOGISTIK' AS jenis_barang, 't' AS jbid
			  	ORDER BY jbid";
      	$rs = $base->dbQuery($sql);

      	if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="3">Tidak ada data</td></tr>');

      	while (!$rs->EOF) {
        	$tpl->assignDynamic('row', array(
          		'VBRG'  	=> $rs->fields['jenis_barang'],
          		'VJEN_BRG'	=> $rs->fields['jbid'],
          		'CHECKED'	=> (in_array($rs->fields['jbid'], $access_arr)) ? 'checked' : '',
        	));

        	$tpl->parseConcatDynamic('row');
        	$rs->moveNext();
      	}

      	$tpl->assign(array(
        	'TITLE'	=> $base->getLang('Setup Barang'),
        	'VPID'  => $pid,
        	'SID' 	=> MYSID,
      	));

      	$this->tpl = $tpl;
    } /*}}}*/

    function sub_setup_barang_act ($base) /*{{{*/
    {

      	$pid = $this->get_var('pid');
      	$jenis_barang = $this->get_var('jenis_barang', array());

      	$rs = $base->dbQuery("SELECT jenis_barang FROM web_users WHERE pid = ".$pid);
      	$rec['jenis_barang'] = serialize($jenis_barang);
      	$sqlu = $base->db->GetUpdateSQL($rs, $rec);

      	if ($sqlu != '')
        	$ret = $base->array_trans_execute(array($sqlu));

      	if ($ret != '')
        	die("<script>alert('Error, Proses gagal dilakukan'); window.location.replace('?mod=nurse_pop&cmd=setup_gudang&pid=".$pid."&".MYSID."')");
      	else
        	die("<script>window.close();</script>");
    } /*}}}*/


    function sub_setup_ttd($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('nurse_setup_ttd.html');
		$tpl->defineDynamicBlock('row');
		
		$empid = $this->get_var('empid');		
		
		$sql = "SELECT a.name_real, c.ttd
			  FROM emp c, person a 
			  WHERE a.pid=c.pid AND c.empid=$empid";
		$rs = $base->dbquery($sql);
				
		$tpl->assign(array(
			'TITLE'     	=> $base->getlang('Setup Tanda Tangan Pegawai'),
			'NAMA'     		=> $base->getlang('Nama Pegawai'),
			'VNAMA'			=> $rs->fields['name_real'],
			'DISTTDPEN'				=> $rs->fields['ttd'] == "" ? '' : 'none',
			'diagnosa_pentablet'	=> $rs->fields['ttd'],
			'SRC_IMAGE_TTD'			=> $rs->fields['ttd'],
			'DISTTD'				=> $rs->fields['ttd'] == "" ? 'none' : '',
			'VEMPID'		=> $empid,
			'SID'			=> MYSID,
		));
		
		
		$this->tpl = $tpl;
    }/*}}}*/
    
	
    function sub_setup_ttd_act($base)/*{{{*/
    {
    	//$base->db->debug = true;

		$empid 		= $this->get_var('empid');	
		$ttd 	= $this->get_var('diagnosa_pentablet');	
						
		$base->db->beginTrans();
		
		$sqlu = "UPDATE emp SET ttd = '".$ttd."' WHERE empid = ".$empid;		
		$ok = $base->dbQuery($sqlu);
				
		
		/*-----------------DEBUG-----------------*/
		if(!$ok || $base->db->debug)
		{
			$base->db->rollBackTrans();
			die('ERROR or DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
		}
		
		die("<script>window.location.replace('?mod=nurse_pop&cmd=setup_ttd&empid=".$empid."&".MYSID."')</script>");
    }/*}}}*/


    function sub_setup_gudang_act_only_perawat($base) /*{{{*/
{
    // gudang yang ingin ditambahkan
    $targetGudang = "235";

    // 1) ambil daftar pid dari tabel person sesuai query Anda
    $rsP = $base->dbQuery("
        SELECT pid
        FROM person
        WHERE is_nurse IS TRUE
          AND is_dead IS FALSE
    ");

    $pids = [];
    if ($rsP && $rsP->RowCount() > 0) {
        // iterasi recordset (ADODB-style assumed)
        while (!$rsP->EOF) {
            $pidRaw = $rsP->fields['pid'];
            // pastikan integer (mempertahankan negative bila ada)
            $pids[] = intval($pidRaw);
            $rsP->MoveNext();
        }
    }

    if (count($pids) === 0) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Tidak ada PID dari query person (is_nurse=true AND is_dead=false).',
            'summary' => ['updated'=>0,'skipped'=>0,'missing'=>[], 'errors'=>[]]
        ], JSON_PRETTY_PRINT);
        return;
    }

    // prepare
    $sqls = [];
    $summary = [
        'updated' => 0,
        'skipped' => 0,
        'missing' => [], // pid yang tidak ditemukan di web_users
        'errors' => []
    ];

    foreach ($pids as $pid) {
        // safety cast
        $pid = intval($pid);

        // ambil row web_users untuk pid ini
        $rsU = $base->dbQuery("SELECT gudang FROM web_users WHERE pid = " . $pid);

        if ($rsU && $rsU->RowCount() > 0) {
            $currentSerialized = $rsU->fields['gudang'];

            // Unserialize aman: jika gagal, jadikan array kosong
            $arr = @unserialize($currentSerialized);
            if (!is_array($arr)) {
                $arr = [];
            }

            // Normalisasi isi (string, trim, hapus empty, uniq)
            $clean = [];
            foreach ($arr as $v) {
                $vv = trim((string)$v);
                if ($vv !== '') $clean[] = $vv;
            }
            $clean = array_values(array_unique($clean));

            // Jika target belum ada, tambahkan dan buat UPDATE
            if (!in_array($targetGudang, $clean, true)) {
                $clean[] = $targetGudang;
                $clean = array_values(array_unique($clean));
                $newSerialized = serialize($clean);

                // quoting/escaping safe (ADODB qstr if exists, else fallback to pg_escape_string)
                if (method_exists($base->db, 'qstr')) {
                    $q = $base->db->qstr($newSerialized);
                } else {
                    // fallback: pastikan function pg_escape_string tersedia (Postgres)
                    if (function_exists('pg_escape_string')) {
                        $q = "'" . pg_escape_string($newSerialized) . "'";
                    } else {
                        // very last resort: add simple addslashes (not ideal)
                        $q = "'" . addslashes($newSerialized) . "'";
                    }
                }

                $sqls[] = "UPDATE web_users SET gudang = $q WHERE pid = " . $pid;
                $summary['updated']++;
            } else {
                $summary['skipped']++;
            }
        } else {
            // web_users row tidak ditemukan -> catat dan jangan insert
            $summary['missing'][] = $pid;
        }
    }

    // Jika tidak ada SQL untuk dijalankan
    if (count($sqls) === 0) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Tidak ada perubahan (semua user sudah memiliki gudang '.$targetGudang.' atau tidak ada user di web_users).',
            'summary' => $summary
        ], JSON_PRETTY_PRINT);
        return;
    }

    // Execute semua UPDATE dalam 1 transaksi
    $ret = $base->array_trans_execute($sqls);

    if ($ret != '') {
        // terjadi error saat eksekusi
        $summary['errors'][] = $ret;
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Gagal mengeksekusi',
            'summary' => $summary
        ], JSON_PRETTY_PRINT);
        return;
    }

    // sukses
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Batch update selesai',
        'summary' => $summary
    ], JSON_PRETTY_PRINT);
}
/*}}}*/

function sub_setup_gudang_act_only_bypid($base) /*{{{*/
{
    // gudang yang ingin ditambahkan
    $targetGudang = "235";

    // daftar PID sebagai string (dari contoh Anda)
    $pidString = "-1191,-691,-462,-718,-701,-415,-1028,-1134,-920,-713,-873,-621,-601,-965,-284,-615,-690,-595,-495,-708,-616,-1281,-704,-602,-771,-995,-775,-689,-719,-1327,-1264,-1161,-448,-332,-593,-717,-223,-457,-1278,-1268,-1121,-313,-506,-470,-177,-1094,-349,-151,-153,-536,-727,-1084,-447,-1122,-479,-729,-855,-375,-812,-1040,-767,-1076,-461,-469,-518,-1206,-1079,-869,-398,-614,-572,-705,-886,-285,-475,-765,-699,-1234,-573,-681,-703,-726,-639,-1357,-1108,-431,-229,-1025,-678,-510,-451,-653,-152,-1019,-526,-592,-527,-594,-1095,-433,-673,-1010,-971,-450,-1328,-557,-1041,-426,-772,-154,-252,-897";

    // 1) parse string menjadi array integer (mempertahankan sign negatif jika ada)
    $raw = array_map('trim', explode(',', $pidString));
    $pids = [];
    foreach ($raw as $r) {
        if ($r === '') continue;
        $pids[] = intval($r);
    }
    // hilangkan duplikat dan reindex
    $pids = array_values(array_unique($pids));

    if (count($pids) === 0) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Tidak ada PID valid ditemukan dari input.',
            'summary' => ['updated'=>0,'skipped'=>0,'missing'=>[], 'errors'=>[]]
        ], JSON_PRETTY_PRINT);
        return;
    }

    // prepare summary and sql list
    $sqls = [];
    $summary = [
        'updated' => 0,
        'skipped' => 0,
        'missing' => [], // pid yang tidak ditemukan di web_users
        'errors' => []
    ];

    // 2) ambil semua web_users untuk pid yang relevan dalam 1 query (efisiensi)
    // buat CSV pid untuk IN clause (perhatikan negatif di SQL tetap valid sebagai angka)
    $pidListSql = implode(',', $pids);
    $rsAll = $base->dbQuery("SELECT pid, gudang FROM web_users WHERE pid IN ($pidListSql)");

    // build map pid -> gudang (jika ditemukan)
    $existing = [];
    if ($rsAll && $rsAll->RowCount() > 0) {
        // iterasi ADODB-style
        while (!$rsAll->EOF) {
            $rowPid = intval($rsAll->fields['pid']);
            $existing[$rowPid] = $rsAll->fields['gudang'];
            $rsAll->MoveNext();
        }
    }

    // 3) proses tiap pid
    foreach ($pids as $pid) {
        if (array_key_exists($pid, $existing)) {
            $currentSerialized = $existing[$pid];

            // Unserialize aman
            $arr = @unserialize($currentSerialized);
            if (!is_array($arr)) $arr = [];

            // Normalisasi isi (string, trim, hapus empty, uniq)
            $clean = [];
            foreach ($arr as $v) {
                $vv = trim((string)$v);
                if ($vv !== '') $clean[] = $vv;
            }
            $clean = array_values(array_unique($clean));

            if (!in_array($targetGudang, $clean, true)) {
                $clean[] = $targetGudang;
                $clean = array_values(array_unique($clean));
                $newSerialized = serialize($clean);

                // safe quoting (ADODB qstr if exists, else fallback)
                if (method_exists($base->db, 'qstr')) {
                    $q = $base->db->qstr($newSerialized);
                } else {
                    if (function_exists('pg_escape_string')) {
                        $q = "'" . pg_escape_string($newSerialized) . "'";
                    } else {
                        $q = "'" . addslashes($newSerialized) . "'";
                    }
                }

                $sqls[] = "UPDATE web_users SET gudang = $q WHERE pid = " . $pid;
                $summary['updated']++;
            } else {
                $summary['skipped']++;
            }
        } else {
            // user tidak ada di web_users => catat saja (tidak melakukan INSERT)
            $summary['missing'][] = $pid;
        }
    }

    // 4) jika tidak ada UPDATE, return summary
    if (count($sqls) === 0) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Tidak ada perubahan (semua user sudah punya gudang '.$targetGudang.' atau tidak ada user di web_users).',
            'summary' => $summary
        ], JSON_PRETTY_PRINT);
        return;
    }

    // 5) execute semua UPDATE dalam 1 transaksi
    $ret = $base->array_trans_execute($sqls);

    if ($ret != '') {
        $summary['errors'][] = $ret;
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal mengeksekusi', 'summary' => $summary], JSON_PRETTY_PRINT);
        return;
    }

    // sukses
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Batch update selesai', 'summary' => $summary], JSON_PRETTY_PRINT);
}
/*}}}*/



}

?>
