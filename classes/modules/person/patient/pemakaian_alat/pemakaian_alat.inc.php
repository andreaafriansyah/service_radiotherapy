<?php
/**
  * @author Luki Rustianto [luki@terakorp.com)
  * last: Mon Jan  5 13:22:54 WIT 2004
  * last: Mon Apr  7 2008 By antio
*/
loadclass('dateparse');
class Pemakaian_Alat extends Patient
{
  var $modname = 'Pemakaian Alat';
  var $errmsg = '';
	
  function pemakaian_alat(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Pemakaian_Alat: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("pemakaian_alat: no submenu '$submenu' function");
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
    else return $this->sub_list_pemakaian($base);
  }/*}}}*/

  function sub_list_pemakaian_orig($base)/*{{{*/
  {
    $regpid = @intval($this->get_var('regpid'));
    $d = new dateparse;
//    $bill_stat=$base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid");
//    if($bill_stat=='2')
//    {
//     $tpl=die("<h3><center><br><br><font color=red><b>ANDA TIDAK BISA MENAMBAHKAN PEMAKAIAN ALAT,<BR>TAGIHAN SUDAH DIKONFIRMASI OLEH BAGIAN KEUANGAN<BR><br>SILAHKAN HUBUNGI BAGIAN KEUANGAN</b></font><br><br><input type=button class=buttoms value=Tutup onclick=window.close()></center></h3>");
//    }
//    else
//    {     
		$tpl = $base->_get_tpl('patient_pemakaian_alat.html');
//    }
		if($this->get_var('print')!='')
		{
			$tpl = $base->_get_tpl('pemakaian_alat_print.html');
		}
		$tpl->defineDynamicBlock('row');

    if ($this->errmsg != '')
    {
      $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
      $tpl->assign('ERRMSG',"");
    }
		$sql = "SELECT 	a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f' and pid<>0)as max_regpid,
    					c.name_real,c.name_marga,d.name_formal,(SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
      					(SELECT f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr 
      					FROM 	hotel_class f,hotel_room g,hotel_bed h 
      					WHERE 	f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed,
	  					(SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
        		FROM 	regpatient a,person c, department d
        		WHERE 	a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";

    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
      return;
    }

    //alat
    $sql = "SELECT myconcats(b.shortname, myconcats('-',b.longname)),b.eqid
            FROM equipment b WHERE eqid<>3 ORDER BY b.shortname";

    $rs3 = $base->dbquery($sql);

		$eqid = $this->get_var('eqid');
		$etid = $this->get_var('etid');
		$numcount = @intval($this->get_var('numcount'));
		
		if($rs->fields['ifirm_id']!="" && $eqid!="" && !isset($this->P['Submit']))
		{
			$bphid = 2;
			$excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=".$rs->fields['ifirm_id']." AND service_id='$eqid'");
			if($excepted!="")
			{
				$alat = $base->dbGetOne("SELECT longname FROM equipment where eqid='$eqid'");
				echo "<script language='javascript'>window.alert('Biaya penggunaan alat \"".$alat."\" tidak dijamin oleh Perusahaan/Asuransi');</script>";
			}						
		}
		
//Disable form 
/*    if($base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid=$regpid") == 't')
    {
        if($regpid < $rs->fields['max_regpid'])
        {
          $tpl->assign('DISABLE','onload="return disable_form(document.all);"');
		  $tpl->assign('DISABLECHECK','alert(\'{Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu} !\'); return false;');
        }
        else
        {
          $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
		  $tpl->assign('DISABLECHECK','');
        }
    }
    elseif($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
    {
      $tpl->assign('DISABLE','onload="return disable_form_confirm(document.all);"');
	  $tpl->assign('DISABLECHECK','alert(\'{ANDA_TIDAK_BISA_MENAMBAHKAN_PEMAKAIAN_ALAT},\n {TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN} \n {SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN} !\'); return false;');
    }
    else
    {
        $tpl->assign('DISABLE','');
		$tpl->assign('DISABLECHECK','');
    }
*/
		if($this->is_orderable($base,$regpid)==false)
		{
			$tpl->assign('VIEWLIST','');
			$tpl->assign('DISABLE','onload="return disable_form(document.all);"');
			$tpl->assign('DISABLECHECK','alert(\'{Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu} !\'); return false;');
		}
		else
		{
			$tpl->assign('VIEWLIST','style="display:none"');
			$tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
			$tpl->assign('DISABLECHECK','');
		}
		
		
		
		if($eqid != '' ){
			$sql = "SELECT a.class_name,c.etid FROM hotel_class a,equipment b, equipment_tarif c 
							WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ORDER BY a.hcid ";
			$rs2 = $base->dbquery($sql);
		
			if (!$rs2->EOF){
				if($rs->fields['is_inpatient']=='t')
				{
					$rs->fields['hcid'] = @intval($rs->fields['hcid']);
					$etid = $base->dbGetOne($sq="SELECT c.etid FROM hotel_class a,equipment b, equipment_tarif c 
							WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' AND c.hcid=".$rs->fields['hcid']." ORDER BY a.hcid ");
				}
				$kls = $rs2->getMenu2('etid',$etid,false,false,0,'class=textbox');
			
			}else{
				$kls  = "<select name=\"etid\" class=textbox>";
				$kls .= "<option></option><option selected value=''>Standar</option>";
				$kls .= "</select>";
			}

		}else{
			$eqid = '';
			$kls  = "<select name=\"etid\" class='textbox'><option value=0 SELECTED>"; 
			$kls .= " &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option></select>";
		}

	  $equ = $rs3->getMenu2('eqid',$eqid,true,false,0,'onchange="this.form.action = this.form.action + \'&tgl=\'+this.form.tgl.value+\'&bln=\'+this.form.bln.value+\'&thn=\'+this.form.thn.value+\'&etid=\'+this.form.etid.value+\'&numcount=\'+this.form.numcount.value; this.form.submit();" class=textbox');

		
		if($eqid != '' ){
			$tpl->assign('CHECK',"add_pemakaian");
		}
    else
    {
			$tpl->assign('CHECK',"");
    }

    //kelas tarif  VKAMAR/RUANG $rs->fields['room_prefix'] ." ". $rs->fields['room_nr']  // hotel_room
	
	
	$the_doctor = $rs->fields['doctor_id'];
	// COMBO DOCTOR
	#$base->db->debug = true;
	$hide_cbd_doc = 'disabled style="display:none; visibility:hidden;"';
	//$hide_cbd_doc = 'disabled';
	$hide_cbd_doc = '';
	if($eqid != '')
	{
		if($base->dbGetOne("SELECT is_req_doctor FROM equipment WHERE eqid=".$eqid)=='t')
		{
			$hide_cbd_doc = '';			
			$doctor_id = $this->get_var('doctor_id');
			$doctor_id = ($doctor_id=='') ? $rs->fields['doctor_id'] : $doctor_id;
		}
		else
		{
			$doctor_id = $rs->fields['doctor_id'];
		}
	}
	else
	{
		$doctor_id = $rs->fields['doctor_id'];
	}
	$sql = "SELECT nama,pid FROM list_dokter WHERE is_dead='f' AND is_discharged='f'".$and_sql;
	$rs_doc = $base->dbQuery($sql);
	$cb_doc = $rs_doc->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox" '.$hide_cbd_doc);
	
	$sqt = "SELECT 'No', 'n' UNION
			SELECT 'Yes', 't'";
	$rt = $base->dbQuery($sqt);
	$is_tub = $rt->getMenu2('is_tub',$this->get_var('is_tub','n'),false,false,0,'class="textbox" disabled style="display:none; visibility:hidden;"');
	
    $tpl->assign(array(
 	'VDISP_HEADER'	=> ($rs->fields['is_inpatient']=='t')?'none':'',
      'NOREG' => $this->get_admit_id($rs->fields['regpid']),
      'VNOREG' => $this->get_medical_record_id($rs->fields['pid']),
      'NAME_UNIT' => $rs->fields['name_formal'],
      'NAME_REAL' => (@intval($rs->fields['pid'])==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
      'NAME_FAMILY' => (@intval($rs->fields['pid'])==0)?'':$rs->fields['name_marga'],
	  'Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu'=>$base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu'),
	  'ANDA_TIDAK_BISA_MENAMBAHKAN_PEMAKAIAN_ALAT'		=>$base->getLang('Anda tidak bisa menambahkan pemakaian alat'),
	  'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN'	=>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
	  'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'				=>$base->getLang('Silahkan hubungi bagian keuangan'),
      'RUANG' => $rs->fields['namabed'],
      //'DOCTOR_ID' => $rs->fields['doctor_id'],
	  'VCB_DOC'		=> $cb_doc,
      'EQ' => $equ,
      'EQCLASS' => $kls,
      'REGPID'=> $regpid,
      'PID'=> $this->get_var('pid'),
			'VJUMLAH' =>$this->get_var('numcount'),
			'IS_TUB'	=>	$is_tub,
      'SID' => MYSID,
      'NAME_DOKTER' => $rs->fields['nama_dokter']));
		/*
		$sql = "SELECT a.tgl_pakai,a.numcount,a.diagnosa,b.shortname,d.class_name,a.paid,a.doctor_id,a.is_tub  
            FROM patient_alat a 
              JOIN equipment b ON a.eqid=b.eqid 
              LEFT JOIN equipment_tarif	c ON c.etid=a.etid
              LEFT JOIN hotel_class d	ON d.hcid=c.hcid
            WHERE a.regpid='$regpid' AND b.is_medical = 't' ORDER BY paid DESC";
		*/
		
		// haekal
		$sql = "SELECT a.tgl_pakai,a.numcount,a.diagnosa,myconcats(b.shortname, myconcats('-',b.longname)) as shortname,d.class_name,a.paid,a.doctor_id,a.is_tub
						,(CASE WHEN e.ifirm_id IS NULL THEN
							   c.tarif_khusus
						  ELSE
							   c.tarif_khusus_p
						  END) as amount  
						, f.share_visite,get_name(a.create_id) as name
            FROM patient_alat a 
              JOIN equipment b ON a.eqid=b.eqid 
              LEFT JOIN equipment_tarif	c ON c.etid=a.etid
              LEFT JOIN hotel_class d	ON d.hcid=c.hcid
			  LEFT JOIN bill_patient_row e ON (e.bphid=2 AND a.paid=e.bill_id)
			  LEFT JOIN emp f ON (e.doctor_id=f.pid)
            WHERE a.regpid='$regpid' AND b.is_medical = 't' ORDER BY paid DESC";

    $rs = $base->dbquery($sql);
    $this->_fill_static_pemakaian($base,$tpl);
		
		//list pemakaian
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
			($rs->fields['class_name'] == '')? $vclass = $base->getLang('Standar') : $vclass = $rs->fields['class_name'] ;

			if($rs->fields['doctor_id'] != $the_doctor)
				$handle_doctor = "<br>[ Entri oleh :" .$this->_get_doctor_name($base, $rs->fields['doctor_id'])."]";
			else
				$handle_doctor = '';
				
			$is_tub = ($rs->fields['is_tub']=='t')?'[ TUB ]':'';
			
			// BILL
			$jm = ($rs->fields['share_visite'] / 100) * @intval($rs->fields['amount'] * $rs->fields['numcount']);
			if($rs->fields['is_tub']=='t') {					
				$ds = @intval($rs->fields['amount'] * $rs->fields['numcount']) - $jm;
				$dk = 0;
			} else {				
				$ds = @intval($rs->fields['amount'] * $rs->fields['numcount']) - $jm;			
				$dk = @intval($rs->fields['amount'] * $rs->fields['numcount']) - $ds;
			}
							
			$tpl->assignDynamic('row',array(
					'KDID'    => $rs->fields['kdid'],
					'VPAID'=>$rs->fields['paid'],
					'REGPID'  => $regpid,
					'DATE' => $d->dbtstamp2string($rs->fields['tgl_pakai']),
					#'VALAT'	=> '&nbsp;' . $rs->fields['shortname'].$handle_doctor,
					'VALAT'	=> '&nbsp;' . $rs->fields['shortname'],
					'VUSER'		=>$rs->fields['name'],
					'VCLASS'	=> '&nbsp;' . $vclass,
					'VJUMLAH'	=> '&nbsp;' . $rs->fields['numcount'],
					'JDK'		=> $this->format_money($base,$dk),
					'JRS'		=> $this->format_money($base,$ds),
					'NOTE'=> '&nbsp;' . $rs->fields['diagnosa'].' '.$is_tub,
					'TIME'   => $rs->userTimeStamp($rs->fields['tgl_pemakaian'],'H:i'),
					'SID'	=> MYSID
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
    $this->tpl = $tpl;
  }/*}}}*/


    function sub_list_pemakaian($base)/*{{{*/
    {
        $regpid = @intval($this->get_var('regpid'));
        $d   = new dateparse;
		$tpl = $base->_get_tpl('patient_pemakaian_alat.html');
		if($this->get_var('print')!=''){
			$tpl = $base->_get_tpl('pemakaian_alat_print.html');
		}
		$tpl->defineDynamicBlock('row');
        $is_orderable = $this->is_orderable($base,$regpid);
	    $tpl->assign(array(
		'DISPACT' => ($is_orderable) ? '' : 'style="display:none"',
		'REGPID'  => $regpid,
		'PID'     => $pid,
	    ));
			
        if ($this->errmsg != ''){
            $tpl->assign('ERRMSG',$this->errmsg . "<br>");
        }else{
            $tpl->assign('ERRMSG',"");
        }
	
    	// haekal
    	$sql = "SELECT a.tgl_pakai,a.numcount,a.diagnosa,/*myconcats(b.shortname, myconcats('-',b.longname))*/ myconcats('',b.longname) as shortname,d.class_name,a.paid,a.doctor_id,a.is_tub
				,(CASE WHEN e.ifirm_id IS NULL THEN
						 c.tarif_khusus
					ELSE
						 c.tarif_khusus_p
					END) as amount  
				, f.share_visite,get_name(a.create_id) as name
				, e.bpid,e.is_confirmed
                FROM patient_alat a 
				JOIN equipment b ON a.eqid=b.eqid 
				LEFT JOIN equipment_tarif	c ON c.etid=a.etid
				LEFT JOIN hotel_class d	ON d.hcid=c.hcid
				LEFT JOIN bill_patient_row e ON (e.bphid=2 AND a.paid=e.bill_id)
				LEFT JOIN emp f ON (e.doctor_id=f.pid)
                WHERE a.regpid='$regpid' AND b.is_medical = 't' ORDER BY tgl_pakai DESC";
        $rs = $base->dbquery($sql);
		//if($_SESSION['userdata']->pid == 2) echo '<pre>'.$sql.'</pre>';
        $this->_fill_static_pemakaian($base,$tpl);
		//list pemakaian
		$p  = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		/*$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l  = "";
		$links = $p->getlinks("all", "on");
		for($y = 0; $y < count($links); $y++){
            $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);*/
		if ($rs->EOF){
			$tpl->assign('row','<tr><td colspan=10>'.$base->getLang('Data Kosong').'</td></tr>');
		}
		while (!$rs->EOF)
		{	
			($rs->fields['class_name'] == '')? $vclass = $base->getLang('Standar') : $vclass = $rs->fields['class_name'] ;
			if($rs->fields['doctor_id'] != $the_doctor)
				$handle_doctor = "<br>[ Entri oleh :" .$this->_get_doctor_name($base, $rs->fields['doctor_id'])."]";
			else
				$handle_doctor = '';
			$is_tub = ($rs->fields['is_tub']=='t')?'[ TUB ]':'';
			// BILL
			$jm = ($rs->fields['share_visite'] / 100) * @intval($rs->fields['amount'] * $rs->fields['numcount']);
			if($rs->fields['is_tub']=='t'){					
				$ds = @intval($rs->fields['amount'] * $rs->fields['numcount']) - $jm;
				$dk = 0;
			}else{				
				$ds = @intval($rs->fields['amount'] * $rs->fields['numcount']) - $jm;			
				$dk = @intval($rs->fields['amount'] * $rs->fields['numcount']) - $ds;
			}
							
            if ($rs->fields["is_confirmed"] == "t"){
                $is_confirm = "yes";
            }else{
                $is_confirm = "no";
            }
        							
			$tpl->assignDynamic('row',array(
			'KDID'       => $rs->fields['kdid'],
			'VPAID'      => $rs->fields['paid'],
            'ISCONFM'    => $is_confirm,
			'REGPID'     => $regpid,
			'DATE'       => $d->dbtstamp2string($rs->fields['tgl_pakai']),
			'VALAT'	     => '&nbsp;' . $rs->fields['shortname'],
			'VUSER'	     => $rs->fields['name'],
			'VCLASS'	 => '&nbsp;' . $vclass,
			'DISABLEDEL' => ($rs->fields['bpid']!='') ? 'disabled="disabled"' : '',
			'VDOKTER'    => ($rs->fields['doctor_id'] > 0) ? '' : $this->_get_doctor_name($base, $rs->fields['doctor_id']),
			'VJUMLAH'	 => '&nbsp;' . $rs->fields['numcount'],
			'JDK'		 => $this->format_money($base,$dk),
			'JRS'		 => $this->format_money($base,$ds),
			'NOTE'       => '&nbsp;' . $rs->fields['diagnosa'].' '.$is_tub,
			'TIME'       => $rs->userTimeStamp($rs->fields['tgl_pemakaian'],'H:i'),
			'DISPACT'    => ($is_orderable) ? '' : 'style="display:none"',
			'SID'	     => MYSID
			));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
        $tpl->assign('TAMBAHAN', $this->sub_list_pemakaian_add($base),'template');
		$this->tpl = $tpl;
    }/*}}}*/
    
    
    function sub_list_pemakaian_add($base)/*{{{*/
    {		
        $tpl = $base->_get_tpl('patient_pemakaian_alat_add2.html');
        $tpl->defineDynamicBlock(array('row','row2'));
        $this->_fill_static_pemakaian($base,$tpl);
        $regpid = @intval($this->get_var('regpid'));
        $sql = "SELECT a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f' and pid<>0)as max_regpid,
							c.name_real,c.name_marga,d.name_formal,(SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
						(SELECT f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr 
						FROM 	hotel_class f,hotel_room g,hotel_bed h 
						WHERE 	f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed,
							(SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid,
							e.fgid, a.req_hcid, a.current_bed_nr, a.is_inpatient 
        		FROM regpatient a LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id,person c, department d
        		WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
            return;
        }
    	$eqid = $this->get_var('eqid');
    	$etid = $this->get_var('etid');
    	$numcount = @intval($this->get_var('numcount'));
        $ifirm_id = $rs->fields['ifirm_id'];
    	if($ifirm_id!="" && $eqid!="" && !isset($this->P['Submit']))
    	{
    		$bphid = 2;
    		$excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=".$rs->fields['ifirm_id']." AND service_id='$eqid'");
    		if($excepted!="")
    		{
    			$alat = $base->dbGetOne("SELECT longname FROM equipment where eqid='$eqid'");
    			echo "<script language='javascript'>window.alert('Biaya penggunaan alat \"".$alat."\" tidak dijamin oleh Perusahaan/Asuransi');</script>";
    		}						
    	}
        if($this->is_orderable($base,$regpid)==false)
    	{
    		$tpl->assign('DISPLIST',' style="display:none"');
    		$tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,3).'</font></h1></center>');
    		$tpl->assign('VDISPLAY',' style="display:none"');
    	}
    	else
    	{
    		$tpl->assign('DISPLIST',' ');
    		$tpl->assign('VMSG','');
    		$tpl->assign('VDISPLAY','');
    	}
        
        //nentuin hcid
		$curr_hcid = $this->get_patient_default_hcid($base,$regpid);	
	
        $is_inpatient = $rs->fields['is_inpatient'];
        //alat
				# hanya untuk kedoya ada tindakan di hidden yaitu dengan id 474: Syiring Pump dikarenakan double masterdata 
        $sql = "SELECT b.longname as name, b.eqid as id FROM equipment b WHERE b.eqid NOT IN (474,473) ORDER BY b.shortname";
        $rs3 = $base->dbquery($sql);
        $count_rowx = $rs3->RecordCount();
    	$count_rowx = round(@intval($count_rowx) / 2);
        $equ = $rs3->getMenu2('eqidtemp',$eqid,true,false,0,'onchange="this.form.action = this.form.action + \'&tgl=\'+this.form.tgl.value+\'&bln=\'+this.form.bln.value+\'&thn=\'+this.form.thn.value+\'&etid=\'+this.form.etid.value+\'&numcount=\'+this.form.numcount.value; this.form.submit();" class=textbox');
        $rs3->moveFirst();
        if($rs3->EOF){
            $tpl->assign('row', '');
    	}else{
            $no=1;
            while(!$rs3->EOF)
    		{
    			$rs3eqid = $rs3->fields['id'];
                $eqid    = $rs3->fields['id'];
				
                $vclass  = $this->_load_hotel_class($base,$eqid,$curr_hcid);
					
    			$tpl->assignDynamic('row', array(
                'EQID'	 => $eqid,
                'VNAMA'	 => $rs3->fields['name'],
                'VCLASS' => $vclass,
    			));
    			$tpl->parseConcatDynamic('row');
    			$no++;
    			$rs3->moveNext();
            }
        }
		$tpl->assign('CHECK',"add_pemakaian");
		$the_doctor = $rs->fields['doctor_id'];
    	$hide_cbd_doc = 'disabled style="display:none; visibility:hidden;"';
    	$hide_cbd_doc = '';
    	if($eqid != '')
    	{
    		if($base->dbGetOne("SELECT is_req_doctor FROM equipment WHERE eqid=".$eqid)=='t')
    		{
    			$hide_cbd_doc = '';			
    			$doctor_id = $this->get_var('doctor_id');
    			$doctor_id = ($doctor_id=='') ? $rs->fields['doctor_id'] : $doctor_id;
    		}
    		else
    		{
    			$doctor_id = $rs->fields['doctor_id'];
    		}
    	}
    	else
    	{
    		$doctor_id = $rs->fields['doctor_id'];
    	}
    	$sql = "SELECT nama,pid FROM list_dokter WHERE is_dead='f' AND is_discharged='f'".$and_sql;
    	$rs_doc = $base->dbQuery($sql);
    	$cb_doc = $rs_doc->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox" id="doctor_id" '.$hide_cbd_doc);
    	
    	$sqt = "SELECT 'No', 'n' UNION
    			SELECT 'Yes', 't'";
    	$rt  = $base->dbQuery($sqt);
    	$is_tub = $rt->getMenu2('is_tub',$this->get_var('is_tub','n'),false,false,0,'class="textbox" disabled style="display:none; visibility:hidden;"');
    	
        $sqltgl = "SELECT to_char(reg_date, 'Mon dd yyyy') as tanggal FROM vregpatient WHERE regpid = $regpid ";
        $tglreg = $base->dbGetOne($sqltgl);
        $tglreg = date('d-m-Y',strtotime($tglreg));
        
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tpl->assign(array(
        'tgl1'          => $tgl1,
        'VDISP_HEADER'	=> ($rs->fields['is_inpatient']=='t')?'none':'',
        'RUANG'         => $rs->fields['namabed'],
        'VCB_DOC'		=> $cb_doc,
        'EQ'            => $equ,
        'EQCLASS'       => $kls,
        'REGPID'        => $regpid,
        'PID'           => $this->get_var('pid'),
        'VJUMLAH'       => $this->get_var('numcount'),
        'IS_TUB'	    => $is_tub,
        'SID'           => MYSID,
        'NAME_DOKTER'   => $rs->fields['nama_dokter'],
        'NOJAMIN'       => $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
        'NTINDAKAN'     => $base->getLang('Tidak Ada Tindakan'),
        'alerttgl'      => $base->getLang('Tidak Diperbolehkan Memilih Tanggal Sebelum Tanggal Registrasi '),
        'tglreg'        => $tglreg,
        'regpid'        => $regpid,
        'hcid_def'      => $curr_hcid,
        'ifirm'         => $ifirm_id,
        
        'Tambah baru'   => $base->getLang('Tambah Baru'),
        'NOCHECK'       => $base->getLang('Tindakan equipment belum dipilih'),
		'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
		'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
		'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
        ));
        return $tpl;
    }/*}}}*/
    
  
    function sub_list_pemakaian_add_old($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('patient_pemakaian_alat_add.html');
        $tpl->defineDynamicBlock(array('row','row2'));
        $this->_fill_static_pemakaian($base,$tpl);
        $regpid = @intval($this->get_var('regpid'));
        $sql = "SELECT a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f' and pid<>0)as max_regpid,
							c.name_real,c.name_marga,d.name_formal,(SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
						(SELECT f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr 
						FROM 	hotel_class f,hotel_room g,hotel_bed h 
						WHERE 	f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed,
							(SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid,
							e.fgid
        		FROM regpatient a LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id,person c, department d
        		WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
            return;
        }
    	$eqid = $this->get_var('eqid');
    	$etid = $this->get_var('etid');
    	$numcount = @intval($this->get_var('numcount'));
    	$fgid = ($rs->fields['fgid']=='') ? 1 : $rs->fields['fgid'];
    	if($rs->fields['ifirm_id']!="" && $eqid!="" && !isset($this->P['Submit']))
    	{
    		$bphid = 2;
    		$excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=".$rs->fields['ifirm_id']." AND service_id='$eqid'");
    		if($excepted!="")
    		{
    			$alat = $base->dbGetOne("SELECT longname FROM equipment where eqid='$eqid'");
    			echo "<script language='javascript'>window.alert('Biaya penggunaan alat \"".$alat."\" tidak dijamin oleh Perusahaan/Asuransi');</script>";
    		}						
    	}
        if($this->is_orderable($base,$regpid)==false)
    	{
    		$tpl->assign('DISPLIST',' style="display:none"');
    		$tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,3).'</font></h1></center>');
    		$tpl->assign('VDISPLAY',' style="display:none"');
    	}
    	else
    	{
    		$tpl->assign('DISPLIST',' ');
    		$tpl->assign('VMSG','');
    		$tpl->assign('VDISPLAY','');
    	}
        	
    /* look down dude!!
    if($eqid != '' )
    {
    	$sql = "SELECT a.class_name,c.etid FROM hotel_class a,equipment b, equipment_tarif c 
    					WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ORDER BY a.hcid ";
    	$rs2 = $base->dbquery($sql);
    
    	if (!$rs2->EOF)
        {
    		if($rs->fields['is_inpatient']=='t')
    		{
    			$rs->fields['hcid'] = @intval($rs->fields['hcid']);
    			$etid = $base->dbGetOne($sq="SELECT c.etid FROM hotel_class a,equipment b, equipment_tarif c 
    					WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' AND c.hcid=".$rs->fields['hcid']." ORDER BY a.hcid ");
    		}
    		$kls = $rs2->getMenu2('etid',$etid,false,false,0,'class=textbox');
    	
    	}else{
    		$kls  = "<select name=\"etid\" class=textbox>";
    		$kls .= "<option></option><option selected value=''>Standar</option>";
    		$kls .= "</select>";
    	}

	}
    else
    {
		$eqid = '';
		$kls  = "<select name=\"etid\" class='textbox'><option value=0 SELECTED>"; 
		$kls .= " &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</option></select>";
	}*/
    
    //declare array ptiid yg tdk dijamin ERIK===========================
    $ifirm_id = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
    if(!empty($ifirm_id)){
        $sql_nj = "SELECT service_id from insurance_exception a where ifirm_id = $ifirm_id and a.bphid =2";
        $res_nj = $base->dbquery($sql_nj);
        while(!$res_nj->EOF)
	    {
            $eqid_nj	=	$res_nj->fields['service_id'];
            $ar_eqid_nj[$eqid_nj] = $eqid_nj;
            $res_nj->moveNext();  
        }
    } // (^_^)V
    
        
    $sql = "SELECT a.class_name,c.etid 
						FROM hotel_class a,equipment b, equipment_tarif c 
    					WHERE a.hcid=c.hcid AND c.eqid=b.eqid  AND c.tarif_khusus !='0' AND c.fgid = ".$fgid."
							ORDER BY a.hcid ";
   	$rs2 = $base->dbquery($sql);
    $kls = $rs2->getMenu2('etid',$etid,false,false,0,'class=textbox');
    		
    //alat
    $sql = "SELECT 
                b.longname as name,
                b.eqid as id
            FROM equipment b ORDER BY b.shortname";

    $rs3 = $base->dbquery($sql);
    $count_rowx= $rs3->RecordCount();
	$count_rowx= round(@intval($count_rowx) / 2);
    
    $equ = $rs3->getMenu2('eqidtemp',$eqid,true,false,0,'onchange="this.form.action = this.form.action + \'&tgl=\'+this.form.tgl.value+\'&bln=\'+this.form.bln.value+\'&thn=\'+this.form.thn.value+\'&etid=\'+this.form.etid.value+\'&numcount=\'+this.form.numcount.value; this.form.submit();" class=textbox');
    $rs3->moveFirst();
    
    if($rs3->EOF) 
	{
		$tpl->assign('row', '');
	}
	else
	{
        $no=1;
        while(!$rs3->EOF)
		{
		    //if($no<=$count_rowx)
			//{
			$rs3eqid = $rs3->fields['id'];
            $hasil_nj = 0;
		    if(!empty($ar_eqid_nj[$rs3eqid])){
                $hasil_nj = 1;		          	              
		    }
				  $tpl->assignDynamic('row', array(
					  'EQID'		=>	$rs3->fields['id'],
                      'NJ_EQID'     =>  $hasil_nj,
					  'VNAMA'		=>	$rs3->fields['name'],
				  ));
				
				  $tpl->parseConcatDynamic('row');
			/*}
			//else
			{	  		  	
			     $tpl->assignDynamic('row2', array(
					  'EQID'		=>	$rs3->fields['id'],
					  'VNAMA'		=>	$rs3->fields['name'],
				  ));
				
				  $tpl->parseConcatDynamic('row2');
			}*/
			
			$no++;
			$rs3->moveNext();
        }
   }
	
	//if($eqid != '' ){
		$tpl->assign('CHECK',"add_pemakaian");
	//}
    //else
    //{
	//		$tpl->assign('CHECK',"");
    //}

	
	
	$the_doctor = $rs->fields['doctor_id'];
	// COMBO DOCTOR
	#$base->db->debug = true;
	$hide_cbd_doc = 'disabled style="display:none; visibility:hidden;"';
	//$hide_cbd_doc = 'disabled';
	$hide_cbd_doc = '';
	if($eqid != '')
	{
		if($base->dbGetOne("SELECT is_req_doctor FROM equipment WHERE eqid=".$eqid)=='t')
		{
			$hide_cbd_doc = '';			
			$doctor_id = $this->get_var('doctor_id');
			$doctor_id = ($doctor_id=='') ? $rs->fields['doctor_id'] : $doctor_id;
		}
		else
		{
			$doctor_id = $rs->fields['doctor_id'];
		}
	}
	else
	{
		$doctor_id = $rs->fields['doctor_id'];
	}
	$sql = "SELECT nama,pid FROM list_dokter WHERE is_dead='f' AND is_discharged='f'".$and_sql;
	$rs_doc = $base->dbQuery($sql);
	$cb_doc = $rs_doc->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox" '.$hide_cbd_doc);
	
	$sqt = "SELECT 'No', 'n' UNION
			SELECT 'Yes', 't'";
	$rt = $base->dbQuery($sqt);
	$is_tub = $rt->getMenu2('is_tub',$this->get_var('is_tub','n'),false,false,0,'class="textbox" disabled style="display:none; visibility:hidden;"');
	
    $sqltgl = "SELECT to_char(reg_date, 'Mon dd yyyy') as tanggal FROM vregpatient WHERE regpid = $regpid ";
    $tglreg = $base->dbGetOne($sqltgl);
    $tglreg = date('d-m-Y',strtotime($tglreg));
    
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tpl->assign(array(
    'tgl1'          => $tgl1,
    'VDISP_HEADER'	=> ($rs->fields['is_inpatient']=='t')?'none':'',
    'RUANG'         => $rs->fields['namabed'],
    'VCB_DOC'		=> $cb_doc,
    'EQ'            => $equ,
    'EQCLASS'       => $kls,
    'REGPID'        => $regpid,
    'PID'           => $this->get_var('pid'),
    'VJUMLAH'       => $this->get_var('numcount'),
    'IS_TUB'	    => $is_tub,
    'SID'           => MYSID,
    'NAME_DOKTER'   => $rs->fields['nama_dokter'],
    'NOJAMIN'       => $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
    'NTINDAKAN'     => $base->getLang('Tidak Ada Tindakan'),
    'alerttgl'      => $base->getLang('Tidak Diperbolehkan Memilih Tanggal Sebelum Tanggal Registrasi '),
    'tglreg'        => $tglreg,
    'regpid'        => $regpid
    ));
    return $tpl;
  }/*}}}*/

	//==============================private==================
  function _fill_static_pemakaian($base,&$tpl)/*{{{*/
  {
    #$cury = date('Y',time());
	$cury = $this->get_var('thn', date('Y'));
    $sy = $cury-1;
    $ey = $cury+1;

		$tpl->assign(array(
      'NO_REG'  => $base->getLang('No Registrasi'),
      'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
      'NO_RM'  => $base->getLang('No. Rekam Medis'),
      'INFO'  => $base->getLang('Info Ruang Inap'),
      'UNIT'  => $base->getLang('Departemen'),
      'DOKTER'  => $base->getLang('Dokter'),
      'TANGGAL'  => $base->getLang('Tanggal'),
      'JUMLAH'  => $base->getLang('Jumlah'),
      'ALAT'  => $base->getLang('Nama Alat'),
      'CATATAN'  => $base->getLang('Catatan'),
	  
      //'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      //'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      //'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
	  
	  	'DATENOW'  => dateparse::get_combo_option_date($this->get_var('tgl',date('d'))),
      'MONTHNOW'  => dateparse::get_combo_option_month($this->get_var('bln', date('m'))),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
	  
      'TIMENOW'  => date('H:i',time()),
      'TITLE'   => $base->getLang('Pemakaian Peralatan Medis di Ruangan'),
      'KELAS'   => $base->getLang('Kelas'),
      'SAVE'  => $base->getLang('Simpan'),
			'DEL'  => $base->getLang('Hapus'),
			'TUTUP'   => $base->getLang('Tutup'),
			'SID'	=> MYSID,
			'Cetak'	=>	$base->getLang('Cetak'),
			'TIME'	=> date('H:i',time())
    ));
  }/*}}}*/

    function sub_add_pemakaian($base)/*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
        //print_r($_POST);die();
        
        $regpid = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("Parameter regpid null, tambah gagal"); }
        
        $pid    = $this->get_var('pid');
        if(($pid==null)||($pid=="")){ die("Parameter pid null, tambah gagal"); }
        
        $doctor_id = $this->get_var('doctor_id',0);
        if(trim($doctor_id)=='') $doctor_id = 0;
        
        $eqid  = $this->get_var('eqid');
        if(($eqid==null)||($eqid=="")){ die("Parameter eqid null, tambah gagal"); }
       
        //nyari fgid
        $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
        if(!$ifirm_id){
            $fgid = "1";
        }else{
            $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
            WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
        }
        if(($fgid==null)||($fgid=="")){ die("Parameter fgid null, tambah gagal"); }
        
        //nyari is order
        $is_orderable = $this->is_orderable($base,$regpid);
		if($is_orderable!=1){
            die('<script language="javascript">	alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
            window.location.replace(\'?mod=patient_alat&page=treatment&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
            </script>');
		}
        
        $waktu  = @explode(':',$this->get_var('jam'));
        $h = @intval($waktu[0]);
        $m = @intval($waktu[1]);
        if ($h == '') $h = date('H', time());
        if ($m == '') $m = date('i', time());
        $tm = $this->get_var('tgl1') ." $h:$m";
        if ($tm == '') $tm = date('Y-m-d H:i',time());
		
		$arr_tgl_input = explode('-', $this->get_var('tgl1'));
		$arr_jam_input = explode(':', $this->get_var('jam'));
		$waktu_input = mktime($arr_jam_input[0], $arr_jam_input[1], 0, $arr_tgl_input[1], $arr_tgl_input[0], $arr_tgl_input[2]);
		
		$regsql = "SELECT reg_date FROM regpatient WHERE regpid=$regpid";
		$regres = $base->dbQuery($regsql);		
		$tgl_reg_db =  $regres->fields['reg_date'];
		$arr_date_reg = explode(' ', $tgl_reg_db);
		$arr_tgl_reg = explode('-', $arr_date_reg[0]);		
		$arr_jam_reg = explode(':', $arr_date_reg[1]);
		$waktu_reg = mktime($arr_jam_reg[0], $arr_jam_reg[1], 0, $arr_tgl_reg[1], $arr_tgl_reg[2], $arr_tgl_reg[0]);
		
		//echo $waktu_input.'<'.$waktu_reg;die;
		if($waktu_input<$waktu_reg)
		die('<script language="javascript">	alert(\'Proses dibatalkan. WAKTU DAN TANGGAL TINDAKAN ('.$format_waktu_input.') HARUS DI ATAS WAKTU DAN TANGGAL REGISTRASI ('.$format_waktu_reg.').\');window.location.replace(\'?mod=patient_alat&page=equipment&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'#lowest\');</script>');
        
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);

    	$record = array();
        $record['tgl_pakai'] = $tm;
    	$record['regpid']    = $this->get_var('regpid');
    	$record['doctor_id'] = $doctor_id;
    	$record['diagnosa']  = $this->get_var('diagnosa');
    	$record['create_id'] = $_SESSION['userdata']->pid;
    	$record['modify_id'] = $_SESSION['userdata']->pid;
    	$record['is_tub']    = $this->get_var('is_tub');
        
        if($this->get_var('Submit')!='')
	    {
            $ok = true;
            foreach($eqid as $k=>$v)
            {
				$record['eqid'] = $v;   
                $hcid = $this->get_var('hcid'.$v);
                
                //cektarif
                $check_sql = "SELECT tarif_khusus,etid 
								FROM equipment_tarif 
								WHERE hcid=$hcid  AND fgid=$fgid AND eqid=$v AND 
										periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
								ORDER BY periode_start DESC 
								LIMIT 1";
                $check_rs  = $base->dbquery($check_sql);
                $tarifnya  = $check_rs->fields['tarif_khusus'];
                if(($tarifnya==null)||($tarifnya<1)){
                    if($fgid=="1"){
                        die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
                        window.location.replace(\'?mod=patient_alat&page=treatment&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
                        </script>');    
                    }else{
						$check_sql = "SELECT tarif_khusus,etid 
										FROM equipment_tarif 
										WHERE hcid=$hcid  AND fgid= 1 AND eqid=$v AND 
												periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
                        $check_rs  = $base->dbquery($check_sql);
                        $tarifnya  = $check_rs->fields['tarif_khusus'];
                        if(($tarifnya==null)||($tarifnya<1)){
                            die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
                            window.location.replace(\'?mod=patient_alat&page=treatment&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
                            </script>');
                        }
                    }
                }
                         
				$record['numcount'] = $this->get_var("qty_".$v);
                $etid_new = $check_rs->fields['etid'];   
                $record['etid']     = $etid_new;
				
				$sql = "SELECT * FROM patient_alat WHERE regpid='$regpid'";
				$rs = $base->dbquery($sql);                
				$sqli[] = $base->db->getInsertSQL($rs,$record);
            }
            
            $base->kcfg['soft_error'] = false;
    		$base->db->beginTrans();
            $rs = TRUE;
            foreach($sqli as $x => $y){
              $rs = $base->dbquery($y);
              if(!$rs) break;
            }
	
            if($base->db->debug == true)
    		{
    			$base->db->rollBackTrans();
    			die('D.E.B.U.G........');
    		}
		
    		if ($rs == false)
    		{
    			$base->db->rollBackTrans();
    			$this->errmsg = $base->getLang('Kesalahan Insert:') . $base->db->errormsg();
                echo "<script>alert('insert data gagal');</script>";
    		}
    		else
    		{
    			$base->db->commitTrans();
    			$sql = "select count(regpid) from bill_patient where regpid='".$regpid."'";
    			$bill_patient = $base->dbGetOne($sql);
    			if($bill_patient > 0)
    			{
    				echo "<script language='javascript'>window.alert('pembayaran pasien sudah dibuat !\\ntagihan tidak akan dibuat.\\nsilahkan hubungi kasir');</script>";
    			}
    		}
    		$base->kcfg['soft_error'] = false;
        }
        die("<script language='javascript'>window.location.replace('?mod=patient_alat&page=equipment&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
    }/*}}}*/


    function sub_add_pemakaian_old($base)/*{{{*/
  {	
	//die($this->get_var('submit').'');

    #$base->kcfg['soft_error'] = true;
    //$base->db->debug = true;
	
	$pid = $this->get_var('pid');
	$doctor_id = $this->get_var('doctor_id');
	if(trim($doctor_id)=='') $doctor_id = 0; //$_SESSION['userdata']->pid;
	#die($doctor_id);
    $regpid = $this->get_var('regpid');

	$waktu = @explode(':',$this->get_var('jam'));
	$h = @intval($waktu[0]);
	$m = @intval($waktu[1]);
	if ($h == '') $h = date('H', time());
	if ($m == '') $m = date('i', time());

    //$tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'. $this->get_var('tgl') ." $h:$m";
    $tm = $this->get_var('tgl1') ." $h:$m";
    
    //$tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());
    
    $eqid = $this->get_var('eqid');
		
	$record = array();
	//$record['etid'] = $this->get_var('etid');
	$record['tgl_pakai'] = $tm;
	//$record['eqid'] = $this->get_var('eqid');
	$record['regpid'] = $this->get_var('regpid');
	//$record['numcount'] = @intval($this->get_var('numcount'));
	$record['doctor_id'] = $doctor_id;
	$record['diagnosa'] = $this->get_var('diagnosa');
	$record['create_id'] = $_SESSION['userdata']->pid;
	$record['modify_id'] = $_SESSION['userdata']->pid;
	$record['is_tub'] = $this->get_var('is_tub');

    $base->db->BeginTrans();
    
	if($this->get_var('Submit')!='')
	{
	    if (is_array($eqid))
        {
            $ok = true;
            foreach($eqid as $k=>$v)
            {
                if (!$ok) break;
                
				if($this->get_var("etid_".$v)=='')
				{
					echo "<script language='javascript'>window.alert('Belum ada tarif');</script>";
				}
				else
				{
					$record['eqid'] = $v;                
					$record['numcount'] = $this->get_var("qty_".$v);
					$record['etid'] = $this->get_var("etid_".$v);
					
					$sql = "SELECT * FROM patient_alat WHERE regpid='$regpid'";
					$rs = $base->dbquery($sql);                
					$sql = $base->db->getInsertSQL($rs,$record);
					$ok = $base->dbquery($sql);
				}
            }
        }
		
		$base->kcfg['soft_error'] = true;		
		
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('D.E.B.U.G........');
		}
		
		if ($rs == false)
		{
			$base->db->rollBackTrans();
			$this->errmsg = $base->getLang('Kesalahan Insert:') . $base->db->errormsg();
            echo "<script>alert('insert data gagal');</script>";
		}
		else
		{
			$base->db->commitTrans();
			$sql = "select count(regpid) from bill_patient where regpid='".$regpid."'";
			$bill_patient = $base->dbGetOne($sql);
			if($bill_patient > 0)
			{
				echo "<script language='javascript'>window.alert('pembayaran pasien sudah dibuat !\\ntagihan tidak akan dibuat.\\nsilahkan hubungi kasir');</script>";
			}
		}
		$base->kcfg['soft_error'] = false;
	}
    
	die("<script language='javascript'>window.location.replace('?mod=patient_alat&page=equipment&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
    //return $this->sub_list_pemakaian($base);
  }/*}}}*/
  
  function sub_del_pemakaian($base)/*{{{*/
  {
  	//$base->db->debug = true;
  	$is_tub = $this->get_var('vis_tub');
  	$regpid = @intval($this->get_var('regpid'));
	$pid	= @intval($this->get_var('pid'));
  	$del	= $this->get_var('del');
	$tin	= '';
	$not_deleted = 0;
		
	$is_orderable = $this->is_orderable($base,$regpid);	
		
		if($is_orderable!=1)
		{
			die('<script language="javascript">	alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
				 window.location.replace(\'?mod=patient_alat&page=equipment&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
				</script>');
		}		
			
		if(!empty($del))
		{	
			if($is_tub=='t') {
				foreach($del as $k=>$v)
				{
					$sql = "update patient_alat set is_tub='t' where paid='".$del[$k]."'";
					$rs = $base->dbquery($sql);
				}
			} else {
				foreach($del as $k=>$v)
				{
					//BLOCKED by dadan : no need auth
					/*
					$create_id = $base->dbGetOne("SELECT create_id FROM patient_alat WHERE paid='".$del[$k]."'");
					if(($create_id != $_SESSION['userdata']->pid) && ($_SESSION['userdata']->is_admin != 't'))
					{
						$not_deleted++;
						continue;
					}
					*/
					$bill=$base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE regpid='{$regpid}' AND bphid='2' AND bill_id='{$del[$k]}'");
					if($bill=='')
					{
						$sql="delete from patient_alat where paid='".$del[$k]."'";
						$rs = $base->dbquery($sql);
					}else{		
						
						$tin .='- '.$base->dbGetOne("SELECT b.shortname FROM  patient_alat a,equipment b WHERE a.eqid=b.eqid AND a.paid='".$del[$k]."'")."\\n";
					}	
				}				
				if($tin!='')
				{						
					$pesan="Pemkaian alat \\n \\n".$tin." \\nTidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! \\n\\nHarap konfirmasi dengan bagian keuangan dan bagian kasir";
					die("<script language=\"JavaScript\">window.alert(\"".$pesan."\");window.location.replace('?mod=patient_alat&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
				}
			} // end if untuk is_tub
	 	}
		
	die('<script language="javascript">window.location.replace(\'?mod=patient_alat&page=equipment&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');</script>');
  }/*}}}*/

    function _load_hotel_class($base,$eqid,$hcid="")/*{{{*/
    {
        if(($eqid==null)||($eqid=="")){ return "Parameter eqid null, combo error"; }
		
        $sql  = "SELECT a.class_name,a.hcid 
                FROM hotel_class a  
				WHERE a.is_delete is not true
                ORDER BY a.urutan, a.class_name ";
    	$rs2  = $base->dbquery($sql);
    	$kls  = $rs2->getMenu2("hcid".$eqid,$hcid,false,false,0,'class=textbox id="cb_class"');
		
    	return $kls;
    }/*}}}*/
  
  function sub_load_hotel_class($base)/*{{{*/
  {
      $eqid = $this->get_var("eqid");
      $regpid = $this->get_var("regpid");
      $pid = $this->get_var("pid");
        
      $sql = "SELECT 	a.*,
                        (select MAX(regpid) 
                         from regpatient 
                         where pid=a.pid and is_perjanjian ='f' 
                            		and pid<>0) as max_regpid,                            
    					c.name_real,c.name_marga,d.name_formal,                        
                        (SELECT nama 
                         FROM list_dokter e 
                         WHERE e.pid=a.doctor_id) AS nama_dokter,      					
                        (SELECT f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr 
												 FROM 	hotel_class f,hotel_room g,hotel_bed h 
												 WHERE 	f.hcid=g.hcid AND g.hrid=h.hrid 
                            AND h.hbid=a.current_bed_nr) as namabed,
	  					
                        (SELECT f.hcid 
                         FROM hotel_class f,hotel_room g,hotel_bed h 
                         WHERE f.hcid=g.hcid AND g.hrid=h.hrid 
                            AND h.hbid=a.current_bed_nr) as hcid,
			                   		e.fgid
        		FROM 	regpatient a LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id,person c, department d
        		WHERE 	a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
      $rs = $base->dbquery($sql);  
      
      $sqletid = "SELECT c.etid 
				FROM hotel_class a,equipment b, equipment_tarif c 
				WHERE a.hcid=c.hcid 
					AND c.eqid='$eqid' 
					AND c.eqid=b.eqid  
					AND c.tarif_khusus !='0' 
					AND c.hcid=".$rs->fields['hcid']." 
					AND c.fgid = ".$fgid."								
				ORDER BY a.hcid ";
	  $etid = $base->dbGetOne($sqletid);
	
	  $fgid =  ($rs->fields['fgid']=='') ? 1: $rs->fields['fgid'];
        
      $sql = "SELECT a.class_name,c.etid 
              FROM hotel_class a,equipment b, equipment_tarif c 
    		  WHERE a.hcid=c.hcid 
                AND c.eqid='$eqid' 
                AND c.eqid=b.eqid  
                AND c.tarif_khusus !='0' 
				AND c.fgid = ".$fgid."
              ORDER BY a.urutan, a.class_name ";
    	$rs2 = $base->dbquery($sql);
        
    	if (!$rs2->EOF)
      	{
    		if($rs->fields['is_inpatient']=='t')
    		{
    			$rs->fields['hcid'] = @intval($rs->fields['hcid']);
    		}
			else
				$rs->fields['hcid'] = 0;
			
				$sqletid = "SELECT c.etid 
							FROM hotel_class a,equipment b, equipment_tarif c 
							WHERE a.hcid=c.hcid 
								AND c.eqid='$eqid' 
								AND c.eqid=b.eqid  
								AND c.tarif_khusus !='0' 
								AND c.hcid=".$rs->fields['hcid']." 
								AND c.fgid = ".$fgid."								
							ORDER BY a.hcid ";
    			$etid = $base->dbGetOne($sqletid);
			
    		$kls = $rs2->getMenu2("etid_".$eqid,$etid,false,false,0,'class=textbox');
    	
    	}
        else
        {
			$kls = "<font color='red'>Belum Ada Tarif (Cek Master Data)</font>";
    		/*$kls  = "<select name=\"etid_".$eqid."\" class=textbox>";
    		$kls .= "<option selected value=''>Outpatient</option>";
    		$kls .= "</select>"; */
    	}         
        		    
        die($kls);
  }/*}}}*/

  	function sub_searchEquipment ($base) /*{{{*/
    {
		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $q = $this->get_var('q');

        $sql = "SELECT longname, eqid
        		FROM equipment
        		WHERE eqid NOT IN (474,473) AND is_medical IS TRUE AND LOWER(longname || shortname) LIKE LOWER('%$q%')
        		ORDER BY shortname";
        $rs  = $base->dbQuery($sql);

        while (!$rs->EOF) {
            echo ($rs->fields['longname'].'|'.$rs->fields['eqid']."\n");

            $rs->moveNext();
        }

        die();
    } /*}}}*/

    function sub_getClassEquipment ($base) /*{{{*/
    {
		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $eqid = @intval($this->get_var('eqid'));
        $hcid = @intval($this->get_var('hcid'));

        $sql = "SELECT a.class_name, a.hcid
                FROM hotel_class a
				WHERE a.is_delete IS FALSE
                ORDER BY a.urutan, a.class_name";
    	$rs2 = $base->dbquery($sql);
    	$combo = $rs2->getMenu2("hcid2".$eqid, $hcid, false, false, 0, 'class=textbox id="hcid2['.$eqid.']" onchange="changeClass(\''.$eqid.'\', this.value);"');

    	die($combo);
    } /*}}}*/
}
?>
