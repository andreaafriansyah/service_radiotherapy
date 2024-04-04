<?php
/**
  * @author Luki RUstianto
	* Update By Jaya 
  * last: Thu Jan 9 15:09 WIB 2004
  * Update By Shandy 
  * last: Thu Jan 24 13:00 WIB 2004
  * @author Firman Wandayandi <firman@php.net>
  * update: Wed, Sep 29, 2004 15:52:34
*/
loadclass('dateparse');
class Registrasi_Laboratory extends Patient
{
  var $modname = 'Registrasi Lab';
	
  function Registrasi_Laboratory(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Registrasi_Lab: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("registrasi_lab: no submenu '$submenu' function");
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
    else return $this->sub_list_registrasi_lab($base);
  }/*}}}*/
  
//  function sub_admit_lab_add($base) /*{{{*/
//  {
//  	unset($_SESSION['admit_lab']);
//  	$this->sub_admit_lab($base);
//  } /*}}}*/
  
  function sub_admit_lab($base)/*{{{*/
  {
  	#print_r($_SESSION['userdata']->group);
    #$base->db->debug = true;
	$from = $this->get_var('from');
  	if($this->get_var('reload')=='') 
	{
		unset($_SESSION['admit_lab']);
		
	} 
	if(!empty($this->P))
	{
  		$data = $_SESSION['admit_lab'] = $this->P;
	}
	if(!empty($_SESSION['admit_lab']))
	{
		$data = $this->P = $_SESSION['admit_lab'];
	}

		$pid = $this->get_var('pid');		
    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage(''.$base->getLang('Harap memilih pasien').'.');
      return;
    }
    $pid = @intval($pid);

    $tpl = $base->_get_tpl('patient_form_admit_laboratory_new.html');
		$tpl->defineDynamicBlock('param');
		$tpl->defineDynamicBlock('hrg');
		$tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
		
