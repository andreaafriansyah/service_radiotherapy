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
class Rekam_medis extends Modules
{
	var $tpl = "";
	var $modname = "Rekam Medis";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function rekam_medis(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Rekam Medis: base class not loaded");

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
		$tpl->assign('IMG','rekam medis');
		$this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu nurse module **/
  function sub_rekam_medis_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
							$base->getLang('Monitoring Pasien') 			=> array('icd_pasien.png','?mod=nurse_icd_search&' . MYSID),
							$base->getLang('Ekspedisi RM')		=> array('ekspedisi_rm.png', array( 
										//$base->getLang('Ekspedisi Masuk') 		=> '?mod=expedisi&cmd=patient_list_file_inside&' . MYSID,
										$base->getLang('Ekspedisi Masuk / Keluar')		=> '?mod=expedisi&cmd=view_patient_list&' . MYSID,
										$base->getLang('Ekspedisi Masuk / Keluar NEW')		=> '?mod=expedisi&cmd=view_patient_list_journey&' . MYSID,
										$base->getLang('Peminjaman Rekam Medis Diluar Layanan')	=> '?mod=expedisi&cmd=view_peminjaman&' . MYSID,
							)),
							$base->getLang('Laporan') 		=> array('laporan.png', array( 
										//$base->getLang('Medical Record Report') 		=> '?mod=rekam_medis_report&' . MYSID,
										$base->getLang('Register Penomoran') 	=> '?mod=patient_penomoran&' . MYSID,
										$base->getLang('OutPatient ICD') 		=> '?mod=rekam_medis_icd_op&' . MYSID,
										$base->getLang('Laporan Peminjaman RM') 		=> '?mod=rekam_medis_lap&cmd=laporan_peminjaman&' . MYSID,
										$base->getLang('Laporan Merge RM') 		=> '?mod=rekam_medis_lap&cmd=laporan_merge_rm&' . MYSID,
                                        $base->getLang('Register Penamaan') 	=> '?mod=patient_penamaan&' . MYSID,
										$base->getLang('History Edit Data Identitas Pasien') 		=> '?mod=rekam_medis_lap&cmd=history_edit_pasien&' . MYSID,
							)),
							$base->getLang('Penggabungan RM') 			=> array('merge_rm.png','?mod=merge_rm&cmd=mergeForm_rm&' . MYSID),
                            #$base->getLang('ina-CBG') 			=> array('laporan.png','?mod=inacbg&cmd=export_inacbg&' . MYSID),//add cv 111214
							/* $base->getLang('ina-CBG')	=> array('laporan.png', array( 
								// $base->getLang('Send Data') 	=> '?mod=inacbg&cmd=export_inacbg&' . MYSID,
								$base->getLang('Perkiraan Tarif') 	=> '?mod=inacbg&cmd=list_perkiraan_tarif&' . MYSID,
							)), */
							$base->getLang('Setup')	=> array('setup.png', array ( //'?mod=icd_group&' . MYSID),
										//$base->getLang('Setup Group') => '?mod=icdgroup_setup&' . MYSID,
										//$base->getLang('ICD Group') => '?mod=icdgroup_assign&' . MYSID,
										$base->getLang('Assign ICD 10') => '?mod=icd_assign&' . MYSID,
										$base->getLang('Assign ICD 9') => '?mod=icd_assign_9&' . MYSID,
										$base->getLang('Diagnosa') => '?mod=diagnosa_assign&cmd=diagnosa_list&' . MYSID,
          						$base->getLang('Diagnosa Departemen') => '?mod=icd_assign_dept&' . MYSID,
                    					#$base->getLang('Setup ICOPIM') => '?mod=rekam_medis&cmd=setup_icopim&' . MYSID,
				                    	$base->getLang('Setup Mapping Laporan RL') => '?mod=master_rl&cmd=setting_rl_list&' . MYSID,
				                    	$base->getLang('Setup Mapping Laporan RL 6.3') => '?mod=master_rl_63_rekam_medis&' . MYSID,
							)),
              // $base->getLang('Status Hunian Kamar')   => array('hunian.png','#" onclick="popFullScreen(\'?mod=hotelservice_ruang_info_struktur_all&blankfirst=t&\');'),
              $base->getLang('Status Hunian Kamar')   => array('hunian.png','?mod=rekam_medis_hunian&' .MYSID),
              // $base->getLang('Pemutihan RM')   => array('icd_pasien.png','?mod=rekam_medis&cmd=pemutihan_rm&' . MYSID),
							$base->getLang('Data Kelahiran Bayi')       => array('hunian.png', '?mod=list_data_kelahiran_bayi_rm&' . MYSID),
              $base->getLang('Lepas Relasi Ibu Bayi')   => array('hunian.png','?mod=rekam_medis&cmd=lepas_momchild&' .MYSID),
	 				 );

