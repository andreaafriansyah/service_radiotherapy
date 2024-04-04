<?php
/**
  * @author Luki RUstianto
  * last: Fri Dec 26 14:56:28 WIT 2003
*/
loadclass('dateparse');
class tindakan_rehab_medik extends Patient
{
  var $modname = 'Tindakan Pasien Inap';
  var $errmsg = '';
	
  function tindakan_rehab_medik(&$base,$submenu="")/*{{{*/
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
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
	#if($_SESSION['userdata']->pid=='1') $base->db->debug=true; 
	
  	$d 		= new dateparse;
    $regpid = @intval($this->get_var('regpid'));
    $jmid 	= @intval($this->get_var('jmid'));
	$tpl 	= $base->_get_tpl('patient_rehab_medik_tindakan_dokter.html');
    
	$tpl->defineDynamicBlock('row');
	$tpl->defineDynamicBlock('rowlanjut');
	$tpl->defineDynamicBlock(array('rew','rew2'));
    
    //Disable form
    //if($this->is_orderable($base,$regpid)==false)
	$cek_bill = $base->dbGetOne("SELECT count(bpid) from bill_patient_row where regpid=".$regpid." and bphid=48 and bill_id IN (SELECT ptid from rehab_medik_tindakan_list where jmid= ".$jmid." ) ");
	if($cek_bill>0)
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
	
	$tutup = $base->dbGetOne("SELECT is_finished FROM rehab_jangmed_order WHERE jmid = {$jmid}");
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

	$diagnosa_s	= $this->get_var('diagnosa_s');
	$diagnosa_o	= $this->get_var('diagnosa_o');
	$diagnosa_a	= $this->get_var('diagnosa_a');
	$diagnosa_p	= $this->get_var('diagnosa_p');
	$weight		= $this->get_var('weight');
	$height_2	= $this->get_var('height_2');
	$bmi		= $this->get_var('bmi');
	$bp			= $this->get_var('bp');
	$pr			= $this->get_var('pr');
	$c_vr		= $this->get_var('c_vr',0);
	$textarea_2 = $this->get_var('textarea_2');
	$regpid 	= (int) $this->get_var('regpid');
	$pid 		= (int) $this->get_var('pid');
	
