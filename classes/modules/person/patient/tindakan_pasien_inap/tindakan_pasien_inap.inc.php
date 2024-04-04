<?php
/**
  * @author Luki RUstianto
  * last: Fri Dec 26 14:56:28 WIT 2003
*/
loadclass('dateparse');
class tindakan_pasien_inap extends Patient
{
  var $modname = 'Tindakan Pasien Inap';
  var $errmsg = '';
	
  function tindakan_pasien_inap(&$base,$submenu="")/*{{{*/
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
  
  function sub_do_nothing(){
    
    return;
  }
  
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
    //$base->db->debug = true;
    $d      = new dateparse;
    $regpid = @intval($this->get_var('regpid'));
    $tpl    = $base->_get_tpl('patient_inap_tindakan_dokter2.html');
	$tpl->defineDynamicBlock('row');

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
	$var_temp=$this->get_var('var_temp',0);
	
	if($var_temp==0)
		$tpl->assign('none_none','');
	else
		$tpl->assign('none_none','none');

	$diagnosa_s = $this->get_var('diagnosa_s');
	$diagnosa_o = $this->get_var('diagnosa_o');
	$diagnosa_a = $this->get_var('diagnosa_a');
	$diagnosa_p = $this->get_var('diagnosa_p');
	$weight     = $this->get_var('weight');
	$height_2   = $this->get_var('height_2');
	$bmi        = $this->get_var('bmi');
	$bp         = $this->get_var('bp');
	$pr         = $this->get_var('pr');
	$c_vr       = $this->get_var('c_vr',0);
	$textarea_2 = $this->get_var('textarea_2');
	$regpid     = (int) $this->get_var('regpid');
    $pid        = (int) $this->get_var('pid');
	