	 //combo dockter tester : erik terkait auto confirm lab pas order 
	 $sql = "(SELECT '' as nama,'' as pid)
				UNION ALL(select b.nama as nama,(b.pid)::TEXT as pid
				FROM doctor_dept a,list_dokter b	
				WHERE a.did=15 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f'
				ORDER BY nama)";
	$rscombo = $base->dbQuery($sql);
	$tester_doc = $rscombo->getMenu2('tester_id','',false,false,$size=0, ' id="tester_id" class="textbox"');
	$auto_confirm_lab=$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='laboratori_confirm'");
	if($auto_confirm_lab == 'f')
	{
		$doc = $base->GetLang('Dokter Pemeriksa *');
	}
	else
	{
		$doc = $base->GetLang('Dokter Pemeriksa');
	
	}	
	$tpl->assign(array(
	 'DOK_TESTER'=> $doc,
	 'VDOK_TESTER'=> $tester_doc,
     // B : coding icep 15-3-12
     'VDISPH_NR'   => ($pid==0)?'':'none',
     'VMOBILE_NR'  => $this->get_var('mobile_nr'),
     'VPH_CODE'    => $this->get_var('ph_code'),
     'VPH_NR'      => $this->get_var('ph_nr'),
     'conf_lab'		=> $auto_confirm_lab,
     // E : coding icep 15-3-12
	));		

    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }

		//print_r($_SESSION['admit_lab']);die();
    //admit menu
	$is_perj = $this->get_var('is_perj');
	if ($pid !=0)
	{
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$is_perj), 'template');
	}
	else
	{$tpl->Assign('ADMIT','');}
    //medis menu
	if($pid==0)
	{	

		$tpl->assign(array(
							'MED_MENU' =>" ",
							'VDISP'    =>"none",
							'VDISPLAY' =>'style="display:none"',
					 ));
		
	}
	else
	{
    	$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
		$tpl->Assign('VDISPLAY', 'style="float:left;width: 100%;margin-top:5px"');
	}	
		//modif by icep 15-3-12
        if($this->get_var('rujukan') == 1 || $data['rujukan'] == 1){
			$tpl->assign(array(
									'VRUJUK_DALAM' =>"CHECKED",
									'VRUJUK_LUAR' =>"",
									'VRUJUK_SENDIRI' =>""
									
									));
		}elseif($this->get_var('rujukan') == 2  || $data['rujukan'] == 2){
			$tpl->assign(array(
									'VRUJUK_LUAR' =>"CHECKED",
									'VRUJUK_DALAM' =>"",
									'VRUJUK_SENDIRI' =>""
									));
        }elseif($this->get_var('rujukan') == 3  || $data['rujukan'] == 3){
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
		$doc  = $rs->getMenu2('doc_id',$doc_id,true,false,0,'class=textbox style="width:225"');
		$tpl->assign('DOC',$doc);

		$sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_lab($base,$tpl);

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

    $tglsampling = "<select name=\"ds\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tglsampling .= "<select name=\"ms\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tglsampling .= "<select name=\"ys\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year(date("Y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLSAMPLING',$tglsampling);
		$tpl->Assign('vjs', date('H:i'));

		$p = $_SESSION['labparam'];
    $tpl->Assign('PARAM','Set Parameter Test!');
	 $total = 0;
	 $tpl->assign('VALUE_PARAM_HRG' , '');
	 if(!is_array($p))
	 {
			$sqlparam = "SELECT a.* 
                         FROM laboratory_param a 
                         WHERE a.is_test='t'";
			$rsparam = $base->dbquery($sqlparam);		
			$terisi = FALSE;
		
			while (!$rsparam->EOF) 
			{
				$paramid = $p[$rsparam->fields['ltpid']];
				if ($paramid)
				{
					$terisi = TRUE;
					$total+=$rsparam->fields['test_price'];
					$tpl->AssignDynamic('param',array(
												'VALUE_PARAM_ID' => $rsparam->fields['ltpid'],
												'VALUE_PARAM' => $rsparam->fields['lpname']												
					));
					$tpl->parseConcatDynamic('param');
				}
				$rsparam->moveNext();
			}
		}
		else
		{
			for($i=0;$i<=1;$i++)
			{
				$key = ($i==0)?'p':'pp';
				if(!empty($p[$key]))
				{
					$terisi = TRUE;
					foreach($p[$key] as $k => $v)
					{
						$lpid = $base->dbGetOne("select lpid 
                                                 from laboratory_param 
                                                 where lpid='".$k."'
                                                    and is_test='t'" );
						$tpl->AssignDynamic('param',array(
											'VALUE_PARAM_ID' => $k,
											'VALUE_PARAM' 		=> $base->dbGetOne("select lpname from laboratory_param where lpid='".$lpid."'"),
						));
						$tpl->AssignDynamic('hrg',array(
											'VALUE_PARAM_HRG'	=> "<input type='hidden' name='harga_arr[]' value='".$p['h'][$k]."'>",
						));
						$tpl->parseConcatDynamic('param');
						$tpl->parseConcatDynamic('hrg');
					}
				}
			}
		}
		
		if($from == 'or_lab')
		{
			$tpl->assign('FROM','&from=or_lab');
		}
		else
		{
			$tpl->assign('FROM','');
		}
		
		//kondisi tombol batal,jika nilai from di url = or_lab maka akan kembali ke halaman pesan baru
		if($from == 'or_lab')
		{
			$tpl -> assign ('LINK_BATAL',"window.close();");
		}
		else
		{
			//$tpl -> assign ('LINK_BATAL',"document.locationClick='?mod=patient_admit_lab&cmd=abort_admit_lab';");
			$tpl -> assign ('LINK_BATAL',"history.back();");
		}
		
		if($this->Q['pop_win']=='yes')
		{
			$pop_act = "?mod=patient_laboratory_select_param&pid=".$this->Q['pid']."&tipe=".$this->P['tipe']."&ifirm_id=".$this->P['ifirm_id']."&".MYSID;
			$tpl->assign('JAVA' , "NewWindow('$pop_act','param_lab','850','600','yes');");
		}
		else
		{
			$tpl->assign('JAVA' , '');
		}
		
		
		$tpl->assign('VTOTAL',($p['tot']=='')?$total:round($p['tot'],0));
		if (is_array($p)) 
		{
			$_SESSION['labparam'] = '';
			unset($_SESSION['labparam']);
		}
		if (!$terisi)
		{
			$tpl->assign('param','');			
		}
				
    $this->tpl = $tpl;
	
  }/*}}}*/

	function sub_abort_admit_lab($base) /*{{{*/
	{
		unset($_SESSION['admit_lab']);
		die("<script language='javascript'>history.go(-2);</script>");
	} /*}}}*/
	
	function sub_act_set_param($base)/*{{{*/
	{
		$tipe=$this->get_var('tipe');
		$cmd=$this->get_var('cmd');
		$pid=$this->get_var('pid');
		
/*	
    $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');
    $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
    $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
    $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');*/

		$_SESSION['labparam'] = $this->P;
		
		$url="?mod=patient_admit_laboratory&tipe=$tipe&cmd=admit_lab&pid=$pid&reload=yes";
		$rr=rand(0,10000);
		die("<script language='javascript'>window.opener.location.replace('$url".MYSID."&rr=$rr');window.close();</script>");
	}/*}}}*/

	function sub_act_admit_lab($base)/*{{{*/
	{
		#$base->db->debug = true;	# DEBUG 
		$from = $this->get_var('from');
		$is_perj = $this->get_var('is_perj');		
		$pid = $this->get_var('pid');
		$cito = $this->get_var('cito');
		$pasien_tipe = $this->get_var('pasien_tipe');
		$tester_id = @intval($this->get_var('tester_id'));
		//echo "$tester_id";
		//die ('stop');
		
		$format_date = mktime(00,00,00,$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
		$date = date('Y-m-d', $format_date);
		$date_now = date('Y-m-d');
		// cek input tanggal 
		
		if ($date < $date_now && $this->get_var('d') !='')
		{ 
		  $this->page_msg = ("<script language=javascript>alert(\"".$base->getLang('Tanggal tidak boleh sebelum hari ini')."..\");window.location.replace(\"?mod=patient_admit_lab&type=3&cmd=admit_lab&pid=".$pid."\");</script>");
		  $this->sub_admit_lab($base);
		  return;
    	}
		
      	$cek = (@intval($pid)==0) ? '' : $this->check_is_admitted($base,$pid);
      	if ($cek  != '')
      	{
        	$this->tpl = $cek;
        	return;
      	}
		
		
		$rujukan = $this->get_var('rujukan');
        //die('stop'.$rujukan);
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_dr = $this->_get_doctor_name($base,@intval($this->get_var('doc_id')));			
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('doc_id');
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "".$base->getLang('Dari Luar')."";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "".$base->getLang('Keinginan Sendiri')."";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
		}
		
			//$reg_pro = $this->get_var('pros_msk');
			$doc_id = $this->get_var('doc_id');
			//$tdate = mktime(date('H'),date('I'),date('s'),$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
			$tdate = date('y-m-d H:i:s',$tdate);
			$reg_date = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.date("H:i:s");
			$sampling_date = $this->get_var('ys').'-'.$this->get_var('ms').'-'.$this->get_var('ds') . ' ' . $this->get_var('js') . ':' . date("s");

			$ref_notes = $this->get_var('catatan');
			//$pay = $this->get_var('pay');
			$no_urut = $this->get_var('nomer_urut');
			$create_id = $_SESSION['userdata']->pid;
			//ambil did dari tabel departement
			$sql = "SELECT did FROM department WHERE dept_code='lab'";
			$rs = $base->dbquery($sql);
			$curr_dept = $rs->fields['did'];
			//regpid yg baru
			$sql = "select nextval('regpatient_regpid_seq')";
			$newregpid = $base->dbGetOne($sql);			

		//insert into regpatient
		$record_reg = array();
		$record_reg['regpid'] 			= $newregpid;
		$record_reg['pid'] 				= $pid;
		$record_reg['is_perjanjian'] 	= ($is_perj!='')?$is_perj:'f';
		$record_reg['current_dept_nr'] 	= $curr_dept;
		$record_reg['reg_date'] 		= $reg_date;
		$record_reg['referrer_notes'] 	= $ref_notes;
		$record_reg['referrer_dr'] 		= $ref_dr;
		$record_reg['referrer_name'] 	= $ref_name;
		$record_reg['referrer_address'] = $ref_addr;
		$record_reg['doctor_id'] 		= $tester_id;
		$record_reg['rdid'] 			= ($rdid=='')?'null':$rdid;;
		$record_reg['referrer_internal_dr'] = ($ref_int_dr=='')?'null':$ref_int_dr;
		$record_reg['modify_id'] 		= $create_id;
		$record_reg['create_id'] 		= $create_id;
		$record_reg['create_time'] 		= 'now()';
		$record_reg['modify_time'] 		= 'now()';
		$record_reg['ifirm_id'] 		= (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
		$record_reg['firm_member'] 		= $this->get_var('firm_member','null');
		$record_reg['bagian'] 			= $this->get_var('bagian');
		$record_reg['subgroup'] 		= $this->get_var('subgroup');
		$record_reg['nopeg'] 			= $this->get_var('nopeg');
		$record_reg['nama_pegawai'] 	= $this->get_var('nama_pegawai');
		$record_reg['hub_pegawai'] 		= $this->get_var('hub_pegawai');
		$record_reg['nama_bebas'] 		= $this->get_var('nama_bebas');
		$record_reg['alamat_bebas'] 	= $this->get_var('alamat_bebas');
		$record_reg['sex_bebas'] 		= $this->get_var('sex_bebas');
		$record_reg['lahir_bebas'] 		= (@intval($pid)==0)?"'".$this->get_var('lahir_bebas_yy')."-".$this->get_var('lahir_bebas_mm')."-".$this->get_var('lahir_bebas_dd')."'":'null';
		// by icep 15-3-12
        $record_reg['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : 'NULL';
		$record_reg['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : 'NULL';
		$record_reg['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : 'NULL';
        //var_dump($this->get_var('mobile_nr_bebas').' '.$this->get_var('ph_code_bebas').' '.$this->get_var('ph_nr_bebas'));
        //die();
		// set by kel
		$is_admission = 0;
		foreach($_SESSION['userdata']->group as $k => $v) {
			// lab, rad,mcu,hemo
			if(($v!=38) || ($v!=43) || ($v!=80) || ($v!=96)) $is_admission = 1;
		}
				
		if($is_admission==1) $record_reg['is_admission'] = 'f';
		else $record_reg['is_admission'] = 't';
		
        // Sets adodb to converting all PHP nulls to SQL nulls.
        # !!SQL error.
        //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);
		
		$sql = "select * from regpatient where regpid = -1";
		$rs = $base->dbquery($sql);
		$no_sqli = 0;
		$sqli[$no_sqli] = $base->db->getInsertSql($rs,$record_reg);
		$no_sqli++;
		//$sqli[$no_sqli] = $base->db->getInsertSql($rs,$record_reg);
		//$no_sqli++;

		$lpid_arr = $this->get_var('lpid');
		$qty_arr = $this->get_var('qty');
		$lgdid_arr = $this->get_var('lgdid');
		if(!empty($lpid_arr))
		{
			$sql = "select nextval('laboratory_order_chem_locid_seq')";
			$newlocid = $base->dbGetOne($sql);
			//insert into laboratory_order_chem
			$record2['locid'] 			= $newlocid;
			$record2['regpid'] 			= $newregpid;
			$record2['lpid'] 				= $this->get_var('lpid');
			$record2['tester_id'] = $tester_id;
			$record2['modify_id'] 	= $create_id;
			$record2['create_id'] 	= $create_id;
			$record2['order_date'] 	= $reg_date;
			$record2['sampling_date'] 	= $sampling_date;
			$record2['status'] 			= $cito;
			$record2['diag_klinik'] = $ref_notes;
			$record2['doctor_id'] = $ref_int_dr;
			
			$sql = "select * from laboratory_order_chem where locid = -1";
			$rs = $base->dbquery($sql);
			$sqli[$no_sqli] = $base->db->getInsertSql($rs,$record2);
			$no_sqli++;
	
			// insert laboratory_order_chem_detail		
			$harga_arr = $this->get_var('harga_arr');
			$is_cito = ($cito=='on') ? 't':'f';
			if(!empty($lpid_arr))
			{
				$i = 0;
				$no_urut_lab=1;
				foreach($lpid_arr as $lpid)
				{
					if($qty_arr[$lpid] > 0)
					{
					for($qty=0; $qty < $qty_arr[$lpid]; $qty++) 
					{
					if($lgdid_arr[$lpid] != '')
					{
						$val_lgdid=$lgdid_arr[$lpid];
					}
					else
					{
						$val_lgdid = 'null';
					}
					$tipe_hasil = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid = {$lpid}");
					$nreff = explode('::',$this->_get_nilai_normal2($base,$newregpid,$lpid,$tipe_hasil,''));
					$nilai_normal = $nreff[2];
					$harga = round($harga_arr[$i],0);
					$sqli[$no_sqli] = "INSERT INTO laboratory_order_chem_detail(locid,lpid,modify_id,create_id,harga_rujukan,is_cito,nnormal,is_bill,no_urut,lgdid) 
															VALUES($newlocid,$lpid,$create_id,$create_id,$harga,'$is_cito','{$nilai_normal}',true,{$no_urut_lab},{$val_lgdid})";	
					$no_sqli++;
					
					$sql_child = "select * from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid and a.lpid_parent = $lpid";
					$rs_child = $base->dbquery($sql_child);
					while(!$rs_child->EOF)
					{
						 $nreff = explode('::',$this->_get_nilai_normal2($base,$newregpid,$rs_child->fields['lpid'],$rs_child->fields['tipe_hasil'],''));
						 $nilai_normal = $nreff[2];
							
						 $sql_sub = "select b.lpid, '' AS hasil, a.lpid_urut,b.tipe_hasil from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid AND a.lpid_parent =".$rs_child->fields['lpid']." ORDER BY a.lpid_urut";
						 $rs_sub = $base->dbquery($sql_sub);  
						
						 $sub_data    ='';// serialize($sub_data);
						 $sub_nnormal ='';// serialize($sub_nnormal);
						
						
						$sqli[$no_sqli] = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill, subdata,nnormal,nnormal_sub,no_urut,lgdid) 
																VALUES($newlocid,$lpid,".$rs_child->fields['lpid'].",$create_id,$create_id,0,false,false,'$sub_data','$nilai_normal','$sub_nnormal',{$no_urut_lab},{$val_lgdid})";
						$rs_child->moveNext();
						$no_sqli++;
					}
					$i++;
					$no_urut_lab++;
					}}
				}
			}	
			
			$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm'");
			if($cek_ada_konfirmasi == 'f') {
				$recConfirm['is_valid'] = 't';
				$sql = "select * from laboratory_order_chem where locid = $newlocid";
				$rs = $base->dbquery($sql);
				$sqli[$no_sqli] = $base->db->getUpdateSql($rs,$recConfirm);
				$note['is_closed'] = 't';
				$no_sqli++;
			}
				
			// note pasien
			$note['locid'] = $newlocid;
			$note['regpid'] = $newregpid;
			$note['pid'] = $pid;
			$note['src'] = 'laboratorium';
			$note['description'] = 'Order Laboratorium';
			$note['create_id'] = $note['modify_id'] = $create_id;
			
			$sql = "select * from note_patient where 1=2";
			$rs_note = $base->dbQuery($sql);
			$sqli[$no_sqli] = $base->db->getInsertSql($rs_note,$note);
			$no_sqli++;
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		//echo "$sqli";
		if ($sqli){
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				break;
			}
		}
		}
		//die ('stop');
		
		if($base->db->debug==true)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		if(!$ok)
		{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
			die($emsg);
			$this->page_msg = ("<script language=javascript>window.alert('".$base->getLang('Ada Kesalahan pengisian form')." !');window.location.replace('?mod=patient_admit_lab&type=3&cmd=admit_lab&pid=".$pid."');</script>");		
		}
		else
		{
			$base->db->commitTrans();
			if($cek_ada_konfirmasi == 'f')
			{
				$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
				if($sysmex_mode == 't')
				{
					$wsf = $this->_write_sysmax_file($base, $newlocid, 'NW');
				}
			}
			unset($_SESSION['admit_lab']);
		}
/*
        if ($pid == 0) {
            die("<script language='javascript'>window.location.replace('?mod=patient_view_admit&pid=$pid&regpid=$newregpid&".MYSID."');</script>");
        }
        die("<script language='javascript'>window.location.replace('?mod=patient_select&pid=$pid&cmd=view_detail&".MYSID."');</script>");
*/
		/*
		if(!empty($ltpid_arr))
		{
			die("<script language='javascript'>window.location.replace('?mod=laboratorium_list_order_edit_1&locid=".$newlocid."&action=edit&".MYSID."');</script>");
		}
		if($pasien_tipe=='perusahaan')
		{
			die("<script language='javascript'>window.location.replace('?mod=autopay_and_auto_print&pid=".$pid."&regpid=".$newregpid."&ifirm_id=".$this->P['ifirm_id']."&".MYSID."');</script>");
		}
		*/		
		//die();
		if($from == "or_lab")
		{
			die("<script language='javascript'>window.opener.location.replace('?mod=laboratory_list_order&".MYSID."');window.close();</script>");
		}
		else
		{
			die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
		}
		/*die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");*/
		
	}/*}}}*/
	
  function sub_lab_select_param($base)/*{{{*/
  {
    //$tpl = $base->getMessagePage($this->get_param_page($base));
    $tpl = $base->getMessagePage($this->get_new_param_page($base));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_registrasi_lab($base)/*{{{*/
  {
    $d = new dateparse;
		$tpl = $base->_get_tpl('patient_registrasi_lab.html');
		$tpl->defineDynamicBlock('row');

    if ($this->errmsg != '')
    {
      $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
      $tpl->assign('ERRMSG',"");
    }

    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $sql = "SELECT a.*,c.name_real,c.name_marga,d.name_formal,
            (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
            (SELECT f.class_name||', room '||g.room_prefix||' bed '||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
            FROM regpatient a,person c, department d
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
      return;
    }

    $sql = "SELECT b.tdkname,b.ptiid
            FROM poly_tdk_sub a,poly_tdk_list b 
            WHERE a.ptsid=b.ptsid AND a.did='{$rs->fields['current_dept_nr']}'";
    $rs2 = $base->dbquery($sql);
    $tdk = $rs2->getMenu2('ptiid','',false,false,0,'class=textbox');

    $tpl->assign(array(
      'NOREG' => $this->get_admit_id($rs->fields['regpid']),
      'VNOREG' => $this->get_medical_record_id($rs->fields['pid']),
      'NAME_UNIT' => $rs->fields['name_formal'],
      'NAME_REAL' => $rs->fields['name_real'],
      'NAME_FAMILY' => $rs->fields['name_marga'],
      'RUANG' => $rs->fields['namabed'],
      'DOCTOR_ID' => $rs->fields['doctor_id'],
      'TINDAK' => $tdk,
      'REGPID'=> $regpid,
      'PID'=> $this->get_var('pid'),
      'SID' => MYSID,
      'NAME_DOKTER' => $rs->fields['nama_dokter']));

    $sql = "SELECT a.*,b.*,c.name_real,d.name_formal,e.tdkname
			FROM regpatient a,patient_registrasi_lab b,
                    person c,department d,poly_tdk_list e
			WHERE 
            (a.regpid={$regpid} AND a.regpid=b.regpid AND a.doctor_id=c.pid 
             AND a.current_dept_nr=d.did AND b.ptiid=e.ptiid)
            ORDER BY b.tgl_registrasi_lab";
    $rs = $base->dbquery($sql);
    $this->_fill_static_registrasi_lab($base,$tpl);
		//list registrasi_lab
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while (!$rs->EOF)
		{				
			$tpl->assignDynamic('row',array(
					'KDID'    => $rs->fields['kdid'],					
					'REGPID'  => $regpid,
					'DATE' => $d->dbtstamp2string($rs->fields['tgl_registrasi_lab']),
					'ACT'	=> '&nbsp;' . $rs->fields['tdkname'],
					'NOTE'=> '&nbsp;' . $rs->fields['diagnosa'],
					'TIME'   => $rs->userTimeStamp($rs->fields['tgl_registrasi_lab'],'H:i'),
					'SID'	=> MYSID
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
    $this->tpl = $tpl;
  }/*}}}*/

	//==============================private==================
  function get_param_page($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('patient_lab_form.html');
    $tpl2->defineDynamicBlock('row');

		$tpl2->Assign(array(
					'PID'	=>	$this->get_var('pid'),
					'TIPE'	=>	$this->get_var('tipe')
					));
		//sql header
		$pid = $this->get_var('pid');
		$sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl2->assign(array(
						'VNORM'	=>	$this->get_medical_record_id($pid),
						'VNPASIEN'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
						'VALAMAT'	=>	$rs->fields['addr_str']
						));
		}
    //lab test group 
    $sql = "SELECT lpgid,lpgrname FROM lab_paramgroup";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
	  	
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }

    $i = 1;$maxelement=0;
    while (!$rs->EOF)
    {
      $tpl3 = $base->_get_tpl('patient_lab_group.html');
      $tpl3->defineDynamicBlock('row');
      $tpl3->assign('GROUP',$rs->fields['lpgrname']);
      $sql = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpgid='{$rs->fields['lpgid']}' AND a.lpid=b.lpid ORDER BY a.urutan";
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        $tpl3->assign('row','');
      }
      while (!$rs2->EOF)
      {
        $tpl3->assignDynamic('row',array(
          'PARAM'=>	$rs2->fields['lpname'],
          'LTPID' => $rs2->fields['ltpid'],
					'VHRG'	=> $rs2->fields['test_price']
					));
        $tpl3->parseConcatDynamic('row');
        $rs2->moveNext();
				$maxelement++;
			}
      $tpl2->assignDynamic('row',"P".$i,$tpl3->parsedPage());
      if ($i == 4)
      {
        $i=1;
        $tpl2->parseConcatDynamic('row');
      }
      else 
      {
        $i++;
      }
      $rs->moveNext();
    }
    if ($i <= 4)
    {
      for ($j=$i;$j<=4;$j++)
      {
        $tpl2->assignDynamic('row',"P".$j,'&nbsp;');
      }
      $tpl2->parseConcatDynamic('row');
    }
		$tpl2->assign('MAXELEMENT',$maxelement);
		
    return $tpl2->parsedPage();
  }/*}}}*/

  function get_new_param_page($base)/*{{{*/
  {    
	  #$base->db->debug = true;
	
    $sql = "SELECT COUNT(lpid)
            FROM laboratory_param
            WHERE is_test='t'";
    $count_data = intval($base->dbGetOne($sql));
	$maxrow     = round(@intval($count_data)/5);
	$ifirm_id   = $this->get_var('ifirm_id');
    $tpl2       = $base->_get_tpl('patient_laboratory_form_simple_new.html');
	$tpl2->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
	
	$vno = 1;
	$vrow_no = 0;
	$vrow = array('row_1g','row_2g','row_3g','row_4g','row_5g');
	
	$sql = "select a.lgdid,a.ltpid,a.name,a.description,b.name_formal,a.did 
			from lab_group_deases a, department b  
			where a.did is  not null and a.is_display='t' and a.is_delete = 'f' and a.did = b.did order by a.urutan";
	$rs  = $base->db->Execute($sql);
	
	$count_data = $rs->RecordCount();
	$max_row    = ceil((@intval($count_data)) / 5 );
		
	if($rs->EOF)
    {
        $tpl2->assign(array(
        'row_1g' => '',
        'row_2g' => '',
        'row_3g' => '',
        'row_4g' => '',
        'row_5g' => ''
        ));
    }
	else
	{
    	while(!$rs->EOF)
    	{     
			if($max_row < $vno)
            {
			    $vno = 1;
                $vrow_no++;
            }
			
            if($deptid != $rs->fields['did'] )
            {
                $deptid = $rs->fields['did'];
                $dept   = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'].'
                </strong></td></tr>';
            }
            else
            {
                if( $vno == 1    && $vrow_no > -1 )
                {
                    $dept = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'] .'
                    </strong></td></tr>';
                }
                else
                {
                    $dept = '';
                }
            }
			$v_lpid = explode(';',$rs->fields['ltpid']);
			$val_lp=COUNT(explode(';',$rs->fields['ltpid']));
			$par="";
			$i=1;
			$par_v='';
			while($i<=$val_lp)
			{
				if($v_lpid[$i] !='')
				{
					$nil=$base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$v_lpid[$i]}");
					$par[$i]=$nil;
					$par_v .=";".$par[$i];
				}
				$i++;
			}
			
			//$tpl2->assign(,$par_v);
			$val_vrow[$vrow_no] = 1;
			$tpl2->assignDynamic($vrow[$vrow_no], array(
			'DEPT'			=> $dept,
			'EXCEPT'  		=> "",
			'PARAM'   		=> $rs->fields['name'],
			'LP_PARAM'		=> $par_v,
			'GROUP_TEXT'   	=> strtoupper($rs->fields['name']),
			'text'			=> $rs->fields['description'],
			'valuegroup'   	=> $rs->fields['ltpid'],
			'lgdid'			=> $rs->fields['lgdid'],
			
			));
			$tpl2->parseConcatDynamic($vrow[$vrow_no]);
			$vno++;
			$rs->moveNext();
		}
		//yg rownya ga ada kosongkan aja
		for($i=0;$i<5;$i++){
			if(empty($val_vrow[$i])){
				//print_r($val_vrow[$i]."<br>".$i);
				$rownya = $i+1;
				$tpl2->assign(array(
				"row_".$rownya."g" => '',
				));
			}
		}
	}

    $tplx =& $tpl2->defineDynamicBlock('row');
    $tply =& $tplx->defineDynamicBlock('rew');
    $tplz =& $tply->defineDynamicBlock('riw');
        

    $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');
    $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
    $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
    $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
	$tpl2->Assign(array(
				'PID'	  => $this->get_var('pid'),
				'TIPE'	=> $this->get_var('tipe'),
                'JAMIN' => $jamin,
				'BEBAS' => $bebas,
                'SID'   => MYSID,
				'Nama Pasien'=>$base->getLang('Nama Pasien'),
				'Alamat'		=>$base->getLang('Alamat'),
				'No. Rekam Medis'	=>$base->getLang('No. Rekam Medis'),
				'Tempat Tes'		=>$base->getLang('Tempat Tes'),
				'Dalam'			=>$base->getLang('Dalam rs'),
				'Rujukan'			=>$base->getLang('Rujukan'),
				'TUTUP'			=>$base->getLang('TUTUP'),
				'Tutup'			=>$base->getLang('tutup'),
	));
		//sql header
		$pid = $this->get_var('pid');
		
		$sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=".$pid;
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl2->assign(array(
						'VNORM'	=>	$this->get_medical_record_id($pid),
						'VNPASIEN'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
						'VALAMAT'	=>	$rs->fields['addr_str']
						));
		}

    $sql = "SELECT lpgid,lpgrname 
            FROM lab_paramgroup 
            WHERE lpgid IN (SELECT DISTINCT lpgid 
                            FROM laboratory_param
                            WHERE is_test='t')
            ORDER BY no_urut";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }

      $cek_riw2 = true;

    $i = 1;$curline=0;
    $maxelement = 0;
    while (!$rs->EOF)
    {
      $tplz->emptyParsedPage();
      
      $tply->assign('GROUP',$rs->fields['lpgrname']);
		
		$fgid=1;//harga standard
		if($ifirm_id!="")
		{
			$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$ifirm_id");
			$sql_except = "(select c.ieid from insurance_exception c where c.bphid=4 and c.service_id=a.ltpid and c.ifirm_id=$ifirm_id) as except,";
		}
	    $sql = "SELECT $sql_except
						b.*,(c.tarif)::BIGINT as test_price FROM laboratory_param b,laboratory_tarif c
				WHERE b.lpgid='{$rs->fields['lpgid']}' and b.is_test='t' AND b.lpid=c.lpid AND c.hcid=0 and c.fgid=$fgid
				ORDER BY b.lpgid,b.urutan";
												
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        $cek_riw2 = false;
        $tply->assignDynamic('riw',array(
			   'VNONE'	  => 'none',
               'EXCEPT'	  => '',
               'PARAM'    => '',
               'LPID'     => '',
	 		   'OPPONENT' => '',
		       'VHRG'	  => ''
		));
      }
      while (!$rs2->EOF)
      {
        if ($curline > $maxrow)
        {
			$curline = 0;
           
            $tplx->parseConcatDynamic('rew');
            $tpl2->parseConcatDynamic('row');
            $tply->emptyParsedPage();
            $tplz->emptyParsedPage();
            //---resetting ...
            $tply->assign('GROUP',$rs->fields['lpgrname']);
            $i++;
					
        }
				
        $tply->assignDynamic('riw',array(
			   'VNONE'	  => '',
  		       'EXCEPT'	  => $rs2->fields['except']!=""?"'".$rs2->fields['lpname']."'":"''",
               'PARAM'    => $rs2->fields['lpname'],
               'LPID'     => $rs2->fields['lpid'],
	 		   'OPPONENT' => ($rs2->fields['is_rujukan']=='f') ? "p[".$rs2->fields['lpid']."]" : "",
			   'VHRG'	  => $rs2->fields['test_price'],
			   'NIL_HAR'  => $rs2->fields['test_price']
		));
        
        $tply->parseConcatDynamic('riw');
        $cek_riw2 = true;
        $curline++;
        $rs2->moveNext();
		
        $maxelement++;
        
        }
			
      $tplx->parseConcatDynamic('rew');
      
      $rs->moveNext();
      if($rs->EOF)
        $tpl2->parseConcatDynamic('row');
      //$curline++;
    }

    $tpl2->Assign('NUMTD',$i);
    $tpl2->assign('MAXELEMENT',$maxelement);

    return $tpl2->parsedPage();
  }/*}}}*/

  function get_new_param_page_old($base)/*{{{*/
  {    
    //$maxrow = 51;
	  //$base->db->debug = true;
		//print_r($_SESSION['admit_lab']);
	
    $sql = "SELECT COUNT(lpid)
            FROM laboratory_param
            WHERE is_test='t'";
    $count_data = intval($base->dbGetOne($sql));
		$maxrow = round(@intval($count_data)/6);
		$ifirm_id = $this->get_var('ifirm_id');
    $tpl2 = $base->_get_tpl('patient_laboratory_form_simple.html');

    $tplx =& $tpl2->defineDynamicBlock('row');
    $tply =& $tplx->defineDynamicBlock('rew');
    $tplz =& $tply->defineDynamicBlock('riw');
        
/*	$nama_bebas = $this->get_var('nama_bebas');
	$alamat_bebas = $this->get_var('alamat_bebas');
	$sex_bebas = $this->get_var('sex_bebas');
	$lahir_bebas_yy = $this->get_var('lahir_bebas_yy');
	$lahir_bebas_mm = $this->get_var('lahir_bebas_mm');
	$lahir_bebas_dd = $this->get_var('lahir_bebas_dd');
	$bebas  ="nama_bebas=".$nama_bebas;
    $bebas .="&alamat_bebas=".$alamat_bebas;
	$bebas .="&sex_bebas=".$sex_bebas;
	$bebas .="&lahir_bebas_yy=".$lahir_bebas_yy;
	$bebas .="&lahir_bebas_mm=".$lahir_bebas_mm;
	$bebas .="&lahir_bebas_dd=".$lahir_bebas_dd;
*/
    $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');
    $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
    $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
    $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
		$tpl2->Assign(array(
					'PID'	  => $this->get_var('pid'),
					'TIPE'	=> $this->get_var('tipe'),
          'JAMIN' => $jamin,
					'BEBAS' => $bebas,
          'SID'   => MYSID,
					'Nama Pasien'=>$base->getLang('Nama Pasien'),
					'Alamat'		=>$base->getLang('Alamat'),
					'No. Rekam Medis'	=>$base->getLang('No. Rekam Medis'),
					'Tempat Tes'		=>$base->getLang('Tempat Tes'),
					'Dalam'			=>$base->getLang('Dalam rs'),
					'Rujukan'			=>$base->getLang('Rujukan'),
					'Simpan'			=>$base->getLang('simpan'),
					'Tutup'			=>$base->getLang('tutup'),
					));
		//sql header
		$pid = $this->get_var('pid');
		
		$sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=".$pid;
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl2->assign(array(
						'VNORM'	=>	$this->get_medical_record_id($pid),
						'VNPASIEN'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
						'VALAMAT'	=>	$rs->fields['addr_str']
						));
		}

    $sql = "SELECT lpgid,lpgrname 
            FROM lab_paramgroup 
            WHERE lpgid IN (SELECT DISTINCT lpgid 
                            FROM laboratory_param
                            WHERE is_test='t')";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }

      $cek_riw2 = true;

    $i = 1;$curline=0;
		$maxelement = 0;
		//echo $maxrow."yahya";
    while (!$rs->EOF)
    {
      //reset smallest block
      $tplz->emptyParsedPage();
      $tply->assign('GROUP',$rs->fields['lpgrname']);
	  
			if($ifirm_id!="")
			{
				$sql_except = "(select c.ieid from insurance_exception c where c.bphid=4 and c.service_id=a.ltpid and c.ifirm_id=$ifirm_id) as except,";
			}
				$sql = "	SELECT $sql_except
												b.* FROM laboratory_param b 
										WHERE b.lpgid='{$rs->fields['lpgid']}' and b.is_test is true
										ORDER BY b.urutan";
												
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        //echo "$sql <br>";
        $cek_riw2 = false;
        $tply->assignDynamic('riw',array(
					'VNONE'		=> 'none',
		  		'EXCEPT'	=> '',
          'PARAM'=>	'',
          'LPID' => '',
			 		'OPPONENT' => '',
					'VHRG'	=> ''
					));
        //$tply->assign('riw',"");
      }
			
      while (!$rs2->EOF)
      {
				//echo $col."yahoo";
				
        if ($curline > $maxrow)
        {
					$curline = 1;
          $tplx->parseConcatDynamic('rew');
          $tpl2->parseConcatDynamic('row');
          $tplz->emptyParsedPage();
          $tply->emptyParsedPage();
          //---resetting ...
          $tply->assign('GROUP',$rs->fields['lpgrname']);
          $i++;
					
        }
				
				//echo $rs2->fields['lpname']. $curline ."<br>";
        $tply->assignDynamic('riw',array(
					'VNONE'		=> '',
		  		'EXCEPT'	=> $rs2->fields['except']!=""?"'".$rs2->fields['lpname']."'":"''",
          'PARAM'=>	$rs2->fields['lpname'],
          'LPID' => $rs2->fields['lpid'],
			 		'OPPONENT' => ($rs2->fields['is_rujukan']=='f') ? "p[".$rs2->fields['lpid']."]" : "",
					'VHRG'	=> $rs2->fields['test_price']
					));
        $tply->parseConcatDynamic('riw');
        $cek_riw2 = true;
        
        $rs2->moveNext();
				$maxelement++;
        $curline++;
			}
			
      $tplx->parseConcatDynamic('rew');
      $rs->moveNext();
      //$curline++;
    }

    $tpl2->Assign('NUMTD',$i);
		$tpl2->assign('MAXELEMENT',$maxelement);

    return $tpl2->parsedPage();
  }/*}}}*/

  function get_new_param_page_asli_20012011($base)/*{{{*/
  {    
    //$maxrow = 51;
	  //$base->db->debug = true;
		//print_r($_SESSION['admit_lab']);
	
    $sql = "SELECT COUNT(lpid)/4 
            FROM laboratory_param
            WHERE is_test='t'";
    $maxrow = intval($base->dbGetOne($sql));
		$ifirm_id = $this->get_var('ifirm_id');
    $tpl2 = $base->_get_tpl('patient_laboratory_form_simple.html');

    $tplx =& $tpl2->defineDynamicBlock('row');
    $tply =& $tplx->defineDynamicBlock('rew');
    $tplz =& $tply->defineDynamicBlock('riw');
        
/*	$nama_bebas = $this->get_var('nama_bebas');
	$alamat_bebas = $this->get_var('alamat_bebas');
	$sex_bebas = $this->get_var('sex_bebas');
	$lahir_bebas_yy = $this->get_var('lahir_bebas_yy');
	$lahir_bebas_mm = $this->get_var('lahir_bebas_mm');
	$lahir_bebas_dd = $this->get_var('lahir_bebas_dd');
	$bebas  ="nama_bebas=".$nama_bebas;
    $bebas .="&alamat_bebas=".$alamat_bebas;
	$bebas .="&sex_bebas=".$sex_bebas;
	$bebas .="&lahir_bebas_yy=".$lahir_bebas_yy;
	$bebas .="&lahir_bebas_mm=".$lahir_bebas_mm;
	$bebas .="&lahir_bebas_dd=".$lahir_bebas_dd;
*/
    $jamin="&ifirm_id=".$this->get_var('ifirm_id')."&firm_member=".$this->get_var('firm_member');
    $jamin.="&bagian=".$this->get_var('bagian')."&subgroup=".$this->get_var('subgroup');
    $jamin.="&nopeg=".$this->get_var('nopeg')."&nama_pegawai=".$this->get_var('nama_pegawai');
    $jamin.="&hub_pegawai=".$this->get_var('hub_pegawai');
		$tpl2->Assign(array(
					'PID'	  => $this->get_var('pid'),
					'TIPE'	=> $this->get_var('tipe'),
          'JAMIN' => $jamin,
					'BEBAS' => $bebas,
          'SID'   => MYSID,
					'Nama Pasien'=>$base->getLang('Nama Pasien'),
					'Alamat'		=>$base->getLang('Alamat'),
					'No. Rekam Medis'	=>$base->getLang('No. Rekam Medis'),
					'Tempat Tes'		=>$base->getLang('Tempat Tes'),
					'Dalam'			=>$base->getLang('Dalam rs'),
					'Rujukan'			=>$base->getLang('Rujukan'),
					'Simpan'			=>$base->getLang('simpan'),
					'Tutup'			=>$base->getLang('tutup'),
					));
		//sql header
		$pid = $this->get_var('pid');
		
		$sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=".$pid;
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl2->assign(array(
						'VNORM'	=>	$this->get_medical_record_id($pid),
						'VNPASIEN'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
						'VALAMAT'	=>	$rs->fields['addr_str']
						));
		}

    $sql = "SELECT lpgid,lpgrname 
            FROM lab_paramgroup 
            WHERE lpgid IN (SELECT DISTINCT lpgid 
                            FROM laboratory_param
                            WHERE is_test='t')";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }

      $cek_riw2 = true;

    $i = 1;$curline=0;
		$maxelement = 0;
    while (!$rs->EOF)
    {
      //reset smallest block
      $tplz->emptyParsedPage();
      $tply->assign('GROUP',$rs->fields['lpgrname']);
	  
			if($ifirm_id!="")
			{
				$sql_except = "(select c.ieid from insurance_exception c where c.bphid=4 and c.service_id=a.ltpid and c.ifirm_id=$ifirm_id) as except,";
			}
				$sql = "	SELECT $sql_except
												b.* FROM laboratory_param b 
										WHERE b.lpgid='{$rs->fields['lpgid']}' and b.is_test is true
										ORDER BY b.urutan";
												
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        //echo "$sql <br>";
        $cek_riw2 = false;
        $tply->assignDynamic('riw',array(
					'VNONE'		=> 'none',
		  		'EXCEPT'	=> '',
          'PARAM'=>	'',
          'LPID' => '',
			 		'OPPONENT' => '',
					'VHRG'	=> ''
					));
        //$tply->assign('riw',"");
      }
      while (!$rs2->EOF)
      {
        if ($curline > $maxrow)
        {
          $curline = 1;
          $tplx->parseConcatDynamic('rew');
          $tpl2->parseConcatDynamic('row');
          $tplz->emptyParsedPage();
          $tply->emptyParsedPage();
          //---resetting ...
          $tply->assign('GROUP',$rs->fields['lpgrname']);
          $i++;
        }

        $tply->assignDynamic('riw',array(
					'VNONE'		=> '',
		  		'EXCEPT'	=> $rs2->fields['except']!=""?"'".$rs2->fields['lpname']."'":"''",
          'PARAM'=>	$rs2->fields['lpname'],
          'LPID' => $rs2->fields['lpid'],
			 		'OPPONENT' => ($rs2->fields['is_rujukan']=='f') ? "p[".$rs2->fields['lpid']."]" : "",
					'VHRG'	=> $rs2->fields['test_price']
					));
        $tply->parseConcatDynamic('riw');
        $cek_riw2 = true;
        
        $rs2->moveNext();
				$maxelement++;
        $curline++;
			}
			
      $tplx->parseConcatDynamic('rew');
      $rs->moveNext();
      $curline++;
    }

    $tpl2->Assign('NUMTD',$i);
		$tpl2->assign('MAXELEMENT',$maxelement);

    return $tpl2->parsedPage();
  }/*}}}*/
  
  function _fill_static_registrasi_lab($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

    $jml = $this->Get_Jumlah_Antri_Lab($base);
    $num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='lab'";
    $rs = $base->dbquery($sql);

		$tpl->assign(array(
      'REGISTRASI'  => $base->getLang('REGISTRASI LABORATORIUM'),
      'PID'  => $this->get_var('pid'),
      'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
	  'No.Panggil'	=>$base->getLang('No. Panggil'),
      'VANTRI' => ' '.$jml,
      'NOURUT' => $num,
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'SAVE'  => $base->getLang('Simpan'),
      'TUTUP'   => $base->getLang('Tutup'),
	  'Ringkasan Klinis'=> $base->getLang('Ringkasan klinis '),
	  'Permintaan_Test_Cito'=> $base->getLang('Permintaan Test Cito'),
	  'Set_Parameter_Test'=> $base->getLang('Set Parameter Tes'),
	  'Dalam_Brawijaya'=> $base->getLang('Dalam RS'),
	  'Luar_Brawijaya'=> $base->getLang('Luar RS'),
	  'Keinginan_Sendiri'=> $base->getLang('Inisiatif Sendiri'),
	  'Ya'=> $base->getLang('Ya'),
	  'Tidak'=> $base->getLang('Tidak'),
      //add icep 15-3-12
      'Tgl Sampling' => $base->getlang('Tgl Sampling'),
      'MOBILE_NR'=> $base->getlang('Nomor HP'),
      'PH_NR'=> $base->getlang('Nomor Telepon'),
      'SID'	=> MYSID
    ));
  }/*}}}*/

  function sub_add_registrasi_lab($base)/*{{{*/
  {
    $doctor_id = $this->get_var('doctor_id');
    $regpid = $this->get_var('regpid');
    $tm = $this->get_var('tgl').'-'.$this->get_var('bln').'-'. $this->get_var('thn') .' '.$this->get_var('waktu');
    
    $sql = "SELECT * FROM patient_registrasi_lab WHERE 1=2";
    $rs = $base->dbquery($sql);
    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());

    $record = array();
    $record['tgl_registrasi_lab'] = $tm;
    $record['ptiid'] = $this->get_var('ptiid');
    $record['regpid'] = $this->get_var('regpid');
    $record['doctor_id'] = $this->get_var('doctor_id');
    $record['diagnosa'] = $this->get_var('diagnosa');
    $record['create_id'] = $_SESSION['userdata']->pid;
    $record['modify_id'] = $_SESSION['userdata']->pid;

    $sql = $base->db->getInsertSQL($rs,$record);

    $base->kcfg['soft_error'] = TRUE;
    $base->dbquery($sql);
    $base->kcfg['soft_error'] = FALSE;

    if ($rs == false)
    {
      $this->errmsg = $base->getLang('Kesalahan Insert.');
    }
    return $this->sub_list_registrasi_lab($base);
  }/*}}}*/

  //=======================static================
  function Get_Jumlah_Antri_Lab($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.locid) 
           FROM laboratory_order_chem a,regpatient b
           WHERE 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.order_date > (date (NOW())-interval '1 days') AND
            a.order_date < (date(NOW())+interval '24 hours')";
    return $base->dbGetOne($sql);
  }/*}}}*/

	function sub_value_param($base) /*{{{*/
	{
		$this->sub_admit_lab($base);
	}/*}}}*/

}
?>
