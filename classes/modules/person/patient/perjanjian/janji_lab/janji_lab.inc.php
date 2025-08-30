<?php
/**
 * @author cyo
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class janji_lab extends patient
{
	function janji_lab(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("janji_lab: base class not loaded");
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("janji_lab: no submenu '$submenu' function");
		return $this;
	}/*}}}*/
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}else{
			$this->sub_data_janji_lab($base);
		}
		return $this;
	} /*}}}*/

	function sub_data_janji_lab ($base)
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('data_janji_lab.html');
		$xls = $this->get_var('xls');
		if($xls == 'yes'){
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=list_pasien_perjanjian_lab.xls');
        $tpl = $base->_get_tpl('data_janji_lab_xls.html');
    }

		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = $this->get_var('norm');
		$nama = $this->get_var('nama');
		$statusreg = $this->get_var('st');
		$doctor_id = $this->get_var('doctor_id');
		$stat_id =$this->get_var('stat_id');
		$orrid = $this->get_var('orrid');
		$from_ok = $this->get_var('cp');
		$mod = $this->get_var('mod');
		$from = $this->get_var('from');
		$now = date('d-m-Y');

		$sqlstar = "SELECT 'All', 0 AS stdid UNION ALL
		           SELECT 'Sudah registrasi', 1 AS stdid UNION ALL
				   SELECT 'Belum registrasi', 2 AS stdid";
	    $rs_stat = $base->dbQuery($sqlstar);

		$sql_dok = "(SELECT '' as nama,'null' as pid )
					UNION
					(SELECT b.nama as nama,(b.pid)::TEXT as pid 
		              FROM doctor_dept a,list_dokter b  
		              WHERE a.did=15 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f')
		              ORDER BY nama";
		$rs_dok	 = $base->dbQuery($sql_dok);
		$cbdokter = $rs_dok->GetMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox"');

		$cond = '';

		$cond = '';

		if ( $norm ) {
			$pid_int = trim(str_replace("-","",$norm));
			$cond .= " AND a.pid_pasien = $pid_int ";
			}

	if ( $nama ) {
		$cond .= " AND UPPER(a.nama_pasien) LIKE UPPER('%$nama%') ";
	}

	if ( $doctor_id ) {
		$cond .= " AND a.tester_id = $doctor_id ";
	}

		$sql = "SELECT a.* , a.pid_pasien AS pid, a.jk_pasien AS sex, c.name_real, p.nat_id_nr AS nik_pasien, d.name_real AS nama_dokter, 			f.ifirm_name AS nama_penjamin
				FROM laboratory_order_chem_perj a
					-- JOIN regpatient b ON b.regpid = a.regpid
					-- JOIN person c ON c.pid = b.pid
				LEFT JOIN person c ON c.pid = a.tester_id
				LEFT JOIN person p ON p.pid = a.pid_pasien
				LEFT JOIN regpatient rp ON rp.regpid = a.regpid
				LEFT JOIN person d ON d.pid = rp.doctor_id
				LEFT JOIN insurance_firm f ON f.ifirm_id = rp.ifirm_id
				WHERE DATE(a.order_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') {$cond}
				ORDER BY a.create_time DESC";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
            $tpl->assign('row', '<tr><td colspan="10" align="center">Tidak Ada Data</td></tr>');

		$no = 1;
		while (!$rs->EOF)
		{
			$tgl_janji = date('d-m-Y', strtotime($rs->fields['order_date']));
			$nama_pasien = '<strong>['.$this->get_medical_record_id($rs->fields['pid']).'] </strong>- '.$rs->fields['nama_pasien'];

			$vfungsi = "";

			 if ($now == $tgl_janji){
				$link = '<a href="main.php?mod=patient_admit_laboratory&cmd=admit_lab&is_perj=true&pid='.$rs->fields['pid'].'&peid='.$rs->fields['locid'].'&locid='.$rs->fields['locid'].'&doclab_id='.$rs->fields['tester_id'].'&diagnosa='.$rs->fields['order_note'].'&'.MYSID.'" onclick="window.top.location.replace(this.href);return false;">
                        <img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle">'.$nama_pasien.'
                    	</a>';

                $vfungsi = "<a href='#' onclick='cancel_janji(".$rs->fields['locid'].");return false;'><img src='images/icon/cancel_admission.gif' title='Cancel Perjanjian'/></a>";
								$vfungsi .= '<a href="#" onclick="NewWindow(\'index.php?mod=reschedule_janji&peid='.$rs->fields['locid'].'&lay=6&\',\'reschedule_perjanjian\', 800, 600, \'yes\');"><img src="images/icns/edit.gif" title="Reschedule Perjanjian"/></a>';
            }
            elseif($now > $tgl_janji)
            {
            	$link = $nama_pasien;
                $vfungsi = "<a href='#' onclick='cancel_janji(".$rs->fields['locid'].");return false;'><img src='images/icon/cancel_admission.gif' title='Cancel Perjanjian'/></a>";
					 			$vfungsi .= '<a href="#" onclick="NewWindow(\'index.php?mod=reschedule_janji&peid='.$rs->fields['locid'].'&lay=6&\',\'reschedule_perjanjian\', 800, 600, \'yes\');"><img src="images/icns/edit.gif" title="Reschedule Perjanjian"/></a>';		
						}
			else
			{

				$link = $nama_pasien;
                $vfungsi = "<a href='#' onclick='cancel_janji(".$rs->fields['locid'].");return false;'><img src='images/icon/cancel_admission.gif' title='Cancel Perjanjian'/></a>";
                //$vfungsi .= "<a href='?mod=perjanjian_baru&peid=".$rs->fields['locid']."&cmd=janji_baru&lay=6&mode=edit&' onclick='window.location.replace(this.href);return false;'><img src='images/icns/edit.gif' title='Edit Perjanjian'/></a>";
								$vfungsi .= '<a href="#" onclick="NewWindow(\'index.php?mod=reschedule_janji&peid='.$rs->fields['locid'].'&lay=6&\',\'reschedule_perjanjian\', 800, 600, \'yes\');"><img src="images/icns/edit.gif" title="Reschedule Perjanjian"/></a>';
			}

			if($xls == 'yes'){
				$link = $nama_pasien;
			}
			
			$sql_detail = "SELECT lpid FROM laboratory_order_chem_detail_perj WHERE lpid_parent IS NULL AND locid = ".$rs->fields['locid'];
			$rd         = $base->dbquery($sql_detail);

			$param_lab = "";
			if(!$rd->EOF)
			{
				while(!$rd->EOF)
				{
					$param_lab .= " - ".$base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = ".$rd->fields['lpid'])."<br>"; 
					$rd->moveNext();
				}
			}
			$tgl_order_awal = preg_replace('/\.\d+/', '', $rs->fields['tgl_order_awal']); // Hapus .000
			$VTGLORDERAWAL = date('d M Y H:i:s', strtotime($tgl_order_awal));

			$tpl->assignDynamic('row', array(
				'VNO'			=> $no++,
				'VPID'			=> $rs->fields['pid'],
				'VDOCTOR'		=> ($rs->fields['tester_id'] == '0') ? "" : $rs->fields['name_real'],
				'VPEID'			=> $rs->fields['peid'],
				'VPFID'			=> $rs->fields['pfid'],
				'VPTIID'		=> $rs->fields['ptiid'],
				'VJML_PKT'		=> $rs->fields['jmltdkpaket'],
				'VDOCID'		=> $rs->fields['dochemo_id'],
				'VTERAPIS'		=> $rs->fields['terapis'],
				'VTGL_JANJI'	=> date('d M Y', strtotime($rs->fields['order_date'])),
				'VLINK'			=> $link,
				'VPASIEN'		=> $rs->fields['nama_pasien'],
				'VIMG'			=> $this->get_sex_image($rs->fields['sex']),
				'VSEX'			=> $this->get_sex($rs->fields['sex']),
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VDIAGNOSA'		=> $rs->fields['order_note'],
				'VPARAM'		=> $param_lab,
				'VUSER'			=> $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['create_id']),
				'VFUNGSI'		=> $vfungsi,
				'VNOREG_PASIEN' => $rs->fields['noreg_pasien'],
				'VNIK_PASIEN'   => $rs->fields['nik_pasien'],
				'VNAMA_DOKTER_ORDER' => $rs->fields['nama_dokter'],
				'VPENJAMIN' => $rs->fields['nama_penjamin'],
				'VTGLORDERAWAL' => !empty($rs->fields['tgl_order_awal'])
				    ? date('d M Y H:i:s', strtotime(preg_replace('/\.\d+$/', '', $rs->fields['tgl_order_awal'])))
				        : '',

				'VNOTESAWAL'    => $rs->fields['notes_awal'],
				'VNOTESDIAGAWAL' => $rs->fields['notes_diagnosis_awal']
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$tpl->assign(array(
			'tgl1' 			=> $tgl1,
			'tgl2' 			=> $tgl2,
			'DOCTOR' 		=> $cbdokter,
			'NORM'			=> $norm,
			'NAMA'			=> $nama,
			'urlprint'  	=> $link_print,
			'urlexcel'		=> $link_excel,
			'CMBSTAT'		=> $rs_stat->GetMenu2('stat_id', $stat_id, false, false, 0, 'class="textbox"'),
			'CBROOM'		=> $cbroom,
			'DISP_ADD'		=> $disp_add,
			'mod'			=> ($xls == 'yes') ? 'janji_lab_nh'  : $mod,
			'from_ok'		=> $from_ok,
			'VFROM'			=> $from,
			'VDISP_KASIR'	=> $from == 'kasir' ? 'style="display: none;"' : '',
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	}

	function sub_cancel_janji($base)/*{{{*/
	{	
		$locid = $this->get_var('locid');

		$sql = "DELETE FROM laboratory_order_chem_detail_perj WHERE locid = ".$locid;
		$ok  = $base->dbquery($sql);

		$sql = "DELETE FROM laboratory_order_chem_perj WHERE locid = ".$locid;
		$ok  = $base->dbquery($sql);

		if($ok)
		{
			die('1');
		}
		else
		{
			die('0');
		}

	}/*}}}*/
}
?>
