<?php
/**
 * Sarkodan <developer7@gmail.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
#loadClass('base.autoweb');
class penata_rekening extends Keuangan
{
	var $tpl = "";
	var $modname = "Penata Rekening";
	var $errmsg = '';
	
	
	//parameter 'base' is a caller class that extends base class
	function penata_rekening(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("penata_rekening: base class not loaded");
		
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("Penata Rekening: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if(method_exists($this,"sub_$submenu") && $submenu!='controller')
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
	}/*}}}*/
	
	function sub_pop_nurse_station($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pop_only.html');
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_nurse_station($base)/*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('pavilion.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$dp = new dateparse;
		
		$hnsid = $this->get_var('hnsid');
		$keyword = trim(str_replace("-","",$this->get_var('keyword')));
		$keyword = ($keyword=='')?'-1':$keyword;
		$sql = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
		$rs = $rscb = $base->dbQuery($sql);
		$cbns = $rscb->GetMenu2('hnsid',$hnsid,true,false,$size=0, $selectAttr='class="textbox"');
		
		// ---------- PENCARIAN -----------
		$sql = "";
		$tpl->assign(array(
			'VKEYWORD'	=> $this->get_var('keyword'),
			'CBNS'		=> $cbns,
		));
		$sql = "SELECT  a.name_real,b.regpid,a.pid,c.bed_prefix,c.bed_nr,d.room_prefix,d.room_nr,d.hnsid,d.hrid
				FROM    person a, regpatient b, hotel_bed c, hotel_room d
				WHERE   a.pid=b.pid
						AND b.current_bed_nr=c.hbid
						AND c.hrid=d.hrid
						AND b.is_discharged='f'
						AND b.is_inpatient='t'
						AND b.is_in_dept='t'";
		if($hnsid!='')
			$sql .= " AND d.hnsid=".$hnsid;
		if($keyword!='')
		{
			$sql .= " AND (LOWER(a.name_real) LIKE '%%".$keyword."%%'
							OR 
						 	a.pid='".@intval($keyword)."')";
		}
		
		$rsc = $base->dbQuery($sql);
		if($rsc->EOF)
		{
			$search_ok = false;
		}
		while(!$rsc->EOF)
		{
			$search_ok = true;
			// FOUND regpid
			$found_regpid .= " ".$rsc->fields['regpid'];
			$found_regpid = trim($found_regpid);
			$found_regpid = str_replace(" ",",",$found_regpid);
			// FOUND hrid
			$found_hrid .= " ".$rsc->fields['hrid'];
			$found_hrid = trim($found_hrid);
			$found_hrid = str_replace(" ",",",$found_hrid);
			$rsc->movenext();
		}
		// --------------------------------
		while(!$rs->EOF)
		{
			$bgcolor = ($rs->fields['hnsid']==$hnsid)?"#BFD5D5":"#7DAAAA";
			$tpl->assignDynamic('row',array(
				'VBGCOLOR'	=> $bgcolor,
				'VPAVILION'	=> $rs->fields['nurse_station_name'],
				'VHNSID'	=> $rs->fields['hnsid'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		if($hnsid=='' && !$search_ok)
		{
			$tpl->assign('rew' , '<tr align="center" bgcolor="#FFFFFF"><td colspan="6">Pasien tidak ditemukan</td></tr>');
			$this->tpl = $tpl;
			return;
		}

		if($search_ok)
		{
			$sql = "SELECT 	b.nurse_station_name,a.* FROM hotel_room a, hotel_nurse_station b
					WHERE 	a.hnsid=b.hnsid
							AND a.hrid IN(".$found_hrid.") 
					ORDER BY b.nurse_station_name";
		}
		else
		{
			$sql = "SELECT * FROM hotel_room WHERE hnsid=".$hnsid." ORDER BY hcid";
		}
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('rew' , "<tr><td>&nbsp;</td></tr>");
		}
		while(!$rs->EOF)
		{
			$room = '<tr bgcolor="#FFFFFF">
					  <td colspan="4">&nbsp;</td>
					</tr>
					<tr bgcolor="#AACECE">
					  <td colspan="4"><font color="#FFFFFF"><strong>'.$rs->fields['room_prefix'].$rs->fields['room_nr'].'</strong></font></td>
					</tr>';
								
			$sql = "SELECT  a.regpid,a.reg_date,b.hbid,b.bed_nr,b.bed_prefix,a.pid,c.name_real,c.name_marga,c.name_family
					FROM    regpatient a, hotel_bed b, person c
					WHERE   a.current_bed_nr=b.hbid
							AND a.pid=c.pid
							AND a.is_discharged='f'
							AND a.is_inpatient='t'
							AND a.is_in_dept='t'
							AND b.hrid=".$rs->fields['hrid']."";
			if($found_regpid!='')
				$sql .= " AND a.regpid IN(".$found_regpid.")";
			$sql .= "		ORDER BY b.bed_nr";
					#echo $sql."<br><br>\n\n";
			$rsp = $base->dbQuery($sql);
			
			if($rsp->EOF)
			{
				$tpl->assignDynamic('rew',array(
					'VROOM'				=> $room,
					'VBED'				=> '',
					'VRM'				=> '',
					'VTGLMASUK'			=> '',
					'VBGCOLOR2'			=> "#E7F1F1",
					'VCLASSROOMBED'		=> '',
				));
				$tpl->parseConcatDynamic('rew');
			}
			
			while(!$rsp->EOF)
			{
				$onclick = "popFullScreen(this.href);return false;";
				$rm = '<a href="?mod=pop_penata_rekening&cmd=patient_in_bed&pid='.$rsp->fields['pid'].'&regpid='.$rsp->fields['regpid'].'&'.MYSID.'" onClick="'.$onclick.'">
							'.$this->get_medical_record_id($rsp->fields['pid']).'
						</a>';
				$pasien = '	<a href="?mod=pop_penata_rekening&cmd=patient_in_bed&pid='.$rsp->fields['pid'].'&regpid='.$rsp->fields['regpid'].'&'.MYSID.'" onClick="'.$onclick.'">
								'.$rsp->fields['name_real'].'
							</a>';
				$tpl->assignDynamic('rew',array(
					'VROOM'				=> $room,
					'VBED'				=> $rsp->fields['bed_nr']." - ".$rsp->fields['bed_prefix'],
					'VRM'				=> $rm,
					'VTGLMASUK'			=> $dp->dbtstamp2stringlong($rsp->fields['reg_date']),
					'VBGCOLOR2'			=> "#E7F1F1",
					'VCLASSROOMBED'		=> $pasien,
				));
				$tpl->parseConcatDynamic('rew');
				$room = '';
				$rsp->movenext();
			}
			$rs->movenext();
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_patient_in_bed($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pr_patient_in_bed.html');
		$dp = new dateparse;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
	
		$is_askes = $this->check_patient_is_askes($base,$regpid);
		if($is_askes=='t')
		{
			$menu_askes = '	<td width="15%" align="center" bgcolor="#7DAAAA" style="border: outset #eeeeee 2px;"><a href="#" onclick="NewWindow(\'?mod=penata_rekening_frame&cmd=load_frame&pid='.$pid.'&regpid='.$regpid.'&action=paketaskes\',\'paketaskes\',screen.width - 10,screen.height - (screen.height/2) + 100,\'yes\');return false;"><strong><font color="#FFFFFF"><strong><font color="#FFFFFF">
								'.$base->getLang('Paket Askes').'</font></strong></a></td>
							<td>&nbsp;</td>';
		}
		
		$d = $this->get_var('d',date('d'));
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));		
		$dd = $this->get_var('dd',date('d'));
		$mm = $this->get_var('mm',date('m'));
		$yy = $this->get_var('yy',date('Y'));
		$_SESSION['pr']['periode']['d'] = $d;
		$_SESSION['pr']['periode']['m'] = $m;
		$_SESSION['pr']['periode']['y'] = $y;
		$_SESSION['pr']['periode']['dd'] = $dd;
		$_SESSION['pr']['periode']['mm'] = $mm;
		$_SESSION['pr']['periode']['yy'] = $yy;

		$sql = "SELECT 	a.*,b.name_real,b.sex,b.addr_str
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
						AND a.regpid=".$regpid."";
		$rs  = $base->dbQuery($sql);
		
		$vdisp_penj = ($rs->fields['ifirm_id']>0)?'':'none';
		
		//definisi paket kalo ada
		$paket_id = $rs->fields['paket_id'];
		
		$paket_name='NO Package';
		if ($paket_id > 0 )
		{
			$sql="select paket_name from paket_list where paket_id = $paket_id";
			$paket_name = $base->dbGetOne($sql);
		}		
		
		//--------------------
		
		$tpl->assign(array(
			'VTITLE'		=> $base->getLang('Penataan Rekening Pasien'),
			'VPID'			=> $pid,
			'VREGPID'		=> $regpid,
			
			'Nama Pasien'	=> $base->getLang('Nama Pasien'),
			'No. RM'		=> $base->getLang('No. Rekam medis'),
			'No. Registrasi'=> $base->getLang('No Registrasi'),
			'Tgl. Registrasi'=> $base->getLang('Tanggal Registrasi'),
			'Penjamin'		=> $base->getLang('Penjamin'),
			'Perusahaan'	=> $base->getLang('Perusahaan'),
			'Pegawai'		=> $base->getLang('Pegawai'),
			'No.Peg'		=> $base->getLang('No.Peg'),
			'Bagian'		=> $base->getLang('Bagian'),
			'Hubungan'		=> $base->getLang('Hubungan'),
			'Tagihan Pasien'=> $base->getLang('Tagihan Pasien'),
			'Tindakan'		=> $base->getLang('Tindakan'),
			'Pemakaian Alat'=> $base->getLang('Pemakaian Alat'),
			'Pemakaian Obat dan Alat kesehatan'=> $base->getLang('Pemakaian Obat dan Alat kesehatan'),
			'Visit Dokter'	=> $base->getLang('Visit Dokter'),
			'Makanan'		=> $base->getLang('Makanan'),
			'Ruang Operasi'	=> $base->getLang('Ruang Operasi'),
			'Ruang Bersalin'=> $base->getLang('Ruang Bersalin'),
			
			'VNAMA'			=> $rs->fields['name_real'],
			'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
			'VNOREG'		=> $this->get_admit_id($regpid),
			'VTGL_REG'		=> $dp->dbtstamp2string($rs->fields['reg_date']),
			'VGENDER'		=> $this->get_sex($rs->fields['sex']),
			'VALAMAT'		=> $rs->fields['addr_str'],
			'VPENJAMIN'		=> $this->get_firm_name($base,$rs->fields['ifirm_id']),
			'VPERUSAHAAN'	=> $this->get_firm_name($base,$rs->fields['firm_member']),
			'VPEGAWAI'		=> $rs->fields['nama_pegawai'],
			'VNOPEG'		=> $rs->fields['nopeg'],
			'VBAGIAN'		=> $rs->fields['bagian'],
			'VSUBGROUP'		=> $rs->fields['subgroup'],
			'VHUBUNG'		=> $rs->fields['hub_pegawai'],
			'VPAKET'		=> $paket_name,
			'VDISP_PENJ'	=> $vdisp_penj,
			'VMENU_ASKES'	=> $menu_askes,
			
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-2,$y+2),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-2,$yy+2),
			
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_load_frame($base) /*{{{*/
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$action = $this->get_var('action');
		
		switch($action)
		{
			case 'viewBill' :
				$location = "?mod=penata_rekening_frame&cmd=detail_bill_patient&pid=".$pid."&regpid=".$regpid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'medTreat' :
				$location = "?mod=tindakan_pasien_inap_noheader&cmd=medical_treatment&page=treatment&regpid=".$regpid."&pid=".$pid."&hide=1&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'addBill' :
				$location = "?mod=tindakan_pasien_inap_penrek&var_temp=1&regpid=".$regpid."&pid=".$pid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'laboratorium' :
				$location = "?mod=penata_rekening_frame&cmd=detail_lab&pid=".$pid."&regpid=".$regpid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'radiologi' :
				$location = "?mod=radiologi_detail_inap&regpid=".$regpid."&pid=".$pid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'pamr' :
				$location = "?mod=patient_alat_penrek&regpid=".$regpid."&pid=".$pid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'obat' :
				$location = "?mod=patient_obat_penrek&regpid=".$regpid."&pid=".$pid."&penrek=yes&".MYSID;
				break;
			case 'visdok' :
				$location = "?mod=penata_rekening_frame&cmd=add_visite_dokter&pid=".$pid."&regpid=".$regpid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'makan' :
				$location = "?mod=penata_rekening_frame&cmd=makanan&pid=".$pid."&regpid=".$regpid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			case 'paketaskes' :
				$location = "?mod=penata_rekening_frame&cmd=paket_askes&pid=".$pid."&regpid=".$regpid."&penrek=yes&".$qs_period."&".MYSID;
				break;
			default : 
				$location = "?mod=penata_rekening_frame&cmd=detail_bill_patient&pid=".$pid."&regpid=".$regpid."&penrek=yes&".$qs_period."&".MYSID;
				break;
		}
		
		die("<script language='javascript'>window.location.replace('".$location."');</script>");
		
	} /*}}}*/
	
	function sub_detail_bill_patient($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$is_askes_if = $this->check_patient_is_askes($base,$regpid); 

						
		$tpl = $base->_get_tpl('detail_bill_patient.html');
		$tpl->defineDynamicBlock('row');
		
		$dp = new dateparse;
		
		$create = $this->get_ranged_date();
		
		// PATIENT REGISTRATION information = informatient ;
		$sql = "SELECT * FROM regpatient WHERE regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		$ifirm_id = $rs->fields['ifirm_id'];
		$is_askes = $this->check_firm_is_askes($base,$ifirm_id);
		$fgid = $this->get_patient_fgid($base,$regpid);
				
		// if($fgid==3)
		// 	$is_askes = 't';
		// else
		// 	$is_askes = 'f';
        
		$nurse 		= $_SESSION['userdata']->pid;
		$sql 		= "SELECT * FROM list_dokter_perawat WHERE pid =".$nurse;
		$rs  		= $base->dbQuery($sql);
		$is_nurse = $rs->fields['is_nurse'];
		
		if($is_nurse=='t')
			$disp_mp ='none';
		else 
			$disp_mp ='';
		
        //if($is_askes_if=='t')
        //{
            $btn = '<input type="button" name="btnaskes" value="Paket Rawat" onclick="NewWindow(\'?mod=kasir_paket_detail&cmd=list_hasil_calculate&regpid='.$regpid.'&pid='.$pid.'&clearpick=yes&'.MYSID.'\',\'paket_detail\',\'1000\',\'600\',\'yes\');"/>';
       // }
        
		//$disp_mp = ($is_askes=='t')?'':'none';
		// ASSIGN static
        
        $confm_type = $this->get_var("confm_type", 1);
        $tgl1 = $this->get_var("tgl1");
        $header = $this->get_var("header");
        
        if ($confm_type==2)
        {
            $sql_add = " AND a.is_confirmed='t'";
            
            if ($tgl1)
            {
                $sql_add .= " AND DATE(a.confirm_date) = '{$tgl1}'";
            }
        }
        else if ($confm_type==3)
        {
            $sql_add = " AND a.is_confirmed='f'";
        }
        
        
        if ($header)
        {
            $sql_add .= " AND a.bphid={$header}";
        }
        
        $sql_c = "SELECT 'Semua' as name, 1 as kode 
                  UNION ALL
                  SELECT 'Sudah Diverifikasi' as name, 2 as kode 
                  UNION ALL
                  SELECT 'Belum Dikonfirmasi' as name, 3 as kode ";
        $rs_c = $base->dbquery($sql_c);
        $cbconfm = $rs_c->GetMenu2("confm_type", $confm_type, false,false,0, "style=\"font-size:12px\" id=\"confm_type\"");
        
        $sql_h = "(SELECT 'ALL' as hdrname, 0 as bphid) 
                  UNION ALL
                  (SELECT a.hdrname, a.bphid
                  FROM bill_patient_header a
                  ORDER BY a.hdrname)";
        $rs_h = $base->dbquery($sql_h);
        $cbheader = $rs_h->GetMenu2("header", $header, false,false,0, "style=\"font-size:12px\" id=\"confm_type\"");
        
		$tpl->assign(array(
				'VDISP_MP'	=> $disp_mp,
				'Tagihan Pasien'=> $base->getLang('Tagihan Pasien'),
				'Tindakan'	=> $base->getLang('Keterangan'),
				'Tanggal'	=> $base->getLang('Tgl. Transaksi'),
				'Jumlah'	=> $base->getLang('Jumlah'),
				'Harga Satuan'=> $base->getLang('Harga Satuan'),
				'Harga'=> $base->getLang('Harga'),
				'Potongan'=> $base->getLang('Discount'),
				'Dokter'	=> $base->getLang('Dokter'),
				'Rumah Sakit'=> $base->getLang('Rumah Sakit'),
				'Paket'		=> $base->getLang('Paket'),
				'Wajib Bayar'=> $base->getLang('Sub total'),
				'Jasa Medik'=> $base->getLang('Jasa Medik'),
				'Konfirmasi'=> $base->getLang('Tgl. Verifikasi'),
				'BTNASKES' => $btn,
				'LIHAT' => $base->getLang('Lihat'),
				'ACT' => "?".$_SERVER["QUERY_STRING"],
				'CBCONFM' => $cbconfm,
				'CBHEADER' => $cbheader,
				'VTGL1' => $tgl1,
		));
				
		// haekal
		$sql = "SELECT * 
						FROM (
										SELECT a.bprid,a.regpid,a.bpid,a.bphid,a.bill_id,a.coaid
												,a.amount
												,a.numcount,a.discount,a.title
												,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
												,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type,a.is_acc_done
												,b.hdrname,b.no_urut, c.share_visite 
												,(select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
												, e.doctor_share, e.doctor_share_m, e.ptiid, a.paket_id, d.is_tub,
												a.is_confirmed, a.confirm_date 
												,a.confirm_pid, a.skb_amount, a.is_paket,a.ppid
										FROM bill_patient_row a
													LEFT JOIN emp c ON (a.doctor_id=c.pid)
													LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
													LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
																			--LEFT JOIN web_users f ON (a.confirm_pid=f.pid)
													,bill_patient_header b
										WHERE (CASE WHEN a.bphid_assign IS NOT NULL THEN a.bphid_assign ELSE a.bphid END)=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) 
															--AND a.bphid<>11 
													AND a.regpid='$regpid'
													AND a.parent_bprid IS NULL
													--AND date(a.create_time) BETWEEN '".$create['start']."' AND '".$create['end']."'
									UNION ALL
										SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
														NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
														a.title,'Jasa Tim Operasi' as description,
														NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
														NULL as create_id,NULL as create_time,
														NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
														NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,NULL AS is_acc_done,b.hdrname,b.no_urut, c.share_visite, 
														NULL as is_malam, NULL as doctor_share, NULL as doctor_share_m, NULL as ptiid, 
														NULL as paket_id ,
														NULL as is_tub, NULL as is_confirmed, NULL as confirm_date
														,NULL as confirm_pid 
														, a.skb_amount, a.is_paket,a.ppid
										FROM bill_patient_row a
													LEFT JOIN emp c ON (a.doctor_id=c.pid)
													,bill_patient_header b 
										WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
													AND a.regpid='$regpid' AND title='asisten' 
													AND a.parent_bprid IS NULL
													--AND date(a.create_time) BETWEEN '".$create['start']."' AND '".$create['end']."'
										GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite , a.skb_amount, a.is_paket,a.ppid
									/*						
									UNION ALL
										SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
														NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
														a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
														a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
														NULL as create_id,NULL as create_time,
														NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
														NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,NULL AS is_acc_done,b.hdrname,b.no_urut, c.share_visite, 
														NULL as is_malam, NULL as doctor_share, NULL as doctor_share_m, NULL as ptiid, NULL as paket_id,
														NULL as is_confirmed, NULL as confirm_date 
														,NULL as confirm_pid 
										FROM bill_patient_row a
													LEFT JOIN emp c ON (a.doctor_id=c.pid)
													,bill_patient_header b
										WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
													AND a.regpid={$regpid} AND a.bphid=11 
													--AND date(a.create_time) BETWEEN '".$create['start']."' AND '".$create['end']."'
										GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite
										*/					
										) a 
					WHERE a.bphid<>39 {$sql_add} 
					ORDER BY a.no_urut, a.skb_amount, a.is_paket,a.ppid, a.input_date";
					
		$rs = $base->dbQuery($sql);
		$rs2 = $base->dbQuery($sql);
		//echo '<pre>'.$sql.'</pre>';
		if($rs->EOF)
		{
			//$tpl->assign('row' , '<tr><td>Data Tidak Ditemukan</td></tr>');
			$is_no_bill = true;
			//$tpl->assign('row' , '<tr align="center"><td colspan="11">'.$base->getLang('Data tidak ditemukan atau tagihan sudah dibayar.').'</td></tr>');
			
			// var_dump($rs->EOF);
		} else {
			$no = 1;
			$tot_svc = 0;
			while(!$rs->EOF)
			{	
				$skb			= 0;
				$jum			= 0;
				$harga_satuan 	= 0;
				$amount 		= 0;
				$pot			= 0;
				$bayar			= 0;
				
				// HEADER name
				if($curr_bphid2 != $rs2->fields['bphid'])
				{
					$curr_bphid2 = $rs2->fields['bphid'];
				}
				if($curr_bphid != $rs->fields['bphid'])
				{
					$curr_bphid = $rs->fields['bphid'];
					$hdrname = '<tr class="green">
									<td colspan="4" height="20px" valign="bottom"><strong>'.$rs->fields['hdrname'].'</strong></td>
									<td colspan="5" style="display : '.$disp_mp.'" >&nbsp;</td>
								</tr>';
				}
				else
					$hdrname = "";
				
					
				if($rs->fields['is_tub']=='f') 
						$foc = '&nbsp;<font color="red"><b>[FOC]</b></font>';
				else $foc = '';    
				
				// kalau sudah di buat bill
				if($rs->fields['bill_id']!= '')
				{
					$rs->fields['amount'] = $rs->fields['amount'] + $rs->fields['potongan'];
					$rs->fields['discount'] = 0;
					$rs->fields['potongan'] = 0;
					if($rs->fields['bphid']==1 && $rs->fields['bill_id']==0)
						$udah_ada_admin = 'true';
				}
						
				$ds = ($rs->fields['amount']+$rs->fields['discount']);			
				$dk = ($rs->fields['amount']+$rs->fields['discount']) - $ds;
					
				if($rs->fields['bphid'] == 3)
				{
					if($rs->fields['is_malam']!='t') {
						$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['amount']);
					} else {
						$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['amount']);
					}
					
					if($rs->fields['bill_type']=='t') {
						$ds = $rs->fields['amount']+$rs->fields['discount'];			
						$dk = 0;
					} else {
						$ds = ($rs->fields['amount']+$rs->fields['discount']) - $jm;			
						$dk = ($rs->fields['amount']+$rs->fields['discount']) - $ds;
					}
				}
							
				// end : BILL by haekal
				if($is_askes == 't')
					$skb			= $rs->fields['skb_amount'];
				
				$jum			= $rs->fields['numcount'];
				$harga_satuan 	= ($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'];
				$amount 		= $rs->fields['amount']+$rs->fields['discount'];
				$pot			= $rs->fields['discount']+$skb;
				$bayar			= $ds + $dk - $skb;
				
				//kalo ditail paket harga yang dimunculkan 0
				$txt_paket = '';
				if($rs->fields['ppid']!= '')
				{
					$pot = 0;
					$bayar = 0;
					$amount = 0;
					$txt_paket = "<font color='red'>[Masuk Paket]</font>";
				}
				
							
				//TOTAL
				$tot_harga	+= $harga_satuan;
				$tot_pot   	+= $pot;
				$tot_bayar 	+= $bayar;
				$tot_amount += $amount;
				$tot_svc += $rs->fields['bphid']==15?$amount:0;
				
				//TOTAL per header
				$htot_harga		+= $harga_satuan;
				$htot_pot   	+= $pot;
				$htot_bayar 	+= $bayar;
				$htot_amount 	+= $amount;
				
				$rs2->movenext();
				if($rs2->fields['bphid']!=$rs->fields['bphid'])
				{
					$tot_per_header = 
								'  <tr class="purple"> 
											<td height="20px" colspan="4" valign="bottom"><strong>&nbsp;</strong></td>
																					
											<!-- td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_amount).'</strong></td -->
											<td height="20px" valign="bottom" style="display : '.$disp_mp.'" align="right">&nbsp;</strong></td>
											<!--td height="20px" valign="bottom">&nbsp;</td>
												<td height="20px" valign="bottom">&nbsp;</td-->
											
											<td height="20px" style="display : '.$disp_mp.'" valign="bottom">&nbsp;</td>
											<td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"><strong>'.$this->format_money2($base,$htot_pot).'</strong></td>
											<td height="20px" valign="bottom" style="display : '.$disp_mp.'" align="right"><strong>'.$this->format_money2($base,$htot_bayar).'</strong></td>
											<!--
											<td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
											<td height="20px" valign="bottom">&nbsp;</td>
											-->
										</tr>';
					$htot_pot   	= 0;
					$htot_bayar 	= 0;
					$htot_amount 	= 0;
				}
				else
				{
					$tot_per_header = '';
				}
				
				// CB paket
				if($is_askes == 't' && $rs->fields['bphid']!=31)
				{
					$sql = "SELECT description,bprid FROM bill_patient_row WHERE regpid=".$regpid." AND pasid IS NOT NULL ORDER BY create_time";
					$rspr  = $base->dbQuery($sql);
					$cbpar = $rspr->GetMenu2('parent_bprid['.$rs->fields['bprid'].']',$pasid,true,false,0, 'class="textbox"');
					$jmp = '<input name="jml_masuk_paket['.$rs->fields['bprid'].']" type="text" class="textbox" id="jml_masuk_paket['.$rs->fields['bprid'].']" size="3">';
				}
				else
				{
					$cbpar = '';
					$jmp = '';
				}
							
				if ($rs->fields['is_confirmed']=="t")
				{
						$disp_t = "";
						$disp_f = "display:none;";
						$is_confm = "true";
				}
				else
				{
						$disp_t = "display:none;";
						$disp_f = "";
						$is_confm = "false";
				}            
				$tpl->assignDynamic('row',array(
					'VNO'			  => $no,
					'VBPRID'		=> $rs->fields['bprid'],
					'DISP'      => "",
					'VISCONFM'  => $is_confm,
					'WHOCONFM'  => $rs->fields["confirm_pid"] ? $this->_get_patient_name($base, $rs->fields["confirm_pid"]) : "",
					'CONFMDATE' => $dp->dbtstamp2string($rs->fields["confirm_date"]),
					'DISPT'     => $disp_t,
					'DISPF'     => $disp_f,
					'VHDRNAME'	=> $hdrname,
					'VTOTHEADER'=> $tot_per_header,		
					'VDATE'			=> $dp->dbtstamp2stringlong($rs->fields['input_date']," "),
					'VTINDAKAN'	=> $rs->fields['description'].$foc." ".$txt_paket,
					'VHARGA'		=> $this->format_money2($base,$harga_satuan),
					'VHARGA_ALL'=> $this->format_money2($base,$amount),
					'DK'				=> $this->format_money2($base,$dk),
					'RS'				=> $this->format_money2($base,$ds),
					'VJUM'			=> round($jum,0),
					'VPOT'			=> $this->format_money2($base,$pot),
					'vpaket'		=> $vpaket,
					'VBAYAR'		=> $this->format_money2($base,$bayar),
					'VJMP'			=> $jmp,
					'VCBPAR'		=> $cbpar,
					'VDISP_MP'	=> $disp_mp,
				));
				$tpl->parseConcatDynamic('row');
				$rs->movenext();
				$no++;
			}
		}
		
		// BIAYA penginapan --------------------------------------------------------------------
		$pot = 0;
		
		#echo $is_askes;
		//if($is_askes=='f')
		//{
			/*$htot_pot   	= 0;
			$htot_bayar 	= 0;
			$htot_amount 	= 0;
			  
			$discharge_date = $base->dbGetOne("SELECT discharge_date FROM regpatient WHERE regpid = ".$regpid);
			if (!$discharge_date)
				$discharge_date = 'NOW()';			
  
			$sql = "SELECT  menghitung_hari(COALESCE(b.start_booked,a.reg_date)::timestamp,NOW()::timestamp) AS hari,
							c.hcid, b.start_booked
					FROM regpatient a, vhotel_bed b, hotel_class c 
					WHERE a.current_bed_nr = b.hbid AND 
						  b.hcid = c.hcid AND 
						  a.regpid = ".$regpid;			
			//echo '<pre>'.$sql.'</pre>';
			$rs = $base->dbquery($sql);

			if($rs->fields['start_booked']=='') 
			{
				$sql_alternatif = "select reg_date, menghitung_hari(reg_date::timestamp,".$discharge_date."::timestamp) AS hari
									from regpatient where regpid='$regpid'";
				$rs_alternatif = $base->dbquery($sql_alternatif);
				$rs->fields['hari'] = $rs_alternatif->fields['hari'];
				$rs->fields['start_booked'] = $rs_alternatif->fields['reg_date'];
			}

			$hari = @floatval($rs->fields['hari']);
			$hcid = @floatval($rs->fields['hcid']);
			$tgll = date('d M Y');
	      	$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
	  			
			$jamreg = $base->dbGetOne("select to_char('".$rs->fields['start_booked']."'::TIMESTAMP,'HH24:MI:SS')");
			$jamnow = $base->dbGetOne("select to_char(now(),'HH24:MI:SS')");
			
			
			// if ($jamnow >= $jamreg ){
			// 	  $hari = @floatval($rs->fields['hari']);
			// 	  $tgll = date('d M Y');
			// }else{
			// 	  $hari = @floatval($rs->fields['hari']) -1;
			// 	  $tgll = date('m-d-Y',strtotime(date('Y-m-d') . "-1 days"));
			// }
			$nhari = $hari - 1;
			$tgl_end = date('Y-m-d',strtotime($rs->fields['start_booked'] . "+$nhari days"));
			$cek_bprid = $base->dbGetOne("SELECT COUNT(bprid) AS jml 
						FROM bill_patient_row
						WHERE bphid = 7 AND DATE(input_date) BETWEEN '".$rs->fields['start_booked']."' AND '".$tgl_end."' AND regpid = ".$regpid);
			$hari = $hari - $cek_bprid;
			if ($hari < 1) $hari = 1;
			
			if (!$rs->EOF)
			{				
				//$base->db->debug = true;
			
				//cek configs_rs apakah rumah sakit ini pakai bayi ikut kelas ibu ata tidak
				$use_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_use_mom_class'");
				
				
				//cek ibu atau bayi
				$cek_child_regpid = $base->dbgetone("SELECT child_regpid FROM mom_child WHERE child_regpid = {$regpid}");
				
				// jika bayi ikut tarif kamar ibu
				
				//if($use_mom_class == 't')
				if(($use_mom_class == 't') && ($cek_child_regpid == $regpid))
				{
					// cek tipe tarif kamar bayi, (jika tidak ada ke tipe 1)
					$baby_price_type = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_type'");
										
					if($baby_price_type == '1' || $baby_price_type == '')  // tarif kamar pada kelas bayi
					{
						// ambil tarif kamar bayi pada kelas ibu
						$effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
						
						$rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
											  tarif_service as tarif_service_real,
											  tarif_drjaga as tarif_drjaga_real,
											  skb as skb_real
										  FROM hotel_tarif
										  WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
											  periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
										  ORDER BY periode_start DESC
										  LIMIT 1");
										  
						$harga_kamar  = $rs_effective_hcid->fields['tarif_real'];
						$pot      = $rs_effective_hcid->fields['skb_real'];
						$harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'];
						$harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];
					}
					elseif($baby_price_type == '2')  // tarif kamar persentase tarif kamar ibu
					{
						// ambil tarif kamar ibu
						$effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
						
						$rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
											  tarif_service as tarif_service_real,
											  tarif_drjaga as tarif_drjaga_real,
											  skb as skb_real
										  FROM hotel_tarif
										  WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
											  periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
										  ORDER BY periode_start DESC
										  LIMIT 1");
						// persentasenya                
						$use_room_price_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_use_mom_class'");
						
						if($use_room_price_mom_class == '' || $use_room_price_mom_class > 100)
						  $use_room_price_mom_class = 100;
						  
						$harga_kamar  = $rs_effective_hcid->fields['tarif_real'] * ($use_room_price_mom_class/100);
						$pot      = $rs_effective_hcid->fields['skb_real'] * ($use_room_price_mom_class/100);
						$harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'] * ($use_room_price_mom_class/100);
						$harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'] * ($use_room_price_mom_class/100);   
					}
					elseif($baby_price_type == '3')  // tarif kamar bari pada mastering kelas ibu
					{
							// ambil tarif kamar bayi pada kelas ibu
							$effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
							//echo 'xx'.$hcid.'::'.$regpid.'::'.$effective_hcid;
							$rs_effective_hcid = $base->dbquery("SELECT tarif_bayi,tarif, 
												  tarif_service as tarif_service_real,
												  tarif_drjaga as tarif_drjaga_real
											  FROM hotel_tarif
											  WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
												  periode_start <= '".$periode_date."' AND is_active = 't' AND tarif_bayi > 0
											  ORDER BY periode_start DESC
											  LIMIT 1");
							// kalau special class ambil dari taif utamanya aja
						  if($base->dbgetone("SELECT special_class FROM hotel_class WHERE hcid = ".$rs->fields['hcid'])=='t')
							$harga_kamar  = $rs_effective_hcid->fields['tarif'];
						  else
							$harga_kamar  = $rs_effective_hcid->fields['tarif_bayi'];
				  
							$pot      = 0;
							$harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'];
							$harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];  
					}			
					
            		$namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$hcid);
				
				}
				else  // kodisi normal 
				{
					  // untuk kondisi pasien titipan adalah kamar yang diminta
					  $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
					  //$effective_hcid = $hcid;
					  $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
											tarif_service as tarif_service_real,
											tarif_drjaga as tarif_drjaga_real,
											skb as skb_real
										FROM hotel_tarif
										WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
											periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
										ORDER BY periode_start DESC
										LIMIT 1");
										
					  $harga_kamar    = $rs_effective_hcid->fields['tarif_real'];
					  $pot        = $rs_effective_hcid->fields['skb_real'];
					  $harga_drjaga     = $rs_effective_hcid->fields['tarif_drjaga_real'];
					  $harga_paramedik  = $rs_effective_hcid->fields['tarif_service_real']; 
					  $namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$effective_hcid);
				}
				
				if($is_askes=='t')
				{
					$harga_kamar = $harga_kamar - $pot;
				}
				
				$harga_inap = @floatval($harga_kamar) * $hari;
				$tot_drjaga = @floatval($harga_drjaga) * $hari;
				$tot_paramedik = @floatval($harga_paramedik) * $hari;
				$pot = @floatval($pot) * $hari;
								
				$hdrname = '<tr class="green"><td colspan="9" height="20px" valign="bottom"><strong>'.$base->getLang('Biaya Kamar').'</strong></td></tr>';
				// biaya kamar skr
				$tot_bayar 	+= $harga_inap;
				$tot_amount += $harga_inap + $pot;			
				$tot_pot   	+= $pot;
				$htot_bayar += $harga_inap;
				$htot_amount += $harga_inap + $pot;	
				$htot_pot   	+= $pot;
			
				if($harga_kamar==0)	$cek_harga = ' <font color="red"><strong>['.$base->getLang('CEK TARIF KAMAR').']</strong></font>';
			
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
					'VHDRNAME'	=> $hdrname,
					'VBPRID'	=> $rs->fields['bprid'],
					'DISP'      => "display:none",
					'VTOTHEADER'=> '',		
					'VDATE'		=> '',
					'VTINDAKAN'	=> $base->getLang('Biaya Kamar ').$namakamar." ($hari)".$base->getLang(' s/d ').date('d M Y').(($harga_kamar<1) ? $cek_harga : ''),
					'VJUM'		=> $hari,	
					'VHARGA'	=> $this->format_money2($base,$harga_kamar),
					'VHARGA_ALL'=> $this->format_money2($base,$harga_inap),
					'DK'		=> '-',
					'RS'		=> '-',
					'VPOT'		=> $this->format_money2($base,$pot),
					'vpaket'	=> '',
					'VBAYAR'	=> $this->format_money2($base,$harga_inap),
					'VDISP_MP'	=> $disp_mp,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				
				//cek apakah configs_rs menggunakan tarif service
				$ceksvc = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_doctor_cost'");
				
				if($ceksvc=='t')
				{
					// biaya dokter ruangan/jaga
					$tot_bayar 	+= $tot_drjaga;
					$tot_amount += $tot_drjaga;
					$htot_bayar += $tot_drjaga;
					$htot_amount += $tot_drjaga;
										
					$tpl->assignDynamic('row',array(
						'VNO'		=> $no,
						'VHDRNAME'	=> '',
						'VTOTHEADER'=> '',		
						'VDATE'		=> '',
						'VTINDAKAN'	=> $base->getLang('Biaya Dokter Ruangan')." {$rs->fields['class_name']} ($hari)".$base->getLang(' s/d ').date('d M Y'),
						'VJUM'		=> $hari,	
						'VHARGA'	=> $this->format_money2($base,$harga_drjaga),
						'VHARGA_ALL'=> $this->format_money2($base,$tot_drjaga),
						'VPOT'		=> $this->format_money2($base,$pot),
						'vpaket'	=> '',
						'VBAYAR'	=> $this->format_money2($base,$tot_drjaga),
						'VDISP_MP'	=> $disp_mp,
					));
					$tpl->parseConcatDynamic('row');
					$no++;
				}
				
				//cek apakah configs_rs menggunakan tarif dokter jaga
				$cekdrjaga = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_service_cost'");
				
				if($cekdrjaga=='t')
				{
					// biaya paramedik
					$tot_bayar 	+= $tot_paramedik;
					$tot_amount += $tot_paramedik;
					$htot_bayar += $tot_paramedik;
					$htot_amount += $tot_paramedik;
					$tot_svc += $tot_paramedik;
						// TOTAL dari penginapan
						$tot_per_header = 
									'  <tr class="purple"> 
										<td height="20px" colspan="4" valign="bottom"><strong>&nbsp;</strong></td>
										<!-- td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_amount).'</strong></td -->
										<td height="20px" valign="bottom" align="right">&nbsp;</strong></td>
										<!--td height="20px" valign="bottom">&nbsp;</td>
										<td height="20px" valign="bottom">&nbsp;</td-->
										<td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"><strong>'.$this->format_money2($base,0).'</strong></td>
										<td height="20px" valign="bottom">&nbsp;</td>
										<td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_bayar).'</strong></td>
										<!--
										<td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
										-->
									  </tr>';
						$htot_pot   	= 0;
						$htot_bayar 	= 0;
						$htot_amount 	= 0;
					$tpl->assignDynamic('row',array(
						'VNO'		=> $no,
						'VHDRNAME'	=> '',
						'VTOTHEADER'=> $tot_per_header,		
						'VDATE'		=> '',
						'VTINDAKAN'	=> $base->getLang('Biaya Paramedis')." {$rs->fields['class_name']} ($hari)".$base->getLang(' s/d ').date('d M Y'),
						'VJUM'		=> $hari,	
						'VHARGA'	=> $this->format_money2($base,$harga_paramedik),
						'VHARGA_ALL'=> $this->format_money2($base,$tot_paramedik),
						'DK'		=> '-',
						'RS'		=> '-',
						'VPOT'		=> $this->format_money2($base,$pot),
						'vpaket'	=> '',
						'VBAYAR'	=> $this->format_money2($base,$tot_paramedik),
						'VDISP_MP'	=> $disp_mp,
					));
					$tpl->parseConcatDynamic('row');
					$no++;
				}
				
			}*/
			
			$pot = 0;
			$cekreg = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
			$hcid = $base->dbGetOne("SELECT COALESCE(b.hcid,0) FROM regpatient a, vhotel_allbed b WHERE a.current_bed_nr=b.hbid AND a.regpid={$regpid}");
			$periode_date = $this->_get_tanggal_periode_tarif($base, $regpid, 'now()');
			if($udah_ada_admin != 'true' && $cekreg == 't')
			{
			
				// BIAYA administrasi --------------------------------------------------------------------
				$hdrname = '<tr class="green">
								<td colspan="4" height="20px" valign="bottom"><strong>'.$base->getLang('Administrasi').'</strong></td>
								<td colspan="5" style="display : '.$disp_mp.'" >&nbsp;</td>
							</tr>';
				//echo $tot_amount;
				
				$type = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='perhitungan_biaya_adm'");
				/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
				$sql_admin = "SELECT COALESCE(b.fgid,1)
					FROM regpatient a
					LEFT JOIN regpatient_insurance c ON a.regpid = c.regpid
					LEFT JOIN insurance_firm b ON COALESCE(c.ifirm_id, a.ifirm_id) = b.ifirm_id
					WHERE a.regpid='".$regpid."'";
				$fgid_admin  = $base->dbGetOne($sql_admin);
				/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
            
				switch($type)
				{
					case 'Persentasi' :						
						$total_amount_non_service = $tot_amount - $tot_svc;
						$b_administrasi = $base->dbGetOne("SELECT 
															CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN harga_min
																WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN harga_max
																ELSE persentasi*{$subtotal}/100 END
															FROM adm_firm_group_inap 
															WHERE fgid={$fgid_admin} AND 
																	periode_start <= '".$periode_date."' AND is_active ='t' AND 
																	persentasi > 0 
															ORDER BY periode_start DESC 
															LIMIT 1");						
						break;
					case 'Perkelas' :
						$b_administrasi = $base->dbGetOne("SELECT tarif_adm 
															  FROM adm_inap_tarif 
															  WHERE fgid={$fgid_admin} AND hcid={$hcid} AND 
																	periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0 
															  ORDER BY periode_start DESC 
												  LIMIT 1");	
						break;
					default: 
						$b_administrasi = 0;
						break;
				}
								
				$tot_bayar += $b_administrasi;
				$tot_amount += $b_administrasi;
				$htot_bayar += $b_administrasi;
				
				// TOTAL dari administrasi
				$tot_per_header = 
							'  <tr class="purple"> 
								<td height="20px" colspan="4" valign="bottom"><strong>&nbsp;</strong></td>
								<!--td height="20px" valign="bottom">&nbsp;</td>
								<td height="20px" valign="bottom">&nbsp;</td-->
								
								<td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
								<td colspan="2" height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"></td>
								<td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'">
								<strong>'.$this->format_money2($base,$htot_bayar).'</strong>
								</td>
								<!--<td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>-->									
								</tr>';
				$htot_pot   	= 0;
				$htot_bayar 	= 0;
						
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
					'VHDRNAME'	=> $hdrname,
					'DISP'      => "display:none",
					'VBPRID'	=> $rs->fields['bprid'],
					'VTOTHEADER'=> $tot_per_header,		
					'VDATE'		=> '',
					'VTINDAKAN'	=> $base->getLang('Biaya administrasi'),
					'VJUM'		=> '1',	
					'VHARGA'	=> $this->format_money2($base,$b_administrasi),
					'VHARGA_ALL'	=> $this->format_money2($base,$b_administrasi),
					'VPOT'		=> $this->format_money2($base,$pot),
					'vpaket'	=> '',
					'VBAYAR'	=> $this->format_money2($base,$b_administrasi),
					'VDISP_MP'	=> $disp_mp,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
			}
		
		// materai 
		// cek menggunakan materai atau tidak
		$cek_m = $base->dbgetone("SELECT data FROM configs_rs WHERE confname ='menggunakan_biaya_materai'");	
		if($cek_m == 't' && $cekreg == 't')
		{
			$sql = "SELECT biaya 
					FROM materai 
					WHERE coalesce(biaya_min,0) <= ".$tot_bayar." AND coalesce(biaya_max,0) > ".$tot_bayar." AND 
						  periode_start <= '".$periode_date."' AND is_active ='t'
					ORDER BY periode_start DESC
					LIMIT 1";
			$materai = $base->dbgetone($sql);
			
			if($materai!= 0)
			{ 
				// biaya dokter ruangan/jaga
				$tot_bayar 	+= $materai;
				$tot_amount += $materai;
				$htot_bayar += $materai;
				$htot_amount += $materai;
									
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
					'VHDRNAME'	=> '',
					'VTOTHEADER'=> '',		
					'VDATE'		=> '',
					'VTINDAKAN'	=> $base->getLang('Materai'),
					'VJUM'		=> 1,	
					'VHARGA'	=> $this->format_money2($base,$materai),
					'VHARGA_ALL'=> $this->format_money2($base,$materai),
					'VPOT'		=> 0,
					'vpaket'	=> '',
					'VBAYAR'	=> $this->format_money2($base,$materai),
					'VDISP_MP'	=> $disp_mp,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
			}
		}


        $sqlcbg        = "SELECT
                    (CASE WHEN  MAX(a.nopeg) =''  THEN MAX(b.nat_id_nr) ELSE MAX(a.nopeg) END) as skp,
                	   a.regpid,MAX(a.ifirm_id) as ifirm_id,MAX(a.nopeg) as nopeg,a.reg_status,a.no_sjp,
                       b.pid,(date(now()) - date(b.date_birth) ) as harilahir,
                       b.sex,
                       b.name_real,
                       a.current_dept_nr,
                       a.doctor_id,h.name_real as dokter,
                       a.current_bed_nr,
                       a.is_inpatient,
                        to_char(a.discharge_date,'mm/dd/YYYY')::text as discharge_date, 
                        to_char(a.reg_date,'mm/dd/YYYY')::text as reg_date, 
                        to_char(b.date_birth,'mm/dd/YYYY')::text as date_birth, 
						
						to_char(a.discharge_date,'YYYY-mm-dd HH24:MI:SS')::text as discharge_datev2, 
                        to_char(a.reg_date,'YYYY-mm-dd HH24:MI:SS')::text as reg_datev2, 
                        to_char(b.date_birth,'YYYY-mm-dd HH24:MI:SS')::text as date_birthv2, 

                       d.hrid,keadaan_keluar,
                       (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 ELSE  (date(a.discharge_date) - date(a.reg_date) ) END) as los,
                         EXTRACT(YEAR FROM b.date_birth) as tahun_lahir,
                       date(b.date_birth) as tgl_lahir,
                           a.regpid,b.pid as mrn,g.weight,

                      (CASE WHEN e.hcid IS NULL THEN 0 ELSE e.hcid END) as hcid,
--                      (SELECT SUM(potongan) from bill_patient_row WHERE regpid=a.regpid  AND bpid NOTNULL AND ifirm_id::integer IN(SELECT data::integer FROM configs_rs WHERE confname='ifirm_id_bpjs')) as amount_bpjs,
                      (SELECT SUM(amount - discount) from bill_patient_row WHERE regpid=a.regpid AND bpid NOTNULL) as wajib_bayar,
--                      (SELECT SUM(bb.jmldijaminlainnya) FROM bill_patient aa, bill_patient_payment_penjamin_lain bb WHERE aa.bpid=bb.bpid AND aa.regpid=a.regpid) as jaminan_lain,
                      (SELECT SUM(potongan) from bill_patient_row WHERE regpid=a.regpid  AND bpid NOTNULL) as tdijamin,
                      (SELECT SUM(amount+potongan) from bill_patient_row WHERE regpid=a.regpid  AND bpid NOTNULL) as totalall,
                      MAX(case when c.urut::varchar='1' or (c.is_utama AND c.urut IS NULL) then f.kode else ''::varchar end) as diagnosautama,
                      MAX(case when c.urut::varchar='2' then f.kode else ''::varchar end) as d1,
                      MAX(case when c.urut::varchar='3' then f.kode else ''::varchar end) as d2,
                      MAX(case when c.urut::varchar='4' then f.kode else ''::varchar end) as d3,
                      MAX(case when c.urut::varchar='5' then f.kode else ''::varchar end) as d4,
                      MAX(case when c.urut::varchar='6' then f.kode else ''::varchar end) as d5,
                      MAX(case when c.urut::varchar='7' then f.kode else ''::varchar end) as d6,
                      MAX(case when c.urut::varchar='8' then f.kode else ''::varchar end) as d7,
                      MAX(case when c.urut::varchar='9' then f.kode else ''::varchar end) as d8,
                      MAX(case when c.urut::varchar='10' then f.kode else ''::varchar end) as d9,
                      MAX(case when c.urut::varchar='11' then f.kode else ''::varchar end) as d10,
                      MAX(case when c.urut::varchar='12' then f.kode else ''::varchar end) as d11,
                      MAX(case when c.urut::varchar='13' then f.kode else ''::varchar end) as d12,
                      MAX(case when c.urut::varchar='14' then f.kode else ''::varchar end) as d13,
                      MAX(case when c.urut::varchar='15' then f.kode else ''::varchar end) as d14,
                      MAX(case when c.urut::varchar='16' then f.kode else ''::varchar end) as d15,
                      MAX(case when c.urut::varchar='17' then f.kode else ''::varchar end) as d16,
                      MAX(case when c.urut::varchar='18' then f.kode else ''::varchar end) as d17,
                      MAX(case when c.urut::varchar='19' then f.kode else ''::varchar end) as d18,
                      MAX(case when c.urut::varchar='20' then f.kode else ''::varchar end) as d19,
                      MAX(case when c.urut::varchar='21' then f.kode else ''::varchar end) as d20,
                      MAX(case when c.urut::varchar='22' then f.kode else ''::varchar end) as d21,
                      MAX(case when c.urut::varchar='23' then f.kode else ''::varchar end) as d22,
                      MAX(case when c.urut::varchar='24' then f.kode else ''::varchar end) as d23,
                      MAX(case when c.urut::varchar='25' then f.kode else ''::varchar end) as d24,
                      MAX(case when c.urut::varchar='26' then f.kode else ''::varchar end) as d25,
                      MAX(case when c.urut::varchar='27' then f.kode else ''::varchar end) as d26,
                      MAX(case when c.urut::varchar='28' then f.kode else ''::varchar end) as d27,
                      MAX(case when c.urut::varchar='29' then f.kode else ''::varchar end) as d28,
                      MAX(case when c.urut::varchar='30' then f.kode else ''::varchar end) as d29,
                      MAX(case when c.urut::varchar='31' then f.kode else ''::varchar end) as d30,

                      MAX(case when i.no_urut::varchar='1' then i.code else '' end) as p1,
                      MAX(case when i.no_urut::varchar='2' then i.code else '' end) as p2,
                      MAX(case when i.no_urut::varchar='3' then i.code else '' end) as p3,
                      MAX(case when i.no_urut::varchar='4' then i.code else '' end) as p4,
                      MAX(case when i.no_urut::varchar='5' then i.code else '' end) as p5,
                      MAX(case when i.no_urut::varchar='6' then i.code else '' end) as p6,
                      MAX(case when i.no_urut::varchar='7' then i.code else '' end) as p7,
                      MAX(case when i.no_urut::varchar='8' then i.code else '' end) as p8,
                      MAX(case when i.no_urut::varchar='9' then i.code else '' end) as p9,
                      MAX(case when i.no_urut::varchar='10' then i.code else '' end) as p10,
                      MAX(case when i.no_urut::varchar='11' then i.code else '' end) as p11,
                      MAX(case when i.no_urut::varchar='12' then i.code else '' end) as p12,
                      MAX(case when i.no_urut::varchar='13' then i.code else '' end) as p13,
                      MAX(case when i.no_urut::varchar='14' then i.code else '' end) as p14,
                      MAX(case when i.no_urut::varchar='15' then i.code else '' end) as p15,
                      MAX(case when i.no_urut::varchar='16' then i.code else '' end) as p16,
                      MAX(case when i.no_urut::varchar='17' then i.code else '' end) as p17,
                      MAX(case when i.no_urut::varchar='18' then i.code else '' end) as p18,
                      MAX(case when i.no_urut::varchar='19' then i.code else '' end) as p19,
                      MAX(case when i.no_urut::varchar='20' then i.code else '' end) as p20,
                      MAX(case when i.no_urut::varchar='21' then i.code else '' end) as p21,
                      MAX(case when i.no_urut::varchar='22' then i.code else '' end) as p22,
                      MAX(case when i.no_urut::varchar='23' then i.code else '' end) as p23,
                      MAX(case when i.no_urut::varchar='24' then i.code else '' end) as p24,
                      MAX(case when i.no_urut::varchar='25' then i.code else '' end) as p25,
                      MAX(case when i.no_urut::varchar='26' then i.code else '' end) as p26,
                      MAX(case when i.no_urut::varchar='27' then i.code else '' end) as p27,
                      MAX(case when i.no_urut::varchar='28' then i.code else '' end) as p28,
                      MAX(case when i.no_urut::varchar='29' then i.code else '' end) as p29,
                      MAX(case when i.no_urut::varchar='30' then i.code else '' end) as p30
                       
                FROM regpatient a
                     LEFT JOIN person b ON (a.pid = b.pid)
                     LEFT JOIN patient_icd c ON (a.regpid = c.regpid)
                     LEFT JOIN hotel_bed d ON (a.current_bed_nr = d.hbid)
                     LEFT JOIN hotel_room e ON (d.hrid = e.hrid)
                     LEFT JOIN icd10 f ON (c.icdid=f.icdid)
                     LEFT JOIN general g ON (a.regpid=g.regpid)
                     LEFT JOIN person h ON (a.doctor_id = h.pid)
                     LEFT JOIN patient_icd9 i ON (a.regpid = i.regpid)
                WHERE 1 = 1 --b.pid > 0 
                    $addsql
                     AND a.regpid={$regpid}
                GROUP BY a.regpid,a.no_sjp,
                         b.pid,
                         b.date_birth,
                         b.sex,
                         b.name_real,
                         a.current_dept_nr,
                         a.doctor_id,
                         a.discharge_date,
                         a.reg_date,
                         a.current_bed_nr,
                         d.hrid,
                         e.hcid,g.weight,keadaan_keluar,h.name_real,a.reg_status,
                         a.is_inpatient -- LIMIT 3";
		$rscbg = $base->dbquery($sqlcbg);
        

                                               
            if($rscbg->fields['is_inpatient']=='t'){
                $jenisrawat     = 'Rawat Inap';
            }else{
                $jenisrawat     = 'Rawat Jalan';
            }

    			$fungsi = "<a onclick=\"popFullScreen(this.href='?mod=patient_icd&pid=".$rscbg->fields['pid']."&regpid=".$rscbg->fields['regpid']."&did=".$rscbg->fields['current_dept_nr']."&".MYSID."');return false;\" href=\"\"><img width=\"16\" align=\"absmiddle\" title=\"Lihat Data ICD Pasien\" alt=\"Lihat Data ICD Pasien\" src=\"images/icon/data_medis.gif\"></a>";
				
				$sex = $rscbg->fields['sex'] == 'm' ? 1 : 2;
				/*
				YANG MASUKNYA KE KJS DI INACBGS : 
				 ifirm_id  = 6283 untuk ASKES INHEALTH
				 ifirm_id  = 6281 untuk ASKES SOSIAL
				 ifirm_id  = 6372 untuk KPKK + ASKES
				*/
				$model_pembayaran       = 5;    
				if($rscbg->fields['is_inpatient']=='t'){
					$jenisrawat     = 1;
					$rujukan        = 0;
				}else{
					$jenisrawat     = 2;
					$rujukan        = 1;
				}
				if($rscbg->fields['is_inpatient']=='t'){
					$kelas     = $base->dbGetOne("SELECT value_kelas_cbg FROM vhotel_allbed WHERE hbid={$rscbg->fields['current_bed_nr']}");					
				}else{
					$kelas     = $base->dbGetOne("SELECT name_formal FROM department WHERE did={$rscbg->fields['current_dept_nr']}");
                    $kelas     = 3;
				}
				
				$keluar =  $rscbg->fields['reg_status'];


/*
<select class="textbox" name="reg_status" onChange="frmq.action=''; return select_ubah();">
					<option value="" selected>Pilih Salah Satu</option>
					<option value="sembuh" >Sembuh</option>
					<option value="rujuk" >Dirujuk</option>
					<option value="dead" >Meninggal</option>
					<option value="pulang_paksa" >Pulang Paksa</option>
					<option value="tidak_tahu" >Tidak Tahu</option>
					<option value="inpatient" >Rawat Inap</option>
*/

				if($keluar=='Normal' || $keluar=='normal' || $keluar=='sembuh'){
					$carapulang     = 1;
				}elseif($keluar=='rujuk' || $keluar=='inpatient'){
					$carapulang     = 2;
				}elseif($keluar=='pulang_paksa'){
					$carapulang     = 3;
				}elseif($keluar=='dead'){
					$carapulang     = 4;
				}else{
					$carapulang     = 5;
				}

                                
				$bhp = '';
				$severity3 = 0;
				$adl = $spec_proc = $spec_dr = $spec_inv = $spec_prosth = '';
              $tarif_inacbg     = $base->dbGetOne("SELECT tarif_cbg from history_cbg where regpid='".$rscbg->fields['regpid']."'");
              $tarif_rs         = $rscbg->fields['tdijamin'];
              $selisih_tarif    = $this->format_money($base, $tarif_inacbg - $tarif_rs);


		$uang_muka = $base->dbGetOne("SELECT deposit FROM person WHERE pid=".$pid);

        $kd_rs  = $base->dbGetOne("SELECT data FROM configs WHERE confname='kode_rs'");
        $kelas_rs  = $base->dbGetOne("SELECT data FROM configs WHERE confname='kelas_rs'");
        $link_inacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_inacbg'");
        $userinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_inacbg'");
        $passinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='pass_inacbg'");		

		$fungsi = '<input type="button" value="Kirim Ke CBG" style="cursor:pointer;" onclick="sendinacbg(\''.$rscbg->fields['regpid'].'\',\''.$rscbg->fields['pid'].'\',\''.$rscbg->fields['name_real'].'\',\''.$sex.'\',\''.$rscbg->fields['date_birthv2'].'\',\''.$model_pembayaran.'\',\''.$rscbg->fields['no_sjp'].'\',\''.$rscbg->fields['nopeg'].'\',\''.$jenisrawat.'\',\''.$kelas.'\',\''.$rscbg->fields['reg_datev2'].'\',\''.$rscbg->fields['discharge_datev2'].'\',\''.$carapulang.'\',\''.str_replace(',',' ',$rscbg->fields['dokter']).'\',\''.'0'.'\',\''.$tot_bayar.'\',\''.$rujukan.'\',\''.$bhp.'\',\''.$severity3.'\',\''.$adl.'\',\''.$spec_proc.'\',\''.$spec_dr.'\',\''.$spec_inv.'\',\''.$spec_prosth.'\',\''.$rscbg->fields['diagnosautama'].'\',\''.$rscbg->fields['d1'].'\',\''.$rscbg->fields['d2'].'\',\''.$rscbg->fields['d3'].'\',\''.$rscbg->fields['d4'].'\',\''.$rscbg->fields['d5'].'\',\''.$rscbg->fields['d6'].'\',\''.$rscbg->fields['d7'].'\',\''.$rscbg->fields['d8'].'\',\''.$rscbg->fields['d9'].'\',\''.$rscbg->fields['d10'].'\',\''.$rscbg->fields['d11'].'\',\''.$rscbg->fields['d12'].'\',\''.$rscbg->fields['d13'].'\',\''.$rscbg->fields['d14'].'\',\''.$rscbg->fields['d15'].'\',\''.$rscbg->fields['d16'].'\',\''.$rscbg->fields['d17'].'\',\''.$rscbg->fields['d18'].'\',\''.$rscbg->fields['d19'].'\',\''.$rscbg->fields['d20'].'\',\''.$rscbg->fields['d21'].'\',\''.$rscbg->fields['d22'].'\',\''.$rscbg->fields['d23'].'\',\''.$rscbg->fields['d24'].'\',\''.$rscbg->fields['d25'].'\',\''.$rscbg->fields['d26'].'\',\''.$rscbg->fields['d27'].'\',\''.$rscbg->fields['d28'].'\',\''.$rscbg->fields['d29'].'\',\''.$rscbg->fields['d30'].'\',\''.$rscbg->fields['p1'].'\',\''.$rscbg->fields['p2'].'\',\''.$rscbg->fields['p3'].'\',\''.$rscbg->fields['p4'].'\',\''.$rscbg->fields['p5'].'\',\''.$rscbg->fields['p6'].'\',\''.$rscbg->fields['p7'].'\',\''.$rscbg->fields['p8'].'\',\''.$rscbg->fields['p9'].'\',\''.$rscbg->fields['p10'].'\',\''.$rscbg->fields['p11'].'\',\''.$rscbg->fields['p12'].'\',\''.$rscbg->fields['p13'].'\',\''.$rscbg->fields['p14'].'\',\''.$rscbg->fields['p15'].'\',\''.$rscbg->fields['p16'].'\',\''.$rscbg->fields['p17'].'\',\''.$rscbg->fields['p18'].'\',\''.$rscbg->fields['p19'].'\',\''.$rscbg->fields['p20'].'\',\''.$rscbg->fields['p21'].'\',\''.$rscbg->fields['p22'].'\',\''.$rscbg->fields['p23'].'\',\''.$rscbg->fields['p24'].'\',\''.$rscbg->fields['p25'].'\',\''.$rscbg->fields['p26'].'\',\''.$rscbg->fields['p27'].'\',\''.$rscbg->fields['p28'].'\',\''.$rscbg->fields['p29'].'\',\''.$rscbg->fields['p30'].'\');" align="absmiddle" title="Kirim ke ina-CBG" alt="Kirim ke ina-CBG">';
		$rscbgtarif       = $base->dbQuery("select tarif_cbg,cbg_code,(CASE WHEN kelas_kirim =1 THEN 'KELAS I'  WHEN kelas_kirim=2 THEN  'KELAS II' WHEN kelas_kirim=3 THEN 'KELAS III' ELSE '' END) AS kelas from history_cbg where regpid='".$regpid."'");	

		$sqlr = "SELECT a.* FROM regpatient a WHERE a.regpid = ".$regpid;
    	$rsr = $base->dbQuery($sqlr);
		
		$tpl->assign(array(
            'VIFIRM_ID'		=> $rsr->fields['ifirm_id'],
            'VFIRM_MEMBER'		=> $rsr->fields['firm_member'],
            'VPEGAWAI'		=> $rsr->fields['nama_pegawai'],
            'VNOPEG'		=> $rsr->fields['nopeg'],
            'VBAGIAN'		=> $rsr->fields['bagian'],
            'VSUBGROUP'		=> $rsr->fields['subgroup'],
            'VHUBUNG'		=> $rsr->fields['hub_pegawai'],
            'TARIFCBG'      => $this->format_money2($base,$rscbgtarif->fields['tarif_cbg']),
            'KODECBG'       => $rscbgtarif->fields['cbg_code'],
            'KIRIMCBG'      => $fungsi,
            'USERINACBG'    => $userinacbg,
            'PWINACBG'    => $passinacbg,
            'LINKCBG'   => $link_inacbg,
            'KELASCBG'	=> $rscbgtarif->fields['kelas'],
            'VPID'			=> $pid,
			'VREGPID'		=> $regpid,
			'VTOT_HARGA'	=> $this->format_money2($base,$tot_harga),
			'VTOT_HARGA_ALL'=> $this->format_money($base,$tot_amount),
			'VTOT_POT'		=> $this->format_money2($base,$tot_pot),
			'VTOT_BAYAR'	=> $this->format_money2($base,$tot_bayar),
			'VUMUKA'		=> $this->format_money2($base,$uang_muka),
			'VNOW'			=> $dp->dbtstamp2stringlong(date("Y-m-d H:i:s"), " "),
			'VTPL_PAKET_ITEMS'	=> $tpl_askes,
			'SID'			=> MYSID,
		));
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_update_bill_patient($base)/*{{{*/
	{
		//$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$rajal = $this->get_var('rajal');
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$ok = true;
		$paket_id = $this->get_var('paket_id');
        $confirmed = $this->get_var("confirmed");
        $bprid = $this->get_var("bprid");
        
        $date_now = date("d-m-Y H:i:s", time());        
        
		if(!empty($bprid) && is_array($bprid))
		{		                
            $user = $_SESSION["userdata"];            
			
            foreach($bprid as $k => $v)
			{				
				$bill_header = $base->dbGetOne("select bphid from bill_patient_row where bprid=".$k);
				
                $rec["modify_time"] = $date_now;
                $rec["modify_id"] = $user->pid;
                                
                if ($confirmed[$k]=="yes")
                {
                    $rec["is_confirmed"] = "t"; 
                    $rec["confirm_date"] = $date_now;
                    $rec["confirm_pid"] = $user->pid;
					
					$sql = "SELECT * FROM bill_patient_row WHERE bprid = " . $k;
					$rs  = $base->dbQuery($sql);
					$sqlu = $base->db->getUpdateSql($rs, $rec);
					
					$ok = $base->dbQuery($sqlu);
					if(!$ok) break;												
					$rec = ''; // membersihkan array		
					#echo $bill_header . ' : ' . $sqlu.'<br><br>';
                }
				
			}			
		}
				
		if($base->db->debug == true) 
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		
		if(!$ok) $base->db->rollBackTrans();
		else $base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;
		
		/*
		if(!empty($sqlu) && is_array($sqlu))
		{			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			foreach($sqlu as $kk => $vv)
			{				
				
				$ok = $base->dbQuery($vv);
				if(!$ok)
				{
					$base->db->rollBackTrans();
					break;
				}
				
			}			
			if($ok)
			{
				#$base->db->rollBackTrans();
				$base->db->commitTrans();
			}
			
			$base->kcfg['soft_error'] = false;
		}
		*/
		#die();
		if($rajal=='t') die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		
		die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=detail_bill_patient&pid=".$pid."&regpid=".$regpid."&penrek=yes&');</script>");
	}/*}}}*/
	
	function sub_del_from_paket($base)/*{{{*/
	{
		$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jml_kp = $this->get_var('jml_keluar_paket');
		if(!empty($jml_kp) && is_array($jml_kp))
		{	
			foreach($jml_kp as $k => $v)
			{
				if($v=='') continue;
				
				$sql = "SELECT * FROM bill_patient_row WHERE bprid=".$k;
				$rs  = $base->dbQuery($sql);
	
				if($v >= $rs->fields['numcount']) // BILA semuanya dijadiin paket
				{
					// DELETE dulu yg sudah ada
					$sqlu[] = "DELETE FROM bill_patient_row WHERE bprid=".$k;
				}
				else // UPDATE row dari bprid yg dituju
				{
					$jumlah_baru = $rs->fields['numcount'] - $v;
					$sqlu[] = "UPDATE bill_patient_row SET numcount=".$jumlah_baru." WHERE bprid=".$k;
				}				
			}
		}
		if(!empty($sqlu) && is_array($sqlu))
		{
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			foreach($sqlu as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)
				{
					$base->db->rollBackTrans();
					break;
				}
			}
			if($ok)
			{
				#$base->db->rollBackTrans();
				$base->db->commitTrans();
			}
			$base->kcfg['soft_error'] = false;
		}
		
		die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=detail_bill_patient&pid=".$pid."&regpid=".$regpid."&penrek=yes&');</script>");

	}/*}}}*/

# Function Name   : sub_add_visite_dokter_ptiid($base)
# Author          : rio@terakorp.com
# Description     : Fungsi untuk entry tindakan visite dokter dari modul penata rekening, dengan tindakan dan tarif visite diambil dari table poly_tdk_list, dan tidak tergantung dari pengisian SOAP dokter **** SEMENTARA TIDAK DIPAKAI DI RS.BRAWIJAYA ***
	function sub_add_visite_dokter_ptiid($base)/*{{{*/
	{
		#$base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$regpid = @intval($this->get_var('regpid'));
        $d = new dateparse;
        $tpl = $base->_get_tpl('penata_rekening_visite_dokter_ptiid.html');
        $tpl->defineDynamicBlock(array('row'));
        $pid=intval($this->get_var('pid'));

        // disable page input
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
        if (!$dead)
        {
            if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
            {
                    $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
            }
            elseif($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
            {
              $tpl->assign('DISABLE','onload="return disable_form_confirm(document.all);"');
            }
            else
            {
                    $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
            }
        }
        else
        {
            $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }

    $sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
    $rs = $base->dbquery($sql);

    $sql9 = "SELECT
            a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
            a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
            d.class_name, e.bed_nr,e.bed_prefix,
            (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
            (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
            b.regpid='{$regpid}' AND
            b.parent_regpid IS NULL AND
            a.pid=b.pid AND
            b.current_bed_nr=e.hbid AND
            e.hrid=c.hrid AND
            c.hcid=d.hcid";
    //$rs9 = $base->dbquery($sql9);

    $tpl->assign(array(
                'TITLE'=>$base->getLang('CATATAN PERKEMBANGAN PASIEN RAWAT INAP'),
                'TANGGAL'=> $base->getLang('Tanggal'),
                'WAKTU'=> $base->getLang('Waktu'),
                'CATATAN_DOKTER'=> $base->getLang('Catatan Dokter'),
                'CATATAN_PERAWAT'=> $base->getLang('Catatan Perawat'),
                'CATATAN_DOKTER_S'=> $base->getLang('Catatan Dokter')." of S",
                'CATATAN_PERAWAT_S'=> $base->getLang('Catatan Perawat')." of S",
                'CATATAN_DOKTER_O'=> $base->getLang('Catatan Dokter')." of O",
                'CATATAN_PERAWAT_O'=> $base->getLang('Catatan Perawat')." of O",
                'CATATAN_DOKTER_A'=> $base->getLang('Catatan Dokter')." of A",
                'CATATAN_PERAWAT_A'=> $base->getLang('Catatan Perawat')." of A",
                'CATATAN_DOKTER_P'=> $base->getLang('Catatan Dokter')." of P",
                'CATATAN_PERAWAT_P'=> $base->getLang('Catatan Perawat')." of P",
                'DOKTER'=>$base->getLang('Dokter'),
                'TREATMENT_VISITE'=>$base->getLang('Visite Type'),
                'PERAWAT'=> $base->getLang('Perawat'),
                'USE'=> $base->getLang('Gunakan Tanda Ini'),
                'TUTUP'=> $base->getLang('Tutup'),
                'SAVE'=> $base->getLang('Simpan'),
				        'Dokter'	=> $base->getLang('Dokter'),
				        'Simpan'	=> $base->getLang('Simpan'),
				        'Fungsi'	=> $base->getLang('Fungsi'),
				        'Jam'		=> $base->getLang('Jam'),
                'SID'=> MYSID
                ));
	        $dp = new dateparse;
          $tpl->assign(array(
               'VNOREG' => $this->get_admit_id($rs->fields('regpid')),
               'NAME_REAL' => $rs->fields('name_real'),
               'NAME_FAMILY' => $rs->fields['name_marga'],
               'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
               'KELAS' => $rs->fields['roomprefix'],
               'RUANG' => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
               'BED' => $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
               //'RUANG' => $rs9->fields['room_prefix'] ." ". $rs9->fields['room_nr'],
               //'BED' => $rs9->fields['bed_prefix'] . " " . $rs9->fields['bed_nr'],
               'DATENOW' => date('d/m/Y',time()),
								'DD'	=> $dp->get_combo_option_date(date('d')),
								'MM'	=> $dp->get_combo_option_month_long(date('m')),
								'YY'	=> $dp->get_combo_option_year(date('Y'),date('Y')-3,date('Y')+3),
								'HH'	=> $dp->get_combo_option_hour(date('H')),
								'II'	=> $dp->get_combo_option_minute(date('i')),
                'TIMENOW' => date('H:i'),
                'REGPID' => $rs->fields['regpid'],
                'PID' => $rs->fields['pid'],
                'TREATMENT' => "",
                'DATE' => "",
                'TIME' => "",
                'VDOKTER' => "",
                'VFUNC' => "",
                ));

        //2005_03_04: tampilkan catatan dokter terakhir sebelum pasien masuk rawin
        // dalam waktu 1x24 jam
/*
			loadClass('modules.person.patient');
			//$modpat = new patient($base);
          //$datas = $this->_getAllDiagnosa($base,$cek_regpid);
		  #$datas = patient::_getAllDiagnosa($base,$cek_regpid);
		  */
        $sqlw="SELECT a.ptiid,a.tgl_tindakan,a.ptiid,b.tdkname,a.doctor_id 
                FROM patient_tindakan a,poly_tdk_list b 
                WHERE a.ptiid=b.ptiid AND a.status=1 AND regpid={$regpid}
                ORDER BY a.tgl_tindakan";
        $rsw=$base->dbQuery($sqlw);
        if($rsw->EOF)
        {
          $tpl->assign('row','');
        /*  $tpl->assignDynamic('row', array(
              'DATE' => "",
              'TIME' => "",
              'VFUNC' => "",
              'VDOKTER' => "",
              'TREATMENT' => $rsw->fields['tdkname'],
            ));
*/
        }
          while(!$rsw->EOF)
          {
            $sql = "SELECT nama FROM list_dokter_perawat WHERE pid={$rsw->fields['doctor_id']}";
            $dokter = $base->dbGetOne($sql);
            $tpl->assignDynamic('row', array(
              'DATE' => $rsw->fields['tgl_tindakan'],
              'TIME' => "",
              'VFUNC' => "",
              'VDOKTER' => $dokter,
              'TREATMENT' => $rsw->fields['tdkname'],
            ));
		        $tpl->parseConcatDynamic('row');
            //var_dump ($rsw);
            $rsw->movenext();	
          }

    //select dokter
    if($doc_id =='') $doc_id = $_SESSION['userdata']->pid;
    $sql = ("select nama,pid from list_dokter order by nama");
    $rs_dok =$base->dbquery($sql);
    $tpl->assign('VDOC',$rs_dok->getmenu2('doc_id',$doc_id,true,false,0,'class="textbox"'));
	
	$sqt = "select 'No', 'n' UNION
			select 'Yes', 't'";
	$rt = $base->dbQuery($sqt);
	$tpl->assign('TUB', $rt->getMenu2('is_tub', $this->get_var('is_tub', 'n'), false, false, 0, 'class="textbox"'));

    // select perawat
    if($per_id =='') $per_id = $_SESSION['userdata']->pid;
    $sql = ("SELECT z.name_real||' '||z.name_marga||' '||y.ir_code AS perawat,z.pid FROM person z,emp y WHERE z.is_nurse='t' AND z.pid=y.pid");
    $rs_nurse =$base->dbquery($sql);
    $tpl->assign('VNURSE',$rs_nurse->getmenu2('perawat_id',$per_id,true,false,0,'class="textbox"'));
    // Select treatment visite riooooo
    $sql="SELECT tdkname,ptiid FROM poly_tdk_list WHERE ptsid={$base->kcfg['ptsid_visite']}";
    $rs_visite=$base->dbquery($sql);
    $tpl->assign('VTREAT_VISITE',$rs_visite->getmenu2('ptiid',$ptiid,true,false,0,'class="textbox"'));
    $this->tpl = $tpl;
    return;
	}/*}}}*/

# Function Name   : sub_patient_catper_add_penrek($base)
# Author          : rio@terakorp.com
# Description     : Fungsi untuk memasukan data visite dari tampilan penata rekening kedalam table patient_tindakan. Fungsi ini sebagai action dari fungsi sebelumnya sub_add_visite_dokter_ptiid($base) **** SEMENTARA TIDAK DIPAKAI DI RS.BRAWIJAYA ****
  function sub_patient_catper_add_penrek($base)/*{{{*/
  {
    //$base->db->debug = true;
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $ddd = $this->get_var('ddd');
    $mmm = $this->get_var('mmm');
    $yyy = $this->get_var('yyy');
    $hhh = $this->get_var('hhh');
    $iii = $this->get_var('iii');
    $tanggal = $yyy."-".$mmm."-".$ddd." ".$hhh.":".$iii.":00";
    $tanggal_saja=$yyy."-".$mmm."-".$ddd;
    $doctor_id = $this->get_var('doc_id');
    $ptiid = $this->get_var('ptiid');
    $sql_pttid="SELECT pttid FROM poly_tdk_tarif WHERE ptiid={$ptiid} 
                AND ttid=(SELECT ttid FROM person WHERE pid={$doctor_id}) 
                AND hcid=(SELECT hcid FROM vregpatient WHERE regpid={$regpid}) 
                AND fgid=(SELECT b.fgid FROM regpatient a,insurance_firm b WHERE a.ifirm_id=b.ifirm_id AND a.regpid={$regpid})";
    $rs_pttid=$base->dbQuery($sql_pttid);
      if($rs_pttid->fields['pttid'])
      {
        $pttid=$rs_pttid->fields['pttid'];
      }
      else
      {
        die("<br><br><center><font color=red><b>Transaction aborted, there's no charge master.</b></font></center>");
      }
    //Cek dulu kalau untuk dokter yang sama dengan tindakan yang sama dan pada hari yang sama, maka transaksi harus di tolak
    $sql_cek = "SELECT ptiid FROM patient_tindakan 
                WHERE ptiid={$ptiid} 
                AND doctor_id={$doctor_id} 
                AND regpid={$regpid}
                AND date(tgl_tindakan)='{$tanggal_saja}'";
    $rs_cek=$base->dbQuery($sql_cek);
    if($rs_cek->fields['ptiid'])
      {
        die("<br><br><center><font color=red><b>Transaction aborted, Visite charge has already exist on the same date.</b></font></center>");
      }
    else
      {
        $record['regpid'] = $regpid;
        $record['doctor_id']  = $doctor_id;
        $record['ptiid']  = $ptiid;
        $record['tgl_tindakan']  = $tanggal;
        $record['status']  = "1";
        $record['pttid']  = $pttid;
        $record['create_id'] = $_SESSION['userdata']->pid;
        $record['modify_id'] = $_SESSION['userdata']->pid;
        $sql = "SELECT * FROM patient_tindakan WHERE 1=2";
        $rs  = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSql($rs, $record);
        $rs = $base->dbquery($sqli);
        die('<script language="javascript">window.location.replace(\'?mod=penata_rekening_frame&cmd=add_visite_dokter&pid='.$pid.'&regpid='.$regpid.'&penrek=yes&'.MYSID.'\');</script>');
      }
  }/*}}}*/

# Function Name   : sub_add_visite_dokter($base)
# Author          : rio@terakorp.com
# Description     : Fungsi untuk entry tindakan visite dokter dari modul penata rekening dengan perlakuan sama dengan entry SOAP visite dokter (memasukan data ke table kunjungan_dokter) dengan status = 1, dan triger yg memasukan kedalam table bill_patient_row
  function sub_add_visite_dokter($base)/*{{{*/
  {
    //$base->db->debug = true;

    $base->kcfg['soft_error'] = true;
    $regpid = @intval($this->get_var('regpid'));
    $d = new dateparse;
    $tpl = $base->_get_tpl('penata_rekening_visite_dokter.html');
    $tpl->defineDynamicBlock(array('row'));
    $pid=intval($this->get_var('pid'));
    //Disable form
    if($this->is_orderable($base,$regpid)==false)
    {
      $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
      $tpl->assign('VDISPLAY1',' style="display:none"');
      $tpl->assign('VDISPLAY2','');
    }
    else
    {
      $tpl->assign('VMSG','');
      $tpl->assign('VDISPLAY1','');
      $tpl->assign('VDISPLAY2',' style="display:none"');
    } 

    $sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
       'TANGGAL'=> $base->getLang('Tanggal'),
       'DOKTER'=>$base->getLang('Dokter'),
       'Simpan'  => $base->getLang('Simpan'),
       'Fungsi'  => $base->getLang('Fungsi'),
       'Jam'   => $base->getLang('Jam'),
      'ANDA_TIDAK_BISA_MENAMBAHKAN_TINDAKAN_MEDIS'    =>$base->getLang('Anda tidak bisa menambahkan visite dokter'),
      'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN' =>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
      'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'          =>$base->getLang('Silahkan hubungi bagian keuangan'),
       'SID'=> MYSID,
       'Ya' => $base->getLang('Ya'),
     ));

    $dp = new dateparse;
    
    $sqltgl = "SELECT to_char(reg_date, 'Mon dd yyyy') as tanggal FROM vregpatient WHERE regpid = $regpid ";
    $tglreg = $base->dbGetOne($sqltgl);
    $tglreg = date('d-m-Y',strtotime($tglreg));
    
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    
    $tpl->assign(array(
       'tgl1'          => $tgl1,
       'alerttgl'      => $base->getLang('Tidak Diperbolehkan Memilih Tanggal Sebelum Tanggal Registrasi '),
       'tglreg'        => $tglreg,
       'regpid'        => $regpid,
     
       'DATENOW' => date('d/m/Y',time()),
       'DD'  => $dp->get_combo_option_date(date('d')),
       'MM'  => $dp->get_combo_option_month_long(date('m')),
       'YY'  => $dp->get_combo_option_year(date('Y'),date('Y')-3,date('Y')+3),
       'HH'  => $dp->get_combo_option_hour(date('H')),
       'II'  => $dp->get_combo_option_minute(date('i')),
       'TIMENOW' => date('H:i'),
       'REGPID' => $rs->fields['regpid'],
       'PID' => $rs->fields['pid']
    ));
    //Query untuk nampilin data visite dokter yang masuk kedalam billing dengan membandingkan di table kunjungan_dokter dengan table bill_patient_row, karena tidak semua data yg masuk ke tbl kunjungan_dokter akan masuk ke bill_patient_row (aturan jml visite)  
    /* IN (SELECT bill_id, is_confirmed 
                              FROM bill_patient_row 
                              WHERE regpid={$regpid} AND bphid=8) */
    
    /*$sql2 = "SELECT a.*,b.is_confirmed, a.input_by
             FROM v_visite a
                LEFT JOIN bill_patient_row b 
                    ON a.rowid=b.bill_id
                    AND b.bphid=8 
             WHERE a.regpid=$regpid
                    
             ORDER BY a.tgl";*/
    $sql2 = "SELECT a.kdid, a.tgl, a.status, a.rowid,
										b.is_confirmed, a.input_by, a.nama, a.hcid, a.is_cito 
			FROM v_kunjungan_dokter a
				LEFT JOIN bill_patient_row b 
                    ON a.rowid=b.bill_id
                    AND b.bphid=8 
			WHERE a.regpid = $regpid AND a.status IS NOT NULL
						ORDER BY a.tgl";
	//echo "<pre>".$sql2."</pre>";
    $rs2 = $base->dbquery($sql2);
    if($rs2->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs2->EOF)
    {
        $vcito="<input type=\"button\" name=\"btncito\" class=\"buttons\" value=\"".$base->getLang('Cito/ Uncito')."\" onclick=\"citouncito('".$rs2->fields['rowid']."', this);\">";
        
        if($rs2->fields['status']==1 && $this->is_orderable($base,$regpid)==true)//Jika hasil entry lewat penata rekening, ada tombol delete
        {
          $vfunc=$vcito." <input type=\"submit\" name=\"Hapus\" class=\"buttons\" value=\"".$base->getLang('Hapus')."\" onclick=\"delete_row('".$rs2->fields['rowid']."', this);\">"; 
	  //$vfunc='<input type="submit" name="Hapus" class="buttons" value='.$base->getLang('Hapus').' onclick="window.location.replace(\'?mod=pop_penata_rekening&cmd=delete_catper_kundok&rowid='.$rs2->fields['rowid'].'&regpid='.$regpid.'&pid='.$pid.'\');">';
        }elseif($this->is_orderable($base,$regpid)==false){
          $vfunc="";
        }else // kalau entry lewat SOAP dokter tidak ada tombol delete
        {
          $vfunc=$vcito." <i>progress note</i>";
		  //$vfunc=$vcito." <input type=\"submit\" name=\"Hapus\" class=\"buttons\" value=\"".$base->getLang('Hapus')."\" onclick=\"delete_row('".$rs2->fields['rowid']."', this);\">"; 
        }
        
        if ($rs2->fields["is_confirmed"] == "t"){
            $is_confirm = "yes";
        }else{
            $is_confirm = "no";
        }       
        
       $tpl->assignDynamic('row', array(
          'DATE'    => $d->dbtstamp2string($rs2->fields['tgl']),
          'ROWID'  => $rs2->fields['rowid'],
          'TIME'    => substr($rs2->fields['tgl'],11,5),
          'ISCONFM' => $is_confirm,
		  'VINPUT'	=>  $rs2->fields['input_by'],
          'LOCATION' => "?mod=pop_penata_rekening&cmd=delete_catper_kundok&rowid=".$rs2->fields['rowid']."&regpid=".$regpid."&pid=".$pid,
          'LOCATION2' => "?mod=pop_penata_rekening&cmd=citouncito&kdid=".$rs2->fields['kdid']."&regpid=".$regpid."&pid=".$pid,
          'VDOKTER'   => $rs2->fields['nama'],
          'VCLASS'   => $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=".$rs2->fields['hcid'].""),
          'VCITO'   => ($rs2->fields['is_cito']=='t')? 'Ya' : '-',
          'VFUNC'   => $vfunc,
        ));
        $tpl->parseConcatDynamic('row');
        $rs2->MoveNext();
    }
    //select dokter
	$doc_id = $base->dbGetOne("select doctor_id from regpatient where regpid=".$regpid);
    if($doc_id =='') $doc_id = $_SESSION['userdata']->pid;
    $sql = ("select nama,pid from list_dokter order by nama");
    $rs_dok =$base->dbquery($sql);
    $tpl->assign('VDOC',$rs_dok->getmenu2('doc_id',$doc_id,true,false,0,'class="textbox"'));
	
	$hcid = $this->get_patient_default_hcid($base,$regpid);
    
    $sql_class=("SELECT class_name,hcid FROM hotel_class");
    $rs_class=$base->dbQuery($sql_class);
    $tpl->assign('VCLASS2',$rs_class->getmenu2('hcid',$hcid,true,false,0,'class="textbox"'));
    $this->tpl = $tpl;
    #return;
  }/*}}}*/

	# Function Name   : sub_patient_catper_add_penrek($base)
	# Author          : rio@terakorp.com
	# Description     : Fungsi untuk memasukan data visite dari tampilan penata rekening kedalam table kunjungan_dokter. Fungsi ini sebagai action dari fungsi sebelumnya sub_add_visite_dokter($base)
	function sub_patient_catper_add ($base) /*{{{*/
  	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG

	    $base->db->BeginTrans();

	    $page = $this->get_var('page');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $tgl1 = $this->get_var('tgl1');
	    $hhh = $this->get_var('hhh');
	    $iii = $this->get_var('iii');
	    $tanggal = $tgl1." ".$hhh.":".$iii.":00";
	    $rep_doc_id = $this->get_var('rep_doc_id', 'Null');
	    $discount_doc = $this->get_var('discount_doc', 0);
	    $is_cito = $this->get_var('is_cito', 'f');
	    $doc_id = @intval($this->get_var('doc_id'));
	    $perawat = $this->get_var('perawat_id');
	    $is_cat = $this->get_var('is_catatan');
	    $hcid = $this->get_var('hcid');
	    $is_tub = $this->get_var('is_tub', 'n');
	    $is_keluarga = $this->get_var('is_keluarga','f');
	    $create_id = $_SESSION['userdata']->pid;

	    # note :
	    # 20160929  -> Menambahkan inputan replacement doctor id , secara otomatis menambahkan field di table kunjungan_dokter
	    #

	    $tgl_reg_db = $base->dbGetOne("SELECT reg_date FROM regpatient WHERE regpid = ".$regpid);

		$arr_tgl_input = explode('-', $tgl1);
		$waktu_input = mktime($hhh, $iii, 0, $arr_tgl_input[1], $arr_tgl_input[0], $arr_tgl_input[2]);

		$arr_date_reg = explode(' ', $tgl_reg_db);
		$arr_tgl_reg = explode('-', $arr_date_reg[0]);
		$arr_jam_reg = explode(':', $arr_date_reg[1]);
		$waktu_reg = mktime($arr_jam_reg[0], $arr_jam_reg[1], 0, $arr_tgl_reg[1], $arr_tgl_reg[2], $arr_tgl_reg[0]);

		if ($waktu_input < $waktu_reg)
		{
			die('<script language="javascript">
					alert(\'Proses dibatalkan. WAKTU DAN TANGGAL TINDAKAN ('.$format_waktu_input.') HARUS DI ATAS WAKTU DAN TANGGAL REGISTRASI ('.$format_waktu_reg.').\');
					window.location.replace(\'?mod=penata_rekening_frame&cmd=add_visite_dokter&penrek=yes&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
				</script>');
		}

	    $cat_dok = "Entry to system for billing concern";
	    if (!$is_cat) $is_cat = 'f';

	    $status = 1; // entry dari penata rekening, (for billing concern)

	    $sql = "SELECT a.hcid, a.is_icu FROM hotel_class a WHERE a.hcid = ".$hcid;
	    $rs = $base->dbQuery($sql);

	    $hcid = $rs->fields['hcid'];
	    $is_icu = $rs->fields['is_icu'];

	    // Jumlah Maksimal visite per hari yang masuk kedalam bill_patient_row
	    $max_visite = $base->dbGetOne("SELECT ROUND(data::NUMERIC, 0) FROM configs_rs WHERE confname = 'visitee_max'");

	    if ($doc_id !='')
	    {
	      	// Cek dulu kalau untuk dokter yang sama pada tanggal yang sama sudah ada dalam table kunjungan_dokter, maka transaksi harus di tolak. Kecuali untuk kelas perawatan ICU
	      	// tambahan , karena di trigger untuk input soap itu tidak termasuk visite (permintaan RS), kalau dulu ketika input SOAP itu otomatis input visite
	      	$sql_cek = "SELECT COUNT(kdid) AS jml_visite 
	      				FROM kunjungan_dokter
	      				WHERE pid = $doc_id AND regpid = $regpid AND DATE(tgl_kunjungan) = '$tanggal' AND status = '1'";
	      	$rs_cek = $base->dbQuery($sql_cek);

	      	if ($rs_cek->fields['jml_visite'] < $max_visite || $is_icu == 't' || $is_keluarga == 't')
	      	{
				// sebelum masukin data, cek dulu tarifnya
				$fgid = $base->dbGetOne('SELECT b.fgid
										FROM regpatient a
										LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
										WHERE a.regpid = '.$regpid);

				if ($fgid == '') $fgid = 1;

				$cek = $base->dbGetOne("SELECT (COALESCE(tarif_khusus, 0) + COALESCE(tarif_khusus_p, 0)) AS tarif_khusus
										FROM doctor_tarif_visite
										WHERE pid = $doc_id AND hcid = $hcid AND fgid = ".$fgid);

				if ($cek > 0)
				{
					// insert kunjungan dokter
                    $sql1 = "INSERT INTO kunjungan_dokter (pid, regpid, diagnosa, status, tgl_kunjungan, modify_id, create_id, hcid, is_tub, is_cito, discount_doc, replacement_doc_id, is_keluarga)
                    		VALUES ('$doc_id', '$regpid', '$cat_dok', '$status', '$tanggal', '$create_id', '$create_id', '$hcid', '$is_tub', '$is_cito', $discount_doc, $rep_doc_id, '".$is_keluarga."')";
					$rs1 = $base->dbquery($sql1);

					if ($base->db->debug == true)
					{
						$base->db->RollbackTrans();
						die('DEBUG');
					}

                    if ($rs1) $base->db->CommitTrans();
				}
				else
				{
					echo '<script language="javascript">
							alert(\'Tarif dokter belum dibuat.\');
						</script>';
				}
			}
			else
			{
				echo "<script language=\"javascript\">
						alert('Transaction aborted, Visite charge has already exist on the same date.');\
					</script>";
			}
		}

		if ($page == 'pengkajian_ranap_visit')
		{
			die('<script language="javascript">
					window.location.replace(\'?mod=ranap_pengkajian_dokter_visit&penrek=yes&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
				</script>');
		}
		elseif ($page == 'ranap_visit_dokter')
		{
			die('<script language="javascript">
					window.opener.refreshAfterAdd();
					window.close();
				</script>');
		}
		else
		{
			die('<script language="javascript">
					window.location.replace(\'?mod=penata_rekening_frame&cmd=add_visite_dokter&penrek=yes&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
				</script>');
		}
  	} /*}}}*/

    function sub_citouncito($base)/*{{{*/
	{
		//$base->db->debug = true;
		$base->db->beginTrans();
		$kdid   = $this->get_var('kdid');
        $regpid = $this->get_var('regpid');
		$pid    = $this->get_var('pid');
		
        if($kdid == '' || $pid == '' || $regpid == ''){
			echo $base->getLang('Something goes wrong. Contact Admin');
            die('');            
		}
		$urlback = "?mod=penata_rekening_frame&cmd=add_visite_dokter&&penrek=yes&pid=$pid&regpid=$regpid&".MYSID;
        $is_kun = $this->get_var('is_kunjungan');
		$is_discharged = $base->dbGetOne("select is_discharged from regpatient where regpid=".$regpid);
        if($is_discharged == 't'){
            //todo : cek untuk bill yg sudah di confirmed gak bisa di update.
			echo "<script language='javascript'>window.alert('".$base->getLang('Transaction aborted,patient has been discharged')."');
            window.location.replace('".$urlback."');</script>";
		}elseif($this->is_orderable($base,$regpid)==false){
		    //todo : cek untuk yang sudah simpan bill gak bisa up
            echo "<script language='javascript'>window.alert('".$base->getLang('Transaction aborted,patient has been billed')."');
            window.location.replace('".$urlback."');</script>";
        }else{
		    $citouncito = $base->dbgetone("SELECT is_cito FROM kunjungan_dokter WHERE kdid=".$kdid);
            if($citouncito=='t'){
                $upcito = 'f';
            }else{
                $upcito = 't';
            }
            $sql = "UPDATE kunjungan_dokter SET is_cito = '$upcito' WHERE kdid=".$kdid;
			$ok  = $base->dbQuery($sql);
		}
		
        if($base->db->debug == true){
			$base->db->rollbackTrans();
			die('D E B U G');
		}
        
		if(!$ok){
			$base->db->rollbackTrans();
			echo "<script language='javascript'>window.alert('".$base->getLang('Cito/ Uncito Gagal')."');
            window.location.replace('".$urlback."');</script>";
		}else{
		    $base->db->commitTrans();
		    echo "<script language='javascript'>window.alert('".$base->getLang('Cito/ Uncito Berhasil')."');
            window.location.replace('".$urlback."');</script>";
		}
	}/*}}}*/


	function sub_delete_catper_kundok($base)/*{{{*/
	{
		//$base->db->debug = true;
		$base->db->beginTrans();
		
		$rowid = $this->get_var('rowid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$is_kun = $this->get_var('is_kunjungan');
		$is_discharged = $base->dbGetOne("select is_discharged from regpatient where regpid=".$regpid);
        //var_dump($rowid.$regpid.$pid);
		//die('masuk sini gak?');
		if($is_discharged == 't') //todo : cek untuk bill yg sudah di confirmed gak bisa di hapus.
		{
			echo "<script language='javascript'>window.alert('".$base->getLang('Transaction aborted,patient has been discharged')."');</script>";
		}
		else
		{
			$doc_id = $base->dbgetone("SELECT pid FROM kunjungan_dokter WHERE kdid=".$rowid);
			
			$sql = "DELETE FROM kunjungan_dokter WHERE kdid=".$rowid;
			$ok  = $base->dbQuery($sql);
			if($ok)
			{
				if($doc_id!='')  // kalau ada dokter yangsama dalam hari yang sama tapi isiannya dari soap, update aja supaya bill nya di generate triger
				{
					$sql = "UPDATE kunjungan_dokter SET alergi = NULL WHERE regpid=".$regpid." AND pid = ".$doc_id;
					$ok  = $base->dbQuery($sql);
				}
			}
		}
		
		if(!$ok)
		{
			$base->db->rollbackTrans();
			echo "<script language='javascript'>window.alert('".$base->getLang('Penghapusan/Update Gagal')."');</script>";
		}
		
		if($base->db->debug == true)
		{
			$base->db->rollbackTrans();
			die('D E B U G');
		}
		
		$base->db->commitTrans();

		#die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=add_visite_dokter&pid=".$pid."&regpid=".$regpid."&penrek=yes&".MYSID."');</script>");
		die("<script language='javascript'>window.location.replace('?mod=ranap_pengkajian_dokter_visit&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
	}/*}}}*/
	
	function sub_detail_lab($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('pr_lab_list_order.html');
		$tpl ->defineDynamicBlock('row');
		$dp = new dateparse;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		
		$sql = "SELECT 	a.*,b.*,c.name_real,c.sex
				FROM 	lab_order_chem a, regpatient b, person c
				WHERE 	a.regpid=".$regpid."
						AND a.regpid=b.regpid
						AND b.pid=c.pid
						AND a.is_valid='t'";
		$rss = $rs  = $base->dbQuery($sql);
		$countRow = $rss->recordCount();
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		if($countRow==1)
		{
			die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=detail_lab_bill&pid=".$regpid."&regpid=".$regpid."&locid=".$rs->fields['locid']."&".MYSID."');</script>");
		}
		$no = 1;
		while(!$rs->EOF)
		{
			// BILA cito warna merah
			if(strtolower($rs->fields['status'])=='on') // BILA cito
				$bgcolor = 'red';
			else
				$bgcolor = '#F5F5F5';
				
			$nama = ($rs->fields['pid']=='0')?$rs->fields['nama_bebas']:$rs->fields['name_real'];
			
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VBGCOLOR'			=> $bgcolor,
				'VPID'				=> $pid,
				'VREGPID'			=> $regpid,
				'VTGL_ORDER'		=> $dp->dbtstamp2string($rs->fields['order_date']),
				'VNO_RM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNO_REGISTRASI'	=> $this->add_zero($rs->fields['locid'],6),
				'VNAMA_PASIEN'		=> $nama,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_detail_lab_bill($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('detail_lab_list_bill.html');
		$tpl ->defineDynamicBlock('row');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$locid = $this->get_var('locid');
		
		$sql = "SELECT  a.locid,e.lpgrname,d.lpname,c.test_price,c.test_price_p,f.ifirm_id,g.tarif,g.tarif_p
				FROM    lab_order_chem_detail a,lab_order_chem b,lab_test_param c
						,lab_param d,lab_paramgroup e,regpatient f,lab_tarif g
				WHERE   a.locid=b.locid
						AND b.regpid=".$regpid."
						AND b.locid=".$locid."
						AND a.ltpid=c.ltpid
						AND c.lpid=d.lpid
						AND c.lpgid=e.lpgid
						AND b.regpid=f.regpid
						AND g.ltpid=c.ltpid
						AND g.hcid=f.req_hcid";
						#echo $sql;
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 1;
		
		while(!$rs->EOF)
		{
			$price = ($rs->fields['ifirm_id']!='')?$rs->fields['tarif_p']:$rs->fields['tarif'];
			$total += $price;
			$nama = ($rs->fields['pid']=='0')?$rs->fields['nama_bebas']:$rs->fields['name_real'];
				
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VNAMA_KAT'			=> $rs->fields['lpgrname'],
				'VNAMA_PARAM'		=> $rs->fields['lpname'],
				'VHRG_RUJ'			=> $price,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		$tpl->assign(array(
			'VTOTAL'		=> $total,
			'VTOTAL_CITO'	=> '',
			'VTAGPAS'		=> '',
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_makanan($base)/*{{{*/
	{
		//edited by iwenk: 18okt07
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('penata_rekening_makanan.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$dp = new dateparse;
		
		// BEGIN HAEKAL : 12 November 2007
		if($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
		{
			$tpl->assign('DISABLE','onload="return disable_form(document.all);"');					
		}
		else
		{
			$tpl->assign('DISABLE','');			
		}
		// END HAEKAL : 12 November 2007
		
		$sql = "SELECT * FROM makanan WHERE regpid=".$regpid." AND is_family='t' ORDER BY tanggal";
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#CCCCCC" align="center"><td colspan="10"></td></tr>');
		}
		$no = 1;
		while(!$rs->EOF)
		{
			$sql = "SELECT 	a.*, b.nama 
					FROM 	makanan_d a, mst_menu b
					WHERE 	a.mid=b.mid	
							AND a.idmak=".$rs->fields['idmak']." 
					ORDER BY a.create_id";
			$rsd  = $base->dbQuery($sql);
			$items = '';
			while(!$rsd->EOF)
			{
				$items .= "- ".$rsd->fields['nama']."(".$rsd->fields['jumlah'].")<br>";
				$rsd->movenext();
			}
			// HARGA per sajian
			$sql = "SELECT  SUM(a.harga) AS harga_saji
					FROM    mst_menu a, makanan_d b, makanan c
					WHERE   a.mid=b.mid
							AND b.idmak=c.idmak
							AND c.idmak=".$rs->fields['idmak'];
			$harga_per_saji = $base->dbGetOne($sql);
			$hapus = '<input type="button" name="Button" value="'.$base->getLang('Hapus').'" class="buttons" onClick="if(window.confirm(\''.$base->getLang('Hapus makanan ini').'?\')) document.location=\'?mod=penata_rekening_frame&cmd=makanan_hapus&pid='.$pid.'&regpid='.$regpid.'&idmak='.$rs->fields['idmak'].'\';">';
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VTANGGAL'	=> $dp->dbtstamp2stringlong($rs->fields['tanggal']),
				'VITEMS'	=> $items,
				'VHARGA'	=> $this->format_money2($base,$harga_per_saji),
				'VFUNC'		=> $hapus,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		
		// MENU sementara ------------------------------------------
		#unset($_SESSION['makanan']);
		#print_r($_SESSION['makanan']);
		$no = 1;
		if(empty($_SESSION['makanan']))
		{
			$tpl->assign('rew' , '<tr bgcolor="#CCCCCC" align="center"><td colspan="10">'.$base->getLang('Menu belum dipilih').'</td></tr>');
			$tpl->assign('SAVE' , '');
		}
		if(!empty($_SESSION['makanan']))
		{
			foreach($_SESSION['makanan'] as $k => $v)
			{
				//print_r($_SESSION['makanan']);
				$sql = "SELECT * FROM mst_menu WHERE mid=".$v['mid'];
				$rs = $base->dbQuery($sql);
				
				$tpl->assignDynamic('rew',array(
					'VNO'		=> $no,
					'VMID'		=> $v['mid'],
					'VMAK'		=> $rs->fields['nama'],
					'VJML'		=> $v['jml'],
					'VHARGA_S'	=> $rs->fields['harga'],
				));
				$tpl->parseConcatDynamic('rew');
				$no++;
			}
			$tpl->assign('SAVE' , '<input type="submit" name="Submit" value="'.$base->getLang('Simpan').'" class="buttons" onclick="return window.confirm(\''.$base->getLang('Simpan Pesanan Makanan').' ?\');">');
		}
		// ----------------------------------------------------------
		$tpl->assign(array(
			'VREGPID'	=> $regpid,
			'VPID'		=> $pid,
			'Tambah'	=> $base->getLang('Tambah'),
			'Jumlah'	=> $base->getLang('Jumlah'),
			'Makanan'	=> $base->getLang('Makanan'),
			'Jumlah'	=> $base->getLang('Jumlah'),
			'Fungsi'	=> $base->getLang('Fungsi'),
			'Tanggal'	=> $base->getLang('Tanggal'),
			'Tambah ke List'=> $base->getLang('Tambah ke List'),
			'Anda_tidak_bisa_menambahkan_makanan'		=>$base->getLang('Anda tidak bisa menambahkan Makanan'),
		  'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN'	=>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
		  'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'				=>$base->getLang('Silahkan hubungi bagian keuangan'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_makanan_list($base)/*{{{*/
	{
		//$tpl = $base->_get_tpl('select_menu.html'); 		
		$tpl = $base->_get_tpl('pr_select_menu.html');
		$tpl -> defineDynamicBlock('legend_entry');
       
        	$tpl1 = & $tpl->defineDynamicBlock('grp');
        	$tpl2 = & $tpl1->defineDynamicBlock('row');
        
        	$legend = array(
            	array(
                	'img'  => 'images/icon/waiting.gif',
                	'desc' => 'Edit Menu'
            	),
            	array(
                	'img'  => 'images/icon/cancel_admission.gif',
                	'desc' => 'Delete Menu'
            	)
        	);

        	$this->assignLegend($tpl, $legend);
		$tpl->assign(array(
                	'MENU_TITLE_LIST' => $base->getLang('Daftar Menu'),
                	'MENU_NO'         => $base->getLang('No.'),
                	'MENU_NAMA'       => $base->getLang('Nama'),
                	'MENU_HARGA'      => $base->getLang('Harga Umum'),
                	'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
                	'TIME'    		  => $base->getLang('Waktu'),
			'ITEM_PAKET'	  => $base->getLang('Item Paket'),
                	'MENU_KET'        => $base->getLang('Keterangan'),
                	'MENU_STATUS'     => $base->getLang('Status makanan'),
			'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu'),
				
            	));

       
        //--ORDER BY mst_menu.menu_cat_id, mst_menu.mid
	// 110681
	$sql = "SELECT 	name AS menu_cat_name, 
			menu_cat_id AS menu_cat_id 
        	FROM mst_menu_cat WHERE is_del='f'
		ORDER BY menu_cat_id";
        
	$res = $base->dbQuery($sql);
        if (!$res->EOF) {
            	
		while(!$res->EOF) {		
			$tpl->assignDynamic('grp', array(
				'MENU_CAT_ID' => $res->fields['menu_cat_id'],
				'MENU_CAT_NAME' => $res->fields['menu_cat_name'],
			));						
			
			$sql2 = "SELECT a.menu_cat_id, 
					a.mid, 
					a.nama,
		        		a.harga,
		        		a.harga_p,
		        		a.keterangan,
		        		a.status,
		        		a.time,
						a.paket_item       				        	
					FROM mst_menu a 
					WHERE a.menu_cat_id = '".$res->fields['menu_cat_id']."'
					AND a.is_del=FALSE
					ORDER BY a.mid
			";			
			$rs2 = $base->dbQuery($sql2);
			$no2=1;
			if($rs2->EOF){
				$tpl1->assignDynamic('row','');
				//$tpl2->parseConcat();
				$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => "",
			                        'VMENU_NO'          => "",
			                        'VMENU_NAMA'        => "",
			                        'VMENU_HARGA'       => "",
			                        'VMENU_HARGA_P'     => "",
									'VITEM_PAKET'		=> "",
			                        'VMENU_KET'         => "",
			                        'VTIME'             => "",
			                        'VMENU_STATUS'      => "",
			                        'VMENU_MID'         => "",
			                        'BEDIT' 	    => "",
			                        'BDELETE' 	    => "",
									'none'			=> "none",
			                        
			                ));	
			}
			else{
				while(!$rs2->EOF){
					
					$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
					if($rs2->fields['time']=="t")
						$time = "Lunch";
					else
						$time = "Dinner";
					
					$tv=$rs2->fields['paket_item'];
					
											
					$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
			                        'VMENU_NO'          => $no2,
									'none'				=> '',
			                        'VMENU_NAMA'        => $rs2->fields['nama'],
			                        'VMENU_HARGA'       => $this->format_money($base, $rs2->fields['harga']),
			                        'VMENU_HARGA_P'     => $this->format_money($base, $rs2->fields['harga_p']),
			                        'VMENU_KET'         => $rs2->fields['keterangan'],
			                        'VIDMAK'			=> $this->get_var('idmak'),
									'VMID'				=> $rs2->fields['mid'],
									'VTIME'             => $time,
			                        'VMENU_STATUS'      => $rs2->fields['status'],
			                        'VMENU_MID'         => $rs2->fields['mid'],
			                        'SID'               => MYSID,
			                        'BEDIT' 	    => "<a href=\"#\" onClick=\"NewWindow('?mod=act_konsul_gizi_winpopup&cmd=manage_menu_act_show_edit&mid=".$rs2->fields['mid']."&".MYSID."','','700','515','yes');return false;\">EDIT</a>",
			                        'BDELETE' 	    => "<a href=\"?mod=konsul_gizi_menu&cmd=manage_menu_act_delete&mid=".$rs2->fields['mid']."&".MYSID."\" onClick=\"if(confirm('{Anda_yakin_akan_menghapus_data_menu} \'".$rs2->fields['nama']."\'?')) window.location.replace(this.href);return false;\">DELETE</a>",
			                ));	
			                
					$tpl1->parseConcatDynamic('row');					
					$rs2 -> movenext();				
					$no2++;                
				}	
			}
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $res->moveNext();                	                	             
		}
        } 
        else {
            	$tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);


		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			'Tutup'=>$base->getLang('Tutup'),
			));
		/*$tpl = $base->_get_tpl('pr_select_menu.html');
    		$tpl->defineDynamicBlock(array('row'));
		
		$keyw = strtolower($this->get_var('keyw',''));
		$sql = "SELECT * FROM mst_menu WHERE lower(nama) like '%%{$keyw}%%'";
		*/
		/*$p = new TeraNavbar($base);
    		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
	
		if(!$rs->EOF)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		else
		{
			$tpl->assign('PREVNEXT','');
		}

		if ($rs->EOF)
		{
		  $tpl->assign('row','<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>'.$base->getLang('Item Tidak Tersedia').' !</B></td></tr>');
		}
		while (!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'VITEM' 	=> $rs->fields['nama'] ,
				'VMID'  	=> $rs->fields['mid'],
				'VREGPID'	=> $this->get_var('regpid'),
				'VPID'  	=> $this->get_var('pid'),
				'VIDMAK'	=> $this->get_var('idmak'),
				'SID'   	=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$tpl->assign(array(
				'Pilih'	=> $base->getLang('Pilih'),
				'Nama_Item'=> $base->getLang('Nama Item'),
				'Tutup'	=> $base->getLang('Tutup')
				));
		}*/
    	$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_makanan_act_add_tmp($base)/*{{{*/
	{	
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mid = $this->get_var('tmp_mid');
		$jml = $this->get_var('tmp_jml');		
		$_SESSION['makanan'][] = array('mid'=>$mid,'jml'=>$jml);
		
		die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=makanan&pid=".$pid."&regpid=".$regpid."');</script>");
	}/*}}}*/
	
	function sub_makanan_act_add($base)/*{{{*/
	{
		#$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mid = $this->get_var('mid');
		$jml = $this->get_var('jml');
		
		$idmak = $base->dbGetOne("SELECT nextval('makanan_idmak_seq')");
		
		$record['idmak'] 	= $idmak;
		$record['regpid'] = $regpid;
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['is_family'] = 't';
		$sql = "SELECT * FROM makanan WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli[] = $base->db->getInsertSql($rs, $record);
    
		
		
		$sql = "SELECT * FROM makanan_d WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		foreach($mid as $k => $v)
		{
			$rec['idmak'] 	= $idmak;
			$rec['mid']		= $v;
			$rec['jumlah']	= $jml[$k];
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['is_billing']	= 't'; // di set true supaya masuk ke bill
			$sqli[] = $base->db->getInsertSql($rs, $rec); 
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) 
			{
				break;
				$base->db->rollBackTrans();
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
			unset($_SESSION['makanan']);
		}
		#die();
		die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=makanan&pid=".$pid."&regpid=".$regpid."');</script>");
	}/*}}}*/

  function sub_makanan_hapus($base)/*{{{*/
	{
		$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$idmak = $this->get_var('idmak');
		
		$sqld[] = "DELETE FROM makanan_d WHERE idmak=".$idmak;
		$sqld[] = "DELETE FROM makanan WHERE idmak=".$idmak;
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqld as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) 
			{
				break;
				$base->db->rollBackTrans();
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
		}
		die();
		die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=makanan&pid=".$pid."&regpid=".$regpid."');</script>");
	}/*}}}*/	
	
	function sub_paket_askes($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pr_paket_askes.html');
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$dp = new dateparse;
		
		$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid." AND pasid IS NOT NULL ORDER BY create_time";
		$rs  = $base->dbQuery($sql);
		if ($rs->EOF)
		{
		  $tpl->assign('row','<tr><td colspan="9" bgcolor="#E0E4E4" align="center"><B>Paket belum ada!</B></td></tr>');
		}
		$no = 1;
		$captured_bprid = array();
		while (!$rs->EOF)
		{
			$captured_bprid[$rs->fields['bprid']] = $rs->fields['description'];
			if($rs->fields['parent_bprid']!='')
			{
				$subpaket_desc = '<br><font color="#999999" size="1">(subpaket dari : '.$captured_bprid[$rs->fields['parent_bprid']].')</font>';
				$h_kesepakatan 	= 0;
				$h_skb 			= 0;
				$h_iur_bayar 	= 0;
			}
			else
			{
				$h_kesepakatan 	= $rs->fields['amount'];
				$h_skb 			= $rs->fields['discount'];
				$h_iur_bayar 	= $rs->fields['amount'] - $rs->fields['discount'];
			}
			
			$hapus = '<input type="button" name="Button" value="'.$base->getLang('Hapus').'" class="buttons" onClick="if(window.confirm(\''.$base->getLang('Aksi ini akan menghapus paket ini dan sub paketnya').' !\\n'.$base->getLang('Lakukan proses hapus').' ?\')) document.location=\'?mod=penata_rekening_frame&cmd=hapus_paket_askes&bprid='.$rs->fields['bprid'].'&pasid='.$rs->fields['pasid'].'&pid='.$pid.'&regpid='.$regpid.'\';">';
			$tpl->assignDynamic('row', array(
				'VNO'			=> $no,
				'VDATE'			=> $dp->dbtstamp2stringlong($rs->fields['create_time'],"<br>"),
				'VPAKET_NAME'	=> $rs->fields['description']." ".$subpaket_desc,
				'VJML'			=> round($rs->fields['numcount'],0),
				'VHARGA_KSPKTN'	=> $this->format_money2($base,$h_kesepakatan),
				'VHARGA_SKB'	=> $this->format_money2($base,$h_skb),
				'VHARGA_IUR'	=> $this->format_money2($base, $h_iur_bayar),
				'VFUNC'			=> $hapus,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		
		// UNTUK form input
		$sql = "SELECT nama_paket,pasid FROM paket_askes ORDER BY nama_paket";
		$rsp = $base->dbQuery($sql);
		$cbpa = $rsp->GetMenu2('pasid',$pasid,true,false,0, 'class="textbox"');
		
		// UNTUK sub paket
		$sql = "SELECT description,bprid FROM bill_patient_row WHERE regpid=".$regpid." AND pasid IS NOT NULL ORDER BY create_time";
		$rssp = $base->dbQuery($sql);
		$cbspa = $rssp->GetMenu2('parent_bprid',$subpasid,true,false,0, 'class="textbox"');
		$tpl->assign(array(
			'VPID'		=> $pid,
			'VREGPID'	=> $regpid,
			'VPAKET'	=> $cbpa,
			'VSUBPAKET'	=> $cbspa,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_paket_askes_act_add($base) /*{{{*/
	{
		#$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$pasid = $this->get_var('pasid');
		$jumlah = $this->get_var('jumlah');
		$parent_bprid = $this->get_var('parent_bprid');
		
		$sql = "SELECT * FROM paket_askes WHERE pasid=".$pasid." ORDER BY nama_paket";
		$rsp = $base->dbQuery($sql);
		
		$record['regpid'] 		= $regpid;
		$record['bphid'] 		= 31;
		$record['bill_id'] 		= $pasid;
		$record['amount'] 		= $rsp->fields['tarif_kesepakatan'] * $jumlah;
		$record['discount'] 	= $rsp->fields['tarif_skb'] * $jumlah;
		$record['numcount'] 	= $jumlah;
		$record['description'] 	= $rsp->fields['nama_paket'];
		$record['gmtid'] 		= $rsp->fields['gmtid'];
		$record['create_id'] 	= $_SESSION['userdata']->pid;
		$record['modify_id'] 	= $_SESSION['userdata']->pid;
		$record['pasid'] 		= $pasid;
		$record['parent_bprid'] = $parent_bprid;
		
		$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $record);
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=paket_askes&pid=".$pid."&regpid=".$regpid."');</script>");
		
	} /*}}}*/
	
	function sub_hapus_paket_askes($base)/*{{{*/
	{
		$bprid = $this->get_var('bprid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$pasid = $this->get_var('pasid');
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$child_bprid = $this->get_child_bprid_to_delete($base, $bprid);
		$sqld[] = "DELETE FROM bill_patient_row WHERE parent_bprid IN (".$bprid.") AND regpid=".$regpid."";
		$sqld[] = "DELETE FROM bill_patient_row WHERE bprid=".$bprid." AND regpid=".$regpid."";
		foreach($sqld as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
		}
			
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>window.location.replace('?mod=penata_rekening_frame&cmd=paket_askes&pid=".$pid."&regpid=".$regpid."');</script>");
	}/*}}}*/
	
	function get_child_bprid_to_delete($base, $bprid)/*{{{*/
	{
		$sql = "SELECT bprid FROM bill_patient_row WHERE parent_bprid=".$bprid."";
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			$child_bprid .= " ".$rs->fields['bprid'];
			$child_bprid .= " ".$this->get_child_bprid_to_delete($base, $rs->fields['bprid']); // in case bprid ini juga punya anak
			$rs->movenext();
		}
		$child_bprid = trim($child_bprid);
		$child_bprid = str_replace(" ",",",$child_bprid);
		return $child_bprid;
	}/*}}}*/
	// ------------------ PRIVATE --------------------
	function get_paket_items($base, $regpid, $pid)/*{{{*/
	{
		$tpl = $base->_get_tpl('pr_list_item_paket.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		//$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid." AND pasid IS NULL AND parent_bprid IS NOT NULL ORDER BY parent_bprid";
		$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid." AND pasid IS NOT NULL ORDER BY bprid";
		$rs = $base->dbQuery($sql);
		if($rs->EOF)
		{
			return;
		}
		$no = 1;
		$filled = false;
		while(!$rs->EOF)
		{
			$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid." AND parent_bprid=".$rs->fields['bprid'];
			$rs2 = $base->dbQuery($sql);
			// HEADER name
			$hdrname = '<tr bgcolor="#DADDDF"><td colspan="10" height="20px" valign="bottom"><strong>'.$rs->fields['description'].'</strong></td></tr>';
			while(!$rs2->EOF)
			{
				$jkp = '<input name="jml_keluar_paket['.$rs2->fields['bprid'].']" type="text" class="textbox" id="jml_keluar_paket['.$rs2->fields['bprid'].']" size="3">';
			
				$tpl->assignDynamic('row',array(
					'VPID'		=> $pid,
					'VREGPID'	=> $regpid,
					'VNO'		=> $no,
					'VHDRNAME'	=> $hdrname,
					'VDATE'		=> $dp->dbtstamp2stringlong($rs2->fields['create_time']," "),
					'VTINDAKAN'	=> $rs2->fields['description']." ".$rs2->fields['bphid'],	
					'VJUM'		=> round($rs2->fields['numcount'],0),
					'VJKP'		=> $jkp,
					'SID'		=> MYSID,
				));
				$tpl->parseConcatDynamic('row');
				$rs2->movenext();
				$no++;
				$hdrname = '';
				$filled = true;
			}
			if(!$filled)
			{
				$tpl->assignDynamic('row',array(
					'VPID'		=> '',
					'VREGPID'	=> '',
					'VNO'		=> '',
					'VHDRNAME'	=> $hdrname,
					'VDATE'		=> '',
					'VTINDAKAN'	=> '',	
					'VJUM'		=> '',
					'VJKP'		=> '',
					'SID'		=> MYSID,
				));
				$tpl->parseConcatDynamic('row');
			}
			$rs->movenext();
		}
		
		return $tpl->parsedPage();
	}/*}}}*/
	
	function get_ranged_date()/*{{{*/
	{
		$d = $_SESSION['pr']['periode']['d'];
		$m = $_SESSION['pr']['periode']['m'];
		$y = $_SESSION['pr']['periode']['y'];
		$dd = $_SESSION['pr']['periode']['dd'];
		$mm = $_SESSION['pr']['periode']['mm'];
		$yy = $_SESSION['pr']['periode']['yy'];
		$date['start'] = $y."-".$m."-".$d;
		$date['end'] = $yy."-".$mm."-".$dd;
		return $date;
	}/*}}}*/
	
	
	/* -- Update Paket Untuk Rawat Jalan -- */
	function sub_paket_rajal_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('paket_rajal_list.html');
		$dp = new dateparse;
		
		$sql = "
				SELECT a.regpid, a.reg_date, b.pid,
					   (CASE WHEN b.name_nick IS NULL THEN
							 b.name_real
					   ELSE
							 COALESCE(b.name_real,'') || ' (' || COALESCE(b.name_nick,'') || ')'
					   END) AS name_real, d.name_short, d.name_formal
					   , e.ifirm_name
				FROM regpatient a
					 INNER JOIN person b ON (b.pid=a.pid)
					 INNER JOIN department d ON (d.did=a.current_dept_nr)
					 LEFT JOIN insurance_firm e ON (e.ifirm_id=a.ifirm_id)
				WHERE a.is_inpatient='f'
					  AND a.regpid IN (SELECT DISTINCT c.regpid FROM regpatient_package c)
				";
		$rs = $base->dbQuery($sql);
		
		$this->tpl = $tpl;
	}/*}}}*/	
	
	function sub_detail_bill_patient_rajal($base) /*{{{*/
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$is_askes = $this->check_patient_is_askes($base,$regpid);
		/*
		if($is_askes=='t')
			$tpl = $base->_get_tpl('detail_bill_patient.html'); // DO not delete this line; dede
		else
			$tpl = $base->_get_tpl('detail_bill_patient_tanpa_harga.html');
		*/
		$tpl = $base->_get_tpl('detail_bill_patient_tanpa_harga.html');
		$tpl = $base->_get_tpl('detail_bill_patient.html');
		$tpl->defineDynamicBlock('row');
		
		$dp = new dateparse;
		
		$create = $this->get_ranged_date();
		
		// PATIENT REGISTRATION information = informatient ;
		$sql = "SELECT * FROM regpatient WHERE regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		$ifirm_id = $rs->fields['ifirm_id'];
		$is_askes = $this->check_firm_is_askes($base,$ifirm_id);
		// -------------------------------------------------
		
		$disp_mp = ($is_askes=='t')?'':'none';
		// ASSIGN static
		$tpl->assign(array(
			'VDISP_MP'	=> $disp_mp,
			'Tagihan Pasien'=> $base->getLang('Tagihan Pasien'),
			'Tindakan'	=> $base->getLang('Tindakan'),
			'Tanggal'	=> $base->getLang('Tanggal'),
			'Jumlah'	=> $base->getLang('Jumlah'),
			'Harga Satuan'=> $base->getLang('Harga Satuan'),
			'Dokter'	=> $base->getLang('Dokter'),
			'Rumah Sakit'=> $base->getLang('Rumah Sakit'),
			'Paket'		=> $base->getLang('Paket'),
			'Wajib Bayar'=> $base->getLang('Wajib Bayar'),
			'Jasa Medik'=> $base->getLang('Jasa Medik')
		));
				
		$sql = "SELECT * FROM (
					SELECT a.bprid,a.regpid,a.bpid,a.bphid,a.bill_id,a.coaid
							,a.amount
							,a.numcount,a.discount,a.title
							,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
							,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type,a.is_acc_done
							,b.hdrname,b.no_urut, c.share_visite 
							,(select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
							, e.doctor_share, e.doctor_share_m, e.ptiid, a.paket_id 
					FROM bill_patient_row a
						LEFT JOIN emp c ON (a.doctor_id=c.pid)
						LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
						LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
						,bill_patient_header b
					WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11 
					AND a.regpid='$regpid'
					AND a.parent_bprid IS NULL
					--AND date(a.create_time) BETWEEN '".$create['start']."' AND '".$create['end']."'
				UNION ALL
					SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
					NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
					a.title,'Jasa Tim Operasi' as description,
					NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
					NULL as create_id,NULL as create_time,
					NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
					NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,NULL AS is_acc_done,b.hdrname,b.no_urut, c.share_visite, NULL as is_malam, NULL as doctor_share, NULL as doctor_share_m, NULL as ptiid, NULL as paket_id 
					FROM bill_patient_row a
						LEFT JOIN emp c ON (a.doctor_id=c.pid)
						,bill_patient_header b 
					WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
					AND a.regpid='$regpid' AND title='asisten' 
					AND a.parent_bprid IS NULL
					--AND date(a.create_time) BETWEEN '".$create['start']."' AND '".$create['end']."'
						GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite 
				UNION ALL
					SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
					NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
					a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
					a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
					NULL as create_id,NULL as create_time,
					NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
					NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,NULL AS is_acc_done,b.hdrname,b.no_urut, c.share_visite, NULL as is_malam, NULL as doctor_share, NULL as doctor_share_m, NULL as ptiid, NULL as paket_id 
					FROM bill_patient_row a
						LEFT JOIN emp c ON (a.doctor_id=c.pid)
						,bill_patient_header b
					WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
					AND a.regpid={$regpid} AND a.bphid=11 
					--AND date(a.create_time) BETWEEN '".$create['start']."' AND '".$create['end']."'
					GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite
					) a WHERE a.bphid<>39 ORDER BY a.no_urut";
					
		$rs = $rs2 = $base->dbQuery($sql);
		#echo $sql;
		if($rs->EOF)
		{
			//$tpl->assign('row' , '<tr><td>Data Tidak Ditemukan</td></tr>');
			$is_no_bill = true;
		}
		$no = 1;
		
		while(!$rs->EOF)
		{
			// HEADER name
			if($curr_bphid2 != $rs2->fields['bphid'])
			{
				$curr_bphid2 = $rs2->fields['bphid'];
			}
			if($curr_bphid != $rs->fields['bphid'])
			{
				$curr_bphid = $rs->fields['bphid'];
				$hdrname = '<tr bgcolor="#DADDDF"><td colspan="10" height="20px" valign="bottom"><strong>'.$rs->fields['hdrname'].'</strong></td></tr>';
			}
			else
				$hdrname = "";
							
			// start : BILL by haekal
			$jm = ($rs->fields['share_visite'] / 100) * ($rs->fields['amount']+$rs->fields['discount']);
			if($rs->fields['bill_type']=='t') {
				$ds = $rs->fields['amount']+$rs->fields['discount'];			
				$dk = 0;
			} else {
				$ds = ($rs->fields['amount']+$rs->fields['discount']) - $jm;			
				$dk = ($rs->fields['amount']+$rs->fields['discount']) - $ds;
			}
			
			if($rs->fields['bphid'] == 3)
			{
				if($rs->fields['is_malam']!='t') {
					$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['amount']);
				} else {
					$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['amount']);
				}
				
				if($rs->fields['bill_type']=='t') {
					$ds = $rs->fields['amount']+$rs->fields['discount'];			
					$dk = 0;
				} else {
					$ds = ($rs->fields['amount']+$rs->fields['discount']) - $jm;			
					$dk = ($rs->fields['amount']+$rs->fields['discount']) - $ds;
				}
			}
			// end : BILL by haekal
			
			//jumlah = 120000 - persen;
			$jum			= $rs->fields['numcount'];
			$harga_satuan 	= ($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'];
			$amount 		= $rs->fields['amount']+$rs->fields['discount'];
			$pot			= $rs->fields['discount'];
			//$bayar			= $rs->fields['amount'];
			$bayar			= $ds + $dk;
				
			
			//TOTAL
			$tot_harga	+= $harga_satuan;
			$tot_pot   	+= $pot;
			$tot_bayar 	+= $bayar;
			$tot_amount += $amount;
			
			//TOTAL per header
			$htot_harga		+= $harga_satuan;
			$htot_pot   	+= $pot;
			$htot_bayar 	+= $bayar;
			$htot_amount 	+= $amount;
			
			$rs2->movenext();
			if($rs2->fields['bphid']!=$rs->fields['bphid'])
			{
				$tot_per_header = 
							'  <tr bgcolor="#FFFFEC"> 
								<td height="20px" colspan="4" valign="bottom"><strong>&nbsp;</strong></td>
								<!-- td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_amount).'</strong></td -->
								<td height="20px" valign="bottom" align="right">&nbsp;</strong></td>
								<!--td height="20px" valign="bottom">&nbsp;</td>
									<td height="20px" valign="bottom">&nbsp;</td-->
								<td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"><strong>'.$this->format_money2($base,$htot_pot).'</strong></td>
								<td height="20px" valign="bottom">&nbsp;</td>
								<td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_bayar).'</strong></td>
								<!--
								<td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
								
								<td height="20px" valign="bottom">&nbsp;</td>
								-->
				  			  </tr>';
				$htot_pot   	= 0;
				$htot_bayar 	= 0;
				$htot_amount 	= 0;
			}
			else
			{
				$tot_per_header = '';
			}
			
			// CB paket
			if($is_askes == 't' && $rs->fields['bphid']!=31)
			{
				$sql = "SELECT description,bprid FROM bill_patient_row WHERE regpid=".$regpid." AND pasid IS NOT NULL ORDER BY create_time";
				$rspr  = $base->dbQuery($sql);
				$cbpar = $rspr->GetMenu2('parent_bprid['.$rs->fields['bprid'].']',$pasid,true,false,0, 'class="textbox"');
				$jmp = '<input name="jml_masuk_paket['.$rs->fields['bprid'].']" type="text" class="textbox" id="jml_masuk_paket['.$rs->fields['bprid'].']" size="3">';
			}
			else
			{
				$cbpar = '';
				$jmp = '';
			}
			
			#echo $rs->fields['ptiid'].'<br>';
			 // by kel mengenai masalah tarif paket gitu				 
			if($rs->fields['bphid']!=34) {			
				$sqpa = "
						select '' as tdkname, 0 as ptiid 
						union all
						select a.tdkname,a.ptiid
								from poly_tdk_list a 
						where a.ptiid in (select d.ptiid from regpatient_package d where regpid=".$regpid.")";
				$rpa = $base->dbQuery($sqpa);						
				$vpaket = $rpa->getMenu2('paket_id['.$rs->fields['bprid'].']', $rs->fields['paket_id'], false, false, 0, 'class="textbox"');
			}
			else {
				$vpaket = '';
			}
			// by kel mengenai masalah tarif paket gitu
			
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VBPRID'	=> $rs->fields['bprid'],
				'VHDRNAME'	=> $hdrname,
				'VTOTHEADER'=> $tot_per_header,		
				'VDATE'		=> $dp->dbtstamp2stringlong($rs->fields['input_date']," "),
				'VTINDAKAN'	=> $rs->fields['description'],
				'VHARGA'	=> $this->format_money2($base,$harga_satuan),
				'VHARGA_ALL'=> $this->format_money2($base,$amount),
				'DK'		=> $this->format_money2($base,$dk),
				'RS'		=> $this->format_money2($base,$ds),
				'VJUM'		=> round($jum,0),
				'VPOT'		=> $this->format_money2($base,$pot),
				'vpaket'	=> $vpaket,
				'VBAYAR'	=> $this->format_money2($base,$bayar),
				'VJMP'		=> $jmp,
				'VCBPAR'	=> $cbpar,
				'VDISP_MP'	=> $disp_mp,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}

		// BIAYA penginapan --------------------------------------------------------------------
		#echo $is_askes;
		if($is_askes=='f')
		{
			$htot_pot   	= 0;
			$htot_bayar 	= 0;
			$htot_amount 	= 0;
			
			$sql = "SELECT
					  menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
					  *
					FROM vhotel_bed
					WHERE hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid')";
			$rs = $base->dbquery($sql);
			$hari = @floatval($rs->fields['hari']);
			if ($hari < 1) $hari = 1;
			if (!$rs->EOF)
			{
				if ($ifirm_id > 0)
				{
					$harga_kamar = $rs->fields['stdprice_p'];
					$harga_drjaga = $rs->fields['drjaga_price_p'];
					$harga_paramedik = $rs->fields['service_price_p'];
				}
				else
				{
					$harga_kamar = $rs->fields['stdprice'];
					$harga_drjaga = $rs->fields['drjaga_price'];
					$harga_paramedik = $rs->fields['service_price'];
				}		
				$harga_inap = @floatval($harga_kamar) * $hari;
				$tot_drjaga = @floatval($harga_drjaga) * $hari;
				$tot_paramedik = @floatval($harga_paramedik) * $hari;
				
				$hdrname = '<tr bgcolor="#DADDDF"><td colspan="10" height="20px" valign="bottom"><strong>'.$base->getLang('Biaya Perawatan').'</strong></td></tr>';
				// biaya kamar skr
				$tot_bayar 	+= $harga_inap;
				$tot_amount += $harga_inap;
				$htot_bayar += $harga_inap;
				$htot_amount += $harga_inap;
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
					'VHDRNAME'	=> $hdrname,
					'VTOTHEADER'=> '',		
					'VDATE'		=> '',
					'VTINDAKAN'	=> $base->getLang('Biaya Kamar ').$rs->fields['class_name']." ($hari)".$base->getLang(' s/d ').date('d M Y'),
					//'VJUM'		=> '1',	
					'VJUM'		=> $hari,	
					//'VHARGA'	=> $this->format_money2($base,$harga_inap),
					'VHARGA'	=> $this->format_money2($base,$harga_kamar),
					'VHARGA_ALL'=> $this->format_money2($base,$harga_inap),
					'DK'		=> '-',
					'RS'		=> '-',
					'VPOT'		=> $this->format_money2($base,$pot),
					'vpaket'	=> '',
					'VBAYAR'	=> $this->format_money2($base,$harga_inap),
					'VDISP_MP'	=> $disp_mp,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				// biaya dokter ruangan/jaga
				$tot_bayar 	+= $tot_drjaga;
				$tot_amount += $tot_drjaga;
				$htot_bayar += $tot_drjaga;
				$htot_amount += $tot_drjaga;
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
					'VHDRNAME'	=> '',
					'VTOTHEADER'=> '',		
					'VDATE'		=> '',
					'VTINDAKAN'	=> $base->getLang('Biaya Dokter Ruangan')." {$rs->fields['class_name']} ($hari)",
					//'VJUM'		=> '1',
					'VJUM'		=> $hari,	
					//'VHARGA'	=> $this->format_money2($base,$tot_drjaga),
					'VHARGA'	=> $this->format_money2($base,$harga_drjaga),
					'VHARGA_ALL'=> $this->format_money2($base,$tot_drjaga),
					'VPOT'		=> $this->format_money2($base,$pot),
					'vpaket'	=> '',
					'VBAYAR'	=> $this->format_money2($base,$tot_drjaga),
					'VDISP_MP'	=> $disp_mp,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				
				// biaya paramedik
				$tot_bayar 	+= $tot_paramedik;
				$tot_amount += $tot_paramedik;
				$htot_bayar += $tot_paramedik;
				$htot_amount += $tot_paramedik;
					// TOTAL dari penginapan
					$tot_per_header = 
								'  <tr bgcolor="#FFFFEC"> 
									<td height="20px" colspan="4" valign="bottom"><strong>&nbsp;</strong></td>
									<!-- td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_amount).'</strong></td -->
									<td height="20px" valign="bottom" align="right">&nbsp;</strong></td>
									<!--td height="20px" valign="bottom">&nbsp;</td>
									<td height="20px" valign="bottom">&nbsp;</td-->
									<td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"><strong>'.$this->format_money2($base,0).'</strong></td>
									<td height="20px" valign="bottom">&nbsp;</td>
									<td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_bayar).'</strong></td>
									<!--
									<td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
									-->
								  </tr>';
					$htot_pot   	= 0;
					$htot_bayar 	= 0;
					$htot_amount 	= 0;
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
					'VHDRNAME'	=> '',
					'VTOTHEADER'=> $tot_per_header,		
					'VDATE'		=> '',
					'VTINDAKAN'	=> $base->getLang('Biaya Paramedis')." {$rs->fields['class_name']} ($hari)",
					//'VJUM'		=> '1',
					'VJUM'		=> $hari,	
					//'VHARGA'	=> $this->format_money2($base,$tot_paramedik),
					'VHARGA'	=> $this->format_money2($base,$harga_paramedik),
					'VHARGA_ALL'=> $this->format_money2($base,$tot_paramedik),
					'DK'		=> '-',
					'RS'		=> '-',
					'VPOT'		=> $this->format_money2($base,$pot),
					'vpaket'	=> '',
					'VBAYAR'	=> $this->format_money2($base,$tot_paramedik),
					'VDISP_MP'	=> $disp_mp,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
			}
			
			
			// BIAYA administrasi --------------------------------------------------------------------
			/*
			$hdrname = '<tr bgcolor="#DADDDF"><td colspan="10" height="20px" valign="bottom"><strong>'.$base->getLang('Administrasi').'</strong></td></tr>';
			$admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
			$b_administrasi = $tot_amount * $admin_rawin_percent;
			$tot_bayar += $b_administrasi;
			$tot_amount += $b_administrasi;
			$htot_bayar += $b_administrasi;
					// TOTAL dari administrasi
					$tot_per_header = 
								'  <tr bgcolor="#FFFFEC"> 
									<td height="20px" colspan="5" valign="bottom"><strong>&nbsp;</strong></td>
									<!--td height="20px" valign="bottom">&nbsp;</td>
									<td height="20px" valign="bottom">&nbsp;</td-->
									<td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"><strong>'.$this->format_money2($base,0).'</strong></td>
									<td height="20px" valign="bottom">&nbsp;</td>
									<td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_bayar).'</strong></td>
									<!--
									<td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
									-->									
								  </tr>';
					$htot_pot   	= 0;
					$htot_bayar 	= 0;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VHDRNAME'	=> $hdrname,
				'VTOTHEADER'=> $tot_per_header,		
				'VDATE'		=> '',
				'VTINDAKAN'	=> $base->getLang('Biaya administrasi'),
				'VJUM'		=> '1',	
				'VHARGA'	=> $this->format_money2($base,$b_administrasi),
				'VPOT'		=> $this->format_money2($base,$pot),
				'vpaket'	=> '',
				'VBAYAR'	=> $this->format_money2($base,$b_administrasi),
				'VDISP_MP'	=> $disp_mp,
			));
			$tpl->parseConcatDynamic('row');
			$no++;
			*/
			// END biaya adminitrasi
		}
		elseif($is_askes=='t' && $is_no_bill)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="11">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		if($is_askes=='t')
		{
			$tpl_askes = $this->get_paket_items($base, $regpid, $pid);
		}
		$uang_muka = $base->dbGetOne("SELECT deposit FROM person WHERE pid=".$pid);
		$tpl->assign(array(
			'VPID'			=> $pid,
			'VREGPID'		=> $regpid,
			'VTOT_HARGA'	=> $this->format_money2($base,$tot_harga),
			'VTOT_HARGA_ALL'=> $this->format_money($base,$tot_amount),
			'VTOT_POT'		=> $this->format_money2($base,$tot_pot),
			'VTOT_BAYAR'	=> $this->format_money2($base,$tot_bayar),
			'VUMUKA'		=> $this->format_money2($base,$uang_muka),
			'VNOW'			=> $dp->dbtstamp2stringlong(date("Y-m-d H:i:s"), " "),
			'VTPL_PAKET_ITEMS'	=> $tpl_askes,
			'rajal'			=> 't',
			'SID'			=> MYSID,
		));
		$this->tpl = $tpl;
	} /*}}}*/
	/* -- Update Paket Untuk Rawat Jalan -- */
	
	function sub_add_obat($base)
	{
		
	}
    
    function sub_ganti_status_OLD270412($base)/*{{{*/
	{
		$tpl =& $base->_get_tpl('form_auth_stat.html');
        
        $id = $this->get_var("id");
        $chbox = $this->get_var("chbox");
        $location = $this->get_var("location");
        $stat = $this->get_var("stat");
        
        if ($this->get_var('pass', '') == $_SESSION['userdata']->P['password']) 
        {
            $s = "<script language='javascript'>";
            $s += "window.opener.set_val('{$id}');";
            $s += "window.close();";
            $s += "</script>";            
            
            die("<script language='javascript'>window.opener.set_val('{$id}');window.close();</script>");
        }
        
        if ($stat=="laborder")
        {
            $title = "Otorisasi untuk menghapus data dikarenakan <b>lab order</b> sudah di confirm";
            $bgcolor = "#FFFFCC";
        }
        else if ($stat=="edit")
        {
            $title = "Otorisasi untuk mengedit data";
            $bgcolor = "#FFFFCC";
        }
        else
        {
            $title = "Otorisasi untuk menghapus data";
            $bgcolor = "rgb(255,200,200)";
        }
        
        if($this->get_var("title")!=''){
            $title = $this->get_var("title");
        }
        
        $tpl->assign(array(
               "ALERTMSG" => $title,
               "BGCOLOR" => $bgcolor,
               "TITLE"  => "OTORISASI",
               "PASSWD" => "Password",
               "LOGIN"  => "OK",
               "CLOSE" => $base->getlang("Tutup"),
               "ACTION" => "",
        ));
        
        $this->tpl = $tpl;
	}/*}}}*/
    
    /* modified by icep 270412
     * dimodidikasi dari sub_ganti_status
    */
    function sub_ganti_status($base)/*{{{*/
	{
		$tpl =& $base->_get_tpl('form_auth_stat2.html');
        
        $id = $this->get_var("id");
        $chbox = $this->get_var("chbox");
        $location = $this->get_var("location");
		//echo "$id";
        $stat = $this->get_var("stat");
		$roid = $this->get_var("roid");
        //die($id);
        //mengambil data dari group otorisasi akses untuk akses modul kasir by icep 

		$addSQL = "";
        if ($stat == "radiologi")
        	$addSQL = "AND x.autgid = 5";
        elseif ($stat == "laborder")
        	$addSQL = "AND x.autgid = 3";
        else
        	$addSQL = "AND x.autgid = 1";

        $sql = "SELECT y.name_real,x.autid FROM auth x, person y WHERE x.pid=y.pid $addSQL AND x.autid != 0";
		$rs  = $base->dbQuery($sql);
		$vuser = $rs->getmenu2('autid',$autid,true,false,0,' id="autid" class="textbox" style="width:148px" ');
        /* close by icep karena udah pake sub_ganti_status_cekpwd
        if ($ok=='t') 
        {
            die('stop cek');
            $s = "<script language='javascript'>";
            $s += "window.opener.set_val('{$id}');";
            $s += "window.close();";
            $s += "</script>";            
            
            die("<script language='javascript'>window.opener.set_val('{$id}');window.close();</script>");
        }
        */
        if ($stat=="laborder")
        {
            $title = "Otorisasi untuk menghapus data dikarenakan <b>lab order</b> sudah di confirm";
            $bgcolor = "#FFFFCC";
        }
        else if ($stat=="edit")
        {
            $title = "Otorisasi untuk mengedit data";
            $bgcolor = "#FFFFCC";
        }
		else if ($stat=="radiologi")
        {
            $title = "Otorisasi penghapusan tindakan radiologi";
            $bgcolor = "#FFFFCC";
        }
        else
        {
            $title = "Otorisasi untuk menghapus data";
            $bgcolor = "rgb(255,200,200)";
        }
        
        if($this->get_var("title")!=''){
            $title = $this->get_var("title");
        }
        
        $tpl->assign(array(
               "ALERTMSG" => $title,
               "BGCOLOR"  => $bgcolor,
               "TITLE"    => $base->getlang("OTORISASI"),
               "PASSWD"   => $base->getlang("Password"),
               "LOGIN"    => $base->getlang("OK"),
               "CLOSE"    => $base->getlang("Tutup"),
               "ACTION"   => "",
               //by icep
               "USER"     => $base->getlang("User"),
               "autid_isi"=> $base->getlang("Select user !"),
               "pass_isi" => $base->getlang("Input password !"),
               "pass_salah"=> $base->getlang("Wrong password !"),
               "VUSER"    => $vuser,  
               "id"       => $id,
			   "ROID"       => $roid,
               
        ));
        
        $this->tpl = $tpl;
	}/*}}}*/
    
    /* created by icep 270412
     * fungsi untuk mengecek validasi user dan password dari fungsi sub_ganti_status2
    */
    function sub_ganti_status_cekpwd($base)/*{{{*/
	{
		//$base->db->debug = true;
        $ditemukan  = 0;
        $autid      = $this->get_var('autid',0);
        $pass       = $this->get_var('pass','');

        $pid = $base->dbGetOne("SELECT pid FROM auth where autid=".$autid." ");
		
		#die($pid);
		
		$pass = md5($pass);
		$pid_pass = $base->dbGetOne("SELECT login_pass FROM web_users where pid=".$pid." ");
        if($pass == $pid_pass){
            $ditemukan = 1;
        }
        die("$ditemukan");
        
	}/*}}}*/
	
}
?>
