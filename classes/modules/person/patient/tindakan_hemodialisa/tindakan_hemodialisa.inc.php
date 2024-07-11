<?php
/**
  * @author Luki RUstianto
  * last: Fri Dec 26 14:56:28 WIT 2003
*/
loadclass('dateparse');
class tindakan_hemodialisa extends Patient
{
  var $modname = 'Tindakan Pasien Inap';
  var $errmsg = '';
	
  function tindakan_hemodialisa(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Tindakan_Dokter: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Tindakan Pasien Inap : no submenu '$submenu' function");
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
    else return $this->sub_list_tindakan($base);
  }/*}}}*/

  function sub_list_tindakan($base)/*{{{*/  // ini khusus untuk rehab medik
  { 	
	// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $d = new dateparse;
    $regpid = @intval($this->get_var('regpid'));
    $jmid = @intval($this->get_var('jmid'));
	
		$tpl = $base->_get_tpl('patient_hemodialisa_tindakan_dokter.html');
    //}
		
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('rowlanjut');
    
    //Disable form
    if($this->is_orderable($base,$regpid)==false)
    {
      $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,5).'</font></h1></center>');
      $tpl->assign('VDISPLAY1',' style="display:none"');
      $tpl->assign('VDISPLAY2','');
    }
    else
    {
      $tpl->assign('VDISPLAY1','');
      $tpl->assign('VDISPLAY2',' style="display:none"');
    }
	
	$tutup = $base->dbGetOne("SELECT is_finished FROM jangmed_order WHERE jmid = {$jmid}");
	if($tutup =='t')
	{
		$tpl->assign('VMSG','<center><h1><font color=red>'.$base->getLang('Order telah ditutup').'</font></h1></center>');
		$tpl->assign('VDISPLAY1',' style="display:none"');
	    $tpl->assign('DISPLANJUTPAKET',' style="display:none"');
		$tpl->assign('VDISPLAY2','');
	}

		$var_temp=$this->get_var('var_temp',0);
		
		if($var_temp==0)
			$tpl->assign('none_none','');
		else
			$tpl->assign('none_none','none');
	
	
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr',0);
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
        	$pid = (int) $this->get_var('pid');
		
		# s : myTask : konfirmasi kedatangan penunjang
		$action = $this->get_var("action");
		if ( $action == 'konfirm_datang' )
		{
			$q = "UPDATE jangmed_order SET tgl_konfirm = NOW(), konfirm_id = ".$_SESSION['userdata']->pid." WHERE jmid = $jmid";
			$ok = $base->dbQuery($q);
			if ( $ok ) die('1');
			else { $base->db->debug = true; die('DEBUG ERROR UPDATE STATUS KEDATANGAN'); }
		}

		$konfirm_datang = " <text style=\"color:#3276B1\">Confirmed</text> ";
		$konfirm_id = $base->dbGetOne("SELECT konfirm_id FROM jangmed_order WHERE jmid = $jmid");
		if ($jmid == 0) $konfirm_datang = "-";
		elseif ( intval($konfirm_id) == 0 )
		{
			$konfirm_datang = "<input type=\"button\" id='konfirm_datang' nama='konfirm_datang' value=\"Confirm\" class=\"buttons\" style=\"color:white;background:#3276B1;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\">";
		}
		# e : myTask : konfirmasi kedatangan penunjang
		
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		if($jmid){
			$regpidnya = $base->dbGetone("SELECT regpid FROM hemodialisa_tindakan_list WHERE jmid = $jmid");
		}
		if($regpidnya){
			$ifirm_idnya = $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = $regpidnya");
			$is_inpatientnya = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpidnya");
		}
		if($ifirm_idnya){
			$ada_konfirm = $base->dbGetOne("SELECT COALESCE(COUNT(c.confirm_pid),0) as ada_konfirm 
			FROM hemodialisa_tindakan_list a 
			JOIN bill_patient_row c ON (a.ptid = c.bill_id)
			WHERE a.jmid = $jmid AND confirm_pid IS NOT NULL");
			$ada_konfirm = $base->dbGetOne("SELECT is_verif_upj FROM hemodialisa_tindakan_list WHERE jmid = $jmid");
			if($ada_konfirm == 'f' && $is_inpatientnya == 't'){
				$ada_konfirm = 2;
			}else{
				$ada_konfirm = 1;
			}	
		echo $ada_konfirm;
		}else{
			$ada_konfirm = 1;
		}
			//echo $ada_konfirm;
		$last_hemo = $base->dbGetOne("SELECT MAX(hemodialisa_ke)+1 FROM hemodialisa_tindakan_list WHERE regpid IN (SELECT regpid FROM regpatient WHERE pid = $pid) ");
	  if(!$last_hemo)$last_hemo = 1;
		$tpl->assign(array(
			'ADA_KONFIRM' => $ada_konfirm,
			'konfirm_datang' => $konfirm_datang, # myTask : konfirmasi kedatangan penunjang

			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'c_vr'=>$c_vr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
  		'last_hemo' => $last_hemo,          
			));

	if($c_vr==0)
		$tpl->assign('VAR_G',"window.close();");
	else
		$tpl->assign('VAR_G',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");


    if ($this->errmsg != '')
    {
      $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
      $tpl->assign('ERRMSG',"");
    }
		$pid	= @intval($this->get_var('pid'));

    if($this->get_var('from')=='') {
       if($this->get_var('did') == 45) {
          die('<script language="javascript">window.location.replace(\'?mod=hemodialisa_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
       }
    }
	
		// disable page input
		if($this->is_orderable($base,$regpid) != 't')
		{		
				if(($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))&&($pid!=0))
				{
					$tpl->assign('DISABLE','onload="return disable_form(document.all);"');
				}
				else
				{
					$tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
				}
		}
		
    elseif($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
    {
      $tpl->assign('DISABLE','onload="return disable_form_confirm(document.all);"');
    }

    # S : myTask : konfirmasi kedatangan penunjang
    elseif(intval($konfirm_id) == 0 && $jmid != 0)
    {
      $tpl->assign('DISABLE','onload="return disable_input_before_confirm(document.all);"');
    }
    # E : myTask : konfirmasi kedatangan penunjang
		else
		{
			$tpl->assign('DISABLE','');		
		}

    $sql = "SELECT a.*,c.name_real,c.name_marga,d.name_formal,
            		(SELECT nama FROM list_dokter_perawat e WHERE e.pid=a.doctor_id) AS nama_dokter,
            		(SELECT f.class_name||', room '||g.room_prefix||' bed '||h.bed_nr 
					 FROM hotel_class f,hotel_room g,hotel_bed h 
					 WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed,
					(SELECT f.hcid 
					 FROM hotel_class f,hotel_room g,hotel_bed h 
					 WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid, 
					 a.req_hcid 
            FROM regpatient a,person c, department d
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
			#echo $sql.'<br><br>';
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
      return;
    }
		$is_inp = $rs->fields['is_inpatient'];
		$ifirm_id = $rs->fields['ifirm_id'];
		$hcid = $rs->fields['hcid'];
		
		$pttid = @intval($this->get_var('pttid', $rs->fields['hcid']));
		$ptiid = @intval($this->get_var('ptiid'));
		
	
		// ========= BEGIN CEK =============== //
			
		//	print 'PTIID : ' . $ptiid;
			$rs->fields['hcid'] = @intval($rs->fields['hcid']);
		//	print '<br>HCID : ' . $rs->fields['hcid'];
		
		// ========= END CEK =============== //
		
		$from = $this->get_var('from');
		$did = ($from == '')?@intval($this->get_var('did',81)):81;
		//if($is_inp=='t') $did=54;
		$doc_id = @intval($this->get_var('doc_id'));
		
		if($did == 0)
		{
			/*
			$is_sub_dept = $base->dbGetOne("select is_sub_dept from department where did=".$rs->fields['current_dept_nr']);
			if($is_sub_dept == 't') $did = $rs->fields['current_dept_nr'];
			*/
			$did = $rs->fields['current_dept_nr'];	
			if($this->get_var('mod')=='tindakan_pasien_inap_penrek') $did=54;
			//if($is_inp=='t') $did=54;
		}			
			if($doc_id == 0) $doc_id = $rs->fields['doctor_id'];
		
		if($rs->fields['ifirm_id']!="" && !isset($this->P['Submit']))
		{
			$bphid = 3;
			$excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=".$rs->fields['ifirm_id']." AND service_id=$ptiid");
			if($excepted!="")
			{
				$tdkname = $base->dbGetOne("SELECT d.name_short||':'||b.tdkname as tdk
											FROM poly_tdk_list b,poly_tdk_list_sub bb,poly_tdk_sub c,department d 
											WHERE b.ptiid = bb.ptiid AND bb.ptsid=c.ptsid AND c.did=d.did AND b.ptiid=$ptiid
											ORDER BY d.did");
				echo "<script language='javascript'>window.alert('".$base->getLang('Biaya Tindakan')." \"".$tdkname."\" tidak dijamin oleh Perusahaan/Asuransi');</script>";
			}						
		}
		
		$onclick = "onChange=\"window.location.replace('?mod=tindakan_hemodialisa&did='+did.options[did.selectedIndex].value+'&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";
		
		$onclick_tdk = "onChange=\"window.location.replace('?mod=tindakan_hemodialisa&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&did='+did.options[did.selectedIndex].value+'&ptiid='+ptiid.options[ptiid.selectedIndex].value+'&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";
		
		#if($from == '') $sqlh = ' and did='.$did; 
		#else $sqlh = ' and did=45';
		$sql = "SELECT name_short,did FROM department where 
				1=1 AND is_inactive='f' AND is_del='f' AND did = 81
				--did NOT IN(17,5,15) 
				$sqlh ORDER BY name_formal DESC";
		#echo $sql;
		$rs1 = $base->dbquery($sql);		
		//$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid";
		
		if($this->get_var('did')==""){
			//$def_did = $base->dbGetOne($sql);
			//$def_did = ($is_inp=='t')?54:$base->dbGetOne($sql);
			//$did = $def_did;
			$did = 81;
		}
		else{
			$def_did = $this->get_var('did');
		}
		if($from == ''){
			//$dept = $rs1->getMenu2('did',$did,true,0,0,"class=\"textbox\" style=\"width:280\" $onclick");
			$dept = $rs1->getMenu2('did',$did,false,0,0,"class=\"textbox\" $onclick");
		}
		else
			//$dept = $rs1->fields['name_short'];
			$dept = $rs1->getMenu2('did',$did,false,0,0,"class=\"textbox\" $onclick");

	/*
	// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
	if (!empty($ifirm_id)) $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = {$ifirm_id}");
	if ($fgid == 3) $addsql = " AND LOWER(a.tdkname) LIKE '%inhealth%'";
	else $addsql = " AND LOWER(a.tdkname) NOT LIKE '%inhealth%'";
	*/

	//echo $did;
    if ($did==5)$did=54;// tmp by ary req by dede
		$sql = "SELECT 	a.tdkname,a.ptiid 
				FROM 		poly_tdk_list a,poly_tdk_list_sub aa, poly_tdk_sub b 
				where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid AND a.tdkname NOT LIKE 'PRO CHARGE%' and b.did=$did 
						AND a.is_del='f' {$addsql}
				ORDER BY LOWER(tdkname)";
		#echo $sql;
    $rs2 = $base->dbquery($sql);
    if ($did==54)$did=5;// tmp by ary req by dede
		
		if($rs2->EOF){
			$sql = "SELECT '--".$base->getLang('Tidak ada Tindakan')."--' as tdkname,-1 as ptiid";
			$rs2 = $base->dbquery($sql);
			$tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,'class=textbox');
		}else{
			$tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,"class=textbox $onclick_tdk");
		}
		
		$default_hemo_dr = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_doc_hem'");
		$doc_id = $default_hemo_dr ?: $rs->fields['doctor_id'];
		$doc_id2 = $rs->fields['doctor_id_k'] ?: $this->S['userdata']->pid;

		$nurse_id = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
		if($did!=$nurse_id) {
			$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");		
			$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');
			$list_doc2 = '';
			//echo 'kadieu2';
		}
		else
		{
			$dok = $base->dbquery("select nama,pid from list_dokter 
									where is_discharged<>'t' and is_dead<>'t'
													AND empid IN (
														  SELECT a.empid
														  FROM doctor_dept a
															   JOIN department b ON b.did=a.did AND b.dept_code='hemodialisa'
														   )
									ORDER BY nama 
									");	
			$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');
			$dok->moveFirst();
			$list_doc_hemo2 = $dok->getMenu2('doc_id_hemo2',$rs->fields['doc_id_hemo2'],true,false,0,'class=textbox');
			$dok->moveFirst();
			$list_doc_hemo3 = $dok->getMenu2('doc_id_hemo3',$rs->fields['doc_id_hemo3'],true,false,0,'class=textbox');
			
			$dok2 = $base->dbquery("select nama,pid from list_perawat  
									where is_discharged<>'t' and is_dead<>'t'
									ORDER BY nama 										
											");
			$list_doc2 = $dok2->getMenu2('doc_id2', $doc_id2, true, false, 0, 'class=textbox');			
		}	
		
				
		// list kelas
		$sql = "(SELECT '".$base->getLang('TEST')."' as class_name,-1 as pttid) UNION SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.tarif_tdk !='0' order by pttid  ";
		
		if($rs->fields['hcid']=='0')
		{		
			$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.hcid='0' AND b.tarif_tdk !='0' order by pttid  ";
		}
		else
		{
			$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.hcid!='0' AND b.tarif_tdk !='0' order by pttid  ";
		}
				
		$rs2 = $base->dbquery($sql);


					
				// ============== BEGIN LIST NEW CLASS =================== //
				
				if($rs->fields['is_inpatient']=='t')
				{
					$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid!='0'";
					$rs_class=$base->dbquery($sq_class);
					
					$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox');
				
				}
				else
				{
					$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid='0'";
					$rs_class=$base->dbquery($sq_class);
					
					$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox');								
				}
				
				// $rs2->getMenu2('ptiid',$ptiid,true,false,0,'class=textbox style="width:280"');
				// SABTU 25 AGUSTUS 2007				
				// ============== END LIST NEW CLASS ===================//
			
			
					
    $vnama = (@intval($pid)==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
    
    	/*if($from == '') $obat = '';
			else*/ $obat = '<input class="btn btn-default" type="button" name="button" value="'.$base->getLang('Pmk Obat dan Alkes').'" onClick="popFullScreen2(\'?mod=patient_obat&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&weight='.$weight.'&height_2='.$height_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');return false;">';

  $vtub = '<input name="is_tub" type="checkbox" id="is_tub" value="t">';
  
  
  // by kel mengenai masalah tarif paket gitu
  if($ptiid!=0) {
	  $sqp = "select b.ptiid,a.regpid
				from regpatient a
					 inner join regpatient_package b on (b.regpid=a.regpid)
				where a.regpid = " . $regpid;
	  $rp = $base->dbQuery($sqp);
	  if($rp->EOF) {
		$tpl->assign('none_paket', 'none');
	  } else {	  	
		$sqpa = "
				select '' as tdkname, 0 as ptiid 
				union all
				select a.tdkname,a.ptiid
				from poly_tdk_list a
					join poly_tdk_list_sub aa on a.ptiid = aa.ptiid
					 inner join poly_tdk_sub b on (b.ptsid=aa.ptsid)
					 inner join poly_tdk_cost c on (c.ptiid=a.ptiid and c.bphid=21)
				where b.did=0 and c.bill_id = " . $ptiid;
		$rpa = $base->dbQuery($sqpa);
		
		$tpl->assign(array(
				'none_paket'	=>	'',
				'PKT'			=>	$base->getLang('paket') .' : ',
				'VPKT'			=>	$rpa->getMenu2('paket_id', $this->get_var('paket_id', 0), false, false, 0, 'class="textbox"'),
				));
	  }
	  $tpl->assign('none_paket', 'none');
  } else {
  	$tpl->assign('none_paket', 'none');
  }
  // by kel mengenai masalah tarif paket gitu
    
	$tpl->assign(array(
				'MESIN'				=>$base->getLang('Mesin'),
				'CATPER'			=>$base->getLang('Cat.').'<br/>'.$base->getLang('Rawat'),
				'Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' => $base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
				'Apakah_Anda_Yakin'	=>$base->getLang('apakah anda yakin'),
				'OBAT'				=>	$obat,
				'VDISP_HEADER'		=> ($rs->fields['is_inpatient']=='t')?'none':'',
				'NOREG' 			=> $this->get_admit_id($rs->fields['regpid']),
				'NRM' 				=> $this->get_medical_record_id($rs->fields['pid']),
				'NAME_UNIT' 		=> ($rs->fields['name_formal'] =='Hotel Service')? $base->getLang('Rawat Inap'): $rs->fields['name_formal'],
				'NAME_REAL' 		=> $vnama,
				'NAME_FAMILY' 		=> (@intval($pid)==0) ? '' : $rs->fields['name_marga'],
				'RUANG' 			=> $rs->fields['namabed'],
				'DOCTOR_ID' 		=> $rs->fields['doctor_id'],
				'IS_SUB'			=> ($from == '')?'<input name="is_subspecialist" type="checkbox" id="is_subspecialist" value="t">':'',
				'VTUB'       		=> '[FOC]',
				'TUB'      			=> $vtub,
				'PIL_DOK'			=>($from == '')?$list_doc:$list_doc,
				'PIL_DOK3'			=>($from == '')?$list_doc_hemo2:$list_doc_hemo2,
				'PIL_DOK4'			=>($from == '')?$list_doc_hemo3:$list_doc_hemo3,
				'PIL_DOK2'			=>($from == '')?$list_doc2:$list_doc2,
				'VDEPT'				=>$dept,
				'VTINDAK' 			=> $tdk,
				'VCLASS'			=>$kls,
				'REGPID'			=> $regpid,
				'JMID'				=> $jmid,
				'PID'				=> $this->get_var('pid'),
				'SID' 				=> MYSID,
				'NAME_DOKTER' 		=> $rs->fields['nama_dokter'],
                'STATUS'        => 'Konfirmasi Billing'# "Status"
			));

    $sql_new = "SELECT a.ptid, a.hemodialisa_ke, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
					   , c.cost_dr, d.class_name, a.diagnosa
                      , a.is_confirmed
					   , w.name_real as doctor_hemo2_name
					   , x.name_real as doctor_hemo3_name
					   , y.name_real as doctor_name
					   , a.paket_parent_ptid
					   , a.jml_tdk_paket,a.doctor_id_k as dokter_id_k
             , z.name_real as cuser 
             , a.shift
				FROM hemodialisa_tindakan_list a                    
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
					 LEFT JOIN person w ON a.doctor_id_hemo2 = w.pid
					 LEFT JOIN person x ON a.doctor_id_hemo3 = x.pid
					 LEFT JOIN person y ON a.doctor_id = y.pid
                     LEFT JOIN person z ON a.create_id = z.pid
				WHERE a.regpid=$regpid AND a.jmid = ".$jmid."
				ORDER BY a.ptid ASC";    
    /* if($_SESSION['userdata']->pid==1){
    echo '<pre>';
    echo $sql_new;   
    echo '</pre>';
    }*/
    $rs = $base->dbquery($sql_new);
    $this->_fill_static_tindakan($base,$tpl);
	
    $tpl->assign('SPLC', ($from == '')?'Subspecialist':'');
    
		//list tindakan
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql_new);
/*		
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
*/
		
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
			$tpl->assign(array('row'=>'','HAPUS'=>''));
			$tpl->assign('IS_TUB','');
		}else{
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" name=\"Hapus\" class=\"btn btn-danger\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		while (!$rs->EOF)
		{		
			$counter_paket = '';
			
			$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"Standar";						
			$sqn = "select c.name_formal
					from poly_tdk_list a,poly_tdk_list_sub aa, poly_tdk_sub b, department c
					where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid and b.did=c.did
						  and a.ptiid=".$rs->fields['ptiid'];	
			$vdep = '( '.$base->dbGetOne($sqn).' )';			
			
			// subspecialist    
			if($rs->fields['is_subspecialist'] == 't') { 
				$persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
				$rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
			} else {
				$rs->fields['tarif'] = $rs->fields['tarif'];	
			}
			
			// BILL
			//$jm = ($rs->fields['share_visite'] / 100) * ($rs->fields['tarif']);
			//echo $rs->fields['tarif'].'<br>';
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			//echo '('.$rs->fields['doctor_share_m'].' / 100) * '.$rs->fields['tarif'].' = '.$jm.'<br>';
			if($rs->fields['is_tub']=='f') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}		
			
			if (preg_match("/usg/i", $rs->fields['tdkname']))
				$tindakan_pasien = '<a href="?mod=tindakan_hemodialisa&cmd=medical_usg_notes&ptid='.$rs->fields['ptid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" onClick="NewWindow(this.href, \'usg_notes\', 900, 800, \'yes\');return false;">' . $rs->fields['tdkname'] . '</a>';
			else
				$tindakan_pasien = $rs->fields['tdkname'];
			
			if($rs->fields['ptsid']==30) $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'] . ' / ' . $this->_get_doctor_name($base, $rs->fields['dokter_id_k']);
			else $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'];
            
            if ($rs->fields["is_confirmed"]=='t')
            {

            	$doctor_name = $rs->fields['doctor_name'];
				$doctor_hemo2_name = $rs->fields['doctor_hemo2_name'];
				$doctor_hemo3_name = $rs->fields['doctor_hemo3_name'];
                $confm = "Confirmed";
				$is_confirm = "yes";
            }
            else
            {

    //         	$doctor_name = '<input type=""/>'; $rs->fields['doctor_name'];
				// $doctor_hemo2_name = $rs->fields['doctor_hemo2_name'];
				// $doctor_hemo3_name = $rs->fields['doctor_hemo3_name'];

            	$doctor_name = $rs->fields['doctor_name'];
				$doctor_hemo2_name = $rs->fields['doctor_hemo2_name'];
				$doctor_hemo3_name = $rs->fields['doctor_hemo3_name'];

				$location = "?mod=tindakan_hemodialisa&cmd=medical_treatment_confirm";
                $location .= "&desc=".$rs->fields['tdkname'];
                $location .= "&jmid=".$jmid;
                $location .= "&pid=".$pid;
                $location .= "&regpid=".$regpid;
                $location .= "&billid=".$rs->fields['ptid'];
                $location .= "&tarif=".$rs->fields['tarif'];
                
                $confm = "<input type=\"buttons\" style=\"color:white;background:#a90329;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\" value=\"Confirm\" id=\"confirmed\" />";
                $confm .= "<input type=\"hidden\" value=\"{$location}\" id=\"location\" />";
				$is_confirm = "no";
            }
            
            
			// cek kalo paket, order nya itu tindakan yang keberapa
			if($rs->fields['paket_parent_ptid']!='')
			{
				$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
												  FROM hemodialisa_tindakan_list 
												  WHERE paket_parent_ptid = ".$rs->fields['paket_parent_ptid']."
												  		AND ptid <> paket_parent_ptid
														AND tgl_tindakan <= '".$rs->fields['tgl_tindakan']."'");
				$dis_hapus='';
				$jml_ptid = $base->dbgetone("SELECT COUNT(ptid) FROM hemodialisa_tindakan_list WHERE paket_parent_ptid = {$rs->fields['ptid']}");
				if(($rs->fields['ptid'] == $rs->fields['paket_parent_ptid']) and ($jml_ptid>1))
				{
					$dis_hapus=' disabled=true; ';
				}
			}
			else
			{
				$counter_paket = '';
			}
			
			// $img_mesin = '<a href="?mod=hemodialisa_nomenu&cmd=hemodialisa_mesin&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'" onclick="popFullScreen(this.href);return false;"><img src="images/icons/modules/operasi.png" title="'.$base->getLang('Tambah Penggunaan Mesin').'" width="16" height="16" border="0" align="absmiddle"></a>';

			$img_mesin = '<a href="?mod=hemodialisa_nomenu&cmd=hemodialisa_mesin&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'" onclick="popFullScreen(this.href);return false;"><img src="images/icons/modules/operasi.png" title="'.$base->getLang('Tambah Penggunaan Mesin').'" width="16" height="16" border="0" align="absmiddle"></a>';
			
			$img_edit = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_edit&pid='.$pid.'&regpid='.$regpid.'&is_confirm='.$is_confirm.'&ptid='.$rs->fields['ptid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/edit.gif" title="'.$base->getLang('Edit').'" width="16" height="16" border="0" align="absmiddle"></a>';
			
			$catper = '<a href="?mod=hemodialisa_nomenu&cmd=hemodialisa_catper&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'" onclick="popFullScreen(this.href);return false;"><img src="images/data_medis.gif" title="'.$base->getLang('Catatan Perawatan').'" width="16" height="16" border="0" align="absmiddle"></a>';
			
			# adam :: add params tgl & jam
			$catpernew = '<a href="?mod=hemodialisa_nomenu&cmd=hemodialisa_catpernew&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'&jam_tdk='.$rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i').'&tgl_tdk='.date('d-m-Y', strtotime($rs->fields['tgl_tindakan'])).'" onclick="popFullScreen(this.href);return false;"><img src="images/data_medis.gif" title="'.$base->getLang('Catatan Perawatan').'" width="16" height="16" border="0" align="absmiddle"></a>';

			/*if($counter_paket > 0)
				$ket = '<br/>('.$base->getLang('Tindakan ke ').' : '.$counter_paket.')';
			else
			{
				if($rs->fields['jml_tdk_paket'] > 0)
					$ket = '<br><strong>[PAKET='.$rs->fields['jml_tdk_paket'].']</strong>';
			}*/
			if($rs->fields['paket_parent_ptid']!=''){
				if($counter_paket > 0){
						$ket = '<br/>('.$base->getLang('Tindakan ke ').' : '.$counter_paket.')';
				}		
				else
				{
					if($rs->fields['jml_tdk_paket'] > 0)
						$ket = '<br><strong>[PAKET='.$rs->fields['jml_tdk_paket'].']</strong>';
					$paket_utama = $tindakan_pasien;
				}
			}else{
				$ket='';
				if($paket_utama == $tindakan_pasien)
					$ket = '<br><strong>[PAKET]</strong>';
			}
				
			$tpl->assignDynamic('row',array(
					'TUB' => ($rs->fields['is_tub']=='f')?'<font color=red><b>&nbsp;[ FOC ]</b></font>':'',
					'VBG'=>($rs->fields['is_subspecialist']=='f')?'#DEE0E0':'#EFEEFD',
					//'KDID'    	=> $rs->fields['kdid'],	
                    'CONFM' => $confm,
                    'ISCONFM' => $is_confirm,
                    'TARIF' => $rs->fields['tarif'],                    				
                    'HEMO KE' => $rs->fields['hemodialisa_ke'],                    				
					'REGPID'  	=> $regpid,
					'VDOKTER'	=> $doctor_name,	
					'VDOKTER_HEMO2'	=> $doctor_hemo2_name,	
					'VDOKTER_HEMO3'	=> $doctor_hemo3_name,	
					'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
					//'ACT'		=> '&nbsp;' . $rs->fields['tdkname'].' '.$vdep,
					'ACT'		=> $tindakan_pasien.$ket,
					'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
					'VKELAS'	=> $rs->fields['class_name'],//$nama_kelas,
					'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
					'VDEL'		=> $rs->fields['ptid'],
					'VT'		=> $this->format_money($base,$rs->fields['tarif']),//$this->format_money($base,$rs->fields['tarif']),
					'JDK'		=> $this->format_money($base,$rs->fields['cost_dr']),//$this->format_money($base,$jdk),
					'JRS'		=> $this->format_money($base,$rs->fields['sales_rs']),//$this->format_money($base,$jrs),
					'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$this->_get_doctor_name($base, $rs->fields['dokter_id_k']),
					'VCATPER'	=>$catper,
					'VCATPERNEW'=> $catpernew,
					'HREFCATPERNEW'		=> '?mod=hemodialisa_nomenu&cmd=hemodialisa_catpernew&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'',
					'IMG_MESIN'	=>$img_mesin,
					'IMG_EDIT'	=>$img_edit,
					'Disabled_t'=> $dis_hapus,
                    'VUSER'     => $rs->fields['cuser'],
					'SID'		=> MYSID,
          'SHIFT'     => $rs->fields['shift'] ?: '-',
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
            
            $confm ="";
		}
				
		// START - paket yang masih aktif
		$sql =    "SELECT b.ptiid, b.tdkname, a.paket_parent_ptid as ptid,a.is_confirmed
						 , count( case when a.paket_parent_ptid = d.ptid THEN
						 				NULL
								  ELSE
								  		d.ptid
								  END) as jml
				   FROM hemodialisa_tindakan_list a, poly_tdk_list b, regpatient c, hemodialisa_tindakan_list d
				   WHERE a.regpid = c.regpid
						 AND a.ptiid = b.ptiid 
						 AND c.pid = ".$pid."
						 AND a.ptid = d.paket_parent_ptid
						 AND a.is_paket_closed IS NOT TRUE
				   GROUP BY b.ptiid, b.tdkname, a.paket_parent_ptid,a.is_confirmed
				   HAVING count(case when a.paket_parent_ptid = d.ptid THEN
									NULL
								else
									d.ptid
								end) < max(a.jml_tdk_paket)";
		$rs_lanjut = $base->dbquery($sql);				
		
		if($rs_lanjut->EOF)
		{
			$tpl->assign('DISPLANJUTPAKET','style="display:none"');
			$tpl->assign('rowlanjut','');
		}			
		
		while(!$rs_lanjut->EOF)
		{
			$counter_paket = $base->dbgetone("SELECT COUNT(ptid)
											  FROM hemodialisa_tindakan_list 
											  WHERE regpid = ".$regpid." AND 
											  		paket_parent_ptid = ".$rs_lanjut->fields['ptid']." AND
											  		ptid <> paket_parent_ptid AND
											  		ptiid = ".$rs_lanjut->fields['ptiid']);
			
			if($counter_paket > 0)
			{
				$fungsi = 'Sudah ada tindakan di registrasi yang sama';
			}
			else if(($rs_lanjut->fields['is_confirmed'] =='') or ($rs_lanjut->fields['is_confirmed'] =='f'))
			{
				$fungsi = $base->getLang('Belum Dikonfirmasi');
			}
			else
			{
				$fungsi = '<input name="submit" type="submit" value="save">';
			}
			
			$tpl->assignDynamic('rowlanjut',array(
				'PTID' 	=> $rs_lanjut->fields['ptid'],
				'tgllanjut'		=> date('d-m-Y'),
				'VHH'		=> date('H'),
				'VMM'		=> date('i'),
				'VPAKETHEMO' 	=> $rs_lanjut->fields['tdkname'],
				'LANJUT'		=> $base->getLang('Lakukan Tindakan Ke'),
				'VJML' 			=> $rs_lanjut->fields['jml'] + 1,
				'VFUNGSILANJUT' => $fungsi,
			));
			$tpl->parseConcatDynamic('rowlanjut');
			$rs_lanjut->movenext();
		}
		// END - paket yang masih aktif
		$jam_sekarang = date("H");
		if($jam_sekarang >= 6 && $jam_sekarang <= 14){
			$selected_pagi = 'selected';
			$selected_sore = '';
			$selected_malam = '';
		}else if($jam_sekarang >= 15 && $jam_sekarang <= 23){
      $selected_pagi = '';
      $selected_sore = 'selected';
      $selected_malam = '';
		}else{
			$selected_pagi = '';
      $selected_sore = '';
      $selected_malam = 'selected';
		}

		$tpl->assign(array(
			'TAMBAHTINDAKANBARU'	=> $base->getLang('Tambah Tindakan Baru'),
			'DAFTARPAKET'	=> $base->getLang('Daftar Paket Yang Masih Aktif'),
			'NAMAPAKET'		=> $base->getLang('Nama Paket'),
            'LANJUTAN'		=> $base->getLang('Lanjutan'),
			'AKSI'			=> $base->getLang('Fungsi'),
			'VSELECTED_PAGI'	=> $selected_pagi,
			'VSELECTED_SORE'	=> $selected_sore,
			'VSELECTED_MALAM'	=> $selected_malam,
			'DISPADDPAKET'		=> '',//($counter_paket > 0) ? 'style="display:none"' : '',
			'PKT'				=>	''.$base->getLang('Isi Jumlah Tindakan Jika Paket').'',
			'JUMLAHTINDAKAN'	=>	$base->getLang('Jumlah Tindakan').' : '.'<input type="text" name="jmltdkpaket" value="" size=3>',
		));
		
    $this->tpl = $tpl;		

  }/*}}}*/
  
  function sub_hemodialisa_stok($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('hemodialisa_stok.html');
	$tpl->defineDynamicBlock('row');	
  	$ptiid = $this->get_var('ptiid');
	$key = $this->get_var('key');	
	
	$diagnosa_s=$this->get_var('diagnosa_s');
	$diagnosa_o=$this->get_var('diagnosa_o');
	$diagnosa_a=$this->get_var('diagnosa_a');
	$diagnosa_p=$this->get_var('diagnosa_p');
	
	$bmi=$this->get_var('bmi');
	$c_vr=$this->get_var('c_vr');
	$pr=$this->get_var('pr');
	$bp=$this->get_var('bp');
	
	$weight=$this->get_var('weight');
	$height_2=$this->get_var('height_2');
	$textarea_2=$this->get_var('textarea_2');
	
	// TEST ATUH ... !
	//print 'D S 		  : ' . $diagnosa_s . '<br>';
	//print 'D O 		  : ' . $diagnosa_o . '<br>';
	//print 'D A        : ' . $diagnosa_a . '<br>';
	//print 'D P        : ' . $diagnosa_p . '<br>';
	//print 'bmi        : ' . $bmi . '<br>';
	//print 'bp         : ' . $bp . '<br>';
	//print 'pr 		  : ' . $pr . '<br>';
	//print 'weight     : ' . $weight . '<br>';
	//print 'height_2   : ' . $height_2 . '<br>';
	//print 'textarea_2 : ' . $textarea_2 . '<br>';
	//print 'c_vr 	  : ' . $c_vr . '<br>';
	
	$tpl->assign(array(
		'diagnosa_s'=>$diagnosa_s,
		'diagnosa_o'=>$diagnosa_o,
		'diagnosa_a'=>$diagnosa_s,
		'diagnosa_p'=>$diagnosa_p,
		'bmi'=>$bmi,
		'bp'=>$bp,
		'pr'=>$pr,
		'height_2'=>$height_2,
		'weight'=>$weight,
		'textarea_2'=>$textarea_2,
		'c_vr'=>$c_vr,
		));
		
	//die();
	
	$tpl->assign(array(
		'SEARCH'		=>	'Keyword',
		'VSEARCH'		=>	$key,
		'PTIID'			=>	$ptiid,
	));
	
	$sql = "
			select a.id_stok,b.kode_brg,b.nama_brg
				   ,b.kode_satuan,a.jumlah,a.jumlah_terima
			from stok_gudang_kecil a, mst_barang b
			where a.kode_brg=b.kode_brg and a.kode_gk=36 
			";
	$sql .= ($key!='') ? " and lower(b.nama_brg) like '%%".strtolower($key)."%%'" : "";
	$sql .= " order by b.nama_brg, b.kode_brg";
	$p = new TeraNavbar($base);	
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++) 
	{
	  $l .= $links[$y] . "&nbsp;&nbsp;";
	}	
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF) $tpl->assign('row','');
	else {
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VKODE'		=>	$rs->fields['kode_brg'],
				'VITEM'		=>	$rs->fields['nama_brg'],
				'VSAT'		=>	$rs->fields['kode_satuan'],
				'VSTOK'		=>	$rs->fields['jumlah_terima'],
				'IDSTOK'	=>	$rs->fields['id_stok'],
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$tpl->assign(array(
				'Kode Item'	=> $base->getLang('Kode Item'),
				'Nama Item'	=> $base->getLang('Nama Item'),
				'Satuan'	=> $base->getLang('Satuan'),
				'Stok'		=> $base->getLang('Stok'),
				'Jumlah'	=> $base->getLang('Jumlah'),
				'Simpan'	=> $base->getLang('Simpan'),
				'Select Item'=> $base->getLang('Select Item'),
			));
		}
	}	
	
	$this->tpl = $tpl;
  }	/*}}}*/
  
  function sub_hemodialisa_stok_act($base)/*{{{*/
  {  	
  	$ptiid = $this->get_var('ptiid'); 
	
	$diagnosa_s=$this->get_var('diagnosa_s');
	$diagnosa_o=$this->get_var('diagnosa_o');
	$diagnosa_a=$this->get_var('diagnosa_a');
	$diagnosa_p=$this->get_var('diagnosa_p');
	
	$bmi=$this->get_var('bmi');
	$c_vr=$this->get_var('c_vr',0);
	$pr=$this->get_var('pr');
	$bp=$this->get_var('bp');
	
	$weight=$this->get_var('weight');
	$height_2=$this->get_var('height_2');
	$textarea_2=$this->get_var('textarea_2');
	 	
	if($this->P['id_stok']!='')
	{
		foreach($this->P['id_stok'] as $k => $v)
		{
			if(!$ok) break;			
			$sql = "update stok_gudang_kecil set jumlah=(jumlah - ".$this->P['jumlah'][$v].") where id_stok=".$v;
			$ok = $base->dbQuery($sql);
		}
	}
	else
	{
		/*
			die("<script langueage='javascript'>document.location='?mod=patient_ops&cmd=select_diagnosa&c_vr=$c_vr&regpid=$regpid&pid=$pid&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&SID=".MYSID."');window.close();");
		*/
		die('<script language="javascript">window.location.replace(\'hemodialisa_stok&ptiid='.$ptiid.'&'.MYSID.'\');</script>');
	}
		
		
	if($c_vr!=0)
	{	
		/*
		die("<script langueage='javascript'>window.opener.location.replace(='?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();</script>");
		*/
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}
	else
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
  	
  
  }/*}}}*/

	//==============================private==================
  function _fill_static_tindakan($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

		$tpl->assign(array(
			'FROM'			=> $this->get_var('from'),
			'NO_REG'  		=> $base->getLang('No Registrasi'),
			'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
			'NO_RM'  		=> $base->getLang('No. Rekam Medis'),
			'INFO'  		=> $base->getLang('Info Ruang Inap'),
			'UNIT'  		=> $base->getLang('Departemen')." / Unit",
			'DOKTER'  		=> $base->getLang('Dokter Pemeriksa'),
			'TANGGAL'  		=> $base->getLang('Tanggal'),
			'CLASS'  		=> $base->getLang('Kelas'),
			'WAKTU'  		=> $base->getLang('Jam'),
			'TINDAKAN'  	=> $base->getLang('Tindakan'),
			'CATATAN'  		=> $base->getLang('Catatan'),
			'DEPT'			=> $base->getLang('Departemen'),
			'TINDAK'		=> $base->getLang('Tindakan'),
			'DATENOW'  		=> dateparse::get_combo_option_date(date('d',time())),
			'MONTHNOW'  	=> dateparse::get_combo_option_month(date('m',time())),
			'YEARNOW'  		=> dateparse::get_combo_option_year($cury,$sy,$ey),
			'TIMENOW'  		=> date('H:i',time()),
			'TITLE'   		=> $base->getLang('List Tindakan Medis Pasien'),
			'SAVE'  		=> $base->getLang('Simpan'),
			'TUTUP'   		=> $base->getLang('Tutup'),
			'NOR'   		=> $base->getLang('Normal'),
			'SPLC'			=> $base->getLang('Subspecialist'),
			
			'Tarif'			=> $base->getLang('Tarif'),
			'Jasa_Medik'	=> $base->getLang('Jasa Medik'),
			'Dokter'		=> $base->getLang('Dokter'),
			'Rumah_Sakit'	=> $base->getLang('Rumah Sakit'),
			'Dokter_/_Perawat'	=> $base->getLang('Dokter')." / ".$base->getLang('Perawat')."",
			'Dokter_Konsulen'	=> $base->getLang('Dokter Konsulen'),
			//'Dokter_/_Perawat'	=> $base->getLang('Dokter / Perawat'),			
			
			'SID'			=> MYSID,
			
			'NURSE'			=> $base->getLang('perawat'),
    ));
  }/*}}}*/

  function sub_add_tindakan($base)/*{{{*/         // ini hanya untuk rehab medik
  {	
	//	 if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->kcfg['soft_error'] = true;

		$base->db->beginTrans();

		$doctor_id = $this->get_var('doctor_id');
    $regpid = $this->get_var('regpid');
		$pid=$this->get_var('pid');
    $tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu').':00';	
    $doc_id=$this->get_var('doc_id');
		$jmltdkpaket = $this->get_var('jmltdkpaket');
		$hemo_ke = $this->get_var('hemo_ke');
		$jmid = $this->get_var('jmid');
	
		if($doc_id=='')
			die("<script>alert('HARAP MEMILIH DOKTER');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
		
		$ptiid=$this->get_var('ptiid');
		$pttid=$this->get_var('pttid'); // ROMBAK KODING => SEBENARNYA ID CLASS (25 Agustus 2007)

		$pttid = ($this->get_var('pttid') !='-1')? $this->get_var('pttid'): '';
		
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);

		// insert order dulu kalo belum ada
		if ($jmid == 0)
		{
	    $sql = "SELECT * FROM jangmed_order WHERE jmid = -1";
	    $rs = $base->dbQuery($sql);

	    $tm = $rs->UserTimeStamp($tm);
	    if ($tm == '') $tm = date('Y-m-d H:i',time());

	    $rec['jmid']				= $base->dbGetOne("SELECT NEXTVAL('jangmed_order_jmid_seq')");
			$rec['regpid']			= $regpid;
			$rec['did']     		= $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'hemodialisa'");
	    $rec['tgl_order']		= $tm;
	    $rec['hcid']    		= $pttid;
	    $rec['tester_id']		= $this->get_var('doc_id') == '' ? -1 : $this->get_var('doc_id');
	    $rec['diagnosa']		= $this->get_var('diagnosa');
	    $rec['status']			= 'f';
	    $rec['create_id'] 	= $_SESSION['userdata']->pid;
			$rec['modify_id'] 	= $_SESSION['userdata']->pid;
	    $rec['is_finished']	= 'f';

	    $sqli = $base->db->GetInsertSQL($rs,$rec);
	    $rs = $base->dbQuery($sqli);

	    $jmid = $rec['jmid'];
		}

    $sql = "SELECT * FROM hemodialisa_tindakan_list WHERE 1=2";
    $rs = $base->dbquery($sql);

    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());

		$record = array();
		$record['tgl_tindakan'] = $tm;
		$record['hemodialisa_ke'] = $this->get_var('hemo_ke');
		$record['ptiid'] = $this->get_var('ptiid');
		$record['regpid'] = $this->get_var('regpid');
		$record['doctor_id'] = ($this->get_var('doc_id') == '')?-1:$this->get_var('doc_id');
		if($this->get_var('doc_id_hemo2')){
			$record['doctor_id_hemo2'] = $this->get_var('doc_id_hemo2');
		}

		if($this->get_var('doc_id_hemo3')){
			$record['doctor_id_hemo3'] = $this->get_var('doc_id_hemo3');
		}
		$record['doctor_id_k'] = $this->get_var('doc_id2');
		$record['diagnosa'] = $this->get_var('diagnosa');
		$record['is_subspecialist']=$this->get_var('is_subspecialist','f');
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['is_tub'] = $this->get_var('is_tub','n');
		$record['paket_id'] = $this->get_var('paket_id');
		$record['status'] = 'hemodialisa'; // untuk membedakan bahwa ini dari hemodialisa		
		$record['jmid'] = $jmid;
		$record['shift'] = $this->get_var('shift');
				
		if($jmltdkpaket > 1)
		{
			$ptid = $base->dbgetone("SELECT nextval('hemodialisa_tindakan_list_ptid_seq')");
			$record['ptid'] = $ptid;
			$record['paket_parent_ptid'] = $ptid;
			$record['jml_tdk_paket'] = $jmltdkpaket;			
		}

	    if($this->get_var('Submit') !='')
		{			
			// ============= BEGIN CEK UNTUK POLY TDK LIST ================== //
			
			$cek_fgid_pasien="SELECT B.fgid 
							  FROM regpatient A, insurance_firm B 
							  WHERE A.ifirm_id = B.ifirm_id 
							  		AND A.pid='$pid' 
									AND A.regpid='$regpid'";
			$fgid_=$base->dbGetOne($cek_fgid_pasien);
			
			if($fgid_== NULL)
				$fgid_=1;
			else
				$fgid_=$fgid_;
			
			$cek_id_doc="SELECT A.ttid FROM person A WHERE A.pid='$doc_id'";
			$ttid_2=$base->dbGetOne($cek_id_doc);
			if($ttid_2=='') $ttid_2=1;
				
				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid='$pttid' 
							  	AND A.ptiid='$ptiid'
							  	AND A.ttid='$ttid_2' 
							  	AND A.fgid='$fgid_'
							  	AND periode_start <= '".$periode_date."' 
							  	AND is_active ='t' 
							  	AND tarif_tdk > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
			$pttid_new=$base->dbGetOne($sql_cek_);
						
			// kalau tarif kosong coba cek group tarif umum
			if($pttid_new=='')
			{
				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid='$pttid' 
								AND A.ptiid='$ptiid' 
								AND A.ttid='$ttid_2' 
								AND A.fgid='$fgid_'
							 	AND periode_start <= '".$periode_date."' 
								AND is_active ='t' 
								AND tarif_tdk > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$pttid_new=$base->dbGetOne($sql_cek_);
			}
			
			// kalau masih kosong juga batal input
			if($pttid_new=='')
			{		
				die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif').'\');window.location.replace(\'?mod=tindakan_hemodialisa&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');			
					
			}

			if($this->get_var('doc_id_hemo2')){

				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid='$pttid' 
							  	AND A.ptiid='$ptiid'
							  	AND A.ttid='$ttid_2' 
							  	AND A.fgid='$fgid_'
							  	AND periode_start <= '".$periode_date."' 
							  	AND is_active ='t' 
							  	AND cost_dr_hemo2 > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$pttid_new=$base->dbGetOne($sql_cek_);

				if($pttid_new=='')
				{					
					die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif Untuk Dokter Hemo 2').'\');window.location.replace(\'?mod=tindakan_hemodialisa&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');			
						
				}

			}

			if($this->get_var('doc_id_hemo3')){

				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid='$pttid' 
							  	AND A.ptiid='$ptiid'
							  	AND A.ttid='$ttid_2' 
							  	AND A.fgid='$fgid_'
							  	AND periode_start <= '".$periode_date."' 
							  	AND is_active ='t' 
							  	AND cost_dr_hemo3 > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$pttid_new=$base->dbGetOne($sql_cek_);

				if($pttid_new=='')
				{					
					die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif Untuk Dokter Hemo 3').'\');window.location.replace(\'?mod=tindakan_hemodialisa&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');			
						
				}

			}
			
			$record['pttid'] = $pttid_new;
			
			
			// ============== END CEK UNTUK POLY TDK LIST ================== //
							
			$sql = $base->db->getInsertSQL($rs,$record);

			$rs = $base->dbquery($sql);
						
			 //autoconfirm jika config true
			LoadClass('modules.person.patient.tindakan_hemodialisa');                
			$konfirm = new tindakan_hemodialisa($base,'_dummy');
			$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_hemo' ");
			if($cekaut=='t'){
				
				$konfirm->Q['jmid'] = $jmid;
				$konfirm->Q['pid'] = $pid;
				$konfirm->Q['billid'] = $base->dbGetOne("select currval('hemodialisa_tindakan_list_ptid_seq')");
				$konfirm->Q['regpid'] = $regpid;
				$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$record['ptiid']);
				$konfirm->Q['from'] = 'registrasi';
				 
				$konfirm->sub_medical_treatment_confirm($base);
			}
			
			if($base->db->debug==true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}
			
			if ($rs == false)
			{
				$this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
				$base->db->rollBackTrans();
			}
			else
			{
				$base->db->commitTrans();
					
			}
			$base->kcfg['soft_error'] = false;
		}

		
    	$from = $this->get_var('from');
    	if($from == '') {
			die('<script language="javascript">window.location.replace(\'?mod=tindakan_hemodialisa&jmid='.$jmid.'&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
		}
			//return $this->sub_list_tindakan($base);
    	else 
		{
			die('<script language="javascript">window.location.replace(\'?mod=hemodialisa_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
  		}
  
  }/*}}}*/
  
  
	function sub_del_tindakan($base)/*{{{*/
	{				
		$regpid = @intval($this->get_var('regpid'));
		$pid		= @intval($this->get_var('pid'));
		$del		= $this->get_var('del');
		$jmid		= $this->get_var('jmid');
		$tin		= '';
		$now_pid 	= $_SESSION['userdata']->pid;
		$is_tub 	= $this->get_var('vis_tub');
  		$temp_soap  = $this->get_var('temp_soap',0);
		$hemodialisa_tindakan_list 	= $this->get_var('hemodialisa_tindakan_list');		
  		// =========== BEGIN LIEUR...!
  			
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr',0);
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		
		  
  		// =========== END LIEUR ...!
		
	   if(!empty($del))
	   {	
			if(empty($is_tub)) {
				#$base->db->debug = true;
				foreach($del as $k=>$v)
				{
					$bill=$base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE regpid='{$regpid}' AND bphid='42' AND bill_id='{$del[$k]}'");			
					if($bill=='')
					{
						$create_id = $base->dbGetOne("SELECT create_id FROM patient_tindakan WHERE ptid=".$del[$k]);												
						if($hemodialisa_tindakan_list=='t') $sql="delete from hemodialisa_tindakan_list where ptid='".$del[$k]."'";
						else $sql="delete from hemodialisa_tindakan_list where ptid='".$del[$k]."'";
						$rs = $base->dbquery($sql);
					}
					else
					{
						$tin .='- '.$base->dbGetOne("SELECT b.tdkname FROM hemodialisa_tindakan_list a,poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.ptid='".$del[$k]."'")."\\n";
					}
				}
				
				if($hemodialisa_tindakan_list==NULL) 
				{
					$sqj = "select ptid from hemodialisa_tindakan_list where regpid=".$regpid;
					$rj = $base->dbQuery($sqj);
					if($rj->EOF) 
					{
						//$sql = "delete from jangmed_order where did=(SELECT did FROM department WHERE dept_code='hemodialisa') AND regpid=".$regpid;
						//$base->dbQuery($sql);
						//$deleteorder = true;
					}
				}
			} else { // perlakuan untuk tindakan yang pakai tub
				foreach($del as $k=>$v)
				{
					$sqc = "select is_tub from hemodialisa_tindakan_list where ptid=".$del[$k];
					$rc = $base->dbGetOne($sqc);
					$is_tub = ($rc=='t')?'f':'t';
					$sql = "update hemodialisa_tindakan_list set is_tub = '".$is_tub."' where ptid=".$del[$k];
					$rs = $base->dbQuery($sql);
				}
			}
      
			if($tin!='')
			{
				$pesan="".$base->getLang('Tindakan')." \\n \\n".$tin." \\n".$base->getLang('Tidak bisa dihapus karena pembayaran pasien telah selesai dilakukan')." ! \\n\\n".$base->getLang('Harap konfirmasi dengan bagian keuangan dan bagian kasir')."";				
				
				if($temp_soap==0)
				{				
					die('<script language="javascript">
						window.alert("'.$pesan.'");
						window.location.replace(\'?mod=tindakan_hemodialisa&jmid='.$jmid.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\'); '.(($deleteorder) ? 'window.opener.location.replace(\'?mod=hemodialisa_detail&cmd=list_order_hemo\');window.close();' : '').'
			</script>');
			
				}
				else
				{
					die('<script language="javascript">
						window.alert("'.$pesan.'");
						window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
			</script>');
				
				}
			}
		}
				
		if($temp_soap==0)
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=tindakan_hemodialisa&jmid='.$jmid.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\'); '.(($deleteorder) ? 'window.opener.location.replace(\'?mod=hemodialisa_detail&cmd=list_order_hemo\');window.close();' : '').'
			</script>');
  		}
		else
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
			</script>');
		
		}
		
		
  }/*}}}*/
  
  
  // -------- Start : Medical Treatment Lewat Patient Note ----------- //
  function sub_medical_treatment($base)/*{{{*/
  {
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
	
    $d = new dateparse;
  	$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('medical_treatment_patient.html');
		$tpl->defineDynamicBlock('row');
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
		if($regpid==0 || $regpid=='')
        {
        	die("<h3><center><br><br><font color=red><b>".$this->error_message($base,4)."<BR></b></font><br><br></center></h3>");
        }	
        
        
        $tpl->assign(array(
			'REGPID' => $regpid,
            'PID' => $pid,
            ));
        
	
		$sql="SELECT A.ptid,A.tgl_tindakan,A.diagnosa,B.ptiid,B.tdkname
							,(CASE WHEN A.is_tub='f' AND C.cost_dr IS NOT NULL THEN
								(C.tarif_tdk - C.cost_dr)
							 ELSE
								C.tarif_tdk
							 END) AS tarif,C.cost_dr,C.sales_rs,
                             D.name_real AS nama_dokter
							,E.class_name,A.is_subspecialist,
                            A.is_tub,A.doctor_id_k AS dokter_id_k
							, B.ptsid 
                            ,z.is_confirmed
					FROM patient_tindakan A
    					INNER JOIN poly_tdk_list B ON A.ptiid=B.ptiid
    					LEFT JOIN poly_tdk_tarif C ON A.pttid=C.pttid
    					INNER JOIN person D ON A.doctor_id=D.pid
    					LEFT JOIN hotel_class E ON C.hcid=E.hcid
                        LEFT JOIN bill_patient_row z ON (a.ptid=z.bill_id)
					WHERE COALESCE(A.status,'0')<>'1' AND (A.regpid={$regpid})
					ORDER BY A.tgl_tindakan
				";
    //echo '<pre>'.$sql.'</pre>';
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);		
		$tpl->assign('PREVNEXT',$l);
	
		if ($rs->EOF)
		{
			$tpl->assign(array('row'=>'','HAPUS'=>''));		
		}else{
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",			
			));
		}
		while (!$rs->EOF)
		{
			if($rs->fields['is_tub']=='f') 
                $foc = '<font color="red"><b>[FOC]</b></font>';
			else $foc = '';
			
			if($rs->fields['ptsid']==97 || ($rs->fields['ptsid']==8 && preg_match("/USG/i", $rs->fields['tdkname'])))
			{
				$rs->fields['tdkname'] = '<a href="?mod=tindakan_pasien_inap&cmd=medical_usg_notes&ptid='.$rs->fields['ptid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" onClick="NewWindow(this.href, \'usg_notes\', 900, 800, \'yes\');return false;">' . $rs->fields['tdkname'] . '</a>';
			}
			else
			{
				$rs->fields['tdkname'] = $rs->fields['tdkname'];
			}
            
            if ($rs->fields["is_confirmed"] == "t")
            {
                $is_confirm = "yes";
            }                    
            else
            {
                $is_confirm = "no";
            }
			
			$tpl->assignDynamic('row',array(					
						'VBG'=>($rs->fields['is_subspecialist']=='f')?'#DEE0E0':'#EFEEFD',							
						'REGPID'  	=> $regpid,
                        'ISCONFM' => $is_confirm,
						'VDOKTER'	=> $rs->fields['nama_dokter'],	
						'VNURSE'	=> $this->_get_doctor_name($base, $rs->fields['dokter_id_k']),
						'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),					
						'ACT'		=> $rs->fields['tdkname'],
						'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'] . $foc,
						'VKELAS'	=> $rs->fields['class_name'],//$nama_kelas,
						'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
						'VDEL'		=> $rs->fields['ptid'],
						'VT'		=> $this->format_money($base,$rs->fields['tarif']),//$this->format_money($base,$rs->fields['tarif']),										
						'SID'		=> MYSID
					));
					
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->_fill_static_tindakan($base,$tpl);
		
		//RIO [Wed Jan 13 13:49:18 WIT 2010] : Kondisi jika pasien sudah discharge, form entry tidak di tampilkan 
		if($this->is_orderable($base,$regpid)==false)
		{
			$tpl->assign('TAMBAHAN','<h2><center><br><br><font color=red><b>'.$this->error_message($base,5).'</b></font><br><br></center></h2>');
		}
		else
		{
			$tpl->assign('TAMBAHAN', $this->sub_medical_treatment_add($base),'template');
		}
		
		$this->tpl = $tpl;
  }/*}}}*/
  
    function sub_medical_treatment_add($base)/*{{{*/
    {
        $tpl    = $base->_get_tpl('medical_treatment_add.html');
        $tpl->defineDynamicBlock(array('row','row2'));
        $regpid = $this->get_var('regpid');
        $pid    = $this->get_var('pid');
        $hide   = $this->get_var('hide');
        $this->_fill_static_tindakan($base,$tpl);
        // Pasien perusahaan or bukan
    	$sql       = "SELECT ifirm_id FROM regpatient WHERE regpid=$regpid";
    	$ifirm_id  = $base->dbGetOne($sql);
        // start : department
        /*$sqd = "SELECT name_short,did FROM department where 
        1=1 AND is_inactive='f' AND is_del='f' 
        --did NOT IN(17,5,15) 
        ORDER BY name_short ASC";	*/
        $sqd = "SELECT c.name_short,c.did FROM poly_tdk_list a, poly_tdk_sub b, department c
        WHERE a.ptsid=b.ptsid AND c.did=b.did GROUP BY c.did,c.name_short ORDER BY c.name_short ASC";
        $rd  = $base->dbquery($sqd);		
    	$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid";	
    	if($this->get_var('did')=="") {
    		$def_did = $base->dbGetOne($sql);
    		$did     = $def_did;
    	} else {
    		$def_did = $this->get_var('did');
    		$did     = $def_did;
    	}	
	
    	$onclick = "onChange=\"window.location.replace('?mod=tindakan_pasien_inap&cmd=medical_treatment&pid=$pid&regpid=$regpid&hide=$hide&did='+this.value+'&".MYSID."');\"";
    	$dept    = $rd->getMenu2('did',$def_did,true,0,0,"class=\"textbox\" style=\"width:280\" $onclick");
    	// end   : department
        // start : dokter
      	$sqdoc   = "SELECT doctor_id, is_inpatient, dsid, req_hcid,current_bed_nr FROM regpatient WHERE regpid=$regpid"; 	
		$rdoc    = $base->dbQuery($sqdoc);
        $doc_id  = $rdoc->fields['doctor_id'];
	
    	$id_rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
    	if($did != $id_rehab) 
    	{	
    		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");	
    		$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');	
    		$list_nurse = '';
    		$vnonenurse = 'none';
    	}
    	else 
    	{		
    		$dok = $base->dbQuery("SELECT nama, pid FROM list_dokter 
            WHERE is_discharged='f' AND is_dead='f' AND empid IN (
            SELECT a.empid FROM doctor_dept a JOIN department b ON b.did=a.did AND b.dept_code='rehab'
		    ) ORDER BY nama");
    		$list_doc   = $dok->getMenu2('doc_id', $doc_id, false, false, 0, 'class="textbox"');
    		$nurse      = $base->dbQuery("SELECT nama, pid FROM list_perawat WHERE is_discharged='f' AND is_dead='f' AND empid NOT IN (112,113)");
    		$list_nurse = $nurse->getMenu2('nurse_id', $nurse_id, false, false, 0, 'class="textbox"');
    		$vnonenurse = '';
	    }
	    // end : dokter
    	//kelas
    	if($rdoc->fields['current_bed_nr']!='')
    		$curr_hcid = $base->dbgetone("SELECT hcid FROM vhotel_allbed WHERE hbid = ".$rdoc->fields['current_bed_nr']);
    	else
    		$curr_hcid = 0;
    	
    	if($rdoc->fields['is_inpatient']=='t')
    	{	
			$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid!='0'";
			$rs_class=$base->dbquery($sq_class);					
			$kelas = $rs_class->getMenu2('vhcid',$curr_hcid,false,false,0,'class=textbox');				
    	}
    	else
    	{
			$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid='0'";
			$rs_class=$base->dbquery($sq_class);					
			$kelas = $rs_class->getMenu2('vhcid',0,false,false,0,'class=textbox');			
        }
	
        $tpl->assign(array(
			'VKELAS'	=>	$kelas,
        ));
        //echo $did."asd";
        if ($did==5) $did=54;// tmp by ary req by dede
        /*$sql = "SELECT a.tdkname, a.ptiid
        		FROM poly_tdk_list a, poly_tdk_sub b
        		WHERE a.ptsid=b.ptsid and b.did=$did AND b.ptsid <> 99 
        			  
        			  AND a.ptsid NOT IN (
        						  SELECT e.ptsid FROM or_jenis d, poly_tdk_sub e
        						  WHERE e.did=d.did
        								)
        				
        		ORDER BY a.specialdata, LOWER(a.tdkname) 	
        		";*/
        
        //declare array ptiid yg tdk dijamin ERIK===========================
        $ifirm_id = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
        if(!empty($ifirm_id)){
            $sql_nj = "SELECT service_id from insurance_exception a where ifirm_id = $ifirm_id and a.bphid =3";
            $res_nj = $base->dbquery($sql_nj);
            while(!$res_nj->EOF)
		    {
                $pttid_nj	=	$res_nj->fields['service_id'];
                $ar_ptiid_nj[$pttid_nj] = $pttid_nj;
                $res_nj->moveNext();  
            }
        }
                
                
        $sql = "
		SELECT * FROM (
				--SELECT '<b>CONSULTATION ONLY</b>' as tdkname, -1 as ptiid
				--UNION ALL
				SELECT a.tdkname, a.ptiid
				FROM poly_tdk_list a, poly_tdk_sub b
				WHERE a.ptsid=b.ptsid and b.did=$did AND b.ptsid NOT IN (99,116) AND a.ptiid <> -1 
							AND a.is_del='f'
		) x
		ORDER BY LOWER(x.tdkname)
		";
        //echo $sql;
        $rs2 = $base->dbquery($sql);
        $count_row= $rs2->RecordCount();
        $count_row= round(@intval($count_row) / 2);
        $sisa_count_row = @intval($count_row) % 2;
        if ($did==54) $did=5;// tmp by ary req by dede
        
        $pttid = @intval($this->get_var('pttid', $rdoc->fields['req_hcid']));

	if($rs2->EOF) 
	{
		$tpl->assign('row', '');
	}
	else
	{
    $no=1;
		while(!$rs2->EOF)
		{
			// start : kelas      
			if($rdoc->fields['is_inpatient']=='t')
			{
					$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid!='0'";
					$rs_class=$base->dbquery($sq_class);					
					$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox');				
			}
			else
			{
					$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid='0'";
					$rs_class=$base->dbquery($sq_class);					
					$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox');								
            }      
			// end : kelas
			$rs2ptiid = $rs2->fields['ptiid'];
            $hasil_nj = 0;
            if(!empty($ar_ptiid_nj[$rs2ptiid])){
                $hasil_nj = 1;		          	              
		    }
			if($no<=$count_row)
            {
			 
				  $tpl->assignDynamic('row', array(
                      'nj_ptiid'    => $hasil_nj,
					  'ptiid'		=>	$rs2->fields['ptiid'],
					  'VNAMA'		=>	$rs2->fields['tdkname'],
					  'CLASS'		=>	$base->getLang('Kelas'),
					  'VCLASS'	=>	$kls,
				  ));
				
				  $tpl->parseConcatDynamic('row');
                  
                  if ($sisa_count_row == 1 && ($count_row ==1))
                  {
    			         $tpl->assignDynamic('row2', array(
                           'nj_ptiid'    => "",
        				   'ptiid'		=>	"",
    					   'VNAMA'		=>	"",
    					   'CLASS'		=>	"",
    					   'VCLASS'	=>	"",
    				     ));
    				
    			         $tpl->parseConcatDynamic('row2');
                         
                         $tpl->assign("DISPLAY", "none");
                  }
			}
			else
			{
    			     
			         $tpl->assignDynamic('row2', array(
                       'nj_ptiid'    => $hasil_nj,
					   'ptiid'		=>	$rs2->fields['ptiid'],
					   'VNAMA'		=>	$rs2->fields['tdkname'],
					   'CLASS'		=>	$base->getLang('Kelas'),
					   'VCLASS'	=>	$kls,
				     ));
				
			         $tpl->parseConcatDynamic('row2');
			}
			
			$no++;
			$rs2->moveNext();
		}
	}

  $sqtdk = "SELECT count(ptid) FROM patient_tindakan WHERE regpid=$regpid";
  $ada_tindakan = $base->dbGetOne($sqtdk);    
  
  if($rdoc->fields['is_inpatient']=='f') 
  {  	
  	$vdsid = $rdoc->fields['dsid'];
	$sudah_next = $base->dbGetOne("SELECT is_done FROM regpatient_sequence 
									WHERE regpid=$regpid AND DATE(reg_date)=DATE(now()) AND dsid=".@intval($vdsid)."");
  }
  
  if($ada_tindakan > 0 && $sudah_next=='f') $shownext = '';
  else $shownext = 'none';
  
	$tpl->assign(array(
            'NTINDAKAN'             => $base->getLang('Tidak Ada Tindakan'),
            'NOJAMIN'               => $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
            
			'VDEPT'					=> $dept,
			'VDOKTER'       		=> $list_doc."",
			'TIndakan Rehab Medik' 	=> $base->getLang('Tindakan Medis'),
			'diagnosa'      		=> $this->get_var('diagnosa'),
			'pid'           		=> $pid,
			'regpid'        		=> $regpid,
			'sid'           		=> MYSID,
			'NEXT'          		=> $base->getLang('Next Patient'),
			'SHOWNEXT'      		=> $shownext,
			'Ya'					=> $base->getLang('Ya'),
			'Tidak'					=> $base->getLang('Tidak'),
			'VDSID'					=> $vdsid,
			'doc_id'				=> $doc_id,
			
			'DISP_FDF'				=> ($ifirm_id=='')?'':'none',
			'VNONENURSE'			=> $vnonenurse,
			'VNURSE'				=> $list_nurse,
		));
	
  	return $tpl;
  }/*}}}*/

    function sub_medical_treatment_act($base)
    {      	
		//$base->db->debug = true;
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');
        $doc_id=$this->get_var('doc_id');
        $ptiid=$this->get_var('ptiid');
        $pttid=$this->get_var('pttid'); // ROMBAK KODING => SEBENARNYA ID CLASS (25 Agustus 2007) <- aneh siapa yang buat sih???? parah (hcid dibalikin lagi lihat VHCID)
        
        $vhcid=$this->get_var('vhcid'); //<- lihat yang ini
	
        $sql = "SELECT * FROM patient_tindakan WHERE 1=2";
        $rs = $base->dbquery($sql);
        $tm = $rs->UserTimeStamp($tm);
        if ($tm == '') $tm = date('Y-m-d H:i',time());
		
		$pttid = ($this->get_var('pttid') !='0')? $this->get_var('pttid'): '';

		$record = array();
		$record['tgl_tindakan'] = $tm;
		//$record['ptiid'] = $this->get_var('ptiid');
		$record['regpid'] = $this->get_var('regpid');
		$record['doctor_id'] = ($doc_id == '')?-1:$doc_id;		
		$record['diagnosa'] = $this->get_var('diagnosa');		
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;		
		$record['paket_id'] = $this->get_var('paket_id');
		$record['is_tub'] = $this->get_var('foc');
		$record['doctor_id_k'] = $this->get_var('nurse_id');
                                
        // ============= BEGIN CEK UNTUK POLY TDK LIST ================== //			
        if(is_array($ptiid) && $ptiid!=NULL) 
        {
            $cek_fgid_pasien="SELECT B.fgid 
    		FROM regpatient A,insurance_firm B 
    		WHERE A.pid='$pid' AND A.ifirm_id = B.ifirm_id AND A.regpid='$regpid'";
            $fgid_=$base->dbGetOne($cek_fgid_pasien);
            						
            if($fgid_== NULL)	$fgid_=1;
            else $fgid_=$fgid_;
            
            $cek_id_doc="SELECT A.ttid FROM person A WHERE A.pid='$doc_id'";
            $ttid_2=$base->dbGetOne($cek_id_doc);
            if($ttid_2=='') $ttid_2=1;
            
    		#$base->db->debug = true;
            $sqli = array();
            foreach($ptiid as $k => $v)
            {	
                $record['ptiid'] = $v;
                $sql_cek_="SELECT A.pttid FROM poly_tdk_tarif A WHERE A.hcid='".$vhcid."' 
                AND A.ptiid='$v' AND A.ttid='$ttid_2' AND A.fgid='$fgid_'";
                $pttid_new=$base->dbGetOne($sql_cek_);
                
                $sql_cek_="SELECT A.tarif_tdk FROM poly_tdk_tarif A WHERE A.hcid='".$vhcid."' 
                AND A.ptiid='$v' AND A.ttid='$ttid_2' AND A.fgid='$fgid_'";
                $tarif_new=$base->dbGetOne($sql_cek_);
    			
    		    if($pttid_new=='' || $tarif_new < 1)
    		    {				
                    if($v!=-1)	
                    die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif').'\');window.location.replace(\'?mod=tindakan_hemodialisa&cmd=medical_treatment&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');								
    		    }
    			
    			// DADAN : UPDATE consultation only jadi foc or balik lg ke normal
    			if($v=='-1')
    			{
    				// cek dulu bill_patient_row
    				$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=6 ORDER BY cost_dr DESC LIMIT 1";
    				$rscek = $base->dbQuery($sql);
    				if(!$rscek->EOF)
    				{
    					if($this->get_var('foc')=='f' && $rscek->fields['bill_type']!='f')
    					{
    						$sqli[] = "	UPDATE 	bill_patient_row SET 
    											bill_type='f', cost_dr=0
    											, amount=sales_rs_orig, discount=cost_dr_orig
    									WHERE 	regpid=".$regpid." AND bphid=6";
    					}
    					elseif($this->get_var('foc')=='n' && $rscek->fields['bill_type']!='n')
    					{
    						$sqli[] = "	UPDATE 	bill_patient_row SET 
    											bill_type='n', cost_dr=cost_dr_orig
    											, amount=(sales_rs_orig+cost_dr_orig), discount=0
    									WHERE 	regpid=".$regpid." AND bphid=6";
    					}
    				}
    			}
    		    $record['pttid'] = $pttid_new;			
                $sqli[] = $base->db->getInsertSQL($rs,$record);                           
            }
        }    
		// ============== END CEK UNTUK POLY TDK LIST ================== //				
		
		
		$base->kcfg['soft_error'] = false;
		$base->db->beginTrans();
    
    $rs = TRUE;
    foreach($sqli as $x => $y)
    {
      $rs = $base->dbquery($y);
      if(!$rs) break;
    }
    		
		if($base->db->debug == true)		
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
				
		if ($rs == false)
		{
			$this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();				
		}
    
		$base->kcfg['soft_error'] = false;
		//parent.window.location.reload();
		die('<script language="javascript">
						//parent.window.location.replace(\'?mod=patient_ops_select_diagnosa&page=treatment&hide=1&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
            window.location.replace(\'?mod=tindakan_pasien_inap&cmd=medical_treatment&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
          </script>'); 	    
  }  
  
  function sub_medical_usg_notes($base)
  {
  	$is_print = $this->get_var('is_print');
	$tpl = $base->_get_tpl('medical_usg_notes.html');
	$this->info_rs($base, $tpl);
	if($is_print=='y') $tpl = $base->_get_tpl('medical_usg_notes_print.html');
	$pid = $this->get_var('pid');
	$regpid = $this->get_var('regpid');
	$ptid = $this->get_var('ptid');
	$dp = new dateparse;
	
	$sql = "SELECT a.tgl_tindakan, c.addr_str, c.addr_str1, age(c.date_birth) as umur
				   , (SELECT d.ifirm_name FROM insurance_firm d WHERE d.ifirm_id=b.ifirm_id) as penjamin
				   , (SELECT e.name_formal FROM department e WHERE e.did=b.current_dept_nr) as poly
				   , a.doctor_id, a.usg_notes, b.req_hcid, b.current_bed_nr as hbid 
			FROM patient_tindakan a
				 JOIN regpatient b ON b.regpid=a.regpid
				 JOIN person c ON c.pid=b.pid
			WHERE a.ptid=".$ptid;
	$rs = $base->dbQuery($sql);
	
	$tgl_tindakan = explode(' ', $rs->fields['tgl_tindakan']);
	$tgl = $dp->dbtstamp2string($rs->fields['tgl_tindakan']);
	$jam = $tgl_tindakan[1];
	
	if($rs->fields['req_hcid']!=NULL) {
		$sql_hcid = "SELECT class_name FROM hotel_class WHERE hcid=".@intval($rs->fields['req_hcid']);
		$kelas = $base->dbGetOne($sql_hcid);
		$sql_hbid = "SELECT bed_prefix FROM hotel_bed WHERE hbid=".@intval($rs->fields['hbid']);
		$bed = $base->dbGetOne($sql_hbid);
		$ruangan = $kelas . ' / ' . $bed;
	}
	
	$tpl->assign(array(
		'No.Rekam_Medis'	=>	$base->getLang('No.RM'),
		'Nama'				=>	$base->getLang('Nama'),
		'Alamat'			=>	$base->getLang('Alamat'),
		'Tanggal'			=>	$base->getLang('Tanggal'),
		'Jam'				=>	$base->getLang('Jam'),
		'Usia'				=>	$base->getLang('No.RM'),
		'Penjamin'			=>	$base->getLang('Penjamin'),
		'Poly / Ward'		=>	$base->getLang('Poly / Ward'),
		'Dokter_Perujuk'	=>	$base->getLang('Dokter'),
		
		'PID'				=>	$pid,
		'REGPID'			=>	$regpid,
		'PTID'				=>	$ptid,
		'NOTES'				=>	$rs->fields['usg_notes'],
		'VNORM'				=>	$this->get_medical_record_id($pid),
		'NAMA_PASIEN'		=>	$this->_get_patient_name($base,$pid),
		'TGL'				=>	$tgl,
		'JAM'				=>	$jam,
		'VALAMAT'			=>	($rs->fields['addr_str']=='')?$rs->fields['addr_str1']:$rs->fields['addr_str'],
		'UMUR'				=>	$rs->fields['umur'],
		'VPENJAMIN'			=>	$rs->fields['penjamin'],
		'VPOLY'				=>	($rs->fields['poly']!='INPATIENT')?$rs->fields['poly']:$ruangan,
		'DOKTER_PEMINTA'	=>	$this->_get_doctor_name($base,$rs->fields['doctor_id']),
		'VNOW'				=>	$dp->dbtstamp2string(date('Y-m-d')),
		));
	
  	$this->tpl = $tpl;
  }
  
  function sub_medical_usg_notes_act($base)
  {
  	$ptid = $this->get_var('ptid');
	$pid = $this->get_var('pid');
	$regpid = $this->get_var('regpid');
  	
	$sqlu = "UPDATE patient_tindakan SET usg_notes='".$this->get_var('usg_notes')."' WHERE ptid=".$ptid;
	if($sqlu!='') $base->dbQuery($sqlu);
	
  	die('<script language="javascript">
			window.location.replace(\'?mod=tindakan_pasien_inap&cmd=medical_usg_notes&ptid='.$ptid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
		</script>');
  }
  // -------- End : Medical Treatment Lewat Patient Note ----------- //

  	function sub_medical_treatment_confirm($base)
  	{

  	//	if($this->S['userdata']->pid == 1) $base->db->debug=true;
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB'
		
  		//$base->db->debug = true;
        //die(print_r($this->Q));
		$from = $this->get_var("from");
		
		$ptid = $this->get_var("billid");
		$regpid = $this->get_var("regpid");
		$pid = $this->get_var("pid");
		$jmid = $this->get_var("jmid");

		// cek pasien masih bisa di tambahin bill atau tidak
		$cek_orderable = $this->is_orderable($base,$regpid);			
		
		if($cek_orderable== false)
		{
			die("<script>alert('".$base->getLang("Tidah dapat di konfirmasi karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan.")."');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
		}

		$cek_konfirmasi = $base->dbGetOne("SELECT count(ptid) from hemodialisa_tindakan_list where is_confirmed='t' AND ptid=".$ptid);

		if($cek_konfirmasi > 0){
			die("<script>alert('".$base->getLang("Tindakan Sudah Konfirmasi !.")."');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
		}
				
		$base->db->beginTrans();
		// cek dulu apakah masuk ke dalam paket atau tidak lihat paket_parent_ptid
		$sql = "SELECT paket_parent_ptid,pttid,doctor_id,doctor_id_hemo2,doctor_id_hemo3, ppid FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid;
		$rs_hemo = $base->dbquery($sql);
		
		$paket_parent = $rs_hemo->fields['paket_parent_ptid'];
		$pttid = $rs_hemo->fields['pttid'];
		$doctor_id = $rs_hemo->fields['doctor_id'];
		$doctor_id_hemo2 = $rs_hemo->fields['doctor_id_hemo2'];
		$doctor_id_hemo3 = $rs_hemo->fields['doctor_id_hemo3'];

		
		$ppid = $rs_hemo->fields['ppid'];

		$arr_doc = array();
		
		$arr_doc['doctor_id'] = $doctor_id;
		$arr_doc['doctor_id_hemo2'] = $doctor_id_hemo2;
		$arr_doc['doctor_id_hemo3'] = $doctor_id_hemo3;
		
		//myprint_r($arr_doc);

		foreach ($arr_doc as $key => $value) {

			if($value){

				$ket_dok = ' ['.$base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$value).']';
		
				if($regpid=='')
					$use_skb = 'f';
				else
					$use_skb = $base->dbgetone("SELECT is_use_skb(".$regpid.")");		
				
				if($use_skb == '') $use_skb = 'f';
				
				if($pttid!='') // jika ada id tarif
				{
					$rs_tarif = $base->dbquery("SELECT ptiid, coalesce(cost_dr,0) as cost_dr ,coalesce(cost_dr_hemo2,0) as cost_dr_hemo2, coalesce(cost_dr_hemo3,0) as cost_dr_hemo3, coalesce(cost_jp,0) as cost_jp, 
														coalesce(cost_other,0) as cost_other, coalesce(sales_rs,0) as sales_rs,
														coalesce(sales_bahp,0) as sales_bahp, coalesce(kso,0) as kso,
														skb, periode_id, hcid, fgid
												FROM poly_tdk_tarif 
												WHERE pttid = ".$pttid); 

					if($doctor_id_hemo2){

						if($rs_tarif->fields['cost_dr_hemo2']==0)
						{					
							die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif Untuk Dokter Hemo 2').'\');window.location.replace(\'?mod=tindakan_hemodialisa&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');					
						}
					}

					if($doctor_id_hemo3){

						if($rs_tarif->fields['cost_dr_hemo3']==0)
						{					
							die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif Untuk Dokter Hemo 3').'\');window.location.replace(\'?mod=tindakan_hemodialisa&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');			
						}
					}
					
					$ptiid = $rs_tarif->fields['ptiid'];
			        $hcid = $rs_tarif->fields['hcid'];
			        $fgid = $rs_tarif->fields['fgid'];
					$periode_id = $rs_tarif->fields['periode_id'];
					
					if($key == 'doctor_id'){
						$cost_dr = $rs_tarif->fields['cost_dr'];
						$cost_jp = $rs_tarif->fields['cost_jp'];
						$sales_bahp = $rs_tarif->fields['sales_bahp'];
						$cost_other = $rs_tarif->fields['cost_other'];
						$sales_rs = $rs_tarif->fields['sales_rs'];
						$skb = $rs_tarif->fields['skb'];
						$kso = $rs_tarif->fields['kso'];
						$sales_rs = $rs_tarif->fields['sales_rs'];
					}else if($key == 'doctor_id_hemo2'){
						$cost_dr = $rs_tarif->fields['cost_dr_hemo2'];
						$cost_jp = 0;
						$sales_bahp = 0;
						$cost_other = 0;
						$sales_rs = 0;
						$skb = 0;
						$kso = 0;
						$sales_rs = 0;
					}else if($key == 'doctor_id_hemo3'){
						$cost_dr = $rs_tarif->fields['cost_dr_hemo3'];
						$cost_jp = 0;
						$sales_bahp = 0;
						$cost_other = 0;
						$sales_rs = 0;
						$skb = 0;
						$kso = 0;
						$sales_rs = 0;
					}else{
						$cost_dr = $rs_tarif->fields['cost_dr'];
						$cost_jp = $rs_tarif->fields['cost_jp'];
						$sales_bahp = $rs_tarif->fields['sales_bahp'];
						$cost_other = $rs_tarif->fields['cost_other'];
						$sales_rs = $rs_tarif->fields['sales_rs'];
						$skb = $rs_tarif->fields['skb'];
						$kso = $rs_tarif->fields['kso'];
						$sales_rs = $rs_tarif->fields['sales_rs'];
					}

					
						
					$tarif = $cost_dr + $sales_rs;
				}
				else
					$tarif = 0;
									
				if($tarif > 0) //jika ada tarif
				{	
					// jika tindakan bagian dari paket maka jasa dokter nya harus di bagi dengan jumlah tindakan dalam paket tersebut
					if($paket_parent!='' && $paket_parent != $ptid) 
					{
						//echo 'test1';
						$jumlah_paket = $base->dbgetone("SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = ".$paket_parent);
						if($jumlah_paket < 1)
						{
							$base->db->rollBackTrans();
							$alert = $base->getLang('Jumlah tindakan untuk paket harus lebih dari 1');
							die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
						}
		                $jumlah_paket 	= 1;//direset jadi satu karena ini adalah data lanjutan paket, agar numcount di bill_patient_row satu	
		                if($key == 'doctor_id'){
							$cost_dr = $rs_tarif->fields['cost_dr'];
							$cost_jp = 0;
							$sales_bahp 	= 0;
							$cost_other = 0;
							$sales_rs = 0;
							$tarif = 0;
							$kso = 0; 			// kso dihitung tari paket
							$skb = 0;
						}else if($key == 'doctor_id_hemo2'){
							$cost_dr = $rs_tarif->fields['cost_dr_hemo2'];
							$cost_jp = 0;
							$sales_bahp 	= 0;
							$cost_other = 0;
							$sales_rs = 0;
							$tarif = 0;
							$kso = 0; 			// kso dihitung tari paket
							$skb = 0;
						}else if($key == 'doctor_id_hemo3'){
							$cost_dr = $rs_tarif->fields['cost_dr_hemo3'];
							$cost_jp = 0;
							$sales_bahp 	= 0;
							$cost_other = 0;
							$sales_rs = 0;
							$tarif = 0;
							$kso = 0; 			// kso dihitung tari paket
							$skb = 0;
						}else{
							$cost_dr = $rs_tarif->fields['cost_dr'];
							$cost_jp = 0;
							$sales_bahp 	= 0;
							$cost_other = 0;
							$sales_rs = 0;
							$tarif = 0;
							$kso = 0; 			// kso dihitung tari paket
							$skb = 0;
						}			
						$ket 			= ($this->get_var('tindakan_ke','1')=='1')?' [Tindakan Ke '.$this->get_var('tindakan_ke','1').']':' [Paket Lanjutan Tindakan Ke '.$this->get_var('tindakan_ke','1').']';
					}
					elseif($paket_parent == $ptid)
					{
						// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
						// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
						// jadi jangan hitung jasa dokter, JP, BAHP, OTHER di kepala paket
		                $jumlah_paket 	= $base->dbgetone("SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = ".$paket_parent);				
		                $tarif 			= $tarif * $jumlah_paket;				
						$cost_dr 		= 0;
						$cost_jp 		= $cost_jp * $jumlah_paket;
						$sales_bahp 	= $sales_bahp * $jumlah_paket;
						$cost_other 	= $cost_other * $jumlah_paket;
						$sales_rs 		= $tarif;
						$kso 			= $kso * $jumlah_paket; // kso dihitung tari paket
						$skb 			= $skb * $jumlah_paket; // skb dihitung tari paket
										
						$ket = ' [PAKET]';
					}
					elseif(($paket_parent=='')&&($jumlah_paket==''))
					{
						$jumlah_paket = 1;//satu agar numcount dibill_patient_row 1				
						$ket = '';
					}
												
					$is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
					$ifirm_id = $base->dbgetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
					
					$is_consul = $base->dbgetone("SELECT b.is_konsul FROM hemodialisa_tindakan_list a, poly_tdk_list b WHERE a.ptiid = b.ptiid AND a.ptid = ".$ptid);
					
					if($is_inpatient=='t')
					{
						if($is_consul=='t')
						{
							$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'consult_in'");
							$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'consult_in'");
							$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'consult_in'");
							$coaid_doctor 	= $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 81 AND mytype = 'consult_in'");
							$konsultasi = 'Konsultasi';
						}
						else
						{
							$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'treatment_in'");
							$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'treatment_in'");
							$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'treatment_in'");
							$coaid_doctor 	= $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 81 AND mytype = 'treatment_in'");
							$konsultasi = 'Treatment';
						}
						$coaid_cost_jp 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'jp_in'");
						$coaid_cost_other	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'other_in'");
						$coaid_sales_bahp	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'bahp_in'");
					}
					else
					{
						if($is_consul=='t')
						{
							$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'consult_out'");
							$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'consult_out'");
							$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'consult_out'");
							$coaid_doctor 	= $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 81 AND mytype = 'consult_out'");
							$konsultasi = 'Konsultasi';
						}
						else
						{
							$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'treatment_out'");
							$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 81 AND mytype = 'treatment_out'");
							$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 81 AND mytype = 'treatment_out'");
							$coaid_doctor 	= $base->dbgetone("SELECT coaid_doctor FROM department_coa WHERE did = 81 AND mytype = 'treatment_out'");
							$konsultasi = 'Treatment';
						}
						$coaid_cost_jp 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'jp_out'");
						$coaid_cost_other	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'other_out'");
						$coaid_sales_bahp	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 81 AND mytype = 'bahp_out'");
					}
					
					if($coaid=='')
					{
						die("<script>alert('COA untuk ".$konsultasi." belum di set');window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
					}
							

				 	if($key == 'doctor_id'){
						$cost_dr_orig      = $cost_dr;
				        $cost_jp_orig      = $cost_jp;
				        $sales_bahp_orig   = $sales_bahp;
				        $cost_other_orig   = $cost_other;
				        $sales_rs_orig     = $sales_rs;
				        $kso_orig          = $kso;
					}else if($key == 'doctor_id_hemo2'){
						$cost_dr_orig      = $cost_dr;
						$cost_jp_orig      = 0;
				        $sales_bahp_orig   = 0;
				        $cost_other_orig   = 0;
				        $sales_rs_orig     = 0;
				        $kso_orig          = 0;
					}else if($key == 'doctor_id_hemo3'){
						$cost_dr_orig      = $cost_dr;
						$cost_jp_orig      = 0;
				        $sales_bahp_orig   = 0;
				        $cost_other_orig   = 0;
				        $sales_rs_orig     = 0;
				        $kso_orig          = 0;
					}else{
						$cost_dr_orig      = $cost_dr;
						$cost_jp_orig      = $cost_jp;
				        $sales_bahp_orig   = $sales_bahp;
				        $cost_other_orig   = $cost_other;
				        $sales_rs_orig     = $sales_rs;
				        $kso_orig          = $kso;
					}			

			        

			        // kondisi kalau paket rawat
			        if($ppid > 0)
			        {
			            // cek paketnya masih ada atau udah di hapus
			            $rs_pp = $base->dbquery("SELECT ppid, prid FROM paket_pasien WHERE regpid = ".$regpid." AND ppid = ".$ppid);

			            $ppid = $rs_pp->fields['ppid'];
			            $prid = $rs_pp->fields['prid'];
			                    
			            if($ppid > 0)
			            {
			                $my_is_paket    = 't';
			                      
			                $rs_tarif_paket = $base->dbquery("SELECT *
			                                                  FROM paket_rawat_detail
			                                                  WHERE prid = ".$prid." AND hcid = ".$hcid." AND fgid = ".$fgid."
			                                                          AND bphid = 42 AND item_id = ".$ptiid);
			                                                    
			                if($key == 'doctor_id'){
								$tarif    		= 0;
				                $cost_dr        = $rs_tarif_paket->fields['cost_dr'];
				                $sales_rs       = 0;
				                $sales_paket    = $rs_tarif_paket->fields['sales_rs'];
				                $cost_jp        = 0;
				                $sales_bahp     = 0;
				                $cost_other     = 0;
							}else if($key == 'doctor_id_hemo2'){
								$cost_dr        = $rs_tarif_paket->fields['cost_dr'];
							}else if($key == 'doctor_id_hemo3'){
								$cost_dr        = $rs_tarif_paket->fields['cost_dr'];
							}else{
								$tarif    		= 0;
				                $cost_dr        = $rs_tarif_paket->fields['cost_dr'];
				                $sales_rs       = 0;
				                $sales_paket    = $rs_tarif_paket->fields['sales_rs'];
				                $cost_jp        = 0;
				                $sales_bahp     = 0;
				                $cost_other     = 0;
							}			

			                
			                        
			                $coaid_paket_sales = $coaid;
			                $coaid_paket_cost  = $coaid_cost; 
			            }
			        }

			        if($key == 'doctor_id'){
						$note = '';
					}else if($key == 'doctor_id_hemo2'){
						$note = 'doctor hemo 2';
					}else if($key == 'doctor_id_hemo3'){
						$note = 'doctor hemo 3';
					}else{
						$note = '';
					}			

					$rec["regpid"] = $regpid;
					$rec["bill_id"] = $ptid;
					//$rec["doctor_id"] = $doctor_id;
					$rec["doctor_id"] = $value;
					$rec["description"] = $this->get_var("desc").$ket.$ket_dok;
					$rec["bphid"] = 42;
					$rec["amount"] = number_format($tarif,0,'','');
					
					if($use_skb == 't')
						$rec["skb_amount"] = number_format($skb,0,'','');
					else
						$rec["skb_amount"] = 0;
						
					$rec["cost_dr"] = number_format($cost_dr,0,'','');
					$rec["cost_jp"] = number_format($cost_jp,0,'','');
					$rec["sales_bahp"] = number_format($sales_bahp,0,'','');
					$rec["cost_other"] = number_format($cost_other,0,'','');
					$rec["sales_rs"] = number_format($sales_rs,0,'','');
					$rec["real_amount"] = number_format($tarif,0,'','');

					$rec["cost_dr_orig"] = number_format($cost_dr_orig,0,'','');
					$rec["cost_jp_orig"] = number_format($cost_jp_orig,0,'','');
					$rec["sales_bahp_orig"] = number_format($sales_bahp_orig,0,'','');
					$rec["cost_other_orig"] = number_format($cost_other_orig,0,'','');
					$rec["sales_rs_orig"] = number_format($sales_rs_orig,0,'','');

					$rec["base_id"] = $ptiid;
					$rec["coaid"] = $coaid;
					$rec["note"] = $note;
					$rec["coaid_cost"] = $coaid_cost;
					$rec["coaid_charges"] = $coaid_charges;
					$rec["coaid_doctor"] = $coaid_doctor;
					$rec["is_dijamin"] = ($ifirm_id > 0) ? 't' : 'f';
					$rec["create_id"] = $_SESSION['userdata']->pid;
					$rec["modify_id"] = $_SESSION['userdata']->pid;
					
					$rec["kso"] = number_format($kso,0,'','');
					$rec["kso_orig"] = number_format($kso,0,'','');
					
					$rec["periode_id"] = $periode_id;
					
					$rec["coaid_cost_jp"] 		= 	$coaid_cost_jp ;
					$rec["coaid_cost_other"] 	= 	$coaid_cost_other;
					$rec["coaid_sales_bahp"] 	= 	$coaid_sales_bahp;

			        $rec["ppid"]         		=   $ppid;  
			        $rec["is_paket"]         	=   $my_is_paket;     
			        $rec["sales_paket"]         =   $sales_paket;        
			        $rec["coaid_paket_sales"]   =   $coaid_paket_sales;
			        $rec["coaid_paket_cost"]    =   $coaid_paket_cost;
					
					$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
					$rs = $base->dbquery($sql);
					$sqli[] = $base->db->getInsertSQL($rs,$rec);
					//$rs = $base->dbquery($sql);
				}
				else
				{
					$base->db->rollBackTrans();
					$alert = $base->getLang('BELUM ADA TARIF');
				}
				
	        }
		}	

		$rs = $base->array_execute($sqli);

		if ($rs == '') //ok
	    {
	      $ok = $base->dbquery("UPDATE hemodialisa_tindakan_list SET is_confirmed = true WHERE ptid = ".$ptid);
	      $base->db->commitTrans();
		  $alert = $base->getLang('TINDAKAN SUDAH DIKONFIRMASI');
	    }
	    else //error
	    {
	      $base->db->rollBackTrans();
			$alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
	    }

		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
								
		
	    if($from=='kasir'){ 
	        die("<script>alert('".$alert."');
	            window.opener.location.replace('?mod=view_bill_controller&add_treatment=t&pid=".$pid."&regpid=".$regpid."&".MYSID."');
	            window.close();
	            </script>");
	    }

		if($from!='registrasi'){
			if($from == 'Auto Confirm Kasir')
			{
				//die("<script languange='javascript'>alert('Sudah Dikonfirmasi'); window.location.replace('?mod=kasir_controller&cmd=konfirmasi_penunjang_medis&".MYSID."');</script>");
			}
			else
			{

			die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
			}
		}
	}
  
	function sub_hemodialisa_act_lanjut_paket($base)/*{{{*/
	{
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
		// cek kalo lanjutan tindakan hemodialisa, kalo ada masukkan ke order hemodialisa, (JANGAN MASUKKAN SEBAGAI PAKET)
		if($this->S['userdata']->pid==1) $base->db->debug = true;
		$ptid = $this->get_var('lanjutpaket','');   // id dari paket header nya (note: ptiid beda dengan ptid)
		$base->db->beginTrans();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		$mytgl = explode("-",$this->get_var('mydate'));
		$lljam = $this->get_var('lljam');
		$llmenit = $this->get_var('llmenit');
		
		$mydate = $mytgl[2].'-'.$mytgl[1].'-'.$mytgl[0].' '.$lljam.':'.$llmenit.':59';
		
		//die('TEST 1');
		
		if($ptid != '')
		{
			$rs_paket = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid);
						
			//jangmed order
			if($jmid ==0 || $jmid == '' ) 
			{
				$sql = "select nextval('jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);
				$jmid		= $newjmid;
				$rec['jmid']		= $newjmid;						
				$rec['tgl_order']	= $mydate;
				$rec['regpid'] 		= $this->get_var('regpid');
				$rec['pid']			= $this->get_var('pid');
				$rec['create_id'] 		= $_SESSION['userdata']->pid;
				$rec['modify_id'] 		= $_SESSION['userdata']->pid;
				$rec['is_subspecialist']	= $this->get_var('is_subspecialist','f');
				$rec['tester_id']			= $rec['doc_id'];
				$rec['status']		= 'f';
				$rec['did']			= $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
				$rec['diagnosa']	= $this->get_var('diagnosa');
			  
				$sql	= "select * from jangmed_order where jmid = -1";
				$rs		= $base->dbquery($sql);
				$sqli	= $base->db->getInsertSql($rs,$rec);
				$rs_hemo = $base->dbquery($sqli);
			}
			//jangmed order
			
			if($mydate < $rs_paket->fields['tgl_tindakan'])
			{
				$base->db->rollBackTrans();
				die("<script language=javascript>alert(\"Tanggal untuk tindakan lanjutan tidak boleh lebih kecil dari tanggal tindakan paketnya!\");window.location.replace(\"?mod=tindakan_hemodialisa&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}				
			
			$rec3['jmid']= $jmid;							
			$rec3['tgl_tindakan']= $mydate;
			$rec3['regpid']= $regpid;
			$rec3['ptiid'] = $rs_paket->fields['ptiid'];								
			$rec3['doctor_id'] = $rs_paket->fields['doctor_id'];
			$rec3['diagnosa'] = '';
			$rec3['create_id'] = $_SESSION['userdata']->pid;
			$rec3['modify_id'] = $_SESSION['userdata']->pid;
			$rec3['is_tub'] = 'n';
			$rec3['paket_parent_ptid'] = $ptid;
			$rec3['pttid'] = $rs_paket->fields['pttid'];
			$rec3['status'] = 'hemodialisa';
			$rs_hemotdk = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE 1=2");
			$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
			$rs_hemo = $base->dbquery($sql);
				
			 //autoconfirm jika config true
			LoadClass('modules.person.patient.tindakan_hemodialisa');                
			$konfirm = new tindakan_hemodialisa($base,'_dummy');
			$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_hemo' ");
			if($cekaut=='t'){
				
				$konfirm->Q['jmid'] = $jmid;
				$konfirm->Q['pid'] = $pid;
				$konfirm->Q['billid'] = $base->dbGetOne("select currval('hemodialisa_tindakan_list_ptid_seq')");
				$konfirm->Q['regpid'] = $regpid;
				$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$rec3['ptiid']);
				$konfirm->Q['from'] = 'registrasi';
				 
				$konfirm->sub_medical_treatment_confirm($base);
			}
					
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if($rs_hemo)
			{
				$base->db->commitTrans();
				die("<script language=javascript>alert(\"ORDER SUDAH DISIMPAN!\");window.location.replace(\"?mod=tindakan_hemodialisa&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}	
			else
			{
				$base->db->rollBackTrans();
				die("<script language=javascript>alert(\"ORDER GAGAL DISIMPAN!\");window.location.replace(\"?mod=tindakan_hemodialisa&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}
			
		}
		else
		{
			die("<script language=javascript>alert(\"TIDAK ADA ORDER LANJUTAN PAKET !\");window.location.replace(\"?mod=tindakan_hemodialisa&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
		}
	}/*}}}*/
  
}
?>
