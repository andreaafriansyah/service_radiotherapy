<?php
/**
  * @author Jaya <jaya_studiocs@yahoo.com>
  * Edited By Jaya
  * last: Wed Jan 21 11:01:44 WIB 2004
*/
loadClass('dateparse');
class hemodialisa extends Patient
{
  var $modname = 'Hemodialisa';
  
    function hemodialisa(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("hemodialisa: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("hemodialisa: no submenu '$submenu' function");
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
		else return $this->sub_hemodialisa_order($base);
	}/*}}}*/
	
	/*-------------- Hemodialisa ------*/
	function sub_hemodialisa_detail_inap($base)/*{{{*/
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		
		die('<script language="javascript">
			window.location.replace(\'?mod=hemodialisa_order&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'&from=hemo\');
		     </script>');
	}/*}}}*/
        
    function sub_hemodialisa_order($base)/*{{{*/
	{				
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
		//$base->db->debug = true; 
		
		$tpl = $base->_get_tpl('hemodialisa_order.html');
		$tpl->defineDynamicBlock(array('row','rew','rowlanjut'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');					
            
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
						
		//sql info	
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,a.req_hcid,
						(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
						(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
						(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter,
						a.is_inpatient
						,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
						, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
						, coalesce(c.fgid,1) as patfgid
				FROM regpatient a LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id , person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$hcid = $rs->fields['hcid'];
		$req_hcid = $rs->fields['req_hcid'];
		$fgid = $rs->fields['patfgid'];
		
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
		
		$hcid = $this->get_patient_default_hcid($base,$regpid);	
				
		//assign info
		$tpl->assign(array(
			'PAKET'			=>	$base->getLang('Paket'),
			'HEMO KE'			=>	$base->getLang('Hemodialisa ke'),
			'TITLE'			=>	$base->getLang('Rehab Medik'),
			'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
			'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
			'Tindakan_Rehab_Medik'=>$base->getLang('TIndakan Rehab Medik'),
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
		            
		$sql = "
				SELECT a.ptid, a.ptiid, a.hemodialisa_ke, a.tgl_tindakan, b.tdkname, COALESCE((x.amount + x.potongan),c.tarif_tdk) as tarif
					   , COALESCE(x.cost_dr,c.cost_dr) as cost_dr, d.class_name
                       , x.bill_id, a.is_confirmed 
					   , a.paket_parent_ptid, a.regpid
					   , y.name_real as nama_dokter
					   ,a.jml_tdk_paket,a.pttid
					   , xx.bprid, xx.amount + xx.potongan + xx.discount as tarif_bill					   
				FROM hemodialisa_tindakan_list a
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN bill_patient_row x
                        ON (x.bill_id=a.ptid AND x.bphid=3) 
					 LEFT JOIN person y ON a.doctor_id = y.pid
					 LEFT JOIN bill_patient_row xx ON a.regpid = xx.regpid AND xx.bphid = 42 AND xx.bill_id = a.ptid
				WHERE a.regpid=$regpid 
				ORDER BY a.ptid ASC";
				
		$rs = $base->dbquery($sql);
		//echo "<pre>$sql</pre>";
		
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
			$tindakan_pasien = '<!--&nbsp;<a href="?mod=hemodialisa_order&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">-->' .$rs->fields['tdkname'].' '.$vdep.'<!--</a>-->';
			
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
            }
            else
            {
                $confm = "Unconfirmed";
            }
            
			// cek kalo paket, order nya itu tindakan yang keberapa
			if($rs->fields['paket_parent_ptid']!='')
			{
				$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
												  FROM hemodialisa_tindakan_list 
												  WHERE paket_parent_ptid = ".$rs->fields['paket_parent_ptid']."
												  		AND paket_parent_ptid <> ptid 
														AND tgl_tindakan <= '".$rs->fields['tgl_tindakan']."'");
			}
			else
			{
				$counter_paket = '';
			}
            			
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
			}
			
			$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"".$base->getLang('Standar')."";
			
					
            if ($rs->fields["bprid"]!='')
				$tarif_bill = $rs->fields["tarif_bill"];
			else
				$tarif_bill = $rs->fields["tarif"];			
							
			$tpl->assignDynamic('row',array(
				'VDEL'		=> $rs->fields['ptid'],
				'VHEMO'		=> $rs->fields['hemodialisa_ke'],
				'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
				'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
				'ACT'		=> $tindakan_pasien.$ket,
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

		$dok = $base->dbquery("select a.nama, a.pid 
							   from list_dokter a, doctor_dept b, department c
							   where a.empid = b.empid AND
							   		 b.did = c.did AND
							   		 a.is_discharged='f' and 
									 a.is_dead='f' AND
									 lower(c.dept_code) like '%hemodialisa%'");
		$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');		
						
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,			
		));
		
		$sqt = "SELECT a.tdkname,a.ptiid, jml_tdk_paket
				FROM poly_tdk_list a,poly_tdk_list_sub aa,poly_tdk_sub b
				where a.ptiid= aa.ptiid AND aa.ptsid=b.ptsid and b.did=81 AND a.is_del <> 't'
				ORDER BY LOWER(a.tdkname)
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
			$kls = $rs2->getMenu2('hcid['.$rt->fields['ptiid'].']',$hcid,false,false,0,'class=textbox');
			
			$tpl->assignDynamic('rew',array(
				'ID'		=>	$rt->fields['ptiid'],
				'DISPADDJMLPAKET'	=> '',//($counter_paket > 0) ? 'style="display:none"' : '',
				'JMLTDK'	=> '* '.$base->getlang('Jumlah Tindakan'),
				'DEFAULTPAKET'	=> $rt->fields['jml_tdk_paket'],
				'VNAME'		=>	$rt->fields['tdkname'],
				'VCLASS' 	=> 	$kls
			));
				
			$tpl->parseConcatDynamic('rew');
			$rt->moveNext();
		}
				
		// START - paket yang masih aktif
		$sql =    "SELECT a.ptiid,b.tdkname, a.paket_parent_ptid as ptid,a.is_confirmed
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
				   GROUP BY a.ptiid,b.tdkname, a.paket_parent_ptid,a.is_confirmed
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
			$counter_paket = $base->dbgetone("SELECT COUNT(a.ptid)
											  FROM hemodialisa_tindakan_list a, regpatient b
											  WHERE a.regpid = ".$regpid." AND 
											  		a.regpid  = b.regpid AND
													a.paket_parent_ptid = ".$rs_lanjut->fields['ptid']." AND
											  		a.ptid <> a.paket_parent_ptid AND
											  		a.ptiid = ".$rs_lanjut->fields['ptiid']);
													
			if($counter_paket > 0)
			{
				$fungsi = 'Sudah ada tindakan di registrasi yang sama';
			}
			else if(($rs_lanjut->fields['is_confirmed'] =='') or ($rs_lanjut->fields['is_confirmed'] =='f'))
			{
				$fungsi = $base->getLang('Belum Dikonfirmasi');
			}
			else{
				$fungsi = '<input name="submit" type="submit" value="save">';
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
		
		$tpl->assign(array(
			'TAMBAHTINDAKANBARU'	=> $base->getLang('Tambah Tindakan Baru'),
			'DAFTARPAKET'	=> $base->getLang('Daftar Paket Yang Masih Aktif'),
			'NAMAPAKET'		=> $base->getLang('Nama Paket'),
			'AKSI'			=> $base->getLang('Fungsi'),
			'NOTE'			=> '<font color="red"> 
								(* '.$base->getLang('Jangan mengisi Jumlah Tindakan jika bukan paket').')<br>
								(* '.$base->getLang('Jumlah Tindakan Diisi Hanya Jika Order Awal Paket').')<br>
								(* '.$base->getLang('Untuk melanjutkan tindakan paket harap menggunakan fungsi pada <strong>DAFTAR PAKET YANG MASIH AKTIF</strong>').')
								</font>',
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function _fill_static_tindakan($base,&$tpl)/*{{{*/
	{
		$cury = date('Y',time());
		$sy = $cury-1;
		$ey = $cury+1;
		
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
			'DATENOW'  			=> dateparse::get_combo_option_date(date('d',time())),
			'MONTHNOW'  		=> dateparse::get_combo_option_month(date('m',time())),
			'YEARNOW'  			=> dateparse::get_combo_option_year($cury,$sy,$ey),
			'TIMENOW'  			=> date('H:i',time()),
			'Kelas'				=> $base->getLang('Kelas'),
			'SID'				=> MYSID
		));
	}/*}}}*/
	
	function sub_hemodialisa_act($base)/*{{{*/
	{
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
		//$base->db->debug = true;
		$rec = $this->P;		
		$rec['regpid'] 		= $this->get_var('regpid');
		$rec['pid']			= $this->get_var('pid');
		$ptiid				= $this->get_var('ptiid');
		$hcid				= $this->get_var('hcid');
		//$pttid				= $base->dbgetOne("SELECT ");
		//echo "$hcid";	
	
		$base->db->beginTrans();
		
		$rec['create_id'] 		= $_SESSION['userdata']->pid;
		$rec['modify_id'] 		= $_SESSION['userdata']->pid;
		$rec['is_subspecialist']	= $this->get_var('is_subspecialist','f');
		$rec['doctor_id']			= $rec['doc_id'];
		$doc_id						= $rec['doc_id'];
		$pttid = $rec['pttid'];		
		$pid = (int) $this->get_var('pid');
		
		$cek_id_doc="SELECT A.ttid FROM person A WHERE A.pid='$doc_id'";
		$ttid_2=$base->dbGetOne($cek_id_doc);
		
				
//		die($pttid);
		$temp_soap=$this->get_var('temp_soap',0);
		
		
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
		
		// === END TAMBAHAN
		echo $this->get_var('waktu');
		$tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu').':00';		
		$sqli = array();
		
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
		
		// jangmed order di registrasi yg sama
		$sqc = "SELECT jmid 
				FROM jangmed_order 
				WHERE did=(SELECT did FROM department WHERE dept_code='hemodialisa') AND regpid=".$this->get_var('regpid')." 
					  AND date(tgl_order) = date(now())
				ORDER BY tgl_order DESC ";
		$rc = $base->dbQuery($sqc);
		if($rc->EOF) // kalau belum ada jangmednya buat baru
		{
			$sql = "select nextval('jangmed_order_jmid_seq')";
			$newjmid = $base->dbGetOne($sql);
			$rec['jmid']		= $newjmid;
			$rec['status']		= 'f';
			$rec['tgl_order']		= $tm;
			$rec['did']			= $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
			$rec['diagnosa']	= $this->get_var('diagnosa');
			$rec['hcid']			= $this->get_var('hcid');
			//echo $rec['hcid'];
		  
			$sql	= "select * from jangmed_order where jmid = -1";
			$rs		= $base->dbquery($sql);
			$sqli	= $base->db->getInsertSql($rs,$rec);
			$ok = $base->dbquery($sqli);
		}
		else // kalau sudah ada pakai jangmed lama
			$rec['jmid'] = $rc->fields['jmid'];
					
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
		
		$jmltdkpaket = $this->get_var('jmltdkpaket');
		
		foreach($ptiid as $k => $v)
		{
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
			
			// kalau ngga ada tarif cek tarif umum
			if($pttid_new=='') // kalo belum ada tarif
			{
				$sql_cek_="SELECT A.pttid 
							FROM poly_tdk_tarif A 
							WHERE A.hcid='$hcid_' 
								  AND A.ptiid='$ptiid' 
								  AND A.ttid='$ttid_2' 
								  AND A.fgid=1
								  AND periode_start <= '".$periode_date."' 
								  AND is_active ='t' 
								  AND tarif_tdk > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$pttid_new=$base->dbGetOne($sql_cek_);
			}
			
			// kalau masih belum ada juga, batal input
			if($pttid_new=='') // kalo belum ada tarif
			{
				$base->db->rollBackTrans();
				if($temp_soap==0)
				{
					die('<script language="javascript">alert(\'BELUM ADA TARIF\');
						window.location.replace(\'?mod=hemodialisa_order&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
					</script>');
			
				}
				else
				{
					die('<script language="javascript">alert(\'BELUM ADA TARIF\');
						window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
					</script>');		
				}
			}
			
			//echo "$sql_cek_";
			//die();
					
			$sql = "SELECT * FROM hemodialisa_tindakan_list WHERE 1=2";
			$rs_tdk = $base->dbquery($sql);
			//$tm = $rs_tdk->UserTimeStamp($tm);
			//if ($tm == '') $tm = date('Y-m-d H:i',time());
			
			$ptid = $base->dbGetOne("select nextval('hemodialisa_tindakan_list_ptid_seq')");
			
			$rec['ptid'] = $ptid;
			$rec['pttid'] 		= $pttid_new;
			$rec['tgl_tindakan'] = $tm;
			$rec['ptiid'] 		= $v;
			$rec['hemodialisa_ke']	= $this->get_var('hemo_ke');
			
			if($jmltdkpaket[$k] > 1)
			{
				$rec['paket_parent_ptid'] = $ptid;
				$rec['jml_tdk_paket'] = $jmltdkpaket[$k];
			}
			else
			{
				$rec['paket_parent_ptid'] = 'null';
				$rec['jml_tdk_paket'] = 'null';
			}
							
			$sqli	= $base->db->getInsertSql($rs_tdk,$rec);
			$ok = $base->dbquery($sqli);
			
			 //autoconfirm jika config true
			LoadClass('modules.person.patient.tindakan_hemodialisa');                
			$konfirm = new tindakan_hemodialisa($base,'_dummy');
			$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_hemo' ");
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
		
		// jangmed order		
									
		// start transaksi
		foreach($sqli as $k => $v) {
			$ok = $base->dbQuery($v);
			if(!$ok) break;
		}
							
		if($base->db->debug ==true) 
		{
				$base->db->rollBackTrans();
				die("Insert Failed...");
		}
				
		if(!$ok || $base->db->debug) {
				$base->db->rollBackTrans();
				die("Insert Failed...");
		} else {
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		//die();
		
		// 2007
		if($temp_soap==0)
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=hemodialisa_order&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
			</script>');
	
		}
		else
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$this->get_var('c_vr').'&diagnosa_s='.$this->get_var('diagnosa_s').'&diagnosa_o='.$this->get_var('diagnosa_o').'&diagnosa_a='.$this->get_var('diagnosa_a').'&diagnosa_p='.$this->get_var('diagnosa_p').'&height_2='.$this->get_var('height_2').'&weight='.$this->get_var('weight').'&bmi='.$this->get_var('bmi').'&bp='.$this->get_var('bp').'&pr='.$this->get_var('pr').'&textarea_2='.$this->get_var('textarea_2').'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&'.MYSID.'\');
			</script>');		
		}
		
	}/*}}}*/
	
	
	function sub_hemodialisa_act_lanjut_paket($base)/*{{{*/
	{
	  	// ------------ ATURAN PEKET KUNJUNGAN ---------------
		
		// kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
		// kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
		// jadi jangan hitung jasa dokter di kepala paket
		// komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
		// kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
		// kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
		
		//$base->db->debug = true;
		// cek kalo lanjutan tindakan hemodialisa, kalo ada masukkan ke order hemodialisa, (JANGAN MASUKKAN SEBAGAI PAKET)
		$ptid = $this->get_var('lanjutpaket','');   // id dari paket header nya (note: ptiid beda dengan ptid)
		
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mytgl = explode("-",$this->get_var('mydate'));
		$lljam = $this->get_var('lljam');
		$llmenit = $this->get_var('llmenit');
		
		$mydate = $mytgl[2].'-'.$mytgl[1].'-'.$mytgl[0].' '.$lljam.':'.$llmenit.':59';
		
		//die('TEST');
		
		if($ptid != '')
		{
			//$base->db->debug = true;
			
			$base->db->beginTrans();
			$rs_paket = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid);			
			
			$rs_reg = $base->dbquery("SELECT * FROM regpatient WHERE regpid = ".$regpid);
			
			// cek udah ada order di reg yg sama atau belum	
			$sqc = "SELECT jmid 
					FROM jangmed_order 
					WHERE did=(SELECT did FROM department WHERE dept_code='hemodialisa') AND regpid=".$regpid." 
						  AND date(tgl_order) = date(now())
					ORDER BY tgl_order DESC ";						
			$jmid = $base->dbgetone($sqc);
			
			if($jmid=='')
			{	
				$sql = "select nextval('jangmed_order_jmid_seq')";
				$jmid = $base->dbGetOne($sql);
				
				$record2['jmid']		= $jmid;	
				$record2['regpid']		= $regpid;		
				$record2['tgl_tindakan']= $mydate;
				$record2['did']			= $rs_reg->fields['current_dept_nr'];
				$record2['diagnosa']	= $rs_reg->fields['referrer_notes'];
				$record2['modify_id'] 	= $_SESSION['userdata']->pid;
				$record2['create_id'] 	= $_SESSION['userdata']->pid;
				$record2['tester_id'] 	= $rs_paket->fields['doctor_id'];
				$record2['from_doctor_id'] 	= $rs_reg->fields['doctor_id'];
				$record2['status']		= 'f';
		
				$sql = "select * from jangmed_order where jmid = -1";
				$rs = $base->dbquery($sql);
				$sql_loc = $base->db->getInsertSql($rs,$record2);
				$rs_loc = $base->dbquery($sql_loc);
			}
				
			$rs_paket = $base->dbquery("SELECT * FROM hemodialisa_tindakan_list WHERE ptid = ".$ptid);
						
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
			
			if(!$rs_hemo)
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=hemodialisa_order&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}	
			
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if($rs_hemo)
			{
				$base->db->commitTrans();
				die("<script language=javascript>alert(\"ORDER SUDAH DISIMPAN!\");window.location.replace(\"?mod=hemodialisa_order&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}	
			else
			{
				die("<script language=javascript>alert(\"ORDER GAGAL DISIMPAN!\");window.location.replace(\"?mod=hemodialisa_order&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
			}
			
		}
		else
		{
			die("<script language=javascript>alert(\"TIDAK ADA ORDER LANJUTAN PAKET !\");window.location.replace(\"?mod=hemodialisa_order&order=t&page=hemo&regpid=".$regpid."&pid=".$pid."&".MYSID."\");</script>");
		}
	}/*}}}*/
}
?>
