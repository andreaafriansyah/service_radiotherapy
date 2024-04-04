<?php
/**
  * @author Ary
  * last: Mon Apr 19 12:22:08 WIT 2004 
  * @author Firman Wandayandi <firman@php.net>
  * update: Wed, Sep 29, 2004 15:53:21
*/
loadclass('dateparse');
class Registrasi_Gizi extends Patient
{
  var $modname = 'Registrasi Gizi';
	
  function registrasi_gizi(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Registrasi_Rehab: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("registrasi_gizi: no submenu '$submenu' function");
    return $this;

  }
  /*}}}*/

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
    else return $this->sub_admit_gizi($base);
  }/*}}}*/

  function sub_admit_gizi($base)/*{{{*/
  {
	$pid = $this->get_var('pid');		
    	if ($pid == ''){
	      	$this->tpl = $base->getMessagePage('Harap memilih pasien.');
	      	return;
    	}
    	$pid = @intval($pid);
    	$tpl = $base->_get_tpl('patient_form_admit_gizi.html');
		$tpl->defineDynamicBlock('param');
		$tpl->assign('TIPE',$this->get_var('tipe'));
    	$tpl->assign('ERR_MSG','');
		

    	if ($this->page_msg != ''){
      		$tpl->assign('ERR_MSG', $this->page_msg);
    	}
    	//admit menu
    	$tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$this->get_var('is_perj')), 'template');
    	//medis menu
	if($pid==0){
    		$tpl->assign(array(
				'MED_MENU' =>" ",
				'VDISP'    =>"none"
		));
	}
	else{
		$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
	}
		 
		if($this->get_var('rujukan') == 1){
			$tpl->assign(array(
				'VRUJUK_DALAM' =>"CHECKED",
				'VRUJUK_LUAR' =>"",
				'VRUJUK_SENDIRI' =>""
			));
		}elseif($this->get_var('rujukan') == 2){
			$tpl->assign(array(
				'VRUJUK_LUAR' =>"CHECKED",
				'VRUJUK_DALAM' =>"",
				'VRUJUK_SENDIRI' =>""
			));
		}elseif($this->get_var('rujukan') == 3){
			$tpl->assign(array(
				'VRUJUK_LUAR' =>"",
				'VRUJUK_DALAM' =>"",
				'VRUJUK_SENDIRI' =>"CHECKED"
			));
        }else{
			$tpl->assign(array(
				'VRUJUK_LUAR' =>"",
				'VRUJUK_DALAM' =>"",
				'VRUJUK_SENDIRI' =>""
			));
		}
		
	$doc_id = $this->get_var('doc_id');
	$sql="select nama,pid from list_dokter";
	$rs  =$base->dbQuery($sql);
	$doc  = $rs->getMenu2('doc_id','$doc_id',true,false,0,'class=textbox style="width:225"');
	$tpl->assign('DOC',$doc);
	$tpl->assign('DOKTER',$base->getLang('Dokter'));
	
	//COMBO DOKTER		
	$sql = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b 
		WHERE a.empid = b.empid AND b.did = 61 AND a.is_discharged = 'f' 
		ORDER BY nama";		
	$res = $base->dbQuery($sql);
	//$tpl->assign('LS_DOCTOR',$res->getMenu2('dsid',$dsid,true,false,0,'class="textbox" onChange="window.location.replace(\'?mod=nutrient_order&regpid='.$regpid.'&pid='.$pid.'&d=\' + GetObjectByName(\'d\').value + \'&m=\' + GetObjectByName(\'m\').value + \'&y=\' + GetObjectByName(\'y\').value + \'&did=\' + GetObjectByName(\'did\').value + \'&dsid=\' + GetObjectByName(\'dsid\').value + \'&diag_awal=\' + GetObjectByName(\'diag_awal\').value + \'&'.MYSID.'\');"'));
	$tpl->assign('VDOCTOR',$res->getMenu2('doctor_id',$dsid,true,false,0,'class="textbox" '));

	$sql = "SELECT * FROM person WHERE pid='$pid'";
    	$rs = $base->dbquery($sql);

    	$d = new DateParse();

    	$this->_fill_static_patient_admit($base,$tpl);
    	$this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    	$this->_fill_static_registrasi_gizi($base,$tpl);

    	$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
    	$tpl->Assign('VTGLREG',$tgls);

    $this->tpl = $tpl;
  }/*}}}*/

	//function sub_act_set_param($base)/*{{{*/
	/*{
		$tipe=$this->get_var('tipe');
		$cmd=$this->get_var('cmd');
		$pid=$this->get_var('pid');
		$p = $this->get_var('p');
		$_SESSION['labparam'] = $p;
		$url="?mod=patient_admit_lab&tipe=$tipe&cmd=admit_lab&pid=$pid&";
		die("<script language='javascript'>window.opener.location.replace('$url".MYSID."');window.close();</script>");
	}/*}}}*/

	function sub_act_admit_gizi($base)/*{{{*/
	{
		//$base->db->debug = true;
		//die('stop');
		$pid = $this->get_var('pid');
		$doctor_id = $this->get_var('doctor_id');
		$is_perj = $this->get_var('is_perj');

		$format_date = mktime(00,00,00,$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
		$date = date('Y-m-d',$format_date);
		$date_now = date('Y-m-d');

      		$cek = (@intval($pid)==0)? '' : $this->check_is_admitted($base,$pid);
      		if ($cek  != ''){
        		$this->tpl = $cek;
        		return;
      		}

		// cek input tanggal 
		
		if ($date < $date_now && $this->get_var('d') !=''){ 
      			$this->page_msg = ("<script language=javascript>alert(\"Tanggal tidak boleh sebelum hari ini..\");window.location.replace(\"?mod=patient_admit_rehab&tipe=6&cmd=admit_rehab&pid=".$pid."\");</script>");
      			$this->sub_admit_gizi($base);
      			return;
    		}

		//die('stop'.$date);
		
		$rujukan = $this->get_var('rujukan');
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('doc_id');
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
		}
		//$reg_pro = $this->get_var('pros_msk');
		$doc_id = $this->get_var('doc_id');
		$reg_date = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.date("H:i:s");
		
		
		$ref_notes = $this->get_var('catatan');
		//$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');
		$create_id = $_SESSION['userdata']->pid;
		//regpid yg baru
		$sql = "select nextval('regpatient_regpid_seq')";
		$newregpid = $base->dbGetOne($sql);
		
		//ambil did dari tabel departement
			$sql = "SELECT did FROM department WHERE dept_code='gizi'";
			$rs = $base->dbquery($sql);
			$curr_dept = $rs->fields['did'];
			
		
		//insert into regpatient
		$record_reg = array();
		$record_reg['regpid'] 				= $newregpid;
		$record_reg['pid'] 					= $pid;
		$record_reg['doctor_id']			= $doctor_id;
		$record_reg['is_perjanjian'] 		= ($is_perj!='')?$is_perj:'f';
		$record_reg['current_dept_nr'] 		= $curr_dept;
		$record_reg['reg_date']				= $reg_date;
		$record_reg['referrer_notes'] 		= $ref_notes;
		$record_reg['referrer_dr'] 			= $ref_dr;
		$record_reg['referrer_name'] 		= $ref_name;
		$record_reg['referrer_address'] 	= $ref_addr;
		$record_reg['rdid'] 				= $rdid;
		$record_reg['referrer_internal_dr'] = $ref_int_dr;
		$record_reg['modify_id'] 			= $create_id;
		$record_reg['create_id'] 			= $create_id;
		$record_reg['create_time'] 			= 'now()';
		$record_reg['modify_time'] 			= 'now()';
    	$record_reg['ifirm_id'] 			= (!empty($this->P['ifirm_id']))?(int)$this->P['ifirm_id']:'null';
    	$record_reg['firm_member'] 			= $this->get_var('firm_member');
    	$record_reg['bagian'] 				= $this->get_var('bagian');
    	$record_reg['subgroup'] 			= $this->get_var('subgroup');
    	$record_reg['nopeg'] 				= $this->get_var('nopeg');
    	$record_reg['nama_pegawai'] 		= $this->get_var('nama_pegawai');
    	$record_reg['hub_pegawai'] 			= $this->get_var('hub_pegawai');
		$record_reg['nama_bebas'] 			= $this->get_var('nama_bebas');
		$record_reg['alamat_bebas'] 		= $this->get_var('alamat_bebas');
		$record_reg['sex_bebas'] 			= $this->get_var('sex_bebas');
		#$record_reg['lahir_bebas'] 			=(@intval($pid)==0)? $this->get_var('lahir_bebas_yy')."-".$this->get_var('lahir_bebas_mm')."-".$this->get_var('lahir_bebas_dd'):"";	
		$record_reg['lahir_bebas'] 			= "'".$this->get_var('lahir_bebas')."'";
        
        // by icep 15-3-12
        $record_reg['mobile_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
		$record_reg['ph_code_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
		$record_reg['ph_nr_bebas'] 			= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
        //var_dump($this->get_var('mobile_nr_bebas').' '.$this->get_var('ph_code_bebas').' '.$this->get_var('ph_nr_bebas'));
        //die('stop dulu');
        	// Sets adodb to converting all PHP nulls to SQL nulls.
        	# !!SQL Error.
        	//defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);
		
		// set by kel
		$is_admission = 0;
		foreach($_SESSION['userdata']->group as $k => $v) {
			// lab, rad,mcu,hemo
			if(($v!=38) || ($v!=43) || ($v!=80) || ($v!=96)) $is_admission = 1;
		}
				
		if($is_admission==1) $record_reg['is_admission'] = 'f';
		else $record_reg['is_admission'] = 't';
	
		$sql = "select * from regpatient where 1=2";
		$rs = $base->dbquery($sql);
		$sql_reg = $base->db->getInsertSql($rs,$record_reg);

		$base->kcfg['soft_error'] = true;

		$base->db->beginTrans();
		$add_reg = $base->dbquery($sql_reg);

		//die('stop'.$sql);
		if($add_reg)
		{
			//ambil regpid yg baru diinput
			$sql = "select currval('regpatient_regpid_seq')";
			$newregpid = $base->dbGetOne($sql);
			$record2['tester_id'] = $doctor_id;
			$record2['from_doctor_id'] = $doctor_id;
			$record2['regpid'] = $newregpid;
			$record2['did'] = $curr_dept;
			$record2['modify_id'] = $create_id;
			$record2['create_id'] = $create_id;
			$record2['tgl_order'] = $reg_date;
			$record2['diagnosa']	= $ref_note;
			$record2['status']		= 'f';

			$sql = "select * from jangmed_order where jmid = -1";
			$rs = $base->dbquery($sql);
			$sql_loc = $base->db->getInsertSql($rs,$record2);
			$rs_loc = $base->dbquery($sql_loc);
		}

		
			
		$base->kcfg['soft_error'] = false;

		if($rs){
			$base->db->commitTrans();
		}else{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
			$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_gizi&tipe=6&cmd=admit_gizi&pid=".$pid."\");</script>");
		}
		
		if($this->get_var('pasien_tipe')=='perusahaan')
		{
			die("<script language='javascript'>window.location.replace('?mod=autopay_and_auto_print&pid=".$pid."&regpid=".$newregpid."&ifirm_id=".$this->P['ifirm_id']."&".MYSID."');</script>");
		}
		
		/*
		die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
		*/
		/*die("<script language='javascript'>window.parent.location.replace('?mod=konsul_gizi&cmd=list_pesan&".MYSID."');</script>"); */
		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=admit&pid=0&regpid=".$newregpid."&".MYSID."');</script>");
	}/*}}}*/

  function _fill_static_registrasi_gizi($base,&$tpl)/*{{{*/
  {
    	$cury = date('Y',time());
    	$sy = $cury-1;
    	$ey = $cury+1;

    	$jml = $this->Get_Jumlah_Antri_gizi($base);
    	$num = $jml+1;

    	$sql = "SELECT * FROM department WHERE dept_code='gizi'";
    	$rs = $base->dbquery($sql);

	$tpl->assign(array(
      		'REGISTRASI'  => $base->getLang('REGISTRASI KONSULTASI GIZI'),
      		'PID'  => $this->get_var('pid'),
      		//'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      		'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
      		'VANTRI' => ' '.$jml,
      		'NOURUT' => $num,
      		'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      		'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      		'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      		'TIMENOW'  => date('H:i',time()),
      		'SAVE'  => $base->getLang('Simpan'),
      		'TUTUP'   => $base->getLang('Tutup'),
		'SID'	=> MYSID
    	));
  }/*}}}*/
  
  //=======================static================
  function Get_Jumlah_Antri_gizi($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.jmid) 
           FROM jangmed_order a,regpatient b
           WHERE 
            a.did=(SELECT c.did FROM department c WHERE c.dept_code='gizi') AND 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.tgl_order > (date (NOW())-interval '1 days') AND
            a.tgl_order < (date(NOW())+interval '24 hours')";
    return $base->dbGetOne($sql);
  }/*}}}*/



}
?>