	$tpl->assign(array(
	'diagnosa_s' => $diagnosa_s,
	'diagnosa_o' => $diagnosa_o,
	'diagnosa_a' => $diagnosa_a,
	'diagnosa_p' => $diagnosa_p,
	'textarea_2' => $textarea_2,
	'bmi'        => $bmi,
	'bp'         => $bp,
	'pr'         => $pr,
	'c_vr'       => $c_vr,
	'regpid'     => $regpid,
	'pid'        => $pid,
	'weight'     => $weight,
	'height_2'   => $height_2,
    ));
	if($c_vr==0)
		$tpl->assign('VAR_G',"window.close();");
	else
		$tpl->assign('VAR_G',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");

    //display errmsg
    if ($this->errmsg != '')
    {
        $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
        $tpl->assign('ERRMSG',"");
    }
	$pid	= @intval($this->get_var('pid'));

	// disable page input
	if($base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid=$regpid") == 't')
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
       
    //data dari registrasi    
    $sql  = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
				(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
				(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
				(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id ) AS nama_dokter 
				,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
				,(SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
                , c.fgid, a.req_hcid, a.current_bed_nr, a.is_inpatient, a.ifirm_id 
			FROM regpatient a LEFT JOIN insurance_firm c ON (a.ifirm_id = c.ifirm_id) ,person b  
			WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
	$rs   = $base->dbquery($sql);
    if ($rs->EOF)
    {
        $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
        return;
    }
    $ifirm_id = $rs->fields['ifirm_id'];
    if($ifirm_id==NULL)if($fgid=="") $fgid = 1;
	$is_inp = $rs->fields['is_inpatient'];
	$doc_id = $this->get_var('doc_id',$rs->fields['doctor_id']);
    $vnama  = (@intval($pid)==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
    
    $curr_hcid = $this->get_patient_default_hcid($base,$regpid);	
    echo $curr_hcid;
    //waktu skarang
    $tglnow	= $this->get_var('tgl',date('d-m-Y'));		
    
    //nentuin kelas
	$sql22  = "SELECT a.class_name,a.hcid 
			  FROM hotel_class a WHERE a.is_delete is not true AND a.hcid!='0'
			  ORDER BY a.urutan, a.class_name ";
	$rs22   = $base->dbquery($sql22);
	$vclass = $rs22->getMenu2("hcid",$curr_hcid,false,false,0,'class=textbox id="cb_class"');
	
    //nentuin combo tindakan
	$sqt = "SELECT tdkname,ptiid FROM poly_tdk_list a,poly_tdk_sub b
			where a.ptsid=b.ptsid and b.did=23 
            --and ptiid NOT IN (SELECT ptiid FROM patient_tindakan_list WHERE regpid=$regpid)
			ORDER BY LOWER(tdkname)";
    $rst = $base->dbquery($sqt);
    $tdk = $rst->getMenu2('ptiid',$ptiid,true,false,0,' id="pttid" class="textbox"');

    //nentuin combo departemen
    $sqd  = "SELECT name_short,did FROM department where is_inactive='f' AND is_del='f' AND did = 23
		    ORDER BY name_formal DESC";
    $rsd  = $base->dbquery($sqd);
    $dept = $rsd->getMenu2('did',$did,false,0,0,"class=\"textbox\"");     
    
    //nentuin combo doktor
    $dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");
    $list_doc = $dok->getMenu2('doc_id',$doc_id,true,false,0,'class=textbox id="doctor_id" ');	
                   
    //dec variabel tambah
    $tpl->assign(array(
    'IFIRM'   => $ifirm_id,
    'tglnow'  => $tglnow,
    'VDEPT'	  => $dept,
    'VCLASS'  => $vclass,
    'VTINDAK' => $tdk,
    'PIL_DOK' => $list_doc,

    'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
    'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
    'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
    ));	

	$tpl->assign(array(
    'Apakah_Anda_Yakin'	=> $base->getLang('apakah anda yakin'),
    'OBAT'				=> $obat,
    'VDISP_HEADER'		=> ($rs->fields['is_inpatient']=='t')?'none':'',
    'NOREG' 			=> $this->get_admit_id($rs->fields['regpid']),
    'VNOREG' 			=> $this->get_medical_record_id($rs->fields['pid']),
    'NAME_UNIT' 		=> ($rs->fields['name_formal'] =='Hotel Service')? $base->getLang('Rawat Inap'): $rs->fields['name_formal'],
    'NAME_REAL' 		=> $vnama,
    'NAME_FAMILY' 		=> (@intval($pid)==0) ? '' : $rs->fields['name_marga'],
    'RUANG' 			=> $rs->fields['namabed'],
    'DOCTOR_ID' 		=> $rs->fields['doctor_id'],
    'IS_SUB'			=> ($from == '')?'<input name="is_subspecialist" type="checkbox" id="is_subspecialist" value="t">':'',
    'TUB'      			=> $vtub,
    'REGPID'			=> $regpid,
    'PID'				=> $this->get_var('pid'),
    'SID' 				=> MYSID,
    'NAME_DOKTER' 		=> $rs->fields['nama_dokter'],
    'STATUS'            => "Status"
    ));
    
    $sql_new = 
    "SELECT a.ptid, a.ptiid, a.pttid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
		   , c.cost_dr, d.class_name, a.diagnosa, a.is_tub, is_subspecialist
           ,x.bill_id, x.is_confirmed, a.doctor_id_k
           ,(SELECT name_real from person where pid = a.doctor_id_k) as nama_dokter
	FROM patient_tindakan_list a                    
		 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
		 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
		 JOIN hotel_class d ON d.hcid=c.hcid
         LEFT JOIN bill_patient_row x
            ON (x.bill_id=a.ptid AND x.bphid=3) 
	WHERE a.regpid=$regpid";
    //echo "<pre>".$sql_new."</pre>";
    $rs = $base->dbquery($sql_new);
    $this->_fill_static_tindakan($base,$tpl);
	
	//list tindakan
	$p = new TeraNavbar($base);
	$rs = $base->dbquery($sql_new);
	$tpl->assign('PREVNEXT',$l);

	if ($rs->EOF)
	{
		$tpl->assign(array('row'=>'<tr><td colspan=12>'.$base->getLang('Data Tidak Ditemukan').'</td></tr>','HAPUS'=>''));
	}else{
	   $tpl->assign(array('HAPUS'=>"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",));
	}
    
	while (!$rs->EOF)
	{		
		$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"Standar";						
		$sqn = "select c.name_formal
		from poly_tdk_list a, poly_tdk_sub b, department c
		where a.ptsid=b.ptsid and b.did=c.did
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
		if($rs->fields['is_malam']!='t') {
			$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
		} else {
			$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
		}
		if($rs->fields['is_tub']=='f') {				
			$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
			$jdk = 0;
		} else {							
			$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
			$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
		}		
		
		if (preg_match("/usg/i", $rs->fields['tdkname']))
			$tindakan_pasien = '<a href="?mod=tindakan_pasien_inap&cmd=medical_usg_notes&ptid='.$rs->fields['ptid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" onClick="NewWindow(this.href, \'usg_notes\', 900, 800, \'yes\');return false;">' . $rs->fields['tdkname'] . '</a>';
		else
			$tindakan_pasien = $rs->fields['tdkname'];
		                        
        if ($rs->fields["bill_id"])
        {
            $confm = "Confirmed";
        }
        else
        {
            $location = "?mod=tindakan_pasien_inap&cmd=medical_treatment_confirm";
            $location .= "&doc_id=".$rs->fields['doctor_id_k'];
            $location .= "&desc=".$rs->fields['tdkname'];
            $location .= "&regpid=".$regpid;
            $location .= "&pttid=".$rs->fields['pttid'];
            $location .= "&ptid=".$rs->fields['ptid'];
            $location .= "&tarif=".$rs->fields['tarif'];
            $location .= "&pid=".$this->get_var('pid');
            $location .= "&jmid=". $this->get_var('jmid');
            $location .= "&ptiid=".$rs->fields('ptiid');
            $location .= "&is_subspecialist=".$rs->fields('is_subspecialist');
            $location .= "&is_tub=".$rs->fields('is_tub');
            $location .= "&is_mcu=".$rs->fields('is_mcu');
            $location .= "&is_tambahan_kasir=".$rs->fields('is_tambahan_kasir');
            
            $confm = "<input type=\"button\" value=\"Confirmed\" id=\"confirmed\" />";
            $confm .= "<input type=\"hidden\" value=\"{$location}\" id=\"location\" />";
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
        'CONFM'     => $confm,
        'ISCONFM'   => $is_confirm,
        'TARIF'     => $rs->fields['tarif'],
        'REGPID'  	=> $regpid,
        'VDOKTER'	=> $rs->fields['nama_dokter'],	
        'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
        'ACT'		=> $tindakan_pasien,
        'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
        'VKELAS'	=> $rs->fields['class_name'],//$nama_kelas,
        'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
        'VDEL'		=> $rs->fields['ptid'],
        'TUB'       => ($rs->fields['is_tub']=='f')?'<font color=red><b>&nbsp;[ FOC ]</b></font>':'',        
        'VT'		=> $this->format_money($base,$rs->fields['tarif']),//$this->format_money($base,$rs->fields['tarif']),
        'JDK'		=> $this->format_money($base,$rs->fields['cost_dr']),//$this->format_money($base,$jdk),
        'JRS'		=> $this->format_money($base,$rs->fields['sales_rs']),//$this->format_money($base,$jrs),
        'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$this->_get_doctor_name($base, $rs->fields['dokter_id_k']),
        'SID'		=> MYSID
        ));			
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $confm ="";
	}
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
	'USER'			=> $base->getLang('User By'),
	'SID'			=> MYSID,
	'NO'			=> $base->getLang('No'),
	'JUDUL'			=> $base->getLang('Tindakan'),
	
	'NURSE'			=> $base->getLang('Perawat'),
    ));
  }/*}}}*/

  function sub_add_tindakan($base)/*{{{*/         // ini hanya untuk rehab medik
  {			
    //$base->db->debug = true;
    $regpid = $this->get_var('regpid');
    if(($regpid==null)||($regpid=="")){ die("Parameter regpid null, tambah gagal"); }
    
    $pid    = $this->get_var('pid');
    if(($pid==null)||($pid=="")){ die("Parameter pid null, tambah gagal"); }
    
    $doctor_id = $this->get_var('doc_id',0);
    if(trim($doctor_id)=='') $doctor_id = 0;
    
    $ptiid  = $this->get_var('ptiid');
    if(($ptiid==null)||($ptiid=="")){ die("Parameter ptiid null, tambah gagal"); }
    
    //nyari fgid
    $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
    if(!$ifirm_id){
        $fgid = "1";
    }else{
        $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
        WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
    }
    if(($fgid==null)||($fgid=="")){ die("Parameter fgid null, tambah gagal"); }
    
    //nyari ttid
    $ttid = $base->dbGetone("select ttid from person where pid = $doctor_id");
    if($ttid=='' || $doctor_id ==0) $ttid=1;
    
    //nyari is order
    $is_orderable = $this->is_orderable($base,$regpid);
	if($is_orderable!=1){
        die('<script language="javascript">
        alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');
        window.location.replace(\'?mod=tindakan_pasien_inap&cmd=del_tindakan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
        </script>');
	}
    
    //nyari tm
    $tm  = $this->get_var('tgl').' '.$this->get_var('waktu');
    $sql = "SELECT * FROM patient_tindakan_list WHERE 1=2";
    $rs  = $base->dbquery($sql);
    $tm  = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());
    
    //var tambahan
	$diagnosa_s = $this->get_var('diagnosa_s');
	$diagnosa_o = $this->get_var('diagnosa_o');
	$diagnosa_a = $this->get_var('diagnosa_a');
	$diagnosa_p = $this->get_var('diagnosa_p');
	$weight     = $this->get_var('weight');
	$height_2   = $this->get_var('height_2');
	$bmi        = $this->get_var('bmi');
	$bp         = $this->get_var('bp');
	$pr         = $this->get_var('pr');
	$c_vr       = $this->get_var('c_vr',0);
	$textarea_2 = $this->get_var('textarea_2');
    $temp_soap  = $this->get_var('temp_soap',0);
    
    $rec = array();
	$rec['regpid'] 		= $regpid;
	$rec['pid']			= $pid;
	$rec['create_id'] 	= $_SESSION['userdata']->pid;
	$rec['modify_id'] 	= $_SESSION['userdata']->pid;
	$rec['is_subspecialist'] = $this->get_var('is_subspecialist','f');
	$rec['doctor_id_k']	 = $doctor_id;
    $rec['tgl_tindakan'] = $tm;
    $rec['diagnosa'] = $this->get_var('diagnosa');
    $rec['ptiid']    = $ptiid;
    $hcid = $this->get_var('hcid');
    $tdkname = $base->dbgetone('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$ptiid);
    			
    $check_sql = "SELECT pttid,tarif_tdk FROM poly_tdk_tarif 
    WHERE hcid=$hcid  AND fgid=$fgid AND ttid=$ttid AND ptiid = $ptiid";
    $check_rs  = $base->dbquery($check_sql);
    $tarifnya  = $check_rs->fields['tarif_tdk'];
    
    if(($tarifnya==null)||($tarifnya<1)){
        if($fgid=="1"){
            die('<script language="javascript">
            alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');
            window.location.replace(\'?mod=tindakan_pasien_inap&cmd=del_tindakan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
            </script>');
        }else{
            $check_sql = "SELECT pttid,tarif_tdk FROM poly_tdk_tarif 
            WHERE hcid=$hcid  AND fgid=1 AND ttid=$ttid AND ptiid = $ptiid";
            $check_rs  = $base->dbquery($check_sql);
            $tarifnya  = $check_rs->fields['tarif_tdk'];
            if(($tarifnya==null)||($tarifnya<1)){
                die('<script language="javascript">
                alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');
                window.location.replace(\'?mod=tindakan_pasien_inap&cmd=del_tindakan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
                </script>');
            }
        }
    } 
    $pttid_new = $check_rs->fields['pttid'];   
    $rec['pttid'] = $pttid_new;			
    $rec['ptid']  = $base->dbGetOne("select nextval('patient_tindakan_ptid_seq')");
	$sqli[] = $base->db->getInsertSQL($rs,$rec);				

	# CEK JIKA TINDAKAN REHAB MEDIK
	$dari_rehab_medik = $base->dbGetOne("SELECT 1
								FROM poly_tdk_list a, poly_tdk_sub b 
								WHERE a.ptsid = b.ptsid AND b.did = 23 AND a.ptiid = $ptiid");
	if($dari_rehab_medik == 1) {
			//insert into note_patient
			$data['pid'] = $pid;
			$data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
			$data['src'] = 'Tindakan';
			
			$tdkname = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = $ptiid");
			$data['description'] = 'Tindakan ' . $tdkname;
			$data['regpid'] = $regpid;
			$data['ptid'] = $rec['ptid'];
			#$data['is_closed'] = 't';
			$sql = 'SELECT * FROM note_patient WHERE 1=2';
			$rs  = $base->dbQuery($sql);
			$sqli[] = $base->db->getInsertSql($rs, $data);			
	}
                
    $base->kcfg['soft_error'] = false;
	$base->db->beginTrans();
    
    $rs = TRUE;
    foreach($sqli as $x => $y){
      $rs = $base->dbquery($y);
      if(!$rs) break;
    }
    
    if($base->db->debug == true){
		$base->db->rollBackTrans();
		die('DEBUG');
	}
			
	if ($rs == false){
		$this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
		$base->db->rollBackTrans();
	}else{
		$base->db->commitTrans();				
	}
    die('<script language="javascript">
    alert(\'Data berhasil disimpan\');
    window.location.replace(\'?mod=tindakan_pasien_inap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
    </script>');
  }/*}}}*/
  
  function sub_add_tindakan_old($base)/*{{{*/         // ini hanya untuk rehab medik
  {	
	//$base->db->debug=true;
    print_r($this->P);
    exit();
	$doctor_id = $this->get_var('doctor_id');
    $regpid = $this->get_var('regpid');
	$pid=$this->get_var('pid');
    $tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');
    $doc_id=$this->get_var('doc_id');
	$ptiid=$this->get_var('ptiid');
	$pttid=$this->get_var('pttid'); // ROMBAK KODING => SEBENARNYA ID CLASS (25 Agustus 2007)
    $sql = "SELECT * FROM patient_tindakan_list WHERE 1=2";
    $rs = $base->dbquery($sql);
    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());
    
	if($this->get_var('doc_id')=='') 
        die("<script>alert('BELUM ADA DOKTER'); javascript:history.back();</script>");	
	
    	$pttid = ($this->get_var('pttid') !='-1')? $this->get_var('pttid'): '';

		$record = array();
		$record['tgl_tindakan'] = $tm;
		$record['ptiid'] = $this->get_var('ptiid');
		$record['regpid'] = $this->get_var('regpid');
		//$record['doctor_id'] = ($this->get_var('doc_id') == '')?-1:$this->get_var('doc_id');
		$record['doctor_id_k'] = $this->get_var('doc_id');
		$record['diagnosa'] = $this->get_var('diagnosa');
		$record['is_subspecialist']=$this->get_var('is_subspecialist','f');
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['is_tub'] = $this->get_var('is_tub','n');
		$record['paket_id'] = $this->get_var('paket_id');

	    if($this->get_var('Submit') !='')
		{			
			//echo $pttid;
			$record['pttid'] = $pttid;
						
			// ============== END CEK UNTUK POLY TDK LIST ================== //
							
			$sql = $base->db->getInsertSQL($rs,$record);
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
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
			die('<script language="javascript">window.location.replace(\'?mod=hemodialisa_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
  		}
  
  }/*}}}*/
  
  
  function sub_del_tindakan($base)/*{{{*/
  {
    //$base->db->debug = true; # DEBUG
		
    $regpid  = @intval($this->get_var('regpid'));
    $pid	 = @intval($this->get_var('pid'));
    $del	 = $this->get_var('del');
    $tin	 = '';
    $now_pid = $_SESSION['userdata']->pid;
    $is_tub  = $this->get_var('vis_tub');
  
    $diagnosa_s = $this->get_var('diagnosa_s');
    $diagnosa_o = $this->get_var('diagnosa_o');
    $diagnosa_a = $this->get_var('diagnosa_a');
    $diagnosa_p = $this->get_var('diagnosa_p');
    $weight     = $this->get_var('weight');
    $height_2   = $this->get_var('height_2');
    $bmi        = $this->get_var('bmi');
    $bp         = $this->get_var('bp');
    $pr         = $this->get_var('pr');
    $textarea_2 = $this->get_var('textarea_2');
    $regpid     = (int) $this->get_var('regpid');
    $pid        = (int) $this->get_var('pid');
	
	$is_orderable = $this->is_orderable($base,$regpid);
	if($is_orderable!=1)
	{
        die('<script language="javascript">alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
        window.location.replace(\'?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&pid='.$pid.'&regpid='.$regpid.'&hide=1&'.MYSID.'#lowest\');
        </script>');
	}		

		$rs = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
    if(!empty($del))
    {
        if(empty($is_tub)){
			foreach($del as $k=>$v)
			{
    			$bill=$base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE regpid='{$regpid}' AND bphid='3' AND bill_id='{$del[$k]}'");			
    			if($bill=='')
    			{				
                    $create_id = $base->dbGetOne("SELECT create_id FROM patient_tindakan WHERE ptid=".$del[$k]);
					
                   /* if($this->get_var('dari')=='treatment'){
						# CEK JIKA TINDAKAN REHAB MEDIK
						$dari_rehab_medik = $base->dbGetOne("SELECT 1
													FROM poly_tdk_list a, poly_tdk_sub b 
													WHERE a.ptsid = b.ptsid AND b.did = 23 AND a.ptiid = (SELECT x.ptiid FROM patient_tindakan x WHERE x.ptid = ".$del[$k].")");
						if($dari_rehab_medik == 1) {
							$sql = "delete from note_patient where regpid = $regpid AND ptid='".$del[$k]."'";
							$rs = $base->dbquery($sql);
						}
										
                        $sql = "delete from patient_tindakan where ptid='".$del[$k]."'";
                    }else{
						# CEK JIKA TINDAKAN REHAB MEDIK
						$dari_rehab_medik = $base->dbGetOne("SELECT 1
													FROM poly_tdk_list a, poly_tdk_sub b 
													WHERE a.ptsid = b.ptsid AND b.did = 23 AND a.ptiid = (SELECT x.ptiid FROM patient_tindakan_list x WHERE x.ptid = ".$del[$k].")");
						if($dari_rehab_medik == 1) {
							$sql = "delete from note_patient where regpid = $regpid AND ptid='".$del[$k]."'";
							$rs = $base->dbquery($sql);
						}
												
                        $sql = "delete from patient_tindakan_list where ptid='".$del[$k]."'";      
                    }*/
					
                    $sql = "delete from patient_tindakan where ptid='".$del[$k]."'";   
						
                    if($rs) $rs  = $base->dbquery($sql);										
										
                    $sql="delete from bill_patient_row where bill_id=".$del[$k]." and bphid=3";
                    if($rs) $rs = $base->dbquery($sql);
				}
				else
				{
				    $tin .='- '.$base->dbGetOne("SELECT b.tdkname FROM patient_tindakan a,poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.ptid='".$del[$k]."'")."\\n";
				}

			}
		}else{ // perlakuan untuk tindakan yang pakai tub
			foreach($del as $k=>$v)
			{
                $sqc    = "select is_tub from patient_tindakan where ptid=".$del[$k];
                $rc     = $base->dbGetOne($sqc);
                $is_tub = ($rc=='t')?'f':'t';
                $sql    = "update patient_tindakan set is_tub = '".$is_tub."' where ptid=".$del[$k];
                $rs     = $base->dbQuery($sql);
			}
		}
				
		if (($rs == false) || $base->db->debug){
			$this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
			$base->db->rollBackTrans();
			die('DEBUG');
		}else{
			$base->db->commitTrans();				
		}
		$base->kcfg['soft_error'] = false;
        
		if($tin!='')
		{
			$pesan="Tindakan \\n \\n".$tin." \\nTidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! \\n\\nHarap konfirmasi dengan bagian keuangan dan bagian kasir";
			die("<script language=\"JavaScript\">window.alert(\"".$pesan."\");window.location.replace('?mod=tindakan_pasien_inap&weight=".$weight."&height_2=".$height_2."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&penrek=".$penrek."&".MYSID."');</script>");
		}
    }
    $medical_soap = $this->get_var('medical_soap');
    if($medical_soap == 't') 
        die('<script language="javascript">
        window.location.replace(\'?mod=tindakan_pasien_inap&cmd=medical_treatment&pid='.$this->get_var('pid').'&regpid='.$this->get_var('regpid').'&'.MYSID.'\');
        </script>');
	$from = $this->get_var('from');
	if($from == '') return $this->sub_list_tindakan($base);
	else die('<script language="javascript">window.location.replace(\'?mod=hemodialisa_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
  }/*}}}*/
  
  // -------- Start : Medical Treatment Lewat Patient Note ----------- //
  function sub_medical_treatment($base)/*{{{*/
  {
	$d = new dateparse;
	$regpid = $this->get_var('regpid');
	$regsql = "SELECT is_phone_call FROM regpatient WHERE regpid=$regpid";
	$regres = $base->dbQuery($regsql);
	$is_phone_call  = $regres->fields['is_phone_call'];
	
	$pid = $this->get_var('pid');
	//$base->db->debug = true;
	
	$is_print = $this->get_var('print');
  	if($is_print == ''){
  		$tpl = $base->_get_tpl('medical_treatment_patient.html');
  	}
  	else{
  		$tpl = $base->_get_tpl('medical_treatment_patient_print.html');
  	}

	$tpl->defineDynamicBlock('row');
	//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
	if($regpid==0 || $regpid=='')
	{
		die("<h3><center><br><br><font color=red><b>".$this->error_message($base,4)."<BR></b></font><br><br></center></h3>");
	}	
    $is_orderable = $this->is_orderable($base,$regpid);
				        
    $tpl->assign(array(
	'Apakah_Anda_Yakin'	=> $base->getLang('apakah anda yakin'),
	'REGPID' => $regpid,
	'PID' => $pid,
	'DISPACT' => ($is_orderable) ? '' : 'style="display:none"',
	));
        
	//cv 101114 cek FRC bukan?
    	$cek_frc = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE current_dept_nr = (SELECT x.data FROM configs_rs x WHERE x.confname='did_frc' )::integer AND regpid='".$regpid."' "); 
     
	
	$sql = "SELECT A.ptid, A.tgl_tindakan, A.diagnosa, B.ptiid, B.tdkname, A.jumlah, A.is_tub, C.cost_dr, C.sales_rs, B.is_konsul, 
				   BBB.ptsid, z.is_confirmed, z.bpid, pc.name_real as create_person, E.class_name, A.is_subspecialist,
				  (CASE WHEN a.doctor_id_k = 0 THEN ''
					    ELSE pk.name_real END) AS nursing,
				  (CASE WHEN A.is_tub='f' AND C.cost_dr IS NOT NULL THEN (C.tarif_tdk - C.cost_dr)
					    ELSE C.tarif_tdk END) AS tarif,
				  (CASE WHEN a.doctor_id = 0 THEN ''
					    ELSE D.name_real END) AS nama_dokter
					,BB.subname
			FROM patient_tindakan A
				INNER JOIN poly_tdk_list B ON A.ptiid=B.ptiid
				INNER JOIN poly_tdk_list_sub BBB ON B.ptiid=BBB.ptiid
				JOIN poly_tdk_sub BB ON BB.ptsid = BBB.ptsid AND A.did = BB.did
				LEFT JOIN poly_tdk_tarif C ON A.pttid=C.pttid
				INNER JOIN person D ON A.doctor_id=D.pid
				LEFT JOIN hotel_class E ON C.hcid=E.hcid
				LEFT JOIN bill_patient_row z ON (a.ptid=z.bill_id AND a.regpid=z.regpid) 
				LEFT JOIN person pk ON A.doctor_id_k = pk.pid
				LEFT JOIN person pc ON A.create_id = pc.pid
			WHERE COALESCE(A.status,'0')<>'1' AND (A.regpid={$regpid})
			ORDER BY A.tgl_tindakan";
    //echo '<pre>'.$sql.'</pre>';
	$p = new TeraNavbar($base);
	$rs = $base->dbquery($sql);		
	$tpl->assign('PREVNEXT',$l);

	if ($rs->EOF)
	{
		$tpl->assign(array(
		'row'   => '<tr><td colspan=10>'.$base->getLang('Data Kosong').'</td></tr>',
		'HAPUS' => '',
		));		
	}
	else
	{
		$tpl->assign(array(
		'HAPUS'	=> "<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",			
		));
	}
	$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
	while (!$rs->EOF)
	{
		if($rs->fields['is_tub']=='f') 
			$foc = '<font color="red"><b>[FOC]</b></font>';
		else $foc = '';
		
		//jika tindakan consul dan pasien oncall
		if(($rs->fields['is_konsul']=='t')&&($is_phone_call=='t'))
			$foc .= '<font color="red"><b>[ONCALL]</b></font>';
		else $foc .= '';
		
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
		
		//B:cv 101114, print slip dokter
        	$slip_dr_frc = "<input type=\"button\" onclick=\"NewWindow('?mod=patient_noheader&cmd=slip_dokter_frc&pid=".$pid."&regpid=".$regpid."&ptid=".$rs->fields['ptid']."&".MYSID."', 'myname', 360, 512, false);\" value=\"Slip Dokter\" name=\"cetak\">";
        	//E:cv

		$tpl->assignDynamic('row',array(
		'PTID'           => $rs->fields['ptid'],
		'VNO'  		=> $no++,
		'VTGL'		=> $d->dbtstamp2stringlong($rs->fields['tgl_tindakan']),
		'VQTY'		=> $rs->fields['jumlah'],
		
		'VBG'=>($rs->fields['is_subspecialist']=='f')?'#DEE0E0':'#EFEEFD',			
		'REGPID'  	=> $regpid,
		'ISCONFM' 	=> $is_confirm,
		'VDOKTER'	=> $rs->fields['nama_dokter'],	
		'VNURSE'	=> $rs->fields['nursing'],
		'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
		'ACT'		=> $rs->fields['tdkname'],
		'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'] . $foc,
		'VKELAS'	=> $rs->fields['class_name'],//$nama_kelas,
		'VUSER'		=> $rs->fields['create_person'],
		'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
		'VDEL'		=> $rs->fields['ptid'],
		'DISABLEDEL'=> ($rs->fields['bpid']!='') ? 'disabled="disabled"' : '',
		'VT'		=> $this->format_money($base,$rs->fields['tarif']),//$this->format_money($base,$rs->fields['tarif']),										
		'SID'		=> MYSID,
		'Apakah_Anda_Yakin' => $base->getLang('Apakah anda yakin?'),
		'SLIP_FRC'  => ($cek_frc)? $slip_dr_frc : '',//add cv 101114
       	 	'VSUBTDK'   => ($cek_frc)? '['.$rs->fields['subname'].']' : '',//add cv 101114
		));
				
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
	}
	$this->_fill_static_tindakan($base,$tpl);
	//RIO [Wed Jan 13 13:49:18 WIT 2010] : Kondisi jika pasien sudah discharge, form entry tidak di tampilkan 
	if($this->is_orderable($base,$regpid)==false){
		$tpl->assign('TAMBAHAN','<h2><center><br><br><font color=red><b>'.$this->error_message($base,5).'</b></font><br><br></center></h2>');
	}else{
		$tpl->assign('TAMBAHAN', $this->sub_medical_treatment_add($base),'template');
	}
	$this->tpl = $tpl;
  }/*}}}*/
  
  // print tindakan pasien di modul pasien ===========
  function sub_print_copy_tdk($base) /*{{{*/
    {
		//$base->db->debug =true;
		$tpl = $base->_get_tpl('print_copy_tdk_order.html');
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid');
	/*	
		$sql_param ="SELECT d.name_real as nama_pasien,
						age(d.date_birth)AS umur ,
						c.pid,d.addr_str1 as alamat, c.no_reg,
						get_name(c.doctor_id) as nama_dok,
						g.name_short AS Poly,
						d.sex, b.tdkname
					FROM patient_tindakan a
						LEFT JOIN poly_tdk_list b ON (b.ptiid=a.ptiid)
						LEFT JOIN poly_tdk_sub f ON (b.ptsid=f.ptsid)
						LEFT JOIN regpatient c ON (a.regpid=c.regpid)
						LEFT JOIN person d ON (c.pid=d.pid)
						INNER JOIN department g ON(g.did=c.current_dept_nr)
					WHERE a.kode_supp NOTNULL
						AND c.regpid = $regpid";
	*/
$sql_param2 = "SELECT A.ptid, A.tgl_tindakan, A.diagnosa, B.ptiid, B.tdkname, A.jumlah, A.is_tub, C.cost_dr, C.sales_rs, B.is_konsul, 
				    z.is_confirmed, z.bpid, pc.name_real as create_person, E.class_name, A.is_subspecialist,
				  (CASE WHEN a.doctor_id_k = 0 THEN ''
					    ELSE pk.name_real END) AS nursing,
				  (CASE WHEN A.is_tub='f' AND C.cost_dr IS NOT NULL THEN (C.tarif_tdk - C.cost_dr)
					    ELSE C.tarif_tdk END) AS tarif,
				  (CASE WHEN a.doctor_id = 0 THEN ''
					    ELSE D.name_real END) AS nama_dokter
					,BB.subname
			FROM patient_tindakan A
				INNER JOIN poly_tdk_list B ON A.ptiid=B.ptiid
				LEFT JOIN poly_tdk_sub BB ON BB.ptsid = B.ptsid
				LEFT JOIN poly_tdk_tarif C ON A.pttid=C.pttid
				INNER JOIN person D ON A.doctor_id=D.pid
				LEFT JOIN hotel_class E ON C.hcid=E.hcid
				LEFT JOIN bill_patient_row z ON (a.ptid=z.bill_id AND a.regpid=z.regpid) 
				LEFT JOIN person pk ON A.doctor_id_k = pk.pid
				LEFT JOIN person pc ON A.create_id = pc.pid
			WHERE COALESCE(A.status,'0')<>'1' AND (A.regpid={$regpid}) AND (A.ptid ='".$this->get_var('ptid')."')
			ORDER BY A.tgl_tindakan";

$sql_param ="SELECT A.ptid, (SELECT pid FROM person WHERE pid IN (SELECT pid FROM regpatient WHERE regpid = A.regpid)) AS pid , (SELECT no_reg FROM regpatient WHERE regpid = A.regpid) AS no_reg , A.tgl_tindakan, A.diagnosa, B.ptiid, B.tdkname, A.jumlah, A.is_tub, C.cost_dr, C.sales_rs, B.is_konsul, 
				    z.is_confirmed, z.bpid, pc.name_real as create_person, E.class_name, A.is_subspecialist,
				  (CASE WHEN a.doctor_id_k = 0 THEN ''
					    ELSE pk.name_real END) AS nursing,
				  (CASE WHEN A.is_tub='f' AND C.cost_dr IS NOT NULL THEN (C.tarif_tdk - C.cost_dr)
					    ELSE C.tarif_tdk END) AS tarif,
				  (CASE WHEN a.doctor_id = 0 THEN ''
					    ELSE D.name_real END) AS nama_dokter
				   ,
                   (CASE WHEN (SELECT pid FROM regpatient WHERE regpid = A.regpid) <> 0 THEN (SELECT name_real FROM person WHERE pid IN (SELECT pid FROM regpatient WHERE regpid = A.regpid)) ELSE (SELECT nama_bebas FROM regpatient WHERE regpid = A.regpid) END) AS nama_lengkap,
                   (SELECT name_formal FROM department WHERE did IN (SELECT current_dept_nr FROM regpatient WHERE regpid  = A.regpid)) AS poly,
                   (CASE WHEN (SELECT pid FROM regpatient WHERE regpid = A.regpid) <> 0 THEN (SELECT AGE(date_birth) FROM person WHERE pid IN (SELECT pid FROM regpatient WHERE regpid = A.regpid)) ELSE (SELECT AGE(lahir_bebas) FROM regpatient WHERE regpid = A.regpid) END) AS umur,
                   (CASE WHEN (SELECT pid FROM regpatient WHERE regpid = A.regpid) <> 0 THEN (SELECT sex FROM person WHERE pid IN (SELECT pid FROM regpatient WHERE regpid = A.regpid)) ELSE (SELECT sex_bebas FROM regpatient WHERE regpid = A.regpid) END) AS sex
                   ,(SELECT name_real FROM person WHERE pid IN (SELECT doctor_id FROM regpatient WHERE regpid = A.regpid)) AS nama_dok,
                   (CASE WHEN (SELECT pid FROM regpatient WHERE regpid = A.regpid) <> 0 THEN (SELECT addr_str FROM person WHERE pid IN (SELECT pid FROM regpatient WHERE regpid = A.regpid)) ELSE (SELECT alamat_bebas FROM regpatient WHERE regpid = A.regpid) END) AS alamat
            FROM patient_tindakan A
				INNER JOIN poly_tdk_list B ON A.ptiid=B.ptiid
				LEFT JOIN poly_tdk_tarif C ON A.pttid=C.pttid
				INNER JOIN person D ON A.doctor_id=D.pid
				LEFT JOIN hotel_class E ON C.hcid=E.hcid
				LEFT JOIN bill_patient_row z ON (a.ptid=z.bill_id AND a.regpid=z.regpid) 
				LEFT JOIN person pk ON A.doctor_id_k = pk.pid
				LEFT JOIN person pc ON A.create_id = pc.pid
			WHERE COALESCE(A.status,'0')<>'1' AND (A.regpid=$regpid) AND (A.ptid ='".$this->get_var('ptid')."')
			ORDER BY A.tgl_tindakan";				  
		$rs = $base->dbquery($sql_param);
			
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umur']))));
		$umur = str_replace('mon','bln.',$umur);
			
		$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>';
				
		$tpl->assign(array(
			'Nama'           => $base->getLang('Nama'),
			'Jenis Kelamin'  => $base->getLang('Jenis Kelamin'),
			'Usia'           => $base->getLang('Usia'),
			'Alamat'         => $base->getLang('Alamat'),
			'Dokter Perujuk' => $base->getLang('Dokter Perujuk'),
			'Tanggal Order'  => $base->getLang('Tanggal Order'),
			'PARAMETER PEMERIKSAAN'    => $base->getLang('PARAMETER PEMERIKSAAN'),
			'KATEGORI'       => $base->getLang('KATEGORI'),
			'VNAMA'          => $rs->fields['nama_lengkap'],
			'VSEX'           => ($rs->fields['sex']=='f')?$base->getLang('Perempuan'):$base->getLang('Laki-laki'),
			'PEMERIKSAAN'    => $base->getLang('PEMERIKSAAN'),
			'VUSIA'          => $umur,
			'VALAMAT'        => $rs->fields['alamat'],
			'VNO_PID'        => $vno_pid,
			'VNO_REG'        => $rs->fields['no_reg'],
			'VDOKTER'        => $rs->fields['nama_dokter'],
			'VPOLY'          => $rs->fields['poly'],
			'VTGL_NOW'     => date('d M Y')   
		));
				
		$rad_group_name = '';
		$no =1;
		$id_tr=1;
		while(!$rs->EOF)
		{
			$id_tr++;
			$tpl->assignDynamic('row',array(
				'VNO'           => $no++,
				'VNAMA_PARAM'	=> strtoupper($rs->fields['tdkname']),
				'VID'           => 'sh_'.$id_tr,
			));
			$tpl->parseConcatDynamic('row');
			
			$rs->moveNext();
		}
		$this->tpl = $tpl;
    }/*}}}*/

    function sub_print_tlk($base)/*{{{*/
  {
//    $base->db->debug =true;
    #if($_SESSION['userdata']->pid==1) $base->db->debug = true;
    $tpl = $base->_get_tpl('medical_treatment_patient_print_tlk.html');
    $regpid = $this->get_var('regpid');
    $from = $this->get_var('from');
    $id_tindakan = $this->get_var('id_tindakan');
    $is_tambahan = $this->get_var('tambahan');
    $tpl->defineDynamicBlock('row');

    $ukuran_kertas = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ukuran_kertas_tlk'");
            
    $sql_detail_pasien = "SELECT a.regpid, a.pid, a.no_reg, a.is_inpatient, a.current_dept_nr, a.current_bed_nr, 
                          (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END ) AS nama_lengkap,
                          (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END ) AS jenis_kelamin,
                          AGE(b.date_birth) AS age, 
                          (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE b.addr_str1 END ) AS alamat_bebas,
                          d.name_real AS doctor_name, a.ifirm_id 
                          FROM regpatient a JOIN person b ON (a.pid = b.pid) 
                          JOIN department c ON (a.current_dept_nr  = c.did )
                          JOIN person d ON(d.pid = a.doctor_id)  WHERE a.regpid = ".$regpid.""; 
    $rs_detail_pasien  = $base->dbquery($sql_detail_pasien);
    
    if($from=='visite'){
        
        $sql = "SELECT a.description AS tdkname, a.numcount AS jumlah, (a.amount + a.potongan) AS tarif, b.name_real AS nama_dokter  
                FROM bill_patient_row a JOIN person b ON (a.doctor_id = b.pid)
                WHERE a.regpid = '".$regpid."' AND a.bphid = 8 AND a.bill_id IN (".$id_tindakan.")";
        
    }else{
    	
		// ambil tarif dari bill_patient_row aja, karena udah jadi tarif akhir
		
        $sql = "SELECT A.ptid, A.tgl_tindakan, A.diagnosa, B.ptiid, B.tdkname, A.jumlah, A.is_tub, B.is_konsul, 
				    z.is_confirmed, z.bpid, pc.name_real as create_person, E.class_name, A.is_subspecialist,
				  (CASE WHEN a.doctor_id_k = 0 THEN ''
					    ELSE pk.name_real END) AS nursing,
				  (C.amount + C.potongan) AS tarif,
				  (CASE WHEN a.doctor_id = 0 THEN ''
					    ELSE D.name_real END) AS nama_dokter
			FROM patient_tindakan A
				INNER JOIN poly_tdk_list B ON A.ptiid=B.ptiid
				LEFT JOIN bill_patient_row C ON A.ptid=C.bill_id AND C.bphid = 3
				INNER JOIN person D ON A.doctor_id=D.pid
				LEFT JOIN hotel_class E ON C.hcid=E.hcid
				LEFT JOIN bill_patient_row z ON (a.ptid=z.bill_id AND a.regpid=z.regpid) 
				LEFT JOIN person pk ON A.doctor_id_k = pk.pid
				LEFT JOIN person pc ON A.create_id = pc.pid
			WHERE COALESCE(A.status,'0')<>'1' AND (A.regpid=".$regpid.") AND A.ptid IN (".$id_tindakan.")
			ORDER BY A.tgl_tindakan ";
        
    }
    
    $rs = $base->dbquery($sql);
    $no = 1;
    $tot_qty = 0; 
    $tot_biaya = 0;	
    while (!$rs->EOF)
	{
    	    $tpl->assignDynamic('row',array(
    		  'VNO'  		       => $no++,
              'VJENISTINDAKAN'     => $rs->fields['tdkname'], 
              'VDOKTER_tindakan'     => $rs->fields['nama_dokter'], 
              'VQTY'               => $rs->fields['jumlah'],
              'VTOTAL'             => $this->format_money($base,$rs->fields['tarif']),  
    		));
    		$tot_qty  += $rs->fields['jumlah'];
            $tot_biaya += $rs->fields['tarif'] * $rs->fields['jumlah'];		
    		$tpl->parseConcatDynamic('row');

    		$noa = $no;
    		$rs->moveNext();  
	}
    
    if($rs->EOF){
        $tpl->assignDynamic('row',array(
    		  'VNO'  		       => '',
              'VJENISTINDAKAN'     => '', 
              'VDOKTER_tindakan'   => '', 
              'VQTY'               => '',
              'VTOTAL'             => '',  
    		));
        
    }
    
    $title = '';
    if($from=='visite'){
        $title = 'DAFTAR PERINCIAN BIAYA VISITE DOKTER';
    }else{
        $title = 'DAFTAR PERINCIAN BIAYA TINDAKAN BHP DAN OBAT';
    }
    
    $poli    = '';
    $search  = array('years', 'mons', 'days');
    $replace = array('Tahun', 'Bulan', 'Hari');
    $subject = $rs_detail_pasien->fields['age'];
    $umur    = str_replace($search, $replace, $subject);
 
        $poli = $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$rs_detail_pasien->fields['current_dept_nr']."");
        if($rs_detail_pasien->fields['is_inpatient'] == 't') # RI
			
            $poli = $base->dbGetOne("SELECT class_name || ' - ' || room_prefix || ' - ' || bed_nr FROM vhotel_allbed WHERE hbid = " . $rs_detail_pasien->fields['current_bed_nr']); 
		
        else # RJ
		
        	$poli = $base->dbGetOne("SELECT name_formal FROM department WHERE did = " . $rs_detail_pasien->fields['current_dept_nr']);
        $isi_tambahan = '';
        $header ='';
       if($is_tambahan == 't')
       {

       		

       		//SELECT DARI OBAT/ALKES
       	  //untuk pengobatan selama di rumah sakit
	        $str_pengobatan = ''; 
	        $sql = "select d.nama_brg,a.banyak,a.kode_satuan,a.jumlah,a.harga_satuan,b.kode_dr from transaksi_d a 
	                JOIN transaksi b  ON a.kode_trans = b.kode_trans 
	                JOIN regpatient c ON b.noreg = c.regpid
	                JOIN mst_barang d ON a.kode_brg = d.kode_brg
					and c.regpid = '".$regpid."'
					union all
					select v.nama_brg,n.banyak,n.kode_satuan,n.jumlah,n.harga_satuan,m.kode_dr from transaksi_daily m 
					join transaksi_daily_d n on m.kode_trans = n.kode_trans
					join mst_barang v on n.kode_brg = v.kode_brg
					join regpatient l on m.noreg = l.regpid
					and l.regpid = '".$regpid."'
					";
			$ro  = $base->dbquery($sql);
			if($ro->EOF)
			{
				$str_pengobatan = '';
			}
			else
			{	
				$nos=0;
				while(!$ro->EOF)
				{
					$biaya = $ro->fields['harga_satuan'] * $ro->fields['banyak'];
					$urutan = $nos+$noa;

					$nama_dok = $base->dbGetone("SELECT name_real from person where pid = '".$ro->fields['kode_dr']."'");
					$str_pengobatan .='<tr><td align="center">'.$urutan.'</td><td>'.trim($ro->fields['nama_brg']).' (Obat/Alkes)</td><Td align="center">'.floatval($ro->fields['banyak']).'</td><td align="right">'.$this->format_money($base,$biaya).'</td></tr>
						<tr><Td></td><td colspan="3"><i><font color="#FF0000">['.$nama_dok.']</font></i></td></tr>';

					$tot_qty += floatval($ro->fields['banyak']);
					$tot_biaya += $biaya;

					$nos++;
					$nol = $urutan;
					
					$ro->MoveNext();
				}
			}

			//SELECT DARI MEDICAL TREATMENT
       		$sqla = "SELECT a.tgl_pakai,a.numcount,a.diagnosa,/*myconcats(b.shortname, myconcats('-',b.longname))*/ myconcats('',b.longname) as shortname,d.class_name,a.paid,a.doctor_id,a.is_tub,a.doctor_id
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
       			 $ra = $base->dbquery($sqla);

       			 if($ra->EOF)
			{
				$str_pengobatan .= '';
			}
			else
			{	
				$nox=1;
				while(!$ra->EOF)
				{
					$biaya = $ro->fields['harga_satuan'] * $ro->fields['banyak'];
					$urutana = $nox+$nol;

					$nama_dok = $base->dbGetone("SELECT name_real from person where pid = '".$ra->fields['doctor_id']."'");
					$str_pengobatan .='<tr><td align="center">'.$urutana.'</td><td>'.trim($ra->fields['shortname']).' (Medical Treatment)</td><Td align="center">'.floatval($ra->fields['numcount']).'</td><td align="right">'.$this->format_money($base,$ra->fields['amount']).'</td></tr>
						<tr><Td></td><td colspan="3"><i><font color="#FF0000">['.$nama_dok.']</font></i></td></tr>';

					$tot_qty += floatval($ra->fields['numcount']);
					$tot_biaya += $ra->fields['amount'];
					$nox++;
					$ra->MoveNext();
				}
			}



       }
       else
       {
       		$str_pengobatan = '';
       }

    
    $tpl->assign(array(
	   'No. Registrasi'	                                => $base->getLang('No. Registrasi'),
       'No. RM'	                                        => $base->getLang('No. RM'),
       'Unit / Poliklinik / Ruangan'	                => $base->getLang('Unit / Poliklinik / Ruangan'),
       'Nama Pasien'	                                => $base->getLang('Nama Pasien'),
       'DAFTAR PERINCIAN BIAYA TINDAKAN BHP DAN OBAT'	=> $title,
       'Jenis Kelamin'	                                => $base->getLang('Jenis Kelamin'),
       'Umur'	                                        => $base->getLang('Umur'),
       'Alamat'	                                        => $base->getLang('Alamat'),
       'Dokter'	                                        => $base->getLang('Dokter'),
       'Status Pembayaran'	                            => $base->getLang('Status Pembayaran'),
       'No.'	                                        => $base->getLang('No.'),
       'Jenis Tindakan'	                                => $base->getLang('Jenis Tindakan'),
       'Perda'	                                        => $base->getLang('Perda'),
       'Asuransi'	                                    => $base->getLang('Asuransi'),
       'Pasien'	                                        => $base->getLang('Pasien'),
       'Total'                                          => $base->getLang('Total'),
       'VNO_REG'                                        => $rs_detail_pasien->fields['no_reg'],
       'VNO_RM'                                         => $this->get_medical_record_id($rs_detail_pasien->fields['pid']),               
       'VPOLI'                                          => $poli,
       'VNAMA'                                          => $rs_detail_pasien->fields['nama_lengkap'],
       'VJENIS_KELAMIN'                                 => ($rs_detail_pasien->fields['jenis_kelamin'] == 'f')?'Perempuan':'Laki-Laki',
       'VUMUR'                                          => $umur,
       'VALAMAT'                                        => $rs_detail_pasien->fields['alamat_bebas'],
       'VDOKTER'                                        => $rs_detail_pasien->fields['doctor_name'],
       'VSTATUSPEMBAYARAN'                              => ($rs_detail_pasien->fields['ifirm_id']=='' )?'Umum':$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs_detail_pasien->fields['ifirm_id'].""),
       'TOT_QTY'                                        => $tot_qty,
       'TOT_TOTAL'                                      => $this->format_money($base,$tot_biaya),
       'Now'                                            => date("Y-F-d H:i:s"), 
       'VUKURAN'                                        => $ukuran_kertas, 
       'VPETUGAS'                                       => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid.""),     
       'KOMPONEN_TAMBAHAN'								=> $header.$str_pengobatan,   
	));
    
    $this->tpl = $tpl;  
  }

 	// fungsi pengecekan tarif treatments =====================
	function sub_cek_tarif_treatment($base)/*{{{*/
	{
	    $ptiid  = $this->get_var('ptiid');	
        if(($ptiid==null)||($ptiid=="")){ die("error.Tindakan belum dipilih"); }
        
        $regpid = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("error.Registrasi pasien belum dipilih"); }
        
        $hcid   = $this->get_var('hcid');
        if(($hcid==null)||($hcid=="")){ die("error.Kelas tindakan belum dipilih"); }
        
        $doc_id = $this->get_var('doc_id');
        if(($doc_id==null)||($doc_id=="")){ die("error.Dokter tindakan belum dipilih"); }
        
        $did = $this->get_var('did');
        $tgl_input = $this->get_var('tgl_input');
		
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_input);
		
        $fgid = $this->get_var('fgid');
        $regpid = @intval($this->get_var('regpid'));
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
       
        $ttid = $base->dbGetone("select ttid from person where pid = $doc_id");
        if(($ttid==null)||($ttid=="")){ $ttid=1; }
        //if(($ttid==null)||($ttid=="")){ die("error.Parameter ttid null, cek tarif gagal"); }

        $hcid = $this->get_patient_default_hcid($base, $regpid);
        
        //cek tarif
        $check_sql = "SELECT (cost_dr + sales_rs) as tarif_tdk 
					FROM poly_tdk_tarif 
        			WHERE hcid=$hcid  AND fgid=$fgid AND ttid=$ttid AND ptiid = $ptiid AND 
							periode_start < '".$periode_date."' AND is_active ='t'AND tarif_tdk > 0 
					ORDER BY periode_start DESC LIMIT 1";
						
    	$cs = $base->dbGetone($check_sql);

        die($cs);
    }/*}}}*/
  
    // fungsi pengecekan config treatments =====================
	function sub_cek_config_treatment($base)/*{{{*/
	{
	    //cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'treatment_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("error.Settingan general setup config treatment null, cek tarif gagal"); }
        die($config);
    }/*}}}*/
    
	
  
  function sub_medical_treatment_add($base)/*{{{*/
  {
  	if($base->dbGetone("SELECT is_discharged FROM regpatient where regpid = '".$this->get_var('regpid')."'")=='t')
  	{
		//$tpl    = $base->_get_tpl('medical_stop.html');
		$tpl    = $base->_get_tpl('medical_stop.html');
  		

  		return $tpl;
  		//die('Tidak Bisa Tambah Tindakan Karena Pasien Sudah Pulang');
  	}
  	else
  	{
		$tpl    = $base->_get_tpl('medical_treatment_add2.html');
  		
  	
	$tpl->defineDynamicBlock(array('row','row2'));
	$regpid = $this->get_var('regpid');
	$pid    = $this->get_var('pid');
	$hide   = $this->get_var('hide');
	$this->_fill_static_tindakan($base,$tpl);

	//Pasien perusahaan or bukan
	$regsql = "SELECT current_dept_nr,ifirm_id, doctor_id, is_inpatient, dsid, req_hcid, current_bed_nr, to_char(reg_date, 'Mon dd yyyy') as tanggal  
			   FROM regpatient WHERE regpid=$regpid";
	$regres = $base->dbQuery($regsql);
	$ifirm_id  = $regres->fields['ifirm_id'];
	$curdept   = $regres->fields['current_dept_nr'];
	$doc_id    = $regres->fields['doctor_id'];
	$currbed   = $regres->fields['current_bed_nr'];
	
	$is_inpatient   = $regres->fields['is_inpatient'];
	$dsid   = $regres->fields['dsid'];
	$tglregx = $regres->fields['tanggal'];
	$tglreg = date('d-m-Y',strtotime($tglregx));

	//department combo ===========
	$sqd = "SELECT c.name_short,c.did 
			FROM poly_tdk_list a
				INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
				INNER JOIN poly_tdk_sub b ON BBB.ptsid=b.ptsid
				--INNER JOIN department c ON  c.did=b.did AND (c.is_dept_list <> '3' AND c.dept_type ='0')
				INNER JOIN department c ON  c.did=b.did AND ((c.did = 27 OR c.is_dept_list <> '3') AND c.dept_type ='0')
			WHERE c.is_del <> 't' 
			GROUP BY c.did,c.name_short ORDER BY c.name_short ASC";
	$rd  = $base->dbquery($sqd);
	//echo "<pre>".$sqd."</pre>";
	if($this->get_var('did')=="") {
		if($curdept==5) $curdept = 54;
		$def_did = $curdept;
		$did     = $def_did;
	} else {
		$def_did = $this->get_var('did');
		$did     = $def_did;
	}
	$onclick = "onChange=\"window.location.replace('?mod=tindakan_pasien_inap&cmd=medical_treatment&pid=$pid&regpid=$regpid&hide=$hide&did='+this.value+'&".MYSID."');\"";
	$dept    = $rd->getMenu2('did',$def_did,true,0,0,"class=\"textbox\" id=\"did\" style=\"width:280\" $onclick");
	
	//doktor combo ================
	$id_rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
	if($did != $id_rehab) 
	{	
		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");	
		$list_doc = $dok->getMenu2('doc_id',$doc_id,true,false,0,'class=textbox id="vdoc_id"');	
		$list_nurse = '';
		$nurse      = $base->dbQuery("SELECT nama, pid FROM list_perawat WHERE is_discharged='f' AND is_dead='f'");
		$list_nurse = $nurse->getMenu2('nurse_id', $nurse_id, true, false, 0, 'class="textbox"');
		//$vnonenurse = 'none';
		$vnonenurse = '';
	}
	else 
	{		
		$dok = $base->dbQuery("
		SELECT a.nama, a.pid 
		FROM list_dokter a 
		INNER JOIN (SELECT b.empid FROM doctor_dept b WHERE b.did=$id_rehab) x ON x.empid=a.empid
		WHERE a.is_discharged='f' AND a.is_dead='f'
		ORDER BY a.nama");
		$list_doc   = $dok->getMenu2('doc_id', $doc_id, false, false, 0, 'class="textbox" id="vdoc_id"');
		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");	
		$list_doc = $dok->getMenu2('doc_id',$doc_id,true,false,0,'class=textbox id="vdoc_id"');	
		$nurse      = $base->dbQuery("SELECT nama, pid FROM list_perawat WHERE is_discharged='f' AND is_dead='f'");
		$list_nurse = $nurse->getMenu2('nurse_id', $nurse_id, false, false, 0, 'class="textbox"');
		$vnonenurse = '';
	}

	//kelas combo ===================	
	$curr_hcid = $this->get_patient_default_hcid($base,$regpid);	
	$sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.is_delete is not true";
	$rs_class=$base->dbquery($sq_class);					
	$kelas = $rs_class->getMenu2('vhcid',$curr_hcid,false,false,0,'class=textbox id="vhcid"');	
	
	$tpl->assign(array(
	'XDID'   	=> $did,
	'VKELAS'	=>	$kelas,
	'ifirm'      => $ifirm_id,
	));         

	$kebtid = ($ifirm_id !='') ? 4 : 1;
	
	$sql_keb_tarif = "SELECT (kode||'. '||deskripsi) as name, jkid as id  FROM jenis_karcis ORDER BY jkid";
	$rs_keb_tarif = $base->dbQuery($sql_keb_tarif );
	$cb_keb_tarif = $rs_keb_tarif->getMenu2('kebtid',$kebtid,false,false,0,'class="textbox" id="kebtid" onChange="change_tarif(this.value);" ');
	
	$tpl->assign('CB_KEBIJAKAN_TARIF',$cb_keb_tarif);	
		
	$sql = 
	"SELECT a.tdkname || ' <b>[ ' || x.subname || ' ]</b>' as tdkname, a.ptiid, a.is_konsul  
	 FROM poly_tdk_list a 	 		
			INNER JOIN poly_tdk_list_sub BBB ON a.ptiid=BBB.ptiid
	 		INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON  c.did=b.did AND c.is_dept_list <> '3' WHERE b.did=$did ) x ON x.ptsid = BBB.ptsid 
	 WHERE a.is_del='f' 
	 ORDER BY a.tdkname, x.subname";
	//echo "<pre>".$sql."</pre>";
	$rs2 = $base->dbquery($sql);
	$count_rowx = $rs2->RecordCount();
	$count_row = round(@intval($count_rowx) / 2);
	$sisa_count_row = @intval($count_row) % 2;
	$pttid = @intval($this->get_var('pttid', $req_hcid));

	if($rs2->EOF) 
	{
		$tpl->assign('row', 'Data Kosong');
		$tpl->assign('row2', '');
	}
	else
	{
		$no=1;
		while(!$rs2->EOF)
		{      
			$rs2ptiid = $rs2->fields['ptiid'];
			$hasil_nj = 0;
			$tarif_konsul = $base->dbGetOne("SELECT (sales_rs + cost_dr) as tarif FROM poly_tdk_tarif WHERE ptiid=".$rs2->fields['ptiid']." and hcid=0 and fgid=1");
			if($no<=$count_row)
			{
				
				$tpl->assignDynamic('row', array(
				'nj_ptiid'    => $hasil_nj,
				'ptiid'		  => $rs2->fields['ptiid'],
				'VNAMA'		  => ($rs2->fields['is_konsul']=='t') ? $rs2->fields['tdkname'].'' : $rs2->fields['tdkname'],
				'consulstyle' => ($rs2->fields['is_konsul']=='t')? 'style="font-weight:bold; color:orange"' : '',
				));
				$tpl->parseConcatDynamic('row');
				if($count_rowx == 1)
				{
					$tpl->assignDynamic('row2', array(
					'nj_ptiid'    => "",
					'ptiid'		=>	"",
					'VNAMA'		=>	"",
					'consulstyle' => '',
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
				//'VNAMA'		=>	$rs2->fields['tdkname'],
				'VNAMA'		  => ($rs2->fields['is_konsul']=='t') ? $rs2->fields['tdkname'].' - Tarif.  '.$this->format_money($base,$tarif_konsul) : $rs2->fields['tdkname'],
				'consulstyle' => ($rs2->fields['is_konsul']=='t')? 'style="font-weight:bold; color:orange"' : '',
				));                    
				$tpl->parseConcatDynamic('row2');
			}
			$no++;
			$rs2->moveNext();
		}
	}
	$sqtdk = "SELECT count(ptid) FROM patient_tindakan WHERE regpid=$regpid";
	$ada_tindakan = $base->dbGetOne($sqtdk);    
	if($is_inpatient=='f') 
	{  	
		$vdsid = $dsid;
		$sudah_next = $base->dbGetOne(
		"SELECT is_done 
		FROM regpatient_sequence 
		WHERE regpid=$regpid AND DATE(reg_date)=DATE(now()) 
		AND dsid=".@intval($vdsid)."");
	}

	if($ada_tindakan > 0 && $sudah_next=='f')
	{
		$shownext = '';  
	} 
	else
	{
		$shownext = 'none';  
	} 
	
	$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
	$tgl3 = $this->get_var(date('d-m-Y'));
	$tpl->assign(array(
	'Tambah baru'           => $base->getLang('Tambah Baru'),
	'NTINDAKAN'             => $base->getLang('Tindakan belum di checklist'),
	'NOJAMIN'               => $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
	'tgl1'                  => $tgl1,
	'VDEPT'					=> $dept,
	'VDOKTER'       		=> $list_doc."",
	'TIndakan Rehab Medik' 	=> $base->getLang('Tindakan Medis'),
	'diagnosa'      		=> $this->get_var('diagnosa'),
	'pid'           		=> $pid,
	'regpid'        		=> $regpid,
	'sid'           		=> MYSID,
	'NEXT'          		=> $base->getLang('Pasien Berikutnya'),
	'SHOWNEXT'      		=> $shownext,
	'Ya'					=> $base->getLang('Ya'),
	'Tidak'					=> $base->getLang('Tidak'),
	'VDSID'					=> $vdsid,
	'doc_id'				=> $doc_id,
	'date'					=> $tgl3,
	
	'DISP_FDF'				=> ($ifirm_id=='')?'':'none',
	'VNONENURSE'			=> $vnonenurse,
	'VNURSE'				=> $list_nurse,
	'alerttgl'              => $base->getLang('Tidak Diperbolehkan Memilih Tanggal Sebelum Tanggal Registrasi '),
	'alerttgll'              => $base->getLang('Tidak Diperbolehkan Memilih Tanggal Melebihi Tanggal Hari ini '),
	'tglreg'                => $tglreg,
	
	'NOCHECK'       => $base->getLang('Tindakan treatment belum dipilih'),
	'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
	'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
	'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
	));
	return $tpl;
	}
  }/*}}}*/
  
  function sub_medical_treatment_act($base)
  {      
	$dp = new dateparse;
	
	//echo "<pre>";print_r($this->P);echo "</pre>";
	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	
	$tdkdid = $this->get_var('did');
    
	$regpid = $this->get_var('regpid');
	if(($regpid==null)||($regpid=="")){ die("Parameter regpid null, tambah gagal"); }
    
	$pid    = $this->get_var('pid');
	if(($pid==null)||($pid=="")){ die("Parameter pid null, tambah gagal"); }
	
	$doc_id = $this->get_var('doc_id',0);
	if(($doc_id==null)||($doc_id=="")){ die("Parameter doc_id null, tambah gagal"); }
	
	$ptiid  = $this->get_var('ptiid');
	if(($ptiid==null)||($ptiid=="")){ die("Parameter ptiid null, tambah gagal"); }
	
	$pttid = ($this->get_var('pttid') !='0')? $this->get_var('pttid'): '';
	if(($pttid==null)||($pttid=="")){ die("Parameter pttid null, tambah gagal"); }
	
	$hcid   = $this->get_var('vhcid');
	if(($hcid==null)||($hcid=="")){ die("Parameter hcid null, tambah gagal"); }
	
	$kebtid = $this->get_var('kebtid','1');
	$foc = $this->get_var('foc');
	$foc = ($kebtid == '2') ? 'n' : 'n';

	$regsql = "SELECT current_dept_nr, ifirm_id, to_char(reg_date,'dd-mm-yyyy hh:mi') as regdet, reg_date, is_phone_call 
			   FROM regpatient WHERE regpid=$regpid";
	$regres = $base->dbQuery($regsql);
	$mydid 	  = $regres->fields['current_dept_nr'];
	$ifirm_id = $regres->fields['ifirm_id'];
	$reg_date = $regres->fields['regdet'];
	$tgl_reg_db =  $regres->fields['reg_date'];
	$oncall   = $regres->fields['is_phone_call'];
	
	if ($regpid != ''){
			//die ('brhenti');
		$sql_cekk = $base->dbgetone("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid."");
		if ($sql_cekk == ''){
			$sqll_update = $base->dbQuery("UPDATE regpatient SET doctor_id = ".$doc_id." WHERE regpid = ".$regpid."");
		}
	}
	
	//nyari fgid
	if(!$ifirm_id){
		$fgid = "1";
	}else{
		$fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
		WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
	}
    if(($fgid==null)||($fgid=="")){ die("Parameter fgid null, tambah gagal"); }
        
	//nyari ttid
	$ttid = $base->dbGetone("select ttid from person where pid = $doc_id");
	if($ttid=='' || $doc_id ==0) $ttid=1;
	
	//nyari is order
	$is_orderable = $this->is_orderable($base,$regpid);
	if($is_orderable!=1){
		die('<script language="javascript">	alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
		window.location.replace(\'?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&pid='.$pid.'&regpid='.$regpid.'&hide=1&'.MYSID.'#lowest\');
		</script>');
	}
	
	//nyari tm
	$tm     = $this->get_var('tgl1').' '.$this->get_var('waktu');
	$sql   = "SELECT * FROM patient_tindakan WHERE 1=2";
	$rs    = $base->dbquery($sql);
	$tm    = $rs->UserTimeStamp($tm);
	if ($tm == '') $tm = date('Y-m-d H:i',time());
	//filter tm by icep 9-12-2011
        
	$cek_rd = strtotime($reg_date);
	$cek_tm = strtotime($tm);
        
	$arr_tgl_input = explode('-', $this->get_var('tgl1'));
	$arr_jam_input = explode(':', $this->get_var('waktu'));
	$waktu_input = mktime($arr_jam_input[0], $arr_jam_input[1], 0, $arr_tgl_input[1], $arr_tgl_input[0], $arr_tgl_input[2]);
	$format_waktu_input = date('Y-m-d H:i:s', $waktu_input);
	$format_waktu_input = $dp->dbtstamp2stringlong($format_waktu_input);
		
	$arr_date_reg = explode(' ', $tgl_reg_db);
	$arr_tgl_reg = explode('-', $arr_date_reg[0]);		
	$arr_jam_reg = explode(':', $arr_date_reg[1]);
	$waktu_reg = mktime($arr_jam_reg[0], $arr_jam_reg[1], 0, $arr_tgl_reg[1], $arr_tgl_reg[2], $arr_tgl_reg[0]);
	$format_waktu_reg= date('Y-m-d H:i:s', $waktu_reg);
	$format_waktu_reg = $dp->dbtstamp2stringlong($format_waktu_reg);
	
	if($waktu_input<$waktu_reg)
		die('<script language="javascript">	alert(\'Proses dibatalkan. WAKTU DAN TANGGAL TINDAKAN ('.$format_waktu_input.') HARUS DI ATAS WAKTU DAN TANGGAL REGISTRASI ('.$format_waktu_reg.').\');window.location.replace(\'?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&pid='.$pid.'&regpid='.$regpid.'&hide=1&'.MYSID.'#lowest\');</script>');

	$record = array();
	$record['tgl_tindakan']= $tm;
	$record['regpid']      = $this->get_var('regpid');
	$record['doctor_id']   = ($doc_id == '')? 0 :$doc_id;		
	$record['diagnosa']    = $this->get_var('diagnosa');		
	$record['create_id']   = $_SESSION['userdata']->pid;
	$record['modify_id']   = $_SESSION['userdata']->pid;		
	$record['paket_id']    = $this->get_var('paket_id');
	// $record['is_tub']      = $this->get_var('foc');
	$record['is_tub']      = $foc;
	$record['doctor_id_k'] = $this->get_var('nurse_id','');
    $record['kebijakan_tarif'] = $kebtid;
	$record['did'] 			= $tdkdid;

	if($oncall=='t'){
		$oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
		if($oncall_persen=='') $oncall_persen = 0;
		$record['is_oncall']      = 't';
		$record['persentase_penambah_tarif'] = $oncall_persen;
	}
	
    //cek tarif ==============
	if(!empty($ptiid)){
        $sqli = array();
        foreach($ptiid as $k => $v)
        {	
            $record['ptiid'] = $v;
			$record['jumlah'] = $this->P['jumlah'][$v];
            $tdkname = $base->dbgetone('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$v);
			
            $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
      
            $check_sql = "SELECT pttid,tarif_tdk 
						  FROM poly_tdk_tarif 
						  WHERE hcid=$hcid  AND fgid=$fgid AND ttid=$ttid AND ptiid = $v AND 
							  periode_start <= '".$periode_date."' AND COALESCE(tarif_tdk,0) > 0
								AND is_active = 't'
						  ORDER BY periode_start DESC
						  LIMIT 1";
						  
            $check_rs  = $base->dbquery($check_sql);
            $tarifnya  = $check_rs->fields['tarif_tdk'];
            $pttid_new = $check_rs->fields['pttid'];  
            
			// kalau masih kosong coba cek tarif group standard
			if(($tarifnya==null)||($tarifnya<1)){				
				$check_sql = "SELECT pttid,tarif_tdk 
							 FROM poly_tdk_tarif 
							 WHERE hcid=$hcid  AND fgid=1 AND ttid=$ttid AND 
									ptiid = $v AND periode_start <= '".$periode_date."' 
									AND COALESCE(tarif_tdk,0) > 0
									AND is_active = 't'
							  ORDER BY periode_start DESC
							  LIMIT 1";
				$check_rs  = $base->dbquery($check_sql);
				$tarifnya  = $check_rs->fields['tarif_tdk'];
            	$pttid_new = $check_rs->fields['pttid'];  
			}
			
			// kalau masih kosong, batal input
			if(($tarifnya==null)||($tarifnya<1)){
					die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
					window.location.replace(\'?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&pid='.$pid.'&regpid='.$regpid.'&hide=1&'.MYSID.'#lowest\');
					</script>');
			}
			 
            $record['pttid'] = $pttid_new;
        	if($v=='-1'){
				// cek dulu bill_patient_row
				$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=6 ORDER BY cost_dr DESC LIMIT 1";
				$rscek = $base->dbQuery($sql);
				if(!$rscek->EOF){
					// if($this->get_var('foc')=='f' && $rscek->fields['bill_type']!='f'){
					if($foc=='f' && $rscek->fields['bill_type']!='f'){
						$sqli[] = 
                        "UPDATE bill_patient_row SET bill_type='f', cost_dr=0
					    ,amount=sales_rs_orig, discount=cost_dr_orig
					    WHERE regpid=".$regpid." AND bphid=6";
					}elseif($foc=='n' && $rscek->fields['bill_type']!='n'){
                        $sqli[] = 
                        "UPDATE bill_patient_row SET bill_type='n', cost_dr=cost_dr_orig
                        ,amount=(sales_rs_orig+cost_dr_orig), discount=0
                        WHERE regpid=".$regpid." AND bphid=6";
					}
				}
			}
		    $sqli[] = $base->db->getInsertSQL($rs,$record);                           
        }
		//end cek tarif ==============
	}
	$base->kcfg['soft_error'] = false;
	$base->db->beginTrans();

	$rs = TRUE;
	foreach($sqli as $x => $y){
	  $rs = $base->dbquery($y);
	  if(!$rs) break;
	}
		
	if($base->db->debug == true){
		$base->db->rollBackTrans();
		echo"<pre>";
		print_r($record);
		echo"</pre>";
		die('DEBUG');
	}
			
	if ($rs == false){
		$this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
		$base->db->rollBackTrans();
	}else{
		$base->db->commitTrans();				
	}

	$base->kcfg['soft_error'] = false;
	die('<script language="javascript">'.$msg.'
	parent.window.location.replace(\'?mod=patient_ops_select_diagnosa&page=treatment&hide=1&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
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
    //$base->db->debug = true;
    $regpid   = $this->get_var("regpid");
    $ptid     = $this->get_var("ptid");
    $pttid    = $this->get_var("pttid");
    $ptiid    = $this->get_var("ptiid");
    $pid      = $this->get_var("pid");
    $jmid     = $this->get_var("jmid");
    $is_tub   = $this->get_var("is_tub");
    $doctor_id = $this->get_var("doc_id");
    $is_mcu   = $this->get_var("is_mcu");
    $is_tambahan_kasir = $this->get_var("is_tambahan_kasir");
    
    $is_subspecialist = $this->get_var("is_subspecialist");
    $is_askes = $base->dbgetone("select is_patient_askes($regpid) as ASKES");
    $is_bill  = $base->dbgetone("select is_billable($regpid) as BILL");
    $pid      = $base->dbgetone('SELECT pid FROM regpatient WHERE regpid = '.$regpid);
    
    $mybphid = 3;
    $diskon  = 0;
    $sql1 = "SELECT a.ifirm_id, a.is_inpatient, a.fgid, a.current_dept_nr 
    FROM regpatient a WHERE a.regpid=$regpid";
    $rs1  = $base->dbquery($sql1);
    $is_rawin = $rs1->fields['is_inpatient'];
    $myifirm_id = $rs1->fields['ifirm_id'];
    
    //nentuin is dijamin
    if ($myifirm_id!=NULL){
        $is_dijaminnya = "t";
    }else{
        $is_dijaminnya = "f";
    };
    
    //kalau pasien rawin dan bill udah confirm ... ga ada tindakan yg masuk ke bill
    if(($is_rawin=='t')&&($is_bill=='f')&&($this->get_var('is_tambahan_kasir')!='t')){ 
        die("<script>
        alert('".$base->getLang('Bill sudah confirm, confirm gagal')."');
        window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&jmid=".$jmid."&regpid=".$regpid."&".MYSID."');
        </script>");
    }
    
    if($pttid!=NULL){
        $sql2 = 
        "SELECT b.ptiid,b.ptsid, (CASE WHEN b.billname IS NULL OR b.billname='' 
        THEN b.tdkname ELSE b.billname END) as tdkname,
        b.tdkcode,b.coaid,b.is_active,b.specialdata,b.status,b.gmtid,
        b.doctor_share,b.hospital_share,b.is_req_doctor,b.eqid,
        c.tarif_tdk AS tdkprice,d.did,c.fgid,c.hcid, c.fgid,
        (SELECT c.is_discharged FROM regpatient c WHERE c.regpid=$regpid) AS patient_discharged ,
        c.hcid,get_effective_hcid(c.hcid,$regpid) AS effective_hcid,
        c.cost_dr,c.cost_jp,c.cost_other,c.sales_rs, c.skb
        FROM poly_tdk_list b,poly_tdk_tarif c,poly_tdk_sub d
        WHERE b.ptiid=c.ptiid AND b.ptiid=$ptiid 
        AND c.pttid=$pttid AND d.ptsid=b.ptsid";
        $rs2  = $base->dbquery($sql2);
        if ($rs2->EOF)
        {
            die("<script>
            alert('".$base->getLang('Belum ada tarif per kelas untuk tindakan ini, confirm gagal')."');
            window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&jmid=".$jmid."&regpid=".$regpid."&".MYSID."');
            </script>");
        }
        $gmtid    = $rs2->fields['gmtid'];
        $mytarif  = $rs2->fields['tdkprice'];
        $dijamin  = $rs2->fields['skb'];
        $myfgid   = $rs2->fields['fgid'];
        $cost_dr  = $rs2->fields['cost_dr'];
        $cost_jp    = $rs2->fields['cost_jp'];
        $cost_other = $rs2->fields['cost_other'];
        $sales_rs = $rs2->fields['sales_rs'];
        $is_req_doctor = $rs2->fields['is_req_doctor'];
        //cek kalo dijaminnya true tp fgidnya 1 berarti ga dijamin
        if (($is_dijaminnya=="t")&&($myfgid==1)) $is_dijaminnya = "f";
               
    }else{
        die("<script>
        alert('".$base->getLang('Ptid undefined, confirm gagal')."');
        window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&jmid=".$jmid."&regpid=".$regpid."&".MYSID."');
        </script>");    
    }
    
    //check tarifnya
    if ($mytarif <= 0)
    {
        die("<script>
        alert('".$base->getLang('Belum ada tarif per kelas untuk tindakan ini, confirm gagal')."');
        window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&jmid=".$jmid."&regpid=".$regpid."&".MYSID."');
        </script>");
    }
    
    //subspecialist
    if($is_subspecialist=="t"){
        $sql3 = 
        "SELECT ROUND(data::numeric,2) AS persen FROM configs_rs 
        WHERE confname='sub_specialist_prosentase'";
        $rs3  = $base->dbquery($sql3);
        $persen_subspecialist = $rs3->fields['persen'];
        if(($rs3->EOF)||($persen_subspecialist<=0)){
            $persen_subspecialist =  0.25;    
        }
        $mytarif = round($mytarif * (1 + $persen_subspecialist),-2);
    }
    
    if($dijamin==NULL) $dijamin = 0;
    if($diskon==NULL) $diskon = 0;
    
    //Free Doctor Fee
    $mycost_dr_orig = $cost_dr;
    $myreal_amount  = $mytarif + $diskon + $dijamin;
       
    if($is_tub=="f"){
        $mytarif = $mytarif - $cost_dr;
        $diskon  = $cost_dr;
        $cost_dr = 0;
    }
    
    //kalo bth dokter tampil di bill
    if(($is_req_doctor==NULL)||($is_req_doctor!='t')){
        $namatindakan = $rs2->fields['tdkname'];
    }else{
        if($doctor_id==0){
            die("<script>
            alert('".$base->getLang('TINDAKAN MEMBUTUHKAN DOKTER. PILIH DOKTER YANG MELAKUKAN TINDAKAN, confirm gagal')."');
            window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&jmid=".$jmid."&regpid=".$regpid."&".MYSID."');
            </script>");
        }
        $sql4 = "SELECT nama FROM list_dokter WHERE pid = $doctor_id";
        $rs4  = $base->dbquery($sql4);
        $namadokter = $rs3->fields['nama'];
        if($rs4->EOF){
            $namadokter   = '';
            $namatindakan = $rs2->fields['tdkname'];
        }else{
            $namatindakan = $rs2->fields['tdkname'].' ['.$namadokter.']';
        }
    }
    
    //cari coaid
    $sql5 = "SELECT is_konsul FROM poly_tdk_list WHERE ptiid = $ptiid";
    $rs5  = $base->dbquery($sql5);
    $is_consul = $rs5->fields['is_konsul'];
    if($is_consul=='t'){
        if($is_rawin=='t'){
            $coatype = 'consult_in';
        }else{
            $coatype = 'consult_out';
        }
    }else{
        if($is_rawin=='t'){
            $coatype = 'treatment_in';
        }else{
            $coatype = 'treatment_out';
        }
    }
    
    $sql6 = "SELECT coaid, coaid_cost, coaid_provision
    FROM v_coaid_tindakan a WHERE a.ptiid=$ptiid AND a.mytype= '$coatype'";
    $rs6  = $base->dbquery($sql6);
    $mycoaid         = $rs6->fields['coaid'];
    $mycoaid_cost    = $rs6->fields['coaid_cost'];
    $mycoaid_charges = $rs6->fields['coaid_provision'];
    if($is_mcu=='t'){
        $sql7 = "SELECT c.tarif, c.cost_dr, c.sales_rs
        FROM mcu_pasien a
        JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=0
        JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=$pttid
        WHERE a.regpid=$regpid";
        $rs7  = $base->dbquery($sql7);
        $mytarif    = $rs7->fields['cost_dr'];
        $cost_dr    = $rs7->fields['sales_rs'];
        $sales_rs   = $rs7->fields['sales_rs'];
        $cost_jp    = 0;
        $cost_other = 0;
        $my_is_paket = 't';
    }else{
        $my_is_paket      = 'f';
    }

    if($doctor_id>=0){
        $sales_rs = $sales_rs + $cost_dr;
        $cost_dr  = 0;
    }
    
    if($is_tambahan_kasir=='t'){
        $mytitle = '(Tambahan dari Kasir)';
    }else{
        $mytitle = NULL;    
    }
    
    $input_date = date('Y-m-d H:i',time());
    //insertnya ke billpatient row
    $rec["real_amount"]     = $myreal_amount;
    $rec["coaid_charges"]   = $mycoaid_charges;
    $rec["coaid_cost"]      = $mycoaid_cost;
    $rec["coaid"]           = $mycoaid;
    $rec["gmtid"]           = $gmtid;
    $rec["regpid"]          = $regpid;
    $rec["bphid"]           = $mybphid;
    $rec["bill_id"]         = $ptid;
    $rec["doctor_id"]       = $doctor_id;
    $rec["amount"]          = $mytarif;
    //$rec["numcount"]        = $jumlah;
    $rec["discount"]        = $diskon;
    $rec["skb_amount"]      = $dijamin;
    $rec["title"]           = $mytitle;
    $rec["description"]     = $namatindakan;
    $rec["modify_id"]       = $_SESSION['userdata']->pid;
    $rec["create_id"]       = $_SESSION['userdata']->pid;
    $rec["input_date"]      = $input_date;
    $rec["bill_type"]       = $is_tub;
    $rec["cost_dr"]         = $cost_dr;
    $rec["cost_jp"]         = $cost_jp;
    $rec["cost_other"]      = $cost_other;
    $rec["sales_rs"]        = $sales_rs;
    $rec["cost_dr_orig"]    = $cost_dr;
    $rec["cost_jp_orig"]    = $cost_jp;
    $rec["cost_other_orig"] = $cost_other;
    $rec["sales_rs_orig"]   = $sales_rs;
    $rec["is_paket"]        = $my_is_paket;
    $rec["base_id"]         = $ptiid;
    $rec["is_dijamin"]      = $is_dijaminnya;
    $rec["fgid"]            = $myfgid;
    $rec["ifirm_id"]        = $myifirm_id;
    //$rec["is_confirmed"]    = "t";
    
    $base->db->beginTrans();
    $sqli = "SELECT * FROM bill_patient_row WHERE 1=2";
    $rsi  = $base->dbquery($sqli);
    $sql  = $base->db->getInsertSQL($rsi,$rec);
    $ok = $base->dbquery($sql);
		
		$data['is_closed'] = 't';
		$sql = "SELECT * FROM note_patient WHERE regpid = $regpid AND ptid = $ptid";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->getUpdateSql($rs, $data);
		if($ok) $ok = $base->dbQuery($sql);
		else {
			$base->db->rollBackTrans();
			die('DEBUG');
		}
    
    if($base->db->debug == true){
		$base->db->rollBackTrans();
		die('DEBUG');
	}else{
		$base->db->commitTrans();				
	}
    
    die("<script>
    alert('".$base->getLang('Confirm sukses')."');
    window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&jmid=".$jmid."&regpid=".$regpid."&".MYSID."');
    </script>");

  }
  
  
  function sub_medical_treatment_confirm_old($base)
  {
        $regpid = $this->get_var("regpid");
        $is_askes = $base->dbgetone("select is_patient_askes($regpid) as ASKES");
        $is_bill  = $base->dbgetone("select is_billable($regpid) as BILL");
        $pid      = $base->dbgetone('SELECT pid FROM regpatient WHERE regpid = '.$regpid);
        $sql1 = "SELECT a.ifirm_id, a.is_inpatient, a.fgid, a.current_dept_nr 
        FROM regpatient a WHERE a.regpid=$regpid";
        $rs1  = $base->dbquery($sql1);
        $is_rawin = $rs1->fields['is_inpatient'];
        $myifirm_id = $rs1->fields['ifirm_id'];
        
        $rec["regpid"]  = $this->get_var("regpid");
        $rec["bill_id"] = $this->get_var("pttid");
        $rec["description"] = $this->get_var("desc");
        $rec["doctor_id"]   = $this->get_var("doc_id");
        $rec["bphid"]  = 3;
        $rec["amount"] = $this->get_var("tarif");
        $rec["real_amount"] = $this->get_var("tarif");
        
        if($this->get_var("billid")=='') die('BELUM ADA TINDAKAN');
        
        $rs = $base->dbquery('SELECT b.cost_dr, b.sales_rs 
                              FROM poly_tdk_tarif b, patient_tindakan_list a 
                              WHERE a.pttid = b.pttid AND
                                    a.ptid = '.$this->get_var("billid"));
        
        $rec["cost_dr"]       = $rs->fields['cost_dr'];
        $rec["sales_rs"]      = $rs->fields['sales_rs'];
        $rec["cost_dr_orig"]  = $rs->fields['cost_dr'];
        $rec["sales_rs_orig"] = $rs->fields['sales_rs'];
        //die($rs->fields['cost_dr'].':'.$rs->fields['sales_rs']);
        
        $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$rec);
        $base->dbquery($sql);
        die("<script>window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
  }
  
  	function sub_searchTindakanParam($base) /*{{{*/
    {
		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $q = $this->get_var('q');
        $did = $this->get_var('did');

        $sql = "SELECT a.tdkname || ' <b>[ ' || x.subname || ' ]</b>' AS tdkname, a.ptiid, a.is_konsul, a.tdkcode
            	FROM poly_tdk_list a
            	INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
            	INNER JOIN (SELECT * FROM poly_tdk_sub b 
            		INNER JOIN department c ON c.did=b.did
					WHERE b.did=$did) x ON x.ptsid = c.ptsid
            	WHERE a.is_del IS FALSE AND LOWER(a.tdkcode||a.tdkname) LIKE LOWER('%$q%')
            	ORDER BY a.tdkname";
        $rs  = $base->dbQuery($sql);

        while (!$rs->EOF) {
        	$tarif_konsul = $base->dbGetOne("SELECT (sales_rs + cost_dr) as tarif FROM poly_tdk_tarif WHERE ptiid=".$rs->fields['ptiid']." AND hcid=0 AND fgid=1");

            if ($rs->fields['is_konsul'] == 't')
                echo ($rs->fields['tdkname'].' - Tarif. '.$this->format_money($base, $tarif_konsul).'|'.$rs->fields['ptiid'].'|'.$rs->fields['is_konsul']."\n");
            else
                echo ($rs->fields['tdkname'].'|'.$rs->fields['ptiid'].'|'.$rs->fields['is_konsul']."\n");

            $rs->moveNext();
        }

        die();
    } /*}}}*/
}
?>