		$mod = $this->get_var('mod');    
		$this->set_topmenu($menus,$tpl);	
    $this->tpl =& $tpl;
  }/*}}}*/
	
	function sub_rekam_medis_menu2($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->assign('SUBMODULENAME', 'Report');
		
		$menus = array(
			$base->getLang('Rekap Pasien')	=>	'?mod=medrec_rekap_patient&' . MYSID,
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

		/** Add Nurse data **/
	function sub_nurse_assign($base)/*{{{*/
	{
		$d = new DateParse();
		$tpl = $base->_get_tpl('nurse_assign.html');		
		$act= $this->Q['act'];
		$pid = $this->get_var('pid');
		$mod = $this->get_var('mod');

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
		$this ->tpl =& $tpl ;
	}/*}}}*/
	
	/** Search nurse **/
function sub_nurse_search($base)/*{{{*/
{
$tpl = $base->_get_tpl('nurse_search.html');
$nam_dok = $this->Q['nama_nurse'];

($nam_dok != '' )? $tpl->assign('VNAMA_NURSE', $nam_dok) : $tpl->assign('VNAMA_NURSE', '');

//assign static
$tpl->assign(array(
		'AHREF' => '?',
		'TITLE' => $base->getLang('Search Nurse'),
		'CARI_NURSE' => $base->getLang('Nama Nurse'),
		'HIDDEN' => "<input type=hidden name=\"mod\" value=\"nurse_search_result\">",
		'FIND' => $base->getLang('CARI')
		));

$this->tpl = $tpl;
}/*}}}*/

	/** View List Nurses **/
  function sub_nurse_list($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('nurse_list.html');
		$nama_nurse = $this->Q['nama_nurse'];
		$nama_nurse = strtolower($nama_nurse);
		$d = new dateParse();
		
    $tpl->defineDynamicBlock('row');
    $tpl->assign('LIST',$base->getLang('List of Nurse'));

    $sql = "SELECT 
              a.name_real,a.name_marga,a.pid,b.short_id,a.ph_code,a.ph_nr,a.mobile_nr, 
              a.sex,b.job_function_title,b.ir_code,b.date_join
            FROM person a,emp b 
            WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_nurse='t'
            	AND b.is_discharged='f'";

		if($nama_nurse != '')
		{
		$sql .= " AND (LOWER(a.name_real) LIKE '%%{$nama_nurse}%%') ORDER BY a.name_real";
		}else{
		$sql .= " ORDER BY a.name_real";
		}
    				 						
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
			$tpl->assign('KOSONG',"<tr align='center'><td colspan='6' bgcolor=\"#EEEEEE\">Tidak ada Nurse yang bernama '$nama_nurse' ... </td></tr>");
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {
			$tpl->assign('KOSONG', '');
			      $tpl->AssignDynamic('row', array(
            'TITEL'   => '&nbsp;' . $rs->fields['short_id'],
            'NAMA'    => "<a href='?mod=nurse_detail&pid={$rs->fields['pid']}'>{$rs->fields['name_real']} {$rs->fields['name_marga']} {$rs->fields['ir_code']}</a>",
						'VSEX'    =>$this->get_sex_image($rs->fields['sex']),
						'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
            'JABATAN' => '&nbsp;' . $rs->fields['job_function_title'],
						'TELEPON' => '&nbsp;' . $rs->fields['ph_code'].'-'. $rs->fields['ph_nr'],
						'MOBILE' => '&nbsp;' . $rs->fields['mobile_nr'],
						'JOIN' =>  '&nbsp;' . $d->isodate2string($rs->fields['date_join'])
						));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

	    $this->tpl = $tpl;
  }/*}}}*/

	/** view detail nurse data */
	
	function sub_nurse_detail($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_detail.html');
		$d = new DateParse;
		$pid =$this->get_var('pid');
		if($pid == '')
		{
		$this->sub_view_flow($base);
		return ;
		}

		$sql = "SELECT a.*,b.*,c.* FROM emp b,person a LEFT JOIN web_users c ON c.pid='$pid' WHERE a.is_nurse='t' AND a.pid='$pid' AND b.pid=a.pid" ;						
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
				
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_nurse_act_detail($base)/*{{{*/
  	{
			$tpl = $base->_get_tpl('nurse_assign.html');
			$d = new DateParse;
		
	    if ($this->P['pid'] == '' || $this->P['edit'] == '')
    	{
				return $this->sub_nurse_detail($base);
    	}
			$pid = $this->get_var('pid');
			
			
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
			
			$this->_fill_tpl_static_vars($base,$d,$tpl);
			
		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}
			
		$this->_fill_dynamic_vars($base,$d,$tpl,$rs);

		$mod = $this->get_var('mod');
					
		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}
							
			$this->tpl = $tpl;
  	}/*}}}*/

 /** act insert / update nurse */	
	function sub_nurse_register($base)/*{{{*/
	{

		//check
		$pid = @intval($this->P['pid']);
		$pid_delete=@intval($this->Q['pid']);
		$empid_delete=@intval($this->Q['empid']);
		$act= $this->Q['act'];

		if($pid == '' && $pid_delete == ''){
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
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record2['create_id'] = $_SESSION['userdata']->pid;
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			unset($record['pid']);
	  		//insert
			
			$sql = "SELECT * FROM person WHERE pid= -1";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$record);
			$rs_ins = $base->dbquery($sql);
			$base->kcfg['soft_error'] = true;

			$base->db->beginTrans();			

			if ($rs_ins)
			{
				$sql = "SELECT max(pid) FROM person";
    			$newpid = $base->dbquery($sql);
				$record2['pid'] = $newpid->fields['max'];				

				$sql = "SELECT * FROM emp WHERE empid= -1";
				$rs2 = $base->db->Execute($sql);
		  		$sql = $base->db->GetInsertSQL($rs2, $record2);
				$rs = $base->dbquery($sql);
			}
			if ($rs)
			{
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

    } else {
      //update
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			//$record['modify_time'] = "";
			//$record2['modify_time'] = "";
			$sql = "SELECT * FROM person WHERE pid = '$pid' ";
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $record);

			$sql = "SELECT * FROM emp WHERE pid = '$pid'";
			$rs2 = $base->db->Execute($sql);
			$newsql2 = $base->db->GetUpdateSQL($rs2, $record2);
						
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$rs = $base->dbquery($newsql);

			if ($rs){ 
				$rs = $base->dbquery($newsql2);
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
    $this->sub_nurse_detail($base);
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
				 'NAMA_NURSE'=> $base->getLang('Nama Nurse'),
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
				 'NAMA_NURSE'=> $base->getLang('Nama Nurse'),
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
	
	function sub_nurse_icd_search($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('nurse_icd_search.html');
		$regpid = $this->Q['regpid'];
		$icd_only = $this->Q['icd_only'];
		$is_discharge = $this->Q['is_discharge'];	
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

		//assign static
		$tpl->assign(array(
				'AHREF' => '?',
				'TITLE' => $base->getLang('Cari Data ICD-10 Pasien'),
				'CARI_REGPID' => $base->getLang('No. Registrasi'),
				'CEK_ICD' => $base->getLang('Hanya pasien yang belum mempunyai data ICD'),
				'IS_DISCHARGE' => $base->getLang('Hanya pasien yang sudah discharge/keluar'),
				'HIDDEN' => "<input type=hidden name=\"mod\" value=\"nurse_icd_search_result\">",
				'FIND' => $base->getLang('CARI'),
				'CHECK' =>$check,
				'CHECK_DISCHARGE' => $check_discharge,
				'VREGPID' =>$regpid,
				'SID'		=>SID
				));

		$this->tpl = $tpl;
	}/*}}}*/


	/** View List pasien ICD**/
  function sub_nurse_icd_search_result($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('nurse_icd_search_result.html');
		$regpid = $this->Q['regpid'];
		$icd_only = $this->Q['icd_only'];
		$is_discharge = $this->Q['is_discharge'];
		$d = new dateParse();

		if($icd_only !='')
		{
		$icd_cek = "AND b.regpid NOT IN (select regpid from patient_icd group by regpid)" ;
		$check ="CHECKED";
		$icd_str = "data ICD";
		}else{
		$icd_cek =  "";
		$check ="";
		$icd_str = "";
		}
		// Edited By Rio (Wed Mar  3 11:52:41 WIT 2004) 	
		if($is_discharge !='')
		{
		$discharge_cek = "AND b.is_discharged='t'";
		$check_discharge="CHECKED";
		}
		else
		{
		$discharge_cek = "";
		$check_discharge="";
		}
		//---------------
		$cek_regpid = ($regpid != '' )? "AND b.regpid LIKE '%%{$regpid}%%'" : ""; 
		

		$tpl->defineDynamicBlock('row');
    		$tpl->assign(array(
		'LIST' =>$base->getLang('List Pasien')
		));
		// ORIGINAL
		//$sql = "SELECT distinct(myconcats(a.name_real,a.name_marga))as name,a.pid,b.regpid,a.sex,b.reg_date,
		//	( select name_short from department where did = b.current_dept_nr)as dept
		//	FROM person a,regpatient b,patient_icd c,department z 
		//	WHERE a.pid=b.pid {$icd_cek} {$cek_regpid} AND a.is_dead='f' AND b.is_discharged='f' 
		//	AND b.current_dept_nr=z.did AND z.dept_code<>'rad' AND z.dept_code<>'lab' order by b.regpid";

		// EDITED BY RIO (Wed Mar  3 11:52:41 WIT 2004)
		$sql = "SELECT distinct(myconcats(a.name_real,a.name_marga))as name,a.pid,b.regpid,a.sex,b.reg_date,
                        ( select name_short from department where did = b.current_dept_nr)as dept
                        FROM person a,regpatient b,patient_icd c,department z
                        WHERE a.pid=b.pid {$icd_cek} {$cek_regpid} {$discharge_cek}
                        AND b.current_dept_nr=z.did AND z.dept_code<>'rad' AND z.dept_code<>'lab' order by b.regpid";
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
			$tpl->assign('KOSONG',"<tr align='center'><td colspan='6' bgcolor=\"#EEEEEE\">Tidak ".$icd_str." pasien dengan no.registrasi <font color=\"red\"> '$regpid'</font> ... </td></tr>");
      $tpl->assign('row','');
    }
		$num = @intval($this->Q['ror'])*15;
		$no = 1;
    while (!$rs->EOF)
    {
			$tpl->assign('KOSONG', '');
			      $tpl->AssignDynamic('row', array(
            			'VNO'   => $no+$num,
				'VREGPID' =>$this->get_admit_id($rs->fields['regpid']),
				'VREGPID2' =>$rs->fields['regpid'],
				'VPID' =>$rs->fields['pid'],
				'TITEL'   => '&nbsp;' . $rs->fields['short_id'],
            			'NAMA' => $rs->fields['name'],
				'VSEX'    =>$this->get_sex_image($rs->fields['sex']),
				'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
				'VTGL_REG' =>  $d->dbtstamp2string($rs->fields['reg_date']),
				'VDEPT'		=> $rs->fields['dept'],
				'SID'			=>SID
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
		$record["name_marga"] = $this->P['name_marga'];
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
		$record["is_nurse"] = 't';
		$record["pid"] = $this->P['pid'];
		$record["modify_id"] = $_SESSION['userdata']->login_id;
		$record["user_name"] = $this->P['user_name'];
		$record["pass"] = $this->P['pass'];
			
    return $record;
		
  }/*}}}*/

	/* Hasil post untuk tabel employee */
		function _fill_record_from_db_emp() 	/*{{{*/
  {
		$record = array();
							
		$record["short_id"] = $this->P['short_id'];
		$record["job_function_title"] = $this->P['job_function_title'];
		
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
		$record["stdrate"] = $this->P['nurse_tarif'];	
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
          'TITLE_P' => $base->getLang('DATA NURSE'),
					'TITLE' => $base->getLang('FORM DATA NURSE'),
					'TITLE_DETAIL' => $base->getLang('Data Pribadi'),
					'ID_NURSE'  => $base->getLang('No ID Nurse'),
					'NURSE_ID'	=> $base->getLang('No.ID Nurse'),
          'NAME'=> $base->getLang('Nama'),
          'NAME_DESC'      => $base->getLang('Nama lengkap'),
					'NAME_FAMILY' => $base->getLang('Nama Keluarga'),
					'NAME_REAL' => $base->getLang('Nama Asli'),
					'WORKPLACE' => $base->getLang('Tempat Kerja'),
					'JOB' => $base->getLang('Pekerjaan'),
					'LOGIN_ID'=>$base->getLang('User ID'),					
					'BIRTH_PLACE' => $base->getLang('Tempat Lahir'),
					'DATE_BIRTH' => $base->getLang('Tempat, tanggal Lahir'),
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
					'SID'=>SID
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
		$tpl->assign(array(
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
					//'VPID' => $rs->fields['pid']
					));
			
		}/*}}}*/

	function sub_report_mr($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("report_list_mr2.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->assign(array(
		'DISPLAY'												=> '',
		'IMG'													=> 'images/hotel_flow.png',
		'SID' 													=> MYSID,
		'Sensus_Bulanan_Rawat_Jalan'					     	=>	$base->getLang('Sensus Bulanan Rawat Jalan'),
        'Sensus_Bulanan_Rawat_Inap'					     		=>	$base->getLang('Sensus Bulanan Rawat Inap'),
        
		'Rekapitulasi_Data_Kunjungan_Pasien'		         	=> $base->getLang('Rekapitulasi Data Kunjungan Pasien Baru Lama'),
		'Laporan_Dalam_Bentuk_Angka'							=> $base->getLang('Laporan Dalam Bentuk Angka'),
		'Laporan_Rawat_Jalan'									=> $base->getLang('Laporan Rawat Jalan'),
		'Sensus_Harian_Pasien_Rawat_Jalan'						=> $base->getLang('Sensus Harian Pasien Rawat Jalan'),
		'Rekapitulasi_Data_Kunjungan_Pasien_per_Poliklinik'		=> $base->getLang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
		'Rekapitulasi_Jumlah_Kunjungan_Poliklinik_Per_Wilayah'	=> $base->getLang('Rekapitulasi Jumlah Kunjungan Poliklinik Per Wilayah'),
		'Rekapitulasi_Data_Kunjungan_Pasien_per_Dokter'			=> $base->getLang('Rekapitulasi Data Kunjungan Pasien per Dokter'),
		'Laporan_Dokter_Perujuk_Rawat_Inap'						=> $base->getLang('Laporan Dokter Perujuk Rawat Inap'),
		'Laporan_Pasien_Aktif_Rawat_Inap'						=> $base->getLang('Laporan Pasien Aktif Rawat Inap'),
		'Laporan_Listing_Paket'									=> $base->getLang('Laporan Listing Paket'),
		'Rekapitulasi_Data_Kunjungan_IGD_per_Dokter'			=> $base->getLang('Rekapitulasi Data Kunjungan IGD per Dokter'),
		'Rekapitulasi_Pasien_Rawat_Jalan'						=> $base->getLang('Rekapitulasi Pasien Rawat Jalan'),
		'Rekapitulasi_Pasien_Rujukan_Rawat_Jalan'				=> $base->getLang('Rekapitulasi Pasien Rujukan Rawat Jalan'),
		'Tingkat_Morbiditas_Pasien_(RL2b)'						=> $base->getLang('Tingkat Morbiditas Pasien (RL2b)'),
		'Tingkat_Survey_Lan_(RL2b1)'							=> $base->getLang('Tingkat Surveylan (RL2b1)'),
		'Laporan Penyakit Terbesar'								=> $base->getLang('Laporan Penyakit Terbesar'),
		'Laporan_Jumlah_Pasien_Lama_Baru'						=> $base->getLang('Laporan Jumlah Pasien Lama Baru'),
		'Laporan_Rawat_Inap'									=> $base->getLang('Laporan Rawat Inap'),
		'Sensus_Harian_Pasien_Rawat_Inap'						=> $base->getLang('Sensus Harian Pasien Rawat Inap'),
		'Sensus_Harian_Pasien_Rawat_Inap_per_Bulan'				=> $base->getLang('Sensus Harian Pasien Rawat Inap per Bulan'),
		'Rekapitulasi_Pasien_Rujukan_Rawat_Inap'				=> $base->getLang('Rekapitulasi Pasien Rujukan Rawat Inap'),
		'Rekapitulasi_Kunjungan_Imunisasi'						=> $base->getLang('Rekapitulasi Kunjungan Imunisasi'),
		'Data_Pasien_Rawat_Inap'								=> $base->getLang('Data Pasien Rawat Inap'),
		'Laporan_Pasien_Yang_Sudah_Pulang'						=> $base->getLang('Laporan Pasien Yang Sudah Pulang'),
		'Tingkat_Morbiditas_Pasien_(RL2a)'						=> $base->getLang('Tingkat Morbiditas Pasien (RL2a)'),
		'Tingkat_Survey_Lan(RL2a1)'								=> $base->getLang('Tingkat Surveylan (RL2a1)'),
		'Report_Transfer_Ruangan'								=> $base->getLang('Laporan Transfer Ruangan'),
		'Rujukan Pasien Rawat Inap'           					=> $base->getLang('Rujukan Pasien Rawat Inap'),
		
		'Top_Up_Deposit_Status_Report'							=> $base->getLang('Top Up Deposit Status Report'),
		'Tingkat_Penyakit_Tertinggi'							=> $base->getLang('Tingkat Penyakit Tertinggi'),
		'Sensus_Harian_Kegiatan_IGD'							=> $base->getLang('Sensus Harian Kegiatan IGD'),
		'Report RL1'											=> $base->getlang('Report RL1'),
		'Laporan_Lainnya'										=> $base->getLang('Laporan Lainnya'),
		
		'Rekapitulasi Pasien Rawat Inap'	=>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),		  
		'Laporan Pengguna Ruang Perawatan'	=>	$base->getLang('Laporan Pengguna Ruang Perawatan'),		  
		'Rekapitulasi Pasien Rawat Inap'	=>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),		  
		'Laporan Pasien Rawat Inap'			=>	$base->getLang('Laporan Pasien Rawat Inap'),		  
		
		'Rekapitulasi Pasien Rawat Inap'	=>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),		  
		'Laporan Pengguna Ruang Perawatan'	=>	$base->getLang('Laporan Pengguna Ruang Perawatan'),		  
		'Laporan Pengguna Ruang Perawatan'	=>	$base->getLang('Laporan Pengguna Ruang Perawatan'),		  
		'Laporan Pasien Rawat Inap'			=>	$base->getLang('Laporan Pasien Rawat Inap'),		  
			
		'Laporan Harian Kunjungan Pasien'										=>	$base->getLang('Laporan Harian Kunjungan Pasien'),		  
		'Laporan_Rekapitulasi_Harian_Perbandingan_Data_Kinerja_Profesional'		=>	$base->getLang('Laporan Rekapitulasi Harian Perbandingan Data Kinerja Profesional'),
		'Laporan_Tagihan_Pasien_Medical_Check_Up(MCU)Perusahaan'				=>	$base->getLang('Laporan Tagihan Pasien Medical Check Up(MCU)Perusahaan'),
		'Laporan Tipe Kunjungan'												=>$base->getLang('Laporan Tipe Kunjungan'),
		'Rekapan_Kunjungan_Perusahaan_Rekanan'	=>	$base->getLang('Rekapan Kunjungan Perusahaan Rekanan'),
		'Laporan_Medical_Check_Up_Per_Dokter'									=>	$base->getLang('Laporan Medical Check Up Per Dokter'),
		'Rekapitulasi_Pasien_Perusahaan'										=>	$base->getLang('Rekapitulasi Pasien Perusahaan'),		  
		'Laporan Pembayaran Paket'		=>	$base->getLang('Laporan Pembayaran Paket'),
		
		'Laporan_Dalam_Bentuk_Grafik'											=>	$base->getLang('Laporan Dalam Bentuk Grafik'),
		'Grafik_Trend_Kunjungan_Poliklinik'									=>	$base->getLang('Grafik Trend Kunjungan Poliklinik'),
		'Grafik_Perbandingan_Kunjungan_Poliklinik'							=>	$base->getLang('Grafik Perbandingan Kunjungan Poliklinik'),
		'Grafik_Trend_Statistik_Rawat_Inap'									=>	$base->getLang('Grafik Trend Statistik Rawat Inap'),
		'Grafik_Perbandingan_Kunjungan_Pasien_Perusahaan'						=>	$base->getLang('Grafik Perbandingan Kunjungan Pasien Perusahaan'),
		'Laporan_Pemeriksaan_Diagnostik'						=>	$base->getLang('Laporan Pemeriksaan Diagnostik'),
		'Laporan Unbill'						=>	$base->getLang('Laporan Unbill'),
		'Laporan Pasien Keluar'				=>	$base->getLang('Laporan Pasien Keluar'),
		'Cancel_Registrasi'				=>	$base->getLang('Cancel Registrasi'),
		'Laporan Bill Pasien dan Discount'				=>	$base->getLang('Laporan Bill Pasien dan Discount'),
		
		// --------------------- add Special report (Antio) --------------//
		
		'Laporan Ibu Melahirkan'				=>	$base->getLang('Laporan Ibu Melahirkan'),
		'Laporan Ibu Hamil'				=>	$base->getLang('Laporan Ibu Hamil'),
		'Laporan Kunjungan VK'				=>	$base->getLang('Laporan Kunjungan VK'),
		'Laporan Kunjungan OK'				=>	$base->getLang('Laporan Kunjungan OK'),
		'Laporan Soap OP'				=>	$base->getLang('Laporan Soap OP'),
		'Laporan Soap IP'				=>	$base->getLang('Laporan Soap IP'),
		'Laporan Patient Visit Lebih dari 2 Jam'				=>	$base->getLang('Laporan Patient Visit Lebih dari 2 Jam'),
		'Laporan Sensus SOAP'  =>	$base->getLang('Laporan Sensus SOAP'),
		'Laporan USG'  =>	$base->getLang('Laporan USG'),
		'Laporan_Medical_Check_Up(MCU)'	=>	$base->getLang('Laporan Tagihan Medical Check Up (MCU)'),
		'Laporan ODC'	=>	$base->getLang('Laporan ODC'),
		'Laporan Tindakan Dokter'	=>	$base->getLang('Laporan Tindakan Dokter'),
		'Laporan BMC'			=> $base->getLang('Laporan BMC'),
		'Laporan Tindakan Penunjang Medis'  =>  $base->getLang('Laporan Tindakan Penunjang Medis'),
		'Laporan Cancel Bill'	=>  $base->getLang('Laporan Cancel Bill'),
		'Laporan Uncheck Bill'	=> 	$base->getLang('Laporan Uncheck Bill'),
		'Laporan Pasien UGD Yang Order Laboratorium/Radiologi' =>	$base->getLang('Laporan Pasien UGD Yang Order Laboratorium/Radiologi'),
		'Laporan Pasien Meninggal'	=>	$base->getLang('Laporan Pasien Meninggal'),
		'Laporan Pasien MCU'		=>	$base->getLang('Laporan Pasien MCU'),
		'Per Item'					=>  $base->getLang('Per Item'),
		'Semua Item'				=> 	$base->getLang('Semua Item'),
		'Lap. Pasien Perusahaan'	=>	$base->getLang('Lap. Pasien Perusahaan'),
		'Pemeriksaan Per Item'		=>	$base->getLang('Pemeriksaan Per Item'),
		'Laporan Harian'			=>	$base->getLang('Laporan Harian'),
		'Lap.Dokter Pengirim'		=>	$base->getlang('Lap. Dokter Pengirim'),
		'Statistik Pesanan'			=>	$base->getlang('Statistik Pesanan'),
		'Lap.Rujukan'				=>	$base->getlang('Lap. Rujukan'),
		'Lap.Pemeriksaan'			=>  $base->getlang('Lap. Pemeriksaan'),
		'Laporan_Radiologi'			=>	$base->getlang('Lap. Radiologi'),
		'Laporan_Rehab_Medik'		=>	$base->getlang('Lap. Rehab Medik'),	
		'Laporan_Laboratorium'		=>	$base->getlang('Lap. Laboratorium'),
		'Report Rekap Doctor'		=>  $base->getlang('Lap. Doctor Rekap'),
		'Grafik_Perbandingan_Kunjungan'		=>	$base->getLang('Grafik Perbandingan Kunjungan'),
		'Grafik_Perbandingan_Kunjungan_in'		=>	$base->getLang('Grafik Perbandingan Kunjungan InPatient'),
		'Grafik_Perbandingan_Kunjungan_regional'		=>	$base->getLang('Grafik Perbandingan Kunjungan Regional'),
		'Laporan_Pasien_baru_per_hari'               => $base->getLang('Index Pasien Baru Per Hari'),
		));
		$this->info_rs($base, $tpl);
		$this->tpl =& $tpl;
  	}/*}}}*/

	 // Tambahan Modul MR untuk Input ICD OP
	function sub_op_icd($base)/*{{{*/
  	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=op_list_icd.xls');
			$tpl = $base->_get_tpl('op_list_icd_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('op_list_icd.html');
		}
		$tpl->defineDynamicBlock('row');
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
		
		$icd_only = $this->get_var('icd_only');
		$is_discharge = $this->get_var('is_discharge');	
		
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
	
		$tgls .= "<select name=\"d\">\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
		$tgls .= "<select name=\"m\">\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
		$tgls .= "<select name=\"y\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	
		$tgls2 .= "<select name=\"d2\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
		$tgls2 .= "<select name=\"m2\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tgls2 .= "<select name=\"y2\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		
		$tpl->Assign(array(
		'CEK_ICD' => $base->getLang('Hanya pasien yang belum mempunyai data ICD'),
		'IS_DISCHARGE' => $base->getLang('Hanya pasien yang sudah discharge/keluar'),
		'AWAL'	=> $tgls,
		'AKHIR'	=> $tgls2,
		'PERIODA'	=> 'Periode',
		'Tampil'    => $base->getLang('Tampil'),
		's/d'	=> 'S/D',
		'REKAPITULASI_PASIEN_RAWAT_JALAN_ICD' => 'Kontrol ICD Pasien ',
		));
		
		$sql="SELECT b.regpid,a.pid as mrn, get_name(a.pid) as name,get_department_name(b.current_dept_nr) as dept, 
					 AGE(cast(cast(a.date_birth as text) as timestamp)) as umur,b.v_counter as visit,
					 get_doctor_name(b.doctor_id) as doctor,b.reg_date as reg_date,b.discharge_date as discharge 
			from  person a,  regpatient b 
			where a.pid = b.pid {$icd_cek} {$discharge_cek}
			and a.pid > 0
			and b.current_dept_nr not in (15,16,27,57)
			and b.is_inpatient = 'f' and  date(b.discharge_date) between '".$start ."' and '" .$end."'";
		//echo "<pre>($sql)</pre>";	
		//$base -> db -> debug = true;		
	 	$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
 		  	while(!$rs->EOF)
			{
				 $uassign = '<input type="button" name="Button" class="btn btn-default" value=" '.$base->getLang('Assign ICD').' " onClick="NewWindow(\'?mod=rekam_medis_icd_op_popup&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['mrn'].'&d1='.$this->get_var('d').'&m1='.$this->get_var('m').'&y1='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&'.MYSID.'\',\'ICD\',1000,1000,\'yes\'); " />'; 	   
				 
				//pencarian ICD pasien
				$sql_icd = "SELECT a.kode, a.nama  FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
				$rs_icd=$base->dbQuery($sql_icd);  
				$txtcicd = '';
				$txtcicdnama = '';
				if($rs_icd->EOF)
				{
					$txtcicd = '-';
					$txtcicdnama = '-';
				}
				else
				{
					while (!$rs_icd->EOF)
					{
				 		
				 		$txtcicd .= '<b>'.$rs_icd->fields['kode'].'</b> <br> ';
						$txtcicdnama .= '<b>'.$rs_icd->fields['nama'].'</b> <br> ';
						
						$rs_icd->moveNext();
					}
				}	
			 	
				//pencarian DTD pasien
				$sql_dtd = "SELECT c.no_dtd  FROM icd10 a,patient_icd b,icd_diagnosa c WHERE a.icddid = c.icddid and a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
				$rs_dtd=$base->dbQuery($sql_dtd);  
				$txtcdtd = '';
				
				if($rs_dtd->EOF)
				{
					$txtcdtd = '-';
				}
				else
				{
					while (!$rs_dtd->EOF)
					{
				 	 	$txtcdtd .= '<b>'.$rs_dtd->fields['no_dtd'].'</b> <br> ';
						
						$rs_dtd->moveNext();
					}
				}
				$vhour = explode(' ', $rs->fields['reg_date']);		
				$vhourdsc = explode(' ', $rs->fields['discharge']);		
				$tpl->assignDynamic('row',array(
				  'VNO'   	=> $no++,
				  'VNORM'  	=> $this->get_medical_record_id($rs->fields['mrn']),
				  'VNAMA' 	=> $rs->fields['name'],
				  //'VAGE' 	=>  $rs->fields['umur'],
				  'VAGE' 	=>  str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),//$rs->fields['umur'],
				  'VPOLI'   => $rs->fields['dept'],  
				  'VVISIT'  => "V" .$rs->fields['visit'],  
				  'VDOKTER' => $rs->fields['doctor'],  
				  'VADMIT'  => $dp->dbtstamp2string($rs->fields['reg_date']),//$rs->fields['reg_date'],  
				  'VJAMADMIT'  => substr($vhour[1],0,8),  
				  'VDISCHARGE' => $dp->dbtstamp2string($rs->fields['discharge']),//$rs->fields['discharge'],  
				  'VJAMDISCHARGE'  => substr($vhourdsc[1],0,8), 
				  'VDIAG'   => $txtcicdnama,  
				  'VICD'    => $txtcicd,  
				  'VDTD'   	=> $txtcdtd,  
				  'VFUNC'	=> $uassign,  
				));
      
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		} 
	
	$save_to_excel = '<input type="button" class="btn btn-default" value = "Simpan ke Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekam_medis_icd_op_nh&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&tampil=1&is_excel=1&icd_only='.$icd_only.'&is_discharge='.$is_discharge.'&'.MYSID.'\');"  class="buttons">';
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		));	
	    $this->tpl = $tpl;
  }/*}}}*/
	function sub_op_icd___lagi($base)/*{{{*/
  	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=op_list_icd.xls');
			$tpl = $base->_get_tpl('op_list_icd_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('op_list_icd.html');
		}
		$tpl->defineDynamicBlock('row');
		$d = new dateParse();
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
		
		$icd_only = $this->get_var('icd_only');
		$is_discharge = $this->get_var('is_discharge');	
		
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
	
		$tgls .= "<select name=\"d\">\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
		$tgls .= "<select name=\"m\">\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
		$tgls .= "<select name=\"y\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	
		$tgls2 .= "<select name=\"d2\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
		$tgls2 .= "<select name=\"m2\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tgls2 .= "<select name=\"y2\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		
		$tpl->Assign(array(
		'CEK_ICD' => $base->getLang('Hanya pasien yang belum mempunyai data ICD'),
		'IS_DISCHARGE' => $base->getLang('Hanya pasien yang sudah discharge/keluar'),
		'AWAL'	=> $tgls,
		'AKHIR'	=> $tgls2,
		'PERIODA'	=> 'Periode',
		'Tampil'    => $base->getLang('Tampil'),
		's/d'	=> 'S/D',
		'REKAPITULASI_PASIEN_RAWAT_JALAN_ICD' => 'Kontrol ICD Pasien ',
		));
		
		$sql="SELECT b.regpid,a.pid as mrn, get_name(a.pid) as name,get_department_name(b.current_dept_nr) as dept, 
					 AGE(cast(cast(a.date_birth as text) as timestamp)) as umur,b.v_counter as visit,
					 get_doctor_name(b.doctor_id) as doctor,b.reg_date as reg_date,b.discharge_date as discharge 
			from  person a,  regpatient b 
			where a.pid = b.pid {$icd_cek} {$discharge_cek}
			and a.pid > 0
			and b.current_dept_nr not in (15,16,27,57)
			and b.is_inpatient = 'f' and  date(b.discharge_date) between '".$start ."' and '" .$end."'";
		//echo "<pre>($sql)</pre>";	
		//$base -> db -> debug = true;		
	 	$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
 		  	while(!$rs->EOF)
			{
				 $uassign = '<input type="button" name="Button" class="buttons" value=" '.$base->getLang('Tetapkan ICD').' " onClick="NewWindow(\'?mod=rekam_medis_icd_op_popup&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['mrn'].'&d1='.$this->get_var('d').'&m1='.$this->get_var('m').'&y1='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&'.MYSID.'\',\'ICD\',1000,1000,\'yes\'); " />'; 	   
				 
				//pencarian ICD pasien
				$sql_icd = "SELECT a.kode  FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
				$rs_icd=$base->dbQuery($sql_icd);  
				$txtcicd = '';
				if($rs_icd->EOF)
				{
					$txtcicd = '-';
				}
				else
				{
					while (!$rs_icd->EOF)
					{
				 		
				 		$txtcicd .= '<b>'.$rs_icd->fields['kode'].'</b> <br> ';
						
						$rs_icd->moveNext();
					}
				}	
			 	
				//pencarian DTD pasien
				$sql_dtd = "SELECT c.no_dtd  FROM icd10 a,patient_icd b,icd_diagnosa c WHERE a.icddid = c.icddid and a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
				$rs_dtd=$base->dbQuery($sql_dtd);  
				$txtcdtd = '';
				
				if($rs_dtd->EOF)
				{
					$txtcdtd = '-';
				}
				else
				{
					while (!$rs_dtd->EOF)
					{
				 	 	$txtcdtd .= '<b>'.$rs_dtd->fields['no_dtd'].'</b> <br> ';
						
						$rs_dtd->moveNext();
					}
				}
				
				$tpl->assignDynamic('row',array(
				  'VNO'   	=> $no++,
				  'VNORM'  	=> $this->get_medical_record_id($rs->fields['mrn']),
				  'VNAMA' 	=> $rs->fields['name'],
				  'VAGE' 	=>  $rs->fields['umur'],
				  'VPOLI'   => $rs->fields['dept'],  
				  'VVISIT'  => "V" .$rs->fields['visit'],  
				  'VDOKTER' => $rs->fields['doctor'],  
				  'VADMIT'  => $rs->fields['reg_date'],  
				  'VDISCHARGE' => $rs->fields['discharge'],  
				  'VDIAG'   => '',  
				  'VICD'    => $txtcicd,  
				  'VDTD'   	=> $txtcdtd,  
				  'VFUNC'	=> $uassign,  
				));
      
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		} 
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekam_medis_icd_op_nh&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&tampil=1&is_excel=1&'.MYSID.'\');"  class="buttons">';
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		));
	    $this->tpl = $tpl;
  }/*}}}*/	
 	function sub_op_icd_old($base)/*{{{*/
  	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=op_list_icd.xls');
			$tpl = $base->_get_tpl('op_list_icd_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('op_list_icd.html');
		}
		$tpl->defineDynamicBlock('row');
		$d = new dateParse();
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
		
		$tpl->Assign(array(
		'AWAL'	=> $tgls,
		'AKHIR'	=> $tgls2,
		'PERIODA'	=> 'Periode',
		'Tampil'    => $base->getLang('Tampil'),
		's/d'	=> 'S/D',
		'REKAPITULASI_PASIEN_RAWAT_JALAN_ICD' => 'Kontrol ICD Pasien',
		));
		
		$sql="SELECT b.regpid,a.pid as mrn, get_name(a.pid) as name,get_department_name(b.current_dept_nr) as dept, 
					 AGE(cast(cast(a.date_birth as text) as timestamp)) as umur,b.v_counter as visit,
					 get_doctor_name(b.doctor_id) as doctor,b.reg_date as reg_date,b.discharge_date as discharge 
			from  person a,  regpatient b 
			where a.pid = b.pid  
			and a.pid > 0
			and b.current_dept_nr not in (15,16,27,57)
			and b.is_inpatient = 'f' and  date(b.discharge_date) between '".$start ."' and '" .$end."'";
		//echo "<pre>($sql)</pre>";	
		//$base -> db -> debug = true;		
	 	$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
 		  	while(!$rs->EOF)
			{
				 $uassign = '<input type="button" name="Button" class="buttons" value=" '.$base->getLang('Assign ICD').' " onClick="NewWindow(\'?mod=rekam_medis_icd_op_popup&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['mrn'].'&d1='.$this->get_var('d').'&m1='.$this->get_var('m').'&y1='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&'.MYSID.'\',\'ICD\',1000,1000,\'yes\'); " />'; 	   
				 
				//pencarian ICD pasien
				$sql_icd = "SELECT a.kode  FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
				$rs_icd=$base->dbQuery($sql_icd);  
				$txtcicd = '';
				if($rs_icd->EOF)
				{
					$txtcicd = '-';
				}
				else
				{
					while (!$rs_icd->EOF)
					{
				 		
				 		$txtcicd .= '<b>'.$rs_icd->fields['kode'].'</b> <br> ';
						
						$rs_icd->moveNext();
					}
				}	
			 	
				//pencarian DTD pasien
				$sql_dtd = "SELECT c.no_dtd  FROM icd10 a,patient_icd b,icd_diagnosa c WHERE a.icddid = c.icddid and a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
				$rs_dtd=$base->dbQuery($sql_dtd);  
				$txtcdtd = '';
				
				if($rs_dtd->EOF)
				{
					$txtcdtd = '-';
				}
				else
				{
					while (!$rs_dtd->EOF)
					{
				 	 	$txtcdtd .= '<b>'.$rs_dtd->fields['no_dtd'].'</b> <br> ';
						
						$rs_dtd->moveNext();
					}
				}
				
				$tpl->assignDynamic('row',array(
				  'VNO'   	=> $no++,
				  'VNORM'  	=> $this->get_medical_record_id($rs->fields['mrn']),
				  'VNAMA' 	=> $rs->fields['name'],
				  'VAGE' 	=>  $rs->fields['umur'],
				  'VPOLI'   => $rs->fields['dept'],  
				  'VVISIT'  => "V" .$rs->fields['visit'],  
				  'VDOKTER' => $rs->fields['doctor'],  
				  'VADMIT'  => $rs->fields['reg_date'],  
				  'VDISCHARGE' => $rs->fields['discharge'],  
				  'VDIAG'   => '',  
				  'VICD'    => $txtcicd,  
				  'VDTD'   	=> $txtcdtd,  
				  'VFUNC'	=> $uassign,  
				));
      
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		} 
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekam_medis_icd_op_nh&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&tampil=1&is_excel=1&'.MYSID.'\');"  class="buttons">';
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		));
	    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_op_icd_add($base)/*{{{*/
  	{
    	$tpl = $base->_get_tpl('icd_outpatient.html');
		$tpl->defineDynamicBlock('row');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$d1=$this->get_var('d1');
		$m1=$this->get_var('m1');
		$y1=$this->get_var('y1');
		$d2=$this->get_var('d2');
		$m2=$this->get_var('m2');
		$y2=$this->get_var('y2');
		
	 	$d = new dateParse();
	 	$tpl->Assign(array(
	 		'VPID' 	=> $pid,
			'VREGPID' => $regpid,
			'vd1'		=> $d1,
			'vm1'		=> $m1,
			'vy1'		=> $y1,
			'vd2'		=> $d2,
			'vm2'		=> $m2,
			'vy2'		=> $y2,
 		));
	    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_setup_icopim($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('setup_icopim_list.html');
    $tpl->defineDynamicBlock('row');
    $key = $this->get_var('key');
    $by = $this->get_var('by');
    
    if($key != '')
    {
      if($by == 0)
        $addsql = " AND (lower(icopim_code) LIKE '%%".strtolower($key)."%%' OR lower(icopim_name) LIKE '%%".strtolower($key)."%%') ";
      else if($by == 1)
        $addsql = " AND lower(icopim_code) LIKE '%%".strtolower($key)."%%' ";
      else if($by == 2)
        $addsql = " AND lower(icopim_name) LIKE '%%".strtolower($key)."%%' ";
      else
        $addsql = "";  
    }  
      
    $sql = "SELECT * FROM icopim WHERE 1=1 {$addsql} ORDER BY icopim_code";
    $p = new TeraNavbar($base);
		$p -> build_geturl();
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$links = $p->getlinks("all", "on");
		$l = "";

		$rss = $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

		if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);	
		}else{
			$tpl->assign('PREVNEXT','');
		}
    
    if($rs->EOF)
      $tpl->assign('row', '<tr><td colspan=2>Tidak ada data</td></tr>');
    
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VKODE_ICD' => $rs->fields['icopim_code'],
        'VNAMA_ICD' => $rs->fields['icopim_name'],
        'Anda_Yakin_akan_menghapus_Data_ICOPIM' => $base->getLang('Anda yakin akan menghapus data icopim'),
        'VICOID'  => $rs->fields['icoid'],
        'SID' => MYSID,
        'ROW' => $this->get_var('row'),
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $tpl->assign(array(
      'ROW' => $this->get_var('row'),
      'KET' => '',
      'KODE_ICOPIM' => $base->getLang('Kode ICOPIM'),
      'NAMA_ICOPIM' => $base->getLang('Nama ICOPIM'),
      'FUNGSI'  => $base->getLang('Fungsi'),
      'TITLE'   => 'ICOPIM',
      'Cari'    => $base->getLang('Cari'),
      'pada'    => $base->getLang('Pada'),
      'KEY'     => $key,
      
      
    ));
      
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_add_icopim($base, $error='')/*{{{*/
  {
    $tpl = $base->_get_tpl('add_icopim.html');
    $icoid = $this->get_var('icoid');
    
    $addsql = ($icoid != '') ? " AND icoid='".$icoid."'" : ' AND 1=2';
    $sql = "SELECT * FROM icopim WHERE 1=1 $addsql";
    $rs = $base->dbQuery($sql);
    
    $tpl->assign(array(
      'TITLE' => ($icoid != '') ? $base->getLang('Edit ICOPIM') : $base->getLang('Tambah ICOPIM'),
      'KODE_ICOPIM' => $base->getLang('Kode ICOPIM'),
      'NAMA_ICOPIM' => $base->getLang('Nama ICOPIM'),
      'BUTTON'  => $base->getLang('Simpan'),
      'Batal'   => $base->getLang('Batal'),
      'KODE'  => $rs->fields['icopim_code'],
      'NAMA'  => $rs->fields['icopim_name'],
      'ERROR' => $error,
      'ICOID' => $icoid,
    ));
    $this->tpl = $tpl; 
  }/*}}}*/
  
  function sub_add_icopim_act($base)/*{{{*/
  {
    $icoid = $this->get_var('icoid');
    
    $addsql = ($icoid != '') ? " AND icoid='".$icoid."'" : ' AND 1=2';
    $sql = "SELECT * FROM icopim WHERE 1=1 $addsql";
    $rs = $base->dbQuery($sql);
    
    $rec['icopim_code'] = $this->get_var('kode');
    $rec['icopim_name'] = $this->get_var('nama');
    
    if($rs->EOF)
      $sqli = $base->db->getInsertSql($rs, $rec);
    else
      $sqli = $base->db->getUpdateSql($rs, $rec);
    
    if($sqli != '')
      $ret = $base->array_trans_execute(array($sqli));
    
    if($ret != '')
      $this->sub_add_icopim($base, 'Error, Proses gagal dilakukan.');
    else
      die('<script>window.opener.location.reload(); window.close();</script>');
      
  }/*}}}*/
  
  function sub_delete_icopim($base)/*{{{*/
  {
    $icoid = $this->get_var('icoid');
    $row = $this->get_var('row');
    $sql = "DELETE FROM icopim WHERE icoid=".$icoid."";
    $rs = $base->dbquery($sql);
    
     die('<script>window.location.replace("?mod=rekam_medis&cmd=setup_icopim&'.MYSID.'");</script>');
     
  }/*}}}*/

   function sub_pemutihan_rm($base)
  {
  	 $tpl = $base->_get_tpl('pemutihan_rm.html');

  	 $tpl->defineDynamicBlock('row');
  	  $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
  	 $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

  	 $sqla = "SELECT '1 Tahun Terakhir',1 UNION ALL
  	 		  SELECT '3 Tahun Terakhir',3 UNION ALL
  	 		  SELECT '5 Tahun Terakhir',5 UNION ALL
  	 		  SELECT '10 Tahun Terakhir',10";
  	 $ra   = $base->dbQuery($sqla);
  	 $tahun = $this->get_var('tahun',1);
  	 $combo_tahun = $ra->getMenu2('tahun',$tahun,false,false,0,"");
  	 $tpl->assign(array(
  	 	'tgl1'=> $tgl1,
  	 	'tgl2'=> $tgl2,
  	 	'C_tahun'=> $combo_tahun,
  	 	'norm'=> $this->get_var('norm'),
  	 	'nama'=> $this->get_var('nama'),
  	 	'VCHECKED'=> ($this->get_var('is_tanggal')!= 't') ? '' : 'checked',


  	 	));



  	 if($this->get_var('norm')!= '')
  	 {
  	 	$addsql = ' AND a.pid = '.$this->get_var('norm');
  	 }

  	 if($this->get_var('nama')!= '')
  	 {
  	 	$addsql.= "AND lower(b.name_real) like lower('%".$this->get_var('nama')."%')";
  	 }

  	 if($this->get_var('is_tanggal') != 't')
  	 {
  	 	$addsql .= "";
  	 }
  	 else
  	 {
  	 	$addsql .= "and b.pid not in (SELECT pid from regpatient where date(reg_date) > date('$tgl1'))";
  	 }




  	 $sql = "select max(regpid) as regpid,max(reg_date) as reg_date,b.name_real,b.pid from person b,regpatient a
  	 								 where a.pid = b.pid
  	 								 and (b.is_pemutihan is not true or b.is_pemutihan is null)
  	 								 $addsql 
  	 								 group by b.name_real,b.pid
  	 								 having (((date_part('year',age(date(max(a.reg_date)),CURRENT_DATE)))::INTEGER*-1) =1 OR ((date_part('year',age(date(max(a.reg_date)),CURRENT_DATE)))::INTEGER*-1) between 1 and $tahun) ";
  	 $rs = $base->dbQuery($sql);

  	// echo "<pre>".$sql."</pre>";

  	 if($rs->EOF)
  	 {
  	 	$tpl->assign('row','<tr><td colspan="5">Tidak ada data</td></tr>');
  	 }
  	 else
  	 {

  	 	$no = 1;
  	 	while(!$rs->EOF)
  	 	{

  	 		$tpl->assignDynamic('row',array(

  	 			'VRM'=> $this->get_medical_record_id($rs->fields['pid']),
  	 			'VNAMA'=> $rs->fields['name_real'],
  	 			'VREGDATE'=> date('d F Y',strtotime($rs->fields['reg_date'])),
  	 			'VNO'	=> $no,
  	 			'VPID'=> $rs->fields['pid'],


  	 			));
  	 		
  	 		$tpl->parseConcatDynamic('row');
  	 		$no++;
  	 		$rs->moveNext();
  	 	}
  	 }

  	 $this->tpl = $tpl;
  }

  function sub_putihkan_rm($base)
  {
  	$pid = $this->get_var('pid');

  	$sql = "UPDATE person SET is_pemutihan = 't',user_putih={$_SESSION['userdata']->pid},time_putih='now()' where pid = '".$pid."'";

  	$ok =$base->dbquery($sql);

  	if($ok)
  	{
		die('1');
	}
	else
	{
		die('0');
	}
  }

  function sub_putihkan_rm_all($base)/*{{{*/
  	{
  		$pid = $this->get_var('pid');

  		$new_pid = explode(',',$pid);

  		foreach ($new_pid as $key => $value) {
  			
  			$sql = "UPDATE person SET is_pemutihan = 't',user_putih={$_SESSION['userdata']->pid},time_putih='now()' where pid = '".$value."'";
  			$ok =$base->dbquery($sql);

  			if(!$ok)
  			{
  				break;
  			}
  		}

  		if(!$ok)
  		{
  			die('0');
  		}
  		else
  		{
  			die('1');
  		}
  	}/**/
  
  	function sub_lepas_momchild($base)/*{{{*/
    {
            $tpl = $base->_get_tpl('lepas_momchild.html');

            $act = $this->get_var('act');

            if($act == 1)
            {
                    $pid_bayi = $this->get_var('pid_bayi');
                    $pid_ibu = $this->get_var('pid_ibu');
                    $mcid = $this->get_var('mcidnya');

                    $base->dbQuery("DELETE FROM mom_child where mompid = '".$pid_ibu."' and childpid = '".$pid_bayi."' and mcid = '".$mcid."'");

                    $tpl->assign('MSG',"<font style='color:red'>RM BAYI $pid_bayi sudah dilepas relasinya</font>");
            }
            else
            {
                    $tpl->assign('MSG','');
            }
            //$tpl->assign('vact',$act);


            $this->tpl = $tpl;

    }/*}}}*/


    function sub_get_list_bayi($base)
    {
        $tpl = $base->_get_tpl('get_list_bayi.html');
        $tpl->defineDynamicBlock('row');


        $tpl->assign(array(
                'vbayi' => $this->get_var('rm_bayi'),
                'vibu' => $this->get_var('rm_ibu'),
                ));

        #$base->db->debug = true;
        $addsql = '';

        if($this->get_var('rm_bayi')!='')
        {
            $rm = str_replace('-','',$this->get_var('rm_bayi'));

            if($rm == 0)
            {
                    $addsql .= " AND (lower(c.name_real) like lower('%".$this->get_var('rm_bayi')."%'))";
            }
            else
            {
                    $rm_baru = str_replace('-','',$this->get_var('rm_bayi'));
               $addsql .= " AND (a.childpid = '".$rm_baru."')";
            }
        }

        if($this->get_var('rm_ibu')!='')
        {
                $rm2 = str_replace('-','',$this->get_var('rm_ibu'));

                if($rm2 == 0)
                {
                        $addsql .= " AND (lower(e.name_real) like lower('%".$this->get_var('rm_ibu')."%'))";
                }
                else
                {
                        $rm_baru2 = str_replace('-','',$this->get_var('rm_ibu'));
                   $addsql .= " AND (a.mompid = '".$rm_baru2."')";
                }
        }

		$sql = "SELECT distinct a.*,c.name_real,e.name_real as nama_ibu FROM mom_child a
                                LEFT OUTER JOIN bill_patient b on (a.regpid = b.regpid)
                                LEFT OUTER JOIN bill_patient g on (a.child_regpid = g.regpid)
                                INNER JOIN person c on (a.childpid = c.pid)
                                --INNER JOIN regpatient d on (a.child_regpid = d.regpid and d.bill_status = 0)
                                --INNER JOIN bill_patient_row k on (a.regpid = k.regpid and k.bpid is null)
                                --INNER JOIN bill_patient_row j on ((a.child_regpid = j.regpid or a.child_regpid = j.old_regpid) and j.bpid is null)
                                INNER JOIN regpatient p on (a.regpid = p.regpid and p.is_inpatient ='t' and p.current_dept_nr = 5 and p.is_discharged='f')
                                INNER JOIN regpatient o on (a.child_regpid = o.regpid and o.is_inpatient ='t' and o.current_dept_nr = 5)
                                --INNER JOIN regpatient k on (a.regpid = k.regpid and k.bill_status = 0)
                                INNER JOIN person e on (a.mompid = e.pid)
                                WHERE b.bpid IS null AND g.bpid IS null
                                $addsql
                                order by c.name_real,e.name_real";
				$rs = $base->dbQuery($sql);

		    if($rs->EOF)
		    {
		            $tpl->assign('row','<tr><td align="center" colspan="3">Tidak ada data</td></tr>');
		    }
		    else
		    {
		            while(!$rs->EOF)
		            {
		                    $tpl->assignDynamic('row',array(
		                            'VNAMA_BAYI'=> $this->get_medical_record_id($rs->fields['childpid']).' - '.$rs->fields['name_real'],
		                            'VNAMA_IBU' => $this->get_medical_record_id($rs->fields['mompid']).' - '.$rs->fields['nama_ibu'],
		                            'PID_BAY'=> $rs->fields['childpid'],
		                            'PID_MOM'=> $rs->fields['mompid'],
		                            'NAMA_BAYI'=> $rs->fields['name_real'],
		                            'NAMA_IBU'=> $rs->fields['nama_ibu'],
		                            'VMCID' => $rs->fields['mcid'],

		                            ));
		                    $tpl->parseConcatDynamic('row');
		                    $rs->movenext();
		            }
		    }


		    $this->tpl = $tpl;
    }

		function sub_list_data_kelahiran_bayi ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_data_kelahiran_bayi_rm.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');

        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_data_kelahiran_bayi.xls');
            $tpl = $base->_get_tpl('list_data_kelahiran_bayi_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_data_kelahiran_bayi_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));

        /*$sql = "SELECT a.childpid AS rm_child, b.name_real AS nama_child, b.date_birth AS tgl_lahir_child, c.reg_date AS reg_date_child,
              a.peneng AS no_label, a.mompid AS rm_mom, d.name_real AS nama_mom
        FROM mom_child a
        JOIN person b ON b.pid = a.childpid
        JOIN regpatient c ON c.regpid = a.child_regpid
        JOIN person d ON d.pid = a.mompid
        JOIN regpatient e ON e.regpid = a.regpid
        WHERE DATE(b.date_birth) BETWEEN '$tgl1' AND '$tgl2'
        ORDER BY tgl_lahir_child DESC, reg_date_child DESC";*/
        $sql = "SELECT a.childpid AS rm_child, b.name_real AS nama_child, b.date_birth AS tgl_lahir_child, c.reg_date AS reg_date_child,
              a.peneng AS no_label, a.mompid AS rm_mom, d.name_real AS nama_mom, a.regpid
        FROM mom_child a
        JOIN person b ON b.pid = a.childpid
        JOIN regpatient c ON c.regpid = a.child_regpid
        JOIN person d ON d.pid = a.mompid
        JOIN regpatient e ON e.regpid = a.regpid
        WHERE DATE(b.date_birth) BETWEEN '$tgl1' AND '$tgl2'
        ORDER BY tgl_lahir_child DESC, reg_date_child DESC";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
        $tpl->assign('row', '<tr><td align="center" colspan="7">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs->EOF) {
        $tpl->assignDynamic('row', array(
          'VNO'     => $no++,
          'VRM_CHILD'   => $this->get_medical_record_id($rs->fields['rm_child']),
          'VNAMA_CHILD' => $rs->fields['nama_child'],
          'VTGL_LHR'    => $dp->dbtstamp2stringina($rs->fields['tgl_lahir_child']),
          'VTGL_REG'    => $dp->dbtstamp2stringina($rs->fields['reg_date_child']).' '.date('H:i:s', strtotime($rs->fields['reg_date_child'])),
          'VNO_LBL'   => $rs->fields['no_label'],
          'VRM_MOM'   => $this->get_medical_record_id($rs->fields['rm_mom']),
          'VNAMA_MOM'   => $rs->fields['nama_mom'],
          'PIDNYA'      => $rs->fields['rm_mom'],
          'PIDBAYINYA'  => $rs->fields['rm_child'],
          'REGPIDNYA'   => $rs->fields['regpid']
        ));

      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TITLE'     => $base->getLang('List Data Kelahiran Bayi'),
            'PERIODE'   => $base->getLang('Periode'),
            'VTGL1'     => $tgl1,
            'VTG1'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'     => $tgl2,
            'VTG2'        => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
            'LIHAT'     => $base->getLang('Lihat'),
            'RM_CHILD'    => $base->getLang('No. RM Bayi'),
            'NAMA_CHILD'  => $base->getLang('Nama Bayi'),
            'TGL_LHR'   => $base->getLang('Tanggal Lahir'),
            'TGL_REG'   => $base->getLang('Tanggal Registrasi'),
            'NO_LBL'    => $base->getLang('No. Label'),
            'RM_MOM'    => $base->getLang('No. RM Ibu'),
            'NAMA_MOM'    => $base->getLang('Nama Ibu'),
            'SID'     => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/


}

?>
