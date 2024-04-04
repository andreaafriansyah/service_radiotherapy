<?php
/**
  * @author Haekal <haekal@terakorp.com>  
  * Insert : 11 Juli 2007
*/
loadClass('dateparse');
class rehab_medik extends Patient
{
	var $modname = 'rehab_medik';
	
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else return $this->sub_rehab_medik_order($base);
	}/*}}}*/
	
	function sub_rehab_medik_order_soap($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('rehab_medik_order_soap.html');
		$tpl->defineDynamicBlock('row');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$d = new dateparse;
		
		//$base->db->debug=true;
		$sf = "SELECT a.*,b.*,c.name_real,d.name_formal,e.tdkname,b.is_subspecialist,
            (select nama from list_dokter_perawat where pid=b.doctor_id)as nama_dokter
	    , CASE WHEN a.is_inpatient='t' THEN
	           (CASE WHEN (a.ifirm_id IS NULL)  THEN g.tarif_tdk
	           ELSE g.tarif_tdk_p END)
	      ELSE
               (CASE WHEN (a.ifirm_id IS NULL)  THEN e.tdkprice
	           ELSE e.tdkprice_p END)
          END AS tarif
	    , e.ptiid, e.doctor_share, e.doctor_share_m, f.share_visite, b.is_subspecialist
						FROM regpatient a
							LEFT JOIN emp f ON (a.doctor_id=f.pid)
							INNER JOIN patient_tindakan b ON (a.regpid=b.regpid)
							INNER JOIN person c ON (a.pid=c.pid)
							INNER JOIN department d ON (a.current_dept_nr=d.did)
							INNER JOIN poly_tdk_list e ON (b.ptiid=e.ptiid)
							LEFT JOIN poly_tdk_tarif g ON (e.ptiid=g.ptiid AND g.hcid=a.req_hcid)
						WHERE a.regpid={$regpid} 
            ORDER BY b.tgl_tindakan";
		$rs = $base->dbquery($sf);
		
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sf);
		//$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) 
		{
			$tpl->assign(array(
				'row'=>'',
				'KET_4'=>$base->getlang('Data Masih Kosong'),
				));			
		} 
		else 
			$tpl->assign('KET_4','');
			
		
		while (!$rs->EOF)
		{
			$tindakan_pasien = '&nbsp;<a href="?mod=tindakan_pasien_inap&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">' .$rs->fields['tdkname'].' '.$vdep.'</a>';
			
			// subspecialist    
			if($rs->fields['is_subspecialist'] == 't') { 
				$persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
				$rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
				
				$class_subspecialist = 'spesialis';
			} else {
				$rs->fields['tarif'] = $rs->fields['tarif'];	
				$class_subspecialist = '';
			}
			
			// FOC
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			
			$tpl->assignDynamic('row',array(
				'tgl'	=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
				'tdk'	=> $tindakan_pasien,			
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	
		$tpl->assign(array(
			'Tanggal'=>$base->getlang('Tanggal'),
			'Tindakan'=>$base->getlang('Tindakan'),
			));
	
	
		$this->tpl=$tpl;
	}/*}}}*/
	
    
    function sub_rehab_medik_order($base)/*{{{*/
    {				
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
        //$base->db->debug = true;
		$tpl = $base->_get_tpl('rehab_medik_order2.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid    = $this->get_var('pid');
        $ttid   = $this->get_var('ttid',1);
        $doc_id = $this->get_var('doc_id');
        if($doc_id!=""){ 
            $ttid = $base->dbGetOne("SELECT ttid FROM person WHERE pid = $doc_id");					
        }
        if($ttid==""){
            $ttid = 1;
        }
        if($this->is_orderable($base,$regpid)==false)
        {
            $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
            $tpl->assign('VDISPLAY1',' style="display:none"');
            $tpl->assign('VDISPLAY2','');
        }
        else
        {
            $tpl->assign('VDISPLAY1','');
            $tpl->assign('VDISPLAY2',' style="display:none"');
        }		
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
		
		if($c_vr == 0)
		{
            $tpl->assign('VAR_P5',"window.close();");  
		}
		else
		{
			$tpl->assign('VAR_P5',"window.opener['frm_fisio'].location.replace('?mod=rehab_medik_order_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();");
		}
		
		$tpl->assign(array(
		'diagnosa_s' => $diagnosa_s,
		'diagnosa_o' => $diagnosa_o,
		'diagnosa_a' => $diagnosa_a,
		'diagnosa_p' => $diagnosa_p,
		'textarea_2' => $textarea_2,
		'bmi'        => $bmi,
		'bp'         => $bp,
		'pr'         => $pr,
		'regpid'     => $regpid,
		'pid'        => $pid,
		'c_vr'       => $c_vr,
		'weight'     => $weight,
		'height_2'   => $height_2,
		));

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
        $hcid = $rs->fields['hcid'];
		$fgid = $rs->fields['fgid'];
        if($fgid=="") $fgid = 1;
		$is_inpatient = $rs->fields['is_inpatient'];
        
        //nentuin hcid
       	if($rs->fields['current_bed_nr']!='')
    	{
        	if($rs->fields['req_hcid']!='')
                $curr_hcid = $rs->fields['req_hcid'];
            else
                $curr_hcid = $base->dbgetone("SELECT hcid FROM vhotel_allbed WHERE hbid = ".$rs->fields['current_bed_nr']);
    	}
        else
        {
            $curr_hcid = 0;
        }
        $is_inpatient = $rs->fields['is_inpatient'];
        
        //nentuin ref dokter
        $doc_id = $this->get_var('doc_id',$rs->fields['doctor_id']);
        
		//assign info
		$tpl->assign(array(
		'TITLE'			=>	$base->getLang('Rehab Medik'),
		'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
		'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
		'Tindakan_Rehab_Medik' => $base->getLang('TIndakan Rehab Medik'),
		'KODE_RADIO'	=>	$base->getLang('No Order'),
		'NM_RADIO'		=>	$base->getLang('Tgl Order'),
		'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
		'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
		'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
		'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
		'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
		'NAME_DOKTER'	=>	$name_dokter,
		'VREGPID'		=>	$rs->fields['regpid'],
		'TUTUP'			=>	$base->getLang('Tutup'),
		'SAVE'			=>	$base->getLang('Submit'),
		'VPID'			=>	$rs->fields['pid'],
		'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
		'REGPID'		=>	$regpid,
		'PID'			=>	$pid,
        'ifirm'		    =>	$rs->fields['ifirm_id'],
		'hcid_def'		=>	$curr_hcid,
		'Tidak Ada Tindakan'    => $base->getLang('Tidak Ada Tindakan'),
		'Apakah Anda Yakin?'    => $base->getLang('Apakah Anda Yakin'),
		'patient_tindakan_list' => 't',
        
        'NOCHECK'       => $base->getLang('Tindakan fisioterapi belum dipilih'),
		'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
		'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
		'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
		));
		
		$this->_fill_static_tindakan($base,$tpl);
		            
		$sql = "SELECT a.ptid, a.ptiid, a.tgl_tindakan, b.tdkname, COALESCE((x.amount + x.potongan),c.tarif_tdk) as tarif
					   , COALESCE(x.cost_dr,c.cost_dr) as cost_dr, d.class_name
                       , x.bill_id, x.amount + x.potongan + discount as tarif_bill, x.is_confirmed 
                       , a.doctor_id_k AS nama_dokter
				FROM rehab_medik_tindakan_list a
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN bill_patient_row x
                        ON (x.bill_id=a.ptid AND x.bphid=48) 
				WHERE a.regpid=$regpid";
		//echo "<pre>".$sql."</pre>";
		$rs = $base->dbquery($sql);

		
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) {
			$tpl->assign(array('row'=>'<tr><td colspan=12><i>'.$base->getLang('Belum Ada Data!').'</i></td></tr>','HAPUS'=>'','IS_TUB'=>''));			
		} else {
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		while (!$rs->EOF)
		{		
		    $nama_kelas = $rs->fields['class_name'];
			$tindakan_pasien = '<!--&nbsp;<a href="?mod=tindakan_pasien_inap&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">-->' .$rs->fields['tdkname'].' '.$vdep.'<!--</a>-->';
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			if($rs->fields['is_tub']=='t') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}
			
            if ($rs->fields["bill_id"])
            {
                $confm = "Confirmed";
                $tarif_bill = $rs->fields['tarif_bill'];
            }
            else
            {
                $confm = "Unconfirmed";
                $tarif_bill = $rs->fields['tarif'];
            }						
			$tpl->assignDynamic('row',array(
			'VDEL'		=> $rs->fields['ptid'],
			'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
			'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
			'ACT'		=> $tindakan_pasien,
			'VT'		=> $this->format_money($base,$tarif_bill),
			'JDK'		=> $this->format_money($base,$jdk),
			'JRS'		=> $this->format_money($base,$jrs),
			'VDOKTER'	=> ($rs->fields['nama_dokter']==0)?'-':$base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['nama_dokter']}"),
			//'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$rs->fields['dokter_id_k'],
			'VKELAS'	=> $nama_kelas,
			'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
			'TUB' 		=> ($rs->fields['is_tub']=='t')?'&nbsp;[ FOC ]':'',	
			'class'		=> $class_subspecialist,	
            'STATUS'    => $confm,		
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");
        $url = "?mod=rehab_medik_order&page=fisioterapi&regpid=$regpid&pid=$pid&doc_id='+this.value+'&".MYSID;
		$list_doc = $dok->getMenu2('doc_id',$doc_id,true,false,0,'class=textbox id="doctor_id" 
        onchange="window.location.replace(\''.$url.'\')"');		
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,			
		));
		
		$sqt = "SELECT tdkname,ptiid
				FROM poly_tdk_list a,poly_tdk_sub b
				where a.ptsid=b.ptsid and b.did=23
				ORDER BY LOWER(tdkname)
				";
		$rt = $base->dbQuery($sqt);
		if($rt->EOF) {
			$tpl->assign('rew','');
		}
        //echo "<pre>".$sqt."</pre>";
		while(!$rt->EOF) 
		{			
			$ptiid = $rt->fields['ptiid'];
            if($is_inpatient=='t'){
                $vclass = $this->_load_hotel_class($base,$ptiid,$curr_hcid);
            }else{
                $sql22  = "SELECT a.class_name,a.hcid 
                          FROM hotel_class a where a.hcid=0 AND a.is_delete is not true
                          ORDER BY a.urutan, a.class_name";
            	$rs22   = $base->dbquery($sql22);
            	$vclass = $rs22->getMenu2("hcid".$ptiid,$curr_hcid,false,false,0,'class=textbox id="cb_class"');
            }
			$tpl->assignDynamic('rew',array(
			'ID'		=>	$rt->fields['ptiid'],
			'VNAME'		=>	$rt->fields['tdkname'],
			'VCLASS' 	=> 	$vclass,
			));
			$tpl->parseConcatDynamic('rew');
			$rt->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/
    
    
	function sub_rehab_medik_order_old($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('rehab_medik_order.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid    = $this->get_var('pid');
        $ttid   = $this->get_var('ttid',1);
        $doc_id = $this->get_var('doc_id');
        if($doc_id!=""){ 
            $ttid = $base->dbGetOne("SELECT ttid FROM person WHERE pid = $doc_id");					
        }
        if($ttid==""){
            $ttid = 1;
        }
        //Disable form
        if($this->is_orderable($base,$regpid)==false)
        {
          $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
          $tpl->assign('VDISPLAY1',' style="display:none"');
          $tpl->assign('VDISPLAY2','');
        }
        else
        {
          $tpl->assign('VDISPLAY1','');
          $tpl->assign('VDISPLAY2',' style="display:none"');
        }		
		// ==== BEGIN TAMBAHAN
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
		
		if($c_vr == 0)
			$tpl->assign('VAR_P5',"window.close();");
		else
		{
			$tpl->assign('VAR_P5',"window.opener['frm_fisio'].location.replace('?mod=rehab_medik_order_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
		}
		
		$tpl->assign(array(
		'diagnosa_s'=>$diagnosa_s,
		'diagnosa_o'=>$diagnosa_o,
		'diagnosa_a'=>$diagnosa_a,
		'diagnosa_p'=>$diagnosa_p,
		'textarea_2'=>$textarea_2,
		'bmi'=>$bmi,
		'bp'=>$bp,
		'pr'=>$pr,
		'regpid'=>$regpid,
		'pid'=>$pid,
		'c_vr'=>$c_vr,
		'weight'=>$weight,
		'height_2'=>$height_2,
		));
		
		// === END TAMBAHAN
						
		//sql info	
		$sql  = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
					(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
					(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
					(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id ) AS nama_dokter 
					,a.is_inpatient
					,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
					,(SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
                    , c.fgid
				FROM regpatient a LEFT JOIN insurance_firm c ON (a.ifirm_id = c.ifirm_id) ,person b  
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
                
        
		$rs   = $base->dbquery($sql);
        $hcid = $rs->fields['hcid'];
		$fgid = $rs->fields['fgid'];
        if($fgid=="") $fgid = 1;
		$is_inpatient = $rs->fields['is_inpatient'];
		if($rs->fields['referrer_dr']=='Dokter BRAWIJAYA')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr'])."(Sariasih)";
		}
		elseif($rs->fields['referrer_dr']=='Dari Luar')
		{
			$name_dokter = $rs->fields['referrer_name']."(Dari Luar)"; 
		}
		elseif($rs->fields['doctor_id']!='')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$ruang = $this->_get_dept_name($base,$rs->fields['current_dept_nr']); 
		}
		else
		{
			$name_dokter = $rs->fields['referrer_dr'];
			$ruang = "";
		}
		//assign info
		$tpl->assign(array(
		'TITLE'			=>	$base->getLang('Rehab Medik'),
		'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
		'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
		'Tindakan_Rehab_Medik' => $base->getLang('TIndakan Rehab Medik'),
		'KODE_RADIO'	=>	$base->getLang('No Order'),
		'NM_RADIO'		=>	$base->getLang('Tgl Order'),
		'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
		'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
		'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
		'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
		'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
		'NAME_DOKTER'	=>	$name_dokter,
		'VREGPID'		=>	$rs->fields['regpid'],
		'TUTUP'			=>	$base->getLang('Tutup'),
		'SAVE'			=>	$base->getLang('Submit'),
		'VPID'			=>	$rs->fields['pid'],
		'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
		'REGPID'		=>	$regpid,
		'PID'			=>	$pid,
		'Tidak Ada Tindakan'    => $base->getLang('Tidak Ada Tindakan'),
		'Apakah Anda Yakin?'    => $base->getLang('Apakah Anda Yakin'),
		'patient_tindakan_list' => 't',
		));
		
		$this->_fill_static_tindakan($base,$tpl);
		            
		$sql = "SELECT a.ptid, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
					   , c.cost_dr, d.class_name
                       , x.bill_id, x.amount + x.potongan + discount as tarif_bill, x.is_confirmed 
                       , (SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id_k ) AS nama_dokter
				FROM patient_tindakan_list a
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN bill_patient_row x
                        ON (x.bill_id=a.ptid AND x.bphid=3) 
				WHERE a.regpid=$regpid";
		//echo "<pre>".$sql."</pre>";
		$rs = $base->dbquery($sql);

		
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) {
			$tpl->assign(array('row'=>'<tr><td colspan=12><i>'.$base->getLang('Belum Ada Data!').'</i></td></tr>','HAPUS'=>'','IS_TUB'=>''));			
		} else {
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		while (!$rs->EOF)
		{		
		    $nama_kelas = $rs->fields['class_name'];
			$tindakan_pasien = '<!--&nbsp;<a href="?mod=tindakan_pasien_inap&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">-->' .$rs->fields['tdkname'].' '.$vdep.'<!--</a>-->';
			
			// subspecialist    
			/*if($rs->fields['is_subspecialist'] == 't') { 
				$persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
				$rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
				
				$class_subspecialist = 'spesialis';
			} else {
				$rs->fields['tarif'] = $rs->fields['tarif'];	
				$class_subspecialist = '';
			}*/
			
			// FOC
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			if($rs->fields['is_tub']=='t') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}
			
            
            if ($rs->fields["bill_id"])
            {
                $confm = "Confirmed";
                $tarif_bill = $rs->fields['tarif_bill'];
            }
            else
            {
                $confm = "Unconfirmed";
                $tarif_bill = $rs->fields['tarif'];
            }

            
            
			//$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"".$base->getLang('Standar')."";
									
			$tpl->assignDynamic('row',array(
			'VDEL'		=> $rs->fields['ptid'],
			'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
			'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
			'ACT'		=> $tindakan_pasien,
			'VT'		=> $this->format_money($base,$tarif_bill),
			'JDK'		=> $this->format_money($base,$jdk),
			'JRS'		=> $this->format_money($base,$jrs),
			'VDOKTER'	=> ($rs->fields['nama_dokter']=='')?'-':$rs->fields['nama_dokter'],
			'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$rs->fields['dokter_id_k'],
			'VKELAS'	=> $nama_kelas,
			'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
			'TUB' 		=> ($rs->fields['is_tub']=='t')?'&nbsp;[ FOC ]':'',	
			'class'		=> $class_subspecialist,	
            'STATUS'    => $confm,		
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");
        $url = "?mod=rehab_medik_order&page=fisioterapi&regpid=$regpid&pid=$pid&doc_id='+this.value+'&".MYSID;
		$list_doc = $dok->getMenu2('doc_id',$doc_id,true,false,0,'class=textbox 
        onchange="window.location.replace(\''.$url.'\')"');		
						
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,			
		));
		
		$sqt = "SELECT tdkname,ptiid
				FROM poly_tdk_list a,poly_tdk_sub b
				where a.ptsid=b.ptsid and b.did=23
				ORDER BY LOWER(tdkname)
				";
		$rt = $base->dbQuery($sqt);
		if($rt->EOF) {
			$tpl->assign('rew','');
		}

		while(!$rt->EOF) 
		{			
			// list kelas
			/*$sqk = "SELECT a.class_name as class_name,b.pttid as pttid 
                    FROM hotel_class a,poly_tdk_tarif b 
                    WHERE a.hcid=b.hcid AND b.ptiid=".$rt->fields['ptiid']." 
                        AND b.fgid = $fgid
                        AND b.ttid = $ttid
                        AND b.tarif_tdk !='0' order by pttid  ";
			$rk = $base->dbquery($sqk);			
		    if (!$rk->EOF){
				if($pttid == 0) $pttid='-1';
				$kls = $rk->getMenu2('pttid',$pttid,true,false,0,'class=textbox');
			}else{
				$kls  = "<select name=\"pttid\" class=textbox>";
				$kls .= "<option></option><option selected value=''>Standar</option>";
				$kls .= "</select>";
			}
			*/
			
		/*	if(@intval($hcid)=='0')
			{		
				$sql = "SELECT a.class_name as class_name, max(b.pttid) as pttid
                        FROM hotel_class a,poly_tdk_tarif b 
                        WHERE b.fgid=$fgid 
                              AND a.hcid=b.hcid AND b.ptiid='{$rt->fields['ptiid']}' 
                              AND b.hcid='0' AND b.tarif_tdk !='0'
                        group by a.class_name 
                        order by pttid  ";
			}
			else
			{*/
				$sql = "SELECT a.class_name as class_name,max(b.pttid) as pttid 
                        FROM hotel_class a,poly_tdk_tarif b 
                        WHERE  b.fgid=$fgid AND a.hcid=b.hcid 
                               AND b.ptiid='{$rt->fields['ptiid']}' 
                               AND b.ttid = $ttid
                               AND b.tarif_tdk !='0' 
                        group by a.class_name
                        order by pttid  ";
			//}
			$rs2 = $base->dbquery($sql);						
			
			if (!$rs2->EOF)
			{
				if($is_inpatient=='t')
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("SELECT max(b.pttid) as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE b.fgid=$fgid 
                                                AND a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' 
                                                AND b.tarif_tdk !='0' 
												AND b.hcid=".$rs->fields['hcid']."
										");
				}
				else
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("	SELECT  max(b.pttid) as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE 	b.fgid=$fgid 
                                                    AND a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' 
                                                    AND b.tarif_tdk !='0' 
													AND b.hcid=".$rs->fields['hcid']."
										");
				
				}
                //print_r($pttid."A");
				if($pttid == 0) $pttid='-1';
				$kls = $rs2->getMenu2('pttid['.$rt->fields['ptiid'].']',$pttid,false,false,0,'class=textbox');
			}
			else
			{
				$kls  = "<select name=\"pttid\" class=\"textbox\" disabled>";
				$kls .= "<option></option><option selected value=''>".$base->getLang('Belum Ada Tarif')."</option>";
				$kls .= "</select>";
			}
			
			$tpl->assignDynamic('rew',array(
				'ID'		=>	$rt->fields['ptiid'],
				'VNAME'		=>	$rt->fields['tdkname'],
				'VCLASS' 	=> 	$kls
				));
				
			$tpl->parseConcatDynamic('rew');
			$rt->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_rehab_medik_order_soap_outpatient($base)/*{{{*/
	{				
		//$base->db->debug = true;
		// 110681
		$tpl = $base->_get_tpl('rehab_medik_order_soap_outpatient2.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');					
		$temp_now=$this->get_var('temp_now',0);
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
		if($regpid==0 || $regpid=='')
                {
                        die("<h3><center><br><br><font color=red><b>".$this->error_message($base,4)."<BR></b></font><br><br></center></h3>");
                }		
		//print $temp_now . '<br>';
		if($this->is_orderable($base,$regpid)==false)
		{
			$tpl->assign('VDISPLAY','none');
			$tpl->assign("VMSG","<h1><center><br><br><font color=red>".$this->error_message($base,1)."<BR></font><br><br></center></h1>");
		}
		else
		{
			$tpl->assign("VMSG","");
		}
		
		// ==== BEGIN TAMBAHAN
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
		
		if($c_vr==0)
			$tpl->assign('VAR_P5',"window.close();");
		else
		{
			$tpl->assign('VAR_P5',"window.opener['frm_fisio'].location.replace('?mod=rehab_medik_order_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
		
			
		}
		
		
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'c_vr'=>$c_vr,
			'weight'=>$weight,
			'height_2'=>$height_2,
			'temp_now'=>$temp_now,
			));
			
		
		
		// === END TAMBAHAN
						
		//sql info	
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
					(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
					(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
					a.doctor_id AS nama_dokter 
					,a.is_inpatient
					,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
					, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$hcid = $rs->fields['hcid'];
		$is_inpatient = $rs->fields['is_inpatient'];
		if($rs->fields['referrer_dr']=='Dokter BRAWIJAYA')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr'])."(Sariasih)";
		}
		elseif($rs->fields['referrer_dr']=='Dari Luar')
		{
			$name_dokter = $rs->fields['referrer_name']."(Dari Luar)"; 
		}
		elseif($rs->fields['doctor_id']!='')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$ruang = $this->_get_dept_name($base,$rs->fields['current_dept_nr']); 
		}
		else
		{
			$name_dokter = $rs->fields['referrer_dr'];
			$ruang = "";
		}
		//assign info
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Rehab Medik'),
					'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
					'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
					'Tindakan_Rehab_Medik'=>$base->getLang('TIndakan Rehab Medik'),
					'KODE_RADIO'	=>	$base->getLang('No Order'),
					'DIAGNOSA PERTAMA'=>$base->getLang('Diagnosa Pertama'), 
					'NM_RADIO'		=>	$base->getLang('Tgl Order'),
					'TARIF'			=>  $base->getLang('Tarif'),
					'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
					'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
					'NAME_DOKTER'	=>	$name_dokter,
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'SAVE'			=>	$base->getLang('Submit'),
					'VPID'			=>	$rs->fields['pid'],
					'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
					'REGPID'		=>	$regpid,
					'PID'			=>	$pid,
					'Tidak Ada Tindakan'	=>	$base->getLang('Tidak Ada Tindakan'),
					'Apakah Anda Yakin?'=>$base->getLang('Apakah Anda Yakin'),
					));
		
		$this->_fill_static_tindakan($base,$tpl);
		
		//$base->db->debug=true;
		$sql = "SELECT a.*,b.*,c.name_real,d.name_formal,e.tdkname,b.is_subspecialist,
             CASE WHEN a.is_inpatient='t' THEN
	           (CASE WHEN (a.ifirm_id IS NULL)  THEN g.tarif_tdk
	           ELSE g.tarif_tdk_p END)
	      ELSE
               (CASE WHEN (a.ifirm_id IS NULL)  THEN e.tdkprice
	           ELSE e.tdkprice_p END)
          END AS tarif
	    , e.ptiid, e.doctor_share, e.doctor_share_m, f.share_visite, b.is_subspecialist
						FROM regpatient a
							LEFT JOIN emp f ON (a.doctor_id=f.pid)
							INNER JOIN patient_tindakan_list b ON (a.regpid=b.regpid)
							INNER JOIN person c ON (a.pid=c.pid)
							INNER JOIN department d ON (a.current_dept_nr=d.did)
							INNER JOIN poly_tdk_list e ON (b.ptiid=e.ptiid)
							LEFT JOIN poly_tdk_tarif g ON (e.ptiid=g.ptiid AND g.hcid=a.req_hcid)
						WHERE a.regpid={$regpid} 
            ORDER BY b.tgl_tindakan";
		$rs = $base->dbquery($sql);
		
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) {
			$tpl->assign(array('row'=>'','HAPUS'=>'','IS_TUB'=>''));			
		} else {
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		
		while (!$rs->EOF)
		{
			$tindakan_pasien = '&nbsp;<a href="?mod=tindakan_pasien_inap&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">' .$rs->fields['tdkname'].' '.$vdep.'</a>';
			
			// subspecialist    
			if($rs->fields['is_subspecialist'] == 't') { 
				$persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
				$rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
				
				$class_subspecialist = 'spesialis';
			} else {
				$rs->fields['tarif'] = $rs->fields['tarif'];	
				$class_subspecialist = '';
			}
			
			// FOC
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			if($rs->fields['is_tub']=='t') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}
			
			$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"".$base->getLang('Standar')."";
									
			$tpl->assignDynamic('row',array(
				'VDEL'		=> $rs->fields['ptid'],
				'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
				'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
				'ACT'		=> $tindakan_pasien,
				'VDIAGNOSA' => $rs->fields['diagnosa'],
				'VTARIF'		=> $this->format_money($base,$rs->fields['tarif']),
				'JDK'		=> $this->format_money($base,$jdk),
				'JRS'		=> $this->format_money($base,$jrs),
				'VDOKTER'	=> ($rs->fields['nama_dokter']==0 or $rs->fields['nama_dokter']=='')?'-':$base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['nama_dokter']}"),
				'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$rs->fields['dokter_id_k'],
				'VKELAS'	=> $nama_kelas,
				'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
				'TUB' 		=> ($rs->fields['is_tub']=='t')?'&nbsp;[ FOC ]':'',	
				'class'		=> $class_subspecialist,			
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");
		$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');		
						
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,			
		));
		
		$sqt = "SELECT tdkname,ptiid
				FROM poly_tdk_list a,poly_tdk_sub b
				where a.ptsid=b.ptsid and b.did=23
				ORDER BY LOWER(tdkname)
				";
		$rt = $base->dbQuery($sqt);
		if($rt->EOF) {
			$tpl->assign('rew','');
		}
		
		while(!$rt->EOF) {			
			// list kelas
			$sqk = "(SELECT '".$base->getLang('Standar')."' as class_name,-1 as pttid) UNION SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid=".$rt->fields['ptiid']." AND b.tarif_tdk !='0' order by pttid  ";
			$rk = $base->dbquery($sqk);			
			if (!$rk->EOF){
				if($is_inpatient=='t')
				{
					$hcid = @intval($hcid);
					$pttid = $base->dbGetOne("SELECT b.pttid as pttid FROM hotel_class a, poly_tdk_tarif b WHERE 	a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.tarif_tdk !='0' AND b.hcid=".$hcid);
				}
				if($pttid == 0) $pttid='-1';
				$kls = $rk->getMenu2('pttid',$pttid,true,false,0,'class=textbox');
			}else{
				$kls  = "<select name=\"pttid\" class=textbox>";
				$kls .= "<option></option><option selected value=''>Standar</option>";
				$kls .= "</select>";
			}
			
			
			if(@intval($hcid)=='0')
			{		
				$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='{$rt->fields['ptiid']}' AND b.hcid='0' AND b.tarif_tdk !='0' order by pttid  ";
			}
			else
			{
				$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='{$rt->fields['ptiid']}' AND b.hcid!='0' AND b.tarif_tdk !='0' order by pttid  ";
			}
			$rs2 = $base->dbquery($sql);						
			
			if (!$rs2->EOF)
			{
				if($is_inpatient=='t')
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("SELECT b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' AND b.tarif_tdk !='0' 
												AND b.hcid=".$rs->fields['hcid']."
										");
				}
				else
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("	SELECT 	b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE 	a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' AND b.tarif_tdk !='0' 
													AND b.hcid=".$rs->fields['hcid']."
										");
				
				}
				if($pttid == 0) $pttid='-1';
				$kls = $rs2->getMenu2('pttid['.$rt->fields['ptiid'].']',$pttid,true,false,0,'class=textbox');
			}
			else
			{
				$kls  = "<select name=\"pttid\" class=\"textbox\" disabled>";
				$kls .= "<option></option><option selected value=''>".$base->getLang('Belum Ada Tarif')."</option>";
				$kls .= "</select>";
			}
			
			$tpl->assignDynamic('rew',array(
				'ID'		=>	$rt->fields['ptiid'],
				'VNAME'		=>	$rt->fields['tdkname'],
				'VCLASS' 	=> 	$kls
				));
				
			$tpl->parseConcatDynamic('rew');
			$rt->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_rehab_medik_act($base)/*{{{*/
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
            die('<script language="javascript">	alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI ATAU BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
            window.location.replace(\'?mod=rehab_medik_order&page=fisioterapi&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
            </script>');
		}
        
        //nyari tm
        $tm  = $this->get_var('tgl1').' '.$this->get_var('waktu');
        $sql = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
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
		$rec['doctor_id_k']	= $doctor_id;
        $rec['tgl_tindakan']= $tm;
	    $rec['diagnosa']    = $this->get_var('diagnosa');
			
		$sql = 'SELECT * FROM note_patient WHERE 1=2';
		$rd  = $base->dbQuery($sql);
        
		$sqli = array();
		foreach($ptiid as $k => $v)
		{
            $rec['ptiid'] = $v;
            $hcid = $this->get_var('hcid'.$v);
            $tdkname = $base->dbgetone('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$v);
            			
            $check_sql = "SELECT pttid,tarif_tdk FROM poly_tdk_tarif 
            WHERE hcid=$hcid  AND fgid=$fgid AND ttid=$ttid AND ptiid = $v";
            $check_rs  = $base->dbquery($check_sql);
            $tarifnya  = $check_rs->fields['tarif_tdk'];
            
            if(($tarifnya==null)||($tarifnya<1)){
                if($fgid=="1"){
                    die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
                    window.location.replace(\'?mod=rehab_medik_order&page=fisioterapi&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
                    </script>');
                }else{
                    $check_sql = "SELECT pttid,tarif_tdk FROM poly_tdk_tarif 
                    WHERE hcid=$hcid  AND fgid=1 AND ttid=$ttid AND ptiid = $v";
                    $check_rs  = $base->dbquery($check_sql);
                    $tarifnya  = $check_rs->fields['tarif_tdk'];
                    if(($tarifnya==null)||($tarifnya<1)){
                        die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
                        window.location.replace(\'?mod=rehab_medik_order&page=fisioterapi&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
                        </script>');
                    }
                }
            } 
            $pttid_new = $check_rs->fields['pttid'];   
            $rec['pttid'] = $pttid_new;			
            $rec['ptid']  = $base->dbGetOne("select nextval('patient_tindakan_ptid_seq')");
						$sqli[] = $base->db->getInsertSQL($rs,$rec);				
						
						//insert into note_patient
						$data['pid'] = $pid;
						$data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
						$data['src'] = 'Tindakan';
						
						$data['description'] = 'Tindakan ' . $tdkname;
						$data['regpid'] = $regpid;
						$data['ptid'] = $rec['ptid'];
									
						$sqli[] = $base->db->getInsertSql($rd, $data);
		}
                        
		//jang med order		
		$sqc = "select jmid from jangmed_order where did=(SELECT did FROM department WHERE dept_code='rehab') AND regpid=".$regpid;
		$rc = $base->dbQuery($sqc);
		if($rc->EOF) {
			$rec['status']	 = 'f';
			$rec['did']		 = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
			//$rec['diagnosa'] = $this->get_var('diagnosa');
			$sql	= "select * from jangmed_order where jmid = -1";
			$rs		= $base->dbquery($sql);
			$sqli[]	= $base->db->getInsertSql($rs,$rec);
		}      
		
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
        
        // 2007
		if($temp_soap==0)
		{
            die('<script language="javascript">
            window.location.replace(\'?mod=rehab_medik_order&c_vr='.$c_vr.'&diagnosa_s='.$diagnosa_s.'&diagnosa_o='.$diagnosa_o.'&diagnosa_a='.$diagnosa_a.'&diagnosa_p='.$diagnosa_p.'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
            </script>');
		}
		else
		{
			die('<script language="javascript">
			window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$c_vr.'&diagnosa_s='.$diagnosa_s.'&diagnosa_o='.$diagnosa_o.'&diagnosa_a='.$diagnosa_a.'&diagnosa_p='.$diagnosa_p.'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
			</script>');		
		}
		
	}/*}}}*/
	
    
	function sub_rehab_medik_act_old($base)/*{{{*/
	{
	    $base->db->debug = true;
        $docter_id = $this->get_var('doc_id');
        if($docter_id=="") die('<script language="javascript">alert(\''.$base->getLang('Dokter harus dipilih!').'\');javascript:history.back();</script>');
		$rec = $this->P;		
		$rec['regpid'] 		= $this->get_var('regpid');
		$rec['pid']			= $this->get_var('pid');
		$ptiid				= $this->get_var('ptiid');
		$rec['create_id'] 	= $_SESSION['userdata']->pid;
		$rec['modify_id'] 	= $_SESSION['userdata']->pid;
		$rec['is_subspecialist'] = $this->get_var('is_subspecialist','f');
		$rec['doctor_id_k']	= $rec['doc_id'];
		$pttid              = $rec['pttid'];
		$temp_soap          = $this->get_var('temp_soap',0);

		// === BEGIN TAMBAHAN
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
		$regpid     = $this->get_var('regpid');
		$pid        = $this->get_var('pid');
	
            //============================ BEGIN CEK TARIF =========================== //	
            if ($this->get_admit_type($base,$regpid) == 0)
            {
                $sql_cek=
                "SELECT F.fgid, D.hcid
                FROM regpatient A LEFT JOIN insurance_firm F ON (A.ifirm_id = F.ifirm_id), 
                     hotel_bed B, hotel_room C, hotel_class D
                WHERE A.regpid='$regpid' AND A.pid='$pid' AND
                  A.current_bed_nr = B.hbid AND
                  B.hrid = C.hrid AND
                  C.hcid = D.hcid"; 
			}
            else
            {
                $sql_cek=
                "SELECT F.fgid, '0' as hcid
                FROM regpatient A LEFT JOIN insurance_firm F ON (A.ifirm_id = F.ifirm_id)
                WHERE A.regpid='$regpid' AND A.pid='$pid'";
            }
            $fgid = $base->dbquery($sql_cek);
            $ttid = $base->dbGetOne("SELECT a.ttid FROM person a WHERE a.is_doctor='t' AND a.pid='$docter_id'");
            if($ttid==""){ 
                $ttid = 1;
                //die('<script language="javascript">alert(\''.$base->getLang('Dokter tidak mempunyai tipe tarif').'\');javascript:history.back();); 
            }
              
			$rs_fgid=$fgid->fields['fgid'];
			$rs_hcid=$fgid->fields['hcid'];
			if($rs_fgid=='') $rs_fgid = 1;
            
			if($rs_hcid==NULL)
            	die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif untuk kelas ini').'\');javascript:history.back();</script>');
            else
				$rs_hcid2 = $rs_hcid;
                
            $sqlnya = "";    
			foreach($ptiid as $k => $v)
		    {
                $pttidnya = $pttid[$k];
    			$ptiidnya = $v;
                
                //nama tindakan
                $nama_tindakan = $base->dbGetone("SELECT tdkname FROM poly_tdk_list where ptiid=$ptiidnya");	
                //nama group
                $nama_group = $base->dbGetone("SELECT fgname FROM firm_group where fgid=$rs_fgid");	
                //nama kelas
                $ttdoc = $base->dbGetone("SELECT ttname FROM tariff_type where ttid=$ttid");
                //kelasnya
                $kelasnya = $base->dbGetone("SELECT class_name FROM hotel_class WHERE
                hcid in (select d.hcid from poly_tdk_tarif d where  d.pttid = $pttidnya)");
        
				$check_sql = "select d.tarif_tdk from poly_tdk_tarif d 
                where  d.pttid = $pttidnya";
                $cs = $base->dbGetone($check_sql);
                if($cs<1){
					die('<script language="javascript">alert(\''.$base->getLang('Tarif '.$nama_tindakan.' untuk group '.$nama_group.' dan tipe tarif dokter '.$ttdoc.' dan kelas '.$kelasnya.' bernilai nol.\nSilahkan setting tarif dahulu').'\');
                    javascript:history.back();</script>');
                    //window.location.replace(\'?mod='.$asalmod.'&from='.$string_a.'&regpid='.$regpid_parent.'&pid='.$pid.'\');');
				} 
			}	
		// ============================ END CEK TARIF =========================== //
        //print_r($check_sql);
        //exit();
		// === END TAMBAHAN
		$tm   = $this->get_var('tgl1');//$this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');		
		$sqli = array();
		foreach($ptiid as $k => $v)
		{
			$sql = "SELECT * FROM patient_tindakan_list WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$tm  = $rs->UserTimeStamp($tm);
			if ($tm == '') $tm = date('Y-m-d H:i',time());
			$rec['ptid']         = $base->dbGetOne("select nextval('patient_tindakan_ptid_seq')");
			$rec['pttid'] 		 = $pttid[$k];
			$rec['tgl_tindakan'] = $tm;
			$rec['ptiid'] 		 = $v;
			$sqli[] = $base->db->getInsertSQL($rs,$rec);				
		}
		// jangmed order		
		$sqc = "select jmid from jangmed_order where did=(SELECT did FROM department WHERE dept_code='rehab') AND regpid=".$this->get_var('regpid');
		$rc = $base->dbQuery($sqc);
		if($rc->EOF) {
			$rec['status']		= 'f';
			$rec['did']			= $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
			$rec['diagnosa']	= $this->get_var('diagnosa');
		  
			$sql	= "select * from jangmed_order where jmid = -1";
			$rs		= $base->dbquery($sql);
			$sqli[]	= $base->db->getInsertSql($rs,$rec);
		}      
		// jangmed order
		
		// start transaksi
		$base->db->debug = false; # DEBUG
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v) {
			$ok = $base->dbQuery($v);
			if(!$ok) break;
		}
		//$base->db->rollBackTrans();
		//		die("Insert Failed...");				
		if(!$ok || $base->db->debug) {
				$base->db->rollBackTrans();
				die("Insert Failed...");
		} else {
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		#die();
		
		// 2007
		if($temp_soap==0)
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
			</script>');
	
		}
		else
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
			</script>');		
		}
		
	}/*}}}*/
	
	function sub_del_tindakan($base)/*{{{*/
	{			

		$regpid = @intval($this->get_var('regpid'));
		$pid		= @intval($this->get_var('pid'));
		$del		= $this->get_var('del');
		$tin		= '';
		$now_pid 	= $_SESSION['userdata']->pid;
		$is_tub 	= $this->get_var('vis_tub');
  		$temp_soap  = $this->get_var('temp_soap',0);
		$patient_tindakan_list 	= $this->get_var('patient_tindakan_list');		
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
					$bill=$base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE regpid='{$regpid}' AND bphid='3' AND bill_id='{$del[$k]}'");			
					if($bill=='')
					{
						$create_id = $base->dbGetOne("SELECT create_id FROM patient_tindakan WHERE ptid=".$del[$k]);												
						if($patient_tindakan_list=='t') $sql="delete from patient_tindakan_list where ptid='".$del[$k]."'";
						else $sql="delete from patient_tindakan where ptid='".$del[$k]."'";
						$rs = $base->dbquery($sql);
					}
					else
					{
						$tin .='- '.$base->dbGetOne("SELECT b.tdkname FROM patient_tindakan a,poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.ptid='".$del[$k]."'")."\\n";
					}
				}
				
				if($patient_tindakan_list==NULL) 
				{
					$sqj = "select ptid from patient_tindakan where regpid=".$regpid;
					$rj = $base->dbQuery($sqj);
					if($rj->EOF) 
					{
						$sql = "delete from jangmed_order where did=(SELECT did FROM department WHERE dept_code='rehab') AND regpid=".$regpid;
						$base->dbQuery($sql);
					}
				}
			} else { // perlakuan untuk tindakan yang pakai tub
				foreach($del as $k=>$v)
				{
					$sqc = "select is_tub from patient_tindakan where ptid=".$del[$k];
					$rc = $base->dbGetOne($sqc);
					$is_tub = ($rc=='t')?'f':'t';
					$sql = "update patient_tindakan set is_tub = '".$is_tub."' where ptid=".$del[$k];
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
						window.location.replace(\'?mod=rehab_medik_order&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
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
				window.location.replace(\'?mod=rehab_medik_order&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
			</script>');
  		}
		else
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
			</script>');
		
		}
		
		
  }/*}}}*/
	
	//==============================static==============================//
	function _fill_static_tindakan($base,&$tpl)/*{{{*/
	{
		//$cury = date('Y',time());
		//$sy = $cury-1;
		//$ey = $cury+1;
        $start	= $this->get_var('tgl1',date('d-m-Y'));
		
		$tpl->assign(array(
			'FROM'			=> $this->get_var('from'), //
			'NO_REG'  		=> $base->getLang('No Registrasi'), //
			'NAME_PATIENT'  => $base->getLang('Nama Pasien'), //
			'NO_RM'  		=> $base->getLang('No. Rekam Medis'), //
			'TANGGAL'  		=> $base->getLang('Tanggal'), //
			'CLASS'  		=> $base->getLang('Kelas'), //
			'WAKTU'  		=> $base->getLang('jam'), //
			'TINDAKAN'  	=> $base->getLang('Tindakan'), //
			'CATATAN'  		=> $base->getLang('Catatan'), //
			'DEPT'			=> $base->getLang('Departemen'),
			'SPLC'			=> $base->getLang('Subspecialist'), //			
			'Tarif'			=> $base->getLang('Tarif'), //
			'Jasa_Medik'	=> $base->getLang('Jasa Medik'), //
			'Dokter'		=> $base->getLang('Dokter'), //
			'Rumah_Sakit'	=> $base->getLang('Rumah Sakit'), //
			'Dokter_/_Perawat'	=> $base->getLang('Dokter')." / ".$base->getLang('Perawat')."", //
			'Dokter_Konsulen'	=> $base->getLang('Dokter Konsulen'), //	
			'Tanggal'			=> $base->getLang('Tanggal'), //
			//'DATENOW'  			=> dateparse::get_combo_option_date(date('d',time())),
			//'MONTHNOW'  		=> dateparse::get_combo_option_month(date('m',time())),
			//'YEARNOW'  			=> dateparse::get_combo_option_year($cury,$sy,$ey),
            'tgl1'               => $start,
			'TIMENOW'  			=> date('H:i',time()),
			'Kelas'				=> $base->getLang('Kelas'),
			'SID'				=> MYSID
		));
	}/*}}}*/
    
    function _load_hotel_class($base,$ptiid,$hcid="")/*{{{*/
    {
        if(($ptiid==null)||($ptiid=="")){ return "Parameter ptiid null, combo error"; }
        $sql  = "SELECT a.class_name,a.hcid 
                FROM hotel_class a WHERE a.is_delete is not true AND a.hcid!='0'
                ORDER BY a.urutan, a.class_name ";
    	$rs2  = $base->dbquery($sql);
    	$kls  = $rs2->getMenu2("hcid".$ptiid,$hcid,false,false,0,'class=textbox id="cb_class"');
    	return $kls;
    }/*}}}*/
	
	
	//rehab rasa hemodialisa
	function sub_rehab_medik_order_dev($base)/*{{{*/
    {
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
        #if($_SESSION['userdata']->pid=='1')  $base->db->debug = true;
		$tpl = $base->_get_tpl('rehab_medik_order_dev.html');
		$tpl->defineDynamicBlock(array('row','rew','rowlanjut'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
        
        //Disable form
        //if($this->is_orderable($base,$regpid)==false)
		$cek_bill = $base->dbGetOne("SELECT count(bpid) from bill_patient_row where regpid=".$regpid." and bphid=48 ");
		if($cek_bill>0)
        {
          $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
          $tpl->assign('VDISPLAY1',' style="display:none"');
          $tpl->assign('VDISPLAY2','');
        }
        else
        {
          $tpl->assign('VDISPLAY1','');
          $tpl->assign('VDISPLAY2',' style="display:none"');
        }		
		// ==== BEGIN TAMBAHAN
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
		
		if($c_vr==0)
			$tpl->assign('VAR_P5',"window.close();");
		else
		{
			$tpl->assign('VAR_P5',"window.opener['frm_fisio'].location.replace('?mod=rehab_medik_order_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
		}
		
		$tpl->assign(array(
		'diagnosa_s'=>$diagnosa_s,
		'diagnosa_o'=>$diagnosa_o,
		'diagnosa_a'=>$diagnosa_a,
		'diagnosa_p'=>$diagnosa_p,
		'textarea_2'=>$textarea_2,
		'bmi'=>$bmi,
		'bp'=>$bp,
		'pr'=>$pr,
		'regpid'=>$regpid,
		'pid'=>$pid,
		'c_vr'=>$c_vr,
		'weight'=>$weight,
		'height_2'=>$height_2,
		));
					
		// === END TAMBAHAN

		//cv 101114 cek FRC bukan?
        	$cek_frc = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE current_dept_nr = (SELECT x.data FROM configs_rs x WHERE x.confname='did_frc' )::integer AND regpid='".$regpid."' "); 
     
						
		//sql info	
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,a.current_bed_nr,req_hcid,
						(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
						(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
						(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
						,a.is_inpatient
						,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
						, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
						, coalesce(c.fgid,1) as patfgid,
						a.current_dept_nr
				FROM regpatient a LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id , person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$hcid = $rs->fields['current_bed_nr'];
		$did = $rs->fields['current_dept_nr'];
		$fgid = $rs->fields['patfgid'];
		
		$hcid = $this->get_patient_default_hcid($base,$regpid);	
		if($hcid=='') $hcid=0;
		
		$is_inpatient = $rs->fields['is_inpatient'];
		if($rs->fields['referrer_dr']=='Dokter BRAWIJAYA')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr'])."(Sariasih)";
		}
		elseif($rs->fields['referrer_dr']=='Dari Luar')
		{
			$name_dokter = $rs->fields['referrer_name']."(Dari Luar)"; 
		}
		elseif($rs->fields['doctor_id']!='')
		{
			//($rs->fields['doctor_id']==0) or ($rs->fields['doctor_id']=='')?'-':$this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$ruang = $this->_get_dept_name($base,$rs->fields['current_dept_nr']); 
		}
		else
		{
			$name_dokter = $rs->fields['referrer_dr'];
			$ruang = "";
		}
		
		//assign info
		$tpl->assign(array(
		'LANJUTAN'		=>	$base->getLang('Lanjutan'),
		'PAKET'			=>	$base->getLang('Paket'),
		'TITLE'			=>	$base->getLang('Rehab Medik'),
		'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
		'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
		'Tindakan_Rehab_Medik'=>$base->getLang('Tindakan Rehab Medik'),
		'KODE_RADIO'	=>	$base->getLang('No Order'),
		'NM_RADIO'		=>	$base->getLang('Tgl Order'),
		'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
		'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
		'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
		'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
		'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
		'NAME_DOKTER'	=>	$name_dokter,
		'VREGPID'		=>	$rs->fields['regpid'],
		'TUTUP'			=>	$base->getLang('Tutup'),
		'SAVE'			=>	$base->getLang('Submit'),
		'VPID'			=>	$rs->fields['pid'],
		'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
		'REGPID'		=>	$regpid,
		'PID'			=>	$pid,
		'Tidak Ada Tindakan'	=>	$base->getLang('Tidak Ada Tindakan'),
		'Apakah Anda Yakin?'=>$base->getLang('Apakah Anda Yakin'),
		'hemodialisa_tindakan_list' => 't',
		));
		
		$this->_fill_static_tindakan($base,$tpl);
		$cury = date('Y',time());
		$sy = $cury-1;
		$ey = $cury+1;
		$tpl->assign(array(
		'DATENOW'  			=> dateparse::get_combo_option_date(date('d',time())),
		'MONTHNOW'  		=> dateparse::get_combo_option_month(date('m',time())),
		'YEARNOW'  			=> dateparse::get_combo_option_year($cury,$sy,$ey),
		));
		          
		$sql = "SELECT a.ptid, a.ptiid, a.tgl_tindakan, b.tdkname, COALESCE((x.amount + x.potongan),c.tarif_tdk) as tarif
					   ,  COALESCE(x.cost_dr,c.cost_dr) as cost_dr, d.class_name
                       , x.bill_id, a.is_confirmed 
					   , a.paket_parent_ptid, a.regpid
					   , (CASE WHEN a.doctor_id = 0 THEN '-' ELSE y.name_real END) as nama_dokter
					   ,a.jml_tdk_paket
					   ,a.pttid,y.pid as name_rm
				FROM rehab_medik_tindakan_list a
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN bill_patient_row x
                        ON (x.bill_id=a.ptid AND x.bphid=48) 
					 LEFT JOIN person y ON a.doctor_id = y.pid
				WHERE a.regpid=$regpid
				ORDER BY a.tgl_tindakan";
		$rs = $base->dbquery($sql);
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) {
			$tpl->assign(array('row'=>'','HAPUS'=>'','IS_TUB'=>''));			
		} else {
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		while (!$rs->EOF)
		{		
			$tindakan_pasien = '<!--&nbsp;<a href="?mod=rehab_medik_order&cmd=rehab_medik_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'rehab_medik_stok\',600,700,\'yes\');return false;">-->' .$rs->fields['tdkname'].' '.$vdep.'<!--</a>-->';
			
			// subspecialist    
			if($rs->fields['is_subspecialist'] == 't') { 
				$persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
				$rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
				
				$class_subspecialist = 'spesialis';
			} else {
				$rs->fields['tarif'] = $rs->fields['tarif'];	
				$class_subspecialist = '';
			}
			
			// FOC
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			if($rs->fields['is_tub']=='t') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}
			
            if ($rs->fields["is_confirmed"])
            {
                $confm = "Confirmed";
				$disply_del = "none;";
            }
            else
            {
                $confm = "Unconfirmed";
				$disply_del = " ";
            }
            
			// cek kalo paket, order nya itu tindakan yang keberapa
			if($rs->fields['paket_parent_ptid']!='')
			{
				$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
												  FROM rehab_medik_tindakan_list 
												  WHERE paket_parent_ptid = ".$rs->fields['paket_parent_ptid']."
												  		AND paket_parent_ptid <> ptid 
														AND tgl_tindakan < '".$rs->fields['tgl_tindakan']."'");
			}
			else
			{
				$counter_paket = '';
			}            
			
			if($rs->fields['paket_parent_ptid']!=''){					
				if($rs->fields['jml_tdk_paket'] > 1)
					$ket = '<br><strong>[PAKET='.$rs->fields['jml_tdk_paket'].'X]</strong>';
				else				
					$ket = '<br/>('.$base->getLang('Tindakan ke ').' : '.($counter_paket+1).')';
			}else{
				$ket='';				
			}
			
			$catmed = '<a href="?mod=tindakan_rehab_medik&cmd=rehab_medik_catper&jmid='.$rs->fields['jmid'].'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$rs->fields['ptid'].'" onclick="NewWindow(this.href,\'cat_perawat\',870,400,\'n\');return false;"><img src="images/data_medis.gif" title="'.$base->getLang('Catatan Perawatan').'" width="16" height="16" border="0" align="absmiddle"></a>';
			
			$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"".$base->getLang('Standar')."";
		
			//B:cv 111114, print slip dokter
			$slip_dr_frc = "<input type=\"button\" onclick=\"NewWindow('?mod=patient_noheader&cmd=slip_dokter_frc&penunjang=t&pid=".$pid."&regpid=".$regpid."&ptid=".$rs->fields['ptid']."&".MYSID."', 'myname', 360, 512, false);\" value=\"Slip Dokter\" name=\"cetak\">";
            		//E:cv								
			
			if($rs->fields['paket_parent_ptid']!='')	
				$tarif = $rs->fields['tarif']*$rs->fields['jml_tdk_paket'];
			else
				$tarif = $rs->fields['tarif'];
			
			$tpl->assignDynamic('row',array(
				'VDEL'		=> $rs->fields['ptid'],
				'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
				'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
				'ACT'		=> $tindakan_pasien.$ket,
				'VT'		=> (($counter_paket > 0) ? '('.$base->getLang('Ditagih Pada Paket').')' : $this->format_money($base,$tarif)),
				'JDK'		=> $this->format_money($base,$jdk),
				'JRS'		=> $this->format_money($base,$jrs),
				'VDOKTER'	=> ($rs->fields['nama_dokter']=='')?'-':$rs->fields['nama_dokter'],
				'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$rs->fields['dokter_id_k'],
				'VKELAS'	=> $nama_kelas,
				'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
				'TUB' 		=> ($rs->fields['is_tub']=='t')?'&nbsp;[ FOC ]':'',	
				'class'		=> $class_subspecialist,	
                                'CATATAN'   => $catmed,
                		'del_dis'	=> $disply_del,
                		'STATUS'    => $confm,
				'REGPID'	=>$regpid,
				'PID'		=>$pid,
				'SLIP_FRC'  => ($cek_frc && $rs->fields['is_confirmed']=='t')? $slip_dr_frc : '',//add cv 111114
				'SID'		=> MYSID
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$dok = $base->dbquery("select DISTINCT a.nama, a.pid 
							   from list_dokter a, doctor_dept b, department c
							   where a.empid = b.empid AND
							   		 b.did = c.did AND
							   		 a.is_discharged='f' and 
									 a.is_dead='f' AND
									 lower(c.dept_code) like '%rehab%'");
		$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');		
		
        //B:cv 06-10-14
		$pid_dr_dpjp = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='pid_dr_dpjp_rehab'");
        $addPID_DPJP = ($pid_dr_dpjp=='' || $pid_dr_dpjp == '0')? "" : " AND b.pid IN (".$pid_dr_dpjp.")";
        $rs_dpjp = $base->dbquery("select b.nama as nama,(b.pid)::TEXT as pid	
                                  FROM doctor_dept a,list_dokter b	
                                  WHERE a.did=23 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f' ".$addPID_DPJP."
                                ORDER BY b.nama");	
    	$list_dpjp = $rs_dpjp->getMenu2('doc_dpjp',$doc_dpjp,true,false,0,'class="textbox" id="doc_dpjp"');
        //E:cv					
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,	
            'CB_DPJP'           => $list_dpjp,//add cp	
		));
		
/*		$sqt = "SELECT tdkname,ptiid, jml_tdk_paket
				FROM poly_tdk_list a,poly_tdk_sub b
				where a.ptsid=b.ptsid and b.did=23 AND a.is_del <> 't'
				ORDER BY LOWER(tdkname)
				";*/
		$sqt = "SELECT '<font color=#FF0000>(' || b.subname || ') </font> - ' || tdkname as tdkname,a.ptiid, jml_tdk_paket
				FROM poly_tdk_list a, poly_tdk_list_sub aa,poly_tdk_sub b
				where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid and b.did=23 AND a.is_del <> 't'
				ORDER BY b.ptsid, LOWER(tdkname)
				";
		$rt = $base->dbQuery($sqt);
		if($rt->EOF) {
			$tpl->assign('rew','');
		}
				
		while(!$rt->EOF) 
		{			
			
			$sql = "SELECT a.class_name as class_name,a.hcid 
					FROM hotel_class a
					order by class_name";
			$rs2 = $base->dbquery($sql);
			$hcid = @intval($hcid);
			$kls = $rs2->getMenu2('hcid['.$rt->fields['ptiid'].']',$hcid,true,false,0,'class=textbox');
			
			$tpl->assignDynamic('rew',array(
				'ID'		=>	$rt->fields['ptiid'],
				'DISPADDJMLPAKET'	=> '',//($counter_paket > 0) ? 'style="display:none"' : '',
				'JMLTDK'	=> '* '.$base->getlang('Jumlah Tindakan'),
				'JML_TDK'	=> $rt->fields['jml_tdk_paket'],
				'VNAME'		=>	$rt->fields['tdkname'],
				'VCLASS' 	=> 	$kls
			));
				
			$tpl->parseConcatDynamic('rew');
			$rt->moveNext();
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
		$rs_lanjut = $base->dbquery($sql);
		
		if($rs_lanjut->EOF)
		{
			$tpl->assign('DISPLANJUTPAKET','style="display:none"');
			$tpl->assign('rowlanjut','');
		}			
		
		while(!$rs_lanjut->EOF)
		{
			// PAKET itu BUKAN TINDAKAN, karena memungkinkan bayar dulu tapi ditindak pada kunjungan berikutnya
			$counter_paket = $base->dbgetone("SELECT COUNT(ptid)
											  FROM rehab_medik_tindakan_list 
											  WHERE regpid = ".$regpid." AND 
											  		ptid <> paket_parent_ptid AND
											  		paket_parent_ptid = ".$rs_lanjut->fields['ptid']." AND
											  		ptiid = ".$rs_lanjut->fields['ptiid']);
			
			if($counter_paket > 0)
			{
				$fungsi = 'Sudah ada tindakan di registrasi yang sama';
			}
			else if(($rs_lanjut->fields['is_confirmed'] =='') or ($rs_lanjut->fields['is_confirmed'] =='f'))
			{
				$fungsi = $base->getLang('Belum Dikonfirmasi');
			}
			else{
				$fungsi = '<input name="submit" type="submit" value="save" onclick="frmlanjut.myptid.value='.$rs_lanjut->fields['ptid'].'">';
			}
			$tpl->assignDynamic('rowlanjut',array(
				'PTID' 	=> $rs_lanjut->fields['ptid'],
				'tgllanjut'		=> date('d-m-Y'),
				'VHH'		=> date('H'),
				'VMM'		=> date('i'),
				'VPAKETHEMO' 	=> $rs_lanjut->fields['tdkname'],
				'LANJUT'		=> $base->getLang('Lanjutkan Tindakan Ke'),
				'VJML' 			=> $rs_lanjut->fields['jml'] + 1,
				'VFUNGSILANJUT' => $fungsi,
			));
			$tpl->parseConcatDynamic('rowlanjut');
			$rs_lanjut->movenext();
		}
		// END - paket yang masih aktif
		
		//cek jika ada data lama munculkan erik
		$sql_ceklama = "SELECT count(a.ptid)
						FROM patient_tindakan_list a
							 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
							 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
							 JOIN hotel_class d ON d.hcid=c.hcid
							 LEFT JOIN bill_patient_row x
								ON (x.bill_id=a.ptid AND x.bphid=3) 
						WHERE a.regpid=$regpid";
		$count_ceklama = $base->dbGetOne($sql_ceklama);
		if($count_ceklama>0){
		 	$dislama = '';
		}else{
			$dislama = 'none';
		}
		
		$tpl->assign(array(
		'Data_rehab_lama'	=> $base->getLang('Data Rehab Medik Lama'),
		'Display_lama'		=> $dislama,
		
			'TAMBAHTINDAKANBARU'	=> $base->getLang('Tambah Tindakan Baru'),
			'DAFTARPAKET'	=> $base->getLang('Daftar Paket Yang Masih Aktif'),
			'NAMAPAKET'		=> $base->getLang('Nama Paket'),
			'AKSI'			=> $base->getLang('Fungsi'),
			'NOTE'			=> '<font color="red"> 
								(* '.$base->getLang('Jangan mengisi Jumlah Tindakan jika bukan paket').')<br>
								(* '.$base->getLang('Jumlah Tindakan Diisi Hanya Jika Order Awal Paket').')<br>
								(* '.$base->getLang('Untuk melanjutkan tindakan paket harap menggunakan fungsi pada <strong>DAFTAR PAKET YANG MASIH AKTIF</strong>').')
								</font>',
            //add cp
            'Penanggung Jawab'  => $base->getLang('Dokter Penanggung Jawab'),
            'Pemeriksa'         => $base->getLang('Pemeriksa / Terapis'),
            //end cp 
		));
		$this->tpl = $tpl;
	}/*}}}*/
    
	function sub_rehab_order_delete($base)
	{
		#$base->db->debug=true;
		$ptid=$this->get_var('ptid');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		
		$sql = "DELETE FROM rehab_medik_tindakan_list WHERE ptid={$ptid}";
		$base->dbQuery($sql);
	
		if($base->db->debug) {
				$base->db->rollBackTrans();
				die("Delete Failed...");
		} else {
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = false;
		die("<script>window.location.replace('?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=rehab&pid=$pid&regpid=$regpid&".MYSID."')</script>");
		
	}
	
	function sub_rehab_medik_act_dev($base)/*{{{*/
	{
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
		#if($_SESSION['userdata']->pid=='1')
		//$base->db->debug = true;
		
		$rec                = $this->P;
		$rec['regpid'] 		= $this->get_var('regpid');
		$rec['pid']			= $this->get_var('pid');
		$ptiid				= $this->get_var('ptiid');
		$rec['create_id'] 	= $_SESSION['userdata']->pid;
		$rec['modify_id'] 	= $_SESSION['userdata']->pid;
		$rec['is_subspecialist'] = $this->get_var('is_subspecialist','f');
		$rec['doctor_id']	= $rec['doc_id'];
		$hcid 				= $this->get_var('hcid');
		$temp_soap			= $this->get_var('temp_soap',0);
        $rec['perujuk_id']  = $base->dbgetone("SELECT coalesce(doctor_id,0) as doctor_id FROM regpatient WHERE regpid = ".$rec['regpid']."");//icep
		//die($rec['perujuk_id']);
		$tgl = $this->get_var('tgl');
		$bln = $this->get_var('bln');
		$thn = $this->get_var('thn');
		$waktu = $this->get_var('waktu');
		$mydate = $thn.'-'.$bln.'-'.$tgl.' '.$waktu;

		// === BEGIN TAMBAHAN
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
		$doc_id =(int) $this->get_var('doc_id');
		// === END TAMBAHAN
        
        //B : cv, cek doc_dpjp 07-10-14
        $doc_dpjp = $this->P['doc_dpjp'];
		if($doc_dpjp == ''){
            //$base->db->rollBackTrans();
			/*die("<script language=javascript>alert(\"Harap pilih dokter penanggung jawab !\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=rehab&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");*/
		}
        //E : cv
		
		if ($rec['regpid'] != ''){
			
				$sql_cekk = $base->dbgetone("SELECT doctor_id FROM regpatient WHERE regpid = ".$rec['regpid']."");
				if ($sql_cekk == ''){
					$sqll_update = $base->dbQuery("UPDATE regpatient SET doctor_id = ".$rec['doctor_id']." WHERE regpid = ".$rec['regpid']."");
				}
			}
            
		
		$hcid_pas = $base->dbGetOne("SELECT C.hcid FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid,regpatient D
							WHERE A.hbid=D.current_bed_nr AND D.regpid={$this->get_var('regpid')}");
		
		if($hcid_pas == '')
		{
			$hcid_pas=0;
		}
		//fgid dan ttid============== erik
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
		//end fgid dan ttid---------------
		
		$tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');		
		$sqli = array();
		
		// jangmed order
		$sqc = "SELECT jmid 
				FROM rehab_jangmed_order 
				WHERE did=(SELECT did FROM department WHERE dept_code='rehab') AND regpid=".$this->get_var('regpid')." 
					  AND date(tgl_order) = date(now())
				ORDER BY tgl_order DESC ";
		$rc = $base->dbQuery($sqc);
		
        $base->db->beginTrans();
        
		if($rc->EOF) 
		{
			$sql = "select nextval('rehab_jangmed_order_jmid_seq')";
			$newjmid = $base->dbGetOne($sql);
			$rec['jmid']		= $newjmid;
			$rec['status']		= 'f';
			$rec['did']			= $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
			$rec['diagnosa']	= $this->get_var('diagnosa');
			$rec['hcid']			= $hcid_pas;
            //$rec['perujuk_id'] = $rec['perujuk_id'];//icep
		  
			$sql	= "select * from rehab_jangmed_order where 1=2";
			$rs		= $base->dbquery($sql);
			$sql	= $base->db->getInsertSql($rs,$rec);//var_dump($sqli);die($rec['perujuk_id']);
            $ok = $base->dbQuery($sql);
		}
		else
        {
            $rec['jmid'] = $rc->fields['jmid'];
            $ok = true;
        }
			
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$mydate);
            
		$jmltdkpaket = $this->get_var('jmltdkpaket');
		//var_dump($sqli);die();
		foreach($ptiid as $k => $v)
		{
			//die($rec['perujuk_id']);
            
            if(!$ok) break;
            
			$hcid_ = $hcid[$k];
			$ptiid = $v;
			$sql_cek_="SELECT A.pttid 
						FROM poly_tdk_tarif A 
						WHERE A.hcid='$hcid_' 
							  AND A.ptiid='$ptiid' 
							  AND A.ttid='$ttid_2' 
							  AND A.fgid='$fgid_'
							  AND periode_start <= '".$periode_date."' 
							  AND is_active ='t' 
							  AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
			$pttid_new=$base->dbGetOne($sql_cek_);
			
			// kalau ngga ada tari cek ke group tarif standard
			if($pttid_new=='')
			{
				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid='$hcid_' 
								  AND A.ptiid='$ptiid' 
								  AND A.ttid='$ttid_2' 
								  AND A.fgid= 1
								  AND periode_start <= '".$periode_date."' 
								  AND is_active ='t' 
								  AND tarif_tdk > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$pttid_new=$base->dbGetOne($sql_cek_);
			}
						
			// kalau ngga ada juga batal input
			if($pttid_new=='')
			{
				$nama_tindakan = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = $ptiid");
				$nama_kelas = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = $hcid_");
				$sqli[] = '';
				die("<script language=\"javascript\">alert('Belum ada tarif untuk tindakan {$nama_tindakan} Untuk Kelas  {$nama_kelas}');history.back();</script>");
			}
						
			$tm    = $mydate;// : date('Y-m-d H:i',time());
			$rec['pttid'] 		 = $pttid_new;
			$rec['tgl_tindakan'] = $tm;
			$rec['ptiid'] 		 = $ptiid;
            $rec['perujuk_id'] = $rec['perujuk_id'];//icep
            $rec['doctor_id_dpjp'] = ($doc_dpjp == '')?0:$doc_dpjp; //add cv 07-10-14
			
			$rs_tdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
			
			if($jmltdkpaket[$k] > 0){
				
                //Add By @cx 18 des 2012 dibuat autoconfirm, mang masalah buat LOH :p ... 
				//iya masalah buat saya master, jadi ijin copas yah hehehehe
                LoadClass('modules.person.patient.tindakan_rehab_medik');                
		        $konfirm = new tindakan_rehab_medik($base,'_dummy');	
				$inc = 1;
				$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$this->get_var('regpid'));
				//while($inc<=$jmltdkpaket[$k]){
				    
                    if(!$ok) break;
					$ptid = $base->dbGetOne("select nextval('rehab_medik_tindakan_list_ptid_seq')");
					$rec['ptid'] = $ptid;
					
				//cek kalo rawat inap mah ga ada paket
				if($is_inpatient!='t')
				{
					if($inc==1){
						$rec['paket_parent_ptid'] = $ptid;
						$rec['jml_tdk_paket'] = $jmltdkpaket[$k];
					}else{
						$rec['paket_parent_ptid'] = NULL;
						$rec['jml_tdk_paket'] = NULL;
					}
				}else{
						$rec['paket_parent_ptid'] = NULL;
						$rec['jml_tdk_paket'] = NULL;
						$rec['is_paket'] = 'f';
				}
                
				if($jmltdkpaket[$k] > 1)
				{
					$rec['paket_parent_ptid'] = $ptid;
					$rec['jml_tdk_paket'] = $jmltdkpaket[$k];
                	$rec['is_paket'] = 't';
				}
				else
				{
					$rec['paket_parent_ptid'] = 'null';
					$rec['jml_tdk_paket'] = 'null';
                	$rec['is_paket'] = 'f';
				}
                
                    $sql = $base->db->getInsertSql($rs_tdk,$rec);
                    
                    if($ok) $ok = $base->dbquery($sql);
                    
                    //autoconfirm jika config true
					$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
					if($cekaut=='t'){
					
						$konfirm->Q['jmid'] = $rec['jmid'];
						$konfirm->Q['pid'] = $pid;
						$konfirm->Q['billid'] = $ptid;
						$konfirm->Q['regpid'] = $regpid;
						$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$ptiid);
						$konfirm->Q['from'] = 'registrasi';
						 
						$konfirm->sub_medical_treatment_confirm($base);
					}
                        
					$inc++;
				//}
                
			}else{
			     $ptid = $base->dbGetOne("select nextval('rehab_medik_tindakan_list_ptid_seq')");
			     $rec['ptid'] = $ptid;
			     $sql = $base->db->getInsertSql($rs_tdk,$rec);
                 if($ok) $ok = $base->dbQuery($sql);
				 
                 //autoconfirm jika config true
                LoadClass('modules.person.patient.tindakan_rehab_medik');                
		        $konfirm = new tindakan_rehab_medik($base,'_dummy');
				$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
				if($cekaut=='t'){
					
					$konfirm->Q['jmid'] = $rec['jmid'];
					$konfirm->Q['pid'] = $pid;
					$konfirm->Q['billid'] = $ptid;
					$konfirm->Q['regpid'] = $regpid;
					$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$ptiid);
					$konfirm->Q['from'] = 'registrasi';
					 
					$konfirm->sub_medical_treatment_confirm($base);
                }
			}			
			
		}
		// jangmed order		
									
		// start transaksi		
						
		if($base->db->debug ==true) 
		{
				$base->db->rollBackTrans();
				die("DEBUG");
		}
				
		if(!$ok || $base->db->debug) {
				$base->db->rollBackTrans();
				die("Insert Failed...");
		} else {
			$base->db->commitTrans();
		}
		
		#die();
		
		// 2007
		if($temp_soap==0)
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
			</script>');
	
		}
		else
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
			</script>');		
		}
		
	}/*}}}*/
	
	
	function sub_rehab_medik_act_lanjut_paket($base)/*{{{*/
	{
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
		// cek kalo lanjutan tindakan fisioterapi, kalo ada masukkan ke order fisioterapi, (JANGAN MASUKKAN SEBAGAI PAKET)
		$ptid = $this->get_var('myptid','');   // id dari paket header nya (note: ptiid beda dengan ptid)
		
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mytgl = explode("-",$this->get_var('mydate'));
		$lljam = $this->get_var('lljam');
		$llmenit = $this->get_var('llmenit');
		#$base->db->debug =true;
		$mydate = $mytgl[2].'-'.$mytgl[1].'-'.$mytgl[0].' '.$lljam.':'.$llmenit.':59';
		
		//die('TEST');
		
		if($ptid != '')
		{
			//$base->db->debug = true;
			
			$base->db->beginTrans();
			$rs_paket = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE ptid = ".$ptid);			
			
			$rs_reg = $base->dbquery("SELECT * FROM regpatient WHERE regpid = ".$regpid);
			
			// cek udah ada order di reg yg sama atau belum			
			$sqc = "SELECT jmid 
					FROM rehab_jangmed_order 
					WHERE did=(SELECT did FROM department WHERE dept_code='rehab') AND regpid=".$regpid." 
						  AND date(tgl_order) = date(now())
					ORDER BY tgl_order DESC ";
			$jmid = $base->dbgetone($sqc);
			
			if($jmid=='')
			{			
				$sql = "select nextval('rehab_jangmed_order_jmid_seq')";
				$jmid = $base->dbGetOne($sql);
				
				$record2['jmid']		= $jmid;	
				$record2['regpid']		= $regpid;		
				$record2['tgl_tindakan']= $mydate;
				$record2['did']			= $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
				$record2['modify_id'] 	= $_SESSION['userdata']->pid;
				$record2['create_id'] 	= $_SESSION['userdata']->pid;
				$record2['tester_id'] 	= $rs_paket->fields['doctor_id'];
				$record2['from_doctor_id'] 	= $rs_reg->fields['doctor_id'];
				$record2['status']		= 'rehab';
		
				$sql = "select * from rehab_jangmed_order where jmid = -1";
				$rs = $base->dbquery($sql);
				$sql_loc = $base->db->getInsertSql($rs,$record2);
				$rs_loc = $base->dbquery($sql_loc);
			}
			
			$rs_paket = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE ptid = ".$ptid);
						
			$rec3['jmid']= $jmid;
			$rec3['regpid']= $regpid;			
			$rec3['tgl_order']	= $mydate;
			$rec3['ptiid'] = $rs_paket->fields['ptiid'];								
			$rec3['doctor_id'] = $rs_paket->fields['doctor_id'];
			$rec3['diagnosa'] = '';
			$rec3['create_id'] = $_SESSION['userdata']->pid;
			$rec3['modify_id'] = $_SESSION['userdata']->pid;
			$rec3['is_tub'] = 'n';
			$rec3['paket_parent_ptid'] = $ptid;
			$rec3['pttid'] = $rs_paket->fields['pttid'];
			$rec3['status'] = 'hemodialisa';
			$rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
			$sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
			$rs_hemo = $base->dbquery($sql);
			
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
            
			if(!$rs_hemo)
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}	
			
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if($rs_hemo)
			{
				$base->db->commitTrans();
				die("<script language=javascript>alert(\"ORDER SUDAH DISIMPAN!\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}	
			else
			{
				die("<script language=javascript>alert(\"ORDER GAGAL DISIMPAN!\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}
			
		}
		else
		{
			die("<script language=javascript>alert(\"TIDAK ADA ORDER LANJUTAN PAKET !\");window.location.replace(\"?mod=rehab_medik_order_dev&cmd=rehab_medik_order_dev&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
		}
	}/*}}}*/
	
	function sub_list_lama($base)/*{{{*/
    {				
        //$base->db->debug = true;
		$tpl = $base->_get_tpl('rehab_medik_list_lama.html');
		$tpl->defineDynamicBlock(array('row'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid    = $this->get_var('pid');
        $ttid   = $this->get_var('ttid',1);
        $doc_id = $this->get_var('doc_id');
        if($doc_id!=""){ 
            $ttid = $base->dbGetOne("SELECT ttid FROM person WHERE pid = $doc_id");					
        }
        if($ttid==""){
            $ttid = 1;
        }
      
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
		
		if($c_vr == 0)
		{
            $tpl->assign('VAR_P5',"window.close();");  
		}
		else
		{
			$tpl->assign('VAR_P5',"window.opener['frm_fisio'].location.replace('?mod=rehab_medik_order_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();");
		}
		
		$tpl->assign(array(
			'diagnosa_s' => $diagnosa_s,
			'diagnosa_o' => $diagnosa_o,
			'diagnosa_a' => $diagnosa_a,
			'diagnosa_p' => $diagnosa_p,
			'textarea_2' => $textarea_2,
			'bmi'        => $bmi,
			'bp'         => $bp,
			'pr'         => $pr,
			'regpid'     => $regpid,
			'pid'        => $pid,
			'c_vr'       => $c_vr,
			'weight'     => $weight,
			'height_2'   => $height_2,
		));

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
        $hcid = $rs->fields['hcid'];
		$fgid = $rs->fields['fgid'];
        if($fgid=="") $fgid = 1;
		$is_inpatient = $rs->fields['is_inpatient'];
        
        //nentuin hcid
       	if($rs->fields['current_bed_nr']!='')
    	{
        	if($rs->fields['req_hcid']!='')
                $curr_hcid = $rs->fields['req_hcid'];
            else
                $curr_hcid = $base->dbgetone("SELECT hcid FROM vhotel_allbed WHERE hbid = ".$rs->fields['current_bed_nr']);
    	}
        else
        {
            $curr_hcid = 0;
        }
        $is_inpatient = $rs->fields['is_inpatient'];
        
        //nentuin ref dokter
        $doc_id = $this->get_var('doc_id',$rs->fields['doctor_id']);
        
		//assign info
		$tpl->assign(array(
		'TITLE'			=>	$base->getLang('Rehab Medik'),
		'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
		'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
		'Tindakan_Rehab_Medik' => $base->getLang('TIndakan Rehab Medik'),
		'KODE_RADIO'	=>	$base->getLang('No Order'),
		'NM_RADIO'		=>	$base->getLang('Tgl Order'),
		'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
		'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
		'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
		'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
		'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
		'NAME_DOKTER'	=>	$name_dokter,
		'VREGPID'		=>	$rs->fields['regpid'],
		'TUTUP'			=>	$base->getLang('Tutup'),
		'SAVE'			=>	$base->getLang('Submit'),
		'VPID'			=>	$rs->fields['pid'],
		'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
		'REGPID'		=>	$regpid,
		'PID'			=>	$pid,
        'ifirm'		    =>	$rs->fields['ifirm_id'],
		'hcid_def'		=>	$curr_hcid,
		'Tidak Ada Tindakan'    => $base->getLang('Tidak Ada Tindakan'),
		'Apakah Anda Yakin?'    => $base->getLang('Apakah Anda Yakin'),
		'patient_tindakan_list' => 't',
        
        'NOCHECK'       => $base->getLang('Tindakan fisioterapi belum dipilih'),
		'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
		'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
		'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
		));
		
		$this->_fill_static_tindakan($base,$tpl);
		            
		$sql = "SELECT a.ptid, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
					   , c.cost_dr, d.class_name
                       , x.bill_id, x.amount + x.potongan + discount as tarif_bill, x.is_confirmed 
                       , (SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id_k ) AS nama_dokter
				FROM patient_tindakan_list a
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN bill_patient_row x
                        ON (x.bill_id=a.ptid AND x.bphid=3) 
				WHERE a.regpid=$regpid";
		//echo "<pre>".$sql."</pre>";
		$rs = $base->dbquery($sql);

		
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) {
			$tpl->assign(array('row'=>'<tr><td colspan=12><i>'.$base->getLang('Belum Ada Data!').'</i></td></tr>','HAPUS'=>'','IS_TUB'=>''));			
		} else {
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		while (!$rs->EOF)
		{		
		    $nama_kelas = $rs->fields['class_name'];
			$tindakan_pasien = '<!--&nbsp;<a href="?mod=tindakan_pasien_inap&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">-->' .$rs->fields['tdkname'].' '.$vdep.'<!--</a>-->';
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			if($rs->fields['is_tub']=='t') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}
			
            if ($rs->fields["bill_id"])
            {
                $confm = "Confirmed";
                $tarif_bill = $rs->fields['tarif_bill'];
            }
            else
            {
                $confm = "Unconfirmed";
                $tarif_bill = $rs->fields['tarif'];
            }						
			$tpl->assignDynamic('row',array(
			'VDEL'		=> $rs->fields['ptid'],
			'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
			'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
			'ACT'		=> $tindakan_pasien,
			'VT'		=> $this->format_money($base,$tarif_bill),
			'JDK'		=> $this->format_money($base,$jdk),
			'JRS'		=> $this->format_money($base,$jrs),
			'VDOKTER'	=> ($rs->fields['nama_dokter']=='')?'-':$rs->fields['nama_dokter'],
			'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$rs->fields['dokter_id_k'],
			'VKELAS'	=> $nama_kelas,
			'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
			'TUB' 		=> ($rs->fields['is_tub']=='t')?'&nbsp;[ FOC ]':'',	
			'class'		=> $class_subspecialist,	
            'STATUS'    => $confm,		
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");
        $url = "?mod=rehab_medik_order&page=fisioterapi&regpid=$regpid&pid=$pid&doc_id='+this.value+'&".MYSID;
		$list_doc = $dok->getMenu2('doc_id',$doc_id,true,false,0,'class=textbox id="doctor_id" 
        onchange="window.location.replace(\''.$url.'\')"');		
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,			
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
}
?>
