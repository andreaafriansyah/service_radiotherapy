<?php
/**
  * @author dadan
  * last: thur Sep 30 2004
*/
loadclass('dateparse');
class patient_notes extends Patient
{
  var $modname = 'Patient Notes';
  var $errmsg = '';
	
  function patient_notes(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("patient_notes: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("patient_notes : no submenu '$submenu' function");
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
    else return $this->sub_list_notes($base);
  }/*}}}*/

	function _fill_static_notes($base,&$tpl,&$regpid,&$pid) /*{{{*/
	{
   	//View Untk Headerna	
		$sql = "select a.*,b.name_real,b.name_marga,c.name_formal,
					(SELECT nama FROM list_dokter_perawat d where d.pid=a.doctor_id) as nama_dokter,
            	(SELECT e.class_name||', room '||f.room_prefix||' bed '||g.bed_nr FROM hotel_class e,hotel_room f,hotel_bed g WHERE e.hcid=f.hcid AND f.hrid=g.hrid AND g.hbid=a.current_bed_nr) as namabed
					FROM regpatient a,person b,department c
	            WHERE a.regpid='{$regpid}' AND a.pid=b.pid AND a.current_dept_nr=c.did
				";	
		$rs  = $base->dbQuery($sql);
	  
		$tpl->assign(array(
			'TITLE'		=> $base->getLang('Note Pasien'),
      	'NOREG' 		=> $this->get_admit_id($rs->fields['regpid']),
      	'VNOREG' 	=> $this->get_medical_record_id($rs->fields['pid']),
      	'NAME_UNIT' => ($rs->fields['name_formal'] =='Hotel Service')? $base->getLang('Rawat Inap'): $rs->fields['name_formal'],
      	'NAME_REAL' => (@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
      	'NAME_FAMILY' => (@intval($pid)==0)?'':$rs->fields['name_marga'],
      	'RUANG' 		=> $rs->fields['namabed'],
      	'DOCTOR_ID' => $rs->fields['doctor_id'],
      	'REGPID'		=> $regpid,
      	'PID'			=> $pid,
      	'SID' 		=> MYSID,
      	'NAME_DOKTER' => $rs->fields['nama_dokter'],
			'NO_REG'		=> $base->getLang('No Registrasi'),
			'NAME_PATIENT'	=> $base->getLang('Nama Pasien'),
			'NO_RM'		=> $base->getLang('No. Rekam Medis'),
			'INFO'		=> $base->getLang('Info Ruang Inap'),
			'UNIT'		=> $base->getLang('Departemen'),
			'DOKTER'		=> $base->getLang('Dokter Pemeriksa'),
			'TANGGAL'	=> $base->getLang('Tanggal'),
			'BAGIAN'		=> $base->getLang('Bagian'),
			'DESKRIPSI'	=> $base->getLang('Deskripsi'),
			'Petugas'=>$base->getLang('petugas'),
			'Anda_Belum_Memilih_Nama_Tindakan_Medis'=>$base->getLang('Anda belum memilih tindakan medis'),
			'Pilih_Terlebih_Dahulu_Nama_Dokter_atau_Perawat_yang_Melakukan_Tindakan'=>$base->getLang('Silahkan Pilih terlebih dahulu nama dokter atau perawat yang melakukan tindakan'),
			'Anda_Tidak_Bisa_Input_Data_untuk_Registrasi_Pasien_yang_Lalu'=>$base->getLang('Anda tidak dapat memasukkan data untuk registrasi pasien yang lalu'),
			'Silahkan_isi'=>$base->getLang('Silahkan isi'),
			
		));
	} /*}}}*/
	
	function sub_list_notes($base) /*{{{*/
	{
        // Debug Purpose don't remove!
        #$base->kcfg['soft_error'] = true;
        if($this->S['userdata']->pid==1)$base->db->debug = true;

		$tpl = $base->_get_tpl('patient_list_notes.html');
		
		$from = $this->get_var('from','');
		
	   $dp = new dateparse;
		if ($this->errmsg != '')
    	{
      	$tpl->assign('ERRMSG',$this->errmsg . "<br>");
    	}
    	else
    	{
      	$tpl->assign('ERRMSG',"");
    	}
		
		$tpl->defineDynamicBlock('row');
		$regpid = @intval($this->get_var('regpid'));
		$pid	= @intval($this->get_var('pid'));
		
		$this->_fill_static_notes($base,$tpl,$regpid,$pid);

		// list note for current patient
		// edit by dikdik
		$sql1 = "select * from note_patient where regpid='$regpid' order by is_closed asc";
		$rs1  = $base->dbQuery($sql1);
		//echo "$sql1";
		
		if($rs1->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan=9>'.$base->getLang('Data Tidak Ada').'</td></tr>');
			$disabled_hapus = "disabled";
		}
		$disabled = 'disabled';
		// add dikdik
		$displayx	= "style='display:none'";
		while(!$rs1->EOF)
		{
			$none = '';

			if($rs1->fields['description'] == 'Order Radiotherapy') $rs1->fields['src'] = 'Radiotherapy';
			if($rs1->fields['is_closed']=='f')
			{
				$disabled = '';
				$displayx = '';
			}
			
			if($rs1->fields['locid'] != '') # LAB
			{
				//$detail = '[<a href="?mod=laboratorium_nonheader&cmd=print_lab_kwitansi&locid='.$rs1->fields['locid'].'&{MYSID}" onClick="NewWindow(this.href,\'detaillab\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('detail').'</a>]';
				#$detail = '[<a href="?mod=lab_confirm_casier&locid='.$rs1->fields['locid'].'&{MYSID}" onClick="NewWindow(this.href,\'detaillab\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('detail').'</a>]';
				$detail = '[<a href="?mod=notes_pasien_detail&tipe=locid&regpid='.$regpid.'&id='.$rs1->fields['locid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'detailNotes\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('detail').'</a>]';
				$locid_nya = $rs1->fields['locid'];
				$cek_locid = $base->dbGetOne("SELECT locid FROM laboratory_order_chem WHERE locid = ".$locid_nya);
				if(!$cek_locid){
					$detail .= '<br><font color="red">[<a style="color:red:cursor:pointer" href="?mod=hapus_notes_pasien&tipe=locid&regpid='.$regpid.'&id='.$rs1->fields['locid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'detailNotes\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('hapus').'</a>]</font>';
				}
			} elseif($rs1->fields['romid'] != '' && $rs1->fields['src'] != 'Radiotherapy' ) { # RAD
				$detail = '[<a href="?mod=notes_pasien_detail&tipe=romid&type=rad&regpid='.$regpid.'&id='.$rs1->fields['romid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'detailNotes\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('detail').'</a>]';
			} elseif($rs1->fields['romid'] != '' && $rs1->fields['src'] == 'Radiotherapy' ) { # RAD
				$detail = '[<a href="?mod=notes_pasien_detail&tipe=romid&type=rdt&regpid='.$regpid.'&id='.$rs1->fields['romid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'detailNotes\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('detail').'</a>]';
			}  elseif($rs1->fields['ptid'] != '') { # TREAT
				$detail = '[<a href="?mod=notes_pasien_detail&tipe=ptid&regpid='.$regpid.'&id='.$rs1->fields['ptid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'detailNotes\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('detail').'</a>]';
			} elseif($rs1->fields['kode_trans'] != '') { # OBAT
        $detail = '[<a href="?mod=notes_pasien_detail&tipe=kode_trans&regpid='.$regpid.'&id='.$rs1->fields['kode_trans'].'&'.MYSID.'" onClick="NewWindow(this.href,\'detailNotes\',\'1000\',\'500\',\'yes\');return false;">'.$base->getLang('detail').'</a>]';
			} 
			
			else {
				$detail = '<FONT COLOR="#C0C0C0">['.$base->getLang('detail').']</FONT>';
			}
				
			if(($rs1->fields['locid'] || $rs1->fields['romid'] || $rs1->fields['ptid'] )&&($from=='pasien')) # LAB, RAD, FISIO
				$none = 'none';
			
			if($rs1->fields['is_closed']=='t'){
				$none = 'none';
			}
			
			if ($rs1->fields['is_closed']=='t' ){
			
			$paus		= "disabled";
			}else {
			$paus		= "";
			}
			
			$tpl->assignDynamic('row',array(
				'VBGC'		=> ($rs1->fields['is_closed']=='t') ? '#CCCCCC' : '#EBEDED',
				//'VDATE'		=> $rs1->fields['note_date'],
				'VDATE'		=> $dp->dbtstamp2stringlong($rs1->fields['note_date']),
				'VBAGIAN'	=> $rs1->fields['src'],
				'VDESKRIPSI'=> nl2br(ereg_replace(" "," ",$rs1->fields['description'])),
				'VPETUGAS'	=> $rs1->fields['modify_id'] ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs1->fields['modify_id']) : '',
				'VDEL'		=> $rs1->fields['npid'],
				'VDETAIL'	=> $detail,
				'none'		=> $none,
				'paus'		=> $paus,
			));
			$tpl->parseConcatDynamic('row');
			$rs1->movenext();
		}
		
		$tpl->assign(array(
		'HAPUS'		=> "<input class='btn btn-default' type=button onclick='aksihapus();' value=".$base->getLang('Hapus')." class=buttons $disabled_hapus>",
		'LAST_MOD'	=> $this->get_var('mod'),
		//'ACKNOW' 	=> "<input type=button name=button value=Acknowledge class=buttons $disabled onclick=NewWindow('?mod=patient_notes_act&cmd=verify_user&regpid=$regpid','Verify','400','200','no');>",
        'ACKNOW' 	=> ($from=='pasien')? "<input class='btn btn-primary' type=\"button\" name=button value=Hapus class=buttons $disabled onclick=\"aksihapus();\">" : "<input class=\"btn btn-primary\" type=\"submit\" name=button value=Acknowledge class=buttons $disabled $displayx onclick=\"frm1.action='?mod=patient_notes_act&cmd=act_verify_user&regpid=$regpid';\">",
		'TUTUP'		=> ($this->get_var('mod')=='patient_list_notes') ? '<input class="btn btn-default" type=button value='.$base->getLang('Tutup').' onclick=window.close(); class=buttons>&nbsp;' : '',
		'CONYAKIN'      => $base->getLang('Anda yakin?'),
        'CONCECH'       => $base->getLang('Silahkan checklist data!'),
        ));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_detail_notes($base) /*{{{*/
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		//die ();
		$tpl = $base->_get_tpl('patient_notes_detail.html');
		$tpl->defineDynamicBlock('row');
		$id = $this->get_var('id');
		$type = $this->get_var('type');
		$regpid = $this->get_var('regpid');
		$tipe = $this->get_var('tipe');
		$hcid = $this->get_patient_default_hcid($base, $regpid);
		$ifirm_id = $base->dbGetone("SELECT a.ifirm_id FROM regpatient a WHERE a.regpid = $regpid");
    if( !$ifirm_id ) $fgid = "1";
    else
    {
     $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = '$regpid'");
    }

		//$base->db->debug=true;
		//sql eror handling ketika tidak ada tindakan RAD by rino
		if ($type == 'rad'){
		
		$sql_tindakan = "SELECT count (ro.romid) 
			FROM radiologi_order ro 
			INNER JOIN radiologi_setup rs ON ro.rsid = rs.rsid
			INNER JOIN (SELECT regpid,fgid,is_inpatient FROM regpatient) r ON ro.regpid = r.regpid 
			INNER JOIN (SELECT rgrid, rad_group_name FROM radiologi_group) rg ON rg.rgrid = rs.rgrid
			LEFT JOIN (SELECT hcid, class_name FROM hotel_class) hc ON hc.hcid = COALESCE(ro.hcid,0) 
			WHERE ro.romid = $id";
			$cek_tindakan = $base->dbgetOne($sql_tindakan);
			 if($cek_tindakan == 0){
           $this->tpl = $base->getMessagePage('<b><font color="red">PERHATIAN<br> Tindakan Sudah Dihapus<br></font></b><br><input type="button" class="buttons" value="Kembali" onClick="window.close();">');
		  		return;
        	}
		}
		
		switch($tipe) {
			case 'ptid'		: # treat
						# cek
						$sqc = "SELECT 1 FROM patient_tindakan_list WHERE ptid = $id";
						$ada = $base->dbGetOne($sqc);
						if($ada == 1) 
							$sql = "SELECT c.pid, c.name_real, c.sex, AGE(DATE(now()), c.date_birth) as umur, b.regpid, 
															a.ptid as order, a.tgl_tindakan as tglorder, e.ifirm_name, b.is_inpatient, 
															f.name_real as dokter, b.current_dept_nr, b.current_bed_nr, d.tdkname as tindakan, g.tarif_tdk as tarif
											FROM patient_tindakan_list a, regpatient b LEFT JOIN insurance_firm e ON e.ifirm_id = b.ifirm_id, 
														person c, poly_tdk_list d, person f, poly_tdk_tarif g
											WHERE a.regpid = b.regpid AND b.pid = c.pid AND a.ptiid = d.ptiid AND 
														g.ptiid = d.ptiid AND g.fgid = b.fgid AND g.ttid = f.ttid AND
														g.hcid = (CASE WHEN b.is_inpatient = 'f' THEN 0 ELSE (SELECT x.hcid FROM vhotel_allbed x WHERE x.hbid = b.current_bed_nr) END) AND 
														a.doctor_id_k = f.pid AND a.ptid = $id";
						else
							$sql = "SELECT c.pid, c.name_real, c.sex, AGE(DATE(now()), c.date_birth) as umur, b.regpid, 
															a.ptid as order, a.tgl_tindakan as tglorder, e.ifirm_name, b.is_inpatient, 
															f.name_real as dokter, b.current_dept_nr, b.current_bed_nr, d.tdkname as tindakan, g.amount as tarif
											FROM patient_tindakan a, regpatient b LEFT JOIN insurance_firm e ON e.ifirm_id = b.ifirm_id, 
															person c, poly_tdk_list d LEFT JOIN , person f, bill_patient_row g
											WHERE a.regpid = b.regpid AND b.pid = c.pid AND a.ptiid = d.ptiid AND 
														g.bphid = 3 AND g.bill_id = a.ptid AND g.regpid = b.regpid AND 
														a.doctor_id = f.pid AND a.ptid = $id";
											
						$title = $base->getLang('Tindakan Poliklinik Rehab Medik');
						break;
			case 'romid'	: # rad
				
				if($type == 'rdt'){
					$sql = "SELECT d.pid, d.name_real, d.sex, AGE(DATE(now()), d.date_birth) as umur, c.regpid, 
														a.rtomid as order, a.tgl_order as tglorder, e.ifirm_name, c.is_inpatient, 
														f.name_real as dokter, c.current_dept_nr, c.current_bed_nr, g.jenis_periksa as tindakan, 
														h.tarif_khusus as tarif,b.is_cito
										FROM radio_therapy_order_mst a LEFT JOIN person f ON f.pid = a.tester_id, radio_therapy_order b, 
													regpatient c LEFT JOIN insurance_firm e ON e.ifirm_id = c.ifirm_id, 
													person d, radio_therapy_setup g, radio_therapy_tarif h 
										WHERE a.rtomid = b.rtomid AND a.regpid = c.regpid AND c.pid = d.pid AND 
													b.rtsid = g.rtsid AND g.rtsid = h.rtsid AND h.fgid = c.fgid 
										AND h.hcid = (CASE WHEN c.is_inpatient = 'f' THEN 0 ELSE b.hcid END) AND a.rtomid = $id";
						$title = $base->getLang('Radiotherapy');
					} else {

						$sql = "SELECT d.pid, d.name_real, d.sex, AGE(DATE(now()), d.date_birth) as umur, c.regpid, 
														a.romid as order, a.tgl_order as tglorder, e.ifirm_name, c.is_inpatient, 
														f.name_real as dokter, c.current_dept_nr, c.current_bed_nr, g.jenis_periksa as tindakan, 
														h.tarif_khusus as tarif,b.is_cito
										FROM radiologi_order_mst a LEFT JOIN person f ON f.pid = a.tester_id, radiologi_order b, 
													regpatient c LEFT JOIN insurance_firm e ON e.ifirm_id = c.ifirm_id, 
													person d, radiologi_setup g, radiologi_tarif h 
										WHERE a.romid = b.romid AND a.regpid = c.regpid AND c.pid = d.pid AND 
													b.rsid = g.rsid AND g.rsid = h.rsid AND h.fgid = c.fgid AND h.hcid = (CASE WHEN c.is_inpatient = 'f' THEN 0 ELSE (SELECT x.hcid FROM vhotel_allbed x WHERE x.hbid = c.current_bed_nr) END) AND a.romid = $id";
						$title = $base->getLang('Radiologi');
					}
						
						break;
			case 'locid'	: # lab
			
			
			// update query Dikdik
			//tambahan by zuly
			$sql		= "
			SELECT k.nama_bebas, k.pid,k.regpid, k.current_dept_nr,n.ifirm_name,n.fgid,k.current_bed_nr,doc.name_real as dokter, AGE(DATE(now()), m.date_birth) as umur ,j.* FROM (
	SELECT * 
	FROM (SELECT 
			a.lodid,a.locid as order,b.order_date as tglorder,b.finish_date,b.finish_note,c.lpid,
			b.regpid as reg_pas,c.lpname as tindakan, c.is_header,
			CASE when a.lpid_parent is null then 
			a.lpid ELSE a.lpid_parent END as lpid_header,
			a.lpid_parent, CASE when a.lpid_parent is null then 
			e.lpgrname ELSE (select y.lpgrname 
			from laboratory_param x,lab_paramgroup y 
			where x.lpgid= y.lpgid 
			AND x.lpid = a.lpid_parent) 
			END as lpgrname,
			c.lpname,a.result,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable ,a.is_cito,
			a.nnormal_sub,a.nnormal, c.urutan,e.lpgid, c.tipe_hasil,c.is_header,a.no_urut,a.id_parent
			FROM laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c 
			LEFT JOIN lab_paramgroup e ON(c.lpgid=e.lpgid) 
	WHERE a.locid=b.locid AND a.lpid=c.lpid AND a.locid=".$id." ) as aa

	ORDER BY aa.lodid,aa.no_urut,aa.id_parent, aa.lpid_header,aa.lpid_parent 
	DESC,aa.urutan,LOWER(aa.lpname)
	) as j
LEFT JOIN regpatient k ON (reg_pas = k.regpid)
LEFT JOIN insurance_firm n ON (k.ifirm_id = n.ifirm_id)
LEFT JOIN person m ON (k.pid = m.pid)
LEFT JOIN person doc ON (k.doctor_id = doc.pid)
";
	
/*
						$sqlxx = "SELECT d.pid, d.name_real, d.sex, AGE(DATE(now()), d.date_birth) as umur, c.regpid, 
														a.locid as order, a.order_date as tglorder, e.ifirm_name, c.is_inpatient, 
														f.name_real as dokter, c.current_dept_nr, c.current_bed_nr, g.lpname as tindakan, 
														h.tarif
										FROM laboratory_order_chem a LEFT JOIN person f ON f.pid = a.tester_id, laboratory_order_chem_detail b, 
													regpatient c LEFT JOIN insurance_firm e ON e.ifirm_id = c.ifirm_id, 
													person d, laboratory_param g, laboratory_tarif h
										WHERE a.locid = b.locid AND a.regpid = c.regpid AND c.pid = d.pid AND
														b.lpid = g.lpid AND g.lpid = h.lpid AND h.fgid = c.fgid AND h.hcid = (CASE WHEN c.is_inpatient = 'f' THEN 0 ELSE (SELECT x.hcid FROM vhotel_allbed x WHERE x.hbid = c.current_bed_nr) END) AND a.locid = $id";

*/

//echo "<pre>".$sql."</pre>";

						$title = $base->getLang('Laboratorium');
						break;
			case 'kode_trans' : 
				$sql = " SELECT a.nama_pasien,d.name_formal,e.sex,c.regpid,
									get_doctor_name(c.doctor_id) as dokter,e.pid,c.no_reg,a.kode_trans,DATE(a.tanggal) as tglorder,c.current_dept_nr,f.ifirm_name,
								  b.nama_barang,g.selling as harga,a.kode_trans as order,AGE(DATE(now()), e.date_birth) as umur ,b.kode_brg,b.kode_trans_d
									FROM transaksi_daily a 
									LEFT JOIN transaksi_daily_d b ON (a.kode_trans = b.kode_trans)
									JOIN regpatient c ON (a.noreg = c.regpid)
									JOIN department d ON (c.current_dept_nr = d.did)
									JOIN person e ON (c.pid = e.pid)
									LEFT JOIN insurance_firm f ON (e.ifirm_id = f.ifirm_id)
									LEFT JOIN mst_harga_perusahaan g ON (b.kode_brg = g.kode_brg AND g.fgid = $fgid AND g.hcid = $hcid)
									WHERE a.kode_trans = $id";
		
			default: 
		}		
		$rs = $base->dbQuery($sql);

		$regpid_note 	= $rs->fields['regpid'];
		$sql_info_note 	= "SELECT a.* FROM person a, regpatient b WHERE a.pid=b.pid AND b.regpid={$regpid_note}";
		$rs_info_note	= $base->dbQuery($sql_info_note);
					
		if($rs->fields['is_inpatient'] == 't') # RI
			//$vunit = $base->dbGetOne("SELECT COALESCE(class_name, '') || ' - ' || COALESCE(room_nr, '') || ' - ' || COALESCE(bed_nr, '') FROM vhotel_allbed WHERE hbid = " . $rs->fields['current_bed_nr']);
			$vunit = $base->dbGetOne("SELECT COALESCE(class_name) || ' - ' || COALESCE(room_nr) || ' - ' || COALESCE(bed_nr) FROM vhotel_allbed WHERE hbid = " . $rs->fields['current_bed_nr']); 
		else # RJ
			$vunit = $base->dbGetOne("SELECT name_formal FROM department WHERE did = " . $rs->fields['current_dept_nr']);
//echo $rs->fields['dokter'].' tes '.$this->get_var('tipe');
			if($tipe == 'kode_trans'){
				$tambahan = " SATUAN";
			}
		$tpl->assign(array(
			'TITLE_DETAIL'					=>	$title,
			'rm'							=>	$base->getLang('No. RM'),
			'nama'							=>	$base->getLang('Nama'),
			'sex'							=>	$base->getLang('Sex'),
			'umur'							=>	$base->getLang('Umur'),
			'noreg'							=>	$base->getLang('No. Reg'),
			'order'							=>	$base->getLang('No. Order'),
			'unit'							=>	$base->getLang('Unit'),
			'penjamin'						=>	$base->getLang('Penjamin'),
			'dokter'						=>	$base->getLang('Dokter'),
			'tglorder'						=>	$base->getLang('Tgl Order'),
			'ITEM'							=>	$base->getLang('Item'),
			'PRICE'							=>	$base->getLang('Harga'),
			'vrm'							=>	$this->get_medical_record_id($rs->fields['pid']),
			//'vnama'							=>	$rs->fields['nama_bebas'],
			'vnama'							=>	$rs_info_note->fields['name_real'],
			//'vsex'							=>	($rs->fields['sex'] == 'f') ? $base->getLang('Perempuan') : $base->getLang('Laki-laki'),
			'vsex'							=>	($rs_info_note->fields['sex'] == 'f') ? $base->getLang('Perempuan') : $base->getLang('Laki-Laki'),
			'vumur'							=>	str_replace('years', 'thn', str_replace('mons', 'bln', str_replace('days', 'hr', $rs->fields['umur']))),
			'vnoreg'						=>	$this->get_admit_id($rs->fields['regpid']),
			'vorder'						=>	$rs->fields['order'],
			'vunit'							=>	$vunit,
			'tambahan'					=> $tambahan,
			'vpenjamin'						=>	$rs->fields['ifirm_name'],
			'vdok'							=>	$this->get_var('tipe') ? $rs->fields['dokter'] : $base->dbGetOne("SELECT p.name_real FROM person p WHERE p.pid=(SELECT x.doctor_id FROM laboratory_order_chem x WHERE  x.locid={$id})"),
			'vtglorder'						=>	$rs->fields['tglorder'],
		));
		
		if(!$rs->EOF) while(!$rs->EOF) {
		
		if ($tipe =='locid')
		{
			if($rs->fields['is_cito'] =='t')
			{
				$cito_stat = '<b><i><font color="red">[CITO]</font></i></b>';
				$cito_val = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_cito_lab'");
				$x_cito = 1 + $cito_val;
			}
			else
			{
				$cito_stat='';
				$x_cito = 1;
			}
		}
		else if($tipe =='romid')
		{
			if($rs->fields['is_cito'] =='t')
			{
				$cito_stat = '<b><i><font color="red">[CITO]</font></i></b>';
				$cito_val = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_cito_rad'");
				$x_cito = 1 + $cito_val;
			}
			else
			{
				$cito_stat='';
				$x_cito = 1;
			}
		}
		else
		{
			$cito_stat='';
		}
	

		$itemx			= $rs->fields['tindakan'].' '.$cito_stat;
		$parent				= $rs->fields['lpid_parent'];
		//$sub_data = @unserialize($rs->fields['subdata']);
		$parlab = '';
		//End cucu dan cicit pemeriksaan
	
		if (($tindakan !="") AND ($parent == "") AND ($rs->fields['id_parent']==1))
		{
			$itemx		= $rs->fields['tindakan'].'&nbsp;&nbsp;'.$cito_stat;
		}
		else if($rs->fields['id_parent']==2)
		{
			$itemx		= "&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['tindakan'];
		}
		else if($rs->fields['id_parent']==3)
		{
			$itemx		= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['tindakan'];
		}
		else if($rs->fields['id_parent']==4)
		{
			$itemx		= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['tindakan'];
		} 
	
		#var_dump($rs->fields["is_header"]);

		$hcid_pas = $base->dbGetOne("SELECT C.hcid FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid,regpatient D
							WHERE A.hbid=D.current_bed_nr AND D.regpid={$rs->fields['regpid']}");
		
		if($hcid_pas == '')
		{
			$hcid_pas=0;
		}
		
		if(($parent == '') ) //and ($rs->fields["is_header"]=='t'))
		{			
			if ($tipe =='locid')
			{
				if($rs->fields['fgid'] != '')
				{
					$harga = $this->format_money($base, ($base->dbGetOne("SELECT tarif FROM laboratory_tarif WHERE lpid = " . $rs->fields['lpid']." AND hcid=".$hcid_pas." AND fgid={$rs->fields['fgid']}")*$x_cito));
				}
				else
				{
					$harga = $this->format_money($base, ($base->dbGetOne("SELECT tarif FROM laboratory_tarif WHERE lpid = " . $rs->fields['lpid']." AND hcid=".$hcid_pas)*$x_cito));
				}
			}
			else if ($tipe =='romid')
			{
				$harga = $this->format_money($base, ($rs->fields['tarif']*$x_cito));
			}
			else
			{
				$harga = $this->format_money($base, $rs->fields['tarif']);
			}
		}
		else
		{
			$harga = '';
		}

		if($tipe == 'kode_trans'){
	
			$itemx = $rs->fields['nama_barang'];
      $harga = $this->format_money($base,$rs->fields['harga']);
	
			if($rs->fields['kode_brg'] == 'OBT00000'){
				$harga = 0;
				$sql_racikan = "SELECT b.nama_brg, a.banyak, a.kode_satuan,g.selling
            FROM transaksi_daily_puyer_d a
            INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
						LEFT JOIN mst_harga_perusahaan g ON (b.kode_brg = g.kode_brg AND g.fgid = $fgid AND g.hcid = $hcid)
            WHERE kode_trans_d = ".$rs->fields['kode_trans_d']."
            ORDER BY a.kode_trans   ";
				$cols = 2;
				$disp = "none";
				$rs_racikan = $base->dbQuery($sql_racikan);
				if(!$rs_racikan->EOF){
					while(!$rs_racikan->EOF){
						$itemx .= "<br> - ".$rs_racikan->fields['nama_brg'].'<font style="float:right"> '.$this->format_money($base,$rs_racikan->fields['selling']).'</font>';
						$rs_racikan->moveNext();
					}
				}				

			}else{
				$cols = 1;
				$disp = "";
			}		
    }


			$tpl->assignDynamic('row', array(
				'VITEM'			=>	$itemx,
				'VPRICE'		=>	$harga,
				'VROW_SUB'		=>  $parlab,
				'cols'			=> $cols,
				'disp'			=> $disp,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_add_notes($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_notes_add.html');
		$dp = new dateparse;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$this->_fill_static_notes($base,$tpl,$regpid,$pid);
		$tpl->assign(array(
			'SAVE'		=> $base->getLang('Simpan'),
			'KEMBALI'	=> $base->getLang('Kembali'),
			'FROM'		=> $this->get_var('from',''),
			'DATENOW'	=> $dp->get_combo_option_date(date('d')),
			'MONTHNOW'	=> $dp->get_combo_option_month_long(date('m')),
			'YEARNOW'	=> $dp->get_combo_option_year(date('Y'),date('Y')-3,date('Y')+2),
			'PETUGAS'	=> $_SESSION['userdata']->login_name,					
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_add_notes($base) /*{{{*/
	{
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$data = $this->P;
		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['note_date'] = $data['thn'].'-'.$data['bln'].'-'.$data['tgl'].' '.date("H:i:s");
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
		
		$sql = "select * from note_patient where 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli= $base->db->getInsertSql($rs,$data);
		$base->kfgc['soft_error'] = true;
		$base->db->beginTrans();
		$ok  = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kfgc['soft_error'] = false;
		die("<script language='javascript'>window.location.replace('?mod=patient_notes&regpid=$regpid&pid=$pid&from=".$this->get_var('from')."&".MYSID."');</script>");
	} /*}}}*/
	
	function sub_verify_user($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_notes_verify_acknowledge.html');
		$tpl->assign(array(
			'REGPID'	=> $this->get_var('regpid'),
			'TITLE'	=> ($this->get_var('msg')=='salah') ? 'Password Salah' : '&nbsp;',
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_verify_user($base) /*{{{*/
	{
	
			
		$bypass_check_password = true;

		$pid = $_SESSION['userdata']->pid;
		$regpid = $this->get_var('regpid');
		$pass = $this->get_var('pass');
		$real_pass = $base->dbGetOne("select login_pass from web_users where pid='$pid'");
		if(md5($pass)==$real_pass || $bypass_check_password)
		{
		
				$c		= $this->get_var('del');
				foreach ($c as $id => $v)
				{
					$sql = "update note_patient set is_closed='t' where regpid='$regpid' and npid='$v'";
					$ok  = $base->dbQuery($sql);
				}

		}
		else
		{
			die("<script language='javascript'>document.location='?mod=patient_notes_act&cmd=verify_user&regpid=$regpid&msg=salah';</script>");
		}
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	} /*}}}*/

	function sub_del_notes($base) /*{{{*/
	{
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$del = $this->get_var('del');
		if($_SESSION['userdata']->is_admin=='t')
		{
			if(!empty($del))
			{
				foreach($del as $k => $v)
				{
					$sql = "delete from note_patient where npid='$v'";
					$ok = $base->dbQuery($sql);
					if(!$ok)
					{
		
					}
					else
					{
		
					}
				}
			}
		}
		$mod = $this->get_var('last_mod');
		die("<script language='javascript'>window.location.replace('?mod=".$mod."&regpid=$regpid&pid=$pid&from=".$this->get_var('from')."&".MYSID."');</script>");
	} /*}}}*/

	function sub_hapus_notes($base){
	$regpid = $this->get_var('regpid');
	$locid = $this->get_var('id');

	$cek_lagi = $base->dbGetOne("SELECT locid FROM laboratory_order_chem WHERE locid = ".$locid);

	if(!$cek_lagi){
		$ok = $base->dbQuery("DELETE FROM note_patient WHERE locid = $locid AND regpid = $regpid");
	}

	if($ok){
		die("<script language='javascript'>alert('hapus berhasil');window.close();</script>");
	}

	}

	function sub_crontab_save_final_askep($base) /*{{{*/
	{
		myprint_r('START OF FUNCTION "crontab_save_final_askep"');

		$base->db->beginTrans();
		$base->kcfg['soft_error'] = true;

		$user_id = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
		$ok = $base->dbQuery("UPDATE askep_data_list SET final_id = $user_id, final_time = now(), is_final = TRUE
			WHERE adlid IN (
				SELECT a.adlid FROM askep_data_list a
				INNER JOIN regpatient b ON a.regpid = b.regpid
				WHERE a.is_final IS NOT TRUE
					AND b.is_discharged IS TRUE
					AND AGE(now(), b.discharge_date) > INTERVAL '48 hours');");

		echo('Error: ' . $base->db->errormsg());

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			echo('D.E.B.U.G');
		} else {
			$base->db->commitTrans();
		}

		myprint_r('END OF FUNCTION "crontab_save_final_askep"');
		die();
	} /*}}}*/

  function sub_printAskepForm (&$base) /*{{{*/
		{
			 //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			

            // $tpl = $base->_get_tpl('one_var.html');
						//INI VERSI LAMA:   $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepForm.html');
		$landscape = $this->get_var('landscape', '', 'txt');

    if ($landscape == 'yes') {
        $tpl = $base->_get_tpl('e_sign/printAskepFormLandscape.html');
    } else {
        $tpl = $base->_get_tpl('e_sign/printAskepForm.html');
    }
	
            loadClass('dateparse');
            $dp = New DateParse;

            $adlid = intval($this->get_var('adlid'));

            $sql = "SELECT *, d.name_real AS nama_lengkap
                    FROM askep_data_list a, askep_list b, regpatient c, person d
                    WHERE b.alid = a.alid AND c.regpid = a.regpid AND d.pid = c.pid AND a.adlid = $adlid";
            $rs = $base->dbQuery($sql);
            // $rs = $base->db->Execute($sql, array($adlid));

	    $regpid = $rs->fields['regpid'];

            $data_raw = json_decode($rs->fields['data_json'], true);
            // Flatten nested format triase: {"key": {"value": "...", "label": "...", "type": "..."}} → {"key": "..."}

	    if (is_array($data_raw)) {

                // Flatten nested format: {"key": {"value": "...", "label": "...", "type": "..."}} → {"key": "..."}
                $data_raw = array_map(function($val) {
                    if (is_array($val) && isset($val['value'])) {
                        return $val['value'];
                    }
                    return $val;
                }, $data_raw);

                array_walk_recursive($data_raw, function(&$item, $key) {
                    if (is_string($item)) {
                        $item = str_replace(array("'", '"'), '', $item);
                        $item = str_replace('\\', '/', $item);
                    }
                });

            } else {
                $data_raw = array();
            }

            $data = json_encode($data_raw);

            $t = $rs->fields['form_data'];
	    $t = $this->renderForeach($t, $data_raw);
            $judul = $rs->fields['listname'];

            /*
            $frm = $rs->fields['form_data'];
            print_r(@$this->html_to_obj($frm));
            */

            $udah = array();
            foreach ($data as $k => $v)
            {
                $udah[$k] = 1;

                if (is_array($v))
                {
                    $s = '';
                    foreach ($v as $kk => $vv)
                    {
                        if ($s != '') $s .= ", ";

                        if(strpos($vv, 'askep_image/') !== FALSE){
                            //$vv = KCFG_BASEDIR.$vv;
                        }

                        $s .= $vv;
                    }

                    $t = str_replace('{'.strtolower($k).'}', $s, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $s, $t);

                }
                else
                {
                    if(strpos($v, 'askep_image/') !== FALSE){
                        //$v = KCFG_BASEDIR.$v;
                        if($k=='paraf_doctor')
                        $t = str_replace('<img id="image_paraf_doctor" src="">', '<img id="image_paraf_doctor" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);

                        if($k=='paraf_pasien')
                        $t = str_replace('<img id="image_paraf_pasien" src="">', '<img id="image_paraf_pasien" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);
                    }

                    // Gambar TTD petugas triase (base64 data URL)
                    if ($k == 'paraf_employee' && !empty($v)) {
                        $t = str_replace('id="image_paraf_0" src=""', 'id="image_paraf_0" src="'.$v.'"', $t);
                        $t = str_replace('"display:none; width:100%; height:100%; object-fit:contain;"', '"display:block; width:100%; height:100%; object-fit:contain;"', $t);
                        continue;
                    }
                    // Tanggal & waktu TTD
                    if ($k == 'tanggal_ttd' && !empty($v)) {
                        $t = str_replace('name="tanggal_ttd" id="tanggal_ttd"', 'name="tanggal_ttd" id="tanggal_ttd" value="'.$v.'"', $t);
                        continue;
                    }
                    if ($k == 'waktu_ttd' && !empty($v)) {
                        $t = str_replace('name="waktu_ttd" id="waktu_ttd"', 'name="waktu_ttd" id="waktu_ttd" value="'.$v.'"', $t);
                        continue;
                    }

                    $data_txt = nl2br($v);

                    $t = str_replace('{'.strtolower($k).'}', $data_txt, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $data_txt, $t);
                }
            }

            // Replace variabel template triase yang tidak ada di data_json
            $alid_triase_cfg = (int)($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='alid_triase' LIMIT 1") ?: 629);
            if ((int)$rs->fields['alid'] == $alid_triase_cfg) {
                $base->dbsetMode(ADODB_FETCH_ASSOC);
                $pt = $base->dbQuery("SELECT pt.tahun_lahir, get_name(pt.doctor_id) AS nama_dokter,
                                      pt.name_real AS nama_pasien,
                                      TO_CHAR(pt.waktu_kedatangan, 'DD-MM-YYYY HH24:MI') AS waktu_datang
				      , pt.create_id
                                      FROM patient_triase pt
                                      JOIN askep_data_list adl ON adl.adlid = pt.adlid::int
                                      WHERE adl.regpid = $regpid LIMIT 1");
                $petugas_triase = $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . (int)$pt->fields['create_id']);
                if (!$pt->EOF) {
                    $t = str_replace('{VTAHUN_LAHIR}',   $pt->fields['tahun_lahir'],  $t);
                    $t = str_replace('{VNAMA_DOKTER}',   $pt->fields['nama_dokter'],  $t);
                    $t = str_replace('{VPETUGAS_TRIASE}',$petugas_triase,              $t);
                    $t = str_replace('{VNAMA_PASIEN}',   $pt->fields['nama_pasien'],  $t);
                    $t = str_replace('{VWAKTU_DATANG}',  $pt->fields['waktu_datang'], $t);
                    $t = str_replace('{VDOCTOR_ID}',     '',                          $t);
                }
            }

            //std values
	    $sql = "SELECT (CASE WHEN COALESCE(a.title_bebas, b.title) IS NULL THEN '' ELSE COALESCE(a.title_bebas, b.title) END)||' '||(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,
                        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,
                        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')||' '|| COALESCE(d.room_nr, '') || ' - ' ||COALESCE(d.bed_nr,0)) AS class_name,
                        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place,COALESCE(g.ifirm_name, 'UMUM') as penjamin, b.nat_id_nr
                    FROM person b
                    LEFT JOIN regpatient a ON b.pid = a.pid
                    LEFT JOIN department c ON a.current_dept_nr = c.did
                    LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                    LEFT JOIN person e ON a.doctor_id = e.pid
                    LEFT JOIN general f ON a.regpid = f.regpid
                    LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
                    WHERE a.regpid = ".$rs->fields['regpid'];
            $rs_header = $base->dbQuery($sql);

            // echo $this->myprint_r($t);

            $form_data = json_decode($rs->fields['data_json'], true);
            // Flatten nested format triase sebelum sanitize dan encode ke MYJSON
            if (is_array($form_data)) {
                $form_data = array_map(function($val) {
                    return (is_array($val) && isset($val['value'])) ? $val['value'] : $val;
                }, $form_data);
            } else {
                $form_data = array();
            }

	    $this->handleAskepValues($form_data);
            $data_json = json_encode($form_data);
 	   $tpl->assign('DATA_BODY', $t);
        
        $sqld = "SELECT a.nama,a.pid FROM list_dokter a";
            $rsd = $base->dbquery($sqld);
		$sqlp = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
            $rsp = $base->dbquery($sqlp);


        $dataHeaderPatient = array(
            'PID'               => $pid,
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),

                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'          => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
        
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'nik' 											=> $rs_header->fields['nat_id_nr'],
                'judul'                     => $judul,
		'RS_LOGO_PRINT_NOTXT' => $base->dbGetOne("select data from configs where confname='logo_print_notxt'"),
    );

	$opt_doctor = $opt_doctor_dpjp = $opt_nurse = $opt_nurse_login = $opt_emp = '';
        $sql_emp = $this->_comboDoctorNurse($base);
        $rs_emp = $base->dbQuery($sql_emp);
        while (!$rs_emp->EOF)
        {
            if ($rs_emp->fields['is_doctor'] == 't')
                $opt_doctor .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

						if ($rs_emp->fields['is_nurse'] == 't') {
								$opt_nurse .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';
								$selected = ($rs_emp->fields['pid'] == $this->S['userdata']->pid) ? "selected" : "";
								$opt_nurse_login .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';
						}

            $opt_emp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

            $rs_emp->MoveNext();
        }

          $rs_antibiotik = $base->dbQuery("SELECT t.nama_pasien,t.noreg , td2.kode_brg as kode_brg, m.nama_brg as nama_barang
                    FROM transaksi t
                    LEFT JOIN transaksi_d td2 ON td2.kode_trans = t.kode_trans
                    LEFT JOIN mst_barang m ON td2.kode_brg = m.kode_brg
                   	WHERE m.kode_benbrg ='M002' AND t.noreg = $regpid");

          $opt_antibiotik = '';
          while (!$rs_antibiotik->EOF)
            {
                $opt_antibiotik .= '<option value="'.$rs_antibiotik->fields['kode_brg'].' - '.$rs_antibiotik->fields['nama_barang'].'">'
                     . $rs_antibiotik->fields['nama_barang']
                     . '</option>';

                $rs_antibiotik->MoveNext();
            }

	  $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
	  $ifirm_icd10 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'insurance_mandatory_for_icd10'");
            $ifirm_icd10 = explode(',', $ifirm_icd10);
            $show_icd10_admedika = 'f';
            if(in_array($ifirm_id, $ifirm_icd10)){
                $show_icd10_admedika = 't';
            }

        $tpl->assign(array(
		'SHOW_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? '' : 'display:none;',
                'HIDE_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? 'display:none;' : '',
                'PRINT'             => 't',
                'opt_doctor'               => $opt_doctor,
                'opt_nurse'                => $opt_nurse,
                'opt_emp'                  => $opt_emp,
                'opt_doctor_dpjp'					 => $opt_doctor_dpjp,
                'opt_nurse_login' 				 => $opt_nurse_login,
                'PID'               => $pid,
                'ALID'              => $rs->fields['alid'],
                'ADLID'             => $rs->fields['adlid'],
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),
								'IS_CONVERT_PDF'    => $this->get_var('from', '', 'txt') == 'convert_pdf' ? 't' : 'f',

                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'nik' 											=> $rs_header->fields['nat_id_nr'],
                'judul'                     => $judul,
								'DOCTOR_LIST' => str_replace(array('<select name="def_doc_id" >', '</select>'), array('',''), $rsd->getMenu2('def_doc_id','',true,false,0,'')),
												'NURSE_LIST' => str_replace(array('<select name="def_nurse_id" >', '</select>'), array('',''), $rsp->getMenu2('def_nurse_id','',true,false,0,'')),

								'TTD_USER'      => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
								'NAME_USER'     => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'"),
								'VPEMFISIK'			=> '&nbsp;',
								'VDIAG_AWAL'		=> '&nbsp;',
								'VTGL_REGIS'        => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '',

                'opt_antibiotik' => $opt_antibiotik,
    ));

            $this->_infors($base, $tpl);
            $this->info_rs($base, $tpl);
            //combo buat tenaga medis by rino 
            $sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status<>1";
            $rs_tenaga = $base->dbquery($sql_tenaga);
            $rs_tenaga2 = "";
            while(!$rs_tenaga->EOF){
                        $rs_tenaga2 .= '<option value="'.$rs_tenaga->fields['title'].'">'
                        .$rs_tenaga->fields['title'].
                        '</option>';
            $rs_tenaga->movenext();
            }
            $rs_tenaga2 .= '<option value="dokter">Dokter</option>';
            $tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);
            // khusus
            $slt_tegmed = "";
            $sql_tegmed = "SELECT a.pid, a.name_real, b.title
                    FROM person a 
                    JOIN tenaga_medis b ON a.tmid = b.tmid
                    WHERE a.tmid IN (15,16,17,18, 20)
                    UNION
                    SELECT a.pid, a.nama AS name_real, 'dokter'
                    FROM list_dokter_perawat a
                    where a.is_doctor IS TRUE
                    ORDER BY pid ASC;";
            $rs_tegmed = $base->dbquery($sql_tegmed);
            while(!$rs_tegmed->EOF){
                   $slt_tegmed .= '<option value="'.$rs_tegmed->fields['pid'].'" 
                        data-title="'.$rs_tegmed->fields['title'].'">'
                        .$rs_tegmed->fields['name_real'].
                     '</option>';
                   $rs_tegmed->movenext();
            }
            $tpl->assign('opt_khusus_new', $slt_tegmed);
            $this->tpl = $tpl;
 
        
        } /*}}}*/

  function sub_printAskepForm_old (&$base) /*{{{*/
  {
    //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $landscape = $this->get_var('landscape', '', 'txt');

    if ($landscape == 'yes') {
    	$tpl = $base->_get_tpl('e_sign/printAskepFormLandscape.html');
    } else {
	$tpl = $base->_get_tpl('e_sign/printAskepForm.html');
    }

    loadClass('dateparse');
    $dp = New DateParse;

    $adlid = intval($this->get_var('adlid'));

    $sql = "SELECT *, d.name_real AS nama_lengkap
        -- , (CASE WHEN a.is_final IS TRUE OR age(now(), a.tanggal) > INTERVAL '2 hours' 
        --     THEN TRUE ELSE FALSE END) AS is_final -- untuk last update > 2 jam dianggap final
        , (CASE WHEN a.is_final IS TRUE OR age(now(), c.discharge_date) > INTERVAL '48 hours' 
      THEN TRUE ELSE FALSE END) AS is_final -- untuk 2x24 jam setelah discharged, dianggap final
      FROM askep_data_list a, askep_list b, regpatient c, person d
      WHERE b.alid = a.alid AND c.regpid = a.regpid AND d.pid = c.pid AND a.adlid = $adlid";
    $rs = $base->dbQuery($sql);
    // $rs = $base->db->Execute($sql, array($adlid));
    
    $data_raw = json_decode($rs->fields['data_json'], true);
            // Flatten nested format triase: {"key": {"value": "...", "label": "...", "type": "..."}} → {"key": "..."}

            if (is_array($data_raw)) {

                // Flatten nested format: {"key": {"value": "...", "label": "...", "type": "..."}} → {"key": "..."}
                $data_raw = array_map(function($val) {
                    if (is_array($val) && isset($val['value'])) {
                        return $val['value'];
                    }
                    return $val;
                }, $data_raw);

                array_walk_recursive($data_raw, function(&$item, $key) {
                    if (is_string($item)) {
                        $item = str_replace(array("'", '"'), '', $item);
                        $item = str_replace('\\', '/', $item);
                    }
                });

            } else {
                $data_raw = array();
            }

            $data = json_encode($data_raw);

            $t = $rs->fields['form_data'];
            $t = $this->renderForeach($t, $data_raw); 
    $judul = $rs->fields['listname'];

    /*
    $frm = $rs->fields['form_data'];
    print_r(@$this->html_to_obj($frm));
    */

    $udah = array();
            foreach ($data as $k => $v)
            {
                $udah[$k] = 1;

                if (is_array($v))
                {
                    $s = '';
                    foreach ($v as $kk => $vv)
                    {
                        if ($s != '') $s .= ", ";

                        if(strpos($vv, 'askep_image/') !== FALSE){
                            //$vv = KCFG_BASEDIR.$vv;
                        }

                        $s .= $vv;
                    }

                    $t = str_replace('{'.strtolower($k).'}', $s, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $s, $t);

                }
                else
                {
                    if(strpos($v, 'askep_image/') !== FALSE){
                        //$v = KCFG_BASEDIR.$v;
                        if($k=='paraf_doctor')
                        $t = str_replace('<img id="image_paraf_doctor" src="">', '<img id="image_paraf_doctor" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);

                        if($k=='paraf_pasien')
                        $t = str_replace('<img id="image_paraf_pasien" src="">', '<img id="image_paraf_pasien" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);
                    }
		    
                    // Gambar TTD petugas triase (base64 data URL)
                    if ($k == 'paraf_employee' && !empty($v)) {
                        $t = str_replace('id="image_paraf_0" src=""', 'id="image_paraf_0" src="'.$v.'"', $t);
                        $t = str_replace('"display:none; width:100%; height:100%; object-fit:contain;"', '"display:block; width:100%; height:100%; object-fit:contain;"', $t);
                        continue;
                    }
                    // Tanggal & waktu TTD
                    if ($k == 'tanggal_ttd' && !empty($v)) {
                        $t = str_replace('name="tanggal_ttd" id="tanggal_ttd"', 'name="tanggal_ttd" id="tanggal_ttd" value="'.$v.'"', $t);
                        continue;
                    }
                    if ($k == 'waktu_ttd' && !empty($v)) {
                        $t = str_replace('name="waktu_ttd" id="waktu_ttd"', 'name="waktu_ttd" id="waktu_ttd" value="'.$v.'"', $t);
                        continue;
                    }

                    $data_txt = nl2br($v);

                    $t = str_replace('{'.strtolower($k).'}', $data_txt, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $data_txt, $t);
                }
            }
 

    $alid_triase_cfg = (int)($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='alid_triase' LIMIT 1") ?: 629);
    if ((int)$rs->fields['alid'] == $alid_triase_cfg) {
                $base->dbsetMode(ADODB_FETCH_ASSOC);
                $pt = $base->dbQuery("SELECT pt.tahun_lahir, get_name(pt.doctor_id) AS nama_dokter,
                                      pt.name_real AS nama_pasien,
                                      TO_CHAR(pt.waktu_kedatangan, 'DD-MM-YYYY HH24:MI') AS waktu_datang
                                      , pt.create_id
                                      FROM patient_triase pt
                                      JOIN askep_data_list adl ON adl.adlid = pt.adlid::int
                                      WHERE adl.regpid = ".$rs->fields['regpid']." LIMIT 1");
                $petugas_triase = $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . (int)$pt->fields['create_id']);
                if (!$pt->EOF) {
                    $t = str_replace('{VTAHUN_LAHIR}',   $pt->fields['tahun_lahir'],  $t);
                    $t = str_replace('{VNAMA_DOKTER}',   $pt->fields['nama_dokter'],  $t);
                    $t = str_replace('{VPETUGAS_TRIASE}',$petugas_triase,              $t);
                    $t = str_replace('{VNAMA_PASIEN}',   $pt->fields['nama_pasien'],  $t);
                    $t = str_replace('{VWAKTU_DATANG}',  $pt->fields['waktu_datang'], $t);
                    $t = str_replace('{VDOCTOR_ID}',     '',                          $t);
                }
            }


    //std values
    $sql = "SELECT COALESCE(a.title_bebas, b.title)||' '||(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,
        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,
        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')||' '|| COALESCE(d.room_nr, '') || ' - ' ||COALESCE(d.bed_nr,0)) AS class_name,
        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place,COALESCE(g.ifirm_name, 'UMUM') as penjamin, b.nat_id_nr
      FROM person b
      LEFT JOIN regpatient a ON b.pid = a.pid
      LEFT JOIN department c ON a.current_dept_nr = c.did
      LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
      LEFT JOIN person e ON a.doctor_id = e.pid
      LEFT JOIN general f ON a.regpid = f.regpid
      LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
      WHERE a.regpid = ".$rs->fields['regpid'];
    $rs_header = $base->dbQuery($sql);

    $form_data = json_decode($rs->fields['data_json'], true);
    if (is_array($form_data)) {
         $form_data = array_map(function($val) {
              return (is_array($val) && isset($val['value'])) ? $val['value'] : $val;
         }, $form_data);
    } else {
         $form_data = array();
    }
 
    $this->handleAskepValues($form_data); // diganti biar recursive - ihsan
    $data_json = json_encode($form_data);


    $tpl->assign('DATA_BODY', $t);

    $sqld = "SELECT a.nama,a.pid FROM list_dokter a";
    $rsd = $base->dbquery($sqld);
    $sqlp = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
    $rsp = $base->dbquery($sqlp);

    $regpid = $rs->fields['regpid'];
          $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
          $ifirm_icd10 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'insurance_mandatory_for_icd10'");
            $ifirm_icd10 = explode(',', $ifirm_icd10);
            $show_icd10_admedika = 'f';
            if(in_array($ifirm_id, $ifirm_icd10)){
                $show_icd10_admedika = 't';
            }

    $dataHeaderPatient = array(
      'PID'               => $pid,
      'IS_FINAL'          => $rs->fields['is_final'],
      'REGPID'            => $regpid,
      'MYJSON'            => $data_json,
      'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
      'RND'               => rand(999,999999),

      'PATH_ASSETS'               => './',
      'no_rm'                     => $rs_header->fields['norm'],
      'nama_lengkap'               => $rs_header->fields['name_real'],
      'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
      'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
      'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
      'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
      'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
      'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
      'dokter_pemeriksa'          => $rs_header->fields['doctor'],
      'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
      'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
      'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
      'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
      // 'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
      'photo'                     => '',
      'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
      'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
      'referrer_dr'               => $rs->fields['referrer_dr'],
      'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
      'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
      'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
      'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
      'VNOW'                      => date('d-m-Y'),
      'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
      'nik'                       => $rs_header->fields['nat_id_nr'],
      'judul'                     => $judul,
      'RS_LOGO_PRINT_NOTXT' => $base->dbGetOne("select data from configs where confname='logo_print_notxt'"),
    );

    $opt_doctor = $opt_doctor_dpjp = $opt_nurse = $opt_nurse_login = $opt_emp = '';
    $sql_emp = $this->_comboDoctorNurse($base);
    $rs_emp = $base->dbQuery($sql_emp);
    while (!$rs_emp->EOF) {
      if ($rs_emp->fields['is_doctor'] == 't')
        $opt_doctor .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

      if ($rs_emp->fields['is_nurse'] == 't') {
        $opt_nurse .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';
        $selected = ($rs_emp->fields['pid'] == $this->S['userdata']->pid) ? "selected" : "";
        $opt_nurse_login .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';
      }

      $opt_emp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

      $rs_emp->MoveNext();
    }

    $tpl->assign(array(
	    'SHOW_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? '' : 'display:none;',
                'HIDE_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? 'display:none;' : '',
      'opt_doctor'               => $opt_doctor,
      'opt_nurse'                => $opt_nurse,
      'opt_emp'                  => $opt_emp,
      'opt_doctor_dpjp'          => $opt_doctor_dpjp,
      'opt_nurse_login'          => $opt_nurse_login,
      'PID'               => $pid,
      'ALID'              => $rs->fields['alid'],
      'ADLID'             => $rs->fields['adlid'],
      'IS_FINAL'          => $rs->fields['is_final'],
      'REGPID'            => $regpid,
      'MYJSON'            => $data_json,
      'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
      'RND'               => rand(999,999999),
      'IS_CONVERT_PDF'    => $this->get_var('from', '', 'txt') == 'convert_pdf' ? 't' : 'f',

      'PATH_ASSETS'               => './',
      'no_rm'                     => $rs_header->fields['norm'],
      'nama_lengkap'               => $rs_header->fields['name_real'],
      'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
      'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
      'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
      'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
      'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
      'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
      'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
      'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
      'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
      'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
      'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
      // 'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
      'photo'                     => '',
      'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
      'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
      'referrer_dr'               => $rs->fields['referrer_dr'],
      'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
      'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
      'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
      'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
      'VNOW'                      => date('d-m-Y'),
      'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
      'nik'                       => $rs_header->fields['nat_id_nr'],
      'judul'                     => $judul,
      'DOCTOR_LIST' => str_replace(array('<select name="def_doc_id" >', '</select>'), array('',''), $rsd->getMenu2('def_doc_id','',true,false,0,'')),
      'NURSE_LIST' => str_replace(array('<select name="def_nurse_id" >', '</select>'), array('',''), $rsp->getMenu2('def_nurse_id','',true,false,0,'')),
      // 'HEADER'    => $this->printHeader($base, $dataHeaderPatient),
      'TTD_USER'      => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
      'NAME_USER'     => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'"),
      'VPEMFISIK'     => '&nbsp;',
      'VDIAG_AWAL'    => '&nbsp;',
      'VTGL_REGIS'        => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '',
    ));

    $this->_infors($base, $tpl);
    $this->info_rs($base, $tpl);

    $this->tpl = $tpl;

  } /*}}}*/

  function handleAskepValues(&$data) {
    	foreach ($data as &$value) {
      		if (is_array($value)) {
          		$this->handleAskepValues($value);
	      	} else {
        		$value = str_replace(array("'", '"'), '', $value);
        		$value = str_replace('\\', '/', $value);
        		if (strpos($value, 'askep_image/') !== false) {
         	 		$value = '../../../../../' . $value;
        		}
      		}
    	}	
  }

  function _comboDoctorNurse ($base, $param = '') /*{{{*/
  {
    $addSQL = "";
    $addJOIN = "";

    if ($param == 'nurse') $addSQL .= " AND is_nurse = 't'";
    elseif ($param == 'doctor') $addSQL .= " AND is_doctor = 't'";
    elseif ($param == 'doctor_op')
    {
      $addJOIN .= "INNER JOIN emp b ON b.pid = a.pid
                  INNER JOIN doctor_dept c ON c.empid = b.empid AND c.did IN (9, 20, 54, 250, 261, 298, 307, 310)";
      $addSQL .= " AND is_doctor = 't'";
    }
    elseif ($param == 'doctor_anas')
    {
      $addJOIN .= "INNER JOIN emp b ON b.pid = a.pid
                  INNER JOIN doctor_dept c ON c.empid = b.empid AND c.did = 66";
      $addSQL .= " AND is_doctor = 't'";
    }
    elseif ($param == 'nurse_ok')
    {
      $addJOIN .= "INNER JOIN emp b ON b.pid = a.pid
                  INNER JOIN doctor_dept c ON c.empid = b.empid AND c.did = 471";
      $addSQL .= " AND is_nurse = 't'";
    }

    $key = $this->get_var("q");

    if ($key != '')
      $addSQL .= " AND LOWER(TRIM(a.nama)) ILIKE LOWER('%$key%')";

    $sql = "SELECT DISTINCT TRIM(a.nama) AS nama, a.pid, b.ttd AS ttd_master, a.is_doctor, a.is_nurse
            FROM list_dokter_perawat a
            -- LEFT JOIN ttd_master b ON a.pid = b.pid
            LEFT JOIN emp b ON a.empid = b.empid
            $addJOIN
            WHERE a.is_dead = 'f' AND a.is_discharged = 'f' $addSQL
            ORDER BY nama";

    return $sql;
  } /*}}}*/

}
?>