	$tpl->assign(array(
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
	$pid = @intval($this->get_var('pid'));

    if($this->get_var('from')=='') {
       if($this->get_var('did') == 45) {
          die('<script language="javascript">window.location.replace(\'?mod=rehab_medik_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=rehab&'.MYSID.'\');</script>');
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
	else
	{
		$tpl->assign('DISABLE','');		
	}

    $sql = "SELECT a.*, CASE WHEN a.pid=0 THEN a.nama_bebas ELSE c.name_real END AS name_real,c.name_marga,d.name_formal,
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
	
	$pttid = @intval($this->get_var('pttid', $rs->fields['req_hcid']));
	$ptiid = @intval($this->get_var('ptiid'));
	$rs->fields['hcid'] = @intval($rs->fields['hcid']);
		
	$from = $this->get_var('from');
	$did = ($from == '')?@intval($this->get_var('did',23)):23;
	$doc_id = @intval($this->get_var('doc_id'));
	
	if($did == 0)
	{
			$did = $rs->fields['current_dept_nr'];	
			if($this->get_var('mod')=='tindakan_pasien_inap_penrek') $did=54;
	}			
	if($doc_id == 0) $doc_id = $rs->fields['doctor_id'];
	if($rs->fields['ifirm_id']!="" && !isset($this->P['Submit']))
	{
		$bphid = 3;
		$excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=".$rs->fields['ifirm_id']." AND service_id=$ptiid");
		if($excepted!="")
		{
			$tdkname = $base->dbGetOne("SELECT d.name_short||':'||b.tdkname as tdk
										FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_sub c,department d 
										WHERE b.ptiid = bb.ptiid AND bb.ptsid=c.ptsid AND c.did=d.did AND b.ptiid=$ptiid
										ORDER BY d.did");
			echo "<script language='javascript'>window.alert('".$base->getLang('Biaya Tindakan')." \"".$tdkname."\" tidak dijamin oleh Perusahaan/Asuransi');</script>";
		}						
	}
		
	$onclick = "onChange=\"window.location.replace('?mod=tindakan_rehab_medik&did='+did.options[did.selectedIndex].value+'&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";
	
	$onclick_tdk = "onChange=\"window.location.replace('?mod=tindakan_rehab_medik&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&did='+did.options[did.selectedIndex].value+'&ptiid='+ptiid.options[ptiid.selectedIndex].value+'&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";

	$sql = "SELECT name_short,did FROM department where 
			1=1 AND is_inactive='f' AND is_del='f' AND did = 23
			--did NOT IN(17,5,15) 
			$sqlh ORDER BY name_formal DESC";
	$rs1 = $base->dbquery($sql);		
	if($this->get_var('did')==""){
		$did = 23;
	}else{
		$def_did = $this->get_var('did');
	}
	if($from == ''){
		$dept = $rs1->getMenu2('did',$did,false,0,0,"class=\"textbox\" style=\"width:280\" $onclick");
	}else $dept = $rs1->fields['name_short'];
	//echo $did;
    if ($did==5)$did=54;// tmp by ary req by dede
	$sql = "SELECT 	tdkname,a.ptiid 
			FROM poly_tdk_list a, poly_tdk_list_sub aa,poly_tdk_sub b 
			where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid AND a.tdkname NOT LIKE 'PRO CHARGE%' and b.did=$did 
					AND a.is_del='f'
			ORDER BY LOWER(tdkname)";
    $rs2 = $base->dbquery($sql);
    if ($did==54)$did=5;// tmp by ary req by dede
	
	/*if($rs2->EOF){
		$sql = "SELECT '--".$base->getLang('Tidak ada Tindakan')."--' as tdkname,-1 as ptiid";
		$rs2 = $base->dbquery($sql);
		$tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,'class=textbox style="width:280"');
	}else{
		$tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,"class=textbox style=\"width:280\" $onclick_tdk");
	}*/
		
		$doc_id = $rs->fields['doctor_id'];
		$doc_id2 = $rs->fields['doctor_id_k'];

		$nurse_id = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
		if($did!=$nurse_id) {
			$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");		
			$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');
			$list_doc2 = '';
			echo 'kadieu2';
		}
		else
		{
			$dok = $base->dbquery("select nama,pid from list_dokter 
									where is_discharged<>'t' and is_dead<>'t'
													AND empid IN (
														  SELECT a.empid
														  FROM doctor_dept a
															   JOIN department b ON b.did=a.did AND b.dept_code='rehab'
														   )
									ORDER BY nama 
									");	
			$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');// . ' / ';
			
			$dok2 = $base->dbquery("select nama,pid from list_perawat  
									where is_discharged<>'t' and is_dead<>'t'
									ORDER BY nama 										
											");
			$list_doc2 = $dok2->getMenu2('doc_id2', $doc_id2, false, false, 0, 'class=textbox');

			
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
			$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox  id="kelas" onchange=kosong();');
		}
		else
		{
			$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid='0'";
			$rs_class=$base->dbquery($sq_class);
			$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox id="kelas"  onchange=kosong();');								
		}
		
    	$vnama = (@intval($pid)==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
    	if($from == '') $obat = '';
		else $obat = '<input type="button" name="button" value="'.$base->getLang('Pmk Obat dan Alkes').'" class="buttons"  onClick="popFullScreen(\'?mod=patient_obat&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&weight='.$weight.'&height_2='.$height_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');return false;">';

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
		$sqpa = " select '' as tdkname, 0 as ptiid 
					union all
					select a.tdkname,a.ptiid
					from poly_tdk_list a
						JOIN poly_tdk_list_sub aa ON a.ptiid = aa.ptiid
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
	}else{
		$tpl->assign('none_paket', 'none');
	}
  // by kel mengenai masalah tarif paket gitu
  
    //B:cv 06-10-14
    $rs_dpjp = $base->dbquery("SELECT b.nama as nama,(b.pid)::TEXT as pid,c.is_nurse	
                              FROM doctor_dept a,list_dokter b, person c	
                              WHERE a.did=23 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f' AND b.pid = c.pid AND c.is_nurse = 'f'
                            ORDER BY b.nama");	
	$list_dpjp = $rs_dpjp->getMenu2('doc_dpjp',$doc_dpjp,true,false,0,'class="textbox" id="doc_dpjp"');
    //E:cv


		$sql_terapis = $base->dbquery("SELECT a.name_real,(a.pid)::TEXT as pid,b.is_discharged,a.is_doctor,a.is_nurse, b.empid,c.did,d.name_formal
							            FROM person a,emp b,doctor_dept c,department d
							            WHERE a.pid=b.pid AND c.did = d.did  AND b.is_discharged='f'  AND b.empid=c.empid AND c.did=23 ORDER BY a.name_real ");
		$list_terapis = $sql_terapis->getMenu2('terapis', $terapis, false, false, 0, 'class=textbox');	
    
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
	'PIL_DOK'			=>($from == '')?$list_doc:'Dokter Jaga <br>'.$list_doc,
	'PIL_DOK2'			=>($from == '')?$list_doc2:'Dokter Konsultan <br>'.$list_doc2,
	'PIL_TERAPIS'		=>$list_terapis,
	'VDEPT'				=>$dept,
	'VTINDAK' 			=> $tdk,
	'VCLASS'			=>$kls,
	'REGPID'			=> $regpid,
	'JMID'				=> $jmid,
	'PID'				=> $this->get_var('pid'),
	'SID' 				=> MYSID,
	'NAME_DOKTER' 		=> $rs->fields['nama_dokter'],
	'STATUS'            => "Status",
    //add cv
    'CB_DPJP'           => $list_dpjp,
    'Penanggung Jawab'  => $base->getLang('Dokter Penanggung Jawab'),
    'Pemeriksa'         => $base->getLang('Pemeriksa'),
    'Terapis'         => $base->getLang('Terapis'),
    'VTGL'         		=> date('d-m-Y'),
    'SID'               => MYSID
    //end cv 
	));

    $sql_new = "SELECT a.ptid, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
					   , c.cost_dr, d.class_name
                      , a.is_confirmed
					   , (CASE WHEN a.doctor_id!=0 THEN y.name_real ELSE '-' END) as doctor_name
					   , a.paket_parent_ptid
					   , a.jml_tdk_paket
					   , a.diagnosa
				FROM rehab_medik_tindakan_list a                    
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
					 LEFT JOIN person y ON a.doctor_id = y.pid
				WHERE a.regpid=$regpid AND a.jmid = ".$jmid."
				 ORDER BY a.ptid ASC";    
     //echo "<pre>$sql_new</pre>";
    $rs = $base->dbquery($sql_new);
    $this->_fill_static_tindakan($base,$tpl);
	
    $tpl->assign('SPLC', ($from == '')?'Subspecialist':'');
    $p = new TeraNavbar($base);
	$rs = $base->dbquery($sql_new);
	$tpl->assign('PREVNEXT',$l);

	if ($rs->EOF)
	{
		$tpl->assign(array('row'=>'','HAPUS'=>''));
		$tpl->assign('IS_TUB','');
	}else{
		$tpl->assign(array(
		//'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
		'HAPUS'		=>	"<input type='button' value='Hapus' class='buttons' name='Hapus' onclick=\"otorisasi('{$idhapus}');\" />",//edit cv 191214
		'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
		));
	}
	while (!$rs->EOF)
	{		
		$pakpar = $rs->fields['paket_parent_ptid'];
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
			$tindakan_pasien = '<a href="?mod=tindakan_rehab_medik&cmd=medical_usg_notes&ptid='.$rs->fields['ptid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" onClick="NewWindow(this.href, \'usg_notes\', 900, 800, \'yes\');return false;">' . $rs->fields['tdkname'] . '</a>';
		else
			$tindakan_pasien = $rs->fields['tdkname'];
		
		if($rs->fields['ptsid']==30) $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'] . ' / ' . $this->_get_doctor_name($base, $rs->fields['dokter_id_k']);
		else $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'];
		
		if ($rs->fields["is_confirmed"]=='t')
		{
			$confm = "Confirmed";
			$is_confirm = "yes";
		}
		else
		{
			$location = "?mod=tindakan_rehab_medik&cmd=medical_treatment_confirm";
			$location .= "&desc=".$rs->fields['tdkname'];
			$location .= "&jmid=".$jmid;
			$location .= "&pid=".$pid;
			$location .= "&regpid=".$regpid;
			$location .= "&billid=".$rs->fields['ptid'];
			$location .= "&tarif=".$rs->fields['tarif'];
			
			$confm = "<input type=\"button\" value=\"Confirm\" id=\"confirmed\" />";
			$confm .= "<input type=\"hidden\" value=\"{$location}\" id=\"location\" />";
			$is_confirm = "no";
		}
		
		// cek kalo paket, order nya itu tindakan yang keberapa
		if($rs->fields['paket_parent_ptid']!='')
		{
			$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
											  FROM rehab_medik_tindakan_list 
											  WHERE paket_parent_ptid = ".$rs->fields['paket_parent_ptid']."
													AND ptid <> paket_parent_ptid
												AND tgl_tindakan <= '".$rs->fields['tgl_tindakan']."'");
			$dis_hapus='';
			$jml_ptid = $base->dbgetone("SELECT COUNT(ptid) FROM rehab_medik_tindakan_list WHERE paket_parent_ptid = {$rs->fields['ptid']}");
			if(($rs->fields['ptid'] == $rs->fields['paket_parent_ptid']) and ($jml_ptid>1))
			{
				$dis_hapus=' disabled=true; ';
			}
		}
		else
		{
			$counter_paket = '';
		}
		
		if($rs->fields['paket_parent_ptid']!=''){
				if($rs->fields['jml_tdk_paket'] > 0)
					$ket = '<br><strong>[PAKET='.$rs->fields['jml_tdk_paket'].']</strong>';
				else
					$ket = '<br/>('.$base->getLang('Tindakan ke ').' : '.$counter_paket.')';
		}else{
			$ket='';
		}
		
		$catmed = '<a href="?mod=tindakan_rehab_medik&cmd=rehab_medik_catper&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'" onclick="NewWindow(this.href,\'cat_perawat\',870,400,\'n\');return false;"><img src="images/data_medis.gif" title="'.$base->getLang('Catatan Perawatan').'" width="16" height="16" border="0" align="absmiddle"></a>';	
			
		$tpl->assignDynamic('row',array(
		'TUB' => ($rs->fields['is_tub']=='f')?'<font color=red><b>&nbsp;[ FOC ]</b></font>':'',
		'VBG'=>($rs->fields['is_subspecialist']=='f')?'#DEE0E0':'#EFEEFD',
		//'KDID'    	=> $rs->fields['kdid'],	
		'CONFM' => $confm,
		'ISCONFM' => $is_confirm,
		'TARIF' => $rs->fields['tarif'],                    				
		'REGPID'  	=> $regpid,
		'VDOKTER'	=> $rs->fields['doctor_name'],	
		'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
		//'ACT'		=> '&nbsp;' . $rs->fields['tdkname'].' '.$vdep,
		'ACT'		=> $tindakan_pasien.$ket,
		'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
		'DIS_DEL'	=> $dis_hapus,
		'VCATATAN_MEDIS'		=> $catmed,
		
		'VKELAS'	=> $rs->fields['class_name'],//$nama_kelas,
		'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
		'VDEL'		=> $rs->fields['ptid'],
		'VT'		=> $this->format_money($base,$rs->fields['tarif']),//$this->format_money($base,$rs->fields['tarif']),
		'JDK'		=> $this->format_money($base,$rs->fields['cost_dr']),//$this->format_money($base,$jdk),
		'JRS'		=> $this->format_money($base,$rs->fields['sales_rs']),//$this->format_money($base,$jrs),
		'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$this->_get_doctor_name($base, $rs->fields['dokter_id_k']),
		//'VCATPER'	=>$catper,
		//'IMG_MESIN'	=>$img_mesin,
		'SID'		=> MYSID
		));			
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
        $confm ="";
	}
			
		// START - paket yang masih aktif 		
		$sql =    "SELECT a.ptiid,b.tdkname, a.paket_parent_ptid as ptid, a.jmid,a.is_confirmed
						, count( case when a.paket_parent_ptid = d.ptid AND d.ptid <> d.paket_parent_ptid THEN
						 				d.ptid
								  ELSE
								  		d.ptid
								  END) as jml
				   FROM rehab_medik_tindakan_list a
				   	   	 		LEFT JOIN rehab_medik_tindakan_list d ON a.ptid = d.paket_parent_ptid AND a.ptid <> d.ptid 
						, poly_tdk_list b, regpatient c
				   WHERE a.regpid = c.regpid
						 AND a.ptiid = b.ptiid 
						 AND c.pid = ".$pid."
						 AND a.is_paket_closed IS NOT TRUE
				   GROUP BY a.ptiid,b.tdkname, a.paket_parent_ptid, a.jmid ,a.is_confirmed
				   HAVING count(case when a.paket_parent_ptid = d.ptid THEN
									d.ptid
								else
									d.ptid
								end) < max(a.jml_tdk_paket)";
		//echo "<pre>$sql</pre>";
		$rs_lanjut = $base->dbquery($sql);				
		
		if($rs_lanjut->EOF)
		{
			$tpl->assign('DISPLANJUTPAKET','style="display:none"');
			$tpl->assign('rowlanjut','');
		}			
		
		while(!$rs_lanjut->EOF)
		{
			$counter_paket = $base->dbgetone("SELECT COUNT(ptid)
											  FROM rehab_medik_tindakan_list 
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
				$fungsi = '<input name="submit" type="button" onClick="window.location.replace(\'?mod=tindakan_rehab_medik&cmd=rehab_medik_act_lanjut_paket&jmid={JMID}&regpid={REGPID}&pid={PID}&ptid='.$rs_lanjut->fields['ptid'].'&tindakan_ke='.($rs_lanjut->fields['jml'] + 1).'&mydate=\'+frmlanjut.mydate_'.$rs_lanjut->fields['ptid'].'.value+\'&lljam=\'+frmlanjut.lljam_'.$rs_lanjut->fields['ptid'].'.value+\'&llmenit=\'+frmlanjut.llmenit_'.$rs_lanjut->fields['ptid'].'.value+\'&{SID}\');" value="save">';
			}
			//$fungsi = '<input name="submit" type="submit" value="save">';
			$tpl->assignDynamic('rowlanjut',array(
			'PTID' 			=> $rs_lanjut->fields['ptid'],
			'tgllanjut'		=> date('d-m-Y'),
			'VHH'			=> date('H'),
			'VMM'			=> date('i'),
			'VPAKETHEMO' 	=> $rs_lanjut->fields['tdkname'],
			'LANJUT'		=> $base->getLang('Lakukan Tindakan Ke'),
			'VJML' 			=> $rs_lanjut->fields['jml'] + 1,
			'VFUNGSILANJUT' => $fungsi,
			));
			$tpl->parseConcatDynamic('rowlanjut');
			$rs_lanjut->movenext();
		}
		// END - paket yang masih aktif
        
        $readonly =($pid==0)?'readonly="readonly"':'';
		$tpl->assign(array(
		'TAMBAHTINDAKANBARU'=> $base->getLang('Tambah Tindakan Baru'),
		'DAFTARPAKET'		=> $base->getLang('Daftar Paket Yang Masih Aktif'),
		'NAMAPAKET'			=> $base->getLang('Nama Paket'),
		'AKSI'				=> $base->getLang('Fungsi'),
		'DISPADDPAKET'		=> '',//($counter_paket > 0) ? 'style="display:none"' : '',
		'PKT'				=> '<font color="red">'.$base->getLang('Isi Jumlah Tindakan Jika Paket').'</font>',
		'JUMLAHTINDAKAN'	=> $base->getLang('Jumlah Tindakan').' : '.'<input type="text" name="jmltdkpaket" value="" size="3" '.$readonly.'>',
		));
        
        /*LoadClass('modules.person.patient.tindakan_pasien_inap');
        $mt = new tindakan_pasien_inap($base,'do_nothing');
        $tpl->assign('TAMBAHAN', $mt->sub_medical_treatment_add($base),'template');*/
        LoadClass('modules.penggunaan_obat');
        $mt = new penggunaan_obat($base,'do_nothing');
        
        $mt->Q['from'] = 'rehab';
        $mt->Q['page'] = 'consumable';
        $mt->Q['regpid'] = $regpid;
        $mt->Q['pid'] = $pid;
        $mt->Q['mod'] = 'patient_obat_menu';
        /*
        $this->Q['from'] = 'rehab';
        $this->Q['page'] = 'consumable';
        $this->Q['regpid'] = $regpid;
        $this->Q['pid'] = $pid;
        $this->Q['mod'] = 'patient_obat_menu';*/
        
        //cek rajal bukan
        $sqlCRI = "SELECT is_inpatient FROM regpatient 
        WHERE regpid='$regpid'";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];
        
        $tpl->assign('TAMBAHAN1', $mt->sub_penggunaan_obat_list($base),'template');
        $tpl->assign('TAMBAHAN2', $mt->sub_penggunaan_obat_list_not_billed($base),'template');
        
        if($cekCRI=='f'){
            $tpl->assign('TAMBAHAN3', '','template');
            $tpl->assign('TAMBAHAN4', '','template');
        }else{
            $tpl->assign('TAMBAHAN3', $mt->sub_daily_dose_list($base),'template');
            $tpl->assign('TAMBAHAN4', $mt->sub_penggunaan_obat_list_apotik($base),'template');
        }
        //$tpl->assign('TAMBAHAN4', $this->sub_patient_obat_ip_menu($base),'template');

        $sqt = "SELECT 	tdkname,a.ptiid 
				FROM poly_tdk_list a, poly_tdk_list_sub aa,poly_tdk_sub b 
				where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid AND a.tdkname NOT LIKE 'PRO CHARGE%' and b.did=23 
				AND a.is_del='f'
				ORDER BY LOWER(tdkname)
				";
		$rt = $base->dbQuery($sqt);

		$count_rowx = $rt->RecordCount();
		$count_row = round(@intval($count_rowx) / 2);
		$sisa_count_row = @intval($count_row) % 2;

		//echo "$count_rowx";
		if($rt->EOF)
		{
			$tpl->assign('rew','');
		}
		else{
			$no=1;
			while (!$rt->EOF) {

				$ptiid =$rt->fields['ptiid'];

				if($no<=$count_row)
				{
					$tpl->assignDynamic('rew',array(
						'ID' => $rt->fields['ptiid'],
						'VNAMA' => $rt->fields['tdkname'],
						));
					$tpl->parseConcatDynamic('rew');
					if($count_rowx == 1)
					{
						$tpl->assignDynamic('rew2',array(
							'ID' => "",
							'VNAMA' => "",
						));
						$tpl->parseConcatDynamic('rew2');
						$tpl->assign("DISPLAY","none");
					}
				}
				else
				{
					$tpl->assignDynamic('rew2',array(
						'ID' => $rt->fields['ptiid'],
						'VNAMA' => $rt->fields['tdkname'],
					));
					$tpl->parseConcatDynamic('rew2');
				}
				$no++;
				$rt->movenext();
			}
		}
		
    $this->tpl = $tpl;		

  }/*}}}*/

  function sub_list_tindakan_6agt2016($base)/*{{{*/  // ini khusus untuk rehab medik
  { 	
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
	#if($_SESSION['userdata']->pid=='1') $base->db->debug=true; 
	
  	$d 		= new dateparse;
    $regpid = @intval($this->get_var('regpid'));
    $jmid 	= @intval($this->get_var('jmid'));
	$tpl 	= $base->_get_tpl('patient_rehab_medik_tindakan_dokter.html');
    
	$tpl->defineDynamicBlock('row');
	$tpl->defineDynamicBlock('rowlanjut');
    
    //Disable form
    //if($this->is_orderable($base,$regpid)==false)
	$cek_bill = $base->dbGetOne("SELECT count(bpid) from bill_patient_row where regpid=".$regpid." and bphid=48 and bill_id IN (SELECT ptid from rehab_medik_tindakan_list where jmid= ".$jmid." ) ");
	if($cek_bill>0)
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
	
	$tutup = $base->dbGetOne("SELECT is_finished FROM rehab_jangmed_order WHERE jmid = {$jmid}");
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

	$diagnosa_s	= $this->get_var('diagnosa_s');
	$diagnosa_o	= $this->get_var('diagnosa_o');
	$diagnosa_a	= $this->get_var('diagnosa_a');
	$diagnosa_p	= $this->get_var('diagnosa_p');
	$weight		= $this->get_var('weight');
	$height_2	= $this->get_var('height_2');
	$bmi		= $this->get_var('bmi');
	$bp			= $this->get_var('bp');
	$pr			= $this->get_var('pr');
	$c_vr		= $this->get_var('c_vr',0);
	$textarea_2 = $this->get_var('textarea_2');
	$regpid 	= (int) $this->get_var('regpid');
	$pid 		= (int) $this->get_var('pid');
	
	$tpl->assign(array(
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
	$pid = @intval($this->get_var('pid'));

    if($this->get_var('from')=='') {
       if($this->get_var('did') == 45) {
          die('<script language="javascript">window.location.replace(\'?mod=rehab_medik_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=rehab&'.MYSID.'\');</script>');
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
	else
	{
		$tpl->assign('DISABLE','');		
	}

    $sql = "SELECT a.*, CASE WHEN a.pid=0 THEN a.nama_bebas ELSE c.name_real END AS name_real,c.name_marga,d.name_formal,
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
	
	$pttid = @intval($this->get_var('pttid', $rs->fields['req_hcid']));
	$ptiid = @intval($this->get_var('ptiid'));
	$rs->fields['hcid'] = @intval($rs->fields['hcid']);
		
	$from = $this->get_var('from');
	$did = ($from == '')?@intval($this->get_var('did',23)):23;
	$doc_id = @intval($this->get_var('doc_id'));
	
	if($did == 0)
	{
			$did = $rs->fields['current_dept_nr'];	
			if($this->get_var('mod')=='tindakan_pasien_inap_penrek') $did=54;
	}			
	if($doc_id == 0) $doc_id = $rs->fields['doctor_id'];
	if($rs->fields['ifirm_id']!="" && !isset($this->P['Submit']))
	{
		$bphid = 3;
		$excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=".$rs->fields['ifirm_id']." AND service_id=$ptiid");
		if($excepted!="")
		{
			$tdkname = $base->dbGetOne("SELECT d.name_short||':'||b.tdkname as tdk
										FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_sub c,department d 
										WHERE b.ptiid = bb.ptiid AND bb.ptsid=c.ptsid AND c.did=d.did AND b.ptiid=$ptiid
										ORDER BY d.did");
			echo "<script language='javascript'>window.alert('".$base->getLang('Biaya Tindakan')." \"".$tdkname."\" tidak dijamin oleh Perusahaan/Asuransi');</script>";
		}						
	}
		
	$onclick = "onChange=\"window.location.replace('?mod=tindakan_rehab_medik&did='+did.options[did.selectedIndex].value+'&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";
	
	$onclick_tdk = "onChange=\"window.location.replace('?mod=tindakan_rehab_medik&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&did='+did.options[did.selectedIndex].value+'&ptiid='+ptiid.options[ptiid.selectedIndex].value+'&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";

	$sql = "SELECT name_short,did FROM department where 
			1=1 AND is_inactive='f' AND is_del='f' AND did = 23
			--did NOT IN(17,5,15) 
			$sqlh ORDER BY name_formal DESC";
	$rs1 = $base->dbquery($sql);		
	if($this->get_var('did')==""){
		$did = 23;
	}else{
		$def_did = $this->get_var('did');
	}
	if($from == ''){
		$dept = $rs1->getMenu2('did',$did,false,0,0,"class=\"textbox\" style=\"width:280\" $onclick");
	}else $dept = $rs1->fields['name_short'];
	//echo $did;
    if ($did==5)$did=54;// tmp by ary req by dede
	$sql = "SELECT 	tdkname,a.ptiid 
			FROM poly_tdk_list a, poly_tdk_list_sub aa,poly_tdk_sub b 
			where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid AND a.tdkname NOT LIKE 'PRO CHARGE%' and b.did=$did 
					AND a.is_del='f'
			ORDER BY LOWER(tdkname)";
    $rs2 = $base->dbquery($sql);
    if ($did==54)$did=5;// tmp by ary req by dede
	
	if($rs2->EOF){
		$sql = "SELECT '--".$base->getLang('Tidak ada Tindakan')."--' as tdkname,-1 as ptiid";
		$rs2 = $base->dbquery($sql);
		$tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,'class=textbox style="width:280"');
	}else{
		$tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,"class=textbox style=\"width:280\" $onclick_tdk");
	}
		
		$doc_id = $rs->fields['doctor_id'];
		$doc_id2 = $rs->fields['doctor_id_k'];

		$nurse_id = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
		if($did!=$nurse_id) {
			$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");		
			$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');
			$list_doc2 = '';
			echo 'kadieu2';
		}
		else
		{
			$dok = $base->dbquery("select nama,pid from list_dokter 
									where is_discharged<>'t' and is_dead<>'t'
													AND empid IN (
														  SELECT a.empid
														  FROM doctor_dept a
															   JOIN department b ON b.did=a.did AND b.dept_code='rehab'
														   )
									ORDER BY nama 
									");	
			$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');// . ' / ';
			
			$dok2 = $base->dbquery("select nama,pid from list_perawat  
									where is_discharged<>'t' and is_dead<>'t'
									ORDER BY nama 										
											");
			$list_doc2 = $dok2->getMenu2('doc_id2', $doc_id2, false, false, 0, 'class=textbox');

			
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
			$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox  id="kelas" onchange=kosong();');
		}
		else
		{
			$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid='0'";
			$rs_class=$base->dbquery($sq_class);
			$kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox id="kelas"  onchange=kosong();');								
		}
		
    	$vnama = (@intval($pid)==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
    	if($from == '') $obat = '';
		else $obat = '<input type="button" name="button" value="'.$base->getLang('Pmk Obat dan Alkes').'" class="buttons"  onClick="popFullScreen(\'?mod=patient_obat&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&weight='.$weight.'&height_2='.$height_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');return false;">';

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
		$sqpa = " select '' as tdkname, 0 as ptiid 
					union all
					select a.tdkname,a.ptiid
					from poly_tdk_list a
						JOIN poly_tdk_list_sub aa ON a.ptiid = aa.ptiid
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
	}else{
		$tpl->assign('none_paket', 'none');
	}
  // by kel mengenai masalah tarif paket gitu
  
    //B:cv 06-10-14
    $rs_dpjp = $base->dbquery("SELECT b.nama as nama,(b.pid)::TEXT as pid,c.is_nurse	
                              FROM doctor_dept a,list_dokter b, person c	
                              WHERE a.did=23 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f' AND b.pid = c.pid AND c.is_nurse = 'f'
                            ORDER BY b.nama");	
	$list_dpjp = $rs_dpjp->getMenu2('doc_dpjp',$doc_dpjp,true,false,0,'class="textbox" id="doc_dpjp"');
    //E:cv


		$sql_terapis = $base->dbquery("SELECT a.name_real,(a.pid)::TEXT as pid,b.is_discharged,a.is_doctor,a.is_nurse, b.empid,c.did,d.name_formal
							            FROM person a,emp b,doctor_dept c,department d
							            WHERE a.pid=b.pid AND c.did = d.did  AND b.is_discharged='f'  AND b.empid=c.empid AND c.did=23 ORDER BY a.name_real ");
		$list_terapis = $sql_terapis->getMenu2('terapis', $terapis, false, false, 0, 'class=textbox');	
    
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
	'PIL_DOK'			=>($from == '')?$list_doc:'Dokter Jaga <br>'.$list_doc,
	'PIL_DOK2'			=>($from == '')?$list_doc2:'Dokter Konsultan <br>'.$list_doc2,
	'PIL_TERAPIS'		=>$list_terapis,
	'VDEPT'				=>$dept,
	'VTINDAK' 			=> $tdk,
	'VCLASS'			=>$kls,
	'REGPID'			=> $regpid,
	'JMID'				=> $jmid,
	'PID'				=> $this->get_var('pid'),
	'SID' 				=> MYSID,
	'NAME_DOKTER' 		=> $rs->fields['nama_dokter'],
	'STATUS'            => "Status",
    //add cv
    'CB_DPJP'           => $list_dpjp,
    'Penanggung Jawab'  => $base->getLang('Dokter Penanggung Jawab'),
    'Pemeriksa'         => $base->getLang('Pemeriksa'),
    'Terapis'         => $base->getLang('Terapis'),
    'SID'               => MYSID
    //end cv 
	));

    $sql_new = "SELECT a.ptid, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
					   , c.cost_dr, d.class_name
                      , a.is_confirmed
					   , (CASE WHEN a.doctor_id!=0 THEN y.name_real ELSE '-' END) as doctor_name
					   , a.paket_parent_ptid
					   , a.jml_tdk_paket
					   , a.diagnosa
				FROM rehab_medik_tindakan_list a                    
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
					 LEFT JOIN person y ON a.doctor_id = y.pid
				WHERE a.regpid=$regpid AND a.jmid = ".$jmid."
				 ORDER BY a.ptid ASC";    
     //echo "<pre>$sql_new</pre>";
    $rs = $base->dbquery($sql_new);
    $this->_fill_static_tindakan($base,$tpl);
	
    $tpl->assign('SPLC', ($from == '')?'Subspecialist':'');
    $p = new TeraNavbar($base);
	$rs = $base->dbquery($sql_new);
	$tpl->assign('PREVNEXT',$l);

	if ($rs->EOF)
	{
		$tpl->assign(array('row'=>'','HAPUS'=>''));
		$tpl->assign('IS_TUB','');
	}else{
		$tpl->assign(array(
		//'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
		'HAPUS'		=>	"<input type='button' value='Hapus' class='buttons' name='Hapus' onclick=\"otorisasi('{$idhapus}');\" />",//edit cv 191214
		'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
		));
	}
	while (!$rs->EOF)
	{		
		$pakpar = $rs->fields['paket_parent_ptid'];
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
			$tindakan_pasien = '<a href="?mod=tindakan_rehab_medik&cmd=medical_usg_notes&ptid='.$rs->fields['ptid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" onClick="NewWindow(this.href, \'usg_notes\', 900, 800, \'yes\');return false;">' . $rs->fields['tdkname'] . '</a>';
		else
			$tindakan_pasien = $rs->fields['tdkname'];
		
		if($rs->fields['ptsid']==30) $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'] . ' / ' . $this->_get_doctor_name($base, $rs->fields['dokter_id_k']);
		else $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'];
		
		if ($rs->fields["is_confirmed"]=='t')
		{
			$confm = "Confirmed";
			$is_confirm = "yes";
		}
		else
		{
			$location = "?mod=tindakan_rehab_medik&cmd=medical_treatment_confirm";
			$location .= "&desc=".$rs->fields['tdkname'];
			$location .= "&jmid=".$jmid;
			$location .= "&pid=".$pid;
			$location .= "&regpid=".$regpid;
			$location .= "&billid=".$rs->fields['ptid'];
			$location .= "&tarif=".$rs->fields['tarif'];
			
			$confm = "<input type=\"button\" value=\"Confirm\" id=\"confirmed\" />";
			$confm .= "<input type=\"hidden\" value=\"{$location}\" id=\"location\" />";
			$is_confirm = "no";
		}
		
		// cek kalo paket, order nya itu tindakan yang keberapa
		if($rs->fields['paket_parent_ptid']!='')
		{
			$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
											  FROM rehab_medik_tindakan_list 
											  WHERE paket_parent_ptid = ".$rs->fields['paket_parent_ptid']."
													AND ptid <> paket_parent_ptid
												AND tgl_tindakan <= '".$rs->fields['tgl_tindakan']."'");
			$dis_hapus='';
			$jml_ptid = $base->dbgetone("SELECT COUNT(ptid) FROM rehab_medik_tindakan_list WHERE paket_parent_ptid = {$rs->fields['ptid']}");
			if(($rs->fields['ptid'] == $rs->fields['paket_parent_ptid']) and ($jml_ptid>1))
			{
				$dis_hapus=' disabled=true; ';
			}
		}
		else
		{
			$counter_paket = '';
		}
		
		if($rs->fields['paket_parent_ptid']!=''){
				if($rs->fields['jml_tdk_paket'] > 0)
					$ket = '<br><strong>[PAKET='.$rs->fields['jml_tdk_paket'].']</strong>';
				else
					$ket = '<br/>('.$base->getLang('Tindakan ke ').' : '.$counter_paket.')';
		}else{
			$ket='';
		}
		
		$catmed = '<a href="?mod=tindakan_rehab_medik&cmd=rehab_medik_catper&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'" onclick="NewWindow(this.href,\'cat_perawat\',870,400,\'n\');return false;"><img src="images/data_medis.gif" title="'.$base->getLang('Catatan Perawatan').'" width="16" height="16" border="0" align="absmiddle"></a>';	
			
		$tpl->assignDynamic('row',array(
		'TUB' => ($rs->fields['is_tub']=='f')?'<font color=red><b>&nbsp;[ FOC ]</b></font>':'',
		'VBG'=>($rs->fields['is_subspecialist']=='f')?'#DEE0E0':'#EFEEFD',
		//'KDID'    	=> $rs->fields['kdid'],	
		'CONFM' => $confm,
		'ISCONFM' => $is_confirm,
		'TARIF' => $rs->fields['tarif'],                    				
		'REGPID'  	=> $regpid,
		'VDOKTER'	=> $rs->fields['doctor_name'],	
		'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
		//'ACT'		=> '&nbsp;' . $rs->fields['tdkname'].' '.$vdep,
		'ACT'		=> $tindakan_pasien.$ket,
		'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
		'DIS_DEL'	=> $dis_hapus,
		'VCATATAN_MEDIS'		=> $catmed,
		
		'VKELAS'	=> $rs->fields['class_name'],//$nama_kelas,
		'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
		'VDEL'		=> $rs->fields['ptid'],
		'VT'		=> $this->format_money($base,$rs->fields['tarif']),//$this->format_money($base,$rs->fields['tarif']),
		'JDK'		=> $this->format_money($base,$rs->fields['cost_dr']),//$this->format_money($base,$jdk),
		'JRS'		=> $this->format_money($base,$rs->fields['sales_rs']),//$this->format_money($base,$jrs),
		'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$this->_get_doctor_name($base, $rs->fields['dokter_id_k']),
		//'VCATPER'	=>$catper,
		//'IMG_MESIN'	=>$img_mesin,
		'SID'		=> MYSID
		));			
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
        $confm ="";
	}
			
		// START - paket yang masih aktif 		
		$sql =    "SELECT a.ptiid,b.tdkname, a.paket_parent_ptid as ptid, a.jmid,a.is_confirmed
						, count( case when a.paket_parent_ptid = d.ptid AND d.ptid <> d.paket_parent_ptid THEN
						 				d.ptid
								  ELSE
								  		d.ptid
								  END) as jml
				   FROM rehab_medik_tindakan_list a
				   	   	 		LEFT JOIN rehab_medik_tindakan_list d ON a.ptid = d.paket_parent_ptid AND a.ptid <> d.ptid 
						, poly_tdk_list b, regpatient c
				   WHERE a.regpid = c.regpid
						 AND a.ptiid = b.ptiid 
						 AND c.pid = ".$pid."
						 AND a.is_paket_closed IS NOT TRUE
				   GROUP BY a.ptiid,b.tdkname, a.paket_parent_ptid, a.jmid ,a.is_confirmed
				   HAVING count(case when a.paket_parent_ptid = d.ptid THEN
									d.ptid
								else
									d.ptid
								end) < max(a.jml_tdk_paket)";
		//echo "<pre>$sql</pre>";
		$rs_lanjut = $base->dbquery($sql);				
		
		if($rs_lanjut->EOF)
		{
			$tpl->assign('DISPLANJUTPAKET','style="display:none"');
			$tpl->assign('rowlanjut','');
		}			
		
		while(!$rs_lanjut->EOF)
		{
			$counter_paket = $base->dbgetone("SELECT COUNT(ptid)
											  FROM rehab_medik_tindakan_list 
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
				$fungsi = '<input name="submit" type="button" onClick="window.location.replace(\'?mod=tindakan_rehab_medik&cmd=rehab_medik_act_lanjut_paket&jmid={JMID}&regpid={REGPID}&pid={PID}&ptid='.$rs_lanjut->fields['ptid'].'&tindakan_ke='.($rs_lanjut->fields['jml'] + 1).'&mydate=\'+frmlanjut.mydate_'.$rs_lanjut->fields['ptid'].'.value+\'&lljam=\'+frmlanjut.lljam_'.$rs_lanjut->fields['ptid'].'.value+\'&llmenit=\'+frmlanjut.llmenit_'.$rs_lanjut->fields['ptid'].'.value+\'&{SID}\');" value="save">';
			}
			//$fungsi = '<input name="submit" type="submit" value="save">';
			$tpl->assignDynamic('rowlanjut',array(
			'PTID' 			=> $rs_lanjut->fields['ptid'],
			'tgllanjut'		=> date('d-m-Y'),
			'VHH'			=> date('H'),
			'VMM'			=> date('i'),
			'VPAKETHEMO' 	=> $rs_lanjut->fields['tdkname'],
			'LANJUT'		=> $base->getLang('Lakukan Tindakan Ke'),
			'VJML' 			=> $rs_lanjut->fields['jml'] + 1,
			'VFUNGSILANJUT' => $fungsi,
			));
			$tpl->parseConcatDynamic('rowlanjut');
			$rs_lanjut->movenext();
		}
		// END - paket yang masih aktif
        
        $readonly =($pid==0)?'readonly="readonly"':'';
		$tpl->assign(array(
		'TAMBAHTINDAKANBARU'=> $base->getLang('Tambah Tindakan Baru'),
		'DAFTARPAKET'		=> $base->getLang('Daftar Paket Yang Masih Aktif'),
		'NAMAPAKET'			=> $base->getLang('Nama Paket'),
		'AKSI'				=> $base->getLang('Fungsi'),
		'DISPADDPAKET'		=> '',//($counter_paket > 0) ? 'style="display:none"' : '',
		'PKT'				=> '<font color="red">'.$base->getLang('Isi Jumlah Tindakan Jika Paket').'</font>',
		'JUMLAHTINDAKAN'	=> $base->getLang('Jumlah Tindakan').' : '.'<input type="text" name="jmltdkpaket" value="" size="3" '.$readonly.'>',
		));
        
        /*LoadClass('modules.person.patient.tindakan_pasien_inap');
        $mt = new tindakan_pasien_inap($base,'do_nothing');
        $tpl->assign('TAMBAHAN', $mt->sub_medical_treatment_add($base),'template');*/
        LoadClass('modules.penggunaan_obat');
        $mt = new penggunaan_obat($base,'do_nothing');
        
        $mt->Q['from'] = 'rehab';
        $mt->Q['page'] = 'consumable';
        $mt->Q['regpid'] = $regpid;
        $mt->Q['pid'] = $pid;
        $mt->Q['mod'] = 'patient_obat_menu';
        /*
        $this->Q['from'] = 'rehab';
        $this->Q['page'] = 'consumable';
        $this->Q['regpid'] = $regpid;
        $this->Q['pid'] = $pid;
        $this->Q['mod'] = 'patient_obat_menu';*/
        
        //cek rajal bukan
        $sqlCRI = "SELECT is_inpatient FROM regpatient 
        WHERE regpid='$regpid'";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];
        
        $tpl->assign('TAMBAHAN1', $mt->sub_penggunaan_obat_list($base),'template');
        $tpl->assign('TAMBAHAN2', $mt->sub_penggunaan_obat_list_not_billed($base),'template');
        
        if($cekCRI=='f'){
            $tpl->assign('TAMBAHAN3', '','template');
            $tpl->assign('TAMBAHAN4', '','template');
        }else{
            $tpl->assign('TAMBAHAN3', $mt->sub_daily_dose_list($base),'template');
            $tpl->assign('TAMBAHAN4', $mt->sub_penggunaan_obat_list_apotik($base),'template');
        }
        //$tpl->assign('TAMBAHAN4', $this->sub_patient_obat_ip_menu($base),'template');
		
    $this->tpl = $tpl;		

  }/*}}}*/
  
  function sub_patient_obat_ip_menu($base)/*{{{*/
	{
		#$base->db->debug=true;
        $mod = $this->get_var('mod');
		$cmd = $this->get_var('cmd');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('patient_obat_ip_menu.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('VPID',$pid);
		$tpl->assign('VREGPID',$regpid);
        $from  = $this->get_var('from');
        //echo "mod=".$mod." cmd=".$cmd." pid=".$pid." regpid=".$regpid;
		
		$menu_list = array(
		'PEMAKAIAN_OBAT' 		=> 	array(
									'mod'	=> 'patient_obat_menu',
									'url' 	=> "?mod=patient_obat_menu&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Pemakaian Obat Dan Alkes'),
									),
		'PEMAKAIAN_OBAT2' 		=> 	array(
									'mod'	=> 'patient_obat_not_billed',
									'url' 	=> "?mod=patient_obat_not_billed&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Pemakaian Obat Dan Alkes (Not Billed)'),
									),
		'DAILY_DOSE' 	 		=> 	array(
									'mod'	=> 'patient_daily_dose',
									'url' 	=> "?mod=patient_daily_dose&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Resep Harian'),
									),
		'PEMAKAIAN_OBATAPOTIK' 	=> 	array(
									'mod'	=> 'patient_obat_apotik',
									'url' 	=> "?mod=patient_obat_apotik&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Transaksi Resep Harian dari Apotik'),
									),
		);
		
        //cari flaging rawat inap pd patient, jika true hidden=======
        $sqlCRI = "SELECT is_inpatient FROM regpatient 
        WHERE regpid='$regpid'";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];

	//cek pid user login
	$sqlCDOC = "SELECT is_doctor FROM person WHERE pid=".$_SESSION['userdata']->pid;
        $resDOC = $base->dbquery($sqlCDOC);
        $cekDOC = $resDOC->fields['is_doctor'];
		
		
		foreach($menu_list as $k => $v){
			//cek kalo dokter hidden pemakaian obat
			/*if(($k=='PEMAKAIAN_OBAT' || $k=='PEMAKAIAN_OBAT2')&&($cekDOC=='t')){
				continue;
			}*/
			//cek kalo rawat jalan hiden dadosnya
			if(($k=='DAILY_DOSE' || $k=='PEMAKAIAN_OBATAPOTIK')&&($cekCRI=='f')){
				continue;
			}
			$current = "";
			if($mod==$v['mod']){ $current = ' class="current" '; }
			$tpl->assignDynamic('row', array(
			'vurl'     	=> $v['url'],
			'vcurrent' 	=> $current,
			'vjudul'	=> $v['judul'],
			));
			$tpl->parseConcatDynamic('row');
			
		}
        
        //if($this->get_var('from')=='rehab')
            return $tpl;
        //else
		  //$this->tpl = $tpl;
	}/*}}}*/
  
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
	'Dokter_/_Perawat'	=> $base->getLang('Dokter'),//." / ".$base->getLang('Perawat')."",
	'Terapis'	=> $base->getLang('Terapis'),//." / ".$base->getLang('Perawat')."",
	'Dokter_Konsulen'	=> $base->getLang('Dokter Konsulen'),
	'SID'			=> MYSID,
	'LANJUTAN'		=> $base->getLang('Lanjutan'),
	'NURSE'			=> $base->getLang('perawat'),
	'CATATAN_MEDIS'	=> $base->getLang('Catatan')."<br>".$base->getLang('Perawatan'),
    'OBAT_ALKES'    => $base->getLang('Penggunaan Obat/Alkes'),
    ));
  }/*}}}*/
  
  function sub_medical_treatment_confirm($base)
  {
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
  		#$base->db->debug = true;
        //die(print_r($this->Q));
		$ptid = $this->get_var("billid");
		$regpid = $this->get_var("regpid");
		$pid = $this->get_var("pid");
		$jmid = $this->get_var("jmid");
        $from = $this->get_var('from');
        
		// cek pasien masih bisa di tambahin bill atau tidak
		$cek_orderable = $this->is_orderable($base,$regpid);			
		
		if($cek_orderable== false)
		{
			die("<script>alert('".$base->getLang("Tidah dapat di konfirmasi karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan.")."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
		}
		
        //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
        if($from!='registrasi' && $from!='kasir')		
		$base->db->beginTrans();
		
		// cek dulu apakah masuk ke dalam paket atau tidak lihat paket_parent_ptid
		$sql = "SELECT paket_parent_ptid,pttid,doctor_id FROM rehab_medik_tindakan_list WHERE ptid = ".$ptid;
		$rs_hemo = $base->dbquery($sql);
		
		$paket_parent = $rs_hemo->fields['paket_parent_ptid'];
		$pttid = $rs_hemo->fields['pttid'];
		$doctor_id = $rs_hemo->fields['doctor_id'];
		
		
		if($regpid=='')
			$use_skb = 'f';
		else
			$use_skb = $base->dbgetone("SELECT is_use_skb(".$regpid.")");		
		
		if($use_skb == '') $use_skb = 'f';
		
		if($pttid!='') // jika ada id tarif
		{
			$rs_tarif = $base->dbquery("SELECT ptiid, coalesce(cost_dr,0) as cost_dr, coalesce(cost_jp,0) as cost_jp, 
												coalesce(cost_other,0) as cost_other, coalesce(sales_rs,0) as sales_rs,
												coalesce(sales_bahp,0) as sales_bahp, coalesce(kso,0) as kso,
												skb, periode_id
										FROM poly_tdk_tarif 
										WHERE pttid = ".$pttid); 			
			$ptiid = $rs_tarif->fields['ptiid'];
			$periode_id = $rs_tarif->fields['periode_id'];
			$cost_dr = $rs_tarif->fields['cost_dr'];
			$cost_jp = $rs_tarif->fields['cost_jp'];
			$sales_bahp = $rs_tarif->fields['sales_bahp'];
			$cost_other = $rs_tarif->fields['cost_other'];
			$sales_rs = $rs_tarif->fields['sales_rs'];
			$skb = $rs_tarif->fields['skb'];
			$kso = $rs_tarif->fields['kso'];
			
			$tarif = $cost_dr + $sales_rs;
		}
		else
			$tarif = 0;
			
		if($tarif > 0) //jika ada tarif
		{	
			// jika tindakan bagian dari paket maka jasa dokter nya harus di bagi dengan jumlah tindakan dalam paket tersebut
			if($paket_parent!='' && $paket_parent != $ptid) 
			{
				#echo 'test1';
				$jumlah_paket = $base->dbgetone("SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = ".$paket_parent);
				if($jumlah_paket < 1)
				{
					$base->db->rollBackTrans();
					$alert = $base->getLang('Jumlah tindakan untuk paket harus lebih dari 1');
					die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
				}
                $jumlah_paket 	= 1;//direset jadi satu karena ini adalah data lanjutan paket, agar numcount di bill_patient_row satu
				$cost_dr 		= $cost_dr;
				$cost_jp 		= 0;
				$sales_bahp 	= 0;
				$cost_other 	= 0;
				$kso 			= 0; 			// kso dihitung tari paket
				$sales_rs 		= 0;
				$tarif 			= 0;
				$skb 			= 0;
				$ket 			= ($this->get_var('tindakan_ke','1')=='1')?' [Tindakan Ke '.$this->get_var('tindakan_ke','1').']':' [Paket Lanjutan Tindakan Ke '.$this->get_var('tindakan_ke','1').']';
                
			}
			elseif($paket_parent == $ptid) // jika paket
			{
				// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
				// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
				// jadi jangan hitung jasa dokter, JP, BAHP, OTHER di kepala paket
                $jumlah_paket 	= $base->dbgetone("SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = ".$paket_parent);
                $tarif 			= $tarif * $jumlah_paket;				
				$cost_dr 		= 0;
				$cost_jp 		= $cost_jp * $jumlah_paket;
				$sales_bahp 	= $sales_bahp * $jumlah_paket;
				$cost_other 	= $cost_other * $jumlah_paket;
				$sales_rs 		= $tarif;
				$kso 			= $kso * $jumlah_paket; // kso dihitung tari paket
				$skb 			= $skb * $jumlah_paket; // skb dihitung tari paket
				
				$ket 			= ' [PAKET]';
			}
			elseif(($paket_parent=='')&&($jumlah_paket==''))
			{
				$jumlah_paket = 1;//satu agar numcount dibill_patient_row 1
				$ket = '';
			}
			
			$is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
			$ifirm_id = $base->dbgetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
			
			$is_consul = $base->dbgetone("SELECT b.is_konsul FROM rehab_medik_tindakan_list a, poly_tdk_list b WHERE a.ptiid = b.ptiid AND a.ptid = ".$ptid);
			
			if($is_inpatient=='t')
			{
				if($is_consul=='t')
				{
					$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
					$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
					$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
					$konsultasi = 'Konsultasi';
				}
				else
				{
					$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
					$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
					$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
					$konsultasi = 'Treatment';
				}
				
				$coaid_cost_jp 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'jp_in'");
				$coaid_cost_other	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'other_in'");
				$coaid_sales_bahp	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'bahp_in'");
			}
			else
			{
				if($is_consul=='t')
				{
					$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
					$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
					$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
					$konsultasi = 'Konsultasi';
				}
				else
				{
					$coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
					$coaid_cost 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
					$coaid_charges 	= $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
					$konsultasi = 'Treatment';
				}
				
				$coaid_cost_jp 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'jp_out'");
				$coaid_cost_other	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'other_out'");
				$coaid_sales_bahp	= $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'bahp_out'");
			}
			
			if($coaid=='')
			{
				die("<script>alert('COA untuk ".$konsultasi." belum di set');window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
			}
			
			$tgl_tindakan = $base->dbGetOne("SELECT x.tgl_tindakan FROM rehab_medik_tindakan_list x WHERE x.ptid =	$ptid");
			$rec["regpid"] = $regpid;
			$rec["bill_id"] = $ptid;
			$rec["doctor_id"] = $doctor_id;
			$rec["description"] = $this->get_var("desc").$ket;
			$rec["bphid"] = 48;
			$rec["amount"] = number_format($tarif,0,'','');
			$rec["numcount"] = number_format($jumlah_paket,0,'','');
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
			$rec["cost_dr_orig"] = number_format($cost_dr,0,'','');
			$rec["cost_jp_orig"] = number_format($cost_jp,0,'','');
			$rec["sales_bahp_orig"] = number_format($sales_bahp,0,'','');
			$rec["cost_other_orig"] = number_format($cost_other,0,'','');
			$rec["sales_rs_orig"] = number_format($sales_rs,0,'','');
			$rec["input_date"] = $tgl_tindakan;
			$rec["base_id"] = $ptiid;
			$rec["coaid"] = $coaid;
			$rec["coaid_cost"] = $coaid_cost;
			$rec["coaid_charges"] = $coaid_charges;
			
			$rec["kso"] = number_format($kso,0,'','');
			$rec["kso_orig"] = number_format($kso,0,'','');
			
			$rec["is_dijamin"] = ($ifirm_id > 0) ? 't' : 'f';
			
			$rec["create_id"] = $_SESSION['userdata']->pid;
			$rec["modify_id"] = $_SESSION['userdata']->pid;
			$rec["periode_id"] = $periode_id;
			
			$rec["coaid_cost_jp"] 		= 	$coaid_cost_jp ;
			$rec["coaid_cost_other"] 	= 	$coaid_cost_other;
			$rec["coaid_sales_bahp"] 	= 	$coaid_sales_bahp;
			
			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$rec);
			$rs = $base->dbquery($sql);
					
			if(!$rs)
			{
				$base->db->rollBackTrans();
				$alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
			}
						 
			$ok = $base->dbquery("UPDATE rehab_medik_tindakan_list SET is_confirmed = true WHERE ptid = ".$ptid);
		}
		else
		{
			$base->db->rollBackTrans();
			$alert = $base->getLang('BELUM ADA TARIF');
		}
		
 	      
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		        	
		if($ok)
		{
		    //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
            if($from!='registrasi')  
			$base->db->commitTrans();
			$alert = $base->getLang('TINDAKAN SUDAH DIKONFIRMASI');
		}	
		else	
		{
		    //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
            if($from!='registrasi')
			$base->db->rollBackTrans();
			$alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
		}

        if($from=='kasir'){ 
            die("<script>alert('".$alert."');
                window.opener.location.replace('?mod=view_bill_controller&add_treatment=t&pid=".$pid."&regpid=".$regpid."&".MYSID."');
                window.close();
                </script>");
        }        

		if($from!='registrasi')
		die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
  }
  
	function sub_add_tindakan_6agt2016($base)
	{
	#if($_SESSION['userdata']->pid=='1') $base->db->debug = true;

		$doctor_id = $this->get_var('doctor_id');
		$regpid = $this->get_var('regpid');
		$pid=$this->get_var('pid');
		#$tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');
		$tm = $this->get_var('tgl').' '.$this->get_var('waktu');
		$doc_id=$this->get_var('doc_id');
		$jmltdkpaket = $this->get_var('jmltdkpaket',null);
		$jmid = $this->get_var('jmid');
		
		


		if($doc_id=='')
			die("<script>alert('HARAP MEMILIH DOKTER');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
		
		$ptiid=$this->get_var('ptiid');
		$pttid=$this->get_var('pttid'); 
        
        //B : cp
        $terapis = $this->get_var('terapis','');

        $doc_dpjp = $this->get_var('doc_dpjp','');
        if($doc_dpjp=='')
			die("<script>alert('HARAP MEMILIH DOKTER PENANGGUNG JAWAB !');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
		//E : cp
        
		#var_dump($pttid);
		$sql = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
		$rs = $base->dbquery($sql);
		$tm = $rs->UserTimeStamp($tm);
		
		
		$base->db->beginTrans();
		
		
		//die('stop'.$sql);
		if ($tm == '') $tm = date('Y-m-d H:i',time());
		
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
		
		$pttid = ($this->get_var('pttid') !='-1')? $this->get_var('pttid'): '';  // ini adalah HCID
		
		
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
			
			foreach($this->get_var('ptiid') as $v=>$k)
			{
		 	$sql_cek_="SELECT A.pttid 
						FROM poly_tdk_tarif A 
						WHERE A.hcid='$pttid' 
							  AND A.ptiid='$k' 
							  AND A.ttid='$ttid_2' 
							  AND A.fgid='$fgid_'
							  AND periode_start <= '$periode_date' 
							  AND is_active ='t' 
							  AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
			$pttid_new=$base->dbGetOne($sql_cek_);

				
			}
			// kalau tarif kosong coba cek group tarif umum
			if($pttid_new=='')
			{
				foreach($this->get_var('ptiid') as $b=>$c)
				{
				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid='$pttid' 
								  AND A.ptiid='$c' 
								  AND A.ttid='$ttid_2' 
								  AND A.fgid='$fgid_'
								  AND periode_start <= '$periode_date'
								  AND is_active ='t' 
								  AND tarif_tdk > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$pttid_new=$base->dbGetOne($sql_cek_);
				}
				
				

			}
		
	
	
			// kalau masih kosong juga batal input
			if($pttid_new=='')
			{					
		die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif').'\');window.location.replace(\'?mod=tindakan_rehab_medik&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');
			}
			
			$record['pttid'] = $pttid_new;

			/*echo "<pre>";
			print_r($this->P['ptiid']);
			echo "</pre>";*/
			
			// ============== END CEK UNTUK POLY TDK LIST ================== //
			foreach($this->P['ptiid'] as $p=>$o)
			{		
			//echo $o;
			$rec3['tgl_tindakan'] = $tm;
			$rec3['ptiid'] = $o;
			$rec3['regpid'] = $this->get_var('regpid');
			$rec3['doctor_id'] = ($this->get_var('doc_id') == '')?0:$this->get_var('doc_id');
			$rec3['doctor_id_k'] = $this->get_var('doc_id2');
			$rec3['terapis'] = ($terapis == '')?0:$terapis;
			$rec3['diagnosa'] = $this->get_var('diagnosa');
			$rec3['is_subspecialist']=$this->get_var('is_subspecialist','f');
			$rec3['create_id'] = $_SESSION['userdata']->pid;
			$rec3['modify_id'] = $_SESSION['userdata']->pid;
			$rec3['is_tub'] = $this->get_var('is_tub','n');
			$rec3['paket_id'] = $this->get_var('paket_id');
			$rec3['status'] = 'rehab'; // untuk membedakan bahwa ini dari rehab medik		
			$rec3['jmid'] = $jmid;
			$rec3['pttid'] = $pttid_new;
            $rec3['doctor_id'] = ($doc_dpjp == '')?0:$doc_dpjp;//add cv 07-10-14
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
				
			$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
			$xptid = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
			$rec3['ptid'] = $xptid;
			
			if($jmltdkpaket > 1){			
				$rec3['ptid'] = $xptid;
				$rec3['paket_parent_ptid'] = $xptid;
				$rec3['jml_tdk_paket'] = $jmltdkpaket;
				$rec3['is_paket'] = 't';				
			}
			
			$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
			$rs_hemo = $base->dbquery($sql);	
			

			// auto confirm
			$konfirm = new tindakan_rehab_medik($base,'_dummy');
			$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
			if($cekaut=='t'){
				
				$konfirm->Q['jmid'] = $jmid;
				$konfirm->Q['pid'] = $pid;
				$konfirm->Q['billid'] = $rec3['ptid'];
				$konfirm->Q['regpid'] = $regpid;
				$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$o);
				$konfirm->Q['from'] = 'registrasi';
				 
				$konfirm->sub_medical_treatment_confirm($base);
			}
			// END - auto confirm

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
		if($from == '') 
			return $this->sub_list_tindakan($base);
		else 
		{
			die('<script language="javascript">window.location.replace(\'?mod=rehab_medik_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
		}
	}

	function sub_add_tindakan($base)
	{
		//if($_SESSION['userdata']->pid=='1') $base->db->debug = true;

		$doctor_id = $this->get_var('doctor_id');
		$regpid = $this->get_var('regpid');
		$pid=$this->get_var('pid');
		$tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');
		$doc_id=$this->get_var('doc_id');
		$jmltdkpaket = $this->get_var('jmltdkpaket',null);
		$jmid = $this->get_var('jmid');
		
		if($doc_id=='')
			die("<script>alert('HARAP MEMILIH DOKTER');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
		
		$ptiid=$this->get_var('ptiid');
		$pttid=$this->get_var('pttid'); 
        
        //B : cp
        $terapis = $this->get_var('terapis','');

        $doc_dpjp = $this->get_var('doc_dpjp','');
        if($doc_dpjp=='')
			die("<script>alert('HARAP MEMILIH DOKTER PENANGGUNG JAWAB !');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
		//E : cp
        
		#var_dump($pttid);
		$sql = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
		$rs = $base->dbquery($sql);
		$tm = $rs->UserTimeStamp($tm);
		
		
		$base->db->beginTrans();
		
		
		//die('stop'.$sql);
		if ($tm == '') $tm = date('Y-m-d H:i',time());
		
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
		
		$pttid = ($this->get_var('pttid') !='-1')? $this->get_var('pttid'): '';  // ini adalah HCID
		
		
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
				die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif').'\');window.location.replace(\'?mod=tindakan_rehab_medik&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');
			}
			
			$record['pttid'] = $pttid_new;
			
			// ============== END CEK UNTUK POLY TDK LIST ================== //
							
			$rec3['tgl_tindakan'] = $tm;
			$rec3['ptiid'] = $this->get_var('ptiid');
			$rec3['regpid'] = $this->get_var('regpid');
			$rec3['doctor_id'] = ($this->get_var('doc_id') == '')?0:$this->get_var('doc_id');
			$rec3['doctor_id_k'] = $this->get_var('doc_id2');
			$rec3['terapis'] = ($terapis == '')?0:$terapis;
			$rec3['diagnosa'] = $this->get_var('diagnosa');
			$rec3['is_subspecialist']=$this->get_var('is_subspecialist','f');
			$rec3['create_id'] = $_SESSION['userdata']->pid;
			$rec3['modify_id'] = $_SESSION['userdata']->pid;
			$rec3['is_tub'] = $this->get_var('is_tub','n');
			$rec3['paket_id'] = $this->get_var('paket_id');
			$rec3['status'] = 'rehab'; // untuk membedakan bahwa ini dari hemodialisa		
			$rec3['jmid'] = $jmid;
			$rec3['pttid'] = $pttid_new;
            $rec3['doctor_id'] = ($doc_dpjp == '')?0:$doc_dpjp;//add cv 07-10-14
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
				
			$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
			$xptid = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
			$rec3['ptid'] = $xptid;
			
			if($jmltdkpaket > 1){			
				$rec3['ptid'] = $xptid;
				$rec3['paket_parent_ptid'] = $xptid;
				$rec3['jml_tdk_paket'] = $jmltdkpaket;
				$rec3['is_paket'] = 't';				
			}
			
			$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
			$rs_hemo = $base->dbquery($sql);	
			
			// auto confirm
			$konfirm = new tindakan_rehab_medik($base,'_dummy');
			$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
			if($cekaut=='t'){
				
				$konfirm->Q['jmid'] = $jmid;
				$konfirm->Q['pid'] = $pid;
				$konfirm->Q['billid'] = $xptid;
				$konfirm->Q['regpid'] = $regpid;
				$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$ptiid);
				$konfirm->Q['from'] = 'registrasi';
				 
				$konfirm->sub_medical_treatment_confirm($base);
			}
			// END - auto confirm
			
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
		if($from == '') 
			return $this->sub_list_tindakan($base);
		else 
		{
			die('<script language="javascript">window.location.replace(\'?mod=rehab_medik_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
		}
	}

  function sub_add_tindakan_old($base)/*{{{*/         // ini hanya untuk rehab medik
  {	
	#$base->db->debug=true;
	$doctor_id = $this->get_var('doctor_id');
    $regpid = $this->get_var('regpid');
	$pid=$this->get_var('pid');
    $tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');
    $doc_id=$this->get_var('doc_id');
	$jmltdkpaket = $this->get_var('jmltdkpaket',null);
	$jmid = $this->get_var('jmid');
	
	if($doc_id=='')
		die("<script>alert('HARAP MEMILIH DOKTER');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
	
	$ptiid=$this->get_var('ptiid');
	$pttid=$this->get_var('pttid'); 
	#var_dump($pttid);
    $sql = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
    $rs = $base->dbquery($sql);
    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());
		
		$pttid = ($this->get_var('pttid') !='-1')? $this->get_var('pttid'): '';
		$record = array();
		$record['tgl_tindakan'] = $tm;
		$record['ptiid'] = $this->get_var('ptiid');
		$record['regpid'] = $this->get_var('regpid');
		$record['doctor_id'] = ($this->get_var('doc_id') == '')?-1:$this->get_var('doc_id');
		$record['doctor_id_k'] = $this->get_var('doc_id2');
		$record['diagnosa'] = $this->get_var('diagnosa');
		$record['is_subspecialist']=$this->get_var('is_subspecialist','f');
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['is_tub'] = $this->get_var('is_tub','n');
		$record['paket_id'] = $this->get_var('paket_id');
		$record['status'] = 'rehab'; // untuk membedakan bahwa ini dari hemodialisa		
		$record['jmid'] = $jmid;
				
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
				
			$sql_cek_="SELECT A.pttid FROM poly_tdk_tarif A WHERE A.hcid='$pttid' 
						  AND A.ptiid='$ptiid' 
						  AND A.ttid='$ttid_2' 
						  AND A.fgid='$fgid_'";
			$pttid_new=$base->dbGetOne($sql_cek_);
			
			$sql_cek_="SELECT A.tarif_tdk::integer FROM poly_tdk_tarif A WHERE A.hcid='$pttid' 
						  AND A.ptiid='$ptiid' 
						  AND A.ttid='$ttid_2' 
						  AND A.fgid='$fgid_'";
			$tarif_new=$base->dbGetOne($sql_cek_);
			
			//die($sql_cek_);
			if($tarif_new==0)
			{					
				die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif').'\');window.location.replace(\'?mod=tindakan_rehab_medik&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');
			}
			$record['pttid'] = $pttid_new;
			// ============== END CEK UNTUK POLY TDK LIST ================== //

			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
			
				$ptid = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
				$record['ptid'] = $ptid;
			
				if($jmltdkpaket > 0){
					$record['paket_parent_ptid'] = $ptid;
					$record['jml_tdk_paket'] = $jmltdkpaket;
				}
				$sql = $base->db->getInsertSQL($rs_hemotdk,$record);
				$rs = $base->dbquery($sql);
			
			
			
			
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
    	if($from == '') 
			return $this->sub_list_tindakan($base);
    	else 
		{
			die('<script language="javascript">window.location.replace(\'?mod=rehab_medik_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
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
		$hemodialisa_tindakan_list 	= $this->get_var('rehab_medik_tindakan_list');		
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
					$bill=$base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE regpid='{$regpid}' AND bphid='48' AND bill_id='{$del[$k]}'");			
					if($bill=='')
					{
						$create_id = $base->dbGetOne("SELECT create_id FROM patient_tindakan WHERE ptid=".$del[$k]);												
						if($hemodialisa_tindakan_list=='t') $sql="delete from rehab_medik_tindakan_list where ptid='".$del[$k]."'";
						else $sql="delete from rehab_medik_tindakan_list where ptid='".$del[$k]."'";
						$rs = $base->dbquery($sql);
					}
					else
					{
						$tin .='- '.$base->dbGetOne("SELECT b.tdkname FROM rehab_medik_tindakan_list a,poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.ptid='".$del[$k]."'")."\\n";
					}
				}
				
				if($hemodialisa_tindakan_list==NULL) 
				{
					$sqj = "select ptid from rehab_medik_tindakan_list where regpid=".$regpid;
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
					$sqc = "select is_tub from rehab_medik_tindakan_list where ptid=".$del[$k];
					$rc = $base->dbGetOne($sqc);
					$is_tub = ($rc=='t')?'f':'t';
					$sql = "update rehab_medik_tindakan_list set is_tub = '".$is_tub."' where ptid=".$del[$k];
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
						window.location.replace(\'?mod=tindakan_rehab_medik&jmid='.$jmid.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\'); '.(($deleteorder) ? 'window.opener.location.replace(\'?mod=rehab_medik_detail&cmd=list_order_hemo\');window.close();' : '').'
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
				window.location.replace(\'?mod=tindakan_rehab_medik&jmid='.$jmid.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\'); '.(($deleteorder) ? 'window.opener.location.replace(\'?mod=rehab_medik_detail&cmd=list_order_hemo\');window.close();' : '').'
			</script>');
  		}
		else
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
			</script>');
		
		}
		
		
  }/*}}}*/
  
  function sub_rehab_medik_act_lanjut_paket($base)/*{{{*/
	{
		// cek kalo lanjutan tindakan hemodialisa, kalo ada masukkan ke order hemodialisa, (JANGAN MASUKKAN SEBAGAI PAKET)
		//print_r($this->P);
		//$base->db->debug = true;
		$from = $this->get_var('from');
		$ptid = $this->get_var('ptid','');   // id dari paket header nya (note: ptiid beda dengan ptid)
		$base->db->beginTrans();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		$mytgl = explode("-",$this->get_var('mydate'));
		$lljam = $this->get_var('lljam');
		$llmenit = $this->get_var('llmenit');
		
		$mydate = $mytgl[2].'-'.$mytgl[1].'-'.$mytgl[0].' '.$lljam.':'.$llmenit.':59';
		
		//die('TEST');
		
		if($ptid != '')
		{
			$rs_paket = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE ptid = ".$ptid);
						
			//jangmed order
			if($jmid ==0 || $jmid == '' ) 
			{
				$sql = "select nextval('rehab_jangmed_order_jmid_seq')";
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
				$rec['did']			= $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
				$rec['diagnosa']	= $this->get_var('diagnosa');
			  
				$sql	= "select * from rehab_jangmed_order where jmid = -1";
				$rs		= $base->dbquery($sql);
				$sqli	= $base->db->getInsertSql($rs,$rec);
				$rs_hemo = $base->dbquery($sqli);
			}
			//jangmed order
			
			if($mydate < $rs_paket->fields['tgl_tindakan'])
			{
				$base->db->rollBackTrans();
				if($from=='pasien'){
					die("<script language=javascript>alert(\"Tanggal untuk tindakan lanjutan tidak boleh lebih kecil dari tanggal tindakan paketnya!\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=rehab&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
				}else{
					die("<script language=javascript>alert(\"Tanggal untuk tindakan lanjutan tidak boleh lebih kecil dari tanggal tindakan paketnya!\");window.location.replace(\"?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
				}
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
			$rec3['status'] = 'rehab';
            $rec3['doctor_id_dpjp'] = ($rs_paket->fields['doctor_id_dpjp']=='')? 0:$rs_paket->fields['doctor_id_dpjp']; //add cv 07-10-14
			$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
			$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
			$rs_hemo = $base->dbquery($sql);
				
			// auto confirm
            LoadClass('modules.person.patient.tindakan_rehab_medik');                
	        $konfirm = new tindakan_rehab_medik($base,'_dummy');
			$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
            
            if($cekaut=='t'){
				
				$konfirm->Q['jmid'] = $jmid;
				$konfirm->Q['pid'] = $pid;
				$konfirm->Q['billid'] = $base->dbGetOne("select currval('rehab_medik_tindakan_list_ptid_seq')");
				$konfirm->Q['regpid'] = $regpid;
				$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$rs_paket->fields['ptiid']);
				$konfirm->Q['from'] = 'registrasi';
                $konfirm->Q['tindakan_ke'] = $this->get_var('tindakan_ke');
				 
				$konfirm->sub_medical_treatment_confirm($base);
			}
			// END - auto confirm
					
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if($rs_hemo)
			{
				$base->db->commitTrans();
				if($from=='pasien'){
					die("<script language=javascript>alert(\"ORDER SUDAH DISIMPAN!\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=rehab&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
				}else{
					die("<script language=javascript>alert(\"ORDER SUDAH DISIMPAN!\");window.location.replace(\"?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
				}
			}	
			else
			{
				$base->db->rollBackTrans();
				if($from=='pasien'){
					die("<script language=javascript>alert(\"ORDER GAGAL DISIMPAN!\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=rehab&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
				}else{
					die("<script language=javascript>alert(\"ORDER GAGAL DISIMPAN!\");window.location.replace(\"?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
				}
			}
			
		}
		else
		{
			if($from=='pasien'){
				die("<script language=javascript>alert(\"TIDAK ADA ORDER LANJUTAN PAKET !\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=rehab&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}else{
				die("<script language=javascript>alert(\"TIDAK ADA ORDER LANJUTAN PAKET !\");window.location.replace(\"?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}
		}
	}/*}}}*/
	
	
	//devel by : erik\
	//tanggal : 27 Des 2010
	//desc : history catatan perawatan rehab_medik
	function sub_rehab_medik_catper($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('rehab_medik_catatan_perawat.html');
		$regpid = $this->get_var('regpid');
		$jmid   = $this->get_var('jmid');
		$pid    = $this->get_var('pid');
		$ptid   = $this->get_var('ptid');
		
		$sql_reg = "SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) as Nama, d.tdkname,
						   (SELECT rc.keterangan FROM rehab_medik_catatan rc WHERE rc.ptid = c.ptid ORDER BY rc.create_time DESC LIMIT 1) as catper
			    	FROM regpatient a, person b, rehab_medik_tindakan_list c, poly_tdk_list d 
					WHERE a.pid = b.pid 
					  and a.regpid = c.regpid
					  and c.ptiid = d.ptiid
					  and a.regpid = $regpid
					  and c.ptid = $ptid";
    	$rs_reg = $base->dbquery($sql_reg);

		$tpl->assign(array(
		'REGPID'		=> $regpid,
		'PID'			=> $pid,
		'JMID'			=> $jmid,
		'PTID'			=> $ptid,
		
		'CAT_PERAWAT'	=> $base->getLang('Catatan Perawatan'),
		'NAMA'			=> $base->getLang('Nama'),
		'VNAMA'			=> $rs_reg->fields['nama'],
		'TINDAKAN'		=> $base->getLang('Tindakan'),
		'VTINDAKAN'		=> $rs_reg->fields['tdkname'],
		'VRESULT'		=> $rs_reg->fields['catper'],
		'DATA PASIEN'	=> $base->getLang('Data Pasien'),
		'SUBMIT'		=> $base->getLang('Simpan'),
		'TUTUP'			=> $base->getLang('Tutup'),
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_rehab_medik_catper_his($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('histori_catper_rehab.html');
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid');
		$jmid   = $this->get_var('jmid');
		$pid    = $this->get_var('pid');
		$ptid   = $this->get_var('ptid');
		$d = new dateparse;
		
		if($pid==0){
			$addsql = " AND a.regpid=".$regpid."";
		}
		$sql_reg = "SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) as Nama, d.tdkname,
						   (SELECT rc.keterangan FROM rehab_medik_catatan rc WHERE rc.ptid = c.ptid ORDER BY rc.create_time DESC LIMIT 1) as catper
						   ,c.tgl_tindakan
			    	FROM regpatient a, person b, rehab_medik_tindakan_list c, poly_tdk_list d 
					WHERE a.pid = b.pid 
					  and a.regpid = c.regpid
					  and c.ptiid = d.ptiid
					  and a.pid = $pid
					  $addsql
					  
					ORDER BY c.tgl_tindakan
					  --and c.ptid = $ptid";
		//echo "<pre>$sql_reg</pre>";
    	$rs_reg = $base->dbquery($sql_reg);
		while(!$rs_reg->EOF){
			
			$tpl->assignDynamic('row',array(
				'VTINDAKAN'	=> $rs_reg->fields['tdkname'],
				'VRESULT'	=> ($rs_reg->fields['catper']=='')?'Tidak Ada Catatan' : $rs_reg->fields['catper'],
				'VTANGGAL'		=> $d->dbtstamp2string($rs_reg->fields['tgl_tindakan']),
				'TIME'		=> $rs_reg->userTimeStamp($rs_reg->fields['tgl_tindakan'],'H:i'),
			));
			$tpl->parseConcatDynamic('row');
			$rs_reg->moveNext();
		}

		if($pid==0){
			$name = $base->dbgetone('SELECT name_bebas FROM regpatient WHERE regpid = '.$regpid);
		}else{
			$name = $base->dbgetone('SELECT name_real FROM person WHERE pid = '.$pid);
		}

		$tpl->assign(array(
		'REGPID'		=> $regpid,
		'PID'			=> $pid,
		'JMID'			=> $jmid,
		'PTID'			=> $ptid,
		
		'CAT_PERAWAT'	=> $base->getLang('Catatan Perawatan'),
		'NAMA'			=> $base->getLang('Nama'),
		'VNAMA'			=> $name,
		'TINDAKAN'		=> $base->getLang('Tindakan'),
		'VTINDAKAN'		=> $rs_reg->fields['tdkname'],
		'VRESULT'		=> $rs_reg->fields['catper'],
		'DATA PASIEN'	=> $base->getLang('Data Pasien'),
		'SUBMIT'		=> $base->getLang('Simpan'),
		'TUTUP'			=> $base->getLang('Tutup'),
		
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_rehab_medik_catper($base)/*{{{*/
	{
		//print_r($this->P);
		//$regpid = $this->get_var('regpid');
		//$jmid   = $this->get_var('jmid');
		//$pid    = $this->get_var('pid');
		$ptid   = $this->get_var('ptid');
		$keterangan   = $this->get_var('textarea_cat');
		
		$rec3['ptid']		= $ptid;							
		$rec3['create_id'] 	= $_SESSION['userdata']->pid;
		$rec3['keterangan'] = str_replace("\\","", $keterangan);
		$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_catatan WHERE 1=2");
		$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
		$rs_hemo = $base->dbquery($sql);
						
		if($base->db->debug == true){
			$base->db->rollBackTrans();
			die('DEBUG');
		}

		if($rs_hemo){
			die("<script language=javascript>alert(\"Catatan Berhasil Disimpan\");window.close();</script>");
		}else{
			die("<script language=javascript>alert(\"Catatan Gagal Disimpan\");window.close();</script>");
		}
	}/*}}}*/
	
}
?>
