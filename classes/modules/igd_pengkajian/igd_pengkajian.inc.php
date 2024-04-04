<?php
/**
 * @author MegaLoman
 * created by developer <developer@yahoo.com> 29 Aug 2015 10:32 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class Igd_pengkajian extends Modules
{
	var $tpl = "";
	var $modname = "IGD Pengkajian";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function igd_pengkajian(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("IGD Pengkajian: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("igd_pengkajian: no submenu '$submenu' function");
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

  	function sub_igd_pengkajian_menu($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('igd_pengkajian_menu.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($cmd=='input_pengkajian') $current_triage='class="current"';
	    if($cmd=='dokter_pengkajian') $current_dokter='class="current"';
		if($cmd=='perawat_pengkajian') $current_perawat='class="current"';
	    if($cmd=='catatan_terintegrasi_pengkajian') $current_terintegrasi='class="current"';
		if($cmd=='observasi_pengkajian') $current_observasi='class="current"';
		if($cmd=='tindak_lanjut_pengkajian') $current_tindak_lanjut='class="current"';
		if($cmd=='resep_elektronik_pengkajian') $current_resep_elektronik='class="current"';
		
	    $tpl->assign('CURRENT_TRIAGE',$current_triage);
	    $tpl->assign('CURRENT_DOKTER',$current_dokter);
		$tpl->assign('CURRENT_PERAWAT',$current_perawat);
		$tpl->assign('CURRENT_TERINTEGRASI',$current_terintegrasi);
		$tpl->assign('CURRENT_OBSERVASI',$current_observasi);
		$tpl->assign('CURRENT_TINDAK_LANJUT',$current_tindak_lanjut);
		$tpl->assign('CURRENT_RESEP_ELEKTRONIK',$current_resep_elektronik);
		

	    $tpl->assign(array(
	        'TRIAGE'=> $base->getLang('Triage'),
	        'DOKTER'=> $base->getLang('Dokter'),
			'PERAWAT'=> $base->getLang('Perawat'),
			'CATATAN TERINTEGRASI'=> $base->getLang('Catatan Terintegrasi'),
			'OBSERVASI'=> $base->getLang('Observasi'),
			'TINDAK LANJUT'=> $base->getLang('Tindak Lanjut'),
			'RESEP ELEKTRONIK'=> $base->getLang('Resep Elektronik'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/

	function sub_input_pengkajian2($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('igd_pengkajian.html');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');	

		if($this->is_orderable($base,$regpid)==false){
			$tpl->assign('TAMBAHAN',$this->error_message($base,6));
			$tpl->assign('VSHOW_SIMPAN','none');
		}else{
			$tpl->assign('TAMBAHAN', '');
			$tpl->assign('VSHOW_SIMPAN','');
		}

		$sql = "SELECT tipe_emergensi::int,modify_id FROM patient_igd_triage WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF)
			$mode = 'insert';
		else
		{
			$mode = 'edit';
		}

		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'SID'=>MYSID,
			'VENTRY_BY'=>($mode == 'edit') ? ucfirst($base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['modify_id'])) : '',
			'VMODE'=>$mode,
			'CHKCEk1'=>($rs->fields['tipe_emergensi']==1) ? 'checked="checked"' : "",
			'CHKCEk2'=>($rs->fields['tipe_emergensi']==2) ? 'checked="checked"' : "",
			'CHKCEk3'=>($rs->fields['tipe_emergensi']==3) ? 'checked="checked"' : "",
			'CHKCEk4'=>($rs->fields['tipe_emergensi']==4) ? 'checked="checked"' : "",
			'CHKCEk5'=>($rs->fields['tipe_emergensi']==5) ? 'checked="checked"' : "",
			));
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_input_pengkajian2($base)/*{{{*/
	{
		// $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$tipe_emergensi = intval($this->get_var('tipe_emergensi'));

		$base->db->beginTrans();

		if($mode == 'insert'){
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
			$data['regpid'] = $regpid;
		}

		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['modify_time'] = 'now()';
		$data['tipe_emergensi'] = $tipe_emergensi;

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_triage WHERE 1=2" : "SELECT * FROM patient_igd_triage WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqli = ($mode == 'insert') ? $base->db->getInsertSQL($rs,$data) : $base->db->getUpdateSQL($rs,$data);
		$ok = $base->dbQuery($sqli);


		if(!$ok || $base->db->debug) 
		{
			$errmsg = ($base->db->debug) ? 'DEBUG' : $base->db->errormsg();
			$base->db->rollBackTrans();
			die($errmsg);
		}
		
		$base->db->commitTrans();

		// return $this->sub_input_pengkajian($base);
		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=input_pengkajian&regpid=".$regpid."&pid=".$pid."');</script>");
	}/*{{{*/

	function sub_dokter_pengkajian2($base)/*{{{*/
	{
		// $base->db->debug=true;
		$tpl = $base->_get_tpl('igd_dokter_pengkajian.html');
		$regpid 	= $this->get_var('regpid');
		$pid 		= $this->get_var('pid');
		$login_id 	= $_SESSION['userdata']->pid ;
		// init

		$tpl->assign(array( 
			'textarea_2' 			=> '',
			'pengkajian_subjective' => '',
			'pengkajian_objective' 	=> '',
			'pengkajian_assesment' 	=> '',
			'planning' 				=> '',
			'instruksi'				=> '',
			'icd_data_opt'			=> '',
			'icd_selected'			=> '',
		));

		$doctor_id  = $base->dbgetone("select reg.doctor_id from regpatient reg where reg.regpid={$regpid}");
		$is_doctor  = $base->dbGetOne("SELECT p.is_doctor FROM person p where p.pid={$login_id}");
		$disp_btn   = ($is_doctor=='t' or $login_id==1)?"style='';":"style='display:none';";

		if($this->is_orderable($base,$regpid)==false){
			$disp_btn = "style='display:none';";
		}

		if($base->db->debug){
			echo "<pre>";
			print_r($this->P);
			print_r($this->S);
			echo "</pre>";
		}

		# patient icd
		$sql_icd = "SELECT pi.icdid,pi.status,i.kode,i.nama,pi.is_utama,COALESCE(i.kode, '') || ' - ' || COALESCE(i.nama, '') as str  
					  FROM patient_icd  pi
				 LEFT JOIN icd10 i on (pi.icdid=i.icdid) 
				     WHERE regpid=$regpid";
		$icd_data = $base->dbQuery($sql_icd);
		
		if($icd_data->EOF) 
		{
			$data_icd = array();
			while(!$icd_data->EOF)
			{
				$data_icd[$icd_data->fields['column_name']] = '';
				
				$icd_data->moveNext();			
			}
			$icd_data->fields = $data_icd;
		}
		if($base->db->debug){
			echo "<pre>";
			print_r($opt);
			print_r($icd_data->fields);
			echo "</pre>";
		}
		$opt = "";
		while(!$icd_data->EOF){
			$is_tambahan = ($icd_data->fields['is_utama']=='t')?'true':'false';
			$data = $icd_data->fields['icdid'].';'.$icd_data->fields['kode'].';'.$icd_data->fields['status'].';'.$is_tambahan;
			$prefix = ($icd_data->fields['is_utama'] == 't') ? 'Utama' : 'Tambahan';
			$opt .="<option name='select-icd[]' value='".$data."' data-kode='".$icd_data->fields['kode']."' data-is_tambahan='".$is_tambahan."' data-status='".$icd_data->fields['status']."' data-icdid='".$icd_data->fields['icdid']."' ><strong>".$prefix."</strong> : ".$icd_data->fields['str']."</option>";
			$icd_data->moveNext();			
		}
		if($base->db->debug){
			echo "<pre>";
			print_r($opt);
			echo "</pre>";
		}

		# patient igd
		$sql = "SELECT * FROM patient_igd_doctor WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF) 
		{
			$mode = 'insert';
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_doctor'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;
		}
		else
		{
			$mode = 'edit';
		}

		$tpl->assign($rs->fields);

		$sql_gcs = "SELECT * from patient_igd_nurse_pengkajian where regpid =$regpid";
		$rs_gcs = $base->dbQuery($sql_gcs);

		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'REGPID'=>$regpid,
			'DOC_ID'=>$doctor_id,
			'VPID'=>$pid,
			'PID'=>$pid,
			'VMODE'=>$mode,
			'SID'=>MYSID,
			'gcs_e' => $rs_gcs->fields['gcs_e'],
			'gcs_m' => $rs_gcs->fields['gcs_m'],
			'gcs_v' => $rs_gcs->fields['gcs_v'],
			'gds' => $rs_gcs->fields['gds'],
			'spo2' => $rs_gcs->fields['spo2'],
			'CHKALERGI1'=>($rs->fields['is_alergi'] == 't') ? 'selected="selected"' : '',
			'CHKALERGI2'=>($rs->fields['is_alergi'] == 't') ? '' : 'selected="selected"',
			'CHKKASUS1'=>($rs->fields['jenis_kasus'] == '1') ? 'selected="selected"' : '',
			'CHKKASUS2'=>($rs->fields['jenis_kasus'] == '2') ? 'selected="selected"' : '',
			'CHKKASUS3'=>($rs->fields['jenis_kasus'] == '3') ? 'selected="selected"' : '',
			'CHKWAJAH0'=>($rs->fields['skala_wajah'] == '0') ? 'checked="checked"' : '',
			'CHKWAJAH1'=>($rs->fields['skala_wajah'] == '1') ? 'checked="checked"' : '',
			'CHKWAJAH2'=>($rs->fields['skala_wajah'] == '2') ? 'checked="checked"' : '',
			'CHKKAKI0'=>($rs->fields['skala_kaki'] == '0') ? 'checked="checked"' : '',
			'CHKKAKI1'=>($rs->fields['skala_kaki'] == '1') ? 'checked="checked"' : '',
			'CHKKAKI2'=>($rs->fields['skala_kaki'] == '2') ? 'checked="checked"' : '',
			'CHKACT0'=>($rs->fields['skala_aktivitas'] == '0') ? 'checked="checked"' : '',
			'CHKACT1'=>($rs->fields['skala_aktivitas'] == '1') ? 'checked="checked"' : '',
			'CHKACT2'=>($rs->fields['skala_aktivitas'] == '2') ? 'checked="checked"' : '',
			'CHKMENANGIS0'=>($rs->fields['skala_menangis'] == '0') ? 'checked="checked"' : '',
			'CHKMENANGIS1'=>($rs->fields['skala_menangis'] == '1') ? 'checked="checked"' : '',
			'CHKMENANGIS2'=>($rs->fields['skala_menangis'] == '2') ? 'checked="checked"' : '',
			'CHKBERSUARA0'=>($rs->fields['skala_bersuara'] == '0') ? 'checked="checked"' : '',
			'CHKBERSUARA1'=>($rs->fields['skala_bersuara'] == '1') ? 'checked="checked"' : '',
			'CHKBERSUARA2'=>($rs->fields['skala_bersuara'] == '2') ? 'checked="checked"' : '',
			'CHKEKG'=>($rs->fields['is_ekg'] == 't') ? 'checked="checked"' : '',
			'CHKRAD'=>($rs->fields['is_rad'] == 't') ? 'checked="checked"' : '',
			'CHKLAB'=>($rs->fields['is_lab'] == 't') ? 'checked="checked"' : '',
			'CHKDIAGKERJA'=>($rs->fields['is_diag_kerja'] == 't') ? 'checked="checked"' : '',
			'CHKDIAGBANDING'=>($rs->fields['is_diag_banding'] == 't') ? 'checked="checked"' : '',
			'icd_data_opt'=>$opt,
			'textarea_2' 			=> $_SESSION['soap_sess'][$regpid]['textarea_2'],
			'pengkajian_subjective' => $_SESSION['soap_sess'][$regpid]['diagnosa_s'],
			'pengkajian_objective' 	=> $_SESSION['soap_sess'][$regpid]['diagnosa_o'],
			'pengkajian_assesment' 	=> $_SESSION['soap_sess'][$regpid]['diagnosa_a'],
			'planning' 				=> $_SESSION['soap_sess'][$regpid]['diagnosa_p'],
			'VKEY'=>'',
			'FIND' => $base->getLang('Cari'),
			'REMOVE' => $base->getLang('Hapus ICD'),
			'DISP_BTN' => $disp_btn,

			));
				
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_dokter_pengkajian2($base)/*}}}*/
	{
		 //$base->db->debug=true;
		#if($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');

		$patient_icd 	= json_decode($this->P['icd_selected']);
		$create_id 		= $_SESSION['userdata']->pid;
		$soap_data 		= $_SESSION['soap_sess'][$regpid];
		$datenow 		= date('Y-m-d H:i:s', time());
		$doctor_id 		= $base->dbgetone("SELECT reg.doctor_id FROM regpatient reg  where reg.regpid=$regpid ");

		if($base->db->debug){
			echo "<pre>";
			print_r($this->P);
			print_r($soap_data);
			echo "</pre>";
		}
		
		$sql_i[]  = "DELETE FROM patient_icd WHERE regpid=$regpid ";
		foreach ($patient_icd as $k => $v) {
			$icd_pasien = explode(';', $v->$k);

			$icdid 		= $icd_pasien[0];
			$kode 		= $icd_pasien[1];
			$status 	= $icd_pasien[2];
			$is_utama 	= $icd_pasien[3];

			$sql_i[]    = "INSERT INTO patient_icd(regpid,icdid,status,is_utama,create_id) VALUES($regpid,$icdid,'$status','$is_utama',$create_id)"; 	
		}

#		for($x=0; $x<count($patient_icd); $x++)
		#{
			// $icdid 		= $patient_icd[$x]->icdid;
			// $kode 		= $patient_icd[$x]->kode;
			// $status 	= $patient_icd[$x]->status;
			// $is_utama 	= ($patient_icd[$x]->is_tambahan==true)?'f':'t';
			// $sql_i[] 		= "INSERT INTO patient_icd(regpid,icdid,status,is_utama,create_id) VALUES($regpid,$icdid,'$status','$is_utama',$create_id)"; 	
		#}
		if($base->db->debug){
			echo "<pre>";
			print_r($sql);
			echo "</pre>";
		}

		$data = $this->P;
		// $data = $this->Q; // get
		unset($data['edit_form']);
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['modify_time'] = 'now()';
		if($mode == 'insert') $data['create_id'] = $_SESSION['userdata']->pid;

		//$base->db->beginTrans();

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_doctor WHERE 1=2" : "SELECT * FROM patient_igd_doctor WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqli = ($mode == 'insert') ? $base->db->getInsertSQL($rs,$data) : $base->db->getUpdateSQL($rs,$data);
		$ok = $base->dbQuery($sqli);
		foreach($sql_i as $k=>$v)
		{
		   if(!$ok)break;
		   $ok=$base->dbquery($v);
		}

		# SOAP
		$diagnosa = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$soap_data['diagnosa_s']."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$soap_data['diagnosa_o']."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$soap_data['diagnosa_a']."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$soap_data['diagnosa_p'].'</td></tr></table>';

		 if($soap_data['diagnosa_s'] =='' && $soap_data['diagnosa_o'] =='' && $soap_data['diagnosa_a'] =='' && $soap_data['diagnosa_p'] =='')
        {
        	# no action 	
		}else{
			//$base->db->debug = true;
	    	$newodid = $base->dbGetOne("select nextval('ops_diagnosa_odid_seq')");
			$record['odid'] 	  			= $newodid;
			$record['regpid'] 	  			= 	$regpid;	  
			$record['diag_date']   			= 	$datenow;	  
			$record['referrer_diag_date']   = 	$datenow;	  
			$record['doctor_id']   			= 	$doctor_id;
			$record['create_id']   			= 	$_SESSION['userdata']->pid;
			$record['diagnosa'] 			= 	$diagnosa;	  
			$record['subjective'] 			= 	$soap_data['diagnosa_s'];	  
			$record['objective']  			= 	$soap_data['diagnosa_o'];	  
			$record['assesment']  			= 	$soap_data['diagnosa_a'];	  
			$record['planning']   			= 	$soap_data['diagnosa_p'];	  
            $sql_d = "SELECT * FROM ops_diagnosa WHERE odid =-1";
            $rs_d = $base->dbquery($sql_d);
            $newsql = $base->db->getInsertSQL($rs_d,$record);
            $ok = $base->dbquery($newsql);			
        }

		# if debug or error
		if($base->db->debug || !$ok)
		{
			$base->db->rollBackTrans();
			echo"<pre>";
			print_r($data);
			echo"</pre>";
			//die("die");
		}

		//$base->db->commitTrans();

		// return $this->sub_dokter_pengkajian($base);
		if($ok){
		  die("<script>window.location.replace('?mod=igd_pengkajian&cmd=dokter_pengkajian2&pid=".$pid."&regpid=".$regpid."&page=soap');</script>");
		}
	}/*}}}*/

	function sub_perawat_pengkajian2($base)/*{{{*/
	{
		// $base->db->debug=true;
		$tpl = $base->_get_tpl('igd_perawat_pengkajian.html');
		$tpl->defineDynamicBlock(array('infus','obat','alat'));
		$regpid 	= $this->get_var('regpid');
		$login_id 	= $_SESSION['userdata']->pid ;

		$is_nurse  = $base->dbGetOne("SELECT p.is_nurse FROM person p where p.pid={$login_id}");
		$disp_btn   = ($is_nurse=='t' or $login_id==1)?"style='';":"style='display:none';";

		if($this->is_orderable($base,$regpid)==false){
			$disp_btn = "style='display:none';";
		}

		$sql = "SELECT TO_CHAR(patient_in,'DD-MM-YYYY') as patient_in,TO_CHAR(patient_in,'HH24:MI') as patient_jam,* FROM patient_igd_nurse WHERE regpid=$regpid";
		$rs=$base->dbQuery($sql);

		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);

		$cb_nurse = '<select name="nurse_id[]"><option></option>';
		while(!$rs_nurse->EOF)
		{
			$cb_nurse.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';
			$rs_nurse->moveNext();
		}
		$cb_nurse.="</select>";
		$tpl->assign(array('nurse_subjective'=>'','nurse_objective'=>'','nurse_assesment'=>'','nurse_planning'=>'','instruksi'=>''));

		if($rs->EOF)
		{
			$mode = 'insert';
			$tpl->assign(array('infus'=>'','obat'=>'','alat'=>''));
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_nurse' UNION ALL SELECT 'patient_jam' ";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				if($rs2->fields['column_name'] == 'patient_jam') $data[$rs2->fields['column_name']] = '00:00';
				else if($rs2->fields['column_name'] == 'patient_in') $data[$rs2->fields['column_name']] = date('d-m-Y');
				else $data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();				
			}
			$rs->fields = $data;
		}
		else
		{
			$mode = 'update';

			$sql_infus = "SELECT a.piiid,TO_CHAR(a.do_date,'DD-MM-YYYY') as do_date,to_char(a.do_date,'HH24:MI') as do_time,a.jenis_cairan,a.jumlah_tetesan,a.nurse_id FROM patient_igd_infus a WHERE a.regpid=".$rs->fields['regpid']." AND a.pinid=".$rs->fields['pinid'];
			$rs_infus = $base->dbQuery($sql_infus);


			if($rs_infus->EOF) $tpl->assign('infus','');
			$no = 0;
			while(!$rs_infus->EOF)
			{

				$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nurse1 = $base->dbQuery($sql_nurse);

				$script = "<script>$('#upil_".$no."').timepicker();</script>";

				$tpl->assignDynamic('infus',array(
					'VPIIID'=>$rs_infus->fields['piiid'],
					'VDO_DATE'=>$rs_infus->fields['do_date'],
					'VDO_TIME'=>$rs_infus->fields['do_time'],
					'VJENIS_CAIRAN'=>$rs_infus->fields['jenis_cairan'],
					'VJUMLAH_TETESAN'=>$rs_infus->fields['jumlah_tetesan'],
					'VCB_NURSE1'=>$rs_nurse1->getmenu2('nurse_id[]',$rs_infus->fields['nurse_id'],true,false,0,' id="nurse_id_'.$no.'" class="textbox" '),
					'VSCRIPT1'=>$script,
					'VNO1'=>$no++,
					));
				$tpl->parseConcatDynamic('infus');
				$rs_infus->moveNext();
			}

			$sql_obat = "SELECT a.pidgid,TO_CHAR(a.drugs_date,'DD-MM-YYYY') as drugs_date,TO_CHAR(a.drugs_date,'HH24:MI') as drugs_time,a.kode_brg,a.dosis,a.signa,a.sisa,a.checked_by,a.using_by FROM patient_igd_drugs a WHERE a.regpid=".$rs->fields['regpid']." AND a.pinid=".$rs->fields['pinid'];
			$rs_obat = $base->dbQuery($sql_obat);

			if($rs_obat->EOF) $tpl->assign('obat','');

			$no = 0;
			while(!$rs_obat->EOF)
			{
				$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nurse1 = $base->dbQuery($sql_nurse);
				$rs_nurse2 = $base->dbQuery($sql_nurse);

				$script = "<script>$('#obt_upil_".$no."').timepicker();</script>";

				$tpl->assignDynamic('obat',array(
					'VPIDGID'=>$rs_obat->fields['pidgid'],
					'VDRUGS_DATE'=>$rs_obat->fields['drugs_date'],
					'VDRUGS_TIME'=>$rs_obat->fields['drugs_time'],
					'VKODE_BRG'=>$rs_obat->fields['kode_brg'],
					'VDOSIS'=>$rs_obat->fields['dosis'],
					'VSIGNA'=>$rs_obat->fields['signa'],
					'VSISA'=>$rs_obat->fields['sisa'],
					'VCB_NURSE1'=>$rs_nurse1->getmenu2('checked_by[]',$rs_obat->fields['checked_by'],true,false,0,' id="checked_by_'.$no.'" class="textbox" '),
					'VCB_NURSE2'=>$rs_nurse2->getmenu2('using_by[]',$rs_obat->fields['using_by'],true,false,0,' id="using_by_'.$no.'" class="textbox" '),
					'VSCRIPT2'=>$script,
					'VNO1'=>$no++,
					));
				$tpl->parseConcatDynamic('obat');
				$rs_obat->moveNext();
			}

			$sql_alat = "SELECT a.pipid,TO_CHAR(a.tgl_alat,'DD-MM-YYYY') as tgl_alat,TO_CHAR(a.tgl_alat,'HH24:MI') as time_alat,a.tdk,a.sample,a.kirim_sample,a.note FROM patient_igd_penunjang a WHERE a.regpid=".$rs->fields['regpid']." AND a.pinid=".$rs->fields['pinid'];
			$rs_alat = $base->dbQuery($sql_alat);

			if($rs_alat->EOF) $tpl->assign('alat','');

			$no = 0;
			while(!$rs_alat->EOF)
			{
				$script = "<script>$('#alat_upil_".$no."').timepicker();</script>";

				$tpl->assignDynamic('alat',array(
					'VPIPID'=>$rs_alat->fields['pipid'],
					'VTGL_ALAT'=>$rs_alat->fields['tgl_alat'],
					'VTIME_ALAT'=>$rs_alat->fields['time_alat'],
					'VTDK'=>$rs_alat->fields['tdk'],
					'VSAMPLE'=>$rs_alat->fields['sample'],
					'VKIRIM_SAMPLE'=>$rs_alat->fields['kirim_sample'],
					'VNOTE'=>$rs_alat->fields['note'],
					'VSCRIPT'=>$script,
					'VNO'=>$no++,
					));
				$tpl->parseConcatDynamic('alat');
				$rs_alat->moveNext();
			}
		}

		// $cb_nurse = '<select style="width: 100%;" name="nurse_id[]"><option>Pilih Perawat</option><option value="-100">Nr. Wiwin Winawati</option><option value="-101">Nr. Siti Aisah Jamil</option></select>';

		$tpl->assign($rs->fields);

		$tpl->assign(array(
			'VCB_NURSE'=>$cb_nurse,
			'VNOW'=>date('d-m-Y'),
			'VREGPID'=>$regpid,	
			'VPID'=>$this->get_var('pid'),			
			'SID'=>MYSID,
			'VMODE'=>$mode,
			'VPINID'=>$rs->fields['pinid'],
			'VCHK_DIANTAR1'=>($rs->fields['diantar']=='1') ? 'selected="selected"':'',
			'VCHK_DIANTAR2'=>($rs->fields['diantar']=='2') ? 'selected="selected"':'',
			'VCHK_DIANTAR3'=>($rs->fields['diantar']=='3') ? 'selected="selected"':'',
			'VCHK_DIANTAR4'=>($rs->fields['diantar']=='4') ? 'selected="selected"':'',
			'VCHK_KAJI1'=>($rs->fields['pengkajian']=='1') ? 'selected="selected"':'',
			'VCHK_KAJI2'=>($rs->fields['pengkajian']=='2') ? 'selected="selected"':'',
			'CHK_MASUK1'=>($rs->fields['cara_masuk']=='1') ? 'selected="selected"':'',
			'CHK_MASUK2'=>($rs->fields['cara_masuk']=='2') ? 'selected="selected"':'',
			'CHK_MASUK_NOTE1'=>($rs->fields['cara_masuk_note']=='1') ? 'selected="selected"':'',
			'CHK_MASUK_NOTE2'=>($rs->fields['cara_masuk_note']=='2') ? 'selected="selected"':'',
			'CHK_ASAL1'=>($rs->fields['asal_masuk']=='1') ? 'selected="selected"':'',
			'CHK_ASAL2'=>($rs->fields['asal_masuk']=='2') ? 'selected="selected"':'',
			'CHKKAJIFUNGSI1'=>($rs->fields['pengkajian_fungsi']=='1') ? 'selected="selected"':'',
			'CHKKAJIFUNGSI2'=>($rs->fields['pengkajian_fungsi']=='2') ? 'selected="selected"':'',
			'CHKKAJIFUNGSI3'=>($rs->fields['pengkajian_fungsi']=='3') ? 'selected="selected"':'',
			'IS_HAS_FALLENT'=>($rs->fields['is_has_fallen']=='t') ? 'selected="selected"':'',
			'IS_HAS_FALLENF'=>($rs->fields['is_has_fallen']=='f') ? 'selected="selected"':'',
			'CHKAIDST'=>($rs->fields['is_using_aids']=='t') ? 'selected="selected"':'',
			'CHKAIDSF'=>($rs->fields['is_using_aids']=='f') ? 'selected="selected"':'',
			'CHKJALANT'=>($rs->fields['is_difficulty_walking']=='t') ? 'selected="selected"':'',
			'CHKJALANF'=>($rs->fields['is_difficulty_walking']=='f') ? 'selected="selected"':'',
			'CHKSAFETY'=>($rs->fields['is_using_safety']=='t') ? 'checked="checked"':'',
			'CHKEDUKASI'=>($rs->fields['is_edukasi']=='t') ? 'checked="checked"':'',
			'CHKBANGLE'=>($rs->fields['is_using_bangle']=='t') ? 'checked="checked"':'',
			'CHKKURSIRODAT'=>($rs->fields['is_using_wheel_chair']=='t') ? 'selected="selected"':'',
			'CHKKURSIRODAF'=>($rs->fields['is_using_wheel_chair']=='f') ? 'selected="selected"':'',
			'CHKURIT'=>($rs->fields['is_uri']=='t') ? 'selected="selected"':'',
			'CHKURIF'=>($rs->fields['is_uri']=='f') ? 'selected="selected"':'',
			'CHKDEBUKITUST'=>($rs->fields['is_dekubitus']=='t') ? 'selected="selected"':'',
			'CHKDEBUKITUSF'=>($rs->fields['is_dekubitus']=='f') ? 'selected="selected"':'',
			'CHKOLDT'=>($rs->fields['is_old']=='t') ? 'selected="selected"':'',
			'CHKOLDF'=>($rs->fields['is_old']=='f') ? 'selected="selected"':'',
			'CHKEKSTRIMT'=>($rs->fields['is_ekstremitas']=='t') ? 'selected="selected"':'',
			'CHKEKSTRIMF'=>($rs->fields['is_ekstremitas']=='f') ? 'selected="selected"':'',
			'CHKHAMILF'=>($rs->fields['is_pregnant']=='f') ? 'checked="checked"':'',
			'CHKHAMILT'=>($rs->fields['is_pregnant']=='t') ? 'checked="checked"':'',
			'CHKNAFAS'=>($rs->fields['is_jalan_nafas']=='t') ? 'checked="checked"':'',
			'CHKSUHU'=>($rs->fields['is_suhu_tubuh']=='t') ? 'checked="checked"':'',
			'CHKMOBILITAS'=>($rs->fields['is_mobilitas_fisik']=='t') ? 'checked="checked"':'',
			'CHKSEREBRAL'=>($rs->fields['is_serebral']=='t') ? 'checked="checked"':'',
			'CHKKULIT'=>($rs->fields['is_integritas_kulit']=='t') ? 'checked="checked"':'',
			'CHKINJURI'=>($rs->fields['is_resiko_injuri']=='t') ? 'checked="checked"':'',
			'CHKCARDIAC'=>($rs->fields['is_cardiac_output']=='t') ? 'checked="checked"':'',
			'CHKNYERI'=>($rs->fields['is_nyeri']=='t') ? 'checked="checked"':'',
			'CHKOTHER'=>($rs->fields['is_other']=='t') ? 'checked="checked"':'',
			'CHKELEKTROLIT'=>($rs->fields['is_elektrolit']=='t') ? 'checked="checked"':'',
			'CHKNUTRISI'=>($rs->fields['is_gangguan_nutrisi']=='t') ? 'checked="checked"':'',
			'nurse_subjective'=>'',
			'nurse_objective'=>'',
			'nurse_assesment'=>'',
			'nurse_planning'=>'',
			'DISP_BTN'=>$disp_btn,
			'patient_jam'=>date('H:m',time()),

			// New Update 24 Agustus 2016
			'air_way'			=> $rs->fields['air_way'],
			'air_way1'			=> $rs->fields['air_way'] == 1 ? 'text-decoration: line-through' : '',
			'air_way2'			=> $rs->fields['air_way'] == 2 ? 'text-decoration: line-through' : '',
			'breathing_a'		=> $rs->fields['breathing_a'],
			'breathing_a1'		=> $rs->fields['breathing_a'] == 1 ? 'text-decoration: line-through' : '',
			'breathing_a2'		=> $rs->fields['breathing_a'] == 2 ? 'text-decoration: line-through' : '',
			'breathing_b'		=> $rs->fields['breathing_b'],
			'breathing_b1'		=> $rs->fields['breathing_b'] == 1 ? 'text-decoration: line-through' : '',
			'breathing_b2'		=> $rs->fields['breathing_b'] == 2 ? 'text-decoration: line-through' : '',
			'circulation_a'		=> $rs->fields['circulation_a'],
			'circulation_a1'	=> $rs->fields['circulation_a'] == 1 ? 'text-decoration: line-through' : '',
			'circulation_a2'	=> $rs->fields['circulation_a'] == 2 ? 'text-decoration: line-through' : '',
			'circulation_b'		=> $rs->fields['circulation_b'],
			'circulation_b1'	=> $rs->fields['circulation_b'] == 1 ? 'text-decoration: line-through' : '',
			'circulation_b2'	=> $rs->fields['circulation_b'] == 2 ? 'text-decoration: line-through' : '',
			));
		

				
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_perawat_pengkajian2($base)/*}}}*/
	{
		# $base->db->debug=true;

		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG
		$regpid = $this->get_var('regpid');
		$mode = $this->get_var('mode');

		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;

		if($mode == 'insert') 
		{
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		}

		$data['patient_in'] = date('d-m-Y',strtotime($this->get_var('patient_in')))." ".$this->get_var('patient_jam');
		$data['diantar'] 				= $this->get_var('diantar');
		$data['diantar_note'] 			= $this->get_var('diantar_note');
		$data['pengkajian'] 			= $this->get_var('pengkajian');
		$data['hubungan'] 				= $this->get_var('hubungan');
		$data['nama_pengantar'] 		= $this->get_var('nama_pengantar');
		$data['no_identitas_pengantar'] = $this->get_var('no_identitas_pengantar');
		$data['alamat_pengantar'] 		= $this->get_var('alamat_pengantar');
		$data['cara_masuk'] 			= $this->get_var('cara_masuk');
		$data['cara_masuk_note'] 		= $this->get_var('cara_masuk_note');
		$data['asal_masuk'] 			= $this->get_var('asal_masuk');
		$data['asal_masuk_note'] 		= $this->get_var('asal_masuk_note');
		$data['riwayat_penyakit'] 		= $this->get_var('riwayat_penyakit');
		$data['riwayat_pengobatan'] 	= $this->get_var('riwayat_pengobatan');
		$data['tinggi_badan'] 			= $this->get_var('tinggi_badan');
		$data['berat_badan'] 			= $this->get_var('berat_badan');
		$data['nyeri_note'] 			= $this->get_var('nyeri_note');
		$data['pengkajian_fungsi'] 		= $this->get_var('pengkajian_fungsi');
		$data['is_has_fallen'] 			= $this->get_var('is_has_fallen');
		$data['is_using_aids'] 			= $this->get_var('is_using_aids');
		$data['is_difficulty_walking']  = $this->get_var('is_difficulty_walking');
		$data['is_using_safety'] 		= $this->get_var('is_using_safety','f');
		$data['is_edukasi'] 			= $this->get_var('is_edukasi','f');
		$data['is_using_bangle'] 		= $this->get_var('is_using_bangle','f');
		$data['is_using_wheel_chair'] 	= $this->get_var('is_using_wheel_chair');
		$data['is_uri'] = $this->get_var('is_uri');
		$data['is_dekubitus'] = $this->get_var('is_dekubitus');
		$data['is_old'] = $this->get_var('is_old');
		$data['is_ekstremitas'] = $this->get_var('is_ekstremitas');
		$data['is_pregnant'] = $this->get_var('is_pregnant');
		$data['gravida'] = $this->get_var('gravida');
		$data['para'] = $this->get_var('para');
		$data['abortus'] = $this->get_var('abortus');
		$data['hpht'] = $this->get_var('hpht');
		$data['is_jalan_nafas'] = $this->get_var('is_jalan_nafas','f');
		$data['is_suhu_tubuh'] = $this->get_var('is_suhu_tubuh','f');
		$data['is_mobilitas_fisik'] = $this->get_var('is_mobilitas_fisik','f');
		$data['is_serebral'] = $this->get_var('is_serebral','f');
		$data['is_integritas_kulit'] = $this->get_var('is_integritas_kulit','f');
		$data['is_resiko_injuri'] = $this->get_var('is_resiko_injuri','f');
		$data['is_cardiac_output'] = $this->get_var('is_cardiac_output','f');
		$data['is_nyeri'] = $this->get_var('is_nyeri','f');
		$data['is_other'] = $this->get_var('is_other','f');
		$data['is_elektrolit'] = $this->get_var('is_elektrolit','f');
		$data['is_gangguan_nutrisi'] = $this->get_var('is_gangguan_nutrisi','f');
		$data['keperawatan_note'] = $this->get_var('keperawatan_note');
		$data['nurse_subjective'] = $this->get_var('subjective');
		$data['nurse_objective'] = $this->get_var('objective');
		$data['nurse_assesment'] = $this->get_var('assesment');
		$data['nurse_planning'] = $this->get_var('planning');
		$data['instruksi'] 		= $this->get_var('instruksi');

		// New Update 24 Agustus 2016
		$data['air_way'] = $this->get_var('air_way') ? $this->get_var('air_way') : NULL;
		$data['breathing_a'] = $this->get_var('breathing_a') ? $this->get_var('breathing_a') : NULL;
		$data['breathing_b'] = $this->get_var('breathing_b') ? $this->get_var('breathing_b') : NULL;
		$data['circulation_a'] = $this->get_var('circulation_a') ? $this->get_var('circulation_a') : NULL;
		$data['circulation_b'] = $this->get_var('circulation_b') ? $this->get_var('circulation_b') : NULL;

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_nurse WHERE 1=2" : "SELECT * FROM patient_igd_nurse WHERE regpid=$regpid";
		$rs=$base->dbQuery($sql);
		$sqlu = ($mode == 'insert') ? $base->db->getInsertSQL($rs,$data) : $base->db->getUpdateSQL($rs,$data);
		$ok = $base->dbQuery($sqlu);

		# begin 
		# diagnosa perawat
		// $pid = @intval($this->get_var('pid'));
		// $regpid = @intval($this->get_var('regpid'));
		// $tanggal = $this->get_var('tanggal');
		// $tanggal = explode('-', $tanggal);
		// $tanggal = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0];
		// $jam = $this->get_var('jam').':00';
		// $datenow = $tanggal.' '.$jam;
		$datenow 		= date('Y-m-d H:i:s', time());
		$diagnosa = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$this->get_var('subjective')."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$this->get_var('objective')."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$this->get_var('assesment')."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$this->get_var('planning').'</td></tr></table>';
		
		$rec['odid'] 			= $base->dbGetOne("select nextval('ops_diagnosa_odid_seq')");
		$rec['regpid'] 			= $regpid;
		$rec['diag_date'] 		= $rec['referrer_diag_date'] = $datenow;
		$rec['modify_id'] 		= $rec['create_id'] = $_SESSION['userdata']->pid;
        $rec['status_resep'] 	= 'f';
		$rec['doctor_id'] 		= $this->get_var('pid_nurse', $_SESSION['userdata']->pid);
		$rec['is_perawat'] 		= 't';
		$rec['create_id']   			= 	$_SESSION['userdata']->pid;
        // $rec['tindakan'] 		= $this->P['tindakan'];//add icep 300413
		// $rec['shift'] 			= $this->P['kd_shift']; //tambahan untuk ID Shift (Antio)
		$rec['diagnosa'] 		= $diagnosa;
		$rec['subjective'] 		= $this->get_var('subjective');
		$rec['objective'] 		= $this->get_var('objective');
		$rec['assesment'] 		= $this->get_var('assesment');
		$rec['planning'] 		= $this->get_var('planning');
		
		$sql_d 	= "select * from ops_diagnosa where 1=2";
		$rs_d 	= $base->dbQuery($sql_d);
		$diag 	= $base->db->getInsertSql($rs_d, $rec);
		$ok 	= $base->dbQuery($diag);

		$add_infus = $this->get_var('add_infus',array());
		if(count($add_infus))
		{
			$x = 0;
			$do_date = $this->get_var('do_date',array());
			$do_time = $this->get_var('do_time',array());
			$jenis_cairan = $this->get_var('jenis_cairan',array());
			$jml_tetesan = $this->get_var('jml_tetesan',array());
			$nurse_id = $this->get_var('nurse_id',array());

			foreach($add_infus as $row => $val)
			{
				$infus['regpid'] = $regpid;
				$infus['pinid'] = ($mode == 'insert') ? $base->dbGetOne("SELECT currval('patient_igd_nurse_pinid_seq')") : $this->get_var('pinid');
				$infus['do_date'] = $do_date[$x]." ".$do_time[$x];
				$infus['jenis_cairan'] = $jenis_cairan[$x];
				$infus['jumlah_tetesan'] = $jml_tetesan[$x];
				$infus['nurse_id'] = $nurse_id[$x];
				if($val == 'add')
				{
					$infus['create_id'] = $_SESSION['userdata']->pid;	
					$infus['create_time'] = 'now()';
				}

				$infus['modify_id'] = $_SESSION['userdata']->pid;
				$infus['modify_time'] = 'now()';

				$sql = ($val == 'add') ? "SELECT * FROM patient_igd_infus WHERE 1=2" : "SELECT * FROM patient_igd_infus WHERE piiid=$val";
				$rs = $base->dbQuery($sql);
				$sqli = ($val == 'add') ? $base->db->getInsertSQL($rs,$infus) : $base->db->getUpdateSQL($rs,$infus);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
			
		}

		$add_obat = $this->get_var('add_obat',array());
		if(count($add_obat))
		{
			$x = 0;
			$drugs_date = $this->get_var('drugs_date',array());
			$drugs_time = $this->get_var('drugs_time',array());
			$kode_brg = $this->get_var('kode_brg',array());
			$dosis = $this->get_var('dosis',array());
			$signa = $this->get_var('signa',array());
			$sisa = $this->get_var('sisa',array());
			$checked_by = $this->get_var('checked_by',array());
			$using_by = $this->get_var('using_by',array());

			foreach($add_obat as $row => $val)
			{
				$obat['regpid'] = $regpid;
				$obat['pinid'] = ($mode == 'insert') ? $base->dbGetOne("SELECT currval('patient_igd_nurse_pinid_seq')") : $this->get_var('pinid');
				$obat['drugs_date'] = $drugs_date[$x]." ".$drugs_time[$x];
				$obat['kode_brg'] = $kode_brg[$x];
				$obat['dosis'] = $dosis[$x];
				$obat['signa'] = $signa[$x];
				$obat['sisa'] = $sisa[$x];
				$obat['checked_by'] = $checked_by[$x];
				$obat['using_by'] = $using_by[$x];

				$sql = ($val == 'add') ? "SELECT * FROM patient_igd_drugs WHERE 1=2" : "SELECT * FROM patient_igd_drugs WHERE pidgid=$val";
				$rs = $base->dbQuery($sql);
				$sqli = ($val == 'add') ? $base->db->getInsertSQL($rs,$obat) : $base->db->getUpdateSQL($rs,$obat);
				$ox = $base->dbQuery($sqli);

				$x++;
			}
		}

		$add_alat = $this->get_var('add_alat',array());
		if(count($add_alat))
		{
			$x = 0;
			$tgl_alat = $this->get_var('tgl_alat',array());
			$time_alat = $this->get_var('time_alat',array());
			$tdk = $this->get_var('tdk',array());
			$sample = $this->get_var('sample',array());
			$kirim_sample = $this->get_var('kirim_sample',array());
			$note = $this->get_var('note',array());

			foreach($add_alat as $row => $val)
			{
				$alat['regpid'] = $regpid;
				$alat['pinid'] = ($mode == 'insert') ? $base->dbGetOne("SELECT currval('patient_igd_nurse_pinid_seq')") : $this->get_var('pinid');
				$alat['tgl_alat'] = $tgl_alat[$x]." ".$time_alat[$x];
				$alat['tdk'] = $tdk[$x];
				$alat['sample'] = $sample[$x];
				$alat['kirim_sample'] = $kirim_sample[$x];
				$alat['note'] = $note[$x];

				$sql = ($val == 'add') ? "SELECT * FROM patient_igd_penunjang WHERE 1=2" : "SELECT * FROM patient_igd_penunjang WHERE pipid=$val";
				$rs = $base->dbQuery($sql);
				$sqli = ($val == 'add') ? $base->db->getInsertSQL($rs,$alat) : $base->db->getUpdateSQL($rs,$alat);
				$ox = $base->dbQuery($sqli);

				$x++;
			}
		}

		if($base->db->debug || !$ok)
		{
			echo"<pre>";
			print_r($data);
			echo"</pre>";
			$base->db->rollBackTrans();
			die("aaaa");
		}

		$base->db->commitTrans();

		// return $this->sub_perawat_pengkajian($base);
		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=perawat_pengkajian2&pid=".$this->get_var('pid')."&regpid=".$regpid."&mode=soap');</script>");
	}/*}}}*/

	function sub_catatan_terintegrasi_pengkajian($base)/*{{{*/
	{
		#$base->db->debug=true;
		
		$tpl = $base->_get_tpl('igd_catatan_terintegrasi_pengkajian.html');
		$tpl->defineDynamicBlock('soap');
		$tpl->defineDynamicBlock('list_icd');
		$d 		= new dateparse;
		$regpid = $this->get_var('regpid');
		$pid 	= $this->get_var('pid',$base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=".$regpid));
		$date = date('Y-M-d',time());
		$time = date('H:i',time());

		if($base->db->debug){
			echo "<pre>";
			print_r($pid);
			echo "</pre>";
		}

		


		$tpl->assign(array(
			'Catatan Terintegrasi'=>$base->getLang('Catatan Terintegrasi'),
			'vregpid' => $regpid,
			'vpid' => $pid,
			'vsoap_entry'=>$base->getLang('Dokter'),
			'vdate'=>$date,
			'vjam'=>$time,
			'vsubjective'=>'-',
			'vobjective'=>'-',
			'vassesment'=>'-',
			'vplanning'=>'-',
			'vinstruksi'=>'-',
			));

		$doctor_name = $base->dbgetone("SELECT p.name_real FROM regpatient reg left join person p on (reg.doctor_id=p.pid) where reg.regpid=$regpid ");
		// $sql = "SELECT a.*,to_char(a.tanggal,'DD-MM-YYYY') as tgl,to_char(a.tanggal,'HH24:MI') as jam FROM patient_igd_catatan a WHERE a.regpid=$regpid";
		$sql = "SELECT dia.regpid,dia.subjective,dia.objective,dia.assesment,dia.planning,dia.is_perawat
					  ,CASE WHEN (dia.is_perawat is false )THEN (select p.name_real from person p where p.pid=dia.create_id)  ELSE '' END as  doctor_name
					  ,CASE WHEN (dia.is_perawat is true )THEN (select p.name_real from person p where p.pid=dia.create_id)  ELSE '' END as  nurse_name
					  ,dia.doctor_id,dia.create_id,dia.create_time,false AS soap_perawat, dia.odid AS id
					  ,to_char(dia.create_time,'DD-MM-YYYY') as tgl,to_char(dia.create_time,'HH24:MI') as jam
					  ,CASE WHEN (dia.is_perawat is true )THEN (select pin.instruksi from patient_igd_nurse pin where pin.regpid=dia.regpid LIMIT 1) ELSE (select pid.instruksi from patient_igd_doctor pid where pid.regpid=dia.regpid LIMIT 1) END as instruksi
				 FROM ops_diagnosa dia 
				WHERE dia.regpid=$regpid";
$display_hapus = 'none;';

		$rs = $base->dbQuery($sql);

		if($rs->EOF){

			$tpl->assign(array(
				'soap'=> '',
			));

		}else{
			while(!$rs->EOF){
				if($_SESSION['userdata']->is_admin=='t' || $_SESSION['userdata']->pid=='1'){
					$display_hapus = '';
				}else{
					$display_hapus = 'none;';
				}



				$tpl->assignDynamic('soap',array(
					'VTANGGAL'=>$rs->fields['create_time'],
					'vsubjective'=>nl2br($rs->fields['subjective']),
					'vobjective'=>nl2br($rs->fields['objective']),
					'vassesment'=>nl2br($rs->fields['assesment']),
					'vplanning'=>nl2br($rs->fields['planning']),
					'vdate'=>$d->dbtstamp2stringina($rs->fields['tgl']),
					'vjam'=>$rs->fields['jam'],
					'vsoap_entry' =>($rs->fields['is_perawat']=='t')?$rs->fields['nurse_name']:$rs->fields['doctor_name'],
					'vinstruksi'=>nl2br($rs->fields['instruksi']),
					'VID' 			=> $rs->fields['id'],
					'VSOAP_PERAWAT' => $rs->fields['soap_perawat'],
					'VDISP_HAPUS'	=> $display_hapus,	
				));

			
				$tpl->parseConcatDynamic('soap');
				$rs->moveNext();
			}
		}

		

		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_print_igd_catatan($base)/*{{{*/
	{
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true; 
		$tpl = $base->_get_tpl('print_catatan_terintegrasi_pengkajian.html');

		$tpl->defineDynamicBlock('soap');
		$tpl->defineDynamicBlock('list_icd');
		$d 		= new dateparse;
		$regpid = $this->get_var('regpid');
		$pid 	= $this->get_var('pid');
		$date = date('Y-M-d',time());
		$time = date('H:i',time());

		if($base->db->debug){
			echo "<pre>";
			print_r($pid);
			echo "</pre>";
		}

		


		$tpl->assign(array(
			'Catatan Terintegrasi'=>$base->getLang('Catatan Terintegrasi'),
			'vregpid' => $regpid,
			'vpid' => $pid,
			'vsoap_entry'=>$base->getLang('Dokter'),
			'vdate'=>$date,
			'vjam'=>$time,
			'vsubjective'=>'-',
			'vobjective'=>'-',
			'vassesment'=>'-',
			'vplanning'=>'-',
			'vinstruksi'=>'-',
			'SID'		=> MYSID
			));

		$sql_pasien = "SELECT p.name_real as pasien_name , reg.current_dept_nr , a.name_formal, p.pid
						FROM regpatient reg 
					left join person p on (reg.pid=p.pid)
					left join department a on (reg.current_dept_nr=a.did) 
					where reg.regpid=$regpid";
		$pasien = $base->dbQuery($sql_pasien);
		if(!$pasien->EOF){
			$tpl->assign(
			array(
				'FULLNAME'=>$pasien->fields['pasien_name'],
				'UNIT'=>$pasien->fields['name_formal'],
				'RM'=>$this->get_medical_record_id($pasien->fields['pid']),
				)
			);
		}
		

		$doctor_name = $base->dbgetone("SELECT p.name_real FROM regpatient reg left join person p on (reg.doctor_id=p.pid) where reg.regpid=$regpid ");
		// $sql = "SELECT a.*,to_char(a.tanggal,'DD-MM-YYYY') as tgl,to_char(a.tanggal,'HH24:MI') as jam FROM patient_igd_catatan a WHERE a.regpid=$regpid";
		/*
		$sql = "SELECT dia.regpid,dia.subjective,dia.objective,dia.assesment,dia.planning,dia.is_perawat
					  ,CASE WHEN (dia.is_perawat is false )THEN (select p.name_real from person p where p.pid=dia.create_id)  ELSE '' END as  doctor_name
					  ,CASE WHEN (dia.is_perawat is true )THEN (select p.name_real from person p where p.pid=dia.create_id)  ELSE '' END as  nurse_name
					  ,dia.doctor_id,dia.create_id,dia.create_time
					  ,to_char(dia.create_time,'DD-MM-YYYY') as tgl,to_char(dia.create_time,'HH24:MI') as jam
					  ,CASE WHEN (dia.is_perawat is true )THEN (select pin.instruksi from patient_igd_nurse pin where pin.regpid=dia.regpid) ELSE (select pid.instruksi from patient_igd_doctor pid where pid.regpid=dia.regpid) END as instruksi
				 FROM ops_diagnosa dia 
				WHERE dia.regpid=$regpid";
		*/

		if($lihat==''){

			$addsql = ' AND soap_rajal.regpid='.$regpid.'';

		}else{

			$addsql = ' AND soap_rajal.pid='.$pid.'';

		}			

		$sql = "SELECT * FROM (SELECT dia.regpid,dia.subjective,dia.objective,dia.assesment,dia.planning,dia.is_perawat
					  ,CASE WHEN (dia.is_perawat is false )THEN (select p.name_real from person p where p.pid=dia.doctor_id)  ELSE '' END as  doctor_name
					  ,CASE WHEN (dia.is_perawat is true )THEN (select p.name_real from person p where p.pid=dia.doctor_id)  ELSE '' END as  nurse_name
					  ,dia.doctor_id,dia.create_id,dia.create_time
					  ,to_char(dia.create_time,'DD-MM-YYYY') as tgl,to_char(dia.create_time,'HH24:MI') as jam
					  ,CASE WHEN (dia.is_perawat is true )THEN (select pin.instruksi from patient_igd_nurse pin where pin.regpid=dia.regpid) ELSE (select pid.instruksi from patient_igd_doctor pid where pid.regpid=dia.regpid) END as instruksi
                      ,CASE WHEN (dia.is_perawat is true )THEN true ELSE false END AS soap_perawat, regis.pid --edited by sandi
				 FROM ops_diagnosa dia JOIN regpatient regis ON (dia.regpid = regis.regpid)
				--WHERE dia.regpid=$regpid  

				UNION ALL

				SELECT dia_perawat.regpid,dia_perawat.subjective,dia_perawat.objective,dia_perawat.assesment,dia_perawat.planning,dia_perawat.is_perawat
									  ,CASE WHEN (dia_perawat.is_perawat is false )THEN (select p.name_real from person p where p.pid=dia_perawat.doctor_id)  ELSE '' END as  doctor_name
									  ,(select p.name_real from person p where p.pid=dia_perawat.create_id)  as  nurse_name
									  ,dia_perawat.doctor_id,dia_perawat.create_id,dia_perawat.create_time
									  ,to_char(dia_perawat.create_time,'DD-MM-YYYY') as tgl,to_char(dia_perawat.create_time,'HH24:MI') as jam
									  ,CASE WHEN (dia_perawat.is_perawat is true )THEN (select pin.instruksi from patient_igd_nurse pin where pin.regpid=dia_perawat.regpid) ELSE (select pid.instruksi from patient_igd_doctor pid where pid.regpid=dia_perawat.regpid) END as instruksi
								 	  ,true AS soap_perawat, regis_perawat.pid	
				                 FROM ops_diagnosa_perawat dia_perawat JOIN regpatient regis_perawat ON (dia_perawat.regpid = regis_perawat.regpid)
				                 
				--WHERE dia_perawat.regpid=$regpid

				ORDER BY create_time) AS soap_rajal WHERE 1=1 ".$addsql."";		
				
		$rs = $base->dbQuery($sql);

		if($rs->EOF){
			$tpl->assign('soap','');
		}else{
			while(!$rs->EOF){
				$tpl->assignDynamic('soap',array(
					'VTANGGAL'=>$rs->fields['create_time'],
					'vsubjective' 	=> nl2br($rs->fields['subjective']),
					'vobjective'	=> nl2br($rs->fields['objective']),
					'vassesment' 	=> nl2br($rs->fields['assesment']),
					'vplanning'		=> nl2br($rs->fields['planning']),
					'vdate'			=> $d->dbtstamp2stringina($rs->fields['tgl']),
					'vjam' 			=> $rs->fields['jam'],
					'vsoap_entry' 	=> ($rs->fields['soap_perawat']=='t')?$rs->fields['nurse_name']:$rs->fields['doctor_name'],
					'VWARNA' 	=> ($rs->fields['soap_perawat']=='t')?'#FFCEFF':'',
					'VLEGEND' 	=> ($rs->fields['soap_perawat']=='t')?'Perawat':'Dokter',
					'vinstruksi'	=> $rs->fields['instruksi'],
					));

			
				$tpl->parseConcatDynamic('soap');
				$rs->moveNext();
			}
		}

		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_ajax_icd10_list($base)/*{{{*/
	{
		// $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$arr = array();
		$sql_icd = "SELECT pi.paid ,pi.regpid,pi.icdid,ic.kode,ic.nama,pi.is_utama,ic.kode 
					  FROM patient_icd pi 
				 left join icd10 ic on (pi.icdid=ic.icdid)
					 WHERE pi.regpid=$regpid";
		$rs_icd = $base->dbQuery($sql_icd);
		if($rs_icd->EOF){
			$arr = array(
				'success'=>false,
				'message'=>'Not Found!',
				'data'=>null
				);
		}else{
			$idx=0;
			while(!$rs_icd->EOF){
			
				$data[$idx]['paid'] 		= $rs_icd->fields['paid'];
				$data[$idx]['regpid'] 	= $rs_icd->fields['regpid'];
				$data[$idx]['icdid'] 	= $rs_icd->fields['icdid'];
				$data[$idx]['icd_name']  = $rs_icd->fields['nama'];
				$data[$idx]['is_utama']  = $rs_icd->fields['is_utama'];
				$data[$idx]['kode']  = $rs_icd->fields['kode'];
				
				$rs_icd->moveNext();
				$idx++;
			}
			$arr = array(
				'success'=>true,
				'message'=>'Found!',
				'data'=>$data
				);
		}
		echo json_encode($arr);
		die();

	}/*}}}*/

	function sub_act_catatan_terintegrasi_pengkajian($base)/*{{{*/
	{
		// $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		$data['tanggal'] = $this->get_var('tgl').' '.$this->get_var('jam');
		$data['profesi'] = $this->get_var('profesi');
		$data['note'] = $this->get_var('note');
		$data['nama_profesi'] = $this->get_var('nama_profesi');
		$data['regpid'] = $regpid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['modify_time'] = 'now()';

		$base->db->beginTrans();

		$sql = "SELECT * FROM patient_igd_catatan WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSQL($rs,$data);
		$ok = $base->dbQuery($sqli);

		if(!$ok || $base->db->debug)
		{
			echo"<pre>";
			print_r($data);
			echo"</pre>";
			$base->db->rollBackTrans();
			die('DEBUG');
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=catatan_terintegrasi_pengkajian&regpid=".$regpid."&pid=".$pid."');</script>");
	}/*}}}*/

	function sub_observasi_pengkajian2($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('igd_observasi_pengkajian.html');

		$tpl->defineDynamicBlock('row');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		if($this->is_orderable($base,$regpid)==false){
			$tpl->assign('DISP_BTN','none');
		}

		$sql = "SELECT *,to_char(tanggal,'DD-MM-YYYY HH24:MI') as tanggal, b.nama as user 
				FROM patient_igd_observasi 
				LEFT JOIN list_perawat b ON (b.pid=patient_igd_observasi.user_id)
				WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF)
			$tpl->assign('row','');

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VTANGGAL'=>$rs->fields['tanggal'],
				'VBP'=>$rs->fields['bp'],
				'VSUHU'=>$rs->fields['suhu'],
				'VNADI'=>$rs->fields['nadi'],
				'VRR'=>$rs->fields['rr'],
				'VSPO'=>$rs->fields['spo'],
				'VGCS'=>$rs->fields['gcs'],
				'VGDS'=>$rs->fields['gds'],
				'VNOTE'=>$rs->fields['note'],
				'VUSER'=>$rs->fields['user'],
				));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nurse = $rs_nurse->getmenu2('nurse_id',$nurse_id,true,false,0,' id="nurse_id" class="textbox" ');

		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'SID'=>MYSID,
			'CB_NURSE'=>$cb_nurse,
			'VNOW'=>date('d-m-Y'),
			'jam'			=> date('H:m',time()),
			));
				
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_observasi_pengkajian2($base)/*{{{*/
	{
		// $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['tanggal'] = $this->get_var('tgl')." ".$this->get_var('jam');
		$data['bp'] = $this->get_var('bp');
		$data['suhu'] = $this->get_var('suhu');
		$data['nadi'] = $this->get_var('nadi');
		$data['rr'] = $this->get_var('rr');
		$data['spo'] = $this->get_var('spo');
		$data['gcs'] = $this->get_var('gcs');
		$data['gds'] = $this->get_var('gds');
		$data['note'] = $this->get_var('note');
		$data['user_id'] = $this->get_var('nurse_id');
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['modify_time'] = 'now()';

		$sql = "SELECT * FROM patient_igd_observasi WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSQL($rs,$data);
		$ok = $base->dbQuery($sqli);

		if(!$ok || $base->db->debug)
		{
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();
		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=observasi_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}/*{{{*/


    function sub_view_occupation($base)/*{{{*/
    {
    	// $base->db->debug=true;
        $tpl  = $base->_get_tpl('igd_view_room.html');
		$tpl->defineDynamicBlock('row');

        // $colisi = $this->_get_colisi();
        LoadClass('modules.hotelservice');                
		$Xcolisi = new hotelservice($base,'_dummy');	
		$colisi = $Xcolisi->_get_colisi($base);

        // $base->db->debug = true;	
    	$regpid = $this->get_var('regpid');
    	$act    = $this->get_var('act');
        $hcid   = @intval($this->P['hcid']);
	
    	if($act =='batalkeluar' && $hcid == 0)
    		$hcid = $base->dbgetone("select a.hcid FROM vhotel_allbed a, regpatient b WHERE a.hbid = b.current_bed_nr AND b.regpid = ".$regpid);
        if (!$hcid) $hcid = @intval($this->Q['hcid']);
        if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
        
        $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND status <> '2' ORDER BY hcid";//status=2 adalah untuk kelas perawatan khusus bayi 
        $rs2 = $base->dbquery($sql);



		$sql2 = "SELECT 
					d.regpid,d.name_real,d.name_marga,d.sex,
					a.is_temp_closed AS class_closed,d.is_in_dept,a.class_name,d.is_differ,
					b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
					c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,
					(CASE WHEN c.description IS NULL THEN c.bed_prefix ELSE c.description END) as description,
					c.is_booked,a.hcid
				FROM hotel_class a,hotel_room b, hotel_bed c
					LEFT JOIN (
					  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept,g.is_differ 
					  FROM person f,regpatient g 
					  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
					) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE -- a.hcid=$hcid AND 
					a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND 
                    b.is_temporary_closed='f' AND c.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f' 
                    AND d.pid=".$this->get_var('pid')."
				ORDER BY c.hrid,c.bed_nr";

		$sql = "SELECT 
					d.regpid,d.name_real,d.name_marga,d.sex,
					a.is_temp_closed AS class_closed,d.is_in_dept,a.class_name,d.is_differ,
					b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
					c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,
					(CASE WHEN c.description IS NULL THEN c.bed_prefix ELSE c.description END) as description,
					c.is_booked,a.hcid
				FROM hotel_class a,hotel_room b, hotel_bed c
					LEFT JOIN (
					  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept,g.is_differ 
					  FROM person f,regpatient g 
					  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
					) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND 
                    b.is_temporary_closed='f' AND c.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f' 
				ORDER BY c.hrid,c.bed_nr";
							
		$rs = $base->dbquery($sql2);

		if($rs->recordCount()<1) 
		{
			$rs = $base->dbQuery($sql);
			$tpl->assign(array(
				'ROOM_CLASS'=> $rs2->getMenu2('hcid',$hcid,false,false,0,'class="textbox"  onChange="submit();"'),
				'ROOMEHM'=>'',
				));

		}
		else
		{
			$tpl->assign(array(				
				'ROOM_CLASS' =>'',
				'ROOMEHM'=>'display:none;',
				));
		}

		//static assign
        $tpl->Assign(array(
			'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Ketersediaan Kamar untuk kelas'),
			'RUANG_/_KAMAR'    => $base->getLang('Ruang'),
			'NO._TEMPAT_TIDUR' => $base->getLang('No Tempat Tidur'),
			'No. Reg'		   => $base->getLang('No Registrasi'),
			'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
			'KET'              => $base->getLang('Keterangan'),
			'Pasien_sudah_masuk_kamar'   => $base->getLang('Pasien sudah masuk kamar'),
			'Kamar_tidak_bisa_ditempati' => $base->getLang('Kamar tidak bisa ditempati'),
			'Pasien_belum_masuk_kamar'	 => $base->getLang('Pasien belum masuk kamar'),
			'Pasien_titipan'   => $base->getLang('Pasien titipan'),
			'Tutup'			   => $base->getLang('Tutup'),
			'HREF'             => 'igd_hotelservice_view',
			'JENIS_KELAMIN'    => $base->getLang('Jenis Kelamin'),
			'NO_PASIEN'        => $base->getLang('No. Pasien'),
			'PILIH'            => $base->getLang('Lihat'),
			'pid'		       => $this->get_var('pid'),
		    'regpid'		   => $this->get_var('regpid'),
			// 'ROOM_CLASS'       => $rs2->getMenu2('hcid',$hcid,false,false,0,'class="textbox"  onChange="submit();"'),
			'VACT'             => $act,
	        'extra_bed'        => $base->getLang('Tempat Tidur Tambahan'),
        ));		
        //echo "<pre>$sql</pre>";
        
        //jumlah bed terisi ::
        $sqlisi = "SELECT count(*)
				FROM hotel_class a,hotel_room b, hotel_bed c
					LEFT JOIN (
					  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept,g.is_differ 
					  FROM person f,regpatient g 
					  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
					) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND 
                    b.is_temporary_closed='f' AND c.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f'
                    and c.status = '1'
                    and d.is_in_dept is not true";
		$rsisi = $base->dbgetone($sqlisi);
        //print_r($rsisi);
        
        if ($rs->EOF)
		{
			$tpl->assign('row','<tr><td>'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$roompre=''; $roomnr='';
		while (!$rs->EOF)
		{
			LoadClass('modules.hotelservice');                
		    $tipebed = new hotelservice($base,'_dummy');

            $exbed = $tipebed->_get_tipebed($rs->fields['status']);
			if($exbed['text']!="")
			{
				$jsalert = "if(!confirm('Ini adalah BED TAMBAHAN. Lanjutkan proses?')){ return false; }";
			}			
			
			if ($rs->fields['regpid'] != '') //booked
			{
				if ($rs->fields['is_in_dept']=='t') 
				{
					$col = ($rs->fields['is_differ']=='t')?4:0;
					// $status = $base->getLang('Terisi');
					$status = '<a href="#" onClick="'.$jsalert.' dopilih_kamar(\''.$rs->fields['class_name'].'\',\''.$rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'\','.$rs->fields['hrid'].','.$rs->fields['hbid'].','.$rs->fields['hcid'].');window.close();"><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';
				}
				else
				{
					$col = 2;
					// $status = $base->getLang('Booked');
					$status = '';
				}
				$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$noreg = $this->get_admit_id($rs->fields['regpid']);
			}
			else
			{
				// cek apakah untuk pasien ODC yang masuk rawat inap
				if($this->get_var('regpid')!='')
				{
					$regpid = $this->get_var('regpid');
					$is_odc = $base->dbgetone("select current_dept_nr from regpatient where regpid = ".$regpid);
				}
				
				if($is_odc == 26)
				{
        			$tpl->Assign(array(
    							'HREF'		=> 'pasien_odc_masuk_inap&regpid='.$regpid,
					));
					$col = 1;
					$img = '';
					$noreg='';
					// $status = '<a href="?mod=pasien_odc_masuk_inap_act&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="'.$jsalert.'"><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';
					$status = '';
				}
				else
				{
					$col = 1;
					$img = '';
					$noreg='';
                    // kamar siap ditempati
                    // $status = '<a href="#" onClick="'.$jsalert.' dopilih_kamar(\''.$rs->fields['class_name'].'\',\''.$rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'\','.$rs->fields['hrid'].','.$rs->fields['hbid'].','.$rs->fields['hcid'].');window.close();"><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';
                    $status = '';
				}
			}
			if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
			{
				$room_no='';
			}
			else
			{
				$room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
				$roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
			}
			// utk status lockin
			if ($rs->fields['bed_closed']=='t') // lockin
			{
				$col = 3;
				// $status = $base->getLang('Lockin');
				$status = '';
			}
			
			// utk status bed belum bisa dipakai
			if ($rs->fields['is_booked']=='t' && $rs->fields['regpid'] == NULL) // lockin
			{
				$col = 3;
				$status = '';
			}
			
			// haekal
			$sqp = "select peid,nama,pid,sex 
					from perjanjian 
					where hcid=".$rs->fields['hcid']." 
					and hrid=".$rs->fields['hrid']."
					and hbid=".$rs->fields['hbid']." 
					and hcid is not null
					and date(tgl_janji) >= date(now())";
			$rp = $base->dbQuery($sqp);
			//echo $sqp.'<br>';
			if($rp->fields['peid'] != '')  //booked by perjanjian
			{
				$col = 2;
				// $status = $base->getLang('Booked');	
				$status = '';
				$rs->fields['name_real'] = $rp->fields['nama'];					
				$rs->fields['sex'] = $rp->fields['sex'];
				//$noreg = $this->get_admit_id($rp->fields['regpid']);
			}
			
			if($colisi[3]){
                //pasien sudah dipulangkan di kasir, tapi kamar belum dibereskan
                //jika kamar yang terisi, trus pasiennya dibatalkan regitrasinya maka status tidak akan masuk sini, status langsung "assign here"
                // status masuk sini jika kamar terisi, trus pasien di pulangkandi kasir
				if($rs->fields['patient_in']=='t')
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&patient_in=f&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Pasien siap pulang (lunas) tapi masih di kamar</a>';
                else
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Belum Siap Ditempati</a>';
            }
			else
            {
                if($rs->fields['patient_in']=='t')
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&patient_in=f&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Pasien siap pulang (lunas) tapi masih di kamar</a>';
                else
                    $img_empty="";
            }
				
                
            						
			if($act=='edit' && $status != $base->getLang('Terisi') && !empty($status))
				// $status='<a href="?mod=hotelservice_change_bed_ussage&hbid='.$rs->fields['hbid'].'&regpid='.$regpid.'" onClick="'.$jsalert.'" >Pindahkan</a>';		
				$status = '';
			
            
			if($act=='batalkeluar' && $status != $base->getLang('Terisi') && !empty($status))
				// $status='<a href="?mod=patient_bill_status&act=pilihkamarlain&kembali=yes&cmd=update&hbid='.$rs->fields['hbid'].'&regpid='.$regpid.'" onClick="'.$jsalert.'" ><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';	
				$status = '';
			//(empty($status))?$img_empty:$status
            
            //cek jika status bedplus dan yg lain belum diisi
            //count jumlah bed yg belum terisi
            //if(($rsisi>0)&&($exbed['text']!="")) $status = '<img src="images/icon/en_assign_here_dis.gif" width="105" height="16" border="0">';


									
            $tpl->assignDynamic('row', array(
				'ROOMNO'   => $room_no,
				'BEDNO'    => "{$rs->fields['description']} ",
				'SEXIMG'   => $img,
				'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
				'NOREG'    => $noreg,
				'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
				'VKET'     => $rs->fields['description'] . "&nbsp;",
				'BGCOL'    => $colisi[$col],
				'STATUS'   => (empty($status)) ? '':$status,
	            'BEDTYPE'  => $exbed['text'],
	            'CBEDTYPE' => $exbed['color'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
        $this->tpl = $tpl;
    }/*}}}*/


		
	function sub_tindak_lanjut_pengkajian($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('igd_tindak_lanjut_pengkajian.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid',$base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=".$regpid));

		if($this->is_orderable($base,$regpid)==false){
			$tpl->assign('DISP_BTN','none');
		}

		$sql = "SELECT *,(CASE WHEN EXTRACT(DOW FROM tanggal::date) = 0 THEN 'Minggu' 
					WHEN EXTRACT(DOW FROM tanggal::date) = 1 THEN 'Senin'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 2 THEN 'Selasa'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 3 THEN 'Rabu'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 4 THEN 'Kamis'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 5 THEN 'Jumat'
		            ELSE 'Sabtu' END) ||' / '||to_char(tanggal::date,'DD-MM-YYYY') as tanggal
					,to_char(jam_dipindahkan,'HH24:MI') as jam_dipindahkan,to_char(status_time,'HH24:MI') as status_time
					,bebeb.room_nr
					--,* 
				FROM patient_igd_tindaklanjut
				LEFT JOIN (
					select (b.room_prefix||' '||b.room_nr) as room_nr,c.hbid
					from hotel_class a, hotel_room b, hotel_bed c
					where a.hcid=b.hcid and b.hrid=c.hrid 
					) bebeb on bebeb.hbid = patient_igd_tindaklanjut.hbid
				WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF)
		{
			$mode = 'insert';
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_tindaklanjut'
					 union all
					 select 'room_nr'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();				
			}
			$rs->fields = $data;

		}
		else
		{
			$mode = 'update';
		}

		$rs_perawat = $base->dbQuery("SELECT nama,pid FROM list_perawat ORDER by nama");
		$cb_perawat = $rs_perawat->getMenu2('perawat',$rs->fields['perawat'],true,false,0,'class="textbox" ');

		$rs_perawat_ruang = $base->dbQuery("SELECT nama,pid FROM list_perawat ORDER by nama");
		$cb_perawat_ruang = $rs_perawat_ruang->getMenu2('perawat_ruangan',$rs->fields['perawat_ruangan'],true,false,0,'class="textbox" ');


		$tpl->assign($rs->fields);

		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'SID'=>MYSID,
			'VMODE'=>$mode,
			'CHKTDK1'=>($rs->fields['tdk_lanjutan']=='1') ? 'selected="selected"':'',
			'CHKTDK2'=>($rs->fields['tdk_lanjutan']=='2') ? 'selected="selected"':'',
			'CHKTDK3'=>($rs->fields['tdk_lanjutan']=='3') ? 'selected="selected"':'',
			'CHKTDK4'=>($rs->fields['tdk_lanjutan']=='4') ? 'selected="selected"':'',
			'CHKSTATUS1'=>($rs->fields['status']=='1') ? 'selected="selected"':'',
			'CHKSTATUS2'=>($rs->fields['status']=='2') ? 'selected="selected"':'',
			'CHKSTATUS3'=>($rs->fields['status']=='3') ? 'selected="selected"':'',
			'CHKTRANSPORT1'=>($rs->fields['transportasi']=='1') ? 'selected="selected"':'',
			'CHKTRANSPORT2'=>($rs->fields['transportasi']=='2') ? 'selected="selected"':'',
			'CHKTRANSPORT3'=>($rs->fields['transportasi']=='3') ? 'selected="selected"':'',
			'CHKTRANSPORT4'=>($rs->fields['transportasi']=='4') ? 'selected="selected"':'',
			'CHKSADAR1'=>($rs->fields['tingkat_kesadaran']=='1') ? 'selected="selected"':'',
			'CHKSADAR2'=>($rs->fields['tingkat_kesadaran']=='2') ? 'selected="selected"':'',
			'CHKSADAR3'=>($rs->fields['tingkat_kesadaran']=='3') ? 'selected="selected"':'',
			'CHKSADAR4'=>($rs->fields['tingkat_kesadaran']=='4') ? 'selected="selected"':'',
			'CHKSADAR5'=>($rs->fields['tingkat_kesadaran']=='5') ? 'selected="selected"':'',
			'CHKLABF'=>($rs->fields['is_lab']=='f') ? 'selected="selected"':'',
			'CHKLABT'=>($rs->fields['is_lab']=='t') ? 'selected="selected"':'',
			'CHKRONTGENF'=>($rs->fields['is_rontgen']=='f') ? 'selected="selected"':'',
			'CHKRONTGENT'=>($rs->fields['is_rontgen']=='t') ? 'selected="selected"':'',
			'CHKSCANF'=>($rs->fields['is_ct_scan']=='f') ? 'selected="selected"':'',
			'CHKSCANT'=>($rs->fields['is_ct_scan']=='t') ? 'selected="selected"':'',
			'CHKUSGF'=>($rs->fields['is_usg']=='t') ? 'selected="selected"':'',
			'CHKUSGT'=>($rs->fields['is_usg']=='f') ? 'selected="selected"':'',
			'CHKEKGF'=>($rs->fields['is_ekg']=='f') ? 'selected="selected"':'',
			'CHKEKGT'=>($rs->fields['is_ekg']=='t') ? 'selected="selected"':'',
			'CB_PERAWAT'=>$cb_perawat,
			'CB_PERAWAT_RUANGAN'=>$cb_perawat_ruang,
			));
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_tindak_lanjut_pengkajian_print($base)/*{{{*/
	{	

		$tpl = $base->_get_tpl('igd_tindak_lanjut_pengkajian_print.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		$sql = "SELECT *,(CASE WHEN EXTRACT(DOW FROM tanggal::date) = 0 THEN 'Minggu' 
					WHEN EXTRACT(DOW FROM tanggal::date) = 1 THEN 'Senin'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 2 THEN 'Selasa'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 3 THEN 'Rabu'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 4 THEN 'Kamis'
		            WHEN EXTRACT(DOW FROM tanggal::date) = 5 THEN 'Jumat'
		            ELSE 'Sabtu' END) ||' / '||to_char(tanggal::date,'DD-MM-YYYY') as tanggal
					,to_char(jam_dipindahkan,'HH24:MI') as jam_dipindahkan,to_char(status_time,'HH24:MI') as status_time
					,bebeb.room_nr
					--,* 
				FROM patient_igd_tindaklanjut
				LEFT JOIN (
					select (b.room_prefix||' '||b.room_nr) as room_nr,c.hbid
					from hotel_class a, hotel_room b, hotel_bed c
					where a.hcid=b.hcid and b.hrid=c.hrid 
					) bebeb on bebeb.hbid = patient_igd_tindaklanjut.hbid
				WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);

		$tdk_id = $rs->fields['tdk_lanjutan'];
		$status = $rs->fields['status'];
		$transport = $rs->fields['transportasi'];
		$tingkat_kesadaran = $rs->fields['tingkat_kesadaran'];
		$is_lab = $rs->fields['is_lab'];
		$is_rontgen = $rs->fields['is_rontgen'];
		$is_ct_scan = $rs->fields['is_ct_scan'];
		$is_usg = $rs->fields['is_usg'];
		$is_ekg = $rs->fields['is_ekg'];

		if ($tdk_id == 1) $tdk_lanjutan = "Endoscopy";
		elseif ($tdk_id == 2) $tdk_lanjutan = "Hemodialisa";
		elseif ($tdk_id == 3) $tdk_lanjutan = "Kamar Bedah";
		elseif ($tdk_id == 4) $tdk_lanjutan = "Kamar Bersalin";
		else $tdk_lanjutan = "-";

		if ($status == '') $status_pasien = "-";
		elseif ($status == 1) $status_pasien = "Dipulangkan";
		elseif ($status == 2) $status_pasien = "Meninggal";
		elseif ($status == 3) $status_pasien = "D.O.A";

		if ($transport == '') $transport = "-";
		elseif ($transport == 1) $transport = "Kendaraan Umum";
		elseif ($transport == 2) $transport = "Kendaraan Pribadi";
		elseif ($transport == 3) $transport = "Ambulance";
		elseif ($transport == 4) $transport = "Kendaraan Jenazah";

		if ($tingkat_kesadaran == '') $kesadaran = "-";
		elseif ($tingkat_kesadaran == 1) $kesadaran = "Compos Mentis";
		elseif ($tingkat_kesadaran == 2) $kesadaran = "Apatis";
		elseif ($tingkat_kesadaran == 3) $kesadaran = "Somnolent";
		elseif ($tingkat_kesadaran == 4) $kesadaran = "Sopor";
		elseif ($tingkat_kesadaran == 5) $kesadaran = "Coma";

		if ($is_lab == 't') $lab = 'Ya';
		else if ($is_lab == 'f') $lab = 'Tidak';

		if ($is_usg == 't') $usg = 'Ya';
		else if ($is_usg == 'f') $usg = 'Tidak';

		if ($is_ekg == 't') $ekg = 'Ya';
		else if ($is_ekg == 'f') $ekg = 'Tidak';

		if ($is_rontgen == 't') $rontgen = 'Ya';
		else if ($is_rontgen == 'f') $rontgen = 'Tidak';

		if ($is_ct_scan == 't') $ct_scan = 'Ya';
		else if ($is_ct_scan == 'f') $ct_scan = 'Tidak';

		$pid_perawat = $rs->fields['perawat'];
		$pid_perawat_ruangan = $rs->fields['perawat_ruangan'];

		if ($pid_perawat != '') $perawat = $base->dbGetOne("SELECT name_real from person where pid =$pid_perawat");	
		else $perawat = '';

		if ($pid_perawat_ruangan != '') $perawat_ruangan = $base->dbGetOne("SELECT name_real from person where pid =$pid_perawat_ruangan");
		else $perawat_ruangan = '';
		

		$tpl->assign(array(
			'VREGPID'			=> $regpid,
			'VPID'				=> $pid,
			'SID'				=> MYSID,
			'VMODE'				=> $mode,
			'CHKTDK1'			=> ($rs->fields['tdk_lanjutan']=='1') ? 'selected="selected"':'',
			'CHKTDK2'			=> ($rs->fields['tdk_lanjutan']=='2') ? 'selected="selected"':'',
			'CHKTDK3'			=> ($rs->fields['tdk_lanjutan']=='3') ? 'selected="selected"':'',
			'CHKTDK4'			=> ($rs->fields['tdk_lanjutan']=='4') ? 'selected="selected"':'',
			'CHKSTATUS1'		=> ($rs->fields['status']=='1') ? 'selected="selected"':'',
			'CHKSTATUS2'		=> ($rs->fields['status']=='2') ? 'selected="selected"':'',
			'CHKSTATUS3'		=> ($rs->fields['status']=='3') ? 'selected="selected"':'',
			'CHKTRANSPORT1' 	=> ($rs->fields['transportasi']=='1') ? 'selected="selected"':'',
			'CHKTRANSPORT2' 	=> ($rs->fields['transportasi']=='2') ? 'selected="selected"':'',
			'CHKTRANSPORT3' 	=> ($rs->fields['transportasi']=='3') ? 'selected="selected"':'',
			'CHKTRANSPORT4' 	=> ($rs->fields['transportasi']=='4') ? 'selected="selected"':'',
			'CHKSADAR1'			=> ($rs->fields['tingkat_kesadaran']=='1') ? 'selected="selected"':'',
			'CHKSADAR2'			=> ($rs->fields['tingkat_kesadaran']=='2') ? 'selected="selected"':'',
			'CHKSADAR3'			=> ($rs->fields['tingkat_kesadaran']=='3') ? 'selected="selected"':'',
			'CHKSADAR4'			=> ($rs->fields['tingkat_kesadaran']=='4') ? 'selected="selected"':'',
			'CHKSADAR5'			=> ($rs->fields['tingkat_kesadaran']=='5') ? 'selected="selected"':'',
			'CHKLABF'			=> ($rs->fields['is_lab']=='f') ? 'selected="selected"':'',
			'CHKLABT'			=> ($rs->fields['is_lab']=='t') ? 'selected="selected"':'',
			'CHKRONTGENF'		=> ($rs->fields['is_rontgen']=='f') ? 'selected="selected"':'',
			'CHKRONTGENT'		=> ($rs->fields['is_rontgen']=='t') ? 'selected="selected"':'',
			'CHKSCANF'			=> ($rs->fields['is_ct_scan']=='f') ? 'selected="selected"':'',
			'CHKSCANT'			=> ($rs->fields['is_ct_scan']=='t') ? 'selected="selected"':'',
			'CHKUSGF'			=> ($rs->fields['is_usg']=='t') ? 'selected="selected"':'',
			'CHKUSGT'			=> ($rs->fields['is_usg']=='f') ? 'selected="selected"':'',
			'CHKEKGF'			=> ($rs->fields['is_ekg']=='f') ? 'selected="selected"':'',
			'CHKEKGT'			=> ($rs->fields['is_ekg']=='t') ? 'selected="selected"':'',
			'CB_PERAWAT'		=> $cb_perawat,
			'CB_PERAWAT_RUANGAN'=> $cb_perawat_ruang,
			'room_nr'			=> $rs->fields['room_nr'],
			'jam_dipindahkan'	=> $rs->fields['jam_dipindahkan'],
			'tdk_lanjutan'		=> $tdk_lanjutan,
			'status_pasien'		=> $status_pasien.'&nbsp&nbsp&nbsp Pukul : '.$rs->fields['status_time'],
			'tujuan'			=> $rs->fields['tujuan'],
			'tanggal'			=> $rs->fields['tanggal'],
			'transport'			=> $transport,
			'alasan_penolakan'	=> $rs->fields['alasan_penolakan'],
			'rujukan'			=> $rs->fields['rujukan'],
			'rujukan_note'		=> $rs->fields['rujukan_note'],
			'kesadaran'			=> $kesadaran,
			'gcs_e'				=> $rs->fields['gcs_e'],
			'gcs_m'				=> $rs->fields['gcs_m'],
			'gcs_v'				=> $rs->fields['gcs_v'],
			'pupil'				=> $rs->fields['pupil'],
			'reaksi'			=> $rs->fields['reaksi'],
			'vital_td'			=> $rs->fields['vital_td'],
			'vital_n'			=> $rs->fields['vital_n'],
			'vital_r'			=> $rs->fields['vital_r'],
			'vital_s'			=> $rs->fields['vital_s'],
			'vital_spo'			=> $rs->fields['vital_spo'],
			'is_lab'			=> $lab.'&nbsp&nbsp&nbsp Qty : '.$rs->fields['lab_qty'].' Lembar',
			'is_ekg'			=> $ekg.'&nbsp&nbsp&nbsp Qty : '.$rs->fields['ekg_qty'].' Lembar',
			'is_usg'			=> $usg.'&nbsp&nbsp&nbsp Qty : '.$rs->fields['usg_qty'].' Lembar',
			'is_rontgen'		=> $rontgen.'&nbsp&nbsp&nbsp Qty : '.$rs->fields['rontgen_qty'].' Lembar',
			'is_ct_scan'		=> $ct_scan.'&nbsp&nbsp&nbsp Qty : '.$rs->fields['ct_scan_qty'].' Lembar',
			'perawat'			=> $perawat,
			'perawat_ruangan'	=> $perawat_ruangan,


			));
		$this->tpl =& $tpl;

	}/*}}}*/	

	function sub_act_tindak_lanjut_pengkajian($base)/*}}}*/
	{
	    //$base->db->debug=true;
		if($base->db->debug){
			echo "<h1>DEBUG :: sub_act_tindak_lanjut_pengkajian</h1>";
			echo "<pre>";
			print_r($_POST);
			print_r($_GET);
			echo "</pre>";
		}

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$tanggal = explode(' / ',$this->get_var('tanggal'));

		$data['regpid'] = $regpid;
		$data['hbid'] = $this->get_var('hbid');
		if($this->get_var('jam_dipindahkan')!="")
			$data['jam_dipindahkan'] = $this->get_var('jam_dipindahkan').':00';
		$data['tdk_lanjutan'] = $this->get_var('tdk_lanjutan');
		$data['status'] = $this->get_var('status');
		if($this->get_var('status_time')!="")
			$data['status_time'] = $this->get_var('status_time').':00';
		$data['tujuan'] = $this->get_var('tujuan');
		$data['tanggal'] = $tanggal[1];
		$data['transportasi'] = $this->get_var('transportasi');
		$data['alasan_penolakan'] = $this->get_var('alasan_penolakan');
		$data['rujukan'] = $this->get_var('rujukan');
		$data['rujukan_note'] = $this->get_var('rujukan_note');
		$data['tingkat_kesadaran'] = $this->get_var('tingkat_kesadaran');
		$data['gcs_e'] = $this->get_var('gcs_e');
		$data['gcs_m'] = $this->get_var('gcs_m');
		$data['gcs_v'] = $this->get_var('gcs_v');
		$data['pupil'] = $this->get_var('pupil');
		$data['reaksi'] = $this->get_var('reaksi');
		$data['vital_td'] = $this->get_var('vital_td');
		$data['vital_n'] = $this->get_var('vital_n');
		$data['vital_r'] = $this->get_var('vital_r');
		$data['vital_s'] = $this->get_var('vital_s');
		$data['vital_spo'] = $this->get_var('vital_spo');
		$data['is_lab'] = $this->get_var('is_lab');
		$data['lab_qty'] = $this->get_var('lab_qty');
		$data['is_rontgen'] = $this->get_var('is_rontgen');
		$data['rontgen_qty'] = $this->get_var('rontgen_qty');
		$data['is_ct_scan'] = $this->get_var('is_ct_scan');
		$data['ct_scan_qty'] = $this->get_var('ct_scan_qty');
		$data['is_usg'] = $this->get_var('is_usg');
		$data['usg_qty'] = $this->get_var('usg_qty');
		$data['is_ekg'] = $this->get_var('is_ekg');
		$data['ekg_qty'] = $this->get_var('ekg_qty');
		$data['perawat'] = $this->get_var('perawat');
		$data['perawat_ruangan'] = $this->get_var('perawat_ruangan');
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['modify_time'] = 'now()';
		if($mode == 'insert') 
		{
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		}

		$base->db->beginTrans();

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_tindaklanjut WHERE 1=2" : "SELECT * FROM patient_igd_tindaklanjut WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqli = ($mode == 'insert') ? $base->db->getInsertSQL($rs,$data) : $base->db->getUpdateSQL($rs,$data);
		$ok = $base->dbQuery($sqli);

		if(!$ok || $base->db->debug)
		{
			echo"<pre>";
			print_r($data);
			echo"</pre>";
			$base->db->rollBackTrans();
			die('debug');
		}

		$base->db->commitTrans();
		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=tindak_lanjut_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");

	}/*}}}*/
  
  	function sub_resep_elektronik_pengkajian($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('igd_resep_elektronik_pengkajian.html');
  		$d 		= new dateparse;
  		$asal = 'billed';
			$regpid=@intval($this->get_var('regpid'));
			$kode_obat=$this->get_var('kode_obat');
			$nama_obat=$this->get_var('nama_obat');
			$satuan=$this->get_var('satuan');
			$popup=$this->get_var('popup');
			$ruang=$this->get_var('ruang');
			//$doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=".$regpid); 
			$penrek = $this->get_var('penrek');
			$pid = @intval($this->get_var('pid'));
            $type_data = $this->get_var('type_data'); //2 => untuk resep RJ, 3 => untuk resep RI

			if($penrek=='') $tpl->assign('none', '');
			else $tpl->assign('none', 'none');
			if($popup=='t'){
				$pop_up='';
			}else{
				$pop_up='none';
			}
			
			$tpl->defineDynamicBlock('rowd');
	  		$tpl->assign(
	  			array(
	  				'Judul_Baru'	=> $base->getlang('Pemakaian Obat dan Alkes'),
					'Judul_Daily'	=> $base->getlang('Resep Elektronik'),
					'VALDADOS'      => $valdados,
					'KODEITEM'		=> $base->getlang('Kode Obat'),
					'NAMAITEM'		=> $base->getlang('Nama Obat'),
					'TOTBERI'		=> $base->getlang('Total Jml Obat'),
					'DIBERI'		=> $base->getlang('Jml Obat Diberi'),
					'STATUS'		=> $base->getlang('Status'),
					'SATUAN'		=> $base->getlang('Satuan'),
					'VSIGNA'		=> $base->getlang('Signa'),
		            'ACTION'		=> $base->getlang('ACTION'),
					'NO'		    => $base->getlang('No'),
					'POPUP'		    => $pop_up,
					'TANGGAL'	    => $base->getlang('Tanggal'),
					'VREGPID'	    => $regpid,
					'VPID'		    => $pid ,
					'NORES'		    => $base->getlang('Nomor Resep'),
					'DOKTER'	    => $base->getlang('Dokter'),
					'FUNCTION'	    => $base->getlang('Fungsi'),
					'USER'		    => $base->getlang('User Input'),
		            		'VTYPE_DATA'    => $type_data,
					'tampil_rajal'	=> ($type_data=='2')?"":'style="display:none;"',
					'tampil_inap'   => ($type_data=='3')?"":'style="display:none;"',
	  			));

			$sqlr = "select count(*) as jml from transaksi_daily td where td.noreg=$regpid";
			$rsrr = $base->dbquery($sqlr);
			$jml = $rsrr->fields['jml'];
			if ($jml>0)
			{  
				$sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, td.is_draft, td.kode_dr 
						 FROM transaksi_daily td 
                         INNER JOIN regpatient rp ON(rp.regpid=td.noreg)
						 WHERE td.noreg=$regpid 
						 --AND rp.is_discharged='t'
						 ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
						 
				$rsrd = $base->dbquery($sqld);
				$no = 0; 
				$noresep = "";
                
                if(($_SESSION['userdata']->pid==$rsrd->fields['kode_dr']) OR ($_SESSION['userdata']->is_admin='t'))
                    $editable ='yes';
                else
                    $editable ='no';
                    
				while(!$rsrd->EOF)
				{
					 $no++;
					 $edit_d    = '<img src="images/edit.gif" border="0" title="Edit Resep Elekronik" onclick="edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');" style="cursor: pointer;">';
					 $hapus_d   = '<img src="images/mark1.gif" border=0 title="Hapus Resep Elekronik" onclick="delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');" style="cursor: pointer;">';
					 $fungsi_d  = $edit_d." &nbsp; ".$hapus_d;
                     
					if($rsrd->fields['is_draft']=='f'){
						$fungsi_d = "";
					} 
                    //filter ini jangan ditukar posisinya sama filter di atas yah :D
                    if($editable=='no')
                    {
                        $fungsi_d = "";
                    }   
                    
					if ($rsrd->fields["is_confirmed"] == "t")
					{
						$is_confirm = "yes";
					}                    
					else
					{
						$is_confirm = "no";
					}
		
					$tpl->assignDynamic('rowd',array(
    					'VNORES_D'	       => '['.$rsrd->fields['no_resep'].']',
    					'VNO_D'		       => $no,
    					'DATE_D'	       => $d->dbtstamp2string(substr($rsrd->fields['tgl_resep'],0,10)),
    					'VUSER_D'          => $rsrd->fields['nama_user'], 
    					'VDOKTER_D'	       => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
    					'VFUNC_D'	       => $fungsi_d,
    					'ROWID_D'		   => $rsrd->fields['kode_trans'],
    					'LOCATIONEDIT_D'   => '?mod=patient_outpatient_resep_noheader&cmd=resep_daily&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
    					'LOCATIONDEL_D'    => '?mod=patient_outpatient_resep_noheader&cmd=delete_exist_trans&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
    					'LOCATIONDETAIL_D' => '?mod=patient_outpatient_resep_noheader&cmd=detail_resep&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
    					'ISCONFM_D'        => "yes",//$is_confirm,
                        'VSTATUS'          => ($rsrd->fields['is_draft']=='t')?"Save Draft":"Save Final",
					));
				$tpl->parseConcatDynamic('rowd');
				$rsrd->moveNext();
			
			}
		}
		else
		{
			 $tpl->assign(array(
			 'rowd'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
			 ));
		}

		$this->tpl =& $tpl;

  	}/*}}}*/

  	function sub_perawat_pengkajian($base)/*{{{*/
	{
		//$base->db->debug=true;
		$tpl = $base->_get_tpl('igd_perawat_pengkajian2.html');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$login_id 	= $_SESSION['userdata']->pid ;

		$is_nurse  = $base->dbGetOne("SELECT p.is_nurse FROM person p where p.pid={$login_id}");
		$disp_btn   = ($is_nurse=='t' or $login_id==1)?"style='';":"style='display:none';";

		if($this->is_orderable($base,$regpid)==false){
			$disp_btn = "style='display:none';";
		}

		$sql = "SELECT * from patient_igd_nurse_pengkajian where regpid = $regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF){
			$mode = 'insert';
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_nurse_pengkajian'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;			
		}
		else{$mode = 'edit';}

		$tpl->assign($rs->fields);
		$tpl->assign('check',$mode);
		$tpl->assign('regpid',$regpid);
		$tpl->assign('pid',$pid);

		if($mode == "edit"){
			$tpl->assign(array(
				'VCHKRJ1T'			=> $rs->fields['is_cara_berjalan'] == 't' ? "checked" : "",
				'VCHKRJ1F'			=> $rs->fields['is_cara_berjalan'] == 't' ? "" : "checked",
				'VCHKRJ2T'			=> $rs->fields['is_menopang'] == 't' ? "checked" : "",
				'VCHKRJ2F'			=> $rs->fields['is_menopang'] == 't' ? "" : "checked",
				'DISP_BTNS'			=> "style='display:none;'"
			));
		}else{
			$tpl->assign(array(
				'DISP_BTNE'			=> "style='display:none;'"
			));
			
		}

		$tpl->assign(array(
			'tanggal_datang'	=> $rs->fields['tanggal_datang'] == '' ? date("d-m-Y") : date_format(date_create($rs->fields['tanggal_datang']),"d-m-Y"),
			'jam_datang'		=> $rs->fields['jam_datang'] == '' ? date("H:i") : $rs->fields['jam_datang'],
			'VCHKRAF'			=> $rs->fields['is_alergi'] == 't' ? "" : "checked",
			'VCHKRAT'			=> $rs->fields['is_alergi'] == 't' ? "checked" : "",
			'disketralrgi'		=> $rs->fields['is_alergi'] != 't' ? 'none' : '',
			'VCHKSNF'			=> $rs->fields['is_nyeri'] == 't' ? "" : "checked",
			'VCHKSNT'			=> $rs->fields['is_nyeri'] == 't' ? "checked" : "",
			'VCHKMT'			=> $rs->fields['h_pengkajian_resiko_jatuh'] != '' ? "checked" : "" ,
			'VCHKHRJ1T'			=> $rs->fields['h_pengkajian_resiko_jatuh'] == '1' ? "checked" : "",
			'VCHKHRJ2T'			=> $rs->fields['h_pengkajian_resiko_jatuh'] == '2' ? "checked" : "",
			'VCHKHRJ3T'			=> $rs->fields['h_pengkajian_resiko_jatuh'] == '3' ? "checked" : "",
			'dmk1'				=> $rs->fields['is_bersihan_nafas_dmk'] == 't' ? "checked" : "",
			'dmk2a'				=> $rs->fields['is_pola_nafas_dmk'] == 't' ? "checked" : "",
			'dmk2b'				=> $rs->fields['is_gangguan_gas_dmk'] == 't' ? "checked" : "",
			'dmk3a'				=> $rs->fields['is_penurunan_jantung_dmk'] == 't' ? "checked" : "",
			'dmk3b'				=> $rs->fields['is_gangguan_perfusi_dmk'] == 't' ? "checked" : "",
			'dmk4a'				=> $rs->fields['is_hipertermia_dmk'] == 't' ? "checked" : "",
			'dmk4b'				=> $rs->fields['is_alergi_dmk'] == 't' ? "checked" : "",
			'dmk4c'				=> $rs->fields['is_nutrisi_dmk'] == 't' ? "checked" : "",
			'dmk4d'				=> $rs->fields['is_nyeri_dmk'] == 't' ? "checked" : "",
			'dmk4e'				=> $rs->fields['is_psikologi_dmk'] == 't' ? "checked" : "",
			'dmk4f'				=> $rs->fields['is_sosial_dmk'] == 't' ? "checked" : "",
			'dmk4g'				=> $rs->fields['is_gangguan_eliminasi_dmk'] == 't' ? "checked" : "",
			'dmk4h'				=> $rs->fields['is_mobilitas_dmk'] == 't' ? "checked" : "",
			'dmk1tdk1'			=> $rs->fields['is_jaw_thrust_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk2'			=> $rs->fields['is_helmich_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk3'			=> $rs->fields['is_suction_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk4'			=> $rs->fields['is_opa_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk5'			=> $rs->fields['is_npa_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk6'			=> $rs->fields['is_ett_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk7'			=> $rs->fields['is_lma_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk8'			=> $rs->fields['is_krikotiro_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk1'			=> $rs->fields['is_semi_fowler_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk2'			=> $rs->fields['is_observ_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk3'			=> $rs->fields['is_latihan_nafas_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk4'			=> $rs->fields['is_latihan_batu_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk5'			=> $rs->fields['is_o2_dmkt'] == 't' ? "checked" : "",
			'disketdmk2tdk5'	=> $rs->fields['is_o2_dmkt'] == 't' ? "" : "none",
			'dmk2tdk6'			=> $rs->fields['is_jr_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk7'			=> $rs->fields['is_baging_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk8'			=> $rs->fields['is_bga_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk9'			=> $rs->fields['is_rontgen_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk10'			=> $rs->fields['is_nebulizer_dmkt'] == 't' ? "checked" : "",
			'disketdmk2tdk10'	=> $rs->fields['is_nebulizer_dmkt'] == 't' ? "" : "none",
			'dmk2tdk11'			=> $rs->fields['is_obat_dmkt2'] == 't' ? "checked" : "",
			'disketdmk2tdk11'	=> $rs->fields['is_obat_dmkt2'] == 't' ? "" : "none",
			'dmk3tdk1'			=> $rs->fields['is_ttv_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk2'			=> $rs->fields['is_cpr_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk3'			=> $rs->fields['is_defibrilisasi_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk4'			=> $rs->fields['is_kon_pendarahan_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk5'			=> $rs->fields['is_pasang_infus_dmkt'] == 't' ? "checked" : "",
			'disketdmk3tdk5'	=> $rs->fields['is_pasang_infus_dmkt'] == 't' ? "" : "none",
			'dmk3tdk6'			=> $rs->fields['is_monitorio_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk7'			=> $rs->fields['is_monitor_infus_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk8'			=> $rs->fields['is_ngt_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk9'			=> $rs->fields['is_ekg_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk10'			=> $rs->fields['is_px_lab_dmkt'] == 't' ? "checked" : "",
			'disketdmk3tdk10'	=> $rs->fields['is_px_lab_dmkt'] == 't' ? "" : "none",
			'dmk3tdk11'			=> $rs->fields['is_obat_dmkt3'] == 't' ? "checked" : "",
			'disketdmk3tdk11'	=> $rs->fields['is_obat_dmkt3'] == 't' ? "" : "none",
		));

		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_perawat_pengkajian($base)/*}}}*/
	{
		//$base->db->debug=true;

		$regpid = $this->get_var('regpid');
		$mode = $this->get_var('check');

		echo"<hr>".$mode."<hr>";
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$login_id 	= $_SESSION['userdata']->pid ;

		if($mode == 'insert'){
			$data['create_id'] = $login_id;
		}

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $login_id;
		$data['tanggal_datang'] = $this->get_var('tanggal_datang');
		$data['jam_datang'] = $this->get_var('jam_datang');
		$data['is_alergi'] = $this->get_var('ralergi') == 't' ? 'true' : 'false';
		$data['ket_alergi'] = $this->get_var('ket_alergi');
		$data['is_nyeri'] = $this->get_var('snyeri') == 't' ? 'true' : 'false';
		$data['skor_nyeri'] = $this->get_var('skor_nyeri');
		$data['is_cara_berjalan'] = $this->get_var('metode') == 't' ? ($this->get_var('rjatuh1') == 't' ? 'true' : 'false') : 'false' ;
		$data['is_menopang'] = $this->get_var('metode') == 't' ? ($this->get_var('rjatuh2') == 't' ? 'true' : 'false') : 'false';
		$data['h_pengkajian_resiko_jatuh'] = $this->get_var('metode') == 't' ? ($this->get_var('rjatuh1') == 't' ? ($this->get_var('rjatuh2') == 't' ? 3 : 2 ) : ($this->get_var('rjatuh2') == 't' ? 2 : 1 )) : '' ;
		$data['bb'] = $this->get_var('bb');
		$data['nadi'] = $this->get_var('nadi');
		$data['tb'] = $this->get_var('tb');
		$data['rr'] = $this->get_var('rr');
		$data['suhu'] = $this->get_var('suhu');
		$data['td'] = $this->get_var('td');
		$data['gcs_e'] = $this->get_var('gcs_e');
		$data['gcs_m'] = $this->get_var('gcs_m');
		$data['gcs_v'] = $this->get_var('gcs_v');
		$data['gds'] = $this->get_var('gds');
		$data['spo2'] = $this->get_var('spo2');
		$data['is_bersihan_nafas_dmk'] = $this->get_var('dmk1') == 't' ? 'true' : 'false';
		$data['is_pola_nafas_dmk'] = $this->get_var('dmk2a') == 't' ? 'true' : 'false';
		$data['is_gangguan_gas_dmk'] = $this->get_var('dmk2b') == 't' ? 'true' : 'false';
		$data['is_penurunan_jantung_dmk'] = $this->get_var('dmk3a') == 't' ? 'true' : 'false';
		$data['is_gangguan_perfusi_dmk'] = $this->get_var('dmk3b') == 't' ? 'true' : 'false';
		$data['is_hipertermia_dmk'] = $this->get_var('dmk4a') == 't' ? 'true' : 'false';
		$data['is_alergi_dmk'] = $this->get_var('dmk4b') == 't' ? 'true' : 'false';
		$data['is_nutrisi_dmk'] = $this->get_var('dmk4c') == 't' ? 'true' : 'false';
		$data['is_nyeri_dmk'] = $this->get_var('dmk4d') == 't' ? 'true' : 'false';
		$data['is_psikologi_dmk'] = $this->get_var('dmk4e') == 't' ? 'true' : 'false';
		$data['is_sosial_dmk'] = $this->get_var('dmk4f') == 't' ? 'true' : 'false';
		$data['is_gangguan_eliminasi_dmk'] = $this->get_var('dmk4g') == 't' ? 'true' : 'false';
		$data['is_mobilitas_dmk'] = $this->get_var('dmk4h') == 't' ? 'true' : 'false';
		$data['is_jaw_thrust_dmkt'] = $this->get_var('dmk1tdk1') == 't' ? 'true' : 'false';
		$data['is_helmich_dmkt'] = $this->get_var('dmk1tdk2') == 't' ? 'true' : 'false';
		$data['is_suction_dmkt'] = $this->get_var('dmk1tdk3') == 't' ? 'true' : 'false';
		$data['is_opa_dmkt'] = $this->get_var('dmk1tdk4') == 't' ? 'true' : 'false';
		$data['is_npa_dmkt'] = $this->get_var('dmk1tdk5') == 't' ? 'true' : 'false';
		$data['is_ett_dmkt'] = $this->get_var('dmk1tdk6') == 't' ? 'true' : 'false';
		$data['is_lma_dmkt'] = $this->get_var('dmk1tdk7') == 't' ? 'true' : 'false';
		$data['is_krikotiro_dmkt'] = $this->get_var('dmk1tdk8') == 't' ? 'true' : 'false';
		$data['is_semi_fowler_dmkt'] = $this->get_var('dmk2tdk1') == 't' ? 'true' : 'false';
		$data['is_observ_dmkt'] = $this->get_var('dmk2tdk2') == 't' ? 'true' : 'false';
		$data['is_latihan_nafas_dmkt'] = $this->get_var('dmk2tdk3') == 't' ? 'true' : 'false';
		$data['is_latihan_batu_dmkt'] = $this->get_var('dmk2tdk4') == 't' ? 'true' : 'false';
		$data['is_o2_dmkt'] = $this->get_var('dmk2tdk5') == 't' ? 'true' : 'false';
		$data['ket_o2_dmkt'] = $this->get_var('ket_o2_dmkt');
		$data['is_jr_dmkt'] = $this->get_var('dmk2tdk6') == 't' ? 'true' : 'false';
		$data['is_baging_dmkt'] = $this->get_var('dmk2tdk7') == 't' ? 'true' : 'false';
		$data['is_bga_dmkt'] = $this->get_var('dmk2tdk8') == 't' ? 'true' : 'false';
		$data['is_rontgen_dmkt'] = $this->get_var('dmk2tdk9') == 't' ? 'true' : 'false';
		$data['is_nebulizer_dmkt'] = $this->get_var('dmk2tdk10') == 't' ? 'true' : 'false';
		$data['ket_nebulizer_dmkt'] = $this->get_var('ket_nebulizer_dmkt');
		$data['is_obat_dmkt2'] = $this->get_var('dmk2tdk11') == 't' ? 'true' : 'false';
		$data['ket_obat_dmkt2'] = $this->get_var('ket_obat_dmkt2');
		$data['is_ttv_dmkt'] = $this->get_var('dmk3tdk1') == 't' ? 'true' : 'false';
		$data['is_cpr_dmkt'] = $this->get_var('dmk3tdk2') == 't' ? 'true' : 'false';
		$data['is_defibrilisasi_dmkt'] = $this->get_var('dmk3tdk3') == 't' ? 'true' : 'false';
		$data['is_kon_pendarahan_dmkt'] = $this->get_var('dmk3tdk4') == 't' ? 'true' : 'false';
		$data['is_pasang_infus_dmkt'] = $this->get_var('dmk3tdk5') == 't' ? 'true' : 'false';
		$data['ket_pasang_infus_dmkt'] = $this->get_var('ket_pasang_infus_dmkt');
		$data['is_monitorio_dmkt'] = $this->get_var('dmk3tdk6') == 't' ? 'true' : 'false';
		$data['is_monitor_infus_dmkt'] = $this->get_var('dmk3tdk7') == 't' ? 'true' : 'false';
		$data['is_ngt_dmkt'] = $this->get_var('dmk3tdk8') == 't' ? 'true' : 'false';
		$data['is_ekg_dmkt'] = $this->get_var('dmk3tdk9') == 't' ? 'true' : 'false';
		$data['is_px_lab_dmkt'] = $this->get_var('dmk3tdk10') == 't' ? 'true' : 'false';
		$data['ket_px_lab_dmkt'] = $this->get_var('ket_px_lab_dmkt');
		$data['is_obat_dmkt3'] = $this->get_var('dmk3tdk11') == 't' ? 'true' : 'false';
		$data['ket_obat_dmkt3'] = $this->get_var('ket_obat_dmkt3');
		$data['ket_lainnya_dmkt4'] = $this->get_var('ket_lainnya_dmkt4');
		$data['ket_respon_dmkr1'] = $this->get_var('ket_respon_dmkr1');
		$data['ket_respon_dmkr2'] = $this->get_var('ket_respon_dmkr2');
		$data['ket_respon_dmkr3'] = $this->get_var('ket_respon_dmkr3');
		$data['ket_respon_dmkr4'] = $this->get_var('ket_respon_dmkr4');

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_nurse_pengkajian WHERE 1=2" : "SELECT * FROM patient_igd_nurse_pengkajian WHERE regpid= ".$regpid."" ;
		$rs=$base->dbQuery($sql);
		$ok = ($mode == 'insert') ? $base->dbQuery($base->db->getInsertSQL($rs,$data)) : $base->dbQuery($base->db->getUpdateSQL($rs,$data));

		if(!$ok || $base->db->debug) 
		{
			$errmsg = ($base->db->debug) ? 'DEBUG' : $base->db->errormsg();
			$base->db->rollBackTrans();
			//die($errmsg);
		}

		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=perawat_pengkajian&regpid=".$regpid."&pid=".$pid."&page=pengkajianpasien');</script>");
	}/*}}}*/
  
	function sub_dokter_pengkajian($base)/*{{{*/
	{
		// $base->db->debug=true;
		$print = $this->get_var("print");
		if($print != ''){$tpl = $base->_get_tpl('igd_dokter_pengkajian2_print.html');}
		else{$tpl = $base->_get_tpl('igd_dokter_pengkajian2.html');}
		$d = new dateparse;
		$regpid 	= $this->get_var('regpid',0);
		$pid 		= $this->get_var('pid');
		$login_id 	= $_SESSION['userdata']->pid ;
		$tpl->defineDynamicBlock(array('notes1','notes2'));
		
		$sql = "SELECT * from patient_igd_doctor_pengkajian where regpid = $regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF){
			$mode = 'insert';
			$tpl->assign(array('notes1'=>'','notes2'=>''));
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_doctor_pengkajian'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;			
		}
		else{$mode = 'edit';}

		
		if($mode == 'edit'){
			$sql_notes1 = "SELECT * From patient_igd_doctor_notes_pengkajian WHERE pidid=".$rs->fields['pidid'];
			$rs_notes1 = $base->dbQuery($sql_notes1);

			if($rs_notes1->EOF) $tpl->assign('notes1','');
			else{
				while(!$rs_notes1->EOF)
				{
					$tpl->assignDynamic('notes1',array(
						'VPIDNID'  => $rs_notes1->fields['pidnid'],
						'ket_keadaan_hamil'  => $rs_notes1->fields['ket_keadaan_hamil'],
						'ket_lahir_notes'  => $rs_notes1->fields['ket_lahir_notes'],
						'ket_umur_keb'  => $rs_notes1->fields['ket_umur_keb'],
						'ket_ppersalinan'  => $rs_notes1->fields['ket_ppersalinan'],
						));
					$tpl->parseConcatDynamic('notes1');
					$rs_notes1->moveNext();
				}
			}

			$sql_notes2 = "SELECT * From patient_igd_masalah_medis_pengkajian WHERE pidid=".$rs->fields['pidid'];
			$rs_notes2 = $base->dbQuery($sql_notes2);

			if($rs_notes2->EOF) $tpl->assign('notes2','');
			else{
				while(!$rs_notes2->EOF)
				{
					$tpl->assignDynamic('notes2',array(
						'VPIMMID'  => $rs_notes2->fields['pimmid'],
						'ket_masalah_medis'  => $rs_notes2->fields['ket_masalah_medis'],
						'ket_intruksi_awal'  => $rs_notes2->fields['ket_intruksi_awal'],
						));
					$tpl->parseConcatDynamic('notes2');
					$rs_notes2->moveNext();
				}
			}
		}

		$sql_dok = "SELECT nama,pid from list_dokter order by nama";
		$rs_dok = $base->dbQuery($sql_dok);
		$cb_dok = $rs_dok->getmenu2("dokter_jaga",$rs->fields['dokter_jaga'],true,false,0);

		$sql_nurse = "SELECT nama,pid from list_perawat order by nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nurse = $rs_nurse->getmenu2("perawat_jaga",$rs->fields['perawat_jaga'],true,false,0);
		$tpl->assign(array(
			'CBDOK' => $cb_dok,
			'CBNURSE' => $cb_nurse
		));
		$tpl->assign($rs->fields);
		$tpl->assign('check',$mode);
		$tpl->assign('regpid',$regpid);
		$tpl->assign('pid',$pid);
		if($mode == "edit"){
			$tpl->assign(array(
				'DISP_BTNS'			=> "style='display:none;'",
			));
		}else{
			$tpl->assign(array(
				'DISP_BTNE'			=> "style='display:none;'"
			));
			
		}

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbQuery($sqld);

		$doc_dpjp = $rs->fields['doc_dpjp'] == '' ? $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid) : $rs->fields['doc_dpjp'];

		$tpl->assign(array(
			'tanggal_ttd'		=> $rs->fields['tanggal_ttd'] == '' ? date("d-m-Y") : date_format(date_create($rs->fields['tanggal_ttd']),"d-m-Y"),
			'jam_selesai'		=> $rs->fields['jam_selesai'] == '' ? date("H:i") : $rs->fields['jam_selesai'],
			'ket_hpt'			=> $rs->fields['ket_hpt'] == '' ? '' : date_format(date_create($rs->fields['ket_hpt']),"d-m-Y"),
			'ket_hpl'			=> $rs->fields['ket_hpl'] == '' ? '' : date_format(date_create($rs->fields['ket_hpl']),"d-m-Y"),
			'VCHKPASIEN'		=> $rs->fields['info_dapat'] == 1 ? "checked":"",
			'VCHKALLOANAMNESA'		=> $rs->fields['info_dapat'] == 2 ? "checked":"",
			'VCHKTENANG'		=> $rs->fields['psikologi'] == 'tenang' ? "checked":"",
			'VCHKCEMAS'		=> $rs->fields['psikologi'] == 'cemas' ? "checked":"",
			'VCHKTAKUT'		=> $rs->fields['psikologi'] == 'takut' ? "checked":"",
			'VCHKMARAH'		=> $rs->fields['psikologi'] == 'marah' ? "checked":"",
			'VCHKSEDIH'		=> $rs->fields['psikologi'] == 'sedih' ? "checked":"",
			'VCHKKBD'		=> $rs->fields['psikologi'] == 'kbd' ? "checked":"",
			'VCHKMENIKAH'		=> $rs->fields['pernikahan'] == 'menikah' ? "checked":"",
			'VCHKBMENIKAH'		=> $rs->fields['pernikahan'] == 'bmenikah' ? "checked":"",
			'VCHKCERAI'		=> $rs->fields['pernikahan'] == 'cerai' ? "checked":"",
			'VCHKBAIK'		=> $rs->fields['hubungan_pasien'] == 'baik' ? "checked":"",
			'VCHKTBAIK'		=> $rs->fields['hubungan_pasien'] == 'tbaik' ? "checked":"",
			'VCHKSENDIRI'		=> $rs->fields['tempat_tinggal'] == 'sendiri' ? "checked":"",
			'VCHKKELUARGA'		=> $rs->fields['tempat_tinggal'] == 'keluarga' ? "checked":"",
			'VCHKLAINNYA'		=> $rs->fields['tempat_tinggal'] == 'lainnya' ? "checked":"",
			'VCHKRONTGEN'		=> $rs->fields['is_foto_rontgen'] == 't' ? "checked":"",
			'VCHKCTSCAN'		=> $rs->fields['is_ct_scan'] == 't' ? "checked":"",
			'VCHKUSG'		=> $rs->fields['is_usg'] == 't' ? "checked":"",
			'VCHKEKG'		=> $rs->fields['is_ekg'] == 't' ? "checked":"",
			'VCHKLABORAT'		=> $rs->fields['is_laborat'] == 't' ? "checked":"",
			'VCHKLPENUNJANG'		=> $rs->fields['is_lainnya_penunjang'] == 't' ? "checked":"",
			'VCHKDIRAWAT'		=> $rs->fields['tdk_lanjut'] == '1' ? "checked":"",
			'VCHKIRIN'		=> $rs->fields['is_ir'] == '1' ? "checked":"",
			'VCHKICU'		=> $rs->fields['tempat_ir1'] == '1' ? "checked":"",
			'VCHKPICU'		=> $rs->fields['tempat_ir1'] == '2' ? "checked":"",
			'VCHKNICU'		=> $rs->fields['tempat_ir1'] == '3' ? "checked":"",
			'VCHKHCU'		=> $rs->fields['tempat_ir1'] == '4' ? "checked":"",
			'VCHKIRNA'		=> $rs->fields['is_ir'] == '2' ? "checked":"",
			'VCHKDIRUJUK'		=> $rs->fields['tdk_lanjut'] == '2' ? "checked":"",
			'VCHKPENUH'		=> $rs->fields['alasa_rujuk'] == '1' ? "checked":"",
			'VCHKFASILITAS'		=> $rs->fields['alasa_rujuk'] == '2' ? "checked":"",
			'VCHKPERMINTAAN'		=> $rs->fields['alasa_rujuk'] == '3' ? "checked":"",
			'VCHKLAINNYAA'		=> $rs->fields['alasa_rujuk'] == '4' ? "checked":"",
			'VCHKDIPULANGKAN'		=> $rs->fields['tdk_lanjut'] == '3' ? "checked":"",
			'VCHKKONTROL'		=> $rs->fields['is_kontrol'] == 't' ? "checked":"",
			'VCHKPULANGP'		=> $rs->fields['tdk_lanjut'] == '4' ? "checked":"",
			'VCHKBIAYA'		=> $rs->fields['alasan_paksa'] == '1' ? "checked":"",
			'VCHKKONDISIPAS'		=> $rs->fields['alasan_paksa'] == '2' ? "checked":"",
			'VCHKRUMAH'		=> $rs->fields['alasan_paksa'] == '3' ? "checked":"",
			'VCHKLAINNYAPULANGP'		=> $rs->fields['alasan_paksa'] == '4' ? "checked":"",
			'VCHKOPERASI'		=> $rs->fields['tdk_lanjut'] == '5' ? "checked":"",
			'VCHKEDUPAS'		=> $rs->fields['edukasi_pasien'] == '1' ? "checked":"",
			'VCHKEDUKEL'		=> $rs->fields['edukasi_pasien'] == '2' ? "checked":"",
			'VCHKTIDAKEDU'		=> $rs->fields['edukasi_pasien'] == '3' ? "checked":"",
			'VCHKSTABIL'		=> $rs->fields['kesimpulan'] == '1' ? "checked":"",
			'VCHKPERBAIKAN'		=> $rs->fields['kesimpulan_stabil'] == '1' ? "checked":"",
			'VCHKPERBURUKAN'		=> $rs->fields['kesimpulan_stabil'] == '2' ? "checked":"",
			'VCHKDOE'		=> $rs->fields['kesimpulan'] == '2' ? "checked":"",
			'VCHKDOA'		=> $rs->fields['kesimpulan'] == '3' ? "checked":"",
			'CBDPJP'		=> $rsd->getMenu2('doc_dpjp', $doc_dpjp, true, false, 0, 'class="textbox" id="doc_dpjp"'),
		));
		

		if($print != ''){
			$sql_per = "SELECT a.*, b.*, AGE(a.date_birth) AS age from person a, regpatient b where a.pid = ".$pid." and b.regpid = ".$regpid." ";
			$rs_per = $base->dbQuery($sql_per);
			 $search  = array('years', 'mons', 'days');
	        $replace = array('Tahun', 'Bulan', 'Hari');
	        $subject = $rs_per->fields['age'];
	        $umur    = str_replace($search, $replace, $subject);
			$nohp = $rs_per->fields['ph_code']."-".$rs_per->fields['ph_nr1']." / ".$rs_per->fields['mobile_nr1'];
			if($rs_per->fields['sex'] == 'm'){$jenkel = "Laki - laki";}
			else{$jenkel = "Perempuan";}
			$tpl->assign(array(
				'NAMAPAS'		=> $rs_per->fields['name_real'],
				'NORM'			=> $this->get_medical_record_id($rs_per->fields('pid')),
				'TGLLAHIR'		=> date_format(date_create($rs_per->fields['date_birth']),"d M Y")." / ".$umur,
				'VPETUGAS'		=> $base->dbGetOne("select name_real from person where pid = ".$rs->fields['modify_id']." "),
				'TGLMASUK'		=> $d->dbtstamp2string($rs_per->fields['reg_date']),
				'TGLKELUAR'		=> $d->dbtstamp2string($rs_per->fields['discharge_date']),
				'VTGLBUAT'		=> date_format(date_create($rs->fields['modify_time']),"d M Y"),
				'VJAMBUAT'		=> date_format(date_create($rs->fields['modify_time']),"H:i:s"),
			));
		}
				
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_dokter_pengkajian($base)/*}}}*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug=true;

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('check');

		echo"<hr>".$mode."<hr>";
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$login_id 	= $_SESSION['userdata']->pid ;

		if($mode == 'insert'){
			$data['create_id'] = $login_id;
		}
		echo "<hr>".$this->get_var('ket_hpt')."<hr>";
		$data['regpid'] = $this->get_var('regpid');
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $login_id;
		$data['info_dapat'] = $this->get_var('info_dapat');
		$data['nama_hubungan'] = $this->get_var('nama_hubungan');
		$data['hubungan'] = $this->get_var('hubungan');
		$data['ket_pengkajian_primer_a'] = $this->get_var('ket_pengkajian_primer_a');
		$data['ket_pengkajian_primer_b'] = $this->get_var('ket_pengkajian_primer_b');
		$data['ket_pengkajian_primer_c'] = $this->get_var('ket_pengkajian_primer_c');
		$data['ket_pengkajian_primer_d'] = $this->get_var('ket_pengkajian_primer_d');
		$data['ket_keluhan_utama'] = $this->get_var('ket_keluhan_utama');
		$data['ket_riwayat_penyakit_si'] = $this->get_var('ket_riwayat_penyakit_si');
		$data['ket_riwayat_penyakit_d'] = $this->get_var('ket_riwayat_penyakit_d');
		$data['ket_obat_konsumsi_si'] = $this->get_var('ket_obat_konsumsi_si');
		$data['psikologi'] = $this->get_var('psikologi');
		$data['pernikahan'] = $this->get_var('pernikahan');
		$data['hubungan_pasien'] = $this->get_var('hubungan_pasien');
		$data['tempat_tinggal'] = $this->get_var('tempat_tinggal');
		$data['ket_rumah_lainnya'] = $this->get_var('ket_rumah_lainnya');
		$data['ket_pekerjaan'] = $this->get_var('ket_pekerjaan');
		$data['ket_anakke'] = $this->get_var('ket_anakke');
		$data['ket_dari'] = $this->get_var('ket_dari');
		$data['ket_lahir'] = $this->get_var('ket_lahir');
		$data['ket_ditolong'] = $this->get_var('ket_ditolong');
		$data['ket_bblahir'] = $this->get_var('ket_bblahir');
		$data['ket_pb'] = $this->get_var('ket_pb');
		$data['ket_pos_natal'] = $this->get_var('ket_pos_natal');
		$data['ket_vaksinasi'] = $this->get_var('ket_vaksinasi');
		$data['ket_lainnya_pediatrik'] = $this->get_var('ket_lainnya_pediatrik');
		$data['ket_ckkg'] = $this->get_var('ket_ckkg');
		$data['ket_ckkp'] = $this->get_var('ket_ckkp');
		$data['ket_ckka'] = $this->get_var('ket_ckka');
		$data['ket_hpt'] = $this->get_var('ket_hpt');
		$data['ket_hpl'] = $this->get_var('ket_hpl');
		$data['ket_anc'] = $this->get_var('ket_anc');
		$data['ket_keadaan_umum'] = $this->get_var('ket_keadaan_umum');
		$data['ket_kulit'] = $this->get_var('ket_kulit');
		$data['ket_kepala_leher'] = $this->get_var('ket_kepala_leher');
		$data['ket_dada'] = $this->get_var('ket_dada');
		$data['ket_jantung'] = $this->get_var('ket_jantung');
		$data['ket_paru'] = $this->get_var('ket_paru');
		$data['ket_abdomen'] = $this->get_var('ket_abdomen');
		$data['ket_genitalia'] = $this->get_var('ket_genitalia');
		$data['ket_anggota_gerak'] = $this->get_var('ket_anggota_gerak');
		$data['ket_lainnya_fisik'] = $this->get_var('ket_lainnya_fisik');
		$data['ket_status_lokalis'] = $this->get_var('ket_status_lokalis');
		$data['is_foto_rontgen'] = $this->get_var('is_foto_rontgen') == 't' ? 'true' : 'false';
		$data['foto_rontgen1'] = $this->get_var('foto_rontgen1');
		$data['foto_rontgen2'] = $this->get_var('foto_rontgen2');
		$data['is_ct_scan'] = $this->get_var('is_ct_scan') == 't' ? 'true' : 'false';
		$data['hasil_ct_scan'] = $this->get_var('hasil_ct_scan');
		$data['is_usg'] = $this->get_var('is_usg') == 't' ? 'true' : 'false';
		$data['hasil_usg'] = $this->get_var('hasil_usg');
		$data['is_ekg'] = $this->get_var('is_ekg') == 't' ? 'true' : 'false';
		$data['hasil_ekg'] = $this->get_var('hasil_ekg');
		$data['is_laborat'] = $this->get_var('is_laborat') == 't' ? 'true' : 'false';
		$data['hasil_laborat'] = $this->get_var('hasil_laborat');
		$data['is_lainnya_penunjang'] = $this->get_var('is_lainnya_penunjang') == 't' ? 'true' : 'false';
		$data['hasil_lainnya_penunjang'] = $this->get_var('hasil_lainnya_penunjang');
		$data['ket_informasi_tambahan'] = $this->get_var('ket_informasi_tambahan');
		$data['ket_diagnosa_sementara'] = $this->get_var('ket_diagnosa_sementara');
		$data['tdk_lanjut'] = $this->get_var('tdk_lanjut');
		$data['is_ir'] = $this->get_var('is_ir');
		$data['tempat_ir1'] = $this->get_var('tempat_ir1');
		$data['dpjp1'] = $this->get_var('dpjp1');
		$data['ket_irna'] = $this->get_var('ket_irna');
		$data['dpjp2'] = $this->get_var('dpjp2');
		$data['rujuk_ke'] = $this->get_var('rujuk_ke');
		$data['alasa_rujuk'] = $this->get_var('alasa_rujuk');
		$data['ket_lainnya_alasan'] = $this->get_var('ket_lainnya_alasan');
		$data['is_kontrol'] = $this->get_var('is_kontrol') == 't' ? 'true' : 'false';
		$data['ket_kontrol'] = $this->get_var('ket_kontrol');
		$data['alasan_paksa'] = $this->get_var('alasan_paksa');
		$data['ket_lainnya_pulangp'] = $this->get_var('ket_lainnya_pulangp');
		$data['edukasi_pasien'] = $this->get_var('edukasi_pasien');
		$data['ket_nama_kel'] = $this->get_var('ket_nama_kel');
		$data['ket_hubungan_edu'] = $this->get_var('ket_hubungan_edu');
		$data['ket_tidak_edu'] = $this->get_var('ket_tidak_edu');
		$data['gcs_e'] = $this->get_var('gcs_e');
		$data['gcs_m'] = $this->get_var('gcs_m');
		$data['gcs_v'] = $this->get_var('gcs_v');
		$data['gds'] = $this->get_var('gds');
		$data['spo2'] = $this->get_var('spo2');
		$data['td'] = $this->get_var('td');
		$data['rr'] = $this->get_var('rr');
		$data['hr'] = $this->get_var('hr');
		$data['suhu'] = $this->get_var('suhu');
		$data['kesimpulan'] = $this->get_var('kesimpulan');
		$data['kesimpulan_stabil'] = $this->get_var('kesimpulan_stabil');
		$data['tanggal_ttd'] = $this->get_var('tanggal_ttd');
		$data['jam_selesai'] = $this->get_var('jam_selesai');
		$data['dokter_jaga'] = $this->get_var('dokter_jaga');
		$data['perawat_jaga'] = $this->get_var('perawat_jaga');
		$data['doc_dpjp'] = $this->get_var('doc_dpjp');
		
		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_doctor_pengkajian WHERE 1=2" : "SELECT * FROM patient_igd_doctor_pengkajian WHERE regpid= ".$regpid."" ;
		$rs=$base->dbQuery($sql);
		$ok = ($mode == 'insert') ? $base->dbQuery($base->db->getInsertSQL($rs,$data)) : $base->dbQuery($base->db->getUpdateSQL($rs,$data));

		if(!$ok || $base->db->debug) 
		{
			$errmsg = ($base->db->debug) ? 'DEBUG' : $base->db->errormsg();
			$base->db->rollBackTrans();
			//die($errmsg);
		}

		$add_notes1 = $this->get_var('add_notes1',array());
		if(count($add_notes1))
		{
			//$do_date = $this->get_var('do_date',array());
			$ket_keadaan_hamil = $this->get_var('ket_keadaan_hamil',array());
			$ket_lahir_notes = $this->get_var('ket_lahir_notes',array());
			$ket_umur_keb = $this->get_var('ket_umur_keb',array());
			$ket_ppersalinan = $this->get_var('ket_ppersalinan',array());
			$x = 0;
			foreach($add_notes1 as $row => $val)
			{
				$notes1['ket_keadaan_hamil'] = $ket_keadaan_hamil[$x];
				$notes1['ket_lahir_notes'] = $ket_lahir_notes[$x];
				$notes1['ket_umur_keb'] = $ket_umur_keb[$x];
				$notes1['ket_ppersalinan'] = $ket_ppersalinan[$x];
				$notes1['pidid'] = ($mode == 'insert') ? $base->dbGetOne("SELECT currval('patient_igd_doctor_pengkajian_pidid_seq')") : $base->dbGetOne("SELECT pidid FROM patient_igd_doctor_pengkajian WHERE regpid= ".$regpid."");
				//echo "<hr>".$notes1['ket_keadaan_hamil']."<hr>";
				if($val == 'add')
				{
					$notes1['create_id'] = $_SESSION['userdata']->pid;	
				}

				$notes1['modify_id'] = $_SESSION['userdata']->pid;

				$sql = ($val == 'add') ? "SELECT * FROM patient_igd_doctor_notes_pengkajian WHERE 1=2" : "SELECT * FROM patient_igd_doctor_notes_pengkajian WHERE pidnid=$val";
				$rs2 = $base->dbQuery($sql);
				$sqli = ($val == 'add') ? $base->db->getInsertSQL($rs2,$notes1) : $base->db->getUpdateSQL($rs2,$notes1);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
			
		}

		$add_notes2 = $this->get_var('add_notes2',array());
		if(count($add_notes2))
		{
			$ket_masalah_medis = $this->get_var('ket_masalah_medis',array());
			$ket_intruksi_awal = $this->get_var('ket_intruksi_awal',array());
			$x = 0;
			foreach($add_notes2 as $row => $val)
			{
				$notes2['ket_masalah_medis'] = $ket_masalah_medis[$x];
				$notes2['ket_intruksi_awal'] = $ket_intruksi_awal[$x];
				$notes2['pidid'] = ($mode == 'insert') ? $base->dbGetOne("SELECT currval('patient_igd_doctor_pengkajian_pidid_seq')") : $base->dbGetOne("SELECT pidid FROM patient_igd_doctor_pengkajian WHERE regpid= ".$regpid."");
				echo "<hr>".$base->dbGetOne("SELECT pidid FROM patient_igd_doctor_pengkajian WHERE regpid= ".$regpid."")."<hr>";
				if($val == 'add')
				{
					$notes2['create_id'] = $_SESSION['userdata']->pid;	
				}

				$notes2['modify_id'] = $_SESSION['userdata']->pid;

				$sql = ($val == 'add') ? "SELECT * FROM patient_igd_masalah_medis_pengkajian WHERE 1=2" : "SELECT * FROM patient_igd_masalah_medis_pengkajian WHERE pimmid=$val";
				$rs2 = $base->dbQuery($sql);
				$sqli = ($val == 'add') ? $base->db->getInsertSQL($rs2,$notes2) : $base->db->getUpdateSQL($rs2,$notes2);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
			
		}

		if($ok){
		  #die("<script>window.location.replace('?mod=igd_pengkajian&cmd=dokter_pengkajian&regpid=".$regpid."&page=pengkajianpasien');</script>");
		  die("<script>window.location.replace('?mod=igd_pengkajian&cmd=dokter_pengkajian&regpid=".$regpid."&pid=".$pid."&page=pengkajianpasien');</script>");
		}
	}/*}}}*/

	function sub_observasi_pengkajian($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('igd_observasi_pengkajian2.html');

		$tpl->defineDynamicBlock('notes');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$sql = "SELECT * from patient_igd_observasi_pengkajian where regpid = $regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF){
			$mode = 'insert';
			$tpl->assign(array('notes'=>''));
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_observasi_pengkajian'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;			
		}
		else{$mode = 'edit';}

		$tpl->assign('check',$mode);
		//$tpl->assignDynamic('notes',array('VNOW'	=> 'now()'));
		if($mode == "edit"){
			$tpl->assign(array(
				'DISP_BTNS'			=> "style='display:none;'"
			));
			$sql_notes1 = "SELECT * From patient_igd_observasi_notes_pengkajian WHERE pioid=".$rs->fields['pioid'];
			$rs_notes1 = $base->dbQuery($sql_notes1);

			if($rs_notes1->EOF) $tpl->assign('notes','');
			else{
				while(!$rs_notes1->EOF)
				{
					$tpl->assignDynamic('notes',array(
						'VPIONID'  		=> $rs_notes1->fields['pionid'],
						'VDO_DATE'		=> date_format(date_create($rs_notes1->fields['do_date']),"d-m-Y"),
						'VDO_TIME'		=> date_format(date_create($rs_notes1->fields['do_time']),"H:i"),
						'obat'			=> $rs_notes1->fields['obat'],
						'ekg'			=> $rs_notes1->fields['ekg'],
						'dc'			=> $rs_notes1->fields['dc'],
						'td'			=> $rs_notes1->fields['td'],
						'hr'			=> $rs_notes1->fields['hr'],
						'rr'			=> $rs_notes1->fields['rr'],
						'suhu'			=> $rs_notes1->fields['suhu'],
						'spo2'			=> $rs_notes1->fields['spo2'],
						'urine'			=> $rs_notes1->fields['urine'],
						'mutah'			=> $rs_notes1->fields['mutah'],
						'pendarahan'	=> $rs_notes1->fields['pendarahan'],
						));
					$tpl->parseConcatDynamic('notes');
					$rs_notes1->moveNext();
				}
			}
		}else{
			$tpl->assign(array(
				
				'DISP_BTNE'			=> "style='display:none;'"
			));
		}

		$sql_dok = "SELECT nama,pid from list_dokter order by nama";
		$rs_dok = $base->dbQuery($sql_dok);
		$cb_dok = $rs_dok->getmenu2("dokter_observasi",$rs->fields['dokter_observasi'],true,false,0);

		$sql_nurse = "SELECT nama,pid from list_perawat order by nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nurse = $rs_nurse->getmenu2("perawat_observasi",$rs->fields['perawat_observasi'],true,false,0);

		$tpl->assign($rs->fields);

			$tpl->assign(array(
				'CBDOK' => $cb_dok,
				'CBNUR' => $cb_nurse,
			));
		
		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'VCHKOPA' 		=> $rs->fields['alat_bantu_nafas'] == "opa" ? "checked" : "",
			'VCHKNPA' 		=> $rs->fields['alat_bantu_nafas'] == "npa" ? "checked" : "",
			'VCHKETT' 		=> $rs->fields['alat_bantu_nafas'] == "ett" ? "checked" : "",
			'VCHKLMA' 		=> $rs->fields['alat_bantu_nafas'] == "lma" ? "checked" : "",
			'VCHKSTOMA' 		=> $rs->fields['alat_bantu_nafas'] == "stoma" ? "checked" : "",
			'VCHKO2' 		=> $rs->fields['alat_bantu_pernafas'] == "o2" ? "checked" : "",
			'VCHKSM' 		=> $rs->fields['alat_bantu_pernafas'] == "sm" ? "checked" : "",
			'VCHKNRM' 		=> $rs->fields['alat_bantu_pernafas'] == "nrm" ? "checked" : "",
			'VCHKHB' 		=> $rs->fields['alat_bantu_pernafas'] == "hb" ? "checked" : "",
			'VCHKJR' 		=> $rs->fields['alat_bantu_pernafas'] == "jr" ? "checked" : "",
			'VCHKAMBU' 		=> $rs->fields['alat_bantu_pernafas'] == "ambu" ? "checked" : "",
			'VCHKVENTILATOR' 		=> $rs->fields['alat_bantu_pernafas'] == "ventilator" ? "checked" : "",
			'SID'=>MYSID,
			'VNOW'	=> date('Y-m-d'),
			));
				
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_observasi_pengkajian($base)/*{{{*/
	{
		//$base->db->debug=true;

		$regpid = $this->get_var('regpid');
		$mode = $this->get_var('check');

		echo"<hr>".$mode."<hr>";
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$login_id 	= $_SESSION['userdata']->pid ;

		if($mode == 'insert'){
			$data['create_id'] = $login_id;
			$newpioid = $base->dbGetOne("select nextval('patient_igd_observasi_pengkajian_pioid_seq')");
			$record['pioid'] 	  			= $newpioid;
		}

		$data['regpid'] = $this->get_var('regpid');
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $login_id;
		$data['ket_pengkajian_primer_ao'] = $this->get_var('ket_pengkajian_primer_ao');
		$data['ket_pengkajian_primer_bo'] = $this->get_var('ket_pengkajian_primer_bo');
		$data['ket_pengkajian_primer_co'] = $this->get_var('ket_pengkajian_primer_co');
		$data['ket_pengkajian_primer_do'] = $this->get_var('ket_pengkajian_primer_do');
		$data['gcs_eo'] = $this->get_var('gcs_eo');
		$data['gcs_mo'] = $this->get_var('gcs_mo');
		$data['gcs_vo'] = $this->get_var('gcs_vo');
		$data['alat_bantu_nafas'] = $this->get_var('alat_bantu_nafas');
		$data['alat_bantu_pernafas'] = $this->get_var('alat_bantu_pernafas');
		$data['ket_o2'] = $this->get_var('ket_o2');
	  	$data['ket_sm'] = $this->get_var('ket_sm'); 
	  	$data['ket_nrm'] = $this->get_var('ket_nrm'); 
	 	$data['ket_hb'] = $this->get_var('ket_hb'); 
	  	$data['ket_jr'] = $this->get_var('ket_jr'); 
	  	$data['dokter_observasi'] = $this->get_var('dokter_observasi'); 
	  	$data['perawat_observasi'] = $this->get_var('perawat_observasi'); 

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_observasi_pengkajian WHERE 1=2" : "SELECT * FROM patient_igd_observasi_pengkajian WHERE regpid= ".$regpid."" ;
		$rs=$base->dbQuery($sql);
		$ok = ($mode == 'insert') ? $base->dbQuery($base->db->getInsertSQL($rs,$data)) : $base->dbQuery($base->db->getUpdateSQL($rs,$data));

		if(!$ok || $base->db->debug) 
		{
			$errmsg = ($base->db->debug) ? 'DEBUG' : $base->db->errormsg();
			$base->db->rollBackTrans();
			//die($errmsg);
		}

		$add_notes1 = $this->get_var('add_notes',array());
		if(count($add_notes1))
		{
			//$do_date = $this->get_var('do_date',array());
			$pioid			= $this->get_var('pioid',array());
			$do_date		= $this->get_var('do_date',array());
			$do_time		= $this->get_var('do_time',array());
			$obat			= $this->get_var('obat',array());
			$ekg			= $this->get_var('ekg',array());
			$dc				= $this->get_var('dc',array());
			$td				= $this->get_var('td',array());
			$hr				= $this->get_var('hr',array());
			$rr				= $this->get_var('rr',array());
			$suhu			= $this->get_var('suhu',array());
			$spo2			= $this->get_var('spo2',array());
			$urine			= $this->get_var('urine',array());
			$mutah			= $this->get_var('mutah',array());
			$pendarahan		= $this->get_var('pendarahan',array());
			$x = 0;
			foreach($add_notes1 as $row => $val)
			{
				$notes1['do_date'] = $do_date[$x];
				$notes1['do_time'] = $do_time[$x];
				$notes1['obat'] = $obat[$x];
				$notes1['ekg'] = $ekg[$x];
				$notes1['dc'] = $dc[$x];
				$notes1['td'] = $td[$x];
				$notes1['hr'] = $hr[$x];
				$notes1['rr'] = $rr[$x];
				$notes1['suhu'] = $suhu[$x];
				$notes1['spo2'] = $spo2[$x];
				$notes1['urine'] = $urine[$x];
				$notes1['mutah'] = $mutah[$x];
				$notes1['pendarahan'] = $pendarahan[$x];
				$notes1['pioid'] = ($mode == 'insert') ? $base->dbGetOne("SELECT currval('patient_igd_observasi_pengkajian_pioid_seq')") : $base->dbGetOne("SELECT pioid FROM patient_igd_observasi_pengkajian WHERE regpid= ".$regpid."");
				//echo "<hr>".$notes1['ket_keadaan_hamil']."<hr>";
				if($val == 'add')
				{
					$notes1['create_id'] = $_SESSION['userdata']->pid;
				}

				$notes1['modify_id'] = $_SESSION['userdata']->pid;
				$notes1['modify_time'] = 'now()';
				$sql = ($val == 'add') ? "SELECT * FROM patient_igd_observasi_notes_pengkajian WHERE 1=2" : "SELECT * FROM patient_igd_observasi_notes_pengkajian WHERE pionid=$val";
				$rs2 = $base->dbQuery($sql);
				$sqli = ($val == 'add') ? $base->db->getInsertSQL($rs2,$notes1) : $base->db->getUpdateSQL($rs2,$notes1);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
			
		}

		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=observasi_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}/*{{{*/

	function sub_igd_pengkajian_menu_sub($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('igd_pengkajian_menu_dokter.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($page=='soap') $current_soap='class=current';
		if($page=='pengkajianpasien') $current_pasien='class=current';
	    if($page=='humpty_dumpty') $current_humpty_dumpty='class=current';

	    if($cmd == 'dokter_pengkajian' || $cmd == 'dokter_pengkajian2'){
	    	$href='<li><a href="?mod=igd_pengkajian&cmd=dokter_pengkajian&regpid='.$regpid.'&pid='.$pid.'&page=pengkajianpasien&'.MYSID.'" '.$current_pasien.'>PENGKAJIAN PASIEN</a></li>
	    	<li><a href="?mod=igd_pengkajian&cmd=dokter_pengkajian2&regpid='.$regpid.'&pid='.$pid.'&page=soap&'.MYSID.'" '.$current_soap.'>SOAP</a></li>';
	    }
	    if($cmd == 'perawat_pengkajian' || $cmd == 'perawat_pengkajian2' || $cmd == 'humpty_dumpty'){
	    	$href='<li><a href="?mod=igd_pengkajian&cmd=perawat_pengkajian&regpid='.$regpid.'&pid='.$pid.'&page=pengkajianpasien&'.MYSID.'" '.$current_pasien.'>PENGKAJIAN PASIEN</a></li>
		<li><a href="?mod=igd_pengkajian&cmd=humpty_dumpty&regpid='.$regpid.'&pid='.$pid.'&page=humpty_dumpty&'.MYSID.'" '.$current_humpty_dumpty.'>HUMPTY DUMPTY (ANAK / DEWASA)</a></li>
	    	<li><a href="?mod=igd_pengkajian&cmd=perawat_pengkajian2&regpid='.$regpid.'&pid='.$pid.'&page=soap&'.MYSID.'" '.$current_soap.'>SOAP</a></li>';
	    }

	    $tpl->assign(array(
	        'HREF' => $href,
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/

  	function sub_input_pengkajian ($base) /*{{{*/
	{
		$print = $this->get_var('print');

		if ($print != '') $tpl = $base->_get_tpl('igd_pengkajian2_print.html');
		else $tpl = $base->_get_tpl('igd_pengkajian2.html');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$alid = $this->get_var('alid');

		$sql = "SELECT * FROM patient_igd_triage_pengkajian WHERE regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		$d = new dateparse;
		if($rs->EOF){
			$mode = 'insert';
			$tpl->assign(array('notes'=>''));
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_triage_pengkajian'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;			
		}
		else{$mode = 'edit';}

		$tpl->assign('check',$mode);
		if($mode == "edit"){
			$tpl->assign(array(
				'DISP_BTNS'			=> "style='display:none;'"
			));
		}else{
			$tpl->assign(array(
				'DISP_BTNE'			=> "style='display:none;'"
			));
		}
		$tpl->assign($rs->fields);

		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'VALID'=>$alid,
			'SID'=>MYSID,
			'VENTRY_BY'=>($mode == 'edit') ? ucfirst($base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['modify_id'])) : '',
			'VCHKOBSTRUKSI'		=>($rs->fields['obstruksi']=='t') ? 'checked="checked"' : "",
			'VCHKPATENK'		=>($rs->fields['paten_kuning']=='t') ? 'checked="checked"' : "",
			'VCHKPATENH'		=>($rs->fields['paten_hijau']=='t') ? 'checked="checked"' : "",
			'VCHKDOA'			=>($rs->fields['doa']=='t') ? 'checked="checked"' : "",
			'VCHKHNAFAS'			=>($rs->fields['henti_nafas']=='t') ? 'checked="checked"' : "",
			'VCHKHNAFASLT'			=>($rs->fields['nafas_lt']=='t') ? 'checked="checked"' : "",
			'VCHKHNAFASGR'			=>($rs->fields['nafas_ge']=='t') ? 'checked="checked"' : "",
			'VCHKHSIANOSIS'			=>($rs->fields['sianosis']=='t') ? 'checked="checked"' : "",
			'VCHKNAFASGT'			=>($rs->fields['nafas_gt']=='t') ? 'checked="checked"' : "",
			'VCHKMENGI'			=>($rs->fields['suara_mengi']=='t') ? 'checked="checked"' : "",
			'VCHKNORMALH'			=>($rs->fields['normal_hijau']=='t') ? 'checked="checked"' : "",
			'VCHKHJANTUNG'			=>($rs->fields['henti_jantung']=='t') ? 'checked="checked"' : "",
			'VCHKHNADIL'			=>($rs->fields['nadi_lemah']=='t') ? 'checked="checked"' : "",
			'VCHKHPUCAT'			=>($rs->fields['pucat']=='t') ? 'checked="checked"' : "",
			'VCHKHAKRALD'			=>($rs->fields['akral_d']=='t') ? 'checked="checked"' : "",
			'VCHKCRTGT'			=>($rs->fields['crt_gt']=='t') ? 'checked="checked"' : "",
			'VCHKNADILT'			=>($rs->fields['nadi_lt']=='t') ? 'checked="checked"' : "",
			'VCHKNADIGT'			=>($rs->fields['nadi_gt']=='t') ? 'checked="checked"' : "",
			'VCHKNADISDK'			=>($rs->fields['nafas_sdk']=='t') ? 'checked="checked"' : "",
			'VCHKSISTOLGT'			=>($rs->fields['sistol_gt']=='t') ? 'checked="checked"' : "",
			'VCHKDIASTOLGT'			=>($rs->fields['diastol_gt']=='t') ? 'checked="checked"' : "",
			'VCHKCRTLT'			=>($rs->fields['crt_lt']=='t') ? 'checked="checked"' : "",
			'VCHKHAKRALHK'			=>($rs->fields['akral_hk']=='t') ? 'checked="checked"' : "",
			'VCHKNADISDH'			=>($rs->fields['nafas_sdh']=='t') ? 'checked="checked"' : "",
			'VCHKTDN'			=>($rs->fields['td_normal']=='t') ? 'checked="checked"' : "",
			'VCHKHAKRALHH'			=>($rs->fields['akral_hh']=='t') ? 'checked="checked"' : "",
			'VCHKLT9'			=>($rs->fields['gcs_lt9']=='t') ? 'checked="checked"' : "",
			'VCHK9SD14'			=>($rs->fields['gcs_9sd14']=='t') ? 'checked="checked"' : "",
			'VCHK15'			=>($rs->fields['gcs_15']=='t') ? 'checked="checked"' : "",
			'VCHKNYERISB'			=>($rs->fields['nyeri_sb']=='t') ? 'checked="checked"' : "",
			'VCHKNYERITR'			=>($rs->fields['nyeri_tr']=='t') ? 'checked="checked"' : "",
			'VCHKMENTALTK'			=>($rs->fields['mental_tk']=='t') ? 'checked="checked"' : "",
			'VCHKMENTALK'			=>($rs->fields['mental_k']=='t') ? 'checked="checked"' : "",
			'VCHKRUJUK'			=>($rs->fields['rujuk_suspek']=='t') ? 'checked="checked"' : "",
			'VCHKTNULAR'			=>($rs->fields['tidak_nular']=='t') ? 'checked="checked"' : "",
			'VCHKPRESUSITASI'			=>($rs->fields['diteruskan_kpd_resusitasi']=='p_resusitasi') ? 'checked="checked"' : "",
			'VCHKANAK'			=>($rs->fields['diteruskan_kpd']=='anak') ? 'checked="checked"' : "",
			'VCHKEIDANAN'			=>($rs->fields['diteruskan_kpd']=='kebidanan') ? 'checked="checked"' : "",
			'VCHKBEDAH'			=>($rs->fields['diteruskan_kpd']=='bedah') ? 'checked="checked"' : "",
			'VCHKSYARAF'			=>($rs->fields['diteruskan_kpd']=='syaraf') ? 'checked="checked"' : "",
			'VCHKPD'			=>($rs->fields['diteruskan_kpd']=='penyakit_dalam') ? 'checked="checked"' : "",
			'VCHKUMUM'			=>($rs->fields['diteruskan_kpd']=='umum') ? 'checked="checked"' : "",
			'VCHKJANTUNG'			=>($rs->fields['diteruskan_kpd']=='jantung') ? 'checked="checked"' : "",
			'VCHKLAINNYA'			=>($rs->fields['diteruskan_kpd']=='lainnya') ? 'checked="checked"' : "",
			'VCHKISOLASI'			=>($rs->fields['isolasi']=='isolasi') ? 'checked="checked"' : "",
			'VCHKNISOLASI'			=>($rs->fields['isolasi']=='non_isolasi') ? 'checked="checked"' : "",

			));

		if($print != ''){
			$sql_per = "SELECT a.*, b.*, AGE(a.date_birth) AS age from person a, regpatient b where a.pid = ".$pid." and b.regpid = ".$regpid." ";
			$rs_per = $base->dbQuery($sql_per);
			 $search  = array('years', 'mons', 'days');
	        $replace = array('Tahun', 'Bulan', 'Hari');
	        $subject = $rs_per->fields['age'];
	        $umur    = str_replace($search, $replace, $subject);
			$nohp = $rs_per->fields['ph_code']."-".$rs_per->fields['ph_nr1']." / ".$rs_per->fields['mobile_nr1'];
			if($rs_per->fields['sex'] == 'm'){$jenkel = "Laki - laki";}
			else{$jenkel = "Perempuan";}
			$tpl->assign(array(
				'NAMAPAS'		=> $rs_per->fields['name_real'],
				'NORM'			=> $this->get_medical_record_id($rs_per->fields('pid')),
				'TGLLAHIR'		=> date_format(date_create($rs_per->fields['date_birth']),"d M Y")." / ".$umur,
				'VPETUGAS'		=> $base->dbGetOne("select name_real from person where pid = ".$rs->fields['modify_id']." "),
				'TGLMASUK'		=> $d->dbtstamp2string($rs_per->fields['reg_date']),
				'TGLKELUAR'		=> $d->dbtstamp2string($rs_per->fields['discharge_date']),
				'VTGLBUAT'		=> date_format(date_create($rs->fields['modify_time']),"d M Y"),
				'VJAMBUAT'		=> date_format(date_create($rs->fields['modify_time']),"H:i:s"),
			));
		}

		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_input_pengkajian($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->db->BeginTrans();

		$regpid = $this->get_var('regpid', 0);
		$pid = $this->get_var('pid');
		$alid = $this->get_var('alid');
		$mode = $this->get_var('check');
		$login_id = $_SESSION['userdata']->pid;

		$data['regpid'] 					= $regpid;  
		$data['keluhan_utama'] 				= $this->get_var('keluhan_utama'); 
		$data['obstruksi'] 					= $this->get_var('obstruksi'); 
		$data['paten_kuning'] 				= $this->get_var('paten_kuning'); 
		$data['paten_hijau'] 				= $this->get_var('paten_hijau'); 
		$data['doa'] 						= $this->get_var('doa'); 
		$data['henti_nafas'] 				= $this->get_var('henti_nafas'); 
		$data['nafas_lt'] 					= $this->get_var('nafas_lt'); 
		$data['nafas_ge'] 					= $this->get_var('nafas_ge'); 
		$data['sianosis'] 					= $this->get_var('sianosis'); 
		$data['nafas_gt'] 					= $this->get_var('nafas_gt'); 
		$data['suara_mengi'] 				= $this->get_var('suara_mengi'); 
		$data['normal_hijau'] 				= $this->get_var('normal_hijau'); 
		$data['henti_jantung'] 				= $this->get_var('henti_jantung'); 
		$data['nadi_lemah'] 				= $this->get_var('nadi_lemah'); 
		$data['pucat'] 						= $this->get_var('pucat'); 
		$data['akral_d'] 					= $this->get_var('akral_d'); 
		$data['crt_gt'] 					= $this->get_var('crt_gt'); 
		$data['nadi_lt'] 					= $this->get_var('nadi_lt'); 
		$data['nadi_gt'] 					= $this->get_var('nadi_gt'); 
		$data['nafas_sdk'] 					= $this->get_var('nafas_sdk'); 
		$data['sistol_gt'] 					= $this->get_var('sistol_gt'); 
		$data['diastol_gt'] 				= $this->get_var('diastol_gt'); 
		$data['crt_lt'] 					= $this->get_var('crt_lt'); 
		$data['akral_hk'] 					= $this->get_var('akral_hk'); 
		$data['nafas_sdh'] 					= $this->get_var('nafas_sdh'); 
		$data['td_normal'] 					= $this->get_var('td_normal'); 
		$data['akral_nh'] 					= $this->get_var('akral_nh'); 
		$data['gcs_lt9'] 					= $this->get_var('gcs_lt9'); 
		$data['gcs_9sd14'] 					= $this->get_var('gcs_9sd14'); 
		$data['gcs_15'] 					= $this->get_var('gcs_15'); 
		$data['nyeri_sb'] 					= $this->get_var('nyeri_sb'); 
		$data['nyeri_tr'] 					= $this->get_var('nyeri_tr'); 
		$data['mental_tk'] 					= $this->get_var('mental_tk'); 
		$data['mental_k'] 					= $this->get_var('mental_k'); 
		$data['rujuk_suspek'] 				= $this->get_var('rujuk_suspek'); 
		$data['tidak_nular'] 				= $this->get_var('tidak_nular'); 
		$data['p_resusitasi'] 				= $this->get_var('p_resusitasi'); 
		$data['diteruskan_kpd_resusitasi']	= $this->get_var('diteruskan_kpd_resusitasi'); 
		$data['diteruskan_kpd'] 			= $this->get_var('diteruskan_kpd'); 
		$data['isolasi'] 					= $this->get_var('isolasi'); 
		$data['ket_lainnya'] 				= $this->get_var('ket_lainnya');

		$sql = "SELECT * FROM patient_igd_triage_pengkajian WHERE regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			$adlid = $base->dbGetOne("SELECT NEXTVAL('askep_data_list_adlid_seq')");

			$data['create_id'] 	= $login_id;
			$data['modify_id']	= $login_id;
			$data['adlid'] 		= $adlid;

			$sqli = $base->db->GetInsertSQL($rs, $data);
		}
		else
		{
			$adlid = $base->dbGetOne("SELECT adlid FROM patient_igd_triage_pengkajian WHERE regpid = ".$regpid);

			$data['modify_id'] 		= $login_id;
			$data['modify_time']	= 'NOW()';
			$data['adlid'] 			= $adlid;

			$sqli = $base->db->GetUpdateSQL($rs, $data);
		}

		$ok = $base->dbQuery($sqli);

		if ($ok && $alid != '')
		{
			$data_triage['data_triage_dewasa'] = $data;
			$data_askep = serialize($data_triage);

			$this->_saveDokumen($base, $pid, $regpid, $alid, $data_askep, $adlid);
		}

		$dataJson = array();

		if ($base->db->debug)
		{
			$base->db->RollbackTrans();

			if ($alid != '')
			{
				$dataJson['title']   	= 'Peringatan';
				$dataJson['success']    = false;
				$dataJson['msg']        = 'Simpan Dokumen Sedang Didebug';

				die(json_encode($dataJson));
			}
			else
				die('DEBUG');
		}

		if (!$ok)
		{
			$base->db->RollbackTrans();

			if ($alid != '')
			{
				$dataJson['title']   	= 'Peringatan';
				$dataJson['success']    = false;
				$dataJson['msg']        = 'Dokumen Gagal Disimpan';
			}
			else
				$errmsg = $base->db->errormsg();
		}
		else
		{
			$base->db->CommitTrans();

			$dataJson['title']   	= 'Informasi';
			$dataJson['success']    = true;
            $dataJson['msg']        = 'Dokumen Berhasil Disimpan';
		}

		if ($alid != '')
            die(json_encode($dataJson));

		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=input_pengkajian&regpid=".$regpid."&pid=".$pid."');</script>");
	} /*{{{*/

	function sub_print_dokter_nurse_assesment($base){ /*{{{*/
		$print = $this->get_var("print");
		if($print != ''){$tpl = $base->_get_tpl('igd_dokter_nurse_print.html');}
		else{$tpl = $base->_get_tpl('igd_dokter_nurse_print.html');}
		$d = new dateparse;
		$regpid 	= $this->get_var('regpid', 0);
		$pid 		= $this->get_var('pid', 0);
		$login_id 	= $_SESSION['userdata']->pid ;
		$tpl->defineDynamicBlock(array('notes1','notes2','dokter','perawat','observasi'));
		
		$sql = "SELECT * from patient_igd_doctor_pengkajian where regpid = $regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF){
			$mode = 'insert';
			$tpl->assign(array('notes1'=>'','notes2'=>''));
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_doctor_pengkajian'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;			
		}
		else{$mode = 'edit';}

		
		if($mode == 'edit'){
			$sql_notes1 = "SELECT * From patient_igd_doctor_notes_pengkajian WHERE pidid=".$rs->fields['pidid'];
			$rs_notes1 = $base->dbQuery($sql_notes1);

			if($rs_notes1->EOF) $tpl->assign('notes1','');
			else{
				while(!$rs_notes1->EOF)
				{
					$tpl->assignDynamic('notes1',array(
						'VPIDNID'  => $rs_notes1->fields['pidnid'],
						'ket_keadaan_hamil'  => $rs_notes1->fields['ket_keadaan_hamil'],
						'ket_lahir_notes'  => $rs_notes1->fields['ket_lahir_notes'],
						'ket_umur_keb'  => $rs_notes1->fields['ket_umur_keb'],
						'ket_ppersalinan'  => $rs_notes1->fields['ket_ppersalinan'],
						));
					$tpl->parseConcatDynamic('notes1');
					$rs_notes1->moveNext();
				}
			}

			$sql_notes2 = "SELECT * From patient_igd_masalah_medis_pengkajian WHERE pidid=".$rs->fields['pidid'];
			$rs_notes2 = $base->dbQuery($sql_notes2);

			if($rs_notes2->EOF) $tpl->assign('notes2','');
			else{
				while(!$rs_notes2->EOF)
				{
					$tpl->assignDynamic('notes2',array(
						'VPIMMID'  => $rs_notes2->fields['pimmid'],
						'ket_masalah_medis'  => $rs_notes2->fields['ket_masalah_medis'],
						'ket_intruksi_awal'  => $rs_notes2->fields['ket_intruksi_awal'],
						));
					$tpl->parseConcatDynamic('notes2');
					$rs_notes2->moveNext();
				}
			}
		}

		$sql_dok = "SELECT nama,pid from list_dokter order by nama";
		$rs_dok = $base->dbQuery($sql_dok);
		$cb_dok = $rs_dok->getmenu2("dokter_jaga",$rs->fields['dokter_jaga'],true,false,0);

		$sql_nurse = "SELECT nama,pid from list_perawat order by nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nurse = $rs_nurse->getmenu2("perawat_jaga",$rs->fields['perawat_jaga'],true,false,0);
		if(!$rs->EOF){
			$tpl->assign(array(
				'CBDOK' => $print == '' ? $cb_dok : $rs->fields['dokter_jaga'] == '' ? '' : $base->dbGetOne("SELECT nama from list_dokter where pid = ".$rs->fields['dokter_jaga']." "),
				'CBNURSE' => $print == '' ? $cb_nurse : $rs->fields['perawat_jaga'] == '' ? '' : $base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_jaga']." "),
			));
		}
		else{
			$tpl->assign(array(
				'CBDOK' => $print == '' ? $cb_dok : '',
				'CBNURSE' => $print == '' ? $cb_nurse : '',
			));
		}
		$tpl->assign($rs->fields);
		$tpl->assign('check',$mode);
		$tpl->assign('regpid',$regpid);
		$tpl->assign('pid',$pid);
		if($mode == "edit"){
			$tpl->assign(array(
				'DISP_BTNS'			=> "style='display:none;'",
			));
		}else{
			$tpl->assign(array(
				'DISP_BTNE'			=> "style='display:none;'"
			));
			
		}
		$tpl->assign(array(
			'gcs_ed'			=> $rs->fields['gcs_e'] == '' ? '' : $rs->fields['gcs_e'],
			'gcs_md'			=> $rs->fields['gcs_m'] == '' ? '' : $rs->fields['gcs_m'],
			'gcs_vd'			=> $rs->fields['gcs_v'] == '' ? '' : $rs->fields['gcs_v'],
			'gdsd'			=> $rs->fields['gds'] == '' ? '' : $rs->fields['gds'],
			'spo2d'			=> $rs->fields['spo2'] == '' ? '' : $rs->fields['spo2'],
			'tdd'			=> $rs->fields['td'] == '' ? '' : $rs->fields['td'],
			'rrd'			=> $rs->fields['rr'] == '' ? '' : $rs->fields['rr'],
			'hrd'			=> $rs->fields['hr'] == '' ? '' : $rs->fields['hr'],
			'suhud'			=> $rs->fields['suhu'] == '' ? '' : $rs->fields['suhu'],
			'tanggal_ttd'		=> $rs->fields['tanggal_ttd'] == '' ? date("d-m-Y") : date_format(date_create($rs->fields['modify_time']),"d-m-Y"),
			'jam_selesai'		=> $rs->fields['jam_selesai'] == '' ? date("H:i") : date_format(date_create($rs->fields['modify_time']),"H:i"),
			'ket_hpt'			=> $rs->fields['ket_hpt'] == '' ? '' : date_format(date_create($rs->fields['ket_hpt']),"d-m-Y"),
			'ket_hpl'			=> $rs->fields['ket_hpl'] == '' ? '' : date_format(date_create($rs->fields['ket_hpl']),"d-m-Y"),
			'VCHKPASIEN'		=> $rs->fields['info_dapat'] == 1 ? "checked":"",
			'VCHKALLOANAMNESA'		=> $rs->fields['info_dapat'] == 2 ? "checked":"",
			'VCHKTENANG'		=> $rs->fields['psikologi'] == 'tenang' ? "checked":"",
			'VCHKCEMAS'		=> $rs->fields['psikologi'] == 'cemas' ? "checked":"",
			'VCHKTAKUT'		=> $rs->fields['psikologi'] == 'takut' ? "checked":"",
			'VCHKMARAH'		=> $rs->fields['psikologi'] == 'marah' ? "checked":"",
			'VCHKSEDIH'		=> $rs->fields['psikologi'] == 'sedih' ? "checked":"",
			'VCHKKBD'		=> $rs->fields['psikologi'] == 'kbd' ? "checked":"",
			'VCHKMENIKAH'		=> $rs->fields['pernikahan'] == 'menikah' ? "checked":"",
			'VCHKBMENIKAH'		=> $rs->fields['pernikahan'] == 'bmenikah' ? "checked":"",
			'VCHKCERAI'		=> $rs->fields['pernikahan'] == 'cerai' ? "checked":"",
			'VCHKBAIK'		=> $rs->fields['hubungan_pasien'] == 'baik' ? "checked":"",
			'VCHKTBAIK'		=> $rs->fields['hubungan_pasien'] == 'tbaik' ? "checked":"",
			'VCHKSENDIRI'		=> $rs->fields['tempat_tinggal'] == 'sendiri' ? "checked":"",
			'VCHKKELUARGA'		=> $rs->fields['tempat_tinggal'] == 'keluarga' ? "checked":"",
			'VCHKLAINNYA'		=> $rs->fields['tempat_tinggal'] == 'lainnya' ? "checked":"",
			'VCHKRONTGEN'		=> $rs->fields['is_foto_rontgen'] == 't' ? "checked":"",
			'VCHKCTSCAN'		=> $rs->fields['is_ct_scan'] == 't' ? "checked":"",
			'VCHKUSG'		=> $rs->fields['is_usg'] == 't' ? "checked":"",
			'VCHKEKG'		=> $rs->fields['is_ekg'] == 't' ? "checked":"",
			'VCHKLABORAT'		=> $rs->fields['is_laborat'] == 't' ? "checked":"",
			'VCHKLPENUNJANG'		=> $rs->fields['is_lainnya_penunjang'] == 't' ? "checked":"",
			'VCHKDIRAWAT'		=> $rs->fields['tdk_lanjut'] == '1' ? "checked":"",
			'VCHKIRIN'		=> $rs->fields['is_ir'] == '1' ? "checked":"",
			'VCHKICU'		=> $rs->fields['tempat_ir1'] == '1' ? "checked":"",
			'VCHKPICU'		=> $rs->fields['tempat_ir1'] == '2' ? "checked":"",
			'VCHKNICU'		=> $rs->fields['tempat_ir1'] == '3' ? "checked":"",
			'VCHKHCU'		=> $rs->fields['tempat_ir1'] == '4' ? "checked":"",
			'VCHKIRNA'		=> $rs->fields['is_ir'] == '2' ? "checked":"",
			'VCHKDIRUJUK'		=> $rs->fields['tdk_lanjut'] == '2' ? "checked":"",
			'VCHKPENUH'		=> $rs->fields['alasa_rujuk'] == '1' ? "checked":"",
			'VCHKFASILITAS'		=> $rs->fields['alasa_rujuk'] == '2' ? "checked":"",
			'VCHKPERMINTAAN'		=> $rs->fields['alasa_rujuk'] == '3' ? "checked":"",
			'VCHKLAINNYAA'		=> $rs->fields['alasa_rujuk'] == '4' ? "checked":"",
			'VCHKDIPULANGKAN'		=> $rs->fields['tdk_lanjut'] == '3' ? "checked":"",
			'VCHKKONTROL'		=> $rs->fields['is_kontrol'] == 't' ? "checked":"",
			'VCHKPULANGP'		=> $rs->fields['tdk_lanjut'] == '4' ? "checked":"",
			'VCHKBIAYA'		=> $rs->fields['alasan_paksa'] == '1' ? "checked":"",
			'VCHKKONDISIPAS'		=> $rs->fields['alasan_paksa'] == '2' ? "checked":"",
			'VCHKRUMAH'		=> $rs->fields['alasan_paksa'] == '3' ? "checked":"",
			'VCHKLAINNYAPULANGP'		=> $rs->fields['alasan_paksa'] == '4' ? "checked":"",
			'VCHKOPERASI'		=> $rs->fields['tdk_lanjut'] == '5' ? "checked":"",
			'VCHKEDUPAS'		=> $rs->fields['edukasi_pasien'] == '1' ? "checked":"",
			'VCHKEDUKEL'		=> $rs->fields['edukasi_pasien'] == '2' ? "checked":"",
			'VCHKTIDAKEDU'		=> $rs->fields['edukasi_pasien'] == '3' ? "checked":"",
			'VCHKSTABIL'		=> $rs->fields['kesimpulan'] == '1' ? "checked":"",
			'VCHKPERBAIKAN'		=> $rs->fields['kesimpulan_stabil'] == '1' ? "checked":"",
			'VCHKPERBURUKAN'		=> $rs->fields['kesimpulan_stabil'] == '2' ? "checked":"",
			'VCHKDOE'		=> $rs->fields['kesimpulan'] == '2' ? "checked":"",
			'VCHKDOA'		=> $rs->fields['kesimpulan'] == '3' ? "checked":"",
			'DOK_DPJP'		=> $this->_get_doctor_name($base, $rs->fields['doc_dpjp']),
		));

		if($print != ''){
			$sql_per = "SELECT a.*, b.*, AGE(a.date_birth) AS age from person a, regpatient b where a.pid = ".$this->get_var('pid')." and b.regpid = ".$regpid." ";
			$rs_per = $base->dbQuery($sql_per);
			$sql_check = "SELECT * FROM patient_igd_nurse_pengkajian where regpid = ".$regpid." ";
			$rs_check = $base->dbQuery($sql_check);
			 $search  = array('years', 'mons', 'days');
	        $replace = array('Tahun', 'Bulan', 'Hari');
	        $subject = $rs_per->fields['age'];
	        $umur    = str_replace($search, $replace, $subject);
			$nohp = $rs_per->fields['ph_code']."-".$rs_per->fields['ph_nr1']." / ".$rs_per->fields['mobile_nr1'];
			if($rs_per->fields['sex'] == 'm'){$jenkel = "Laki - laki";}
			else{$jenkel = "Perempuan";}
			if(!$rs->EOF){$vpetugas = $base->dbGetOne("select name_real from person where pid = ".$rs->fields['modify_id']." ");}
			else{$vpetugas = "";}
			$tpl->assign(array(
				'NAMAPAS'		=> $rs_per->fields['name_real'],
				'NORM'			=> $this->get_medical_record_id($rs_per->fields('pid')),
				'TGLLAHIR'		=> date_format(date_create($rs_per->fields['date_birth']),"d M Y")." / ".$umur,
				'VPETUGAS'		=> $vpetugas,
				'TGLMASUK'		=> $d->dbtstamp2string($rs_per->fields['reg_date']),
				'TGLKELUAR'		=> $d->dbtstamp2string($rs_per->fields['discharge_date']),
				'VTGLBUAT'		=> $rs_check->fields['modify_time'] == '' ? date_format(date_create($rs->fields['modify_time']),"d M Y") : date_format(date_create($rs_check->fields['modify_time']),"d M Y"),
				'VJAMBUAT'		=> $rs_check->fields['modify_time'] == '' ? date_format(date_create($rs->fields['modify_time']),"H:i:s") : date_format(date_create($rs_check->fields['modify_time']),"H:i:s"),
			));
		}
				
		$login_id 	= $_SESSION['userdata']->pid ;

		$is_nurse  = $base->dbGetOne("SELECT p.is_nurse FROM person p where p.pid={$login_id}");
		$disp_btn   = ($is_nurse=='t' or $login_id==1)?"style='';":"style='display:none';";

		if($this->is_orderable($base,$regpid)==false){
			$disp_btn = "style='display:none';";
		}

		$sql = "SELECT * from patient_igd_nurse_pengkajian where regpid = $regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF){
			$mode = 'insert';
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_nurse_pengkajian'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;			
		}
		else{$mode = 'edit';}

		$tpl->assign($rs->fields);
		$tpl->assign('check',$mode);
		$tpl->assign('regpid',$regpid);
		$tpl->assign('pid',$pid);

		if($mode == "edit"){
			$tpl->assign(array(
				'VCHKRJ1T'			=> $rs->fields['is_cara_berjalan'] == 't' ? "checked" : "",
				'VCHKRJ1F'			=> $rs->fields['is_cara_berjalan'] == 't' ? "" : "checked",
				'VCHKRJ2T'			=> $rs->fields['is_menopang'] == 't' ? "checked" : "",
				'VCHKRJ2F'			=> $rs->fields['is_menopang'] == 't' ? "" : "checked",
				'DISP_BTNS'			=> "style='display:none;'"
			));
		}else{
			$tpl->assign(array(
				'DISP_BTNE'			=> "style='display:none;'"
			));
			
		}

		$tpl->assign(array(
			'tanggal_datang'	=> $rs->fields['tanggal_datang'] == '' ? date("d-m-Y") : date_format(date_create($rs->fields['tanggal_datang']),"d-m-Y"),
			'jam_datang'		=> $rs->fields['jam_datang'] == '' ? date("H:i") : $rs->fields['jam_datang'],
			'VCHKRAF'			=> $rs->fields['is_alergi'] == 't' ? "" : "checked",
			'VCHKRAT'			=> $rs->fields['is_alergi'] == 't' ? "checked" : "",
			'disketralrgi'		=> $rs->fields['is_alergi'] != 't' ? 'none' : '',
			'VCHKSNF'			=> $rs->fields['is_nyeri'] == 't' ? "" : "checked",
			'VCHKSNT'			=> $rs->fields['is_nyeri'] == 't' ? "checked" : "",
			'VCHKMT'			=> $rs->fields['h_pengkajian_resiko_jatuh'] != '' ? "checked" : "" ,
			'VCHKHRJ1T'			=> $rs->fields['h_pengkajian_resiko_jatuh'] == '1' ? "checked" : "",
			'VCHKHRJ2T'			=> $rs->fields['h_pengkajian_resiko_jatuh'] == '2' ? "checked" : "",
			'VCHKHRJ3T'			=> $rs->fields['h_pengkajian_resiko_jatuh'] == '3' ? "checked" : "",
			'dmk1'				=> $rs->fields['is_bersihan_nafas_dmk'] == 't' ? "checked" : "",
			'dmk2a'				=> $rs->fields['is_pola_nafas_dmk'] == 't' ? "checked" : "",
			'dmk2b'				=> $rs->fields['is_gangguan_gas_dmk'] == 't' ? "checked" : "",
			'dmk3a'				=> $rs->fields['is_penurunan_jantung_dmk'] == 't' ? "checked" : "",
			'dmk3b'				=> $rs->fields['is_gangguan_perfusi_dmk'] == 't' ? "checked" : "",
			'dmk4a'				=> $rs->fields['is_hipertermia_dmk'] == 't' ? "checked" : "",
			'dmk4b'				=> $rs->fields['is_alergi_dmk'] == 't' ? "checked" : "",
			'dmk4c'				=> $rs->fields['is_nutrisi_dmk'] == 't' ? "checked" : "",
			'dmk4d'				=> $rs->fields['is_nyeri_dmk'] == 't' ? "checked" : "",
			'dmk4e'				=> $rs->fields['is_psikologi_dmk'] == 't' ? "checked" : "",
			'dmk4f'				=> $rs->fields['is_sosial_dmk'] == 't' ? "checked" : "",
			'dmk4g'				=> $rs->fields['is_gangguan_eliminasi_dmk'] == 't' ? "checked" : "",
			'dmk4h'				=> $rs->fields['is_mobilitas_dmk'] == 't' ? "checked" : "",
			'dmk1tdk1'			=> $rs->fields['is_jaw_thrust_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk2'			=> $rs->fields['is_helmich_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk3'			=> $rs->fields['is_suction_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk4'			=> $rs->fields['is_opa_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk5'			=> $rs->fields['is_npa_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk6'			=> $rs->fields['is_ett_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk7'			=> $rs->fields['is_lma_dmkt'] == 't' ? "checked" : "",
			'dmk1tdk8'			=> $rs->fields['is_krikotiro_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk1'			=> $rs->fields['is_semi_fowler_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk2'			=> $rs->fields['is_observ_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk3'			=> $rs->fields['is_latihan_nafas_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk4'			=> $rs->fields['is_latihan_batu_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk5'			=> $rs->fields['is_o2_dmkt'] == 't' ? "checked" : "",
			'disketdmk2tdk5'	=> $rs->fields['is_o2_dmkt'] == 't' ? "" : "none",
			'dmk2tdk6'			=> $rs->fields['is_jr_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk7'			=> $rs->fields['is_baging_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk8'			=> $rs->fields['is_bga_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk9'			=> $rs->fields['is_rontgen_dmkt'] == 't' ? "checked" : "",
			'dmk2tdk10'			=> $rs->fields['is_nebulizer_dmkt'] == 't' ? "checked" : "",
			'disketdmk2tdk10'	=> $rs->fields['is_nebulizer_dmkt'] == 't' ? "" : "none",
			'dmk2tdk11'			=> $rs->fields['is_obat_dmkt2'] == 't' ? "checked" : "",
			'disketdmk2tdk11'	=> $rs->fields['is_obat_dmkt2'] == 't' ? "" : "none",
			'dmk3tdk1'			=> $rs->fields['is_ttv_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk2'			=> $rs->fields['is_cpr_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk3'			=> $rs->fields['is_defibrilisasi_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk4'			=> $rs->fields['is_kon_pendarahan_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk5'			=> $rs->fields['is_pasang_infus_dmkt'] == 't' ? "checked" : "",
			'disketdmk3tdk5'	=> $rs->fields['is_pasang_infus_dmkt'] == 't' ? "" : "none",
			'dmk3tdk6'			=> $rs->fields['is_monitorio_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk7'			=> $rs->fields['is_monitor_infus_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk8'			=> $rs->fields['is_ngt_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk9'			=> $rs->fields['is_ekg_dmkt'] == 't' ? "checked" : "",
			'dmk3tdk10'			=> $rs->fields['is_px_lab_dmkt'] == 't' ? "checked" : "",
			'disketdmk3tdk10'	=> $rs->fields['is_px_lab_dmkt'] == 't' ? "" : "none",
			'dmk3tdk11'			=> $rs->fields['is_obat_dmkt3'] == 't' ? "checked" : "",
			'disketdmk3tdk11'	=> $rs->fields['is_obat_dmkt3'] == 't' ? "" : "none",

			// New Update 24 Agustus 2016
			'air_way'			=> $rs->fields['air_way'],
			'air_way1'			=> $rs->fields['air_way'] == 1 ? '<strike>Aktual</strike>' : 'Aktual',
			'air_way2'			=> $rs->fields['air_way'] == 2 ? '<strike>Resiko</strike>' : 'Resiko',
			'breathing_a'		=> $rs->fields['breathing_a'],
			'breathing_a1'		=> $rs->fields['breathing_a'] == 1 ? '<strike>Aktual</strike>' : 'Aktual',
			'breathing_a2'		=> $rs->fields['breathing_a'] == 2 ? '<strike>Resiko</strike>' : 'Resiko',
			'breathing_b'		=> $rs->fields['breathing_b'],
			'breathing_b1'		=> $rs->fields['breathing_b'] == 1 ? '<strike>Aktual</strike>' : 'Aktual',
			'breathing_b2'		=> $rs->fields['breathing_b'] == 2 ? '<strike>Resiko</strike>' : 'Resiko',
			'circulation_a'		=> $rs->fields['circulation_a'],
			'circulation_a1'	=> $rs->fields['circulation_a'] == 1 ? '<strike>Aktual</strike>' : 'Aktual',
			'circulation_a2'	=> $rs->fields['circulation_a'] == 2 ? '<strike>Resiko</strike>' : 'Resiko',
			'circulation_b'		=> $rs->fields['circulation_b'],
			'circulation_b1'	=> $rs->fields['circulation_b'] == 1 ? '<strike>Aktual</strike>' : 'Aktual',
			'circulation_b2'	=> $rs->fields['circulation_b'] == 2 ? '<strike>Resiko</strike>' : 'Resiko',
		));

		$tpl->defineDynamicBlock('notes');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$sql = "SELECT * from patient_igd_observasi_pengkajian where regpid = $regpid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF){
			$mode = 'insert';
			$tpl->assign(array('notes'=>''));
			$sql2 = "select column_name from information_schema.columns where table_name='patient_igd_observasi_pengkajian'";
			$rs2 = $base->dbQuery($sql2);
			$data = array();
			while(!$rs2->EOF)
			{
				$data[$rs2->fields['column_name']] = '';
				$rs2->moveNext();			
			}
			$rs->fields = $data;			
		}
		else{$mode = 'edit';}

		$tpl->assign('check',$mode);
		//$tpl->assignDynamic('notes',array('VNOW'	=> 'now()'));
		if($mode == "edit"){
			$tpl->assign(array(
				'DISP_BTNS'			=> "style='display:none;'"
			));
			$sql_notes1 = "SELECT * From patient_igd_observasi_notes_pengkajian WHERE pioid=".$rs->fields['pioid'];
			$rs_notes1 = $base->dbQuery($sql_notes1);

			if($rs_notes1->EOF) $tpl->assign('notes','');
			else{
				while(!$rs_notes1->EOF)
				{
					$tpl->assignDynamic('notes',array(
						'VPIONID'  		=> $rs_notes1->fields['pionid'],
						'VDO_DATE'		=> date_format(date_create($rs_notes1->fields['do_date']),"d-m-Y"),
						'VDO_TIME'		=> date_format(date_create($rs_notes1->fields['do_time']),"H:i"),
						'obat'			=> $rs_notes1->fields['obat'],
						'ekg'			=> $rs_notes1->fields['ekg'],
						'dc'			=> $rs_notes1->fields['dc'],
						'td'			=> $rs_notes1->fields['td'],
						'hr'			=> $rs_notes1->fields['hr'],
						'rr'			=> $rs_notes1->fields['rr'],
						'suhu'			=> $rs_notes1->fields['suhu'],
						'spo2'			=> $rs_notes1->fields['spo2'],
						'urine'			=> $rs_notes1->fields['urine'],
						'mutah'			=> $rs_notes1->fields['mutah'],
						'pendarahan'	=> $rs_notes1->fields['pendarahan'],
						));
					$tpl->parseConcatDynamic('notes');
					$rs_notes1->moveNext();
				}
			}
		}else{
			$tpl->assign(array(
				
				'DISP_BTNE'			=> "style='display:none;'"
			));
		}

		$sql_dok = "SELECT nama,pid from list_dokter order by nama";
		$rs_dok = $base->dbQuery($sql_dok);
		$cb_dok = $rs_dok->getmenu2("dokter_observasi",$rs->fields['dokter_observasi'],true,false,0);

		$sql_nurse = "SELECT nama,pid from list_perawat order by nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nurse = $rs_nurse->getmenu2("perawat_observasi",$rs->fields['perawat_observasi'],true,false,0);

		$tpl->assign($rs->fields);
		if(!$rs->EOF){
			$tpl->assign(array(
				'CBDOKO' => $print == '' ? $cb_dok : $rs->fields['dokter_observasi'] == '' ? '' : $base->dbGetOne("SELECT nama from list_dokter where pid = ".$rs->fields['dokter_observasi']." "),
				'CBNUR' => $print == '' ? $cb_nurse : $rs->fields['perawat_observasi'] == '' ? '' : $base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_observasi']." "),
			));
		}
		else{
			$tpl->assign(array(
				'CBDOKO' => $print == '' ? $cb_dok : '',
				'CBNUR' => $print == '' ? $cb_nurse : '',
			));
		}
		$tpl->assign(array(
			'VREGPID'=>$regpid,
			'VPID'=>$pid,
			'VCHKOPA' 		=> $rs->fields['alat_bantu_nafas'] == "opa" ? "checked" : "",
			'VCHKNPA' 		=> $rs->fields['alat_bantu_nafas'] == "npa" ? "checked" : "",
			'VCHKETT' 		=> $rs->fields['alat_bantu_nafas'] == "ett" ? "checked" : "",
			'VCHKLMA' 		=> $rs->fields['alat_bantu_nafas'] == "lma" ? "checked" : "",
			'VCHKSTOMA' 		=> $rs->fields['alat_bantu_nafas'] == "stoma" ? "checked" : "",
			'VCHKO2' 		=> $rs->fields['alat_bantu_pernafas'] == "o2" ? "checked" : "",
			'VCHKSM' 		=> $rs->fields['alat_bantu_pernafas'] == "sm" ? "checked" : "",
			'VCHKNRM' 		=> $rs->fields['alat_bantu_pernafas'] == "nrm" ? "checked" : "",
			'VCHKHB' 		=> $rs->fields['alat_bantu_pernafas'] == "hb" ? "checked" : "",
			'VCHKJR' 		=> $rs->fields['alat_bantu_pernafas'] == "jr" ? "checked" : "",
			'VCHKAMBU' 		=> $rs->fields['alat_bantu_pernafas'] == "ambu" ? "checked" : "",
			'VCHKVENTILATOR' 		=> $rs->fields['alat_bantu_pernafas'] == "ventilator" ? "checked" : "",
			'SID'=>MYSID,
			'VNOW'	=> date('Y-m-d'),
			));

		$this->tpl =& $tpl;
	}/*{{{*/

	function sub_humpty_dumpty ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('humpty_dumpty.html');

		$is_print = $this->get_var('is_print');
		if ($is_print == 'yes')
			$tpl = $base->_get_tpl('humpty_dumpty_prn.html');

		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));

		$sql = "SELECT * FROM patient_igd_humpty_dumpty WHERE regpid = $regpid AND pid = $pid";
		$rs = $base->dbQuery($sql);

		$data_rec = unserialize($rs->fields['data']);
        $data = $data_rec['humpty_dumpty'];
        $this->_infors($base, $tpl);
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('ANAK - ANAK / DEWASA DENGAN PEMBERIAN SEDASI (HUMPTY DUMPTY)'),
			'PARAM'			=> $base->getLang('PARAMETER'),
			'KRITERIA'		=> $base->getLang('KRITERIA'),
			'NILAI'			=> $base->getLang('NILAI'),
			'SKOR'			=> $base->getLang('SKOR'),

			// B: RECORD HEADER
			'VREGPID'		=> $regpid,
			'VPID'			=> $pid,
			'VRM'			=> $this->get_medical_record_id($pid),
			'NAMA'			=> $base->getLang('NAMA LENGKAP'),
			'VNAMA'			=> $base->dbGetOne("SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) FROM regpatient a, person b WHERE b.pid = a.pid AND a.regpid = $regpid AND a.pid = $pid"),
			// E: RECORD HEADER

			// B: RECORD USIA
			'CHKUSIA1'		=> ($data['usia'] == 4) ? 'checked="checked"' : '',
			'CHKUSIA2'		=> ($data['usia'] == 3) ? 'checked="checked"' : '',
			'CHKUSIA3'		=> ($data['usia'] == 2) ? 'checked="checked"' : '',
			'CHKUSIA4'		=> ($data['usia'] == 1) ? 'checked="checked"' : '',
			'CHKUSIA5'		=> ($data['usia'] == 4) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKUSIA6'		=> ($data['usia'] == 3) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKUSIA7'		=> ($data['usia'] == 2) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKUSIA8'		=> ($data['usia'] == 1) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VUSIA'			=> $data['skor_usia'],
			// E: RECORD USIA

			// B: RECORD JENIS
			'CHKJKM'		=> ($data['jenis_kelamin'] == 2) ? 'checked="checked"' : '',
			'CHKJKF'		=> ($data['jenis_kelamin'] == 1) ? 'checked="checked"' : '',
			'CHKJKM2'		=> ($data['jenis_kelamin'] == 2) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKJKF2'		=> ($data['jenis_kelamin'] == 1) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VJK'			=> $data['skor_jk'],
			// E: RECORD JENIS

			// B: RECORD DIAGNOSIS
			'CHKDIAG1'		=> ($data['diagnosis'] == 4) ? 'checked="checked"' : '',
			'CHKDIAG2'		=> ($data['diagnosis'] == 3) ? 'checked="checked"' : '',
			'CHKDIAG3'		=> ($data['diagnosis'] == 2) ? 'checked="checked"' : '',
			'CHKDIAG4'		=> ($data['diagnosis'] == 1) ? 'checked="checked"' : '',
			'CHKDIAG5'		=> ($data['diagnosis'] == 4) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKDIAG6'		=> ($data['diagnosis'] == 3) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKDIAG7'		=> ($data['diagnosis'] == 2) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKDIAG8'		=> ($data['diagnosis'] == 1) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VDIAG'			=> $data['skor_diagnosis'],
			// E: RECORD DIAGNOSIS

			// B: RECORD GANGGUAN KOGNITIF
			'CHKGANG1'		=> ($data['gangguan_kognitif'] == 3) ? 'checked="checked"' : '',
			'CHKGANG2'		=> ($data['gangguan_kognitif'] == 2) ? 'checked="checked"' : '',
			'CHKGANG3'		=> ($data['gangguan_kognitif'] == 1) ? 'checked="checked"' : '',
			'CHKGANG4'		=> ($data['gangguan_kognitif'] == 3) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKGANG5'		=> ($data['gangguan_kognitif'] == 2) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKGANG6'		=> ($data['gangguan_kognitif'] == 1) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VGANG'			=> $data['skor_gangguan_kognitif'],
			// E: RECORD GANGGUAN KOGNITIF

			// B: RECORD FAKTOR LINGKUNGAN
			'CHKFAKLING1'	=> ($data['faktor_lingkungan'] == 4) ? 'checked="checked"' : '',
			'CHKFAKLING2'	=> ($data['faktor_lingkungan'] == 3) ? 'checked="checked"' : '',
			'CHKFAKLING3'	=> ($data['faktor_lingkungan'] == 2) ? 'checked="checked"' : '',
			'CHKFAKLING4'	=> ($data['faktor_lingkungan'] == 1) ? 'checked="checked"' : '',
			'CHKFAKLING5'	=> ($data['faktor_lingkungan'] == 4) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKFAKLING6'	=> ($data['faktor_lingkungan'] == 3) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKFAKLING7'	=> ($data['faktor_lingkungan'] == 2) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKFAKLING8'	=> ($data['faktor_lingkungan'] == 1) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VFAKLING'		=> $data['skor_faktor_lingkungan'],
			// E: RECORD FAKTOR LINGKUNGAN

			// B: RECORD GANGGUAN RESPON TERHADAP PEMBEDAHAN / SEDASI / ANESTESI
			'CHKSED1'		=> ($data['sedasi'] == 3) ? 'checked="checked"' : '',
			'CHKSED2'		=> ($data['sedasi'] == 2) ? 'checked="checked"' : '',
			'CHKSED3'		=> ($data['sedasi'] == 1) ? 'checked="checked"' : '',
			'CHKSED4'		=> ($data['sedasi'] == 3) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKSED5'		=> ($data['sedasi'] == 2) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKSED6'		=> ($data['sedasi'] == 1) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VSED'			=> $data['skor_sedasi'],
			// E: RECORD GANGGUAN RESPON TERHADAP PEMBEDAHAN / SEDASI / ANESTESI

			// B: RECORD RESPON TERHADAP PENGGUNAAN MEDIKAMENTOSA
			'CHKMEN1'		=> ($data['mentosa'] == 3) ? 'checked="checked"' : '',
			'CHKMEN2'		=> ($data['mentosa'] == 2) ? 'checked="checked"' : '',
			'CHKMEN3'		=> ($data['mentosa'] == 1) ? 'checked="checked"' : '',
			'CHKMEN4'		=> ($data['mentosa'] == 3) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKMEN5'		=> ($data['mentosa'] == 2) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'CHKMEN6'		=> ($data['mentosa'] == 1) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VMEN'			=> $data['skor_mentosa'],
			// E: RECORD RESPON TERHADAP PENGGUNAAN MEDIKAMENTOSA

			// B: RECORD JUMLAH
			'JUM'			=> $base->getLang('JUMLAH'),
			'VJUM'			=> $data['jumlah'],
			// E: RECORD JUMLAH

			// B: RECORD KESIMPULAN
			'VKES1'			=> ($data['jumlah'] < 12) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			'VKES2'			=> ($data['jumlah'] >= 12) ? '<img src="images/ceklist.gif" />' : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;',
			// E: RECORD KESIMPULAN

			'SAVE'			=> $base->getLang('Simpan'),
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_humpty_dumpty_act ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$usia = $this->get_var('usia');
		$skor_usia = $this->get_var('skor_usia');
		$jenis_kelamin = $this->get_var('jenis_kelamin');
		$skor_jk = $this->get_var('skor_jk');
		$diagnosis = $this->get_var('diagnosis');
		$skor_diagnosis = $this->get_var('skor_diagnosis');
		$gangguan_kognitif = $this->get_var('gangguan_kognitif');
		$skor_gangguan_kognitif = $this->get_var('skor_gangguan_kognitif');
		$faktor_lingkungan = $this->get_var('faktor_lingkungan');
		$skor_faktor_lingkungan = $this->get_var('skor_faktor_lingkungan');
		$sedasi = $this->get_var('sedasi');
		$skor_sedasi = $this->get_var('skor_sedasi');
		$mentosa = $this->get_var('mentosa');
		$skor_mentosa = $this->get_var('skor_mentosa');
		$jumlah = $this->get_var('jumlah');
		$userid = $_SESSION['userdata']->pid;

		$base->db->BeginTrans();

		$cek_pihdid = $base->dbGetOne("SELECT pihdid FROM patient_igd_humpty_dumpty WHERE regpid = $regpid AND pid = $pid");
			
		$colom = array(
			// B: RECORD USIA
            'usia'           			=> $usia,
            'skor_usia'   				=> $skor_usia,
            // E: RECORD USIA

			// B: RECORD JENIS
            'jenis_kelamin'   			=> $jenis_kelamin,
            'skor_jk'   				=> $skor_jk,
            // E: RECORD JENIS

            // B: RECORD DIAGNOSIS
            'diagnosis'   				=> $diagnosis,
            'skor_diagnosis'   			=> $skor_diagnosis,
            // E: RECORD DIAGNOSIS

            // B: RECORD GANGGUAN KOGNITIF
            'gangguan_kognitif'   		=> $gangguan_kognitif,
            'skor_gangguan_kognitif'	=> $skor_gangguan_kognitif,
            // E: RECORD GANGGUAN KOGNITIF

            // B: RECORD FAKTOR LINGKUNGAN
            'faktor_lingkungan'   		=> $faktor_lingkungan,
            'skor_faktor_lingkungan'	=> $skor_faktor_lingkungan,
            // E: RECORD FAKTOR LINGKUNGAN

            // B: RECORD GANGGUAN RESPON TERHADAP PEMBEDAHAN / SEDASI / ANESTESI
            'sedasi'   					=> $sedasi,
            'skor_sedasi'   			=> $skor_sedasi,
            // E: RECORD GANGGUAN RESPON TERHADAP PEMBEDAHAN / SEDASI / ANESTESI

            // B: RECORD RESPON TERHADAP PENGGUNAAN MEDIKAMENTOSA
            'mentosa'   				=> $mentosa,
            'skor_mentosa'   			=> $skor_mentosa,
            // E: RECORD RESPON TERHADAP PENGGUNAAN MEDIKAMENTOSA

            // B: RECORD JUMLAH
            'jumlah'					=> $jumlah,
            // E: RECORD JUMLAH
        );

        $data_rec['humpty_dumpty'] = $colom;
        $data = serialize($data_rec);

		$record = array();
		$record['regpid'] = $regpid;
		$record['pid'] = $pid;
		$record['data'] = $data;

		if ($cek_pihdid == '') {
			$record['create_id'] = $record['modify_id'] = $userid;

			$sql = "SELECT * FROM patient_igd_humpty_dumpty WHERE 1 = 2";
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $record);
		} else {
			$record['modify_id'] = $userid;
			$record['modify_time'] = 'NOW()';

			$sql = "SELECT * FROM patient_igd_humpty_dumpty WHERE regpid = $regpid AND pid = $pid";
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $record);
		}

		$ok = $base->dbQuery($newsql);

		if ($base->db->debug) {
			$base->db->RollBackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ok)
			$base->db->CommitTrans();
		else
			$base->db->RollBackTrans();

		die("<script>window.location.replace('?mod=igd_pengkajian&cmd=humpty_dumpty&regpid=".$regpid."&pid=".$pid."&page=humpty_dumpty&".MYSID."');</script>");
	} /*}}}*/
}

?>
